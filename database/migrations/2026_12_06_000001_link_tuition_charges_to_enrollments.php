<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->foreignId('enrollment_id')->nullable()->unique()->constrained()->nullOnDelete();
        });

        DB::table('enrollments')->chunkById(250, function ($enrollments) {
            foreach ($enrollments as $enrollment) {
                $charges = DB::table('charges')->where('payable_type', 'student')->where('payable_id', $enrollment->student_id)
                    ->where('description', "Tuition/fees SY {$enrollment->school_year} - {$enrollment->semester} Sem")
                    ->limit(2)->pluck('id');
                if ($charges->count() === 1) {
                    DB::table('charges')->where('id', $charges->first())->update(['enrollment_id' => $enrollment->id]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropForeign(['enrollment_id']);
            $table->dropUnique(['enrollment_id']);
            $table->dropColumn('enrollment_id');
        });
    }
};
