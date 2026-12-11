# DFD validation report · Reviewer Comment [23]

The proposed PostgreSQL 17.12 design covers 34 migrations, 60 physical tables, 56 business tables and four framework tables. The database has seven functional groups. The DFD presents ten processes and ten logical stores. This is an isolated, verified proposed system. Hosted runtime privileges, TLS, the Vercel revision, recovery and operational migration remain unverified.

## Boundary balancing matrix

| External entity | Context input | Level 1 input | Context output | Level 1 output |
|---|---|---|---|---|
| E01 Public visitor | C01i | L1i | C01o | L1o |
| E02 Administrator | C02i | L1i, L2i, L3i, L4i, L5i, L6i, L7i, L8i, L9i | C02o | L1o, L2o, L3o, L4o, L5o, L6o, L7o, L8o, L9o |
| E03 Registrar | C03i | L1i, L2i, L3i, L4i, L7i, L8i, L9i | C03o | L1o, L2o, L3o, L4o, L7o, L8o, L9o |
| E04 SHS staff | C04i | L1i, L2i, L3i, L5i, L7i, L8i, L9i | C04o | L1o, L2o, L3o, L5o, L7o, L8o, L9o |
| E05 SHS teacher | C05i | L1i, L3i, L5i, L8i, L9i | C05o | L1o, L3o, L5o, L8o, L9o |
| E06 Driving school staff | C06i | L1i, L2i, L4i, L5i, L7i, L8i, L9i | C06o | L1o, L2o, L4o, L5o, L7o, L8o, L9o |
| E07 Driving instructor | C07i | L1i, L4i, L5i, L8i | C07o | L1o, L4o, L5o, L8o |
| E08 SHS student | C08i | L1i, L3i, L5i, L6i, L8i, L9i | C08o | L1o, L3o, L5o, L6o, L8o, L9o |
| E09 Driving trainee | C09i | L1i, L4i, L5i, L6i, L8i | C09o | L1o, L4o, L5o, L6o, L8o |
| E10 Cashier | C10i | L1i, L6i, L8i | C10o | L1o, L6o, L8o |
| E11 Audit reviewer | C11i | L1i, L8i, L10i | C11o | L1o, L8o, L10o |
| E12 Google identity provider | C12i | L1i | C12o | L1o |
| E13 School Head | C13i | L1i, L3i, L8i | C13o | L1o, L3o, L8o |

Each context bundle is the union of the listed directional Level 1 flows. Exact contents per participant are in the [flow dictionary](DFD_DATA_FLOW_DICTIONARY.md). Every process has participant inputs and outputs. Store exchanges go through a process; no entity reads or writes a store directly.

## Section 5.6 module crosswalk

| Module area supplied for Chapter 5 | Level 1 process | Representative implementation |
| --- | --- | --- |
| Public information and account access | 1.0 Manage accounts and authorize access | [Auth](../../app/Http/Controllers/AuthController.php) · [GoogleAuth](../../app/Http/Controllers/GoogleAuthController.php) |
| Shared learner identity and registration | 2.0 Register learners and reconcile identities | [Student](../../app/Http/Controllers/StudentController.php) · [Trainee](../../app/Http/Controllers/TraineeController.php) |
| SHS enrollment and academic management | 3.0 Manage SHS enrollment and academic records | [Weighted grading](../../app/Http/Controllers/WeightedGradingController.php) · [AcademicTerm](../../app/Http/Controllers/AcademicTermController.php) · [Section](../../app/Http/Controllers/SectionController.php) |
| Driving training enrollment and management | 4.0 Manage driving enrollment and training outcomes | [Course](../../app/Http/Controllers/CourseController.php) · [CourseEnrollment](../../app/Http/Controllers/CourseEnrollmentController.php) |
| Scheduling and conflict detection | 5.0 Schedule classes and driving sessions | [Schedule](../../app/Http/Controllers/ScheduleController.php) · [TrainingSession](../../app/Http/Controllers/TrainingSessionController.php) |
| Payment and financial management | 6.0 Assess fees and reconcile payments | [Payment](../../app/Http/Controllers/PaymentController.php) · [Cashier](../../app/Http/Controllers/CashierController.php) |
| Document management | 7.0 Maintain documents and review requirements | [Document](../../app/Http/Controllers/DocumentController.php) · [Registrar](../../app/Http/Controllers/RegistrarController.php) |
| Announcements and notifications | 8.0 Publish announcements and deliver notices | [Announcement](../../app/Http/Controllers/AnnouncementController.php) · [LearnerNotice](../../app/Http/Controllers/LearnerNoticeController.php) |
| Report generation | 9.0 Generate reports and summaries | [Report](../../app/Http/Controllers/ReportController.php) · [Dashboard](../../app/Http/Controllers/DashboardController.php) |
| Audit and accountability | 10.0 Record and review audit history | [Audit](../../app/Http/Controllers/AuditController.php) |


## Verification results and revisions

- Preserved E01–E12 and added E13 for School Head access, independent academic review and personal notices. The School Head dashboard routes to review. Released weighted reports go to the registrar or the individual student. School Heads gain neither registrar reporting nor auditor export rights through grading.review.
- Matched 61 entity–process pairs across both directions, ten process specifications and 15 internal handoffs. Updated P1, P3, P8, P9 and P10. Verified the separate approval, return, correction and revision paths in the controller and role grants.
- Matched the store assignments as an exact set against the PostgreSQL dictionary. D3 adds all ten grading tables. D8 stores file bytes. Four framework tables remain outside the diagram. Historical quarterly rows retain their identifiers and scores.
- PostgreSQL isolated tests verified audit-row mutation guards and atomic rollback. Weighted decisions generate application audit entries. The six event-indexing triggers serve separate source tables. [Database verification](../database/POSTGRESQL_17_VERIFICATION.md) · [Historical and concurrency tests](../database/POSTGRESQL_DEPLOYMENT_READINESS.md)
- Regulatory exports go to staff. LTMS encoding status is staff-recorded. The system has no direct DepEd LIS, LTO LTMS, TESDA or payment gateway exchange.

## Diagram rendering and print verification

Both SVGs and both diagrams.net source files parsed as XML. Both SVGs rendered on a white background to portrait A4 PNGs at 2480 × 3508 pixels and 300 dpi. Visual inspection confirmed visible labels, arrowheads and complete page content. The context figure contains only external entities and Process 0. The single Level 1 figure uses repeated endpoints to avoid crossing connectors. Insert each figure on its own page; the SVG preserves text and lines when resized.

## Remaining confirmations

The crosswalk follows the ten supplied Section 5.6 areas. Exact correspondence to the signed manuscript wording and final figure numbering needs author confirmation. Confirm ECR rounding and institutional grading-policy acceptance, regulatory templates and manual submission procedures. Production deployment is a separate decision.

## Generated files

The two main figures each have a Markdown description, editable diagrams.net source, SVG and print PNG. The supporting registers are [entities](DFD_EXTERNAL_ENTITIES.md), [stores](DFD_DATA_STORES.md), [flows](DFD_DATA_FLOW_DICTIONARY.md), [process specifications](DFD_PROCESS_SPECIFICATIONS.md) and this validation report. [Context figure and downloads](PROPOSED_SYSTEM_CONTEXT_DIAGRAM.md) · [Level 1 figure and downloads](PROPOSED_SYSTEM_LEVEL_1_DFD.md)

## Final manuscript module alignment

The ten DFD processes group the thirteen implementation modules by data movement. Each module below is implemented within the verified local scope except report generation, which partially matches the requested named report products.

| Implementation module | Principal processes | Evidence represented |
|---|---|---|
| User management and authentication | 1.0 | Accounts, workspaces, permission decisions and conditional OAuth exchange |
| Student profiling and enrollment | 2.0, 3.0 | Shared person, SHS profile and term enrollment |
| Academic class scheduling | 5.0 | Teacher, section and classroom bookings |
| Student attendance and academic grade management | 3.0, 9.0, 10.0 | Attendance, weighted evidence, independent review, released revisions and audit |
| Trainee profiling and driving course enrollment | 2.0, 4.0 | Trainee identity, course enrollment and eligibility |
| Instructor and vehicle management | 5.0 | Resource records and date-specific availability |
| Driving training scheduling and progress monitoring | 4.0, 5.0 | Bookings, verified attendance minutes, outcomes and staff-recorded LTMS status |
| Payment and balance management | 6.0 | Charges, receipt allocations, adjustments and balances |
| Document management | 7.0 | File contents and register metadata |
| Dashboard and analytics | 9.0 | Role-scoped summaries and indicators |
| Report generation | 9.0 | SF2, released grades, filtered driving reports and financial summaries; institutional format acceptance pending |
| Announcements and notifications | 8.0 | Audience selection, bulletins, notices and read status |
| Audit and accountability | 10.0 | Selected action history and authorized audit export |

[Technical implementation assessment](../final-verification/SYSTEM_IMPLEMENTATION_VERIFICATION.md) · [Figure identifier reference](DFD_DATA_FLOW_DICTIONARY.md#figure-reference-table)
