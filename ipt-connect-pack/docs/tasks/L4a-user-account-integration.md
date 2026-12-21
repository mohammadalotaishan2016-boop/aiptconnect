# L4a: Laravel Client Portal login + company name in the client Welcome

**Current status (2026-12-21): implemented and tested locally, committed, NOT pushed or deployed. Laravel client
login is now OFF by default:** since Dual login T05/T06 (user decision 2026-12-21) clients sign in with their
Supabase account (email only). The L4a Laravel login stays in the code behind server env
`CLIENT_LOGIN_AUTHORITY=laravel`. Summary, gap status and test results: section 12. Sections 1-11 are kept as history.

History: spec validated against the repo (2026-12-16). Not approved. No code written for L4a.
Update 2026-12-17: the Welcome company name was implemented on 2026-12-16 after approval (commits `d1a3485`,
`be1bcdc`, `1809962`; see PROGRESS). The Laravel client auth audit (register / login / forgot / reset) is in
section 11. It is documentation only, and no Laravel fixes are approved yet.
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
- Authentication endpoints ALREADY exist (routes `D:\AIPT\routes\api.php` lines 34-41 as of 2026-12-17, all behind
  `throttle:60,1` + signed `api.integration`; full reference in section 11.2):
  - `POST /api/external/client/login` `{ login: email|username, password }` -> `Hash::check`, 5 tries/60 s throttle,
    inactive check after correct password, returns 64-char token (cache, 120-min TTL, bound to the integration) + profile.
  - `GET /api/external/client/me` (header `X-CLIENT-TOKEN`) -> profile incl. `company_name` + full portal payload.
  - `POST /api/external/client/logout`, `PUT /client/me`, `PUT /client/password`, `POST /client/register`.
  - Added since 2026-12-16 (uncommitted in `D:\AIPT`): `POST /client/password/forgot`, `POST /client/password/reset`.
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
9. New decisions from the 2026-12-17 audit: see section 11.5.

## 11. Laravel client portal auth audit (2026-12-17, read-only)
Scope: `D:\AIPT\tests\Feature\ExternalClientPortalAuthTest.php`, `D:\AIPT\app\Http\Controllers\ExternalDataController.php`,
`D:\AIPT\routes\api.php`, `D:\AIPT\app\Http\Middleware\AuthenticateApiIntegration.php`,
`D:\AIPT\Modules\ClientPortal\Support\PortalPasswordReset.php`,
`D:\AIPT\Modules\ClientPortal\Notifications\PortalClientResetPasswordNotification.php`,
`D:\AIPT\Modules\ClientPortal\Http\Controllers\AuthController.php` (web reset), `D:\AIPT\config\auth.php`.
No file was changed in either repo. Laravel state: the test, `PortalPasswordReset.php`, the reset notification and the
controller/route changes are uncommitted in `D:\AIPT` (`.env.testing` is also modified locally).

### 11.1 Test results
Command: `php artisan test --filter=ExternalClientPortalAuthTest` (PHP 8.3). `phpunit.xml` forces
`DB_DATABASE=aipt_testing`, `MAIL_MAILER=array`, `CACHE_DRIVER=array`, `QUEUE_CONNECTION=sync`. The test uses
`DatabaseTransactions`, so every row is rolled back.

| Test | Result |
|---|---|
| Register creates inactive account that cannot log in yet | PASS |
| Register rejects duplicate and bad input | PASS |
| Login returns token and rejects bad password | PASS |
| Forgot and reset password flow | PASS |
| Forgot password gives the same answer for unknown and inactive addresses | PASS |
| Change password keeps current session and ends others | PASS |
| Web portal reset link sends email and resets password | PASS |

Result: 7 passed, 40 assertions.
The same run also reported 5 failures in `Modules\TradeMarks\Tests\Unit\IdentityMaskerTest`. PHPUnit 10 requires
static data providers, and 5 of that test's providers are not static. These failures are NOT L4a or authentication
failures. They are not fixed here.

### 11.2 Endpoint reference (from the code, not from docs)
All routes: prefix `/api/external`, middleware `throttle:60,1` (60 requests/min, then 429) and `api.integration`.

Signed request (`AuthenticateApiIntegration`), checked in this order:
- `X-API-KEY` must match an active `api_integrations` row. Otherwise 401 "API key is required." / "Invalid API key.".
- `X-TIMESTAMP` is Unix seconds within +/-120 s of server time (the code comment says 5 minutes, the code allows
  120 s). Otherwise 401 "Valid timestamp is required." / "Request expired.".
- `X-NONCE` is required (401 "Nonce is required."). It is single-use per integration for 5 minutes (401 "Request
  replay detected.").
- `X-SIGNATURE` is a base64 RSA-SHA256 signature over `METHOD\n/path\nX-TIMESTAMP\nX-NONCE\nsha256hex(raw body)`,
  verified with the integration's public key. Otherwise 401 "Signature is required." / "Invalid signature.".
- Optional IP allowlist on the integration. Otherwise 403 "IP address is not allowed.".
Response body: `{ success, status, message, data, errors, meta? }`. A 429 has `meta.retry_after` and a `Retry-After` header.

Client session token: 64 random chars, returned once by login and sent back as the `X-CLIENT-TOKEN` header. Laravel
stores it in the cache under `sha256(token)` with `portal_client_id`, `integration_id`, a password fingerprint
(HMAC-SHA256 of the password hash with `app.key`) and `expires_at` (120 min). The token is valid only when all of
these hold: same integration, client still `status = true` and not soft-deleted, and password unchanged. Otherwise
the token is deleted and the endpoint returns 401 "Client session is missing or expired. Log in again.".

| Endpoint | Input | Behaviour / responses |
|---|---|---|
| `POST /client/register` | `username` (required, alpha_dash, unique), `email` (required, unique), `password` (min 8) + `password_confirmation`, `contact_person` (required); optional `company_name`, `phone`, `address`, `country`, `city`, `language` | Creates the account with `status=false`, `email_verified=false`, `language` default `en`. `status`, `client_fee`, gpoa and access fields in the request are ignored. Logs activity and notifies staff approvers (a notification failure is only logged). 201 with `data.approval_status = "pending"` + profile. 422 on validation errors. |
| `POST /client/login` | `login` (email or username; email if it is a valid email), `password` | Wrong login/password: 401 "Invalid login or password.". 5 failures in 60 s per integration + lowercased login: 429 "Too many login attempts. Try again later.". Correct password but inactive: 403 "This account is not active yet. It is waiting for AIPT staff approval." (shown only after a correct password). Success: 200 with `data.token`, `data.expires_at` (ISO, +120 min), `profile` (incl. `company_name`), `trademarks`, `patents`, `litigation_cases`, `accounting_statements`, `updates`. Sets `last_login_at` / `last_login_ip`. |
| `GET /client/me` | header `X-CLIENT-TOKEN` | 200 with the same payload as login (without the token). 401 on an invalid session (see above). |
| `PUT /client/me` | header `X-CLIENT-TOKEN`; any of `company_name`, `contact_person`, `phone`, `address`, `applicant_name`, `applicant_address`, `representative_name`, `representative_title`, `country`, `city`, `language` | Partial update. Required fields may be left out but not sent empty. No editable field sent: 422 "Send at least one of: ...". 200 with the updated profile. `company_name` is client-editable. |
| `PUT /client/password` | header `X-CLIENT-TOKEN`; `current_password`, `new_password` (min 8, different) + `new_password_confirmation` | Wrong current password: 422 `errors.current_password`. 200: this session stays, every other session of the client ends. |
| `POST /client/password/forgot` | `email` | 1 request per 60 s per integration + email, for any address: 429. Always 200 "If an active account uses this email, a password reset link and code have been sent to it." with `data.expires_in_minutes = 1440`. Only active clients get an email: a 64-char token, stored hashed in `password_resets`, sent as a link + code (en/ar/zh). |
| `POST /client/password/reset` | `email`, `token` (the code), `password` (min 8) + `password_confirmation` | Bad code/email: 422 `errors.token` "The reset code or email is not valid.". Older than 24 h: 422 "The reset code has expired. Request a new one." (row deleted). 5 failures in 60 s per integration + email: 429. 200: password changed, code used once (row deleted), remember token rotated, all API sessions end, email-keyed login lockout cleared. |
| `POST /client/logout` | header `X-CLIENT-TOKEN` | 200 removes the token. 401 if the session is already invalid. |

The web portal (`/client/reset-password`, `/client/reset-password/{token}`) uses the same `PortalPasswordReset`
helper, so one code works on both the web page and the API.

AIPTConnect uses only `login`, `me` and `logout` (`frontend/src/lib/laravel-api.ts`). Its message checks (lines
148-151) match the controller text exactly, so a Laravel reset or password change ends the AIPTConnect
Laravel-login session on the next `/me` (commit `1809962`). AIPTConnect does not call register, forgot or reset
(out of scope, section 3). Its forgot-password stays Supabase OTP.

### 11.3 Security Findings and Outstanding Issues
None of these is fixed. Each fix needs approval first (Laravel changes are outside this repo).

**A. Password reset isolation (highest)**
- Portal clients (`PortalPasswordReset`) and staff (`config/auth.php` broker `users`) share the `password_resets`
  table, keyed by email only.
- If a staff user and a portal client have the same email, two things can happen. A reset request for one account
  replaces the other's pending code. A staff code is also accepted by the portal reset (both stored with
  `Hash::make`), and stays valid for 24 h there instead of the staff limit of 60 min.
- Risk is low (both codes go to the same mailbox), but the accounts are not isolated.
- Proposed: separate portal-client reset storage (e.g. its own table). That is a new Laravel migration, so it needs approval.

**B. Account deactivation**
- `PortalPasswordReset::reset` does not check `status`. Codes are issued only to active clients, but a client
  deactivated after receiving a code can still reset the password. They still cannot log in, because login and
  `resolvePortalClient` check `status`.
- Proposed: return `RESET_INVALID` when the client is not active.

**C. Supabase authentication fallback**
- A Laravel password reset does not change the client's Supabase password. `/api/auth/login` falls through to the
  existing Supabase login when Laravel answers `invalid`. So an old password that equals the client's Supabase
  password (set when the invite was accepted) still signs in to AIPTConnect after a Laravel reset.
- This follows from Option A's fallback design. Keep the current behaviour until the user decides (section 11.5).

**D. Forgot-password timing**
- The response text is identical, but for an active address the request also hashes the code, writes
  `password_resets` and sends the mail inline (`QUEUE_CONNECTION=sync`). The slower response can reveal which emails
  have active accounts.
- Proposed mitigation: send the reset mail asynchronously (queued notification with a real queue worker).

**E. Login lockout after reset**
- Reset clears only the login throttle key `api-client-login|<integration>|<email>`. A client locked out after
  trying their username stays locked until the 60 s window ends.
- Required correction: also clear the username-keyed throttle key for that client.

**F. Testing environment**
- `D:\AIPT\.env.testing` has `DB_DATABASE=aipter5_v2_apiterp` (the development database) and `MAIL_MAILER=smtp`.
  Only the `<env>` values in `phpunit.xml` keep tests on `aipt_testing` with array mail.
- `test_register_creates_inactive_account_that_cannot_log_in_yet` does not fake notifications. Without
  `phpunit.xml` (e.g. other runners or a changed config), tests could write to the dev database and send real
  staff emails.
- Proposed: point `.env.testing` at an isolated test database with `MAIL_MAILER=array`, and call
  `Notification::fake()` in the register test.

**Other items found (lower priority)**
- G. Session tokens and nonces live in the cache. `.env` has `CACHE_DRIVER=file`, which works on a single server
  only, and `cache:clear` logs every API client out. Check the production cache driver before scaling.
- H. `PUT /client/password` does not rate-limit wrong `current_password` attempts (a valid token is needed first).
- I. Register `unique` rules count soft-deleted rows, so a deleted account's email or username cannot register
  again. Confirm this is intended.
- J. The reset "code" is the 64-char link token. It works, but is not practical to type.
- K. Middleware comment says "within 5 minutes", but the code allows 120 s (comment only, behaviour is consistent).

### 11.4 Outstanding test coverage (all added 2026-12-17, Laravel commit `ce022f98e`; see 11.6)
- [x] Username-based login.
- [x] Login rate limiting (5 failures, then 429 with `retry_after`).
- [x] Integration-specific token validation (token from integration A refused by integration B).
- [x] Invalid signature (401 "Invalid signature.").
- [x] Missing signature / headers (401).
- [x] Logout token revocation (`/me` returns 401 after logout).
- [x] Expired password reset code (older than 24 h: 422 expired, row deleted).
- [x] Soft-deleted client authentication (login refused).
- [x] Client profile updates (`PUT /client/me`, partial update, empty required field refused, empty body 422).
- [x] Company name updates (`company_name` change visible in `/me`, i.e. in the AIPTConnect Welcome).
- [x] Deactivated account password reset behaviour (finding B).
- [x] Password reset isolation between staff and portal clients (finding A).
- [x] (also) Reset clears the login lockout for email and username (finding E).

### 11.5 Pending decisions (user)
1. A: approve separate portal-client reset storage (new Laravel migration)?
2. B, D, E: approve these Laravel fixes (status check on reset, queued reset mail, clear the username lockout)?
3. C: keep the Supabase fallback after a Laravel reset, or stop the fallback for emails that Laravel knows?
4. F: approve changing `D:\AIPT\.env.testing` to an isolated test database and array mail, plus `Notification::fake()` in the register test?
5. I: should a soft-deleted portal client's email or username be reusable for a new registration?
6. Approve adding the 11.4 tests to `ExternalClientPortalAuthTest.php`?
7. Commit the Laravel work currently uncommitted in `D:\AIPT` (which branch)?

Answers (user, 2026-12-17; plan approved):
1. A: yes, new table `portal_client_password_resets` (an exception to the "no new tables" rule, for this one Laravel table only).
2. B, D, E: yes. D uses `dispatch(...)->afterResponse()` (Laravel 12; `defer()` is not available here
   because `InvokeDeferredCallbacks` is not registered).
3. C: keep the Supabase fallback as is (risk stays recorded in 11.3 C).
4. F: yes, `.env.testing` set locally to `aipt_testing` + `array` mail, not committed. `Notification::fake()` added.
5. I: keep blocking reuse. The DB unique indexes on `portal_clients.email` / `username` count soft-deleted rows,
   so reuse would need an index migration.
6. Yes, all 11.4 tests added.
7. The WIP was committed first on `task/portal-clients-source` (`991187d7f`). The fixes are on `task/l4a-laravel-auth-fixes` (`ce022f98e`).

### 11.6 Implementation (2026-12-17, `D:\AIPT`, local only, not pushed)
Commits:
- `991187d7f` (`task/portal-clients-source`): the existing WIP, committed as-is (21 files), leaving out `.env.testing` and
  `composer.lock`. The `client_type` to `client_fee` migration rename was checked: it was never pushed, it is
  non-destructive and guarded, and the new name is already in the local `migrations` table.
- `ce022f98e` (`task/l4a-laravel-auth-fixes`, from `991187d7f`):
  - `Modules/ClientPortal/Database/Migrations/2026_12_17_000001_create_portal_client_password_resets_table.php`
    (new, idempotent; `email` indexed, `token`, `created_at`).
  - `Modules/ClientPortal/Support/PortalPasswordReset.php`: `TABLE` constant used everywhere; `reset()` refuses
    inactive accounts (`RESET_INVALID`); `sendLink()` does its work after the response. Run-once guard: in tests and
    long-running workers the app re-runs after-response callbacks on every terminate, and the sync queue re-creates
    the closure, so a static pending-id map makes sure the email is prepared once.
  - `app/Http/Controllers/ExternalDataController.php`: `clientLoginThrottleKey()` used by login and reset; reset
    clears the email and username lockouts. No endpoint, field, code or message changed.
  - `Modules/ClientPortal/Tests/Feature/ClientPortalAuthTest.php`: uses the new table.
  - `tests/Feature/ExternalClientPortalAuthTest.php`: 11 new tests, `Notification::fake()` in the register test,
    helpers `makeIntegration()`, `requestResetCode()`.
  - `docs/external-api/README.md`: reset notes (active-only, lockout cleared, separate table, after-response email).
Migration run with `--path` (only this file) on local `aipt_testing` and the local dev DB `aipter5_v2_apiterp`
(127.0.0.1). No production migration. Old portal codes in `password_resets` are not moved (portal and staff rows
can't be told apart); clients request a new code.

Test results:
- `php artisan test tests/Feature/ExternalClientPortalAuthTest.php`: **18 passed, 121 assertions** (7 old + 11 new).
- `php artisan test Modules/ClientPortal/Tests/Feature/ClientPortalAuthTest.php`: 20 passed, 1 failed. The failure
  is the same before and after the change: `client logout keeps a staff session in the same browser` fails because
  `aipt_testing` has no `users.must_change_password` column (an unrelated pending migration in the test DB).
- AIPTConnect: `npx tsc --noEmit` 0 errors; `laravel-api-test.cjs` 26/26; `client-permissions-regression.cjs` PASS.
- Live localhost:3000 (local Laravel): anonymous `/api/client/laravel-profile` 401; anonymous `/client-dashboard` 307
  to `/login`; unknown email login 401 `invalid_credentials`; username login 400 (unchanged, G2).
- Live signed calls to local Laravel 127.0.0.1:8000: login 401 "Invalid login or password.", `/me` 401 "Client
  session is missing or expired. Log in again." (these still match `laravel-api.ts` lines 148-151), forgot 200 with
  the same message, reset with a bad code 422.
- Not run live: forgot then reset for a real portal client. Local `.env` sends mail over SMTP, so it would send a
  real email. This flow is covered by the feature tests through the full HTTP kernel.

Still open after this step:
- `composer.lock` is uncommitted in `D:\AIPT` (a `composer update`: Laravel 12.74 to 12.77 and others, no
  `composer.json` change). The user decides whether to commit it.
- The SMTP `MAIL_PASSWORD` is in the git history of the committed `.env.testing`: rotate it. Untracking
  `.env.testing` needs separate approval.
- `PortalClientSeeder` (in the WIP commit) creates `client@example.com` with a fixed password and has no environment
  check. It runs from `ClientPortalDatabaseSeeder`, so it must not be run in production.
- The forgot-password timing fix fully applies on PHP-FPM. On Apache mod_php the connection may stay open while the
  email work runs, so check the production server type.
- `aipt_testing` is behind on unrelated migrations (`users.must_change_password`).
- Unchanged: H, G, J, K (11.3); Q1, Q3-Q6; invite `client@example.com` for end-to-end tests 1-4 and 7; rotate
  `LARAVEL_API_PRIVATE_KEY`.
- Production: the new migration must be run there before or with the deploy of `ce022f98e`. Without the table,
  forgot still answers 200 but sends no email (the error is only logged), and reset returns 500. This needs separate
  approval.

## 12. Status update (2026-12-21)
Source: `docs/PROGRESS.md` (L4a, L4b and Dual login T01-T08 sections). Everything below is local only: nothing is
pushed, deployed or applied to a remote Supabase project.

### 12.1 What was built (Next.js, branch `task/l4a-user-account-integration`)
- Welcome company name (G1), 2026-12-16: `ClientShell.tsx` reads `company_name` from `/api/client/laravel-profile`,
  cached per user in sessionStorage, never blocks.
- Username login (C1) and "Client portal sign-in is temporarily unavailable" message (C2), commit `0764b18`.
- Client register + forgot/reset password through Laravel; F1/F2 enumeration fixes (same answer for every account type).
- Hybrid login routing (Phase 2): the server picks ONE system before any password check (`resolveLoginAuthority`);
  staff → Supabase only, clients → Laravel only, no fallback; login CSRF guard; client data from Laravel `client/me`;
  External Integration card; staff-page guard (`use_staff_pages`).
- Laravel hardening (D:\AIPT, `eb67da9b4`) + Next.js signature version 2 and visitor IP; opt-in `TRUSTED_PROXY_HOPS`.
  Next.js commits `41ef8d7`, `6e5b5b7`, `ecdf3d9`.
- L4b (branch `task/l4b-admin-username-login`, `b1b73e8`, `bcbf9e4`): staff log in with username or email
  (`profiles.username`, staff only) + one-off first-administrator username step.

### 12.2 What changed after L4a (Dual login T01-T08, branches `task/t02-…` to `task/t08-sessions-logout`)
- T01/T05: the current Laravel (`D:\AIPT` branch `laravel11`) has no working client login API (`clientLogin`, `clientMe`,
  `clientLogout` and the `portal_clients` source are missing; the 8 `/client/*` routes exist only in an uncommitted
  `routes/api.php` diff). The L4a Laravel commits `ce022f98e` / `eb67da9b4` are on other `D:\AIPT` branches.
- Decision (user, 2026-12-21, Option 1): clients sign in with their Supabase account (administrator invite). This
  replaces the 2026-12-17 decision "all clients are Laravel portal clients".
- T02: separate `/login-admin` for staff; `/login` for clients. T04: signature version 1 is the default again
  (`LARAVEL_SIGNATURE_VERSION=2` only against a v2 Laravel); the Overview card falls back to `GET /clients` records.
- T06: `CLIENT_LOGIN_AUTHORITY` switch ('supabase' default | 'laravel'). On `/login` a username gets 400 "Client
  accounts sign in with their email address." (client profiles have no username).
- T07: client data from the permitted Laravel GET endpoints, limited to the Laravel client(s) an administrator linked
  to the company (`client_laravel_links`); company name from that link.
- T08: one session per browser, each portal signs out to its own login page.

### 12.3 Gap status (section 4.3)
| Gap | Status |
|---|---|
| G1 Welcome company name | Done (Laravel `client/me`); in Supabase mode from the linked Laravel client (T07). |
| G2 Username login | Done for Laravel mode (C1) and for staff (L4b). Supabase client mode: email only (T06). |
| G3 "Laravel unavailable" message | Done (C2, `laravel_unavailable`, 503). |
| G4 Email OTP / Passkey on `/login` | Not changed by L4a. Q4 still open. |
| G5 Company to tenant mapping | Done by administrator links (`client_laravel_links`, T07). |
| G6 Valid-login end-to-end tests | Done (12.4). |
| G7 Speed of `client/me` | Mitigated: shared 60 s server cache per Laravel source (T07). |

### 12.4 Acceptance tests (section 7), latest local results
| # | Test | Result |
|---|---|---|
| 1-2 | Valid client login → `/client-dashboard` | PASS. Laravel mode (L4b branch, 2026-12-20): `client@example.com` and `democlient` → 200, 11/11. Supabase mode (T08 branch, 2026-12-21): `client@example.com` → 200, real browser 7/7. |
| 3 | Company name in Welcome | PASS (T07 live 24/24: two companies each see only their own name). |
| 4 | Refresh keeps the session | PASS (T03 refreshes + expired access token renewed; T06). |
| 5 | Invalid credentials rejected | PASS (generic 401 "The email, username or password is incorrect."). |
| 6 | No access without a session | PASS (T08: client pages → `/login`, staff pages → `/login-admin`, APIs 401). |
| 7 | Client isolation | PASS (Laravel A/B 24/24; T07 links + RLS). |
| 8 | Administrator login still works | PASS (T02, `/login-admin`, email or username). |
| 9 | Email OTP / Passkey | Not tested (Q4 open). |
| 10 | Existing Laravel integrations | PASS locally (T04 External Integration 17/18 + retry; one transient local 503). |

Live app (https://main.d3b61jf52kyhu2.amplifyapp.com), checked 2026-12-20: the Laravel demo client cannot log in
(401, old message "The email address or password is incorrect."). Expected: live still runs pre-L4a code.

### 12.5 Still open
- Q1 (Welcome fallback) and Q4 (Email OTP / Passkey) from section 10.
- Push, staging test and deploy (each needs approval). With signature v1 as default (T04), the old
  "Laravel first" deploy order no longer applies; migrations `202612200001/2` before the `users` Edge Function.
- Production Laravel not checked (client login API, `trade_mark_tickets.trademark_brief`, migrations, APP_DEBUG).
- `laravelPortalUsernameTaken` (L4b) uses `portal_clients`, so saving a staff username fails closed against the
  current Laravel (T04 open item a).
- Rotate `LARAVEL_API_PRIVATE_KEY` and the SMTP password in `.env.testing` history; `PortalClientSeeder` must not
  run in production; Laravel `throttle:60,1` per caller IP is a capacity risk for 100,000 users.
- Measure `x-forwarded-for` on staging, then set `TRUSTED_PROXY_HOPS` in Amplify.
