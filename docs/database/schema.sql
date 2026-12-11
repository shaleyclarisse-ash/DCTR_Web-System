-- PostgreSQL 17.12 public application schema. Empty target, clean search path,
-- roles anon and authenticated, and an authorized schema owner required.
BEGIN;
SET LOCAL search_path TO public, pg_catalog;
ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON TABLES FROM PUBLIC, anon, authenticated;
ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON SEQUENCES FROM PUBLIC, anon, authenticated;
CREATE SEQUENCE public.academic_terms_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.announcements_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.assessment_activities_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.assessment_scores_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.audit_logs_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.cash_reconciliations_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.certificate_events_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.charge_adjustments_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.charges_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.class_gradebooks_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.class_schedules_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.course_enrollments_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.courses_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.documents_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.driving_assessments_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.driving_certificates_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.enrollments_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.final_grade_revisions_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.financial_requests_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.grade_corrections_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.grades_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.grading_classifications_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.grading_component_weights_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.grading_policies_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.grading_transmutations_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.instructors_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.learner_notices_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.migrations_id_seq AS integer INCREMENT BY 1 MINVALUE 1 MAXVALUE 2147483647 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.payment_allocations_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.payment_events_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.payments_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.permissions_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.persons_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.receipt_counter_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.record_corrections_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.roles_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.rooms_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.schedule_notices_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.sections_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.shared_profiles_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.student_attendances_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.students_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.subjects_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.tdc_batches_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.tdc_lectures_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.tdc_memberships_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.term_grade_revisions_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.trainees_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.training_sessions_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.users_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE SEQUENCE public.vehicles_id_seq AS bigint INCREMENT BY 1 MINVALUE 1 MAXVALUE 9223372036854775807 START WITH 1 CACHE 1 NO CYCLE;
CREATE TABLE public.academic_terms (
    "id" bigint DEFAULT nextval('academic_terms_id_seq'::regclass) NOT NULL,
    "school_year" character varying(9) NOT NULL,
    "semester" character varying(255) NOT NULL,
    "start_date" date,
    "end_date" date,
    "status" character varying(255) DEFAULT 'inactive'::character varying NOT NULL,
    "active_slot" smallint GENERATED ALWAYS AS (
CASE
    WHEN ((status)::text = 'active'::text) THEN 1
    ELSE NULL::integer
END) STORED,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.announcements (
    "id" bigint DEFAULT nextval('announcements_id_seq'::regclass) NOT NULL,
    "title" character varying(255) NOT NULL,
    "body" text NOT NULL,
    "audience" character varying(10) DEFAULT 'all'::character varying NOT NULL,
    "created_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.assessment_activities (
    "id" bigint DEFAULT nextval('assessment_activities_id_seq'::regclass) NOT NULL,
    "class_gradebook_id" bigint NOT NULL,
    "title" character varying(255) NOT NULL,
    "component" character varying(12) NOT NULL,
    "assessed_on" date NOT NULL,
    "maximum" numeric(10,2) NOT NULL
);
CREATE TABLE public.assessment_scores (
    "id" bigint DEFAULT nextval('assessment_scores_id_seq'::regclass) NOT NULL,
    "assessment_activity_id" bigint NOT NULL,
    "enrollment_id" bigint NOT NULL,
    "score" numeric(10,2) NOT NULL
);
CREATE TABLE public.attendance_monthly_remarks (
    "class_schedule_id" bigint NOT NULL,
    "enrollment_id" bigint NOT NULL,
    "month" date NOT NULL,
    "remark" character varying(255) NOT NULL
);
CREATE TABLE public.audit_logs (
    "id" bigint DEFAULT nextval('audit_logs_id_seq'::regclass) NOT NULL,
    "user_id" bigint,
    "module" character varying(40) NOT NULL,
    "action" character varying(80) NOT NULL,
    "record_type" character varying(80) NOT NULL,
    "record_id" character varying(100),
    "changes" json,
    "created_at" timestamp(0) without time zone NOT NULL
);
CREATE TABLE public.cache (
    "key" character varying(255) NOT NULL,
    "value" text NOT NULL,
    "expiration" integer NOT NULL
);
CREATE TABLE public.cache_locks (
    "key" character varying(255) NOT NULL,
    "owner" character varying(255) NOT NULL,
    "expiration" integer NOT NULL
);
CREATE TABLE public.cash_reconciliations (
    "id" bigint DEFAULT nextval('cash_reconciliations_id_seq'::regclass) NOT NULL,
    "cashier_id" bigint NOT NULL,
    "business_date" date NOT NULL,
    "collections" json NOT NULL,
    "counted_cash" numeric(12,2) NOT NULL,
    "note" character varying(500),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "variance" numeric(14,2) DEFAULT '0'::numeric NOT NULL
);
CREATE TABLE public.certificate_events (
    "id" bigint DEFAULT nextval('certificate_events_id_seq'::regclass) NOT NULL,
    "certificate_id" bigint NOT NULL,
    "user_id" bigint NOT NULL,
    "action" character varying(255) NOT NULL,
    "reason" character varying(255) NOT NULL,
    "effective_on" date NOT NULL,
    "recorded_at" timestamp(0) without time zone NOT NULL
);
CREATE TABLE public.charge_adjustments (
    "id" bigint DEFAULT nextval('charge_adjustments_id_seq'::regclass) NOT NULL,
    "charge_id" bigint NOT NULL,
    "before_centavos" bigint NOT NULL,
    "after_centavos" bigint NOT NULL,
    "user_id" bigint NOT NULL,
    "reason" character varying(255) NOT NULL,
    "created_at" timestamp(0) without time zone NOT NULL
);
CREATE TABLE public.charges (
    "id" bigint DEFAULT nextval('charges_id_seq'::regclass) NOT NULL,
    "payable_type" character varying(255) NOT NULL,
    "payable_id" bigint NOT NULL,
    "description" character varying(255) NOT NULL,
    "amount" numeric(10,2) NOT NULL,
    "due_date" date,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "enrollment_id" bigint,
    "course_enrollment_id" bigint
);
CREATE TABLE public.class_gradebooks (
    "id" bigint DEFAULT nextval('class_gradebooks_id_seq'::regclass) NOT NULL,
    "grading_policy_id" bigint NOT NULL,
    "academic_term_id" bigint NOT NULL,
    "section_id" bigint NOT NULL,
    "subject_id" bigint NOT NULL,
    "classification" character varying(255) NOT NULL,
    "grading_period" smallint NOT NULL,
    "status" character varying(255) DEFAULT 'draft'::character varying NOT NULL,
    "submitted_by" bigint,
    "reviewed_by" bigint,
    "review_note" text,
    "submission_digest" character varying(64),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.class_schedules (
    "id" bigint DEFAULT nextval('class_schedules_id_seq'::regclass) NOT NULL,
    "section_id" bigint NOT NULL,
    "subject_id" bigint NOT NULL,
    "teacher_id" bigint,
    "room" character varying(50),
    "day" character varying(12) NOT NULL,
    "start_time" time(0) without time zone NOT NULL,
    "end_time" time(0) without time zone NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "academic_term_id" bigint,
    "room_id" bigint
);
CREATE TABLE public.course_enrollments (
    "id" bigint DEFAULT nextval('course_enrollments_id_seq'::regclass) NOT NULL,
    "trainee_id" bigint NOT NULL,
    "course_id" bigint NOT NULL,
    "enrolled_at" date NOT NULL,
    "status" character varying(20) DEFAULT 'ongoing'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "training_purpose" text,
    "preferred_schedule" character varying(20),
    "preferred_transmission" character varying(20),
    "program_type" character varying(30),
    "preferred_day" character varying(15),
    "preferred_date" date,
    "preferred_time" time(0) without time zone,
    "review_status" character varying(24) DEFAULT 'pending'::character varying NOT NULL,
    "review_note" text,
    "reviewed_by" bigint,
    "reviewed_at" timestamp(0) without time zone
);
CREATE TABLE public.courses (
    "id" bigint DEFAULT nextval('courses_id_seq'::regclass) NOT NULL,
    "code" character varying(20) NOT NULL,
    "name" character varying(255) NOT NULL,
    "description" text,
    "required_sessions" integer DEFAULT 1 NOT NULL,
    "fee" numeric(10,2) DEFAULT '0'::numeric NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "required_minutes" integer
);
CREATE TABLE public.documents (
    "id" bigint DEFAULT nextval('documents_id_seq'::regclass) NOT NULL,
    "documentable_type" character varying(255) NOT NULL,
    "documentable_id" bigint NOT NULL,
    "title" character varying(255) NOT NULL,
    "path" character varying(255) NOT NULL,
    "original_name" character varying(255) NOT NULL,
    "uploaded_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "review_status" character varying(24) DEFAULT 'submitted'::character varying NOT NULL,
    "review_note" text,
    "reviewed_by" bigint,
    "reviewed_at" timestamp(0) without time zone
);
CREATE TABLE public.driving_assessments (
    "id" bigint DEFAULT nextval('driving_assessments_id_seq'::regclass) NOT NULL,
    "course_enrollment_id" bigint NOT NULL,
    "exam_date" date NOT NULL,
    "score" integer NOT NULL,
    "maximum" integer NOT NULL,
    "passing_percent" smallint,
    "result" character varying(12) NOT NULL,
    "recorded_by" bigint NOT NULL,
    "corrects_id" bigint,
    "reason" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.driving_certificates (
    "id" bigint DEFAULT nextval('driving_certificates_id_seq'::regclass) NOT NULL,
    "course_enrollment_id" bigint NOT NULL,
    "assessment_id" bigint NOT NULL,
    "number" character varying(100) NOT NULL,
    "issued_on" date NOT NULL,
    "issued_by" bigint NOT NULL,
    "status" character varying(12) DEFAULT 'issued'::character varying NOT NULL,
    "ltms_status" character varying(24) DEFAULT 'pending'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.enrollment_fee_reviews (
    "enrollment_id" bigint NOT NULL,
    "student_id" bigint NOT NULL,
    "legacy_fee" numeric(10,2) NOT NULL,
    "linked_charge" numeric(10,2)
);
CREATE TABLE public.enrollments (
    "id" bigint DEFAULT nextval('enrollments_id_seq'::regclass) NOT NULL,
    "student_id" bigint NOT NULL,
    "section_id" bigint NOT NULL,
    "fee" numeric(10,2) DEFAULT '0'::numeric NOT NULL,
    "status" character varying(20) DEFAULT 'enrolled'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "review_status" character varying(24) DEFAULT 'pending'::character varying NOT NULL,
    "review_note" text,
    "reviewed_by" bigint,
    "reviewed_at" timestamp(0) without time zone,
    "academic_term_id" bigint NOT NULL
);
CREATE TABLE public.final_grade_revisions (
    "id" bigint DEFAULT nextval('final_grade_revisions_id_seq'::regclass) NOT NULL,
    "first_revision_id" bigint NOT NULL,
    "second_revision_id" bigint NOT NULL,
    "third_revision_id" bigint NOT NULL,
    "grade" smallint NOT NULL,
    "approved_at" timestamp(0) without time zone NOT NULL
);
CREATE TABLE public.financial_migration_totals (
    "department" character varying(255) NOT NULL,
    "assessed" bigint NOT NULL,
    "gross" bigint NOT NULL,
    "voided" bigint NOT NULL,
    "old_balance" bigint NOT NULL,
    "new_balance" bigint NOT NULL,
    "unapplied" bigint NOT NULL,
    "allocated" bigint NOT NULL,
    "receipts_for_review" bigint NOT NULL,
    "fee_discrepancies" bigint NOT NULL
);
CREATE TABLE public.financial_requests (
    "id" bigint DEFAULT nextval('financial_requests_id_seq'::regclass) NOT NULL,
    "kind" character varying(255) NOT NULL,
    "student_id" bigint,
    "trainee_id" bigint,
    "details" json NOT NULL,
    "requested_by" bigint NOT NULL,
    "approved_by" bigint,
    "charge_id" bigint,
    "payment_id" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.grade_corrections (
    "id" bigint DEFAULT nextval('grade_corrections_id_seq'::regclass) NOT NULL,
    "assessment_score_id" bigint NOT NULL,
    "previous" numeric(10,2) NOT NULL,
    "proposed" numeric(10,2) NOT NULL,
    "reason" text NOT NULL,
    "supporting_reference" character varying(255) NOT NULL,
    "requested_by" bigint NOT NULL,
    "reviewed_by" bigint,
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.grades (
    "id" bigint DEFAULT nextval('grades_id_seq'::regclass) NOT NULL,
    "enrollment_id" bigint NOT NULL,
    "subject_id" bigint NOT NULL,
    "period" smallint NOT NULL,
    "grade" numeric(5,2) NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.grading_classifications (
    "id" bigint DEFAULT nextval('grading_classifications_id_seq'::regclass) NOT NULL,
    "grading_policy_id" bigint NOT NULL,
    "code" character varying(80) NOT NULL,
    "enabled" boolean NOT NULL
);
CREATE TABLE public.grading_component_weights (
    "id" bigint DEFAULT nextval('grading_component_weights_id_seq'::regclass) NOT NULL,
    "grading_classification_id" bigint NOT NULL,
    "component" character varying(12) NOT NULL,
    "weight" smallint NOT NULL
);
CREATE TABLE public.grading_policies (
    "id" bigint DEFAULT nextval('grading_policies_id_seq'::regclass) NOT NULL,
    "version" character varying(255) NOT NULL,
    "curriculum" character varying(255) NOT NULL,
    "school_year" character varying(9) NOT NULL,
    "grade_level" smallint NOT NULL,
    "method" character varying(20) DEFAULT 'transmuted'::character varying NOT NULL,
    "passing_grade" smallint DEFAULT '75'::smallint NOT NULL,
    "enabled" boolean DEFAULT false NOT NULL
);
CREATE TABLE public.grading_transmutations (
    "id" bigint DEFAULT nextval('grading_transmutations_id_seq'::regclass) NOT NULL,
    "grading_policy_id" bigint NOT NULL,
    "lower_hundredths" smallint NOT NULL,
    "grade" smallint NOT NULL
);
CREATE TABLE public.instructors (
    "id" bigint DEFAULT nextval('instructors_id_seq'::regclass) NOT NULL,
    "user_id" bigint,
    "name" character varying(255) NOT NULL,
    "license_no" character varying(50),
    "contact_no" character varying(30),
    "specialization" character varying(20) DEFAULT 'Both'::character varying NOT NULL,
    "status" character varying(20) DEFAULT 'active'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "first_name" character varying(255),
    "middle_name" character varying(255),
    "last_name" character varying(255),
    "accreditation_no" character varying(255),
    "accreditation_expires_on" date
);
CREATE TABLE public.learner_notices (
    "id" bigint DEFAULT nextval('learner_notices_id_seq'::regclass) NOT NULL,
    "sender_id" bigint,
    "recipient_id" bigint NOT NULL,
    "subject" character varying(150) NOT NULL,
    "message" text NOT NULL,
    "created_at" timestamp(0) without time zone NOT NULL,
    "read_at" timestamp(0) without time zone
);
CREATE TABLE public.migrations (
    "id" integer DEFAULT nextval('migrations_id_seq'::regclass) NOT NULL,
    "migration" character varying(255) NOT NULL,
    "batch" integer NOT NULL
);
CREATE TABLE public.payment_allocations (
    "id" bigint DEFAULT nextval('payment_allocations_id_seq'::regclass) NOT NULL,
    "event_id" bigint NOT NULL,
    "payment_id" bigint NOT NULL,
    "charge_id" bigint NOT NULL,
    "centavos" bigint NOT NULL
);
CREATE TABLE public.payment_events (
    "id" bigint DEFAULT nextval('payment_events_id_seq'::regclass) NOT NULL,
    "payment_id" bigint NOT NULL,
    "kind" character varying(20) NOT NULL,
    "centavos" bigint NOT NULL,
    "action_date" date NOT NULL,
    "refund_method" character varying(12),
    "cashier_id" bigint,
    "request_key" uuid NOT NULL,
    "reason" character varying(500) NOT NULL,
    "user_id" bigint NOT NULL,
    "created_at" timestamp(0) without time zone NOT NULL
);
CREATE TABLE public.payments (
    "id" bigint DEFAULT nextval('payments_id_seq'::regclass) NOT NULL,
    "payable_type" character varying(255) NOT NULL,
    "payable_id" bigint NOT NULL,
    "or_number" character varying(30) NOT NULL,
    "amount" numeric(10,2) NOT NULL,
    "method" character varying(20) DEFAULT 'cash'::character varying NOT NULL,
    "paid_at" date NOT NULL,
    "received_by" bigint,
    "remarks" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "balance_after" numeric(12,2),
    "reversal_reason" character varying(500),
    "requested_by" bigint,
    "requested_at" timestamp(0) without time zone,
    "approved_by" bigint,
    "reversed_at" timestamp(0) without time zone
);
CREATE TABLE public.permission_role (
    "role_id" bigint NOT NULL,
    "permission_id" bigint NOT NULL,
    "enabled" boolean DEFAULT true NOT NULL
);
CREATE TABLE public.permissions (
    "id" bigint DEFAULT nextval('permissions_id_seq'::regclass) NOT NULL,
    "name" character varying(100) NOT NULL
);
CREATE TABLE public.persons (
    "id" bigint DEFAULT nextval('persons_id_seq'::regclass) NOT NULL,
    "first_name" character varying(255) NOT NULL,
    "last_name" character varying(255) NOT NULL,
    "middle_name" character varying(255),
    "birthdate" date,
    "sex" character varying(10),
    "place_of_birth" character varying(150),
    "contact_no" character varying(30),
    "email" character varying(255),
    "address" text,
    "house_no" character varying(255),
    "street_name" character varying(255),
    "barangay" character varying(255),
    "city" character varying(255),
    "province" character varying(255),
    "country" character varying(255),
    "region" character varying(255),
    "zip_code" character varying(20),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "deleted_at" timestamp(0) without time zone
);
CREATE TABLE public.receipt_counter (
    "id" bigint DEFAULT nextval('receipt_counter_id_seq'::regclass) NOT NULL,
    "last_number" bigint NOT NULL
);
CREATE TABLE public.record_corrections (
    "id" bigint DEFAULT nextval('record_corrections_id_seq'::regclass) NOT NULL,
    "learner_type" character varying(255) NOT NULL,
    "learner_id" bigint NOT NULL,
    "field" character varying(255) NOT NULL,
    "original_value" character varying(255),
    "corrected_value" character varying(255) NOT NULL,
    "reason" text NOT NULL,
    "status" character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    "requested_by" bigint NOT NULL,
    "reviewed_by" bigint,
    "reviewed_at" timestamp(0) without time zone,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.role_user (
    "user_id" bigint NOT NULL,
    "role_id" bigint NOT NULL
);
CREATE TABLE public.roles (
    "id" bigint DEFAULT nextval('roles_id_seq'::regclass) NOT NULL,
    "name" character varying(100) NOT NULL
);
CREATE TABLE public.rooms (
    "id" bigint DEFAULT nextval('rooms_id_seq'::regclass) NOT NULL,
    "code" character varying(50) NOT NULL,
    "name" character varying(255) NOT NULL,
    "capacity" integer,
    "status" character varying(255) DEFAULT 'available'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.schedule_notices (
    "id" bigint DEFAULT nextval('schedule_notices_id_seq'::regclass) NOT NULL,
    "user_id" bigint NOT NULL,
    "message" text NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone
);
CREATE TABLE public.sections (
    "id" bigint DEFAULT nextval('sections_id_seq'::regclass) NOT NULL,
    "name" character varying(255) NOT NULL,
    "grade_level" character varying(2) NOT NULL,
    "strand" character varying(20),
    "adviser" character varying(255),
    "room" character varying(50),
    "capacity" integer DEFAULT 40 NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "adviser_id" bigint,
    "room_id" bigint
);
CREATE TABLE public.sessions (
    "id" character varying(255) NOT NULL,
    "user_id" bigint,
    "ip_address" character varying(45),
    "user_agent" text,
    "payload" text NOT NULL,
    "last_activity" integer NOT NULL
);
CREATE TABLE public.shared_profiles (
    "id" bigint DEFAULT nextval('shared_profiles_id_seq'::regclass) NOT NULL,
    "student_id" bigint NOT NULL,
    "trainee_id" bigint NOT NULL,
    "linked_by" bigint,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "identity_conflicts" json
);
CREATE TABLE public.student_attendances (
    "id" bigint DEFAULT nextval('student_attendances_id_seq'::regclass) NOT NULL,
    "enrollment_id" bigint NOT NULL,
    "class_schedule_id" bigint NOT NULL,
    "date" date NOT NULL,
    "status" character varying(10) NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "attendance_verified_at" timestamp(0) without time zone,
    "attendance_verified_by" bigint
);
CREATE TABLE public.students (
    "id" bigint DEFAULT nextval('students_id_seq'::regclass) NOT NULL,
    "user_id" bigint,
    "lrn" character varying(12),
    "guardian_name" character varying(255),
    "guardian_contact" character varying(30),
    "grade_level" character varying(2) DEFAULT '11'::character varying NOT NULL,
    "strand" character varying(20),
    "status" character varying(20) DEFAULT 'active'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "learner_entry_type" character varying(40),
    "program_track" character varying(20),
    "religion" character varying(100),
    "learner_classifications" json,
    "classification_details" character varying(255),
    "permanent_address_same_as_current" boolean,
    "permanent_house_no" character varying(255),
    "permanent_street_name" character varying(255),
    "permanent_barangay" character varying(255),
    "permanent_city" character varying(255),
    "permanent_province" character varying(255),
    "permanent_country" character varying(255),
    "permanent_zip_code" character varying(20),
    "permanent_address" text,
    "father_name" character varying(255),
    "mother_maiden_name" character varying(255),
    "guardian_address" text,
    "last_grade_level_completed" character varying(30),
    "last_school_attended" character varying(255),
    "last_school_year_completed" character varying(9),
    "documents_submitted" json,
    "person_id" bigint NOT NULL
);
CREATE TABLE public.subjects (
    "id" bigint DEFAULT nextval('subjects_id_seq'::regclass) NOT NULL,
    "code" character varying(30) NOT NULL,
    "name" character varying(255) NOT NULL,
    "grade_level" character varying(2) NOT NULL,
    "strand" character varying(20),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "semester_number" smallint DEFAULT '1'::smallint NOT NULL
);
CREATE TABLE public.tdc_batches (
    "id" bigint DEFAULT nextval('tdc_batches_id_seq'::regclass) NOT NULL,
    "code" character varying(255) NOT NULL,
    "course_id" bigint NOT NULL,
    "instructor_id" bigint NOT NULL,
    "capacity" integer NOT NULL
);
CREATE TABLE public.tdc_lectures (
    "id" bigint DEFAULT nextval('tdc_lectures_id_seq'::regclass) NOT NULL,
    "batch_id" bigint NOT NULL,
    "room_id" bigint NOT NULL,
    "session_date" date NOT NULL,
    "start_time" time(0) without time zone NOT NULL,
    "end_time" time(0) without time zone NOT NULL
);
CREATE TABLE public.tdc_memberships (
    "id" bigint DEFAULT nextval('tdc_memberships_id_seq'::regclass) NOT NULL,
    "batch_id" bigint NOT NULL,
    "course_enrollment_id" bigint NOT NULL
);
CREATE TABLE public.teachers (
    "user_id" bigint NOT NULL
);
CREATE TABLE public.term_grade_revisions (
    "id" bigint DEFAULT nextval('term_grade_revisions_id_seq'::regclass) NOT NULL,
    "class_gradebook_id" bigint NOT NULL,
    "enrollment_id" bigint NOT NULL,
    "revision" integer NOT NULL,
    "initial" numeric(5,2) NOT NULL,
    "grade" smallint NOT NULL,
    "evidence" json NOT NULL,
    "approved_by" bigint NOT NULL,
    "approved_at" timestamp(0) without time zone NOT NULL
);
CREATE TABLE public.trainees (
    "id" bigint DEFAULT nextval('trainees_id_seq'::regclass) NOT NULL,
    "user_id" bigint,
    "license_no" character varying(50),
    "status" character varying(20) DEFAULT 'active'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "middle_initial" character varying(10),
    "marital_status" character varying(30),
    "highest_education" character varying(100),
    "facebook_account" character varying(255),
    "contact_person" character varying(255),
    "contact_person_no" character varying(30),
    "lto_client_id" character varying(50),
    "person_id" bigint NOT NULL,
    "student_permit_no" character varying(50)
);
CREATE TABLE public.training_sessions (
    "id" bigint DEFAULT nextval('training_sessions_id_seq'::regclass) NOT NULL,
    "course_enrollment_id" bigint NOT NULL,
    "instructor_id" bigint NOT NULL,
    "vehicle_id" bigint,
    "session_date" date NOT NULL,
    "start_time" time(0) without time zone NOT NULL,
    "end_time" time(0) without time zone NOT NULL,
    "status" character varying(20) DEFAULT 'scheduled'::character varying NOT NULL,
    "attendance" character varying(10),
    "score" smallint,
    "remarks" character varying(255),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "attendance_verified_at" timestamp(0) without time zone,
    "attendance_verified_by" bigint,
    "scheduled_minutes" integer,
    "actual_minutes" integer,
    "lecture_id" bigint
);
CREATE TABLE public.users (
    "id" bigint DEFAULT nextval('users_id_seq'::regclass) NOT NULL,
    "name" character varying(255) NOT NULL,
    "email" character varying(255) NOT NULL,
    "email_verified_at" timestamp(0) without time zone,
    "password" character varying(255) NOT NULL,
    "remember_token" character varying(100),
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "role" character varying(20) DEFAULT 'student'::character varying NOT NULL,
    "is_active" boolean DEFAULT true NOT NULL,
    "google_id" character varying(255)
);
CREATE TABLE public.vehicles (
    "id" bigint DEFAULT nextval('vehicles_id_seq'::regclass) NOT NULL,
    "plate_no" character varying(20) NOT NULL,
    "model" character varying(255) NOT NULL,
    "type" character varying(20) DEFAULT 'Car'::character varying NOT NULL,
    "transmission" character varying(20) DEFAULT 'Manual'::character varying NOT NULL,
    "status" character varying(20) DEFAULT 'available'::character varying NOT NULL,
    "created_at" timestamp(0) without time zone,
    "updated_at" timestamp(0) without time zone,
    "registration_expires_on" date,
    "insurance_expires_on" date
);
ALTER SEQUENCE public.academic_terms_id_seq OWNED BY public.academic_terms.id;
ALTER SEQUENCE public.announcements_id_seq OWNED BY public.announcements.id;
ALTER SEQUENCE public.assessment_activities_id_seq OWNED BY public.assessment_activities.id;
ALTER SEQUENCE public.assessment_scores_id_seq OWNED BY public.assessment_scores.id;
ALTER SEQUENCE public.audit_logs_id_seq OWNED BY public.audit_logs.id;
ALTER SEQUENCE public.cash_reconciliations_id_seq OWNED BY public.cash_reconciliations.id;
ALTER SEQUENCE public.certificate_events_id_seq OWNED BY public.certificate_events.id;
ALTER SEQUENCE public.charge_adjustments_id_seq OWNED BY public.charge_adjustments.id;
ALTER SEQUENCE public.charges_id_seq OWNED BY public.charges.id;
ALTER SEQUENCE public.class_gradebooks_id_seq OWNED BY public.class_gradebooks.id;
ALTER SEQUENCE public.class_schedules_id_seq OWNED BY public.class_schedules.id;
ALTER SEQUENCE public.course_enrollments_id_seq OWNED BY public.course_enrollments.id;
ALTER SEQUENCE public.courses_id_seq OWNED BY public.courses.id;
ALTER SEQUENCE public.documents_id_seq OWNED BY public.documents.id;
ALTER SEQUENCE public.driving_assessments_id_seq OWNED BY public.driving_assessments.id;
ALTER SEQUENCE public.driving_certificates_id_seq OWNED BY public.driving_certificates.id;
ALTER SEQUENCE public.enrollments_id_seq OWNED BY public.enrollments.id;
ALTER SEQUENCE public.final_grade_revisions_id_seq OWNED BY public.final_grade_revisions.id;
ALTER SEQUENCE public.financial_requests_id_seq OWNED BY public.financial_requests.id;
ALTER SEQUENCE public.grade_corrections_id_seq OWNED BY public.grade_corrections.id;
ALTER SEQUENCE public.grades_id_seq OWNED BY public.grades.id;
ALTER SEQUENCE public.grading_classifications_id_seq OWNED BY public.grading_classifications.id;
ALTER SEQUENCE public.grading_component_weights_id_seq OWNED BY public.grading_component_weights.id;
ALTER SEQUENCE public.grading_policies_id_seq OWNED BY public.grading_policies.id;
ALTER SEQUENCE public.grading_transmutations_id_seq OWNED BY public.grading_transmutations.id;
ALTER SEQUENCE public.instructors_id_seq OWNED BY public.instructors.id;
ALTER SEQUENCE public.learner_notices_id_seq OWNED BY public.learner_notices.id;
ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;
ALTER SEQUENCE public.payment_allocations_id_seq OWNED BY public.payment_allocations.id;
ALTER SEQUENCE public.payment_events_id_seq OWNED BY public.payment_events.id;
ALTER SEQUENCE public.payments_id_seq OWNED BY public.payments.id;
ALTER SEQUENCE public.permissions_id_seq OWNED BY public.permissions.id;
ALTER SEQUENCE public.persons_id_seq OWNED BY public.persons.id;
ALTER SEQUENCE public.receipt_counter_id_seq OWNED BY public.receipt_counter.id;
ALTER SEQUENCE public.record_corrections_id_seq OWNED BY public.record_corrections.id;
ALTER SEQUENCE public.roles_id_seq OWNED BY public.roles.id;
ALTER SEQUENCE public.rooms_id_seq OWNED BY public.rooms.id;
ALTER SEQUENCE public.schedule_notices_id_seq OWNED BY public.schedule_notices.id;
ALTER SEQUENCE public.sections_id_seq OWNED BY public.sections.id;
ALTER SEQUENCE public.shared_profiles_id_seq OWNED BY public.shared_profiles.id;
ALTER SEQUENCE public.student_attendances_id_seq OWNED BY public.student_attendances.id;
ALTER SEQUENCE public.students_id_seq OWNED BY public.students.id;
ALTER SEQUENCE public.subjects_id_seq OWNED BY public.subjects.id;
ALTER SEQUENCE public.tdc_batches_id_seq OWNED BY public.tdc_batches.id;
ALTER SEQUENCE public.tdc_lectures_id_seq OWNED BY public.tdc_lectures.id;
ALTER SEQUENCE public.tdc_memberships_id_seq OWNED BY public.tdc_memberships.id;
ALTER SEQUENCE public.term_grade_revisions_id_seq OWNED BY public.term_grade_revisions.id;
ALTER SEQUENCE public.trainees_id_seq OWNED BY public.trainees.id;
ALTER SEQUENCE public.training_sessions_id_seq OWNED BY public.training_sessions.id;
ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;
ALTER SEQUENCE public.vehicles_id_seq OWNED BY public.vehicles.id;
ALTER TABLE public.academic_terms ADD CONSTRAINT academic_terms_active_slot_unique UNIQUE (active_slot);
ALTER TABLE public.academic_terms ADD CONSTRAINT academic_terms_pkey PRIMARY KEY (id);
ALTER TABLE public.academic_terms ADD CONSTRAINT academic_terms_school_year_semester_unique UNIQUE (school_year, semester);
ALTER TABLE public.academic_terms ADD CONSTRAINT academic_terms_semester_check CHECK (semester IN ('1st','2nd','3rd'));
ALTER TABLE public.academic_terms ADD CONSTRAINT academic_terms_status_check CHECK (status IN ('inactive','active'));
ALTER TABLE public.announcements ADD CONSTRAINT announcements_pkey PRIMARY KEY (id);
ALTER TABLE public.assessment_activities ADD CONSTRAINT assessment_activities_pkey PRIMARY KEY (id);
ALTER TABLE public.assessment_scores ADD CONSTRAINT assessment_scores_assessment_activity_id_enrollment_id_unique UNIQUE (assessment_activity_id, enrollment_id);
ALTER TABLE public.assessment_scores ADD CONSTRAINT assessment_scores_pkey PRIMARY KEY (id);
ALTER TABLE public.attendance_monthly_remarks ADD CONSTRAINT attendance_monthly_remarks_pkey PRIMARY KEY (class_schedule_id, month, enrollment_id);
ALTER TABLE public.audit_logs ADD CONSTRAINT audit_logs_pkey PRIMARY KEY (id);
ALTER TABLE public.cache ADD CONSTRAINT cache_pkey PRIMARY KEY (key);
ALTER TABLE public.cache_locks ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);
ALTER TABLE public.cash_reconciliations ADD CONSTRAINT cash_reconciliations_cashier_id_business_date_unique UNIQUE (cashier_id, business_date);
ALTER TABLE public.cash_reconciliations ADD CONSTRAINT cash_reconciliations_pkey PRIMARY KEY (id);
ALTER TABLE public.certificate_events ADD CONSTRAINT certificate_events_pkey PRIMARY KEY (id);
ALTER TABLE public.charge_adjustments ADD CONSTRAINT charge_adjustments_pkey PRIMARY KEY (id);
ALTER TABLE public.charges ADD CONSTRAINT charges_course_enrollment_id_unique UNIQUE (course_enrollment_id);
ALTER TABLE public.charges ADD CONSTRAINT charges_enrollment_id_unique UNIQUE (enrollment_id);
ALTER TABLE public.charges ADD CONSTRAINT charges_pkey PRIMARY KEY (id);
ALTER TABLE public.class_gradebooks ADD CONSTRAINT class_gradebooks_pkey PRIMARY KEY (id);
ALTER TABLE public.class_gradebooks ADD CONSTRAINT unique_class_period UNIQUE (academic_term_id, section_id, subject_id, grading_period);
ALTER TABLE public.class_schedules ADD CONSTRAINT class_schedules_pkey PRIMARY KEY (id);
ALTER TABLE public.course_enrollments ADD CONSTRAINT course_enrollments_pkey PRIMARY KEY (id);
ALTER TABLE public.courses ADD CONSTRAINT courses_code_unique UNIQUE (code);
ALTER TABLE public.courses ADD CONSTRAINT courses_pkey PRIMARY KEY (id);
ALTER TABLE public.documents ADD CONSTRAINT documents_pkey PRIMARY KEY (id);
ALTER TABLE public.driving_assessments ADD CONSTRAINT driving_assessments_corrects_id_unique UNIQUE (corrects_id);
ALTER TABLE public.driving_assessments ADD CONSTRAINT driving_assessments_pkey PRIMARY KEY (id);
ALTER TABLE public.driving_certificates ADD CONSTRAINT driving_certificates_number_unique UNIQUE (number);
ALTER TABLE public.driving_certificates ADD CONSTRAINT driving_certificates_pkey PRIMARY KEY (id);
ALTER TABLE public.enrollment_fee_reviews ADD CONSTRAINT enrollment_fee_reviews_pkey PRIMARY KEY (enrollment_id);
ALTER TABLE public.enrollments ADD CONSTRAINT enrollments_pkey PRIMARY KEY (id);
ALTER TABLE public.enrollments ADD CONSTRAINT enrollments_student_id_academic_term_id_unique UNIQUE (student_id, academic_term_id);
ALTER TABLE public.final_grade_revisions ADD CONSTRAINT final_grade_revisions_pkey PRIMARY KEY (id);
ALTER TABLE public.final_grade_revisions ADD CONSTRAINT unique_final_evidence UNIQUE (first_revision_id, second_revision_id, third_revision_id);
ALTER TABLE public.financial_migration_totals ADD CONSTRAINT financial_migration_totals_pkey PRIMARY KEY (department);
ALTER TABLE public.financial_requests ADD CONSTRAINT financial_requests_pkey PRIMARY KEY (id);
ALTER TABLE public.grade_corrections ADD CONSTRAINT grade_corrections_pkey PRIMARY KEY (id);
ALTER TABLE public.grades ADD CONSTRAINT grades_enrollment_id_subject_id_period_unique UNIQUE (enrollment_id, subject_id, period);
ALTER TABLE public.grades ADD CONSTRAINT grades_pkey PRIMARY KEY (id);
ALTER TABLE public.grading_classifications ADD CONSTRAINT grading_classifications_grading_policy_id_code_unique UNIQUE (grading_policy_id, code);
ALTER TABLE public.grading_classifications ADD CONSTRAINT grading_classifications_pkey PRIMARY KEY (id);
ALTER TABLE public.grading_component_weights ADD CONSTRAINT grading_component_weights_pkey PRIMARY KEY (id);
ALTER TABLE public.grading_component_weights ADD CONSTRAINT unique_grading_weight UNIQUE (grading_classification_id, component);
ALTER TABLE public.grading_policies ADD CONSTRAINT grading_policies_pkey PRIMARY KEY (id);
ALTER TABLE public.grading_policies ADD CONSTRAINT grading_policies_version_unique UNIQUE (version);
ALTER TABLE public.grading_transmutations ADD CONSTRAINT grading_transmutations_grading_policy_id_grade_unique UNIQUE (grading_policy_id, grade);
ALTER TABLE public.grading_transmutations ADD CONSTRAINT grading_transmutations_pkey PRIMARY KEY (id);
ALTER TABLE public.instructors ADD CONSTRAINT instructors_pkey PRIMARY KEY (id);
ALTER TABLE public.learner_notices ADD CONSTRAINT learner_notices_pkey PRIMARY KEY (id);
ALTER TABLE public.migrations ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);
ALTER TABLE public.payment_allocations ADD CONSTRAINT payment_allocations_event_id_charge_id_unique UNIQUE (event_id, charge_id);
ALTER TABLE public.payment_allocations ADD CONSTRAINT payment_allocations_pkey PRIMARY KEY (id);
ALTER TABLE public.payment_events ADD CONSTRAINT payment_events_pkey PRIMARY KEY (id);
ALTER TABLE public.payment_events ADD CONSTRAINT payment_events_request_key_unique UNIQUE (request_key);
ALTER TABLE public.payments ADD CONSTRAINT payments_or_number_unique UNIQUE (or_number);
ALTER TABLE public.payments ADD CONSTRAINT payments_pkey PRIMARY KEY (id);
ALTER TABLE public.permission_role ADD CONSTRAINT permission_role_pkey PRIMARY KEY (role_id, permission_id);
ALTER TABLE public.permissions ADD CONSTRAINT permissions_name_unique UNIQUE (name);
ALTER TABLE public.permissions ADD CONSTRAINT permissions_pkey PRIMARY KEY (id);
ALTER TABLE public.persons ADD CONSTRAINT persons_pkey PRIMARY KEY (id);
ALTER TABLE public.receipt_counter ADD CONSTRAINT receipt_counter_pkey PRIMARY KEY (id);
ALTER TABLE public.record_corrections ADD CONSTRAINT record_corrections_pkey PRIMARY KEY (id);
ALTER TABLE public.role_user ADD CONSTRAINT role_user_pkey PRIMARY KEY (user_id, role_id);
ALTER TABLE public.roles ADD CONSTRAINT roles_name_unique UNIQUE (name);
ALTER TABLE public.roles ADD CONSTRAINT roles_pkey PRIMARY KEY (id);
ALTER TABLE public.rooms ADD CONSTRAINT rooms_code_unique UNIQUE (code);
ALTER TABLE public.rooms ADD CONSTRAINT rooms_pkey PRIMARY KEY (id);
ALTER TABLE public.rooms ADD CONSTRAINT rooms_status_check CHECK (status IN ('available','unavailable'));
ALTER TABLE public.schedule_notices ADD CONSTRAINT schedule_notices_pkey PRIMARY KEY (id);
ALTER TABLE public.sections ADD CONSTRAINT sections_pkey PRIMARY KEY (id);
ALTER TABLE public.sessions ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);
ALTER TABLE public.shared_profiles ADD CONSTRAINT shared_profiles_pkey PRIMARY KEY (id);
ALTER TABLE public.shared_profiles ADD CONSTRAINT shared_profiles_student_id_unique UNIQUE (student_id);
ALTER TABLE public.shared_profiles ADD CONSTRAINT shared_profiles_trainee_id_unique UNIQUE (trainee_id);
ALTER TABLE public.student_attendances ADD CONSTRAINT attendance_unique UNIQUE (enrollment_id, class_schedule_id, date);
ALTER TABLE public.student_attendances ADD CONSTRAINT student_attendances_pkey PRIMARY KEY (id);
ALTER TABLE public.students ADD CONSTRAINT students_lrn_unique UNIQUE (lrn);
ALTER TABLE public.students ADD CONSTRAINT students_person_id_unique UNIQUE (person_id);
ALTER TABLE public.students ADD CONSTRAINT students_pkey PRIMARY KEY (id);
ALTER TABLE public.subjects ADD CONSTRAINT subjects_code_unique UNIQUE (code);
ALTER TABLE public.subjects ADD CONSTRAINT subjects_pkey PRIMARY KEY (id);
ALTER TABLE public.tdc_batches ADD CONSTRAINT tdc_batches_code_unique UNIQUE (code);
ALTER TABLE public.tdc_batches ADD CONSTRAINT tdc_batches_pkey PRIMARY KEY (id);
ALTER TABLE public.tdc_lectures ADD CONSTRAINT tdc_lectures_pkey PRIMARY KEY (id);
ALTER TABLE public.tdc_memberships ADD CONSTRAINT tdc_memberships_batch_id_course_enrollment_id_unique UNIQUE (batch_id, course_enrollment_id);
ALTER TABLE public.tdc_memberships ADD CONSTRAINT tdc_memberships_pkey PRIMARY KEY (id);
ALTER TABLE public.teachers ADD CONSTRAINT teachers_pkey PRIMARY KEY (user_id);
ALTER TABLE public.term_grade_revisions ADD CONSTRAINT term_grade_revisions_pkey PRIMARY KEY (id);
ALTER TABLE public.term_grade_revisions ADD CONSTRAINT unique_grade_revision UNIQUE (class_gradebook_id, enrollment_id, revision);
ALTER TABLE public.trainees ADD CONSTRAINT trainees_person_id_unique UNIQUE (person_id);
ALTER TABLE public.trainees ADD CONSTRAINT trainees_pkey PRIMARY KEY (id);
ALTER TABLE public.training_sessions ADD CONSTRAINT one_attendee_per_lecture UNIQUE (lecture_id, course_enrollment_id);
ALTER TABLE public.training_sessions ADD CONSTRAINT training_sessions_pkey PRIMARY KEY (id);
ALTER TABLE public.users ADD CONSTRAINT users_email_unique UNIQUE (email);
ALTER TABLE public.users ADD CONSTRAINT users_google_id_unique UNIQUE (google_id);
ALTER TABLE public.users ADD CONSTRAINT users_pkey PRIMARY KEY (id);
ALTER TABLE public.vehicles ADD CONSTRAINT vehicles_pkey PRIMARY KEY (id);
ALTER TABLE public.vehicles ADD CONSTRAINT vehicles_plate_no_unique UNIQUE (plate_no);
ALTER TABLE public.announcements ADD CONSTRAINT announcements_created_by_foreign FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.assessment_activities ADD CONSTRAINT assessment_activities_class_gradebook_id_foreign FOREIGN KEY (class_gradebook_id) REFERENCES class_gradebooks(id);
ALTER TABLE public.assessment_scores ADD CONSTRAINT assessment_scores_assessment_activity_id_foreign FOREIGN KEY (assessment_activity_id) REFERENCES assessment_activities(id);
ALTER TABLE public.assessment_scores ADD CONSTRAINT assessment_scores_enrollment_id_foreign FOREIGN KEY (enrollment_id) REFERENCES enrollments(id);
ALTER TABLE public.attendance_monthly_remarks ADD CONSTRAINT attendance_monthly_remarks_class_schedule_id_foreign FOREIGN KEY (class_schedule_id) REFERENCES class_schedules(id) ON DELETE CASCADE;
ALTER TABLE public.attendance_monthly_remarks ADD CONSTRAINT attendance_monthly_remarks_enrollment_id_foreign FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE;
ALTER TABLE public.cash_reconciliations ADD CONSTRAINT cash_reconciliations_cashier_id_foreign FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE public.certificate_events ADD CONSTRAINT certificate_events_certificate_id_foreign FOREIGN KEY (certificate_id) REFERENCES driving_certificates(id);
ALTER TABLE public.certificate_events ADD CONSTRAINT certificate_events_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id);
ALTER TABLE public.charge_adjustments ADD CONSTRAINT charge_adjustments_charge_id_foreign FOREIGN KEY (charge_id) REFERENCES charges(id) ON DELETE RESTRICT;
ALTER TABLE public.charge_adjustments ADD CONSTRAINT charge_adjustments_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id);
ALTER TABLE public.charges ADD CONSTRAINT charges_course_enrollment_id_foreign FOREIGN KEY (course_enrollment_id) REFERENCES course_enrollments(id) ON DELETE RESTRICT;
ALTER TABLE public.charges ADD CONSTRAINT charges_enrollment_id_foreign FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE SET NULL;
ALTER TABLE public.class_gradebooks ADD CONSTRAINT class_gradebooks_academic_term_id_foreign FOREIGN KEY (academic_term_id) REFERENCES academic_terms(id);
ALTER TABLE public.class_gradebooks ADD CONSTRAINT class_gradebooks_grading_policy_id_foreign FOREIGN KEY (grading_policy_id) REFERENCES grading_policies(id);
ALTER TABLE public.class_gradebooks ADD CONSTRAINT class_gradebooks_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES users(id);
ALTER TABLE public.class_gradebooks ADD CONSTRAINT class_gradebooks_section_id_foreign FOREIGN KEY (section_id) REFERENCES sections(id);
ALTER TABLE public.class_gradebooks ADD CONSTRAINT class_gradebooks_subject_id_foreign FOREIGN KEY (subject_id) REFERENCES subjects(id);
ALTER TABLE public.class_gradebooks ADD CONSTRAINT class_gradebooks_submitted_by_foreign FOREIGN KEY (submitted_by) REFERENCES users(id);
ALTER TABLE public.class_schedules ADD CONSTRAINT class_schedules_academic_term_id_foreign FOREIGN KEY (academic_term_id) REFERENCES academic_terms(id) ON DELETE RESTRICT;
ALTER TABLE public.class_schedules ADD CONSTRAINT class_schedules_room_id_foreign FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT;
ALTER TABLE public.class_schedules ADD CONSTRAINT class_schedules_section_id_foreign FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE;
ALTER TABLE public.class_schedules ADD CONSTRAINT class_schedules_subject_id_foreign FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT;
ALTER TABLE public.class_schedules ADD CONSTRAINT class_schedules_teacher_id_foreign FOREIGN KEY (teacher_id) REFERENCES teachers(user_id) ON DELETE RESTRICT;
ALTER TABLE public.course_enrollments ADD CONSTRAINT course_enrollments_course_id_foreign FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT;
ALTER TABLE public.course_enrollments ADD CONSTRAINT course_enrollments_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.course_enrollments ADD CONSTRAINT course_enrollments_trainee_id_foreign FOREIGN KEY (trainee_id) REFERENCES trainees(id) ON DELETE CASCADE;
ALTER TABLE public.documents ADD CONSTRAINT documents_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.documents ADD CONSTRAINT documents_uploaded_by_foreign FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.driving_assessments ADD CONSTRAINT driving_assessments_corrects_id_foreign FOREIGN KEY (corrects_id) REFERENCES driving_assessments(id);
ALTER TABLE public.driving_assessments ADD CONSTRAINT driving_assessments_course_enrollment_id_foreign FOREIGN KEY (course_enrollment_id) REFERENCES course_enrollments(id);
ALTER TABLE public.driving_assessments ADD CONSTRAINT driving_assessments_recorded_by_foreign FOREIGN KEY (recorded_by) REFERENCES users(id);
ALTER TABLE public.driving_certificates ADD CONSTRAINT driving_certificates_assessment_id_foreign FOREIGN KEY (assessment_id) REFERENCES driving_assessments(id);
ALTER TABLE public.driving_certificates ADD CONSTRAINT driving_certificates_course_enrollment_id_foreign FOREIGN KEY (course_enrollment_id) REFERENCES course_enrollments(id);
ALTER TABLE public.driving_certificates ADD CONSTRAINT driving_certificates_issued_by_foreign FOREIGN KEY (issued_by) REFERENCES users(id);
ALTER TABLE public.enrollments ADD CONSTRAINT enrollments_academic_term_id_foreign FOREIGN KEY (academic_term_id) REFERENCES academic_terms(id) ON DELETE RESTRICT;
ALTER TABLE public.enrollments ADD CONSTRAINT enrollments_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.enrollments ADD CONSTRAINT enrollments_section_id_foreign FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE RESTRICT;
ALTER TABLE public.enrollments ADD CONSTRAINT enrollments_student_id_foreign FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE;
ALTER TABLE public.final_grade_revisions ADD CONSTRAINT final_grade_revisions_first_revision_id_foreign FOREIGN KEY (first_revision_id) REFERENCES term_grade_revisions(id);
ALTER TABLE public.final_grade_revisions ADD CONSTRAINT final_grade_revisions_second_revision_id_foreign FOREIGN KEY (second_revision_id) REFERENCES term_grade_revisions(id);
ALTER TABLE public.final_grade_revisions ADD CONSTRAINT final_grade_revisions_third_revision_id_foreign FOREIGN KEY (third_revision_id) REFERENCES term_grade_revisions(id);
ALTER TABLE public.financial_requests ADD CONSTRAINT financial_requests_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE public.financial_requests ADD CONSTRAINT financial_requests_charge_id_foreign FOREIGN KEY (charge_id) REFERENCES charges(id) ON DELETE RESTRICT;
ALTER TABLE public.financial_requests ADD CONSTRAINT financial_requests_payment_id_foreign FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT;
ALTER TABLE public.financial_requests ADD CONSTRAINT financial_requests_requested_by_foreign FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE public.financial_requests ADD CONSTRAINT financial_requests_student_id_foreign FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT;
ALTER TABLE public.financial_requests ADD CONSTRAINT financial_requests_trainee_id_foreign FOREIGN KEY (trainee_id) REFERENCES trainees(id) ON DELETE RESTRICT;
ALTER TABLE public.grade_corrections ADD CONSTRAINT grade_corrections_assessment_score_id_foreign FOREIGN KEY (assessment_score_id) REFERENCES assessment_scores(id);
ALTER TABLE public.grade_corrections ADD CONSTRAINT grade_corrections_requested_by_foreign FOREIGN KEY (requested_by) REFERENCES users(id);
ALTER TABLE public.grade_corrections ADD CONSTRAINT grade_corrections_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES users(id);
ALTER TABLE public.grades ADD CONSTRAINT grades_enrollment_id_foreign FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE;
ALTER TABLE public.grades ADD CONSTRAINT grades_subject_id_foreign FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE;
ALTER TABLE public.grading_classifications ADD CONSTRAINT grading_classifications_grading_policy_id_foreign FOREIGN KEY (grading_policy_id) REFERENCES grading_policies(id);
ALTER TABLE public.grading_component_weights ADD CONSTRAINT grading_component_weights_grading_classification_id_foreign FOREIGN KEY (grading_classification_id) REFERENCES grading_classifications(id);
ALTER TABLE public.grading_transmutations ADD CONSTRAINT grading_transmutations_grading_policy_id_foreign FOREIGN KEY (grading_policy_id) REFERENCES grading_policies(id);
ALTER TABLE public.instructors ADD CONSTRAINT instructors_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.learner_notices ADD CONSTRAINT learner_notices_recipient_id_foreign FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE;
ALTER TABLE public.learner_notices ADD CONSTRAINT learner_notices_sender_id_foreign FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.payment_allocations ADD CONSTRAINT payment_allocations_charge_id_foreign FOREIGN KEY (charge_id) REFERENCES charges(id) ON DELETE RESTRICT;
ALTER TABLE public.payment_allocations ADD CONSTRAINT payment_allocations_event_id_foreign FOREIGN KEY (event_id) REFERENCES payment_events(id) ON DELETE RESTRICT;
ALTER TABLE public.payment_allocations ADD CONSTRAINT payment_allocations_payment_id_foreign FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT;
ALTER TABLE public.payment_events ADD CONSTRAINT payment_events_cashier_id_foreign FOREIGN KEY (cashier_id) REFERENCES users(id);
ALTER TABLE public.payment_events ADD CONSTRAINT payment_events_payment_id_foreign FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT;
ALTER TABLE public.payment_events ADD CONSTRAINT payment_events_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id);
ALTER TABLE public.payments ADD CONSTRAINT payments_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE public.payments ADD CONSTRAINT payments_received_by_foreign FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.payments ADD CONSTRAINT payments_requested_by_foreign FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE public.permission_role ADD CONSTRAINT permission_role_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES permissions(id);
ALTER TABLE public.permission_role ADD CONSTRAINT permission_role_role_id_foreign FOREIGN KEY (role_id) REFERENCES roles(id);
ALTER TABLE public.record_corrections ADD CONSTRAINT record_corrections_requested_by_foreign FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE public.record_corrections ADD CONSTRAINT record_corrections_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE public.role_user ADD CONSTRAINT role_user_role_id_foreign FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT;
ALTER TABLE public.role_user ADD CONSTRAINT role_user_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
ALTER TABLE public.schedule_notices ADD CONSTRAINT schedule_notices_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
ALTER TABLE public.sections ADD CONSTRAINT sections_adviser_id_foreign FOREIGN KEY (adviser_id) REFERENCES teachers(user_id) ON DELETE RESTRICT;
ALTER TABLE public.sections ADD CONSTRAINT sections_room_id_foreign FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT;
ALTER TABLE public.shared_profiles ADD CONSTRAINT shared_profiles_linked_by_foreign FOREIGN KEY (linked_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.shared_profiles ADD CONSTRAINT shared_profiles_student_id_foreign FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE;
ALTER TABLE public.shared_profiles ADD CONSTRAINT shared_profiles_trainee_id_foreign FOREIGN KEY (trainee_id) REFERENCES trainees(id) ON DELETE CASCADE;
ALTER TABLE public.student_attendances ADD CONSTRAINT student_attendances_attendance_verified_by_foreign FOREIGN KEY (attendance_verified_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.student_attendances ADD CONSTRAINT student_attendances_class_schedule_id_foreign FOREIGN KEY (class_schedule_id) REFERENCES class_schedules(id) ON DELETE CASCADE;
ALTER TABLE public.student_attendances ADD CONSTRAINT student_attendances_enrollment_id_foreign FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE;
ALTER TABLE public.students ADD CONSTRAINT students_person_id_foreign FOREIGN KEY (person_id) REFERENCES persons(id) ON DELETE RESTRICT;
ALTER TABLE public.students ADD CONSTRAINT students_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.tdc_batches ADD CONSTRAINT tdc_batches_course_id_foreign FOREIGN KEY (course_id) REFERENCES courses(id);
ALTER TABLE public.tdc_batches ADD CONSTRAINT tdc_batches_instructor_id_foreign FOREIGN KEY (instructor_id) REFERENCES instructors(id);
ALTER TABLE public.tdc_lectures ADD CONSTRAINT tdc_lectures_batch_id_foreign FOREIGN KEY (batch_id) REFERENCES tdc_batches(id);
ALTER TABLE public.tdc_lectures ADD CONSTRAINT tdc_lectures_room_id_foreign FOREIGN KEY (room_id) REFERENCES rooms(id);
ALTER TABLE public.tdc_memberships ADD CONSTRAINT tdc_memberships_batch_id_foreign FOREIGN KEY (batch_id) REFERENCES tdc_batches(id);
ALTER TABLE public.tdc_memberships ADD CONSTRAINT tdc_memberships_course_enrollment_id_foreign FOREIGN KEY (course_enrollment_id) REFERENCES course_enrollments(id);
ALTER TABLE public.teachers ADD CONSTRAINT teachers_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT;
ALTER TABLE public.term_grade_revisions ADD CONSTRAINT term_grade_revisions_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES users(id);
ALTER TABLE public.term_grade_revisions ADD CONSTRAINT term_grade_revisions_class_gradebook_id_foreign FOREIGN KEY (class_gradebook_id) REFERENCES class_gradebooks(id);
ALTER TABLE public.term_grade_revisions ADD CONSTRAINT term_grade_revisions_enrollment_id_foreign FOREIGN KEY (enrollment_id) REFERENCES enrollments(id);
ALTER TABLE public.trainees ADD CONSTRAINT trainees_person_id_foreign FOREIGN KEY (person_id) REFERENCES persons(id) ON DELETE RESTRICT;
ALTER TABLE public.trainees ADD CONSTRAINT trainees_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.training_sessions ADD CONSTRAINT training_sessions_attendance_verified_by_foreign FOREIGN KEY (attendance_verified_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE public.training_sessions ADD CONSTRAINT training_sessions_course_enrollment_id_foreign FOREIGN KEY (course_enrollment_id) REFERENCES course_enrollments(id) ON DELETE CASCADE;
ALTER TABLE public.training_sessions ADD CONSTRAINT training_sessions_instructor_id_foreign FOREIGN KEY (instructor_id) REFERENCES instructors(id) ON DELETE RESTRICT;
ALTER TABLE public.training_sessions ADD CONSTRAINT training_sessions_lecture_id_foreign FOREIGN KEY (lecture_id) REFERENCES tdc_lectures(id);
ALTER TABLE public.training_sessions ADD CONSTRAINT training_sessions_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL;
CREATE INDEX audit_logs_action_index ON public.audit_logs USING btree (action);
CREATE INDEX audit_logs_created_at_index ON public.audit_logs USING btree (created_at);
CREATE INDEX audit_logs_module_index ON public.audit_logs USING btree (module);
CREATE INDEX audit_logs_user_id_index ON public.audit_logs USING btree (user_id);
CREATE INDEX charges_payable_type_payable_id_index ON public.charges USING btree (payable_type, payable_id);
CREATE INDEX course_enrollments_review_status_index ON public.course_enrollments USING btree (review_status);
CREATE INDEX documents_documentable_type_documentable_id_index ON public.documents USING btree (documentable_type, documentable_id);
CREATE INDEX documents_review_status_index ON public.documents USING btree (review_status);
CREATE INDEX enrollments_review_status_index ON public.enrollments USING btree (review_status);
CREATE INDEX learner_notices_recipient_id_id_index ON public.learner_notices USING btree (recipient_id, id);
CREATE INDEX learner_notices_sender_id_id_index ON public.learner_notices USING btree (sender_id, id);
CREATE INDEX payments_payable_type_payable_id_index ON public.payments USING btree (payable_type, payable_id);
CREATE INDEX payments_received_by_paid_at_index ON public.payments USING btree (received_by, paid_at);
CREATE INDEX persons_last_name_first_name_index ON public.persons USING btree (last_name, first_name);
CREATE INDEX record_corrections_learner_type_learner_id_index ON public.record_corrections USING btree (learner_type, learner_id);
CREATE INDEX record_corrections_status_index ON public.record_corrections USING btree (status);
CREATE INDEX schedule_day_room_term ON public.class_schedules USING btree (day, room_id, academic_term_id);
CREATE INDEX schedule_day_section_term ON public.class_schedules USING btree (day, section_id, academic_term_id);
CREATE INDEX schedule_day_teacher_term ON public.class_schedules USING btree (day, teacher_id, academic_term_id);
CREATE INDEX schedule_notices_user_id_id_index ON public.schedule_notices USING btree (user_id, id);
CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);
CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);
CREATE INDEX tdc_lectures_room_id_session_date_index ON public.tdc_lectures USING btree (room_id, session_date);
CREATE OR REPLACE FUNCTION public.dctr_log_certificate_events()
 RETURNS trigger
 LANGUAGE plpgsql
 SET search_path TO 'pg_catalog'
AS $function$ BEGIN
                    INSERT INTO public.audit_logs(user_id,module,action,record_type,record_id,changes,created_at)
                    VALUES (NEW.user_id,'driving',NEW.action,'certificate_events',NEW.id::text,json_build_object('certificate_id', NEW.certificate_id, 'before', (SELECT CASE WHEN NEW.action='void' THEN status ELSE ltms_status END FROM public.driving_certificates WHERE id=NEW.certificate_id), 'after', NEW.action),CURRENT_TIMESTAMP);
                    RETURN NEW;
                END $function$
;
CREATE OR REPLACE FUNCTION public.dctr_log_charge_adjustments()
 RETURNS trigger
 LANGUAGE plpgsql
 SET search_path TO 'pg_catalog'
AS $function$ BEGIN
                    INSERT INTO public.audit_logs(user_id,module,action,record_type,record_id,changes,created_at)
                    VALUES (NEW.user_id,'finance','charge.adjusted','charge_adjustments',NEW.id::text,json_build_object('charge_id', NEW.charge_id, 'before', NEW.before_centavos, 'after', NEW.after_centavos),CURRENT_TIMESTAMP);
                    RETURN NEW;
                END $function$
;
CREATE OR REPLACE FUNCTION public.dctr_log_driving_assessments()
 RETURNS trigger
 LANGUAGE plpgsql
 SET search_path TO 'pg_catalog'
AS $function$ BEGIN
                    INSERT INTO public.audit_logs(user_id,module,action,record_type,record_id,changes,created_at)
                    VALUES (NEW.recorded_by,'driving',CASE WHEN NEW.corrects_id IS NULL THEN 'assessment.recorded' ELSE 'assessment.corrected' END,'driving_assessments',NEW.id::text,json_build_object('corrects_id', NEW.corrects_id),CURRENT_TIMESTAMP);
                    RETURN NEW;
                END $function$
;
CREATE OR REPLACE FUNCTION public.dctr_log_driving_certificates()
 RETURNS trigger
 LANGUAGE plpgsql
 SET search_path TO 'pg_catalog'
AS $function$ BEGIN
                    INSERT INTO public.audit_logs(user_id,module,action,record_type,record_id,changes,created_at)
                    VALUES (NEW.issued_by,'driving','certificate.issued','driving_certificates',NEW.id::text,json_build_object('enrollment_id', NEW.course_enrollment_id),CURRENT_TIMESTAMP);
                    RETURN NEW;
                END $function$
;
CREATE OR REPLACE FUNCTION public.dctr_log_payment_events()
 RETURNS trigger
 LANGUAGE plpgsql
 SET search_path TO 'pg_catalog'
AS $function$ BEGIN
                    INSERT INTO public.audit_logs(user_id,module,action,record_type,record_id,changes,created_at)
                    VALUES (NEW.user_id,'finance',NEW.kind,'payment_events',NEW.id::text,json_build_object('payment_id', NEW.payment_id),CURRENT_TIMESTAMP);
                    RETURN NEW;
                END $function$
;
CREATE OR REPLACE FUNCTION public.dctr_log_shared_profiles()
 RETURNS trigger
 LANGUAGE plpgsql
 SET search_path TO 'pg_catalog'
AS $function$ BEGIN
                    INSERT INTO public.audit_logs(user_id,module,action,record_type,record_id,changes,created_at)
                    VALUES (NEW.linked_by,'identity','profiles.matched','shared_profiles',NEW.id::text,json_build_object('student_id', NEW.student_id, 'trainee_id', NEW.trainee_id),CURRENT_TIMESTAMP);
                    RETURN NEW;
                END $function$
;
CREATE OR REPLACE FUNCTION public.dctr_reject_mutation()
 RETURNS trigger
 LANGUAGE plpgsql
 SET search_path TO 'pg_catalog'
AS $function$
BEGIN
    RAISE EXCEPTION 'Record is immutable: % on %', TG_OP, TG_TABLE_NAME USING ERRCODE = '23514';
END $function$
;
CREATE OR REPLACE FUNCTION public.reject_or_change()
 RETURNS trigger
 LANGUAGE plpgsql
 SET search_path TO 'pg_catalog'
AS $function$BEGIN RAISE EXCEPTION 'Issued receipt numbers are immutable'; END;$function$
;
CREATE TRIGGER audit_no_delete BEFORE DELETE ON public.audit_logs FOR EACH ROW EXECUTE FUNCTION dctr_reject_mutation();
CREATE TRIGGER audit_no_update BEFORE UPDATE ON public.audit_logs FOR EACH ROW EXECUTE FUNCTION dctr_reject_mutation();
CREATE TRIGGER log_certificate_events AFTER INSERT ON public.certificate_events FOR EACH ROW EXECUTE FUNCTION dctr_log_certificate_events();
CREATE TRIGGER log_charge_adjustments AFTER INSERT ON public.charge_adjustments FOR EACH ROW EXECUTE FUNCTION dctr_log_charge_adjustments();
CREATE TRIGGER log_driving_assessments AFTER INSERT ON public.driving_assessments FOR EACH ROW EXECUTE FUNCTION dctr_log_driving_assessments();
CREATE TRIGGER log_driving_certificates AFTER INSERT ON public.driving_certificates FOR EACH ROW EXECUTE FUNCTION dctr_log_driving_certificates();
CREATE TRIGGER log_payment_events AFTER INSERT ON public.payment_events FOR EACH ROW EXECUTE FUNCTION dctr_log_payment_events();
CREATE TRIGGER log_shared_profiles AFTER INSERT ON public.shared_profiles FOR EACH ROW EXECUTE FUNCTION dctr_log_shared_profiles();
CREATE TRIGGER preserve_payment BEFORE DELETE ON public.payments FOR EACH ROW EXECUTE FUNCTION dctr_reject_mutation();
CREATE TRIGGER protect_payment_or BEFORE UPDATE OF or_number ON public.payments FOR EACH ROW WHEN (((old.or_number)::text IS DISTINCT FROM (new.or_number)::text)) EXECUTE FUNCTION reject_or_change();
ALTER TABLE public.academic_terms ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.academic_terms FROM PUBLIC, anon, authenticated;
ALTER TABLE public.announcements ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.announcements FROM PUBLIC, anon, authenticated;
ALTER TABLE public.assessment_activities ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.assessment_activities FROM PUBLIC, anon, authenticated;
ALTER TABLE public.assessment_scores ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.assessment_scores FROM PUBLIC, anon, authenticated;
ALTER TABLE public.attendance_monthly_remarks ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.attendance_monthly_remarks FROM PUBLIC, anon, authenticated;
ALTER TABLE public.audit_logs ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.audit_logs FROM PUBLIC, anon, authenticated;
ALTER TABLE public.cache ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.cache FROM PUBLIC, anon, authenticated;
ALTER TABLE public.cache_locks ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.cache_locks FROM PUBLIC, anon, authenticated;
ALTER TABLE public.cash_reconciliations ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.cash_reconciliations FROM PUBLIC, anon, authenticated;
ALTER TABLE public.certificate_events ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.certificate_events FROM PUBLIC, anon, authenticated;
ALTER TABLE public.charge_adjustments ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.charge_adjustments FROM PUBLIC, anon, authenticated;
ALTER TABLE public.charges ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.charges FROM PUBLIC, anon, authenticated;
ALTER TABLE public.class_gradebooks ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.class_gradebooks FROM PUBLIC, anon, authenticated;
ALTER TABLE public.class_schedules ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.class_schedules FROM PUBLIC, anon, authenticated;
ALTER TABLE public.course_enrollments ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.course_enrollments FROM PUBLIC, anon, authenticated;
ALTER TABLE public.courses ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.courses FROM PUBLIC, anon, authenticated;
ALTER TABLE public.documents ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.documents FROM PUBLIC, anon, authenticated;
ALTER TABLE public.driving_assessments ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.driving_assessments FROM PUBLIC, anon, authenticated;
ALTER TABLE public.driving_certificates ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.driving_certificates FROM PUBLIC, anon, authenticated;
ALTER TABLE public.enrollment_fee_reviews ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.enrollment_fee_reviews FROM PUBLIC, anon, authenticated;
ALTER TABLE public.enrollments ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.enrollments FROM PUBLIC, anon, authenticated;
ALTER TABLE public.final_grade_revisions ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.final_grade_revisions FROM PUBLIC, anon, authenticated;
ALTER TABLE public.financial_migration_totals ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.financial_migration_totals FROM PUBLIC, anon, authenticated;
ALTER TABLE public.financial_requests ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.financial_requests FROM PUBLIC, anon, authenticated;
ALTER TABLE public.grade_corrections ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.grade_corrections FROM PUBLIC, anon, authenticated;
ALTER TABLE public.grades ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.grades FROM PUBLIC, anon, authenticated;
ALTER TABLE public.grading_classifications ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.grading_classifications FROM PUBLIC, anon, authenticated;
ALTER TABLE public.grading_component_weights ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.grading_component_weights FROM PUBLIC, anon, authenticated;
ALTER TABLE public.grading_policies ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.grading_policies FROM PUBLIC, anon, authenticated;
ALTER TABLE public.grading_transmutations ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.grading_transmutations FROM PUBLIC, anon, authenticated;
ALTER TABLE public.instructors ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.instructors FROM PUBLIC, anon, authenticated;
ALTER TABLE public.learner_notices ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.learner_notices FROM PUBLIC, anon, authenticated;
ALTER TABLE public.migrations ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.migrations FROM PUBLIC, anon, authenticated;
ALTER TABLE public.payment_allocations ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.payment_allocations FROM PUBLIC, anon, authenticated;
ALTER TABLE public.payment_events ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.payment_events FROM PUBLIC, anon, authenticated;
ALTER TABLE public.payments ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.payments FROM PUBLIC, anon, authenticated;
ALTER TABLE public.permission_role ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.permission_role FROM PUBLIC, anon, authenticated;
ALTER TABLE public.permissions ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.permissions FROM PUBLIC, anon, authenticated;
ALTER TABLE public.persons ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.persons FROM PUBLIC, anon, authenticated;
ALTER TABLE public.receipt_counter ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.receipt_counter FROM PUBLIC, anon, authenticated;
ALTER TABLE public.record_corrections ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.record_corrections FROM PUBLIC, anon, authenticated;
ALTER TABLE public.role_user ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.role_user FROM PUBLIC, anon, authenticated;
ALTER TABLE public.roles ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.roles FROM PUBLIC, anon, authenticated;
ALTER TABLE public.rooms ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.rooms FROM PUBLIC, anon, authenticated;
ALTER TABLE public.schedule_notices ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.schedule_notices FROM PUBLIC, anon, authenticated;
ALTER TABLE public.sections ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.sections FROM PUBLIC, anon, authenticated;
ALTER TABLE public.sessions ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.sessions FROM PUBLIC, anon, authenticated;
ALTER TABLE public.shared_profiles ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.shared_profiles FROM PUBLIC, anon, authenticated;
ALTER TABLE public.student_attendances ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.student_attendances FROM PUBLIC, anon, authenticated;
ALTER TABLE public.students ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.students FROM PUBLIC, anon, authenticated;
ALTER TABLE public.subjects ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.subjects FROM PUBLIC, anon, authenticated;
ALTER TABLE public.tdc_batches ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.tdc_batches FROM PUBLIC, anon, authenticated;
ALTER TABLE public.tdc_lectures ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.tdc_lectures FROM PUBLIC, anon, authenticated;
ALTER TABLE public.tdc_memberships ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.tdc_memberships FROM PUBLIC, anon, authenticated;
ALTER TABLE public.teachers ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.teachers FROM PUBLIC, anon, authenticated;
ALTER TABLE public.term_grade_revisions ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.term_grade_revisions FROM PUBLIC, anon, authenticated;
ALTER TABLE public.trainees ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.trainees FROM PUBLIC, anon, authenticated;
ALTER TABLE public.training_sessions ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.training_sessions FROM PUBLIC, anon, authenticated;
ALTER TABLE public.users ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.users FROM PUBLIC, anon, authenticated;
ALTER TABLE public.vehicles ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON public.vehicles FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.academic_terms_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.announcements_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.assessment_activities_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.assessment_scores_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.audit_logs_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.cash_reconciliations_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.certificate_events_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.charge_adjustments_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.charges_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.class_gradebooks_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.class_schedules_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.course_enrollments_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.courses_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.documents_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.driving_assessments_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.driving_certificates_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.enrollments_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.final_grade_revisions_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.financial_requests_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.grade_corrections_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.grades_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.grading_classifications_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.grading_component_weights_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.grading_policies_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.grading_transmutations_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.instructors_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.learner_notices_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.migrations_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.payment_allocations_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.payment_events_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.payments_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.permissions_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.persons_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.receipt_counter_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.record_corrections_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.roles_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.rooms_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.schedule_notices_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.sections_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.shared_profiles_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.student_attendances_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.students_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.subjects_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.tdc_batches_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.tdc_lectures_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.tdc_memberships_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.term_grade_revisions_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.trainees_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.training_sessions_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.users_id_seq FROM PUBLIC, anon, authenticated;
REVOKE ALL ON SEQUENCE public.vehicles_id_seq FROM PUBLIC, anon, authenticated;
COMMIT;
