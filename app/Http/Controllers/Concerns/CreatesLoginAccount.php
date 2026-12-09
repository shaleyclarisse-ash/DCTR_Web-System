<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Lets student / trainee forms optionally create a portal login. */
trait CreatesLoginAccount
{
    protected function loginFields(string $role): array
    {
        return [
            ['name' => 'create_account', 'label' => "Create a $role portal login", 'type' => 'checkbox',
                'rules' => 'nullable|boolean', 'virtual' => true, 'col' => 12],
            ['name' => 'login_email', 'label' => 'Portal login email (leave blank to use the contact email)',
                'type' => 'email', 'rules' => 'nullable|email|max:255', 'virtual' => true],
        ];
    }

    protected function checkAccount(array $data, ?Model $record): void
    {
        if (empty($data['create_account']) || $record?->user_id) {
            return;
        }
        $email = $data['login_email'] ?? (array_key_exists('email', $data) ? $data['email'] : $record?->email);
        if (blank($email)) {
            throw ValidationException::withMessages(['email' => 'Email is required to create a login account.']);
        }
        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages(['login_email' => 'This email already has an account. Enter a separate portal login email.']);
        }
    }

    protected function createAccount(Model $record, array $data, string $role): ?string
    {
        if (empty($data['create_account']) || $record->user_id) {
            return null;
        }

        $password = Str::random(8);
        $user = User::create([
            'name'      => trim($record->first_name.' '.$record->last_name),
            'email'     => $data['login_email'] ?? $record->email,
            'password'  => $password,
            'role'      => $role,
            'is_active' => true,
        ]);
        $record->update(['user_id' => $user->id]);

        return "Login created for {$user->email} - temporary password: {$password}";
    }
}
