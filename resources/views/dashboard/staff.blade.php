@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $peso  = fn ($v) => '₱'.number_format($v, 2);
    $label = fn ($c) => $c->keys()->map(fn ($k) => \Illuminate\Support\Str::headline($k))->values();
@endphp

<section class="dashboard-hero" aria-labelledby="dashboard-title">
    <div>
        <div class="dashboard-eyebrow">{{ \App\Support\Options::today()->format('l, F j, Y') }}</div>
        <h1 id="dashboard-title">Good day, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h1>
        <p>Here’s your {{ $d['showShs'] && $d['showDriving'] ? 'school operations' : ($d['showShs'] ? 'Senior High School' : 'Driving School') }} overview.</p>
    </div>
    <div class="dashboard-hero-mark" aria-hidden="true"><i class="bi bi-speedometer2"></i></div>
</section>

<section class="dashboard-quick" aria-labelledby="quick-actions-title">
    <div class="dashboard-section-head"><div><h2 id="quick-actions-title">Quick actions</h2><p>Go straight to a common task</p></div></div>
    <nav class="dashboard-actions" aria-label="Common tasks">
        @if ($d['showShs'])
            <a class="dashboard-action action-shs" href="{{ route('students.index') }}"><span class="action-icon"><i class="bi bi-people" aria-hidden="true"></i></span><span><strong>Students</strong><small>Profiles and records</small></span><i class="bi bi-arrow-up-right action-arrow" aria-hidden="true"></i></a>
            <a class="dashboard-action action-shs" href="{{ route('enrollments.index') }}"><span class="action-icon"><i class="bi bi-journal-check" aria-hidden="true"></i></span><span><strong>Enrollments</strong><small>Manage school enrollment</small></span><i class="bi bi-arrow-up-right action-arrow" aria-hidden="true"></i></a>
            @if (auth()->user()->permits('attendance.index'))
                <a class="dashboard-action action-shs" href="{{ route('attendance.index', ['department' => 'shs']) }}">
                    <span class="action-icon"><i class="bi bi-clipboard-check" aria-hidden="true"></i></span>
                    <span><strong>SHS Attendance</strong><small>Class attendance records</small></span>
                    <i class="bi bi-arrow-up-right action-arrow" aria-hidden="true"></i>
                </a>
            @endif
        @endif
        @if ($d['showDriving'])
            @if(auth()->user()->hasRole('admin','driving_staff'))
                <a class="dashboard-action action-driving" href="{{ route('driving-records.index') }}">
                    <span class="action-icon"><i class="bi bi-award" aria-hidden="true"></i></span>
                    <span><strong>TDC batches</strong><small>Assessments &amp; certificates</small></span>
                    <i class="bi bi-arrow-up-right action-arrow" aria-hidden="true"></i>
                </a>
            @endif
            <a class="dashboard-action action-driving" href="{{ route('trainees.index') }}"><span class="action-icon"><i class="bi bi-person-vcard" aria-hidden="true"></i></span><span><strong>Trainees</strong><small>Profiles and course progress</small></span><i class="bi bi-arrow-up-right action-arrow" aria-hidden="true"></i></a>
            <a class="dashboard-action action-driving" href="{{ route('training-sessions.index') }}"><span class="action-icon"><i class="bi bi-signpost-split" aria-hidden="true"></i></span><span><strong>Training sessions</strong><small>Schedule and record lessons</small></span><i class="bi bi-arrow-up-right action-arrow" aria-hidden="true"></i></a>
            @if (auth()->user()->permits('attendance.index'))
                <a class="dashboard-action action-driving" href="{{ route('attendance.index', ['department' => 'driving']) }}">
                    <span class="action-icon"><i class="bi bi-calendar-check" aria-hidden="true"></i></span>
                    <span><strong>Trainee Attendance</strong><small>Driving session records</small></span>
                    <i class="bi bi-arrow-up-right action-arrow" aria-hidden="true"></i>
                </a>
            @endif
        @endif
        @if (auth()->user()->hasRole('admin', 'cashier'))
            <a class="dashboard-action action-shared" href="{{ route('payments.index') }}"><span class="action-icon"><i class="bi bi-cash-coin" aria-hidden="true"></i></span><span><strong>Payments</strong><small>Balances and collections</small></span><i class="bi bi-arrow-up-right action-arrow" aria-hidden="true"></i></a>
        @endif
        <a class="dashboard-action action-shared" href="{{ route('reports.index') }}"><span class="action-icon"><i class="bi bi-bar-chart-line" aria-hidden="true"></i></span><span><strong>Reports</strong><small>Review and export records</small></span><i class="bi bi-arrow-up-right action-arrow" aria-hidden="true"></i></a>
    </nav>
</section>

{{-- ================= key numbers ================= --}}
@if ($d['showShs'])
<section id="at-a-glance" class="dashboard-metrics dashboard-anchor" aria-labelledby="metrics-title">
    <div class="dashboard-section-head flex-wrap gap-2">
        <div>
            <h2 id="metrics-title">Senior High School</h2>
            <p>{{ isset($d['schoolYears']) ? ($d['schoolYear'] ? 'School year '.$d['schoolYear'] : 'Activity across all school years') : 'Current totals across your workspace' }}</p>
        </div>
        @isset($d['schoolYears'])
            <form method="GET" action="{{ route('dashboard') }}#at-a-glance" class="d-flex flex-wrap align-items-center gap-2">
                <input type="hidden" name="driving_month" value="{{ $d['drivingMonth'] }}">
                <input type="hidden" name="finance_year" value="{{ $d['financeYear'] ?? 'all' }}">
                <label for="dashboard-term" class="small fw-semibold">Academic term</label>
                <select id="dashboard-term" name="academic_term_id" class="form-select form-select-sm w-auto">
                    <option value="">All SHS terms in selected year</option>
                    @foreach ($d['terms'] as $id => $termLabel)<option value="{{ $id }}" @selected($d['termId'] == $id)>{{ $termLabel }}</option>@endforeach
                </select>
                <label for="dashboard-school-year" class="small fw-semibold">School year</label>
                <select id="dashboard-school-year" onchange="this.form.academic_term_id.value = ''" name="school_year" class="form-select form-select-sm w-auto">
                    <option value="all" @selected($d['schoolYear'] === null)>All school years</option>
                    @foreach ($d['schoolYears'] as $year)
                        <option value="{{ $year }}" @selected($d['schoolYear'] === $year)>{{ $year }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Apply</button>
            </form>
        @endisset
    </div>
    <div class="stat-strip dashboard-stat-strip">
        <div class="stat"><div class="num">{{ $d['students'] }}</div><div class="lbl">{{ isset($d['schoolYears']) ? 'Students with enrollment records' : 'Active students' }}</div></div>
        <div class="stat"><div class="num">{{ $d['enrolled'] }}</div><div class="lbl">{{ isset($d['schoolYears']) ? 'Active enrollments' : 'Enrolled this school year' }}</div></div>
    </div>
</section>
@endif

@if ($d['showDriving'])
<section id="driving-summary" class="dashboard-metrics dashboard-anchor" aria-labelledby="driving-summary-title">
    <div class="dashboard-section-head flex-wrap gap-2">
        <h2 id="driving-summary-title">Driving School</h2>
        @isset($d['schoolYears'])
            <form method="GET" action="{{ route('dashboard') }}#driving-summary" class="d-flex flex-wrap align-items-center gap-2">
                <input type="hidden" name="academic_term_id" value="{{ $d['termId'] }}">
                <input type="hidden" name="school_year" value="{{ $d['schoolYear'] ?? 'all' }}">
                <input type="hidden" name="finance_year" value="{{ $d['financeYear'] ?? 'all' }}">
                <label for="driving-month" class="small fw-semibold">Enrollment and session month</label>
                <input id="driving-month" type="month" name="driving_month" value="{{ $d['drivingMonth'] }}" class="form-control form-control-sm w-auto">
                <button class="btn btn-primary btn-sm">Apply</button>
                @if ($d['drivingMonth'])
                    <a href="{{ route('dashboard', request()->only('academic_term_id', 'school_year', 'finance_year')) }}#driving-summary">All dates</a>
                @else
                    <span class="small text-secondary">All dates</span>
                @endif
            </form>
        @endisset
    </div>
    <div class="stat-strip dashboard-stat-strip">
        <div class="stat"><div class="num">{{ $d['trainees'] }}</div><div class="lbl">{{ isset($d['schoolYears']) ? 'Trainees with course enrollments' : 'Active trainees' }}</div></div>
        <div class="stat"><div class="num">{{ $d['ongoing'] }}</div><div class="lbl">Ongoing driving courses</div></div>
        <div class="stat"><div class="num">{{ $d['instructors'] }}</div><div class="lbl">Currently active instructors</div></div>
        <div class="stat"><div class="num">{{ $d['vehicles'] }}<small class="fs-6 text-secondary"> / {{ $d['vehicleTotal'] }}</small></div>
            <div class="lbl">Vehicles available ({{ $d['vehiclesToday'] }} in use today)</div></div>
    </div>
</section>
@endif

<section id="payments-summary" class="dashboard-metrics" aria-labelledby="payments-summary-title">
    <div class="dashboard-section-head flex-wrap gap-2">
        <h2 id="payments-summary-title">Payments</h2>
        @isset($d['financeYears'])
            <form method="GET" action="{{ route('dashboard') }}#payments-summary" class="d-flex flex-wrap align-items-center gap-2">
                <input type="hidden" name="academic_term_id" value="{{ $d['termId'] }}">
                <input type="hidden" name="school_year" value="{{ $d['schoolYear'] ?? 'all' }}">
                <input type="hidden" name="driving_month" value="{{ $d['drivingMonth'] }}">
                <label for="finance-year" class="small fw-semibold">Collection year (June to May)</label>
                <select id="finance-year" name="finance_year" class="form-select form-select-sm w-auto">
                    <option value="all" @selected($d['financeYear'] === null)>All years</option>
                    @foreach ($d['financeYears'] as $year)
                        <option value="{{ $year }}" @selected($d['financeYear'] === $year)>{{ $year }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary btn-sm">Apply</button>
            </form>
        @endisset
    </div>
    <div class="stat-strip dashboard-stat-strip">
        <div class="stat"><div class="num">{{ $peso($d['collected']) }}</div><div class="lbl">Total collected</div></div>
        <div class="stat warn"><div class="num">{{ $peso($d['outstanding']) }}</div><div class="lbl">Current outstanding balances ({{ $d['withBalance'] }} accounts)</div></div>
    </div>
</section>

@isset($d['attendanceToday'])
<section class="dashboard-metrics" aria-labelledby="attendance-today-title">
    <div class="dashboard-section-head">
        <div><h2 id="attendance-today-title">Today's SHS attendance</h2><p>Student counts are distinct per status. The rate includes late arrivals and excludes excused records.</p></div>
    </div>
    <div class="stat-strip dashboard-stat-strip">
        <div class="stat"><div class="num">{{ $d['attendanceToday']['present'] }}</div><div class="lbl">Students present today</div></div>
        <div class="stat"><div class="num">{{ $d['attendanceToday']['absent'] }}</div><div class="lbl">Students absent today</div></div>
        <div class="stat"><div class="num">{{ $d['attendanceToday']['rate'] === null ? '—' : $d['attendanceToday']['rate'].'%' }}</div><div class="lbl">Today's attendance rate</div></div>
        <div class="stat"><div class="num">{{ $d['attendanceToday']['pending'] }}</div><div class="lbl">Classes with pending attendance</div></div>
    </div>
</section>
@endisset

{{-- ================= analytics ================= --}}
<div class="row g-2 mb-3 dashboard-charts">
    @if ($d['showShs'])
        <div class="col-12"><div class="section-heading department-shs">Senior High School overview</div></div>
        <div class="col-lg-4"><div class="panel panel-pad"><h2>Students per strand</h2><div class="chart-box"><canvas id="cStrand"></canvas></div></div></div>
        <div class="col-lg-4"><div class="panel panel-pad"><h2>Average grade per subject</h2><div class="chart-box"><canvas id="cGrades"></canvas></div></div></div>
        <div class="col-lg-4"><div class="panel panel-pad"><h2>Student attendance</h2><div class="chart-box"><canvas id="cShsAtt"></canvas></div></div></div>
    @endif
    @if ($d['showDriving'])
        <div class="col-12"><div class="section-heading department-driving">Driving School overview</div></div>
        <div class="col-lg-4"><div class="panel panel-pad"><h2>Enrollments per driving course</h2><div class="chart-box"><canvas id="cCourse"></canvas></div></div></div>
        <div class="col-lg-4"><div class="panel panel-pad"><h2>Training sessions by status</h2><div class="chart-box"><canvas id="cSessions"></canvas></div></div></div>
    @endif
    <div class="col-lg-4"><div class="panel panel-pad"><h2>Collections, {{ $d['financeYear'] ?? 'last 6 months' }} (₱)</h2><div class="chart-box"><canvas id="cMoney"></canvas></div></div></div>
</div>

<div class="dashboard-details">
    {{-- ---------- Driving: upcoming + progress ---------- --}}
    @if ($d['showDriving'])
        <div class="dashboard-detail">
            <div class="panel">
                <div class="panel-head"><h2>Upcoming training sessions (next 7 days)</h2><a href="{{ route('training-sessions.index') }}" class="small">View all</a></div>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>Date</th><th>Time</th><th>Trainee</th><th>Instructor</th><th>Vehicle</th></tr></thead>
                    <tbody>
                    @forelse ($d['upcoming'] as $s)
                        <tr>
                            <td>{{ $s->session_date->format('D, M d') }}</td><td>{{ $s->time_range }}</td>
                            <td>{{ $s->courseEnrollment->trainee->full_name }} <span class="text-secondary">({{ $s->courseEnrollment->course->code }})</span></td>
                            <td>{{ $s->instructor->name }}</td><td>{{ $s->vehicle->plate_no ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">No sessions scheduled for the next 7 days.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
        <div class="dashboard-detail">
            <div class="panel">
                <div class="panel-head"><h2>Driving-training progress</h2></div>
                <div class="table-responsive"><table class="table">
                    <tbody>
                    @forelse ($d['progress'] as $e)
                        <tr>
                            <td>{{ $e->trainee->full_name }}<div class="small text-secondary">{{ $e->course->code }} &middot; {{ $e->hours_summary }}</div></td>
                            <td style="width:40%"><div class="bar"><span class="{{ $e->progress >= 100 ? 'done' : '' }}" style="width:{{ $e->progress }}%"></span></div></td>
                            <td class="text-end">{{ $e->progress }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty">No ongoing courses.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
    @endif

    {{-- ---------- SHS: at-risk students ---------- --}}
    @if ($d['showShs'])
        <div class="dashboard-detail">
            <div class="panel">
                <div class="panel-head"><h2>Students who may need academic assistance</h2></div>
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>Student</th><th>Section</th><th class="text-end">Average</th></tr></thead>
                    <tbody>
                    @forelse ($d['atRisk'] as $e)
                        <tr><td>{{ $e->student->full_name }}</td><td>{{ $e->section->name }}</td>
                            <td class="text-end text-danger fw-semibold">{{ number_format($e->grades_avg_grade, 1) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="empty">No students below the passing average (75).</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
    @endif

    {{-- ---------- Finance ---------- --}}
    @if (auth()->user()->hasRole('admin', 'cashier'))
    <div class="dashboard-detail">
        <div class="panel">
            <div class="panel-head"><h2>Largest outstanding balances</h2><a href="{{ route('payments.index', ['filter' => 'balance']) }}" class="small">View all</a></div>
            <div class="table-responsive"><table class="table">
                <tbody>
                @forelse ($d['topBalances'] as $a)
                    <tr>
                        <td><a href="{{ route('payments.account', [$a['type'], $a['id']]) }}">{{ $a['name'] }}</a>
                            <div class="small text-secondary">{{ ucfirst($a['type']) }}</div></td>
                        <td class="text-end fw-semibold">{{ $peso($a['balance']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="empty">All accounts are settled.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    @endif
    {{-- ---------- Announcements ---------- --}}
    <div class="dashboard-detail">
        <div class="panel panel-pad">
            <h2>Announcements</h2>
            @forelse ($d['announcements'] as $a)
                <div class="note mb-2"><strong>{{ $a->title }}</strong> <span class="text-secondary small">{{ $a->created_at->diffForHumans() }}</span><br>{{ $a->body }}</div>
            @empty
                <div class="text-secondary">No announcements.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const palette = ['#14263b', '#f5b301', '#3a7ca5', '#81b29a', '#e07a5f', '#8d99ae'];
function draw(id, type, labels, data, name) {
    const el = document.getElementById(id);
    if (!el) return;
    new Chart(el, {
        type,
        data: { labels, datasets: [{ label: name, data, backgroundColor: type === 'bar' ? '#1f3a57' : palette, borderWidth: 0, borderRadius: type === 'bar' ? 4 : 0 }] },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: type === 'doughnut', position: 'bottom' } },
            scales: type === 'bar' ? { y: { beginAtZero: true } } : {}
        }
    });
}
@if ($d['showShs'])
    draw('cStrand', 'bar', @json($d['byStrand']->keys()), @json($d['byStrand']->values()), 'Students');
    draw('cGrades', 'bar', @json($d['avgBySubject']->keys()), @json($d['avgBySubject']->values()), 'Average');
    draw('cShsAtt', 'doughnut', @json($label($d['shsAttendance'])), @json($d['shsAttendance']->values()), 'Attendance');
@endif
@if ($d['showDriving'])
    draw('cCourse', 'bar', @json($d['byCourse']->keys()), @json($d['byCourse']->values()), 'Enrollments');
    draw('cSessions', 'doughnut', @json($label($d['sessionStatus'])), @json($d['sessionStatus']->values()), 'Sessions');
@endif
draw('cMoney', 'bar', @json($d['monthLabels']), @json($d['monthValues']), 'Collected');
</script>
@endpush
