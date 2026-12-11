<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Run before the outstanding December 10 migrations on an older installation.
        // Per-schema revocations cannot cancel global grants made by the same creator.
        DB::unprepared(<<<'SQL'
            DO $guard$
            DECLARE grantee text;
            BEGIN
                FOREACH grantee IN ARRAY ARRAY['PUBLIC', 'anon', 'authenticated'] LOOP
                    IF grantee <> 'PUBLIC' AND to_regrole(grantee) IS NULL THEN CONTINUE; END IF;
                    EXECUTE format('ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON TABLES FROM %s', grantee);
                    EXECUTE format('ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON SEQUENCES FROM %s', grantee);
                END LOOP;
                IF EXISTS (
                    SELECT 1 FROM pg_default_acl d CROSS JOIN LATERAL aclexplode(d.defaclacl) a
                    WHERE d.defaclrole = current_user::regrole AND d.defaclnamespace = 0
                      AND d.defaclobjtype IN ('r','S')
                      AND (a.grantee = 0 OR a.grantee IN (SELECT oid FROM pg_roles WHERE rolname IN ('anon','authenticated')))
                ) THEN
                    RAISE EXCEPTION 'Global API grants override public-schema creation defaults. Review migration role privileges before continuing.';
                END IF;
            END $guard$;
            SQL);
    }

    public function down(): void
    {
        // Historic default ACLs are deployment-specific.
    }
};
