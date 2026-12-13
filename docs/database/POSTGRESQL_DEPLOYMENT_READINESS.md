# PostgreSQL historical rehearsal and deployment readiness

## Decision

Retain Supabase PostgreSQL as the preferred candidate. Defer the authoritative platform designation until the deployment owner verifies the Production deployment and runtime access, and the institutional data owner accepts a restored-copy reconciliation. The environment tested here contains only synthetic records.

## Deployment evidence

| Item | Finding | Classification |
|---|---|---|
| Vercel Production database and revision | The checkout configures a PHP entry point and asset build. It contains no linked Vercel project metadata and the process has no Vercel token. Local HEAD is d0c12c69df7d57eec2669f10dc602502f4f5bf7f with uncommitted changes. Obtain the active Production alias deployment ID and its source SHA from the project owner. | Pending verification |
| Local database configuration | The local environment selects pgsql, a Supabase pooler hostname and port 5432, consistent with the shared session pooler. DB_URL is unset locally. | Passed for local configuration |
| Production pooler, TLS and credentials | Local sslmode=require requests encryption. Hostname and CA verification in Production have yet to be established. Verify the resolved driver, endpoint class, port, mode, trusted CA, verify-full hostname check and the negotiated TLS version using the actual deployment runtime. The HTTPS settings in public/index.php concern web traffic. | Pending verification |
| Runtime privileges | Confirm database role, membership, object ownership, effective DML/sequence grants, schema CREATE, BYPASSRLS and RLS policy coverage. Exercise allowed application operations and denied client access in an isolated role-equivalent environment. The local test administrator can bypass RLS. | Requires institutional confirmation |

Use sanitized deployment metadata and aggregate privilege results. Keep connection URLs, passwords, service keys and raw environment exports out of reports. [Supabase connection modes](https://supabase.com/docs/guides/database/connecting-to-postgres)

## Synthetic historical upgrades

AccessMigrationTest, PersonMigrationTest, PaymentLedgerMigrationTest and WeightedGradeMigrationTest now create a scratch database on the selected server engine. SQLite continues to use private in-memory databases. The connection helper removes the inherited Laravel connection name so model relationships use the scratch database. An initial run exposed that aliasing error in the weighted-grade fixture.

| Evidence | Historical preservation checked |
|---|---|
| Access migration | Existing account ID, password hash, inactive state, teacher link and exactly the original assignment. No invented prior audit events. |
| Person migration | Separate unconfirmed identities, explicitly linked profiles, legacy profile IDs and conflicting source values. Existing enrollments, receipt, document owner/path/original name and driving lesson interval survive identity normalization. Unknown uploader, attendance and score remain null. |
| Academic term migration | Conflicting enrollments require review. Historical grades, class schedules, attendance and payment-related records remain linked. Missing dates and unassigned term links stay unknown. |
| Financial migration | Existing receipt number and balance snapshot, posted amounts, voided totals, unapplied credit and historical charges reconcile without inferred allocations. |
| Weighted-grade migration | Period-four grade, student, enrollment and subject survive. No invented component scores, activities, revision or gradebook. |

These fixtures exercise specific upgrade boundaries. Operations on historical institutional records require a separately authorized restore and reconciliation.

## Concurrent scheduling

The standalone scripts/test-postgres-scheduling.php exercises the production save controllers on a freshly migrated synthetic dctr_inventory database using local dctr_test credentials. Launch with APP_ENV=testing and an explicit loopback test connection. The parent holds the first booking transaction open while a worker using its own Laravel connection submits the second. The parent observes its backend PID in pg_blocking_pids for the worker, commits, and checks the exact validation field. A subsequent adjacent booking must succeed.

| Competing submissions | Overlap | Adjacent |
|---|---|---|
| Distinct sections and rooms, same SHS teacher | Rejected | Accepted |
| Distinct teachers and sections, same SHS room | Rejected | Accepted |
| Distinct teachers and rooms, same SHS section | Rejected | Accepted |
| Different vehicles and learners, same driving instructor | Rejected | Accepted |
| Different instructors and learners, same vehicle | Rejected | Accepted |
| Different instructors and vehicles, same learner enrollment | Rejected | Accepted |
| SHS class followed by a TDC lecture in the same facility | Rejected | Accepted |

Classification: Passed on PostgreSQL 17.12 at its default transaction isolation. The shared-facility case exercised the SHS-first acquisition order. The test uses controllers directly and measures database contention independently of HTTP middleware. The SQLite and MySQL suites do not establish equivalent PostgreSQL lock behavior.

## Schema and manuscript impact

The public catalog contains 34 applied migrations, 60 tables, 511 physical columns, 60 primary keys, 102 foreign keys, 37 unique constraints, three check constraints, 120 indexes, 51 owned sequences and ten application triggers. All 60 tables have RLS enabled. The four framework tables account for 15 columns. The dictionary comparison matched all 496 documented business fields by table, name, MySQL type and nullability. The two engines matched on all 511 table-column pairs. Retain 56 business entities and 102 foreign-key relationships.

The companion POSTGRESQL_SCHEMA_COMPARISON.md enumerates each field, both types, both defaults or generation expressions and both nullability values. Its catalog lists record key membership, referential actions, indexes, checks, sequence names and triggers. Use the qualified names to update repeated attributes in every module ERD. Preserve relationship endpoints. Replace unsigned identifier and integer comments, tinyint Boolean representations, MySQL timestamp and time annotations, enum definitions, JSON physical types and auto-increment labels wherever indicated. Record the active-slot generation expression and the PostgreSQL checks on academic_terms.semester, academic_terms.status and rooms.status. Oracle MySQL supplies indexes for referencing FKs where needed. PostgreSQL deployments may need workload-specific indexes. PostgreSQL RLS, creator default privileges and sequence grants belong in the security and physical schema notes. Owners and privileged server roles remain within the trust boundary.

## Authorized procedure for a future historical rehearsal

**Approval boundary.** Obtain written data-owner authorization for the exact schemas, records, documents, named operators, restore location, retention and deletion date before collection. Agree on RPO, RTO, recovery owner and an application/document cutoff. Confirm the storage provider and Laravel default filesystem disk. Record the approved source and destination identifiers in a restricted manifest. Require separate approval for any operational migration or restore.

1. Provision encrypted restricted storage, a separately held key and an isolated PostgreSQL 17 destination. Disable external workers, notifications, webhooks and public access. Install compatible pg_dump, pg_dumpall, pg_restore and psql clients. Configure distinct libpq services named approved_source and isolated_restore with CA-verified connections and an ACL-restricted password file. Confirm server identity and version before any command. Inventory extensions, schema dependencies, role memberships, table/sequence grants, policies, default ACLs, ownership and the migration ledger. Verify the authorized backup role can see every approved row despite RLS. Fail closed on insufficient permissions.
2. Freeze related document changes at the cutoff or obtain versioned snapshots. Use a DBA-coordinated consistent read snapshot for counts and the dump. For an exported PostgreSQL snapshot, keep its exporting transaction open while collecting the baseline and supply its ID with pg_dump --snapshot. Record tool versions and times. The following templates cover the application public schema. Inventory other required schemas and large objects separately, and obtain scope approval before including them. Preserve the archive with owners and ACLs.

~~~sh
pg_dump --dbname="service=approved_source" --schema=public --format=custom --file=application.dump
pg_dumpall --database="service=approved_source" --roles-only --no-role-passwords --file=roles-review.sql
pg_restore --list application.dump > archive-contents.txt
~~~

3. Run in the restricted encrypted directory and check each exit status and warning. Where managed-role access limits pg_dumpall, capture permitted role memberships, attributes and grants with the provider administrator. Review role statements, extension dependencies and archive contents before restoring. Recreate only required mapped roles in the isolated environment with fresh credentials. Retain reviewed ownership, RLS and grants for verification. Keep managed roles as local stand-ins where necessary and record differences.
4. Compute SHA-256 checksums on the archive, manifest and document objects. Store a second encrypted copy, verify its checksum independently and test decryption. Have the custodian copy the approved version of every document from the actual storage backend. Record private mappings from database path to object version, byte length and checksum, including missing objects. Database backups contain storage metadata separately from file contents. [Supabase backup coverage](https://supabase.com/docs/guides/platform/backups)
5. Create an empty isolated target, install compatible extensions, and load the reviewed role mapping. Restore in one transaction and stop on errors. Verify again that isolated_restore identifies the empty rehearsal database. Keep a pre-migration clone after baseline acceptance.

~~~sh
pg_restore --dbname="service=isolated_restore" --single-transaction --exit-on-error application.dump
psql "service=isolated_restore" -X -v ON_ERROR_STOP=1 -c "SELECT migration,batch FROM public.migrations ORDER BY batch,id"
~~~

6. Compare the restored baseline against the source snapshot before applying any outstanding migrations. Check table counts, primary-key sets, deterministic keyed digests of approved fields, null counts, FK orphans, ownership, ACLs and document manifest completeness. Keep individual discrepancies inside the protected workspace. Inspect each owned sequence, including increment and is_called, against the maximum imported key, and exercise next-ID insertion in a disposable clone. Sequence increments survive transaction rollback. Correct discrepancies only on the isolated clone with reviewed table-specific values.
7. On the clone, pin the approved application SHA and explicitly bind Laravel to the isolated database. Inspect migrate:status, compare migration filenames and batches against source control, then apply only pending migrations. Never replay a full sequence over a populated schema. Reconcile student/trainee links, role assignments, enrollments and terms, grades by period, lesson durations and attendance, voided and gross receipts, allocations and balances in centavos, document references and object digests. Preserve nulls and flag conflicts for the registrar, academic head, driving office or cashier. Verify RLS as the mapped runtime and client roles, all trigger effects, FK actions, generated values and indexes.
8. Fail the rehearsal on unexplained differences, incomplete restore, privilege drift or an unattained recovery time. Retain the approved encrypted originals, quarantine the failed clone, recreate an empty target and repeat from the verified archive. Time a second restore including documents. Record responsible reviewers, exceptions, recovery time and sign-off. Revoke rehearsal credentials and expire all copies according to the signed retention plan. A future operational recovery needs its own authorization and cutoff for replay of changes after the backup. [PostgreSQL archive and restore scope](https://www.postgresql.org/docs/17/app-pgdump.html)

## Decision register

| Requirement | Classification |
|---|---|
| Synthetic PostgreSQL historical preservation and seven booking conflicts | Passed |
| Logical table, attribute and relationship inventory and physical change identification | Passed |
| Hosted production revision, platform, connection, TLS verification and role-equivalent runtime test | Pending verification |
| Data custody, document coverage, retention, RPO/RTO and accountable departmental sign-off | Requires institutional confirmation |
| Restore of authorized historical records with reconciliation | Pending verification |
| Operational migration and authoritative platform cutover | Requires operational migration approval |

## Cross-engine regression results

| Engine | Passed | Failed or errored | Skipped | Assertions | Classification |
|---|---:|---:|---:|---:|---|
| PostgreSQL 17.12 | 71 | 0 | 0 | 1,155 | Passed |
| MySQL 8.4.5 | 70 | 0 | 1 | 1,147 | Passed |
| SQLite in memory | 70 | 0 | 1 | 1,153 | Passed |

The skipped case checks PostgreSQL catalogs and Supabase-style roles. The seven PostgreSQL booking races ran separately from PHPUnit. MySQL used relaxed log flush settings in the disposable instance for the final run. Crash recovery and durable commit under power loss were outside this regression. Across the two server catalogs, all 97 ordered primary/unique key groups and all 102 FK column endpoints matched. All 511 corresponding columns matched on nullability. MySQL unsigned numeric ranges and collation semantics warrant review for imported data. PostgreSQL plain unique text keys can distinguish values that a case-insensitive MySQL collation treats as equal.
