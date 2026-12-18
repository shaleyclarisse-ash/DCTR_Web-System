@extends('layouts.app')
@section('title', 'SHS Attendance')
@section('content')
<div class="page-head"><div><h1>SHS Attendance</h1><div class="sub">Select a class schedule and month to open its attendance sheet.</div></div></div>
@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('attendance.index', ['department' => 'shs']) }}" class="panel panel-pad mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-lg">
            <label class="form-label" for="attendance-schedule">Class schedule</label>
            <select id="attendance-schedule" name="schedule" class="form-select" required>
                <option value="">Select class schedule</option>
                @foreach ($schedules as $id => $label)
                    <option value="{{ $id }}" @selected((string) $scheduleId === (string) $id)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm col-lg-auto">
            <label class="form-label" for="attendance-month">Report month</label>
            <input id="attendance-month" type="month" name="month" value="{{ $month->format('Y-m') }}" max="{{ \App\Support\Options::today()->format('Y-m') }}" class="form-control" required>
        </div>
        <div class="col-sm-auto">
            <button class="btn btn-ink w-100">Load sheet</button>
        </div>
        <div class="col-sm-auto">
            <button type="submit" class="btn btn-outline-primary" formaction="{{ route('attendance.sf2') }}">Export saved SF2 (Excel)</button>
            <button type="submit" class="btn btn-outline-secondary" formaction="{{ route('attendance.sf2') }}" formtarget="_blank" name="export" value="print">Print saved SF2</button>
        </div>
    </div>
</form>

@if ($scheduleId && $rows->isNotEmpty())
    @php
        $codes = ['present' => 'P', 'absent' => 'A', 'late' => 'T', 'excused' => 'E'];
        $groups = ['Male', 'Female', 'Sex not recorded'];
        $today = \App\Support\Options::today()->toDateString();
        $dailyTotals = [];
    @endphp
    <form id="attendance-sheet" method="POST" action="{{ route('attendance.store') }}" class="panel attendance-sheet">
        @csrf
        <input type="hidden" name="schedule" value="{{ $scheduleId }}">
        <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
        <input type="hidden" name="changes" id="attendance-changes">
        <header class="attendance-report-header">
            <img src="{{ asset('images/dctr-logo.jpg') }}" alt="" width="56" height="56">
            <h2 id="attendance-sheet-title">Daily Attendance Report of Learners</h2>
            <dl>
                <div><dt>School</dt><dd>DCTR College &amp; Driving School, Inc.</dd></div>
                <div><dt>School year</dt><dd>{{ $schoolYear }}</dd></div>
                <div><dt>Report month</dt><dd>{{ $month->format('F Y') }}</dd></div>
                <div><dt>Grade level</dt><dd>{{ $schedule->section->grade_level }}</dd></div>
                <div><dt>Section</dt><dd>{{ $schedule->section->name }}</dd></div>
                <div><dt>Subject</dt><dd>{{ $schedule->subject->name }}</dd></div>
            </dl>
        </header>
        <div class="attendance-sheet-toolbar">
            <ul class="attendance-legend" aria-label="Attendance codes">
                @foreach ($statuses as $status)
                    <li><b class="attendance-code" data-mark="{{ $status }}">{{ $codes[$status] }}</b> {{ $status === 'late' ? 'Tardy' : ucfirst($status) }}</li>
                @endforeach
            </ul>
            <div class="attendance-fill" id="attendance-fill-controls" hidden>
                <label class="visually-hidden" for="attendance-fill-date">Day to fill</label>
                <select class="form-select form-select-sm" id="attendance-fill-date">
                    @foreach ($days->filter(fn ($day) => $day->toDateString() <= $today) as $day)
                        <option value="{{ $day->toDateString() }}" @selected($loop->last)>{{ $day->format('D, M j') }}</option>
                    @endforeach
                </select>
                <button type="button" class="btn btn-sm btn-outline-success" id="attendance-fill">Mark blanks present</button>
            </div>
        </div>
        <div class="attendance-sheet-scroll" role="region" aria-labelledby="attendance-sheet-title" tabindex="0">
            <table class="attendance-grid">
                <thead>
                    <tr>
                        <th scope="col" rowspan="2" class="attendance-learner">Learner's name <small>Last name, first name, middle name</small></th>
                        @foreach ($days as $day)
                            <th scope="col" class="attendance-day {{ $day->toDateString() > $today ? 'attendance-future' : '' }} {{ $day->isFriday() ? 'attendance-week-end' : '' }}" rowspan="2">
                                <time datetime="{{ $day->toDateString() }}">{{ $day->day }}<small>{{ $day->format('D') }}</small></time>
                            </th>
                        @endforeach
                        <th colspan="2" scope="colgroup">Total for the month</th>
                        <th scope="col" rowspan="2" class="attendance-remark">Remarks</th>
                    </tr>
                    <tr>
                        <th scope="col">Absent</th>
                        <th scope="col">Tardy</th>
                    </tr>
                </thead>
                @foreach ($groups as $group)
                    @continue(!$rows->has($group))
                    @php $groupTotals = []; @endphp
                    <tbody data-attendance-group>
                        @foreach ($rows[$group] as $enrollment)
                            @php
                                $learnerId = $enrollment->id;
                                $name = $enrollment->student->full_name;
                                $rowTotals = ['absent' => 0, 'late' => 0];
                                $savedRemark = $remarks[$learnerId] ?? '';
                                $draftRemark = data_get($draft, "remarks.$learnerId");
                            @endphp
                            <tr data-learner="{{ $learnerId }}">
                                <th scope="row" class="attendance-learner">{{ $name }}</th>
                                @foreach ($days as $day)
                                    @php
                                        $date = $day->toDateString();
                                        $saved = $existing[$learnerId][$date]->status ?? '';
                                        $editable = $date <= $today && ($activeIds->has($learnerId) || $saved !== '');
                                        $pending = data_get($draft, "marks.$date.$learnerId");
                                        $current = $editable && in_array($pending, $statuses, true) ? $pending : $saved;
                                        if (isset($rowTotals[$current])) {
                                            $rowTotals[$current]++;
                                        }
                                        if (in_array($current, ['present', 'late'], true)) {
                                            $groupTotals[$date] = ($groupTotals[$date] ?? 0) + 1;
                                        }
                                    @endphp
                                    <td class="attendance-cell {{ $date > $today ? 'attendance-future' : '' }} {{ $day->isFriday() ? 'attendance-week-end' : '' }}">
                                        @if ($editable)
                                            <select data-date="{{ $date }}" data-saved="{{ $saved }}" aria-label="{{ $name }} on {{ $day->format('F j, Y') }}">
                                                @if ($saved === '')
                                                    <option value="" @selected($current === '')>—</option>
                                                @endif
                                                @foreach ($statuses as $status)
                                                    <option value="{{ $status }}" data-code="{{ $codes[$status] }}" @selected($current === $status)>{{ $status === 'late' ? 'Tardy' : ucfirst($status) }}</option>
                                                @endforeach
                                            </select>
                                            <span class="attendance-code attendance-cell-code" data-mark="{{ $current }}" aria-hidden="true">{{ $codes[$current] ?? '—' }}</span>
                                        @else
                                            <span class="text-muted" aria-label="Unavailable">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="attendance-total" data-row-total="absent">{{ $rowTotals['absent'] }}</td>
                                <td class="attendance-total" data-row-total="late">{{ $rowTotals['late'] }}</td>
                                <td class="attendance-remark">
                                    <input type="text" maxlength="255" value="{{ is_string($draftRemark) ? $draftRemark : $savedRemark }}" data-saved="{{ $savedRemark }}" aria-label="Remarks for {{ $name }}">
                                </td>
                            </tr>
                        @endforeach
                        <tr class="attendance-subtotal">
                            <th scope="row" class="attendance-learner">{{ $group }} total per day</th>
                            @foreach ($days as $day)
                                @php
                                    $date = $day->toDateString();
                                    $dailyTotals[$date] = ($dailyTotals[$date] ?? 0) + ($groupTotals[$date] ?? 0);
                                @endphp
                                <td data-group-total="{{ $date }}" class="{{ $day->isFriday() ? 'attendance-week-end' : '' }}">{{ $date <= $today ? ($groupTotals[$date] ?? 0) : '' }}</td>
                            @endforeach
                            <td colspan="3"></td>
                        </tr>
                    </tbody>
                @endforeach
                <tfoot>
                    <tr class="attendance-subtotal">
                        <th scope="row" class="attendance-learner">Combined total per day</th>
                        @foreach ($days as $day)
                            <td data-day-total="{{ $day->toDateString() }}" class="{{ $day->isFriday() ? 'attendance-week-end' : '' }}">{{ $day->toDateString() <= $today ? ($dailyTotals[$day->toDateString()] ?? 0) : '' }}</td>
                        @endforeach
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="attendance-sheet-footer">
            <p class="mb-0">Daily totals count present and tardy learners.</p>
            <button type="submit" class="btn btn-accent px-4" disabled>Save attendance</button>
        </div>
    </form>
    @push('scripts')
        <script>
            (() => {
                const sheet = document.getElementById('attendance-sheet');
                const groups = [...sheet.querySelectorAll('[data-attendance-group]')].map(group => ({
                    rows: [...group.querySelectorAll('[data-learner]')].map(row => ({
                        id: row.dataset.learner,
                        cells: [...row.querySelectorAll('[data-date]')],
                        remark: row.querySelector('input'),
                        totals: Object.fromEntries([...row.querySelectorAll('[data-row-total]')].map(total => [total.dataset.rowTotal, total])),
                    })),
                    totals: [...group.querySelectorAll('[data-group-total]')].filter(total => total.textContent !== ''),
                }));
                const dailyTotals = [...sheet.querySelectorAll('[data-day-total]')].filter(total => total.textContent !== '');
                const cells = groups.flatMap(group => group.rows.flatMap(row => row.cells));
                const fillDate = document.getElementById('attendance-fill-date');
                const fill = document.getElementById('attendance-fill');
                const save = sheet.querySelector('button[type="submit"]');
                const changes = document.getElementById('attendance-changes');

                function updateSheet() {
                    const marks = {};
                    const remarks = {};
                    const daily = {};

                    for (const group of groups) {
                        const groupDaily = {};
                        for (const row of group.rows) {
                            const counts = { absent: 0, late: 0 };
                            for (const cell of row.cells) {
                                const { date, saved } = cell.dataset;
                                const status = cell.value;
                                const code = cell.nextElementSibling;
                                code.dataset.mark = status;
                                code.textContent = cell.selectedOptions[0].dataset.code ?? '—';

                                if (status === 'absent' || status === 'late') counts[status]++;
                                if (status === 'present' || status === 'late') {
                                    groupDaily[date] = (groupDaily[date] ?? 0) + 1;
                                    daily[date] = (daily[date] ?? 0) + 1;
                                }
                                if (status !== saved) (marks[date] ??= {})[row.id] = status;
                            }
                            row.totals.absent.textContent = counts.absent;
                            row.totals.late.textContent = counts.late;
                            if (row.remark.value !== row.remark.dataset.saved) remarks[row.id] = row.remark.value;
                        }
                        group.totals.forEach(total => { total.textContent = groupDaily[total.dataset.groupTotal] ?? 0; });
                    }

                    dailyTotals.forEach(total => { total.textContent = daily[total.dataset.dayTotal] ?? 0; });
                    fill.disabled = !cells.some(cell => cell.dataset.date === fillDate.value && cell.value === '');
                    save.disabled = Object.keys(marks).length === 0 && Object.keys(remarks).length === 0;
                    changes.value = JSON.stringify({ marks, remarks });
                }

                fill.addEventListener('click', () => {
                    for (const cell of cells) {
                        if (cell.dataset.date === fillDate.value && cell.value === '') cell.value = 'present';
                    }
                    updateSheet();
                    save.focus();
                });
                sheet.addEventListener('change', updateSheet);
                sheet.addEventListener('input', event => {
                    if (event.target.matches('.attendance-remark input')) updateSheet();
                });
                sheet.addEventListener('submit', updateSheet);
                document.getElementById('attendance-fill-controls').hidden = fillDate.options.length === 0;
                updateSheet();
            })();
        </script>
    @endpush
@elseif ($scheduleId)
    <div class="panel empty">No enrolled students or attendance records found for this class and month.</div>
@elseif ($schedules->isEmpty())
    <div class="panel empty">You have no assigned class schedules.</div>
@endif
@endsection
