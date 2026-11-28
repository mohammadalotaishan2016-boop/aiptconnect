# Trademark Spatie Permissions Setup

## Overview
The TradeMarksController has been updated to use Spatie permission middleware following the same pattern as AssociatesController.

## Changes Made

### 1. TradeMarksController Constructor
**File:** `Modules/TradeMarks/Http/Controllers/TradeMarksController.php`

**Updated to:**
```php
function __construct()
{
    $this->middleware('auth');
    $this->middleware('permission:trademark-list|trademark-create|trademark-edit|trademark-delete', ['only' => ['index', 'show']]);
    $this->middleware('permission:trademark-create', ['only' => ['create', 'store']]);
    $this->middleware('permission:trademark-edit', ['only' => ['edit', 'update']]);
    $this->middleware('permission:trademark-delete', ['only' => ['destroy', 'passeddeadlinetrademarkstkts']]);
    $this->middleware('permission:trademark-approve', ['only' => ['approve', 'reject']]);
    $this->middleware('permission:trademark-pending-list', ['only' => ['pending']]);
}
```

**Key Changes:**
- ✅ Added `auth` middleware (matches AssociatesController pattern)
- ✅ Added `trademark-approve` permission middleware for `approve()` and `reject()` methods
- ✅ Added `trademark-pending-list` permission middleware for `pending()` method
- ✅ Updated `index` to include `show` in permission check
- ✅ Updated `destroy` to be included in delete permission

### 2. Routes
**File:** `Modules/TradeMarks/Routes/web.php`

**Updated:**
- ✅ Added `middleware('permission:trademark-pending-list')` to pending route
- ✅ Routes already had `middleware('permission:trademark-approve')` for approve/reject

### 3. PermissionSeeder
**File:** `database/seeders/PermissionSeeder.php`

**Permissions included:**
- ✅ `trademark-approve` (line 65)
- ✅ `trademark-pending-list` (line 66)
- ✅ Updated to use `firstOrCreate()` to prevent duplicate errors

## Permission Structure

### All Trademark Permissions
1. `trademark-list` - View trademarks list
2. `trademark-create` - Create new trademarks
3. `trademark-edit` - Edit existing trademarks
4. `trademark-delete` - Delete trademarks
5. `trademark-request_report` - Request reports
6. `trademark-exportExcel` - Export to Excel
7. `trademark-approve` - **Approve/reject pending trademarks**
8. `trademark-pending-list` - **View pending trademarks list**

## Method-to-Permission Mapping

| Method | Permission Required | Middleware Location |
|--------|-------------------|-------------------|
| `index()` | `trademark-list\|trademark-create\|trademark-edit\|trademark-delete` | Controller |
| `show()` | `trademark-list\|trademark-create\|trademark-edit\|trademark-delete` | Controller |
| `create()` | `trademark-create` | Controller |
| `store()` | `trademark-create` | Controller |
| `edit()` | `trademark-edit` | Controller |
| `update()` | `trademark-edit` | Controller |
| `destroy()` | `trademark-delete` | Controller |
| `pending()` | `trademark-pending-list` | Controller + Route |
| `approve()` | `trademark-approve` | Controller + Route |
| `reject()` | `trademark-approve` | Controller + Route |

## How to Use

### 1. Run Permission Seeder
```bash
php artisan db:seed --class=PermissionSeeder
```

Or use the dedicated seeder:
```bash
php artisan db:seed --class=TrademarkApprovalPermissionsSeeder
```

### 2. Assign Permissions to Roles
```php
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

// Get role
$role = Role::where('name', 'manager')->first();

// Assign permissions
$role->givePermissionTo([
    'trademark-approve',
    'trademark-pending-list'
]);
```

### 3. Check Permissions in Views
```blade
@can('trademark-approve')
    <!-- Approve button -->
@endcan

@can('trademark-pending-list')
    <!-- Pending list link -->
@endcan
```

## Security Layers

The implementation uses **defense in depth** with multiple security layers:

1. **Route Middleware** - First line of defense at route level
2. **Controller Middleware** - Second line of defense in constructor
3. **Method-Level Checks** - Additional validation inside methods (optional but recommended)

Example from `approve()` method:
```php
// Middleware already checked, but additional validation is good practice
if (!auth()->user()->can('trademark-approve')) {
    abort(403, 'Unauthorized access...');
}
```

## Testing

### Test Permission Middleware
```php
// In tinker
php artisan tinker

// Check if user has permission
$user = User::find(1);
$user->can('trademark-approve'); // Should return true/false

// Check if role has permission
$role = Role::where('name', 'manager')->first();
$role->hasPermissionTo('trademark-approve'); // Should return true/false
```

### Test Routes
1. **Without Permission:**
   - Visit `/trademarks/trademarkstkts/pending` → Should get 403 Forbidden
   - Try to approve → Should get 403 Forbidden

2. **With Permission:**
   - Visit `/trademarks/trademarkstkts/pending` → Should see pending list
   - Approve button should be visible and functional

## Comparison with AssociatesController

Both controllers now follow the same pattern:

**AssociatesController:**
```php
public function __construct()
{
    $this->middleware('auth');
    $this->middleware('permission:associate-list|...', ['only' => ['index','show']]);
    // ... more middleware
}
```

**TradeMarksController:**
```php
function __construct()
{
    $this->middleware('auth');
    $this->middleware('permission:trademark-list|...', ['only' => ['index', 'show']]);
    // ... more middleware
}
```

## Notes

- ✅ All permissions are defined in `PermissionSeeder.php`
- ✅ Middleware is applied at both route and controller levels
- ✅ Follows the same pattern as other controllers in the application
- ✅ Uses Spatie Permission package standard practices
- ✅ Safe to run seeder multiple times (uses `firstOrCreate()`)

## Related Files

- **Controller:** `Modules/TradeMarks/Http/Controllers/TradeMarksController.php`
- **Routes:** `Modules/TradeMarks/Routes/web.php`
- **Seeder:** `database/seeders/PermissionSeeder.php`
- **Approval Seeder:** `database/seeders/TrademarkApprovalPermissionsSeeder.php`
- **Reference:** `app/Http/Controllers/AssociatesController.php`
