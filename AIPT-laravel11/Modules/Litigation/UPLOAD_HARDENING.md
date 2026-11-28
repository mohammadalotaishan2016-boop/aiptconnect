# Litigation — harden file uploads (block SVG, extension from the content)

Task: *Harden file uploads: block SVG, derive extension server-side* (2026-10-21).

## Problem

Logos, case images and opponent documents are saved in folders the web server serves directly
(`public/TradeMarksLogo`, `public/OpponentImages`, `public/clientimages`, `public/Li_files_logos`, the `public` disk).

- **SVG was allowed.** An SVG is XML and can hold JavaScript: opening its link runs the script on our domain with the
  viewer's session (stored XSS). The `trademark_logo` rule listed `svg`, and Laravel's `image` rule alone (opponent
  `logo`) also accepts `svg`.
- **The extension came from the uploader's file name** (`getClientOriginalExtension()`). A real image named
  `logo.php` / `logo.html` was saved as `.php` / `.html`: Apache runs `.php` files from `public/` (the default
  `.htaccess` serves every existing file), and a browser renders `.html`.
- **Four fields had no validation at all**: `trademark_new_opponent_logo`, `new_opponent_logo`, `new_client_logo`
  (CasesController) and `img_path` (`CasesController::update`). Any file was accepted.
- Opponent `document` and history `attachment` accepted any type (`file` only).

## Fix

### 1. Two upload middlewares, put on each upload route with the names of its file fields

| Alias | Class | Allowed |
|---|---|---|
| `image.uploads:<fields>` | `app/Http/Middleware/ImageUploads.php` | `jpg, jpeg, png, gif, webp` |
| `document.uploads:<fields>` | `app/Http/Middleware/DocumentUploads.php` | `pdf, doc, docx, xls, xlsx, csv` |

Both extend `app/Http/Middleware/UploadTypeGuard.php`, which holds the check once. For every file of the named
fields (also arrays like `files[]`):

1. the extension of the **name** must be in the list, and
2. it must **match the real type read from the content** (`guessExtension()`); `jpg`/`jpeg` and `csv`/`txt` count as
   the same type (a small CSV is read as plain text).

Otherwise the request stops before the controller: back with an error on that field
(`The logo must be an image (jpg, jpeg, png, gif, webp).`; JSON: 422) and an `Upload rejected` warning in the log
(field, file name, real type, URL, user). SVG, HTML, PHP, JS… are in neither list.

Aliases in `app/Http/Kernel.php` (next to `numeric.ids`, which came with the Patent PR #95).

| Route (`Routes/web.php`) | Middleware |
|---|---|
| `POST litigation/cases/store` | `image.uploads:trademark_logo,trademark_new_opponent_logo` |
| `POST litigation/cases/create-trademark` | `image.uploads:trademark_logo,new_opponent_logo,new_client_logo` |
| `PUT litigation/cases/update/{id}` | `image.uploads:img_path` |
| `POST litigation/documents/store` | `document.uploads:attach` |
| `POST litigation/opponent-trademarks/store` | `image.uploads:logo` + `document.uploads:document` |
| `PUT litigation/opponent-trademarks/{id}` | `image.uploads:logo` + `document.uploads:document` |
| `POST litigation/opponent-trademarks/{id}/histories` | `document.uploads:attachment` |

These are all the upload points of the module (`CasesController::createTrademarkFromRequest` is never called).

> **A new upload route or file field needs its middleware with the field name.** Only the named fields are checked
> (the module group no longer carries an upload middleware, so a route that takes other files is not affected).

History of the decision: first one `safe.uploads` middleware on the whole Litigation group with one mixed list; then a
PDF could be chosen as a logo, and a module-wide "images only" rule could break a route that takes PDFs, so the user
chose two middlewares per route and field.

### 2. In the controllers

- `CasesController`: `svg` removed from the three `trademark_logo` rules (lines 317, 704, 941) and from their messages.
- The 8 logo file names take the extension from `guessExtension()`: `CasesController` lines 443, 477, 823, 855, 952,
  1089, 1182 and `OpponentTrademarkController::storeLogoToPublic` line 320. The name patterns (`trademark_{id}.png`,
  `opponent_…`) are unchanged. Behind the middlewares the name already matches the content; `guessExtension()` keeps
  the controllers safe on their own (a second lock) and is what the task asks for.

## Tests

`Tests/Feature/UploadHardeningTest.php` — real files built in a temporary folder (deleted afterwards); rejected requests
stop in the middleware, so nothing is written.

| Test | Checks |
|---|---|
| `test_upload_routes_carry_their_middleware` | the 7 routes have their middleware and field names; `safe.uploads` is used nowhere |
| `test_images_pass_the_image_middleware` | PNG, JPG, JPEG |
| `test_documents_pass_the_document_middleware` | PDF, DOCX, XLSX, CSV, a small CSV (read as text) |
| `test_a_pdf_is_not_an_image_and_an_image_is_not_a_document` | PDF in an image field, PNG in a document field → the right message |
| `test_dangerous_files_are_rejected_by_both_middlewares` | SVG, PHP (also renamed `.png` / `.pdf`), image named `.php` / `.html`, HTML (also named `.pdf`), TXT |
| `test_a_logo_and_a_document_in_the_same_request` | logo PNG + document PDF pass together; a PDF logo or a PNG document is rejected |
| `test_one_bad_file_in_a_list_rejects_the_request_and_json_gets_422` | one bad file in `files[]`; JSON request → 422 |
| `test_litigation_upload_routes_reject_wrong_files` | the real routes reject SVG / PHP / PDF-as-logo / image-as-document; case image and opponent count unchanged |

Result on `aipt` (2026-10-22): **`OK (8 tests, 1840 assertions)`** (most assertions are the "no route uses
`safe.uploads`" check over every route); `StateChangingRoutesTest`, `RecordPagesTest`, `PermissionCoverageTest` and the
Patent `RouteConstraintTest` / `ApplicantClientAssociateTest` still green; no file left in `public/` or `storage/app`.

`php artisan route:list --path=litigation -v` shows the middlewares by class name
(`App\Http\Middleware\ImageUploads:img_path`), so search it with `grep -i uploads`.

Run it **by file name only** (see `SQL_INJECTION_FIX.md`). Never run the whole `Tests` folder:
`OpponentTrademarkTest` uses `RefreshDatabase`.

## Manual check in the UI

1. Opponent trademark → new: logo `.png` + document `.pdf` → both saved. Logo `.pdf` → "must be an image". Document
   `.png` → "must be a document". Logo `.svg` → error.
2. Case → edit: case image `.svg` or `.pdf` → error; a real `.png` → saved.
3. Case documents: a real `.pdf`, `.docx`, `.xlsx`, `.csv` → saved; an `.html` or `.png` → error.
4. A text file with `<?php echo 1; ?>` renamed `logo.png` → error everywhere.
5. `storage/logs/laravel-<date>.log` has an `Upload rejected` line for every rejected file.

## Out of scope (recommended)

- Server: an `.htaccess` in the upload folders that turns PHP off (`php_flag engine off` / `RemoveHandler .php`), as a
  second layer.
- Production clean-up: look for `.svg`, `.php*`, `.htm*` files already uploaded in the logo folders and in
  `storage/app/public/opponent-trademarks`.
- Other modules (TradeMarks, legacy `app/Http/Controllers`) upload logos the same way: they can use `image.uploads` /
  `document.uploads` with their field names.
