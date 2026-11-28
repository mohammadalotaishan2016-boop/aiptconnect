# TrademarkAuxiliaryReportService

This service builds the deadline-breach report query and the paginated listing
query for trademark tickets without an image. The controller retains view
selection, pagination, and passes request filters through unchanged.

## Coverage

- `Tests/Unit/TrademarkAuxiliaryReportServiceTest.php` verifies optional
  deadline filters, date ranges, ascending deadline ordering, and missing-image
  query constraints.
