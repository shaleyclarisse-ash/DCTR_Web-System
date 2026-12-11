<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostgresSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_schema_is_closed_to_supabase_client_roles(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL catalog and role checks.');
        }

        $this->assertSame(60, (int) DB::scalar("SELECT count(*) FROM pg_class WHERE relnamespace='public'::regnamespace AND relkind='r' AND relrowsecurity"));
        $this->assertSame(0, (int) DB::scalar("SELECT count(*) FROM pg_trigger WHERE NOT tgisinternal AND tgenabled <> 'O' AND tgrelid IN (SELECT oid FROM pg_class WHERE relnamespace='public'::regnamespace)"));

        DB::statement('CREATE TABLE public.dctr_acl_probe (id bigserial PRIMARY KEY)');
        foreach (['anon', 'authenticated'] as $role) {
            $this->assertNotNull(DB::scalar('SELECT to_regrole(?)', [$role]), 'Create the synthetic Supabase roles in the isolated cluster.');
            $this->assertSame(0, (int) DB::scalar("SELECT count(*) FROM pg_class WHERE relnamespace='public'::regnamespace AND
                ((relkind='r' AND has_table_privilege(?, oid, 'SELECT,INSERT,UPDATE,DELETE,TRUNCATE,REFERENCES,TRIGGER,MAINTAIN'))
                OR (relkind='S' AND has_sequence_privilege(?, oid, 'USAGE,SELECT,UPDATE')))", [$role, $role]));
            try {
                DB::transaction(function () use ($role) {
                    DB::statement("SET LOCAL ROLE $role");
                    DB::select('SELECT id FROM public.students LIMIT 0');
                });
                $this->fail("Unexpected learner table access for $role.");
            } catch (QueryException $exception) {
                $this->assertSame('42501', $exception->getCode());
            }
        }
    }
}
