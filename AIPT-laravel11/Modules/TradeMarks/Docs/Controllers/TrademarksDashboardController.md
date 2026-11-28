# Trademarks Dashboard Controller

## Responsibility

`TrademarksDashboardController` is the HTTP adapter for the dashboard page,
chart-data endpoint, and controller health action. It selects the view or JSON
response and preserves the existing logged fallback behavior when dashboard
queries fail.

## Service boundary

`Modules\TradeMarks\Services\TrademarkDashboardService` owns dashboard
statistics, country/procedure/month/user aggregations, recent ticket data,
chart payload construction, and health query measurements. The service also
handles zero-ticket percentage calculations without division by zero.

## Tests

- `Modules/TradeMarks/Tests/Feature/DashboardControllerTest.php` covers the
  page and chart endpoint contracts.
- `Modules/TradeMarks/Tests/Unit/TrademarkDashboardServiceTest.php` covers
  chart payload values and the zero-active-ticket case.

Run the focused tests from the repository root:

```bash
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature/DashboardControllerTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkDashboardServiceTest.php
```

Feature tests require the dedicated test database in `phpunit.xml`.
