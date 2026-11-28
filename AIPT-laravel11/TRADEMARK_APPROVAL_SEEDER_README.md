# Trademark Approval Permissions Seeder

## Overview
This seeder creates and assigns Spatie permissions for the trademark approval feature in the TradeMarks module.

## Permissions Created

### 1. `trademark-approve`
- **Description:** Allows users to approve or reject pending trademarks
- **Used in:**
  - `TradeMarksController::approve()` method
  - `TradeMarksController::reject()` method
  - Routes: `POST /trademarks/trademarkstkts/approve/{id}` and `POST /trademarks/trademarkstkts/reject/{id}`
  - Views: Approve/Reject buttons in pending.blade.php and edit.blade.php

### 2. `trademark-pending-list`
- **Description:** Allows users to view the list of pending trademarks for approval
- **Used in:**
  - `TradeMarksController::pending()` method
  - Route: `GET /trademarks/trademarkstkts/pending`
  - View: pending.blade.php

## Roles That Get These Permissions

The seeder automatically assigns these permissions to:
- `manager` role
- `TradeMarks Manager` role
- `SuperAdmin` role
- Role with ID = 2 (if exists)

## How to Run

### Option 1: Run Only This Seeder
```bash
php artisan db:seed --class=TrademarkApprovalPermissionsSeeder
```

### Option 2: Add to DatabaseSeeder
Add this line to `database/seeders/DatabaseSeeder.php`:
```php
$this->call([
    // ... other seeders
    TrademarkApprovalPermissionsSeeder::class,
]);
```

Then run:
```bash
php artisan db:seed
```

### Option 3: Run with Fresh Migration (Development Only)
```bash
php artisan migrate:fresh --seed
```

## What the Seeder Does

1. **Clears Permission Cache** - Ensures fresh start
2. **Creates Permissions** - Uses `firstOrCreate()` to avoid duplicates
3. **Assigns to Roles** - Automatically assigns to manager roles
4. **Handles Errors** - Gracefully handles missing roles/permissions
5. **Clears Cache Again** - Ensures changes take effect immediately

## Output Example

```
=== Trademark Approval Permissions Seeder ===
Creating and assigning permissions for trademark approval feature...

Step 1: Creating Permissions...
  ✓ Created permission: trademark-approve
  ✓ Created permission: trademark-pending-list

Step 2: Assigning Permissions to Roles...
  ✓ Assigned 'trademark-approve' to role 'manager'
  ✓ Assigned 'trademark-pending-list' to role 'manager'
  ✓ Assigned 'trademark-approve' to role 'SuperAdmin'
  ✓ Assigned 'trademark-pending-list' to role 'SuperAdmin'

Step 3: Checking Role ID 2...
  ✓ Assigned 'trademark-approve' to role ID 2 (Manager)

=== Summary ===
Permissions Created: 2
Permissions Skipped (already exist): 0
Permissions Assigned: 6
Assignments Skipped (already assigned): 0

✓ Trademark approval permissions seeder completed successfully!

Permission cache cleared.
```

## Manual Permission Assignment

If you need to assign permissions manually:

```php
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

// Get permission
$permission = Permission::where('name', 'trademark-approve')->first();

// Get role
$role = Role::where('name', 'manager')->first();

// Assign permission to role
$role->givePermissionTo($permission);

// Or assign to user directly
$user = User::find(1);
$user->givePermissionTo($permission);
```

## Verification

### Check if Permissions Exist
```php
use Spatie\Permission\Models\Permission;

Permission::whereIn('name', ['trademark-approve', 'trademark-pending-list'])->get();
```

### Check if User Has Permission
```php
// In controller or blade
if (auth()->user()->can('trademark-approve')) {
    // User can approve trademarks
}

// Or using hasPermissionTo
if (auth()->user()->hasPermissionTo('trademark-approve')) {
    // User can approve trademarks
}
```

### Check if Role Has Permission
```php
use Spatie\Permission\Models\Role;

$role = Role::where('name', 'manager')->first();
if ($role->hasPermissionTo('trademark-approve')) {
    echo "Role has permission";
}
```

## Troubleshooting

### Issue: Permissions not showing up after seeding

**Solution:**
```bash
# Clear permission cache
php artisan permission:cache-reset

# Or clear all cache
php artisan cache:clear
php artisan config:clear
```

### Issue: User still can't see approve buttons

**Check:**
1. User has the permission: `auth()->user()->can('trademark-approve')`
2. Permission exists in database: `Permission::where('name', 'trademark-approve')->exists()`
3. User's role has the permission
4. Cache is cleared

**Fix:**
```bash
# Re-run seeder
php artisan db:seed --class=TrademarkApprovalPermissionsSeeder

# Clear cache
php artisan permission:cache-reset
```

### Issue: Seeder fails with duplicate entry

**Solution:**
The seeder uses `firstOrCreate()` which handles duplicates automatically. If you still get errors:
1. Check if permissions already exist manually
2. Delete and re-run seeder
3. Or use `Permission::where('name', 'trademark-approve')->delete()` first

## Related Files

- **Seeder:** `database/seeders/TrademarkApprovalPermissionsSeeder.php`
- **Controller:** `Modules/TradeMarks/Http/Controllers/TradeMarksController.php`
- **Routes:** `Modules/TradeMarks/Routes/web.php`
- **Views:**
  - `Modules/TradeMarks/Resources/views/tickets/pending.blade.php`
  - `Modules/TradeMarks/Resources/views/tickets/edit.blade.php`
- **Main Permission Seeder:** `database/seeders/PermissionSeeder.php`

## Notes

- ✅ The seeder is **idempotent** - safe to run multiple times
- ✅ Uses `firstOrCreate()` to prevent duplicate entries
- ✅ Automatically clears permission cache
- ✅ Logs all operations for debugging
- ✅ Skips roles that don't exist (won't fail)
- ✅ Handles errors gracefully

## Integration with Main PermissionSeeder

The permissions are also included in the main `PermissionSeeder.php`:
- Line 65: `'trademark-approve'`
- Line 66: `'trademark-pending-list'`

You can run either seeder, but `TrademarkApprovalPermissionsSeeder` provides:
- More detailed output
- Automatic role assignment
- Better error handling
- Role-specific logic
