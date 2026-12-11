# DCTR database schema inventory

**Verified baseline.** All 32 repository migrations through `2026_12_11_000000_create_weighted_class_records.php` were applied to an empty isolated MySQL 8.4.5 database. The schema-only export was restored in a second empty database and its normalized DDL compared with the migrated catalog.

| Inventory | Count |
|---|---:|
| Physical tables | 60 |
| Business tables | 56 |
| Business columns | 496 |
| Infrastructure tables | 4 |
| Physical foreign keys | 102 |
| Physical indexes (including primary and unique) | 192 |
| Triggers | 10 |
| Retained legacy or compatibility columns under the definition below | 7 |

[Data dictionary](DATA_DICTIONARY.md) · [Relationships](DATABASE_RELATIONSHIPS.md) · [Overall and module ERDs](DATABASE_ERD.md) · [Business rules](DATABASE_BUSINESS_RULES.md) · [Reviewer compliance](DATABASE_REVIEWER_COMPLIANCE.md)

## User access and audit management

| Table | Purpose |
|---|---|
| `users` | Login account, credential hash, activity flag and default workspace. |
| `roles` | Named workspaces available for assignment. |
| `permissions` | Named operations checked by server-side authorization. |
| `role_user` | Membership of an account in a role. |
| `permission_role` | Allowed operations and enabled flag within a role boundary. |
| `audit_logs` | Append-only index of significant changes and authorized exports. |

## Shared learner identity and registration

| Table | Purpose |
|---|---|
| `persons` | Shared personal, contact and current address record used by either learner profile. |
| `students` | SHS learner identifiers, family, permanent address and prior schooling. |
| `trainees` | Driving learner identifiers, permit and emergency contact details. |
| `shared_profiles` | Verified cross-department profile match and retained identity discrepancies. |
| `record_corrections` | Requested field correction, original and proposed values, and review decision. |

## SHS academic management

| Table | Purpose |
|---|---|
| `academic_terms` | School-year and semester calendar with controlled activation. |
| `teachers` | Academic teaching profile keyed to its existing user account. |
| `rooms` | Classroom code, name, seating limit and availability. |
| `sections` | SHS class grouping, adviser, home room, strand and seat limit. |
| `subjects` | SHS subject catalog with grade level, strand and curriculum semester. |
| `class_schedules` | Recurring subject timetable for a section, teacher, classroom and term. |
| `enrollments` | SHS registration of a student in a section for a term. |
| `grades` | Retained legacy quarterly grade for one enrollment and grading period. |
| `student_attendances` | Individual daily attendance in a scheduled SHS class and verification. |
| `attendance_monthly_remarks` | Monthly SF2 attendance remark for a class and enrollment. |

## Driving-training management

| Table | Purpose |
|---|---|
| `courses` | Driving course catalog, list price and required training duration. |
| `course_enrollments` | Trainee registration in a course with preferences and registrar review. |
| `instructors` | Driving instructor identity, credentials and availability. |
| `vehicles` | Training fleet, operational status and document expiry dates. |
| `training_sessions` | Individual booking and attendance record, optionally part of a group lecture. |
| `tdc_batches` | TDC group roster header identifying course, instructor and capacity. |
| `tdc_memberships` | Assignment of one driving enrollment to a TDC batch. |
| `tdc_lectures` | Dated classroom interval reserved for a TDC batch. |
| `driving_assessments` | Scored examination or practical assessment attempt, including revision history. |
| `driving_certificates` | Issued certificate linked to an enrollment and its supporting assessment. |
| `certificate_events` | Manual encoding, correction-status and void history for a certificate. |

## Financial management

| Table | Purpose |
|---|---|
| `charges` | Assessed amount payable by a learner account, optionally tied to enrollment. |
| `payments` | Original receipt, collection method, payer, snapshot and void approval. |
| `payment_events` | Receipt posting, allocation, refund and void event history. |
| `payment_allocations` | Signed event lines applying or reversing receipt funds against specific charges. |
| `charge_adjustments` | Before and after assessed amounts for a charge reassessment. |
| `cash_reconciliations` | Cashier drawer count and collections snapshot for a business date. |
| `financial_requests` | Requests for independent approval of charges, closed-day receipts and refunds. |
| `receipt_counter` | Serialized sequence used by cashier receipt issuance. |
| `financial_migration_totals` | Department-level reconciliation snapshot captured when the ledger was introduced. |
| `enrollment_fee_reviews` | Historical SHS fee and linked-charge discrepancies identified at ledger migration. |

## Document management, announcements, and notifications

| Table | Purpose |
|---|---|
| `documents` | Learner requirement or uploaded document metadata and registrar review. |
| `announcements` | DCTR announcements by audience. |
| `learner_notices` | Individually addressed notices with sender and read state. |
| `schedule_notices` | Account-specific schedule-change notifications. |

## Academic grading and assessment

| Table | Purpose |
|---|---|
| `grading_policies` | Versioned curriculum, school year, method, passing threshold and activation. |
| `grading_classifications` | Eligible subject classifications within a policy version. |
| `grading_component_weights` | Component weights and examination shares for a classification. |
| `grading_transmutations` | Inclusive transmutation thresholds for a policy version. |
| `class_gradebooks` | One subject offering and grading period with submission and review state. |
| `assessment_activities` | Class assessment, component, date and highest possible score. |
| `assessment_scores` | Individual raw score for an enrollment and activity. |
| `term_grade_revisions` | Approved term-grade evidence and its numbered revisions. |
| `final_grade_revisions` | Final grade supported by three specific approved term revisions. |
| `grade_corrections` | Requests and decisions concerning corrections to an approved score. |

## Infrastructure outside the business ERD

| Table | Framework purpose |
|---|---|
| `migrations` | Records executed Laravel migrations and batch numbers. |
| `cache` | Key/value cache with expiration. |
| `cache_locks` | Cache-backed lock ownership and expiry. |
| `sessions` | Session payload and request metadata. Its indexed user_id is not a declared FK. |

No jobs, job_batches, failed_jobs or password_reset_tokens table was created by this migration set. Authentication accounts and authorization junctions are included in the business inventory because they define DCTR access.

## Retained legacy columns

The count includes a physical column when an implemented replacement now supplies its former identity, assignment, pricing, progress or authorization function.

| Column | Current interpretation |
|---|---|
| `users.role` | Default workspace and compatibility with existing login/account creation. role_user determines actual membership. |
| `enrollments.fee` | Legacy SHS amount kept for comparison. The linked charge supplies the assessed amount. |
| `sections.adviser` | Text retained for unresolved adviser matching. |
| `sections.room` | Original home-room text when room_id is absent. |
| `class_schedules.room` | Original classroom text when room_id is absent. |
| `courses.required_sessions` | Historical session target. Completion uses required_minutes. |
| `instructors.name` | Original display name when account and structured names are unavailable. |

The count excludes still-editable registration fields such as trainees.middle_initial and trainees.license_no (the older combined permit/license label), the maintained persons.address summary, and intentionally historical ledger snapshots. The specific student permit identifier is trainees.student_permit_no. The old free-text enrollment year and semester and subject semester column were physically removed.

## Verification evidence

All 511 physical column definitions matched after restoration, including character set, collation, defaults and generation expressions. Normalized schema dumps matched for tables, constraints, indexes and trigger definitions. Comparison ignored row-derived sequence counters, environment-specific trigger ownership and redundant character-set spelling. The 192 indexes count one named index per table, including composite indexes once. All eight Mermaid ERDs parsed and rendered locally. The overall diagram and dictionary were checked against catalog column names, physical types and foreign-key endpoints.

## Using the export

The SQL contains table, index, FK and trigger definitions for all 60 tables, including infrastructure. It omits row data, environment-specific trigger definers and row-derived auto-increment starting values. It is a structural reference, not an initialized installation: Laravel migrations also create operational rows such as roles, permission boundaries and the receipt counter. The export should be loaded only into an empty target selected explicitly by its operator.
