# TrademarkTicketUpdateService

`TrademarkTicketUpdateService` applies the prepared ticket payload and records
the corresponding audit changes, status/procedure action events, status
deadlines, manually adjusted historical action dates, and ticket history.
`TradeMarksController::update()` retains input validation, ticket lookup,
response selection, and delegates logo replacement to
`TrademarkTicketImageService`.

The service preserves the existing error handling: ticket data is saved even
if non-critical audit logging fails, while a status-deadline failure is
returned to the controller for a warning flash message.

## Coverage

- `Tests/Unit/TrademarkTicketDataServiceTest.php` verifies that an unconfirmed
  status change is not included in the update payload and that confirmation
  applies the requested status.
- `Tests/Feature/TradeMarksControllerTest.php` contains the HTTP update
  workflow test; it requires a working dedicated test database.
