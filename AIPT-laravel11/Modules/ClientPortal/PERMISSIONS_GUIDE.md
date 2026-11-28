# 🔐 Client Portal - Permissions Guide

## ✅ **All Permissions Created & Assigned!**

Following the Spatie Laravel Permission pattern used throughout your AIPT system.

---

## 📋 **Complete Permissions List (20 Permissions)**

### **1. Admin Dashboard (1 Permission)**

| Permission | Description | Controllers | Methods |
|------------|-------------|-------------|---------|
| `client-portal-admin-dashboard` | Access Admin Dashboard | AdminDashboardController | `index()` |

### **2. Client Management (5 Permissions)**

| Permission | Description | Controllers | Methods |
|------------|-------------|-------------|---------|
| `client-portal-clients-list` | View Clients List | ClientManagementController | `index()` |
| `client-portal-clients-view` | View Client Details | ClientManagementController | `show()` |
| `client-portal-clients-create` | Create New Clients | ClientManagementController | `create()`, `store()` |
| `client-portal-clients-edit` | Edit Client Info | ClientManagementController | `edit()`, `update()` |
| `client-portal-clients-delete` | Delete Clients | ClientManagementController | `destroy()` |

### **3. Access Control (3 Permissions)**

| Permission | Description | Usage |
|------------|-------------|-------|
| `client-portal-access-grant` | Grant Department Access | When linking clients to departments |
| `client-portal-access-revoke` | Revoke Department Access | When removing access |
| `client-portal-access-manage` | Manage All Access | General access management |

### **4. Notes Management (4 Permissions)**

| Permission | Description | Controllers | Methods |
|------------|-------------|-------------|---------|
| `client-portal-notes-view` | View Client Notes | NoteManagementController | `index()` |
| `client-portal-notes-resolve` | Resolve Notes | NoteManagementController | `resolve()`, `unresolve()` |
| `client-portal-notes-response` | Respond to Notes | NoteManagementController | `addResponse()` |
| `client-portal-notes-delete` | Delete Notes | NoteManagementController | `destroy()` |

### **5. Activity Logs (2 Permissions)**

| Permission | Description | Controllers | Methods |
|------------|-------------|-------------|---------|
| `client-portal-activity-logs-view` | View Activity Logs | ActivityLogController | `index()` |
| `client-portal-activity-logs-export` | Export Logs | ActivityLogController | `export()` |

### **6. Notifications (2 Permissions)**

| Permission | Description | Usage |
|------------|-------------|-------|
| `client-portal-notifications-send` | Send Notifications | For sending notifications to clients |
| `client-portal-notifications-manage` | Manage Notifications | For managing notification system |

### **7. WhatsApp (1 Permission)**

| Permission | Description | Usage |
|------------|-------------|-------|
| `client-portal-whatsapp-configure` | Configure WhatsApp | Set WhatsApp numbers and URLs for clients |

### **8. Reports & Analytics (2 Permissions)**

| Permission | Description | Usage |
|------------|-------------|-------|
| `client-portal-reports-view` | View Reports | Future reporting features |
| `client-portal-analytics-view` | View Analytics | Future analytics features |

---

## 🎯 **Permission Implementation (Following Spatie Pattern)**

### **Example 1: AdminDashboardController**

```php
public function __construct()
{
    $this->middleware('auth');
    $this->middleware('permission:client-portal-admin-dashboard', ['only' => ['index']]);
}
```

### **Example 2: ClientManagementController**

```php
public function __construct()
{
    $this->middleware('auth');
    $this->middleware('permission:client-portal-clients-list|client-portal-clients-view', ['only' => ['index', 'show']]);
    $this->middleware('permission:client-portal-clients-create', ['only' => ['create', 'store']]);
    $this->middleware('permission:client-portal-clients-edit', ['only' => ['edit', 'update']]);
    $this->middleware('permission:client-portal-clients-delete', ['only' => ['destroy']]);
}
```

### **Example 3: NoteManagementController**

```php
public function __construct()
{
    $this->middleware('auth');
    $this->middleware('permission:client-portal-notes-view', ['only' => ['index']]);
    $this->middleware('permission:client-portal-notes-resolve', ['only' => ['resolve', 'unresolve']]);
    $this->middleware('permission:client-portal-notes-response', ['only' => ['addResponse']]);
    $this->middleware('permission:client-portal-notes-delete', ['only' => ['destroy']]);
}
```

---

## 👥 **Role Assignments**

### **Admin Role** (Full Access)
All 20 permissions assigned:
- ✅ Dashboard access
- ✅ Full CRUD on clients
- ✅ Access control management
- ✅ Notes management
- ✅ Activity logs
- ✅ Notifications
- ✅ WhatsApp configuration
- ✅ Reports & analytics

### **Manager Role** (Read-Only)
6 permissions assigned:
- ✅ Dashboard access
- ✅ View clients list
- ✅ View client details
- ✅ View notes
- ✅ View activity logs
- ✅ View reports

### **Custom Roles**
You can create custom roles and assign specific permissions:

```php
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

// Create Client Portal Manager role
$role = Role::create(['name' => 'client-portal-manager']);

// Assign specific permissions
$role->givePermissionTo([
    'client-portal-admin-dashboard',
    'client-portal-clients-list',
    'client-portal-clients-view',
    'client-portal-clients-create',
    'client-portal-clients-edit',
    'client-portal-access-grant',
    'client-portal-access-revoke',
    'client-portal-notes-view',
    'client-portal-notes-resolve',
    'client-portal-whatsapp-configure',
]);
```

---

## 🔒 **Permission Naming Convention**

Following the pattern: `client-portal-{resource}-{action}`

### **Resources:**
- `admin-dashboard`
- `clients`
- `access`
- `notes`
- `activity-logs`
- `notifications`
- `whatsapp`
- `reports`
- `analytics`

### **Actions:**
- `list` - View list of items
- `view` - View single item details
- `create` - Create new items
- `edit` - Edit existing items
- `delete` - Delete items
- `grant` - Grant access/permissions
- `revoke` - Revoke access/permissions
- `manage` - General management
- `resolve` - Resolve notes/issues
- `response` - Respond to items
- `send` - Send notifications
- `export` - Export data
- `configure` - Configure settings

---

## 🎯 **Controller Middleware Summary**

### **Client Controllers** (Client Authentication Only)
No permissions needed - client guard handles access:

```php
DashboardController → auth:client
TrademarksController → auth:client
PatentsController → auth:client
CasesController → auth:client
NotesController → auth:client
ProfileController → auth:client
```

**Why?** Clients only see their own data, enforced by relationships.

### **Admin Controllers** (Staff Authentication + Permissions)

```php
AdminDashboardController:
├─ auth (staff guard)
└─ permission:client-portal-admin-dashboard

ClientManagementController:
├─ auth (staff guard)
├─ permission:client-portal-clients-list|client-portal-clients-view (index, show)
├─ permission:client-portal-clients-create (create, store)
├─ permission:client-portal-clients-edit (edit, update)
└─ permission:client-portal-clients-delete (destroy)

ActivityLogController:
├─ auth (staff guard)
├─ permission:client-portal-activity-logs-view (index)
└─ permission:client-portal-activity-logs-export (export)

NoteManagementController:
├─ auth (staff guard)
├─ permission:client-portal-notes-view (index)
├─ permission:client-portal-notes-resolve (resolve, unresolve)
├─ permission:client-portal-notes-response (addResponse)
└─ permission:client-portal-notes-delete (destroy)
```

---

## 📊 **Permission Matrix**

| Feature | Admin | Manager | Custom Role |
|---------|-------|---------|-------------|
| View Dashboard | ✅ | ✅ | Configure |
| List Clients | ✅ | ✅ | Configure |
| View Client Details | ✅ | ✅ | Configure |
| Create Clients | ✅ | ❌ | Configure |
| Edit Clients | ✅ | ❌ | Configure |
| Delete Clients | ✅ | ❌ | Configure |
| Grant Access | ✅ | ❌ | Configure |
| Revoke Access | ✅ | ❌ | Configure |
| View Notes | ✅ | ✅ | Configure |
| Resolve Notes | ✅ | ❌ | Configure |
| Respond to Notes | ✅ | ❌ | Configure |
| Delete Notes | ✅ | ❌ | Configure |
| View Activity Logs | ✅ | ✅ | Configure |
| Export Logs | ✅ | ❌ | Configure |
| Send Notifications | ✅ | ❌ | Configure |
| Configure WhatsApp | ✅ | ❌ | Configure |
| View Reports | ✅ | ✅ | Configure |

---

## 🔧 **How to Manage Permissions**

### **Assign Permission to User:**

```php
use App\Models\User;

$user = User::find(1);
$user->givePermissionTo('client-portal-admin-dashboard');
```

### **Assign Permission to Role:**

```php
use Spatie\Permission\Models\Role;

$role = Role::findByName('manager');
$role->givePermissionTo([
    'client-portal-admin-dashboard',
    'client-portal-clients-list',
    'client-portal-clients-view',
]);
```

### **Check if User Has Permission:**

```php
// In controller
if (auth()->user()->can('client-portal-clients-create')) {
    // User can create clients
}

// In blade
@can('client-portal-clients-create')
    <a href="{{ route('admin.client-portal.clients.create') }}">Create Client</a>
@endcan
```

### **Revoke Permission:**

```php
$user->revokePermissionTo('client-portal-clients-delete');
```

---

## 📝 **Using Permissions in Blade Views**

### **Example: Admin Client List**

```blade
@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <h2>Portal Clients</h2>

    @can('client-portal-clients-create')
        <a href="{{ route('admin.client-portal.clients.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Create New Client
        </a>
    @endcan

    <table class="table">
        @foreach($clients as $client)
            <tr>
                <td>{{ $client->company_name }}</td>
                <td>
                    @can('client-portal-clients-view')
                        <a href="{{ route('admin.client-portal.clients.show', $client->id) }}">View</a>
                    @endcan
                    
                    @can('client-portal-clients-edit')
                        <a href="{{ route('admin.client-portal.clients.edit', $client->id) }}">Edit</a>
                    @endcan
                    
                    @can('client-portal-clients-delete')
                        <form method="POST" action="{{ route('admin.client-portal.clients.destroy', $client->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @endforeach
    </table>
</div>
@endsection
```

---

## ⚙️ **Seeder Usage**

### **Run Seeder:**

```bash
# Seed all permissions
php artisan db:seed --class='Modules\ClientPortal\Database\Seeders\ClientPortalPermissionsSeeder'

# Or include in DatabaseSeeder
php artisan db:seed
```

### **What Seeder Does:**

1. ✅ Creates all 20 permissions in `permissions` table
2. ✅ Assigns all permissions to 'admin' role
3. ✅ Assigns read-only permissions to 'manager' role
4. ✅ Displays summary of created permissions
5. ✅ Prevents duplicates (uses `firstOrCreate`)

---

## 🔍 **Permission Verification**

### **Check Permissions in Database:**

```sql
SELECT * FROM permissions WHERE name LIKE 'client-portal-%';
```

### **Check Role Permissions:**

```sql
SELECT p.name, r.name as role_name
FROM permissions p
JOIN role_has_permissions rhp ON p.id = rhp.permission_id
JOIN roles r ON rhp.role_id = r.id
WHERE p.name LIKE 'client-portal-%';
```

### **Using Tinker:**

```php
php artisan tinker

// Check if permission exists
Permission::where('name', 'client-portal-admin-dashboard')->exists();

// Check user permissions
$user = User::find(1);
$user->getAllPermissions()->pluck('name');

// Check role permissions
$role = Role::findByName('admin');
$role->permissions->pluck('name');
```

---

## 🎯 **Permission Categories**

### **Category 1: View Permissions** (Read-Only)
```
✓ client-portal-admin-dashboard
✓ client-portal-clients-list
✓ client-portal-clients-view
✓ client-portal-notes-view
✓ client-portal-activity-logs-view
✓ client-portal-reports-view
✓ client-portal-analytics-view
```
**Assigned to:** Admin, Manager

### **Category 2: Create/Edit Permissions**
```
✓ client-portal-clients-create
✓ client-portal-clients-edit
✓ client-portal-notes-response
✓ client-portal-whatsapp-configure
```
**Assigned to:** Admin

### **Category 3: Delete Permissions**
```
✓ client-portal-clients-delete
✓ client-portal-notes-delete
```
**Assigned to:** Admin

### **Category 4: Special Permissions**
```
✓ client-portal-access-grant
✓ client-portal-access-revoke
✓ client-portal-notes-resolve
✓ client-portal-notifications-send
✓ client-portal-activity-logs-export
```
**Assigned to:** Admin

---

## 🚀 **Quick Setup for New Staff**

### **Give Full Admin Access:**

```php
use App\Models\User;
use Spatie\Permission\Models\Role;

$user = User::find(5); // Your user ID
$adminRole = Role::findByName('admin');
$user->assignRole($adminRole);

// User now has all client portal permissions!
```

### **Give Custom Access:**

```php
$user = User::find(6);

// Just view access
$user->givePermissionTo([
    'client-portal-admin-dashboard',
    'client-portal-clients-list',
    'client-portal-clients-view',
]);

// Or create custom role
$supportRole = Role::create(['name' => 'client-portal-support']);
$supportRole->givePermissionTo([
    'client-portal-admin-dashboard',
    'client-portal-notes-view',
    'client-portal-notes-response',
    'client-portal-notes-resolve',
]);
$user->assignRole($supportRole);
```

---

## 📋 **Middleware Patterns Used**

### **Pattern 1: Single Permission**

```php
// Only one permission needed
$this->middleware('permission:client-portal-admin-dashboard', ['only' => ['index']]);
```

### **Pattern 2: Multiple Permissions (OR)**

```php
// User needs ANY of these permissions
$this->middleware('permission:client-portal-clients-list|client-portal-clients-view', ['only' => ['index', 'show']]);
```

### **Pattern 3: Multiple Methods**

```php
// Same permission for multiple methods
$this->middleware('permission:client-portal-clients-create', ['only' => ['create', 'store']]);
```

### **Pattern 4: Different Permissions per Method**

```php
// Different permissions for different methods
$this->middleware('permission:client-portal-clients-list|client-portal-clients-view', ['only' => ['index', 'show']]);
$this->middleware('permission:client-portal-clients-create', ['only' => ['create', 'store']]);
$this->middleware('permission:client-portal-clients-edit', ['only' => ['edit', 'update']]);
$this->middleware('permission:client-portal-clients-delete', ['only' => ['destroy']]);
```

---

## ✅ **Controllers with Permissions**

### **Client Controllers** (6 Controllers)
```
✓ AuthController → No permissions (public + auth:client)
✓ DashboardController → auth:client only
✓ TrademarksController → auth:client only
✓ PatentsController → auth:client only
✓ CasesController → auth:client only
✓ NotesController → auth:client only
✓ ProfileController → auth:client only
```

**Note:** Client controllers use `auth:client` guard. No Spatie permissions needed because:
- Clients can only see their own data
- Access is controlled by relationships in PortalClientAccess
- CheckClientAccess middleware handles department access

### **Admin Controllers** (4 Controllers)
```
✓ AdminDashboardController
  ├─ auth (staff)
  └─ permission:client-portal-admin-dashboard

✓ ClientManagementController
  ├─ auth (staff)
  ├─ permission:client-portal-clients-list|client-portal-clients-view
  ├─ permission:client-portal-clients-create
  ├─ permission:client-portal-clients-edit
  └─ permission:client-portal-clients-delete

✓ ActivityLogController
  ├─ auth (staff)
  ├─ permission:client-portal-activity-logs-view
  └─ permission:client-portal-activity-logs-export

✓ NoteManagementController
  ├─ auth (staff)
  ├─ permission:client-portal-notes-view
  ├─ permission:client-portal-notes-resolve
  ├─ permission:client-portal-notes-response
  └─ permission:client-portal-notes-delete
```

---

## 🎨 **Permission-Based UI Elements**

### **In Admin Views:**

```blade
{{-- Create Button --}}
@can('client-portal-clients-create')
    <a href="{{ route('admin.client-portal.clients.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Create Client
    </a>
@endcan

{{-- Edit Button --}}
@can('client-portal-clients-edit')
    <a href="{{ route('admin.client-portal.clients.edit', $client->id) }}" class="btn btn-warning">
        <i class="fas fa-edit"></i> Edit
    </a>
@endcan

{{-- Delete Button --}}
@can('client-portal-clients-delete')
    <form method="POST" action="{{ route('admin.client-portal.clients.destroy', $client->id) }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">
            <i class="fas fa-trash"></i> Delete
        </button>
    </form>
@endcan

{{-- Resolve Note Button --}}
@can('client-portal-notes-resolve')
    <form method="POST" action="{{ route('admin.client-portal.notes.resolve', $note->id) }}">
        @csrf
        <button type="submit" class="btn btn-success">
            <i class="fas fa-check"></i> Resolve
        </button>
    </form>
@endcan
```

---

## 📚 **Complete Permission Reference**

### **All 20 Permissions:**

1. ✅ `client-portal-admin-dashboard`
2. ✅ `client-portal-clients-list`
3. ✅ `client-portal-clients-view`
4. ✅ `client-portal-clients-create`
5. ✅ `client-portal-clients-edit`
6. ✅ `client-portal-clients-delete`
7. ✅ `client-portal-access-grant`
8. ✅ `client-portal-access-revoke`
9. ✅ `client-portal-access-manage`
10. ✅ `client-portal-notes-view`
11. ✅ `client-portal-notes-resolve`
12. ✅ `client-portal-notes-response`
13. ✅ `client-portal-notes-delete`
14. ✅ `client-portal-activity-logs-view`
15. ✅ `client-portal-activity-logs-export`
16. ✅ `client-portal-notifications-send`
17. ✅ `client-portal-notifications-manage`
18. ✅ `client-portal-whatsapp-configure`
19. ✅ `client-portal-reports-view`
20. ✅ `client-portal-analytics-view`

**All created and assigned to admin role!** ✅

---

## 🎉 **Status: Complete**

- ✅ 20 permissions created
- ✅ All controllers updated with middleware
- ✅ Admin role assigned all permissions
- ✅ Manager role assigned read-only permissions
- ✅ Following Spatie pattern from UsersController
- ✅ Production-ready

**Your Client Portal is now fully permission-protected!** 🔐✨

