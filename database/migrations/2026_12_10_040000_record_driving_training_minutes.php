<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['courses'=>['required_minutes'], 'training_sessions'=>['scheduled_minutes','actual_minutes']] as $table=>$columns) {
            foreach ($columns as $column) {
                if (!Schema::hasColumn($table,$column)) {
                    Schema::table($table, fn (Blueprint $t) => $t->unsignedInteger($column)->nullable());
                }
            }
        }
        if (!Schema::hasColumn('trainees','student_permit_no')) {
            Schema::table('trainees', fn (Blueprint $t) => $t->string('student_permit_no',50)->nullable());
        }
        foreach (['TDC'=>900,'PDC'=>480] as $code=>$minutes) {
            DB::table('courses')->whereRaw('upper(trim(code)) = ?', [$code])->whereNull('required_minutes')->update(['required_minutes'=>$minutes]);
        }
        DB::table('training_sessions')->whereNull('scheduled_minutes')->chunkById(250,function ($sessions) {
            foreach ($sessions as $s) {
                $minutes = [];
                foreach ([$s->start_time,$s->end_time] as $time) {
                    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::00)?$/D', (string)$time,$parts)) {
                        continue 2;
                    }
                    $minutes[] = (int)$parts[1]*60 + (int)$parts[2];
                }
                if ($minutes[1] > $minutes[0]) {
                    DB::table('training_sessions')->where('id',$s->id)->update(['scheduled_minutes'=>$minutes[1]-$minutes[0]]);
                }
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the coordinated backup to roll back recorded attendance minutes and permit numbers.');
    }
};
