<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class TemporaryPassword
{
    private static function key(User $user): string
    {
        return 'temporary-login:'.$user->id.':'.hash('sha256', $user->email.'|'.$user->getAuthPassword());
    }

    // Only the encrypted, expiring handoff can be revealed. The account's
    // regular password hash never authenticates a temporary password.
    public static function issue(User $user): void
    {
        $expires = now()->addDay();
        $entry = [
            'secret' => Crypt::encryptString(Str::random(16)),
            'expires' => $expires->timestamp,
        ];
        throw_unless(Cache::put(self::key($user), $entry, $expires), \RuntimeException::class, 'Could not create a temporary password.');
        Audit::record('access', 'temporary.issued', 'user', $user->id);
        self::handoff($user);
    }

    public static function revoke(User $user): void
    {
        Cache::forget(self::key($user));
    }

    public static function expirations(iterable $users): array
    {
        $keys = [];
        foreach ($users as $user) {
            $keys[$user->id] = self::key($user);
        }
        $entries = Cache::many(array_values($keys));
        $result = [];
        foreach ($keys as $id => $key) {
            $expires = $entries[$key]['expires'] ?? 0;
            if ($expires > now()->timestamp) {
                $result[$id] = $expires;
            }
        }

        return $result;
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
        $entry = Cache::get($ticket['key']);
        if (($entry['expires'] ?? 0) <= now()->timestamp) {
            return null;
        }

        return [
            'email' => $user->email,
            'password' => Crypt::decryptString($entry['secret']),
            'expires' => $entry['expires'],
        ];
    }

    public static function redeem(string $email, #[\SensitiveParameter] string $password): bool
    {
        return DB::transaction(function () use ($email, $password) {
            $user = User::where('email', $email)->where('is_active', true)->lockForUpdate()->first();
            if (! $user) {
                return false;
            }
            $entry = Cache::get(self::key($user));
            if (($entry['expires'] ?? 0) <= now()->timestamp || ! hash_equals(Crypt::decryptString($entry['secret']), $password)) {
                return false;
            }
            if (! Cache::forget(self::key($user))) {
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
