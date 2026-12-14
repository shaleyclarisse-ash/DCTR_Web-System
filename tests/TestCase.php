<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        // Switching test identities represents a new login with its own password fingerprint.
        $guard ??= auth()->getDefaultDriver();
        if (auth()->guard($guard)->id() !== $user->getAuthIdentifier()) {
            session()->forget('password_hash_'.$guard);
        }

        return parent::actingAs($user, $guard);
    }

    protected function term(string $year, string $semester = '1st'): \App\Models\AcademicTerm
    {
        return \App\Models\AcademicTerm::firstOrCreate(['school_year' => str_replace('/', '-', $year), 'semester' => $semester]);
    }
}
