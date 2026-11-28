# Fix: "Force calendar month = None" was ignored

## Problem
In Official Fee Rules → Due Date Calculation Rules, choosing
"Force calendar month = None" did not work. The due date was still forced
to January (new rules) or the old month (edited rules).
Example: filing 2020-11-28, year 2 → expected 2022-11-28, got 2022-01-28.

## Root cause
The legacy column `due_date_month` is NOT NULL, so the form always sends a
hidden value (1 or the old month). The code used `??`:
`$config['force_month'] ?? $legacyDueMonth`
`??` treats null ("None") the same as "missing", so it always fell back to
the legacy month.

## Fix
Use `array_key_exists` instead of `??`:
- key exists with null → user chose None → no forced month
- key missing (old rules) → fall back to `due_date_month` as before

Files changed:
- Modules/Patent/Support/OfficialFeeDueDateCalculator.php (normalizeTemplate, validateAndBuildFromRequest)
- Modules/Patent/Entities/OfficialFeeRule.php (getMonthNameAttribute)
- Modules/Patent/Resources/views/official_fees/partials/due_date_rules_form.blade.php

## Tests
- test_explicit_null_force_month_ignores_legacy_due_date_month
- test_form_none_force_month_is_saved_as_null

## After deploy
Rules that were saved with "None" before this fix still hold a wrong month.
Open each one, select None again, and save.
