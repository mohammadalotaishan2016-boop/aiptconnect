# Litigation — stored XSS in requirements (fix)

Task: *Stored XSS in requirements show view (unescaped HTML inside JS template literal)* (2026-10-21).

## Problem

Requirements are written in Summernote and saved as HTML in `li_requirments.Requirements`, unchanged.

- **Show page** (`requirments/show.blade.php`, also used by `result`) printed the HTML raw inside a JavaScript
  template literal:

  ```js
  const data = `{!! $requirments->Requirements !!}`;
  document.getElementById('content').innerHTML = data;
  ```

  A backtick ends the string, `${…}` runs as code, and `</script>` closes the script block for the HTML parser, so
  `</script><script>alert(1)</script>` ran for every viewer. A backtick typed by accident also broke the page.
- **Edit page** (`requirments/edit.blade.php`) printed it raw inside `<textarea>`: `</textarea><script>…` broke out,
  and Summernote loads the textarea as HTML, so `<img onerror>` ran when the editor opened.
- Even inside a safe string, `innerHTML` runs `<img onerror=…>` and `javascript:` links: the HTML itself has to be
  cleaned.
- `requirments/test.blade.php` had the same template literal (the view is not used by any controller or route).

Who could do it: any user with `litigation-requirements-create` / `-edit`; every viewer of the show / result / edit
page was hit.

## Fix

| File | Change |
|---|---|
| `app/Support/HtmlSanitizer.php` (new) | `HtmlSanitizer::clean($html)`: HTMLPurifier with the default whitelist (bold, lists, tables, colours, links…), schemes http / https / mailto / tel / data (Summernote pastes images as base64), `target="_blank"` allowed. Drops `<script>`, `on*` attributes, `javascript:` links. Shared, for any module. |
| `composer.json` / `composer.lock` | **unchanged.** HTMLPurifier (`ezyang/htmlpurifier`, v4.19) is already installed as a dependency of `phpoffice/phpspreadsheet`, so nothing is added (decision 2026-10-22: a first version required it directly; it was taken out to keep the PR to the fix). If phpspreadsheet ever stops pulling it in, `composer require ezyang/htmlpurifier` is needed. |
| `RequirmentsController` `store`, `update` | `'Requirements' => HtmlSanitizer::clean($request->Requirements)` — saved clean. |
| `requirments/show.blade.php` | `const data = @json(HtmlSanitizer::clean($requirments->Requirements));` |
| `requirments/edit.blade.php` | `<textarea …>{{ HtmlSanitizer::clean($requirments->Requirements) }}</textarea>` |
| `requirments/test.blade.php` | same `@json(...clean...)` line as the show page (kept, fixed instead of deleted). |

- **`@json`** compiles to `json_encode($x, 15)` (`JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT`): every
  `<` becomes `<`, so the HTML parser never sees `</script>`, and the value is a `"…"` string in which a backtick
  or `${…}` is plain text. JavaScript turns `<` back into `<`: the content is unchanged.
- **Cleaning on display as well as on save** protects rows saved before the fix without touching the data.
- HTMLPurifier normalises some markup, e.g. `color: red` is saved as `color:#FF0000`. Its definition cache goes to
  `storage/framework/cache/{HTML,CSS,URI}` (ignored by git; the folder must be writable).

Example (real output):

```
before:  <b>Hi</b> <img src="x" onerror="alert(2)"> <script>alert(1)</script> <a href="javascript:alert(3)">click</a>
cleaned: <b>Hi</b> <img src="x" alt="x" />  <a>click</a>
```

## Tests

`Tests/Feature/RequirementXssTest.php` — rolled-back transaction (all tables InnoDB).

| Test | Checks |
|---|---|
| `test_saving_cleans_the_html` | store and update with `` ` ``, `</script><script>`, `<img onerror>`, `${…}`, `javascript:`, `</textarea>` → saved without them, `<b>bold</b>` kept |
| `test_show_and_result_pages_are_safe_also_for_rows_saved_before_the_fix` | a raw malicious row (as saved before the fix) → show and result pages: no `alert(…)`, `onerror`, `javascript:`; content is a JSON string (`<b>bold…`); no template literal |
| `test_edit_page_textarea_holds_clean_escaped_html` | the textarea is not broken and holds cleaned, escaped HTML |
| `test_formatting_is_kept` | bold, italic, underline, lists, table, colour, link with `target="_blank"`, pasted base64 image |

Result on `aipt` (2026-10-21): **`OK (4 tests, 50 assertions)`**; `RecordPagesTest`, `PermissionCoverageTest`,
`StateChangingRoutesTest` still green. Run it by file name only (see `SQL_INJECTION_FIX.md`).

## Manual check in the UI

1. New requirement → Summernote **Code View** (`</>`) → paste
   `` `</script><script>alert(1)</script><img src=x onerror="alert(2)"><b>bold</b> `` → save.
2. Show page: no alert; **bold** is bold. Edit page: no alert; the editor works.
3. A normal requirement with a table, a list, colours and a pasted image keeps its formatting; **Download PDF** works.

Before release, run `HtmlSanitizer::clean()` over a few real production requirements to confirm nothing visible is lost.

## Out of scope

The same raw template literal exists outside Litigation: `resources/views/requirments/show.blade.php` line 368
(TradeMarks requirements, live legacy view) and `resources/views/pdf/qatar.blade.php` line 111. `HtmlSanitizer` is
ready for them.
