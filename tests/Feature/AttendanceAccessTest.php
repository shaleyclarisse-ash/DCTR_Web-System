<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Instructor;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\Trainee;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\Options;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AttendanceAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_only_record_attendance_for_the_assigned_roster(): void
    {
        $teacher = $this->user('teacher');
        $admin = $this->user('admin');
        [$schedule, $enrollment] = $this->schoolClass($teacher);
        [$otherSchedule, $otherEnrollment] = $this->schoolClass($this->user('teacher'));
        $data = ['schedule' => $schedule->id, 'date' => today()->toDateString(), 'status' => [$enrollment->id => 'present']];

        $this->actingAs($admin)->postJson(route('attendance.store'), $data)->assertForbidden();
        $this->actingAs($this->user('shs_staff'))->postJson(route('attendance.store'), $data)->assertForbidden();
        $this->actingAs($teacher)->get(route('attendance.index', ['schedule' => $otherSchedule->id]))->assertForbidden();
        $this->postJson(route('attendance.store'), array_replace($data, ['schedule' => $otherSchedule->id]))->assertForbidden();
        $this->postJson(route('attendance.store'), array_replace($data, [
            'status' => $data['status'] + [$otherEnrollment->id => 'late'],
        ]))->assertUnprocessable();
        $this->assertDatabaseCount('student_attendances', 0);

        $this->get(route('attendance.index', ['schedule' => $schedule->id]))->assertOk()->assertSee('Save attendance');
        $this->post(route('attendance.store'), $data)->assertRedirect();
        $record = StudentAttendance::sole();
        $this->assertSame('present', $record->status);

        $registrar = $this->user('registrar');
        $verification = "/attendance/shs/{$record->id}/verify";
        $this->actingAs($admin)->post($verification)->assertNotFound();
        $this->actingAs($registrar)->get(route('attendance.index'))->assertOk()
            ->assertSee('Present')->assertSee('Export SF2')->assertDontSee('Verification')
            ->assertDontSee('Unverified')->assertDontSee('>Verify</button>', false);
        $this->get(route('dashboard'))->assertRedirect(route('registrar.index'));
        $this->get(route('registrar.index'))->assertOk()->assertSee('View SHS attendance')
            ->assertSee('Review Driving School attendance')->assertViewHas('pendingDriving', 0)
            ->assertDontSee('department=shs&amp;verification=pending', false);
        $this->get(route('attendance.index', ['department' => 'shs', 'verification' => 'verified']))
            ->assertOk()->assertViewHas('rows', fn ($rows) => $rows->contains('id', $record->id));
        $this->get(route('payments.index'))->assertForbidden();
        $this->post($verification)->assertNotFound();
        $this->assertNull($record->refresh()->attendance_verified_at);
        $this->postJson(route('attendance.store'), $data)->assertForbidden();

        $this->actingAs($teacher)->post(route('attendance.store'), $data)->assertRedirect();
        $this->post(route('attendance.store'), array_replace($data, ['status' => [$enrollment->id => 'absent']]))->assertRedirect();
        $this->assertNull($record->refresh()->attendance_verified_by);
        $this->assertSame('absent', $record->status);
        $this->assertDatabaseCount('student_attendances', 1);
        $this->actingAs($registrar)->get(route('attendance.index', ['status' => 'absent']))
            ->assertOk()->assertViewHas('rows', fn ($rows) => $rows->contains('id', $record->id));
    }

    public function test_teacher_can_save_a_partially_marked_attendance_sheet(): void
    {
        $teacher = $this->user('teacher');
        [$schedule, $enrollment] = $this->schoolClass($teacher);
        $student = Student::create(['user_id' => $this->user('student')->id, 'first_name' => 'Another', 'last_name' => 'Learner']);
        $unmarked = $student->enrollments()->create([
            'section_id' => $schedule->section_id,
            'academic_term_id' => $enrollment->academic_term_id,
        ]);
        $date = today()->toDateString();

        $this->actingAs($teacher)->post(route('attendance.store'), [
            'schedule' => $schedule->id,
            'date' => $date,
            'status' => [$enrollment->id => 'late', $unmarked->id => ''],
        ])->assertRedirect(route('attendance.index', ['schedule' => $schedule->id, 'date' => $date]));

        $this->assertDatabaseHas('student_attendances', [
            'class_schedule_id' => $schedule->id,
            'enrollment_id' => $enrollment->id,
            'status' => 'late',
        ]);
        $this->assertDatabaseMissing('student_attendances', ['enrollment_id' => $unmarked->id]);
    }

    public function test_admin_monitors_filtered_student_attendance_and_dashboard_totals(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-16 20:20:00', 'UTC'));
        $teacher = $this->user('teacher');
        [$schedule, $enrollment] = $this->schoolClass($teacher, 'Mathematics');
        [$otherSchedule, $otherEnrollment] = $this->schoolClass($teacher, 'English');
        $this->schoolClass($teacher, 'Science');
        $date = Options::today()->toDateString();
        $this->assertSame('2026-12-17', $date);
        StudentAttendance::create(['enrollment_id' => $enrollment->id, 'class_schedule_id' => $schedule->id, 'date' => $date, 'status' => 'present']);
        StudentAttendance::create(['enrollment_id' => $otherEnrollment->id, 'class_schedule_id' => $otherSchedule->id, 'date' => $date, 'status' => 'absent']);

        $filters = ['date' => $date, 'section' => $schedule->section_id, 'subject' => $schedule->subject_id,
            'teacher' => $teacher->id, 'status' => 'present', 'q' => 'Learner, Sample'];
        $this->actingAs($this->user('admin'))->get(route('attendance.index', $filters))
            ->assertOk()->assertViewHas('rows', fn ($rows) => $rows->total() === 1)->assertDontSee('Save attendance');
        $csv = $this->get(route('attendance.index', $filters + ['export' => 'csv']))->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Mathematics', $content);
        $this->assertStringNotContainsString('Verification', $content);
        $this->assertStringNotContainsString('Unverified', $content);
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('class="dashboard-action action-shs" href="'.route('attendance.index', ['department' => 'shs']).'"', false)
            ->assertSee('class="dashboard-action action-driving" href="'.route('attendance.index', ['department' => 'driving']).'"', false)
            ->assertViewHas('d', fn ($data) => $data['attendanceToday'] === ['present' => 1, 'absent' => 1, 'rate' => 50.0, 'pending' => 1]);

        $this->actingAs($enrollment->student->user)->get('/portal/student/attendance')->assertNotFound();
        $this->get(route('attendance.index'))->assertForbidden();
    }

    public function test_admin_can_filter_each_dashboard_period_independently(): void
    {
        $teacher = $this->user('teacher');
        [$schedule, $enrollment] = $this->schoolClass($teacher, schoolYear: '2022-2023');
        [$laterSchedule, $laterEnrollment] = $this->schoolClass($teacher, schoolYear: '2023-2024');
        $enrollment->section->update(['strand' => 'STEM']);
        $enrollment->student->enrollments()->create([
            'section_id' => $schedule->section_id, 'academic_term_id' => $this->term('2022-2023', '2nd')->id,
        ]);
        foreach ([[$schedule, $enrollment, 70, 'present'], [$laterSchedule, $laterEnrollment, 90, 'absent']] as [$class, $record, $grade, $status]) {
            $record->grades()->create(['subject_id' => $class->subject_id, 'period' => Grade::TERM_PERIODS[1], 'grade' => $grade]);
            $record->grades()->create(['subject_id' => $class->subject_id, 'period' => 1, 'grade' => 100]);
            $record->attendances()->create(['class_schedule_id' => $class->id, 'date' => today(), 'status' => $status]);
        }

        $course = Course::create(['code' => 'TDC', 'name' => 'Theoretical Driving']);
        $trainee = Trainee::create(['first_name' => 'Sample', 'last_name' => 'Driver']);
        $instructor = Instructor::create(['name' => 'Assigned instructor']);
        foreach (['2022-06-01', '2023-05-31', '2023-06-01'] as $date) {
            $courseEnrollment = $trainee->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => $date]);
            $courseEnrollment->sessions()->create(['session_date' => $date, 'instructor_id' => $instructor->id,
                'start_time' => '08:00', 'end_time' => '09:00', 'status' => 'completed']);
            $trainee->payments()->create(['amount' => 50, 'or_number' => $date, 'paid_at' => $date]);
        }
        $this->actingAs($this->user('admin'));
        $response = $this->get(route('dashboard', ['school_year' => '2022-2023', 'driving_month' => '2023-05', 'finance_year' => '2022-2023']))->assertOk()->assertSee('2022-2023" selected', false);
        $data = $response->viewData('d');
        $this->assertEquals([1, 2, 1, 1, 100], [$data['students'], $data['enrolled'], $data['trainees'], $data['ongoing'], $data['collected']]);
        $this->assertEquals(['STEM' => 1], $data['byStrand']->all());
        $this->assertEquals([$schedule->subject->code => 70], $data['avgBySubject']->all());
        $this->assertEquals(70, $data['atRisk']->sole()->grades_avg_grade);
        $this->assertEquals(['present' => 1], $data['shsAttendance']->all());
        $this->assertEquals(['TDC' => 1], $data['byCourse']->all());
        $this->assertEquals(['completed' => 1], $data['sessionStatus']->all());
        $this->assertEquals(['Jun 2022', 'May 2023'], [$data['monthLabels'][0], $data['monthLabels'][11]]);
        $this->assertEquals([50, 50], [$data['monthValues'][0], $data['monthValues'][11]]);
        $this->assertEquals(100, array_sum($data['monthValues']));
        $this->get(route('dashboard', ['school_year' => 'all', 'finance_year' => 'all']))->assertOk()
            ->assertViewHas('d', fn ($d) => $d['schoolYear'] === null && $d['ongoing'] === 3 && $d['collected'] === 150.0);
        $this->get(route('dashboard'))->assertOk()->assertViewHas('d', fn ($d) => $d['schoolYear'] === Options::schoolYear());
        $this->actingAs($this->user('shs_staff'))->get(route('dashboard', ['school_year' => '2022-2023']))
            ->assertOk()->assertDontSee('id="dashboard-school-year"', false)
            ->assertViewHas('d', fn ($d) => $d['students'] === 2 && ! $d['showDriving']);
    }

    public function test_teacher_sees_monthly_marks_and_the_learner_groups(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 20));
        $teacher = $this->user('teacher');
        [$schedule, $enrollment] = $this->schoolClass($teacher, schoolYear: '2026-2027');
        $enrollment->student->update(['sex' => 'Female']);
        StudentAttendance::create([
            'enrollment_id' => $enrollment->id, 'class_schedule_id' => $schedule->id,
            'date' => '2026-11-02', 'status' => 'late',
        ]);

        $this->actingAs($teacher)->get(route('attendance.index', ['schedule' => $schedule->id, 'month' => '2026-11']))
            ->assertOk()
            ->assertSee('November 2026')
            ->assertSee('Female total per day')
            ->assertSee('Combined total per day')
            ->assertSee('data-date="2026-11-02" data-saved="late"', false)
            ->assertSee('data-row-total="late">1</td>', false)
            ->assertSee('data-day-total="2026-11-02" class="">1</td>', false)
            ->assertDontSee('data-date="2026-11-30"', false);
    }

    public function test_teacher_saves_multiple_dates_and_monthly_remarks_together(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 20));
        $teacher = $this->user('teacher');
        [$schedule, $enrollment] = $this->schoolClass($teacher, schoolYear: '2026-2027');
        $sheet = ['schedule' => $schedule->id, 'month' => '2026-11'];

        $this->actingAs($teacher)->post(route('attendance.store'), $sheet + [
            'changes' => json_encode([
                'marks' => ['2026-11-02' => [$enrollment->id => 'absent'], '2026-11-03' => [$enrollment->id => 'late']],
                'remarks' => [$enrollment->id => 'Parent notified.'],
            ]),
        ])->assertRedirect(route('attendance.index', $sheet));

        $this->assertSame(['absent', 'late'], StudentAttendance::where('enrollment_id', $enrollment->id)->orderBy('date')->pluck('status')->all());
        $this->assertDatabaseHas('attendance_monthly_remarks', [
            'class_schedule_id' => $schedule->id, 'enrollment_id' => $enrollment->id,
            'month' => '2026-11-01', 'remark' => 'Parent notified.',
        ]);
    }

    public function test_sf2_download_contains_the_selected_months_saved_register_and_working_totals(): void
    {
        $this->travelTo(now()->setDate(2026, 9, 1));
        $teacher = $this->user('teacher');
        [$schedule, $enrollment] = $this->schoolClass($teacher, schoolYear: '2026-2027');
        $schedule->update(['day' => 'Monday']);
        $enrollment->student->update(['sex' => 'Male']);
        $student = Student::create(['first_name' => 'Another', 'last_name' => 'Learner', 'sex' => 'Female']);
        $second = $student->enrollments()->create(['section_id' => $schedule->section_id,
            'academic_term_id' => $this->term('2026-2027', '1st')->id]);
        $params = ['schedule' => $schedule->id, 'month' => '2026-08'];
        $this->actingAs($teacher)->post(route('attendance.store'), $params + [
            'changes' => json_encode([
                'marks' => ['2026-08-03' => [$enrollment->id => 'absent', $second->id => 'late'],
                    '2026-08-31' => [$enrollment->id => 'present', $second->id => 'excused']],
                'remarks' => [$second->id => '=Monthly note'],
            ]),
        ])->assertSessionHasNoErrors();

        $response = $this->get(route('attendance.sf2', $params))->assertDownload("SF2-2026-08-class-{$schedule->id}.xlsx");
        $this->get(route('attendance.sf2', $params + ['export' => 'print']))->assertOk()
            ->assertSee('School Form 2 (SF2) Daily Attendance Report of Learners')
            ->assertSee('Learner, Sample')->assertSee('=Monthly note')->assertSee('Combined total per day');
        $file = tmpfile();
        try {
            fwrite($file, $response->streamedContent());
            $book = IOFactory::load(stream_get_meta_data($file)['uri']);
            $sheet = $book->getSheetByName('SF2');
            $this->assertSame('411667', $sheet->getCell('C3')->getValue());
            $this->assertSame('August', $sheet->getCell('Z3')->getValue());
            $this->assertSame($schedule->section->name, $sheet->getCell('Z4')->getValue());
            $this->assertSame('Learner, Sample', $sheet->getCell('B9')->getValue());
            $this->assertSame('A', $sheet->getCell('C9')->getValue());
            $this->assertSame('T', $sheet->getCell('C11')->getValue());
            $this->assertSame('P', $sheet->getCell('W9')->getValue());
            $this->assertSame('E', $sheet->getCell('W11')->getValue());
            $this->assertNull($sheet->getCell('D9')->getValue());
            $this->assertSame('=Monthly note', $sheet->getCell('Z11')->getValue());
            $this->assertFalse($sheet->getCell('Z11')->isFormula());
            $this->assertEquals(1, $sheet->getCell('X9')->getCalculatedValue());
            $this->assertEquals(1, $sheet->getCell('Y11')->getCalculatedValue());
            $this->assertEquals(1, $sheet->getCell('C13')->getCalculatedValue());
            $this->assertSame('', $sheet->getCell('D13')->getCalculatedValue());
            $sheet->setCellValue('C9', 'P');
            $book->getCalculationEngine()->clearCalculationCache();
            $this->assertEquals(0, $sheet->getCell('X9')->getCalculatedValue());
            $this->assertEquals(2, $sheet->getCell('C13')->getCalculatedValue());
            $book->disconnectWorksheets();
        } finally {
            fclose($file);
        }
    }

    public function test_sf2_export_checks_role_schedule_and_month(): void
    {
        [$schedule] = $this->schoolClass($this->user('teacher'));
        $params = ['schedule' => $schedule->id, 'month' => today()->format('Y-m')];
        $url = route('attendance.sf2', $params);
        $this->actingAs($this->user('teacher'))->get($url)->assertForbidden();
        $this->get(route('attendance.sf2', $params + ['export' => 'print']))->assertForbidden();
        $this->actingAs($this->user('driving_staff'))->get($url)->assertForbidden();
        $this->actingAs($this->user('registrar'))->get(route('attendance.index'))->assertSee('Export SF2');
        $this->get($url)->assertDownload();
        $this->actingAs($this->user('admin'))->get($url)->assertDownload();
        $this->getJson(route('attendance.sf2', ['schedule' => $schedule->id, 'month' => today()->addMonthNoOverflow()->format('Y-m')]))
            ->assertUnprocessable()->assertJsonValidationErrors('month');
    }

    public function test_printed_attendance_includes_every_matching_record(): void
    {
        [$schedule, $enrollment] = $this->schoolClass($this->user('teacher'));
        for ($day = 1; $day <= 22; $day++) {
            $enrollment->attendances()->create([
                'class_schedule_id' => $schedule->id, 'date' => sprintf('2026-08-%02d', $day),
                'status' => $day === 22 ? 'absent' : 'present',
            ]);
        }
        $url = route('attendance.index', ['status' => 'present', 'export' => 'print']);
        $this->actingAs($this->user('registrar'))->get($url)->assertOk()
            ->assertSee('2026-08-21')->assertSee('2026-08-01')->assertDontSee('2026-08-22')
            ->assertDontSee('Verification')->assertDontSee('Unverified');
        $this->actingAs($this->user('shs_staff'))->get($url)->assertForbidden();
    }

    public function test_attendance_header_matches_the_selected_department(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get(route('attendance.index', ['department' => 'driving']))->assertOk()
            ->assertSee('workspace-context department-driving')->assertDontSee('workspace-context department-shs');
        $this->get(route('attendance.index'))->assertOk()
            ->assertSee('workspace-context department-shs')
            ->assertSee('<strong>Senior High School</strong>', false)
            ->assertDontSee('>Workspace</span>', false);
        $this->actingAs($this->user('driving_staff'))->get(route('attendance.index'))
            ->assertOk()->assertSee('workspace-context department-driving');
    }

    public function test_attendance_pages_keep_department_links_filters_and_access_separate(): void
    {
        $shs = route('attendance.index', ['department' => 'shs']);
        $driving = route('attendance.index', ['department' => 'driving']);
        $this->assertNotSame($shs, $driving);
        $activeLinks = function ($page) {
            preg_match_all('/href="([^"]+)"\s+aria-current="page"/', $page->getContent(), $matches);

            return $matches[1];
        };
        foreach (['admin', 'registrar'] as $role) {
            $page = $this->actingAs($this->user($role))->get($shs.'?department=driving')->assertOk()
                ->assertSee('<h1>SHS Attendance</h1>', false)->assertSee('Student name')->assertSee('Monthly attendance (SF2)')
                ->assertDontSee('Trainee name')->assertDontSee('name="verification"', false);
            $this->assertSame([$shs], $activeLinks($page));
            $page = $this->get($driving.'?department=shs')->assertOk()
                ->assertSee('<h1>Trainee Attendance</h1>', false)->assertSee('Trainee name')->assertSee('Verification')
                ->assertDontSee('Student name')->assertDontSee('monthly-sf2')->assertDontSee('name="section"', false);
            $this->assertSame([$driving], $activeLinks($page));
            $this->get('/attendance?department=driving')->assertOk()->assertSee('action="'.$driving.'"', false);
        }

        $this->actingAs($this->user('driving_staff'))->get($driving)->assertOk()->assertDontSee('SHS Attendance');
        $this->get($shs)->assertForbidden();
        foreach (['shs_staff', 'teacher'] as $role) {
            $this->actingAs($this->user($role))->get($shs)->assertOk()->assertDontSee('Trainee Attendance');
            $this->get($driving)->assertForbidden();
            $this->get('/attendance?department=driving')->assertForbidden();
        }
    }

    public function test_reports_page_links_staff_to_their_attendance_overview(): void
    {
        $sf2 = route('attendance.index', ['department' => 'shs']).'#monthly-sf2';
        foreach (['admin', 'registrar', 'shs_staff', 'driving_staff'] as $role) {
            $page = $this->actingAs($this->user($role))->get(route('reports.index'))->assertOk();
            $shsLink = 'href="'.route('attendance.index', ['department' => 'shs']).'">SHS Attendance</a>';
            $drivingLink = 'href="'.route('attendance.index', ['department' => 'driving']).'">Trainee Attendance</a>';
            $role === 'driving_staff' ? $page->assertDontSee($shsLink, false) : $page->assertSee($shsLink, false);
            $role === 'shs_staff' ? $page->assertDontSee($drivingLink, false) : $page->assertSee($drivingLink, false);
            if (in_array($role, ['admin', 'registrar'], true)) {
                $page->assertSee($sf2);
                $this->get(route('attendance.index', ['department' => 'shs']))->assertOk()->assertSee('id="monthly-sf2"', false);
            } else {
                $page->assertDontSee($sf2);
                $this->get(route('attendance.index'))->assertOk()
                    ->assertViewHas('department', $role === 'shs_staff' ? 'shs' : 'driving');
            }
        }
    }

    public function test_monthly_attendance_rejects_future_dates_and_outside_roster_remarks(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 20));
        $teacher = $this->user('teacher');
        [$schedule, $enrollment] = $this->schoolClass($teacher, schoolYear: '2026-2027');
        [, $otherEnrollment] = $this->schoolClass($this->user('teacher'), schoolYear: '2026-2027');
        $sheet = ['schedule' => $schedule->id, 'month' => '2026-11'];

        $this->actingAs($teacher)->postJson(route('attendance.store'), $sheet + [
            'changes' => json_encode(['marks' => ['2026-11-30' => [$enrollment->id => 'present']]]),
        ])->assertUnprocessable()->assertJsonValidationErrors('month');
        $this->postJson(route('attendance.store'), $sheet + [
            'changes' => json_encode([
                'marks' => ['2026-11-02' => [$enrollment->id => 'present']],
                'remarks' => [$otherEnrollment->id => 'Outside the roster.'],
            ]),
        ])->assertUnprocessable()->assertJsonValidationErrors('remarks');

        $this->assertDatabaseCount('student_attendances', 0);
        $this->assertDatabaseCount('attendance_monthly_remarks', 0);
    }

    public function test_driving_attendance_is_recorded_only_by_the_assigned_instructor(): void
    {
        $instructor = $this->user('instructor');
        $profile = Instructor::create(['user_id' => $instructor->id, 'name' => 'Assigned instructor']);
        $otherInstructor = $this->user('instructor');
        Instructor::create(['user_id' => $otherInstructor->id, 'name' => 'Other instructor']);
        $trainee = $this->user('trainee');
        $learner = Trainee::create(['user_id' => $trainee->id, 'first_name' => 'Sample', 'last_name' => 'Driver']);
        $course = Course::create(['code' => 'PDC', 'name' => 'Practical Driving']);
        $enrollment = $learner->courseEnrollments()->create(['course_id' => $course->id, 'enrolled_at' => today()]);
        $session = TrainingSession::create(['course_enrollment_id' => $enrollment->id, 'instructor_id' => $profile->id,
            'session_date' => today(), 'start_time' => '08:00', 'end_time' => '09:00', 'status' => 'scheduled']);
        $data = ['status' => 'completed', 'attendance' => 'present', 'actual_minutes' => 37];
        $url = route('portal.instructor.session', $session->id);

        $admin = $this->user('admin');
        $this->actingAs($admin)->putJson($url, $data)->assertForbidden();
        $this->putJson(route('training-sessions.update', $session->id), $data)->assertForbidden();
        $this->actingAs($otherInstructor)->putJson($url, $data)->assertForbidden();
        $this->actingAs($instructor)->get(route('portal.instructor'))->assertOk()->assertSee('Driver, Sample');
        $this->putJson($url, array_replace($data,['actual_minutes'=>61]))->assertJsonValidationErrors('actual_minutes');
        $this->put($url, $data)->assertRedirect();
        $this->assertSame('present', $session->refresh()->attendance);
        $this->actingAs($admin)->deleteJson(route('training-sessions.destroy', $session->id))->assertForbidden();
        $this->get(route('attendance.index', ['department' => 'driving', 'teacher' => $profile->id, 'status' => 'present']))
            ->assertOk()->assertSee('Practical Driving');

        [$schedule, $studentEnrollment] = $this->schoolClass($this->user('teacher'));
        $studentEnrollment->attendances()->create([
            'class_schedule_id' => $schedule->id, 'date' => today(), 'status' => 'present',
        ]);
        $shsCsv = $this->get('/attendance/shs?export=csv')->assertDownload('shs-attendance.csv')->streamedContent();
        $drivingCsv = $this->get('/attendance/driving?export=csv')->assertDownload('driving-attendance.csv')->streamedContent();
        $this->assertStringContainsString('General Mathematics', $shsCsv);
        $this->assertStringNotContainsString('Practical Driving', $shsCsv);
        $this->assertStringContainsString('Practical Driving', $drivingCsv);
        $this->assertStringNotContainsString('General Mathematics', $drivingCsv);

        $this->assertSame(0, $enrollment->completed_minutes);
        $pending = route('attendance.index', ['department' => 'driving', 'verification' => 'pending']);
        $this->actingAs($this->user('registrar'))->get(route('registrar.index'))->assertOk()->assertViewHas('pendingDriving', 1);
        $this->get($pending)->assertOk()->assertSee('Verification')->assertSee('Unverified')->assertSee('>Verify</button>', false);
        $this->post(route('attendance.verify', ['driving', $session->id]))->assertRedirect();
        $this->get($pending)->assertOk()->assertViewHas('rows', fn ($rows) => $rows->isEmpty());
        $this->assertNotNull($session->refresh()->attendance_verified_at);
        $this->post(route('attendance.verify', ['driving',$session->id]))->assertRedirect();
        $this->assertSame(37, $enrollment->completed_minutes);
        $this->assertSame(443, $enrollment->remaining_minutes);
        $this->assertSame(7, $enrollment->progress);
        $this->assertSame('ongoing', $enrollment->refresh()->status);
        $this->actingAs($instructor)->put($url, ['status' => 'completed', 'attendance' => 'absent','actual_minutes'=>0])->assertRedirect();
        $this->assertNull($session->refresh()->attendance_verified_at);
        $this->actingAs($trainee)->get(route('portal.trainee.records'))->assertOk()->assertSee('Absent');
        $this->actingAs($this->user('trainee'))->get(route('portal.trainee.records'))->assertNotFound();
    }

    public function test_individual_notices_respect_teacher_rosters_and_private_inboxes(): void
    {
        $teacher = $this->user('teacher');
        [, $enrollment] = $this->schoolClass($teacher);
        $student = User::findOrFail($enrollment->student->user_id);
        $trainee = $this->user('trainee');
        $notice = ['subject' => 'Missing document', 'message' => 'Please submit your enrollment form.'];
        $send = route('notices.store');
        $inbox = route('notices.index');

        $this->actingAs($teacher)->get($inbox)->assertOk()->assertSee($student->email)->assertDontSee($trainee->email);
        $this->postJson($send, $notice + ['recipient_id' => $trainee->id])->assertUnprocessable();
        $this->post($send, $notice + ['recipient_id' => $student->id])->assertRedirect($inbox);
        $this->actingAs($student)->get($inbox)->assertOk()->assertSee($notice['message']);
        $this->getJson(route('notices.panel'))->assertOk()->assertJsonPath('unread', 1)
            ->assertJsonPath('html', fn ($html) => str_contains($html, $notice['message']));
        $noticeId = \Illuminate\Support\Facades\DB::table('learner_notices')->where('recipient_id', $student->id)->value('id');
        $this->actingAs($trainee)->postJson(route('notices.read', $noticeId))->assertNotFound();
        $this->actingAs($student)->postJson(route('notices.read', $noticeId))->assertNoContent();
        $this->getJson(route('notices.panel', ['count_only' => 1]))->assertExactJson(['unread' => 0]);
        $this->postJson($send, $notice + ['recipient_id' => $trainee->id])->assertForbidden();
        $this->actingAs($trainee)->get($inbox)->assertOk()->assertDontSee($notice['message']);

        foreach (['admin', 'registrar'] as $role) {
            $this->actingAs($this->user($role))->post($send, $notice + ['recipient_id' => $trainee->id])->assertRedirect($inbox);
        }
        $this->actingAs($trainee)->get($inbox)->assertOk()->assertSee($notice['message'])->assertSee('Registrar');
    }

    public function test_admin_can_notify_each_active_role_individually(): void
    {
        $admin = $this->user('admin');
        $registrar = $this->user('registrar');
        $inactive = $this->user('cashier');
        $inactive->update(['is_active' => false]);
        $message = ['subject' => 'Schedule update', 'message' => 'Please check the updated schedule.'];
        $this->actingAs($admin)->postJson(route('notices.store'), $message + ['recipient_id' => $inactive->id])->assertUnprocessable();
        foreach (array_keys(User::ROLES) as $role) {
            $recipient = $this->user($role);
            $payload = $message + ['recipient_id' => $recipient->id];
            $this->actingAs($admin)->get(route('notices.index'))->assertSee($recipient->email)->assertDontSee($inactive->email);
            $this->post(route('notices.store'), $payload)->assertRedirect(route('notices.index'));
            $this->actingAs($recipient)->getJson(route('notices.panel'))->assertOk()->assertJsonPath('unread', 1)
                ->assertJsonPath('html', fn ($html) => str_contains($html, $message['message']));
            if (! $recipient->hasRole('student', 'trainee')) {
                $this->actingAs($registrar)->postJson(route('notices.store'), $payload)->assertUnprocessable();
            }
        }
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function schoolClass(User $teacher, string $subjectName = 'General Mathematics', ?string $schoolYear = null): array
    {
        $section = Section::create(['name' => fake()->unique()->word(), 'grade_level' => '11']);
        $subject = Subject::create(['code' => fake()->unique()->bothify('SHS-####'), 'name' => $subjectName, 'grade_level' => '11']);
        $schedule = ClassSchedule::create([
            'teacher_id' => $teacher->id, 'subject_id' => $subject->id, 'section_id' => $section->id,
            'day' => Options::today()->format('l'), 'start_time' => '08:00', 'end_time' => '09:00',
        ]);
        $student = Student::create(['user_id' => $this->user('student')->id, 'first_name' => 'Sample', 'last_name' => 'Learner']);
        $enrollment = $student->enrollments()->create(['section_id' => $section->id, 'academic_term_id' => $this->term($schoolYear ?? Options::schoolYear(), '1st')->id]);

        return [$schedule, $enrollment];
    }
}
