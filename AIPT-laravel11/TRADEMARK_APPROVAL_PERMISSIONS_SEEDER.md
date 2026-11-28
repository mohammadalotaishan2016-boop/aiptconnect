# Trademark Approval Permissions Seeder

## Overview
This seeder creates and assigns Spatie permissions for trademark approval functionality.

## Permissions Created

1. **`trademark-approve`**
   - Allows users to approve or reject pending trademarks
   - Required for: Approve/Reject buttons on pending page and detail page

2. **`trademark-pending-list`**
   - Allows users to view the list of pending trademarks
   - Required for: Access to `/trademarks/trademarkstkts/pending` page

## Roles That Get These Permissions

The seeder automatically assigns these permissions to:
- `manager` role
- `TradeMarks Manager` role
- `SuperAdmin` role
- Role with ID = 2 (if exists)

## How to Run the Seeder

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

### Option 3: Run with Fresh Migration (Development)
```bash
php artisan migrate:fresh --seed
```

## What the Seeder Does

1. **Creates Permissions** (if they don't exist)
   - Uses `firstOrCreate()` to avoid duplicates
   - Sets `guard_name` to 'web'

2. **Assigns to Manager Roles**
   - Automatically assigns permissions to manager roles
   - Skips if role doesn't exist
   - Logs all actions

3. **Clears Permission Cache**
   - Clears Spatie permission cache before and after seeding
   - Ensures changes take effect immediately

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

## Check Permissions

### Check if Permission Exists
```php
use Spatie\Permission\Models\Permission;

$permission = Permission::where('name', 'trademark-approve')->first();
if ($permission) {
    echo "Permission exists";
} else {
    echo "Permission not found";
}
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
  - `approve()` method - Line 353
  - `reject()` method - Line 439
  - `pending()` method - Line 223
- **Routes:** `Modules/TradeMarks/Routes/web.php`
  - `POST /trademarks/trademarkstkts/approve/{id}` - Line 42
  - `POST /trademarks/trademarkstkts/reject/{id}` - Line 43
  - `GET /trademarks/trademarkstkts/pending` - Line 41
- **Views:**
  - `Modules/TradeMarks/Resources/views/tickets/pending.blade.php`
  - `Modules/TradeMarks/Resources/views/tickets/edit.blade.php`

## Testing the Seeder

After running the seeder, test with:

```php
// In tinker
php artisan tinker

// Check permissions exist
Permission::whereIn('name', ['trademark-approve', 'trademark-pending-list'])->get();

// Check role has permission
$role = Role::where('name', 'manager')->first();
$role->permissions->pluck('name');

// Check user has permission
$user = User::find(1);
$user->can('trademark-approve');
```

## Notes

- The seeder is idempotent - safe to run multiple times
- Uses `firstOrCreate()` to prevent duplicate entries
- Automatically clears permission cache
- Logs all operations for debugging
- Skips roles that don't exist (won't fail)
