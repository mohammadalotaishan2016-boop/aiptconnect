# Procedures Controller

`ProceduresController` handles HTTP validation, view selection, and redirect
messages. Procedure listings, CRUD, soft-delete lifecycle, and consolidation
are delegated to `ProcedureManagementService`.

## Workflows

- Active and deleted procedure lists with search, method filtering, sorting,
  and pagination.
- Create/update procedures using the form fields `name` and `methodes`.
- Soft delete, restore, and permanently delete procedures.
- Consolidate source procedures into a target by updating trademark tickets
  and requirements. Source procedure rows remain intact.

## Tests

- `Tests/Feature/ProceduresControllerTest.php` covers the HTTP CRUD contract.
- `Tests/Unit/ProcedureManagementServiceTest.php` covers rejection of
  self-consolidation before database work.
- Feature tests require the configured TradeMarks test database.
