# T116a — Client UI Template Modification (Lavender)

Branch: `task/client-ui-lavender`

## Scope
Restyle 5 client pages so they match the templates in `frontend/UI/`, and fix the visible
errors found in those templates so all 5 pages look the same (one header, one rail, one font,
one set of buttons, panels, chips, and tables).

| # | Page | URL | Template |
|---|---|---|---|
| 1 | Dashboard | `/client-dashboard` | `frontend/UI/dashboard_purple.png` |
| 2 | Schedule of Fees | `/client-dashboard/schedule-of-fees` | `frontend/UI/schedule_of_fees_redesign.png` |
| 3 | Quotations | `/client-dashboard/quotations` | `frontend/UI/quotations.png` |
| 4 | POA | `/client-dashboard/poa` | `frontend/UI/poa.png` |
| 5 | Requirements | `/client-dashboard/requirements` | `frontend/UI/requirments.png` |

Visual only. No change to data, API, Supabase, Laravel calls, roles, permissions, or behavior.
Admin pages keep their current look.

## Audit (current state, 2026-12-09)
- `tsc --noEmit`: 0 errors.
- Uncommitted work on this branch already moves 30 client CSS files to shared tokens
  (`var(--client-*)`) defined in `frontend/app/client-theme.css` (scope `.client-app-shell`).
- Those tokens are still teal: `--client-primary: #17a2b8`. The templates are lavender.
- No lavender color exists anywhere in the code yet.
- Card order and labels on the dashboard already match the template
  (`frontend/app/client-dashboard/page.tsx`).

## Design tokens (sampled from the templates)
| Token | Value | Used for |
|---|---|---|
| `--client-primary` | `#8466E7` | header, rail, cards, filled buttons, table header, section headers |
| `--client-primary-hover` | `#7556D9` | hover |
| `--client-primary-active` | `#6247C4` | pressed, focus outline, checkbox/radio |
| `--client-primary-border` | `#C3B5F3` | outlined buttons, input and panel borders |
| `--client-primary-soft` | `#F1EEFA` | chips, row hover, tags, page band |
| `--client-page-bg` | `#F8F7FD` | content area behind panels (new token) |
| `--client-text` | `#000000` | all text on white |
| `--client-on-primary` | `#FFFFFF` | all text on lavender |

Only `client-theme.css` changes value. Every other client CSS file already reads these tokens.
Status chip colors (pending amber, approved green, rejected red, cancelled grey) and the red
PDF icon keep their meaning.

## Shared parts (all 5 pages)
**Header** (lavender, full width)
- Left: white pill logo `ai A P ai T`, thin white divider, `Welcome,` (small) and the user name (bold, white).
- Right: language pill (globe + flag + `English` + chevron), `Customer Service` pill (icon + text),
  thin divider, white avatar circle with initials (lavender text) + chevron.
- Pills: transparent, 1px white border (40% opacity), fully rounded, white text.

**Rail** (lavender, left, ~64px)
- White round toggle button with arrow at the top (→ collapsed, ← expanded).
- Content area: `--client-page-bg`, top-left corner rounded 12px.

**Footer** (dashboard)
- Lavender bar: `AIP&T All rights reserved` left, `Technical Support Services` right, thin dividers.

**Common components**
- Page heading: title 28px bold black, subtitle 14px.
- Panel: white, 1px `--client-primary-border`, radius 10px, header row with bottom border.
- Section header (POA): lavender bar, white bold title + icon, optional white pill button (`Select All`).
- Filled button: lavender, white text, radius 6px. Outlined button: white, lavender border and lavender text.
- Table header: lavender, white uppercase text. Rows white, bordered, soft lavender on hover.
- Chips/filters: rounded pill, soft lavender; selected = lavender with white text.

## Page details
**1. Dashboard**
- White rounded panel holding a 4 × 2 grid of lavender cards (radius 10px, soft shadow).
- Card: top strip `● Tutorial`, center outline circle (1px white) with the label in white bold uppercase,
  bottom darker strip with chat icon + `Chat Us`.
- Responsive: 4 columns desktop, 2 tablet, 1 phone.

**2. Schedule of Fees**
- Heading `Schedule of Fees` + `Download the fee schedule for your region.`
- Panel `Available documents`: 3-column grid of file cards (2 tablet, 1 phone).
- File card: red `PDF` square icon, file name (bold), `PDF document` (small), outlined `Download` button.

**3. Quotations**
- `Fee Selections` panel with `Pricing tier` band (soft lavender), form row, radio cards for class input
  method (selected = lavender border + soft fill), filled `Review Quotation` button.
- Toolbar: search, status chips (All / Pending / Approved / Cancelled / Rejected), sort, country,
  count, outlined `Excel` and `PDF / Print`.
- Lavender table header, action icon buttons (outlined squares), pagination, status color legend.

**4. POA**
- Left column: lavender section headers (Applicant, Services, Countries, Type of POA) with white panels.
- Right column: `Document Preview` lavender header, `Live Preview` pill, zoom and action toolbar.
- Type of POA: radio cards, selected = lavender border + soft fill.

**5. Requirements**
- Heading `Requirements` + subtitle. Filter panel: Service, Country, Procedure, Search.
- Results count + filled `Download all as PDF`.
- Result card: 4px lavender left border, country (bold), service (grey), procedure tag (soft lavender),
  title + bullet list, outlined `Download PDF`.

## Errors found in the templates (fix so all pages match)
1. **Font differs between templates.** Dashboard and Schedule of Fees use a sans-serif font;
   Quotations, POA, and Requirements use Times New Roman. CLAUDE.md requires Times New Roman.
   → Use Times New Roman on all 5 (pending decision D2).
2. **Header differs between templates.** Schedule of Fees has no flag, no Customer Service icon,
   no divider, and no chevron by the avatar. → Use the full header from the Dashboard template on all 5.
3. **Quotations sort select is cut off** (`Created d`). → Give the select a min width so `Created date` fits.
4. **Quotations `Date ↓` header** is mixed case; other headers are uppercase. → Uppercase like the rest.
5. **POA preview empty text wraps one word per line** and is cut off on the right
   (`frontend/app/client-dashboard/poa/page.tsx:330`). → Center the message in the preview area with full width.
6. **Requirements bullet text has a large gap** inside one sentence. → Check list item width/justify; text flows normally.
7. `Manage records` button (Requirements) shows only for administrators (`src/components/ClientManagement.tsx`).
   Correct behavior; restyle only. The black `N` circle bottom-left is the Next.js dev indicator, not app UI.

## Decisions needed before implementing
- **D1. Primary color.** CLAUDE.md says `#17a2b8` is the ONE color for all pages. The templates use
  lavender `#8466E7`. Options: (a) lavender for client pages only, admin stays `#17a2b8`;
  (b) lavender everywhere; (c) keep `#17a2b8` and only copy the layout. CLAUDE.md must be updated for (a) or (b).
- **D2. Font.** Times New Roman (CLAUDE.md, templates 3–5) or the sans-serif from templates 1–2.

## Files to change
- `frontend/app/client-theme.css` — token values, `--client-page-bg`, shared header/rail/panel/chip rules.
- `frontend/src/components/ClientShell.tsx` — header and rail markup if pills/dividers/chevron are missing.
- `frontend/app/client-home.css`, `client-dashboard.css`, `client-card-headers.css` — dashboard cards, footer.
- `frontend/app/schedule-of-fees/schedule-of-fees.css` (+ page) — file card grid.
- `frontend/app/quotations/client-quotation.css`, `quotation.css`, `quotations/page.tsx` — errors 3, 4.
- `frontend/app/client-dashboard/poa/poa.css`, `poa/page.tsx` — section headers, error 5.
- `frontend/app/client-dashboard/requirements/client-requirements.css` — result cards, error 6.
- `CLAUDE.md` design section — only if D1 is (a) or (b).

No inline colors or fonts. Reuse the existing classes in `client-theme.css`; no new duplicate styles.

## Acceptance
- All 5 pages match their template at 1440px, and work at 768px and 390px with no horizontal page scroll.
- Same header, rail, font, buttons, panels, chips, and table header on all 5 pages.
- Errors 1–6 fixed.
- Admin pages unchanged (unless D1 = b).
- `tsc --noEmit` and `npm run lint` pass. No console errors on the 5 pages.

## Decisions applied
- D1 = (a): lavender on client pages only; admin stays #17a2b8. CLAUDE.md updated.
- D2 = Times New Roman on all 5 pages.

## Verification Report
1. **What changed**
   - `frontend/app/client-theme.css`: lavender tokens, new `--client-page-bg`, page padding 28/32px, heading 28px, panel radius 10px.
   - `frontend/app/client-home.css`: header 96px, lavender frame + rounded content area, card height/label size, darker Chat Us strip.
   - `frontend/src/components/ClientShell.tsx`: repaired garbled translations (22 strings, broken since `a48d290`); footer `Technical Support Services`.
   - `frontend/app/schedule-of-fees/page.tsx` + `schedule-of-fees.css`: client view rebuilt as file cards with skeletons (admin view unchanged).
   - `frontend/app/quotations/client-quotation.css`: errors 3 and 4.
   - `frontend/app/client-dashboard/poa/poa.css`: error 5.
   - `frontend/app/client-dashboard/requirements/client-requirements.css`: error 6.
   - `CLAUDE.md`: design rule (client lavender, admin teal).
   - No database, API, or permission changes.
2. **Tests**
   - `tsc --noEmit`: pass (0 errors).
   - All 6 changed CSS files parse (postcss).
   - Dev server: compiled global CSS contains the new tokens. The 5 pages redirect to login without a session (expected).
   - `npm run lint`: cannot run, no ESLint config in the repo (pre-existing).
3. **Database**: not touched.
4. **Open**
   - Visual check of the 5 pages while logged in as a client.
   - Error 1 (font) fixed by rule: Times New Roman everywhere.

## T116b: Login redesign (template `frontend/UI/login_redesign.png`)
- New circles logo `frontend/public/images/aipt-circles-logo.svg`, used on login and in the client header (white pill + divider).
- `frontend/app/login/page.tsx`: centered card, SVG icons, footer under the card; no logic change.
- `frontend/app/login/login.css`: rewritten, tokens from `client-theme.css` (`.login-page`).
- Verified: `tsc --noEmit` pass; Playwright screenshots at 1440, 768, 390 px; no horizontal scroll; validation state checked.
- Update: every sign-in page (register, forgot password, OTP, invite, change password, waiting) uses the same card through
  `frontend/src/components/AuthCard.tsx` and `frontend/app/auth-centered.css`. Screenshots at 1440/768/390 px: no horizontal scroll.
