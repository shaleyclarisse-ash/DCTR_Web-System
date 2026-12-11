# Performance test results

All 12 timed outputs completed within 10 seconds in the small synthetic fixture.

| Report and format | Trial 1 ms | Trial 2 ms | Trial 3 ms | Mean ms | Bytes per output |
|---|---:|---:|---:|---:|---:|
| SF2-equivalent class/month XLSX | 125.19 | 53.61 | 51.33 | 76.71 | 33,479 |
| TDC course-filtered progress CSV | 10.76 | 6.01 | 5.11 | 7.29 | 224 |
| PDC course-filtered progress CSV | 7.77 | 7.16 | 7.51 | 7.48 | 300 |
| Cross-department financial accounts CSV | 15.83 | 13.36 | 11.50 | 13.56 | 378 |

Windows, PHP 8.5.12 CLI and PostgreSQL 17.12 on loopback. One bootstrapped Laravel process used a synthetic administrator. The fixture had one student and enrollment, two trainees, three course enrollments, seven class schedules, seven training sessions, one charge and zero payments. SF2 used the first class in December 2026. Training selected the actual TDC or PDC course ID. Financial selected both departments.

Each trial measured hrtime(true) from controller invocation through complete response streaming into memory. All three trials, including the first, are shown. Outputs had nonzero length, and XLSX had a ZIP signature. The separate SF2 functional test verified workbook content. Measurements exclude login, middleware traversal, transport, browser rendering and deployment cold starts. They measure the implemented account report; an alternative consolidated financial statement requires separate acceptance.

Repeat at representative volume and concurrency over HTTP. Human enrollment, record retrieval and balance lookup require observed staff task times. The ≥4.00 respondent mean requires independent user evaluation. None of those human outcomes was measured.
