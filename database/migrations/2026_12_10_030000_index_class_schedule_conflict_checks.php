<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'schedule_day_section_term' => 'section_id',
        'schedule_day_teacher_term' => 'teacher_id',
        'schedule_day_room_term' => 'room_id',
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $name => $resource) {
            if (! Schema::hasIndex('class_schedules', $name)) {
                Schema::table('class_schedules', fn (Blueprint $table) => $table->index(['day', $resource, 'academic_term_id'], $name));
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::INDEXES) as $name) {
            if (Schema::hasIndex('class_schedules', $name)) {
                Schema::table('class_schedules', fn (Blueprint $table) => $table->dropIndex($name));
            }
        }
    }
};
