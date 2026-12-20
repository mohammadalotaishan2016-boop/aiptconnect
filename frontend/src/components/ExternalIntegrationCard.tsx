'use client';

import { useDeferredValue, useEffect, useMemo, useState } from 'react';
import TablePagination from './TablePagination';
import { BoundedTtlCache } from '../lib/bounded-ttl-cache';

type PortalAccount = {
  id: number | string; company_name: string | null; username: string | null; email: string | null;
  status: string | null; last_login_at: string | null; departments?: Array<{ department?: string | null }>;
};
/** One client from Laravel GET /api/external/clients: a name with its record in each department. */
type ClientRecord = {
  client_name: string | null; is_duplicate?: boolean;
  departments?: Array<{ department?: string | null; id?: number | string | null }>;
};
type Loaded = { kind: 'portal_accounts'; rows: PortalAccount[] } | { kind: 'client_records'; rows: ClientRecord[] };

/** Last loaded list (60 s): shown at once on return to Overview while a fresh copy loads. */
const accountsCache = new BoundedTtlCache<string, Loaded>(1);
const CACHE_KEY = 'client_accounts';

const formatDate = (value: string | null) => {
  const time = value ? new Date(value.replace(' ', 'T')).getTime() : NaN;
  return Number.isNaN(time) ? 'Never' : new Date(time).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};
const departments = (account: PortalAccount) =>
  (account.departments ?? []).map(item => item?.department).filter((name): name is string => Boolean(name));
const recordDepartments = (record: ClientRecord) =>
  (record.departments ?? []).filter(item => item?.department).map(item => `${item.department}${item.id != null ? ` #${item.id}` : ''}`);
const searchText = (loaded: Loaded, index: number) => {
  if (loaded.kind === 'portal_accounts') {
    const account = loaded.rows[index];
    return [account.company_name, account.username, account.email, account.status, ...departments(account)].join(' ');
  }
  const record = loaded.rows[index];
  return [record.client_name, ...recordDepartments(record)].join(' ');
};

/**
 * Overview "External Integration": AIP&T client accounts from Laravel, read only (signed on the server; no password
 * or token fields). The client portal accounts when the connected Laravel offers them, otherwise its client records
 * (GET /api/external/clients). Hidden for anyone the API refuses (401/403).
 */
export default function ExternalIntegrationCard() {
  const [loaded, setLoaded] = useState<Loaded | null>(() => accountsCache.get(CACHE_KEY) ?? null);
  const [error, setError] = useState(''), [hidden, setHidden] = useState(false), [loading, setLoading] = useState(true);
  const [search, setSearch] = useState(''), [page, setPage] = useState(1), [pageSize, setPageSize] = useState(10);
  const [attempt, setAttempt] = useState(0);
  const query = useDeferredValue(search.trim().toLowerCase());

  useEffect(() => {
    let active = true;
    setLoading(true); setError('');
    fetch('/api/admin/external-clients?source=client_accounts', { cache: 'no-store' })
      .then(async response => {
        const body = await response.json().catch(() => ({}));
        if (!active) return;
        if (response.status === 401 || response.status === 403) { setHidden(true); return; }
        if (!response.ok) throw Error(body.error || 'Client accounts could not be loaded.');
        const list = body?.data?.data ?? body?.data ?? [];
        const rows = Array.isArray(list) ? list : [];
        const next: Loaded = body?.kind === 'portal_accounts'
          ? { kind: 'portal_accounts', rows: rows as PortalAccount[] }
          : { kind: 'client_records', rows: rows as ClientRecord[] };
        accountsCache.set(CACHE_KEY, next, 60_000, rows.length);
        setLoaded(next);
      })
      .catch(cause => { if (active) setError(cause instanceof Error ? cause.message : 'Client accounts could not be loaded.'); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [attempt]);

  const matches = useMemo(() => {
    if (!loaded) return [];
    return loaded.rows.map((_, index) => index).filter(index => !query || searchText(loaded, index).toLowerCase().includes(query));
  }, [loaded, query]);
  useEffect(() => setPage(1), [query]);

  if (hidden) return null;
  const pageIndexes = matches.slice((page - 1) * pageSize, page * pageSize);
  const portal = loaded?.kind === 'portal_accounts';
  const title = !loaded ? 'Client Accounts' : portal ? 'Client Portal Accounts' : 'Client Accounts';
  const summary = !loaded ? ''
    : loaded.kind === 'portal_accounts'
      ? `${loaded.rows.length} accounts · ${loaded.rows.filter(account => account.status === 'active').length} active`
      : `${loaded.rows.length} clients · client portal accounts are not offered by the connected Laravel API`;
  const columns = portal
    ? ['Company', 'Username', 'Email', 'Status', 'Department access', 'Last login']
    : ['Client', 'Departments', 'Duplicate name'];
  const noun = portal ? 'client portal accounts' : 'client accounts';

  return <section className="overview-panel overview-recent-projects" aria-busy={loading} aria-labelledby="external-integration-title">
    <header className="overview-panel-header overview-recent-header">
      <div><h2 id="external-integration-title">External Integration · {title}</h2>{summary && <p>{summary}</p>}</div>
      <div className="overview-recent-actions"><label className="overview-search"><span>Search</span><input value={search} onChange={event => setSearch(event.target.value)} placeholder={portal ? 'Company, username or email…' : 'Client or department…'} /></label></div>
    </header>
    {error && <p role="alert">{error} <button type="button" className="overview-button overview-button-secondary" onClick={() => setAttempt(value => value + 1)}>Try again</button></p>}
    <div className="overview-table-scroll"><table className="overview-table"><thead><tr>{columns.map(column => <th key={column}>{column}</th>)}</tr></thead><tbody>
      {!loaded ? <tr><td colSpan={columns.length} className="overview-table-state">{loading ? 'Loading client accounts…' : 'Client accounts could not be loaded.'}</td></tr>
        : !pageIndexes.length ? <tr><td colSpan={columns.length} className="overview-table-state">{loaded.rows.length ? 'No accounts match your search.' : `No ${noun} yet.`}</td></tr>
        : loaded.kind === 'portal_accounts' ? pageIndexes.map(index => {
          const account = loaded.rows[index];
          return <tr key={String(account.id)}>
            <td><b>{account.company_name || 'Not set'}</b><small>Account #{account.id}</small></td>
            <td>{account.username || '—'}</td>
            <td>{account.email || '—'}</td>
            <td><span className={`overview-status overview-status-${account.status === 'active' ? 'active' : 'inactive'}`}>{account.status || 'unknown'}</span></td>
            <td>{departments(account).join(', ') || 'None'}</td>
            <td>{formatDate(account.last_login_at)}</td>
          </tr>;
        })
        : pageIndexes.map(index => {
          const record = loaded.rows[index];
          return <tr key={`${index}-${record.client_name ?? ''}`}>
            <td><b>{record.client_name || 'Not set'}</b></td>
            <td>{recordDepartments(record).join(', ') || 'None'}</td>
            <td>{record.is_duplicate ? 'Yes' : 'No'}</td>
          </tr>;
        })}
    </tbody></table></div>
    <TablePagination page={page} pageSize={pageSize} total={matches.length} onPageChange={setPage} onPageSizeChange={size => { setPageSize(size); setPage(1); }} loading={loading} />
  </section>;
}
