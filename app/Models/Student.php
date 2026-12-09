<?php

namespace App\Models;

use App\Models\Concerns\HasAccount;
use App\Models\Concerns\HasPerson;
use App\Support\Options;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasAccount, HasPerson;

    protected $with = ['person'];
    protected $hidden = ['person'];

    protected $guarded = [];
    protected $casts = [
        'learner_classifications' => 'array',
        'documents_submitted' => 'array',
        'permanent_address_same_as_current' => 'boolean',
    ];

    public function user()        { return $this->belongsTo(User::class); }
    public function enrollments() { return $this->hasMany(Enrollment::class); }

    public function currentEnrollment()
    {
        $active = AcademicTerm::active();
        return $this->hasOne(Enrollment::class)->where('status', 'enrolled')
            ->when($active, fn ($q) => $q->where('academic_term_id', $active->id),
                fn ($q) => $q->forSchoolYear(Options::schoolYear()))
            ->orderByDesc(AcademicTerm::select('semester')->whereColumn('academic_terms.id', 'enrollments.academic_term_id'))
            ->latest('enrollments.id');
    }
}
