'use client';
/**
 * "AIP&T records · Trademarks": the client's trademark files from the AIP&T (Laravel) system,
 * read through GET /api/client/laravel-projects?page=&per_page=&search= (server pagination and search).
 * Uses the same table pieces and styles as the Supabase projects table (ProjectsTable.tsx, client-projects.css).
 */
import { Fragment, useCallback, useEffect, useRef, useState } from 'react';
import TablePagination from './TablePagination';
import { ReferenceCountryBadge } from './ClientReference';
import {
  PageCheckbox, ProjectDetail, ProjectsToolbar, RowActionMenu, SkeletonRows, StatusChip, ThumbPlaceholder,
  cellText, exportProjectRows, formatTableDate, useRowSelection, useSearchPaging, type ExportColumn, type ExportFormat,
} from './ProjectsTable';
import { getSupabaseBrowserClient } from '../lib/supabase/browser';
import { BoundedTtlCache } from '../lib/bounded-ttl-cache';

export type LaravelProjectRow = {
  id: string | number; department: string | null; name: string | null; aipt_ref: string | null; client_ref: string | null;
  procedure: string | null; status: string | null; country: string | null; country_code: string | null; classes: string | number | (string | number)[] | null;
  filing_no: string | null; filing_date: string | null; register_no: string | null; renewal_date: string | null; created_at: string | null;
  documents: { name: string; date: string | null }[];
  timeline: { kind: string | null; from: string | null; to: string | null; date: string | null; due_date: string | null }[];
};
type LaravelProjectsResponse = {
  linked: { trademark: boolean; patent: boolean; litigation: boolean };
  data: LaravelProjectRow[]; meta: { page: number; per_page: number; total: number }; unavailable: string[];
};
type Detail = { id: string; mode: 'timeline' | 'documents' };
class LoadError extends Error { constructor(message: string, readonly retry: boolean) { super(message); } }

const cache = new BoundedTtlCache<string, LaravelProjectsResponse>(24, 2_400);
const COLUMNS = 14;
const rowId = (row: LaravelProjectRow) => String(row.id);
const humanize = (value: string | null) => (value ?? '').replace(/[_-]+/g, ' ').replace(/^\w/, letter => letter.toUpperCase());
const EXPORT_COLUMNS: ExportColumn<LaravelProjectRow>[] = [
  { label: 'AIP&T Ref.', value: row => row.aipt_ref },
  { label: 'Client Ref. No.', value: row => row.client_ref },
  { label: 'Procedure', value: row => row.procedure },
  { label: 'Project', value: row => row.name },
  { label: 'Filing Number', value: row => row.filing_no },
  { label: 'Registered Number', value: row => row.register_no },
  { label: 'Class', value: row => cellText(row.classes) },
  { label: 'Country', value: row => row.country },
  { label: 'Status', value: row => row.status },
  { label: 'Renewal Date', value: row => formatTableDate(row.renewal_date) },
  { label: 'Filing Date', value: row => formatTableDate(row.filing_date) },
];

async function requestRecords(params: URLSearchParams, force: boolean): Promise<LaravelProjectsResponse> {
  const session = (await getSupabaseBrowserClient()?.auth.getSession())?.data.session;
  if (!session) throw new LoadError('Please sign in to view your AIP&T records.', false);
  const key = `${session.user.id}:${params}`;
  const cached = force ? undefined : cache.get(key);
  if (cached) return cached;
  let response: Response;
  try { response = await fetch(`/api/client/laravel-projects?${params}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } }); }
  catch { throw new LoadError('We could not reach the AIP&T records service. Please check your connection and try again.', true); }
  if (response.status === 401) throw new LoadError('Your session has ended. Please sign in again to view your AIP&T records.', false);
  const body = await response.json().catch(() => null) as (Partial<LaravelProjectsResponse> & { error?: unknown }) | null;
  if (response.status === 403) throw new LoadError(typeof body?.error === 'string' && body.error ? body.error : 'You do not have access to AIP&T trademark records. Please contact AIP&T if you need access.', false);
  if (!response.ok || !body) throw new LoadError('AIP&T records could not be loaded right now. Please try again.', true);
  const result: LaravelProjectsResponse = {
    linked: { trademark: Boolean(body.linked?.trademark), patent: Boolean(body.linked?.patent), litigation: Boolean(body.linked?.litigation) },
    data: Array.isArray(body.data) ? body.data : [], meta: { page: Number(body.meta?.page) || 1, per_page: Number(body.meta?.per_page) || 10, total: Number(body.meta?.total) || 0 },
    unavailable: Array.isArray(body.unavailable) ? body.unavailable : [],
  };
  if (!result.unavailable.includes('trademark')) cache.set(key, result, 60_000, result.data.length);
  return result;
}

export default function LaravelProjectsSection() {
  const { input, setInput, search, page, setPage, pageSize, setPageSize } = useSearchPaging(10);
  const [response, setResponse] = useState<LaravelProjectsResponse | null>(null);
  const [responseKey, setResponseKey] = useState('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<LoadError | null>(null);
  const [detail, setDetail] = useState<Detail | null>(null);
  const selection = useRowSelection<LaravelProjectRow>(rowId);
  const clearSelection = selection.clear;
  const requestId = useRef(0);

  const load = useCallback(async (force = false) => {
    const id = ++requestId.current;
    const params = new URLSearchParams({ page: String(page), per_page: String(pageSize) });
    if (search) params.set('search', search);
    setLoading(true); setError(null);
    try { const body = await requestRecords(params, force); if (id === requestId.current) { setResponse(body); setResponseKey(params.toString()); } }
    catch (cause) {
      if (id !== requestId.current) return;
      setError(cause instanceof LoadError ? cause : new LoadError('AIP&T records could not be loaded right now. Please try again.', true));
    } finally { if (id === requestId.current) setLoading(false); }
  }, [page, pageSize, search]);
  useEffect(() => { void load(); }, [load]);
  useEffect(() => { clearSelection(); setDetail(null); }, [search, clearSelection]);

  const linked = response?.linked.trademark ?? true;
  const unavailable = response?.unavailable.includes('trademark') ?? false;
  const rows = response && linked && !unavailable ? response.data : [];
  const total = response && linked && !unavailable ? response.meta.total : 0;
  const pageCount = Math.max(1, Math.ceil(total / pageSize));
  useEffect(() => { if (!loading && page > pageCount) setPage(pageCount); }, [loading, page, pageCount, setPage]);
  const currentKey = new URLSearchParams({ page: String(page), per_page: String(pageSize), ...(search ? { search } : {}) }).toString();
  const showSkeleton = loading && responseKey !== currentKey;
  const runExport = (format: ExportFormat) => exportProjectRows('AIP&T trademark records', EXPORT_COLUMNS, selection.rowsFor(rows), format);
  const openDetail = (id: string, mode: Detail['mode']) => setDetail(current => current?.id === id && current.mode === mode ? null : { id, mode });

  const notice = error ? <p className="client-projects-message" role="alert">{error.message} {error.retry && <button type="button" className="client-secondary" onClick={() => void load(true)}>Retry</button>}</p>
    : response && !linked ? <p className="client-projects-message" role="status">Your trademark records are not linked yet. Please contact AIP&amp;T.</p>
    : response && unavailable ? <p className="client-projects-message" role="alert">AIP&amp;T trademark records are temporarily unavailable. Please try again in a few minutes. <button type="button" className="client-secondary" onClick={() => void load(true)}>Retry</button></p>
    : null;

  return <section className="client-projects-section" aria-labelledby="laravel-projects-title">
    <header className="client-projects-section-heading"><h2 id="laravel-projects-title">AIP&amp;T records · Trademarks</h2></header>
    <ProjectsToolbar search={input} onSearch={setInput} searchLabel="Search AIP&T trademark records" placeholder="Search trademark records..."
      onExport={runExport} selectedCount={selection.selected.size} onClearSelection={selection.clear} disabled={!rows.length} />
    <section className="client-projects-card" aria-label="AIP&T trademark records">
      {loading && <span className="client-projects-sr" role="status">Loading AIP&amp;T trademark records</span>}
      {notice && !showSkeleton ? notice : <>
        <div className="client-projects-table-wrap" aria-busy={loading}>
          <table className="client-projects-table">
            <thead><tr>
              <th className="is-check" scope="col"><PageCheckbox rows={rows} isSelected={selection.isSelected} onToggle={() => selection.togglePage(rows)} label="Select all trademark records on this page" /></th>
              <th scope="col">Image</th><th scope="col">AIP&amp;T Ref.</th><th scope="col">Client Ref. No.</th><th scope="col">Procedure</th><th scope="col">Project</th>
              <th scope="col">Filing Number</th><th scope="col">Registered Number</th><th scope="col">Class</th><th scope="col">Country</th><th scope="col">Status</th>
              <th scope="col">Renewal Date</th><th scope="col">Filing Date</th><th scope="col" className="is-action">Action</th>
            </tr></thead>
            <tbody>
              {showSkeleton ? <SkeletonRows columns={COLUMNS} rows={Math.min(pageSize, 6)} />
                : rows.length ? rows.map(row => {
                  const id = rowId(row), open = detail?.id === id ? detail : null, name = row.name || row.aipt_ref || 'Trademark record';
                  return <Fragment key={id}>
                    <tr className={open ? 'is-expanded' : selection.isSelected(row) ? 'is-selected' : undefined}>
                      <td className="is-check"><input type="checkbox" aria-label={`Select ${name}`} checked={selection.isSelected(row)} onChange={() => selection.toggle(row)} /></td>
                      <td><ThumbPlaceholder /></td>
                      <td>{row.aipt_ref}</td>
                      <td>{row.client_ref}</td>
                      <td>{row.procedure}</td>
                      <td className="is-name">{row.name}</td>
                      <td>{row.filing_no}</td>
                      <td>{row.register_no}</td>
                      <td>{cellText(row.classes)}</td>
                      <td>{row.country ? <ReferenceCountryBadge country={{ name: row.country, abbreviation: row.country_code ?? undefined }} /> : ''}</td>
                      <td><StatusChip status={row.status} /></td>
                      <td className="is-date">{formatTableDate(row.renewal_date)}</td>
                      <td className="is-date">{formatTableDate(row.filing_date)}</td>
                      <td className="is-action"><RowActionMenu label={`Actions for ${name}`} items={[
                        { label: open?.mode === 'timeline' ? 'Hide timeline' : 'View timeline', icon: 'timeline', onSelect: () => openDetail(id, 'timeline') },
                        { label: open?.mode === 'documents' ? 'Hide documents' : 'Documents', icon: 'pdf', onSelect: () => openDetail(id, 'documents') },
                      ]} /></td>
                    </tr>
                    {open && <tr className="timeline-detail-row"><td colSpan={COLUMNS}>
                      <ProjectDetail title={name} subtitle={row.aipt_ref ?? ''} mode={open.mode}
                        timeline={(row.timeline ?? []).map((step, index) => ({
                          key: `${index}-${step.date ?? ''}`, title: humanize(step.kind) || 'Update', date: formatTableDate(step.date),
                          label: step.due_date ? 'Due ' + formatTableDate(step.due_date) : undefined,
                          body: step.from || step.to ? [step.from, step.to].filter(Boolean).join(' → ') : undefined,
                        }))}
                        documents={(row.documents ?? []).map((document, index) => ({ key: `${index}-${document.name}`, name: document.name, meta: formatTableDate(document.date) }))} />
                    </td></tr>}
                  </Fragment>;
                })
                : <tr><td colSpan={COLUMNS} className="client-projects-message">{search ? 'No trademark records match your search.' : 'No trademark records found.'}</td></tr>}
            </tbody>
          </table>
        </div>
        <TablePagination numbered page={page} pageSize={pageSize} total={total} onPageChange={setPage} onPageSizeChange={setPageSize} loading={showSkeleton} />
      </>}
    </section>
  </section>;
}
