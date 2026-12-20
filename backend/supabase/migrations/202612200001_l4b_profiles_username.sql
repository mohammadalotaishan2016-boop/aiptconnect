-- L4b: optional login username for staff accounts (administrator, sub_administrator).
--
-- /login accepts an email or a username. Client usernames live in Laravel (portal_clients.username);
-- staff usernames live here. The server resolves a staff username to the account's email and signs in
-- with the existing Supabase login (lockout, status, device limit unchanged).
--
-- Rules:
--   * Optional (null = no username; the account logs in with its email).
--   * Stored lowercase; same characters as Laravel portal usernames (letters, numbers, dash, underscore).
--   * Unique (case-insensitive, lowercase storage).
--   * Staff roles only: a client account cannot have one (clients use their Laravel username).
--   * Set only by an active administrator through the users Edge Function (service role). Browser roles have
--     no UPDATE policy on profiles, so nobody can set or change it directly, including their own.
--
-- Idempotent. Test on a Supabase branch or local database first; never apply to production by hand.

alter table public.profiles add column if not exists username text;

comment on column public.profiles.username is
  'Optional staff login username (administrator / sub_administrator only). Lowercase, unique. Set by administrators via the users Edge Function.';

do $$
begin
  if not exists (select 1 from pg_constraint where conname = 'profiles_username_format' and conrelid = 'public.profiles'::regclass) then
    alter table public.profiles
      add constraint profiles_username_format
      check (username is null or (username ~ '^[a-z0-9_-]{3,64}$'));
  end if;

  if not exists (select 1 from pg_constraint where conname = 'profiles_username_staff_only' and conrelid = 'public.profiles'::regclass) then
    alter table public.profiles
      add constraint profiles_username_staff_only
      check (username is null or role in ('administrator', 'sub_administrator'));
  end if;
end
$$;

create unique index if not exists profiles_username_key
  on public.profiles (username)
  where username is not null;
