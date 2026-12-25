# Task REG: Client Registration Without Password — Approval + Invitation for Both Tabs

Status: IMPLEMENTED + TESTED LOCALLY (2026-12-25) — Option B approved 2026-12-24. Both migrations applied to the local
stack `aipt-local` only (never staging/production). End-to-end: 48/48 passed on `aipt-local`. Not committed.

## Local test run 2026-12-25 (aipt-local only) — PASSED
**Recovery:** the local Postgres disk stall needed a Windows restart (container restart and `wsl --shutdown` both hung).
After the reboot: `select 1` OK, `pg_is_in_recovery() = false`; no volume or data was removed.

**Finding during testing → fixed (user decision "Flag + app gate", 2026-12-25):** Supabase Auth (GoTrue v2.199.0) stores
a random bcrypt hash even when `auth.admin.createUser` gets no password, so "no hash" could not mean "no password yet".
Also a passwordless user could get a session straight from Supabase Auth (magic/recovery link) and set a password there.
- `existing-client-register` creates the account with `app_metadata.password_setup_required = true` (service role only;
  users cannot change app_metadata).
- Migration `202612240002` (revised before commit; re-applied locally): `auth_user_has_password` = hash exists AND flag
  not true; `auth_users_without_password` includes flagged accounts.
- `invite-user` accept clears the flag (`false`) together with setting the password.
- App gate while the flag is set: `login` Edge Function (403 `password_setup_required`, checked after the password),
  `middleware.ts` (no role → login page), `src/lib/guards.ts` `requireRole` (403), `src/lib/auth/role-routing.ts`
  (signs out with the message). Shared helper + message: `frontend/src/lib/auth/password-setup.ts` (new).

**Results (script: real Next dev server on :3000, local Supabase, local Edge Functions, local Laravel + MySQL; SES
simulator addresses only; Laravel staff notifications faked with `Notification::fake()`):**
- Existing Client (37): register without password → pending, flag set, a sent password ignored; duplicate/claim reuse
  refused; login refused while pending; forgot/reset give no code (no recovery email sent) before and after approval;
  invitation refused before approval; Users list `password_set=false`; approve → active, no "Login to Your Account"
  email, `password_setup_required`; session from Supabase Auth directly → dashboard redirect to login, API 403, login
  with a self-set password 403 `password_setup_required`; send + resend invitation (one open link, 7 days); weak and
  name-containing passwords refused; accept → same account, flag cleared, profile unchanged, audit row; link reuse 410;
  self-set password replaced; login OK; dashboard OK; new invitation for an account with a password refused; recovery
  works again once the password exists.
- Links (3): expired 410 (no account created), unknown token 400, revoked 410.
- New Client (8): Laravel `submit()` without password stores an unusable random bcrypt hash, no Supabase account;
  "Approve & send access" → Laravel approved + invitation sent; no account before `/invite`; accept creates an active,
  approved client linked to its company; second accept 410; login OK.
- Laravel feature tests 44 passed (359 assertions); `tsc --noEmit` 0 errors; Edge syntax check OK.
- Not covered: visual check of the pages in a browser; the live `POST /api/auth/client-register` → Laravel call (it
  emails the 2 local Laravel staff approvers, real Gmail addresses) — covered by the Laravel feature tests instead.

**Local test data left in `aipt-local`** (all `success+reg-…@simulator.amazonses.com`): test accounts, invitations,
claims, 2 Laravel registrations (REG-000017/18) and the companies created by their approval; the test administrator
accounts are deactivated.
Branches: `task/reg-register-no-password` in d:\aiptconnect and D:\AIPT.

## Next steps: rollout plan (2026-12-25) — NEEDS USER APPROVAL, nothing deployed
No commit yet (user: "don't commit"). Staging `ebaduymzezrmqlzmobkq` is "do NOT write", so the only pre-production test so
far is `aipt-local` (48/48). CLAUDE.md asks for staging or a Supabase branch before production.

**Order (each step is safe with the previous versions still running):**
1. **Laravel (D:\AIPT)** first. The new Laravel ignores a password sent by the old page (tested), while the old Laravel
   would REJECT the new page (password required) — so Laravel must go live before the frontend.
2. **Migrations** `202612240001`, `202612240002` (idempotent). With the old page still live, an Existing Client
   registering with a password just becomes pending (needs approval, then logs in with that password; normal approval
   email because a password exists).
3. **Edge Functions** `login`, `invite-user`, `users` (+ `_shared/password-rules.ts`).
4. **Frontend** (Amplify, from `main` via a PR you merge; never pushed to `main` by me).

**Before step 2 (read-only checks on the target project, need your OK to connect):** the live
`handle_new_user_profile` matches `202612220001` (the migration replaces the whole function); `find_auth_user_id_by_email`
and `approve_existing_client_registration` exist; no auth user already has `password_setup_required`.

**After each step:** Existing Client register → pending; approve → no "Login" email; send invitation → `/invite` →
login; New Client register → approve & send access → `/invite` → login; forgot-password for a passwordless account sends
nothing. SES simulator addresses only.

**Rollback:** frontend + Edge Functions: redeploy the previous version. Migrations: re-apply `202612220001` (restores the
previous trigger); the two new functions are unused by old code and can stay. Accounts created meanwhile keep the flag
and finish through `/invite`.

**Decisions needed:** (a) pre-production test target: a Supabase branch, allow staging writes for this task, or accept the
`aipt-local` run; (b) close the Supabase magic-link path now (Supabase Auth "Send Email" hook that sends no
magic-link/recovery email to accounts with the flag) or accept the documented residual risk for now.

**User decisions 2026-12-25:** (a) Supabase branch for pre-production testing; (b) close the magic-link path now.

### Plan: close the magic-link path (NEEDS APPROVAL)
A "Send Email" hook would take over ALL Supabase Auth emails (SMTP/SES change) → not proposed. Instead a Postgres
**Custom Access Token hook** (no email change, no table read, no Edge Function):
- New migration `202612250001_password_setup_access_token_hook.sql`: `public.password_setup_access_token_hook(event jsonb)`
  (plpgsql, stable, `set search_path = ''`). If `event.claims.app_metadata.password_setup_required = true` and the
  method is not `password` (magic link, OTP, recovery, token refresh…) → returns an error (no token issued); otherwise
  returns the event unchanged. Password sign-in stays so the `login` function keeps its friendly message.
  `grant execute` to `supabase_auth_admin` only; revoked from public/anon/authenticated.
- Enable: aipt-local `config.jsonc` `auth.hook.custom_access_token` → needs a restart of `supabase_auth_aipt-local`;
  branch/production: Dashboard → Authentication → Hooks (you).
- Tests: magic link / recovery link / refresh for a flagged account → no token; after `/invite` → normal; full 48-test
  rerun; staff and existing clients unaffected.

### Hook status (2026-12-25)
- Migration `202612250001_password_setup_access_token_hook.sql` written and applied to `aipt-local` (twice: idempotent).
  SQL test of the function: flagged + magiclink / recovery / token_refresh / otp → error 403; flagged + password →
  allowed; cleared flag, no flag, no claims → unchanged. Execute: supabase_auth_admin + service_role (Supabase default
  privileges), NOT anon/authenticated.
- `C:\aipt-local\supabase\config.jsonc`: `auth.hook.custom_access_token` enabled (not in git). Loaded with
  `supabase stop` + `supabase start` in C:\aipt-local (user approved; data volumes kept, 27 users before/after; SMTP
  unchanged).
- **Live result: 53/53 passed** (the 48 earlier tests + 5 hook tests): flagged account → magic link, recovery link and
  token refresh refused by Supabase Auth itself; password sign-in passes the hook and the `login` function answers
  `password_setup_required`; after `/invite` magic links work normally again. The residual risk in open item 3 is
  closed once the hook is enabled on the branch/production. The test script now creates its own local test company
  per run (one approved account per company is an existing rule).

### Visual check (2026-12-25, local, Playwright + Chrome; screenshots in `C:/aipt-local/shots/reg/`)
- /register New Client (desktop + phone): no password fields; note "After your registration is approved, you will
  receive an invitation to create your password." above Create Account. Existing Client: verification window unchanged.
- /invite: errors under each field ("Choose a stronger password." / "Passwords do not match."), same lock icon + eye on
  both password boxes, rule list incl. "Does not contain your name or email".
- Users page: "Password not set" under the status; Manage menu contains "Send set-password invitation" (approved
  Existing Client without password).
- **Found (not caused by REG, CSS not changed):** `.users-page .users-table { overflow: hidden }` cuts off the Manage
  menu of rows near the bottom of the table (e.g. a search with 1 result shows only a sliver of the menu). Affects all
  menu actions, including the new button. **Fixed in REG (user decision):** `frontend/app/management-workspace.css` —
  table `overflow:hidden` removed (corner cells keep the rounded corners); while a Manage menu is open the table wrapper
  gets 360px bottom room (`:has(.user-action-menu[open])`). Re-checked desktop + phone: full menu shown, "Send
  set-password invitation" clickable, no inner scrollbar.

### Supabase branch — commands for the user (CLI v3.7.0, checked with `--help`; nothing run)
CLI used for aipt-local: `C:\Users\engli\AppData\Local\npm-cache\_npx\ca9de2245ed8379e\node_modules\@supabase\cli-windows-x64\bin\supabase.exe`
(call it `supabase` below). Preview branches are a paid Supabase feature (billed per hour while it exists).
1. `supabase login`
2. `supabase branches create reg-test --remote=davupzevvsngppcrynoj --region ap-southeast-2 --size micro`
   - Without `--with-data` the branch DB is EMPTY and the repo migrations alone do not rebuild production (aipt-local
     needed `bootstrap/000_local_bootstrap.sql` + `900_local_drift_profiles_phone.sql` for drift). User decision 2026-12-25:
     `--with-data` (exact production schema + data copy; contains real client data, so test only with SES
     simulator addresses and never trigger emails to existing users) — your decision.
3. `supabase branches get reg-test --remote=davupzevvsngppcrynoj -o env` → branch project ref + DB URL (keep secret).
4. Apply only the 3 REG migrations with the local helper (refuses production/staging/local; never prints the URL;
   dry-run on aipt-local OK): `BRANCH_DB_URL='<branch db url>' bash /c/aipt-local/bootstrap/apply-reg-branch.sh`
5. Edge Functions: `supabase functions deploy login invite-user users --project-ref <branch-ref>` (from
   `D:\aiptconnect\backend`); branch secrets copied from production by you (I never see them).
6. Branch dashboard → Authentication → Hooks → Customize Access Token → `public.password_setup_access_token_hook`.
7. Copy `C:/aipt-local/bootstrap/reg-branch.env.example` to `C:/aipt-local/secrets/reg-branch.env` and fill in the
   branch URL, keys and DB URL (never shared). Start `bash /c/aipt-local/bootstrap/start-branch-next.sh` (Next on :3100,
   build folder `.next-browser-check`, already git-ignored; refuses production/staging/local values).
8. I run `REG_TARGET=branch node C:/aipt-local/bootstrap/reg-tests/reg-e2e.mjs` (same 53 tests; refuses anything but a
   branch). Then you stop :3100 and run `supabase branches delete reg-test --remote=davupzevvsngppcrynoj`.
Prepared 2026-12-25: test scripts kept in `C:/aipt-local/bootstrap/reg-tests/`; local rerun after the change 53/53.

### Branch test 2026-12-25 (preview branch `reg-test`, ref `vxjcdcmpngoibspawzaq`, copy of production with data)
- Set up: 3 REG migrations applied through the Management API SQL endpoint (the CLI masks the branch DB password; direct
  DB host is IPv6-only) — verified; `login`, `invite-user`, `users` deployed to the branch only (`--use-api`); token hook
  enabled on the branch Auth config (API PATCH). No email secrets on the branch → Edge Functions send no email.
- Pre-check: production `handle_new_user_profile` = 202611200010 version, i.e. **`202612220001` (address fix) was never
  applied to production** (profiles.address NOT NULL default '' + trigger writes NULL → "Database error creating new
  user" when no address, e.g. invite-user accept). REG's 202612240001 contains that fix.
- Result 26/46 before stopping: all REG checks independent of other tasks PASS on the branch (pending trigger, flag,
  duplicate/claim checks, login refused while pending, forgot/reset blocked, invitation refused before approval, hook:
  magic link / recovery / refresh refused, middleware + API guard + login gate). FAIL because **production is missing
  earlier repo migrations** the current `users` / `invite-user` code needs: `202612120001` (client_laravel_links),
  `202612200001` + `202612200002` (profiles.username), `202612230001` (user_invitations.username),
  `202612230002` (user_invitations.full_name) — the first 3 (+202612220001) are on `main`, the last 2 are not.
  Migration history on production stops at 202611200006 (later ones were applied by hand).
- Branch kept (billed hourly) until the user decides; temporary Next :3100 stopped.
- **User decision: apply the missing prerequisites to the branch.** Applied (branch only, Management API):
  202612120001, 202612200001, 202612200002, 202612230001, 202612230002 (no top-level data changes; 202612220001 NOT
  applied because it would overwrite the REG trigger; REG's 202612240001 already contains its address fix).
- **Rerun on the branch: 52/53 passed.** Only E37 failed (forgot-password for an account that HAS a password):
  the branch's Supabase Auth answers "Error sending recovery email" (500) — branch copied the SMTP host but not the SMTP
  password; environment limitation, passes on aipt-local. Edge Functions sent no email (no email secrets on branch).
- **Production rollout order therefore:** Laravel → migrations 202612120001, 202612200001, 202612200002,
  202612230001, 202612230002, then REG 202612240001, 202612240002, 202612250001 (skip 202612220001: covered) →
  Edge Functions `login`, `invite-user`, `users` → enable the hook → frontend. Production migration history table stops
  at 202611200006; record the applied versions.

## Review 2026-12-25 (before commit)
- Incidental files restored: `frontend/next-env.d.ts` (dev build folder path), `supabase/.temp/cli-latest` (CLI version).
- **Found:** Supabase's public sign-up (anon key) with a verified Existing Client claim id + a self-chosen password was
  accepted → pending account without the flag, usable after approval without `/invite` (reproduced on aipt-local).
  A plain public sign-up of a new email did the same (pending new_company account with its own password).
- **Fix (user decision "trigger check + no sign-up"):** public sign-ups OFF — local `config.jsonc`
  `auth.enable_signup = false` (stack recreated, data kept), production runbook step 5. No app code uses public sign-up;
  password recovery uses `signInWithOtp({ shouldCreateUser: false })` (unaffected). The trigger check was tried and
  REMOVED: Supabase Auth writes `app_metadata` after the INSERT, so the trigger cannot see the server flag (it broke the
  real registration). Migration 202612240001 header now states the sign-up requirement.
- Tests added: S1 public sign-up of a new email refused; S2 public sign-up with a verified claim refused.
  **Local rerun: 55/55 passed.**
- Review of the remaining diff (users, invite-user, recovery routes, admin-users, pages): one fix — `users` approve now
  sends NO "Login to Your Account" email when the password lookup fails (was: sent). Local rerun 55/55. Review complete.

## Remediation planning (2026-12-25, planning only) — master plan: `D:\AIPT\pm-lead.md` → "REG Production Remediation & Deployment Plan"
New findings (no production query in this phase; evidence = 10:36 UTC live check + local):
- Address bug reproduced locally in a rolled-back transaction with the live (202611200010) trigger: an account created
  with invite-user's accept metadata (no address) fails "null value in column address". Migration 202612240001 contains
  the fix verbatim (diff: only Existing Client status lines differ) → skip 202612220001; never run it after 240001.
- invite-user verify_jwt: the app's verify/accept routes send only `apikey` → with production verify_jwt=true the gateway
  answers 401; recommendation: keep repo value false (in-function auth covers admin actions; tokens cover accept).
- Discrepancy: PROGRESS 2026-12-23 records a production `db push` (202612220001) + `functions deploy invite-user`; live
  production shows neither (invite-user still v33 of 2026-11-20). Owner to confirm.
- Laravel L5a branch (10 commits, 29 files) also contains a staff password-reset fix and commit 153b07d6b
  (`.env.testing`, `composer.lock`) → owner decision before upload. Laravel tests 49/49 (L5a, REG, password reset).
- All 8 Supabase migrations idempotent; no row changes; history reconciliation needed after applying (approval).

## Live production verification (2026-12-25 10:36–10:40 UTC, READ-ONLY) — awaiting user approval for the next phase
Environment: Supabase production `davupzevvsngppcrynoj` "aiptmonitoringdb" (ap-southeast-2, ACTIVE_HEALTHY, Postgres 17)
— identity confirmed before any query; Laravel production https://aipterp.com; Amplify app `d3b61jf52kyhu2`.
Method: Supabase Management API read-only SQL endpoint (runs as `supabase_read_only_user`, `transaction_read_only = on`;
helper `C:/aipt-local/bootstrap/reg-prod-readonly.mjs` also refuses anything but one SELECT/WITH), GET of Auth config and
function metadata/bundles; Laravel: signed GET only (`C:/aipt-local/bootstrap/reg-laravel-prod-get.mjs`, existing
integration key from `frontend/.env.local`; 404/405 probes for POST/PUT-only routes, no POST/PUT sent). Nothing changed.

| Component | Expected | Actual (live) | Result |
|---|---|---|---|
| 202612120001 client_laravel_links | Applied | table + 5 fns absent; not in history | MISSING |
| 202612200001 profiles.username | Applied | column absent | MISSING |
| 202612200002 bootstrap_admin_username | Applied | fn absent | MISSING |
| 202612230001 user_invitations.username | Applied | column absent | MISSING |
| 202612230002 user_invitations.full_name | Applied | column absent | MISSING |
| REG 202612240001 / 0002 / 250001 | Applied | trigger = 202611200010 body; REG fns absent | MISSING (expected, not deployed) |
| Address fix 202612220001 | Incorporated | live trigger has NO address fix; `profiles.address` NOT NULL default '' | MISSING (live bug) |
| Migration history | up to date | ends at 202611200006; none of the 9 versions recorded | VERIFIED (out of date) |
| Access-token hook | Enabled (at rollout) | disabled, no URI | VERIFIED (not yet enabled — correct pre-rollout) |
| Public sign-ups | Enabled until coordinated rollout | enabled (`disable_signup=false`) | VERIFIED |
| login Edge Function | REG version | v108, deployed 2026-11-20 18:24 UTC; no REG code in bundle | MISSING (pre-REG) |
| invite-user Edge Function | REG version | v33, 2026-11-20 18:48 UTC; no REG code; **verify_jwt=true** (repo config.toml: false) | MISSING (pre-REG) |
| users Edge Function | REG version | v109, 2026-11-20 18:48 UTC; no REG code | MISSING (pre-REG) |
| Laravel integration | works | signed GET /api/external/clients → 200 | VERIFIED |
| Laravel L5a | Deployed | /client/registrations/pending, /approved (GET) → 404; /{id}/invitation (PUT-only) and /client/register (POST-only) → 404 on GET (would be 405 if present) | MISSING |
| Laravel passwordless registration | Deployed | REG Laravel code is uncommitted; L5a register route absent | MISSING |
| Amplify CLIENT_LOGIN_AUTHORITY | supabase (or unset) | could not read: AWS connector needs re-sign-in; local AWS CLI has no credentials | BLOCKED |

Notes: function bundles were downloaded only to search for REG identifiers (`canSetFirstPassword`, `password_setup_required`,
`auth_user_has_password`, `auth_users_without_password`, `password_set`) and deleted; ordinary identifiers were found, so the
search is meaningful. The production Edge Functions predate 202612230001/0002 (deployed 2026-11-20). Whether the live
Amplify frontend already runs `main` code that expects usernames / Laravel links (L3a, L4b) is NOT VERIFIED (Amplify
blocked); if it does, those features have no database objects in production.
Access: the Supabase token in `C:/aipt-local/secrets` is available and could read everything above; it is a full-access
personal token (it also created/deleted the preview branch) and was pasted in chat → revoke it and use a new one only
when needed. Not revoked automatically.

## Production prerequisites audit (2026-12-25, READ-ONLY) — awaiting user approval for the next phase
Evidence levels: **VERIFIED** (checked here), **VERIFIED (prod copy)** = on the Supabase preview branch made from
production with data on 2026-12-25 09:29 UTC (deleted since) — not live production; **NOT VERIFIED** (needs production
access); **BLOCKED**; **REQUIRES APPROVAL**. No production query was run in this audit (only the earlier step-0 backup read).

### A. Supabase migrations (d:\aiptconnect\backend\supabase\migrations) — the 5 "missing" ones are Supabase, not Laravel
| Order | Migration | Purpose / objects | Depends on | On production | Data conflict risk | Rollback |
|---|---|---|---|---|---|---|
| 1 | 202612120001_l3a_client_laravel_links | table `client_laravel_links` (RLS, 2 policies, 3 indexes, trigger) + fns `is_active_administrator`, `is_active_staff`, `current_client_tenant_id`, `save_/remove_client_laravel_link` | `clients`, `client_memberships`, `set_updated_at()` | MISSING — VERIFIED (prod copy) | none: new objects, no top-level data change | drop table + 5 fns (only if unused) |
| 2 | 202612200001_l4b_profiles_username | `profiles.username` + unique index + checks `profiles_username_format`, `profiles_username_staff_only` | `profiles` | MISSING — VERIFIED (prod copy) | none: new nullable column | drop column/index/checks |
| 3 | 202612200002_l4b_bootstrap_admin_username | fn `bootstrap_admin_username()` (service_role only; one-off) | #2, `audit_logs` | MISSING — VERIFIED (prod copy) | none at apply time | drop fn |
| 4 | 202612230001_client_login_username | drops `profiles_username_staff_only`; `user_invitations.username` + format check | #2 | MISSING — VERIFIED (prod copy) | none: new nullable column | drop column/check; re-add staff-only check only if no client has a username |
| 5 | 202612230002_invitation_full_name | `user_invitations.full_name` + length check | `user_invitations` | MISSING — VERIFIED (prod copy) | none: new nullable column | drop column/check |
| — | 202612220001_profile_trigger_address_default | address fix in `handle_new_user_profile` | — | MISSING — VERIFIED (prod copy: live trigger = 202611200010) | — | SKIP: fully contained in #6 (running it after #6 would undo REG) |
| 6 | 202612240001 (REG) | trigger: Existing Client → pending; + address fix | `client_registration_claims`, `client_invitations` | not present — VERIFIED (prod copy); applied OK there | existing profiles untouched; sign-ups must be OFF | re-apply saved live trigger (202611200010 body) |
| 7 | 202612240002 (REG) | fns `auth_user_has_password`, `auth_users_without_password` (service_role only) | flag in app_metadata | not present — VERIFIED (prod copy) | none | drop fns (old code does not call them) |
| 8 | 202612250001 (REG) | fn `password_setup_access_token_hook` (supabase_auth_admin) | — | not present — VERIFIED (prod copy) | none | turn hook off, then drop fn |
- Live migration history (`supabase_migrations.schema_migrations`) ends at 202611200006 although later ones are live
  (applied by hand) — VERIFIED (prod copy). Record versions after applying.
- Live production state today — NOT VERIFIED (copy is from 09:29 UTC; needs a read-only production query → REQUIRES APPROVAL).

### B. Laravel (D:\AIPT)
- REG adds **no Laravel migration**; diff = 4 files (rules, approval service, 2 tests) — VERIFIED.
- REG Laravel code needs L5a (`task/laravel-client-register`): migrations `2026_12_22_100000_create_portal_client_registrations_table`,
  `2026_12_22_100001_create_portal_client_registration_events_table` + the `/client/register` and approval endpoints.
  Those are only on `origin/task/laravel-client-register` (last fetch 2026-12-20), not on `origin/laravel11` (default) —
  VERIFIED (local git). Whether aipterp.com has L5a and its 2 migrations — NOT VERIFIED (BLOCKED: no production access;
  deploy is a manual upload, PROGRESS shows earlier uploads lagging).
- API: registration takes `ClientRegistrationRules::FIELDS` only, no password rule; a password sent by an older page is
  ignored (test) — VERIFIED (tests 44/44). Stores `Hash::make(bin2hex(random_bytes(64)))` (column NOT NULL), copied to
  `portal_clients` on approval — VERIFIED (tests). Approval/rejection/audit/signed API unchanged (no auth/middleware file
  in diff) — VERIFIED. Existing portal clients keep their hashes — VERIFIED (code: no data migration).
- Passwordless New Client cannot log in to the Laravel portal (random hash; web reset form sends no email — TODO in
  AuthController::sendResetLink; API reset routes need the signed integration key) — VERIFIED (code + tests).
- **Compatibility risk:** the password created on `/invite` is stored in Supabase only. With `CLIENT_LOGIN_AUTHORITY=laravel`
  New Clients could never log in. Default is Supabase (unset) and `amplify.yml` does not set it — VERIFIED (code);
  production Amplify value — NOT VERIFIED (REQUIRES APPROVAL / user check).

### C. Supabase production configuration needed (all NOT VERIFIED on live production; REQUIRES APPROVAL to change)
- Custom Access Token hook → `public.password_setup_access_token_hook` (after migration 8). Prod copy: hook was off.
- Public sign-ups OFF (required; else a direct sign-up skips `/invite`). Prod copy Auth config showed sign-ups allowed.
- Edge Functions `login`, `invite-user`, `users` (new code) — they need the new columns (#2, #4, #5) — VERIFIED (prod copy
  failed without them, passed with them).
- Behaviour verified locally 55/55 and on prod copy 52/53 (the 1 = branch could not send Auth email): passwordless
  registration, single-use + 7-day + revoked invitations, login refused until `/invite`, recovery blocked — VERIFIED
  (local + prod copy), NOT VERIFIED (live production).
- Note: stricter password rules now apply to EVERY `/invite` accept (staff invitations too) — per REG spec; VERIFIED (code).

### D. Deployment sequence (each step REQUIRES APPROVAL; see Production runbook)
0 fresh backup (PITR off; daily ≈19:18 UTC) → 1 Laravel L5a (+ its 2 migrations) if not live, then REG Laravel →
2 Supabase prerequisites #1–#5 → 3 REG migrations #6–#8 → 4 Edge Functions → 5 Auth: hook on, sign-ups off →
6 frontend (PR merge, Amplify). Dependencies: 1 before 6 (old Laravel rejects the new page); 2 before 4 (functions need
columns); 3 before 5 (hook function must exist); 5 together with 6 (old page uses public sign-up for Existing Client —
turning sign-ups off before the new page is live breaks Existing Client registration in that gap).

### E. Rollback / recovery
- Laravel deploy fails → redeploy previous release; frontend not yet switched, so old flow keeps working.
- Migration fails → each is idempotent/additive; stop, fix, re-run; REG trigger: re-apply saved previous body;
  restore from the backup of step 0 only for data damage (loses later writes; PITR off).
- Edge Function fails → redeploy previous version of that function (from the previous commit).
- Invitation not delivered → Users → Manage → Send set-password invitation again, or Invitations → Resend (old link
  revoked); check SES; New Client: Invitations → Retry.
- Client cannot log in → check profile status/approval and `password_setup_required`; resend invitation; emergency:
  hook off (does not grant access by itself; app gates still apply).
- Password setup fails → accept gives the invitation back on failure (tested); resend; check Edge Function logs.

### F. Outstanding risks
1. Live production not re-checked since 09:29 UTC (NOT VERIFIED). 2. Laravel production L5a status unknown (BLOCKED).
3. `CLIENT_LOGIN_AUTHORITY` in production Amplify unknown. 4. PITR off → rollback by restore loses data after the backup.
5. Code uncommitted; REG branch stacked on 8 unmerged commits. 6. Prod migration history out of date.
7. Existing Client sign-ups between steps 5 and 6 (keep them together). 8. CLI token pasted in chat still active.

## Draft commit messages and PR texts (2026-12-25) — NOT committed (user: "don't commit")
Branch stacking: `task/reg-register-no-password` (aiptconnect) is on `task/external-data-portal-accounts`, 8 commits ahead
of `main` (they include migrations 202612230001/0002). Open the REG PR against `task/external-data-portal-accounts`, or
merge that first, so the REG PR shows only REG. Laravel: `task/reg-register-no-password` is on
`task/laravel-client-register` → PR against that branch (or the release branch you choose).

**Commit (aiptconnect):**
```
REG: register without password; set-password invitation for both tabs

- Register page and API: no password on New Client or Existing Client
- Existing Client: server route creates a pending, passwordless account
  (app_metadata.password_setup_required); approval, then set-password invitation
- invite-user: existing approved passwordless client sets its first password
  (claim-first, single use); shared password rules (8-255, letters/numbers/symbols,
  not name/email); create/resend refuse other existing accounts
- users: password_set in list, "Send set-password invitation", no "Login" email
  for passwordless approvals
- forgot/reset: no recovery for accounts waiting for /invite
- login, middleware, requireRole, role-routing: refuse until /invite
- migrations 202612240001 (pending trigger), 202612240002 (password check RPCs),
  202612250001 (custom access token hook); requires public sign-ups OFF
- Users page: Manage menu no longer clipped

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>
```

**Commit (AIPT / Laravel):**
```
REG: client registration without password

- ClientRegistrationRules: no password fields or rules
- RegistrationApprovalService: stores Hash::make(random 64 bytes) (column is NOT NULL;
  never stored, logged or emailed), so the portal password cannot be used
- Tests updated: unusable random hash; a password from an older caller is ignored

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>
```

**PR description (aiptconnect):**
```
## What
Clients no longer choose a password when they register (both tabs). After an
administrator approves them, they get a single-use, 7-day set-password invitation
and create the password on /invite.

## Deploy order (see docs/tasks/REG-register-no-password.md, Production runbook)
Laravel PR first -> missing earlier migrations (202612120001, 202612200001/0002,
202612230001/0002) -> REG migrations 202612240001, 202612240002, 202612250001 ->
Edge Functions login, invite-user, users -> enable the access-token hook and turn
OFF public sign-ups in Supabase Auth -> this PR (Amplify).

## Tests
- aipt-local end to end: 55/55 (both registration flows, approval, invitations,
  expiry/revoke/reuse, recovery blocked, hook, middleware/API/login gates, sign-up off)
- Supabase preview branch (copy of production): 52/53 (1 = branch cannot send Auth email)
- Laravel feature tests 44 passed; tsc 0 errors

## Needs attention
- Production lacks 5 earlier migrations (listed above) and the address fix
  202612220001 (covered by 202612240001).
- Public sign-ups must be OFF, or a direct sign-up could skip /invite.

🤖 Generated with [Claude Code](https://claude.com/claude-code)
```

**PR description (AIPT / Laravel):**
```
## What
POST /client/register no longer takes a password. The registration stores an
unusable random hash (column is NOT NULL); the client creates the real password
from the AIPTConnect invitation after approval. Approval, rejection, audit and the
signed API are unchanged. A password sent by an older AIPTConnect page is ignored.

## Deploy
Before the AIPTConnect REG frontend (the old Laravel would reject the new page).

## Tests
php artisan test tests/Feature/ExternalClientPortalAuthTest.php
tests/Feature/ClientRegistrationApprovalTest.php -> 44 passed (359 assertions)

🤖 Generated with [Claude Code](https://claude.com/claude-code)
```

## Production runbook (2026-12-25) — NOT RUN; every step needs the user's explicit "go" for that step
**Blockers before step 1:** (a) code is committed on `task/l5a-client-flow-e2e` in both repos (2026-12-25; REG
`dffd33e`/`ec38dc5d0` + L5a fixes up to `54bf04b`) but NOT pushed (user: "don't push") — production must only get
reviewed code: push + PR → `main` (aiptconnect) / Laravel's release branch, merged by the user; (b) the user decides who deploys Laravel to aipterp.com (repo CI only runs tests, on
`master6`); (c) a maintenance window: steps 2–5 should follow each other within minutes.

| # | Step | Command / action | Verify | Rollback |
|---|---|---|---|---|
| 0 | Backup | Supabase dashboard → Database → Backups: confirm a fresh backup (or PITR) of `davupzevvsngppcrynoj` | backup time ≥ now−1h | — |

**Step 0 checked 2026-12-25 10:19 UTC (read-only, Management API):** 7 daily physical backups, all COMPLETED, taken at
≈19:18 UTC each day; latest 2026-12-24 19:18 UTC (≈15 h old); **PITR off** (restore only to a daily backup, losing
everything after it). → Not ≥ now−1h today. Options: start the rollout right after the next daily backup (≈19:20 UTC =
22:20 your time) and finish within the window; or take a manual dump first (dashboard → Database → Backups, or
`supabase db dump` with the DB password, which only you have).

| −1 | Read-only pre-flight (L5a, 2026-12-25) | SQL + Management API + Amplify checks (Claude's L5a reply "read-only production check commands"; user runs them: this session has no Supabase CLI login / access token and no AWS credentials) | every row known; `CLIENT_LOGIN_AUTHORITY` unset or `supabase` | — |
| 1 | Laravel (aipterp.com) | deploy L5a (routes `/external/client/register`, `/client/registrations/*`; branch `task/laravel-client-register`) **and** the 4 REG files (rules, service, 2 tests), from `task/l5a-client-flow-e2e` (`ec38dc5d0`); `php artisan test` on CI. 2026-12-25 check: all four L5a routes 404 on aipterp.com | new registration without password → 201 from `/client/register`; `/client/registrations/pending` unsigned → 401 (not 404) | redeploy previous release |
| 2 | Prerequisite migrations (other tasks, on prod missing) | `202612120001`, `202612200001`, `202612200002`, `202612230001`, `202612230002` in this order, via Management API SQL (as on the branch) | objects exist: `client_laravel_links`, `profiles.username`, `bootstrap_admin_username()`, `user_invitations.username`, `user_invitations.full_name` | additive (new table/columns/functions); leave in place |
| 3 | REG migrations | `202612240001`, `202612240002`, `202612250001` (skip `202612220001`: covered) | same checks as the branch (functions, grants, trigger has REG branch + address fix) | re-apply previous trigger body (live 202611200010 version saved before step 3); new functions unused by old code |
| 4a | Email settings (L5a) | Edge Function secrets `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS`, `SMTP_ADMIN_EMAIL`, `SMTP_SENDER_NAME`, `APP_URL=https://clientportals.aiapait.com` (user sets values; never in chat); Auth → SMTP = SES SMTP, email rate limit raised, Magic Link template contains `{{ .Token }}` (six-digit reset code); SES out of sandbox | secret names listed; Auth config fields as in the pre-flight table | remove secrets / previous SMTP |
| 4 | Edge Functions | `supabase functions deploy login invite-user users company-registration --remote=davupzevvsngppcrynoj --use-api --workdir D:/aiptconnect/backend` (from the merged commit; `invite-user` with `verify_jwt = false` from config.toml) | invitation verify/accept with a simulator address; Users list loads; `invite-user` shows verify_jwt false | redeploy the previous versions (from the previous commit) |
| 5 | Auth hook + sign-ups off | dashboard → Authentication → Hooks → Customize Access Token → `public.password_setup_access_token_hook`; Authentication → Sign In / Providers → "Allow new users to sign up" **off** (REQUIRED, see review) | flagged test account: magic link refused; public sign-up → "Signups not allowed" | hook off / sign-ups on |
| 6 | Frontend | merge PR to `main` → Amplify build | /register (no password fields), /invite, Users page | Amplify: redeploy previous build |
| 7 | Record | insert the applied versions into `supabase_migrations.schema_migrations` (history stops at 202611200006) | versions listed | — |
| 8 | Smoke test (SES simulator addresses only) | Existing Client register → approve (set-password invitation sent automatically) → /invite → login; New Client register → Approve & send access → /invite → login; "Successful login" email incl. after device approval; forgot-password → code email → reset → login with new password; forgot-password for a flagged account sends nothing. Same steps as local `l5a-e2e.mjs` (42/42 on 2026-12-25) | all pass; edge logs `login_notification_email_sent`, no `*_failed` | per step above |

Order matters: Laravel before frontend (old Laravel rejects the new page); prerequisites before REG migrations; Edge
Functions after migrations (they need the new columns); hook after migration 202612250001 (function must exist). Sign-ups OFF
at the same time as step 6 (audit 2026-12-25): the OLD register page still uses public sign-up for Existing Client,
so switching sign-ups off earlier breaks Existing Client registration until the new frontend is live.

## Implementation (2026-12-24)
**Workflow now (both tabs):** register without a password → Pending → administrator approves (New Client: Laravel
registration approval; Existing Client: Users page approve) → administrator sends the set-password invitation (New
Client: "Approve & send access" as before; Existing Client: Users → Manage → "Send set-password invitation") → client
creates the password on `/invite` (single-use, 7-day token) → login.

**d:\aiptconnect**
- `frontend/app/register/page.tsx`: no password fields/rules on either tab; note "After your registration is approved,
  you will receive an invitation to create your password."; Existing Client posts to the new route (no `signUp()`);
  an expired/used claim reopens the verification window.
- `frontend/app/api/auth/existing-client-register/route.ts` (new): rate limited, Zod; checks the claim (email, open,
  not expired; company name from the claim), refuses an existing email, `auth.admin.createUser` with NO password,
  `email_confirm: true` (email proven by the invitation code), same metadata as before.
- `frontend/app/api/auth/client-register/route.ts` + `src/lib/laravel-api.ts`: no password accepted or forwarded.
- `frontend/app/invite/page.tsx`: shared rules (`password-rules.ts`: 8–255, letters/numbers/symbols, not name/email),
  Confirm password in the same box with the same Show/Hide, errors under each field, server password error under Password.
- `frontend/app/users/page.tsx` + `src/lib/admin-users.ts`: "Password not set" label; "Send set-password invitation"
  (approved client, no password, has company) via existing `/api/invitation/create`; approval notice says the next step.
  Status of the link: Invitations tab (pending / accepted / expired / revoked) + Resend.
- `frontend/app/api/auth/forgot-password/route.ts`, `reset-password/route.ts`, `src/lib/auth/password-recovery.ts`:
  accounts without a password get no recovery code / reset (same neutral answers).
- `backend/supabase/functions/invite-user/index.ts`: accept uses the shared rules (server) incl. name/email; existing
  account → only if approved active client of the same company with no password (`canSetFirstPassword`), invitation
  claimed first (conditional update), then `updateUserById` (rolled back on failure), audit row; create/resend refuse
  any other existing account (`account_exists`).
- `backend/supabase/functions/_shared/password-rules.ts` (new): Deno copy of the shared rules (parity checked).
- `backend/supabase/functions/users/index.ts`: list adds `password_set` (one RPC call, no N+1).
- Migrations (prepared only): `202612240001_existing_client_registration_pending.sql`,
  `202612240002_auth_user_has_password.sql`. `frontend/src/lib/supabase/database.types.ts`: the 2 new functions.
- `frontend/src/lib/auth/password-rules.test.ts` (new, Vitest; Vitest cannot run in this repo today, see tests).

**D:\AIPT**
- `Modules/ClientPortal/Support/ClientRegistrationRules.php`: no password fields/rules (unused helper removed).
- `Modules/ClientPortal/Services/RegistrationApprovalService.php`: stores `Hash::make(bin2hex(random_bytes(64)))`.
- `tests/Feature/ExternalClientPortalAuthTest.php`, `tests/Feature/ClientRegistrationApprovalTest.php`: updated.

**Tests run (actual results)**
- Laravel: `php artisan test` on the 2 registration/approval files → 44 passed (359 assertions).
- Frontend: `tsc --noEmit` → 0 errors.
- ESLint: NOT run — the repo has no ESLint config (`next lint` asks to create one interactively).
- Vitest: cannot run in this repo (even a 1-line test fails: `@vitest/runner` missing from node_modules).
  Same password-rule parity checks run with Node 24 instead → 87 checks, 0 failed.
- Edge Functions: no Deno CLI; TypeScript syntax check of invite-user, users, _shared/password-rules → OK.
- NOT run yet (need the migrations on the local stack): both registration flows end to end, approval, invitation
  send/resend, /invite for new + existing accounts, expired/invalid tokens, duplicate prevention, login before/after.

**Approval email (user decision 2026-12-24):** `users` Edge Function approve no longer sends "Login to Your Account"
to an account without a password (returns `password_setup_required: true`); its only email is the set-password invitation.

**Local test run 2026-12-24 — BLOCKED (stopped as instructed, nothing applied):** `aipt-local` verified local (DB container
port 54322, API 127.0.0.1:54321, frontend `.env.development.local` -> http://127.0.0.1:54321, Laravel 127.0.0.1:8000 + local
MySQL; functions dir is a symlink to this repo). Before applying, `psql -c "select 1"` in `supabase_db_aipt-local` timed out
(25 s). DB log: checkpoint started 14:02:28 UTC never completed, cron stopped after 13:59; `walwriter` (pid 122) in state
`D` (uninterruptible disk I/O) for hours. Migrations NOT applied; no tests run against the DB.

**Open items**
1. (done 2026-12-25) Local DB recovered after a Windows restart; migrations applied locally; 48/48 end-to-end passed.
2. (done) approval email skipped for passwordless accounts.
3. (closed locally 2026-12-25) Supabase magic-link/recovery path: Custom Access Token hook (migration `202612250001`);
   must be ENABLED in the dashboard of the branch and of production after the migration, or the path stays open there.
5. Staging/production: migrations NOT applied; deploy plan (migrations, `login`, `invite-user`, `users` functions,
   frontend) needs your approval. Accounts registered as Existing Client before this release are not affected.
4. Laravel portal direct login: New Clients registered from now on have only the unusable hash in Laravel.

## Goal
Neither registration tab (New Client, Existing Client) asks for a password. Both need administrator approval. After
approval the administrator sends a set-password invitation (secure, single-use, expiring token); the client sets the
password on `/invite`; only then can they log in. No duplicate Supabase accounts. Keep both tabs, company verification,
`registration_claim_id`, approval/rejection/audit, the signed Laravel API and the invitation email infrastructure.

## Requirements (user spec, summary)
1. Audit first; present database/architecture changes before implementing.
2. Register page: remove Password/Confirm from both tabs; New Client → Laravel approval; Existing Client keeps
   verification, no browser `supabase.auth.signUp()` creating an active account, goes through approval.
3. `client-register` route: no password accepted or stored; rest unchanged.
4. Laravel: no password rules; no user-supplied password stored; pending records kept; approved registrations cannot
   log in until password setup; approval/rejection/audit/API unchanged; schema needs a value → propose safest option.
5. `/invite`: works for new accounts AND existing (approved, passwordless) accounts; single-use expiring token;
   mark accepted; no duplicates; retries safe; no invite before approval.
6. Password rules from `frontend/src/lib/auth/password-rules.ts` (8–255, letters+numbers+symbols, not name/email),
   confirm must match, errors beside fields, same visibility control on both fields.
7. Admin: view pending New/Existing registrations, review, approve/reject, send/resend invitation, see status.
8. No SMTP / unrelated email / other invitation workflow changes; never expose tokens or credentials.
9. Tests listed in the spec; only report what was actually run.
10. No unrelated changes, no production migrations/data changes, no deploy/push/commit.
11. Update `pm-lead.md` (append; it holds the user's other task text) with the results.

## Audit findings (2026-12-24)
- **New Client** → Laravel `POST /client/register` (password required, bcrypt in `portal_client_registrations.password`
  NOT NULL, copied to `portal_clients.password` NOT NULL on approval). Laravel tracks `invitation_status`
  (awaiting / sent / failed / account_exists / accepted). Admin invites from AIPTConnect
  (`/api/admin/laravel-registrations/{id}/invite` → `invite-user` create → `/invite?token=`), which creates the
  Supabase account on accept. This path already matches the target, except the registration password.
- **Existing Client** → `/join?token=` (company invitation) → verify → browser `supabase.auth.signUp(email, password)`
  → trigger `handle_new_user_profile` (latest: `202612220001_profile_trigger_address_default.sql`) makes the profile
  **active** at once (since `202611200010_invited_client_status_active.sql`) and consumes the claim + company invitation.
- The approval path for **pending** existing-company accounts still exists: `users` Edge Function approve →
  `ensureClientForApprovedUser` → RPC `approve_existing_client_registration` (checks the consumed claim belongs to the user).
- `invite-user` **create** and **accept** both refuse an email that already has an account (`account_exists`); accept
  checks only `password.length >= 8`.
- `/invite` page copies the password rules (missing 255 max and name/email rule).
- Staging `ebaduymzezrmqlzmobkq` is marked "do NOT write" in PROGRESS.md → no writable test database today.

## Proposed design (needs approval)
**New Client**
- Register page + `client-register` route: drop password fields.
- Laravel: drop password rules; `submit()` stores `Hash::make(Str::random(64))` (never kept, never emailed) — no schema
  change. Approval unchanged (random hash copied to `portal_clients`, so the Laravel portal login cannot be used).

**Existing Client**
- New server route `POST /api/auth/existing-client-register` (rate limited, Zod): checks the verified claim, then
  `auth.admin.createUser` **without a password** and with the same metadata as today (`registration_type`,
  `registration_claim_id`, name, phone, country, address). The register page calls it instead of `signUp()`.
- Migration (new, idempotent): trigger existing-company branch → profile `pending` (status pending, approval pending,
  membership pending) instead of active; claim + company invitation still consumed and tied to the user.
- Approval: existing Users page approve → existing `approve_existing_client_registration` (unchanged).

**Set-password invitation (both)**
- Migration: SECURITY DEFINER RPC `auth_user_has_password(p_user_id)` (service_role only).
- `invite-user` create: allow an existing account ONLY when it is an approved client of the same `client_id` with no
  password; otherwise still `account_exists`.
- `invite-user` accept: new account → unchanged; existing account → only the same check, then
  `auth.admin.updateUserById(password)`, no new account, profile not changed; mark invitation consumed. Server-side
  password rules = shared rules (copied to `_shared` for Deno, since the Edge Function cannot import from `frontend/`).
- Users page: "Send / resend set-password invitation" for approved existing-client accounts with no password; status
  from `user_invitations` (Sent / Accepted / Expired). New Client keeps the Laravel invitation status column.

**Invite page**: shared rules, Confirm field same box + eye, errors under each field.

## Open questions
1. Approve the design (2 migrations, `invite-user` changes, new route, Users page button)?
2. Where to test the migrations / Edge Function (staging is "do NOT write")? Options: a Supabase branch, allow writes
   to staging for this task, or write + unit-test only and you apply later.
3. Passwordless approved clients could also set a password with "Forgot password". Allow, or block until the invitation?
