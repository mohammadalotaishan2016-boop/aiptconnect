# T15a — Tenant (Client) Quotations: UI Polish

## Goal
Fix the UI of the client quotations page (`/client-dashboard/quotations`, which re-exports
`/quotations`): modals, table, pagination, buttons, and the PDF invoice. **UI only:** no API,
database, Edge Function, business-logic, or data changes.

## Scope
| Area | File(s) |
|---|---|
| Page markup (class names only, no logic) | `frontend/app/quotations/page.tsx` |
| Shared quotation styles | `frontend/app/quotations/quotation.css` |
| Client-page overrides | `frontend/app/quotations/client-quotation.css` |
| Pagination component styles | `frontend/src/components/TablePagination.tsx` (styles only, if needed) |
| PDF invoice / print view | `frontend/app/invoice/quotation-document.css` |

## Audit findings (2026-12-02)
1. **Success modal ("Quotation successfully created")**: no inner padding. `.quotation-dialog.compact{padding:0}`
   beats `.quotation-success{padding:28px}` on specificity, so the heading and text touch the card edge.
2. **Modal buttons too small**: `.modal-actions button{height:34px;font-size:10px}` (quotation.css ~L112)
   applies to every modal, so the "Create another quotation" text is unreadable.
3. **Colors are not consistent**: quotation.css still has the old indigo and navy palette (`#5365d9`, `#3d4cbb`,
   `#3f49a6`, `#11163d`, `#eef0ff`), which client-quotation.css only partly overrides.
   This breaks the "one primary color #17a2b8" rule.
4. **Fonts are not consistent**: inputs and selects use `Inter, Arial`. The design system requires Times New Roman.
5. **Table**: row height and padding are uneven, the action buttons are cramped, and the status pill
   styles are duplicated. The "Cancelled" status has no pill style.
6. **Pagination**: the footer layout does not match the toolbar or card spacing, and it wraps badly on mobile.
7. **PDF invoice**: uses Arial and `#19adc1` (instead of `#17a2b8`). Its spacing and table borders need tidying.
   The company letterhead, office footer, QR code, and signature layout stay exactly as they are.

## Plan
1. **Modals** (success, delete, view, fee confirm, invoice):
   - Give `.quotation-success` correct inner padding, a readable heading, and a reference line.
   - Use one button size for all modals: 40px high, 14px text, primary `#17a2b8`, outline secondary.
   - Stack the buttons full-width on phones.
2. **Buttons**: one style set (primary, outline, danger, icon-only) in quotation.css. Remove the duplicate
   and conflicting button rules. Add visible focus rings.
3. **Table**: even row height, sticky header with the primary color, aligned action buttons, a status pill
   for Cancelled, a row hover state, and horizontal scroll inside the card (not the page) on small screens.
4. **Pagination**: aligned with the card padding. Compact on mobile (Prev / Page X of Y / Next).
5. **Colors and fonts**: replace leftover indigo and navy with the `#17a2b8` palette. Use Times New Roman
   for inputs and selects. Use CSS variables only, no new inline colors.
6. **PDF invoice**: Times New Roman (see open question), `#17a2b8`, tidy table borders and spacing,
   print-safe page breaks.

## Out of scope
- Any change to quotation data, pricing, approval flow, API routes, Supabase, or the Laravel code.
- The admin quotation logic. Admin views share the CSS and get the same visual fixes, but no behavior changes.

## Decisions
- PDF invoice font: **Times New Roman** (approved 2026-12-02).

## Verification
- `npm run build` (frontend) passes.
- Existing UI checks: `scripts/client-quotation-browser-check.cjs`, `scripts/quotation-pdf-check.cjs`.
- Manual check at 390 px, 768 px, and 1440 px: success modal, delete modal, view modal, table, pagination, PDF.

## Status
Done 2026-12-02 on branch `task/t15a-tenants-quotations`.

### Changes
- `frontend/app/quotations/quotation.css`: adds a "T15a" style layer at the end (modals, buttons, success dialog, table, brand colors, fonts, mobile).
- `frontend/app/quotations/client-quotation.css`: black modal text, centered action icons, hover and disabled states, compact mobile pagination.
- `frontend/app/invoice/quotation-document.css`: Times New Roman, `#17a2b8`, consistent table borders and row striping.
- `frontend/app/quotations/page.tsx`: no changes (the CSS fixes were enough).

### Results
- `tsc --noEmit`: clean. `npm run build`: passed.
- `client-quotation-list-regression.cjs`: passed.
- `quotation-pdf-check.cjs`: fails the fee-header count (7 vs 8). This is pre-existing: it fails the same way without the T15a changes.
- Visual check of the success modal and pagination at 1280 px and 390 px: correct padding, readable buttons, stacked buttons on mobile.
- Not done: a sticky header that pins while scrolling a tall table. It only takes effect if the table wrapper has a max height.
