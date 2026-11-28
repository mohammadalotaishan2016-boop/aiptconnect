# 🚀 Setup FeeManagement Module on aipt5 Database

## ✅ **SAFE SETUP GUIDE**

Your production data is now safe. Follow these steps to set up the FeeManagement module on your `aipt5` database.

---

## 📋 **Prerequisites**

- ✅ Production database: `aipt5`
- ✅ Test database: `aipt_testing` (completely separate)
- ✅ Tests will NEVER touch aipt5

---

## 🔧 **Step-by-Step Setup**

### **Step 1: Update .env File**

Make sure your `.env` file points to `aipt5`:

```bash
cd /opt/lampp/htdocs/AIPT
nano .env  # or vim .env
```

Ensure these lines are set:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=aipt5
DB_USERNAME=root
DB_PASSWORD=
```

Save and exit.

---

### **Step 2: Clear Laravel Cache**

```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
```

---

### **Step 3: Verify Database Connection**

```bash
php artisan tinker
```

In Tinker, run:
```php
DB::connection()->getDatabaseName();
// Should output: "aipt5"

exit
```

---

### **Step 4: Run FeeManagement Migrations**

```bash
# This creates fee management tables in aipt5
php artisan migrate --path=Modules/FeeManagement/Database/Migrations
```

Expected output:
```
Migrating: 2025_10_09_000001_create_fee_management_tables
Migrated:  2025_10_09_000001_create_fee_management_tables
```

---

### **Step 5: Seed Permissions**

```bash
php artisan db:seed --class=Modules\\FeeManagement\\Database\\Seeders\\FeeManagementPermissionsSeeder
```

This creates all necessary permissions for the Fee Management module.

---

### **Step 6: (Optional) Seed Sample Data**

If you want sample data for testing:

```bash
php artisan db:seed --class=Modules\\FeeManagement\\Database\\Seeders\\FeeManagementDatabaseSeeder
```

⚠️ **Note**: This is optional and adds sample fee categories, types, and fees.

---

### **Step 7: Verify Installation**

```bash
php artisan tinker
```

In Tinker:
```php
// Check tables exist
DB::select("SHOW TABLES LIKE 'fee_%'");

// Check fee categories
\Modules\FeeManagement\Entities\FeeCategory::count();

// Check permissions
\Spatie\Permission\Models\Permission::where('name', 'like', 'fee%')->count();

exit
```

---

## 🎯 **Access the Module**

1. **Start your server** (if not running):
   ```bash
   php artisan serve
   ```

2. **Access the module**:
   - URL: `http://127.0.0.1:8000/fee-management`
   - Or via your main navigation menu

3. **Module Features**:
   - Fee Categories Management
   - Fee Types Management
   - Official Fees Management
   - Attorney Fees Management
   - Fee Schedules Management
   - Reports and Analytics
   - Multi-currency Support
   - Approval Workflows

---

## 🧪 **Running Tests (100% Safe)**

Tests now run ONLY on `aipt_testing` database:

```bash
# Setup test database (one-time)
php artisan migrate --env=testing

# Run tests (safe - never touches aipt5)
php artisan test --testsuite=FeeManagement

# Run specific test
php artisan test --filter=it_can_create_a_fee_category
```

**Your `aipt5` production data is NEVER touched by tests!**

---

## 📊 **Verify Tables Created in aipt5**

```bash
/opt/lampp/bin/mysql -u root aipt5 -e "SHOW TABLES LIKE 'fee_%';"
```

Should show:
```
fee_applications
fee_categories
fee_history
fee_schedule_items
fee_schedules
fee_types
fee_official_fees
fee_attorney_fees
```

---

## 🔐 **Assign Permissions to Users**

In your application, assign Fee Management permissions to roles:

```php
// Example: Give admin all fee management permissions
$role = Role::findByName('admin');
$role->givePermissionTo([
    'view_fees',
    'create_fees',
    'edit_fees',
    'delete_fees',
    'approve_fees',
    'view_fee_reports',
]);
```

Or via the UI if you have a permissions management page.

---

## 📚 **Additional Documentation**

- `README.md` - Module overview and features
- `INSTALLATION_GUIDE.md` - Detailed installation instructions
- `TESTING_GUIDE.md` - Testing documentation
- `QUICK_REFERENCE.md` - Quick reference guide
- `CRITICAL_SAFETY_NOTICE.md` - Important safety information

---

## ✅ **Safety Checklist**

Before proceeding:
- [ ] `.env` points to `aipt5`
- [ ] Backed up your database (recommended)
- [ ] Cleared Laravel cache
- [ ] Verified database connection
- [ ] Ready to run migrations

After setup:
- [ ] Migrations ran successfully
- [ ] Permissions seeded
- [ ] Module accessible in browser
- [ ] Tests run in separate database

---

## 🆘 **Troubleshooting**

### **Issue**: "Table already exists"
**Solution**: Tables were already created. Skip migrations or reset:
```bash
# Check if tables exist
/opt/lampp/bin/mysql -u root aipt5 -e "SHOW TABLES LIKE 'fee_%';"

# If they exist, you're good to go!
```

### **Issue**: "Permission already exists"
**Solution**: Permissions already seeded. This is fine - you can skip or use:
```bash
php artisan db:seed --class=Modules\\FeeManagement\\Database\\Seeders\\FeeManagementPermissionsSeeder
```

### **Issue**: "Class not found"
**Solution**: Run composer dump-autoload:
```bash
composer dump-autoload
php artisan config:clear
```

---

## 🎉 **You're All Set!**

Your FeeManagement module is now installed on `aipt5` and completely safe from any test operations.

**Production**: `aipt5` (protected)  
**Testing**: `aipt_testing` (isolated)  

No more data loss risk! 🛡️








