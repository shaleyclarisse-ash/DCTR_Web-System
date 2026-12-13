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
        $approve = route('payments.review.approve', DB::table('financial_requests')->value('id'));
        $this->post($approve)->assertForbidden();
        $this->actingAs($admin)->post($approve)->assertSessionHas('success');
        $this->post($approve)->assertSessionHas('error');
        $this->assertSame(20.0, $student->balance);
        $this->assertSame(4075, PaymentLedger::refunded($p));
        $this->assertSame(0, $student->financial_summary['unapplied']);
        $this->assertSame(80.0, Payment::collectionsFor($cashier->id, Payment::businessDate())['total']);
        $this->actingAs($cashier)->post($refund, array_replace($data, ['request_key' => (string) Str::uuid(), 'amount' => 91]))->assertSessionHasErrors('ledger');
        $this->get(route('payments.receipt', $p))->assertOk()->assertSee('Returned uniform');
        $first = Payment::oldest('id')->firstOrFail();
        $this->actingAs($cashier)->post(route('payments.reverse', $first), ['reason' => 'Incorrect receipt'])->assertSessionHas('success');
        $this->actingAs($admin)->post(route('payments.approve', $first))->assertSessionHas('success');
        $this->assertSame(50.75, $student->balance);
        $this->get(route('dashboard'))->assertOk()->assertViewHas('d', fn ($d) =>
            $d['withBalance'] === 2 && $d['outstanding'] === 140.75
            && $d['topBalances']->pluck('balance')->all() == [90, 50.75]
        );
        $this->assertSame(3075, $student->financial_summary['voided']);
        $remainder = array_replace($data, ['amount' => '49.25', 'request_key' => (string) Str::uuid(), 'allocations' => [$a->id => '49.25']]);
        $this->actingAs($cashier)->post($refund, $remainder)->assertSessionHas('success');
        $this->actingAs($admin)->post(route('payments.review.approve', DB::table('financial_requests')->max('id')))->assertSessionHas('success');
        $this->assertSame(100.0, $student->balance);
        $this->assertSame(9000, PaymentLedger::refunded($p));
        $this->get(route('payments.migration-summary'))->assertOk();
        $this->get(route('payments.account', ['student', $student->id]))
            ->assertOk()->assertSeeTextInOrder(['Refunded', '₱90.00']);
        $this->post($url, $base + ['amount' => '1.01', 'allocations' => [$a->id => '1.02']])->assertSessionHasErrors('ledger');
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_reconciliation_distinguishes_current_receipts_from_historical_totals(): void
    {
        $cashier = $this->user('cashier');
        $student = Student::create(['first_name' => 'Test', 'last_name' => 'Student']);
        $trainee = Trainee::create(['first_name' => 'Test', 'last_name' => 'Trainee']);
        $charge = $student->charges()->create(['description' => 'Tuition', 'amount' => '100.00']);
        $receipt = $student->payments()->create(['or_number' => 'S-101', 'amount' => '80.15', 'paid_at' => today()]);
        PaymentLedger::post($receipt, 'allocate', [$charge->id => '20.00'], 0, $cashier->id, 'Tuition');
        PaymentLedger::post($receipt, 'refund', [], 1000, $cashier->id, 'Return', null, 'cash');
        $trainee->payments()->create(['or_number' => 'T-201', 'amount' => '25.00', 'paid_at' => today()]);
        $trainee->payments()->create(['or_number' => 'T-void', 'amount' => '40.00', 'paid_at' => today(), 'reversed_at' => now()]);
        $trainee->delete();
        DB::table('financial_migration_totals')->where('department', 'student')->update(['unapplied' => 9100]);
        DB::table('enrollment_fee_reviews')->insert(['student_id' => $student->id, 'enrollment_id' => 92, 'legacy_fee' => 123]);

        $url = route('payments.migration-summary');
        $this->actingAs($cashier)->get($url)->assertOk()->assertSee('₱75.15')->assertSee('₱50.15')
            ->assertSee('₱91.00')->assertSee('Missing learner profile')->assertDontSee('T-void')
            ->assertSee('₱123.00')->assertSee(route('payments.receipt', $receipt));
        $this->get($url.'?department=student')->assertOk()->assertSee('S-101')->assertDontSee('T-201');
        $this->get($url.'?department=trainee')->assertOk()->assertSee('T-201')->assertDontSee('S-101');
        PaymentLedger::post($receipt, 'allocate', [$charge->id => '50.15'], 0, $cashier->id, 'Tuition');
        $this->get($url.'?department=student')->assertOk()->assertSee('No receipts awaiting allocation.')->assertSee('₱91.00');
        $this->actingAs($this->user('teacher'))->get($url)->assertForbidden();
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
