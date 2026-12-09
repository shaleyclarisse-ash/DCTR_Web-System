<?php

namespace App\Models;

use App\Models\Concerns\HasAccount;
use App\Models\Concerns\HasPerson;
use Illuminate\Database\Eloquent\Model;

class Trainee extends Model
{
    use HasAccount, HasPerson;

    protected $with = ['person'];
    protected $hidden = ['person','student_permit_no'];

    protected $guarded = [];

    public function user()             { return $this->belongsTo(User::class); }
    public function courseEnrollments() { return $this->hasMany(CourseEnrollment::class); }
}
