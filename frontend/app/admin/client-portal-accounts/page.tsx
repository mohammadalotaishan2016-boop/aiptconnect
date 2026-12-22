'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import ActionIcon from '../../../src/components/ActionIcon';
import DataTransfer from '../../../src/components/DataTransfer';
import DeviceManagementPanel from '../../../src/components/DeviceManagementPanel';
import InviteClientUserModal from '../../../src/components/InviteClientUserModal';
import LaravelLinksPanel from '../../../src/components/LaravelLinksPanel';
import LaravelRegistrationsPanel from '../../../src/components/LaravelRegistrationsPanel';
import PendingRegistrationsPanel from '../../../src/components/PendingRegistrationsPanel';
import {
  fetchAdminUsers, fetchInvitations, formatUserDate, resendInvitationRequest, revokeInvitationRequest, updateAdminUser,
  type AdminUser, type AdminUserChange,
} from '../../../src/lib/admin-users';
import '../../users/laravel-links.css';
import './client-portal-accounts.css';

/**
 * Client Portal Accounts (administrators only: middleware guards /admin/*, every API call is checked on the server).
 * Client accounts from /api/admin/users (role "client"), Laravel registrations waiting for approval
 * (PendingRegistrationsPanel, signed Laravel API) and client invitations. All actions reuse the existing endpoints,
 * including Unlock (PUT /api/admin/users/[id] { unlock: true }). /users is unchanged.
 */

type Tab = 'all' | 'pending' | 'approved' | 'suspended' | 'active' | 'inactive' | 'locked' | 'invitations';
type SortKey = 'name' | 'email' | 'company' | 'status' | 'last' | 'registered';
type Confirm = { user: AdminUser; change: AdminUserChange; title: string; text: string; button: string; done: string } | null;

const TABS: Tab[] = ['all', 'pending', 'approved', 'suspended', 'active', 'inactive', 'locked', 'invitations'];
const TAB_LABELS: Record<Tab, string> = {
  all: 'All client accounts', pending: 'Need approval', approved: 'Approved', suspended: 'Suspended',
  active: 'Active', inactive: 'Deactivated', locked: 'Locked', invitations: 'Invitations',
};
const MATCHES: Record<Exclude<Tab, 'invitations'>, (user: AdminUser) => boolean> = {
  all: () => true,
  pending: (user) => user.approval_status === 'pending',
  approved: (user) => user.approval_status === 'approved',
  suspended: (user) => user.approval_status === 'suspended',
  active: (user) => user.account_status === 'active',
  inactive: (user) => user.account_status === 'inactive',
  locked: (user) => user.locked,
};
const EMPTY_TEXT: Record<Exclude<Tab, 'invitations'>, string> = {
  all: 'No client portal accounts yet.', pending: 'No client accounts are waiting for approval.',
  approved: 'No approved client accounts.', suspended: 'No suspended client accounts.',
  active: 'No active client accounts.', inactive: 'No deactivated client accounts.', locked: 'No locked client accounts.',
};
const APPROVAL_LABEL: Record<AdminUser['approval_status'], string> = {
  pending: 'Need approval', approved: 'Approved', rejected: 'Rejected', suspended: 'Suspended',
};
const EXPORT_COLUMNS = [
  { key: 'full_name', label: 'Full name' }, { key: 'email', label: 'Email' }, { key: 'company_name', label: 'Company' },
  { key: 'approval_status', label: 'Approval' }, { key: 'account_status', label: 'Account' }, { key: 'locked', label: 'Locked' },
  { key: 'last_login_at', label: 'Last login' }, { key: 'registration_date', label: 'Registered' },
];
const USERS_KEY = ['admin-users'] as const;
const INVITATIONS_KEY = ['admin-invitations'] as const;

function sortValue(user: AdminUser, key: SortKey): string {
  if (key === 'name') return user.full_name.toLowerCase();
  if (key === 'email') return user.email.toLowerCase();
  if (key === 'company') return (user.company_name || '').toLowerCase();
  if (key === 'status') return user.approval_status;
  if (key === 'last') return user.last_login_at ?? '';
  return user.registration_date ?? '';
}

export default function ClientPortalAccountsPage() {
  const queryClient = useQueryClient();
  const [tab, setTab] = useState<Tab>('all');
  const [query, setQuery] = useState('');
  const [sort, setSort] = useState<SortKey>('registered');
  const [ascending, setAscending] = useState(false);
  const [page, setPage] = useState(1);
  const [pageSize, setPageSize] = useState(25);
  const [notice, setNotice] = useState('');
  const [actionError, setActionError] = useState('');
  const [busy, setBusy] = useState<string | null>(null);
  const [confirm, setConfirm] = useState<Confirm>(null);
  const [reviewUser, setReviewUser] = useState<AdminUser | null>(null);
  const [deviceUserId, setDeviceUserId] = useState<string | null>(null);
  const [linkUser, setLinkUser] = useState<AdminUser | null>(null);
  const [inviteOpen, setInviteOpen] = useState(false);
  const [pendingRegistrations, setPendingRegistrations] = useState(0);

  // Cached list shows at once; refreshes in the background every 30 s (same rhythm as /users).
  const usersQuery = useQuery({ queryKey: USERS_KEY, queryFn: fetchAdminUsers, refetchInterval: 30000 });
  const invitationsQuery = useQuery({ queryKey: INVITATIONS_KEY, queryFn: fetchInvitations });
  const clients = useMemo(() => (usersQuery.data ?? []).filter((user) => user.role === 'client'), [usersQuery.data]);
  const clientInvitations = useMemo(() => (invitationsQuery.data ?? []).filter((inv) => inv.role === 'client'), [invitationsQuery.data]);
  const loading = usersQuery.isPending;
  const loadError = usersQuery.error ? usersQuery.error.message || 'Unable to load client accounts.' : '';

  // /admin/client-portal-accounts?tab=locked (etc.) opens that tab.
  useEffect(() => {
    const requested = new URLSearchParams(window.location.search).get('tab') as Tab | null;
    if (requested && TABS.includes(requested)) setTab(requested);
  }, []);

  const counts = useMemo(() => {
    const result = {} as Record<Tab, number>;
    for (const key of TABS) {
      result[key] = key === 'invitations'
        ? clientInvitations.filter((inv) => inv.status === 'pending').length
        : clients.filter(MATCHES[key]).length;
    }
    result.pending += pendingRegistrations;
    return result;
  }, [clients, clientInvitations, pendingRegistrations]);

  const visible = useMemo(() => {
    if (tab === 'invitations') return [];
    const term = query.trim().toLowerCase();
    const factor = ascending ? 1 : -1;
    return clients
      .filter(MATCHES[tab])
      .filter((user) => !term || `${user.full_name} ${user.email} ${user.company_name}`.toLowerCase().includes(term))
      .sort((a, b) => {
        const left = sortValue(a, sort);
        const right = sortValue(b, sort);
        return (left > right ? 1 : left < right ? -1 : 0) * factor;
      });
  }, [clients, tab, query, sort, ascending]);

  const pages = Math.max(1, Math.ceil(visible.length / pageSize));
  const safePage = Math.min(page, pages);
  const rows = visible.slice((safePage - 1) * pageSize, safePage * pageSize);

  const changeTab = (next: Tab) => { setTab(next); setPage(1); };
  const sortBy = (key: SortKey) => {
    if (key === sort) setAscending((value) => !value);
    else { setSort(key); setAscending(true); }
    setPage(1);
  };
  const refresh = () => {
    void usersQuery.refetch();
    void invitationsQuery.refetch();
  };

  const runChange = useCallback(async (user: AdminUser, change: AdminUserChange, message: string) => {
    setBusy(user.id);
    setActionError('');
    try {
      const body = await updateAdminUser(user.id, change);
      const approved = 'approval_status' in change && change.approval_status === 'approved';
      setNotice(approved && body.email_delivered === false ? `${message} Approval email could not be delivered; check SES configuration.` : message);
      await queryClient.invalidateQueries({ queryKey: USERS_KEY });
      // Same as /users: after approving a client, offer the optional Laravel record links.
      if (approved) setLinkUser(user);
    } catch (cause) {
      setActionError(cause instanceof Error ? cause.message : 'Unable to update the account.');
    } finally {
      setBusy(null);
    }
  }, [queryClient]);

  const invitationAction = async (id: string, kind: 'resend' | 'revoke') => {
    setBusy(id);
    setActionError('');
    try {
      if (kind === 'revoke') {
        await revokeInvitationRequest(id);
        setNotice('Invitation revoked.');
      } else {
        const body = await resendInvitationRequest(id);
        setNotice(body.email_delivered === false ? 'Invitation renewed but email could not be delivered. Check SES configuration.' : 'Invitation resent.');
      }
      await queryClient.invalidateQueries({ queryKey: INVITATIONS_KEY });
    } catch (cause) {
      setActionError(cause instanceof Error ? cause.message : 'Unable to update the invitation.');
    } finally {
      setBusy(null);
    }
  };

  const ask = (user: AdminUser, change: AdminUserChange, title: string, text: string, button: string, done: string) =>
    setConfirm({ user, change, title, text, button, done });

  const userActions = (user: AdminUser) => {
    const name = user.full_name || user.email;
    return (
      <details className="user-action-menu">
        <summary aria-label={`Manage ${name}`}>Manage <span aria-hidden="true">⌄</span></summary>
        <fieldset disabled={Boolean(busy)}>
          <div className="user-actions">
            <button type="button" onClick={() => setReviewUser(user)}>Review</button>
            <button type="button" onClick={() => setDeviceUserId(user.id)}>View Devices</button>
            {user.approval_status === 'approved' && <button type="button" onClick={() => setLinkUser(user)}>Laravel links</button>}
            {(user.approval_status === 'pending' || user.approval_status === 'rejected') && (
              <button type="button" data-action="approve" title="Approve" onClick={() => void runChange(user, { approval_status: 'approved' }, 'Account approved.')}>
                <ActionIcon name="approve" /><span className="aipt-action-label">Approve</span>
              </button>
            )}
            {user.approval_status === 'suspended' && (
              <button type="button" onClick={() => void runChange(user, { approval_status: 'approved' }, 'Account reactivated.')}>Reactivate</button>
            )}
            {user.approval_status === 'pending' && (
              <button type="button" onClick={() => ask(user, { approval_status: 'rejected' }, 'Reject account', `Reject the client portal account for ${name}? They will not be able to log in.`, 'Reject', 'Account rejected.')}>Reject</button>
            )}
            {user.approval_status === 'approved' && (
              <button type="button" onClick={() => ask(user, { approval_status: 'suspended' }, 'Suspend account', `Suspend ${name}? They will not be able to log in until the account is reactivated.`, 'Suspend', 'Account suspended.')}>Suspend</button>
            )}
            {user.account_status === 'active' ? (
              <button type="button" onClick={() => ask(user, { account_status: 'inactive' }, 'Deactivate account', `Deactivate ${name}? They will not be able to log in until the account is activated again.`, 'Deactivate', 'Account deactivated.')}>Deactivate</button>
            ) : (
              <button type="button" onClick={() => void runChange(user, { account_status: 'active' }, 'Account activated.')}>Activate</button>
            )}
            {user.locked && (
              <button type="button" onClick={() => void runChange(user, { unlock: true }, 'Account unlocked.')}>Unlock Account</button>
            )}
          </div>
        </fieldset>
      </details>
    );
  };

  const heading = (label: string, key: SortKey) => (
    <button className="statement-sort" type="button" onClick={() => sortBy(key)} aria-label={`Sort by ${label}`}>
      {label} {sort === key ? (ascending ? '↑' : '↓') : '↕'}
    </button>
  );

  const exportRows = async () => visible.map((user) => ({
    full_name: user.full_name, email: user.email, company_name: user.company_name || '',
    approval_status: APPROVAL_LABEL[user.approval_status], account_status: user.account_status === 'active' ? 'Active' : 'Deactivated',
    locked: user.locked ? 'Yes' : 'No', last_login_at: formatUserDate(user.last_login_at), registration_date: formatUserDate(user.registration_date),
  }));

  const stats: [string, number, 'view' | 'approve' | 'hide'][] = [
    ['Need approval', counts.pending, 'view'],
    ['Active', counts.active, 'approve'],
    ['Suspended', counts.suspended, 'hide'],
    ['Locked', counts.locked, 'hide'],
  ];

  return (
    <main className="procedure-page users-page">
      <section>
        <header className="countries-topbar">
          <p>Home <i>/</i> <b>Client Portal Accounts</b></p>
        </header>
        <div className="countries-heading">
          <div>
            <h1><span className="users-title-icon" aria-hidden="true"><ActionIcon name="users" /></span>Client Portal Accounts</h1>
            <p>Approve, reject, suspend, deactivate and unlock client portal accounts.</p>
          </div>
          <div className="users-heading-actions">
            <a href="/users" className="users-secondary-link">All users</a>
            <button type="button" className="users-primary-link" onClick={() => setInviteOpen(true)}>Invite Client</button>
            <button type="button" className="client-refresh" onClick={refresh} disabled={usersQuery.isFetching} data-action="refresh" title="Refresh">
              <ActionIcon name="refresh" /><span className="aipt-action-label">{usersQuery.isFetching ? 'Refreshing…' : 'Refresh'}</span>
            </button>
          </div>
        </div>

        <section className="users-stat-grid" aria-label="Client account summary">
          {stats.map(([label, count, icon]) => (
            <article className="users-stat-card" key={label}>
              <span className="users-stat-icon" aria-hidden="true"><ActionIcon name={icon} /></span>
              <div><span>{label}</span><b>{loading ? '…' : count}</b></div>
            </article>
          ))}
        </section>

        {notice && <div className="country-toast" role="status">{notice}<button type="button" aria-label="Dismiss" onClick={() => setNotice('')}>×</button></div>}
        {actionError && <p className="country-page-error" role="alert">{actionError}</p>}
        {loadError && (
          <p className="country-page-error" role="alert">
            {loadError} <button type="button" className="users-secondary-link" onClick={refresh}>Retry</button>
          </p>
        )}

        <section className="country-table-card">
          <nav className="statement-tabs" aria-label="Client account filters">
            {TABS.map((key) => (
              <button key={key} type="button" className={tab === key ? 'active' : ''} aria-pressed={tab === key} onClick={() => changeTab(key)}>
                {TAB_LABELS[key]} ({loading && key !== 'invitations' ? '…' : counts[key]})
              </button>
            ))}
          </nav>

          {tab === 'invitations' && (
            <div className="invitations-panel">
              <LaravelRegistrationsPanel onInvited={(message) => { setNotice(message); void invitationsQuery.refetch(); }} />
              <div className="users-toolbar">
                <span className="inv-panel-title">Client invitations</span>
                <button type="button" className="client-refresh" onClick={() => void invitationsQuery.refetch()} disabled={invitationsQuery.isFetching} title="Refresh">
                  <ActionIcon name="refresh" /><span className="aipt-action-label">{invitationsQuery.isFetching ? 'Loading…' : 'Refresh'}</span>
                </button>
              </div>
              {invitationsQuery.error && <p className="country-page-error" role="alert">{invitationsQuery.error.message || 'Unable to load invitations.'}</p>}
              <div className="country-table-wrap">
                <table className="users-table">
                  <thead>
                    <tr><th>Email</th><th>Client</th><th>Max devices</th><th>Invited</th><th>Expires</th><th>Status</th><th aria-label="Actions"><ActionIcon name="more" /></th></tr>
                  </thead>
                  <tbody>
                    {invitationsQuery.isPending ? (
                      Array.from({ length: 4 }).map((_, index) => (
                        <tr key={`inv-skeleton-${index}`}>{Array.from({ length: 7 }).map((__, cell) => <td key={cell}><span className="skeleton cpa-skeleton" /></td>)}</tr>
                      ))
                    ) : clientInvitations.length === 0 ? (
                      <tr><td colSpan={7} className="country-state">No client invitations yet.</td></tr>
                    ) : clientInvitations.map((inv) => (
                      <tr key={inv.id}>
                        <td>{inv.email}</td>
                        <td>{inv.client_name ?? '—'}</td>
                        <td>{inv.max_devices}</td>
                        <td>{formatUserDate(inv.created_at)}</td>
                        <td>{formatUserDate(inv.expires_at)}</td>
                        <td><span className={`statement-status ${inv.status}`}>{inv.status.charAt(0).toUpperCase() + inv.status.slice(1)}</span></td>
                        <td>
                          {inv.status === 'pending' && (
                            <div className="user-actions">
                              <button type="button" disabled={busy === inv.id} onClick={() => void invitationAction(inv.id, 'resend')}>Resend</button>
                              <button type="button" disabled={busy === inv.id} onClick={() => void invitationAction(inv.id, 'revoke')}>Revoke</button>
                            </div>
                          )}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {/* Always mounted so "Need approval" counts the Laravel registrations; shown only on that tab. */}
          <PendingRegistrationsPanel visible={tab === 'pending'} onNotice={setNotice} onTotal={setPendingRegistrations} />

          {tab !== 'invitations' && (
            <>
              {tab === 'pending' && <h2 className="inv-panel-title cpa-section-title">Client portal accounts waiting for approval</h2>}
              <div className="users-toolbar">
                <label className="users-search-field" aria-label="Search client accounts">
                  <ActionIcon name="search" />
                  <input type="search" maxLength={100} value={query} onChange={(event) => { setQuery(event.target.value); setPage(1); }} placeholder="Search name, email or company..." />
                </label>
                <button type="button" onClick={() => { setQuery(''); setPage(1); }} disabled={!query}><ActionIcon name="refresh" /> Clear</button>
                <span>{visible.length} account{visible.length === 1 ? '' : 's'}</span>
              </div>
              <div className="data-toolbar">
                <DataTransfer title={`Client Portal Accounts - ${TAB_LABELS[tab]}`} columns={EXPORT_COLUMNS} getRows={exportRows} disabled={loading || visible.length === 0} />
              </div>
              <div className="country-table-wrap">
                <table className="users-table" aria-busy={loading}>
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>{heading('Full name', 'name')}</th>
                      <th>{heading('Email', 'email')}</th>
                      <th>{heading('Company', 'company')}</th>
                      <th>{heading('Approval', 'status')}</th>
                      <th>Account</th>
                      <th>{heading('Last login', 'last')}</th>
                      <th>{heading('Registered', 'registered')}</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    {loading ? (
                      Array.from({ length: 6 }).map((_, index) => (
                        <tr key={`skeleton-${index}`}>{Array.from({ length: 9 }).map((__, cell) => <td key={cell}><span className="skeleton cpa-skeleton" /></td>)}</tr>
                      ))
                    ) : rows.length ? rows.map((user, index) => (
                      <tr key={user.id}>
                        <td>{(safePage - 1) * pageSize + index + 1}</td>
                        <td>
                          {user.logo_url ? <img className="user-logo" src={user.logo_url} alt="" /> : <span className="user-logo-placeholder">{user.full_name.slice(0, 1).toUpperCase() || '?'}</span>}
                          <b>{user.full_name || 'Unnamed user'}</b>
                        </td>
                        <td className="user-email-cell">{user.email}</td>
                        <td>{user.company_name || '-'}</td>
                        <td><span className={`statement-status ${user.approval_status}`}>{APPROVAL_LABEL[user.approval_status]}</span></td>
                        <td>
                          <span className={`user-account-status ${user.account_status}`}>{user.account_status === 'active' ? 'Active' : 'Deactivated'}</span>
                          {user.locked && <span className="statement-status suspended cpa-locked">Locked</span>}
                        </td>
                        <td>{formatUserDate(user.last_login_at)}</td>
                        <td>{formatUserDate(user.registration_date)}</td>
                        <td>{busy === user.id ? 'Saving…' : userActions(user)}</td>
                      </tr>
                    )) : (
                      <tr>
                        <td colSpan={9} className="country-state">
                          {loadError ? 'No data to show.' : query ? 'No client accounts match your search.' : EMPTY_TEXT[tab]}
                        </td>
                      </tr>
                    )}
                  </tbody>
                </table>
              </div>
              <footer className="country-pagination">
                <p>Showing {visible.length ? (safePage - 1) * pageSize + 1 : 0}-{Math.min(safePage * pageSize, visible.length)} of {visible.length} accounts</p>
                <label>
                  Rows per page{' '}
                  <select value={pageSize} onChange={(event) => { setPageSize(Number(event.target.value)); setPage(1); }}>
                    <option>25</option><option>50</option><option>100</option>
                  </select>
                </label>
                <div>
                  <button type="button" aria-label="Previous page" onClick={() => setPage(Math.max(1, safePage - 1))} disabled={safePage === 1}>‹</button>
                  <span>Page {safePage} of {pages}</span>
                  <button type="button" aria-label="Next page" onClick={() => setPage(Math.min(pages, safePage + 1))} disabled={safePage === pages}>›</button>
                </div>
              </footer>
            </>
          )}
        </section>
      </section>

      {confirm && (
        <div className="company-verify-backdrop" onMouseDown={() => setConfirm(null)}>
          <section className="company-verify-modal" role="dialog" aria-modal="true" aria-labelledby="cpa-confirm-title" onMouseDown={(event) => event.stopPropagation()}>
            <button type="button" className="company-verify-close" onClick={() => setConfirm(null)} aria-label="Close">×</button>
            <span>CONFIRM</span>
            <h2 id="cpa-confirm-title">{confirm.title}</h2>
            <p>{confirm.text}</p>
            <div className="user-actions">
              <button type="button" onClick={() => setConfirm(null)} data-action="cancel"><ActionIcon name="cancel" /><span className="aipt-action-label">Cancel</span></button>
              <button type="button" onClick={() => { const { user, change, done } = confirm; setConfirm(null); void runChange(user, change, done); }}>{confirm.button}</button>
            </div>
          </section>
        </div>
      )}

      {reviewUser && (
        <div className="company-verify-backdrop" onMouseDown={() => setReviewUser(null)}>
          <section className="company-verify-modal" role="dialog" aria-modal="true" aria-labelledby="cpa-review-title" onMouseDown={(event) => event.stopPropagation()}>
            <button type="button" className="company-verify-close" onClick={() => setReviewUser(null)} aria-label="Close">×</button>
            <span>ACCOUNT REVIEW</span>
            <h2 id="cpa-review-title">{reviewUser.full_name || 'Unnamed user'}</h2>
            <p><b>Email:</b> {reviewUser.email}</p>
            <p><b>Company:</b> {reviewUser.company_name || '-'}</p>
            <p><b>Approval:</b> {APPROVAL_LABEL[reviewUser.approval_status]}</p>
            <p><b>Account:</b> {reviewUser.account_status === 'active' ? 'Active' : 'Deactivated'}{reviewUser.locked ? ' (locked)' : ''}</p>
            <p><b>Max devices:</b> {reviewUser.max_devices}</p>
            <p><b>Last login:</b> {formatUserDate(reviewUser.last_login_at)}</p>
            <p><b>Registered:</b> {formatUserDate(reviewUser.registration_date)}</p>
            <div className="user-actions">
              <button type="button" onClick={() => setReviewUser(null)} data-action="cancel"><ActionIcon name="cancel" /><span className="aipt-action-label">Close</span></button>
            </div>
          </section>
        </div>
      )}

      {deviceUserId && <DeviceManagementPanel userId={deviceUserId} onClose={() => setDeviceUserId(null)} canRevoke />}
      {linkUser && <LaravelLinksPanel userId={linkUser.id} userLabel={linkUser.full_name || linkUser.email} onClose={() => setLinkUser(null)} />}
      {inviteOpen && <InviteClientUserModal onClose={() => setInviteOpen(false)} onSent={(message) => { setNotice(message); refresh(); }} />}
    </main>
  );
}
