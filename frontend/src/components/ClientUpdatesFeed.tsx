'use client';
import { useState } from 'react';
import { useClientReferenceData } from './ClientReference';

type ClientUpdate = {
  id: string; title: string; section: string | null; country: string | null;
  summary: string; body: string; requires_acknowledgement: boolean; published_at: string | null;
};
type UpdatesResponse = { data: ClientUpdate[]; available?: boolean };

const PAGE = 6;
const formatDate = (value: string | null) => {
  if (!value) return '';
  const date = new Date(value.replace(' ', 'T'));
  return Number.isNaN(date.getTime()) ? '' : date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
};

/**
 * Laravel client-portal updates (GET /api/client/updates), shown with the Requirements card design.
 * Cards fade and slide up as they appear (CSS only; off with prefers-reduced-motion).
 */
export default function ClientUpdatesFeed() {
  const { data, loading, error, retry } = useClientReferenceData<UpdatesResponse>('/api/client/updates');
  const [shown, setShown] = useState(PAGE), [open, setOpen] = useState<string[]>([]);
  const updates = data?.data ?? [];
  const toggle = (id: string) => setOpen(current => current.includes(id) ? current.filter(value => value !== id) : [...current, id]);

  return <section className="reference-requirements client-updates" aria-labelledby="client-updates-title">
    <header className="requirements-header"><h2 id="client-updates-title">Client Updates</h2><p>Announcements from AIP&amp;T for all clients.</p></header>
    {loading ? <div className="requirements-list" role="status" aria-label="Loading client updates">
      {[0, 1, 2].map(index => <div key={index} className="requirements-card client-update-skeleton" aria-hidden="true"><span /><span /></div>)}
    </div>
      : error ? <p className="requirements-error" role="alert">{error} <button type="button" className="requirements-secondary" onClick={retry}>Retry</button></p>
      : !updates.length ? <div className="requirements-empty"><p>No client updates are available yet.</p></div>
      : <>
        <div className="requirements-list">{updates.slice(0, shown).map((update, index) => {
          const isOpen = open.includes(update.id), date = formatDate(update.published_at);
          const more = update.body && update.body !== update.summary;
          return <article key={update.id} className="requirements-card client-update-card" style={{ '--i': index % PAGE } as React.CSSProperties}>
            <div className="requirements-card-country">
              {update.country && <div className="requirements-country"><strong>{update.country}</strong></div>}
              {update.section && <span className="requirements-procedure">{update.section}</span>}
              {date && <time className="client-update-date" dateTime={update.published_at ?? undefined}>{date}</time>}
            </div>
            <div className="requirements-card-content">
              <h2>{update.title}</h2>
              {update.summary && <p className="client-update-text">{update.summary}</p>}
              {isOpen && more && <p className="client-update-text client-update-body">{update.body}</p>}
              {more && <button type="button" className="requirements-expand" aria-expanded={isOpen} onClick={() => toggle(update.id)}>{isOpen ? 'Show less' : 'Read more'}</button>}
            </div>
            <div className="requirements-card-actions">{update.requires_acknowledgement && <span className="client-update-ack">Acknowledgement required</span>}</div>
          </article>;
        })}</div>
        {shown < updates.length && <nav className="requirements-pagination"><button type="button" className="requirements-secondary" onClick={() => setShown(value => value + PAGE)}>Show more updates</button><span>{shown} of {updates.length}</span></nav>}
      </>}
  </section>;
}
