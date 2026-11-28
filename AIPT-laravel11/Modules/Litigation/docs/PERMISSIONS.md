# Litigation — permission coverage

Task: *Add missing permission middleware to unprotected Litigation actions* (2026-10-19).

## Problem

Each controller declares its permissions in the constructor with `->middleware('permission:…', ['only' => [...]])`.
An action that is not in any `only` list is protected only by `auth`, so **any logged-in user** (any department, any
role) can call it by its URL, even when the sidebar hides the link.

## What changed

| Controller | Action | Route | Permission |
|---|---|---|---|
| CasesController | `destroyCase` (the delete button used by the UI) | `DELETE /litigation/cases/{id}` | `litigation-cases-delete` |
| CasesController | `createTrademark` | `POST /litigation/cases/create-trademark` | `litigation-cases-create` |
| CasesController | `syncOpponentTrademarkToCase` | `POST /litigation/cases/sync-opponent-trademark/{caseId}/{opponentTrademarkId}` | `litigation-cases-edit` |
| RequestsController | `storeMessage`, `linkTicket` | `POST /litigation/requests/show/{id}/messages`, `/link` | `litigation-requests-edit` |
| ReportsController | `procedureDone` (the line was commented out) | `POST /litigation/reports/procedure_done/{id}` (GET until 2026-10-20) | `litigation-reports-procedure-done` **(new)** |
| ReportsController | `statistics` | `GET /litigation/reports/statistics` | `litigation-dashboard-view` |
| OpponentTrademarkController | `storeHistory` | `POST /litigation/opponent-trademarks/{id}/histories` | `litigation-opponent-trademarks-edit` |
| OpponentTrademarkController | `reportSelect`, `reportResult` | `GET /litigation/reports/opponent-trademarks/select`, `/report` | `litigation-opponent-trademarks-list\|view` |
| RequirmentsController | `approve`, `disapprove` | `POST /litigation/requirments/approve/{id}`, `/disapprove/{id}` | `litigation-requirements-approve` **(new)** |

`statistics` and `approve` / `disapprove` were not in the ticket list; they are covered because of acceptance criterion 1
("every public action").

### New permissions (`database/seeders/LitigationPermissionsSeeder.php`)

| Permission | Given to |
|---|---|
| `litigation-reports-procedure-done` | admin, litigation-manager, litigation-attorney (they use the Done button) |
| `litigation-requirements-approve` | admin, litigation-manager |

The seeder does **not** give them to `Super Admin` / `SuperAdmin`; give them by hand (see Deploy).

### Open actions (documented, no middleware)

- `LitigationController` create / store / show / edit / update / destroy and `ReportsController` index / create / store /
  show / edit / update / destroy: empty module scaffold, **not routed**, so unreachable. A comment above them says so.
- `TutorialController`: the ticket asked to confirm. All 8 actions were already covered by `litigation-tutorial-*`.

After the change every public action of the 14 Litigation controllers is either protected or one of the unrouted
scaffold actions above (checked by parsing every constructor and route).

## Tests

`Tests/Feature/PermissionCoverageTest.php`

| Test | Checks |
|---|---|
| `test_actions_need_their_permission` | a user with no permissions gets **403** on all 12 routes above |
| `test_deleting_a_case_needs_litigation_cases_delete` | `DELETE /litigation/cases/{id}`: 403 and the case stays without `litigation-cases-delete`; with it the case is deleted |

- Runs inside a database transaction that is rolled back (all touched tables are InnoDB). Request bodies are empty on
  purpose: `li_requests`, `li_request_messages`, `li_request_links` are MyISAM (no rollback), so without the fix the
  validation stops those requests before they write anything.
- Result on the local database: **before** the change both tests failed (the 12 routes answered 200 / 302 / 422, none
  403); **after** it: `OK (2 tests, 5 assertions)`. Row counts of the touched tables were the same before and after.
- An admin (user 1) still reaches the protected pages: cases list, statistics, opponent reports (200) and Done (302).

Run it **by file name only** (from the folder that contains `docker-compose.yml`; database user / password as in `.env`):

```bash
docker compose exec -T -u www-data -e DB_HOST=mysql -e DB_PORT=3306 -e DB_DATABASE=aipt \
  -e DB_USERNAME=<user> -e DB_PASSWORD=<password> \
  app vendor/bin/phpunit --testdox Modules/Litigation/Tests/Feature/PermissionCoverageTest.php
```

> **Never run the whole `Modules/Litigation/Tests` folder**: `Feature/OpponentTrademarkTest.php` and
> `Unit/LiOpponentTrademarkModelTest.php` use `RefreshDatabase` and reset the database.

### Manual check in the UI

1. As admin, create a user with role **Employee** (no Litigation permissions) and log in with it in a private window.
2. Open `/litigation/reports/statistics` → **403** (before the change the page opened).
3. As admin, set *Procedure* + *Next procedure date* on a case; as the Employee user send
   `POST /litigation/reports/procedure_done/{caseId}` → **403** and the next procedure stays. (Since 2026-10-20 the
   route is POST only: typing the URL in the address bar is a GET → **405**.)
4. As admin: delete a case, press *Done* in *Next Procedure Report*, approve a requirement, open *Dashboard Analytics*
   → all still work.

## Deploy

1. `php artisan db:seed --class="Database\Seeders\LitigationPermissionsSeeder"`
2. Give `litigation-reports-procedure-done` and `litigation-requirements-approve` to the other roles that need them
   (at least `Super Admin` / `SuperAdmin`).
3. `php artisan permission:cache-reset`

Without steps 1–3, attorneys get 403 on the *Done* button.

## Case delete: one permission for the button and the route (2026-10-22)

Task: *Case delete permission names are inconsistent (UI, route and seeders disagree).*

**Problem.** The Delete button on the cases list (`cases/index.blade.php` line 728) and on the case edit page
(`cases/edit.blade.php` line 624) was shown with `@can('litigation-case-destroy')`. That name was only created by
`OpponentTrademarkPermissionSeeder` and given to no role, while the route that deletes (`destroyCase`) checks
`litigation-cases-delete` (above; `LitigationPermissionsSeeder` gives it to the `admin` and `litigation-manager` roles,
and not to `Super Admin` / `SuperAdmin` unless another seeder synced all permissions). So nobody saw the button, admins
included; a user with only the old name would have seen it and got a 403. (When the task was written `destroyCase` had
no middleware at all; that part was already fixed above.)

**Fix.**

| File | Change |
|---|---|
| `Resources/views/cases/index.blade.php` (728), `cases/edit.blade.php` (624) | `@can('litigation-case-destroy')` → `@can('litigation-cases-delete')` |
| `Database/Seeders/OpponentTrademarkPermissionSeeder.php` | `litigation-case-destroy` removed from its list, so it is not created again |
| `Database/Migrations/2026_10_29_120000_remove_litigation_case_destroy_permission.php` | deletes `litigation-case-destroy` with its `role_has_permissions` / `model_has_permissions` rows and resets the permission cache |

`litigation-cases-delete` was kept (not the old name): it already protects the route, follows the module naming
(`litigation-cases-list|create|edit|delete`), and is already given to the roles; the old name was given to none, so
switching to it would have left nobody able to delete. Where the seeder already created `litigation-case-destroy`, the
row would stay on the permissions screen and do nothing when granted, so the migration removes it.

**Deploy.** `php artisan migrate --path=Modules/Litigation/Database/Migrations/2026_10_29_120000_remove_litigation_case_destroy_permission.php`
(it also resets the permission cache).

**Test** `Tests/Feature/CaseDeletePermissionTest.php` (rolled-back transaction):

| Test | Checks |
|---|---|
| `test_with_litigation_cases_delete_the_button_shows_and_the_case_is_deleted` | the Delete form is on the list and the edit page; `DELETE` moves the case to the trash (`deleted_at` set, see `CASE_SOFT_DELETE_FIX.md`) |
| `test_without_it_the_button_is_hidden_and_the_route_says_403` | with only the old name: no Delete form on either page; `DELETE` → 403, the case stays |
| `test_the_old_permission_name_is_absent_from_source_and_seeder` | no Litigation PHP / Blade file mentions `litigation-case-destroy` (apart from the removal migration); with the row deleted first, running the seeder leaves 0 rows |

Result on `aipt` (2026-10-29, on `fix/litigation-case-soft-delete`): **`OK (3 tests, 14 assertions)`**;
`CaseSoftDeleteTest`, `PermissionCoverageTest`, `RecordPagesTest` and `StateChangingRoutesTest` still green.

The seeder test fails with the seeder from before the fix (`Failed asserting that 1 is identical to 0`). The earlier
version of the test (count before = count after) passed there, because `firstOrCreate` does not add a second row.

**Manual check.** Log in as Admin / litigation-manager → the cases list and the case edit page show **Delete**
(before: hidden for everyone) → delete a test case. A user without `litigation-cases-delete` sees no Delete button.

## Out of scope (separate tickets)

- `CasesController::destroy` (`DELETE /litigation/cases/delete/{id}`, not used by the UI), which deleted from
  `li_requirments`, was removed in `laravel11` together with its route.
- The cases list card view has only "View Details"; Delete is in the table view (the default).
- Hiding the *Done* / approve buttons with `@can` for users without the permission.
