# Litigation — move inline CSS out of the cases pages

Task: *SCRUM-103 Extract inline CSS/JS from very large Blade views* (2026-11-07). This document covers **part 1: the CSS of
the cases pages**. The JavaScript, the other pages and the split into partials come later (see [Still to do](#still-to-do)).
Branch: `refactor/litigation-extract-assets`, created from `laravel11`. Open the PR against `laravel11`.

## Problem

The cases pages carried all their CSS in an inline `<style>` block, so the files were very long and the browser could
not cache the styles:

| View | Lines before | CSS lines | Lines after |
|---|---|---|---|
| `cases/add.blade.php` | 2481 | 1170 | 1312 |
| `cases/edit.blade.php` | 2391 | 578 | 1815 |
| `cases/index.blade.php` | 1000 | 472 | 529 |
| `cases/partials/trademark-modal.blade.php` | 759 | 89 | 671 |

## How the files are loaded

The CSS is in plain files under `public/module-assets/litigation/css/`, loaded with `URL::asset()`:

```blade
<link rel="stylesheet" href="{{ URL::asset('module-assets/litigation/css/cases-add.css') }}">
```

The ticket suggests building assets with `webpack.mix.js`. Plain files were chosen because that is how the project works:
- **`asset()` everywhere:** 295 view files load their files with `asset()`, and the Litigation layout (`headerscript`) does
  the same.
- **No module build output:** no module's webpack output has ever been committed to `public/`.
- **No npm on the server:** production does not need to run npm.

The difference: the browser keeps a cached file until it expires. After a CSS change, users may need a hard refresh
(Ctrl+F5).

## Files

| File | Rules | Loaded by |
|---|---|---|
| `cases-add.css` | 130 | `cases/add` |
| `cases-edit.css` | 74 | `cases/edit` |
| `cases-index.css` | 60 | `cases/index` |
| `cases-trademark-modal.css` | 15 | `cases/partials/trademark-modal` (included by `cases/edit`) |
| `litigation-common.css` | 7 | `cases/add` and `cases/edit`, before their own file |

Each `<link>` replaces the `<style>` block **at the same place**. The order of the styles is unchanged:
- `cases/add` loads its CSS **before** `layouts.headerscript` (AdminLTE);
- `cases/edit` and `cases/index` load theirs **after** it.

### Why not one file for all pages

The pages share many class names, but most of them are styled differently on each page:

| Pages | Identical rules | Same selector, different rule |
|---|---|---|
| add / edit | 7 | 13 |
| add / index | 0 | 7 |
| edit / index | 0 | 7 |
| add / trademark-modal | 0 | 3 |

In a single file, only one version of a selector such as `.btn-modern` or `:root` would apply, and the other pages would
change. Only the 7 rules that add and edit have **identical** went to `litigation-common.css`:
- `@keyframes float`
- `.form-check-modern`
- `.form-check-input-modern:checked`
- `.checkbox-label-content`, `.checkbox-text-wrapper`, `.checkbox-title`, `.checkbox-description`

They appear once in each page, and no other rule in those pages uses those classes. The one exception is a plain
`.form-check-input-modern` rule, which `:checked` overrides by specificity, so loading them earlier changes nothing.

Unifying the different versions (one `.btn-modern` for every page) would change how pages look, so it needs a design
decision and is not part of this task.

### How the move was checked

- **Same CSS:** the rules in the new files are the same as the old `<style>` blocks, in the same order. Nothing was lost
  or added; the 7 shared rules are counted once, in `litigation-common.css`.
- **Views:** in `edit`, `index` and `trademark-modal`, the only change is the `<link>` lines. The file `add.blade.php` was
  also re-indented by the editor; ignoring whitespace, its only changes are the moved CSS, the two `<link>` lines and
  `const steps = [{`.
- **Line endings:** kept as they were (CRLF).
- **Served files:** all five files are served as `200 text/css`.

## Tests — `Tests/Feature/CasesCssFilesTest.php`

| Test | Checks |
|---|---|
| `test_the_add_page_links_its_css_instead_of_an_inline_style` | the add page links `litigation-common.css` then `cases-add.css`, and none of their rules is inline |
| `test_the_edit_page_links_its_css_and_the_trademark_modal_css` | the edit page links `litigation-common.css`, `cases-edit.css`, `cases-trademark-modal.css` in that order, none inline |
| `test_the_index_page_links_its_css_instead_of_an_inline_style` | the index page links `cases-index.css`, not inline |
| `test_every_css_file_exists_and_holds_its_rules` | each file exists and holds a rule only it has |
| `test_the_shared_rules_are_only_in_the_common_file` | `@keyframes float`, `.form-check-modern`, `.checkbox-title` are not left in `cases-add.css` / `cases-edit.css` |

The tests check that the files are linked and that their rules are no longer inline. They do not check how the pages
look; that is the manual check below.

The test extends `LitigationTestCase`, so it only runs against a database whose name contains `test`. CI runs it with
the Litigation suite. Locally, on a database built like CI's (`database/schema/mysql-schema.sql` plus the migrations listed
in `.github/workflows/litigation-tests.yml`):

```
docker compose exec -T -u www-data -e HOME=/tmp app sh -c 'export DB_HOST=mysql DB_PORT=3306 DB_DATABASE=<test db> \
  DB_USERNAME="$(grep ^DB_USERNAME= .env | cut -d= -f2- | tr -d "\"\r")" \
  DB_PASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d "\"\r")"; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/CasesCssFilesTest.php'
```

Result, on a test database built like CI's: **`OK (5 tests, 34 assertions)`**.

The views from before this change link nothing from `module-assets` and still hold the rules inline (`.wizard-container {`
twice in add, `.action-card {` in edit, `.stats-card {` in index, `.step-indicator {` in the modal), so the three page tests
fail there.

Also run, all passing: `CasesTest` (21 tests), `LinkSearchTest` (9), `CaseTrademarkCreationTest` (17).

## Manual check

Compare each page with `laravel11` (Ctrl+F5 after switching branches):
1. `/litigation/cases/add`: the wizard, the steps, the "outside trademark case" checkbox and the trademark modal.
2. `/litigation/cases/index`: the header, the statistics cards and the table.
3. `/litigation/cases/edit/{id}`: the cards, the action cards, the "outside trademark case" checkbox, and the
   **Create Trademark** modal with its step indicator.
4. F12 → Network → CSS: the files from `module-assets/litigation/css/` answer 200.

## Deployment

Deploy the new files in `public/module-assets/litigation/css/` with the views. No migration, no build step.

## Found, not changed

`cases-edit.css` (from the old inline style of the edit page) has an invalid value in `.btn-modern`:
`box-shadow: 0 4px 15px rgb/patents/dashboarda(0, 0, 0, 0.1);`. Browsers ignore it, so there is no shadow today. It was moved
as it was.

## Still to do

- **JavaScript of the cases pages.** add 541 lines, edit 940, index 102, trademark-modal 378. A few lines inside the
  scripts are Blade (`@json(route(...))`): 1 in add, 4 in edit, 2 in the modal. Those values need to reach the script
  another way.
- **Other large views** from the ticket:
  - `index.blade.php` (dashboard) and `methodes/edit`.
  - The three `print-report` views (`clients`, `documents`, `notes`), which are byte-identical.
- **Split `cases/add` and `cases/edit` into partials** to reach ~600 lines. Without their CSS and JS, they still have
  about 770 and 870 lines of markup.
- **`cases/report.blade.php`** is not rendered by any controller or route.
