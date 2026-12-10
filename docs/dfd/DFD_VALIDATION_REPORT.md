# DFD validation and reviewer response

**Reviewer Comment [23].** Figures 1 and 2 provide a single-process context diagram and its Level 1 decomposition. They cover the ten module areas identified in the request for Section 5.6. The diagram set balances at the application boundary. Final comparison with the manuscript’s exact module headings requires the approved Section 5.6 text.

## External balancing matrix

Each row traces two context arrows independently. A Level 1 entry denotes only the named entity’s part of that process bundle. For example, the registrar’s L9o includes enrollment review files and attendance outputs. A teacher’s L9o includes the assigned class’s SF2. The [flow dictionary](DFD_DATA_FLOW_DICTIONARY.md) gives the contents for each intersection.

| External entity | Context input to 0 | Receiving Level 1 inputs | Context output from 0 | Producing Level 1 outputs |
| --- | --- | --- | --- | --- |
| E01 Public visitor | C01i · School or sign-in page request | L1i | C01o · School information and sign-in form | L1o |
| E02 Administrator | C02i · Access settings and operational instructions | L1i, L2i, L3i, L4i, L5i, L6i, L7i, L8i, L9i | C02o · Access decisions and operational results | L1o, L2o, L3o, L4o, L5o, L6o, L7o, L8o, L9o |
| E03 Registrar | C03i · Review decisions and report selections | L1i, L2i, L3i, L4i, L7i, L8i, L9i | C03o · Review queues and staff review exports | L1o, L2o, L3o, L4o, L7o, L8o, L9o |
| E04 SHS staff | C04i · SHS records and service requests | L1i, L2i, L3i, L5i, L7i, L8i, L9i | C04o · SHS rosters, timetables and reports | L1o, L2o, L3o, L5o, L7o, L8o, L9o |
| E05 SHS teacher | C05i · Class marks, grades and notice text | L1i, L3i, L5i, L8i, L9i | C05o · Class rosters, timetables and SF2 | L1o, L3o, L5o, L8o, L9o |
| E06 Driving school staff | C06i · Training records and manual LTMS status | L1i, L2i, L4i, L5i, L7i, L8i, L9i | C06o · Bookings, progress and certificate history | L1o, L2o, L4o, L5o, L7o, L8o, L9o |
| E07 Driving instructor | C07i · Session outcomes and portal selections | L1i, L4i, L5i, L8i | C07o · Assigned bookings and session history | L1o, L4o, L5o, L8o |
| E08 SHS student | C08i · Student portal selections | L1i, L3i, L5i, L6i, L8i | C08o · Own grades, timetable and payment history | L1o, L3o, L5o, L6o, L8o |
| E09 Driving trainee | C09i · Trainee portal selections | L1i, L4i, L5i, L6i, L8i | C09o · Own bookings, progress and payments | L1o, L4o, L5o, L6o, L8o |
| E10 Cashier | C10i · Charge, receipt and reconciliation data | L1i, L6i, L8i | C10o · Receipts, balances and reconciliation results | L1o, L6o, L8o |
| E11 Audit reviewer | C11i · Audit filters and export selection | L1i, L8i, L10i | C11o · Filtered audit history and CSV | L1o, L8o, L10o |
| E12 Google identity provider | C12i · OAuth response and provider identity | L1i | C12o · OAuth authorization and identity requests | L1o |

All 12 entities retain their input and output directions. The 24 context bundles decompose into 57 entity–process pairs, each with a defined input and output. The 15 H-flows connect processes within the boundary and therefore introduce no external endpoint.

## Section 5.6 module crosswalk

| Module area supplied for Chapter 5 | Level 1 process | Representative implementation |
| --- | --- | --- |
| Public information and account access | 1.0 Manage accounts and authorize access | [Auth](../../app/Http/Controllers/AuthController.php) · [GoogleAuth](../../app/Http/Controllers/GoogleAuthController.php) |
| Shared learner identity and registration | 2.0 Register learners and reconcile identities | [Student](../../app/Http/Controllers/StudentController.php) · [Trainee](../../app/Http/Controllers/TraineeController.php) |
| SHS enrollment and academic management | 3.0 Manage SHS enrollment and academic records | [AcademicTerm](../../app/Http/Controllers/AcademicTermController.php) · [Section](../../app/Http/Controllers/SectionController.php) |
| Driving training enrollment and management | 4.0 Manage driving enrollment and training outcomes | [Course](../../app/Http/Controllers/CourseController.php) · [CourseEnrollment](../../app/Http/Controllers/CourseEnrollmentController.php) |
| Scheduling and conflict detection | 5.0 Schedule classes and driving sessions | [Schedule](../../app/Http/Controllers/ScheduleController.php) · [TrainingSession](../../app/Http/Controllers/TrainingSessionController.php) |
| Payment and financial management | 6.0 Assess fees and reconcile payments | [Payment](../../app/Http/Controllers/PaymentController.php) · [Cashier](../../app/Http/Controllers/CashierController.php) |
| Document management | 7.0 Maintain documents and review requirements | [Document](../../app/Http/Controllers/DocumentController.php) · [Registrar](../../app/Http/Controllers/RegistrarController.php) |
| Announcements and notifications | 8.0 Publish announcements and deliver notices | [Announcement](../../app/Http/Controllers/AnnouncementController.php) · [LearnerNotice](../../app/Http/Controllers/LearnerNoticeController.php) |
| Report generation | 9.0 Generate reports and summaries | [Report](../../app/Http/Controllers/ReportController.php) · [Dashboard](../../app/Http/Controllers/DashboardController.php) |
| Audit and accountability | 10.0 Record and review audit history | [Audit](../../app/Http/Controllers/AuditController.php) |

## Validation results

| Check | Result and basis |
| --- | --- |
| Context conventions | Figure 1 contains one process numbered 0, the specified system name, 12 distinct external entities and labeled directional flows. Repeated endpoint symbols preserve entity identity. |
| Decomposition | Every process has a verb-based name and receives information that it transforms into an identifiable result. The diagram uses noun phrases for flows and stores. Figures 2b and 2c connect references to the same processes shown in 2a. |
| Boundary preservation | Both directions of each C-bundle trace to Level 1. Google sends identity information to 1.0 and receives authorization and identity requests. It has no relationship to the operational stores. |
| Store access | The diagram permits entity–process, process–process and process–store paths. Store-to-store and entity-to-store arrows are absent. Report generation reads operational records and sends export events to 10.0. Audit history is written through 10.0. |
| Schema coverage | Nine relational stores account for all 46 business tables in the local schema export. D8 separately accounts for document bytes. Four framework tables are excluded. Process specifications map each store arrow to its object or tables. |
| Authorization and ownership | The actor register uses all ten role keys. Role membership, active workspace, enabled permission and controller scope determine each exchange. Shared learner identity creates no automatic permission to see another department’s records. |
| Regulatory and payment boundaries | Review files go to staff. LTMS encoding status originates with staff. The code supplies no direct LIS, LTMS, TESDA or online-payment exchange. |
| Implemented grading | Recorded quarterly grades, their arithmetic average and grade-change auditing have code paths. Assessment weights and DepEd transmutation remain deferred. |

## Evidence limits and confirmations

| Issue | Finding and consequence for Chapter 5 |
| --- | --- |
| Manuscript correspondence | The repository contains a chapter-alignment checklist and Chapter 5 screens. The approved prose and final numbering of Section 5.6 were unavailable. The authors should reconcile its headings and figure numbers with the crosswalk before submission. |
| Code baseline and deployment | The figures describe repository commit `e623e20` and the fully migrated schema in the database documentation. The earlier read-only check of the configured Supabase database found nine December 10 migrations pending, including the access tables. This review used repository evidence only. A completed production rollout remains unverified. |
| PostgreSQL audit coverage | The access/audit migration installs six event-indexing triggers and two audit mutation guards on SQLite and MySQL/MariaDB. Its PostgreSQL branch omits them. Application-level audit writes remain implemented. Claims about trigger-backed financial, identity and certificate history or database-enforced immutability need deployment-specific verification. |
| Older checklist | Earlier checklist entries describe shared profiles, cross-department matching, certificate issuance, hour-based progress, identifier-bearing review exports and individual schedule notices as missing or incomplete. Current controllers, models and the observer implement these workflows. The trainee form also has a distinct student permit field. |
| Academic and reporting policy | Obtain the registrar’s approved grading policy or electronic class record before claiming weighted computation. Confirm current DepEd/LTO file templates, SF2 acceptance, signatories and the manual submission procedure. Generating a review file establishes neither agency acceptance nor transmission. |
| Driving records | Confirm current passing thresholds, retake and correction procedures, authorized certificate signatories, reissue rules and who records external LTMS encoding. A recorded certificate or encoding status is internal evidence of staff action. |
| Finance and accountability | Confirm allocation priorities, refund eligibility, permitted receipt corrections, approver appointments, audit retention and export custody. Production enforcement and the completeness of historical events require separate evidence. |

[Chapter-alignment checklist](../../documentation-alignment-checklist.md) · [Schema baseline](../../docs/database/DATABASE_SCHEMA.md) · [Documented business rules](../../docs/database/DATABASE_BUSINESS_RULES.md) · [Access and audit migration](../../database/migrations/2026_12_10_080000_create_access_and_audit_tables.php) · [Current routes](../../routes/web.php)

## Verification scope

The documentation check matched all 46 business table names against the schema-only SQL export and all ten role keys against the User model. It reconciled the 57 actor–process pairs in the flow dictionary with the specifications and both directions of the balancing matrix. Mermaid 11.12.0 rendered the context figure and all three Level 1 panels in Chromium. The figures use a white background and repeated endpoints to keep related labels together.

The review used route declarations, route grants, controller guards, model behavior, support classes, observers, migrations, the schema-only export and existing workflow tests as implementation evidence. The DFD describes logical movement of information. It establishes no test of a live deployment, actual staff practice, agency acceptance or institutional policy. All examples use field names or classes of data. [Access and audit test cases](../../tests/Feature/AccessAuditTest.php) · [Registrar workflows](../../tests/Feature/RegistrarWorkflowsTest.php) · [Scheduling cases](../../tests/Feature/SchedulingCalendarTest.php) · [Driving records](../../tests/Feature/DrivingRecordsTest.php) · [Ledger cases](../../tests/Feature/PaymentLedgerTest.php)

[Context diagram](PROPOSED_SYSTEM_CONTEXT_DIAGRAM.md) · [Level 1 DFD](PROPOSED_SYSTEM_LEVEL_1_DFD.md) · [Entity register](DFD_EXTERNAL_ENTITIES.md) · [Process specifications](DFD_PROCESS_SPECIFICATIONS.md) · [Store catalog](DFD_DATA_STORES.md) · [Flow dictionary](DFD_DATA_FLOW_DICTIONARY.md)
