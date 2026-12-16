<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Payment;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierAccessTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        return User::create(['name' => $role, 'email' => $role.'@example.test', 'role' => $role, 'password' => 'test-password', 'is_active' => true]);
    }

    public function test_cashier_can_record_and_receipt_payments_for_both_departments(): void
    {
        $this->actingAs($admin = $this->account('admin'))->get(route('users.create'))->assertOk()->assertSee('Cashier');
        $cashier = $this->account('cashier');
        $this->actingAs($cashier)->get(route('dashboard'))->assertRedirect(route('cashier.dashboard'));
        $this->get(route('cashier.dashboard'))->assertOk()->assertSee('My collections today')
            ->assertDontSee('Daily Reconciliation')->assertDontSee('Daily reconciliation')->assertDontSee('Reconcile drawer');
        $this->get(route('users.index'))->assertForbidden();

        foreach (['student' => Student::class, 'trainee' => Trainee::class] as $type => $model) {
            $owner = $model::create(['first_name' => 'Sample', 'last_name' => 'Learner']);
            $this->get(route('payments.index', ['type' => $type]))->assertOk()->assertSee('Learner');
            $this->post(route('payments.charge', [$type, $owner->id]), ['description' => 'Fee', 'amount' => 100])->assertSessionHasNoErrors();
            $this->assertEquals(0, $owner->balance);
            $this->actingAs($admin)->post(route('payments.review.approve', \Illuminate\Support\Facades\DB::table('financial_requests')->max('id')))->assertSessionHas('success');
            $charge = $owner->charges()->sole();
            $this->actingAs($cashier)->get(route('payments.account', [$type, $owner->id]))
                ->assertOk()->assertSee('apply automatically')
                ->assertSee('name="automatic_charge_id" value="'.$charge->id.'"', false)
                ->assertDontSee('manual_allocations')->assertDontSee('name="allocations[', false);
            $this->post(route('payments.pay', [$type, $owner->id]), [
                'automatic_charge_id' => (string) $charge->id,
                'amount' => 40, 'method' => 'cash', 'paid_at' => Payment::businessDate(),
            ])->assertRedirect(route('payments.account', [$type, $owner->id]));
            $payment = $owner->payments()->sole();
            $this->assertEquals($cashier->id, $payment->received_by);
            $this->assertEquals(60, $owner->balance);
            $this->get(route('payments.receipt', $payment))->assertOk()->assertSee($payment->or_number);
        }
    }

    public function test_charge_due_dates_are_optional_and_cannot_precede_today_in_the_philippines(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-16 16:01:00', 'UTC'));
        $this->actingAs($this->account('cashier'));
        foreach (['student' => Student::class, 'trainee' => Trainee::class] as $type => $model) {
            $owner = $model::create(['first_name' => 'Sample', 'last_name' => 'Learner']);
            $account = route('payments.account', [$type, $owner->id]);
            $url = route('payments.charge', [$type, $owner->id]);
            $data = ['description' => 'Miscellaneous fee', 'amount' => '1000'];
            $this->get($account)->assertOk()->assertSee('name="due_date" type="date" min="2026-12-17"', false);
            $this->from($account)->post($url, $data + ['due_date' => '2026-12-16'])
                ->assertSessionHasErrors('due_date');
            $this->assertDatabaseMissing('financial_requests', [$type.'_id' => $owner->id]);
            foreach (['2026-12-17', '2026-12-18', ''] as $date) {
                $this->post($url, $data + ['due_date' => $date])->assertSessionHasNoErrors()->assertSessionHas('success');
            }
        }
        $this->assertDatabaseCount('financial_requests', 6);
    }

    public function test_account_keeps_failed_charge_and_payment_amounts_in_their_own_forms(): void
    {
        $this->actingAs($this->account('admin'));
        $student = Student::create(['first_name' => 'Sample', 'last_name' => 'Learner']);
        $account = route('payments.account', ['student', $student->id]);

        $this->from($account)->post(route('payments.charge', ['student', $student->id]), [
            'description' => 'Tuition', 'amount' => '8000', 'due_date' => 'invalid',
        ])->assertSessionHasErrors('due_date');
        $page = $this->get($account)->assertOk()
            ->assertSeeInOrder(['Request charge', 'value="8000"', 'id="record-payment"'], false);
        $this->assertSame(1, substr_count($page->getContent(), 'value="8000"'));

        $this->from($account)->post(route('payments.pay', ['student', $student->id]), [
            'amount' => '3000', 'method' => 'cash', 'paid_at' => 'invalid',
        ])->assertSessionHasErrors('paid_at');
        $page = $this->get($account)->assertOk()
            ->assertSeeInOrder(['id="record-payment"', 'value="3000"'], false);
        $this->assertSame(1, substr_count($page->getContent(), 'value="3000"'));
    }

    public function test_only_admin_and_cashier_have_payment_management_access(): void
    {
        foreach (array_keys(User::ROLES) as $role) {
            $this->actingAs($this->account($role));
            if (in_array($role, ['admin', 'cashier'], true)) {
                $this->get(route('payments.index'))->assertOk();
            } else {
                $this->get(route('payments.index'))->assertForbidden();
                $this->post(route('payments.pay', ['student', 1]))->assertForbidden();
            }
        }
    }

    public function test_daily_reconciliation_is_retired_for_cashiers_and_admins(): void
    {
        foreach (['cashier', 'admin'] as $role) {
            $this->actingAs($this->account($role));
            $this->get('/payments/reconciliation')->assertNotFound();
            $this->post('/payments/reconciliation', ['date' => Payment::businessDate(), 'counted_cash' => 0])->assertNotFound();
            $this->get(route('payments.collections'))->assertOk()->assertSee('Net collections')
                ->assertDontSee('Daily Reconciliation')->assertDontSee('Reconcile drawer');
        }
        $this->get(route('payments.reviews'))->assertOk()->assertSee('Financial approvals')->assertDontSee('Drawer differences');
        $this->assertDatabaseCount('cash_reconciliations', 0);
    }

    public function test_previously_closed_dates_still_need_a_reason_and_independent_approval(): void
    {
        $admin = $this->account('admin');
        $cashier = $this->account('cashier');
        $student = Student::create(['first_name' => 'Sample', 'last_name' => 'Payer']);
        $charge = $student->charges()->create(['amount' => 100, 'description' => 'Fee']);
        $url = route('payments.pay', ['student', $student->id]);
        $date = Payment::businessDate();
        $payment = ['paid_at' => $date, 'amount' => 10, 'method' => 'cash', 'automatic_charge_id' => $charge->id];
        $this->actingAs($cashier)->post($url, ['or_number' => 'custom'] + $payment)->assertSessionHasErrors('or_number');
        $this->post($url, ['paid_at' => '2099-01-01'] + $payment)->assertSessionHasErrors('paid_at');
        \Illuminate\Support\Facades\DB::table('cash_reconciliations')->insert([
            'business_date' => $date, 'cashier_id' => $cashier->id, 'counted_cash' => 0,
            'collections' => json_encode(Payment::collectionsFor($cashier->id, $date), JSON_THROW_ON_ERROR),
        ]);
        $this->post($url, $payment)->assertSessionHasErrors('remarks');
        $this->post($url, ['remarks' => 'Late bank confirmation'] + $payment)->assertSessionHas('success');
        $this->assertDatabaseCount('payments', 0);
        $approval = route('payments.review.approve', \Illuminate\Support\Facades\DB::table('financial_requests')->sole()->id);
        $this->post($approval)->assertForbidden();
        $this->actingAs($admin)->get(route('payments.reviews'))->assertOk()->assertSee('Late bank confirmation')
            ->assertSee('Charge #'.$charge->id.' · ₱10.00');
        $this->post($approval)->assertSessionHas('success');
        $this->assertEquals(90, $student->balance);
        $this->post($approval)->assertSessionHas('error');
        $receipt = Payment::sole();
        $this->post(route('payments.reverse', $receipt), ['reason' => 'Incorrect amount'])->assertSessionHas('success');
        $this->post(route('payments.approve', $receipt))->assertForbidden();
        $this->actingAs($cashier)->get(route('cashier.dashboard'))->assertOk()->assertDontSee('Needs review');
        $this->assertDatabaseCount('cash_reconciliations', 1);
        $this->expectException(\Illuminate\Database\QueryException::class);
        Payment::whereKey($receipt->id)->update(['or_number' => 'changed']);
    }

    public function test_backdated_payment_keeps_its_original_philippine_recording_time(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-06 16:05:09', 'UTC'));
        $admin = $this->account('admin');
        $this->actingAs($admin);
        $student = Student::create(['first_name' => 'Sample', 'last_name' => 'Payer']);
        $student->charges()->create(['description' => 'Fee', 'amount' => 100]);
        $this->post(route('payments.pay', ['student', $student->id]), [
            'amount' => 40, 'method' => 'cash', 'paid_at' => '2026-12-05',
            'created_at' => '2026-12-01 00:00:00',
        ])->assertSessionHasNoErrors();

        $payment = $student->payments()->sole();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->travel(2)->days();
        $this->actingAs($admin)->get(route('payments.receipt', $payment))->assertOk()
            ->assertSee('Date and time')->assertSee('Dec 7, 2026 12:05:09 AM')
            ->assertSee('Post · Dec 7, 2026 12:05:09 AM PHT')
            ->assertDontSee('Payment date')->assertDontSee('Recorded at (PHT)');
        $this->get(route('payments.lookup', ['date' => '2026-12-05']))->assertOk()->assertSee('Dec 7, 2026 12:05:09 AM');
        $csv = $this->get(route('reports.show', ['collections', 'export' => 'csv', 'from' => '2026-12-05', 'to' => '2026-12-05']))
            ->assertOk()->streamedContent();
        $this->assertStringContainsString('Dec 7, 2026 12:05:09 AM', $csv);
        $payment->update(['created_at' => null]);
        $this->get(route('payments.receipt', $payment))->assertOk()->assertSee('Unavailable');
    }

    public function test_collections_reject_reversed_dates_including_exports(): void
    {
        $this->actingAs($this->account('admin'));
        $url = route('reports.show', 'collections');
        foreach (['', '&export=print', '&export=csv'] as $suffix) {
            $this->get($url.'?from=2026-12-17&to=2026-12-16'.$suffix)
                ->assertUnprocessable()->assertSee('Choose an end date on or after the start date.')
                ->assertSee('value="2026-12-17"', false)->assertDontSee('TOTAL')->assertDontSee('Export CSV');
        }
        $this->getJson($url.'?from=2026-02-30')->assertUnprocessable()->assertJsonValidationErrors('from');
        $this->get($url.'?from=2026-12-16&to=2026-12-16')->assertOk();
    }

    public function test_receipt_lookup_ignores_capitalization_in_or_numbers_and_payer_names(): void
    {
        $admin = $this->account('admin');
        $this->actingAs($admin);
        $student = Student::create(['first_name' => 'Sam', 'last_name' => 'Rivera']);
        $trainee = Trainee::create(['first_name' => 'Casey', 'last_name' => 'Santos']);
        $payment = ['amount' => 100, 'method' => 'cash', 'paid_at' => '2026-12-16', 'received_by' => $admin->id];
        $student->payments()->create(['or_number' => 'OR-2026-00013'] + $payment);
        $trainee->payments()->create(['or_number' => 'OR-2026-00014'] + $payment);

        foreach (['or-2026-00013', 'Or-2026-00013', '00013', 'rIvErA, SAM'] as $search) {
            $this->get(route('payments.lookup', ['q' => $search]))->assertOk()
                ->assertViewHas('receipts', fn ($rows) => $rows->pluck('or_number')->all() === ['OR-2026-00013']);
        }

        $this->get(route('payments.lookup', ['q' => 'oR-2026 SANTOS']))->assertOk()
            ->assertViewHas('receipts', fn ($rows) => $rows->pluck('or_number')->all() === ['OR-2026-00014']);
    }

    public function test_reversal_preserves_the_receipt_and_updates_collections(): void
    {
        $cashier = $this->account('cashier');
        $admin = $this->account('admin');
        $date = Payment::businessDate();
        $student = Student::create(['first_name' => 'Test', 'last_name' => 'Payer', 'lrn' => '123456789012']);
        $trainee = Trainee::create(['first_name' => 'Driving', 'last_name' => 'Learner', 'lto_client_id' => 'LTO-123']);
        $student->charges()->create(['amount' => 200, 'description' => 'Fee']);
        $this->actingAs($cashier);
        foreach (['cash' => 40, 'gcash' => 15] as $method => $amount) {
            $this->post(route('payments.pay', ['student', $student->id]), [
                'amount' => $amount, 'method' => $method, 'paid_at' => $date,
            ])->assertSessionHasNoErrors();
        }
        $cashOr = $student->payments()->where('method', 'cash')->value('or_number');
        $gcashOr = $student->payments()->where('method', 'gcash')->value('or_number');
        $this->assertSame('OR-'.substr($date, 0, 4).'-00001', $cashOr);
        $this->assertSame('OR-'.substr($date, 0, 4).'-00002', $gcashOr);
        $trainee->payments()->create(['or_number' => 'OTHER', 'amount' => 100, 'method' => 'cash', 'paid_at' => $date, 'received_by' => $admin->id]);
        $this->get(route('payments.index', ['q' => $student->lrn]))->assertViewHas('accounts', fn ($accounts) => $accounts->total() === 1);
        $this->get(route('payments.collections'))->assertOk()->assertDontSee('OTHER')
            ->assertViewHas('summary', fn ($totals) => $totals['total'] == 55 && $totals['receipts'] === 2);
        $this->get(route('payments.index', ['type' => 'trainee', 'q' => $trainee->lto_client_id]))
            ->assertOk()->assertViewHas('accounts', fn ($accounts) => $accounts->first()?->id === $trainee->id);
        $this->get(route('payments.lookup', ['q' => 'Test Payer', 'date' => $date]))->assertSee($cashOr)->assertDontSee('OTHER');
        $this->get(route('payments.lookup', ['q' => $gcashOr]))->assertSee($gcashOr)->assertDontSee($cashOr);
        $payment = Payment::where('or_number', $cashOr)->firstOrFail();
        $this->post(route('payments.reverse', $payment), ['reason' => 'Wrong account'])->assertSessionHas('success');
        $this->get(route('payments.reversals'))->assertOk()->assertSee('Wrong account')->assertDontSee($gcashOr);
        $this->get(route('payments.lookup', ['pending' => 1]))->assertSee($cashOr)->assertDontSee($gcashOr);
        $this->post(route('payments.approve', $payment))->assertForbidden();
        $this->assertEquals(145, $student->balance);
        $this->actingAs($admin)->post(route('payments.approve', $payment))->assertSessionHas('success');
        $this->get(route('payments.reversals'))->assertOk()->assertDontSee($cashOr);
        $this->get(route('payments.reversals', ['status' => 'approved']))->assertOk()->assertSee($cashOr);
        $this->post(route('payments.approve', $payment))->assertSessionHas('error');
        $this->assertEquals(185, $student->balance);
        $this->assertEquals($admin->id, $payment->refresh()->approved_by);
        $this->assertEquals($cashier->id, $payment->requested_by);
        $this->actingAs($cashier)->get(route('payments.receipt', $payment))->assertOk()->assertSee('Reversed')->assertSee('Wrong account')->assertSee('160.00');
        $this->get(route('payments.collections'))->assertOk()
            ->assertViewHas('summary', fn ($current) => $current['total'] == 15 && $current['issued'] === 2 && $current['receipts'] === 1);
    }
}
