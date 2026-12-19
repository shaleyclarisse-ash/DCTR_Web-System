<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('temporary_passwords', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('account_key')->unique();
            $table->text('secret');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE public.temporary_passwords ENABLE ROW LEVEL SECURITY');
            $roles = DB::table('pg_catalog.pg_roles')->whereIn('rolname', ['anon', 'authenticated'])->pluck('rolname')->all();
            DB::statement('REVOKE ALL ON public.temporary_passwords FROM '.implode(', ', ['PUBLIC', ...$roles]));
        }

        // Transfer only live, unused credentials from the former 24-hour cache.
        DB::table('users')->select('id', 'email', 'password')->where('is_active', true)->lockForUpdate()->chunkById(200, function ($users) {
            $keys = [];
            foreach ($users as $user) {
                $keys[$user->id] = 'temporary-login:'.$user->id.':'.hash('sha256', $user->email.'|'.$user->password);
            }
            $entries = Cache::many(array_values($keys));
            foreach ($keys as $id => $key) {
                $entry = $entries[$key] ?? null;
                if (isset($entry['secret']) && ($entry['expires'] ?? 0) > now()->timestamp) {
                    DB::table('temporary_passwords')->insert([
                        'user_id' => $id, 'account_key' => $key, 'secret' => $entry['secret'],
                    ]);
                    Cache::forget($key);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('temporary_passwords');
    }
};
