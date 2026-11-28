# Requirments Controller

## Responsibility

`RequirmentsController` handles the requirement listing and form routes,
validates request data, selects views, and produces redirects. Queries,
persistence, approval transitions, and filtering are delegated to
`RequirementManagementService`.

## Service boundary

`Modules\TradeMarks\Services\RequirementManagementService` owns requirement
listing and lookup queries, country/procedure form options, create/update/delete
operations, filters, and approval/disapproval transitions. Editing a
requirement continues to reset its approval fields to the pending state.

The controller retains existing route names, view names, validation rules, and
filter response behavior.

## Tests

- `Modules/TradeMarks/Tests/Feature/RequirmentsControllerTest.php` covers the
  HTTP CRUD, validation, and filter paths.
- `Modules/TradeMarks/Tests/Unit/RequirementManagementServiceTest.php` verifies
  the country and filing-procedure option lookups without a database.

Run the focused tests from the repository root:

```bash
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature/RequirmentsControllerTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/RequirementManagementServiceTest.php
```

The feature suite requires the dedicated test database specified in
`phpunit.xml`.

## Known route limitation

The routes file also registers trashed, restore, and force-delete endpoints,
but corresponding controller actions are not implemented. They are not
documented as supported behavior here.
