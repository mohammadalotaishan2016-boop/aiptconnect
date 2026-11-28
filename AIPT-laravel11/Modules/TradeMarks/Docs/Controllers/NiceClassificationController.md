# Nice Classification Controller

## Responsibility

`NiceClassificationController` handles the browser, class detail, search, API,
bulk upload, and template-download HTTP flows. It manages request/session
values, validation, HTTP status codes, views, and redirects.

## Service boundary

`Modules\TradeMarks\Services\NiceClassificationWorkflowService` delegates
classification rules and bulk processing to the established
`App\Services\NiceClassificationService` and owns product-recogniser database
queries used by the module screens: class counts, class products, and
country-aware multilingual product search.

## Tests

- `Modules/TradeMarks/Tests/Feature/NiceClassificationControllerTest.php`
  exercises the routed screens and search paths.
- `Modules/TradeMarks/Tests/Unit/NiceClassificationWorkflowServiceTest.php`
  verifies that localized product search uses the requested language and groups
  matches by class.

Run the focused tests from the repository root:

```bash
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature/NiceClassificationControllerTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/NiceClassificationWorkflowServiceTest.php
```

Feature tests require the dedicated test database configured in `phpunit.xml`.
