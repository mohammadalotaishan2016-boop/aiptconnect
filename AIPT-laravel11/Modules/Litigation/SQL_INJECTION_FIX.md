# Litigation — SQL injection via route `{id}` (fix)

Task: *SQL injection via route {id} in Clients, Associates, Procedures and Methode controllers* (2026-10-19).

## Problem

The route parameter `$id` was written straight into raw SQL strings:

```php
$client = DB::select("SELECT * FROM li_clients where li_clients.id = $id ;");
```

Whatever is in the URL became part of the SQL command, so any user with list / edit permission could run their own
SQL, for example `/litigation/clients/edit/0 UNION SELECT 1,username,email,… FROM users` showed data of other tables,
and `/litigation/clients/edit/abc` answered with a database error (500).

## Where (8 places)

| Controller | Action | Line (before) | Page |
|---|---|---|---|
| ClientsController | `show`, `edit`, `update` | 132, 148, 166 | client details / edit / save (in `update` the result was not even used) |
| AssociatesController | `show`, `edit`, `update` | 125, 141, 159 | associate details / edit / save |
| ProceduresController | `edit` | 125 | procedure edit |
| MethodeController | `edit` | 127 | status edit |

A scan of the whole module (controllers, services, routes, views; SQL strings split over several lines included)
found exactly these 8 and nothing else.

## Fix

Only the 4 controllers changed. **No view and no route changed**: the views still read `$client[0]`, `$associate[0]`,
`$procedures[0]`, `$methode[0]`.

Each of the 8 actions keeps its raw SQL, but the id is now a **bound parameter**: a `?` in the SQL text and the value in
the second argument of `DB::select`. It runs inside a `try/catch`, and every problem is logged (no exception is thrown
by our code):

```php
// the id is a bound parameter (?), never part of the SQL text (no SQL injection)
try {
    $client = DB::select("SELECT * FROM li_clients where li_clients.id = ? ;", [$id]);
} catch (\Exception $e) {
    Log::error('Litigation client edit failed', ['id' => $id, 'error' => $e->getMessage()]);
    return redirect()->route('litigation.clients.index')->with('error', 'Could not load the client.');
}
if (! ctype_digit((string) $id) || empty($client)) {
    Log::warning('Litigation client edit: not found', ['id' => $id, 'user' => auth()->id()]);
    abort(404);
}
```

- `DB::select` returns the same array as before, so the views still read `$client[0]`.
- `update` (clients, associates) does this lookup **before** the form validation, so a wrong id is a 404 at once.
- Procedures and statuses keep the columns the old SQL selected (`id, procedure_name` / `id, _methode_name, color`), so
  their edit pages look exactly as before.
- **One style (review):** the writes of these controllers that used the query builder (`DB::table(...)->update()` in the
  4 `update` actions, `->insert()` in `ProceduresController::store`) are raw SQL with `?` too (`DB::update` /
  `DB::insert`). The Eloquent actions (`index`, `trashed`, `store`, `destroy`, `restore`, `forceDestroy`) were not
  touched: they use the models for soft delete.
- **Review, `AssociatesController::update` validation:** the country is checked in `li_countries` (was `pt_countries`,
  the patent countries) and the name is unique in `li_associates` ignoring the associate itself (was `associates`, the
  trademark associates), so saving without renaming works.

| Case | Before | After |
|---|---|---|
| valid id | page works | page works |
| `abc`, `1 UNION SELECT …`, `1abc` | database error (500) or data from other tables | log (warning) → **404** |
| id that does not exist (`999999999`) | 500 (the view read `[0]` of an empty array) | log (warning) → **404** |
| database error | 500 | caught → log (error) → back to the list with an error message |
| `update` with `1 OR 1=1` | could update every row | 404, no UPDATE runs |

### Proof (real SQL sent to the database)

```
SELECT * FROM li_clients where li_clients.id = ? ;                       bindings=["1 UNION SELECT …"]
SELECT li_clients.id FROM li_clients where li_clients.id = ? ;           bindings=["1 OR 1=1"]
SELECT li_procedures.id , li_procedures.procedure_name
FROM li_procedures where li_procedures.id = ? ;                          bindings=["1 UNION SELECT …"]
```

The SQL text never contains the input; it only travels in `bindings`.

### Whole module after the fix

- Raw SQL that interpolates or concatenates a variable: **0** (was 8).
- Raw SQL with a variable at all: 2, both in `Services/ClientSyncService.php` (lines 33, 76), `whereRaw('… = LOWER(?)',
  [$value])` — bound, safe.

## Tests

`Tests/Feature/RecordPagesTest.php`

| Test | Checks |
|---|---|
| `test_non_numeric_ids_give_404` | `abc` and `1 UNION SELECT 1` on the 8 actions → 404 |
| `test_missing_records_give_404` | an id that does not exist → 404 on the 6 pages |
| `test_the_id_is_sent_as_a_bound_parameter` | the 8 lookups send `.id = ?` with the input in the bindings, never in the SQL |
| `test_client_pages_still_work` | client show / edit / update |
| `test_procedure_and_status_pages_still_work` | procedure and status edit / update |
| `test_associate_pages_still_work` | associate show / edit / update; a country that is only in `li_countries` is accepted; saving with the same name works |

- Runs inside a database transaction that is rolled back. `li_associates` is **MyISAM** (no rollback): the test only
  reads an existing associate and writes its old values back after the update.
- Result on the local database: before the fix the 404 tests failed (500 / 302); after it
  **`OK (6 tests, 59 assertions)`**. Row counts and an MD5 of all `li_associates` rows were identical before and after.
- After the review changes (raw SQL everywhere, associate validation): **`OK (6 tests, 64 assertions)`**; no test row
  left in `li_countries`, the associate used by the test has its old values.

Run it **by file name only** (from the folder that contains `docker-compose.yml`; database user / password as in `.env`):

```bash
docker compose exec -T -u www-data -e DB_HOST=mysql -e DB_PORT=3306 -e DB_DATABASE=aipt \
  -e DB_USERNAME=<user> -e DB_PASSWORD=<password> \
  app vendor/bin/phpunit --testdox Modules/Litigation/Tests/Feature/RecordPagesTest.php
```

> **Never run the whole `Modules/Litigation/Tests` folder**: `Feature/OpponentTrademarkTest.php` and
> `Unit/LiOpponentTrademarkModelTest.php` use `RefreshDatabase` and reset the database.

### Manual check in the UI

1. `/litigation/clients/edit/abc` → 404 (before: database error page with `Unknown column 'abc'`).
2. `/litigation/clients/edit/999999999` → 404.
3. Open a client from *Show Clients*, edit, save → works. Same for an associate, a procedure and a status.
4. `storage/logs/laravel-<date>.log` has a line like
   `WARNING: Litigation client edit: not found {"id":"abc","user":1}`.

## Out of scope (separate tickets)

- The `TypeClient` model has no `$table`, so it reads `type_clients` (trademark client types) instead of
  `li_client_types`: the client list (`index` / `trashed`, `clientType` relation) shows the type name from the wrong table.
- `Routes/api.php` lines 84 and 294 sort by `$request->get('order_by')` without a whitelist. Not an SQL injection
  (Laravel quotes the column name and rejects any direction other than asc / desc), but an unknown column gives a 500;
  a list of allowed columns is better.
