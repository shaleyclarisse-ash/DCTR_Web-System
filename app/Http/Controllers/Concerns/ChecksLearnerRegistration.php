<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Person;
use Illuminate\Validation\ValidationException;

trait ChecksLearnerRegistration
{
    protected function checkNewLearner(array $data, string $department): void
    {
        if (request()->boolean('distinct_person')) {
            return;
        }

        $candidates = Person::query()->where(function ($scope) use ($department) {
            $scope->whereHas($department);
            if (request()->user()->hasRole('admin')) {
                $scope->orWhereHas($department === 'student' ? 'trainee' : 'student');
            }
        })->where(function ($matches) use ($data) {
            $matches->where(function ($name) use ($data) {
                $name->whereRaw('lower(first_name) = lower(?)', [$data['first_name']])
                    ->whereRaw('lower(last_name) = lower(?)', [$data['last_name']]);
            });
            if (filled($data['email'] ?? null) && filled($data['birthdate'] ?? null)) {
                $matches->orWhere(fn ($contact) => $contact->whereRaw('lower(email) = lower(?)', [$data['email']])
                    ->whereDate('birthdate', $data['birthdate']));
            }
        });

        if ($candidates->exists()) {
            throw ValidationException::withMessages([
                'distinct_person' => 'A possible match exists in the records you can access. Review the existing profile before registering another person.',
            ]);
        }
    }
}
