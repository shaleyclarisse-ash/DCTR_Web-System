@extends('layouts.app')
@section('title', 'Weighted academic grades')
@section('content')
<h1>Weighted academic grades</h1>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if($mode==='configure')
<form method="get"><label>Policy version <select name="policy_id">@foreach($policies as $version)<option value="{{ $version->id }}" @selected($version->id===$policy->id)>{{ $version->version }}</option>@endforeach</select></label><button>View classes</button></form>
<form method="post" class="panel panel-pad">@csrf
    <input type="hidden" name="policy_id" value="{{ $policy->id }}">
    <h2>Assign a grading policy</h2>
    <p>Grade {{ $policy->grade_level }} · {{ $policy->curriculum }} · SY {{ $policy->school_year }}. Verify the class and subject classification before assignment.</p>
    <label>Enrollment term <select name="academic_term_id">@foreach($terms as $term)<option value="{{ $term->id }}">{{ $term->label }}</option>@endforeach</select></label>
    <label>Class <select name="schedule_id">@foreach($schedules as $slot)<option value="{{ $slot->id }}">{{ $slot->section->name }} · {{ $slot->subject->name }}</option>@endforeach</select></label>
    <label>Classification <select required name="classification"><option value="">Select classification</option>@foreach($choices as $choice)<option value="{{ $choice }}">{{ str_replace('_',' ',$choice) }}</option>@endforeach</select></label>
    <button class="btn btn-primary">Assign three grading periods</button>
</form>
<details class="panel panel-pad"><summary>Configure a confirmed future SHS policy</summary>
<form method="post">@csrf<input type="hidden" name="action" value="version"><input type="hidden" name="policy_id" value="{{ $policy->id }}">
<p>The new version copies the selected component weights and classifications. Cite the SHS-specific authorization for its method.</p>
<label>New version name <input required name="version"></label><label>Starting school year <input required type="number" min="2027" max="2099" name="year_start"></label>
<label>Grading method <select required name="method"><option value="">Select method</option><option value="transmuted">Transmuted</option><option value="zero_based">Zero-based</option></select></label>
<label>Institutional confirmation reference <input required name="confirmation"></label><button>Create confirmed version</button></form></details>
@endif
@if($mode==='report')
<h2>Approved subject grades</h2>
<table class="table"><thead><tr><th>Enrollment</th><th>Subject</th><th>Term 1</th><th>Term 2</th><th>Term 3</th><th>Final grade</th></tr></thead><tbody>
@forelse($rows as $key=>$group)<tr><td>{{ $group->first()->enrollment_id }}</td><td>{{ $group->first()->name }}</td>
@foreach([1,2,3] as $period)<td>{{ $group->firstWhere('grading_period',$period)?->grade ?? 'Pending' }}</td>@endforeach
<td>@if(isset($finals[$key])){{ $finals[$key] }} · {{ $finals[$key] >= $group->first()->passing_grade ? 'Passed' : 'Below passing' }}@else Pending approval @endif</td></tr>
@empty<tr><td colspan="6">No released grades.</td></tr>@endforelse
</tbody></table>
@else
<h2>Class records</h2>
<ul>@forelse($books as $item)<li>
@if($mode!=='configure')<a href="{{ route('grading.'.$mode,['book'=>$item->id]) }}">@endif
{{ $item->subject }} · {{ $item->section }} · {{ $item->school_year }} {{ $item->semester }} · Grading term {{ $item->grading_period }} · {{ $item->status }}
@if($mode!=='configure')</a>@endif</li>@empty<li>No configured classes available.</li>@endforelse</ul>
@endif
@if(isset($book))
<h2>{{ $book->subject }} · Grading term {{ $book->grading_period }}</h2>
<p>{{ ucfirst($book->status) }} · {{ str_replace('_',' ',$book->classification) }} · {{ $book->review_note }}</p>
@if($mode==='teach' && in_array($book->status,['draft','returned']))
<form method="post" class="panel panel-pad">@csrf
<input type="hidden" name="book" value="{{ $book->id }}"><input type="hidden" name="action" value="activity">
<label>Activity title <input required name="title"></label>
<label>Component <select name="component">
@foreach(['ww'=>'Written or oral works','pt'=>'Product or performance tasks','st1'=>'Summative test 1','st2'=>'Summative test 2','term_exam'=>'Term examination'] as $key=>$label)
@if(in_array($key,['ww','pt']) || ($policy['weights'][$book->classification][2]>0 && ($book->classification!=='field_exposure_apprenticeship_creative_production' || $key==='term_exam')))
<option value="{{ $key }}">{{ $label }}</option>@endif @endforeach</select></label>
<label>Date <input required type="date" name="assessed_on"></label>
<label>Highest score <input required type="number" min=".01" step=".01" name="maximum"></label><button>Add activity</button></form>
@endif
@foreach($roster as $learner)
<section class="panel panel-pad"><h3>{{ $learner->student->full_name }}</h3>
@foreach($activities as $a)
@php($mark=$scores->get($learner->id,collect())->firstWhere('assessment_activity_id',$a->id))
<p>{{ $a->title }} · {{ $a->component }} · {{ $mark?->score ?? 'Missing' }} / {{ $a->maximum }}</p>
@if($mode==='teach' && in_array($book->status,['draft','returned']))
<form method="post">@csrf<input type="hidden" name="book" value="{{ $book->id }}"><input type="hidden" name="action" value="score"><input type="hidden" name="activity" value="{{ $a->id }}"><input type="hidden" name="enrollment" value="{{ $learner->id }}">
<label>Raw score <input required type="number" min="0" max="{{ $a->maximum }}" step=".01" name="score" value="{{ $mark?->score }}"></label><button>Save score</button></form>
@elseif($mode==='teach' && $book->status==='approved' && $mark)
<details><summary>Request score correction</summary><form method="post">@csrf<input type="hidden" name="book" value="{{ $book->id }}"><input type="hidden" name="action" value="correction"><input type="hidden" name="score_id" value="{{ $mark->id }}">
<label>Proposed score <input required name="proposed" type="number" step=".01" min="0" max="{{ $a->maximum }}"></label><label>Reason <input required name="reason"></label><label>Supporting reference <input required name="supporting_reference"></label><button>Request review</button></form></details>
@endif
@endforeach
@if($result=$results[$learner->id])
<ul>@foreach($result['components'] as $part=>$value)<li>{{ strtoupper($part) }} · {{ $value['percentage'] }}% · {{ $value['weighted'] }} weighted points</li>@endforeach</ul>
<p>Initial {{ $result['initial'] }} · Term grade {{ $result['grade'] }} · {{ $book->status==='approved'?'Approved':'Provisional' }}</p>
@else<p>Incomplete assessment record</p>@endif
</section>
@endforeach
@if($mode==='teach' && in_array($book->status,['draft','returned']))
<form method="post">@csrf<input type="hidden" name="book" value="{{ $book->id }}"><button name="action" value="submit">Submit class record</button></form>
@elseif($mode==='review' && $book->status==='submitted')
<form method="post">@csrf<input type="hidden" name="book" value="{{ $book->id }}"><label>Review note <input name="note"></label><button name="action" value="return">Return for correction</button><button name="action" value="approve">Approve grades</button></form>
@endif
@foreach($corrections as $c)
<p>Correction {{ $c->id }} · Enrollment {{ $c->enrollment_id }} · Activity {{ $c->assessment_activity_id }} · {{ $c->previous }} → {{ $c->proposed }} · {{ $c->reason }} · {{ $c->supporting_reference }} · {{ $c->status }}</p>
@if($mode==='review' && $c->status==='pending')
<form method="post">@csrf<input type="hidden" name="book" value="{{ $book->id }}"><input type="hidden" name="correction" value="{{ $c->id }}"><button name="action" value="accept_correction">Approve correction</button><button name="action" value="reject_correction">Reject correction</button></form>
@endif @endforeach
@endif
@endsection
