# TrademarkClientExportService

Builds client selection and date-filtered trademark preview queries for the
client-export workflow, and computes readable text colors for status badges.
The controller owns validation, logging, and HTTP/view responses.

## Coverage

- `Tests/Unit/TrademarkClientExportServiceTest.php` covers client/date query
  constraints and light/dark badge contrast.
