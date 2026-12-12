'use client';
/**
 * Shared pieces for the client Projects tables (Supabase projects and AIP&T trademark records):
 * toolbar with exports, row selection, ⋮ action menu, status chip, skeleton rows, timeline/documents panel.
 * Styles: app/client-projects.css (client-theme.css tokens only).
 */
import { Component, useCallback, useEffect, useId, useRef, useState, type ErrorInfo, type KeyboardEvent, type ReactNode } from 'react';
import ActionIcon, { type ActionName } from './ActionIcon';
import { exportTable, printHtml, tableHtml } from '../lib/table-files';

/* ---------- Formatting ---------- */
export function formatTableDate(value: string | null | undefined) {
  if (!value) return '';
  const parsed = new Date(/^\d{4}-\d{2}-\d{2}$/.test(value) ? value + 'T00:00:00' : value.replace(' ', 'T'));
  return Number.isNaN(parsed.getTime()) ? value : new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' }).format(parsed);
}
export const cellText = (value: unknown) => Array.isArray(value) ? value.filter(Boolean).join(', ') : value == null ? '' : String(value);
export const friendlyError = (cause: unknown, fallback: string) => cause instanceof Error && cause.message && !/fetch|network|json|unexpected token/i.test(cause.message) ? cause.message : fallback;

/** Status chip group by case-insensitive matching: active/registered, closed/abandoned, otherwise in progress. */
export function statusGroup(status: string | null | undefined): 'active' | 'progress' | 'closed' | 'none' {
  const value = (status ?? '').trim().toLowerCase();
  if (!value) return 'none';
  if (/unregist|not regist|abandon|close|cancel|expire|withdraw|reject|refus|lapse|dead|inactive|terminat|struck/.test(value)) return 'closed';
  if (/regist|active|grant|in commerce|accept|approv|renew|valid|in force|issued/.test(value)) return 'active';
  return 'progress';
}
export function StatusChip({ status }: { status: string | null | undefined }) {
  return status ? <span className={'client-projects-status is-' + statusGroup(status)}>{status}</span> : <span className="client-projects-muted">—</span>;
}
export function ThumbPlaceholder() {
  return <span className="client-projects-thumb is-empty" aria-hidden="true"><ActionIcon name="image" /></span>;
}

/* ---------- Search, paging and selection state ---------- */
/** Search input with a 300 ms debounce; committing a search returns to page 1. */
export function useSearchPaging(initialPageSize = 10) {
  const [input, setInput] = useState(''), [search, setSearch] = useState('');
  const [page, setPage] = useState(1), [pageSize, setPageSize] = useState(initialPageSize);
  useEffect(() => {
    const timer = window.setTimeout(() => { setSearch(input.trim()); setPage(1); }, 300);
    return () => window.clearTimeout(timer);
  }, [input]);
  return { input, setInput, search, page, setPage, pageSize, setPageSize };
}
/** Checkbox selection that survives paging. Exports use the selection, or the current page when nothing is selected. */
export function useRowSelection<T>(getId: (row: T) => string) {
  const [selected, setSelected] = useState<Map<string, T>>(() => new Map());
  const toggle = (row: T) => setSelected(current => { const next = new Map(current); const id = getId(row); if (next.has(id)) next.delete(id); else next.set(id, row); return next; });
  const togglePage = (rows: T[]) => setSelected(current => {
    const next = new Map(current); const all = rows.length > 0 && rows.every(row => next.has(getId(row)));
    rows.forEach(row => { if (all) next.delete(getId(row)); else next.set(getId(row), row); });
    return next;
  });
  const clear = useCallback(() => setSelected(current => current.size ? new Map() : current), []);
  return { selected, isSelected: (row: T) => selected.has(getId(row)), toggle, togglePage, clear, rowsFor: (pageRows: T[]) => selected.size ? [...selected.values()] : pageRows };
}
export function PageCheckbox<T>({ rows, isSelected, onToggle, label }: { rows: T[]; isSelected: (row: T) => boolean; onToggle: () => void; label: string }) {
  const count = rows.filter(isSelected).length;
  return <input type="checkbox" aria-label={label} disabled={!rows.length} checked={rows.length > 0 && count === rows.length}
    ref={element => { if (element) element.indeterminate = count > 0 && count < rows.length; }} onChange={onToggle} />;
}

/* ---------- Exports ---------- */
export type ExportFormat = 'csv' | 'xlsx' | 'docx' | 'pdf' | 'print';
export type ExportColumn<T> = { label: string; value: (row: T) => unknown };
/** Exports rows through the shared table-files helpers. Column labels become the headers in every format. */
export async function exportProjectRows<T>(title: string, columns: ExportColumn<T>[], rows: T[], format: ExportFormat) {
  const tableColumns = columns.map(column => ({ key: column.label, label: column.label }));
  const tableRows = rows.map(row => Object.fromEntries(columns.map(column => [column.label, cellText(column.value(row))])));
  if (format === 'print') await printHtml(title, tableHtml(title, tableColumns, tableRows));
  else await exportTable(title, tableColumns, tableRows, format);
  return format === 'pdf' ? 'Report opened. Choose Save as PDF in the print dialog.' : format === 'print' ? 'Print dialog opened.' : `${rows.length} ${rows.length === 1 ? 'record' : 'records'} exported.`;
}

/* ---------- Menus ---------- */
type MenuItem = { label: string; icon?: ActionName; onSelect: () => void; disabled?: boolean };
/** Keyboard-reachable dropdown menu (button + role=menu). Fixed position so table scrolling never clips it. */
export function ActionMenu({ label, items, children, className = '' }: { label: string; items: MenuItem[]; children: ReactNode; className?: string }) {
  const [position, setPosition] = useState<{ top: number; right: number } | null>(null);
  const button = useRef<HTMLButtonElement>(null), menu = useRef<HTMLDivElement>(null), id = useId();
  const close = (restoreFocus: boolean) => { setPosition(null); if (restoreFocus) button.current?.focus(); };
  const open = () => {
    const rect = button.current?.getBoundingClientRect(); if (!rect) return;
    const height = items.length * 40 + 12;
    const top = rect.bottom + 4 + height > window.innerHeight ? Math.max(8, rect.top - height - 4) : rect.bottom + 4;
    setPosition({ top, right: Math.max(8, window.innerWidth - rect.right) });
  };
  useEffect(() => {
    if (!position) return;
    menu.current?.querySelector<HTMLElement>('[role="menuitem"]:not(:disabled)')?.focus();
    const outside = (event: Event) => { const target = event.target as Node; if (!menu.current?.contains(target) && !button.current?.contains(target)) close(false); };
    const dismiss = (event: Event) => { if (!menu.current?.contains(event.target as Node)) close(false); };
    document.addEventListener('pointerdown', outside); window.addEventListener('resize', dismiss); window.addEventListener('scroll', dismiss, true);
    return () => { document.removeEventListener('pointerdown', outside); window.removeEventListener('resize', dismiss); window.removeEventListener('scroll', dismiss, true); };
  }, [position]);
  const onMenuKey = (event: KeyboardEvent<HTMLDivElement>) => {
    const options = [...(menu.current?.querySelectorAll<HTMLElement>('[role="menuitem"]:not(:disabled)') ?? [])];
    const index = options.indexOf(document.activeElement as HTMLElement);
    const move = (next: number) => { event.preventDefault(); options[(next + options.length) % options.length]?.focus(); };
    if (event.key === 'ArrowDown') move(index + 1);
    else if (event.key === 'ArrowUp') move(index - 1);
    else if (event.key === 'Home') move(0);
    else if (event.key === 'End') move(options.length - 1);
    else if (event.key === 'Escape') { event.preventDefault(); close(true); }
    else if (event.key === 'Tab') close(false);
  };
  return <>
    <button ref={button} type="button" className={className} aria-label={label} title={label} aria-haspopup="menu" aria-expanded={Boolean(position)} aria-controls={position ? id : undefined}
      onClick={() => position ? close(false) : open()} onKeyDown={event => { if (event.key === 'ArrowDown' && !position) { event.preventDefault(); open(); } }}>{children}</button>
    {position && <div ref={menu} id={id} role="menu" aria-label={label} className="client-projects-menu" style={{ top: position.top, right: position.right }} onKeyDown={onMenuKey}>
      {items.map(item => <button key={item.label} type="button" role="menuitem" tabIndex={-1} disabled={item.disabled} onClick={() => { close(true); item.onSelect(); }}>{item.icon && <ActionIcon name={item.icon} />}<span>{item.label}</span></button>)}
    </div>}
  </>;
}
export function RowActionMenu({ label, items }: { label: string; items: MenuItem[] }) {
  return <ActionMenu label={label} items={items} className="client-projects-kebab"><ActionIcon name="more" /></ActionMenu>;
}

/* ---------- Toolbar ---------- */
type ToolbarProps = {
  search: string; onSearch: (value: string) => void; searchLabel: string; placeholder: string;
  filters?: { open: boolean; onToggle: () => void; controls: string };
  onExport: (format: ExportFormat) => Promise<string>;
  selectedCount: number; onClearSelection: () => void; disabled?: boolean;
};
/** Search, Filters, Export ▾, Excel, Word, PDF and Print. Exports act on the selected rows, or the current page. */
export function ProjectsToolbar({ search, onSearch, searchLabel, placeholder, filters, onExport, selectedCount, onClearSelection, disabled }: ToolbarProps) {
  const [busy, setBusy] = useState<ExportFormat | ''>(''), [message, setMessage] = useState(''), [error, setError] = useState('');
  const run = async (format: ExportFormat) => {
    setBusy(format); setMessage(''); setError('');
    try { setMessage(await onExport(format)); }
    catch (cause) { setError(friendlyError(cause, 'The export could not be created. Please try again.')); }
    finally { setBusy(''); }
  };
  const off = disabled || Boolean(busy);
  const scope = selectedCount ? `${selectedCount} selected ${selectedCount === 1 ? 'row' : 'rows'}` : 'the current page';
  return <div className="client-projects-toolbar-wrap">
    <div className="client-projects-toolbar">
      <div className="client-projects-toolbar-start">
        <label className="client-projects-search"><span className="client-projects-sr">{searchLabel}</span><ActionIcon name="search" /><input type="search" value={search} onChange={event => onSearch(event.target.value)} placeholder={placeholder} /></label>
        {filters && <button type="button" className="client-secondary" aria-expanded={filters.open} aria-controls={filters.controls} onClick={filters.onToggle}><ActionIcon name="filter" />Filters</button>}
      </div>
      <div className="client-projects-toolbar-end" role="group" aria-label={'Export ' + scope}>
        <ActionMenu label={'Export ' + scope} className="client-secondary" items={[
          { label: 'CSV (.csv)', icon: 'export', onSelect: () => void run('csv'), disabled: off },
          { label: 'Excel (.xlsx)', icon: 'excel', onSelect: () => void run('xlsx'), disabled: off },
          { label: 'Word (.docx)', icon: 'word', onSelect: () => void run('docx'), disabled: off },
          { label: 'PDF', icon: 'pdf', onSelect: () => void run('pdf'), disabled: off },
        ]}><ActionIcon name="export" />{busy ? 'Exporting…' : 'Export'}<ActionIcon name="chevron-down" /></ActionMenu>
        <button type="button" className="client-secondary" disabled={off} aria-label={'Export ' + scope + ' to Excel'} onClick={() => void run('xlsx')}><ActionIcon name="excel" />Excel</button>
        <button type="button" className="client-secondary" disabled={off} aria-label={'Export ' + scope + ' to Word'} onClick={() => void run('docx')}><ActionIcon name="word" />Word</button>
        <button type="button" className="client-secondary" disabled={off} aria-label={'Export ' + scope + ' to PDF'} onClick={() => void run('pdf')}><ActionIcon name="pdf" />PDF</button>
        <button type="button" className="client-secondary" disabled={off} aria-label={'Print ' + scope} onClick={() => void run('print')}><ActionIcon name="print" />Print</button>
      </div>
    </div>
    {(selectedCount > 0 || message || error) && <div className="client-projects-notice">
      {selectedCount > 0 && <span>{selectedCount} selected · exports use the selected rows <button type="button" className="client-projects-link" onClick={onClearSelection}>Clear selection</button></span>}
      {message && <span role="status">{message}</span>}
      {error && <span className="client-error" role="alert">{error}</span>}
    </div>}
  </div>;
}

/* ---------- Loading states ---------- */
export function SkeletonRows({ columns, rows = 5 }: { columns: number; rows?: number }) {
  return <>{Array.from({ length: rows }, (_, row) => <tr key={row} className="client-projects-skeleton-row" aria-hidden="true">
    {Array.from({ length: columns }, (_, column) => <td key={column}><span className="client-projects-skeleton" /></td>)}
  </tr>)}</>;
}
export function SkeletonBlock({ label }: { label: string }) {
  return <div className="client-page" role="status" aria-label={label}><div className="client-projects-skeleton-block" aria-hidden="true"><span /><span /><span /><span /></div></div>;
}

/* ---------- Timeline and documents panel ---------- */
export type TimelineItem = { key: string; title: string; date: string; label?: string; tone?: string; body?: string; extra?: ReactNode };
export type DocumentItem = { key: string; name: string; meta?: string; onOpen?: () => void; busy?: boolean };
export function ProjectDocuments({ items }: { items: DocumentItem[] }) {
  return <div className="timeline-documents">{items.map(item => item.onOpen
    ? <button type="button" key={item.key} onClick={item.onOpen} disabled={item.busy} aria-label={'Download ' + item.name}><ActionIcon name="download" /><b>{item.busy ? 'Opening…' : item.name}</b>{item.meta && <small>{item.meta}</small>}</button>
    : <span key={item.key} className="timeline-document"><ActionIcon name="pdf" /><b>{item.name}</b>{item.meta && <small>{item.meta}</small>}</span>)}</div>;
}
type DetailProps = { title: string; subtitle: string; mode: 'timeline' | 'documents'; loading?: boolean; error?: string; onRetry?: () => void; timeline: TimelineItem[]; documents: DocumentItem[] };
/** Detail row content opened from the ⋮ menu: the application timeline, or the list of documents. */
export function ProjectDetail({ title, subtitle, mode, loading, error, onRetry, timeline, documents }: DetailProps) {
  const count = mode === 'timeline' ? timeline.length : documents.length;
  return <div className="professional-timeline">
    <header><div><h3>{mode === 'timeline' ? 'Application timeline' : 'Documents'}</h3><p>{[title, subtitle].filter(Boolean).join(' · ')}</p></div>{!loading && !error && <span>{count} {mode === 'timeline' ? (count === 1 ? 'milestone' : 'milestones') : (count === 1 ? 'document' : 'documents')}</span>}</header>
    {loading ? <div className="client-projects-skeleton-block" role="status" aria-label="Loading details"><span /><span /><span /></div>
      : error ? <p className="timeline-state" role="alert">{error} {onRetry && <button type="button" className="client-secondary" onClick={onRetry}>Retry</button>}</p>
      : !count ? <p className="timeline-state">{mode === 'timeline' ? 'No timeline entries have been published for this project.' : 'No documents have been shared for this project.'}</p>
      : mode === 'documents' ? <ProjectDocuments items={documents} />
      : <ol className="timeline-track">{timeline.map((item, index) => <li className={'timeline-milestone' + (item.tone ? ' tone-' + item.tone : '')} key={item.key}>
        <div className="timeline-marker"><span>{index + 1}</span></div>
        <div className="timeline-content"><header><div><strong>{item.title}</strong>{item.date && <time>{item.date}</time>}</div>{item.label && <span className="timeline-color-label">{item.label}</span>}</header>{item.body && <p>{item.body}</p>}{item.extra}</div>
      </li>)}</ol>}
  </div>;
}

/* ---------- Error boundary ---------- */
/** Keeps one section's render error from blanking the whole page. */
export class SectionErrorBoundary extends Component<{ title: string; children: ReactNode }, { failed: boolean }> {
  state = { failed: false };
  static getDerivedStateFromError() { return { failed: true }; }
  componentDidCatch(error: Error, info: ErrorInfo) { console.error('Client projects section failed', error.message, info.componentStack); }
  render() {
    return this.state.failed
      ? <section className="client-projects-card"><p className="client-projects-message" role="alert">{this.props.title} could not be displayed. <button type="button" className="client-secondary" onClick={() => this.setState({ failed: false })}>Try again</button></p></section>
      : this.props.children;
  }
}
