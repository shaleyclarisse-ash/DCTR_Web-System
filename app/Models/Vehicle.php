<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $guarded = [];

    public function eligibilityIssue(string $date): ?string
    {
        if ($this->status !== 'available') return 'Vehicle is '.($this->status === 'maintenance' ? 'under maintenance' : 'unavailable').'.';
        foreach (['registration','insurance'] as $document) {
            $expiry = $this->{$document.'_expires_on'};
            if (!$expiry) return 'Vehicle '.$document.' expiry needs verification.';
            if ($expiry < $date) return 'Vehicle '.$document.' has expired for the training date.';
        }
        return null;
    }

    public function sessions() { return $this->hasMany(TrainingSession::class); }
}
