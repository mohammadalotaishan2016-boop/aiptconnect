'use client';
import Link from 'next/link';
import { useEffect, useMemo, useState, type CSSProperties } from 'react';
import { CLIENT_SESSION_ENDED, ReferenceCountryBadge, ReferenceSearchIcon, useClientReferenceData } from './ClientReference';
import { LOGIN_PATHS } from '../lib/auth/role-routing';
import TablePagination from './TablePagination';
import { COUNTRIES } from '../lib/countries';

type ClientUpdate = {
  id: string; title: string; section: string | null; country: string | null;
  summary: string; body: string; requires_acknowledgement: boolean; acknowledged?: boolean; published_at: string | null;
};
/** Longest search text (the list is searched in the browser). */
const SEARCH_MAX = 100;
type UpdatesResponse = { data: ClientUpdate[]; available?: boolean };
type SortOrder = 'newest' | 'oldest';

const PAGE_SIZES = [6, 12, 24];
const iso2ByName = new Map(COUNTRIES.map(country => [country.name.trim().toLowerCase(), country.iso2.toLowerCase()]));

const toTime = (value: string | null) => {
  const time = value ? new Date(value.replace(' ', 'T')).getTime() : NaN;
  return Number.isNaN(time) ? 0 : time;
};
const formatDate = (value: string | null) => {
  const time = toTime(value);
  return time ? new Date(time).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) : '';
};
/** Country name from Laravel to a badge with a flagcdn image (same source as the Countries page); no flag if unknown. */
const countryBadge = (name: string) => {
  const iso2 = iso2ByName.get(name.trim().toLowerCase());
  return { name, abbreviation: iso2?.toUpperCase(), flag_url: iso2 ? `https://flagcdn.com/w40/${iso2}.png` : undefined };
};
/** Staggered slide-up: each card gets its own delay step. */
const rise = (step: number) => ({ '--i': step } as CSSProperties);

/**
 * Laravel client-portal updates (GET /api/client/updates), shown with the Requirements card design.
 * Search, country/section filters, sort and pagination run in the browser on the loaded list.
 * Cards slide up slowly, one after another (CSS only; off with prefers-reduced-motion).
 */
export default function ClientUpdatesFeed() {
  const { data, loading, error, retry } = useClientReferenceData<UpdatesResponse>('/api/client/updates');
  const [open, setOpen] = useState<string[]>([]);
  const [query, setQuery] = useState(''), [search, setSearch] = useState('');
  const [country, setCountry] = useState(''), [section, setSection] = useState('');
  const [sort, setSort] = useState<SortOrder>('newest');
  const [page, setPage] = useState(1), [pageSize, setPageSize] = useState(PAGE_SIZES[0]);
  const updates = useMemo(() => data?.data ?? [], [data]);

  useEffect(() => {
    const timer = window.setTimeout(() => setSearch(query.trim().toLowerCase()), 250);
    return () => window.clearTimeout(timer);
  }, [query]);
  useEffect(() => setPage(1), [search, country, section, sort]);

  const unique = (values: Array<string | null>) => [...new Set(values.filter((value): value is string => Boolean(value)))].sort((a, b) => a.localeCompare(b));
  const countryOptions = useMemo(() => unique(updates.map(update => update.country)), [updates]);
  const sectionOptions = useMemo(() => unique(updates.map(update => update.section)), [updates]);

  const filtered = useMemo(() => updates
    .filter(update => (!country || update.country === country) && (!section || update.section === section)
      && (!search || [update.title, update.summary, update.body, update.country ?? '', update.section ?? ''].join(' ').toLowerCase().includes(search)))
    .sort((a, b) => sort === 'newest' ? toTime(b.published_at) - toTime(a.published_at) : toTime(a.published_at) - toTime(b.published_at)),
  [updates, search, country, section, sort]);

  const pages = Math.max(1, Math.ceil(filtered.length / pageSize));
  const current = Math.min(page, pages);
  const pageItems = filtered.slice((current - 1) * pageSize, current * pageSize);
  const hasFilters = Boolean(query || country || section || sort !== 'newest');
  const clearFilters = () => { setQuery(''); setSearch(''); setCountry(''); setSection(''); setSort('newest'); };
  const toggle = (id: string) => setOpen(value => value.includes(id) ? value.filter(item => item !== id) : [...value, id]);

  return <section className="reference-requirements client-updates" aria-labelledby="client-updates-title">
    <header className="requirements-header client-update-rise" style={rise(0)}><h2 id="client-updates-title">Client Updates</h2><p>Announcements and updates from AIP&amp;T.</p></header>
    {loading ? <div className="requirements-list" role="status" aria-label="Loading client updates">
      {[0, 1, 2].map(index => <div key={index} className="requirements-card client-update-skeleton" aria-hidden="true"><span /><span /></div>)}
    </div>
      : error ? <p className="requirements-error" role="alert">{error} {error === CLIENT_SESSION_ENDED
        ? <Link className="requirements-secondary" href={LOGIN_PATHS.client}>Log in</Link>
        : <button type="button" className="requirements-secondary" onClick={retry}>Retry</button>}</p>
      : !updates.length ? <div className="requirements-empty"><p>No client updates are available yet.</p></div>
      : <>
        <div className="requirements-filters client-updates-filters client-update-rise" style={rise(1)}>
          <label>Search
            <span className="client-updates-search"><ReferenceSearchIcon /><input type="search" value={query} maxLength={SEARCH_MAX} onChange={event => setQuery(event.target.value.slice(0, SEARCH_MAX))} placeholder="Title, text, country…" /></span>
          </label>
          <label>Country
            <select value={country} onChange={event => setCountry(event.target.value)}>
              <option value="">All countries</option>
              {countryOptions.map(name => <option key={name} value={name}>{name}</option>)}
            </select>
          </label>
          <label>Section
            <select value={section} onChange={event => setSection(event.target.value)}>
              <option value="">All sections</option>
              {sectionOptions.map(name => <option key={name} value={name}>{name}</option>)}
            </select>
          </label>
          <label>Sort
            <select value={sort} onChange={event => setSort(event.target.value as SortOrder)}>
              <option value="newest">Newest first</option>
              <option value="oldest">Oldest first</option>
            </select>
          </label>
        </div>
        <div className="requirements-toolbar client-update-rise" style={rise(2)}>
          <p aria-live="polite">{filtered.length} of {updates.length} {updates.length === 1 ? 'update' : 'updates'}</p>
          {hasFilters && <button type="button" className="requirements-secondary" onClick={clearFilters}>Clear filters</button>}
        </div>
        {!filtered.length ? <div className="requirements-empty client-update-rise" style={rise(3)}><p>No updates match your search or filters.</p></div>
          : <div className="requirements-list" key={`${current}-${pageSize}-${search}-${country}-${section}-${sort}`}>{pageItems.map((update, index) => {
            const isOpen = open.includes(update.id), date = formatDate(update.published_at);
            const more = update.body && update.body !== update.summary;
            return <article key={update.id} className="requirements-card client-update-card client-update-rise" style={rise(index + 3)}>
              <div className="requirements-card-country">
                {update.country && <ReferenceCountryBadge country={countryBadge(update.country)} />}
                {update.section && <span className="requirements-procedure">{update.section}</span>}
                {date && <time className="client-update-date" dateTime={update.published_at ?? undefined}>{date}</time>}
              </div>
              <div className="requirements-card-content">
                <h2>{update.title}</h2>
                {update.summary && <p className="client-update-text">{update.summary}</p>}
                {isOpen && more && <p className="client-update-text client-update-body" id={`client-update-body-${update.id}`}>{update.body}</p>}
                {more && <button type="button" className="requirements-expand" aria-expanded={isOpen} aria-controls={`client-update-body-${update.id}`} onClick={() => toggle(update.id)}>{isOpen ? 'Show less' : 'Read more'}</button>}
              </div>
              {/* Acknowledged updates say so; only open ones still ask for an acknowledgement. */}
              <div className="requirements-card-actions">{update.requires_acknowledgement && (update.acknowledged
                ? <span className="client-update-ack client-update-ack-done">Acknowledged</span>
                : <span className="client-update-ack">Acknowledgement required</span>)}</div>
            </article>;
          })}</div>}
        {filtered.length > PAGE_SIZES[0] && <TablePagination page={current} pageSize={pageSize} total={filtered.length} onPageChange={setPage} onPageSizeChange={setPageSize} pageSizeOptions={PAGE_SIZES} />}
      </>}
  </section>;
}
