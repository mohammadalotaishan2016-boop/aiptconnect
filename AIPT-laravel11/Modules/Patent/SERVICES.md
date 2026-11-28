# Patent module — Services

Single place for everything about moving the Patent controllers' database code into services:
conventions, the controller → service map, behaviour notes, known issues found on the way, and tests.
Add new service-related notes to this file (do not create a separate md per change).

- Branch: `refactor/patent-services` (created from `origin/test`). Open the PR against `test`.
- Last update: 2026-10-13

---

## 1. Goal

Controllers only handle HTTP: read the input, validate, check permissions, call a service, return a view / redirect / JSON.
All queries (`DB::`, Eloquent) and business rules live in `Modules/Patent/Services`.

The move is a **refactor**: routes, views, responses and messages stay the same. Bug fixes, validation changes and
permission changes are separate commits (see [Known issues](#5-known-issues-found-during-the-refactor-not-fixed)).

## 2. Conventions

| Rule | Example |
|---|---|
| One concrete service per controller, no interfaces (same style as the existing services) | `ClientTypeController` → `ClientTypeService` |
| Queries are moved as-is; `DB::table` is allowed inside services for now | — |
| A service never calls `auth()`, `request()` or `session()`; the controller passes what it needs | `$service->create($data, $request->user())` |
| Up to 3 fields → explicit parameters; more → `$request->only(self::FIELDS)`; never `$request->all()` (exception: OfficialFee, see below) | `$request->only(['service_name', 'description', 'table_type'])` |
| Short method names | `all`, `find`, `create`, `update`, `delete`, `filterOptions` |
| Types and return types on every method | `public function find(int $id): ?object` |
| Structured logs | `Log::info('Client type created', ['name' => $name, 'by' => $user->name])` |
| Filters keep the old `$request->filled()` behaviour | controller: `array_filter($request->only([...]), fn ($v) => filled($v))`, service: `isset($filters['x'])` |
| Validation, permission checks, file uploads, PDF/Excel building stay in the controller | — |
| ~~Transactions move with the queries as `DB::transaction(fn () => ...)`~~ — replaced on 2026-10-14 by explicit transactions (below) wherever a try/catch was moved | — |

**From 2026-10-14 — move the code as-is, only reorganise it** (applied to AnnualFee, AnnualFeeManagement, Application,
and to every try/catch that was still left in the controllers done before):

| Rule | Example |
|---|---|
| Copy the original lines; same calls, comments, messages and log text. No rewrites | `findOrFail` stays `findOrFail`; `$id` passed as-is (no `(int)` cast) |
| Keep explicit transactions | `try { DB::beginTransaction(); … DB::commit(); } catch (\Exception $e) { DB::rollBack(); … }` in the service |
| **No `try/catch` left in the controller.** The whole block (with its `Log::error`) moves to the service; the service returns a result and the controller maps it to the same redirect / JSON | service: `return ['success' => false, 'error' => $e->getMessage()];` · controller: `if (! $result['success']) return back()->with('error', '…: ' . $result['error']);` |
| Result shape: `true/false` when the controller only needs success; otherwise `['success' => bool, 'reason' => …, 'error' => …, <data>]` — `reason` = expected outcome (`not_found`, `duplicate`, `paid`, `locked`…), `error` = caught exception message | `['success' => true, 'id' => $deadlineId]` |
| An existing service method that other code or tests call keeps its contract; a `tryX()` wrapper holds the controller's old try/catch | `trySendNotifications()` wraps `sendNotifications()` |
| Lines that are not database code stay in the controller (validation, `$validated[...] = …`, `auth()->id()`, building messages) and their values are passed in | `$this->service->markAsPaid($deadline, $validated, auth()->id())` |
| Near-duplicate methods are noted, not merged, when their code differs at all | `AnnualFeeService::generateAnnualFeeDeadlines` vs `generateDeadlinesForPatent` |

## 3. Controller → service map

### Done

| Controller | Service | Notes |
|---|---|---|
| ClientTypeController | `ClientTypeService` | |
| ServiceTypeController | `ServiceTypeService` | |
| RequestController | `PatentRequestService` | Named to avoid confusion with `Illuminate\Http\Request`. The form field `id_type` is mapped to `table_id` in the controller. |
| CountryDeadlineController | `CountryDeadlineService` | `update()` has no route; the page uses `updateDeadline()`. 2026-10-14: back to two methods as in the original — `update()` sets `updated_at`, `updateDeadline()` (with the moved try/catch) does not; original log lines restored in the controller. |
| RequirmentController | `RequirementService` | Editing a requirement sends it back to `pending`. |
| StatusController | `StatusService` | Statuses (`pt_methodes`) and their per-country `pt_country_deadlines` rows. 2026-10-14: store / update / destroy try/catch moved into the service with explicit transactions; original log lines restored in the controller. |
| ProcedureController | `ProcedureService` | Includes consolidation. Permission middleware is active here. 2026-10-14: consolidation try/catch (with its logs) moved into the service, explicit transaction. |
| AssociateController | `AssociateService` | Consolidation has a critical bug (P-09). `sendEmail` stays in the controller. 2026-10-14: consolidation try/catch moved into the service as in the original (incl. `dd($e)`, P-11). |
| ApplicantController | `ApplicantService` | 2026-10-14: consolidation try/catch moved into the service as in the original (incl. `dd($e)`, P-11). |
| ClientController | `ClientService` | `sendEmail` stays in the controller. 2026-10-14: consolidation try/catch moved into the service as in the original (incl. `dd($e)`, P-11). |
| TeamController | `TeamService` | Members (department 1) and method/country filters. |
| StaffWorkController | `StaffWorkService` | PDF generation stays in the controller. |
| DashboardController | `DashboardService` | Manager counts; team scope, deadlines and applications for team users (role 9). |
| DesignReportController | `DesignReportService` | DataTables / Excel / PDF building stays in the controller. 2026-10-14: the Excel / PDF exports ran `->get()` on the service's query inside the controller; they now call `rows()` (same query). The DataTables page still passes the query object to `DataTables::of()` (the library needs it for paging). |
| SearchController | `SearchService` | Search page and PDF/Excel exports share one query (`exportResults` adds the notes). |
| OfficialFeeController | `OfficialFeeService` | Takes `$request->all()`: the due-date and penalty builders read many nested keys. 2026-10-14: create / update / delete return a result (invalid config → `reason 'invalid'`); previews through `tryPreviewDueDates()` / `tryPreviewPenalty()`. |
| PatentTransactionController | `PatentTransactionService` | CRUD, `role_ranks` approval chain, PT and accounting approvals. 2026-10-14: the 8 try/catch blocks moved into the service with explicit transactions; in `create` / `update` the preparation stays **before** the try, as in the original (an error there is a 500 again). The exchange-rate calls moved too (`fetchCurrencies()`, `exchangeRate()`), since no try/catch may stay in the controller. |
| PatentTransactionReportController | `PatentTransactionReportService` | All statistics / forecasting helpers moved too. |
| DesignController | `DesignService` | 2026-10-14: `update` / `updateCountryDetails` use explicit transactions with the try/catch inside the service, and the note is handled like in ApplicationController: the controller's `noteFromRequest()` (validation + file) is passed as a callable and called **inside** the transaction at the original point; the service writes the "Notes" row and then its log line. |
| PatentNotificationController | `PatentNotificationReadService` (existing) | Added `findEvent`, `getReadsByEventGroupedByRole`. |
| ApplicationChangeController | `ApplicationChangeService` (existing) | Added `findApplication`, `getFilterOptions`, `getTopApplications`, `findChange`, `getRecentChanges`, `compareVersions`. 2026-10-14: `changeDetails` uses `tryChangeDetails()` (original untyped `findOrFail`, so a non-numeric id is a 404 again). |
| DeadlineController | `DeadlineService` (new) | Owns the `notifyFromHistory` call after "mark done". |
| AnnualFeeController | `AnnualFeeService` (existing) | 2026-10-14, as-is rules. No try/catch left. The generator moved as `generateAnnualFeeDeadlines` (near copy of `generateDeadlinesForPatent`, which also writes `client_confirmation_status` / `reminder_sent_count` with their default values). The try/catch around `processClientConfirmation` / `createInstallmentPlan` was removed: those service methods already catch every exception, so it was never reached. |
| AnnualFeeManagementController | `AnnualFeeManagementService` + `AnnualFeeYearGenerator` (existing) | 2026-10-14, as-is rules. 20 try/catch blocks moved. `store` / `bulkStore` take `$request->only(STORE_FIELDS / BULK_STORE_FIELDS)`; `autoCalculation`, `graceForSubmittedDue`, `calculationDetailsFor` moved to the service. The year-run lock moved into `AnnualFeeYearGenerator::tryExecute`. |
| ApplicationController | `ApplicationService` (new) | 2026-10-14, as-is rules; P-01 / P-02 / P-05 / P-13 kept as they were (P-01 fixed 2026-10-18). Blocks the controller had twice with the same code are written once: list query (index / myindex), list filters + search (ajax / myajax), sub-applications, application with oldest priority (3×). **Note inside the transaction:** the old `fileUploadPost()` is split — the controller keeps `saveNoteFile()` (validation + storing the file in `public/PT_files`) and passes it to `update()` / `updateCountryDetails()` as a callable; the service calls it at the same point inside the transaction and writes the "Notes" history row, notification and log line itself (`addNote`). So an invalid note still rolls the whole update back with "Error: …". The assignee loops use `$assignedUserId` (they used `$userId`, which is now the logged-in user and is used after the loop). The Excel file is read in the controller; the rows go to `importRows()`. |
| ComprehensiveAnnualFeeController | `ComprehensiveAnnualFeeService` (existing) | 2026-10-14, as-is rules, **no tests on purpose** (user's decision): the controller is **not routed** — `Routes/annual_fees_routes.php` is never loaded — and its queries use tables that may not exist (`pt_annual_fee_rules`, `pt_annual_fee_waivers`, `pt_annual_fee_installments`, `pt_annual_fee_notifications`). Queries + 11 try/catch moved; the existing service methods kept their contract and got `tryX()` wrappers; the dashboard stats moved as `getDashboardStats()`. The rule form fields are read once in the controller (`ruleData()`, also used by update). The export still uses each filter key as a column name (as before). |
| PatentController | `PatentTicketService` (new) | 2026-10-14, as-is, **no tests on purpose**: not routed, its views (`patent::tkts.*`) do not exist and the list joins columns `pt_patent_tkts` may not have (`service_type_id`, `assigned_to`). |
| LocaleController | — | No queries; nothing to do. |

**No controller of the module has a `try/catch` or a query left** (checked 2026-10-14; `Currencies::all()` in
OfficialFeeController is a fixed list in code, not a query).

## 4. Behaviour notes

The refactor keeps behaviour. The first pass (2026-10-12/13) had a few intentional differences; under the as-is rules
of 2026-10-14 most of them were taken back:

1. **Logs** use the structured format in the methods refactored on 2026-10-12/13. *Restored to the original log lines*
   where a try/catch was moved on 2026-10-14 (Status store / update / destroy, CountryDeadline update / updateDeadline).
2. ~~**Country deadlines:** `updateDeadline` now also sets `updated_at`.~~ **Reverted 2026-10-14** — as in the original.
3. ~~**Transactions update:** an error while applying an approve/reject decision redirects back with an error message
   instead of a 500 page.~~ **Reverted 2026-10-14** — the preparation is before the try again, so it is a 500 as before.
4. ~~**Design update / country details:** the note and attachment are validated and stored before the database
   transaction.~~ **Reverted 2026-10-14** — validated and stored inside the transaction at the original point.
5. **`debugApprovalWorkflow`** uses the same approval-sequence method as `edit`, so an empty `role_ranks` no longer
   crashes it. (Not touched on 2026-10-14.)
6. The bodies of the services written on 2026-10-12/13 still use small helpers (e.g. `addHistory`, `linkedIds`) and
   typed parameters from that first pass; the SQL is the same.
7. **`int $id` in the controllers (review item 5, 2026-10-19; middleware since 2026-10-20).** The first pass typed
   about 40 actions in 12 controllers (`$id` → `int $id`), so a non-numeric id became a TypeError (500) instead of an
   empty result. Decision: **keep the types** and check, once on the Patent route group in `Routes/web.php`, the
   parameters that int-typed actions use: `id`, `country_id`, `client_type`, `method_id`, `applicationId` → digits only,
   otherwise 404 before a controller runs.
   - 2026-10-19 this was `->where([...])` on the group. On 2026-10-20 (second review) the user chose **one reusable
     middleware** instead, `numeric.ids` (`app/Http/Middleware/EnsureNumericIds.php`, alias in `app/Http/Kernel.php`),
     because the same check is also needed on form fields (merge ids, below) and later in other modules
     (TradeMarks and the legacy controllers have the same merge code). Route parameter → 404; form field → back
     with an error (JSON → 422); a field that is not sent is skipped (`required` stays in the validation); every
     rejection is logged (warning).
   - `applicationId` was wrongly listed here as "no int-typed action": `compareVersions(int …)` (new in this branch),
     `getChangeStatistics(int …)` and `getApplicationChanges(int …)` are typed, so a non-numeric id was a 500. It is
     checked now (second review, Low).
   - `patentId`, `transactionId`, `changeId` are not checked (checking `changeId` would replace
     ApplicationChangeController's own 404 JSON — caught by `ApplicationChangeTest`). `{locale}` / `{reportType}` are
     text.
   - **Merge forms (second review, High).** The 4 consolidate POST routes also run
     `numeric.ids:target_client_id,source_client_ids` (procedures: `target_procedure_id,source_procedure_ids`). Before,
     target `5` + source `5abc` passed `exists:` (MySQL reads `'5abc'` as 5; `strict => false`), passed the loose
     `in_array` (PHP 8 compares `"5"` and `"5abc"` as strings) and the service deleted the kept row 5. The services are
     only called from these 4 routes.
   Tests: `RouteConstraintTest`, `ApplicantClientAssociateTest::test_merges_reject_non_numeric_ids`,
   `ProcedureTeamTest::test_procedure_consolidation_rejects_non_numeric_ids`.

## 5. Known issues found during the refactor (not fixed)

They exist in the original code and were moved as-is. Fix each one in its own commit.

| ID | Where | Problem |
|---|---|---|
| P-01 | `ApplicationService::store` (was `ApplicationController::store`) | **Critical — fixed 2026-10-18.** Used the leaked loop variable `$id` as an application id and deleted the country rows of an unrelated application. The "remove unselected countries" block was removed (a new application has nothing to remove); test `test_store_keeps_the_countries_of_other_applications` (fails without the fix). |
| P-02 | `ApplicationController::editCountryDetails`, `DesignService::countryDetailsPageData` | Inserts a `pt_messages` reminder per deadline on every page view (duplicates). |
| P-03 | Route `transactions.acc_reject` | Points to `accreject`; the method is `acc_reject`. |
| P-04 | Most controllers | Permission middleware is commented out. |
| P-05 | `ApplicationController::updateCountryDetails`, `DesignService::updateCountryDetails` | Reads `Periority_date` (typo); date type "Periority" may fail and roll back the save. |
| P-09 | `AssociateService::consolidate` | **Critical.** Merging is intended (keep the correct associate, move the links of the wrong one, delete the wrong one), but the code validates, reads and **deletes** in `pt_applicants` instead of `pt_associates`: the wrong associate stays, and the applicant with the same id is deleted (in production its `pt_applicants_fks` links go with it: ON DELETE CASCADE). **Fixed 2026-10-18:** validation, reads and delete use `pt_associates`; log / message use `associate_name`; redirect to `patent.associates.index`. Before the delete, the merged ids are also moved in every other `associate_id` column (`pt_country_details_tkts`, `pt_patent_tkts`, `pt_design_tkts`, `pt_copyright_tkts`, `pt_utility_model_tkts`, `pt_annual_fee_deadlines`; their foreign keys are ON DELETE SET NULL, so they would have been cleared). Test `test_associate_consolidation_moves_links_and_deletes_sources` (fails without the fix). |
| P-10 | `AssociateController::sendEmail`, `ClientController::sendEmail` | `App\Mail\GeneralEmail` / `App\Mail\GenericMail` do not exist → 500. |
| P-11 | Client / applicant / associate consolidation | **Fixed 2026-10-18.** `dd($e)` in the catch block (stopped the request before the rollback and the error log); the applicant success message read `client_name` on an applicant row (500 after the merge was saved). The three `dd($e)` are removed, the applicant message and log use `name`. Test `test_applicant_consolidation_moves_links_and_deletes_sources` (fails without the fix). The associate message is part of P-09. |
| P-12 | `DesignService::create` | The "Created" history row uses the leaked loop variable `$id` instead of the new design id. |
| P-13 | `DesignService::update` | Deletes `pt_assigneds_fks` by `table_id` only (no `table_type`), so assignees of other records with the same id are deleted. |
| P-14 | `DesignController::ajax` | Uses route names `patent.designs.show/edit`; the real names are `patent.design.*`. |
| P-15 | `DeadlineService::tableRows` (`deadlines/ajax`) | Joins columns `pt_patent_tkts` likely does not have, reads an unselected `done_by`, renders `patent.deadlines.partials.table` (missing `::`). |
| P-16 | `RequirementService::create` | `pt_requirments` has no `added_by` column (in the production structure), so storing a requirement fails. |
| P-17 | `DesignService::createTransaction`, `syncToTransactions` | Design transactions are written to `pt_transactions` with `patent_id` = design id, but `patent_id` has a foreign key to `pt_patent_tkts`: the insert fails, or links the transaction to an unrelated patent with the same id. |
| P-19 | `ClientController::create` (`/patents/clients/create`) | The view `patent::clients.create` does not exist. |
| P-20 | Views `transactions/role-dashboard`, `pending-for-role`, `waiting` | Link to route `patent.tickets.show`, which does not exist → the page fails as soon as it lists a transaction. |
| P-21 | `OfficialFeeRule::getMonthNameAttribute` (from commit `57e55c1c`) | `$month = $this ?? $this->due_date_month;` uses the model itself as the month → "could not be converted to int" wherever `month_name` is read (e.g. `official-fees/api/by-country-type`). |
| P-22 | `official_fees/partials/due_date_rules_form.blade.php` line 14 (from commit `57e55c1c`) | An HTML comment `<!-- … -->` inside `@php` is a PHP syntax error → the official fee create / edit / show pages return 500. |
| P-23 | `AnnualFeeService::exportDeadlines` (was `AnnualFeeController::export`) | `->when($request->filled('status'), function ($query, $status) …)` passes the **boolean** from `filled()` to the closure, so the filter is `status = 1` / `country_id = 1` / `due_date >= 1` instead of the chosen value. |
| P-24 | `AnnualFeeService::store`, `update` (status change), `markAsPaid` | Write `pt_patent_tkts.next_annual_fee_date`, `annual_fee_year`, `annual_fee_status`, `total_annual_fees_paid`, `last_annual_fee_paid_date`. No migration creates them and they are missing in `aipt`, so these actions always fail and roll back with an error. |
| P-25 | `AnnualFeeController::index` (`/patents/annual-fees`) | The view uses `$stats`, which the controller never passes → "Undefined variable $stats" (500). |
| P-26 | `AnnualFeeController::store` | No duplicate check (same patent + country + fee year), while the generator does check. |
| P-27 | `AnnualFeeService::createInstallmentPlan` | Reads `$installment['number']`, which the validation does not require → "Failed to create installment plan" when it is not sent. |
| P-28 | `AnnualFeeService::markAsPaid` | Reads `$validated['transaction_reference']` / `['notes']` directly; when a field is not sent at all → error (the page form always sends both). |
| P-29 | Route `GET annual-fees/{id}/mark-paid` | Calls `markAsPaid`, which validates POST fields → every GET redirects back with validation errors. |
| P-31 | `AnnualFeeManagementService::recordPayment` (route `annual-fees-management/{id}/payment`) | Inserts `status`, `is_verified`, `payment_reference`, `transaction_id` into `pt_annual_fee_payments`; these columns are missing in `aipt` → "Error recording payment: … Unknown column" (500). |
| P-32 | `annual_fees/management/show.blade.php` line 894 | Reads `$payment->status` (same missing column) → the deadline page fails (500) as soon as the deadline has a payment. |
| P-30 | `pt_annual_fee_rules`, `pt_fee_waivers` | Missing in `aipt` → generate-all and approve/reject waiver always fail there with an error flash. |
| — | Route `patent.applications.getData` (`applications/get-data`) | `ApplicationController::getData` does not exist. |
| — | Route `patent.requests.show` | `RequestController::show` does not exist. |
| — | Route `patent.teams.show` | `TeamController::show` does not exist. |
| — | Client types page JS | Sends no `Accept: application/json` and ignores `response.ok`; adding a FormRequest needs a JS change too. |

### 5.1 Planned fixes — ON HOLD (2026-10-13)

Agreed plan, **postponed**: do not apply until it is requested. Each fix = its own commit + a test that proves it,
then mark the issue as fixed in the table above and add a Changelog line.

**Group 1 — critical, small**

| ID | Location | Change |
|---|---|---|
| P-01 | **Done 2026-10-18.** `ApplicationService::store` (moved from `ApplicationController::store`, lines ~899-921) | Remove the "Handle countries (add new ones, remove unselected)" block that reads/deletes `pt_country_fks` and `pt_country_details_tkts` with the leaked `$id` (a new application has nothing to remove; with `$ticketId` it would be a no-op). Keep the following loop that tracks the added countries. |
| P-09 | `AssociateController::consolidateassociates` (validation, redirect, message, `dd`) and `AssociateService::consolidate` | Keep the merge as the business wants it (keep the correct associate, move the links, delete the wrong one) but on the right table: `exists:pt_associates,id` in validation; read / delete in `pt_associates`; names from `associate_name`; redirect to `patent.associates.index`; message "… associates into '…'"; remove `dd($e)`. `pt_associates_fks` update stays. **Open question:** also move `pt_country_details_tkts.associate_id` from the merged associates to the kept one (recommended). **Done 2026-10-18** — decision: yes, and all the other `associate_id` columns too (see the P-09 row in section 5). |
| P-12 | `DesignService::create`, the "Created" history insert | `'table_id' => $ticketId` instead of the leaked `$id`; remove the KNOWN BUG comment. |
| P-13 | `DesignService::update` (assignees delete) **and** `ApplicationController::update` line ~1854 (same bug) | Add the table type to the delete: `->where('table_type', self::TABLE_TYPE)` / `->where('table_type', self::tableType)`. |
| P-03 | `Routes/web.php` line 378 | Method `'accreject'` → `'acc_reject'` (URL and route name unchanged). |

**Group 2 — broken pages**

| ID | Change |
|---|---|
| P-11 | **Done 2026-10-18.** Remove `dd($e)` in client / applicant consolidation; applicant success message uses `name` instead of `client_name`. |
| P-14 | `DesignController::ajax`: route names `patent.design.show` / `patent.design.edit`. |
| P-05 | Use `priority_date` instead of `Periority_date` (confirm the column name first). |
| P-02 | Insert the deadline reminder only when the same reminder does not exist yet (Application and Design country-detail pages). |
| P-10 | Create one Mailable (+ view) in `app/Mail` and use it from both `sendEmail` actions. |
| P-15 | Check whether `deadlines/ajax` is used; remove the route if not, otherwise fix the query and view name. |
| — | `patent.requests.show`: remove the route or add the page. |

**Needs a decision first:** enabling permissions (P-04), client-types FormRequest + JS, deleting `PatentController`,
MyISAM clean-up in the two unit tests (section 6.3).

## 6. Tests

Results of the run on the normal database `aipt` (2026-10-13). Row counts of all touched tables were identical before
and after the run, and `migrations` did not change.

| Test | Covers | Result on `aipt` |
|---|---|---|
| `Tests/Feature/ClientTypeServiceTypeTest.php` | client types + service types | ✔ 2 tests, 27 assertions |
| `Tests/Feature/RequestCountryDeadlineTest.php` | requests + country deadlines | ✔ 2 tests, 33 assertions (2026-10-14: + `updateDeadline` leaves `updated_at` alone, as in the original) |
| `Tests/Feature/RequirementStatusTest.php` | requirements (list, edit, approve, delete) + statuses and their country deadline rows | ✔ 3 tests, 46 assertions · 1 skipped (store: P-16) |
| `Tests/Feature/ProcedureTeamTest.php` | procedures (CRUD, filter, by method, consolidation, non-numeric merge ids) + teams | ✔ 5 tests, 63 assertions (2026-10-20) |
| `Tests/Feature/ApplicantClientAssociateTest.php` | applicants (incl. consolidation since P-11), clients (incl. consolidation), associates (incl. consolidation since P-09), non-numeric merge ids rejected for all three | ✔ 7 tests, 93 assertions (2026-10-20) |
| `Tests/Feature/DashboardStaffWorkSearchTest.php` | manager / team dashboards, staff work (+PDF), search (+Excel) | ✔ 6 tests, 41 assertions |
| `Tests/Feature/OfficialFeeTest.php` | official fee CRUD, propagation, rules for an application, previews | ✔ 3 tests · ✘ 2 tests, caused by P-21 and P-22 (not by the refactor) |
| `Tests/Feature/TransactionAndReportTest.php` | transactions (store, approvals, client, delete, role pages) + reports and exports | ✔ 15 tests, 113 assertions (2026-10-14: + exchange-rate endpoints with `Http::fake` — success, API failure, exception; + an error in the update preparation is a 500 again) |
| `Tests/Feature/DesignTest.php` | design CRUD, country details update, transactions page, report (+PDF) | ✔ 7 tests, 76 assertions · 1 skipped (local only, see below) (2026-10-14: + an invalid note rolls back both updates) |
| `Tests/Unit/DeadlineServiceTest.php` | `openDeadlines`, `markDone`, `filterOptions` (notification service mocked) | ✔ 6 tests, 26 assertions |
| `Tests/Unit/PatentNotificationReadServiceTest.php` | `findEvent`, `openEvent`, `getReadsByEventGroupedByRole` | Not run on `aipt` (MyISAM, see 6.3) |
| `Tests/Unit/ApplicationChangeServiceTest.php` | the 6 new `ApplicationChangeService` methods | Not run on `aipt` (MyISAM, see 6.3) |
| `Tests/Feature/AnnualFeeTest.php` | annual fee deadlines: pages, store / update / destroy, mark paid, installment, waivers, export, generate-all (P-24 / P-30 branches checked both ways) | ✔ 6 tests, 51 assertions — same result on the original and the new controller (2026-10-14) |
| `Tests/Feature/ApplicationChangeTest.php` | change details: existing change, missing / non-numeric id (404) | ✔ 2 tests, 17 assertions (read-only on `pt_application_changes`) |
| `Tests/Feature/ApplicationTest.php` | application lists + DataTables (search, verify / client filters, sorting, my applications), store (incl. "validation" route mapping), update + note (incl. rollback on an invalid note, file upload), country details update + step log + note rollback, sub-application, verify, show, service data of the edit pages, destroy, Excel import, P-01 (store leaves other applications' countries alone) | ✔ 8 tests, 84 assertions · ↩ 1 skipped locally (2026-10-19, after the `"Validation"` key was removed from `lang/en.json` again, see below; with the key: 93 assertions, no skip) — same result on the original and the new controller (2026-10-14). Notifications mocked; deletes its `pt_application_changes` / `pt_step_logs` (MyISAM) rows by its own user in `tearDown` |
| `Tests/Feature/RouteConstraintTest.php` | id parameters of int-typed actions must be digits — `numeric.ids` middleware (non-numeric → 404 on 13 controllers incl. `{applicationId}`, numeric still reaches the action, `{locale}` unchanged) | ✔ 2 tests, 3 assertions (2026-10-20) |
| `Tests/Feature/AnnualFeeManagementTest.php` | management pages, store + duplicate, bulk store (skips existing years), update, destroy (paid / missing), toggle closed, confirmation, payment, transaction, bulk action, export, JSON endpoints | ✔ 5 tests, 76 assertions (2026-10-14). Before P-31 / P-32 were found, both the original and the new controller failed the same 2 checks at the same lines; the test now checks those branches both ways. Deletes the `pt_annual_fee_history` (MyISAM) rows its own user wrote in `tearDown` |

How the tests work:

- They extend `Tests\TestCase` (not the Patent `TestCase`, which runs migrations).
- `setUp` starts a transaction, `tearDown` rolls it back. No `RefreshDatabase`, no `migrate` → no migration reset.
  The newer Feature tests use the shared helper `Tests/Concerns/RollsBackDatabase.php`.
- A test is **skipped** (not failed) when one of its tables is missing.
- Feature tests turn off the IP allow-list (`config(['access_control.enabled' => false])`). Procedure tests also turn off
  the permission middleware; transaction tests create the permissions they need inside the transaction.
- `TransactionAndReportTest` deletes the `pt_transaction_audits` rows written by its own user: every PatentTransaction
  save writes one (trait `TransactionAuditable`), and that table is MyISAM.
- Not covered on purpose (known issues): `DeadlineService::tableRows` (P-15), accounting reject (P-03), role-dashboard
  page (P-20), `sendEmail` (P-10), clients create page (P-19),
  design ajax (P-14), design transactions create/sync (P-17), design report Excel (calls `exit`).
- **Local only:** the application create / edit / country-details pages and the design country-details page print
  `__('Validation')`. With Docker on Windows the file system is case-insensitive, so this loads
  `lang/en/validation.php` and returns an array, and the page fails. On Linux it returns the string. The tests skip
  themselves in that case. A `"Validation": "Validation"` entry in `lang/en.json` avoids it, but it was only a local
  workaround and was removed on 2026-10-19 (review item 8). JSON files cannot hold comments, so this note is the record.

### 6.0 Controller check — no SQL left

On 2026-10-13 the 22 refactored controllers were searched for `DB::`, `Schema::`, model classes, raw SQL, query builder
calls and `save()/update()/delete()` on models: **none left**. The only database access that remains in them is validation
rules (`exists:`, `unique:`, `Rule::unique(...)->where(...)`), which belong to validation (a FormRequest later), not to services.

### 6.1 Running in Docker

`phpunit.xml` sets `APP_ENV=testing`, so Laravel loads `.env.testing`, which has no `DB_HOST`. Inside the app container
the host then falls back to `127.0.0.1` → `SQLSTATE[HY000] [2002] Connection refused`.
Pass the database settings to the command instead of editing `.env.testing` (it is tracked in git):

```powershell
cd "D:\AIP&T"
$db = "-e","DB_HOST=mysql","-e","DB_PORT=3306","-e","DB_DATABASE=aipt","-e","DB_USERNAME=<user>","-e","DB_PASSWORD=<password>"
docker compose exec -T @db app vendor/bin/phpunit --testdox Modules/Patent/Tests/Unit/DeadlineServiceTest.php
```

Use the same `DB_USERNAME` / `DB_PASSWORD` as in `.env`. For the dedicated test database use `DB_DATABASE=aipt_testing`.

### 6.2 Do not run the whole folder

Run test **files** one by one. Older tests in `Tests/Unit` (for example `ApplicationChangeDetailedTest`) use
`RefreshDatabase` or the Patent `TestCase`, which **reset the database**.

### 6.3 Running on the normal database `aipt` — MyISAM caveat

The rollback only undoes changes in **InnoDB** tables. In `aipt` these tables are **MyISAM**, so rows inserted into them
stay after the test:

| Table | Engine | Written by |
|---|---|---|
| `pt_patent_notification_events` | MyISAM | PatentNotificationReadServiceTest — fake notifications would show in every user's bell |
| `pt_patent_notification_reads` | MyISAM | PatentNotificationReadServiceTest |
| `pt_application_changes` | MyISAM | ApplicationChangeServiceTest — fake changes would show in analytics |
| `users`, `pt_patent_tkts`, `pt_countries`, `pt_methodes`, `pt_country_deadlines`, `pt_country_details_tkts`, `pt_method_deadline_fks`, `pt_histories`, `migrations` | InnoDB | all three tests |

`DeadlineServiceTest` only writes InnoDB tables and mocks the notifications, so it is safe. On 2026-10-13 it ran on `aipt`:
row counts were identical before and after, `migrations` was unchanged, and `pt_countries` AUTO_INCREMENT moved from 26 to 38
(proof it used `aipt`; InnoDB does not roll back auto-increment values, so id gaps are expected).

**Proposed fix (not applied yet)** — before running the other two tests on `aipt`, make them delete their MyISAM rows
explicitly in `tearDown()` (before the rollback):

- `PatentNotificationReadServiceTest`
  - add `private array $eventIds = [];`
  - in `event()`: `return $this->eventIds[] = $id;`
  - in `tearDown()`: delete `pt_patent_notification_reads` where `event_id` in `$eventIds` (this also removes the read that
    `openEvent()` records), then `pt_patent_notification_events` where `id` in `$eventIds`.
- `ApplicationChangeServiceTest`
  - add `private array $changeIds = [];`
  - in `change()`: `return $this->changeIds[] = $id;`
  - in `tearDown()`: delete `pt_application_changes` where `id` in `$changeIds`.

Rows are deleted by the ids the test created, so real rows can never be touched.

**Careful:** in `aipt`, `pt_application_changes.id` has no AUTO_INCREMENT (no primary key), so every new row gets `id = 0`.
Do not clean up with `id > <max before the test>`; delete by the test user instead (`changed_by` / `performed_by` = the
user the test created — a new row, so it matches only that test's rows). On 2026-10-14 a first run of `ApplicationTest`
left 11 such rows (`id = 0`, test users 234 / 235); they were deleted and the test was fixed.

**Check that nothing is left behind:** count the rows of the tables above before and after the run, for example:

```bash
docker compose exec -T mysql sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" -N aipt -e "SELECT
  (SELECT COUNT(*) FROM migrations), (SELECT COUNT(*) FROM pt_patent_notification_events),
  (SELECT COUNT(*) FROM pt_patent_notification_reads), (SELECT COUNT(*) FROM pt_application_changes),
  (SELECT COUNT(*) FROM pt_method_deadline_fks), (SELECT COUNT(*) FROM pt_histories);"'
```

The output after the tests must equal the output before.

## 7. Commits

| Commit | Content | Pushed |
|---|---|---|
| `89973ad0` | PatentNotificationController → `PatentNotificationReadService` + unit test | yes (2026-10-13) |
| `d77f821c` | ApplicationChangeController → `ApplicationChangeService` + unit test | yes (2026-10-13) |
| `a4697bce` | DeadlineController → `DeadlineService` + unit test | yes (2026-10-13) |
| `89b23ed5` | Feature tests for client types / service types and requests / country deadlines | yes (2026-10-13) |
| `a480580e` | ClientType + ServiceType → services | yes (2026-10-13) |
| `48eb2520` | Request + CountryDeadline → services | yes (2026-10-13) |
| `c1779a38` | Requirment + Status → services, shared test helper, Feature test | yes (2026-10-13) |
| `43589c93` | Procedure + Team → services + Feature test | yes (2026-10-13) |
| `fdb92760` | Applicant + Client + Associate → services + Feature test | yes (2026-10-13) |
| `cdc19161` | Dashboard + StaffWork + Search → services + Feature test | yes (2026-10-13) |
| `1d619f61` | OfficialFee → `OfficialFeeService` + Feature test | yes (2026-10-13) |
| `93d8578f` | PatentTransaction + PatentTransactionReport → services + Feature test | yes (2026-10-13) |
| `0348a724` | Design + DesignReport → services + Feature test | yes (2026-10-13) |

## 8. Changelog

- **2026-10-12** — Branch created from `origin/test`. ClientType, ServiceType, Request, CountryDeadline, Requirment, Status,
  Procedure, Associate, Applicant, Client, Team, StaffWork, Dashboard, DesignReport, Search, OfficialFee, PatentTransaction,
  PatentTransactionReport and Design moved to services. Feature tests for the first four.
- **2026-10-13** — PatentNotification, ApplicationChange and Deadline moved; unit tests for their services; three commits
  pushed. `DeadlineServiceTest` passed on `aipt`. MyISAM caveat found (section 6.3), fix proposed.
- **2026-10-13** — Controller check: no SQL left in the 22 refactored controllers. Feature tests for the other 15
  controllers; full run on `aipt` (section 6). New known issues P-16, P-17, P-19, P-20, and regressions P-21 / P-22 from
  commit `57e55c1c`. All refactor commits pushed.
- **2026-10-14** — New rules: move code as-is and no try/catch in controllers (section 2). AnnualFeeController and
  AnnualFeeManagementController moved under those rules (moved blocks compared line by line with the original: only the
  expected substitutions differ; every original response message and log message is still present). Feature tests
  `AnnualFeeTest`, `AnnualFeeManagementTest` added; new known issues P-23 – P-30. Validation → FormRequest is postponed.
- **2026-10-14** — ApplicationController → new `ApplicationService` (as-is rules; note inside the transaction via a callable,
  agreed with the user). Moved blocks compared with the original: only variable names / returned results differ; every
  response and log message is still present. Feature test `ApplicationTest` added. The controller has no SQL and no
  try/catch left.
- **2026-10-14** — The three new tests ran on `aipt` against the **original** controllers and against the **new** ones:
  identical results (same passes, same failures at the same lines, same assertion counts); row counts of all touched
  tables (incl. the MyISAM ones) identical before and after. The 2 failures were old issues (P-31, P-32); the test now
  checks them both ways → all green. The existing services only gained methods (no line of them removed).
- **2026-10-18** — P-01 fixed in `ApplicationService::store`: the "remove unselected countries" block (read / delete with
  the leaked `$id`) removed; the tracking of added countries stays. New test
  `test_store_keeps_the_countries_of_other_applications` failed without the fix and passes with it; `ApplicationTest` on
  `aipt`: 8 tests, 93 assertions, row counts unchanged.
- **2026-10-18** — P-11 fixed: the `dd($e)` in client / applicant / associate consolidation removed; the applicant success
  message and log use `name`. New test `test_applicant_consolidation_moves_links_and_deletes_sources` failed without the
  fix ("Undefined property: stdClass::$client_name") and passes with it; `ApplicantClientAssociateTest`: 5 tests, 69 assertions.
- **2026-10-18** — P-09 fixed: associate consolidation validates, reads and deletes in `pt_associates`, moves the links and
  every other `associate_id` that points to the merged associates, and returns to the associates page. New test
  `test_associate_consolidation_moves_links_and_deletes_sources` failed without the fix (validation on `pt_applicants`)
  and passes with it; `ApplicantClientAssociateTest`: 6 tests, 78 assertions; row counts unchanged.
- **2026-10-19** — Merge `8a95e4c9` (a pull of the old `91c2b214` / `4a3fba67` into the reworded branch) resolved its
  conflicts with old code: syntax error in `ApplicantService`, `consolidate` called twice in `ApplicantController`,
  `AssociateController` back to `dd($e)` / applicants page, P-01/P-09/P-11 notes removed here. The other side had the
  same content as ours, so the 5 files were restored from `878e645d`. `ApplicantClientAssociateTest` and
  `ApplicationTest` green again, row counts unchanged.
- **2026-10-19** — Review item 5: route constraints on the Patent group (behaviour note 7). The first version
  (`d437aae2`) also constrained `patentId`, `transactionId`, `applicationId`, `changeId`; that replaced
  ApplicationChangeController's own 404 JSON for a non-numeric `changeId` (`ApplicationChangeTest` failed), so the list
  is limited to the parameters of int-typed actions. New `RouteConstraintTest` (non-numeric → 404 on one int-typed action
  of each of the 12 controllers; before the change most were 500). The 13 refactor test files on `aipt`: all green except
  the 2 known `OfficialFeeTest` failures (P-21 / P-22); row counts unchanged.
- **2026-10-19** — Review item 8: the `"Validation": "Validation"` entry (added in `cc2d36af` only as a Docker-on-Windows
  workaround) removed from `lang/en.json`; the file is back to its original content. Recorded in section 6 ("Local only").
  `ApplicationTest` / `DesignTest` skip their `__('Validation')` page locally again; no failures.
- **2026-10-20** — Second review: the shared `numeric.ids` middleware (`app/Http/Middleware/EnsureNumericIds.php`)
  replaces the group `->where([...])` and also guards the 4 merge forms (High: `5abc` deleted the kept row) and
  `{applicationId}` (Low: `compareVersions` 500). Behaviour note 7. New tests for non-numeric merge ids (applicants,
  clients, associates, procedures) and the three `{applicationId}` routes. Not fixed yet from that review: merge
  re-pointing gaps (`pt_transactions`; procedure tables), MyISAM unit tests, phpunit suite, the Low notes.
- **2026-10-14** — No try/catch left in any live controller: the 26 blocks still left in Status, Procedure,
  CountryDeadline, Applicant, Associate, Client, ApplicationChange, Design, OfficialFee and PatentTransaction moved into
  their services as in the original code (explicit transactions; original order — e.g. the PatentTransaction update
  preparation is before the try, the Design note is validated inside the transaction; original log lines where the
  original had them). Behaviour notes 2–4 of the first pass reverted (section 4). Run on `aipt` before (baseline) and
  after: same passes, same 2 old OfficialFee failures (P-21 / P-22) at the same lines, row counts unchanged. New tests:
  `ApplicationChangeTest`; extra cases in `DesignTest`, `TransactionAndReportTest`, `RequestCountryDeadlineTest`.
- **2026-10-14** — The two unrouted controllers moved too, without tests (user's decision): PatentController → new
  `PatentTicketService`; ComprehensiveAnnualFeeController → `ComprehensiveAnnualFeeService` (queries + 11 try/catch).
  Moved code checked against the original text; every response message is still there. The "Not done yet" list is empty.
