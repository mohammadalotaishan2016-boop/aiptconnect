# 🚀 Patent Module - Quick Reference Guide

## 📌 **Quick Access**

### **URLs**
```
Dashboard:         /patents
Applications:      /patents/applications
Designs:           /patents/design
Transactions:      /patents/transactions/patent/{id}
Annual Fees:       /patents/annual-fees
Reports:           /patents/reports
Search:            /patents/search
Teams:             /patents/teams
Deadlines:         /patents/deadlines
```

### **Key Files**
```
Routes:            Modules/Patent/Routes/web.php
Controllers:       Modules/Patent/Http/Controllers/
Models:            Modules/Patent/Entities/
Views:             Modules/Patent/Resources/views/
Migrations:        Modules/Patent/Database/Migrations/
Services:          Modules/Patent/Services/
```

---

## 🗄️ **Database Quick Reference**

### **Main Tables**
```sql
pt_patent_tkts           -- Patent applications
pt_design_tkts           -- Design applications
pt_copyright_tkts        -- Copyright registrations
pt_utility_model_tkts    -- Utility models

pt_country_details_tkts  -- Country-specific filing info
pt_transactions          -- Financial transactions
pt_annual_fee_deadlines  -- Annual fee deadlines
pt_application_changes   -- Change tracking
pt_histories             -- Notes & files
```

### **Master Data**
```sql
pt_clients              -- Clients
pt_applicants           -- Applicants/Inventors
pt_associates           -- Foreign associates
pt_countries            -- Countries
pt_service_types        -- Service categories
pt_procedures           -- Procedure types
pt_methodes             -- Application methods
pt_requirments          -- Requirements
```

### **Relationship Tables**
```sql
pt_clients_fks          -- Client-Application links
pt_applicants_fks       -- Applicant-Application links
pt_country_fks          -- Country-Application links
pt_associates_fks       -- Associate-Application links
pt_service_types_fks    -- Service-Application links
pt_assigneds_fks        -- User-Application assignments
```

### **Teams & Deadlines**
```sql
pt_teams                -- Team definitions
pt_team_users           -- Team memberships
pt_team_filters         -- Team access filters
pt_method_deadline_fks  -- Deadline tracking
pt_country_deadlines    -- Deadline rules
```

---

## 🎮 **Common Tasks**

### **1. Create New Patent Application**

**Controller:** `ApplicationController@store`

```php
// Data structure
$data = [
    'application_status' => 'Active',
    'service_type_id' => 1,
    'client_ref' => 'CLIENT-123',
    'aipt_ref' => 'AIPT-2025-001',  // Auto-generated
    'application_title' => 'My Patent',
    'pct_no' => 'PCT/US2025/001',
    'pct_date' => '2025-01-01',
    'associate_id' => 1,
    'procedure_id' => 1,
    'methode_id' => 1,
    'added_by' => auth()->id(),
    
    // Relationships (many-to-many)
    'clients' => [1, 2, 3],
    'applicants' => [1, 2],
    'countries' => [1, 2, 3],
    'services' => [1],
    'assigned_users' => [1, 2],
];
```

### **2. Add Transaction**

**Controller:** `PatentTransactionController@store`

```php
$transaction = [
    'patent_id' => 1,
    'transaction_type_id' => 1,  // Filing, Maintenance, Legal, etc.
    'target_type' => 'clients',  // or 'associates'
    'target_id' => 1,
    'country' => 'US',
    'amount' => 5000.00,
    'currency' => 'USD',
    'exchange_rate' => 1.0000,
    'amount_usd' => 5000.00,     // Auto-calculated
    'transaction_date' => now(),
    'deadline' => now()->addDays(30),
    'description' => 'Filing fee',
    'payment_method' => 'Bank Transfer',
    'status' => 'pending',        // pending/approved/rejected/paid
    'bill_status' => 'not_billed', // not_billed/billed/paid
    'created_by' => auth()->id(),
];

// Reference number auto-generated: PT-TXN-000001
```

### **3. Generate Annual Fee Deadlines**

**Controller:** `AnnualFeeController@generateAll`

```php
// Automatically generates deadlines for all patents based on:
// - Filing date
// - Country-specific rules (pt_annual_fee_rules)
// - Year range (3rd, 4th, 5th... year)

// Creates pt_annual_fee_deadlines records with:
// - due_date
// - base_amount
// - late_fees (if overdue)
// - priority (critical/high/medium/low)
```

### **4. Track Application Changes**

**Service:** `ApplicationChangeService`

```php
use Modules\Patent\Services\ApplicationChangeService;

$changeService = app(ApplicationChangeService::class);

// Automatically tracks changes when updating:
$changeService->trackUpdate($application, $oldData, $newData);

// Logged to pt_application_changes with:
// - field_name
// - old_value / new_value
// - severity (low/medium/high/critical)
// - user_id
// - ip_address
```

### **5. Team-Based Filtering**

**Controller:** `DashboardController@index`

```php
// Automatically filters data for team users (role_id = 9)

// Get user's team
$teamId = DB::table('pt_team_users')
    ->where('user_id', auth()->id())
    ->value('team_id');

// Get team filters
$teamMethodIds = DB::table('pt_team_filters')
    ->where('team_id', $teamId)
    ->whereNotNull('method_id')
    ->pluck('method_id');

$teamCountryIds = DB::table('pt_team_filters')
    ->where('team_id', $teamId)
    ->whereNotNull('country_id')
    ->pluck('country_id');

// Apply filters to queries
$query->whereIn('methode_id', $teamMethodIds)
      ->whereIn('country_id', $teamCountryIds);
```

### **6. Upload Files**

**Controller:** `ApplicationController@fileUploadPost`

```php
// File upload
$fileName = uniqid() . '_' . $id . '_' . auth()->user()->id . '.' . 
            $request->attach->extension();

$filePath = $request->attach->move(public_path('PT_files'), $fileName);

// Save to pt_histories
DB::table('pt_histories')->insert([
    'type' => 'Notes',
    'comment' => $request->patent_comment,
    'file_path' => $fileName,
    'table_id' => $id,
    'table_type' => 'pt_patent_tkts',
    'added_by' => auth()->user()->id,
]);

// Access URL: /PT_files/{filename}
```

---

## 🔑 **Key Relationships**

### **Ticket → Clients (Many-to-Many)**
```php
// In Controller
DB::table('pt_clients_fks')->insert([
    'pt_client_id' => $clientId,
    'table_id' => $ticketId,
    'table_type' => 'pt_patent_tkts',
    'added_by' => auth()->id(),
]);

// Query
$clients = DB::table('pt_clients')
    ->join('pt_clients_fks', 'pt_clients.id', '=', 'pt_clients_fks.pt_client_id')
    ->where('pt_clients_fks.table_id', $ticketId)
    ->where('pt_clients_fks.table_type', 'pt_patent_tkts')
    ->get();
```

### **Ticket → Country Details (One-to-Many)**
```php
// Create country detail
DB::table('pt_country_details_tkts')->insert([
    'table_id' => $ticketId,
    'table_type' => 'pt_patent_tkts',
    'country_id' => $countryId,
    'route' => 'PCT',
    'filing_no' => 'US-2025-001',
    'filing_date' => '2025-01-01',
    'priority_no' => 'US-2024-999',
    'priority_date' => '2024-12-01',
    'associate_id' => $associateId,
    'methode_id' => $methodeId,
    'assigned_to' => $userId,
]);
```

### **Patent → Transactions (One-to-Many)**
```php
// Get all transactions for a patent
$transactions = DB::table('pt_transactions')
    ->where('patent_id', $patentId)
    ->orderBy('transaction_date', 'desc')
    ->get();
```

---

## 🎨 **Status & Enums**

### **Application Status**
```
Active, Under filing, Closed, Transferred, 
Rejected, Inactive, Abandon, Inquiry, *****
```

### **Transaction Status**
```
pending → approved → paid
pending → rejected
pending → cancelled
```

### **Bill Status**
```
not_billed → billed → paid
```

### **Annual Fee Status**
```
pending, paid, overdue, waived
```

### **Annual Fee Priority**
```
critical  - Due in < 7 days
high      - Due in < 30 days
medium    - Due in < 90 days
low       - Due in 90+ days
```

### **Change Severity**
```
low       - Minor updates
medium    - Important changes
high      - Significant changes
critical  - Critical changes (status, deletions)
```

### **Target Type** (Transactions)
```
clients, associates
```

### **Route Type** (Country Details)
```
Validation, PCT, Regular, Local, Other
```

---

## 🔍 **Common Queries**

### **Get Application with All Relationships**
```php
$application = DB::table('pt_patent_tkts as t')
    ->select(
        't.*',
        DB::raw('(SELECT GROUP_CONCAT(c.client_name SEPARATOR ", ") 
                 FROM pt_clients c
                 JOIN pt_clients_fks cf ON cf.pt_client_id = c.id
                 WHERE cf.table_id = t.id) as clients'),
        DB::raw('(SELECT GROUP_CONCAT(a.name SEPARATOR ", ") 
                 FROM pt_applicants a
                 JOIN pt_applicants_fks af ON af.pt_applicant_id = a.id
                 WHERE af.table_id = t.id) as applicants'),
        DB::raw('(SELECT GROUP_CONCAT(co.name SEPARATOR ", ") 
                 FROM pt_countries co
                 JOIN pt_country_fks cf ON cf.country_id = co.id
                 WHERE cf.table_id = t.id 
                 AND cf.table_type = "pt_patent_tkts") as countries')
    )
    ->where('t.id', $id)
    ->first();
```

### **Get Pending Transactions**
```php
$pending = DB::table('pt_transactions')
    ->where('status', 'pending')
    ->where('created_by', auth()->id())
    ->orderBy('transaction_date', 'desc')
    ->get();
```

### **Get Overdue Annual Fees**
```php
$overdue = DB::table('pt_annual_fee_deadlines')
    ->where('status', 'pending')
    ->where('due_date', '<', now())
    ->orderBy('due_date', 'asc')
    ->get();
```

### **Get Team Assignments**
```php
$teamUsers = DB::table('pt_team_users')
    ->join('users', 'pt_team_users.user_id', '=', 'users.id')
    ->join('pt_teams', 'pt_team_users.team_id', '=', 'pt_teams.id')
    ->where('pt_team_users.team_id', $teamId)
    ->select('users.*', 'pt_teams.name as team_name')
    ->get();
```

### **Get Application Changes**
```php
$changes = DB::table('pt_application_changes')
    ->where('application_id', $applicationId)
    ->where('application_type', 'pt_patent_tkts')
    ->orderBy('created_at', 'desc')
    ->get();
```

---

## 🔧 **Permissions**

### **Role IDs**
```
1  - Admin (Full Access)
8  - Manager (Full Dashboard)
9  - Team User (Filtered Access)
```

### **Permission Names** (for Spatie)
```
patents-application-list
patents-application-create
patents-application-edit
patents-application-editCountry
patents-application-upload
patents-application-delete

patents-transaction-list
patents-transaction-create
patents-transaction-approve
patents-transaction-edit
patents-transaction-delete

patents-annual-fee-list
patents-annual-fee-create
patents-annual-fee-edit
patents-annual-fee-mark-paid

patents-team-create
patents-team-edit
patents-team-delete
```

---

## 💡 **Helpful Code Snippets**

### **Generate Unique AIPT Reference**
```php
$prefix = 'AIPT-' . date('Y') . '-';
$lastRef = DB::table('pt_patent_tkts')
    ->where('aipt_ref', 'like', $prefix . '%')
    ->orderBy('aipt_ref', 'desc')
    ->value('aipt_ref');

if ($lastRef) {
    $lastNumber = (int) str_replace($prefix, '', $lastRef);
    $newNumber = $lastNumber + 1;
} else {
    $newNumber = 1;
}

$aipt_ref = $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
// Result: AIPT-2025-0001
```

### **Calculate USD Amount**
```php
$amount_usd = $amount * $exchange_rate;

// Example:
// EUR 1000 × 1.10 = USD 1100
```

### **Calculate Late Fees**
```php
$daysOverdue = now()->diffInDays($due_date);

if ($daysOverdue > 90) {
    $late_fee_percentage = 100; // 100%
} elseif ($daysOverdue > 60) {
    $late_fee_percentage = 50;  // 50%
} elseif ($daysOverdue > 30) {
    $late_fee_percentage = 25;  // 25%
} elseif ($daysOverdue > 0) {
    $late_fee_percentage = 10;  // 10%
} else {
    $late_fee_percentage = 0;
}

$late_fees = $base_amount * ($late_fee_percentage / 100);
$total_amount = $base_amount + $late_fees;
```

### **Check if User is Team Member**
```php
$isTeamUser = auth()->user()->role->id == 9;

if ($isTeamUser) {
    $teamId = DB::table('pt_team_users')
        ->where('user_id', auth()->id())
        ->value('team_id');
    
    if (!$teamId) {
        return redirect()->route('patent.no-team');
    }
}
```

### **AJAX DataTable Configuration**
```javascript
$('#applications-table').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
        url: '/patents/applications/ajax',
        data: function(d) {
            d.status = $('#filter-status').val();
            d.country = $('#filter-country').val();
            d.client = $('#filter-client').val();
        }
    },
    columns: [
        { data: 'aipt_ref', name: 'aipt_ref' },
        { data: 'client_ref', name: 'client_ref' },
        { data: 'application_title', name: 'application_title' },
        { data: 'application_status', name: 'application_status' },
        { data: 'clients', name: 'clients' },
        { data: 'countries', name: 'countries' },
        { data: 'actions', orderable: false, searchable: false }
    ]
});
```

---

## 🐛 **Common Issues & Solutions**

### **Issue: PT_files not found in production**
**Solution:**
```bash
# Ensure directory exists
mkdir -p public/PT_files
chmod 755 public/PT_files

# Add to git (already fixed in .gitignore)
touch public/PT_files/.gitkeep
git add public/PT_files/.gitkeep
git commit -m "Add PT_files directory"
```

### **Issue: Team user sees no data**
**Solution:**
Check team assignment and filters:
```sql
-- Check if user is in a team
SELECT * FROM pt_team_users WHERE user_id = ?;

-- Check team filters
SELECT * FROM pt_team_filters WHERE team_id = ?;

-- If no team or no filters → redirect to no-team page
```

### **Issue: Transaction not calculating USD amount**
**Solution:**
```php
// Ensure boot method in PatentTransaction model calculates it
if (empty($transaction->amount_usd) && !empty($transaction->amount)) {
    $transaction->amount_usd = $transaction->amount * $transaction->exchange_rate;
}
```

### **Issue: Changes not being tracked**
**Solution:**
```php
// Ensure ApplicationChangeService is injected and called
protected ApplicationChangeService $changeService;

public function __construct(ApplicationChangeService $changeService)
{
    $this->changeService = $changeService;
}

// In update method
$this->changeService->trackUpdate($application, $oldData, $newData);
```

---

## 📚 **Related Documentation**

- `PATENT_MODULE_COMPREHENSIVE_ANALYSIS.md` - Full system documentation
- `PATENT_MODULE_ARCHITECTURE_DIAGRAM.md` - Visual architecture
- `ANNUAL_FEES_README.md` - Annual fees system
- `PATENT_TRANSACTIONS_README.md` - Transaction system
- `CHANGE_DETECTION_README.md` - Change tracking
- `TESTING_GUIDE.md` - Testing instructions

---

## 🎯 **Quick Tips**

1. **Always use transactions** for multi-table operations
2. **Track changes** for audit compliance
3. **Team filters** are AND conditions (method AND country)
4. **File naming** follows pattern: `{uniqid}_{ticket_id}_{user_id}.{ext}`
5. **Transaction reference** auto-generated: `PT-TXN-XXXXXX`
6. **Annual fees** calculated from filing date + country rules
7. **Late fees** are progressive: 10% → 25% → 50% → 100%
8. **Use AJAX** for large dataset listings
9. **Polymorphic** relationships use `table_id` + `table_type`
10. **Consolidation** functions merge duplicate master data

---

**Last Updated:** October 27, 2025  
**Version:** 1.0  
**Module Status:** ✅ Production-Ready

