@extends('layouts.app')
@section('title','Access management')
@section('content')
<h1>Access management</h1>
@if($errors->any())<p class="alert alert-danger">{{ $errors->first() }}</p>@endif
<h2>User roles</h2>
@foreach($users as $user)
<form class="panel p-3 mb-2" method="post" action="{{ route('access.assign',$user) }}">@csrf @method('PUT')
<fieldset @disabled($user->id===auth()->id())><legend>{{ $user->name }} · {{ $user->email }}</legend>
@foreach($roles as $item)<label class="me-3"><input type="checkbox" name="roles[]" value="{{ $item->id }}" @checked($user->roles->contains($item))> {{ \App\Models\User::ROLES[$item->name] }}</label>@endforeach
<button class="btn btn-primary">Save roles</button></fieldset></form>
@endforeach
{{ $users->links() }}
<h2>Role permissions</h2>
<form method="get"><label>Role <select name="role_id">@foreach($roles as $item)<option value="{{ $item->id }}" @selected($item->is($role))>{{ \App\Models\User::ROLES[$item->name] }}</option>@endforeach</select></label> <button>View permissions</button></form>
<form method="post" action="{{ route('access.permissions',$role) }}">@csrf @method('PUT')
<fieldset @disabled(auth()->user()->roles()->whereKey($role->id)->exists())>
@foreach($permissions as $permission)<label class="d-block"><input type="checkbox" name="permissions[]" value="{{ $permission->permission_id }}" @checked($permission->enabled)> {{ $permission->name }}</label>@endforeach
<button class="btn btn-primary">Save permissions</button></fieldset></form>
@endsection
