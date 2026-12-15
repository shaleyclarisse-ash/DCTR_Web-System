<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    protected $primaryKey = 'user_id';
    protected $fillable = ['user_id'];
    public $incrementing = false;
    public $timestamps = false;

    public function user() { return $this->belongsTo(User::class); }

    public function schedules()
    {
        return $this->hasMany(ClassSchedule::class, 'teacher_id', 'user_id');
    }

    public function advisedSections()
    {
        return $this->hasMany(Section::class, 'adviser_id', 'user_id');
    }

    public static function choices(?int $existing = null): array
    {
        return User::whereIn('id', static::select('user_id'))->where(fn ($q) => $q
            ->where(fn ($active) => $active->assignedRole('teacher')->where('is_active',true))
            ->orWhere('id',$existing))->orderBy('name')->get()
            ->mapWithKeys(fn ($u) => [$u->id => "$u->name ($u->email)"])->all();
    }
}
