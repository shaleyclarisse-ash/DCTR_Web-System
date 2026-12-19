<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class TemporaryPassword
{
    private static function key(User $user): string
    {
        return 'temporary-login:'.$user->id.':'.hash('sha256', $user->email.'|'.$user->getAuthPassword());
    }

    public static function issue(User $user): void
    {
        DB::table('temporary_passwords')->insert([
            'user_id' => $user->id,
            'account_key' => self::key($user),
            'secret' => Crypt::encryptString(Str::random(16)),
        ]);
        Audit::record('access', 'temporary.issued', 'user', $user->id);
        self::handoff($user);
    }

    public static function revoke(User $user): void
    {
        DB::table('temporary_passwords')->where('user_id', $user->id)->delete();
    }

    public static function available(iterable $users): array
    {
        $keys = [];
        foreach ($users as $user) {
            $keys[] = self::key($user);
        }

        return DB::table('temporary_passwords')->whereIn('account_key', $keys)->pluck('user_id')->all();
    }

    public static function handoff(User $user): void
    {
        session()->flash('temporary_handoff', [
            'actor' => auth()->id(),
            'user' => $user->id,
            'until' => now()->addMinutes(2)->timestamp,
            'key' => self::key($user),
        ]);
    }

    public static function takeHandoff(): ?array
    {
        $ticket = session()->pull('temporary_handoff');
        if (! $ticket || $ticket['actor'] !== auth()->id() || now()->timestamp >= $ticket['until']) {
            return null;
        }
        $user = User::find($ticket['user']);
        if (! $user?->is_active || self::key($user) !== $ticket['key']) {
            return null;
        }
        $secret = DB::table('temporary_passwords')->where('account_key', $ticket['key'])->value('secret');
        if ($secret === null) {
            return null;
        }

        return [
            'email' => $user->email,
            'password' => Crypt::decryptString($secret),
        ];
    }

    public static function redeem(string $email, #[\SensitiveParameter] string $password): bool
    {
        return DB::transaction(function () use ($email, $password) {
            $user = User::where('email', $email)->where('is_active', true)->lockForUpdate()->first();
            if (! $user) {
                return false;
            }
            $credential = DB::table('temporary_passwords')->where('account_key', self::key($user));
            $secret = $credential->value('secret');
            if ($secret === null || ! hash_equals(Crypt::decryptString($secret), $password)) {
                return false;
            }
            if (! $credential->delete()) {
                return false;
            }
            Audit::record('access', 'temporary.used', 'user', $user->id, actor: $user->id);
            session()->regenerate(true);
            session()->put('password_setup', [
                'user' => $user->id,
                'key' => self::key($user),
                'expires' => now()->addMinutes(15)->timestamp,
                'used' => hash('sha256', $password),
            ]);

            return true;
        });
    }

    public static function setupUser(bool $lock = false): ?User
    {
        $setup = session('password_setup');
        if (($setup['expires'] ?? 0) <= now()->timestamp) {
            return null;
        }
        $user = User::where('is_active', true)->when($lock, fn ($query) => $query->lockForUpdate())->find($setup['user']);

        return $user && self::key($user) === $setup['key'] ? $user : null;
    }
}
