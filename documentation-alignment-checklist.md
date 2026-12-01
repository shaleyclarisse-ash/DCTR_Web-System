# DCTR documentation and system alignment checklist

Use a test account and fictional records. Tick each box after you compare the result with the chapter or form named on that line. For a difference, record the screen, observed result, and wording or feature that needs updating.

**Evidence labels:** **In code** means the implementation is visible in this Laravel project. **Partial** identifies specific differences. **No implementation found** means the reviewed project did not show that feature. **Verify** requires a live demonstration, deployment record, or institutional reference. An empty box means your review is still open.

## Senior High School

- [ ] **In code · Ch 1, Ch 2 Sprint 4, Ch 4 Tables 4–5.** Add, view, edit, and search a test student. Check first, middle, and last names, 12-digit LRN, grade level, birthdate and calculated age, birthplace, gender, religion, contact number, learner classifications, and current and permanent addresses. Reopen the record and check the father’s name, mother’s maiden name, guardian’s name, contact, and address. Try deletion with an unused test record.
- [ ] **In code · Ch 2 Sprints 4–5, Ch 4 Table 6.** Enter the last grade and school year completed, track, and strand. Enroll the student in a section for a school year and semester. Search the enrollment list by LRN or section and confirm the assignment. Repeat the enrollment for the same term and check the duplicate warning.
- [ ] **Partial · Ch 4 Table 6, Appendix A-1.** Compare the enrollment date and learner’s signature on the paper form with the SHS enrollment screen. The screen captures school year and semester. A separately entered submission date and learner signature were not found.
- [ ] **In code · Ch 3 §3.3.1, Ch 4 Table 6.** Select submitted requirements such as SF 9, birth certificate, or applicable 4Ps/IP evidence. Upload a sample attachment to the student record and reopen it. Check the list of requirements separately from the attached files.
- [ ] **In code · Ch 1, Ch 2 Sprint 5, Appendix A-2.** Create a section and subject, assign a teacher and room, and schedule a class. Open the section timetable for that term. Verify the subject, teacher, room, day, and time against the class program.
- [ ] **In code · Ch 1 scope, Ch 4 §4.5.** Try three overlapping classes in the same term and day, changing only the **teacher**, **room**, or **section** being reused. Check that each conflict appears on creation and on editing, and that a back-to-back class can be saved.
- [ ] **In code · Ch 1, Ch 2 Sprint 5, Appendix A-3.** As the assigned teacher, mark an enrolled student’s attendance, save it, and reopen the month. Check the registrar’s verification view and the student’s own attendance page. Compare the printed/exported result with the school’s SF2 before claiming an exact form match.
- [ ] **Partial · Ch 1, Ch 2 Sprint 5, Ch 4 §4.2.** Enter quarterly subject grades and check the student portal and academic performance report. The system stores quarterly grades and calculates an average. Chapter 4 describes quizzes, activities, and exams in existing practice. Individual assessment entries and weighting need separate evidence if claimed as software features.

Code references: [student profiles](app/Http/Controllers/StudentController.php), [enrollments](app/Http/Controllers/EnrollmentController.php), [scheduling](app/Http/Controllers/ScheduleController.php), [attendance](app/Http/Controllers/AttendanceController.php), [grades](app/Http/Controllers/GradeController.php), [attachments](app/Http/Controllers/DocumentController.php).

## Driving School

- [ ] **In code · Ch 2 Sprint 6, Ch 4 Table 7.** Create, reopen, edit, and search a trainee. Check surname, first and middle names, middle initial, birth details, age, gender, marital status, mobile, email, address, education, Facebook name, emergency contact and number, and LTO Client ID. Search by surname or permit/license number. The trainee list’s search fields omit LTO Client ID.
- [ ] **In code · Ch 1, Ch 2 Sprint 6, Ch 4 Tables 7–8.** Register test enrollments for the Theoretical Driving Course (TDC) and Practical Driving Course (PDC). Check application date, course, training purpose, preferred day/date/time, weekdays or weekends, and transmission preference. Confirm the booked session separately from the request.
- [ ] **Partial · Ch 4 Table 8.** The paper dictionary lists a driver’s license number and student permit number separately. The electronic form uses one “Student permit / license number” field. Check whether staff need to retain both numbers for the same applicant.
- [ ] **In code · Ch 2 Sprint 7, Appendix A-14.** Add an instructor and vehicle. Book training with a date and start/end time, then compare the trainee, instructor, and assigned vehicle with the tutorial schedule.
- [ ] **In code · Ch 1 scope, Ch 4 §4.5.** Try three overlapping training bookings on the same date, reusing the **instructor**, **vehicle**, or **trainee** independently. Include a trainee enrolled in two courses. Confirm conflicting creates and edits are rejected.
- [ ] **In code · Ch 1, Ch 2 Sprint 7, Appendices A-7, A-12–13.** Open an assigned session as the instructor, record its outcome and score, then check the attendance overview and training report. Complete the required sessions and check the completed count, percentage, average score, and enrollment status.
- [ ] **Partial · Ch 3 §3.3.1, Appendices A-5–13.** Attach a fictional supporting document and compare the electronic records with the TDC answer sheet and TDC/PDC completion certificates. The system tracks session scores and completion. Dedicated answer-sheet scoring and certificate issuance were not found. Check whether staff handle those forms outside the app.
- [ ] **Verify · Ch 3 §3.3.1.** Compare the training hours credited on the institutional records with the on-screen start/end times and progress report. The report measures progress by completed sessions. Verify any claim that it totals credited training hours.

Code references: [trainees](app/Http/Controllers/TraineeController.php), [course registration](app/Http/Controllers/CourseEnrollmentController.php), [bookings](app/Http/Controllers/TrainingSessionController.php), [conflict and completion rules](app/Models/TrainingSession.php), [instructor workflow](app/Http/Controllers/PortalController.php).

## Shared records and cashiering

- [ ] **No implementation found · Ch 1 scope, Ch 2 Sprint 3.** Look up one fictional person enrolled in both departments. The project has separate student and trainee models. Check whether staff can update a single shared identity and see the change in both profiles. Shared payment screens alone do not establish this capability.
- [ ] **Partial · Ch 2 Sprint 3.** Try a repeated SHS LRN, a repeated SHS term enrollment, and a second ongoing enrollment in the same driving course. These have checks in code. A person-matching check across the two departments was not found.
- [ ] **In code · Ch 1, Ch 2 Sprint 3, Ch 4 Table 9.** Post a charge of 1,000 and a payment of 400 on a test account. Check that the balance is 600 on the account and financial report. Repeat in the other department and verify department classification and staff visibility.
- [ ] **Partial · Ch 3 §3.3.1, Ch 4 Table 9, Appendix A-15.** Print the receipt and check OR number, date, amount, remaining balance, and receiver. Compare it with the service invoice for service description, vehicle/package, total fee, and cashier’s signature. The receipt shows the receiver’s name. Vehicle/package and signature have no dedicated receipt fields.
- [ ] **In code · Payment management permissions (project clarification), Ch 1 financial objective.** Assign Cashier in Users and sign in. Open a student account and a trainee account, post a charge, record a payment, and print a receipt. Repeat as Admin. Check that Registrar, SHS Staff, and Driving School Staff cannot open the staff Payments screen or record a payment during enrollment.

Code references: [student model](app/Models/Student.php), [trainee model](app/Models/Trainee.php), [payments](app/Http/Controllers/PaymentController.php), [receipt layout](resources/views/payments/receipt.blade.php), [role assignments for each screen](routes/web.php).

## Reports, dashboards and notifications

- [ ] **In code · Ch 1, Ch 2 Sprint 8, Ch 5 §5.1.** As administrator, open the dashboard and compare both departments’ totals against test records. Check the charts for strand, grades, attendance, driving enrollment, session status, and collections. Repeat with a departmental account to verify its narrower view.
- [ ] **In code · Ch 1, Ch 2 Sprints 5 and 8.** Generate the enrollment, academic performance, training progress, balances, and collections reports. Match one known record to each report. Open its CSV and compare the headers and values with the screen.
- [ ] **Partial · Ch 1 scope and limitations, Ch 2 Sprint 8.** Compare exported headers with the specific DepEd and LTO templates staff use. The project generates general report and attendance CSVs. Dedicated agency layouts were not found. Check LRN and LTO Client ID explicitly because the combined enrollment export omits both.
- [ ] **Partial · Ch 1, Ch 2 Sprint 8, Ch 5 §5.1.** Publish an announcement, check its intended audience, and provoke a schedule conflict to see the booking warning. Change a valid schedule and check how the affected person learns about it. Announcements, upcoming sessions, and on-screen conflict warnings have code support. Automatic delivery of individual schedule-change reminders needs evidence.
- [ ] **Scope check · Ch 1 limitations.** Have staff demonstrate reviewing and manually submitting exports and recording a payment. Direct DepEd LIS/LTO LTMS submission, bank integration, and online payment processing are expressly outside the documented scope.

Code references: [report types and CSV columns](app/Http/Controllers/ReportController.php), [dashboard](resources/views/dashboard/staff.blade.php), [announcements](app/Http/Controllers/AnnouncementController.php), [availability warnings](resources/views/schedules/availability.blade.php).

## Accounts, architecture and supporting evidence

- [ ] **In code · Ch 1, Ch 2 Sprints 1–2, Ch 5 Table 10.** As administrator, create, edit, and deactivate a test account. Verify login, logout, password change, and rejection of an inactive login. Registration is staff-managed. Check the role-specific menus and dashboard on a phone-sized screen and desktop.
- [ ] **In code · Ch 1, Ch 2 architecture.** Compare access for administrator, registrar, SHS staff, teacher, driving staff, instructor, student, and trainee. Try opening a restricted module using another role and confirm the result. Check that students and trainees see their own records.
- [ ] **In code · Ch 2 architecture.** Trace a saved record from a Blade form through Laravel validation to a database table. The local configuration selects MySQL. Check the running deployment separately. Confirm password hashing, login session regeneration, and logout session invalidation.
- [ ] **Verify · Ch 4 §4.5.** Scheduling uses transactions and row locks. On a MySQL test system, have two staff submit overlapping bookings at the same time. Verify only one survives. Repeat for both departments.
- [ ] **Verify · Ch 2 architecture.** Obtain deployment evidence for HTTPS and secure session settings, an audit record showing who changed a record and when, and a dated backup with a successful test restore. General Laravel logging and timestamps alone do not demonstrate the documented controls.
- [ ] **Verify · Ch 2 Sprint 8.** Attach test results and the completed evaluation for the selected ISO/IEC 25010 characteristics. The repository contains attendance and scheduling feature tests. A completed quality evaluation requires its own records.
- [ ] **Verify · Ch 5 §§5.2–5.6.** Compare the users table’s ID, name, unique email, role, active flag, verification timestamp, password, remember token, and timestamps with the migrations. Then check the ER diagram and finish any table lists, screen, report, and module specifications represented only by headings in the draft.

Code references: [roles and password hashing](app/Models/User.php), [authentication](app/Http/Controllers/AuthController.php), [role middleware](app/Http/Middleware/RoleMiddleware.php), [schema migrations](database/migrations), [session settings](config/session.php), [feature tests](tests/Feature).

## Record a difference

| Chapter or form | Screen and role | Expected result | Observed result | Update needed |
|---|---|---|---|---|
| | | | | |
