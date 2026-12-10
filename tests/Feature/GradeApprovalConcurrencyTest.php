<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\ClassSchedule;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class GradeApprovalConcurrencyTest extends TestCase
{
    public function test_competing_submissions_and_approvals_release_one_revision(): void
    {
        $original = DB::getDefaultConnection();
        $settings = config("database.connections.$original");
        $sqlite = $settings['driver'] === 'sqlite';
        $scratch = 'grade_race_'.bin2hex(random_bytes(8));
        $settings['url'] = null;
        $settings['database'] = $sqlite ? tempnam(sys_get_temp_dir(),'grade-db') : $scratch;
        if (!$sqlite) {
            DB::statement("CREATE DATABASE `$scratch`");
        }
        config(['database.connections.grade_race'=>$settings]);
        DB::setDefaultConnection('grade_race');
        try {
            $this->artisan('migrate',['--database'=>'grade_race','--force'=>true])->assertSuccessful();
            $actor = fn(string $role)=>User::create(['name'=>$role,'email'=>$role.'@example.test','password'=>'test-only','role'=>$role]);
            $teacher=$actor('teacher');
            $head=$actor('school_head');
            $class=Section::create(['grade_level'=>'11','name'=>'Test']);
            $subject=Subject::create(['grade_level'=>'11','name'=>'Test','code'=>'TEST']);
            $term=AcademicTerm::create(['school_year'=>'2026-2027','semester'=>'1st']);
            $key=['section_id'=>$class->id,'academic_term_id'=>$term->id];
            $enrollment=Enrollment::create($key+['student_id'=>Student::create(['first_name'=>'Test','last_name'=>'Learner'])->id,'status'=>'enrolled','fee'=>0]);
            $key['subject_id']=$subject->id;
            ClassSchedule::create($key+['teacher_id'=>$teacher->id,'day'=>'Monday','start_time'=>'08:00','end_time'=>'09:00']);
            $book=DB::table('class_gradebooks')->insertGetId($key+['grading_policy_id'=>DB::table('grading_policies')->value('id'),'grading_period'=>1,'classification'=>'research_design_innovation']);
            foreach (['ww','pt'] as $part) {
                $activity=DB::table('assessment_activities')->insertGetId(['class_gradebook_id'=>$book,'component'=>$part,'title'=>$part,'assessed_on'=>'2026-08-01','maximum'=>1]);
                DB::table('assessment_scores')->insert(['enrollment_id'=>$enrollment->id,'assessment_activity_id'=>$activity,'score'=>1]);
            }
            $this->race($settings,$book,$teacher->id,'submit');
            $this->race($settings,$book,$head->id,'approve');
            $this->assertDatabaseCount('term_grade_revisions',1);
        } finally {
            DB::purge('grade_race');
            DB::setDefaultConnection($original);
            if ($sqlite) {
                unlink($settings['database']);
            } else {
                DB::statement("DROP DATABASE `$scratch`");
            }
        }
    }

    private function race(array $settings,int $book,int $actor,string $action): void
    {
        $barrier=tempnam(sys_get_temp_dir(),'grade-start');
        $workers=[];
        $worker=<<<'PHP'
        require 'vendor/autoload.php';
        $app=require 'bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        config(['database.connections.grade_race'=>json_decode(getenv('GRADE_CONNECTION'),true)]);
        Illuminate\Support\Facades\DB::setDefaultConnection('grade_race');
        $user=App\Models\User::findOrFail($argv[2]);
        $r=Illuminate\Http\Request::create('/grading','POST',['book'=>$argv[1],'action'=>$argv[3]]);
        $r->setUserResolver(fn()=>$user);
        touch($argv[4].$argv[5]);
        while (!filesize($argv[4])) {clearstatcache();usleep(1000);}
        try {
            $method=$argv[3]==='submit'?'teach':'review';
            app(App\Http\Controllers\WeightedGradingController::class)->$method($r);
        } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
            exit(in_array($e->getStatusCode(),[403,409],true)?3:1);
        }
        PHP;
        try {
            foreach ([1,2] as $i) {
                $process=new Process([PHP_BINARY,'-r',$worker,(string)$book,(string)$actor,$action,$barrier,(string)$i],base_path(),['GRADE_CONNECTION'=>json_encode($settings)]);
                $process->start();
                $workers[$i]=$process;
            }
            $deadline=microtime(true)+30;
            foreach ($workers as $i=>$process) {
                while (!file_exists($barrier.$i) && $process->isRunning() && microtime(true)<$deadline) {
                    usleep(10000);
                }
                $this->assertFileExists($barrier.$i);
            }
            file_put_contents($barrier,'go');
            $codes=array_map(fn($worker)=>$worker->wait(),$workers);
            sort($codes);
            $this->assertSame([0,3],$codes,implode("\n",array_map(fn($worker)=>$worker->getErrorOutput(),$workers)));
        } finally {
            foreach ($workers as $i=>$process) {
                $process->stop();
                if (file_exists($barrier.$i)) {
                    unlink($barrier.$i);
                }
            }
            unlink($barrier);
        }
    }
}
