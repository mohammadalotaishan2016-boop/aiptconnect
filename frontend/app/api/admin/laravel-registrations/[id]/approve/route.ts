import { NextRequest } from 'next/server';
import { handleRegistrationDecision } from '../../../../../../src/lib/registration-decision-route';

export const dynamic = 'force-dynamic';

/** POST /api/admin/laravel-registrations/{id}/approve: administrators only; Laravel creates the portal client once (L5a). */
export function POST(request: NextRequest, context: { params: Promise<{ id: string }> }) {
  return handleRegistrationDecision(request, context, 'approve');
}
