@extends('layouts.app')
@section('title', 'Term grades')
@section('content')
<div class="page-head"><div>
    <h1>Term grades</h1>
    <div class="sub">Each term counts equally. The passing grade is {{ \App\Models\Grade::PASSING_GRADE }} after all three terms.</div>
</div></div>
@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

<form method="GET" class="panel panel-pad mb-3 review-form">
    <label for="grades-year">Enrollment period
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
            <thead><tr>
                <th scope="col">Student</th>
                @foreach (\App\Models\Grade::TERM_PERIODS as $number => $period)
                    <th scope="col">Term {{ $number }}</th>
                @endforeach
                <th scope="col">Average to date</th><th scope="col">Remarks</th>
            </tr></thead>
            <tbody>
            @foreach ($rows as $e)
                <tr data-row>
                    <td>{{ $e->student->full_name }}</td>
                    @foreach (\App\Models\Grade::TERM_PERIODS as $number => $period)
                        <td class="term-grade">
                            <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm" aria-label="Term {{ $number }} grade for {{ $e->student->full_name }}" data-term-grade
                                   name="grades[{{ $e->id }}][{{ $number }}]" value="{{ $grades[$e->id][$period]->grade ?? '' }}">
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
@include('grades.archive', ['learners' => $rows->keyBy('id')])
@push('scripts')
<script>
document.querySelectorAll('[data-row]').forEach(row => {
    const fields = [...row.querySelectorAll('[data-term-grade]')];
    const passing = {{ \App\Models\Grade::PASSING_GRADE }};
    const calc = () => {
        const marks = fields.filter(field => field.value !== '' && field.validity.valid);
        const total = marks.reduce((sum, field) => sum + Math.round(field.valueAsNumber * 100), 0);
        const average = marks.length ? Math.round(total / marks.length) / 100 : null;
        row.querySelector('[data-avg]').textContent = average === null ? '—' : average.toFixed(2);
        const r = row.querySelector('[data-remark]');
        if (marks.length < fields.length) {
            r.textContent = marks.length ? 'In progress' : '';
            r.className = 'text-secondary';
        } else {
            const passed = total >= passing * 100 * fields.length;
            r.textContent = passed ? 'Passed' : 'Needs assistance';
            r.className = passed ? 'text-success' : 'text-danger';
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
