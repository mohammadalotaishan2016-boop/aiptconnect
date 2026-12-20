'use client';
import { useMemo, useState } from 'react';
import { useClientReferenceData } from './ClientReference';
import TablePagination from './TablePagination';

type Trademark = {
  id: string; reference: string | null; name: string; class: string | null;
  filing_no: string | null; filing_date: string | null; renewal_date: string | null;
};
type TrademarksResponse = { data: Trademark[]; available?: boolean };

const formatDate = (value: string | null) => {
  const time = value ? new Date(value.replace(' ', 'T')).getTime() : NaN;
  return Number.isNaN(time) ? 'Not set' : new Date(time).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};

/**
 * The client's own trademark tickets from the AIP&T portal (Laravel, GET /api/client/trademarks). Display only:
 * no add, edit or delete. Uses the Projects page table styles (rendered inside .client-projects-page).
 */
export default function ClientLaravelTrademarks() {
  const { data, loading, error, retry } = useClientReferenceData<TrademarksResponse>('/api/client/trademarks');
  const [page, setPage] = useState(1), [pageSize, setPageSize] = useState(10);
  const rows = useMemo(() => data?.data ?? [], [data]);
  if (data && data.available === false) return null;
  const pageRows = rows.slice((page - 1) * pageSize, page * pageSize);

  return <section className='client-project-card client-laravel-trademarks' aria-labelledby='client-trademarks-title'>
    <header><div><h2 id='client-trademarks-title'>Trademark tickets</h2></div><span>{loading ? '…' : `${rows.length} ${rows.length === 1 ? 'trademark' : 'trademarks'}`}</span></header>
    {error ? <p className='client-error' role='alert'>{error} <button type='button' className='timeline-toggle' onClick={retry}>Retry</button></p>
      : <div className='client-project-table-wrap'><table className='client-project-table'>
        <thead><tr><th>Trademark</th><th>AIP&amp;T reference</th><th>Class</th><th>Filing no.</th><th>Filing date</th><th>Renewal date</th></tr></thead>
        <tbody>{loading
          ? [0, 1, 2].map(index => <tr key={index} aria-hidden='true'><td colSpan={6} className='client-project-state'>&nbsp;</td></tr>)
          : pageRows.length ? pageRows.map(row => <tr key={row.id}>
            <td><strong>{row.name}</strong></td>
            <td>{row.reference || 'Not set'}</td>
            <td>{row.class || 'Not set'}</td>
            <td>{row.filing_no || 'Not set'}</td>
            <td>{formatDate(row.filing_date)}</td>
            <td>{formatDate(row.renewal_date)}</td>
          </tr>)
          : <tr><td colSpan={6} className='client-project-state'>No trademark tickets are linked to your account yet.</td></tr>}
        </tbody>
      </table></div>}
    {rows.length > 10 && <TablePagination page={page} pageSize={pageSize} total={rows.length} onPageChange={setPage} onPageSizeChange={setPageSize} />}
  </section>;
}
