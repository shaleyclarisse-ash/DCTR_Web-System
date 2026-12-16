<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Student;
use App\Models\Trainee;
use App\Models\User;
use App\Support\PaymentLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentLedgerTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'email' => fake()->unique()->safeEmail(), 'password' => 'test-password', 'role' => $role, 'is_active' => true]);
    }

    public function test_account_lists_do_not_query_per_person(): void
    {
        $this->actingAs($this->user('admin'));
        $counts = [];
        foreach ([1, 15] as $size) {
            while (Student::count() < $size) {
                Student::create(['first_name' => 'Test', 'last_name' => 'Learner']);
                $this->user('student');
            }
            foreach ([route('payments.index'), route('reports.show', 'financial'), route('users.index')] as $url) {
                DB::flushQueryLog();
                DB::enableQueryLog();
                $this->get($url)->assertOk();
                DB::disableQueryLog();
                $queries = count(DB::getQueryLog());
                $counts[$url] ??= $queries;
                $this->assertLessThanOrEqual($counts[$url] + 1, $queries, $url);
            }
        }
    }

    public function test_automatic_payments_cover_only_the_remaining_charge_and_preserve_excess(): void
    {
        $this->actingAs($this->user('admin'));
        $student = Student::create(['first_name' => 'Test', 'last_name' => 'Learner']);
        $tuition = $student->charges()->create(['description' => 'Tuition', 'amount' => 8000]);
        $account = route('payments.account', ['student', $student->id]);
        $pay = route('payments.pay', ['student', $student->id]);
        $base = ['method' => 'cash', 'paid_at' => Payment::businessDate(), 'automatic_charge_id' => $tuition->id];
        $first = $base + ['amount' => '3000', 'request_key' => (string) Str::uuid()];
        $this->post($pay, $first)->assertSessionHasNoErrors()->assertRedirect($account);
        $this->assertEquals(5000, Payment::sole()->balance_after);
        $this->get(route('payments.receipt', Payment::sole()))->assertOk()
            ->assertSeeTextInOrder(['Remaining balance', '₱5,000.00'])
            ->assertDontSee('Balance at payment')->assertDontSee('Apply funds');
        $this->assertSame(0, $student->financial_summary['unapplied']);
        $this->post($pay, $first)->assertSessionHasErrors('ledger');
        $this->assertDatabaseCount('payments', 1);
        $this->get($account)->assertOk()->assertSee('₱5,000.00 outstanding');

        $this->post($pay, $base + ['amount' => '5050.25'])->assertSessionHasNoErrors();
        $this->assertSame(0, PaymentLedger::open($tuition));
        $this->assertSame(5025, $student->financial_summary['unapplied']);
        $this->get($account)->assertOk()->assertDontSee('automatic_charge_id')
            ->assertSee('no outstanding charges')->assertSee('₱50.25 in unapplied funds');

        $fee = $student->charges()->create(['description' => 'Books', 'amount' => 120]);
        $this->get($account)->assertOk()->assertSee('name="automatic_charge_id" value="'.$fee->id.'"', false)
            ->assertSee('Apply funds');
        $this->post($pay, $base + ['amount' => 10])->assertSessionHasErrors('ledger');
        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(12000, PaymentLedger::open($fee));
    }

    public function test_existing_credit_can_be_applied_once_without_another_payment(): void
    {
        $cashier = $this->user('cashier');
        $student = Student::create(['first_name' => 'Test', 'last_name' => 'Student']);
        $fee = $student->charges()->create(['description' => 'Tuition', 'amount' => 8500]);
        foreach ([[], [$fee->id => 500]] as $i => $lines) {
            $payment = $student->payments()->create(['or_number' => "TEST-$i", 'amount' => 500,
                'paid_at' => Payment::businessDate(), 'balance_after' => 8500 - $i * 500]);
            PaymentLedger::post($payment, 'post', $lines, 0, $cashier->id, 'Receipt issued');
        }
        $account = route('payments.account', ['student', $student->id]);
        $apply = route('payments.apply-credit', ['student', $student->id, $fee->id]);
        $this->actingAs($this->user('teacher'))->post($apply)->assertForbidden();
        $this->actingAs($cashier)->get(route('payments.index'))->assertOk()->assertSee($apply);
        $this->get($account)->assertOk()->assertSee($apply);
        $this->assertSame(8000.0, $student->balance);
        $this->post($apply)->assertRedirect($account)->assertSessionHas('success');
        $this->post($apply)->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseCount('payment_events', 3);
        $this->assertSame(7500.0, $student->balance);
        $this->assertSame(1000.0, $student->total_paid);
        $this->assertSame(0, $student->financial_summary['unapplied']);
        $this->get($account)->assertOk()->assertDontSee('in unapplied funds')->assertSee('₱7,500.00 due');
    }

    public function test_new_payment_also_applies_earlier_credit_before_saving_the_receipt_balance(): void
    {
        $this->actingAs($this->user('cashier'));
        $student = Student::create(['first_name' => 'Test', 'last_name' => 'Student']);
        $pay = route('payments.pay', ['student', $student->id]);
        $data = ['amount' => 500, 'method' => 'cash', 'paid_at' => Payment::businessDate()];
        $this->post($pay, $data)->assertSessionHasNoErrors();
        $student->charges()->create(['description' => 'Tuition', 'amount' => 8500]);
        $this->post($pay, $data)->assertSessionHasNoErrors();
        $this->assertSame(7500.0, $student->balance);
        $this->assertEquals(7500, Payment::latest('id')->first()->balance_after);
        $this->assertSame(0, $student->financial_summary['unapplied']);
    }

    public function test_charge_approval_applies_available_credit_in_order_and_preserves_excess_and_holds(): void
    {
        $cashier = $this->user('cashier');
        $trainee = Trainee::create(['first_name' => 'Test', 'last_name' => 'Trainee']);
        $this->actingAs($cashier);
        foreach ([10, 20, 30, 40, 50] as $amount) {
            $this->post(route('payments.pay', ['trainee', $trainee->id]), [
                'amount' => $amount, 'method' => 'cash', 'paid_at' => Payment::businessDate(),
            ])->assertSessionHasNoErrors();
        }
        [$refund, $reversal, $void, $first, $last] = Payment::orderBy('id')->get()->all();
        $this->post(route('payments.ledger', [$refund, 'refund']), ['amount' => 10, 'refund_method' => 'cash',
            'reason' => 'Refund review', 'request_key' => (string) Str::uuid()])->assertSessionHas('success');
        foreach ([$reversal, $void] as $payment) {
            $this->post(route('payments.reverse', $payment), ['reason' => 'Correction'])->assertSessionHas('success');
        }
        $this->post(route('payments.charge', ['trainee', $trainee->id]), ['description' => 'Course', 'amount' => '65.25'])->assertSessionHasNoErrors();
        $this->actingAs($this->user('admin'))->post(route('payments.approve', $void))->assertSessionHas('success');
        $this->post(route('payments.review.approve', DB::table('financial_requests')->where('kind', 'charge')->value('id')))->assertSessionHas('success');
        $this->assertSame(4000, PaymentLedger::applied($first));
        $this->assertSame(2525, PaymentLedger::applied($last));
        $this->assertSame(5475, $trainee->financial_summary['unapplied']);
        $this->assertSame(0.0, $trainee->balance);
    }

    public function test_approved_refund_releases_only_the_unrefunded_credit(): void
    {
        $this->actingAs($this->user('cashier'));
        $student = Student::create(['first_name' => 'Test', 'last_name' => 'Student']);
        $this->post(route('payments.pay', ['student', $student->id]), [
            'amount' => 500, 'method' => 'cash', 'paid_at' => Payment::businessDate(),
        ])->assertSessionHasNoErrors();
        $receipt = Payment::sole();
        $this->post(route('payments.ledger', [$receipt, 'refund']), [
            'amount' => '125.25', 'refund_method' => 'cash', 'reason' => 'Correction', 'request_key' => (string) Str::uuid(),
        ])->assertSessionHas('success');
        $fee = $student->charges()->create(['description' => 'Tuition', 'amount' => 600]);
        $this->actingAs($this->user('admin'))->post(route('payments.review.approve', DB::table('financial_requests')->value('id')))
            ->assertSessionHas('success');
        $this->assertSame(37475, PaymentLedger::applied($receipt));
        $this->assertSame(22525, PaymentLedger::open($fee));
        $this->assertSame(0, $student->financial_summary['unapplied']);
    }

    public function test_automatic_allocation_on_the_new_receipt_is_counted_once(): void
    {
        $this->actingAs($this->user('cashier'));
        $student = Student::create(['first_name' => 'Test', 'last_name' => 'Student']);
        $books = $student->charges()->create(['description' => 'Books', 'amount' => 100]);
        $student->charges()->create(['description' => 'Tuition', 'amount' => 800]);
        $this->post(route('payments.pay', ['student', $student->id]), [
            'amount' => 500, 'method' => 'cash', 'paid_at' => Payment::businessDate(), 'allocations' => [$books->id => 100],
        ])->assertSessionHasNoErrors();
        $this->assertSame(400.0, $student->balance);
        $this->get(route('payments.receipt', Payment::sole()))->assertOk()
            ->assertSeeTextInOrder(['Remaining balance', '₱400.00', 'Allocated', '₱500.00'])
            ->assertDontSee('<th>Unapplied</th>', false);
    }

    public function test_credit_waits_for_a_single_charge_and_rechecks_the_target(): void
    {
        $this->actingAs($this->user('admin'));
        $owner = Student::create(['first_name' => 'Test', 'last_name' => 'Student']);
        $payment = $owner->payments()->create(['or_number' => 'OLD-1', 'amount' => 500, 'paid_at' => Payment::businessDate()]);
        $a = $owner->charges()->create(['description' => 'Books', 'amount' => 200]);
        $b = $owner->charges()->create(['description' => 'Tuition', 'amount' => 800]);
        $apply = route('payments.apply-credit', ['student', $owner->id, $a->id]);
        $this->get(route('payments.index'))->assertOk()->assertDontSee('Open and apply credit');
        $this->post($apply)->assertSessionHas('error');
        $this->assertSame(0, PaymentLedger::applied($payment));
        $a->update(['amount' => 0]);
        $this->post($apply)->assertSessionHas('error');
        $this->assertSame(80000, PaymentLedger::open($b));
    }

    public function test_multiple_open_charges_are_paid_oldest_first_and_stale_forms_are_rejected(): void
    {
        $this->actingAs($this->user('admin'));
        $owner = Trainee::create(['first_name' => 'Test', 'last_name' => 'Learner']);
        $a = $owner->charges()->create(['description' => 'Course', 'amount' => 100]);
        $b = $owner->charges()->create(['description' => 'Materials', 'amount' => 20]);
        $state = json_encode([$a->id => 10000, $b->id => 2000]);
        $this->get(route('payments.account', ['trainee', $owner->id]))->assertOk()
            ->assertSee('oldest unpaid charge')->assertSee($state)
            ->assertDontSee('manual_allocations')->assertDontSee('name="allocations[', false);
        $url = route('payments.pay', ['trainee', $owner->id]);
        $base = ['method' => 'cash', 'paid_at' => Payment::businessDate(), 'amount' => '115.25'];
        $this->post($url, $base + ['automatic_charge_id' => $a->id])->assertSessionHasErrors('ledger');
        $this->assertDatabaseCount('payments', 0);
        $this->post($url, $base + ['charge_state' => $state])->assertSessionHasNoErrors();
        $this->assertSame(0, PaymentLedger::open($a));
        $this->assertSame(475, PaymentLedger::open($b));
        $this->assertSame(0, $owner->financial_summary['unapplied']);
        $this->assertEquals(4.75, Payment::sole()->balance_after);
        $this->post($url, $base + ['charge_state' => $state])->assertSessionHasErrors('ledger');
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_blank_legacy_allocations_deduct_without_opening_the_receipt(): void
    {
        $this->actingAs($this->user('cashier'));
        $owner = Student::create(['first_name' => 'Test', 'last_name' => 'Learner']);
        $fee = $owner->charges()->create(['description' => 'Tuition', 'amount' => 8000]);
        $this->post(route('payments.pay', ['student', $owner->id]), [
            'method' => 'cash', 'paid_at' => Payment::businessDate(), 'amount' => '3000',
            'manual_allocations' => 1, 'allocations' => [$fee->id => ''],
        ])->assertSessionHasNoErrors();
        $this->assertSame(5000.0, $owner->balance);
        $this->assertSame(0, $owner->financial_summary['unapplied']);
    }

    public function test_later_allocation_updates_the_display_without_issuing_another_receipt(): void
    {
        $this->actingAs($this->user('admin'));
        $owner = Student::create(['first_name' => 'Test', 'last_name' => 'Learner']);
        $fee = $owner->charges()->create(['description' => 'Tuition', 'amount' => 8000]);
        $receipt = $owner->payments()->create(['or_number' => 'OLD-12', 'amount' => 3000, 'paid_at' => Payment::businessDate(), 'balance_after' => 8000]);
        PaymentLedger::post($receipt, 'post', [], 0, auth()->id(), 'Receipt issued');
        $this->get(route('payments.receipt', $receipt))->assertOk()
            ->assertSeeTextInOrder(['Unapplied', '₱3,000.00'])
            ->assertDontSee('<th>Refunded</th>', false);
        $this->post(route('payments.ledger', [$receipt, 'allocate']), [
            'allocations' => [$fee->id => 3000], 'reason' => 'Apply earlier tuition payment', 'request_key' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('payments', 1);
        $this->assertEquals(8000, $receipt->fresh()->balance_after);
        $this->get(route('payments.receipt', $receipt))->assertOk()
            ->assertDontSee('<th>Refunded</th>', false)
            ->assertDontSee('<th>Unapplied</th>', false)
            ->assertSeeTextInOrder(['Remaining balance', '₱5,000.00'])->assertDontSee('Apply funds');

        $this->post(route('payments.pay', ['student', $owner->id]), [
            'method' => 'cash', 'paid_at' => Payment::businessDate(), 'amount' => '1000',
            'automatic_charge_id' => $fee->id,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(4000, $owner->fresh()->balance);
        $this->get(route('payments.receipt', $receipt))->assertOk()
            ->assertSeeTextInOrder(['Remaining balance', '₱5,000.00']);

        $legacy = $owner->payments()->create(['or_number' => 'OLD-11', 'amount' => 50, 'paid_at' => Payment::businessDate()]);
        $this->get(route('payments.receipt', $legacy))->assertOk()
            ->assertSeeTextInOrder(['Remaining balance', 'Unavailable']);
    }

    public function test_installments_unapplied_funds_refunds_void_and_account_isolation(): void
    {
        $cashier = $this->user('cashier');
        $admin = $this->user('admin');
        $student = Student::create(['first_name' => 'Pat', 'last_name' => 'Learner']);
        $other = Trainee::create(['first_name' => 'Pat', 'last_name' => 'Learner']);
        $a = $student->charges()->create(['amount' => 80, 'description' => 'Tuition']);
        $b = $student->charges()->create(['amount' => 20, 'description' => 'Uniform']);
        $foreign = $other->charges()->create(['amount' => 90, 'description' => 'Course']);
        $url = route('payments.pay', ['student', $student->id]);
        $base = ['paid_at' => Payment::businessDate(), 'method' => 'cash', 'manual_allocations' => 1];
        $this->actingAs($cashier)->post($url, $base + ['amount' => '30.75', 'allocations' => [$a->id => '30.75']])->assertSessionHasNoErrors();
        $this->post($url, $base + ['amount' => '90.00', 'allocations' => [$a->id => '49.25', $b->id => '20.00']])->assertSessionHasNoErrors();
        $p = Payment::latest('id')->firstOrFail();
        $this->assertSame(0.0, $student->balance);
        $this->assertSame(2075, $student->financial_summary['unapplied']);
        $allocation = route('payments.ledger', [$p, 'allocate']);
        $payload = ['request_key' => (string) Str::uuid(), 'reason' => 'Verified charge'];
        $this->post($allocation, $payload + ['allocations' => [$foreign->id => 1]])->assertSessionHasErrors('ledger');
        $this->post($allocation, $payload + ['allocations' => [$a->id => 1]])->assertSessionHasErrors('ledger');
        $this->post($url, $base + ['amount' => 1, 'allocations' => [$foreign->id => 2]])->assertSessionHasErrors('ledger');
        $this->assertDatabaseCount('payments', 2);
        $refund = route('payments.ledger', [$p, 'refund']);
        $data = ['request_key' => (string) Str::uuid(), 'reason' => 'Returned uniform', 'amount' => '40.75', 'refund_method' => 'cash', 'allocations' => [$b->id => '20.00']];
        $this->actingAs($this->user('teacher'))->post($refund, $data)->assertForbidden();
        $this->actingAs($cashier)->post($refund, $data)->assertSessionHas('success');
        $this->post($refund, $data)->assertSessionHasErrors('ledger');
        $this->assertDatabaseCount('financial_requests', 1);
        $this->post(route('payments.reverse', $p), ['reason' => 'Correction'])->assertSessionHas('error');
        $approve = route('payments.review.approve', DB::table('financial_requests')->value('id'));
        $this->post($approve)->assertForbidden();
        $this->actingAs($admin)->post($approve)->assertSessionHas('success');
        $this->post($approve)->assertSessionHas('error');
        $this->assertSame(20.0, $student->balance);
        $this->assertSame(4075, PaymentLedger::refunded($p));
        $this->assertSame(0, $student->financial_summary['unapplied']);
        $this->assertSame(80.0, Payment::collectionsFor($cashier->id, Payment::businessDate())['total']);
        $this->actingAs($cashier)->post($refund, array_replace($data, ['request_key' => (string) Str::uuid(), 'amount' => 91]))->assertSessionHasErrors('ledger');
        $this->get(route('payments.receipt', $p))->assertOk()->assertSee('Returned uniform')->assertDontSee('Request reversal');
        $this->post(route('payments.reverse', $p), ['reason' => 'Correction'])
            ->assertSessionHas('error', 'A refunded receipt cannot be reversed.');
        $first = Payment::oldest('id')->firstOrFail();
        $this->actingAs($cashier)->post(route('payments.reverse', $first), ['reason' => 'Incorrect receipt'])->assertSessionHas('success');
        $this->actingAs($admin)->post(route('payments.approve', $first))->assertSessionHas('success');
        $this->assertSame(50.75, $student->balance);
        $this->get(route('dashboard'))->assertOk()->assertViewHas('d', fn ($d) =>
            $d['withBalance'] === 2 && $d['outstanding'] === 140.75
            && $d['topBalances']->pluck('balance')->all() == [90, 50.75]
        );
        $this->assertSame(3075, $student->financial_summary['voided']);
        $loaded = Student::withLedgerTotals()->findOrFail($student->id);
        $this->assertSame($student->financial_summary, $loaded->financial_summary);
        $this->assertSame($student->balance, $loaded->balance);
        $this->assertSame($student->total_charges, $loaded->total_charges);
        $remainder = array_replace($data, ['amount' => '49.25', 'request_key' => (string) Str::uuid(), 'allocations' => [$a->id => '49.25']]);
        $this->actingAs($cashier)->post($refund, $remainder)->assertSessionHas('success');
        $this->actingAs($admin)->post(route('payments.review.approve', DB::table('financial_requests')->max('id')))->assertSessionHas('success');
        $this->assertSame(100.0, $student->balance);
        $this->assertSame(9000, PaymentLedger::refunded($p));
        $this->get(route('payments.receipt', $p))->assertOk()->assertDontSee('Apply funds')
            ->assertSeeTextInOrder(['Refunded', '₱90.00'])
            ->assertDontSee('<th>Unapplied</th>', false);
        $this->get(route('payments.account', ['student', $student->id]))
            ->assertOk()->assertSeeTextInOrder(['Refunded', '₱90.00']);
        $this->post($url, $base + ['amount' => '1.01', 'allocations' => [$a->id => '1.02']])->assertSessionHasErrors('ledger');
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_legacy_payment_links_lead_to_the_current_ledger(): void
    {
        $this->actingAs($this->user('cashier'));
        $this->get('/payments/migration-summary')->assertRedirect(route('payments.index'));
        $this->get(route('payments.index'))->assertOk()->assertDontSee('migration-summary');
        $this->get(route('payments.reconciliation'))->assertOk();
        $this->actingAs($this->user('teacher'))->get(route('payments.index'))->assertForbidden();
    }

    public function test_dashboard_query_count_does_not_grow_per_learner_or_course(): void
    {
        $this->actingAs($this->user('admin'));
        $course = \App\Models\Course::create(['code' => 'TDC', 'name' => 'Theory', 'required_minutes' => 900]);
        $addPair = function (int $n) use ($course) {
            $student = Student::create(['first_name' => 'Student', 'last_name' => "Sample $n"]);
            $student->charges()->create(['description' => 'Tuition', 'amount' => $n]);
            $trainee = Trainee::create(['first_name' => 'Trainee', 'last_name' => "Sample $n"]);
            $trainee->charges()->create(['description' => 'Course', 'amount' => 10 * $n]);
            $trainee->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => today()]);
        };
        $loadDashboard = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $data = $this->get(route('dashboard'))->assertOk()->viewData('d');
            DB::disableQueryLog();

            return [count(DB::getQueryLog()), $data];
        };

        $addPair(1);
        [$small] = $loadDashboard();
        foreach (range(2, 10) as $n) {
            $addPair($n);
        }
        [$large, $data] = $loadDashboard();
        $this->assertLessThanOrEqual($small, $large);
        $this->assertSame(20, $data['withBalance']);
        $this->assertEquals(605, $data['outstanding']);
        $this->assertEquals([100, 90, 80, 70, 60, 50], $data['topBalances']->pluck('balance')->all());
        $this->assertSame(0, $data['progress']->first()->completed_minutes);

        $this->actingAs($this->user('shs_staff'))->get(route('dashboard'))->assertOk()
            ->assertViewHas('d', fn ($d) => $d['withBalance'] === 10 && $d['outstanding'] == 55);
    }

    public function test_registration_assesses_the_current_price_and_preserves_excess_as_credit(): void
    {
        $trainee = Trainee::create(['first_name'=>'Pat','last_name'=>'Learner']);
        $course = \App\Models\Course::create(['code'=>'TDC','name'=>'Theory','fee'=>'40.15']);
        $this->actingAs($this->user('admin'))->post(route('course-enrollments.store'), [
            'trainee_id'=>$trainee->id, 'course_id'=>$course->id, 'program_type'=>'TDC',
            'enrolled_at'=>today()->toDateString(), 'status'=>'ongoing', 'amount_paid'=>'50.20',
            'or_number'=>'REG-1','payment_method'=>'cash','paid_at'=>today()->toDateString(),
        ])->assertSessionHasNoErrors();
        $course->update(['fee'=>'80.00']);
        $this->assertSame('40.15',$trainee->charges()->sole()->amount);
        $this->assertSame(4015,$trainee->financial_summary['allocated']);
        $this->assertSame(1005,$trainee->financial_summary['unapplied']);
        $this->assertSame(0.0,$trainee->balance);
    }
}
