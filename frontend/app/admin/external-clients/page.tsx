'use client';

import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

/* ------------------------------------------------------------------ */
/*  Types                                                              */
/* ------------------------------------------------------------------ */

type SourceOption = {
  key: string;
  label: string;
};

const SOURCES: SourceOption[] = [
  // Clients
  { key: 'all', label: 'All Clients (Consolidated)' },
  { key: 'trademark_clients', label: 'Trademark Clients' },
  { key: 'litigation_clients', label: 'Litigation Clients' },
  { key: 'patent_clients', label: 'Patent Clients' },
  { key: 'accounting_clients', label: 'Accounting Clients' },
  // Core Reference
  { key: 'countries', label: 'Countries' },
  { key: 'associates', label: 'Associates' },
  { key: 'applicants', label: 'Applicants' },
  { key: 'client_types', label: 'Client Types' },
  { key: 'departments', label: 'Departments' },
  { key: 'categories', label: 'Categories' },
  // Trademark
  { key: 'procedures', label: 'Procedures' },
  { key: 'trademark_classes', label: 'Trademark Classes' },
  { key: 'methodes', label: 'Methodes (Statuses)' },
  { key: 'trade_mark_tickets', label: 'Trademark Tickets' },
  { key: 'trademark_ticket_histories', label: 'Trademark Ticket Histories' },
  { key: 'nice_classifications', label: 'NICE Classifications' },
  { key: 'products_recognisers', label: 'Products & Recognisers' },
  // Patent
  { key: 'patent_tickets', label: 'Patent Tickets' },
  { key: 'patent_ticket_histories', label: 'Patent Ticket Histories' },
  { key: 'patent_ticket_details', label: 'Patent Ticket Details' },
  // Accounting / Transactions
  { key: 'acc_transactions', label: 'Accounting Transactions' },
  { key: 'actions_type_transactions', label: 'Transaction Action Types' },
  // Secretary
  { key: 'sec_tickets', label: 'Secretary Tickets' },
  // Other
  { key: 'other_tickets', label: 'Other Tickets' },
  { key: 'contacts', label: 'Contacts' },
  { key: 'meetings', label: 'Meetings' },
  { key: 'messages', label: 'Messages' },
  { key: 'notifications', label: 'Notifications' },
  { key: 'requirements', label: 'Requirements' },
  { key: 'access_control_ips', label: 'Access Control IPs' },
];

/** Column definitions per source so the table adapts dynamically. */
const COLUMNS: Record<string, { key: string; label: string }[]> = {
  all: [
    { key: 'id', label: '#' },
    { key: 'client_name', label: 'Client Name' },
    { key: 'department', label: 'Department' },
    { key: 'is_duplicate', label: 'Duplicate' },
  ],
  trademark_clients: [
    { key: 'id', label: '#' },
    { key: 'client_name', label: 'Client Name' },
    { key: 'country', label: 'Country' },
    { key: 'type', label: 'Type' },
    { key: 'code', label: 'Code' },
    { key: 'created_at', label: 'Created' },
  ],
  litigation_clients: [
    { key: 'id', label: '#' },
    { key: 'client_name', label: 'Client Name' },
    { key: 'email', label: 'Email' },
    { key: 'country', label: 'Country' },
    { key: 'type', label: 'Type' },
    { key: 'created_at', label: 'Created' },
  ],
  patent_clients: [
    { key: 'id', label: '#' },
    { key: 'client_name', label: 'Client Name' },
    { key: 'email', label: 'Email' },
    { key: 'country', label: 'Country' },
    { key: 'type', label: 'Type' },
    { key: 'created_at', label: 'Created' },
  ],
  accounting_clients: [
    { key: 'id', label: '#' },
    { key: 'reference', label: 'Reference' },
    { key: 'name', label: 'Name' },
    { key: 'email', label: 'Email' },
    { key: 'phone', label: 'Phone' },
    { key: 'billing_address', label: 'Billing Address' },
    { key: 'client_type', label: 'Client Type' },
    { key: 'country', label: 'Country' },
    { key: 'created_at', label: 'Created' },
  ],
  countries: [
    { key: 'id', label: '#' },
    { key: 'country_name', label: 'Country Name' },
    { key: 'code', label: 'Code' },
    { key: 'languages', label: 'Languages' },
  ],
  associates: [
    { key: 'id', label: '#' },
    { key: 'associate_name', label: 'Associate Name' },
    { key: 'country', label: 'Country' },
    { key: 'code', label: 'Code' },
    { key: 'created_at', label: 'Created' },
  ],
  applicants: [
    { key: 'id', label: '#' },
    { key: 'name', label: 'Name' },
    { key: 'name_en', label: 'Name (EN)' },
    { key: 'name_ar', label: 'Name (AR)' },
    { key: 'country', label: 'Country' },
    { key: 'code', label: 'Code' },
    { key: 'created_at', label: 'Created' },
  ],
  client_types: [
    { key: 'id', label: '#' },
    { key: 'type_client_name', label: 'Type Name' },
    { key: 'created_at', label: 'Created' },
  ],
  departments: [
    { key: 'id', label: '#' },
    { key: 'department_name', label: 'Department Name' },
    { key: 'created_at', label: 'Created' },
  ],
  procedures: [
    { key: 'id', label: '#' },
    { key: 'procedure_name', label: 'Procedure Name' },
    { key: 'methode', label: 'Methode' },
    { key: 'created_at', label: 'Created' },
  ],
  trademark_classes: [
    { key: 'id', label: '#' },
    { key: 'trademark_class_name', label: 'Class Name' },
    { key: 'code', label: 'Code' },
    { key: 'created_at', label: 'Created' },
  ],
  methodes: [
    { key: 'id', label: '#' },
    { key: 'methode_name', label: 'Methode Name' },
    { key: 'color', label: 'Color' },
    { key: 'created_at', label: 'Created' },
  ],
  categories: [
    { key: 'id', label: '#' },
    { key: 'category_name', label: 'Category Name' },
    { key: 'created_at', label: 'Created' },
  ],
  trade_mark_tickets: [
    { key: 'id', label: '#' },
    { key: 'aiptref', label: 'AIPT Ref' },
    { key: 'clientref', label: 'Client Ref' },
    { key: 'trademark_name', label: 'Trademark' },
    { key: 'client', label: 'Client' },
    { key: 'country', label: 'Country' },
    { key: 'procedure', label: 'Procedure' },
    { key: 'methode', label: 'Methode' },
    { key: 'filing_date', label: 'Filing Date' },
    { key: 'filing_no', label: 'Filing No' },
    { key: 'register_no', label: 'Register No' },
    { key: 'class', label: 'Class' },
    { key: 'created_at', label: 'Created' },
  ],
  trademark_ticket_histories: [
    { key: 'id', label: '#' },
    { key: 'type', label: 'Type' },
    { key: 'comment', label: 'Comment' },
    { key: 'status', label: 'Status' },
    { key: 'related_TKT', label: 'Related Ticket' },
    { key: 'added_by', label: 'Added By' },
    { key: 'created_at', label: 'Created' },
  ],
  nice_classifications: [
    { key: 'id', label: '#' },
    { key: 'class_number', label: 'Class Number' },
    { key: 'language', label: 'Language' },
    { key: 'title', label: 'Title' },
    { key: 'description', label: 'Description' },
    { key: 'country', label: 'Country' },
    { key: 'is_active', label: 'Active' },
    { key: 'created_at', label: 'Created' },
  ],
  products_recognisers: [
    { key: 'id', label: '#' },
    { key: 'country', label: 'Country' },
    { key: 'class', label: 'Class' },
    { key: 'en_name', label: 'Name (EN)' },
    { key: 'ar_name', label: 'Name (AR)' },
    { key: 'created_at', label: 'Created' },
  ],
  patent_tickets: [
    { key: 'id', label: '#' },
    { key: 'aiptref', label: 'AIPT Ref' },
    { key: 'clientref', label: 'Client Ref' },
    { key: 'title', label: 'Title' },
    { key: 'client', label: 'Client' },
    { key: 'country', label: 'Country' },
    { key: 'filingno', label: 'Filing No' },
    { key: 'filingdate', label: 'Filing Date' },
    { key: 'pct_no', label: 'PCT No' },
    { key: 'pct_date', label: 'PCT Date' },
    { key: 'annuity', label: 'Annuity' },
    { key: 'created_at', label: 'Created' },
  ],
  patent_ticket_histories: [
    { key: 'id', label: '#' },
    { key: 'comment', label: 'Comment' },
    { key: 'status', label: 'Status' },
    { key: 'related_TKT', label: 'Related Ticket' },
    { key: 'added_by', label: 'Added By' },
    { key: 'created_at', label: 'Created' },
  ],
  patent_ticket_details: [
    { key: 'id', label: '#' },
    { key: 'patent_tickets_id', label: 'Patent Ticket ID' },
    { key: 'type', label: 'Type' },
    { key: 'detail', label: 'Detail' },
    { key: 'added_by', label: 'Added By' },
    { key: 'created_at', label: 'Created' },
  ],
  acc_transactions: [
    { key: 'id', label: '#' },
    { key: 'aiptref', label: 'AIPT Ref' },
    { key: 'clientref', label: 'Client Ref' },
    { key: 'status', label: 'Status' },
    { key: 'type', label: 'Type' },
    { key: 'procedure', label: 'Procedure' },
    { key: 'country', label: 'Country' },
    { key: 'value', label: 'Value' },
    { key: 'currency', label: 'Currency' },
    { key: 'value_usd', label: 'Value (USD)' },
    { key: 'description', label: 'Description' },
    { key: 'deadline', label: 'Deadline' },
    { key: 'InvoiceNo', label: 'Invoice No' },
    { key: 'bill_status', label: 'Bill Status' },
    { key: 'created_at', label: 'Created' },
  ],
  actions_type_transactions: [
    { key: 'id', label: '#' },
    { key: 'name', label: 'Name' },
    { key: 'department', label: 'Department' },
    { key: 'role_ranks', label: 'Role Ranks' },
    { key: 'created_at', label: 'Created' },
  ],
  sec_tickets: [
    { key: 'id', label: '#' },
    { key: 'ticket_number', label: 'Ticket No' },
    { key: 'title', label: 'Title' },
    { key: 'description', label: 'Description' },
    { key: 'priority', label: 'Priority' },
    { key: 'status', label: 'Status' },
    { key: 'category', label: 'Category' },
    { key: 'due_date', label: 'Due Date' },
    { key: 'resolved_at', label: 'Resolved At' },
    { key: 'created_at', label: 'Created' },
  ],
  other_tickets: [
    { key: 'id', label: '#' },
    { key: 'type', label: 'Type' },
    { key: 'title', label: 'Title' },
    { key: 'discription', label: 'Description' },
    { key: 'resone', label: 'Reason' },
    { key: 'assigned_to', label: 'Assigned To' },
    { key: 'created_at', label: 'Created' },
  ],
  contacts: [
    { key: 'id', label: '#' },
    { key: 'username', label: 'Username' },
    { key: 'type', label: 'Type' },
    { key: 'title', label: 'Title' },
    { key: 'body', label: 'Body' },
    { key: 'resone', label: 'Reason' },
    { key: 'created_at', label: 'Created' },
  ],
  meetings: [
    { key: 'id', label: '#' },
    { key: 'title', label: 'Title' },
    { key: 'discription', label: 'Description' },
    { key: 'from', label: 'From' },
    { key: 'to', label: 'To' },
    { key: 'invited', label: 'Invited' },
    { key: 'created_at', label: 'Created' },
  ],
  messages: [
    { key: 'id', label: '#' },
    { key: 'title', label: 'Title' },
    { key: 'message', label: 'Message' },
    { key: 'date', label: 'Date' },
    { key: 'department', label: 'Department' },
    { key: 'created_at', label: 'Created' },
  ],
  notifications: [
    { key: 'id', label: '#' },
    { key: 'type', label: 'Type' },
    { key: 'data', label: 'Message' },
    { key: 'read_at', label: 'Read At' },
    { key: 'created_at', label: 'Created' },
  ],
  requirements: [
    { key: 'id', label: '#' },
    { key: 'Requirements', label: 'Requirement' },
    { key: 'country', label: 'Country' },
    { key: 'procedure', label: 'Procedure' },
    { key: 'created_at', label: 'Created' },
  ],
  access_control_ips: [
    { key: 'id', label: '#' },
    { key: 'ip_rule', label: 'IP Rule' },
    { key: 'created_by', label: 'Created By' },
    { key: 'created_at', label: 'Created' },
  ],
};

/* ------------------------------------------------------------------ */
/*  Helpers                                                            */
/* ------------------------------------------------------------------ */

/** Returns the first text-like field in a row for search purposes. */
function searchableText(row: Record<string, unknown>): string {
  const vals = Object.values(row).filter((v) => typeof v === 'string');
  return vals.join(' ').toLowerCase();
}

function formatCell(value: unknown, key: string): string {
  if (value === null || value === undefined) return '—';
  if (key === 'is_duplicate') return value ? 'Yes' : '—';
  if (typeof value === 'boolean') return value ? 'Yes' : 'No';
  return String(value);
}

/* ------------------------------------------------------------------ */
/*  Component                                                          */
/* ------------------------------------------------------------------ */

export default function ExternalDataPage() {
  const [source, setSource] = useState('all');
  const [rows, setRows] = useState<Record<string, unknown>[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [query, setQuery] = useState('');
  const [page, setPage] = useState(1);
  const [pageSize, setPageSize] = useState(50);
  const requestId = useRef(0);

  const columns = COLUMNS[source] ?? COLUMNS.all;

  const load = useCallback(async (src: string) => {
    const currentRequestId = ++requestId.current;
    setLoading(true);
    setError('');
    setRows([]);
    try {
      const response = await fetch(`/api/admin/external-clients?source=${encodeURIComponent(src)}`, {
        method: 'GET',
        cache: 'no-store',
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok) {
        const reason = body.upstream_message ? ` (${body.upstream_message})` : '';
        throw Error((body.error || 'Unable to load data.') + reason);
      }
      const list = body?.data?.data ?? body?.data ?? [];
      if (currentRequestId === requestId.current) {
        setRows(Array.isArray(list) ? list : []);
      }
    } catch (cause) {
      if (currentRequestId === requestId.current) {
        setError(cause instanceof Error ? cause.message : 'Unable to load data.');
      }
    } finally {
      if (currentRequestId === requestId.current) setLoading(false);
    }
  }, []);

  useEffect(() => {
    setPage(1);
    setQuery('');
    void load(source);
  }, [source, load]);

  const visible = useMemo(() => {
    const term = query.trim().toLowerCase();
    if (!term) return rows;
    return rows.filter((r) => searchableText(r).includes(term));
  }, [rows, query]);

  const totalPages = Math.max(1, Math.ceil(visible.length / pageSize));
  const safePage = Math.min(page, totalPages);
  const pageItems = visible.slice((safePage - 1) * pageSize, safePage * pageSize);

  useEffect(() => {
    setPage(1);
  }, [query, pageSize]);

  const sourceLabel = SOURCES.find((s) => s.key === source)?.label ?? source;

  return (
    <div style={{ padding: '24px 32px', fontFamily: 'Times New Roman, serif' }}>
      {/* Header */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 20, flexWrap: 'wrap', gap: 12 }}>
        <h1 style={{ margin: 0, fontSize: '1.6rem', color: '#000' }}>External Data</h1>
        <button
          type="button"
          onClick={() => void load(source)}
          disabled={loading}
          style={{ padding: '8px 20px', background: '#17a2b8', color: '#fff', border: 'none', borderRadius: 6, cursor: 'pointer', fontFamily: 'Times New Roman, serif', fontSize: '0.9rem' }}
        >
          {loading ? 'Loading…' : 'Refresh'}
        </button>
      </div>

      {error && (
        <div style={{ padding: '12px 16px', background: '#fce4ec', color: '#b71c1c', borderRadius: 6, marginBottom: 16 }}>
          {error}
        </div>
      )}

      {/* Toolbar: dropdown + search */}
      <div style={{ display: 'flex', gap: 12, flexWrap: 'wrap', marginBottom: 16, alignItems: 'center' }}>
        <select
          value={source}
          onChange={(e) => setSource(e.target.value)}
          style={{ padding: '8px 12px', border: '2px solid #17a2b8', borderRadius: 6, fontFamily: 'Times New Roman, serif', fontSize: '0.95rem', fontWeight: 600, minWidth: 240, background: '#f0fbfc' }}
        >
          {SOURCES.map((s) => (
            <option key={s.key} value={s.key}>{s.label}</option>
          ))}
        </select>
        <input
          value={query}
          onChange={(e) => setQuery(e.target.value)}
          placeholder={`Search ${sourceLabel}…`}
          style={{ padding: '8px 12px', border: '1px solid #ccc', borderRadius: 6, fontFamily: 'Times New Roman, serif', fontSize: '0.9rem', minWidth: 220 }}
        />
        <span style={{ marginLeft: 'auto', fontSize: '0.85rem', color: '#555' }}>
          {visible.length} record{visible.length !== 1 ? 's' : ''}
        </span>
      </div>

      {/* Table */}
      {loading && !rows.length ? (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
          {Array.from({ length: 8 }).map((_, i) => (
            <div key={i} style={{ height: 40, background: '#f0f0f0', borderRadius: 4, animation: 'pulse 1.5s infinite' }} />
          ))}
          <style>{`@keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }`}</style>
        </div>
      ) : (
        <div style={{ overflowX: 'auto' }}>
          <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '0.9rem' }}>
            <thead>
              <tr style={{ borderBottom: '2px solid #17a2b8', textAlign: 'left' }}>
                <th style={{ padding: '10px 12px', fontWeight: 700, color: '#000' }}>#</th>
                {columns.filter((c) => c.key !== 'id').map((col) => (
                  <th key={col.key} style={{ padding: '10px 12px', fontWeight: 700, color: '#000' }}>
                    {col.label}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {pageItems.length === 0 && (
                <tr>
                  <td colSpan={columns.length} style={{ padding: 24, textAlign: 'center', color: '#888' }}>
                    {rows.length ? 'No records match your search.' : `No ${sourceLabel.toLowerCase()} found.`}
                  </td>
                </tr>
              )}
              {pageItems.map((row, idx) => (
                <tr key={`${source}-${row.id ?? idx}`} style={{ borderBottom: '1px solid #e0e0e0' }}>
                  <td style={{ padding: '10px 12px', color: '#888' }}>{(safePage - 1) * pageSize + idx + 1}</td>
                  {columns.filter((c) => c.key !== 'id').map((col) => (
                    <td key={col.key} style={{ padding: '10px 12px' }}>
                      {col.key === 'is_duplicate' && row[col.key] ? (
                        <span style={{ display: 'inline-block', padding: '2px 10px', borderRadius: 12, background: '#fff3e0', color: '#e65100', fontSize: '0.8rem', fontWeight: 600 }}>
                          Duplicate
                        </span>
                      ) : col.key === 'department' ? (
                        <span style={{ display: 'inline-block', padding: '2px 10px', borderRadius: 12, background: '#e0f7fa', color: '#00695c', fontSize: '0.8rem', fontWeight: 500 }}>
                          {col.key === 'department' && !row.department && Array.isArray(row.departments)
                            ? row.departments.map((item) => item && typeof item === 'object' && 'department' in item ? String(item.department) : '').filter(Boolean).join(', ')
                            : formatCell(row[col.key], col.key)}
                        </span>
                      ) : (
                        formatCell(row[col.key], col.key)
                      )}
                    </td>
                  ))}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {/* Pagination */}
      {totalPages > 1 && (
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginTop: 16, fontSize: '0.85rem' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <span>Rows per page:</span>
            <select
              value={pageSize}
              onChange={(e) => setPageSize(Number(e.target.value))}
              style={{ padding: '4px 8px', border: '1px solid #ccc', borderRadius: 4, fontFamily: 'Times New Roman, serif' }}
            >
              {[25, 50, 100].map((n) => (
                <option key={n} value={n}>{n}</option>
              ))}
            </select>
          </div>
          <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <button type="button" disabled={safePage <= 1} onClick={() => setPage(safePage - 1)} style={{ padding: '4px 12px', border: '1px solid #ccc', borderRadius: 4, cursor: 'pointer', background: '#fff', fontFamily: 'Times New Roman, serif' }}>Prev</button>
            <span>Page {safePage} of {totalPages}</span>
            <button type="button" disabled={safePage >= totalPages} onClick={() => setPage(safePage + 1)} style={{ padding: '4px 12px', border: '1px solid #ccc', borderRadius: 4, cursor: 'pointer', background: '#fff', fontFamily: 'Times New Roman, serif' }}>Next</button>
          </div>
        </div>
      )}
    </div>
  );
}
