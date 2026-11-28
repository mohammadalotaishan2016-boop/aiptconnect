# Litigation — ClientSyncService: correct country, safe email (fix)

Task: *ClientSyncService: wrong country mapping and risky email fallback* (2026-10-28).
Branch: `fix/litigation-client-sync`, created from `laravel11`. Open the PR against `laravel11`.

## Background

A trademark created from the litigation screens (case form, create-trademark modal) needs its client in both
client tables. `ClientSyncService::syncClient()` takes care of that. Client and country ids differ between the two
sides, so countries are mapped by name:

| | Trademarks side | Litigation side |
|---|---|---|
| Clients | `clients` | `li_clients` |
| Countries | `countries` | `li_countries` |

- `mapCountryId()`: `li_countries` id → `countries` id.
- `mapCountryIdToLi()`: `countries` id → `li_countries` id.

Every caller (`CasesController`) sends an `li_countries` id, because the litigation forms list `li_countries`.

`syncClient()` has three branches:

| Branch | Client exists in | Creates |
|---|---|---|
| A | `clients` only | the `li_clients` row |
| B | `li_clients` only | the `clients` row |
| C | neither | both rows |

## Problems

1. **Wrong country (branch A).** The `li_countries` id from the form went to `mapCountryIdToLi()`, which expects a
   `countries` id. The new `li_clients` row got the country whose `countries` id happened to be equal, or NULL when that
   id does not exist. Checked on the old code: the client chose `li_countries` 75, `countries` 75 does not exist, and the
   row was saved with country NULL.
2. **Email fallback attached another client (branches A, C and the initial lookup).** When no `li_clients` row matched
   the name, a row with the same email was used, even with a different name. The trademark was then linked to the wrong
   client.
3. **`email` sent to `clients` (branch B).** `clients` has no email column and `Client` does not list it as fillable.
   Laravel dropped it silently.

There was also no validation of the new client's name, email or country in either form.

## Fix

### `Services/ClientSyncService.php`

- The country key is now **`li_country_id`**: the name says which table the id belongs to.
  - A: `li_country_id` is stored as is. Without it, the main client's country is mapped with `mapCountryIdToLi()`,
    which is the correct direction for that function.
  - B: `mapCountryId(li_country_id ?? the li_client's country)`.
  - C: `clients` gets `mapCountryId(li_country_id)`; `li_clients` gets `li_country_id` as is.
- The initial email lookup reuses an `li_clients` row only when its name matches the requested name, ignoring case and
  surrounding spaces.
- New private `freeEmail()`: a new `li_clients` row gets the email only if no other row (deleted rows included) has it.
  Otherwise the client is created without email, and a warning is logged. This replaces the four duplicated
  create-with/without-email branches.
- `email` removed from the `clients` payload (branch B).

### `Rules/ClientEmailAvailable.php` (new)

A validation rule: the email must not belong to another `li_clients` row. It checks deleted rows too, because the unique
index covers them. A row with the same name (case- and space-insensitive), or the row being edited (`$ignoreId`), may
keep its email.

The message does not name the other client, because client names are masked for users without `access-to-clients`.

### `Http/Controllers/CasesController.php`

- All `syncClient()` callers send `li_country_id` instead of `country_id`. A form value is cast to `int`, and an empty
  value becomes `null`.
- New rules in the case form (`storeTrademarkFromRequest`) and the modal (`createTrademark`):

| Field (form / modal) | Rule |
|---|---|
| `trademark_new_client_name` / `new_client_name` | `required_if` creating a new client, `string`, `max:255` |
| `trademark_new_client_email` / `new_client_email` | `email`, `max:255`, `ClientEmailAvailable(name)` |
| `trademark_new_client_country_id` / `new_client_country_id` | `integer`, `exists:li_countries,id` |

`createTrademarkFromRequest` (never called) only got the key rename.

## Tests

| File | Tests |
|---|---|
| `Tests/Unit/ClientSyncServiceTest.php` | A with `li_country_id` → that `li_countries` id; A without it → the main client's country mapped; B → the matching `countries` id; C → the right id in both tables; another client's email is not reused (new client without email, the other one untouched); the same client found by email is reused |
| `Tests/Feature/ClientEmailValidationTest.php` | rule: empty / unused email passes, same client passes, another client fails with the message, a deleted client's email fails, the edited client keeps its email; modal: a taken email → 422 with `errors.new_client_email`, nothing created |

Each test runs inside a rolled-back transaction and creates its own country, present in both tables under the same name.
Never add `RefreshDatabase` here. Do not run the whole `Tests/Unit` folder: `LiOpponentTrademarkModelTest` uses
`RefreshDatabase`.

Run (Git Bash, from `D:\AIP&T`; the DB settings are read from `.env` inside the container):

```
docker compose exec -T -u www-data -e HOME=/tmp app sh -c 'export DB_HOST=mysql DB_PORT=3306 DB_DATABASE=aipt \
  DB_USERNAME="$(grep ^DB_USERNAME= .env | cut -d= -f2- | tr -d "\"\r")" \
  DB_PASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d "\"\r")"; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Unit/ClientSyncServiceTest.php; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/ClientEmailValidationTest.php'
```

Results:

| Code | ClientSyncServiceTest | ClientEmailValidationTest |
|---|---|---|
| Before the fix | 3 failures: branch A country (NULL), branch C country (NULL, the old code reads `country_id`), another client's email reused | the rule did not exist |
| After the fix | `OK (6 tests, 13 assertions)` | `OK (6 tests, 12 assertions)` |

`PermissionCoverageTest`, `StateChangingRoutesTest` and `RecordPagesTest` still pass.

### Manual check in the UI

1. **Country.** Add Case → trademark with a **new** client and a country. The client has that country in the litigation
   clients list and in the trademark clients list.
2. **Taken email.** A new client with a different name and the email of an existing client is refused with "This email
   already belongs to another client…". Nothing is created.
3. **Invalid email** such as `abc` is refused.
4. Repeat 1 from the **Create Trademark** modal on a case's edit page.

## Out of scope

- The litigation clients screen (`ClientsController` store / update) saves the email without validation. A duplicate
  email ends in a database error (500). `ClientEmailAvailable` can be reused there:
  `new ClientEmailAvailable()` on store, `new ClientEmailAvailable(null, (int) $id)` on update.
- On Add Case, the modal's JavaScript shows only `message` ("Validation failed") and not the field errors. The edit-page
  modal shows both.
- Branch `refactor/litigation-trademark-service-l12` (L-22) moves the `syncClient()` callers into
  `LitigationTrademarkService`. Whichever is merged second must carry the `li_country_id` keys and the new rules over.
