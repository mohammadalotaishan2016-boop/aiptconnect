# Outside Trademark Case Feature - Production-Ready Redesign

## Overview

This document describes the redesigned feature that allows the Litigation team to create new trademarks directly from case creation, with automatic client syncing and TeamWatch read-only access.

## Business Flow

1. **Litigation team creates a new case**
2. **Option: "Is this an outside trademark case?"**
   - If checked, opens a modal to create a new trademark
3. **Trademark Creation Form:**
   - Option to create new client (synced to both `clients` and `li_clients` tables)
   - Trademark information fields
   - Option to link opponent trademark if applicable
4. **Trademark is created and linked to the case**
5. **TeamWatch has read-only access** to search and view these trademarks

## Architecture

### Components Created

1. **ClientSyncService** (`Modules/Litigation/Services/ClientSyncService.php`)
   - Syncs clients between `clients` and `li_clients` tables
   - Handles creation in both tables if client is new
   - Handles existing client resolution

2. **Modified Case Creation Form** (`Modules/Litigation/Resources/views/cases/add.blade.php`)
   - Added checkbox: "This is an outside trademark case"
   - Added modal for trademark creation
   - JavaScript handlers for form interactions

3. **CasesController::createTrademark()** (`Modules/Litigation/Http/Controllers/CasesController.php`)
   - Handles trademark creation from case flow
   - Client syncing logic
   - Trademark-to-case linking via `li_cases_ids` table
   - Opponent trademark linking

4. **TeamWatch API Routes** (`Modules/Litigation/Routes/api.php`)
   - Read-only search endpoint
   - Get trademark by ID
   - Get trademarks by case

5. **TeamWatchAccess Middleware** (`app/Http/Middleware/TeamWatchAccess.php`)
   - Restricts access to TeamWatch department (ID: 7) or System Admin (ID: 1)

## Database Structure

### Existing Tables Used

- `li_cases` - Litigation cases
- `li_clients` - Litigation clients
- `clients` - Main clients table
- `trade_mark_tickets` - Trademarks
- `li_cases_ids` - Links cases to trademarks (type = 2 for TM)
- `li_opponent_trademarks` - Opponent trademarks
- `li_countries` / `countries` - Countries mapping
- `li_associates` / `associates` - Associates mapping
- `li_methodes` / `methodes` - Status mapping
- `li_procedures` / `procedures` - Procedures mapping

### Client Syncing Logic

When a new client is created from the trademark form:
1. Check if client exists in `clients` table by name
2. Check if client exists in `li_clients` table by name
3. If exists in main table only → create in `li_clients`
4. If exists in li_clients only → create in `clients`
5. If doesn't exist → create in both tables
6. Return both IDs for reference

## Routes

### Web Routes

```php
POST /litigation/cases/create-trademark
```

### API Routes (TeamWatch Read-Only)

```php
GET /api/litigation/teamwatch/trademarks/search?q={search_term}&page={page}&per_page={per_page}
GET /api/litigation/teamwatch/trademarks/{id}
GET /api/litigation/teamwatch/cases/{case_id}/trademarks
```

## Usage

### For Litigation Team

1. Navigate to `/litigation/cases/add`
2. Fill in case information
3. Check "This is an outside trademark case (create new trademark)"
4. Click "Create Trademark" button
5. In the modal:
   - Choose to create new client or select existing
   - Fill in trademark information
   - Upload trademark logo
   - Optionally link opponent trademark
6. Click "Create Trademark & Link to Case"
7. Trademark is created and automatically linked to the case

### For TeamWatch

1. Authenticate via API (using Laravel's auth:api)
2. Access read-only endpoints:
   - Search trademarks: `GET /api/litigation/teamwatch/trademarks/search?q=searchterm`
   - Get trademark details: `GET /api/litigation/teamwatch/trademarks/{id}`
   - Get case trademarks: `GET /api/litigation/teamwatch/cases/{case_id}/trademarks`

## API Response Format

### Search Response
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "aiptref": "TM-001",
      "trademark_name": "Example Trademark",
      "filing_no": "FIL-12345",
      "filing_date": "2024-01-15",
      "class": "25",
      "img_paths": "trademark_1.jpg",
      "client_name": "Example Client",
      "country_name": "United States",
      "case_id": 10,
      "case_title": "Example Case",
      "case_aiptref": "LI-001"
    }
  ],
  "pagination": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 15,
    "total": 75
  }
}
```

### Single Trademark Response
```json
{
  "success": true,
  "data": {
    "id": 1,
    "aiptref": "TM-001",
    "trademark_name": "Example Trademark",
    "client_name": "Example Client",
    "country_name": "United States",
    "case_id": 10,
    "case_title": "Example Case",
    "case_aiptref": "LI-001",
    ...
  }
}
```

## Security

### Access Control

- **Litigation Team**: Full access to create trademarks from cases
- **TeamWatch**: Read-only access via API (department_id = 7 or user_id = 1)
- **System Admin**: Full access (user_id = 1)

### Middleware

- `auth` - Required for web routes
- `auth:api` - Required for API routes
- `teamwatch.access` - Restricts API access to TeamWatch department

## Error Handling

### Client Sync Errors
- If client sync fails, transaction is rolled back
- Error logged with full context
- User receives error message

### Trademark Creation Errors
- Validation errors returned as JSON
- Database errors logged
- Transaction rollback on failure

## Logging

All operations are logged:
- Client sync operations
- Trademark creation
- API access attempts
- Errors with full stack traces

## Testing Checklist

- [ ] Create case with outside trademark option
- [ ] Create new client from trademark form
- [ ] Select existing client from trademark form
- [ ] Create trademark with all fields
- [ ] Create trademark with minimal fields
- [ ] Link opponent trademark
- [ ] Verify client sync in both tables
- [ ] Verify trademark-to-case linking
- [ ] Test TeamWatch API search
- [ ] Test TeamWatch API get by ID
- [ ] Test TeamWatch API get by case
- [ ] Verify TeamWatch access restrictions
- [ ] Test error handling

## Future Enhancements

1. **Bulk trademark creation** from case
2. **Trademark templates** for common scenarios
3. **Automatic country/associate/methode mapping** improvements
4. **Email notifications** when trademark is created
5. **Audit trail** for trademark creation from cases
6. **Export functionality** for TeamWatch

## Notes

- The feature uses existing `li_cases_ids` table to link trademarks to cases
- Client syncing ensures data consistency across modules
- TeamWatch access is read-only to maintain data integrity
- All trademark logos are stored in `public/TradeMarksLogo/` directory
- The system maps between litigation module tables (`li_*`) and main module tables for compatibility

