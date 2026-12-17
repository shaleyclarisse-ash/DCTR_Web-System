<?php

namespace App\Models;

use App\Support\Audit;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use Notifiable;

    public function save(array $options = [])
    {
        if (! $this->exists || $this->isDirty(['role', 'is_active'])) {
            return $this->getConnection()->transaction(fn () => parent::save($options));
        }

        return parent::save($options);
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->role ??= 'student';
        });
        static::updating(function (User $user) {
            if ($user->isDirty('password')) {
                $user->setRememberToken(\Illuminate\Support\Str::random(60));
            }
        });
        static::updated(function (User $user) {
            if ($user->wasChanged('password') && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $user->id)->delete();
            }
        });
        static::saved(function (User $user) {
            if ($user->isDirty('role')) {
                $primary = $user->getRawOriginal('role');
                $name = $user->getAttributes()['role'] ?? $primary;
                $roleId = DB::table('roles')->where('name', $name)->value('id');
                if (! $roleId) {
                    throw new \LogicException('Unknown primary role.');
                }
                if ($primary && $primary !== $name) {
                    $user->roles()->detach(DB::table('roles')->where('name', $primary)->value('id'));
                }
                $user->roles()->syncWithoutDetaching([$roleId]);
                Audit::record('access', 'primary_role.assigned', 'user', $user->id, ['before' => $primary, 'after' => $name]);
            }
            if ($user->isDirty('is_active') && $user->getRawOriginal('is_active') !== null) {
                Audit::record('access', 'account.status', 'user', $user->id, ['before' => (bool) $user->getRawOriginal('is_active'), 'after' => (bool) $user->is_active]);
            }
            if (($user->getAttributes()['role'] ?? null) === 'teacher') {
                Teacher::firstOrCreate(['user_id' => $user->id]);
            }
        });
    }

    public const ROLES = [
        'school_head' => 'School Head',
        'auditor' => 'Audit reviewer',
        'admin' => 'Administrator',
        'registrar' => 'Registrar',
        'cashier' => 'Cashier',
        'shs_staff' => 'SHS Staff',
        'teacher' => 'Teacher',
        'driving_staff' => 'Driving School Staff',
        'instructor' => 'Driving Instructor',
        'student' => 'Student',
        'trainee' => 'Trainee',
    ];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    public function scopeAssignedRole($query, string ...$roles)
    {
        return $query->whereHas('roles', fn ($q) => $q->whereIn('roles.name', $roles));
    }

    public function getRoleAttribute($primary)
    {
        return request()->attributes->get('workspace_user') === $this->id
            ? request()->attributes->get('workspace_role', $primary) : $primary;
    }

    public function permits(string $permission): bool
    {
        $grants = request()->attributes->get('workspace_grants', []);

        if (request()->attributes->get('workspace_user') !== $this->id) {
            return false;
        }

        if ($permission === 'users.temporary') {
            return isset($grants['users.index'], $grants['users.update']);
        }

        // Applying credit requires both account access and permission to allocate receipts.
        return $permission === 'payments.apply-credit'
            ? isset($grants['payments.account'], $grants['payments.ledger'])
            : isset($grants[$permission]);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    public function student()
    {
        return $this->hasOne(Student::class);
    }

    public function trainee()
    {
        return $this->hasOne(Trainee::class);
    }

    public function instructor()
    {
        return $this->hasOne(Instructor::class);
    }
}
