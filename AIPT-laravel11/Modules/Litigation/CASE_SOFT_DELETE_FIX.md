# Litigation — safe case deletion: soft delete + trash (fix)

Task: *Make case deletion safe: soft delete cases and keep the audit trail* (2026-10-26).
Branch: `fix/litigation-case-soft-delete`, created from `laravel11`. Open the PR against `laravel11`.

## Problem

`CasesController@destroyCase` (the Delete button on the cases list and on the case page) hard-deleted the case:

- the code deleted its notes (`li_case_note`), hearings (`li_court_hearings`), documents (`li_documents`) and ticket links
  (`li_cases_ids`), then the `li_cases` row;
- the database then removed (`ON DELETE CASCADE`) its audit history (`li_case_audit_logs`) and its opponent trademarks
  (`li_opponent_trademarks`, hard delete although the model uses SoftDeletes).

A deleted case could not be brought back, its history was lost, and nothing recorded who deleted it.

## Fix

The case is no longer deleted. It goes to a **trash**: `deleted_at` / `deleted_by` are set, every screen ignores it, and
**Restore** brings it back with everything it had.

| Action | Flow |
|---|---|
| **Delete** | Delete button → `DELETE /litigation/cases/{id}` → `CasesController@destroyCase` → `CaseTrashService::moveToTrash()` → sets `deleted_at` + `deleted_by`, logs `deleted` |
| **Trash** | Trash button → `GET /litigation/cases/trashed` → `CasesController@trashed` → `CaseTrashService::trashed()` → `cases/trashed` view |
| **Restore** | Restore button → `POST /litigation/cases/restore/{id}` → `CasesController@restore` → `CaseTrashService::restore()` → clears `deleted_at` + `deleted_by`, logs `restored` |

Notes, hearings, documents, links, audit logs and opponent trademarks are never touched by a delete.

### Database — `Database/Migrations/2026_10_26_131808_add_soft_delete_to_li_cases_table.php`

| Table | Change |
|---|---|
| `li_cases` | `deleted_at` is added only if missing. It already exists in production, but no code used it, so its old values are cleared. `deleted_by` (FK `users`, `nullOnDelete`) is new. |
| `li_case_audit_logs.case_id` | FK `CASCADE` → **`RESTRICT`**: a case with history cannot be removed from the table |
| `li_opponent_trademarks.case_id` | FK `CASCADE` → **`SET NULL`**: the opponent trademark stays, without the case |

The other foreign keys to `li_cases` (notes, hearings, documents, links: CASCADE; `sec_tickets`: SET NULL) are unchanged.
They only fire on a hard delete, which the application no longer does. `down()` restores both FKs and drops
`deleted_by`. It keeps `deleted_at`, because that column existed in production before this migration.

### Code

| File | Change |
|---|---|
| `Entities/LiCases.php` | `SoftDeletes`: every `LiCases::` query skips trashed cases |
| `Services/CaseTrashService.php` (new) | `moveToTrash($id, $userId)`, `restore($id)`, `trashed()`. Each write runs in a transaction together with its audit entry, and returns `false` when the case is not in the expected state. |
| `Services/CaseAuditService.php` | `logCaseDeleted()`, `logCaseRestored()` |
| `Http/Controllers/CasesController.php` | the service is injected in the constructor; `destroyCase` calls it; new `trashed()` and `restore()`; `'restored'` badge; trashed cases are filtered out (see below) |
| `Routes/web.php` | `litigation.cases.trashed`, `litigation.cases.restore` |
| `Resources/views/cases/trashed.blade.php` (new) | trash list (AIPT ref, case no., title, deleted at, deleted by) with a Restore button |
| `Resources/views/cases/index.blade.php` | Trash button next to "Add New Case"; shows `error` messages too |

### Permissions

| Action | Permission (route middleware) |
|---|---|
| Delete | `litigation-cases-delete` |
| Trash list | `litigation-cases-list` or `litigation-cases-view` |
| Restore | `litigation-cases-delete` (same rule as clients, associates, procedures, requirements: who can delete can undo it) |

The Delete buttons in `cases/index` and `cases/edit` and the Restore button in the trash use
`@can('litigation-cases-delete')`, the same permission as their routes. The unused `litigation-case-destroy`
is no longer seeded and is removed by a migration. This branch includes the case-delete permission fix (L-21), see
`PERMISSIONS.md`.

### Trashed cases are filtered out

Every query that reads `li_cases` gets `whereNull('<table>.deleted_at')`. Queries through `LiCases::` are filtered by the
model.

| File | Where |
|---|---|
| `CasesController` | `index` list, `edit` and `update` (404 for a trashed case), `syncOpponentTrademarkToCase` and `createTrademark` (no linking to a trashed case), `sync` |
| `HearingsController` | hearings of a case, deadlines page (cases, my case ids, pending hearings) |
| `NotesController`, `DocumentsController` | notes / documents of a case |
| `LitigationController` | dashboard: my cases, deadlines, assigned cases, hearings, procedure report, hearing deadlines, cases table |
| `ReportsController` | procedure report, "procedure done" (a trashed case answers "Case not found"), recent trademarks |
| `OpponentTrademarkController` | case list of the report form |
| `RequestsController` | case lists of the request forms |
| `Routes/api.php` | trademark search, recent trademarks, cases with trademarks |

Left as they are on purpose: debug-only queries written to the log (`LitigationController` dashboard counters), and
`li_case_note` / `li_documents` `store()` (the case row they read is not used).

## Tests

`Tests/Feature/CaseSoftDeleteTest.php` covers this task only, through the real routes:

| Test | Checks |
|---|---|
| `test_delete_moves_the_case_to_the_trash_and_keeps_everything_linked_to_it` | the row stays with `deleted_at` and `deleted_by` = the user; notes, hearings, documents, links, audit logs and opponent trademarks are all kept; one `deleted` audit entry |
| `test_a_trashed_case_is_hidden_from_the_case_pages_and_shown_in_the_trash` | not on the cases list, the edit page answers 404, listed in the trash with the deleting user's name |
| `test_restore_brings_the_case_back_with_its_history` | `deleted_at` / `deleted_by` cleared, everything linked is still there, one `restored` audit entry, back on the cases list |
| `test_restore_needs_the_delete_permission` | a user with only `litigation-cases-list` gets 403 and the case stays in the trash |
| `test_deleting_a_case_that_is_already_in_the_trash_fails` | "Failed to delete case." and no second `deleted` entry |
| `test_the_database_keeps_the_history_and_the_opponent_trademarks_on_a_hard_delete` | a hard `DELETE` of a case with audit logs is refused (RESTRICT); an opponent trademark survives with `case_id` = NULL (SET NULL) |

Each test runs inside a rolled-back transaction. Never add `RefreshDatabase` here. The migration must be run first,
because schema changes cannot run inside the test transaction.

Run (Git Bash, from `D:\AIP&T`; the DB settings are read from `.env` inside the container):

```
docker compose exec -T -u www-data -e HOME=/tmp app sh -c 'export DB_HOST=mysql DB_PORT=3306 DB_DATABASE=aipt \
  DB_USERNAME="$(grep ^DB_USERNAME= .env | cut -d= -f2- | tr -d "\"\r")" \
  DB_PASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d "\"\r")"; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/CaseSoftDeleteTest.php'
```

Result: `OK (6 tests, 32 assertions)`.

`PermissionCoverageTest::test_deleting_a_case_needs_litigation_cases_delete` checked the old behaviour (the row is gone
after a delete) with `assertDatabaseMissing('li_cases', …)`. With soft delete the row stays, so that assertion has to
check `deleted_at` instead. `StateChangingRoutesTest` and `RecordPagesTest` still pass.

### Manual check in the UI

1. Pick a case, add a note, change a field and save (so it has history). Note its id from the URL.
2. Cases list → **Delete** → OK: "Case moved to trash.", the case is gone from the list, `/litigation/cases/edit/{id}`
   answers 404.
3. **Trash**: the case is listed with the deletion date and your name.
4. **Restore** → OK: "Case restored.". The case is back on the list with its notes and hearings. Its **Case Activity Log**
   still has the old entries plus "Case was moved to trash" and "Case was restored from trash".

## Deployment

1. Before running the migration on production, list the rows that will be cleared:
   `SELECT id, aiptref, deleted_at FROM li_cases WHERE deleted_at IS NOT NULL;`
2. Run the migrations: `2026_10_26_131808_add_soft_delete_to_li_cases_table` and
   `2026_10_29_120000_remove_litigation_case_destroy_permission`. The second one deletes the unused permission and resets
   the permission cache.

## Out of scope (separate tickets)

- `li_cases` is also read outside Litigation, and those queries do not skip trashed cases yet: ClientPortal, Accounting
  (`AccTransactionController`, `AccTransaction`, `acc_transactions` views), Secretary, TaskOps, TeamWatch and TradeMarks
  (`ClientsController`, `TradeMarksController`).
- There is no permanent delete from the trash. With the audit FK on RESTRICT, a case with history cannot be removed anyway.
