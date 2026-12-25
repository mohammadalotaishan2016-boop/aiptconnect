-- Task REG: Supabase Auth "Custom Access Token" hook. An account created by the Existing Client registration has no
-- usable password until the client accepts the set-password invitation (/invite); the server marks it with
-- app_metadata.password_setup_required = true (service role only) and invite-user accept clears it.
-- While the flag is set, Supabase Auth issues NO token for any method except password: magic link, email OTP, recovery
-- link, token refresh, etc. are refused, so the account cannot get a session outside the invitation workflow (it could
-- otherwise set its own password with that session). Password sign-in still reaches the `login` Edge Function, which
-- answers with the friendly "create your password with the invitation" message (the account has no known password).
-- No email, SMTP or template change. No table read, no table/column/policy change. Idempotent.
-- Enable after applying: Dashboard -> Authentication -> Hooks -> Customize Access Token (JWT) Claims ->
--   Postgres function public.password_setup_access_token_hook
-- (local CLI config: auth.hook.custom_access_token { enabled: true, uri: "pg-functions://postgres/public/password_setup_access_token_hook" }).

create or replace function public.password_setup_access_token_hook(event jsonb)
returns jsonb
language plpgsql
stable
set search_path = ''
as $$
begin
  if coalesce(event #>> '{claims,app_metadata,password_setup_required}', '') = 'true'
     and coalesce(event ->> 'authentication_method', '') <> 'password' then
    return jsonb_build_object(
      'error', jsonb_build_object(
        'http_code', 403,
        'message', 'Create your password with the invitation email from your administrator, then sign in.'
      )
    );
  end if;
  return event;
end;
$$;

revoke all on function public.password_setup_access_token_hook(jsonb) from public, anon, authenticated;
grant usage on schema public to supabase_auth_admin;
grant execute on function public.password_setup_access_token_hook(jsonb) to supabase_auth_admin;

comment on function public.password_setup_access_token_hook(jsonb) is
  'Supabase Auth custom access token hook: no token except password sign-in while app_metadata.password_setup_required is true (task REG).';
