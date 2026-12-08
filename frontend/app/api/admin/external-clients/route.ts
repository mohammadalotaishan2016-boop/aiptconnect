import { createHash, createSign, randomBytes } from 'node:crypto';
import { NextRequest, NextResponse } from 'next/server';
import { requireRole } from '../../../../src/lib/guards';

export const dynamic = 'force-dynamic';

function jsonError(error: string, status: number) {
  return NextResponse.json({ error }, { status, headers: { 'Cache-Control': 'private, no-store' } });
}

export async function GET(request: NextRequest) {
  try {
    // Shared server guard: active administrator only (throws 401/403).
    await requireRole(['administrator']);

    const apiBase = process.env.LARAVEL_API_URL?.trim().replace(/\/+$/, '');
    const configuredPath = process.env.LARAVEL_API_PATH?.trim();
    const apiKey = process.env.LARAVEL_API_KEY?.trim();
    const privateKey = process.env.LARAVEL_API_PRIVATE_KEY?.replace(/\\n/g, '\n').trim();
    if (!apiBase || !configuredPath || !apiKey || !privateKey) {
      return jsonError('External data is not configured yet.', 503);
    }

    // Production must use HTTPS. Plain HTTP is allowed only for the local Artisan server.
    const baseUrl = new URL(apiBase);
    const isLocalHttp = baseUrl.protocol === 'http:' && ['127.0.0.1', 'localhost'].includes(baseUrl.hostname);
    if (baseUrl.protocol !== 'https:' && !isLocalHttp) {
      console.error('external-clients: LARAVEL_API_URL must be https (or http on 127.0.0.1/localhost).');
      return jsonError('External data connection is misconfigured.', 503);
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

    if (!upstream) {
      console.error(`external-clients: Laravel API unreachable at ${baseUrl.origin}`);
      return jsonError('Unable to reach the Laravel API. Please try again later.', 503);
    }
    const body = await upstream.json().catch(() => null);
    if (!upstream.ok) {
      const message = body && typeof body === 'object' && 'message' in body && typeof body.message === 'string'
        ? body.message
        : 'Laravel returned an error.';
      if (upstream.status >= 500) {
        // Laravel 5xx messages can contain raw SQL, host and database names. Log server-side only.
        console.error(`external-clients: Laravel ${upstream.status} for source=${source}:`, message);
        return jsonError('This data section could not be loaded from Laravel. Please try again later.', 502);
      }
      return jsonError(message, upstream.status);
    }
    if (!body || typeof body !== 'object' || !('data' in body)) {
      return jsonError('Laravel returned an unexpected JSON response.', 502);
    }

    return NextResponse.json(body, { headers: { 'Cache-Control': 'private, no-store' } });
  } catch (cause) {
    // Auth errors from requireRole carry a safe message and a 401/403 status.
    const status = (cause as { status?: number })?.status;
    if (status === 401 || status === 403) {
      return jsonError((cause as Error).message, status);
    }
    // Never return raw internal error text (e.g. key parsing details) to the browser.
    console.error('external-clients route error:', cause instanceof Error ? cause.message : cause);
    return jsonError('Unable to load external data. Please try again.', 500);
  }
}
