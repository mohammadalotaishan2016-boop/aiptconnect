-- Task REG: true when the auth user has a usable password. Accounts created by the Existing Client registration
-- (/api/auth/existing-client-register) have none until the client accepts the set-password invitation (/invite).
-- Supabase Auth stores a random hash even when an account is created without a password, so the server marks those
-- accounts with app_metadata.password_setup_required = true (app_metadata is writable only with the service role;
-- users cannot change it). invite-user accept clears the flag when it sets the password.
-- Used by the server only (service_role):
--   * invite-user create/accept: an existing account may receive / use a set-password invitation only while it has no
--     password (plus approved client of the same company) -> no duplicate account, no password overwrite.
--   * /api/auth/forgot-password and /api/auth/reset-password: no recovery code for an account without a password
--     (initial setup must go through the invitation).
--   * users Edge Function: "Password not set" label, no "Login to Your Account" email on approval.
-- Never returns the hash. Idempotent. No table, column, policy or data change.

create or replace function public.auth_user_has_password(p_user_id uuid)
returns boolean
language sql
stable
security definer
set search_path = ''
as $$
  select exists (
    select 1 from auth.users u
    where u.id = p_user_id
      and u.encrypted_password is not null
      and u.encrypted_password <> ''
      and (u.raw_app_meta_data ->> 'password_setup_required') is distinct from 'true'
  );
$$;

revoke all on function public.auth_user_has_password(uuid) from public, anon, authenticated;
grant execute on function public.auth_user_has_password(uuid) to service_role;

comment on function public.auth_user_has_password(uuid) is
  'True when the auth user has a usable password: a hash exists and app_metadata.password_setup_required is not true. Never returns the hash. Service role only (task REG).';

-- Users page (users Edge Function list, one query, no N+1): ids of accounts that have no password yet, so the
-- administrator sees "Password not set" and the "Send set-password invitation" button. Ids only, never a hash.
create or replace function public.auth_users_without_password()
returns setof uuid
language sql
stable
security definer
set search_path = ''
as $$
  select u.id from auth.users u
  where u.encrypted_password is null
     or u.encrypted_password = ''
     or (u.raw_app_meta_data ->> 'password_setup_required') = 'true';
$$;

revoke all on function public.auth_users_without_password() from public, anon, authenticated;
grant execute on function public.auth_users_without_password() to service_role;

comment on function public.auth_users_without_password() is
  'Ids of auth users without a usable password (Existing Client registrations before /invite). Service role only (task REG).';
