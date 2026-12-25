# L5a / REG production pre-flight (read-only)

Runbook step −1 in `docs/tasks/REG-register-no-password.md`. Target: production `davupzevvsngppcrynoj`.
Nothing here changes production. Output shows only names, versions or true/false, never secret values.
Never paste tokens or keys into chat.

## 1. Database: run in the SQL Editor of project `davupzevvsngppcrynoj`

All `SELECT`. One row per check, `ok` = true or false.

```sql
-- L5a read-only production check (davupzevvsngppcrynoj). SELECT only.
with fn as (
  select p.proname, pg_get_functiondef(p.oid) as body
  from pg_proc p join pg_namespace n on n.oid = p.pronamespace
  where n.nspname = 'public'
    and p.proname in ('handle_new_user_profile','auth_user_has_password','auth_users_without_password',
                      'password_setup_access_token_hook','bootstrap_admin_username')
)
select 'migration ' || v as check_name,
       exists (select 1 from supabase_migrations.schema_migrations where version = v) as ok
from unnest(array['202612120001','202612200001','202612200002','202612220001','202612230001',
                  '202612230002','202612240001','202612240002','202612250001']) as v
union all select 'table client_laravel_links',        to_regclass('public.client_laravel_links') is not null
union all select 'column profiles.username',          exists (select 1 from information_schema.columns where table_schema='public' and table_name='profiles' and column_name='username')
union all select 'column user_invitations.username',  exists (select 1 from information_schema.columns where table_schema='public' and table_name='user_invitations' and column_name='username')
union all select 'column user_invitations.full_name', exists (select 1 from information_schema.columns where table_schema='public' and table_name='user_invitations' and column_name='full_name')
union all select 'fn bootstrap_admin_username',       exists (select 1 from fn where proname='bootstrap_admin_username')
union all select 'fn auth_user_has_password',         exists (select 1 from fn where proname='auth_user_has_password')
union all select 'fn auth_users_without_password',    exists (select 1 from fn where proname='auth_users_without_password')
union all select 'fn password_setup_access_token_hook', exists (select 1 from fn where proname='password_setup_access_token_hook')
union all select 'trigger has address fix',           coalesce((select body like '%coalesce(address_val, '''')%' from fn where proname='handle_new_user_profile'), false)
union all select 'trigger has REG existing_company pending', coalesce((select body like '%existing_company%' from fn where proname='handle_new_user_profile'), false)
union all select 'hook executable by supabase_auth_admin',
  case when exists (select 1 from fn where proname='password_setup_access_token_hook')
       then has_function_privilege('supabase_auth_admin','public.password_setup_access_token_hook(jsonb)','execute') else false end;
```

## 2. Supabase functions, secrets and Auth settings (PowerShell)

Needs a personal access token in `$env:SUPABASE_ACCESS_TOKEN`.

```powershell
$ref = "davupzevvsngppcrynoj"
$h = @{ Authorization = "Bearer $env:SUPABASE_ACCESS_TOKEN" }

# Edge Functions: version, verify_jwt, last deploy
foreach ($f in "login","invite-user","users","company-registration") {
  $r = Invoke-RestMethod "https://api.supabase.com/v1/projects/$ref/functions/$f" -Headers $h
  "{0,-21} v{1,-4} verify_jwt={2,-5} updated={3}" -f $r.slug, $r.version, $r.verify_jwt, [DateTimeOffset]::FromUnixTimeMilliseconds($r.updated_at).UtcDateTime
}

# Secret NAMES only (no values)
$names = (Invoke-RestMethod "https://api.supabase.com/v1/projects/$ref/secrets" -Headers $h).name
"SMTP_HOST","SMTP_PORT","SMTP_USER","SMTP_PASS","SMTP_ADMIN_EMAIL","SMTP_SENDER_NAME","APP_URL","SES_FROM_EMAIL" |
  ForEach-Object { "{0,-18} {1}" -f $_, ($(if ($names -contains $_) { "set" } else { "MISSING" })) }

# Auth settings (selected fields only; no password, no SMTP user)
$a = Invoke-RestMethod "https://api.supabase.com/v1/projects/$ref/config/auth" -Headers $h
[pscustomobject]@{
  smtp_host                 = $a.smtp_host
  smtp_port                 = $a.smtp_port
  smtp_admin_email          = $a.smtp_admin_email
  rate_limit_email_sent     = $a.rate_limit_email_sent
  magic_link_has_token      = [bool]($a.mailer_templates_magic_link_content -match '\{\{\s*\.Token\s*\}\}')
  disable_signup            = $a.disable_signup
  hook_access_token_enabled = $a.hook_custom_access_token_enabled
  hook_access_token_uri     = $a.hook_custom_access_token_uri
  site_url                  = $a.site_url
} | Format-List
```

## 3. Amplify: `CLIENT_LOGIN_AUTHORITY` only

Run in the terminal where `aws login` works (Claude's shell cannot finish `aws login` on this PC).
Add `--region <region>` if needed.

```powershell
aws sts get-caller-identity --query Arn --output text
aws amplify get-app --app-id d3b61jf52kyhu2 --query "app.environmentVariables.CLIENT_LOGIN_AUTHORITY"
aws amplify get-branch --app-id d3b61jf52kyhu2 --branch-name main --query "branch.environmentVariables.CLIENT_LOGIN_AUTHORITY"
```

## 4. Laravel production (aipterp.com)

Unsigned GET: cannot change anything. **404** = route missing; **401 / 403 / 405** = deployed.
All four were 404 on 2026-12-25.

```powershell
curl.exe -s -o NUL -w "register: %{http_code}`n" https://aipterp.com/api/external/client/register
curl.exe -s -o NUL -w "pending:  %{http_code}`n" https://aipterp.com/api/external/client/registrations/pending
```

## Ready for deploy when

| Check | Expected |
|---|---|
| Migrations / columns / functions / trigger | all `true` after runbook steps 2–3 (`202612220001` may stay `false`: 202612240001 contains the same address fix) |
| `invite-user` `verify_jwt` | `False` |
| `login`, `users`, `company-registration` | redeployed from the merged commit (newer version and date) |
| SMTP secrets / `APP_URL` | all `set` |
| `smtp_host` | `email-smtp.eu-north-1.amazonaws.com` |
| `magic_link_has_token` | `True` (otherwise the reset email has no six-digit code) |
| `hook_access_token_enabled` / `disable_signup` | both `True`, switched on together with the frontend merge (runbook steps 5–6) |
| `CLIENT_LOGIN_AUTHORITY` | `null` or `supabase` (`laravel` = no "Successful login" email) |
| Laravel register / pending | 401, 403 or 405 (not 404) |
