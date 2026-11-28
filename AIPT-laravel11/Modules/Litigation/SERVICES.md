# Litigation — trademark creation in one service

Ticket: *SCRUM-58 Consolidate trademark creation into a single service; remove dead code*.
Branch: `refactor/litigation-trademark-service-l12`. Open the PR against `laravel11`.

## Problem

`CasesController` had three copies of the code that creates a trademark from a case, so a bug fix had to be applied three
times:

| Copy | Used by | Lines on `laravel11` |
|---|---|---|
| `storeTrademarkFromRequest` | `store()`, when a case is added with a trademark | 252 |
| `createTrademarkFromRequest` | nothing: dead code | 234 |
| `createTrademark` | the AJAX trademark modal | 320 |

## Change

| File | Change |
|---|---|
| `Services/LitigationTrademarkService.php` | one implementation: client sync, id mapping, trademark insert, logo, opponent trademark, `li_cases_ids` link |
| `Http/Requests/CaseTrademarkRequest.php` (new) | the validation rules, and the field and file names of both flows |
| `Http/Controllers/CasesController.php` | the three copies are removed (1770 → about 940 lines); `store()` and `createTrademark()` call the service |
| `Tests/Feature/CaseTrademarkCreationTest.php` | 2 outdated tests corrected, 6 tests added |

`CasesController::show`, `edit`, `update` and the rest of `store()` are unchanged. They still use `DB::` directly: the ticket
only covers trademark creation.

### How the flows reach the code

```
store()  (case form, trademark_ field names)        createTrademark()  (AJAX modal)
  |  CaseTrademarkRequest::rulesFor($request,          |  CaseTrademarkRequest (FormRequest)
  |    'trademark_') inside store()'s transaction      |
  v                                                    v
LitigationTrademarkService::storeForCase()          LitigationTrademarkService::createTrademark()
  no transaction of its own: an exception             own transaction and try/catch: returns
  rolls the whole case back in store()                success, or status + message
  |                                                    |
  +----------------> private create(..., $fromCaseForm) <+
```

`CaseTrademarkRequest::fields()` gives the service the same field names from both flows. The case form sends them with a
`trademark_` prefix (`trademark_existing_client_id`), the modal without it (`existing_client_id`).

The service does not call `auth()` or `request()`: the controller passes `auth()->user()`, the fields and the uploaded
files. `insertCaseLink()` moved to the service as well, and `sync()` calls it there.

### Differences kept on purpose

The acceptance criterion is "existing behaviour unchanged", so the two flows keep their differences:

| | Case form | AJAX modal |
|---|---|---|
| Existing opponent trademark | sets `related_trademark_id`, `case_id`, `updated_at` | sets `related_trademark_id` only |
| `updated_at` on a new opponent trademark and on `li_cases_ids` | set | not set |
| Client logo (`new_client_logo`) | not read | stored |
| Case | always known | `case_id`; without it the trademark is created unlinked, with a warning in the log |
| Invalid trademark data | case rolled back, redirect with a flash `error` | JSON 422 `{success, message, errors}` |
| Unknown client | case rolled back, redirect with a flash `error` | JSON 400 `Selected client not found` |

`private create()` takes `bool $fromCaseForm` for the first two rows. The client logo depends on what
`CaseTrademarkRequest::uploads()` returns.

The case form validates inside `store()`, not through the FormRequest. A FormRequest there would answer with field errors
instead of the flash `error`.

### What does change

Nothing a user sees. For a reviewer:

- **Log text.** The two copies logged different messages for the same step, and the service keeps one set.
- **Modal validation** runs before the transaction starts instead of inside it. The 422 answer is the same.
- **Modal 400 answers** now call `DB::rollBack()`. Before, they returned with the transaction open until the request ended.
- **Case form, unknown client:** the exception message in the log is `Selected client not found` instead of
  `Failed to resolve client ID`.

## Next step: `CaseService.php`

`Services/CaseService.php` comes from an earlier attempt on this branch and stays in the repo, but nothing calls it yet: the
merge of `laravel11` brought back the controller that holds its own database code. Before the controller can use it, the file
needs two updates:
- the changes `laravel11` made to the controller since (error refs, unique AIPT ref, link search);
- the new `LitigationTrademarkService` methods, because it still calls the old ones.

Moving the rest of the controller's logic into it is a separate step after this ticket.

## Tests — `Tests/Feature/CaseTrademarkCreationTest.php`

| Group | Tests |
|---|---|
| Case form | existing client (approval, logo, country and client mapping, `client_id` of the case, link), new opponent, existing opponent, invalid trademark rolls the case back, unknown client rolls the case back, client logo not read |
| AJAX modal | linked by `case_id`, not linked by AIPT ref, no case, 422, unknown client 400, existing opponent keeps its `case_id`, new client with new opponent, permission checked before validation |
| One implementation | `store()` and `createTrademark()` each call the service (mocked), the old methods no longer exist on the controller |

How the tests work:
- Each test runs in a rolled-back transaction, and logos moved into `public/` are deleted in `tearDown`.
- This file does not extend `LitigationTestCase`, so it does not check the database name. Point it at a test database.

CI runs it with the Litigation suite. Locally, on a database built like CI's (`database/schema/mysql-schema.sql` plus the
migrations listed in `.github/workflows/litigation-tests.yml`):

```
docker compose exec -T -u www-data -e HOME=/tmp app sh -c 'export DB_HOST=mysql DB_PORT=3306 DB_DATABASE=<test db> \
  DB_USERNAME="$(grep ^DB_USERNAME= .env | cut -d= -f2- | tr -d "\"\r")" \
  DB_PASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d "\"\r")"; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/CaseTrademarkCreationTest.php'
```

Do not run the whole `Tests` folder: `OpponentTrademarkTest` and `LiOpponentTrademarkModelTest` use `RefreshDatabase`.

Result: **`OK (17 tests, 87 assertions)`**.

The 14 tests that check behaviour were also run on the original controller from before this change, and they pass there too:
`OK (14 tests, 77 assertions)`. The other 3 check the new structure (the service is called, the old methods are gone), so they
only apply after the change.

Also passing on the refactored code: `CasesTest`, `CaseLinkUniqueTest`, `LinkedTicketsTest`, `LinkSearchTest`,
`CaseAiptrefUniqueTest`, `ClientEmailValidationTest`, `HideErrorDetailsTest`, `PermissionCoverageTest`,
`StateChangingRoutesTest`.

## Manual check

1. **Add Case** with an outside trademark and an existing client: the case, the trademark and the link are created.
2. The same with a new opponent trademark, and with an existing one.
3. **Add Case** with an outside trademark and a non-image file as the trademark logo: "The case was not saved because the
   trademark could not be created" appears and no case is saved.
4. On a case's edit page, open the trademark modal and save: "Trademark created successfully and linked to case".
5. In the modal, choose a non-image file as the logo: "Validation failed" appears and nothing is saved. An empty required
   field is stopped earlier by the page's JavaScript and never reaches the server.

These steps have not been run in a browser yet.

## Deployment

No migration, seeder or new permission. If production uses an optimized Composer classmap, run `composer dump-autoload` for
the new `CaseTrademarkRequest` class.

## Known issues, not changed here

- `syncOpponentTrademarkToCase(..., Request $request = null)`: Laravel does not inject a parameter that has a default value, so
  `$request` is always `null`. `related_trademark_id` from the body is ignored, and the action answers 200 with the array as
  JSON, also on failure.
- Opponent and client logos are moved to relative paths (`public/OpponentImages`, `public/clientimages`), so the folder depends
  on the working directory (assumed: `public/public/…` in web requests).
