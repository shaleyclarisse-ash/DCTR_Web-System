<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COMMON = [
        'first_name', 'middle_name', 'last_name', 'birthdate', 'sex', 'place_of_birth', 'contact_no', 'email',
        'address', 'house_no', 'street_name', 'barangay', 'city', 'province', 'zip_code',
    ];

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite rebuilds the two parent tables to enforce NOT NULL. Dropping a
            // parent with foreign keys enabled would cascade into enrollment history.
            if (DB::transactionLevel() && DB::scalar('PRAGMA foreign_keys')) {
                throw new RuntimeException('Run the learner migration outside an existing SQLite transaction.');
            }
            Schema::withoutForeignKeyConstraints(fn () => DB::transaction(function () {
                $this->normalize();
                if (DB::select('PRAGMA foreign_key_check')) {
                    throw new RuntimeException('Learner migration failed its foreign key check.');
                }
            }));

            return;
        }

        $this->normalize();
    }

    private function normalize(): void
    {
        if (! Schema::hasTable('persons')) {
            Schema::create('persons', function (Blueprint $table) {
                $table->id();
                $table->string('first_name');
                $table->string('last_name');
                $table->string('middle_name')->nullable();
                $table->date('birthdate')->nullable();
                $table->string('sex', 10)->nullable();
                $table->string('place_of_birth', 150)->nullable();
                $table->string('contact_no', 30)->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                foreach (['house_no', 'street_name', 'barangay', 'city', 'province', 'country', 'region'] as $field) {
                    $table->string($field)->nullable();
                }
                $table->string('zip_code', 20)->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['last_name', 'first_name']);
            });
        }
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                DO $security$ BEGIN
                    IF to_regrole('anon') IS NOT NULL AND to_regrole('authenticated') IS NOT NULL THEN
                        ALTER TABLE public.persons ENABLE ROW LEVEL SECURITY;
                        REVOKE ALL PRIVILEGES ON TABLE public.persons FROM PUBLIC, anon, authenticated;
                    END IF;
                END $security$;
                SQL);
        }
        if (! Schema::hasColumn('shared_profiles', 'identity_conflicts')) {
            Schema::table('shared_profiles', fn (Blueprint $t) => $t->json('identity_conflicts')->nullable());
        }

        foreach (['students', 'trainees'] as $table) {
            if (! Schema::hasColumn($table, 'person_id')) {
                Schema::table($table, fn (Blueprint $t) => $t->foreignId('person_id')->nullable());
            }
        }

        // Backfill both tables before contracting either. Each batch is restartable.
        foreach (['students' => 'country', 'trainees' => 'region'] as $table => $extra) {
            DB::table($table)->whereNull('person_id')->chunkById(250, function ($rows) use ($table, $extra) {
                DB::transaction(function () use ($rows, $table, $extra) {
                    foreach ($rows as $row) {
                        $values = Arr::only((array) $row, [...self::COMMON, $extra]);
                        $linked = $table === 'trainees'
                            ? DB::table('shared_profiles')->join('students', 'students.id', '=', 'shared_profiles.student_id')
                                ->where('trainee_id', $row->id)->value('students.person_id')
                            : null;
                        if ($linked !== null) {
                            $person = DB::table('persons')->find($linked);
                            $fill = $conflicts = [];
                            foreach ($values as $field => $value) {
                                if (blank($person->$field) && filled($value)) {
                                    $fill[$field] = $value;
                                } elseif (filled($value) && $value !== $person->$field) {
                                    $conflicts[$field] = ['student' => $person->$field, 'trainee' => $value];
                                }
                            }
                            if ($fill) {
                                DB::table('persons')->where('id', $linked)->update($fill);
                            }
                            if ($conflicts) {
                                DB::table('shared_profiles')->where('trainee_id', $row->id)
                                    ->update(['identity_conflicts' => json_encode($conflicts, JSON_THROW_ON_ERROR)]);
                            }
                        }
                        $personId = $linked ?? DB::table('persons')->insertGetId($values + [
                            'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                        ]);
                        DB::table($table)->where('id', $row->id)->update(['person_id' => $personId]);
                    }
                });
            });
        }

        $inconsistentLinks = DB::table('shared_profiles')
            ->join('students', 'students.id', '=', 'shared_profiles.student_id')
            ->join('trainees', 'trainees.id', '=', 'shared_profiles.trainee_id')
            ->whereColumn('students.person_id', '<>', 'trainees.person_id')->exists();
        if ($inconsistentLinks) {
            throw new RuntimeException('An existing confirmed link does not resolve to one person.');
        }

        foreach (['students' => 'country', 'trainees' => 'region'] as $table => $extra) {
            if (DB::table($table)->leftJoin('persons', 'persons.id', '=', "$table.person_id")->whereNull('persons.id')->exists()) {
                throw new RuntimeException("Missing person for a record in $table.");
            }
            if (! Schema::hasIndex($table, ['person_id'], 'unique')) {
                Schema::table($table, fn (Blueprint $t) => $t->unique('person_id'));
            }
            if (! collect(Schema::getForeignKeys($table))->contains(fn ($key) => $key['columns'] === ['person_id'] && $key['foreign_table'] === 'persons')) {
                Schema::table($table, fn (Blueprint $t) => $t->foreign('person_id')->references('id')->on('persons')->restrictOnDelete());
            }
            Schema::table($table, fn (Blueprint $t) => $t->foreignId('person_id')->nullable(false)->change());
            $remaining = array_intersect([...self::COMMON, $extra], Schema::getColumnListing($table));
            if ($remaining) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn(array_values($remaining)));
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Shared learner identities may have changed since cutover. Restore the coordinated pre-migration backup to roll back.');
    }
};
