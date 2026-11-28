# Trademark Email Sync Controller

`TrademarkEmailSyncController` handles authorization, request validation, view
selection, and redirects. `TrademarkEmailSyncManagementService` owns mailbox
email listings and detail/settings data, action-rule queries and persistence,
and dismiss/reprocess operations. Inbox synchronization remains in
`TrademarkEmailSyncService`; applying extracted actions remains in
`TrademarkEmailApplicator`.

## Tests

- `Tests/Feature/TrademarkEmailSyncControllerTest.php` covers rule target
  validation at the HTTP boundary.
- `Tests/Unit/TrademarkEmailSyncManagementServiceTest.php` checks the reset
  payload used for reprocessing and the defaults applied when creating rules.
- Database-backed controller workflows require the configured test database.
