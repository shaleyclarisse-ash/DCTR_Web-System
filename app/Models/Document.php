<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $guarded = [];

    public function documentable() { return $this->morphTo(); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
