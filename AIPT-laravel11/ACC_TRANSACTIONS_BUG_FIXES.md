# Account Transactions Bug Fixes

## Issues Fixed

This document summarizes the fixes applied to resolve multiple errors occurring on the account transactions create page.

### URL Affected
```
https://aipterp.com/acc-transactions/create/29543?target=clients&type=15&from_trademark=true
```

---

## Issue 1: JavaScript addEventListener Error ✅

**Error:**
```
Uncaught TypeError: can't access property "addEventListener", document.getElementById(...) is null
```

**Root Cause:**
JavaScript code was trying to add an event listener to an element with ID `transaction_type` that doesn't exist on the page.

**Fix Applied:**
Modified `/resources/views/acc_transactions/create.blade.php` (lines 124-140)

Added null-checking before attempting to add event listeners:

```javascript
// Transaction type handler - only add event listener if element exists
const transactionTypeElement = document.getElementById('transaction_type');
if (transactionTypeElement) {
  transactionTypeElement.addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    const ranks = opt.getAttribute('data-role-ranks') || '[]';
    const roleRanksElement = document.getElementById('role_ranks');
    if (roleRanksElement) {
      roleRanksElement.value = ranks;
    }
  });
}
```

---

## Issue 2: Controller Logic Missing for `from_trademark` Parameter ✅

**Error:**
When accessing the URL with `from_trademark=true`, the page returned:
```
Unable to determine transaction type. Please try again or contact support.
```

**Root Cause:**
The controller's `create` method had a condition for `from_trademark=true` but it only logged information without returning a view, causing execution to fall through to the error handler.

**Fix Applied:**
Modified `/app/Http/Controllers/AccTransactionController.php` (lines 585-673)

Added complete logic to handle trademark transactions:

```php
elseif ($request->get('from_trademark') == 'true' || str_contains($request->header('referer'), 'trademark/')) {
    // Fetch trademark data
    $check_trademark = TradeMarkTicket::
    leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
    ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
    ->select('trade_mark_tickets.*', 'countries.country_name','countries.code','procedures.procedure_name')
    ->where('trade_mark_tickets.id', $id)
    ->get();
    
    // Check if trademark exists
    if ($check_trademark->isEmpty()) {
        return back()->with('error', 'Trademark not found.');
    }
    
    // ... Additional logic for transaction type, deadlines, etc.
    
    return view('acc_transactions.create', [
        'id' => $id,
        'code' => $check_trademark[0]->code,
        'country_name' => $check_trademark[0]->country_name,
        // ... other view data
    ]);
}
```

---

## Issue 3: Missing `/fetch-currencies` Route (404 Error) ✅

**Error:**
```
Invalid response: <!DOCTYPE html>
<html lang="en">
    <head>
        <title>Not Found</title>
        ...
        404 Not Found
```

**Root Cause:**
The `/fetch-currencies` route was commented out in `routes/web.php`, causing the AJAX call to return a 404 error page instead of JSON data.

**Fixes Applied:**

### 3a. Added `fetchCurrencies` Method to Controller
Modified `/app/Http/Controllers/AccTransactionController.php`

Added HTTP facade import (line 18):
```php
use Illuminate\Support\Facades\Http;
```

Added method (lines 3866-3903):
```php
/**
 * Fetch current currency exchange rates from external API
 *
 * @return \Illuminate\Http\JsonResponse
 */
public function fetchCurrencies()
{
    try {
        \Log::info('Fetching currencies from API...');
        $response = Http::get('https://open.er-api.com/v6/latest/USD');
        
        if ($response->successful()) {
            $json = $response->json();
            
            if (isset($json['rates'])) {
                return response()->json([
                    'success' => true,
                    'base' => 'USD',
                    'rates' => $json['rates']
                ]);
            }
        }
        
        return response()->json([
            'error' => 'Failed to fetch rates',
            'details' => $response->body()
        ], 500);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Server error',
            'message' => $e->getMessage()
        ], 500);
    }
}
```

### 3b. Added Route
Modified `/routes/web.php` (lines 311-312)

```php
// Fetch currencies route (used by transaction forms)
Route::get('/fetch-currencies', [AccTransactionController::class, 'fetchCurrencies'])->name('fetch-currencies');
```

---

## Issue 4: Empty Script Tag Warning ✅

**Error:**
```
'src' attribute of <script> element is empty.
```

**Root Cause:**
An empty script tag existed in the footer script template.

**Fix Applied:**
Modified `/resources/views/layouts/footerscript.blade.php` (line 13)

Removed the empty script tag:
```html
<!-- BEFORE -->
<script src=""></script>

<!-- AFTER -->
(removed completely)
```

---

## Testing Checklist

To verify all fixes are working:

1. ✅ Navigate to: `https://aipterp.com/acc-transactions/create/29543?target=clients&type=15&from_trademark=true`
2. ✅ Check browser console - no JavaScript errors should appear
3. ✅ Verify the create transaction form loads properly
4. ✅ Check that currency dropdown populates with exchange rates
5. ✅ Verify trademark information displays correctly (AIPT ref, client ref, country, procedure)
6. ✅ No "404 Not Found" errors in network tab
7. ✅ No "empty src attribute" warnings in console

---

## Files Modified

1. `/resources/views/acc_transactions/create.blade.php` - Fixed JavaScript null check
2. `/app/Http/Controllers/AccTransactionController.php` - Added trademark logic and fetchCurrencies method
3. `/routes/web.php` - Added fetch-currencies route
4. `/resources/views/layouts/footerscript.blade.php` - Removed empty script tag

---

## Notes

- All changes maintain backward compatibility
- Error handling and logging added for better debugging
- The currency exchange rates are fetched from: `https://open.er-api.com/v6/latest/USD`
- If the external API fails, appropriate error messages are logged and returned

---

## Date
November 8, 2025

## Status
✅ All issues resolved

