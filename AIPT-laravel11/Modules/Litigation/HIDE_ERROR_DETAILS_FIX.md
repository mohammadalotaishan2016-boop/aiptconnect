# Litigation — do not show exception details to users (fix)

Task: *Do not expose exception messages and debug info to users* (SCRUM-71, 2026-10-29).
Branch: `fix/litigation-hide-error-details`, created from `laravel11`. Open the PR against `laravel11`.

## Problem

Several `catch` blocks put the exception message into the answer the user sees:

```php
return redirect()->back()->with('error', 'Failed to create case: ' . $e->getMessage());
```

A database error then shows the SQL, table and column names, the database host and file paths, for example
`Failed to create case: SQLSTATE[42S22]: Column not found ... (Connection: mysql, Host: mysql, Database: aipt, SQL: ...)`.

`TutorialController::test` is a developer page that is reachable in production. It built debug data (memory usage,
step ids, execution time), and its error page showed the exception message.

## Fix

Each of these `catch` blocks now:

1. creates a reference (8 letters / digits, e.g. `Q2DWANLT`) and writes the details to the log under it. Every one of
   these logs has at least `'ref'`, `'error' => $e->getMessage()` and `'file' => $e->getFile() . ':' . $e->getLine()`;
2. answers with a fixed message that ends with the reference:
   `Failed to create case. Please try again or contact support (ref: Q2DWANLT).`

### One place for the log: `app/Traits/LogsErrors.php`

Classes use the trait `App\Traits\LogsErrors`. Its `logError()` creates the reference, writes `ref`, `error` and
`file`, adds the data that differs per place, and returns the reference for the user message:

```php
use App\Traits\LogsErrors;

class CasesController extends Controller
{
    use LogsErrors;

    // in a catch
    $ref = $this->logError($e, 'Failed to sync opponent trademark to case', [
        'opponent_trademark_id' => $opponentTrademarkId,
        'case_id' => $caseId,
    ]);
    $result = ['success' => false, 'message' => "Failed to sync opponent trademark. Please try again or contact support (ref: $ref)."];
```

`CasesController` and `TutorialController` use it. `Routes/api.php` is not a class (route closures), so its five
catches write the same three fields inline:
`$ref = strtoupper(Str::random(8)); Log::error(..., ['ref' => $ref, 'error' => ..., 'file' => ...]);`.

The trait is in `app/Traits`, so any module can use it in its own `catch` blocks.

Success / information logs (`Log::info(...)`) have no exception and no repeated fields, so they stay as they are.

The answer keeps its shape. JSON keeps the same keys (`success`, `message`), and redirects still flash `error`. Only the
text of the message changed, because the Blade pages and scripts read these keys.

| Place | Change |
|---|---|
| `CasesController::store`, trademark part | Every error, trademark validation included, shows `The case was not saved because the trademark could not be created. … (ref: …)`. The reason (e.g. `Trademark AIPTREF is required`) is only in the log |
| `CasesController::store`, any other error | `Failed to create case. … (ref: …)` |
| `CasesController::syncOpponentTrademarkToCase` | `Failed to sync opponent trademark. … (ref: …)` |
| `CasesController::createTrademark` | `Failed to create trademark. … (ref: …)` (the 422 validation answer is unchanged) |
| `Routes/api.php`, all 5 TeamWatch endpoints | `Failed to search trademarks / retrieve trademark / retrieve trademarks / retrieve summary / retrieve cases. … (ref: …)`. These catches did not log anything before; they now log the details. |
| `TutorialController::test` | `abort_unless(app()->environment(['local', 'testing']), 404)`, so the page answers 404 in production. The debug data is removed (the view never used it). The error page shows `The tutorial could not be loaded. … (ref: …)` |

### Finding the details of an error

When a user reports a reference, search the logs for it (PowerShell, from `D:\AIP&T`):

```
docker compose exec app grep -h "Q2DWANLT" storage/logs/laravel-*.log
```

The line has the reference, the exception message, the file and line (or the trace), and the context of the action
(case id, user, …).

## Tests

`Tests/Feature/HideErrorDetailsTest.php` forces a database error with `DB::beforeExecuting()`: the matching query throws
`SQLSTATE[42S02]: … secret_table in /var/www/html/secret.php` before it runs. For each answer it checks:

- no `SQLSTATE` or `secret` text;
- the message ends with `(ref: XXXXXXXX).`;
- the log received an error with the same reference, the full exception message and a `file` value ending in
  `.php:<line>`.

| Test | Checks |
|---|---|
| `test_teamwatch_api_errors_show_a_fixed_message` | the 5 TeamWatch endpoints answer 500 with only `success` and `message` |
| `test_case_store_error_shows_a_fixed_message` | case form: the flash `error` is the fixed message |
| `test_case_store_trademark_validation_error_shows_the_fixed_message` | case form with invalid trademark fields: only the fixed message with a reference; the validation message is in the log under that reference |
| `test_create_trademark_error_shows_a_fixed_message` | trademark modal: 500 with only `success` and `message` |
| `test_sync_opponent_error_shows_a_fixed_message` | linking an opponent trademark: fixed message |
| `test_tutorial_test_page_is_hidden_outside_local` | with the environment set to production, `/litigation/tutorial/test` answers 404 |

Each test runs inside a rolled-back transaction. Never add `RefreshDatabase` here.

Run (Git Bash, from `D:\AIP&T`; the DB settings are read from `.env` inside the container):

```
docker compose exec -T -u www-data -e HOME=/tmp app sh -c 'export DB_HOST=mysql DB_PORT=3306 DB_DATABASE=aipt \
  DB_USERNAME="$(grep ^DB_USERNAME= .env | cut -d= -f2- | tr -d "\"\r")" \
  DB_PASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d "\"\r")"; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/HideErrorDetailsTest.php'
```

Results:

| Code | Result |
|---|---|
| Only the first `api.php` catch changed | `Tests: 6, Failures: 1`: `trademarks/1: SQL error shown to the user` |
| All places changed | `OK (6 tests, 66 assertions)` |

`CaseSoftDeleteTest`, `CaseDeletePermissionTest`, `TeamWatchApiSortTest`, `ClientEmailValidationTest`,
`PermissionCoverageTest`, `RecordPagesTest`, `StateChangingRoutesTest` and `DocumentUploadTest` still pass.

### Manual check

1. Without a database error nothing changes: create a case, a trademark from the modal, and call the API.
2. With a real error, the user sees the fixed message with `(ref: …)`, and the log has a line with that reference.

## Notes

- **Production must run with `APP_DEBUG=false`.** Errors that no `catch` handles are shown by Laravel's handler: with
  `APP_DEBUG=true` that page includes the SQL, the code and the server variables.
- Locally `APP_ENV=testing`, so `/litigation/tutorial/test` still opens on a developer machine.
- Out of scope: `TutorialController::exportProgress()` is declared `: Response` but returns a `JsonResponse` in its
  `catch`, so an export error ends in a `TypeError` (500).
