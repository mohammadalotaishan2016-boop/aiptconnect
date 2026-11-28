# Trademark and Opponent Trademark Relationship

## Overview

When creating a trademark from a litigation case, you can optionally link it to an opponent trademark. This relationship helps track which trademarks are opposing each other.

## Relationship Flow

```
Litigation Case
    ↓
New Trademark (created from case)
    ↓
Opponent Trademark (optional)
    ├─ Option 1: Link Existing Opponent Trademark
    └─ Option 2: Create New Opponent Trademark
```

## Database Relationship

### Tables Involved

1. **`trade_mark_tickets`** - The new trademark created from the case
2. **`li_opponent_trademarks`** - Opponent trademark (can be existing or newly created)
3. **`li_cases`** - The litigation case
4. **`li_cases_ids`** - Links case to trademark (type = 2 for TM)

### Relationship Structure

```
li_opponent_trademarks.related_trademark_id → trade_mark_tickets.id
```

This means:
- An **opponent trademark** can be linked to a **trademark** via `related_trademark_id`
- The opponent trademark knows which trademark it's opposing
- One trademark can have multiple opponent trademarks (though UI shows one at creation)

## How It Works

### Scenario 1: Link Existing Opponent Trademark

1. User creates case
2. Checks "This is an outside trademark case"
3. Opens trademark creation modal
4. Checks "Opponent is also a trademark"
5. Selects "Select Existing" option
6. Chooses an existing opponent trademark from dropdown
7. System links: `li_opponent_trademarks.related_trademark_id = new_trademark_id`

### Scenario 2: Create New Opponent Trademark

1. User creates case
2. Checks "This is an outside trademark case"
3. Opens trademark creation modal
4. Checks "Opponent is also a trademark"
5. Selects "Create New" option
6. Fills in opponent trademark details:
   - Opponent Name (required)
   - Reference
   - Class
   - Filing Number
   - Filing Date
   - Logo (optional)
7. System:
   - Creates new opponent trademark in `li_opponent_trademarks`
   - Sets `related_trademark_id = new_trademark_id`
   - Links opponent trademark to the case (if case exists)

## Implementation Details

### Frontend (Modal)

**Location:** `Modules/Litigation/Resources/views/cases/add.blade.php`

- Lines 1010-1104: Opponent trademark section in modal
- Toggle between "Select Existing" and "Create New"
- Form fields for new opponent trademark creation
- JavaScript validation

### Backend (Controller)

**Location:** `Modules/Litigation/Http/Controllers/CasesController.php`

- Method: `createTrademark()` (lines 352-407)
- Handles both scenarios:
  - Creating new opponent trademark
  - Linking existing opponent trademark
- Logo upload handling
- Database transaction safety

## Data Flow

```
User Action
    ↓
Modal Form Submission (AJAX)
    ↓
CasesController::createTrademark()
    ↓
1. Create/Sync Client
2. Create Trademark (trade_mark_tickets)
3. Link Trademark to Case (li_cases_ids)
4. IF opponent selected:
   a. Create new opponent trademark OR
   b. Link existing opponent trademark
    ↓
Return Success Response
```

## Example Use Case

**Case:** "Trademark Opposition Case - Apple vs Samsung"

1. **Create Case:**
   - AIPTREF: LI-2024-001
   - Title: "Trademark Opposition Case"
   - Department: Litigation

2. **Create Trademark (from case):**
   - Trademark Name: "iPhone Design"
   - AIPTREF: TM-2024-001
   - Client: Apple Inc.

3. **Link Opponent Trademark:**
   - Option: Create New
   - Opponent Name: "Samsung Galaxy Design"
   - Reference: "SAMSUNG-001"
   - This creates a new opponent trademark linked to "iPhone Design"

**Result:**
- Case: `li_cases` (id: 1)
- Trademark: `trade_mark_tickets` (id: 100)
- Opponent Trademark: `li_opponent_trademarks` (id: 50)
- Link: `li_opponent_trademarks.related_trademark_id = 100`
- Case-Trademark Link: `li_cases_ids` (case_id: 1, id_tkt: 100)

## Benefits

1. **Complete Workflow:** Create case, trademark, and opponent in one flow
2. **Data Integrity:** All relationships properly linked
3. **Flexibility:** Can link existing or create new opponent
4. **Traceability:** Clear relationship between trademarks and opponents
5. **Efficiency:** No need to navigate to separate pages

## Access Points

### Create Flow
- URL: `http://127.0.0.1:8000/litigation/cases/add`
- Check "This is an outside trademark case"
- Click "Create Trademark" button
- In modal: Check "Opponent is also a trademark"

### View Relationships
- Opponent Trademark Edit: Shows related trademark
- Trademark View: Can see linked opponent trademarks
- Case View: Shows all related trademarks

## Notes

- Opponent trademark is optional
- Can only link one opponent trademark during creation (can add more later via opponent trademark edit page)
- New opponent trademark is automatically linked to the case if case exists
- Logo upload for opponent trademark is optional
- All operations are transaction-safe with rollback on errors

