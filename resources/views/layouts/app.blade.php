<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.session-timeout')
    <title>@yield('title', 'Dashboard') | DCTR</title>
    <link href="{{ asset('css/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body @class(['app-shell', 'students-index' => request()->routeIs('students.index')])>
@php
    $me   = auth()->user();
    $role = $me->role;
    $workspaceRoles = request()->attributes->get('workspace_roles', []);
    $portalRoles = ['student', 'trainee', 'teacher', 'instructor'];
    $routeName = request()->route()?->getName() ?? '';
    $teacherForm = request()->routeIs('users.create', 'users.edit') && request()->query('from') === 'teachers';
    $workspace = match (true) {
        str_starts_with($routeName, 'registrar.') || ($role === 'registrar' && in_array($routeName, ['attendance.index','reports.index','reports.show'])) => ['Registrar', 'department-shared'],
        $routeName === 'attendance.index' && ($department ?? null) === 'driving' => ['Driving School', 'department-driving'],
        str_starts_with($routeName, 'students.')
            || $teacherForm || $routeName === 'teachers.index'
            || str_starts_with($routeName, 'enrollments.')
            || str_starts_with($routeName, 'sections.')
            || str_starts_with($routeName, 'subjects.')
            || str_starts_with($routeName, 'class-schedules.')
            || in_array($routeName, ['grades.index', 'grades.store', 'attendance.index', 'attendance.store', 'portal.student', 'portal.teacher'], true) => ['Senior High School', 'department-shs'],
        str_starts_with($routeName, 'trainees.')
            || str_starts_with($routeName, 'course-enrollments.')
            || str_starts_with($routeName, 'training-sessions.')
            || str_starts_with($routeName, 'courses.')
            || str_starts_with($routeName, 'instructors.')
            || str_starts_with($routeName, 'vehicles.')
            || in_array($routeName, ['portal.trainee', 'portal.instructor'], true) => ['Driving School', 'department-driving'],
        str_starts_with($routeName, 'payments.')
            || str_starts_with($routeName, 'rooms.')
            || str_starts_with($routeName, 'reports.')
            || str_starts_with($routeName, 'announcements.')
            || str_starts_with($routeName, 'users.') => ['Shared administration', 'department-shared'],
        $routeName === 'portal.vmv' => ['About DCTR', 'department-shared'],
        default => [$role === 'admin' ? 'School operations' : $me->role_label, 'department-shared'],
    };

    // [label, icon, route name, active pattern, roles allowed]  (the administrator sees everything except personal portals)
    $nav = [
        'About DCTR' => [
            ['Vision, Mission, and Core Values', 'bi-compass', 'portal.vmv', 'portal.vmv', ['admin', 'shs_staff', 'driving_staff', 'teacher', 'instructor', 'student', 'trainee']],
        ],
        '' => [
            ['Dashboard', 'bi-speedometer2', 'dashboard', 'dashboard', ['shs_staff', 'driving_staff']],
            ['Dashboard', 'bi-speedometer2', 'portal.student', 'portal.student', ['student']],
            ['Announcements', 'bi-megaphone', 'portal.student.announcements', 'portal.student.announcements', ['student']],
            ['Class Schedule', 'bi-calendar-week', 'portal.student.schedule', 'portal.student.schedule', ['student']],
            ['Grades', 'bi-award', 'portal.student.grades', 'portal.student.grades', ['student']],
            ['Payment History', 'bi-receipt', 'portal.student.payments', 'portal.student.payments', ['student']],
            ['Dashboard', 'bi-speedometer2', 'portal.trainee', 'portal.trainee', ['trainee']],
            ['Announcements', 'bi-megaphone', 'portal.trainee.announcements', 'portal.trainee.announcements', ['trainee'], true],
            ['Upcoming Sessions', 'bi-calendar-week', 'portal.trainee.sessions', 'portal.trainee.sessions', ['trainee'], true],
            ['Training Records', 'bi-journal-check', 'portal.trainee.records', 'portal.trainee.records', ['trainee'], true],
            ['Payment History', 'bi-receipt', 'portal.trainee.payments', 'portal.trainee.payments', ['trainee'], true],
            ['My Classes', 'bi-calendar3', 'portal.teacher', 'portal.teacher', ['teacher']],
            ['My Sessions', 'bi-car-front', 'portal.instructor', 'portal.instructor', ['instructor']],
            ['Schedule Changes', 'bi-bell', 'portal.notices', 'portal.notices', ['student', 'teacher', 'trainee', 'instructor']],
        ],
        'Senior High School' => [
            ['Students', 'bi-people', 'students.index', 'students.*', ['shs_staff']],
            ['Enrollments', 'bi-journal-check', 'enrollments.index', 'enrollments.*', ['shs_staff']],
            ['Teachers', 'bi-person-video3', 'teachers.index', 'teachers.index', ['shs_staff']],
            ['Sections', 'bi-diagram-3', 'sections.index', 'sections.*', ['shs_staff']],
            ['Subjects', 'bi-book', 'subjects.index', 'subjects.*', ['shs_staff']],
            ['Class Schedules', 'bi-calendar-week', 'class-schedules.index', 'class-schedules.*', ['shs_staff']],
            ['Quarterly grades', 'bi-award', 'grades.index', 'grades.*', ['shs_staff', 'teacher']],
            ['Configure weighted grades', 'bi-sliders', 'grading.configure', 'grading.configure', []],
            ['Weighted class records', 'bi-journal-text', 'grading.teach', 'grading.teach', ['teacher']],
            ['School Head grade review', 'bi-clipboard-check', 'grading.review', 'grading.review', ['school_head']],
            ['Approved academic grades', 'bi-award', 'grading.report', 'grading.report', ['student']],
            ['Attendance', 'bi-clipboard-check', 'attendance.index', 'attendance.*', ['shs_staff', 'driving_staff', 'teacher']],
        ],
        'Driving School' => [
            ['Trainees', 'bi-person-vcard', 'trainees.index', 'trainees.*', ['driving_staff']],
            ['Course Enrollments', 'bi-journal-check', 'course-enrollments.index', 'course-enrollments.*', ['driving_staff']],
            ['Batches & certificates', 'bi-journal-check', 'driving-records.index', 'driving-records.*', ['driving_staff']],
            ['Training Sessions', 'bi-signpost-split', 'training-sessions.index', 'training-sessions.*', ['driving_staff']],
            ['Courses', 'bi-collection', 'courses.index', 'courses.*', ['driving_staff']],
            ['Instructors', 'bi-person-workspace', 'instructors.index', 'instructors.*', ['driving_staff']],
            ['Vehicles', 'bi-truck-front', 'vehicles.index', 'vehicles.*', ['driving_staff']],
        ],
        'Registrar' => [
            ...($role === 'registrar' ? [
                ['Dashboard', 'bi-clipboard-check', 'registrar.index', 'registrar.index', ['registrar']],
            ] : []),
            ['Learner Records', 'bi-person-lines-fill', 'registrar.learners', ['registrar.learners','registrar.learner'], ['registrar']],
            ['Enrollment Review', 'bi-journal-check', 'registrar.enrollments', 'registrar.enrollments', ['registrar']],
            ['Document Requirements', 'bi-folder-check', 'registrar.documents', 'registrar.documents', ['registrar']],
            ...($role === 'registrar' ? [
                ['Attendance', 'bi-clipboard-check', 'attendance.index', 'attendance.*', ['registrar']],
                ['Approved academic grades', 'bi-award', 'grading.report', 'grading.report', ['registrar']],
                ['Reports', 'bi-bar-chart', 'reports.index', 'reports.*', ['registrar']],
            ] : []),
            ['Record Corrections', 'bi-pencil-square', 'registrar.corrections', 'registrar.corrections', ['registrar']],
        ],
        'Cashiering' => [
            ...($role === 'cashier' ? [
                ['Dashboard', 'bi-speedometer2', 'cashier.dashboard', 'cashier.dashboard', ['cashier']],
            ] : []),
            ...($role === 'admin' ? [
                ['Financial approvals', 'bi-clipboard-check', 'payments.reviews', 'payments.reviews', ['admin']],
            ] : []),
            ['Payments and Balances', 'bi-cash-coin', 'payments.index', ['payments.index', 'payments.account'], ['cashier']],
            ["Today's Collections", 'bi-wallet2', 'payments.collections', 'payments.collections', ['cashier']],
            ['Receipt Lookup', 'bi-receipt', 'payments.lookup', ['payments.lookup', 'payments.receipt'], ['cashier']],
            ['Payment Reversals', 'bi-arrow-counterclockwise', 'payments.reversals', 'payments.reversals', ['cashier']],
        ],
        'Administration' => [
            ['Classrooms', 'bi-door-open', 'rooms.index', 'rooms.*', []],
            ['Academic Terms', 'bi-calendar3', 'academic-terms.index', 'academic-terms.*', []],
            ['Shared Profiles', 'bi-person-lines-fill', 'profiles.index', 'profiles.*', []],
            ['Reports', 'bi-bar-chart-line', 'reports.index', 'reports.*', ['shs_staff', 'driving_staff']],
            ['Announcements', 'bi-megaphone', 'announcements.index', 'announcements.*', ['shs_staff', 'driving_staff']],
            ['Users', 'bi-shield-lock', 'users.index', 'users.*', []],
        ],
        'Messages' => [
            ['Notifications', 'bi-envelope', 'notices.index', 'notices.*', ['admin', 'registrar', 'teacher']],
        ],
    ];
    $allowed = fn ($roles) => $role === 'admin'
        ? (empty($roles) || ! empty(array_diff($roles, $portalRoles)))
        : in_array($role, $roles, true);
@endphp

<a class="skip-link" href="#main-content">Skip to main content</a>
<header class="topbar">
    <button class="btn btn-sm btn-outline-light d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar" aria-controls="sidebar" aria-expanded="false" aria-label="Toggle navigation"><i class="bi bi-list" aria-hidden="true"></i></button>
    <div class="topbar-brand d-lg-none">
        <img class="school-logo-small" src="{{ asset('images/dctr-logo.jpg') }}" alt="DCTR College &amp; Driving School logo">
        <strong>DCTR</strong>
    </div>
    <span class="workspace-context {{ $workspace[1] }} d-none d-lg-inline-flex">{{ $workspace[0] }}</span>
    @if ($me->is_active)
        <div class="dropdown ms-auto" id="learner-notifications" data-url="{{ route('notices.panel') }}">
            <button class="btn btn-outline-light position-relative" type="button" data-bs-toggle="dropdown"
                    data-bs-auto-close="outside" aria-expanded="false" aria-controls="notice-panel" aria-label="Notifications" title="Notifications">
                <i class="bi bi-bell" aria-hidden="true"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" hidden></span>
            </button>
            <section id="notice-panel" aria-label="Notifications" class="dropdown-menu dropdown-menu-end p-0 shadow">
                <header class="notice-heading">
                    <h2 class="h6 m-0">Notifications</h2>
                    <form method="POST" action="{{ route('notices.read-all', [], false) }}">
                        @csrf
                        <button type="submit" class="notice-bulk">Mark all as read</button>
                    </form>
                </header>
                <div data-notice-list aria-live="polite">Loading…</div>
            </section>
        </div>
        @push('scripts')
            <script src="{{ asset('js/learner-notifications.js') }}?v=2"></script>
        @endpush
    @endif
    <div class="dropdown account-dropdown">
        <button id="account-menu-toggle" class="btn account-toggle dropdown-toggle" type="button" data-bs-toggle="dropdown"
                data-bs-offset="0,12" data-bs-auto-close="outside" aria-expanded="false" aria-label="Account menu for {{ $me->name }}">
            <i class="bi bi-person-circle" aria-hidden="true"></i>
            <span class="account-name d-none d-sm-inline-block">{{ $me->name }}</span>
        </button>
        <div class="dropdown-menu dropdown-menu-end account-menu" aria-labelledby="account-menu-toggle">
            <div class="account-details">
                <i class="bi bi-person account-avatar" aria-hidden="true"></i>
                <div>
                    <div class="fw-semibold">{{ $me->name }}</div>
                    <div class="small text-secondary">{{ $me->email }}</div>
                    @if (count($workspaceRoles) <= 1 && $me->name !== $me->role_label)
                        <div class="small text-secondary">{{ $me->role_label }}</div>
                    @endif
                </div>
            </div>
            @if (count($workspaceRoles) > 1)
                <form class="account-workspace" method="POST" action="{{ route('workspace.switch') }}">
                    @csrf
                    <label class="form-label" for="workspace-role">Workspace</label>
                    <div class="d-flex flex-wrap gap-2">
                        <select class="form-select form-select-sm" id="workspace-role" name="role">
                            @foreach ($workspaceRoles as $key)
                                <option value="{{ $key }}" @selected($key === $role)>{{ \App\Models\User::ROLES[$key] }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-accent btn-sm">Switch</button>
                    </div>
                </form>
            @endif
            <hr class="dropdown-divider">
            @if ($me->permits('access.index'))
                <a class="dropdown-item" href="{{ route('access.index') }}"><i class="bi bi-shield-lock" aria-hidden="true"></i>Manage access</a>
            @endif
            @if ($me->permits('audit.index'))
                <a class="dropdown-item" href="{{ route('audit.index') }}"><i class="bi bi-journal-text" aria-hidden="true"></i>Audit log</a>
            @endif
            <a class="dropdown-item" href="{{ route('password.edit') }}"><i class="bi bi-key" aria-hidden="true"></i>Change password</a>
            <hr class="dropdown-divider">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item account-logout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>Log out</button>
            </form>
        </div>
    </div>
</header>

<aside id="sidebar" class="sidebar collapse d-lg-flex" aria-label="Primary navigation">
    <div class="brand">
        <img class="school-logo" src="{{ asset('images/dctr-logo.jpg') }}" alt="DCTR College &amp; Driving School logo">
        <div>
            <strong>DCTR</strong>
            <small>College &amp; Driving School, Inc.</small>
            <small>School and Driving Training Management</small>
        </div>
    </div>

    <nav aria-label="School modules">
    @foreach ($nav as $group => $items)
        @php $visible = array_filter($items, fn ($i) => $allowed($i[4]) && ($me->permits($i[2]) || in_array($i[2],['portal.vmv','password.edit']))); @endphp
        @if ($visible)
            @if ($group)
                @php
                    $groupClass = match ($group) {
                        'Senior High School' => 'department-shs',
                        'Driving School' => 'department-driving',
                        default => 'department-admin',
                    };
                @endphp
                <div class="nav-group {{ $groupClass }}">{{ $group }}</div>
            @endif
            @foreach ($visible as $item)
                @php [$label, $icon, $routeName, $pattern, $itemRoles, $subLink] = array_pad($item, 6, null); @endphp
                @php $active = $teacherForm ? $routeName === 'teachers.index' : request()->routeIs(...(array) $pattern); @endphp
                <a class="nav-link {{ $subLink ? 'nav-sub-link' : '' }} {{ $active ? 'active' : '' }}" href="{{ route($routeName) }}" @if ($active) aria-current="page" @endif>
                    <i class="bi {{ $icon }}"></i> {{ $label }}
                </a>
            @endforeach
        @endif
    @endforeach
    </nav>

</aside>
<script>
(() => {
    const sidebar = document.getElementById('sidebar');
    const menu = sidebar.querySelector('nav');
    const desktop = window.matchMedia('(min-width: 992px)');
    const key = () => 'dctr.sidebar.{{ $me->id }}.' + (desktop.matches ? 'desktop' : 'mobile');
    const scroller = () => desktop.matches ? menu : sidebar;

    function save() {
        if (!desktop.matches && !sidebar.classList.contains('show')) return;
        try { sessionStorage.setItem(key(), String(scroller().scrollTop)); } catch {}
    }
    function restore() {
        try {
            const position = sessionStorage.getItem(key());
            if (position !== null) scroller().scrollTop = Number(position);
        } catch {}
    }
    menu.addEventListener('click', save, true);
    window.addEventListener('pagehide', save);
    sidebar.addEventListener('hide.bs.collapse', save);
    sidebar.addEventListener('shown.bs.collapse', restore);
    window.addEventListener('pageshow', restore);
    restore();
})();
</script>

<main id="main-content" class="main" tabindex="-1">
    <div class="workspace-bar d-lg-none" aria-label="Current workspace">
        <span class="workspace-context {{ $workspace[1] }}">{{ $workspace[0] }}</span>
    </div>
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}
            @if (session('receipt'))
                <a class="alert-link ms-2" target="_blank" href="{{ route('payments.receipt', session('receipt')) }}">Print receipt</a>
            @endif
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

@yield('content')
</main>

<script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
@if (session()->pull('show_inactivity_notice'))
    <div class="toast-container position-fixed bottom-0 end-0 p-3 mw-100 d-print-none" role="status" aria-live="polite" aria-atomic="true">
        <div id="inactivity-notice" class="toast bg-white rounded-4 shadow">
            <div class="toast-body d-flex align-items-center gap-3 p-3">
                <i class="bi bi-clock-history fs-4 text-primary" aria-hidden="true"></i>
                <div>You’ll be signed out after <strong>{{ config('session.lifetime') }} minutes</strong> of inactivity.</div>
                <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="toast" aria-label="Dismiss inactivity notice"></button>
            </div>
        </div>
    </div>
    <script>
        const inactivityNotice = document.getElementById('inactivity-notice');
        new bootstrap.Toast(inactivityNotice, { delay: 8000 }).show();
        window.addEventListener('pagehide', () => inactivityNotice.remove(), { once: true });
    </script>
@endif
@stack('scripts')
</body>
</html>
