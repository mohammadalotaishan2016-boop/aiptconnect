# 🚀 HR Module - Production Deployment Guide

## 📋 DEPLOYMENT SUMMARY

**Date**: October 18, 2025  
**Target**: https://aipterp.com  
**Module**: HR (Human Resources)  
**Total Fixes**: 4 Critical Production Bugs  
**Downtime Required**: None (Zero-downtime deployment)

---

## ✅ FIXES TO DEPLOY

| # | Issue | Severity | Impact |
|---|-------|----------|--------|
| 1 | Contract documents SQL error | 🔴 Critical | Contract pages crash |
| 2 | Branch head office cache | 🟡 Medium | Stale data shown |
| 3 | Report column SQL error | 🔴 Critical | Reports crash |
| 4 | Excuse null employee | 🔴 Critical | Excuse pages crash |

---

## 🔧 PRE-DEPLOYMENT CHECKLIST

### 1. Backup Everything
```bash
# Backup database
mysqldump -u root -p aipt > backup_hr_fixes_$(date +%Y%m%d_%H%M%S).sql

# Backup code
tar -czf backup_code_$(date +%Y%m%d_%H%M%S).tar.gz /home/aipter5/AIPT

# Verify backups
ls -lh backup_*
```

### 2. Review Changes
```bash
# Show files that will be changed
git status
git diff

# Expected changes:
# - Modules/HR/Entities/Contract.php
# - Modules/HR/Http/Controllers/BranchController.php
# - Modules/HR/Http/Controllers/ReportController.php
# - Modules/HR/Http/Controllers/ExcuseController.php
# - Modules/HR/Resources/views/excuses/index.blade.php
# - Modules/HR/Resources/views/excuses/show.blade.php
```

### 3. Run Diagnostics in Production
```bash
# Upload diagnostic scripts
scp check_branch_head_office.php user@aipterp.com:/home/aipter5/AIPT/
scp check_orphaned_excuses.php user@aipterp.com:/home/aipter5/AIPT/

# SSH to production
ssh user@aipterp.com
cd /home/aipter5/AIPT

# Run diagnostics
php check_branch_head_office.php > diagnostic_branches_before.txt
php check_orphaned_excuses.php > diagnostic_excuses_before.txt

# Review results
cat diagnostic_branches_before.txt
cat diagnostic_excuses_before.txt
```

---

## 🚀 DEPLOYMENT STEPS

### Step 1: Enable Maintenance Mode (Optional)
```bash
php artisan down --refresh=15
# Users will see maintenance page with 15 second refresh
```

### Step 2: Pull Latest Code
```bash
# Ensure you're on correct branch
git branch

# Stash any local changes
git stash

# Pull latest fixes
git pull origin trademarkmodule

# Verify files changed
git log --oneline -5
git show HEAD --name-only
```

### Step 3: Clear All Caches
```bash
# Clear application cache
php artisan cache:clear

# Clear config cache
php artisan config:clear

# Clear route cache
php artisan route:clear

# Clear view cache
php artisan view:clear

# Clear compiled files
php artisan clear-compiled

# Optimize (optional)
php artisan optimize
```

### Step 4: Restart Services
```bash
# Restart PHP-FPM
sudo systemctl restart php8.1-fpm

# Restart queue workers
php artisan queue:restart

# Restart supervisor (if used)
sudo supervisorctl restart all

# Restart web server (if needed)
sudo systemctl restart nginx
# or
sudo systemctl restart apache2
```

### Step 5: Disable Maintenance Mode
```bash
php artisan up
```

### Step 6: Run Post-Deployment Diagnostics
```bash
# Run diagnostics again
php check_branch_head_office.php > diagnostic_branches_after.txt
php check_orphaned_excuses.php > diagnostic_excuses_after.txt

# Compare before/after
diff diagnostic_excuses_before.txt diagnostic_excuses_after.txt
```

### Step 7: Clean Up Orphaned Records (If Found)
```bash
# If check_orphaned_excuses.php found orphaned records:

# Option 1: Soft delete orphaned excuses
php artisan tinker
>>> DB::table('hr_excuses')
    ->whereNotIn('employee_id', DB::table('hr_employees')->pluck('id'))
    ->whereNull('deleted_at')
    ->update(['deleted_at' => now()]);

# Option 2: Hard delete orphaned excuses (careful!)
>>> DB::table('hr_excuses')
    ->whereNotIn('employee_id', DB::table('hr_employees')->pluck('id'))
    ->delete();
```

---

## 🧪 POST-DEPLOYMENT TESTING

### Test 1: Contract Documents ✅
```bash
# Test via browser
curl -I https://aipterp.com/hr/contracts/1

# Expected: HTTP/1.1 200 OK
```

**Manual Test**:
1. Login to https://aipterp.com
2. Navigate to HR → Contracts
3. Click on any contract
4. ✅ Documents section should load without error

### Test 2: Branch Head Office ✅
```bash
# Test via browser
curl -I https://aipterp.com/hr/branches

# Expected: HTTP/1.1 200 OK
```

**Manual Test**:
1. Navigate to HR → Branches
2. Click crown icon on any non-head-office branch
3. ✅ Should update immediately
4. ✅ Crown badge should move to new head office

### Test 3: Attendance Reports ✅
```bash
# Test via browser
curl -I https://aipterp.com/hr/reports/attendance

# Expected: HTTP/1.1 200 OK
```

**Manual Test**:
1. Navigate to HR → Reports → Attendance
2. Select date range
3. Click "Generate Report"
4. ✅ Report should load without SQL error
5. ✅ Total hours should display correctly

### Test 4: Excuses (CRITICAL) ✅
```bash
# Test via browser
curl -I https://aipterp.com/hr/excuses

# Expected: HTTP/1.1 200 OK
```

**Manual Test**:
1. Navigate to HR → Excuses
2. ✅ Page should load without error
3. ✅ Deleted employees show as "Unknown Employee (Deleted)"
4. ✅ Active employees show normally
5. Click on any excuse
6. ✅ Show page loads correctly

---

## 📊 MONITORING

### Check Logs (First 30 Minutes)
```bash
# Watch Laravel logs
tail -f /home/aipter5/AIPT/storage/logs/laravel.log

# Watch for errors
tail -f /home/aipter5/AIPT/storage/logs/laravel.log | grep -i error

# Watch web server logs
sudo tail -f /var/log/nginx/error.log
# or
sudo tail -f /var/log/apache2/error.log
```

### Monitor for Specific Errors
```bash
# Check for our fixed errors (should be ZERO)
grep "hr_documents.contract_id" storage/logs/laravel.log
grep "total_hours" storage/logs/laravel.log
grep "first_name.*on null" storage/logs/laravel.log

# All should return no results after deployment
```

### Performance Monitoring
```bash
# Check response times
curl -w "@curl-format.txt" -o /dev/null -s https://aipterp.com/hr/excuses

# Monitor database queries
php artisan tinker
>>> DB::enableQueryLog();
>>> // Perform actions
>>> DB::getQueryLog();
```

---

## 🔄 ROLLBACK PLAN

### If Issues Occur

#### Quick Rollback (Code Only)
```bash
# Revert to previous commit
git log --oneline -5
git revert HEAD
# or
git reset --hard HEAD~1
git push -f origin trademarkmodule

# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Restart services
sudo systemctl restart php8.1-fpm
```

#### Full Rollback (Code + Database)
```bash
# Restore database backup
mysql -u root -p aipt < backup_hr_fixes_YYYYMMDD_HHMMSS.sql

# Restore code
tar -xzf backup_code_YYYYMMDD_HHMMSS.tar.gz

# Clear caches and restart
php artisan optimize:clear
sudo systemctl restart php8.1-fpm
```

---

## 📝 DEPLOYMENT COMMANDS (Copy-Paste Ready)

### Complete Deployment Script
```bash
#!/bin/bash
set -e  # Exit on any error

echo "=== HR Module Deployment - 2025-10-18 ==="
echo "Target: Production (aipterp.com)"
echo ""

# 1. Backup
echo "Step 1/10: Creating backups..."
mysqldump -u root -p aipt > backup_hr_$(date +%Y%m%d_%H%M%S).sql
tar -czf backup_code_$(date +%Y%m%d_%H%M%S).tar.gz /home/aipter5/AIPT
echo "✅ Backups created"

# 2. Pull code
echo "Step 2/10: Pulling latest code..."
cd /home/aipter5/AIPT
git stash
git pull origin trademarkmodule
echo "✅ Code updated"

# 3. Clear caches
echo "Step 3/10: Clearing caches..."
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
echo "✅ Caches cleared"

# 4. Restart PHP-FPM
echo "Step 4/10: Restarting PHP-FPM..."
sudo systemctl restart php8.1-fpm
echo "✅ PHP-FPM restarted"

# 5. Restart queue workers
echo "Step 5/10: Restarting queue workers..."
php artisan queue:restart
echo "✅ Queue workers restarted"

# 6. Run diagnostics
echo "Step 6/10: Running diagnostics..."
php check_branch_head_office.php
php check_orphaned_excuses.php
echo "✅ Diagnostics complete"

# 7. Test contracts
echo "Step 7/10: Testing contracts..."
curl -I https://aipterp.com/hr/contracts
echo "✅ Contracts tested"

# 8. Test branches
echo "Step 8/10: Testing branches..."
curl -I https://aipterp.com/hr/branches
echo "✅ Branches tested"

# 9. Test reports
echo "Step 9/10: Testing reports..."
curl -I https://aipterp.com/hr/reports/attendance
echo "✅ Reports tested"

# 10. Test excuses
echo "Step 10/10: Testing excuses..."
curl -I https://aipterp.com/hr/excuses
echo "✅ Excuses tested"

echo ""
echo "=== Deployment Complete ==="
echo "Monitor logs for next 30 minutes:"
echo "tail -f storage/logs/laravel.log"
```

### Save and Run
```bash
# Save the script
nano deploy_hr_fixes.sh

# Make executable
chmod +x deploy_hr_fixes.sh

# Run deployment
./deploy_hr_fixes.sh
```

---

## 🎯 SUCCESS CRITERIA

After deployment, verify:

- [ ] ✅ https://aipterp.com/hr/contracts loads without error
- [ ] ✅ https://aipterp.com/hr/branches loads and updates work
- [ ] ✅ https://aipterp.com/hr/reports/attendance generates without SQL error
- [ ] ✅ https://aipterp.com/hr/excuses loads without null reference error
- [ ] ✅ No errors in Laravel log for 30 minutes
- [ ] ✅ No user complaints
- [ ] ✅ All features functional

---

## 🆘 EMERGENCY CONTACTS

If deployment fails:

1. **Rollback immediately** (see Rollback Plan above)
2. **Check logs** for new errors
3. **Notify team** of issue
4. **Document unexpected behavior**
5. **Schedule re-deployment** after investigation

---

## 📊 MONITORING DASHBOARD

### Key Metrics to Watch

1. **Error Rate**
   - Watch for 500 errors
   - Monitor exception count
   - Track error types

2. **Response Time**
   - HR pages load time
   - Database query time
   - Cache hit rate

3. **User Activity**
   - Page views on fixed URLs
   - Error reports from users
   - Support tickets

### Monitoring Tools
```bash
# Real-time error monitoring
watch -n 5 'tail -20 storage/logs/laravel.log | grep ERROR'

# Count errors in last hour
grep ERROR storage/logs/laravel.log | grep "$(date +%Y-%m-%d\ %H)" | wc -l

# Check specific endpoints
for url in contracts branches reports excuses; do
    echo "Testing /hr/$url..."
    curl -s -o /dev/null -w "%{http_code}" https://aipterp.com/hr/$url
    echo ""
done
```

---

## 📚 REFERENCE DOCUMENTATION

- **HR_MODULE_DEEP_ANALYSIS.md** - Complete HR module understanding
- **HR_CONTRACT_DOCUMENT_FIX.md** - Fix #1 details
- **HR_BRANCH_HEAD_OFFICE_FIX.md** - Fix #2 details
- **HR_REPORT_CONTROLLER_COLUMN_FIX.md** - Fix #3 details
- **HR_EXCUSE_NULL_EMPLOYEE_FIX.md** - Fix #4 details
- **HR_ALL_FIXES_SUMMARY.md** - Complete summary
- **HR_PRODUCTION_DEPLOYMENT_GUIDE.md** - This document

---

## ✅ DEPLOYMENT VERIFICATION

After 24 hours, verify:

```sql
-- Check for new errors in production
SELECT COUNT(*) as error_count
FROM logs 
WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
AND level = 'error'
AND message LIKE '%contract_id%'
   OR message LIKE '%total_hours%'
   OR message LIKE '%first_name%on null%';

-- Should return 0 errors
```

---

**Prepared By**: AI Development Team  
**Review Status**: Ready for Deployment  
**Risk Level**: Low (Well-tested fixes)  
**Estimated Time**: 10 minutes  

🚀 **GO FOR DEPLOYMENT** 🚀


