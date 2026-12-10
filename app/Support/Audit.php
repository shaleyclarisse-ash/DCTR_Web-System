<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Audit
{
    public static function record(string $module, string $action, string $type, int|string|null $id, array $changes = [], ?int $actor = null): void
    {
        DB::table('audit_logs')->insert(['user_id' => $actor ?? auth()->id(), 'module' => $module, 'action' => $action,
            'record_type' => $type, 'record_id' => $id, 'changes' => $changes ? json_encode($changes, JSON_THROW_ON_ERROR) : null, 'created_at' => now()]);
    }
}
