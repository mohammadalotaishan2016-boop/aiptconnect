# Litigation — seed every permission the controllers check (fix)

Task: *SCRUM-72 Seed missing permission litigation-reports-procedure-done (and new permissions from S2/S9)* (2026-11-02).
Branch: `fix/litigation-seed-opponent-permissions`, created from `laravel11`. Open the PR against `laravel11`.

## Problem

Every Litigation action is protected by `permission:` middleware in its controller. A permission that
`php artisan db:seed` does not create, or does not give to a role, answers 403 for everyone on a freshly seeded server,
admins included.

What the code showed when the task started:

- `litigation-reports-procedure-done` was already done. The middleware is active in `ReportsController` (not commented
  out), and `LitigationPermissionsSeeder` creates the permission and gives it to admin, litigation-manager and
  litigation-attorney.
- Comparing every `permission:` name in the Litigation controllers and routes (88) with what `db:seed` creates (85)
  left **5 missing**. All five are checked by `OpponentTrademarkController`:
  `litigation-opponent-trademarks-list`, `-view`, `-create`, `-edit`, `-delete`.
- They were created only by `Database/Seeders/OpponentTrademarkPermissionSeeder.php`:
  - that seeder runs with `php artisan module:seed Litigation`, not with `php artisan db:seed`;
  - it gives them to no role.
- "S2/S9" from the ticket do not appear in the code or in the commit messages. The comparison covers every permission
  the controllers check, whichever ticket added it.

## Fix — `database/seeders/LitigationPermissionsSeeder.php`

The five names are added to `$permissions` (section *Opponent Trademarks Management*). The seeder's existing rules then
give them to the roles:

| Role | Gets |
|---|---|
| `admin` | every name in `$permissions` |
| `litigation-manager` | every name except `litigation-tutorial-test` |
| `litigation-attorney`, `litigation-assistant` | their own fixed lists, unchanged (no opponent trademark permissions) |

`OpponentTrademarkPermissionSeeder` is unchanged. Both seeders use `firstOrCreate`, so running both creates no duplicates.

## Tests — `Tests/Feature/SeededPermissionsTest.php`

| Test | Checks |
|---|---|
| `test_the_seeder_creates_every_permission_the_controllers_check` | every `permission:` name in `Http/Controllers/*.php` and `Routes/*.php` exists after the seeder runs |
| `test_admin_and_litigation_manager_get_the_checked_permissions` | `admin` has all of them; `litigation-manager` has all except `litigation-tutorial-test` |
| `test_an_admin_can_open_the_opponent_trademarks_page_after_seeding` | a user whose only role is `admin` opens `/litigation/opponent-trademarks` (200) |

How the tests work:
- They read the names from the controller and route files, so a new `permission:` check is covered without editing the
  test.
- Before running the seeder, they delete every `litigation-%` permission inside the test transaction, so the seeder has
  to create each one itself.
- The seeder runs `ALTER TABLE permissions AUTO_INCREMENT` when the table is empty. That would commit the test
  transaction, so the tests first add one placeholder permission.

The test extends `LitigationTestCase`, so it only runs against a database whose name contains `test`. CI runs it with
the Litigation suite. Locally:
1. Create a test database.
2. Load `database/schema/mysql-schema.sql` into it.
3. Run the migrations listed in `.github/workflows/litigation-tests.yml` with `--path`.
4. Run:

```
docker compose exec -T -u www-data -e HOME=/tmp app sh -c 'export DB_HOST=mysql DB_PORT=3306 DB_DATABASE=<test db> \
  DB_USERNAME="$(grep ^DB_USERNAME= .env | cut -d= -f2- | tr -d "\"\r")" \
  DB_PASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d "\"\r")"; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/SeededPermissionsTest.php'
```

Results, on a test database built like CI's:

| Seeder | Result |
|---|---|
| with the fix | `OK (3 tests, 5 assertions)` |
| before the fix (`laravel11`) | 3 failures. The first two list the 5 `litigation-opponent-trademarks-*` names; the admin gets **403** on the opponent trademarks page. |

After the runs, the test database still had 0 permissions, roles and users: everything was rolled back.

### Manual check in the UI

1. Run the seeder and reset the permission cache (see Deployment).
2. Log in as a user whose only role is `Admin` (locally `user22`) and open `/litigation/opponent-trademarks`. Before the
   fix it answers 403; after it, the page opens.

## Deployment

```
php artisan db:seed --class="Database\Seeders\LitigationPermissionsSeeder"
php artisan permission:cache-reset
```

The seeder only adds permissions and role grants, it removes nothing. It gives permissions to the roles `admin`,
`litigation-manager`, `litigation-attorney` and `litigation-assistant` only. Users whose roles are only others
(e.g. `Super Admin`, `SuperAdmin`, `super-admin`, `System Admin`) get nothing from it.
