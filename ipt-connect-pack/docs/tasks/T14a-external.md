# T14a — External Data Integration (Laravel → Supabase Edge Function → Next.js)

## Goal
Fetch ALL data from Laravel's MySQL database (except HR tables) and display it in the Next.js admin dashboard via the existing RSA-SHA256 signed API integration.

## Flow
```
Next.js Frontend → Supabase Edge Function (signs with RSA private key)
  → Laravel API (middleware verifies RSA-SHA256 signature, nonce, timestamp, IP)
  → MySQL DB → JSON response
```

## What was built

### 1. Laravel Controller — `ExternalDataController.php`
- Path: `AIPT-laravel11/app/Http/Controllers/ExternalDataController.php`
- 34 source keys in SOURCES constant (3 removed from frontend, kept in backend)
- Three endpoints:
  - `GET /api/external/data?source=X` — main data endpoint
  - `GET /api/external/sources` — returns dropdown options
  - `GET /api/external/clients` — legacy endpoint (READMES.md format)
- Each source has a private method querying its MySQL table with appropriate JOINs
- Uses `ApiResponseTrait` for standard JSON envelope

### 2. Laravel Routes — `routes/api.php`
```php
Route::middleware(['throttle:60,1', 'api.integration'])->prefix('external')->group(function () {
    Route::get('/data', [ExternalDataController::class, 'index']);
    Route::get('/sources', [ExternalDataController::class, 'sources']);
    Route::get('/clients', [ExternalDataController::class, 'clients']);
});
```

### 3. Supabase Edge Function — `aipt-external-clients/index.ts`
- Path: `supabase/functions/aipt-external-clients/index.ts`
- Reads `?source=` from incoming request URL
- Signs `/api/external/data` path (without query string) for RSA-SHA256 signature
- Builds full URL with `?source=X` appended
- Deployed to project `davupzevvsngppcrynoj`
- Secrets already set: `AIPT_API_KEY`, `AIPT_PRIVATE_KEY_B64`, `AIPT_API_URL`

### 4. Frontend Page — `frontend/app/admin/external-clients/page.tsx`
- 31 dropdown sources (audit_logs, users, system_updates removed per user request)
- Dynamic table columns per source (COLUMNS mapping)
- Search, pagination (25/50/100 per page), skeleton loading, error handling
- Uses `fetchSupabaseFunction('aipt-external-clients?source=X')`
- Inline styles: Times New Roman, #17a2b8 primary color

### 5. Admin Sidebar — `frontend/src/components/AdminSidebar.tsx`
- "External Data" dropdown child under existing menu
- Auto-open logic when current path matches child href

## 31 Frontend Dropdown Sources

| # | Key | Label |
|---|-----|-------|
| 1 | all | All Clients (Consolidated) |
| 2 | trademark_clients | Trademark Clients |
| 3 | litigation_clients | Litigation Clients |
| 4 | patent_clients | Patent Clients |
| 5 | accounting_clients | Accounting Clients |
| 6 | countries | Countries |
| 7 | associates | Associates |
| 8 | applicants | Applicants |
| 9 | client_types | Client Types |
| 10 | departments | Departments |
| 11 | categories | Categories |
| 12 | procedures | Procedures |
| 13 | trademark_classes | Trademark Classes |
| 14 | methodes | Methodes (Statuses) |
| 15 | trade_mark_tickets | Trademark Tickets |
| 16 | trademark_ticket_histories | Trademark Ticket Histories |
| 17 | nice_classifications | NICE Classifications |
| 18 | products_recognisers | Products & Recognisers |
| 19 | patent_tickets | Patent Tickets |
| 20 | patent_ticket_histories | Patent Ticket Histories |
| 21 | patent_ticket_details | Patent Ticket Details |
| 22 | acc_transactions | Accounting Transactions |
| 23 | actions_type_transactions | Transaction Action Types |
| 24 | sec_tickets | Secretary Tickets |
| 25 | other_tickets | Other Tickets |
| 26 | contacts | Contacts |
| 27 | meetings | Meetings |
| 28 | messages | Messages |
| 29 | notifications | Notifications |
| 30 | requirements | Requirements |
| 31 | access_control_ips | Access Control IPs |

## 3 Sources removed from frontend (still in Laravel backend)
- `audit_logs` — Audit Logs
- `users` — Users
- `system_updates` — System Updates

## Deployment status
- **Supabase Edge Function**: Deployed (aipt-external-clients)
- **Frontend build**: Built successfully, ready for Amplify upload
- **Laravel**: ExternalDataController.php + api.php need manual upload to server

## Files changed
| File | Action |
|------|--------|
| `AIPT-laravel11/app/Http/Controllers/ExternalDataController.php` | Created |
| `AIPT-laravel11/routes/api.php` | Modified (added external route group) |
| `supabase/functions/aipt-external-clients/index.ts` | Modified (source param + signing) |
| `frontend/app/admin/external-clients/page.tsx` | Created |
| `frontend/src/components/AdminSidebar.tsx` | Modified (External Data dropdown + auto-open) |
| `frontend/src/components/AdminAppShell.tsx` | Modified (added route to adminRoutes) |

## Known issues
- Laravel files need manual upload to server (no SSH/deploy pipeline available)
- Frontend needs manual Amplify upload or GitHub push to deploy
- `pt_clients` table has no `deleted_at` column — patent clients query intentionally skips that filter
