import { requireRole } from './guards';
import { callInviteUserFunction } from './invite-user';
import {
  laravelApprovedRegistrations, laravelReportRegistrationInvitation,
  type LaravelApprovedRegistration, type LaravelInvitationStatus, type LaravelReviewer,
} from './laravel-api';
import { can } from './permissions';
import { createAdminClient, createServerClient } from './supabase/server';

/**
 * L5a: approved Laravel registrations -> Supabase invitation (Option A). A Laravel administrator approves the
 * registration (Laravel creates the portal_clients row); an AIPTConnect administrator then sends the existing
 * Supabase invitation here and the result is reported back to Laravel. Never creates Laravel clients.
 */

/** Statuses shown in the list: everything not yet accepted. */
export const OPEN_INVITATION_STATUSES: readonly LaravelInvitationStatus[] = ['awaiting', 'failed', 'sent', 'account_exists'];

/** Shared permission map: only roles with `invite_user` (administrator). Returns the caller's id and access token. */
export async function requireInviter(): Promise<{ accessToken: string; userId: string }> {
  const { user, profile } = await requireRole(['administrator', 'sub_administrator', 'client']);
  if (!can(profile.role, 'invite_user')) {
    throw Object.assign(Error('Administrator access is required.'), { status: 403 });
  }
  const supabase = await createServerClient();
  const { data: { session } } = await supabase.auth.getSession();
  if (!session) throw Object.assign(Error('Authentication is required.'), { status: 401 });
  return { accessToken: session.access_token, userId: user.id };
}

/**
 * Shared permission map: only roles with `approve_pending_user` (administrator) may view, approve or reject Laravel
 * registrations. Returns the signed-in administrator's identity for Laravel's audit history (from the session and
 * `profiles`, never from the request body).
 */
export async function requireRegistrationReviewer(): Promise<LaravelReviewer> {
  const { user, profile } = await requireRole(['administrator', 'sub_administrator', 'client']);
  if (!can(profile.role, 'approve_pending_user')) {
    throw Object.assign(Error('Administrator access is required.'), { status: 403 });
  }
  const supabase = await createServerClient();
  const { data } = await supabase.from('profiles').select('full_name').eq('id', user.id).maybeSingle();
  const email = (user.email ?? '').trim().toLowerCase();
  if (!email) throw Object.assign(Error('Your account has no email address.'), { status: 403 });
  const name = (data?.full_name ?? '').trim() || email;
  return { id: user.id, name: name.slice(0, 255), email };
}

type InvitationRow ={ id: string; email: string; consumed_at: string | null; revoked_at: string | null; expires_at: string | null };

/**
 * Brings Laravel up to date from Supabase `user_invitations` (by email): a consumed invitation -> "accepted";
 * an open invitation for an "awaiting"/"failed" row -> "sent" (covers a report that did not reach Laravel).
 * Returns the rows with their current status; reports are best effort.
 */
async function reconcile(rows: LaravelApprovedRegistration[]): Promise<LaravelApprovedRegistration[]> {
  const emails = [...new Set(rows.map(row => row.email))];
  if (!emails.length) return rows;
  const { data, error } = await createAdminClient()
    .from('user_invitations')
    .select('id, email, consumed_at, revoked_at, expires_at')
    .in('email', emails)
    .order('created_at', { ascending: false })
    .limit(emails.length * 5);
  if (error) {
    console.error('laravel-registrations: invitation lookup failed:', error.message);
    return rows;
  }
  const now = Date.now();
  const byEmail = new Map<string, InvitationRow[]>();
  for (const invitation of (data ?? []) as InvitationRow[]) {
    const key = invitation.email.toLowerCase();
    byEmail.set(key, [...(byEmail.get(key) ?? []), invitation]);
  }

  return Promise.all(rows.map(async (row) => {
    const invitations = byEmail.get(row.email) ?? [];
    const consumed = invitations.find(invitation => invitation.consumed_at);
    const open = invitations.find(invitation => !invitation.consumed_at && !invitation.revoked_at
      && (!invitation.expires_at || Date.parse(invitation.expires_at) > now));
    if (consumed) {
      await laravelReportRegistrationInvitation(row.id, { status: 'accepted', supabase_invitation_id: consumed.id });
      return { ...row, invitation_status: 'accepted' as const, supabase_invitation_id: consumed.id };
    }
    if (open && (row.invitation_status === 'awaiting' || row.invitation_status === 'failed') && row.invitation_error === null) {
      await laravelReportRegistrationInvitation(row.id, { status: 'sent', supabase_invitation_id: open.id });
      return { ...row, invitation_status: 'sent' as const, supabase_invitation_id: open.id };
    }
    return row;
  }));
}

/** One page of approved registrations still waiting for portal access (accepted ones drop out after reconciling). */
export async function listOpenRegistrations(page: number) {
  const result = await laravelApprovedRegistrations({ statuses: OPEN_INVITATION_STATUSES, page, perPage: 25 });
  const rows = (await reconcile(result.rows)).filter(row => row.invitation_status !== 'accepted');
  return { ...result, rows };
}

export type InviteInput = { maxDevices: number; invitationMessage: string | null };

/** ilike pattern for an exact, case-insensitive name match (% _ \ escaped). */
const exactName = (name: string) => name.replace(/[\\%_]/g, (character) => `\\${character}`);

/**
 * The AIPTConnect company (Supabase `clients`) for an approved registration, by the company name Laravel holds
 * (never from the browser). Exact, case-insensitive match first; otherwise the company is created once, with the
 * same minimal fields as the existing "Invite Client" flow (name, email, Active, next assigned_id) plus an audit log.
 * Phone, address, country and client type stay empty for the Tenants page. A retry finds the company by name.
 */
async function resolveRegistrationCompany(
  registration: { company_name: string; email: string },
  actorId: string,
): Promise<{ id: string; created: boolean } | { error: string }> {
  const name = registration.company_name.trim().slice(0, 255);
  if (name.length < 2) return { error: 'This registration has no company name. Add the company in Laravel first.' };
  const db = createAdminClient();
  const find = async () => {
    const { data, error } = await db.from('clients').select('id').ilike('company_name', exactName(name))
      .is('deleted_at', null).order('created_at', { ascending: true }).limit(1);
    if (error) throw error;
    return data?.[0]?.id ?? null;
  };

  const existing = await find();
  if (existing) return { id: existing, created: false };

  for (let attempt = 0; attempt < 2; attempt += 1) {
    const { data: last, error: lastError } = await db.from('clients').select('assigned_id')
      .order('assigned_id', { ascending: false }).limit(1).maybeSingle();
    if (lastError) throw lastError;
    const { data: created, error } = await db.from('clients').insert({
      assigned_id: (last?.assigned_id ?? 0) + 1, company_name: name, email: registration.email,
      status: 'Active', notes: '', created_by: actorId,
    }).select('id, assigned_id, company_name, email, status').single();
    if (!error && created) {
      const { error: auditError } = await db.from('audit_logs').insert({
        actor_id: actorId, entity_type: 'client', entity_id: created.id, action: 'create',
        before_data: null, after_data: { ...created, source: 'laravel_registration_invite' },
      });
      if (auditError) console.error('laravel-registrations: company audit log failed:', auditError.message);
      return { id: created.id, created: true };
    }
    // 23505: another request created the company or took the assigned_id at the same moment -> look again / retry.
    if (error?.code !== '23505') throw error;
    const raced = await find();
    if (raced) return { id: raced, created: false };
  }
  return { error: 'The company could not be created right now. Please try again.' };
}

export type InviteOutcome =
  | { kind: 'sent'; emailDelivered: boolean; laravelUpdated: boolean; email: string; reference: string; companyCreated: boolean }
  | { kind: 'account_exists'; laravelUpdated: boolean; email: string }
  | { kind: 'not_found' }
  | { kind: 'already_accepted' }
  | { kind: 'failed'; status: number; error: string; laravelUpdated: boolean };

/**
 * Sends the existing Supabase invitation for ONE approved registration. The email comes from Laravel (never from
 * the browser). A repeat revokes the previous open invitation (invite-user) and never creates a second account
 * or a second Laravel client.
 */
export async function inviteRegistration(
  registrationId: number, caller: { accessToken: string; userId: string }, input: InviteInput,
): Promise<InviteOutcome> {
  const { rows } = await laravelApprovedRegistrations({
    statuses: [...OPEN_INVITATION_STATUSES, 'accepted'], id: registrationId, perPage: 1,
  });
  const registration = rows.find(row => row.id === registrationId);
  if (!registration) return { kind: 'not_found' };
  if (registration.invitation_status === 'accepted') return { kind: 'already_accepted' };

  // An existing account would make invite-user refuse (409): check first so no company is created for nothing.
  const lookup = await createAdminClient().rpc('find_auth_user_id_by_email', { p_email: registration.email });
  if (lookup.error) throw lookup.error;
  if (lookup.data) {
    const laravelUpdated = await laravelReportRegistrationInvitation(registrationId, { status: 'account_exists' });
    return { kind: 'account_exists', laravelUpdated, email: registration.email };
  }

  const company = await resolveRegistrationCompany(registration, caller.userId);
  if ('error' in company) return { kind: 'failed', status: 422, error: company.error, laravelUpdated: false };

  const upstream = await callInviteUserFunction(caller.accessToken, {
    action: 'create',
    email: registration.email,
    role: 'client',
    client_id: company.id,
    max_devices: input.maxDevices,
    ...(input.invitationMessage ? { invitation_message: input.invitationMessage } : {}),
  });
  if (upstream.text === null) {
    const laravelUpdated = await laravelReportRegistrationInvitation(registrationId, { status: 'failed', error: upstream.error });
    return { kind: 'failed', status: upstream.status, error: upstream.error, laravelUpdated };
  }

  let body: Record<string, unknown> = {};
  try { body = JSON.parse(upstream.text) as Record<string, unknown>; } catch { /* handled below */ }

  if (upstream.status === 200 && typeof body.invitation_id === 'string') {
    const emailDelivered = body.email_delivered !== false;
    const laravelUpdated = await laravelReportRegistrationInvitation(registrationId, emailDelivered
      ? { status: 'sent', supabase_invitation_id: body.invitation_id }
      : { status: 'failed', supabase_invitation_id: body.invitation_id, error: 'Invitation created but the email could not be delivered.' });
    return { kind: 'sent', emailDelivered, laravelUpdated, email: registration.email, reference: registration.reference, companyCreated: company.created };
  }
  if (upstream.status === 409 && body.code === 'account_exists') {
    const laravelUpdated = await laravelReportRegistrationInvitation(registrationId, { status: 'account_exists' });
    return { kind: 'account_exists', laravelUpdated, email: registration.email };
  }

  const error = typeof body.error === 'string' && body.error.length <= 300 ? body.error : 'Unable to send the invitation.';
  const status = upstream.status >= 400 && upstream.status < 500 ? upstream.status : 502;
  const laravelUpdated = await laravelReportRegistrationInvitation(registrationId, { status: 'failed', error });
  return { kind: 'failed', status, error, laravelUpdated };
}
