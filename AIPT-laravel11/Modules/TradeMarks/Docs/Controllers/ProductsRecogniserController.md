# Products Recogniser Controller

## Responsibility

`ProductsRecogniserController` handles the recognition screens and HTTP
requests for word and spreadsheet searches. It validates using the existing
Form Requests, reads uploaded workbooks, selects response views, and reports
request-level success or failure.

## Service boundary

`Modules\TradeMarks\Services\ProductRecognitionService` delegates similarity
matching to the existing `App\Services\ProductSimilarityService`, loads
country options and product statistics, and groups spreadsheet matches by
source row. This keeps recognition and data access out of the module
controller while preserving the current request/response shape.

## Tests

- `Modules/TradeMarks/Tests/Feature/ProductsRecogniserControllerTest.php`
  covers the routed screens and request paths.
- `Modules/TradeMarks/Tests/Unit/ProductRecognitionServiceTest.php` verifies
  spreadsheet result grouping, including missing row numbers.

Run the focused tests from the repository root:

```bash
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature/ProductsRecogniserControllerTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/ProductRecognitionServiceTest.php
```

Feature tests require the dedicated test database configured in `phpunit.xml`.
