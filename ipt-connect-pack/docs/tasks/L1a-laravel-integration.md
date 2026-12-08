# UPDATED PROJECT INSTRUCTIONS
# LOCALHOST FIRST — LARAVEL ARTISAN SERVER
# LARAVEL → NEXT.JS / MERN INTEGRATION
# GET-ONLY | READ-ONLY | PRESERVE EXISTING CODE

## 1. CURRENT DEVELOPMENT PRIORITY

IMPORTANT: LOCAL DEVELOPMENT ONLY.

We will first integrate and test the existing Laravel application with the existing Next.js application using the Laravel Artisan development server.

Do NOT use XAMPP Apache as the primary Laravel API server during this phase.

Do NOT use this URL for the current integration:

`http://localhost/AIPT/public/api/external/clients`

The primary and approved local Laravel API endpoint for this development phase is:

`http://127.0.0.1:8000/api/external/clients`

## 2. PROJECT DIRECTORIES

Laravel:

`D:\AIPT`

Next.js:

`D:\aiptconnect\frontend`

Next.js dashboard:

`http://localhost:3000/admin/external-clients-`

Laravel development server:

`http://127.0.0.1:8000`

Laravel API endpoint:

`http://127.0.0.1:8000/api/external/clients`

## 3. START LARAVEL USING ARTISAN

Use the existing Laravel project.

Start the local development server from:

`D:\AIPT`

Command:

`php artisan serve --host=127.0.0.1 --port=8000`

Do not change the existing Laravel application configuration unnecessarily.

Verify that the Laravel server is running before testing the API.

Do not start a second server if port 8000 is already occupied.

If port 8000 is occupied, inspect the existing process and report the issue. Do not terminate unrelated processes without approval.

## 4. POSTMAN VERIFICATION

Preserve the existing successful Postman request and RSA-SHA256 signing script.

Test:

`GET http://127.0.0.1:8000/api/external/clients`

Required headers:

- Accept: application/json
- X-API-KEY
- X-TIMESTAMP
- X-NONCE
- X-SIGNATURE

Preserve the existing canonical signing format:

GET
/api/external/clients
TIMESTAMP
NONCE
SHA256_EMPTY_BODY

No trailing newline after the final hash.

Generate a fresh timestamp and nonce for every request.

Do not change the existing API authentication middleware.

Expected successful result:

HTTP 200 OK

Use the actual Laravel response. Do not invent or fabricate records.

## 5. NEXT.JS LOCAL CONFIGURATION

Inspect the existing environment variable names before making changes.

The intended local configuration is:

`LARAVEL_API_URL=http://127.0.0.1:8000`

`LARAVEL_API_PATH=/api/external/clients`

`NEXT_PUBLIC_SITE_URL=http://localhost:3000`

Use the existing Supabase development configuration.

Keep RSA private keys server-side only.

Do not put private keys or service-role keys in NEXT_PUBLIC variables.

Do not create duplicate environment variables.

Do not replace existing working configuration without technical justification.

## 6. FIX THE CURRENT ERROR

Investigate and fix:

`External data connection is misconfigured.`

Find the exact source code that generates the error.

Verify:

1. Whether LARAVEL_API_URL is being read.
2. Whether LARAVEL_API_PATH is being read.
3. Whether the API URL is constructed correctly.
4. Whether RSA private key configuration is present.
5. Whether the private key can be loaded.
6. Whether the signing process matches Laravel.
7. Whether the Next.js server can reach 127.0.0.1:8000.
8. Whether the API returns HTTP 200.
9. Whether the JSON response is parsed correctly.
10. Whether the frontend receives the actual records.

Do not merely hide the error.

Fix the actual root cause.

## 7. LOCAL NETWORK REQUIREMENT

Both applications are running on the same development computer.

Laravel:

`http://127.0.0.1:8000`

Next.js:

`http://localhost:3000`

The Next.js server-side process must call Laravel using:

`http://127.0.0.1:8000/api/external/clients`

Do not call Laravel directly from browser JavaScript using the private key.

Do not route this local request through a remote Supabase Edge Function.

Do not assume that a cloud service can access the developer's localhost.

## 8. EXISTING PAGE

Use the existing page:

`http://localhost:3000/admin/external-clients-`

Do not create another page.

Do not change the existing URL.

Do not replace the entire page.

Preserve all existing UI, authentication, permissions, components, and functionality.

Display actual Laravel client records using the existing JSON response structure.

## 9. STRICT READ-ONLY POLICY

Only GET requests for business data retrieval.

No POST, PUT, PATCH, DELETE.

No INSERT, UPDATE, DELETE SQL.

No Laravel business record modifications.

Preserve the existing RSA authentication and approved security metadata behavior.

## 10. PRODUCTION PROTECTION

Do not access or modify production.

Do not modify AWS Amplify production variables.

Do not modify live Laravel at aipterp.com.

Do not modify production Supabase configuration.

Do not deploy.

This phase is exclusively local development.

## 11. REQUIRED TESTS

Verify in this order:

1. Laravel Artisan server starts successfully.
2. `http://127.0.0.1:8000/api/external/clients` is reachable.
3. Postman RSA authentication succeeds.
4. Laravel returns HTTP 200.
5. Laravel returns valid JSON.
6. Next.js reads the local environment variables.
7. Next.js server-side API successfully calls Laravel.
8. Next.js receives the actual JSON records.
9. The existing External Clients page displays the records.
10. Existing functionality remains intact.

Report the actual status codes and results.

Do not claim a test passed unless it was actually executed.

## 12. FIRST ACTION — READ-ONLY INSPECTION

Before changing any files:

- Inspect Laravel routes.
- Inspect ExternalDataController.
- Inspect AuthenticateApiIntegration middleware.
- Inspect existing Postman signing implementation if available.
- Inspect Next.js External Clients API route.
- Locate the exact misconfiguration error.
- Inspect `.env.local` variable names without printing secrets.
- Inspect current Git status.

Present the root cause and minimum proposed changes.

STOP and wait for approval before modifying source code.

FINAL OBJECTIVE:

Retrieve real Laravel data through:

`http://127.0.0.1:8000/api/external/clients`

and display it on:

`http://localhost:3000/admin/external-clients-`

$headers = [
    'Accept' => 'application/json',
    'X-API-KEY' => $apiKey,
    'X-TIMESTAMP' => $timestamp,
    'X-NONCE' => $nonce,
    'X-SIGNATURE' => base64_encode($rawSignature),
];

LOCAL DEVELOPMENT ONLY. PRESERVE ALL EXISTING CODE AND PRODUCTION.
---

## 13. STATUS AND RESULTS (updated 2026-12-08)

**Status:** implemented locally. Not deployed. Laravel API middleware unchanged.

**Branches and commits**
- Next.js (`D:\aiptconnect`, branch `task/t14a-external-fix`):
  `9a2273b` local Laravel route, `ce37189` route reuses `requireRole`, `2683c4a` new table UI and hidden 5xx details.
- Laravel (`D:\AIPT`, branch `task/l1a-external-sql-fixes`): `644f35f47` SQL column fixes (SELECT only).

**Root cause (section 6)**
- The page called the remote Supabase Edge Function, which cannot reach `127.0.0.1:8000`.
- No Next.js server code read `LARAVEL_API_*`.
- `LARAVEL_API_URL` pointed at XAMPP (`localhost/AIPT/public`).

**What changed**
- `frontend/app/api/admin/external-clients/route.ts`: server-only, active administrator only, GET only, signed with RSA-SHA256.
  - Only accepts an `http` base on `127.0.0.1` or `localhost`.
  - `source=all` calls `/api/external/clients`; other sources call `/api/external/data?source=X`.
  - Laravel 5xx details (SQL, DB host) are logged on the server only. The browser gets a friendly 502.
- `frontend/app/admin/external-clients/page.tsx`: MUI table with search, sorting, pagination (25/50/100) and Excel/PDF export via the existing `DataTransfer`.
- `frontend/.env.local` (not committed): `LARAVEL_API_URL=http://127.0.0.1:8000`, `LARAVEL_API_PATH=/api/external/clients`. Key and private key are server-only.
- Laravel `ExternalDataController` column fixes (SQLSTATE 42S22):

| Source | Was | Now |
|---|---|---|
| litigation_clients | `li_countries.country_name` | `li_countries.name` |
| patent_clients | `pt_countries.country_name` | `pt_countries.name` |
| categories | `category_name`, `deleted_at` | `name as category_name`, no soft-delete filter (no such column) |
| sec_tickets | `category` | join `categories` on `category_id`, `categories.name` |

**Required tests (section 11), actual results**

| # | Test | Result |
|---|---|---|
| 1 | Artisan server starts | Pass (running on :8000) |
| 2 | `/api/external/clients` reachable | Pass |
| 3 | RSA authentication | Pass by Node signed-request script; Postman not run by me |
| 4 | Laravel HTTP 200 | Pass: `/clients` and all 31 `/data` sources |
| 5 | Valid JSON | Pass |
| 6 | Next.js reads env variables | Pass (route reaches Laravel config checks) |
| 7 | Next.js route calls Laravel | Partly: route returns 401 without login; with login not run |
| 8 | Next.js receives records | Not run (needs administrator login) |
| 9 | Page displays records | Not run (needs administrator login); page returns 307 to /login without login |
| 10 | Existing features intact | `tsc` clean for changed files; no other code changed |

**Still to do (user)**
- Open `http://localhost:3000/admin/external-clients` logged in as administrator. Check the records, search, sort, pagination, and the Excel and PDF downloads.
- Run the Postman request.

**Open decisions**
- `pt_clients` has `deleted_at`, but the patent queries do not filter it, so soft-deleted patent clients still appear. Add the filter?
- Should the sidebar hide `/admin/*` links from sub_administrator?
- The `aipt-external-clients` Edge Function is no longer used by this page. Keep it or remove it later?


Gumana ito: nag-load ang pekeng 2048-bit key mula sa .env.production. Ise-commit ko na at isusulat sa PROGRESS.

Bash Record L1b in PROGRESS and commit
IN
cd /d/aiptconnect && cat >> docs/PROGRESS.md <<'EOF'

## L1b: production prep for External Data (2026-12-08, branch: task/l1b-production-external)
**Decisions (user):**
- Blank `allowed_ips` on the production Laravel integration. Protection comes from the API key, the RSA signature, the 120s timestamp and the nonce.
- Plan approved.
**Done:**
- `route.ts`: accepts `https://` for any host, or `http://` on 127.0.0.1/localhost only. Error text is generic; details are logged server-side.
- `amplify.yml`: writes `LARAVEL_API_URL/PATH/KEY/PRIVATE_KEY` to `.env.production` only if set (server-only, never NEXT_PUBLIC).
**Tests:**
- YAML parses.
- tsc clean.
- Route returns 401 and the page 307 without login.
- Simulated the amplify.yml write with a FAKE RSA key, loaded through `@next/env`, and the key parsed.
**User actions (not done by Claude):**
1. Amplify Console, on a preview branch first, set:
   - `LARAVEL_API_URL` = the https URL of aipterp.com
   - `LARAVEL_API_PATH` = `/api/external/clients`
   - `LARAVEL_API_KEY`
   - `LARAVEL_API_PRIVATE_KEY` (one line with `\n`)
2. On production Laravel, deploy `ExternalDataController` (commits `644f35f47` and `6c3d96e4c`) and leave the integration's `allowed_ips` blank.
3. Test the preview, then merge to main. Remove the `aipt-external-clients` Edge Function only after production works.
EOF
git add frontend/app/api/admin/external-clients/route.ts amplify.yml docs/PROGRESS.md && git commit -q -m "L1b: allow https Laravel URL in production; pass LARAVEL_API_* to SSR via amplify.yml

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>" && git log --oneline -1 && git show --stat HEAD | tail -4

OUT
warning: in the working copy of 'docs/PROGRESS.md', LF will be replaced by CRLF the next time Git touches it
warning: in the working copy of 'frontend/app/api/admin/external-clients/route.ts', LF will be replaced by CRLF the next time Git touches it
150a335 L1b: allow https Laravel URL in production; pass LARAVEL_API_* to SSR via amplify.yml
 amplify.yml                                      |  5 +++++
 docs/PROGRESS.md                                 | 21 +++++++++++++++++++++
 frontend/app/api/admin/external-clients/route.ts | 14 ++++++++++----
 3 files changed, 36 insertions(+), 4 deletions(-)
Handa na ang code para sa production ng External Data, pero hindi pa ito gagana sa live hangga't hindi naitatakda ang mga Amplify value at ang Laravel sa ibaba. Commit 150a335 sa branch na task/l1b-production-external. Hindi ko ito pinush, at walang na-deploy.

Mga binago

route.ts:
Tumatanggap na ito ng https:// na Laravel URL para sa production. Ang http:// ay pinapayagan pa rin para sa 127.0.0.1 at localhost, para sa local.
Pangkalahatan na ang mga mensahe ng error sa browser, at sa server log napupunta ang detalye.
Mananatiling GET lang at administrator lang.
amplify.yml: isinusulat na ang apat na LARAVEL_API_* sa .env.production kapag may laman ang mga ito. Server-only ang mga ito, hindi NEXT_PUBLIC. Kung wala pang value, hindi masisira ang build; ang lalabas lang sa page ay "External data is not configured yet."
Mga test na pinatakbo

Valid ang YAML ng amplify.yml, at walang error sa type check.
Kapag walang login, 401 ang route at 307 papuntang /login ang page.
Sinubukan ko ang pagsulat ng amplify.yml gamit ang pekeng RSA key. Nabasa ito ng Next.js at tama ang pagka-load ng key.
Hindi pa nasusubukan: ang tawag sa totoong aipterp.com. Kailangan muna ang mga hakbang sa ibaba.
Mga kailangan mong gawin (wala akong access, at hindi ko ito dapat galawin)

Amplify Console, sa isang preview branch muna, hindi sa main. Itakda ang:
LARAVEL_API_URL: ang https:// URL ng aipterp.com
LARAVEL_API_PATH: /api/external/clients
LARAVEL_API_KEY
LARAVEL_API_PRIVATE_KEY: isang linya na may \n, kapareho ng nasa .env.local
Production Laravel:
I-deploy ang mga pagbabago sa ExternalDataController (commits 644f35f47 at 6c3d96e4c).
Iwanang blangko ang allowed_ips ng integration, ayon sa desisyon mo.
Subukan ang preview, saka i-merge sa main. Tanggalin lang ang Edge Function na aipt-external-clients kapag gumagana na ito sa production.
Na-record na sa PROGRESS.md ang mga desisyon at ang mga hakbang na ito.
## L1c: client Requirements page from Laravel (2026-12-08, branch: task/l1c-client-requirements-laravel)

**Decisions (user):**
- `/client-dashboard/requirements` uses Laravel requirements instead of Supabase, locally first and then in production.
- Laravel has no services table, so the **Service filter is hidden**. It comes back when Laravel has services.
- The PDF download uses an **A4 portrait** layout.

**Data flow (GET only):**
1. The browser calls `GET /api/client/requirements` (Next.js server route).
2. The route allows an administrator, or a client with `requirements.view` (the shared permission map).
3. The route makes 3 signed Laravel calls in parallel:
   `/api/external/data?source=requirements`, `source=countries`, `source=procedures`.
4. The route returns `{ data, countries, procedures }`:
   - Requirements are linked to countries and procedures by name (case-insensitive), because Laravel returns names only.
   - Country shows **All countries** plus every Laravel country.
   - Procedure shows **All procedures** plus every Laravel procedure.

**Files:**
- `frontend/src/lib/laravel-api.ts`: the shared signed Laravel GET, used by the admin External Data route and the client route.
- `frontend/app/api/client/requirements/route.ts`: the new client route.
- `frontend/app/client-dashboard/requirements/page.tsx`: Service filter hidden; full Laravel country and procedure lists; A4 PDF.
- `frontend/src/lib/table-files.ts`: the shared `printHtml()` print step, also used by `exportTable` (other exports are unchanged).
- `frontend/scripts/client-requirements-laravel-check.cjs`: a browser check for a real client login. Credentials come only from env vars.

**PDF (A4 portrait):**
- Times New Roman, black text, #17a2b8 accents.
- One block per requirement: countries, procedure, bullet items.
- Blocks never split across pages.
- "Download all as PDF" lists the active filters; the per-card "Download PDF" prints one requirement.

**Errors:**
- With no session, the route returns 401 and the page redirects to `/login`.
- If Laravel is unreachable, the page shows "Unable to reach the Laravel API. Please try again later." with Retry.
- Laravel 5xx details are logged server-side only.
- An empty list shows "No requirements are available yet." instead of a filter message.

**Tests (local, 2026-12-08):**
- Signed calls to local Laravel all returned 200: requirements 20 rows, countries 20, procedures 20 (seed data, no cap in the query).
- All 20 requirements matched a Laravel country and procedure by name.
- `tsc --noEmit` passed with 0 errors, and `next build` succeeded.
- Without login: the route returns 401 and the page returns 307 to `/login`.
- **Not yet run:** a real client login. Run `node scripts/client-requirements-laravel-check.cjs` with `CHECK_CLIENT_EMAIL` and `CHECK_CLIENT_PASSWORD` set (and `CHECK_ORIGIN=http://localhost:3000`).

**Open items:**
- Laravel `requirments.approval_status` (pending, approved, disapproved) is not filtered, so clients also see pending and disapproved rows. Should only "approved" be shown? That needs a Laravel query change and deploy.
- Laravel has no `client_visible` flag, and no country flag image.
- "Manage records" on this page still edits Supabase requirements.
- Production needs the L1b steps (Laravel `ExternalDataController` deployed on aipterp.com, Amplify `LARAVEL_API_*` set).
