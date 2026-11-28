# TradeMarks Test Inventory

This file lists the test files present in the module. It is an inventory, not a
measured code-coverage report. Run the test suite to determine pass/fail status
in the current environment.

## Feature tests

| Test file | Area |
|---|---|
| `Feature/ApplicantControllerTest.php` | Applicant CRUD and workflows |
| `Feature/AssociatesControllerTest.php` | Associate CRUD and workflows |
| `Feature/AuditLogControllerTest.php` | Audit log endpoints |
| `Feature/ClientsControllerTest.php` | Client endpoints |
| `Feature/DashboardControllerTest.php` | Dashboard endpoints |
| `Feature/EdgeCasesTest.php` | Boundary and error cases |
| `Feature/IntegrationTest.php` | Cross-feature workflows |
| `Feature/MethodesControllerTest.php` | Status/methode endpoints |
| `Feature/NiceClassificationControllerTest.php` | Nice Classification endpoints |
| `Feature/POAControllerTest.php` | POA endpoints |
| `Feature/ProductsRecogniserControllerTest.php` | Product recognition endpoints |
| `Feature/ProceduresControllerTest.php` | Procedure endpoints |
| `Feature/RequirmentsControllerTest.php` | Requirement endpoints |
| `Feature/TradeMarksControllerTest.php` | Trademark endpoints |
| `Feature/TrademarkEmailSyncControllerTest.php` | Email sync rule validation |

The existing Methodes route test was reconciled with the current form field
names and hard-delete behavior while the controller was moved to
`MethodeManagementService`.
The Requirments controller now delegates data operations to
`RequirementManagementService`; its existing feature tests remain the HTTP
coverage and an isolated service test covers form option lookups.
The dashboard controller delegates aggregation and chart payloads to
`TrademarkDashboardService`; its feature assertions now match the current
controller response names and payload.
The Products Recogniser controller delegates country/statistics queries,
similarity service calls, and spreadsheet grouping to
`ProductRecognitionService`.
The Nice Classification controller delegates its product queries and
classification workflows to `NiceClassificationWorkflowService`.
The Applicant controller now delegates listings, persistence, consolidation,
and deletion lifecycle work to `ApplicantManagementService`; its feature test
inputs were aligned to the current controller validation contract.
The Associates controller delegates listing, persistence, image storage,
consolidation, and trash lifecycle work to `AssociateManagementService`.
The Procedures controller delegates listing, CRUD, trash lifecycle, and
consolidation to `ProcedureManagementService`; its feature test inputs now
match the procedure forms' `name` and `methodes` fields.
The Audit Log controller delegates filtering, aggregation, statistics, export
queries, and retention cleanup to `AuditLogManagementService`.
The Clients controller delegates core listings, form options, client
persistence, soft-delete lifecycle, and consolidation to
`ClientManagementService`, and reports, statistics, send-report preparation,
and country analysis to `ClientInsightsService`.
The POA controller delegates template management, rendering, and signature
workflows to `POAWorkflowService`.
The TradeMarks home controller delegates role-specific dashboard queries and
metrics to `TrademarkHomeDashboardService`.
The email-sync controller delegates mailbox management, action-rule
persistence, and email disposition workflows to
`TrademarkEmailSyncManagementService`; synchronization and action application
remain in their existing focused services.

## Unit tests

| Test file | Area |
|---|---|
| `Unit/AssociateManagementServiceTest.php` | Associate code normalization and consolidation guard |
| `Unit/ClientManagementServiceTest.php` | Client consolidation guard |
| `Unit/ClientInsightsServiceTest.php` | Client report status classification |
| `Unit/AuditLogManagementServiceTest.php` | Audit-log date-range calculation |
| `Unit/ApplicantManagementServiceTest.php` | Applicant code normalization and consolidation guard |
| `Unit/ProcedureManagementServiceTest.php` | Procedure consolidation guard |
| `Unit/IdentityMaskerTest.php` | Identity masking |
| `Unit/NiceClassificationWorkflowServiceTest.php` | Localized Nice product search and grouping |
| `Unit/MethodeManagementServiceTest.php` | Methodes edit-row query delegation |
| `Unit/POASignatureTest.php` | POA signatures |
| `Unit/POATemplateTest.php` | POA templates |
| `Unit/POAWorkflowServiceTest.php` | POA variable validation and rendering |
| `Unit/ProductRecognitionServiceTest.php` | Spreadsheet match grouping |
| `Unit/RequirementManagementServiceTest.php` | Requirement form option lookups |
| `Unit/TrademarkDashboardServiceTest.php` | Dashboard chart payload and zero-count calculations |
| `Unit/TrademarkHomeDashboardServiceTest.php` | Home dashboard performance score calculation |
| `Unit/TrademarkTicketFileAccessServiceTest.php` | Trademark ticket-file visibility rules |
| `Unit/TrademarkReportQueryServiceTest.php` | Trademark report, actions-timeline, and PDF-export query filters |
| `Unit/TrademarkApprovalWorkflowServiceTest.php` | Pending trademark field and approval workflow behavior |
| `Unit/TrademarkRenewalServiceTest.php` | Renewal deadline bucket boundaries |
| `Unit/TrademarkReferenceDataServiceTest.php` | Trademark create/report reference data contract |
| `Unit/TrademarkListingServiceTest.php` | Distinct index and approved listing cache entries |
| `Unit/TrademarkAuxiliaryReportServiceTest.php` | Optional filters, date ranges, and ordering for auxiliary trademark reports |
| `Unit/TrademarkTicketDetailsServiceTest.php` | Ticket detail query scoping, relationship aggregates, and file-feature migration fallback |
| `Unit/TrademarkClientExportServiceTest.php` | Client-export preview filtering and status badge contrast |
| `Unit/TrademarkAuditLogServiceTest.php` | Audit log action badge mapping |
| `Unit/TrademarkTicketDataServiceTest.php` | Class parsing and ticket create/update payload preparation |
| `Feature/TrademarkTicketLifecycleServiceTest.php` | Trademark deletion, soft-delete, restore, and permanent-delete behavior |
| `Unit/TrademarkEmailBodyParserTest.php` | Email body row and filing-number parsing |
| `Unit/TrademarkEmailSyncManagementServiceTest.php` | Email reprocessing reset and action-rule defaults |
| `Unit/TrademarkStatusDeadlineServiceTest.php` | Status deadline display calculations |
| `Unit/TrademarkPendingListingServiceTest.php` | Pending queue fallback when approval columns are unavailable |
| `Unit/TrademarkTicketCreationServiceTest.php` | Empty creation input does not persist tickets |
| `Unit/TrademarkTicketImageServiceTest.php` | Trademark logo replacement and database path update |

## Known limits

- The inventory reflects test files, not a promise that every controller or
  service branch is covered.
- Before the three email-parser tests were added, the suite run in the current
  environment reached 236 tests: 55 passed and 181 failed during setup because
  MySQL reported an existing `aipt_testing.migrations` tablespace while trying
  to create that table. The current registered suite discovers 251 tests.
  Repair the dedicated test database, then rerun
  `vendor/bin/phpunit --testsuite TradeMarks` before treating those results as
  a code regression or claiming the full suite passes.
- No numeric code-coverage percentage is stated because a valid complete run
  with coverage instrumentation has not been completed.

See [`TESTING.md`](./TESTING.md) for commands and test database guidance.
