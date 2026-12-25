/**
 * Shared browser helpers for the administrator account pages (/users and /admin/client-portal-accounts).
 * One place for the account types, the existing API calls and the date format, so both pages behave the same.
 * Every call goes through the existing server routes (role and status are checked there).
 */

export type AdminUser = {
  id: string;
  deletion_supported?: boolean;
  deletion_policy?: 'non_admin_only';
  profile_import_supported?: boolean;
  client_id?: string | null;
  client_assigned_id?: string | null;
  email: string;
  full_name: string;
  company_name: string;
  logo_url: string | null;
  ip: string;
  role: string;
  max_devices: number;
  /** Staff login username (administrator / sub_administrator only); null when not set. */
  username?: string | null;
  approval_status: 'pending' | 'approved' | 'rejected' | 'suspended';
  account_status: 'active' | 'inactive';
  failed_login_attempts: number;
  locked: boolean;
  last_login_at: string | null;
  registration_date: string | null;
  /** Task REG: false while the account has no password (Existing Client registration before /invite). */
  password_set?: boolean;
};

export type AdminInvitation = {
  id: string;
  email: string;
  role: string;
  client_id: string | null;
  client_name: string | null;
  max_devices: number;
  expires_at: string;
  consumed_at: string | null;
  revoked_at: string | null;
  created_at: string;
  invited_by_name: string | null;
  status: 'pending' | 'accepted' | 'revoked' | 'expired';
};

/** Account changes accepted by PUT /api/admin/users/[id] that the account pages use. */
export type AdminUserChange =
  | { approval_status: AdminUser['approval_status'] }
  | { account_status: AdminUser['account_status'] }
  | { unlock: true };

export const formatUserDate = (value: string | null) =>
  value
    ? new Intl.DateTimeFormat('en-US', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
    : 'Never';

async function request<T>(url: string, init: RequestInit | undefined, fallback: string): Promise<T> {
  const response = await fetch(url, init);
  const body = await response.json().catch(() => ({}));
  if (!response.ok) throw Error((body as { error?: string }).error || fallback);
  return body as T;
}

const json = (method: string, payload: unknown): RequestInit => ({
  method,
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify(payload),
});

/** GET /api/admin/users (administrators only). */
export const fetchAdminUsers = () => request<AdminUser[]>('/api/admin/users', undefined, 'Unable to load users.');

/** PUT /api/admin/users/[id]: approve, reject, suspend, activate/deactivate or unlock. Returns the response body. */
export const updateAdminUser = (id: string, change: AdminUserChange | Record<string, unknown>) =>
  request<{ email_delivered?: boolean }>(`/api/admin/users/${id}`, json('PUT', change), 'Unable to update user.');

/** GET /api/invitation/list. */
export const fetchInvitations = () => request<AdminInvitation[]>('/api/invitation/list', undefined, 'Unable to load invitations.');

/** POST /api/invitation/revoke. */
export const revokeInvitationRequest = (invitationId: string) =>
  request<Record<string, unknown>>('/api/invitation/revoke', json('POST', { invitation_id: invitationId }), 'Unable to revoke invitation.');

/**
 * POST /api/invitation/create for an approved client account without a password (task REG). invite-user creates a
 * single-use, expiring set-password link (revoking an earlier unused one, so this also resends) and refuses any account
 * that is not an approved client of this company or already has a password.
 */
export const sendSetPasswordInvitation = (user: Pick<AdminUser, 'email' | 'client_id' | 'max_devices' | 'full_name'>) =>
  request<{ email_delivered?: boolean }>('/api/invitation/create', json('POST', {
    email: user.email, role: 'client', client_id: user.client_id, max_devices: user.max_devices, full_name: user.full_name,
  }), 'Unable to send the set-password invitation.');

/** POST /api/invitation/resend. */
export const resendInvitationRequest = (invitationId: string) =>
  request<{ email_delivered?: boolean }>('/api/invitation/resend', json('POST', { invitation_id: invitationId }), 'Unable to resend invitation.');
