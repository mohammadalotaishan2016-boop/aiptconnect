# TrademarkAuditLogService

Loads and groups a trademark's change-log records by timestamp and formats the
JSON-ready response rows used by the audit-log endpoint. The controller retains
the HTTP response and error handling.

## Coverage

- `Tests/Unit/TrademarkAuditLogServiceTest.php` covers action badges and
  timestamp-based grouping.
