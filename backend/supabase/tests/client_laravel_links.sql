-- L3a phase 1 regression: client_laravel_links table, helpers, RLS and write RPCs.
-- Transaction-only: everything runs inside BEGIN ... ROLLBACK and leaves no records behind.
-- Run as the database owner (postgres) on a Supabase branch or a local database. Never on production.
BEGIN;

-- ---------------------------------------------------------------------------
-- Fixtures (fixed ids so every section can refer to them)
-- ---------------------------------------------------------------------------
INSERT INTO auth.users (id, email, aud, role) VALUES
  ('a0000000-0000-4000-8000-000000000001', 'l3a-admin@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000002', 'l3a-admin-suspended@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000003', 'l3a-subadmin@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000004', 'l3a-client1@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000005', 'l3a-client2@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000006', 'l3a-client-pending@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000007', 'l3a-client-no-membership@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000008', 'l3a-client-two-approved@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000009', 'l3a-client-profile-conflict@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-00000000000a', 'l3a-client-membership-pending@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-00000000000b', 'l3a-client-membership-suspended@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-00000000000c', 'l3a-client-membership-rejected@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-00000000000d', 'l3a-client-approved-plus-pending@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-00000000000e', 'l3a-client-deleted-company@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-00000000000f', 'l3a-client-suspended-user@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000010', 'l3a-client-deactivated-user@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000011', 'l3a-client-locked-user@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000012', 'l3a-client-deleted-user@test.invalid', 'authenticated', 'authenticated'),
  ('a0000000-0000-4000-8000-000000000013', 'l3a-client-inactive-company@test.invalid', 'authenticated', 'authenticated');

INSERT INTO public.clients (id, company_name, email, phone, client_type, address, country_id, deleted_at) VALUES
  ('c0000000-0000-4000-8000-000000000001', 'L3A Tenant One', 't1@test.invalid', '+000 1', 'Corporate', 'Address one', (SELECT id FROM public.countries WHERE deleted_at IS NULL LIMIT 1), NULL),
  ('c0000000-0000-4000-8000-000000000002', 'L3A Tenant Two', 't2@test.invalid', '+000 2', 'Corporate', 'Address two', (SELECT id FROM public.countries WHERE deleted_at IS NULL LIMIT 1), NULL),
  ('c0000000-0000-4000-8000-000000000003', 'L3A Deleted Tenant', 't3@test.invalid', '+000 3', 'Corporate', 'Address three', (SELECT id FROM public.countries WHERE deleted_at IS NULL LIMIT 1), now());
INSERT INTO public.clients (id, company_name, email, phone, client_type, address, country_id, status) VALUES
  ('c0000000-0000-4000-8000-000000000004', 'L3A Inactive Tenant', 't4@test.invalid', '+000 4', 'Corporate', 'Address four', (SELECT id FROM public.countries WHERE deleted_at IS NULL LIMIT 1), 'Inactive');

INSERT INTO public.profiles (id, full_name, company_name, address, role, status, client_id) VALUES
  ('a0000000-0000-4000-8000-000000000001', 'Admin', 'AIPT', 'n/a', 'administrator', 'active', NULL),
  ('a0000000-0000-4000-8000-000000000002', 'Suspended Admin', 'AIPT', 'n/a', 'administrator', 'suspended', NULL),
  ('a0000000-0000-4000-8000-000000000003', 'Sub Admin', 'AIPT', 'n/a', 'sub_administrator', 'active', NULL),
  ('a0000000-0000-4000-8000-000000000004', 'Client One', 'L3A Tenant One', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000001'),
  ('a0000000-0000-4000-8000-000000000005', 'Client Two', 'L3A Tenant Two', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000002'),
  ('a0000000-0000-4000-8000-000000000006', 'Pending Client', 'L3A Tenant One', 'n/a', 'client', 'pending', 'c0000000-0000-4000-8000-000000000001'),
  -- profiles.client_id below is deliberately misleading for some users: only client_memberships may decide the tenant.
  ('a0000000-0000-4000-8000-000000000007', 'No Membership', 'L3A Tenant One', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000001'),
  ('a0000000-0000-4000-8000-000000000008', 'Two Approved', 'L3A Tenant One', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000001'),
  ('a0000000-0000-4000-8000-000000000009', 'Profile Conflict', 'L3A Tenant Two', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000002'),
  ('a0000000-0000-4000-8000-00000000000a', 'Membership Pending', 'L3A Tenant One', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000001'),
  ('a0000000-0000-4000-8000-00000000000b', 'Membership Suspended', 'L3A Tenant One', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000001'),
  ('a0000000-0000-4000-8000-00000000000c', 'Membership Rejected', 'L3A Tenant One', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000001'),
  ('a0000000-0000-4000-8000-00000000000d', 'Approved Plus Pending', 'L3A Tenant Two', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000002'),
  ('a0000000-0000-4000-8000-00000000000e', 'Deleted Company', 'L3A Tenant One', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000001'),
  -- Approved membership, but the USER is not active.
  ('a0000000-0000-4000-8000-00000000000f', 'Suspended User', 'L3A Tenant One', 'n/a', 'client', 'suspended', 'c0000000-0000-4000-8000-000000000001'),
  ('a0000000-0000-4000-8000-000000000010', 'Deactivated User', 'L3A Tenant One', 'n/a', 'client', 'deactivated', 'c0000000-0000-4000-8000-000000000001'),
  ('a0000000-0000-4000-8000-000000000011', 'Locked User', 'L3A Tenant One', 'n/a', 'client', 'locked', 'c0000000-0000-4000-8000-000000000001'),
  ('a0000000-0000-4000-8000-000000000012', 'Deleted User', 'L3A Tenant One', 'n/a', 'client', 'deleted', 'c0000000-0000-4000-8000-000000000001'),
  -- Active user, approved membership, but the only company is Inactive (profiles.client_id points at an Active company).
  ('a0000000-0000-4000-8000-000000000013', 'Inactive Company', 'L3A Inactive Tenant', 'n/a', 'client', 'active', 'c0000000-0000-4000-8000-000000000001')
ON CONFLICT (id) DO UPDATE SET role = excluded.role, status = excluded.status, client_id = excluded.client_id;

-- Authoritative tenant source: client_memberships.
INSERT INTO public.client_memberships (client_id, user_id, membership_role, status) VALUES
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-000000000004', 'company_admin', 'approved'), -- client 1 -> T1
  ('c0000000-0000-4000-8000-000000000002', 'a0000000-0000-4000-8000-000000000005', 'company_admin', 'approved'), -- client 2 -> T2
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-000000000006', 'company_admin', 'approved'), -- pending profile
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-000000000008', 'member', 'approved'),        -- two approved
  ('c0000000-0000-4000-8000-000000000002', 'a0000000-0000-4000-8000-000000000008', 'member', 'approved'),
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-000000000009', 'member', 'approved'),        -- profile says T2, membership T1
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-00000000000a', 'member', 'pending'),
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-00000000000b', 'member', 'suspended'),
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-00000000000c', 'member', 'rejected'),
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-00000000000d', 'member', 'approved'),        -- one approved (T1) ...
  ('c0000000-0000-4000-8000-000000000002', 'a0000000-0000-4000-8000-00000000000d', 'member', 'pending'),         -- ... plus one pending (T2)
  ('c0000000-0000-4000-8000-000000000003', 'a0000000-0000-4000-8000-00000000000e', 'member', 'approved'),       -- only company is deleted
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-00000000000f', 'member', 'approved'),       -- suspended user
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-000000000010', 'member', 'approved'),       -- deactivated user
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-000000000011', 'member', 'approved'),       -- locked user
  ('c0000000-0000-4000-8000-000000000001', 'a0000000-0000-4000-8000-000000000012', 'member', 'approved'),       -- deleted user
  ('c0000000-0000-4000-8000-000000000004', 'a0000000-0000-4000-8000-000000000013', 'member', 'approved');       -- only company is Inactive

-- ---------------------------------------------------------------------------
-- 1. anon: no table access, no RPC access
-- ---------------------------------------------------------------------------
SET LOCAL ROLE anon;
SELECT set_config('request.jwt.claims', '{"role":"anon"}', true);
DO $$ BEGIN
  BEGIN PERFORM 1 FROM public.client_laravel_links; RAISE EXCEPTION 'FAIL 1a: anon read the table';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark', 1, 'X'); RAISE EXCEPTION 'FAIL 1b: anon called save RPC';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
END $$;
RESET ROLE;

-- ---------------------------------------------------------------------------
-- 2. Non-administrators cannot write (client, sub_administrator, suspended administrator)
-- ---------------------------------------------------------------------------
SET LOCAL ROLE authenticated;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000004","role":"authenticated"}', true); -- client 1
DO $$ BEGIN
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark', 1, 'X'); RAISE EXCEPTION 'FAIL 2a: client linked its own tenant';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
  BEGIN INSERT INTO public.client_laravel_links (tenant_id, department, laravel_client_id, laravel_client_name, confirmed_by)
        VALUES ('c0000000-0000-4000-8000-000000000001', 'trademark', 1, 'X', 'a0000000-0000-4000-8000-000000000004');
        RAISE EXCEPTION 'FAIL 2b: client inserted directly';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000003","role":"authenticated"}', true); -- sub_administrator
DO $$ BEGIN
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark', 1, 'X'); RAISE EXCEPTION 'FAIL 2c: sub_administrator linked';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
  BEGIN PERFORM public.remove_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark'); RAISE EXCEPTION 'FAIL 2d: sub_administrator removed';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000002","role":"authenticated"}', true); -- suspended administrator
DO $$ BEGIN
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark', 1, 'X'); RAISE EXCEPTION 'FAIL 2e: suspended administrator linked';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
END $$;

-- ---------------------------------------------------------------------------
-- 3. Administrator: create, no-op, change, duplicate prevention, validation
-- ---------------------------------------------------------------------------
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000001","role":"authenticated"}', true); -- administrator
DO $$
DECLARE first_id uuid; same_id uuid; changed_id uuid;
BEGIN
  first_id := public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark', 101, '  Acme Trading  ');
  same_id  := public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark', 101, 'Acme Trading');
  IF same_id <> first_id THEN RAISE EXCEPTION 'FAIL 3a: re-saving the same record created a new link'; END IF;
  changed_id := public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark', 102, 'Acme Holdings');
  IF changed_id = first_id THEN RAISE EXCEPTION 'FAIL 3b: changing the record did not create a new link row'; END IF;

  -- Same Laravel client, same department, another tenant: refused.
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000002', 'trademark', 102, 'Acme Holdings'); RAISE EXCEPTION 'FAIL 3c: duplicate Laravel client linked to a second tenant';
  EXCEPTION WHEN unique_violation THEN
    IF SQLERRM <> 'This Laravel client is already linked to another company.' THEN RAISE EXCEPTION 'FAIL 3d: unfriendly duplicate message: %', SQLERRM; END IF;
  END;
  -- The freed record (101) can now go to tenant two; the same id in another department is a different record.
  PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000002', 'trademark', 101, 'Acme Trading');
  PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'patent', 101, 'Acme Patents');
  PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'litigation', 7, 'Acme Legal');
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000002', 'patent', 101, 'Acme Patents'); RAISE EXCEPTION 'FAIL 3e: duplicate patent link';
  EXCEPTION WHEN unique_violation THEN NULL; END;

  -- Validation.
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'accounting', 5, 'X'); RAISE EXCEPTION 'FAIL 3f: invalid department accepted';
  EXCEPTION WHEN invalid_parameter_value THEN NULL; END;
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark', 0, 'X'); RAISE EXCEPTION 'FAIL 3g: id 0 accepted';
  EXCEPTION WHEN invalid_parameter_value THEN NULL; END;
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark', -4, 'X'); RAISE EXCEPTION 'FAIL 3h: negative id accepted';
  EXCEPTION WHEN invalid_parameter_value THEN NULL; END;
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'trademark', 103, '   '); RAISE EXCEPTION 'FAIL 3i: blank name accepted';
  EXCEPTION WHEN invalid_parameter_value THEN NULL; END;
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-0000000000ff', 'trademark', 104, 'X'); RAISE EXCEPTION 'FAIL 3j: unknown tenant accepted';
  EXCEPTION WHEN no_data_found THEN NULL; END;
  BEGIN PERFORM public.save_client_laravel_link('c0000000-0000-4000-8000-000000000003', 'trademark', 105, 'X'); RAISE EXCEPTION 'FAIL 3k: deleted tenant accepted';
  EXCEPTION WHEN no_data_found THEN NULL; END;

  -- Administrators must also use the RPC: no direct writes.
  BEGIN INSERT INTO public.client_laravel_links (tenant_id, department, laravel_client_id, laravel_client_name, confirmed_by)
        VALUES ('c0000000-0000-4000-8000-000000000002', 'litigation', 9, 'X', 'a0000000-0000-4000-8000-000000000001');
        RAISE EXCEPTION 'FAIL 3l: administrator inserted directly';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
  BEGIN UPDATE public.client_laravel_links SET laravel_client_id = 999; RAISE EXCEPTION 'FAIL 3m: administrator updated directly';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
END $$;
RESET ROLE;

-- State check as owner: exactly one live row per (tenant, department); the replaced row is soft-deleted.
DO $$ BEGIN
  IF (SELECT count(*) FROM public.client_laravel_links WHERE deleted_at IS NULL) <> 4 THEN RAISE EXCEPTION 'FAIL 3n: expected 4 live links'; END IF;
  IF (SELECT laravel_client_id FROM public.client_laravel_links WHERE tenant_id = 'c0000000-0000-4000-8000-000000000001' AND department = 'trademark' AND deleted_at IS NULL) <> 102 THEN RAISE EXCEPTION 'FAIL 3o: tenant one trademark link is not 102'; END IF;
  IF (SELECT count(*) FROM public.client_laravel_links WHERE tenant_id = 'c0000000-0000-4000-8000-000000000001' AND department = 'trademark' AND deleted_at IS NOT NULL AND status = 'inactive' AND laravel_client_id = 101) <> 1 THEN RAISE EXCEPTION 'FAIL 3p: replaced link not soft-deleted'; END IF;
  IF (SELECT laravel_client_name FROM public.client_laravel_links WHERE laravel_client_id = 101 AND department = 'trademark' AND deleted_at IS NOT NULL) <> 'Acme Trading' THEN RAISE EXCEPTION 'FAIL 3q: name not trimmed'; END IF;
  IF EXISTS (SELECT 1 FROM public.client_laravel_links WHERE tenant_id = 'c0000000-0000-4000-8000-000000000002' AND department = 'patent') THEN RAISE EXCEPTION 'FAIL 3r: rejected duplicate left a row'; END IF;
END $$;

-- ---------------------------------------------------------------------------
-- 4. Reads: each client sees only its own tenant; pending sees nothing; staff see all live rows
-- ---------------------------------------------------------------------------
SET LOCAL ROLE authenticated;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000004","role":"authenticated"}', true); -- client 1
DO $$ BEGIN
  IF (SELECT count(*) FROM public.client_laravel_links) <> 3 THEN RAISE EXCEPTION 'FAIL 4a: client 1 should see its 3 live links'; END IF;
  IF EXISTS (SELECT 1 FROM public.client_laravel_links WHERE tenant_id <> 'c0000000-0000-4000-8000-000000000001' OR deleted_at IS NOT NULL) THEN RAISE EXCEPTION 'FAIL 4b: client 1 saw another tenant or a deleted row'; END IF;
  IF EXISTS (SELECT 1 FROM public.audit_logs) THEN RAISE EXCEPTION 'FAIL 4c: client 1 read audit logs'; END IF;
  -- Direct changes are refused (no grant), even on its own rows.
  BEGIN UPDATE public.client_laravel_links SET laravel_client_id = 555; RAISE EXCEPTION 'FAIL 4d: client updated a link';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
  BEGIN DELETE FROM public.client_laravel_links; RAISE EXCEPTION 'FAIL 4e: client deleted a link';
  EXCEPTION WHEN insufficient_privilege THEN NULL; END;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000005","role":"authenticated"}', true); -- client 2
DO $$ BEGIN
  IF (SELECT count(*) FROM public.client_laravel_links) <> 1 OR EXISTS (SELECT 1 FROM public.client_laravel_links WHERE tenant_id <> 'c0000000-0000-4000-8000-000000000002') THEN RAISE EXCEPTION 'FAIL 4f: client 2 isolation'; END IF;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000006","role":"authenticated"}', true); -- pending client of tenant 1
DO $$ BEGIN
  IF EXISTS (SELECT 1 FROM public.client_laravel_links) THEN RAISE EXCEPTION 'FAIL 4g: pending client saw links'; END IF;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000003","role":"authenticated"}', true); -- sub_administrator
DO $$ BEGIN
  IF (SELECT count(*) FROM public.client_laravel_links) <> 4 THEN RAISE EXCEPTION 'FAIL 4h: sub_administrator should read all 4 live links'; END IF;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000002","role":"authenticated"}', true); -- suspended administrator
DO $$ BEGIN
  IF EXISTS (SELECT 1 FROM public.client_laravel_links) THEN RAISE EXCEPTION 'FAIL 4i: suspended administrator read links'; END IF;
END $$;

-- ---------------------------------------------------------------------------
-- 4b. Tenant comes from client_memberships only (exactly one approved membership, company not deleted)
--     Live links now: T1 = trademark 102, patent 101, litigation 7; T2 = trademark 101.
-- ---------------------------------------------------------------------------
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000007","role":"authenticated"}', true); -- no membership, profiles.client_id = T1
DO $$ BEGIN
  IF public.current_client_tenant_id() IS NOT NULL OR EXISTS (SELECT 1 FROM public.client_laravel_links) THEN RAISE EXCEPTION 'FAIL 4j: profiles.client_id without a membership gave access'; END IF;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000008","role":"authenticated"}', true); -- two approved memberships
DO $$ BEGIN
  IF public.current_client_tenant_id() IS NOT NULL OR EXISTS (SELECT 1 FROM public.client_laravel_links) THEN RAISE EXCEPTION 'FAIL 4k: several approved memberships gave access'; END IF;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000009","role":"authenticated"}', true); -- profiles.client_id = T2, approved membership = T1
DO $$ BEGIN
  IF public.current_client_tenant_id() IS DISTINCT FROM 'c0000000-0000-4000-8000-000000000001'::uuid THEN RAISE EXCEPTION 'FAIL 4l: membership did not take precedence over profiles.client_id'; END IF;
  IF (SELECT count(*) FROM public.client_laravel_links) <> 3 OR EXISTS (SELECT 1 FROM public.client_laravel_links WHERE tenant_id <> 'c0000000-0000-4000-8000-000000000001') THEN RAISE EXCEPTION 'FAIL 4m: conflicting profiles.client_id leaked or hid rows'; END IF;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-00000000000a","role":"authenticated"}', true); -- membership pending
DO $$ BEGIN
  IF public.current_client_tenant_id() IS NOT NULL OR EXISTS (SELECT 1 FROM public.client_laravel_links) THEN RAISE EXCEPTION 'FAIL 4n: pending membership gave access'; END IF;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-00000000000b","role":"authenticated"}', true); -- membership suspended
DO $$ BEGIN
  IF public.current_client_tenant_id() IS NOT NULL OR EXISTS (SELECT 1 FROM public.client_laravel_links) THEN RAISE EXCEPTION 'FAIL 4o: suspended membership gave access'; END IF;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-00000000000c","role":"authenticated"}', true); -- membership rejected
DO $$ BEGIN
  IF public.current_client_tenant_id() IS NOT NULL OR EXISTS (SELECT 1 FROM public.client_laravel_links) THEN RAISE EXCEPTION 'FAIL 4p: rejected membership gave access'; END IF;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-00000000000d","role":"authenticated"}', true); -- approved T1 + pending T2
DO $$ BEGIN
  IF public.current_client_tenant_id() IS DISTINCT FROM 'c0000000-0000-4000-8000-000000000001'::uuid THEN RAISE EXCEPTION 'FAIL 4q: the one approved membership was not used'; END IF;
  IF EXISTS (SELECT 1 FROM public.client_laravel_links WHERE tenant_id <> 'c0000000-0000-4000-8000-000000000001') THEN RAISE EXCEPTION 'FAIL 4r: pending membership leaked another tenant'; END IF;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-00000000000e","role":"authenticated"}', true); -- only approved membership is a deleted company
DO $$ BEGIN
  IF public.current_client_tenant_id() IS NOT NULL OR EXISTS (SELECT 1 FROM public.client_laravel_links) THEN RAISE EXCEPTION 'FAIL 4s: deleted company gave access'; END IF;
END $$;
-- Users that are not active (approved membership to T1, but profile status is not 'active'): no access.
DO $$
DECLARE uid text;
BEGIN
  FOREACH uid IN ARRAY ARRAY['a0000000-0000-4000-8000-00000000000f', 'a0000000-0000-4000-8000-000000000010', 'a0000000-0000-4000-8000-000000000011', 'a0000000-0000-4000-8000-000000000012'] LOOP
    PERFORM set_config('request.jwt.claims', json_build_object('sub', uid, 'role', 'authenticated')::text, true);
    IF public.current_client_tenant_id() IS NOT NULL OR EXISTS (SELECT 1 FROM public.client_laravel_links) THEN
      RAISE EXCEPTION 'FAIL 4u: user % (suspended/deactivated/locked/deleted) read links', uid;
    END IF;
  END LOOP;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000001","role":"authenticated"}', true); -- administrator is not a client tenant
DO $$ BEGIN
  IF public.current_client_tenant_id() IS NOT NULL THEN RAISE EXCEPTION 'FAIL 4t: staff got a client tenant'; END IF;
END $$;

-- 4c. The company must be Active (B1). An approved membership to an Inactive company gives no access,
--     even when profiles.client_id points at an Active company.
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000013","role":"authenticated"}', true);
DO $$ BEGIN
  IF public.current_client_tenant_id() IS NOT NULL OR EXISTS (SELECT 1 FROM public.client_laravel_links) THEN RAISE EXCEPTION 'FAIL 4v: Inactive company gave access'; END IF;
END $$;
-- Client 1's company becomes Inactive: no tenant and no links. Back to Active: access returns under the same rules.
RESET ROLE;
UPDATE public.clients SET status = 'Inactive' WHERE id = 'c0000000-0000-4000-8000-000000000001';
SET LOCAL ROLE authenticated;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000004","role":"authenticated"}', true); -- client 1
DO $$ BEGIN
  IF public.current_client_tenant_id() IS NOT NULL OR EXISTS (SELECT 1 FROM public.client_laravel_links) THEN RAISE EXCEPTION 'FAIL 4w: client of a company set to Inactive still read links'; END IF;
END $$;
RESET ROLE;
UPDATE public.clients SET status = 'Active' WHERE id = 'c0000000-0000-4000-8000-000000000001';
SET LOCAL ROLE authenticated;
DO $$ BEGIN
  IF public.current_client_tenant_id() IS DISTINCT FROM 'c0000000-0000-4000-8000-000000000001'::uuid THEN RAISE EXCEPTION 'FAIL 4x: Active company lost access'; END IF;
  IF (SELECT count(*) FROM public.client_laravel_links) <> 3 OR EXISTS (SELECT 1 FROM public.client_laravel_links WHERE tenant_id <> 'c0000000-0000-4000-8000-000000000001') THEN RAISE EXCEPTION 'FAIL 4y: Active company links wrong after reactivation'; END IF;
END $$;

-- ---------------------------------------------------------------------------
-- 5. Remove: administrator only, audited, cannot remove twice
-- ---------------------------------------------------------------------------
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000001","role":"authenticated"}', true); -- administrator
DO $$ BEGIN
  PERFORM public.remove_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'litigation');
  BEGIN PERFORM public.remove_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'litigation'); RAISE EXCEPTION 'FAIL 5a: removed twice';
  EXCEPTION WHEN no_data_found THEN NULL; END;
  BEGIN PERFORM public.remove_client_laravel_link('c0000000-0000-4000-8000-000000000001', 'bogus'); RAISE EXCEPTION 'FAIL 5b: invalid department accepted on remove';
  EXCEPTION WHEN invalid_parameter_value THEN NULL; END;
  -- Browser roles cannot change audit rows (no UPDATE policy: zero rows affected, or no privilege).
  BEGIN
    UPDATE public.audit_logs SET action = 'update' WHERE entity_type = 'client_laravel_link';
  EXCEPTION WHEN insufficient_privilege OR invalid_authorization_specification THEN NULL; END;
END $$;
SELECT set_config('request.jwt.claims', '{"sub":"a0000000-0000-4000-8000-000000000004","role":"authenticated"}', true); -- client 1
DO $$ BEGIN
  IF (SELECT count(*) FROM public.client_laravel_links) <> 2 THEN RAISE EXCEPTION 'FAIL 5d: client 1 still sees the removed link'; END IF;
END $$;
RESET ROLE;

-- ---------------------------------------------------------------------------
-- 6. Audit trail (as owner): one row per real change, correct actor/tenant/action/data
-- ---------------------------------------------------------------------------
DO $$
DECLARE r record;
BEGIN
  -- Changes: T1 trademark create(101), update(101->102), T2 trademark create(101), T1 patent create, T1 litigation create, T1 litigation delete.
  IF (SELECT count(*) FROM public.audit_logs WHERE entity_type = 'client_laravel_link') <> 6 THEN
    RAISE EXCEPTION 'FAIL 6a: expected 6 audit rows, got %', (SELECT count(*) FROM public.audit_logs WHERE entity_type = 'client_laravel_link');
  END IF;
  IF EXISTS (SELECT 1 FROM public.audit_logs WHERE entity_type = 'client_laravel_link' AND (actor_id <> 'a0000000-0000-4000-8000-000000000001' OR tenant_id IS NULL)) THEN
    RAISE EXCEPTION 'FAIL 6b: audit actor or tenant wrong';
  END IF;
  SELECT * INTO r FROM public.audit_logs WHERE entity_type = 'client_laravel_link' AND action = 'update';
  IF (r.before_data->>'laravel_client_id')::bigint <> 101 OR (r.after_data->>'laravel_client_id')::bigint <> 102 THEN
    RAISE EXCEPTION 'FAIL 6c: update audit before/after wrong';
  END IF;
  IF (SELECT count(*) FROM public.audit_logs WHERE entity_type = 'client_laravel_link' AND action = 'delete' AND before_data->>'department' = 'litigation' AND after_data->>'status' = 'inactive') <> 1 THEN
    RAISE EXCEPTION 'FAIL 6d: delete audit missing';
  END IF;
  IF EXISTS (SELECT 1 FROM public.audit_logs WHERE entity_type = 'client_laravel_link' AND action = 'update' AND (after_data->>'laravel_client_id')::bigint <> 102) THEN
    RAISE EXCEPTION 'FAIL 6e: a browser role changed an audit row';
  END IF;
  -- Append-only even for the database owner (trigger).
  BEGIN
    UPDATE public.audit_logs SET action = 'update' WHERE entity_type = 'client_laravel_link';
    RAISE EXCEPTION 'FAIL 6f: audit row changed by owner';
  EXCEPTION WHEN invalid_authorization_specification THEN NULL; END;
  BEGIN
    DELETE FROM public.audit_logs WHERE entity_type = 'client_laravel_link';
    RAISE EXCEPTION 'FAIL 6g: audit row deleted by owner';
  EXCEPTION WHEN invalid_authorization_specification THEN NULL; END;
END $$;

SELECT 'Passed: anon/client/sub_administrator/suspended denied, administrator create/no-op/change/remove, duplicate prevention per department, validation, tenant isolation, pending hidden, membership-only tenant (none/several/pending/suspended/rejected memberships and deleted or Inactive company denied, Active company kept; suspended/deactivated/locked/deleted users denied; membership beats profiles.client_id), direct writes denied, audit trail append-only' AS checks;
ROLLBACK;
