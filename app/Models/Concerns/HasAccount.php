<?php

namespace App\Models\Concerns;

use App\Models\Charge;
use App\Models\Document;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Trainee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Shared by Student and Trainee: financial account + documents + display name. */
trait HasAccount
{
    protected function performUpdate(Builder $query)
    {
        $contacts = array_intersect_key($this->getDirty(), array_flip(['email', 'contact_no']));
        if (! $contacts) {
            return parent::performUpdate($query);
        }

        return DB::transaction(function () use ($query, $contacts) {
            $saved = parent::performUpdate($query);
            if ($saved) {
                $student = $this instanceof Student;
                $counterpart = DB::table('shared_profiles')->where($student ? 'student_id' : 'trainee_id', $this->id)
                    ->value($student ? 'trainee_id' : 'student_id');
                if ($counterpart) {
                    $model = $student ? Trainee::class : Student::class;
                    $model::whereKey($counterpart)->update($contacts);
                }
            }
            return $saved;
        });
    }

    public function charges()
    {
        return $this->morphMany(Charge::class, 'payable');
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable')->posted();
    }

    public function documents()
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function getTotalChargesAttribute(): float
    {
        return (float) $this->charges()->sum('amount');
    }

    public function getTotalPaidAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function getBalanceAttribute(): float
    {
        return $this->total_charges - $this->total_paid;
    }

    public function getFullNameAttribute(): string
    {
        $middle = $this->middle_name ?: $this->middle_initial;

        return trim("{$this->last_name}, {$this->first_name} {$middle}");
    }
}
