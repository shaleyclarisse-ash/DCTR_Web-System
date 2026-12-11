<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PaymentLedgerConcurrencyTest extends TestCase
{
    public function test_competing_receipts_cannot_both_pay_the_same_installment(): void
    {
        $original = DB::getDefaultConnection();
        $settings = config("database.connections.$original");
        $sqlite = $settings['driver'] === 'sqlite';
        $scratch = 'dctr_race_'.bin2hex(random_bytes(8));
        $barrier = tempnam(sys_get_temp_dir(), 'ledger');
        $settings['url'] = null;
        $settings['database'] = $sqlite ? tempnam(sys_get_temp_dir(), 'ledgerdb') : $scratch;
        if (! $sqlite) {
            DB::statement("CREATE DATABASE $scratch");
        }
        config(['database.connections.race' => $settings]);
        DB::setDefaultConnection('race');
        $workers = [];
        try {
            $this->artisan('migrate', ['--database' => 'race', '--force' => true])->assertSuccessful();
            $owner = Student::create(['first_name' => 'Concurrent', 'last_name' => 'Payment']);
            $charge = $owner->charges()->create(['amount' => 80, 'description' => 'Tuition']);
            $cashier = User::create(['name' => 'Cashier', 'email' => 'race@example.test', 'password' => 'test-password', 'role' => 'cashier']);
            $script = <<<'PHP'
            require 'vendor/autoload.php';
            $app=require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            config(['database.connections.race'=>json_decode(getenv('RACE_CONNECTION'),true)]);
            Illuminate\Support\Facades\DB::setDefaultConnection('race');
            $payment=App\Models\Payment::findOrFail($argv[1]);
            touch($argv[4].$argv[1]);
            while (filesize($argv[4])===0) {usleep(1000);clearstatcache();}
            try {
                App\Support\PaymentLedger::post($payment,'allocate',[$argv[2]=>'80.00'],0,$argv[3],'Concurrency test');
            } catch (Illuminate\Validation\ValidationException $e) {exit(3);}
            PHP;
            foreach ([1, 2] as $i) {
                $payment = $owner->payments()->create(['or_number' => "RACE-$i", 'amount' => 80, 'paid_at' => today()]);
                $process = new Process([PHP_BINARY, '-r', $script, (string) $payment->id, (string) $charge->id, (string) $cashier->id, $barrier], base_path(), ['RACE_CONNECTION' => json_encode($settings)]);
                $process->start();
                $workers[$payment->id] = $process;
            }
            $deadline = microtime(true) + 20;
            foreach ($workers as $id => $process) {
                while (! file_exists($barrier.$id) && $process->isRunning() && microtime(true) < $deadline) {
                    usleep(10000);
                }
                $this->assertFileExists($barrier.$id);
            }
            file_put_contents($barrier, 'go');
            $codes = [];
            foreach ($workers as $process) {
                $codes[] = $process->wait();
            }
            sort($codes);
            $this->assertSame([0, 3], $codes);
            $this->assertSame(0.0, $owner->balance);
            $this->assertSame(8000, $owner->financial_summary['unapplied']);
        } finally {
            foreach ($workers as $id => $process) {
                $process->stop();
                if (file_exists($barrier.$id)) {
                    unlink($barrier.$id);
                }
            }
            unlink($barrier);
            DB::purge('race');
            DB::setDefaultConnection($original);
            if ($sqlite) {
                unlink($settings['database']);
            } else {
                DB::statement("DROP DATABASE $scratch");
            }
        }
    }
}
