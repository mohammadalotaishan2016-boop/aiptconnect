# 🚨 Apache/LAMPP Access Guide - Fix 404 Error

## ❌ **Error You're Getting:**
```
Object not found! Error 404
http://127.0.0.1/client/dashboard
```

## ✅ **Solutions**

You have **2 options** to access the Client Portal:

---

## 🎯 **Option 1: Use Laravel's Built-in Server (Easiest)**

### **Start Laravel Server:**

```bash
cd /opt/lampp/htdocs/AIPT
php artisan serve --host=127.0.0.1 --port=8000
```

### **Then Access:**

```
http://127.0.0.1:8000/client/login
```

**This will work immediately!** ✅

---

## 🎯 **Option 2: Configure Apache (For LAMPP)**

If you want to use Apache (LAMPP), you need proper configuration.

### **Correct URL for LAMPP:**

```
http://127.0.0.1/AIPT/public/client/login
```

OR if you have a virtual host:

```
http://aipt.local/client/login
```

### **Why?**

- ❌ Wrong: `http://127.0.0.1/client/login`
- ✅ Correct: `http://127.0.0.1/AIPT/public/client/login`
- ✅ Better: `http://127.0.0.1:8000/client/login` (with php artisan serve)

---

## 🔧 **Configure Apache Virtual Host (Optional)**

If you want a clean URL like `http://aipt.local/client/login`:

### **Step 1: Create Virtual Host**

Edit `/opt/lampp/etc/extra/httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    ServerName aipt.local
    DocumentRoot "/opt/lampp/htdocs/AIPT/public"
    
    <Directory "/opt/lampp/htdocs/AIPT/public">
        AllowOverride All
        Require all granted
        
        # Enable mod_rewrite
        Options Indexes FollowSymLinks
        
        # Laravel routing
        <IfModule mod_rewrite.c>
            RewriteEngine On
            RewriteBase /
            RewriteCond %{REQUEST_FILENAME} !-f
            RewriteCond %{REQUEST_FILENAME} !-d
            RewriteRule ^(.*)$ index.php/$1 [L]
        </IfModule>
    </Directory>
    
    ErrorLog "logs/aipt-error_log"
    CustomLog "logs/aipt-access_log" common
</VirtualHost>
```

### **Step 2: Edit Hosts File**

Edit `/etc/hosts`:

```
127.0.0.1    aipt.local
```

### **Step 3: Restart Apache**

```bash
sudo /opt/lampp/lampp restartapache
```

### **Step 4: Access:**

```
http://aipt.local/client/login
```

---

## ⚡ **Quick Fix (Recommended)**

### **Just use Laravel's server:**

```bash
cd /opt/lampp/htdocs/AIPT
php artisan serve
```

**Then visit:**

```
http://127.0.0.1:8000/client/login
```

**This is the fastest and easiest way!** ✅

---

## 📋 **Correct URLs Based on Setup**

### **If Using `php artisan serve`:**
```
✅ http://127.0.0.1:8000/client/login
✅ http://127.0.0.1:8000/client/dashboard
✅ http://127.0.0.1:8000/admin/client-portal/dashboard
```

### **If Using Apache (Default LAMPP):**
```
✅ http://127.0.0.1/AIPT/public/client/login
✅ http://127.0.0.1/AIPT/public/client/dashboard
✅ http://127.0.0.1/AIPT/public/admin/client-portal/dashboard
```

### **If Using Apache with Virtual Host:**
```
✅ http://aipt.local/client/login
✅ http://aipt.local/client/dashboard
✅ http://aipt.local/admin/client-portal/dashboard
```

---

## 🚀 **Start Server Now**

Open terminal and run:

```bash
cd /opt/lampp/htdocs/AIPT
php artisan serve --host=127.0.0.1 --port=8000
```

**You'll see:**
```
INFO  Server running on [http://127.0.0.1:8000]
Press Ctrl+C to stop the server
```

**Then open browser:**
```
http://127.0.0.1:8000/client/login
```

**Login:**
```
Username: testclient
Password: password123
```

**You should see:**
- ✅ Beautiful gradient login page
- ✅ After login: Dashboard with stats
- ✅ Bell icon with badge (3) - test notifications
- ✅ Green WhatsApp button (bottom-right)

---

## 🔍 **Troubleshooting**

### **Issue: Still getting 404**

**Check your current working directory:**
```bash
pwd
# Should show: /opt/lampp/htdocs/AIPT
```

**If not:**
```bash
cd /opt/lampp/htdocs/AIPT
```

### **Issue: Port 8000 already in use**

```bash
# Use different port
php artisan serve --host=127.0.0.1 --port=8080

# Then access:
http://127.0.0.1:8080/client/login
```

### **Issue: Permission denied**

```bash
# Make sure storage is writable
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

---

## ✅ **Quick Solution**

**Run this command:**

```bash
cd /opt/lampp/htdocs/AIPT && php artisan serve --host=127.0.0.1 --port=8000
```

**Then open:**

```
http://127.0.0.1:8000/client/login
```

**That's it!** 🚀

---

## 📞 **Still Not Working?**

### **Check if routes exist:**

```bash
php artisan route:list | grep "client/login"
```

Should show:
```
GET|HEAD  client/login  client.login
```

### **Check if module is enabled:**

```bash
php artisan module:list
```

Should show:
```
ClientPortal  ✓ Enabled
```

---

## 🎉 **Summary**

**The Problem:**
- ❌ `http://127.0.0.1/client/login` → Wrong (missing port or path)

**The Solution:**
- ✅ `http://127.0.0.1:8000/client/login` → Correct (with Laravel server)
- ✅ `http://127.0.0.1/AIPT/public/client/login` → Correct (with Apache)

**Recommended:**
```bash
php artisan serve
```

Then visit: `http://127.0.0.1:8000/client/login`

**This will work!** ✅🚀

