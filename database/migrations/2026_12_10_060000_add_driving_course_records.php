<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tdc_batches', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->foreignId('course_id')->constrained();
            $t->foreignId('instructor_id')->constrained();
            $t->unsignedInteger('capacity');
        });
        Schema::create('tdc_memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('tdc_batches');
            $t->foreignId('course_enrollment_id')->constrained();
            $t->unique(['batch_id', 'course_enrollment_id']);
        });
        Schema::create('tdc_lectures', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('tdc_batches');
            $t->foreignId('room_id')->constrained();
            $t->date('session_date');
            $t->time('start_time');
            $t->time('end_time');
            $t->index(['room_id', 'session_date']);
        });
        Schema::table('training_sessions', function (Blueprint $t) {
            $t->foreignId('lecture_id')->nullable()->constrained('tdc_lectures');
            $t->unique(['lecture_id', 'course_enrollment_id'], 'one_attendee_per_lecture');
        });
        Schema::create('driving_assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_enrollment_id')->constrained();
            $t->date('exam_date');
            $t->unsignedInteger('score');
            $t->unsignedInteger('maximum');
            $t->unsignedTinyInteger('passing_percent')->nullable();
            $t->string('result', 12);
            $t->foreignId('recorded_by')->constrained('users');
            $t->foreignId('corrects_id')->nullable()->unique()->constrained('driving_assessments');
            $t->string('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('driving_certificates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_enrollment_id')->constrained();
            $t->foreignId('assessment_id')->constrained('driving_assessments');
            $t->string('number', 100)->unique();
            $t->date('issued_on');
            $t->foreignId('issued_by')->constrained('users');
            $t->string('status', 12)->default('issued');
            $t->string('ltms_status', 24)->default('pending');
            $t->timestamps();
        });
        Schema::create('certificate_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('certificate_id')->constrained('driving_certificates');
            $t->foreignId('user_id')->constrained();
            $t->string('action');
            $t->string('reason');
            $t->date('effective_on');
            $t->timestamp('recorded_at');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('This migration preserves attendance and issuance history. Use a reviewed forward migration.');
    }
};
