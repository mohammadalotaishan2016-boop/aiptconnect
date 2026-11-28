# TradeMarks Testing

## Running tests

Run the module suite from the repository root:

```bash
vendor/bin/phpunit --testsuite TradeMarks
```

Run individual areas or focused test files:

```bash
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkStatusDeadlineServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkEmailBodyParserTest.php
```

The TradeMarks suite is registered in the root `phpunit.xml`, so it can also be
selected with `php artisan test --testsuite=TradeMarks`.

## Database-backed tests

Feature tests and database-backed unit tests use the test database configured in
`phpunit.xml` (`aipt_testing` on MySQL). Configure a dedicated test database
before running them; never point the test connection at production data.

If migration setup fails with a MySQL tablespace error, repair/recreate the
dedicated test database using the project's database administration procedure,
then rerun the suite. Do not run destructive migration commands against a
non-test database.

## Test conventions

- Keep business-rule tests independent from HTTP tests when the behavior can be
  exercised through a service or pure unit test.
- Feature tests should verify observable route behavior, validation, and
  persistence.
- Add or update a focused test whenever a controller, service, model, or
  deadline rule changes.
- Keep this document and `TEST_COVERAGE.md` aligned with test files that
  actually exist; do not report estimated coverage percentages as measured
  results.
