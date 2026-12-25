import { NextRequest, NextResponse } from 'next/server';
import { createServerClient, createAdminClient } from '../../../../../src/lib/supabase/server';
import { extractIdempotencyKey, checkIdempotencyKey, saveIdempotencyResult, idempotentResponse } from '../../../../../src/lib/idempotency';
import { STAFF_USERNAME, STAFF_USERNAME_HINT } from '../../../../../src/lib/auth/portal-username';

const ROUTE = '/api/admin/users';

const SERVICE_ERROR = 'The user service is temporarily unavailable. Please try again.';

/**
 * Message for a failed users-function answer. 4xx: the function's own message (validation, permission, conflict).
 * 5xx: a fixed friendly message; the technical text is logged on the server only.
 */
function upstreamError(body: Record<string, unknown> | null, fallback: string, status: number): string {
  if (status >= 500) {
    console.error('admin users: user service error', status, typeof body?.error === 'string' ? body.error : '');
    return SERVICE_ERROR;
  }
  if (!body) return fallback;
  if (typeof body.error === 'string' && body.error) return body.error;
  if (typeof body.message === 'string' && body.message) return body.message;
  if (typeof body.msg === 'string' && body.msg) return body.msg;
  return fallback;
}

async function getAdminSession() {
  const supabase = await createServerClient();
  const { data: { user } } = await supabase.auth.getUser();
  if (!user) return { session: null, error: NextResponse.json({ error: 'Authentication is required.' }, { status: 401 }) };

  const { data: profile } = await supabase.from('profiles').select('role, status').eq('id', user.id).single();
  if (!profile || profile.role !== 'administrator' || profile.status !== 'active') {
    return { session: null, error: NextResponse.json({ error: 'Administrator access is required.' }, { status: 403 }) };
  }

  // getSession() is used only to obtain the access token — the user identity
  // has already been verified above by getUser() (server-side JWT validation).
  const { data: { session } } = await supabase.auth.getSession();
  if (!session) return { session: null, error: NextResponse.json({ error: 'Authentication is required.' }, { status: 401 }) };

  return { session, error: null };
}

export async function PUT(
  req: NextRequest,
  { params }: { params: Promise<{ id: string }> },
) {
  try {
    const { id } = await params;
    const { session, error } = await getAdminSession();
    if (error) return error;

    // Idempotency check
    const idempotencyKey = extractIdempotencyKey(req);
    if (idempotencyKey) {
      const adminClient = createAdminClient();
      const cached = await checkIdempotencyKey(adminClient, idempotencyKey, ROUTE);
      if (cached) return idempotentResponse(cached);
    }

    const supabaseUrl = process.env.NEXT_PUBLIC_SUPABASE_URL?.trim().replace(/\/$/, '');
    const anonKey =
      process.env.NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY?.trim()
      ?? process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY?.trim();
    if (!supabaseUrl || !anonKey) return NextResponse.json({ error: 'Service not configured.' }, { status: 503 });

    const body = await req.text().catch(() => '{}');

    // Login username (staff and clients): format here; format and uniqueness across all accounts are enforced
    // again by the users Edge Function and the database (profiles_username_key).
    const requested = (() => { try { return (JSON.parse(body) as { username?: unknown }).username; } catch { return undefined; } })();
    // Nobody changes their own username (the Edge Function refuses it too); answered before asking Laravel.
    if (requested !== undefined && id === session!.user.id) {
      return NextResponse.json({ error: 'You cannot change your own username.' }, { status: 409 });
    }
    if (typeof requested === 'string' && requested.trim()) {
      const username = requested.trim().toLowerCase();
      if (!STAFF_USERNAME.test(username)) return NextResponse.json({ error: `Username: ${STAFF_USERNAME_HINT}` }, { status: 400 });
    }

    const upstream = await fetch(`${supabaseUrl}/functions/v1/users/${id}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        apikey: anonKey,
        Authorization: `Bearer ${session!.access_token}`,
      },
      body,
    }).catch(() => null);

    if (!upstream) return NextResponse.json({ error: 'Unable to reach the user service.' }, { status: 503 });

    const upstreamBody = await upstream.json().catch(() => null) as Record<string, unknown> | null;

    if (!upstream.ok) {
      const message = upstreamError(upstreamBody, 'The user service returned an error.', upstream.status);
      return NextResponse.json({ error: message }, { status: upstream.status >= 400 ? upstream.status : 502 });
    }

    if (idempotencyKey && upstreamBody) {
      await saveIdempotencyResult(createAdminClient(), idempotencyKey, session!.user.id, ROUTE, { body: upstreamBody, status: upstream.status });
    }

    return NextResponse.json(upstreamBody);
  } catch (cause) {
    console.error('admin users: update failed', cause instanceof Error ? cause.message : 'unknown');
    return NextResponse.json({ error: 'Unable to update the user. Please try again.' }, { status: 500 });
  }
}

export async function DELETE(
  req: NextRequest,
  { params }: { params: Promise<{ id: string }> },
) {
  try {
    const { id } = await params;
    const { session, error } = await getAdminSession();
    if (error) return error;

    const supabaseUrl = process.env.NEXT_PUBLIC_SUPABASE_URL?.trim().replace(/\/$/, '');
    const anonKey =
      process.env.NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY?.trim()
      ?? process.env.NEXT_PUBLIC_SUPABASE_ANON_KEY?.trim();
    if (!supabaseUrl || !anonKey) return NextResponse.json({ error: 'Service not configured.' }, { status: 503 });

    const body = await req.text().catch(() => '{}');
    const upstream = await fetch(`${supabaseUrl}/functions/v1/users/${id}`, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        apikey: anonKey,
        Authorization: `Bearer ${session!.access_token}`,
      },
      body,
    }).catch(() => null);

    if (!upstream) return NextResponse.json({ error: 'Unable to reach the user service.' }, { status: 503 });

    const upstreamBody = await upstream.json().catch(() => null) as Record<string, unknown> | null;

    if (!upstream.ok) {
      const message = upstreamError(upstreamBody, 'The user service returned an error.', upstream.status);
      return NextResponse.json({ error: message }, { status: upstream.status >= 400 ? upstream.status : 502 });
    }

    return NextResponse.json(upstreamBody);
  } catch (cause) {
    console.error('admin users: delete failed', cause instanceof Error ? cause.message : 'unknown');
    return NextResponse.json({ error: 'Unable to delete the user. Please try again.' }, { status: 500 });
  }
}
