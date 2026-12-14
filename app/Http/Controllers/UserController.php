<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** User account management (administrator only). */
class UserController extends CrudController
{
    protected function applySearch(Builder $query, string $term): void
    {
        $query->where(fn ($q) => $q->where('name', 'like', "%$term%")->orWhere('email', 'like', "%$term%")
            ->orWhereHas('roles', fn ($r) => $r->where('roles.name', 'like', "%$term%")));
    }

    protected function model(): string
    {
        return User::class;
    }

    protected function title(): string
    {
        return 'Users';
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
            ['name' => 'password', 'label' => $record?->exists ? 'New password (leave blank to keep)' : 'Password', 'type' => 'password',
                'rules' => $record?->exists ? 'nullable|string|min:8|not_in:password' : 'required|string|min:8|not_in:password'],
            ['name' => 'is_active', 'label' => 'Account is active', 'type' => 'checkbox', 'rules' => 'boolean', 'default' => 1, 'col' => 12],
        ];
    }

    protected function saving(array $data, ?Model $record): array
    {
        if (empty($data['password'])) {
            unset($data['password']);   // keep the current password on edit
        }

        return $data;
    }

    private function serialized(\Closure $operation)
    {
        return DB::transaction(function () use ($operation) {
            Role::where('name', 'admin')->lockForUpdate()->firstOrFail();
            abort_unless(User::whereKey(auth()->id())->where('is_active',true)->assignedRole('admin')->exists(), 403);

            return $operation();
        }, 5);
    }

    public function store(Request $request)
    {
        $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]);

        return $this->serialized(fn () => parent::store($request));
    }

    public function update(Request $request, $id)
    {
        return $this->serialized(function () use ($request, $id) {
            $target = User::lockForUpdate()->findOrFail($id);
            $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]);
            if ($target->id === auth()->id()) {
                abort_if($request->role !== $target->getRawOriginal('role') || ! $request->boolean('is_active'), 403);
            }
            if ($target->roles()->where('name', 'admin')->exists() && (! $request->boolean('is_active') || $target->getRawOriginal('role') === 'admin' && $request->role !== 'admin')) {
                abort_unless(User::assignedRole('admin')->where('is_active', true)->whereKeyNot($id)->exists(), 422, 'Keep an active administrator.');
            }

            return parent::update($request, $id);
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
