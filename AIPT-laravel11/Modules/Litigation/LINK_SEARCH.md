# Litigation — link a related ticket by searching for it

Task: *SCRUM-105 Link related tickets by searchable selection instead of typing an ID* (2026-11-02).
Branch: `fix/litigation-link-search`, created from `laravel11`, merged as PR #133.
Follow-up branch: `fix/litigation-link-search-gaps`, created from `laravel11`. Open its PR against `laravel11`. See
[Follow-up](#follow-up-the-gaps-left-by-pr-133).

## Problem

The case edit page has a **Link Related Case** form. It only shows while the case has no link yet. The form had:
- a text box for the ticket id;
- a department select (1 Patent & CP & Factorial Model, 2 Trademark, 3 Trademark W, 4 Litigation).

The user had to know the database id of the ticket. `CasesController::sync` already refuses an id that does not exist
in the chosen department, but the form gave no way to find the right one.

## Change

| File | Change |
|---|---|
| `Services/LinkTargetSearchService.php` (new) | searches one department by AIPT ref or name |
| `Http/Controllers/CasesController.php` | `linkSearch()`: validates the request and returns the service result as JSON |
| `Routes/web.php` | `GET /litigation/cases/link-search/{id}` → `litigation.cases.link-search` |
| `Resources/views/cases/edit.blade.php` | the id text box is replaced by a search select (Select2 + AJAX) |

### Search — `LinkTargetSearchService`

| Type | Table | Ref column | Name column | Deleted rows |
|---|---|---|---|---|
| 1 Patent | `pt_patent_tkts` | `aipt_ref` | `application_title` | no `deleted_at` column |
| 2 Trademark | `trade_mark_tickets` | `aiptref` | `trademark_name` | skipped |
| 3 Trademark W | `tmw_drafts` | `filing_no` | `Applicant` | no `deleted_at` column |
| 4 Litigation | `li_cases` | `aiptref` | `title` | skipped |

`tmw_drafts` has no AIPT ref or name column, so type 3 is searched by filing number and applicant.

- The term matches anywhere in either column (`LIKE %term%`).
- Type 4 never offers the case itself.
- Newest first (`id` descending), 20 per page.
- Option text: `ref - name`. If one of them is empty, only the other is shown. If both are empty, `#id` is shown.

### Endpoint — `CasesController::linkSearch`

- Same permission as `sync`: `litigation-cases-sync`.
- Validation:
  - `type`: `required|in:1,2,3,4`
  - `q`: `nullable|string|max:100`
  - `page`: `nullable|integer|min:1`
- The answer is in the shape Select2 expects:

```json
{"results":[{"id":1,"text":"AIPT-TM-2025-00001 - LUXFIAL"}],"pagination":{"more":false}}
```

### Form — `cases/edit.blade.php`

- The department select now comes first.
- The ticket field is `<select id="link" name="link">`. It is disabled until a department is chosen, then searches
  after 1 typed character, 250 ms after the user stops typing.
- Changing the department clears the chosen ticket.
- The select has no `select2` class, because the page's generic `$('.select2')` init would set it up without AJAX first.

`sync()` is unchanged. It still receives `link` (the ticket id) and `type`, validates them, and checks that the ticket
exists.

## Follow-up: the gaps left by PR #133

Three things stopped the ticket from being fully met after PR #133:

| Gap | Effect |
|---|---|
| The edit page failed with `Call to undefined method stdClass::isNotEmpty()` for every case whose id is also the id of a row in `trade_mark_tickets` | the user could not reach the form at all on those cases |
| `sync()` accepted a case linked to itself | the search hid the case, but a request sent by hand was saved |
| The link card always said "Open linked case details" | after linking, the page did not show which ticket was linked |

### Changes

| File | Change |
|---|---|
| `Http/Controllers/CasesController.php` `edit()` | `$trademarkstkt` is now the trademarks **linked to the case** (`li_cases_ids` type 2), as a collection |
| `Http/Controllers/CasesController.php` `edit()` | `$linkTitles` holds `ref - name` for each linked ticket. `LinkTargetSearchService` is injected into `edit()` to build it |
| `Http/Controllers/CasesController.php` `sync()` | type 4 with the case's own id → redirect back with `A case cannot be linked to itself`, nothing saved |
| `Services/LinkTargetSearchService.php` | `describe($type, $id)` returns the same `ref - name` text as the search, or `null` when the ticket no longer exists |
| `Resources/views/cases/edit.blade.php` | the link card shows `$linkTitles`. It falls back to "Open linked case details" when the ticket is gone |

**Why the trademark list changed.** `edit()` used to load `trade_mark_tickets` **where id = case id** with `->first()`.
That returned one row, or `null`, never a collection, and the view calls `isNotEmpty()`, a collection method. The row it
found was also unrelated to the case. The list feeds the *Link to Related Trademark* select in the opponent trademark
modal, so it now holds the case's own linked trademarks.

## Tests — `Tests/Feature/LinkSearchTest.php`

| Test | Checks |
|---|---|
| `test_each_department_is_searched_by_ref_and_by_name` | for types 1–4, one ticket found by its ref and one by its name, newest first, with the right text |
| `test_a_case_is_not_offered_as_a_link_to_itself` | type 4 from case A returns case B only, and the other way round |
| `test_deleted_trademarks_and_cases_are_not_offered` | soft-deleted trademark and case are not returned |
| `test_a_ticket_without_a_name_or_ref_shows_what_it_has` | ref only → the ref; name only → the name; neither → `#id` |
| `test_results_come_20_per_page` | 21 matches: page 1 has 20 and `more: true`; page 2 has the oldest one and `more: false` |
| `test_the_department_is_required_and_must_be_1_to_4` | missing `type`, `type=5`, a 101-character `q`, `page=0` → 422 on that field |
| `test_the_search_needs_the_sync_permission` | a user with `litigation-cases-edit` only → 403 |
| `test_a_ticket_picked_from_the_search_is_saved_by_sync` | the id returned by the search is accepted by `sync` and saved in `li_cases_ids` |
| `test_the_edit_page_has_the_search_select_instead_of_the_id_box` | the edit page has the `link` select and the search URL, and no longer has the id text box |
| `test_the_edit_page_opens_when_a_trademark_has_the_same_id_as_the_case` | follow-up: the page answers 200, not the `isNotEmpty()` error |
| `test_the_opponent_modal_lists_the_trademarks_linked_to_the_case` | follow-up: the modal lists the linked trademark, not an unlinked one |
| `test_a_case_cannot_be_linked_to_itself` | follow-up: `sync()` with type 4 and the case's own id → error, no row |
| `test_the_link_card_shows_the_linked_ticket` | follow-up: the card shows `ref - name` of the linked ticket |

How the tests work:
- Every ref and name created by the tests contains a unique marker, so rows already in the database never match.
- Trademarks are inserted with `assigned_to = null`: the column defaults to `1`, a foreign key to `users`, and user 1
  does not exist on an empty test database.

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
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/LinkSearchTest.php'
```

Result, on a test database built like CI's:

| Code | Result |
|---|---|
| PR #133 | `OK (9 tests, 35 assertions)` |
| Follow-up | **`OK (13 tests, 45 assertions)`** |
| The 13 tests on `laravel11` before the follow-up | the 4 follow-up tests fail: `isNotEmpty()` error, no linked trademark in the modal, no error on a self-link, no title on the card |

## Manual check in the UI

1. Open the edit page of a case that has no link yet, and scroll to **Link Related Case**.
2. **Related Ticket** is disabled. Choose **Trademark**: it becomes active.
3. Type part of a trademark's AIPT ref or name: the list shows `ref - name`. Pick one.
4. Click **Save Link**: "Sync done" appears. The form is gone and a **View Related Case** card is shown; it opens
   the trademark.
5. On another case without a link, choose **Litigation** and type the case's own AIPT ref: it is not in the list.
6. Pick a ticket, then change the department: the picked ticket is cleared.

The search can also be opened directly while logged in, e.g.
`/litigation/cases/link-search/{case id}?type=2&q=AIPT-TM`.

Follow-up:
7. Open the edit page of a case whose id is also a trademark id: the page opens.
8. After step 4, the card under **View Related Case** shows the linked ticket's `ref - name`.
9. On a case linked to a trademark, open the opponent trademark modal: *Link to Related Trademark* lists that trademark.

## Deployment

No migration, no seeder, no new permission. The search uses `litigation-cases-sync`, the permission that already
protects saving the link.

## Out of scope

- The trademark picked in *Link to Related Trademark* is still not saved. `syncOpponentTrademarkToCase(..., Request
  $request = null)` always receives `$request = null`, because Laravel does not inject a parameter that has a default
  value, so `related_trademark_id` is ignored. The follow-up only fixes the list that the select shows.
- The `isNotEmpty()` error (first found while testing PR #133, from commit `a59268a94`) is fixed by the follow-up.
