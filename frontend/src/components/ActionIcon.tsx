import type { ReactNode } from 'react';

export type ActionName = 'add' | 'edit' | 'update' | 'delete' | 'view' | 'hide' | 'show' | 'pdf' | 'import' | 'export' | 'cancel' | 'download' | 'print' | 'refresh' | 'approve' | 'more' | 'search' | 'users' | 'filter' | 'chevron-left' | 'chevron-right' | 'chevron-down' | 'grid' | 'trademark' | 'patent' | 'design' | 'copyright' | 'image' | 'excel' | 'word' | 'timeline';

const paths: Record<ActionName, ReactNode> = {
  add: <path d="M12 5v14M5 12h14" />,
  edit: <><path d="m16 3 5 5-12 12-6 1 1-6Z" /><path d="m14 5 5 5" /></>,
  update: <><path d="M20 7v14H3V3h13l5 5" /><path d="M7 3v6h9V3M7 21v-8h10v8" /></>,
  delete: <><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7" /></>,
  view: <><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7S2 12 2 12Z" /><circle cx="12" cy="12" r="3" /></>,
  hide: <><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8" /><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c7 0 10 7 10 7a15.8 15.8 0 0 1-3 4.1M6.2 6.2C3.5 8 2 12 2 12s3 7 10 7a10 10 0 0 0 4-.8" /></>,
  show: <><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7S2 12 2 12Z" /><path d="M12 9v6M9 12h6" /></>,
  pdf: <><path d="M14 2H5v20h14V7l-5-5Z M14 2v6h5M8 12h8M8 16h5" /></>,
  import: <><path d="M12 3v12m-5-5 5 5 5-5M4 15v6h16v-6" /></>,
  export: <><path d="M12 15V3m-5 5 5-5 5 5M4 15v6h16v-6" /></>,
  download: <><path d="M12 3v12m-5-5 5 5 5-5M4 18v3h16v-3" /></>,
  cancel: <path d="m6 6 12 12M6 18 18 6" />,
  print: <><path d="M7 8V3h10v5M7 17H3V8h18v9h-4M7 14h10v7H7Z" /><path d="M17 11h1" /></>,
  refresh: <><path d="M20 7a9 9 0 1 0 1 9M20 3v5h-5" /></>,
  approve: <path d="m4 12 5 5L20 6" />,
  more: <><circle cx="12" cy="5" r="1" /><circle cx="12" cy="12" r="1" /><circle cx="12" cy="19" r="1" /></>,
  search: <><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></>,
  users: <><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="10" cy="7" r="4" /><path d="M20 8v6m-3-3h6" /></>,
  filter: <path d="M3 4h18l-7 8.5V19l-4 2v-8.5Z" />,
  'chevron-left': <path d="m15 5-7 7 7 7" />,
  'chevron-right': <path d="m9 5 7 7-7 7" />,
  'chevron-down': <path d="m5 9 7 7 7-7" />,
  grid: <><rect x="3" y="3" width="7" height="7" rx="1" /><rect x="14" y="3" width="7" height="7" rx="1" /><rect x="3" y="14" width="7" height="7" rx="1" /><rect x="14" y="14" width="7" height="7" rx="1" /></>,
  trademark: <><circle cx="12" cy="12" r="9" /><path d="M7 9h5M9.5 9v6M13.5 15V9l2 3 2-3v6" /></>,
  patent: <><path d="M14 2H5v20h14V7l-5-5Z" /><path d="M14 2v5h5M8 12h8M8 16h8M8 8h3" /></>,
  design: <><path d="M12 3a9 9 0 1 0 0 18c1.1 0 1.6-.8 1.6-1.6 0-1.2-1-1.4-1-2.4 0-.9.7-1.5 1.6-1.5H17a4 4 0 0 0 4-4c0-4.7-4-8.5-9-8.5Z" /><circle cx="7.5" cy="11" r="1" /><circle cx="10" cy="7" r="1" /><circle cx="15" cy="7.5" r="1" /></>,
  copyright: <><circle cx="12" cy="12" r="9" /><path d="M15 9.5a3.5 3.5 0 1 0 0 5" /></>,
  image: <><rect x="3" y="4" width="18" height="16" rx="2" /><circle cx="9" cy="10" r="2" /><path d="m21 16-5-5-9 9" /></>,
  excel: <><path d="M14 2H5v20h14V7l-5-5Z" /><path d="M14 2v5h5M8 11l5 6M13 11l-5 6" /></>,
  word: <><path d="M14 2H5v20h14V7l-5-5Z" /><path d="M14 2v5h5M7 11l1.5 6 2-4.5 2 4.5L14 11" /></>,
  timeline: <><path d="M12 3v18" /><circle cx="12" cy="6" r="2" /><circle cx="12" cy="18" r="2" /><path d="M14 12h6M4 12h6" /><circle cx="12" cy="12" r="2" /></>,
};

export default function ActionIcon({ name }: { name: ActionName }) {
  return <svg className="aipt-action-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" focusable="false">{paths[name]}</svg>;
}
