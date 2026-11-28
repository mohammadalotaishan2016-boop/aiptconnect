# TrademarkTicketDetailsService

Builds the grouped ticket-details query used by the trademark edit/details
screen, including case and opponent relationship aggregates. It also loads the
ticket's history, active deadline notifications, audit log/timeline data, and
status deadline display data. It also assembles optional Secretary-ticket and
secure-file data for the view. Missing file-library migrations keep those
features disabled, and optional query failures are logged while preserving the
existing fail-soft response. The controller continues to enforce ticket
access and prepares the final view response.

The ticket's create/edit dropdown options are loaded through
`TrademarkReferenceDataService`.

## Coverage

- `Tests/Unit/TrademarkTicketDetailsServiceTest.php` checks ticket scoping,
  soft-delete filtering, relationship aggregate columns, and the missing-file-
  migration fallback.
- `Tests/Feature/TradeMarksControllerTest.php` covers the details response when
  the dedicated test database is available.
