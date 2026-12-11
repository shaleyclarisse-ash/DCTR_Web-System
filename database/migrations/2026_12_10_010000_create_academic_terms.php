<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            if (DB::transactionLevel() && DB::scalar('PRAGMA foreign_keys')) {
                throw new RuntimeException('Run the term migration outside an existing SQLite transaction.');
            }
            Schema::withoutForeignKeyConstraints(fn () => DB::transaction(function () {
                $this->normalize();
                if (DB::select('PRAGMA foreign_key_check')) {
                    throw new RuntimeException('Foreign key check failed after academic term migration.');
                }
            }));

            return;
        }
        $this->normalize();
    }

    private function normalize(): void
    {
        $legacy = Schema::hasColumn('enrollments', 'school_year') && Schema::hasColumn('enrollments', 'semester');
        if ($legacy) {
            $periods = DB::table('enrollments')->distinct()->get(['school_year', 'semester']);
            foreach ($periods as $period) {
                if (! preg_match('~^(\d{4})[-/](\d{4})$~D', trim($period->school_year), $parts)
                    || (int) $parts[2] !== (int) $parts[1] + 1
                    || ! in_array(strtolower(trim($period->semester)), ['1st', '2nd', '3rd'], true)) {
                    throw new RuntimeException("Review unrecognized enrollment period {$period->school_year} {$period->semester} before migrating.");
                }
            }
            $collision = DB::table('enrollments')->select('student_id')
                ->groupBy('student_id')->groupByRaw("replace(trim(school_year), '/', '-'), lower(trim(semester))")
                ->havingRaw('count(*) > 1')->first();
            if ($collision) {
                throw new RuntimeException("Student {$collision->student_id} has multiple enrollments in one normalized term. Review the records before migrating.");
            }
        }
        if (Schema::hasColumn('subjects', 'semester') && DB::table('subjects')->whereNotIn('semester', ['1st', '2nd', '3rd'])->exists()) {
            throw new RuntimeException('Review the unrecognized subject semester before migrating.');
        }

        if (! Schema::hasTable('academic_terms')) {
            Schema::create('academic_terms', function (Blueprint $t) {
                $t->id();
                $t->string('school_year', 9);
                $t->enum('semester', ['1st', '2nd', '3rd']);
                $t->date('start_date')->nullable();
                $t->date('end_date')->nullable();
                $t->enum('status', ['inactive', 'active'])->default('inactive');
                $t->unsignedTinyInteger('active_slot')->nullable()->storedAs("CASE WHEN status = 'active' THEN 1 ELSE NULL END")->unique();
                $t->timestamps();
                $t->unique(['school_year', 'semester']);
            });
        }
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                DO $security$ BEGIN
                    IF to_regrole('anon') IS NOT NULL AND to_regrole('authenticated') IS NOT NULL THEN
                        ALTER TABLE public.academic_terms ENABLE ROW LEVEL SECURITY;
                        REVOKE ALL PRIVILEGES ON TABLE public.academic_terms FROM PUBLIC, anon, authenticated;
                    END IF;
                END $security$;
                SQL);
        }

        foreach (['enrollments', 'class_schedules'] as $table) {
            if (! Schema::hasColumn($table, 'academic_term_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->foreignId('academic_term_id')->nullable());
            }
        }
        if ($legacy) {
            foreach ($periods as $period) {
                $key = ['school_year' => str_replace('/', '-', trim($period->school_year)), 'semester' => strtolower(trim($period->semester))];
                $termId = DB::table('academic_terms')->where($key)->value('id')
                    ?? DB::table('academic_terms')->insertGetId($key + ['created_at' => now(), 'updated_at' => now()]);
                DB::table('enrollments')->where((array) $period)->update(['academic_term_id' => $termId]);
            }
        }
        if (DB::table('enrollments')->whereNull('academic_term_id')->exists()) {
            throw new RuntimeException('An enrollment is missing its academic term.');
        }
        Schema::table('enrollments', fn (Blueprint $t) => $t->foreignId('academic_term_id')->nullable(false)->change());
        foreach (['enrollments', 'class_schedules'] as $table) {
            if (! collect(Schema::getForeignKeys($table))->contains(fn ($fk) => $fk['columns'] === ['academic_term_id'])) {
                Schema::table($table, fn (Blueprint $t) => $t->foreign('academic_term_id')->references('id')->on('academic_terms')->restrictOnDelete());
            }
        }
        if (! Schema::hasIndex('enrollments', ['student_id', 'academic_term_id'], 'unique')) {
            Schema::table('enrollments', fn (Blueprint $t) => $t->unique(['student_id', 'academic_term_id']));
        }
        if (Schema::hasIndex('enrollments', ['student_id', 'school_year', 'semester'], 'unique')) {
            Schema::table('enrollments', fn (Blueprint $t) => $t->dropUnique(['student_id', 'school_year', 'semester']));
        }
        foreach (['school_year', 'semester'] as $field) {
            if (Schema::hasColumn('enrollments', $field)) {
                Schema::table('enrollments', fn (Blueprint $t) => $t->dropColumn($field));
            }
        }

        // Subject codes are curriculum definitions reused across multiple years.
        if (! Schema::hasColumn('subjects', 'semester_number')) {
            Schema::table('subjects', fn (Blueprint $t) => $t->unsignedTinyInteger('semester_number')->default(1));
        }
        if (Schema::hasColumn('subjects', 'semester')) {
            foreach (['1st' => 1, '2nd' => 2, '3rd' => 3] as $label => $number) {
                DB::table('subjects')->where('semester', $label)->update(['semester_number' => $number]);
            }
            Schema::table('subjects', fn (Blueprint $t) => $t->dropColumn('semester'));
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the coordinated pre-migration backup to roll back the academic calendar and its term-specific schedules.');
    }
};
