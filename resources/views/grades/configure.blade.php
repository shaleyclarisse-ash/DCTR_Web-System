@extends('layouts.app')
@section('title', 'Configure weighted grades')
@section('content')
<header class="page-head">
    <div>
        <h1>Configure weighted grades</h1>
        <p class="sub mb-0">Grade {{ $policy->grade_level }} · SY {{ $policy->school_year }} · {{ ucfirst(str_replace('_', ' ', $policy->method)) }} grading</p>
    </div>
</header>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<section class="panel panel-pad mb-3">
    <h2>Grading policy</h2>
    <form method="get" class="row g-3 align-items-end">
        <div class="col-12 col-md">
            <label class="form-label" for="policy">Policy version</label>
            <select class="form-select" id="policy" name="policy_id">
                @foreach($policies as $version)
                    <option value="{{ $version->id }}" @selected($version->id === $policy->id)>{{ $version->version }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md">
            <label class="form-label" for="term">Enrollment term</label>
            <select class="form-select" id="term" name="academic_term_id" @disabled($terms->isEmpty())>
                @forelse($terms as $option)
                    <option value="{{ $option->id }}" @selected($option->id === $term?->id)>{{ $option->label }}</option>
                @empty
                    <option>No enrollment terms</option>
                @endforelse
            </select>
        </div>
        <div class="col-12 col-md-auto"><button class="btn btn-outline-primary">View classes</button></div>
    </form>
</section>

<section class="panel panel-pad mb-3">
    <h2>Assign policy to a class</h2>
    @if($schedules->isEmpty())
        <p class="text-secondary mb-0">{{ $term ? 'No unassigned classes are available for this term.' : 'Create an enrollment term for this school year before assigning classes.' }}</p>
    @else
        <form method="post">
            @csrf
            <input type="hidden" name="policy_id" value="{{ $policy->id }}">
            <input type="hidden" name="academic_term_id" value="{{ $term->id }}">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="class-slot">Class and section</label>
                    <select class="form-select" required id="class-slot" name="schedule_id">
                        <option value="">Select a class</option>
                        @foreach($schedules as $slot)
                            <option value="{{ $slot->id }}" @selected(old('schedule_id') == $slot->id)>{{ $slot->subject->name }} · {{ $slot->section->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="classification">Subject classification</label>
                    <select class="form-select" required id="classification" name="classification">
                        <option value="">Select a classification</option>
                        @foreach($choices as $choice)
                            <option value="{{ $choice }}" @selected(old('classification') === $choice)>{{ ucfirst(str_replace('_', ' ', $choice)) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button class="btn btn-accent">Assign three grading periods</button>
        </form>
    @endif
</section>

<section class="panel mb-3">
    <div class="panel-head"><h2>Configured classes</h2></div>
    @if($books->isEmpty())
        <p class="panel-pad mb-0 text-secondary">No classes have been assigned this policy for the selected term.</p>
    @else
        <div class="table-responsive panel-pad pt-1">
            <table class="table align-middle mb-0">
                <caption class="visually-hidden">Grade submission status by class and grading period</caption>
                <thead><tr><th scope="col">Class</th>@foreach([1, 2, 3] as $period)<th scope="col">Term {{ $period }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach($books as $records)
                    <tr>
                        <th scope="row">{{ $records->first()->subject }}<small class="d-block fw-normal text-secondary">{{ $records->first()->section }}</small></th>
                        @foreach([1, 2, 3] as $period)
                            <td>{{ ucfirst($records->firstWhere('grading_period', $period)?->status ?? 'Unavailable') }}</td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<details class="panel panel-pad" @if(old('action') === 'version') open @endif>
    <summary class="fw-semibold">Create a future policy version</summary>
    <p class="mt-3 text-secondary">The new version uses the selected policy’s classifications and weights. Enter the institutional reference authorizing its grading method.</p>
    <form method="post">
        @csrf
        <input type="hidden" name="action" value="version">
        <input type="hidden" name="policy_id" value="{{ $policy->id }}">
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-6"><label class="form-label" for="version">Version name</label><input class="form-control" required maxlength="100" id="version" name="version" value="{{ old('version') }}"></div>
            <div class="col-12 col-md-6"><label class="form-label" for="year">Starting school year</label><input class="form-control" required type="number" min="2027" max="2099" id="year" name="year_start" value="{{ old('year_start') }}"></div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="method">Grading method</label>
                <select class="form-select" required id="method" name="method">
                    <option value="">Select a method</option>
                    <option value="transmuted" @selected(old('method') === 'transmuted')>Transmuted</option>
                    <option value="zero_based" @selected(old('method') === 'zero_based')>Zero-based</option>
                </select>
            </div>
            <div class="col-12 col-md-6"><label class="form-label" for="reference">Institutional confirmation reference</label><input class="form-control" required maxlength="500" id="reference" name="confirmation" value="{{ old('confirmation') }}"></div>
        </div>
        <button class="btn btn-outline-primary">Create confirmed version</button>
    </form>
</details>
@endsection
