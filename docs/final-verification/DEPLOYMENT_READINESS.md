# Deployment readiness

| Component | Repository or isolated evidence | Outstanding confirmation |
|---|---|---|
| Stack | Laravel PHP application with Blade templates, Vite assets and working PostgreSQL PDO test connection | Production PHP build, extensions, database engine and deployed source SHA |
| Supabase | Prior sanitized configuration inspection found local pgsql, a Supabase pooler-style endpoint on 5432 and sslmode=require. Current tests explicitly used loopback. | Actual Production database, session/transaction pooling, trusted CA, hostname verification and runtime connection |
| Vercel | vercel.json selects the container preset. Dockerfile.vercel builds the assets and serves public/ with FrankenPHP. public/index.php supplies HTTPS context behind the proxy. | Active alias, successful image build, working application routes, public TLS and real database TLS |
| Environment | config/database.php reads DB_CONNECTION, DB_URL or component settings, SSL mode and prepare options. Review APP_KEY, APP_ENV, APP_DEBUG, OAuth callback and session/cache/storage configuration. | Verify resolved values privately. Keep credentials and raw connection strings out of evidence. |
| Privileges | All 60 public tables had RLS enabled; synthetic client-role denial passed. Application roles are separate from PostgreSQL grants. | Runtime membership, ownership, DML/sequence grants and BYPASSRLS |
| Files and recovery | Document bytes use the configured disk. A SQL archive recovers only metadata for files. | Durable hosted storage, object checksums, retention, restore point, recovery time and responsible custodian |
| Backup | [Rehearsal procedure](../database/POSTGRESQL_DEPLOYMENT_READINESS.md) covers encrypted archives, role review, document versions, sequence checks and reconciliation. Schema-only restoration was previously verified. | Separate authorization for historical data and a timed recovery rehearsal |

The verified scope is the local proposed application. No deployment or live database access was performed.
