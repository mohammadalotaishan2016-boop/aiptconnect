# TrademarkTicketCreationService

`TrademarkTicketCreationService` persists trademark tickets for each parsed
class, saves or copies the submitted logo, records the creation history and
initial deadline reminder, and returns created IDs and image-upload failures.
The controller retains request validation, logo-directory preflight, and
redirect/flash response selection.

Creation change-log writing is called only after all logo uploads succeed,
matching the previous controller flow. Individual image failures are logged
and reported while the created tickets and history rows remain available.

## Coverage

- `Tests/Unit/TrademarkTicketCreationServiceTest.php` verifies that an empty
  class list does not attempt ticket persistence.
