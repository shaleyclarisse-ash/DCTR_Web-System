<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_policies', function (Blueprint $t) {
            $t->id();
            $t->string('version')->unique();
            $t->string('curriculum');
            $t->string('school_year', 9);
            $t->unsignedTinyInteger('grade_level');
            $t->string('method', 20)->default('transmuted');
            $t->unsignedTinyInteger('passing_grade')->default(75);
            $t->boolean('enabled')->default(false);
        });
        Schema::create('grading_classifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grading_policy_id')->constrained();
            $t->string('code', 80);
            $t->boolean('enabled');
            $t->unique(['grading_policy_id', 'code']);
        });
        Schema::create('grading_component_weights', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grading_classification_id')->constrained();
            $t->string('component', 12);
            $t->unsignedTinyInteger('weight');
            $t->unique(['grading_classification_id', 'component'], 'unique_grading_weight');
        });
        Schema::create('grading_transmutations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grading_policy_id')->constrained();
            $t->unsignedSmallInteger('lower_hundredths');
            $t->unsignedTinyInteger('grade');
            $t->unique(['grading_policy_id', 'grade']);
        });
        Schema::create('class_gradebooks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grading_policy_id')->constrained();
            $t->foreignId('academic_term_id')->constrained();
            $t->foreignId('section_id')->constrained();
            $t->foreignId('subject_id')->constrained();
            $t->string('classification');
            $t->unsignedTinyInteger('grading_period');
            $t->string('status')->default('draft');
            $t->foreignId('submitted_by')->nullable()->constrained('users');
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->text('review_note')->nullable();
            $t->string('submission_digest', 64)->nullable();
            $t->timestamps();
            $t->unique(['academic_term_id', 'section_id', 'subject_id', 'grading_period'], 'unique_class_period');
        });
        Schema::create('assessment_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_gradebook_id')->constrained();
            $t->string('title');
            $t->string('component', 12);
            $t->date('assessed_on');
            $t->decimal('maximum', 10, 2);
        });
        Schema::create('assessment_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assessment_activity_id')->constrained();
            $t->foreignId('enrollment_id')->constrained();
            $t->decimal('score', 10, 2);
            $t->unique(['assessment_activity_id', 'enrollment_id']);
        });
        Schema::create('term_grade_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_gradebook_id')->constrained();
            $t->foreignId('enrollment_id')->constrained();
            $t->unsignedInteger('revision');
            $t->decimal('initial', 5, 2);
            $t->unsignedTinyInteger('grade');
            $t->json('evidence');
            $t->foreignId('approved_by')->constrained('users');
            $t->timestamp('approved_at');
            $t->unique(['class_gradebook_id', 'enrollment_id', 'revision'], 'unique_grade_revision');
        });
        Schema::create('grade_corrections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assessment_score_id')->constrained();
            $t->decimal('previous', 10, 2);
            $t->decimal('proposed', 10, 2);
            $t->text('reason');
            $t->string('supporting_reference');
            $t->foreignId('requested_by')->constrained('users');
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->string('status')->default('pending');
            $t->timestamps();
        });
        Schema::create('final_grade_revisions', function (Blueprint $t) {
            $t->id();
            foreach (['first', 'second', 'third'] as $period) {
                $t->foreignId($period.'_revision_id')->constrained('term_grade_revisions');
            }
            $t->unsignedTinyInteger('grade');
            $t->timestamp('approved_at');
            $t->unique(['first_revision_id', 'second_revision_id', 'third_revision_id'], 'unique_final_evidence');
        });
        $policy = config('grading.strengthened_shs_2026_v1');
        $version = DB::table('grading_policies')->insertGetId(['version' => 'strengthened_shs_2026_v1', 'curriculum' => 'Strengthened SHS', 'school_year' => $policy['school_year'], 'grade_level' => 11, 'enabled' => true]);
        foreach ($policy['weights'] as $code => $weights) {
            $class = DB::table('grading_classifications')->insertGetId(['grading_policy_id' => $version, 'code' => $code, 'enabled' => ! in_array($code, $policy['inactive'], true)]);
            $parts = array_combine(['ww', 'pt', 'ex'], $weights);
            if ($parts['ex']) {
                $parts += $code === 'field_exposure_apprenticeship_creative_production' ? ['term_exam' => 100] : ['st1' => 30, 'st2' => 30, 'term_exam' => 40];
            }
            foreach ($parts as $component => $weight) {
                DB::table('grading_component_weights')->insert(['grading_classification_id' => $class, 'component' => $component, 'weight' => $weight]);
            }
        }
        foreach ($policy['lower_bounds'] as $index => $bound) {
            DB::table('grading_transmutations')->insert(['grading_policy_id' => $version, 'grade' => 60 + $index, 'lower_hundredths' => $bound]);
        }
        $head = DB::table('roles')->where('name', 'school_head')->value('id') ?? DB::table('roles')->insertGetId(['name' => 'school_head']);
        foreach (['dashboard', 'notices.panel', 'notices.read', 'notices.read-all'] as $name) {
            DB::table('permission_role')->insert(['role_id' => $head, 'permission_id' => DB::table('permissions')->where('name', $name)->value('id')]);
        }
        foreach (['grading.configure' => ['admin'], 'grading.teach' => ['teacher'], 'grading.review' => ['school_head'], 'grading.report' => ['registrar', 'student']] as $name => $roles) {
            $permission = DB::table('permissions')->insertGetId(['name' => $name]);
            foreach (DB::table('roles')->whereIn('name', $roles)->pluck('id') as $role) {
                DB::table('permission_role')->insert(['role_id' => $role, 'permission_id' => $permission]);
            }
        }
        if (DB::getDriverName() === 'pgsql' && DB::selectOne("select to_regrole('anon') as anon, to_regrole('authenticated') as authenticated")->anon !== null) {
            foreach (['grading_policies', 'grading_classifications', 'grading_component_weights', 'grading_transmutations', 'class_gradebooks', 'assessment_activities', 'assessment_scores', 'term_grade_revisions', 'final_grade_revisions', 'grade_corrections'] as $table) {
                DB::statement("ALTER TABLE public.$table ENABLE ROW LEVEL SECURITY");
                DB::statement("REVOKE ALL ON TABLE public.$table FROM PUBLIC, anon, authenticated");
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve grade revisions with a reviewed forward migration.');
    }
};
