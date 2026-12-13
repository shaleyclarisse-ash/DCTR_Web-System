@extends('layouts.app')
@section('title', 'SF1 school register')
@section('content')
<div class="page-head"><h1>School Form 1 (SF1) school register</h1><a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Back to reports</a></div>
<form method="GET" action="{{ route('reports.show', 'sf1') }}" class="panel panel-pad">
    <p>Includes each learner enrolled in the selected section during the school year, once across all terms.</p>
    <div class="row g-3">
        <div class="col-md-4">
            <label for="school-year" class="form-label">School year</label>
            <select required id="school-year" name="school_year" class="form-select">
                @foreach ($years as $year)<option @selected(request('school_year') === $year)>{{ $year }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="section" class="form-label">Section</label>
            <select required id="section" name="section_id" class="form-select">
                <option value="">Choose a section</option>
                @foreach ($sections as $section)<option value="{{ $section->id }}" @selected(request('section_id') == $section->id)>{{ $section->label }}</option>@endforeach
            </select>
        </div>
    </div>
    <p class="small text-secondary mt-3">Review blank fields, beginning- and end-of-year counts, and certifications before submission.</p>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-accent" name="export" value="preview" formtarget="_blank">Preview report</button>
        <button class="btn btn-outline-secondary" name="export" value="print" formtarget="_blank">Print report</button>
        <button class="btn btn-outline-secondary" name="export" value="xlsx">Download SF1 workbook</button>
    </div>
</form>
@endsection
