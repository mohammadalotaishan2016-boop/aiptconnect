# Litigation — document upload without a file (fix)

Task: *Document upload without a file crashes (undefined $fileName)* (SCRUM-45, 2026-10-29).
Branch: `fix/litigation-document-upload-required`, created from `laravel11`. Open the PR against `laravel11`.

## Problem

`DocumentsController::store` (Add Document on a case) validated the request and set `$fileName` only inside
`if ($request->hasFile('attach'))`:

```php
if ($request->hasFile('attach')) {
    $request->validate([...]);
    $fileName = ...;
    $request->attach->move(...);
}
DB::table('li_documents')->insert([... 'file_path' => $fileName, ...]);
```

A request without a file skipped the validation and reached the insert with `$fileName` undefined, so it ended in a
500 page: `ErrorException: Undefined variable $fileName`. The file input has the HTML `required` attribute, so a normal
browser blocks the form. A request sent without the browser check (the attribute removed, an API client, an older
browser) still crashed.

## Fix

The validation is the first statement of `store()` and always runs. The `if` is removed.

```php
// validate first: a document without a file is refused before anything else runs
$request->validate([
    'comment' => 'required|max:250',
    'attach' => 'required|mimes:pdf,xlsx,csv,docx,doc',
]);

$fileName = uniqid().'_'.$request->id.'_'.auth()->user()->id.'.'.$request->attach->extension();
$filePath = $request->attach->move(public_path('/Public/Li_files'), $fileName);
```

The rules are unchanged. `attach` was already `required`, and the rule now applies to every request. Without a file,
the user is sent back to the form with "The attach field is required." The Add Document page already lists validation
errors, so no view changed.

Existing documents without a file (`file_path` NULL, older data) are still listed as "no attachment".

## Tests

`Tests/Feature/DocumentUploadTest.php` covers this task only, through the real route `POST /litigation/documents/store`:

| Test | Checks |
|---|---|
| `test_upload_without_a_file_shows_a_validation_error` | back to the form with an error on `attach`; no `li_documents` row |
| `test_upload_with_a_file_saves_the_document` | a PDF is saved: redirect to the case's documents list, the row has the comment as its name, the file exists in `public/Public/Li_files` |

Each test runs inside a rolled-back transaction, and the uploaded file is deleted afterwards. Never add `RefreshDatabase`
here.

Run (Git Bash, from `D:\AIP&T`; the DB settings are read from `.env` inside the container):

```
docker compose exec -T -u www-data -e HOME=/tmp app sh -c 'export DB_HOST=mysql DB_PORT=3306 DB_DATABASE=aipt \
  DB_USERNAME="$(grep ^DB_USERNAME= .env | cut -d= -f2- | tr -d "\"\r")" \
  DB_PASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d "\"\r")"; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/DocumentUploadTest.php'
```

Results:

| Code | Result |
|---|---|
| Before the fix | 1 failure: `Expected response status code [201, 301, 302, …] but received 500` — `Undefined variable $fileName` |
| After the fix | `OK (2 tests, 11 assertions)` |

### Manual check in the UI

1. Open a case → **Add Document**, type a comment and choose no file.
2. Remove the browser check: F12 → select the file input → delete its `required` attribute.
3. **Save**: the page shows "The attach field is required." and no document is added. Before the fix this was a 500 page.
4. Upload a PDF: the document is added to the list and **Show** opens it.

## Out of scope

- The comment field allows 500 characters in the form (`maxlength="500"`), but the server accepts 250.
- The case id sent with the form (`id`) is not validated.
