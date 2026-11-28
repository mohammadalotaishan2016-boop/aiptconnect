# TrademarkTicketDataService

Owns class-input parsing and trademark create/update payload preparation,
including compatibility with schemas that do not have approval columns,
automatic manager approval, and preventing an unconfirmed status change.
Validation, persistence, logo handling, history, and HTTP responses remain in
the controller while those workflow stages are being extracted.

## Coverage

- `Tests/Unit/TrademarkTicketDataServiceTest.php` covers class parsing,
  create/update fields, manager auto-approval, and omitted legacy approval
  fields.
