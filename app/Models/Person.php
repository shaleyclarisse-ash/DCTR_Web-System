<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Person extends Model
{
    use SoftDeletes;

    public const ADDRESS_PARTS = ['house_no', 'street_name', 'barangay', 'city', 'province', 'region', 'country', 'zip_code'];

    public const FIELDS = [
        'first_name', 'middle_name', 'last_name', 'birthdate', 'sex', 'place_of_birth',
        'email', 'contact_no', 'address', ...self::ADDRESS_PARTS,
    ];

    protected $table = 'persons';

    protected $fillable = self::FIELDS;

    protected $casts = ['birthdate' => 'date:Y-m-d'];

    public function setBirthdateAttribute($value): void
    {
        $this->attributes['birthdate'] = filled($value) ? $this->asDateTime($value)->toDateString() : null;
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function trainee(): HasOne
    {
        return $this->hasOne(Trainee::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Person $person) {
            if ($person->isDirty(self::ADDRESS_PARTS)) {
                $parts = array_filter($person->only(self::ADDRESS_PARTS), fn ($value) => filled($value));
                $person->address = $parts ? implode(', ', $parts) : null;
            }
        });
    }
}
