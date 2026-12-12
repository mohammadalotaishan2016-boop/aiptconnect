# L3a: B2 local Supabase stack test plan

**Status: PROPOSED — NOT APPROVED — NOT EXECUTED**

## 0. Status, scope, decisions, safety rules

| Item | Value |
|---|---|
| Prepared | 2026-12-12 |
| Branch (git) | `task/l3a-phase1-laravel-links` (HEAD `490e67e`) |
| Approach | **B2** from `docs/evidence/l3a-supabase-branch-test/production-schema-comparison-plan.md` §11: a reviewed, schema-only, read-only dump of production, restored into an **isolated local Supabase stack** on this PC, used to run the L3a migration and regression |
| User's words | "This is approval of the approach only, NOT approval to execute." |
| Production | `davupzevvsngppcrynoj` (aiptmonitoringdb, ap-southeast-2, Postgres 17.6). Read once, for the dump only (and D-2 if approved). Never written. |
| Staging | `ebaduymzezrmqlzmobkq`: **never a target, never opened, never referenced in any command.** |
| Local target | A Docker-based Supabase stack created in `C:\l3a-b2\stack\` (outside the repo), never linked |
| How this plan was prepared | Repository files read with Read/Grep/Glob. The only shell commands were `command -v …` and `node --version` (§1.1). No network, no CLI, no Docker, no SQL anywhere. |

**Decisions so far**

| ID | Decision | State |
|---|---|---|
| D-1 | Fix "10" → "11" in `migration-history-comparison.md` | Approved, done |
| D-4 | Local PGlite dry run of Q1–Q3 | Approved, done |
| D-2 | Run Q1 (and Q2) on production, read-only, in the SQL Editor | **NOT APPROVED** |
| D-3 | Run Q3 (aggregate data probes) | **NOT APPROVED** |
| D-7 | How to build an L3a test target | **B2 chosen as the approach (2026-12-12). Execution NOT APPROVED.** |
| D-5 | Test-only change to the regression's `client_type 'Corporate'` fixture, if production has 210004 | Open: decided after the fidelity check (§6.3) |
| D-6 | Whether R-A…R-D become separate tasks | Open |

**New decisions this plan asks for** (none made yet)

| ID | Question | Recommendation |
|---|---|---|
| B2-D1 | Dump tool: (a) `supabase db dump` or (b) `pg_dump` 17 in a throwaway container | **(b)**, see §2.4 |
| B2-D2 | Local default privileges before the restore: neutralise or keep | **Neutralise** (local only), see §4.5 |
| B2-D3 | Docker Desktop licence (commercial use in larger enterprises needs a paid subscription) | User's decision |
| B2-D4 | How long the dump may exist | Until cleanup (§7), at most 7 days |

**Hard safety rules (apply to every step)**

| # | Rule |
|---|---|
| S-1 | Production is touched only by D-2 (if approved) and the one read-only dump (§2). Nothing else connects to it. |
| S-2 | Staging `ebaduymzezrmqlzmobkq` is never a target and never appears in any command. |
| S-3 | The repo-root `supabase/` folder is linked to production. **Never run the Supabase CLI inside `d:\aiptconnect` or any subfolder.** Never `supabase link`, never `--linked`, never `supabase db pull`, `db push`, `migration repair`, never `supabase db reset`. Always run from `C:\l3a-b2\` with the work directory set to `C:\l3a-b2\stack`. |
| S-4 | Never `--data-only`, `--role-only`, `pg_dumpall` or `--use-copy`. Schema only. |
| S-5 | The production password is typed by the **user** into their own terminal, into a session-only variable. Claude never sees it. It is never written to a file, a log, a document, the chat or a command line (§2.3). Placeholders only, e.g. `$env:PROD_DB_URL`, `$env:PGPASSWORD`. |
| S-6 | `.env*` files and the contents of `supabase/.temp/` are never opened. |
| S-7 | The dump never enters the repo and is never pasted into chat or docs. Evidence holds only counts, hashes and catalog output (§3). |
| S-8 | All local SQL runs through `docker exec` into the local db container. No `psql` to any remote host. |
| S-9 | Every manual adjustment (to the dump copy, the local stack or a test copy) is logged as a deviation (§4.7). Never drop or weaken a constraint, policy or grant to make something pass. |
| S-10 | STOP on any error, unexpected prompt or mismatch. No retries with different credentials, hosts or flags without reporting first. |
| S-11 | No repo file is edited except new evidence files and these docs. Migrations, tests, app code, `frontend/next-env.d.ts` and `ipt-connect-pack/docs/tasks/L4a-user-account-integration.md` are not touched. D-5 uses a copy outside the repo. |
| S-12 | This plan does **not** approve applying L3a to production, repairing history, changing grants, or fixing R-A…R-H. |

**Execution order** (sections are grouped by topic; the run order is different):
§1 install → §4.1–4.4 empty local stack → §2.5 dry test of the dump command against the **local** stack → §2.6 production dump → §3 review → §4.5–4.6 restore → §5 fidelity → §6 L3a → §7 cleanup.

---

## 1. Prerequisites and installation (approval: "local tooling")

### 1.1 Machine pre-check (recorded 2026-12-12, read-only)

| Command | Result |
|---|---|
| `command -v docker` | **not found** |
| `command -v supabase` | **not found** |
| `command -v psql` | **not found** |
| `command -v pg_dump` | **not found** |
| `command -v scoop` | **not found** |
| `command -v node` | `/c/Program Files/nodejs/node` |
| `node --version` | `v24.19.0` (meets the CLI's Node 20+ requirement for the npx route) |
| `command -v wsl` | `/c/WINDOWS/system32/wsl` (the launcher exists; whether WSL 2 is installed and which version: **unknown**, see 1.3) |
| OS | Windows 11 Pro, build 26300 (meets Docker's 23H2 / 22631+ requirement) |

### 1.2 Hardware and virtualisation checks (user, read-only, NOT EXECUTED)

```powershell
# NOT EXECUTED. Read-only checks, run by the user.
(Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory / 1GB     # need >= 8 (Docker); supabase start needs >= 7 GB free; 16 recommended
Get-PSDrive C | Select-Object Used, Free                                # plan for >= 20 GB free (estimate; images + WSL disk)
(Get-CimInstance Win32_Processor).VirtualizationFirmwareEnabled         # must be True (else enable in BIOS/UEFI)
wsl --status                                                            # shows whether WSL is installed and the default version
wsl --version                                                           # need WSL version 2.1.5 or later
Get-NetTCPConnection -LocalPort 54320,54321,54322,54323,54324,54327,54329 -ErrorAction SilentlyContinue   # must be empty (port clash check)
```

STOP if RAM < 8 GB, virtualisation is off and cannot be enabled, or less than ~20 GB is free.

### 1.3 WSL 2 (user, admin PowerShell, may need a reboot)

```powershell
# NOT EXECUTED. Admin PowerShell.
wsl --install --no-distribution     # if WSL is not installed (verify flag with `wsl --help`)
wsl --update                        # if installed but older than 2.1.5
wsl --version                       # record the version in evidence
```
- Rollback: `wsl --uninstall` (verify with `wsl --help`), or Settings → Apps → "Windows Subsystem for Linux".

### 1.4 Docker Desktop (user; licence decision B2-D3 first)

- Source: https://docs.docker.com/desktop/setup/install/windows-install/ (WSL 2 backend; WSL ≥ 2.1.5; 8 GB RAM; virtualisation on).
- Licence: "Commercial use of Docker Desktop in larger enterprises (more than 250 employees OR more than $10 million USD in annual revenue) requires a paid subscription." **The user decides.** Alternatives: Rancher Desktop or Podman (the Supabase CLI docs mention them; not tested here, so they add risk).
- Download only from docs.docker.com. Choose the WSL 2 backend. Optional: turn off "Start Docker Desktop when you sign in".
- Verify (NOT EXECUTED): `docker version`, `docker info` (record the server version; record nothing else from `docker info`).
- Rollback: Settings → Apps → Docker Desktop → Uninstall. This also removes its WSL distributions and the data disk (verify after uninstall with `wsl --list --verbose`).

### 1.5 Supabase CLI (user, or Claude only if explicitly allowed)

Preferred: Scoop (user-level, does not touch the repo). Scoop itself is not installed; its installer command must be taken from https://scoop.sh on the day (**verify before use**; not part of the documentation facts above).

```powershell
# NOT EXECUTED. Normal (non-admin) PowerShell, current directory NOT inside d:\aiptconnect.
Set-Location C:\
scoop bucket add supabase https://github.com/supabase/scoop-bucket.git
scoop install supabase
supabase --version        # record exactly; decides v3 vs v4 flag names (§9 U-6)
supabase --help           # save the output to evidence (no secrets in it)
```

Alternative: npx from the temp folder, never from the repo (Node v24.19.0 is present). **Do not** run `npm install supabase --save-dev` in the repo: it changes `package.json`.

```powershell
# NOT EXECUTED. Only after C:\l3a-b2 exists (§4.1).
Set-Location C:\l3a-b2
npx supabase@<PINNED_VERSION> --version     # pin one version for the whole run
```

- Rollback: `scoop uninstall supabase`; `scoop bucket rm supabase`; optionally remove Scoop (per scoop.sh). For npx: clear the npx cache entry (optional).
- Source: https://supabase.com/docs/guides/local-development/cli/getting-started

### 1.6 psql / pg_dump

- **Not needed on Windows (preferred route).** `psql` runs inside the local db container via `docker exec` (§4–§6). `pg_dump` 17 runs inside a throwaway `postgres:17` container (§2.4 route b).
- Alternative: install PostgreSQL 17 client tools on Windows (client ≥ server major 17). This is an extra install with its own approval and uninstall; it is not needed for this plan.

### 1.7 Rollback summary

| Installed | Remove with |
|---|---|
| Supabase CLI | `scoop uninstall supabase` (+ `scoop bucket rm supabase`) |
| Scoop | per https://scoop.sh (verify) |
| Docker Desktop | Settings → Apps → Uninstall |
| WSL 2 | `wsl --uninstall` (verify) or Settings → Apps |
| Docker images pulled | `docker image rm <id>` (§7) |

---

## 2. Read-only production schema dump

### 2.1 Approvals before this section

1. **D-2 (recommended first):** Q1/Q2 on production in the SQL Editor. It is the only independent cross-check for §5. Run it on the **same day** as the dump.
2. **"Production dump" approval**, which must name: the tool (route a or b, with the exact version), the credential handling (§2.3), the scope (§2.4) and the storage location (`C:\l3a-b2\dump\`).
3. Optional, separate: a names-only schema list on production (`select nspname from pg_catalog.pg_namespace order by 1`, read-only) to learn whether user schemas other than `public` exist. Route b dumps `public` only.

### 2.2 Who does what

| Step | Who |
|---|---|
| Getting the password, setting the session variables, running the dump command | **User, in their own PowerShell window** |
| Showing the result to Claude | Only: exit code, file size, SHA-256 and the review counts (§3). Never the password, the URL, the dump text or full error text containing SQL. |

If the user does not know the database password: **STOP.** Resetting it is a production change (it can break anything that uses it) and needs its own approval.

### 2.3 Credential handling (user's terminal only)

- PowerShell's PSReadLine saves typed commands to a history file. Check where: `(Get-PSReadLineOption).HistorySavePath`. Text typed at a `Read-Host` prompt is **not** saved; command lines are.
- Never type the password or a URL containing it as part of a command line. Never `echo` the variables. Never run `Get-ChildItem Env:` or `docker inspect` while sharing the screen.

```powershell
# NOT EXECUTED. User's own terminal, current directory C:\l3a-b2. Placeholders in <>.
Set-PSReadLineOption -HistorySaveStyle SaveNothing        # this session only (verify with Get-Help Set-PSReadLineOption)
$sec = Read-Host -AsSecureString "Production DB password"  # typed, not echoed, not saved
$env:PGPASSWORD = [System.Net.NetworkCredential]::new('', $sec).Password
Remove-Variable sec
$env:PGHOST     = '<SESSION_POOLER_HOST shown in Dashboard → Connect → Session pooler, ap-southeast-2>'
$env:PGPORT     = '5432'                                   # session pooler. NEVER 6543 (transaction pooler).
$env:PGUSER     = 'postgres.davupzevvsngppcrynoj'
$env:PGDATABASE = 'postgres'
$env:PGSSLMODE  = 'require'                                # or verify-full with the CA from the Dashboard
$env:PGOPTIONS  = '-c default_transaction_read_only=on'    # read-only safeguard (see 2.4)
```

Route a needs one URL instead. Build it from the variables so the password is never typed on a command line:

```powershell
# NOT EXECUTED. Route a only.
$enc = [uri]::EscapeDataString($env:PGPASSWORD)
$env:PROD_DB_URL = "postgresql://$($env:PGUSER):$enc@$($env:PGHOST):5432/postgres?sslmode=require&options=-c%20default_transaction_read_only%3Don"
Remove-Variable enc
```

### 2.4 Tool and options (decision B2-D1)

**Read-only enforcement, three layers:**
1. `pg_dump` itself reads inside a read-only, repeatable-read transaction (PostgreSQL behaviour; not re-checked today).
2. `default_transaction_read_only=on` via `PGOPTIONS` (route b) or the URL `options` parameter (route a). **UNKNOWN** whether the Supavisor session pooler passes startup options through, and whether the CLI passes the URL's `options` into its Docker `pg_dump`. Verify on the local stack first (§2.5); optional production check in §2.5.
3. Only schema-reading tools are run. No `psql` session to production is opened by this plan.

**Route b (recommended): `pg_dump` 17 in a throwaway `postgres:17` container**

```powershell
# NOT EXECUTED. User's terminal, after 2.3. Verify every pg_dump flag with: docker run --rm postgres:17 pg_dump --help
docker run --rm `
  -e PGHOST -e PGPORT -e PGUSER -e PGPASSWORD -e PGDATABASE -e PGSSLMODE -e PGOPTIONS `
  -v C:\l3a-b2\dump:/dump `
  postgres:17 `
  pg_dump --schema-only --schema=public `
          --no-publications --no-subscriptions --no-security-labels `
          --lock-wait-timeout=5s `
          --file=/dump/schema.sql
Remove-Item Env:PGPASSWORD      # immediately after the command returns
```

Why these options:

| Option | Kept / used | Reason |
|---|---|---|
| `--schema-only` | used | No rows. |
| `--schema=public` | used | L3a needs only `public`. Supabase-managed schemas stay out. The `auth.users` trigger is **not** included (it belongs to an `auth` table); §4.6 handles it. |
| owners (no `--no-owner`) | **kept** | SECURITY DEFINER functions run as their owner, and the regression checks owner behaviour (6f/6g). Production owners are expected to be `postgres` (exists locally). |
| privileges (no `--no-privileges`) | **kept** | Grants decide R-B/R-C/R-D, L3a's anon denial (1a/1b) and check 4c (`audit_logs` as `authenticated`). |
| `--no-publications`, `--no-subscriptions` | used | The local stack already has `supabase_realtime`; Realtime membership is irrelevant to L3a. |
| `--no-security-labels` | used | Labels need a provider (pgsodium) and are irrelevant to L3a. Logged as a known gap. |
| `--lock-wait-timeout=5s` | used | `pg_dump` takes ACCESS SHARE locks on dumped tables. If any DDL holds a lock, it gives up instead of queueing behind it. |
| comments (no `--no-comments`) | kept | Part of the schema; reviewed for personal data in §3. |

Why route b: no password ever appears on a process command line (libpq reads `PG*` variables); flags are explicit; `PGOPTIONS` is native libpq; the container is removed (`--rm`) and never touches the local test stack. Costs: one extra image (`postgres:17`), and only `public` is dumped.

**Route a (alternative): Supabase CLI**

```powershell
# NOT EXECUTED. Verify every flag with `supabase db dump --help` for the installed version first.
Set-Location C:\l3a-b2
supabase db dump --remote="$env:PROD_DB_URL" -f C:\l3a-b2\dump\schema.sql --workdir C:\l3a-b2\stack
#   --workdir: verify it exists. On CLI versions before v4 the flag may be --db-url instead of --remote (verify).
#   NEVER: --linked, --data-only, --role-only, --use-copy.
```

Route a notes:
- PowerShell expands `$env:PROD_DB_URL` before starting `supabase.exe`, so **the password appears in that process's command line** (visible to local process listings and security software). The CLI then starts `pg_dump` in Docker; how it passes the URL is not documented.
- Default exclusions cover `auth`, `storage` and extension schemas (summary only). Whether that drops `cron` and `extensions` objects and whether the auth trigger is kept: **verify** with the dry run in §2.5.
- Whether `db dump` writes anything to the remote database or its history: **not stated**. Protected by read-only `options` (unverified pass-through) and by running from an unlinked folder.
- It dumps every non-managed schema, which covers custom schemas route b would miss.

### 2.5 Pre-tests before touching production (local only; approval "local SQL")

```powershell
# NOT EXECUTED. Against the EMPTY local stack from §4.4. $env:LOCAL_DB_URL is built from `supabase status`
# (do not paste that output anywhere; it prints local keys).
supabase db dump --remote="$env:LOCAL_DB_URL" --dry-run --workdir C:\l3a-b2\stack > C:\l3a-b2\work\dryrun-script.txt
```
- Purpose: see the exact `pg_dump` script the CLI would run, without pointing it at production. Whether `--dry-run` connects is **not stated**; that is why it targets the local stack only.
- Read-only pass-through test (route b) against the local stack:

```powershell
# NOT EXECUTED. Local only. Expect "on".
docker run --rm --network supabase_network_l3a-b2-local `
  -e PGHOST=supabase_db_l3a-b2-local -e PGPORT=5432 -e PGUSER=postgres -e PGPASSWORD -e PGDATABASE=postgres `
  -e PGOPTIONS='-c default_transaction_read_only=on' postgres:17 psql -Atc "show default_transaction_read_only"
#   PGPASSWORD here is the LOCAL password, set from `supabase status` the same way as 2.3 (never typed on a command line).
#   Network and container names: verify with `docker network ls` and `docker ps` (expected names are an inference).
```
- Optional, needs the production-dump approval to say so: run the same `show default_transaction_read_only` once through the **session pooler** with the production variables. Read-only, no data. If it returns `off`, the pooler drops startup options: STOP and report; layer 1 still applies, but the user decides whether to continue.

### 2.6 Network, duration, errors

- Direct connection (`db.davupzevvsngppcrynoj.supabase.co:5432`) is IPv6 unless the project has the IPv4 add-on. Docker containers usually have no IPv6 egress (inference). **Use the session pooler**, port 5432, user `postgres.davupzevvsngppcrynoj`, host copied from the Dashboard. **Never** port 6543. Source: https://supabase.com/docs/guides/database/connecting-to-postgres
- Expected duration: under 2 minutes for the dump (schema only; estimate), plus the first `postgres:17` image pull.
- On **any** error (authentication, TLS, timeout, lock timeout, version mismatch): STOP. Do not retry with other credentials, users, hosts, ports or flags. Remove `PGPASSWORD`. Report only the error's first line after checking it contains no secret.
- Trade-off: the `postgres` password is privileged. A dedicated read-only role would be safer but creating it is a **production write** that needs its own approval. Not part of this plan.

---

## 3. Secure handling and review of the dump

**No approval exists, now or later, to store the dump in the repo.**

### 3.1 Storage and hashes

- Location: `C:\l3a-b2\dump\schema.sql` only. Not in OneDrive, not in the repo, not in the Claude scratchpad.
- Keep the original untouched. Any restore edits go into a copy, `C:\l3a-b2\dump\schema.restore.sql` (§4.7).

```powershell
# NOT EXECUTED
Get-FileHash C:\l3a-b2\dump\schema.sql -Algorithm SHA256
Get-FileHash C:\l3a-b2\dump\schema.sql -Algorithm MD5
(Get-Item C:\l3a-b2\dump\schema.sql).Length
```

### 3.2 Automated review (count-only output)

Runs locally. It prints **pattern IDs and counts only**, never matching lines. The user runs it, or Claude runs it with approval. Lines behind a non-zero count are inspected **by the user on screen**, never pasted.

```powershell
# NOT EXECUTED. Prints counts only.
$f = 'C:\l3a-b2\dump\schema.sql'
$p = [ordered]@{
  'D1 COPY data'            = '^COPY '
  'D2 INSERT data'          = '^INSERT INTO'
  'D3 setval'               = 'setval\('
  'R1 CREATE ROLE'          = 'CREATE ROLE'
  'R2 ALTER ROLE'           = 'ALTER ROLE'
  'R3 PASSWORD keyword'     = '(?i)\bpassword\b'
  'R4 SCRAM/md5 hash'       = 'SCRAM-SHA-256\$|md5[0-9a-f]{32}'
  'S1 JWT-like'             = 'eyJ[A-Za-z0-9_-]{10,}'
  'S2 sk_/sb_secret_'       = 'sk_(live|test)_|sb_secret_'
  'S3 service_role (non-GRANT)' = '^(?!.*\b(GRANT|REVOKE|TO|FROM)\b).*service_role'
  'S4 apikey/Authorization' = '(?i)apikey|authorization|bearer '
  'S5 secret/token/key'     = '(?i)secret|private[_ ]?key|api[_-]?key'
  'S6 vault'                = '(?i)vault\.'
  'S7 PEM'                  = 'BEGIN [A-Z ]*PRIVATE KEY'
  'N1 net.http_*'           = '(?i)net\.http_(post|get)|http_post'
  'N2 cron.schedule'        = '(?i)cron\.schedule'
  'N3 dblink/fdw/server'    = '(?i)dblink|postgres_fdw|CREATE SERVER|USER MAPPING'
  'N4 URLs'                 = 'https?://'
  'N5 project refs'         = 'davupzevvsngppcrynoj|ebaduymzezrmqlzmobkq|supabase\.co|pooler\.supabase\.com'
  'G1 ALTER DATABASE'       = 'ALTER DATABASE'
  'G2 ALTER SYSTEM'         = 'ALTER SYSTEM'
  'P1 email address'        = '[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}'
  'P2 COMMENT ON'           = '^COMMENT ON'
  'O1 OWNER TO supabase_admin' = 'OWNER TO "?supabase_admin"?'
  'O2 OWNER TO (all)'       = 'OWNER TO'
  'X1 CREATE SCHEMA'        = '^CREATE SCHEMA'
  'X2 CREATE EXTENSION'     = '^CREATE EXTENSION'
  'X3 ALTER DEFAULT PRIVILEGES' = '^ALTER DEFAULT PRIVILEGES'
  'X4 EVENT TRIGGER'        = 'EVENT TRIGGER'
  'X5 auth trigger'         = 'on_auth_user_created_profile'
  'X6 GRANT to other roles' = '^GRANT .* TO (?!"?(anon|authenticated|service_role|postgres)"?\b)'
}
foreach ($k in $p.Keys) { '{0,-32} {1}' -f $k, (Select-String -Path $f -Pattern $p[$k] -AllMatches | Measure-Object).Count }
```

Expected: D1–D3, R1, R2, R4, S1, S2, S6, S7, G1, G2 = **0**. Non-zero R3, S3–S5, N1–N5, P1 are possible as **identifiers** (column or function names such as a token-hash column) and must each be checked by the user to be names, not literal values. O1, X1–X6 are restore inputs for §4.

### 3.3 If something is found

| Finding | Action |
|---|---|
| Any data (D1–D3) or role/password lines (R1, R2, R4) | **STOP. Discard the dump** (§7.3). Wrong options were used. If role hashes were present, consider password rotation (§7.5). |
| A literal secret, key, JWT or credential URL in a function body, default or comment | **STOP.** Do not use or keep the dump; discard it. Report to the user as a **production security finding** (a hard-coded secret; likely needs rotation, separate task). Redacting a copy (`'<REDACTED>'`) is possible only with explicit approval and is logged as a deviation, because it changes function bodies and their md5. |
| Personal data (emails, names, phone numbers) in comments or defaults | STOP and ask. Options: discard, or approved redaction of a copy. |
| `ALTER DATABASE … SET` / `ALTER SYSTEM` | Do not restore those lines (deviation); record only that they exist. |
| `cron.schedule`, `net.http_*`, dblink/fdw | Record counts. They must not run locally: a local stack must never call production or external URLs. Comment them out in the restore copy (deviation) if they are top-level statements. Inside function bodies they are inert unless called. |

### 3.4 Retention

- The dump and its copies are deleted at cleanup (§7), at most 7 days after creation (B2-D4).
- Evidence records only: tool and version, flags (without connection values), start/end time, size, SHA-256/MD5, the review counts, and the deviation list. **Never dump content.**

---

## 4. Restore into an isolated local stack, Postgres 17 (approval: "local stack start + local SQL")

### 4.1 Folders (outside the repo)

```powershell
# NOT EXECUTED
New-Item -ItemType Directory C:\l3a-b2, C:\l3a-b2\stack, C:\l3a-b2\dump, C:\l3a-b2\work
```

### 4.2 `supabase init` in the temp folder

```powershell
# NOT EXECUTED. Current directory must be C:\l3a-b2\stack.
Set-Location C:\l3a-b2\stack
supabase init --workdir C:\l3a-b2\stack           # answer No to optional prompts (e.g. editor settings); verify --workdir
Test-Path C:\l3a-b2\stack\supabase\.temp\project-ref    # must be False (never linked)
Get-ChildItem C:\l3a-b2\stack\supabase -Recurse -Filter *.sql   # must be empty: no migrations, no seed
```
STOP if `project-ref` exists or any `.sql` file appears.

### 4.3 Edit only the temp `config.toml`

`C:\l3a-b2\stack\supabase\config.toml` (summary of https://supabase.com/docs/guides/local-development/cli/config; verify key names against the generated file):

| Key | Value | Why |
|---|---|---|
| `project_id` | `"l3a-b2-local"` | Names containers/volumes so cleanup can filter on it |
| `[db] major_version` | `17` | Default is 15; "has to be the same as your remote database's" |
| `[db.seed] enabled` | `false` | Default is on with `./seed.sql` |
| `[analytics] enabled` | `false` | Saves RAM; not needed |
| Ports (`api` 54321, `db` 54322, `shadow` 54320, `pooler` 54329, `studio` 54323) | keep unless §1.2 found a clash; then change in this file only | Avoid clashes |

The repo's `backend/supabase/config.toml` and the root `supabase/config.toml` are not used or changed.

### 4.4 Start and record

```powershell
# NOT EXECUTED
supabase start --workdir C:\l3a-b2\stack           # first run pulls images (several GB; estimate)
docker ps --filter "name=l3a-b2-local" --format "{{.Names}}"   # record the db container name, expected supabase_db_l3a-b2-local (verify)
docker exec supabase_db_l3a-b2-local psql -U postgres -d postgres -Atc "select version()"
```
- Record the full version. **Major must be 17**; record the minor against production's 17.6 (§9 U-1). STOP if not 17.
- Do not paste `supabase status` output; it prints local keys.
- If `psql -U postgres` asks for a password inside the container, STOP and adjust under the same approval (pass the local password via `-e PGPASSWORD`, never on the command line).
- Baseline, read-only (NOT EXECUTED): X-7 (default ACLs) and X-9 (extensions) from §5.4; X-8 (object counts, expected ~0 in `public`).

### 4.5 Local default privileges (decision B2-D2)

`pg_dump` writes grants relative to PostgreSQL's built-in defaults, not to the target's default privileges (inference; verify). A fresh local stack grants new `public` objects to `anon`, `authenticated` and `service_role` by default privileges (inference; X-7 shows it). Restored objects would then get **those grants plus the dump's grants**, so `anon`/`authenticated` could have **more** access locally than in production (for example `pricing_sheet` anon SELECT, or `audit_logs`, which matters for check 4c).

- **Option N (recommended): neutralise** the local `postgres` default privileges before the restore, mirroring exactly the rows X-7 shows, so restored objects get only the dump's grants. The dump's own `ALTER DEFAULT PRIVILEGES` lines (if any; review X3) then recreate production's defaults for later objects, such as the L3a migration's. Logged as deviation DV-0.

```sql
-- NOT EXECUTED. Local stack only. TEMPLATE: build one line per X-7 row owned by postgres; per-schema rows need IN SCHEMA,
-- global rows must be revoked without IN SCHEMA (a per-schema REVOKE cannot remove a global grant).
alter default privileges for role postgres in schema public revoke all on tables    from anon, authenticated, service_role;
alter default privileges for role postgres in schema public revoke all on sequences from anon, authenticated, service_role;
alter default privileges for role postgres in schema public revoke all on functions from anon, authenticated, service_role;
```
- **Option K: keep** local defaults. Then every privilege difference in §5 must be explained, and check 4c could pass locally but fail in production.

### 4.6 Restore

```powershell
# NOT EXECUTED. docker cp avoids PowerShell pipe encoding problems.
docker cp C:\l3a-b2\dump\schema.restore.sql supabase_db_l3a-b2-local:/tmp/schema.restore.sql
docker exec supabase_db_l3a-b2-local psql -U postgres -d postgres --single-transaction -v ON_ERROR_STOP=1 -f /tmp/schema.restore.sql
docker exec supabase_db_l3a-b2-local rm /tmp/schema.restore.sql
```
- `--single-transaction` + `ON_ERROR_STOP=1`: any error leaves the local database unchanged. Each retry after a fix is a new deviation entry.
- psql error output can echo SQL from the dump. In evidence, record only the error code, the first message line and the line number.
- `schema.restore.sql` starts as a byte copy of `schema.sql` (same SHA-256 until a deviation is made).

**Expected conflicts on a fresh local stack** (source: https://supabase.com/docs/guides/platform/migrating-within-supabase/backup-restore, plus inference)

| Conflict | Handling (deviation) | Fidelity effect |
|---|---|---|
| `ALTER … OWNER TO supabase_admin` (review O1) | Comment out the line (as the restore guide says). Object stays owned by `postgres`. | Owner differs for those objects; list them. STOP if any is an L3a dependency. |
| `ALTER DEFAULT PRIVILEGES FOR ROLE supabase_admin …` | Comment out | Affects only objects created by `supabase_admin` |
| `CREATE SCHEMA public` / owner or comment on `public` | Comment out if it errors | None |
| `CREATE EXTENSION` already present | Normally `IF NOT EXISTS`; record version differences (X-9) | Extension versions may differ |
| `GRANT … TO <custom role>` that does not exist locally (review X6) | STOP. Option: create the role locally as `NOLOGIN` with no password (deviation, approval) | Custom-role behaviour not tested |
| Event triggers, security labels, `ALTER DATABASE`, `cron.schedule`, top-level `net.http_*` | Comment out | Not relevant to L3a |
| `SET transaction_timeout = 0` (pg_dump 17 header) | None: works on 17 | None; a reason to pin 17 |

Never: drop constraints, remove RLS, remove policies, change function bodies, or add grants to make the restore pass.

### 4.7 Deviation log

Every change goes into `b2-05-deviations.md` (evidence) as: ID (DV-n), file and line number(s), category (owner / role / extension / ACL / trigger / fixture), what was changed (description, not dump text), reason, effect on fidelity, approval reference. Record the SHA-256 of `schema.restore.sql` after all edits.

### 4.8 The `auth.users` trigger

Route b's `public`-only dump does **not** contain the trigger `on_auth_user_created_profile` (route a: check review X5).

- Check after the restore: X-6 (§5.4).
- If absent: recreate **only the trigger statements**, lines 21–24 of `backend/supabase/migrations/202608130001_create_profile_on_signup.sql` (`drop trigger if exists …` and `create trigger on_auth_user_created_profile after insert on auth.users for each row execute procedure public.handle_new_user_profile();`). Local only; deviation DV-T.
- **Do NOT run lines 1–19 of that file.** They redefine `handle_new_user_profile()` with the 2026-08 body and would overwrite the live production body restored from the dump.
- Expected production state (D-2 Q1 `10-e`): `on_auth_user_created_profile:O`. Without D-2 this is an assumption, recorded in DV-T. Other production triggers on `auth.users`, if any, are unknown and not recreated (§9 U-7).

---

## 5. Fidelity verification (approval: "local SQL")

### 5.1 Q1 and Q2 on the local stack

- Copy the **Q1** block from `production-schema-comparison-plan.md` §4 **verbatim** into `C:\l3a-b2\work\q1.sql` and record its SHA-256. The production D-2 run must use the same text (same hash).
- Run: `docker exec` + `psql -U postgres -d postgres -A -F '|' -f` (file copied in with `docker cp`). NOT EXECUTED.
- **Q2** only if local `21c-i` shows a pg_cron version. With route b it will not (the `cron` schema is not dumped and pg_cron is not enabled locally by default; inference).

### 5.2 Row-by-row comparison with production's D-2 output

Compare `(check_id, found)` for all 55 rows. Allowed differences:

| Row(s) | Allowed difference | Why |
|---|---|---|
| `21c-i`, Q2 | `MISSING` locally vs. a version in production | pg_cron and its job are not restored (L3a does not need them) |
| `10-e` | Equal only after DV-T | Trigger recreated locally |
| `08-h`, `21b-d`, `21c-f`, `21d-f`, `27-d` | **None with option N.** With option K, only extra `true` values explained by local defaults (L-6) | ACL fidelity (§4.5) |

Any other difference: **STOP**, record, report.

**Without D-2:** only the dump can be compared with the local stack (5.3). That proves the restore is complete (nothing skipped or altered while loading). It does **not** prove that the dump reflects production fully: excluded schemas, the `auth` trigger, pg_cron, objects changed after the dump, and production-side privileges are not independently confirmed.

### 5.3 Dump ↔ local completeness

Count statements in the restore copy (count-only, like §3.2: `^CREATE TABLE`, `^CREATE (OR REPLACE )?FUNCTION`, `^CREATE POLICY`, `^CREATE (UNIQUE )?INDEX`, `^CREATE (OR REPLACE )?TRIGGER`, `ENABLE ROW LEVEL SECURITY`, `^CREATE (OR REPLACE )?VIEW`, `^CREATE SEQUENCE`, `ADD CONSTRAINT`) minus commented-out deviation lines, and compare with X-8. Indexes in the catalog include primary-key and unique-constraint indexes, so compare `indexes` with `CREATE INDEX` + PK/UNIQUE constraints (inference). STOP on an unexplained mismatch.

### 5.4 Extra read-only checks (NOT EXECUTED)

Already covered elsewhere and reused, not copied: Q1 (comparison plan §4) and the branch plan's 4b, 4c, 4d and 4e (`docs/L3A-SUPABASE-BRANCH-TEST-PLAN.md` §4), which check the L3a prerequisites (`set_updated_at`, `auth.uid`, the 7 `audit_logs` columns, the append-only trigger, the `clients` status check, the `client_memberships` and `profiles` checks, `clients.country_id` nullability) and take the function-md5 snapshot. Additional:

```sql
-- X-1. RLS on every public table. NOT EXECUTED
select c.relname, c.relrowsecurity, c.relforcerowsecurity
from pg_catalog.pg_class c join pg_catalog.pg_namespace n on n.oid = c.relnamespace
where n.nspname = 'public' and c.relkind in ('r', 'p') order by 1;

-- X-2. Policy count and names per table. NOT EXECUTED
select tablename, count(*) as policies, string_agg(policyname || ':' || cmd, ', ' order by policyname) as names
from pg_catalog.pg_policies where schemaname = 'public' group by tablename order by 1;

-- X-3a. Table/view/sequence ACLs and owners. NOT EXECUTED
select c.relname, c.relkind, pg_catalog.pg_get_userbyid(c.relowner) as owner, coalesce(c.relacl::text, '<default>') as acl
from pg_catalog.pg_class c join pg_catalog.pg_namespace n on n.oid = c.relnamespace
where n.nspname = 'public' and c.relkind in ('r', 'p', 'v', 'm', 'S') order by 1;

-- X-3b. Function ACLs, owners, attributes. NOT EXECUTED
select p.oid::regprocedure::text as fn, pg_catalog.pg_get_userbyid(p.proowner) as owner, coalesce(p.proacl::text, '<default>') as acl,
       p.prosecdef, p.provolatile, coalesce(array_to_string(p.proconfig, ','), '') as config
from pg_catalog.pg_proc p join pg_catalog.pg_namespace n on n.oid = p.pronamespace
where n.nspname = 'public' order by 1;

-- X-4. profiles columns incl. phone (00-a), NOT NULL and defaults. NOT EXECUTED
select column_name, data_type, is_nullable, column_default
from information_schema.columns where table_schema = 'public' and table_name = 'profiles' order by ordinal_position;

-- X-5. Other L3a dependencies not in Q1 or branch plan 4c. NOT EXECUTED
select
  (select string_agg(column_name || ':' || data_type || ':' || is_nullable, ', ' order by column_name)
     from information_schema.columns where table_schema = 'public' and table_name = 'clients'
      and column_name in ('id', 'company_name', 'email', 'phone', 'client_type', 'address', 'country_id', 'status', 'deleted_at')) as clients_cols,
  (select string_agg(column_name || ':' || is_nullable, ', ' order by column_name)
     from information_schema.columns where table_schema = 'public' and table_name = 'client_memberships'
      and column_name in ('client_id', 'user_id', 'membership_role', 'status')) as memberships_cols,
  (select pg_catalog.pg_get_constraintdef(c.oid) from pg_catalog.pg_constraint c
    where c.conrelid = to_regclass('public.audit_logs') and c.conname = 'audit_logs_action_check') as audit_action_check,
  (select string_agg(column_name, ', ' order by column_name)
     from information_schema.columns where table_schema = 'public' and table_name = 'countries'
      and column_name in ('id', 'deleted_at')) as countries_cols,
  to_regclass('public.countries') is not null as has_countries;

-- X-6. All non-internal triggers on auth.users (10-e covers only the sign-up one). NOT EXECUTED
select t.tgname, t.tgenabled, p.oid::regprocedure::text as fn, md5(pg_catalog.pg_get_triggerdef(t.oid)) as def_md5
from pg_catalog.pg_trigger t join pg_catalog.pg_proc p on p.oid = t.tgfoid
where t.tgrelid = to_regclass('auth.users') and not t.tgisinternal order by 1;

-- X-7. Default privileges. NOT EXECUTED
select pg_catalog.pg_get_userbyid(d.defaclrole) as role, coalesce(n.nspname, '<global>') as schema,
       d.defaclobjtype, d.defaclacl::text
from pg_catalog.pg_default_acl d left join pg_catalog.pg_namespace n on n.oid = d.defaclnamespace order by 1, 2, 3;

-- X-8. Object counts in public. NOT EXECUTED
select
  (select count(*) from pg_catalog.pg_class c join pg_catalog.pg_namespace n on n.oid = c.relnamespace where n.nspname = 'public' and c.relkind in ('r', 'p')) as tables,
  (select count(*) from pg_catalog.pg_class c join pg_catalog.pg_namespace n on n.oid = c.relnamespace where n.nspname = 'public' and c.relkind = 'v') as views,
  (select count(*) from pg_catalog.pg_class c join pg_catalog.pg_namespace n on n.oid = c.relnamespace where n.nspname = 'public' and c.relkind = 'm') as matviews,
  (select count(*) from pg_catalog.pg_class c join pg_catalog.pg_namespace n on n.oid = c.relnamespace where n.nspname = 'public' and c.relkind = 'S') as sequences,
  (select count(*) from pg_catalog.pg_class c join pg_catalog.pg_namespace n on n.oid = c.relnamespace where n.nspname = 'public' and c.relkind = 'i') as indexes,
  (select count(*) from pg_catalog.pg_proc p join pg_catalog.pg_namespace n on n.oid = p.pronamespace where n.nspname = 'public') as functions,
  (select count(*) from pg_catalog.pg_policies where schemaname = 'public') as policies,
  (select count(*) from pg_catalog.pg_trigger t join pg_catalog.pg_class c on c.oid = t.tgrelid join pg_catalog.pg_namespace n on n.oid = c.relnamespace
    where n.nspname = 'public' and not t.tgisinternal) as triggers,
  (select count(*) from pg_catalog.pg_constraint c join pg_catalog.pg_namespace n on n.oid = c.connamespace where n.nspname = 'public') as constraints;

-- X-9. Extensions. NOT EXECUTED
select extname, extversion, extnamespace::regnamespace::text as schema from pg_catalog.pg_extension order by 1;
```

All of these return names, flags, ACL text, counts and md5 values only; no rows from user tables.

### 5.5 STOP criteria

- Postgres major ≠ 17.
- A Q1 difference outside the §5.2 table.
- A dump ↔ local count mismatch that is not a logged deviation.
- Any table with `ENABLE ROW LEVEL SECURITY` in the dump but `relrowsecurity = false` locally (X-1).
- `on_auth_user_created_profile` missing or not `O` after §4.8 (X-6).
- `profiles.phone` missing (X-4): that would mean production lacks it (R-G): urgent, separate report.
- Any L3a object already present (branch plan 4b).
- Any L3a dependency (X-5, branch plan 4c) missing or with a different shape.

---

## 6. L3a regression procedure (approval: "local L3a run"; D-5 if needed)

All runs: `docker exec supabase_db_l3a-b2-local psql -U postgres -d postgres -v ON_ERROR_STOP=1 …`. Files are copied into the container with `docker cp` (a read of the repo, not an edit):

```powershell
# NOT EXECUTED
docker exec supabase_db_l3a-b2-local mkdir -p /tmp/l3a
docker cp C:\l3a-b2\work\guard_g.sql supabase_db_l3a-b2-local:/tmp/l3a/guard_g.sql
docker cp d:\aiptconnect\backend\supabase\migrations\202612120001_l3a_client_laravel_links.sql supabase_db_l3a-b2-local:/tmp/l3a/
docker cp d:\aiptconnect\backend\supabase\tests\client_laravel_links.sql supabase_db_l3a-b2-local:/tmp/l3a/
# Record the SHA-256 of each source file (Get-FileHash) in b2-07-l3a-run.txt.
```

### 6.1 Guard

- **Structural:** every command goes through `docker exec` into the local db container. That container has no production credentials, and no remote host is named.
- **Guard G** (branch plan, "Guard block G"): used unchanged, saved as `C:\l3a-b2\work\guard_g.sql`. After a schema-only restore, `auth.users`, `profiles` and `clients` are empty, so G passes. If G fails, the target is not the empty local stack: STOP.
- Adaptation (no repo edit): instead of pasting G after the regression's `BEGIN;`, psql runs `-f guard_g.sql` first in the same session with `ON_ERROR_STOP=1`, so a failing guard stops psql before the regression starts.

### 6.2 Order (all NOT EXECUTED)

| # | Step | Command shape | Pass |
|---|---|---|---|
| 1 | Pre-checks | branch plan 4b, 4c, 4d; 4e snapshot saved | 4b all null; 4c all present; 4d only expected triggers |
| 2 | Apply L3a | `psql … --single-transaction -f /tmp/l3a/guard_g.sql -f /tmp/l3a/202612120001_l3a_client_laravel_links.sql` | No error |
| 3 | Apply again (idempotency) | same as 2 | No error |
| 4 | Catalog checks | branch plan 7a–7d; 7e = repeat 4e and diff | 7a–7d exact; 7e differs only by the new table, its 2 policies and 5 functions |
| 5 | D-5 gate | see 6.3 | |
| 6 | Regression | `psql … -f /tmp/l3a/guard_g.sql -f /tmp/l3a/client_laravel_links.sql` (the file has its own `BEGIN;`…`ROLLBACK;`; with D-5, the `.d5.sql` copy instead) | Final row starts with `Passed:`; no `FAIL` |
| 7 | Residue | branch plan §6 residue query | all 0 |
| 8 | Post snapshot | X-8, X-3a/b for `client_laravel_links` and the 5 functions | Matches step 4 |

### 6.3 D-5 and fixture risks

- If Q1 `21d-a` = `true` locally (production has 210004), the regression's 4 `clients` inserts with `client_type 'Corporate'` (lines 30–35) fail before any L3a check runs. **Do not run it.** With D-5 approval, make a test-only copy `C:\l3a-b2\work\client_laravel_links.d5.sql` with `'Corporate'` → `'direct'` (4 values), record both SHA-256 values and the diff in DV-F. The repo file is not edited.
- If `09-a` shows `country_id=NO`: the fixtures get `country_id` NULL (no countries in a schema-only restore) and fail. STOP and ask (would need a further test-only fixture decision).
- If any other NOT NULL column without a default exists on `clients` or `profiles` in production (X-4, X-5), fixture inserts may fail. STOP and report; do not patch silently.
- The live `handle_new_user_profile` body fires on the 19 `auth.users` inserts. They carry no metadata, so the self-registration branch runs and writes `profiles.phone`. If `phone` is missing: R-G (STOP, §5.5).
- `postgres` must be able to insert into `auth.users` and `SET LOCAL ROLE anon/authenticated` locally. If permission is denied, STOP (running as another role would be a deviation needing approval).

### 6.4 Check 4c and default privileges

Check 4c (regression line 187) runs `SELECT 1 FROM public.audit_logs` as `authenticated` with no exception handler. It needs a SELECT grant on `audit_logs` for `authenticated` (V-5: no migration grants it; it comes from production's defaults). With option N the local grant equals the dump's grant. If 4c stops with `permission denied`, that is a **finding about production's grants**, not a local glitch: record it and STOP. Do not add a grant or edit the test (any test change is a new D-5-type decision).

### 6.5 Mutation checks (optional, local only)

Each runs in one session as `begin; <mutation>; \i regression` (the regression's own `BEGIN` only warns; its `ROLLBACK`, or the error that ends the session, undoes the mutation). Afterwards repeat 7c/4e to confirm the original functions are unchanged.

| ID | Mutation (local, rolled back) | Expected |
|---|---|---|
| M-1 | `current_client_tenant_id()` without `c.status = 'Active'` | `FAIL 4v` |
| M-2 | `is_active_administrator()` without `p.status = 'active'` | `FAIL 2e` |
| M-3 | `grant insert on public.client_laravel_links to authenticated` | `FAIL 2b` |

### 6.6 Evidence (repo, docs only; no dump content, no secrets)

Under `docs/evidence/l3a-supabase-branch-test/`:

| File | Content |
|---|---|
| `b2-01-tool-versions.txt` | WSL, Docker, CLI, `postgres:17` image digest, local `select version()` |
| `b2-02-dump-manifest.txt` | Route, tool version, flags (no host/user/password), times, size, SHA-256/MD5, read-only test result |
| `b2-03-dump-review.txt` | §3.2 counts and the classification of each non-zero count |
| `b2-04-restore.txt` | Restore result; error code + first line + line number only |
| `b2-05-deviations.md` | §4.7 log |
| `b2-06-fidelity.txt` | Q1 local output, diff against D-2, X-1…X-9, §5.3 counts |
| `b2-07-l3a-run.txt` | Steps 1–8 of §6.2, timings, "Passed" row, residue counts |
| `b2-08-mutations.txt` | Optional §6.5 |
| `b2-09-cleanup.txt` | §7 checks and final `git status --short` |

**This run does NOT approve applying L3a to production.** That has its own plan and approval.

---

## 7. Cleanup and removal (approval: "cleanup")

### 7.1 Stop the stack (this project only)

```powershell
# NOT EXECUTED. Never --all.
supabase stop --no-backup --workdir C:\l3a-b2\stack      # --no-backup "Deletes all data volumes after stopping"
docker ps -a --filter "name=l3a-b2-local"                # expect none
docker volume ls --filter "name=l3a-b2-local"            # expect none (also try label filter com.supabase.cli.project=l3a-b2-local; verify)
docker network ls --filter "name=l3a-b2-local"           # expect none
```
Source: https://supabase.com/docs/reference/cli/supabase-stop

### 7.2 Images (optional)

`docker image ls` → remove the Supabase and `postgres:17` images by ID with `docker image rm`. List first; remove only images pulled for this test.

### 7.3 Dump and temp folder

```powershell
# NOT EXECUTED
Remove-Item C:\l3a-b2\dump\schema.sql, C:\l3a-b2\dump\schema.restore.sql
Remove-Item -Recurse C:\l3a-b2
cipher /w:C:\          # optional: overwrite free space on C: after the deletion (slow; built into Windows)
```
- `Remove-Item` does not use the Recycle Bin.
- On SSDs, overwriting free space is not guaranteed to erase old blocks (TRIM, wear levelling). The file was also copied into the db container (inside Docker's WSL disk); it is deleted with the container, but the disk image is not zeroed. If that matters, uninstall Docker Desktop (7.6) or use Docker Desktop's data purge (verify).
- Secure-delete tools such as Sysinternals SDelete are extra software (separate approval).

### 7.4 Session secrets

```powershell
# NOT EXECUTED
Remove-Item Env:PGPASSWORD, Env:PROD_DB_URL, Env:PGHOST, Env:PGUSER, Env:PGOPTIONS -ErrorAction SilentlyContinue
Clear-History
```
- Close the terminal.
- Open `(Get-PSReadLineOption).HistorySavePath` in an editor and delete any line containing a password, a full URL or the pooler host with credentials (there should be none if §2.3 was followed).

### 7.5 Password rotation (optional, production change)

If there is **any** doubt that the password leaked (typed on a command line, pasted anywhere, captured in history or screen share): rotate it in Dashboard → Database. This is a **production change** that can break anything using the password; it needs its own approval and an impact check first.

### 7.6 Optional uninstall

Supabase CLI, Scoop, Docker Desktop, WSL 2 (§1.7).

### 7.7 Final repo check

`git status --short` must show only the new `b2-*` evidence files and these docs, plus the items already present before the run (`frontend/next-env.d.ts`, `docs/L3A-SUPABASE-BRANCH-TEST-PLAN.md`, `docs/evidence/`, `ipt-connect-pack/docs/tasks/L4a-user-account-integration.md`), unchanged.

---

## 8. Approval register (in execution order)

Every row needs its own explicit approval. Who: **U** = user, **C** = Claude.

| # | Action | Who | Target | Risk | Stop condition |
|---|---|---|---|---|---|
| A-1 | D-2: Q1 (and Q2) in the SQL Editor | U | Production, read | Wrong project selected | URL ≠ `davupzevvsngppcrynoj`; any error |
| A-2 | D-3: Q3 (optional) | U | Production, read (aggregates) | Reads 2 tables (counts/labels) | Q1 shows the tables absent |
| A-3 | B2-D3: Docker Desktop licence | U | Decision | Licence cost/compliance | User says no → Rancher/Podman re-plan |
| A-4 | WSL 2 install/update | U (admin) | Local machine | Reboot, system change | Version < 2.1.5 after update |
| A-5 | Docker Desktop install | U | Local machine | System change, disk | Install error; virtualisation off |
| A-6 | Scoop + Supabase CLI install (or npx) | U (or C if allowed) | Local machine | Supply chain | Install error; unexpected version |
| A-7 | Create `C:\l3a-b2\{stack,dump,work}` | C or U | Local machine | None | Path inside the repo |
| A-8 | `supabase init` + temp `config.toml` edits | C | Local machine | Running in the wrong folder | `.temp/project-ref` exists; cwd in repo |
| A-9 | `supabase start` (empty stack) | C | Local stack | RAM/ports | Major ≠ 17; port clash |
| A-10 | B2-D1: choose dump route | U | Decision | — | — |
| A-11 | Local pre-tests: dry run / read-only pass-through (§2.5) | C | Local stack | None | `show` ≠ `on` locally |
| A-12 | Optional production `show default_transaction_read_only` via pooler | U | Production, read | Connection with privileged password | Returns `off` → user decides |
| A-13 | **Production schema dump** (tool, credentials, scope, storage named) | U | Production, read | Password exposure; locks (mitigated) | Any error; no retries |
| A-14 | Store dump in `C:\l3a-b2\dump\`, hash, review (count-only) | U (C count-only if allowed) | Local machine | Secrets in dump | Any §3.3 finding |
| A-15 | B2-D2: local default-privilege neutralisation | C | Local stack | Fidelity | X-7 rows not understood |
| A-16 | Restore + logged deviations | C | Local stack | Fidelity loss | Any error not covered by §4.6 table |
| A-17 | `auth.users` trigger recreation (lines 21–24 only) | C | Local stack | Overwriting live function (prevented) | D-2 `10-e` differs |
| A-18 | Fidelity checks Q1/Q2, X-1…X-9 | C | Local stack | None (read-only) | §5.5 |
| A-19 | D-5 test-only fixture copy (if `21d-a` = true) | U decides, C does | Local file outside repo | Test meaning | Any other fixture failure |
| A-20 | L3a run: guard G, migration ×2, regression, catalog checks | C | Local stack | None to production | §6.2 pass column |
| A-21 | Mutation checks (optional) | C | Local stack | None | Expected FAIL not seen |
| A-22 | Save `b2-*` evidence files | C | Repo docs | Leaking dump text/secrets | Any secret or dump content in a file |
| A-23 | Cleanup (stop, volumes, dump, folder, env, history) | C + U | Local machine | Leftover copies | Containers/volumes still listed |
| A-24 | Password rotation (optional) | U | **Production change** | Breaks services using the password | Impact check not done |
| A-25 | Uninstall tools (optional) | U | Local machine | None | — |
| A-26 | Commit of docs/evidence on this branch (no push) | C | Repo | Wrong files staged | Anything besides docs/evidence staged |

Not in this register and **not approved by anything here**: applying L3a to production, history repair, grant or security fixes (R-A…R-H), creating a production read-only role.

---

## 9. Risks and unknowns

| # | Risk / unknown | Maps to | Mitigation |
|---|---|---|---|
| U-1 | Local image is Postgres 17.x; the minor may differ from 17.6 | L-10 | Record both; major must match; minor differences accepted and noted |
| U-2 | Local default privileges differ; `pg_dump` grants are relative to built-in defaults (inference) | L-6, R-B, R-C, R-D, check 4c | Option N (§4.5); X-3/X-7 comparison; §5.2 |
| U-3 | Hosted-only pieces missing: Supavisor, PostgREST/Auth/API config, API keys, Edge Functions, storage objects, vault secrets; local GoTrue's `auth` schema version may differ from production | branch plan R7, R11 | L3a's database objects need none of them; app-level tests stay out of scope |
| U-4 | Whether `supabase db dump --dry-run` connects | — | Dry run only against the local stack (§2.5) |
| U-5 | Whether read-only startup options pass through the session pooler and the CLI's Docker `pg_dump` | §11.2 dump rules | Route b with `PGOPTIONS`; local test; optional production `show`; `pg_dump`'s own read-only transaction |
| U-6 | CLI flag drift v3 → v4 (`--db-url`/`--linked`/`--local` deprecated, removed in v4; `--remote` new); `--workdir`, `start -x` unconfirmed | — | Record version; `--help` before each command; route b avoids the CLI for the dump |
| U-7 | CLI exclusions/post-processing unknown; `public`-only dump misses the `auth.users` trigger, other auth triggers and other user schemas | R-G, `10-e` | §4.8 recreation (lines 21–24 only); X-6; optional schema-name list (§2.1) |
| U-8 | Docker containers usually lack IPv6, so the direct connection fails | — | Session pooler, port 5432; never 6543 |
| U-9 | Restore needs deviations (owners, roles, extensions) | L-7 | Logged; STOP if one touches an L3a dependency |
| U-10 | Snapshot drift: production can change between D-2, the dump and the production apply | L-8 | D-2 and dump on the same day; re-check before the production apply |
| U-11 | Data-only changes absent (countries, pricing seed, 12090001) | L-3, D-5 | Regression needs only schema; `country_id` NULL relies on 200009 (`09-a`) |
| U-12 | Secrets or personal data inside function bodies/comments | §11.2 review rules | §3.2 review; discard on any finding |
| U-13 | Credential exposure: history, screen share, process command line (route a) | S-5 | §2.3; route b; §7.4–7.5 |
| U-14 | `pg_dump` ACCESS SHARE locks on production tables | — | Schema only, seconds; `--lock-wait-timeout=5s` |
| U-15 | `postgres` locally may lack rights the regression needs (`auth.users` insert, `SET ROLE`) | branch plan §6 notes | STOP; any role change is a deviation needing approval |
| U-16 | Docker Desktop licence | B2-D3 | User decision |
| U-17 | R-A: production may have the 010 body; invited sign-ups untested by the regression | R-A | Regression uses the self-registration path only; R-A stays a D-6 item |

---

## 10. Estimated time and cost

| Phase | Estimate |
|---|---|
| WSL 2 + Docker Desktop + CLI install (incl. possible reboot) | 30–90 min |
| First image pulls (Supabase stack + `postgres:17`) | 10–30 min, bandwidth dependent |
| D-2 + dump + review | 30–45 min |
| Restore, deviations, fidelity checks | 30–60 min |
| L3a run, evidence | 30–60 min |
| Cleanup | 15 min |
| **Total** | about half a working day |

- **Cloud cost: none.** No branch, no new project; production compute is used only for the brief read-only dump (and D-2).
- **Local resources:** ≥ 8 GB RAM total (Docker), ≥ 7 GB free for `supabase start` (16 GB total recommended); ~20 GB free disk (estimate: images plus WSL disk).
- **Licence:** Docker Desktop may need a paid subscription (B2-D3).

## Sources (fetched 2026-12-12; items marked "summary" or "verify" must be re-checked before execution)

- https://supabase.com/docs/guides/local-development/cli/getting-started
- https://supabase.com/docs/reference/cli/supabase-start
- https://supabase.com/docs/reference/cli/supabase-db-dump (flags read as summary only: re-check with `supabase db dump --help`)
- https://supabase.com/docs/guides/local-development/cli/config (summary)
- https://supabase.com/docs/reference/cli/supabase-stop
- https://supabase.com/docs/guides/platform/migrating-within-supabase/backup-restore
- https://supabase.com/docs/guides/database/connecting-to-postgres
- https://docs.docker.com/desktop/setup/install/windows-install/
