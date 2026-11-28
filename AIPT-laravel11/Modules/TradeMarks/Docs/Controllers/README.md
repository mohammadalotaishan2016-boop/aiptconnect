# TradeMarks Controller Refactor Status

This is the working inventory for the controller-to-service refactor. A
controller is marked complete only after its business operations have an
appropriate service boundary, focused tests, and a controller-specific guide.
The full module conversion is still in progress.

| Controller | Status | Service / next step |
|---|---|---|
| `ApplicantController` | Service and tests added; feature verification blocked | `ApplicantManagementService`; see [guide](./ApplicantController.md) |
| `AssociatesController` | Service and tests added; feature verification blocked | `AssociateManagementService`; see [guide](./AssociatesController.md) |
| `AuditLogController` | Service and tests added; feature verification blocked | `AuditLogManagementService`; see [guide](./AuditLogController.md) |
| `ClientsController` | Service and tests added; feature verification blocked | `ClientManagementService` and `ClientInsightsService`; see [guide](./ClientsController.md) |
| `MethodesController` | Complete for current actions | `MethodeManagementService`; see [guide](./MethodesController.md) |
| `NiceClassificationController` | Complete for current workflows | `NiceClassificationWorkflowService` plus existing catalog service; see [guide](./NiceClassificationController.md) |
| `POAController` | Service and tests added; feature verification blocked | `POAWorkflowService`; see [guide](./POAController.md) |
| `ProceduresController` | Service and tests added; feature verification blocked | `ProcedureManagementService`; see [guide](./ProceduresController.md) |
| `ProductsRecogniserController` | Complete for current workflows | `ProductRecognitionService` plus existing similarity service; see [guide](./ProductsRecogniserController.md) |
| `RequirmentsController` | Complete for current actions | `RequirementManagementService`; see [guide](./RequirmentsController.md) |
| `TradeMarksController` | In progress | Status deadlines, ticket files, report queries, approvals, ticket lifecycle, renewals, reference data, listings, pending queue, detail support queries, audit formatting, client/PDF exports, create/update persistence, image updates, and create/update payload preparation extracted; legacy create cleanup and remaining reporting/helpers remain |
| `TradeMarksHomeController` | Service and tests added | `TrademarkHomeDashboardService`; see [guide](./TradeMarksHomeController.md) |
| `TrademarkEmailSyncController` | Service and unit tests added | `TrademarkEmailSyncManagementService`, `TrademarkEmailSyncService`, and `TrademarkEmailApplicator`; see [guide](./TrademarkEmailSyncController.md) |
| `TrademarksDashboardController` | Complete for current actions | `TrademarkDashboardService`; see [guide](./TrademarksDashboardController.md) |

## Validation

The module PHPUnit suite is registered as `TradeMarks`; its current test
inventory is documented in [`../../Tests/TEST_COVERAGE.md`](../../Tests/TEST_COVERAGE.md).
Feature tests require the configured dedicated test database. Do not mark a
controller complete based only on syntax checks or a test suite that could not
initialize its database.
