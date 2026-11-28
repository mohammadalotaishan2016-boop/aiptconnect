# Litigation — TeamWatch API: whitelist order_by / order_dir (fix)

Task: *TeamWatch API: whitelist order_by / order_dir parameters* (2026-10-29).
Branch: `fix/litigation-teamwatch-api-sort`, created from `laravel11`. Open the PR against `laravel11`.

## Background

`Routes/api.php` serves a read-only API for the TeamWatch department under `/api/litigation/teamwatch`
(`auth:sanctum` with a Bearer token, then `teamwatch.access`: department 7 or user 1). Two endpoints let the caller
choose the sort order:

- `GET /api/litigation/teamwatch/trademarks/search`
- `GET /api/litigation/teamwatch/cases/with-trademarks`

## Problem

Both endpoints passed the query string straight to `orderBy()`:

```php
$orderBy = $request->get('order_by', 'tm.created_at');
$orderDir = $request->get('order_dir', 'desc');
$query->orderBy($orderBy, $orderDir);
```

Checked on the original code:

| Request | Answer | Issue |
|---|---|---|
| `trademarks/search?order_by=c.code&order_dir=asc` | 200 | sorted by a column the API does not return. Sorting by hidden columns of joined tables lets a caller infer their values (information disclosure) |
| `trademarks/search?order_dir=sideways` | 500 | `Order direction must be "asc" or "desc".` |
| `trademarks/search?order_by=not_a_column` | 500 | the message includes the SQL error and the database host |

Laravel quotes the column name, so this is not SQL injection. The caller could still sort by any column of the joined
tables.

## Fix

Each endpoint has a list of sortable columns: the columns it returns, plus its default. `order_by` is used only when it
is in the list. `order_dir` is used only when it is `asc` or `desc`. Any other value falls back to the default
(`created_at`, `desc`).

```php
// Order by: only these columns and directions; anything else falls back to the default
$sortable = ['tm.created_at', 'tm.aiptref', 'tm.trademark_name', 'tm.filing_no', 'tm.filing_date', 'tm.class',
    'c.client_name', 'co.country_name', 'lc.aiptref', 'lc.title'];
$orderBy = in_array($request->get('order_by'), $sortable, true) ? $request->get('order_by') : 'tm.created_at';
$orderDir = in_array($request->get('order_dir'), ['asc', 'desc'], true) ? $request->get('order_dir') : 'desc';
$query->orderBy($orderBy, $orderDir);
```

`cases/with-trademarks` uses `['lc.created_at', 'lc.aiptref', 'lc.title', 'lc.case_number', 'c.client_name',
'trademark_count']` and the default `lc.created_at`.

**Why fall back instead of returning 422?** The acceptance criteria allow either:

- Falling back does not break any current caller.
- Both endpoints wrap their code in `try { … } catch (\Exception $e)`. A `ValidationException` thrown inside would be
  caught and turned into a 500.

The column names stay fully qualified (`tm.trademark_name`), so callers that already send them keep working. Directions
are lowercase only (`ASC` falls back to `desc`).

## Tests

`Tests/Feature/TeamWatchApiSortTest.php` calls the real endpoints as a TeamWatch user (department 7, `Sanctum::actingAs`).
Each test creates its own trademarks or cases with a unique prefix and filters on it, so the expected order is known.
The trademarks are named A, B, C and created C (oldest), A, B (newest), which makes the default order B, A, C.

| Test | Request | Expected |
|---|---|---|
| `test_search_ignores_an_unknown_column` | `order_by=not_a_column` | 200, default order B, A, C |
| `test_search_ignores_a_column_outside_the_list` | `order_by=c.code&order_dir=asc` | 200, `created_at asc`: C, A, B |
| `test_search_ignores_an_invalid_direction` | `order_by=tm.trademark_name&order_dir=sideways` | 200, name `desc`: C, B, A |
| `test_search_still_sorts_by_an_allowed_column` | `order_by=tm.trademark_name&order_dir=asc` | 200, A, B, C |
| `test_cases_ignore_an_unknown_column_and_direction` | `order_by=not_a_column&order_dir=sideways` | 200 with both cases |
| `test_cases_still_sort_by_an_allowed_column` | `order_by=lc.aiptref`, `asc` then `desc` | A, B then B, A |

Each test runs inside a rolled-back transaction. Never add `RefreshDatabase` here.

Run (Git Bash, from `D:\AIP&T`; the DB settings are read from `.env` inside the container):

```
docker compose exec -T -u www-data -e HOME=/tmp app sh -c 'export DB_HOST=mysql DB_PORT=3306 DB_DATABASE=aipt \
  DB_USERNAME="$(grep ^DB_USERNAME= .env | cut -d= -f2- | tr -d "\"\r")" \
  DB_PASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d "\"\r")"; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/TeamWatchApiSortTest.php'
```

Results:

| Code | Result |
|---|---|
| Original | requests above checked by hand: 200 for a hidden column, 500 for a bad direction or column |
| Only `trademarks/search` fixed | `Tests: 6, Failures: 1`: `cases/with-trademarks` answers 500 |
| Both endpoints fixed | `OK (6 tests, 19 assertions)` |

### Manual check with curl (PowerShell, from `D:\AIP&T`)

1. Create a token for user 1:
   `docker compose exec -u www-data -e HOME=/tmp app php artisan tinker --execute='echo App\Models\User::find(1)->createToken(''api-test'')->plainTextToken;'`
2. `$t = "<token>"`
3. Each of these answers `"success":true`:

   ```
   curl.exe -s -H "Authorization: Bearer $t" -H "Accept: application/json" "http://localhost:8000/api/litigation/teamwatch/trademarks/search?order_by=not_a_column"
   curl.exe -s -H "Authorization: Bearer $t" -H "Accept: application/json" "http://localhost:8000/api/litigation/teamwatch/trademarks/search?order_dir=sideways"
   curl.exe -s -H "Authorization: Bearer $t" -H "Accept: application/json" "http://localhost:8000/api/litigation/teamwatch/cases/with-trademarks?order_by=bad"
   ```

4. Delete the token:
   `docker compose exec -u www-data -e HOME=/tmp app php artisan tinker --execute='App\Models\User::find(1)->tokens()->where(''name'', ''api-test'')->delete();'`

## Out of scope

- Moving the closures into a controller (the task says "consider"). With the no-DB-in-controllers rule this means a
  controller plus a service, so it is a separate refactor.
- `per_page` has no upper limit.
- All five endpoints return `$e->getMessage()` in their 500 answers, which shows database details.
