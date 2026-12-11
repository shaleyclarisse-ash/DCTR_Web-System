# Entity relationship diagrams

Each fenced block is independent Mermaid ERD source. The overall diagram includes all 56 business tables and 496 attributes. Module diagrams repeat referenced entities for context. Read the symbol at the parent end as the number of parents per child, and the child end as the number of children per parent. A circle indicates optional participation. Solid lines are physical foreign keys; dashed lines are conditional application references. The line style is used here to distinguish enforcement. PK, FK and UK mark key participation; see the dictionary for the exact composite groups. Attribute comments preserve the full MySQL type where the Mermaid type token is simplified.

## Overall business ERD

```mermaid
erDiagram
    users {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar email UK "varchar(255)"
        varchar role "varchar(20)"
        tinyint is_active "tinyint(1)"
        timestamp email_verified_at
        varchar password "varchar(255)"
        varchar remember_token "varchar(100)"
        timestamp created_at
        timestamp updated_at
        varchar google_id UK "varchar(255)"
    }
    roles {
        bigint id PK "bigint unsigned"
        varchar name UK "varchar(100)"
    }
    permissions {
        bigint id PK "bigint unsigned"
        varchar name UK "varchar(100)"
    }
    role_user {
        bigint user_id PK, FK "bigint unsigned"
        bigint role_id PK, FK "bigint unsigned"
    }
    permission_role {
        bigint role_id PK, FK "bigint unsigned"
        bigint permission_id PK, FK "bigint unsigned"
        tinyint enabled "tinyint(1)"
    }
    audit_logs {
        bigint id PK "bigint unsigned"
        bigint user_id "bigint unsigned"
        varchar module "varchar(40)"
        varchar action "varchar(80)"
        varchar record_type "varchar(80)"
        varchar record_id "varchar(100)"
        json changes
        timestamp created_at
    }
    persons {
        bigint id PK "bigint unsigned"
        varchar first_name "varchar(255)"
        varchar last_name "varchar(255)"
        varchar middle_name "varchar(255)"
        date birthdate
        varchar sex "varchar(10)"
        varchar place_of_birth "varchar(150)"
        varchar contact_no "varchar(30)"
        varchar email "varchar(255)"
        text address
        varchar house_no "varchar(255)"
        varchar street_name "varchar(255)"
        varchar barangay "varchar(255)"
        varchar city "varchar(255)"
        varchar province "varchar(255)"
        varchar country "varchar(255)"
        varchar region "varchar(255)"
        varchar zip_code "varchar(20)"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    students {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar lrn UK "varchar(12)"
        varchar guardian_name "varchar(255)"
        varchar guardian_contact "varchar(30)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar learner_entry_type "varchar(40)"
        varchar program_track "varchar(20)"
        varchar religion "varchar(100)"
        json learner_classifications
        varchar classification_details "varchar(255)"
        tinyint permanent_address_same_as_current "tinyint(1)"
        varchar permanent_house_no "varchar(255)"
        varchar permanent_street_name "varchar(255)"
        varchar permanent_barangay "varchar(255)"
        varchar permanent_city "varchar(255)"
        varchar permanent_province "varchar(255)"
        varchar permanent_country "varchar(255)"
        varchar permanent_zip_code "varchar(20)"
        text permanent_address
        varchar father_name "varchar(255)"
        varchar mother_maiden_name "varchar(255)"
        text guardian_address
        varchar last_grade_level_completed "varchar(30)"
        varchar last_school_attended "varchar(255)"
        varchar last_school_year_completed "varchar(9)"
        json documents_submitted
        bigint person_id FK, UK "bigint unsigned"
    }
    trainees {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar license_no "varchar(50)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar middle_initial "varchar(10)"
        varchar marital_status "varchar(30)"
        varchar highest_education "varchar(100)"
        varchar facebook_account "varchar(255)"
        varchar contact_person "varchar(255)"
        varchar contact_person_no "varchar(30)"
        varchar lto_client_id "varchar(50)"
        bigint person_id FK, UK "bigint unsigned"
        varchar student_permit_no "varchar(50)"
    }
    shared_profiles {
        bigint id PK "bigint unsigned"
        bigint student_id FK, UK "bigint unsigned"
        bigint trainee_id FK, UK "bigint unsigned"
        bigint linked_by FK "bigint unsigned"
        timestamp created_at
        timestamp updated_at
        json identity_conflicts
    }
    record_corrections {
        bigint id PK "bigint unsigned"
        varchar learner_type "varchar(255)"
        bigint learner_id "bigint unsigned"
        varchar field "varchar(255)"
        varchar original_value "varchar(255)"
        varchar corrected_value "varchar(255)"
        text reason
        varchar status "varchar(255)"
        bigint requested_by FK "bigint unsigned"
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
        timestamp created_at
        timestamp updated_at
    }
    academic_terms {
        bigint id PK "bigint unsigned"
        varchar school_year UK "varchar(9)"
        enum semester UK "enum('1st','2nd','3rd')"
        date start_date
        date end_date
        enum status "enum('inactive','active')"
        tinyint active_slot UK "tinyint unsigned"
        timestamp created_at
        timestamp updated_at
    }
    teachers {
        bigint user_id PK, FK "bigint unsigned"
    }
    rooms {
        bigint id PK "bigint unsigned"
        varchar code UK "varchar(50)"
        varchar name "varchar(255)"
        int capacity "int unsigned"
        enum status "enum('available','unavailable')"
        timestamp created_at
        timestamp updated_at
    }
    sections {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        varchar adviser "varchar(255)"
        varchar room "varchar(50)"
        int capacity "int unsigned"
        timestamp created_at
        timestamp updated_at
        bigint adviser_id FK "bigint unsigned"
        bigint room_id FK "bigint unsigned"
    }
    subjects {
        bigint id PK "bigint unsigned"
        varchar code UK "varchar(30)"
        varchar name "varchar(255)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        timestamp created_at
        timestamp updated_at
        tinyint semester_number "tinyint unsigned"
    }
    class_schedules {
        bigint id PK "bigint unsigned"
        bigint section_id FK "bigint unsigned"
        bigint subject_id FK "bigint unsigned"
        bigint teacher_id FK "bigint unsigned"
        varchar room "varchar(50)"
        varchar day "varchar(12)"
        time start_time
        time end_time
        timestamp created_at
        timestamp updated_at
        bigint academic_term_id FK "bigint unsigned"
        bigint room_id FK "bigint unsigned"
    }
    enrollments {
        bigint id PK "bigint unsigned"
        bigint student_id FK, UK "bigint unsigned"
        bigint section_id FK "bigint unsigned"
        decimal fee "decimal(10,2)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar review_status "varchar(24)"
        text review_note
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
        bigint academic_term_id FK, UK "bigint unsigned"
    }
    grades {
        bigint id PK "bigint unsigned"
        bigint enrollment_id FK, UK "bigint unsigned"
        bigint subject_id FK, UK "bigint unsigned"
        tinyint period UK "tinyint unsigned"
        decimal grade "decimal(5,2)"
        timestamp created_at
        timestamp updated_at
    }
    student_attendances {
        bigint id PK "bigint unsigned"
        bigint enrollment_id FK, UK "bigint unsigned"
        bigint class_schedule_id FK, UK "bigint unsigned"
        date date UK
        varchar status "varchar(10)"
        timestamp created_at
        timestamp updated_at
        timestamp attendance_verified_at
        bigint attendance_verified_by FK "bigint unsigned"
    }
    attendance_monthly_remarks {
        bigint class_schedule_id PK, FK "bigint unsigned"
        bigint enrollment_id PK, FK "bigint unsigned"
        date month PK
        varchar remark "varchar(255)"
    }
    courses {
        bigint id PK "bigint unsigned"
        varchar code UK "varchar(20)"
        varchar name "varchar(255)"
        text description
        int required_sessions "int unsigned"
        decimal fee "decimal(10,2)"
        timestamp created_at
        timestamp updated_at
        int required_minutes "int unsigned"
    }
    course_enrollments {
        bigint id PK "bigint unsigned"
        bigint trainee_id FK "bigint unsigned"
        bigint course_id FK "bigint unsigned"
        varchar program_type "varchar(30)"
        date enrolled_at
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        text training_purpose
        varchar preferred_schedule "varchar(20)"
        varchar preferred_transmission "varchar(20)"
        varchar preferred_day "varchar(15)"
        date preferred_date
        time preferred_time
        varchar review_status "varchar(24)"
        text review_note
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
    }
    instructors {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar name "varchar(255)"
        varchar license_no "varchar(50)"
        varchar contact_no "varchar(30)"
        varchar specialization "varchar(20)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar first_name "varchar(255)"
        varchar middle_name "varchar(255)"
        varchar last_name "varchar(255)"
        varchar accreditation_no "varchar(255)"
        date accreditation_expires_on
    }
    vehicles {
        bigint id PK "bigint unsigned"
        varchar plate_no UK "varchar(20)"
        varchar model "varchar(255)"
        varchar type "varchar(20)"
        varchar transmission "varchar(20)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        date registration_expires_on
        date insurance_expires_on
    }
    training_sessions {
        bigint id PK "bigint unsigned"
        bigint course_enrollment_id FK, UK "bigint unsigned"
        bigint instructor_id FK "bigint unsigned"
        bigint vehicle_id FK "bigint unsigned"
        date session_date
        time start_time
        time end_time
        varchar status "varchar(20)"
        varchar attendance "varchar(10)"
        tinyint score "tinyint unsigned"
        varchar remarks "varchar(255)"
        timestamp created_at
        timestamp updated_at
        timestamp attendance_verified_at
        bigint attendance_verified_by FK "bigint unsigned"
        int scheduled_minutes "int unsigned"
        int actual_minutes "int unsigned"
        bigint lecture_id FK, UK "bigint unsigned"
    }
    tdc_batches {
        bigint id PK "bigint unsigned"
        varchar code UK "varchar(255)"
        bigint course_id FK "bigint unsigned"
        bigint instructor_id FK "bigint unsigned"
        int capacity "int unsigned"
    }
    tdc_memberships {
        bigint id PK "bigint unsigned"
        bigint batch_id FK, UK "bigint unsigned"
        bigint course_enrollment_id FK, UK "bigint unsigned"
    }
    tdc_lectures {
        bigint id PK "bigint unsigned"
        bigint batch_id FK "bigint unsigned"
        bigint room_id FK "bigint unsigned"
        date session_date
        time start_time
        time end_time
    }
    driving_assessments {
        bigint id PK "bigint unsigned"
        bigint course_enrollment_id FK "bigint unsigned"
        date exam_date
        int score "int unsigned"
        int maximum "int unsigned"
        tinyint passing_percent "tinyint unsigned"
        varchar result "varchar(12)"
        bigint recorded_by FK "bigint unsigned"
        bigint corrects_id FK, UK "bigint unsigned"
        varchar reason "varchar(255)"
        timestamp created_at
        timestamp updated_at
    }
    driving_certificates {
        bigint id PK "bigint unsigned"
        bigint course_enrollment_id FK "bigint unsigned"
        bigint assessment_id FK "bigint unsigned"
        varchar number UK "varchar(100)"
        date issued_on
        bigint issued_by FK "bigint unsigned"
        varchar status "varchar(12)"
        varchar ltms_status "varchar(24)"
        timestamp created_at
        timestamp updated_at
    }
    certificate_events {
        bigint id PK "bigint unsigned"
        bigint certificate_id FK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar action "varchar(255)"
        varchar reason "varchar(255)"
        date effective_on
        timestamp recorded_at
    }
    charges {
        bigint id PK "bigint unsigned"
        varchar payable_type "varchar(255)"
        bigint payable_id "bigint unsigned"
        varchar description "varchar(255)"
        decimal amount "decimal(10,2)"
        date due_date
        timestamp created_at
        timestamp updated_at
        bigint enrollment_id FK, UK "bigint unsigned"
        bigint course_enrollment_id FK, UK "bigint unsigned"
    }
    payments {
        bigint id PK "bigint unsigned"
        varchar payable_type "varchar(255)"
        bigint payable_id "bigint unsigned"
        varchar or_number UK "varchar(30)"
        decimal amount "decimal(10,2)"
        varchar method "varchar(20)"
        date paid_at
        bigint received_by FK "bigint unsigned"
        varchar remarks "varchar(255)"
        timestamp created_at
        timestamp updated_at
        decimal balance_after "decimal(12,2)"
        varchar reversal_reason "varchar(500)"
        bigint requested_by FK "bigint unsigned"
        timestamp requested_at
        bigint approved_by FK "bigint unsigned"
        timestamp reversed_at
    }
    payment_events {
        bigint id PK "bigint unsigned"
        bigint payment_id FK "bigint unsigned"
        varchar kind "varchar(20)"
        bigint centavos "bigint unsigned"
        date action_date
        varchar refund_method "varchar(12)"
        bigint cashier_id FK "bigint unsigned"
        char request_key UK "char(36)"
        varchar reason "varchar(500)"
        bigint user_id FK "bigint unsigned"
        timestamp created_at
    }
    payment_allocations {
        bigint id PK "bigint unsigned"
        bigint event_id FK, UK "bigint unsigned"
        bigint payment_id FK "bigint unsigned"
        bigint charge_id FK, UK "bigint unsigned"
        bigint centavos
    }
    charge_adjustments {
        bigint id PK "bigint unsigned"
        bigint charge_id FK "bigint unsigned"
        bigint before_centavos "bigint unsigned"
        bigint after_centavos "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar reason "varchar(255)"
        timestamp created_at
    }
    cash_reconciliations {
        bigint id PK "bigint unsigned"
        bigint cashier_id FK, UK "bigint unsigned"
        date business_date UK
        json collections
        decimal counted_cash "decimal(12,2)"
        varchar note "varchar(500)"
        timestamp created_at
        timestamp updated_at
        decimal variance "decimal(14,2)"
    }
    financial_requests {
        bigint id PK "bigint unsigned"
        varchar kind "varchar(255)"
        bigint student_id FK "bigint unsigned"
        bigint trainee_id FK "bigint unsigned"
        json details
        bigint requested_by FK "bigint unsigned"
        bigint approved_by FK "bigint unsigned"
        bigint charge_id FK "bigint unsigned"
        bigint payment_id FK "bigint unsigned"
        timestamp created_at
        timestamp updated_at
    }
    receipt_counter {
        bigint id PK "bigint unsigned"
        bigint last_number "bigint unsigned"
    }
    financial_migration_totals {
        varchar department PK "varchar(255)"
        bigint assessed
        bigint gross
        bigint voided
        bigint old_balance
        bigint new_balance
        bigint unapplied
        bigint allocated
        bigint receipts_for_review "bigint unsigned"
        bigint fee_discrepancies "bigint unsigned"
    }
    enrollment_fee_reviews {
        bigint enrollment_id PK "bigint unsigned"
        bigint student_id "bigint unsigned"
        decimal legacy_fee "decimal(10,2)"
        decimal linked_charge "decimal(10,2)"
    }
    documents {
        bigint id PK "bigint unsigned"
        varchar documentable_type "varchar(255)"
        bigint documentable_id "bigint unsigned"
        varchar title "varchar(255)"
        varchar path "varchar(255)"
        varchar original_name "varchar(255)"
        bigint uploaded_by FK "bigint unsigned"
        timestamp created_at
        timestamp updated_at
        varchar review_status "varchar(24)"
        text review_note
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
    }
    announcements {
        bigint id PK "bigint unsigned"
        varchar title "varchar(255)"
        text body
        varchar audience "varchar(10)"
        bigint created_by FK "bigint unsigned"
        timestamp created_at
        timestamp updated_at
    }
    learner_notices {
        bigint id PK "bigint unsigned"
        bigint sender_id FK "bigint unsigned"
        bigint recipient_id FK "bigint unsigned"
        varchar subject "varchar(150)"
        text message
        timestamp created_at
        timestamp read_at
    }
    schedule_notices {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        text message
        timestamp created_at
        timestamp updated_at
    }
    grading_policies {
        bigint id PK "bigint unsigned"
        varchar version UK "varchar(255)"
        varchar curriculum "varchar(255)"
        varchar school_year "varchar(9)"
        tinyint grade_level "tinyint unsigned"
        varchar method "varchar(20)"
        tinyint passing_grade "tinyint unsigned"
        tinyint enabled "tinyint(1)"
    }
    grading_classifications {
        bigint id PK "bigint unsigned"
        bigint grading_policy_id UK, FK "bigint unsigned"
        varchar code UK "varchar(80)"
        tinyint enabled "tinyint(1)"
    }
    grading_component_weights {
        bigint id PK "bigint unsigned"
        bigint grading_classification_id UK, FK "bigint unsigned"
        varchar component UK "varchar(12)"
        tinyint weight "tinyint unsigned"
    }
    grading_transmutations {
        bigint id PK "bigint unsigned"
        bigint grading_policy_id UK, FK "bigint unsigned"
        smallint lower_hundredths "smallint unsigned"
        tinyint grade UK "tinyint unsigned"
    }
    class_gradebooks {
        bigint id PK "bigint unsigned"
        bigint grading_policy_id FK "bigint unsigned"
        bigint academic_term_id UK, FK "bigint unsigned"
        bigint section_id UK, FK "bigint unsigned"
        bigint subject_id UK, FK "bigint unsigned"
        varchar classification "varchar(255)"
        tinyint grading_period UK "tinyint unsigned"
        varchar status "varchar(255)"
        bigint submitted_by FK "bigint unsigned"
        bigint reviewed_by FK "bigint unsigned"
        text review_note "text"
        varchar submission_digest "varchar(64)"
        timestamp created_at "timestamp"
        timestamp updated_at "timestamp"
    }
    assessment_activities {
        bigint id PK "bigint unsigned"
        bigint class_gradebook_id FK "bigint unsigned"
        varchar title "varchar(255)"
        varchar component "varchar(12)"
        date assessed_on "date"
        decimal maximum "decimal(10,2)"
    }
    assessment_scores {
        bigint id PK "bigint unsigned"
        bigint assessment_activity_id UK, FK "bigint unsigned"
        bigint enrollment_id UK, FK "bigint unsigned"
        decimal score "decimal(10,2)"
    }
    term_grade_revisions {
        bigint id PK "bigint unsigned"
        bigint class_gradebook_id UK, FK "bigint unsigned"
        bigint enrollment_id UK, FK "bigint unsigned"
        int revision UK "int unsigned"
        decimal initial "decimal(5,2)"
        tinyint grade "tinyint unsigned"
        json evidence "json"
        bigint approved_by FK "bigint unsigned"
        timestamp approved_at "timestamp"
    }
    final_grade_revisions {
        bigint id PK "bigint unsigned"
        bigint first_revision_id UK, FK "bigint unsigned"
        bigint second_revision_id UK, FK "bigint unsigned"
        bigint third_revision_id UK, FK "bigint unsigned"
        tinyint grade "tinyint unsigned"
        timestamp approved_at "timestamp"
    }
    grade_corrections {
        bigint id PK "bigint unsigned"
        bigint assessment_score_id FK "bigint unsigned"
        decimal previous "decimal(10,2)"
        decimal proposed "decimal(10,2)"
        text reason "text"
        varchar supporting_reference "varchar(255)"
        bigint requested_by FK "bigint unsigned"
        bigint reviewed_by FK "bigint unsigned"
        varchar status "varchar(255)"
        timestamp created_at "timestamp"
        timestamp updated_at "timestamp"
    }
    grading_policies ||--o{ grading_classifications : "grading_policy_id"
    grading_classifications ||--o{ grading_component_weights : "grading_classification_id"
    grading_policies ||--o{ grading_transmutations : "grading_policy_id"
    grading_policies ||--o{ class_gradebooks : "grading_policy_id"
    academic_terms ||--o{ class_gradebooks : "academic_term_id"
    sections ||--o{ class_gradebooks : "section_id"
    subjects ||--o{ class_gradebooks : "subject_id"
    users |o--o{ class_gradebooks : "submitted_by"
    users |o--o{ class_gradebooks : "reviewed_by"
    class_gradebooks ||--o{ assessment_activities : "class_gradebook_id"
    assessment_activities ||--o{ assessment_scores : "assessment_activity_id"
    enrollments ||--o{ assessment_scores : "enrollment_id"
    class_gradebooks ||--o{ term_grade_revisions : "class_gradebook_id"
    enrollments ||--o{ term_grade_revisions : "enrollment_id"
    users ||--o{ term_grade_revisions : "approved_by"
    term_grade_revisions ||--o{ final_grade_revisions : "first_revision_id"
    term_grade_revisions ||--o{ final_grade_revisions : "second_revision_id"
    term_grade_revisions ||--o{ final_grade_revisions : "third_revision_id"
    assessment_scores ||--o{ grade_corrections : "assessment_score_id"
    users ||--o{ grade_corrections : "requested_by"
    users |o--o{ grade_corrections : "reviewed_by"
    grading_classifications ||..o{ class_gradebooks : "policy and classification code"
    teachers }o..o{ class_gradebooks : "eligible by scheduled assignment"

    users |o--o{ announcements : "created_by"
    class_schedules ||--o{ attendance_monthly_remarks : "class_schedule_id"
    enrollments ||--o{ attendance_monthly_remarks : "enrollment_id"
    users ||--o{ cash_reconciliations : "cashier_id"
    driving_certificates ||--o{ certificate_events : "certificate_id"
    users ||--o{ certificate_events : "user_id"
    charges ||--o{ charge_adjustments : "charge_id"
    users ||--o{ charge_adjustments : "user_id"
    course_enrollments |o--o| charges : "course_enrollment_id"
    enrollments |o--o| charges : "enrollment_id"
    academic_terms |o--o{ class_schedules : "academic_term_id"
    rooms |o--o{ class_schedules : "room_id"
    sections ||--o{ class_schedules : "section_id"
    subjects ||--o{ class_schedules : "subject_id"
    teachers |o--o{ class_schedules : "teacher_id"
    courses ||--o{ course_enrollments : "course_id"
    users |o--o{ course_enrollments : "reviewed_by"
    trainees ||--o{ course_enrollments : "trainee_id"
    users |o--o{ documents : "reviewed_by"
    users |o--o{ documents : "uploaded_by"
    driving_assessments |o--o| driving_assessments : "corrects_id"
    course_enrollments ||--o{ driving_assessments : "course_enrollment_id"
    users ||--o{ driving_assessments : "recorded_by"
    driving_assessments ||--o{ driving_certificates : "assessment_id"
    course_enrollments ||--o{ driving_certificates : "course_enrollment_id"
    users ||--o{ driving_certificates : "issued_by"
    academic_terms ||--o{ enrollments : "academic_term_id"
    users |o--o{ enrollments : "reviewed_by"
    sections ||--o{ enrollments : "section_id"
    students ||--o{ enrollments : "student_id"
    users |o--o{ financial_requests : "approved_by"
    charges |o--o{ financial_requests : "charge_id"
    payments |o--o{ financial_requests : "payment_id"
    users ||--o{ financial_requests : "requested_by"
    students |o--o{ financial_requests : "student_id"
    trainees |o--o{ financial_requests : "trainee_id"
    enrollments ||--o{ grades : "enrollment_id"
    subjects ||--o{ grades : "subject_id"
    users |o--o{ instructors : "user_id"
    users ||--o{ learner_notices : "recipient_id"
    users |o--o{ learner_notices : "sender_id"
    charges ||--o{ payment_allocations : "charge_id"
    payment_events ||--o{ payment_allocations : "event_id"
    payments ||--o{ payment_allocations : "payment_id"
    users |o--o{ payment_events : "cashier_id"
    payments ||--o{ payment_events : "payment_id"
    users ||--o{ payment_events : "user_id"
    users |o--o{ payments : "approved_by"
    users |o--o{ payments : "received_by"
    users |o--o{ payments : "requested_by"
    permissions ||--o{ permission_role : "permission_id"
    roles ||--o{ permission_role : "role_id"
    users ||--o{ record_corrections : "requested_by"
    users |o--o{ record_corrections : "reviewed_by"
    roles ||--o{ role_user : "role_id"
    users ||--o{ role_user : "user_id"
    users ||--o{ schedule_notices : "user_id"
    teachers |o--o{ sections : "adviser_id"
    rooms |o--o{ sections : "room_id"
    users |o--o{ shared_profiles : "linked_by"
    students ||--o| shared_profiles : "student_id"
    trainees ||--o| shared_profiles : "trainee_id"
    users |o--o{ student_attendances : "attendance_verified_by"
    class_schedules ||--o{ student_attendances : "class_schedule_id"
    enrollments ||--o{ student_attendances : "enrollment_id"
    persons ||--o| students : "person_id"
    users |o--o{ students : "user_id"
    courses ||--o{ tdc_batches : "course_id"
    instructors ||--o{ tdc_batches : "instructor_id"
    tdc_batches ||--o{ tdc_lectures : "batch_id"
    rooms ||--o{ tdc_lectures : "room_id"
    tdc_batches ||--o{ tdc_memberships : "batch_id"
    course_enrollments ||--o{ tdc_memberships : "course_enrollment_id"
    users ||--o| teachers : "user_id"
    persons ||--o| trainees : "person_id"
    users |o--o{ trainees : "user_id"
    users |o--o{ training_sessions : "attendance_verified_by"
    course_enrollments ||--o{ training_sessions : "course_enrollment_id"
    instructors ||--o{ training_sessions : "instructor_id"
    tdc_lectures |o--o{ training_sessions : "lecture_id"
    vehicles |o--o{ training_sessions : "vehicle_id"
    students |o..o{ charges : "payable_id (logical)"
    trainees |o..o{ charges : "payable_id (logical)"
    students |o..o{ payments : "payable_id (logical)"
    trainees |o..o{ payments : "payable_id (logical)"
    students |o..o{ documents : "documentable_id (logical)"
    trainees |o..o{ documents : "documentable_id (logical)"
    students |o..o{ record_corrections : "learner_id (logical)"
    trainees |o..o{ record_corrections : "learner_id (logical)"
    users |o..o{ audit_logs : "user_id (logical)"
    roles |o..o{ users : "role (logical)"
    enrollments |o..o| enrollment_fee_reviews : "enrollment_id (logical)"
    students |o..o{ enrollment_fee_reviews : "student_id (logical)"
    payments |o..o{ financial_requests : "details.payment_id (logical)"
    grades |o..o{ audit_logs : "record_id (logical)"
    users |o..o{ audit_logs : "record_id (logical)"
    roles |o..o{ audit_logs : "record_id (logical)"
    persons |o..o{ audit_logs : "record_id (logical)"
    students |o..o{ audit_logs : "record_id (logical)"
    trainees |o..o{ audit_logs : "record_id (logical)"
    record_corrections |o..o{ audit_logs : "record_id (logical)"
    payment_events |o..o{ audit_logs : "record_id (logical)"
    charge_adjustments |o..o{ audit_logs : "record_id (logical)"
    shared_profiles |o..o{ audit_logs : "record_id (logical)"
    driving_assessments |o..o{ audit_logs : "record_id (logical)"
    driving_certificates |o..o{ audit_logs : "record_id (logical)"
    certificate_events |o..o{ audit_logs : "record_id (logical)"
    documents |o..o{ audit_logs : "record_id (logical)"
    class_schedules |o..o{ audit_logs : "record_id (logical)"
```

## User access and audit management

Primary entities: `users`, `roles`, `permissions`, `role_user`, `permission_role`, `audit_logs`. Referenced parents are included with their actual attributes. The overall diagram also shows audit-source references.

```mermaid
erDiagram
    users {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar email UK "varchar(255)"
        varchar role "varchar(20)"
        tinyint is_active "tinyint(1)"
        timestamp email_verified_at
        varchar password "varchar(255)"
        varchar remember_token "varchar(100)"
        timestamp created_at
        timestamp updated_at
        varchar google_id UK "varchar(255)"
    }
    roles {
        bigint id PK "bigint unsigned"
        varchar name UK "varchar(100)"
    }
    permissions {
        bigint id PK "bigint unsigned"
        varchar name UK "varchar(100)"
    }
    role_user {
        bigint user_id PK, FK "bigint unsigned"
        bigint role_id PK, FK "bigint unsigned"
    }
    permission_role {
        bigint role_id PK, FK "bigint unsigned"
        bigint permission_id PK, FK "bigint unsigned"
        tinyint enabled "tinyint(1)"
    }
    audit_logs {
        bigint id PK "bigint unsigned"
        bigint user_id "bigint unsigned"
        varchar module "varchar(40)"
        varchar action "varchar(80)"
        varchar record_type "varchar(80)"
        varchar record_id "varchar(100)"
        json changes
        timestamp created_at
    }
    permissions ||--o{ permission_role : "permission_id"
    roles ||--o{ permission_role : "role_id"
    roles ||--o{ role_user : "role_id"
    users ||--o{ role_user : "user_id"
    users |o..o{ audit_logs : "user_id (logical)"
    roles |o..o{ users : "role (logical)"
```

## Shared learner identity and registration

Primary entities: `persons`, `students`, `trainees`, `shared_profiles`, `record_corrections`. Referenced parents are included with their actual attributes. The overall diagram also shows audit-source references.

```mermaid
erDiagram
    persons {
        bigint id PK "bigint unsigned"
        varchar first_name "varchar(255)"
        varchar last_name "varchar(255)"
        varchar middle_name "varchar(255)"
        date birthdate
        varchar sex "varchar(10)"
        varchar place_of_birth "varchar(150)"
        varchar contact_no "varchar(30)"
        varchar email "varchar(255)"
        text address
        varchar house_no "varchar(255)"
        varchar street_name "varchar(255)"
        varchar barangay "varchar(255)"
        varchar city "varchar(255)"
        varchar province "varchar(255)"
        varchar country "varchar(255)"
        varchar region "varchar(255)"
        varchar zip_code "varchar(20)"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }
    students {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar lrn UK "varchar(12)"
        varchar guardian_name "varchar(255)"
        varchar guardian_contact "varchar(30)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar learner_entry_type "varchar(40)"
        varchar program_track "varchar(20)"
        varchar religion "varchar(100)"
        json learner_classifications
        varchar classification_details "varchar(255)"
        tinyint permanent_address_same_as_current "tinyint(1)"
        varchar permanent_house_no "varchar(255)"
        varchar permanent_street_name "varchar(255)"
        varchar permanent_barangay "varchar(255)"
        varchar permanent_city "varchar(255)"
        varchar permanent_province "varchar(255)"
        varchar permanent_country "varchar(255)"
        varchar permanent_zip_code "varchar(20)"
        text permanent_address
        varchar father_name "varchar(255)"
        varchar mother_maiden_name "varchar(255)"
        text guardian_address
        varchar last_grade_level_completed "varchar(30)"
        varchar last_school_attended "varchar(255)"
        varchar last_school_year_completed "varchar(9)"
        json documents_submitted
        bigint person_id FK, UK "bigint unsigned"
    }
    trainees {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar license_no "varchar(50)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar middle_initial "varchar(10)"
        varchar marital_status "varchar(30)"
        varchar highest_education "varchar(100)"
        varchar facebook_account "varchar(255)"
        varchar contact_person "varchar(255)"
        varchar contact_person_no "varchar(30)"
        varchar lto_client_id "varchar(50)"
        bigint person_id FK, UK "bigint unsigned"
        varchar student_permit_no "varchar(50)"
    }
    shared_profiles {
        bigint id PK "bigint unsigned"
        bigint student_id FK, UK "bigint unsigned"
        bigint trainee_id FK, UK "bigint unsigned"
        bigint linked_by FK "bigint unsigned"
        timestamp created_at
        timestamp updated_at
        json identity_conflicts
    }
    record_corrections {
        bigint id PK "bigint unsigned"
        varchar learner_type "varchar(255)"
        bigint learner_id "bigint unsigned"
        varchar field "varchar(255)"
        varchar original_value "varchar(255)"
        varchar corrected_value "varchar(255)"
        text reason
        varchar status "varchar(255)"
        bigint requested_by FK "bigint unsigned"
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
        timestamp created_at
        timestamp updated_at
    }
    users {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar email UK "varchar(255)"
        varchar role "varchar(20)"
        tinyint is_active "tinyint(1)"
        timestamp email_verified_at
        varchar password "varchar(255)"
        varchar remember_token "varchar(100)"
        timestamp created_at
        timestamp updated_at
        varchar google_id UK "varchar(255)"
    }
    users ||--o{ record_corrections : "requested_by"
    users |o--o{ record_corrections : "reviewed_by"
    users |o--o{ shared_profiles : "linked_by"
    students ||--o| shared_profiles : "student_id"
    trainees ||--o| shared_profiles : "trainee_id"
    persons ||--o| students : "person_id"
    users |o--o{ students : "user_id"
    persons ||--o| trainees : "person_id"
    users |o--o{ trainees : "user_id"
    students |o..o{ record_corrections : "learner_id (logical)"
    trainees |o..o{ record_corrections : "learner_id (logical)"
```

## SHS academic management

Primary entities: `academic_terms`, `teachers`, `rooms`, `sections`, `subjects`, `class_schedules`, `enrollments`, `grades`, `student_attendances`, `attendance_monthly_remarks`. Referenced parents are included with their actual attributes. The overall diagram also shows audit-source references.

```mermaid
erDiagram
    academic_terms {
        bigint id PK "bigint unsigned"
        varchar school_year UK "varchar(9)"
        enum semester UK "enum('1st','2nd','3rd')"
        date start_date
        date end_date
        enum status "enum('inactive','active')"
        tinyint active_slot UK "tinyint unsigned"
        timestamp created_at
        timestamp updated_at
    }
    teachers {
        bigint user_id PK, FK "bigint unsigned"
    }
    rooms {
        bigint id PK "bigint unsigned"
        varchar code UK "varchar(50)"
        varchar name "varchar(255)"
        int capacity "int unsigned"
        enum status "enum('available','unavailable')"
        timestamp created_at
        timestamp updated_at
    }
    sections {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        varchar adviser "varchar(255)"
        varchar room "varchar(50)"
        int capacity "int unsigned"
        timestamp created_at
        timestamp updated_at
        bigint adviser_id FK "bigint unsigned"
        bigint room_id FK "bigint unsigned"
    }
    subjects {
        bigint id PK "bigint unsigned"
        varchar code UK "varchar(30)"
        varchar name "varchar(255)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        timestamp created_at
        timestamp updated_at
        tinyint semester_number "tinyint unsigned"
    }
    class_schedules {
        bigint id PK "bigint unsigned"
        bigint section_id FK "bigint unsigned"
        bigint subject_id FK "bigint unsigned"
        bigint teacher_id FK "bigint unsigned"
        varchar room "varchar(50)"
        varchar day "varchar(12)"
        time start_time
        time end_time
        timestamp created_at
        timestamp updated_at
        bigint academic_term_id FK "bigint unsigned"
        bigint room_id FK "bigint unsigned"
    }
    enrollments {
        bigint id PK "bigint unsigned"
        bigint student_id FK, UK "bigint unsigned"
        bigint section_id FK "bigint unsigned"
        decimal fee "decimal(10,2)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar review_status "varchar(24)"
        text review_note
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
        bigint academic_term_id FK, UK "bigint unsigned"
    }
    grades {
        bigint id PK "bigint unsigned"
        bigint enrollment_id FK, UK "bigint unsigned"
        bigint subject_id FK, UK "bigint unsigned"
        tinyint period UK "tinyint unsigned"
        decimal grade "decimal(5,2)"
        timestamp created_at
        timestamp updated_at
    }
    student_attendances {
        bigint id PK "bigint unsigned"
        bigint enrollment_id FK, UK "bigint unsigned"
        bigint class_schedule_id FK, UK "bigint unsigned"
        date date UK
        varchar status "varchar(10)"
        timestamp created_at
        timestamp updated_at
        timestamp attendance_verified_at
        bigint attendance_verified_by FK "bigint unsigned"
    }
    attendance_monthly_remarks {
        bigint class_schedule_id PK, FK "bigint unsigned"
        bigint enrollment_id PK, FK "bigint unsigned"
        date month PK
        varchar remark "varchar(255)"
    }
    users {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar email UK "varchar(255)"
        varchar role "varchar(20)"
        tinyint is_active "tinyint(1)"
        timestamp email_verified_at
        varchar password "varchar(255)"
        varchar remember_token "varchar(100)"
        timestamp created_at
        timestamp updated_at
        varchar google_id UK "varchar(255)"
    }
    students {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar lrn UK "varchar(12)"
        varchar guardian_name "varchar(255)"
        varchar guardian_contact "varchar(30)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar learner_entry_type "varchar(40)"
        varchar program_track "varchar(20)"
        varchar religion "varchar(100)"
        json learner_classifications
        varchar classification_details "varchar(255)"
        tinyint permanent_address_same_as_current "tinyint(1)"
        varchar permanent_house_no "varchar(255)"
        varchar permanent_street_name "varchar(255)"
        varchar permanent_barangay "varchar(255)"
        varchar permanent_city "varchar(255)"
        varchar permanent_province "varchar(255)"
        varchar permanent_country "varchar(255)"
        varchar permanent_zip_code "varchar(20)"
        text permanent_address
        varchar father_name "varchar(255)"
        varchar mother_maiden_name "varchar(255)"
        text guardian_address
        varchar last_grade_level_completed "varchar(30)"
        varchar last_school_attended "varchar(255)"
        varchar last_school_year_completed "varchar(9)"
        json documents_submitted
        bigint person_id FK, UK "bigint unsigned"
    }
    class_schedules ||--o{ attendance_monthly_remarks : "class_schedule_id"
    enrollments ||--o{ attendance_monthly_remarks : "enrollment_id"
    academic_terms |o--o{ class_schedules : "academic_term_id"
    rooms |o--o{ class_schedules : "room_id"
    sections ||--o{ class_schedules : "section_id"
    subjects ||--o{ class_schedules : "subject_id"
    teachers |o--o{ class_schedules : "teacher_id"
    academic_terms ||--o{ enrollments : "academic_term_id"
    users |o--o{ enrollments : "reviewed_by"
    sections ||--o{ enrollments : "section_id"
    students ||--o{ enrollments : "student_id"
    enrollments ||--o{ grades : "enrollment_id"
    subjects ||--o{ grades : "subject_id"
    teachers |o--o{ sections : "adviser_id"
    rooms |o--o{ sections : "room_id"
    users |o--o{ student_attendances : "attendance_verified_by"
    class_schedules ||--o{ student_attendances : "class_schedule_id"
    enrollments ||--o{ student_attendances : "enrollment_id"
    users ||--o| teachers : "user_id"
```

## Driving-training management

Primary entities: `courses`, `course_enrollments`, `instructors`, `vehicles`, `training_sessions`, `tdc_batches`, `tdc_memberships`, `tdc_lectures`, `driving_assessments`, `driving_certificates`, `certificate_events`. Referenced parents are included with their actual attributes. The overall diagram also shows audit-source references.

```mermaid
erDiagram
    courses {
        bigint id PK "bigint unsigned"
        varchar code UK "varchar(20)"
        varchar name "varchar(255)"
        text description
        int required_sessions "int unsigned"
        decimal fee "decimal(10,2)"
        timestamp created_at
        timestamp updated_at
        int required_minutes "int unsigned"
    }
    course_enrollments {
        bigint id PK "bigint unsigned"
        bigint trainee_id FK "bigint unsigned"
        bigint course_id FK "bigint unsigned"
        varchar program_type "varchar(30)"
        date enrolled_at
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        text training_purpose
        varchar preferred_schedule "varchar(20)"
        varchar preferred_transmission "varchar(20)"
        varchar preferred_day "varchar(15)"
        date preferred_date
        time preferred_time
        varchar review_status "varchar(24)"
        text review_note
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
    }
    instructors {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar name "varchar(255)"
        varchar license_no "varchar(50)"
        varchar contact_no "varchar(30)"
        varchar specialization "varchar(20)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar first_name "varchar(255)"
        varchar middle_name "varchar(255)"
        varchar last_name "varchar(255)"
        varchar accreditation_no "varchar(255)"
        date accreditation_expires_on
    }
    vehicles {
        bigint id PK "bigint unsigned"
        varchar plate_no UK "varchar(20)"
        varchar model "varchar(255)"
        varchar type "varchar(20)"
        varchar transmission "varchar(20)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        date registration_expires_on
        date insurance_expires_on
    }
    training_sessions {
        bigint id PK "bigint unsigned"
        bigint course_enrollment_id FK, UK "bigint unsigned"
        bigint instructor_id FK "bigint unsigned"
        bigint vehicle_id FK "bigint unsigned"
        date session_date
        time start_time
        time end_time
        varchar status "varchar(20)"
        varchar attendance "varchar(10)"
        tinyint score "tinyint unsigned"
        varchar remarks "varchar(255)"
        timestamp created_at
        timestamp updated_at
        timestamp attendance_verified_at
        bigint attendance_verified_by FK "bigint unsigned"
        int scheduled_minutes "int unsigned"
        int actual_minutes "int unsigned"
        bigint lecture_id FK, UK "bigint unsigned"
    }
    tdc_batches {
        bigint id PK "bigint unsigned"
        varchar code UK "varchar(255)"
        bigint course_id FK "bigint unsigned"
        bigint instructor_id FK "bigint unsigned"
        int capacity "int unsigned"
    }
    tdc_memberships {
        bigint id PK "bigint unsigned"
        bigint batch_id FK, UK "bigint unsigned"
        bigint course_enrollment_id FK, UK "bigint unsigned"
    }
    tdc_lectures {
        bigint id PK "bigint unsigned"
        bigint batch_id FK "bigint unsigned"
        bigint room_id FK "bigint unsigned"
        date session_date
        time start_time
        time end_time
    }
    driving_assessments {
        bigint id PK "bigint unsigned"
        bigint course_enrollment_id FK "bigint unsigned"
        date exam_date
        int score "int unsigned"
        int maximum "int unsigned"
        tinyint passing_percent "tinyint unsigned"
        varchar result "varchar(12)"
        bigint recorded_by FK "bigint unsigned"
        bigint corrects_id FK, UK "bigint unsigned"
        varchar reason "varchar(255)"
        timestamp created_at
        timestamp updated_at
    }
    driving_certificates {
        bigint id PK "bigint unsigned"
        bigint course_enrollment_id FK "bigint unsigned"
        bigint assessment_id FK "bigint unsigned"
        varchar number UK "varchar(100)"
        date issued_on
        bigint issued_by FK "bigint unsigned"
        varchar status "varchar(12)"
        varchar ltms_status "varchar(24)"
        timestamp created_at
        timestamp updated_at
    }
    certificate_events {
        bigint id PK "bigint unsigned"
        bigint certificate_id FK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar action "varchar(255)"
        varchar reason "varchar(255)"
        date effective_on
        timestamp recorded_at
    }
    users {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar email UK "varchar(255)"
        varchar role "varchar(20)"
        tinyint is_active "tinyint(1)"
        timestamp email_verified_at
        varchar password "varchar(255)"
        varchar remember_token "varchar(100)"
        timestamp created_at
        timestamp updated_at
        varchar google_id UK "varchar(255)"
    }
    trainees {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar license_no "varchar(50)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar middle_initial "varchar(10)"
        varchar marital_status "varchar(30)"
        varchar highest_education "varchar(100)"
        varchar facebook_account "varchar(255)"
        varchar contact_person "varchar(255)"
        varchar contact_person_no "varchar(30)"
        varchar lto_client_id "varchar(50)"
        bigint person_id FK, UK "bigint unsigned"
        varchar student_permit_no "varchar(50)"
    }
    rooms {
        bigint id PK "bigint unsigned"
        varchar code UK "varchar(50)"
        varchar name "varchar(255)"
        int capacity "int unsigned"
        enum status "enum('available','unavailable')"
        timestamp created_at
        timestamp updated_at
    }
    driving_certificates ||--o{ certificate_events : "certificate_id"
    users ||--o{ certificate_events : "user_id"
    courses ||--o{ course_enrollments : "course_id"
    users |o--o{ course_enrollments : "reviewed_by"
    trainees ||--o{ course_enrollments : "trainee_id"
    driving_assessments |o--o| driving_assessments : "corrects_id"
    course_enrollments ||--o{ driving_assessments : "course_enrollment_id"
    users ||--o{ driving_assessments : "recorded_by"
    driving_assessments ||--o{ driving_certificates : "assessment_id"
    course_enrollments ||--o{ driving_certificates : "course_enrollment_id"
    users ||--o{ driving_certificates : "issued_by"
    users |o--o{ instructors : "user_id"
    courses ||--o{ tdc_batches : "course_id"
    instructors ||--o{ tdc_batches : "instructor_id"
    tdc_batches ||--o{ tdc_lectures : "batch_id"
    rooms ||--o{ tdc_lectures : "room_id"
    tdc_batches ||--o{ tdc_memberships : "batch_id"
    course_enrollments ||--o{ tdc_memberships : "course_enrollment_id"
    users |o--o{ training_sessions : "attendance_verified_by"
    course_enrollments ||--o{ training_sessions : "course_enrollment_id"
    instructors ||--o{ training_sessions : "instructor_id"
    tdc_lectures |o--o{ training_sessions : "lecture_id"
    vehicles |o--o{ training_sessions : "vehicle_id"
```

## Financial management

Primary entities: `charges`, `payments`, `payment_events`, `payment_allocations`, `charge_adjustments`, `cash_reconciliations`, `financial_requests`, `receipt_counter`, `financial_migration_totals`, `enrollment_fee_reviews`. Referenced parents are included with their actual attributes. The overall diagram also shows audit-source references.

```mermaid
erDiagram
    charges {
        bigint id PK "bigint unsigned"
        varchar payable_type "varchar(255)"
        bigint payable_id "bigint unsigned"
        varchar description "varchar(255)"
        decimal amount "decimal(10,2)"
        date due_date
        timestamp created_at
        timestamp updated_at
        bigint enrollment_id FK, UK "bigint unsigned"
        bigint course_enrollment_id FK, UK "bigint unsigned"
    }
    payments {
        bigint id PK "bigint unsigned"
        varchar payable_type "varchar(255)"
        bigint payable_id "bigint unsigned"
        varchar or_number UK "varchar(30)"
        decimal amount "decimal(10,2)"
        varchar method "varchar(20)"
        date paid_at
        bigint received_by FK "bigint unsigned"
        varchar remarks "varchar(255)"
        timestamp created_at
        timestamp updated_at
        decimal balance_after "decimal(12,2)"
        varchar reversal_reason "varchar(500)"
        bigint requested_by FK "bigint unsigned"
        timestamp requested_at
        bigint approved_by FK "bigint unsigned"
        timestamp reversed_at
    }
    payment_events {
        bigint id PK "bigint unsigned"
        bigint payment_id FK "bigint unsigned"
        varchar kind "varchar(20)"
        bigint centavos "bigint unsigned"
        date action_date
        varchar refund_method "varchar(12)"
        bigint cashier_id FK "bigint unsigned"
        char request_key UK "char(36)"
        varchar reason "varchar(500)"
        bigint user_id FK "bigint unsigned"
        timestamp created_at
    }
    payment_allocations {
        bigint id PK "bigint unsigned"
        bigint event_id FK, UK "bigint unsigned"
        bigint payment_id FK "bigint unsigned"
        bigint charge_id FK, UK "bigint unsigned"
        bigint centavos
    }
    charge_adjustments {
        bigint id PK "bigint unsigned"
        bigint charge_id FK "bigint unsigned"
        bigint before_centavos "bigint unsigned"
        bigint after_centavos "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar reason "varchar(255)"
        timestamp created_at
    }
    cash_reconciliations {
        bigint id PK "bigint unsigned"
        bigint cashier_id FK, UK "bigint unsigned"
        date business_date UK
        json collections
        decimal counted_cash "decimal(12,2)"
        varchar note "varchar(500)"
        timestamp created_at
        timestamp updated_at
        decimal variance "decimal(14,2)"
    }
    financial_requests {
        bigint id PK "bigint unsigned"
        varchar kind "varchar(255)"
        bigint student_id FK "bigint unsigned"
        bigint trainee_id FK "bigint unsigned"
        json details
        bigint requested_by FK "bigint unsigned"
        bigint approved_by FK "bigint unsigned"
        bigint charge_id FK "bigint unsigned"
        bigint payment_id FK "bigint unsigned"
        timestamp created_at
        timestamp updated_at
    }
    receipt_counter {
        bigint id PK "bigint unsigned"
        bigint last_number "bigint unsigned"
    }
    financial_migration_totals {
        varchar department PK "varchar(255)"
        bigint assessed
        bigint gross
        bigint voided
        bigint old_balance
        bigint new_balance
        bigint unapplied
        bigint allocated
        bigint receipts_for_review "bigint unsigned"
        bigint fee_discrepancies "bigint unsigned"
    }
    enrollment_fee_reviews {
        bigint enrollment_id PK "bigint unsigned"
        bigint student_id "bigint unsigned"
        decimal legacy_fee "decimal(10,2)"
        decimal linked_charge "decimal(10,2)"
    }
    users {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar email UK "varchar(255)"
        varchar role "varchar(20)"
        tinyint is_active "tinyint(1)"
        timestamp email_verified_at
        varchar password "varchar(255)"
        varchar remember_token "varchar(100)"
        timestamp created_at
        timestamp updated_at
        varchar google_id UK "varchar(255)"
    }
    course_enrollments {
        bigint id PK "bigint unsigned"
        bigint trainee_id FK "bigint unsigned"
        bigint course_id FK "bigint unsigned"
        varchar program_type "varchar(30)"
        date enrolled_at
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        text training_purpose
        varchar preferred_schedule "varchar(20)"
        varchar preferred_transmission "varchar(20)"
        varchar preferred_day "varchar(15)"
        date preferred_date
        time preferred_time
        varchar review_status "varchar(24)"
        text review_note
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
    }
    enrollments {
        bigint id PK "bigint unsigned"
        bigint student_id FK, UK "bigint unsigned"
        bigint section_id FK "bigint unsigned"
        decimal fee "decimal(10,2)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar review_status "varchar(24)"
        text review_note
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
        bigint academic_term_id FK, UK "bigint unsigned"
    }
    students {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar lrn UK "varchar(12)"
        varchar guardian_name "varchar(255)"
        varchar guardian_contact "varchar(30)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar learner_entry_type "varchar(40)"
        varchar program_track "varchar(20)"
        varchar religion "varchar(100)"
        json learner_classifications
        varchar classification_details "varchar(255)"
        tinyint permanent_address_same_as_current "tinyint(1)"
        varchar permanent_house_no "varchar(255)"
        varchar permanent_street_name "varchar(255)"
        varchar permanent_barangay "varchar(255)"
        varchar permanent_city "varchar(255)"
        varchar permanent_province "varchar(255)"
        varchar permanent_country "varchar(255)"
        varchar permanent_zip_code "varchar(20)"
        text permanent_address
        varchar father_name "varchar(255)"
        varchar mother_maiden_name "varchar(255)"
        text guardian_address
        varchar last_grade_level_completed "varchar(30)"
        varchar last_school_attended "varchar(255)"
        varchar last_school_year_completed "varchar(9)"
        json documents_submitted
        bigint person_id FK, UK "bigint unsigned"
    }
    trainees {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar license_no "varchar(50)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar middle_initial "varchar(10)"
        varchar marital_status "varchar(30)"
        varchar highest_education "varchar(100)"
        varchar facebook_account "varchar(255)"
        varchar contact_person "varchar(255)"
        varchar contact_person_no "varchar(30)"
        varchar lto_client_id "varchar(50)"
        bigint person_id FK, UK "bigint unsigned"
        varchar student_permit_no "varchar(50)"
    }
    users ||--o{ cash_reconciliations : "cashier_id"
    charges ||--o{ charge_adjustments : "charge_id"
    users ||--o{ charge_adjustments : "user_id"
    course_enrollments |o--o| charges : "course_enrollment_id"
    enrollments |o--o| charges : "enrollment_id"
    users |o--o{ financial_requests : "approved_by"
    charges |o--o{ financial_requests : "charge_id"
    payments |o--o{ financial_requests : "payment_id"
    users ||--o{ financial_requests : "requested_by"
    students |o--o{ financial_requests : "student_id"
    trainees |o--o{ financial_requests : "trainee_id"
    charges ||--o{ payment_allocations : "charge_id"
    payment_events ||--o{ payment_allocations : "event_id"
    payments ||--o{ payment_allocations : "payment_id"
    users |o--o{ payment_events : "cashier_id"
    payments ||--o{ payment_events : "payment_id"
    users ||--o{ payment_events : "user_id"
    users |o--o{ payments : "approved_by"
    users |o--o{ payments : "received_by"
    users |o--o{ payments : "requested_by"
    students |o..o{ charges : "payable_id (logical)"
    trainees |o..o{ charges : "payable_id (logical)"
    students |o..o{ payments : "payable_id (logical)"
    trainees |o..o{ payments : "payable_id (logical)"
    enrollments |o..o| enrollment_fee_reviews : "enrollment_id (logical)"
    students |o..o{ enrollment_fee_reviews : "student_id (logical)"
    payments |o..o{ financial_requests : "details.payment_id (logical)"
```

## Document management, announcements, and notifications

Primary entities: `documents`, `announcements`, `learner_notices`, `schedule_notices`. Referenced parents are included with their actual attributes. The overall diagram also shows audit-source references.

```mermaid
erDiagram
    documents {
        bigint id PK "bigint unsigned"
        varchar documentable_type "varchar(255)"
        bigint documentable_id "bigint unsigned"
        varchar title "varchar(255)"
        varchar path "varchar(255)"
        varchar original_name "varchar(255)"
        bigint uploaded_by FK "bigint unsigned"
        timestamp created_at
        timestamp updated_at
        varchar review_status "varchar(24)"
        text review_note
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
    }
    announcements {
        bigint id PK "bigint unsigned"
        varchar title "varchar(255)"
        text body
        varchar audience "varchar(10)"
        bigint created_by FK "bigint unsigned"
        timestamp created_at
        timestamp updated_at
    }
    learner_notices {
        bigint id PK "bigint unsigned"
        bigint sender_id FK "bigint unsigned"
        bigint recipient_id FK "bigint unsigned"
        varchar subject "varchar(150)"
        text message
        timestamp created_at
        timestamp read_at
    }
    schedule_notices {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        text message
        timestamp created_at
        timestamp updated_at
    }
    users {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar email UK "varchar(255)"
        varchar role "varchar(20)"
        tinyint is_active "tinyint(1)"
        timestamp email_verified_at
        varchar password "varchar(255)"
        varchar remember_token "varchar(100)"
        timestamp created_at
        timestamp updated_at
        varchar google_id UK "varchar(255)"
    }
    students {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar lrn UK "varchar(12)"
        varchar guardian_name "varchar(255)"
        varchar guardian_contact "varchar(30)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar learner_entry_type "varchar(40)"
        varchar program_track "varchar(20)"
        varchar religion "varchar(100)"
        json learner_classifications
        varchar classification_details "varchar(255)"
        tinyint permanent_address_same_as_current "tinyint(1)"
        varchar permanent_house_no "varchar(255)"
        varchar permanent_street_name "varchar(255)"
        varchar permanent_barangay "varchar(255)"
        varchar permanent_city "varchar(255)"
        varchar permanent_province "varchar(255)"
        varchar permanent_country "varchar(255)"
        varchar permanent_zip_code "varchar(20)"
        text permanent_address
        varchar father_name "varchar(255)"
        varchar mother_maiden_name "varchar(255)"
        text guardian_address
        varchar last_grade_level_completed "varchar(30)"
        varchar last_school_attended "varchar(255)"
        varchar last_school_year_completed "varchar(9)"
        json documents_submitted
        bigint person_id FK, UK "bigint unsigned"
    }
    trainees {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar license_no "varchar(50)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar middle_initial "varchar(10)"
        varchar marital_status "varchar(30)"
        varchar highest_education "varchar(100)"
        varchar facebook_account "varchar(255)"
        varchar contact_person "varchar(255)"
        varchar contact_person_no "varchar(30)"
        varchar lto_client_id "varchar(50)"
        bigint person_id FK, UK "bigint unsigned"
        varchar student_permit_no "varchar(50)"
    }
    users |o--o{ announcements : "created_by"
    users |o--o{ documents : "reviewed_by"
    users |o--o{ documents : "uploaded_by"
    users ||--o{ learner_notices : "recipient_id"
    users |o--o{ learner_notices : "sender_id"
    users ||--o{ schedule_notices : "user_id"
    students |o..o{ documents : "documentable_id (logical)"
    trainees |o..o{ documents : "documentable_id (logical)"
```

## Academic grading and assessment

The three revision references identify the exact evidence for a released final grade. Each term revision can support several historical final revisions. The classification code and teaching assignment are application-level matches. Ordered composite keys appear in the [dictionary](DATA_DICTIONARY.md).

```mermaid
erDiagram
    academic_terms {
        bigint id PK "bigint unsigned"
        varchar school_year UK "varchar(9)"
        enum semester UK "enum('1st','2nd','3rd')"
        date start_date
        date end_date
        enum status "enum('inactive','active')"
        tinyint active_slot UK "tinyint unsigned"
        timestamp created_at
        timestamp updated_at
    }
    subjects {
        bigint id PK "bigint unsigned"
        varchar code UK "varchar(30)"
        varchar name "varchar(255)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        timestamp created_at
        timestamp updated_at
        tinyint semester_number "tinyint unsigned"
    }
    sections {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        varchar adviser "varchar(255)"
        varchar room "varchar(50)"
        int capacity "int unsigned"
        timestamp created_at
        timestamp updated_at
        bigint adviser_id FK "bigint unsigned"
        bigint room_id FK "bigint unsigned"
    }
    enrollments {
        bigint id PK "bigint unsigned"
        bigint student_id FK, UK "bigint unsigned"
        bigint section_id FK "bigint unsigned"
        decimal fee "decimal(10,2)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar review_status "varchar(24)"
        text review_note
        bigint reviewed_by FK "bigint unsigned"
        timestamp reviewed_at
        bigint academic_term_id FK, UK "bigint unsigned"
    }
    users {
        bigint id PK "bigint unsigned"
        varchar name "varchar(255)"
        varchar email UK "varchar(255)"
        varchar role "varchar(20)"
        tinyint is_active "tinyint(1)"
        timestamp email_verified_at
        varchar password "varchar(255)"
        varchar remember_token "varchar(100)"
        timestamp created_at
        timestamp updated_at
        varchar google_id UK "varchar(255)"
    }
    teachers {
        bigint user_id PK, FK "bigint unsigned"
    }
    students {
        bigint id PK "bigint unsigned"
        bigint user_id FK "bigint unsigned"
        varchar lrn UK "varchar(12)"
        varchar guardian_name "varchar(255)"
        varchar guardian_contact "varchar(30)"
        varchar grade_level "varchar(2)"
        varchar strand "varchar(20)"
        varchar status "varchar(20)"
        timestamp created_at
        timestamp updated_at
        varchar learner_entry_type "varchar(40)"
        varchar program_track "varchar(20)"
        varchar religion "varchar(100)"
        json learner_classifications
        varchar classification_details "varchar(255)"
        tinyint permanent_address_same_as_current "tinyint(1)"
        varchar permanent_house_no "varchar(255)"
        varchar permanent_street_name "varchar(255)"
        varchar permanent_barangay "varchar(255)"
        varchar permanent_city "varchar(255)"
        varchar permanent_province "varchar(255)"
        varchar permanent_country "varchar(255)"
        varchar permanent_zip_code "varchar(20)"
        text permanent_address
        varchar father_name "varchar(255)"
        varchar mother_maiden_name "varchar(255)"
        text guardian_address
        varchar last_grade_level_completed "varchar(30)"
        varchar last_school_attended "varchar(255)"
        varchar last_school_year_completed "varchar(9)"
        json documents_submitted
        bigint person_id FK, UK "bigint unsigned"
    }
    class_schedules {
        bigint id PK "bigint unsigned"
        bigint section_id FK "bigint unsigned"
        bigint subject_id FK "bigint unsigned"
        bigint teacher_id FK "bigint unsigned"
        varchar room "varchar(50)"
        varchar day "varchar(12)"
        time start_time
        time end_time
        timestamp created_at
        timestamp updated_at
        bigint academic_term_id FK "bigint unsigned"
        bigint room_id FK "bigint unsigned"
    }
    grading_policies {
        bigint id PK "bigint unsigned"
        varchar version UK "varchar(255)"
        varchar curriculum "varchar(255)"
        varchar school_year "varchar(9)"
        tinyint grade_level "tinyint unsigned"
        varchar method "varchar(20)"
        tinyint passing_grade "tinyint unsigned"
        tinyint enabled "tinyint(1)"
    }
    grading_classifications {
        bigint id PK "bigint unsigned"
        bigint grading_policy_id UK, FK "bigint unsigned"
        varchar code UK "varchar(80)"
        tinyint enabled "tinyint(1)"
    }
    grading_component_weights {
        bigint id PK "bigint unsigned"
        bigint grading_classification_id UK, FK "bigint unsigned"
        varchar component UK "varchar(12)"
        tinyint weight "tinyint unsigned"
    }
    grading_transmutations {
        bigint id PK "bigint unsigned"
        bigint grading_policy_id UK, FK "bigint unsigned"
        smallint lower_hundredths "smallint unsigned"
        tinyint grade UK "tinyint unsigned"
    }
    class_gradebooks {
        bigint id PK "bigint unsigned"
        bigint grading_policy_id FK "bigint unsigned"
        bigint academic_term_id UK, FK "bigint unsigned"
        bigint section_id UK, FK "bigint unsigned"
        bigint subject_id UK, FK "bigint unsigned"
        varchar classification "varchar(255)"
        tinyint grading_period UK "tinyint unsigned"
        varchar status "varchar(255)"
        bigint submitted_by FK "bigint unsigned"
        bigint reviewed_by FK "bigint unsigned"
        text review_note "text"
        varchar submission_digest "varchar(64)"
        timestamp created_at "timestamp"
        timestamp updated_at "timestamp"
    }
    assessment_activities {
        bigint id PK "bigint unsigned"
        bigint class_gradebook_id FK "bigint unsigned"
        varchar title "varchar(255)"
        varchar component "varchar(12)"
        date assessed_on "date"
        decimal maximum "decimal(10,2)"
    }
    assessment_scores {
        bigint id PK "bigint unsigned"
        bigint assessment_activity_id UK, FK "bigint unsigned"
        bigint enrollment_id UK, FK "bigint unsigned"
        decimal score "decimal(10,2)"
    }
    term_grade_revisions {
        bigint id PK "bigint unsigned"
        bigint class_gradebook_id UK, FK "bigint unsigned"
        bigint enrollment_id UK, FK "bigint unsigned"
        int revision UK "int unsigned"
        decimal initial "decimal(5,2)"
        tinyint grade "tinyint unsigned"
        json evidence "json"
        bigint approved_by FK "bigint unsigned"
        timestamp approved_at "timestamp"
    }
    final_grade_revisions {
        bigint id PK "bigint unsigned"
        bigint first_revision_id UK, FK "bigint unsigned"
        bigint second_revision_id UK, FK "bigint unsigned"
        bigint third_revision_id UK, FK "bigint unsigned"
        tinyint grade "tinyint unsigned"
        timestamp approved_at "timestamp"
    }
    grade_corrections {
        bigint id PK "bigint unsigned"
        bigint assessment_score_id FK "bigint unsigned"
        decimal previous "decimal(10,2)"
        decimal proposed "decimal(10,2)"
        text reason "text"
        varchar supporting_reference "varchar(255)"
        bigint requested_by FK "bigint unsigned"
        bigint reviewed_by FK "bigint unsigned"
        varchar status "varchar(255)"
        timestamp created_at "timestamp"
        timestamp updated_at "timestamp"
    }
    grading_policies ||--o{ grading_classifications : "grading_policy_id"
    grading_classifications ||--o{ grading_component_weights : "grading_classification_id"
    grading_policies ||--o{ grading_transmutations : "grading_policy_id"
    grading_policies ||--o{ class_gradebooks : "grading_policy_id"
    academic_terms ||--o{ class_gradebooks : "academic_term_id"
    sections ||--o{ class_gradebooks : "section_id"
    subjects ||--o{ class_gradebooks : "subject_id"
    users |o--o{ class_gradebooks : "submitted_by"
    users |o--o{ class_gradebooks : "reviewed_by"
    class_gradebooks ||--o{ assessment_activities : "class_gradebook_id"
    assessment_activities ||--o{ assessment_scores : "assessment_activity_id"
    enrollments ||--o{ assessment_scores : "enrollment_id"
    class_gradebooks ||--o{ term_grade_revisions : "class_gradebook_id"
    enrollments ||--o{ term_grade_revisions : "enrollment_id"
    users ||--o{ term_grade_revisions : "approved_by"
    term_grade_revisions ||--o{ final_grade_revisions : "first_revision_id"
    term_grade_revisions ||--o{ final_grade_revisions : "second_revision_id"
    term_grade_revisions ||--o{ final_grade_revisions : "third_revision_id"
    assessment_scores ||--o{ grade_corrections : "assessment_score_id"
    users ||--o{ grade_corrections : "requested_by"
    users |o--o{ grade_corrections : "reviewed_by"
    academic_terms |o--o{ class_schedules : "academic_term_id"
    sections ||--o{ class_schedules : "section_id"
    subjects ||--o{ class_schedules : "subject_id"
    teachers |o--o{ class_schedules : "teacher_id"
    academic_terms ||--o{ enrollments : "academic_term_id"
    users |o--o{ enrollments : "reviewed_by"
    sections ||--o{ enrollments : "section_id"
    students ||--o{ enrollments : "student_id"
    teachers |o--o{ sections : "adviser_id"
    users |o--o{ students : "user_id"
    users ||--o| teachers : "user_id"
    grading_classifications ||..o{ class_gradebooks : "policy and classification code"
    teachers }o..o{ class_gradebooks : "eligible by scheduled assignment"
```
