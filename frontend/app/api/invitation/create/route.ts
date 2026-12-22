import { NextRequest, NextResponse } from 'next/server';
import { createServerClient, createAdminClient } from '../../../../src/lib/supabase/server';
import { callInviteUserFunction } from '../../../../src/lib/invite-user';
import { extractIdempotencyKey, checkIdempotencyKey, saveIdempotencyResult, idempotentResponse } from '../../../../src/lib/idempotency';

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

  const body = await req.text().catch(() => '{}');
  const upstream = await callInviteUserFunction(session.access_token, { ...JSON.parse(body), action: 'create' });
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
