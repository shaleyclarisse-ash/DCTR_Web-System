<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            if (DB::transactionLevel() && DB::scalar('PRAGMA foreign_keys')) {
                throw new RuntimeException('Run this migration outside an existing SQLite transaction.');
            }
            Schema::withoutForeignKeyConstraints(fn () => DB::transaction(function () {
                $this->normalize();
                if (DB::select('PRAGMA foreign_key_check')) {
                    throw new RuntimeException('Invalid historical assignment reference.');
                }
            }));
        } else {
            $this->normalize();
        }
    }

    private function normalize(): void
    {
        if (!Schema::hasTable('teachers')) {
            Schema::create('teachers', function (Blueprint $t) {
                $t->foreignId('user_id')->primary()->constrained()->restrictOnDelete();
            });
        }
        if (!Schema::hasTable('rooms')) {
            Schema::create('rooms', function (Blueprint $t) {
                $t->id();
                $t->string('code', 50)->unique();
                $t->string('name');
                $t->unsignedInteger('capacity')->nullable();
                $t->enum('status', ['available','unavailable'])->default('available');
                $t->timestamps();
            });
        }
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared("DO \$guard\$ BEGIN IF to_regrole('anon') IS NOT NULL AND to_regrole('authenticated') IS NOT NULL THEN
                ALTER TABLE public.teachers ENABLE ROW LEVEL SECURITY; ALTER TABLE public.rooms ENABLE ROW LEVEL SECURITY;
                REVOKE ALL ON public.teachers, public.rooms FROM PUBLIC, anon, authenticated; END IF; END \$guard\$;");
        }
        DB::table('users')->where('role','teacher')->orWhereIn('id', DB::table('class_schedules')->select('teacher_id'))
            ->orderBy('id')->chunkById(250, function ($accounts) {
                DB::table('teachers')->insertOrIgnore($accounts->map(fn ($u) => ['user_id'=>$u->id])->all());
            });
        foreach (['sections'=>['adviser_id'=>'teachers','room_id'=>'rooms'], 'class_schedules'=>['room_id'=>'rooms']] as $table=>$fields) {
            foreach ($fields as $column=>$target) {
                if (!Schema::hasColumn($table,$column)) {
                    Schema::table($table, fn (Blueprint $t) => $t->foreignId($column)->nullable());
                }
                $this->foreign($table,$column,$target);
            }
        }
        foreach (Schema::getForeignKeys('class_schedules') as $key) {
            if ($key['columns'] === ['teacher_id'] && $key['foreign_table'] === 'users') {
                Schema::table('class_schedules', fn (Blueprint $t) => $t->dropForeign(['teacher_id']));
            }
        }
        $this->foreign('class_schedules','teacher_id','teachers');

        // Free-text rooms have no reliable building or code. Preserve them for
        // explicit assignment; even identical labels may describe different rooms.
        DB::table('sections')->whereNull('adviser_id')->whereNotNull('adviser')->chunkById(250,function ($sections) {
            foreach ($sections as $section) {
                $matches = DB::table('users')->where('role','teacher')
                    ->whereRaw('lower(trim(name)) = lower(trim(?))', [$section->adviser])->limit(2)->pluck('id');
                if ($matches->count() === 1) {
                    DB::table('sections')->where('id',$section->id)->update(['adviser_id'=>$matches->first()]);
                }
            }
        });
    }

    private function foreign(string $table,string $column,string $target): void
    {
        if (!collect(Schema::getForeignKeys($table))->contains(fn ($fk) => $fk['columns'] === [$column] && $fk['foreign_table'] === $target)) {
            Schema::table($table, fn (Blueprint $t) => $t->foreign($column)->references($target === 'teachers' ? 'user_id' : 'id')->on($target)->restrictOnDelete());
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the pre-migration backup to roll back verified assignments.');
    }
};
