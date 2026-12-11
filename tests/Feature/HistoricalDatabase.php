<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;

trait HistoricalDatabase
{
    private function openHistoricalDatabase(string $alias): ?string
    {
        $settings = DB::connection()->getConfig();
        unset($settings['name']);
        $scratch = null;
        if ($settings['driver'] === 'sqlite') {
            $settings['database'] = ':memory:';
        } else {
            $scratch = 'dctr_history_'.bin2hex(random_bytes(8));
            DB::statement("CREATE DATABASE $scratch");
            $settings['database'] = $scratch;
        }
        $settings['url'] = null;
        config(["database.connections.$alias" => $settings]);
        DB::setDefaultConnection($alias);

        return $scratch;
    }

    private function closeHistoricalDatabase(string $alias, string $original, ?string $scratch): void
    {
        DB::purge($alias);
        DB::setDefaultConnection($original);
        if ($scratch !== null) {
            DB::statement("DROP DATABASE $scratch");
        }
    }
}
