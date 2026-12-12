# L3a: "Your Work · Projects" shows the logged-in client's own Laravel projects
# READ-ONLY FROM LARAVEL | TENANT-SAFE | ADMIN-CONFIRMED LINKS | PRESERVE EXISTING CODE

Status: **Phase 1 implemented, tested locally and committed (`31174e3`, 2026-12-12); not applied to any Supabase project.**
Phase 1 review found 3 bugs; B1–B3 are fixed, tested locally and passed QA (section 11). Inactive-client correction done (section 11.3).
QA status final: **passed**. B1–B3, the correction and docs: **committed locally (not pushed)** on `task/l3a-phase1-laravel-links`.
Phase 2 investigation done, implementation not started (section 12).
Pending, each needs separate approval: the run on an isolated Supabase branch, then Phase 2 (D7–D11). No deploy, merge or push.

## 1. GOAL AND USER REQUIREMENTS

A client registers, an administrator approves them **and manually confirms the matching Laravel client
record(s)**, the client logs in, and "Your Work · Projects" shows only that client's Laravel projects in a **new
section**. The existing Supabase projects section stays.

User requirements (2026-12-11):
1. A dedicated `client_laravel_links` table. Automatic company-name matching is never the final link.
2. The administrator confirms the Laravel client during approval. Name suggestions may be shown, but nothing links automatically.
3. Supports Trademark, Patent and Litigation. Trademark and Patent are implemented first.
4. Keep the Supabase projects section. Laravel projects form a separate section.
5. Timeline documents show file names only.
6. Mappings are unique and valid; only administrators create or modify them; every change is audit-logged;
   access is strict per department; the server never trusts a client id from the browser.
7. Registration, login and existing projects keep working. No migrations, production changes, deploys, commits or pushes until approved.

## 2. DESIGN TEMPLATE

![Your Work template](assets/L3a-your-work-template.png)

KPI tiles (Total projects / In progress / Active), search, "All project types" filter, "Project portfolio" table
(Project | Reference & numbers | Type & procedure | Country | Status | Project dates | Timeline), and an expandable timeline:
- steps are ticked when done, a ring for the current step, grey for upcoming
- each step's details: date, status, handled by, office reference, notes, document file names, next action

The table is paginated. Client theme is lavender `#8466E7`, Times New Roman, skeletons instead of spinners.

## 3. AUDIT RESULTS (read-only, 2026-12-11)

### 3.1 Supabase (repo migrations + `database.types.ts`)
- **Tenant** = `public.clients` (uuid `id`, `assigned_id` is a Supabase number, not Laravel). Users link to it with
  `profiles.client_id`; also `client_memberships (client_id, user_id, membership_role, status)`.
- **Status:** a single `profiles.status` (migration `202611190003_unify_user_status`). Only `active` can log in.
- **Approval flow:** admin `frontend/app/users/page.tsx`, then `PUT /api/admin/users/[id]` (administrator only), then the Edge Function `users`:
  - Invited company: RPC `approve_existing_client_registration` (existing tenant).
  - Self-registered: the function **creates a new `public.clients` tenant** on approval, plus a `client_memberships` row.
- **RLS style today:** policies use inline `exists (select 1 from public.profiles where id = (select auth.uid()) and role ... and status = 'active')`.
  There are **no shared SECURITY DEFINER helper functions** yet. Admin reads of all profiles go through server routes with service_role, because of the recursion fix in `202611200004`.
- **Audit:** `public.audit_logs (actor_id, entity_type, entity_id uuid, action in create/update/delete, before_data, after_data, tenant_id, ip, user_agent, created_at)`.
  It is **append-only** (trigger blocks UPDATE/DELETE). Read policy: active administrator / sub_administrator.
- **Client permission map:** page keys include `projects` (`backend/supabase/functions/_shared/permission-matrix.ts`).
  There are no per-department permission keys.

### 3.2 Laravel (D:\AIPT migrations + live read-only signed GETs)

| Department | Laravel client table | Project table | Client link | Timeline table | Live data |
|---|---|---|---|---|---|
| Trademark | `clients` (600 live, no email) | `trade_mark_tickets` | `client_id` → `clients.id` | `trademark_ticket_histories` (`related_TKT`, type, comment, status, file_path) | ≥1000 tickets (source capped at 1000), all with a client |
| Patent | `pt_clients` | `pt_patent_tkts` (module) | link table `pt_clients_fks (pt_client_id, table_id, table_type='pt_patent_tkts')` | `pt_histories` (to confirm in Phase 2) | old `patent_tickets` table is **empty** on live |
| Litigation | `li_clients` (has email) | `li_cases` | `client_id` → `li_clients.id` | `li_case_audit_logs` (to confirm) | |

Findings that shape the design:
- The three departments use **three different client tables**, so one tenant needs up to **three Laravel ids**, one per department.
- `/api/external/clients` already groups a company across departments with each department's id. Good for suggestions.
- **Trademark history `status` values are system events**, not legal milestones:
  live counts are "updateed successfully" 552, "created successfully" 192, "Uploaded successfully" 175, approved 54, verified 10, deleted 15.
  - The template's milestones (Filed / Formal Examination / …) are not stored as such.
  - Tickets chain through `related_TKT` (for example Search → Filing → Registration), and each ticket has a procedure and dates.
  - History `comment` may be an internal staff note.
- `trade_mark_tickets` has no single status column. Available fields: `filing_date`, `register_no`, `renewal_status`, `client_comments`.
  **Corrected 2026-12-12 (section 12):** tickets do have a status through `methode_id` → `methodes._methode_name`
  (live: Filed, Under Examination, Published, Registered, …). `related_TKT` chains are never set by Laravel's code, and
  `pt_histories` / `li_case_audit_logs` are not suitable client timelines.
- On live, sources `patent_clients` and `litigation_clients` return **500** until the pending Laravel commits are uploaded (L1b).

## 4. DATA MODEL (proposed migration, NOT run)

`supabase/migrations/<ts>_create_client_laravel_links.sql`, idempotent:

```sql
create table if not exists public.client_laravel_links (
  id                  uuid primary key default gen_random_uuid(),
  tenant_id           uuid not null references public.clients(id) on delete restrict,
  department          text not null check (department in ('trademark', 'patent', 'litigation')),
  laravel_client_id   bigint not null check (laravel_client_id > 0),
  laravel_client_name text not null check (length(trim(laravel_client_name)) > 0), -- name the admin confirmed
  status              text not null default 'active' check (status in ('active', 'inactive')),
  confirmed_by        uuid not null references auth.users(id),
  confirmed_at        timestamptz not null default now(),
  created_at          timestamptz not null default now(),
  updated_at          timestamptz not null default now(),
  created_by          uuid references auth.users(id),
  updated_by          uuid references auth.users(id),
  deleted_at          timestamptz,
  deleted_by          uuid references auth.users(id)
);
-- One live link per tenant per department.
create unique index if not exists client_laravel_links_tenant_department_unique
  on public.client_laravel_links (tenant_id, department) where deleted_at is null;
-- One Laravel client can belong to only ONE tenant per department (prevents data leaking to a second company).
create unique index if not exists client_laravel_links_department_laravel_unique
  on public.client_laravel_links (department, laravel_client_id) where deleted_at is null;
create index if not exists client_laravel_links_tenant_index
  on public.client_laravel_links (tenant_id, status) where deleted_at is null;
-- updated_at trigger: reuse public.set_updated_at().
```

**Helper functions** (CLAUDE.md rule: SECURITY DEFINER, STABLE, `set search_path = ''`, `(select auth.uid())`).
None exist yet, so this migration adds them:
- `public.is_active_administrator()`: role `administrator` and status `active`.
- `public.is_active_staff()`: role `administrator` or `sub_administrator`, and status `active`.
- `public.current_client_tenant_id()`: the tenant from **`client_memberships`**, the authoritative source. It returns a tenant only when:
  - the caller's profile is role `client` and status `active`, **and**
  - the caller has **exactly one** membership with status `approved`, **and**
  - that company is not deleted.

  Otherwise it returns null. Zero or several approved memberships, and pending, rejected or suspended memberships, give no access.
  `profiles.client_id` is ignored (user correction 2026-12-12).

**RLS** (enabled; `anon` gets nothing):
- `select` for staff: `deleted_at is null and (select public.is_active_staff())`.
- `select` for clients: `deleted_at is null and status = 'active' and tenant_id = (select public.current_client_tenant_id())`.
- **No insert / update / delete policies.** Direct writes are denied to every browser role. Writes go only through the RPCs below.

**Write RPCs** (SECURITY DEFINER, `set search_path = ''`; `execute` granted to `authenticated`; each one checks the caller):
- `public.save_client_laravel_link(p_tenant_id uuid, p_department text, p_laravel_client_id bigint, p_laravel_client_name text) returns uuid`
  1. Raises unless `public.is_active_administrator()`. Sub-administrators and clients are refused.
  2. Validates that the tenant exists and is not deleted, the department is valid, the id is > 0, and the name is not blank.
  3. Locks the current link for (tenant, department).
     - Same id: no-op.
     - Different id: soft-deletes the old row (`deleted_at`, `deleted_by`), then inserts the new one.
  4. A unique violation on (department, laravel_client_id) gives a friendly error:
     "This Laravel client is already linked to another company."
  5. Inserts `audit_logs` with entity_type `client_laravel_link`, action `create` or `update`, before/after data and `tenant_id`, in the same transaction.
- `public.remove_client_laravel_link(p_tenant_id uuid, p_department text) returns void`: administrator only. Soft delete plus an `audit_logs` row with action `delete`.

The database cannot see Laravel, so **validity against Laravel** is checked by the server route before calling the RPC (section 5.1).

## 5. API FLOW

### 5.1 Administrator (link during approval)
| Route | Who | What |
|---|---|---|
| `GET /api/admin/laravel-clients?department=&q=` | administrator, sub_administrator | Signed Laravel GET of that department's client list, filtered by `q`. Returns id + name + a **suggestion score** compared with the tenant's company name. Suggestions only. |
| `GET /api/admin/tenants/[id]/laravel-links` | administrator, sub_administrator | Current links (via RLS). |
| `PUT /api/admin/tenants/[id]/laravel-links/[department]` body `{ laravel_client_id }` | **administrator only** | 1. Re-fetches that Laravel client by id with a signed GET (it must exist). 2. Takes the **name from Laravel**, not the browser. 3. Calls `save_client_laravel_link` with the admin's own session, so `auth.uid()` is the admin. 4. The audit row is written inside the RPC. |
| `DELETE /api/admin/tenants/[id]/laravel-links/[department]` | **administrator only** | `remove_client_laravel_link`. |

UI:
- In the approval dialog of `app/users/page.tsx`, after "Approve", a **"Link Laravel records"** step shows one picker per
  department. Each picker has a search, the suggestions, a selected record, and a "Confirm link" button. Nothing is pre-selected.
- The same panel opens later from the Users page: Manage → "Laravel links" (approved clients).
- Approval still works without links. The client then sees "not linked yet".

### 5.2 Client (read only)
`GET /api/client/laravel-projects`:
1. `requireClientPageView('projects')` (existing shared guard): an active client with `projects.view`, or an administrator.
2. The tenant comes from the caller's **one approved `client_memberships` row** (`current_client_tenant_id()`), never from `profiles.client_id`. **Query or body ids are ignored.**
3. Loads that tenant's **active** links through RLS with the caller's own session.
4. For each linked department, **and only those**, one signed Laravel GET:
   `source=client_projects&department=<dept>&client_id=<linked id>`.
5. Maps the rows, runs text through `toPlainText`, and shows file names only (basename, never the path).
6. Returns `{ linked: { trademark, patent, litigation }, data }`.
   - No links: `{ linked: none, data: [] }`, and the page shows "Your projects are not linked yet. Please contact AIP&T."
   - Results are cached per user for 5 minutes. Laravel 5xx details are logged only on the server.

### 5.3 Laravel source `client_projects` (SELECT only, new)
- Requires `department` in (trademark, patent, litigation) **and** `client_id` > 0. Anything else gets **400**, never all rows.
- **trademark:** `trade_mark_tickets` where `client_id = ?`, not deleted, newest first, max 500.
  - Fields: id, aiptref, clientref, trademark_name, procedure, country, methode, class, filing_no, filing_date, register_no, renewal_status, related_TKT, created_at, client_comments.
  - Timeline: `trademark_ticket_histories` for those ticket ids only. Fields: type, status, created_at, file name only.
- **patent:** `pt_patent_tkts` joined to `pt_clients_fks` where `pt_client_id = ?` and `table_type = 'pt_patent_tkts'`. Timeline from `pt_histories`; exact columns confirmed in Phase 2.
- **litigation** (built later; structure ready): `li_cases` where `client_id = ?`.
- Never returns `added_by`, `assigned_to`, staff names, internal comments, or other clients' rows.

**Department-level control:** a link exists per department. The server calls Laravel only for linked departments, each with
that department's id, and Laravel filters each department by its own client table.
Per-user department permissions inside a tenant would need **new permission fields**, which CLAUDE.md does not allow without approval. See decision 4.

## 6. IMPLEMENTATION STEPS

| Phase | Work | Agents | Gate |
|---|---|---|---|
| **1. Link** | Migration (table, indexes, helpers, RLS, 2 RPCs) tested on a **Supabase branch**. Admin routes 5.1. "Link Laravel records" step in the approval dialog and tenant view. | database-engineer, backend-api, frontend-ui, qa-tester | RLS tests per role pass on the branch. You approve the production migration separately. |
| **2. Laravel source** | `client_projects` (trademark, patent), local Artisan first. Confirm patent/litigation timeline tables and fields. | backend-api (Laravel, SELECT only), qa-tester | Signed GETs return only the given client's rows; `[]`/400 without ids |
| **3. Page** | `/api/client/laravel-projects` and a new "AIP&T records" section in Your Work. KPIs, search, type filter, table, timeline (file names), pagination. Supabase section unchanged. | backend-api, frontend-ui, qa-tester | Tenant A/B isolation, skeletons, phone/tablet/desktop |
| **4. Production** | Upload the Laravel commits to aipterp.com, merge to main, link one real client, check. | user / DBA | Your go-ahead |

## 7. REQUIRED TESTS

- **RLS (Supabase branch):**
  - anon: no access.
  - client: reads only its own tenant's active links and cannot insert, update or delete.
  - client of another tenant: sees nothing.
  - sub_administrator: reads all, and the RPCs refuse it.
  - administrator: RPCs work.
  - Direct table writes are refused for every browser role.
- **Constraints:**
  - A second link for the same tenant and department replaces the old one with an audit `update`; it never makes two live rows.
  - The same Laravel id for a second tenant is refused with the friendly error.
  - Bad department, id ≤ 0 or blank name are refused.
- **Audit:** every save and remove writes exactly one `audit_logs` row with before/after data. Audit rows cannot be updated or deleted.
- **Browser tampering:** adding `?client_id=` or a body to the client route changes nothing.
- **Isolation:** client A sees only A's Laravel projects; an unlinked tenant gets 0 rows; Laravel `client_projects` without ids returns 400.
- **Unchanged features:** registration (all 7 fields, pending), login (active only, lockout), and the Supabase projects section work as before.
- `tsc` clean; 401 without login; skeletons, no spinner.

## 8. DECISIONS NEEDED (suggested default in brackets)

1. **Helper functions:** add the 3 SECURITY DEFINER helpers (CLAUDE.md style) in this migration, or copy the inline `exists(...)` style used today? [add helpers]
2. **History comments:** trademark history `comment` may be internal. Show it to clients? [no: show type, status and date plus file names only]
3. **Timeline source:** build the timeline from the **related ticket chain** (each ticket is a step, for example Search → Filing → Registration) plus history uploads, because Laravel has no milestone list like the template. [yes; confirm on real data in Phase 2]
4. **Per-user department access** inside one tenant (for example a user who may see Trademark but not Patent): would need new permission fields. [not now: department access = tenant links]
5. **KPI rules** with no ticket status column: "Active" = registered (has `register_no`), "In progress" = filed but not registered? [yes, confirm in Phase 2]
6. **One Laravel client per tenant per department:** if two Supabase companies truly share one Laravel client, should that be allowed? [no: the unique index refuses it]

## 9. FORBIDDEN

- Laravel writes or any non-GET call; scraping Laravel admin pages.
- Linking automatically or from a browser-supplied id; client-side filtering as the only protection.
- New roles; running migrations on production by hand; deploying, committing or pushing without approval.

## 10. PHASE 1 RESULTS (2026-12-12, branch `task/l3a-phase1-laravel-links`, committed as `31174e3`)

Approved decisions (user, 2026-12-12):
1. Add the 3 helpers.
2. Never show trademark history comments to clients.
3. Use the related-ticket chain for the timeline, but validate it on live data first.
4. No per-user department permissions.
5. Provisional KPI rules, validated before display.
6. One Laravel client per company per department.

**Test environment:**
- No Docker, Supabase CLI or `psql` on this PC, and staging `ebaduymzezrmqlzmobkq` is marked do-not-write.
- So the tests run in **PGlite**: real PostgreSQL 16 in memory, with a stub that mirrors the real `audit_logs`, `clients` and `profiles` tables, the roles and Supabase's default grants.
- Nothing touched Supabase or production. The harness is in `backend/supabase/tests/l3a-local/`.

**Files:**
- `backend/supabase/migrations/202612120001_l3a_client_laravel_links.sql`: the table, 2 partial unique indexes, 1 index, helpers, RLS and the 2 RPCs.
- `backend/supabase/tests/client_laravel_links.sql`: the transaction-only regression, which also runs on a Supabase branch.
- `frontend/src/lib/laravel-clients.ts`: department lists, suggestion score, the staff guard using the shared permission map, and error mapping.
- Routes:
  - `frontend/app/api/admin/laravel-clients/route.ts`
  - `frontend/app/api/admin/tenants/[id]/laravel-links/route.ts`
  - `frontend/app/api/admin/tenants/[id]/laravel-links/[department]/route.ts`
- `frontend/src/components/LaravelLinksPanel.tsx` and `frontend/app/users/laravel-links.css`.
- `frontend/app/users/page.tsx`: after approving a client, the "Link Laravel records" step opens. There is also a Manage → "Laravel links" item for approved clients.
- `frontend/src/lib/supabase/database.types.ts`: types for the new table and RPCs.

**Results:**
- The migration applies twice without errors (idempotent).
- The SQL regression passes. It covers:
  - anon, client, sub_administrator and suspended administrator are denied writes
  - administrator create, no-op, change and remove
  - duplicate prevention per department
  - validation
  - tenant isolation
  - a pending client sees nothing
  - **tenant from memberships only** (added after the user's security correction). Denied cases:
    - no membership, even when `profiles.client_id` is set
    - two approved memberships
    - a pending, suspended or rejected membership
    - an approved membership to a deleted company
    - a suspended, deactivated, locked or deleted user, even with an approved membership
  - **one approved membership plus one pending membership** uses the approved one
  - **a membership beats a conflicting `profiles.client_id`**: the profile says T2, the membership says T1, and only T1 is visible
  - staff never get a client tenant
  - direct writes are denied, even for administrators
  - the audit trail is append-only
- **Mutation check:** 12 deliberate bugs were each caught.
  - The original 6: no admin check, no unique index, client policy without the tenant filter, no audit row, an anon grant, and the department scope removed.
  - 4 new ones for the tenant function: falling back to `profiles.client_id`, allowing several approved memberships, accepting any non-rejected status, and ignoring a deleted company.
  - 2 more for user status: dropping the active-user check, and blocking only pending users.
- **API end to end:** 38 of 38 pass: the original 36, plus a client with `profiles.client_id` but no approved membership, who sees 0 links and gets 403.
  - Logged out: 401.
  - Client: 403 on all 4 endpoints.
  - Sub_administrator: reads only, `can_edit=false`, and 403 on write.
  - Suspended administrator: 403.
  - Validation: 400 for a bad department, uuid, body or id, and for a browser-supplied name.
  - Unknown Laravel id: 404. Unknown company: 404. Laravel down: 503, with nothing saved.
  - Suggestions never create a link. The stored name comes from Laravel.
  - A duplicate gets 409 with the friendly message. Change and remove both work. Removing twice gets 404.
  - RLS isolation for a client works.
  - Audit rows: 4 create, 1 update, 1 delete.
- `tsc --noEmit`: 0 errors.
- **Department mappings (read-only signed GETs):**
  - Live aipterp.com: trademark clients 600, all with a valid id and name and unique ids. Patent and litigation give **500**, because the L1b Laravel fixes are not uploaded yet.
  - Local Laravel: all 3 lists return 200 with a valid structure.
  - Patent projects link through `pt_clients_fks.table_type = 'pt_patent_tkts'` (Laravel's own code), and one patent can have several clients. The local seed has no such rows, so this must be checked on live in Phase 2.

**Open items:**
- Apply the migration to a real Supabase branch, run `client_laravel_links.sql`, then decide on production.
- On that branch, check that every active client has exactly one approved `client_memberships` row.
  A client with none, or with several, will see no Laravel links until an administrator fixes the membership.
- Patent and litigation linking on live needs the pending Laravel commits uploaded first.
- No browser check of the panel yet, because it needs an administrator login.

## 11. PHASE 1 REVIEW (2026-12-12, read-only; no code changed)

Re-run on the committed code: SQL regression passes, migration applies twice, API end to end 38 of 38, `tsc --noEmit` 0 errors.

**Bugs found** (fixes approved and applied 2026-12-12 on `task/l3a-phase1-laravel-links`; tested locally; **not committed**, see 11.1):

| # | Severity | Finding | Proposed fix |
|---|---|---|---|
| B1 | Medium (security) | `current_client_tenant_id()` ignores `public.clients.status` (`Active` / `Inactive`). Proved in PGlite: a client of an **Inactive** company still gets the tenant and reads its links. | Add `and c.status = 'Active'` to the helper (the migration was never applied, so edit it in place). Add regression case 4v and a mutation. |
| B2 | Medium (wrong-company risk) | The admin panel takes the company from `profiles.client_id` (Users list) and shows the profile's company name, not the company being linked. If `profiles.client_id` differs from the user's approved membership, the administrator links the wrong company, and that company's users would see these projects. | (a) `GET /api/admin/tenants/[id]/laravel-links` also returns the company's real name and status, and the panel shows them. (b) New server route `GET /api/admin/users/[id]/tenant` (administrator / sub_administrator, service role on the server only) returns the user's **one approved membership**; the panel opens only for that company, otherwise it says "Fix this user's company membership first". |
| B3 | Low | Laravel 401/403 (for example "Invalid signature.") are passed to the browser as 401/403, so the admin UI looks like a logged-out session. Same pattern in the shared `laravel-api.ts`. | Map Laravel 401/403 to 502 "The Laravel connection was refused. Please contact support." and log the detail on the server only. |

### 11.1 Fixes applied (2026-12-12, not committed)
- **B1:** `current_client_tenant_id()` joins the company with `deleted_at is null and status = 'Active'` (migration edited in place; it was never applied).
  Regression 4v (approved membership only to an Inactive company, profile pointing at an Active one) and 4w–4y (client 1's company set
  Inactive: no tenant, no links; back to Active: tenant and 3 links again). The stub's `clients.status` now has the real check constraint.
- **B2:** new `GET /api/admin/users/[id]/tenant` (staff guard first, then the server-only service-role client) returns the company of the
  user's **one approved membership** (name and status). Zero or several approved memberships, only pending ones, or a deleted company give
  409 "Fix this user's company membership first."; staff users give 400. `LaravelLinksPanel` now takes the user id, shows the resolved
  company name and status (with a note when Inactive; removed in 11.3) and links only that company. The Users page no longer reads `profiles.client_id` for this.
- **B3:** `laravelGet()` turns Laravel 401/403 into 502 "The Laravel connection was refused. Please contact support." and logs only the
  status, source and Laravel's short message (no headers, key, signature or body). Other statuses are unchanged. This also applies to the
  existing client Requirements and Updates routes, which now show that message instead of a 401/403.
- **B2 part (a) not built:** the links route does not return the company name and status. The new tenant route
  (`GET /api/admin/users/[id]/tenant`) gives the panel the company name and status instead.

**Results:**
- SQL regression: passes, migration applies twice. Mutations caught: Inactive company (B1), several approved memberships, any non-rejected
  status, deleted company, no active-user check, client policy without the tenant filter, no admin check in save.
- API end to end: **58 of 58** (the 38 before plus 20 new: tenant route 401/403/sub_administrator read, service-role client never used before
  the staff check, bad id 400, unknown user 404, staff user 400, Active company, conflicting `profiles.client_id` resolves to the membership
  company, zero / two / pending-only memberships and deleted company 409, Inactive company shown with status, a linked Inactive company's
  client sees 0 links, the conflict user sees only the membership company's links, an Active client still sees its links, audit counts).
  Mutations caught: several memberships allowed, status filter removed, deleted company accepted, service-role client used before the guard.
- New `backend/supabase/tests/l3a-local/laravel-api-test.cjs` (real `laravelGet()`, mocked Laravel): **17 of 17**. Covers 401/403 → 502,
  friendly message in both route mappers, server log present, no key / API key / signature / nonce in logs or message, 400/404/500/200
  unchanged, requests still signed. Reverting B3 makes it fail.
- `tsc --noEmit`: 0 errors.

**Confirmed correct:** helpers are SECURITY DEFINER, STABLE, `search_path = ''`, `(select auth.uid())`; no write policies or grants for browser roles;
both RPCs check an active administrator and write the audit row in the same transaction; duplicate and tenant/department uniqueness;
`anon` has no access; the tenant never comes from the browser or from `profiles.client_id`; Laravel names are re-read from Laravel on save.

**Notes:**
- `frontend/next-env.d.ts` is changed by the dev server (`.next-dev` path). It is not part of L3a; do not commit it.
- `ipt-connect-pack/docs/tasks/L4a-user-account-integration.md` is untracked and belongs to the user; left untouched.
- Pre-existing, not L3a: `requireTenant()` in `frontend/src/lib/guards.ts` accepts any membership status. It has no callers today.
- `requireClientPageView()` checks `profiles.client_id` only as a gate. Phase 3 must also call `current_client_tenant_id()`.

### 11.2 QA verification (2026-12-12, independent qa-tester, read-only)
**Verdict:** B1, B2, B3 work as specified. No High or Medium defects. No security or tenant-isolation defect in the changes.
At QA time: working tree only, not committed, no Supabase branch run. (Now committed locally, not pushed; see 11.3.)

**Diff review:** no unintended source changes. Only the known unrelated items (`frontend/next-env.d.ts`, untracked L4a file).

**Tests re-run by QA:**
- SQL regression: passes; migration idempotent; cases 4v–4y; 0 rows left after ROLLBACK.
- API end to end: 58 passed, 0 failed.
- `laravel-api-test.cjs`: 17 passed, 0 failed (mocked Laravel, no network).
- `tsc --noEmit`: 0 errors.
- Lint: **not run**. `npm run lint` (`next lint`) stops at an interactive ESLint setup prompt; the repo has no ESLint config. Predates L3a.

**Checklist confirmed:** sub_administrator stays read-only (writes need `approve_pending_user`); service-role client is server-only and used
only after the staff check; friendly errors, no secrets or stack traces; skeleton, no spinner, no inline colors; no new roles or permission fields.
The 5 required scenarios (conflicting `profiles.client_id`, zero approved, several approved, Inactive company, Active company) are tested in SQL and API.
B3 changes the existing client Requirements/Updates routes only when Laravel returns 401/403 (now a friendly 502 with Retry).

**Open items (Low / informational):**
1. Tenant route's unexpected-error fallback says "Unable to update Laravel links. Please try again." (odd for a read).
   Source: `frontend/src/lib/laravel-clients.ts:74`.
2. **Decision for the user:** the tenant route checks role = client but not `profiles.status`, so an administrator can see and link the
   company of a suspended or deleted client user. No access widening (links belong to the company; RLS still blocks inactive users).
   Return 409 for users who are not active?
   **Resolved (2026-12-12):** user decision YES; fixed (section 11.3).
3. The panel makes two sequential requests (tenant, then links) and repeats both after each change (speed only).
4. B2 part (a) not built; replaced by the tenant route (docs mismatch only, see 11.1).
5. Section 14 rows 6 and 8 were stale; updated.
6. Informational: an administrator calling the links write API directly can still link any company. Admin-only by design; B2 protects the panel flow.

**Pre-existing, not from these fixes:** `laravel-api.ts` still passes Laravel's own message/status for other 4xx (404, 422, 429);
ESLint not configured (separate task); `src/lib/supabase/server.ts` has no `import 'server-only'` guard.

**Still required:** run the migration and `backend/supabase/tests/client_laravel_links.sql` on an approved isolated Supabase branch.

### 11.3 Inactive-client correction (2026-12-12, approved by the user)
1. **Change** in `frontend/app/api/admin/users/[id]/tenant/route.ts` (closes 11.2 open item 2):
   - The client user must have `profiles.status = 'active'`. Pending, suspended, deactivated, locked and deleted client users get
     409 "Fix this user's company membership first."
   - The company must be `status = 'Active'` and not deleted. An approved membership to an Inactive company now gets 409
     (before: 200 with status "Inactive"). The panel's "Inactive" note was removed because this can no longer happen.
   - Unchanged: staff guard first, then the server-only service-role client; staff users 400; exactly one approved membership;
     tenant only from `client_memberships`, never `profiles.client_id`.
2. **New regression tests** in `backend/supabase/tests/l3a-local/api-test.cjs`: active client 200; suspended, deactivated, deleted, locked
   and pending client users 409; Inactive company 409 (was 200); sub_administrator also gets 409 for a suspended client; a client calling
   the route for another user gets 403. Existing cases still pass: zero, several and pending-only memberships 409; deleted company 409;
   conflicting `profiles.client_id` resolves to the membership company; logged out 401; client 403; suspended administrator 403;
   service-role client never used before the staff check.
3. **Results:** API end to end **66 passed, 0 failed** (was 58). SQL regression passes (migration applied twice, 0 rows left after ROLLBACK).
   `laravel-api-test.cjs` 17 passed, 0 failed. `npx tsc --noEmit` exit 0 (0 errors). Mutations caught: dropping the active-user check,
   blocking only suspended users, dropping the Active-company filter (files restored afterwards).

**Lint:** unchanged. `npm run lint` is unavailable: the repo has no ESLint config and `next lint` stops at a setup prompt.
**Technical debt (separate task, not part of L3a, not done):** ESLint setup.
**QA status final:** passed. **Commit:** B1–B3, this correction and docs committed locally (not pushed) on `task/l3a-phase1-laravel-links`,
message `fix(l3a): enforce active client checks and harden Laravel links`. Nothing pushed, merged, deployed, or applied to Supabase or production Laravel.
**Pending, each needs separate approval:** the run on an isolated Supabase branch, then Phase 2 (decisions D7–D11).

## 12. PHASE 2 INVESTIGATION (2026-12-12, read-only)

Sources: the Laravel repo `D:\AIPT` (models, controllers, `database/schema/mysql-schema.sql` dumped 2026-12-04), Laravel's own
`Modules/ClientPortal` (how Laravel already shows clients their records), and live read-only signed GETs to aipterp.com
(aggregate counts only, no client names printed).

**Live state:** aipterp.com still runs an older `trade_mark_tickets` source: 1000-row cap, no `client_id`, no `related_TKT`,
no histories; status comes as `methode`. `patent_clients` and `litigation_clients` return 500 (L1b not uploaded). Old `patent_tickets` has 0 rows.

### 12.1 Trademark (confirmed)
- `trade_mark_tickets.client_id` → `clients.id` (FK, indexed). Soft delete (`deleted_at`).
- **Status:** `methode_id` → `methodes._methode_name`. Live top values (first 1000 tickets): Under Processing 181, Under Examination 116,
  Waiting POA 107, Under Publication 97, Registered 81, New Application 79, Published 68, Filed 68, Done 53, waiting CR 30,
  Waiting Instructions 29, Under Registration 24, Renewed 11, Abandoned 5, Office Action 4, Rejected 3, and others. Spelling varies ("Under examination").
- **Procedure:** `procedure_id` → `procedures.procedure_name` (TM - Application 686, TM - Renewal 108, TM - Assignment 74, …).
- Also: `approval_status` (pending / approved / rejected), `filing_date`, `filing_no`, `register_no`, `renewal_date`, `received_date`, `class`, `aiptref`, `clientref`.
- **`related_TKT` chain:** the self-reference exists, but no Laravel code sets it (the Excel import sets null), and live cannot show it. **Not a usable timeline.**
- **Real timeline:** `trademark_change_logs` (`trademark_id`, old/new `methode_id`, old/new `procedure_id`, `effective_at`, `created_at`),
  built by Laravel's own `App\Services\TrademarkActionTimelineService::buildForTickets()`, which Laravel's client portal already uses,
  with due dates from `deadline_dates_messages`. Its `changed_by`, `notes`, `change_reason`, `ip_address`, `user_agent` and JSON snapshots must never be sent.
- **Documents:** `trademark_ticket_files.original_name` and history `file_path` (type "attachment Upload", 167 of 1000 live rows) → file name only.
- **Never send:** history `comment` (84 of 1000 live comments contain "by <staff name>"), `added_by`, `assigned_to`, `approved_by`, `associate`, `img_paths`, `folder_path`, `stored_path`.

### 12.2 Patent (confirmed from schema and code; live data not checkable until L1b is uploaded)
- `pt_clients` → `pt_clients_fks (pt_client_id, table_id, table_type)` → `pt_patent_tkts` where `table_type = 'pt_patent_tkts'`.
  `pt_clients_fks` has **no unique key and no soft delete**, so **one patent can belong to several clients** (Laravel's portal treats it the same way).
- `pt_patent_tkts`: `application_title`, `aipt_ref`, `client_ref`, `route` (PCT / Paris / National / UtilityModel),
  `application_status` (Active, Under filing, Closed, Transferred, Rejected, Inactive, Abandon, Inquiry), `pct_no`/`pct_date`,
  `priority_no`/`priority_date`, `methode_id` → `pt_methodes.methode_name`, `procedure_id` → `pt_procedures`. **No `deleted_at`, no country.**
- Country filings: `pt_country_details_tkts` (`table_type = 'pt_patent_tkts'`, `table_id` = patent; nested filings use `table_type = 'pt_country_details_tkts'`)
  with country, `filing_no`, `filing_date`, `application_status`, `methode_id`.
- Timeline: `pt_step_logs` (`country_detail_id`, old/new methode and procedure, `created_at`).
- `pt_histories` = `type, comment, file_path, table_id, table_type, added_by` (**no status, no soft delete**): use for file names only.

### 12.3 Litigation (structure only; built later)
- `li_cases.client_id` → `li_clients.id`; soft delete; `status` (Open / Closed / Pending / Appeal), `case_number`, `title`, `case_type`, `filing_date`, `closing_date`, `next_procedure_date`.
- `li_case_audit_logs` is a staff audit trail (`user_id`, IP, user agent, old/new values): **not for clients**.
  Client timeline candidates: `li_court_hearings` (date, status, court) and `li_documents.document_name`.
- Never send `attorney_id`, `added_by`, `description`, hearing `notes`, `judge_name`.

### 12.4 Transport findings
- The RSA signature covers method, path, timestamp, nonce and body hash, **not the query string**. For `client_projects`, `department` and `client_id` are unsigned.
  Risk is low (HTTPS, 120 s window, single-use nonce), but signing the query is the stronger option (decision D10).
- The external route group is throttled at 60 requests per minute and every Amplify call shares it. Phase 3 must cache per linked
  (department, Laravel id) on the server, not per browser.
- Laravel's own portal allows **several** department client ids per portal client. Our model allows one per department (decision D9).

## 13. PROPOSED PLANS (not started; waiting for approval)

### 13.1 Phase 2: Laravel `client_projects` (local branch in `D:\AIPT`, SELECT only)
`GET /api/external/data?source=client_projects&department=trademark&client_id=123&page=1&per_page=50`
1. Validate first: department in (trademark, patent); litigation returns 400 "not available yet"; `client_id` a positive integer; `page` ≥ 1, `per_page` 1–100. Anything else: 400, no query run.
2. The client must exist and not be deleted in that department's table; otherwise 404.
3. Filter in SQL (`where client_id = ?`, or `whereIn(id, select table_id from pt_clients_fks where pt_client_id = ? and table_type = 'pt_patent_tkts')`), explicit column whitelist, paginated, newest first.
4. Response (`successResponse` with `meta`):
```json
{ "data": [ { "id": 555, "department": "trademark", "name": "ACME", "aipt_ref": "…", "client_ref": "…",
    "procedure": "TM - Application", "status": "Under Examination", "country": "Saudi Arabia", "classes": "9",
    "filing_no": "…", "filing_date": "2026-01-10", "register_no": null, "renewal_date": null, "created_at": "…",
    "filings": [],
    "documents": [ { "name": "receipt.pdf", "date": "2026-01-11" } ],
    "timeline": [ { "kind": "status", "from": "Filed", "to": "Under Examination", "date": "2026-02-01", "due_date": null } ] } ],
  "meta": { "page": 1, "per_page": 50, "total": 240 } }
```
   Patent rows use the same shape: `name` = application title, `status` = `application_status`, and `filings` lists country filings
   (country, filing no and date, status). Documents give file names only (basename; never a path or URL).
5. Tests: PHPUnit feature tests plus signed GETs on local Artisan. Checks: 400 for missing or bad ids, 404 for an unknown client, only that client's rows, no forbidden keys, no `/` or `\` in file names, existing sources unchanged.
6. Next.js: `laravelGet()` gets an optional params argument (additive; existing callers unchanged). Params come only from verified links, never from the browser.

### 13.2 Phase 3: "AIP&T records" section in Your Work · Projects
- `GET /api/client/laravel-projects`: `requireClientPageView('projects')`, then `rpc('current_client_tenant_id')` (null → 403),
  then active links through RLS on every request (a removed link stops access at once), then Laravel per linked department.
  Laravel data is cached on the server per (department, Laravel id) for 5 minutes. Query and body are ignored.
- Response: `{ linked: { trademark, patent, litigation }, data, kpis | null, unavailable: [departments that failed] }`.
  One failing department does not hide the other.
- UI: new `LaravelProjectsSection` under the existing Supabase section of `app/client-dashboard/projects/page.tsx` (that section is not changed).
  Reuse `TablePagination`, `BoundedTtlCache`, the existing project table and timeline CSS, the client theme tokens and skeletons.
  KPI tiles appear only after the status mapping (D8) is approved. Before that, only "Total projects" is shown.
- Tests: tenant A/B isolation with two linked tenants against stubbed Laravel, the 10 isolation cases (section 14), phone/tablet/desktop, `tsc`.

### 13.3 Decisions needed
- **D7 (replaces decision 3):** timeline from `trademark_change_logs` status changes (Laravel's own service) and `pt_step_logs`, plus document file names; drop the related-ticket chain. [yes]
- **D8 (replaces decision 5):** KPIs from the real status. Proposed: Active = Registered, Renewed, Done (trademark) / Active (patent); Closed = Abandoned, Rejected, Close the file / Closed, Rejected, Abandon, Inactive, Transferred; In progress = everything else. [confirm the list]
- **D9:** allow several Laravel client records per company per department (Laravel has duplicate client records and its portal allows several)? Needs a migration change: drop the one-per-department index and keep the one-company-per-Laravel-client index. [ask before Phase 3]
- **D10:** sign the query string for `client_projects` (Laravel middleware and `laravel-api.ts` change, backward compatible for existing sources)? [yes, as part of Phase 2]
- **D11:** show only tickets with `approval_status = 'approved'` (as with Requirements)? [yes]

## 14. TENANT ISOLATION STATUS (2026-12-12)

| # | Case | Status |
|---|---|---|
| 1–2 | Client A / B see only their own projects | Links: passes (RLS). Projects: Phase 3 test. |
| 3 | Unlinked client sees nothing | Links: 0 rows passes. Projects: Phase 3 test. |
| 4 | No approved membership is denied | Passes (SQL 4j, API 403). |
| 5 | Several approved memberships are denied | Passes (SQL 4k). |
| 6 | Conflicting `profiles.client_id` cannot reach another tenant | Passes (SQL 4l/4m). Admin side: B2 fixed, API tested locally (committed locally, not pushed; no Supabase branch run). |
| 7 | Browser-supplied ids ignored | Admin routes: passes. Client route: Phase 3 test. |
| 8 | Inactive or suspended user denied | Passes (SQL 4u). Inactive company: B1 fixed, passes locally (SQL 4v–4y, API). Admin company lookup also refuses non-active client users and Inactive companies with 409 (11.3, API). Committed locally, not pushed; no Supabase branch run. |
| 9 | Direct requests cannot bypass | Direct writes denied (SQL 3l/3m/4d/4e); client route Phase 3. |
| 10 | One department cannot expose another | Links are per department (SQL 3e); Laravel filter per department table: Phase 2 test. |
