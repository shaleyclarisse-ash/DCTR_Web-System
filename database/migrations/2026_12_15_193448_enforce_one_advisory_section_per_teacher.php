<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('sections')->select('adviser_id')->whereNotNull('adviser_id')
            ->groupBy('adviser_id')->havingRaw('count(*) > 1')->exists()) {
            throw new RuntimeException('Resolve duplicate section advisers before applying the one-advisory rule.');
        }

        Schema::table('sections', function (Blueprint $table) {
            $table->unique('adviser_id');
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropUnique(['adviser_id']);
        });
    }
};
