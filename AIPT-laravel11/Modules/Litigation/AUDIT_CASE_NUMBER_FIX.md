# Litigation — audit log fake "Case Number" change (fix)

Task: *Audit log always reports a fake 'Case Number' change on every save* (2026-10-26).
Branch: `fix/litigation-audit-case-number`, created from `laravel11`. Open the PR against `laravel11`.

## Problem

When a case is saved from the edit page, `CaseAuditService::logCaseUpdated()` compares the old row with the new values
and writes the differences to `li_case_audit_logs`. The "Case Activity Log" card on the edit page shows these entries.

Every save logged a Case Number change, even when nothing changed:

> Case Number — From: `N/A` To: `123`

The cause is a key-name mismatch:

| | Code | Result |
|---|---|---|
| Field list | `'Case_Number' => 'Case Number'` | the audit looks for `Case_Number` |
| Old value | `DB::table('li_cases')->first()` → `$oldData->Case_Number` | the row property is `case_number`; PHP property names are case-sensitive, so this is always `null` |
| New value | `$updateData['Case_Number']` | `"123"` |
| Compare | `null != "123"` | a change is logged on every save |

A real change (100 → 200) was also logged as "From N/A To 200", so the old value was lost.

Saving the case itself works. MySQL column names are case-insensitive, so `update(['Case_Number' => …])` writes
`case_number`. Only the audit log is wrong.

## Where

| File | Line | What |
|---|---|---|
| `Services/CaseAuditService.php` | 60 | `$trackableFields` in `logCaseUpdated()` |
| `Services/CaseAuditService.php` | 112 | `$fieldLabels` in `logFieldChange()` |
| `Http/Controllers/CasesController.php` | 1481 | `$updateData` key in `update()` |

## Fix

Use `case_number` (all lower case) in the three places:

```php
// CaseAuditService.php lines 60 and 112
'case_number' => 'Case Number',

// CasesController.php line 1481
'case_number' => $request->Case_Number,
```

`$request->Case_Number` does not change. It is the name of the field in the edit form, so no view changes.
Lines 19 and 118 of the controller (`Case_Number` in `store()`) are request field names too, and they stay as they are.

Existing audit rows are not cleaned. Their old value is always empty, so a fake entry cannot be told apart from a real
one. Cleaning them is a team decision.

## Tests

`Tests/Feature/CaseAuditCaseNumberTest.php` covers this task only. It sends the real request (`PUT
/litigation/cases/update/{id}`) as a user with `litigation-cases-edit`:

| Test | Checks |
|---|---|
| `test_saving_without_changes_does_not_log_case_number` | a case with number `CN-1` saved with the same values → no `case_number` / `Case_Number` key in its audit entries (acceptance criterion) |
| `test_changing_case_number_logs_the_old_and_new_value` | number changed `CN-1` → `CN-2` → one audit entry with `case_number` = `{old: CN-1, new: CN-2, label: Case Number}`, and `li_cases.case_number` = `CN-2` |

The second test is needed. A wrong key (for example `case_Number`) makes the first test pass, because then Case Number is
not tracked at all. Only the second test catches that.

Each test runs inside a rolled-back transaction (`li_cases`, `li_case_audit_logs`, `li_case_note` are InnoDB). Never
add `RefreshDatabase` here. The form always posts the procedure date as `Y-m-d`, so the test does the same.

Run (Git Bash, from `D:\AIP&T`; the DB settings are read from `.env` inside the container):

```
docker compose exec -T -u www-data -e HOME=/tmp app sh -c 'export DB_HOST=mysql DB_PORT=3306 DB_DATABASE=aipt \
  DB_USERNAME="$(grep ^DB_USERNAME= .env | cut -d= -f2- | tr -d "\"\r")" \
  DB_PASSWORD="$(grep ^DB_PASSWORD= .env | cut -d= -f2- | tr -d "\"\r")"; \
  vendor/bin/phpunit --do-not-cache-result Modules/Litigation/Tests/Feature/CaseAuditCaseNumberTest.php'
```

Results:

| Code | Result |
|---|---|
| Before the fix | `Tests: 2, Failures: 2` |
| Key written as `case_Number` | `Tests: 2, Failures: 1` (only the second test fails) |
| After the fix | `OK (2 tests, 10 assertions)` |

### Manual check in the UI

1. Open the edit page of a case that has a case number and press **Save** without changing anything.
2. Open the same case again, open **Case Activity Log** and press **Refresh**. No Case Number entry appears for that save.
   Before the fix: `Case Number — From: N/A To: …`.
3. Change the case number and save. The entry shows `From: <old number> To: <new number>`.

## Out of scope (separate tickets)

- **Fake "Procedure Date" change on every save.** `li_cases.next_procedure_date` is `datetime` (`2026-11-01 00:00:00`),
  but the form posts a date (`2026-11-01`). They never compare equal, so every save also logs a Procedure Date change
  and adds a "the procedure changed …" note. After this fix, a save without changes can still create an "updated" entry,
  but without Case Number.
- **`update()` reads `$case->procedure_id`**, which is not in the select of the case row. If the two dates were ever
  equal, this would be an undefined property (assumed: error 500).
