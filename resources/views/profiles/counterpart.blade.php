@if ($hasCounterpart)
    <p>Both department profiles use the same name, birth information, contact details, and current address.</p>
@elseif (auth()->user()->hasRole('admin'))
    <form method="POST" action="{{ route('profiles.counterpart', [$type, $profile]) }}" class="panel panel-pad mb-3">
        @csrf
        <h2 class="h5">Register this person as a {{ $type === 'student' ? 'driving trainee' : 'student' }}</h2>
        <p>Check for an existing department profile in <a href="{{ route('profiles.index') }}">possible matches</a> first.</p>
        @if ($type === 'trainee')
            <label class="form-label mb-3">Grade level <select class="form-select mt-1" name="grade_level" required><option value="">Choose grade</option><option>11</option><option>12</option></select></label>
        @endif
        <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirmed" value="1" required> I verified this learner's identity and confirmed they need a new department profile.</label>
        <button class="btn btn-ink">Create {{ $type === 'student' ? 'trainee' : 'student' }} profile</button>
    </form>
@endif
