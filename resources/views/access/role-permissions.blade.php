@php
    $ownRole = auth()->user()->roles->contains($role);
    $locked = $ownRole || !auth()->user()->permits('access.permissions');
    $actions = [
        'access.assign' => 'Assign user roles', 'access.index' => 'Manage access',
        'access.permissions' => 'Edit permissions', 'audit.index' => 'View audit log',
        'audit.export' => 'Export audit log', 'dashboard' => 'View dashboard',
        'notices.panel' => 'Open notifications', 'notices.read' => 'Mark as read',
        'notices.read-all' => 'Mark all as read',
        'index' => 'View list', 'show' => 'View details', 'create' => 'Open creation form',
        'store' => 'Save new record', 'edit' => 'Open edit form', 'update' => 'Save changes',
        'destroy' => 'Delete', 'sf2' => 'Export SF2',
    ];
@endphp
<div class="access-permissions">
    <form class="panel-pad d-flex d-md-none gap-2" method="get" action="{{ route('access.index') }}">
        <label for="permission-role" class="visually-hidden">Select a role</label>
        <select class="form-select" id="permission-role" name="role_id">
            @foreach($roles as $item)
                <option value="{{ $item->id }}" @selected($item->is($role))>{{ $roleNames[$item->name] }}</option>
            @endforeach
        </select>
        <button class="btn btn-ink">View</button>
    </form>
    <nav class="access-roles d-none d-md-grid" aria-label="Select a role">
        @foreach($roles as $item)
            <a href="{{ route('access.index', ['role_id' => $item->id]) }}" @if($item->is($role)) aria-current="page" @endif>
                {{ $roleNames[$item->name] }}
                @if(auth()->user()->roles->contains($item))
                    <i class="bi bi-lock" aria-label="Read only"></i>
                @endif
            </a>
        @endforeach
    </nav>
    <form class="panel-pad access-grants" method="post" action="{{ route('access.permissions', $role) }}">
        @csrf
        @method('PUT')
        <h2>{{ $roleNames[$role->name] }} permissions</h2>
        @if($locked)
            <p class="small text-secondary"><i class="bi bi-lock me-1" aria-hidden="true"></i>{{ $ownRole ? 'Permissions are read-only for roles assigned to your account.' : 'You have read-only access.' }}</p>
        @endif
        @foreach($permissions as $module => $items)
            <fieldset class="access-module" @disabled($locked)>
                <legend>{{ str($module)->headline() }}</legend>
                <div class="access-options">
                    @foreach($items as $permission)
                        @php($action = str($permission->name)->after('.')->toString())
                        <label>
                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->permission_id }}" @checked($permission->enabled)>
                            <span>
                                {{ $actions[$permission->name] ?? $actions[$action] ?? str($action)->replace('.', ' ')->headline() }}
                                <small class="d-block">{{ $permission->name }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        @unless($locked)
            <div class="access-save d-flex gap-2">
                <button class="btn btn-accent" type="submit">Save permissions</button>
                <button class="btn btn-outline-secondary" type="reset">Reset</button>
            </div>
        @endunless
    </form>
</div>
