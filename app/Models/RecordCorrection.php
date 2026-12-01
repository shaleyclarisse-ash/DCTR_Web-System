<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecordCorrection extends Model
{
    protected $guarded = [];
    public function learner() { return $this->morphTo(); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
