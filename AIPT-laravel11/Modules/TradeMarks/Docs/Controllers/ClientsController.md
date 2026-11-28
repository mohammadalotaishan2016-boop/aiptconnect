# Clients Controller

Client operations are delegated to `ClientManagementService` and
`ClientInsightsService`. The controller retains request validation,
view/redirect selection, and JSON response formatting.

Client forms submit `name`, `code`, `img_path`, `country`, and `type_client`.
The optional image on update is read from the same `img_path` field validated
by the form.

## Tests

- `Tests/Feature/ClientsControllerTest.php` contains the HTTP coverage; its
  database-backed run is blocked while the configured test database reports a
  MySQL `aipt_testing.migrations` tablespace conflict.
- `Tests/Unit/ClientManagementServiceTest.php` covers the self-consolidation
  guard independently of the database.
- `Tests/Unit/ClientInsightsServiceTest.php` covers report status classification.
