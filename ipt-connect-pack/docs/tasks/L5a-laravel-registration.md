# L5a – Laravel Client Registration with Administrator Approval

Status: **IMPLEMENTED locally (2026-12-22).** Plan approved by the user: Option A + all recommendations (D1–D5).
Migrations run on local `aipt_testing` only. Nothing pushed, nothing deployed, production untouched.
Repos: Laravel `D:\AIPT` (branch `task/laravel-client-register`) and AIPTConnect `d:\aiptconnect` (branch `task/l5a-registration-approval`).

## 1. Goal
A client registers on AIPTConnect. The application waits in Laravel as **Pending Approval**. Only after an authorized
Laravel administrator approves it is a `portal_clients` row created, and only then does the Supabase invitation start, so
the client can sign in to the AIPTConnect Client Portal. Rejected applications never create a client.

## 2. Inspection results (Phase 1)

| Area | What exists today | Impact |
|---|---|---|
| Register API | `POST /api/external/client/register` → `ExternalDataController::clientRegister` (line 212). Signed `api.integration` + `throttle:60,1`. Validates 15 fields, hashes password, **creates an inactive `portal_clients` row** (`status=false`). 201 `{approval_status:"pending", profile:{…}}`. 22 tests in `tests/Feature/ExternalClientPortalAuthTest.php` (DatabaseTransactions, `aipt_testing`). | Must change: save to the new registration table instead. Validation rules are reused unchanged. |
| AIPTConnect caller | `frontend/app/api/auth/client-register/route.ts` → `laravelClientRegister()` (`src/lib/laravel-api.ts:373`). Reads only the HTTP status (200/201 = ok), `message`, and 422 `errors`. | Response can gain fields safely. **No frontend change needed for registration.** |
| `portal_clients` | Migration `Modules/ClientPortal/Database/Migrations/2025_11_02_000001_…`; model `Modules/ClientPortal/Entities/PortalClient.php` (`$fillable` incl. `status`, no `hashed` cast on `password`). Unique `username`, `email` (soft-deleted rows count). | Official destination. **Not altered.** A stored bcrypt hash can be copied as-is. |
| Laravel admin | `/admin/client-portal/*` (`Modules/ClientPortal/Routes/web.php`, `web`+`auth`), layout `clientportal::layouts.admin-master`, `ClientManagementController` uses Spatie `permission:` middleware. | New section follows the same pattern. |
| Permissions | Spatie `laravel-permission` ^6.9. `ClientPortalPermissionsSeeder` (`firstOrCreate`) gives client-portal permissions to roles `SuperAdmin`, `admin`, and list/view to `manager`. | 3 new permissions added in the same seeder. |
| Audit | No Laravel audit package. `portal_activity_logs` needs a `portal_client_id` (client actions only). | New small events table (section 5.2). |
| Mail | Laravel mail + `Notifiable` exist. **No configured administrator recipient address.** | Recipients = Laravel users holding the approve permission (no invented addresses). |
| Supabase invite | AIPTConnect `/api/invitation/create` → Edge Function `backend/supabase/functions/invite-user` (`action:create`). Requires an **active AIPTConnect administrator session**, `role:"client"` and a **tenant `client_id`** (Supabase `clients`). Refuses an email that already has an account (409 `account_exists`); a new invite revokes the previous open one. | Laravel has **no Supabase connection** and Laravel staff are not Supabase administrators → see decision D1. |
| Client login | Authority = Supabase (decision 2026-12-21, `CLIENT_LOGIN_AUTHORITY=supabase`). | Not changed. |

### Conflicts found
1. **Laravel cannot start the Supabase invite by itself.** The invite needs an AIPTConnect administrator and a chosen tenant (section 7, D1).
2. **Uncommitted `D:\AIPT\routes/api.php`** adds 7 `/client/*` routes (`clientLogin`, `clientMe`, …) whose methods exist in no commit (calling them = 500). Not ours; left untouched. Our new API routes must be committed without those lines.
3. **Two passwords.** The register form collects a password that is stored in `portal_clients`, but with Supabase login the client sets a new password when accepting the invitation. The Laravel password only works on the old Laravel Blade portal (`/client-portal`). See D3.
4. **Case data link.** `client_laravel_links` maps a tenant to *department* clients (trademark/patent/litigation), not to `portal_clients`. A newly approved client sees an empty portal until an administrator links their department records (existing T07 flow).
5. Existing inactive `portal_clients` rows made by the current endpoint stay as they are (not moved, not activated).

## 3. Lifecycle

```
pending ──approve──▶ approved (portal_clients row, status=true) ──invite──▶ invitation: awaiting → sent → accepted
   │                                                                          └──▶ failed → retry → sent
   └──reject──▶ rejected (no portal_clients row; same email/username may register again)
```

| Stage | Steps |
|---|---|
| 1 Register | Form → AIPTConnect `/api/auth/client-register` → signed `POST /api/external/client/register` → Laravel validation → insert `portal_client_registrations` (`pending`) + event `submitted` → after commit: email to administrators. |
| 2 Review | Laravel `/admin/client-portal/registrations` → Pending tab (count + menu badge) → details page. |
| 3 Approve | Transaction + row lock → re-validate → create `portal_clients` → link → `approved`, `reviewed_by/at` → `invitation_status=awaiting` → event → after commit: approval email. |
| 4 Portal access | Invite (D1) → Supabase invitation email → client accepts, sets password → signs in on AIPTConnect `/login`. Status reported back to Laravel. |
| 5 Reject | Reason required → `rejected`, `reviewed_by/at`, reason → event → after commit: rejection email. |

## 4. API specification

### 4.1 `POST /api/external/client/register` (changed, same URL, auth, throttle, request body)
Request fields unchanged: `username, email, password, password_confirmation, contact_person, company_name, phone,
country, city, address, language, applicant_name, applicant_address, representative_name, representative_title`.
Privileged fields are still ignored (`$request->only`).

Duplicate rules (422, field errors on `email` / `username`):
- taken by a `portal_clients` row (incl. soft-deleted) → "already registered";
- an open **pending** registration with the same email or username → "A registration with this email is already waiting for approval.";
- a **rejected** registration does not block.

201 (backward compatible: `approval_status` kept; `profile.id` was the portal client id, now removed because no client exists yet):
```json
{
  "success": true,
  "message": "Registration received. Your application is waiting for AIPT administrator approval.",
  "data": {
    "approval_status": "pending",
    "registration_status": "Pending Approval",
    "registration": {
      "id": 123, "reference": "REG-000123",
      "username": "acme", "email": "info@acme.com", "company_name": "ACME", "contact_person": "J. Doe",
      "submitted_at": "2026-12-22T10:00:00+03:00"
    }
  }
}
```
Never returns `password` or any hash. 422 / 401 / 429 unchanged. A unique-index race returns 422, not 500.

### 4.2 New signed integration endpoints (only if D1 = A)
Same `api.integration` group (no new auth). Read/report only; they can never approve, reject or create a client.

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/external/client/registrations/approved?invitation_status=awaiting,failed&id=&page=1&per_page=25` | Approved registrations waiting for a Supabase invite: `id, reference, email, company_name, contact_person, country, city, approved_at, invitation_status, invitation_error, invitation_attempts, supabase_invitation_id`. Paginated (`meta.total/last_page`). `id` returns one row (used by the invite so the email comes from Laravel, never the browser). |
| PUT | `/api/external/client/registrations/{id}/invitation` | AIPTConnect reports `{status: sent\|failed\|account_exists\|accepted, supabase_invitation_id?, error?}`. Only for `approved` rows. Idempotent (same status twice = 200, no new event). |

### 4.3 Laravel admin routes (web, `auth` + Spatie)
Prefix `/admin/client-portal/registrations`, name `admin.client-portal.registrations.`:

| Method | Path | Permission |
|---|---|---|
| GET | `/` (`?tab=pending\|approved\|rejected&q=&country=&from=&to=`) | `client-portal-registrations-list` |
| GET | `/{registration}` | `client-portal-registrations-list` |
| POST | `/{registration}/approve` | `client-portal-registrations-approve` |
| POST | `/{registration}/reject` (`reason` required, 5–1000 chars) | `client-portal-registrations-reject` |

CSRF via the `web` group. No admin route is in `routes/api.php`.

## 5. Database (Laravel, new migrations in `Modules/ClientPortal/Database/Migrations/`)

### 5.1 `portal_client_registrations`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| reference | varchar(20) unique | `REG-` + zero-padded id, set in the same transaction |
| username | varchar(255) | |
| email | varchar(255) | lower-case |
| password | varchar(255) | bcrypt hash only; `$hidden` |
| contact_person, company_name | varchar(255) | |
| phone | varchar(20) null | E.164 |
| country, city | varchar(100) null | |
| address | text null | |
| language | varchar(5) default `en` | |
| applicant_name | varchar(500) | |
| applicant_address | text | |
| representative_name, representative_title | varchar(255) | |
| status | enum `pending, approved, rejected` default `pending` | |
| open_email | varchar(255) **unique**, null | = email while `pending`, NULL otherwise (MySQL allows many NULLs) → blocks duplicate pending applications at DB level |
| open_username | varchar(255) **unique**, null | same for username |
| reviewed_by | bigint unsigned null → `users.id` (`nullOnDelete`) | |
| reviewed_at | timestamp null | |
| rejection_reason | text null | |
| portal_client_id | bigint unsigned null **unique** → `portal_clients.id` (restrict) | one registration ↔ one client |
| invitation_status | enum `not_applicable, awaiting, sent, failed, account_exists, accepted` default `not_applicable` | |
| invitation_error | varchar(500) null | friendly text only |
| invitation_attempts | smallint unsigned default 0 | |
| invitation_updated_at | timestamp null | |
| supabase_invitation_id | char(36) null | |
| created_at, updated_at | timestamps | |

(`submitted_ip` was dropped: this Laravel branch receives no end-user IP, only the AIPTConnect server address.
Administrator IPs are kept on the events table.)

Indexes: `(status, created_at)`, `email`, `username`, `(status, invitation_status)`.
No delete route; history is kept. `portal_clients` is **not altered** (the link lives in `portal_client_id`).

### 5.2 `portal_client_registration_events` (audit)
`id`, `registration_id` → registrations (restrict), `action` enum (`submitted, approved, approve_repeated, rejected,
invitation_sent, invitation_failed, invitation_account_exists, invitation_accepted, notification_failed`),
`actor_user_id` null → `users.id` (`nullOnDelete`), `ip_address` varchar(45) null, `metadata` json null (never secrets),
`created_at`. Index `(registration_id, created_at)`.

### 5.3 Model
`Modules/ClientPortal/Entities/PortalClientRegistration.php`: `$guarded = ['*']`-style explicit assignment only
(no request mass-assignment), `$hidden = ['password']`, casts, `reviewer()`, `portalClient()`, `events()`.

## 6. Approval, rejection, idempotency

### 6.1 Approve (`RegistrationApprovalService::approve($id, $adminUser)`)
In one `DB::transaction`:
1. `lockForUpdate()` the registration row (second click waits here).
2. Already `approved` → return the existing result (event `approve_repeated`, no new client). `rejected` → friendly error.
3. Self-approval guard: refuse if `$adminUser->email` equals the registration email.
4. Re-validate the stored fields with the same rules as registration (shared rules method, no duplication) and check
   `portal_clients` (incl. soft-deleted) for the email/username.
5. `PortalClient` created with an explicit field list: copied fields, stored hash, `status=true`, `email_verified=false`.
6. Registration → `approved`, `reviewed_by`, `reviewed_at`, `portal_client_id`, `open_email/open_username = NULL`,
   `invitation_status = awaiting`; event `approved`.

Any exception → rollback; registration stays `pending`; admin sees "The client account could not be created. Nothing
was changed. Please try again." The unique `portal_client_id` and `portal_clients` indexes are the last guard.
After commit: approval email to the applicant (`afterCommit`; a mail failure logs event `notification_failed` and does
not undo the approval).

"Existing integration architecture": there is no existing internal service that creates portal clients (only
`ClientManagementController@store`, form-bound). The new service is called directly by the admin controller. Laravel does
not call its own HTTP API.

### 6.2 Reject
Transaction + lock; only from `pending`; reason required; `rejected`, `reviewed_by/at`, `rejection_reason`,
`open_* = NULL`; event `rejected`; after commit: rejection email.

### 6.3 Re-registration
Rejected rows free `open_email/open_username`, so the same email/username can apply again and gets a new id/reference.
History stays (both rows visible in the Rejected / Pending tabs).

## 7. Supabase invitation (decision D1)

The existing invite (`invite-user` `create`) needs an AIPTConnect administrator and a tenant. Options:

**A. Recommended – AIPTConnect administrator sends the invite (pull + report back).**
- After Laravel approval the row shows *Invitation: awaiting* in Laravel.
- AIPTConnect admin Invitations area gets an "Approved Laravel registrations" list (via 4.2 GET).
- The administrator clicks **Invite** → the existing `InviteUserModal` opens pre-filled (email, role client) → chooses or
  creates the tenant (existing flow) → existing `/api/invitation/create`.
- The AIPTConnect server then reports the result to Laravel (4.2 PUT): `sent`, `failed` (+ friendly error),
  `account_exists` (409 – no second account), later `accepted` when the invitation is consumed.
- Retry = Invite again from the list; `invite-user` revokes the old open invitation, never creates a second account,
  and Laravel never creates a second client.
- No Supabase migration, no service_role in Laravel, no new trust direction, login authority unchanged.
- Cost: a second click by an AIPTConnect administrator (they must pick the tenant anyway).

**B. Automatic – Laravel calls a new AIPTConnect endpoint after approval.**
Needs a new Laravel→AIPTConnect signing key, a system "inviter" identity in Supabase (`invited_by` must be an
administrator profile), and either automatic tenant creation from `company_name` (risk of duplicate tenants) or a
default tenant. Changes the invite architecture. Not recommended.

Laravel never reports "portal active" until `invitation_status = accepted`.

## 8. Admin dashboard (Laravel, Blade, `clientportal::layouts.admin-master`)
- Menu item **Registrations** with a pending-count badge (one cached `count()` per request, 60 s cache, cleared on submit/approve/reject).
- Dashboard card "Pending registrations: N" on `admin/dashboard.blade.php`.
- List: tabs Pending / Approved / Rejected with counts; columns Reference, Company, Contact person, Email, Country,
  City, Submitted, Status, Invitation (approved tab), Actions; search (company, contact, email, reference, prefix
  `LIKE`), country and date filters; `paginate(25)`; newest first.
- Details: every submitted field (never the password), review info, invitation status/error, event history.
  Approve button (confirm dialog) and Reject form (reason required) only when the user has the permission.
- New rows appear on the next page load (no manual DB work).
- Friendly flash messages for every outcome.

## 9. Permissions and security
- New Spatie permissions in `ClientPortalPermissionsSeeder` (`firstOrCreate`): `client-portal-registrations-list`,
  `-approve`, `-reject`, given to roles `SuperAdmin` and `admin` (same as the existing client permissions; `manager`
  gets list only). No new role.
- Public API can only create `pending` rows; approve/reject exist only behind `web` + `auth` + permission.
- Explicit field lists everywhere (no `$request->all()`), backend validation, CSRF, row locks, unique indexes.
- Passwords / hashes never in responses, emails, events, logs.

## 10. Notifications (Laravel `Notification`, mail channel)
| Notification | To | Content |
|---|---|---|
| `NewClientRegistrationNotification` | Active Laravel `users` with `client-portal-registrations-approve` (direct or via role) | Company, contact person, email, reference, link to the details page. |
| `ClientRegistrationApprovedNotification` | Applicant email (on-demand `Notification::route('mail', …)`) | Approved; "You will receive a separate invitation email from AIPTConnect to set up your sign-in." (D1=A) |
| `ClientRegistrationRejectedNotification` | Applicant email | Not approved + reason (D4). |
Sent after commit; failures are logged as events and never fail the request. Tests use `Notification::fake()`.

## 11. Affected files

### Laravel `D:\AIPT` (needs the scope exception, D2)
| File | Change |
|---|---|
| `Modules/ClientPortal/Database/Migrations/2026_12_23_000001_create_portal_client_registrations_table.php` | new |
| `Modules/ClientPortal/Database/Migrations/2026_12_23_000002_create_portal_client_registration_events_table.php` | new |
| `Modules/ClientPortal/Entities/PortalClientRegistration.php`, `PortalClientRegistrationEvent.php` | new |
| `Modules/ClientPortal/Services/RegistrationApprovalService.php` | new (approve, reject, invitation report) |
| `Modules/ClientPortal/Support/ClientRegistrationRules.php` | new: rules moved out of `ExternalDataController` so API and approval share them |
| `Modules/ClientPortal/Http/Controllers/Admin/RegistrationController.php` | new |
| `Modules/ClientPortal/Notifications/*.php` (3) | new |
| `Modules/ClientPortal/Resources/views/admin/registrations/index.blade.php`, `show.blade.php` | new |
| `Modules/ClientPortal/Resources/views/layouts/admin-master.blade.php` | menu item + badge |
| `Modules/ClientPortal/Resources/views/admin/dashboard.blade.php` | pending card |
| `Modules/ClientPortal/Routes/web.php` | 4 admin routes |
| `Modules/ClientPortal/Database/Seeders/ClientPortalPermissionsSeeder.php` | 3 permissions |
| `app/Http/Controllers/ExternalDataController.php` | `clientRegister` saves a registration; 2 integration methods (D1=A) |
| `routes/api.php` | 2 routes (D1=A); committed without the unrelated uncommitted lines |
| `tests/Feature/ExternalClientPortalAuthTest.php` | register tests updated |
| `tests/Feature/ClientRegistrationApprovalTest.php` | new |

### AIPTConnect `d:\aiptconnect` (only for D1=A)
| File | Change |
|---|---|
| `frontend/src/lib/laravel-api.ts` | `laravelListApprovedRegistrations`, `laravelReportRegistrationInvitation` |
| `frontend/app/api/admin/laravel-registrations/route.ts` | new GET, administrator only |
| `frontend/app/api/admin/laravel-registrations/[id]/invitation/route.ts` | new PUT (report result), administrator only |
| `frontend/src/components/InviteUserModal.tsx` | optional pre-filled email/role + `onInvited` callback (reused, not copied) |
| Invitations admin page | "Approved Laravel registrations" panel with skeleton rows |
| `frontend/app/api/auth/client-register/route.ts` | no change (comment only) |
No Supabase migration. No Edge Function change.

## 12. Test scenarios (local `aipt_testing` + local AIPTConnect only)
| # | Scenario | Expected |
|---|---|---|
| 1 | Valid registration | 201, `registration_status: Pending Approval`, 1 pending row, event `submitted` |
| 2 | Registration creates no client | `portal_clients` count unchanged |
| 3 | Invalid data | 422 field errors (all existing validation tests kept) |
| 4 | Second pending with same email / username | 422 |
| 5 | Email/username of an existing (or soft-deleted) portal client | 422 |
| 6 | List/details without permission | 403; with `-list` 200 |
| 7 | Approve with permission | 1 `portal_clients` row, `status=true`, hash copied, linked, `approved`, reviewer + time, `invitation_status=awaiting` |
| 8 | Approve twice / two parallel requests | exactly 1 client, second = "already approved" |
| 9 | Approve when email became taken | friendly error, still `pending`, no client |
| 10 | DB failure during approve | rollback, still `pending` |
| 11 | Approve/reject without permission, or as guest | 403 / redirect to login |
| 12 | Admin whose email = applicant email | refused |
| 13 | Reject without reason | 422; with reason → `rejected`, no client, email sent |
| 14 | Re-register after rejection | 201, new reference, old row kept |
| 15 | Notifications | admins on submit, applicant on approve/reject; no password in any mail |
| 16 | Integration GET/PUT (D1=A) | lists only approved; PUT on pending = 422; repeat PUT idempotent; unsigned = 401 |
| 17 | AIPTConnect invite (D1=A) | invitation created; `account_exists` recorded; retry revokes old invite, no 2nd account |
| 18 | Response never contains `password` | asserted on 201 and admin pages |
| 19 | Existing client login + existing `/client/register` caller | AIPTConnect register page still shows the success message; staff/client login tests unchanged |

## 13. Risks
- MySQL enum/unique changes need the migrations run on `aipt_testing` only; production Laravel is not touched.
- `.env.testing` is modified and uncommitted (L4a item F); tests must not hit a shared DB.
- Mail in tests: `Notification::fake()`; local `MAIL_MAILER=log` recommended.
- Committing `routes/api.php` must exclude the 7 unrelated uncommitted routes.
- The approval email promises an invitation that depends on an AIPTConnect administrator acting (D1=A).

## 14. Decisions (user, 2026-12-22: "Option A, approve all recommendations")
| # | Question | Decision |
|---|---|---|
| D1 | How does the Supabase invite start? | **A**: AIPTConnect administrator invites from "Approved Laravel registrations"; status reported back |
| D2 | Change the Laravel files in section 11 (beyond the "integration only" rule)? | Yes, for L5a only |
| D3 | Approved `portal_clients.status` | `true` |
| D4 | Show the rejection reason to the applicant | Yes |
| D5 | Roles for the new permissions | `SuperAdmin`, `admin` all three; `manager` list only |

## 15. As built (differences from the plan)
- AIPTConnect: the list route reconciles with Supabase `user_invitations` (by email): a consumed invitation reports
  `accepted` to Laravel, an open invitation for an `awaiting`/`failed` row (no error) reports `sent`. This covers a
  report that never reached Laravel and the "accepted" step without changing the Edge Function.
- AIPTConnect files: `src/lib/invite-user.ts` (shared `invite-user` call, also used by `/api/invitation/create`),
  `src/lib/laravel-registrations.ts` (guard `invite_user`, list + reconcile, invite + report),
  `app/api/admin/laravel-registrations/route.ts` (GET), `app/api/admin/laravel-registrations/[id]/invite/route.ts`
  (POST, replaces the planned PUT report route: the server invites and reports in one step),
  `src/components/LaravelRegistrationsPanel.tsx` (top of Users → Invitations; hidden for non-administrators),
  `InviteUserModal.tsx` (`registration` prop: email fixed, role client, company suggested by name).
- Laravel extra files: `Modules/ClientPortal/Services/RegistrationActionException.php`,
  `Modules/ClientPortal/Resources/views/admin/registrations/_alerts.blade.php`, `tests/Concerns/SignsIntegrationRequests.php`,
  `tests/Concerns/CreatesPortalFixtures.php` (shared test helpers).
- Events index named `pcr_events_registration_created_idx` (MySQL 64-character limit).
- Emails are English only (the applicant's `language` is stored but not used for mail yet).

## 16. Verification (local)
- Laravel `aipt_testing`: `ExternalClientPortalAuthTest` 24/24, `ClientRegistrationApprovalTest` 16/16 (40 tests, 284 assertions).
  ClientPortal module tests 32/33: the 1 failure is pre-existing (`users.must_change_password` missing in `aipt_testing`).
- Real `laravel-api.ts` functions against a temporary Laravel on `aipt_testing`: 13/13 (list, id filter, signed PUT
  reports, accepted drops out, unknown id, Laravel down, register 201 message, duplicate pending 422). Fixtures removed.
- AIPTConnect: `tsc` 0, `npm run build` passed. Not tested: a real Supabase invitation (the only Supabase project
  available locally is production).

## 17. Deploy order (needs approval)
1. Laravel staging: run the 2 migrations, run `ClientPortalPermissionsSeeder` (adds 3 permissions), deploy code.
2. AIPTConnect: deploy (no Supabase migration, no Edge Function change).
3. Order is safe either way: AIPTConnect registration reads only status + message, so it works with old and new
   Laravel; the "Approved Laravel registrations" panel shows a friendly error until the new Laravel endpoints exist.
   The admin layout badge returns 0 if the Laravel migration has not run yet (no broken admin pages).
