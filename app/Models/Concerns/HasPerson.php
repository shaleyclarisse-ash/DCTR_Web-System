<?php

namespace App\Models\Concerns;

use App\Models\Person;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasPerson
{
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class)->withDefault();
    }

    // Preserve the property names used by the registration forms, workbooks
    // and existing model callers. Only Person persists these attributes.
    public function getAttribute($key)
    {
        return in_array($key, Person::FIELDS, true)
            ? $this->person->getAttribute($key)
            : parent::getAttribute($key);
    }

    public function setAttribute($key, $value)
    {
        if (in_array($key, Person::FIELDS, true)) {
            $this->person->setAttribute($key, $value);

            return $this;
        }

        return parent::setAttribute($key, $value);
    }

    public function save(array $options = [])
    {
        $changes = $this->relationLoaded('person') ? $this->person->getDirty() : [];
        if (! $changes && ($this->exists || $this->person_id)) {
            return parent::save($options);
        }

        return $this->getConnection()->transaction(function () use ($changes, $options) {
            // A match or an edit in the other department may have committed
            // since this model was loaded. Apply only the submitted changes.
            $personId = $this->exists
                ? static::without('person')->lockForUpdate()->findOrFail($this->getKey())->person_id
                : $this->person_id;
            $person = $personId ? Person::lockForUpdate()->findOrFail($personId) : new Person;
            $person->fill($changes)->saveOrFail();
            $this->person()->associate($person);

            return parent::save($options);
        });
    }

    public function scopeMatchingProfile(Builder $query, string $term, array $local = [], array $additionalPersonal = []): Builder
    {
        return $query->where(function ($profile) use ($term, $local, $additionalPersonal) {
            $profile->whereHas('person', function ($person) use ($term, $additionalPersonal) {
                $person->where(function ($names) use ($term, $additionalPersonal) {
                    foreach (['first_name', 'middle_name', 'last_name', ...$additionalPersonal] as $column) {
                        $names->orWhere($column, 'like', "%{$term}%");
                    }
                });
            });
            foreach ($local as $column) {
                $profile->orWhere($column, 'like', "%{$term}%");
            }
        });
    }

    public function scopeInNameOrder(Builder $query): Builder
    {
        foreach (['last_name', 'first_name'] as $field) {
            $query->orderBy(Person::select($field)->whereColumn('persons.id', $this->qualifyColumn('person_id')));
        }

        return $query->orderBy($this->qualifyColumn('id'));
    }
}
