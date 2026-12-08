import { createHash, createSign, randomBytes } from 'node:crypto';
import { NextRequest, NextResponse } from 'next/server';
import { createServerClient } from '../../../../src/lib/supabase/server';

export const dynamic = 'force-dynamic';

function jsonError(error: string, status: number) {
  return NextResponse.json({ error }, { status, headers: { 'Cache-Control': 'private, no-store' } });
}

export async function GET(request: NextRequest) {
  try {
    const supabase = await createServerClient();
    const { data: { user } } = await supabase.auth.getUser();
    if (!user) return jsonError('Authentication is required.', 401);

    const { data: profile } = await supabase
      .from('profiles')
      .select('role, status')
      .eq('id', user.id)
      .single();
    if (!profile || profile.role !== 'administrator' || profile.status !== 'active') {
      return jsonError('Administrator access is required.', 403);
    }

    const apiBase = process.env.LARAVEL_API_URL?.trim().replace(/\/+$/, '');
    const configuredPath = process.env.LARAVEL_API_PATH?.trim();
    const apiKey = process.env.LARAVEL_API_KEY?.trim();
    const privateKey = process.env.LARAVEL_API_PRIVATE_KEY?.replace(/\\n/g, '\n').trim();
    if (!apiBase || !configuredPath || !apiKey || !privateKey) {
      return jsonError('Local Laravel connection is not configured. Check the server-only Laravel API settings.', 503);
    }

    const baseUrl = new URL(apiBase);
    if (baseUrl.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(baseUrl.hostname)) {
      return jsonError('Laravel API must use the local HTTP development server.', 503);
    }

    const source = request.nextUrl.searchParams.get('source') || 'all';
    const path = configuredPath.replace(/\/+$/, '');
    // The legacy clients endpoint provides the dashboard's consolidated view.
    // The data endpoint supports the other existing source selector options.
    const endpointPath = source === 'all'
      ? path
      : path.endsWith('/clients')
        ? `${path.slice(0, -'/clients'.length)}/data`
        : '';
    if (!endpointPath) return jsonError('LARAVEL_API_PATH must end in /clients to support the selected data source.', 503);

    const upstreamUrl = new URL(`${baseUrl.origin}${endpointPath}`);
    if (source !== 'all') upstreamUrl.searchParams.set('source', source);
    const timestamp = Math.floor(Date.now() / 1000).toString();
    const nonce = randomBytes(16).toString('hex');
    const bodyHash = createHash('sha256').update('').digest('hex');
    const canonical = ['GET', upstreamUrl.pathname, timestamp, nonce, bodyHash].join('\n');
    const signer = createSign('RSA-SHA256');
    signer.update(canonical);
    signer.end();
    const signature = signer.sign(privateKey, 'base64');

    const upstream = await fetch(upstreamUrl, {
      method: 'GET',
      headers: {
        Accept: 'application/json',
        'X-API-KEY': apiKey,
        'X-TIMESTAMP': timestamp,
        'X-NONCE': nonce,
        'X-SIGNATURE': signature,
      },
      cache: 'no-store',
      signal: AbortSignal.timeout(15000),
    }).catch(() => null);

    if (!upstream) return jsonError('Unable to reach the local Laravel API at 127.0.0.1:8000.', 503);
    const body = await upstream.json().catch(() => null);
    if (!upstream.ok) {
      const message = body && typeof body === 'object' && 'message' in body && typeof body.message === 'string'
        ? body.message
        : 'Laravel returned an error.';
      return jsonError(message, upstream.status);
    }
    if (!body || typeof body !== 'object' || !('data' in body)) {
      return jsonError('Laravel returned an unexpected JSON response.', 502);
    }

    return NextResponse.json(body, { headers: { 'Cache-Control': 'private, no-store' } });
  } catch (cause) {
    const message = cause instanceof Error ? cause.message : 'The local Laravel request failed.';
    return jsonError(message, 500);
  }
}
