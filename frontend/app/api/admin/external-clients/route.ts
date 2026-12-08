import { NextRequest, NextResponse } from 'next/server';
import { requireRole } from '../../../../src/lib/guards';
import { laravelErrorResponse, laravelGet } from '../../../../src/lib/laravel-api';

export const dynamic = 'force-dynamic';
const headers = { 'Cache-Control': 'private, no-store' };

export async function GET(request: NextRequest) {
  try {
    // Shared server guard: active administrator only (throws 401/403).
    await requireRole(['administrator']);
    const body = await laravelGet(request.nextUrl.searchParams.get('source') || 'all');
    return NextResponse.json(body, { headers });
  } catch (cause) {
    const { error, status } = laravelErrorResponse(cause, 'external-clients route');
    return NextResponse.json({ error }, { status, headers });
  }
}
