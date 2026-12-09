# L2a: Client Statements from Laravel Accounting Transactions
# LOCALHOST FIRST | GET-ONLY | READ-ONLY | PRESERVE EXISTING CODE

## 1. GOAL

Show Laravel accounting transactions (`acc_transactions`) on the client page:

`http://localhost:3000/client-dashboard/statements`

The data is the same as the admin page shows under **Data source: Accounting Transactions**:

`http://localhost:3000/admin/external-clients`

Laravel endpoint (local Artisan server, signed RSA-SHA256, GET only):

`http://127.0.0.1:8000/api/external/data?source=acc_transactions`

Same rules as L1a / L1b / L1c: local first, no Laravel writes, no production changes, no deploy.

## 2. AUDIT (read-only, 2026-12-09)

**Next.js, already in place (reuse, do not duplicate):**
- `frontend/src/lib/laravel-api.ts`: `laravelGet(source)` is the shared signed Laravel GET (server-only).
- `frontend/app/api/admin/external-clients/route.ts`: admin-only route, any source.
- `frontend/app/api/client/requirements/route.ts` (L1c): the pattern for a client route.
  It is pinned to fixed sources and checks the client permission map.
- `frontend/app/admin/external-clients/page.tsx`: column list for `acc_transactions`:
  AIPT Ref, Client Ref, Status, Type, Procedure, Country, Value, Currency, Value (USD),
  Description, Deadline, Invoice No, Bill Status, Created.

**Current client Statements page:**
- `frontend/app/client-dashboard/statements/page.tsx` renders `ClientStatementsTablePage`
  (client view) inside `ClientManagement` (the admin "manage" view is `AdminStatementsPage`).
- `ClientStatementsTablePage` reads the Supabase `statements` Edge Function. These are uploaded
  statement documents with Approved, Paid, and Unpaid tabs and a download button.

**Laravel (`D:\AIPT`):**
- `ExternalDataController::accTransactions()` returns **all clients' transactions**
  (latest 1000). It has **no client column**.
- `acc_transactions` has no `client_id`. A transaction links to its client only through
  `related_table` + `related_id`:
  - `trade_mark_tickets` (has `client_id` -> `clients`)
  - `li_cases` (litigation)
  - `pt_patent_tkts` (patent)
- `acc_clients` (accounting clients) has `reference`, `name`, `email`.

**Supabase:**
- `public.clients` (the tenant) has `assigned_id` and `company_name`. It has **no Laravel client id**.
- `profiles.client_id` links a client user to their tenant.

## 3. BLOCKER: TENANT SCOPING (needs a user decision)

Sending `source=acc_transactions` to a client as-is would show **every client's** transactions.
That breaks the tenant rule. Before building, we must decide:

1. **How a Supabase tenant maps to a Laravel client.**
   - Option A: match by email (tenant or profile email = Laravel client email).
     No new column, but email matches can be wrong or missing.
   - Option B: store the Laravel client id on the tenant. This is a **new column** on
     `public.clients`, so it needs explicit approval (CLAUDE.md rule 5).
2. **Where the filter runs.**
   - It must run in Laravel. Laravel would accept `client_id` on
     `/api/external/data?source=acc_transactions` and join `related_table` / `related_id`
     to the ticket tables to keep only that client's rows (SELECT only, same as the L1a fixes).
   - Filtering 1000 mixed rows in Next.js is not safe or complete, because the rows carry no client column.
3. **The existing Supabase statements** (uploaded documents with Approved, Paid, and Unpaid tabs):
   replace them with Laravel transactions, or keep them and add a second "Transactions" section.

## 4. PROPOSED PLAN (after the decisions above)

1. **Laravel (`D:\AIPT`, new branch `task/l2a-client-transactions`)**, SELECT only:
   - `accTransactions()` accepts an optional `client_id` query parameter and filters through the
     related ticket tables.
   - It returns only the columns a client needs: no `role_ranks`, `created_by`, or internal memo.
   - The RSA middleware stays as it is.
2. **Next.js (new branch `task/l2a-laravel-statements`)**:
   - `laravelGet` gains an optional extra-params argument, so there is still one signing function.
   - New `frontend/app/api/client/statements/route.ts`, modelled on the requirements route:
     - An administrator, or a client with `statements.view` (the shared permission map).
     - It finds the caller's Laravel client from their tenant on the server. The browser never sends the client id.
     - It is pinned to `source=acc_transactions` and nothing else.
     - Laravel 5xx details are logged on the server only.
   - `ClientStatementsTablePage` shows the transactions with the existing client theme (lavender),
     search, sort, pagination, cache, and skeletons.
     The tabs follow `bill_status`: Paid / Unpaid (`non_paid`) / Partially paid.
3. **Errors**: no session returns 401 and redirects to `/login`. If Laravel is unreachable, the
   page shows a friendly message with Retry. An empty list shows "No transactions yet."

## 5. REQUIRED TESTS

1. Signed call `source=acc_transactions&client_id=X` returns 200 and only that client's rows.
2. `tsc --noEmit` and `next build` pass.
3. Without login: the route returns 401 and the page returns 307 to `/login`.
4. A client login sees only their own transactions (browser check script, credentials from env vars).
5. The admin `/admin/external-clients` page is unchanged.

Do not claim a test passed unless it was actually run.

## 6. DECISIONS (user, 2026-12-09)

- Match tenant to Laravel client **by email**.
- **Add** a Laravel "Transactions" section; keep the Supabase uploaded statements.
- Laravel SELECT-only change to accept a client filter: **approved**.

## 7. AUDIT 2: email match checked against the local Laravel DB (read-only)

| Transaction link (`related_table`) | Ticket -> client | Client has email? |
|---|---|---|
| `trade_mark_tickets` | `client_id` -> `clients` | **No.** `clients` has no email column |
| `li_cases` | `client_id` -> `li_clients` | Yes (`li_clients.email`) |
| `pt_patent_tkts` | **no client id**, only a `client_ref` text | No |

- Other email tables: `acc_clients.email` and `portal_clients.email`. Neither one links to
  `acc_transactions` or to `clients`.
- In the local DB, all 20 `acc_transactions` rows are seed data. Their `related_table` values
  are fake (for example "Aut Quam 11"), so **no local transaction links to any client**.
  The filter cannot be tested with real local rows.

**Result:** matching by email works only for litigation transactions. Trademark transactions
(the most common link in the Laravel code) and patent transactions cannot be matched by email.
The user must decide again (see the session reply).

## 8. VALIDATION: how Laravel itself links a transaction to a client

`AccTransactionController` (create and store) saves who a transaction is billed to:
- `acc_transactions.type`: the billed table, from the form `target`. It is `clients` or `associates`.
- `acc_transactions.id_type`: that party's id (`(int) $firstColumn`, the row id).

This works the same way for trademark, patent, and litigation transactions. So
**`type = 'clients' AND id_type = <Laravel client id>`** is Laravel's own rule for
"this client's transactions". It needs no join through the ticket tables.

Local DB check: all 20 seed rows have `type` = general / standard / other. None of them is
`clients`, so a local filter returns 0 rows until a real transaction exists.

### Comparison

| Way | Covers | Risk | New column |
|---|---|---|---|
| **A. Laravel client id on the tenant + `type/id_type` filter** | Trademark, patent, litigation | Low: exact id. An administrator sets it once per tenant | Yes, nullable `public.clients.laravel_client_id` (needs approval) |
| B. Email | Litigation only (`clients` has no email) | High: most transactions are never shown | No |
| C. Client name = `clients.client_name` | All, when the names match | Medium/high: spelling and spacing differences hide or leak rows | No |
| D. Join through the ticket tables | Trademark and litigation; patent has no client id | Medium: more complex, and still needs a tenant-to-client link | (still needs A, B or C) |

**Recommendation: A.**
- Laravel (SELECT only): `accTransactions()` accepts an optional `client_id` and filters `type='clients' AND id_type=?`.
- Next.js: the server reads `laravel_client_id` from the caller's tenant (never from the browser).
  A tenant with no Laravel id sees "No transactions linked yet."
- Admin: one field on the tenant to pick the Laravel client (from `source=clients`).
- Email (decision in section 6) is replaced only if the user approves A.

## 9. STATUS

- 2026-12-09: Audit and validation done. Waiting for the user to choose A, B, C, or D. No source code changed.
