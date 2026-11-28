# TradeMarks Test Quick Start

From the repository root:

```bash
# Entire module
vendor/bin/phpunit --testsuite TradeMarks

# Feature and unit subsets
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit

# One focused test
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/AuditLogManagementServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/ClientManagementServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/ClientInsightsServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/POAWorkflowServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkHomeDashboardServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkEmailSyncManagementServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkTicketFileAccessServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkReportQueryServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkApprovalWorkflowServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkRenewalServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkReferenceDataServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature/TrademarkTicketLifecycleServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Feature/TrademarkEmailSyncControllerTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/ProcedureManagementServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/AssociateManagementServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/ApplicantManagementServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/NiceClassificationWorkflowServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/MethodeManagementServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/ProductRecognitionServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/RequirementManagementServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkDashboardServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkStatusDeadlineServiceTest.php
vendor/bin/phpunit Modules/TradeMarks/Tests/Unit/TrademarkEmailBodyParserTest.php
```

Feature tests use the dedicated MySQL database `aipt_testing`, configured in
`phpunit.xml`. Check that the test database is available before running
database-backed tests. Never configure the test connection to use production
data.

For test setup, database failure diagnostics, and conventions, see
[`TESTING.md`](./TESTING.md). For the current test-file inventory, see
[`TEST_COVERAGE.md`](./TEST_COVERAGE.md).
