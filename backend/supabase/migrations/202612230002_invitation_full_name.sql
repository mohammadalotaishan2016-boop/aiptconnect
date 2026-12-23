-- Invitation full name (user decision 2026-12-23): "Approve & send access" keeps the registration's contact person
-- on the invitation so the /invite page can fill in "Full name" (the client can still change it before accepting).
-- Idempotent: safe to run more than once.

alter table public.user_invitations add column if not exists full_name text;

do $$
begin
  if not exists (select 1 from pg_constraint where conname = 'user_invitations_full_name_length' and conrelid = 'public.user_invitations'::regclass) then
    alter table public.user_invitations
      add constraint user_invitations_full_name_length
      check (full_name is null or char_length(full_name) <= 255);
  end if;
end $$;

comment on column public.user_invitations.full_name is
  'Suggested full name for the invited account (clients: the registration contact person). Prefills /invite.';
