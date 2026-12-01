<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('balance_after', 12, 2)->nullable();
            $table->string('reversal_reason', 500)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('requested_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->index(['received_by', 'paid_at']);
        });
        Schema::create('cash_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->date('business_date');
            $table->json('collections');
            $table->decimal('counted_cash', 12, 2);
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->unique(['cashier_id', 'business_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_reconciliations');
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['requested_by']);
            $table->dropForeign(['approved_by']);
            $table->dropIndex(['received_by', 'paid_at']);
            $table->dropColumn(['balance_after', 'reversal_reason', 'requested_by', 'requested_at', 'approved_by', 'reversed_at']);
        });
    }
};
