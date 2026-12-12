-- L3a phase 1: administrator-confirmed links from a Supabase tenant (public.clients) to Laravel client records.
--
-- One link per tenant per department. Each department has its own Laravel client table:
--   trademark  -> Laravel clients.id
--   patent     -> Laravel pt_clients.id (projects via pt_clients_fks)
--   litigation -> Laravel li_clients.id
--
-- Rules:
--   * Only an active administrator can create, change or remove a link, and only through the RPCs below.
--   * A client reads only the links of its ONE approved membership (client_memberships), never via profiles.client_id.
--   * Browser roles have no insert/update/delete rights on the table.
--   * A Laravel client can belong to only one tenant per department.
--   * Every change writes one append-only audit_logs row in the same transaction.
--   * The server verifies the Laravel id against Laravel before calling save_client_laravel_link.
--
-- Idempotent. Test on a Supabase branch or local database first; never apply to production by hand.

-- ============================================================================
-- 1. Shared helper functions (SECURITY DEFINER, STABLE, empty search_path)
-- ============================================================================
create or replace function public.is_active_administrator()
returns boolean
language sql
stable
security definer
set search_path = ''
as $$
  select exists (
    select 1 from public.profiles p
    where p.id = (select auth.uid()) and p.role = 'administrator' and p.status = 'active'
  );
$$;

create or replace function public.is_active_staff()
returns boolean
language sql
stable
security definer
set search_path = ''
as $$
  select exists (
    select 1 from public.profiles p
    where p.id = (select auth.uid()) and p.role in ('administrator', 'sub_administrator') and p.status = 'active'
  );
$$;

-- The caller's tenant for client-side RLS. The AUTHORITATIVE source is client_memberships, not profiles.client_id:
--   * caller must be role 'client' with profile status 'active';
--   * caller must have EXACTLY ONE membership with status 'approved' (zero or several -> null -> no access);
--   * that company must not be soft-deleted and must have status 'Active' (an Inactive company gives no access).
-- profiles.client_id is deliberately ignored, so a conflicting profiles.client_id can never widen or change access.
-- Pending, rejected and suspended memberships never count.
create or replace function public.current_client_tenant_id()
returns uuid
language sql
stable
security definer
set search_path = ''
as $$
  with caller as (
    select p.id from public.profiles p
    where p.id = (select auth.uid()) and p.role = 'client' and p.status = 'active'
  ), approved as (
    select m.client_id from public.client_memberships m
    join caller on caller.id = m.user_id
    where m.status = 'approved'
  )
  select a.client_id
  from approved a
  join public.clients c on c.id = a.client_id and c.deleted_at is null and c.status = 'Active'
  where (select count(*) from approved) = 1;
$$;

revoke all on function public.is_active_administrator() from public, anon;
revoke all on function public.is_active_staff() from public, anon;
revoke all on function public.current_client_tenant_id() from public, anon;
grant execute on function public.is_active_administrator() to authenticated, service_role;
grant execute on function public.is_active_staff() to authenticated, service_role;
grant execute on function public.current_client_tenant_id() to authenticated, service_role;

-- ============================================================================
-- 2. Table
-- ============================================================================
create table if not exists public.client_laravel_links (
  id                  uuid primary key default gen_random_uuid(),
  tenant_id           uuid not null references public.clients(id) on delete restrict,
  department          text not null check (department in ('trademark', 'patent', 'litigation')),
  laravel_client_id   bigint not null check (laravel_client_id > 0),
  laravel_client_name text not null check (char_length(trim(laravel_client_name)) between 1 and 255),
  status              text not null default 'active' check (status in ('active', 'inactive')),
  confirmed_by        uuid not null references auth.users(id),
  confirmed_at        timestamptz not null default now(),
  created_at          timestamptz not null default now(),
  updated_at          timestamptz not null default now(),
  created_by          uuid references auth.users(id),
  updated_by          uuid references auth.users(id),
  deleted_at          timestamptz,
  deleted_by          uuid references auth.users(id),
  -- A live link is always active; a removed link is always inactive.
  constraint client_laravel_links_status_matches_deleted
    check ((deleted_at is null and status = 'active') or (deleted_at is not null and status = 'inactive'))
);

comment on table public.client_laravel_links is
  'L3a: administrator-confirmed link from a tenant to one Laravel client record per department. Write only via save/remove_client_laravel_link.';

-- One live link per tenant per department.
create unique index if not exists client_laravel_links_tenant_department_unique
  on public.client_laravel_links (tenant_id, department) where deleted_at is null;
-- One Laravel client belongs to only one tenant per department (prevents showing a client's data to a second company).
create unique index if not exists client_laravel_links_department_laravel_unique
  on public.client_laravel_links (department, laravel_client_id) where deleted_at is null;
-- Compound index starting with tenant_id for the client read path.
create index if not exists client_laravel_links_tenant_status_index
  on public.client_laravel_links (tenant_id, status) where deleted_at is null;

drop trigger if exists client_laravel_links_set_updated_at on public.client_laravel_links;
create trigger client_laravel_links_set_updated_at
  before update on public.client_laravel_links
  for each row execute procedure public.set_updated_at();

-- ============================================================================
-- 3. RLS: read-only for browser roles; no write policies at all
-- ============================================================================
alter table public.client_laravel_links enable row level security;

revoke all on table public.client_laravel_links from public, anon, authenticated;
grant select on table public.client_laravel_links to authenticated;
grant all on table public.client_laravel_links to service_role;

drop policy if exists client_laravel_links_staff_read on public.client_laravel_links;
create policy client_laravel_links_staff_read
  on public.client_laravel_links for select to authenticated
  using (deleted_at is null and (select public.is_active_staff()));

drop policy if exists client_laravel_links_client_read on public.client_laravel_links;
create policy client_laravel_links_client_read
  on public.client_laravel_links for select to authenticated
  using (
    deleted_at is null
    and status = 'active'
    and tenant_id = (select public.current_client_tenant_id())
  );

-- ============================================================================
-- 4. Write RPCs (administrator only, audited, atomic)
-- ============================================================================
create or replace function public.save_client_laravel_link(
  p_tenant_id           uuid,
  p_department          text,
  p_laravel_client_id   bigint,
  p_laravel_client_name text
) returns uuid
language plpgsql
security definer
set search_path = ''
as $$
declare
  v_actor   uuid := (select auth.uid());
  v_name    text := trim(coalesce(p_laravel_client_name, ''));
  v_current public.client_laravel_links;
  v_new     public.client_laravel_links;
begin
  if v_actor is null or not public.is_active_administrator() then
    raise exception 'Only an active administrator can link Laravel records.' using errcode = '42501';
  end if;
  if p_department is null or p_department not in ('trademark', 'patent', 'litigation') then
    raise exception 'Invalid department.' using errcode = '22023';
  end if;
  if p_laravel_client_id is null or p_laravel_client_id <= 0 then
    raise exception 'Invalid Laravel client id.' using errcode = '22023';
  end if;
  if char_length(v_name) not between 1 and 255 then
    raise exception 'Invalid Laravel client name.' using errcode = '22023';
  end if;

  -- Lock the tenant row so concurrent saves for one tenant run one at a time.
  perform 1 from public.clients c where c.id = p_tenant_id and c.deleted_at is null for update;
  if not found then
    raise exception 'Company not found.' using errcode = 'P0002';
  end if;

  select * into v_current
  from public.client_laravel_links l
  where l.tenant_id = p_tenant_id and l.department = p_department and l.deleted_at is null
  for update;

  if v_current.id is not null and v_current.laravel_client_id = p_laravel_client_id then
    return v_current.id; -- Already linked to this record: no change, no audit row.
  end if;

  if v_current.id is not null then
    update public.client_laravel_links
    set deleted_at = now(), deleted_by = v_actor, updated_by = v_actor, status = 'inactive'
    where id = v_current.id;
  end if;

  begin
    insert into public.client_laravel_links
      (tenant_id, department, laravel_client_id, laravel_client_name, confirmed_by, confirmed_at, created_by, updated_by)
    values
      (p_tenant_id, p_department, p_laravel_client_id, v_name, v_actor, now(), v_actor, v_actor)
    returning * into v_new;
  exception when unique_violation then
    raise exception 'This Laravel client is already linked to another company.' using errcode = '23505';
  end;

  insert into public.audit_logs (actor_id, entity_type, entity_id, action, before_data, after_data, tenant_id)
  values (
    v_actor, 'client_laravel_link', v_new.id,
    case when v_current.id is null then 'create' else 'update' end,
    case when v_current.id is null then null else to_jsonb(v_current) end,
    to_jsonb(v_new), p_tenant_id
  );

  return v_new.id;
end;
$$;

create or replace function public.remove_client_laravel_link(
  p_tenant_id  uuid,
  p_department text
) returns void
language plpgsql
security definer
set search_path = ''
as $$
declare
  v_actor   uuid := (select auth.uid());
  v_current public.client_laravel_links;
  v_removed public.client_laravel_links;
begin
  if v_actor is null or not public.is_active_administrator() then
    raise exception 'Only an active administrator can remove Laravel links.' using errcode = '42501';
  end if;
  if p_department is null or p_department not in ('trademark', 'patent', 'litigation') then
    raise exception 'Invalid department.' using errcode = '22023';
  end if;

  select * into v_current
  from public.client_laravel_links l
  where l.tenant_id = p_tenant_id and l.department = p_department and l.deleted_at is null
  for update;
  if v_current.id is null then
    raise exception 'Link not found.' using errcode = 'P0002';
  end if;

  update public.client_laravel_links
  set deleted_at = now(), deleted_by = v_actor, updated_by = v_actor, status = 'inactive'
  where id = v_current.id
  returning * into v_removed;

  insert into public.audit_logs (actor_id, entity_type, entity_id, action, before_data, after_data, tenant_id)
  values (v_actor, 'client_laravel_link', v_current.id, 'delete', to_jsonb(v_current), to_jsonb(v_removed), p_tenant_id);
end;
$$;

revoke all on function public.save_client_laravel_link(uuid, text, bigint, text) from public, anon;
revoke all on function public.remove_client_laravel_link(uuid, text) from public, anon;
grant execute on function public.save_client_laravel_link(uuid, text, bigint, text) to authenticated, service_role;
grant execute on function public.remove_client_laravel_link(uuid, text) to authenticated, service_role;
