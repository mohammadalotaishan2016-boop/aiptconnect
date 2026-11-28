# Litigation — the client type comes from li_client_types

Ticket: *TypeClient model reads main 'type_clients' table instead of li_client_types* (2026-11-17).
Branch: `fix/litigation-client-type-table`, created from `laravel11`. Open the PR against `laravel11`.

## Problem

A Litigation client has a type: `li_clients.type_clients_id` points to `li_client_types` (the form validates it with
`exists:li_client_types,id`). The model `Modules\Litigation\Entities\TypeClient` did not name its table, so Laravel used
the table of its class name: **`type_clients`**, the TradeMarks master table. Two more problems in the same model:

- `$fillable` lists `name`, but the column is `type_client_name`.
- Result: the clients list (`ClientsController::index` and `trashed`) reads the type from the wrong table. It shows
  the TradeMarks name for that id, or `Unknown` when the id is not there.

Locally both tables have the same ids and names (1 Individual, 2 Company, 3 Government, 4 Associate), so the bug is
not visible here. It shows when the two tables differ, for example on a server where they were filled separately.

## Change

| File | Change |
|---|---|
| `Modules/Litigation/Entities/TypeClient.php` | `protected $table = 'li_client_types';` and `$fillable = ['type_client_name']` |
| `Modules/Litigation/Tests/Feature/LiClientTypeTest.php` | new: the same id in both tables with different names |

No migration, no data change, no change to the controller or the views (they already read `type_client_name`).
`app/Models/TypeClient.php` (the TradeMarks model) is not changed.

## Tests — `Tests/Feature/LiClientTypeTest.php`

Each test makes a type in `li_client_types` (name "Litigation type <id>") and a row with the same id in `type_clients`
(name "Main type <id>"), then a client that uses that id.

| Test | Covers |
|---|---|
| `test_the_client_type_is_read_from_li_client_types` | `LiClient::clientType()->type_client_name` is the Litigation name |
| `test_the_clients_list_shows_the_type_chosen_on_the_form` | the clients list (`litigation.clients.index`) shows the Litigation name for that client |

Before the fix both tests fail (they read "Main type <id>"; checked 2026-11-17). After the fix both pass
(`OK (2 tests, 4 assertions)` on the test database).

The table name is lowercase on purpose: `'Li_client_types'` works on Windows but fails on the Linux production
server, where table names are case-sensitive (same gotcha as `Li_procedures` in the Litigation KB).

```
php artisan test Modules/Litigation/Tests/Feature/LiClientTypeTest.php
```

## Manual check in the UI

1. Open the clients list: `/litigation/clients/index`.
2. Pick a client of type **Company** (`SELECT id, client_name FROM li_clients WHERE type_clients_id = 2 LIMIT 3;`).
   The Type column shows **Company**.
3. Open that client's edit page: the type field shows **Company**.
4. Repeat with a **Government** client (`type_clients_id = 3`).
5. Open `/litigation/clients/trashed` after deleting a client: its type is shown the same way.

## Deployment

Code only (the model change). No migration, no data change.

## Not changed (known)

- `LiClient::clientType()` is the only relation that reads the Litigation type. Other code that reads `type_clients`
  directly (none found in Litigation) should use `li_client_types` too.
