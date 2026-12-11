# Requirements traceability matrix

Working problem statements below derive from the requested targets. Reconcile wording with the signed institutional objectives. Numbers identify modules in the implementation register.

| Problem | Specific objective and acceptance criterion | Modules and source | Verification method and finding |
|---|---|---|---|
| Repeated enrollment entry | Complete enrollment in ≤5 minutes on average | 2, 5 · StudentController, CourseEnrollmentController, shared persons | Functional reuse passed. Time representative staff from intake of complete particulars through confirmed enrollment. Human mean pending. |
| Dispersed records | Retrieve requested record in ≤1 minute on average | 2, 5, 9 · RegistrarController, DocumentController | Record and requirement workflows tested. Randomized staff retrieval study pending. |
| Delayed balance lookup | Retrieve outstanding balance in ≤1 minute on average | 8, 10, 11 · PaymentLedger, ReportController::financial | Arithmetic tested. Observe staff locating and confirming a balance; human mean pending. |
| Double booking | Detect 100% of predefined conflicts | 3, 6, 7 · ScheduleController, TrainingSession, DrivingRecordsController | 7/7 overlapping submissions rejected and 7/7 adjacent controls accepted. |
| Uncertain hours and balances | Correct hours and balances for every predefined case | 5, 7, 8 · CourseEnrollment, TrainingSession, PaymentLedger | DrivingRecordsTest, PaymentLedgerTest and competing allocation tests passed with exact expected values. |
| Delayed reports | Each SF2-equivalent, TDC, PDC and consolidated financial output within 10 seconds | 4, 7, 8, 11 · AttendanceController::sf2, ReportController::training and ::financial | 12/12 fixture outputs under threshold. Financial measurement used all-department account balances. Confirm required layout and representative volumes. |
| Unauthorized access | Prevent 100% of predefined unauthorized attempts | 1, 4, 8, 9, 13 · Workspace, RoleMiddleware, controller ownership checks | CashierAccessTest predefined nine unauthorized roles × two payment operations: 18/18 forbidden. Other scope tests passed. Institution-wide matrix pending. |
| Untraceable changes | Audit every designated critical transaction | 1, 4, 6–9, 11, 13 · Audit, WeightedGradingController, Workspace, PostgreSQL triggers | Selected actions, exports, rollback and mutation rejection passed. Complete denominator requires an approved event list and an assertion per event. |
| User acceptance unknown | Respondent mean ≥4.00/5 | All modules · evaluation build and approved instrument | Not tested. Collect actual ratings, record sample size, scoring and missing-response handling. |
