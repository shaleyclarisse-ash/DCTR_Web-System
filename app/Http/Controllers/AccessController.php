<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Teacher;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccessController extends Controller
{
    public function switchRole(Request $request)
    {
        $role = $request->validate(['role' => 'required|string'])['role'];
        abort_unless($request->user()->roles()->where('roles.name', $role)->exists(), 403);
        $request->session()->put('workspace.'.$request->user()->id, $role);

        return redirect()->route('dashboard');
    }

    public function index(Request $request)
    {
        $roles = Role::orderBy('name')->get();
        if ($request->has('role_id')) {
            $role = $roles->firstWhere('id', $request->integer('role_id'));
            abort_unless($role, 404);

            $permissions = DB::table('permission_role')->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                ->where('role_id', $role->id)->where('permissions.name', '!=', 'payments.migration-summary')
                ->orderBy('permissions.name')->get()
                ->groupBy(fn ($permission) => explode('.', $permission->name)[0]);

            return view('access.index', compact('roles', 'role', 'permissions'));
        }

        $search = $request->string('q')->trim()->toString();
        $workspace = $request->string('workspace')->toString();
        $users = User::with('roles')
            ->when($workspace !== '', fn ($query) => $query->assignedRole($workspace))
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%")))
            ->orderBy('id')->paginate(20)->withQueryString();

        return view('access.index', compact('roles', 'users', 'search', 'workspace'));
    }

    private function lockAdministrator(Request $request): void
    {
        Role::where('name', 'admin')->lockForUpdate()->firstOrFail();
        abort_unless(User::whereKey($request->user()->id)->where('is_active', true)->assignedRole('admin')->exists(), 403);
    }

    public function assign(Request $request, User $user)
    {
        $ids = $request->validate(['roles' => 'required|array|min:1', 'roles.*' => 'required|integer|distinct|exists:roles,id'])['roles'];
        DB::transaction(function () use ($request, $user, $ids) {
            $this->lockAdministrator($request);
            abort_if($request->user()->is($user), 403);
            $user = User::lockForUpdate()->findOrFail($user->id);
            $before = $user->roles()->pluck('roles.name')->all();
            $after = Role::whereKey($ids)->orderBy('id')->pluck('name')->all();
            if (in_array('admin', $before) && ! in_array('admin', $after)) {
                abort_unless(User::assignedRole('admin')->where('is_active', true)->whereKeyNot($user->id)->exists(), 422);
            }
            if (! in_array($user->getRawOriginal('role'), $after)) {
                $user->updateQuietly(['role' => $after[0]]);
            }
            $user->roles()->sync($ids);
            if (in_array('teacher', $after)) {
                Teacher::firstOrCreate(['user_id' => $user->id]);
            }
            Audit::record('access', 'roles.assigned', 'user', $user->id, compact('before', 'after'));
        }, 5);

        return back()->with('success', 'Role assignments saved.');
    }

    public function permissions(Request $request, Role $role)
    {
        $ids = $request->validate(['permissions' => 'sometimes|array', 'permissions.*' => 'integer|distinct'])['permissions'] ?? [];
        DB::transaction(function () use ($request, $role, $ids) {
            $this->lockAdministrator($request);
            abort_if($request->user()->roles()->whereKey($role->id)->exists(), 403);
            $rows = DB::table('permission_role')->where('role_id', $role->id)
                ->whereNotIn('permission_id', DB::table('permissions')->select('id')->where('name', 'payments.migration-summary'));
            $all = $rows->pluck('permission_id')->all();
            abort_if(array_diff($ids, $all) !== [], 422, 'Permission is outside the role boundary.');
            $before = (clone $rows)->where('enabled', true)->pluck('permission_id')->all();
            (clone $rows)->update(['enabled' => false]);
            (clone $rows)->whereIn('permission_id', $ids)->update(['enabled' => true]);
            Audit::record('access', 'permissions.updated', 'role', $role->id, ['before' => $before, 'after' => $ids]);
        }, 5);

        return back()->with('success','Permissions saved.');
    }
}
