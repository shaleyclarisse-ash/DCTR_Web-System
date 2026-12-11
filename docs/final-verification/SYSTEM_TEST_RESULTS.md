# System test results

**71 passed, 0 failed, 0 skipped; 1,155 assertions.** PHPUnit reported 23.628 seconds. The checkout was tested with PHP 8.5.12 CLI on Windows and PostgreSQL 17.12 on loopback. All records were synthetic.

| Execution | Result |
|---|---|
| php scripts/test-postgres.php | Full Unit and Feature suites passed, including historical upgrades, PostgreSQL client-role denial, financial and grade-release races. The runner allocated a random database with permissive initial client creation defaults and dropped it on exit. |
| php scripts/test-postgres-scheduling.php | Seven independent-connection races passed on a separately migrated local database. Each observed blocking, the expected conflict field, and success at the adjacent interval. |
| Timed report controller calls | 12 successful generations covering four products. See PERFORMANCE_TEST_RESULTS.md. |
| Catalog inventory | Current baseline counts matched DATABASE_FINAL_VERIFICATION.md. |

To repeat, provision a fresh local PostgreSQL 17 cluster with a dedicated dctr_test administrator and synthetic anon/authenticated roles, supply DCTR_TEST_PG_PORT and DCTR_TEST_PG_PASSWORD to the suite runner, and migrate a separate empty dctr_inventory database for the standalone scheduling script. Use uncached configuration, APP_ENV=testing and explicit loopback connection settings. The verification cluster was stopped after the measurements.

No automated failures remained. Finite test cases do not establish provider availability, production load capacity, real staff processing times or satisfaction scores.
