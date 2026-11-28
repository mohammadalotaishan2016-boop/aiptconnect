# POA — Target Architecture

**This document is the design source of truth** for `Modules/POA`.  
Arabic version: [ARCHITECTURE.ar.md](ARCHITECTURE.ar.md).  
Operational how-to (routes, seeders, troubleshooting) lives in [README.md](README.md).

Court / Legalized wording is locked by tests in  
[`Tests/Unit/POALegalizedCourtWordingTest.php`](Tests/Unit/POALegalizedCourtWordingTest.php) — do not paraphrase it.

---

## 1. Why this exists

The module grew by stacking fixes. That left several competing truths:

- Create stores `rendered_*`, but show/PDF often **re-compose** from live master data
- Applicant EN/AR lives in the form, in module tables, and only EN on `poa_documents`
- Legalized and Signed rules are mixed across seeders, profiles, composer, and display
- Wizard preview HTML ≠ document sheet HTML

Result: hard to reason about “where does this line on the POA come from?”

This architecture locks **one source of truth** and **one render path**.

---

## 2. Locked decisions

### 2.1 Source of truth = frozen document payload

After **create** (or explicit **Regenerate**), the POA document owns everything needed to render:

| Stored on document | Role |
|--------------------|------|
| `applicant_name`, `applicant_name_ar`, `applicant_address`, `applicant_address_ar` | Bilingual party block (AR columns are part of the target model) |
| Pivots (agents, actions, subjects, legal powers, countries) | Scope of the deed |
| `rendered_content_en` / `rendered_content_ar` | Composed legal sections |
| `rendered_html_snapshot` (optional) | User-edited HTML when marked `data-poa-user-edited` |

**Show and PDF read stored composed content** (or the user-edited snapshot).  
They must **not**:

- Re-lookup trademarks / patent / litigation applicants
- Re-run clause seeders / live clause edits into already-issued deeds

**Re-compose only when:**

- Wizard **preview** (not saved yet)
- Explicit **Regenerate**
- First **create** / draft save

This stops court drift and “Arabic wrong on show because lookup ran again” bugs.

```mermaid
flowchart LR
  wizard[Wizard] --> resolve[ResolveApplicant]
  resolve --> compose[Composer]
  compose --> store[poa_documents_pivots_rendered]
  store --> show[Show]
  store --> pdf[PDF]
  preview[Preview] --> compose
```

### 2.2 Applicant: one resolve step before compose

One resolver (dedicated service or a clear method on `POADocumentService`) feeds preview + store.

| Mode | Behavior |
|------|----------|
| **existing** | Load bilingual fields from module by `applicant_id` + `source_module`. **Copy** onto the POA. |
| **new** | Create master applicant via module API first → get `id` → **copy** bilingual fields onto the POA. `applicant_id` required after create. |

Rules:

- Form shape (target): `applicant_name`, `applicant_name_ar`, `applicant_address`, `applicant_address_ar`  
  Short-term: map `*_en` → these names **once** at the HTTP edge (`StorePOADocumentRequest` / preview), nowhere else.
- `applicant_id` on the POA is a **traceability link**, not a live join for rendering.
- **Never** call `POAApplicantLookupService::documentFields()` inside Display on show.
- Stale-id rule: switching to Add new clears `applicant_id` in the UI; server must not accept a leftover id that does not belong to the just-created applicant (exists-in-module alone is not enough long-term).

### 2.3 Type strategies (Signed / Legalized / Draft)

Keep three types; isolate differences — no cross-pollination of legal text.

| Concern | Signed / Draft | Legalized |
|---------|----------------|-----------|
| Layout | `single_column` | `bilingual_table` |
| Clauses | `signedClauses` (Draft copies Signed) | `legalizedClauses` only (court wording) |
| Appointment block | `POAAgentFormatter` from picked agents | `POALegalizedCountryProfile` by template country |
| Wizard | countries + agents steps | template implies country + agents |
| Powers list | plain lines + period | court bullets (`formatCourtPowerBullets`) |

Signed wording must never be “fixed into” Legalized. Legalized wording must never be relaxed to Signed style.

### 2.4 One render pipeline

```mermaid
flowchart TB
  sections[Plain_EN_AR_sections]
  composer[POADocumentComposer]
  display[POADocumentDisplayService]
  sheet[sheet.blade.php]
  pdf[POAPdfRenderer]

  composer --> sections
  sections --> display
  display --> sheet
  sheet --> pdf
```

| Layer | Output |
|-------|--------|
| **Composer** | Plain EN/AR section strings + headers |
| **Display** | HTML only (`formatSection`, sheet) from those strings |
| **PDF** | Same sheet HTML as show |

Target: wizard **preview** uses the same Display/sheet pipeline as show (not a separate `document-body` meaning).

User edit: snapshot with `data-poa-user-edited` wins until Reset / Regenerate.

### 2.5 Service boundaries

| Service | Allowed | Must not |
|---------|---------|----------|
| `POAApplicantLookupService` | Search / find / `documentFields` | Know about POA HTML or clauses |
| `POAApplicantResolver` (new, thin) or DocumentService method | existing vs new → normalized applicant DTO | Touch clauses |
| `POADocumentComposer` | Clauses + placeholders → sections | Applicant lookup on show |
| `POADocumentDisplayService` | Sections → HTML sheet | Re-fetch applicants / re-seed clauses |
| `POADocumentService` | Persist + orchestrate create / sign | Format HTML |
| `POALegalizedCountryProfile` | Appointment text + agent codes per country | Own legal clauses |
| `POAPdfRenderer` | mPDF wrap of sheet | Compose text |
| `POAListFormatter` / `POAAgentFormatter` / Transliterator | Formatting helpers at compose time | Run on show against live master data as source of truth |

### 2.6 Implementation status

The decisions above are implemented:

1. `applicant_name_ar`, `applicant_address_ar`, `rendered_payload` on `poa_documents`  
2. Create stores that payload; show/PDF call `ensureFrozen()` then render stored sections  
3. Display does not call `documentFields()`  
4. `POAApplicantResolver::normalizeFieldNames()` is the only `*_en` map  
5. Wizard preview uses `POADocumentDisplayService::renderFromComposed()` (same sheet as show)  
6. Add new clears `applicant_id` in `StorePOADocumentRequest`  

Legacy rows freeze on first open (one lookup only if Arabic was never stored).  

---

## 3. Where to change X

| Need | Where |
|------|--------|
| Legalized court paragraph text | `Database/Seeders/POAClausesSeeder.php` → `legalizedClauses()` + reseed; protect with `POALegalizedCourtWordingTest` |
| Legal power bullet labels | `Database/Seeders/POALegalPowersSeeder.php` |
| GCC/Egypt appointment lines | `Services/POALegalizedCountryProfile.php` |
| Signed clause text | `POAClausesSeeder.php` → `signedClauses()` |
| How placeholders are filled | `Services/POADocumentComposer.php` |
| How sections become HTML | `Services/POADocumentDisplayService.php` + `Resources/views/documents/partials/sheet.blade.php` |
| Create / sign persistence | `Services/POADocumentService.php` |
| Wizard UI / field names | `Resources/views/wizard/create.blade.php` + `Http/Requests/StorePOADocumentRequest.php` |
| Applicant search across modules | `Services/POAApplicantLookupService.php` |
| Missing Legalized country templates | `php artisan poa:ensure-legalized-templates` (+ `--agents`) |
| Permissions | `Policies/POADocumentPolicy.php` + `POAPermissionSeeder` |

---

## 4. Anti-patterns (do not reintroduce)

1. **Live applicant lookup on show/PDF** as the primary render path  
2. **Re-composing every page view** from current clauses/seeders for issued deeds  
3. **Signed legal text** copied into Legalized (or the reverse)  
4. **Dual field names** (`applicant_name` vs `applicant_name_en`) past the HTTP edge  
5. **`applicant_id` in Add-new** that is only “exists in module” with no link to the create just performed  
6. **Preview one HTML**, show another, with different punctuation/formatting rules  
7. **Commit messages** like `create` / `last` for behavior changes — say *why* (e.g. `fix(poa): freeze rendered content on show`)  
8. **Display rewriting court punctuation** (commas/، → forced periods)  

---

## 5. Current vs target (quick)

| Topic | Current (problematic) | Target |
|-------|----------------------|--------|
| Show page | Often re-composes + may re-lookup AR | Reads frozen `rendered_*` / edited snapshot |
| Applicant AR | Not on `poa_documents`; reloaded or transliterated on the fly | Stored on document at create |
| Add new | Ambiguous: text-only vs API create + leftover id | Always create master row, then copy fields + id |
| Preview vs show | Different blades/pipelines | Same Display sheet |
| Legalized text | Easy to “fix” toward Signed | Locked by seeder + unit tests |

---

## 6. Related files

- Orchestration: `Http/Controllers/POAWizardController.php`, `POADocumentController.php`  
- Compose / display / PDF: under `Services/`  
- Seeders: `Database/Seeders/`  
- Sheet: `Resources/views/documents/partials/sheet.blade.php`  
