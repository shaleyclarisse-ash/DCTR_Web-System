<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TemporaryPasswordMigrationTest extends TestCase
{
    use HistoricalDatabase;

    public function test_upgrade_preserves_only_unexpired_temporary_passwords(): void
    {
        $original = DB::getDefaultConnection();
        $scratch = $this->openHistoricalDatabase('temporary_upgrade');
        try {
            app('migration.repository')->createRepository();
            $target = database_path('migrations/2026_12_19_074323_create_temporary_passwords_table.php');
            foreach (glob(database_path('migrations/*.php')) as $path) {
                if (basename($path) < basename($target)) {
                    (require $path)->up();
                }
            }
            config(['cache.default' => 'database']);
            foreach ([1 => now()->addHour(), 2 => now()->subHour()] as $id => $expires) {
                $email = "legacy{$id}@example.test";
                $hash = Hash::make('regular-password');
                DB::table('users')->insert(['id' => $id, 'name' => 'Legacy', 'email' => $email,
                    'password' => $hash, 'is_active' => true, 'role' => 'cashier']);
                $key = "temporary-login:{$id}:".hash('sha256', $email.'|'.$hash);
                Cache::put($key, ['secret' => Crypt::encryptString('legacy-secret'), 'expires' => $expires->timestamp], 3600);
            }

            (require $target)->up();
            $this->assertDatabaseCount('temporary_passwords', 1);
            $this->travel(2)->days();
            $this->post('/login', ['email' => 'legacy1@example.test', 'password' => 'legacy-secret'])
                ->assertRedirect(route('password.setup'));
        } finally {
            $this->closeHistoricalDatabase('temporary_upgrade', $original, $scratch);
        }
    }
}
