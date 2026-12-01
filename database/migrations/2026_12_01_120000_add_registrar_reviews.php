<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['enrollments', 'course_enrollments', 'documents'] as $name) {
            Schema::table($name, function (Blueprint $t) use ($name) {
                $t->string('review_status', 24)->default($name === 'documents' ? 'submitted' : 'pending')->index();
                $t->text('review_note')->nullable();
                $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('reviewed_at')->nullable();
            });
        }
        Schema::create('record_corrections', function (Blueprint $t) {
            $t->id();
            $t->morphs('learner');
            $t->string('field');
            $t->string('original_value')->nullable();
            $t->string('corrected_value');
            $t->text('reason');
            $t->string('status')->default('pending')->index();
            $t->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('record_corrections');
        foreach (['enrollments', 'course_enrollments', 'documents'] as $name) {
            Schema::table($name, function (Blueprint $t) {
                $t->dropForeign(['reviewed_by']);
                $t->dropIndex(['review_status']);
                $t->dropColumn(['review_status', 'review_note', 'reviewed_by', 'reviewed_at']);
            });
        }
    }
};
