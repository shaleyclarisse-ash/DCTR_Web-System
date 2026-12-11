<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.academic_terms ALTER COLUMN active_slot DROP NOT NULL;
            CREATE FUNCTION public.dctr_reject_mutation() RETURNS trigger
            LANGUAGE plpgsql SET search_path = pg_catalog AS $fn$
            BEGIN
                RAISE EXCEPTION 'Record is immutable: % on %', TG_OP, TG_TABLE_NAME USING ERRCODE = '23514';
            END $fn$;
            CREATE TRIGGER preserve_payment BEFORE DELETE ON public.payments
                FOR EACH ROW EXECUTE FUNCTION public.dctr_reject_mutation();
            CREATE TRIGGER audit_no_update BEFORE UPDATE ON public.audit_logs
                FOR EACH ROW EXECUTE FUNCTION public.dctr_reject_mutation();
            CREATE TRIGGER audit_no_delete BEFORE DELETE ON public.audit_logs
                FOR EACH ROW EXECUTE FUNCTION public.dctr_reject_mutation();
            SQL);

        $sources = [
            'payment_events' => ['finance', 'NEW.kind', 'NEW.user_id', "json_build_object('payment_id', NEW.payment_id)"],
            'charge_adjustments' => ['finance', "'charge.adjusted'", 'NEW.user_id', "json_build_object('charge_id', NEW.charge_id, 'before', NEW.before_centavos, 'after', NEW.after_centavos)"],
            'shared_profiles' => ['identity', "'profiles.matched'", 'NEW.linked_by', "json_build_object('student_id', NEW.student_id, 'trainee_id', NEW.trainee_id)"],
            'driving_assessments' => ['driving', "CASE WHEN NEW.corrects_id IS NULL THEN 'assessment.recorded' ELSE 'assessment.corrected' END", 'NEW.recorded_by', "json_build_object('corrects_id', NEW.corrects_id)"],
            'driving_certificates' => ['driving', "'certificate.issued'", 'NEW.issued_by', "json_build_object('enrollment_id', NEW.course_enrollment_id)"],
            'certificate_events' => ['driving', 'NEW.action', 'NEW.user_id', "json_build_object('certificate_id', NEW.certificate_id, 'before', (SELECT CASE WHEN NEW.action='void' THEN status ELSE ltms_status END FROM public.driving_certificates WHERE id=NEW.certificate_id), 'after', NEW.action)"],
        ];
        foreach ($sources as $table => [$module, $action, $actor, $changes]) {
            DB::unprepared("CREATE FUNCTION public.dctr_log_$table() RETURNS trigger LANGUAGE plpgsql
                SET search_path = pg_catalog AS \$fn\$ BEGIN
                    INSERT INTO public.audit_logs(user_id,module,action,record_type,record_id,changes,created_at)
                    VALUES ($actor,'$module',$action,'$table',NEW.id::text,$changes,CURRENT_TIMESTAMP);
                    RETURN NEW;
                END \$fn\$;
                CREATE TRIGGER log_$table AFTER INSERT ON public.$table
                FOR EACH ROW EXECUTE FUNCTION public.dctr_log_$table()");
        }

        $tables = explode(' ', 'academic_terms announcements assessment_activities assessment_scores attendance_monthly_remarks audit_logs cache cache_locks cash_reconciliations certificate_events charge_adjustments charges class_gradebooks class_schedules course_enrollments courses documents driving_assessments driving_certificates enrollment_fee_reviews enrollments final_grade_revisions financial_migration_totals financial_requests grade_corrections grades grading_classifications grading_component_weights grading_policies grading_transmutations instructors learner_notices migrations payment_allocations payment_events payments permission_role permissions persons receipt_counter record_corrections role_user roles rooms schedule_notices sections sessions shared_profiles student_attendances students subjects tdc_batches tdc_lectures tdc_memberships teachers term_grade_revisions trainees training_sessions users vehicles');
        $grantees = ['PUBLIC', ...DB::table('pg_catalog.pg_roles')->whereIn('rolname', ['anon','authenticated'])->pluck('rolname')->all()];
        $from = implode(', ', $grantees);
        foreach ($tables as $table) {
            DB::statement("ALTER TABLE public.$table ENABLE ROW LEVEL SECURITY");
            DB::statement("REVOKE ALL ON public.$table FROM $from");
            $sequences = DB::select("SELECT s.oid::regclass::text AS name FROM pg_catalog.pg_class s
                JOIN pg_catalog.pg_depend d ON d.objid=s.oid AND d.classid='pg_class'::regclass
                WHERE s.relkind='S' AND d.refclassid='pg_class'::regclass AND d.refobjid=to_regclass(?) AND d.deptype IN ('a','i')", ["public.$table"]);
            foreach ($sequences as $sequence) {
                DB::statement("REVOKE ALL ON SEQUENCE {$sequence->name} FROM $from");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            throw new RuntimeException('Preserve audit protections through a reviewed forward migration.');
        }
    }
};
