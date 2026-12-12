'use client';
import { useCallback, useEffect, useState } from 'react';

type Department = 'trademark' | 'patent' | 'litigation';
type Link = { id: string; department: Department; laravel_client_id: number; laravel_client_name: string; confirmed_at: string };
type Candidate = { id: number; name: string; country: string | null; score: number };

const DEPARTMENTS: Array<{ key: Department; label: string }> = [
  { key: 'trademark', label: 'Trademark' },
  { key: 'patent', label: 'Patent' },
  { key: 'litigation', label: 'Litigation' },
];
const SUGGESTED = 0.6;

async function request<T>(url: string, init?: RequestInit): Promise<T> {
  const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, ...init });
  const body = await response.json().catch(() => ({}));
  if (!response.ok) throw Error(body.error || 'Something went wrong. Please try again.');
  return body as T;
}

/** One department: shows the confirmed link, or a search + explicit "Confirm link" (never pre-selected). */
function DepartmentLink({ tenantId, department, label, link, canEdit, onChanged }: {
  tenantId: string; department: Department; label: string; link: Link | undefined; canEdit: boolean; onChanged: () => void;
}) {
  const [editing, setEditing] = useState(false), [query, setQuery] = useState(''), [candidates, setCandidates] = useState<Candidate[]>([]);
  const [selected, setSelected] = useState<Candidate | null>(null), [loading, setLoading] = useState(false), [error, setError] = useState(''), [busy, setBusy] = useState(false);

  useEffect(() => {
    if (!editing) return;
    let active = true;
    const timer = setTimeout(() => {
      setLoading(true); setError('');
      request<{ data: Candidate[] }>(`/api/admin/laravel-clients?department=${department}&tenant_id=${tenantId}&q=${encodeURIComponent(query)}`)
        .then(body => { if (active) setCandidates(body.data); })
        .catch(cause => { if (active) { setCandidates([]); setError(cause instanceof Error ? cause.message : 'Unable to load Laravel clients.'); } })
        .finally(() => { if (active) setLoading(false); });
    }, 300);
    return () => { active = false; clearTimeout(timer); };
  }, [editing, query, department, tenantId]);

  const confirm = async () => {
    if (!selected) return;
    setBusy(true); setError('');
    try {
      await request(`/api/admin/tenants/${tenantId}/laravel-links/${department}`, { method: 'PUT', body: JSON.stringify({ laravel_client_id: selected.id }) });
      setEditing(false); setSelected(null); setQuery(''); onChanged();
    } catch (cause) { setError(cause instanceof Error ? cause.message : 'Unable to save the link.'); }
    finally { setBusy(false); }
  };
  const remove = async () => {
    if (!link || !window.confirm(`Remove the ${label} link to "${link.laravel_client_name}"? The client will no longer see these Laravel records.`)) return;
    setBusy(true); setError('');
    try { await request(`/api/admin/tenants/${tenantId}/laravel-links/${department}`, { method: 'DELETE' }); onChanged(); }
    catch (cause) { setError(cause instanceof Error ? cause.message : 'Unable to remove the link.'); }
    finally { setBusy(false); }
  };

  return <section className="laravel-link-department" aria-label={`${label} link`}>
    <header>
      <h3>{label}</h3>
      {link ? <p className="laravel-link-current">Linked to <b>{link.laravel_client_name}</b> <span>(Laravel #{link.laravel_client_id})</span></p>
        : <p className="laravel-link-none">Not linked</p>}
      {canEdit && !editing && <div className="laravel-link-actions">
        <button type="button" onClick={() => setEditing(true)} disabled={busy}>{link ? 'Change' : 'Link'}</button>
        {link && <button type="button" onClick={() => void remove()} disabled={busy}>Remove</button>}
      </div>}
    </header>
    {editing && <div className="laravel-link-editor">
      <label>Search {label} clients in Laravel
        <input type="search" value={query} placeholder="Type a name or Laravel id" onChange={event => { setQuery(event.target.value); setSelected(null); }} />
      </label>
      <p className="laravel-link-hint">{query ? 'Search results' : 'Suggestions by company name. Check carefully; nothing is linked until you confirm.'}</p>
      <ul className="laravel-link-candidates" role="listbox" aria-label={`${label} Laravel clients`} aria-busy={loading}>
        {loading ? [0, 1, 2].map(index => <li key={index} className="laravel-link-skeleton" aria-hidden="true" />)
          : candidates.length ? candidates.map(candidate => <li key={candidate.id}>
            <label className={selected?.id === candidate.id ? 'is-selected' : undefined}>
              <input type="radio" name={`laravel-${department}`} checked={selected?.id === candidate.id} onChange={() => setSelected(candidate)} />
              <span><b>{candidate.name}</b> <small>Laravel #{candidate.id}{candidate.country ? ` · ${candidate.country}` : ''}</small></span>
              {candidate.score >= SUGGESTED && <em>Suggested</em>}
            </label>
          </li>)
          : <li className="laravel-link-empty">{query ? 'No Laravel client matches this search.' : 'No suggestion. Search by name or Laravel id.'}</li>}
      </ul>
      <div className="laravel-link-actions">
        <button type="button" onClick={() => void confirm()} disabled={!selected || busy} data-action="approve">Confirm link</button>
        <button type="button" onClick={() => { setEditing(false); setSelected(null); setQuery(''); setError(''); }} disabled={busy}>Cancel</button>
      </div>
    </div>}
    {error && <p className="laravel-link-error" role="alert">{error}</p>}
  </section>;
}

type Company = { tenant_id: string; company_name: string; status: string };

/**
 * "Link Laravel records" for one client user's company. The company is resolved on the server from the user's ONE
 * approved client_memberships row (never profiles.client_id), for an active user and an Active company only;
 * otherwise the server's "Fix this user's company membership first." is shown and nothing can be linked here.
 * Administrators confirm one Laravel client per department; sub_administrators see the links read-only
 * (can_edit from the server's shared permission map).
 */
export default function LaravelLinksPanel({ userId, userLabel, onClose }: { userId: string; userLabel: string; onClose: () => void }) {
  const [company, setCompany] = useState<Company | null>(null);
  const [links, setLinks] = useState<Link[]>([]), [canEdit, setCanEdit] = useState(false), [loading, setLoading] = useState(true), [error, setError] = useState('');
  const load = useCallback(async () => {
    setLoading(true);
    try {
      const resolved = (await request<{ data: Company }>(`/api/admin/users/${userId}/tenant`)).data;
      const body = await request<{ data: Link[]; can_edit: boolean }>(`/api/admin/tenants/${resolved.tenant_id}/laravel-links`);
      setCompany(resolved); setLinks(body.data); setCanEdit(body.can_edit); setError('');
    } catch (cause) { setCompany(null); setError(cause instanceof Error ? cause.message : 'Unable to load Laravel links.'); }
    finally { setLoading(false); }
  }, [userId]);
  useEffect(() => { void load(); }, [load]);

  return <div className="company-verify-backdrop" onMouseDown={onClose}>
    <section className="company-verify-modal laravel-links-modal" role="dialog" aria-modal="true" aria-labelledby="laravel-links-title" onMouseDown={event => event.stopPropagation()}>
      <button type="button" className="company-verify-close" onClick={onClose} aria-label="Close">×</button>
      <span>LINK LARAVEL RECORDS</span>
      <h2 id="laravel-links-title">{company?.company_name || 'Company'}</h2>
      {company && <p className="laravel-link-company">Company of {userLabel} (approved membership) · Status: <b>{company.status}</b></p>}
      <p>Confirm the matching Laravel client for each department. The client will see only the projects of the records linked here. You can do this later from Manage → Laravel links.</p>
      {loading ? <div className="laravel-link-department laravel-link-skeleton" aria-hidden="true" />
        : error || !company ? <p className="laravel-link-error" role="alert">{error || 'Unable to load Laravel links.'} <button type="button" onClick={() => void load()}>Retry</button></p>
        : DEPARTMENTS.map(({ key, label }) => <DepartmentLink key={key} tenantId={company.tenant_id} department={key} label={label}
            link={links.find(link => link.department === key)} canEdit={canEdit} onChanged={() => void load()} />)}
      <div className="user-actions"><button type="button" onClick={onClose} data-action="cancel">Done</button></div>
    </section>
  </div>;
}
