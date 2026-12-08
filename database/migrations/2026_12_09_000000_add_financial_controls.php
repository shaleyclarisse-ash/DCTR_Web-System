<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::unprepared("CREATE FUNCTION reject_or_change() RETURNS trigger LANGUAGE plpgsql AS 'BEGIN RAISE EXCEPTION ''Issued receipt numbers are immutable''; END;'");
        }
        DB::unprepared(match ($driver) {
            'sqlite' => "CREATE TRIGGER protect_payment_or BEFORE UPDATE OF or_number ON payments WHEN NEW.or_number IS NOT OLD.or_number BEGIN SELECT RAISE(ABORT, 'Issued receipt numbers are immutable'); END",
            'pgsql' => 'CREATE TRIGGER protect_payment_or BEFORE UPDATE OF or_number ON payments FOR EACH ROW WHEN (OLD.or_number IS DISTINCT FROM NEW.or_number) EXECUTE FUNCTION reject_or_change()',
            'mysql', 'mariadb' => "CREATE TRIGGER protect_payment_or BEFORE UPDATE ON payments FOR EACH ROW BEGIN IF BINARY NEW.or_number <> BINARY OLD.or_number THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Issued receipt numbers are immutable'; END IF; END",
            'sqlsrv' => "CREATE TRIGGER protect_payment_or ON payments AFTER UPDATE AS BEGIN IF EXISTS (SELECT 1 FROM inserted i JOIN deleted d ON i.id = d.id WHERE CONVERT(varbinary(max), i.or_number) <> CONVERT(varbinary(max), d.or_number)) THROW 50001, 'Issued receipt numbers are immutable', 1; END",
        });
        Schema::create('receipt_counter', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('last_number');
        });
        $last = 0;
        foreach (DB::table('payments')->select('or_number')->cursor() as $payment) {
            if (preg_match('/^OR-\d{4}-(\d{1,18})$/i', $payment->or_number, $match)) {
                $last = max($last, (int) $match[1]);
            }
        }
        DB::table('receipt_counter')->insert(['id' => 1, 'last_number' => $last]);
        Schema::table('cash_reconciliations', function (Blueprint $table) {
            $table->decimal('variance', 14, 2)->default(0);
        });
        DB::table('cash_reconciliations')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $summary = json_decode($row->collections, true, flags: JSON_THROW_ON_ERROR);
                DB::table('cash_reconciliations')->where('id', $row->id)->update([
                    'variance' => round($row->counted_cash - ($summary['methods']['cash'] ?? 0), 2),
                ]);
            }
        });
        Schema::create('financial_requests', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            $table->foreignId('student_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('trainee_id')->nullable()->constrained()->restrictOnDelete();
            $table->json('details');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('charge_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER protect_payment_or ON payments');
            DB::unprepared('DROP FUNCTION reject_or_change()');
        } else {
            DB::unprepared('DROP TRIGGER protect_payment_or');
        }
        Schema::dropIfExists('financial_requests');
        Schema::table('cash_reconciliations', fn (Blueprint $table) => $table->dropColumn('variance'));
        Schema::dropIfExists('receipt_counter');
    }
};
