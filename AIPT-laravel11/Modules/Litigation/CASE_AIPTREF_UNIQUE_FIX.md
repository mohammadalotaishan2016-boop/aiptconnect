# Litigation — unique case AIPT ref (fix)

Task: *Case AIPTREF is not unique; trademark linking by AIPTREF can hit the wrong case* (2026-11-01).
Branch: `fix/litigation-case-aiptref-unique`, created from `laravel11`. Open the PR against `laravel11`.

## Problem

- `li_cases.aiptref` had no unique index, and `CasesController@store` / `update` did not check it. Two cases could
  share an AIPT ref. The local DB had four cases with `13123` (ids 61, 62, 63, 230).
- `CasesController@createTrademark` (the "Create Trademark" modal) linked the new trademark to a case by `case_id`.
  When `case_id` was missing, it looked the case up by `case_aiptref` and took the first match (`->first()`). With a
  duplicated ref, the trademark could be linked to the wrong case, without any error.

## Fix

### Database — `Database/Migrations/2026_11_01_093302_add_unique_index_to_li_cases_aiptref.php`

The migration only adds the unique index `li_cases_aiptref_unique` on `aiptref`. It does not check or change case data.
`NULL` refs are allowed more than once. `down()` drops the index.

Duplicated refs must be fixed by hand **before** it runs (query in [Deployment](#deployment)). If one is left, the
database refuses the index and nothing changes:
`SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '13123' for key 'li_cases_aiptref_unique'`.
The error names only the first duplicated ref. The query lists all of them.

Checked on a temporary copy of `li_cases`:
- with the duplicates, the migration fails with the error above, adds no index and leaves the refs as they were;
- once they are fixed, it adds the index;
- `down()` removes the index.

Local DB: an earlier version of this migration renamed the duplicates automatically. Since then, cases 62, 63 and 230
are `13123-2`, `13123-3` and `13123-4`.

### Code — `Http/Controllers/CasesController.php`

| Place | Change |
|---|---|
| `store()` | `'aiptref' => 'required|string|max:255|unique:li_cases,aiptref'` + message *"This AIPT Ref is already used by another case."* |
| `update()` | after the 404 check: `Rule::unique('li_cases', 'aiptref')->ignore($id)` (a case may keep its own ref), same message; `use Illuminate\Validation\Rule;` |
| `createTrademark()` | the fallback lookup by `case_aiptref` is removed. Linking uses `case_id` only. Without `case_id` the trademark is created unlinked and a warning is logged (unchanged behaviour). |

The unique rule also counts trashed cases: the ref of a case in the trash stays reserved, so a restore cannot clash.

Who sends what to `createTrademark`:
- **Edit case** page: the modal (`partials/trademark-modal.blade.php`) always sends `case_id` (`'caseId' => $case->id` in
  `edit.blade.php`), so linking there is unchanged.
- **Add case** page: the modal fields are copied into the case form and saved by `store()` together with the new case.
  The `#saveTrademarkBtn` handler that posts to `createTrademark` has no button on the page (dead code). Even if it
  existed, the new case would not exist yet, so a lookup by ref could only find an older case.

## Tests — `Tests/Feature/CaseAiptrefUniqueTest.php`

| Test | Checks |
|---|---|
| `test_the_database_refuses_a_second_case_with_the_same_aiptref` | inserting a second case with the same ref throws `QueryException` |
| `test_cases_without_an_aiptref_do_not_clash` | two cases with `aiptref = NULL` are allowed |
| `test_adding_a_case_with_a_used_aiptref_shows_a_clear_message` | Add → back to the form with the `aiptref` error message; no second case |
| `test_the_aiptref_of_a_trashed_case_stays_reserved` | the ref of a trashed case is refused on Add |
| `test_adding_a_case_with_a_new_aiptref_still_works` | a new ref saves the case and redirects to the list |
| `test_editing_a_case_to_another_cases_aiptref_shows_a_clear_message` | Edit → back to the form with the message; the ref is unchanged |
| `test_saving_a_case_with_its_own_aiptref_is_allowed` | Edit without changing the ref saves (title updated) |
| `test_a_trademark_sent_without_case_id_is_not_linked_by_aiptref` | `createTrademark` with only `case_aiptref` of an existing case → `case_id: null`, no `li_cases_ids` row |
| `test_a_trademark_sent_with_case_id_is_linked_to_that_case` | with `case_id` the trademark is linked to that case (type 2) |

Each test runs inside a rolled-back transaction. Never add `RefreshDatabase` here. The migration must be run first,
because schema changes cannot run inside the test transaction. The trademark tests write a logo to
`public/TradeMarksLogo/trademark_{id}.png`; `tearDown()` deletes it.

Run (Git Bash, from `D:\AIP&T`):

```
docker compose exec -T -u www-data -e HOME=/tmp app sh -c 'export DB_HOST=mysql DB_PORT=3306 DB_DATABASE=aipt \
  DB_USERNAME="$(grep ^DB_USERNAME= .env | cut -d= -f2- | tr -d "\"\r")" \
  DB_PASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d "\"\r")"; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/CaseAiptrefUniqueTest.php'
```

Result: `OK (9 tests, 28 assertions)`.

Against the old `CasesController` (with the index in place), 4 tests fail:
- Add with a used ref: no validation error. The DB error is caught and shown as *"Failed to create case: SQLSTATE…"*.
- Trashed ref: same.
- Edit to a used ref: **500**.
- Trademark without `case_id`: linked to the case found by ref.

### Manual check in the UI

1. **Add New Case** with the AIPT ref of an existing case (e.g. `13123`) → the form comes back with
   "This AIPT Ref is already used by another case." and no case is created.
2. **Edit** a case and type another case's ref → same message; the case keeps its ref.
3. **Edit** a case and save without changing the ref → "action done successfully and case updated".
4. On the **Edit** page of a case without a trademark, create a trademark from the modal → it appears on that case.

## Deployment

1. Before deploying, find the duplicates on production:
   ```sql
   SELECT aiptref, GROUP_CONCAT(id ORDER BY id) AS case_ids FROM li_cases
   WHERE aiptref IS NOT NULL GROUP BY aiptref HAVING COUNT(*) > 1;
   ```
   The team decides the correct ref of each case and fixes it by hand (Edit case, or an `UPDATE`). An empty ref (`''`)
   shared by several cases counts as a duplicate too. Run the query again until it returns no rows.
   With the new code, a case whose ref is still shared can only be saved with a new ref: the other cases with that ref
   block it ("This AIPT Ref is already used by another case.").
2. Deploy the code and the migration together. With the index but the old controller, Edit to a used ref answers 500.
3. Run only this migration:
   `php artisan migrate --path=Modules/Litigation/Database/Migrations/2026_11_01_093302_add_unique_index_to_li_cases_aiptref.php`
   If a duplicate is still there, it fails with `1062 Duplicate entry '…'` and nothing changes. Run the query from
   step 1, fix the cases it lists, and run the command again.
4. Rollback (`migrate:rollback --path=…`) drops the index.

## Out of scope (separate tickets)

- `createTrademark` uses `$request->case_id` without checking that the case exists or is not in the trash.
- The dead `#saveTrademarkBtn` handler in `cases/add.blade.php`.
