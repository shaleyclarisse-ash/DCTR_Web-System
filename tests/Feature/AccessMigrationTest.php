<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccessMigrationTest extends TestCase
{
    public function test_existing_accounts_keep_exactly_their_legacy_assignment(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.access_upgrade' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('access_upgrade');
        try {
            $target = database_path('migrations/2026_12_10_080000_create_access_and_audit_tables.php');
            foreach (glob(database_path('migrations/*.php')) as $path) {
                if (basename($path) < basename($target)) {
                    (require $path)->up();
                }
            }
            DB::table('users')->insert(['id' => 91, 'name' => 'Legacy', 'email' => 'legacy@example.test', 'password' => 'stored-hash', 'is_active' => false, 'role' => 'teacher']);
            DB::table('teachers')->insert(['user_id' => 91]);
            (require $target)->up();
            $this->assertDatabaseHas('users', ['id' => 91, 'password' => 'stored-hash', 'is_active' => false]);
            $this->assertDatabaseHas('teachers', ['user_id' => 91]);
            $this->assertDatabaseCount('role_user', 1);
            $this->assertDatabaseHas('role_user', ['user_id' => 91, 'role_id' => DB::table('roles')->where('name', 'teacher')->value('id')]);
            $this->assertDatabaseCount('audit_logs', 0);
        } finally {
            DB::purge('access_upgrade');
            DB::setDefaultConnection($original);
        }
    }
}
