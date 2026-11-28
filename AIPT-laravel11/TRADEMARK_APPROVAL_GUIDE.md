# Trademark Approval Status Guide

## Overview
This guide explains all the ways to change the approval status of pending trademarks in the system.

## Approval Status Values
- **pending**: Trademark is waiting for manager approval
- **approved**: Trademark has been approved by a manager
- **rejected**: Trademark has been rejected by a manager

---

## Methods to Change Approval Status

### Method 1: From the Pending Trademarks Page (Recommended)

**URL:** `http://127.0.0.1:8000/trademarks/trademarkstkts/pending`

**Steps:**
1. Navigate to the pending trademarks page
2. Find the trademark you want to approve/reject
3. In the "Actions" column, you'll see:
   - **Green checkmark button (✓)** - Click to approve
   - **Red X button (✗)** - Click to reject
4. Confirm the action in the popup dialog
5. The trademark status will be updated immediately

**Requirements:**
- You must have the `trademark-approve` permission
- The trademark must have `approval_status = 'pending'`

---

### Method 2: From the Trademark Detail/Edit Page

**URL:** `http://127.0.0.1:8000/trademarks/trademarkstkts/show/{id}`

**Steps:**
1. Navigate to the trademark detail page
2. Look at the top of the page - you'll see an approval status badge:
   - **Yellow "Pending Approval"** badge if status is pending
   - **Green "Approved"** badge if approved
   - **Red "Rejected"** badge if rejected
3. In the action bar (sticky bar with buttons), if the trademark is pending, you'll see:
   - **"Approve"** button (green) - Click to approve
   - **"Reject"** button (red) - Click to reject
4. Confirm the action in the popup dialog
5. The trademark status will be updated immediately

**Requirements:**
- You must have the `trademark-approve` permission
- The trademark must have `approval_status = 'pending'`

---

### Method 3: Programmatically via Database (For Administrators)

**Using Laravel Tinker:**
```bash
php artisan tinker
```

**To Approve:**
```php
DB::table('trade_mark_tickets')
    ->where('id', 41518)
    ->update([
        'approval_status' => 'approved',
        'approved_by' => auth()->id(), // or specific user ID
        'approved_at' => now(),
        'updated_at' => now()
    ]);
```

**To Reject:**
```php
DB::table('trade_mark_tickets')
    ->where('id', 41518)
    ->update([
        'approval_status' => 'rejected',
        'approved_by' => auth()->id(), // or specific user ID
        'approved_at' => now(),
        'updated_at' => now()
    ]);
```

**To Set as Pending:**
```php
DB::table('trade_mark_tickets')
    ->where('id', 41518)
    ->update([
        'approval_status' => 'pending',
        'approved_by' => null,
        'approved_at' => null,
        'updated_at' => now()
    ]);
```

**Note:** After making direct database changes, clear the cache:
```php
for ($i = 1; $i <= 10; $i++) {
    \Cache::forget('trademarkstkts_pending_page_' . $i);
    \Cache::forget('trademarkstkts_index_page_' . $i);
}
```

---

### Method 4: Using API Routes (For Developers)

**Approve:**
```http
POST /trademarks/trademarkstkts/approve/{id}
Headers:
  X-CSRF-TOKEN: {csrf_token}
  Cookie: {session_cookie}
```

**Reject:**
```http
POST /trademarks/trademarkstkts/reject/{id}
Headers:
  X-CSRF-TOKEN: {csrf_token}
  Cookie: {session_cookie}
```

---

## Permission Requirements

To approve or reject trademarks, you need the `trademark-approve` permission.

**To check if you have the permission:**
1. Contact your system administrator
2. Or check in the database: `permissions` table for `trademark-approve`

**To grant permission:**
- Run the permission seeder: `php artisan db:seed --class=PermissionSeeder`
- Or manually add the permission to the user's role

---

## What Happens When You Approve/Reject

### When Approving:
1. `approval_status` changes from `pending` to `approved`
2. `approved_by` is set to the current user's ID
3. `approved_at` is set to the current timestamp
4. A history entry is created in `trademark_ticket_histories`
5. A change log entry is created in `trademark_change_logs` (if available)
6. Cache is cleared for pending and index pages
7. The trademark becomes visible in the main trademarks index page

### When Rejecting:
1. `approval_status` changes from `pending` to `rejected`
2. `approved_by` is set to the current user's ID
3. `approved_at` is set to the current timestamp
4. A history entry is created in `trademark_ticket_histories`
5. Cache is cleared for pending and index pages
6. The trademark is removed from the pending queue

---

## Troubleshooting

### Issue: "No pending trademarks for approval" but I know there are pending trademarks

**Solution:**
1. Clear the cache by adding `?clear_cache=1` to the URL:
   ```
   http://127.0.0.1:8000/trademarks/trademarkstkts/pending?clear_cache=1
   ```
2. Or clear cache via tinker:
   ```php
   for ($i = 1; $i <= 10; $i++) {
       \Cache::forget('trademarkstkts_pending_page_' . $i);
   }
   ```

### Issue: Approve/Reject buttons don't appear

**Possible causes:**
1. You don't have the `trademark-approve` permission
2. The trademark is not in `pending` status
3. The approval columns don't exist in the database (run migration)

**Solution:**
1. Check your permissions with your administrator
2. Verify the trademark status in the database
3. Run the migration:
   ```bash
   php artisan migrate --path=Modules/TradeMarks/Database/Migrations/2025_01_20_100000_add_approval_fields_to_trade_mark_tickets_table.php
   ```

### Issue: Trademark doesn't show in pending list after adding

**Solution:**
1. Verify the trademark has `approval_status = 'pending'` in the database
2. Verify `deleted_at` is `NULL`
3. Clear the cache (see above)
4. If added directly to database, ensure `approval_status` is set correctly

---

## Best Practices

1. **Always use the UI** when possible - it ensures proper logging and history tracking
2. **Check permissions** before attempting to approve/reject
3. **Review the trademark details** before approving (click the eye icon to view)
4. **Clear cache** after making direct database changes
5. **Use the pending page** for bulk review of pending trademarks

---

## Related Files

- Controller: `Modules/TradeMarks/Http/Controllers/TradeMarksController.php`
  - `pending()` method - Shows pending trademarks
  - `approve($id)` method - Approves a trademark
  - `reject($id)` method - Rejects a trademark

- Views:
  - `Modules/TradeMarks/Resources/views/tickets/pending.blade.php` - Pending list page
  - `Modules/TradeMarks/Resources/views/tickets/edit.blade.php` - Detail/edit page

- Routes: `Modules/TradeMarks/Routes/web.php`
  - `GET /trademarks/trademarkstkts/pending` - View pending
  - `POST /trademarks/trademarkstkts/approve/{id}` - Approve
  - `POST /trademarks/trademarkstkts/reject/{id}` - Reject

- Migration: `Modules/TradeMarks/Database/Migrations/2025_01_20_100000_add_approval_fields_to_trade_mark_tickets_table.php`
