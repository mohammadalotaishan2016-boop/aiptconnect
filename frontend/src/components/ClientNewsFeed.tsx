'use client';

import { useCallback, useEffect, useMemo, useState, type CSSProperties } from 'react';
import { fetchSupabaseFunction, getSupabaseBrowserClient } from '../lib/supabase/browser';

type Country = { id: string; name: string; abbreviation: string; flag_url: string };
type Service = { id: string; service: string; color?: string };
type NewsItem = {
  id: string;
  title: string;
  description: string;
  service_id: string | null;
  service: Service | null;
  created_at: string;
  updated_at: string;
  countries: Array<{ country: Country }>;
};
type FeedResponse = { items: NewsItem[] };
type SortOrder = 'newest' | 'oldest';

const PAGE_SIZE = 5;

function Flag({ country }: { country: Country }) {
  const [failed, setFailed] = useState(false);
  useEffect(() => setFailed(false), [country.flag_url]);
  return country.flag_url && !failed
    ? <img className="client-newsfeed-flag" src={country.flag_url} alt={`${country.name} flag`} loading="lazy" onError={() => setFailed(true)} />
    : <span className="client-newsfeed-flag-fallback" aria-label={`${country.name} flag unavailable`}>{country.abbreviation.slice(0, 2).toUpperCase()}</span>;
}

function MegaphoneIcon() {
  return <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10v4h4l11 5V5L7 10H3Zm4 4 2 6h4l-2.5-4.9M18 9.2a3 3 0 0 1 0 5.6" /></svg>;
}

function DetailsIcon() {
  return <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14a2 2 0 0 1 2 2v16H7a3 3 0 0 1-3-3V5a2 2 0 0 1 1-2Zm-1 15a3 3 0 0 1 3-3h14M8 7h9M8 10h9" /></svg>;
}

function SearchIcon() {
  return <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5" /><path d="m16 16 4.5 4.5" /></svg>;
}

function formatDate(value: string | null | undefined) {
  if (!value) return '';
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? '' : new Intl.DateTimeFormat('en', { month: 'short', day: 'numeric', year: 'numeric' }).format(date);
}

function timeOf(value: string | null | undefined) {
  const time = value ? new Date(value).getTime() : NaN;
  return Number.isNaN(time) ? 0 : time;
}

/** Page numbers with gaps, e.g. [1, '…', 4, 5, 6, '…', 12]. */
function pageList(current: number, total: number): Array<number | '…'> {
  if (total <= 7) return Array.from({ length: total }, (_, index) => index + 1);
  const pages = new Set([1, total, current - 1, current, current + 1]);
  const sorted = [...pages].filter(page => page >= 1 && page <= total).sort((a, b) => a - b);
  return sorted.flatMap((page, index) => index > 0 && page - sorted[index - 1] > 1 ? ['…' as const, page] : [page]);
}

/** Staggered slide-up: each block gets its own delay step. */
function rise(step: number): CSSProperties {
  return { '--rise-step': step } as CSSProperties;
}

export default function ClientNewsFeed() {
  const [items, setItems] = useState<NewsItem[]>([]);
  const [selectedId, setSelectedId] = useState<string | null>(null);
  const [detailOpen, setDetailOpen] = useState(false);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [query, setQuery] = useState('');
  const [search, setSearch] = useState('');
  const [countryId, setCountryId] = useState('');
  const [serviceId, setServiceId] = useState('');
  const [sort, setSort] = useState<SortOrder>('newest');
  const [page, setPage] = useState(1);

  const load = useCallback(async (signal?: AbortSignal) => {
    setLoading(true);
    setError('');
    try {
      const supabase = getSupabaseBrowserClient();
      if (!supabase) throw new Error('Supabase is not configured.');
      const { data: { session } } = await supabase.auth.getSession();
      if (!session) throw new Error('Please sign in to view news feeds.');
      const response = await fetchSupabaseFunction('news-feed', {
        signal,
        headers: { Authorization: `Bearer ${session.access_token}` },
      });
      const body = await response.json().catch(() => ({})) as FeedResponse & { error?: string };
      if (!response.ok) throw new Error(body.error || 'Unable to load news announcements.');
      if (!Array.isArray(body.items)) throw new Error('The News Feed service returned an unexpected response.');
      const records = body.items
        .filter(item => item && typeof item.id === 'string' && typeof item.title === 'string' && typeof item.description === 'string')
        .map(item => ({ ...item, countries: Array.isArray(item.countries) ? item.countries.filter(entry => entry?.country && typeof entry.country.id === 'string' && typeof entry.country.name === 'string') : [] }));
      if (signal?.aborted) return;
      setItems(records);
      setSelectedId(current => current && records.some(item => item.id === current) ? current : records[0]?.id ?? null);
    } catch (cause) {
      if (!signal?.aborted) setError(cause instanceof Error ? cause.message : 'Unable to load news announcements.');
    } finally {
      if (!signal?.aborted) setLoading(false);
    }
  }, []);

  useEffect(() => {
    const controller = new AbortController();
    void load(controller.signal);
    return () => controller.abort();
  }, [load]);

  useEffect(() => {
    const timer = window.setTimeout(() => setSearch(query.trim().toLowerCase()), 250);
    return () => window.clearTimeout(timer);
  }, [query]);

  useEffect(() => setPage(1), [search, countryId, serviceId, sort]);

  const countryOptions = useMemo(() => {
    const byId = new Map<string, Country>();
    items.forEach(item => item.countries.forEach(({ country }) => byId.set(country.id, country)));
    return [...byId.values()].sort((a, b) => a.name.localeCompare(b.name));
  }, [items]);

  const serviceOptions = useMemo(() => {
    const byId = new Map<string, Service>();
    items.forEach(item => { if (item.service?.id && item.service.service) byId.set(item.service.id, item.service); });
    return [...byId.values()].sort((a, b) => a.service.localeCompare(b.service));
  }, [items]);

  const filtered = useMemo(() => {
    const matches = items.filter(item => {
      if (countryId && !item.countries.some(({ country }) => country.id === countryId)) return false;
      if (serviceId && item.service_id !== serviceId && item.service?.id !== serviceId) return false;
      if (!search) return true;
      const haystack = [item.title, item.description, item.service?.service ?? '', ...item.countries.flatMap(({ country }) => [country.name, country.abbreviation])].join(' ').toLowerCase();
      return haystack.includes(search);
    });
    return matches.sort((a, b) => sort === 'newest' ? timeOf(b.created_at) - timeOf(a.created_at) : timeOf(a.created_at) - timeOf(b.created_at));
  }, [items, search, countryId, serviceId, sort]);

  const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
  const currentPage = Math.min(page, totalPages);
  const pageItems = filtered.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);
  const firstShown = filtered.length ? (currentPage - 1) * PAGE_SIZE + 1 : 0;
  const lastShown = Math.min(currentPage * PAGE_SIZE, filtered.length);
  const hasFilters = Boolean(query || countryId || serviceId || sort !== 'newest');

  const selected = useMemo(() => items.find(item => item.id === selectedId) ?? null, [items, selectedId]);
  const countries = selected?.countries.map(entry => entry.country).filter(Boolean) ?? [];

  const clearFilters = () => { setQuery(''); setSearch(''); setCountryId(''); setServiceId(''); setSort('newest'); };
  const openItem = (id: string) => { setSelectedId(id); setDetailOpen(true); };

  return <main className={`client-newsfeed-page${detailOpen ? ' is-detail-open' : ''}`} aria-label="Client News Feed">
    <section className="client-newsfeed-list-panel">
      <header className="client-newsfeed-panel-heading">
        <span className="client-newsfeed-heading-icon"><MegaphoneIcon /></span>
        <h1>News Feed</h1>
        {!loading && !error && items.length > 0 && <span className="client-newsfeed-total">{items.length} {items.length === 1 ? 'item' : 'items'}</span>}
      </header>

      {!loading && !error && items.length > 0 && <div className="client-newsfeed-toolbar">
        <label className="client-newsfeed-search">
          <SearchIcon />
          <input type="search" value={query} onChange={event => setQuery(event.target.value)} placeholder="Search news, countries, services…" aria-label="Search news" />
        </label>
        <div className="client-newsfeed-filters">
          <select value={countryId} onChange={event => setCountryId(event.target.value)} aria-label="Filter by country">
            <option value="">All countries</option>
            {countryOptions.map(country => <option key={country.id} value={country.id}>{country.name} ({country.abbreviation})</option>)}
          </select>
          <select value={serviceId} onChange={event => setServiceId(event.target.value)} aria-label="Filter by service">
            <option value="">All services</option>
            {serviceOptions.map(service => <option key={service.id} value={service.id}>{service.service}</option>)}
          </select>
          <select value={sort} onChange={event => setSort(event.target.value as SortOrder)} aria-label="Sort news">
            <option value="newest">Newest first</option>
            <option value="oldest">Oldest first</option>
          </select>
        </div>
        <div className="client-newsfeed-result-line">
          <span aria-live="polite">{filtered.length ? `Showing ${firstShown}–${lastShown} of ${filtered.length}` : 'No results'}</span>
          {hasFilters && <button type="button" onClick={clearFilters}>Clear filters</button>}
        </div>
      </div>}

      {loading ? <div className="client-newsfeed-cards" role="status" aria-label="Loading news announcements">{[0, 1, 2].map(index => <div key={index} className="client-newsfeed-card client-newsfeed-skeleton" aria-hidden="true" />)}</div>
        : error ? <div className="client-newsfeed-state is-error" role="alert"><p>{error}</p><button type="button" onClick={() => void load()}>Retry</button></div>
        : !items.length ? <div className="client-newsfeed-state"><span className="client-newsfeed-empty-icon">i</span><p>No news announcements are currently available.</p></div>
        : !filtered.length ? <div className="client-newsfeed-state"><span className="client-newsfeed-empty-icon">i</span><p>No news matches your search or filters.</p><button type="button" onClick={clearFilters}>Clear filters</button></div>
        : <>
          <div className="client-newsfeed-cards" key={`${currentPage}-${search}-${countryId}-${serviceId}-${sort}`}>{pageItems.map((item, index) => {
            const leadCountry = item.countries?.[0]?.country;
            const active = item.id === selectedId;
            return <article className={`client-newsfeed-card client-newsfeed-rise${active ? ' is-selected' : ''}`} style={rise(index)} key={item.id}>
              <button type="button" className="client-newsfeed-card-main" aria-pressed={active} onClick={() => openItem(item.id)}>
                <span className="client-newsfeed-country-heading">
                  {leadCountry && <Flag country={leadCountry} />}
                  {leadCountry?.name ?? 'News Announcement'}
                  {leadCountry?.abbreviation && <b>{leadCountry.abbreviation}</b>}
                  {item.countries.length > 1 && <span className="client-newsfeed-other-countries">+{item.countries.length - 1} more</span>}
                </span>
                <strong className="client-newsfeed-card-title">{item.title}</strong>
                <span className="client-newsfeed-preview">{item.description}</span>
              </button>
              <div className="client-newsfeed-card-footer">
                <span>{formatDate(item.created_at)}{item.service?.service && <em>{item.service.service}</em>}</span>
                <button type="button" className="client-newsfeed-read-more" onClick={() => openItem(item.id)}>Read More <span aria-hidden="true">→</span></button>
              </div>
            </article>;
          })}</div>
          {totalPages > 1 && <nav className="client-newsfeed-pagination" aria-label="News pages">
            <button type="button" onClick={() => setPage(currentPage - 1)} disabled={currentPage === 1} aria-label="Previous page">‹ Prev</button>
            {pageList(currentPage, totalPages).map((entry, index) => entry === '…'
              ? <span key={`gap-${index}`} className="client-newsfeed-page-gap" aria-hidden="true">…</span>
              : <button type="button" key={entry} className={entry === currentPage ? 'is-current' : ''} aria-current={entry === currentPage ? 'page' : undefined} onClick={() => setPage(entry)}>{entry}</button>)}
            <button type="button" onClick={() => setPage(currentPage + 1)} disabled={currentPage === totalPages} aria-label="Next page">Next ›</button>
          </nav>}
          <p className="client-newsfeed-list-note"><span aria-hidden="true">i</span>Stay updated with the latest IP news and announcements.</p>
        </>}
    </section>

    <section className={`client-newsfeed-detail-panel${selected ? '' : ' is-empty'}${detailOpen ? ' has-selection' : ''}`} aria-label="News Details">
      <header className="client-newsfeed-panel-heading">
        <span className="client-newsfeed-heading-icon"><DetailsIcon /></span>
        <h2>News Details</h2>
        {selected && <button type="button" className="client-newsfeed-close" onClick={() => { setSelectedId(null); setDetailOpen(false); }} aria-label="Close news details">×</button>}
        <button type="button" className="client-newsfeed-mobile-back" onClick={() => { setSelectedId(null); setDetailOpen(false); }}><span aria-hidden="true">←</span> Back to News Feed</button>
      </header>
      {selected ? <article className="client-newsfeed-detail-content" key={selected.id}>
        <div className="client-newsfeed-detail-heading">
          {countries.length > 0 && <div className="client-newsfeed-country-tags client-newsfeed-rise" style={rise(0)}>{countries.map(country => <span key={country.id}><Flag country={country} />{country.name}<b>{country.abbreviation}</b></span>)}</div>}
          {selected.service?.service && <p className="client-newsfeed-service-tag client-newsfeed-rise" style={rise(1)}>{selected.service.service}</p>}
          <h2 className="client-newsfeed-rise" style={rise(2)}>{selected.title}</h2>
          {formatDate(selected.created_at) && <p className="client-newsfeed-date client-newsfeed-rise" style={rise(3)}><span aria-hidden="true">▦</span>{formatDate(selected.created_at)}</p>}
        </div>
        <div className="client-newsfeed-full-description client-newsfeed-rise" style={rise(4)}>{selected.description}</div>
      </article> : <div className="client-newsfeed-state"><p>Select a news announcement to view its details.</p></div>}
    </section>
  </main>;
}
