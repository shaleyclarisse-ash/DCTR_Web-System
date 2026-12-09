<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    public function classroom() { return $this->belongsTo(Room::class, 'room_id'); }
    public function getRoomAttribute($legacy) { return $this->room_id ? $this->classroom?->code : $legacy; }
    public function adviserProfile() { return $this->belongsTo(Teacher::class, 'adviser_id', 'user_id'); }
    public function adviserAccount() { return $this->belongsTo(User::class, 'adviser_id'); }
    public function getAdviserAttribute($legacy) { return $this->adviser_id ? $this->adviserAccount?->name : $legacy; }

    protected $guarded = [];

    public function enrollments() { return $this->hasMany(Enrollment::class); }
    public function schedules()   { return $this->hasMany(ClassSchedule::class); }

    public function getLabelAttribute(): string
    {
        return "Gr {$this->grade_level} {$this->strand} - {$this->name}";
    }
}
