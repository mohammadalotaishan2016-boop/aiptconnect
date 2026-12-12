# Progress (update at the end of every session)

## Target confirmed
- **Supabase project:** `davupzevvsngppcrynoj` (name: aiptmonitoringdb, ap-southeast-2)
- Second project `ebaduymzezrmqlzmobkq` = aipt-passkey-dev (separate, not the target)
- Reference `zvfxbgfttujgpjhaenpv` in CLAUDE.md dashboard URL does not appear in CLI list — treat as stale

## Done
- T0 Part A: full database audit completed (read-only)
- T0 Part B decisions approved by user (2026-11-19) — see decisions below

## Approved decisions (T0 Part B)
1. **Roles (3):** administrator, client, sub_administrator. `user` → sub_administrator; `associate` → flag for review.
2. **Status model:** single `status` column; rejected → deactivated; locked_at IS NOT NULL → locked.
3. **client_memberships:** keep as separate internal concept (company_admin/manager/member/viewer).
4. **Tenants:** use existing `clients` table; no separate `tenants` table.
5. **fee_classifications:** EXISTS in live DB (created directly, no migration). Columns: id, description (varchar), color_indication (text), created_at, updated_at, deleted_at. RLS enabled with authenticated SELECT policy.

## Done (continued)
- T0 Part B: all 8 migrations written, login Edge Function updated, CLAUDE.md updated

### Migrations written (branch: task/t0b-database)
| File | Description |
|---|---|
| 202611190001_document_live_only_tables.sql | Documents 6 tables that existed in live DB without migration files |
| 202611190002_add_sub_administrator_role.sql | Adds sub_administrator role, fixes save_client_permissions |
| 202611190003_unify_user_status.sql | Single status column, backfill, trigger, max_devices, updated_at |
| 202611190004_add_standard_columns.sql | created_by, updated_by, updated_at on 10 tables |
| 202611190005_fix_rls_policies.sql | Three-role policies, status column, all silent-deny tables fixed |
| 202611190006_add_required_tables.sql | devices, unblock_requests, idempotency_keys |
| 202611190007_harden_audit_logs.sql | tenant_id, ip, user_agent, append-only trigger |
| 202611190008_add_expiry_cleanup.sql | pg_cron jobs for OTP, invitations, idempotency_keys |

### Application files changed
- backend/supabase/functions/login/index.ts — reads profiles.status (not approval_status/account_status/locked_at)
- CLAUDE.md — updated ROLES section to three roles

## Done (continued)
- All 8 T0B migrations applied to live project `davupzevvsngppcrynoj` (2026-11-19)
- pg_cron self-enabled in migration 8 (no manual dashboard step needed)
- `backend/.env` — added missing `SUPABASE_ANON_KEY` for target project

### Status backfill verified (post-migration)
| status | role | count |
|---|---|---|
| active | administrator | 1 |
| active | client | 2 |
| deactivated | administrator | 1 |
| deactivated | client | 4 |
| suspended | client | 1 |

### pg_cron jobs active
- `cleanup-expired-otp-challenges` — */15 * * * *
- `cleanup-stale-client-invitations` — 0 2 * * *
- `cleanup-expired-idempotency-keys` — 5 * * * *

## Done (continued)
- T1: app foundations initialized (2026-11-20)

### T1 changes
- **Login fix:** `.env.development.local` in both frontend and backend pointed to wrong project (`ebaduymzezrmqlzmobkq`); corrected to `davupzevvsngppcrynoj` — this was the source of "Unable to reach the project service" in local dev
- Packages added: `@mui/material`, `@mui/icons-material`, `@emotion/react`, `@emotion/styled`, `@tanstack/react-query`, `react-hook-form`, `@hookform/resolvers`, `zod`, `@supabase/ssr`; `xml-js` removed
- `src/lib/supabase/database.types.ts` — generated from live schema
- `src/lib/supabase/browser.ts` — typed with `Database` generic
- `src/lib/supabase/server.ts` — `createServerClient()` (cookie/anon) + `createAdminClient()` (service role)
- `src/lib/theme.ts` — single MUI theme (#17a2b8, Times New Roman, black/white)
- `src/components/Providers.tsx` — ThemeProvider + QueryClientProvider
- `app/layout.tsx` — wrapped with `<Providers>`
- `src/lib/api.ts` — `ApiResponse<T>`, `ok()`, `fail()`
- `src/lib/guards.ts` — `requireAuth`, `requireRole`, `requireActiveStatus`, `requireTenant`
- `src/lib/pagination.ts` — `paginationParams()`
- `src/lib/schemas/index.ts` — common Zod schemas
- `src/lib/auth/role-routing.ts` — removed old roles; reads `profiles.status` column
- `tsconfig.json` — `@/*` path alias added
- `app/error.tsx` + `app/global-error.tsx` — global error boundaries
- Deleted: `out.txt`, `body.txt`, `artifacts/`

## Done (continued)
- **T9a: Spreadsheet Pricing — Client-Type Group Selector** (branch: `task/t9a-spreadsheet-pricing`)
  - Group selector dropdown (Chinese / Non Chinese / Direct) to left of tab bar
  - 21 sheets total (7 base × 3 groups), each group independent data
  - Old 7-sheet workbooks auto-migrate to Chinese group on load
  - Missing group sheets auto-created (fill-missing pass in normalizeWorkbook)
  - Font color tool with visible swatch indicator
  - Add Sheet (＋) button per group
  - Formula engine expanded: MIN, MAX, COUNT, ABS, ROUND, INT, MOD, POWER, IF
  - Files: `frontend/app/spreadsheet/page.tsx`, `frontend/app/spreadsheet.css`
  - Task file: `docs/tasks/T9a-spreadsheet.md`

### T9a — Client-Type Groups

| Group | Sheets |
|---|---|
| Chinese | Trademark(Chinese), Patent(Chinese), Design(Chinese), Copyright(Chinese), Up to 3 classes(Chinese), Up to 5 classes(Chinese), Multi-classes(Chinese) |
| Non Chinese | Trademark(Non Chinese), Patent(Non Chinese), Design(Non Chinese), Copyright(Non Chinese), Up to 3 classes(Non Chinese), Up to 5 classes(Non Chinese), Multi-classes(Non Chinese) |
| Direct | Trademark(Direct), Patent(Direct), Design(Direct), Copyright(Direct), Up to 3 classes(Direct), Up to 5 classes(Direct), Multi-classes(Direct) |

## T3 update — Client Type auto-fill on registration
- T3 task updated: registration form auto-fills **client_type** based on country selection
- Chinese countries: CN, HK, MO, TW → **Chinese**
- All other countries → **Non Chinese**
- **Direct** only available when administrator creates/edits a user (not self-registration)
- `client_type` stored on user profile, links to fee workbook pricing group (T9a)
- Task file: `docs/tasks/T3-register.md`

## T12a — Client Dashboard: Fix Errors, Update Boxes, Header Customer Service (2026-11-24)

### Root cause of "Unable to reach the project service (Failed to fetch)"
`page.tsx` fired 12+ simultaneous HTTP requests on load (auth + 8 card updates + tutorials + settings).
Browser connection limit (~6) caused queued requests to timeout/fail at `browser.ts:119`.

### Fix
- Deferred `loadCardUpdates` by 3s so essential calls finish first
- Safe `.json().catch(() => ({}))` on all response parses
- Cached `accessState` in sessionStorage — no blocking "Checking..." screen
- Removed `customer-service` box, added `doa` box (8 total)
- Added Customer Service button in header (beside language selector)
- Created DOA placeholder page

### Files changed
- `frontend/app/client-dashboard/page.tsx`
- `frontend/src/components/ClientShell.tsx`
- `frontend/app/client-home.css`
- `frontend/app/client-dashboard/doa/page.tsx` (NEW)

## T13a — POA Translation 502 Fix (2026-11-25)

### Root cause
LibreTranslate returned proper nouns and addresses unchanged as English text. Google Translate fallback was not configured. Both providers returned `null` → HTTP 502.

### Fix
Added carrier-sentence retry in `translateWithLibre()`: if direct translation returns mostly-Latin text, retries with `"I work at {name}"` or `"I live at {address}"` to give the model sentence context, then strips the Arabic carrier prefix. Replaced strict `/[A-Za-z]/` quality gate with proportional `isMostlyLatin()` (>40% Latin = reject).

### Results (dev)
- Applicant Name: 200 in ~7s (carrier retry)
- Applicant Address: 200 in ~1.5s (carrier retry)
- GPOA Simply Signed: title centered ✓
- GPOA Apostille: Arabic justified ✓
- Build: passed
- No new dependencies, no database changes

### Files changed
- `frontend/app/api/poa/translate/route.ts` — carrier-sentence retry + `isMostlyLatin()` quality gate

### Production status
- Not deployed. Requires SSH tunnel to EC2 LibreTranslate for local dev.
- No Google API key configured or required for development.

## T14a — External Data Integration (Laravel → Next.js via Supabase Edge Function) (2026-11-28)

### Summary
Built full pipeline to fetch ALL Laravel MySQL data (except HR) and display in admin dashboard dropdown page. Uses existing RSA-SHA256 signed API flow: Frontend → Edge Function (signs request) → Laravel middleware (verifies) → MySQL → JSON.

### What was done
- **Laravel**: Created `ExternalDataController.php` with 34 data sources, 3 endpoints (`/data`, `/sources`, `/clients`), added external route group in `api.php`
- **Edge Function**: Updated `aipt-external-clients/index.ts` to pass `?source=` param, sign `/api/external/data` path
- **Frontend**: Created `external-clients/page.tsx` with 31 dropdown sources, dynamic columns, search, pagination, skeleton loading
- **Sidebar**: Added "External Data" dropdown with auto-open logic in `AdminSidebar.tsx`
- 3 sources removed from frontend per user request: `audit_logs`, `users`, `system_updates` (still available in backend)

### Deployment
- Supabase Edge Function: deployed to `davupzevvsngppcrynoj`
- Frontend: built successfully, needs manual Amplify upload
- Laravel: `ExternalDataController.php` + `api.php` need manual upload to server

### Files changed
- `AIPT-laravel11/app/Http/Controllers/ExternalDataController.php` (new)
- `AIPT-laravel11/routes/api.php` (modified)
- `supabase/functions/aipt-external-clients/index.ts` (modified)
- `frontend/app/admin/external-clients/page.tsx` (new)
- `frontend/src/components/AdminSidebar.tsx` (modified)
- `frontend/src/components/AdminAppShell.tsx` (modified)
- Task file: `docs/tasks/T14a-external.md`

## L1a-online — Laravel production API validation + RSA key rotation (2026-12-09)
- Report: `docs/tasks/L1a-laravelonline-integration.md`.
- Root cause of production `401 Invalid signature.`: key-pair mismatch. The production API key (row `partner`, public fp `3becb62d…`) does not pair with the key in `.env.local` (fp `70892fce…`). No code bug.
- New RSA 2048 pair (fp `1f6f9044…`), stored outside the repo in `C:\Users\engli\.aipt-keys\`. Local row `api_integrations` id=4 added. `.env.local` switched to it. All 6 local auth tests pass, and Next.js `laravelGet` returns 200.
- Production: nothing changed. Waiting for a decision: Option A (add a new row, recommended) or B (replace the `partner` public key).
- Open: `/clients` labels trademark clients "Accounting" and omits `acc_clients` (not changed).
- Round 2 (read-only): production TLS valid until 2027-02-16. Route exists: unsigned request returns 401 `API key is required.`. Production DB and Amplify env values are BLOCKED (no access from this machine). Production API key generated (not used yet). INSERT for `Next.js Production` prepared.
- Decision (user, 2026-12-09): **approved** Part B (add the `Next.js Production` row). A filled SQL file was prepared outside the repo: `C:\Users\engli\.aipt-keys\B2-insert-nextjs-production.sql`; its self-check hashes match. The DBA must run it; there is no production DB access here. Signed GET before the insert: 401 `Invalid API key.` (row not there yet). Amplify variables and deploy: **not approved yet**.
- The v1 API key was exposed in chat. **v2 SQL** was prepared and verified locally: `C:\Users\engli\.aipt-keys\B2-insert-nextjs-production-v2.sql` (`api_key_hash16 987c1842a6540659`). The user **approved** sending v2 to the DBA (2026-12-09). Production: **BLOCKED** until the DBA confirms the commit and both query outputs are provided.
- Local end-to-end validation (section L of the L1a doc): 22 checks VERIFIED, 1 FAILED. The failure is the missing "Trademark" label (M1, Laravel `clients()` mapping). Page, search, sort, 5 sources, error + Retry, empty state, 401/redirect, and no secrets in the browser or logs are all verified. Auth was stubbed locally; real local Laravel was used. No code changed.
- Decision (user, 2026-12-10): fix M1 in Laravel `clients()`, local first. **Done locally**: `D:\AIPT` branch `task/l1a-m1-clients-departments`, commit `984d47532` (not pushed). `/clients` now returns 80 groups with Trademark, Litigation, Patent, and Accounting; ids match their source tables; UI check 24 of 24 VERIFIED.
- Decisions (user, 2026-12-10):
  - **M2:** duplicate = same normalized name more than once within ONE department; different departments are not duplicates; all records stay visible.
  - **O1:** show cached rows with a small loading bar on source switch; keep cached rows on error with Retry; skeletons only with no cache.
- **Done locally, NOT committed** (L1a doc section L6):
  - Laravel `clients()` grouping on branch `task/l1a-m2-duplicate-per-department`.
  - `frontend/app/admin/external-clients/page.tsx` now uses React Query, on branch `task/l1a-m2-o1-external-data`.
  - Tests: logic check 5 of 5, signed GET 200 with 80 groups, `tsc` clean, UI check 31 of 31 VERIFIED. ESLint was not run (no config in the repo).
- Open:
  - Commit approval for both branches.
  - Production upload of M1/M2 (separate approval).
  - Production key setup still BLOCKED on the DBA.
- DBA check (2026-12-10, from a phpMyAdmin screenshot of `secure344.inmotionhosting.com` → `aipter5_v2_apiterp.api_integrations`):
  - **Part B not done**: there is no `Next.js Production` row.
  - The 3 rows (ids 1, 3, 4) match the LOCAL `api_integrations` exactly: same names, same key prefixes, and timestamps exactly 2 h earlier (time zone).
  - The Browse tab (`SELECT *`) was used, which the handoff said not to do. About 50 of the 64 characters of each API key are visible. Every request also needs the RSA private key, so the risk is low; rotation stays in plan step 7.
- Signed GETs to `https://aipterp.com/api/external/clients` (2026-12-10, user approved "proceed ... check"):
  - v2 production key: **401** `Invalid API key.`
  - v1 key: **401** `Invalid API key.`
  - Local id-4 key (`94e7abed…`): **200**, 1753 groups.
  - Conclusion: the screenshot shows the LIVE database. The local `api_integrations` rows (incl. `Postman Local` and `Next.js local`) were copied to live; the live client data is real (1753 groups vs 80 locally). The `Next.js Production` row was never added.
- The v2 key was printed in a tool output in this session, so it is treated as exposed. **v3** was created (user approved): `C:\Users\engli\.aipt-keys\B2-insert-nextjs-production-v3.sql`, `api_key_hash16 b5a46a19aa60fb10`, same public key (`9496e6e3…`).
- `api_integrations` is **MyISAM** (no transactions). The old "run `COMMIT;` on its own" step was wrong; the handoff B2 is fixed to a single run with no transaction.
- A local dry-run of v3 inserted a row (MyISAM ignored the ROLLBACK). That row (id 5) was deleted right away; local is back to ids 1, 3 and 4.
- Verification (2026-12-10 10:57 UTC): v3 signed GET to `aipterp.com` returned **401** `Invalid API key.` So the live DB has **no active row** with the v3 key (`b5a46a19…`).
  - The Part A1 hash query has not been run on live; there is no DB access here.
  - Disable-SQL (ids 3, 4), Amplify, and deploy are **not started**: they wait until v3 works.
- Auth investigation (2026-12-10 11:00 UTC, read-only; details in the handoff doc's "VERIFICATION LOG"):
  - `aipterp.com` and `secure344` are the same InMotion server (`amsngx344`).
  - Live middleware matches `AuthenticateApiIntegration.php`.
  - **RSA signing VERIFIED**: row-4 key gives 200; a bad signature gives `Invalid signature.`; an old timestamp gives `Request expired.`
  - v3 fails at the key lookup with both a valid and a random signature. So the DB the live app reads has **no active row with the v3 key**.
  - Local key material is consistent: private key → public `9496e6e3…`, the same as the v3 SQL and row 4; v3 hash16 `b5a46a19aa60fb10`.
- **Blocker:** a read-only SQL check on live (V1–V4 in the handoff doc). There is no DB access here.
  - Probe D (row 4, 11:00:29 UTC) lets that check prove which database the live app uses, through row 4's `last_used_at`.
  - Not authorized: any INSERT/UPDATE/DELETE on live, Amplify changes, deploy, new keys.
- Open, needs the user's decision:
  - Send v3 to the DBA.
  - Deactivate `Postman Local` (id 3, old exposed pair) on live.
  - Decide whether `Next.js local` (id 4) should stay on live.

## L3a: Your Work · Laravel projects (2026-12-12)
- Phase 1 (admin-confirmed `client_laravel_links`, membership-only tenant) committed as `31174e3` on `task/l3a-phase1-laravel-links`. Not applied to any Supabase project, not pushed.
- Review: tests still pass (SQL regression, API 38/38, tsc 0). Bugs B1 (Inactive company still gets access), B2 (admin panel uses `profiles.client_id` to pick the company), B3 (Laravel 401/403 passed to the browser). Fixes proposed, not applied.
- B1–B3 fixed and tested locally (SQL regression passes, API 58/58, laravel-api 17/17, tsc 0, mutations caught). **Not committed.**
- QA review of B1–B3 passed (2026-12-12): no High/Medium defects, no tenant-isolation defect; QA re-run matches (SQL passes, API 58/58, laravel-api 17/17, tsc 0). Lint not run (no ESLint config). Still **not committed**, no Supabase branch run. Open decisions: 409 for non-active client users on the tenant route; ESLint setup as a separate task. See section 11.2.
- Phase 2 investigation done (read-only). Phase 2 and 3 not started. Decisions D7–D11 open. See `docs/tasks/L3a-integration-yourwork.md` sections 11–14.
- Inactive-client correction (2026-12-12, user decision YES on QA open item 2): `GET /api/admin/users/[id]/tenant` now needs `profiles.status = 'active'` and an `Active`, not-deleted company; otherwise 409 "Fix this user's company membership first." (Inactive company was 200 before; panel "Inactive" note removed). Tests: API 66/66 (was 58), SQL regression passes, laravel-api 17/17, `npx tsc --noEmit` 0 errors, mutations caught. Lint still unavailable (no ESLint config). See section 11.3.
- QA status final: passed. B1–B3, the correction and docs **committed locally (not pushed)** on `task/l3a-phase1-laravel-links` (`fix(l3a): enforce active client checks and harden Laravel links`). Nothing pushed, merged, deployed or applied to Supabase or production Laravel.

## Next
- **L3a** (each step needs separate approval): run the migration and `client_laravel_links.sql` on an isolated Supabase branch; then Phase 2 decisions D7–D11 (Laravel `client_projects`, local only)
- **Tech debt (separate task, not L3a)**: ESLint setup (`npm run lint` unavailable, no ESLint config)
- **L1a-online**: approve production key registration (A or B), then one signed GET to `aipterp.com`
- **T12a deploy**: needs `doa` edge function when feature is built out
- **T11a deploy**: Apply migration, deploy quotations Edge Function, run initial materialization
- T2a: Login page (status check, 5-attempt lockout, friendly error messages)
- T3: Registration with client_type auto-fill (Chinese / Non Chinese by country)
- Future: drop legacy `approval_status`, `account_status` columns from profiles once all app code reads `profiles.status`
- Future: update `client-updates` edge function to use unified `status` column (currently checks legacy `approval_status`/`account_status`)
- Run Supabase security and performance advisors

## Open questions / decisions
- associate role flagged rows: 0 live records; audit_logs entry written if any appear in future
- T3 client_type: needs `client_type` column added to `profiles` table (migration required when T3 starts)
- T10a: max_devices=2 uses hard deny (no approval flow) — confirm this is intended or should also use approval
