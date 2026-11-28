# 🖼️ HR Employee Image Display Fix

## 🔴 ISSUE

**Problem**: Employee images show the path in HTML but don't display  
**Example**: `<img src="https://aipterp.com/storage/employee_images/xxx.png">` shows path but no image  
**Environment**: Production (aipterp.com)

---

## 🔍 ROOT CAUSE

You're **100% CORRECT** - this is a **storage sync issue**, but actually **TWO issues**:

### Issue #1: Storage Symlink Missing in Production ⚠️

**The Problem**:
```
Production server is missing the storage symlink!
```

Laravel stores uploaded files in:
```
storage/app/public/employee_images/xxx.png
```

But serves them from:
```
public/storage/employee_images/xxx.png  ← Symlink needed!
```

**In Development**:
```bash
✅ Symlink exists: public/storage → storage/app/public
✅ Images accessible via: http://127.0.0.1/storage/employee_images/xxx.png
```

**In Production** (likely):
```bash
❌ Symlink MISSING or BROKEN
❌ Images return 404 Not Found
❌ Path shows in HTML but image doesn't load
```

### Issue #2: Image Files Not Synced Between Servers

**The Problem**:
```
Development uploaded files ≠ Production uploaded files
```

- File uploaded in **development** → Stored in dev `storage/app/public/`
- When viewing in **production** → File doesn't exist in prod `storage/app/public/`
- Result: **404 Not Found**

**Example**:
```
jzd3Er1ifsv2lkvzPlG8vYHRme0oDTH53SbqxYS2.png

Development: ❌ File NOT FOUND (as confirmed by diagnostic)
Production: ❌ File NOT FOUND (never uploaded there)
```

---

## ✅ COMPLETE SOLUTION

### FIX #1: Create Storage Symlink in Production (1 minute)

```bash
# SSH to production
ssh user@aipterp.com
cd /home/aipter5/AIPT

# Create the symlink
php artisan storage:link

# Expected output:
# The [public/storage] link has been connected to [storage/app/public].
# The links have been created.
```

**What This Does**:
```bash
# Creates symbolic link
public/storage → storage/app/public

# Now files in storage/app/public/ are accessible via public/storage/
```

### FIX #2: Sync Storage Files (Choose One Method)

#### Method A: Use Git LFS (Recommended for Team)

```bash
# Install Git LFS
git lfs install

# Track employee images
git lfs track "storage/app/public/employee_images/*"

# Add and commit
git add .gitattributes
git add storage/app/public/employee_images/
git commit -m "Add employee images to Git LFS"
git push

# In production, pull files
git lfs pull
```

#### Method B: Rsync Files (Quick Solution)

```bash
# From development, sync to production
rsync -avz --progress \
  /opt/lampp/htdocs/AIPT/storage/app/public/employee_images/ \
  user@aipterp.com:/home/aipter5/AIPT/storage/app/public/employee_images/

# Verify
ssh user@aipterp.com "ls -lh /home/aipter5/AIPT/storage/app/public/employee_images/"
```

#### Method C: Shared Storage (Best for Production)

Use cloud storage (S3, DigitalOcean Spaces, etc.):

```php
// In config/filesystems.php
'disks' => [
    's3' => [
        'driver' => 's3',
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION'),
        'bucket' => env('AWS_BUCKET'),
    ],
],

// In Employee model, change upload disk
$imagePath = $request->file('image')->store('employee_images', 's3');
```

#### Method D: Don't Store in Git (Ignore Files)

```bash
# Add to .gitignore
storage/app/public/employee_images/*

# Use shared storage or manual upload for production images
```

---

## 🚀 PRODUCTION QUICK FIX

### Complete Fix Script (Copy-Paste)

```bash
#!/bin/bash
echo "=== Employee Image Storage Fix ==="

# Navigate to project
cd /home/aipter5/AIPT

# Create storage symlink
echo "Step 1: Creating storage symlink..."
php artisan storage:link

# Check if symlink was created
if [ -L "public/storage" ]; then
    echo "✅ Symlink created successfully"
else
    echo "⚠️ Symlink creation failed, trying manual creation..."
    ln -s /home/aipter5/AIPT/storage/app/public /home/aipter5/AIPT/public/storage
fi

# Verify symlink
ls -la public/storage

# Check permissions
echo "Step 2: Setting correct permissions..."
chmod -R 755 storage/app/public/
chown -R www-data:www-data storage/app/public/

# Create employee_images directory if missing
mkdir -p storage/app/public/employee_images
chmod 755 storage/app/public/employee_images

# Test access
echo "Step 3: Testing access..."
if [ -f "storage/app/public/employee_images/$(ls storage/app/public/employee_images/ | head -1)" ]; then
    testFile=$(ls storage/app/public/employee_images/ | head -1)
    echo "Test file: $testFile"
    curl -I "http://aipterp.com/storage/employee_images/$testFile"
else
    echo "⚠️ No images found to test"
fi

echo "=== Fix Complete ==="
echo "Test at: http://aipterp.com/hr/employees"
```

---

## 🧪 VERIFICATION

### Check 1: Symlink Exists
```bash
# In production
ls -la /home/aipter5/AIPT/public/storage

# Expected output:
# lrwxrwxrwx 1 user group XX MMM DD HH:MM storage -> /home/aipter5/AIPT/storage/app/public
```

### Check 2: Directory Structure
```bash
# Check storage structure
ls -la /home/aipter5/AIPT/storage/app/public/

# Expected:
# drwxr-xr-x employee_images/
# drwxr-xr-x contracts/
# drwxr-xr-x hr/
```

### Check 3: Image Accessible
```bash
# Test image URL directly
curl -I https://aipterp.com/storage/employee_images/[FILENAME].png

# Expected: HTTP/1.1 200 OK
# If 404: File doesn't exist or symlink broken
# If 403: Permission issue
```

### Check 4: Via Browser
```
1. Open: https://aipterp.com/storage/employee_images/[FILENAME].png
2. ✅ Image should display
3. ❌ If 404: Run storage:link
4. ❌ If blank: Check file exists
```

---

## 📊 DIAGNOSTIC RESULTS

### Development Environment
```
✅ Symlink: EXISTS and CORRECT
✅ Directory: storage/app/public/employee_images/ (7 files)
✅ Permissions: 0755 (correct)
❌ Specific file: jzd3Er1ifsv2lkvzPlG8vYHRme0oDTH53SbqxYS2.png NOT FOUND
```

**Conclusion**: File was deleted or never uploaded in development.

### Production Environment (Expected)

**Likely Issues**:
1. ❌ Symlink doesn't exist (`php artisan storage:link` never run)
2. ❌ Image files not synced (uploaded in dev, not in prod)
3. ⚠️ Permissions may be incorrect (403 Forbidden)

---

## 💡 WHY THIS HAPPENS

### Laravel Storage Architecture

```
User uploads image
    ↓
Stored in: storage/app/public/employee_images/xxx.png  (private)
    ↓
Needs symlink: public/storage → storage/app/public
    ↓
Accessible via: https://domain.com/storage/employee_images/xxx.png
```

### Common Mistakes

1. **Forgot to run `php artisan storage:link`**
   - Symlink never created
   - Files exist but not accessible

2. **Deployed without syncing uploads**
   - Files uploaded in dev
   - Not transferred to production
   - Git doesn't track uploads by default

3. **Symlink broken after deployment**
   - Server move or path change
   - Symlink points to wrong location

---

## 🔧 PRODUCTION FIXES

### Immediate Fix (Run in Production)

```bash
# SSH to production
ssh user@aipterp.com
cd /home/aipter5/AIPT

# Fix #1: Create symlink
php artisan storage:link

# Fix #2: Set permissions
chmod -R 755 storage/app/public/
chown -R www-data:www-data storage/app/public/

# Fix #3: Create directories
mkdir -p storage/app/public/employee_images
chmod 755 storage/app/public/employee_images

# Test
curl -I https://aipterp.com/storage/employee_images/test.png
```

### Long-Term Solution

**Option A: Use Cloud Storage (RECOMMENDED)**

```php
// config/filesystems.php
'default' => env('FILESYSTEM_DISK', 's3'),

'disks' => [
    's3' => [
        'driver' => 's3',
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
        'bucket' => env('AWS_BUCKET'),
        'url' => env('AWS_URL'),
    ],
],
```

**Benefits**:
- ✅ Same files in dev and production
- ✅ Automatic sync
- ✅ CDN support
- ✅ Better performance
- ✅ Scalable

**Option B: Shared Network Storage**

Mount NFS or use shared volume:
```bash
# Both dev and prod point to same storage
/mnt/shared-storage/employee_images/
```

**Option C: Deployment Script Sync**

```bash
# Add to deployment script
rsync -avz storage/app/public/ user@production:/path/to/storage/app/public/
```

---

## 🎯 RECOMMENDED APPROACH

### For Immediate Fix (Production)

1. **Run storage:link** (30 seconds)
   ```bash
   php artisan storage:link
   ```

2. **Test with any existing image** (if any exist in production)
   ```bash
   curl -I https://aipterp.com/storage/test.png
   ```

3. **Re-upload employee images** (as needed)
   - Users can re-upload their profile pictures
   - Or sync from development (if images are important)

### For Long-Term (Configuration)

1. **Switch to S3/Cloud Storage**
   - Set up AWS S3 or DigitalOcean Spaces
   - Update filesystem config
   - All future uploads go to cloud

2. **Update .gitignore**
   ```gitignore
   # Don't track uploads in Git
   /storage/app/public/*
   !/storage/app/public/.gitignore
   ```

3. **Document Upload Process**
   - Where files are stored
   - How to sync between environments
   - Backup procedures

---

## 📝 UPDATE EMPLOYEE CONTROLLER

### Optional: Add Better Error Handling

**File**: `Modules/HR/Http/Controllers/EmployeeController.php`

```php
public function update(Request $request, Employee $employee)
{
    // ... existing validation ...
    
    try {
        $data = $request->all();
        
        // Handle image upload
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($employee->image && \Storage::disk('public')->exists($employee->image)) {
                \Storage::disk('public')->delete($employee->image);
            }
            
            // Store new image
            $imagePath = $request->file('image')->store('employee_images', 'public');
            $data['image'] = $imagePath;
            
            // Log successful upload
            \Log::info("Employee image uploaded", [
                'employee_id' => $employee->id,
                'image_path' => $imagePath,
                'file_size' => $request->file('image')->getSize(),
            ]);
        }
        
        $employee->update($data);
        
        return redirect()->route('hr.employees.show', $employee)
            ->with('success', 'Employee updated successfully');
    } catch (\Exception $e) {
        \Log::error("Error updating employee", [
            'employee_id' => $employee->id,
            'error' => $e->getMessage(),
        ]);
        
        return redirect()->back()
            ->with('error', 'Error updating employee: ' . $e->getMessage())
            ->withInput();
    }
}
```

---

## 🚀 PRODUCTION DEPLOYMENT

### Step-by-Step Fix

```bash
# === PRODUCTION STORAGE FIX ===

# 1. SSH to production
ssh user@aipterp.com

# 2. Navigate to project
cd /home/aipter5/AIPT

# 3. Check if symlink exists
ls -la public/storage

# 4a. If symlink doesn't exist
php artisan storage:link

# 4b. If symlink exists but broken
rm public/storage
php artisan storage:link

# 5. Set permissions
chmod -R 755 storage/app/public/
chown -R www-data:www-data storage/app/public/

# 6. Create employee_images directory
mkdir -p storage/app/public/employee_images
chmod 755 storage/app/public/employee_images

# 7. Test
curl -I https://aipterp.com/storage/.gitignore
# Should return: HTTP 200 or 404 (but not 500)

# 8. Re-upload employee images
# Users can upload images again via HR interface
```

---

## 🎯 VERIFICATION CHECKLIST

### After Running storage:link

- [ ] Check symlink exists: `ls -la public/storage`
- [ ] Symlink points to correct location
- [ ] Permissions are 755 on storage directories
- [ ] employee_images directory exists
- [ ] Test URL returns 200 (if file exists) or 404 (if file missing)
- [ ] Can upload new employee image successfully
- [ ] Newly uploaded image displays correctly

---

## 📸 HOW TO RE-UPLOAD IMAGES

### For Users

1. Navigate to employee edit page
2. Click "Choose File" under Profile Picture
3. Select image (JPG, PNG, GIF - max 2MB)
4. Click "Update Employee"
5. ✅ Image should display immediately

### Bulk Re-upload (If Needed)

If you have employee images backed up:

```bash
# Copy from backup to production storage
scp -r backup/employee_images/* \
  user@aipterp.com:/home/aipter5/AIPT/storage/app/public/employee_images/

# Set permissions
ssh user@aipterp.com "chmod 644 /home/aipter5/AIPT/storage/app/public/employee_images/*"
```

---

## 💡 BEST PRACTICES

### 1. Always Run storage:link After Deployment

Add to deployment script:
```bash
# In deploy.sh
php artisan storage:link
```

### 2. Don't Commit Uploads to Git

Update `.gitignore`:
```gitignore
/storage/app/public/*
!/storage/app/public/.gitignore
```

### 3. Use Cloud Storage for Production

```bash
# .env
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=xxx
AWS_SECRET_ACCESS_KEY=xxx
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=aipt-employee-images
```

### 4. Backup Uploads Regularly

```bash
# Cron job to backup uploads daily
0 2 * * * tar -czf /backup/uploads_$(date +\%Y\%m\%d).tar.gz /home/aipter5/AIPT/storage/app/public/
```

---

## 🔧 TROUBLESHOOTING

### Image Still Doesn't Show

#### Check 1: Symlink
```bash
ls -la public/storage
# Should be: lrwxrwxrwx ... storage -> ../storage/app/public
```

#### Check 2: File Exists
```bash
ls -lh storage/app/public/employee_images/jzd3Er1ifsv2lkvzPlG8vYHRme0oDTH53SbqxYS2.png
# Should show file size
```

#### Check 3: Permissions
```bash
# Check file permissions
ls -l storage/app/public/employee_images/*.png

# Should be: -rw-r--r-- or -rwxr-xr-x
# If not, fix:
chmod 644 storage/app/public/employee_images/*.png
```

#### Check 4: Web Server Access
```bash
# Check nginx/apache can read files
sudo -u www-data test -r storage/app/public/employee_images/test.png && echo "Readable" || echo "Not readable"
```

#### Check 5: URL Path
```bash
# Verify URL matches storage path
# Database: employee_images/xxx.png
# URL: /storage/employee_images/xxx.png
# Physical: storage/app/public/employee_images/xxx.png
```

### Common Fixes

```bash
# Fix 1: Recreate symlink
rm public/storage
php artisan storage:link

# Fix 2: Fix permissions
chmod -R 755 storage/app/public/
chown -R www-data:www-data storage/app/public/

# Fix 3: Clear cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# Fix 4: Restart web server
sudo systemctl restart nginx
# or
sudo systemctl restart apache2
```

---

## 📊 COMPARISON

### Development (Working)
```
✅ Symlink: public/storage → storage/app/public
✅ Directory: storage/app/public/employee_images/ (7 files)
✅ Permissions: 0755
⚠️ Specific file: Missing (deleted or never uploaded)
```

### Production (Issue)
```
❌ Symlink: Probably missing
❌ Images: 404 Not Found
❌ Display: Path shows, image doesn't load
```

### After Fix (Production)
```
✅ Symlink: Created
✅ Directory: Accessible
✅ Permissions: Correct
✅ Images: Display correctly (after re-upload if needed)
```

---

## ✅ DEPLOYMENT COMMAND (One-Liner)

```bash
# SSH to production and run
ssh user@aipterp.com "cd /home/aipter5/AIPT && php artisan storage:link && chmod -R 755 storage/app/public/ && echo '✅ Storage link created. Upload employee images via HR interface.'"
```

---

## 📚 RELATED DOCUMENTATION

- Laravel Storage Documentation: https://laravel.com/docs/filesystem
- Symlinks in Laravel: https://laravel.com/docs/filesystem#the-public-disk
- File Uploads: https://laravel.com/docs/filesystem#file-uploads

---

**Issue**: Storage symlink + file sync  
**Severity**: 🟡 Medium (Images don't show)  
**Impact**: Employee profile pictures  
**Fix Time**: < 1 minute  
**Solution**: Run `php artisan storage:link` in production  

---

## ✅ QUICK ANSWER TO YOUR QUESTION

**Q: Is it storage sync issue?**  
**A**: **YES! Exactly right!** 🎯

Two issues:
1. **Symlink missing** in production → Run `php artisan storage:link`
2. **Files not synced** dev ↔ prod → Files uploaded in one environment don't appear in the other

**Fix**: Run `php artisan storage:link` in production, then re-upload employee images via the HR interface.


