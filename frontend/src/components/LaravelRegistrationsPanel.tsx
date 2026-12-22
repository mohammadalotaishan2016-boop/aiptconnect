'use client';

import { useCallback, useEffect, useState } from 'react';
import ActionIcon from './ActionIcon';
import InviteUserModal, { type InviteRegistration } from './InviteUserModal';

/**
 * L5a: Laravel registrations that a Laravel administrator approved and that still need AIPTConnect portal access.
 * The AIPTConnect administrator sends (or retries) the existing Supabase invitation from here; the result is
 * reported back to Laravel by the server. Shows the last list from this session instantly, then refreshes.
 */

type Row = {
  id: number;
  reference: string;
  email: string;
  company_name: string;
  contact_person: string;
  country: string | null;
  approved_at: string | null;
  invitation_status: 'awaiting' | 'sent' | 'failed' | 'account_exists';
  invitation_error: string | null;
  invitation_attempts: number;
};
type ListState = { rows: Row[]; total: number; page: number; lastPage: number };

const CACHE_KEY = 'aipt:laravel-registrations:v1';
const STATUS: Record<Row['invitation_status'], { label: string; className: string; action: string }> = {
  // Supabase invitation status, kept separate from the Laravel approval status (always "Approved" here).
  awaiting: { label: 'Invitation Not Started', className: 'pending', action: 'Send Invitation' },
  sent: { label: 'Invitation Sent', className: 'pending', action: 'Resend' },
  failed: { label: 'Invitation Failed – Retry Available', className: 'revoked', action: 'Retry' },
  account_exists: { label: 'Account Already Exists', className: 'expired', action: 'Retry' },
};

function readCache(): ListState | null {
  try {
    const raw = window.sessionStorage.getItem(CACHE_KEY);
    return raw ? (JSON.parse(raw) as ListState) : null;
  } catch {
    return null;
  }
}

function formatDate(value: string | null): string {
  if (!value) return '-';
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? '-' : date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
}

export default function LaravelRegistrationsPanel({ onInvited }: { onInvited: (message: string) => void }) {
  const [list, setList] = useState<ListState | null>(null);
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [inviting, setInviting] = useState<InviteRegistration | null>(null);
  const [forbidden, setForbidden] = useState(false);

  const load = useCallback(async (targetPage: number) => {
    setLoading(true);
    try {
      const res = await fetch(`/api/admin/laravel-registrations?page=${targetPage}`, { cache: 'no-store' });
      const body = await res.json().catch(() => ({}));
      if (res.status === 403) {
        setForbidden(true);
        try { window.sessionStorage.removeItem(CACHE_KEY); } catch { /* storage unavailable */ }
        return;
      }
      if (!res.ok) throw Error(typeof body.error === 'string' ? body.error : 'Unable to load approved registrations.');
      const next: ListState = {
        rows: Array.isArray(body.data) ? (body.data as Row[]) : [],
        total: Number(body.total) || 0,
        page: Number(body.page) || targetPage,
        lastPage: Number(body.last_page) || 1,
      };
      setList(next);
      setError('');
      if (targetPage === 1) {
        try { window.sessionStorage.setItem(CACHE_KEY, JSON.stringify(next)); } catch { /* storage unavailable */ }
      }
    } catch (cause) {
      setError(cause instanceof Error && cause.message ? cause.message : 'Unable to reach the service. Check your connection.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    const cached = readCache();
    if (cached) setList(cached);
    void load(1);
  }, [load]);

  if (forbidden) return null; // Only administrators (invite_user) send invitations.
  const rows = list?.rows ?? [];
  const goTo = (target: number) => { setPage(target); void load(target); };

  return (
    <section className="laravel-registrations-panel" aria-labelledby="laravel-registrations-title">
      <div className="users-toolbar">
        <span className="inv-panel-title" id="laravel-registrations-title">
          Approved Laravel registrations{list ? ` (${list.total})` : ''}
        </span>
        <button type="button" className="client-refresh" onClick={() => void load(page)} disabled={loading} title="Refresh">
          <ActionIcon name="refresh" />
          <span className="aipt-action-label">{loading ? 'Loading…' : 'Refresh'}</span>
        </button>
      </div>
      {error && <p className="country-page-error" role="alert">{error}</p>}
      <div className="country-table-wrap">
        <table className="users-table" aria-busy={loading}>
          <thead>
            <tr>
              <th>Company / Registration No.</th>
              <th>Contact Person</th>
              <th>Email Address</th>
              <th>Country</th>
              <th>Approved (Laravel)</th>
              <th>Supabase Invitation</th>
              <th aria-label="Actions"><ActionIcon name="more" /></th>
            </tr>
          </thead>
          <tbody>
            {!list && loading ? (
              <tr><td colSpan={7} className="country-state">Loading approved registrations…</td></tr>
            ) : rows.length === 0 ? (
              <tr><td colSpan={7} className="country-state">{error ? 'Approved registrations could not be loaded.' : 'No approved Laravel registrations are waiting for an invitation.'}</td></tr>
            ) : rows.map((row) => {
              const status = STATUS[row.invitation_status] ?? STATUS.awaiting;
              return (
                <tr key={row.id}>
                  <td><b>{row.company_name || '-'}</b><small>{row.reference}</small></td>
                  <td>{row.contact_person || '-'}</td>
                  <td>{row.email}</td>
                  <td>{row.country ?? '-'}</td>
                  <td>{formatDate(row.approved_at)}</td>
                  <td>
                    <span className={`statement-status ${status.className}`}>{status.label}</span>
                    {row.invitation_error && <small>{row.invitation_error}</small>}
                  </td>
                  <td>
                    <div className="user-actions">
                      <button
                        type="button"
                        onClick={() => setInviting({ id: row.id, email: row.email, reference: row.reference, companyName: row.company_name, contactPerson: row.contact_person })}
                        title={`${status.action} invitation for ${row.email}`}
                      >
                        {status.action}
                      </button>
                    </div>
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>
      {list && list.lastPage > 1 && (
        <nav className="country-pagination" aria-label="Approved registrations pages">
          <p>Page {list.page} of {list.lastPage}</p>
          <div>
            <button type="button" onClick={() => goTo(page - 1)} disabled={loading || page <= 1} aria-label="Previous page">‹</button>
            <button type="button" onClick={() => goTo(page + 1)} disabled={loading || page >= list.lastPage} aria-label="Next page">›</button>
          </div>
        </nav>
      )}
      {inviting && (
        <InviteUserModal
          registration={inviting}
          onClose={() => setInviting(null)}
          onSent={(message) => { onInvited(message); void load(page); }}
        />
      )}
    </section>
  );
}
