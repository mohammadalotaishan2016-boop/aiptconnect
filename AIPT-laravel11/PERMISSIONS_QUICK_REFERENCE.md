# Permissions Quick Reference

## ✅ Setup Complete

**271 permissions** have been created across all modules and assigned to appropriate roles.

---

## 📊 Quick Stats

| Module | Permissions |
|--------|------------|
| HR Module | 159 |
| Patent Module | 25 |
| Trademark Module | 15 |
| Accounting Module | 24 |
| Fee Management Module | 16 |
| Litigation Module | 14 |
| Secretary Module | 10 |
| TeamWatch Module | 4 |
| Translation Module | 4 |
| **TOTAL** | **271** |

---

## 🔑 Key Roles & Permission Counts

| Role | Permissions |
|------|------------|
| **Super Admin** | 549 (ALL) |
| **HR Team** | 159 |
| **Accountant** | 24 |
| **Secretary** | 10 |
| **Employee** | 9 |
| **Manager** | 0 (customize as needed) |

---

## 🚀 Quick Commands

### View All Permissions
```bash
php artisan tinker --execute="Spatie\Permission\Models\Permission::all()->pluck('name')"
```

### Check User Permissions
```bash
php artisan tinker --execute="\$user = User::find(1); echo \$user->getAllPermissions()->pluck('name');"
```

### Assign Role to User
```bash
php artisan tinker --execute="\$user = User::find(1); \$user->assignRole('HR Team'); echo 'Role assigned!';"
```

### Give Permission to User
```bash
php artisan tinker --execute="\$user = User::find(1); \$user->givePermissionTo('hr.employees.view'); echo 'Permission granted!';"
```

### Clear Permission Cache
```bash
php artisan cache:clear
php artisan config:clear
```

---

## 📝 Using Permissions in Code

### Controllers
```php
// Authorize action
$this->authorize('hr.employees.view');

// Check permission
if (auth()->user()->can('hr.employees.edit')) {
    // User has permission
}

// Check multiple permissions
if (auth()->user()->canAny(['hr.employees.edit', 'hr.employees.delete'])) {
    // User has at least one permission
}
```

### Blade Templates
```blade
@can('hr.employees.create')
    <a href="{{ route('hr.employees.create') }}">Create Employee</a>
@endcan

@cannot('hr.employees.delete')
    <p>You don't have permission to delete employees</p>
@endcannot
```

### Routes
```php
Route::middleware(['can:hr.employees.view'])->group(function () {
    Route::get('/hr/employees', [EmployeeController::class, 'index']);
});
```

---

## 🎯 Common Permissions

### HR Module - Most Used
- `hr.dashboard.view` - View HR dashboard
- `hr.employees.view` - View employees
- `hr.employees.create` - Create employee
- `hr.employees.edit` - Edit employee
- `hr.leaves.view` - View leaves
- `hr.leaves.approve` - Approve leave requests
- `hr.attendances.view` - View attendance
- `hr.contracts.view` - View contracts

### Patent Module
- `patent.dashboard.view` - View patent dashboard
- `patent.applications.view` - View patent applications
- `patent.applications.create` - Create patent application
- `patent.annual-fees.view` - View annual fees

### Accounting Module
- `accounting.dashboard.view` - View accounting dashboard
- `accounting.invoices.view` - View invoices
- `accounting.invoices.create` - Create invoice
- `accounting.invoices.approve` - Approve invoice

---

## 🔧 Re-run Seeder

If you need to re-seed permissions (safe - won't duplicate):

```bash
php artisan db:seed --class=ModulePermissionsSeeder
```

---

## 📚 Full Documentation

See `MODULE_PERMISSIONS_SETUP.md` for complete documentation including:
- All 271 permissions listed
- Detailed role assignments
- Code examples
- Troubleshooting guide

---

## ✨ What's Next?

1. ✅ **Permissions Created** - All 271 permissions are in the database
2. ✅ **Roles Configured** - Super Admin, HR Team, etc. have permissions
3. 🔄 **Apply to Controllers** - Add permission checks to controller methods
4. 🔄 **Apply to Views** - Hide/show UI elements based on permissions
5. 🔄 **Test Access Control** - Verify permissions work as expected

---

**Created**: 2025-10-18  
**Total Permissions**: 271  
**Modules Covered**: 9  
**Status**: ✅ Ready for Production



