# Litigation — remove the memory_limit / gc hacks from the case pages

Task: *Remove memory_limit / gc hacks from cases index and edit* (2026-11-11).
Branch: `bug/Remove_memory_limit`, created from `laravel11`. Open the PR against `laravel11`.

## Problem

`CasesController::index` (Show Cases) and `CasesController::edit` (the case page) started with

```php
ini_set('memory_limit', '2048M');
gc_collect_cycles();
```

and ended with `gc_collect_cycles()` (index also `unset($caseIds)`) "to clear memory before returning the view".
These lines were in the first upload of the code (2025-09-09) with no reason recorded, and nowhere else in the module.

| Line | What it did | Why it is wrong |
|---|---|---|
| `ini_set('memory_limit', '2048M')` | raised the PHP memory limit to 2 GB for that request (the server limit is 512M locally) | hides a heavy query instead of fixing it: the request would eat up to 2 GB before failing, on shared hosting |
| `gc_collect_cycles()` at the start | forced a collection of reference cycles | nothing to collect at the start of a request; PHP collects on its own when needed |
| `unset($caseIds)` + `gc_collect_cycles()` before the view | "freed memory" | `$caseIds` holds 3 ids; the data the view needs is still referenced, so nothing is freed; the request ends right after anyway |

Neither page needs it: index paginates 3 cases (and loads their trademark images in a second query); edit loads one
case, the dropdown lists and the case's audit log.

The lines never had an effect either. The limit is already set for every request before any controller runs:

| Where | Sets | Scope |
|---|---|---|
| `public/index.php` line 8 | `memory_limit = -1` (no limit) | every web request |
| `app/Providers/AppServiceProvider::boot()` line 36 | `memory_limit = 2048M` | every boot: web (after index.php) and CLI / tests |

So a web request already ran with 2048M when it reached `index()` or `edit()`, and the controller set the same value again.

## Change

| File | Change |
|---|---|
| `Http/Controllers/CasesController.php` | the lines above removed from `index()` and `edit()`; nothing else |
| `Tests/Feature/CasesTest.php` | `test_index_and_edit_keep_the_memory_limit` |

No query, view or route changed. Both pages keep the server's `memory_limit`.

## Tests — `Tests/Feature/CasesTest.php`

Tests run inside the PHP process that serves the request, so `ini_set()` in a page stays visible after the response.
Because the app sets 2048M on boot (see above), reading the limit before and after would never change: the test sets
`memory_limit` to 1536M after boot, opens Show Cases and a case page, checks the limit is still 1536M after each, and
restores the old value. It fails on the old code ("cases index changed the memory limit") and passes on this branch
(checked by running it with the old controller preloaded). `gc_collect_cycles()` has no observable effect to test.

Results on a test database (2026-11-11): `CasesTest` OK (22 tests, 66 assertions).

```
php artisan test Modules/Litigation/Tests/Feature/CasesTest.php
```

## Manual check in the UI

Open Show Cases (`/litigation/cases/index`) and a case page (`/litigation/cases/edit/{id}`): both load as before.

## Deployment

Code only.

## Not changed (known)

- The global settings above (`public/index.php`: no limit for every web request; `AppServiceProvider`: 2048M on
  every boot, plus `max_execution_time` 600 / 1200) are outside this task. They are the real "memory hack": any page
  can use all the server's memory. Removing or lowering them is a separate decision for the whole app.
- `edit()` loads the whole audit log of the case (`li_case_audit_logs`, no limit). Small today (at most a few rows per
  case locally); if a case ever gets thousands of entries, paginate that query rather than raising the memory limit.
- The sub-cases branch (`feature/litigation-tm-sub-cases`) also edits `index()` and `edit()`; whichever merges second
  may need to resolve a small conflict around these lines.
