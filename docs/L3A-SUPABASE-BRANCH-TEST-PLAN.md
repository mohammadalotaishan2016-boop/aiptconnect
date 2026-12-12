# L3a Phase 1: Supabase branch test plan (PROPOSED, NOT EXECUTED)

**Status: PROPOSED, NOT EXECUTED.**

Prepared 2026-12-12 for commit `490e67e` on `task/l3a-phase1-laravel-links`.
Nothing in this document has been run. **Every command below is marked NOT EXECUTED** and needs the user's explicit
approval before it runs. This plan covers an isolated Supabase **development branch** only. Production and staging are out of scope.

**User decisions (2026-12-12):**
- Branch creation: **NOT YET APPROVED**. The user first reviews the cost estimate below.
- SQL execution method: **option A chosen** (Supabase Dashboard SQL Editor, branch selected). Execution itself is **NOT YET APPROVED**.
  Option B (Node `pg` runner) is kept only as a fallback note; it is not chosen.
- Evidence location: `docs/evidence/l3a-supabase-branch-test/` (one dated subfolder per run, e.g. `.../2026-12-12/`).

| Project | Reference | Rule |
|---|---|---|
| Production (parent of the branch) | `davupzevvsngppcrynoj` (aiptmonitoringdb, ap-southeast-2, Postgres 17.6) | **Never written.** Only read, with separate approval: its branch list and its migration history (step P1). |
| Staging | `ebaduymzezrmqlzmobkq` (aipt-passkey-dev) | **DO NOT WRITE.** Never opened. |
| Test target | `<BRANCH_REF>`: a new dashboard branch of `davupzevvsngppcrynoj` | The only database this plan writes to. |

## Cost estimate

| Item | Amount |
|---|---|
| Branch compute (default Micro) | **$0.01344 per hour** |
| Expected active work | about 1–2 hours (provisioning a few minutes, checks ~30–60 min, evidence and deletion) ≈ $0.03 |
| Budget (upper limit for this test) | up to 4 hours ≈ **$0.05** (4 × $0.01344 = $0.054) |
| If left running a full day (24 h) | ≈ $0.32 |
| If forgotten for a month (730 h) | ≈ $9.80 |
| Disk, egress, storage | Billed, but expected to be negligible for an empty branch (exact disk billing not stated). |

- Branches are **not covered by the Spend Cap**, and Compute Credits do **not** apply to Branching Compute.
- Billing rounding and whether billing stops at the exact moment of deletion are not stated. Assume a started hour may be billed in full,
  and that billing runs until the branch is deleted. **Delete the branch immediately after the evidence is saved.**
- Prerequisites:
  - Dashboard branching is **public alpha**. An Owner/Administrator of the organization must enable it once (feature preview
    "Branching via dashboard"); after that, Developers can create and delete preview branches.
  - The user confirms the organization's plan supports branching (the docs' billing example uses the Pro plan; supported plans are not stated).

## Answers to the user's questions (2026-12-12)

**a. How does the branch get the production schema without data?**
A dashboard (non-Git) branch reads production's own migration history (`supabase_migrations.schema_migrations`: version, name and the
SQL that ran) and replays each entry as a migration. It does not use the repo files. "Include data" stays **OFF**, so no production rows
or storage objects are copied. The empty-data check (section 2b) verifies this again.

**b. How do we verify the 113 repo migrations match production's history?**
The branch does not depend on the repo files, so a mismatch does not change what the branch contains. To know whether they match:
1. **Before branch creation (step P1, read-only on production, separate approval):** list production's history and compare it with
   `ls backend/supabase/migrations` (version = the file's timestamp prefix). See section 1, step P1.
2. **After creation (optional, read-only on both, separate approval for the production read):** run the same fingerprint queries F on
   the branch and on production. Any difference shows objects created outside the migration history.

```sql
-- F = the three 4e queries, plus these two. Read-only. NOT EXECUTED
select table_name, column_name, data_type, is_nullable, column_default
  from information_schema.columns where table_schema = 'public' order by 1, ordinal_position;
select c.oid::regclass as tbl, t.tgname, md5(pg_get_triggerdef(t.oid)) from pg_trigger t
  join pg_class c on c.oid = t.tgrelid join pg_namespace n on n.oid = c.relnamespace
 where not t.tgisinternal and n.nspname in ('public','auth') order by 1, 2;
```

**c. What if the branch is missing required objects?**
STOP. Do not patch the branch by hand. Record what is missing, delete the branch, and report. The user then chooses:
1. Add the missing objects to production's migration history properly (a separate, approved production-metadata task).
2. Apply only the missing prerequisite repo migrations to the branch. Weaker: it tests the repo, not production.
3. Build the branch schema from a read-only, schema-only dump of production.

Recommendation: (3) or (1). Never (2) silently.

**d. Can we test without applying all 113 repo migrations?**
Yes. With a dashboard branch the 113 repo files are never applied: Supabase replays production's history, and we apply only the one L3a
migration. Applying repo files would only happen in the fallback c(2). The PGlite local tests already ran with only the prerequisite
objects, but that does not prove compatibility with the real schema, which is the point of this branch test.

**e. Safeguards against touching production or staging:**
- **P1 pre-creation check** (read-only, separate approval): production **has** migration history. If it is empty, do **not** create the
  branch, because creation would write a schema-dump row into production's history.
- The branch is created only under project `davupzevvsngppcrynoj`. Staging `ebaduymzezrmqlzmobkq` is never opened.
- "Include data" **OFF**, so the branch has 0 users.
- Option A only: **no CLI at all** (the repo-root `supabase/` folder is linked to production).
- Before every SQL run: a screenshot or written record of the dashboard top bar showing the branch name, **not** `main / PRODUCTION`.
- A technical **guard** at the top of every write script, inside the same transaction. It aborts on any database that has data
  (production and staging have users), before anything is written. If a counted table does not exist, the guard errors, which also aborts.

```sql
-- Guard block G (paste-time only; repo files are not edited). NOT EXECUTED
do $$ begin
  if (select count(*) from auth.users) > 0
     or (select count(*) from public.profiles) > 0
     or (select count(*) from public.clients) > 0
  then raise exception 'STOP: not an empty branch'; end if;
end $$;
```

  Usage: `begin; <G>; <script>; commit;`. For the regression file, which has its own `BEGIN;` (line 4), paste G as the first statement
  right after that `BEGIN;`.
- Do not invoke the Edge Functions that Supabase copies onto the branch.
- Delete the branch right after the evidence is saved.

## 0. Files inspected

- `backend/supabase/migrations/202612120001_l3a_client_laravel_links.sql` (the migration under test; no top-level `BEGIN`/`COMMIT`)
- `backend/supabase/tests/client_laravel_links.sql` (transaction-only regression: `BEGIN;` on line 4, ends in `ROLLBACK`)
- `backend/supabase/tests/l3a-local/*` (PGlite harness, stub, API and laravel-api tests)
- Prerequisite migrations:
  - `202608140001` (`set_updated_at`, `audit_logs`)
  - `202608190001` (`clients`, status `Active`/`Inactive`)
  - `202608250006` (`client_memberships`)
  - `202608130001` (trigger `on_auth_user_created_profile` on `auth.users`)
  - `202611190003` (`profiles.status`)
  - `202611190007` (append-only `audit_logs`, errcode `28000`)
  - `202611200003` (`handle_new_user_profile`)
  - `202611200009` (`clients.country_id` nullable)
- `backend/supabase/config.toml`, `backend/supabase/seed.sql` (empty), the repo-root `supabase/` folder and its `.temp/` link files
- `ipt-connect-pack/docs/PROGRESS.md` ("Target confirmed"), `CLAUDE.md`
- Supabase documentation on dashboard branching and branch billing (see Sources)

## 1. Target requirements (branch identification)

**Step P1, before the branch exists (read-only on production, separate approval). NOT EXECUTED**
- Preferred: Dashboard -> project `davupzevvsngppcrynoj` -> Database -> Migrations (view only).
- Or, in the SQL editor with production selected, paste only this read-only query:

```sql
-- P1. Production, read-only. NOT EXECUTED
select count(*) as history_rows from supabase_migrations.schema_migrations;   -- must be > 0
select version, name from supabase_migrations.schema_migrations order by version;
```

- Compare the versions with `ls backend/supabase/migrations` (113 files; local, read-only). Record matches, extra and missing versions.
- **STOP, do not create the branch,** if `history_rows` is 0. If the history looks partial (the docs do not say how partial history is
  handled), stop and ask the user.

The test may start only when **all** of these are true and recorded:

1. P1 passed.
2. The user approved branch creation (with the cost estimate) and execution with option A.
3. The branch was created **from** `davupzevvsngppcrynoj` in the dashboard, with **"Include data" OFF**.
4. The branch's own project reference `<BRANCH_REF>` is known. It is **not** `davupzevvsngppcrynoj` and **not** `ebaduymzezrmqlzmobkq`.
5. The parent's branch list shows `<BRANCH_REF>` as a preview branch of `davupzevvsngppcrynoj` (not the default/main branch).
6. The dashboard top bar shows `ORGANIZATION / PROJECT / <branch name>`, not `main / PRODUCTION`.
7. The data check in section 2 passes: the branch holds no users.

**Do not trust names.** A branch called "l3a-test" proves nothing. Only the project reference, the parent, the top bar and the data check do.

## 2. Verify isolation (read-only, before any write)

**Safety finding:** the repo-root `supabase/` folder is **linked to production**: `supabase/.temp/project-ref` = `davupzevvsngppcrynoj`.
Any Supabase CLI command that uses the link would act on production. Rules:
- With option A, **no CLI command is run at all**.
- Do not change the link either; leave `supabase/.temp` as it is.

Checks (NOT EXECUTED):

```text
# 2a. Dashboard -> project aiptmonitoringdb -> Branches: confirm <BRANCH_REF>, its parent, and that it is not main. Read-only. NOT EXECUTED
#     Then switch to the branch and record the top bar (branch name, not "main / PRODUCTION").
# Fallback only (not chosen): GET https://api.supabase.com/v1/projects/davupzevvsngppcrynoj/branches  (token in shell, never printed)
```

```sql
-- 2b. Run ON THE BRANCH. Read-only. NOT EXECUTED
select current_database(), version();
select count(*) as auth_users from auth.users;          -- expect 0 ("Include data" OFF)
select count(*) as profiles   from public.profiles;     -- expect 0
select count(*) as clients    from public.clients;      -- expect 0
```

**STOP** if `auth_users`, `profiles` or `clients` is greater than 0, or if any reference does not match. Real data means the connection is not an empty branch.

## 3. Environment and connection (no secret values printed)

- **Chosen: option A.** The Supabase Dashboard SQL Editor with the **branch** selected in the branch switcher. It runs as `postgres`,
  needs no local secrets, no CLI, no `psql`, no Docker. Every write script starts with guard G (see answer e).
- Before each paste: check and record the top bar (branch name, not `main / PRODUCTION`).
- Do **not** reuse `frontend/.env.local`, which points at production.

Fallback only, **not chosen** (option B: Node `pg` runner from a scratch folder). It would need these shell-only variables, never in a repo file, never printed:

| Variable | Holds |
|---|---|
| `L3A_BRANCH_REF` | `<BRANCH_REF>` (not secret) |
| `L3A_BRANCH_DB_URL` | Postgres URL of the **branch** (secret) |

It would abort before connecting if `L3A_BRANCH_REF` is empty or equals `davupzevvsngppcrynoj` / `ebaduymzezrmqlzmobkq`, or if
`L3A_BRANCH_DB_URL` does not contain `L3A_BRANCH_REF` or contains either of those references. Guard G still applies.

## 4. Pre-test schema and migration status (read-only on the branch)

```sql
-- 4a. Migration history the branch was built with (should match production's list from P1). NOT EXECUTED
select version, name from supabase_migrations.schema_migrations order by version desc limit 30;

-- 4b. L3a objects must NOT exist yet (all columns null). If a helper already exists: STOP,
--     because "create or replace" would silently replace a function with other semantics. NOT EXECUTED
select to_regclass('public.client_laravel_links')                                   as links_table,
       to_regprocedure('public.is_active_administrator()')                          as fn_admin,
       to_regprocedure('public.is_active_staff()')                                  as fn_staff,
       to_regprocedure('public.current_client_tenant_id()')                         as fn_tenant,
       to_regprocedure('public.save_client_laravel_link(uuid,text,bigint,text)')    as fn_save,
       to_regprocedure('public.remove_client_laravel_link(uuid,text)')              as fn_remove;

-- 4c. Prerequisites the migration and regression depend on (each must return a row / true). NOT EXECUTED
select to_regprocedure('public.set_updated_at()') is not null                        as has_set_updated_at,
       to_regprocedure('auth.uid()') is not null                                     as has_auth_uid;
select column_name from information_schema.columns
 where table_schema = 'public' and table_name = 'audit_logs'
   and column_name in ('actor_id','entity_type','entity_id','action','before_data','after_data','tenant_id');   -- expect 7 rows
select tgname from pg_trigger where tgrelid = 'public.audit_logs'::regclass and not tgisinternal;               -- expect the append-only trigger
select pg_get_constraintdef(oid) from pg_constraint where conrelid = 'public.clients'::regclass and contype = 'c'
   and pg_get_constraintdef(oid) ilike '%status%';                                                              -- expect 'Active','Inactive'
select pg_get_constraintdef(oid) from pg_constraint where conrelid = 'public.client_memberships'::regclass and contype in ('c','u');
select pg_get_constraintdef(oid) from pg_constraint where conrelid = 'public.profiles'::regclass and contype = 'c'
   and pg_get_constraintdef(oid) ilike '%status%';                                                              -- 6 statuses
select is_nullable from information_schema.columns where table_schema='public' and table_name='clients' and column_name='country_id';  -- expect YES

-- 4d. Triggers the regression's inserts will fire (expect on_auth_user_created_profile on auth.users; updated_at triggers elsewhere). NOT EXECUTED
select tgrelid::regclass as tbl, tgname from pg_trigger
 where not tgisinternal and tgrelid in ('auth.users'::regclass, 'public.profiles'::regclass, 'public.clients'::regclass,
                                        'public.client_memberships'::regclass, 'public.audit_logs'::regclass)
 order by 1, 2;

-- 4e. "Before" snapshot for the preservation check in step 7e (save the output). NOT EXECUTED
select tablename, policyname, cmd, md5(coalesce(qual,'') || coalesce(with_check,'')) from pg_policies where schemaname = 'public' order by 1, 2;
select p.oid::regprocedure, md5(p.prosrc), p.prosecdef, p.proconfig from pg_proc p join pg_namespace n on n.oid = p.pronamespace
 where n.nspname = 'public' order by 1;
select table_name from information_schema.tables where table_schema = 'public' order by 1;
```

**STOP conditions:**
- 4b shows any existing object.
- Any 4c prerequisite is missing. Follow answer c (stop, record, delete the branch, report; the user chooses).
- 4d shows an unexpected trigger on `auth.users`. Review it first, because it runs during the regression.

## 5. Migration procedure (on the branch only, option A)

1. Run section 2 and section 4 again in the same session, confirm `<BRANCH_REF>` and record the top bar.
2. Apply `backend/supabase/migrations/202612120001_l3a_client_laravel_links.sql` **inside one transaction with guard G**, so a failure
   or a wrong database leaves nothing written:

```text
-- Option A (SQL editor, branch selected, top bar recorded). Paste:   NOT EXECUTED
begin;
<guard G>
<whole migration file>
commit;
```

3. Apply the same pasted text **a second time** to prove it can safely run twice. Expect no error.
4. The manual run does not add a row to `supabase_migrations.schema_migrations` on the branch. That is acceptable for a disposable branch.
   The production run will go through the normal versioned process, under separate approval.

No CLI, no `supabase db push`, and no other migration is applied.

## 6. SQL regression procedure

Run `backend/supabase/tests/client_laravel_links.sql` **as `postgres`** on the branch with option A. The file runs `BEGIN; … ROLLBACK;`
itself; at paste time, insert guard G as the first statement right after its `BEGIN;` (the repo file is not edited). NOT EXECUTED.

Expected output: the final row
`Passed: anon/client/sub_administrator/suspended denied, … deleted or Inactive company denied, Active company kept; … audit trail append-only`.
Any `FAIL …` exception, or `STOP: not an empty branch`, fails the run.

Then confirm nothing was left behind (NOT EXECUTED):

```sql
select (select count(*) from public.client_laravel_links)                                            as links,        -- expect 0
       (select count(*) from public.audit_logs where entity_type = 'client_laravel_link')            as audit_rows,   -- expect 0
       (select count(*) from auth.users where email like 'l3a-%@test.invalid')                        as test_users,   -- expect 0
       (select count(*) from public.clients where company_name like 'L3A %')                          as test_companies; -- expect 0
```

What the regression covers on the real schema:
- **anon:** no table read and no RPC.
- **Writes:** clients, sub_administrators and suspended administrators cannot write, directly or through the RPCs. Administrators cannot write directly; only the RPCs work.
- **Administrator RPCs:** create, no-op, change and remove.
- **Unique rules:** one live link per company per department; one company per Laravel client per department.
- **Validation:** bad department, id ≤ 0, blank name, unknown company and deleted company are refused.
- **Tenant isolation:** each client reads only its own company's links. Pending clients and suspended administrators see nothing.
- **Tenant from memberships only:**
  - Denied: no membership, two approved memberships, pending / suspended / rejected membership, deleted company, **Inactive company** (4v), and users who are suspended, deactivated, locked or deleted.
  - An approved membership beats a conflicting `profiles.client_id`.
  - One approved plus one pending membership uses the approved one.
  - Setting the company Inactive and back to Active (4w–4y) removes and restores access.
- **Audit:** exactly one append-only `audit_logs` row per change, with the correct actor, company and before/after data. The table owner cannot update or delete rows.

Real-schema differences that this run checks for the first time (they were stubbed in PGlite):
- The real `handle_new_user_profile` trigger creates each test profile as `pending` before the regression's `ON CONFLICT` upsert sets role and status.
- The real `profiles` table has the legacy `approval_status` / `account_status` columns.
- The branch runs Postgres 17 (PGlite was 16).
- The real Supabase role memberships allow `SET LOCAL ROLE anon/authenticated`.

## 7. RLS and tenant-isolation verification (catalog checks, read-only, after step 5)

```sql
-- 7a. RLS on, not forced; grants: authenticated SELECT only, service_role all, nothing for anon/public. NOT EXECUTED
select relrowsecurity, relforcerowsecurity from pg_class where oid = 'public.client_laravel_links'::regclass;          -- t, f
select grantee, string_agg(privilege_type, ',' order by privilege_type) from information_schema.role_table_grants
 where table_schema = 'public' and table_name = 'client_laravel_links' group by grantee;
-- 7b. Exactly two SELECT policies, no INSERT/UPDATE/DELETE policy. NOT EXECUTED
select policyname, cmd, roles, qual from pg_policies where tablename = 'client_laravel_links';
-- 7c. Functions: SECURITY DEFINER, search_path='' ; helpers STABLE; execute not granted to anon or public. NOT EXECUTED
select p.oid::regprocedure, p.prosecdef, p.provolatile, p.proconfig,
       has_function_privilege('anon', p.oid, 'execute') as anon_exec,
       has_function_privilege('authenticated', p.oid, 'execute') as auth_exec
  from pg_proc p where p.proname in ('is_active_administrator','is_active_staff','current_client_tenant_id',
                                     'save_client_laravel_link','remove_client_laravel_link');
-- 7d. Indexes: pkey + 2 partial unique (tenant_id, department) and (department, laravel_client_id) + (tenant_id, status), all "where deleted_at is null". NOT EXECUTED
select indexname, indexdef from pg_indexes where tablename = 'client_laravel_links' order by 1;
```

- **7e. Preservation:** repeat the 4e snapshot. Pass when the only differences are:
  - the new table `client_laravel_links`;
  - its 2 policies;
  - the 5 new functions.
  Every existing policy, function body and table must be unchanged. That covers projects, Requirements, notifications and auth.
- **7f. Advisors:** run the Supabase Security and Performance advisors for the branch (dashboard, read-only). Record any finding that names the new objects.
- **Scope note:** Requirements and Client Updates read from Laravel through Next.js routes. Supabase copies the active Edge Functions onto
  the branch, but this plan does **not** invoke them. The branch run therefore proves only that the database objects behind those features
  are unchanged. The application-level check happens in the later production go-live step.

## 8. Rollback procedure and limits

1. **Primary:** delete the branch immediately after evidence is saved (Dashboard -> Branches). This removes everything, including any audit
   rows, and stops billing. Confirm it no longer appears in the branch list.
2. **Inside the branch, only if needed before deletion** (option A, top bar recorded, NOT EXECUTED):

```sql
begin;
-- <guard G>
drop table if exists public.client_laravel_links;                         -- also drops its policies, indexes and trigger
drop function if exists public.save_client_laravel_link(uuid, text, bigint, text);
drop function if exists public.remove_client_laravel_link(uuid, text);
drop function if exists public.current_client_tenant_id();
drop function if exists public.is_active_staff();
drop function if exists public.is_active_administrator();
commit;
```

**Limits:**
- `audit_logs` is append-only, so audit rows written outside the regression's `ROLLBACK` cannot be removed. Only deleting the branch removes them.
- The regression itself leaves nothing, because it ends in `ROLLBACK`.
- This rollback is for the **branch only**. A production rollback is a separate, approved plan.

## 9. Pass / fail criteria

The branch test **passes** only if **all** of these hold:
- Sections 1–2: P1 passed, identity is confirmed, and the branch has no data.
- Section 4: no L3a object exists beforehand, all prerequisites are present, and there are no unexpected triggers.
- Section 5: the migration applies, and applies again, with no error.
- Section 6: the regression ends with the "Passed" row and leaves 0 rows behind.
- 7a–7d match exactly, and the 7e snapshot differs only by the new objects.
- 7f has no new High finding on the new objects.

Any single failure **fails** the test. The response is: stop, collect the evidence, and do not retry with changes before reporting.

## 10. Evidence to collect (no secrets)

- P1 output: production history row count, version list, and the comparison with the 113 repo files.
- The branch reference and parent from 2a (dashboard screenshot), the "Include data OFF" setting, and who created the branch and when.
- A top-bar screenshot or record before every SQL run.
- The output of 2b, 4a–4e, the two migration runs (with timings), the regression's final row and the residue counts, 7a–7f, and the 7e
  before/after diff. If run: the fingerprint F comparison.
- Branch deletion time (for the cost record).
- Save under `docs/evidence/l3a-supabase-branch-test/<YYYY-MM-DD>/` as plain text or images. Never include connection strings, keys,
  tokens or JWTs.
- Add a short result entry to the L3a task file and both PROGRESS files.

## 11. Risks, dependencies and open issues

| # | Risk / dependency | Mitigation |
|---|---|---|
| R1 | Repo-root `supabase/` is **linked to production** (`.temp/project-ref`). | Option A only: no CLI at all. Guard G in every write script. |
| R2 | Branching costs money, is **not covered by the Spend Cap**, and gets no compute credits. The plan must support branching. | See Cost estimate. The user confirms the plan, approves creation, and the branch is deleted right after the test. |
| R3 | The branch schema comes from **replaying production's migration history**, not from the repo files. Objects created in production outside that history (e.g. by hand, or dashboard-created custom roles) are missing on the branch. | 4c detects missing prerequisites; optional fingerprint F finds other gaps. If anything is missing: answer c (stop, delete, user chooses; recommend (3) or (1)). |
| R4 | Drift between the 113 repo migrations and production's `schema_migrations`. It does not change the branch, but matters for the later production run. | P1 comparison before creation (separate approval); 4a confirms the branch replayed the same list. |
| R5 | No `psql`, CLI or Docker on this PC. | Option A (dashboard SQL editor) chosen. Option B is a fallback note only. |
| R6 | Data readiness for **production** (not checked on the branch): every active client needs exactly one approved membership, or they will see no Laravel links. | A separate, approved read-only count on production before the production migration. |
| R7 | The Phase 1 API tests used a fake PostgREST in PGlite. Real PostgREST, JWTs and the `users` Edge Function approval flow are not exercised by this plan. | Optional later step: run the Next.js app locally against the branch with test users, under separate approval. |
| R8 | Lint is unavailable (no ESLint configuration). | Separate tech-debt task. It does not block this test. |
| R9 | Dashboard branching is **public alpha**: screens and behaviour may change. It must be enabled by an Owner/Administrator. | Re-read the Supabase docs on the day. Stop on any unexpected screen or prompt (e.g. data copy, or any action on main). |
| R10 | If production has **no migration history**, creating a branch dumps production's schema and **writes that dump as a row into production's history**. Partial-history behaviour is not documented. | P1 check before creation. Empty history: do not create. Partial-looking history: stop and ask. |
| R11 | Active Edge Functions are copied onto the branch. | Do not invoke them. They are removed with the branch. |

**Not in scope:** production or staging changes, Edge Function deploys, Laravel changes, Phase 2, decisions D7–D11.

## 12. Exact sequence (summary)

1. **P1 (separate approval):** read-only check of production's migration history and comparison with the 113 repo files. STOP if the history is empty (or looks partial: ask).
2. The user approves: branch creation (with the cost estimate), plan support confirmed, and execution with option A. Evidence location is decided.
3. An Owner/Administrator enables "Branching via dashboard" if it is not yet enabled.
4. Create the branch from `davupzevvsngppcrynoj` in the dashboard with **"Include data" OFF**. Record `<BRANCH_REF>` and the top bar.
5. Section 2: identity and empty-data checks. STOP on any mismatch.
6. Section 4: status, prerequisites, triggers, and the before-snapshot. STOP on any problem (answer c). Optional: fingerprint F vs production (separate approval).
7. Section 5: migration in one transaction with guard G, then again.
8. Section 6: regression (guard G after its `BEGIN;`) and residue check.
9. Section 7: catalog, preservation and advisor checks.
10. Section 10: save the evidence to `docs/evidence/l3a-supabase-branch-test/<YYYY-MM-DD>/`. Section 9: decide pass or fail.
11. Section 8: delete the branch immediately and confirm it is gone (billing stops only then).
12. Report to the user. A production migration needs its own approval and plan.

## Sources (read 2026-12-12)

- https://supabase.com/docs/guides/deployment/branching/dashboard
- https://supabase.com/blog/how-a-new-branch-gets-its-config-migrations-and-functions
- https://supabase.com/docs/guides/platform/manage-your-usage/branching
- https://supabase.com/docs/guides/troubleshooting/new-branch-doesnt-copy-database
