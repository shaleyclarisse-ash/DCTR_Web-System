<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('learner_notices', fn (Blueprint $table) => $table->timestamp('read_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('learner_notices', fn (Blueprint $table) => $table->dropColumn('read_at'));
    }
};
