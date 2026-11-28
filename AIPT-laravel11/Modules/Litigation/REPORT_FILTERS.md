# Litigation — one filter for the four reports

Task: SCRUM-59 *Consolidate case/deadline report filters into reusable query scopes* (2026-11-08 → 2026-11-11).
Branch: `refactor/litigation-report-filters`, created from `laravel11`. Open the PR against `laravel11`.

## Problem

Four reports had their own copy of the same filter code. Their forms send the same fields: `countries`, `methodes`,
`clients`, `users`, `starts_at` / `ends_at`, `starts_create_at` / `ends_create_at`, `search` + `type`.

| Report | Form | Result | Code |
|---|---|---|---|
| Cases | `/litigation/cases/select` | `/litigation/cases/reportresult` | `ReportsController::result` |
| Deadlines | `/litigation/hearing/deadlines/deadlines-report-index` | `/litigation/hearing/deadlines/deadlines-report-result` | `HearingsController::result` |
| Procedures | `/litigation/reports/procedure_request_report` | `/litigation/reports/procedure_report` | `ReportsController::procedure_report` |
| Opponent trademarks | `/litigation/reports/opponent-trademarks/select` | `/litigation/reports/opponent-trademarks/report` | `OpponentTrademarkController::reportResult` |

The copies had drifted apart, and the deadlines report had two errors (500):

- the country filter without a search read the country name from `countries` with an `li_countries` id
  ("Undefined array key 0");
- the creation date range wrote `created_at` without a table name, which is ambiguous once `li_court_hearings` is
  joined (SQLSTATE 1052).

## Change

| File | Change |
|---|---|
| `Services/ReportFilter.php` | new: the shared filter |
| `Http/Controllers/ReportsController.php` | `result()` and `procedure_report()` use it; page links keep the filters |
| `Http/Controllers/HearingsController.php` | `result()` uses it (columns prefixed with `li_cases.`); page links keep the filters |
| `Http/Controllers/OpponentTrademarkController.php` | `reportResult()` uses it |
| `Resources/views/reports/li_deadline_view.blade.php` | the search type "choose" option sends an empty value |
| `Tests/Feature/ReportFiltersTest.php` | new |

### `ReportFilter`

Each report gives the column behind each form field. A field with no column is ignored.

- **Id fields** (`countries`, `methodes`, `clients`, `users`, `procedures`, `cases`): applied when the value is not 0
  (the forms send 0 for "all").
- **Date ranges** (`starts_at` / `ends_at`, `starts_create_at` / `ends_create_at`): applied when both ends are given.
  Compared by day, both ends included (`whereDate >= from` and `whereDate <= to`).
- **Search** (`search` + `type` 1, 2 or 3): `LIKE %search%` on the type's column. When the form sends no type, the
  report's default type is used; a report with no default does not search.
- A column can be a SQL expression such as `COALESCE(c.client_id, ot.client_id)`; it is passed as `DB::raw`.
- `ReportFilter::cases($prefix)` gives the columns of the cases and deadlines reports.

| Field | Cases / Deadlines (`li_cases.`) | Procedures (`c.` = li_cases) | Opponent trademarks |
|---|---|---|---|
| `countries` | `country_id` | `c.country_id` | `COALESCE(c.country_id, ot.country_id)` |
| `methodes` (status) | `methode_id` | `c.methode_id` | `COALESCE(c.methode_id, ot.methode_id)` |
| `clients` | `client_id` | `c.client_id` | `COALESCE(c.client_id, ot.client_id)` |
| `users` (attorney) | `attorney_id` | `c.attorney_id` | `COALESCE(c.attorney_id, ot.assigned_to)` |
| `procedures` | — | `c.procedure_id` | `COALESCE(c.procedure_id, ot.procedure_id)` |
| `cases` | — | — | `ot.case_id` |
| `starts_at` / `ends_at` | `filing_date` | `c.next_procedure_date` | `ot.filing_date` |
| `starts_create_at` / `ends_create_at` | `created_at` | `c.created_at` | `ot.created_at` |
| search type 1 / 2 / 3 | `title` / `aiptref` / `case_number` | `c.title` / `c.aiptref` / `c.case_number` | `ot.opponent_name` / `ot.reference` / `ot.filing_no` |
| search without a type | not searched | type 1 | type 1 |

The deadlines report gets the country name from `li_countries`, like the cases report.

## Fixed after the refactor (2026-11-11)

Found while testing in the UI. All three existed before the refactor too.

| Bug | Cause | Fix |
|---|---|---|
| A date range lost its last day: a one-day creation range (`2026-11-11` to `2026-11-11`) found nothing | `whereBetween` with `Y-m-d` strings on `timestamp` / `datetime` columns (`created_at`, `next_procedure_date`) stops at `00:00:00` of the last day | `ReportFilter::apply()`: compare days with `whereDate` |
| Page 2 showed the whole list (cases, deadlines and procedures reports) | `paginate()` without `withQueryString()`: the page links were only `?page=2` | `->withQueryString()` on the three `paginate()` calls (the opponent report already used `appends()`) |
| Deadlines report: a keyword typed without choosing a search type was searched as type `choose` | the "choose" option had no `value`, so the browser sent its text | `<option value="" selected>choose</option>`: no type is sent |

## Tests — `Tests/Feature/ReportFiltersTest.php`

Runs inside a rolled-back transaction (`LitigationTestCase`). Every row has a marker in its title / name.

| Group | Covers |
|---|---|
| Cases report | country, status, client, attorney; filing and creation dates; search by title, AIPT ref, case number; no search without a type; no filter = every case + country name |
| Deadlines report | status, client, attorney; country with and without a search (+ country name); filing date and search; one row per hearing; creation date |
| Procedures report | country, status, client, attorney, procedure; next procedure date and creation date; search, title without a type |
| Opponent report | country from the case or from the trademark; status, client, attorney, procedure, case; dates and search |
| All reports | a one-day creation range keeps its first and last second; a one-day next procedure date range; page links keep the filters; the deadlines "choose" option sends no type |

Results on a test database (2026-11-11): `ReportFiltersTest` OK (21 tests, 112 assertions), `ReportsTest` OK (11 tests,
28 assertions). The three behaviour tests of "All reports" fail on the code before the fixes (checked).

```
php artisan test Modules/Litigation/Tests/Feature/ReportFiltersTest.php
```

## Manual check in the UI

1. Cases report: Creation Date from today to today → the cases created today are listed.
2. Cases report: a filter with more than 10 results (a status, for example) → page 2 keeps the filter in the URL
   (`methodes=...`) and the rows are still filtered. Same on the deadlines and procedures reports.
3. Procedures report: next procedure date from one day to the same day → the cases due that day are listed.
4. Deadlines report: a keyword with the type left on "choose" → the keyword is not searched (see below).

## Deployment

Code only: no migration, no config.

## Not changed (known)

- Deadlines report: a keyword without a search type is still not searched, and nothing tells the user. The cases form
  stops it with "Please select a search field type"; the procedures and opponent reports search by the first type.
  To decide: the same message on the deadlines form, or type 1 (title) by default.
- `whereDate` wraps the column in `DATE()`, so an index on that column is not used. These tables are small.
- `HearingsController::result` selects `li_cases.*` and `li_court_hearings.*`: in each row the hearing's `id`
  replaces the case's `id`.
