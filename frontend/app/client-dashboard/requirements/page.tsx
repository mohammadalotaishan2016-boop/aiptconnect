'use client';
import ClientManagement from '../../../src/components/ClientManagement';
import dynamic from 'next/dynamic';
const RequirementsPage = dynamic(() => import('../../requirements/page'), { loading: () => <p>Loading management form...</p> });
import { useMemo, useState } from 'react';
import { toPlainText } from '../../../src/lib/plain-text';
import ActionIcon from '../../../src/components/ActionIcon';
import { ReferenceCountry, useClientReferenceData } from '../../../src/components/ClientReference';
import '../../client-reference.css';
import './client-requirements.css';

// Requirements come from Laravel (GET /api/client/requirements). Laravel has no services table,
// so the Service filter is hidden until it does.
type Procedure = { id: string; description: string };
type Requirement = { id: string; country_id: string; procedure_id: string | null; description: string; country?: ReferenceCountry; procedure?: Procedure };
type RequirementsResponse = { data: Requirement[]; countries?: ReferenceCountry[]; procedures?: Procedure[] };
type Group = { id: string; procedure: string; description: string; countries: ReferenceCountry[] };
const splitItems = (description: string) => description.split(/\n+/).map(item => item.replace(/^\s*[-•*]\s*/, '').trim()).filter(Boolean);
const byName = (a: string, b: string) => a.localeCompare(b);

/** A4 portrait document: one block per requirement (countries, procedure, bullet list). */
async function printRequirementsPdf(items: Group[], filters: string[]) {
  const { escapeHtml, printHtml } = await import('../../../src/lib/table-files');
  const blocks = items.map(r => '<section class="req"><header><h2>' + escapeHtml(r.countries.map(c => c.name).join(', ') || 'Unspecified country') + '</h2><p>' + escapeHtml(r.procedure) + '</p></header><ul>'
    + splitItems(r.description).map(item => '<li>' + escapeHtml(item) + '</li>').join('') + '</ul></section>').join('');
  const html = '<!doctype html><html><head><meta charset="utf-8"><title>Requirements</title><style>'
    + '@page{size:A4 portrait;margin:18mm 16mm}*{box-sizing:border-box}'
    + 'body{margin:0;font:12pt/1.45 "Times New Roman",Times,serif;color:#000}'
    + '.top{border-bottom:3px solid #17a2b8;padding-bottom:8pt;margin-bottom:14pt}.top h1{font-size:22pt;margin:0}.top p{margin:3pt 0 0;font-size:10.5pt}'
    + '.req{break-inside:avoid;border:1px solid #17a2b8;border-left-width:5px;border-radius:4px;padding:10pt 12pt;margin:0 0 10pt}'
    + '.req header{display:flex;justify-content:space-between;gap:12pt;align-items:baseline;border-bottom:1px solid #17a2b8;padding-bottom:5pt;margin-bottom:6pt}'
    + '.req h2{font-size:14pt;margin:0}.req header p{margin:0;font-size:11pt;font-style:italic;text-align:right}'
    + 'ul{margin:0;padding-left:16pt}li{margin:2pt 0;overflow-wrap:anywhere}'
    + '</style></head><body><div class="top"><h1>Requirements</h1><p>' + items.length + (items.length === 1 ? ' requirement' : ' requirements')
    + ' · Generated ' + escapeHtml(new Date().toLocaleString()) + '</p>' + (filters.length ? '<p>Filters: ' + escapeHtml(filters.join(' · ')) + '</p>' : '')
    + '</div>' + (blocks || '<p>No matching requirements.</p>') + '</body></html>';
  await printHtml('Requirements', html);
}

function ClientRequirementsPage() {
  const { data, loading, error, retry } = useClientReferenceData<RequirementsResponse>('/api/client/requirements');
  const [countries, setCountries] = useState<string[]>([]), [procedure, setProcedure] = useState(''), [search, setSearch] = useState('');
  const [page, setPage] = useState(1), [expanded, setExpanded] = useState<string[]>([]), [exportError, setExportError] = useState('');
  const rows = useMemo(() => data?.data || [], [data]);
  // Full Laravel lists (every country / procedure), falling back to the ones used by requirements.
  const options = useMemo(() => ({
    countries: [...new Map((data?.countries?.length ? data.countries : rows.flatMap(r => r.country ? [r.country] : [])).map(c => [c.id || c.name, c])).entries()].sort((a, b) => byName(a[1].name, b[1].name)),
    procedures: [...new Map((data?.procedures?.length ? data.procedures : rows.flatMap(r => r.procedure ? [r.procedure] : [])).map(p => [p.id, p])).values()].sort((a, b) => byName(a.description, b.description)),
  }), [data, rows]);
  const groups = useMemo(() => {
    const result = new Map<string, Group>(), term = search.trim().toLocaleLowerCase();
    rows.filter(r => (!countries.length || countries.includes(r.country_id)) && (!procedure || r.procedure_id === procedure))
      .filter(r => !term || [r.country?.name, r.procedure?.description, r.description].some(value => value?.toLocaleLowerCase().includes(term)))
      .forEach(r => {
        const description = toPlainText(r.description), key = JSON.stringify([r.procedure_id, description]);
        const group = result.get(key) || { id: r.id, procedure: r.procedure?.description || 'Unspecified procedure', description, countries: [] };
        if (r.country && !group.countries.some(c => (c.id || c.name) === (r.country!.id || r.country!.name))) group.countries.push(r.country);
        result.set(key, group);
      });
    return [...result.values()];
  }, [rows, countries, procedure, search]);
  const clearFilters = () => { setCountries([]); setProcedure(''); setSearch(''); setPage(1); };
  const toggleExpanded = (id: string) => setExpanded(current => current.includes(id) ? current.filter(item => item !== id) : [...current, id]);
  const pageSize = 6, pageCount = Math.max(1, Math.ceil(groups.length / pageSize));
  const activeChips = [...countries.map(id => ({ label: `Country: ${options.countries.find(c => c[0] === id)?.[1].name ?? id}`, clear: () => { setCountries(value => value.filter(country => country !== id)); setPage(1); } })), procedure && { label: `Procedure: ${options.procedures.find(p => p.id === procedure)?.description ?? procedure}`, clear: () => { setProcedure(''); setPage(1); } }, search && { label: `Search: ${search}`, clear: () => { setSearch(''); setPage(1); } }].filter(Boolean) as Array<{label: string; clear: () => void}>;
  const exportPdf = async (items: Group[], withFilters: boolean) => {
    try { setExportError(''); await printRequirementsPdf(items, withFilters ? activeChips.map(chip => chip.label) : []); }
    catch (cause) { setExportError(cause instanceof Error ? cause.message : 'Unable to export requirements.'); }
  };
  return <section className="client-reference-page reference-requirements">
    <header className="requirements-header"><h1>Requirements</h1><p>Find what you need to file a trademark in each country.</p></header>
    <div className="requirements-filters" aria-label="Filter requirements">
      <div className="requirements-country-filter"><label htmlFor="requirements-country-menu">Country</label><details><summary id="requirements-country-menu">{countries.length ? `${countries.length} selected` : 'All countries'}</summary><div className="requirements-country-options">{options.countries.map(([id, country]) => <label key={id}><input type="checkbox" checked={countries.includes(id)} disabled={loading} onChange={e => { setCountries(current => e.target.checked ? [...current, id] : current.filter(c => c !== id)); setPage(1); }} />{country.name}</label>)}</div></details></div>
      <label>Procedure<select value={procedure} disabled={loading} onChange={e => { setProcedure(e.target.value); setPage(1); }}><option value="">All procedures</option>{options.procedures.map(p => <option key={p.id} value={p.id}>{p.description}</option>)}</select></label>
      <label>Search<input type="search" value={search} disabled={loading} placeholder="Type a word, e.g. passport" onChange={e => { setSearch(e.target.value); setPage(1); }} /></label>
    </div>
    {activeChips.length > 0 && <div className="requirements-chips" aria-label="Active filters">{activeChips.map(chip => <button key={chip.label} type="button" onClick={chip.clear}>{chip.label} <span aria-hidden="true">&times;</span></button>)}</div>}
    {(error || exportError) && <p className="requirements-error" role="alert">{error || exportError}{error && <button onClick={retry}>Retry</button>}</p>}
    <div className="requirements-toolbar"><p aria-live="polite" aria-atomic="true">{loading ? 'Loading requirements...' : `${groups.length} ${groups.length === 1 ? 'result' : 'results'} found`}</p><button className="requirements-primary" disabled={loading || !groups.length} onClick={() => void exportPdf(groups, true)}><ActionIcon name="download" />Download all as PDF</button></div>
    {loading ? <div className="requirements-empty">Loading requirements...</div> : groups.length ? <div className="requirements-list">{groups.slice((page-1)*pageSize,page*pageSize).map((r, index) => {
      const id = `${r.id}-${index}`, items = splitItems(r.description), isExpanded = expanded.includes(id), visibleItems = isExpanded ? items : items.slice(0, 4);
      return <article className="requirements-card" key={id}><div className="requirements-card-country">{r.countries.map(c => <div className="requirements-country" key={c.id || c.name}>{c.flag_url && /^https?:\/\//i.test(c.flag_url) && <img src={c.flag_url} alt="" />}<strong>{c.name}</strong></div>)}<span className="requirements-procedure">{r.procedure}</span></div><div className="requirements-card-content"><h2>{r.procedure} Requirements</h2><ul className="requirements-items">{visibleItems.map((item, itemIndex) => <li key={itemIndex}>{item}</li>)}</ul>{items.length > 4 && <button className="requirements-expand" aria-expanded={isExpanded} onClick={() => toggleExpanded(id)}>{isExpanded ? 'Show less' : `Show all ${items.length} items`}</button>}</div><div className="requirements-card-actions"><button className="requirements-secondary" aria-label={`Download requirements for ${r.countries.map(c => c.name).join(', ')}`} onClick={() => void exportPdf([r], false)}><ActionIcon name="download" />Download PDF</button></div></article>;
    })}</div> : <div className="requirements-empty"><p>{rows.length ? 'No requirements match your filters.' : 'No requirements are available yet.'}</p>{rows.length > 0 && <button className="requirements-secondary" onClick={clearFilters}>Clear filters</button>}</div>}
    {!loading && groups.length > 0 && <nav className="requirements-pagination" aria-label="Pagination"><button className="requirements-secondary" disabled={page <= 1} onClick={() => setPage(value => Math.max(1, value - 1))}>Previous</button><span>Page {page} of {pageCount}</span><button className="requirements-secondary" disabled={page >= pageCount} onClick={() => setPage(value => Math.min(pageCount, value + 1))}>Next</button></nav>}
  </section>;
}

export default function ManagedPage() { return <ClientManagement manager={<RequirementsPage />}><ClientRequirementsPage /></ClientManagement>; }
