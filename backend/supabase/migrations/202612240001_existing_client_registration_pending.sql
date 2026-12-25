-- Task REG (user decision 2026-12-24, Option B): Existing Client registrations need administrator approval again.
-- The register page no longer asks for a password; POST /api/auth/existing-client-register creates the auth user
-- WITHOUT a password. This trigger still checks and consumes the verified company-invitation claim (unchanged), but
-- the profile now starts 'pending' (cannot log in) instead of 'active' (202611200010 made it active at sign-up).
-- The administrator approves it with the existing Users approval (users Edge Function -> RPC
-- approve_existing_client_registration, which sets the profile active and the membership approved), then sends the
-- set-password invitation (/invite). Same body as 202612220001 except the existing_company profile/membership status.
-- REQUIRED with this migration: Supabase Auth public sign-ups OFF (Dashboard -> Authentication -> Sign In / Providers
-- -> "Allow new users to sign up" off; local config auth.enable_signup = false). Otherwise a direct public sign-up with
-- a claim id and a self-chosen password would create a pending account that skips /invite. (A trigger check is not
-- possible: Supabase Auth writes app_metadata AFTER the insert, so the trigger cannot see the server's flag.)
-- Self-registered and invited (invite-user accept) users are unchanged. Idempotent (create or replace).
-- No table, column, policy or data change; existing profiles are not touched.

create or replace function public.handle_new_user_profile()
returns trigger
language plpgsql
security definer
set search_path = public
as $$
declare
  registration_type text := coalesce(new.raw_user_meta_data ->> 'registration_type', 'new_company');
  claim_id uuid;
  claim public.client_registration_claims;
  invitation public.client_invitations;
  now_at timestamptz := now();
  phone_val text;
  address_val text;
begin
  phone_val  := nullif(trim(coalesce(new.raw_user_meta_data ->> 'phone', '')), '');
  address_val := nullif(trim(coalesce(new.raw_user_meta_data ->> 'address', '')), '');

  if registration_type = 'existing_company' then
    claim_id := nullif(new.raw_user_meta_data ->> 'registration_claim_id', '')::uuid;
    select * into claim from public.client_registration_claims
      where id = claim_id and email = lower(trim(new.email)) for update;
    if claim.id is null or claim.consumed_at is not null or claim.expires_at <= now_at then
      raise exception 'The verified invitation claim is invalid or expired.';
    end if;
    select * into invitation from public.client_invitations
      where id = claim.invitation_id and client_id = claim.client_id and email = claim.email for update;
    if invitation.id is null or invitation.consumed_at is not null
       or invitation.revoked_at is not null or invitation.expires_at <= now_at then
      raise exception 'The client invitation is invalid or expired.';
    end if;
    if not exists (select 1 from public.clients where id = claim.client_id and status = 'Active' and deleted_at is null) then
      raise exception 'The invited client is not active.';
    end if;

    -- Pending until an administrator approves it (REG): cannot log in; no password exists yet either.
    insert into public.profiles (id, full_name, company_name, logo_url, role, client_id, phone, address, max_devices, status, approval_status, account_status)
    values (
      new.id,
      coalesce(new.raw_user_meta_data ->> 'full_name', ''),
      coalesce(new.raw_user_meta_data ->> 'company_name', ''),
      null,
      'client',
      claim.client_id,
      phone_val,
      coalesce(address_val, ''),
      coalesce(invitation.max_devices, 1),
      'pending',
      'pending',
      'active'
    )
    on conflict (id) do update set
      full_name    = excluded.full_name,
      company_name = excluded.company_name,
      client_id    = excluded.client_id,
      phone        = coalesce(excluded.phone, profiles.phone),
      address      = coalesce(nullif(excluded.address, ''), profiles.address),
      max_devices  = excluded.max_devices,
      status       = 'pending',
      approval_status = 'pending';

    insert into public.client_memberships (client_id, user_id, membership_role, status)
    values (claim.client_id, new.id, 'company_admin', 'pending')
    on conflict (client_id, user_id) do update set status = 'pending';

    update public.client_registration_claims set consumed_at = now_at, claimed_by = new.id where id = claim.id;
    update public.client_invitations set consumed_at = now_at, claimed_by = new.id where id = invitation.id;
  else
    -- Self-registered → status = 'pending', needs admin approval
    insert into public.profiles (id, full_name, company_name, logo_url, role, phone, address)
    values (
      new.id,
      coalesce(new.raw_user_meta_data ->> 'full_name', ''),
      coalesce(new.raw_user_meta_data ->> 'company_name', ''),
      null,
      'client',
      phone_val,
      coalesce(address_val, '')
    )
    on conflict (id) do update set
      full_name    = excluded.full_name,
      company_name = excluded.company_name,
      logo_url     = excluded.logo_url,
      phone        = coalesce(excluded.phone, profiles.phone),
      address      = coalesce(nullif(excluded.address, ''), profiles.address);
  end if;
  return new;
end;
$$;
