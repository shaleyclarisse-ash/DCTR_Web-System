<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DO $security$
            DECLARE
                app_table record;
            BEGIN
                IF to_regrole('anon') IS NULL OR to_regrole('authenticated') IS NULL THEN
                    RETURN;
                END IF;

                FOR app_table IN
                    SELECT c.relname
                    FROM pg_catalog.pg_class AS c
                    WHERE c.relnamespace = 'public'::regnamespace
                      AND c.relkind IN ('r', 'p')
                      AND NOT EXISTS (
                          SELECT 1 FROM pg_catalog.pg_depend AS d
                          WHERE d.classid = 'pg_class'::regclass
                            AND d.objid = c.oid AND d.deptype = 'e'
                      )
                    ORDER BY c.relname
                LOOP
                    EXECUTE format('ALTER TABLE ONLY public.%I ENABLE ROW LEVEL SECURITY', app_table.relname);
                    EXECUTE format('REVOKE ALL PRIVILEGES ON TABLE public.%I FROM PUBLIC, anon, authenticated', app_table.relname);
                END LOOP;
            END
            $security$;
            SQL);
    }

    public function down(): void
    {
        // Previous per-table grants and policies cannot be reconstructed on rollback.
    }
};
