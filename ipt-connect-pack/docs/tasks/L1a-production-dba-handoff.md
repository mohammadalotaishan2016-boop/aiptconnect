# Production DB handoff: `api_integrations` (AIP&T Laravel, aipterp.com)

> **SUPERSEDED 2026-12-11 (user decision).** Production Next.js uses the **existing** `api_integrations` row 4
> `Next.js local (rotated 2026-12-09)`, the same row that exists in local XAMPP and on live aipterp.com.
> No new row, no v3 insert, no tinker. **Part B and the tinker plan are CANCELLED.**
> **Do NOT deactivate id 4:** production depends on it. Deactivating id 3 `Postman Local` stays optional for later.
> **Trade-off:** local and production share one credential, so revoking or rotating row 4 stops both at once.
> See "Remaining production steps" at the end.

Prepared 2026-12-09. No secrets in this file. Part A is **read-only** and can run now.
Part B is a **write**. Do **not** run it until the project owner approves it in writing.

Database: the production Laravel database (`DB_DATABASE` in the production `.env`). Table: `api_integrations`.
Local testing used MariaDB 10.11. All SQL below works on MariaDB 10.x and MySQL 5.7/8.x.

---

## PART A: READ-ONLY CHECK (run now)

### A1. The query (copy exactly)

```sql
-- READ-ONLY. Returns hashes only: no API keys, no public keys, no passwords.
START TRANSACTION READ ONLY;

SELECT VERSION() AS db_version;

SHOW COLUMNS FROM api_integrations;

SELECT
    id,
    name,
    is_active,
    (allowed_ips IS NULL OR TRIM(allowed_ips) = '')                          AS ips_empty,
    rate_limit,
    last_used_at,
    created_at,
    LENGTH(public_key)                                                       AS public_key_length,
    SHA2(REPLACE(REPLACE(public_key, CHAR(13), ''), CHAR(10), ''), 256)      AS public_key_hash,
    LEFT(SHA2(api_key, 256), 16)                                             AS api_key_hash16
FROM api_integrations
ORDER BY id;

ROLLBACK;
```

The statements are only `SELECT` / `SHOW`, so they write nothing. `api_integrations` is a **MyISAM** table, which ignores transactions, so `START TRANSACTION READ ONLY` adds no extra protection here.

### A2. How to run it in phpMyAdmin
1. Log in with a **read-only** DB user if one exists. Otherwise use the normal user. The query itself writes nothing.
2. In the left panel, click the production Laravel **database** (not the table).
3. Open the **SQL** tab, paste the whole block from A1, and click **Go**.
4. phpMyAdmin shows one result box per statement. Send back the last two result boxes (`SHOW COLUMNS` and the `SELECT`):
   use **Export** under the result (format CSV), or copy the result grid as text.

**Do not:**
- Do not click **Browse** on the `api_integrations` table. It shows the raw `api_key` and `public_key`.
- Do not run `SELECT *` on this table.
- Do not click Edit, Copy, or Delete on any result row.
- Do not send screenshots of any other tab of this table.

**Other tools:**
- **MySQL Workbench, DBeaver, HeidiSQL:** open a SQL editor on the production database, paste A1, and run all of it (Workbench: ⚡ "Execute all").
  Export the result grid as CSV.
- **Command line:**
  ```bash
  mysql -h <host> -u <readonly_user> -p <database> < a1-readonly.sql > a1-result.txt
  ```
  Type the password at the prompt, never on the command line.

### A3. Why the output is safe to share
- `public_key_hash` and `api_key_hash16` are **SHA-256 hashes**, and SHA-256 is one-way.
  The API key is 64 random hex characters, so a hash of it cannot be reversed or guessed.
  Only the first 16 characters of the key hash are returned: enough to match rows, useless for an attacker.
- The hash ignores line breaks, so a key saved with Windows (CRLF) or Unix (LF) line endings gives the same hash.
- `ips_empty` shows only **whether** an IP allowlist is set, not the IP addresses.
- `SHOW COLUMNS` returns column names and types only, no row data.

Before sending, check that the output contains no value starting with `-----BEGIN`, no 64-character hex string, and no password.

### A4. How the project owner reads the result (expected values)

| What to find | Expected if production matches local | Meaning |
|---|---|---|
| Row with `api_key_hash16 = 01950798c7eb94ed` | exists, `is_active = 1`, `name = partner` | This is the API key production accepted (ending `…cce7`) |
| That row's `public_key_hash` | `c14fae3f98a8ae968f115216f8b4bead320f30c1f62137602d881d92fe991f0e` | Same public key as local `partner`. Our current Next.js key does not pair with it, which confirms the 401 cause |
| That row's `public_key_hash`, if different | anything else | Production `partner` has another key. The fix is the same (Part B) |
| That row's `ips_empty` | `1` | `0` means an IP allowlist is set. Note it; Part B does not change `partner` |
| A row named `Next.js Production` | **none** | If one exists, stop and tell the project owner before Part B |
| `SHOW COLUMNS` | `id, name, api_key (varchar 64, UNI), public_key (text), is_active, rate_limit, allowed_ips, last_used_at, created_at, updated_at` | Part B's INSERT matches these columns |

Other local hashes for reference: `Postman Local` = `10bdaa2c6a72cfc9…`, new key = `9496e6e34c23a34a…`.
Neither should appear in production before Part B.

---

## PART B: ADD THE `Next.js Production` INTEGRATION (**CANCELLED 2026-12-11**)

> **CANCELLED 2026-12-11:** production uses the existing row 4, which already works on live (HTTP 200), so no new row is needed.
> The tinker plan for inserting the row is cancelled for the same reason. Do not run anything in Part B. Kept below for history only.

What it does: adds **one new row**. The `partner` row and all other rows are not touched. Running it twice inserts nothing more.

### B1. Values (handled separately, never in email or chat)
| Placeholder | Value | Secret? | How to deliver |
|---|---|---|---|
| `<NEW_PRODUCTION_API_KEY>` | 64 hex characters | **Yes** | Password manager or another secure channel. It is stored in the project owner's protected key folder |
| `<PUBLIC_KEY_PEM>` | Full text of `aipt-external-public-20261209.pem`, from `-----BEGIN PUBLIC KEY-----` to `-----END PUBLIC KEY-----` | No (a public key) | File transfer |

The private key never leaves the project owner and is **not** needed by the DBA.

### B2. The SQL

> **Corrected 2026-12-10 (v3).** The earlier steps ("run without `COMMIT;`, then run `COMMIT;` on its own") were wrong:
> - phpMyAdmin opens a new connection on every **Go**, so a `COMMIT;` run on its own saves nothing.
> - `api_integrations` is **MyISAM**, which ignores transactions, so `ROLLBACK;` cannot undo the insert.
>
> Run the block below **once**, all of it, with no transaction. Use the B3 `DELETE` if the check fails.
> Use only the **v3** file, `B2-insert-nextjs-production-v3.sql`. The v1 and v2 keys were exposed and must not be used.

```sql
INSERT INTO api_integrations
    (name, api_key, public_key, is_active, rate_limit, allowed_ips, last_used_at, created_at, updated_at)
SELECT
    'Next.js Production',
    '<NEW_PRODUCTION_API_KEY>',
    '<PUBLIC_KEY_PEM>',
    1, 60, NULL, NULL, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM api_integrations WHERE name = 'Next.js Production');

-- Check (hashes only):
SELECT id, name, is_active,
       SHA2(REPLACE(REPLACE(public_key, CHAR(13), ''), CHAR(10), ''), 256) AS public_key_hash,
       LEFT(SHA2(api_key, 256), 16) AS api_key_hash16
FROM api_integrations
WHERE name = 'Next.js Production';

-- Expected: exactly 1 row, is_active = 1,
--   public_key_hash = 9496e6e34c23a34ac3b92292ed5776b05a13654f5218389eb56f348a859414e3
--   api_key_hash16  = b5a46a19aa60fb10   (v3 key; v1 c391f121f3ee12bf and v2 987c1842a6540659 were exposed and must NOT be used)
-- If anything differs: do not edit the row; use the B3 DELETE and tell the project owner.
```

phpMyAdmin: open the SQL tab of database `aipter5_v2_apiterp`, paste the whole v3 file, and click **Go once**.
Send back only the check result (id, name, is_active, and the two hashes). Do not use the **Browse** tab on this table.
Paste the PEM with its line breaks inside the quotes. It contains no quote characters.

Notes:
- `allowed_ips = NULL`: the Next.js app runs on AWS Amplify, which has no fixed outbound IP. An allowlist would block it.
- `rate_limit = 60`: stored for reference. Laravel enforces 60 requests per minute per IP through its route throttle.
- Laravel looks up the row by `api_key` on every request. There is no cache and no restart needed.

### B3. Rollback

Each step is independent. Use the `id` returned in B2.

1. **Turn off** (immediate, reversible; `partner` is unaffected):
   ```sql
   UPDATE api_integrations
   SET is_active = 0, updated_at = NOW()
   WHERE id = <NEW_ID> AND name = 'Next.js Production';
   ```
   Any request using this key then gets `401 Invalid API key.`
2. **Turn back on:** the same statement with `is_active = 1`.
3. **Remove completely** (only if the project owner asks):
   ```sql
   DELETE FROM api_integrations WHERE id = <NEW_ID> AND name = 'Next.js Production';
   ```
4. **Next.js side:** remove or restore the `LARAVEL_*` variables in Amplify and redeploy.
   Without them, the admin page shows "External data is not configured yet." instead of crashing.

Every statement filters on **both** `id` and `name`, so it can never touch `partner` or any other row.

### B4. After approval (order)
1. The DBA runs B2 and confirms the expected hashes.
2. The project owner runs **one** signed GET to `https://aipterp.com/api/external/clients` from a local machine and expects **HTTP 200**.
3. Only then: set the Amplify variables and redeploy (separate approval).

---

## VERIFICATION LOG (verified results only)

### 2026-12-10, 10:57 UTC: v3 not on live
- **Signed GET** to `https://aipterp.com/api/external/clients` with the v3 key (`api_key_hash16 b5a46a19aa60fb10`): **HTTP 401** `Invalid API key.`
- **What the 401 means:** Laravel `AuthenticateApiIntegration` returns this message only when no row has `api_key` = the key AND `is_active = 1`. So the live database has **no active v3 row**. Either it was not inserted, or it was inserted with a different key or as inactive.
- **Earlier the same day:**
  - v1 and v2 keys: 401 `Invalid API key.`
  - Local id-4 key: 200, 1753 groups. So the live database holds the local `api_integrations` rows (1 `partner`, 3 `Postman Local`, 4 `Next.js local`).
- **Not verified:** the read-only hash query (Part A1) has not been run on live. There is no production DB access from this machine. No hash results from the DBA yet.
- **Not done** (waiting for v3 to work): the SQL to disable ids 3 and 4, Amplify variables, deploy.
  - **Changed 2026-12-11:** do **NOT** deactivate id 4, because production depends on it. Disabling id 3 `Postman Local` stays optional for later.

### 2026-12-10, 11:00 UTC: authentication investigation (read-only)

**Live server identity (DNS)**
- `aipterp.com` → `213.165.242.8`; `secure344.inmotionhosting.com` → `213.165.242.6`.
- Both IPs reverse-resolve to `amsngx344.inmotionhosting.com`. So the live Laravel app and the phpMyAdmin in the screenshots (`localhost:3306`) are on the same InMotion server (344).
- The database **name** the live app uses (`DB_DATABASE` in the production `.env`) is **not verified**. There is no access to it from this machine. Use check V3 below to confirm it.

**Key material (checked locally, hashes only)**

| Item | SHA-256 (line breaks removed) |
|---|---|
| Public key derived from `aipt-external-private-20261209.pem` | `9496e6e34c23a34ac3b92292ed5776b05a13654f5218389eb56f348a859414e3` |
| `aipt-external-public-20261209.pem` | same |
| Public key inside the v3 SQL file | same |
| Local row 4 `Next.js local` public key | same |
| v3 `api_key` hash16 (SQL file and key file) | `b5a46a19aa60fb10` (both match) |

So the v3 API key, the v3 SQL, and the private key used for signing all belong to the same configuration. Row 4 uses the **same public key** as v3.

**Production probes** (`GET https://aipterp.com/api/external/clients`)

| # | Request | Result |
|---|---|---|
| A | No API key | 401 `API key is required.` |
| B | v3 key, valid signature | 401 `Invalid API key.` |
| C | v3 key, random signature | 401 `Invalid API key.` (same as B) |
| D | Row-4 key, valid signature (control), 11:00:29Z | **200** `Clients retrieved successfully`, 1753 groups |
| E | Row-4 key, random signature | 401 `Invalid signature.` |
| F | Row-4 key, signed for the wrong path | 401 `Invalid signature.` |
| G | Row-4 key, timestamp 10 min old | 401 `Request expired.` |

**Findings**
- **Same code on live:** the live middleware gives the same messages in the same order as `AuthenticateApiIntegration.php` (key lookup, then timestamp, then signature).
- **Signing works:** D, E and F show that live checks the RSA signature, and that our canonical string (`GET\n/api/external/clients\n<unix ts>\n<nonce>\n<sha256("")>`, RSA-SHA256, Base64) verifies against public key `9496e6e3…`. That is the same public key in the v3 SQL.
- **v3 fails before the signature check:** B and C give the same answer, so v3 fails at step 1, the lookup `WHERE api_key = ? AND is_active = 1`. The query runs on every request with no cache. So, in the database the live app reads, **no row has the v3 key with `is_active = 1`**. The 401 is not a signature, timestamp or IP problem.
- **Database connection works:** the app answered D with real data.
- **The API cannot tell apart** "row missing", "row inactive" and "row stored with a different key". Only the SQL below can.

**Read-only verification SQL for the DBA** (SELECT only; returns hashes, never keys).
Run it in the SQL tab of `aipter5_v2_apiterp` and send back all result boxes:

```sql
-- V1: which server/database this session is on
SELECT DATABASE() AS db, @@hostname AS host, VERSION() AS version, NOW() AS server_now, UTC_TIMESTAMP() AS utc_now;

-- V2: every integration row (hashes only)
SELECT id, name, LENGTH(name) AS name_len, is_active,
       LENGTH(api_key) AS api_key_len,
       LEFT(SHA2(api_key, 256), 16) AS api_key_hash16,
       LEFT(SHA2(TRIM(REPLACE(REPLACE(api_key, CHAR(13), ''), CHAR(10), '')), 256), 16) AS api_key_trim_hash16,
       SHA2(REPLACE(REPLACE(public_key, CHAR(13), ''), CHAR(10), ''), 256) AS public_key_hash,
       (allowed_ips IS NULL OR TRIM(allowed_ips) = '') AS ips_empty,
       last_used_at, created_at, updated_at
FROM api_integrations ORDER BY id;

-- V3: duplicate names, and whether the v3 key exists anywhere
SELECT TRIM(name) AS name, COUNT(*) AS n FROM api_integrations GROUP BY TRIM(name) HAVING COUNT(*) > 1;
SELECT COUNT(*) AS v3_rows, SUM(is_active = 1) AS v3_active
FROM api_integrations WHERE LEFT(SHA2(api_key, 256), 16) = 'b5a46a19aa60fb10';

-- V4: optional, only if the DBA may have used the other database
SELECT id, name, is_active, LEFT(SHA2(api_key, 256), 16) AS api_key_hash16
FROM aipter5_test.api_integrations WHERE name LIKE '%Next%';
```

**How to read the results**
- **Which database the live app uses:** probe D ran at **2026-12-10 11:00:29 UTC**. If V2 shows row 4 `last_used_at` at that moment (`2026-12-10 11:00:29`, in server time), this is the database the live app reads. If row 4 still shows `2026-12-09 21:50:43`, the live app uses a **different** database.
- **Expected for `Next.js Production`:** exactly 1 row, `is_active = 1`, `api_key_hash16 = b5a46a19aa60fb10`, `public_key_hash = 9496e6e3…414e3`, `api_key_len = 64`.
- **Rows 1, 3, 4** should still be present and unchanged.
- **`v3_rows = 0`** means the v3 insert is not in this database.

### 2026-12-11: production uses row 4 (read-only checks)
- **Local XAMPP `api_integrations`:** id 1 `partner` (key16 `01950798c7eb94ed`), id 3 `Postman Local` (key16 `c997d3bbc847c9f5`), id 4 `Next.js local` (key16 `94e7abed72dff7da`). All active, `allowed_ips` empty.
- **`frontend/.env.local`:** `LARAVEL_API_KEY` and the private key match row 4 (key16 and public key hash both match).
- **Signed GETs to `https://aipterp.com` with the row 4 key:**
  - `/api/external/clients`: **200**, 1754 groups. Department labels are Patent, Accounting, Litigation only (no "Trademark"), so Laravel M1 `984d47532` and M2 `186006b7f` are **not on live**.
  - `/api/external/data?source=requirements`: **200**, 720 rows. `approval_status` present on **0 of 720**, so L1d Laravel `9591aff10` is **not on live**.
  - `countries`: 200 (260 rows). `procedures`: 200 (130 rows).
- **Local Next.js now reads live data:** `frontend/.env.local` has `LARAVEL_API_URL=https://aipterp.com` (the old local Artisan value is kept as a comment).
- **Exposed key:** the api_key the user pasted in chat is the `partner` row (id 1) key, ending `…cce7`. It cannot call the API without the partner private key, but the partner integration owner should consider rotating it.

---

## REMAINING PRODUCTION STEPS (2026-12-11)
1. **Laravel on live:** upload the `ExternalDataController` commits `644f35f47`, `6c3d96e4c`, `984d47532`, `186006b7f`, `9591aff10`, `45b77a48f` to aipterp.com.
   `45b77a48f` (L1g) adds the read-only `portal_client_updates` source for the client Notifications page. Until it is on live, that section shows "No client updates are available yet."
   **Before uploading `9591aff10`**, run on live (read-only): `SHOW COLUMNS FROM requirments LIKE 'approval_status';`
   If it returns no row, do NOT upload `9591aff10`: the requirements source would fail with an unknown-column error. Tell the project owner.
   Since L1f (2026-12-11), while live sends no `approval_status`, clients see **all** live requirements; after `9591aff10`, approved only.
2. **Amplify (preview branch first):** set `LARAVEL_API_URL=https://aipterp.com`, `LARAVEL_API_PATH=/api/external/clients`,
   and `LARAVEL_API_KEY` + `LARAVEL_API_PRIVATE_KEY` with the same values as `frontend/.env.local` (row 4). Never paste them in chat or files.
3. **Merge to main** only after the preview works.

Trade-off: local and production share the row 4 credential, so revoking it stops both.
