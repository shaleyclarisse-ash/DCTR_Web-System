@extends('layouts.app')
@section('title', 'Grades')
@section('content')
<div class="page-head"><div><h1>Grades</h1><div class="sub">Enter quarterly grades per class. Passing grade is 75.</div></div></div>

<form method="GET" class="panel panel-pad mb-3 review-form">
    <label for="grades-year">Academic term
        <select id="grades-year" name="academic_term_id" class="form-select">
            @foreach ($terms as $id => $label)
                <option value="{{ $id }}" @selected($id == $term?->id)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>Class
        <select name="class" class="form-select" onchange="this.form.submit()">
            <option value="">Select a section and subject</option>
            @foreach ($classes as $k => $label)
                <option value="{{ $k }}" @selected($key === (string) $k)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <button class="btn btn-ink">Load</button>
</form>

@if ($key && $rows->isNotEmpty())
<form method="POST" action="{{ route('grades.store') }}">
    @csrf
    <input type="hidden" name="academic_term_id" value="{{ $term?->id }}">
    <input type="hidden" name="class" value="{{ $key }}">
    <div class="panel table-responsive">
        <table class="table">
            <thead><tr><th scope="col">Student</th><th scope="col">Q1</th><th scope="col">Q2</th><th scope="col">Q3</th><th scope="col">Q4</th><th scope="col">Average to date</th><th scope="col">Remarks</th></tr></thead>
            <tbody>
            @foreach ($rows as $e)
                <tr data-row>
                    <td>{{ $e->student->full_name }}</td>
                    @foreach ([1, 2, 3, 4] as $p)
                        <td class="quarter-grade">
                            <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm" aria-label="Quarter {{ $p }} grade for {{ $e->student->full_name }}" data-q
                                   name="grades[{{ $e->id }}][{{ $p }}]" value="{{ $grades[$e->id][$p]->grade ?? '' }}">
                        </td>
                    @endforeach
                    <td class="fw-semibold" data-avg>-</td>
                    <td data-remark></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <button class="btn btn-accent mt-3 px-4">Save grades</button>
</form>
@push('scripts')
<script>
document.querySelectorAll('[data-row]').forEach(row => {
    const calc = () => {
        const v = [...row.querySelectorAll('[data-q]')].map(i => parseFloat(i.value)).filter(n => !isNaN(n));
        const avg = v.length ? v.reduce((a, b) => a + b, 0) / v.length : null;
        row.querySelector('[data-avg]').textContent = avg === null ? '-' : avg.toFixed(2);
        const r = row.querySelector('[data-remark]');
        if (v.length < 4) {
            r.textContent = v.length ? 'In progress' : '';
            r.className = 'text-secondary';
        } else {
            r.textContent = avg >= 75 ? 'Passed' : 'Needs assistance';
            r.className = avg >= 75 ? 'text-success' : 'text-danger';
        }
    };
    row.addEventListener('input', calc); calc();
});
</script>
@endpush
@elseif ($key)
    <div class="panel empty">No enrolled students found in this section.</div>
@endif
@endsection
