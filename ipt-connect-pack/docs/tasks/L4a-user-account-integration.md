# L4a: Laravel Client Portal login + company name in the client Welcome

Status: spec validated against the repo (2026-12-16). Not approved. No code written for L4a.
Proposed branch: `task/l4a-user-account-integration`
Prior history: this file was empty before this update. Related work and decisions are in
`d:\aiptconnect\docs\PROGRESS.md`, section "Laravel client login -> AIPTConnect (2026-12-16)".

## 1. Objective
Clients sign in on `/login` with their Laravel Client Portal credentials (verified by Laravel
`ExternalDataController`), land on `/client-dashboard`, and the Welcome section shows the company
name from their own Laravel `portal_clients` record (e.g. "Welcome, ABC CORPORATION!").

## 2. Scope
1. Confirm the existing Laravel login bridge (already built, see section 4) meets this spec; close gaps only.
2. Show `portal_clients.company_name` in the client Welcome header, read server-side for the signed-in client only.
3. Run the end-to-end tests in section 7 that are still open.

## 3. Out of scope / restrictions (from the user's spec, section 6)
- Do not redesign the login page or change its layout, styling, colors, or components.
- Do not remove existing sign-in methods. Do not change administrator login.
- Do not change existing client dashboard features (other than the Welcome name source).
- Do not modify unrelated Laravel controllers, migrations, or tables. Do not change existing API integrations.
- Do not modify production configuration. Do not deploy without explicit approval.
- No second auth system: Supabase Auth + `public.profiles` stays the only session (CLAUDE.md).
- No new tables, columns, roles, or statuses.

## 4. Findings from validation

### 4.1 Laravel (separate repo, NOT in d:\aiptconnect)
- Laravel repo: `D:\AIPT`.
- Controller: `D:\AIPT\app\Http\Controllers\ExternalDataController.php`.
- Migration: `D:\AIPT\Modules\ClientPortal\Database\Migrations\2025_11_02_000001_create_portal_clients_table.php`
  (in the ClientPortal module, not `database/migrations`).
- `portal_clients` credential fields: `email` (unique), `username` (unique), `password` (bcrypt via `Hash::make`),
  `company_name` (nullable string), `status` (boolean; true = active), soft deletes (`deleted_at`; model uses `SoftDeletes`).
- Authentication endpoints ALREADY exist (routes `D:\AIPT\routes\api.php` lines 34-39, all behind signed `api.integration`):
  - `POST /api/external/client/login` `{ login: email|username, password }` -> `Hash::check`, 5 tries/60 s throttle,
    inactive check after correct password, returns 64-char token (cache, 120-min TTL, bound to the integration) + profile.
  - `GET /api/external/client/me` (header `X-CLIENT-TOKEN`) -> profile incl. `company_name` + full portal payload.
  - `POST /api/external/client/logout`, `PUT /client/me`, `PUT /client/password`, `POST /client/register`.
- Data endpoints (`/data`, `/sources`, `/clients`) are separate and do not authenticate clients.
- Note: `company_name` is client-editable through `PUT /client/me` (it is the client's own record, never another client's).
- No Laravel change is needed for this spec.

### 4.2 Next.js -> Laravel (already implemented, branch `task/laravel-client-login`, committed locally, not pushed)
- `frontend/src/lib/laravel-api.ts`: server-only RSA-SHA256 signed requests (`X-API-KEY`, `X-TIMESTAMP`, `X-NONCE`,
  `X-SIGNATURE`); `laravelClientLogin`, `laravelClientMe`, `laravelClientLogout`; HTTPS required except localhost.
- Env var names (server-only, no `NEXT_PUBLIC_`): `LARAVEL_API_URL`, `LARAVEL_API_PATH`, `LARAVEL_API_KEY`,
  `LARAVEL_API_PRIVATE_KEY`; bridge also uses `SUPABASE_SERVICE_ROLE_KEY` (server-only).
- `frontend/app/api/auth/login/route.ts`: Laravel first; on success calls `bridgeLaravelClient`; Laravel
  `invalid`/`unavailable` falls through to the existing Supabase login Edge Function unchanged.
- `frontend/src/lib/auth/laravel-bridge.ts`: opens a normal Supabase session (server magic-link token + `verifyOtp`,
  no email sent) ONLY for an EXISTING `profiles` row with role `client`, status `active`, `client_id` set, and
  `clients.email` = login email. Non-client roles -> fallback to normal login (Laravel cannot open admin sessions).
  Same status messages and device-limit rule as the login Edge Function.
- `frontend/src/lib/auth/laravel-session.ts`: httpOnly cookies `aipt-laravel-token` (expires with the Laravel token)
  and marker `aipt-laravel-session`.
- `frontend/middleware.ts`: `/client-dashboard/*` needs a Supabase user + `profiles.role = client` + `status = active`;
  if the Laravel marker exists but the token cookie expired -> sign out, `/login?session_expired=1`.
- `frontend/app/api/client/laravel-profile/route.ts`: client-only; returns the caller's Laravel profile
  (incl. `company_name`); Laravel email must equal the session email. NOT used by any UI yet.
- `frontend/app/api/auth/laravel-logout/route.ts`: revokes token, clears cookies (called by `AccountMenu`, `ClientShell`).
- `frontend/src/components/ClientShell.tsx`: client-side re-check (role/status/`clients.email` link).

### 4.3 Gaps vs. the spec
- G1 Welcome name: `ClientShell.tsx` line 55 uses `user_metadata.full_name` (user-editable metadata) or the email
  prefix. It does not show the company name. This is the main remaining work.
- G2 Username login: Laravel accepts email OR username; `/api/auth/login` rejects anything that is not an email (400).
- G3 "Laravel API unavailable" message: today Laravel `unavailable` silently falls through to the Supabase login,
  so the user sees the normal invalid-credentials message, not a Laravel-unavailable message.
- G4 Email OTP and Passkey: not present on `/login` today. `frontend/app/login/page.tsx` is email + password only;
  OTP exists only in `frontend/app/forgot-password/page.tsx`; no Passkey/WebAuthn code in the repo.
- G5 Company to tenant mapping: no column links `portal_clients.id` to a tenant. The link is by email:
  `profiles.client_id` -> `clients.id`, `clients.email` = login email. `clients.company_name` (Supabase tenant)
  may differ from `portal_clients.company_name` (Laravel). `client_laravel_links` (L3a) maps department
  client ids, not portal clients, and is not applied to any Supabase project.
- G6 Valid-login end-to-end tests not run: needs a local portal client whose email is invited in AIPTConnect as a client.
- G7 Speed: `GET /client/me` builds the full portal payload (statements etc.); calling it on every dashboard load may be slow.

## 5. Proposed approach (recommended Option A, already chosen by the user on 2026-12-16)
Options considered:
- A (in place): Laravel verifies credentials server-side; Next.js opens a normal Supabase session for the EXISTING
  linked active client profile. One auth system. Accounts are created only through the administrator invite flow.
- B: separate Laravel-backed session cookie as the auth source. Rejected: two auth systems (CLAUDE.md).
- C: one-time import/sync of portal clients into Supabase Auth. Rejected by the user decision of 2026-12-16
  (no automatic account creation or sync).

L4a work (pending approval):
- frontend-ui: in `ClientShell.tsx`, after access is `allowed`, read the company name from the existing
  `GET /api/client/laravel-profile` (reuse; no new endpoint unless G7 needs a lighter one). Show cached name from
  sessionStorage instantly (keyed by user id, cleared on sign-out), skeleton/fallback while loading, never block.
  Missing company name or Laravel unavailable -> fallback name (see Q1). No layout/style change.
- backend-api: only if approved, (a) username login (G2), (b) an explicit "Laravel unavailable" message (G3),
  (c) a lighter company-name response (G7).
- database-engineer: none (no schema change).
- qa-tester: section 7 tests, including isolation and regression.

## 6. Security requirements
- Passwords, API key, private key, Laravel token and service-role key stay server-only; token only in httpOnly cookie.
- Company name read server-side from the caller's own Laravel record; Laravel email must equal session email.
- Never trust company name or client id from the browser.
- Laravel login can only open sessions for `client` profiles that are `active` and email-linked to their tenant.
- Session ends when the Laravel token (120 min) expires; sign-out revokes the Laravel token.
- Friendly error messages only; Laravel 5xx/401/403 details logged server-side, never returned.

## 7. Acceptance tests
1. Valid Laravel client credentials authenticate.
2. Successful login redirects to `/client-dashboard`.
3. The correct company name appears in the Welcome section.
4. Refreshing the dashboard keeps the session and the same company name.
5. Invalid credentials are rejected.
6. Unauthenticated users cannot open protected dashboard pages.
7. One client's session cannot read another client's records.
8. Administrator login still works.
9. Existing sign-in methods still work (Email OTP / Passkey: see Q4).
10. Existing Laravel external API integrations (External Data, `/clients` Client Portal Accounts) still work.
Already passed (2026-12-16): wrong password/unknown email -> invalid; bad API key -> unavailable; anonymous
profile 401; logout clears cookies; `/client-dashboard` without session -> `/login`; `tsc` 0; laravel-api 17/17.

## 8. Final report checklist
- Files inspected; files modified.
- Laravel endpoint used (`POST /api/external/client/login`, `GET /client/me`, `POST /client/logout`).
- Auth method and session handling (Laravel verify -> Supabase session bridge; cookies; expiry).
- How the company name is retrieved and displayed.
- Test results (section 7).
- Remaining configuration (env var names only; production Laravel upload if any; key rotation).

## 9. Decisions (user, 2026-12-16)
- Welcome shows the Laravel `portal_clients.company_name` (Laravel wins over tenant `clients.company_name`).
- L4a branches from `task/laravel-client-login` (branch `task/l4a-user-account-integration`).
- Q1 fallback (not answered): kept the existing name (full_name / email prefix / "Client") when there is no
  Laravel token or the company name is empty. Q3-Q6 and Q8 still open; G2/G3 extras NOT implemented.

## 10. Open questions for the user (original list)
1. Welcome fallback when there is no Laravel token (client signed in with a Supabase password) or the Laravel
   company name is empty: use `clients.company_name` (tenant), the current name/email prefix, or "Client"?
2. If the Laravel company name differs from the tenant `clients.company_name`, which one wins? (Spec says Laravel.)
3. Allow login by Laravel username (G2)? The bridge would then use the email Laravel returns.
4. Email OTP and Passkey sign-in do not exist on `/login` today (G4). Drop test 9 for them, or is that work on
   another branch?
5. When Laravel is down, keep the silent fall-through to Supabase login, or show "Client portal sign-in is
   unavailable, please try again" (G3)?
6. Test data for G6: which local Laravel portal client should the administrator invite as the test client?
7. Branch: base L4a on `task/laravel-client-login` (not merged to `main`)?
8. Reminder from PROGRESS: `LARAVEL_API_PRIVATE_KEY` was exposed in a tool output on 2026-12-16 and should be rotated.
