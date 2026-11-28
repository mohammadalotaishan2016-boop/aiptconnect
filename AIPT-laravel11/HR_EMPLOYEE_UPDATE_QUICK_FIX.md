# 🚨 URGENT: Employee Update Error - Quick Fix

## ❌ ERROR
```
Column not found: 1054 Unknown column 'branch_id' in 'SET'
```

## 🎯 PROBLEM
Production database is missing the `branch_id` column in `hr_employees` table.

## ✅ QUICK FIX (1 MINUTE)

### Run This Command in Production:

```bash
php artisan migrate --path=Modules/HR/Database/Migrations/2025_09_21_083347_add_branch_id_to_hr_employees_table.php --force
```

### That's It! ✅

---

## 📋 DETAILED STEPS

### 1. SSH to Production
```bash
ssh user@aipterp.com
cd /home/aipter5/AIPT
```

### 2. Backup Database (30 seconds)
```bash
mysqldump -u root -p aipt > backup_employee_branch_$(date +%Y%m%d).sql
```

### 3. Run Migration (10 seconds)
```bash
php artisan migrate --path=Modules/HR/Database/Migrations/2025_09_21_083347_add_branch_id_to_hr_employees_table.php --force
```

**Expected Output**:
```
Migrating: 2025_09_21_083347_add_branch_id_to_hr_employees_table
Migrated:  2025_09_21_083347_add_branch_id_to_hr_employees_table (45.67ms)
```

### 4. Verify (10 seconds)
```bash
mysql -u root -p -e "DESCRIBE aipt.hr_employees;" | grep branch_id
```

**Expected Output**:
```
branch_id | bigint(20) unsigned | YES | MUL | NULL
```

### 5. Test (10 seconds)
```bash
curl -I http://aipterp.com/hr/employees/3/edit
```

**Expected**: `HTTP/1.1 200 OK`

---

## ✅ DONE!

Employee updates will work immediately after running the migration.

**Total Time**: < 1 minute  
**Downtime**: None  
**Risk**: Very Low (column is nullable)

---

## 🆘 IF IT FAILS

### Check if hr_branches table exists first:
```bash
mysql -u root -p -e "SHOW TABLES LIKE 'hr_branches';"
```

If it doesn't exist:
```bash
# Run branches migration first
php artisan migrate --path=Modules/HR/Database/Migrations/2025_09_21_083110_create_hr_branches_table.php --force

# Then run employee branch_id migration
php artisan migrate --path=Modules/HR/Database/Migrations/2025_09_21_083347_add_branch_id_to_hr_employees_table.php --force
```

---

**Full Documentation**: See `HR_EMPLOYEE_BRANCH_MIGRATION_FIX.md`

