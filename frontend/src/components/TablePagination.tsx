'use client';
import ActionIcon from './ActionIcon';

type Props = {
  page: number;
  pageSize: number;
  total: number;
  onPageChange: (page: number) => void;
  onPageSizeChange: (size: number) => void;
  loading?: boolean;
  allowAll?: boolean;
  pageSizeOptions?: number[];
  /** Numbered pages (1 2 3 … N) with previous/next arrows. Off by default so existing tables keep First/Previous/Next/Last. */
  numbered?: boolean;
};

/** Page numbers to show: always the first and last page, the current page and its neighbours, and an ellipsis for gaps. */
export function pageItems(current: number, pages: number): (number | 'gap')[] {
  if (pages <= 7) return Array.from({ length: pages }, (_, index) => index + 1);
  let start = Math.max(2, Math.min(current - 1, pages - 2));
  let end = Math.min(pages - 1, Math.max(current + 1, 3));
  if (start === 3) start = 2; // a gap would hide only one page
  if (end === pages - 2) end = pages - 1;
  const items: (number | 'gap')[] = [1];
  if (start > 2) items.push('gap');
  for (let value = start; value <= end; value++) items.push(value);
  if (end < pages - 1) items.push('gap');
  items.push(pages);
  return items;
}

export default function TablePagination({ page, pageSize, total, onPageChange, onPageSizeChange, loading = false, allowAll = false, pageSizeOptions = [10, 20, 50, 100], numbered = false }: Props) {
  const resolvedPageSize = pageSize === 0 ? Math.max(total, 1) : pageSize;
  const pages = Math.max(1, Math.ceil(total / resolvedPageSize));
  const current = Math.min(Math.max(1, page), pages);
  const firstRow = total ? (current - 1) * resolvedPageSize + 1 : 0;
  const lastRow = Math.min(current * resolvedPageSize, total);
  const sizeSelect = <select aria-label="Rows per page" value={pageSize} disabled={loading} onChange={event => { onPageSizeChange(Number(event.target.value)); onPageChange(1); }}>
    {pageSizeOptions.map(size => <option key={size} value={size}>{size}</option>)}
    {allowAll && <option value={0}>All</option>}
  </select>;
  if (numbered) return (
    <footer className="aipt-pagination aipt-pagination-numbered">
      <span aria-live="polite">Showing {firstRow.toLocaleString()} to {lastRow.toLocaleString()} of {total.toLocaleString()} entries</span>
      <div className="aipt-pagination-controls">
        <label>Rows per page: {sizeSelect}</label>
        <nav aria-label="Table pagination">
          <button type="button" className="aipt-page-arrow" disabled={loading || current <= 1} onClick={() => onPageChange(current - 1)} aria-label="Previous page"><ActionIcon name="chevron-left" /></button>
          {pageItems(current, pages).map((item, index) => item === 'gap'
            ? <span key={'gap-' + index} className="aipt-page-gap" aria-hidden="true">…</span>
            : <button key={item} type="button" className="aipt-page-number" disabled={loading && item !== current} aria-current={item === current ? 'page' : undefined} aria-label={'Page ' + item} onClick={() => item !== current && onPageChange(item)}>{item.toLocaleString()}</button>)}
          <button type="button" className="aipt-page-arrow" disabled={loading || current >= pages} onClick={() => onPageChange(current + 1)} aria-label="Next page"><ActionIcon name="chevron-right" /></button>
        </nav>
      </div>
    </footer>
  );
  return (
    <footer className="aipt-pagination">
      <span>Showing {firstRow}–{lastRow} of {total}</span>
      <label>Rows per page {sizeSelect}</label>
      <nav aria-label="Table pagination">
        <button type="button" disabled={loading || current <= 1} onClick={() => onPageChange(1)} aria-label="First page">First</button>
        <button type="button" disabled={loading || current <= 1} onClick={() => onPageChange(current - 1)}>Previous</button>
        <span aria-live="polite">Page {current} of {pages}</span>
        <button type="button" disabled={loading || current >= pages} onClick={() => onPageChange(current + 1)}>Next</button>
        <button type="button" disabled={loading || current >= pages} onClick={() => onPageChange(pages)} aria-label="Last page">Last</button>
      </nav>
    </footer>
  );
}
