# Data dictionary

Manuscript Tables 10–65 follow the original business-table order. Types include PostgreSQL length, precision and scale. A missing default on a nullable column yields NULL. PK and numbered U labels denote the ordered constraints below each table. FK identifies a physical reference. Sequence-backed defaults allocate identifiers. Stored expressions are evaluated by PostgreSQL. See [business rules](DATABASE_BUSINESS_RULES.md) for application validation.

## Module A – User Access and Audit

### `users`

Login account, credential hash, activity flag and default workspace.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('users_id_seq'::regclass)` | PK | — | Row identifier. |
| `name` | `character varying(255)` | No | None | — | — | Display name. |
| `email` | `character varying(255)` | No | None | U1 | — | Email address. |
| `role` | `character varying(20)` | No | `'student'::character varying` | — | — | Default workspace and legacy compatibility key; role_user records actual assignments. Retained for legacy compatibility. |
| `is_active` | `boolean` | No | `true` | — | — | Whether authentication and authenticated workspace access are enabled. |
| `email_verified_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the account email address was verified. |
| `password` | `character varying(255)` | No | None | — | — | Stored password hash. |
| `remember_token` | `character varying(100)` | Yes | NULL | — | — | Authentication framework's persistent-login token field. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `google_id` | `character varying(255)` | Yes | NULL | U2 | — | External Google account identifier. |

U1 `users_email_unique` (`email`) · U2 `users_google_id_unique` (`google_id`) · PK `users_pkey` (`id`)

### `roles`

Named workspaces available for assignment.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('roles_id_seq'::regclass)` | PK | — | Row identifier. |
| `name` | `character varying(100)` | No | None | U1 | — | Workspace key used by authorization. |

U1 `roles_name_unique` (`name`) · PK `roles_pkey` (`id`)

### `permissions`

Named operations checked by server-side authorization.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('permissions_id_seq'::regclass)` | PK | — | Row identifier. |
| `name` | `character varying(100)` | No | None | U1 | — | Server-side operation key, generally a named route. |

U1 `permissions_name_unique` (`name`) · PK `permissions_pkey` (`id`)

### `role_user`

Membership of an account in a role.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `user_id` | `bigint` | No | None | PK, FK | `users.id` | Linked user account. |
| `role_id` | `bigint` | No | None | PK, FK | `roles.id` | Workspace role in this assignment. |

PK `role_user_pkey` (`user_id`, `role_id`)

### `permission_role`

Allowed operations and enabled flag within a role boundary.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `role_id` | `bigint` | No | None | PK, FK | `roles.id` | Workspace role in this assignment. |
| `permission_id` | `bigint` | No | None | PK, FK | `permissions.id` | Operation associated with the role. |
| `enabled` | `boolean` | No | `true` | — | — | Whether the role currently grants this operation. |

PK `permission_role_pkey` (`role_id`, `permission_id`)

### `audit_logs`

Append-only index of significant changes and authorized exports.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('audit_logs_id_seq'::regclass)` | PK | — | Row identifier. |
| `user_id` | `bigint` | Yes | NULL | — | — | Actor ID retained independently of the user account; NULL can represent a system event. |
| `module` | `character varying(40)` | No | None | — | — | Functional area that recorded the audit event. |
| `action` | `character varying(80)` | No | None | — | — | Operation or status transition recorded by this event. |
| `record_type` | `character varying(80)` | No | None | — | — | Table, model label or export route identifying the affected record category. |
| `record_id` | `character varying(100)` | Yes | NULL | — | — | Source record identifier or export context; format depends on record_type. |
| `changes` | `json` | Yes | NULL | — | — | Structured change details or source IDs. Sensitive profile updates record field names. |
| `created_at` | `timestamp(0) without time zone` | No | None | — | — | Time the row was created. |

PK `audit_logs_pkey` (`id`)

## Module B – Learner Identity and Profiling

### `persons`

Shared personal, contact and current address record used by either learner profile.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('persons_id_seq'::regclass)` | PK | — | Row identifier. |
| `first_name` | `character varying(255)` | No | None | — | — | Given name. |
| `last_name` | `character varying(255)` | No | None | — | — | Family name. |
| `middle_name` | `character varying(255)` | Yes | NULL | — | — | Middle name. |
| `birthdate` | `date` | Yes | NULL | — | — | Date of birth. |
| `sex` | `character varying(10)` | Yes | NULL | — | — | Sex recorded at registration. |
| `place_of_birth` | `character varying(150)` | Yes | NULL | — | — | Place of birth recorded at registration. |
| `contact_no` | `character varying(30)` | Yes | NULL | — | — | Contact telephone number. |
| `email` | `character varying(255)` | Yes | NULL | — | — | Email address. |
| `address` | `text` | Yes | NULL | — | — | Current address as a single string; updated from structured parts where available. |
| `house_no` | `character varying(255)` | Yes | NULL | — | — | House or building number. |
| `street_name` | `character varying(255)` | Yes | NULL | — | — | Street name. |
| `barangay` | `character varying(255)` | Yes | NULL | — | — | Barangay of residence. |
| `city` | `character varying(255)` | Yes | NULL | — | — | City or municipality. |
| `province` | `character varying(255)` | Yes | NULL | — | — | Province of residence. |
| `country` | `character varying(255)` | Yes | NULL | — | — | Country of residence. |
| `region` | `character varying(255)` | Yes | NULL | — | — | Administrative region. |
| `zip_code` | `character varying(20)` | Yes | NULL | — | — | Postal or ZIP code, stored as text. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `deleted_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Soft-deletion time of the retained identity record. |

PK `persons_pkey` (`id`)

### `students`

SHS learner identifiers, family, permanent address and prior schooling.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('students_id_seq'::regclass)` | PK | — | Row identifier. |
| `user_id` | `bigint` | Yes | NULL | FK | `users.id` | Linked user account. |
| `lrn` | `character varying(12)` | Yes | NULL | U1 | — | SHS Learner Reference Number. |
| `guardian_name` | `character varying(255)` | Yes | NULL | — | — | Name of the learner's guardian. |
| `guardian_contact` | `character varying(30)` | Yes | NULL | — | — | Guardian's contact telephone number. |
| `grade_level` | `character varying(2)` | No | `'11'::character varying` | — | — | SHS grade level. |
| `strand` | `character varying(20)` | Yes | NULL | — | — | SHS curriculum strand. |
| `status` | `character varying(20)` | No | `'active'::character varying` | — | — | SHS profile activity state. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `learner_entry_type` | `character varying(40)` | Yes | NULL | — | — | SHS entry classification from registration. |
| `program_track` | `character varying(20)` | Yes | NULL | — | — | Selected SHS curriculum track. |
| `religion` | `character varying(100)` | Yes | NULL | — | — | Religious affiliation supplied at registration. |
| `learner_classifications` | `json` | Yes | NULL | — | — | Selected learner classifications on the SHS registration form. |
| `classification_details` | `character varying(255)` | Yes | NULL | — | — | Supplementary details for learner classifications. |
| `permanent_address_same_as_current` | `boolean` | Yes | NULL | — | — | Whether the permanent address matches the current address. |
| `permanent_house_no` | `character varying(255)` | Yes | NULL | — | — | Permanent address: house or building number. |
| `permanent_street_name` | `character varying(255)` | Yes | NULL | — | — | Permanent address: street name. |
| `permanent_barangay` | `character varying(255)` | Yes | NULL | — | — | Permanent address: barangay of residence. |
| `permanent_city` | `character varying(255)` | Yes | NULL | — | — | Permanent address: city or municipality. |
| `permanent_province` | `character varying(255)` | Yes | NULL | — | — | Permanent address: province of residence. |
| `permanent_country` | `character varying(255)` | Yes | NULL | — | — | Permanent address: country of residence. |
| `permanent_zip_code` | `character varying(20)` | Yes | NULL | — | — | Permanent address: postal or zip code, stored as text. |
| `permanent_address` | `text` | Yes | NULL | — | — | Permanent address as a single string. |
| `father_name` | `character varying(255)` | Yes | NULL | — | — | Father's name recorded at registration. |
| `mother_maiden_name` | `character varying(255)` | Yes | NULL | — | — | Mother's maiden name recorded at registration. |
| `guardian_address` | `text` | Yes | NULL | — | — | Guardian's address. |
| `last_grade_level_completed` | `character varying(30)` | Yes | NULL | — | — | Most recent completed grade before this registration. |
| `last_school_attended` | `character varying(255)` | Yes | NULL | — | — | Name of the previous school. |
| `last_school_year_completed` | `character varying(9)` | Yes | NULL | — | — | Last school year the learner completed at the prior school. |
| `documents_submitted` | `json` | Yes | NULL | — | — | Registration checklist of submitted documents; files and review state are recorded separately. |
| `person_id` | `bigint` | No | None | U2, FK | `persons.id` | Shared identity behind the department profile. |

U1 `students_lrn_unique` (`lrn`) · U2 `students_person_id_unique` (`person_id`) · PK `students_pkey` (`id`)

### `trainees`

Driving learner identifiers, permit and emergency contact details.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('trainees_id_seq'::regclass)` | PK | — | Row identifier. |
| `user_id` | `bigint` | Yes | NULL | FK | `users.id` | Linked user account. |
| `license_no` | `character varying(50)` | Yes | NULL | — | — | Recorded driving license number. |
| `status` | `character varying(20)` | No | `'active'::character varying` | — | — | Driving learner profile activity state. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `middle_initial` | `character varying(10)` | Yes | NULL | — | — | Driving registration middle initial; also used in display-name fallback. |
| `marital_status` | `character varying(30)` | Yes | NULL | — | — | Civil status supplied at registration. |
| `highest_education` | `character varying(100)` | Yes | NULL | — | — | Highest educational attainment supplied by the trainee. |
| `facebook_account` | `character varying(255)` | Yes | NULL | — | — | Social media account supplied on the driving registration form. |
| `contact_person` | `character varying(255)` | Yes | NULL | — | — | Emergency or alternate contact name. |
| `contact_person_no` | `character varying(30)` | Yes | NULL | — | — | Telephone number of that contact. |
| `lto_client_id` | `character varying(50)` | Yes | NULL | — | — | Trainee's LTO client identifier. |
| `person_id` | `bigint` | No | None | U1, FK | `persons.id` | Shared identity behind the department profile. |
| `student_permit_no` | `character varying(50)` | Yes | NULL | — | — | Student driver's permit number, when supplied. |

U1 `trainees_person_id_unique` (`person_id`) · PK `trainees_pkey` (`id`)

### `shared_profiles`

Verified cross-department profile match and retained identity discrepancies.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('shared_profiles_id_seq'::regclass)` | PK | — | Row identifier. |
| `student_id` | `bigint` | No | None | U1, FK | `students.id` | SHS learner concerned. |
| `trainee_id` | `bigint` | No | None | U2, FK | `trainees.id` | Driving learner concerned. |
| `linked_by` | `bigint` | Yes | NULL | FK | `users.id` | Administrator who verified the cross-department link. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `identity_conflicts` | `json` | Yes | NULL | — | — | Conflicting source values retained for the verified identity match. |

PK `shared_profiles_pkey` (`id`) · U1 `shared_profiles_student_id_unique` (`student_id`) · U2 `shared_profiles_trainee_id_unique` (`trainee_id`)

### `record_corrections`

Requested field correction, original and proposed values, and review decision.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('record_corrections_id_seq'::regclass)` | PK | — | Row identifier. |
| `learner_type` | `character varying(255)` | No | None | — | — | Correction target discriminator: student or trainee. |
| `learner_id` | `bigint` | No | None | — | — | Learner ID interpreted using learner_type. |
| `field` | `character varying(255)` | No | None | — | — | Name of the profile field under review. |
| `original_value` | `character varying(255)` | Yes | NULL | — | — | Value recorded when the correction was requested. |
| `corrected_value` | `character varying(255)` | No | None | — | — | Proposed replacement value. |
| `reason` | `text` | No | None | — | — | Recorded justification for the action or change. |
| `status` | `character varying(255)` | No | `'pending'::character varying` | — | — | Review decision: pending, applied or declined. |
| `requested_by` | `bigint` | No | None | FK | `users.id` | Account that submitted the request. |
| `reviewed_by` | `bigint` | Yes | NULL | FK | `users.id` | Account responsible for the review. |
| `reviewed_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the review decision was recorded. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |

PK `record_corrections_pkey` (`id`)

## Module C – Senior High School Academics

### `academic_terms`

School-year and semester calendar with controlled activation.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('academic_terms_id_seq'::regclass)` | PK | — | Row identifier. |
| `school_year` | `character varying(9)` | No | None | U2 | — | School year in YYYY-YYYY form. |
| `semester` | `character varying(255)` | No | None | U2 | — | Semester label within the school year. |
| `start_date` | `date` | Yes | NULL | — | — | First calendar date of the term. |
| `end_date` | `date` | Yes | NULL | — | — | Last calendar date of the term. |
| `status` | `character varying(255)` | No | `'inactive'::character varying` | — | — | Calendar activation state. |
| `active_slot` | `smallint` | Yes | Generated, stored `CASE WHEN ((status)::text = 'active'::text) THEN 1 ELSE NULL::integer END` | U1 | — | Stored generated value: 1 for an active term, otherwise NULL. A unique index limits activation. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |

U1 `academic_terms_active_slot_unique` (`active_slot`) · PK `academic_terms_pkey` (`id`) · U2 `academic_terms_school_year_semester_unique` (`school_year`, `semester`) · `academic_terms_semester_check` `CHECK (((semester)::text = ANY ((ARRAY['1st'::character varying, '2nd'::character varying, '3rd'::character varying])::text[])))` · `academic_terms_status_check` `CHECK (((status)::text = ANY ((ARRAY['inactive'::character varying, 'active'::character varying])::text[])))`

### `teachers`

Academic teaching profile keyed to its existing user account.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `user_id` | `bigint` | No | None | PK, FK | `users.id` | Linked user account. |

PK `teachers_pkey` (`user_id`)

### `rooms`

Classroom code, name, seating limit and availability.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('rooms_id_seq'::regclass)` | PK | — | Row identifier. |
| `code` | `character varying(50)` | No | None | U1 | — | Business code identifying the catalog or roster entry. |
| `name` | `character varying(255)` | No | None | — | — | Display name. |
| `capacity` | `integer` | Yes | NULL | — | — | Maximum number of learner places. |
| `status` | `character varying(255)` | No | `'available'::character varying` | — | — | Whether this classroom is available to schedule. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |

U1 `rooms_code_unique` (`code`) · PK `rooms_pkey` (`id`) · `rooms_status_check` `CHECK (((status)::text = ANY ((ARRAY['available'::character varying, 'unavailable'::character varying])::text[])))`

### `sections`

SHS class grouping, adviser, home room, strand and seat limit.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('sections_id_seq'::regclass)` | PK | — | Row identifier. |
| `name` | `character varying(255)` | No | None | — | — | Display name. |
| `grade_level` | `character varying(2)` | No | None | — | — | SHS grade level. |
| `strand` | `character varying(20)` | Yes | NULL | — | — | SHS curriculum strand. |
| `adviser` | `character varying(255)` | Yes | NULL | — | — | Legacy free-text adviser name; adviser_id identifies the normalized assignment. Retained for legacy compatibility. |
| `room` | `character varying(50)` | Yes | NULL | — | — | Retained free-text classroom label used when room_id is missing. Retained for legacy compatibility. |
| `capacity` | `integer` | No | `40` | — | — | Maximum number of learner places. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `adviser_id` | `bigint` | Yes | NULL | FK | `teachers.user_id` | Academic adviser assigned to the section. |
| `room_id` | `bigint` | Yes | NULL | FK | `rooms.id` | Assigned classroom. |

PK `sections_pkey` (`id`)

### `subjects`

SHS subject catalog with grade level, strand and curriculum semester.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('subjects_id_seq'::regclass)` | PK | — | Row identifier. |
| `code` | `character varying(30)` | No | None | U1 | — | Business code identifying the catalog or roster entry. |
| `name` | `character varying(255)` | No | None | — | — | Display name. |
| `grade_level` | `character varying(2)` | No | None | — | — | SHS grade level. |
| `strand` | `character varying(20)` | Yes | NULL | — | — | SHS curriculum strand. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `semester_number` | `smallint` | No | `'1'::smallint` | — | — | Curriculum semester sequence for the subject, independent of a specific school year. |

U1 `subjects_code_unique` (`code`) · PK `subjects_pkey` (`id`)

### `class_schedules`

Recurring subject timetable for a section, teacher, classroom and term.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('class_schedules_id_seq'::regclass)` | PK | — | Row identifier. |
| `section_id` | `bigint` | No | None | FK | `sections.id` | SHS section associated with the record. |
| `subject_id` | `bigint` | No | None | FK | `subjects.id` | SHS subject being taught or graded. |
| `teacher_id` | `bigint` | Yes | NULL | FK | `teachers.user_id` | Teacher assigned to teach this class. |
| `room` | `character varying(50)` | Yes | NULL | — | — | Retained free-text classroom label used when room_id is missing. Retained for legacy compatibility. |
| `day` | `character varying(12)` | No | None | — | — | Weekday of the recurring academic class. |
| `start_time` | `time(0) without time zone` | No | None | — | — | Beginning of the booked interval. |
| `end_time` | `time(0) without time zone` | No | None | — | — | End of the booked interval. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `academic_term_id` | `bigint` | Yes | NULL | FK | `academic_terms.id` | Calendar term attached to this academic record. |
| `room_id` | `bigint` | Yes | NULL | FK | `rooms.id` | Assigned classroom. |

PK `class_schedules_pkey` (`id`)

### `enrollments`

SHS registration of a student in a section for a term.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('enrollments_id_seq'::regclass)` | PK | — | Row identifier. |
| `student_id` | `bigint` | No | None | U1, FK | `students.id` | SHS learner concerned. |
| `section_id` | `bigint` | No | None | FK | `sections.id` | SHS section associated with the record. |
| `fee` | `numeric(10,2)` | No | `'0'::numeric` | — | — | Legacy SHS fee in pesos retained for reconciliation and fallback reads. Retained for legacy compatibility. |
| `status` | `character varying(20)` | No | `'enrolled'::character varying` | — | — | Academic enrollment state. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `review_status` | `character varying(24)` | No | `'pending'::character varying` | — | — | Registrar workflow state of the submission. |
| `review_note` | `text` | Yes | NULL | — | — | Registrar review note. |
| `reviewed_by` | `bigint` | Yes | NULL | FK | `users.id` | Account responsible for the review. |
| `reviewed_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the review decision was recorded. |
| `academic_term_id` | `bigint` | No | None | U1, FK | `academic_terms.id` | Calendar term attached to this academic record. |

PK `enrollments_pkey` (`id`) · U1 `enrollments_student_id_academic_term_id_unique` (`student_id`, `academic_term_id`)

### `grades`

Legacy quarterly subject grade for one enrollment and grading period.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('grades_id_seq'::regclass)` | PK | — | Row identifier. |
| `enrollment_id` | `bigint` | No | None | U1, FK | `enrollments.id` | SHS registration associated with this record. |
| `subject_id` | `bigint` | No | None | U1, FK | `subjects.id` | SHS subject being taught or graded. |
| `period` | `smallint` | No | None | U1 | — | Grading period number within the subject enrollment. |
| `grade` | `numeric(5,2)` | No | None | — | — | Encoded numeric grade for the period; no assessment activity breakdown. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |

U1 `grades_enrollment_id_subject_id_period_unique` (`enrollment_id`, `subject_id`, `period`) · PK `grades_pkey` (`id`)

### `student_attendances`

Individual daily attendance in a scheduled SHS class and verification.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('student_attendances_id_seq'::regclass)` | PK | — | Row identifier. |
| `enrollment_id` | `bigint` | No | None | U1, FK | `enrollments.id` | SHS registration associated with this record. |
| `class_schedule_id` | `bigint` | No | None | U1, FK | `class_schedules.id` | SHS timetable slot to which the attendance entry belongs. |
| `date` | `date` | No | None | U1 | — | Calendar date of the attendance record. |
| `status` | `character varying(10)` | No | None | — | — | SHS learner's daily attendance code. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `attendance_verified_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time an authorized verifier confirmed the attendance record. |
| `attendance_verified_by` | `bigint` | Yes | NULL | FK | `users.id` | Account that verified the attendance. |

U1 `attendance_unique` (`enrollment_id`, `class_schedule_id`, `date`) · PK `student_attendances_pkey` (`id`)

### `attendance_monthly_remarks`

Monthly SF2 attendance remark for a class and enrollment.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `class_schedule_id` | `bigint` | No | None | PK, FK | `class_schedules.id` | SHS timetable slot to which the attendance entry belongs. |
| `enrollment_id` | `bigint` | No | None | PK, FK | `enrollments.id` | SHS registration associated with this record. |
| `month` | `date` | No | None | PK | — | Date identifying the attendance reporting month. |
| `remark` | `character varying(255)` | No | None | — | — | Monthly attendance remark for the enrollment and class. |

PK `attendance_monthly_remarks_pkey` (`class_schedule_id`, `month`, `enrollment_id`)

## Module D – Driving Training Management

### `courses`

Driving course catalog, list price and required training duration.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('courses_id_seq'::regclass)` | PK | — | Row identifier. |
| `code` | `character varying(20)` | No | None | U1 | — | Business code identifying the catalog or roster entry. |
| `name` | `character varying(255)` | No | None | — | — | Display name. |
| `description` | `text` | Yes | NULL | — | — | Description displayed for the catalog item or charge. |
| `required_sessions` | `integer` | No | `1` | — | — | Legacy planned session count. Verified progress uses required_minutes. Retained for legacy compatibility. |
| `fee` | `numeric(10,2)` | No | `'0'::numeric` | — | — | Course list price in pesos, used to assess a new enrollment. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `required_minutes` | `integer` | Yes | NULL | — | — | Course duration target in whole minutes. |

U1 `courses_code_unique` (`code`) · PK `courses_pkey` (`id`)

### `course_enrollments`

Trainee registration in a course with preferences and registrar review.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('course_enrollments_id_seq'::regclass)` | PK | — | Row identifier. |
| `trainee_id` | `bigint` | No | None | FK | `trainees.id` | Driving learner concerned. |
| `course_id` | `bigint` | No | None | FK | `courses.id` | Driving course concerned. |
| `program_type` | `character varying(30)` | Yes | NULL | — | — | Driving program selected at registration. |
| `enrolled_at` | `date` | No | None | — | — | Course application or enrollment date. |
| `status` | `character varying(20)` | No | `'ongoing'::character varying` | — | — | Driving enrollment state, including ongoing, completed or dropped. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `training_purpose` | `text` | Yes | NULL | — | — | Trainee's stated purpose for training. |
| `preferred_schedule` | `character varying(20)` | Yes | NULL | — | — | Schedule preference from the registration form; does not reserve a slot. |
| `preferred_transmission` | `character varying(20)` | Yes | NULL | — | — | Requested transmission type. |
| `preferred_day` | `character varying(15)` | Yes | NULL | — | — | Preferred training day. |
| `preferred_date` | `date` | Yes | NULL | — | — | Preferred training date. |
| `preferred_time` | `time(0) without time zone` | Yes | NULL | — | — | Preferred training time. |
| `review_status` | `character varying(24)` | No | `'pending'::character varying` | — | — | Registrar workflow state of the submission. |
| `review_note` | `text` | Yes | NULL | — | — | Registrar review note. |
| `reviewed_by` | `bigint` | Yes | NULL | FK | `users.id` | Account responsible for the review. |
| `reviewed_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the review decision was recorded. |

PK `course_enrollments_pkey` (`id`)

### `instructors`

Driving instructor identity, credentials and availability.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('instructors_id_seq'::regclass)` | PK | — | Row identifier. |
| `user_id` | `bigint` | Yes | NULL | FK | `users.id` | Linked user account. |
| `name` | `character varying(255)` | No | None | — | — | Legacy display name used when the linked account and structured names do not supply one. Retained for legacy compatibility. |
| `license_no` | `character varying(50)` | Yes | NULL | — | — | Recorded driving license number. |
| `contact_no` | `character varying(30)` | Yes | NULL | — | — | Contact telephone number. |
| `specialization` | `character varying(20)` | No | `'Both'::character varying` | — | — | Instructor's recorded training specialization. |
| `status` | `character varying(20)` | No | `'active'::character varying` | — | — | Instructor activity state used in assignment eligibility. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `first_name` | `character varying(255)` | Yes | NULL | — | — | Given name. |
| `middle_name` | `character varying(255)` | Yes | NULL | — | — | Middle name. |
| `last_name` | `character varying(255)` | Yes | NULL | — | — | Family name. |
| `accreditation_no` | `character varying(255)` | Yes | NULL | — | — | LTO driving instructor accreditation identifier. |
| `accreditation_expires_on` | `date` | Yes | NULL | — | — | Last valid date for recorded instructor accreditation. |

PK `instructors_pkey` (`id`)

### `vehicles`

Training fleet, operational status and document expiry dates.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('vehicles_id_seq'::regclass)` | PK | — | Row identifier. |
| `plate_no` | `character varying(20)` | No | None | U1 | — | Registered vehicle plate number. |
| `model` | `character varying(255)` | No | None | — | — | Vehicle model. |
| `type` | `character varying(20)` | No | `'Car'::character varying` | — | — | Vehicle category. |
| `transmission` | `character varying(20)` | No | `'Manual'::character varying` | — | — | Vehicle transmission type. |
| `status` | `character varying(20)` | No | `'available'::character varying` | — | — | Availability for driving training, including maintenance. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `registration_expires_on` | `date` | Yes | NULL | — | — | Last valid date for vehicle registration. |
| `insurance_expires_on` | `date` | Yes | NULL | — | — | Last valid date for vehicle insurance. |

PK `vehicles_pkey` (`id`) · U1 `vehicles_plate_no_unique` (`plate_no`)

### `training_sessions`

Individual booking and attendance record, optionally part of a group lecture.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('training_sessions_id_seq'::regclass)` | PK | — | Row identifier. |
| `course_enrollment_id` | `bigint` | No | None | U1, FK | `course_enrollments.id` | Driving registration associated with this record. |
| `instructor_id` | `bigint` | No | None | FK | `instructors.id` | Driving instructor assigned to the training. |
| `vehicle_id` | `bigint` | Yes | NULL | FK | `vehicles.id` | Vehicle booked for this lesson. |
| `session_date` | `date` | No | None | — | — | Calendar date of the lecture or individual lesson. |
| `start_time` | `time(0) without time zone` | No | None | — | — | Beginning of the booked interval. |
| `end_time` | `time(0) without time zone` | No | None | — | — | End of the booked interval. |
| `status` | `character varying(20)` | No | `'scheduled'::character varying` | — | — | Booking or lesson state, including scheduled, completed, cancelled and no_show. |
| `attendance` | `character varying(10)` | Yes | NULL | — | — | Individual attendance outcome for this trainee in this session. |
| `score` | `smallint` | Yes | NULL | — | — | Optional instructor-recorded lesson score. |
| `remarks` | `character varying(255)` | Yes | NULL | — | — | Free-text note attached to the transaction or lesson. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `attendance_verified_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time an authorized verifier confirmed the attendance record. |
| `attendance_verified_by` | `bigint` | Yes | NULL | FK | `users.id` | Account that verified the attendance. |
| `scheduled_minutes` | `integer` | Yes | NULL | — | — | Planned training interval in whole minutes. |
| `actual_minutes` | `integer` | Yes | NULL | — | — | Individual attended minutes; credit also requires attendance verification. |
| `lecture_id` | `bigint` | Yes | NULL | U1, FK | `tdc_lectures.id` | Group lecture that generated the individual attendance slot. |

U1 `one_attendee_per_lecture` (`lecture_id`, `course_enrollment_id`) · PK `training_sessions_pkey` (`id`)

### `tdc_batches`

TDC group roster header identifying course, instructor and capacity.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('tdc_batches_id_seq'::regclass)` | PK | — | Row identifier. |
| `code` | `character varying(255)` | No | None | U1 | — | Business code identifying the catalog or roster entry. |
| `course_id` | `bigint` | No | None | FK | `courses.id` | Driving course concerned. |
| `instructor_id` | `bigint` | No | None | FK | `instructors.id` | Driving instructor assigned to the training. |
| `capacity` | `integer` | No | None | — | — | Maximum number of learner places. |

U1 `tdc_batches_code_unique` (`code`) · PK `tdc_batches_pkey` (`id`)

### `tdc_memberships`

Assignment of one driving enrollment to a TDC batch.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('tdc_memberships_id_seq'::regclass)` | PK | — | Row identifier. |
| `batch_id` | `bigint` | No | None | U1, FK | `tdc_batches.id` | TDC group associated with this roster entry or lecture. |
| `course_enrollment_id` | `bigint` | No | None | U1, FK | `course_enrollments.id` | Driving registration associated with this record. |

U1 `tdc_memberships_batch_id_course_enrollment_id_unique` (`batch_id`, `course_enrollment_id`) · PK `tdc_memberships_pkey` (`id`)

### `tdc_lectures`

Dated classroom interval reserved for a TDC batch.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('tdc_lectures_id_seq'::regclass)` | PK | — | Row identifier. |
| `batch_id` | `bigint` | No | None | FK | `tdc_batches.id` | TDC group associated with this roster entry or lecture. |
| `room_id` | `bigint` | No | None | FK | `rooms.id` | Assigned classroom. |
| `session_date` | `date` | No | None | — | — | Calendar date of the lecture or individual lesson. |
| `start_time` | `time(0) without time zone` | No | None | — | — | Beginning of the booked interval. |
| `end_time` | `time(0) without time zone` | No | None | — | — | End of the booked interval. |

PK `tdc_lectures_pkey` (`id`)

### `driving_assessments`

Scored examination or practical assessment attempt, including revision history.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('driving_assessments_id_seq'::regclass)` | PK | — | Row identifier. |
| `course_enrollment_id` | `bigint` | No | None | FK | `course_enrollments.id` | Driving registration associated with this record. |
| `exam_date` | `date` | No | None | — | — | Date of the final examination or practical assessment. |
| `score` | `integer` | No | None | — | — | Points awarded on this attempt. |
| `maximum` | `integer` | No | None | — | — | Maximum possible points on this attempt. |
| `passing_percent` | `smallint` | Yes | NULL | — | — | Configured passing percentage saved with the attempt, when applicable. |
| `result` | `character varying(12)` | No | None | — | — | Assessor-recorded passed or failed result. |
| `recorded_by` | `bigint` | No | None | FK | `users.id` | Account that encoded the assessment. |
| `corrects_id` | `bigint` | Yes | NULL | U1, FK | `driving_assessments.id` | Earlier assessment revision superseded by this entry. |
| `reason` | `character varying(255)` | Yes | NULL | — | — | Recorded justification for the action or change. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |

U1 `driving_assessments_corrects_id_unique` (`corrects_id`) · PK `driving_assessments_pkey` (`id`)

### `driving_certificates`

Issued certificate linked to an enrollment and its supporting assessment.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('driving_certificates_id_seq'::regclass)` | PK | — | Row identifier. |
| `course_enrollment_id` | `bigint` | No | None | FK | `course_enrollments.id` | Driving registration associated with this record. |
| `assessment_id` | `bigint` | No | None | FK | `driving_assessments.id` | Passing assessment used for issuance. |
| `number` | `character varying(100)` | No | None | U1 | — | Issued certificate number. |
| `issued_on` | `date` | No | None | — | — | Date shown as the issue date on the certificate. |
| `issued_by` | `bigint` | No | None | FK | `users.id` | Account that recorded certificate issuance. |
| `status` | `character varying(12)` | No | `'issued'::character varying` | — | — | Local issuance state, issued or void. |
| `ltms_status` | `character varying(24)` | No | `'pending'::character varying` | — | — | Local tracking state of manual external encoding. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |

U1 `driving_certificates_number_unique` (`number`) · PK `driving_certificates_pkey` (`id`)

### `certificate_events`

Manual encoding, correction-status and void history for a certificate.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('certificate_events_id_seq'::regclass)` | PK | — | Row identifier. |
| `certificate_id` | `bigint` | No | None | FK | `driving_certificates.id` | Issued certificate affected by the event. |
| `user_id` | `bigint` | No | None | FK | `users.id` | Linked user account. |
| `action` | `character varying(255)` | No | None | — | — | Operation or status transition recorded by this event. |
| `reason` | `character varying(255)` | No | None | — | — | Recorded justification for the action or change. |
| `effective_on` | `date` | No | None | — | — | Date on which the certificate action took effect. |
| `recorded_at` | `timestamp(0) without time zone` | No | None | — | — | Time the certificate action was entered. |

PK `certificate_events_pkey` (`id`)

## Module E – Financial Management

### `charges`

Assessed amount payable by a learner account, optionally tied to enrollment.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('charges_id_seq'::regclass)` | PK | — | Row identifier. |
| `payable_type` | `character varying(255)` | No | None | — | — | Learner account discriminator: student or trainee. |
| `payable_id` | `bigint` | No | None | — | — | ID in the learner table selected by payable_type. |
| `description` | `character varying(255)` | No | None | — | — | Description displayed for the catalog item or charge. |
| `amount` | `numeric(10,2)` | No | None | — | — | Current assessed amount in pesos, including reassessments. |
| `due_date` | `date` | Yes | NULL | — | — | Date the assessed charge is due. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `enrollment_id` | `bigint` | Yes | NULL | U2, FK | `enrollments.id` | SHS registration associated with this record. |
| `course_enrollment_id` | `bigint` | Yes | NULL | U1, FK | `course_enrollments.id` | Driving registration associated with this record. |

U1 `charges_course_enrollment_id_unique` (`course_enrollment_id`) · U2 `charges_enrollment_id_unique` (`enrollment_id`) · PK `charges_pkey` (`id`)

### `payments`

Original receipt, collection method, payer, snapshot and void approval.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('payments_id_seq'::regclass)` | PK | — | Row identifier. |
| `payable_type` | `character varying(255)` | No | None | — | — | Learner account discriminator: student or trainee. |
| `payable_id` | `bigint` | No | None | — | — | ID in the learner table selected by payable_type. |
| `or_number` | `character varying(30)` | No | None | U1 | — | Original official receipt reference; immutable after issuance. |
| `amount` | `numeric(10,2)` | No | None | — | — | Original gross receipt amount in pesos. |
| `method` | `character varying(20)` | No | `'cash'::character varying` | — | — | Collection method recorded on the receipt. |
| `paid_at` | `date` | No | None | — | — | Business date of receipt. |
| `received_by` | `bigint` | Yes | NULL | FK | `users.id` | Account that received the payment. |
| `remarks` | `character varying(255)` | Yes | NULL | — | — | Free-text note attached to the transaction or lesson. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `balance_after` | `numeric(12,2)` | Yes | NULL | — | — | Outstanding account balance recorded when the receipt was posted, in pesos. |
| `reversal_reason` | `character varying(500)` | Yes | NULL | — | — | Cashier's reason for requesting a void. |
| `requested_by` | `bigint` | Yes | NULL | FK | `users.id` | Account that submitted the request. |
| `requested_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the void was requested. |
| `approved_by` | `bigint` | Yes | NULL | FK | `users.id` | Independent approver of the financial action. |
| `reversed_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the receipt was voided following approval. |

U1 `payments_or_number_unique` (`or_number`) · PK `payments_pkey` (`id`)

### `payment_events`

Receipt posting, allocation, refund and void event history.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('payment_events_id_seq'::regclass)` | PK | — | Row identifier. |
| `payment_id` | `bigint` | No | None | FK | `payments.id` | Original receipt associated with the transaction. |
| `kind` | `character varying(20)` | No | None | — | — | Receipt posting, allocation, refund or void. |
| `centavos` | `bigint` | No | None | — | — | Nonnegative transaction magnitude in centavos; the event kind determines its effect. |
| `action_date` | `date` | No | None | — | — | Manila business date assigned to the financial event. |
| `refund_method` | `character varying(12)` | Yes | NULL | — | — | Disbursement method when recording a refund. |
| `cashier_id` | `bigint` | Yes | NULL | FK | `users.id` | Cashier whose drawer or refund is recorded. |
| `request_key` | `uuid` | No | None | U1 | — | Unique operation identifier used to detect duplicate submissions. |
| `reason` | `character varying(500)` | No | None | — | — | Recorded justification for the action or change. |
| `user_id` | `bigint` | No | None | FK | `users.id` | Linked user account. |
| `created_at` | `timestamp(0) without time zone` | No | None | — | — | Time the row was created. |

PK `payment_events_pkey` (`id`) · U1 `payment_events_request_key_unique` (`request_key`)

### `payment_allocations`

Signed event lines applying or reversing receipt funds against specific charges.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('payment_allocations_id_seq'::regclass)` | PK | — | Row identifier. |
| `event_id` | `bigint` | No | None | U1, FK | `payment_events.id` | Financial event that produced this signed allocation. |
| `payment_id` | `bigint` | No | None | FK | `payments.id` | Original receipt associated with the transaction. |
| `charge_id` | `bigint` | No | None | U1, FK | `charges.id` | Assessed charge affected by the record. |
| `centavos` | `bigint` | No | None | — | — | Signed allocation line; positive applies funds and negative reopens the charge. |

U1 `payment_allocations_event_id_charge_id_unique` (`event_id`, `charge_id`) · PK `payment_allocations_pkey` (`id`)

### `charge_adjustments`

Before and after assessed amounts for a charge reassessment.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('charge_adjustments_id_seq'::regclass)` | PK | — | Row identifier. |
| `charge_id` | `bigint` | No | None | FK | `charges.id` | Assessed charge affected by the record. |
| `before_centavos` | `bigint` | No | None | — | — | Previous assessed amount in integer centavos. |
| `after_centavos` | `bigint` | No | None | — | — | Revised assessed amount in integer centavos. |
| `user_id` | `bigint` | No | None | FK | `users.id` | Linked user account. |
| `reason` | `character varying(255)` | No | None | — | — | Recorded justification for the action or change. |
| `created_at` | `timestamp(0) without time zone` | No | None | — | — | Time the row was created. |

PK `charge_adjustments_pkey` (`id`)

### `cash_reconciliations`

Cashier drawer count and collections snapshot for a business date.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('cash_reconciliations_id_seq'::regclass)` | PK | — | Row identifier. |
| `cashier_id` | `bigint` | No | None | U1, FK | `users.id` | Cashier whose drawer or refund is recorded. |
| `business_date` | `date` | No | None | U1 | — | Manila business date being reconciled. |
| `collections` | `json` | No | None | — | — | Snapshot of receipt counts, amounts and collection methods used for the drawer count. |
| `counted_cash` | `numeric(12,2)` | No | None | — | — | Cash physically counted, in pesos. |
| `note` | `character varying(500)` | Yes | NULL | — | — | Cashier explanation for a reconciliation variance. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `variance` | `numeric(14,2)` | No | `'0'::numeric` | — | — | Counted cash minus expected cash, in pesos. |

U1 `cash_reconciliations_cashier_id_business_date_unique` (`cashier_id`, `business_date`) · PK `cash_reconciliations_pkey` (`id`)

### `financial_requests`

Requests for independent approval of charges, closed-day receipts and refunds.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('financial_requests_id_seq'::regclass)` | PK | — | Row identifier. |
| `kind` | `character varying(255)` | No | None | — | — | Workflow requested: charge, payment or refund. |
| `student_id` | `bigint` | Yes | NULL | FK | `students.id` | SHS learner concerned. |
| `trainee_id` | `bigint` | Yes | NULL | FK | `trainees.id` | Driving learner concerned. |
| `details` | `json` | No | None | — | — | Request-specific approval payload, such as amounts, target allocations and receipt references. |
| `requested_by` | `bigint` | No | None | FK | `users.id` | Account that submitted the request. |
| `approved_by` | `bigint` | Yes | NULL | FK | `users.id` | Independent approver of the financial action. |
| `charge_id` | `bigint` | Yes | NULL | FK | `charges.id` | Assessed charge affected by the record. |
| `payment_id` | `bigint` | Yes | NULL | FK | `payments.id` | Original receipt associated with the transaction. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |

PK `financial_requests_pkey` (`id`)

### `receipt_counter`

Serialized sequence used by cashier receipt issuance.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('receipt_counter_id_seq'::regclass)` | PK | — | Row identifier. |
| `last_number` | `bigint` | No | None | — | — | Last issued sequential cashier receipt counter value. |

PK `receipt_counter_pkey` (`id`)

### `financial_migration_totals`

Department-level reconciliation snapshot captured when the ledger was introduced.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `department` | `character varying(255)` | No | None | PK | — | Migration reporting bucket: student (SHS) or trainee (driving). |
| `assessed` | `bigint` | No | None | — | — | Total assessed charges at migration, in centavos. |
| `gross` | `bigint` | No | None | — | — | Total original receipts at migration, in centavos. |
| `voided` | `bigint` | No | None | — | — | Total voided receipts at migration, in centavos. |
| `old_balance` | `bigint` | No | None | — | — | Pre-ledger net account balance at migration, in centavos. |
| `new_balance` | `bigint` | No | None | — | — | Outstanding assessed charges at migration before any new allocations, in centavos. |
| `unapplied` | `bigint` | No | None | — | — | Unallocated valid receipts at migration, in centavos. |
| `allocated` | `bigint` | No | None | — | — | Total allocations at migration, in centavos. |
| `receipts_for_review` | `bigint` | No | None | — | — | Count of posted legacy receipts flagged for reconciliation. |
| `fee_discrepancies` | `bigint` | No | None | — | — | Count of SHS enrollment fee discrepancies identified at migration. |

PK `financial_migration_totals_pkey` (`department`)

### `enrollment_fee_reviews`

Historical SHS fee and linked-charge discrepancies identified at ledger migration.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `enrollment_id` | `bigint` | No | None | PK | — | SHS enrollment ID captured in the migration review snapshot. |
| `student_id` | `bigint` | No | None | — | — | SHS learner ID captured in the migration review snapshot. |
| `legacy_fee` | `numeric(10,2)` | No | None | — | — | Original SHS enrollment fee in pesos at migration. |
| `linked_charge` | `numeric(10,2)` | Yes | NULL | — | — | Value in pesos of the linked charge at migration, when present. |

PK `enrollment_fee_reviews_pkey` (`enrollment_id`)

## Module F – Documents and Notifications

### `documents`

Learner requirement or uploaded document metadata and registrar review.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('documents_id_seq'::regclass)` | PK | — | Row identifier. |
| `documentable_type` | `character varying(255)` | No | None | — | — | Owner discriminator identifying a student or trainee. |
| `documentable_id` | `bigint` | No | None | — | — | ID in the learner table selected by documentable_type. |
| `title` | `character varying(255)` | No | None | — | — | Display title. |
| `path` | `character varying(255)` | No | None | — | — | Storage location of the uploaded file; a requirement may precede upload. |
| `original_name` | `character varying(255)` | No | None | — | — | Original filename supplied for the document. |
| `uploaded_by` | `bigint` | Yes | NULL | FK | `users.id` | Account that supplied the uploaded document. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |
| `review_status` | `character varying(24)` | No | `'submitted'::character varying` | — | — | Registrar workflow state of the submission. |
| `review_note` | `text` | Yes | NULL | — | — | Registrar review note. |
| `reviewed_by` | `bigint` | Yes | NULL | FK | `users.id` | Account responsible for the review. |
| `reviewed_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the review decision was recorded. |

PK `documents_pkey` (`id`)

### `announcements`

DCTR announcements by audience.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('announcements_id_seq'::regclass)` | PK | — | Row identifier. |
| `title` | `character varying(255)` | No | None | — | — | Display title. |
| `body` | `text` | No | None | — | — | Announcement content. |
| `audience` | `character varying(10)` | No | `'all'::character varying` | — | — | Audience group to which the announcement is visible. |
| `created_by` | `bigint` | Yes | NULL | FK | `users.id` | Account that published the announcement. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |

PK `announcements_pkey` (`id`)

### `learner_notices`

Individually addressed notices with sender and read state.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('learner_notices_id_seq'::regclass)` | PK | — | Row identifier. |
| `sender_id` | `bigint` | Yes | NULL | FK | `users.id` | Sending account. |
| `recipient_id` | `bigint` | No | None | FK | `users.id` | Intended recipient account. |
| `subject` | `character varying(150)` | No | None | — | — | Subject line of an individually addressed notice. |
| `message` | `text` | No | None | — | — | Notification text shown to the recipient. |
| `created_at` | `timestamp(0) without time zone` | No | None | — | — | Time the row was created. |
| `read_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the recipient marked the notice read. |

PK `learner_notices_pkey` (`id`)

### `schedule_notices`

Account-specific schedule-change notifications.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('schedule_notices_id_seq'::regclass)` | PK | — | Row identifier. |
| `user_id` | `bigint` | No | None | FK | `users.id` | Linked user account. |
| `message` | `text` | No | None | — | — | Notification text shown to the recipient. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Time the row was last updated. |

PK `schedule_notices_pkey` (`id`)

## Module G – Academic Grading and Assessment

### `grading_policies`

Versioned curriculum, school year, method, passing threshold and activation.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('grading_policies_id_seq'::regclass)` | PK | — | Surrogate row identifier. |
| `version` | `character varying(255)` | No | None | U1 | — | Unique immutable version name assigned at configuration. |
| `curriculum` | `character varying(255)` | No | None | — | — | Curriculum covered by this version. |
| `school_year` | `character varying(9)` | No | None | — | — | Applicable school year. |
| `grade_level` | `smallint` | No | None | — | — | Applicable grade level. Initial policy covers Grade 11. |
| `method` | `character varying(20)` | No | `'transmuted'::character varying` | — | — | Calculation method: transmuted or zero_based. |
| `passing_grade` | `smallint` | No | `'75'::smallint` | — | — | Threshold used for the released final result. |
| `enabled` | `boolean` | No | `false` | — | — | Eligibility flag checked during assignment. |

U1 `grading_policies_version_unique` (`version`) · PK `PRIMARY` (`id`)

### `grading_classifications`

Eligible subject classifications within a policy version.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('grading_classifications_id_seq'::regclass)` | PK | — | Surrogate row identifier. |
| `grading_policy_id` | `bigint` | No | None | U1, FK | `grading_policies.id` | Identifies the related grading policies record. |
| `code` | `character varying(80)` | No | None | U1 | — | Explicit subject classification code within this version. |
| `enabled` | `boolean` | No | None | — | — | Eligibility flag checked during assignment. |

U1 `grading_classifications_grading_policy_id_code_unique` (`grading_policy_id`, `code`) · PK `PRIMARY` (`id`)

### `grading_component_weights`

Component weights and examination shares for a classification.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('grading_component_weights_id_seq'::regclass)` | PK | — | Surrogate row identifier. |
| `grading_classification_id` | `bigint` | No | None | U1, FK | `grading_classifications.id` | Identifies the related grading classifications record. |
| `component` | `character varying(12)` | No | None | U1 | — | Component or examination subcomponent code. |
| `weight` | `smallint` | No | None | — | — | Percentage of the component or examination subtotal. |

PK `grading_component_weights_pkey` (`id`) · U1 `unique_grading_weight` (`grading_classification_id`, `component`)

### `grading_transmutations`

Inclusive transmutation thresholds for a policy version.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('grading_transmutations_id_seq'::regclass)` | PK | — | Surrogate row identifier. |
| `grading_policy_id` | `bigint` | No | None | U1, FK | `grading_policies.id` | Identifies the related grading policies record. |
| `lower_hundredths` | `smallint` | No | None | — | — | Inclusive lower initial grade threshold in hundredths. |
| `grade` | `smallint` | No | None | U1 | — | Whole-number grade. |

U1 `grading_transmutations_grading_policy_id_grade_unique` (`grading_policy_id`, `grade`) · PK `PRIMARY` (`id`)

### `class_gradebooks`

One subject offering and grading period with submission and review state.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('class_gradebooks_id_seq'::regclass)` | PK | — | Surrogate row identifier. |
| `grading_policy_id` | `bigint` | No | None | FK | `grading_policies.id` | Identifies the related grading policies record. |
| `academic_term_id` | `bigint` | No | None | U1, FK | `academic_terms.id` | Identifies the related academic terms record. |
| `section_id` | `bigint` | No | None | U1, FK | `sections.id` | Identifies the related sections record. |
| `subject_id` | `bigint` | No | None | U1, FK | `subjects.id` | Identifies the related subjects record. |
| `classification` | `character varying(255)` | No | None | — | — | Selected policy classification code. Validated in the application. |
| `grading_period` | `smallint` | No | None | U1 | — | One of three grading periods within this offering. |
| `status` | `character varying(255)` | No | `'draft'::character varying` | — | — | Workflow state controlled by the application. |
| `submitted_by` | `bigint` | Yes | NULL | FK | `users.id` | Account that submitted this class record. |
| `reviewed_by` | `bigint` | Yes | NULL | FK | `users.id` | Account responsible for the review decision. |
| `review_note` | `text` | Yes | NULL | — | — | Reason when the School Head returns a submission. |
| `submission_digest` | `character varying(64)` | Yes | NULL | — | — | SHA-256 fingerprint of submitted evidence and policy for approval verification. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Creation time. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Most recent recorded change time. |

PK `class_gradebooks_pkey` (`id`) · U1 `unique_class_period` (`academic_term_id`, `section_id`, `subject_id`, `grading_period`)

### `assessment_activities`

Class assessment, component, date and highest possible score.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('assessment_activities_id_seq'::regclass)` | PK | — | Surrogate row identifier. |
| `class_gradebook_id` | `bigint` | No | None | FK | `class_gradebooks.id` | Identifies the related class gradebooks record. |
| `title` | `character varying(255)` | No | None | — | — | Teacher-assigned activity title. |
| `component` | `character varying(12)` | No | None | — | — | Component or examination subcomponent code. |
| `assessed_on` | `date` | No | None | — | — | Activity assessment date. |
| `maximum` | `numeric(10,2)` | No | None | — | — | Highest possible score. Application requires a positive value. |

PK `assessment_activities_pkey` (`id`)

### `assessment_scores`

Individual raw score for an enrollment and activity.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('assessment_scores_id_seq'::regclass)` | PK | — | Surrogate row identifier. |
| `assessment_activity_id` | `bigint` | No | None | U1, FK | `assessment_activities.id` | Identifies the related assessment activities record. |
| `enrollment_id` | `bigint` | No | None | U1, FK | `enrollments.id` | Identifies the related enrollments record. |
| `score` | `numeric(10,2)` | No | None | — | — | Earned points from zero to the activity maximum. Missing evidence has no row. |

U1 `assessment_scores_assessment_activity_id_enrollment_id_unique` (`assessment_activity_id`, `enrollment_id`) · PK `PRIMARY` (`id`)

### `term_grade_revisions`

Approved term-grade evidence and its numbered revisions.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('term_grade_revisions_id_seq'::regclass)` | PK | — | Surrogate row identifier. |
| `class_gradebook_id` | `bigint` | No | None | U1, FK | `class_gradebooks.id` | Identifies the related class gradebooks record. |
| `enrollment_id` | `bigint` | No | None | U1, FK | `enrollments.id` | Identifies the related enrollments record. |
| `revision` | `integer` | No | None | U1 | — | Sequential approval version for this learner and class record. |
| `initial` | `numeric(5,2)` | No | None | — | — | Initial weighted result rounded to two decimals for lookup. |
| `grade` | `smallint` | No | None | — | — | Whole-number grade. |
| `evidence` | `json` | No | None | — | — | Snapshot of component score and maximum pairs at approval. |
| `approved_by` | `bigint` | No | None | FK | `users.id` | Approving School Head account. |
| `approved_at` | `timestamp(0) without time zone` | No | None | — | — | Release timestamp. |

PK `term_grade_revisions_pkey` (`id`) · U1 `unique_grade_revision` (`class_gradebook_id`, `enrollment_id`, `revision`)

### `final_grade_revisions`

Final grade supported by three specific approved term revisions.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('final_grade_revisions_id_seq'::regclass)` | PK | — | Surrogate row identifier. |
| `first_revision_id` | `bigint` | No | None | U1, FK | `term_grade_revisions.id` | Identifies the related term grade revisions record. |
| `second_revision_id` | `bigint` | No | None | U1, FK | `term_grade_revisions.id` | Identifies the related term grade revisions record. |
| `third_revision_id` | `bigint` | No | None | U1, FK | `term_grade_revisions.id` | Identifies the related term grade revisions record. |
| `grade` | `smallint` | No | None | — | — | Whole-number grade. |
| `approved_at` | `timestamp(0) without time zone` | No | None | — | — | Release timestamp. |

PK `final_grade_revisions_pkey` (`id`) · U1 `unique_final_evidence` (`first_revision_id`, `second_revision_id`, `third_revision_id`)

### `grade_corrections`

Requests and decisions concerning corrections to an approved score.

| Column | PostgreSQL type | Nullable | Default or stored expression | Keys | FK target | Description and remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint` | No | `nextval('grade_corrections_id_seq'::regclass)` | PK | — | Surrogate row identifier. |
| `assessment_score_id` | `bigint` | No | None | FK | `assessment_scores.id` | Identifies the related assessment scores record. |
| `previous` | `numeric(10,2)` | No | None | — | — | Recorded raw score when the request was filed. Compared at acceptance. |
| `proposed` | `numeric(10,2)` | No | None | — | — | Proposed replacement within the activity score range. |
| `reason` | `text` | No | None | — | — | Required explanation for the correction. |
| `supporting_reference` | `character varying(255)` | No | None | — | — | Required supporting document or record reference. Free text. |
| `requested_by` | `bigint` | No | None | FK | `users.id` | Account initiating the correction. |
| `reviewed_by` | `bigint` | Yes | NULL | FK | `users.id` | Account responsible for the review decision. |
| `status` | `character varying(255)` | No | `'pending'::character varying` | — | — | Workflow state controlled by the application. |
| `created_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Creation time. |
| `updated_at` | `timestamp(0) without time zone` | Yes | NULL | — | — | Most recent recorded change time. |

PK `grade_corrections_pkey` (`id`)
