# Applicant Controller

## Responsibility

`ApplicantController` handles the applicant HTTP lifecycle: permission
middleware, validation, views, redirects, JSON response shapes, and user-facing
messages. Applicant queries, persistence, soft-delete lifecycle, audit logging,
and consolidation updates are delegated to `ApplicantManagementService`.

## Service boundary

`Modules\TradeMarks\Services\ApplicantManagementService` owns active and
trashed listing queries, country/user lookups, applicant create/update/delete,
restore and force-delete operations, and trademark-ticket consolidation.
Applicant consolidation intentionally preserves the source applicant records
while repointing trademark tickets.

## Tests

- `Modules/TradeMarks/Tests/Feature/ApplicantControllerTest.php` covers
  controller routes and validation.
- `Modules/TradeMarks/Tests/Unit/ApplicantManagementServiceTest.php` covers
  optional code normalization and rejection of self-consolidation.

Run the focused tests from the repository root:

```bash
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature/ApplicantControllerTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/ApplicantManagementServiceTest.php
```

Feature tests require the dedicated test database configured in `phpunit.xml`.
