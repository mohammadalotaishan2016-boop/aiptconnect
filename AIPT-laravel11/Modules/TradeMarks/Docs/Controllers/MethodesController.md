# Methodes Controller

## Responsibility

`MethodesController` is the HTTP adapter for trademark status/methode screens.
It applies authentication and permission middleware, validates form input,
selects views, and redirects after commands. Database operations and their
audit log calls are delegated to `MethodeManagementService`.

## Service boundary

`Modules\TradeMarks\Services\MethodeManagementService` owns:

- Listing methodes with their department and creator labels.
- Loading one methode for the edit screen.
- Creating and updating methodes.
- Deleting a methode.
- Writing the operation log entries previously written by the controller.

The controller retains the existing view names, redirect routes, validation
rules, permission middleware, and hard-delete behavior.

## Routes

The resource routes are registered in `Modules/TradeMarks/Routes/web.php`.
The live controller actions are `index`, `create`, `store`, `edit`, `update`,
and `destroy`. The resource also exposes `show`, whose action currently has no
implementation. Separate `trashed`, `restore`, and `forceDelete` routes are
registered, but matching actions are not currently implemented; they are not
part of the supported behavior described here.

## Tests

`Modules/TradeMarks/Tests/Feature/MethodesControllerTest.php` covers listing,
creation and validation, editing and updating, and deletion against the
controller routes. `Modules/TradeMarks/Tests/Unit/MethodeManagementServiceTest.php`
checks that edit-row lookup uses a bound identifier.

Run it from the repository root:

```bash
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature/MethodesControllerTest.php
```

These feature tests need the dedicated test database configured in `phpunit.xml`.
