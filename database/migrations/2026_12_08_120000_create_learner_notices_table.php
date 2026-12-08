<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('learner_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject', 150);
            $table->text('message');
            $table->timestamp('created_at');
            $table->index(['recipient_id', 'id']);
            $table->index(['sender_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learner_notices');
    }
};
