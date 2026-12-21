# Client Registration → Laravel: Investigation Report

Date: 2026-12-21. Read-only investigation. No code, configuration, database or Laravel file was changed.
Repos: portal `D:\aiptconnect` (branch `task/notifications-lazy-s3`), Laravel `D:\AIPT` (branch `laravel11`, HEAD `84c5aaa3b`).
Laravel checks used only file reads and `git --no-optional-locks` (no index writes). No HTTP request was sent to any Laravel server.
No secrets appear in this report (environment variable names only).

`pm-lead.md` was found at `.claude/agents/pm-lead.md` (an agent role file: audit only, short plan, wait for approval,
edit only `docs/`, no invented tables/columns/roles). It was followed.

---

## A. Executive Summary

**The portal side is already built. The Laravel side is not.**

- The portal already has a working registration flow for new clients: `/register` page (New Client tab) →
  `POST /api/auth/client-register` → signed `POST {LARAVEL}/api/external/client/register`. It was built in L4a
  (commit `92a6103`, 2026-12-17) and tested live 19/19 against a local Laravel at the time.
- **The current Laravel code cannot accept it.** On `D:\AIPT` branch `laravel11`, `ExternalDataController` has no
  `clientRegister` method. The `/client/register` route (with 7 other `/client/*` routes) exists only as an
  **uncommitted** diff in `routes/api.php`. Calling it gives a 500 ("method does not exist"). This matches the T05
  probe of 2026-12-21 for `clientLogin`.
- The L4a Laravel commits that once held this code (`991187d7f`, `ce022f98e`, `eb67da9b4`) **no longer exist** in
  `D:\AIPT`. No branch, remote branch, stash or reflog entry contains `clientRegister`.
- Production Laravel (aipterp.com) returned 404 for `/api/external/client/login` on 2026-12-17, so the client routes
  are not deployed there either.
- Laravel has **no other self-registration path**: portal clients are created only by staff in the admin web UI
  (`ClientManagementController@store`, session + CSRF, not callable from the portal).
- Since T06 (2026-12-21) clients log in with **Supabase** (`CLIENT_LOGIN_AUTHORITY=supabase` default). A client who
  registers only in Laravel cannot log in to the portal until an administrator invites them in Supabase.

**Readiness: NOT READY** (section O). Today a New Client submission ends with "Registration is temporarily
unavailable" (portal maps the Laravel 500/404 to 503). No data is saved.

---

## B. Current Architecture

| Item | Finding |
|---|---|
| Next.js | 15.5.28, App Router (`frontend/app`), TypeScript 5.8, Zod 4 |
| Auth | Supabase Auth + `public.profiles`. Laravel client login exists in code but is off (`CLIENT_LOGIN_AUTHORITY`) |
| Laravel link | Server-only signed HTTP calls from `frontend/src/lib/laravel-api.ts`. Never from the browser |
| Env vars (server-only) | `LARAVEL_API_URL`, `LARAVEL_API_PATH` (must end in `/clients`), `LARAVEL_API_KEY`, `LARAVEL_API_PRIVATE_KEY`, optional `LARAVEL_SIGNATURE_VERSION` (`2` only for a v2 Laravel; not set in `amplify.yml`, so v1) |
| Errors | `LaravelApiError` (safe message + status), `laravelErrorResponse`; Laravel 5xx/401/403 details logged server-side only |
| Rate limit | `strictLimiter` (`src/lib/rate-limit.ts`, in-memory, per instance) |
| Success message | `sessionStorage['aipt-auth-message']` shown on `/login` |

Flow today: Browser → Next.js route handler (Zod) → `laravel-api.ts` (RSA-signed) → Laravel `/api/external/*`
(`throttle:60,1` + `api.integration` middleware) → MySQL.

---

## C. Existing Integration

### C.1 Authentication (`AuthenticateApiIntegration`, verified in code)
Headers: `X-API-KEY`, `X-TIMESTAMP` (Unix s, ±120 s), `X-NONCE` (single use, 5 min, cached), `X-SIGNATURE`.
Signature (v1) = base64 RSA-SHA256 over `METHOD \n /path \n timestamp \n nonce \n sha256hex(raw body)` with the
portal's private key; Laravel verifies with the `api_integrations` row's public key. Optional IP allowlist (403).
Body hash covers the JSON body, so POST payloads are tamper-proof. Optional `X-END-USER-IP` (visitor IP) and
`X-CLIENT-TOKEN` (client session) headers are sent by the portal when relevant.

### C.2 Reusable portal functions (`frontend/src/lib/laravel-api.ts`)
| Function | Method | Laravel path | Status on current Laravel |
|---|---|---|---|
| `laravelGet(source)` | GET | `/api/external/clients` or `/data?source=` | Works |
| `laravelSourceKeys()` | GET | `/api/external/sources` | Works |
| `laravelSourceRows(source)` | GET | `/data?source=` (60 s shared cache) | Works |
| `laravelPortalUsernameTaken()` | GET | `/data?source=portal_clients` | **Fails** (source not on `laravel11`) |
| `laravelClientLogin/Me/Logout` | POST/GET/POST | `/client/login`, `/client/me`, `/client/logout` | **Missing** in Laravel (off in portal) |
| `laravelClientRegister(input)` | POST | `/client/register` | **Missing** in Laravel |
| `laravelClientForgotPassword`, `laravelClientResetPassword` | POST | `/client/password/forgot`, `/reset` | **Missing** in Laravel |
| `laravelClientForm()` (private) | POST | any public client form | Shared helper: maps 200/201 → ok, 422 → field errors, 429 → throttled, else → unavailable; never logs the body |

PUT/PATCH/DELETE: not implemented in the portal helper (`method: 'GET' | 'POST'` only). Laravel lists
`PUT /client/me` and `PUT /client/password` only in the uncommitted diff (methods missing).

---

## D. Laravel API Verification (`D:\AIPT\routes\api.php`, `laravel11`)

| Endpoint | Committed? | Controller method exists? | Verdict |
|---|---|---|---|
| `GET /api/external/data?source=…` | Yes | `index` | Verified (code) |
| `GET /api/external/sources` | Yes | `sources` | Verified (code) |
| `GET /api/external/clients` | Yes | `clients` | Verified (code) |
| `POST /api/external/client/register` | **No (uncommitted diff)** | **No** | Not available (500) |
| `POST /client/login`, `GET/PUT /client/me`, `POST /client/logout`, `PUT /client/password`, `POST /client/password/forgot`, `POST /client/password/reset` | No (uncommitted diff) | No | Not available |

Answers to section 5 questions:

| # | Question | Answer |
|---|---|---|
| 1 | External registration endpoint exists? | **No** (route declared in an uncommitted diff only; no method) |
| 2 | Exact URL | Intended: `POST {LARAVEL_API_URL}/api/external/client/register` (not working) |
| 3 | POST? | Intended yes; not functional |
| 4 | Auth | Would be the signed `api.integration` scheme (C.1) |
| 5 | Accepts external data? | Not today |
| 6–8 | Returns client ID / user ID / status? | Not verifiable (code missing). The lost L4a design returned 201 with `data.approval_status = "pending"` + profile |
| 9 | Related records in one request? | Not available. The admin flow creates `portal_clients` then `portal_client_access` rows separately |
| 10 | Client table | `portal_clients` (login account + company fields in one row) |
| 11 | User account table | Same `portal_clients` (guard `portal_clients`). `users` = staff only |
| 12 | Separate company table? | Not for the portal. Department client tables exist: `clients` (trademark), `pt_clients`, `li_clients`, `acc_clients` |
| 13 | Client ↔ user link | `portal_client_access(portal_client_id, department, department_client_id)`, granted by staff |
| 14 | Extra tables needed? | None for a minimal registration. Access rows are staff work after approval |
| 15 | Mandatory columns | DB NOT NULL without default: `username`, `email`, `password` |
| 16 | Unique constraints | `portal_clients.username` UNIQUE, `portal_clients.email` UNIQUE (soft-deleted rows still count); `portal_client_access` unique (client, department, department_client_id) |
| 17 | IDs auto? | Yes, `bigint` auto-increment (`$table->id()`) |
| 18 | Client type / registration status | `status` boolean (default **true** in DB); `email_verified` boolean (default false). No client-type column on `portal_clients` in current migrations |
| 19 | Existing registration used by another app? | Only staff creation (`ClientManagementController@store`, web) |
| 20 | Reusable externally? | No (web session + CSRF + staff auth, returns redirects) |
| 21 | Existing validation | Admin store rules (section J) |
| 22 | Duplicate emails | `unique:portal_clients,email` rule + DB unique index |
| 23 | Duplicate company names / reg. numbers | Not handled: no uniqueness on `company_name`; no registration-number column |
| 24 | Email verification | Not required in code; admin flow sets `email_verified = true` |
| 25 | Admin approval | Admin chooses `status` on create. For self-registration the portal promises "awaiting approval", so Laravel must save `status = false` (not implemented) |

---

## E. Database Structure (from migrations, `Modules/ClientPortal/Database/Migrations`)

`portal_clients`: `id` bigint PK; `username` varchar UNIQUE NOT NULL; `email` varchar UNIQUE NOT NULL; `password`
varchar NOT NULL (bcrypt via `Hash::make`); `phone`, `company_name`, `company_logo`, `contact_person`, `country`,
`city` varchar NULL; `address` text NULL; `language` varchar default `en`; `status` bool default true;
`email_verified` bool default false; `email_verification_token`, `email_verified_at`, `last_login_at`,
`last_login_ip`, `remember_token`, timestamps, `deleted_at` (soft delete).
Added later: `whatsapp_number`, `whatsapp_url`, `whatsapp_enabled` (default true), `applicant_name` (500),
`applicant_address` text, `representative_name`, `representative_title`, `gpoa_allowed` (default false).
Model `Modules/ClientPortal/Entities/PortalClient.php`: `SoftDeletes`; `$fillable` includes all of the above incl.
`status`; `$hidden` = `password`, `remember_token`, `email_verification_token`.

`portal_client_access`: FK `portal_client_id` → `portal_clients` (cascade), `department` enum (trademark, patent,
litigation, + accounting later), `department_client_id`, `has_access`, `granted_by` → `users`.

---

## F. Registration Field Mapping

Portal source: `frontend/app/register/page.tsx` (New Client tab) → `frontend/app/api/auth/client-register/route.ts`.

| No. | Portal field (state → JSON) | Laravel table | Laravel column | Required (portal / DB) | Validation (portal) | Transform | Verified |
|---|---|---|---|---|---|---|---|
| 1 | Full Name (`name` → `fullName`) | portal_clients | `contact_person` | Yes / No (nullable) | 2–255 chars | rename | Yes (column) |
| 2 | Username (`username`) | portal_clients | `username` | Yes / Yes, UNIQUE | `^[A-Za-z0-9_-]{1,255}$` | none | Yes |
| 3 | Company Name (`company` → `companyName`) | portal_clients | `company_name` | Yes / No | 1–255 | rename | Yes |
| 4 | Email (`email`) | portal_clients | `email` | Yes / Yes, UNIQUE | regex, lowercased, ≤255 | lowercase | Yes |
| 5 | Phone (`dialCode` + `localPhone` → `phone`) | portal_clients | `phone` | Yes / No | E.164 `^\+[1-9]\d{6,14}$` (≤16 chars) | join dial code + digits | Yes (admin rule max 20 fits) |
| 6 | Country (`countryIso2` → `country`) | portal_clients | `country` (varchar) | Yes / No | 1–100 | ISO2 → English name from static `src/lib/countries` | Column yes; **not checked against Laravel `countries` table** |
| 7 | Address (`address`) | portal_clients | `address` (text) | Yes / No | 1–500 | none | Yes |
| 8 | Password (`password`) | portal_clients | `password` | Yes / Yes | min 8 (server); UI also needs letters+numbers+symbols, not name/email | Laravel must `Hash::make` | Yes (column) |
| 9 | (none) → `password_confirmation` | — | — | Laravel rule only (lost design) | copied from password on the server | derived | No (no confirm field in UI) |
| 10 | Tab New/Existing (`kind`) | — | **no destination** | — | — | not sent | n/a |
| 11 | (not sent) | portal_clients | `status` | DB default true | — | Laravel must force `false` | **Missing logic** |

Laravel columns the form does not collect (all nullable): `city`, `language`, `whatsapp_*`, `applicant_*`,
`representative_*`, `company_logo`. Existing Client tab uses Supabase `auth.signUp` + `company-registration`
invitation claim; it does not touch Laravel.

---

## G. Proposed Registration Workflow (target, not current state)

1. `/register` New Client → client-side Zod + E.164 + password-strength checks; button disabled while sending.
2. `POST /api/auth/client-register` (exists): per-IP limit, 8 KB body cap, Zod, field rename.
3. `laravelClientRegister` → `laravelClientForm` (exists): signed POST, 15 s timeout, no retry.
4. Laravel `api.integration` → **`clientRegister` (missing)**: validate, `PortalClient::create([... 'status' => false,
   'password' => Hash::make(...)])`, optional staff notification, 201 envelope.
5. Portal maps 201 → "awaiting approval" message on `/login`; 422 → field errors; 429 → retry-after; else 503.
6. Staff approve in Laravel admin (set `status = true`, grant department access).
7. **Open decision:** how the approved client gets a portal login (Supabase invite + `client_laravel_links`, T07).

---

## H. GET Request Specification (verified in code, all signed, `throttle:60,1`)

Envelope: `{ success, status, message, data, errors }`.

| Endpoint | Params | `data` shape | Portal usage for registration |
|---|---|---|---|
| `GET /api/external/sources` | none | `[{ key, label }]` | Feature detection (`laravelSourceKeys`) |
| `GET /api/external/data?source=countries` | `source` | `[{ id, country_name, code, languages }]` (not deleted, by name) | Optional: replace static country list |
| `GET /api/external/data?source=client_types` | `source` | `[{ id, type_client_name, created_at }]` | No portal field today |
| `GET /api/external/data?source=departments` | `source` | `[{ id, department_name, created_at }]` | No portal field today |
| `GET /api/external/data?source=categories` | `source` | `[{ id, category_name, created_at }]` | No portal field today |
| `GET /api/external/clients` | none | `[{ id, client_name, department }]` (department clients) | Not for self-registration |

Not available: any GET to check whether an email or username is already a portal client (`portal_clients` is not
a source on `laravel11`). Duplicate checks therefore rely on Laravel's POST validation.

---

## I. POST Request Specification

**Not available on the current Laravel.** The portal already sends this (built against the lost L4a design;
verified from portal code):

```http
POST {LARAVEL_API_URL}/api/external/client/register
Accept: application/json
Content-Type: application/json
X-API-KEY: <from env>
X-TIMESTAMP: <unix seconds>
X-NONCE: <32 hex chars>
X-SIGNATURE: <base64 RSA-SHA256 of "POST\n/api/external/client/register\n<ts>\n<nonce>\n<sha256hex(body)>">

{ "username": "acme_ip", "email": "owner@acme.example", "password": "********",
  "password_confirmation": "********", "contact_person": "Jane Doe", "company_name": "ACME LLC",
  "phone": "+966501234567", "country": "Saudi Arabia", "address": "Street, building, city, postal code" }
```

Responses the portal already handles: 200/201 → ok (uses `message`); 422 → `errors{field:[msg]}` mapped to form
fields (`contact_person`→`fullName`, `company_name`→`companyName`, `phone`→`localPhone`); 429 →
`meta.retry_after`; anything else (401/403 integration refusal, 404, 5xx, timeout) → 503 "Registration is
temporarily unavailable." The portal does not read a returned client ID.

Unverified (needs the Laravel method): exact 201 body, ID returned, transaction use, staff notification.

---

## J. Validation Requirements

**Portal (exists):** browser Zod (`register/page.tsx`) + server Zod (`client-register/route.ts`): required fields,
email regex, E.164 phone, username `alpha_dash`-style, password ≥ 8 (UI also: letters+numbers+symbols, not
containing name/email — browser only), country required, address ≤ 500, body ≤ 8 KB, per-IP limit, button
disabled while busy. Gaps: no confirm-password field; strong-password rule not enforced server-side.

**Laravel (verified existing rules, admin web create only):** `username` required|string|max:255|unique;
`email` required|email|max:255|unique; `password` required|min:8; `company_name` nullable|max:255;
`contact_person` required|max:255; `phone` nullable|max:20; `status` required|boolean.
No rules exist for `country`/`address` (columns are nullable). No company-name or registration-number uniqueness.
The new `clientRegister` must be the authoritative validator and must ignore `status` and other privileged fields.

---

## K. Security Assessment

| # | Item | Status |
|---|---|---|
| 1–3 | Private key / API key only server-side | OK: `laravel-api.ts` is server-only; no `NEXT_PUBLIC_` vars; browser sees only `{ ok, message }` or field errors |
| 4 | Existing auth reused | OK: same signer for all calls |
| 5 | Input validation | Portal OK; Laravel side missing |
| 6 | Duplicate registration | DB unique on email/username; no company duplicate check |
| 7 | Unauthorized account creation | Endpoint is public by nature. Laravel **must** force `status = false`; otherwise a self-registered account is active immediately (DB default is `true`) |
| 8 | Sensitive data | Password bcrypt in Laravel (when built); HTTPS required by `laravelConfig` except localhost |
| 9 | Logging | OK: body never logged; Laravel messages logged truncated to 200 chars server-side |
| 10 | Timeouts | 15 s abort → 503. Risk: Laravel may have saved the row before the timeout; a retry then gets "email taken" |
| 11 | Duplicate POSTs | Button disabled; no retry; no idempotency key (unique index is the backstop) |
| 12 | Transactions | Admin create has no `DB::transaction`; register: unknown (missing) |
| 13 | Error leakage | OK: 5xx/401/403 never passed to the browser |

Other risks: (a) Laravel `throttle:60,1` is per caller IP, and all portal traffic leaves from Amplify, so one
shared budget of 60 requests/min covers every portal visitor (capacity risk at 100,000 users). (b) Portal
`strictLimiter` is in-memory per instance. (c) No CAPTCHA/bot check on a public account-creation form.
(d) Open item from PROGRESS: rotate `LARAVEL_API_PRIVATE_KEY` (exposed in a tool output 2026-12-16).
(e) `laravelPortalUsernameTaken` fails closed on `laravel11`, so staff username saves fail (T04 open item).

---

## L. Missing Components

1. **Laravel `ExternalDataController::clientRegister`** (validation, `status=false`, `Hash::make`, 201 envelope, optional staff notification, ideally in a transaction).
2. **Committed Laravel route** `POST /client/register` (today an uncommitted diff that also declares 7 routes with no methods → 500).
3. **Laravel feature tests** for register (the L4a tests were lost with the commits).
4. **Production Laravel deployment** of the route (aipterp.com returned 404 for client routes on 2026-12-17).
5. **Decision:** portal login for Laravel-registered clients under Supabase client login (invite after approval? automatic link via `client_laravel_links`?).
6. Optional: GET for email/username availability; Laravel `countries` as the country list; confirm-password field; server-side strong-password rule.
7. A non-production Laravel target for live tests (local `127.0.0.1:8000` + `aipt_testing` exist; mail must be `array`/`log`).

---

## M. Implementation Plan (not started; each step needs approval)

1. **Portal form:** keep `register/page.tsx`; optional confirm-password field (UI only).
2. **Frontend validation:** reuse existing Zod; optionally share the strong-password rule (`src/lib/auth/password-rules.ts`) with the server route.
3. **Server API:** keep `/api/auth/client-register`; no new endpoint.
4. **Integration reuse:** keep `laravelClientRegister` / `laravelClientForm`; no new signer.
5. **GET reference data (optional):** countries via `laravelSourceRows('countries')` with cache; fall back to static list.
6. **POST registration (Laravel, separate approval for `D:\AIPT`):** add `clientRegister`; commit only the `register` route (or all 8 once each method exists).
7. **Backend validation:** rules in section J + `alpha_dash` username, `confirmed` password; ignore privileged fields.
8. **Persistence:** `PortalClient::create` with `status=false`, `email_verified=false`, `language='en'`; `DB::transaction` if notifications/logs are added.
9. **Response:** 201 `{ success, status, message, data: { approval_status: 'pending', id } }`; no hashes.
10. **Errors:** 422 with `errors`; 429 with `meta.retry_after`; portal mapping already exists.
11. **Testing:** section N, then staging, then production deploy with approval.

Files a future implementation would touch:
- Laravel (needs explicit approval): `routes/api.php`, `app/Http/Controllers/ExternalDataController.php`, `tests/Feature/ExternalClientPortalAuthTest.php` (new or restored), `docs/external-api/README.md`.
- Portal (small or none): `frontend/app/register/page.tsx` (optional confirm field), `frontend/app/api/auth/client-register/route.ts` (only if the response contract changes), `backend/supabase/tests/l3a-local/laravel-api-test.cjs` (register cases), `docs/PROGRESS.md`.

---

## N. Testing Plan

| Test | How | Safe without production records? |
|---|---|---|
| Successful registration | Laravel feature test (`DatabaseTransactions`, `aipt_testing`, `Notification::fake`) | Yes |
| Missing required fields | Portal route unit test (mock Laravel) + Laravel feature test | Yes |
| Invalid email / phone | Portal Zod tests + Laravel 422 test | Yes |
| Duplicate email / username | Laravel feature test | Yes |
| Duplicate company | Document: not enforced (decision needed) | Yes |
| Invalid API credentials / bad signature | Laravel middleware test; portal maps to 503 | Yes |
| Unauthorized (no headers) | Laravel test → 401 | Yes |
| Laravel validation errors → form fields | Portal route test with mocked 422 | Yes |
| Network timeout / unreachable | Portal test with mocked fetch | Yes |
| Server error 500 | Portal test with mocked 500 | Yes |
| Duplicate submission | UI check (button disabled) + second POST → 422 | Yes (test DB) |
| Persistence (`status=false`, hashed password) | Laravel feature test asserts row | Yes |
| End-to-end via `localhost:3000` → local Laravel | Creates a real row in the local dev DB | Only with approval; use `@example.test`, `MAIL_MAILER=log` |
| Production | Not allowed | — |

---

## O. Final Readiness Assessment

**NOT READY.**

Evidence:
- `D:\AIPT` `laravel11` has no `clientRegister` method; `grep` of the whole tree (excluding vendor) and of every
  local and remote ref finds none. The route exists only in an uncommitted `routes/api.php` diff.
- The L4a Laravel commits are gone from the repo; production returned 404 for client routes (2026-12-17).
- Laravel's only client-creation path is the staff web form, which an external portal cannot use.
- The portal side (form, Zod, route, signed POST, error mapping) is complete and reusable, so once Laravel exposes
  a working `POST /client/register` with the input in section I, little or no portal change is needed.
- Separate open decision: how a Laravel-registered client gets a portal login under Supabase client login (T06).
