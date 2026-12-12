'use client';
import dynamic from 'next/dynamic';
import { Fragment, useCallback, useEffect, useRef, useState, type KeyboardEvent } from 'react';
import ClientManagement from '../../../src/components/ClientManagement';
import TablePagination from '../../../src/components/TablePagination';
import ActionIcon, { type ActionName } from '../../../src/components/ActionIcon';
import { ReferenceCountryBadge } from '../../../src/components/ClientReference';
import LaravelProjectsSection from '../../../src/components/LaravelProjectsSection';
import {
  PageCheckbox, ProjectDetail, ProjectDocuments, ProjectsToolbar, RowActionMenu, SectionErrorBoundary, SkeletonBlock, SkeletonRows, StatusChip, ThumbPlaceholder,
  exportProjectRows, formatTableDate, friendlyError, useRowSelection, useSearchPaging, type ExportColumn, type ExportFormat,
} from '../../../src/components/ProjectsTable';
import { fetchSupabaseFunction, getSupabaseBrowserClient } from '../../../src/lib/supabase/browser';
import { BoundedTtlCache } from '../../../src/lib/bounded-ttl-cache';

const ProjectsPage = dynamic(() => import('../../projects/page'), { loading: () => <SkeletonBlock label="Loading management form" /> });

type Project = {
  id: string; aipt_ref_no: string; client_ref_no: string; project_name: string; matter_type: string; matter_date: string | null;
  status: string; filing_number: string | null; register_number: string | null; class_number: number | null; applicant: string | null;
  filing_date: string | null; registered_date: string | null; renewal_date: string | null; deadline_date: string | null; image_path: string | null;
  country?: { name: string; abbreviation?: string; flag_url?: string } | null; service?: { service: string; color?: string } | null;
  procedure?: { description: string } | null;
};
type TimelineDocument = { id: string; document_name: string; document_size: number; document_type: string; created_at: string };
type TimelineEntry = { id: string; timeline_date: string; description: string; procedure?: { description: string; color_indication?: string } | null; documents: TimelineDocument[] };
type ProjectResponse = { data: Project[]; total: number; page: number; page_size: number };
type Detail = { id: string; mode: 'timeline' | 'documents' };

/** One cached entry per page (user, filters, page, size) so revisiting a page shows instantly. */
const projectsCache = new BoundedTtlCache<string, { projects: Project[]; total: number }>(24, 2_400);
const COLUMNS = 16;
const TABS: { value: string; label: string; icon: ActionName }[] = [
  { value: 'all', label: 'All Projects', icon: 'grid' },
  { value: 'trademark', label: 'Trademarks', icon: 'trademark' },
  { value: 'patent', label: 'Patents', icon: 'patent' },
  { value: 'design', label: 'Designs', icon: 'design' },
  { value: 'copyright', label: 'Copyright', icon: 'copyright' },
];
const TYPES = ['trademark', 'patent', 'design', 'copyright', 'other'];
const TONES = ['purple', 'blue', 'green', 'orange', 'red', 'teal', 'yellow', 'gray', 'pink', 'indigo'];
const procedureOf = (project: Project) => project.procedure?.description || project.service?.service || '';
const EXPORT_COLUMNS: ExportColumn<Project>[] = [
  { label: 'Matter date', value: row => formatTableDate(row.matter_date) },
  { label: 'AIP&T Ref.', value: row => row.aipt_ref_no },
  { label: 'Client Ref. No.', value: row => row.client_ref_no },
  { label: 'Type', value: row => row.matter_type },
  { label: 'Procedure', value: procedureOf },
  { label: 'Project', value: row => row.project_name },
  { label: 'Filing Number', value: row => row.filing_number },
  { label: 'Registered Number', value: row => row.register_number },
  { label: 'Class', value: row => row.class_number },
  { label: 'Country', value: row => row.country?.name },
  { label: 'Status', value: row => row.status },
  { label: 'Applicant', value: row => row.applicant },
  { label: 'Deadline', value: row => formatTableDate(row.deadline_date) },
  { label: 'Renewal Date', value: row => formatTableDate(row.renewal_date) },
  { label: 'Filing Date', value: row => formatTableDate(row.filing_date) },
];

async function authenticatedRequest<T>(path: string) {
  const supabase = getSupabaseBrowserClient();
  if (!supabase) throw Error('Projects are not available right now. Please try again later.');
  const session = (await supabase.auth.getSession()).data.session;
  if (!session) throw Error('Please sign in to view your projects.');
  const response = await fetchSupabaseFunction(path, { headers: { Authorization: `Bearer ${session.access_token}` } });
  const body = await response.json().catch(() => ({}));
  if (!response.ok) throw Error(body.error || 'Unable to load project data.');
  return body as T;
}

function ProjectImage({ path, name }: { path: string | null; name: string }) {
  const [url, setUrl] = useState(''), [failed, setFailed] = useState(false);
  useEffect(() => {
    let active = true;
    setUrl(''); setFailed(false);
    if (!path) return;
    void authenticatedRequest<{ url?: string }>(`projects/image-url?path=${encodeURIComponent(path)}`).then(body => { if (active && body.url) setUrl(body.url); }).catch(() => undefined);
    return () => { active = false; };
  }, [path]);
  return url && !failed ? <img className="client-projects-thumb" src={url} alt={`${name} image`} loading="lazy" decoding="async" onError={() => setFailed(true)} /> : <ThumbPlaceholder />;
}

function ClientProjectsPage() {
  const { input, setInput, search, page, setPage, pageSize, setPageSize } = useSearchPaging(10);
  const [type, setType] = useState('all');
  const [filtersOpen, setFiltersOpen] = useState(false);
  const [projects, setProjects] = useState<Project[]>([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [detail, setDetail] = useState<Detail | null>(null);
  const [timelines, setTimelines] = useState<Record<string, TimelineEntry[]>>({});
  const [timelineError, setTimelineError] = useState('');
  const [loadingTimeline, setLoadingTimeline] = useState(false);
  const [documentId, setDocumentId] = useState<string | null>(null);
  const selection = useRowSelection<Project>(project => project.id);
  const clearSelection = selection.clear;
  const requestId = useRef(0);

  const loadProjects = useCallback(async (force = false) => {
    const id = ++requestId.current;
    const session = (await getSupabaseBrowserClient()?.auth.getSession())?.data.session;
    if (id !== requestId.current) return;
    if (!session) { setError('Please sign in to view your projects.'); setLoading(false); return; }
    const params = new URLSearchParams({ page: String(page), page_size: String(pageSize), sort: 'matter_date' });
    if (search) params.set('search', search);
    if (type !== 'all') params.set('matter_type', type);
    const cacheKey = `${session.user.id}:${params}`;
    const cached = projectsCache.get(cacheKey);
    if (cached) { setProjects(cached.projects); setTotal(cached.total); setLoading(false); setError(''); if (!force) return; }
    else if (!force) { setLoading(true); setProjects([]); }
    try {
      const body = await authenticatedRequest<ProjectResponse>(`projects?${params}`);
      if (id !== requestId.current) return;
      setProjects(body.data); setTotal(body.total); setError('');
      projectsCache.set(cacheKey, { projects: body.data, total: body.total }, 60_000, body.data.length);
    } catch (cause) {
      if (id === requestId.current) setError(friendlyError(cause, 'We could not load your projects. Please try again.'));
    } finally {
      if (id === requestId.current) setLoading(false);
    }
  }, [page, pageSize, search, type]);
  useEffect(() => { void loadProjects(); }, [loadProjects]);
  useEffect(() => { clearSelection(); setDetail(null); }, [search, type, clearSelection]);

  // Realtime and focus refresh: subscribe once, always reload the current page.
  const latestLoad = useRef(loadProjects);
  latestLoad.current = loadProjects;
  useEffect(() => {
    const supabase = getSupabaseBrowserClient();
    if (!supabase) return;
    const channel = supabase.channel('client-project-refresh').on('postgres_changes', { event: '*', schema: 'public', table: 'projects' }, () => { projectsCache.clear(); void latestLoad.current(true); }).subscribe();
    const onFocus = () => void latestLoad.current(true);
    window.addEventListener('focus', onFocus);
    return () => { window.removeEventListener('focus', onFocus); void supabase.removeChannel(channel); };
  }, []);

  const pageCount = Math.max(1, Math.ceil(total / pageSize));
  useEffect(() => { if (!loading && page > pageCount) setPage(pageCount); }, [loading, page, pageCount, setPage]);

  const loadTimeline = async (projectId: string) => {
    setTimelineError(''); setLoadingTimeline(true);
    try { const entries = await authenticatedRequest<TimelineEntry[]>(`timelines?project_id=${encodeURIComponent(projectId)}`); setTimelines(current => ({ ...current, [projectId]: entries })); }
    catch (cause) { setTimelineError(friendlyError(cause, 'We could not load this timeline. Please try again.')); }
    finally { setLoadingTimeline(false); }
  };
  const openDetail = (projectId: string, mode: Detail['mode']) => {
    if (detail?.id === projectId && detail.mode === mode) { setDetail(null); return; }
    setDetail({ id: projectId, mode }); setTimelineError('');
    if (!timelines[projectId]) void loadTimeline(projectId);
  };
  const downloadDocument = async (entry: TimelineEntry, document: TimelineDocument) => {
    setDocumentId(document.id);
    try { const body = await authenticatedRequest<{ url: string }>(`timelines/${entry.id}/documents/${document.id}/download-url?disposition=attachment`); window.open(body.url, '_blank', 'noopener,noreferrer'); }
    catch (cause) { setTimelineError(friendlyError(cause, 'We could not open this document. Please try again.')); }
    finally { setDocumentId(null); }
  };
  const documentItems = (entry: TimelineEntry) => entry.documents.map(document => ({
    key: document.id, name: document.document_name, meta: `${Math.ceil(document.document_size / 1024)} KB`,
    onOpen: () => void downloadDocument(entry, document), busy: documentId === document.id,
  }));

  const chooseType = (value: string) => { setType(value); setPage(1); };
  const activeTab = TABS.findIndex(tab => tab.value === type);
  const onTabKey = (event: KeyboardEvent<HTMLButtonElement>, index: number) => {
    const next = event.key === 'ArrowRight' ? index + 1 : event.key === 'ArrowLeft' ? index - 1 : event.key === 'Home' ? 0 : event.key === 'End' ? TABS.length - 1 : null;
    if (next === null) return;
    event.preventDefault();
    const target = (next + TABS.length) % TABS.length;
    chooseType(TABS[target].value);
    document.getElementById('client-projects-tab-' + TABS[target].value)?.focus();
  };
  const runExport = (format: ExportFormat) => exportProjectRows('Projects', EXPORT_COLUMNS, selection.rowsFor(projects), format);

  return <section className="client-page client-projects-page">
    <header className="client-heading"><h1>Projects</h1></header>
    <div className="client-projects-tabs" role="tablist" aria-label="Project types">
      {TABS.map((tab, index) => <button key={tab.value} id={'client-projects-tab-' + tab.value} type="button" role="tab" aria-selected={type === tab.value} aria-controls="client-projects-panel"
        tabIndex={type === tab.value || (activeTab < 0 && index === 0) ? 0 : -1} onClick={() => chooseType(tab.value)} onKeyDown={event => onTabKey(event, index)}><ActionIcon name={tab.icon} />{tab.label}</button>)}
    </div>
    <div id="client-projects-panel" role="tabpanel" aria-labelledby={activeTab >= 0 ? 'client-projects-tab-' + type : undefined} aria-label={activeTab >= 0 ? undefined : 'Projects'}>
      <SectionErrorBoundary title="Your projects">
        <ProjectsToolbar search={input} onSearch={setInput} searchLabel="Search projects" placeholder="Search projects..."
          filters={{ open: filtersOpen, onToggle: () => setFiltersOpen(value => !value), controls: 'client-projects-filters' }}
          onExport={runExport} selectedCount={selection.selected.size} onClearSelection={selection.clear} disabled={loading && !projects.length} />
        <div id="client-projects-filters" className="client-projects-filters" hidden={!filtersOpen}>
          <label>Type<select value={type} onChange={event => chooseType(event.target.value)}><option value="all">All types</option>{TYPES.map(value => <option key={value} value={value}>{value[0].toUpperCase() + value.slice(1)}</option>)}</select></label>
          {type !== 'all' && <button type="button" className="client-projects-link" onClick={() => chooseType('all')}>Clear filters</button>}
        </div>
        {error && <p className="client-error client-projects-alert" role="alert">{error} <button type="button" className="client-secondary" onClick={() => void loadProjects(true)}>Retry</button></p>}
        <section className="client-projects-card" aria-label="Your projects">
          {loading && <span className="client-projects-sr" role="status">Loading your projects</span>}
          <div className="client-projects-table-wrap" aria-busy={loading}>
            <table className="client-projects-table">
              <thead><tr>
                <th className="is-check" scope="col"><PageCheckbox rows={projects} isSelected={selection.isSelected} onToggle={() => selection.togglePage(projects)} label="Select all projects on this page" /></th>
                <th scope="col">Image</th><th scope="col">Matter date</th><th scope="col">Client Ref. No.</th><th scope="col">Procedure</th><th scope="col">Project</th>
                <th scope="col">Filing Number</th><th scope="col">Registered Number</th><th scope="col">Class</th><th scope="col">Country</th><th scope="col">Status</th>
                <th scope="col">Applicant</th><th scope="col">Deadline</th><th scope="col">Renewal Date</th><th scope="col">Filing Date</th><th scope="col" className="is-action">Action</th>
              </tr></thead>
              <tbody>
                {loading && !projects.length ? <SkeletonRows columns={COLUMNS} rows={Math.min(pageSize, 6)} />
                  : projects.length ? projects.map(project => {
                    const open = detail?.id === project.id ? detail : null;
                    const entries = timelines[project.id] ?? [];
                    return <Fragment key={project.id}>
                      <tr className={open ? 'is-expanded' : selection.isSelected(project) ? 'is-selected' : undefined}>
                        <td className="is-check"><input type="checkbox" aria-label={`Select ${project.project_name}`} checked={selection.isSelected(project)} onChange={() => selection.toggle(project)} /></td>
                        <td><ProjectImage path={project.image_path} name={project.project_name} /></td>
                        <td className="is-date">{formatTableDate(project.matter_date)}</td>
                        <td>{project.client_ref_no}</td>
                        <td>{procedureOf(project)}</td>
                        <td className="is-name">{project.project_name}</td>
                        <td>{project.filing_number}</td>
                        <td>{project.register_number}</td>
                        <td>{project.class_number ?? ''}</td>
                        <td>{project.country?.name ? <ReferenceCountryBadge country={project.country} /> : ''}</td>
                        <td><StatusChip status={project.status} /></td>
                        <td>{project.applicant}</td>
                        <td className="is-date">{formatTableDate(project.deadline_date)}</td>
                        <td className="is-date">{formatTableDate(project.renewal_date)}</td>
                        <td className="is-date">{formatTableDate(project.filing_date)}</td>
                        <td className="is-action"><RowActionMenu label={`Actions for ${project.project_name}`} items={[
                          { label: open?.mode === 'timeline' ? 'Hide timeline' : 'View timeline', icon: 'timeline', onSelect: () => openDetail(project.id, 'timeline') },
                          { label: open?.mode === 'documents' ? 'Hide documents' : 'Documents', icon: 'download', onSelect: () => openDetail(project.id, 'documents') },
                        ]} /></td>
                      </tr>
                      {open && <tr className="timeline-detail-row"><td colSpan={COLUMNS}>
                        <ProjectDetail title={project.project_name} subtitle={project.aipt_ref_no} mode={open.mode}
                          loading={loadingTimeline && !timelines[project.id]} error={timelines[project.id] ? '' : timelineError} onRetry={() => void loadTimeline(project.id)}
                          timeline={entries.map(entry => ({
                            key: entry.id, title: entry.procedure?.description || 'Procedure update', date: formatTableDate(entry.timeline_date),
                            label: entry.procedure?.color_indication, tone: TONES.includes(entry.procedure?.color_indication ?? '') ? entry.procedure?.color_indication : undefined,
                            body: entry.description, extra: entry.documents.length ? <ProjectDocuments items={documentItems(entry)} /> : undefined,
                          }))}
                          documents={entries.flatMap(documentItems)} />
                        {timelines[project.id] && timelineError && <p className="client-error client-projects-alert" role="alert">{timelineError}</p>}
                      </td></tr>}
                    </Fragment>;
                  })
                  : <tr><td colSpan={COLUMNS} className="client-projects-message">{error ? 'Your projects could not be shown right now.' : search || type !== 'all' ? 'No projects match your search and filters.' : 'No projects yet.'}</td></tr>}
              </tbody>
            </table>
          </div>
          <TablePagination numbered page={page} pageSize={pageSize} total={total} onPageChange={setPage} onPageSizeChange={setPageSize} loading={loading && !projects.length} />
        </section>
      </SectionErrorBoundary>
    </div>
    <SectionErrorBoundary title="AIP&T trademark records">
      <LaravelProjectsSection />
    </SectionErrorBoundary>
  </section>;
}

export default function ManagedPage() { return <ClientManagement manager={<ProjectsPage />}><ClientProjectsPage /></ClientManagement>; }
