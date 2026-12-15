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

    public function advisorySection()
    {
        return $this->hasOne(Section::class, 'adviser_id', 'user_id');
    }

    public static function choices(?int $existing = null, bool $forAdvisory = false): array
    {
        $profiles = static::select('user_id');
        if ($forAdvisory) {
            $profiles->where(fn ($query) => $query->doesntHave('advisorySection')->orWhere('user_id', $existing));
        }

        return User::whereIn('id', $profiles)->where(fn ($q) => $q
            ->where(fn ($active) => $active->assignedRole('teacher')->where('is_active',true))
            ->orWhere('id',$existing))->orderBy('name')->get()
            ->mapWithKeys(fn ($u) => [$u->id => "$u->name ($u->email)"])->all();
    }
}
