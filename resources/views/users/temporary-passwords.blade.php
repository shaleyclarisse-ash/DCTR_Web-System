@extends('layouts.app')
@section('title', 'Temporary passwords')
@section('content')
<header class="page-head">
    <div>
        <h1>Temporary passwords</h1>
        <div class="sub">Unused passwords are available for 24 hours. Personal passwords stay private.</div>
    </div>
    <a class="btn btn-outline-primary" href="{{ route('users.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Users</a>
</header>
@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
<form class="search-bar" method="GET" action="{{ route('users.index') }}">
    <input type="hidden" name="temporary" value="1">
    <label class="visually-hidden" for="login-search">Search by name, email or role</label>
    <div class="input-group">
        <input type="search" class="form-control" id="login-search" name="q" value="{{ $term }}" placeholder="Name, email or role">
        <button class="btn btn-ink">Search</button>
        @if ($term !== '')
            <a class="btn btn-outline-secondary" href="{{ route('users.index', ['temporary' => 1]) }}">Clear</a>
        @endif
    </div>
</form>
<div class="panel table-responsive">
    <table class="table">
        <thead>
            <tr><th scope="col">Account</th><th scope="col">Role</th><th scope="col">Temporary password</th><th scope="col">Actions</th></tr>
        </thead>
        <tbody>
            @forelse ($rows as $account)
                @php($expires = $expirations[$account->id] ?? null)
                <tr>
                    <th scope="row">{{ $account->name }}<div class="small fw-normal text-secondary">{{ $account->email }}</div></th>
                    <td>{{ $account->role_label }}</td>
                    <td>
                        @if (! $account->is_active)
                            <span class="badge text-bg-secondary">Inactive account</span>
                        @elseif ($expires)
                            <span class="badge text-bg-success">Unused</span>
                            <div class="small text-secondary">Expires {{ \Illuminate\Support\Carbon::createFromTimestamp($expires, 'Asia/Manila')->format('M j, g:i A') }} PHT</div>
                        @else
                            <span class="text-secondary">None available</span>
                        @endif
                    </td>
                    <td>
                        @if ($account->is_active)
                            <div class="d-flex gap-2 flex-wrap">
                                @if ($expires)
                                    <button type="button" class="btn btn-outline-primary btn-sm" data-operation="reveal"
                                            data-url="{{ route('users.temporary', $account) }}" data-email="{{ $account->email }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i> Reveal
                                    </button>
                                @endif
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-operation="replace"
                                        data-url="{{ route('users.temporary', $account) }}" data-email="{{ $account->email }}">
                                    <i class="bi bi-key" aria-hidden="true"></i> Issue new
                                </button>
                            </div>
                        @else
                            <a href="{{ route('users.edit', $account) }}">Edit account</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">No matching accounts.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $rows->links() }}</div>
<dialog id="confirm-credential" class="panel panel-pad" aria-labelledby="credential-heading">
    <form method="POST">
        @csrf
        <input type="hidden" name="action">
        <h2 id="credential-heading"></h2>
        <p class="fw-semibold" data-target-email></p>
        <p class="small text-danger" data-warning>Issuing a temporary password disables this user’s current password and signs them out. Verify their identity first.</p>
        <label class="form-label" for="admin-confirmation">Your administrator password</label>
        <x-password-input id="admin-confirmation" name="current_password" description="administrator password" autocomplete="current-password" class="form-control" required />
        <div class="d-flex gap-2 flex-wrap justify-content-end mt-3">
            <button type="button" class="btn btn-outline-secondary" data-cancel>Cancel</button>
            <button class="btn btn-accent" type="submit">Confirm</button>
        </div>
    </form>
</dialog>
@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('confirm-credential');
    const form = dialog.querySelector('form');
    document.querySelectorAll('[data-operation]').forEach(button => {
        button.onclick = () => {
            const {operation, email, url} = button.dataset;
            form.setAttribute('action', url);
            form.elements.namedItem('action').value = operation;
            dialog.querySelector('[data-target-email]').textContent = email;
            dialog.querySelector('h2').textContent = operation === 'replace' ? 'Issue a new temporary password?' : 'Reveal temporary password?';
            dialog.querySelector('[data-warning]').hidden = operation !== 'replace';
            dialog.showModal();
            form.elements.current_password.focus();
        };
    });
    dialog.querySelector('[data-cancel]').onclick = () => dialog.close();
    dialog.onclose = () => form.reset();
})();
</script>
@endpush
@endsection
