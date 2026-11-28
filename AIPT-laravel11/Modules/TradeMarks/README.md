# Trademarks Management Module

A comprehensive trademark management system for AIPT, providing complete functionality for managing trademarks, applicants, associates, clients, and all related operations.

## Version
1.0.0

## Features

### Core Functionality
- **Trademark Management**: Full CRUD operations for trademark records
- **Applicant Management**: Manage trademark applicants with soft delete support
- **Associate Management**: Handle trademark associates and consolidation
- **Client Management**: Complete client management system
- **Procedure Management**: Track trademark procedures and workflows
- **Requirements Management**: Manage trademark requirements
- **Status/Methodes Management**: Configure and manage trademark statuses

### Advanced Features
- **Renewal Management**: Track and manage trademark renewals with automated reminders
- **Audit Logging**: Complete audit trail for all trademark operations
- **Dashboard & Reports**: Comprehensive dashboard with charts and statistics
- **Export Functionality**: Export to Excel, PDF, and CSV formats
- **Client Export**: Specialized export for client-specific trademark data
- **Nice Classification**: Integrated Nice Classification search and management
- **Product Recogniser**: Advanced product recognition and classification
- **Deadline Tracking**: Automated deadline tracking and notifications
- **Document Management**: Upload and manage trademark documents
- **Image Management**: Handle trademark logos and images

## Module Structure

```
Modules/TradeMarks/
├── Config/
│   └── config.php
├── Database/
│   ├── Migrations/
│   └── Seeders/
├── Entities/
│   └── (Models will be added here)
├── Http/
│   └── Controllers/
│       ├── TradeMarksController.php
│       ├── ApplicantController.php
│       ├── AssociatesController.php
│       ├── ProceduresController.php
│       ├── RequirmentsController.php
│       ├── MethodesController.php
│       ├── NiceClassificationController.php
│       ├── ProductsRecogniserController.php
│       ├── AuditLogController.php
│       └── TrademarksDashboardController.php
├── Providers/
│   ├── TradeMarksServiceProvider.php
│   └── RouteServiceProvider.php
├── Resources/
│   └── views/
│       ├── applicants/
│       ├── associates/
│       ├── audit-logs/
│       ├── clients/
│       ├── tickets/
│       ├── requirments/
│       ├── recogniser/
│       ├── procedures/
│       ├── nice-classification/
│       └── (trademark management views)
├── Routes/
│   ├── web.php
│   └── api.php
└── README.md
```

## Installation

### Step 1: Enable the Module
The module is already part of your AIPT installation. To enable it:

```bash
php artisan module:enable TradeMarks
```

### Step 2: Run Migrations (if needed)
```bash
php artisan migrate
```

### Step 3: Publish Assets (Optional)
```bash
php artisan vendor:publish --tag=trademarks-module-views
php artisan vendor:publish --tag=config
```

### Step 4: Clear Cache
```bash
php artisan cache:clear
php artisan view:clear
php artisan route:clear
php artisan config:clear
```

## Routes

All trademark routes are prefixed with `/trademarks` and require authentication.

### Main Trademark Routes
- `GET /trademarks/trademarkstkts` - List all trademarks
- `GET /trademarks/trademarkstkts/add` - Create new trademark
- `POST /trademarks/trademarkstkts/store` - Store new trademark
- `GET /trademarks/trademarkstkts/show/{id}` - Show trademark details
- `PATCH /trademarks/trademarkstkts/update/{id}` - Update trademark
- `GET /trademarks/trademarkstkts/renewals` - Renewal management
- `GET /trademarks/trademarkstkts/report` - Advanced search and reports
- `POST /trademarks/trademarkstkts/excel` - Export to Excel
- `POST /trademarks/trademarkstkts/pdf` - Export to PDF

### Dashboard
- `GET /trademarks/dashboard` - Main dashboard
- `GET /trademarks/chart-data` - Get chart data for dashboard

### Applicants
- `GET /trademarks/applicants` - List applicants
- `POST /trademarks/applicants` - Create applicant
- `GET /trademarks/applicants/{id}/edit` - Edit applicant
- `PATCH /trademarks/applicants/{id}` - Update applicant
- `DELETE /trademarks/applicants/{id}` - Delete applicant
- `GET /trademarks/applicants/trashed/index` - View trashed applicants
- `POST /trademarks/applicants/{id}/restore` - Restore applicant

### Associates
- `GET /trademarks/associates` - List associates
- `POST /trademarks/associates` - Create associate
- Similar CRUD operations as Applicants

### Procedures
- `GET /trademarks/procedures` - List procedures
- Full CRUD operations

### Requirements
- `GET /trademarks/requirments` - List requirements
- `GET /trademarks/requirments/select/{type}` - Select requirement by type
- Full CRUD operations

### Nice Classification
- `GET /trademarks/nice-classification` - Classification index
- `GET /trademarks/nice-classification/search` - Search products
- `POST /trademarks/nice-classification/searchProducts` - Search products
- `POST /trademarks/nice-classification/bulk-search` - Bulk search

### Product Recogniser
- `GET /trademarks/recogniser` - Recogniser index
- `GET /trademarks/recogniser/dashboard` - Recogniser dashboard
- `GET /trademarks/recogniser/word-search` - Word search
- `POST /trademarks/recogniser/search` - Search products
- `GET /trademarks/recogniser/excel-upload` - Excel upload form
- `POST /trademarks/recogniser/import-excel` - Import Excel file

### Audit Logs
- `GET /trademarks/audit-logs` - View audit logs
- `GET /trademarks/audit-logs/show/{id}` - View specific log
- `GET /trademarks/audit-logs/dashboard` - Audit dashboard
- `GET /trademarks/audit-logs/statistics` - Audit statistics

## Configuration

Edit `config/trademarks.php` to customize module settings:

```php
'trademark' => [
    'logo_path' => 'public/TradeMarksLogo',
    'document_path' => 'public/TradeMarkDocuments',
    'default_renewal_period' => 10, // years
    'renewal_reminder_days' => 90,
],
```

## Views

All views are located in `Modules/TradeMarks/Resources/views/` and use the `trademarks::` prefix:

```php
// Example usage in controller
return view('trademarks::trademarkstkts', compact('trademarkstkts'));
```

## Controllers, services, and tests

HTTP endpoints are handled by controllers in
`Modules/TradeMarks/Http/Controllers/`. Business logic is being extracted from
the legacy controllers incrementally into `Modules/TradeMarks/Services/`; this
is an ongoing refactor, not a completed conversion of every controller.

`AuditLogController` delegates audit queries, dashboard aggregation,
statistics, and retention cleanup to `AuditLogManagementService`.
`ProceduresController` delegates procedure persistence, listings, and
consolidation to `ProcedureManagementService`.
`ClientsController` delegates core CRUD, listing, deletion lifecycle, and
consolidation to `ClientManagementService`, and reports/statistics and country
analysis to `ClientInsightsService`.
`POAController` delegates template and signature workflows to
`POAWorkflowService`.
`TradeMarksHomeController` delegates role-based dashboard queries to
`TrademarkHomeDashboardService`.
`TrademarkEmailSyncController` delegates email queue management and rule
persistence to `TrademarkEmailSyncManagementService`, alongside the existing
sync and action-application services.
`TradeMarksController` delegates status-deadline presentation and secure
ticket-file access and storage workflows to `TrademarkStatusDeadlineService`
and `TrademarkTicketFileAccessService`; report query construction is delegated
to `TrademarkReportQueryService`, and pending-approval workflows to
`TrademarkApprovalWorkflowService`; trashed listings, delete, soft-delete,
restore, and permanent-delete workflows are delegated to
`TrademarkTicketLifecycleService`. Its create/update and remaining list/report
workflows are still being extracted. Renewal data
and completion are also delegated to `TrademarkRenewalService`, while create
and report filter options are delegated to `TrademarkReferenceDataService`.
The index and approved-trademark listings are delegated to
`TrademarkListingService`. Breached-deadline and missing-image queries are
delegated to `TrademarkAuxiliaryReportService`.
The grouped trademark details query is delegated to
`TrademarkTicketDetailsService`. Client-export preview query construction and
status badge contrast are delegated to `TrademarkClientExportService`.
Selected trademark PDF export query construction is delegated to
`TrademarkReportQueryService`.
Audit log query formatting and timestamp grouping are delegated to
`TrademarkAuditLogService`.
Create-form class parsing, create/update payload preparation, and
manager-approval defaults are delegated to `TrademarkTicketDataService`.

For example, `TrademarkStatusDeadlineService` prepares the status deadline
values shown on a ticket, while the controller remains responsible for the
request and response lifecycle. Email synchronization parsing and processing
logic is organized under `Services/EmailSync/`.

Module test commands and the current test-file inventory are documented in
[`Tests/QUICK_START.md`](./Tests/QUICK_START.md),
[`Tests/TESTING.md`](./Tests/TESTING.md), and
[`Tests/TEST_COVERAGE.md`](./Tests/TEST_COVERAGE.md). Run the module suite with:

```bash
vendor/bin/phpunit --testsuite TradeMarks
```

Controller-specific service boundaries and test notes are documented under
[`Docs/Controllers/`](./Docs/Controllers/). The per-controller conversion
status is tracked in [`Docs/Controllers/README.md`](./Docs/Controllers/README.md):

- [`MethodesController.md`](./Docs/Controllers/MethodesController.md)
- [`AuditLogController.md`](./Docs/Controllers/AuditLogController.md)
- [`ClientsController.md`](./Docs/Controllers/ClientsController.md)
- [`POAController.md`](./Docs/Controllers/POAController.md)
- [`TradeMarksHomeController.md`](./Docs/Controllers/TradeMarksHomeController.md)
- [`TrademarkEmailSyncController.md`](./Docs/Controllers/TrademarkEmailSyncController.md)
- [`TradeMarksController.md`](./Docs/Controllers/TradeMarksController.md)
- [`TrademarkListingService.md`](./Docs/Services/TrademarkListingService.md)
- [`TrademarkAuxiliaryReportService.md`](./Docs/Services/TrademarkAuxiliaryReportService.md)
- [`TrademarkTicketDetailsService.md`](./Docs/Services/TrademarkTicketDetailsService.md)
- [`TrademarkClientExportService.md`](./Docs/Services/TrademarkClientExportService.md)
- [`TrademarkAuditLogService.md`](./Docs/Services/TrademarkAuditLogService.md)
- [`TrademarkTicketDataService.md`](./Docs/Services/TrademarkTicketDataService.md)
- [`ApplicantController.md`](./Docs/Controllers/ApplicantController.md)
- [`AssociatesController.md`](./Docs/Controllers/AssociatesController.md)
- [`ProceduresController.md`](./Docs/Controllers/ProceduresController.md)
- [`RequirmentsController.md`](./Docs/Controllers/RequirmentsController.md)
- [`TrademarksDashboardController.md`](./Docs/Controllers/TrademarksDashboardController.md)
- [`ProductsRecogniserController.md`](./Docs/Controllers/ProductsRecogniserController.md)
- [`NiceClassificationController.md`](./Docs/Controllers/NiceClassificationController.md)

## Permissions

The module uses the following permissions:
- `trademark-list` - View trademarks
- `trademark-create` - Create trademarks
- `trademark-edit` - Edit trademarks
- `trademark-delete` - Delete trademarks

## Database Tables

The module uses the following tables:
- `trade_mark_tickets` - Main trademarks table
- `applicants` - Applicants
- `associates` - Associates
- `clients` - Clients
- `procedures` - Procedures
- `requirments` - Requirements
- `methodes` - Status/Methods
- `countries` - Countries
- `nice_classifications` - Nice Classification data
- `audit_logs` - Audit trail
- `deadline_dates_messages` - Deadline notifications

## Migration Guide

### From Old Routes to Module Routes

All routes have been moved from the main `routes/web.php` to the module. Update any references:

**Before:**
```php
route('trademarkstkts.index') // Still works!
```

**After:** (Routes remain the same for backward compatibility)
```php
route('trademarkstkts.index') // Works exactly the same
```

### Controller Namespaces

Controllers have been moved to the module namespace:

**Before:**
```php
App\Http\Controllers\TradeMarksController
```

**After:**
```php
Modules\TradeMarks\Http\Controllers\TradeMarksController
```

### View Paths

Views are now loaded from the module. If you had custom views, you can override them:

**Module views:** `Modules/TradeMarks/Resources/views/`
**Override location:** `resources/views/modules/trademarks/`

## Support

For issues, feature requests, or questions, please contact the AIPT development team.

## License

Proprietary - AIPT Internal Use Only

## Changelog

### Version 1.0.0 (2025-11-05)
- Initial module creation
- Migrated all trademark functionality from main application
- Migrated controllers: TradeMarks, Applicants, Associates, Procedures, Requirments, NiceClassification, ProductsRecogniser, AuditLog, Methodes, TrademarksDashboard
- Migrated all trademark-related views
- Created comprehensive routing structure
- Added configuration system
- Implemented service providers
- Full backward compatibility maintained
