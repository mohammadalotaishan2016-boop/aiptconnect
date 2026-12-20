import type { NextRequest } from 'next/server';

/**
 * CSRF guard for cookie-setting POST routes (e.g. login): true when a browser says the request came from another
 * site. Uses Sec-Fetch-Site (sent by all current browsers); falls back to comparing Origin with the Host header.
 * Requests without either header (server-to-server, tests) are not browser cross-site requests and pass.
 */
export function isCrossSiteRequest(req: NextRequest): boolean {
  const site = req.headers.get('sec-fetch-site');
  if (site) return site !== 'same-origin' && site !== 'none';
  const origin = req.headers.get('origin');
  if (!origin) return false;
  const host = req.headers.get('x-forwarded-host') ?? req.headers.get('host');
  try {
    return !host || new URL(origin).host !== host;
  } catch {
    return true;
  }
}
