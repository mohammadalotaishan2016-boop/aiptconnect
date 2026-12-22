'use client';

import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';

/**
 * L5a: "Pending Client Approvals: N" on /overview. Reads the count from the signed Laravel API Integration
 * (via /api/admin/laravel-registrations/pending, administrators only) and links to /users -> Need approval.
 * Hidden for non-administrators and while the count is unknown; shows a short message if Laravel is unavailable.
 */
export default function PendingApprovalsCard() {
  const router = useRouter();
  const [total, setTotal] = useState<number | null>(null);
  const [unavailable, setUnavailable] = useState(false);

  useEffect(() => {
    let cancelled = false;
    void (async () => {
      try {
        const res = await fetch('/api/admin/laravel-registrations/pending?page=1', { cache: 'no-store' });
        if (res.status === 401 || res.status === 403) return; // not an administrator: hide
        const body = await res.json().catch(() => null);
        if (cancelled) return;
        if (!res.ok || typeof body?.total !== 'number') { setUnavailable(true); return; }
        setTotal(body.total);
      } catch {
        if (!cancelled) setUnavailable(true);
      }
    })();
    return () => { cancelled = true; };
  }, []);

  if (total === null && !unavailable) return null;

  return (
    <section className="overview-message" aria-label="Pending Client Approvals">
      <b>Pending Client Approvals:</b>
      <span>{unavailable ? 'Laravel registrations could not be loaded right now.' : total}</span>
      <button type="button" onClick={() => router.push('/users?tab=pending')}>
        {unavailable ? 'Open Need approval' : total ? 'Review now' : 'View'}
      </button>
    </section>
  );
}
