<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $t) {
            $t->foreignId('course_enrollment_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
        Schema::create('charge_adjustments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('charge_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('before_centavos');
            $t->unsignedBigInteger('after_centavos');
            $t->foreignId('user_id')->constrained();
            $t->string('reason');
            $t->timestamp('created_at');
        });
        Schema::create('payment_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained()->restrictOnDelete();
            $t->string('kind', 20);
            $t->unsignedBigInteger('centavos');
            $t->date('action_date');
            $t->string('refund_method', 12)->nullable();
            $t->foreignId('cashier_id')->nullable()->constrained('users');
            $t->uuid('request_key')->unique();
            $t->string('reason', 500);
            $t->foreignId('user_id')->constrained();
            $t->timestamp('created_at');
        });
        Schema::create('payment_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('event_id')->constrained('payment_events')->restrictOnDelete();
            $t->foreignId('payment_id')->constrained()->restrictOnDelete();
            $t->foreignId('charge_id')->constrained()->restrictOnDelete();
            $t->bigInteger('centavos');
            $t->unique(['event_id', 'charge_id']);
        });
        Schema::create('financial_migration_totals', function (Blueprint $t) {
            $t->string('department')->primary();
            foreach (['assessed', 'gross', 'voided', 'old_balance', 'new_balance', 'unapplied', 'allocated'] as $field) {
                $t->bigInteger($field);
            }
            $t->unsignedBigInteger('receipts_for_review');
            $t->unsignedBigInteger('fee_discrepancies');
        });
        Schema::create('enrollment_fee_reviews', function (Blueprint $t) {
            $t->unsignedBigInteger('enrollment_id')->primary();
            $t->unsignedBigInteger('student_id');
            $t->decimal('legacy_fee', 10, 2);
            $t->decimal('linked_charge', 10, 2)->nullable();
        });
        $mismatches = DB::table('enrollments as e')->leftJoin('charges as c', 'c.enrollment_id', '=', 'e.id')
            ->where(fn ($q) => $q->whereRaw('e.fee <> coalesce(c.amount,0)')->orWhereColumn('c.payable_id', '<>', 'e.student_id')->orWhere('c.payable_type', '<>', 'student'))
            ->select('e.id', 'e.student_id', 'e.fee', 'c.amount');
        DB::table('enrollment_fee_reviews')->insertUsing(['enrollment_id', 'student_id', 'legacy_fee', 'linked_charge'], $mismatches);
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::unprepared("CREATE TRIGGER preserve_payment BEFORE DELETE ON payments BEGIN SELECT RAISE(ABORT,'Issued payments must be retained'); END");
        }
        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::unprepared("CREATE TRIGGER preserve_payment BEFORE DELETE ON payments FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Issued payments must be retained'");
        }
        foreach (['student', 'trainee'] as $type) {
            $charges = DB::table('charges')->where('payable_type', $type);
            $payments = DB::table('payments')->where('payable_type', $type);
            $sum = fn ($query) => (int) $query->selectRaw('coalesce(sum(round(amount * 100,0)),0) as cents')->value('cents');
            $assessed = $sum(clone $charges);
            $gross = $sum(clone $payments);
            $voided = $sum((clone $payments)->whereNotNull('reversed_at'));
            $discrepancies = $type === 'student' ? DB::table('enrollment_fee_reviews')->count() : 0;
            DB::table('financial_migration_totals')->insert(['department' => $type, 'assessed' => $assessed, 'gross' => $gross, 'voided' => $voided, 'old_balance' => $assessed - $gross + $voided, 'new_balance' => $assessed, 'unapplied' => $gross - $voided, 'allocated' => 0, 'receipts_for_review' => $payments->whereNull('reversed_at')->count(), 'fee_discrepancies' => $discrepancies]);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Financial history requires a reviewed forward migration.');
    }
};
