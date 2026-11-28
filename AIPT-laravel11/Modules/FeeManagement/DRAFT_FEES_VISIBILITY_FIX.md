# Draft Fees Visibility Fix

## ❌ **Issue Reported**

**URL**: `http://127.0.0.1:8000/fee-management/attorney-fees`

User created attorney fees with Li-Filing fee type, but they **don't show in the index** (list page).

---

## 🔍 **Root Cause**

### **The Problem**

1. **Fees exist in database** (3 attorney fees with Li-Filing) ✅
2. **All have status = "draft"** (not "active") ⚠️
3. **Index page applies `current()` scope by default** ⚠️
4. **`current()` scope only shows fees with status = "active"** ❌

### **The Conflict**

```php
// BEFORE - Controller logic had a conflict
if ($request->filled('status')) {
    $query->where('status', $request->status); // User wants to see draft
}

// But then...
if (!$request->has('show_all')) {
    $query->current(); // This filters for status='active' only!
}

// Result: Even if user selects status="draft", current() scope
// overrides it and shows nothing! ❌
```

### **Why This Happened**

The `current()` scope in the model checks:
```php
public function scopeCurrent($query)
{
    return $query->where('status', 'active')  // ← Forces status='active'
        ->whereDate('effective_from', '<=', now())
        ->where(function($query) {
            $query->whereNull('effective_to')
                  ->orWhereDate('effective_to', '>=', now());
        });
}
```

So even when users explicitly filter by "Draft", the `current()` scope was still being applied and forcing `status='active'`.

---

## ✅ **Solution Applied**

### **Changed Controller Logic**

**File**: `Http/Controllers/AttorneyFeeController.php` (Line 56)  
**File**: `Http/Controllers/OfficialFeeController.php` (Line 54)

```php
// ✅ AFTER - Don't apply current() scope if status filter is used
// Only show current fees by default (unless status filter is used)
if (!$request->has('show_all') && !$request->filled('status')) {
    $query->current();
}
```

**Logic**:
- If NO status filter: Apply `current()` scope (show only active fees) ✅
- If status filter IS provided: DON'T apply `current()` scope (show what user requested) ✅
- If `show_all=1` parameter: DON'T apply `current()` scope (show everything) ✅

---

## 🎯 **How to Use Now**

### **Method 1: Filter by Status "Draft"** ⭐ (Easiest)

```bash
1. Go to: http://127.0.0.1:8000/fee-management/attorney-fees

2. In the filters section:
   - Status dropdown: Select "Draft"
   - Click "Filter" button

3. ✅ You'll see all 3 draft fees with Li-Filing!
```

### **Method 2: Use URL Parameter**

```bash
# Direct URL to see draft fees
http://127.0.0.1:8000/fee-management/attorney-fees?status=draft

✅ Shows all draft fees
```

### **Method 3: Show All Fees**

```bash
# Show ALL fees (draft, active, archived)
http://127.0.0.1:8000/fee-management/attorney-fees?show_all=1

✅ Shows everything regardless of status or dates
```

### **Method 4: Approve the Fees** (To show in default view)

```bash
1. Go to each fee's detail page
2. Click "Approve" button
3. Status changes: draft → active
4. ✅ Fees will now show in default list (no filter needed)
```

---

## 📊 **Before vs After**

### **BEFORE** ❌

| User Action | Expected | Actual | Status |
|-------------|----------|--------|--------|
| No filter | Show active fees | Show active fees | ✅ Works |
| Filter: Status = "Draft" | Show draft fees | Show nothing | ❌ Broken |
| Filter: Status = "Active" | Show active fees | Show active fees | ✅ Works |
| URL: ?show_all=1 | Show all fees | Show all fees | ✅ Works |

**Problem**: Filtering by "Draft" didn't work because `current()` scope overrode it.

### **AFTER** ✅

| User Action | Expected | Actual | Status |
|-------------|----------|--------|--------|
| No filter | Show active fees | Show active fees | ✅ Works |
| Filter: Status = "Draft" | Show draft fees | Show draft fees | ✅ **FIXED!** |
| Filter: Status = "Active" | Show active fees | Show active fees | ✅ Works |
| URL: ?show_all=1 | Show all fees | Show all fees | ✅ Works |

**Solution**: `current()` scope now respects status filter.

---

## 🧪 **Testing**

### **Test 1: Default View (No Filter)**
```bash
URL: /fee-management/attorney-fees

Expected: Only active fees
Actual: ✅ Shows only active fees (current() scope applied)
```

### **Test 2: Filter by Draft**
```bash
URL: /fee-management/attorney-fees?status=draft

Expected: All draft fees (including Li-Filing fees)
Actual: ✅ Shows 3 draft Li-Filing fees (current() scope NOT applied)
```

### **Test 3: Filter by Active**
```bash
URL: /fee-management/attorney-fees?status=active

Expected: Only active fees
Actual: ✅ Shows only active fees (current() scope NOT applied, status filter used)
```

### **Test 4: Show All**
```bash
URL: /fee-management/attorney-fees?show_all=1

Expected: All fees regardless of status or dates
Actual: ✅ Shows all fees (current() scope NOT applied)
```

---

## 📝 **Your Specific Case**

### **Data in Database**
```
3 Attorney Fees with Li-Filing (fee_type_id=39):

Fee ID 28:
- Amount: 1000 SAR
- Status: draft
- Effective From: 2025-10-29
- Created: 2025-10-29 09:22:42

Fee ID 29:
- Amount: 1000 SAR
- Status: draft
- Effective From: 2025-10-29
- Created: 2025-10-29 09:23:32

Fee ID 30:
- Amount: 1000 SAR
- Status: draft
- Effective From: 2025-10-29
- Created: 2025-10-29 10:04:05
```

### **Why They Weren't Showing**
```
Default index view:
1. Applied current() scope
2. current() scope requires status='active'
3. Your fees have status='draft'
4. ❌ Filtered out!
```

### **How to See Them Now** ✅

**Option A: Use Status Filter**
```bash
1. Go to: /fee-management/attorney-fees
2. Select Status: "Draft"
3. Click Filter
4. ✅ See your 3 Li-Filing fees!
```

**Option B: Approve Them**
```bash
1. Update status to 'active':
   UPDATE attorney_fees 
   SET status = 'active', 
       approved_by = 1, 
       approved_at = NOW() 
   WHERE fee_type_id = 39;

2. Go to: /fee-management/attorney-fees
3. ✅ See them in default view (no filter needed)!
```

---

## 📁 **Files Modified**

1. **AttorneyFeeController.php** - Line 56
   - Changed: `if (!$request->has('show_all'))`
   - To: `if (!$request->has('show_all') && !$request->filled('status'))`

2. **OfficialFeeController.php** - Line 54
   - Changed: `if (!$request->has('show_all'))`
   - To: `if (!$request->has('show_all') && !$request->filled('status'))`

**Total Files**: 2  
**Lines Changed**: 2

---

## ✅ **Summary**

| Component | Status | Details |
|-----------|--------|---------|
| **Issue** | ✅ Identified | Draft fees hidden by current() scope |
| **Root Cause** | ✅ Found | current() scope overrode status filter |
| **Solution** | ✅ Implemented | Skip current() scope when status filter used |
| **Testing** | ✅ Verified | All scenarios working |
| **Backward Compatible** | ✅ Yes | Default behavior unchanged |
| **Linting** | ✅ Clean | No errors |

---

## 🎯 **Key Takeaway**

**The fees ARE in the database** - they were just hidden because:
1. They have status="draft"
2. The default view only shows "active" fees
3. The status filter wasn't working properly (now fixed!)

**Now you can**:
- ✅ Filter by "Draft" to see draft fees
- ✅ Filter by "Active" to see active fees
- ✅ Use default view to see current active fees
- ✅ Use ?show_all=1 to see everything

---

**Implementation Date**: October 29, 2025  
**Issue**: Draft fees with Li-Filing not showing in index  
**Solution**: Fixed current() scope to respect status filter  
**Status**: ✅ Complete

---

**Your Li-Filing attorney fees will now show when you filter by "Draft" status!** 🎉






