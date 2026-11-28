# Associates Controller

## Responsibility

`AssociatesController` manages the HTTP lifecycle for associate CRUD, listing,
image-upload forms, trash/restore, and consolidation. It validates requests,
selects views, and returns redirects/messages; query, persistence, image, and
consolidation operations are delegated to `AssociateManagementService`.

## Service boundary

`Modules\TradeMarks\Services\AssociateManagementService` owns searchable and
sortable active/trashed listings, lookup data, image storage, associate
create/update/delete, restore/force-delete, and transactional reassignment of
trademark tickets and clients during consolidation. Consolidation preserves
the source associate rows.

## Tests

- `Modules/TradeMarks/Tests/Feature/AssociatesControllerTest.php` exercises
  listing, validation, CRUD, trash lifecycle, and consolidation routes.
- `Modules/TradeMarks/Tests/Unit/AssociateManagementServiceTest.php` covers
  associate code normalization and the self-consolidation guard.

Run the focused tests from the repository root:

```bash
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature/AssociatesControllerTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/AssociateManagementServiceTest.php
```

Feature tests require the dedicated test database configured in `phpunit.xml`.
