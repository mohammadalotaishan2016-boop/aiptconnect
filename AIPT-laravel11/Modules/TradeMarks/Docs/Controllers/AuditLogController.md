# Audit Log Controller

`AuditLogController` handles HTTP requests and selects the audit-log views or
CSV response. Data access, filtering, statistics, dashboard aggregation, and
retention cleanup are delegated to `AuditLogManagementService`.

## Workflows

- Browse and filter audit logs, then view individual logs or logs associated
  with a model/user.
- Display the TradeMarks activity dashboard and date-filtered statistics.
- Export matching logs as CSV. The existing `xlsx` and `pdf` format choices
  continue to fall back to CSV.
- Delete logs older than the configured retention period.

## Tests

- `Tests/Feature/AuditLogControllerTest.php` covers the HTTP endpoints.
- `Tests/Unit/AuditLogManagementServiceTest.php` covers date-range calculation.
- Feature tests require the configured TradeMarks test database.
