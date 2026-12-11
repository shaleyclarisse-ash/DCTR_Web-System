# DCTR database schema inventory

**Proposed platform.** PostgreSQL 17.12. A disposable local instance applied all 34 migrations through the PostgreSQL protection migration. Seven functional modules organize the business entities. The platform selection applies to proposed-system documentation.

| Inventory | Count |
|---|---:|
| Physical tables | 60 |
| Business tables | 56 |
| Business columns | 496 |
| Infrastructure tables | 4 |
| Physical foreign keys | 102 |
| Total physical columns | 511 |
| Primary keys | 60 |
| Unique constraints | 37 |
| Check constraints | 3 |
| Physical indexes (including primary and unique) | 120 |
| Owned sequences | 51 |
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

The data dictionary follows the original manuscript table order. Its 496 business attributes were matched to the fresh PostgreSQL catalog. All 102 catalog foreign keys appear in the relationship register and overall diagram. The overall and seven module ERDs each parsed and rendered to SVG. The four framework tables contribute 15 additional columns. The export restored in a separate empty PostgreSQL 17.12 database with prerequisite roles anon and authenticated. Catalog comparison matched all 511 column types, defaults, stored generation expressions, nullability and sequence links, 202 constraint definitions, indexes, eight trigger functions, ten triggers, table RLS flags, sequence definitions and table/sequence ACLs. The isolated catalog had no row policies or residual custom default ACL entries.

## Using the export

Use an empty PostgreSQL 17 database with the public schema, prerequisite client roles, clean default privileges and an authorized object creator. Execute schema.sql as one script. It builds the public application schema and contains no table data, sequence positions, passwords or hosted roles. Laravel migrations initialize the role catalog, permissions, receipt counter, grading policies and migration ledger. A restored DDL-only database therefore serves structural verification. Use the migration sequence to initialize a working empty application database.

## Manuscript revision summary

| Manuscript component | Revision |
|---|---|
| DBMS and software requirements | Specify PostgreSQL 17.12 as the verified proposed platform, with PHP PDO PostgreSQL support. Keep Laravel and the existing client requirements. |
| Development tools and architecture | Describe PostgreSQL migrations and catalog verification. Identify Supabase as the preferred hosted candidate and the Vercel runtime as requiring separate configuration verification. |
| Data dictionary and ERDs | Use the PostgreSQL definitions in Tables 10–65. Retain business names, table order, seven modules, relationship endpoints and logical references. Update physical type labels, precision, sequence defaults, generated values and check constraints. |
| Inventory | Retain the 56 business tables, 496 business attributes and 102 FKs. Report 60 physical tables, 511 total columns, 120 indexes and 51 owned sequences. |
| Security and testing | Document RLS, client privilege revocation, application roles, ten triggers, transaction locks and independent sign-off. Cite the earlier three-engine regression and separate PostgreSQL race tests. |
| Deployment and maintenance | Verify the Production SHA, effective database, pooler, CA and hostname validation, runtime grants, migration ledger and a timed authorized recovery rehearsal. Obtain separate operational migration approval. |
| Hosting and maintenance costs | Budget compute, database and file storage, egress, backup retention, recovery service and staff time separately. Obtain plan, usage and quotation confirmation before assigning prices. |

The existing module descriptions, functional boundaries, enrollment and grading workflows and table numbering remain applicable. Physical differences include signed PostgreSQL integer types, Boolean flags, numeric precision, sequence-backed identifiers, timestamp semantics, three enum-domain checks and engine-specific indexes. Consult the [field-by-field comparison](POSTGRESQL_SCHEMA_COMPARISON.md), [earlier verification](POSTGRESQL_17_VERIFICATION.md), [deployment assessment](POSTGRESQL_DEPLOYMENT_READINESS.md) and [historical MySQL baseline](historical/mysql-8.4.5/DATABASE_SCHEMA.md).
