# L1a-online: Laravel External API → Next.js (production `aipterp.com`)
# RSA-SHA256 | Key rotation | Local first | Production read-only until approved

Validated: 2026-12-09. No production data, keys, or config were changed.
No secrets appear in this file (fingerprints only).

---

## 1. RESULT IN ONE LINE

| Target | Result |
|---|---|
| Local Laravel `http://127.0.0.1:8000/api/external/clients` | **HTTP 200**, 60 clients, with the new key pair |
| Next.js server signer (`laravelGet`) → local Laravel | **200** for `all` and `acc_transactions` |
| Production `https://aipterp.com/api/external/clients` | **HTTP 401 `Invalid signature.`** The API key is accepted, but our private key does not match the public key on that row |

Production works only after the new **public** key is registered on production (section 7, needs approval).

---

## 2. ROOT CAUSE OF THE PRODUCTION 401

1. The production server accepted `X-API-KEY`. The 401 came from the signature check, not from `Invalid API key.`.
2. The local DB has the same production API key (ending `…cce7`) on row `id=1 name=partner`.
   That row's public key fingerprint is **`3becb62dc6fdd7aa…`**.
3. `frontend/.env.local` was signing with a different key, fingerprint **`70892fcef6fa4e0e…`**.
   That key belongs to the local row `id=3 name=Postman Local`.
4. Laravel checks the signature with the **row's** public key. A different key pair always fails.

**Root cause:** key-pair mismatch. The code is fine: the canonical string, path, body hash, and algorithm match on both sides (section 3).
We do not hold the private key for `3becb62d…`. The key pasted into ChatGPT is treated as **compromised**, so it is never reused.

> This assumes production's `partner` row holds the same public key as the local copy. Confirm it with the read-only SELECT in section 7, step 1.

---

## 3. LINE-BY-LINE CHECK (Laravel vs Next.js)

| Item | Laravel `AuthenticateApiIntegration.php` | Next.js `frontend/src/lib/laravel-api.ts` | Match |
|---|---|---|---|
| API key | `where api_key = X-API-KEY and is_active = true` | `X-API-KEY` from `LARAVEL_API_KEY` | ✅ |
| Public key source | `api_integrations.public_key` on that row | n/a | ✅ |
| Timestamp | digits only, `abs(now - ts) <= 120` s | `Math.floor(Date.now()/1000)` | ✅ |
| Nonce | required; cache key `api_nonce:{id}:{nonce}`, 5 min, stored **after** a valid signature | `randomBytes(16).hex` per call | ✅ |
| Method | `$request->method()` → `GET` | `'GET'` | ✅ |
| Path | `'/' . ltrim($request->path(), '/')` → `/api/external/clients` | `upstreamUrl.pathname` → `/api/external/clients` | ✅ (both at domain root) |
| Body hash | `hash('sha256', getContent())` | `sha256('')` = `e3b0c442…7852b855` | ✅ |
| Join | `implode("\n", …)`, no trailing newline | `.join('\n')`, no trailing newline | ✅ |
| Algorithm | `openssl_verify(…, OPENSSL_ALGO_SHA256)` | `createSign('RSA-SHA256')` | ✅ |
| Signature encoding | `base64_decode($sig, true)` (strict) | `sign(…, 'base64')` | ✅ |
| Key format | OpenSSL PEM, SubjectPublicKeyInfo | PKCS#8 PEM | ✅ |
| IP allowlist | after the nonce; `allowed_ips` split by comma or space; `$request->ip()` | n/a | ✅ (local rows: empty) |
| Server-only | n/a | `node:crypto`, no `NEXT_PUBLIC_` variables, called only from `app/api/admin/external-clients/route.ts` | ✅ |

Notes:
- The comment in the middleware says "within 5 minutes", but the code checks **120 seconds**. The code is right.
- Routes: `php artisan route:list --path=api/external` lists `api/external/clients`, `api/external/data`, and `api/external/sources`.
  Middleware: `throttle:60,1` and `api.integration` (registered in `app/Http/Kernel.php`), plus the global `throttle:api` (60 per minute per IP).
- If Laravel is ever hosted under a subfolder, Laravel still signs `/api/external/...`, but `laravel-api.ts` signs the full URL path. Both are at the domain root today.

---

## 4. KEY ROTATION (done locally)

| Item | Value |
|---|---|
| Algorithm | RSA 2048, private key in PKCS#8 PEM, public key in SPKI PEM |
| Private key | `C:\Users\engli\.aipt-keys\aipt-external-private-20261209.pem` (outside the repo, folder ACL owner-only) |
| Public key | `C:\Users\engli\.aipt-keys\aipt-external-public-20261209.pem` |
| `openssl pkey -check` | `Key is valid` |
| Fingerprint (SHA-256 of DER public key) from the private key | `1f6f90446a92f9b1d01f55830015dbcf73561fd1d05bf62fd1c02f3933502285` |
| Fingerprint from the public key | `1f6f90446a92f9b1d01f55830015dbcf73561fd1d05bf62fd1c02f3933502285` ✅ same |
| Local API key | `C:\Users\engli\.aipt-keys\local-api-key-20261209.txt` (64 hex) |

Fingerprint command:
```bash
openssl pkey -in aipt-external-private-20261209.pem -pubout -outform DER | openssl dgst -sha256
openssl pkey -pubin -in aipt-external-public-20261209.pem -outform DER | openssl dgst -sha256
```

---

## 5. LOCAL TESTS (run 2026-12-09, real results)

Local integration added: `api_integrations` **id=4**, name `Next.js local (rotated 2026-12-09)`, active, `allowed_ips` empty.
It is a new row, so rows 1 and 3 are unchanged. Local DB only (`127.0.0.1`, `aipter5_v2_apiterp`).

| Test | Expected | Actual |
|---|---|---|
| Valid API key + signature | 200 | **200** `Clients retrieved successfully`, 60 rows |
| Invalid signature | 401 | **401** `Invalid signature.` |
| Missing API key | 401 | **401** `API key is required.` |
| Expired timestamp (−200 s) | 401 | **401** `Request expired.` |
| Replayed nonce | 401 | **401** `Request replay detected.` |
| Missing nonce | 401 | **401** `Nonce is required.` |
| Next.js `laravelGet('all')` | 200 | **200**, 60 rows, keys `client_name, departments, is_duplicate` |
| Next.js `laravelGet('acc_transactions')` | 200 | **200**, 20 rows |
| `GET /api/admin/external-clients` without a session | 401 | **401** `Authentication required.` |
| `GET /admin/external-clients` without a session | redirect | **307 → `/login`** |

The response contains no secrets (envelope keys: `success, status, message, data, errors`).

Not run: logged-in admin view of `/admin/external-clients`. There are no admin test credentials in env.
Open the page as administrator to confirm the rows show.

---

## 6. EXACT WORKING REQUEST

```text
GET /api/external/clients
Accept: application/json
X-API-KEY: <api_key of the integration row>
X-TIMESTAMP: <unix seconds>
X-NONCE: <new random hex every call>
X-SIGNATURE: base64( RSA-SHA256( private_key,
  "GET\n/api/external/clients\n<X-TIMESTAMP>\n<X-NONCE>\ne3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855" ) )
```

Bash (Git Bash / Linux). On macOS, replace `base64 -w 0` with `openssl base64 -A`:
```bash
API_KEY=$(cat ~/.aipt-keys/local-api-key-20261209.txt)
TS=$(date +%s); NONCE=$(openssl rand -hex 16)
CANON=$(printf '%s\n%s\n%s\n%s\n%s' GET /api/external/clients "$TS" "$NONCE" e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855)
SIG=$(printf '%s' "$CANON" | openssl dgst -sha256 -sign ~/.aipt-keys/aipt-external-private-20261209.pem | base64 -w 0)
curl -sS http://127.0.0.1:8000/api/external/clients -H "Accept: application/json" \
  -H "X-API-KEY: $API_KEY" -H "X-TIMESTAMP: $TS" -H "X-NONCE: $NONCE" -H "X-SIGNATURE: $SIG"
```

Actual local response (first row):
```json
{ "success": true, "status": 200, "message": "Clients retrieved successfully",
  "data": [ { "client_name": "Anderson Inc 9-9-uaxj",
              "departments": [ { "department": "Accounting", "id": 11 } ],
              "is_duplicate": false } , "… 59 more" ],
  "errors": null }
```

Next.js server env (`frontend/.env.local`, git-ignored, never `NEXT_PUBLIC_`):
```env
LARAVEL_API_URL=http://127.0.0.1:8000        # production: https://aipterp.com
LARAVEL_API_PATH=/api/external/clients
LARAVEL_API_KEY=<api_key of the row>
LARAVEL_API_PRIVATE_KEY="-----BEGIN PRIVATE KEY-----\n…\n-----END PRIVATE KEY-----"
```
`.env.local` now uses the **new** key (row id=4). The old file is backed up at
`C:\Users\engli\.aipt-keys\env.local.backup-20261209`.

---

## 7. PRODUCTION CHANGE REPORT (NOT executed: waiting for approval)

**Option A (recommended): add a new integration row.** Existing callers keep working.

1. Read-only check. Save the output and do not share `public_key`:
   ```sql
   SELECT id, name, is_active, allowed_ips, last_used_at, SHA2(public_key, 256) AS pub_hash
   FROM api_integrations ORDER BY id;
   ```
2. Insert:
   ```sql
   INSERT INTO api_integrations (name, api_key, public_key, is_active, rate_limit, allowed_ips, created_at, updated_at)
   VALUES ('Next.js admin (rotated 2026-12-09)', '<new 64-hex key from: openssl rand -hex 32>',
           '<contents of aipt-external-public-20261209.pem>', 1, 60, NULL, NOW(), NOW());
   ```
3. Put the new `api_key` and the new private key in the Next.js **server** env (Amplify environment
   variables for the SSR runtime; never `NEXT_PUBLIC_`), with `LARAVEL_API_URL=https://aipterp.com`.
4. Rollback: `UPDATE api_integrations SET is_active = 0 WHERE name = 'Next.js admin (rotated 2026-12-09)';`

**Option B: replace the key on the existing `partner` row** (API key ending `…cce7`).
- Field: `api_integrations.public_key` on the row found in step 1. This **replaces** the key.
- Impact: every caller still signing with the old `partner` private key gets 401 immediately.
- ```sql
  UPDATE api_integrations SET public_key = '<new public PEM>', updated_at = NOW()
  WHERE id = <id from step 1> AND api_key = '<partner api_key>' LIMIT 1;
  ```
- Rollback: write back the old `public_key` saved in step 1, using the same UPDATE.

**Both options:**
- New public key fingerprint: `1f6f90446a92f9b1d01f55830015dbcf73561fd1d05bf62fd1c02f3933502285`.
- If `allowed_ips` is set on the production row, Amplify's outbound IPs are not fixed. Leave it empty or use a fixed egress.
- After the change, run **one** signed GET to production and expect 200.

---

## 8. OPEN ITEMS (need a decision)

1. **Production key registration:** choose Option A or B. Nothing has been written to production.
2. **Department labels:** `ExternalDataController::clients()` labels the trademark `clients` table as **"Accounting"**,
   and leaves out `acc_clients`. The live response shows only Accounting, Litigation, and Patent, never Trademark.
   `allClients()` (`/data?source=…`) already labels them correctly. This was not changed.
3. **Old keys:** treat the `70892fce…` key (local `id=3 Postman Local`) and the `3becb62d…` pair (`partner`) as
   compromised if either was the one pasted. Deactivate them once the new key is live.
4. **API key shared in chat:** the production API key (ending `…cce7`) was shared in chat. It cannot be used without
   the private key, but rotate it with Option B, or deactivate it after Option A.

## 9. FILES / DATA TOUCHED

| What | Change |
|---|---|
| `ipt-connect-pack/docs/tasks/L1a-laravelonline-integration.md` | This report |
| `frontend/.env.local` (git-ignored) | `LARAVEL_API_KEY` and `LARAVEL_API_PRIVATE_KEY` → new key (row id=4) |
| Local MySQL `api_integrations` | +1 row (id=4). No updates or deletes |
| `C:\Users\engli\.aipt-keys\` | New key pair, local API key, env backup, 2 helper PHP scripts |
| Code (Laravel or Next.js) | **None** |
| Production | **None** |

---

# ROUND 2: PRODUCTION READ-ONLY VERIFICATION (2026-12-09)

Labels: **VERIFIED** = actually run and seen. **NOT VERIFIED** = not run. **BLOCKED** = no access.
**REQUIRES APPROVAL** = a write we prepared but have not run.

## R1. Production database read-only verification: **BLOCKED**
- This machine has no production DB connection. `D:\AIPT` has only `.env` (local, `127.0.0.1`) and `.env.testing`.
  There is no SSH config, and no AWS CLI or other production DB access.
- The SELECT was **not** run on production. Nothing is guessed below.
- **Use the query in [L1a-production-dba-handoff.md](L1a-production-dba-handoff.md), Part A.** It is the final version.
  It hashes `public_key` with line breaks removed, so CRLF and LF give the same hash.
  Expected `partner` hash with that query: `c14fae3f…1f0e`. The `f9dfd26d…` value in R2 is the raw hash, which depends on line breaks.

## R2. Existing integration records: local is **VERIFIED**, production is **BLOCKED**
Local DB (same expressions as the production query):

| id | name | active | allowed_ips | SHA2(public_key) | SHA2(api_key) prefix |
|---|---|---|---|---|---|
| 1 | partner | 1 | empty | `f9dfd26ddf47f39354c78a752adefea3113234fa658e49893999f192ff1fd3dd` | `01950798c7eb94ed` |
| 3 | Postman Local | 1 | empty | `a718d944334fee8ce751cd4a8519a74a269940372db6cf3868499dd4d7f243ac` | `c997d3bbc847c9f5` |
| 4 | Next.js local (rotated 2026-12-09) | 1 | empty | `792a818242a93a594762752e9c3fdf2474d3656b82c1163409c08a755afa21a9` | `94e7abed72dff7da` |

## R3. Fingerprint comparison: **NOT VERIFIED** (needs the R1 output)
How to read the production output:
- The row with `api_key_hash16 = 01950798c7eb94ed` is the `partner` key (ending `…cce7`) that production accepted.
- If that row's `public_key_hash = f9dfd26d…`, production holds the same public key as local `partner`.
  Neither `.env.local` key pairs with it, which confirms the 401 cause.
- If the hash is different, production's `partner` holds yet another key. The fix is the same: a new integration (R8).

Note: `SHA2(public_key)` hashes the stored PEM text, including line breaks. The key fingerprint
(SHA-256 of the DER public key) is the stable identity: new key = `1f6f9044…2285`, old `.env.local` key = `70892fce…`,
local `partner` = `3becb62d…`.

## R4. New RSA key pair: **VERIFIED**
| Check | Result |
|---|---|
| `openssl pkey -check` | `Key is valid`, 2048-bit, 2 primes |
| Private key format | `-----BEGIN PRIVATE KEY-----` (PKCS#8) |
| Fingerprint from the private key | `1f6f90446a92f9b1d01f55830015dbcf73561fd1d05bf62fd1c02f3933502285` |
| Fingerprint from the public key | `1f6f90446a92f9b1d01f55830015dbcf73561fd1d05bf62fd1c02f3933502285` ✅ |
| PHP `openssl_pkey_get_public()` (what Laravel uses) | accepted |
| Local Laravel signed GET with this pair | 200 (section 5) |
| Location | `C:\Users\engli\.aipt-keys\` (outside the repo). The ACL grants access only to the owner account |
| PEM files tracked in git | 0 |
| `BEGIN PRIVATE KEY` in tracked files | 1 hit: a **comment** in `supabase/functions/aipt-external-clients/index.ts:40`, not a key |
| `NEXT_PUBLIC_LARAVEL*` references | 0 |
| Client components importing `laravel-api` | 0. It is used only by `app/api/admin/external-clients/route.ts` and `app/api/client/requirements/route.ts` (server routes) |
| `frontend/.env.local` | git-ignored |

## R5. Production API connectivity: **VERIFIED** (auth result: 401)
| Check | Result |
|---|---|
| DNS / host | `aipterp.com` → `213.165.242.8`, reachable, about 1.2 s |
| TLS certificate | **Valid**: Let's Encrypt (YR2), SAN includes `aipterp.com` and `*.aipterp.com`, valid until **2027-02-16**, verify code 0 |
| Route exists | **Yes**. `GET /api/external/clients` with no headers returns **HTTP 401** `{"success":false,"status":401,"message":"API key is required.","data":null,"errors":null}`, the Laravel middleware envelope. Unknown route `/api/external/nope` returns **404** |
| Signed request, `partner` API key + old `.env.local` private key (run earlier, once) | **HTTP 401** `Invalid signature.` |
| HTTP 200 from production | **NOT VERIFIED**. No valid signed request is possible until the key is registered |

Only 1 unsigned request was sent in this round. No invalid-signature requests were repeated.

## R6. Next.js configuration status
| Item | Status |
|---|---|
| Where signing runs | **VERIFIED**: Next.js server (`frontend/src/lib/laravel-api.ts`), called by the admin route. The page fetches `/api/admin/external-clients` |
| Supabase Edge Function `aipt-external-clients` | **VERIFIED not used by the frontend**: no reference in `frontend/app` or `frontend/src`. **No Supabase secrets are needed** for this integration |
| Local `.env.local` | **VERIFIED**: `http://127.0.0.1:8000` + new key (row id=4) |
| `amplify.yml` | **VERIFIED**: writes `LARAVEL_API_URL`, `LARAVEL_API_PATH`, `LARAVEL_API_KEY`, `LARAVEL_API_PRIVATE_KEY` (quoted) into `.env.production` at build, only if set. No `NEXT_PUBLIC_` |
| Amplify console env values (app `d3b61jf52kyhu2`) | **BLOCKED**: the AWS connector needs you to sign in again, and the AWS CLI is not installed. It is unknown whether the `LARAVEL_*` variables are set in Amplify |
| New production API key | Generated (64 hex, not printed): `C:\Users\engli\.aipt-keys\prod-api-key-20261209.txt` |

## R7. Client department mapping: **VERIFIED** (local code and response). Not changed
`ExternalDataController::clients()` (`D:\AIPT\app\Http\Controllers\ExternalDataController.php:139`), used by `/api/external/clients`:

| Source table | Label now | Expected label | Filters |
|---|---|---|---|
| `clients` (trademark) | **`Accounting`** ❌ | `Trademark` | `deleted_at IS NULL`, non-blank name |
| `li_clients` | `Litigation` ✅ | `Litigation` | same |
| `pt_clients` | `Patent` ✅ | `Patent` | same (`deleted_at` exists, type date) |
| `acc_clients` (`name`) | **missing** ❌ | `Accounting` | n/a |

- It uses `UNION ALL` and groups only by the lowercased, trimmed name. So the same name twice in one department gives `is_duplicate: true`.
- Local response: 60 groups, departments seen = Accounting, Litigation, Patent (no Trademark).
- `allClients()` (`/api/external/data?source=all`) already labels all four correctly and includes `acc_clients`.
- **Proposed fix** (separate task, after approval): in `clients()`, change `'Accounting'` to `'Trademark'` for `clients`,
  and add `UNION ALL SELECT id, name, 'Accounting' FROM acc_clients WHERE deleted_at IS NULL AND TRIM(name) <> ''`.
  Run locally first, then upload to production. Check `/admin/external-clients` (it shows `departments` joined as text).
- Production mapping: **NOT VERIFIED** (no 200 yet; production code may differ from local).

## R8. Proposed production SQL: **REQUIRES APPROVAL** (not run)
Adds one row. The `partner` row is not touched. Running it twice inserts nothing new.
```sql
-- 1. Before: run R1 and save the output (rollback reference).
-- 2. Insert:
INSERT INTO api_integrations
  (name, api_key, public_key, is_active, rate_limit, allowed_ips, last_used_at, created_at, updated_at)
SELECT 'Next.js Production', '<NEW_PRODUCTION_API_KEY>', '<CONTENTS_OF_aipt-external-public-20261209.pem>',
       1, 60, NULL, NULL, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM api_integrations WHERE name = 'Next.js Production');
-- 3. Verify (expect 1 row, public_key_hash = 792a8182…a21a9 if the PEM is stored byte-for-byte as the file):
SELECT id, name, is_active, SHA2(public_key,256) AS public_key_hash, LEFT(SHA2(api_key,256),16) AS api_key_hash16
FROM api_integrations WHERE name = 'Next.js Production';
-- Rollback (no delete needed):
UPDATE api_integrations SET is_active = 0 WHERE name = 'Next.js Production';
```
- `<NEW_PRODUCTION_API_KEY>` = contents of `C:\Users\engli\.aipt-keys\prod-api-key-20261209.txt`.
- `allowed_ips = NULL`: Amplify SSR has no fixed outbound IP, so an allowlist would block it.
- Effect: none on existing callers. Laravel looks up the row by `api_key`, so `partner` keeps working.
- Suggestion: production could use its **own** key pair instead of reusing the local one (`1f6f…`). One more `openssl genpkey`. Your choice.

## R9. Production environment variables (Amplify, server-only): **REQUIRES APPROVAL**
```env
LARAVEL_API_URL=https://aipterp.com
LARAVEL_API_PATH=/api/external/clients
LARAVEL_API_KEY=<NEW_PRODUCTION_API_KEY>
LARAVEL_API_PRIVATE_KEY=<PEM on one line with literal \n>   # e.g. awk 'NF{printf "%s\\n",$0}' aipt-external-private-20261209.pem
```
Set these in Amplify → App settings → Environment variables (branch `main`).
`amplify.yml` already copies them into `.env.production`. Never use `NEXT_PUBLIC_`.

## R9b. Approval status (2026-12-09)
- R8 / handoff Part B: **APPROVED** by the user. Ready-to-run file (contains the API key, keep private):
  `C:\Users\engli\.aipt-keys\B2-insert-nextjs-production.sql`. Self-check: `api_key_hash16 = c391f121f3ee12bf`,
  `public_key_hash = 9496e6e3…414e3`, fingerprint `1f6f9044…2285`.
- Not executed yet: there is no production DB access from this machine. The DBA runs it.
- Signed GET to production with the new key **before** the insert: **HTTP 401 `Invalid API key.`** (expected; the row does not exist yet).
- Amplify variables and deploy: **not approved**.

## R9c. v1 API key exposed, replaced with v2 (2026-12-09, local only)
- The v1 SQL file, including its API key (`api_key_hash16 = c391f121f3ee12bf`), was pasted into chat, so it is treated as **exposed**.
  The DBA has not confirmed whether v1 was run.
- **v2 prepared and VERIFIED locally** (no production contact):
  `C:\Users\engli\.aipt-keys\B2-insert-nextjs-production-v2.sql`, using a new key in `prod-api-key-20261209-v2.txt`.

  | Check | Result |
  |---|---|
  | `api_key_hash16` (new) | `987c1842a6540659`. It matches the expected-value line in the file, and differs from v1 |
  | Exposed v1 key in the v2 file | not present |
  | `public_key_hash` | `9496e6e3…414e3` (same public key as v1) |
  | Key fingerprint | `1f6f9044…2285` |
  | No private key, no COMMIT/UPDATE/DELETE, no `partner` reference | ✅ |

- The v2 file carries a guard note: if the check shows `c391f121f3ee12bf`, v1 was already committed. In that case the DBA runs `ROLLBACK` and reports back; a key replacement for that row needs a separate approval.
- The v1 files are kept until the replacement is approved (not deleted).
- The user **approved** sending v2 to the DBA (2026-12-09).
- **Production status: BLOCKED** (waiting for the DBA). The signed GET is not authorized yet.

## L. LOCAL END-TO-END VALIDATION (2026-12-09, local only, no production contact)

**Setup:**
- Real local Laravel (XAMPP DB, `http://127.0.0.1:8000`, integration id=4).
- A temporary second Next.js dev server on `127.0.0.1:3105`, with its own build folder and port, running the real page and API route.
- Supabase auth replaced by a **local stub** on `127.0.0.1:54399` that returns an active `administrator`. No cloud Supabase contact.
- Headless Chrome (Playwright).
- Afterwards: the temporary server and stub were stopped, the temporary build folder was deleted, and `next-env.d.ts` and `tsconfig.json` were restored to `HEAD`.
  The main dev server on `:3000` and `.env.local` were not touched.

### L1. Signed GET to local Laravel
| Test | Status | Result |
|---|---|---|
| Valid signed GET `/api/external/clients` (new key) | VERIFIED | 200, 60 groups |
| Bad signature / missing key / expired / replay / missing nonce | VERIFIED | 401 with the matching message (section 5) |
| `laravelGet` for all 31 dropdown sources | VERIFIED | all 200, no errors |

### L2. `/admin/external-clients` (browser)
| Test | Status | Result |
|---|---|---|
| No session: API route | VERIFIED | 401 `Authentication required.` |
| No session: page | VERIFIED | redirect to `/login` |
| Admin session: page opens | VERIFIED | no redirect |
| Loading state | VERIFIED | 8 skeleton rows, no blocking spinner |
| All clients from local Laravel | VERIFIED | `1–50 of 60`; columns No. / Client Name / Department / Duplicate |
| Department labels shown | VERIFIED | Accounting, Litigation, Patent |
| "Trademark" label present | **FAILED** | No Trademark label. Trademark clients show as "Accounting" (M1, Laravel side) |
| Search filters rows | VERIFIED | "Anderson" gives 2 rows |
| Search with no match | VERIFIED | "No records match your search." |
| Clear search | VERIFIED | all rows back |
| Sort by Client Name (ascending) | VERIFIED | 50 names in order |
| Sources: Trademark, Litigation, Patent, Accounting Clients, Accounting Transactions | VERIFIED | each `1–20 of 20` (local seed data) |
| Error state (simulated 503 on the page's API call) | VERIFIED | friendly message "Unable to reach the Laravel API…" with a **Retry** button; no blank screen |
| Retry after the error | VERIFIED | data loads again |
| Empty state (simulated empty list) | VERIFIED | "No patent clients found." |
| Invalid source (real Laravel 400) | VERIFIED | 400 with the Laravel message; no SQL or stack trace |
| API route `Cache-Control` | VERIFIED | `private, no-store` |
| Page errors | VERIFIED | none |

### L3. Credential handling
| Check | Status | Result |
|---|---|---|
| API key or private key in any HTML, JS chunk, or fetch response | VERIFIED | none found (every browser response scanned) |
| Laravel secrets in cookies, localStorage, or sessionStorage | VERIFIED | none (only the auth cookie) |
| Secrets in the Next.js server log | VERIFIED | none (API key, private key lines, and `PRIVATE KEY` searched) |
| Server log content | VERIFIED (code) | `laravel-api.ts` logs only the origin, HTTP status, source, and Laravel's message for 5xx errors. The browser gets a generic message for 5xx |
| Signing location | VERIFIED | server only (`node:crypto`), used by 2 API routes; no `NEXT_PUBLIC_LARAVEL*` |

### L4. Data-mapping findings (reported only; business logic not changed)
| # | Finding | Evidence | Status |
|---|---|---|---|
| M1 | `/api/external/clients` labels the trademark `clients` table as **"Accounting"**, and does not include `acc_clients` | `ExternalDataController::clients()`. UI shows no Trademark label | **FIXED LOCALLY** (see L5) |
| M2 | `/clients` uses `UNION ALL` and groups by name only. The same name twice in **one** department would show `is_duplicate: true` with a repeated department | Code review. Local data has 0 duplicate groups, so it cannot be shown with data | **FIXED LOCALLY** (see L6): duplicate now means same name twice within one department |
| M3 | The `external_clients` view is not used by any controller, and it lacks the `pt_clients.deleted_at` filter | grep in `app/Http/Controllers` finds no usage | VERIFIED (code) |
| M4 | The Next.js "All Clients" source calls the legacy `/clients`. `/data?source=all` (`allClients()`) has correct labels and includes `acc_clients`, but returns one row per name and department (a different shape) | Code review | Fix option for M1 (needs a decision) |
| M5 | Data, not mapping: `nice_classifications.country` is empty in all 45 rows; `access_control_ips.created_by` is empty in both rows | `laravelGet` per source | INFO |
| O1 | The page refetches on every source switch (`no-store`, rows cleared) and shows skeletons, not cached rows (CLAUDE.md rule 8 asks for cached data first) | Code review | **FIXED LOCALLY** (see L6) |

### L5. M1 fix, local only (2026-12-10)
- **Change:** `D:\AIPT\app\Http\Controllers\ExternalDataController.php`, `clients()`, SQL only:
  - `clients` is now labelled `'Trademark'` (was `'Accounting'`).
  - Added `UNION ALL ... FROM acc_clients` with the label `'Accounting'`, using the same filter as `allClients()`.
  - Grouping, `is_duplicate`, response shape, and message are unchanged.
- **Git (Laravel repo):** branch `task/l1a-m1-clients-departments`, commit `984d47532`. Only that file is committed; not pushed.

| Test | Status | Result |
|---|---|---|
| `php -l` | VERIFIED | No syntax errors |
| Signed GET local `/api/external/clients` | VERIFIED | 200, **80 groups**: Trademark 20, Litigation 20, Patent 20, Accounting 20 (was 60, no Trademark) |
| Response shape | VERIFIED | `success, status, message, data, errors`; groups `client_name, departments, is_duplicate` (unchanged) |
| Each (department, id) matches its source table and name | VERIFIED | 80 of 80 match (Trademark → `clients`, Accounting → `acc_clients`, …) |
| Bad signature | VERIFIED | 401 `Invalid signature.` (auth unchanged) |
| Next.js `laravelGet('all')` | VERIFIED | 200, 80 rows |
| UI check (24 checks, same as L2/L3) | VERIFIED | **24 of 24.** Pager `1–50 of 80`; labels Accounting, Litigation, Patent, **Trademark** |
| Cleanup | VERIFIED | Temporary servers stopped, temporary build folder removed, `next-env.d.ts` and `tsconfig.json` restored to HEAD, `:3000` still up |

**Not done:** production upload of the controller. It needs a separate approval, and the production code may differ from local.

Local test scripts (not in the repo): `supabase-stub.cjs`, `external-clients-ui-check.cjs`, and `mapping-check.mts` in the session scratchpad.

### L6. M2 duplicate flag + O1 cached rows, local only (2026-12-10, NOT committed)
Decisions (user, 2026-12-10):
- **M2:** `is_duplicate = true` only when the same normalized name (trim + lower case) appears more than once **within one department**. The same name in different departments is not a duplicate. All records stay visible; nothing is merged, deleted or excluded.
- **O1:** a source loaded before shows its cached rows at once, with a small loading bar, while it refetches. The rows are replaced on success. On failure the cached rows stay, and an error with Retry is shown. Skeletons appear only when nothing is cached.

Changes (uncommitted):
- **Laravel** `D:\AIPT\app\Http\Controllers\ExternalDataController.php`, branch `task/l1a-m2-duplicate-per-department` (from the M1 branch):
  - Grouping moved into `private static function groupClients()`.
  - `is_duplicate` is now true when any department occurs 2 or more times in the group.
  - The query, the response format and `allClients()` are unchanged.
- **Next.js** `frontend/app/admin/external-clients/page.tsx`, branch `task/l1a-m2-o1-external-data`:
  - Manual `load()` is replaced by React Query `useQuery(['external-data', source], staleTime 0)`, using the existing app-wide provider.
  - Skeletons only while `isPending`.
  - A thin `LinearProgress` (aria-label "Refreshing data") while refetching with cached rows.
  - Retry and Refresh call `refetch()`.
  - Department chips are keyed by index.
  - The cache is in memory for the browser session (React Query's default is 5 minutes after a source was last viewed).

| Check | Status | Result |
|---|---|---|
| `php -l` | VERIFIED | no errors |
| `groupClients()` with made-up rows (no DB) | VERIFIED | 5 of 5: Trademark×2 → duplicate; Trademark+Patent → not; Trademark×2+Patent → duplicate, 3 ids kept; `"Acme "`/`"acme"` → one group; single → not. Group keys unchanged |
| Signed GET local `/api/external/clients` | VERIFIED | 200, 80 groups, 20 per department, 0 duplicates, same format |
| Bad signature | VERIFIED | 401 `Invalid signature.` |
| `tsc --noEmit` | VERIFIED | no errors |
| ESLint | NOT RUN | the repo has no ESLint config file (`next lint` / ESLint 9 finds none) |
| UI check (temporary :3105 + Supabase stub, real local Laravel) | VERIFIED | **31 of 31** (24 earlier checks + 7 new) |
| ↳ Uncached source | VERIFIED | skeletons, no refresh bar |
| ↳ Switch back to cached "All Clients" (reply delayed 2.5 s) | VERIFIED | 50 cached rows and "of 80" shown at once, refresh bar visible, no skeleton; then replaced ("1–3 of 3"), bar gone |
| ↳ Duplicate within one department (mocked reply) | VERIFIED | Duplicate chip, two Trademark chips (both records shown) |
| ↳ Same name in different departments (mocked reply) | VERIFIED | no Duplicate chip |
| ↳ Failed refetch of cached "Trademark Clients" | VERIFIED | 20 cached rows kept, error + Retry; Retry recovers |
| ↳ No duplicate React key warnings | VERIFIED | none |
| Cleanup | VERIFIED | servers stopped, `.next-check` removed, `next-env.d.ts`, `tsconfig.json`, `tsconfig.tsbuildinfo` restored to HEAD, `:3000` still up |

Not done: commit/push (waiting for approval), production upload of M1/M2.

## R10. Remaining steps (in order). Status as of 2026-12-10
| # | Step | Status |
|---|---|---|
| 1 | DBA runs the Part A read-only SELECT on production and sends back the output (no keys) | **BLOCKED**: waiting for the DBA |
| 2 | DBA runs the Part B **v2** INSERT (`'Next.js Production'`) and commits | **APPROVED, BLOCKED**: waiting for the DBA to confirm. Expected row: `api_key_hash16 = 987c1842a6540659`, `public_key_hash = 9496e6e3…`, `is_active = 1`. If the v1 hash `c391f121f3ee12bf` appears: stop and report, no UPDATE |
| 3 | Exactly **one** signed GET to production with the v2 key file, expect **200** (`.env.local` is not changed) | **WAITING** for steps 1–2 |
| 4 | Set the R9 variables in Amplify, then redeploy | **REQUIRES APPROVAL** (not started) |
| 5 | Open `/admin/external-clients` as administrator on the live app and confirm the rows show | **WAITING** for step 4 |
| 6 | Department mapping fix (R7 / M1) | **DONE LOCALLY** (L5, Laravel commit `984d47532`, not pushed). Production upload **REQUIRES APPROVAL** and a compare with the production controller first |
| 7 | After the new key works: deactivate `Postman Local` (`70892fce…`); decide on rotating `partner`'s API key (shared in chat); delete the v1 files once it is confirmed v1 was never committed | **WAITING** for step 3 and your decision |

Local decisions M2 (duplicate meaning) and O1 (cached rows) were made on 2026-12-10 and implemented locally (L6, not committed). Pushing or uploading M1/M2 needs a separate approval.
