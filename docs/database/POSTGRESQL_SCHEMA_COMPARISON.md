# Physical schema comparison

The table gives the physical dictionary and ERD substitution for every business and framework attribute. Apply each change wherever a module diagram repeats the field. SQL aliases such as varchar and character varying denote the same type. NULL in the default columns denotes no explicit catalog default. Generated expressions and sequence defaults are shown explicitly.

| Entry | MySQL 8.4.5 type | PostgreSQL 17.12 type | MySQL default or generation | PostgreSQL default or generation | Nullable MySQL / PG |
|---|---|---|---|---|---|
| `academic_terms.id` | bigint unsigned | bigint | NULL | nextval('academic_terms_id_seq'::regclass) | NO / NO |
| `academic_terms.school_year` | varchar(9) | character varying(9) | NULL | NULL | NO / NO |
| `academic_terms.semester` | enum('1st','2nd','3rd') | character varying(255) | NULL | NULL | NO / NO |
| `academic_terms.start_date` | date | date | NULL | NULL | YES / YES |
| `academic_terms.end_date` | date | date | NULL | NULL | YES / YES |
| `academic_terms.status` | enum('inactive','active') | character varying(255) | inactive | 'inactive'::character varying | NO / NO |
| `academic_terms.active_slot` | tinyint unsigned | smallint | (case when (`status` = _utf8mb4\'active\') then 1 else NULL end) |  CASE WHEN ((status)::text = 'active'::text) THEN 1 ELSE NULL::integer END | YES / YES |
| `academic_terms.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `academic_terms.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `announcements.id` | bigint unsigned | bigint | NULL | nextval('announcements_id_seq'::regclass) | NO / NO |
| `announcements.title` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `announcements.body` | text | text | NULL | NULL | NO / NO |
| `announcements.audience` | varchar(10) | character varying(10) | all | 'all'::character varying | NO / NO |
| `announcements.created_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `announcements.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `announcements.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `assessment_activities.id` | bigint unsigned | bigint | NULL | nextval('assessment_activities_id_seq'::regclass) | NO / NO |
| `assessment_activities.class_gradebook_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `assessment_activities.title` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `assessment_activities.component` | varchar(12) | character varying(12) | NULL | NULL | NO / NO |
| `assessment_activities.assessed_on` | date | date | NULL | NULL | NO / NO |
| `assessment_activities.maximum` | decimal(10,2) | numeric(10,2) | NULL | NULL | NO / NO |
| `assessment_scores.id` | bigint unsigned | bigint | NULL | nextval('assessment_scores_id_seq'::regclass) | NO / NO |
| `assessment_scores.assessment_activity_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `assessment_scores.enrollment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `assessment_scores.score` | decimal(10,2) | numeric(10,2) | NULL | NULL | NO / NO |
| `attendance_monthly_remarks.class_schedule_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `attendance_monthly_remarks.enrollment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `attendance_monthly_remarks.month` | date | date | NULL | NULL | NO / NO |
| `attendance_monthly_remarks.remark` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `audit_logs.id` | bigint unsigned | bigint | NULL | nextval('audit_logs_id_seq'::regclass) | NO / NO |
| `audit_logs.user_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `audit_logs.module` | varchar(40) | character varying(40) | NULL | NULL | NO / NO |
| `audit_logs.action` | varchar(80) | character varying(80) | NULL | NULL | NO / NO |
| `audit_logs.record_type` | varchar(80) | character varying(80) | NULL | NULL | NO / NO |
| `audit_logs.record_id` | varchar(100) | character varying(100) | NULL | NULL | YES / YES |
| `audit_logs.changes` | json | json | NULL | NULL | YES / YES |
| `audit_logs.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | NO / NO |
| `cache.key` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `cache.value` | mediumtext | text | NULL | NULL | NO / NO |
| `cache.expiration` | int | integer | NULL | NULL | NO / NO |
| `cache_locks.key` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `cache_locks.owner` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `cache_locks.expiration` | int | integer | NULL | NULL | NO / NO |
| `cash_reconciliations.id` | bigint unsigned | bigint | NULL | nextval('cash_reconciliations_id_seq'::regclass) | NO / NO |
| `cash_reconciliations.cashier_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `cash_reconciliations.business_date` | date | date | NULL | NULL | NO / NO |
| `cash_reconciliations.collections` | json | json | NULL | NULL | NO / NO |
| `cash_reconciliations.counted_cash` | decimal(12,2) | numeric(12,2) | NULL | NULL | NO / NO |
| `cash_reconciliations.note` | varchar(500) | character varying(500) | NULL | NULL | YES / YES |
| `cash_reconciliations.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `cash_reconciliations.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `cash_reconciliations.variance` | decimal(14,2) | numeric(14,2) | 0.00 | '0'::numeric | NO / NO |
| `certificate_events.id` | bigint unsigned | bigint | NULL | nextval('certificate_events_id_seq'::regclass) | NO / NO |
| `certificate_events.certificate_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `certificate_events.user_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `certificate_events.action` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `certificate_events.reason` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `certificate_events.effective_on` | date | date | NULL | NULL | NO / NO |
| `certificate_events.recorded_at` | timestamp | timestamp(0) without time zone | NULL | NULL | NO / NO |
| `charge_adjustments.id` | bigint unsigned | bigint | NULL | nextval('charge_adjustments_id_seq'::regclass) | NO / NO |
| `charge_adjustments.charge_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `charge_adjustments.before_centavos` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `charge_adjustments.after_centavos` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `charge_adjustments.user_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `charge_adjustments.reason` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `charge_adjustments.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | NO / NO |
| `charges.id` | bigint unsigned | bigint | NULL | nextval('charges_id_seq'::regclass) | NO / NO |
| `charges.payable_type` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `charges.payable_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `charges.description` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `charges.amount` | decimal(10,2) | numeric(10,2) | NULL | NULL | NO / NO |
| `charges.due_date` | date | date | NULL | NULL | YES / YES |
| `charges.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `charges.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `charges.enrollment_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `charges.course_enrollment_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `class_gradebooks.id` | bigint unsigned | bigint | NULL | nextval('class_gradebooks_id_seq'::regclass) | NO / NO |
| `class_gradebooks.grading_policy_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `class_gradebooks.academic_term_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `class_gradebooks.section_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `class_gradebooks.subject_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `class_gradebooks.classification` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `class_gradebooks.grading_period` | tinyint unsigned | smallint | NULL | NULL | NO / NO |
| `class_gradebooks.status` | varchar(255) | character varying(255) | draft | 'draft'::character varying | NO / NO |
| `class_gradebooks.submitted_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `class_gradebooks.reviewed_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `class_gradebooks.review_note` | text | text | NULL | NULL | YES / YES |
| `class_gradebooks.submission_digest` | varchar(64) | character varying(64) | NULL | NULL | YES / YES |
| `class_gradebooks.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `class_gradebooks.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `class_schedules.id` | bigint unsigned | bigint | NULL | nextval('class_schedules_id_seq'::regclass) | NO / NO |
| `class_schedules.section_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `class_schedules.subject_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `class_schedules.teacher_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `class_schedules.room` | varchar(50) | character varying(50) | NULL | NULL | YES / YES |
| `class_schedules.day` | varchar(12) | character varying(12) | NULL | NULL | NO / NO |
| `class_schedules.start_time` | time | time(0) without time zone | NULL | NULL | NO / NO |
| `class_schedules.end_time` | time | time(0) without time zone | NULL | NULL | NO / NO |
| `class_schedules.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `class_schedules.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `class_schedules.academic_term_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `class_schedules.room_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `course_enrollments.id` | bigint unsigned | bigint | NULL | nextval('course_enrollments_id_seq'::regclass) | NO / NO |
| `course_enrollments.trainee_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `course_enrollments.course_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `course_enrollments.enrolled_at` | date | date | NULL | NULL | NO / NO |
| `course_enrollments.status` | varchar(20) | character varying(20) | ongoing | 'ongoing'::character varying | NO / NO |
| `course_enrollments.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `course_enrollments.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `course_enrollments.training_purpose` | text | text | NULL | NULL | YES / YES |
| `course_enrollments.preferred_schedule` | varchar(20) | character varying(20) | NULL | NULL | YES / YES |
| `course_enrollments.preferred_transmission` | varchar(20) | character varying(20) | NULL | NULL | YES / YES |
| `course_enrollments.program_type` | varchar(30) | character varying(30) | NULL | NULL | YES / YES |
| `course_enrollments.preferred_day` | varchar(15) | character varying(15) | NULL | NULL | YES / YES |
| `course_enrollments.preferred_date` | date | date | NULL | NULL | YES / YES |
| `course_enrollments.preferred_time` | time | time(0) without time zone | NULL | NULL | YES / YES |
| `course_enrollments.review_status` | varchar(24) | character varying(24) | pending | 'pending'::character varying | NO / NO |
| `course_enrollments.review_note` | text | text | NULL | NULL | YES / YES |
| `course_enrollments.reviewed_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `course_enrollments.reviewed_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `courses.id` | bigint unsigned | bigint | NULL | nextval('courses_id_seq'::regclass) | NO / NO |
| `courses.code` | varchar(20) | character varying(20) | NULL | NULL | NO / NO |
| `courses.name` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `courses.description` | text | text | NULL | NULL | YES / YES |
| `courses.required_sessions` | int unsigned | integer | 1 | 1 | NO / NO |
| `courses.fee` | decimal(10,2) | numeric(10,2) | 0.00 | '0'::numeric | NO / NO |
| `courses.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `courses.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `courses.required_minutes` | int unsigned | integer | NULL | NULL | YES / YES |
| `documents.id` | bigint unsigned | bigint | NULL | nextval('documents_id_seq'::regclass) | NO / NO |
| `documents.documentable_type` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `documents.documentable_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `documents.title` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `documents.path` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `documents.original_name` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `documents.uploaded_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `documents.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `documents.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `documents.review_status` | varchar(24) | character varying(24) | submitted | 'submitted'::character varying | NO / NO |
| `documents.review_note` | text | text | NULL | NULL | YES / YES |
| `documents.reviewed_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `documents.reviewed_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `driving_assessments.id` | bigint unsigned | bigint | NULL | nextval('driving_assessments_id_seq'::regclass) | NO / NO |
| `driving_assessments.course_enrollment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `driving_assessments.exam_date` | date | date | NULL | NULL | NO / NO |
| `driving_assessments.score` | int unsigned | integer | NULL | NULL | NO / NO |
| `driving_assessments.maximum` | int unsigned | integer | NULL | NULL | NO / NO |
| `driving_assessments.passing_percent` | tinyint unsigned | smallint | NULL | NULL | YES / YES |
| `driving_assessments.result` | varchar(12) | character varying(12) | NULL | NULL | NO / NO |
| `driving_assessments.recorded_by` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `driving_assessments.corrects_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `driving_assessments.reason` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `driving_assessments.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `driving_assessments.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `driving_certificates.id` | bigint unsigned | bigint | NULL | nextval('driving_certificates_id_seq'::regclass) | NO / NO |
| `driving_certificates.course_enrollment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `driving_certificates.assessment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `driving_certificates.number` | varchar(100) | character varying(100) | NULL | NULL | NO / NO |
| `driving_certificates.issued_on` | date | date | NULL | NULL | NO / NO |
| `driving_certificates.issued_by` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `driving_certificates.status` | varchar(12) | character varying(12) | issued | 'issued'::character varying | NO / NO |
| `driving_certificates.ltms_status` | varchar(24) | character varying(24) | pending | 'pending'::character varying | NO / NO |
| `driving_certificates.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `driving_certificates.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `enrollment_fee_reviews.enrollment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `enrollment_fee_reviews.student_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `enrollment_fee_reviews.legacy_fee` | decimal(10,2) | numeric(10,2) | NULL | NULL | NO / NO |
| `enrollment_fee_reviews.linked_charge` | decimal(10,2) | numeric(10,2) | NULL | NULL | YES / YES |
| `enrollments.id` | bigint unsigned | bigint | NULL | nextval('enrollments_id_seq'::regclass) | NO / NO |
| `enrollments.student_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `enrollments.section_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `enrollments.fee` | decimal(10,2) | numeric(10,2) | 0.00 | '0'::numeric | NO / NO |
| `enrollments.status` | varchar(20) | character varying(20) | enrolled | 'enrolled'::character varying | NO / NO |
| `enrollments.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `enrollments.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `enrollments.review_status` | varchar(24) | character varying(24) | pending | 'pending'::character varying | NO / NO |
| `enrollments.review_note` | text | text | NULL | NULL | YES / YES |
| `enrollments.reviewed_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `enrollments.reviewed_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `enrollments.academic_term_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `final_grade_revisions.id` | bigint unsigned | bigint | NULL | nextval('final_grade_revisions_id_seq'::regclass) | NO / NO |
| `final_grade_revisions.first_revision_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `final_grade_revisions.second_revision_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `final_grade_revisions.third_revision_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `final_grade_revisions.grade` | tinyint unsigned | smallint | NULL | NULL | NO / NO |
| `final_grade_revisions.approved_at` | timestamp | timestamp(0) without time zone | NULL | NULL | NO / NO |
| `financial_migration_totals.department` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `financial_migration_totals.assessed` | bigint | bigint | NULL | NULL | NO / NO |
| `financial_migration_totals.gross` | bigint | bigint | NULL | NULL | NO / NO |
| `financial_migration_totals.voided` | bigint | bigint | NULL | NULL | NO / NO |
| `financial_migration_totals.old_balance` | bigint | bigint | NULL | NULL | NO / NO |
| `financial_migration_totals.new_balance` | bigint | bigint | NULL | NULL | NO / NO |
| `financial_migration_totals.unapplied` | bigint | bigint | NULL | NULL | NO / NO |
| `financial_migration_totals.allocated` | bigint | bigint | NULL | NULL | NO / NO |
| `financial_migration_totals.receipts_for_review` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `financial_migration_totals.fee_discrepancies` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `financial_requests.id` | bigint unsigned | bigint | NULL | nextval('financial_requests_id_seq'::regclass) | NO / NO |
| `financial_requests.kind` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `financial_requests.student_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `financial_requests.trainee_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `financial_requests.details` | json | json | NULL | NULL | NO / NO |
| `financial_requests.requested_by` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `financial_requests.approved_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `financial_requests.charge_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `financial_requests.payment_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `financial_requests.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `financial_requests.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `grade_corrections.id` | bigint unsigned | bigint | NULL | nextval('grade_corrections_id_seq'::regclass) | NO / NO |
| `grade_corrections.assessment_score_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `grade_corrections.previous` | decimal(10,2) | numeric(10,2) | NULL | NULL | NO / NO |
| `grade_corrections.proposed` | decimal(10,2) | numeric(10,2) | NULL | NULL | NO / NO |
| `grade_corrections.reason` | text | text | NULL | NULL | NO / NO |
| `grade_corrections.supporting_reference` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `grade_corrections.requested_by` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `grade_corrections.reviewed_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `grade_corrections.status` | varchar(255) | character varying(255) | pending | 'pending'::character varying | NO / NO |
| `grade_corrections.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `grade_corrections.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `grades.id` | bigint unsigned | bigint | NULL | nextval('grades_id_seq'::regclass) | NO / NO |
| `grades.enrollment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `grades.subject_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `grades.period` | tinyint unsigned | smallint | NULL | NULL | NO / NO |
| `grades.grade` | decimal(5,2) | numeric(5,2) | NULL | NULL | NO / NO |
| `grades.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `grades.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `grading_classifications.id` | bigint unsigned | bigint | NULL | nextval('grading_classifications_id_seq'::regclass) | NO / NO |
| `grading_classifications.grading_policy_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `grading_classifications.code` | varchar(80) | character varying(80) | NULL | NULL | NO / NO |
| `grading_classifications.enabled` | tinyint(1) | boolean | NULL | NULL | NO / NO |
| `grading_component_weights.id` | bigint unsigned | bigint | NULL | nextval('grading_component_weights_id_seq'::regclass) | NO / NO |
| `grading_component_weights.grading_classification_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `grading_component_weights.component` | varchar(12) | character varying(12) | NULL | NULL | NO / NO |
| `grading_component_weights.weight` | tinyint unsigned | smallint | NULL | NULL | NO / NO |
| `grading_policies.id` | bigint unsigned | bigint | NULL | nextval('grading_policies_id_seq'::regclass) | NO / NO |
| `grading_policies.version` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `grading_policies.curriculum` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `grading_policies.school_year` | varchar(9) | character varying(9) | NULL | NULL | NO / NO |
| `grading_policies.grade_level` | tinyint unsigned | smallint | NULL | NULL | NO / NO |
| `grading_policies.method` | varchar(20) | character varying(20) | transmuted | 'transmuted'::character varying | NO / NO |
| `grading_policies.passing_grade` | tinyint unsigned | smallint | 75 | '75'::smallint | NO / NO |
| `grading_policies.enabled` | tinyint(1) | boolean | 0 | false | NO / NO |
| `grading_transmutations.id` | bigint unsigned | bigint | NULL | nextval('grading_transmutations_id_seq'::regclass) | NO / NO |
| `grading_transmutations.grading_policy_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `grading_transmutations.lower_hundredths` | smallint unsigned | smallint | NULL | NULL | NO / NO |
| `grading_transmutations.grade` | tinyint unsigned | smallint | NULL | NULL | NO / NO |
| `instructors.id` | bigint unsigned | bigint | NULL | nextval('instructors_id_seq'::regclass) | NO / NO |
| `instructors.user_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `instructors.name` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `instructors.license_no` | varchar(50) | character varying(50) | NULL | NULL | YES / YES |
| `instructors.contact_no` | varchar(30) | character varying(30) | NULL | NULL | YES / YES |
| `instructors.specialization` | varchar(20) | character varying(20) | Both | 'Both'::character varying | NO / NO |
| `instructors.status` | varchar(20) | character varying(20) | active | 'active'::character varying | NO / NO |
| `instructors.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `instructors.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `instructors.first_name` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `instructors.middle_name` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `instructors.last_name` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `instructors.accreditation_no` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `instructors.accreditation_expires_on` | date | date | NULL | NULL | YES / YES |
| `learner_notices.id` | bigint unsigned | bigint | NULL | nextval('learner_notices_id_seq'::regclass) | NO / NO |
| `learner_notices.sender_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `learner_notices.recipient_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `learner_notices.subject` | varchar(150) | character varying(150) | NULL | NULL | NO / NO |
| `learner_notices.message` | text | text | NULL | NULL | NO / NO |
| `learner_notices.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | NO / NO |
| `learner_notices.read_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `migrations.id` | int unsigned | integer | NULL | nextval('migrations_id_seq'::regclass) | NO / NO |
| `migrations.migration` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `migrations.batch` | int | integer | NULL | NULL | NO / NO |
| `payment_allocations.id` | bigint unsigned | bigint | NULL | nextval('payment_allocations_id_seq'::regclass) | NO / NO |
| `payment_allocations.event_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `payment_allocations.payment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `payment_allocations.charge_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `payment_allocations.centavos` | bigint | bigint | NULL | NULL | NO / NO |
| `payment_events.id` | bigint unsigned | bigint | NULL | nextval('payment_events_id_seq'::regclass) | NO / NO |
| `payment_events.payment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `payment_events.kind` | varchar(20) | character varying(20) | NULL | NULL | NO / NO |
| `payment_events.centavos` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `payment_events.action_date` | date | date | NULL | NULL | NO / NO |
| `payment_events.refund_method` | varchar(12) | character varying(12) | NULL | NULL | YES / YES |
| `payment_events.cashier_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `payment_events.request_key` | char(36) | uuid | NULL | NULL | NO / NO |
| `payment_events.reason` | varchar(500) | character varying(500) | NULL | NULL | NO / NO |
| `payment_events.user_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `payment_events.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | NO / NO |
| `payments.id` | bigint unsigned | bigint | NULL | nextval('payments_id_seq'::regclass) | NO / NO |
| `payments.payable_type` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `payments.payable_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `payments.or_number` | varchar(30) | character varying(30) | NULL | NULL | NO / NO |
| `payments.amount` | decimal(10,2) | numeric(10,2) | NULL | NULL | NO / NO |
| `payments.method` | varchar(20) | character varying(20) | cash | 'cash'::character varying | NO / NO |
| `payments.paid_at` | date | date | NULL | NULL | NO / NO |
| `payments.received_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `payments.remarks` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `payments.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `payments.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `payments.balance_after` | decimal(12,2) | numeric(12,2) | NULL | NULL | YES / YES |
| `payments.reversal_reason` | varchar(500) | character varying(500) | NULL | NULL | YES / YES |
| `payments.requested_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `payments.requested_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `payments.approved_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `payments.reversed_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `permission_role.role_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `permission_role.permission_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `permission_role.enabled` | tinyint(1) | boolean | 1 | true | NO / NO |
| `permissions.id` | bigint unsigned | bigint | NULL | nextval('permissions_id_seq'::regclass) | NO / NO |
| `permissions.name` | varchar(100) | character varying(100) | NULL | NULL | NO / NO |
| `persons.id` | bigint unsigned | bigint | NULL | nextval('persons_id_seq'::regclass) | NO / NO |
| `persons.first_name` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `persons.last_name` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `persons.middle_name` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `persons.birthdate` | date | date | NULL | NULL | YES / YES |
| `persons.sex` | varchar(10) | character varying(10) | NULL | NULL | YES / YES |
| `persons.place_of_birth` | varchar(150) | character varying(150) | NULL | NULL | YES / YES |
| `persons.contact_no` | varchar(30) | character varying(30) | NULL | NULL | YES / YES |
| `persons.email` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `persons.address` | text | text | NULL | NULL | YES / YES |
| `persons.house_no` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `persons.street_name` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `persons.barangay` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `persons.city` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `persons.province` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `persons.country` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `persons.region` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `persons.zip_code` | varchar(20) | character varying(20) | NULL | NULL | YES / YES |
| `persons.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `persons.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `persons.deleted_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `receipt_counter.id` | bigint unsigned | bigint | NULL | nextval('receipt_counter_id_seq'::regclass) | NO / NO |
| `receipt_counter.last_number` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `record_corrections.id` | bigint unsigned | bigint | NULL | nextval('record_corrections_id_seq'::regclass) | NO / NO |
| `record_corrections.learner_type` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `record_corrections.learner_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `record_corrections.field` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `record_corrections.original_value` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `record_corrections.corrected_value` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `record_corrections.reason` | text | text | NULL | NULL | NO / NO |
| `record_corrections.status` | varchar(255) | character varying(255) | pending | 'pending'::character varying | NO / NO |
| `record_corrections.requested_by` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `record_corrections.reviewed_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `record_corrections.reviewed_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `record_corrections.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `record_corrections.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `role_user.user_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `role_user.role_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `roles.id` | bigint unsigned | bigint | NULL | nextval('roles_id_seq'::regclass) | NO / NO |
| `roles.name` | varchar(100) | character varying(100) | NULL | NULL | NO / NO |
| `rooms.id` | bigint unsigned | bigint | NULL | nextval('rooms_id_seq'::regclass) | NO / NO |
| `rooms.code` | varchar(50) | character varying(50) | NULL | NULL | NO / NO |
| `rooms.name` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `rooms.capacity` | int unsigned | integer | NULL | NULL | YES / YES |
| `rooms.status` | enum('available','unavailable') | character varying(255) | available | 'available'::character varying | NO / NO |
| `rooms.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `rooms.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `schedule_notices.id` | bigint unsigned | bigint | NULL | nextval('schedule_notices_id_seq'::regclass) | NO / NO |
| `schedule_notices.user_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `schedule_notices.message` | text | text | NULL | NULL | NO / NO |
| `schedule_notices.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `schedule_notices.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `sections.id` | bigint unsigned | bigint | NULL | nextval('sections_id_seq'::regclass) | NO / NO |
| `sections.name` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `sections.grade_level` | varchar(2) | character varying(2) | NULL | NULL | NO / NO |
| `sections.strand` | varchar(20) | character varying(20) | NULL | NULL | YES / YES |
| `sections.adviser` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `sections.room` | varchar(50) | character varying(50) | NULL | NULL | YES / YES |
| `sections.capacity` | int unsigned | integer | 40 | 40 | NO / NO |
| `sections.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `sections.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `sections.adviser_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `sections.room_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `sessions.id` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `sessions.user_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `sessions.ip_address` | varchar(45) | character varying(45) | NULL | NULL | YES / YES |
| `sessions.user_agent` | text | text | NULL | NULL | YES / YES |
| `sessions.payload` | longtext | text | NULL | NULL | NO / NO |
| `sessions.last_activity` | int | integer | NULL | NULL | NO / NO |
| `shared_profiles.id` | bigint unsigned | bigint | NULL | nextval('shared_profiles_id_seq'::regclass) | NO / NO |
| `shared_profiles.student_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `shared_profiles.trainee_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `shared_profiles.linked_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `shared_profiles.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `shared_profiles.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `shared_profiles.identity_conflicts` | json | json | NULL | NULL | YES / YES |
| `student_attendances.id` | bigint unsigned | bigint | NULL | nextval('student_attendances_id_seq'::regclass) | NO / NO |
| `student_attendances.enrollment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `student_attendances.class_schedule_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `student_attendances.date` | date | date | NULL | NULL | NO / NO |
| `student_attendances.status` | varchar(10) | character varying(10) | NULL | NULL | NO / NO |
| `student_attendances.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `student_attendances.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `student_attendances.attendance_verified_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `student_attendances.attendance_verified_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `students.id` | bigint unsigned | bigint | NULL | nextval('students_id_seq'::regclass) | NO / NO |
| `students.user_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `students.lrn` | varchar(12) | character varying(12) | NULL | NULL | YES / YES |
| `students.guardian_name` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.guardian_contact` | varchar(30) | character varying(30) | NULL | NULL | YES / YES |
| `students.grade_level` | varchar(2) | character varying(2) | 11 | '11'::character varying | NO / NO |
| `students.strand` | varchar(20) | character varying(20) | NULL | NULL | YES / YES |
| `students.status` | varchar(20) | character varying(20) | active | 'active'::character varying | NO / NO |
| `students.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `students.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `students.learner_entry_type` | varchar(40) | character varying(40) | NULL | NULL | YES / YES |
| `students.program_track` | varchar(20) | character varying(20) | NULL | NULL | YES / YES |
| `students.religion` | varchar(100) | character varying(100) | NULL | NULL | YES / YES |
| `students.learner_classifications` | json | json | NULL | NULL | YES / YES |
| `students.classification_details` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.permanent_address_same_as_current` | tinyint(1) | boolean | NULL | NULL | YES / YES |
| `students.permanent_house_no` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.permanent_street_name` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.permanent_barangay` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.permanent_city` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.permanent_province` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.permanent_country` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.permanent_zip_code` | varchar(20) | character varying(20) | NULL | NULL | YES / YES |
| `students.permanent_address` | text | text | NULL | NULL | YES / YES |
| `students.father_name` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.mother_maiden_name` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.guardian_address` | text | text | NULL | NULL | YES / YES |
| `students.last_grade_level_completed` | varchar(30) | character varying(30) | NULL | NULL | YES / YES |
| `students.last_school_attended` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `students.last_school_year_completed` | varchar(9) | character varying(9) | NULL | NULL | YES / YES |
| `students.documents_submitted` | json | json | NULL | NULL | YES / YES |
| `students.person_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `subjects.id` | bigint unsigned | bigint | NULL | nextval('subjects_id_seq'::regclass) | NO / NO |
| `subjects.code` | varchar(30) | character varying(30) | NULL | NULL | NO / NO |
| `subjects.name` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `subjects.grade_level` | varchar(2) | character varying(2) | NULL | NULL | NO / NO |
| `subjects.strand` | varchar(20) | character varying(20) | NULL | NULL | YES / YES |
| `subjects.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `subjects.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `subjects.semester_number` | tinyint unsigned | smallint | 1 | '1'::smallint | NO / NO |
| `tdc_batches.id` | bigint unsigned | bigint | NULL | nextval('tdc_batches_id_seq'::regclass) | NO / NO |
| `tdc_batches.code` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `tdc_batches.course_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `tdc_batches.instructor_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `tdc_batches.capacity` | int unsigned | integer | NULL | NULL | NO / NO |
| `tdc_lectures.id` | bigint unsigned | bigint | NULL | nextval('tdc_lectures_id_seq'::regclass) | NO / NO |
| `tdc_lectures.batch_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `tdc_lectures.room_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `tdc_lectures.session_date` | date | date | NULL | NULL | NO / NO |
| `tdc_lectures.start_time` | time | time(0) without time zone | NULL | NULL | NO / NO |
| `tdc_lectures.end_time` | time | time(0) without time zone | NULL | NULL | NO / NO |
| `tdc_memberships.id` | bigint unsigned | bigint | NULL | nextval('tdc_memberships_id_seq'::regclass) | NO / NO |
| `tdc_memberships.batch_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `tdc_memberships.course_enrollment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `teachers.user_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `term_grade_revisions.id` | bigint unsigned | bigint | NULL | nextval('term_grade_revisions_id_seq'::regclass) | NO / NO |
| `term_grade_revisions.class_gradebook_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `term_grade_revisions.enrollment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `term_grade_revisions.revision` | int unsigned | integer | NULL | NULL | NO / NO |
| `term_grade_revisions.initial` | decimal(5,2) | numeric(5,2) | NULL | NULL | NO / NO |
| `term_grade_revisions.grade` | tinyint unsigned | smallint | NULL | NULL | NO / NO |
| `term_grade_revisions.evidence` | json | json | NULL | NULL | NO / NO |
| `term_grade_revisions.approved_by` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `term_grade_revisions.approved_at` | timestamp | timestamp(0) without time zone | NULL | NULL | NO / NO |
| `trainees.id` | bigint unsigned | bigint | NULL | nextval('trainees_id_seq'::regclass) | NO / NO |
| `trainees.user_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `trainees.license_no` | varchar(50) | character varying(50) | NULL | NULL | YES / YES |
| `trainees.status` | varchar(20) | character varying(20) | active | 'active'::character varying | NO / NO |
| `trainees.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `trainees.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `trainees.middle_initial` | varchar(10) | character varying(10) | NULL | NULL | YES / YES |
| `trainees.marital_status` | varchar(30) | character varying(30) | NULL | NULL | YES / YES |
| `trainees.highest_education` | varchar(100) | character varying(100) | NULL | NULL | YES / YES |
| `trainees.facebook_account` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `trainees.contact_person` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `trainees.contact_person_no` | varchar(30) | character varying(30) | NULL | NULL | YES / YES |
| `trainees.lto_client_id` | varchar(50) | character varying(50) | NULL | NULL | YES / YES |
| `trainees.person_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `trainees.student_permit_no` | varchar(50) | character varying(50) | NULL | NULL | YES / YES |
| `training_sessions.id` | bigint unsigned | bigint | NULL | nextval('training_sessions_id_seq'::regclass) | NO / NO |
| `training_sessions.course_enrollment_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `training_sessions.instructor_id` | bigint unsigned | bigint | NULL | NULL | NO / NO |
| `training_sessions.vehicle_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `training_sessions.session_date` | date | date | NULL | NULL | NO / NO |
| `training_sessions.start_time` | time | time(0) without time zone | NULL | NULL | NO / NO |
| `training_sessions.end_time` | time | time(0) without time zone | NULL | NULL | NO / NO |
| `training_sessions.status` | varchar(20) | character varying(20) | scheduled | 'scheduled'::character varying | NO / NO |
| `training_sessions.attendance` | varchar(10) | character varying(10) | NULL | NULL | YES / YES |
| `training_sessions.score` | tinyint unsigned | smallint | NULL | NULL | YES / YES |
| `training_sessions.remarks` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `training_sessions.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `training_sessions.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `training_sessions.attendance_verified_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `training_sessions.attendance_verified_by` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `training_sessions.scheduled_minutes` | int unsigned | integer | NULL | NULL | YES / YES |
| `training_sessions.actual_minutes` | int unsigned | integer | NULL | NULL | YES / YES |
| `training_sessions.lecture_id` | bigint unsigned | bigint | NULL | NULL | YES / YES |
| `users.id` | bigint unsigned | bigint | NULL | nextval('users_id_seq'::regclass) | NO / NO |
| `users.name` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `users.email` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `users.email_verified_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `users.password` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `users.remember_token` | varchar(100) | character varying(100) | NULL | NULL | YES / YES |
| `users.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `users.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `users.role` | varchar(20) | character varying(20) | student | 'student'::character varying | NO / NO |
| `users.is_active` | tinyint(1) | boolean | 1 | true | NO / NO |
| `users.google_id` | varchar(255) | character varying(255) | NULL | NULL | YES / YES |
| `vehicles.id` | bigint unsigned | bigint | NULL | nextval('vehicles_id_seq'::regclass) | NO / NO |
| `vehicles.plate_no` | varchar(20) | character varying(20) | NULL | NULL | NO / NO |
| `vehicles.model` | varchar(255) | character varying(255) | NULL | NULL | NO / NO |
| `vehicles.type` | varchar(20) | character varying(20) | Car | 'Car'::character varying | NO / NO |
| `vehicles.transmission` | varchar(20) | character varying(20) | Manual | 'Manual'::character varying | NO / NO |
| `vehicles.status` | varchar(20) | character varying(20) | available | 'available'::character varying | NO / NO |
| `vehicles.created_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `vehicles.updated_at` | timestamp | timestamp(0) without time zone | NULL | NULL | YES / YES |
| `vehicles.registration_expires_on` | date | date | NULL | NULL | YES / YES |
| `vehicles.insurance_expires_on` | date | date | NULL | NULL | YES / YES |

## PostgreSQL constraints

```text
migrations  migrations_pkey  PRIMARY KEY (id)
users  users_email_unique  UNIQUE (email)
users  users_google_id_unique  UNIQUE (google_id)
users  users_pkey  PRIMARY KEY (id)
students  students_lrn_unique  UNIQUE (lrn)
students  students_person_id_foreign  FOREIGN KEY (person_id) REFERENCES persons(id) ON DELETE RESTRICT
students  students_person_id_unique  UNIQUE (person_id)
students  students_pkey  PRIMARY KEY (id)
students  students_user_id_foreign  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
sections  sections_adviser_id_foreign  FOREIGN KEY (adviser_id) REFERENCES teachers(user_id) ON DELETE RESTRICT
sections  sections_pkey  PRIMARY KEY (id)
sections  sections_room_id_foreign  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT
subjects  subjects_code_unique  UNIQUE (code)
subjects  subjects_pkey  PRIMARY KEY (id)
enrollments  enrollments_academic_term_id_foreign  FOREIGN KEY (academic_term_id) REFERENCES academic_terms(id) ON DELETE RESTRICT
enrollments  enrollments_pkey  PRIMARY KEY (id)
enrollments  enrollments_reviewed_by_foreign  FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
enrollments  enrollments_section_id_foreign  FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE RESTRICT
enrollments  enrollments_student_id_academic_term_id_unique  UNIQUE (student_id, academic_term_id)
enrollments  enrollments_student_id_foreign  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
class_schedules  class_schedules_academic_term_id_foreign  FOREIGN KEY (academic_term_id) REFERENCES academic_terms(id) ON DELETE RESTRICT
class_schedules  class_schedules_pkey  PRIMARY KEY (id)
class_schedules  class_schedules_room_id_foreign  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT
class_schedules  class_schedules_section_id_foreign  FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE
class_schedules  class_schedules_subject_id_foreign  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT
class_schedules  class_schedules_teacher_id_foreign  FOREIGN KEY (teacher_id) REFERENCES teachers(user_id) ON DELETE RESTRICT
grades  grades_enrollment_id_foreign  FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE
grades  grades_enrollment_id_subject_id_period_unique  UNIQUE (enrollment_id, subject_id, period)
grades  grades_pkey  PRIMARY KEY (id)
grades  grades_subject_id_foreign  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
student_attendances  attendance_unique  UNIQUE (enrollment_id, class_schedule_id, date)
student_attendances  student_attendances_attendance_verified_by_foreign  FOREIGN KEY (attendance_verified_by) REFERENCES users(id) ON DELETE SET NULL
student_attendances  student_attendances_class_schedule_id_foreign  FOREIGN KEY (class_schedule_id) REFERENCES class_schedules(id) ON DELETE CASCADE
student_attendances  student_attendances_enrollment_id_foreign  FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE
student_attendances  student_attendances_pkey  PRIMARY KEY (id)
trainees  trainees_person_id_foreign  FOREIGN KEY (person_id) REFERENCES persons(id) ON DELETE RESTRICT
trainees  trainees_person_id_unique  UNIQUE (person_id)
trainees  trainees_pkey  PRIMARY KEY (id)
trainees  trainees_user_id_foreign  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
courses  courses_code_unique  UNIQUE (code)
courses  courses_pkey  PRIMARY KEY (id)
instructors  instructors_pkey  PRIMARY KEY (id)
instructors  instructors_user_id_foreign  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
vehicles  vehicles_pkey  PRIMARY KEY (id)
vehicles  vehicles_plate_no_unique  UNIQUE (plate_no)
course_enrollments  course_enrollments_course_id_foreign  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT
course_enrollments  course_enrollments_pkey  PRIMARY KEY (id)
course_enrollments  course_enrollments_reviewed_by_foreign  FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
course_enrollments  course_enrollments_trainee_id_foreign  FOREIGN KEY (trainee_id) REFERENCES trainees(id) ON DELETE CASCADE
training_sessions  one_attendee_per_lecture  UNIQUE (lecture_id, course_enrollment_id)
training_sessions  training_sessions_attendance_verified_by_foreign  FOREIGN KEY (attendance_verified_by) REFERENCES users(id) ON DELETE SET NULL
training_sessions  training_sessions_course_enrollment_id_foreign  FOREIGN KEY (course_enrollment_id) REFERENCES course_enrollments(id) ON DELETE CASCADE
training_sessions  training_sessions_instructor_id_foreign  FOREIGN KEY (instructor_id) REFERENCES instructors(id) ON DELETE RESTRICT
training_sessions  training_sessions_lecture_id_foreign  FOREIGN KEY (lecture_id) REFERENCES tdc_lectures(id)
training_sessions  training_sessions_pkey  PRIMARY KEY (id)
training_sessions  training_sessions_vehicle_id_foreign  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL
charges  charges_course_enrollment_id_foreign  FOREIGN KEY (course_enrollment_id) REFERENCES course_enrollments(id) ON DELETE RESTRICT
charges  charges_course_enrollment_id_unique  UNIQUE (course_enrollment_id)
charges  charges_enrollment_id_foreign  FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE SET NULL
charges  charges_enrollment_id_unique  UNIQUE (enrollment_id)
charges  charges_pkey  PRIMARY KEY (id)
payments  payments_approved_by_foreign  FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE RESTRICT
payments  payments_or_number_unique  UNIQUE (or_number)
payments  payments_pkey  PRIMARY KEY (id)
payments  payments_received_by_foreign  FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
payments  payments_requested_by_foreign  FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE RESTRICT
announcements  announcements_created_by_foreign  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
announcements  announcements_pkey  PRIMARY KEY (id)
documents  documents_pkey  PRIMARY KEY (id)
documents  documents_reviewed_by_foreign  FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
documents  documents_uploaded_by_foreign  FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
sessions  sessions_pkey  PRIMARY KEY (id)
cache  cache_pkey  PRIMARY KEY (key)
cache_locks  cache_locks_pkey  PRIMARY KEY (key)
attendance_monthly_remarks  attendance_monthly_remarks_class_schedule_id_foreign  FOREIGN KEY (class_schedule_id) REFERENCES class_schedules(id) ON DELETE CASCADE
attendance_monthly_remarks  attendance_monthly_remarks_enrollment_id_foreign  FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE
attendance_monthly_remarks  attendance_monthly_remarks_pkey  PRIMARY KEY (class_schedule_id, month, enrollment_id)
cash_reconciliations  cash_reconciliations_cashier_id_business_date_unique  UNIQUE (cashier_id, business_date)
cash_reconciliations  cash_reconciliations_cashier_id_foreign  FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE RESTRICT
cash_reconciliations  cash_reconciliations_pkey  PRIMARY KEY (id)
shared_profiles  shared_profiles_linked_by_foreign  FOREIGN KEY (linked_by) REFERENCES users(id) ON DELETE SET NULL
shared_profiles  shared_profiles_pkey  PRIMARY KEY (id)
shared_profiles  shared_profiles_student_id_foreign  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
shared_profiles  shared_profiles_student_id_unique  UNIQUE (student_id)
shared_profiles  shared_profiles_trainee_id_foreign  FOREIGN KEY (trainee_id) REFERENCES trainees(id) ON DELETE CASCADE
shared_profiles  shared_profiles_trainee_id_unique  UNIQUE (trainee_id)
schedule_notices  schedule_notices_pkey  PRIMARY KEY (id)
schedule_notices  schedule_notices_user_id_foreign  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
record_corrections  record_corrections_pkey  PRIMARY KEY (id)
record_corrections  record_corrections_requested_by_foreign  FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE RESTRICT
record_corrections  record_corrections_reviewed_by_foreign  FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE RESTRICT
learner_notices  learner_notices_pkey  PRIMARY KEY (id)
learner_notices  learner_notices_recipient_id_foreign  FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
learner_notices  learner_notices_sender_id_foreign  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL
receipt_counter  receipt_counter_pkey  PRIMARY KEY (id)
financial_requests  financial_requests_approved_by_foreign  FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE RESTRICT
financial_requests  financial_requests_charge_id_foreign  FOREIGN KEY (charge_id) REFERENCES charges(id) ON DELETE RESTRICT
financial_requests  financial_requests_payment_id_foreign  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT
financial_requests  financial_requests_pkey  PRIMARY KEY (id)
financial_requests  financial_requests_requested_by_foreign  FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE RESTRICT
financial_requests  financial_requests_student_id_foreign  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT
financial_requests  financial_requests_trainee_id_foreign  FOREIGN KEY (trainee_id) REFERENCES trainees(id) ON DELETE RESTRICT
persons  persons_pkey  PRIMARY KEY (id)
academic_terms  academic_terms_active_slot_unique  UNIQUE (active_slot)
academic_terms  academic_terms_pkey  PRIMARY KEY (id)
academic_terms  academic_terms_school_year_semester_unique  UNIQUE (school_year, semester)
academic_terms  academic_terms_semester_check  CHECK (((semester)::text = ANY ((ARRAY['1st'::character varying, '2nd'::character varying, '3rd'::character varying])::text[])))
academic_terms  academic_terms_status_check  CHECK (((status)::text = ANY ((ARRAY['inactive'::character varying, 'active'::character varying])::text[])))
teachers  teachers_pkey  PRIMARY KEY (user_id)
teachers  teachers_user_id_foreign  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
rooms  rooms_code_unique  UNIQUE (code)
rooms  rooms_pkey  PRIMARY KEY (id)
rooms  rooms_status_check  CHECK (((status)::text = ANY ((ARRAY['available'::character varying, 'unavailable'::character varying])::text[])))
tdc_batches  tdc_batches_code_unique  UNIQUE (code)
tdc_batches  tdc_batches_course_id_foreign  FOREIGN KEY (course_id) REFERENCES courses(id)
tdc_batches  tdc_batches_instructor_id_foreign  FOREIGN KEY (instructor_id) REFERENCES instructors(id)
tdc_batches  tdc_batches_pkey  PRIMARY KEY (id)
tdc_memberships  tdc_memberships_batch_id_course_enrollment_id_unique  UNIQUE (batch_id, course_enrollment_id)
tdc_memberships  tdc_memberships_batch_id_foreign  FOREIGN KEY (batch_id) REFERENCES tdc_batches(id)
tdc_memberships  tdc_memberships_course_enrollment_id_foreign  FOREIGN KEY (course_enrollment_id) REFERENCES course_enrollments(id)
tdc_memberships  tdc_memberships_pkey  PRIMARY KEY (id)
tdc_lectures  tdc_lectures_batch_id_foreign  FOREIGN KEY (batch_id) REFERENCES tdc_batches(id)
tdc_lectures  tdc_lectures_pkey  PRIMARY KEY (id)
tdc_lectures  tdc_lectures_room_id_foreign  FOREIGN KEY (room_id) REFERENCES rooms(id)
driving_assessments  driving_assessments_corrects_id_foreign  FOREIGN KEY (corrects_id) REFERENCES driving_assessments(id)
driving_assessments  driving_assessments_corrects_id_unique  UNIQUE (corrects_id)
driving_assessments  driving_assessments_course_enrollment_id_foreign  FOREIGN KEY (course_enrollment_id) REFERENCES course_enrollments(id)
driving_assessments  driving_assessments_pkey  PRIMARY KEY (id)
driving_assessments  driving_assessments_recorded_by_foreign  FOREIGN KEY (recorded_by) REFERENCES users(id)
driving_certificates  driving_certificates_assessment_id_foreign  FOREIGN KEY (assessment_id) REFERENCES driving_assessments(id)
driving_certificates  driving_certificates_course_enrollment_id_foreign  FOREIGN KEY (course_enrollment_id) REFERENCES course_enrollments(id)
driving_certificates  driving_certificates_issued_by_foreign  FOREIGN KEY (issued_by) REFERENCES users(id)
driving_certificates  driving_certificates_number_unique  UNIQUE (number)
driving_certificates  driving_certificates_pkey  PRIMARY KEY (id)
certificate_events  certificate_events_certificate_id_foreign  FOREIGN KEY (certificate_id) REFERENCES driving_certificates(id)
certificate_events  certificate_events_pkey  PRIMARY KEY (id)
certificate_events  certificate_events_user_id_foreign  FOREIGN KEY (user_id) REFERENCES users(id)
charge_adjustments  charge_adjustments_charge_id_foreign  FOREIGN KEY (charge_id) REFERENCES charges(id) ON DELETE RESTRICT
charge_adjustments  charge_adjustments_pkey  PRIMARY KEY (id)
charge_adjustments  charge_adjustments_user_id_foreign  FOREIGN KEY (user_id) REFERENCES users(id)
payment_events  payment_events_cashier_id_foreign  FOREIGN KEY (cashier_id) REFERENCES users(id)
payment_events  payment_events_payment_id_foreign  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT
payment_events  payment_events_pkey  PRIMARY KEY (id)
payment_events  payment_events_request_key_unique  UNIQUE (request_key)
payment_events  payment_events_user_id_foreign  FOREIGN KEY (user_id) REFERENCES users(id)
payment_allocations  payment_allocations_charge_id_foreign  FOREIGN KEY (charge_id) REFERENCES charges(id) ON DELETE RESTRICT
payment_allocations  payment_allocations_event_id_charge_id_unique  UNIQUE (event_id, charge_id)
payment_allocations  payment_allocations_event_id_foreign  FOREIGN KEY (event_id) REFERENCES payment_events(id) ON DELETE RESTRICT
payment_allocations  payment_allocations_payment_id_foreign  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT
payment_allocations  payment_allocations_pkey  PRIMARY KEY (id)
financial_migration_totals  financial_migration_totals_pkey  PRIMARY KEY (department)
enrollment_fee_reviews  enrollment_fee_reviews_pkey  PRIMARY KEY (enrollment_id)
roles  roles_name_unique  UNIQUE (name)
roles  roles_pkey  PRIMARY KEY (id)
permissions  permissions_name_unique  UNIQUE (name)
permissions  permissions_pkey  PRIMARY KEY (id)
role_user  role_user_pkey  PRIMARY KEY (user_id, role_id)
role_user  role_user_role_id_foreign  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
role_user  role_user_user_id_foreign  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
permission_role  permission_role_permission_id_foreign  FOREIGN KEY (permission_id) REFERENCES permissions(id)
permission_role  permission_role_pkey  PRIMARY KEY (role_id, permission_id)
permission_role  permission_role_role_id_foreign  FOREIGN KEY (role_id) REFERENCES roles(id)
audit_logs  audit_logs_pkey  PRIMARY KEY (id)
grading_policies  grading_policies_pkey  PRIMARY KEY (id)
grading_policies  grading_policies_version_unique  UNIQUE (version)
grading_classifications  grading_classifications_grading_policy_id_code_unique  UNIQUE (grading_policy_id, code)
grading_classifications  grading_classifications_grading_policy_id_foreign  FOREIGN KEY (grading_policy_id) REFERENCES grading_policies(id)
grading_classifications  grading_classifications_pkey  PRIMARY KEY (id)
grading_component_weights  grading_component_weights_grading_classification_id_foreign  FOREIGN KEY (grading_classification_id) REFERENCES grading_classifications(id)
grading_component_weights  grading_component_weights_pkey  PRIMARY KEY (id)
grading_component_weights  unique_grading_weight  UNIQUE (grading_classification_id, component)
grading_transmutations  grading_transmutations_grading_policy_id_foreign  FOREIGN KEY (grading_policy_id) REFERENCES grading_policies(id)
grading_transmutations  grading_transmutations_grading_policy_id_grade_unique  UNIQUE (grading_policy_id, grade)
grading_transmutations  grading_transmutations_pkey  PRIMARY KEY (id)
class_gradebooks  class_gradebooks_academic_term_id_foreign  FOREIGN KEY (academic_term_id) REFERENCES academic_terms(id)
class_gradebooks  class_gradebooks_grading_policy_id_foreign  FOREIGN KEY (grading_policy_id) REFERENCES grading_policies(id)
class_gradebooks  class_gradebooks_pkey  PRIMARY KEY (id)
class_gradebooks  class_gradebooks_reviewed_by_foreign  FOREIGN KEY (reviewed_by) REFERENCES users(id)
class_gradebooks  class_gradebooks_section_id_foreign  FOREIGN KEY (section_id) REFERENCES sections(id)
class_gradebooks  class_gradebooks_subject_id_foreign  FOREIGN KEY (subject_id) REFERENCES subjects(id)
class_gradebooks  class_gradebooks_submitted_by_foreign  FOREIGN KEY (submitted_by) REFERENCES users(id)
class_gradebooks  unique_class_period  UNIQUE (academic_term_id, section_id, subject_id, grading_period)
assessment_activities  assessment_activities_class_gradebook_id_foreign  FOREIGN KEY (class_gradebook_id) REFERENCES class_gradebooks(id)
assessment_activities  assessment_activities_pkey  PRIMARY KEY (id)
assessment_scores  assessment_scores_assessment_activity_id_enrollment_id_unique  UNIQUE (assessment_activity_id, enrollment_id)
assessment_scores  assessment_scores_assessment_activity_id_foreign  FOREIGN KEY (assessment_activity_id) REFERENCES assessment_activities(id)
assessment_scores  assessment_scores_enrollment_id_foreign  FOREIGN KEY (enrollment_id) REFERENCES enrollments(id)
assessment_scores  assessment_scores_pkey  PRIMARY KEY (id)
term_grade_revisions  term_grade_revisions_approved_by_foreign  FOREIGN KEY (approved_by) REFERENCES users(id)
term_grade_revisions  term_grade_revisions_class_gradebook_id_foreign  FOREIGN KEY (class_gradebook_id) REFERENCES class_gradebooks(id)
term_grade_revisions  term_grade_revisions_enrollment_id_foreign  FOREIGN KEY (enrollment_id) REFERENCES enrollments(id)
term_grade_revisions  term_grade_revisions_pkey  PRIMARY KEY (id)
term_grade_revisions  unique_grade_revision  UNIQUE (class_gradebook_id, enrollment_id, revision)
grade_corrections  grade_corrections_assessment_score_id_foreign  FOREIGN KEY (assessment_score_id) REFERENCES assessment_scores(id)
grade_corrections  grade_corrections_pkey  PRIMARY KEY (id)
grade_corrections  grade_corrections_requested_by_foreign  FOREIGN KEY (requested_by) REFERENCES users(id)
grade_corrections  grade_corrections_reviewed_by_foreign  FOREIGN KEY (reviewed_by) REFERENCES users(id)
final_grade_revisions  final_grade_revisions_first_revision_id_foreign  FOREIGN KEY (first_revision_id) REFERENCES term_grade_revisions(id)
final_grade_revisions  final_grade_revisions_pkey  PRIMARY KEY (id)
final_grade_revisions  final_grade_revisions_second_revision_id_foreign  FOREIGN KEY (second_revision_id) REFERENCES term_grade_revisions(id)
final_grade_revisions  final_grade_revisions_third_revision_id_foreign  FOREIGN KEY (third_revision_id) REFERENCES term_grade_revisions(id)
final_grade_revisions  unique_final_evidence  UNIQUE (first_revision_id, second_revision_id, third_revision_id)
```

## MySQL keys

```text
academic_terms  academic_terms_active_slot_unique  active_slot    
academic_terms  academic_terms_school_year_semester_unique  school_year    
academic_terms  academic_terms_school_year_semester_unique  semester    
academic_terms  PRIMARY  id    
announcements  announcements_created_by_foreign  created_by  users  id
announcements  PRIMARY  id    
assessment_activities  assessment_activities_class_gradebook_id_foreign  class_gradebook_id  class_gradebooks  id
assessment_activities  PRIMARY  id    
assessment_scores  assessment_scores_assessment_activity_id_enrollment_id_unique  assessment_activity_id    
assessment_scores  assessment_scores_assessment_activity_id_enrollment_id_unique  enrollment_id    
assessment_scores  assessment_scores_assessment_activity_id_foreign  assessment_activity_id  assessment_activities  id
assessment_scores  assessment_scores_enrollment_id_foreign  enrollment_id  enrollments  id
assessment_scores  PRIMARY  id    
attendance_monthly_remarks  attendance_monthly_remarks_class_schedule_id_foreign  class_schedule_id  class_schedules  id
attendance_monthly_remarks  attendance_monthly_remarks_enrollment_id_foreign  enrollment_id  enrollments  id
attendance_monthly_remarks  PRIMARY  class_schedule_id    
attendance_monthly_remarks  PRIMARY  month    
attendance_monthly_remarks  PRIMARY  enrollment_id    
audit_logs  PRIMARY  id    
cache  PRIMARY  key    
cache_locks  PRIMARY  key    
cash_reconciliations  cash_reconciliations_cashier_id_business_date_unique  cashier_id    
cash_reconciliations  cash_reconciliations_cashier_id_business_date_unique  business_date    
cash_reconciliations  cash_reconciliations_cashier_id_foreign  cashier_id  users  id
cash_reconciliations  PRIMARY  id    
certificate_events  certificate_events_certificate_id_foreign  certificate_id  driving_certificates  id
certificate_events  certificate_events_user_id_foreign  user_id  users  id
certificate_events  PRIMARY  id    
charge_adjustments  charge_adjustments_charge_id_foreign  charge_id  charges  id
charge_adjustments  charge_adjustments_user_id_foreign  user_id  users  id
charge_adjustments  PRIMARY  id    
charges  charges_course_enrollment_id_foreign  course_enrollment_id  course_enrollments  id
charges  charges_course_enrollment_id_unique  course_enrollment_id    
charges  charges_enrollment_id_foreign  enrollment_id  enrollments  id
charges  charges_enrollment_id_unique  enrollment_id    
charges  PRIMARY  id    
class_gradebooks  class_gradebooks_academic_term_id_foreign  academic_term_id  academic_terms  id
class_gradebooks  class_gradebooks_grading_policy_id_foreign  grading_policy_id  grading_policies  id
class_gradebooks  class_gradebooks_reviewed_by_foreign  reviewed_by  users  id
class_gradebooks  class_gradebooks_section_id_foreign  section_id  sections  id
class_gradebooks  class_gradebooks_subject_id_foreign  subject_id  subjects  id
class_gradebooks  class_gradebooks_submitted_by_foreign  submitted_by  users  id
class_gradebooks  PRIMARY  id    
class_gradebooks  unique_class_period  academic_term_id    
class_gradebooks  unique_class_period  section_id    
class_gradebooks  unique_class_period  subject_id    
class_gradebooks  unique_class_period  grading_period    
class_schedules  class_schedules_academic_term_id_foreign  academic_term_id  academic_terms  id
class_schedules  class_schedules_room_id_foreign  room_id  rooms  id
class_schedules  class_schedules_section_id_foreign  section_id  sections  id
class_schedules  class_schedules_subject_id_foreign  subject_id  subjects  id
class_schedules  class_schedules_teacher_id_foreign  teacher_id  teachers  user_id
class_schedules  PRIMARY  id    
course_enrollments  course_enrollments_course_id_foreign  course_id  courses  id
course_enrollments  course_enrollments_reviewed_by_foreign  reviewed_by  users  id
course_enrollments  course_enrollments_trainee_id_foreign  trainee_id  trainees  id
course_enrollments  PRIMARY  id    
courses  courses_code_unique  code    
courses  PRIMARY  id    
documents  documents_reviewed_by_foreign  reviewed_by  users  id
documents  documents_uploaded_by_foreign  uploaded_by  users  id
documents  PRIMARY  id    
driving_assessments  driving_assessments_corrects_id_foreign  corrects_id  driving_assessments  id
driving_assessments  driving_assessments_corrects_id_unique  corrects_id    
driving_assessments  driving_assessments_course_enrollment_id_foreign  course_enrollment_id  course_enrollments  id
driving_assessments  driving_assessments_recorded_by_foreign  recorded_by  users  id
driving_assessments  PRIMARY  id    
driving_certificates  driving_certificates_assessment_id_foreign  assessment_id  driving_assessments  id
driving_certificates  driving_certificates_course_enrollment_id_foreign  course_enrollment_id  course_enrollments  id
driving_certificates  driving_certificates_issued_by_foreign  issued_by  users  id
driving_certificates  driving_certificates_number_unique  number    
driving_certificates  PRIMARY  id    
enrollment_fee_reviews  PRIMARY  enrollment_id    
enrollments  enrollments_academic_term_id_foreign  academic_term_id  academic_terms  id
enrollments  enrollments_reviewed_by_foreign  reviewed_by  users  id
enrollments  enrollments_section_id_foreign  section_id  sections  id
enrollments  enrollments_student_id_academic_term_id_unique  student_id    
enrollments  enrollments_student_id_academic_term_id_unique  academic_term_id    
enrollments  enrollments_student_id_foreign  student_id  students  id
enrollments  PRIMARY  id    
final_grade_revisions  final_grade_revisions_first_revision_id_foreign  first_revision_id  term_grade_revisions  id
final_grade_revisions  final_grade_revisions_second_revision_id_foreign  second_revision_id  term_grade_revisions  id
final_grade_revisions  final_grade_revisions_third_revision_id_foreign  third_revision_id  term_grade_revisions  id
final_grade_revisions  PRIMARY  id    
final_grade_revisions  unique_final_evidence  first_revision_id    
final_grade_revisions  unique_final_evidence  second_revision_id    
final_grade_revisions  unique_final_evidence  third_revision_id    
financial_migration_totals  PRIMARY  department    
financial_requests  financial_requests_approved_by_foreign  approved_by  users  id
financial_requests  financial_requests_charge_id_foreign  charge_id  charges  id
financial_requests  financial_requests_payment_id_foreign  payment_id  payments  id
financial_requests  financial_requests_requested_by_foreign  requested_by  users  id
financial_requests  financial_requests_student_id_foreign  student_id  students  id
financial_requests  financial_requests_trainee_id_foreign  trainee_id  trainees  id
financial_requests  PRIMARY  id    
grade_corrections  grade_corrections_assessment_score_id_foreign  assessment_score_id  assessment_scores  id
grade_corrections  grade_corrections_requested_by_foreign  requested_by  users  id
grade_corrections  grade_corrections_reviewed_by_foreign  reviewed_by  users  id
grade_corrections  PRIMARY  id    
grades  grades_enrollment_id_foreign  enrollment_id  enrollments  id
grades  grades_enrollment_id_subject_id_period_unique  enrollment_id    
grades  grades_enrollment_id_subject_id_period_unique  subject_id    
grades  grades_enrollment_id_subject_id_period_unique  period    
grades  grades_subject_id_foreign  subject_id  subjects  id
grades  PRIMARY  id    
grading_classifications  grading_classifications_grading_policy_id_code_unique  grading_policy_id    
grading_classifications  grading_classifications_grading_policy_id_code_unique  code    
grading_classifications  grading_classifications_grading_policy_id_foreign  grading_policy_id  grading_policies  id
grading_classifications  PRIMARY  id    
grading_component_weights  grading_component_weights_grading_classification_id_foreign  grading_classification_id  grading_classifications  id
grading_component_weights  PRIMARY  id    
grading_component_weights  unique_grading_weight  grading_classification_id    
grading_component_weights  unique_grading_weight  component    
grading_policies  grading_policies_version_unique  version    
grading_policies  PRIMARY  id    
grading_transmutations  grading_transmutations_grading_policy_id_foreign  grading_policy_id  grading_policies  id
grading_transmutations  grading_transmutations_grading_policy_id_grade_unique  grading_policy_id    
grading_transmutations  grading_transmutations_grading_policy_id_grade_unique  grade    
grading_transmutations  PRIMARY  id    
instructors  instructors_user_id_foreign  user_id  users  id
instructors  PRIMARY  id    
learner_notices  learner_notices_recipient_id_foreign  recipient_id  users  id
learner_notices  learner_notices_sender_id_foreign  sender_id  users  id
learner_notices  PRIMARY  id    
migrations  PRIMARY  id    
payment_allocations  payment_allocations_charge_id_foreign  charge_id  charges  id
payment_allocations  payment_allocations_event_id_charge_id_unique  event_id    
payment_allocations  payment_allocations_event_id_charge_id_unique  charge_id    
payment_allocations  payment_allocations_event_id_foreign  event_id  payment_events  id
payment_allocations  payment_allocations_payment_id_foreign  payment_id  payments  id
payment_allocations  PRIMARY  id    
payment_events  payment_events_cashier_id_foreign  cashier_id  users  id
payment_events  payment_events_payment_id_foreign  payment_id  payments  id
payment_events  payment_events_request_key_unique  request_key    
payment_events  payment_events_user_id_foreign  user_id  users  id
payment_events  PRIMARY  id    
payments  payments_approved_by_foreign  approved_by  users  id
payments  payments_or_number_unique  or_number    
payments  payments_received_by_foreign  received_by  users  id
payments  payments_requested_by_foreign  requested_by  users  id
payments  PRIMARY  id    
permission_role  permission_role_permission_id_foreign  permission_id  permissions  id
permission_role  permission_role_role_id_foreign  role_id  roles  id
permission_role  PRIMARY  role_id    
permission_role  PRIMARY  permission_id    
permissions  permissions_name_unique  name    
permissions  PRIMARY  id    
persons  PRIMARY  id    
receipt_counter  PRIMARY  id    
record_corrections  PRIMARY  id    
record_corrections  record_corrections_requested_by_foreign  requested_by  users  id
record_corrections  record_corrections_reviewed_by_foreign  reviewed_by  users  id
role_user  PRIMARY  user_id    
role_user  PRIMARY  role_id    
role_user  role_user_role_id_foreign  role_id  roles  id
role_user  role_user_user_id_foreign  user_id  users  id
roles  PRIMARY  id    
roles  roles_name_unique  name    
rooms  PRIMARY  id    
rooms  rooms_code_unique  code    
schedule_notices  PRIMARY  id    
schedule_notices  schedule_notices_user_id_foreign  user_id  users  id
sections  PRIMARY  id    
sections  sections_adviser_id_foreign  adviser_id  teachers  user_id
sections  sections_room_id_foreign  room_id  rooms  id
sessions  PRIMARY  id    
shared_profiles  PRIMARY  id    
shared_profiles  shared_profiles_linked_by_foreign  linked_by  users  id
shared_profiles  shared_profiles_student_id_foreign  student_id  students  id
shared_profiles  shared_profiles_student_id_unique  student_id    
shared_profiles  shared_profiles_trainee_id_foreign  trainee_id  trainees  id
shared_profiles  shared_profiles_trainee_id_unique  trainee_id    
student_attendances  attendance_unique  enrollment_id    
student_attendances  attendance_unique  class_schedule_id    
student_attendances  attendance_unique  date    
student_attendances  PRIMARY  id    
student_attendances  student_attendances_attendance_verified_by_foreign  attendance_verified_by  users  id
student_attendances  student_attendances_class_schedule_id_foreign  class_schedule_id  class_schedules  id
student_attendances  student_attendances_enrollment_id_foreign  enrollment_id  enrollments  id
students  PRIMARY  id    
students  students_lrn_unique  lrn    
students  students_person_id_foreign  person_id  persons  id
students  students_person_id_unique  person_id    
students  students_user_id_foreign  user_id  users  id
subjects  PRIMARY  id    
subjects  subjects_code_unique  code    
tdc_batches  PRIMARY  id    
tdc_batches  tdc_batches_code_unique  code    
tdc_batches  tdc_batches_course_id_foreign  course_id  courses  id
tdc_batches  tdc_batches_instructor_id_foreign  instructor_id  instructors  id
tdc_lectures  PRIMARY  id    
tdc_lectures  tdc_lectures_batch_id_foreign  batch_id  tdc_batches  id
tdc_lectures  tdc_lectures_room_id_foreign  room_id  rooms  id
tdc_memberships  PRIMARY  id    
tdc_memberships  tdc_memberships_batch_id_course_enrollment_id_unique  batch_id    
tdc_memberships  tdc_memberships_batch_id_course_enrollment_id_unique  course_enrollment_id    
tdc_memberships  tdc_memberships_batch_id_foreign  batch_id  tdc_batches  id
tdc_memberships  tdc_memberships_course_enrollment_id_foreign  course_enrollment_id  course_enrollments  id
teachers  PRIMARY  user_id    
teachers  teachers_user_id_foreign  user_id  users  id
term_grade_revisions  PRIMARY  id    
term_grade_revisions  term_grade_revisions_approved_by_foreign  approved_by  users  id
term_grade_revisions  term_grade_revisions_class_gradebook_id_foreign  class_gradebook_id  class_gradebooks  id
term_grade_revisions  term_grade_revisions_enrollment_id_foreign  enrollment_id  enrollments  id
term_grade_revisions  unique_grade_revision  class_gradebook_id    
term_grade_revisions  unique_grade_revision  enrollment_id    
term_grade_revisions  unique_grade_revision  revision    
trainees  PRIMARY  id    
trainees  trainees_person_id_foreign  person_id  persons  id
trainees  trainees_person_id_unique  person_id    
trainees  trainees_user_id_foreign  user_id  users  id
training_sessions  one_attendee_per_lecture  lecture_id    
training_sessions  one_attendee_per_lecture  course_enrollment_id    
training_sessions  PRIMARY  id    
training_sessions  training_sessions_attendance_verified_by_foreign  attendance_verified_by  users  id
training_sessions  training_sessions_course_enrollment_id_foreign  course_enrollment_id  course_enrollments  id
training_sessions  training_sessions_instructor_id_foreign  instructor_id  instructors  id
training_sessions  training_sessions_lecture_id_foreign  lecture_id  tdc_lectures  id
training_sessions  training_sessions_vehicle_id_foreign  vehicle_id  vehicles  id
users  PRIMARY  id    
users  users_email_unique  email    
users  users_google_id_unique  google_id    
vehicles  PRIMARY  id    
vehicles  vehicles_plate_no_unique  plate_no    
```

## MySQL FK actions

```text
announcements  announcements_created_by_foreign  NO ACTION  SET NULL
assessment_activities  assessment_activities_class_gradebook_id_foreign  NO ACTION  NO ACTION
assessment_scores  assessment_scores_assessment_activity_id_foreign  NO ACTION  NO ACTION
assessment_scores  assessment_scores_enrollment_id_foreign  NO ACTION  NO ACTION
attendance_monthly_remarks  attendance_monthly_remarks_class_schedule_id_foreign  NO ACTION  CASCADE
attendance_monthly_remarks  attendance_monthly_remarks_enrollment_id_foreign  NO ACTION  CASCADE
cash_reconciliations  cash_reconciliations_cashier_id_foreign  NO ACTION  RESTRICT
certificate_events  certificate_events_certificate_id_foreign  NO ACTION  NO ACTION
certificate_events  certificate_events_user_id_foreign  NO ACTION  NO ACTION
charge_adjustments  charge_adjustments_charge_id_foreign  NO ACTION  RESTRICT
charge_adjustments  charge_adjustments_user_id_foreign  NO ACTION  NO ACTION
charges  charges_course_enrollment_id_foreign  NO ACTION  RESTRICT
charges  charges_enrollment_id_foreign  NO ACTION  SET NULL
class_gradebooks  class_gradebooks_academic_term_id_foreign  NO ACTION  NO ACTION
class_gradebooks  class_gradebooks_grading_policy_id_foreign  NO ACTION  NO ACTION
class_gradebooks  class_gradebooks_reviewed_by_foreign  NO ACTION  NO ACTION
class_gradebooks  class_gradebooks_section_id_foreign  NO ACTION  NO ACTION
class_gradebooks  class_gradebooks_subject_id_foreign  NO ACTION  NO ACTION
class_gradebooks  class_gradebooks_submitted_by_foreign  NO ACTION  NO ACTION
class_schedules  class_schedules_academic_term_id_foreign  NO ACTION  RESTRICT
class_schedules  class_schedules_room_id_foreign  NO ACTION  RESTRICT
class_schedules  class_schedules_section_id_foreign  NO ACTION  CASCADE
class_schedules  class_schedules_subject_id_foreign  NO ACTION  RESTRICT
class_schedules  class_schedules_teacher_id_foreign  NO ACTION  RESTRICT
course_enrollments  course_enrollments_course_id_foreign  NO ACTION  RESTRICT
course_enrollments  course_enrollments_reviewed_by_foreign  NO ACTION  SET NULL
course_enrollments  course_enrollments_trainee_id_foreign  NO ACTION  CASCADE
documents  documents_reviewed_by_foreign  NO ACTION  SET NULL
documents  documents_uploaded_by_foreign  NO ACTION  SET NULL
driving_assessments  driving_assessments_corrects_id_foreign  NO ACTION  NO ACTION
driving_assessments  driving_assessments_course_enrollment_id_foreign  NO ACTION  NO ACTION
driving_assessments  driving_assessments_recorded_by_foreign  NO ACTION  NO ACTION
driving_certificates  driving_certificates_assessment_id_foreign  NO ACTION  NO ACTION
driving_certificates  driving_certificates_course_enrollment_id_foreign  NO ACTION  NO ACTION
driving_certificates  driving_certificates_issued_by_foreign  NO ACTION  NO ACTION
enrollments  enrollments_academic_term_id_foreign  NO ACTION  RESTRICT
enrollments  enrollments_reviewed_by_foreign  NO ACTION  SET NULL
enrollments  enrollments_section_id_foreign  NO ACTION  RESTRICT
enrollments  enrollments_student_id_foreign  NO ACTION  CASCADE
final_grade_revisions  final_grade_revisions_first_revision_id_foreign  NO ACTION  NO ACTION
final_grade_revisions  final_grade_revisions_second_revision_id_foreign  NO ACTION  NO ACTION
final_grade_revisions  final_grade_revisions_third_revision_id_foreign  NO ACTION  NO ACTION
financial_requests  financial_requests_approved_by_foreign  NO ACTION  RESTRICT
financial_requests  financial_requests_charge_id_foreign  NO ACTION  RESTRICT
financial_requests  financial_requests_payment_id_foreign  NO ACTION  RESTRICT
financial_requests  financial_requests_requested_by_foreign  NO ACTION  RESTRICT
financial_requests  financial_requests_student_id_foreign  NO ACTION  RESTRICT
financial_requests  financial_requests_trainee_id_foreign  NO ACTION  RESTRICT
grade_corrections  grade_corrections_assessment_score_id_foreign  NO ACTION  NO ACTION
grade_corrections  grade_corrections_requested_by_foreign  NO ACTION  NO ACTION
grade_corrections  grade_corrections_reviewed_by_foreign  NO ACTION  NO ACTION
grades  grades_enrollment_id_foreign  NO ACTION  CASCADE
grades  grades_subject_id_foreign  NO ACTION  CASCADE
grading_classifications  grading_classifications_grading_policy_id_foreign  NO ACTION  NO ACTION
grading_component_weights  grading_component_weights_grading_classification_id_foreign  NO ACTION  NO ACTION
grading_transmutations  grading_transmutations_grading_policy_id_foreign  NO ACTION  NO ACTION
instructors  instructors_user_id_foreign  NO ACTION  SET NULL
learner_notices  learner_notices_recipient_id_foreign  NO ACTION  CASCADE
learner_notices  learner_notices_sender_id_foreign  NO ACTION  SET NULL
payment_allocations  payment_allocations_charge_id_foreign  NO ACTION  RESTRICT
payment_allocations  payment_allocations_event_id_foreign  NO ACTION  RESTRICT
payment_allocations  payment_allocations_payment_id_foreign  NO ACTION  RESTRICT
payment_events  payment_events_cashier_id_foreign  NO ACTION  NO ACTION
payment_events  payment_events_payment_id_foreign  NO ACTION  RESTRICT
payment_events  payment_events_user_id_foreign  NO ACTION  NO ACTION
payments  payments_approved_by_foreign  NO ACTION  RESTRICT
payments  payments_received_by_foreign  NO ACTION  SET NULL
payments  payments_requested_by_foreign  NO ACTION  RESTRICT
permission_role  permission_role_permission_id_foreign  NO ACTION  NO ACTION
permission_role  permission_role_role_id_foreign  NO ACTION  NO ACTION
record_corrections  record_corrections_requested_by_foreign  NO ACTION  RESTRICT
record_corrections  record_corrections_reviewed_by_foreign  NO ACTION  RESTRICT
role_user  role_user_role_id_foreign  NO ACTION  RESTRICT
role_user  role_user_user_id_foreign  NO ACTION  CASCADE
schedule_notices  schedule_notices_user_id_foreign  NO ACTION  CASCADE
sections  sections_adviser_id_foreign  NO ACTION  RESTRICT
sections  sections_room_id_foreign  NO ACTION  RESTRICT
shared_profiles  shared_profiles_linked_by_foreign  NO ACTION  SET NULL
shared_profiles  shared_profiles_student_id_foreign  NO ACTION  CASCADE
shared_profiles  shared_profiles_trainee_id_foreign  NO ACTION  CASCADE
student_attendances  student_attendances_attendance_verified_by_foreign  NO ACTION  SET NULL
student_attendances  student_attendances_class_schedule_id_foreign  NO ACTION  CASCADE
student_attendances  student_attendances_enrollment_id_foreign  NO ACTION  CASCADE
students  students_person_id_foreign  NO ACTION  RESTRICT
students  students_user_id_foreign  NO ACTION  SET NULL
tdc_batches  tdc_batches_course_id_foreign  NO ACTION  NO ACTION
tdc_batches  tdc_batches_instructor_id_foreign  NO ACTION  NO ACTION
tdc_lectures  tdc_lectures_batch_id_foreign  NO ACTION  NO ACTION
tdc_lectures  tdc_lectures_room_id_foreign  NO ACTION  NO ACTION
tdc_memberships  tdc_memberships_batch_id_foreign  NO ACTION  NO ACTION
tdc_memberships  tdc_memberships_course_enrollment_id_foreign  NO ACTION  NO ACTION
teachers  teachers_user_id_foreign  NO ACTION  RESTRICT
term_grade_revisions  term_grade_revisions_approved_by_foreign  NO ACTION  NO ACTION
term_grade_revisions  term_grade_revisions_class_gradebook_id_foreign  NO ACTION  NO ACTION
term_grade_revisions  term_grade_revisions_enrollment_id_foreign  NO ACTION  NO ACTION
trainees  trainees_person_id_foreign  NO ACTION  RESTRICT
trainees  trainees_user_id_foreign  NO ACTION  SET NULL
training_sessions  training_sessions_attendance_verified_by_foreign  NO ACTION  SET NULL
training_sessions  training_sessions_course_enrollment_id_foreign  NO ACTION  CASCADE
training_sessions  training_sessions_instructor_id_foreign  NO ACTION  RESTRICT
training_sessions  training_sessions_lecture_id_foreign  NO ACTION  NO ACTION
training_sessions  training_sessions_vehicle_id_foreign  NO ACTION  SET NULL
```

## MySQL checks

```text
```

## PostgreSQL indexes

```text
CREATE UNIQUE INDEX academic_terms_active_slot_unique ON public.academic_terms USING btree (active_slot)
CREATE UNIQUE INDEX academic_terms_pkey ON public.academic_terms USING btree (id)
CREATE UNIQUE INDEX academic_terms_school_year_semester_unique ON public.academic_terms USING btree (school_year, semester)
CREATE UNIQUE INDEX announcements_pkey ON public.announcements USING btree (id)
CREATE UNIQUE INDEX assessment_activities_pkey ON public.assessment_activities USING btree (id)
CREATE UNIQUE INDEX assessment_scores_assessment_activity_id_enrollment_id_unique ON public.assessment_scores USING btree (assessment_activity_id, enrollment_id)
CREATE UNIQUE INDEX assessment_scores_pkey ON public.assessment_scores USING btree (id)
CREATE UNIQUE INDEX attendance_monthly_remarks_pkey ON public.attendance_monthly_remarks USING btree (class_schedule_id, month, enrollment_id)
CREATE INDEX audit_logs_action_index ON public.audit_logs USING btree (action)
CREATE INDEX audit_logs_created_at_index ON public.audit_logs USING btree (created_at)
CREATE INDEX audit_logs_module_index ON public.audit_logs USING btree (module)
CREATE UNIQUE INDEX audit_logs_pkey ON public.audit_logs USING btree (id)
CREATE INDEX audit_logs_user_id_index ON public.audit_logs USING btree (user_id)
CREATE UNIQUE INDEX cache_pkey ON public.cache USING btree (key)
CREATE UNIQUE INDEX cache_locks_pkey ON public.cache_locks USING btree (key)
CREATE UNIQUE INDEX cash_reconciliations_cashier_id_business_date_unique ON public.cash_reconciliations USING btree (cashier_id, business_date)
CREATE UNIQUE INDEX cash_reconciliations_pkey ON public.cash_reconciliations USING btree (id)
CREATE UNIQUE INDEX certificate_events_pkey ON public.certificate_events USING btree (id)
CREATE UNIQUE INDEX charge_adjustments_pkey ON public.charge_adjustments USING btree (id)
CREATE UNIQUE INDEX charges_course_enrollment_id_unique ON public.charges USING btree (course_enrollment_id)
CREATE UNIQUE INDEX charges_enrollment_id_unique ON public.charges USING btree (enrollment_id)
CREATE INDEX charges_payable_type_payable_id_index ON public.charges USING btree (payable_type, payable_id)
CREATE UNIQUE INDEX charges_pkey ON public.charges USING btree (id)
CREATE UNIQUE INDEX class_gradebooks_pkey ON public.class_gradebooks USING btree (id)
CREATE UNIQUE INDEX unique_class_period ON public.class_gradebooks USING btree (academic_term_id, section_id, subject_id, grading_period)
CREATE UNIQUE INDEX class_schedules_pkey ON public.class_schedules USING btree (id)
CREATE INDEX schedule_day_room_term ON public.class_schedules USING btree (day, room_id, academic_term_id)
CREATE INDEX schedule_day_section_term ON public.class_schedules USING btree (day, section_id, academic_term_id)
CREATE INDEX schedule_day_teacher_term ON public.class_schedules USING btree (day, teacher_id, academic_term_id)
CREATE UNIQUE INDEX course_enrollments_pkey ON public.course_enrollments USING btree (id)
CREATE INDEX course_enrollments_review_status_index ON public.course_enrollments USING btree (review_status)
CREATE UNIQUE INDEX courses_code_unique ON public.courses USING btree (code)
CREATE UNIQUE INDEX courses_pkey ON public.courses USING btree (id)
CREATE INDEX documents_documentable_type_documentable_id_index ON public.documents USING btree (documentable_type, documentable_id)
CREATE UNIQUE INDEX documents_pkey ON public.documents USING btree (id)
CREATE INDEX documents_review_status_index ON public.documents USING btree (review_status)
CREATE UNIQUE INDEX driving_assessments_corrects_id_unique ON public.driving_assessments USING btree (corrects_id)
CREATE UNIQUE INDEX driving_assessments_pkey ON public.driving_assessments USING btree (id)
CREATE UNIQUE INDEX driving_certificates_number_unique ON public.driving_certificates USING btree (number)
CREATE UNIQUE INDEX driving_certificates_pkey ON public.driving_certificates USING btree (id)
CREATE UNIQUE INDEX enrollment_fee_reviews_pkey ON public.enrollment_fee_reviews USING btree (enrollment_id)
CREATE UNIQUE INDEX enrollments_pkey ON public.enrollments USING btree (id)
CREATE INDEX enrollments_review_status_index ON public.enrollments USING btree (review_status)
CREATE UNIQUE INDEX enrollments_student_id_academic_term_id_unique ON public.enrollments USING btree (student_id, academic_term_id)
CREATE UNIQUE INDEX final_grade_revisions_pkey ON public.final_grade_revisions USING btree (id)
CREATE UNIQUE INDEX unique_final_evidence ON public.final_grade_revisions USING btree (first_revision_id, second_revision_id, third_revision_id)
CREATE UNIQUE INDEX financial_migration_totals_pkey ON public.financial_migration_totals USING btree (department)
CREATE UNIQUE INDEX financial_requests_pkey ON public.financial_requests USING btree (id)
CREATE UNIQUE INDEX grade_corrections_pkey ON public.grade_corrections USING btree (id)
CREATE UNIQUE INDEX grades_enrollment_id_subject_id_period_unique ON public.grades USING btree (enrollment_id, subject_id, period)
CREATE UNIQUE INDEX grades_pkey ON public.grades USING btree (id)
CREATE UNIQUE INDEX grading_classifications_grading_policy_id_code_unique ON public.grading_classifications USING btree (grading_policy_id, code)
CREATE UNIQUE INDEX grading_classifications_pkey ON public.grading_classifications USING btree (id)
CREATE UNIQUE INDEX grading_component_weights_pkey ON public.grading_component_weights USING btree (id)
CREATE UNIQUE INDEX unique_grading_weight ON public.grading_component_weights USING btree (grading_classification_id, component)
CREATE UNIQUE INDEX grading_policies_pkey ON public.grading_policies USING btree (id)
CREATE UNIQUE INDEX grading_policies_version_unique ON public.grading_policies USING btree (version)
CREATE UNIQUE INDEX grading_transmutations_grading_policy_id_grade_unique ON public.grading_transmutations USING btree (grading_policy_id, grade)
CREATE UNIQUE INDEX grading_transmutations_pkey ON public.grading_transmutations USING btree (id)
CREATE UNIQUE INDEX instructors_pkey ON public.instructors USING btree (id)
CREATE UNIQUE INDEX learner_notices_pkey ON public.learner_notices USING btree (id)
CREATE INDEX learner_notices_recipient_id_id_index ON public.learner_notices USING btree (recipient_id, id)
CREATE INDEX learner_notices_sender_id_id_index ON public.learner_notices USING btree (sender_id, id)
CREATE UNIQUE INDEX migrations_pkey ON public.migrations USING btree (id)
CREATE UNIQUE INDEX payment_allocations_event_id_charge_id_unique ON public.payment_allocations USING btree (event_id, charge_id)
CREATE UNIQUE INDEX payment_allocations_pkey ON public.payment_allocations USING btree (id)
CREATE UNIQUE INDEX payment_events_pkey ON public.payment_events USING btree (id)
CREATE UNIQUE INDEX payment_events_request_key_unique ON public.payment_events USING btree (request_key)
CREATE UNIQUE INDEX payments_or_number_unique ON public.payments USING btree (or_number)
CREATE INDEX payments_payable_type_payable_id_index ON public.payments USING btree (payable_type, payable_id)
CREATE UNIQUE INDEX payments_pkey ON public.payments USING btree (id)
CREATE INDEX payments_received_by_paid_at_index ON public.payments USING btree (received_by, paid_at)
CREATE UNIQUE INDEX permission_role_pkey ON public.permission_role USING btree (role_id, permission_id)
CREATE UNIQUE INDEX permissions_name_unique ON public.permissions USING btree (name)
CREATE UNIQUE INDEX permissions_pkey ON public.permissions USING btree (id)
CREATE INDEX persons_last_name_first_name_index ON public.persons USING btree (last_name, first_name)
CREATE UNIQUE INDEX persons_pkey ON public.persons USING btree (id)
CREATE UNIQUE INDEX receipt_counter_pkey ON public.receipt_counter USING btree (id)
CREATE INDEX record_corrections_learner_type_learner_id_index ON public.record_corrections USING btree (learner_type, learner_id)
CREATE UNIQUE INDEX record_corrections_pkey ON public.record_corrections USING btree (id)
CREATE INDEX record_corrections_status_index ON public.record_corrections USING btree (status)
CREATE UNIQUE INDEX role_user_pkey ON public.role_user USING btree (user_id, role_id)
CREATE UNIQUE INDEX roles_name_unique ON public.roles USING btree (name)
CREATE UNIQUE INDEX roles_pkey ON public.roles USING btree (id)
CREATE UNIQUE INDEX rooms_code_unique ON public.rooms USING btree (code)
CREATE UNIQUE INDEX rooms_pkey ON public.rooms USING btree (id)
CREATE UNIQUE INDEX schedule_notices_pkey ON public.schedule_notices USING btree (id)
CREATE INDEX schedule_notices_user_id_id_index ON public.schedule_notices USING btree (user_id, id)
CREATE UNIQUE INDEX sections_pkey ON public.sections USING btree (id)
CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity)
CREATE UNIQUE INDEX sessions_pkey ON public.sessions USING btree (id)
CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id)
CREATE UNIQUE INDEX shared_profiles_pkey ON public.shared_profiles USING btree (id)
CREATE UNIQUE INDEX shared_profiles_student_id_unique ON public.shared_profiles USING btree (student_id)
CREATE UNIQUE INDEX shared_profiles_trainee_id_unique ON public.shared_profiles USING btree (trainee_id)
CREATE UNIQUE INDEX attendance_unique ON public.student_attendances USING btree (enrollment_id, class_schedule_id, date)
CREATE UNIQUE INDEX student_attendances_pkey ON public.student_attendances USING btree (id)
CREATE UNIQUE INDEX students_lrn_unique ON public.students USING btree (lrn)
CREATE UNIQUE INDEX students_person_id_unique ON public.students USING btree (person_id)
CREATE UNIQUE INDEX students_pkey ON public.students USING btree (id)
CREATE UNIQUE INDEX subjects_code_unique ON public.subjects USING btree (code)
CREATE UNIQUE INDEX subjects_pkey ON public.subjects USING btree (id)
CREATE UNIQUE INDEX tdc_batches_code_unique ON public.tdc_batches USING btree (code)
CREATE UNIQUE INDEX tdc_batches_pkey ON public.tdc_batches USING btree (id)
CREATE UNIQUE INDEX tdc_lectures_pkey ON public.tdc_lectures USING btree (id)
CREATE INDEX tdc_lectures_room_id_session_date_index ON public.tdc_lectures USING btree (room_id, session_date)
CREATE UNIQUE INDEX tdc_memberships_batch_id_course_enrollment_id_unique ON public.tdc_memberships USING btree (batch_id, course_enrollment_id)
CREATE UNIQUE INDEX tdc_memberships_pkey ON public.tdc_memberships USING btree (id)
CREATE UNIQUE INDEX teachers_pkey ON public.teachers USING btree (user_id)
CREATE UNIQUE INDEX term_grade_revisions_pkey ON public.term_grade_revisions USING btree (id)
CREATE UNIQUE INDEX unique_grade_revision ON public.term_grade_revisions USING btree (class_gradebook_id, enrollment_id, revision)
CREATE UNIQUE INDEX trainees_person_id_unique ON public.trainees USING btree (person_id)
CREATE UNIQUE INDEX trainees_pkey ON public.trainees USING btree (id)
CREATE UNIQUE INDEX one_attendee_per_lecture ON public.training_sessions USING btree (lecture_id, course_enrollment_id)
CREATE UNIQUE INDEX training_sessions_pkey ON public.training_sessions USING btree (id)
CREATE UNIQUE INDEX users_email_unique ON public.users USING btree (email)
CREATE UNIQUE INDEX users_google_id_unique ON public.users USING btree (google_id)
CREATE UNIQUE INDEX users_pkey ON public.users USING btree (id)
CREATE UNIQUE INDEX vehicles_pkey ON public.vehicles USING btree (id)
CREATE UNIQUE INDEX vehicles_plate_no_unique ON public.vehicles USING btree (plate_no)
```

## MySQL indexes

```text
academic_terms  academic_terms_active_slot_unique  active_slot
academic_terms  academic_terms_school_year_semester_unique  school_year,semester
academic_terms  PRIMARY  id
announcements  announcements_created_by_foreign  created_by
announcements  PRIMARY  id
assessment_activities  assessment_activities_class_gradebook_id_foreign  class_gradebook_id
assessment_activities  PRIMARY  id
assessment_scores  assessment_scores_assessment_activity_id_enrollment_id_unique  assessment_activity_id,enrollment_id
assessment_scores  assessment_scores_enrollment_id_foreign  enrollment_id
assessment_scores  PRIMARY  id
attendance_monthly_remarks  attendance_monthly_remarks_enrollment_id_foreign  enrollment_id
attendance_monthly_remarks  PRIMARY  class_schedule_id,month,enrollment_id
audit_logs  audit_logs_action_index  action
audit_logs  audit_logs_created_at_index  created_at
audit_logs  audit_logs_module_index  module
audit_logs  audit_logs_user_id_index  user_id
audit_logs  PRIMARY  id
cache  PRIMARY  key
cache_locks  PRIMARY  key
cash_reconciliations  cash_reconciliations_cashier_id_business_date_unique  cashier_id,business_date
cash_reconciliations  PRIMARY  id
certificate_events  certificate_events_certificate_id_foreign  certificate_id
certificate_events  certificate_events_user_id_foreign  user_id
certificate_events  PRIMARY  id
charge_adjustments  charge_adjustments_charge_id_foreign  charge_id
charge_adjustments  charge_adjustments_user_id_foreign  user_id
charge_adjustments  PRIMARY  id
charges  charges_course_enrollment_id_unique  course_enrollment_id
charges  charges_enrollment_id_unique  enrollment_id
charges  charges_payable_type_payable_id_index  payable_type,payable_id
charges  PRIMARY  id
class_gradebooks  class_gradebooks_grading_policy_id_foreign  grading_policy_id
class_gradebooks  class_gradebooks_reviewed_by_foreign  reviewed_by
class_gradebooks  class_gradebooks_section_id_foreign  section_id
class_gradebooks  class_gradebooks_subject_id_foreign  subject_id
class_gradebooks  class_gradebooks_submitted_by_foreign  submitted_by
class_gradebooks  PRIMARY  id
class_gradebooks  unique_class_period  academic_term_id,section_id,subject_id,grading_period
class_schedules  class_schedules_academic_term_id_foreign  academic_term_id
class_schedules  class_schedules_room_id_foreign  room_id
class_schedules  class_schedules_section_id_foreign  section_id
class_schedules  class_schedules_subject_id_foreign  subject_id
class_schedules  class_schedules_teacher_id_foreign  teacher_id
class_schedules  PRIMARY  id
class_schedules  schedule_day_room_term  day,room_id,academic_term_id
class_schedules  schedule_day_section_term  day,section_id,academic_term_id
class_schedules  schedule_day_teacher_term  day,teacher_id,academic_term_id
course_enrollments  course_enrollments_course_id_foreign  course_id
course_enrollments  course_enrollments_review_status_index  review_status
course_enrollments  course_enrollments_reviewed_by_foreign  reviewed_by
course_enrollments  course_enrollments_trainee_id_foreign  trainee_id
course_enrollments  PRIMARY  id
courses  courses_code_unique  code
courses  PRIMARY  id
documents  documents_documentable_type_documentable_id_index  documentable_type,documentable_id
documents  documents_review_status_index  review_status
documents  documents_reviewed_by_foreign  reviewed_by
documents  documents_uploaded_by_foreign  uploaded_by
documents  PRIMARY  id
driving_assessments  driving_assessments_corrects_id_unique  corrects_id
driving_assessments  driving_assessments_course_enrollment_id_foreign  course_enrollment_id
driving_assessments  driving_assessments_recorded_by_foreign  recorded_by
driving_assessments  PRIMARY  id
driving_certificates  driving_certificates_assessment_id_foreign  assessment_id
driving_certificates  driving_certificates_course_enrollment_id_foreign  course_enrollment_id
driving_certificates  driving_certificates_issued_by_foreign  issued_by
driving_certificates  driving_certificates_number_unique  number
driving_certificates  PRIMARY  id
enrollment_fee_reviews  PRIMARY  enrollment_id
enrollments  enrollments_academic_term_id_foreign  academic_term_id
enrollments  enrollments_review_status_index  review_status
enrollments  enrollments_reviewed_by_foreign  reviewed_by
enrollments  enrollments_section_id_foreign  section_id
enrollments  enrollments_student_id_academic_term_id_unique  student_id,academic_term_id
enrollments  PRIMARY  id
final_grade_revisions  final_grade_revisions_second_revision_id_foreign  second_revision_id
final_grade_revisions  final_grade_revisions_third_revision_id_foreign  third_revision_id
final_grade_revisions  PRIMARY  id
final_grade_revisions  unique_final_evidence  first_revision_id,second_revision_id,third_revision_id
financial_migration_totals  PRIMARY  department
financial_requests  financial_requests_approved_by_foreign  approved_by
financial_requests  financial_requests_charge_id_foreign  charge_id
financial_requests  financial_requests_payment_id_foreign  payment_id
financial_requests  financial_requests_requested_by_foreign  requested_by
financial_requests  financial_requests_student_id_foreign  student_id
financial_requests  financial_requests_trainee_id_foreign  trainee_id
financial_requests  PRIMARY  id
grade_corrections  grade_corrections_assessment_score_id_foreign  assessment_score_id
grade_corrections  grade_corrections_requested_by_foreign  requested_by
grade_corrections  grade_corrections_reviewed_by_foreign  reviewed_by
grade_corrections  PRIMARY  id
grades  grades_enrollment_id_subject_id_period_unique  enrollment_id,subject_id,period
grades  grades_subject_id_foreign  subject_id
grades  PRIMARY  id
grading_classifications  grading_classifications_grading_policy_id_code_unique  grading_policy_id,code
grading_classifications  PRIMARY  id
grading_component_weights  PRIMARY  id
grading_component_weights  unique_grading_weight  grading_classification_id,component
grading_policies  grading_policies_version_unique  version
grading_policies  PRIMARY  id
grading_transmutations  grading_transmutations_grading_policy_id_grade_unique  grading_policy_id,grade
grading_transmutations  PRIMARY  id
instructors  instructors_user_id_foreign  user_id
instructors  PRIMARY  id
learner_notices  learner_notices_recipient_id_id_index  recipient_id,id
learner_notices  learner_notices_sender_id_id_index  sender_id,id
learner_notices  PRIMARY  id
migrations  PRIMARY  id
payment_allocations  payment_allocations_charge_id_foreign  charge_id
payment_allocations  payment_allocations_event_id_charge_id_unique  event_id,charge_id
payment_allocations  payment_allocations_payment_id_foreign  payment_id
payment_allocations  PRIMARY  id
payment_events  payment_events_cashier_id_foreign  cashier_id
payment_events  payment_events_payment_id_foreign  payment_id
payment_events  payment_events_request_key_unique  request_key
payment_events  payment_events_user_id_foreign  user_id
payment_events  PRIMARY  id
payments  payments_approved_by_foreign  approved_by
payments  payments_or_number_unique  or_number
payments  payments_payable_type_payable_id_index  payable_type,payable_id
payments  payments_received_by_paid_at_index  received_by,paid_at
payments  payments_requested_by_foreign  requested_by
payments  PRIMARY  id
permission_role  permission_role_permission_id_foreign  permission_id
permission_role  PRIMARY  role_id,permission_id
permissions  permissions_name_unique  name
permissions  PRIMARY  id
persons  persons_last_name_first_name_index  last_name,first_name
persons  PRIMARY  id
receipt_counter  PRIMARY  id
record_corrections  PRIMARY  id
record_corrections  record_corrections_learner_type_learner_id_index  learner_type,learner_id
record_corrections  record_corrections_requested_by_foreign  requested_by
record_corrections  record_corrections_reviewed_by_foreign  reviewed_by
record_corrections  record_corrections_status_index  status
role_user  PRIMARY  user_id,role_id
role_user  role_user_role_id_foreign  role_id
roles  PRIMARY  id
roles  roles_name_unique  name
rooms  PRIMARY  id
rooms  rooms_code_unique  code
schedule_notices  PRIMARY  id
schedule_notices  schedule_notices_user_id_id_index  user_id,id
sections  PRIMARY  id
sections  sections_adviser_id_foreign  adviser_id
sections  sections_room_id_foreign  room_id
sessions  PRIMARY  id
sessions  sessions_last_activity_index  last_activity
sessions  sessions_user_id_index  user_id
shared_profiles  PRIMARY  id
shared_profiles  shared_profiles_linked_by_foreign  linked_by
shared_profiles  shared_profiles_student_id_unique  student_id
shared_profiles  shared_profiles_trainee_id_unique  trainee_id
student_attendances  attendance_unique  enrollment_id,class_schedule_id,date
student_attendances  PRIMARY  id
student_attendances  student_attendances_attendance_verified_by_foreign  attendance_verified_by
student_attendances  student_attendances_class_schedule_id_foreign  class_schedule_id
students  PRIMARY  id
students  students_lrn_unique  lrn
students  students_person_id_unique  person_id
students  students_user_id_foreign  user_id
subjects  PRIMARY  id
subjects  subjects_code_unique  code
tdc_batches  PRIMARY  id
tdc_batches  tdc_batches_code_unique  code
tdc_batches  tdc_batches_course_id_foreign  course_id
tdc_batches  tdc_batches_instructor_id_foreign  instructor_id
tdc_lectures  PRIMARY  id
tdc_lectures  tdc_lectures_batch_id_foreign  batch_id
tdc_lectures  tdc_lectures_room_id_session_date_index  room_id,session_date
tdc_memberships  PRIMARY  id
tdc_memberships  tdc_memberships_batch_id_course_enrollment_id_unique  batch_id,course_enrollment_id
tdc_memberships  tdc_memberships_course_enrollment_id_foreign  course_enrollment_id
teachers  PRIMARY  user_id
term_grade_revisions  PRIMARY  id
term_grade_revisions  term_grade_revisions_approved_by_foreign  approved_by
term_grade_revisions  term_grade_revisions_enrollment_id_foreign  enrollment_id
term_grade_revisions  unique_grade_revision  class_gradebook_id,enrollment_id,revision
trainees  PRIMARY  id
trainees  trainees_person_id_unique  person_id
trainees  trainees_user_id_foreign  user_id
training_sessions  one_attendee_per_lecture  lecture_id,course_enrollment_id
training_sessions  PRIMARY  id
training_sessions  training_sessions_attendance_verified_by_foreign  attendance_verified_by
training_sessions  training_sessions_course_enrollment_id_foreign  course_enrollment_id
training_sessions  training_sessions_instructor_id_foreign  instructor_id
training_sessions  training_sessions_vehicle_id_foreign  vehicle_id
users  PRIMARY  id
users  users_email_unique  email
users  users_google_id_unique  google_id
vehicles  PRIMARY  id
vehicles  vehicles_plate_no_unique  plate_no
```

## PostgreSQL sequences

```text
academic_terms_id_seq
announcements_id_seq
assessment_activities_id_seq
assessment_scores_id_seq
audit_logs_id_seq
cash_reconciliations_id_seq
certificate_events_id_seq
charge_adjustments_id_seq
charges_id_seq
class_gradebooks_id_seq
class_schedules_id_seq
course_enrollments_id_seq
courses_id_seq
documents_id_seq
driving_assessments_id_seq
driving_certificates_id_seq
enrollments_id_seq
final_grade_revisions_id_seq
financial_requests_id_seq
grade_corrections_id_seq
grades_id_seq
grading_classifications_id_seq
grading_component_weights_id_seq
grading_policies_id_seq
grading_transmutations_id_seq
instructors_id_seq
learner_notices_id_seq
migrations_id_seq
payment_allocations_id_seq
payment_events_id_seq
payments_id_seq
permissions_id_seq
persons_id_seq
receipt_counter_id_seq
record_corrections_id_seq
roles_id_seq
rooms_id_seq
schedule_notices_id_seq
sections_id_seq
shared_profiles_id_seq
student_attendances_id_seq
students_id_seq
subjects_id_seq
tdc_batches_id_seq
tdc_lectures_id_seq
tdc_memberships_id_seq
term_grade_revisions_id_seq
trainees_id_seq
training_sessions_id_seq
users_id_seq
vehicles_id_seq
```

## PostgreSQL triggers

```text
CREATE TRIGGER audit_no_delete BEFORE DELETE ON public.audit_logs FOR EACH ROW EXECUTE FUNCTION dctr_reject_mutation()
CREATE TRIGGER audit_no_update BEFORE UPDATE ON public.audit_logs FOR EACH ROW EXECUTE FUNCTION dctr_reject_mutation()
CREATE TRIGGER log_certificate_events AFTER INSERT ON public.certificate_events FOR EACH ROW EXECUTE FUNCTION dctr_log_certificate_events()
CREATE TRIGGER log_charge_adjustments AFTER INSERT ON public.charge_adjustments FOR EACH ROW EXECUTE FUNCTION dctr_log_charge_adjustments()
CREATE TRIGGER log_driving_assessments AFTER INSERT ON public.driving_assessments FOR EACH ROW EXECUTE FUNCTION dctr_log_driving_assessments()
CREATE TRIGGER log_driving_certificates AFTER INSERT ON public.driving_certificates FOR EACH ROW EXECUTE FUNCTION dctr_log_driving_certificates()
CREATE TRIGGER log_payment_events AFTER INSERT ON public.payment_events FOR EACH ROW EXECUTE FUNCTION dctr_log_payment_events()
CREATE TRIGGER log_shared_profiles AFTER INSERT ON public.shared_profiles FOR EACH ROW EXECUTE FUNCTION dctr_log_shared_profiles()
CREATE TRIGGER preserve_payment BEFORE DELETE ON public.payments FOR EACH ROW EXECUTE FUNCTION dctr_reject_mutation()
CREATE TRIGGER protect_payment_or BEFORE UPDATE OF or_number ON public.payments FOR EACH ROW WHEN (((old.or_number)::text IS DISTINCT FROM (new.or_number)::text)) EXECUTE FUNCTION reject_or_change()
```

## MySQL triggers

```text
audit_no_delete  DELETE  audit_logs  BEFORE
audit_no_update  UPDATE  audit_logs  BEFORE
log_certificate_events  INSERT  certificate_events  AFTER
log_charge_adjustments  INSERT  charge_adjustments  AFTER
log_driving_assessments  INSERT  driving_assessments  AFTER
log_driving_certificates  INSERT  driving_certificates  AFTER
log_payment_events  INSERT  payment_events  AFTER
log_shared_profiles  INSERT  shared_profiles  AFTER
preserve_payment  DELETE  payments  BEFORE
protect_payment_or  UPDATE  payments  BEFORE
```
