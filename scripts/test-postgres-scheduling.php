<?php

// Run in a freshly migrated disposable database. Both processes enter the real controllers.
use App\Http\Controllers\DrivingRecordsController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\TrainingSessionController;
use App\Models\{AcademicTerm, Course, Instructor, Room, Section, Subject, Trainee, User, Vehicle};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$config = DB::connection()->getConfig();
if ($config['driver'] !== 'pgsql' || $config['host'] !== '127.0.0.1' || $config['database'] !== 'dctr_inventory' || $config['username'] !== 'dctr_test' || !app()->environment('testing')) {
    throw new RuntimeException('Requires a disposable local dctr_inventory test database.');
}

function submitBooking(string $kind, array $values): void
{
    $request = Request::create('/', 'POST', $values);
    match ($kind) {
        'lecture' => app(DrivingRecordsController::class)->lecture($request, $values['batch']),
        'class' => app(ScheduleController::class)->store($request),
        'driving' => app(TrainingSessionController::class)->store($request),
    };
}

if (($argv[1] ?? '') === 'worker') {
    DB::statement("SET application_name = 'dctr_booking_worker'");
    try {
        submitBooking($argv[2], json_decode($argv[3], true, flags: JSON_THROW_ON_ERROR));
        echo 'accepted';
    } catch (ValidationException $error) {
        echo implode(',', array_keys($error->errors()));
    }
    exit;
}

$term = AcademicTerm::create(['school_year'=>'2026-2027','semester'=>'1st']);
$subject = Subject::create(['grade_level'=>'11','code'=>'TEST','name'=>'Synthetic','semester_number'=>1]);
$course = Course::create(['code'=>'PDC','name'=>'Practical']);
$theory = Course::create(['code'=>'TDC','name'=>'Theory']);
foreach ([1,2] as $i) {
    $teacher = User::create(['role'=>'teacher','name'=>"Teacher $i",'email'=>"t$i@example.test",'password'=>'test-only']);
    $room = Room::create(['name'=>"Room $i",'code'=>"R$i",'capacity'=>8,'status'=>'available']);
    $section = Section::create(['name'=>"Class $i",'grade_level'=>'11']);
    $class[$i] = ['section_id'=>$section->id,'room_id'=>$room->id,'teacher_id'=>$teacher->id,'subject_id'=>$subject->id,'academic_term_id'=>$term->id,'day'=>'Monday'];
    $instructor = Instructor::create(['name'=>"Trainer $i",'accreditation_no'=>"T$i",'accreditation_expires_on'=>'2030-01-01']);
    $vehicle = Vehicle::create(['plate_no'=>"TEST$i",'model'=>'Test','registration_expires_on'=>'2030-01-01','insurance_expires_on'=>'2030-01-01']);
    $trainee = Trainee::create(['first_name'=>'Synthetic','last_name'=>"Learner $i"]);
    $driving[$i] = ['instructor_id'=>$instructor->id,'vehicle_id'=>$vehicle->id,'course_enrollment_id'=>$trainee->courseEnrollments()->create(['course_id'=>$course->id,'enrolled_at'=>'2026-12-01'])->id,'session_date'=>'2026-12-14','status'=>'scheduled'];
}
$batch = DB::table('tdc_batches')->insertGetId(['code'=>'SYN','course_id'=>$theory->id,'instructor_id'=>$instructor->id,'capacity'=>2]);
DB::table('tdc_memberships')->insert(['batch_id'=>$batch,'course_enrollment_id'=>$trainee->courseEnrollments()->create(['course_id'=>$theory->id,'enrolled_at'=>'2026-12-01'])->id]);
$hour = 6;
foreach (['teacher_id','room_id','section_id','instructor_id','vehicle_id','course_enrollment_id','shared_room'] as $field) {
    $shs = in_array($field,['teacher_id','room_id','section_id','shared_room'],true);
    $firstKind = $shs ? 'class' : 'driving';
    $secondKind = $field === 'shared_room' ? 'lecture' : $firstKind;
    [$a,$b] = $shs ? [$class[1],$class[2]] : [$driving[1],$driving[2]];
    if ($field === 'shared_room') {
        $b = ['room_id'=>$a['room_id'],'batch'=>$batch,'session_date'=>'2026-12-14'];
        $expected = 'room_id';
    } else {
        $b[$field] = $a[$field];
        $expected = $field;
    }
    $slot = ['start_time'=>sprintf('%02d:00',$hour),'end_time'=>sprintf('%02d:30',$hour)];
    $worker = new Process([PHP_BINARY,__FILE__,'worker',$secondKind,json_encode($b+$slot)]);
    DB::beginTransaction();
    try {
        submitBooking($firstKind,$a+$slot);
        $worker->start();
        $deadline = microtime(true)+20;
        do {
            $blocked = DB::scalar("SELECT EXISTS (SELECT 1 FROM pg_stat_activity WHERE application_name='dctr_booking_worker' AND pg_backend_pid()=ANY(pg_blocking_pids(pid)))");
            if ($blocked) break;
            usleep(20000);
            DB::statement('SELECT pg_stat_clear_snapshot()');
        } while ($worker->isRunning() && microtime(true)<$deadline);
        if (!$blocked) throw new RuntimeException("Worker did not contend for $field. ".$worker->getErrorOutput());
        DB::commit();
        $worker->wait();
        if (!$worker->isSuccessful() || trim($worker->getOutput()) !== $expected) throw new RuntimeException("Unexpected $field result: ".$worker->getOutput().$worker->getErrorOutput());
        submitBooking($secondKind,$b+['start_time'=>$slot['end_time'],'end_time'=>sprintf('%02d:59',$hour)]);
        echo "$field passed", PHP_EOL;
    } finally {
        if (DB::transactionLevel()) DB::rollBack();
        $worker->stop();
    }
    $hour++;
}
