# L3a: Read-only production schema comparison: proposal

**Status: PROPOSED — NOT APPROVED — NOT EXECUTED**

| Item | Value |
|---|---|
| Prepared | 2026-12-12 |
| Branch (git) | `task/l3a-phase1-laravel-links` (HEAD `490e67e`) |
| Target, if approved | Production `davupzevvsngppcrynoj` only, Dashboard → SQL Editor, read-only |
| Never touched | Staging `ebaduymzezrmqlzmobkq` (DO NOT ACCESS) |
| Inputs | `migration-history-comparison.md`, `repo-migrations.tsv`, the 11 migration files in `backend/supabase/migrations/` |
| How this was prepared | Only the local repository files were read. No connection to Supabase, no API calls. After D-4 approval, Q1–Q3 were validated **locally only** in in-memory PGlite (§10). |
| Decisions so far | D-1 approved and done; D-4 approved and done; **D-2 and D-3 NOT APPROVED** |

---

## 0. Correction to the earlier report: there are 11, not 10

`migration-history-comparison.md` lists **12** repository migrations missing from production's history: **11 non-L3a** plus L3a `202612120001`. Its "Interpretation" section says "10" in three places (lines 42, 43 and 59). That count is wrong; the table above it is correct. This proposal covers all **11**:

| # | Version | Name |
|---|---|---|
| 1 | 202611200007 | add_invitation_message |
| 2 | 202611200008 | get_tenants_page |
| 3 | 202611200009 | clients_nullable_for_invitation |
| 4 | 202611200010 | invited_client_status_active |
| 5 | 202611210001 | t7_device_sessions_and_metadata |
| 6 | 202611210002 | t7_approve_device_rpc |
| 7 | 202611210003 | t8c_database_optimizations |
| 8 | 202611210004 | t9a_pricing_sheet |
| 9 | 202611210005 | materialize_fees |
| 10 | 202611270001 | get_workbook_sheet_rpc |
| 11 | 202612090001 | t15e_rename_procedures_to_workbook |

I did not edit the earlier file. Correcting it is a one-word change that needs your OK (decision D-1).

---

## 1. Purpose

Production's migration history stops at `202611200006`. PROGRESS.md records that at least `202611200007` and `202612090001` were run by hand in the SQL Editor. **The history does not tell us what is live.** This proposal says, for each of the 11 migrations, which database objects it creates or changes and how to tell from **catalog metadata only** whether each change is present in production.

The answer decides how the L3a branch test (`docs/L3A-SUPABASE-BRANCH-TEST-PLAN.md`) must build its branch. See section 7.

---

## 2. Safety rules for the eventual run (if approved)

1. **Production only.** Before running anything, the operator confirms the Dashboard URL contains `davupzevvsngppcrynoj`. Staging is never opened.
2. **Read-only statements only.** Q1 and Q2 are single `SELECT` statements over system catalogs (`pg_catalog`, `information_schema`, `cron.job`). They contain no `INSERT`, `UPDATE`, `DELETE`, DDL, `GRANT`, function calls with side effects, or `set_config`.
3. **No user, customer, or credential data.** Q1 returns table, column, index, constraint, policy, and function **names**, booleans, privilege flags, and **md5 hashes** of function bodies. The function bodies themselves are not returned.
4. **Q3 is optional and touches tables.** It returns only one count of pricing configuration rows, one yes/no, and two status labels for catalog procedures. It returns no customer, user, quotation, or audit rows. It needs its own yes or no (decision D-3).
5. **The SQL Editor's "Run" executes whatever is pasted.** The operator pastes **one** query at a time, exactly as written here. Nothing else.
6. **Evidence:** the result grid is exported or pasted into `docs/evidence/l3a-supabase-branch-test/production-schema-comparison-results.md`. Function bodies, secrets, and row data are not pasted.
7. **No follow-up writes.** Repairing the history (`migration repair`), applying a missing migration, or changing grants are **separate tasks** and are **not** part of this proposal.

---

## 3. What each migration changes

Taken from the repository files, which were read and not modified.

| Migration | Objects and changes | Kind |
|---|---|---|
| **200007** add_invitation_message | `user_invitations.invitation_message text`; `client_invitations.invitation_message text` (both `add column if not exists`) | schema |
| **200008** get_tenants_page | Indexes `idx_clients_email_lower_active` (clients, `lower(email)`, partial), `idx_client_invitations_client_latest`, `idx_devices_user_active`, `idx_profiles_client_id`. Function `get_tenants_page(text,text,text,text,text,date,date,text,text,integer,integer)`: plpgsql, SECURITY DEFINER, STABLE, `search_path=''`. `revoke all … from public`; `grant execute … to service_role` | schema + privileges |
| **200009** clients_nullable_for_invitation | `clients.phone`, `client_type`, `address`, `country_id`: `DROP NOT NULL` | schema |
| **200010** invited_client_status_active | `create or replace function handle_new_user_profile()`. The invited-user branch now inserts `status='active'`, `approval_status='approved'`, `account_status='active'`, and inserts `client_memberships.status = 'active'` (was `'pending'` in 200006) | function body only |
| **210001** t7_device_sessions_and_metadata | `devices`: `device_name`, `device_type` (default `'Unknown'` + check Desktop/Laptop/Mobile/Tablet/Unknown), `browser`, `operating_system`. `login_requests.approved_by_device_id text`. New table `device_sessions` (10 columns, status check, revoked_reason check), indexes `device_sessions_device_status_idx`, `device_sessions_user_status_idx`, `device_sessions_auth_session_idx`, trigger `device_sessions_set_updated_at`, RLS on, policies `device_sessions_own_read`, `device_sessions_admin_read`. `audit_logs_action_check` dropped and re-added, adding `device_register/approve/deny/revoke` | schema + RLS |
| **210002** t7_approve_device_rpc | Function `approve_device_login(uuid,uuid,text)`: plpgsql, SECURITY DEFINER, `search_path=''`. Revoked from public, anon, authenticated; granted to service_role | function + privileges |
| **210003** t8c_database_optimizations | Indexes `idx_devices_user_status`, `idx_device_sessions_user_status`, `idx_login_requests_user_status_created`, `idx_unblock_requests_user_status`. Table `audit_logs_archive` (`LIKE audit_logs INCLUDING DEFAULTS INCLUDING CONSTRAINTS`, **no RLS**, comment). **pg_cron job** `archive-old-audit-logs` (`0 3 1 * *`, moves audit_logs older than 12 months) | schema + scheduled job |
| **210004** t9a_pricing_sheet | **Data:** `update clients set client_type = null where client_type in ('Corporate','Law Firm','Consultant','Individual')`. `clients_client_type_check` replaced with `null or in ('chinese','non_chinese','direct')`. New table `pricing_sheet` (checks, `unique(client_type,item_key)`, trigger `pricing_sheet_set_updated_at`, RLS, `revoke all from public, anon`, grants, policies `pricing_sheet_admin_all`, `pricing_sheet_authenticated_read`). **Data:** seeds 21 rows (`on conflict do nothing`). `quotations.pricing_client_type varchar(20)` (+ check), `quotations.pricing_snapshot jsonb`, 2 column comments | schema + data |
| **210005** materialize_fees | Tables `materialized_fees`, `materialized_class_rates`, `materialized_addon_fees` (checks, unique `mf_unique`/`mcr_unique`/`maf_unique`), 7 indexes `idx_mf_*`, `idx_mcr_*`, `idx_maf_*`, RLS on, 6 policies `*_read` and `*_service_write` | schema + RLS |
| **270001** get_workbook_sheet_rpc | Function `get_workbook_sheet(integer)`: sql, STABLE, SECURITY DEFINER, `search_path=''`. Execute granted to service_role **and authenticated** | function + privileges |
| **12090001** t15e_rename_procedures_to_workbook | **Data only:** two `update public.procedures` by fixed id and old name (`Recording of Assignment` → `Recordal of Assignment`; `Change of Name/Address` → `Change of Name or Address`), and the matching `detail_text`. No schema change | data |

---

## 4. Exact SQL (for review, NOT EXECUTED)

### Q1: catalog fingerprint (one `SELECT`, metadata only)

Returns one row per check: `check_id`, `migration`, `item`, `expected`, `found`. `found = 'MISSING'` means the object is absent.

```sql
-- L3a production schema comparison: Q1 (catalog metadata only)
-- STATUS: PROPOSED — NOT APPROVED — NOT EXECUTED
-- Single SELECT. No DML/DDL. Returns names, booleans, privilege flags and md5 hashes; no row data.
with
f as (
  select k, o::oid as oid
  from (values
    ('get_tenants_page',        to_regprocedure('public.get_tenants_page(text,text,text,text,text,date,date,text,text,integer,integer)')),
    ('handle_new_user_profile', to_regprocedure('public.handle_new_user_profile()')),
    ('approve_device_login',    to_regprocedure('public.approve_device_login(uuid,uuid,text)')),
    ('get_workbook_sheet',      to_regprocedure('public.get_workbook_sheet(integer)'))
  ) v(k, o)
),
fa as (
  select f.k,
         (f.oid is not null)                                         as present,
         md5(p.prosrc)                                               as body_md5,
         p.prosecdef::text || '|' || p.provolatile::text || '|' || coalesce(array_to_string(p.proconfig, ','), '') as attrs,
         has_function_privilege('anon',          f.oid, 'EXECUTE')::text || '|' ||
         has_function_privilege('authenticated', f.oid, 'EXECUTE')::text || '|' ||
         has_function_privilege('service_role',  f.oid, 'EXECUTE')::text            as exec_anon_auth_svc,
         p.prosrc                                                    -- used only for markers below; never selected
  from f
  left join pg_catalog.pg_proc p on p.oid = f.oid
),
col as (
  select table_name::text as tbl, column_name::text as col, data_type::text as data_type,
         is_nullable::text as is_nullable, column_default::text as col_default, ordinal_position
  from information_schema.columns
  where table_schema = 'public'
),
idx as (
  select indexname::text as indexname, tablename::text as tablename
  from pg_catalog.pg_indexes
  where schemaname = 'public'
),
con as (
  select cl.relname::text as tbl, c.conname::text as conname, c.contype::text as contype,
         pg_catalog.pg_get_constraintdef(c.oid) as def
  from pg_catalog.pg_constraint c
  join pg_catalog.pg_class cl     on cl.oid = c.conrelid
  join pg_catalog.pg_namespace n  on n.oid  = cl.relnamespace
  where n.nspname = 'public'
),
tbl as (
  select cl.relname::text as relname, cl.oid, cl.relrowsecurity
  from pg_catalog.pg_class cl
  join pg_catalog.pg_namespace n on n.oid = cl.relnamespace
  where n.nspname = 'public' and cl.relkind in ('r', 'p')
),
pol as (
  select tablename::text as tablename, policyname::text as policyname
  from pg_catalog.pg_policies
  where schemaname = 'public'
)
select check_id, migration, item, expected, coalesce(found, 'MISSING') as found
from (
  -- Context (added after D-4): live-only column that no repo migration creates (see R-G)
  select '00-a' as check_id, '(live-only)' as migration, 'profiles.phone type (written by handle_new_user_profile since 200003)' as item,
         'present, any type' as expected,
         (select data_type from col where tbl = 'profiles' and col = 'phone') as found

  -- 202611200007 add_invitation_message
  union all select '07-a', '202611200007', 'user_invitations.invitation_message type', 'text',
         (select data_type from col where tbl = 'user_invitations' and col = 'invitation_message')
  union all select '07-b', '202611200007', 'client_invitations.invitation_message type', 'text',
         (select data_type from col where tbl = 'client_invitations' and col = 'invitation_message')

  -- 202611200008 get_tenants_page
  union all select '08-a', '202611200008', 'index idx_clients_email_lower_active on', 'clients',
         (select tablename from idx where indexname = 'idx_clients_email_lower_active')
  union all select '08-b', '202611200008', 'index idx_client_invitations_client_latest on', 'client_invitations',
         (select tablename from idx where indexname = 'idx_client_invitations_client_latest')
  union all select '08-c', '202611200008', 'index idx_devices_user_active on', 'devices',
         (select tablename from idx where indexname = 'idx_devices_user_active')
  union all select '08-d', '202611200008', 'index idx_profiles_client_id on', 'profiles',
         (select tablename from idx where indexname = 'idx_profiles_client_id')
  union all select '08-e', '202611200008', 'function get_tenants_page(11 args) present', 'true',
         (select present::text from fa where k = 'get_tenants_page')
  union all select '08-f', '202611200008', 'get_tenants_page body md5', 'bc50ab9fadafbbe5b426d8b76e4d191e (LF) or a99d05cba3fc49d57179f6a7a695769b (CRLF)',
         (select body_md5 from fa where k = 'get_tenants_page')
  union all select '08-g', '202611200008', 'get_tenants_page secdef|volatility|config', 'true|s|search_path=""',
         (select attrs from fa where k = 'get_tenants_page')
  union all select '08-h', '202611200008', 'get_tenants_page EXECUTE anon|authenticated|service_role', 'intent: false|false|true (see R-B)',
         (select exec_anon_auth_svc from fa where k = 'get_tenants_page')

  -- 202611200009 clients_nullable_for_invitation
  union all select '09-a', '202611200009', 'clients nullability (4 columns)', 'address=YES, client_type=YES, country_id=YES, phone=YES',
         (select string_agg(col || '=' || is_nullable, ', ' order by col) from col
           where tbl = 'clients' and col in ('address', 'client_type', 'country_id', 'phone'))

  -- 202611200010 invited_client_status_active
  union all select '10-a', '202611200010', 'handle_new_user_profile body md5',
         '010: 1ccc371c28dba29e8bded475b950d1e6 (LF) / c4fce7226fb4327781199bf46a8d6144 (CRLF); 006: 0da4a6fb11afa6f99dfa735a38d8fe8e (LF) / 6f477083e348fd42f95e5c83401d8ae8 (CRLF)',
         (select body_md5 from fa where k = 'handle_new_user_profile')
  union all select '10-b', '202611200010', 'marker: invited insert sets status/approval_status/account_status', 'true',
         (select (strpos(prosrc, 'max_devices, status, approval_status, account_status)') > 0)::text from fa where k = 'handle_new_user_profile')
  union all select '10-c', '202611200010', 'marker: membership inserted as ''active'' (006 used ''pending'')', 'true',
         (select (strpos(prosrc, '''company_admin'', ''active'')') > 0)::text from fa where k = 'handle_new_user_profile')
  union all select '10-d', '202611200010', 'client_memberships status check (context, see R-A)',
         'CHECK ((status = ANY (ARRAY[''pending''::text, ''approved''::text, ''rejected''::text, ''suspended''::text])))',
         (select string_agg(def, ' ; ') from con where tbl = 'client_memberships' and contype = 'c' and strpos(def, 'status') > 0)
  union all select '10-e', '202611200010', 'auth.users trigger(s) calling handle_new_user_profile (context)', 'on_auth_user_created_profile:O',
         (select string_agg(t.tgname::text || ':' || t.tgenabled::text, ', ')
            from pg_catalog.pg_trigger t
           where t.tgrelid = to_regclass('auth.users')
             and t.tgfoid  = (select oid from f where k = 'handle_new_user_profile')
             and not t.tgisinternal)

  -- 202611210001 t7_device_sessions_and_metadata
  union all select '21a-a', '202611210001', 'devices new columns', 'browser:text, device_name:text, device_type:text, operating_system:text',
         (select string_agg(col || ':' || data_type, ', ' order by col) from col
           where tbl = 'devices' and col in ('browser', 'device_name', 'device_type', 'operating_system'))
  union all select '21a-b', '202611210001', 'devices.device_type default', '''Unknown''::text',
         (select col_default from col where tbl = 'devices' and col = 'device_type')
  union all select '21a-c', '202611210001', 'devices device_type check (Desktop..Unknown)', 'true',
         (select (count(*) > 0)::text from con where tbl = 'devices' and contype = 'c'
            and strpos(def, 'device_type') > 0 and strpos(def, 'Tablet') > 0)
  union all select '21a-d', '202611210001', 'login_requests.approved_by_device_id type', 'text',
         (select data_type from col where tbl = 'login_requests' and col = 'approved_by_device_id')
  union all select '21a-e', '202611210001', 'device_sessions present, RLS enabled', 'true',
         (select relrowsecurity::text from tbl where relname = 'device_sessions')
  union all select '21a-f', '202611210001', 'device_sessions columns (in order)',
         'id, device_id, user_id, auth_session_id, status, last_active_at, revoked_at, revoked_reason, created_at, updated_at',
         (select string_agg(col, ', ' order by ordinal_position) from col where tbl = 'device_sessions')
  union all select '21a-g', '202611210001', 'device_sessions indexes',
         'device_sessions_auth_session_idx, device_sessions_device_status_idx, device_sessions_pkey, device_sessions_user_status_idx, idx_device_sessions_user_status (the last one only if 210003 applied)',
         (select string_agg(indexname, ', ' order by indexname) from idx where tablename = 'device_sessions')
  union all select '21a-h', '202611210001', 'trigger device_sessions_set_updated_at', 'true',
         (select (count(*) > 0)::text from pg_catalog.pg_trigger t
           where t.tgrelid = to_regclass('public.device_sessions')
             and t.tgname = 'device_sessions_set_updated_at' and not t.tgisinternal)
  union all select '21a-i', '202611210001', 'device_sessions policies', 'device_sessions_admin_read, device_sessions_own_read',
         (select string_agg(policyname, ', ' order by policyname) from pol where tablename = 'device_sessions')
  union all select '21a-j', '202611210001', 'audit_logs_action_check includes device actions', 'true',
         (select (strpos(def, 'device_revoke') > 0)::text from con where tbl = 'audit_logs' and conname = 'audit_logs_action_check')

  -- 202611210002 t7_approve_device_rpc
  union all select '21b-a', '202611210002', 'function approve_device_login(uuid,uuid,text) present', 'true',
         (select present::text from fa where k = 'approve_device_login')
  union all select '21b-b', '202611210002', 'approve_device_login body md5', '818166fe7af2d465b0e900f9e3f4d7b8 (LF) or fbc2406771115f33711d281a520a75a6 (CRLF)',
         (select body_md5 from fa where k = 'approve_device_login')
  union all select '21b-c', '202611210002', 'approve_device_login secdef|volatility|config', 'true|v|search_path=""',
         (select attrs from fa where k = 'approve_device_login')
  union all select '21b-d', '202611210002', 'approve_device_login EXECUTE anon|authenticated|service_role', 'false|false|true',
         (select exec_anon_auth_svc from fa where k = 'approve_device_login')

  -- 202611210003 t8c_database_optimizations
  union all select '21c-a', '202611210003', 'index idx_devices_user_status on', 'devices',
         (select tablename from idx where indexname = 'idx_devices_user_status')
  union all select '21c-b', '202611210003', 'index idx_device_sessions_user_status on', 'device_sessions',
         (select tablename from idx where indexname = 'idx_device_sessions_user_status')
  union all select '21c-c', '202611210003', 'index idx_login_requests_user_status_created on', 'login_requests',
         (select tablename from idx where indexname = 'idx_login_requests_user_status_created')
  union all select '21c-d', '202611210003', 'index idx_unblock_requests_user_status on', 'unblock_requests',
         (select tablename from idx where indexname = 'idx_unblock_requests_user_status')
  union all select '21c-e', '202611210003', 'audit_logs_archive present, RLS enabled', 'false (migration enables no RLS; see R-C)',
         (select relrowsecurity::text from tbl where relname = 'audit_logs_archive')
  union all select '21c-f', '202611210003', 'audit_logs_archive SELECT anon|authenticated', 'unknown; should be false|false (see R-C)',
         (select has_table_privilege('anon', oid, 'SELECT')::text || '|' || has_table_privilege('authenticated', oid, 'SELECT')::text
            from tbl where relname = 'audit_logs_archive')
  union all select '21c-g', '202611210003', 'audit_logs_archive table comment set', 'true',
         (select (obj_description(oid, 'pg_class') like 'Archived audit_logs%')::text from tbl where relname = 'audit_logs_archive')
  union all select '21c-h', '202611210003', 'archive copied the widened action check', 'audit_logs_action_check',
         (select string_agg(conname, ', ') from con where tbl = 'audit_logs_archive' and contype = 'c' and strpos(def, 'device_revoke') > 0)
  union all select '21c-i', '202611210003', 'pg_cron extension version (Q2 runs only if present)', 'a version string',
         (select extversion::text from pg_catalog.pg_extension where extname = 'pg_cron')

  -- 202611210004 t9a_pricing_sheet
  union all select '21d-a', '202611210004', 'clients_client_type_check is the new (chinese/non_chinese/direct) rule', 'true',
         (select (strpos(def, 'non_chinese') > 0)::text from con where tbl = 'clients' and conname = 'clients_client_type_check')
  union all select '21d-b', '202611210004', 'pricing_sheet present, RLS enabled', 'true',
         (select relrowsecurity::text from tbl where relname = 'pricing_sheet')
  union all select '21d-c', '202611210004', 'pricing_sheet policies', 'pricing_sheet_admin_all, pricing_sheet_authenticated_read',
         (select string_agg(policyname, ', ' order by policyname) from pol where tablename = 'pricing_sheet')
  union all select '21d-d', '202611210004', 'pricing_sheet unique (client_type, item_key)', 'true',
         (select (count(*) > 0)::text from con where tbl = 'pricing_sheet' and contype = 'u' and def = 'UNIQUE (client_type, item_key)')
  union all select '21d-e', '202611210004', 'trigger pricing_sheet_set_updated_at', 'true',
         (select (count(*) > 0)::text from pg_catalog.pg_trigger t
           where t.tgrelid = to_regclass('public.pricing_sheet')
             and t.tgname = 'pricing_sheet_set_updated_at' and not t.tgisinternal)
  union all select '21d-f', '202611210004', 'pricing_sheet SELECT anon|authenticated', 'false|true',
         (select has_table_privilege('anon', oid, 'SELECT')::text || '|' || has_table_privilege('authenticated', oid, 'SELECT')::text
            from tbl where relname = 'pricing_sheet')
  union all select '21d-g', '202611210004', 'quotations new columns', 'pricing_client_type:character varying, pricing_snapshot:jsonb',
         (select string_agg(col || ':' || data_type, ', ' order by col) from col
           where tbl = 'quotations' and col in ('pricing_client_type', 'pricing_snapshot'))

  -- 202611210005 materialize_fees
  union all select '21e-a', '202611210005', 'materialized tables present:RLS', 'materialized_addon_fees:true, materialized_class_rates:true, materialized_fees:true',
         (select string_agg(relname || ':' || relrowsecurity::text, ', ' order by relname) from tbl
           where relname in ('materialized_fees', 'materialized_class_rates', 'materialized_addon_fees'))
  union all select '21e-b', '202611210005', 'materialized policies (count of 6 names)', '6',
         (select count(*)::text from pol where policyname in
           ('mf_read', 'mcr_read', 'maf_read', 'mf_service_write', 'mcr_service_write', 'maf_service_write'))
  union all select '21e-c', '202611210005', 'materialized indexes (count of 7 names)', '7',
         (select count(*)::text from idx where indexname in
           ('idx_mf_lookup', 'idx_mf_revision', 'idx_mf_country_category', 'idx_mcr_lookup', 'idx_mcr_revision', 'idx_maf_lookup', 'idx_maf_revision'))
  union all select '21e-d', '202611210005', 'materialized unique constraints (count)', '3',
         (select count(*)::text from con where contype = 'u' and conname in ('mf_unique', 'mcr_unique', 'maf_unique'))

  -- 202611270001 get_workbook_sheet_rpc
  union all select '27-a', '202611270001', 'function get_workbook_sheet(integer) present', 'true',
         (select present::text from fa where k = 'get_workbook_sheet')
  union all select '27-b', '202611270001', 'get_workbook_sheet body md5', '8f6f9da7824ddf5cda548a5004e1f05c (LF) or 560a8ca5fdb5f8de07275a0fd7087303 (CRLF)',
         (select body_md5 from fa where k = 'get_workbook_sheet')
  union all select '27-c', '202611270001', 'get_workbook_sheet secdef|volatility|config', 'true|s|search_path=""',
         (select attrs from fa where k = 'get_workbook_sheet')
  union all select '27-d', '202611270001', 'get_workbook_sheet EXECUTE anon|authenticated|service_role', 'anon not set by migration (see R-D)|true|true',
         (select exec_anon_auth_svc from fa where k = 'get_workbook_sheet')
) r
order by check_id;
```

There is no Q1 row for `202612090001`: it changes data only (see Q3).

### Q2: pg_cron job (run only if Q1 `21c-i` shows a version)

`cron.job` does not exist without pg_cron, and referencing it would make the statement fail, so it is a separate query. It returns the schedule and an md5 of the command, not the command text.

```sql
-- L3a production schema comparison: Q2 (pg_cron job metadata)
-- STATUS: PROPOSED — NOT APPROVED — NOT EXECUTED
select jobname, schedule, active, md5(command) as command_md5
from cron.job
where jobname = 'archive-old-audit-logs';
-- expected: archive-old-audit-logs | 0 3 1 * * | true |
--           c6684d6e4810dd4ce16ef5ffd87abaa7 (LF) or 456b3fcb54eabdcccf77377da4389bd2 (CRLF)
```

### Q3: optional data probes (separate approval, decision D-3; run only if Q1 shows `pricing_sheet` and `materialized_fees` present)

This is the only query that reads tables. It returns one count of **pricing configuration** rows, one yes/no, and two status labels for **service-catalog** procedures. It returns no customer, user, quotation, or audit data. Tables that are absent would make it fail, which is why it is separate.

```sql
-- L3a production schema comparison: Q3 (aggregate / label probes only)
-- STATUS: PROPOSED — NOT APPROVED — NOT EXECUTED
select
  (select count(*) from public.pricing_sheet)                         as pricing_sheet_rows,          -- 210004 seed: expected 21
  exists (select 1 from public.materialized_fees)                     as materialized_fees_has_rows,  -- informational only
  case
    when exists (select 1 from public.procedures where id = 'b199283c-602a-4d09-b287-8bc83710388b'
                   and description = 'Recordal of Assignment'  and deleted_at is null) then 'renamed'
    when exists (select 1 from public.procedures where id = 'b199283c-602a-4d09-b287-8bc83710388b'
                   and description = 'Recording of Assignment' and deleted_at is null) then 'old name'
    else 'not found or deleted'
  end                                                                 as t15e_assignment,             -- 12090001: expected renamed
  case
    when exists (select 1 from public.procedures where id = 'cc13828a-249c-46f4-a731-e61e3e905bf8'
                   and description = 'Change of Name or Address' and deleted_at is null) then 'renamed'
    when exists (select 1 from public.procedures where id = 'cc13828a-249c-46f4-a731-e61e3e905bf8'
                   and description = 'Change of Name/Address'    and deleted_at is null) then 'old name'
    else 'not found or deleted'
  end                                                                 as t15e_name_address;           -- 12090001: expected renamed
```

The "data" part of `210004` (clearing old `client_type` values) is **not** probed. If `21d-a` is `true`, the new check constraint could only have been added once no old values remained, so the clearing is implied without reading `clients`.

---

## 5. How to read the results

Absent objects show as `MISSING` (name/type lookups), `false` (presence flags and `count(*) > 0` checks) or `0` (counts). All three mean "not there". This was confirmed by the local validation (§10).

| Result for a migration | Meaning |
|---|---|
| Every check equals `expected` | Applied (probably in full). Not recorded in history. |
| Every check `MISSING` / `false` | Not applied. |
| A mix | Partly applied, or changed later by hand. Needs a closer look (separate task). |
| md5 differs but all markers and attributes match | Applied, but from a different copy of the text (whitespace, line endings, a manual edit). Treat as "applied, not byte-identical". |

Expected values for `10-a`: matching the **006** hash means 010 was **not** applied. Matching the **010** hash means it was applied. Matching neither means the function was changed by hand, and the markers `10-b`/`10-c` decide.

---

## 6. Checks that cannot fully prove a migration was applied

| # | Limit | Affects |
|---|---|---|
| L-1 | **md5 is byte-exact.** The repo files have CRLF line endings in this working tree (`core.autocrlf=true`); the git blobs are LF. A paste through the browser usually becomes LF. Any extra space or edit changes the hash. Both LF and CRLF hashes are given; a mismatch alone is not proof of absence. | 08-f, 10-a, 21b-b, 27-b, Q2 |
| L-2 | **`if not exists` objects** might have been created by something else with the same name but a different definition. Q1 checks name + table, and a few definitions, not every column of every index. | all index checks, 07, 21a |
| L-3 | **Data-only steps leave no catalog trace.** `202612090001` and the `210004` seed and clean-up can only be seen by reading rows (Q3). Even then, a later admin edit (for example renaming a procedure again, or editing pricing rows) can look like "not applied". | 12090001, 210004 |
| L-4 | **Constraint text is normalised** by `pg_get_constraintdef` (for example `IN (...)` becomes `= ANY (ARRAY[...])`), so checks use markers (`device_revoke`, `non_chinese`, `Tablet`), not full-text equality. | 21a-c, 21a-j, 21c-h, 21d-a |
| L-5 | **Later migrations overwrite earlier ones.** `handle_new_user_profile` was redefined 7 times (130001 … 200010). Only the newest body is visible. | 10-a |
| L-6 | **Privileges are a mix of the migration and Supabase defaults.** The Supabase project may grant EXECUTE/SELECT on new `public` objects to `anon` and `authenticated` by default privileges. `revoke … from public` does not remove those. So "true" for anon can be either the default or a manual grant. | 08-h, 21c-f, 27-d |
| L-7 | **Partial application** (for example a statement that failed half-way while run by hand outside a transaction) shows up as a mix, and Q1 cannot say why. | all |
| L-8 | **No timestamps.** Postgres does not record when a function, column or index was created, so Q1 cannot say *when* or *by whom*. | all |
| L-9 | **RLS on Q3.** If the SQL Editor role is subject to RLS on `pricing_sheet`/`procedures`, counts can be lower than real. (The Editor normally runs as `postgres`.) | Q3 |
| L-10 | **Validated locally only** (PGlite = PostgreSQL 16; production is 17.6) against a stubbed Supabase environment (§10). Real Supabase default privileges, real pg_cron (and its `cron.job` row security, which shows only the current user's jobs) and production-only objects were not available. Not run on Supabase. | Q1–Q3 |

---

## 7. Possible problems found while reading the files (not confirmed, need the checks above)

These are **pre-existing** and **not** caused by L3a. I list them because the comparison would reveal them, and two affect the branch test.

- **R-A: Migration 010 may break invited-client sign-up.** It inserts `client_memberships.status = 'active'`, but the table's check (from `202608250006`, never changed in the repo) allows only `pending`, `approved`, `rejected`, `suspended`. If 010 is live **and** the constraint is unchanged, an invited user's sign-up trigger would fail. L3a also accepts only `'approved'` memberships, so an `'active'` membership would never count as a tenant. Checks `10-a`…`10-d` show which case production is in. **Confirmed locally (§10, S5):** with the 006 function, an invited sign-up succeeds (profile `pending`, membership `pending`). With the 010 function it fails: `new row for relation "client_memberships" violates check constraint "client_memberships_status_check"`. No application code reads or writes a membership status of `'active'` (repo search). If production has the 010 body **and** invited sign-ups work, `10-d` will show that the constraint was changed by hand.
- **R-B: `get_tenants_page` may be callable by `anon`/`authenticated`.** It is SECURITY DEFINER, has no caller check inside, and returns tenant listings. The migration only revokes from `public`. If `08-h` shows `true` for anon or authenticated, the RPC endpoint may be open. This needs a separate security task; do not fix it as part of this comparison.
- **R-C: `audit_logs_archive` has no RLS by design.** CLAUDE.md requires RLS on every public table. If `21c-f` shows SELECT for anon/authenticated, archived audit rows (including before/after data) could be readable via the Data API.
- **R-D: `get_workbook_sheet`** is SECURITY DEFINER and granted to `authenticated` by the migration; `anon` is never revoked. Whether fee workbook data is meant to be readable by every logged-in client (and possibly anon) is a product decision.
- **R-E (minor):** `idx_device_sessions_user_status` (210003) duplicates `device_sessions_user_status_idx` (210001), same columns.

Found by the local replay (§10). These concern the **repository's migration chain**, not one of the 11:

- **R-F: the migration chain cannot be replayed from scratch in version order.** `202608190001_create_clients_and_projects` references `public.fee_classifications`, which is created only by `202611190001_document_live_only_tables` ("tables that exist in the live database but have no migration file"). On an empty database, replay stops at `202608190001` with `relation "public.fee_classifications" does not exist`. This is plain PostgreSQL behaviour, not specific to PGlite.
- **R-G: `profiles.phone` is created by no repo migration.** The sign-up trigger `handle_new_user_profile` has written `profiles.phone` since `202611200003`. After replaying all 113 local migrations, `profiles` has no `phone` column, so **every** `insert into auth.users` fails in the trigger. Production presumably has the column, created outside migrations; Q1 row `00-a` checks this.
- **R-H (minor):** `202608270001_add_project_approval_workflow.sql` starts with a UTF-8 byte-order mark. PostgreSQL rejects it (`syntax error at or near "﻿ alter"`) unless the tool that sends the file strips it.

---

## 8. Impact on the L3a Supabase branch test plan

A Dashboard branch replays **only** production's recorded history (101 entries, up to `202611200006`). Whatever Q1 finds, the branch will **lack all 11 migrations** unless the plan adds them.

| Q1 outcome | Effect on the branch test | Option the plan would need |
|---|---|---|
| All 11 live in production | Branch ≠ production. Testing L3a on it would test against an older schema. | (a) Apply the 11 repo migrations to the **branch** in version order before L3a, then run the guard and regression. (b) Or repair production's history first (`supabase migration repair --status applied …`; a write to production's history table; separate approval) so new branches include them. |
| None live | Branch = production. | No change to the branch, **but** the L3a regression would fail on `clients.country_id NOT NULL` (see below). |
| Some live | Branch must match production exactly. | Apply only the live ones to the branch, in order. This needs care where later files depend on earlier ones (210003 indexes `device_sessions` from 210001; 210004's comment assumes 200009). |

**Regression fixtures depend on two of these migrations** (`backend/supabase/tests/client_laravel_links.sql`):
- The fixtures insert companies with `country_id = (select id from countries … limit 1)`. A branch has **no countries** (no migration seeds them), so this is `NULL`. That works only if **200009** is present (`country_id` nullable).
- The fixtures use `client_type = 'Corporate'`. That works only if **210004 is absent**. With 210004, the new check allows only `chinese`/`non_chinese`/`direct`, and the inserts fail.
- So the current fixtures pass only on a branch **with 200009 and without 210004**, which matches production only if it was partly applied. If production has both, the fixtures need a **test-only** change (`client_type` → `'direct'` or `NULL`), which needs your approval (decision D-5). The local PGlite stub does not have the 210004 constraint, which is why local runs pass.

**Replay blockers found by D-4 (R-F, R-G, R-H). These affect any branch built by replaying migrations, before the 11 even matter:**
- If a Dashboard branch replays the recorded statements of production's history and they equal the repo files (names and versions match; the statement text was not compared), branch creation would **fail at `202608190001`** (R-F).
- Even if the branch builds, it would lack `profiles.phone` (R-G). The L3a regression inserts `auth.users` fixtures, so **every fixture insert would fail in the sign-up trigger**, for a reason unrelated to L3a.
- Options, none approved: (a) build the branch from a **schema-only dump** of production instead of the migration replay; (b) add a forward-only, idempotent "document live-only objects" migration and fix the ordering (a change to migration files, which needs separate approval); (c) add test-only setup on the branch (for example `add column if not exists phone`) before the regression, recorded as a branch-only deviation.
- Until one is chosen, the branch test plan's assumption that "a branch is a faithful empty copy of production's schema" **does not hold**.

**Other branch effects to note in the plan, if the 11 are applied on the branch:**
- `210003` calls `cron.schedule`. The branch needs pg_cron enabled, or that statement fails. A job on a short-lived branch is harmless, but it is scheduled there.
- `202612090001` updates two procedure rows by id. On an empty branch it changes nothing (0 rows), as expected.
- `210004` updates `clients`. On an empty branch it changes nothing.
- L3a itself writes only `'create'`/`'update'`/`'delete'` to `audit_logs`, which is valid under both the old and the widened `audit_logs_action_check`.

**Cost:** the comparison itself uses no branch and has no compute cost. The branch budget in the plan (≈ $0.05) is unchanged; applying 11 extra migrations adds seconds.

---

## 9. Decisions needed

| ID | Decision | Options |
|---|---|---|
| D-1 | Fix "10" → "11" in `migration-history-comparison.md` | **APPROVED, done** (also "the other 8" → "the other 9") |
| D-2 | Approve running **Q1** (and **Q2** if pg_cron exists) once on production via SQL Editor, read-only | **NOT APPROVED** |
| D-3 | Approve running **Q3** (aggregate/label data probes) | **NOT APPROVED** |
| D-4 | Allow a **local** syntax dry run of Q1–Q3 on the PGlite harness (no Supabase) before the production run | **APPROVED, done** (§10) |
| D-7 | How to build a branch given replay blockers R-F/R-G (schema-only dump vs. migration fix vs. branch-only setup) | **B2 chosen as the approach on 2026-12-12; execution NOT APPROVED.** Analysis in **§11**; plan in `docs/L3A-B2-LOCAL-STACK-PLAN.md` |
| D-5 | After the results: how to build the branch (apply missing repo migrations on the branch vs. repair production history first) and whether to change the regression's `client_type` fixture | decide after results |
| D-6 | Whether R-A…R-D become separate security/bug tasks | decide after results |

Until decided: branch creation, SQL execution, history repair and any grant changes remain **NOT APPROVED**.

---

## 10. Local validation (D-4): results, 2026-12-12

**Scope:** local only. Nothing was sent to Supabase, no branch was created, and no SQL Editor was used. Migrations, application code, grants and database objects in the repo are unchanged. The scripts and logs live in the session scratchpad (`C:\Users\engli\AppData\Local\Temp\claude\s\255108120927\scratchpad\schema-q\`), not in the repo.

**Method**
- Q1, Q2 and Q3 were extracted **verbatim from this file** (the `sql` blocks under the Q1/Q2/Q3 headings) and run in in-memory PGlite 0.2.17 (PostgreSQL 16.x).
- The repo's 113 migration files were replayed **unchanged in content** into in-memory databases, up to a chosen version.
- Local stand-ins for what PGlite lacks (in-memory only):

| Feature | Local handling | Effect on validation |
|---|---|---|
| Supabase roles `anon`, `authenticated`, `service_role` and the default privileges that grant new `public` tables and functions to them | Created by a local setup script; the default privileges are an **assumption** about production | Privilege rows (08-h, 21c-f, 27-d) show what happens **if** production has these defaults |
| `auth.users`, `auth.uid()`, `storage.buckets/objects`, publication `supabase_realtime` | Minimal stubs | None for Q1–Q3 |
| `pgcrypto` (not in PGlite) | `create extension … pgcrypto` skipped; `gen_random_bytes` stubbed | None for Q1–Q3 |
| `pg_cron` (not in PGlite) | `create extension … pg_cron` skipped; schema `cron` with `cron.job`, `cron.schedule`, `cron.unschedule` stubbed | Q2 validated against the stub. The "pg_cron present" path of `21c-i` could **not** be tested, because no `pg_extension` row exists. Real `cron.job` row security is not reproduced. |
| `uuid-ossp` | Real PGlite extension | None |
| R-F ordering defect | Lines 1–45 of `202611190001` (the `fee_classifications` part only) run once before `202608190001`; the file runs again, as a no-op, at its own position | Needed to get past the defect |
| R-H byte-order mark | Stripped in memory | None |
| R-G `profiles.phone` | Added locally **only** in scenario S5 | Simulates production |

**Static checks (Q1, Q2, Q3):** each is exactly **1 statement**, and none contains a write or DDL keyword (`insert`, `update`, `delete`, `create`, `alter`, `drop`, `grant`, `revoke`, `truncate`, `copy`, `call`, `do`, `set_config`, …) outside comments and string literals.

**Scenarios**

| ID | Database state | Result |
|---|---|---|
| S0 | Empty (roles and stubs only) | Q1 ran without error and returned 55 rows. Every value was `MISSING`, `false` or `0`. **Missing objects and NULL function references are handled safely:** `to_regprocedure`/`to_regclass` return NULL, `has_function_privilege(…, NULL, …)` returns NULL, and `coalesce` turns it into `MISSING`. Q2 returned 0 rows. Q3 failed with `relation "public.pricing_sheet" does not exist`, as designed (§4). |
| S1 | Production's recorded history (≤ `202611200006`) | Q1 ran. All 11 migrations show as absent; `09-a` = all `NO`; `10-a` = `6f477083e348fd42f95e5c83401d8ae8` (the **006** CRLF hash, as listed); `10-b`/`10-c` = `false`; `00-a` = `MISSING` (R-G). Q2 returned 0 rows. Q3 failed as designed. |
| S2 | All 11 applied (files as in the working tree, CRLF) | Q1: **48 OK, 6 INFO, 1 DIFF**. The DIFF was `10-d`, whose expected value was then a description; it is now the exact definition. **A re-run of the corrected Q1 gave 49 OK, 6 INFO, 0 DIFF.** The 6 INFO rows are `00-a` (`MISSING`; R-G), `08-h` `true\|true\|true`, `21c-e` `false`, `21c-f` `true\|true`, `21c-i` `MISSING` (no real pg_cron) and `27-d` `true\|true\|true`. Q2: `archive-old-audit-logs \| 0 3 1 * * \| true \| 456b3fcb…` (the CRLF hash, as listed). Q3: `21 \| false \| not found or deleted \| not found or deleted` (no procedure rows locally). |
| S3 | All 11 applied from LF text | All 4 function md5 values equal the **LF** values listed (`bc50ab9f…`, `1ccc371c…`, `818166fe…`, `8f6f9da7…`). Q2 command md5 = `c6684d6e…` (LF), as listed. |
| S4 | Up to `202611270001`, plus 2 local procedure rows with the old names | Q3: `old name`, `old name`. After applying `202612090001`: `renamed`, `renamed`. After a re-run: unchanged (the migration is idempotent). `pricing_sheet_rows` = 21. |
| S5 | R-A: invited sign-up (local `profiles.phone` added) | With the **006** function: sign-up OK, profile `pending`, membership `pending`. With the **010** function: **sign-up FAILED**, `client_memberships_status_check` violated. |

**Review of fingerprints and privilege checks**
- **md5:** all 4 function-body hashes and the cron command hash were reproduced by PostgreSQL itself, in both LF and CRLF form. `prosrc` stores the body exactly as sent, so the listed values are correct for unmodified copies of the files.
- **Function attributes** (`08-g`, `21b-c`, `27-c`): the format `true|s|search_path=""` / `true|v|search_path=""` is confirmed. PostgreSQL stores `set search_path = ''` as `search_path=""`.
- **`approve_device_login`** (`21b-d`): `false|false|true`, matching the migration's intent, because it revokes from `anon` and `authenticated` explicitly.
- **`pricing_sheet`** (`21d-f`): `false|true`, matching, because it revokes from `anon` explicitly.
- **`get_tenants_page`** (`08-h`), **`get_workbook_sheet`** (`27-d`) and **`audit_logs_archive`** (`21c-f`): `true` for `anon`, and for `authenticated`, **under Supabase-style default privileges**. If production has those defaults, which is not verified, R-B, R-C and R-D are real exposures. Only D-2 can confirm this.

**Corrections made to this proposal after validation**

| Where | Change | Why |
|---|---|---|
| Q1 `10-d` | Expected value is now the exact definition text | It was a description and could not be compared automatically |
| Q1 `21a-g` | Expected value lists all 5 index names, noting which one depends on 210003 | It was ambiguous |
| Q1 new row `00-a` | Checks the live-only `profiles.phone` | Needed for the branch decision (R-G) |
| §5 | States that `MISSING`, `false` and `0` all mean absent | Seen in S0 and S1 |
| §6 L-10 | Now reads "validated locally only" | Was "not run" |
| §7 / §8 | R-A confirmed locally; R-F, R-G, R-H added; replay blockers added to the branch impact | New findings |

**Queries needing correction before a production review:** none beyond the corrections above. Q1, Q2 and Q3 are syntactically valid on PostgreSQL 16 and use no PostgreSQL 17-only features. They handle missing objects without failing, except Q3, which by design must run only when Q1 shows its tables. **Still unverifiable locally:** the real pg_cron "present" path and `cron.job` visibility, production's actual default privileges, and production-only objects or columns.

---

## 11. D-7: Safe branch construction options (analysis only)

**Analysis only, 2026-12-12. Nothing here was executed.** No Supabase connection, no CLI, no API call, and no SQL anywhere (not even locally). Repository files were read with Read/Grep/Glob and read-only shell commands (`grep`, `od`, `git log`, `git show`). `.env*` files and the contents of `supabase/.temp/` were not opened. **Every step below is NOT APPROVED.**

### 11.1 Re-verified findings

Search scope: `backend/supabase/migrations/` (113 files), `backend/supabase/seed.sql`, `backend/supabase/tests/*.sql`, the repo-root `supabase/` folder (it contains only `config.toml`, `functions/` and `.temp/`, and **no `migrations/` folder**), `ipt-connect-pack/` (no `.sql` files), and `tmp/*.sql` (3 one-off scripts, not migrations). The local PGlite workarounds (§10) were **not** treated as evidence about production.

**R-F: forward reference to `fee_classifications`**
- **Evidence:** `202608190001_create_clients_and_projects.sql` line 7: `fee_classification_id uuid references public.fee_classifications(id),`. The table's only `create table` is in `202611190001_document_live_only_tables.sql` line 9. That file's header (lines 1–3 and 7) says the table was "Created directly in live DB".
- **Static scan of all 113 files:** each table referenced via `references`, `alter table`, `on`, `from`, `join`, `into` or `update public.X` was compared with the first file that runs `create table public.X`. This is the **only** forward table reference. The other 5 tables in `202611190001` all have an earlier file that creates them: `customer_service_attachments` 202608250001, `customer_service_read_state` 202608240006, `fee_claiming_priority_values` 202609090001, `fee_class_values` 202609080003, `spreadsheet_workbook_versions` 202610100002. The scan does not check columns or functions. The D-4 replay, which needed only the R-F and R-H workarounds, suggests there is no other blocker (evidence from PG16; for PG17 this is an inference).
- **Git:** the history starts on 2026-09-12 (first commit `0ff1a8f`). Every 2026-08 and early 2026-09 migration arrived in one commit, `820b894` "deploy", and `202608190001` has not changed since then. The repo does not contain the text this file had when production recorded it.
- **Verified repo fact:** replaying the repo files from an empty database fails at `202608190001`.
- **Unknown about production:**
  - the statement text stored in production's history row `202608190001` (is it the repo text, and does it contain the FK?);
  - whether the `clients.fee_classification_id` FK exists in production (Q1 has no row for it).
- **Effect on a branch:**
  - A GitHub-integration branch replays the repo files, so it fails at `202608190001`.
  - A dashboard branch fails there only if the stored text equals the repo text. Otherwise the outcome is unknown.

**R-G: `profiles.phone` is never created by a migration**
- **Evidence (table):** `profiles` is created in `202608100001_initial_auth.sql` lines 2–7 with id, full_name, role and created_at only. These files add columns to it: `202608210004` (client_id), `202608230004`, `202608240001`, `202608260001`, `202609110007` (`address`) and `202611190004` (created_by, updated_by). `202611190002` and `202611190003` change constraints and status. **None of them adds `phone`.**
- **Search:** a case-insensitive search for `add [column] [if not exists] phone` across `backend/`, `supabase/`, `tmp/` and `ipt-connect-pack/` found nothing. The only `phone` column definitions are on `clients` (`202608190001` line 9, `202611200009` line 4).
- **Writers of `profiles.phone`:** `handle_new_user_profile()` writes it in `202611200003` lines 45/59 (invited) and 79/93 (self-registered), in `202611200006` lines 45/61 and 72/86, and in `202611200010` lines 41/60 and 75/89. The trigger `on_auth_user_created_profile` on `auth.users` is created in `202608130001` lines 21–22.
- **When it fails:** PL/pgSQL resolves column names when the function first runs, not at `create function` (general PostgreSQL behaviour). So `200003` itself applies without the column, and the failure appears at the first `insert into auth.users`.
- **No other trigger points:** no migration inserts into `auth.users` (search), so a fix placed at the end of the chain would run before any sign-up.
- **Regression:** `backend/supabase/tests/client_laravel_links.sql` lines 9–28 insert 19 `auth.users` rows without `raw_user_meta_data`. `registration_type` therefore defaults to `new_company`, so the self-registration path runs, and its insert writes `phone`.
- **PROGRESS.md** line 75: `200003` "applied to production via `--db-url`".
- **Verified repo fact:** no migration creates `profiles.phone`.
- **Inference about production:** the column exists, because 200003 was applied and sign-ups have been recorded as working since T3. **Unknown:** its type, nullability, default and constraints. Q1 `00-a` returns the type only.
- **Effect on a branch:** every branch built by replay (A, C, GitHub) lacks the column, so every `auth.users` insert fails.

**R-H: byte-order mark (BOM)**
- **Evidence:** `od` shows the bytes `ef bb bf` at offset 0 of `202608270001_add_project_approval_workflow.sql`, both in the working tree and in the committed blob (`git show HEAD:…`). The file has not changed since `820b894`.
- **Scan:** all 113 migrations, `seed.sql` and `tests/*.sql`. This is the only file with a BOM.
- **Verified repo fact.**
- **Unknown:**
  - whether production's stored text for this row contains the BOM;
  - how the Supabase CLI and the branch runner handle a BOM.
- **Inference:** production recorded the row, so whatever tool ran it then accepted the text.
- **Effect on a branch:**
  - a replay of repo files (GitHub integration, or a local `db reset`) may fail with a syntax error (depends on the tool, unknown);
  - a dashboard branch: probably no effect (inference);
  - option B: no effect.

**R-A: `'active'` membership vs. the check constraint**
- **Constraint:** `202608250006_create_client_memberships.sql` lines 10–11: `check (status in ('pending','approved','rejected','suspended'))`. The only other `alter table public.client_memberships` (line 58) enables RLS. **No migration drops or replaces this check.**
- **Inserts:** `'pending'` in `202608260001` line 55, `202611190003` line 143, `202611200003` line 65 and `202611200006` line 66. `'active'` in `202611200010` lines 67–69, including `on conflict … do update set status = 'active'`.
- **Readers and writers:**
  - L3a `202612120001` lines 49 and 66 take the tenant only from exactly one `'approved'` membership.
  - `frontend/app/api/admin/users/[id]/tenant/route.ts` line 34 reads `'approved'`.
  - `backend/supabase/functions/users/index.ts` line 86 writes `'approved'` with `approved_by` and `approved_at`.
  - No application code writes `'active'`.
- **Side note (pre-existing, out of scope):** 200003, 200006 and 200010 use `set search_path = public` (lines 9, 14 and 9), not `''`.
- **Verified repo fact:** 010 as written violates the repo's own constraint.
- **Unknown about production:**
  - the live function body (`10-a`…`10-c`) and the live constraint (`10-d`);
  - whether invited sign-ups work today;
  - whether any `'active'` membership rows exist (a data read, not part of D-2).
- **Effect on a branch:**
  - A dashboard branch replays only up to 200006, so it gets the 006 body (`'pending'`). It may differ from production.
  - Option B copies production exactly, including a broken state if that is what is live.

**Other repo facts that matter for any target**
- **Privileges:**
  - No migration grants table privileges on `profiles`, `clients`, `client_memberships` or `audit_logs`, and none uses `alter default privileges` (search).
  - Table access for `authenticated` therefore depends on Supabase's default privileges.
  - Regression line 187 (check `4c`) runs `SELECT 1 FROM public.audit_logs` as `authenticated` with no exception handler. Without that grant, the run stops with `permission denied` instead of testing RLS.
  - L3a's own objects have explicit grants (`202612120001` lines 74–79, 127–129 and 258–261).
- **Fixtures:**
  - No migration inserts `countries`, so the regression's `country_id` is NULL on any fresh target. That needs 200009 (lines 4–7).
  - The regression uses `client_type 'Corporate'` (lines 30–35). That fails if the 210004 check (lines 15–20) is present.
- **Config:**
  - `backend/supabase/config.toml` has no `[db]`, `[db.seed]` or `[db.migrations]` section. CLI defaults therefore apply: seeding is on with `./seed.sql`, and the Postgres major version is **not pinned**.
  - `seed.sql` is a single comment line, so it adds no data and no countries.
  - The root `supabase/config.toml` holds only `[functions.aipt-external-clients]`.
- **GitHub-integration branch:** it would need `backend/supabase` as its Supabase directory. It would then replay all 113 files, **including L3a `202612120001`, without guard G**, and stop at R-F.

### 11.2 Option comparison

| Variant | Meaning |
|---|---|
| **A** | Dashboard (gitless) branch that replays production's history. This is the current branch plan. |
| A-Git | GitHub-integration branch that replays the repo files. Listed for completeness. |
| **B1** | Schema-only dump of production, restored into a dashboard branch after the branch is created. |
| **B2** | The same dump restored into an **isolated local Supabase stack**: `supabase init` and `supabase start` in a fresh temp folder outside the repo, never linked. **This is not a Supabase cloud branch.** |
| B3 | The same dump restored into a **new, temporary Supabase project** (a project, not a branch). |
| **C** | A, then approved prerequisite migrations on the branch: the D-2-confirmed subset of the 11, plus fixes or test-only patches. |

| Question | A | A-Git | B1 | B2 | C |
|---|---|---|---|---|---|
| Represents the actual production schema? | **No.** Only the recorded history. It lacks the 11, live-only objects (`profiles.phone`), dashboard-created roles and default privileges (docs). | **No** | Intended, but restored on top of a replayed (possibly partial) branch. Undocumented. | **Yes** for the `public` catalog at dump time: tables, columns, constraints, functions, policies and grants. Not included: Supabase-managed schemas and hosted settings. | **No.** An approximation built from the repo files. |
| Hit by ordering problems (R-F, R-H)? | R-F if the stored text equals the repo text (unknown). R-H probably not. | **R-F yes** (repo fact). R-H unknown. | Same as A for creation. The restore is ordered by `pg_dump`. | **No.** There is no replay. | Same as A. **C cannot start if A stops at `202608190001`**, because that row is inside the recorded history. |
| Keeps manual production changes (`phone`, `fee_classifications`, hand-run 200007/12090001, changed constraints)? | No. `fee_classifications` only if the replay gets past R-F (created by 202611190001). | No | Yes, if the restore works | **Yes (schema).** Data-only changes (12090001, the 210004 seed) are not included; L3a does not need them. | Only those re-created by repo files or patches. Unknown hand edits are lost. |
| Risk of changing production's history? | None at creation, because the history is not empty (the dump row is written only when history is empty, per docs). The documented recovery steps (`migration fetch/repair`, `db pull` → "y") **write** to it. | Creation none. Connecting GitHub changes production project settings, and the integration can deploy migrations to production on merge if configured (not re-read today). | As A | **None**, if the dump is read-only (rules below) | As A. Fixing R-F to make C possible needs a **history repair**, which is a production write. |
| Safe for L3a testing? Guard G | Works (target is empty) | Works | Works | Works | Works |
| Fixtures needing `profiles.phone` | **Fail** | **Fail** | Pass, if production has the column | Pass, if production has the column | Only with a test-only patch |
| `country_id` nullable (200009) / `'Corporate'` (210004) | 200009 absent, so the fixtures **fail** | n/a (stops at R-F) | Same as production (`09-a`, `21d-a`). If 210004 is live, D-5 is needed. | Same as production. If 210004 is live, D-5 is needed. | Whatever is applied |
| Default privileges | Missing on branches (docs), so `4c` can stop with `permission denied` | Missing | Explicit grants restored from the dump. Default-privilege entries: verify. | Local stack has the standard Supabase defaults (inference), plus explicit grants from the dump | Missing |
| **Overall** | **Not suitable now** | **Not suitable** | **Unproven** (undocumented) | **Suitable, with limits** | **Weak** |
| Evidence and approvals needed | P1, branch creation and cost, option-A execution. Stored-text read to predict R-F. | GitHub integration on the production project, branch cost | D-2, dump, branch creation and cost, SQL on the branch | D-2 (cross-check), dump, installing Docker and the CLI locally, local SQL | D-2, stored-text read, branch creation, each migration on the branch, D-5 and test patches, possibly a history repair |

**Undocumented (do not rely on these):**
- whether a branch in `MIGRATIONS_FAILED` state can be used or accepts manual SQL;
- whether a `pg_dump --schema-only` can be restored into a Supabase branch (B1). A branch reset "reruns all migrations … and drops existing data", which would wipe a manual restore;
- partial-history behaviour beyond "created from existing migrations".

**B3 notes:**
- **Pros:** real hosted stack (PostgREST, GoTrue, PG17, the default privileges of a new project).
- **Cons:** the cost of a new project (not estimated here), an organisation-level change, and restore tooling (`psql`) that this PC lacks (R5).
- **Docs:** Supabase's backup and migration guides cover restoring into a new project; they were not re-read today, so verify them first.
- **Safety:** never confuse the new project with staging `ebaduymzezrmqlzmobkq`.

**Rejected:** restoring the dump into the PGlite harness. It is PG16 with stubs and no pgcrypto or pg_cron, so it is not faithful to production.

**Rules for taking the dump (all B variants):**
- **Approval:** a read-only connection to production needs explicit approval. Credentials go only into a shell environment variable and are never printed, logged or saved.
- **Tool:** `pg_dump` version 17.x (the client must be at least the server version) with `--schema-only`, plus `PGOPTIONS='-c default_transaction_read_only=on'` as an extra safeguard. `pg_dump` runs its reads in a read-only transaction (PostgreSQL behaviour; not re-checked today).
- **If the Supabase CLI is used:** run it from a temp folder outside the repo with `--db-url "$VAR"`.
  - **never** `--linked` from the repo root;
  - **never** `supabase db pull` (answering "y" updates production's history);
  - no data dumps;
  - no role dumps: `--role-only` and `pg_dumpall` roles can contain password hashes.
- **Scope:**
  - **Include:** `public`, the extensions it uses (pgcrypto, uuid-ossp, pg_cron), and the trigger `on_auth_user_created_profile` on `auth.users`. A `public`-only dump does **not** contain that trigger, because it belongs to an `auth` table; recreate it and check it, like Q1 `10-e`.
  - **Exclude:** data rows, `supabase_migrations`, vault, cron job rows and storage objects.
- **Review before storing or using the dump:**
  - no `COPY` or `INSERT` data;
  - no secrets in function bodies, comments, `cron.schedule` commands, vault references, `ALTER ROLE … PASSWORD` or database-level settings.
- **Storage:** keep it outside the repo (session scratchpad or another approved location) and never commit it. The evidence records only its md5 and the review result.
- **Version:** production runs 17.6. The local stack must be pinned to Postgres 17 in the temp folder's config, because the repo config does not pin a version.

### 11.3 Recommendation

**For L3a testing, use B2:** a reviewed, schema-only dump of production restored into an isolated local Supabase stack. If a hosted stack is preferred, use **B3**.
- **Why B2:** the only production access is one read-only dump. It reflects what is live, including `profiles.phone`, hand-run changes, constraints and grants. There is no replay, so R-F and R-H do not apply.
- **Not now:** do not create a dashboard branch (A, C) or a GitHub branch for L3a until R-F and R-G are fixed through migrations and production's history is repaired under separate approval. After that, A becomes a cheap, faithful option again.
- **Limits of B2:**
  - it is not a cloud branch;
  - the local stack's defaults and versions can differ from hosted Supabase;
  - data-only changes are absent;
  - Docker and the Supabase CLI must be installed, and R5 says this PC has neither.

| # | Step (all **NOT APPROVED**) | Approval boundary |
|---|---|---|
| 1 | Run Q1 (and Q2) on production, read-only | D-2 |
| 2 | Choose the construction method (B2 or B3) | D-7 |
| 3 | *Only if A or C is still wanted:* view the stored SQL of history rows `202608190001`, `202611190001` and `202608270001` (Dashboard → Database → Migrations, view only) | Separate read-only approval |
| 4 | Take a schema-only dump read-only (rules in §11.2), review it, store it outside the repo | New approval: tool, credential handling, scope, storage |
| 5 | Install Docker and the Supabase CLI. Run `supabase init` in a fresh temp folder outside the repo, confirm there is no `.temp/project-ref`, pin Postgres 17, run `supabase start` | Local tooling approval |
| 6 | Restore the dump. Recreate the `auth.users` trigger if it is missing | Local SQL approval |
| 7 | **Fidelity check:** run Q1 on the local database. It must equal production's D-2 output row for row, apart from the privilege rows explained in L-6. STOP on any difference. | Same as step 6 |
| 8 | Run branch plan §4–§7 against the local stack: guard G, the migration twice, the regression, the catalog checks. If `21d-a` = true, decide D-5 first. | Local execution approval; D-5 |
| 9 | Save the evidence; run `supabase stop --no-backup`; delete the temp folder and the dump | Same as step 8 |
| 10 | Report. The production migration has its own approval. | — |

**Before any cloud branch is created, all of these must be true:**
- D-2 is done and recorded.
- D-7 is decided.
- **For A or C:** R-F is resolved (a fix plus an approved history repair, or step 3 shows the stored text has no FK). R-G is resolved (a fix migration applied and recorded, or an approved test-only patch). The default-privilege difference (`4c`) is accepted or handled.
- P1 and cost approval, as in the branch plan.
- No GitHub integration is connected, or it is connected with production deploy off (a separate decision).

**Dependencies:**
- Building B2 does not need the D-2 results. Its fidelity check (step 7) and the D-5 fixture decision do.
- Whether A or C can work depends on the stored statement text of `202608190001` (and `202611190001`), which D-2 cannot show.

**Update 2026-12-12:** the user chose **B2** as the approach (D-7); execution is **NOT APPROVED**. Plan: `docs/L3A-B2-LOCAL-STACK-PLAN.md`.

### 11.4 Per-issue remediation (proposals, NOT APPROVED)

These rules apply to every fix:
- Never edit a migration that is already applied. New files are idempotent and forward-only.
- Test locally first, then on a faithful target (B2, or a branch after the history repair).
- A production apply needs explicit approval for each migration.
- A history repair is a separate production-metadata task.

| Issue | Proposed fix | Tests | Risks | Approval |
|---|---|---|---|---|
| **R-F** | **(1) Long term, preferred:** one baseline migration taken from the reviewed dump, plus a history repair so that new branches start from it (the Supabase KB suggestion). **(2)** A prerequisite file versioned before `202608190001` (e.g. `202608180001_…`) with only idempotent `create table if not exists public.fee_classifications` (+ the index and trigger, as in 202611190001 lines 9–24). It fixes repo replays only. In production it is a no-op, but it is out of order: the CLI is known to refuse older-than-remote versions without `--include-all` (verify), and a dashboard branch ignores it until it is recorded in production's history. **(3)** Leave the chain as it is and test with B. **Never edit `202608190001`.** | Local replay from empty with no workaround. Re-run on the dump-restored database (no-op). After the repair, a dashboard branch builds without `MIGRATIONS_FAILED`. | The history repair writes production metadata. The file and the live table definition may differ (compare with the dump). The baseline can drift. | New migration file; history repair (separate); production apply |
| **R-G** | A new forward-only migration at the end of the chain: `alter table public.profiles add column if not exists phone <type>`. Take the type, nullability and default from `00-a` and the dump. End-of-chain placement works because no migration inserts into `auth.users`. Note that `if not exists` does not compare the type. Test-only alternative (C only): a branch-only `add column`, recorded as a deviation. | Local replay, then self-registered and invited `auth.users` inserts succeed. No-op on B2. | A wrong type makes environments differ. If production **lacks** the column, sign-ups fail in production now: that would be an urgent separate bug. | New migration file; production apply |
| **R-H** | **(1)** Leave the file and test whether the CLI and the branch runner tolerate the BOM. **(2)** Remove the 3 bytes as a documented exception: the SQL meaning does not change, but it is an edit to an applied migration. **(3)** Add a CI or pre-commit check that rejects BOMs in **new** files. | Byte check (`od`); local replay of the file | (2) breaks the "never edit applied migrations" rule and changes comparisons with the stored text | (2) explicit user approval; (3) tooling task |
| **R-A** | **First establish production's state** with D-2 `10-a`…`10-e` (table below). **Options:** **(a) recommended:** a new forward-only migration that redefines `handle_new_user_profile()` so the invited path writes the membership as `'approved'` with `approved_at = now()`. It matches the constraint, CLAUDE.md ("Administrator-invited users become active when they accept (pre-approved)"), L3a, and the `users` Edge Function (line 86). It could also move to `search_path = ''`. **(b)** Widen the constraint to allow `'active'`. This invents a status (CLAUDE.md forbids that), and L3a would not count `'active'` anyway: **not recommended**. **(c)** Keep 006 (`'pending'`). Invited users would have no tenant under L3a until an administrator approves them, which conflicts with pre-approval. | Locally: an invited sign-up gives an active profile, an approved membership, and `current_client_tenant_id()` returns the tenant. Self-registration stays pending. Then the B2 target and the L3a regression. | The trigger runs on every sign-up: test both paths. Existing `'active'` rows (if any) need a data decision. | D-6 (separate task); migration file; production apply; any data conversion separately, after a read-only count |

**R-A: production cases (decided by D-2)**

| `10-a`/`10-c` | `10-d` | Meaning | Next step |
|---|---|---|---|
| 006 body | unchanged | 010 was never applied | Choose (a) before applying anything. **Do not apply 010 as written.** |
| 010 body | unchanged | Invited sign-ups **fail in production today** | Urgent, separate bug task |
| 010 body | includes `'active'` | The constraint was changed by hand, and `'active'` rows may exist | Capture the change in a migration and decide about the data |
| neither | any | The function was edited by hand | Read `10-b`/`10-c`, then a separate review |

### 11.5 Assumptions

**Verified repository facts**
- V-1: the only forward table reference is R-F (static scan of 113 files).
- V-2: no migration creates `profiles.phone`, and 200003/006/010 write it.
- V-3: `202608270001` is the only file with a BOM.
- V-4: no migration changes `client_memberships_status_check`, and 010 writes `'active'`.
- V-5: no migration grants table privileges on `profiles`, `clients`, `client_memberships` or `audit_logs`, and none uses `alter default privileges`.
- V-6: no migration seeds `countries`, and `seed.sql` holds no data.
- V-7: the repo-root `supabase/` has no `migrations/` folder, and `backend/supabase/config.toml` pins neither a Postgres version nor seed or migration settings.
- V-8: git history starts on 2026-09-12, so the original text of the 2026-08 migrations is not in the repo.

**Supabase-documented facts (fetched 2026-12-12 by a web agent; not re-read by me)**
- A dashboard branch replays the parent's migration history: https://supabase.com/docs/guides/deployment/branching/dashboard.
- Each history row holds a version, a name and the statements that ran; repo files are not used: https://supabase.com/blog/how-a-new-branch-gets-its-config-migrations-and-functions.
- If the parent has **no** history, the branch dumps the schema and records that dump in the parent's history (both URLs above).
- A failed replay leaves the branch empty or partly complete with status `MIGRATIONS_FAILED`, and changes made in the SQL Editor are a common cause: https://supabase.com/kb/troubleshooting/branch-in-migrations-failed-status.
- The recovery steps (`migration fetch --remote`, `migration repair --remote`, a baseline migration, `db pull --remote` → "y") write to production's history: https://supabase.com/docs/guides/troubleshooting/new-branch-doesnt-copy-database.
- A branch reset reruns all migrations and drops data: https://supabase.com/docs/guides/deployment/branching/troubleshooting.
- Dashboard-created custom roles are not captured. New branches have no default privileges on `public` ("only your migrations can grant them back").
- GitHub-integration branches read `config.toml`, migrations, seeds and functions from the repo.
- Data is not copied unless "Include data" is on.

**Unknown production facts (and what resolves each)**

| Unknown | Resolved by |
|---|---|
| `profiles.phone` type | D-2 `00-a` |
| `profiles.phone` nullability, default and constraints | Dump (step 4), or a Q1 extension |
| Which of the 11 migrations are live | D-2 `07-*` … `27-*`; 12090001 only by D-3 |
| `clients` nullability | D-2 `09-a` |
| `clients_client_type_check` (210004) | D-2 `21d-a` |
| Sign-up function body and membership constraint | D-2 `10-a`…`10-e` |
| Privileges on the 11 migrations' objects | D-2 `08-h`, `21b-d`, `21c-f`, `21d-f`, `27-d` |
| pg_cron present and the archive job | D-2 `21c-i`, Q2 |
| `clients.fee_classification_id` FK present | Dump or a Q1 extension (not in Q1) |
| Default-ACL entries (`pg_default_acl`) | Dump or a Q1 extension (not in Q1) |
| Stored statement text of history rows | Step 3 (separate read-only approval) |
| Existing `'active'` membership rows | A separate read-only count (data) |
| Whether invited sign-ups work today | Application or Auth evidence (separate) |

### 11.6 Remaining unknowns

| Resolved by D-2 (Q1/Q2) | Not resolved by D-2 |
|---|---|
| `00-a` (profiles.phone type) | Stored statement text of history rows `202608190001`, `202611190001`, `202608270001` (step 3) |
| `07-*`, `08-a`…`08-g`, `21a-*`, `21b-*`, `21c-a`…`21c-e`, `21c-g`, `21c-h`, `21d-*`, `21e-*`, `27-a`…`27-c` (which of the 11 are live) | `profiles.phone` nullability and default; the `fee_classification_id` FK; `pg_default_acl` (dump, or a Q1 change that needs re-approval) |
| `09-a` (clients nullability) | 12090001 data rename (D-3) |
| `10-a`…`10-e` (R-A state) | `'active'` membership rows; whether invited sign-ups currently work |
| `21d-a` (210004 constraint, D-5) | **Real branch replay behaviour:** does it stop at R-F, how partial is it, can a failed branch be used (only a real branch, with cost and approval) |
| Privileges `08-h`, `21b-d`, `21c-f`, `21d-f`, `27-d` (in production) | Default privileges **on a branch** in practice; whether a dump can be restored into a branch (B1); how the CLI and the branch runner handle the BOM |
| `21c-i`, Q2 (pg_cron) | — |

**Optional Q1 extension (not made):** rows for `profiles.phone` nullability and default, the `clients.fee_classification_id` FK, and the `pg_default_acl` rows for `public`. Changing Q1 needs the user's re-approval of the query text.
