import { requireRole } from './guards';
import { callInviteUserFunction } from './invite-user';
import { STAFF_USERNAME } from './auth/portal-username';
import {
  laravelApprovedRegistrations, laravelPendingRegistrations, laravelReportRegistrationInvitation,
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

/** `username`: the client's login username from the pending registration (Laravel), when known. */
export type InviteInput = { maxDevices: number; invitationMessage: string | null; username?: string | null };

/**
 * The login username a PENDING registration chose, read from Laravel (never taken from the browser: the browser
 * only sends the reference to search by). Lowercase; null when not found or not a valid login username, in which
 * case the client logs in with the email only.
 */
export async function pendingRegistrationUsername(registrationId: number, reference: string): Promise<string | null> {
  const search = reference.trim().slice(0, 100);
  if (!search) return null;
  try {
    const { rows } = await laravelPendingRegistrations({ q: search, perPage: 5 });
    const username = rows.find(row => row.id === registrationId)?.username.trim().toLowerCase() ?? '';
    return STAFF_USERNAME.test(username) ? username : null;
  } catch {
    return null;
  }
}

/** Invite options from a request body (invite route and "Approve & send access"). */
export function parseInviteInput(input: Record<string, unknown>): InviteInput | { error: string } {
  const maxDevices = input.max_devices === undefined ? 1 : Number(input.max_devices);
  const message = typeof input.invitation_message === 'string' ? input.invitation_message.trim() : '';
  if (!Number.isInteger(maxDevices) || maxDevices < 1 || maxDevices > 10) return { error: 'Max devices must be between 1 and 10.' };
  if (message.length > 1000) return { error: 'The invitation message is too long.' };
  return { maxDevices, invitationMessage: message || null };
}

const LARAVEL_NOT_UPDATED = ' The Laravel status will update the next time this list loads.';

/** HTTP status + safe JSON body for an invite outcome (same wording everywhere). */
export function describeInviteOutcome(outcome: InviteOutcome): { status: number; body: Record<string, unknown> } {
  switch (outcome.kind) {
    case 'sent': {
      const base = (outcome.companyCreated ? 'Company added to Tenants. ' : '') + (outcome.emailDelivered
        ? `Access email sent to ${outcome.email} (${outcome.reference}).`
        : `Access was created for ${outcome.email} but the email could not be confirmed as delivered. Use Retry in Invitations if it does not arrive.`);
      return {
        status: 200,
        body: {
          ok: true, email_delivered: outcome.emailDelivered, laravel_updated: outcome.laravelUpdated,
          message: base + (outcome.laravelUpdated ? '' : LARAVEL_NOT_UPDATED),
        },
      };
    }
    case 'account_exists':
      return {
        status: 409,
        body: {
          code: 'account_exists',
          error: `An AIPTConnect account already exists for ${outcome.email}. No new invitation was sent.`,
          laravel_updated: outcome.laravelUpdated,
        },
      };
    case 'already_accepted':
      return { status: 409, body: { error: 'This client has already accepted the invitation.' } };
    case 'not_found':
      return { status: 404, body: { error: 'This registration is not approved in Laravel or no longer exists.' } };
    default:
      return { status: outcome.status, body: { error: outcome.error, laravel_updated: outcome.laravelUpdated } };
  }
}

/** ilike pattern for an exact, case-insensitive name match (% _ \ escaped). */
const exactName = (name: string) => name.replace(/[\\%_]/g, (character) => `\\${character}`);

type AdminDb = ReturnType<typeof createAdminClient>;

/**
 * The oldest active company whose name equals `name` exactly (case-insensitive), or null. ilike only narrows the
 * candidates: PostgREST also treats `*` as a wildcard, so the exact comparison is what decides. Never link a
 * registration to a company whose name is not exactly equal.
 */
async function findCompanyIdByName(db: AdminDb, name: string): Promise<string | null> {
  const wanted = name.trim().toLowerCase();
  const { data, error } = await db.from('clients').select('id, company_name').ilike('company_name', exactName(name.trim()))
    .is('deleted_at', null).order('created_at', { ascending: true }).limit(50);
  if (error) throw error;
  return (data ?? []).find((row) => row.company_name.trim().toLowerCase() === wanted)?.id ?? null;
}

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
  const find = () => findCompanyIdByName(db, name);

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

/**
 * Safe, specific text for a failed invite-user call. 4xx: the function's (or the gateway's) own short `error` /
 * `message`. 5xx: never passed through (it can hold database text); the status is named instead.
 */
function inviteFailureMessage(status: number, body: Record<string, unknown>): string {
  if (status === 401) return 'Your session has expired. Please sign in again.';
  if (status < 500) {
    for (const value of [body.error, body.message]) {
      if (typeof value === 'string' && value.trim() && value.length <= 300) return value.trim();
    }
  }
  return `The invitation service failed (HTTP ${status}). Please try again.`;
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

  let company: Awaited<ReturnType<typeof resolveRegistrationCompany>>;
  try {
    company = await resolveRegistrationCompany(registration, caller.userId);
  } catch (cause) {
    console.error('laravel-registrations: company lookup/create failed:', (cause as { message?: string })?.message ?? cause);
    company = { error: 'The company could not be added to Tenants. Please try again.' };
  }
  if ('error' in company) return { kind: 'failed', status: 422, error: company.error, laravelUpdated: false };

  const upstream = await callInviteUserFunction(caller.accessToken, {
    action: 'create',
    email: registration.email,
    role: 'client',
    client_id: company.id,
    max_devices: input.maxDevices,
    ...(input.invitationMessage ? { invitation_message: input.invitationMessage } : {}),
    ...(input.username ? { username: input.username } : {}),
    ...(registration.contact_person ? { full_name: registration.contact_person } : {}),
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

  // Status and body only (invite-user never returns tokens or keys); the browser gets the safe message below.
  console.error('laravel-registrations: invite-user returned', upstream.status, upstream.text.slice(0, 500));

  const error = inviteFailureMessage(upstream.status, body);
  const status = upstream.status >= 400 && upstream.status < 500 ? upstream.status : 502;
  const laravelUpdated = await laravelReportRegistrationInvitation(registrationId, { status: 'failed', error });
  return { kind: 'failed', status, error, laravelUpdated };
}

/**
 * Invite window preview for ONE approved registration: its company (from Laravel) and whether that company already
 * exists in AIPTConnect, with how many accounts already use it, so the administrator sees "existing tenant" before
 * sending. Read only.
 */
export async function registrationInvitePreview(registrationId: number) {
  const { rows } = await laravelApprovedRegistrations({
    statuses: [...OPEN_INVITATION_STATUSES, 'accepted'], id: registrationId, perPage: 1,
  });
  const registration = rows.find(row => row.id === registrationId);
  if (!registration) return null;
  return companyPreview(registration.company_name);
}

/**
 * Read-only: does a company with exactly this name exist in AIPTConnect, and how many accounts use it. Used by the
 * invite window ("Existing tenant: N users"); the company used when sending is always decided on the server from
 * the registration Laravel holds (resolveRegistrationCompany).
 */
export async function companyPreview(name: string) {
  const db = createAdminClient();
  const companyName = name.trim().slice(0, 255);
  const companyId = companyName.length >= 2 ? await findCompanyIdByName(db, companyName) : null;
  let users = 0;
  if (companyId) {
    const { count, error } = await db.from('profiles').select('id', { count: 'exact', head: true })
      .eq('client_id', companyId).neq('status', 'deleted');
    if (error) throw error;
    users = count ?? 0;
  }
  return { company_name: companyName, company_exists: Boolean(companyId), company_users: users };
}
