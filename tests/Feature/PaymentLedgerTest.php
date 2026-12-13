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
