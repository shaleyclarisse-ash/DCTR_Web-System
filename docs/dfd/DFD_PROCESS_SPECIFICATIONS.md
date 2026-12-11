# DFD process specifications

The ten numbered processes implement the module areas requested for Section 5.6. These specifications follow the business transaction across controllers, models, middleware, storage and observers. One form can invoke several processes, and one portal page can present outputs from several. The tables below assign each flow to the process responsible for the information. All protected operations inherit the request’s account and workspace checks from 1.0.

## 1.0 Manage Accounts and Authorize Access

Resolve a public page request, authenticate an active account, establish or end a session, validate a password change or link a Google identity. On a protected request, resolve the selected assigned workspace and its enabled route grants. Administrators maintain accounts and assignments within the existing role boundary. Account creation can also provision a teacher profile or link a new learner login.

**External entities.** E01 Public visitor, E02 Administrator, E03 Registrar, E04 SHS staff, E05 SHS teacher, E06 Driving school staff, E07 Driving instructor, E08 SHS student, E09 Driving trainee, E10 Cashier, E11 Audit reviewer, E12 Google identity provider, E13 School Head.

| Entity | Incoming data | Outgoing data |
| --- | --- | --- |
| E01 | Public page or login-form selection | School information or sign-in form |
| E02 | Credentials, password or link details, workspace selection, account settings, memberships and permission selections | Access result, active workspace, account roster and grant settings |
| E03 | Credentials, password or Google-link details, workspace selection or logout request | Access result, active workspace or session closure |
| E04 | Credentials, password or Google-link details, workspace selection or logout request | Access result, active workspace or session closure |
| E05 | Credentials, password or Google-link details, workspace selection or logout request | Access result, active workspace or session closure |
| E06 | Credentials, password or Google-link details, workspace selection or logout request | Access result, active workspace or session closure |
| E07 | Credentials, password or Google-link details, workspace selection or logout request | Access result, active workspace or session closure |
| E08 | Credentials, password or Google-link details, workspace selection or logout request | Access result, active workspace or session closure |
| E09 | Credentials, password or Google-link details, workspace selection or logout request | Access result, active workspace or session closure |
| E10 | Credentials, password or Google-link details, workspace selection or logout request | Access result, active workspace or session closure |
| E11 | Credentials, password or Google-link details, workspace selection or logout request | Access result, active workspace or session closure |
| E12 | Authorization code and state via browser, token response and provider account identity | Authorization request via browser, code exchange and identity request |
| E13 | Credentials, workspace selection or session request | Authorized review workspace or access decision |

| Store flow | Information carried | Business tables or medium |
| --- | --- | --- |
| D1 Accounts and access rights → 1.0 | Account status, linked identity, memberships and grants | `users`, `roles`, `role_user`, `permissions`, `permission_role` |
| 1.0 → D1 Accounts and access rights | Account, provider link, membership and grant changes | `users`, `role_user`, `permission_role` |
| D2 Learner identities and registrations → 1.0 | Learner and existing login link | `students`, `trainees` |
| 1.0 → D2 Learner identities and registrations | Learner login reference | `students`, `trainees` |
| D3 SHS academic records → 1.0 | Teaching profile key | `teachers` |
| 1.0 → D3 SHS academic records | Teaching profile for assigned teacher | `teachers` |

**From other processes.** H01 Portal account request.

**To other processes.** H09 Account and grant changes.

Role checks, enabled operation grants and record-level checks all apply. General account administration is limited to the administrator. Public visitors receive only public pages and the sign-in form. Google linking verifies the current password. An optional portal login created from a learner form returns its initial credentials to the entering staff member. [Auth](../../app/Http/Controllers/AuthController.php) · [GoogleAuth](../../app/Http/Controllers/GoogleAuthController.php) · [User](../../app/Http/Controllers/UserController.php) · [Access](../../app/Http/Controllers/AccessController.php) · [Workspace middleware](../../app/Http/Middleware/Workspace.php) · [Role gate](../../app/Http/Middleware/RoleMiddleware.php) · [User model](../../app/Models/User.php)

The active grading grants are grading.configure (administrator), grading.teach (teacher), grading.review (School Head) and grading.report (registrar or student). Review decisions remain subject to the independent-account checks in 3.0.

## 2.0 Register Learners and Reconcile Identities

Record shared person details and department-specific identifiers. Check visible candidates before creating a new person. An administrator can link existing profiles, choose the source for common fields, retain conflicting values, or create a counterpart. The registrar can request or decide a correction. Applying a correction checks that the source value still matches the reviewed version.

**External entities.** E02 Administrator, E03 Registrar, E04 SHS staff, E06 Driving school staff.

| Entity | Incoming data | Outgoing data |
| --- | --- | --- |
| E02 | Registration details, candidate pair, source selection or counterpart details | Profile, candidate discrepancies, verified link or new counterpart |
| E03 | Learner search, correction field, proposed value, reason or review decision | Profile history, correction queue and decision status |
| E04 | SHS registration, LRN, submitted-item checklist and duplicate review | Student profile, match warning or registration result |
| E06 | Driving registration, permit or client identifier and duplicate review | Trainee profile, match warning or registration result |

| Store flow | Information carried | Business tables or medium |
| --- | --- | --- |
| D2 Learner identities and registrations → 2.0 | Profile candidates, shared attributes and proposed corrections | `persons`, `students`, `trainees`, `shared_profiles`, `record_corrections` |
| 2.0 → D2 Learner identities and registrations | Personal details, department registrations, verified links and correction decisions | `persons`, `students`, `trainees`, `shared_profiles`, `record_corrections` |
| D3 SHS academic records → 2.0 | SHS enrollment and section history | `academic_terms`, `sections`, `enrollments` |
| D4 Driving enrollments and outcomes → 2.0 | Driving course and enrollment history | `courses`, `course_enrollments` |
| D6 Learner accounts and financial ledger → 2.0 | Financial references for profile deletion guard | `charges`, `payments` |
| D7 Document register → 2.0 | Learner requirements and submission metadata | `documents` |

**From other processes.** H02 Driving applicant details.

**To other processes.** H01 Portal account request, H10 Identity change details.

An SHS learner’s LRN and a driving trainee’s LTO client ID belong to separate profiles even when the person is shared. Duplicate warnings require a staff decision. The correction workflow retains the original and proposed values and checks for a stale original before applying a change. [Student](../../app/Http/Controllers/StudentController.php) · [Trainee](../../app/Http/Controllers/TraineeController.php) · [SharedProfile](../../app/Http/Controllers/SharedProfileController.php) · [Registrar](../../app/Http/Controllers/RegistrarController.php) · [Shared identity model](../../app/Models/Person.php) · [Duplicate checks](../../app/Http/Controllers/Concerns/ChecksLearnerRegistration.php) · [Login provisioning](../../app/Http/Controllers/Concerns/CreatesLoginAccount.php)

## 3.0 Manage SHS Enrollment and Academic Records

Maintain terms, sections, subjects and enrollment. Check section capacity and one enrollment per student per term. Store grades by enrollment, subject and period. Teachers mark attendance and monthly remarks for assigned classes. The registrar verifies attendance and reviews enrollment status. Students retrieve their own recorded grades.

**External entities.** E02 Administrator, E03 Registrar, E04 SHS staff, E05 SHS teacher, E08 SHS student, E13 School Head.

| Entity | Incoming data | Outgoing data |
| --- | --- | --- |
| E02 | Calendar, enrollment and legacy grade data; policy version, classification and offering assignment | Rosters, grade sheets, enabled policy rules and configured class books |
| E03 | SHS review selection, flag or attendance verification | SHS enrollment queue and attendance verification status |
| E04 | Sections, subjects, student term enrollment, fee and grade entries | Class lists, enrollment status and grade sheets |
| E05 | Assigned class marks, assessment activities, maxima, scores, submission or supported correction request | Roster, computed results, submission status, return note and correction disposition |
| E08 | Own enrollment or grade selection and optional term | Own SHS enrollment and grade history |
| E13 | Submitted class selection, approval or return with note; correction acceptance or rejection | Review queue, evidence, computed results and recorded decision |

| Store flow | Information carried | Business tables or medium |
| --- | --- | --- |
| D1 Accounts and access rights → 3.0 | Account identity and teacher choices | `users`, `roles`, `role_user` |
| D2 Learner identities and registrations → 3.0 | Learner details and class roster identities | `persons`, `students` |
| D3 SHS academic records → 3.0 | Calendar, curriculum, enrollment, grade and attendance history, weights, thresholds, assessment evidence and revisions | `academic_terms`, `teachers`, `sections`, `subjects`, `enrollments`, `grades`, `student_attendances`, `attendance_monthly_remarks`, `grading_policies`, `grading_classifications`, `grading_component_weights`, `grading_transmutations`, `class_gradebooks`, `assessment_activities`, `assessment_scores`, `term_grade_revisions`, `final_grade_revisions`, `grade_corrections` |
| 3.0 → D3 SHS academic records | Terms, subjects, sections, enrollments, grades, daily marks, verification, policy versions, activities, scores, review decisions and release revisions | `academic_terms`, `sections`, `subjects`, `enrollments`, `grades`, `student_attendances`, `attendance_monthly_remarks`, `grading_policies`, `grading_classifications`, `grading_component_weights`, `grading_transmutations`, `class_gradebooks`, `assessment_activities`, `assessment_scores`, `term_grade_revisions`, `final_grade_revisions`, `grade_corrections` |
| D5 Scheduling resources and bookings → 3.0 | Class assignments, room details and term references | `class_schedules`, `rooms` |

**To other processes.** H03 SHS tuition assessment, H11 Academic grade and approval events.

For eligible Strengthened SHS Grade 11 offerings, an administrator binds a scheduled class and subject classification to an enabled policy. A confirmed future version copies classifications, component weights and transmutation thresholds. Each offering has three grading periods. The assigned teacher records assessment activities, maxima and raw scores. Missing scores block submission; zero is a recorded score. The calculator applies the classification weights and policy lookup. The submission fingerprints its evidence. An independent School Head reviews the submitted class record and approves it or returns it with a note. Approval creates numbered learner term revisions. Three approved term results yield a rounded final grade linked to those revisions. A teacher requests correction with a previous score, proposed score, reason and supporting reference. The School Head may reject it or accept it after the previous score is checked; acceptance recomputes the affected revisions. Separate-account checks exclude the teacher, submitter and, for corrections, the requester. Historical quarterly grades retain their identifiers and values without inferred raw scores. [Grading controller](../../app/Http/Controllers/WeightedGradingController.php) · [Policy and calculation](../database/WEIGHTED_GRADING.md)

## 4.0 Manage Driving Enrollment and Training Outcomes

Maintain course requirements, registrations, preferences, batch membership and capacity. Instructors record assigned session outcomes. Registrar verification contributes to credited minutes for completed, present sessions. Driving staff retain assessment revisions, record certificate issuance against a qualifying passing attempt and verified minutes, and enter subsequent void or LTMS status events.

**External entities.** E02 Administrator, E03 Registrar, E06 Driving school staff, E07 Driving instructor, E09 Driving trainee.

| Entity | Incoming data | Outgoing data |
| --- | --- | --- |
| E02 | Course, enrollment, batch, assessment and certificate details | Enrollment, progress, assessment and certificate records |
| E03 | Driving enrollment review or attendance verification | Driving review queue, verification and enrollment status |
| E06 | Course, enrollment preferences, roster, assessment, certificate number and manual LTMS status | Enrollment and batch rosters, credited minutes, assessment revisions and certificate status |
| E07 | Assigned session, attendance, status, actual minutes, score and remarks | Assigned session history, outstanding updates and completion feedback |
| E09 | Own course or training-record selection | Own session history, credited progress and enrollment status |

| Store flow | Information carried | Business tables or medium |
| --- | --- | --- |
| D2 Learner identities and registrations → 4.0 | Trainee identity and portal linkage | `persons`, `trainees` |
| D4 Driving enrollments and outcomes → 4.0 | Catalog, enrollments, roster, attempts and certificates | `courses`, `course_enrollments`, `tdc_batches`, `tdc_memberships`, `driving_assessments`, `driving_certificates`, `certificate_events` |
| 4.0 → D4 Driving enrollments and outcomes | Courses, enrollments, batch rosters, assessments, certificates and status history | `courses`, `course_enrollments`, `tdc_batches`, `tdc_memberships`, `driving_assessments`, `driving_certificates`, `certificate_events` |
| D5 Scheduling resources and bookings → 4.0 | Booking details, room capacity, assignments and credited sessions | `rooms`, `instructors`, `vehicles`, `tdc_lectures`, `training_sessions` |
| 4.0 → D5 Scheduling resources and bookings | Recorded session outcomes, actual minutes and attendance verification | `training_sessions` |
| D6 Learner accounts and financial ledger → 4.0 | Assessed charge reference for enrollment edits | `charges` |

**From other processes.** H06 Booking and attendance-slot changes.

**To other processes.** H02 Driving applicant details, H04 Driving course assessment, H05 Batch roster and lecture assignment, H08 Session cancellation change, H12 Assessment and certificate events.

TDC means Theoretical Driving Course and PDC means Practical Driving Course. Credited time uses verified, present, completed sessions with eligible actual minutes. Scheduled duration alone earns no credit. Certificate issuance checks the latest unreplaced assessment, its result, the issue date, credited minutes by that date and existing issued certificates. Staff enter pending, encoded or requires_correction for LTMS tracking. A void is a distinct certificate action. [Course](../../app/Http/Controllers/CourseController.php) · [CourseEnrollment](../../app/Http/Controllers/CourseEnrollmentController.php) · [DrivingRecords](../../app/Http/Controllers/DrivingRecordsController.php) · [Portal](../../app/Http/Controllers/PortalController.php) · [Attendance](../../app/Http/Controllers/AttendanceController.php) · [Credited progress](../../app/Models/CourseEnrollment.php) · [Session eligibility](../../app/Models/TrainingSession.php) · [Assessment settings](../../config/driving.php)

## 5.0 Schedule Classes and Driving Sessions

Check SHS section, teacher and room intervals in the applicable term. Check training intervals for trainee, instructor and vehicle, plus instructor credentials and practical vehicle eligibility. Check dated TDC lectures against classroom use, capacity, instructors and roster commitments. A group lecture produces individual attendance slots. Schedule data feed staff calendars and the linked personal portals.

**External entities.** E02 Administrator, E04 SHS staff, E05 SHS teacher, E06 Driving school staff, E07 Driving instructor, E08 SHS student, E09 Driving trainee.

| Entity | Incoming data | Outgoing data |
| --- | --- | --- |
| E02 | Room settings, resource details or proposed bookings | Resource registers, calendars, availability or conflict reasons |
| E04 | Section, subject, term, teacher, room and recurring interval | Class timetable, available resources or overlap details |
| E05 | Assigned timetable selection | Assigned class timetable |
| E06 | Instructor credentials, vehicle details, proposed interval, batch room or course enrollment | Training calendar, eligibility, room capacity or booking conflicts |
| E07 | Assigned schedule selection | Assigned dates, trainees, vehicles and sessions |
| E08 | Own timetable and term selection | Own section timetable |
| E09 | Own session selection | Personal training bookings |

| Store flow | Information carried | Business tables or medium |
| --- | --- | --- |
| D1 Accounts and access rights → 5.0 | Assigned staff identities | `users`, `roles`, `role_user` |
| D2 Learner identities and registrations → 5.0 | Linked learners and portal ownership | `persons`, `students`, `trainees` |
| D3 SHS academic records → 5.0 | Terms, section, subject, teacher and student enrollment | `academic_terms`, `teachers`, `sections`, `subjects`, `enrollments` |
| D4 Driving enrollments and outcomes → 5.0 | Course requirements, enrollment, roster and capacity | `courses`, `course_enrollments`, `tdc_batches`, `tdc_memberships` |
| D5 Scheduling resources and bookings → 5.0 | Resource eligibility, room use and booked intervals | `rooms`, `class_schedules`, `instructors`, `vehicles`, `tdc_lectures`, `training_sessions` |
| 5.0 → D5 Scheduling resources and bookings | Resource records, SHS timetables, lectures and individual bookings | `rooms`, `class_schedules`, `instructors`, `vehicles`, `tdc_lectures`, `training_sessions` |

**From other processes.** H05 Batch roster and lecture assignment.

**To other processes.** H06 Booking and attendance-slot changes, H07 Schedule change details.

A room reserved for a TDC lecture can conflict with an SHS class. Booking checks also consider instructor accreditation and, where applicable, vehicle availability, registration and insurance expiry. A theoretical booking can omit a vehicle. A trainee’s schedule preference remains separate from a reservation. [Schedule](../../app/Http/Controllers/ScheduleController.php) · [TrainingSession](../../app/Http/Controllers/TrainingSessionController.php) · [DrivingRecords](../../app/Http/Controllers/DrivingRecordsController.php) · [Room](../../app/Http/Controllers/RoomController.php) · [Instructor](../../app/Http/Controllers/InstructorController.php) · [Vehicle](../../app/Http/Controllers/VehicleController.php) · [Session conflicts](../../app/Models/TrainingSession.php) · [SHS timetable](../../app/Models/ClassSchedule.php)

## 6.0 Assess Fees and Reconcile Payments

Create a linked assessment from enrollment fees. Record receipts, allocate installments across charges, track unapplied funds and produce printable receipts. Reassessments preserve adjustment history. Cashiers request refunds, voids and other controlled actions. Eligible administrators approve requests subject to account-level separation. Cashiers reconcile counted cash against recorded collections for their business date.

**External entities.** E02 Administrator, E08 SHS student, E09 Driving trainee, E10 Cashier.

| Entity | Incoming data | Outgoing data |
| --- | --- | --- |
| E02 | Charge or payment details, authorized initial collection, approval decision or reconciliation data | Account ledger, receipt, request disposition or reconciliation |
| E08 | Own payment-view selection | Personal balance and recent payments |
| E09 | Own payment-view selection | Personal balance and recent payments |
| E10 | Learner account, amount, method, allocation, refund or reversal request, drawer count and date | Receipt, ledger, unapplied credit, review status, collections and reconciliation variance |

| Store flow | Information carried | Business tables or medium |
| --- | --- | --- |
| D1 Accounts and access rights → 6.0 | Cashier, receiver and approver identity | `users` |
| D2 Learner identities and registrations → 6.0 | Learner account owner and display details | `persons`, `students`, `trainees` |
| D3 SHS academic records → 6.0 | SHS enrollment and term references | `enrollments`, `academic_terms` |
| D4 Driving enrollments and outcomes → 6.0 | Driving enrollment and course fee | `course_enrollments`, `courses` |
| D6 Learner accounts and financial ledger → 6.0 | Assessed fees, receipts, event lines, requests, drawer and migration figures | `charges`, `payments`, `payment_events`, `payment_allocations`, `charge_adjustments`, `cash_reconciliations`, `financial_requests`, `receipt_counter`, `financial_migration_totals`, `enrollment_fee_reviews` |
| 6.0 → D6 Learner accounts and financial ledger | Charges and adjustments, numbered receipts, allocations, events, review decisions and drawer counts | `charges`, `payments`, `payment_events`, `payment_allocations`, `charge_adjustments`, `cash_reconciliations`, `financial_requests`, `receipt_counter` |

**From other processes.** H03 SHS tuition assessment, H04 Driving course assessment.

**To other processes.** H13 Ledger and adjustment events.

Outstanding balance uses assessed charges less signed allocations. An unapplied receipt is still available credit. Refunds and voids require a different eligible approver account. Method labels such as GCash describe recorded transactions. Neither a tender instruction nor a bank confirmation crosses the application boundary. [Payment](../../app/Http/Controllers/PaymentController.php) · [Cashier](../../app/Http/Controllers/CashierController.php) · [Enrollment](../../app/Http/Controllers/EnrollmentController.php) · [CourseEnrollment](../../app/Http/Controllers/CourseEnrollmentController.php) · [Payment ledger](../../app/Support/PaymentLedger.php) · [Receipt model](../../app/Models/Payment.php)

## 7.0 Maintain Documents and Review Requirements

Record a required item against its student or trainee, retain the uploaded file and its metadata, replace a requested submission or remove an authorized attachment. The registrar reviews the submitted version and records verification or a replacement request. An authorized download resolves metadata before retrieving the file from storage.

**External entities.** E02 Administrator, E03 Registrar, E04 SHS staff, E06 Driving school staff.

| Entity | Incoming data | Outgoing data |
| --- | --- | --- |
| E02 | File, learner reference, requirement, review or download selection | Requirement queue, reviewed metadata or downloaded file |
| E03 | Requirement title, document reference, version, decision and note or download selection | Requirement status, review queue or submitted file |
| E04 | Student attachment, replacement file, deletion or download selection | Student document list, upload result or file contents |
| E06 | Trainee attachment, replacement file, deletion or download selection | Trainee document list, upload result or file contents |

| Store flow | Information carried | Business tables or medium |
| --- | --- | --- |
| D1 Accounts and access rights → 7.0 | Uploader and reviewer identities | `users` |
| D2 Learner identities and registrations → 7.0 | Department and learner ownership | `students`, `trainees`, `persons` |
| D7 Document register → 7.0 | Requirement metadata, current file path and review state | `documents` |
| 7.0 → D7 Document register | Requirement, upload metadata, replacement or review decision | `documents` |
| D8 Document files → 7.0 | Requested file contents | Filesystem object |
| 7.0 → D8 Document files | Uploaded or replacement file contents and removal reference | Filesystem object |

**To other processes.** H14 Authorized file download.

SHS and driving staff operate within their department. The registrar can declare an item missing, verify a submission or request a replacement. The file-version check prevents review of a superseded upload. A download carries the actual file, whereas the review queue carries metadata. [Document](../../app/Http/Controllers/DocumentController.php) · [Registrar](../../app/Http/Controllers/RegistrarController.php) · [Document model](../../app/Models/Document.php) · [Storage disks](../../config/filesystems.php)

## 8.0 Publish Announcements and Deliver Notices

Publish bulletins for all users or a department. Deliver direct notices to eligible recipients and update the signed-in recipient’s read state. Schedule observers derive notices for affected accounts after qualifying updates or removals. Schedule notices and direct messages have separate histories.

**External entities.** E02 Administrator, E03 Registrar, E04 SHS staff, E05 SHS teacher, E06 Driving school staff, E07 Driving instructor, E08 SHS student, E09 Driving trainee, E10 Cashier, E11 Audit reviewer, E13 School Head.

| Entity | Incoming data | Outgoing data |
| --- | --- | --- |
| E02 | Publication, audience, recipient, message and inbox selection or read acknowledgement | Bulletins, sent history and personal inbox and unread count |
| E03 | Learner recipient, subject, message and inbox selection or read acknowledgement | Recipient list, sent notices and personal inbox and unread count |
| E04 | Bulletin, audience and inbox selection or read acknowledgement | Bulletins, publication result and personal inbox and unread count |
| E05 | Eligible student, message, schedule-notice or inbox selection or read acknowledgement | Class-recipient list, sent notices, bulletins and schedule notices and unread count |
| E06 | Bulletin, audience and inbox selection or read acknowledgement | Bulletins, publication result and personal inbox and unread count |
| E07 | Schedule-notice or inbox selection or read acknowledgement | Bulletins, schedule changes and personal notices and unread count |
| E08 | Bulletin, schedule-notice or inbox selection or read acknowledgement | SHS bulletins, personal notices and schedule changes and unread count |
| E09 | Bulletin, schedule-notice or inbox selection or read acknowledgement | Driving bulletins, personal notices and schedule changes and unread count |
| E10 | Inbox selection or read acknowledgement | Personal notices and unread count |
| E11 | Inbox selection or read acknowledgement | Personal notices and unread count |
| E13 | Personal notice panel selection or read acknowledgement | Personal notices and unread count |

| Store flow | Information carried | Business tables or medium |
| --- | --- | --- |
| D1 Accounts and access rights → 8.0 | Sender, recipient, active status and roles | `users`, `roles`, `role_user` |
| D2 Learner identities and registrations → 8.0 | Learner identities and linked accounts | `students`, `trainees` |
| D3 SHS academic records → 8.0 | Class recipient eligibility and enrollment context | `academic_terms`, `sections`, `subjects`, `enrollments` |
| D4 Driving enrollments and outcomes → 8.0 | Training course and enrollment context | `courses`, `course_enrollments` |
| D5 Scheduling resources and bookings → 8.0 | Old and current teaching or driving assignments | `class_schedules`, `rooms`, `training_sessions`, `instructors`, `vehicles` |
| D9 Announcements and notices → 8.0 | Audience bulletins, messages, unread state and change notices | `announcements`, `learner_notices`, `schedule_notices` |
| 8.0 → D9 Announcements and notices | Publication data, addressed notices, recipient read times and schedule notices | `announcements`, `learner_notices`, `schedule_notices` |

**From other processes.** H07 Schedule change details, H08 Session cancellation change.

Administrators may address active accounts, registrars may select eligible learners, and teachers may address students in their assigned classes. Only the recipient marks a direct notice read. Schedule observers handle selected updates, cancellations and deletions. The application delivers these messages in its portals. [Announcement](../../app/Http/Controllers/AnnouncementController.php) · [LearnerNotice](../../app/Http/Controllers/LearnerNoticeController.php) · [Portal](../../app/Http/Controllers/PortalController.php) · [Schedule observer](../../app/Observers/ScheduleNoticeObserver.php) · [Audience scope](../../app/Models/Announcement.php)

## 9.0 Generate Reports and Summaries

Aggregate authorized enrollment, grade, attendance, training and financial data into staff dashboards and reports. Generate department-scoped views, printable reports and CSVs, including enrollment extracts for staff review. Prepare a monthly SF2 workbook or printable sheet from the selected class. Recipients handle any subsequent submission outside the application.

**External entities.** E02 Administrator, E03 Registrar, E04 SHS staff, E05 SHS teacher, E06 Driving school staff, E08 SHS student.

| Entity | Incoming data | Outgoing data |
| --- | --- | --- |
| E02 | Dashboard, report type, period, department, class or export format | Cross-department summaries, report rows, attendance exports, SF2 and review files |
| E03 | Enrollment, attendance, SF2, regulatory review or released-grade report selection | Review extracts, attendance outputs and released weighted term and final grades |
| E04 | SHS report, term, section, date range or output selection | SHS dashboard, enrollment, academic, financial, collection and DepEd review reports |
| E05 | Assigned class, month and SF2 output selection | Monthly SF2 workbook or printable attendance sheet |
| E06 | Driving report, course, date range or output selection | Driving dashboard, enrollment, training, financial, collection and LTO review reports |
| E08 | Personal released-grade report selection | Own released term grades and available final grades |

| Store flow | Information carried | Business tables or medium |
| --- | --- | --- |
| D1 Accounts and access rights → 9.0 | Staff identities and selected teacher | `users`, `roles`, `role_user` |
| D2 Learner identities and registrations → 9.0 | Learner identifiers and department profiles | `persons`, `students`, `trainees` |
| D3 SHS academic records → 9.0 | Terms, curriculum, enrollment, attendance, remarks, historical quarterly grades and latest approved weighted term and final revisions | `academic_terms`, `sections`, `subjects`, `enrollments`, `student_attendances`, `attendance_monthly_remarks`, `grades`, `class_gradebooks`, `grading_policies`, `term_grade_revisions`, `final_grade_revisions` |
| D4 Driving enrollments and outcomes → 9.0 | Course enrollment, progress and certificate summaries | `courses`, `course_enrollments`, `driving_certificates` |
| D5 Scheduling resources and bookings → 9.0 | Class, instructor and vehicle assignments, session outcomes and verified minutes | `class_schedules`, `instructors`, `vehicles`, `training_sessions` |
| D6 Learner accounts and financial ledger → 9.0 | Charge, receipt, allocation and refund figures | `charges`, `payments`, `payment_allocations`, `payment_events` |
| D9 Announcements and notices → 9.0 | Dashboard bulletin summaries | `announcements` |

**To other processes.** H15 Authorized report export.

Registrar access in the general report catalog is limited to enrollment and the two regulatory review extracts. Attendance overview CSV/print is restricted to the registrar and administrator. SF2 is available for teachers’ own classes and the authorized registrar/administrator view. Cashiering reports and audit CSV are accounted for in 6.0 and 10.0 respectively. [Report](../../app/Http/Controllers/ReportController.php) · [Dashboard](../../app/Http/Controllers/DashboardController.php) · [Attendance](../../app/Http/Controllers/AttendanceController.php) · [SF2 builder](../../app/Support/Sf2Workbook.php) · [Course progress](../../app/Models/CourseEnrollment.php)

## 10.0 Record and Review Audit History

Index selected access, identity, grade, financial, driving and export events with actor and source identifiers. Apply user, module, action and date filters to the review view or CSV. Record audit export itself. Application calls and driver-specific database triggers supply different parts of the trail.

**External entities.** E11 Audit reviewer.

| Entity | Incoming data | Outgoing data |
| --- | --- | --- |
| E11 | Actor, module, action, date range and view or CSV selection | Paginated audit history or filtered CSV |

| Store flow | Information carried | Business tables or medium |
| --- | --- | --- |
| D10 Audit history → 10.0 | Recorded actions, source identifiers and change details | `audit_logs` |
| 10.0 → D10 Audit history | Audit entries and audit-export event | `audit_logs` |

**From other processes.** H09 Account and grant changes, H10 Identity change details, H11 Academic grade and approval events, H12 Assessment and certificate events, H13 Ledger and adjustment events, H14 Authorized file download, H15 Authorized report export.

The proposed PostgreSQL 17.12 schema has ten application triggers. Six append audit entries for selected business inserts. Two reject audit-row updates and deletes; two protect issued receipt numbers and payment deletion. Weighted grading events are written by the grading controller within the same database transaction as the corresponding action. The auditor reviews or exports this history with the relevant grant. Hosted runtime privileges, TLS and operational rollout remain unverified. [PostgreSQL verification](../database/POSTGRESQL_17_VERIFICATION.md)

[Level 1 figure](PROPOSED_SYSTEM_LEVEL_1_DFD.md) · [Store catalog](DFD_DATA_STORES.md) · [Flow dictionary](DFD_DATA_FLOW_DICTIONARY.md)

In the Level 1 figure, each central rounded symbol names a transformation. Smaller numbered rounded symbols identify the other end of an internal exchange. The detailed H definitions below each process resolve grouped arrows, including the five driving handoffs and seven audit inputs. [Figure reference table](DFD_DATA_FLOW_DICTIONARY.md#figure-reference-table)
