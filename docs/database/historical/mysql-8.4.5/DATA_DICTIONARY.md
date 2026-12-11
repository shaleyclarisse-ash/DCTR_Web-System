# Data dictionary

The 496 physical columns below belong to 56 business tables. MySQL types reproduce COLUMN_TYPE, including precision, unsignedness and enum literals. “None” means no explicit default on a required column. NULL on a nullable column denotes its effective default. AI denotes auto-increment. PK and U labels refer to the full ordered key definitions printed below each table; members of composite keys are unique only in combination. Foreign-key actions are in [Database relationships](DATABASE_RELATIONSHIPS.md).

## User access and audit management

### `users`

Login account, credential hash, activity flag and default workspace.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `name` | `varchar(255)` | No | None | — | — | Display name. |
| `email` | `varchar(255)` | No | None | U1 | — | Email address. |
| `role` | `varchar(20)` | No | `student` | — | — | Default workspace and legacy compatibility key; role_user records actual assignments. |
| `is_active` | `tinyint(1)` | No | `1` | — | — | Whether authentication and authenticated workspace access are enabled. |
| `email_verified_at` | `timestamp` | Yes | NULL | — | — | Time the account email address was verified. |
| `password` | `varchar(255)` | No | None | — | — | Stored password hash. |
| `remember_token` | `varchar(100)` | Yes | NULL | — | — | Authentication framework's persistent-login token field. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `google_id` | `varchar(255)` | Yes | NULL | U2 | — | External Google account identifier. |

Primary key (`id`) · U1 `users_email_unique` (`email`) · U2 `users_google_id_unique` (`google_id`).

### `roles`

Named workspaces available for assignment.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `name` | `varchar(100)` | No | None | U1 | — | Workspace key used by authorization. |

Primary key (`id`) · U1 `roles_name_unique` (`name`).

### `permissions`

Named operations checked by server-side authorization.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `name` | `varchar(100)` | No | None | U1 | — | Server-side operation key, generally a named route. |

Primary key (`id`) · U1 `permissions_name_unique` (`name`).

### `role_user`

Membership of an account in a role.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `user_id` | `bigint unsigned` | No | None | PK, FK | `users.id` | Linked user account. |
| `role_id` | `bigint unsigned` | No | None | PK, FK | `roles.id` | Workspace role in this assignment. |

Primary key (`user_id`, `role_id`).

### `permission_role`

Allowed operations and enabled flag within a role boundary.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `role_id` | `bigint unsigned` | No | None | PK, FK | `roles.id` | Workspace role in this assignment. |
| `permission_id` | `bigint unsigned` | No | None | PK, FK | `permissions.id` | Operation associated with the role. |
| `enabled` | `tinyint(1)` | No | `1` | — | — | Whether the role currently grants this operation. |

Primary key (`role_id`, `permission_id`).

### `audit_logs`

Append-only index of significant changes and authorized exports.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `user_id` | `bigint unsigned` | Yes | NULL | — | — | Actor ID retained independently of the user account; NULL can represent a system event. |
| `module` | `varchar(40)` | No | None | — | — | Functional area that recorded the audit event. |
| `action` | `varchar(80)` | No | None | — | — | Operation or status transition recorded by this event. |
| `record_type` | `varchar(80)` | No | None | — | — | Table, model label or export route identifying the affected record category. |
| `record_id` | `varchar(100)` | Yes | NULL | — | — | Source record identifier or export context; format depends on record_type. |
| `changes` | `json` | Yes | NULL | — | — | Structured change details or source IDs. Sensitive profile updates record field names. |
| `created_at` | `timestamp` | No | None | — | — | Time the row was created. |

Primary key (`id`).

## Shared learner identity and registration

### `persons`

Shared personal, contact and current address record used by either learner profile.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `first_name` | `varchar(255)` | No | None | — | — | Given name. |
| `last_name` | `varchar(255)` | No | None | — | — | Family name. |
| `middle_name` | `varchar(255)` | Yes | NULL | — | — | Middle name. |
| `birthdate` | `date` | Yes | NULL | — | — | Date of birth. |
| `sex` | `varchar(10)` | Yes | NULL | — | — | Sex recorded at registration. |
| `place_of_birth` | `varchar(150)` | Yes | NULL | — | — | Place of birth recorded at registration. |
| `contact_no` | `varchar(30)` | Yes | NULL | — | — | Contact telephone number. |
| `email` | `varchar(255)` | Yes | NULL | — | — | Email address. |
| `address` | `text` | Yes | NULL | — | — | Current address as a single string; updated from structured parts where available. |
| `house_no` | `varchar(255)` | Yes | NULL | — | — | House or building number. |
| `street_name` | `varchar(255)` | Yes | NULL | — | — | Street name. |
| `barangay` | `varchar(255)` | Yes | NULL | — | — | Barangay of residence. |
| `city` | `varchar(255)` | Yes | NULL | — | — | City or municipality. |
| `province` | `varchar(255)` | Yes | NULL | — | — | Province of residence. |
| `country` | `varchar(255)` | Yes | NULL | — | — | Country of residence. |
| `region` | `varchar(255)` | Yes | NULL | — | — | Administrative region. |
| `zip_code` | `varchar(20)` | Yes | NULL | — | — | Postal or ZIP code, stored as text. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `deleted_at` | `timestamp` | Yes | NULL | — | — | Soft-deletion time of the retained identity record. |

Primary key (`id`).

### `students`

SHS learner identifiers, family, permanent address and prior schooling.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `user_id` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Linked user account. |
| `lrn` | `varchar(12)` | Yes | NULL | U1 | — | SHS Learner Reference Number. |
| `guardian_name` | `varchar(255)` | Yes | NULL | — | — | Name of the learner's guardian. |
| `guardian_contact` | `varchar(30)` | Yes | NULL | — | — | Guardian's contact telephone number. |
| `grade_level` | `varchar(2)` | No | `11` | — | — | SHS grade level. |
| `strand` | `varchar(20)` | Yes | NULL | — | — | SHS curriculum strand. |
| `status` | `varchar(20)` | No | `active` | — | — | SHS profile activity state. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `learner_entry_type` | `varchar(40)` | Yes | NULL | — | — | SHS entry classification from registration. |
| `program_track` | `varchar(20)` | Yes | NULL | — | — | Selected SHS curriculum track. |
| `religion` | `varchar(100)` | Yes | NULL | — | — | Religious affiliation supplied at registration. |
| `learner_classifications` | `json` | Yes | NULL | — | — | Selected learner classifications on the SHS registration form. |
| `classification_details` | `varchar(255)` | Yes | NULL | — | — | Supplementary details for learner classifications. |
| `permanent_address_same_as_current` | `tinyint(1)` | Yes | NULL | — | — | Whether the permanent address matches the current address. |
| `permanent_house_no` | `varchar(255)` | Yes | NULL | — | — | Permanent address: house or building number. |
| `permanent_street_name` | `varchar(255)` | Yes | NULL | — | — | Permanent address: street name. |
| `permanent_barangay` | `varchar(255)` | Yes | NULL | — | — | Permanent address: barangay of residence. |
| `permanent_city` | `varchar(255)` | Yes | NULL | — | — | Permanent address: city or municipality. |
| `permanent_province` | `varchar(255)` | Yes | NULL | — | — | Permanent address: province of residence. |
| `permanent_country` | `varchar(255)` | Yes | NULL | — | — | Permanent address: country of residence. |
| `permanent_zip_code` | `varchar(20)` | Yes | NULL | — | — | Permanent address: postal or zip code, stored as text. |
| `permanent_address` | `text` | Yes | NULL | — | — | Permanent address as a single string. |
| `father_name` | `varchar(255)` | Yes | NULL | — | — | Father's name recorded at registration. |
| `mother_maiden_name` | `varchar(255)` | Yes | NULL | — | — | Mother's maiden name recorded at registration. |
| `guardian_address` | `text` | Yes | NULL | — | — | Guardian's address. |
| `last_grade_level_completed` | `varchar(30)` | Yes | NULL | — | — | Most recent completed grade before this registration. |
| `last_school_attended` | `varchar(255)` | Yes | NULL | — | — | Name of the previous school. |
| `last_school_year_completed` | `varchar(9)` | Yes | NULL | — | — | Last school year the learner completed at the prior school. |
| `documents_submitted` | `json` | Yes | NULL | — | — | Registration checklist of submitted documents; files and review state are recorded separately. |
| `person_id` | `bigint unsigned` | No | None | U2, FK | `persons.id` | Shared identity behind the department profile. |

Primary key (`id`) · U1 `students_lrn_unique` (`lrn`) · U2 `students_person_id_unique` (`person_id`).

### `trainees`

Driving learner identifiers, permit and emergency contact details.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `user_id` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Linked user account. |
| `license_no` | `varchar(50)` | Yes | NULL | — | — | Recorded driving license number. |
| `status` | `varchar(20)` | No | `active` | — | — | Driving learner profile activity state. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `middle_initial` | `varchar(10)` | Yes | NULL | — | — | Driving registration middle initial; also used in display-name fallback. |
| `marital_status` | `varchar(30)` | Yes | NULL | — | — | Civil status supplied at registration. |
| `highest_education` | `varchar(100)` | Yes | NULL | — | — | Highest educational attainment supplied by the trainee. |
| `facebook_account` | `varchar(255)` | Yes | NULL | — | — | Social media account supplied on the driving registration form. |
| `contact_person` | `varchar(255)` | Yes | NULL | — | — | Emergency or alternate contact name. |
| `contact_person_no` | `varchar(30)` | Yes | NULL | — | — | Telephone number of that contact. |
| `lto_client_id` | `varchar(50)` | Yes | NULL | — | — | Trainee's LTO client identifier. |
| `person_id` | `bigint unsigned` | No | None | U1, FK | `persons.id` | Shared identity behind the department profile. |
| `student_permit_no` | `varchar(50)` | Yes | NULL | — | — | Student driver's permit number, when supplied. |

Primary key (`id`) · U1 `trainees_person_id_unique` (`person_id`).

### `shared_profiles`

Verified cross-department profile match and retained identity discrepancies.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `student_id` | `bigint unsigned` | No | None | U1, FK | `students.id` | SHS learner concerned. |
| `trainee_id` | `bigint unsigned` | No | None | U2, FK | `trainees.id` | Driving learner concerned. |
| `linked_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Administrator who verified the cross-department link. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `identity_conflicts` | `json` | Yes | NULL | — | — | Conflicting source values retained for the verified identity match. |

Primary key (`id`) · U1 `shared_profiles_student_id_unique` (`student_id`) · U2 `shared_profiles_trainee_id_unique` (`trainee_id`).

### `record_corrections`

Requested field correction, original and proposed values, and review decision.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `learner_type` | `varchar(255)` | No | None | — | — | Correction target discriminator: student or trainee. |
| `learner_id` | `bigint unsigned` | No | None | — | — | Learner ID interpreted using learner_type. |
| `field` | `varchar(255)` | No | None | — | — | Name of the profile field under review. |
| `original_value` | `varchar(255)` | Yes | NULL | — | — | Value recorded when the correction was requested. |
| `corrected_value` | `varchar(255)` | No | None | — | — | Proposed replacement value. |
| `reason` | `text` | No | None | — | — | Recorded justification for the action or change. |
| `status` | `varchar(255)` | No | `pending` | — | — | Review decision: pending, applied or declined. |
| `requested_by` | `bigint unsigned` | No | None | FK | `users.id` | Account that submitted the request. |
| `reviewed_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account responsible for the review. |
| `reviewed_at` | `timestamp` | Yes | NULL | — | — | Time the review decision was recorded. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |

Primary key (`id`).

## SHS academic management

### `academic_terms`

School-year and semester calendar with controlled activation.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `school_year` | `varchar(9)` | No | None | U2 | — | School year in YYYY-YYYY form. |
| `semester` | `enum('1st','2nd','3rd')` | No | None | U2 | — | Semester label within the school year. |
| `start_date` | `date` | Yes | NULL | — | — | First calendar date of the term. |
| `end_date` | `date` | Yes | NULL | — | — | Last calendar date of the term. |
| `status` | `enum('inactive','active')` | No | `inactive` | — | — | Calendar activation state. |
| `active_slot` | `tinyint unsigned` | Yes | Generated | U1 | — | Stored generated value: 1 for an active term, otherwise NULL. A unique index limits activation. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |

Primary key (`id`) · U1 `academic_terms_active_slot_unique` (`active_slot`) · U2 `academic_terms_school_year_semester_unique` (`school_year`, `semester`).

### `teachers`

Academic teaching profile keyed to its existing user account.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `user_id` | `bigint unsigned` | No | None | PK, FK | `users.id` | Linked user account. |

Primary key (`user_id`).

### `rooms`

Classroom code, name, seating limit and availability.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `code` | `varchar(50)` | No | None | U1 | — | Business code identifying the catalog or roster entry. |
| `name` | `varchar(255)` | No | None | — | — | Display name. |
| `capacity` | `int unsigned` | Yes | NULL | — | — | Maximum number of learner places. |
| `status` | `enum('available','unavailable')` | No | `available` | — | — | Whether this classroom is available to schedule. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |

Primary key (`id`) · U1 `rooms_code_unique` (`code`).

### `sections`

SHS class grouping, adviser, home room, strand and seat limit.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `name` | `varchar(255)` | No | None | — | — | Display name. |
| `grade_level` | `varchar(2)` | No | None | — | — | SHS grade level. |
| `strand` | `varchar(20)` | Yes | NULL | — | — | SHS curriculum strand. |
| `adviser` | `varchar(255)` | Yes | NULL | — | — | Legacy free-text adviser name; adviser_id identifies the normalized assignment. |
| `room` | `varchar(50)` | Yes | NULL | — | — | Retained free-text classroom label used when room_id is missing. |
| `capacity` | `int unsigned` | No | `40` | — | — | Maximum number of learner places. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `adviser_id` | `bigint unsigned` | Yes | NULL | FK | `teachers.user_id` | Academic adviser assigned to the section. |
| `room_id` | `bigint unsigned` | Yes | NULL | FK | `rooms.id` | Assigned classroom. |

Primary key (`id`).

### `subjects`

SHS subject catalog with grade level, strand and curriculum semester.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `code` | `varchar(30)` | No | None | U1 | — | Business code identifying the catalog or roster entry. |
| `name` | `varchar(255)` | No | None | — | — | Display name. |
| `grade_level` | `varchar(2)` | No | None | — | — | SHS grade level. |
| `strand` | `varchar(20)` | Yes | NULL | — | — | SHS curriculum strand. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `semester_number` | `tinyint unsigned` | No | `1` | — | — | Curriculum semester sequence for the subject, independent of a specific school year. |

Primary key (`id`) · U1 `subjects_code_unique` (`code`).

### `class_schedules`

Recurring subject timetable for a section, teacher, classroom and term.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `section_id` | `bigint unsigned` | No | None | FK | `sections.id` | SHS section associated with the record. |
| `subject_id` | `bigint unsigned` | No | None | FK | `subjects.id` | SHS subject being taught or graded. |
| `teacher_id` | `bigint unsigned` | Yes | NULL | FK | `teachers.user_id` | Teacher assigned to teach this class. |
| `room` | `varchar(50)` | Yes | NULL | — | — | Retained free-text classroom label used when room_id is missing. |
| `day` | `varchar(12)` | No | None | — | — | Weekday of the recurring academic class. |
| `start_time` | `time` | No | None | — | — | Beginning of the booked interval. |
| `end_time` | `time` | No | None | — | — | End of the booked interval. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `academic_term_id` | `bigint unsigned` | Yes | NULL | FK | `academic_terms.id` | Calendar term attached to this academic record. |
| `room_id` | `bigint unsigned` | Yes | NULL | FK | `rooms.id` | Assigned classroom. |

Primary key (`id`).

### `enrollments`

SHS registration of a student in a section for a term.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `student_id` | `bigint unsigned` | No | None | U1, FK | `students.id` | SHS learner concerned. |
| `section_id` | `bigint unsigned` | No | None | FK | `sections.id` | SHS section associated with the record. |
| `fee` | `decimal(10,2)` | No | `0.00` | — | — | Legacy SHS fee in pesos retained for reconciliation and fallback reads. |
| `status` | `varchar(20)` | No | `enrolled` | — | — | Academic enrollment state. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `review_status` | `varchar(24)` | No | `pending` | — | — | Registrar workflow state of the submission. |
| `review_note` | `text` | Yes | NULL | — | — | Registrar review note. |
| `reviewed_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account responsible for the review. |
| `reviewed_at` | `timestamp` | Yes | NULL | — | — | Time the review decision was recorded. |
| `academic_term_id` | `bigint unsigned` | No | None | U1, FK | `academic_terms.id` | Calendar term attached to this academic record. |

Primary key (`id`) · U1 `enrollments_student_id_academic_term_id_unique` (`student_id`, `academic_term_id`).

### `grades`

Legacy quarterly subject grade for one enrollment and grading period.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `enrollment_id` | `bigint unsigned` | No | None | U1, FK | `enrollments.id` | SHS registration associated with this record. |
| `subject_id` | `bigint unsigned` | No | None | U1, FK | `subjects.id` | SHS subject being taught or graded. |
| `period` | `tinyint unsigned` | No | None | U1 | — | Grading period number within the subject enrollment. |
| `grade` | `decimal(5,2)` | No | None | — | — | Encoded numeric grade for the period; no assessment activity breakdown. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |

Primary key (`id`) · U1 `grades_enrollment_id_subject_id_period_unique` (`enrollment_id`, `subject_id`, `period`).

### `student_attendances`

Individual daily attendance in a scheduled SHS class and verification.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `enrollment_id` | `bigint unsigned` | No | None | U1, FK | `enrollments.id` | SHS registration associated with this record. |
| `class_schedule_id` | `bigint unsigned` | No | None | U1, FK | `class_schedules.id` | SHS timetable slot to which the attendance entry belongs. |
| `date` | `date` | No | None | U1 | — | Calendar date of the attendance record. |
| `status` | `varchar(10)` | No | None | — | — | SHS learner's daily attendance code. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `attendance_verified_at` | `timestamp` | Yes | NULL | — | — | Time an authorized verifier confirmed the attendance record. |
| `attendance_verified_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account that verified the attendance. |

Primary key (`id`) · U1 `attendance_unique` (`enrollment_id`, `class_schedule_id`, `date`).

### `attendance_monthly_remarks`

Monthly SF2 attendance remark for a class and enrollment.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `class_schedule_id` | `bigint unsigned` | No | None | PK, FK | `class_schedules.id` | SHS timetable slot to which the attendance entry belongs. |
| `enrollment_id` | `bigint unsigned` | No | None | PK, FK | `enrollments.id` | SHS registration associated with this record. |
| `month` | `date` | No | None | PK | — | Date identifying the attendance reporting month. |
| `remark` | `varchar(255)` | No | None | — | — | Monthly attendance remark for the enrollment and class. |

Primary key (`class_schedule_id`, `month`, `enrollment_id`).

## Driving-training management

### `courses`

Driving course catalog, list price and required training duration.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `code` | `varchar(20)` | No | None | U1 | — | Business code identifying the catalog or roster entry. |
| `name` | `varchar(255)` | No | None | — | — | Display name. |
| `description` | `text` | Yes | NULL | — | — | Description displayed for the catalog item or charge. |
| `required_sessions` | `int unsigned` | No | `1` | — | — | Legacy planned session count. Verified progress uses required_minutes. |
| `fee` | `decimal(10,2)` | No | `0.00` | — | — | Course list price in pesos, used to assess a new enrollment. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `required_minutes` | `int unsigned` | Yes | NULL | — | — | Course duration target in whole minutes. |

Primary key (`id`) · U1 `courses_code_unique` (`code`).

### `course_enrollments`

Trainee registration in a course with preferences and registrar review.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `trainee_id` | `bigint unsigned` | No | None | FK | `trainees.id` | Driving learner concerned. |
| `course_id` | `bigint unsigned` | No | None | FK | `courses.id` | Driving course concerned. |
| `program_type` | `varchar(30)` | Yes | NULL | — | — | Driving program selected at registration. |
| `enrolled_at` | `date` | No | None | — | — | Course application or enrollment date. |
| `status` | `varchar(20)` | No | `ongoing` | — | — | Driving enrollment state, including ongoing, completed or dropped. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `training_purpose` | `text` | Yes | NULL | — | — | Trainee's stated purpose for training. |
| `preferred_schedule` | `varchar(20)` | Yes | NULL | — | — | Schedule preference from the registration form; does not reserve a slot. |
| `preferred_transmission` | `varchar(20)` | Yes | NULL | — | — | Requested transmission type. |
| `preferred_day` | `varchar(15)` | Yes | NULL | — | — | Preferred training day. |
| `preferred_date` | `date` | Yes | NULL | — | — | Preferred training date. |
| `preferred_time` | `time` | Yes | NULL | — | — | Preferred training time. |
| `review_status` | `varchar(24)` | No | `pending` | — | — | Registrar workflow state of the submission. |
| `review_note` | `text` | Yes | NULL | — | — | Registrar review note. |
| `reviewed_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account responsible for the review. |
| `reviewed_at` | `timestamp` | Yes | NULL | — | — | Time the review decision was recorded. |

Primary key (`id`).

### `instructors`

Driving instructor identity, credentials and availability.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `user_id` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Linked user account. |
| `name` | `varchar(255)` | No | None | — | — | Legacy display name used when the linked account and structured names do not supply one. |
| `license_no` | `varchar(50)` | Yes | NULL | — | — | Recorded driving license number. |
| `contact_no` | `varchar(30)` | Yes | NULL | — | — | Contact telephone number. |
| `specialization` | `varchar(20)` | No | `Both` | — | — | Instructor's recorded training specialization. |
| `status` | `varchar(20)` | No | `active` | — | — | Instructor activity state used in assignment eligibility. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `first_name` | `varchar(255)` | Yes | NULL | — | — | Given name. |
| `middle_name` | `varchar(255)` | Yes | NULL | — | — | Middle name. |
| `last_name` | `varchar(255)` | Yes | NULL | — | — | Family name. |
| `accreditation_no` | `varchar(255)` | Yes | NULL | — | — | LTO driving instructor accreditation identifier. |
| `accreditation_expires_on` | `date` | Yes | NULL | — | — | Last valid date for recorded instructor accreditation. |

Primary key (`id`).

### `vehicles`

Training fleet, operational status and document expiry dates.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `plate_no` | `varchar(20)` | No | None | U1 | — | Registered vehicle plate number. |
| `model` | `varchar(255)` | No | None | — | — | Vehicle model. |
| `type` | `varchar(20)` | No | `Car` | — | — | Vehicle category. |
| `transmission` | `varchar(20)` | No | `Manual` | — | — | Vehicle transmission type. |
| `status` | `varchar(20)` | No | `available` | — | — | Availability for driving training, including maintenance. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `registration_expires_on` | `date` | Yes | NULL | — | — | Last valid date for vehicle registration. |
| `insurance_expires_on` | `date` | Yes | NULL | — | — | Last valid date for vehicle insurance. |

Primary key (`id`) · U1 `vehicles_plate_no_unique` (`plate_no`).

### `training_sessions`

Individual booking and attendance record, optionally part of a group lecture.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `course_enrollment_id` | `bigint unsigned` | No | None | U1, FK | `course_enrollments.id` | Driving registration associated with this record. |
| `instructor_id` | `bigint unsigned` | No | None | FK | `instructors.id` | Driving instructor assigned to the training. |
| `vehicle_id` | `bigint unsigned` | Yes | NULL | FK | `vehicles.id` | Vehicle booked for this lesson. |
| `session_date` | `date` | No | None | — | — | Calendar date of the lecture or individual lesson. |
| `start_time` | `time` | No | None | — | — | Beginning of the booked interval. |
| `end_time` | `time` | No | None | — | — | End of the booked interval. |
| `status` | `varchar(20)` | No | `scheduled` | — | — | Booking or lesson state, including scheduled, completed, cancelled and no_show. |
| `attendance` | `varchar(10)` | Yes | NULL | — | — | Individual attendance outcome for this trainee in this session. |
| `score` | `tinyint unsigned` | Yes | NULL | — | — | Optional instructor-recorded lesson score. |
| `remarks` | `varchar(255)` | Yes | NULL | — | — | Free-text note attached to the transaction or lesson. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `attendance_verified_at` | `timestamp` | Yes | NULL | — | — | Time an authorized verifier confirmed the attendance record. |
| `attendance_verified_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account that verified the attendance. |
| `scheduled_minutes` | `int unsigned` | Yes | NULL | — | — | Planned training interval in whole minutes. |
| `actual_minutes` | `int unsigned` | Yes | NULL | — | — | Individual attended minutes; credit also requires attendance verification. |
| `lecture_id` | `bigint unsigned` | Yes | NULL | U1, FK | `tdc_lectures.id` | Group lecture that generated the individual attendance slot. |

Primary key (`id`) · U1 `one_attendee_per_lecture` (`lecture_id`, `course_enrollment_id`).

### `tdc_batches`

TDC group roster header identifying course, instructor and capacity.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `code` | `varchar(255)` | No | None | U1 | — | Business code identifying the catalog or roster entry. |
| `course_id` | `bigint unsigned` | No | None | FK | `courses.id` | Driving course concerned. |
| `instructor_id` | `bigint unsigned` | No | None | FK | `instructors.id` | Driving instructor assigned to the training. |
| `capacity` | `int unsigned` | No | None | — | — | Maximum number of learner places. |

Primary key (`id`) · U1 `tdc_batches_code_unique` (`code`).

### `tdc_memberships`

Assignment of one driving enrollment to a TDC batch.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `batch_id` | `bigint unsigned` | No | None | U1, FK | `tdc_batches.id` | TDC group associated with this roster entry or lecture. |
| `course_enrollment_id` | `bigint unsigned` | No | None | U1, FK | `course_enrollments.id` | Driving registration associated with this record. |

Primary key (`id`) · U1 `tdc_memberships_batch_id_course_enrollment_id_unique` (`batch_id`, `course_enrollment_id`).

### `tdc_lectures`

Dated classroom interval reserved for a TDC batch.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `batch_id` | `bigint unsigned` | No | None | FK | `tdc_batches.id` | TDC group associated with this roster entry or lecture. |
| `room_id` | `bigint unsigned` | No | None | FK | `rooms.id` | Assigned classroom. |
| `session_date` | `date` | No | None | — | — | Calendar date of the lecture or individual lesson. |
| `start_time` | `time` | No | None | — | — | Beginning of the booked interval. |
| `end_time` | `time` | No | None | — | — | End of the booked interval. |

Primary key (`id`).

### `driving_assessments`

Scored examination or practical assessment attempt, including revision history.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `course_enrollment_id` | `bigint unsigned` | No | None | FK | `course_enrollments.id` | Driving registration associated with this record. |
| `exam_date` | `date` | No | None | — | — | Date of the final examination or practical assessment. |
| `score` | `int unsigned` | No | None | — | — | Points awarded on this attempt. |
| `maximum` | `int unsigned` | No | None | — | — | Maximum possible points on this attempt. |
| `passing_percent` | `tinyint unsigned` | Yes | NULL | — | — | Configured passing percentage saved with the attempt, when applicable. |
| `result` | `varchar(12)` | No | None | — | — | Assessor-recorded passed or failed result. |
| `recorded_by` | `bigint unsigned` | No | None | FK | `users.id` | Account that encoded the assessment. |
| `corrects_id` | `bigint unsigned` | Yes | NULL | U1, FK | `driving_assessments.id` | Earlier assessment revision superseded by this entry. |
| `reason` | `varchar(255)` | Yes | NULL | — | — | Recorded justification for the action or change. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |

Primary key (`id`) · U1 `driving_assessments_corrects_id_unique` (`corrects_id`).

### `driving_certificates`

Issued certificate linked to an enrollment and its supporting assessment.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `course_enrollment_id` | `bigint unsigned` | No | None | FK | `course_enrollments.id` | Driving registration associated with this record. |
| `assessment_id` | `bigint unsigned` | No | None | FK | `driving_assessments.id` | Passing assessment used for issuance. |
| `number` | `varchar(100)` | No | None | U1 | — | Issued certificate number. |
| `issued_on` | `date` | No | None | — | — | Date shown as the issue date on the certificate. |
| `issued_by` | `bigint unsigned` | No | None | FK | `users.id` | Account that recorded certificate issuance. |
| `status` | `varchar(12)` | No | `issued` | — | — | Local issuance state, issued or void. |
| `ltms_status` | `varchar(24)` | No | `pending` | — | — | Local tracking state of manual external encoding. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |

Primary key (`id`) · U1 `driving_certificates_number_unique` (`number`).

### `certificate_events`

Manual encoding, correction-status and void history for a certificate.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `certificate_id` | `bigint unsigned` | No | None | FK | `driving_certificates.id` | Issued certificate affected by the event. |
| `user_id` | `bigint unsigned` | No | None | FK | `users.id` | Linked user account. |
| `action` | `varchar(255)` | No | None | — | — | Operation or status transition recorded by this event. |
| `reason` | `varchar(255)` | No | None | — | — | Recorded justification for the action or change. |
| `effective_on` | `date` | No | None | — | — | Date on which the certificate action took effect. |
| `recorded_at` | `timestamp` | No | None | — | — | Time the certificate action was entered. |

Primary key (`id`).

## Financial management

### `charges`

Assessed amount payable by a learner account, optionally tied to enrollment.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `payable_type` | `varchar(255)` | No | None | — | — | Learner account discriminator: student or trainee. |
| `payable_id` | `bigint unsigned` | No | None | — | — | ID in the learner table selected by payable_type. |
| `description` | `varchar(255)` | No | None | — | — | Description displayed for the catalog item or charge. |
| `amount` | `decimal(10,2)` | No | None | — | — | Current assessed amount in pesos, including reassessments. |
| `due_date` | `date` | Yes | NULL | — | — | Date the assessed charge is due. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `enrollment_id` | `bigint unsigned` | Yes | NULL | U2, FK | `enrollments.id` | SHS registration associated with this record. |
| `course_enrollment_id` | `bigint unsigned` | Yes | NULL | U1, FK | `course_enrollments.id` | Driving registration associated with this record. |

Primary key (`id`) · U1 `charges_course_enrollment_id_unique` (`course_enrollment_id`) · U2 `charges_enrollment_id_unique` (`enrollment_id`).

### `payments`

Original receipt, collection method, payer, snapshot and void approval.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `payable_type` | `varchar(255)` | No | None | — | — | Learner account discriminator: student or trainee. |
| `payable_id` | `bigint unsigned` | No | None | — | — | ID in the learner table selected by payable_type. |
| `or_number` | `varchar(30)` | No | None | U1 | — | Original official receipt reference; immutable after issuance. |
| `amount` | `decimal(10,2)` | No | None | — | — | Original gross receipt amount in pesos. |
| `method` | `varchar(20)` | No | `cash` | — | — | Collection method recorded on the receipt. |
| `paid_at` | `date` | No | None | — | — | Business date of receipt. |
| `received_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account that received the payment. |
| `remarks` | `varchar(255)` | Yes | NULL | — | — | Free-text note attached to the transaction or lesson. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `balance_after` | `decimal(12,2)` | Yes | NULL | — | — | Outstanding account balance recorded when the receipt was posted, in pesos. |
| `reversal_reason` | `varchar(500)` | Yes | NULL | — | — | Cashier's reason for requesting a void. |
| `requested_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account that submitted the request. |
| `requested_at` | `timestamp` | Yes | NULL | — | — | Time the void was requested. |
| `approved_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Independent approver of the financial action. |
| `reversed_at` | `timestamp` | Yes | NULL | — | — | Time the receipt was voided following approval. |

Primary key (`id`) · U1 `payments_or_number_unique` (`or_number`).

### `payment_events`

Receipt posting, allocation, refund and void event history.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `payment_id` | `bigint unsigned` | No | None | FK | `payments.id` | Original receipt associated with the transaction. |
| `kind` | `varchar(20)` | No | None | — | — | Receipt posting, allocation, refund or void. |
| `centavos` | `bigint unsigned` | No | None | — | — | Nonnegative transaction magnitude in centavos; the event kind determines its effect. |
| `action_date` | `date` | No | None | — | — | Manila business date assigned to the financial event. |
| `refund_method` | `varchar(12)` | Yes | NULL | — | — | Disbursement method when recording a refund. |
| `cashier_id` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Cashier whose drawer or refund is recorded. |
| `request_key` | `char(36)` | No | None | U1 | — | Unique operation identifier used to detect duplicate submissions. |
| `reason` | `varchar(500)` | No | None | — | — | Recorded justification for the action or change. |
| `user_id` | `bigint unsigned` | No | None | FK | `users.id` | Linked user account. |
| `created_at` | `timestamp` | No | None | — | — | Time the row was created. |

Primary key (`id`) · U1 `payment_events_request_key_unique` (`request_key`).

### `payment_allocations`

Signed event lines applying or reversing receipt funds against specific charges.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `event_id` | `bigint unsigned` | No | None | U1, FK | `payment_events.id` | Financial event that produced this signed allocation. |
| `payment_id` | `bigint unsigned` | No | None | FK | `payments.id` | Original receipt associated with the transaction. |
| `charge_id` | `bigint unsigned` | No | None | U1, FK | `charges.id` | Assessed charge affected by the record. |
| `centavos` | `bigint` | No | None | — | — | Signed allocation line; positive applies funds and negative reopens the charge. |

Primary key (`id`) · U1 `payment_allocations_event_id_charge_id_unique` (`event_id`, `charge_id`).

### `charge_adjustments`

Before and after assessed amounts for a charge reassessment.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `charge_id` | `bigint unsigned` | No | None | FK | `charges.id` | Assessed charge affected by the record. |
| `before_centavos` | `bigint unsigned` | No | None | — | — | Previous assessed amount in integer centavos. |
| `after_centavos` | `bigint unsigned` | No | None | — | — | Revised assessed amount in integer centavos. |
| `user_id` | `bigint unsigned` | No | None | FK | `users.id` | Linked user account. |
| `reason` | `varchar(255)` | No | None | — | — | Recorded justification for the action or change. |
| `created_at` | `timestamp` | No | None | — | — | Time the row was created. |

Primary key (`id`).

### `cash_reconciliations`

Cashier drawer count and collections snapshot for a business date.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `cashier_id` | `bigint unsigned` | No | None | U1, FK | `users.id` | Cashier whose drawer or refund is recorded. |
| `business_date` | `date` | No | None | U1 | — | Manila business date being reconciled. |
| `collections` | `json` | No | None | — | — | Snapshot of receipt counts, amounts and collection methods used for the drawer count. |
| `counted_cash` | `decimal(12,2)` | No | None | — | — | Cash physically counted, in pesos. |
| `note` | `varchar(500)` | Yes | NULL | — | — | Cashier explanation for a reconciliation variance. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `variance` | `decimal(14,2)` | No | `0.00` | — | — | Counted cash minus expected cash, in pesos. |

Primary key (`id`) · U1 `cash_reconciliations_cashier_id_business_date_unique` (`cashier_id`, `business_date`).

### `financial_requests`

Requests for independent approval of charges, closed-day receipts and refunds.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `kind` | `varchar(255)` | No | None | — | — | Workflow requested: charge, payment or refund. |
| `student_id` | `bigint unsigned` | Yes | NULL | FK | `students.id` | SHS learner concerned. |
| `trainee_id` | `bigint unsigned` | Yes | NULL | FK | `trainees.id` | Driving learner concerned. |
| `details` | `json` | No | None | — | — | Request-specific approval payload, such as amounts, target allocations and receipt references. |
| `requested_by` | `bigint unsigned` | No | None | FK | `users.id` | Account that submitted the request. |
| `approved_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Independent approver of the financial action. |
| `charge_id` | `bigint unsigned` | Yes | NULL | FK | `charges.id` | Assessed charge affected by the record. |
| `payment_id` | `bigint unsigned` | Yes | NULL | FK | `payments.id` | Original receipt associated with the transaction. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |

Primary key (`id`).

### `receipt_counter`

Serialized sequence used by cashier receipt issuance.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `last_number` | `bigint unsigned` | No | None | — | — | Last issued sequential cashier receipt counter value. |

Primary key (`id`).

### `financial_migration_totals`

Department-level reconciliation snapshot captured when the ledger was introduced.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `department` | `varchar(255)` | No | None | PK | — | Migration reporting bucket: student (SHS) or trainee (driving). |
| `assessed` | `bigint` | No | None | — | — | Total assessed charges at migration, in centavos. |
| `gross` | `bigint` | No | None | — | — | Total original receipts at migration, in centavos. |
| `voided` | `bigint` | No | None | — | — | Total voided receipts at migration, in centavos. |
| `old_balance` | `bigint` | No | None | — | — | Pre-ledger net account balance at migration, in centavos. |
| `new_balance` | `bigint` | No | None | — | — | Outstanding assessed charges at migration before any new allocations, in centavos. |
| `unapplied` | `bigint` | No | None | — | — | Unallocated valid receipts at migration, in centavos. |
| `allocated` | `bigint` | No | None | — | — | Total allocations at migration, in centavos. |
| `receipts_for_review` | `bigint unsigned` | No | None | — | — | Count of posted legacy receipts flagged for reconciliation. |
| `fee_discrepancies` | `bigint unsigned` | No | None | — | — | Count of SHS enrollment fee discrepancies identified at migration. |

Primary key (`department`).

### `enrollment_fee_reviews`

Historical SHS fee and linked-charge discrepancies identified at ledger migration.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `enrollment_id` | `bigint unsigned` | No | None | PK | — | SHS enrollment ID captured in the migration review snapshot. |
| `student_id` | `bigint unsigned` | No | None | — | — | SHS learner ID captured in the migration review snapshot. |
| `legacy_fee` | `decimal(10,2)` | No | None | — | — | Original SHS enrollment fee in pesos at migration. |
| `linked_charge` | `decimal(10,2)` | Yes | NULL | — | — | Value in pesos of the linked charge at migration, when present. |

Primary key (`enrollment_id`).

## Document management, announcements, and notifications

### `documents`

Learner requirement or uploaded document metadata and registrar review.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `documentable_type` | `varchar(255)` | No | None | — | — | Owner discriminator identifying a student or trainee. |
| `documentable_id` | `bigint unsigned` | No | None | — | — | ID in the learner table selected by documentable_type. |
| `title` | `varchar(255)` | No | None | — | — | Display title. |
| `path` | `varchar(255)` | No | None | — | — | Storage location of the uploaded file; a requirement may precede upload. |
| `original_name` | `varchar(255)` | No | None | — | — | Original filename supplied for the document. |
| `uploaded_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account that supplied the uploaded document. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |
| `review_status` | `varchar(24)` | No | `submitted` | — | — | Registrar workflow state of the submission. |
| `review_note` | `text` | Yes | NULL | — | — | Registrar review note. |
| `reviewed_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account responsible for the review. |
| `reviewed_at` | `timestamp` | Yes | NULL | — | — | Time the review decision was recorded. |

Primary key (`id`).

### `announcements`

DCTR announcements by audience.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `title` | `varchar(255)` | No | None | — | — | Display title. |
| `body` | `text` | No | None | — | — | Announcement content. |
| `audience` | `varchar(10)` | No | `all` | — | — | Audience group to which the announcement is visible. |
| `created_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account that published the announcement. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |

Primary key (`id`).

### `learner_notices`

Individually addressed notices with sender and read state.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `sender_id` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Sending account. |
| `recipient_id` | `bigint unsigned` | No | None | FK | `users.id` | Intended recipient account. |
| `subject` | `varchar(150)` | No | None | — | — | Subject line of an individually addressed notice. |
| `message` | `text` | No | None | — | — | Notification text shown to the recipient. |
| `created_at` | `timestamp` | No | None | — | — | Time the row was created. |
| `read_at` | `timestamp` | Yes | NULL | — | — | Time the recipient marked the notice read. |

Primary key (`id`).

### `schedule_notices`

Account-specific schedule-change notifications.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Row identifier. |
| `user_id` | `bigint unsigned` | No | None | FK | `users.id` | Linked user account. |
| `message` | `text` | No | None | — | — | Notification text shown to the recipient. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Time the row was created. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Time the row was last updated. |

Primary key (`id`).

## Academic grading and assessment

### `grading_policies`

Versioned curriculum, school year, method, passing threshold and activation.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning and application remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Surrogate row identifier. |
| `version` | `varchar(255)` | No | None | U1 | — | Unique immutable version name assigned at configuration. |
| `curriculum` | `varchar(255)` | No | None | — | — | Curriculum covered by this version. |
| `school_year` | `varchar(9)` | No | None | — | — | Applicable school year. |
| `grade_level` | `tinyint unsigned` | No | None | — | — | Applicable grade level. Initial policy covers Grade 11. |
| `method` | `varchar(20)` | No | `transmuted` | — | — | Calculation method: transmuted or zero_based. |
| `passing_grade` | `tinyint unsigned` | No | `75` | — | — | Threshold used for the released final result. |
| `enabled` | `tinyint(1)` | No | `0` | — | — | Eligibility flag checked during assignment. |

U1 `grading_policies_version_unique` (`version`) · PK `PRIMARY` (`id`)

### `grading_classifications`

Eligible subject classifications within a policy version.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning and application remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Surrogate row identifier. |
| `grading_policy_id` | `bigint unsigned` | No | None | U1, FK | `grading_policies.id` | Identifies the related grading policies record. |
| `code` | `varchar(80)` | No | None | U1 | — | Explicit subject classification code within this version. |
| `enabled` | `tinyint(1)` | No | None | — | — | Eligibility flag checked during assignment. |

U1 `grading_classifications_grading_policy_id_code_unique` (`grading_policy_id`, `code`) · PK `PRIMARY` (`id`)

### `grading_component_weights`

Component weights and examination shares for a classification.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning and application remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Surrogate row identifier. |
| `grading_classification_id` | `bigint unsigned` | No | None | U1, FK | `grading_classifications.id` | Identifies the related grading classifications record. |
| `component` | `varchar(12)` | No | None | U1 | — | Component or examination subcomponent code. |
| `weight` | `tinyint unsigned` | No | None | — | — | Percentage of the component or examination subtotal. |

PK `PRIMARY` (`id`) · U1 `unique_grading_weight` (`grading_classification_id`, `component`)

### `grading_transmutations`

Inclusive transmutation thresholds for a policy version.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning and application remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Surrogate row identifier. |
| `grading_policy_id` | `bigint unsigned` | No | None | U1, FK | `grading_policies.id` | Identifies the related grading policies record. |
| `lower_hundredths` | `smallint unsigned` | No | None | — | — | Inclusive lower initial grade threshold in hundredths. |
| `grade` | `tinyint unsigned` | No | None | U1 | — | Whole-number grade. |

U1 `grading_transmutations_grading_policy_id_grade_unique` (`grading_policy_id`, `grade`) · PK `PRIMARY` (`id`)

### `class_gradebooks`

One subject offering and grading period with submission and review state.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning and application remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Surrogate row identifier. |
| `grading_policy_id` | `bigint unsigned` | No | None | FK | `grading_policies.id` | Identifies the related grading policies record. |
| `academic_term_id` | `bigint unsigned` | No | None | U1, FK | `academic_terms.id` | Identifies the related academic terms record. |
| `section_id` | `bigint unsigned` | No | None | U1, FK | `sections.id` | Identifies the related sections record. |
| `subject_id` | `bigint unsigned` | No | None | U1, FK | `subjects.id` | Identifies the related subjects record. |
| `classification` | `varchar(255)` | No | None | — | — | Selected policy classification code. Validated in the application. |
| `grading_period` | `tinyint unsigned` | No | None | U1 | — | One of three grading periods within this offering. |
| `status` | `varchar(255)` | No | `draft` | — | — | Workflow state controlled by the application. |
| `submitted_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account that submitted this class record. |
| `reviewed_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account responsible for the review decision. |
| `review_note` | `text` | Yes | NULL | — | — | Reason when the School Head returns a submission. |
| `submission_digest` | `varchar(64)` | Yes | NULL | — | — | SHA-256 fingerprint of submitted evidence and policy for approval verification. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Creation time. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Most recent recorded change time. |

PK `PRIMARY` (`id`) · U1 `unique_class_period` (`academic_term_id`, `section_id`, `subject_id`, `grading_period`)

### `assessment_activities`

Class assessment, component, date and highest possible score.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning and application remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Surrogate row identifier. |
| `class_gradebook_id` | `bigint unsigned` | No | None | FK | `class_gradebooks.id` | Identifies the related class gradebooks record. |
| `title` | `varchar(255)` | No | None | — | — | Teacher-assigned activity title. |
| `component` | `varchar(12)` | No | None | — | — | Component or examination subcomponent code. |
| `assessed_on` | `date` | No | None | — | — | Activity assessment date. |
| `maximum` | `decimal(10,2)` | No | None | — | — | Highest possible score. Application requires a positive value. |

PK `PRIMARY` (`id`)

### `assessment_scores`

Individual raw score for an enrollment and activity.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning and application remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Surrogate row identifier. |
| `assessment_activity_id` | `bigint unsigned` | No | None | U1, FK | `assessment_activities.id` | Identifies the related assessment activities record. |
| `enrollment_id` | `bigint unsigned` | No | None | U1, FK | `enrollments.id` | Identifies the related enrollments record. |
| `score` | `decimal(10,2)` | No | None | — | — | Earned points from zero to the activity maximum. Missing evidence has no row. |

U1 `assessment_scores_assessment_activity_id_enrollment_id_unique` (`assessment_activity_id`, `enrollment_id`) · PK `PRIMARY` (`id`)

### `term_grade_revisions`

Approved term-grade evidence and its numbered revisions.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning and application remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Surrogate row identifier. |
| `class_gradebook_id` | `bigint unsigned` | No | None | U1, FK | `class_gradebooks.id` | Identifies the related class gradebooks record. |
| `enrollment_id` | `bigint unsigned` | No | None | U1, FK | `enrollments.id` | Identifies the related enrollments record. |
| `revision` | `int unsigned` | No | None | U1 | — | Sequential approval version for this learner and class record. |
| `initial` | `decimal(5,2)` | No | None | — | — | Initial weighted result rounded to two decimals for lookup. |
| `grade` | `tinyint unsigned` | No | None | — | — | Whole-number grade. |
| `evidence` | `json` | No | None | — | — | Snapshot of component score and maximum pairs at approval. |
| `approved_by` | `bigint unsigned` | No | None | FK | `users.id` | Approving School Head account. |
| `approved_at` | `timestamp` | No | None | — | — | Release timestamp. |

PK `PRIMARY` (`id`) · U1 `unique_grade_revision` (`class_gradebook_id`, `enrollment_id`, `revision`)

### `final_grade_revisions`

Final grade supported by three specific approved term revisions.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning and application remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Surrogate row identifier. |
| `first_revision_id` | `bigint unsigned` | No | None | U1, FK | `term_grade_revisions.id` | Identifies the related term grade revisions record. |
| `second_revision_id` | `bigint unsigned` | No | None | U1, FK | `term_grade_revisions.id` | Identifies the related term grade revisions record. |
| `third_revision_id` | `bigint unsigned` | No | None | U1, FK | `term_grade_revisions.id` | Identifies the related term grade revisions record. |
| `grade` | `tinyint unsigned` | No | None | — | — | Whole-number grade. |
| `approved_at` | `timestamp` | No | None | — | — | Release timestamp. |

PK `PRIMARY` (`id`) · U1 `unique_final_evidence` (`first_revision_id`, `second_revision_id`, `third_revision_id`)

### `grade_corrections`

Requests and decisions concerning corrections to an approved score.

| Column | MySQL type | NULL? | Default | Keys | FK target | Meaning and application remarks |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | No | None | PK, AI | — | Surrogate row identifier. |
| `assessment_score_id` | `bigint unsigned` | No | None | FK | `assessment_scores.id` | Identifies the related assessment scores record. |
| `previous` | `decimal(10,2)` | No | None | — | — | Recorded raw score when the request was filed. Compared at acceptance. |
| `proposed` | `decimal(10,2)` | No | None | — | — | Proposed replacement within the activity score range. |
| `reason` | `text` | No | None | — | — | Required explanation for the correction. |
| `supporting_reference` | `varchar(255)` | No | None | — | — | Required supporting document or record reference. Free text. |
| `requested_by` | `bigint unsigned` | No | None | FK | `users.id` | Account initiating the correction. |
| `reviewed_by` | `bigint unsigned` | Yes | NULL | FK | `users.id` | Account responsible for the review decision. |
| `status` | `varchar(255)` | No | `pending` | — | — | Workflow state controlled by the application. |
| `created_at` | `timestamp` | Yes | NULL | — | — | Creation time. |
| `updated_at` | `timestamp` | Yes | NULL | — | — | Most recent recorded change time. |

PK `PRIMARY` (`id`)
