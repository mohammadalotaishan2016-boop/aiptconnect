-- L4b: one-off step to give the FIRST administrator a login username.
--
-- Nobody can set their own username (users Edge Function / /users page), so with a single administrator no one
-- could give that administrator one. This function closes that gap ONCE:
--   * service_role only (run from the server-side script frontend/scripts/bootstrap-admin-username.mjs,
--     which also checks the name against Laravel client portal usernames first);
--   * works only while NO administrator has a username yet; afterwards it refuses, and the normal
--     administrator-only /users flow applies;
--   * target must be an ACTIVE administrator; format / uniqueness are enforced by the profiles constraints;
--   * writes one audit_logs row (actor = the administrator, source = bootstrap_admin_username).
--
-- Idempotent. Test on a Supabase branch or local database first; never apply to production by hand.

create or replace function public.bootstrap_admin_username(p_email text, p_username text)
returns text
language plpgsql
volatile
security definer
set search_path = ''
as $$
declare
  v_id uuid;
  v_username text := lower(btrim(coalesce(p_username, '')));
begin
  if exists (select 1 from public.profiles where role = 'administrator' and username is not null) then
    raise exception 'An administrator already has a username. Use the Users page (another administrator sets it).'
      using errcode = 'P0001';
  end if;

  select p.id into v_id
  from auth.users u
  join public.profiles p on p.id = u.id
  where lower(u.email) = lower(btrim(coalesce(p_email, '')))
    and p.role = 'administrator'
    and p.status = 'active';

  if v_id is null then
    raise exception 'No active administrator has that email.' using errcode = 'P0002';
  end if;

  -- profiles_username_format / profiles_username_key reject a bad or taken name.
  update public.profiles set username = v_username where id = v_id;

  insert into public.audit_logs (actor_id, entity_type, entity_id, action, before_data, after_data)
  values (v_id, 'user_account', v_id, 'update', jsonb_build_object('username', null),
          jsonb_build_object('username', v_username, 'source', 'bootstrap_admin_username'));

  return v_username;
end;
$$;

revoke all on function public.bootstrap_admin_username(text, text) from public, anon, authenticated;
grant execute on function public.bootstrap_admin_username(text, text) to service_role;

comment on function public.bootstrap_admin_username(text, text) is
  'L4b one-off: sets the first administrator''s login username (service_role only; refuses once any administrator has one).';
