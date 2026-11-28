# Litigation — linked tickets of every department open their page (fix)

Task: *Linked tickets of type 3 (Trademark W) and 4 (Litigation) crash when opened* (2026-10-22).

## Problem

The case edit page has a **Link Related Case** form: a ticket id typed by hand plus a department
(1 Patent & CP & Factorial Model, 2 Trademark, 3 Trademark W, 4 Litigation). `CasesController::sync` saves it in
`li_cases_ids`; each link shows a **View Related Case** card that calls
`GET /litigation/cases/result/{id}/{type}` (`CasesController::result`), which redirects to the ticket's page.

`result()` only knew types 1 and 2:

| Type | Before | Why |
|---|---|---|
| 1 Patent | 500 | route name `'patent.applications.edit '` (trailing space) → `RouteNotFoundException` |
| 2 Trademark | worked | |
| 3 Trademark W | 500 | `abort(500)` |
| 4 Litigation | 500 | `abort(500)` |
| anything else | 500 | `abort(500)` instead of a 404 |

`sync()` also saved any `type` and any text as the ticket id, so a broken card could be created.

## Fix (`Http/Controllers/CasesController.php`)

- `result()` maps each type to its page, in one table; an unknown type is a **404**:

  | Type | Route | URL |
  |---|---|---|
  | 1 | `patent.applications.edit` | `/patents/applications/edit/{id}` |
  | 2 | `trademarkstkts.show` | `/trademarks/trademarkstkts/show/{id}` |
  | 3 | `tmw.drafts.show` | `/tmw/drafts/show/{id}` — "Trademark W" = TeamWatch (trademark watch) drafts |
  | 4 | `litigation.cases.edit` | `/litigation/cases/edit/{id}` |

  A new department is one line in that table.
- `sync()` validates first: `link` → `required|integer|min:1`, `type` → `required|in:1,2,3,4` (errors under the fields).
  A middleware was considered: `numeric.ids` could only check "is a number"; the allowed list 1–4 belongs to this form,
  so one validation line is simpler.

The target pages keep their own permissions (a user without Patent / TeamWatch access gets a 403 there).

## Tests

`Tests/Feature/LinkedTicketsTest.php` — rolled-back transaction (all tables InnoDB).

| Test | Checks |
|---|---|
| `test_every_department_opens_its_page` | types 1–4 redirect to the four pages above |
| `test_an_unknown_type_is_a_404` | `0`, `5`, `9`, `abc` → 404 |
| `test_sync_saves_a_valid_link` | a numeric id with type 3 is saved, back with success |
| `test_sync_rejects_a_wrong_type_or_ticket_id` | type `9` / id `abc` → validation error, nothing saved |

Result on `aipt` (2026-10-22): **`OK (4 tests, 21 assertions)`**; `StateChangingRoutesTest`, `RecordPagesTest`,
`PermissionCoverageTest` still green. Proof for type 1: `route('patent.applications.edit ')` →
`RouteNotFoundException: Route [patent.applications.edit ] not defined.`

## Manual check in the UI

1. Open a case → **Edit** → **Link Related Case**: link a patent application id (1), a trademark id (2), a TeamWatch
   draft id (3) and another litigation case id (4).
2. Click each **View Related Case** card: the right page opens in a new tab, no 500.
3. Try to save a link with text as the id → error under the field.

## Out of scope

- The cards all say "View Related Case" without the department or the id.
- `cases/report.blade.php` and `hearing/report.blade.php` (line 34) call `route('litigation.cases.result')` without
  `id` / `type` and would fail, but no controller renders them.
