/**
 * Server-only POST to a Supabase Edge Function with the signed-in user's access token (each function checks the
 * caller itself). Returns the function's status and raw JSON text, or null text when it cannot be reached or the
 * Supabase URL/key are not configured.
 */
export async function callEdgeFunction(
  name: string,
  accessToken: string,
  payload: Record<string, unknown>,
  timeoutMs = 20000,
): Promise<{ status: number; text: string } | { status: 503; text: null; error: string }> {
  const supabaseUrl = process.env.NEXT_PUBLIC_SUPABASE_URL?.trim().replace(/\/$/, '');
  const anonKey =
    process.env.NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY?.trim()
    ?? process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY?.trim();
  if (!supabaseUrl || !anonKey) return { status: 503, text: null, error: 'Service not configured.' };

  const upstream = await fetch(`${supabaseUrl}/functions/v1/${name}`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      apikey: anonKey,
      Authorization: `Bearer ${accessToken}`,
    },
    body: JSON.stringify(payload),
    signal: AbortSignal.timeout(timeoutMs),
  }).catch(() => null);

  if (!upstream) return { status: 503, text: null, error: `Unable to reach the ${name} service.` };
  return { status: upstream.status, text: await upstream.text().catch(() => '{}') };
}
