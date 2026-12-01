<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shared_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('trainee_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('linked_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('schedule_notices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('message');
            $t->timestamps();
            $t->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_notices');
        Schema::dropIfExists('shared_profiles');
    }
};
