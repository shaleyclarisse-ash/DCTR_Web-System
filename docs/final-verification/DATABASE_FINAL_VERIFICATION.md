# Database final verification

A fresh PostgreSQL 17.12 cluster listened only on loopback. The application applied its current migrations to an empty database. Catalog counts were taken after migration and synthetic testing. No aggregate discrepancy was found against the specified baseline.

| Baseline item | Expected | Observed | Verification |
| --- | --- | --- | --- |
| Applied migrations | 34 | 34 | Count of rows in migrations after successful Artisan run |
| Physical public tables | 60 | 60 | pg_class ordinary tables in public |
| Framework tables | 4 | 4 | cache, cache_locks, migrations and sessions exist |
| Business tables | 56 | 56 | 60 less the four framework tables |
| Business attributes | 496 | 496 | information_schema.columns excluding those four tables |
| Physical foreign keys | 102 | 102 | public namespace, pg_constraint type f |
| Primary / unique / check constraints | 60 / 37 / 3 | 60 / 37 / 3 | pg_constraint grouped by type |
| Application triggers / RLS-enabled tables | 10 / 60 | 10 / 60 | Non-internal triggers and relrowsecurity in public |

The historical-upgrade fixtures preserve role assignment, person/profile identity, enrollment, grade, receipt and document references. A unique person reference per departmental profile allows one student and one trainee to share a verified identity. Academic terms use a unique nullable generated active slot. Section, teacher, trainee, instructor and room overlaps are application-level interval checks inside transactions. Foreign keys alone cannot enforce an interval rule.

Driving progress uses verified actual minutes on completed, present sessions. Weighted grading stores versioned classifications, weights, transmutation thresholds, class books, activity maxima and raw scores. Release and correction append grade revisions. Legacy quarterly records retain their values. Ledger allocations use integer centavos and lock the account against competing payments. Role memberships and grants are distinct from database login privileges. Six insert triggers append selected audit events; two guard audit rows and two protect payments. Weighted decisions also write application audit events within their transaction.

Current tests exercised those controls. The earlier schema-only restore and detailed per-column inventory remain documented in [Database schema](../database/DATABASE_SCHEMA.md) and [PostgreSQL verification](../database/POSTGRESQL_17_VERIFICATION.md). This run verified aggregate catalog counts and behavior; it did not repeat the earlier export/restore comparison.
