<form class="access-search panel-pad" method="get" action="{{ route('access.index') }}">
    <div class="access-query">
        <label for="access-search" class="visually-hidden">Name or email</label>
        <i class="bi bi-search" aria-hidden="true"></i>
        <input id="access-search" class="form-control" type="search" name="q" value="{{ $search }}" placeholder="Search by name or email">
    </div>
    <label for="access-filter" class="visually-hidden">Filter by assigned role</label>
    <select class="form-select" id="access-filter" name="workspace">
        <option value="">All roles</option>
        @foreach($roles as $item)
            <option value="{{ $item->name }}" @selected($workspace === $item->name)>{{ $roleNames[$item->name] }}</option>
        @endforeach
    </select>
    <button class="btn btn-ink">Search</button>
    @if($search !== '' || $workspace !== '')
        <a href="{{ route('access.index') }}">Clear</a>
    @endif
</form>
<div class="access-row access-head" aria-hidden="true">
    <span>User ({{ number_format($users->total()) }})</span>
    <span>Assigned roles</span>
    <span>Status</span>
    <span class="text-end">Actions</span>
</div>
@forelse($users as $user)
    @php($locked = $user->is(auth()->user()) || !auth()->user()->permits('access.assign'))
    <details class="access-user" name="role-editor">
        <summary class="access-row">
            <span class="access-person">
                <span class="access-initial" aria-hidden="true">{{ str($user->name)->substr(0, 1)->upper() }}</span>
                <span>
                    <strong>{{ $user->name }}</strong>
                    <small class="d-block">{{ $user->email }}</small>
                </span>
            </span>
            <span class="access-badges">
                @foreach($user->roles as $assigned)
                    <span>{{ $roleNames[$assigned->name] }}</span>
                @endforeach
            </span>
            <span class="access-status {{ $user->is_active ? 'is-active' : '' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
            <span class="access-action">
                @if($locked)
                    <i class="bi bi-lock" aria-hidden="true"></i> {{ $user->is(auth()->user()) ? 'You' : 'View roles' }}
                @else
                    <span class="access-edit">Edit roles</span><span class="access-close">Close</span>
                @endif
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </span>
        </summary>
        <form class="access-editor" method="post" action="{{ route('access.assign', $user) }}">
            @csrf
            @method('PUT')
            <fieldset @disabled($locked)>
                <legend>Roles for {{ $user->name }}</legend>
                @if($user->is(auth()->user()))
                    <p class="small text-secondary mb-2">Only another administrator can change your roles.</p>
                @endif
                <div class="access-options">
                    @foreach($roles as $item)
                        <label>
                            <input class="form-check-input" type="checkbox" name="roles[]" value="{{ $item->id }}" @checked($user->roles->contains($item))>
                            {{ $roleNames[$item->name] }}
                        </label>
                    @endforeach
                </div>
                @unless($locked)
                    <div class="d-flex gap-2 mt-3">
                        <button class="btn btn-accent" type="submit">Save roles</button>
                        <button class="btn btn-outline-secondary" type="reset">Reset</button>
                    </div>
                @endunless
            </fieldset>
        </form>
    </details>
@empty
    <p class="text-center text-secondary p-4 mb-0" role="status">No users match your search.</p>
@endforelse
@if($users->hasPages())
    <div class="panel-pad border-top">{{ $users->links() }}</div>
@endif
