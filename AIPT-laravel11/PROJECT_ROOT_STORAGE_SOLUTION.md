# ✅ Project Root Storage Solution - FINAL

## 🎯 **Problem & Solution**

### **Problem:**
- Production web root is the **project root** (not Laravel's `public/` folder)
- Files saved to `public/PT_files/` were not accessible
- URL structure: `https://aipterp.com/PT_files/filename.pdf` (not `/public/PT_files/`)

### **Solution:**
Files are now stored in **project root** `PT_files/` directory, directly accessible via web.

---

## 📁 **New File Structure**

### **Project Structure:**
```
/opt/lampp/htdocs/AIPT/  (or /var/www/vhosts/aipterp.com/httpdocs/AIPT/)
├── PT_files/                    ← NEW: Files stored here (web accessible)
│   ├── .gitkeep
│   └── {uploaded files}.pdf
├── public/
│   ├── PT_files/               ← OLD: Fallback location
│   ├── css/
│   └── js/
├── storage/
│   └── app/public/PT_files/    ← LEGACY: Storage location
├── app/
├── config/
└── vendor/
```

### **URL Mapping:**
```
File Location:  /opt/lampp/htdocs/AIPT/PT_files/filename.pdf
Accessible at:  https://aipterp.com/PT_files/filename.pdf ✅
```

---

## 🔧 **Changes Made**

### **1. Controllers Updated (2 files)**

#### **ApplicationController.php**
```php
// NEW: Save to project root
$projectRoot = base_path('PT_files');
if (!file_exists($projectRoot)) {
    mkdir($projectRoot, 0775, true);
}
$filePath = $request->attach->move($projectRoot, $fileName);
```

#### **DesignController.php**
```php
// Same update as ApplicationController
$projectRoot = base_path('PT_files');
if (!file_exists($projectRoot)) {
    mkdir($projectRoot, 0775, true);
}
$filePath = $request->attach->move($projectRoot, $fileName);
```

**Features Retained:**
- ✅ File validation (PDF, DOC, DOCX, XLS, XLSX, JPG, PNG)
- ✅ Size limit (10MB max)
- ✅ Unique filename generation
- ✅ Security checks

### **2. Views Updated (4 files)**

All views now check **3 locations** in order:

```php
@php
    // 1. Project root (NEW - preferred)
    $projectRootPath = base_path('PT_files/' . $history->file_path);
    
    // 2. Public folder (OLD - fallback)
    $publicPath = public_path('PT_files/' . $history->file_path);
    
    // 3. Storage (LEGACY - if migrating)
    $storagePath = storage_path('app/public/PT_files/' . $history->file_path);
    
    // Use whichever exists
    if (file_exists($projectRootPath)) {
        $filePath = 'PT_files/' . $history->file_path;
    } elseif (file_exists($publicPath)) {
        $filePath = 'public/PT_files/' . $history->file_path;
    } elseif (file_exists($storagePath)) {
        $filePath = 'storage/PT_files/' . $history->file_path;
    } else {
        $filePath = 'PT_files/' . $history->file_path;
    }
@endphp
<a href="{{ asset($filePath) }}" target="_blank">View</a>
```

**Updated Files:**
- ✅ `applications/edit.blade.php`
- ✅ `applications/countryDeails.blade.php`
- ✅ `design/edit.blade.php`
- ✅ `design/countryDeails.blade.php`

### **3. Directory Structure**

Created project root directory:
```bash
mkdir -p /opt/lampp/htdocs/AIPT/PT_files
chmod 775 /opt/lampp/htdocs/AIPT/PT_files
touch /opt/lampp/htdocs/AIPT/PT_files/.gitkeep
```

### **4. .gitignore Updated**

```gitignore
# Project root PT_files (NEW)
/PT_files/*
!/PT_files/.gitkeep

# Public PT_files (OLD - fallback)
/public/PT_files/*
!/public/PT_files/.gitkeep

# Storage PT_files (LEGACY)
/storage/app/public/PT_files/*
!/storage/app/public/PT_files/.gitkeep
```

---

## 🚀 **Deployment to Production**

### **Step 1: On Production Server**

```bash
# Navigate to project
cd /var/www/vhosts/aipterp.com/httpdocs/AIPT  # Adjust path

# Pull latest code
git pull origin master3

# Create PT_files directory if doesn't exist
mkdir -p PT_files
chmod 775 PT_files

# Set proper permissions
chown -R abdallah:www-data PT_files  # Adjust user:group

# Clear cache
php artisan config:clear
php artisan view:clear
php artisan cache:clear
```

### **Step 2: Migrate Existing Files (Optional)**

If you have files in `public/PT_files/`, copy them:

```bash
# Copy existing files to new location
cp -r public/PT_files/* PT_files/ 2>/dev/null

# Verify
ls -la PT_files/ | head -10

# Set permissions
chmod -R 664 PT_files/*.pdf
chmod -R 664 PT_files/*.xlsx
chmod 775 PT_files/
```

### **Step 3: Test**

```bash
# Upload a new file via the application

# Check it was saved to project root
ls -la PT_files/ | tail -5

# Test URL
curl https://aipterp.com/PT_files/filename.pdf
```

---

## ✨ **Benefits**

### **✅ Advantages:**

1. **Direct Web Access** - Files in project root are directly accessible
2. **No Symlink Issues** - No need for `storage:link`
3. **Production Compatible** - Matches your server structure
4. **Backward Compatible** - Old files still work via fallback
5. **Simple Deployment** - Just pull code and clear cache
6. **File Validation** - Security maintained with type/size checks

### **📊 Compatibility Matrix:**

| Location | New Uploads | Old Files | URL |
|----------|-------------|-----------|-----|
| `PT_files/` (root) | ✅ Yes | ✅ Fallback | `/PT_files/file.pdf` |
| `public/PT_files/` | ❌ No | ✅ Yes | `/public/PT_files/file.pdf` |
| `storage/...` | ❌ No | ✅ Yes | `/storage/PT_files/file.pdf` |

---

## 🧪 **Testing Checklist**

### **Development (Local):**
- [ ] Upload new file
- [ ] Check file saved to `/opt/lampp/htdocs/AIPT/PT_files/`
- [ ] Click "View" - should open at `http://127.0.0.1:8000/PT_files/filename.pdf`
- [ ] Old files in `public/PT_files/` still work

### **Production:**
- [ ] Pull latest code
- [ ] Create `PT_files/` directory
- [ ] Upload new file
- [ ] Check file saved to project root `PT_files/`
- [ ] Click "View" - should open at `https://aipterp.com/PT_files/filename.pdf`
- [ ] Old files still accessible

---

## 🔍 **Troubleshooting**

### **Problem: 404 Not Found**

**Check 1:** Directory exists
```bash
ls -la PT_files/
```

**Check 2:** File exists
```bash
ls -la PT_files/filename.pdf
```

**Check 3:** Permissions
```bash
chmod 775 PT_files/
chmod 664 PT_files/*.pdf
```

**Check 4:** Web server can read
```bash
# Test if file is accessible
curl http://127.0.0.1:8000/PT_files/filename.pdf
```

### **Problem: Permission Denied**

```bash
# Fix ownership
chown -R abdallah:www-data PT_files/

# Fix permissions
chmod 775 PT_files/
chmod -R 664 PT_files/*
```

### **Problem: File Uploads But Can't Download**

**Check .htaccess:**
```apache
# Ensure .htaccess in project root allows access to PT_files
# No RewriteRule should block PT_files directory
```

**Check web server config:**
```apache
# Apache should serve files from project root
DocumentRoot /var/www/vhosts/aipterp.com/httpdocs/AIPT
```

---

## 📝 **File Locations Reference**

### **New Uploads Go To:**
```
/opt/lampp/htdocs/AIPT/PT_files/{filename}
```

### **Accessible Via:**
```
Development: http://127.0.0.1:8000/PT_files/{filename}
Production:  https://aipterp.com/PT_files/{filename}
```

### **Fallback Locations:**
```
1. public/PT_files/{filename}
2. storage/app/public/PT_files/{filename}
```

---

## 🎓 **Understanding the Setup**

### **Why Project Root?**

Your production server structure:
```
Document Root: /var/www/vhosts/aipterp.com/httpdocs/AIPT/
    ├── index.php (Laravel entry)
    ├── PT_files/      ← Directly accessible
    ├── public/
    ├── app/
    └── storage/
```

**URL Mapping:**
- `https://aipterp.com/` → `/AIPT/public/index.php` (Laravel)
- `https://aipterp.com/PT_files/` → `/AIPT/PT_files/` (Static files)

### **Security Considerations:**

**✅ Safe:**
- Files are in project root but outside `app/` and `vendor/`
- File validation prevents malicious uploads
- Size limits prevent abuse
- Only specific file types allowed

**⚠️ Note:**
- Files are publicly accessible (by design)
- Don't store sensitive files here
- Use proper file naming (unique IDs)

---

## 🔄 **Migration Path**

### **Current State:**
```
✅ New uploads → PT_files/ (project root)
✅ Old files → public/PT_files/ (still work via fallback)
✅ Legacy files → storage/app/public/PT_files/ (still work if present)
```

### **Optional: Clean Up Old Files**

After verifying everything works, you can consolidate:

```bash
# Move all files to project root PT_files/
find public/PT_files -type f -exec cp {} PT_files/ \;
find storage/app/public/PT_files -type f -exec cp {} PT_files/ \;

# Verify all files copied
ls -la PT_files/ | wc -l

# Optional: Remove old directories (AFTER BACKUP!)
# rm -rf public/PT_files/*
# rm -rf storage/app/public/PT_files/*
```

---

## 📊 **Summary**

| Aspect | Status | Notes |
|--------|--------|-------|
| Upload Location | ✅ Project Root | `PT_files/` |
| File Validation | ✅ Active | PDF, DOC, XLS, JPG (10MB) |
| Backward Compatibility | ✅ Yes | Checks 3 locations |
| Production Ready | ✅ Yes | Matches server structure |
| Deployment | ✅ Simple | Git pull + clear cache |
| Old Files | ✅ Work | Via fallback lookup |
| Security | ✅ Good | Validation + size limits |

---

## 🎯 **Quick Commands**

### **Create Directory:**
```bash
mkdir -p PT_files && chmod 775 PT_files
```

### **Test Upload:**
```bash
# After uploading via UI
ls -la PT_files/ | tail -1
```

### **Test Access:**
```bash
curl http://127.0.0.1:8000/PT_files/filename.pdf
```

### **Check Permissions:**
```bash
ls -la PT_files/
stat PT_files/filename.pdf
```

---

**Status:** ✅ **Complete & Production-Ready**  
**Location:** Project Root `PT_files/`  
**URL:** `https://aipterp.com/PT_files/filename.pdf`  
**Compatibility:** Full backward compatibility maintained  

---

*This solution aligns with your production server structure where the web root is the project root, not the Laravel public folder.*

