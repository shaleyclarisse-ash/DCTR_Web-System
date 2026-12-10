<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentLedgerMigrationTest extends TestCase
{
    public function test_legacy_receipts_reconcile_without_assigning_historical_charges(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.financial_upgrade' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('financial_upgrade');
        try {
            $target = database_path('migrations/2026_12_10_070000_create_payment_ledger.php');
            foreach (glob(database_path('migrations/*.php')) as $path) {
                if (basename($path) < basename($target)) {
                    (require $path)->up();
                }
            }
            $account = ['payable_type' => 'student', 'payable_id' => 17];
            DB::table('charges')->insert($account + ['description' => 'Tuition', 'amount' => '100.10']);
            DB::table('charges')->insert($account + ['description' => 'Materials', 'amount' => '10.05']);
            DB::table('payments')->insert($account + ['id' => 41, 'or_number' => 'OLD-41', 'amount' => '70.75', 'paid_at' => '2024-05-01', 'balance_after' => '39.40']);
            DB::table('payments')->insert($account + ['id' => 42, 'or_number' => 'OLD-42', 'amount' => '5.25', 'paid_at' => '2024-05-01', 'reversed_at' => '2024-05-02 09:00:00']);
            (require $target)->up();
            $this->assertDatabaseCount('payment_allocations', 0);
            $this->assertDatabaseCount('payment_events', 0);
            $this->assertDatabaseHas('payments', ['id' => 41, 'or_number' => 'OLD-41', 'balance_after' => '39.40']);
            $this->assertDatabaseHas('financial_migration_totals', ['department' => 'student', 'assessed' => 11015, 'gross' => 7600, 'voided' => 525, 'old_balance' => 3940, 'new_balance' => 11015, 'unapplied' => 7075, 'allocated' => 0, 'receipts_for_review' => 1]);
        } finally {
            DB::purge('financial_upgrade');
            DB::setDefaultConnection($original);
        }
    }
}
