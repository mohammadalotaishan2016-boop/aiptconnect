# L3a phase 1: isolated local tests (no Supabase, no Laravel, no production)

Runs the real migration, the SQL regression and the real admin API routes in an in-memory Postgres (PGlite).

```bash
mkdir -p /tmp/l3a && cd /tmp/l3a && npm init -y && npm install @electric-sql/pglite@0.2.17
cp <repo>/backend/supabase/tests/l3a-local/* .
# 1. Migration (applied twice: idempotent) + SQL regression (ends in ROLLBACK)
node run.cjs supabase-stub.sql <repo>/backend/supabase/migrations/202612120001_l3a_client_laravel_links.sql <repo>/backend/supabase/tests/client_laravel_links.sql
# 2. Admin API routes end to end (fake Supabase client runs each query as the caller's Postgres role; Laravel stubbed)
node api-test.cjs <repo>/frontend supabase-stub.sql <repo>/backend/supabase/migrations/202612120001_l3a_client_laravel_links.sql
# 3. Real laravelGet() with a mocked Laravel: 401/403 become 502, nothing secret is logged (no network)
node laravel-api-test.cjs <repo>/frontend
# 4. Phase 3 client route GET /api/client/laravel-projects: real route, real laravelGet() (signed query, D10),
#    mocked Laravel that verifies the RSA signature and X-QUERY-HASH like AuthenticateApiIntegration (no network)
node laravel-projects-test.cjs <repo>/frontend supabase-stub.sql <repo>/backend/supabase/migrations/202612120001_l3a_client_laravel_links.sql
```

The Laravel side (`source=client_projects`, query signing) has PHPUnit tests in `D:\AIPT\tests\Feature\ExternalClientProjectsTest.php`
(schema-only local `aipt_testing` database, rolled back after each test). Both sides assert the same canonical-query test vector.

`supabase-stub.sql` mirrors the real `audit_logs` (append-only trigger), `clients`, `profiles`, roles and Supabase default grants.
On a real Supabase branch, run only `../client_laravel_links.sql` (as the owner) after applying the migration.
