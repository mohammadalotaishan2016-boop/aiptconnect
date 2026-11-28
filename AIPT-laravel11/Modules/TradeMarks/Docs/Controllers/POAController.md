# POA Controller

`POAController` handles request validation, view selection, JSON responses,
and PDF downloads. Template persistence, country/template lookups, variable
rendering, signature lifecycle, and signature verification are delegated to
`POAWorkflowService`.

## Workflows

- Create, update, list, show, and delete POA templates.
- Select templates by country and render variables for previews and PDFs.
- Create and list signed documents, view/download signed POAs, and verify
  signature verification codes.

## Tests

- `Tests/Feature/POAControllerTest.php` covers POA HTTP workflows.
- `Tests/Unit/POAWorkflowServiceTest.php` covers variable validation-rule
  generation and template rendering without database setup.
- Feature tests require the configured TradeMarks test database.
