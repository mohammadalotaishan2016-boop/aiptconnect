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
