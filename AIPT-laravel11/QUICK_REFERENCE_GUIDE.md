# 🚀 Quick Reference Guide - AIPT Accounting Transactions

**Quick links**: This guide provides fast answers to common questions.

---

## 📌 System Overview (30 seconds)

**What is it?** Financial transaction approval system for IP management (Trademarks, Litigation, Patents)

**Key Feature**: Sequential role-based approval workflow

**Tech Stack**: Laravel + MySQL + Blade + PhpSpreadsheet

**Main Controller**: `AccTransactionController.php` (3,794 lines)

---

## 🔑 Key Concepts

### 1. Transaction Types (`actions_type_transactions`)

**What**: Templates defining approval workflows

**Example**:
```json
{
  "id": 5,
  "name": "Trademark Filing Fee",
  "department_id": 2,
  "role_ranks": [
    {"role_id": 2, "rank": 1},  // Finance Manager approves first
    {"role_id": 4, "rank": 2},  // Department Head approves second
    {"role_id": 5, "rank": 3}   // CFO approves last
  ],
  "has_bills": true
}
```

### 2. Transaction Record (`acc_transactions`)

**What**: Actual transaction instance with approval state

**Key Fields**:
- `role_ranks`: Current approval state (JSON with 'F'/'T' status)
- `related_table` + `related_id`: Polymorphic link to TM/Litigation/Patent
- `value_usd`: Transaction amount in USD
- `deadline`: Action deadline
- `has_bills`: Has invoice been issued?

### 3. Approval Workflow

**Rule**: Each role can only approve when **all previous roles** have approved

**Status Values**:
- `'F'` = Not approved (False)
- `'T'` = Approved (True)

**Example Flow**:
```
Initial:  [{'role_id':2,'status':'F'}, {'role_id':4,'status':'F'}]
          ↓ Role 2 approves
Step 1:   [{'role_id':2,'status':'T'}, {'role_id':4,'status':'F'}]
          ↓ Role 4 can now approve
Final:    [{'role_id':2,'status':'T'}, {'role_id':4,'status':'T'}]
```

---

## 📍 Common Tasks

### Create a Transaction

**From Trademark**:
```
1. Go to: Trademark Details page
2. Click: "Create Transaction" button
3. System detects: URL contains "trademarkstkts/show"
4. Loads: Trademark data
5. Checks: GCC country rules
6. Shows: Creation form
7. Submit: Creates transaction with role_ranks initialized to 'F'
```

**From Litigation Case**:
```
1. Go to: Case Edit page
2. Click: "Create Transaction"
3. System detects: URL contains "litigation/cases/edit"
4. Loads: Case data (with li_ prefix tables)
5. Shows: Creation form
```

### Approve a Transaction

**Steps**:
```php
1. User logs in (e.g., role_id = 4)
2. Goes to: Role Dashboard → "Pending for My Approval"
3. System filters: 
   - User's role in approval chain? ✅
   - Previous roles approved? ✅
   - Current role not approved? ✅
4. User sees transaction
5. Clicks "Approve" → enters note
6. System updates: role_ranks[4]['status'] = 'T'
7. Next role now sees it in their "Pending" view
```

### Generate Report

**Basic**:
```
Route: /acc-transactions/transactions
Filters: 18 types available (date, country, value, status, etc.)
Export: Click "Export to Excel" button
```

**With Filters**:
```
1. Select filters (e.g., Country = "Egypt", Status = "Pending")
2. Click "Apply Filters"
3. View results (paginated, 25 per page)
4. Summary shows metrics (total, avg, breakdown)
5. Click "Export" for Excel file
```

### Check Transaction Status

**Method 1: View Details**
```
Route: /acc-transactions/{id}/edit
Shows: 
- Approval sequence visual
- Comments history
- Related trademark/case data
- Current step highlighted
```

**Method 2: Dashboard**
```
Route: /acc-transactions/role-dashboard
Shows:
- Pending count (your turn)
- Waiting count (other roles)
- Completed count
- Overdue count
```

---

## 🔍 Finding Data

### Get Transaction by AIPT Reference

**Controller Method**:
```php
AccTransaction::where('aiptref', 'TM-2025-001234')->first();
```

### Get All Transactions for a Trademark

**Controller Method**:
```php
AccTransaction::where('related_table', 'trade_mark_tickets')
              ->where('related_id', 12345)
              ->get();
```

### Get Pending Transactions for User

**Controller Method**:
```php
$roleId = auth()->user()->role_id;

// Call controller method
getPendingTransactionsForRole(Request)

// Or manual filter
$pending = AccTransaction::all()->filter(function($t) use ($roleId) {
    $roles = json_decode($t->role_ranks, true);
    $authIndex = null;
    
    // Find user's role
    foreach ($roles as $i => $r) {
        if ($r['role_id'] == $roleId) {
            $authIndex = $i;
            break;
        }
    }
    
    if ($authIndex === null) return false;
    
    // Check previous roles approved
    for ($j = 0; $j < $authIndex; $j++) {
        if ($roles[$j]['status'] !== 'T') return false;
    }
    
    // Check current role not approved
    return $roles[$authIndex]['status'] !== 'T';
});
```

---

## 🛠️ Troubleshooting

### Transaction Not Showing in "Pending for Me"

**Possible Causes**:

1. **Previous role hasn't approved yet**
   - Check: approval_sequence in transaction details
   - Solution: Wait for previous role to approve

2. **You already approved it**
   - Check: Your role status = 'T' in role_ranks
   - Solution: Look in "Waiting for Others" view

3. **Your role not in approval chain**
   - Check: Does role_ranks contain your role_id?
   - Solution: Transaction wasn't meant for your role

### Can't Create Transaction (Error: "Transaction already exists")

**Cause**: Non-GCC country already has 1 transaction

**Check**:
```php
$country = TradeMarkTicket::find($id)->country_name;
$isGCC = in_array($country, ['Saudi Arabia', 'Bahrain', 'United Arab Emirates']);
$existingCount = AccTransaction::where('related_table', 'trade_mark_tickets')
                               ->where('related_id', $id)
                               ->count();

if (!$isGCC && $existingCount >= 1) {
    // ERROR: Max 1 for non-GCC
}
```

**Solution**: 
- GCC countries: Can have up to 3 transactions
- Non-GCC: Only 1 transaction allowed

### Excel Export Shows Reversed Arabic Text

**Cause**: Missing RTL formatting or wrong font

**Check in Code**:
```php
// Lines 2522-2532 in AccTransactionController
$sheet->setRightToLeft(true);  // ← Must be set
$spreadsheet->getDefaultStyle()
            ->getFont()
            ->setName('Arial Unicode MS');  // ← Must support Arabic
```

**Solution**: Ensure both settings are applied

### Invoice Values Required Error (Non-GCC)

**Error**: "Non-GCC countries must provide all invoice values"

**Required Fields**:
- `value` (local currency amount)
- `value_usd` (USD amount)
- `exchange_rate` (conversion rate)
- `currency_code` (e.g., "EGP", "USD")

**Why**: Non-GCC countries need exact invoice values upfront (no multi-stage fees)

---

## 📊 Database Queries

### Get Transaction with All Related Data

```php
$transaction = AccTransaction::with(['transactionType', 'department'])
                             ->find($id);

// Load polymorphic related data
if ($transaction->related_table === 'trade_mark_tickets') {
    $trademark = DB::table('trade_mark_tickets')
                   ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                   ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
                   ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
                   ->where('trade_mark_tickets.id', $transaction->related_id)
                   ->first();
    
    $transaction->trademark = $trademark;
}
```

### Get Approval History

```php
$comments = AccTransactionsComments::where('related_TKT', $transactionId)
                                   ->where('status', 'public')
                                   ->orderBy('created_at', 'desc')
                                   ->get();
```

### Count Transactions by Status

```php
$summary = AccTransaction::select('status', DB::raw('COUNT(*) as count'))
                        ->groupBy('status')
                        ->get();

// Result: [
//   {status: 'created', count: 45},
//   {status: 'approved', count: 120},
//   {status: 'invoiced', count: 80}
// ]
```

---

## 🎯 Code Locations

**Quick Navigation**:

| Feature | File | Line Range |
|---------|------|------------|
| Create Transaction | AccTransactionController.php | 292-612 |
| Store Transaction | AccTransactionController.php | 620-1009 |
| Approval Logic | AccTransactionController.php | 1500-1598 |
| Filter Transactions | AccTransactionController.php | 1078-1099 |
| Report Generation | AccTransactionController.php | 1814-2029 |
| Excel Export | AccTransactionController.php | 2503-2852 |
| Arabic Text Handling | AccTransactionController.php | 2862-3100 |
| GCC Country Rules | AccTransactionController.php | 434-459, 656-680 |
| Delete Transaction | AccTransactionController.php | 1652-1737 |
| Role Dashboard | AccTransactionController.php | 3662-3786 |

**Views**:

| View | Purpose | Lines |
|------|---------|-------|
| related-transactions.blade.php | Module-specific listing | 1168 |
| transactions.blade.php | Advanced reporting | 3125 |
| edit.blade.php | Transaction details/approval | 815 |
| role-dashboard.blade.php | Approval dashboard | 355 |
| role-approvals.blade.php | Pending list | 269 |
| role-waiting.blade.php | Waiting list | 308 |

---

## 🔐 Permissions

### Who Can Do What?

| Action | Creator | In Approval Chain | Outside Chain | Superadmin |
|--------|---------|-------------------|---------------|------------|
| View Own | ✅ | ✅ | ❌ | ✅ |
| View Pending | ❌ | ✅ (when their turn) | ❌ | ✅ |
| Approve | ❌ | ✅ (when their turn) | ❌ | ✅ |
| Edit | ✅ | ✅ | ❌ (read-only) | ✅ |
| Delete | ❌ | ❌ | ❌ | ✅ (user_id=1 only) |
| Export | ✅ | ✅ | ✅ | ✅ |

### Approval Authorization

**Can approve if ALL true**:
1. ✅ Your role exists in `role_ranks`
2. ✅ All previous roles have `status = 'T'`
3. ✅ Your role has `status = 'F'` (not yet approved)

**Example**:
```php
// User with role_id = 4
$transaction->role_ranks = [
    {'role_id': 2, 'status': 'T'},  // ✅ Previous approved
    {'role_id': 4, 'status': 'F'},  // ✅ Your turn!
    {'role_id': 5, 'status': 'F'}   // Waiting
];

// Result: User CAN approve ✅
```

---

## 🌍 GCC Country Rules

**GCC Countries**: Saudi Arabia, Bahrain, United Arab Emirates

| Rule | GCC Countries | Non-GCC Countries |
|------|---------------|-------------------|
| **Max Transactions** | 3 | 1 |
| **Invoice Values** | Optional (can add later) | Required upfront |
| **Reason** | Multi-stage fees | Single upfront fee |

**Why Different?**

GCC countries have 3-stage trademark filing:
1. **Filing Stage** → Transaction 1 (filing fee)
2. **Examination Stage** → Transaction 2 (examination fee)
3. **Registration Stage** → Transaction 3 (registration fee)

Non-GCC countries typically have single, upfront fees.

**Code Check**:
```php
// Line 436-438
$gccCountries = ['Saudi Arabia', 'Bahrain', 'United Arab Emirates'];
$isGCCCountry = in_array($country, $gccCountries);
```

---

## 📈 Performance Tips

### Slow Report Generation?

**Problem**: N+1 queries when loading related data

**Solution**: Batch pre-fetching (already implemented in lines 1836-1927)

```php
// BAD: N+1 queries
foreach ($transactions as $t) {
    $related = DB::table($t->related_table)->find($t->related_id);
}

// GOOD: Batch query
$ids = $transactions->pluck('related_id')->unique();
$relatedData = DB::table('trade_mark_tickets')
                 ->whereIn('id', $ids)
                 ->get()
                 ->keyBy('id');  // O(1) lookup

foreach ($transactions as $t) {
    $t->related = $relatedData[$t->related_id];  // No query!
}
```

### Excel Export Taking Too Long?

**Options**:

1. **Reduce data**: Apply filters before export
2. **Queue job**: Export in background (recommended)
   ```php
   // dispatch(new ExportTransactionsJob($filters, auth()->user()));
   ```
3. **Skip images**: Images add 60% to export time
4. **Increase timeout**: `set_time_limit(300);`

### JSON Column Queries Slow?

**Problem**: Can't index JSON columns effectively

**Long-term Solution**: Normalize to relational table

```sql
-- Current (slow)
SELECT * FROM acc_transactions 
WHERE JSON_CONTAINS(role_ranks, '{"role_id": 2}');

-- Better (fast)
CREATE TABLE acc_transaction_approvals (
    transaction_id BIGINT,
    role_id BIGINT,
    status ENUM('pending','approved'),
    INDEX idx_role (role_id),
    INDEX idx_status (status)
);

SELECT DISTINCT transaction_id 
FROM acc_transaction_approvals 
WHERE role_id = 2 AND status = 'pending';
```

---

## 🐛 Common Bugs & Fixes

### Bug: HTTP Referer Missing/Blocked

**Symptom**: Error "Unable to determine transaction type"

**Cause**: Lines 303-610 detect module via HTTP referer header

**Fix**: Use explicit route parameters
```php
// Instead of: /acc-transactions/create/123
// Use:        /acc-transactions/create/123?source=trademark
```

### Bug: Role Not Seeing Transactions

**Symptom**: Pending count = 0, but transactions exist

**Debug**:
```php
\Log::info('Debug approval visibility', [
    'user_role_id' => auth()->user()->role_id,
    'transaction_id' => $transaction->id,
    'role_ranks' => $transaction->role_ranks,
    'previous_statuses' => array_map(fn($r) => $r['status'], 
                                     array_slice($roles, 0, $authIndex))
]);
```

### Bug: Transaction Created Without Approval Chain

**Symptom**: `role_ranks` is null or empty

**Cause**: Transaction type not found or role_ranks empty

**Fix**: Ensure ActionsTypeTransaction exists and has role_ranks:
```php
$type = ActionsTypeTransaction::find($typeId);
if (!$type || empty($type->role_ranks)) {
    throw new Exception('Invalid transaction type');
}
```

---

## 🚦 Testing Checklist

### Test Create Transaction

- [ ] From Trademark module
- [ ] From Litigation module  
- [ ] From Patent module
- [ ] GCC country (can create 3)
- [ ] Non-GCC country (only 1)
- [ ] Non-GCC with missing invoice values (should error)

### Test Approval Workflow

- [ ] First role sees transaction
- [ ] Second role does NOT see until first approves
- [ ] After approval, next role sees it
- [ ] Final approval completes workflow
- [ ] Comments are created for each approval

### Test Reporting

- [ ] Apply date range filter
- [ ] Apply country filter
- [ ] Apply multi-select filters
- [ ] Export to Excel
- [ ] Arabic text displays correctly in Excel
- [ ] Images appear in Excel

### Test Permissions

- [ ] Creator can view their transactions
- [ ] Role in chain can approve (when their turn)
- [ ] Role outside chain has read-only access
- [ ] Only superadmin can delete
- [ ] Delete creates audit log

---

## 📞 Getting Help

### Where to Look

1. **This guide** - Quick answers
2. **COMPREHENSIVE_SYSTEM_ANALYSIS.md** - Deep technical details (15,000+ words)
3. **APPROVAL_WORKFLOW_DIAGRAM.md** - Visual diagrams
4. **Laravel logs** - `storage/logs/laravel.log`
5. **Database** - Check `acc_transactions` table directly

### Debug Mode

**Enable debug logging**:
```php
// In controller methods, add:
\Log::debug('Transaction state', [
    'transaction_id' => $transaction->id,
    'role_ranks' => $transaction->role_ranks,
    'user_role' => auth()->user()->role_id
]);
```

**Check logs**:
```bash
tail -f storage/logs/laravel.log
```

---

## 🎓 Learning Path

**For New Developers**:

1. **Start**: Read this Quick Reference (you're here!)
2. **Understand**: Approval workflow concept
3. **Try**: Create a test transaction
4. **Follow**: Approve it through all roles
5. **Deep Dive**: Read COMPREHENSIVE_SYSTEM_ANALYSIS.md
6. **Practice**: Generate reports with filters
7. **Advanced**: Study Excel export code
8. **Master**: Understand polymorphic relationships

**Time Investment**:
- Quick Reference: 15 minutes
- Basic workflow: 30 minutes
- Deep analysis: 2-3 hours
- Full mastery: 1-2 days

---

**Document Version**: 1.0  
**Last Updated**: November 4, 2025  
**Maintained By**: Development Team  
**Feedback**: Always welcome!

