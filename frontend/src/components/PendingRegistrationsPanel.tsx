'use client';

import { useCallback, useEffect, useState } from 'react';
import ActionIcon from './ActionIcon';
import InviteUserModal, { type InviteRegistration } from './InviteUserModal';

/**
 * L5a "Pending Client Approvals": client portal registrations waiting for approval in Laravel (source of truth),
 * shown in /users -> Need approval and read through the signed Laravel API Integration.
 * Administrators view, approve (Laravel creates the official portal client once) or reject (reason required).
 * After approval the existing invite window opens; the Supabase invitation stays a separate, retryable step
 * (also available later from Invitations -> Approved Laravel registrations).
 * Always mounted so the tab count is right; renders only while `visible`.
 */

type Registration = {
  id: number;
  reference: string;
  username: string;
  email: string;
  contact_person: string;
  company_name: string;
  phone: string | null;
  country: string | null;
  city: string | null;
  address: string | null;
  language: string | null;
  applicant_name: string | null;
  applicant_address: string | null;
  representative_name: string | null;
  representative_title: string | null;
  submitted_at: string | null;
};
type ListState = { rows: Registration[]; total: number; page: number; lastPage: number };
type Dialog = { kind: 'view' | 'approve' | 'reject'; registration: Registration } | null;
type Filters = { q: string; country: string };
const NO_FILTERS: Filters = { q: '', country: '' };

const CACHE_KEY = 'aipt:pending-registrations:v1';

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
  return Number.isNaN(date.getTime()) ? '-' : date.toLocaleString(undefined, { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function details(r: Registration): [string, string][] {
  return [
    ['Registration No.', r.reference],
    ['Approval status', 'Pending Approval'],
    ['Company name', r.company_name],
    ['Contact person', r.contact_person],
    ['Email', r.email],
    ['Username', r.username],
    ['Phone', r.phone ?? '-'],
    ['Country', r.country ?? '-'],
    ['City', r.city ?? '-'],
    ['Address', r.address ?? '-'],
    ['Language', r.language === 'ar' ? 'Arabic' : 'English'],
    ['Applicant name (Power of Attorney)', r.applicant_name ?? '-'],
    ['Applicant address (Power of Attorney)', r.applicant_address ?? '-'],
    ['Representative name', r.representative_name ?? '-'],
    ['Representative title', r.representative_title ?? '-'],
    ['Registration date', formatDate(r.submitted_at)],
  ];
}

type Props = { visible: boolean; onNotice: (message: string) => void; onTotal: (total: number) => void };

export default function PendingRegistrationsPanel({ visible, onNotice, onTotal }: Props) {
  const [list, setList] = useState<ListState | null>(null);
  const [page, setPage] = useState(1);
  const [filters, setFilters] = useState<Filters>(NO_FILTERS);
  const [draft, setDraft] = useState<Filters>(NO_FILTERS);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [forbidden, setForbidden] = useState(false);
  const [dialog, setDialog] = useState<Dialog>(null);
  const [reason, setReason] = useState('');
  const [busy, setBusy] = useState(false);
  const [dialogError, setDialogError] = useState('');
  const [inviting, setInviting] = useState<InviteRegistration | null>(null);

  const load = useCallback(async (targetPage: number, applied: Filters = NO_FILTERS) => {
    setLoading(true);
    const unfiltered = !applied.q && !applied.country;
    try {
      const params = new URLSearchParams({ page: String(targetPage) });
      if (applied.q) params.set('q', applied.q);
      if (applied.country) params.set('country', applied.country);
      const res = await fetch(`/api/admin/laravel-registrations/pending?${params}`, { cache: 'no-store' });
      const body = await res.json().catch(() => ({}));
      if (res.status === 403) {
        setForbidden(true);
        onTotal(0);
        try { window.sessionStorage.removeItem(CACHE_KEY); } catch { /* storage unavailable */ }
        return;
      }
      if (!res.ok) throw Error(typeof body.error === 'string' ? body.error : 'Unable to load pending registrations.');
      const next: ListState = {
        rows: Array.isArray(body.data) ? (body.data as Registration[]) : [],
        total: Number(body.total) || 0,
        page: Number(body.page) || targetPage,
        lastPage: Number(body.last_page) || 1,
      };
      setList(next);
      if (unfiltered) onTotal(next.total); // the counter always shows ALL pending registrations
      setError('');
      if (targetPage === 1 && unfiltered) {
        try { window.sessionStorage.setItem(CACHE_KEY, JSON.stringify(next)); } catch { /* storage unavailable */ }
      }
    } catch (cause) {
      setError(cause instanceof Error && cause.message ? cause.message : 'Unable to reach the service. Check your connection.');
    } finally {
      setLoading(false);
    }
  }, [onTotal]);

  useEffect(() => {
    const cached = readCache();
    if (cached) { setList(cached); onTotal(cached.total); }
    void load(1);
  }, [load, onTotal]);

  /** Reload the visible page and, when filtered, the unfiltered total for the counter. */
  const refreshAll = async () => {
    await load(page, filters);
    if (filters.q || filters.country) {
      const res = await fetch('/api/admin/laravel-registrations/pending?page=1', { cache: 'no-store' }).catch(() => null);
      const body = res?.ok ? await res.json().catch(() => null) : null;
      if (body && typeof body.total === 'number') onTotal(body.total);
    }
  };

  const open = (kind: 'view' | 'approve' | 'reject', registration: Registration) => {
    setDialog({ kind, registration });
    setReason('');
    setDialogError('');
  };
  const close = () => { if (!busy) setDialog(null); };

  const decide = async () => {
    if (!dialog || dialog.kind === 'view' || busy) return;
    const { kind, registration } = dialog;
    if (kind === 'reject' && reason.trim().length < 5) {
      setDialogError('Please enter the reason for the rejection (at least 5 characters).');
      return;
    }
    setBusy(true);
    setDialogError('');
    try {
      const res = await fetch(`/api/admin/laravel-registrations/${registration.id}/${kind}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(kind === 'reject' ? { reason: reason.trim() } : {}),
      });
      const body = await res.json().catch(() => ({}));
      if (!res.ok) {
        // The registration stays pending; show Laravel's (safe) reason and keep the dialog open.
        setDialogError(typeof body.error === 'string' ? body.error : 'The registration could not be updated. Please try again.');
        if (res.status === 404 || res.status === 409) void refreshAll();
        return;
      }
      setDialog(null);
      onNotice(typeof body.message === 'string' && body.message ? body.message : `Registration ${registration.reference} updated.`);
      void refreshAll();
      if (kind === 'approve' && (body.outcome === 'approved' || body.outcome === 'already_approved')) {
        setInviting({ id: registration.id, email: registration.email, reference: registration.reference, companyName: registration.company_name, contactPerson: registration.contact_person });
      }
    } catch {
      setDialogError('Unable to reach the service. Check your connection. Nothing was changed.');
    } finally {
      setBusy(false);
    }
  };

  if (forbidden) return null; // Only administrators (approve_pending_user) review registrations.

  const rows = list?.rows ?? [];
  const goTo = (target: number) => { setPage(target); void load(target, filters); };
  const applyFilters = (next: Filters) => {
    const clean = { q: next.q.trim().slice(0, 100), country: next.country.trim().slice(0, 100) };
    setFilters(clean);
    setDraft(clean);
    setPage(1);
    void load(1, clean);
  };
  const filtered = Boolean(filters.q || filters.country);

  return (
    <>
      {visible && (
        <div className="invitations-panel">
          <section aria-labelledby="pending-registrations-title">
            <div className="users-toolbar">
              <span className="inv-panel-title" id="pending-registrations-title">
                Pending Client Approvals{list ? ` (${list.total}${filtered ? ' matching' : ''})` : ''}
              </span>
              <button type="button" className="client-refresh" onClick={() => void refreshAll()} disabled={loading} title="Refresh">
                <ActionIcon name="refresh" />
                <span className="aipt-action-label">{loading ? 'Loading…' : 'Refresh'}</span>
              </button>
            </div>
            <form
              className="users-toolbar"
              role="search"
              aria-label="Search pending client approvals"
              onSubmit={(event) => { event.preventDefault(); applyFilters(draft); }}
            >
              <label>
                <ActionIcon name="search" />
                <input
                  type="search"
                  maxLength={100}
                  value={draft.q}
                  onChange={(event) => setDraft({ ...draft, q: event.target.value })}
                  placeholder="Registration No., company, contact, email or username"
                  aria-label="Search registrations"
                />
              </label>
              <label>
                <input
                  type="text"
                  maxLength={100}
                  value={draft.country}
                  onChange={(event) => setDraft({ ...draft, country: event.target.value })}
                  placeholder="Country"
                  aria-label="Filter by country"
                />
              </label>
              <button type="submit" disabled={loading}>Search</button>
              {filtered && <button type="button" onClick={() => applyFilters(NO_FILTERS)} disabled={loading}>Clear</button>}
            </form>
            {error && <p className="country-page-error" role="alert">{error}</p>}
            <div className="country-table-wrap">
              <table className="users-table" aria-busy={loading}>
                <thead>
                  <tr>
                    <th>Registration No.</th>
                    <th>Client / Company</th>
                    <th>Contact Person</th>
                    <th>Email Address</th>
                    <th>Country</th>
                    <th>Registration Date</th>
                    <th>Status</th>
                    <th aria-label="Actions"><ActionIcon name="more" /></th>
                  </tr>
                </thead>
                <tbody>
                  {!list && loading ? (
                    <tr><td colSpan={8} className="country-state">Loading pending client approvals…</td></tr>
                  ) : rows.length === 0 ? (
                    <tr><td colSpan={8} className="country-state">{error ? 'Pending client approvals could not be loaded.' : filtered ? 'No pending registrations match the search.' : 'No client registrations are waiting for approval.'}</td></tr>
                  ) : rows.map((row) => (
                    <tr key={row.id}>
                      <td><b>{row.reference}</b></td>
                      <td>{row.company_name || '-'}</td>
                      <td>{row.contact_person || '-'}</td>
                      <td>{row.email}</td>
                      <td>{row.country ?? '-'}</td>
                      <td>{formatDate(row.submitted_at)}</td>
                      <td><span className="statement-status pending">Pending Approval</span></td>
                      <td>
                        <div className="user-actions">
                          <button type="button" onClick={() => open('view', row)} title={`View details of ${row.reference}`}>View</button>
                          <button type="button" onClick={() => open('approve', row)} data-action="approve" title={`Approve ${row.reference}`}>
                            <ActionIcon name="approve" /><span className="aipt-action-label">Approve</span>
                          </button>
                          <button type="button" onClick={() => open('reject', row)} title={`Reject ${row.reference}`}>Reject</button>
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            {list && list.lastPage > 1 && (
              <nav className="country-pagination" aria-label="Pending registrations pages">
                <p>Page {list.page} of {list.lastPage}</p>
                <div>
                  <button type="button" onClick={() => goTo(page - 1)} disabled={loading || page <= 1} aria-label="Previous page">‹</button>
                  <button type="button" onClick={() => goTo(page + 1)} disabled={loading || page >= list.lastPage} aria-label="Next page">›</button>
                </div>
              </nav>
            )}
          </section>
        </div>
      )}

      {dialog && (
        <div className="company-verify-backdrop" onMouseDown={close}>
          <section
            className="company-verify-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="pending-registration-title"
            onMouseDown={(event) => event.stopPropagation()}
          >
            <button type="button" className="company-verify-close" onClick={close} disabled={busy} aria-label="Close">×</button>
            <span>{dialog.kind === 'view' ? 'REGISTRATION DETAILS' : dialog.kind === 'approve' ? 'APPROVE REGISTRATION' : 'REJECT REGISTRATION'}</span>
            <h2 id="pending-registration-title">{dialog.registration.company_name || dialog.registration.reference}</h2>
            {dialog.kind === 'view' && details(dialog.registration).map(([label, value]) => (
              <p key={label}><b>{label}:</b> {value}</p>
            ))}
            {dialog.kind === 'approve' && (
              <>
                <p><b>Registration No.:</b> {dialog.registration.reference}</p>
                <p><b>Contact:</b> {dialog.registration.contact_person} ({dialog.registration.email})</p>
                <p>Approving creates the official client portal account in Laravel. Next you can send the AIPTConnect invitation.</p>
              </>
            )}
            {dialog.kind === 'reject' && (
              <>
                <p><b>Registration No.:</b> {dialog.registration.reference} ({dialog.registration.email})</p>
                <label>
                  <span>Reason (emailed to the applicant) <em>*</em></span>
                  <textarea
                    rows={4}
                    minLength={5}
                    maxLength={1000}
                    value={reason}
                    onChange={(event) => setReason(event.target.value)}
                    disabled={busy}
                    autoFocus
                    required
                  />
                </label>
              </>
            )}
            {dialogError && <p className="modal-error" role="alert">{dialogError}</p>}
            <div className="user-actions">
              {dialog.kind === 'view' && (
                <>
                  <button type="button" onClick={() => open('approve', dialog.registration)} data-action="approve" title="Approve Registration">
                    <ActionIcon name="approve" /><span className="aipt-action-label">Approve Registration</span>
                  </button>
                  <button type="button" onClick={() => open('reject', dialog.registration)}>Reject Registration</button>
                </>
              )}
              {dialog.kind === 'approve' && (
                <button type="button" onClick={() => void decide()} disabled={busy} data-action="approve" title="Approve">
                  <ActionIcon name="approve" /><span className="aipt-action-label">{busy ? 'Approving…' : 'Confirm Approval'}</span>
                </button>
              )}
              {dialog.kind === 'reject' && (
                <button type="button" onClick={() => void decide()} disabled={busy || reason.trim().length < 5}>
                  {busy ? 'Rejecting…' : 'Confirm Rejection'}
                </button>
              )}
              <button type="button" onClick={close} disabled={busy} data-action="cancel" title="Close">
                <ActionIcon name="cancel" /><span className="aipt-action-label">{dialog.kind === 'view' ? 'Close' : 'Cancel'}</span>
              </button>
            </div>
          </section>
        </div>
      )}

      {inviting && (
        <InviteUserModal
          registration={inviting}
          onClose={() => setInviting(null)}
          onSent={(message) => onNotice(message)}
        />
      )}
    </>
  );
}
