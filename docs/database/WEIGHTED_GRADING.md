# Weighted academic grading implementation

## Scope and records

Step 17.4 adds a separate class record for Strengthened SHS Grade 11 in SY 2026–2027. The administrator assigns an eligible scheduled class to a classification. The assignment creates three grading periods within that class offering. Each period has its own workflow. The academic enrollment term remains the roster and timetable reference. The application treats all pre-existing rows in `grades` as legacy quarterly records. The migration leaves their IDs, values and periods intact and creates no assessment evidence for them.

The forward migration is [2026_12_11_000000_create_weighted_class_records.php](../../database/migrations/2026_12_11_000000_create_weighted_class_records.php). An isolated MySQL 8.4.5 catalog after all migrations contained **60 physical tables, 56 business tables, 496 business columns and 102 foreign keys**. Four framework tables remain outside the business count.

| New table | Purpose and relationships |
| --- | --- |
| grading_policies | Unique policy version, curriculum, school year, grade level, method, passing threshold and enabled state. Existing class books reference their version. |
| grading_classifications | Policy-scoped subject classification and eligibility. Each code is unique within its version. |
| grading_component_weights | One weight per classification and component. Includes the separate internal examination weights. |
| grading_transmutations | Inclusive initial-grade thresholds in hundredths and the corresponding whole grades for each policy. |
| class_gradebooks | Policy, subject, section, enrollment term, distinct grading period, classification, submission fingerprint, workflow status and reviewer. Unique per class offering and grading period. |
| assessment_activities | Grading-period book, activity title, component, date and decimal maximum. |
| assessment_scores | Unique activity and enrollment pair, decimal raw score. Absence means missing. A stored zero is an assessed score. |
| term_grade_revisions | Approved grade, initial grade, raw evidence, approving account and timestamp. A new revision preserves its predecessor. |
| final_grade_revisions | Three supporting approved term revision IDs, whole-number final grade and date. The supporting triple is unique. |
| grade_corrections | Affected score, previous and proposed values, supporting reference, reason, requester, reviewer, status and timestamps. The score identifies the learner, activity and subject. |

The implementation also inserts the School Head role, route permissions and their role boundaries. Grade workflow actions append to the existing audit log in the same transaction as their business changes.

## Computation

| Classification | Written/oral works | Product/performance tasks | Examinations |
| --- | ---: | ---: | ---: |
| Core | 20 | 50 | 30 |
| Other academic elective | 20 | 50 | 30 |
| Arts, sports, health and wellness | 20 | 60 | 20 |
| Field exposure, arts apprenticeship, creative production and innovation | 15 | 70 | 15 |
| Research, design and innovation | 40 | 60 | 0 |
| Other TechPro elective | 15 | 65 | 20 |
| Work immersion, inactive | 20 | 80 | 0 |

Each non-examination component divides the sum of earned points by the sum of possible points. Standard examinations use the individual percentages for Summative Test 1, Summative Test 2 and the Term Examination in a 30/30/40 distribution. Field-exposure subjects use only the term examination. Research and work immersion omit the examination component. Computation uses exact rational arithmetic until display or lookup. The provisional lookup convention rounds half up to hundredths. The versioned Annex D table maps 0.00 to 60, 69.99 to 74, 70.00 to 75 and 99.50–100.00 to 100. Finalization requires three approved term grades. The final grade is their arithmetic mean rounded to the nearest whole number.

## Manual verification

| Role and route | Verification |
| --- | --- |
| Administrator · `/grading/configure` | Select the enrollment term, scheduled class and explicit subject classification. Verify three books. Work immersion is absent from eligible choices. |
| Assigned teacher · `/grading/teach` | Create activities, enter scores and inspect weighted points. Try a missing score and an explicit zero. Submit a complete class record. |
| School Head · `/grading/review` | Review evidence, return a submission with a note, or approve it. Check rejection of self-approval after a workspace switch. |
| Teacher and School Head | Request correction of an approved score with reason and supporting reference. An independent reviewer accepts or rejects it. Acceptance writes revised evidence and recomputes any affected final grade. |
| Registrar or student · `/grading/report` | Inspect released terms and the three-term final summary. A student sees only enrollments linked to their account. |

These routes use the active workspace and enabled route grants. No user receives a School Head assignment from this migration. The original quarterly screen and historical reports remain available. The new internal academic report has no certified report-card or permanent-record layout.

## Source changes

The migration above initializes [policy rules](../../config/grading.php). [AcademicGradingPolicy](../../app/Support/AcademicGradingPolicy.php) reads the stored version. [AcademicGradeCalculator](../../app/Support/AcademicGradeCalculator.php) calculates term results. [WeightedGradingController](../../app/Http/Controllers/WeightedGradingController.php) handles class records, approvals, corrections and reports. The [Blade workspace](../../resources/views/grades/weighted.blade.php) is linked from the shared layout. Existing integration points changed in routes/web.php, app/Models/User.php, DashboardController.php, GradeController.php and resources/views/layouts/app.blade.php. Dedicated tests are [AcademicGradeCalculatorTest](../../tests/Unit/AcademicGradeCalculatorTest.php) and [WeightedGradingTest](../../tests/Feature/WeightedGradingTest.php).

## Deployment and institutional verification

1. Confirm DCTR’s grading-term calendar, subject classifications, School Head appointments and Grade 12 eligibility. Compare two-decimal boundary cases against the official Electronic Class Record. Obtain written decisions for excused work, missed exams, incomplete records and remediation. No automatic SHS zero-based activation is scheduled.
2. Capture a coordinated, restorable database backup. Record legacy grade IDs, enrollment IDs, grading periods, values and counts in a protected verification environment. Restore to staging and confirm recovery before rollout.
3. Review every pending migration in sequence. Run the forward migrations in staging, compare the legacy records, and verify new policy rows, grants, table counts and the absence of fabricated scores. Exercise each route above with separate synthetic accounts.
4. After institutional approval, deploy code and schema together during a controlled maintenance window. Assign School Head explicitly, classify each applicable subject and validate the first approved class against the ECR. A failed rollout requires a coordinated restore or reviewed forward repair.

This change was exercised in isolated databases. Production deployment and production migration remain pending.

Administrators can provision a separately named future Grade 11 policy from the configuration screen. It requires a starting year, an explicit grading method and an institutional confirmation reference. Its rules are copied into new version-specific rows. Existing books retain their original version. Creating a future policy alone releases no grades.

The implementation uses the Annex D ranges and supplements supplied in the task. The official dissemination notice identifies the issuance. Independent comparison of the supplied table and ECR with DCTR’s authorized reference remains part of institutional acceptance. [DepEd dissemination of Order No. 015, s. 2026](https://region3.deped.gov.ph/gapan/deped-gapan-city-division-memorandum-no-215-s-2026/)

## Verification evidence

| Executed check | Result |
| --- | --- |
| Full suite, SQLite | 69 tests passed, 1,145 assertions |
| Full suite, isolated MySQL 8.4.5 | 69 tests passed, 1,141 assertions |
| Additional pre-upgrade preservation fixture, isolated SQLite | 1 test passed, 6 assertions |

The historical-upgrade fixture was added and run separately after the two full-suite runs. The suite includes SQLite-specific fault injection. Both full runs exercised the parallel grading test. A separate clean MySQL catalog supplied the schema measurements above. The temporary MySQL server was shut down after verification.

The grading tests cover the seven weight sets, separate exam denominators, exam exemptions, every lower and upper transmutation boundary, the provisional rounding boundary, missing and invalid scores, final grade revision after correction, independent approval, private student reporting, future policy isolation and transactional rollback after an audit failure. Two concurrent worker processes also compete to submit and approve the same class. Only one submission and one release may succeed. [Concurrency test](../../tests/Feature/GradeApprovalConcurrencyTest.php)

The isolated historical-upgrade test creates the earlier schema and a fourth-quarter grade before applying the new migration. It checks the original grade ID, enrollment and subject references, period and value. It verifies that the upgrade creates no gradebooks, activities, scores or released term grades for this historical subject. [Historical migration test](../../tests/Feature/WeightedGradeMigrationTest.php)

## Documentation affected

The existing schema export, schema inventory, data dictionary, ERD, relationship documentation, business rules and reviewer compliance report describe the earlier database baseline. This addendum supersedes their grading scope and totals. The seven proposed DFD documents also describe that baseline. The updated flow adds School Head submission review and correction decisions, teacher activity/score inputs, released results to students and registrar, version configuration from administrators and audit events. In the DFD these belong to processes 1.0, 3.0, 9.0 and 10.0 and extend the SHS academic store. The original figures and balancing matrix require rebaselining before manuscript submission.
