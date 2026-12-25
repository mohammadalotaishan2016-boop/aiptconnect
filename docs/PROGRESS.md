# AIP&T / IPT Connect — Progress

## Target confirmed
- **Production Supabase**: `davupzevvsngppcrynoj` (aiptmonitoringdb, ap-southeast-2, Australia)
- **Staging/dev Supabase**: `ebaduymzezrmqlzmobkq` (aipt-passkey-dev) — do NOT write to this
- All migrations, Edge Functions, and type generation target `davupzevvsngppcrynoj`

---

## T0 — Database structure ✅ (committed `9852bec`, fixed `c3c663b`)
- 8 versioned migrations applied to production
- Roles, status model, RLS helpers, required tables (profiles, devices, clients, etc.)
- pg_cron extension self-enabled in migration 8
- Dollar-quote conflict fix in migration 1

## T1 — App foundations ✅ (committed `a2844dc`)
- MUI theme (#17a2b8, Times New Roman), Providers wrapper
- TanStack Query, React Hook Form, Zod schemas
- `src/lib/supabase/browser.ts`, `server.ts` (typed with Database)
- `src/lib/guards.ts`, `src/lib/api.ts`, `src/lib/pagination.ts`
- Path alias `@/*` → `./src/*`
- Global error boundaries (`app/error.tsx`, `app/global-error.tsx`)
- `src/lib/auth/role-routing.ts` — 3 roles only, reads `profiles.status`
- `database.types.ts` generated from live schema

## T2a — Login page (OTP removed, 5-attempt lockout, unblock request) ✅ (committed `4d2b021`)
- OTP verification removed from login entirely (`app/login/verify-otp/` deleted)
- Login calls `/api/auth/login` (IP rate limit: 10 req / 10 min per IP)
- `/api/auth/login` proxies to Supabase Edge Function `login`
- Edge Function: `MAX_FAILED_ATTEMPTS = 5`, status checks (pending/suspended/deactivated/locked)
- Locked modal with "Request unblock" button → `/api/auth/unblock-request`
- `app/page.tsx` fixed: server component routing by role after login

## T2b — One account, one device (device limit enforcement + Realtime approval) ✅
**Branch**: `task/t0b-database` (all T2 work on this branch)

### What changed
**Migration**
- `backend/supabase/migrations/202611200001_add_login_requests.sql` — `login_requests` table (service_role only, pg_cron expires pending rows every minute)

**Edge Function** (`backend/supabase/functions/login/index.ts`) — redeployed
- Accepts `device_fingerprint` in request body
- After password validation: count active devices vs `profiles.max_devices`
- Under limit: upsert device, sign out verifier session, return `{ok: true}`
- Over limit: create/reuse `login_requests` row with stored tokens, broadcast Realtime to `user-{userId}`, return `{waiting: true, request_id}`

**API routes (new)**
- `frontend/app/api/auth/login-request/[id]/route.ts` — polls status, returns tokens once on approval
- `frontend/app/api/auth/device-approve/route.ts` — existing device approves, revokes others, registers new device
- `frontend/app/api/auth/device-deny/route.ts` — existing device denies, revokes stored token

**Frontend (new)**
- `frontend/app/login/waiting/page.tsx` — 5-min countdown, Realtime subscription, polls fallback
- `frontend/src/components/DeviceApprovalBanner.tsx` — notification banner for existing device; handles `device_revoked` broadcast (immediate sign-out)
- `frontend/middleware.ts` — `@supabase/ssr` session guard on all protected routes

**Frontend (modified)**
- `frontend/app/login/page.tsx` — sends `device_fingerprint`, handles `{waiting}` response
- `frontend/app/page.tsx` — server component, routes by role to correct dashboard
- `frontend/src/components/ClientShell.tsx` — fixed `profiles.status` column, added `DeviceApprovalBanner`
- `frontend/src/components/AdminAppShell.tsx` — added `DeviceApprovalBanner`
- `frontend/src/lib/supabase/database.types.ts` — regenerated (includes `login_requests`)

### TypeScript check
`npx tsc --noEmit` — 0 errors after type regeneration

### Edge Function deploy
`npx supabase functions deploy login --project-ref davupzevvsngppcrynoj` — deployed successfully (775 kB)

## T3 — Register page (self-registration + existing-company invite) ✅ (committed `7a06f33`)
**Branch**: `task/t3-register`

### What changed
**Migration**
- `backend/supabase/migrations/202611200003_register_profile_trigger_phone_address.sql` — updates `handle_new_user_profile()` trigger to persist `phone` and `address` from `raw_user_meta_data` into `profiles`; applied to production via `--db-url`

**Frontend**
- `frontend/src/lib/countries.ts` — 195-country dataset (iso2, name, dialCode) + `countryFlag()` emoji utility
- `frontend/app/register/page.tsx` — full rewrite:
  - Custom `DialCodePicker`: searchable dropdown, flag + dial code + country name, 195 countries
  - Custom `CountrySelect`: searchable dropdown, 195 countries
  - Selecting a country auto-syncs dial code (unless user manually picked a dial code)
  - Zod field-level validation; E.164 phone check (`+[1-9]\d{6,14}`)
  - Field-level errors shown below each input
  - Existing invitation flow, password strength, and `supabase.auth.signUp()` preserved
- `frontend/app/register-security.css` — added picker dropdown, phone-field, and field-error styles

### TypeScript check
`npx tsc --noEmit` — 0 errors

---

## T4 — Reset/Forgot Password ✅ (committed `542b5d1`)
**Branch**: `task/t4-reset-password`

### What changed
- `app/forgot-password/page.tsx` — cleaned up, added autoFocus
- `app/forgot-password/verify-otp/page.tsx` — cleaned up, autoFocus first digit, clears sessionStorage on success
- `app/change-password/page.tsx` — fixed 4 bugs: replaced `DashboardPreview` → `AuthArtwork`; fixed garbled eye-button chars → Show/Hide; added 2-rule strength list; added session guard (redirects to `/forgot-password` if no active recovery session)
- `functions/reset-password/index.ts` — after resetting failure counters, also sets `status='active'` for locked accounts (password reset proves identity) — deployed to production

### Role assignments (done outside T4 scope)
- `mohammad.alotaishan2016@gmail.com` → role: **administrator** (was updated via admin API)
- `info@aiptlaw.com` → role: **client** (was updated via admin API)

### TypeScript check
`npx tsc --noEmit` — 0 errors

### Edge Function deploy
`reset-password` redeployed (770 kB)

---

## T5 — Invitation flow ✅ (branch: task/t0b-database)

### What changed
**Migration**
- `backend/supabase/migrations/202611200005_user_invitations.sql` — `user_invitations` table (email, role, client_id, max_devices, token_hash, expires_at, invited_by, consumed_at, revoked_at); RLS: service_role only; partial unique index enforces one active invitation per email

**Edge Function** (`backend/supabase/functions/invite-user/index.ts`) — deployed (1.2 MB)
- `create` — admin: generate token, SHA-256 hash, insert row, send SES email
- `resend` — admin: revoke old token, create new, re-send email (idempotent)
- `revoke` — admin: set `revoked_at` (idempotent)
- `verify` — public GET: hash token, return email/role/client_name or error (expired/revoked/consumed)
- `accept` — public POST: validate token, `admin.createUser`, set profile `status='active'`, link `client_id`, mark `consumed_at`
- `list` — admin POST: return all invitations with status derived from consumed/revoked/expires

**API Routes (new)**
- `frontend/app/api/invitation/create/route.ts`
- `frontend/app/api/invitation/resend/route.ts`
- `frontend/app/api/invitation/revoke/route.ts`
- `frontend/app/api/invitation/verify/route.ts` (public GET)
- `frontend/app/api/invitation/accept/route.ts` (public POST)
- `frontend/app/api/invitation/list/route.ts`

**Frontend (new)**
- `frontend/app/invite/page.tsx` — public token verification page; shows pre-filled email (read-only) + role, full name input, password + confirm with strength checks; on success → "Account activated" with link to login; expired/revoked/consumed show clear messages
- `frontend/src/components/InviteUserModal.tsx` — modal: email, role (administrator/client), client selector (shown when role=client), max_devices (1–10)

**Frontend (modified)**
- `frontend/app/users/page.tsx` — added "Invitations" tab showing pending invitations table with Resend/Revoke actions; added "Invite User" button in header; imported `InviteUserModal`

### TypeScript check
`npx tsc --noEmit` — 0 errors

### Edge Function deploy
`npx supabase functions deploy invite-user --project-ref davupzevvsngppcrynoj` — deployed (1.2 MB)

---

## T5 — Invite Client User modal improvements (branch: task/t0b-database)

### What changed
**Migration**
- `backend/supabase/migrations/202611200006_client_invitation_max_devices.sql` — adds `max_devices` (1–10, default 1) to `client_invitations`; updates `handle_new_user_profile()` trigger to persist `max_devices` from invitation into new profile; also carries `phone` and `address` from both registration paths

**Backend (redeployed)**
- `company-registration` — `list_clients`: now includes `created_at` from clients table and `max_devices` from linked profile; `create_invitation`: accepts and stores `max_devices`
- `clients` — POST handler now accepts optional `assigned_id`; uses it in INSERT if > 0 (auto-assigned otherwise)

**Frontend (modified)**
- `frontend/src/components/InviteClientUserModal.tsx` — full rewrite:
  - **Search**: live filter as you type (no submit required), Search/Add/List buttons
  - **Add Client sub-modal**: new optional "Client ID" (`assigned_id`) field; labels cleaned up
  - **CLIENT DIRECTORY sub-modal**: full-width (`calc(100vw - 32px)`), search input, paginated (10 per page), new columns: "Date registered" and "Max devices"
  - **Main form**: added "Max devices assigned" (1–10) field; passed to `create_invitation`
- `frontend/app/clients.css` — added `.invite-list-dialog--wide`, `.invite-list-toolbar`, `.invite-list-search`, `.invite-list-pagination`, `.invite-search-row`, `.invite-field-hint` styles

### TypeScript check
`npx tsc --noEmit` — 0 errors

### Deployments
- Migration `202611200006` applied to production ✅
- `company-registration` redeployed (1.2 MB) ✅
- `clients` redeployed (777 kB) ✅

---

---

## T6 — Admin permissions, audit logs (branch: task/t0b-database)

### What changed
**Shared permission map (new)**
- `frontend/src/lib/permissions.ts` — `PERMISSIONS` matrix for all 3 roles × 13 actions; `can(role, action)` utility used by both API guards and UI visibility

**PermissionGuard component (new)**
- `frontend/src/components/PermissionGuard.tsx` — renders children only when `can(role, action)` is true

**users Edge Function** — redeployed (1.7 MB)
- GET: now returns `max_devices` in every user record
- PUT: accepts `role` and `max_devices` fields; validates values; blocks self-edit of own role/max_devices; records before_data in `audit_logs`

**Audit logs API route (new)**
- `frontend/app/api/admin/audit-logs/route.ts` — GET, administrator-only; paginated (50/page); filterable by entity_type, action, actor_id, date range; enriches actor names from `profiles`

**Audit logs page (new)**
- `frontend/app/audit-logs/page.tsx` — admin-only table; filters; Before/After data detail modal; uses existing design system classes

**Edit user modal (users page)**
- `frontend/app/users/page.tsx` — added `max_devices` to User type; "Edit" button in action menu opens modal for role + max_devices; self-edit is blocked (button hidden for current user)

**Navigation & routing**
- `frontend/src/components/AdminSidebar.tsx` — "Audit Logs" entry with custom clipboard-list icon
- `frontend/src/components/AdminAppShell.tsx` — `/audit-logs` added to `adminRoutes`
- `frontend/middleware.ts` — `/audit-logs` added to `PROTECTED_PREFIXES`

### TypeScript check
`npx tsc --noEmit` — 0 errors

### Edge Function deploy
`npx supabase functions deploy users --project-ref davupzevvsngppcrynoj` — deployed (1.7 MB) ✅

---

## T6 — Part 2: UI font, audit completeness, API guards (branch: task/t0b-database)

### What changed
**UI design system font**
- `frontend/app/globals.css` — body font changed from `Inter, Arial` → `"Times New Roman", Times, serif`
- `frontend/app/system-theme.css` — added `.admin-app-shell *` rule enforcing Times New Roman across all admin pages; `code`/`pre` exception keeps monospace

**Audit logs completeness**
- `backend/supabase/functions/invite-user/index.ts` — `create`, `resend`, and `revoke` actions now write to `audit_logs` (entity_type: `user_invitation`); redeployed (1.2 MB)

**API route role guards (defense-in-depth)**
- `frontend/app/api/invitation/create/route.ts` — added administrator role check
- `frontend/app/api/invitation/resend/route.ts` — added administrator role check
- `frontend/app/api/invitation/revoke/route.ts` — added administrator role check
- `frontend/app/api/invitation/list/route.ts` — added administrator role check
- All four routes now reject clients and sub-administrators with 403 before proxying to Edge Function

### TypeScript check
`npx tsc --noEmit` — 0 errors

### Edge Function deploy
`npx supabase functions deploy invite-user --project-ref davupzevvsngppcrynoj` — deployed (1.2 MB) ✅

---

## Users Page UI Fix (branch: task/t0b-database)

### What changed
- `frontend/app/system-theme.css` — corrected `--primary-color` from `rgb(38,169,197)` → `#17a2b8` (exact brand color)
- `frontend/app/management-workspace.css`:
  - Replaced all hardcoded teal colors (`#12a8c0`, `#139eb5`, `#438297`, `#079db4`, `#168da3`, `#328ca3`, `#16879d`) with `var(--primary-color)`
  - Fixed garbled `content:"â™§"` → `content:"▾"` on Manage button
  - Rebalanced 10-column widths: #(4%), Full name(17%), Client ID(9%), Company(12%), Role(10%), Max Devices(7%), Status(10%), Account(9%), Registered(14%), Actions(8%)
  - Added `.invitations-panel` CSS block with scoped column widths and status badge colors
- `frontend/app/users/page.tsx`:
  - Removed "Department" column (was always showing `—`)
  - Renamed "Assigned No." → "Client ID", "Role/Position" → "Role", "Account Status" → "Account"
  - Added "Max Devices" column (shows `user.max_devices ?? 1`)
  - Replaced "Last Login" column with "Registered" (shows `registration_date`, sortable)

### TypeScript check
`npx tsc --noEmit` — 0 errors

---

## Users Page — CORS fix (branch: task/t0b-database)

### Root cause
Supabase's Edge Function gateway returns **503** for browser `OPTIONS` preflight requests (`x-served-by: base/server`), blocking all cross-origin browser → Edge Function calls on the users page. This caused "Unable to reach the project service (Failed to fetch)".

### What changed
**New API routes (server-side proxy — no CORS)**
- `frontend/app/api/admin/users/route.ts` — GET: administrator-only, proxies to `users` Edge Function
- `frontend/app/api/admin/users/[id]/route.ts` — PUT + DELETE: administrator-only, proxies to `users/:id` Edge Function

**Frontend (modified)**
- `frontend/app/users/page.tsx` — all 5 Edge Function calls replaced with same-origin API routes:
  - `load()`: `/api/admin/users` (GET)
  - `action()`: `/api/admin/users/:id` (PUT)
  - `saveEdit()`: `/api/admin/users/:id` (PUT)
  - `removeUser()`: `/api/admin/users/:id` (DELETE)
  - `importUsers()`: `/api/admin/users/:id` (PUT)
- Removed unused `fetchSupabaseFunction` import

### TypeScript check
`npx tsc --noEmit` — 0 errors

---

## Bug fix — Approved clients cannot log in (2026-11-20, branch: task/t4-reset-password)

### Root cause
Admin approval (users Edge Function PUT) set `account_status = 'active'` but did NOT set the
unified `status` column. The login Edge Function checks `profiles.status`, which stayed `'pending'`
after approval — so approved client users (e.g. bahrain@aiptlaw.com) were rejected with
"Your account is still awaiting administrator approval."

### What changed
**`backend/supabase/functions/users/index.ts`** — 4 code paths now mirror changes to the unified `status` column:
1. **Approval** (`approval_status = 'approved'`): sets `status = 'active'`
2. **Rejection/Suspension**: sets `status = 'deactivated'` or `status = 'suspended'`
3. **Unlock** (`unlock = true`): sets `status = 'active'`
4. **Direct account_status change**: maps `active` → `'active'`, `inactive` → `'deactivated'`

### Action required
Redeploy the `users` Edge Function:
```
npx supabase functions deploy users --project-ref davupzevvsngppcrynoj
```
Then manually fix bahrain@aiptlaw.com (and any other already-approved users whose `status` is still `'pending'`):
```sql
UPDATE public.profiles SET status = 'active' WHERE account_status = 'active' AND status = 'pending';
```

---

## T5 — Invitation improvements (2026-11-20, branch: task/t4-reset-password)

### What changed

**Migration**
- `backend/supabase/migrations/202611200007_add_invitation_message.sql` — adds `invitation_message text` column to both `user_invitations` and `client_invitations`; applied to production

**Edge Function — invite-user** (`backend/supabase/functions/invite-user/index.ts`) — redeployed
- `create` action: accepts optional `invitation_message`, stores it in DB
- `resend` action: carries forward `invitation_message` from original invitation
- **Email template**: rewritten to match T5 spec §5 — includes: company name, recipient email, max devices, admin's personal message, styled CTA button, specific expiration date, usage/security notes
- **APP_URL guard**: removed localhost fallback; throws error if `APP_URL` env is not set

**Edge Function — company-registration** (`backend/supabase/functions/company-registration/index.ts`) — redeployed
- `create_invitation` action: accepts optional `invitation_message`, stores it in `client_invitations`
- **Email template**: rewritten to match T5 spec §5 (same professional format as invite-user)
- **APP_URL guard**: removed localhost fallback; throws error if `APP_URL` env is not set

**Frontend**
- `frontend/src/components/InviteUserModal.tsx` — added "Invitation message" textarea (optional, max 1000 chars)
- `frontend/src/components/InviteClientUserModal.tsx` — added "Invitation message" textarea (optional, max 1000 chars)
- `frontend/app/invite/page.tsx` — added read-only "Maximum allowed devices" field on registration form

### Deployments
- Migration applied (both tables) ✅
- `invite-user` Edge Function redeployed ✅
- `company-registration` Edge Function redeployed ✅

---

## T5 §17 — Tenant search, filtering, sorting & pagination (2026-11-20, branch: task/t4-reset-password)

### What changed

**Migration**
- `backend/supabase/migrations/202611200008_get_tenants_page.sql` — NEW: PostgreSQL RPC `get_tenants_page()` with 11 params (search, status, invitation, device_usage, date_preset, date_from, date_to, sort, direction, page, page_size); returns JSONB with data array + summary (total, active, eligible, pending); 4 supporting indexes; applied to production

**Backend**
- `backend/supabase/functions/clients/index.ts` — GET list handler rewritten to call `db.rpc('get_tenants_page', {...})`; new query params: invitation, device_usage, date_preset, date_from, date_to; default page_size 10; redeployed
- `backend/supabase/functions/company-registration/index.ts` — email subject changed to "AIAPAIT – Verify Your Company Invitation"; email body simplified to match spec; redeployed

**Frontend (new)**
- `frontend/src/components/TenantFilters.tsx` — filter bar with 4 dropdowns + custom date range + reset button

**Frontend (modified)**
- `frontend/app/clients/page.tsx` — summary cards (Total, Active, Eligible, Pending); TenantFilters bar; debounced search (300ms); 9 columns: Client ID, Company, Registered Email, Date Registered, Max Devices (inline-editable), Registered Devices, Status, Invitation Eligibility, Actions; `InvitationBadge` and `MaxDevicesCell` components; page sizes [10, 25, 50, 100]
- `frontend/src/components/InviteClientUserModal.tsx` — full rewrite: simplified form with autocomplete client input, editable company/email inputs, max devices (1–10), invitation message textarea; removed search bar, Add Client, Client Directory, Invitation status
- `frontend/src/components/AdminSidebar.tsx` — added "Tenants" link in sidebar navigation
- `frontend/app/clients.css` — styles for summary cards, tenant filters, invitation badges, max-devices inline edit, autocomplete suggestions dropdown, textarea

### TypeScript check
`npx tsc --noEmit` — 0 errors

### Deployments
- Migration `202611200008` applied to production ✅
- `clients` Edge Function redeployed ✅
- `company-registration` Edge Function redeployed ✅

---

## T7 — Client Device Management and Login Approval System (2026-11-20, branch: task/t7-device-management)

### What changed

**Migrations (2 new)**
- `202611210001_t7_device_sessions_and_metadata.sql` — adds device metadata columns to `devices` (device_name, device_type, browser, operating_system); creates `device_sessions` table (device ↔ auth session mapping); widens `audit_logs.action` CHECK to include device_approve/deny/revoke/register; adds `approved_by_device_id` to `login_requests`
- `202611210002_t7_approve_device_rpc.sql` — `approve_device_login()` SECURITY DEFINER function: atomic device approval with SELECT FOR UPDATE (race condition prevention), selective device revocation (only the approver, not all devices), new device registration, device_session creation, audit logging; service_role only

**Edge Function modified** (`backend/supabase/functions/login/index.ts`)
- Per-limit policy differentiation:
  - Max 1: approval flow (existing behavior, now with selective revocation)
  - Max 2: **hard deny** at limit — no approval flow, returns `{denied: true, code: 'device_limit_hard'}`
  - Max 3+: approval flow, only approving device gets revoked (others remain active)
- Recovery path: when no active device can approve, allows direct login
- Creates `device_sessions` rows on successful login
- Parses user-agent into device_name/device_type/browser/operating_system
- Enriched Realtime broadcast payload with parsed device info

**New shared utility** (`backend/supabase/functions/_shared/parse-user-agent.ts`)
- Lightweight regex UA parser: device_type (Desktop/Mobile/Tablet), browser, OS, device_name

**API routes modified**
- `frontend/app/api/auth/device-approve/route.ts` — rewritten to use `approve_device_login()` RPC (atomic); requires `approver_fingerprint` in body
- `frontend/app/api/auth/device-deny/route.ts` — added audit_log insert on denial

**New API routes**
- `frontend/app/api/auth/set-device-cookie/route.ts` — sets httpOnly device fingerprint cookie for middleware validation
- `frontend/app/api/admin/devices/route.ts` — GET: list devices + sessions for a user; POST: revoke individual device (with Realtime broadcast + audit log)
- `frontend/app/api/admin/devices/history/route.ts` — GET: paginated login_requests history for a user

**Frontend modified**
- `frontend/app/login/page.tsx` — handles `device_limit_hard` response (shows friendly modal); calls `set-device-cookie` after successful login
- `frontend/app/login/waiting/page.tsx` — calls `set-device-cookie` after approval
- `frontend/src/components/DeviceApprovalBanner.tsx` — sends `approver_fingerprint` on approve; displays parsed device info (name, type, browser, OS) instead of raw user_agent
- `frontend/middleware.ts` — added server-side device session validation for `/client-dashboard` routes (checks active device in DB via service_role, 60s cache)
- `frontend/app/clients/page.tsx` — clickable "Registered Devices" count opens DeviceManagementPanel
- `frontend/app/users/page.tsx` — "View Devices" action in user manage menu opens DeviceManagementPanel

**New component**
- `frontend/src/components/DeviceManagementPanel.tsx` — shared modal for admin device management; tabs: Registered Devices (with revoke), Approval History (paginated); used by both clients and users pages

### Security considerations
- `approve_device_login()` uses `SELECT FOR UPDATE SKIP LOCKED` to prevent concurrent approval race conditions
- Device session validation in middleware only applies to client routes (admins bypass device limits)
- 60-second cache cookie prevents excessive DB hits in middleware
- All device events (approve, deny, revoke, register) are audit-logged
- Service-role key used only server-side (middleware, API routes, Edge Functions)

### Deployment status
- ✅ Both migrations applied to production (SQL Editor)
- ✅ Login Edge Function redeployed
- ✅ `database.types.ts` regenerated from live schema; all `any` casts removed
- ✅ TypeScript compiles cleanly (zero errors)
- Frontend changes deploy automatically via Amplify on push

---

## T8a — Scale Readiness, Caching, Rate Limiting (2026-11-20, branch: task/t4-reset-password)

### What changed

**New files**
- `frontend/src/lib/rate-limit.ts` — reusable sliding-window rate limiter with auto-cleanup, `strictLimiter` (10/10min), `moderateLimiter` (20/10min), `getClientIp()`, `rateLimitResponse()` (429 + Retry-After)
- `frontend/app/api/health/route.ts` — liveness probe, always 200 `{status:"ok"}`
- `frontend/app/api/ready/route.ts` — readiness probe, pings DB, 200 or 503

**Rate limiting applied**
- `app/api/auth/login/route.ts` — replaced inline Map with shared `strictLimiter`, added Retry-After header
- `app/api/auth/unblock-request/route.ts` — added `strictLimiter` (was completely unprotected)
- `app/api/invitation/accept/route.ts` — added `moderateLimiter`
- `app/api/invitation/verify/route.ts` — added `moderateLimiter`

**Caching & CDN**
- `next.config.mjs` — added `/_next/static/*` immutable cache header, global `X-Content-Type-Options: nosniff`
- `src/components/Providers.tsx` — added `refetchOnWindowFocus: false` to React Query defaults

**Security headers**
- `middleware.ts` — added `withSecurityHeaders()` helper: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin` on all middleware responses

### Decisions
- No Redis/Upstash: in-memory rate limiting sufficient at 100K scale on Amplify (CloudFront provides DDoS layer)
- No ISR/server-side cache: data is tenant-scoped and dynamic; React Query staleTime: 60s is the caching layer
- No next/image migration: only ~6 img tags, small flag PNGs, not a bottleneck

### Verification
- `npx tsc --noEmit` — zero errors
- `npx next build` — clean build, all pages compile

---

## T8c — Observability and Database Optimizations (2026-11-20, branch: task/t4-reset-password)

### What changed

**Observability — new files**
- `frontend/src/lib/logger.ts` — structured JSON logger (stdout, CloudWatch-compatible). Fields: timestamp, level, requestId, route, userId, durationMs. Never logs credentials.
- `frontend/src/lib/metrics.ts` — in-memory metrics collector: request/error/rate-limit counters per route, latency ring buffer (p50/p95/p99), login success/failure counts.
- `frontend/src/components/SystemStatusCard.tsx` — admin-only system status card: DB health, active users/devices, login failures, latency, error rate. Polls every 30s.
- `frontend/app/api/admin/system-status/route.ts` — admin-only endpoint returning health, counts, and metrics snapshot.

**Observability — modified files**
- `frontend/middleware.ts` — generates `x-request-id` (UUID) on every request, sets as response header and forwards in request headers for correlated logging.
- `frontend/app/api/auth/login/route.ts` — structured logging (login attempts, success/failure, duration), metrics recording.
- `frontend/app/api/auth/unblock-request/route.ts` — structured logging, metrics recording.
- `frontend/app/api/admin/devices/route.ts` — structured logging for device revocation.
- `frontend/app/api/ready/route.ts` — structured logging with DB check duration.
- `frontend/app/overview/page.tsx` — added SystemStatusCard at top (admin-only, auto-hides for non-admins).
- `backend/supabase/functions/login/index.ts` — structured JSON logging at all key decision points (blocked statuses, password failures, success, recovery, errors).

**Database — new migration**
- `backend/supabase/migrations/202611210003_t8c_database_optimizations.sql`:
  - 4 new composite indexes: devices(user_id, status), device_sessions(user_id, status), login_requests(user_id, status, created_at), unblock_requests(user_id, status)
  - `audit_logs_archive` table for cold storage
  - pg_cron monthly job: archives audit_logs older than 12 months

### Decisions
- No OpenTelemetry: adds ~500KB deps, complex for serverless. Structured logging + request IDs provide 80% of tracing value.
- No Prometheus/Grafana: requires running server. Admin metrics endpoint serves same purpose at this scale.
- No external logging library (pino/winston): custom logger is ~40 lines, same structured JSON output.
- Supabase JS SDK uses HTTP/REST — connection pooling is handled at Supabase infra level (Supavisor). No app-level changes needed.
- Audit log archival via pg_cron (not table partitioning) — simpler and sufficient.

### Not yet deployed
- Migration needs to be applied to production (SQL Editor)
- Login Edge Function needs redeployment

### Verification
- `npx tsc --noEmit` — zero errors
- `npx next build` — clean build, all pages compile

---

## T8b — Idempotency, Circuit Breaker, CAP Documentation (2026-11-20, branch: task/t4-reset-password)

### What changed

**Architecture documentation (new)**
- `docs/architecture.md` — CAP theorem decisions (CP: auth/sessions/devices/status; AP: dashboard/lists), consistent hashing (Supabase+CloudFront handle routing), security review (CSRF not needed for JSON APIs, RLS on all tables, cookies properly configured)

**Idempotency utility (new)**
- `frontend/src/lib/idempotency.ts` — `extractIdempotencyKey(req)`, `checkIdempotencyKey()`, `saveIdempotencyResult()`, `idempotentResponse()`. Uses existing `idempotency_keys` table with 24h expiry, upsert on conflict.

**Idempotency applied to 5 API routes:**
- `app/api/auth/device-approve/route.ts` — before RPC call
- `app/api/auth/device-deny/route.ts` — before deny logic
- `app/api/invitation/create/route.ts` — after admin auth
- `app/api/invitation/accept/route.ts` — public route (user_id=null)
- `app/api/admin/users/[id]/route.ts` — PUT handler only

**Circuit breaker (new)**
- `backend/supabase/functions/_shared/circuit-breaker.ts` — CLOSED→OPEN→HALF_OPEN states, AbortController timeout, structured JSON logging on state transitions. `CircuitOpenError` for fast-fail.

**Circuit breaker applied to 4 Edge Functions:**
- `invite-user/index.ts` — SES email (3 failures, 60s cooldown)
- `users/index.ts` — SES email (3 failures, 60s cooldown)
- `google-translate/index.ts` — Google Translate API (5 failures, 60s cooldown)
- `sync-fees/index.ts` — Google Sheets API (3 failures, 120s cooldown)

### Decisions
- Circuit breaker state resets on Lambda/Deno cold start — acceptable (defaults to CLOSED, which is safe)
- No distributed circuit breaker (Redis): per-instance tracking is sufficient; Supabase Edge Functions are single-process

### Not yet deployed
- Edge Functions (users, invite-user, google-translate, sync-fees) need redeployment

---

## T8d — Security Tests, Load Tests, CI Pipeline (2026-11-20, branch: task/t4-reset-password)

### What changed

**Security test script (new)**
- `tests/security/security-checks.ts` — runnable with `npx tsx`. Tests:
  - RLS tenant isolation (cross-tenant read returns 0 rows)
  - Role escalation prevention (client → admin endpoint returns 403, cannot self-escalate role)
  - Status blocking (locked/suspended/deactivated/pending cannot log in)
  - Brute force lockout (6 wrong passwords → account locked)
  - Security headers (nosniff, X-Frame-Options, Referrer-Policy)

**k6 load test scripts (new)**
- `tests/load/k6-login.js` — login flow ramp 0→50→100→200 VUs; thresholds: p95 < 500ms, errors < 1%
- `tests/load/k6-dashboard.js` — admin dashboard reads ramp 0→20→50→100 VUs; thresholds: p95 < 1000ms, errors < 1%
- `tests/load/README.md` — prerequisites, seed instructions, how to run, staging-only warning

**GitHub Actions CI (new)**
- `.github/workflows/ci.yml` — triggers on push to main/task/*, PRs to main; jobs: npm ci, typecheck (`tsc --noEmit`), build (`next build` with placeholder env vars)

### Verification
- `npx tsc --noEmit` — zero errors
- `npx next build` — clean build, all pages compile

---

## T9a — Spreadsheet pricing grouped by client type (branch: task/t9a-spreadsheet-pricing)

### What changed

**Migration** (`202611210004_t9a_pricing_sheet.sql`)
- `clients.client_type` CHECK replaced: old 4 values (Corporate/Law Firm/Consultant/Individual) → 3 new values (chinese/non_chinese/direct)
- Existing client rows with old values set to NULL (admin reassigns via UI)
- New `pricing_sheet` table: 21 rows (3 groups × 7 item keys), with official_fee, attorney_fee, total_fee, currency
- RLS: admin full CRUD, authenticated SELECT
- `quotations` table: added `pricing_client_type` and `pricing_snapshot` columns

**Backend**
- New edge function: `pricing-sheet/index.ts` — GET (all/filtered), PUT single, PUT batch
- New shared helper: `_shared/get-pricing-for-client.ts` — loads pricing by client type, never crosses groups
- `clients/index.ts` — clientTypes updated to chinese/non_chinese/direct
- `quotations/index.ts` — loadLookups returns pricing_sheet data, save stores pricing_client_type + pricing_snapshot

**Frontend**
- `/spreadsheet` page: `PricingSheet` component added above freeform workbook with 3 tabs (Chinese/Non Chinese/Direct), 7 editable rows each, inline editing with auto-calculated totals, batch save to Supabase
- `/spreadsheet` page: freeform workbook group bar (Client Type selector + filtered WorksheetTabs) — CSS fix: changed `.spreadsheet-grid-scroll` from `flex:1 1 auto` to `flex:1 1 0%` and reduced `min-height` to 200px so group bar is never clipped by `overflow:hidden`
- `/clients` page: client_type dropdown updated to 3 new values, null client_type shows "Not assigned" in reports
- `/quotations` page: Lookup type includes pricing_sheet, client details show pricing tier info/warning, Client type now included in lookups

### Decisions
- User confirmed: REPLACE existing client_type values (not add a new column)
- User confirmed: NEW structured pricing_sheet table alongside existing freeform spreadsheet
- Existing clients with old values → NULL after migration, admin must reassign manually

### Known issues
- All existing clients will have client_type = NULL after migration — admin must update each one
- The pricing_sheet edge function needs deployment to Supabase
- The migration needs to be applied to production
- PricingSheet component is self-contained (fetches its own data); no export/import .xlsx for structured pricing yet

---

## T10a — Client Device Management & Login Approval System ✅ (validated, branch: task/t9a-spreadsheet-pricing)

### Status: Already fully implemented — audit only

Full audit (2026-11-21) confirmed that the entire device management and login approval system was already built across T2b, T5, T6, and T7. No new code changes required.

### What exists (all verified)

**Backend infrastructure**
- `devices` table with metadata (migration `202611190006`, `202611210001`)
- `device_sessions` table (migration `202611210001`)
- `login_requests` table with pg_cron TTL cleanup (migration `202611200001`)
- `approve_device_login` atomic RPC with `FOR UPDATE SKIP LOCKED` (migration `202611210002`)
- Login Edge Function with device fingerprint, limit check, approval flow (`login/index.ts`)
- `get_tenants_page` RPC with device usage filter (migration `202611200008`)

**Frontend — Admin (`/clients` page)**
- `max_devices` and `registered_devices` columns in clients table
- Device usage filter (available / fully_utilized / exceeded)
- `DeviceManagementPanel` modal — Registered Devices + Approval History tabs
- Admin force-revoke device via `POST /api/admin/devices`
- `MaxDevicesCell` inline edit for max_devices

**Frontend — Client login flow**
- Login page sends `device_fingerprint` with credentials
- "Waiting for approval" screen with 5s polling + Realtime (`/login/waiting`)
- Approval → `setSession()` + cookie; Denial → "Login denied" message; Expiry → retry option
- Hard deny modal for `max_devices=2` at limit

**Frontend — Device approval from existing device**
- `DeviceApprovalBanner` — Realtime broadcast listener, approve/deny buttons
- Shows new device info (name, type, browser, OS, IP, time)
- After accepting: existing device logged out via `device_revoked` broadcast
- Banner rendered in both `AdminAppShell` and `ClientShell`

**Security** — All enforced server-side: device limits, service_role-only tables/RPCs, `FOR UPDATE SKIP LOCKED`, atomic device count updates, audit log coverage (approve/deny/revoke)

### Task file
`docs/tasks/T10a-tenants-device-management.md` — full audit with file:line references

---

## T11a — Client Quotations: Validate, Initiate & UI Polish (branch: task/t9a-spreadsheet-pricing)

### What changed

**Phase 1: Client type validation & pricing tier**
- `frontend/app/quotations/page.tsx` — Added `.client-pricing-tier` label showing Chinese / Non-Chinese / Direct; warning banner when `client_type` is null; blocks submission when missing
- `frontend/app/quotations/client-quotation.css` — Pricing tier styles (`.client-pricing-tier`, `.is-warning`)

**Phase 2: Client-type-specific spreadsheet fees**
- `backend/supabase/functions/_shared/spreadsheet-fees.ts` — Added `parseSheetClientType()` to extract suffix from tab names like "Trademark(Chinese)"; `parseSpreadsheetPricing()` now accepts optional `clientType` param; sheet iteration filters by client type
- `backend/supabase/functions/quotations/index.ts` — `loadLookups()` passes client type for client role; `resolveItems()` looks up client type from `clients` table for server-side validation
- `backend/supabase/functions/clients/index.ts` — Updated client type values to `chinese`/`non_chinese`/`direct`

**Phase 3: UI polish & consistency**
- `frontend/app/quotations/client-quotation.css` — Added client-scoped overrides for View modal, Delete modal, and Success dialog (`.client-quotation-page .quotation-dialog > header` etc.) — all now use cyan theme instead of admin purple/indigo; animated loading spinner (`.quotation-loading`)
- `frontend/app/quotations/quotation.css` — Admin-themed loading spinner
- `frontend/app/quotations/page.tsx` — Loading text wrapped in `.quotation-loading` span for spinner animation

### Deployments needed
- `clients` Edge Function — already deployed (fixed "Choose a valid client type" error)
- `quotations` Edge Function — needs deployment for client-type-specific fee resolution

### Task file
`docs/tasks/T11a-client-quotations-validate-initiate.md`

---

## T11a — Materialized Fees & On-Demand Quotation Lookup (in progress)
**Branch**: `task/t9a-spreadsheet-pricing`

### Problem
Client dashboard quotations page failed with 546 / ERR_QUIC_PROTOCOL_ERROR — the
`quotations?lookup=true` endpoint returned ~100MB of fee data (500K records) parsed
from the spreadsheet workbook on every request.

### Solution: Materialized Fees + On-Demand Lookup
1. **Migration** (`202611210005_materialize_fees.sql`) — 3 new tables:
   `materialized_fees`, `materialized_class_rates`, `materialized_addon_fees`
2. **Backend** — New endpoints: `POST ?action=materialize` (admin), `GET ?fee_lookup=true`,
   `GET ?class_rates=true`, `GET ?addon_fees=true`. `resolveItems()` rewritten to query
   materialized tables. `loadLookupsLite()` now includes requirements.
3. **Frontend** — Both admin and client use `lookup=lite` (fast, no fees). Fees loaded
   on-demand per country+category selection. Fee/class-rate caches in component state.
4. **Spreadsheet page** — Triggers materialization after workbook save.

### Deployment needed
1. Run migration SQL in Supabase Dashboard SQL Editor
2. Deploy `quotations` Edge Function
3. Run initial materialization (POST `quotations?action=materialize` as admin)

### Files changed
- `backend/supabase/migrations/202611210005_materialize_fees.sql` (new)
- `backend/supabase/functions/quotations/index.ts`
- `frontend/app/quotations/page.tsx`
- `frontend/app/spreadsheet/page.tsx`
- `ipt-connect-pack/docs/tasks/T11a-client-quotatations.md`

---

## T12a — Client Dashboard: Fix Errors, Update Boxes, Header Customer Service (2026-11-24)
**Branch**: `task/t9a-spreadsheet-pricing`

### Root cause of "Unable to reach the project service (Failed to fetch)"
Client dashboard `page.tsx` fired 12+ simultaneous HTTP requests to Supabase edge functions
on load (auth checks + 8 card-update fetches + tutorials + card settings). Browser connection
limit (~6 for HTTP/2) caused requests to queue/timeout/fail at `browser.ts:119`.

### What changed
**`frontend/app/client-dashboard/page.tsx`**
- Deferred `loadCardUpdates` by 3 seconds (no longer competes with essential calls)
- All `response.json()` calls wrapped with `.catch(() => ({}))` for safe parsing
- Removed `customer-service` from destinations/displayLabels/translatedLabels/cardUpdateSources
- Added `doa` (Deed of Assignment) box after News Feed
- Removed `doa` from cardUpdateSources (no backend edge function yet)

**`frontend/src/components/ClientShell.tsx`**
- Cached `accessState` in sessionStorage — returning clients skip "Checking..." screen
- Added Customer Service button (icon + text) in header between language selector and divider
- Added `customerService` translation to all 4 languages
- Updated `readableDashboardRoutes`: removed `customer-service`, added `doa`

**`frontend/app/client-home.css`**
- Added `.client-home-service-btn` styles (pill button, icon-only on mobile)

**`frontend/app/client-dashboard/doa/page.tsx`** (NEW)
- Placeholder page: "Deed of Assignment — Coming soon"

### Final 8 dashboard boxes
1. Schedule of Fees, 2. Quotation, 3. Requirements, 4. Statements,
5. POA, 6. Your Work, 7. News Feed, 8. DOA

### TypeScript check
`npx tsc --noEmit` — 0 errors

---

## T11a — Client Quotations: Validate & Initiate (2026-12-07)
**Branch**: `task/t11a-client-quotations`

### What changed
- Added `available_fees` to the lite quotations lookup so the client form can filter countries and procedures by type-specific published fees.
- Added single-option auto-selection for the trademark "Type of Class" control.
- Added server-side blocking when the selected client has no `client_type`.
- Added server-side rejection for unavailable fee rows.
- Preserved the existing client fee preview, cart, and "Pending Approval" submission flow.

### Verification
- `npm run typecheck` — passed, 0 TypeScript errors.
- `node scripts/client-quotation-list-regression.cjs` — passed.
- Client browser regression could not run because `frontend/.env.local` is not present in the workspace.
- The existing class-pricing script has stale schema fixtures and remains incompatible with the current materialized-fee resolver.

## Supabase configuration alignment (2026-12-07)
**Branch**: `task/supabase-config`

### What changed
- Added a shared public Supabase configuration helper supporting `NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY` with `NEXT_PUBLIC_SUPABASE_ANON_KEY` fallback.
- Updated browser, server, middleware, login, and API route configuration checks to use the shared public configuration.
- Updated Amplify build validation and `.env.production` generation for publishable-key deployments.
- Added a friendly login error for missing Supabase deployment configuration.
- Removed the service-role key and duplicate entries from `frontend/.env.local`.
- Updated frontend environment and setup documentation.

### Verification
- `npm run typecheck` — passed with 0 errors.
- `npm run build` — passed; 71 static pages generated.
- Local login smoke check — HTTP 200 on port 3100.
- Existing `services.css` warning remains: mixed `flex-end` support in an unrelated stylesheet.

### Database changes
- None. No Supabase project settings, migrations, or RLS policies were changed.

## Open questions / decisions needed
- T10a: `max_devices=2` uses hard deny (no approval flow) — confirm this is intended or should also use approval
- T11a: Migration SQL needs to be applied via Supabase Dashboard SQL Editor before deploying
- T12a: `doa` edge function needed when DOA feature is built out
- T12a: `client-updates` edge function checks legacy `approval_status`/`account_status` columns (line 45) — may need updating to use unified `status` column

## Next tasks
- **T11a deploy**: Apply migration, deploy quotations Edge Function, run initial materialization
- **T9a deploy**: Apply T9a migration, deploy pricing-sheet edge function, redeploy clients + quotations edge functions
- **T8b+T8c deploy**: Apply T8c migration, redeploy 4 Edge Functions (users, invite-user, google-translate, sync-fees)
- **T5 remaining** (per T5-invitation.md spec): Client ID editing, Excel bulk import, automated tests
- **Future**: Drop legacy `approval_status`, `account_status` columns from profiles once confirmed unused
- **Future**: Run Supabase security and performance advisors
- **Future**: Upgrade to distributed rate limiting (Upstash Redis) if abuse patterns emerge

## T14a fix — External Data "not configured yet" (2026-12-08, branch: task/t14a-external-fix)
**Root cause:** the deployed `aipt-external-clients` function differs from the repo, and its message
"External data is not configured yet." means the `AIPT_*` secrets are missing on `davupzevvsngppcrynoj`.
Also, `AIPT_API_URL` cannot be `127.0.0.1:8000`: Supabase runs in the cloud and cannot reach a local PC.

**Done (code):**
- `supabase/functions/aipt-external-clients/index.ts`: role check via `profiles` (administrator /
  sub_administrator, status active; clients now get 403), `AIPT_API_URL` normalized (a trailing
  `/api/external[/clients|/data]` is stripped), private key accepted as PEM or bare base64, 25 s upstream
  timeout, friendly errors (401/403/503/502), Laravel reason passed back as `upstream_message`.
- `frontend/app/admin/external-clients/page.tsx`: shows `upstream_message` next to the error.
- Signing tested: signatures from the function's code verify with PHP `openssl_verify` (Laravel's method)
  for PEM, bare base64, and escaped-`\n` keys.

**Next (needs the user):**
1. Start a tunnel to local Laravel (cloudflared or ngrok; neither is installed yet).
2. Set secrets on `davupzevvsngppcrynoj`: `AIPT_API_URL` (tunnel URL), `AIPT_API_KEY`, `AIPT_PRIVATE_KEY_B64`.
   The API key must belong to the `api_integrations` row whose public key matches the private key.
3. Deploy the function (Supabase CLI + access token are not on this machine) after confirming the production deploy.
4. Test: administrator 200, client 403, no login 401.

**Decisions:** tunnel for testing (not the production Laravel yet). Role is read from `profiles`, as the rest of the app does.
**Open question:** CLAUDE.md says `users.role`, but the app uses `profiles.role`. Confirm which name is canonical.

### T14a fix, part 2: role-based route guard (2026-12-08, same branch)
**Decision (user):** `/admin/*` = administrator only (sub_administrator blocked too). `/client-dashboard/*` = client only.
External data function = administrator only.
- `frontend/middleware.ts`: server-side role guard. Reads `profiles.role` + `status`; a wrong role is redirected to
  their home (`/overview` or `/client-dashboard`); not active or no profile goes to `/login`.
- `frontend/src/lib/permissions.ts`: new action `use_admin_pages` (administrator only). `use_client_dashboard` is now client only.
- `frontend/src/lib/auth/role-routing.ts`: `destinations` exported and reused by middleware (no duplicate map).
- `aipt-external-clients`: `ALLOWED_ROLES` = administrator only (still needs deploy).
**Tests:** guard matrix checked for all roles; dev server: all listed links redirect to /login when not logged in (307).
**Open:** the admin sidebar still shows the `/admin/*` links (News Feed, External Data) to sub_administrator; clicking one redirects to /overview. Hide them by role? (needs the user's decision)

## L1a — Laravel local integration (2026-12-08, branch: task/t14a-external-fix)
**Root cause:** the page called the remote Supabase Edge Function, which cannot reach `127.0.0.1:8000`. No
Next.js server code read `LARAVEL_API_*`, and `LARAVEL_API_URL` pointed at XAMPP (`localhost/AIPT/public`).
**Done:**
- `frontend/app/api/admin/external-clients/route.ts` (server-only, administrator, GET-only, RSA-SHA256 signing):
  `source=all` uses `LARAVEL_API_PATH` (`/api/external/clients`); other sources use `/api/external/data?source=X`.
- `frontend/app/admin/external-clients/page.tsx`: calls the route; shows `departments[]` as a comma list.
- `frontend/.env.local` (not committed): `LARAVEL_API_URL=http://127.0.0.1:8000`; `LARAVEL_API_KEY`, `LARAVEL_API_PRIVATE_KEY` server-only.
**Tests (actually run):** Artisan on :8000 running; signed GET `/api/external/clients` 200 (60 clients);
`/data?source=countries` 200; `/data?source=trademark_clients` 200; Next route without login 401; page without login 307 to /login.
**Not yet run:** logged-in administrator in the browser; Postman (by the user).
**Not deployed.** The Supabase Edge Function is no longer used by this page (kept, unchanged).

### L1a, part 2: External Data UI + Laravel SQL fixes (2026-12-08)
- **Laravel** (`D:\AIPT`, branch `task/l1a-external-sql-fixes`, commit `644f35f47`): `ExternalDataController` fixed for 4
  sources with SQLSTATE 42S22: litigation/patent clients (`li_countries.name` / `pt_countries.name`), categories
  (`name as category_name`, no `deleted_at`), sec_tickets (join `categories` via `category_id`). SELECT only.
- **Route:** Laravel 5xx messages (raw SQL, DB host/name) are no longer sent to the browser; they are logged server-side.
- **Page** `/admin/external-clients`: MUI layout using theme colors only (no inline styles), source select,
  debounced search, column sorting (number/date/text), MUI pagination 25/50/100, sticky header, chips,
  skeleton rows, error with Retry, Excel + PDF via the existing `DataTransfer` (exports all filtered+sorted rows).
- **Tests:** signed GET 200 for all 31 sources + `/clients`; route 401 and page 307 without login; tsc clean.
- **Not yet run:** logged-in browser test and actual Excel/PDF download (user).
- **Note:** `pt_clients` has `deleted_at` but the patent queries do not filter it (soft-deleted patent clients appear). Decision needed.

### L1a status summary (2026-12-08)
- **Done:**
  - Local Laravel integration works.
  - All 31 sources and `/clients` return 200.
  - The UI has search, sort, pagination and Excel/PDF export.
  - Results are recorded in `ipt-connect-pack/docs/tasks/L1a-laravel-integration.md`, section 13.
- **Next (user):**
  - Browser test logged in as administrator, including the Excel and PDF downloads.
  - Postman test.
  - Then merge `task/l1a-external-sql-fixes` in `D:\AIPT` and `task/t14a-external-fix` here (never push to `main`).
- **Open questions:**
  1. Filter `pt_clients.deleted_at` in the patent queries?
  2. Hide the `/admin/*` sidebar links from sub_administrator?
  3. Keep or remove the unused `aipt-external-clients` Edge Function?
  4. CLAUDE.md says `users.role`, but the app uses `profiles.role`. Update CLAUDE.md?
- **Decisions made:**
  - `/admin/*` is administrator only and `/client-dashboard/*` is client only.
  - L1a is local only and GET only.
  - Laravel 5xx details are never shown in the browser.
- **User answers (2026-12-08):**
  - Roles confirmed: `/admin/*` is administrator only and `/client-dashboard/*` is client only.
  - Q2: do NOT hide the sidebar links.
  - Q3: asked for a production impact check (see below).
- **Production impact check (read-only, nothing changed):**
  - `main`, the live app, still calls the `aipt-external-clients` Edge Function. Deleting the function now would break the live External Data page.
  - If this branch is deployed as it is, production shows no data:
    - the route only allows `http://127.0.0.1` / `localhost`;
    - `amplify.yml` does not write `LARAVEL_API_*` to `.env.production`;
    - the Amplify server cannot reach a local Laravel anyway.
  - Before production we need a decision:
    - production Laravel URL (https);
    - the IP allowlist for Amplify/Supabase egress;
    - deploying the 4 SQL fixes to production Laravel.
- **Q1 done:** the three `pt_clients` queries in Laravel (`/clients`, `source=all`, `patent_clients`) now filter `deleted_at IS NULL`.
  Commit `6c3d96e4c` on `D:\AIPT` branch `task/l1a-external-sql-fixes`.
  Tests: 200 for `/clients` (60), `source=all` (80) and `patent_clients` (20).
  The local database has 0 soft-deleted rows, so the counts did not change.
- **Q4 done:** CLAUDE.md now says `profiles.role` / `profiles.status` / `public.profiles` (the real table). No code changed.

## L1b: production prep for External Data (2026-12-08, branch: task/l1b-production-external)
**Decisions (user):**
- Blank `allowed_ips` on the production Laravel integration. Protection comes from the API key, the RSA signature, the 120s timestamp and the nonce.
- Plan approved.
**Done:**
- `route.ts`: accepts `https://` for any host, or `http://` on 127.0.0.1/localhost only. Error text is generic; details are logged server-side.
- `amplify.yml`: writes `LARAVEL_API_URL/PATH/KEY/PRIVATE_KEY` to `.env.production` only if set (server-only, never NEXT_PUBLIC).
**Tests:**
- YAML parses.
- tsc clean.
- Route returns 401 and the page 307 without login.
- Simulated the amplify.yml write with a FAKE RSA key, loaded through `@next/env`, and the key parsed.
**User actions (not done by Claude):**
1. Amplify Console, on a preview branch first, set:
   - `LARAVEL_API_URL` = the https URL of aipterp.com
   - `LARAVEL_API_PATH` = `/api/external/clients`
   - `LARAVEL_API_KEY`
   - `LARAVEL_API_PRIVATE_KEY` (one line with `\n`)
2. On production Laravel, deploy `ExternalDataController` (commits `644f35f47` and `6c3d96e4c`) and leave the integration's `allowed_ips` blank.
3. Test the preview, then merge to main. Remove the `aipt-external-clients` Edge Function only after production works.

## L1c: client Requirements page reads from Laravel (2026-12-08, branch: task/l1c-client-requirements-laravel)
**Decision (user):** `/client-dashboard/requirements` uses Laravel requirements instead of Supabase, locally and in production.
- Verified first: signed `GET /api/external/data?source=requirements` on local Laravel returned 200 with 20 rows
  (`id, Requirements, country, procedure, created_at`). No row was missing a country or procedure.
- New `frontend/src/lib/laravel-api.ts`: the shared, server-only, signed Laravel GET (moved from the admin route, same behavior).
- `app/api/admin/external-clients/route.ts` now uses the helper. Same guard and same responses.
- New `GET /api/client/requirements`: always `source=requirements`. Allows administrator, or a client with
  `requirements.view`, using the shared permission map (the same rule as the old Edge Function).
  Rows are mapped to the page's existing shape.
- `ClientReference.tsx`: `/api/...` paths call this app's own routes. The client requirements page uses `/api/client/requirements`.
- Production works through the env vars `amplify.yml` already passes. No new variables.

**Open questions**
- Laravel `requirments` has no service and no flag: the Service filter shows nothing and cards show no flags. Should we extend the Laravel query?
- Laravel has no `client_visible` flag, so clients now see every Laravel requirement.
- "Manage records" (admin form on the same page) still edits Supabase requirements, which this page no longer shows.
- Production also needs the L1b steps: `ExternalDataController` deployed on aipterp.com and the Amplify env vars set.
- **L1c update (2026-12-08):**
  - Service filter hidden (user: no services in Laravel).
  - Country and Procedure now list every Laravel country and procedure (the route calls `requirements`, `countries` and `procedures` in parallel).
  - Requirements PDF is A4 portrait in Times New Roman, through the shared `printHtml()` in `table-files.ts`.
  - Full notes are in `ipt-connect-pack/docs/tasks/L1a-laravel-integration.md`, section L1c.
  - **Open:** Laravel `requirments.approval_status` is not filtered. Should clients see only approved rows?

## T116a: client UI template modification, lavender (2026-12-09, branch: task/client-ui-lavender)
**Decisions (defaults applied when user said "proceed"; change if wrong):**
- D1: lavender `#8466E7` on client pages only. Admin stays `#17a2b8`. CLAUDE.md design rule updated.
- D2: Times New Roman everywhere (CLAUDE.md rule), not the sans-serif in templates 1–2.

**Done**
- `client-theme.css`: lavender tokens + `--client-page-bg #F8F7FD`. All client CSS already reads these tokens.
- Shell (`client-home.css`, `ClientShell.tsx`): 96px header, lavender frame with rounded light content area,
  darker card footer strip, larger card labels, footer text "Technical Support Services".
- Fixed garbled shell translations (`Â©`, unreadable Arabic/Chinese; committed broken since `a48d290`).
- Schedule of Fees (client view): heading + subtitle, "Available documents" panel, 3/2/1-column file cards with
  Download button, skeleton cards while loading.
- Quotations: sort select no longer cut off; Date header uppercase like the others.
- POA: empty preview message centered (was one word per line, cut off).
- Requirements: a bullet is no longer split across two columns; 2 columns only with 4+ bullets.

**Next / open**
- Visual check of the 5 pages while logged in as a client (pages need a session).
- `npm run lint` fails: no ESLint config in the repo (`next lint` with ESLint 9). Pre-existing.

## T116b: login redesign + circles logo (2026-12-09, branch: task/client-ui-lavender)
- New `frontend/public/images/aipt-circles-logo.svg` (template logo). Used on login and in the client header white pill (with divider).
- `/login`: centered card on `#F8F7FD` matching `frontend/UI/login_redesign.png`; SVG mail/lock/eye icons; side artwork removed
  from login only. Logic, lockout, unblock request and modals unchanged. Inline `#17a2b8` in locked modal moved to CSS.
- Login reads the lavender tokens from `client-theme.css` (`.login-page`), so there is one token source.
- Checked with Playwright (Edge) at 1440/768/390: matches template, no horizontal scroll, validation states OK.
- **Open:** register, forgot-password, invite, change-password still use the old split layout (not requested).
- **Open:** the 8 client pages still need a logged-in visual check (Chrome extension or a local test client account).
- **T116b update (user approved "proceed"):** all sign-in pages now use the centered card.
  - New shared `src/components/AuthCard.tsx` (logo, card, © footer) + `app/auth-centered.css` (global). `login.css` removed (moved into it).
  - Pages: login, register, forgot-password, forgot-password/verify-otp, invite, change-password, login/waiting.
    Side artwork removed from these pages (`AuthArtwork` component kept, now unused).
  - Fixed: waiting page lost its styles after the login rewrite; inline teal on the waiting timer; register teal colors
    tokenized; password checklist showed `?` instead of a check mark; Arial in register controls.
  - Checked with Playwright (Edge) at 1440/768/390: no horizontal scroll, no errors. verify-otp and change-password redirect
    without a pending reset (expected), so they were checked through the shared CSS only.
  - Claude in Chrome was not connected, so the 8 client pages are still not visually checked.
- **T116b/T116a update (user choices 2026-12-09):**
  - Sign-in pages: full lavender `#8466E7` background (user chose this over the light background), white card, white © line.
  - Dashboard: footer moved out of the content area, full width under the rail, text `AIP&T All rights reserved` |
    `Technical Support Services` with dividers (4 languages). Dashboard home sits in a rounded light panel with a lavender edge.
  - Login/register re-checked at 1440/768/390 (no horizontal scroll). Dashboard footer/panel not visually checked (needs a client login).
- **Logo fix (2026-12-09):** user saw an empty white pill with a circle outline in the client header. Cause: the browser was
  running stale JS with the old white `aipt-client-logo.svg` (white on the new white pill) while the new CSS had loaded.
  The compiled dev chunk already had `aipt-circles-logo.svg`.
  - Header pill now clips its content (`overflow:hidden`), so no logo can stick out of it.
  - Tutorial video dialog on the dashboard now also uses the circles logo in a white pill.
  - The circles logo is now the only logo in the client dashboard. `aipt-client-logo.svg` is kept, no longer used by client pages.
  - Rendered header + tutorial header with the real CSS at 1440 and 390 px: logo shows correctly.
  - User action: hard refresh (Ctrl+Shift+R), or restart `npm run dev` if the old logo still shows.

### Next
- Visual check of the 8 client pages while logged in (needs Claude in Chrome connected or a local test client account).
- Then merge `task/client-ui-lavender` (no push to main without approval).

### Open questions
- Laravel requirements: filter by `approval_status`? Extend query with service and flag? (from L1c)
- `npm run lint` has no ESLint config (ESLint 9). Add one?
- **Language logo + Filipino removed (2026-12-09, user request):**
  - New `frontend/public/images/aipt-circles-logo-zh.svg` (爱 啊 皮 爱 替, same circles/colors, white outline on characters).
  - `clientLogoSrc(language)` in `ClientDashboardLanguageSelector.tsx`: Chinese logo for `zh`, English logo for `en` and `ar`.
    Used by the client header and the dashboard tutorial dialog. Sign-in pages keep the English logo (no language menu there).
  - Filipino removed from the client language menu, the `DashboardLanguage` type (now `ar | en | zh`, `as const`) and all
    client translations (shell, dashboard, support chat, auto-translator). A saved `fil` preference falls back to English.
  - Shared `isDashboardLanguage()` replaces the 2 copied language-list checks.
  - Not changed: Edge Function `google-translate` still accepts `fil` (backend, unused now; no deploy needed).
- **Translation error (2026-12-09):** "Google translation is not configured on the server." comes from the
  `google-translate` Edge Function: secret `GOOGLE_TRANSLATE_API_KEY` is not set on the Supabase project
  (also not in local `.env.local`). Arabic/Chinese page translation cannot work until it is set.
  - Frontend: `ClientAutoTranslator` now logs this handled failure with `console.warn` (page already shows the friendly
    "could not be translated" message with Retry), so the Next.js dev error overlay no longer pops up.
  - **User action:** set the secret on the target project (Dashboard > Edge Functions > Secrets, or
    `supabase secrets set GOOGLE_TRANSLATE_API_KEY=... --project-ref davupzevvsngppcrynoj`). Never commit the key.
  - **Open:** the function checks `profiles.approval_status` / `profiles.account_status`, but the app now reads `profiles.status`
    (CLAUDE.md). If those old columns are not kept in sync, clients will get 403 after the key is set. Decide: update the function
    to `status = 'active'` (needs a deploy) or keep the old columns.
- **Decision (user, 2026-12-09): option (a).** `google-translate` Edge Function now checks `profiles.status = 'active'`
  (plus role `client` and `client_id`) instead of `approval_status` / `account_status`; `fil` target removed.
  - **Not deployed yet:** `npx supabase functions deploy google-translate --project-ref davupzevvsngppcrynoj` failed with
    `AccessTokenRequiredError` (CLI not logged in on this machine). User runs `npx supabase login` once, then the deploy.
  - **Open:** 9 more functions still check the old columns: client-permissions, client-updates, login-otp, news-feed,
    notifications, poa, pricing-sheet, projects, quotations. Same fix needed? (decision pending)
- **Schedule of Fees re-matched to template (2026-12-09):** rendered the page with the real CSS (all `layout.tsx` imports +
  page CSS) in Edge at 1894/1440/768/390 and fixed what differed:
  - "Available documents" header was a lavender bar (global `client-card-headers.css`); now white with a light line, as in the template.
  - Light borders via new token `--client-line #E6E2F3` (client-theme.css); lavender outline Download buttons; subtitle 15px.
  - Removed stale mobile rules from the old icon-tile design that forced 125px auto-fit columns on phones (names broke per letter).
  - Download icon no longer shrinks; grid is 3 columns ≥1500px, 2 columns 1000–1499px, 1 column below.
  - Font stays Times New Roman (CLAUDE.md), the template's sans-serif is the only remaining difference.
- **Schedule of Fees validated against `frontend/UI/schedule_of_fees_redesign.png` (2026-12-09):** rendered with the real
  shell markup + all real CSS in Edge at 1894/1440/768/390. Page body matches (heading, white panel header, light lines,
  red PDF icons, lavender outline Download buttons, 3/2/1 columns, no horizontal scroll).
  - Fixed: back button in the client rail pointed → on subpages after the user pressed Back once (collapsed state kept
    from the dashboard). `ClientShell` now applies `is-collapsed` only on `/client-dashboard`; subpages always show ←.
  - Kept on purpose: Times New Roman (CLAUDE.md); shared header follows `dashboard_purple.png` (Customer Service icon,
    avatar chevron); the "N" in the template is the Next.js dev badge.

## T15b — Quotation form: procedures from the fee workbook per pricing tier (branch `task/t15b-quotation-procedures`, 2026-12-09)
- **Problem:** the Procedure list came from the `procedures` table, so before a country was picked it showed procedures that the
  fee workbook has no price for. Staff fee lookups always used the generic (no-suffix) tabs instead of the selected client's
  `(Chinese)` / `(Non Chinese)` tabs. A failed fee rebuild after a workbook save was ignored without any message.
- **Changed:**
  - `quotations` Edge Function:
    - New `pricingClientType()` (client = own tier, staff = `client_id` param) and `currentRevision()`.
    - `fee_lookup`, `class_rates` and `addon_fees` use these two helpers (three duplicated blocks removed).
    - Lite lookup returns `client_type` on `available_fees` and now reports `proceduresError`.
  - `frontend/app/quotations/page.tsx`:
    - Country and Procedure lists only show workbook entries for the quoted client's tier and the selected service
      (and country, once chosen).
    - The fee cache is keyed by tier and `client_id` is passed to fee lookups.
    - The procedure dropdown shows a message when it is empty.
  - `frontend/app/spreadsheet/page.tsx`: a fee refresh that fails after a save now shows a banner with "Retry fee refresh".
- **Tests:**
  - `tsc` clean. `npm run build` passed.
  - Regression scripts: list, validity and verification pass. `quotation-class-pricing-regression` and
    `quotation-request-regression` fail the same way without these changes.
- **Not deployed:** the `quotations` Edge Function needs
  `npx supabase functions deploy quotations --project-ref davupzevvsngppcrynoj`.
  The frontend works with the old function until then, but staff tier filtering only applies after the deploy.
- **Defaults chosen (user said "proceed" without picking):**
  - Workbook procedure headers must still match a `procedures.description`. Unmatched headers stay hidden.
  - A client with no tier sees the existing "no pricing type" message.
- **Open:**
  - Live data was not checked (the read-only DB query was blocked). Confirm in the UI that Chinese and Non Chinese clients
    see Registration / Search / Renewal / Recordal of Assignment / Change of Name or Address.
  - If any of these is missing, add it to `procedures` or decide to show workbook names directly.
- **T15b follow-up (2026-12-09): empty Procedure list validated.** `frontend/scripts/diagnose-quotation-procedures.cjs`
  (read-only) against production, revision 62, Afghanistan / Trademark / Chinese:
  - The workbook has fee rows for Registration, Search and Renewal. Catalog: Registration and Search are client-visible,
    Renewal has `client_visible=false`.
  - The workbook headers "Recordal of Assignment" and "Change of Name or Address" never become fee rows. The catalog names
    are "Recording of Assignment" and "Change of Name/Address", so the parser drops them.
  - Repo logic would show Registration and Search, but the page showed nothing. The deployed `quotations` function is
    older and does not return `available_fees` (the CLI is not logged in, so the deployed version could not be read).
    The frontend filtered every procedure against that missing field.
  - **Fix:** after a country is picked, the procedure list comes from that country's `fee_lookup` (already deployed).
    The empty list shows "Loading procedures…" or "Select a country first." when those apply.
  - **Decisions pending:** make Renewal client-visible? Rename the catalog procedures or the workbook headers so that
    Recordal of Assignment and Change of Name or Address match? A workbook re-save is needed afterwards to rebuild fees.

## T15c — Procedures come from the fee workbook (branch `task/t15c-dynamic-procedures`, 2026-12-09)
- **Decision (user):** the spreadsheet is the source of truth. The Procedure list shows the workbook procedures for the
  selected service, country and pricing tier (Chinese / Non Chinese), even without a catalog row or catalog visibility.
- **Audit (production, revision 62):**
  - The saved workbook has only 6 sheets: Trademark, Patent and the Up to 3 / Up to 5 / Multi-class sheets for Chinese,
    and Trademark for Non Chinese.
  - The Non Chinese Patent, Design and Copyright tabs shown in the editor were not saved, probably because of the
    "Failed to fetch" error.
- **Changed:**
  - `_shared/spreadsheet-fees.ts`: a header uses the catalog spelling only when a procedure of the **same service**
    matches; otherwise the header text is kept. This fixes the cross-service "last match wins" bug.
  - `quotations/index.ts`:
    - The fee rebuild passes each procedure's service.
    - The save step no longer requires a catalog row; the same-category fee row ties the procedure to the service.
      Workbook-only procedures have no requirements.
  - `quotations/page.tsx`:
    - Procedure options are the priced fee rows of the selected country, tier and service, read from `fee_lookup`.
    - Procedure is disabled until a country is chosen. A country change clears the selection; a tier or client change
      drops procedures that are no longer priced.
    - Loading, empty and error states, with Retry on the error.
    - Only missing cache keys are fetched, results are merged, and stale responses are ignored.
  - `spreadsheet-fees.test.ts`: 2 new tests. `scripts/diagnose-quotation-procedures.cjs`: new `--headers` mode.
- **Dry run of the new parser on the saved workbook (read-only):**
  - Trademark, Chinese and Non Chinese: Registration, Search, Renewal, Recordal of Assignment, Change of Name or Address
    (176–177 countries).
  - Patent, Chinese: 26 procedures across 16 countries. Before this change, Patent produced no fee rows.
  - Non Chinese: no class-rate sheets are saved.
- **Tests:**
  - `tsc` clean. `npm run build` passed.
  - Quotation list, validity and verification regressions pass.
  - Parser checks (2 old tests + 2 new) were replayed in Node and pass. Deno is not installed here.
- **To go live:**
  1. `npx supabase login`, then `npx supabase functions deploy quotations --project-ref davupzevvsngppcrynoj`.
  2. Open the spreadsheet, check that all Chinese and Non Chinese tabs are present, and press "Update Database".
     This saves the missing tabs and rebuilds the fee data with the new parser.
  - Until then the list shows only the procedures already in the fee data (Registration, Search, Renewal). With the old
    function, a client cannot save Renewal ("does not belong to the selected service").

## T15d — Quotation Procedure list shows the /procedure catalog (branch `task/t15d-catalog-procedures`, 2026-12-09)
- **Request (user):** show the procedures from `/procedure` in the Procedure selection of `/client-dashboard/quotations`.
- **Decision (user):** list every catalog procedure for the selected service. Procedures with no workbook fee for the
  chosen country are greyed out, labelled "No fee for this country", and cannot be selected. Workbook-only procedures
  (no catalog row) are no longer listed (this replaces the T15c "workbook headers" list).
- **Changed (frontend only, no DB or Edge Function change):**
  - `frontend/app/quotations/page.tsx`:
    - Procedure options = `lookup.procedures` for the selected service. Clients only get procedures marked
      "Show to clients" (filter already in the `quotations` lookup).
    - The list opens once a service is picked. Before a country is picked it says "Select a country to choose procedures."
    - A procedure is selectable only when the workbook prices it for every selected country in the pricing tier.
      `availableProcedures` now means "priced catalog procedures", so cart, requirements and validation logic are unchanged.
  - `frontend/app/quotations/client-quotation.css`: greyed-out style and "No fee" label.
- **Tests:** `tsc` clean, `npm run build` passed; list, validity and verification regressions pass.
- **Open:** catalog "Recording of Assignment" / "Change of Name/Address" vs workbook "Recordal of Assignment" /
  "Change of Name or Address" do not match, so those two show as "No fee" until the names are aligned
  (rename in `/procedure` or in the workbook, then press "Update Database").

## T15e — Rename two Trademark procedures to match the workbook (branch `task/t15e-rename-procedures`, 2026-12-09)
- **Request (user):** rename the two catalog procedures whose names did not match the workbook headers (T15d open item).
- **Migration:** `backend/supabase/migrations/202612090001_t15e_rename_procedures_to_workbook.sql` (idempotent; matched by id
  and old name). Renames `description` and `detail_text`:
  - `b199283c…` Recording of Assignment → **Recordal of Assignment**
  - `cc13828a…` Change of Name/Address → **Change of Name or Address**
- **Applied:** by the user in the Supabase SQL Editor on production `davupzevvsngppcrynoj` (2026-12-09 13:00 UTC).
  The first runs did not reach these rows; the final run used an equivalent single `update … returning` statement.
- **Verified (read-only REST, production):** both rows have the new names, `updated_at` 2026-12-09 13:00 UTC; no rows left
  with the old names; requirements still linked (27 and 9).
- **Decision (user):** apply straight to production without a staging test (staging is do-not-write; 2-row data change).
- **No audit_logs row:** `audit_logs.actor_id` must be a real user and a migration has none; the migration file and commit
  are the record.
- **Notes:** old quotations keep the old printed names. `backend/.env` `SUPABASE_DB_PASSWORD` is rejected by the production
  pooler (stale?) and the Supabase CLI is not logged in, so migrations cannot be applied from here.
- **Next (user):** open the spreadsheet and press "Update Database" to rebuild fees, so these two procedures get prices
  and become selectable in the quotation Procedure list.

## T15f — "Update Database" always refreshes quotation fees (branch `task/t15f-force-fee-refresh`, 2026-12-09)
- **Problem:** fees were rebuilt only when a save created a new workbook revision. Pressing "Update Database" with no cell
  changes showed "already up to date" and skipped the rebuild, so the T15e rename and the T15c parser deploy never reached
  `materialized_fees` (production still at revision 63, written 11:34 UTC).
- **Changed:** `frontend/app/spreadsheet/page.tsx`:
  - A manual "Update Database" now rebuilds fees for every sheet, also when nothing changed (early-return path and
    same-revision save path). Autosave still rebuilds only on a new revision.
  - Message: "The database is already up to date. Quotation fees are being refreshed." Failures use the existing
    "Retry fee refresh" banner.
  - The per-sheet materialize upserts on the same revision, so missing rows are added. Rows no longer produced by the
    parser are not removed until the next new revision.
- **Tests:** `tsc` clean, `npm run build` passed.
- **Also from this session:** the T15c `quotations` deploy was done by the user (not verifiable from here: CLI not logged in).
- **Next:** press "Update Database" on localhost; verify Recordal of Assignment / Change of Name or Address fee rows.
- **Result (2026-12-09 13:11 UTC, revision 63):** after a manual "Update Database" on localhost, Recordal of Assignment and
  Change of Name or Address have USD fees in 174 countries for both Chinese and Non Chinese (Afghanistan: all 5 Trademark
  procedures priced).
- **Open:** Patent (Chinese) still materializes only 3 procedures (T15c parser predicts 26 across 16 countries), so the
  T15c `quotations` deploy may not be on `davupzevvsngppcrynoj`; check the Edge Functions page, redeploy if needed, then
  "Update Database" again. 174 vs 175–176 countries in the dry run is not investigated yet.

## Verification — /procedure catalog vs client quotation Procedure list (2026-12-09, read-only, no code change)
- Both read the `procedures` table (`deleted_at is null`). Clients get only rows with "Show to clients" on, per service;
  a row is selectable only when materialized_fees (revision 63) prices it for the country and tier.
- Production: Trademark 36 rows (33 shown to clients; hidden: Acceptance, accepted, Trademark Renewal with penalty);
  selectable: Registration, Search, Renewal, Recordal of Assignment, Change of Name or Address (174–175 countries).
  Patent 4 rows; Chinese tier prices New Patent Application (16) and Substantive Examination (15); Non Chinese prices none.
- **Gap found:** service is named "Copyrights" in `services`, but the quotations lookup only keeps 'Copyright', so
  "Copyright for Registration" never reaches the client list. Needs a decision (rename service, or map the name).
- Data notes: "Change of Agent" exists twice in Trademark; Patent has a "test" row; workbook Patent "Claiming Priority"
  has fees but no catalog row.

## T15g — "Copyrights" service reaches the client quotation lists (branch `task/t15g-copyrights-service`, 2026-12-09)
- **Request (user):** fix the gap above. Decision: map the name in code (renaming the service is not allowed by rule 5).
- **Changed (Edge Function only, no DB change):**
  - `backend/supabase/functions/_shared/spreadsheet-fees.ts`: `categoryForSheet` is exported and also accepts plural
    names (Trademarks, Patents, Designs, Copyrights).
  - `backend/supabase/functions/quotations/index.ts`: new `serviceCategory()` maps each `services.service` name to its fee
    category in the lookup (services, procedures), requirements, workbook-parser procedure list and quote save
    (procedure id match; service check now compares mapped names). The Services dropdown shows "Copyright".
- **Tests:** TypeScript syntax check of both files passed (Deno not installed here, so no `deno check`/`deno test`).
  Replay on production data: client lookup goes from 37 to 38 procedures; "Copyright / Copyright for Registration" added.
- **Next (user):** deploy `quotations` (`supabase functions deploy quotations --project-ref davupzevvsngppcrynoj`), then
  press "Update Database" so Copyright workbook fees match the catalog procedure. Until the workbook prices it, the
  procedure shows greyed out ("No fee for this country").

## T15h — Procedure list: priced procedures first (branch `task/t15h-priced-procedures-first`, 2026-12-09)
- **Request (user):** after Services / Project and Country, show the /procedure database procedures accurately.
- **Decisions (user):** keep listing every catalog procedure for the service, but put the selectable (priced) ones on top
  and the greyed-out "No fee for this country" ones below. Type of class stays as is (class types the workbook prices for
  the chosen country, shown after a priced procedure is ticked).
- **Facts found:** `procedures` has no country column; country links exist only through workbook fees and (sparse)
  `requirements` rows (e.g. Philippines 0, Saudi Arabia 3). Class rates are per country + class type, not per procedure.
- **Changed:** `frontend/app/quotations/page.tsx`: new `procedureOptions` (= `availableProcedures` then the unpriced
  catalog rows); the client Procedure dropdown renders it. Selection, cart and validation logic unchanged.
- **Tests:** `tsc` clean. `npm run build` not run (avoids clashing with the running dev server).

---

## Agent team (Claude Code subagents) ✅ (branch `chore/agent-team`)
- Added `.claude/agents/`: pm-lead, database-engineer, backend-api, frontend-ui, qa-tester
- pm-lead edits `docs/` only; qa-tester is read-only (Read/Glob/Grep/Bash); others can edit code
- database-engineer follows "Target confirmed" above; never writes to projects marked "do NOT write"
- Next: use them per task, e.g. "use pm-lead to plan <task>", then "use qa-tester to verify"

## L1d: client Requirements show approved only (2026-12-11, branch: task/l1d-requirements-approved, both repos)
**Decisions (defaults accepted by user):**
- Clients see only Laravel requirements with `approval_status = 'approved'`. A missing status hides the row (fail closed).
- Admin External Data still shows every row, now with a Status column.
- "Manage records" on the client page unchanged. Uncommitted files in `D:\AIPT` left alone.
**Changed:**
- Laravel `ExternalDataController::requirements()`: also SELECTs `requirments.approval_status` (no filter, SELECT only).
- `frontend/app/api/client/requirements/route.ts`: `.filter(isApproved)` before mapping; status is not sent to the browser.
- `frontend/app/admin/external-clients/page.tsx`: Status column for the requirements source.
**Tests (qa-tester, local):**
- `php -l` clean. Signed GET `source=requirements`: 200, 20 rows, all with status (approved 4, pending 8, disapproved 8). The client route keeps 4.
- `tsc --noEmit` 0 errors. Without login: route 401, both pages 307 to /login.
- **Not run:** lint (`next lint` has no ESLint config and prompts interactively); real client login check (needs `CHECK_CLIENT_EMAIL`/`CHECK_CLIENT_PASSWORD`).
**Open:**
- Country/Procedure filters still list every value, even ones with no approved requirements. Narrow them?
- Production: Laravel change must be uploaded to aipterp.com before deploy, or clients there will see no requirements (fail closed). L1b steps still pending.
- **Checked 2026-12-11:** live aipterp.com returns no `approval_status` (0 of 720 rows), so the client Requirements page shows **no rows** when pointed at live (local `.env.local` now is).
- L2a waits on the tenant to Laravel client mapping choice (A/B/C/D).

## L1e: client Requirements filters list approved values only (2026-12-11, branch: task/l1e-requirements-filters)
**Decision (user):** Country and Procedure filters list only values used by at least one approved requirement.
**Changed:** `frontend/app/api/client/requirements/route.ts` builds `countries`/`procedures` from the approved rows (deduplicated by id). The page is unchanged.
**Tests (qa-tester, local):** `tsc` 0 errors. Signed GETs to local Laravel all 200: 4 of 20 rows approved, filters now list 4 countries and 4 procedures (was 20 and 20). Edge cases pass (no approved rows gives empty lists; unmatched names still listed; case variants listed once). Without login: route 401, page 307 to /login.
**Not run:** lint (no ESLint config), real client login.
**Open:** unmatched country names that differ only in case would list twice (not in today's data). Page shows "Loading requirements..." text instead of a skeleton (existing, against the speed rule).

## L1b update (2026-12-11): production uses row 4 (branch: task/l1b-live-row4)
**Decision (user):** production Next.js uses the existing Laravel `api_integrations` row 4 `Next.js local (rotated 2026-12-09)`, the same row on local XAMPP and live aipterp.com. No new row, no tinker, no v3 insert (Part B cancelled). Do NOT deactivate id 4. Disabling id 3 `Postman Local` is optional, later.
**Trade-off:** local and production share one credential; revoking it stops both.
**Verified (read-only, row 4 key, signed GETs to https://aipterp.com):**
- `.env.local` key and private key match row 4 (key16 `94e7abed72dff7da`, public key hash matches).
- `/api/external/clients` 200, 1754 groups; departments Patent, Accounting, Litigation only, so Laravel `984d47532` / `186006b7f` are not on live.
- `source=requirements` 200, 720 rows, `approval_status` on 0 of 720, so L1d `9591aff10` is not on live. `countries` 200 (260), `procedures` 200 (130).
- Local `.env.local` now has `LARAVEL_API_URL=https://aipterp.com` (old local value kept as a comment). Local Next.js reads live data.
- The api_key pasted in chat is the `partner` row (id 1), ending `…cce7`, now exposed. It cannot call the API without the partner private key; the partner owner should consider rotating it.
**Remaining production steps:**
1. Upload Laravel `ExternalDataController` commits `644f35f47`, `6c3d96e4c`, `984d47532`, `186006b7f`, `9591aff10` to aipterp.com. Until `9591aff10` is live, client Requirements shows no rows.
2. Amplify preview branch: `LARAVEL_API_URL=https://aipterp.com`, `LARAVEL_API_PATH=/api/external/clients`, `LARAVEL_API_KEY` + `LARAVEL_API_PRIVATE_KEY` same as `.env.local`.
3. Merge to main only after the preview works.
Details: `ipt-connect-pack/docs/tasks/L1a-production-dba-handoff.md` (top note, Part B, VERIFICATION LOG, REMAINING PRODUCTION STEPS).

## L1f: Requirements as plain text, shown from live (2026-12-11, branch: task/l1f-requirements-plain-text)
**Decisions (user):** plain text, not HTML. While live sends no `approval_status`, clients see all live requirements; once the field exists, approved only. Before uploading Laravel `9591aff10` to live, the DBA must check `SHOW COLUMNS FROM requirments LIKE 'approval_status';` (if missing, that upload would break the requirements source).
**Changed:**
- `frontend/src/lib/plain-text.ts` (shared): for HTML input only, Word list markers become "• ", Word comments/`<xml>` removed, raw line breaks are spaces, table rows with 2+ cells become "a | b" lines, empty trailing cells and stray "·" removed. Plain-text input is unchanged.
- `frontend/app/admin/external-clients/page.tsx`: `Requirements` converted once on load (table, search, sort, Excel/PDF).
- `frontend/app/api/client/requirements/route.ts`: sends plain text; new approval rule.
**Tests (qa-tester + main session, live read-only):** 720 rows, 0 leftover tags/entities/Word junk, 0 empty. Payload 11.5 MB HTML to about 361 KB text. Run-together bullets fixed (496 rows to 1). 17 of 17 plain inputs unchanged. Approval rule passes mock cases. Client route on live: 720 rows, 178 countries, 61 procedures. `tsc` 0 errors.
**Not run:** lint (no ESLint config); logged-out 401/307 (dev server was not running); real client login.
**Open:** 110 images in the Word text are dropped. If Laravel later sends `approval_status` as null on every row, clients see none (fail closed).

## L1g: Client Updates from Laravel on client Notifications (2026-12-11, branch: task/l1g-client-updates, both repos)
**Decisions (user, defaults):** show only updates sent to all clients until L2a; new section above the News Feed (kept); News Feed spinner replaced by skeleton; animation = staggered fade and slide-up (off with reduced motion); "requires acknowledgement" is a label only (no write).
**Changed:**
- Laravel `45b77a48f`: new read-only source `portal_client_updates` (published, not deleted, audience='all', newest first, max 500; section/country only if those columns exist; empty list if the table is missing). Never returns created_by, targets or acknowledgements.
- `frontend/src/lib/client-page-guard.ts`: shared `requireClientPageView(page)`, now used by the requirements route too (same behaviour).
- `frontend/app/api/client/updates/route.ts`: guard 'notifications'; plain text; Laravel 400 (source not on live yet) returns an empty list.
- `frontend/src/components/ClientUpdatesFeed.tsx`, `notifications/client-updates.css`, `notifications/page.tsx`: Requirements card design, skeleton, Read more, Show more (6 at a time), animation.
- `ClientNewsFeed.tsx` + `newsfeed.css`: skeleton instead of spinner.
**Tests (qa-tester):** `php -l` clean; SQL matches the migrations. Local signed GET 200 with 0 rows (no local table). Live returns 400 "Invalid source" (not uploaded), mapped to an empty section. Mapping tests pass. Guard refactor identical; permission regression script passes. `tsc` 0 errors. Without login: updates 401, requirements 401, page 307.
**Not verified (no data):** real rows, filters and the country join; animation and layout in a browser with data. Local XAMPP has no `portal_client_updates` table; live needs `45b77a48f` uploaded.
**Open:** date shown in the browser's timezone (can be off by a day near midnight); list items show with a blank line between them; targeted updates wait for L2a.

## L1h: Laravel private key accepted in any pasted format (2026-12-11, branch: task/l1h-private-key-format, from origin/main)
**Why:** production Requirements failed. Amplify first had the partner `LARAVEL_API_KEY` (fixed by the user to the row 4 key). The Amplify private key showed `-----END PRIVATE KEY-----` after a space, which Node cannot load (tested: ERR_OSSL_UNSUPPORTED).
**Changed:** `frontend/src/lib/laravel-api.ts` adds `normalizePrivateKey()`: rebuilds a standard PEM from literal `\n`, real line breaks, CRLF, spaces, quotes or one unbroken body line.
**Tests:** 9 of 9 paste formats sign identically to the original key; the real `.env.local` key gives the same signature with the old and new loader; empty input still gives "not configured"; `tsc` 0 errors.
**To go live:** merge this branch into main, then Amplify builds. Check the client Requirements page.
**Security (open):** the user's Amplify screenshots exposed a full private key (not row 4), parts of the row 4 private key, the partner api_key, and the Supabase service-role key, secret key and DB password. Rotate the Supabase secrets, then plan a new production Laravel key pair and deactivate exposed rows.
**AWS:** the claude.ai AWS connector could not be used from this session (sign-in refused), so Amplify build status and logs were not checked.

## L3a phase 1: admin-confirmed Laravel links (2026-12-12, branch: task/l3a-phase1-laravel-links, committed `31174e3`, not pushed, not applied to Supabase)
**Decisions (user):** dedicated `client_laravel_links` table; administrator confirms manually (suggestions only); Trademark/Patent/Litigation structure; keep Supabase projects; file names only; 3 helpers; no history comments to clients; no per-user department permissions; one Laravel client per company per department.
**Done:** migration (not applied anywhere except in-memory tests), SQL regression, admin routes, "Link Laravel records" step on the Users page. Details and results in `ipt-connect-pack/docs/tasks/L3a-integration-yourwork.md` section 10.
**Security correction (user, 2026-12-12):** the client tenant comes only from `client_memberships`: exactly one approved membership, active client, company not deleted. `profiles.client_id` is ignored; zero, several, pending, suspended or rejected memberships give no access.
**Tests:** isolated PGlite: SQL regression passes, including the membership cases; 12 of 12 mutations caught (incl. suspended/deactivated/locked/deleted users); API end to end 38 of 38; `tsc` 0 errors.
**Next (needs approval):** run the migration and the regression on a real Supabase branch; then the production migration; then Phase 2 (Laravel `client_projects` source).
**Also open from earlier:** L1h (`130e56f`) is on origin/main; confirm the production Requirements page works after the Amplify build. Rotate the Supabase keys shown in the Amplify screenshots.

## L3a review + Phase 2 investigation (2026-12-12, read-only, no code changed, no commit)
**Re-tested:** SQL regression passes, migration idempotent, API 38 of 38, `tsc` 0 errors.
**Bugs found (fixes proposed, not applied):** B1 `current_client_tenant_id()` ignores `clients.status`; a client of an Inactive company still reads links (proved in PGlite). B2 the admin panel picks the company from `profiles.client_id`, not the approved membership, so a wrong company could be linked. B3 Laravel 401/403 reach the browser as 401/403.
**Laravel findings:** trademark status is `methode_id` → `methodes` (real legal statuses on live); `related_TKT` chains are never set by Laravel, so the timeline should come from `trademark_change_logs` (Laravel's own `TrademarkActionTimelineService`); patent = `pt_clients_fks` (many clients per patent, no soft delete) → `pt_patent_tkts` → `pt_country_details_tkts` + `pt_step_logs`; `pt_histories` has no status; `li_case_audit_logs` is a staff audit, not a client timeline. The RSA signature does not cover the query string. 84 of 1000 live history comments contain staff names.
**Live:** aipterp.com still runs the old trademark source (no client_id); patent/litigation client sources return 500 (L1b not uploaded).
**Decisions needed:** D7 timeline source, D8 KPI status mapping, D9 several Laravel records per company per department, D10 sign the query string, D11 approved tickets only. Details: `ipt-connect-pack/docs/tasks/L3a-integration-yourwork.md` sections 11–14.
**Next (needs approval):** fix B1–B3 on this branch and re-test; then a Supabase branch run; then Phase 2 in `D:\AIPT` (local only).

## L3a fixes B1–B3 (2026-12-12, approved by the user; NOT committed)
**Changed:** migration (`current_client_tenant_id()` requires `clients.status = 'Active'`; edited in place, never applied); new `GET /api/admin/users/[id]/tenant` (company from the one approved membership, 409 "Fix this user's company membership first." otherwise); `LaravelLinksPanel` and the Users page use the user id, not `profiles.client_id`; `laravelGet()` maps Laravel 401/403 to 502 with a safe message and server-only log. Tests: SQL regression (4v–4y), API harness (+20), new `laravel-api-test.cjs`, stub check constraint.
**Tests:** SQL regression passes; API 58 of 58; laravel-api 17 of 17; `tsc` 0 errors; every new check fails when its fix is reverted (mutation runs).
**Not done:** no commit, push, merge, migration, Supabase connection or deploy. `frontend/next-env.d.ts` untouched (dev-server change), L4a file untouched.
**Next (needs approval):** commit these fixes; then a Supabase branch run of the migration and `client_laravel_links.sql`; then Phase 2 (decisions D7–D11).

## L3a QA verification of B1–B3 (2026-12-12, independent qa-tester, read-only; still NOT committed, no Supabase branch run)
**Verdict:** passed. B1–B3 work as specified; no High or Medium defects; no security or tenant-isolation defect. Diff has no unintended source changes.
**Re-run by QA:** SQL regression passes (idempotent, 4v–4y, 0 rows after ROLLBACK); API 58/58; laravel-api 17/17 (mocked); `tsc` 0 errors. Lint not run: no ESLint config, `next lint` stops at a setup prompt (predates L3a).
**Low findings:** odd fallback wording on the tenant route; two sequential panel requests; B2 part (a) replaced by the tenant route. Details: `ipt-connect-pack/docs/tasks/L3a-integration-yourwork.md` section 11.2.
**Decisions needed:** (1) tenant route: return 409 for client users who are not active (suspended, deleted, etc.)? (2) ESLint setup as a separate task?
**Next (needs approval):** commit the fixes; then a Supabase branch run of the migration and `client_laravel_links.sql`; then Phase 2 decisions D7–D11.

## L3a inactive-client correction (2026-12-12, approved by the user; committed locally, not pushed)
**Decision (user):** YES to QA open item 2. Non-active client users are refused by the admin company lookup.
**Changed:** `GET /api/admin/users/[id]/tenant` needs `profiles.status = 'active'` and an `Active`, not-deleted company; otherwise 409 "Fix this user's company membership first." (pending, suspended, deactivated, locked, deleted users; Inactive company, which was 200 before). Panel "Inactive" note removed. Guard order, staff 400, one approved membership and membership-only tenant unchanged. New API cases: active 200; five non-active statuses 409; Inactive company 409; sub_administrator 409 for a suspended client; client for another user 403.
**Tests:** API 66 passed, 0 failed (was 58); SQL regression passes (applied twice, 0 rows after ROLLBACK); laravel-api 17/17; `npx tsc --noEmit` 0 errors; mutations caught (no active-user check, only suspended blocked, no Active-company filter).
**Lint:** still unavailable (no ESLint config; `next lint` stops at a setup prompt). ESLint setup is a **separate technical-debt task**, not part of L3a, not done.
**Status:** QA final passed. B1–B3, this correction and docs committed locally (not pushed) on `task/l3a-phase1-laravel-links`, message `fix(l3a): enforce active client checks and harden Laravel links`. Nothing pushed, merged, deployed or applied to Supabase or production Laravel. Details: `ipt-connect-pack/docs/tasks/L3a-integration-yourwork.md` section 11.3.
**Next (each needs separate approval):** run the migration and `client_laravel_links.sql` on an isolated Supabase branch; then Phase 2 (decisions D7–D11).
**Tech debt (separate task):** ESLint setup.


## L4b client News Feed redesign (2026-12-12, approved by the user; committed locally, not pushed)
**Branch:** `task/l4b-newsfeed-search-filter` (from `task/l3a-phase1-laravel-links`), commit `L4b: client News Feed search, filters, pagination, small flags, slide-up details`.
**Decisions (user):** remove the large flag image ("image 1") from cards and details; remove the record metadata block at the bottom of News Details (News ID, Service ID, Last updated, Countries, Country record IDs).
**Changed (front end only):** `frontend/src/components/ClientNewsFeed.tsx`, `frontend/app/client-dashboard/notifications/newsfeed.css`. Small flag (from `flag_url`, code fallback) beside country names; debounced search (title, text, country, service); Country and Service filters; Newest/Oldest sort; Clear filters; "Showing x–y of n"; numbered pagination, 5 per page (replaces View All); slow staggered slide-up on detail sections and cards (off with reduced motion). No database, API or Edge Function change.
**Tests:** `tsc` no errors in the changed file. Lint unavailable (no ESLint config). Not checked in a browser (needs a signed-in client with news data).
**Known limit:** search, filters and pages run in the browser on the items `news-feed` returns. If news grows to hundreds, move search and paging into the `news-feed` Edge Function (separate task; its source is not in this repo).
**Update (user decision, same day):** both panels (News Feed and News Details) removed from `/client-dashboard/notifications`; only Client Updates remains there. `ClientNewsFeed.tsx` and `newsfeed.css` are kept in the repo (not deleted) so the panels can be restored by re-adding one line to the page. Sidebar label for this page is still "News Feed" (open question: rename?).
**Update 2 (user approved, same day):** sidebar label renamed "News Feed" -> "Notifications" (`app/client-dashboard/page.tsx`, 3 places). Client Updates (`ClientUpdatesFeed.tsx`, `client-updates.css`) now has: debounced search (title, text, country, section), Country and Section filters, Newest/Oldest sort, Clear filters, "x of n updates" count, shared `TablePagination` (6/12/24 per page, replaces "Show more"), small flag beside the country (country name -> ISO code via `src/lib/countries.ts`, image from flagcdn.com as on the Countries page; no flag if the name is unknown), slower staggered slide-up of cards and of the "Read more" text (off with reduced motion). Front end only; `tsc` no errors in changed files; not checked in a browser.

## Client Notifications filter fix + faster animation (2026-12-14, branch: task/notifications-design-l4b from task/l4b-newsfeed-search-filter, committed locally, not pushed)
**Decision (user):** build on l4b (Client Updates with search/filters/flags; News Feed stays removed). The earlier branch `task/notifications-design` (built on L3b, restyled News Feed) is kept but superseded.
- **Bug:** user's screenshot showed a huge search icon and a stretched filter row: l4b markup was served with the L3b-based `client-updates.css`, which has no icon size rule. Also, on l4b the shared `.requirements-filters input[type="search"]` rule outranked `.client-updates-search input`, boxing the input inside the search field.
- **Fix:** Client Updates rules scoped under `.client-updates` (higher specificity); input sits flat inside the search field; filters align to the bottom; select text normal weight; `ReferenceSearchIcon` has width/height 18 attributes so it never renders full size.
- Text is black (muted, ack, flags label); section keeps white cards and black text in OS dark mode; soft card shadow.
- Animation faster per user: 0.45s, 28px rise, 80 ms stagger (was 1.1s / 48px / 180 ms); Read more body 0.35s. Off with prefers-reduced-motion.
- **Tests:** `tsc` 0 errors; CSS parses (postcss). No browser check (needs a client login).

## Laravel client login → AIPTConnect (2026-12-16, branch: task/laravel-client-login, committed locally, not pushed)
**Decisions (user):** (1) bridge to Supabase: Laravel checks the client's password, then the server opens a normal Supabase session for the EXISTING active `client` profile with the same email (no auto-created accounts; one auth system); (2) Laravel first, then the existing Supabase login unchanged; (3) device limit enforced (over limit = hard deny, no approval flow for Laravel logins).
**Laravel:** no change. Uses existing `POST /api/external/client/login`, `GET /client/me`, `POST /client/logout` (signed `api.integration`, 5 tries/min throttle, active check, 120-min token).
**Changed (frontend only, no DB, no packages):**
- `src/lib/laravel-api.ts`: signing moved into one shared `laravelSignedRequest` (GET/POST, body hash, X-CLIENT-TOKEN); `laravelGet` unchanged in behaviour; new `laravelClientLogin/Me/Logout`.
- `src/lib/auth/laravel-bridge.ts` (new): profile must be role client + active + `clients.email` = email (same rule as ClientShell); same status codes/messages and device-limit rule as the login Edge Function; session via `generateLink(magiclink)` + server `verifyOtp` (no email sent); Laravel token in httpOnly cookie `aipt-laravel-token` (expires with Laravel token) + marker `aipt-laravel-session`.
- `src/lib/auth/laravel-session.ts` (new): cookie names/options (Edge-safe).
- `app/api/auth/login/route.ts`: 400 on missing/invalid email or password; Laravel first; Laravel 401/unreachable/refused → existing Supabase path; 403 inactive → `account_inactive`; 429 passed through. Supabase-path success clears any leftover Laravel cookies.
- `app/api/client/laravel-profile/route.ts` (new): client-only; returns own Laravel profile; Laravel email must equal session email.
- `app/api/auth/laravel-logout/route.ts` (new): revokes Laravel token, clears cookies; called from `AccountMenu` sign-out and `ClientShell` denial.
- `middleware.ts`: client routes: Laravel marker present but token cookie gone → Supabase local sign-out, redirect `/login?session_expired=1`.
- `app/login/page.tsx`: logic only (skip browser `signInWithPassword` when server set the session; modal for `account_inactive`/`not_linked`; session-expired message). No design change.
**Tests:** `tsc` 0 errors; existing `laravel-api-test.cjs` 17/17; local Laravel (127.0.0.1:8000): wrong password → invalid, unknown email → invalid, bad API key → unavailable (logged), bad client token → null; local Next: missing credentials 400, anonymous profile 401, logout clears cookies, `/client-dashboard` without session → `/login`. Lint unavailable (no ESLint config).
**Not yet tested (need user):** valid login, inactive client, bridge/device limit, expiry, data isolation end-to-end. Blocked because `frontend/.env.local` `LARAVEL_API_URL` points to production Laravel (aipterp.com) and a test needs a local portal client (known password) whose email matches an active Supabase client profile.
**Known items:** devices created by Laravel logins store user_agent/ip but not parsed device_name/browser/OS (parser lives only in the Deno Edge Function). `LARAVEL_API_PRIVATE_KEY` was printed in a session tool output: rotate it.
**Decision (user, 2026-12-16):** a Laravel client gets AIPTConnect access only after an administrator invites them as a client with the SAME email (existing invite flow). No automatic account creation or sync. Without that account, Laravel login shows "Your account is not set up in AIPT Connect yet".
**Local test setup:** `frontend/.env.local` `LARAVEL_API_URL` now points to `http://127.0.0.1:8000` (production URL kept as a comment; file is git-ignored). Confirmed the local app reaches local Laravel. Read-only check: none of the 21 local Laravel portal clients has a Supabase account with the same email yet.
**Next:** administrator invites one local Laravel client email as a client; then run valid login, inactive client, device limit, expiry and data isolation tests.
**Tests 2026-12-16 (local Laravel, test account `client@example.com` / portal client 35):**
- Via local app `POST /api/auth/login`: correct Laravel password but no AIPTConnect account → 403 `not_linked`, Laravel token revoked within 2 s; wrong password → 401; username instead of email → 400.
- Laravel helpers: valid login → 64-char token, 120 min; `/me` returns own profile (no password field); after logout `/me` → null (revoked); 5 wrong passwords then throttled (429), correct password also refused while throttled.
- Still blocked: Supabase (`davupzevvsngppcrynoj`) has NO account for `client@example.com` (no invitation in last 24 h), so successful dashboard login, device limit, expiry and data isolation are untested. Inactive-client test needs an inactive portal client's password.

## L4a — Company name in client Welcome (2026-12-16, branch: task/l4a-user-account-integration from task/laravel-client-login)
**Validated:** the spec's Laravel login is already built (see section above). Task file rewritten: `ipt-connect-pack/docs/tasks/L4a-user-account-integration.md`.
**Decisions (user):** Welcome uses the Laravel `portal_clients.company_name`; branch from `task/laravel-client-login`.
**Done:** `frontend/src/components/ClientShell.tsx` — Welcome header shows `company_name` from the existing server route `/api/client/laravel-profile` (client role + Laravel email must equal session email). Cached in sessionStorage per user id for instant display on refresh; never blocks; 401 clears the cache; Laravel down keeps cached/fallback. Fallback = existing name (full_name / email prefix / "Client"). Account menu name unchanged. No API, Laravel or database change.
**Tests:** `tsc --noEmit` 0 errors. Lint unavailable (no ESLint 9 config). End-to-end (valid login → company name shown) still blocked: no Supabase client account for a local portal client email (same blocker as above).
**Open:** Welcome fallback choice (Q1, kept existing); username login (G2); "Laravel unavailable" message (G3); Email OTP / Passkey not on `/login` (test 9); test account; rotate `LARAVEL_API_PRIVATE_KEY`.
**L4a QA fixes (user approved 2026-12-16):**
- Issue 1 (decision: end the session): `/api/client/laravel-profile` now returns 401 `code: laravel_session_ended` when the session came from a Laravel login (marker cookie) and the Laravel token is missing/revoked/mismatched; it deletes only the token cookie (marker kept so middleware also ends it). `ClientShell` then clears the cache, calls laravel-logout, signs out and goes to `/login?session_expired=1`. Supabase-password clients (no marker) keep the plain 401 + name fallback. New constant `LARAVEL_SESSION_ENDED` in `src/lib/auth/laravel-session.ts`.
- Issue 2: company-name cache cleared on sign-out (`AccountMenu`), on access denial and on session end. Shared helper `src/lib/client-company-cache.ts`.
- Issue 3: Welcome company name has `data-no-translate` (not machine-translated).
- Issue 4: cached name is read from the local session (`getSession`) before the network checks.
- Tests: `tsc` 0 errors; `laravel-api-test.cjs <repo>/frontend` 17/17; `client-permissions-regression.cjs` PASS; anonymous GET `/api/client/laravel-profile` → 401. End-to-end still blocked (no test client account).
- Still open: G7 lighter company-name endpoint / TTL cache (issue 5); route returns full profile (issue 6).
**L4a QA round 2 fixes (user approved 2026-12-16, commit `1809962`):**
- Session ends ONLY on Laravel's "Client session is missing or expired" 401 (`laravelClientMe`); integration 401s (key/signature/clock/nonce), 200 without profile and 5xx throw 502 → name fallback, no sign-out.
- Session-end sign-out is `scope: 'local'` (this device only, same as middleware).
- Email mismatch (leftover cookies from another account) clears Laravel cookies without ending the current session.
- Company cache also cleared on no-user and device-revoked paths; Welcome `<strong>` keyed so a stale translation is never kept.
- Tests: `tsc` 0 errors; `laravel-api-test.cjs <repo>/frontend` 26/26 (9 new `laravelClientMe` cases).
- Live login with test account `client@example.com` (local Laravel, credentials from user, not stored): Laravel accepted the password; app returned 403 `not_linked` — no active Supabase client profile with that email. End-to-end tests 1–4, 7 still need an administrator to invite `client@example.com` as a client (user's 2026-12-16 decision: invite flow only, no auto-create).

## L4a — Laravel client auth audit (2026-12-17, read-only + docs only, branch: task/l4a-user-account-integration, NOT committed)
**Done:** audited `D:\AIPT\tests\Feature\ExternalClientPortalAuthTest.php`, `ExternalDataController.php`, `routes/api.php`, `AuthenticateApiIntegration`, `PortalPasswordReset`, the reset notification and the web reset in `AuthController`. Full results in the task file `ipt-connect-pack/docs/tasks/L4a-user-account-integration.md`, section 11 (endpoint reference 11.2, findings 11.3, test checklist 11.4, decisions 11.5). Task file §4.1 now also lists `POST /client/password/forgot` and `POST /client/password/reset`.
**Tests:** `php artisan test --filter=ExternalClientPortalAuthTest` → 7 passed, 40 assertions (register ×2, login, forgot+reset, same answer for unknown/inactive, change password, web reset). DB `aipt_testing` via `phpunit.xml`, rolled back. 5 unrelated failures in `Modules\TradeMarks\Tests\Unit\IdentityMaskerTest` (non-static PHPUnit 10 data providers): not L4a or auth, not fixed.
**Findings (none fixed):** A portal and staff resets share `password_resets` (email-keyed); B reset does not check that the account is active; C a Laravel reset leaves the old Supabase password valid through the login fallback (kept as is until decided); D forgot-password timing can reveal accounts (proposed: queued mail); E reset does not clear the username-keyed login lockout; F `D:\AIPT\.env.testing` points at the dev DB with SMTP (only `phpunit.xml` protects the tests). Lower: file cache for tokens, no throttle on wrong `current_password`, soft-deleted email/username cannot re-register, 64-char reset code, middleware comment says 5 min but the code allows 120 s.
**AIPTConnect impact:** none needed. `laravel-api.ts` message checks match the controller text exactly. Register/forgot/reset are not used (out of scope).
**Missing test coverage:** username login, login throttle, integration-bound tokens, invalid/missing signature, logout revocation, expired reset code, soft-deleted login, profile and company_name updates, deactivated-account reset, staff/portal reset isolation (task file 11.4).
**Laravel repo state:** the test, `PortalPasswordReset.php`, the reset notification and the controller/route changes are uncommitted in `D:\AIPT`.
**Pending decisions:** task file 11.5 (A storage migration; B/D/E fixes; C fallback; F test env; soft-delete reuse; add tests; commit the Laravel work). Earlier open items unchanged: Q1/Q3–Q6, invite `client@example.com` for end-to-end tests, rotate `LARAVEL_API_PRIVATE_KEY`.
**Next:** wait for approval before any Laravel auth fix.

## L4a — Laravel auth fixes (2026-12-17, plan approved by the user; `D:\AIPT` local commits, not pushed)
**Decisions (user):** A new table `portal_client_password_resets` (exception to the "no new tables" rule, for this one Laravel table); B/D/E fixed; C keep the Supabase fallback; F local `.env.testing` → `aipt_testing` + array mail (not committed); I keep blocking reuse of soft-deleted email/username; add all 11.4 tests; commit the WIP first.
**Commits (`D:\AIPT`):** WIP `991187d7f` on `task/portal-clients-source` (21 files; without `.env.testing` and `composer.lock`); fixes `ce022f98e` on new branch `task/l4a-laravel-auth-fixes`: new idempotent migration, `PortalPasswordReset` (own table, active-only reset, email work after the response with a run-once guard), `ExternalDataController::clientLoginThrottleKey()` (reset clears email + username lockout), web test uses the new table, 11 new API tests, README reset notes. No endpoint, field, code or message change. No AIPTConnect source change.
**Migration:** only the new file (`--path`), on local `aipt_testing` and the local dev DB (127.0.0.1). Not on production.
**Tests:** `ExternalClientPortalAuthTest` 18/18 (121 assertions). `ClientPortalAuthTest` 20/21, same as before: the failing test needs `users.must_change_password`, missing in `aipt_testing` (unrelated). AIPTConnect `tsc` 0, `laravel-api-test.cjs` 26/26, `client-permissions-regression` PASS. Live (localhost:3000 + local Laravel): guards 401/307, unknown login 401, Laravel messages unchanged (login/me/forgot/reset). Forgot then reset for a real client not run live (local mail is SMTP); covered by the feature tests.
**Open / user action:** rotate the SMTP `MAIL_PASSWORD` in `.env.testing` git history (and decide whether to untrack the file); decide on the uncommitted `composer.lock` (Laravel 12.74 → 12.77); `PortalClientSeeder` has no environment check (never seed it in production); production needs the new migration with the deploy (separate approval); check the production PHP server type for the timing fix; bring `aipt_testing` up to date. Details: task file §11.5–11.6.

## L4a — Username login (C1) + "Laravel unavailable" message (C2) (2026-12-17, branch: task/l4a-user-account-integration, NOT committed)
**Decisions (user, 2026-12-17):** do NOT invite `client@example.com` into production Supabase; local testing must use a development Supabase (local or approved dev project), never production. C1 and C2 approved. Projects stays on Supabase; Laravel Projects = separate L3a Phase 2 task. Inactive test: separate inactive local client or fixture, never deactivate client 35. Isolation: two separate local test clients, no production records.
**Done (code only, no database change):**
- `frontend/src/lib/laravel-api.ts`: `laravelClientLogin(login, password)` takes email or username; `ok` result now carries the account email from Laravel (`data.profile.email`); missing email → token revoked, `unavailable`.
- `frontend/app/api/auth/login/route.ts`: body `login` (email or username; `email` still accepted). Username = `alpha_dash`, Laravel only (Supabase has no usernames): wrong → 401 `invalid_credentials`, Laravel down → 503 `laravel_unavailable`, Laravel ok but not a client profile → 403 `not_linked`. Bridge always uses the Laravel email (one profile, no duplicates). Email path unchanged except: Laravel down + Supabase 401 → 503 `laravel_unavailable` ("Client portal sign-in is temporarily unavailable. Please try again later."); Supabase success/423/other codes pass through (administrator fallback kept). Supabase now receives a rebuilt `{email,password,device_fingerprint}` body.
- `frontend/src/lib/auth/laravel-bridge.ts`: `NOT_LINKED` exported (reused, not duplicated).
- `frontend/app/login/page.tsx`: label "Email or username", `type="text"`, `autoComplete="username"`, same layout; validation and invalid-credentials texts mention username; locked modal's unblock request only for email logins (username shows the lock message).
**Tests:** `tsc --noEmit` 0 errors; `laravel-api-test.cjs` 26/26; `client-permissions-regression.cjs` PASS; scratch route unit test (real route, mocked Laravel/bridge/Supabase) 24/24. Live, LOCAL Laravel only (no Supabase): email and username both → portal client 35, company "Demo Client Co.", active; wrong password / unknown username → invalid; logout ends the token; unreachable Laravel → unavailable. `php artisan test --filter=ExternalClientPortalAuthTest` 8 passed / 21 failed: `aipt_testing` lacks `portal_clients.client_fee` (migration `2026_12_15_120000_add_client_fee_to_portal_clients` not applied there); `D:\AIPT` has an uncommitted change to that test file. Not caused by this change; not fixed (database change needs approval).
**Blocked:** no development Supabase. Only options found: production `davupzevvsngppcrynoj` (forbidden for this), `ebaduymzezrmqlzmobkq` (marked do-not-write), `zvfxbgfttujgpjhaenpv` (unidentified); no Supabase CLI or Docker for a local stack. Not run: full browser login → dashboard, redirect, Welcome company name via app, requirements/notifications/projects pages, inactive account, two-client isolation, session expiry in app, Supabase session integration.
**Next:** user picks a development Supabase; then seed two local test clients (+ one inactive) there via invite flow and run the full matrix with qa-tester; bring `aipt_testing` up to date; commit C1/C2 after approval.

## L4a — Security review + local env check (2026-12-17, read-only, NOT committed)
**Instruction (user brief):** review before E2E/commit; no migration, commit or push until separately approved; do not use `davupzevvsngppcrynoj`, `ebaduymzezrmqlzmobkq` or `zvfxbgfttujgpjhaenpv` until a dev environment is identified and approved.
**Env:** `frontend/.env.local` (URL, anon key, service-role key) and `frontend/.env.development.local` (URL, anon key) all point to production `davupzevvsngppcrynoj`; `supabase/.temp` CLI link also production. The running `next dev` on :3000 therefore talks to production. No local Supabase (no CLI/Docker).
**Fallback findings:** a client with a Supabase password can bypass Laravel (status, password) via (1) Laravel `invalid` → Supabase fallback, (2) Laravel `unavailable` → Supabase fallback, (3) direct browser `signInWithPassword` with the public key (skips `/api/auth/login`). Middleware/`requireClientPageView` check only Supabase role/status; Laravel token is enforced only when the Laravel marker cookie exists. Laravel `inactive` → 403 has no fallback (OK). C1/C2 do not add a bypass but do not close these.
**Requirements/Notifications:** both authorise with Supabase only (`requireClientPageView`: active client + `client_id` + permission `view`) and read Laravel with the integration key, no client token. Requirements = global catalog; Notifications = `audience='all'` updates only. Nothing client-specific is returned, so per-client isolation is not applicable today and not verified; a Laravel-inactive client with a Supabase session still sees both.
**aipt_testing:** 230 tables, `migrations` 216 rows; missing `portal_clients.client_fee` and `portal_client_password_resets` (dev DB `aipter5_v2_apiterp` has both). 101 migrations show Pending (DB built from dump), so plain `migrate` is unsafe; plan = `--path` for the two ClientPortal migrations only. `users.must_change_password` missing in both DBs (no migration; separate issue). One early read showed no `migrations` table (possibly rebuilt concurrently); later reads consistent.
**Pending decisions:** are all client-role users Laravel clients (P1/P2)? dev Supabase; run the two `--path` migrations; commit C1/C2.

## L4a — Commit C1/C2, aipt_testing migrations, P1 + P2 (2026-12-17, branch: task/l4a-user-account-integration)
**Decisions (user, 2026-12-17):** run the two ClientPortal `--path` migrations on `aipt_testing`; commit C1/C2 locally; **all clients are Laravel portal clients** → do P1 and P2 (this replaces decision C "keep the Supabase fallback" for client accounts; administrators/sub-administrators keep Supabase login).
**Commit:** `0764b18` C1/C2 (local, not pushed).
**aipt_testing:** both migrations ran (`client_fee`, `portal_client_password_resets` confirmed), then were wiped: another Claude Code session was running the FULL Laravel suite (`RefreshDatabase` tests rebuild `aipt_testing`) at the same time, and started a second run. `ExternalClientPortalAuthTest` during that: 10 passed / 19 failed (tables missing mid-rebuild) — not a valid result. Re-check and re-run after the other session's runs end; never run two Laravel suites on `aipt_testing` at once.
**P1 (login route):** when Laravel does not accept an email login, the Supabase profile role is looked up (`findProfileByEmail`, shared with the bridge). Client → Laravel's answer stands (401 `invalid_credentials` / 503 `laravel_unavailable`), Supabase password never tried. Unknown email + Laravel down → 503. Administrator/sub-administrator → Supabase as before (real 401 with attempts). Lookup error → 503. The C2 "Supabase 401 → 503" remap is removed (no longer needed).
**P2 (client session):** new `src/lib/auth/laravel-client-session.ts` `requireLaravelClientSession` — Laravel token cookie required, checked with Laravel `/client/me` (cached 60 s per token hash, max 5000), Laravel email must equal session email; else 401 `laravel_session_ended`. Used by `requireClientPageView` (requirements, notifications APIs) and `/api/client/laravel-profile` (email mismatch now ends the session instead of silently dropping cookies). Middleware: any `/client-dashboard` page without both Laravel cookies → sign out + `/login?session_expired=1` (was: only when the marker existed). Logout clears the cached check. `laravelErrorResponse` passes the error `code`.
**Tests:** `tsc` 0; scratch login route 30/30 (7 new P1 cases); scratch P2 session/guard/routes 17/17; `laravel-api-test` 26/26; `client-permissions-regression` PASS. Middleware change not unit-tested (needs a Supabase session; part of the E2E plan).
**Remaining gap:** a client who signs in to Supabase directly (password grant with the public key) is now blocked from every Next.js client page and client API, but can still call Supabase REST/RPC/Edge Functions directly with that JWT (RLS limits it to its own tenant, e.g. Projects). Closing that needs a Supabase-side change (e.g. block password sign-in for client role via an Auth hook, or rotate client Supabase passwords) — needs approval + a dev Supabase.
**Not committed:** P1/P2 (waiting for approval). **Still open:** development Supabase; re-run Laravel auth tests; E2E matrix.

## L4a — Laravel auth tests re-run (2026-12-17)
**Done:** P1/P2 committed `1103757` (local). Conflict found: session `aipt-1b` was running full Laravel suites (RefreshDatabase) on `aipt_testing` in a loop. On the user's instruction its runs were stopped and it was asked (cross-session message) to pause; `aipt-1b` confirmed and was told when the DB was free. `aipt_testing` was half-built after the interrupted run → rebuilt with `migrate:fresh --env=testing` (guarded: APP_ENV=testing, DB aipt_testing), then the two ClientPortal migrations with `--path`. Final state: 231 tables, 218 migration rows, `client_fee` and `portal_client_password_resets` present.
**Result:** `ExternalClientPortalAuthTest` **24/24 passed** (incl. username login, lockout, integration-bound tokens, signatures/nonce/timestamp, logout, soft-delete, deactivation ends session, company name + client_fee, no hashes/tokens in responses, per-client record grants). The filter also pulls in 5 known `IdentityMaskerTest` failures (non-static PHPUnit 10 data providers; unrelated, not fixed).
**Found (Laravel repo, not fixed):** a fresh `aipt_testing` build stops at `2025_09_18_131905_add_performance_indexes_to_hr_tables` (index already in `database/schema/mysql-schema.sql`, migration not recorded in it), so every later migration — including the two ClientPortal ones — is skipped after any RefreshDatabase run. Fix = regenerate the schema dump or make that migration idempotent (needs approval in `D:\AIPT`).
**Rule:** only one Laravel test run on `aipt_testing` at a time across sessions.
**Still open:** development Supabase (E2E matrix + Supabase-side block of client password sign-in); this PROGRESS note is not committed.

## Laravel schema-dump fix (2026-12-17, user approved; `D:\AIPT` change NOT committed)
**Cause:** `D:\AIPT\database\schema\mysql-schema.sql` (225 tables) contained schema from 10 later migrations without recording them, so every fresh build (`migrate:fresh`, `RefreshDatabase`) failed at the first one and skipped everything after it, incl. the ClientPortal `client_fee` / `portal_client_password_resets` migrations. Conflicts: `2025_09_18_131905` hr indexes; 6× `add_soft_deletes` (applicants, li_methodes, li_associates, li_clients, li_procedures, li_requirments); `2026_02_17_600001` acc_invoices issuer_branch_id; `2026_11_22_140000` sec_tickets FK; `2026_12_03_110000` poa form families.
**Fix:** regenerated the dump with `php artisan schema:dump` from the local dev DB `aipter5_v2_apiterp` (0 pending; structure + `migrations` rows only, no data): 308 tables, 364 migration rows. No migration file changed (a one-migration idempotent patch was tried and reverted: patching 10 migrations, 2 of them logic changes, was the wrong fix).
**Verified on a throwaway DB `aipt_schema_check` (dropped afterwards):** `migrate:fresh` from the new dump → 0 pending, ClientPortal column/table present without `--path`; `ExternalClientPortalAuthTest` 24/24 (+5 known unrelated `IdentityMaskerTest` failures).
**Notes:** the dump reflects the dev DB, so tables from migrations on other branches are included (harmless extra tables). `aipt-1b` (running suites on `aipt_testing`) was told; its next suite loads the new dump. **Open:** commit the dump in `D:\AIPT` (shared working tree with `aipt-1b`'s uncommitted files).

## L4a — Client auth (login / register / reset) audit (2026-12-17, read-only, NOT committed)
**Done first (user approved):** `D:\AIPT` commit `0496cad6d` = regenerated `database/schema/mysql-schema.sql` only (aipt-1b's uncommitted files untouched).
**Brief conflict:** the new brief calls `davupzevvsngppcrynoj` the "approved development" Supabase, but "Target confirmed" above and the user's 2026-12-17 decision say it is PRODUCTION and must not be used for local testing. Asked; nothing done in Supabase. Brief also mentions "associate authentication" (no such role in CLAUDE.md).
**Findings:** Login already integrated (C1/C2/P1/P2). Register (`app/register/page.tsx`) = Supabase `auth.signUp` (+ invitation-claim path), not Laravel; Laravel `POST /client/register` needs `username` (alpha_dash, unique) + `password_confirmation` + `contact_person`; the form has no username field. Forgot password (`app/forgot-password/*`) = Supabase Email OTP → `/change-password` (Supabase password) for everyone; for clients this never changes the Laravel password. Laravel `POST /client/password/forgot` emails a link to LARAVEL's own reset page plus a 64-char code (24 h); `POST /client/password/reset` takes email + code + password + confirmation. Local Laravel mail = real SMTP, queue sync: register/forgot tests would send real emails (staff approvers, test addresses).
**Waiting for decisions:** Supabase target; username field vs derived; Supabase profile for new Laravel registrations (invite step stays?); invitation-claim path; forgot-password split (admins keep OTP); reset page in Next vs Laravel link; local MAIL_MAILER=log for tests.

## L4a — Client register + password reset via Laravel (2026-12-17, NOT committed — waiting for approval)
**Decisions (user):** add a Username field; `MAIL_MAILER=log` in `D:\AIPT\.env` while testing (restored to smtp afterwards). Defaults taken for unanswered questions: no Supabase change/test (production); new Laravel registrants still need the admin invite (2026-12-16 rule); "Existing Client" invitation path unchanged; Laravel reset link unchanged (Next page added beside it).
**Changed (frontend only, no Laravel/DB change):**
- `src/lib/auth/portal-username.ts` (new): shared `alpha_dash` username rule; used by login route/page (replaces their local copies) and registration.
- `src/lib/laravel-api.ts`: `laravelClientRegister`, `laravelClientForgotPassword`, `laravelClientResetPassword` (one shared signed-form helper; Laravel 422 field errors passed through; body never logged).
- `app/api/auth/client-register/route.ts` (new): Zod-checked, maps form fields → Laravel `POST /client/register` (contact_person = full name, password_confirmation = password); Laravel errors mapped to form fields; 503 when Laravel is down.
- `app/api/auth/forgot-password/route.ts` (new): administrator/sub_administrator → `next: 'otp'` (existing Supabase Email OTP kept); everyone else → Laravel `POST /client/password/forgot` → `next: 'code'`. Note: the different next step reveals that an email is a staff account.
- `app/api/auth/reset-password/route.ts` (new): Laravel `POST /client/password/reset`; Laravel's own invalid/expired messages shown.
- `app/register/page.tsx`: "Username" field (New Client tab only); New Client submits to Laravel; Existing Client (Supabase invitation claim) unchanged.
- `app/forgot-password/page.tsx`: asks the route first, then OTP (staff) or `/reset-password` (clients).
- `app/reset-password/page.tsx` (new): email + reset code + new password + confirm; success → login with message.
**Tests:** `tsc` 0; scratch route tests 23/23 (new) + login 30/30 + P2 17/17; `laravel-api-test` 26/26. LIVE (localhost:3000 routes + local Laravel, isolated test data): 19/19 — register 201, duplicate 422 (email + username taken), saved inactive with mapped fields, inactive login refused, after approval login ok + company name, forgot accepted, code delivered (mail log), expired code 422, invalid code 422, mismatch 422, valid reset 200, old password refused, new password works by email and username + company name. Forgot route itself not called live (its staff/client lookup would query production Supabase) — covered by mocked tests; Laravel forgot called directly.
**Test data left (local dev DB):** portal clients 36 `l4a_test_c58f0dc4` and 37 `l4a_test_af4bc8a4` (`@example.test`, active; 36 kept its random first password after a harness bug in run 1). Delete/deactivate = user decision.
**Not tested:** browser UI clicks; full login → dashboard (needs a non-production Supabase).
**Follow-up (user approved):** test clients 36 and 37 deactivated (`status = 0`, local dev DB only); changes committed locally.

## Session end — 2026-12-17 (L4a)
**Git state:** `D:\aiptconnect` branch `task/l4a-user-account-integration`, HEAD `92a6103` (local commits today: `0764b18` C1/C2, `1103757` P1/P2, `6cc90af` PROGRESS, `92a6103` register + reset); only `frontend/tsconfig.tsbuildinfo` modified (never committed). `D:\AIPT` branch `task/l4a-laravel-auth-fixes`, HEAD `0496cad6d` (schema dump); uncommitted `.env.testing`, `composer.lock`, `tests/Feature/ExternalClientPortalAuthTest.php` belong to session aipt-1b. `D:\AIPT\.env` `MAIL_MAILER=smtp` (restored). Nothing pushed or deployed; production not accessed or modified.
**Done today:** username login (C1), Laravel-unavailable message (C2), clients sign in only via Laravel (P1) and need a valid Laravel session on every client page/API (P2), Laravel-backed registration (Username field) and password reset (`/reset-password`), Laravel schema dump regenerated (fresh test builds run every migration), Laravel auth tests 24/24, live local checks 19/19.
**Decisions (user, 2026-12-17):** never invite `client@example.com` into production; local testing must not use production Supabase; all clients are Laravel portal clients (P1/P2, replaces decision C for clients); username field added; `MAIL_MAILER=log` only while testing; test clients 36/37 deactivated (do not reactivate, delete or modify).
**Open questions:** which non-production Supabase to use (`davupzevvsngppcrynoj` = production, prohibited; `ebaduymzezrmqlzmobkq` and `zvfxbgfttujgpjhaenpv` unidentified, not approved); what "associate authentication" refers to (no associate role in CLAUDE.md); whether to commit this PROGRESS entry.
**Known issues:** forgot-password reveals staff emails (different next step for administrator/sub-administrator vs client); clients can still call Supabase REST/RPC directly with a JWT from a direct password sign-in (RLS-limited; needs a Supabase-side block); Laravel reset email links to Laravel's own page (code also works on `/reset-password`); new Laravel registrants still need an admin invite before AIPTConnect login; 5 unrelated `IdentityMaskerTest` failures in Laravel; never run two Laravel suites on `aipt_testing` at once.
**Next session (user brief "L4a Final Authentication Audit, Security Fixes & Browser Testing Preparation") — read-only audit first, no changes without approval, no new commits:**
1. Verify branch/commit `92a6103` and working tree; rerun tsc, scratch route tests, `laravel-api-test`, Laravel auth tests (check no other session is running Laravel suites).
2. Forgot-password enumeration: design one identical response/next step for all account types (staff OTP + client Laravel code) without weakening rate limits or logging secrets; propose before implementing.
3. Associate authentication: find where associates live, how they log in, sessions, dashboard and permissions; recommend only (no migration, no account changes).
4. Supabase: plan a dedicated development project/config (which env vars, incl. service-role key in `.env.development.local`, CLI link); stop and ask before any env change or project creation.
5. Browser test plan on `http://localhost:3000`: registration, login (email/username, invalid, inactive, approved, company name), reset (email, invalid/expired code, mismatch, success, old/new password), administrator OTP + routing, associate login/routing, dashboard pages, data authorization, session expiry, logout. Do not run until a non-production Supabase is approved.

## L4a — Final authentication audit (2026-12-17, read-only, NOT committed)
**Git:** branch `task/l4a-user-account-integration`, `92a6103` present, HEAD `e563352`; only `frontend/tsconfig.tsbuildinfo` modified.
**Tests rerun:** tsc 0; scratch auth routes 23/23, login 30/30, session 17/17; `laravel-api-test` 26/26; `client-permissions-regression` PASS; Laravel `ExternalClientPortalAuthTest` 24/24 (+5 known `IdentityMaskerTest`), `aipt_testing` = 311 tables / 365 migrations (schema-dump fix holds after aipt-1b's full run).
**Enumeration findings:** (E1) `/api/auth/forgot-password` returns `next: 'otp'` for administrator/sub_administrator and `next: 'code'` for everyone else → staff emails identifiable; staff path also skips the Laravel call (timing). (E2) `/api/auth/login`: client wrong password (P1) returns our 401 without `attempts_remaining` and different text; unknown email returns the Edge Function 401 with `attempts_remaining: 5`; staff after a failure gets 4/3/… → client vs staff vs unknown distinguishable. (E3) pre-existing, Supabase-level: anyone can call GoTrue OTP directly with the public key (`shouldCreateUser: false` errors for unknown emails) — outside Next.js. Client vs unknown email is NOT distinguishable on forgot-password (Laravel answers the same, throttle counted for all).
**Associates:** no associate authentication exists. Supabase role `associate` was removed by migration `202611190002` (profiles mapped to `client`, each logged in `audit_logs` entity_type `profile_role_review`); frontend has no associate route (old doc `AIPT_Auth_and_Routing_Flows.md` still lists `/user-dashboard`). Laravel: guards `web` (users = staff) and `portal_clients`; `Associate` is a staff-managed business record (`AssociatesController`), no login. Risk: any former associate now has role `client`, so P1/P2 require a Laravel portal account for them.
**Supabase:** `.env.local` (URL, anon, service-role) and `.env.development.local` (URL, anon) → production; `supabase/.temp` linked to production; `supabase/config.toml` has no project_id. `ebaduymzezrmqlzmobkq` = aipt-passkey-dev (do-not-write; once broke local login when used). `zvfxbgfttujgpjhaenpv` not in the CLI project list (stale). Existing plan `docs/L3A-B2-LOCAL-STACK-PLAN.md` (local Docker stack from a schema-only prod dump): approach approved 2026-12-12, execution NOT approved; needs Docker Desktop + Supabase CLI.
**Proposals (waiting for approval):** F1 forgot-password: one response and one `/reset-password` page for all; server sends the staff OTP itself and verifies it + sets the new Supabase password server-side; same messages, minimum response time. F2 login: same 401 body for every invalid login (drop `attempts_remaining` from 401s; 423 lock unchanged). Dev Supabase: choose B2 local stack, a new dev project, or a branch; `.env.development.local` must override URL, anon AND service-role key; optional guard refusing production in `next dev`.

## L4a — F1 + F2 enumeration fixes (2026-12-17, user approved, NOT committed)
**F1 forgot-password (one flow for every account type):**
- `/api/auth/forgot-password` always answers `{ ok, message }` (no `next`, no role hint) after at least 1.5 s. Staff (administrator / sub_administrator) → the existing Supabase Email OTP is now sent by the server (`shouldCreateUser: false`); everyone else → Laravel forgot. Laravel throttle / down / invalid are not passed on (logged only). Per-email limit added (shared `strictLimiter`, 10 / 10 min, all account types) on top of the per-IP one. Lookup failure → 503 for all.
- `/api/auth/reset-password`: one step for everyone, at least 1.5 s. Staff → server verifies the six-digit OTP, sets the Supabase password, calls the existing Edge Function `reset-password` (unlock) with the user's token, then signs that session out (same steps as `/forgot-password/verify-otp` + `/change-password`). Clients/unknown → Laravel reset. Wrong code → identical 422 "The reset code or email is not valid." on both paths; Laravel "expired" message kept for clients. Strong-password rule (8+, letters, numbers, symbols) for all; per-email attempt limit (protects the 6-digit OTP).
- Pages: `/forgot-password` always goes to `/reset-password`; reset page says "Verification Code" and shows the password rules. `/forgot-password/verify-otp` and `/change-password` are kept (no longer used by forgot-password; `/change-password` may still be linked elsewhere).
- New: `src/lib/auth/password-recovery.ts` (server), `src/lib/auth/password-rules.ts` (shared rule).
**F2 login:** every 401 from `/api/auth/login` is the same body (`invalid_credentials`, "The email, username or password is incorrect.", no `attempts_remaining`) for client, staff, unknown and username logins. 423 lock unchanged (still shows after 5 failures — pre-existing). Administrators no longer see "N attempts remaining".
**Tests:** tsc 0; scratch auth routes + recovery helper 32/32 (identical answers, timing ≥ 1.5 s both paths, per-email limits, OTP helper steps); login 33/33 (F2 identical 401s, 423 unchanged); session 17/17; `laravel-api-test` 26/26; `client-permissions-regression` PASS. NOT live-tested: forgot/reset routes now look up the role in Supabase, which locally is production — needs the dev Supabase. Laravel paths were live-tested earlier (19/19).
**Remaining (not fixed):** Supabase-level OTP enumeration via GoTrue directly (E3); login timing differs between Laravel and Supabase paths; when Laravel is down a client gets "code sent" but no email (logged).

## Session end — 2026-12-17 (L4a final audit + F1/F2)
**Git state:** `D:\aiptconnect` branch `task/l4a-user-account-integration`, HEAD `67ca6fe` (F1/F2) on `e563352`; only `frontend/tsconfig.tsbuildinfo` modified (never committed). `D:\AIPT` unchanged this part (HEAD `0496cad6d`; aipt-1b's uncommitted files untouched). Nothing pushed or deployed; production not accessed or modified; test clients 36/37 untouched.
**Done:** read-only final audit (git, tests rerun, enumeration E1–E3, associates, Supabase envs); F1 one forgot-password/reset flow for every account type; F2 one invalid-login answer. All mocked tests pass (32/33/17/26 + permissions regression), tsc 0, Laravel auth 24/24.
**Decisions (user, 2026-12-17):** implement F1 and F2; commit locally (`67ca6fe`).
**Open questions:** which development Supabase — (a) local Docker stack per `docs/L3A-B2-LOCAL-STACK-PLAN.md` (approach approved 2026-12-12, execution not approved; needs Docker Desktop + Supabase CLI), (b) new dev project, (c) Supabase branch; what to do with former `associate` profiles now `client` (review `audit_logs` entity_type `profile_role_review` read-only once a safe DB is available).
**Next:** once a dev Supabase is approved: configure `frontend/.env.development.local` with dev URL, anon key AND service-role key (never inherit production's), deploy Edge Functions (`login`, `reset-password`, …) and seed an administrator + two linked client profiles; then live-test forgot/reset (staff OTP + client code) and run the browser plan on `http://localhost:3000` (registration, login email/username, invalid/inactive/approved, company name, reset flows, admin OTP + routing, dashboard pages, data authorization, session expiry, logout). Optional: block Supabase password sign-in for client accounts (Supabase-side).

## L4a — Demo client login check via Laravel (2026-12-17, read-only, NOT committed)
**Account (local Laravel dev DB `aipter5_v2_apiterp`):** portal client 35 `democlient` / `client@example.com`, Demo Client Co., status 1, email verified. Password supplied by the user (not stored here).
**Result (signed external API on 127.0.0.1:8000, same signing as `laravel-api.ts`):** login by email 200 and by username 200 (token, 1 h expiry); `/client/me` 200 with company name; no password/token/hash fields in the profile; logout 200 then `/client/me` 401 (token revoked). No wrong-password attempt made (lockout counter untouched).
**Not done:** login through `http://localhost:3000/login` — after Laravel accepts, the login route opens a Supabase session, and local Supabase is production (user rule: never bring `client@example.com` into production). Needs the dev Supabase first.
**UTPS check (user approved testing on live aipterp.com):** `UTPS` is not in local Laravel (`portal_clients`, `users`, `pt_clients`). Live signed `POST /api/external/client/login` → **404 route not found** (L4a client-login API not deployed on aipterp.com), so no login happened and the account was not changed. Live web pages `/client/login` and `/login` return 403 to non-browser requests (firewall/bot block), so the Laravel web portal could not be tested from here either.
**UTPS created locally (user approved):** portal client **38** `UTPS` / `utps@example.test` (placeholder email), company "UTPS (local test)", contact "UTPS Test", client_fee `non_chinese`, status 1, email_verified, no department access; created with `PortalClient::create` + `Hash::make` like `ClientManagementController@store`; local dev DB `aipter5_v2_apiterp` only. Local signed API: login by username 200 and by email 200, `/client/me` 200 (no hash/token fields), logout 200 → `/client/me` 401. Not tested through `localhost:3000` (production Supabase).
**localhost:3000 login (user approved one-time exception to "no production Supabase"):** one `POST /api/auth/login` with username `democlient` → Laravel accepted, then **403 `not_linked`** ("Your account is not set up in AIPT Connect yet…"); no session cookies set, route logged the Laravel token out. Production Supabase was only read (profile lookup by email); nothing written. Meaning: `client@example.com` has no active client profile linked to a `clients` row with that email in production, so it cannot open the client dashboard locally without the dev Supabase (rule kept: do not invite it into production).

## L4a — Local Supabase stack + client link: plan (2026-12-20, waiting for approval)
**State:** Docker Desktop running (engine up, hello-world OK). Supabase CLI not installed. Nothing created, nothing changed in any Supabase project.
**Audit findings:** (1) The real migrations are `backend/supabase/migrations` (root `supabase/` has none and its `.temp` link is production). They do NOT build from zero: `202608190001` (clients) references `fee_classifications`, which is only created in `202611190001`. (2) `frontend/.env.development.local` sets only URL + anon; the service-role key would still come from `.env.local` (production) — the local override must set all three. (3) Laravel `.env` has no Supabase settings. (4) The client tenant guard also needs a `client_memberships` row. (5) Staff password-reset OTP uses Supabase Auth email (local mail catcher works); `login-otp`, invitations, customer-service and project files use AWS SES/S3 (will not work locally; no production AWS keys to be copied).
**Plan (proposed):** isolated stack in `C:\aipt-local\` (outside the repo, never linked); schema from repo migrations with one local-only bootstrap for `fee_classifications` (alternative: L3A-B2 read-only production schema dump); local-only seed (administrator + client@example.com + utps@example.test linked to `clients` rows with the same email); `.env.development.local` switched to local URL/anon/service-role; then browser tests on localhost:3000.
**Decisions needed:** CLI install method; schema source; Studio on/off; commit seed or not; local admin email; `client_type` / `membership_role` / `max_devices` for the test clients; optional dev guard against the production URL; pages to test beyond auth.

## L4a — Local Supabase stack + client link: DONE (2026-12-20, user approved plan "with recommendations"; NOT committed)
**Docker:** Docker Desktop was installed but not running; started (engine 29.10.2, 8 CPU, 7.6 GB).
**Stack (`C:\aipt-local`, outside the repo, never linked):** Supabase CLI `npx supabase@3.5.0` (pinned; CLI 3.x uses `supabase/config.jsonc`). Off: studio, analytics, vector, imgproxy, logflare, postgres-meta, pooler, seed. Auth site_url/redirects = localhost:3000; functions verify_jwt copied from `backend/supabase/config.toml`. `supabase/functions` = junction to `backend/supabase/functions` (34 functions served). Start: `cd C:\aipt-local; npx supabase@3.5.0 start -x imgproxy,logflare,vector,studio,postgres-meta,supavisor`.
**Schema (Option A):** `C:\aipt-local\bootstrap\apply-migrations.sh` = local bootstrap (`fee_classifications` first) + all **113** repo migrations, 0 failures. Then local drift patch `900_local_drift_profiles_phone.sql`: production has `profiles.phone/phone_verified/phone_verified_at` (database.types.ts) and the signup trigger writes `phone`, but **no repo migration adds them** (repo bug; needs a migration = user decision). Type-vs-local diff otherwise clean (63/63 tables).
**Seed (local only, `C:\aipt-local\seed`, not committed):** admin@example.test (administrator, password only in `C:\aipt-local\secrets\local-admin-password.txt`); client@example.com → clients#1 "Demo Client Co." and utps@example.test → clients#2 "UTPS (local test)" (non_chinese, Active), profiles client/active/approved, max_devices 1, memberships member/approved. Note: signup trigger needs `address` in metadata (profiles.address NOT NULL, same as production).
**Env:** `frontend/.env.development.local` now = local URL + anon + service-role (via `switch-env.mjs local`; original backed up to `C:\aipt-local\backup\env.development.local.orig`; `node C:\aipt-local\bootstrap\switch-env.mjs restore` to undo). **Repo change:** `frontend/next.config.mjs` dev guard — `next dev` refuses the production project URL unless `ALLOW_PRODUCTION_SUPABASE_IN_DEV=1` (tested 4 cases; builds unaffected).
**E2E on localhost:3000 (`seed/e2e-localhost.mjs`):** democlient by email → 200 + Supabase & Laravel cookies; dashboard, requirements, notifications, settings pages 200; laravel-profile "Demo Client Co."; requirements API 4 rows; updates 0 rows; client → admin page redirected; logout → /login?session_expired=1. UTPS by username → dashboard 200, company "UTPS (local test)". Laravel token revoked → API 401 `laravel_session_ended` after the 60 s cache. Second device → 403 `device_limit_hard`. Invalid logins identical 401 (run 1). Admin route + browser sign-in → /overview and /admin/external-clients 200; admin sent away from /client-dashboard. Run 2: 2× 429 from the per-IP login limiter (expected after repeated runs). Test devices removed afterwards (0 devices left).
**Findings:** (1) repo migrations miss the 3 `profiles` phone columns; (2) the signup trigger's invitation path inserts `client_memberships.status='active'`, which the CHECK forbids (pending/approved/rejected/suspended) → invited-client signup would fail; (3) after a Laravel revocation the client page shell still returns 200 (middleware checks cookie presence; data APIs refuse); (4) `audit_logs_archive` has RLS off (from repo migrations).
**Not done:** forgot/reset live tests (staff OTP via Mailpit http://127.0.0.1:54324; client code needs Laravel MAIL_MAILER=log), browser clicks.

## L4a — Forgot/reset password tested on local (2026-12-20, NOT committed)
**Local fix (C:\aipt-local only):** the default local Supabase magic-link email had no 6-digit code, so the staff OTP flow could not work. Added `auth.email.template.magic_link` → `C:\aipt-local\supabase\templates\magic_link.html` with `{{ .Token }}` (production's template evidently includes the code); restarted the stack, data kept.
**Results (`C:\aipt-local\seed\e2e-forgot-password.mjs` + client re-run):** forgot for unknown / staff / client → identical 200 answer, each ≥ 1.5 s; staff code delivered to Mailpit; client 64-char code in Laravel mail log (MAIL_MAILER=log during the test, restored to smtp); nothing sent for the unknown address; wrong code → identical 422 for staff and client; mismatch and weak password → 422; staff reset 200 → admin signs in with the new password (saved to the local secrets file); client reset 200 (same password kept; stored in `C:/aipt-local/secrets/local-client-password.txt`) → login by username and email 200; used codes cannot be reused (both paths).
**Expected limits seen:** Next.js reset route per-IP limit (10/10 min, in memory) → 429 after repeated runs; Laravel forgot = 1 per email per 60 s (route hides it, no email sent).
**Cleanup:** e2e devices removed; the user's own UTPS browser device kept.

## L4a — Hybrid auth Phase 2: login routing, client data, External Integration (2026-12-20, user approved; NOT committed)
**Decisions (user, 2026-12-20, approved defaults):** associate/user roles out of scope (only the 3 CLAUDE.md roles); Next.js-only changes on this branch, no commit; sub_administrator may read the client portal account list (Overview) read-only; trademark field set from `client/me` is enough; optional Laravel fixes (per-IP client-login throttle, atomic nonce, signed query string) deferred.
**Done:**
- Login decides the authority first (`resolveLoginAuthority` in `laravel-bridge.ts`): username → Laravel; email with administrator/sub_administrator profile → Supabase only; any other email → Laravel only. No fallback; staff passwords never reach Laravel; staff can log in while Laravel is down. Laravel-accepted email that belongs to a staff profile → 403 `not_linked` (token revoked).
- Login CSRF guard (`src/lib/same-origin.ts`): cross-site / same-site `Sec-Fetch-Site` or foreign `Origin` → 403 before the rate limiter.
- `laravelClientMePayload` + `requireLaravelClientPayload` (session cache now holds the whole client/me payload, weight-bounded); `requireClientPageView` returns it for clients.
- Notifications: clients get their own `client/me` updates (all-client + targeted, with `acknowledged`); admin preview keeps `portal_client_updates`.
- Projects: new read-only `GET /api/client/trademarks` (client/me trademarks) + `ClientLaravelTrademarks` section on `/client-dashboard/projects`.
- Admin: `portal_clients` ("Client Portal Accounts") on External Data; `ExternalIntegrationCard` on `/overview`; `/api/admin/external-clients` allows `portal_clients` to `view_all_clients` (administrator, sub_administrator), every other source stays `use_admin_pages` (administrator).
**Tests (local only: next dev → local Supabase 127.0.0.1, local Laravel):** `tsc --noEmit` 0 errors; ESLint not runnable (no eslint.config.*; pre-existing). E2E script (scratchpad `e2e-phase2.mjs`) 33/34: CSRF ×3, identical 401 ×3, client email + username login, 4 client pages, company name, updates (0 rows), trademarks (1 row), manipulated ids ignored, POST/PUT/DELETE 405, client refused portal accounts (403), logout → 401, admin login + /overview + External Data, 24 portal accounts with no password/token fields, admin kept out of client dashboard, anonymous refused. democlient logged in with the user's existing browser device fingerprint (max_devices 1; no device rows changed).
**FAIL (pre-existing, not changed):** a client gets the `/overview` page shell (200). Middleware role-guards only `/admin` and `/client-dashboard`; other staff pages (`/overview`, `/projects`, `/clients`, `/users`, `/audit-logs`, …) only need a login. Their data APIs refuse clients. Fix needs a middleware staff-route guard — waiting for user decision.
**Not tested:** sub_administrator (no local sub_administrator account); browser clicks.
**Next:** user decision on the staff-route middleware guard; optional Laravel fixes; commit when the user asks.

## L4a — Hybrid auth Phase 3: testing (2026-12-20, user approved; NOT committed; no code changes in this phase)
**Suites run (actual results):**
- `tsc --noEmit` 0 errors. `laravel-api-test.cjs` 26/26. `bounded-ttl-cache-check` PASS. `client-permissions-regression` PASS. ESLint not runnable (no eslint.config.*; pre-existing).
- Laravel (`aipt_testing`, DatabaseTransactions, rolled back): `ExternalClientPortalAuthTest` 24/24 (incl. client A/B isolation, deactivated client's session ends, lockout, replayed nonce, bad signature, no hashes/tokens). `ClientPortalAuthTest` 20/21 and `StaffLoginTest` 2/14: all failures = `users.must_change_password` missing in `aipt_testing` (pre-existing). `IdentityMaskerTest` 5 failures (PHPUnit 10 data providers, pre-existing).
- New scratch login-route unit test (real route, mocked Laravel/bridge/Edge Function) 18/18: inactive → 403 `account_inactive`; Laravel down → 503 with no Supabase fallback; Laravel throttle → 429; username bridged with Laravel's email; suspended profile / staff email (`not_linked`) / bridge crash → refused and Laravel token logged out; wrong admin = same 401 as wrong client; admin never sent to Laravel; admin suspended/pending/locked passed through; admin success clears Laravel cookies; profile lookup failure → 503; cross-site 403 and bad input 400 before any lookup; 11th login per IP → 429.
- Live e2e (localhost:3000, local Supabase + local Laravel; scratch `e2e-phase3.mjs`) 41/42: Phase 2 checks plus requirements API (4 rows), forged/missing Laravel token → 401 `laravel_session_ended`, missing Supabase session → API 401 and page → /login, Laravel staff login page unchanged, non-client login → generic 401. FAIL = known `/overview` shell for clients.
- Client A vs B (read-only DB query + client/me): client #35 is granted trademark client 13 and sees exactly ticket [11]; 19 tickets of other clients (incl. one other portal account) not shown.
- Browser clicks (Playwright, scratch `browser-phase3.cjs`) 14/14: client username login → /client-dashboard, "Demo Client Co.", Requirements 4 cards, Notifications feed, Projects Trademark tickets 1 row, no page errors; forged token → /login?session_expired=1; admin email login → /overview, External Integration 24 accounts · 13 active, search; admin sent away from client dashboard.
- Permission map: sub_administrator `view_all_clients` true, `use_admin_pages` false; client neither.
**Not tested:** sub_administrator live (no local account; needs a local test account = data write, ask first); associate/user login (out of scope; only checked they get the generic answer and Laravel's own staff login page still works).
**Found (pre-existing, not fixed):** (1) client gets the `/overview` page shell (staff-route guard pending decision); (2) Laravel `data?source=trade_mark_tickets` 500 locally: dev DB lacks `trade_mark_tickets.trademark_brief`, and Laravel's error body includes the SQL (APP_DEBUG; our route shows a friendly message and logs it server-side only); (3) Notifications took ~34 s to appear in `next dev` behind the blocking "Checking dashboard card availability…" gate (not measured in a production build); (4) Projects "Project portfolio" still "Loading your projects…" when the trademark table had loaded.
**Next:** user decisions: staff-route guard; local sub_administrator test account; optional Laravel fixes; commit.

## L4a — Staff-page guard (2026-12-20, user approved "add the staff-page guard"; NOT committed)
**Done:** `src/lib/permissions.ts` new action `use_staff_pages` (administrator true, sub_administrator true, client false). `middleware.ts` role guard now runs for every protected page: `/admin/*` → `use_admin_pages`, `/client-dashboard/*` → `use_client_dashboard`, every other protected prefix (`/overview`, `/projects`, `/clients`, `/users`, `/audit-logs`, …) → `use_staff_pages`. Role and status from `profiles`; inactive or unknown role → `/login`; wrong role → own home (`destinations`). No loop: sub_administrator on `/admin` → `/overview` (allowed). Cost: one `profiles` lookup (primary key) per staff page request (before: none on those pages).
**Tests (local):** `tsc` 0 errors. Live e2e 45/46: client → 307 `/client-dashboard` from `/overview` and all 22 other staff pages (Phase 3 failure fixed); administrator 200 on `/overview`, `/projects`, `/users`, `/audit-logs`, `/admin-account`, `/admin/external-clients`. The one fail = first wrong-admin login returned 503 once (transient; immediate retry → 401 `invalid_credentials`; login API is outside the middleware). Browser clicks 14/14. Permission map check PASS.
**Not tested:** sub_administrator live (no local account).

## L4a — Local sub_administrator test account + live tests (2026-12-20, user approved; local only, NOT committed)
**Account (local Supabase `C:\aipt-local` only):** `subadmin@example.test`, profile role `sub_administrator`, status/approval/account `active`/`approved`/`active`, no client_id, max_devices 1. Created by new local scripts `C:\aipt-local\seed\create-sub-admin.mjs` (auth admin API, refuses non-local URL) + `link-sub-admin.sql` (profile update only; existing columns/roles). Password only in `C:\aipt-local\secrets\local-subadmin-password.txt`. Device `e2e-subadmin` registered by the tests.
**Tests (scratch `subadmin-check.mjs`) 22/22:** wrong password → generic 401; login goes the Supabase route (not Laravel); staff pages `/overview`, `/projects`, `/clients`, `/users`, `/audit-logs`, `/requirements` → 200; `/admin/external-clients`, `/client-dashboard`, `/client-dashboard/projects` → 307 `/overview`; portal accounts API 200 (24 rows, no password/token fields); other sources (`trademark_clients`, `all`, `trade_mark_tickets`) → 403; client trademarks API → 403. Browser clicks: login → /overview, External Integration "24 accounts · 13 active", `/admin` page → /overview, no page errors.
**Next:** user decisions: optional Laravel fixes; commit.

## L4a — Optional Laravel hardening: per-address login lock, atomic nonce, signed query string (2026-12-20, user approved; NOT committed)
**Laravel (`D:\AIPT`, branch `task/l4a-laravel-auth-fixes`; its earlier uncommitted changes left untouched):**
- `ExternalDataController::clientLogin`: wrong passwords counted per login name AND end-user address (5 / 60 s), per address across logins (20 / 60 s, only when `X-END-USER-IP` is sent), plus a per-account backstop across all addresses (30 / 15 min; addresses can be rotated or forged upstream). Without the header: per login + caller address (as before, plus the backstop). Reset clears the address lock and the backstop for email and username.
- `AuthenticateApiIntegration`: nonce stored with one atomic `Cache::add`; signature version 2 (`X-SIGNATURE-VERSION: 2`) signs the raw query string; version 1 (path only) still accepted for the 12 existing integrations unless `API_REQUIRE_SIGNED_QUERY=true` (new key `services.external_api.require_signed_query`, default off). Comment fixed (window is 120 s).
- Tests: `ExternalClientPortalAuthTest` 31/31 (7 new: stored nonce, v2 tamper, v1 vs strict, other address not locked, address lock after 20, account backstop + reset, invalid IP header). `ClientPortalAuthTest` 20/21 (known `must_change_password`).
**Next.js:** `laravel-api.ts` signs version 2 (path + query) and sends `X-END-USER-IP` (valid IP only) on client login and reset; login and reset-password routes pass the visitor IP.
- Tests: `tsc` 0; `laravel-api-test` 26/26; login-route unit 18/18; live e2e 46/46; live lock check: 5 wrong from visitor A → A locked (429), real client from visitor B logs in.
**DEPLOY ORDER (required):** Laravel first, then Next.js. A Next.js build with version 2 signing against an old Laravel fails every signed request (client login, client data, admin External Data). Turn on `API_REQUIRE_SIGNED_QUERY` only after every active integration signs version 2.
**Open finding (pre-existing, not changed):** `getClientIp` takes the FIRST `x-forwarded-for` entry, which a caller can forge if the proxy appends instead of replacing; affects all Next.js per-IP limits and the address sent to Laravel (the per-account backstop limits the damage). Fix = trust only the proxy-added entry; needs a decision.

## L4a — getClientIp hardening (opt-in) + session end (2026-12-20, user approved; committed, NOT pushed)
**Done:** `src/lib/rate-limit.ts` `getClientIp`: optional server env `TRUSTED_PROXY_HOPS` (proxies in front of the app that append to `x-forwarded-for`); when set, the IP is the entry the outermost trusted proxy added (cannot be forged by the caller). Unset = previous behaviour (first entry), so nothing changes until it is configured. Used by every Next.js per-IP limit and by the visitor IP sent to Laravel.
**Tests:** getClientIp unit 9/9 (unset, 1 hop, 2 hops, short header, invalid value, fallbacks); `tsc` 0; login-route unit 18/18; cache check PASS; live wrong login → 401.
**Commits:** Next.js `41ef8d7`, `6e5b5b7` and this one (branch `task/l4a-user-account-integration`); Laravel `eb67da9b4` (branch `task/l4a-laravel-auth-fixes`, only the 4 integration files; the other uncommitted Laravel changes are untouched, per user: touch only the user integration in Laravel).
**Manual steps (each needs approval):** push + PR; staging test; deploy Laravel BEFORE Next.js (signature v2); measure `x-forwarded-for` on staging, then set `TRUSTED_PROXY_HOPS` in Amplify; later set `API_REQUIRE_SIGNED_QUERY=true` in Laravel once all 12 integrations sign v2; production Laravel: client-portal migrations, APP_DEBUG off.
**Open (not L4a code):** local dev DB lacks `trade_mark_tickets.trademark_brief`; `aipt_testing` lacks `users.must_change_password`; no ESLint config; Notifications ~34 s behind the card-availability gate in next dev; IdentityMaskerTest PHPUnit 10 failures.
**Status:** L4a hybrid authentication task complete (Phases 1–3 + approved extras).

## L4b — Login with username OR email for admin and client portals (2026-12-20, user approved; committed on `task/l4b-admin-username-login`, NOT pushed)
**Decisions (user):** new column `profiles.username` approved (only schema change); staff usernames set by administrators only on /users; nobody sets their own.
**Done:**
- Migration `202612200001_l4b_profiles_username.sql` (idempotent): `profiles.username` text, optional; CHECK lowercase `^[a-z0-9_-]{3,64}$`; CHECK staff roles only; partial unique index. No new RLS needed: browser roles have no UPDATE policy on profiles.
- `users` Edge Function: lists `username`; PUT accepts `username` (administrator only, never own; validated; staff only; role→client clears it; duplicate → 409; audited).
- `/api/admin/users/[id]` PUT: own username refused first; new username checked against Laravel client portal usernames (fresh) → 409; Laravel down → 503 (fail closed on save).
- Login: `resolveLoginAuthority` now resolves a staff username (profiles.username) to the account email → existing Supabase login (lockout, status, device limit, OTP/Passkey unchanged); other usernames → Laravel as before. A staff username also used by a portal client → generic 401 (Laravel down → staff login still allowed). On success only, the response carries `sign_in_email` for the page's Supabase sign-in step. Same 401 for every wrong login, no email revealed.
- Login page uses `sign_in_email` for username logins. /users edit dialog: "Login username" field for administrator/sub-administrator rows; list shows @username.
- Shared rule `STAFF_USERNAME` in `portal-username.ts`; `laravelPortalUsernameTaken` (60 s bounded cache) in `laravel-api.ts`; `database.types.ts` updated.
**Tests (local only):** migration applied twice (idempotent); DB rules: staff set OK, duplicate / client / bad format / staff→client with username refused, browser role cannot change own username (0 rows). `tsc` 0. Login-route unit 24/24 (6 new). Live API 15/15 (set username lowercase, own refused 409, portal duplicate 409, client 400, bad chars 400, sub-admin cannot set 403, sub-admin login by username any case → /overview, client dashboard refused, wrong password same 401, remove username → no longer staff). Browser clicks: administrator typed USERNAME → /overview with External Integration; client typed USERNAME → /client-dashboard. Full live regression 44/46 (2 = one transient Laravel 503 on the trademarks API; direct re-check OK). `laravel-api-test` 26/26, `client-permissions-regression` PASS.
**Local environment notes:** local Edge runtime repeatedly hit "worker exceeded its resource limits" on cold starts (restarted the container once; warm-up before tests); `next dev` sometimes served "Loading chunk … failed" after login (one reload fixes it); local Auth `/token` timed out once (31 s) then recovered. None reproduced as code faults.
**Pre-existing, not fixed:** `users-delete-regression.cjs` and `users-import-regression.cjs` fail on `createCircuitBreaker is not defined` (also against the committed users function). Laravel external API route throttle `throttle:60,1` = 60 requests/min per caller IP; in production all Next.js traffic shares one IP → capacity risk vs the 100,000-user target (Laravel change, needs decision).
**Deploy order (each step needs approval):** 1) migration on staging/branch then production; 2) `users` Edge Function (selects `username`; fails without the column); 3) Next.js.

## L4b — One-off step: first administrator's username (2026-12-20, user approved; committed, NOT pushed)
**Why:** nobody can set their own username, so a single administrator could never get one.
**Done:** migration `202612200002_l4b_bootstrap_admin_username.sql`: `public.bootstrap_admin_username(p_email, p_username)` (SECURITY DEFINER, empty search_path, service_role only; refuses once ANY administrator has a username; target must be an active administrator; format/uniqueness by the profiles constraints; one audit_logs row, source `bootstrap_admin_username`). Script `frontend/scripts/bootstrap-admin-username.cjs --email <admin> --username <name>`: reuses STAFF_USERNAME and `laravelPortalUsernameTaken`, refuses a non-local Supabase unless `--confirm-remote <project-ref>` names it; never prints keys.
**Tests (local):** migration applied twice; `authenticated` and `anon` → permission denied. Script: missing username, bad characters, Laravel portal name (`democlient`), sub-administrator email → refused; `LocalAdmin` → stored `localadmin` + audit row; second run → refused (already has one); remote URL without / with wrong `--confirm-remote` → refused before any call. Login with the bootstrapped username → 200 + Supabase sign-in OK. Test username removed afterwards.
**Production use (needs approval):** after migrations 202612200001/2 are applied, run the script once from a trusted machine with the production server env and `--confirm-remote <ref>`.

## L4b — Client portal login check, demo client (2026-12-20, user request; test only, no code change)
**Local (branch `task/l4b-admin-username-login`, next dev :3002 + local Supabase + local Laravel):** 11/11 PASS — login by email `client@example.com` → 200; login by username `democlient` → 200; Supabase + Laravel cookies set; no password/hash/token fields at the top level of the response; `/client-dashboard` 200; staff page `/overview` → 307 `/client-dashboard`; Laravel logout OK; wrong password → generic 401 "The email, username or password is incorrect.".
**Live Amplify (main):** both logins → 401 with the OLD message "The email address or password is incorrect." → live still runs pre-L4a code (Supabase-only login). Expected until L4a/L4b are pushed and deployed (deploy order: Laravel → migrations → `users` Edge Function → Next.js). Stopped after 3 attempts to avoid lockout counts.

## Dual login T01 — Project inspection (2026-12-20, read-only, PM-lead "Dual login" master prompt)
**Findings:** one `/login` served admins and clients (server picks Supabase or Laravel); no `/login-admin`. Admin username login exists (L4b, local only). Client login = Laravel `POST /client/login` bridged into a Supabase session (user decision 2026-12-16).
**Blocker found:** `D:\AIPT` (branch `laravel11`) no longer has `clientLogin`/`clientMe`/`clientLogout`, the `portal_clients` source or signature v2; only an uncommitted `routes/api.php` diff lists the 8 `/client/*` routes (methods missing). Local Laravel now answers "Invalid signature" to Next.js signed requests. Under the new rule (only GET clients/data/sources) client password login is not possible → Task 05/06 BLOCKED unless the user decides otherwise.
**Open decisions (asked):** 1 which Laravel is "existing" for client login; 2 Task 04 data source without `portal_clients`; 3 keep the Supabase bridge for client sessions or not; 4 sub_administrator on `/login-admin`; 5 the uncommitted `routes/api.php` change in `D:\AIPT` (not ours, untouched).

## Dual login T02 — Administrator login `/login-admin` (2026-12-20, user approved; branch `task/t02-admin-login`, committed, NOT pushed)
**Default used (decision 4 unanswered):** administrator AND sub_administrator may log in on `/login-admin` (both are staff with `/overview` home); clients refused. One-line change if administrator-only is wanted.
**Done:**
- `src/components/LoginForm.tsx` (new): the login form moved here unchanged, with `portal: 'client' | 'admin'` (title, label, bottom link; admin sends `portal: 'admin'`; after sign-in the admin page re-checks the role from `profiles` and signs out anything that is not staff).
- `app/login/page.tsx`: renders `<LoginForm portal="client" />` — same text, fields and behaviour as before.
- `app/login-admin/page.tsx` (new): `<LoginForm portal="admin" />`. Public route (not in middleware's protected list; no middleware change).
- `app/api/auth/login/route.ts`: `portal: 'admin'` + a login that is not a staff account (client email, client/unknown username) → same generic 401 as a wrong password, before any password check; Laravel never called.
**Tests (local: next dev :3000 + local Supabase; Laravel not needed):** `tsc` 0; login-route unit 31/31 (7 new admin-page cases); live API 14/14 (admin email + username → 200 and `/overview` 200; sub_administrator → 200; wrong password / unknown / client email and client username WITH correct passwords → generic 401; bad input 400; service-role key absent from the page and its 8 scripts; `/login` unchanged); browser (Chrome) 13/13 (form, show/hide password, validation, client link, Times New Roman, 375 px no horizontal scroll, client refused with modal, admin username and email → `/overview`, no page errors); `client-permissions-regression` PASS.
**Local test data:** temporary `localadmin` username set with `bootstrap_admin_username` (local DB, one local audit row) and removed afterwards. `bootstrap-admin-username.cjs` itself refused (fails closed) because local Laravel rejects the signature.
**Notes:** `/login-admin` uses the shared auth-page look (lavender, T116b) like `/login`; teal admin colour would be a design decision. Logged-out users on staff pages still go to `/login` (Task 03).
**Next:** Task 03 after approval.

## Dual login T03 — Administrator dashboard access (2026-12-20, user approved; branch `task/t03-admin-dashboard-access` from `task/t02-admin-login`, committed, NOT pushed)
**Already in place (checked, unchanged):** middleware verifies the Supabase session (`getUser`) and the role/status from `profiles` on every staff page; `/admin/*` administrator only, other staff pages administrator + sub_administrator, clients → `/client-dashboard`; login → `/overview`.
**Done:**
- `src/lib/auth/role-routing.ts`: shared `LOGIN_PATHS` (`admin: /login-admin`, `client: /login`).
- `middleware.ts`: not logged in / forged session / Supabase config missing / inactive or unknown role → `/login-admin` on staff pages, `/login` on client pages (query string dropped). Device-revoked and Laravel-session-ended redirects (client pages only) unchanged.
- `app/fees/page.tsx`, `app/services/page.tsx`, `src/lib/admin-documents.ts`: "no session" redirects → `/login-admin` (admin documents on `/client-dashboard/*` → `/login`). `LoginForm` client link uses `LOGIN_PATHS`.
- Left for Task 08: sign-out (`AccountMenu`), 30-min idle logout (`AdminAppShell`), device-revoked banner — still go to `/login`.
**Tests (local):** `tsc` 0; live 17/17 (24 staff pages → `/login-admin`, client pages → `/login`, forged cookie → `/login-admin`, admin opens 9 modules, 5 refreshes + an EXPIRED access token → 200 with token renewed, admin kept out of client dashboard, dashboard data API 200, sub_administrator `/overview` 200 and `/admin/*` → `/overview`, client session → `/client-dashboard` from 5 staff pages); browser (Chrome) 8/8 (logged out `/overview` → `/login-admin` → login → `/overview` with KPI data, reload stays, `/users` opens, no page errors); Task 02 regressions: unit 31/31, live 14/14; `client-permissions-regression` PASS.
**Notes:** External Integration card on `/overview` shows its friendly error (API 502: local Laravel "Invalid signature" — Task 04 / T01 blocker). A test client Supabase session was created locally (service-role magic link) for the client checks. A form clicked before the page finished loading does a plain reload (pre-existing on `/login` too; no data sent).
**Next:** Task 04 after approval (needs T01 decision 2).

## Dual login T04 — Admin External Integration (2026-12-20, user approved; branch `task/t04-admin-external-integration` from `task/t03-admin-dashboard-access`, committed, NOT pushed)
**Found:** (1) Next.js signed version 2 (path + query, L4a) but the current Laravel (`D:\AIPT` `laravel11`) verifies the original scheme (method, PATH ONLY, timestamp, nonce, body hash) → every `/data?source=…` call failed "Invalid signature". (2) Current Laravel offers no `portal_clients` source (400 "Invalid source"); the permitted GET endpoints return client records only.
**Decision (user, 2026-12-20):** the Overview card shows client records from `GET /clients` when Laravel offers no portal accounts; portal accounts as before when it does; sub_administrator may read the card (existing `view_all_clients`).
**Done:**
- `src/lib/laravel-api.ts`: signature version 1 (path only, no `X-SIGNATURE-VERSION`) is now the default = existing Laravel; version 2 only with server env `LARAVEL_SIGNATURE_VERSION=2` (for a Laravel that supports it). Shared `signedGetJson` (same error mapping as before); new `laravelSourceKeys()` (`GET /api/external/sources`, 5-min server cache).
- `app/api/admin/external-clients/route.ts`: card-only key `client_accounts` → `{ kind: 'portal_accounts' | 'client_records', data }` (Laravel data unchanged); `view_all_clients`; every other source still administrator only. GET only.
- `src/components/ExternalIntegrationCard.tsx`: two read-only layouts (portal accounts unchanged; client records: Client, Departments with Laravel ids, Duplicate name), search, paging, cached copy (60 s), friendly error + Try again, hidden on 401/403.
- No Laravel change, no Supabase change, nothing copied into Supabase.
**Tests (local Laravel + local Supabase):** `tsc` 0; signing unit 6/6 (v1 verifies over path only; v2 opt-in over path+query; sources parsed); live 17/18 + retry (card API `client_records`, 80 clients, same rows as `GET /clients`, no password/hash/token keys; trademark/litigation/patent/accounting sources 200 — one transient 503 from the single-threaded local `php artisan serve`, 6/6 on retry; sub_administrator card 200 but `all`/`trademark_clients` 403; client 403; anonymous 401; POST/PUT/DELETE 405); browser (Chrome) 11/11 (title, summary, columns, 10 rows, Laravel ids, search, empty message, Laravel error → message + Try again → list, sub_administrator view, no page errors); regressions: `laravel-api-test` 26/26, login-route unit 31/31, T03 live 17/17, `client-permissions-regression` PASS. `D:\AIPT` unchanged (HEAD `84c5aaa3b`, same 3 pre-existing modified files).
**Impact / open:** (a) `laravelPortalUsernameTaken` (L4b) uses `portal_clients` → with this Laravel, saving a staff username on /users fails closed (login unaffected; it ignores the check's errors) — needs a decision. (b) External Data page still lists "Client Portal Accounts"; choosing it shows Laravel's 400 "Invalid source…" message. (c) First card load ~5 s locally (Laravel dev server ~1–4 s per call); repeat ~1.3 s. (d) Deploy note: the L4a "Laravel first (v2)" order no longer applies; v1 is the default; set `LARAVEL_SIGNATURE_VERSION=2` only against a v2 Laravel.
**Next:** Task 05 (client login inspection) after approval.

## Dual login T05 — Client login inspection (2026-12-21, read-only; status BLOCKED for Laravel client login)
**Found:** the current Laravel (`D:\AIPT` `laravel11`, HEAD `84c5aaa3b`) has no working client login API. The 8 `/client/*` routes exist only in an uncommitted `routes/api.php` diff and their controller methods are missing (probe: `POST /api/external/client/login` → 500 "…clientLogin does not exist"). No git ref ever contained `clientLogin`. The permitted GET endpoints (`/clients`, `/data`, `/sources`) only read records: no password check, no client identity, no session, no per-client filtering; no source exposes passwords. Laravel's own client portal login is a web form (session + CSRF); using it from Next.js would be a forbidden workaround. Production Laravel was not probed.
**Decision (user, 2026-12-21):** Option 1 — clients sign in with their Supabase account (administrator invite); client data from the permitted Laravel GET endpoints, filtered on the server (Task 07). Accepted conflict: the master prompt's "no Supabase authentication for clients".

## Dual login T06 — Client login `/login` (2026-12-21, user approved; branch `task/t06-client-login` from `task/t04-admin-external-integration`, committed, NOT pushed)
**Decisions (user approved plan, 2026-12-21):** clients log in with **email only** (client profiles have no username: `profiles_username_staff_only`; no migration). Laravel client login kept but off: server env `CLIENT_LOGIN_AUTHORITY=laravel` turns it back on (one system at a time).
**Done:**
- `src/lib/auth/laravel-session.ts`: shared switch `clientLoginAuthority()` ('supabase' default | 'laravel'), used by the login route, middleware and the client session check.
- `src/lib/auth/laravel-bridge.ts`: `resolveLoginAuthority(login, isEmail, portal)`. `/login-admin`: staff email/username → Supabase, else refused. `/login`: staff email or username refused (same 401 as a wrong password, before any password check); client email → Supabase Edge Function `login` (password, pending/suspended/deactivated/locked, device checks); any username → 400 "Client accounts sign in with their email address." (no lookup, so nothing is revealed).
- `app/api/auth/login/route.ts`: one refusal block for both pages (`login_refused` log with reason).
- `middleware.ts`: Laravel cookies are required on client pages only in Laravel mode.
- `src/lib/auth/laravel-client-session.ts`: in Supabase mode a client is never signed out for "no Laravel token"; Laravel-backed client APIs answer a friendly 503 until Task 07.
- `src/components/LoginForm.tsx`: client page label "Email", email-only validation text, "AIP&T staff? Administrator login" link, role re-checked after sign-in (non-clients signed out with a message). `LoginPortal` type now shared from `role-routing.ts`.
- `.env.local.example`: documents `CLIENT_LOGIN_AUTHORITY`.
- No Laravel change, no Supabase schema change, no remote change.
**Tests (local: next dev :3000 + local Supabase):** `tsc` 0; login unit 30/30 (real routing code + fake profiles; both modes); live API 20/20 (client email → session → `/client-dashboard` 200 twice; `/overview` → `/client-dashboard`; wrong password / unknown email → generic 401; administrator and sub_administrator with correct passwords on `/login` → generic 401; usernames → 400; pending/suspended/deactivated → 403 with codes; admin login on `/login-admin` unchanged; client on `/login-admin` → 401; logged out → `/login`); browser (Chrome) 17/17 (page, show/hide, validation, links, Times New Roman, 375 px, username message, staff refused modal, client → `/client-dashboard`, stays signed in after reload, no page errors); regressions: T02 live 14/14 + browser 13/13, T03 live 17/17 + browser 8/8, `laravel-api-test` 26/26, `client-permissions-regression` PASS. The old `login-route-unit.cjs` (mocked routing) is replaced by the T06 unit test.
**Local test data (local only):** `client@example.com` got a random Supabase password (`C:\aipt-local\secrets\local-client-supabase-password.txt`; the old file holds its Laravel password). Statuses, failed attempts and the admin username were restored after the tests.
**Open:** (a) Client dashboard data (requirements, trademarks, updates, company name) shows "not available in the client portal yet" until Task 07. (b) Client username login not supported (needs a migration if wanted). (c) Supabase auth cookie is not httpOnly (standard `@supabase/ssr` browser session; device cookie is httpOnly) — Task 08. (d) One browser holds one Supabase session (admin and client cannot be signed in side by side) — Task 08. (e) Existing clients need a Supabase password (invite / Forgot Password) before they can log in. (f) `/functions/v1/projects` answered 503 locally on the client Projects page (not changed here; check in Task 07).
**Next:** Task 07 (client dashboard) after approval.

## Dual login T07 — Client dashboard (2026-12-21, user approved; branch `task/t07-client-dashboard` from `task/t06-client-login`, committed, NOT pushed)
**Decisions (user, 2026-12-21):** client data comes from the permitted Laravel GET endpoints, limited to the Laravel client(s) an administrator linked to the client's company (`client_laravel_links`, L3a); clients see **approved trademark tickets only** (`approval_status = approved`; tickets without the field are hidden).
**Done:**
- `src/lib/client-laravel-records.ts` (new, server-only): `ownLaravelLinks` (read with the client's own session → RLS returns only the own company's links; also limited to `profiles.client_id`, fails closed), `ownTrademarkTickets` (shared `trade_mark_tickets` list filtered by the linked `client_id` + approved), `ownCompanyName` (linked Laravel `trademark_clients` name, fallback the confirmed link name).
- `src/lib/laravel-api.ts`: `laravelSourceRows(source)` — whole source shared by all requests for 60 s, one Laravel call per source at a time, errors not cached.
- `src/lib/client-page-guard.ts`: Supabase clients no longer need a Laravel token; each page loads only its own data (Requirements works again); new `requireClientViewer()` for client-only data. Laravel login mode unchanged.
- `app/api/client/trademarks`, `updates`, `laravel-profile`: Supabase clients use the links (trademarks, company name) or the "all clients" updates; Laravel mode unchanged; response shapes unchanged; no id is taken from the browser.
- No Laravel change, no Supabase schema change, no remote change.
**Tests (local):** `tsc` 0; unit 20/20 (real routes + guard + records; fake RLS; mocked Laravel: approved-only filter, other clients' and client-less tickets hidden, no link → empty without a Laravel call, no company / no permission → 403, admin preview, sub_administrator 403, anonymous 401, Laravel down → friendly error, links unreadable → 403 fails closed); cache unit 6/6 (25 parallel requests → 1 Laravel call; 60 s; errors not cached); live 24/24 (two companies linked to two Laravel clients via the admin API: each sees only its own company name; URL ids ignored; RLS: a client reads only its own link; Requirements + Notifications load; trademarks → friendly 502 locally (see open a); 5 client pages 200; unlink → empty; staff/anonymous refused); browser (Chrome) 9/9 (linked company name in the header, Requirements catalog, Notifications, Projects with friendly message + Retry, Settings, still signed in, no page errors); regressions: T06 unit 30/30 + live 20/20 + browser 17/17, T03 live 17/17, T04 live 18/18, `laravel-api-test` 26/26, `client-permissions-regression` PASS.
**Local test data (local only):** `utps@example.test` got a random Supabase password (`C:\aipt-local\secrets\local-utps-supabase-password.txt`). Test links were created and removed through the admin API (soft-deleted rows and their audit rows remain); 0 live links left; failed-attempt counters reset.
**Open:** (a) Local Laravel's database lacks `trade_mark_tickets.trademark_brief`, so `source=trade_mark_tickets` returns 500 locally; client trademarks were tested with a mocked Laravel only. Production Laravel not checked (user to confirm). (b) Targeted client updates are not exposed by the GET endpoints; clients see updates sent to all clients only. (c) Each company must be linked on /users before its clients see trademarks or the company name. (d) The local `projects` Edge Function crashes in the AWS S3 library (local runtime only; unchanged). (e) `trade_mark_tickets` is the whole ticket list (with attachments and histories); first load after 60 s can be slow on large data.
**Next:** Task 08 (sessions and logout) after approval.

## Dual login T08 — Sessions and logout (2026-12-21, user approved; branch `task/t08-sessions-logout` from `task/t07-client-dashboard`, committed, NOT pushed)
**Decision (user, 2026-12-21):** one session per browser. Logging in on one portal replaces any other session in that browser; every session stays bound to its role on the server (an administrator session never opens client pages, a client session never opens admin pages). One Supabase session, as CLAUDE.md requires.
**Done:**
- `src/lib/auth/role-routing.ts`: `isClientPagePath` + `loginPathFor(pathname)` (client pages → `/login`, every other page → `/login-admin`), used by middleware and every sign-out.
- `src/lib/auth/end-session.ts` (new): `endBrowserSession(scope, message?)` — the one sign-out step (message saved first; server clears httpOnly cookies; client caches + access hint cleared; Supabase sign-out). Used by the logout button (`AccountMenu`, 'global' as before), idle logout (`AdminAppShell`, 'global' as before), device-revoked sign-out (`DeviceApprovalBanner`, 'local') and the client access checks (`ClientShell`).
- Logout and idle logout now return each portal to its own login page (administrators → `/login-admin`; before: always `/login`).
- `src/lib/auth/session-cookies.ts` (new) + `middleware.ts`: the 60-s device-check cookie `aipt-ds-valid` now holds the user id and is trusted only for that user (before: value `1`, so a second account signing in within 60 s skipped the device check).
- `app/api/auth/laravel-logout/route.ts`: also clears the device-check cookie; refuses cross-site requests (403).
- `src/lib/supabase/public-config.ts`: `SUPABASE_COOKIE_OPTIONS` (path /, SameSite=Lax, Secure in production) used by all four Supabase clients (browser, server, middleware, Laravel bridge). The Supabase auth cookie stays readable by the app's browser code (needed by supabase-js); our own cookies are httpOnly.
- Fixed: the inactivity message was lost on the client login page (the client shell opened `/login` before the message was saved).
**Tests (local):** `tsc` 0; live 41/41 (signed-out direct URLs: 6 staff/admin pages → `/login-admin`, 3 client pages → `/login`, client/admin APIs 401; by role: administrator, sub_administrator and client each kept to their own pages; device-check cookie with `1` → re-checked and re-set to the user id, httpOnly, SameSite=Lax; logout API cross-site 403 and clears the 3 httpOnly cookies; admin and client logout → own login page; cookies captured before logout replayed → redirected + APIs 401; tampered token → login; garbage cookie → login; expired access token + valid refresh token → refreshed; expired + revoked → login; admin then client in one browser → one session (client), admin API 403); browser (Chrome) 20/20 (Sign out from the menu → `/login-admin` / `/login`, no session cookies left, Back button and typed URLs stay on login, access hint cleared, idle warning at 25 min and logout at 30 min for both portals with the inactivity message, no page errors); cookie unit 3/3 (Secure only in production; real local sign-in writes Secure + SameSite=Lax); regressions: T02 live 14/14 + browser 13/13, T03 live 17/17 + browser 8/8, T04 live 18/18 + browser 11/11, T06 unit 30/30 + live 20/20 + browser 17/17, T07 unit 20/20 + cache 6/6 + live 24/24 + browser 9/9 (one timing failure in the long suite run — slow local Laravel — 9/9 on rerun), `laravel-api-test` 26/26, `client-permissions-regression` PASS. Local state restored (admin username null, failed attempts 0, no live Laravel links).
**Open:** (a) Supabase auth cookie is not httpOnly by design of the app (browser code uses the session); mitigations: SameSite=Lax, Secure in production, server-side session check on every protected request. (b) Logout button and idle logout use scope 'global' (signs this user out on every device), unchanged from before. (c) Admin and client cannot be signed in side by side in one browser (decision above).
**Next:** Task 09 (complete system testing) after approval.

## T08 — Client portal login re-test, demo client (2026-12-21, user request; test only, no code change)
**Branch `task/t08-sessions-logout`, local (next dev :3002 + local Supabase; `CLIENT_LOGIN_AUTHORITY` unset = Supabase client accounts).**
- API (scratch `client-login-test.mjs`): username `democlient` on /login → 400 `username_not_supported` "Client accounts sign in with their email address." (by design since T06); `client@example.com` → 200 `{ok,email}`; no password/hash/token fields; `/overview` → 307 `/login-admin` without the browser session; Laravel logout 200; wrong password → generic 401.
- Browser (scratch `client-login-browser.mjs`, headless Edge, real /login page) 7/7: email + password → `/client-dashboard`; Supabase session cookie + device cookies set; "Checking client permissions" gate and "Loading your dashboard" spinner clear in <0.4 s when warm; dashboard shows "Welcome, Demo Client" with 8 cards; `/overview` → back to `/client-dashboard`; no page errors.
**Local environment noise (not code faults, as before):** first password login → 500 after 21.7 s (Edge Function worker "exceeded its resource limits" on cold start; OK when warm); one `/login` 500 "Could not find the module … global-error.tsx in the React Client Manifest" during a dev recompile (next request 200); a click before hydration submits the form natively (`GET /login?`).
**Observation for a decision:** "Loading your dashboard…" is a spinner on an empty page (CLAUDE.md rule 8 prefers skeletons); short when warm.

## Client dashboard loading skeleton (2026-12-21, user approved incl. permission gate; committed on `task/client-dashboard-skeleton` from `task/t08-sessions-logout`, NOT pushed)
**Done:** new shared `src/components/ClientDashboardSkeleton.tsx` (header + 8 cards, `role=status`, screen-reader text "Loading your dashboard…") replaces (1) the spinner in `AdminAppShell` while the client portal code loads and (2) the plain "Checking client permissions..." text in `ClientPermissions` while permissions load. The permission error message + Retry are unchanged. `client-home.css`: spinner rules removed (no other users), skeleton rules added (same breakpoints as the dashboard: 4/3/2/1 columns; reduced-motion stops the shimmer). `client-theme.css`: skeleton added to the client token scope (it renders before `.client-app-shell`); no new colors.
**Tests (local):** `tsc` 0; no remaining references to the old classes/text. Browser (headless Edge, permission check held 6 s) 15/15: skeleton shows with 8 cards on desktop (4 columns) and phone 390 px (1 column, no horizontal scroll), lavender background from the token, Times New Roman, no spinner/old text, dashboard replaces it; permission failure → error + Retry (no skeleton), Retry → dashboard; no page errors. Login regression 7/7.
**Open (pre-existing, not changed):** the permission error screen (message + plain Retry button) is unstyled on a blank page.

## Client dashboard: styled permission error screen + L4a doc update (2026-12-21, user approved: "Try again", add Sign out, same branch `task/client-dashboard-skeleton`; committed, NOT pushed)
**Done:**
- `ClientDashboardSkeleton` takes optional `error`, `onRetry`, `onSignOut`, `busy`: same lavender frame and header (shimmer off), white panel with "We couldn't open your dashboard", the friendly message in the existing `.client-error` box (`role=alert`), "Try again" (`.client-primary`, focused) and "Sign out" (`.client-secondary`).
- `ClientPermissions`: "Try again" clears the error first (skeleton shows while re-checking); "Sign out" = shared `endBrowserSession('global')` (same as the logout button) → `loginPathFor(pathname)` (`/login`); buttons disabled while signing out.
- `client-theme.css`: the existing font rule and client button rules now also apply inside `.client-dashboard-skeleton` (selector scope only, no copied rules, no new colors). `client-home.css`: message card + error state rules.
- `ipt-connect-pack/docs/tasks/L4a-user-account-integration.md`: current status at the top; new section 12 (what was built, changes by Dual login T01-T08, gap status G1-G7, acceptance tests 1-10, open items). Sections 1-11 kept as history.
**Tests (local):** `tsc` 0. Error screen (headless Edge, permission check forced to 500) 22/22: frame + heading + message + both buttons on desktop and 390 px phone; button colors from tokens; Times New Roman on heading, message and buttons; focus on "Try again"; no horizontal scroll; "Try again" → skeleton → dashboard; "Sign out" → `/login`, Supabase cookie gone, `/client-dashboard` → `/login`; no page errors. Regression: skeleton 15/15 (error part updated to the new design), login 7/7.
**Local environment notes:** each fresh test browser registers a new device; the demo client reached its limit (8 active devices, 7 created by today's test runs) and a new browser went to `/login/waiting`. Tests now reuse the newest test device (read-only lookup; no data changed). The 7 local test devices are still active (removing them = a local data change, not done). The Edge Function cold-start 500 happened once more after a CSS recompile (OK on the next run).
**Local test device cleanup (2026-12-21, user approved "remove the 7 test devices"; LOCAL Supabase only):** the 7 `client@example.com` devices created on 2026-12-21 by test runs were soft-revoked in one transaction (`devices.status = revoked`, `revoked_at`, `revoked_reason = 'Local test device cleanup (2026-12-21)'`; their 12 `device_sessions` revoked the same way). No rows deleted; the 2026-12-20 device kept. Check: a fresh browser logs in straight to `/client-dashboard` (login test 7/7; first login 42 s = Edge cold start), leaving 2 active devices (the old one + this check's).

## Client error text black (2026-12-21, user approved: client-wide, same branch `task/client-dashboard-skeleton`; committed, NOT pushed)
**Done:** the shared `.client-error` rule (`frontend/app/client-dashboard.css`) now uses `color: var(--client-text, #000000)` instead of red `#a31f32`, per the black/white font rule. The pale pink box (background and border) is kept so errors still stand out. This applies to every client error box that uses the class, not only the dashboard error screen.
**Tests (local):** `tsc` 0. Error screen 24/24 (new check: error text rgb(0,0,0) and pink box kept, desktop + phone). The first run hit the known Edge Function cold-start 500 on login and passed on the next run.

## Client dashboard: "2 Issues" dev overlay + favicon 404 (2026-12-21, user approved: no hover hint, skip a source after 503, logo as favicon, same branch `task/client-dashboard-skeleton`; committed, NOT pushed)
**Cause (audit by frontend-ui):** the dashboard's unread-update check (`app/client-dashboard/page.tsx`, `loadCardUpdates`) logged `console.error` when a source failed. Locally `schedule-of-fees` (needs S3) and `statements` (S3 client set up at module load; crashes when `AWS_REGION` is unset) answer 503, so the Next.js dev overlay counted 2 Issues, again every 60 s and on every tab focus. The page itself worked (those 2 cards just show no unread bell). The 404 was `/favicon.ico` (no icon set).
**Done:**
- `page.tsx`: a 503 from an update check is an expected "service unavailable" state: one `console.warn` in development (nothing in production), and that source (or `client-updates`) is not checked again until the page reloads. Other failures (bad data, timeouts) still log `console.error`. No visual change (no hover hint).
- `app/layout.tsx`: `metadata.icons.icon = '/images/aipt-circles-logo.svg'` (existing logo), so both portals have a tab icon and no favicon 404.
**Tests (local):** `tsc` 0. `next lint` cannot run (no ESLint config in the project; it only offers to create one, not done). Browser check (port 3000, update sources stubbed so the result does not depend on the local Edge runtime) 11/11: 503 sources called once and skipped on the next check, other sources still checked, 2 dev warnings and no app `console.error`, overlay 0 Issues, icon link → logo (200), no 404, 8 cards on desktop and 390 px phone, cards clickable. Icon link also on `/login-admin`.
**Local environment notes:** three `next dev` servers were running on the same `frontend/.next` (3000, 3001, 3002); 3001 stopped answering, so tests used 3000. Better to keep only one. The local Edge runtime became unstable under load (CPU-time limits; the `statements` S3 start-up crash also takes down other calls running alongside it); restarting the `supabase_edge_runtime_aipt-local` container helped only briefly.
**Next / open (backend-api, not done):** make the S3 client in `backend/supabase/functions/statements/index.ts` lazy (like `_shared/document-storage.ts`) so the statements list works without AWS; consider a light unread-count endpoint so the dashboard stops downloading full lists every 60 s. To make Schedule of Fees work locally: set `AWS_S3_BUCKET`, `AWS_REGION`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` in the local Edge Function env.

## Statements Edge Function: lazy S3 client (2026-12-21, user approved: shared message, new branch `task/statements-lazy-s3` (from `task/client-dashboard-skeleton`), follow-ups later; committed, NOT pushed, NOT deployed)
**Cause (audit by backend-api):** `backend/supabase/functions/statements/index.ts` built `new S3Client({ region: AWS_REGION! })` at module load. With `AWS_REGION` unset (local), the worker crashed (`ERR_INVALID_ARG_TYPE … Received null`) and every statements request returned 503, including the DB-only list.
**Done (one file):** statements reuses `bucket`, `getS3()` and `documentStorageError` from `_shared/document-storage.ts` (as POA and Schedule of Fees do). S3 is created only for download-url, upload with a file (checked before the insert, so no row is saved) and the best-effort S3 delete (soft delete stands if storage is not configured). "Document storage is not configured" → 503 with the shared message; all other errors keep the old 400 texts. Routes, auth, permission and tenant checks, response shapes unchanged.
**Tests (local only):** Edge runtime restarted to load the code; 0 `ERR_INVALID_ARG_TYPE` since. API as the local administrator 10/10 (list 200; POST with file → 503 shared message and no row; POST without file 201; detail 200; PUT 200; download-url without document 404; soft DELETE 204; deleted row hidden; count back to start; the one test row is soft-deleted). As the demo client: list 200 (add is not in its permissions, 403 as expected). Browser on :3001 5/5: dashboard statements check 200 (no more warning), `/client-dashboard/statements` list 200 with no error, no app `console.error`. No Deno typecheck (no `deno` installed); the live calls were the check.
**Follow-ups (user: later, separate tasks):** the same module-load S3 crash in `notifications/index.ts:10`, `projects/index.ts:14-16`, `timelines/index.ts:38-40`; duplicated lazy S3 helpers in `video-tutorials` and `users` could reuse the shared one. POA and Schedule of Fees list from S3, so locally they need the AWS env (config, not code).

## Notifications Edge Function: lazy S3 client (2026-12-21, user approved: no test data, both follow-ups later; branch `task/notifications-lazy-s3` from `task/statements-lazy-s3`; committed, NOT pushed, NOT deployed)
**Cause (audit by backend-api):** `backend/supabase/functions/notifications/index.ts` built the S3 client at module load (`AWS_REGION!`), so locally every notifications call crashed with 503.
**Done (one file):** reuses `bucket`, `getS3()` and `documentStorageError` from `_shared/document-storage.ts`. Upload and download-url use `getS3()` (503 + shared message when storage is not configured). List metadata (S3 HEAD per document) and the S3 delete of a replaced/deleted file are best effort via a local `optionalS3()` (null when not configured): list returns `aws_metadata: null`, DB update, soft delete and audit log behave as before. Existing NoSuchBucket/AccessDenied messages unchanged. Routes, auth, permission checks, response shapes unchanged.
**Tests (local only, no test data):** runtime restarted; 0 `ERR_INVALID_ARG_TYPE` since. API 6/6: client list 200, client upload 403 (view-only by default permissions), admin list 200, admin upload 503 with the shared message, download-url for an unknown id 404, no rows created. Browser on :3001 4/4: dashboard notifications check 200 (no warning), `/client-dashboard/notifications` shows no error, no app `console.error`.
**3001 "Cannot read properties of undefined (reading 'call')":** not reproducible in a fresh browser on :3001. Likely stale dev chunks: several `next dev` servers were sharing `frontend/.next`. Stopped the one Claude started (:3002); :3000 (not started by Claude) still running. Fix on the user's side: stop :3000, hard-refresh the :3001 tab (Ctrl+Shift+R); if it persists, stop :3001, delete `frontend/.next`, start one `npm run dev`.
**Follow-ups (user: later, separate tasks):** (1) validate notifications `document_key` with the shared `validateDocumentKey(key, "notifications/", …)` so an admin cannot point at, presign or delete objects outside `notifications/`; (2) list performance: one S3 HEAD per document row in `addAwsMetadata` will break the 300 ms p95 with many documents; (3) the same module-load S3 crash in `projects/index.ts:14-16` and `timelines/index.ts:38-40`.

## Client registration → Laravel investigation (2026-12-21, read-only, NOT committed)
**Report:** `docs/client-registration-laravel-investigation.md`. No code, config, DB or `D:\AIPT` file changed; Laravel read with `git --no-optional-locks` only; no HTTP call to any Laravel.
**Found:** portal side complete (`/register` New Client → `/api/auth/client-register` → signed `POST /api/external/client/register` via `laravelClientRegister`). Laravel `laravel11` (HEAD `84c5aaa3b`) has NO `clientRegister` method; the route is only in the uncommitted `routes/api.php` diff (→ 500, portal shows 503). L4a Laravel commits `991187d7f`/`ce022f98e`/`eb67da9b4` no longer exist in `D:\AIPT`. Only Laravel creation path = staff web form `ClientManagementController@store`. `portal_clients.status` DB default is `true`, so a future register must force `false`.
**Verdict:** NOT READY (needs a Laravel `clientRegister` + committed route + tests + production deploy).
**Waiting for decisions:** approve Laravel work in `D:\AIPT` (method/route/tests); how Laravel-registered clients get a portal login under Supabase client login (T06); duplicate company policy; confirm-password field; Laravel countries vs static list.

## Laravel client registration API (2026-12-21, user approved; `D:\AIPT` NOT committed)
**Scope (user approval):** only `clientRegister()` + `POST /api/external/client/register` + focused tests. No schema change, no Next.js/Supabase change, no commit/push/deploy.
**Changed (`D:\AIPT`, branch `laravel11`, uncommitted):**
- `app/Http/Controllers/ExternalDataController.php` (+94 lines, nothing removed): `clientRegister()` reads only `username, email, password, password_confirmation, contact_person, company_name, phone, country, address` (privileged fields ignored); email trimmed + lowercased; rules: username required|alpha_dash:ascii|max 255|unique, email required|email|max 255|unique, password required|min 8|max 255|confirmed, contact_person required|max 255, company_name/country nullable|max 255, phone nullable|E.164|max 20, address nullable|max 500. Saves via `PortalClient::create` with `Hash::make`, `status=false`, `email_verified=false`, `language=en`. Unique-index race → 422 (not 500). 201 `{ data: { approval_status: 'pending', profile: {id, username, email, contact_person, company_name, phone, country, address, status, email_verified, created_at} } }`, message "Registration received. Your account is waiting for AIPT staff approval."; never returns hashes/tokens.
- `tests/Feature/ExternalClientPortalAuthTest.php` (new, 19 tests): success/201 without secrets, hashing, pending + unverified, duplicate email (any case, incl. soft-deleted), duplicate username, required/invalid/mismatch/non-string, privileged fields ignored, unsigned / bad key / inactive integration / bad or missing signature / tampered body / expired timestamp / missing nonce / replayed nonce.
- `routes/api.php`: NOT edited (the register route was already in the existing uncommitted diff, inside `throttle:60,1` + `api.integration`).
**Tests:** `php artisan test tests/Feature/ExternalClientPortalAuthTest.php` → 19 passed, 114 assertions (`aipt_testing`, array cache/mail). `route:list` shows the route with throttle + signature middleware. Contract matches `laravelClientForm` (201 ok, 422 `errors{field:[msg]}`).
**Incident (fixed):** `api_integrations` is MyISAM, so DatabaseTransactions left 19 test integration rows in `aipt_testing`; deleted exactly those (name `Register test %`, 13:55:00–13:55:17, `aipt_testing` only); test now deletes its own row in `tearDown`. Rerun: 0 leftovers in `aipt_testing` and dev DB.
**Preserved:** `.env.testing`, `composer.lock`, `routes/api.php` checksums identical before/after.
**Open:** the 7 other `/client/*` routes in the uncommitted diff still have no methods (500); no staff notification/activity log on registration; how an approved Laravel registrant gets a portal (Supabase) login; company_name optional in Laravel but required in the portal; commit needs a `D:\AIPT` task branch; production deploy needs approval.

## Local end-to-end client registration test (user brief, 2026-12-21) — DONE, results in the next section
**Goal:** submit the real `/register` New Client form on `http://localhost:3000` → Next `/api/auth/client-register` → signed `POST http://127.0.0.1:8000/api/external/client/register`; confirm 201, the success message on `/login`, a `portal_clients` row in the LOCAL dev DB with a bcrypt hash, `status=false`, `email_verified=false`, no admin privileges, and that it shows as inactive/pending in the Laravel Client Portal admin list.
**Rules:** local only; no production, no Supabase change; no middleware/rate-limit bypass; never approve/activate the test client; no code changes without approval (stop and report file + reason + proposed change); no commit/push/deploy; keep existing uncommitted work.
**Test data:** one clearly named account (e.g. username `e2e_reg_<random>`, email `@example.test`). Afterwards delete ONLY that row, and only after cleanup approval; verify removal; never broad cleanup; never delete existing clients or API integrations.
**Pre-checks done (read-only, 2026-12-21):** `frontend/.env.local` has `LARAVEL_API_URL=http://127.0.0.1:8000`, `LARAVEL_API_PATH=/api/external/clients`, both key vars set (values not read); `LARAVEL_SIGNATURE_VERSION` unset (v1, matches Laravel). `frontend/middleware.ts` matcher excludes `/register` and `/api/*`, and the New Client path does not call Supabase (only the Existing Client tab does), so the test does not touch production Supabase. Local `artisan serve` is running on 127.0.0.1:8000 against the dev DB `aipter5_v2_apiterp`.
**To check when running:** `D:\AIPT\.env` `MAIL_MAILER` (registration sends no mail today, but confirm); the Laravel admin list needs a staff login (or verify through the same query `ClientManagementController@index` uses, filter `status=inactive`); report sections 1–9 of the brief.

## Local E2E client registration — results (2026-12-21, user approved run + cleanup; no file changed)
**How:** headless Chrome (repo `playwright` 1.64.1 + installed Chrome) filled and submitted the real `/register` New Client form on `http://localhost:3000` (existing dev server, `frontend/.env.local` → Laravel `http://127.0.0.1:8000`, signature v1). Test account `e2e_reg_4a883958` / `e2e_reg_4a883958@example.test`; password generated in the script, never printed or stored.
**Results (all PASS):**
1. Form: Next `POST /api/auth/client-register` sent `username, email, password, fullName, companyName, phone (+966501234567), country (Saudi Arabia), address` → **201** `{ ok: true, message: "Registration received. Your account is waiting for AIPT staff approval." }` (Laravel's 201 message; Next returns ok only on Laravel 200/201). Browser redirected to `/login`, which showed "Registration Successful — Your account has been created and is currently awaiting administrator approval…". Password not in any response.
2. Signed request accepted: `api_integrations.last_used_at` updated at the same second as the insert (14:08:34). No Supabase or other non-local host contacted (only the local antivirus page script).
3. Laravel validation: a duplicate submit through the same Next route → **422** with Laravel's "username/email has already been taken" mapped to form fields; no row added.
4. DB (local dev `aipter5_v2_apiterp`): row id 39 with all fields mapped (contact_person, company_name, phone, country, address, language `en`).
5. Password: bcrypt (`$2y$`, 60 chars, `needsRehash` false), not plain text.
6. Pending: `status=false`, `email_verified=false`, `email_verified_at` null, `gpoa_allowed=false`, no remember token, no `portal_client_access` rows (no department access).
7. Admin: found by the same query as `ClientManagementController@index` with filter `inactive`, and on page 1 of the unfiltered list; the view shows it with the red "Inactive" badge (the admin UI has no separate "pending" label). Not checked in a real staff browser session (no staff credentials used).
**Cleanup (approved):** no rows referenced id 39 (access, activity logs, notifications, notes all 0); hard-deleted only id 39 (guarded by id + username + email). After: portal_clients 24, max id 38, api_integrations 12 (same as before the test).
**Files:** none changed in either repo; `D:\AIPT` uncommitted state and checksums unchanged. Production, Supabase and other data untouched. Scratch script only in the session scratchpad.
**Notes:** two Next dev servers are running (ports 3000 and 3001); `D:\AIPT\.env` uses `MAIL_MAILER=smtp`, but registration sends no email.

## Laravel client registration — committed (2026-12-21, user approved; NOT pushed)
`D:\AIPT` new branch `task/laravel-client-register` (from `laravel11` `84c5aaa3b`), commit **`bce0fa57c`**: `ExternalDataController.php` (+94), `tests/Feature/ExternalClientPortalAuthTest.php` (new, 19 tests), `routes/api.php` (+2: ONLY the `POST /client/register` line, staged from HEAD so the other 7 `/client/*` routes, which have no methods, stay uncommitted).
Still uncommitted in `D:\AIPT` (untouched, checksums unchanged): `.env.testing`, `composer.lock`, `routes/api.php` (the comment + 7 other client routes).
**Next:** push / PR to `laravel11` and production deploy each need approval; decide what to do with the 7 method-less routes.

## Register form = Laravel `portal_clients` fields (2026-12-21, user approved option c)
**Decisions (user):** option (c) — add Confirm Password, City, Language, Applicant name/address, Legal representative name/title; Company Name stays required; Language = English or Arabic only; Laravel changes approved.
**Laravel (`D:\AIPT` `task/laravel-client-register`):** `clientRegister` now also accepts `city` (≤100), `language` (`en`|`ar`, default `en`), `applicant_name` (req, ≤500), `applicant_address` (req, ≤2000), `representative_name` (req, ≤255), `representative_title` (req, ≤255) — same limits as the client's own profile page (`ProfileController@update`); `company_name` now required; `country` ≤100. Response profile includes the new fields. Tests: 21 passed, 147 assertions (`aipt_testing`, no leftovers).
**Next.js (`task/register-laravel-fields`):** `app/register/page.tsx` (New Client tab only: "Full Name" → "Contact Person", City (optional), Language select, Power of Attorney fields, Confirm Password with client-side match check; Existing Client tab unchanged; `Field` gets an optional `required` flag for the asterisk); `app/api/auth/client-register/route.ts` (Zod for all fields with Laravel limits, real `password_confirmation`, server-side strong-password rule reused from `password-rules.ts`, Laravel error → field mapping for every field); `src/lib/laravel-api.ts` (input type). No CSS change (existing `.field select` style). `tsc` 0; ESLint not runnable (no `eslint.config.*` in the project — pre-existing).
**Local E2E (localhost:3002 → Laravel 127.0.0.1:8000):** labels match Laravel; mismatched confirmation stopped in the browser (0 requests); real submit → 201 + success message on `/login`; dev DB row had all 15 fields correct (language `ar`, POA fields, bcrypt hash, `status=0`, `email_verified=0`, `gpoa_allowed=0`, no access rows). Test row (id 40) deleted after checks (approved).
**⚠ Found, NOT caused by this session:** between ~14:10 and ~15:10 (DB clock) the dev DB `aipter5_v2_apiterp` lost 20 portal clients (all ids ≤ 34, hard-deleted; their activity logs and access rows cascaded). Before: 24 rows; now 4 (35 `democlient`, 36/37 L4a test clients, 38 `UTPS`). This session only deleted its own test rows 39 and 40 (guarded by id + username + email). No trace in `laravel-2026-12-21.log` or `portal_activity_logs`. Nothing was restored. Needs the user to check (another session, admin action, script, or a DB re-import?).

## QA + fixes: `/register` New Client (2026-12-21, user asked: QA all fields, fix everything found)
**User report:** "Please check the highlighted fields." and the form would not save, with no visible field error.
**Causes found:** (1) the page validated in stages, so only one group of errors showed per submit; (2) fields were never actually highlighted (the existing `.auth-centered .field.invalid` style was not applied), so on the long form the error sat under a field far above while only the bottom message was visible; (3) a server field error for a field the tab does not show was never displayed; (4) server messages for missing fields were technical ("Invalid input: expected string…"); (5) Contact Person error said "Full name…"; (6) password errors only as a form message; (7) "does not contain email" rule failed while email was empty; (8) no maxLength on Contact Person, Company, Email, Password; (9) country picker text 12px (smaller than other inputs).
**Fixed (frontend only, no Laravel/DB change):**
- `app/register/page.tsx`: one validation pass shows every error at once; red outline on each invalid field (incl. phone, country, password); scrolls to the first; errors for unshown fields listed in the form message; password error under the field; neutral min-length message; email-empty rule fix; maxLength 255 on name/company/email/password/confirm.
- `app/api/auth/client-register/route.ts`: friendly message for every missing field; `city` optional (defaults to empty); all length messages.
- `app/auth-centered.css`: picker trigger/country name/search/options 15px `var(--client-font)`, country name `var(--client-text)` (auth pages only).
**QA results (localhost:3002 + Laravel 127.0.0.1:8000):** browser 16 client-side cases (0 requests each, all errors shown together, fields highlighted, first in view), double-click sends 1 request, valid → 201 + `/login` success message, duplicate → 422 under Username + Email; server 8 cases (empty/non-JSON/invalid/weak/mismatch → 422 friendly, username case-variant → 422 Laravel, injected privileged fields → 201 saved inactive, >8 KB → 413); mobile 390 px no horizontal scroll; Existing Client tab unchanged. `tsc` 0.
**DB (local dev):** rows 41, 42 (browser) and 43 (server) saved with all fields, bcrypt, `status=0`, `email_verified=0`, `gpoa_allowed=0`, in the admin "Inactive" list. Kept (cleanup needs approval).
**Not fixed (needs a decision):** rate limit can be bypassed by sending any `X-Forwarded-For` while `TRUSTED_PROXY_HOPS` is unset (confirmed locally: 429 → 422 with a fake header); fix = measure the proxy hops on staging and set `TRUSTED_PROXY_HOPS` in Amplify (changing the default in code would put every visitor behind one shared limit). Registered Laravel clients still cannot sign in to the portal until an administrator invites them (Supabase login, T06). Locally all visitors share one rate-limit key (`register:unknown`).

**Cleanup (user approved, 2026-12-21):** QA test rows 41, 42, 43 deleted (each guarded by id + username + email; no linked access or log rows). Dev DB back to 4 portal clients (35-38), 12 api_integrations.

## qa-tester findings F1–F6 fixed (2026-12-21, user: "ayusin mo lahat")
**Defaults taken (user did not choose):** password must not contain the name, the full email, or the email part before "@" (parts < 3 characters ignored) — same rule in browser, Next server and Laravel; error colours become tokens, red outline/background kept, error TEXT black (CLAUDE.md black/white font rule).
**Fixed:**
- F1: shared `passwordContainsPersonalInfo` (`src/lib/auth/password-rules.ts`) used by `register/page.tsx` and `api/auth/client-register/route.ts` (422 "Password must not contain your name or email."); Laravel `clientRegister` closure rule + `passwordContainsPersonalInfo` helper.
- F2: new `src/lib/read-json-body.ts` (`readJsonBody`, counts real bytes, stops past the cap); register route uses it (chunked 20 KB → 413).
- F3: name rule no longer needs a name (password not red when only Contact Person is empty).
- F4: leading zeros removed from the local phone number (0501234567 + +966 → +966501234567).
- F5: errors clear as the field is edited (`data-error-key` + form `onInput`; pickers clear on select); same Contact Person message in browser and server; `city: null` accepted.
- F6: tokens `--client-error`, `--client-error-soft` (`client-theme.css`); `auth-centered.css` uses them (asterisk, invalid outline/background, icon); `.auth-centered .field-error` black Times New Roman (login page does not use `.field-error`, unaffected).
**Tests:** Laravel `ExternalClientPortalAuthTest` 22 passed (158 assertions; new: password with name/email/local part → 422, short parts allowed); `tsc` 0; browser + server verification on localhost:3002 all PASS; `/login` and `/register`: no console/page errors, no failed requests (the "error" seen was the half-edited page when the previous session was cut off).
**Cleanup (user approved):** QA rows 44, 45 and verification rows 46–49 deleted (guarded; no linked rows). Dev DB: 4 portal clients (35–38), 12 api_integrations.

## QA retest + fixes N1–N3 and text colours (2026-12-21, user: fix all, delete test rows, no other Laravel change)
**Retest (qa-tester):** F1–F6 all fixed, no regressions; Laravel 22/22, tsc 0. New low items N1–N3; colours outside black/white on the client auth pages.
**Fixed (Next.js only; Laravel untouched this round):**
- N1 `api/auth/client-register/route.ts`: a body that is not a JSON object (null, array, string) is treated as empty → friendly message per field (no `"undefined"` key).
- N2 same file: password checks (confirmation, name/email) run on the raw input even when other fields fail (`passwordFieldErrors`; Zod skips object refinements while fields fail), so one response lists every problem.
- N3 `register/page.tsx`: picker search boxes stop the input event, so typing a search no longer clears the Country/Phone error (it clears when a value is chosen).
- Colours `auth-centered.css` (client sign-in pages only): required "*", help text, password checklist (pass shown by the filled check circle), picker text, login validation text and the post-registration message are black Times New Roman (`--client-text`); the "!" badge uses `--client-error`. Links stay the brand colour (site-wide).
- "Error on /login and /register": none found — both pages load with no console/page errors and no failed requests; login empty submit shows its messages.
**Verified (localhost:3002):** N1 → 422 friendly fields; N2 → contactPerson + password errors together; N3 → error stays while searching, clears after choosing; all text black; valid registration 201 → /login. **Cleanup (approved):** QA rows 50–52 and verification row 53 deleted; dev DB 4 clients (35–38), 12 api_integrations.

## Client login form validation (2026-12-21, user approved plan; branch `task/client-login-validation`)
**Fixed** (`src/components/LoginForm.tsx`, shared by `/login` and `/login-admin`):
- Empty fields: "Email is required." (admin: "Email or username is required.") / "Password is required."; badly formed email keeps "not valid".
- Length limits in the browser match the server: `LOGIN_EMAIL_MAX` 320, `LOGIN_PASSWORD_MAX` 1024 (new shared constants in `src/lib/auth/portal-username.ts`, also used by `api/auth/login/route.ts`; same values, no behaviour change).
- Network failure shows "Unable to log in. Please check your connection and try again." (no raw "Failed to fetch").
- Unblock request shows "sent" only when the server replies OK.
- Client "Invalid credentials" box names only what was typed ("email or password", or "username or password" with Laravel sign-in); admin wording unchanged.
- Focus moves to the first wrong field; inputs get `aria-invalid` / `aria-describedby`.
**Tests:** `tsc` 0. Browser checks on localhost:3002/login (Edge, Playwright) 13/13 PASS: empty, bad email, long email, long password, focus, aria, network down, invalid-credentials wording (mocked 401), no page errors. `next lint` not run: ESLint is not configured in the project (setup prompt).
**Open:** `/login-admin` not browser-tested (shares the same code); real wrong-password path tested with a mocked 401 only.

## One dev server per build folder (2026-12-22, user approved plan; branch `task/dev-server-lock`)
**Why:** two `npm run dev` servers sharing `frontend/.next-dev` caused "Cannot read properties of undefined (reading 'call')" on /login (happened twice on 2026-12-21/22).
**Changed:** `frontend/next.config.mjs` (dev only): `next dev` writes `<distDir>.lock` (e.g. `frontend/.next-dev.lock`) with its process id; a second `next dev` on the same folder stops with a clear message while that process runs; a stale lock (owner stopped/force-closed) is replaced; the lock is removed on normal exit. Root `.gitignore`: `frontend/.next*.lock`.
**Tests (separate folder `.next-locktest`, ports 3010/3011):** first server 200; second server refused with the message (exit 1), first still 200; after force-closing the first, a new server starts (200). Running 3002 server picked up the change (lock written, /login 200). Test folder, lock, and the test's `tsconfig.json` / `next-env.d.ts` edits removed.
**Known limit:** if Windows reuses a force-closed server's process id, the check can block wrongly; the message says to delete the lock file.

## Client register form validation (2026-12-22, user approved plan + option (a); branch `task/client-register-validation`)
**Decision:** Existing Client also gets a Confirm Password field (option a).
**Fixed** (`frontend/app/register/page.tsx` only):
- Network failures show friendly text (invitation check, New Client register, Existing Client Supabase sign-up); no raw "Failed to fetch".
- First wrong field is scrolled into view AND gets the cursor (picker without a text box: its button).
- `Field` adds `aria-invalid` / `aria-describedby` to its control; phone and password inputs too; Show/Hide and pop-up close buttons labelled.
- Password rules reuse shared `passwordRuleChecks` (`src/lib/auth/password-rules.ts`) plus the page's name/email rule (no duplicate code).
- Double-submit guard (`requestPending` ref, same as the login form).
- Invitation pop-up has its own error (`verifyError`), cleared on close; pop-up form `noValidate` so our message shows instead of the browser bubble.
- Confirm Password shown and checked on both tabs.
**Tests:** `tsc` 0. Browser checks on localhost:3002/register (user's server; every Laravel/Supabase call intercepted, nothing written) 28/28 PASS: empty form messages, cursor, aria, bad email/phone, mismatch, password with name, network down (3 paths), double click = 1 request, pop-up errors, Existing Client confirm password.
**Open:** Country picker button has no `aria-invalid` (custom picker; error text is inside the same label).

## Client forgot-password form validation (2026-12-22, user approved plan; branch `task/client-forgot-password-validation`)
**Fixed** (`frontend/app/forgot-password/page.tsx`):
- `noValidate`: our messages instead of the browser bubble.
- Field errors under the email box: "Email is required." / "Enter a valid email address." / "Email must be at most 255 characters." (server limit); red field, `aria-invalid` / `aria-describedby`, cursor back on the field; error updates as the user types.
- If sessionStorage is blocked, the page still goes to /reset-password (that page asks for the email).
- Envelope icon is the login page's SVG (no emoji).
**Reuse:** new `src/components/AuthFieldParts.tsx` (`FieldError`, `FieldMessage`, `EmailIcon`) moved out of `LoginForm.tsx`; both pages use it.
**Tests:** `tsc` 0. Browser checks on localhost:3002 (forgot-password API mocked, no email sent): forgot-password 15/15 PASS (empty, abc, too long, error clears, network down, 429, success -> /reset-password with email filled); login regression 13/13 PASS.
**Not tested:** blocked-storage path (code reviewed only).

## Client reset-password form validation + login tests (2026-12-22, user approved plan; branch `task/client-reset-password-validation`)
**Fixed** (`frontend/app/reset-password/page.tsx`):
- All four fields checked at once; errors under each field (red, `aria-invalid` / `aria-describedby`), cursor on the first wrong field, errors update while typing.
- Clear messages: "Email is required.", "Enter the verification code from the email.", "Enter a new password.", "Confirm your new password.", "The passwords do not match."; 255-character limit on all inputs.
- Server `fields` (email / token / password / password_confirmation) shown under the matching field (e.g. wrong code under the code); cleared when that field is edited.
- Shared envelope icon (`AuthFieldParts`), labelled Show/Hide button.
**Found while testing (fixed, needed for "works without storage"):** blocked sessionStorage crashed EVERY page ("Something went wrong") from `AdminAppShell.tsx` (root layout, welcome toast) and `LoginForm.tsx`. New shared `src/lib/safe-storage.ts` (`safeSessionStorage`) used by reset-password, forgot-password, LoginForm, AdminAppShell.
**Tests:** `tsc` 0. localhost:3002, mocked APIs (no password changed): reset-password 26/26 PASS (incl. storage blocked); forgot-password 15/15 PASS; blocked-storage probe /reset-password /login /forgot-password /register: 0 errors.
Client + administrator login (`/login`, `/login-admin`): 38/40 PASS — validation, trimmed/lowercased email, admin flag only on admin page, invalid credentials (+ attempts left), pending, suspended, deactivated, device limit, locked, 429, network down. The 2 FAILs are the REAL request with a made-up account: HTTP 503 "Unable to reach the login service" because the local Supabase stack (127.0.0.1:54321) is not running (Docker not started). Friendly message shown; no crash.
**Open:** re-run the real login test after `supabase start` (C:\aipt-local). Other unguarded sessionStorage writes remain in `register/page.tsx` (after a successful register), `change-password`, `forgot-password/verify-otp`, `join`, `overview`, `ClientShell` — not touched (outside this task).

## Safe sessionStorage everywhere (2026-12-22, user: "fix them as a separate task"; branch `task/safe-session-storage`)
**Changed:** every remaining raw sessionStorage call now uses `safeSessionStorage` (`src/lib/safe-storage.ts`): `register/page.tsx` (invitation restore, success messages), `change-password`, `forgot-password/verify-otp`, `join`, `overview`, `ClientShell.tsx` (access hint read during first render = dashboard crash, read-status warning). `supabase/browser.ts`: sessionStorage/localStorage `clear()` on an expired session wrapped in try. Already safe, untouched: `client-company-cache.ts`, `end-session.ts`.
**Tests:** `tsc` 0. Storage blocked (Edge, localhost:3002): 11 pages load with no errors (/login, /login-admin, /register, /register?invited=1, /forgot-password, /forgot-password/verify-otp, /reset-password, /join, /change-password, /client-dashboard, /overview); New Client registration (mocked 201) goes to /login with no error. Regression: register 28/28, forgot 15/15, reset 26/26, login 38/40 (2 = real request, local Supabase not running).
**Not tested:** signed-in /client-dashboard with storage blocked (needs a working login; local Supabase down) — unsigned visit redirects to /login without error.
**Open (needs decision):** localStorage is also unguarded in places: `LoginForm.tsx` device fingerprint (login cannot proceed when storage is blocked), `ClientShell.tsx` dashboard language, `supabase/browser.ts` fee-sync activity. The fingerprint fallback changes device-limit behaviour, so not changed without a decision.

## Safe localStorage + login when storage is blocked (2026-12-22, user chose option (a); branch `task/safe-local-storage`)
**Decision:** when the browser blocks storage, login is refused with a friendly message (no temporary device id), so the device limit keeps working.
**Changed:**
- `src/lib/safe-storage.ts`: one factory, `safeSessionStorage` + new `safeLocalStorage`.
- `LoginForm.tsx`: device id read/written with `safeLocalStorage` and read back; if it cannot be kept, "Your browser is blocking storage for this site. Allow cookies and site data for this site, then try again." and nothing is sent.
- `safeLocalStorage` in: `client-dashboard/page.tsx`, `fees/page.tsx` (sync mode), `login/waiting/page.tsx`, `AdminSidebar.tsx`, `ClientDashboardLanguageSelector.tsx`, `DeviceApprovalBanner.tsx`, `ClientShell.tsx`, `supabase/browser.ts` (fee-sync activity). No raw localStorage/sessionStorage left outside try blocks.
**Tests:** `tsc` 0. Normal browser: /login and /login-admin send a device id and the same one each time. localStorage blocked (alone or with sessionStorage): both login pages show the message, send no request, no errors. Both storages blocked: /login, /login-admin, /login/waiting, /register, /forgot-password, /reset-password, /join, /client-dashboard, /overview, /fees load with no errors. Regression: blocked-session 13/13, register 28/28, forgot 15/15, reset 26/26, login 38/40 (2 = real request, local Supabase not running).
**Open:** real login test once local Supabase runs (`supabase start` in C:\aipt-local); signed-in dashboards with storage blocked not tested (needs a working login).

## Change password (signed-in) + real login test (2026-12-22, user decisions 1a 2a 3a 4a; branch `task/client-change-password`)
**Decisions:** 1a after a change, sign out on every device and log in again; 2a a wrong current password is rate-limited only (not counted toward the login lockout); 3a Laravel-login clients are told to use Forgot password (no Laravel change-password API yet); 4a old `/forgot-password/verify-otp` redirects to `/reset-password`.
**Security fix:** `/change-password` (client account menu) changed the password with no current password and no server check.
**Changed:**
- New `POST/GET /api/auth/change-password`: signed-in user, own password only; same-site check; per-user strictLimiter; checks current password (throwaway sign-in, browser session untouched), shared password rules, new != current, confirmation; service-role update; returns the login page for the role. GET says `supabase` or `laravel` (aipt-laravel-session cookie).
- `app/change-password/page.tsx` rebuilt: Current / New / Confirm, all errors at once, server field errors under the field, aria + focus, 255 limits, friendly network error, double-submit guard; success -> `endBrowserSession('global', ...)` -> /login or /login-admin with "Password changed. Log in with your new password."; Laravel-login clients see a Forgot-password notice.
- `AuthFieldParts.tsx`: new shared `AuthField` + `AUTH_FIELD_MAX`; reset-password page uses it (same ids/markup).
- `forgot-password/verify-otp/page.tsx`: server redirect to /reset-password.
**Local stack:** Docker + Supabase started (`npx supabase@3.5.0 start -x imgproxy,logflare,vector,studio,postgres-meta,supavisor`; 3.7.0 left the edge runtime stopped).
**Tests (local, real accounts given by the user; passwords not stored anywhere):** real login 6/6 (client email -> /client-dashboard; client username -> "sign in with email"; administrator email and username -> /overview; each on the wrong portal refused). Change password real cycle, client 11/11 and administrator 11/11: wrong current -> 422 under the field; change -> signed out, right login page + message; other session's refresh token refused (global sign-out); new password logs in; password changed BACK to the original and logs in. After: both active, 0 failed attempts. Mocked page checks 22/22. Regression: reset 26/26, login 40/40 (real unknown-account requests now 401 as expected), forgot 15/15, register 28/28. `tsc` 0.
**Note:** logging in a second browser with the same device id replaces the first session (one account, one device), expected.

## Client profile form (Account settings) validation (2026-12-22, user decisions 1a 2a; branch `task/client-profile-validation`; Edge Function NOT deployed)
**Decisions:** 1a logo max 2 MB (was 500 MB); 2a clients see the company name read-only (administrators change it).
**Changed:**
- `app/account/page.tsx` (also `/client-dashboard/settings`): `noValidate`; all errors at once under each field (red, aria, focus); limits = server (name 2-120, company 2-255, address 3-2000); loading skeleton (`.skeleton`), Save off until loaded / without edit permission (+ view-only note); friendly load/save/network messages; notice clears on edit; signed-out users go to the right login page; client company read-only with "Managed by AIP&T" hint.
- `src/lib/logo-upload.ts`: 2 MB, one rule text, `LogoUploadError` for showable messages.
- `globals.css`: invalid field + field error/hint styles (tokens with fallbacks).
- Edge Function `backend/supabase/functions/account/index.ts`: one validation block with `fields` (422); clients cannot change company_name (server keeps the saved one, also when the API is called directly); `company_editable` in GET/PUT; 2 MB logo; raw DB/S3 errors logged, user gets a friendly message; S3 via shared lazy `getS3()` (`_shared/document-storage.ts`) — the module-level S3Client crashed EVERY request locally (`ERR_INVALID_ARG_TYPE`, same as statements before); missing storage -> logo link null / friendly 503 on upload, profile still loads and saves.
**Tests (local, real accounts; no logo uploaded because the local function writes to the real S3 bucket):** 25/25 PASS — server flags, real values load, read-only company + hint, limits, empty/short messages, aria + focus, 3 MB and GIF logos refused, server field error under field + clears, 500 and network-down friendly, real save + "Information updated." + notice clears, saved value stored, client API cannot change company, admin company editable + short refused. Profiles restored to the original values afterwards (client name briefly left as "Demo Client QA" by a test-token bug, restored via the API). 0 `ERR_INVALID_ARG_TYPE` after the change. `tsc` 0.
**Open / decisions:** deploy the `account` Edge Function to production (user step; needs AWS_S3_BUCKET and AWS_REGION secrets, already used by POA/statements). The local administrator profile has no company name, so the administrator cannot save Account settings until one is entered (company required for staff, existing rule) — keep required or make it optional for staff?

## Staff company name optional (2026-12-22, user: "make company name optional for staff"; same branch `task/client-profile-validation`; Edge Function NOT deployed)
**Changed:** `account` Edge Function + `app/account/page.tsx`: for staff (administrator / sub_administrator) the company name may be empty; when given it must be 2-255 characters. Label "Company (optional)" for staff. Empty is stored as '' (`profiles.company_name` is NOT NULL). Clients unchanged (read-only, kept by the server).
**Tests (local, real accounts):** 10/10 — label, administrator saves with empty company, one-letter company refused (page and API), API empty company 200, client still cannot change company; full profile suite 25/25 again. Both profiles back to original values. `tsc` 0.

## Client notifications (Client Updates) validation (2026-12-22, user approved plan; branch `task/client-notifications-validation`)
**Page:** `/client-dashboard/notifications` = `ClientUpdatesFeed` (filter bar on the loaded Laravel list; no submit form).
**Fixed:**
- Bug: every update said "Acknowledgement required"; now acknowledged ones say "Acknowledged" (the route already sent `acknowledged`). Style `.client-update-ack-done` (tokens).
- `ClientReference.tsx` shared loader (also requirements, trademarks): network failure -> "Unable to load. Please check your connection and try again." (no raw "Failed to fetch"); no session / 401 -> "Your session has ended. Please log in again." (exported `CLIENT_SESSION_ENDED`, `CLIENT_LOAD_FAILED`); the updates feed shows a Log in link for it.
- Search limited to 100 characters; "Read more" has `aria-controls` to its text.
**Tests (local, real client login; list simulated for cases):** 17/17 — real load (local Laravel has no updates: "No client updates are available yet."), network down + Retry, session ended + Log in link, count, pagination, Acknowledged / Acknowledgement required / no tag, aria-controls, search, no-match, clear, country and section filters, 100-character limit, no page errors. Requirements page still loads. `tsc` 0.
**Not in scope / open:** clients cannot acknowledge an update (no Laravel endpoint found) — separate feature. `/client-dashboard/projects` shows "Unable to load project data." locally: Edge Functions `projects`, `customer-service`, `timelines` create the S3 client at module load and crash without AWS settings (`ERR_INVALID_ARG_TYPE`), same fix as `account`/statements (shared lazy `getS3()`) — follow-up task.

## Edge Functions: lazy S3 client in projects, customer-service, timelines (2026-12-22, user: "fix them as a separate task"; branch `task/edge-lazy-s3`; NOT deployed)
**Cause:** each built `new S3Client(...)` at module load; without AWS settings (local) the worker crashed on EVERY request (`ERR_INVALID_ARG_TYPE … Received null`), e.g. client Projects "Unable to load project data.".
**Changed (3 files, same pattern as account/statements):** client from shared lazy `getS3()` (`_shared/document-storage.ts`), created only for uploads, signed links and deletes. Buckets unchanged (projects/timelines `AWS_S3_BUCKET`; customer-service keeps `CUSTOMER_SUPPORT_S3_BUCKET` or `aiptuploaddocument`). Region now always from `AWS_REGION` (customer-service had an `eu-north-1` fallback; production already sets `AWS_REGION` for POA/statements). Routes, auth, permissions, responses unchanged.
**Tests (local, real accounts):** all three load again (401 without token). Client `/client-dashboard/projects` and `/client-dashboard/customer-service`, admin `/projects` and `/customer-service`: no errors, no 5xx from these functions. Direct API as administrator: projects 200, customer-service 200, timelines for an unknown project 404 "Application not found." (was 503). 0 `ERR_INVALID_ARG_TYPE` after the change. Storage actions (uploads/links) not tested: no AWS settings locally; they now answer "Document storage is not configured…" instead of crashing.
**Deploy (user step):** projects, customer-service, timelines (and account from the profile task). Needs `AWS_REGION`, `AWS_S3_BUCKET` (and `CUSTOMER_SUPPORT_S3_BUCKET` if used) in the Edge Function secrets.

## Client projects (list, search, timeline) validation (2026-12-22, user approved plan; branch `task/client-projects-validation`; Edge Function NOT deployed)
**Fixed:**
- Edge Function `projects` (bug): search text went straight into the PostgREST `or()` filter; a comma or bracket ("Smith, John", "ACME (KSA)") broke the query and showed a raw "failed to parse logic tree" error (confirmed on the old code). Now `searchText()` turns , ( ) " \ into spaces, max 100. Client scoping was never affected (client_id filter is separate). Database errors (have a `code`) are logged; users get "Unable to load projects right now…" / "Unable to save the project right now…" (23505 -> "A project with these details already exists."). Validation messages unchanged.
- `app/client-dashboard/projects/page.tsx`: friendly network / session-ended messages (shared `CLIENT_LOAD_FAILED`, `CLIENT_SESSION_ENDED`) with Retry / Log in; page size change goes back to page 1 (bug: could show "No projects match"); a failed document download shows under the timeline instead of replacing it (bug); search `type=search`, 100 limit, aria labels for search and type; skeleton rows + `aria-busy` while loading.
**Tests (local, real client; list simulated, no test rows created — the local DB has no services/countries):** API 7/7 (tricky searches 200, invalid type 400 message kept); page 10/10. `tsc` 0.
**Note:** a 401 from an Edge Function signs the user out (existing `fetchSupabaseFunction` behaviour); the page then shows the session-ended message with Log in.
**Not in scope:** the staff add/edit form clients with manage rights see (`app/projects/page.tsx`, 1117 lines) — separate task if wanted.

## Client portal loading animations (2026-12-22, user approved plan "with recommendations"; branch `task/client-loading-animation` from `task/client-dashboard-fixes`)
**Decisions (user):** logo loader only on `/client-dashboard` (other client pages keep the skeleton/text); logo centred over the existing skeleton (rule 8 kept, no minimum display time); dots use existing tokens (`--client-on-primary`, `--client-primary-border`, `--client-primary-soft`), no new tokens; dots below the card label; Tutorial pill gets dots too; update bell excluded (no loading flag); only the 8-card home page. Branched from `task/client-dashboard-fixes` (not `main`): `main` does not have `ClientDashboardSkeleton` yet. Unrelated uncommitted backend changes stashed on `task/client-dashboard-fixes` as `stash@{0}` ("pre-loading-animation…").
**Changed:**
- New `public/images/aipt-loading-logo.png`: byte-identical copy of the provided logo (392 x 90).
- New `src/components/ClientLoaders.tsx` + `ClientLoaders.module.css` (scoped): `ClientLogoLoader` (same PNG 5x, each clipped to one circle with `clip-path: ellipse`, staggered bounce) and `ClientBoxLoader` (3 dots). Reduced motion = no animation.
- `ClientDashboardSkeleton.tsx`: logo overlay on `/client-dashboard` (error frame unchanged). `ClientShell.tsx`: "Checking client access..." replaced by the logo (text kept as screen-reader label) on `/client-dashboard` only; logic unchanged. `app/client-dashboard/page.tsx`: dots in each card while `!cardSettingsLoaded`, in the Tutorial pill while `!tutorialsLoaded`.
**Tests:** `tsc` 0; `npm run build` passed. Headless Chrome render (desktop 1280, tablet 820, mobile 390): logo at rest matches the original PNG 99.9% (no outline pixels differ, max 20/255 anti-aliasing); bounce frames clean; reduced motion = 0 animations. `eslint` cannot run (no `eslint.config.*` in repo, pre-existing). Not tested with a live client login.
**Open:** while loading, the disabled cards keep their existing aria-label "…: unavailable" (unchanged, out of scope).
**Follow-up fix (commit `c01b089`):** the logo did not show after login: the PNG was only requested when the skeleton appeared and arrived after it was gone (dev compile delayed it up to 2.8 s; the overlay was then a white box on the white panel). `ClientLoaders.tsx` now fetches the image when `/login` or `/client-dashboard*` opens (not admin pages); login code unchanged. **User confirmed 2026-12-22: logo shows after client login.**

## Dev: no year-long cache for built files in `next dev` (2026-12-22, user approved; branch `task/dev-cache-header` from `task/client-dashboard-fixes`, commit `9fb02ca`)
**Cause:** `next.config.mjs` sent `/_next/static/*` as `public, max-age=31536000, immutable` in dev too. Dev file names do not change between builds, so after a dev rebuild/restart the browser kept old code -> "Cannot read properties of undefined (reading 'call')" on `/login` and `/client-dashboard` (fresh browser was fine; the server log showed the failing browser never reached the server).
**Changed:** `config(phase)` drops that one rule for `PHASE_DEVELOPMENT_SERVER`. Production build/server headers unchanged (checked: still `immutable`); images and `nosniff` unchanged.
**Tests:** dev now serves chunks `no-store, must-revalidate`; user cleared the cache once ("Empty Cache and Hard Reload") and client login works. Do NOT use "Clear site data" (wipes the device id -> new-device approval).
**Note:** the same `next.config.mjs` edit is also uncommitted in the working tree on `task/client-loading-animation` (identical to `9fb02ca`, merges cleanly). Dev server was restarted with a clean `.next-dev` on port 3002.
**Open / next:** merge `task/client-loading-animation` and `task/dev-cache-header` when ready (nothing pushed); `git stash pop` on `task/client-dashboard-fixes` restores its unrelated backend changes (`stash@{0}`); ESLint has no `eslint.config.*` (pre-existing, `npx eslint` cannot run).

## Dev server lock clash (2026-12-22)
**Cause:** `npm run dev -- -p 3002` failed with "Another next dev is already using .next-dev (process 19712)": an earlier Claude session had left `next dev` running in the background (Git Bash), so the user's terminal could not start its own. No code bug.
**Fix:** stopped that background server (process tree 38388 -> 19712) and removed the stale `frontend/.next-dev.lock`. No code changed. **Rule:** Claude should not leave a background `next dev` running at the end of a session.

## L5a: Laravel client registration with administrator approval (2026-12-22, user approved "Option A, approve all recommendations"; Laravel branch `task/laravel-client-register`, AIPTConnect branch `task/l5a-registration-approval` from `task/client-loading-animation`)
**Decisions (user):** D1 Option A (AIPTConnect administrator sends the Supabase invite from "Approved Laravel registrations"; result reported to Laravel); D2 Laravel scope exception for the L5a files only; D3 approved `portal_clients.status = true`; D4 rejection reason emailed to applicant; D5 new permissions to SuperAdmin + admin (all 3), manager (list).
**Laravel:** `POST /api/external/client/register` now saves a PENDING `portal_client_registrations` row (no `portal_clients` row); 201 keeps `approval_status: pending` + adds `registration_status: "Pending Approval"` and `registration.reference` (REG-000123). Admin `/admin/client-portal/registrations` (Pending/Approved/Rejected tabs, search, filters, 25/page, details, approve in a locked transaction, reject with reason, menu badge + dashboard card). Audit table `portal_client_registration_events`. Signed integration endpoints `GET /client/registrations/approved` and `PUT /client/registrations/{id}/invitation`. 3 emails (admins with approve permission; applicant approve/reject). Migrations run on `aipt_testing` only.
**AIPTConnect:** Users -> Invitations shows "Approved Laravel registrations" (administrators only); Invite/Retry reuses `InviteUserModal` + the existing `invite-user` Edge Function and reports back to Laravel; list reconciles `accepted`/`sent` from `user_invitations`. No Supabase migration, no Edge Function change, login unchanged.
**Tests:** Laravel 40/40 (24 register + 16 approval); real `laravel-api.ts` vs temporary Laravel on `aipt_testing` 13/13 (fixtures removed); `tsc` 0; `npm run build` passed. Not tested: a real Supabase invitation (only production Supabase is available).
**Open / next:** approve push + staging deploy (Laravel migrations + `ClientPortalPermissionsSeeder` first); emails are English only; uncommitted unrelated `D:\AIPT\routes/api.php` lines (7 `/client/*` routes to missing methods) still left untouched and NOT committed.

## L5a follow-up: QA + client password reset via Supabase (2026-12-22)
**QA (qa-tester):** register, admin approve (saved in Laravel `portal_clients`), reject, permissions, Laravel Blade login and reset after approval all PASS; Supabase invite not testable locally (production only).
**Decision (user):** clients reset their password with Supabase. `/api/auth/forgot-password` + `/api/auth/reset-password` now use the Supabase Email OTP for client profiles while `CLIENT_LOGIN_AUTHORITY` is `supabase` (default); staff unchanged. A client reset never unlocks a locked account (only an administrator unlocks, CLAUDE.md); staff still unlock. Unknown emails: same answers as before (F1). Laravel reset path kept only for `CLIENT_LOGIN_AUTHORITY=laravel`. `tsc` 0; not tested live (would send a real email from production Supabase).
**Laravel:** admin hint now says "cannot sign in to AIPTConnect until it is accepted" (`3a757e5cd`); approval email sentence about "two business days" removed (`38681e375`).
**Open (user to decide):** staff login security issue found by QA in Laravel `CustomAuthController::customLogin` (literal password "password" opens a password change for any staff username); `RestrictAccess.php` still writes debug logs to a `.cursor` file; Laravel `/client/login|me|password/*` methods still missing (only uncommitted routes).
**Staff reset fix (2026-12-22, user: "Keep and commit"):** Laravel `CustomAuthController::customLogin` opens the password change only when the stored password really is the default "password"; typing "password" for any other account is a failed login (`202f8bcd4`). `PasswordResetSecurityTest` 5/5. Other login test files (StaffLogin*, Accounting) were started but stopped before finishing when the scope changed; not re-run.
**Scope rule (user, 2026-12-22):** in Laravel touch only registration and reset-password code; ask before anything else.
**Test DB (2026-12-22, user asked):** ran migration `2026_11_01_000001_add_must_change_password_to_users_table` (from Laravel commit `21fc900e9`, only on branches authedit/feeschedule/hrerror/hrmiddleware, NOT on `task/laravel-client-register`) on `aipt_testing` only, from a scratch copy; no Laravel file added. Staff login + reset tests with `CACHE_DRIVER=array`: 22/23. Open: `.env.testing` `CACHE_DRIVER=file` overrides phpunit's `array`, so login rate limits leak between tests and runs (run tests with `CACHE_DRIVER=array`); `StaffLoginRedirectTest::staff login does not follow client portal intended url` fails (customLogin uses `redirect()->intended()`, not `redirectAfterStaffLogin`), staff login code, out of scope.

## L5a: approve Laravel registrations from /users -> Need approval (2026-12-22, user approved plan + 8 conditions; NOT committed per user)
**Laravel (uncommitted):** signed `GET /client/registrations/pending`, `POST /client/registrations/{id}/approve`, `POST /client/registrations/{id}/reject` (same locked, idempotent `RegistrationApprovalService`; new `Support/RegistrationReviewer`). AIPTConnect administrator identity (Supabase id, name, email) stored in the approve/reject event metadata; `reviewed_by` stays null; Laravel admin pages show "Name (email) via AIPTConnect". Failure keeps the registration pending (409 business rule, 500 "still pending"). Laravel admin approve/reject unchanged.
**AIPTConnect (uncommitted):** `/users` Need approval shows "Client portal registrations waiting for approval" (View / Approve / Reject with reason); tab + stat counts include them; after Approve the existing invite window opens (invitation stays separate/retryable). Routes `/api/admin/laravel-registrations/pending`, `[id]/approve`, `[id]/reject`, administrator only (`approve_pending_user`), reviewer identity from the session.
**Tests:** Laravel 44/44 on `aipt_testing` (`CACHE_DRIVER=array`); real `laravel-api.ts` vs temporary Laravel on `aipt_testing` 11/11 with dedicated test registrations (removed); `tsc` 0. REG-000001..3 in the local dev DB untouched (all pending).
**Incidents:** my earlier background Accounting test run (`RefreshDatabase`) reset `aipt_testing` to the schema dump; restored the 2 L5a + 5 ClientPortal migrations there. `artisan serve` dies after XAMPP's 600 s limit and leaves an orphan `php -S` with stale env: local Laravel now runs as `php -S 127.0.0.1:8000` from `D:\AIPT\public` (started by this session).
**Follow-up (2026-12-22, user decisions: list stays on /users + counter card on /overview; add country filter; NOT committed):** section renamed "Pending Client Approvals" with columns Registration No. / Client-Company / Contact Person / Email / Country / Registration Date / Status / Action, search + country filter (Laravel pending endpoint `country` param + test), details show approval status and "Approve Registration / Reject Registration / Close"; invitation labels Not Started / Sent / Failed – Retry Available / Account Already Exists; `/overview` "Pending Client Approvals: N" card (`PendingApprovalsCard`, hidden for non-admins) links to `/users?tab=pending`. Laravel 44/44, `tsc` 0, logged-out API calls 401. Browser check + screenshot NOT done: Claude in Chrome not connected. Test data in local dev DB: REG-000004..6 (BROWSER TEST, pending); local Laravel on 8000 runs with MAIL_MAILER=log env (started by this session).

## External Data: "Client Portal Accounts – Pending Approval" source (2026-12-22, user approved plan, read-only option; branch `task/l5a-registration-approval`; NOT committed, same as the rest of L5a)
**Changed (AIPTConnect only, no Laravel/DB/Edge Function change):** `/admin/external-clients` has a new Data source "Client Portal Accounts – Pending Approval" (Registration No., Company, Contact Person, Email, Username, Phone, Country, City, Registration Date) with the page's existing search/sort/export/skeleton/Retry, plus an info note linking to `/users?tab=pending` for approve/reject. `/api/admin/external-clients?source=portal_registrations_pending` reads ALL pending registrations through the existing `laravelPendingRegistrations()` (100 per page, cap 50 pages = 5,000 rows); administrators only (`approve_pending_user`), sub-administrators get 403.
**Tests:** `tsc` 0; logged-out API 401; real `laravel-api.ts` vs local Laravel: 6 pending (REG-000001..6) in one page and across 3 pages of 2, no password field. Not tested in a browser with an admin session.

## Commits (2026-12-22, user: "commit it")
AIPTConnect `2bcb716` (L5a /users approvals + External Data pending source; `tsconfig.tsbuildinfo` left out). Laravel `a144e81b9` on `task/laravel-client-register`: L5a files + the 3 pending/approve/reject routes only; still uncommitted there by decision: `.env.testing`, `composer.lock`, `pm-lead.md`, the 7 unrelated `/client/*` route lines.

## Client Portal Accounts page (2026-12-22, user approved plan + Unlock; branch `task/client-portal-accounts`; NOT committed, waiting for user review)
**Decisions (user):** client accounts only (no Admin accounts tab; "Client accounts" = "All client accounts"); suspend/deactivate apply in AIPTConnect (Supabase) only, no Laravel change; Unlock reuses the existing unlock.
**Changed:** new `/admin/client-portal-accounts` (sidebar "Client Portal Accounts" under Users Registered; administrators only via the `/admin/*` middleware guard + existing administrator-only APIs). Same look as `/users` (shared global classes, small `client-portal-accounts.css`). Tabs with live counts: All client accounts, Need approval (client accounts + Laravel pending registrations via `PendingRegistrationsPanel`), Approved, Suspended, Active, Deactivated, Locked, Invitations (client invitations + `LaravelRegistrationsPanel`). Stat cards, search, sort, 25/50/100 paging, Excel/PDF export, skeleton rows, cached list (React Query) with 30 s background refresh, friendly errors + Retry, `?tab=` deep link. Actions: Review, View Devices, Laravel links, Approve, Reject*, Suspend*, Reactivate, Deactivate*, Activate, Unlock Account (*confirmation) — all `PUT /api/admin/users/[id]` (unlock = `{ unlock: true }`); invitations Resend/Revoke via existing routes. New shared `src/lib/admin-users.ts` (types, date format, API calls); `/users` now uses it (same behaviour/messages). No Laravel, database or Edge Function change.
**Tests:** `tsc` 0; `npm run build` passed; logged out: page 307 -> /login-admin, `/api/admin/users` GET/PUT (unlock) 401, invitation list 401, pending registrations 401; permission map: sub_administrator/client have no `use_admin_pages` / `approve_pending_user` / `invite_user`. No automated test suite exists in the repo. NOT tested in a browser with an administrator session (no browser tool connected).
**Open:** `/api/admin/users` returns all users in one response (shared with /users); server-side paging is a separate task. The sidebar shows all links to every staff role (existing behaviour); a sub-administrator clicking this link is redirected by the middleware.
**Invitation modal (same branch, 2026-12-22, user approved option A; NOT committed):** `InviteUserModal` (used by Client Portal Accounts -> Invitations / after Approve, and /users -> Invite User): "Client" select replaced by **Company**. From a Laravel registration: summary card (Registration No., Contact person, Email, Company) and the company linked automatically by exact name (read-only, "Change" to pick another); no match -> friendly note + searchable company picker (names only). Option A: never creates a company. Default editable message mentions the **AIAPAIT Client Portal**, the contact person and the company (1,000-character limit with counter, follows the chosen company until edited). Professional layout reuses `.invite-client-modal` styles + new tokens-only rules in `app/clients.css` (2-column on desktop, 1 column on phone). /users Invite User no longer pre-selects the first company (must choose). `contactPerson` passed from `LaravelRegistrationsPanel` and `PendingRegistrationsPanel`. No API, Edge Function, Laravel or database change. `tsc` 0, `npm run build` passed; not viewed in a browser with an admin session.
**Invitation company = registration company (same branch, 2026-12-22, user approved option B; NOT committed):** from a Laravel registration the modal shows Company read-only (no search/select) and sends no `client_id`. `POST /api/admin/laravel-registrations/[id]/invite` now resolves the company on the server from the Laravel company name (`resolveRegistrationCompany` in `src/lib/laravel-registrations.ts`): exact case-insensitive match (ilike with % _ \ escaped), else creates it once with the same minimal fields as the existing Invite Client flow (name, registration email, Active, next assigned_id, created_by) + an `audit_logs` "create" row; 23505 race -> looks again/retries. The Tenants `clients` Edge Function was NOT used: it requires phone/address/country/client type, which a registration does not have (client type would have to be invented); those fields stay empty for the Tenants page. An existing account for the email is checked first (`find_auth_user_id_by_email`) -> reported `account_exists`, no company created. Success message adds "Company added to Tenants." when created. /users Invite User keeps the company picker. Tests: temporary mocked vitest 5/5 (existing match, wildcard-safe, create once + audit + reuse, existing account, empty company name; file removed), `tsc` 0, `npm run build` passed. Not run against Supabase (only production is available).

## Invite error fix + local end-to-end test (2026-12-22, user: "1 yes, 2c, 3 yes", then approved the migration; NOT committed)
**Environment note:** `next dev` uses LOCAL Supabase (`frontend/.env.development.local`, written by `C:\aipt-local\bootstrap\switch-env.mjs`, -> `http://127.0.0.1:54321`, aipt-local Docker stack serving the repo's Edge Function source); `.env.local` (production) is used by `next build`/`start`. Local Edge Functions have no SES/APP_URL -> no invitation emails locally.
**Root causes found (backend-api + qa-tester agents):**
1. `invite-user` (create/resend/revoke) called `.catch()` on a Postgrest builder for the audit insert -> TypeError -> HTTP 500 without `error` AFTER the invitation was saved -> "Unable to send the invitation." Fixed: plain `await db.from("audit_logs").insert(...)` (3 places). Production needs `npx supabase functions deploy invite-user --project-ref davupzevvsngppcrynoj` (user step).
2. `handle_new_user_profile()` wrote NULL into `profiles.address` (NOT NULL DEFAULT '') when sign-up metadata had no address -> every invited user's accept failed ("Database error creating new user"). Fixed by new migration `backend/supabase/migrations/202612220001_profile_trigger_address_default.sql` (same body as 202611200010, inserts use `coalesce(address_val, '')`, empty never overwrites an existing address). Applied to LOCAL only (body verified identical to 202611200010 first; ran twice = idempotent). Production needs `supabase db push` (user step).
3. HIGH (qa-tester): company exact-name match used ilike where PostgREST treats `*` as a wildcard -> a company name like "**" could link to another tenant. Fixed: `findCompanyIdByName()` keeps only exact case-insensitive equal names.
**Also:** backend agent's 5xx "find the saved invitation" workaround removed after the Edge Function fix (would have caused needless Retry/second email in production); clearer invite errors kept (401 -> session expired, 4xx short upstream text, 5xx "invitation service failed (HTTP n)"). Existing-tenant warning (user decision 3): `GET /api/admin/laravel-registrations/[id]/invite` preview (company exists + number of accounts) -> invite window shows "Existing tenant: N users ..." or "New company: it will be added to Tenants".
**Local end-to-end test (REG-000006, email changed in local Laravel test data to eilerclavelbutadalminana+reg6@gmail.com incl. open_email):** approve PASS, preview PASS, invite PASS (company "BROWSER TEST error" created once, reused on 2nd run; audit row written), accept with a test token set on the open invitation (no email locally) PASS after the migration, profile active client of that company PASS, client login via /api/auth/login PASS, wrong password 401 PASS, Laravel REG-000006 invitation_status accepted PASS (1 accepted, 1 revoked, 0 open invitations). `tsc` 0, `npm run build` passed.
**QA (qa-tester) other results:** registration validation (duplicate/missing/bad formats) PASS; logged-out access to page + all approve/reject/invite/unlock/list endpoints 401 PASS. No new registration submitted (Laravel local MAIL_MAILER=smtp would email admins).
**Open (user decisions / follow-ups):** deploy invite-user + push migration to production; local SES/APP_URL if real emails from local are wanted; invite `accept` creates no `client_memberships` row (membership-based RLS/requireTenant won't see invited clients); raw DB error text in invite-user accept/create; login function reveals account status before password check; "locked" message suggests Forgot Password (does not unlock); locked administrator can still log in; `/api/invitation/accept` JSON.parse outside try; LARAVEL_API_PRIVATE_KEY was printed in a subagent's tool output this session (consider rotating). REG-000003 (user's real devcore registration, approved, invitation failed) can be retried from Invitations -> Approved Laravel registrations. Local test account: eilerclavelbutadalminana+reg6@gmail.com (client, BROWSER TEST error).

## Production deploy of the invite fixes (2026-12-23, user ran the CLI; Claude's session cannot log in to the Supabase CLI)
- User linked `backend` to `davupzevvsngppcrynoj`; `migration list --linked` showed only `202612220001` pending; user ran `db push` and `functions deploy invite-user`. Harmless check from Claude: deployed invite-user answers OPTIONS 200 and accept with a bad token -> 400 "Invalid invitation token." (with Authorization header).
- Found (existing production bug): the gateway runs invite-user with JWT verification (no `[functions.invite-user]` in config.toml -> default on); `/api/invitation/verify` and `/api/invitation/accept` send only `apikey` -> 401 "Missing authorization header" -> invited users could not open the link or set a password in production (local runtime does not enforce it, so local tests passed). Fix approved by user: `[functions.invite-user] verify_jwt = false` in `backend/supabase/config.toml` (like login / company-registration; admin actions are checked inside the function). **User step:** redeploy `invite-user` so the setting takes effect.
- Supabase CLI on this PC: the newest npx copy is blocked by Windows Application Control; use `%LOCALAPPDATA%\npm-cache\_npx\ca9de2245ed8379e\node_modules\@supabase\cli-windows-x64\bin\supabase.exe` (3.7.0).

## Invited clients approved on accept + QA end-to-end (2026-12-23, user: "fix problem 1 and stop the server")
- **QA (qa-tester, local):** register REG-000007 (+qa2) -> login refused before approval -> approve (idempotent, portal client 62) -> invite ("QA2 TEST COMPANY" once, retry revokes) -> accept (token reuse 410) -> login (wrong password, staff portal, admin pages refused; second device -> existing device approval) -> Laravel accepted: all PASS. Admin page data was PARTIAL (problem below, now fixed).
- **Fixed:** invite-user `accept` set only `status: active`; `approval_status` stayed 'pending' (trigger treats the sign-up as self-registered), so accepted invited clients showed under "Need approval" with Approve/Reject. Now sets `account_status: active`, `approval_status: approved`, `approved_at`, `approved_by = invitation.invited_by` (CLAUDE.md: administrator-invited users are pre-approved). Local test (+qa3): PASS. Local test accounts +reg6, +qa2 corrected in the local DB. Production read-only check: 0 accepted invitations, nothing to correct. **User step:** redeploy invite-user (also activates `verify_jwt = false`).
- **Stopped** Claude's leftover `php -S 127.0.0.1:8000` (PID 35080, started 2026-12-22 17:11 with MAIL_MAILER=log); it answered instead of the user's `artisan serve` (PID 20468), so the 3 QA Laravel emails went to `D:\AIPT\storage\logs\laravel-2026-12-23.log`, not SMTP. Port 8000 now served only by the user's server.
- **Open (QA, not changed):** `D:\AIPT\.env` `MAIL_FROM_NAME="${AIAPAIT}"` (undefined variable, literal sender name); applicant does not see the REG number after registering and the page says "account created"; `/api/invitation/accept` malformed body -> empty 500; resend revokes without an audit row; raw DB error text in invite-user (227/312/386) and `/api/admin/users` (53); pending applicant login says "incorrect" (no "waiting for approval"); registration asks for a username but client login is email-only; sub_administrator gets 403 on GET /api/admin/users (CLAUDE.md says read access); no `client_memberships` row on accept. QA test records: Laravel REG-000007 / portal client 62; local company 2d70d223… "QA2 TEST COMPANY"; local users +qa2, +qa3 (passwords in the scratchpad); +qa2 has an active test device (remove it under View Devices before a browser login).

## Approve & send access (2026-12-23, user approved plan; AIPTConnect branch `task/approve-send-access` from `task/client-portal-accounts` 4f354a1, Laravel `task/laravel-client-register`; NOT committed, NOT tested yet)
**Decision (user):** register -> admin approval -> ONE email (approval + login email + set-password link; never a password by email) -> set password -> login (email prefilled) -> client dashboard.
**Note:** the shell (Bash/PowerShell/cmd, also rg) failed with `EPERM uv_spawn` for this whole session part (after Windows Application Control blocked a Supabase CLI binary). The branch was created by writing `.git/refs/heads/task/approve-send-access` (= 4f354a1) and `.git/HEAD` directly (same as `git switch -c`). tsc, build, Laravel tests and the local end-to-end run are still TO DO once commands work.
**Laravel (registration code only):** `RegistrationApprovalService::approve(..., bool $notifyApplicant = true)` skips `ClientRegistrationApprovedNotification` when false and logs `applicant_emailed` in the approve event; `ExternalDataController::clientRegistrationApprove` reads optional `notify_applicant` (default true; Laravel admin page unchanged). New test `test_aiptconnect_approve_can_skip_the_laravel_approved_email`.
**AIPTConnect:**
- `laravelDecideRegistration` sends `notify_applicant: false` when asked. `registration-decision-route.ts`: approve with `{ send_access: true, max_devices, invitation_message }` (needs approve_pending_user + invite_user) = Laravel approve without its email, then the existing `inviteRegistration()`; answer `{ outcome, message, access: { sent, message | error } }`; an access failure keeps the approval (Retry in Invitations).
- Shared `parseInviteInput()` + `describeInviteOutcome()` (invite route + approve route, same wording: "Access email sent to …").
- New read-only `GET /api/admin/laravel-registrations/company-preview?name=` (invite_user) for the existing-tenant hint on PENDING registrations; `registrationInvitePreview` now uses the shared `companyPreview()`.
- `InviteUserModal` `approve` mode: "Approve & send access" (company read-only + tenant hint, max devices, AIAPAIT message "Your … account … has been approved"); Need approval -> Approve opens it (old confirm dialog removed; View/Reject unchanged).
- `invite-user` email for role client: subject "AIAPAIT Client Portal – Your account is approved"; login email (username), company, message, "SET YOUR PASSWORD" button, login page link, expiry, "we never send passwords by email". Administrator invitations unchanged. **User step:** redeploy invite-user.
- `/invite`: client wording "Activate your client portal account", "Login email (your username)", button "Set password & continue to login"; on success clients go to `/login?activated=1&email=…`. `LoginForm` (client portal): prefills that email, focuses password, shows "Your account is active. Log in with your email address and your new password." Administrators keep the old done screen.
**Tested (2026-12-23, after the shell came back):** `tsc` 0; `npm run build` passed; Laravel `ClientRegistrationApprovalTest` 21/21 (incl. the new test; run the file directly: `--filter` also loads the unrelated `Modules\TradeMarks\Tests\Unit\IdentityMaskerTest`, whose non-static data providers fail, pre-existing, not touched). Local end-to-end with pending REG-000004 (dummy @example.test email, so no real emails), 18/18 PASS: logged-out 401, sub-administrator 403 (approve + company preview), client 403; company preview "new"; invalid max devices 400 before anything is approved; Approve & send access -> approved (portal client 63) + access created (company added to Tenants; no SES locally); repeat -> already_approved, link re-sent (old one revoked); Laravel approve event `applicant_emailed: false` (no Laravel email); one company + one open client invitation; link valid; set password; `/login?activated=1&email=` 200; profile active + approved client of the company; client login 200; `/client-dashboard` 200; Laravel shows accepted. Local test password in the scratchpad (`reg4-password.txt`).
**Environment note:** after the restart Docker was down, then `supabase_edge_runtime_aipt-local` stayed Exited (137) -> `/functions/v1` 503 and login `profile_lookup_failed` 503 while the DB was down. Fixed by `docker start supabase_edge_runtime_aipt-local`.
**Commits:** Laravel `task/laravel-client-register` (notify_applicant). AIPTConnect `task/approve-send-access`. **User step:** redeploy `invite-user` to production (new client access email; also carries the earlier verify_jwt + approved-on-accept fixes if not yet deployed).
**Decision (user, 2026-12-23): stay local, no production.** Do NOT deploy `invite-user` or touch production Supabase for now; all testing on local Laravel (127.0.0.1:8000) and local Supabase (127.0.0.1:54321, `.env.development.local`). Pending for later (only when the user asks): redeploy `invite-user` (verify_jwt=false, approved-on-accept, client access email). Note: `.env.local` still points `next build`/`start` to production Supabase.
**Browser test (2026-12-23, Playwright + installed Chrome, localhost:3000 with local Laravel + local Supabase):** register via `/register` (+qa5, "QA5 BROWSER COMPANY") -> REG-000008 created (real Laravel "new registration" email to the administrators, as approved for QA); `/admin/client-portal-accounts?tab=pending` lists it; Approve opens "Approve & send access" (company, contact, max devices, AIAPAIT message) -> approved (portal client 64, company created) but the access send failed once with HTTP 503: the LOCAL edge runtime crashed while recycling a worker ("event loop error: Uncaught null", "Deno.core.runMicrotasks() is not supported", deno std 0.177.1 node shim) - local runtime issue, not our code; approval kept, Laravel "failed", Retry succeeded at once. Then `/invite` "Activate your client portal account" (login email + company) -> set password -> `/login?activated=1` (email prefilled, "Your account is active") -> login -> `/client-dashboard` ("Welcome, QA Five Tester"); admin Approved tab shows the client Approved + Active. Screenshots: scratchpad `browser-e2e/`. Not captured: the register success screen (screenshot taken while "Creating account..."). Minor (existing): the `/invite` "Show" password button is unstyled.
**Invite page Show button (2026-12-23, user approved):** `/invite` password used undefined classes `.password-field`/`.pw-toggle` (plain grey "Show" button). Now the shared `AuthField` (`.field` + `LockIcon` + `.eye` button with `EyeIcon`), same as the login page; no new CSS (not inside `.form-group`, whose input-border rule drew a box inside the field). New shared `LockIcon`/`EyeIcon` in `AuthFieldParts.tsx`; `LoginForm` uses them instead of its own SVG copies (looks the same). Browser check: eye 30x30, toggles to text, label "Hide password"; `/login` unchanged. `tsc` 0. Not changed: reset/change-password/register still show "Show/Hide" text in `.eye` (outside this request).
**Reset password + register eye buttons (2026-12-23, user request):** the `.eye` button showed the words "Show/Hide"; now the shared `EyeIcon` (same as login and /invite). Browser check on both pages: eye 30x30 inside the field, toggles to text, label "Hide password", icon only. `tsc` 0. Not changed: `/change-password` still shows "Show/Hide" text (not requested).
**Change password eye button (2026-12-23, user request):** `/change-password` now uses the shared `EyeIcon` too (label "Show/Hide passwords", toggles all password fields as before). Browser check as the signed-in local test client (+qa5; without a session the page correctly redirects to /login): eye 30x30, toggles to text, label "Hide passwords", icon only. `tsc` 0. All five password pages (login, /invite, reset, register, change-password) now share the same eye icon.

## Client username login + invitation email via SMTP (2026-12-23, user approved; branch `task/client-username-login-and-invite-email` from `task/approve-send-access`)
**Decisions (user, 2026-12-23):** clients log in with email OR username, local and online (replaces the 2026-12-21 "email only" decision). The current Laravel no longer shares client usernames (`portal_clients` source removed), so usernames are stored in Supabase ("Store in Supabase" option). Invitation emails use the SES SMTP credentials. Test address egypt@aiptlaw.com. Production APP_URL = `https://clientportals.aiapait.com`. Laravel not touched.
**Why invitation emails did not arrive:** invite-user used only the SES API (IAM keys + `SES_FROM_EMAIL` + `APP_URL`); none were set in the local runtime, and the error was swallowed (`catch {}` -> `email_delivered:false`). The SES SMTP user/password cannot be used with the SES API.
**Changed:**
- `backend/supabase/functions/_shared/smtp-email.ts` (new): minimal SMTP client, implicit TLS on 465 (587/25 map to 465: hosted Edge Functions block them). Env: `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_ADMIN_EMAIL` (sender), `SMTP_SENDER_NAME`. Credentials never in errors/logs.
- `invite-user`: SMTP when configured, else SES API; send failures logged (`invite_email_failed`, message only); `username` on create (client only, 3–64 lowercase; a repeat without one keeps the email's earlier username), resend copies it, accept puts it on the profile only if no other account has it (race -> account kept without username). Client email shows "Username" when known.
- Migration `202612230001_client_login_username.sql`: drops `profiles_username_staff_only`; adds `user_invitations.username` + format check. Idempotent.
- Login: `resolveLoginAuthority` resolves a client username from `profiles.username` (any case); unknown or staff usernames on /login -> generic 401 (`username_not_supported` 400 removed). `/login-admin` unchanged. Laravel username-conflict check removed from the login route and `/api/admin/users/[id]` (its Laravel source no longer exists, so saving a staff username answered 503); uniqueness = `profiles_username_key` across all roles.
- "Approve & send access" reads the pending registration's username from Laravel (search by reference, match id) -> invitation. `InviteUserModal` sends the reference.
- `users` function + `/users`: administrators can set/clear a username for clients too.
- `LoginForm` client page: "Email or username"; `/invite` label "Login email"; `/register` username must be 3–64 letters/numbers/-/_.
**Local setup:** `backend/supabase/functions/.env` (git-ignored) with the SMTP values copied from `backend/.env` (port 465) + `APP_URL=http://localhost:3000`. Local stack restarted with the CLI; `C:\aipt-local\supabase\.temp\postgres-version` = `17.12.0.006` pins the existing Postgres image (CLI 3.7 otherwise downloads 17.12.0.009, very slow here).
**Tests (local):** `tsc` 0; `client-permissions-regression` PASS; migration applied twice (idempotent), 10 profiles intact; API e2e 17/17 (scratchpad `username-e2e.ts`): the user's failing invitation for egypt@aiptlaw.com (company aiptlaw) resent -> `email_delivered:true` via SMTP (link left untouched for the user), invitation username saved + DB format check, accept copies username, login by USERNAME (any case) and email 200 with `sign_in_email`, no password/hash in responses, wrong password / unknown username / staff username on /login / client username on /login-admin -> generic 401, admin sets client username 200, duplicate of a staff username 409, new username works and old one 401, admin clears it 200. /login shows "Email or username". No `invite_email_failed` in edge logs. Not run: lock-after-5 (unchanged Edge Function path), full browser Approve flow (local Laravel was not running).
**Local test data:** client `qa-username-386f35@example.test` (local only).
**User steps for online:** 1) `supabase db push` (migration 202612230001). 2) `supabase secrets set --project-ref davupzevvsngppcrynoj SMTP_HOST=… SMTP_PORT=465 SMTP_USER=… SMTP_PASS=… SMTP_ADMIN_EMAIL=… SMTP_SENDER_NAME=AIAPAIT APP_URL=https://clientportals.aiapait.com`. 3) Redeploy `invite-user` and `users`. 4) Merge the branch so Amplify deploys. 5) Rotate the SES SMTP password (it was pasted in chat).
**Open:** existing clients have no username until an administrator sets one on /users (or they are re-invited from a registration); Laravel registration does not check usernames against staff usernames (a clash just means email-only login).
**QA review (qa-tester, read-only) -> fixed:** invite-user `create` no longer stores/emails a username another account already has; refused /login attempts wait 250–550 ms so response time does not reveal which usernames exist; SMTP connection closes itself after 14 s if the server stops answering (+ streaming UTF-8 decode); leftover `{( … )}` wrapper removed on /users. `tsc` 0 after the fixes (e2e not re-run: its resend step would email egypt@aiptlaw.com again and invalidate the link the user received). Not changed (QA note): in `CLIENT_LOGIN_AUTHORITY=laravel` mode a staff username equal to a Laravel client username refuses that client's username login (default Supabase mode unaffected).
**Production deploy (2026-12-23, user: "deploy to production"):** branch pushed to origin. Not done by Claude (no Supabase CLI login in this session, no `gh`, never push to main): `db push`, `secrets set` (file prepared in the session scratchpad: `prod-smtp-secrets.env`, git-ignored location, values copied from `backend/.env` without printing), `functions deploy invite-user users`, PR + merge to main (Amplify). SES sandbox status not checked (AWS connector needs re-login): if SES is in sandbox, emails to unverified client addresses are rejected.

## Register wait + invitation full name + client login email (2026-12-23, user approved)
**Register "temporarily unavailable" (but saved):** Laravel emails the 2 administrators over SES SMTP before answering (~10 s measured); the 15 s limit sometimes ran out, so the page said "temporarily unavailable" while Laravel had saved the registration (REG-000011 `lyster123`). Fix (user chose "longer wait" + a notice): the register call waits up to 25 s (inside the ~30 s Amplify request limit; other Laravel calls keep 15 s); after 15 s the page shows a "Still saving your registration" window (existing `.company-verify-modal` style). qa-tester browser check 18/18 (slow success, slow 503, fast success; 1280 + 375 px; Times New Roman). Committed `864716b`. QA design note (existing style, not changed): the modal label is teal on the lavender client page.
**Invitation full name (decision: new column approved):** migration `202612230002_invitation_full_name.sql` adds `user_invitations.full_name` (≤255). "Approve & send access"/Retry pass the registration contact person; resend keeps it; `verify` returns it; `/invite` prefills "Full name" (still editable).
**Client login email (decision: every login):** the `login` function emails CLIENTS after each successful login (date/time Saudi Arabia time, device, IP, "if this was not you, change your password" link). Sent after the response (`EdgeRuntime.waitUntil`), failures only logged; staff not emailed. Shared `_shared/send-email.ts` (SMTP, else SES API). The login route now forwards the browser user agent (device names were the server's before).
**Tests (local):** migration twice (idempotent); `tsc` 0; 5/5: full_name saved + length check + returned by verify; client login 200 with the email sent 2.2 s later in the background (`login_notification_email_sent`, to the user's +qa5 Gmail); device recorded as "Windows 10/11 Chrome 131". Not tested live: login email after device approval (`/login/waiting` path does not send it).
**Local env note:** the local edge runtime had exited (255) and Kong gave empty replies; fixed with `docker start supabase_edge_runtime_aipt-local` + `docker restart supabase_kong_aipt-local`.
**Online (user steps, in addition to the earlier list):** `db push` also applies `202612230002`; redeploy `login` as well as `invite-user` and `users`.
**Pre-production QA (qa-tester, local, 2026-12-23): all 5 email flows PASS.** 1) Register (real, 201 in 5.9 s; intercepted 17 s case shows "Still saving" at 16 s) REG-000014. 2) Approve & send access: approved, invitation with username `qa6user545890` + full_name "QA Six Tester", `email_delivered:true`, no `invite_email_failed`. 3) /invite prefilled full name, set password -> /login?activated=1. 4) Login by username and email -> dashboard, `login_notification_email_sent` ~2.7 s later; wrong password / unknown username generic 401. 5) Forgot password: 6-digit code in Mailpit (local Supabase Auth), wrong code refused, reset OK, old password refused, unknown email same answer and no mail (forgot page is email only). `tsc` 0, Times New Roman. Wording fix after QA: /invite subtitle mentions username. Test data (local): REG-000014 / company "QA6 EMAIL COMPANY 545890" / client +qa6 (password in the session scratchpad `qa6/FINAL-qa6-password.txt`). QA tip: in this environment `docker logs --tail` above ~180 lines returns nothing; use `docker logs -t --tail 120`.
**Reset code not in the inbox (user report, /reset-password, 2026-12-23):** not a code bug. The code for patent@aiptlaw.com was sent, but local Supabase Auth delivered all auth emails to the local Mailpit (http://localhost:54324). Decision (user): local reset codes go to real email. Changed LOCAL config only (not in the repo): `C:\aipt-local\supabase\config.jsonc` `auth.email.smtp` -> SES SMTP via `env(AUTH_SMTP_*)` from `C:\aipt-local\supabase\.env` (copied from `backend/.env`, not printed), `auth.rate_limit.email_sent` 2 -> 30 (local testing); backup `config.jsonc.bak-before-smtp`; stack restarted (data kept). Test: forgot-password for +qa6 -> 200 in 2.2 s, GoTrue `/otp` 200 with no SMTP error, nothing in Mailpit. **Production check (user):** Supabase dashboard -> Authentication -> SMTP Settings must use the SES SMTP too, and the email rate limit must allow enough resets (Supabase's built-in mailer only sends to team members, 2/hour).

## Live QA of clientportals.aiapait.com (2026-12-23, qa-tester x2, user approved full flow with test inbox egypt@aiptlaw.com)
**Result: production is behind the code; auth flows partly broken online.** Confirmed by Claude with direct requests:
1. **Register broken (critical):** `/api/auth/client-register` -> 503 `laravel_unavailable` in 0.7 s. Production Laravel (aipterp.com) has no `/api/external/client/*` or `/registrations/*` routes (GET -> 404 "route could not be found"; a POST-only route would give 405). Laravel branch `task/laravel-client-register` is not deployed. Test registration saved nothing (no REG id).
2. **Username login broken (high):** `/api/auth/login` with a username -> 503 "Unable to reach the login service". Production `profiles.username` does not exist (`42703`): migrations `202612200001`, `202612200002`, `202612230001` (and likely `202612230002`) not pushed. Email login works (generic 401 for wrong password).
3. **Invitation links broken (high):** `/api/invitation/verify` -> 401 `UNAUTHORIZED_NO_AUTH_HEADER` from the `invite-user` gateway: the deployed function still has verify_jwt on / old version (repo config.toml has `verify_jwt = false`). Route also passes the raw upstream JSON to the browser.
4. **Admin "Request failed." on /admin/client-portal-accounts:** cause not captured yet (needs an administrator session; QA_ADMIN_* env vars did not reach the session; a visible Chrome sign-in was offered). Most likely tied to 1 (Laravel registration routes 404).
5. Smaller: /login, /login-admin, /register, /forgot-password lack X-Frame-Options/Referrer-Policy (middleware matcher skips them), no HSTS anywhere; /login-admin uses lavender instead of admin #17a2b8; login modal says "email or password" (username allowed); /invite "invalid or expired" state has no "Return to login".
PASS: page loads (desktop + phone), all form validation, forgot-password generic answer, /reset-password without token, /invite without token, anonymous guards (307 to login, APIs 401 JSON, no stack traces).
**Next (user):** run the pending online steps (`supabase db push`, `functions deploy invite-user users login`, secrets), deploy the Laravel client routes to aipterp.com, then re-run the full live flow (register -> approve -> activate -> login -> forgot/reset). Reports + screenshots: session scratchpad `live-qa/`, `live-qa-register/`, `live-qa-admin/`.

## External Data: Client Portal Accounts fetch fix (2026-12-23, user approved Next.js-only; branch `task/external-data-portal-accounts`)
**Cause:** `/admin/external-clients` -> "Client Portal Accounts" asked Laravel `GET /api/external/data?source=portal_clients`; the current Laravel (`D:\AIPT`) has no such source (400 "Invalid source. Valid values: ..." shown raw). **Decision (user): Next.js only, Laravel not touched.**
**Changed:** `frontend/app/api/admin/external-clients/route.ts`: for `portal_clients`, if Laravel's `/sources` lists it (or later does) Laravel is used as before; otherwise (or when Laravel is unreachable) the AIPTConnect client accounts are returned: `profiles` role `client`, status not `deleted`, company (linked client, else profile), username, full name as contact person, status, last login, created + login email from Auth (service role, after the role guard; paged 1000), `origin: 'aiptconnect'`. Country and Department Access = "—" (not stored). Laravel "Invalid source" for any source -> friendly 404 "This data section is not available from the connected Laravel system." `page.tsx`: keeps the origin and shows a one-line info note. Permissions unchanged (`view_all_clients` for this source; others administrator only). No database or Laravel changes.
**Tests (local):** `tsc` 0. Route check 12/12 (scratchpad `portal-accounts-check.cjs`, temp administrator + sub_administrator, deleted after): no session 401; administrator 200 (~420 ms, 11 rows = 11 non-deleted client profiles, every row has an email, only the 10 table fields, no password/hash/token text, no staff rows); unknown source friendly 404; `countries` still 200; sub_administrator 200 on this source and 403 on `countries` (unchanged).
**Known:** the email lookup reads Auth users page by page (stops once every client is found); fine now, revisit near the 100k-user target (e.g. a SECURITY DEFINER lookup by ids, needs a migration + approval).

## REG: Client registration without password (2026-12-24, user approved Option B; branch `task/reg-register-no-password` in both repos)
**Decision (user):** neither register tab asks for a password; New Client AND Existing Client need administrator approval; the client creates the password only on `/invite` (set-password invitation sent by the administrator after approval); password recovery is blocked until that first password exists. Details, file list and test results: `docs/tasks/REG-register-no-password.md`.
**Done (code, not committed):** register page + `client-register` without password; new `POST /api/auth/existing-client-register` (passwordless pending account, claim checked and consumed by the trigger); `invite-user` sets the first password of an approved passwordless client of the same company (no duplicate account, single-use claim), shared password rules on the server; Users page "Password not set" + "Send set-password invitation"; forgot/reset refuse passwordless accounts; `/invite` shared rules + matching Confirm field; Laravel stores an unusable random hash.
**Migrations prepared, NOT applied anywhere:** `202612240001_existing_client_registration_pending.sql` (trigger: existing-company profile `pending` instead of `active`), `202612240002_auth_user_has_password.sql` (2 service-role-only functions). Production and the "do NOT write" staging untouched.
**Tests:** Laravel 44/44 (359 assertions); `tsc` 0; password-rule parity 87/87 (Node); Edge Function syntax OK. ESLint not configured in the repo; Vitest broken (`@vitest/runner` missing). End-to-end flows waiting for the user's OK to apply the migrations to the local stack `aipt-local`.
**Open questions:** apply to local stack? Users approval email wording ("Login to Your Account") for passwordless Existing Clients — change or keep?
**REG local test (2026-12-24): BLOCKED.** User authorized local-only apply + tests. `aipt-local` verified local, but its Postgres is hung (`select 1` times out; `walwriter` in disk-wait state `D`; checkpoint from 14:02 UTC never completed). Stopped as instructed: migrations NOT applied, no live database used. Also done: `users` approve skips the "Login to Your Account" email for accounts without a password (user decision). Next: user OK to restart the local stack, then apply + run the full test list.
**REG local restart (2026-12-24, user approved DB container only): FAILED, stopped.** `docker restart supabase_db_aipt-local` timed out after 150 s; afterwards `docker ps` still shows "Up 4 hours (healthy)" (restart never happened), `docker inspect` on the container hangs, `select 1` times out (20 s). Kong `/rest/v1/` answers 200. No other recovery tried (needs user approval, e.g. Docker Desktop restart). Migrations NOT applied; no tests run; no volumes touched.
- REG 2026-12-25 06:23 UTC: after the reported Docker Desktop restart, the local DB is still stuck: Docker Desktop processes and all aipt-local containers still date from 2026-12-24 11:56-11:57 UTC (no restart took place), `select 1` times out (25 s), `docker inspect supabase_db_aipt-local` hangs. Stopped again; migrations not applied, no E2E tests run.
- REG 2026-12-25 09:48 UTC: user approved `wsl --shutdown`; it hung for 13+ min (vmmemWSL still present at 0 MB, Docker Desktop not restarted, DB still unreachable). Stopped; no other recovery tried. Next: user restarts Windows (or decides otherwise), then apply the 2 migrations + run tests.
**REG local test (2026-12-25): PASSED 48/48 on aipt-local** after a Windows restart cleared the stuck local DB (no data removed). Both migrations applied locally only. Fix found by testing (user chose "Flag + app gate"): Supabase Auth stores a random hash for accounts created without a password, so Existing Client accounts are marked `app_metadata.password_setup_required = true`; migration 202612240002 revised (re-applied locally); `invite-user` accept clears it; `login` Edge Function, middleware, `requireRole` and role-routing refuse the account until `/invite` (new `frontend/src/lib/auth/password-setup.ts`). Laravel 44 passed; tsc 0 errors. Details + residual risk: `docs/tasks/REG-register-no-password.md`. Next: user review, then commit on `task/reg-register-no-password` (both repos) and a staging plan. Open: Supabase Auth magic link / Auth hook decision before production.
- REG 2026-12-25: magic-link gap → Custom Access Token hook (user approved; Send Email hook not used because it would take over all Auth emails). Migration `202612250001_password_setup_access_token_hook.sql` applied to aipt-local + SQL-tested; local config enabled, needs `supabase stop/start` of aipt-local to load (asked). Supabase branch commands written in the task doc (nothing run). Not committed.
- REG 2026-12-25: token hook live on aipt-local after `supabase stop/start` (data kept) → **53/53 passed** (48 + 5 hook tests). Next: user runs the Supabase branch steps in the task doc; hook must be enabled in the branch/production dashboard. Not committed (user).
- REG 2026-12-25: visual check done (screenshots C:\aipt-local\shots\reg\): register/invite/users OK. Found pre-existing CSS issue: `.users-table { overflow: hidden }` clips the Manage menu near the table bottom (decision needed). Branch: waiting for the user (with/without data, who runs it).
- REG 2026-12-25: Users Manage menu clipping fixed (CSS, user decision). Branch: user creates it `--with-data` and runs `C:\aipt-local\bootstrap\apply-reg-branch.sh`; then Edge Functions deploy + hook enable; then I test. Not committed.
- REG 2026-12-25: branch test tooling ready (reg-branch.env.example, start-branch-next.sh, reg-tests/reg-e2e.mjs with REG_TARGET=branch); local rerun 53/53. Waiting for the user to create the branch.
- REG 2026-12-25 09:29 UTC: preview branch `reg-test` created (ref `vxjcdcmpngoibspawzaq`, parent production `davupzevvsngppcrynoj`, with data, micro, ap-southeast-2, not persistent; billed hourly until deleted). CLI token in C:\aipt-local\secrets (pasted in chat → user to revoke after testing). Waiting for the branch to become ready.
- REG 2026-12-25 branch test: REG parts pass on the branch; full flow blocked because PRODUCTION lacks earlier repo migrations (202612120001, 202612200001/0002, 202612220001, 202612230001/0002). Decision needed. Branch reg-test still running (billed).
- REG 2026-12-25 branch rerun after the 5 prerequisite migrations: 52/53 (E37 = branch SMTP cannot send; passes locally). Temporary :3100 stopped. Branch reg-test still running (billed) → delete after user OK. Revoke the CLI token (pasted in chat).
- REG 2026-12-25: preview branch reg-test DELETED (user OK); branch list now shows only `main` (branching was enabled on the project by the first branch). reg-branch.env removed. Still to do by user: revoke the CLI access token (pasted in chat) and delete C:\aipt-local\secrets\supabase-access-token.txt. Next: production rollout plan approval (order in task doc). Not committed.
- REG 2026-12-25: production runbook written in the task doc (steps 0–8, verify + rollback each). Blocked on: commit/PR (user said no commit), Laravel deploy owner, maintenance window, explicit go per step. Nothing run on production.
- REG 2026-12-25 review: public Supabase sign-up could skip /invite → sign-ups OFF (local now; production runbook step 5, required). Trigger-side check impossible (Auth writes app_metadata after insert) → removed. Local 55/55. Not committed.
- REG 2026-12-25: review complete (users approve: no Login email if password lookup fails). Local 55/55. Remaining steps all need the user: commit/PR, production runbook, the 5 missing production migrations, revoke the pasted CLI token.
- REG 2026-12-25 runbook step 0 (read-only): prod backups daily ≈19:18 UTC, latest 2026-12-24 19:18 (≈15 h old), PITR off → roll out right after the next daily backup or take a manual dump first. Nothing changed.
- REG 2026-12-25: draft commit messages + PR texts written in the task doc (not committed). REG branch is stacked on task/external-data-portal-accounts (8 commits ahead of main).
- REG 2026-12-25: aipt-local test data deactivated (not deleted): 25 test accounts → deactivated (41 total, all inactive now), 10 open test invitations revoked, 16 test companies → Inactive; 13 non-test companies untouched. Laravel local test registrations REG-000017..24 left as they are.
- REG 2026-12-25 production prerequisites audit (read-only) written in the task doc: 5 missing migrations are Supabase (not Laravel); Laravel REG adds no migration but needs L5a (only on origin/task/laravel-client-register; prod NOT VERIFIED); CLIENT_LOGIN_AUTHORITY must stay supabase; sign-ups off must go together with the frontend. Awaiting approval for next phase.
- REG 2026-12-25 10:36–10:40 UTC live production verification (read-only): Supabase prod lacks 5 prerequisite + 3 REG migrations and the address fix (live trigger = 202611200010); history ends 202611200006; hook off; sign-ups on; login/invite-user/users = pre-REG (2026-11-20; invite-user verify_jwt=true vs repo false). Laravel aipterp.com: integration OK, L5a routes absent (404). Amplify: BLOCKED (AWS connector sign-in needed; no local AWS credentials). Nothing changed. Awaiting approval.
- REG 2026-12-25 remediation planning (no production query, no change): master plan appended to D:\AIPT\pm-lead.md (12 sections). New: address bug reproduced locally (rolled back); invite-user verify_jwt=true in prod blocks the app routes (recommend false); 2026-12-23 recorded prod deploy not present in prod (discrepancy); L5a branch carries .env.testing/composer.lock changes. Verdict: NOT READY. Awaiting approvals.
- REG 2026-12-25: urgent production hotfix plan (invitations broken: address bug + invite-user JWT) appended to D:\AIPT\pm-lead.md — Option A minimal (202612220001 only + JWT toggle off on v33) or B (history repair + 6 prerequisites from origin/main + functions). Correction: all 6 prerequisites ARE on origin/main (local main is 7 behind). Never `db push` to prod before history repair. Nothing run.
- REG 2026-12-25 hotfix Option A pre-check (read-only): prod invite-user v33 has no 500-after-save bug, reads only existing columns, accept sets status active (approval_status left pending = cosmetic). Option A sufficient. Awaiting approval for H0–H3.
- REG hotfix H0 2026-12-25 11:51 UTC (read-only): backup 2026-12-24 19:18 UTC COMPLETED (PITR off); live trigger definition + function versions saved in C:\aipt-local\backup\reg-hotfix\. H1 awaits approval.

## L5a end-to-end client flow (2026-12-25, user: "approved with defaults"; branch `task/l5a-client-flow-e2e` in both repos)
- Audit (pm-lead): all 5 steps (register → approve → invite → login email → reset email) work on aipt-local; live fails because production lacks Laravel L5a, 8 migrations, REG and the current `login`/`invite-user`/`users` functions.
- REG work committed first: AIPTConnect `dffd33e`, Laravel `ec38dc5d0`. `D:\AIPT\pm-lead.md` (loading-animation task) left untracked on purpose.
- Decisions (defaults): keep D1=A (an AIPTConnect admin sends the invite; no Laravel change); approving an Existing Client sends the set-password invitation automatically; login email on every client login, including device-approval logins; reset keeps the 6-digit code.
- Done (code): Gap B `frontend/app/users/page.tsx` auto-sends the set-password invitation after approval (same path as Manage). Gap C `users` function approval email uses `_shared/send-email.ts` (SMTP, else SES API). Gap D `login` function `action: device_approved` + `/api/auth/device-approve` calls it; new `frontend/src/lib/edge-function.ts` shared by `invite-user.ts`.
- Tests: `tsc --noEmit` OK; local smoke of `login`/`users` functions OK. Lint is not configured (`next lint` prompts).
- Two-device test (local, 2026-12-25, SES simulator address, real `/api/auth/device-approve` on the user's dev server): 7/7 PASS. Device A login ok, device B waiting, approval ok, request approved; no token 401, foreign request and replay after 2 min not sent. Edge logs: 2x `login_notification_email_sent` (A login + B approval), 0 failures. Test account `success+l5a-…@simulator.amazonses.com` left deactivated locally (audit_logs is append-only, so it cannot be deleted).
- Laravel production check (2026-12-25, unsigned GET): `/api/external/clients` 401 (API up), `/client/register`, `/client/registrations/pending`, `/client/registrations/approved` 404 -> L5a NOT deployed on aipterp.com. Amplify `CLIENT_LOGIN_AUTHORITY` not checked (AWS MCP sign-in expired).
- Next (each needs the user's "go"): read-only production check (Claude's CLI cannot log in; npx Supabase CLI cache is broken), migrations in REG runbook order, deploy Laravel + `login`/`invite-user`/`users`, SMTP_*/APP_URL secrets, hook + sign-ups off with the frontend merge.
- Open: who sets production Auth SMTP and secrets / is SES out of sandbox; `CLIENT_LOGIN_AUTHORITY` in Amplify; Laravel deploy owner and window; whether a Laravel-side registration form is wanted.
- **L5a completion (2026-12-25, user task "Complete and verify L5a"; committed later on user request: `fe7303a`, `47f5648`, `54bf04b`, `7cfd38a`; NOT pushed):**
  - Fix 1, `frontend/src/lib/auth/password-recovery.ts` + `app/api/auth/forgot-password/route.ts`: a reset code that could not be emailed (SMTP failure, project email limit) now answers 503 "temporarily unavailable" instead of "code sent". Supabase's per-address resend wait still answers "code sent" (a valid code went out moments ago). The six-digit code is kept.
  - Fix 2, `backend/supabase/functions/company-registration/index.ts`: the Existing Client company-invitation email used the SES API only and failed with "Company invitation email is not configured." where only SMTP is set (local; production same risk). Now uses `_shared/send-email.ts`. Email content unchanged.
  - New `frontend/src/lib/auth/password-recovery.test.ts` (4 cases); Vitest still cannot run in this repo (`@vitest/runner` missing).
  - Local E2E (scratchpad `l5a-e2e.mjs`, SES simulator addresses, user's dev server, local Laravel): New Client 21/21, Existing Client 21/21 (after fix 2; first run 2/8 on it). Edge logs: `login_notification_email_sent` for every login incl. device approval, 0 `*_failed`; invitation emails `email_delivered: true`; Auth `/otp` 200. Local Auth does not enforce the 60 s resend wait, so that branch is unit-tested only. Laravel registration/portal tests 44/44 (5 unrelated failures in `TradeMarks\IdentityMaskerTest`: non-static data provider).
  - Test data: 2 test client accounts deactivated (cannot be deleted: append-only `audit_logs`); 3 test companies set Inactive + soft-deleted; 1 local Laravel registration (`L5A TEST NEW …`) left approved.
  - Fixed after user approval (same day, no Laravel change): `company-registration` `create_invitation` now also removes the company it just created when the email fails (before: only the invitation, so a retry got "A client with this name already exists"); the email no longer says the password is set at registration (it now says a separate email with a create-password link follows approval). Local test 4/4: send refused by SES (non-ASCII address -> 501) -> error, 0 companies, 0 invitations left; retry with the same name 201 delivered. Note: the administrator then sees the raw SMTP error text (existing behaviour, not changed).
  - Production read-only: Laravel L5a routes still 404. Supabase (no CLI login / no access token) and Amplify (no AWS credentials) not checkable from this session.
  - Friendly error (user approved): when the company invitation email fails, `create_invitation` answers 502 `email_not_sent` "The invitation email could not be sent, so nothing was saved. Check the email address and try again. If it keeps failing, contact support."; the SMTP/SES text is logged only (`company_invitation_email_failed`). Local test 4/4. Note: the local Edge runtime does not hot-reload on Windows (junction `C:\aipt-local\supabase\functions` -> repo); restart `supabase_edge_runtime_aipt-local` after function edits.
  - Next steps (2026-12-25, user: "don't push, go to next steps"): production runbook in `docs/tasks/REG-register-no-password.md` updated for L5a (pre-flight row −1, Laravel L5a routes in step 1, email settings step 4a, `company-registration` added to step 4, smoke test step 8). Blocked on the user: run the read-only pre-flight (no Supabase/AWS credentials in this session), push + PR when ready, Laravel deploy owner/window, SMTP/SES values.
- **Session end (2026-12-25).** Branch `task/l5a-client-flow-e2e`, both repos; nothing pushed (user: "don't push"). Working trees clean except untracked `D:\AIPT\pm-lead.md` (Loading Animations task, untouched).
  - **Done:** REG committed; L5a gaps B/C/D fixed; reset-email failure no longer says "code sent"; company invitation email via shared SMTP sender, rolls back the new company on failure, correct password wording, friendly error. Local E2E 42/42 + two-device 7/7 + company-invitation 4/4; Laravel registration tests 44/44.
  - **Decisions (user):** defaults approved (D1=A kept, auto set-password invitation on Existing Client approval, login email on every client login incl. device approval, six-digit reset code kept); fix both company-invitation problems (no Laravel changes); friendly SMTP error; commit but do not push.
  - **Next:** user runs the read-only pre-flight (runbook step −1) and pastes the output → go/no-go list; then push + PR when the user says so; then runbook steps 0–8, each with the user's "go".
  - **Open questions:** who sets production Auth SMTP (SES) + `SMTP_*`/`APP_URL` secrets, and is SES out of sandbox; `CLIENT_LOGIN_AUTHORITY` in Amplify; Laravel deploy owner and window; whether a Laravel-side registration form is wanted; AWS CLI on this PC has no saved login (`aws login` from Claude's shell cannot finish; the user's own run saved a token but no profile entry).
  - **Addendum (same session):** the read-only pre-flight commands are saved in `docs/tasks/L5a-production-preflight.md` (SQL, Supabase Management API incl. `company-registration`, Amplify, Laravel, "ready" table); runbook step −1 points to it (`7ff433e`). **Next** unchanged: the user runs that file and pastes the output → go/no-go list for runbook steps 0–8. Nothing pushed.
- **QA (2026-12-25, qa-tester + follow-up, local only).** qa-tester: Existing Client 21/21 (script) + 29/31 (extra checks), New Client after-approval 13/13; it skipped Laravel registration because local Laravel (`MAIL_MAILER=smtp`, SES, `QUEUE_CONNECTION=sync`) emails the approval notice (`RegistrationApprovalService::notifyAdministrators`) to 2 real-looking local staff inboxes — earlier runs today (REG-000017…027, 029) likely sent them ~12 such emails. **User decision:** local Laravel mail switched to `MAIL_MAILER=log` in `D:\AIPT\.env` (untracked, local only; revert = set back to `smtp`). Then the full New Client path (scratchpad `l5a-new-client-full.mjs`): **21/21** — register 201, duplicate 422, pending in Laravel, no Supabase account, anonymous approve 401, Approve & send access (`email_delivered === true`, Laravel updated), no longer pending, exactly one invitation with the registered company/username/name, unknown token 400 `invalid`, weak password 400 `weak_password`, accept 200, active approved client (same company, username, max_devices 1), reuse 410 `consumed`, login by email and by username 200, wrong password 401. Laravel notice for REG-000030 written to the log (2 recipients), not sent. Edge: 2 `login_notification_email_sent`, no `*_failed`. Test user deleted, company soft-deleted, Laravel REG-000030 left approved.
  - QA findings NOT fixed (await user): `/api/invitation/accept` and `/create` answer 500 with empty body on malformed JSON (`JSON.parse` unguarded, accept/route.ts:33, create/route.ts:30); raw internal error text in invite-user (:330, :459, :542) and `api/admin/users/[id]` (:86, :97, :141); new-account accept does not claim the invitation first (parallel accepts → raw 500); login reveals account status before the password check (`login/index.ts:128-149`). `l5a-e2e.mjs` weaknesses noted by QA (loose `!== false`, either-of-two status checks, page-1-only pending lookup, 10-login rate-limit on reruns).
- **Malformed-JSON 500s fixed (2026-12-25, user approved):** `frontend/app/api/invitation/accept/route.ts` and `create/route.ts` read the body with the existing `readJsonBody` (8 KB cap) instead of an unguarded `JSON.parse`; invalid/non-object JSON becomes `{}`, so invite-user answers with its own message. Local test 12/12 (scratchpad `l5a-malformed-json.mjs`): malformed, array, null and empty bodies → 400 with a message on both routes (was 500 empty); over 8 KB → 413; valid request unchanged (unknown token 400 `invalid`); create without a session still 401. `tsc` OK. Other QA findings still open (raw error texts, parallel-accept race, status before password).
- **Raw error texts + accept race fixed (2026-12-25, user approved; no Laravel change):**
  - `invite-user`: new-account accept now claims the invitation (conditional `consumed_at` update) BEFORE `createUser`, like the existing-account branch; released again if the account or profile cannot be created; `claimed_by` set after creation (error logged). `createUser` failure → 409 `account_exists` for an existing email, else friendly 500; create/resend insert failures → friendly 500. Technical text only in logs (`invite_accept_create_user_failed`, `invite_create_insert_failed`, `invite_resend_insert_failed`, `invite_accept_claimed_by_failed`).
  - `frontend/app/api/admin/users/[id]/route.ts`: a 5xx from the users function → "The user service is temporarily unavailable. Please try again." (text logged); PUT/DELETE crashes → "Unable to update/delete the user. Please try again." 4xx messages from the function unchanged.
  - Local test 9/9 (scratchpad `l5a-accept-race.mjs`, after restarting the edge runtime): 5 parallel accepts with one link → one 200 + four 410 `consumed`, no 500; invitation claimed by the new account; one active client linked to the company; login 200; admin PUT 4xx messages unchanged. `tsc` OK.
  - Still open: the users Edge Function's catch answers 400 with `cause.message` (can carry database text through the 4xx path); login reveals account status before the password check.
- **users Edge Function error text fixed (2026-12-25, user approved; no Laravel change):** new `UserFacingError` for the messages written for administrators (missing registration details, country not configured, company exists, claim not linked, email unreadable) plus the approval RPC's own `P0001` messages → 400 with the text, as before. Any other thrown error (database, Auth, storage) → 500 "Unable to complete the request. Please try again." with the text logged only (`users_request_failed`); through `/api/admin/users` a 5xx shows "The user service is temporarily unavailable. Please try again." Local test 6/6 (scratchpad `l5a-users-errors.mjs`): administrator message 400 (function + route), unknown account 500 friendly (log: "User not found"), list 200, invalid id 400 unchanged; Existing Client E2E regression 21/21; `tsc` OK. Still open: login reveals account status before the password check (user decision).
- **Session end (2026-12-25, second part).** Branch `task/l5a-client-flow-e2e` in both repos; nothing pushed. Commits since the last summary: `0894285` (QA results), `27a432c` (malformed JSON 400), `0b93649` (accept race + friendly errors in invite-user and admin users route), `88354f8` (users function friendly 500).
  - **Done:** qa-tester run; full New Client path 21/21 after local Laravel mail → `log`; all QA findings fixed except the login status question.
  - **Decisions (user):** local Laravel `MAIL_MAILER=log` (`D:\AIPT\.env`, untracked; revert to `smtp` to send again); fix malformed-JSON 500s, raw error texts, accept race and users function errors; no Laravel code changes.
  - **Next:** user runs `docs/tasks/L5a-production-preflight.md` and pastes the output → go/no-go list; push + PR only when the user says so; then runbook steps 0–8. Deploy list now: Laravel L5a + REG; Edge Functions `login`, `invite-user`, `users`, `company-registration`.
  - **Open questions:** login reveals account status before the password check (`login/index.ts:128-149`) — fix or keep per-status messages?; production SMTP/SES owner and sandbox status; `CLIENT_LOGIN_AUTHORITY` in Amplify; Laravel deploy owner and window; Laravel-side registration form wanted?; the 2 local staff inboxes likely received ~12 test "new registration" notices before the mail switch.
- **2026-12-25 (end):** no code changes since `10515f5`; pre-flight commands given again (same as `docs/tasks/L5a-production-preflight.md`). Next unchanged: user runs them and pastes the output → go/no-go list. Nothing pushed.
