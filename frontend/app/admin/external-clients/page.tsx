'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import {
  Alert, Box, Button, Chip, IconButton, InputAdornment, LinearProgress, MenuItem, Paper, Skeleton, Stack, Table, TableBody,
  TableCell, TableContainer, TableHead, TablePagination, TableRow, TableSortLabel, TextField, Typography,
} from '@mui/material';
import Link from 'next/link';
import SearchIcon from '@mui/icons-material/Search';
import ClearIcon from '@mui/icons-material/Clear';
import RefreshIcon from '@mui/icons-material/Refresh';
import DataTransfer from '../../../src/components/DataTransfer';
import { toPlainText } from '../../../src/lib/plain-text';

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
  { key: 'portal_clients', label: 'Client Portal Accounts' },
  { key: 'portal_registrations_pending', label: 'Client Portal Accounts – Pending Approval' },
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
  portal_clients: [
    { key: 'id', label: '#' },
    { key: 'company_name', label: 'Company' },
    { key: 'username', label: 'Username' },
    { key: 'email', label: 'Email' },
    { key: 'contact_person', label: 'Contact Person' },
    { key: 'country', label: 'Country' },
    { key: 'status', label: 'Status' },
    { key: 'department', label: 'Department Access' },
    { key: 'last_login_at', label: 'Last Login' },
    { key: 'created_at', label: 'Created' },
  ],
  portal_registrations_pending: [
    { key: 'id', label: '#' },
    { key: 'reference', label: 'Registration No.' },
    { key: 'company_name', label: 'Company' },
    { key: 'contact_person', label: 'Contact Person' },
    { key: 'email', label: 'Email' },
    { key: 'username', label: 'Username' },
    { key: 'phone', label: 'Phone' },
    { key: 'country', label: 'Country' },
    { key: 'city', label: 'City' },
    { key: 'submitted_at', label: 'Registration Date' },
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
    { key: 'approval_status', label: 'Status' },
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

type Row = Record<string, unknown>;
type SortState = { key: string; direction: 'asc' | 'desc' } | null;

const PAGE_SIZES = [25, 50, 100];
const LONG_TEXT_KEYS = new Set(['description', 'discription', 'detail', 'comment', 'body', 'message', 'data', 'billing_address', 'Requirements', 'resone']);

/**
 * The consolidated "all" source comes from /api/external/clients, which returns
 * `departments: [{ department, id }]`. Flatten it into the `department` column so
 * the table, search, sort and export all use the same value.
 */
function normalizeRow(row: Row): Row {
  // Laravel requirements are Word HTML: convert once on load so the table, search, sort and exports use readable text.
  if (typeof row.Requirements === 'string') row = { ...row, Requirements: toPlainText(row.Requirements) };
  if (row.department == null && Array.isArray(row.departments)) {
    const names = row.departments
      .map((item) => (item && typeof item === 'object' && 'department' in item ? String((item as Row).department) : ''))
      .filter(Boolean);
    return { ...row, department: names.join(', ') };
  }
  return row;
}

const EMPTY_ROWS: Row[] = [];

/** `origin: 'aiptconnect'` = rows from AIPTConnect (Supabase) because the connected Laravel does not offer the source. */
type SourceResult = { rows: Row[]; origin: 'laravel' | 'aiptconnect' };

/** Loads one source through the admin API route (server-side signing). */
async function fetchSource(src: string): Promise<SourceResult> {
  const response = await fetch(`/api/admin/external-clients?source=${encodeURIComponent(src)}`, {
    method: 'GET',
    cache: 'no-store',
  });
  const body = await response.json().catch(() => ({}));
  if (!response.ok) throw Error(body.error || 'Unable to load data.');
  const list = body?.data?.data ?? body?.data ?? [];
  return {
    rows: Array.isArray(list) ? list.map(normalizeRow) : [],
    origin: body?.origin === 'aiptconnect' ? 'aiptconnect' : 'laravel',
  };
}

function formatCell(value: unknown, key: string): string {
  if (value === null || value === undefined || value === '') return '—';
  if (key === 'is_duplicate') return value ? 'Yes' : 'No';
  if (typeof value === 'boolean') return value ? 'Yes' : 'No';
  if (typeof value === 'object') return JSON.stringify(value);
  return String(value);
}

function searchableText(row: Row, columns: { key: string }[]): string {
  return columns.map((c) => formatCell(row[c.key], c.key)).join(' ').toLowerCase();
}

const DATE_LIKE = /^\d{4}-\d{2}-\d{2}/;

/** Sorts numbers numerically, dates by time, text naturally; empty values always last. */
function compareValues(a: unknown, b: unknown): number {
  const emptyA = a === null || a === undefined || a === '';
  const emptyB = b === null || b === undefined || b === '';
  if (emptyA || emptyB) return emptyA === emptyB ? 0 : emptyA ? 1 : -1;
  if (typeof a === 'number' && typeof b === 'number') return a - b;
  if (typeof a === 'boolean' || typeof b === 'boolean') return Number(Boolean(a)) - Number(Boolean(b));
  const textA = String(a);
  const textB = String(b);
  if (DATE_LIKE.test(textA) && DATE_LIKE.test(textB)) {
    const diff = Date.parse(textA.replace(' ', 'T')) - Date.parse(textB.replace(' ', 'T'));
    if (!Number.isNaN(diff)) return diff;
  }
  return textA.localeCompare(textB, undefined, { numeric: true, sensitivity: 'base' });
}

function useDebounced<T>(value: T, delayMs: number): T {
  const [debounced, setDebounced] = useState(value);
  useEffect(() => {
    const timer = window.setTimeout(() => setDebounced(value), delayMs);
    return () => window.clearTimeout(timer);
  }, [value, delayMs]);
  return debounced;
}

/* ------------------------------------------------------------------ */
/*  Component                                                          */
/* ------------------------------------------------------------------ */

export default function ExternalDataPage() {
  const [source, setSource] = useState('all');
  const [query, setQuery] = useState('');
  const [sort, setSort] = useState<SortState>(null);
  const [page, setPage] = useState(0);
  const [pageSize, setPageSize] = useState(50);
  const debouncedQuery = useDebounced(query, 250);

  // Cached per source: a source loaded before shows its rows at once while it refetches.
  // Skeletons only appear when nothing is cached (isPending); a failed refetch keeps the cached rows.
  const { data, error: queryError, isPending, isFetching, refetch } = useQuery({
    queryKey: ['external-data', source],
    queryFn: () => fetchSource(source),
    staleTime: 0,
  });
  const rows = data?.rows ?? EMPTY_ROWS;
  const fromAiptConnect = data?.origin === 'aiptconnect';
  const loading = isPending;
  const refreshing = isFetching && !isPending;
  const error = queryError ? queryError.message || 'Unable to load data.' : '';
  const reload = () => void refetch();

  const columns = COLUMNS[source] ?? COLUMNS.all;
  const dataColumns = useMemo(() => columns.filter((c) => c.key !== 'id'), [columns]);
  const sourceLabel = SOURCES.find((s) => s.key === source)?.label ?? source;

  useEffect(() => {
    setPage(0);
    setQuery('');
    setSort(null);
  }, [source]);

  useEffect(() => {
    setPage(0);
  }, [debouncedQuery, pageSize, sort]);

  /** Search + sort applied to ALL rows (export uses the same list). */
  const visible = useMemo(() => {
    const term = debouncedQuery.trim().toLowerCase();
    const filtered = term ? rows.filter((r) => searchableText(r, dataColumns).includes(term)) : rows;
    if (!sort) return filtered;
    const factor = sort.direction === 'asc' ? 1 : -1;
    return [...filtered].sort((a, b) => factor * compareValues(a[sort.key], b[sort.key]));
  }, [rows, debouncedQuery, sort, dataColumns]);

  const maxPage = Math.max(0, Math.ceil(visible.length / pageSize) - 1);
  const safePage = Math.min(page, maxPage);
  const pageItems = visible.slice(safePage * pageSize, safePage * pageSize + pageSize);

  const toggleSort = (key: string) => {
    setSort((current) => {
      if (!current || current.key !== key) return { key, direction: 'asc' };
      if (current.direction === 'asc') return { key, direction: 'desc' };
      return null;
    });
  };

  // Export columns use the visible labels as keys so Excel/PDF headers are readable.
  const exportColumns = useMemo(
    () => [{ key: 'No.', label: 'No.' }, ...dataColumns.map((c) => ({ key: c.label, label: c.label }))],
    [dataColumns],
  );
  const exportRows = useCallback(async () => visible.map((row, index) => {
    const out: Row = { 'No.': index + 1 };
    dataColumns.forEach((c) => { out[c.label] = formatCell(row[c.key], c.key); });
    return out;
  }), [visible, dataColumns]);

  const renderCell = (row: Row, key: string) => {
    const value = row[key];
    if (key === 'is_duplicate') {
      return value ? <Chip label="Duplicate" size="small" color="primary" /> : <Typography component="span" variant="body2">—</Typography>;
    }
    if (key === 'department' && value) {
      return (
        <Stack direction="row" spacing={0.5} useFlexGap sx={{ flexWrap: 'wrap' }}>
          {String(value).split(', ').map((name, index) => (
            <Chip key={`${name}-${index}`} label={name} size="small" color="primary" variant="outlined" />
          ))}
        </Stack>
      );
    }
    const text = formatCell(value, key);
    if (LONG_TEXT_KEYS.has(key)) {
      return (
        <Typography component="span" variant="body2" title={text} sx={{ display: 'block', maxWidth: 360, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
          {text}
        </Typography>
      );
    }
    return text;
  };

  return (
    <Box sx={{ p: { xs: 2, md: 4 } }}>
      {/* Header */}
      <Stack direction={{ xs: 'column', sm: 'row' }} spacing={2} sx={{ mb: 3, justifyContent: 'space-between', alignItems: { xs: 'flex-start', sm: 'center' } }}>
        <Box>
          <Typography variant="h4" component="h1" sx={{ fontWeight: 700 }}>External Data</Typography>
          <Typography variant="body2" sx={{ mt: 0.5 }}>
            Read-only records from the AIP&amp;T Laravel system.
          </Typography>
        </Box>
        <Chip
          color="primary"
          label={loading ? 'Loading…' : `${visible.length.toLocaleString()} record${visible.length === 1 ? '' : 's'}`}
        />
      </Stack>

      <Paper variant="outlined" sx={{ borderRadius: 2, overflow: 'hidden' }}>
        {/* Toolbar */}
        <Stack
          direction={{ xs: 'column', md: 'row' }}
          spacing={2}
          sx={{ p: 2, alignItems: { xs: 'stretch', md: 'center' }, borderBottom: 1, borderColor: 'divider' }}
        >
          <TextField
            select
            size="small"
            label="Data source"
            value={source}
            onChange={(e) => setSource(e.target.value)}
            sx={{ minWidth: { md: 260 } }}
          >
            {SOURCES.map((s) => (
              <MenuItem key={s.key} value={s.key}>{s.label}</MenuItem>
            ))}
          </TextField>
          <TextField
            size="small"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder={`Search ${sourceLabel}…`}
            sx={{ flex: 1, minWidth: { md: 240 } }}
            slotProps={{
              input: {
                startAdornment: <InputAdornment position="start"><SearchIcon fontSize="small" /></InputAdornment>,
                endAdornment: query ? (
                  <InputAdornment position="end">
                    <IconButton size="small" aria-label="Clear search" onClick={() => setQuery('')}><ClearIcon fontSize="small" /></IconButton>
                  </InputAdornment>
                ) : null,
              },
            }}
          />
          <Stack direction="row" spacing={1} sx={{ alignItems: 'center', flexWrap: 'wrap' }}>
            <Button variant="outlined" startIcon={<RefreshIcon />} onClick={reload} disabled={isFetching}>
              Refresh
            </Button>
            <DataTransfer
              title={`External Data - ${sourceLabel}`}
              columns={exportColumns}
              getRows={exportRows}
              disabled={loading || visible.length === 0}
            />
          </Stack>
        </Stack>

        {source === 'portal_registrations_pending' && (
          <Alert severity="info" sx={{ m: 2 }}>
            To approve or reject a registration, open <Link href="/users?tab=pending">Users → Need approval</Link>.
          </Alert>
        )}

        {fromAiptConnect && (
          <Alert severity="info" sx={{ m: 2 }}>
            The connected Laravel system does not share client portal accounts, so this list shows the client accounts
            stored in AIPTConnect. Country and Department Access are not stored there.
          </Alert>
        )}

        {error && (
          <Alert
            severity="error"
            sx={{ m: 2 }}
            action={<Button color="inherit" size="small" onClick={reload} disabled={isFetching}>Retry</Button>}
          >
            {error}
          </Alert>
        )}

        {/* Small refresh indicator: cached rows stay visible while the source reloads. */}
        <Box sx={{ height: 4 }}>
          {refreshing && <LinearProgress aria-label="Refreshing data" sx={{ height: 4 }} />}
        </Box>

        {/* Table */}
        <TableContainer sx={{ maxHeight: { xs: 'none', md: 'calc(100vh - 340px)' }, minHeight: 240 }}>
          <Table stickyHeader size="small" aria-label={`${sourceLabel} table`}>
            <TableHead>
              <TableRow>
                <TableCell sx={{ fontWeight: 700, width: 64 }}>No.</TableCell>
                {dataColumns.map((col) => (
                  <TableCell
                    key={col.key}
                    sortDirection={sort?.key === col.key ? sort.direction : false}
                    sx={{ fontWeight: 700, whiteSpace: 'nowrap' }}
                  >
                    <TableSortLabel
                      active={sort?.key === col.key}
                      direction={sort?.key === col.key ? sort.direction : 'asc'}
                      onClick={() => toggleSort(col.key)}
                    >
                      {col.label}
                    </TableSortLabel>
                  </TableCell>
                ))}
              </TableRow>
            </TableHead>
            <TableBody>
              {loading && Array.from({ length: 8 }).map((_, i) => (
                <TableRow key={`skeleton-${i}`}>
                  {[{ key: 'no' }, ...dataColumns].map((col) => (
                    <TableCell key={col.key}><Skeleton variant="text" /></TableCell>
                  ))}
                </TableRow>
              ))}

              {!loading && pageItems.length === 0 && (
                <TableRow>
                  <TableCell colSpan={dataColumns.length + 1} sx={{ py: 6, textAlign: 'center' }}>
                    <Typography variant="body2">
                      {error
                        ? 'No data to show.'
                        : rows.length
                          ? 'No records match your search.'
                          : `No ${sourceLabel.toLowerCase()} found.`}
                    </Typography>
                  </TableCell>
                </TableRow>
              )}

              {!loading && pageItems.map((row, idx) => (
                <TableRow hover key={`${source}-${String(row.id ?? '')}-${safePage * pageSize + idx}`} sx={{ '&:nth-of-type(even)': { bgcolor: 'action.hover' } }}>
                  <TableCell>{safePage * pageSize + idx + 1}</TableCell>
                  {dataColumns.map((col) => (
                    <TableCell key={col.key} sx={{ verticalAlign: 'top' }}>
                      {renderCell(row, col.key)}
                    </TableCell>
                  ))}
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </TableContainer>

        <TablePagination
          component="div"
          count={visible.length}
          page={safePage}
          onPageChange={(_, next) => setPage(next)}
          rowsPerPage={pageSize}
          onRowsPerPageChange={(e) => setPageSize(Number(e.target.value))}
          rowsPerPageOptions={PAGE_SIZES}
          sx={{ borderTop: 1, borderColor: 'divider' }}
        />
      </Paper>
    </Box>
  );
}
