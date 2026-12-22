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
  const supabaseUrl = process.env.NEXT_PUBLIC_SUPABASE_URL?.trim().replace(/\/$/, '');
  const anonKey =
    process.env.NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY?.trim()
    ?? process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY?.trim();
  if (!supabaseUrl || !anonKey) return { status: 503, text: null, error: 'Service not configured.' };

  const upstream = await fetch(`${supabaseUrl}/functions/v1/invite-user`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      apikey: anonKey,
      Authorization: `Bearer ${accessToken}`,
    },
    body: JSON.stringify(payload),
    signal: AbortSignal.timeout(20000),
  }).catch(() => null);

  if (!upstream) return { status: 503, text: null, error: 'Unable to reach the invitation service.' };
  return { status: upstream.status, text: await upstream.text().catch(() => '{}') };
}
