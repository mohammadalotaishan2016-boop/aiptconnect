# TrademarkPendingListingService

`TrademarkPendingListingService` owns the pending-approval queue query, its
filters, cache policy, dropdown reference data, migration warning, and dynamic
column metadata. `TradeMarksController::pending()` builds the request filter
map, delegates to the service, and renders the existing pending view.

The service preserves the five-minute cache for unfiltered pages only, clears
the first ten page entries when explicitly requested, and returns an empty
paginator plus the existing migration warning when the approval columns are
not installed.

## Coverage

- `Tests/Unit/TrademarkPendingListingServiceTest.php` verifies the no-migration
  response contract.
