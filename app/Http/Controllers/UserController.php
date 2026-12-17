<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use App\Support\TemporaryPassword;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** User account management (administrator only). */
class UserController extends CrudController
{
    public function index(Request $request)
    {
        if (! $request->boolean('temporary')) {
            return parent::index($request);
        }
        abort_unless($request->user()->permits('users.update'), 403);
        $term = $request->string('q')->trim()->toString();
        $query = User::query()->whereKeyNot($request->user()->id);
        if ($term !== '') {
            $this->applySearch($query, $term);
        }
        $rows = $query->latest('id')->paginate(15)->withQueryString();
        $expirations = TemporaryPassword::expirations($rows);

        return view('users.temporary-passwords', compact('rows', 'term', 'expirations'));
    }

    public function temporaryPassword(Request $request, User $user)
    {
        $request->validate([
            'current_password' => 'required|string|current_password',
            'action' => 'required|in:reveal,replace',
        ]);

        return $this->serialized(function () use ($request, $user) {
            $target = User::lockForUpdate()->findOrFail($user->id);
            abort_if($target->is($request->user()) || ! $target->is_active, 403);
            if ($request->input('action') === 'replace') {
                TemporaryPassword::revoke($target);
                $target->update(['password' => Str::random(64)]);
                TemporaryPassword::issue($target);
            } else {
                if (! TemporaryPassword::expirations([$target])) {
                    return back()->with('error', 'This temporary password is no longer available.');
                }
                Audit::record('access', 'temporary.revealed', 'user', $target->id);
                TemporaryPassword::handoff($target);
            }

            return redirect()->route('users.index', ['temporary' => 1, 'q' => $target->email]);
        });
    }

    protected function applySearch(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->whereLike('name', "%$term%")->orWhereLike('email', "%$term%")
            ->orWhereHas('roles', fn ($r) => $r->whereLike('roles.name', "%$term%")));
    }

    protected function model(): string
    {
        return User::class;
    }

    protected function title(): string
    {
        return $this->fromTeachers() ? 'Teachers' : 'Users';
    }

    private function fromTeachers(): bool
    {
        if (! request()->routeIs('users.create', 'users.store', 'users.edit', 'users.update')
            || request()->query('from') !== 'teachers') {
            return false;
        }

        abort_unless(request()->user()->permits('teachers.index'), 403);

        return true;
    }

    public function edit($id)
    {
        if ($this->fromTeachers()) {
            User::assignedRole('teacher')->findOrFail($id);
        }

        return parent::edit($id);
    }

    protected function route(): string
    {
        return 'users';
    }

    protected function search(): array
    {
        return ['name', 'email', 'role'];
    }

    protected function with(): array
    {
        return ['roles'];
    }

    protected function columns(): array
    {
        return [
            'Name' => 'name',
            'Email' => 'email',
            'Role' => fn ($r) => $r->roles->pluck('name')->map(fn ($key) => User::ROLES[$key])->implode(', '),
            'Status' => fn ($r) => $this->badge($r->is_active ? 'active' : 'inactive'),
        ];
    }

    protected function fields(?Model $record = null): array
    {
        return [
            ['name' => 'name', 'label' => 'Full name', 'rules' => 'required|string|max:150'],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'required|email|max:255', 'unique' => true],
            ['name' => 'role', 'label' => 'Default workspace', 'type' => 'select', 'rules' => 'required', 'options' => User::ROLES],
            ...($record?->exists ? [
                ['name' => 'password', 'label' => 'New password (leave blank to keep)', 'type' => 'password',
                    'rules' => 'nullable|string|min:8|not_in:password'],
            ] : []),
            ['name' => 'is_active', 'label' => 'Account is active', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => 1, 'col' => 12],
        ];
    }

    protected function saving(array $data, ?Model $record): array
    {
        if (! $record) {
            $data['is_active'] ??= true;
            $data['password'] = Str::random(64);
        } elseif (empty($data['password'])) {
            unset($data['password']);   // keep the current password on edit
        }

        return $data;
    }

    protected function saved(Model $record, array $data, bool $created, Request $request): ?string
    {
        if ($created && $record->is_active) {
            TemporaryPassword::issue($record);
        }

        return null;
    }

    private function serialized(\Closure $operation)
    {
        return DB::transaction(function () use ($operation) {
            Role::where('name', 'admin')->lockForUpdate()->firstOrFail();
            abort_unless(User::whereKey(auth()->id())->where('is_active', true)->assignedRole('admin')->exists(), 403);

            return $operation();
        }, 5);
    }

    public function store(Request $request)
    {
        if ($this->fromTeachers()) {
            $request->merge(['role' => 'teacher']);
        }
        $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]);

        $response = $this->serialized(fn () => parent::store($request));

        return $this->fromTeachers() ? $response->setTargetUrl(route('teachers.index')) : $response;
    }

    public function update(Request $request, $id)
    {
        return $this->serialized(function () use ($request, $id) {
            $target = User::lockForUpdate()->findOrFail($id);
            if ($this->fromTeachers()) {
                abort_unless($target->roles()->where('roles.name', 'teacher')->exists(), 404);
                $request->merge(['role' => $target->getRawOriginal('role')]);
            }
            $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]);
            if ($target->id === auth()->id()) {
                abort_if($request->role !== $target->getRawOriginal('role') || ! $request->boolean('is_active'), 403);
            }
            if ($target->roles()->where('name', 'admin')->exists() && (! $request->boolean('is_active') || $target->getRawOriginal('role') === 'admin' && $request->role !== 'admin')) {
                abort_unless(User::assignedRole('admin')->where('is_active', true)->whereKeyNot($id)->exists(), 422, 'Keep an active administrator.');
            }

            $response = parent::update($request, $id);
            $updated = $target->fresh();
            if ($updated->email !== $target->email || ! $updated->is_active || $updated->password !== $target->password) {
                TemporaryPassword::revoke($target);
            }

            return $this->fromTeachers() ? $response->setTargetUrl(route('teachers.index')) : $response;
        });
    }

    public function destroy($id)
    {
        return $this->serialized(fn () => parent::destroy($id));
    }

    protected function deleteGuard(Model $record): ?string
    {
        if ($record->roles()->where('name', 'admin')->exists() && ! User::assignedRole('admin')->where('is_active', true)->whereKeyNot($record->id)->exists()) {
            return 'Keep an active administrator.';
        }

        return $record->id === auth()->id() ? 'You cannot delete your own account.' : null;
    }
}
