# DFD data flow dictionary

A flow denotes information in transit. C identifies one entity’s bundle at the system boundary, L identifies a process bundle at Level 1, and H identifies information passed between processes. The suffixes **i** and **o** use the application’s point of view. For example, C03i at L4i is the registrar’s driving review or attendance verification input. C03o at L4o is the application’s response to that registrar. Labels describe classes of information and contain no personal records.

## Figure reference table

Use this key beside the Level 1 figure. A range includes every identifier between its endpoints. Read grouped symbols as repeated endpoints with the same arrow direction. Individual role permissions and store contents remain specific to each flow.

| Participant ID | External participant | Store ID | Logical data store |
|---|---|---|---|
| E01 | Public visitor | D1 | Accounts and access rights |
| E02 | Administrator | D2 | Learner identities and registrations |
| E03 | Registrar | D3 | SHS academic records |
| E04 | SHS staff | D4 | Driving enrollments and outcomes |
| E05 | SHS teacher | D5 | Scheduling resources and bookings |
| E06 | Driving school staff | D6 | Learner accounts and financial ledger |
| E07 | Driving instructor | D7 | Document register |
| E08 | SHS student | D8 | Document files |
| E09 | Driving trainee | D9 | Announcements and notices |
| E10 | Cashier | D10 | Audit history |
| E11 | Audit reviewer |  |  |
| E12 | Google identity provider |  |  |
| E13 | School Head |  |  |

## External flow definitions

### C01 · Public visitor

| Process | C01i · Incoming | C01o · Outgoing |
|---|---|---|
| 1.0 | L1i · Public page or login-form selection | L1o · School information or sign-in form |

### C02 · Administrator

| Process | C02i · Incoming | C02o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, password or link details, workspace selection, account settings, memberships and permission selections | L1o · Access result, active workspace, account roster and grant settings |
| 2.0 | L2i · Registration details, candidate pair, source selection or counterpart details | L2o · Profile, candidate discrepancies, verified link or new counterpart |
| 3.0 | L3i · Calendar, enrollment and legacy grade data; policy version, classification and offering assignment | L3o · Rosters, grade sheets, enabled policy rules and configured class books |
| 4.0 | L4i · Course, enrollment, batch, assessment and certificate details | L4o · Enrollment, progress, assessment and certificate records |
| 5.0 | L5i · Room settings, resource details or proposed bookings | L5o · Resource registers, calendars, availability or conflict reasons |
| 6.0 | L6i · Charge or payment details, authorized initial collection, approval decision or reconciliation data | L6o · Account ledger, receipt, request disposition or reconciliation |
| 7.0 | L7i · File, learner reference, requirement, review or download selection | L7o · Requirement queue, reviewed metadata or downloaded file |
| 8.0 | L8i · Publication, audience, recipient, message and inbox selection or read acknowledgement | L8o · Bulletins, sent history and personal inbox and unread count |
| 9.0 | L9i · Dashboard, report type, period, department, class or export format | L9o · Cross-department summaries, report rows, attendance exports, SF2 and review files |

### C03 · Registrar

| Process | C03i · Incoming | C03o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, password or Google-link details, workspace selection or logout request | L1o · Access result, active workspace or session closure |
| 2.0 | L2i · Learner search, correction field, proposed value, reason or review decision | L2o · Profile history, correction queue and decision status |
| 3.0 | L3i · SHS review selection, flag or attendance verification | L3o · SHS enrollment queue and attendance verification status |
| 4.0 | L4i · Driving enrollment review or attendance verification | L4o · Driving review queue, verification and enrollment status |
| 7.0 | L7i · Requirement title, document reference, version, decision and note or download selection | L7o · Requirement status, review queue or submitted file |
| 8.0 | L8i · Learner recipient, subject, message and inbox selection or read acknowledgement | L8o · Recipient list, sent notices and personal inbox and unread count |
| 9.0 | L9i · Enrollment, attendance, SF2, regulatory review or released-grade report selection | L9o · Review extracts, attendance outputs and released weighted term and final grades |

### C04 · SHS staff

| Process | C04i · Incoming | C04o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, password or Google-link details, workspace selection or logout request | L1o · Access result, active workspace or session closure |
| 2.0 | L2i · SHS registration, LRN, submitted-item checklist and duplicate review | L2o · Student profile, match warning or registration result |
| 3.0 | L3i · Sections, subjects, student term enrollment, fee and grade entries | L3o · Class lists, enrollment status and grade sheets |
| 5.0 | L5i · Section, subject, term, teacher, room and recurring interval | L5o · Class timetable, available resources or overlap details |
| 7.0 | L7i · Student attachment, replacement file, deletion or download selection | L7o · Student document list, upload result or file contents |
| 8.0 | L8i · Bulletin, audience and inbox selection or read acknowledgement | L8o · Bulletins, publication result and personal inbox and unread count |
| 9.0 | L9i · SHS report, term, section, date range or output selection | L9o · SHS dashboard, enrollment, academic, financial, collection and DepEd review reports |

### C05 · SHS teacher

| Process | C05i · Incoming | C05o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, password or Google-link details, workspace selection or logout request | L1o · Access result, active workspace or session closure |
| 3.0 | L3i · Assigned class marks, assessment activities, maxima, scores, submission or supported correction request | L3o · Roster, computed results, submission status, return note and correction disposition |
| 5.0 | L5i · Assigned timetable selection | L5o · Assigned class timetable |
| 8.0 | L8i · Eligible student, message, schedule-notice or inbox selection or read acknowledgement | L8o · Class-recipient list, sent notices, bulletins and schedule notices and unread count |
| 9.0 | L9i · Assigned class, month and SF2 output selection | L9o · Monthly SF2 workbook or printable attendance sheet |

### C06 · Driving school staff

| Process | C06i · Incoming | C06o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, password or Google-link details, workspace selection or logout request | L1o · Access result, active workspace or session closure |
| 2.0 | L2i · Driving registration, permit or client identifier and duplicate review | L2o · Trainee profile, match warning or registration result |
| 4.0 | L4i · Course, enrollment preferences, roster, assessment, certificate number and manual LTMS status | L4o · Enrollment and batch rosters, credited minutes, assessment revisions and certificate status |
| 5.0 | L5i · Instructor credentials, vehicle details, proposed interval, batch room or course enrollment | L5o · Training calendar, eligibility, room capacity or booking conflicts |
| 7.0 | L7i · Trainee attachment, replacement file, deletion or download selection | L7o · Trainee document list, upload result or file contents |
| 8.0 | L8i · Bulletin, audience and inbox selection or read acknowledgement | L8o · Bulletins, publication result and personal inbox and unread count |
| 9.0 | L9i · Driving report, course, date range or output selection | L9o · Driving dashboard, enrollment, training, financial, collection and LTO review reports |

### C07 · Driving instructor

| Process | C07i · Incoming | C07o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, password or Google-link details, workspace selection or logout request | L1o · Access result, active workspace or session closure |
| 4.0 | L4i · Assigned session, attendance, status, actual minutes, score and remarks | L4o · Assigned session history, outstanding updates and completion feedback |
| 5.0 | L5i · Assigned schedule selection | L5o · Assigned dates, trainees, vehicles and sessions |
| 8.0 | L8i · Schedule-notice or inbox selection or read acknowledgement | L8o · Bulletins, schedule changes and personal notices and unread count |

### C08 · SHS student

| Process | C08i · Incoming | C08o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, password or Google-link details, workspace selection or logout request | L1o · Access result, active workspace or session closure |
| 3.0 | L3i · Own enrollment or grade selection and optional term | L3o · Own SHS enrollment and grade history |
| 5.0 | L5i · Own timetable and term selection | L5o · Own section timetable |
| 6.0 | L6i · Own payment-view selection | L6o · Personal balance and recent payments |
| 8.0 | L8i · Bulletin, schedule-notice or inbox selection or read acknowledgement | L8o · SHS bulletins, personal notices and schedule changes and unread count |
| 9.0 | L9i · Personal released-grade report selection | L9o · Own released term grades and available final grades |

### C09 · Driving trainee

| Process | C09i · Incoming | C09o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, password or Google-link details, workspace selection or logout request | L1o · Access result, active workspace or session closure |
| 4.0 | L4i · Own course or training-record selection | L4o · Own session history, credited progress and enrollment status |
| 5.0 | L5i · Own session selection | L5o · Personal training bookings |
| 6.0 | L6i · Own payment-view selection | L6o · Personal balance and recent payments |
| 8.0 | L8i · Bulletin, schedule-notice or inbox selection or read acknowledgement | L8o · Driving bulletins, personal notices and schedule changes and unread count |

### C10 · Cashier

| Process | C10i · Incoming | C10o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, password or Google-link details, workspace selection or logout request | L1o · Access result, active workspace or session closure |
| 6.0 | L6i · Learner account, amount, method, allocation, refund or reversal request, drawer count and date | L6o · Receipt, ledger, unapplied credit, review status, collections and reconciliation variance |
| 8.0 | L8i · Inbox selection or read acknowledgement | L8o · Personal notices and unread count |

### C11 · Audit reviewer

| Process | C11i · Incoming | C11o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, password or Google-link details, workspace selection or logout request | L1o · Access result, active workspace or session closure |
| 8.0 | L8i · Inbox selection or read acknowledgement | L8o · Personal notices and unread count |
| 10.0 | L10i · Actor, module, action, date range and view or CSV selection | L10o · Paginated audit history or filtered CSV |

### C12 · Google identity provider

| Process | C12i · Incoming | C12o · Outgoing |
|---|---|---|
| 1.0 | L1i · Authorization code and state via browser, token response and provider account identity | L1o · Authorization request via browser, code exchange and identity request |

### C13 · School Head

| Process | C13i · Incoming | C13o · Outgoing |
|---|---|---|
| 1.0 | L1i · Credentials, workspace selection or session request | L1o · Authorized review workspace or access decision |
| 3.0 | L3i · Submitted class selection, approval or return with note; correction acceptance or rejection | L3o · Review queue, evidence, computed results and recorded decision |
| 8.0 | L8i · Personal notice panel selection or read acknowledgement | L8o · Personal notices and unread count |

## Internal process exchanges

| ID | Source → destination | Data flow | Contents and condition |
| --- | --- | --- | --- |
| H01 | 2.0 → 1.0 | Portal account request | Optional login email and target student or trainee profile during staff-managed registration. |
| H02 | 4.0 → 2.0 | Driving applicant details | An integrated course registration can create or update a trainee and shared person. |
| H03 | 3.0 → 6.0 | SHS tuition assessment | Enrollment reference, student, term and assessed fee or reassessment. Existing allocations constrain changes. |
| H04 | 4.0 → 6.0 | Driving course assessment | Course enrollment, learner and applicable catalog fee. An administrator can also record an initial collection during creation. |
| H05 | 4.0 → 5.0 | Batch roster and lecture assignment | Existing lecture slots and eligible member identifiers used to create individual bookings, including for an added member. |
| H06 | 5.0 → 4.0 | Booking and attendance-slot changes | Session changes trigger recalculation of the affected enrollment’s completion status. |
| H07 | 5.0 → 8.0 | Schedule change details | Old and new assignments, affected accounts and changed or removed booking. |
| H08 | 4.0 → 8.0 | Session cancellation change | A qualifying cancellation or reinstatement recorded from the instructor workflow can also invoke the session observer. |
| H09 | 1.0 → 10.0 | Account and grant changes | Primary role, status, assigned roles or enabled permissions. |
| H10 | 2.0 → 10.0 | Identity change details | Selected corrected fields, correction decisions or the reference to a confirmed match. |
| H11 | 3.0 → 10.0 | Academic grade and approval events | Historical grade changes, policy configuration, assessment workflow actions, submissions, returns, approvals and correction decisions with actor and record references. |
| H12 | 4.0 → 10.0 | Assessment and certificate events | Attempt, correction, issuance, status or void references from trigger-backed inserts. |
| H13 | 6.0 → 10.0 | Ledger and adjustment events | Receipt event or charge adjustment reference and selected changes from trigger-backed inserts. |
| H14 | 7.0 → 10.0 | Authorized file download | Document reference and successful download event. |
| H15 | 9.0 → 10.0 | Authorized report export | Named report or attendance operation and output format, including SF2. |

## Store flow definitions

Store flows are identified by the ordered process and store endpoints. For example, **D5 → 4.0** carries booking and attendance evidence used to establish credit. **4.0 → D5** carries a recorded outcome or a registrar verification. Each process’s store-flow table specifies the direction, content and individual business tables. D8 identifies a filesystem object in both directions. [Directional store-flow specifications](DFD_PROCESS_SPECIFICATIONS.md) · [Data-store catalog](DFD_DATA_STORES.md)

## Interpretation of exported information

SHS denotes Senior High School. SF2 is School Form 2, the daily attendance report of learners. DepEd LIS refers to the Department of Education’s Learner Information System. LTO LTMS refers to the Land Transportation Office’s Land Transportation Management System. The two review extracts below end at DCTR staff.

| Information product | Contents supplied by the application | Recipient and next use |
| --- | --- | --- |
| SHS export for DepEd review | LRN, name fields, school year, semester, grade level, strand, section and enrollment status | Authorized SHS staff, registrar or administrator review the extract and compare it with the applicable submission template. |
| Driving export for LTO review | LTO client ID, name fields, course code, program type, enrollment date, credited and required minutes, enrollment status | Authorized driving staff, registrar or administrator review the extract before any separate manual submission. |
| SF2 monthly sheet | Selected SHS class, roster, dated attendance marks and monthly remarks in workbook or printable form | Assigned teacher, registrar or administrator uses the generated attendance sheet for review. |
| Training progress report | Required, credited and remaining minutes, progress, average score, enrollment status, certificate summary and recorded LTMS status | Authorized driving staff or administrator checks internal progress and certificate history. Staff supply the LTMS status. |
| Financial report and receipt | Account-level charge, receipt, allocation, refund and balance information, or a specific numbered receipt | Department-scoped reports go to authorized reporting staff. Printable receipts are retrieved through cashiering. Learners view their own payment summaries. |
| Audit CSV | Timestamp, actor ID, action, module, source type and identifier, and selected changes | An audit reviewer with the export grant receives the filtered file. |

[Report](../../app/Http/Controllers/ReportController.php) · [Attendance](../../app/Http/Controllers/AttendanceController.php) · [DrivingRecords](../../app/Http/Controllers/DrivingRecordsController.php) · [Payment](../../app/Http/Controllers/PaymentController.php) · [Audit](../../app/Http/Controllers/AuditController.php)


Released-grade reports read the latest approved learner revision for each grading period. A final result refers to the matching three approved term revisions. The registrar sees released records and the student sees only personal records. The School Head receives submission evidence and review outcomes through 3.0.

## Reading the compact internal labels

The two directions of a handoff repeat its information where the source and destination processes appear. The external input/output arrows carry the L bundles specified above even where the printed figure spells out their content. The five outgoing driving handoffs (¹) correspond, in endpoint order, to H02, H04, H05, H08 and H12. The audit inputs (²) correspond to H09–H15. The internal-exchange table identifies each source, destination and condition. For 2.0 the grouped outputs are H01/H10; for 3.0 they are H03/H11; for 5.0 they are H06/H07. Tuition and course fee inputs to 6.0 are H03/H04. Notice inputs to 8.0 are H07/H08.
