# L3a: "Your Work · Projects" shows the logged-in client's own Laravel projects
# READ-ONLY FROM LARAVEL | TENANT-SAFE | ADMIN-CONFIRMED LINKS | PRESERVE EXISTING CODE

Status: **Phase 1 implemented and tested locally (2026-12-12); waiting for approval** before any Supabase branch or
production migration, deploy or merge. Phases 2–4 not started. See section 10 for results.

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

## 10. PHASE 1 RESULTS (2026-12-12, branch `task/l3a-phase1-laravel-links`, not committed)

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
