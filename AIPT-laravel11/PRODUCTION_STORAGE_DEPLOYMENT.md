# 🚨 Production Storage Deployment - URGENT FIX

## ⚠️ **Current Issue**

**Error:** `404 Not Found` on production  
**URL:** `https://aipterp.com/storage/PT_files/68ff469dbc1d8_128_1.pdf`

**Cause:** Storage system not set up on production server yet.

---

## 🔧 **Immediate Fix for Production**

### **Option 1: Quick Fix (Recommended for Immediate Relief)**

SSH into production server and run:

```bash
# Navigate to project directory
cd /path/to/your/project  # Usually /var/www/html or /opt/lampp/htdocs/AIPT

# Create storage directory
mkdir -p storage/app/public/PT_files
chmod -R 775 storage/app/public/PT_files

# Create symbolic link
php artisan storage:link

# Set proper ownership (adjust user as needed)
chown -R www-data:www-data storage/app/public/PT_files

# Verify symbolic link
ls -la public/storage
```

**Expected output:**
```
public/storage -> /full/path/to/storage/app/public
```

### **Option 2: Copy Existing Files + Setup Storage**

If you have files already uploaded in production:

```bash
# 1. Check if files exist in old location
ls -la public/PT_files/

# 2. Create new storage directory
mkdir -p storage/app/public/PT_files
chmod -R 775 storage/app/public/PT_files

# 3. Copy existing files to new location
cp -r public/PT_files/* storage/app/public/PT_files/

# 4. Create symbolic link
php artisan storage:link

# 5. Verify files copied
ls -la storage/app/public/PT_files/

# 6. Set permissions
chown -R www-data:www-data storage/app/public/PT_files
```

---

## 🚀 **Complete Deployment Steps**

### **Step 1: Backup Current Files**

```bash
# Create backup directory
mkdir -p ~/backups/PT_files_backup_$(date +%Y%m%d)

# Backup existing files (if any)
cp -r public/PT_files/* ~/backups/PT_files_backup_$(date +%Y%m%d)/ 2>/dev/null || echo "No files to backup"

# Verify backup
ls -la ~/backups/PT_files_backup_$(date +%Y%m%d)/
```

### **Step 2: Deploy Code Changes**

```bash
# Pull latest code from git
git fetch origin
git checkout master3  # or your production branch
git pull origin master3

# Or if you have local changes committed:
git push origin master3
# Then on production:
git pull origin master3
```

### **Step 3: Setup Storage Structure**

```bash
# Create directory
mkdir -p storage/app/public/PT_files

# Set permissions
chmod -R 775 storage/app/public
chmod -R 775 storage/app/public/PT_files

# Create symbolic link (if not exists)
php artisan storage:link

# If link already exists and causing issues:
rm -f public/storage
php artisan storage:link
```

### **Step 4: Migrate Existing Files**

```bash
# Copy files from old to new location
if [ -d "public/PT_files" ]; then
    cp -r public/PT_files/* storage/app/public/PT_files/ 2>/dev/null
    echo "Files copied to storage"
else
    echo "No files to migrate"
fi

# Verify files
ls -la storage/app/public/PT_files/
```

### **Step 5: Set Ownership & Permissions**

```bash
# Set web server ownership (adjust based on your server)
# For Apache (Ubuntu/Debian):
chown -R www-data:www-data storage/

# For Apache (CentOS/RHEL):
# chown -R apache:apache storage/

# For Nginx:
# chown -R nginx:nginx storage/

# Ensure proper permissions
chmod -R 775 storage/app/public/PT_files
```

### **Step 6: Clear Cache**

```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan view:clear
php artisan route:clear

# If using OPcache, restart PHP-FPM
sudo systemctl restart php8.1-fpm  # Adjust PHP version
```

### **Step 7: Test**

```bash
# Create a test file
echo "test" > storage/app/public/PT_files/test.txt

# Try to access via browser
# https://aipterp.com/storage/PT_files/test.txt

# Should show "test"

# If working, remove test file
rm storage/app/public/PT_files/test.txt
```

---

## 🧪 **Verification Checklist**

After deployment, verify each item:

- [ ] Directory exists: `storage/app/public/PT_files/`
- [ ] Permissions correct: `775` or `755`
- [ ] Symbolic link exists: `public/storage → storage/app/public`
- [ ] Files accessible via browser: `https://aipterp.com/storage/PT_files/test.txt`
- [ ] Old files migrated (if applicable)
- [ ] New uploads working
- [ ] File downloads working from Patent module

---

## 🔍 **Troubleshooting**

### **Problem: Symbolic link not working**

```bash
# Check if link exists
ls -la public/storage

# Remove old link
rm -f public/storage

# Recreate
php artisan storage:link

# Verify
ls -la public/storage
# Should show: public/storage -> /full/path/to/storage/app/public
```

### **Problem: Permission denied**

```bash
# Fix storage permissions
chmod -R 775 storage/
chown -R www-data:www-data storage/

# Fix public/storage link permissions
chmod 775 public/storage
```

### **Problem: 404 still appearing**

```bash
# Check if file actually exists
ls -la storage/app/public/PT_files/68ff469dbc1d8_128_1.pdf

# Check symbolic link
ls -la public/storage/PT_files/68ff469dbc1d8_128_1.pdf

# Check web server can read
sudo -u www-data cat storage/app/public/PT_files/68ff469dbc1d8_128_1.pdf
```

### **Problem: SELinux blocking access** (CentOS/RHEL)

```bash
# Check SELinux status
getenforce

# If Enforcing, allow Apache to read storage
chcon -R -t httpd_sys_rw_content_t storage/app/public/
chcon -R -t httpd_sys_rw_content_t public/storage

# Or permanently allow
semanage fcontext -a -t httpd_sys_rw_content_t "/path/to/storage/app/public(/.*)?"
restorecon -R storage/app/public/
```

---

## 📋 **Quick Commands Reference**

### **One-Line Setup (Use with Caution)**

```bash
cd /path/to/project && mkdir -p storage/app/public/PT_files && chmod -R 775 storage/app/public/PT_files && php artisan storage:link && chown -R www-data:www-data storage/ && php artisan cache:clear && echo "Storage setup complete!"
```

### **Check Current Status**

```bash
# Check directory
ls -la storage/app/public/ | grep PT_files

# Check symbolic link
ls -la public/storage

# Check permissions
stat storage/app/public/PT_files

# Check ownership
ls -la storage/app/public/PT_files
```

---

## 🎯 **Expected Results**

### **Before Fix**
```
❌ https://aipterp.com/storage/PT_files/68ff469dbc1d8_128_1.pdf
→ 404 Not Found
```

### **After Fix**
```
✅ https://aipterp.com/storage/PT_files/68ff469dbc1d8_128_1.pdf
→ File downloads successfully
```

---

## 🔄 **Alternative: Temporary Fallback**

If you need immediate access while fixing storage, you can temporarily revert views:

**In applications/edit.blade.php** (line 398):
```blade
<!-- Temporary fix - check both locations -->
@if($history->file_path)
    @php
        $storagePath = 'storage/PT_files/' . $history->file_path;
        $publicPath = 'PT_files/' . $history->file_path;
        $filePath = file_exists(public_path($storagePath)) ? $storagePath : $publicPath;
    @endphp
    <a href="{{ asset($filePath) }}" target="_blank">View</a>
@endif
```

**But this is NOT recommended** - Fix the storage properly instead!

---

## 📞 **Support Commands**

### **Get Server Info**

```bash
# PHP version
php -v

# Laravel version
php artisan --version

# Storage disk info
df -h storage/

# Web server user
ps aux | grep -E 'apache|nginx|httpd' | grep -v grep | head -1

# Check if artisan works
php artisan list | grep storage
```

---

## ⚡ **Super Quick Fix Script**

Create this file as `fix_storage_production.sh`:

```bash
#!/bin/bash

echo "🚀 Starting storage fix for production..."

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
NC='\033[0m' # No Color

# Get project directory
PROJECT_DIR=$(pwd)
echo "Project directory: $PROJECT_DIR"

# Create storage directory
echo "📁 Creating storage directory..."
mkdir -p storage/app/public/PT_files
chmod -R 775 storage/app/public/PT_files

# Create symbolic link
echo "🔗 Creating symbolic link..."
if [ -L public/storage ]; then
    echo "Link already exists, recreating..."
    rm -f public/storage
fi
php artisan storage:link

# Copy old files if they exist
if [ -d "public/PT_files" ] && [ "$(ls -A public/PT_files)" ]; then
    echo "📦 Migrating existing files..."
    cp -r public/PT_files/* storage/app/public/PT_files/ 2>/dev/null
    echo "${GREEN}✅ Files migrated${NC}"
fi

# Set permissions
echo "🔐 Setting permissions..."
chown -R www-data:www-data storage/
chmod -R 775 storage/app/public/PT_files

# Clear cache
echo "🧹 Clearing cache..."
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# Verify
echo ""
echo "🔍 Verification:"
echo "-------------------"
ls -la public/storage 2>/dev/null && echo "${GREEN}✅ Symbolic link OK${NC}" || echo "${RED}❌ Symbolic link FAILED${NC}"
ls -la storage/app/public/PT_files/ | head -5 && echo "${GREEN}✅ Directory OK${NC}" || echo "${RED}❌ Directory FAILED${NC}"

echo ""
echo "${GREEN}🎉 Storage setup complete!${NC}"
echo ""
echo "Test URL: https://aipterp.com/storage/PT_files/test.txt"
echo ""
```

Make it executable and run:
```bash
chmod +x fix_storage_production.sh
./fix_storage_production.sh
```

---

## 📝 **Post-Deployment Checklist**

- [ ] Storage directory created
- [ ] Symbolic link working
- [ ] Files migrated (if applicable)
- [ ] Permissions set correctly
- [ ] Cache cleared
- [ ] Test upload working
- [ ] Test download working
- [ ] Old files still accessible
- [ ] New files saving correctly
- [ ] 404 errors resolved

---

## 🎯 **Final Notes**

1. **Backup first** - Always backup before making changes
2. **Test access** - Verify a test file before considering complete
3. **Monitor logs** - Check Laravel logs for any errors
4. **Update team** - Inform team after deployment
5. **Document** - Note any server-specific changes

---

**Priority:** 🔴 **URGENT - Production Issue**  
**Status:** ⏳ **Awaiting Deployment**  
**Impact:** High - Files cannot be accessed  
**Time to Fix:** ~5-10 minutes  

---

*Follow these steps to resolve the 404 error on production. If issues persist, check server logs at `/var/log/apache2/error.log` or `/var/log/nginx/error.log`*

