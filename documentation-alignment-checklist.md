# DCTR manuscript and system alignment checklist

Reviewed 13 December 2026 against commit `629defc` and *SIA Chapters Not Super Final.docx* dated 11 December 2026.

The current application has code for all 13 modules in §5.6. The clearest remaining implementation question is whether an audit reviewer can reconstruct every required grade and financial change. Several figures and data dictionary entries also need correction. The project still needs measured results for the acceptance criteria in Table 69.

**How to use this checklist**

A checked item means the stated behavior or structure was found in the repository. It does not establish institutional acceptance. Open items describe a correction, decision or verification still needed. Use fictional records in a test environment and attach results to the evidence log below. Chapters 1 and 5 define the proposed system. Chapter 4 and Appendix A describe existing records and practices.

**Evidence from this review**

The [Laravel suite](tests/Feature) ran on isolated in-memory SQLite. Of 81 tests, 80 passed with 1,297 assertions. The [PostgreSQL access test](tests/Feature/PostgresSecurityTest.php) was skipped. No live database, provider configuration, production backup or institutional evaluation was inspected.

## Priority 1 — Resolve differences before claiming alignment

| Check | Manuscript and observed difference | Recommended resolution | Owner |
|---|---|---|---|
| [ ] | **Audit history** · Ch 2 and §5.6. Historical grades and charge adjustments include before and after values. A [weighted score edit](app/Http/Controllers/WeightedGradingController.php) updates a score in place and logs identifiers without both values. [Payment audit entries](database/migrations/2026_12_10_080000_create_access_and_audit_tables.php) can point to a ledger event. | Change a score from 80 to 85, correct a released grade and refund part of a receipt. Require a reviewer to recover actor, time, record and both states for each. Capture missing score values in the same transaction. Verify linked financial events reconstruct the change and add regression tests. | Developer and audit reviewer |
| [ ] | **Assessment authority** · Table 72 assigns assessments to instructors and driving staff. [Instructors](app/Http/Controllers/PortalController.php) record assigned lesson outcomes and scores. [Formal assessment entries](routes/web.php) use the driving staff workflow. | Specify who records the final TDC/PDC result. If instructors only score lessons, clarify Table 72. If they must enter final results, define assignment restrictions and test both allowed and denied cases before changing permissions. | Driving school lead |
| [ ] | **Permit and license** · Tables 9 and 21 distinguish the two numbers. The [trainee form](app/Http/Controllers/TraineeController.php) has both fields but still labels `license_no` “Student permit / license number”. | Relabel it “Driver’s license number” and keep “Student permit number” separate. Review older combined values with staff before reclassifying them. Test an applicant with both identifiers and check restricted visibility. | Driving staff and developer |
| [ ] | **School forms and regulatory extracts** · Ch 1 requires staff validation. SF1 and SF2 workbooks and separate DepEd/LTO review extracts exist. The school’s acceptance of the output is unverified. | Have the registrar compare an actual sample print and workbook with the school templates. Have driving staff compare identifiers, credited minutes and statuses with their submission requirements. Record differences by column or cell. | Registrar and driving staff |
| [ ] | **Backups and recovery** · Ch 2 and Ch 9 call for separate, restricted copies and restore exercises. No scheduled backup job or restore evidence was found in the repository. External automation may exist. | Obtain provider or scheduler evidence for daily database and document backups, at least 30 days of retention and separate access controls. Restore both into an isolated environment monthly, open a restored attachment and reconcile a sample balance. Record weekly integrity checks. | System administrator |

## Priority 2 — Correct the manuscript

### Data dictionary and architecture

- [x] **§5.2.2, Tables 13–68.** Compared table and column names with a fresh [migration](database/migrations) run. All 56 business tables and their 496 physical columns are represented. The dictionary contains 513 column rows. The 17 extra rows are explained below. The four framework tables are `cache`, `cache_locks`, `migrations` and `sessions`.
- [ ] **Table 17, Subjects.** Remove the second `id` row after `semester_number`. Keep one primary key.
- [ ] **Table 21, Trainees.** Move the following 16 fields out of the physical `trainees` list and refer to Table 34 through `trainees.person_id → persons.id`. These values remain available through the [shared identity](database/migrations/2026_12_10_000000_normalize_learner_persons.php).

  | Group | Columns stored in `persons` |
  |---|---|
  | Name and birth details | `first_name`, `middle_name`, `last_name`, `birthdate`, `sex`, `place_of_birth` |
  | Contact details | `contact_no`, `email` |
  | Address | `address`, `house_no`, `street_name`, `barangay`, `city`, `province`, `region`, `zip_code` |

- [ ] **Chapters 2, 5 and 6.** The target is PostgreSQL on Supabase with [Vercel hosting](vercel.json). Replace MySQL-style type descriptions such as `BIGINT UNSIGNED` and `TINYINT(1)` with the actual PostgreSQL types from a migrated test database. Compare defaults, nullability, keys and constraints with Figures 8–9. The SQLite comparison covered names only.
- [ ] **Figure 2 and Tables 11 and 72.** Add School Head, SHS Staff, Driving School Staff and Audit Reviewer to the architecture figure or identify the pictured users as examples. Match all 11 [application roles](app/Models/User.php). Keep the public visitor and Google identity provider as external entities.
- [ ] **Captions and references.** Correct Table 33 to “Audit Logs”, Table 40 to “Attendance Monthly Remarks”, Table 53 to “Financial Migration Totals” and Table 60 to “Grading Classifications”. In Chapter 2, the privacy paragraph cites [11] while the manuscript bibliography lists the Data Privacy Act at [13]. Consolidate the two “System Updates” paragraphs in Chapter 9.

### Screens and report figures

- [ ] **Figure 10.** Replace the screenshot showing “Keep me logged in” with the [current login page](resources/views/auth/login.blade.php) and its 30-minute inactivity notice. Show Google sign-in only if enabled in the demonstrated environment.
- [ ] **Figure 11.** Replace the shared school-year filter screenshot. Demonstrate independent SHS term/year, driving month and finance year selections on the [staff dashboard](resources/views/dashboard/staff.blade.php).
- [ ] **Figure 22 and §5.5.** The Reports screenshot predates SF1. Include the [SF1 selection screen](resources/views/reports/sf1.blade.php), a new-tab preview, print and XLSX download. Add SF1 to the Chapter 1 output list if the manuscript is intended to enumerate all delivered reports.
- [ ] **§5.5 and Figure 30.** Replace “Figure X” for released weighted grades with a sequential number and update later references. Distinguish the historical quarterly report from the released weighted report. Use a collections example with a refund and a current cashier or administrator as receiver. Explain any legacy staff receipts.
- [ ] **§5.4 and Figure 13.** Include the current [Classrooms directory](resources/views/rooms/index.blade.php) in the scheduling walkthrough. Show room search, availability counts, capacity and an assignment needing review. An available room can still be occupied at the selected time.

### Existing forms and scope decisions

- [ ] **Table 7 and Appendix A-1.** The [SHS enrollment screen](app/Http/Controllers/EnrollmentController.php) records the academic term, section, fee and status. It has no independent paper submission date or learner signature field. Confirm whether the signed form remains on file. If staff need the original date, store it separately from the system creation timestamp.
- [ ] **Table 10 and Appendix A-15.** The [receipt](resources/views/payments/receipt.blade.php) shows the OR number, payment details, balance and receiver. Confirm whether the service invoice with package, vehicle and signature stays on paper. Document that process or specify a separate invoice output.
- [ ] **Appendices A-4–A-14.** Identify which registration forms, answer sheets, attendance sheets and signed certificates remain source documents. The system records results, attendance and certificate events. Do not claim automatic answer-sheet scoring or reproduction of signed originals without a demonstration.
- [x] **Ch 1 limitations.** Direct LIS/LTMS submission, online payment processing and TESDA services are outside scope. Staff review extracts, submit externally and record payment or LTMS outcomes manually. These exclusions are not unfinished features.

## Implementation evidence for the 13 modules

These checks follow §5.6 in manuscript order. Use the example transactions below for the Chapter 7 walkthrough.

### 1. User management and authentication

- [x] [Account management](app/Http/Controllers/UserController.php), password changes, the eight-character minimum, optional Google login, deactivation, multiple roles, workspace switching and route permissions are implemented. Account creation is staff-managed.
- [x] [Timeout tests](tests/Feature/InactivityTimeoutTest.php) cover password and Google sign-in, expiry at 30 minutes, active input, background polling, stale tabs and old remember cookies. [Access tests](tests/Feature/AccessAuditTest.php) cover revoked permissions and role changes.
- [ ] In two browser tabs, keep one active and then leave both idle. Verify the first protected action after expiry requires sign-in. Repeat with a report preview.

### 2. Student profiling and enrollment

- [x] [Student records](app/Http/Controllers/StudentController.php) include LRN, birth and contact details, addresses, family information, learner classifications and prior schooling. [Academic terms](tests/Feature/AcademicTermTest.php) preserve enrollment history.
- [x] [Shared profile tests](tests/Feature/PersonRegistrationTest.php) cover name matching, confirmation and a single person with separate departmental records in either registration order.
- [ ] Register a learner in both departments. Verify an authorized name correction appears in both profiles, while grades, fees and course histories remain separate. Check duplicate LRN, repeated term enrollment and a full section.

### 3. Academic class scheduling

- [x] [Scheduling tests](tests/Feature/SchedulingCalendarTest.php) cover timetables, availability checks, classroom management and assignment review. [Driving records tests](tests/Feature/DrivingRecordsTest.php) exercise group lectures and overlaps.
- [ ] On create and edit, reuse a teacher, section or room independently. Book a TDC lecture against an SHS room in both booking orders. Include adjacent non-overlapping periods and verify allowed bookings still save.

### 4. Student attendance and academic grades

- [x] [Attendance tests](tests/Feature/AttendanceAccessTest.php) cover assigned rosters, daily marks, multiple dates, monthly remarks, print and SF2 workbook totals. [Attendance routes](routes/web.php) distinguish teacher entry from registrar verification.
- [x] [Weighted grades](tests/Feature/WeightedGradingTest.php) support assessment activities, scores, submission, independent review, release and correction. [Historical grades](app/Http/Controllers/GradeController.php) remain separate.
- [ ] Recalculate one class record using the configured weights and transmutation. Compare the released grade with the learner view, confirm unreleased marks stay private and trace an approved correction.

### 5. Trainee profiling and driving course enrollment

- [x] [Trainee profiles](app/Http/Controllers/TraineeController.php) include birth and contact details, education, emergency contact, LTO Client ID, permit and license fields. Directory search includes LTO Client ID and the legacy license field.
- [x] [Course enrollment](app/Http/Controllers/CourseEnrollmentController.php) records the enrollment date, course and preferences. A requested date or time is separate from a confirmed booking.
- [ ] Enroll a trainee in TDC and PDC. Try a second ongoing enrollment for the same course. Verify identifiers and preferences after reopening each record.

### 6. Instructors and vehicles

- [x] [Instructor](app/Http/Controllers/InstructorController.php) and [vehicle](app/Http/Controllers/VehicleController.php) records support [eligibility checks](app/Models/TrainingSession.php) for the lesson date.
- [ ] Compare an eligible assignment with expired credentials, registration or insurance, maintenance and incompatible vehicle or transmission choices. Check the handling of a booking that becomes ineligible after scheduling.

### 7. Driving schedules, progress and certification

- [x] TDC batches, individual attendance and PDC sessions are implemented. [Credited time](app/Models/TrainingSession.php) requires a completed, present, verified session with positive actual minutes within the booking. [Progress](app/Models/CourseEnrollment.php) uses credited minutes against the course requirement.
- [x] [Driving records](app/Http/Controllers/DrivingRecordsController.php) support attempts, corrections, certificates and manual LTMS status. Issuance checks completion, verified time by the issue date and a passing final assessment.
- [ ] Test instructor, vehicle and trainee overlaps separately, including a trainee in two courses. Compare credited time for a partial lesson, absence and edited lesson. Test a failed attempt, passing retake, early issue rejection, void and reissue.

### 8. Payments and balances

- [x] [Ledger tests](tests/Feature/PaymentLedgerTest.php) cover installments, allocations, excess credit, refunds, voids and account separation. [Cashier tests](tests/Feature/CashierAccessTest.php) cover both departments, receipts, reversal approval, drawer reconciliation and access restrictions.
- [ ] Charge ₱1,000 and receive ₱400. Confirm ₱600 remains on the account, receipt and balance report. Reconcile an excess payment and a later refund with the ledger and dated collections total. Verify the requester cannot approve their own reversal.

### 9. Documents and registrar review

- [x] [Document handling](app/Http/Controllers/DocumentController.php) supports restricted uploads and retrieval. [Registrar tests](tests/Feature/RegistrarWorkflowsTest.php) cover requirements, replacements, verification and record correction history.
- [ ] Mark a requirement submitted, upload a sample file, request a replacement with a reason, upload the corrected copy and verify it. Check the stored file separately from its checklist status and test access from another role.

### 10. Dashboard and analytics

- [x] The [dashboard controller](app/Http/Controllers/DashboardController.php) applies separate academic, driving and finance periods. Independent filtering is covered by the attendance and dashboard tests.
- [ ] Change one period at a time and reconcile counts, charts and collections with known records. Repeat under each departmental role and confirm the other department’s data stays outside that workspace.

### 11. Reports and exports

- [x] [SF1](app/Support/Sf1Workbook.php) selects a school year and section, includes a learner once across terms and handles empty sections. [Report tests](tests/Feature/DocumentationAlignmentTest.php) exercise preview, printing, roster rows, XLSX and export logging.
- [x] [SF2](app/Support/Sf2Workbook.php) produces the monthly attendance workbook. The [report controller](app/Http/Controllers/ReportController.php) provides enrollment, historical academics, driving progress, balances, collections and separate DepEd and LTO review extracts. The enrollment export includes LRN and LTO Client ID columns.
- [ ] Compare the roster with SF1 print and Excel, including a multi-page class, missing fields, counts and certifications. The workbook includes birthplace while the printed register omits it. Check SF2 totals against saved marks. Record any required manual completion.
- [ ] For Figures 24–32, check the selected filters and totals against source records. Generate TDC and PDC progress separately using the course filter and inspect the certificate/LTMS column. Verify released grades through the [weighted report](app/Http/Controllers/WeightedGradingController.php). Document HTML, print, CSV or XLSX per report. Browser Save as PDF is a print option.

### 12. Announcements and notifications

- [x] [Announcements](app/Http/Controllers/AnnouncementController.php), [individual notices and read status](app/Http/Controllers/LearnerNoticeController.php) and [schedule changes](app/Observers/ScheduleNoticeObserver.php) have separate workflows. The schedule observer handles changes and removals.
- [ ] Reschedule one class and one lesson. Verify the affected portal users see the change and unrelated users do not. Check a targeted announcement, the unread count and a conflict warning. Describe in-app delivery separately from any external messaging.

### 13. Audit and accountability

- [x] [Audit review](app/Http/Controllers/AuditController.php) includes filtering and export. [Audit events](database/migrations/2026_12_10_080000_create_access_and_audit_tables.php) cover ledger entries, shared profile links, driving assessments and certificates. [Workspace middleware](app/Http/Middleware/Workspace.php) records selected authorized exports.
- [ ] Agree on the critical-event list before testing. Include role changes, profile corrections, historical and weighted grades, financial adjustments, assessments, certificates and exports. Match each transaction to an audit entry and its source record. Test the reviewer’s access independently from an administrator’s.

## Acceptance evidence still required

### Chapter 1 objectives and Table 69

All nine results remain open until measured against a defined set of cases. Record the build, dataset size, device, network, user role, start and end points, repetitions and failed cases. Keep the raw observations. The automated suite duration cannot stand in for a report or staff task time.

| Check | Acceptance target | Evidence to attach |
|---|---|---|
| [ ] | Enrollment averages **5 minutes or less** | Time complete SHS and driving registrations through saved enrollment. Report sample size and mean for each workflow. |
| [ ] | Record retrieval averages **1 minute or less** | Time lookup through opening the correct profile or supporting document. |
| [ ] | Balance verification averages **1 minute or less** | Time the cashier locating and confirming the correct outstanding balance. |
| [ ] | **100%** of predefined scheduling conflicts detected | List expected and actual results for both departments, shared rooms and concurrent submissions. Include valid controls. |
| [ ] | Verified training time and outstanding balances correct in **every predefined case** | Compare expected minutes and amounts with the saved records and reports. Include partial sessions, edited attendance, installments, refunds and voids. |
| [ ] | Each specified report within **10 seconds** and consistent with source records | Log separate times and reconciled totals for SF2, TDC progress, PDC progress and consolidated financial outputs. Retain the generated samples. |
| [ ] | **100%** of predefined unauthorized attempts prevented | Record allowed and denied outcomes for each role, including direct access to another learner’s record, document and export. |
| [ ] | **All** designated critical transactions logged | Record the transaction ID, audit ID, actor, timestamp and required change details for each case. |
| [ ] | Overall evaluation mean **at least 4.00 out of 5** | Retain anonymized responses, respondent counts, frequencies, percentages, weighted mean and standard deviation for functionality, usability, reliability, performance efficiency and security. |

### Chapters 2 and 6–9

- [ ] **Staging and database.** Verify migrations, HTTPS, secure cookies, debug settings, private document storage and role restrictions on the intended deployment. Run the [PostgreSQL checks](scripts/test-postgres.php) and [concurrent scheduling scenarios](scripts/test-postgres-scheduling.php) only in their disposable local test environment. Keep the results separate from the SQLite run.
- [ ] **Privacy and participation.** Obtain the institution’s decision on the sensitive fields described in Chapter 2. [Religion and learner classifications](app/Http/Controllers/StudentController.php) are optional. Record how notices and consent are handled. For beta testing with minors, §7.1.3 calls for written parental or guardian consent and the participant’s assent. Keep personal information out of screenshots and test evidence.
- [ ] **Testing stages.** Attach preliminary results, external IT evaluator feedback from alpha testing, fixes and retests, then beta feedback from intended users. Keep the Chapter 3 baseline questionnaire separate from the Chapter 7 evaluation of the prototype.
- [ ] **Rollout.** Confirm device, printer, connectivity and hosting resources. Record role-based training, a trial data conversion with reconciled totals, a parallel run against manual records and institutional sign-off before cutover.
- [ ] **Maintenance.** Assign owners for weekly service and integrity checks, monthly access and dependency reviews, backup restoration and incident tracking. Keep dated evidence of completed work.

## Evidence log

Use one row per observation. Link to a redacted screenshot, report, timing sheet or test record. Close a checkbox only when its stated check is complete.

| Date and build | Chapter or figure | Role and test case | Expected | Observed and evidence | Owner and next action |
|---|---|---|---|---|---|
| 13 Dec 2026 · `629defc` | Ch 7 preliminary | Laravel regression suite on SQLite | Applicable tests pass | 80 passed, 1 PostgreSQL-only skip, 1,297 assertions | Developer · attach separate PostgreSQL results |
| 13 Dec 2026 · `629defc` | Tables 13–68 | Physical column names | One dictionary row per business column | 513 rows for 496 columns, including 16 shared fields and one duplicate key row | Manuscript team · correct Tables 17 and 21 |
| | | | | | |
