import { callEdgeFunction } from './edge-function';

/**
 * Server-only call to the `invite-user` Edge Function with the signed-in administrator's access token
 * (the function itself checks the caller is an active administrator). Used by /api/invitation/create and by the
 * L5a "Approved Laravel registrations" invite (/api/admin/laravel-registrations/[id]/invite).
 * Returns the function's status and raw JSON text, or null when the function cannot be reached / is not configured.
 */
export async function callInviteUserFunction(
  accessToken: string,
  payload: Record<string, unknown>,
): Promise<{ status: number; text: string } | { status: 503; text: null; error: string }> {
  const result = await callEdgeFunction('invite-user', accessToken, payload);
  return result.text === null ? { ...result, error: 'Unable to reach the invitation service.' } : result;
}
