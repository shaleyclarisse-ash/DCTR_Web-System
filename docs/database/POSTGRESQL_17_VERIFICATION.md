# Step 18.4 PostgreSQL verification and historical migration rehearsal

## Decision and scope

PostgreSQL 17.12 passed the application test suite in a disposable loopback cluster with synthetic records. Supabase PostgreSQL remains a candidate. This exercise used a local database owner and synthetic client roles. It did not exercise a hosted pooler, PostgREST, managed backups, production role memberships or operational data. The application's active connection and manuscript were outside the test changes.

## Implementation

| File | Change |
| --- | --- |
| `database/migrations/2026_12_09_070000_secure_postgres_creation_defaults.php` | Revoke public-schema default table and sequence privileges for PUBLIC and the two client roles before the outstanding migrations run. Abort on conflicting global defaults. The change covers objects created by the migration role in this schema, including unrelated future objects. Confirm schema ownership before operational use. |
| `database/migrations/2026_12_10_010000_create_academic_terms.php` | Declare the unique generated active slot nullable during table creation. Inactive historical terms yield NULL during the backfill itself, before a later migration can repair the column. This migration was identified as pending on the inspected operational PostgreSQL database. |
| `database/migrations/2026_12_11_010000_protect_postgres_business_records.php` | Forward repair for existing academic term tables, nine PostgreSQL triggers, RLS for all 60 listed tables, and table and owned-sequence privilege revocations. Rollback requires a reviewed forward change. |
| `tests/Feature/AcademicTermMigrationTest.php` | Exercise a populated PostgreSQL upgrade, historical links and ambiguous enrollments in a scratch database. |
| `tests/Feature/AccessAuditTest.php` | Isolate rejected operations in nested transactions so PostgreSQL can continue checking the audit trail. |
| `tests/Feature/GradeApprovalConcurrencyTest.php`, `tests/Feature/PaymentLedgerConcurrencyTest.php` | Use portable scratch database identifiers and isolate worker connections. |
| `tests/Feature/PostgresSecurityTest.php` | Check RLS, enabled triggers, effective client table and sequence privileges, creation defaults, and direct client-role query denial. |
| `scripts/test-postgres.php` | Create a random, empty loopback database, simulate permissive client defaults, run PHPUnit and drop the database. A fresh database avoids stale PostgreSQL routines left by table-only resets. |

The three new guards reject payment deletion, audit row updates and audit row deletion. Six insert triggers record payment events, charge adjustments, shared-profile matches, driving assessments, driving certificates and certificate events. Audit insertion participates in the source transaction. The existing `protect_payment_or` trigger continues to protect issued receipt numbers. Triggers apply prospectively. Database owners and privileged administrators remain inside the trust boundary.

## Verified inventory

| Public-schema catalog item | Observed |
| --- | ---: |
| Migration ledger entries | 34 |
| Business tables / business columns | 56 / 496 |
| Framework tables | 4 (cache, cache_locks, migrations, sessions) |
| Tables with RLS enabled | 60 of 60 |
| Primary / foreign / unique / check constraints | 60 / 102 / 37 / 3 |
| Unvalidated constraints | 0 |
| Indexes / invalid or unready indexes | 120 / 0 |
| Sequences / sequences with ownership dependencies | 51 / 51 |
| User-defined row triggers | 10 |

The generated smallint `academic_terms.active_slot` yields 1 for active terms and NULL otherwise. Its unique constraint permits multiple inactive terms. Scores and activity maxima use numeric(10,2), released initial term grades and legacy grades use numeric(5,2), payments and charges use numeric(10,2), and cash variance uses numeric(14,2). Posted ledger allocations use integer centavos. Sequence ownership was verified in the catalog. Restoring explicit historical identifiers requires a separate sequence-position check on every imported table.

## Test evidence and reproduction

The final PostgreSQL run passed 71 tests and 1,155 assertions. SQLite passed 70 tests and 1,151 assertions, with the PostgreSQL-only security case skipped. The application cases covered shared identities, term and driving schedule conflicts, duration and verified attendance, receipt allocation, reversal and refund workflows, role switching, approval separation, audit rollback and weighted grading. Independent worker processes competed for the same installment and grade revision. These races verify the final balances and revision outcomes. Scheduling coverage exercises overlapping bookings through the application and does not establish concurrent booking serialization.

The PostgreSQL security run began with permissive per-schema defaults for simulated anon and authenticated clients. Catalog checks covered current tables, owned sequences and a newly created probe table and sequence. Direct learner queries under each client role failed with SQLSTATE 42501. Future migrations still need to enable RLS on new tables. The four historical upgrade fixtures for access, learner identities, the payment ledger and weighted grades explicitly use SQLite inside the suite. Full-history PostgreSQL import and current MySQL regression results remain separate verification items.

To reproduce, provision a disposable loopback PostgreSQL 17 cluster with a dedicated test administrator named `dctr_test` and NOLOGIN roles `anon` and `authenticated`. The test administrator must be able to create databases and assume both test roles. Supply its port and password through `DCTR_TEST_PG_PORT` and `DCTR_TEST_PG_PASSWORD` in the process environment. Run `php scripts/test-postgres.php` with uncached Laravel configuration. The test administrator is solely for this synthetic cluster. A role subject to RLS needs an independently verified deployment policy before use as the application's runtime identity.

## Data dictionary and ERD impact

Keep the 56 business entities and their relationships. Document PostgreSQL numeric types, sequence ownership, nullable generated active slot and its uniqueness rule in the physical dictionary. Record the ten trigger names and purposes, the append-only audit rules, RLS coverage and creator-specific default privileges in physical schema notes. Report PostgreSQL's 120 indexes separately from the MariaDB count because their indexing of referencing foreign-key columns differs. Review query plans for common joins at representative volume before final platform selection. No new relationship or business entity arose from this correction.

## Secure backup and historical rehearsal plan

1. Obtain written authorization from the institutional data owner for the source, date range, permitted fields, operators, environment, retention period and deletion procedure. Confirm the restore point objective, recovery time objective, maintenance window and rollback decision owner. Use synthetic data until separate approval covers historical records.
2. Inventory database versions, schemas, migration ledgers, character sets, time zones, roles, grants, triggers, sequences and external document storage. Agree on an immutable source cutoff or consistent snapshot. Record counts and control totals without names or identifiers in shared reports.
3. Have the authorized custodian take an engine-native consistent backup, including required routines, role definitions and a separate manifest for stored documents. Use an encrypted restricted destination and a separately managed key. Record backup time, SHA-256 checksum, access log and expiry. Test decryption and restoration into an isolated source-engine instance. Record restore time and checksum results.
4. Create a separate restricted PostgreSQL 17 rehearsal database. Disable outbound mail, notifications, scheduled workers and external application access. Load an approved minimum dataset through staging with explicit identifier, date, timezone, decimal and null mappings. Quarantine ambiguous learner matches, duplicate receipt numbers, orphan references and term collisions for accountable review.
5. Track whether staging represents historical source tables or the final schema. Apply outstanding migrations once to a matching historical baseline, or import mapped rows into the migrated target in dependency order. Account explicitly for audit events generated on import to avoid duplicating imported history. Keep the source snapshot read-only. Reset each owned sequence to the proper next value and test inserts on empty and populated tables.
6. Reconcile row counts, learner links, term assignments, duration totals, approved grade revisions, receipt numbers, payments, allocations, refunds and outstanding balances by period. Check every FK, unique rule, generated value and import exception. Exercise real deployment-role privileges, pooler transactions, backups and recovery. Record aggregate differences, timing and named reviewers in the restricted rehearsal log.
7. Rebuild the rehearsal target from the backup and repeat the comparison. Rehearse rollback to the pre-change snapshot, including document versions. Obtain registrar, driving office, cashier, academic head, privacy and IT sign-off on their controls. Destroy rehearsal copies and credentials on the approved schedule. Require a distinct operational migration approval after acceptance.
