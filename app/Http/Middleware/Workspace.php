<?php

namespace App\Http\Middleware;

use App\Support\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Workspace
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user || $request->routeIs('logout')) {
            return $next($request);
        }
        abort_unless($user->is_active, 403);
        $roles = $user->roles()->pluck('roles.name', 'roles.id');
        $selected = $request->session()->get('workspace.'.$user->id, $user->getRawOriginal('role'));
        if (! $roles->containsStrict($selected)) {
            $selected = $roles->containsStrict($user->getRawOriginal('role')) ? $user->getRawOriginal('role') : $roles->first();
        }
        abort_unless($selected, 403);
        $request->attributes->set('workspace_user', $user->id);
        $request->attributes->set('workspace_role', $selected);
        $request->attributes->set('workspace_roles', $roles->values()->all());
        $grants = DB::table('permission_role')->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')->where('role_id', $roles->search($selected))->where('enabled', true)->pluck('permissions.name')->flip()->all();
        $request->attributes->set('workspace_grants', $grants);
        $profileWrite = ! $request->isMethodSafe() && $request->routeIs('students.*', 'trainees.*', 'registrar.*', 'profiles.*', 'course-enrollments.*');
        $handoff = $request->session()->has('temporary_handoff');
        $response = $profileWrite ? DB::transaction(fn () => $next($request)) : $next($request);
        if ($handoff || $request->routeIs('users.temporary')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }
        // SF1 records its own export with the selected section and school year.
        $sf1 = $request->routeIs('reports.show') && $request->route('type') === 'sf1';
        if (! $sf1 && $response->isSuccessful() && ($request->routeIs('documents.download', 'attendance.sf2') || ($request->routeIs('reports.show', 'attendance.index') && in_array($request->input('export'), ['csv', 'print'], true)))) {
            Audit::record('exports', 'export.authorized', $request->route()->getName(), $request->route('document')?->id ?? $request->route('type') ?? ($request->routeIs('attendance.sf2') ? $request->integer('schedule') : null), ['format' => in_array($request->input('export'), ['csv', 'print', 'xlsx'], true) ? $request->input('export') : ($request->routeIs('attendance.sf2') ? 'xlsx' : 'download')]);
        }

        return $response;
    }
}
