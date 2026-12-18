<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseEnrollmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\LearnerNoticeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RegistrarController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TraineeController;
use App\Http\Controllers\TrainingSessionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------- guests
Route::get('/auth/google', [GoogleAuthController::class, 'start'])->middleware('guest')->name('google.login');
Route::post('/auth/google/link', [GoogleAuthController::class, 'start'])->middleware('auth')->name('google.link');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');

Route::middleware('guest')->group(function () {
    Route::view('/', 'school')->name('school.home');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/login/setup', [AuthController::class, 'setup'])->name('password.setup');
    Route::post('/login/setup', [AuthController::class, 'finishSetup'])->middleware('throttle:10,1,setup')->name('password.finish');
});

// ---------------------------------------------------------------- authenticated
Route::middleware('auth')->group(function () {
    foreach (['configure'=>'admin', 'teach'=>'teacher', 'review'=>'school_head', 'report'=>'registrar,student'] as $action=>$roles) {
        Route::match($action === 'report' ? ['get'] : ['get','post'], '/grading/'.$action, [\App\Http\Controllers\WeightedGradingController::class, $action])
            ->middleware('role:'.$roles)->name('grading.'.$action);
    }
    Route::post('/workspace', [\App\Http\Controllers\AccessController::class,'switchRole'])->name('workspace.switch');
    Route::middleware('role:admin')->group(function () {
        Route::get('/access',[\App\Http\Controllers\AccessController::class,'index'])->name('access.index');
        Route::put('/access/users/{user}',[\App\Http\Controllers\AccessController::class,'assign'])->name('access.assign');
        Route::put('/access/roles/{role}',[\App\Http\Controllers\AccessController::class,'permissions'])->name('access.permissions');
    });
    Route::get('/audit',[\App\Http\Controllers\AuditController::class,'index'])->middleware('role:auditor')->name('audit.index');
    Route::get('/audit/export',[\App\Http\Controllers\AuditController::class,'export'])->middleware('role:auditor')->name('audit.export');
    Route::get('/notifications', [LearnerNoticeController::class, 'index'])->middleware('role:admin,registrar,teacher,student,trainee')->name('notices.index');
    Route::post('/notifications', [LearnerNoticeController::class, 'store'])->middleware('role:admin,registrar,teacher')->name('notices.store');
    Route::middleware('role:'.implode(',', array_keys(\App\Models\User::ROLES)))->group(function () {
        // Serialize notification polls with logout to avoid restoring a closed session.
        Route::get('/notifications/panel', [LearnerNoticeController::class, 'panel'])->name('notices.panel')->block();
        Route::post('/notifications/read-all', [LearnerNoticeController::class, 'readAll'])->name('notices.read-all');
        Route::post('/notifications/{id}/read', [LearnerNoticeController::class, 'read'])->whereNumber('id')->name('notices.read');
    });
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->block();
    Route::get('/password', [AuthController::class, 'showPassword'])->name('password.edit');
    Route::post('/password', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('role:'.implode(',',array_keys(\App\Models\User::ROLES)))->name('dashboard');
    Route::get('/registrar', [AttendanceController::class, 'registrar'])->middleware('role:registrar')->name('registrar.index');
    Route::prefix('registrar')->name('registrar.')->middleware('role:registrar')->group(function () {
        Route::get('learners', [RegistrarController::class,'learners'])->name('learners');
        Route::get('learners/{type}/{id}', [RegistrarController::class,'learner'])->name('learner');
        Route::post('learners/{type}/{id}/requirements', [RegistrarController::class,'requirement'])->name('requirement');
        Route::post('learners/{type}/{id}/corrections', [RegistrarController::class,'requestCorrection'])->name('request-correction');
        Route::get('enrollments', [RegistrarController::class,'enrollments'])->name('enrollments');
        Route::post('enrollments/{type}/{id}', [RegistrarController::class,'reviewEnrollment'])->name('review-enrollment');
        Route::get('documents', [RegistrarController::class,'documents'])->name('documents');
        Route::post('documents/{document}', [RegistrarController::class,'reviewDocument'])->name('review-document');
        Route::get('corrections', [RegistrarController::class,'corrections'])->name('corrections');
        Route::post('corrections/{id}', [RegistrarController::class,'decide'])->name('decide');
    });
    Route::get('/portal/schedule-changes', [PortalController::class, 'scheduleNotices'])->middleware('role:student,teacher,trainee,instructor')->name('portal.notices');
    Route::view('/about/dctr', 'portal.vmv')->name('portal.vmv');

    // ---- Portals (role-restricted; the administrator can open all of them)
    Route::get('/portal/student', [PortalController::class, 'student'])->middleware('role:student')->name('portal.student');
    Route::get('/portal/student/announcements', [PortalController::class, 'studentAnnouncements'])->middleware('role:student')->name('portal.student.announcements');
    Route::get('/portal/student/schedule', [PortalController::class, 'studentSchedule'])->middleware('role:student')->name('portal.student.schedule');
    Route::get('/portal/student/grades', [PortalController::class, 'studentGrades'])->middleware('role:student')->name('portal.student.grades');
    Route::get('/portal/student/payments', [PortalController::class, 'studentPayments'])->middleware('role:student')->name('portal.student.payments');
    Route::get('/portal/trainee', [PortalController::class, 'trainee'])->middleware('role:trainee')->name('portal.trainee');
    Route::get('/portal/trainee/announcements', [PortalController::class, 'traineeAnnouncements'])->middleware('role:trainee')->name('portal.trainee.announcements');
    Route::get('/portal/trainee/sessions', [PortalController::class, 'traineeSessions'])->middleware('role:trainee')->name('portal.trainee.sessions');
    Route::get('/portal/trainee/records', [PortalController::class, 'traineeRecords'])->middleware('role:trainee')->name('portal.trainee.records');
    Route::get('/portal/trainee/payments', [PortalController::class, 'traineePayments'])->middleware('role:trainee')->name('portal.trainee.payments');
    Route::get('/portal/teacher', [PortalController::class, 'teacher'])->middleware('role:teacher')->name('portal.teacher');
    Route::middleware('role:instructor')->group(function () {
        Route::get('/portal/instructor', [PortalController::class, 'instructor'])->name('portal.instructor');
        Route::put('/portal/instructor/sessions/{id}', [PortalController::class, 'updateSession'])->name('portal.instructor.session');
    });

    // ---- Senior High School module
    Route::middleware('role:shs_staff,registrar')->group(function () {
        Route::resource('students', StudentController::class)->only(['create', 'store']);
        Route::resource('enrollments', EnrollmentController::class)->only(['create', 'store']);
    });
    Route::middleware('role:shs_staff')->group(function () {
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::resource('students', StudentController::class)->except(['create', 'store']);
        Route::resource('sections', SectionController::class)->except('show');
        Route::resource('subjects', SubjectController::class)->except('show');
        Route::get('/class-schedules/availability', [ScheduleController::class, 'availability'])->name('class-schedules.availability');
        Route::resource('class-schedules', ScheduleController::class)->except('show');
        Route::resource('enrollments', EnrollmentController::class)->except(['show', 'create', 'store']);
    });

    // ---- Grades and attendance (staff + teachers)
    Route::middleware('role:shs_staff,teacher')->group(function () {
        Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
        Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
    });

    Route::get('/attendance/{department?}', [AttendanceController::class, 'index'])
        ->whereIn('department', ['shs', 'driving'])
        ->middleware('role:registrar,shs_staff,driving_staff,teacher')->name('attendance.index');
    Route::get('/attendance/sf2', [AttendanceController::class, 'sf2'])
        ->middleware('role:registrar,teacher')->name('attendance.sf2');
    Route::post('/attendance', [AttendanceController::class, 'store'])
        ->middleware('role:teacher')->name('attendance.store');
    Route::post('/attendance/{department}/{id}/verify', [AttendanceController::class, 'verify'])
        ->where('department', 'driving')->whereNumber('id')
        ->middleware('role:registrar')->name('attendance.verify');

    // ---- Driving School module
    Route::resource('course-enrollments', CourseEnrollmentController::class)
        ->only(['create', 'store'])->middleware('role:driving_staff,registrar');
    Route::middleware('role:driving_staff')->group(function () {
        Route::resource('trainees', TraineeController::class);
        Route::resource('courses', CourseController::class)->except('show');
        $records = \App\Http\Controllers\DrivingRecordsController::class;
        Route::get('driving-records', [$records,'index'])->name('driving-records.index');
        Route::post('driving-records/batches', [$records,'batch'])->name('driving-records.batch');
        Route::post('driving-records/batches/{batch}/members', [$records,'member'])->name('driving-records.member');
        Route::post('driving-records/batches/{batch}/capacity', [$records,'capacity'])->name('driving-records.capacity');
        Route::post('driving-records/batches/{batch}/lectures', [$records,'lecture'])->name('driving-records.lecture');
        Route::post('driving-records/assessments', [$records,'assessment'])->name('driving-records.assessment');
        Route::post('driving-records/certificates', [$records,'issue'])->name('driving-records.issue');
        Route::post('driving-records/certificates/{certificate}/events', [$records,'event'])->name('driving-records.event');
        Route::resource('course-enrollments', CourseEnrollmentController::class)->except(['show', 'create', 'store']);
        Route::resource('instructors', InstructorController::class)->except('show');
        Route::resource('vehicles', VehicleController::class)->except('show');
        Route::get('/training-sessions/availability', [TrainingSessionController::class, 'availability'])->name('training-sessions.availability');
        Route::resource('training-sessions', TrainingSessionController::class)->except('show');
    });

    // ---- Cashiering (administrators also pass the role middleware)
    Route::redirect('/payments/migration-summary', '/payments');
    Route::middleware('role:cashier')->group(function () {
        Route::get('/cashier/dashboard', [CashierController::class, 'dashboard'])->name('cashier.dashboard');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/collections', [CashierController::class, 'collections'])->name('payments.collections');
        Route::get('/payments/reversals', [CashierController::class, 'reversals'])->name('payments.reversals');
        Route::get('/payments/receipts', [CashierController::class, 'receipts'])->name('payments.lookup');
        Route::post('/payments/receipt/{payment}/reversal', [CashierController::class, 'requestReversal'])->name('payments.reverse');
        Route::post('/payments/receipt/{payment}/approve', [CashierController::class, 'approve'])->middleware('role:admin')->name('payments.approve');
        Route::post('/payments/receipt/{payment}/ledger/{kind}', [PaymentController::class,'ledger'])->name('payments.ledger');
        Route::get('/payments/receipt/{payment}', [PaymentController::class, 'receipt'])->name('payments.receipt');
        Route::get('/payments/reviews', [PaymentController::class, 'reviews'])->middleware('role:admin')->name('payments.reviews');
        Route::post('/payments/reviews/{id}/approve', [PaymentController::class, 'approveRequest'])->middleware('role:admin')->name('payments.review.approve');
        Route::get('/payments/{type}/{id}', [PaymentController::class, 'account'])->name('payments.account');
        Route::post('/payments/{type}/{id}/apply-credit/{charge}', [PaymentController::class, 'applyCredit'])->whereNumber('charge')->name('payments.apply-credit');
        Route::post('/payments/{type}/{id}/charges', [PaymentController::class, 'storeCharge'])->name('payments.charge');
        Route::post('/payments/{type}/{id}/payments', [PaymentController::class, 'storePayment'])->name('payments.pay');

    });

    Route::middleware('role:shs_staff,driving_staff')->group(function () {
        Route::post('/documents/{type}/{id}', [DocumentController::class, 'store'])->name('documents.store');
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');


        Route::resource('announcements', AnnouncementController::class)->except('show');
    });

    // ---- Administrator only
    Route::middleware('role:registrar,shs_staff,driving_staff')->group(function () {
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{type}', [ReportController::class, 'show'])->name('reports.show');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('/shared-profiles', [\App\Http\Controllers\SharedProfileController::class, 'index'])->name('profiles.index');
        Route::post('/shared-profiles', [\App\Http\Controllers\SharedProfileController::class, 'store'])->name('profiles.link');
        Route::post('/shared-profiles/{type}/{id}/counterpart', [\App\Http\Controllers\SharedProfileController::class, 'createCounterpart'])
            ->whereIn('type', ['student', 'trainee'])->whereNumber('id')->name('profiles.counterpart');
        Route::resource('rooms', \App\Http\Controllers\RoomController::class)->except('show');
        Route::resource('academic-terms', \App\Http\Controllers\AcademicTermController::class)->except('show');
        Route::post('/users/{user}/temporary-password', [UserController::class, 'temporaryPassword'])
            ->middleware('throttle:6,1,temporary')->name('users.temporary');
        Route::resource('users', UserController::class)->except('show');
    });
});
