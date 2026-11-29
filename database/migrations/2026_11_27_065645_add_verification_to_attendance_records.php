<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['student_attendances', 'training_sessions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->timestamp('attendance_verified_at')->nullable();
                $table->foreignId('attendance_verified_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['student_attendances', 'training_sessions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('attendance_verified_by');
                $table->dropColumn('attendance_verified_at');
            });
        }
    }
};
