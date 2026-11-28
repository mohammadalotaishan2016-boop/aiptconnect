# TrademarkListingService

`TrademarkListingService` builds the paginated index and approved-trademark
listings used by `TradeMarksController`. It owns the shared joins, manager and
assignment filtering, list-specific selections, approval compatibility check,
and five-minute result caching.

Index and approved listings use separate cache keys so one listing cannot serve
the other listing's result shape.

## Coverage

- `Tests/Feature/TradeMarksControllerTest.php`
  - `it_displays_trademarks_index_page`
  - `it_displays_approved_trademarks_page`
