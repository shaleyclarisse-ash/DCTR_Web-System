<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Instructor extends Model
{
    protected $guarded = [];

    protected $attributes = ['name'=>''];
    protected $with = ['user'];

    public function getNameAttribute($legacy): string
    {
        return $this->user?->name ?: (trim(implode(' ',array_filter([$this->first_name,$this->middle_name,$this->last_name]))) ?: $legacy);
    }

    public function scopeMatchingName($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            foreach (['name','first_name','middle_name','last_name'] as $field) {
                $q->orWhere($field,'like',"%{$term}%");
            }
            $q->orWhereHas('user', fn ($account) => $account->where('name','like',"%{$term}%"));
        });
    }

    public function eligibilityIssue(string $date): ?string
    {
        if ($this->status !== 'active') return 'Instructor is inactive.';
        if (blank($this->accreditation_no) || !$this->accreditation_expires_on) return 'Instructor accreditation needs verification.';
        return $this->accreditation_expires_on < $date ? 'Instructor accreditation has expired for the training date.' : null;
    }

    public function user()     { return $this->belongsTo(User::class); }
    public function sessions() { return $this->hasMany(TrainingSession::class); }
}
