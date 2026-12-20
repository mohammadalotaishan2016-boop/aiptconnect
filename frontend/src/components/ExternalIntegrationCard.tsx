'use client';

import { useDeferredValue, useEffect, useMemo, useState } from 'react';
import TablePagination from './TablePagination';
import { BoundedTtlCache } from '../lib/bounded-ttl-cache';

type PortalAccount = {
  id: number | string; company_name: string | null; username: string | null; email: string | null;
  status: string | null; last_login_at: string | null; departments?: Array<{ department?: string | null }>;
};

/** Last loaded list (60 s): shown at once on return to Overview while a fresh copy loads. */
const accountsCache = new BoundedTtlCache<string, PortalAccount[]>(1);
const CACHE_KEY = 'portal_clients';

const formatDate = (value: string | null) => {
  const time = value ? new Date(value.replace(' ', 'T')).getTime() : NaN;
  return Number.isNaN(time) ? 'Never' : new Date(time).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};
const departments = (account: PortalAccount) =>
  (account.departments ?? []).map(item => item?.department).filter((name): name is string => Boolean(name));

/**
 * Overview "External Integration": the AIP&T client portal accounts from Laravel (data?source=portal_clients, signed
 * on the server; no password or token fields). Read only. Hidden for anyone the API refuses (403).
 */
export default function ExternalIntegrationCard() {
  const [accounts, setAccounts] = useState<PortalAccount[] | null>(() => accountsCache.get(CACHE_KEY) ?? null);
  const [error, setError] = useState(''), [hidden, setHidden] = useState(false), [loading, setLoading] = useState(true);
  const [search, setSearch] = useState(''), [page, setPage] = useState(1), [pageSize, setPageSize] = useState(10);
  const [attempt, setAttempt] = useState(0);
  const query = useDeferredValue(search.trim().toLowerCase());

  useEffect(() => {
    let active = true;
    setLoading(true); setError('');
    fetch('/api/admin/external-clients?source=portal_clients', { cache: 'no-store' })
      .then(async response => {
        const body = await response.json().catch(() => ({}));
        if (!active) return;
        if (response.status === 401 || response.status === 403) { setHidden(true); return; }
        if (!response.ok) throw Error(body.error || 'Client portal accounts could not be loaded.');
        const list = body?.data?.data ?? body?.data ?? [];
        const rows = Array.isArray(list) ? (list as PortalAccount[]) : [];
        accountsCache.set(CACHE_KEY, rows, 60_000, rows.length);
        setAccounts(rows);
      })
      .catch(cause => { if (active) setError(cause instanceof Error ? cause.message : 'Client portal accounts could not be loaded.'); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [attempt]);

  const filtered = useMemo(() => (accounts ?? []).filter(account => !query
    || [account.company_name, account.username, account.email, account.status, ...departments(account)].join(' ').toLowerCase().includes(query)), [accounts, query]);
  useEffect(() => setPage(1), [query]);

  if (hidden) return null;
  const rows = filtered.slice((page - 1) * pageSize, page * pageSize);
  const activeCount = (accounts ?? []).filter(account => account.status === 'active').length;

  return <section className="overview-panel overview-recent-projects" aria-busy={loading} aria-labelledby="external-integration-title">
    <header className="overview-panel-header overview-recent-header">
      <div><h2 id="external-integration-title">External Integration · Client Portal Accounts</h2>{accounts && <p>{accounts.length} accounts · {activeCount} active</p>}</div>
      <div className="overview-recent-actions"><label className="overview-search"><span>Search</span><input value={search} onChange={event => setSearch(event.target.value)} placeholder="Company, username or email…" /></label></div>
    </header>
    {error && <p role="alert">{error} <button type="button" className="overview-button overview-button-secondary" onClick={() => setAttempt(value => value + 1)}>Try again</button></p>}
    <div className="overview-table-scroll"><table className="overview-table"><thead><tr><th>Company</th><th>Username</th><th>Email</th><th>Status</th><th>Department access</th><th>Last login</th></tr></thead><tbody>
      {!accounts ? <tr><td colSpan={6} className="overview-table-state">{loading ? 'Loading client portal accounts…' : 'Client portal accounts could not be loaded.'}</td></tr>
        : !rows.length ? <tr><td colSpan={6} className="overview-table-state">{accounts.length ? 'No accounts match your search.' : 'No client portal accounts yet.'}</td></tr>
        : rows.map(account => <tr key={String(account.id)}>
          <td><b>{account.company_name || 'Not set'}</b><small>Account #{account.id}</small></td>
          <td>{account.username || '—'}</td>
          <td>{account.email || '—'}</td>
          <td><span className={`overview-status overview-status-${account.status === 'active' ? 'active' : 'inactive'}`}>{account.status || 'unknown'}</span></td>
          <td>{departments(account).join(', ') || 'None'}</td>
          <td>{formatDate(account.last_login_at)}</td>
        </tr>)}
    </tbody></table></div>
    <TablePagination page={page} pageSize={pageSize} total={filtered.length} onPageChange={setPage} onPageSizeChange={size => { setPageSize(size); setPage(1); }} loading={loading} />
  </section>;
}
