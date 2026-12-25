import { NextRequest, NextResponse } from 'next/server';
import { createServerClient, createAdminClient } from '../../../../src/lib/supabase/server';
import { callInviteUserFunction } from '../../../../src/lib/invite-user';
import { extractIdempotencyKey, checkIdempotencyKey, saveIdempotencyResult, idempotentResponse } from '../../../../src/lib/idempotency';
import { readJsonBody } from '../../../../src/lib/read-json-body';

const ROUTE = '/api/invitation/create';

export async function POST(req: NextRequest) {
  const supabase = await createServerClient();
  const { data: { user } } = await supabase.auth.getUser();
  if (!user) return NextResponse.json({ error: 'Authentication is required.' }, { status: 401 });

  const { data: profile } = await supabase.from('profiles').select('role, status').eq('id', user.id).single();
  if (!profile || profile.role !== 'administrator' || profile.status !== 'active') {
    return NextResponse.json({ error: 'Administrator access is required.' }, { status: 403 });
  }

  // Idempotency check
  const idempotencyKey = extractIdempotencyKey(req);
  if (idempotencyKey) {
    const adminClient = createAdminClient();
    const cached = await checkIdempotencyKey(adminClient, idempotencyKey, ROUTE);
    if (cached) return idempotentResponse(cached);
  }

  const { data: { session } } = await supabase.auth.getSession();
  if (!session) return NextResponse.json({ error: 'Authentication is required.' }, { status: 401 });

  // Invalid or non-object JSON -> {} so invite-user answers with its own validation message (never a 500).
  const body = await readJsonBody(req, 8_192);
  if (body.tooLarge) return NextResponse.json({ error: 'Request body is too large.' }, { status: 413 });
  const input = body.value && typeof body.value === 'object' && !Array.isArray(body.value) ? body.value as Record<string, unknown> : {};
  const upstream = await callInviteUserFunction(session.access_token, { ...input, action: 'create' });
  if (upstream.text === null) return NextResponse.json({ error: upstream.error }, { status: upstream.status });
  const text = upstream.text;

  if (idempotencyKey) {
    try {
      const parsed = JSON.parse(text);
      await saveIdempotencyResult(createAdminClient(), idempotencyKey, user.id, ROUTE, { body: parsed, status: upstream.status });
    } catch { /* non-fatal */ }
  }

  return new NextResponse(text, { status: upstream.status, headers: { 'Content-Type': 'application/json' } });
}
