# TradeMarks Controller

`TradeMarksController` still contains several ticket workflows and reporting
actions that are being separated incrementally. The status-deadline display
logic is delegated to `TrademarkStatusDeadlineService`, and per-file visibility
rules, listing, upload, and deletion workflows are delegated to
`TrademarkTicketFileAccessService`. Report and actions-timeline query construction
is delegated to `TrademarkReportQueryService`. Pending-field updates and the
approve/reject workflows are delegated to `TrademarkApprovalWorkflowService`.
Soft deletion, restoration, and permanent deletion are delegated to
`TrademarkTicketLifecycleService`. Renewal listing, bucket counts, and
completion are delegated to `TrademarkRenewalService`. Create-form and report
filter reference data are delegated to `TrademarkReferenceDataService`.
Trash listing and resource deletion are handled by
`TrademarkTicketLifecycleService`. Index and approved-trademark list queries
are delegated to `TrademarkListingService`.
Breached-deadline and missing-image listing queries are delegated to
`TrademarkAuxiliaryReportService`.
The grouped ticket detail query and its related/supporting view data, including
Secretary tickets and secure-file ACL options, are delegated to
`TrademarkTicketDetailsService`; ticket authorization and final view assembly
remain in the controller.
Client export preview queries and badge contrast calculation are delegated to
`TrademarkClientExportService`.
The selected-ticket PDF export query is delegated to
`TrademarkReportQueryService`.
Audit log query formatting and timestamp grouping are delegated to
`TrademarkAuditLogService`.
Class parsing and trademark create/update payload preparation are delegated to
`TrademarkTicketDataService`. Ticket creation persistence, logo handling,
creation history, and initial deadline reminders are delegated to
`TrademarkTicketCreationService`; update persistence and image/history
coordination are delegated to `TrademarkTicketUpdateService`.
Trademark logo replacement during update is delegated to
`TrademarkTicketImageService`.
The public `store` action uses the creation service; the former implementation
is still present as an unused private legacy method and should be removed after
the remaining update workflow is extracted.
Finding and editing a saved status deadline, including recording its completion,
is delegated to `TrademarkStatusDeadlineService`.
The pending-approval queue query, filters, cache policy, dropdown data, and
column metadata are delegated to `TrademarkPendingListingService`.

## Tests

- `Tests/Feature/TradeMarksControllerTest.php` is the existing HTTP workflow
  coverage for index and approved listings, create, show, update, and renewals;
  it requires a working dedicated test database.
- `Tests/Unit/TrademarkTicketFileAccessServiceTest.php` covers ticket, private,
  user-scoped, and legacy role-ID file visibility rules.
- `Tests/Unit/TrademarkReportQueryServiceTest.php` covers report filters and
  deduplicated status/procedure action date constraints.
- `Tests/Unit/TrademarkApprovalWorkflowServiceTest.php` covers pending-field
  normalization and response formatting.
- `Tests/Feature/TrademarkTicketLifecycleServiceTest.php` covers ticket
  listing/deletion, soft-delete, restore, and force-delete persistence.
- `Tests/Unit/TrademarkListingServiceTest.php` verifies index and approved
  listings use separate cache entries.
- `Tests/Unit/TrademarkAuxiliaryReportServiceTest.php` covers breached-deadline
  filters and missing-image listing constraints.
- `Tests/Unit/TrademarkTicketDetailsServiceTest.php` covers the grouped ticket
  query, its relationship flags, and the missing-file-migration fallback.
- `Tests/Unit/TrademarkReportQueryServiceTest.php` also covers the selected
  ticket PDF export query.
- `Tests/Unit/TrademarkClientExportServiceTest.php` covers client preview
  filters and status badge contrast.
- `Tests/Unit/TrademarkAuditLogServiceTest.php` covers audit action badge
  formatting.
- `Tests/Unit/TrademarkTicketDataServiceTest.php` covers create/update payload
  preparation and class parsing.
- `Tests/Unit/TrademarkStatusDeadlineServiceTest.php` covers display
  calculations and custom deadline dates.
- `Tests/Unit/TrademarkPendingListingServiceTest.php` covers the missing
  approval-schema response contract for the pending queue.
- `Tests/Unit/TrademarkTicketCreationServiceTest.php` covers empty creation
  input behavior.
- `Tests/Unit/TrademarkTicketImageServiceTest.php` covers replacement logo
  persistence and path updates.
- `Tests/Unit/TrademarkTicketDataServiceTest.php` covers the update payload's
  status-confirmation behavior.
- `Docs/Services/TrademarkTicketUpdateService.md` documents update persistence
  and audit/deadline workflows.
- `Docs/Services/TrademarkTicketCreationService.md` documents the creation
  persistence boundary.
- `Docs/Services/TrademarkPendingListingService.md` documents pending-list
  behavior.
- `Tests/Unit/TrademarkAuditLogServiceTest.php` covers audit badge formatting.
- `Tests/Unit/TrademarkRenewalServiceTest.php` covers renewal date buckets.
- `Tests/Unit/TrademarkReferenceDataServiceTest.php` covers form/report option
  data keys and query filters.
- `Docs/Services/TrademarkListingService.md` documents listing behavior and its
  controller feature coverage.
