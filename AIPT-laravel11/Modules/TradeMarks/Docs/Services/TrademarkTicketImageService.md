# TrademarkTicketImageService

`TrademarkTicketImageService` handles replacement of a trademark logo during
ticket updates. It preserves the prior image backup, writes the new image,
updates both legacy image-path columns, and logs write failures for the
controller to surface through its existing redirect response.

## Coverage

- `Tests/Unit/TrademarkTicketImageServiceTest.php` verifies file persistence
  and database path updates.
