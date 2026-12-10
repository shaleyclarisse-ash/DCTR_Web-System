<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WeightedGradeMigrationTest extends TestCase
{
    public function test_forward_upgrade_preserves_legacy_keys_and_period_four_without_inferred_scores(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.grade_upgrade' => ['driver'=>'sqlite','database'=>':memory:','foreign_key_constraints'=>true]]);
        DB::setDefaultConnection('grade_upgrade');
        try {
            $target = database_path('migrations/2026_12_11_000000_create_weighted_class_records.php');
            foreach (glob(database_path('migrations/*.php')) as $path) {
                if (basename($path) < basename($target)) {
                    (require $path)->up();
                }
            }
            $term = AcademicTerm::create(['school_year'=>'2025-2026','semester'=>'1st']);
            $subject = Subject::create(['code'=>'OLD','name'=>'Legacy subject','grade_level'=>'11']);
            $section = Section::create(['name'=>'Legacy section','grade_level'=>'11']);
            $student = Student::create(['first_name'=>'Test','last_name'=>'Legacy']);
            $enrollment = Enrollment::create(['academic_term_id'=>$term->id,'student_id'=>$student->id,'section_id'=>$section->id,'fee'=>0]);
            $grade = $enrollment->grades()->create(['subject_id'=>$subject->id,'period'=>4,'grade'=>'86.25']);
            (require $target)->up();
            $this->assertDatabaseHas('grades',['id'=>$grade->id,'enrollment_id'=>$enrollment->id,'subject_id'=>$subject->id,'period'=>4,'grade'=>'86.25']);
            $this->assertDatabaseHas('enrollments',['id'=>$enrollment->id,'student_id'=>$student->id,'section_id'=>$section->id,'academic_term_id'=>$term->id]);
            foreach (['assessment_scores','assessment_activities','term_grade_revisions','class_gradebooks'] as $table) {
                $this->assertDatabaseCount($table,0);
            }
        } finally {
            DB::purge('grade_upgrade');
            DB::setDefaultConnection($original);
        }
    }
}
