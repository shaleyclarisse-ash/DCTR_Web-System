# Report generation verification

The catalog in [ReportController.php](../../app/Http/Controllers/ReportController.php) has seven report keys. Each supports HTML screen, browser-printable HTML and streamed CSV through show(). Printing to PDF is a browser option. The server does not offer a dedicated PDF writer on these routes.

| Requested output | Actual route or composition | Format and scope |
| --- | --- | --- |
| SHS Enrollment Report | /reports/enrollment; /reports/deped-review | Catalog formats. Department scope and optional term filter; the DepEd review variant includes LRN. Staff review extract. |
| SF2 Attendance Report | /attendance/sf2 | Selected class/month. Native XLSX or printable HTML from the workbook. Ordinary attendance overview has separate CSV and print output. Regulatory-oriented; official certification unverified. |
| Academic Grade Report | /reports/academic; /grading/report | First route shows historical quarterly grades and averages in catalog formats. Second is a registrar/student HTML view of released weighted term and final results. No dedicated weighted CSV/XLSX export found. |
| TDC Training Report | /reports/training?course_id=<TDC course ID> | Catalog formats. Filtered training progress, credited and remaining minutes and status. |
| PDC Training Report | /reports/training?course_id=<PDC course ID> | Same report with PDC course filter. These are internal extracts, not verified official forms. |
| Driving Certificate and LTMS Status Report | Certificate summary in /reports/training; /reports/lto-review separately | Training output includes certificates and manual LTMS encoding. LTO review export concerns enrollment, client ID and credited minutes. No standalone official certificate-status report established. |
| Outstanding Balance Report | /reports/financial | Catalog formats. Per-account outstanding and settled status, gross receipts, allocations, refunds, voids and credit. Includes settled accounts. |
| Consolidated Financial Report | Administrator’s /reports/financial and separate /reports/collections | Account report spans both departments. Date-filtered collections has a total and refunds. A single combined balances-and-collections statement was not found. Confirm the institution’s definition. |

Other outputs include the printable numbered receipt, cashier reconciliation views and filtered audit CSV. See [AttendanceController.php](../../app/Http/Controllers/AttendanceController.php), [Sf2Workbook.php](../../app/Support/Sf2Workbook.php), [WeightedGradingController.php](../../app/Http/Controllers/WeightedGradingController.php), [CashierController.php](../../app/Http/Controllers/CashierController.php), [AuditController.php](../../app/Http/Controllers/AuditController.php), [web.php](../../routes/web.php). SF2 workbook contents and access scope are tested in AttendanceAccessTest. DocumentationAlignmentTest checks collections printing and scoped review exports. Four actual generation paths were timed in [Performance results](PERFORMANCE_TEST_RESULTS.md). External DepEd/LTO submission remains manual.
