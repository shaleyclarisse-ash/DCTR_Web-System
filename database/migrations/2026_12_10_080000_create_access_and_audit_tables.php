<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->whereNotIn('role', array_diff(array_keys(User::ROLES), ['auditor']))->orWhereNull('role')->exists()) {
            throw new RuntimeException('Review unrecognized legacy roles before migrating.');
        }
        foreach (['roles', 'permissions'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->string('name', 100)->unique();
            });
        }
        Schema::create('role_user', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->restrictOnDelete();
            $t->primary(['user_id', 'role_id']);
        });
        Schema::create('permission_role', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained();
            $t->foreignId('permission_id')->constrained();
            $t->boolean('enabled')->default(true);
            $t->primary(['role_id', 'permission_id']);
        });
        foreach (array_keys(User::ROLES) as $role) {
            $ids[$role] = DB::table('roles')->insertGetId(['name' => $role]);
        }
        DB::table('role_user')->insertUsing(['user_id', 'role_id'], DB::table('users')->join('roles', 'roles.name', '=', 'users.role')->select('users.id', 'roles.id'));
        if (DB::table('role_user')->count() !== DB::table('users')->count()) {
            throw new RuntimeException('Unknown legacy role. Review user assignments.');
        }
        // Versioned snapshot of route boundaries at upgrade. New operations need explicit grants.
        $matrix = [
            'admin' => 'access.index access.assign access.permissions payments.approve payments.reviews payments.review.approve profiles.index profiles.link profiles.counterpart rooms.index rooms.create rooms.store rooms.edit rooms.update rooms.destroy academic-terms.index academic-terms.create academic-terms.store academic-terms.edit academic-terms.update academic-terms.destroy users.index users.create users.store users.edit users.update users.destroy',
            'auditor' => 'audit.index audit.export',
            'admin registrar teacher student trainee' => 'notices.index',
            'admin registrar teacher' => 'notices.store attendance.sf2',
            'auditor admin registrar cashier shs_staff teacher driving_staff instructor student trainee' => 'notices.panel notices.read-all notices.read dashboard',
            'admin registrar' => 'registrar.index registrar.learners registrar.learner registrar.requirement registrar.request-correction registrar.enrollments registrar.review-enrollment registrar.documents registrar.review-document registrar.corrections registrar.decide attendance.verify',
            'admin teacher instructor student trainee' => 'portal.notices',
            'admin student' => 'portal.student portal.student.announcements portal.student.schedule portal.student.grades portal.student.payments',
            'admin trainee' => 'portal.trainee portal.trainee.announcements portal.trainee.sessions portal.trainee.records portal.trainee.payments',
            'admin teacher' => 'portal.teacher attendance.store',
            'admin instructor' => 'portal.instructor portal.instructor.session',
            'admin shs_staff' => 'students.index students.create students.store students.show students.edit students.update students.destroy sections.index sections.create sections.store sections.edit sections.update sections.destroy subjects.index subjects.create subjects.store subjects.edit subjects.update subjects.destroy class-schedules.availability class-schedules.index class-schedules.create class-schedules.store class-schedules.edit class-schedules.update class-schedules.destroy enrollments.index enrollments.create enrollments.store enrollments.edit enrollments.update enrollments.destroy',
            'admin shs_staff teacher' => 'grades.index grades.store',
            'admin registrar shs_staff teacher driving_staff' => 'attendance.index',
            'admin driving_staff' => 'trainees.index trainees.create trainees.store trainees.show trainees.edit trainees.update trainees.destroy courses.index courses.create courses.store courses.edit courses.update courses.destroy driving-records.index driving-records.batch driving-records.member driving-records.capacity driving-records.lecture driving-records.assessment driving-records.issue driving-records.event course-enrollments.index course-enrollments.create course-enrollments.store course-enrollments.edit course-enrollments.update course-enrollments.destroy instructors.index instructors.create instructors.store instructors.edit instructors.update instructors.destroy vehicles.index vehicles.create vehicles.store vehicles.edit vehicles.update vehicles.destroy training-sessions.availability training-sessions.index training-sessions.create training-sessions.store training-sessions.edit training-sessions.update training-sessions.destroy',
            'admin cashier' => 'cashier.dashboard payments.index payments.collections payments.reversals payments.lookup payments.reconciliation payments.reconcile payments.reverse payments.ledger payments.receipt payments.migration-summary payments.account payments.charge payments.pay',
            'admin shs_staff driving_staff' => 'documents.store documents.destroy announcements.index announcements.create announcements.store announcements.edit announcements.update announcements.destroy',
            'admin registrar shs_staff driving_staff' => 'documents.download reports.index reports.show',
        ];
        foreach ($matrix as $roleNames => $operations) {
            foreach (explode(' ', $operations) as $operation) {
                $permission = DB::table('permissions')->insertGetId(['name' => $operation]);
                foreach (explode(' ', $roleNames) as $role) {
                    DB::table('permission_role')->insert(['role_id' => $ids[$role], 'permission_id' => $permission]);
                }
            }
        }
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('module', 40)->index();
            $t->string('action', 80)->index();
            $t->string('record_type', 80);
            $t->string('record_id', 100)->nullable();
            $t->json('changes')->nullable();
            $t->timestamp('created_at')->index();
        });
        $driver = DB::connection()->getDriverName();
        // Reference the existing immutable transaction; copy only identifiers and structured changes.
        $sources = [
            'payment_events' => ['finance', 'NEW.kind', 'NEW.user_id', "json_object('payment_id',NEW.payment_id)"],
            'charge_adjustments' => ['finance', "'charge.adjusted'", 'NEW.user_id', "json_object('charge_id',NEW.charge_id,'before',NEW.before_centavos,'after',NEW.after_centavos)"],
            'shared_profiles' => ['identity', "'profiles.matched'", 'NEW.linked_by', "json_object('student_id',NEW.student_id,'trainee_id',NEW.trainee_id)"],
            'driving_assessments' => ['driving', "CASE WHEN NEW.corrects_id IS NULL THEN 'assessment.recorded' ELSE 'assessment.corrected' END", 'NEW.recorded_by', "json_object('corrects_id',NEW.corrects_id)"],
            'driving_certificates' => ['driving', "'certificate.issued'", 'NEW.issued_by', "json_object('enrollment_id',NEW.course_enrollment_id)"],
            'certificate_events' => ['driving', 'NEW.action', 'NEW.user_id', "json_object('certificate_id',NEW.certificate_id,'before',(SELECT CASE WHEN NEW.action='void' THEN status ELSE ltms_status END FROM driving_certificates WHERE id=NEW.certificate_id),'after',NEW.action)"],
        ];
        foreach ($sources as $table => [$module,$action,$actor,$changes]) {
            $insert = "INSERT INTO audit_logs(user_id,module,action,record_type,record_id,changes,created_at) VALUES ($actor,'$module',$action,'$table',NEW.id,$changes,CURRENT_TIMESTAMP)";
            $trigger = "CREATE TRIGGER log_$table AFTER INSERT ON $table ";
            if ($driver === 'sqlite') {
                DB::unprepared($trigger."BEGIN $insert; END");
            }
            if (in_array($driver, ['mysql', 'mariadb'])) {
                DB::unprepared($trigger."FOR EACH ROW $insert");
            }
        }
        foreach (['UPDATE', 'DELETE'] as $operation) {
            $prefix = 'CREATE TRIGGER audit_no_'.strtolower($operation).' BEFORE '.$operation.' ON audit_logs ';
            if ($driver === 'sqlite') {
                DB::unprepared($prefix."BEGIN SELECT RAISE(ABORT,'Audit history is immutable'); END");
            }
            if (in_array($driver, ['mysql', 'mariadb'])) {
                DB::unprepared($prefix."FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Audit history is immutable'");
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve role assignments and audit history using a reviewed forward migration.');
    }
};
