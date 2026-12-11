# Representative test cases

Results refer to this run of the repository tests under tests/Feature and the separate PostgreSQL race script.

| ID / module | Scenario and preconditions | Expected | Actual | Status and evidence |
|---|---|---|---|---|
| TC01 Access | Nine roles outside admin/cashier request the list and post a payment | Both operations forbidden per role | 18/18 forbidden | Pass · CashierAccessTest.php:45 |
| TC02 Identity | Verified student registers for TDC | Reuse person, retain distinct department profiles | Identity reuse and profile uniqueness assertions passed | Pass · PersonRegistrationTest |
| TC03 Scheduling | Two DB connections submit overlapping resource bookings | Reject second overlap, accept adjacent interval | Seven overlaps rejected, seven adjacent accepted | Pass · scripts/test-postgres-scheduling.php |
| TC04 Driving progress | Completed lesson, 45 actual minutes; verify twice | Zero credit before verification, then exactly 45 | 0 then 45 | Pass · DrivingRecordsTest.php:46 |
| TC05 Finance | Installments, credit, refund and void on a synthetic account | Balance, credit and refunds reconcile | Initial balance 0 and unapplied 2,075 centavos; tested refund left balance 20.00 and unapplied 0 | Pass · PaymentLedgerTest.php:38 |
| TC06 Concurrent payments | Competing receipts target one installment | One allocation succeeds | Worker outcomes and remaining balance matched | Pass · PaymentLedgerConcurrencyTest |
| TC07 Weighted grading | Three approved periods, then independently accepted correction | Retain revisions and release corrected final | Final 100 revised to 89; four term revisions and two finals | Pass · WeightedGradingTest.php:74 |
| TC08 Documents | Submit, replace and verify missing requirement | Preserve ownership and update review state | Replacement and verification assertions passed | Pass · RegistrarWorkflowsTest.php:47 |
| TC09 Audit | Update/delete audit row and roll back financial approval | Reject mutation; rolled-back event absent | Both guards and rollback assertions passed | Pass · AccessAuditTest |
| TC10 SF2 | Selected synthetic class/month | Workbook includes saved marks and working totals | Workbook content assertions passed | Pass · AttendanceAccessTest.php:201 |
| TC11 Dashboard | Admin selects academic year | Indicators reflect selected scope | Dashboard filter assertions passed | Pass · AttendanceAccessTest.php:115 |
| TC12 Notifications | Change schedule, then inspect assigned portals | Only entitled recipients receive notice | Scope and recipient assertions passed | Pass · DocumentationAlignmentTest.php:60 |
| TC13 Database security | Synthetic anon/authenticated roles read learner table | Permission denied | Denial and effective privilege assertions passed | Pass · PostgresSecurityTest |
| TC14 Staff workflow | Staff enrollment and record/balance retrieval | Means ≤5/1/1 minutes | No staff observations | Not Tested |
| TC15 User evaluation | Respondents score the system | Mean ≥4.00/5 | No respondent dataset | Not Tested |
