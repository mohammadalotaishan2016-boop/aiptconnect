-- Client login username (user decision 2026-12-23): clients may log in to /login with their email OR the
-- username they chose when registering. The current Laravel no longer shares client usernames, so the username
-- is kept here:
--   * profiles.username may now be set for client accounts too (it was staff only: profiles_username_staff_only).
--     Same format and the same unique index as before, so one username belongs to one account across all roles.
--   * user_invitations.username carries the registration username from "Approve & send access" to the profile
--     when the invited client accepts (invite-user `accept`).
-- Idempotent: safe to run more than once.

alter table public.profiles drop constraint if exists profiles_username_staff_only;

comment on column public.profiles.username is
  'Optional login username (any role). Lowercase, unique. Staff: set by administrators. Clients: copied from the registration on invitation accept, or set by administrators.';

alter table public.user_invitations add column if not exists username text;

do $$
begin
  if not exists (select 1 from pg_constraint where conname = 'user_invitations_username_format' and conrelid = 'public.user_invitations'::regclass) then
    alter table public.user_invitations
      add constraint user_invitations_username_format
      check (username is null or (username ~ '^[a-z0-9_-]{3,64}$'));
  end if;
end $$;

comment on column public.user_invitations.username is
  'Login username for the invited account (clients: from the approved registration). Copied to profiles.username on accept when still free.';
