@if ($terms->isNotEmpty())
<form method="GET" class="mb-3">
    <label>Academic term <select name="academic_term_id" class="form-select">
        @foreach ($terms as $id => $label)<option value="{{ $id }}" @selected($enrollment?->academic_term_id == $id)>{{ $label }}</option>@endforeach
    </select></label>
    <button class="btn btn-ink">View record</button>
</form>
@endif
