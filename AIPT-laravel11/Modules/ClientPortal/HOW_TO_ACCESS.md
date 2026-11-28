# 🎯 How to Access Client Portal - Simple Guide

## ✅ **READY TO USE!**

Your Client Portal is now live and accessible!

---

## 🌐 **Access URL**

### **Login Page:**
```
http://127.0.0.1:8000/client/login
```

### **Password Reset:**
```
http://127.0.0.1:8000/client/reset-password
```

---

## 🔑 **Test Account (Already Created)**

```
Username: testclient
Password: password123

OR

Email: client@test.com
Password: password123
```

**This account has access to:**
- ✅ All Trademarks (linked to client_id: 1 in `clients` table)
- ✅ All Patents (linked to client_id: 1 in `pt_clients` table)
- ✅ All Cases (linked to client_id: 1 in `li_clients` table)

---

## 📋 **Simple Steps**

### **Step 1: Open Browser**
Go to: `http://127.0.0.1:8000/client/login`

### **Step 2: Login**
- Enter: `testclient`
- Enter: `password123`
- Click: **Login** button

### **Step 3: Explore!**
You'll see the **beautiful dashboard** with:
- 📊 Statistics cards (Trademarks, Patents, Cases)
- 📅 Upcoming deadlines
- 📈 Recent activity
- 🎨 Fantasy UI with gradients

---

## 🎨 **What You'll See**

### **Login Page:**
- Purple-to-pink gradient background
- Glass morphism login card
- Smooth fade-in animation
- Modern input fields with icons
- "Forgot Password?" link (working)
- "Contact Support" link

### **Dashboard (After Login):**
- Welcome message with company name
- 4 beautiful stat cards with gradients and icons
- Sidebar navigation with:
  - 🏠 Dashboard
  - ™️ Trademarks
  - 💡 Patents
  - ⚖️ Cases
  - 📝 Notes
  - ⚙️ Profile
- Top navbar with:
  - 🔔 Notification bell
  - 🌙 Dark mode toggle
  - 👤 User dropdown

---

## 🚀 **Available Features**

### **1. Dashboard**
- View all your IP statistics
- See upcoming deadlines
- Track recent activity
- Quick access to recent items

### **2. Trademarks** (if access granted)
- View all your trademarks
- Search and filter
- View details and history
- Download documents

### **3. Patents** (if access granted)
- View all your patents
- Track patent status
- View deadlines

### **4. Litigation Cases** (if access granted)
- View all your cases
- Track court hearings
- See procedure dates
- View case notes

### **5. Notes**
- Add notes to any trademark/patent/case
- Upload file attachments
- Set priority levels
- Track resolution status

### **6. Profile**
- Update company information
- Upload company logo
- Change password
- Manage settings

---

## 🎯 **Authentication Features**

### **Login:**
- Login with username OR email
- Remember me checkbox
- Secure session management
- Activity logging

### **Password Reset:**
1. Click "Forgot Password?" on login page
2. Enter your email
3. Receive reset link (in development, shown in console)
4. Click link to set new password
5. Login with new password

**Note:** Registration is **disabled** by default. Only staff can create client accounts.

---

## 👨‍💼 **For Staff: Creating Client Accounts**

### **Method 1: Using Tinker (Quick)**

```bash
php artisan tinker
```

Then:
```php
use Modules\ClientPortal\Entities\PortalClient;
use Modules\ClientPortal\Entities\PortalClientAccess;
use Illuminate\Support\Facades\Hash;

// Create portal client
$client = PortalClient::create([
    'username' => 'client123',
    'email' => 'client@company.com',
    'password' => Hash::make('SecurePass123'),
    'company_name' => 'Company Name',
    'contact_person' => 'John Smith',
    'phone' => '+1234567890',
    'status' => true,
    'email_verified' => true,
]);

// Grant trademark access
PortalClientAccess::create([
    'portal_client_id' => $client->id,
    'department' => 'trademark',
    'department_client_id' => 5, // Replace with actual client_id from 'clients' table
    'has_access' => true,
    'granted_by' => 1, // Your staff user ID
    'access_granted_at' => now(),
]);

// Grant patent access
PortalClientAccess::create([
    'portal_client_id' => $client->id,
    'department' => 'patent',
    'department_client_id' => 3, // Replace with actual client_id from 'pt_clients' table
    'has_access' => true,
    'granted_by' => 1,
    'access_granted_at' => now(),
]);

// Grant litigation access
PortalClientAccess::create([
    'portal_client_id' => $client->id,
    'department' => 'litigation',
    'department_client_id' => 2, // Replace with actual client_id from 'li_clients' table
    'has_access' => true,
    'granted_by' => 1,
    'access_granted_at' => now(),
]);

echo "Client created: " . $client->username . "\n";
exit;
```

### **Method 2: Direct Database Insert**

Insert into `portal_clients` table:
```sql
INSERT INTO portal_clients (username, email, password, company_name, contact_person, status, email_verified, created_at, updated_at)
VALUES ('newclient', 'new@example.com', '$2y$10$...(hashed password)', 'Company Name', 'Contact Name', 1, 1, NOW(), NOW());
```

Then insert into `portal_client_access`:
```sql
INSERT INTO portal_client_access (portal_client_id, department, department_client_id, has_access, granted_by, access_granted_at, created_at, updated_at)
VALUES (2, 'trademark', 5, 1, 1, NOW(), NOW(), NOW());
```

---

## 🔐 **Security Notes**

1. **Separate Authentication**: Clients cannot access staff areas
2. **No Self-Registration**: Only staff can create accounts (secure)
3. **Password Reset**: Secure token-based system
4. **Activity Logging**: All actions are tracked
5. **Session Timeout**: 2 hours (configurable)

---

## 📱 **Mobile Access**

The UI is fully responsive! Try it on:
- 📱 Mobile phones
- 📱 Tablets
- 💻 Desktop
- 🖥️ Large screens

---

## 🎨 **UI Highlights**

- **Gradient Background**: Purple-to-pink gradient
- **Glass Morphism**: Translucent cards with blur
- **Animations**: Smooth fade-in and hover effects
- **Dark Mode**: Toggle in navbar
- **Icons**: Font Awesome 6
- **Charts**: Chart.js integration (for future analytics)

---

## ✅ **Quick Test Checklist**

- [ ] Visit `http://127.0.0.1:8000/client/login`
- [ ] See beautiful gradient background
- [ ] Login with `testclient` / `password123`
- [ ] Dashboard loads with stats
- [ ] Sidebar shows department links
- [ ] Can click on Trademarks/Patents/Cases
- [ ] Can add notes
- [ ] Can update profile
- [ ] Dark mode toggle works
- [ ] Logout works

---

## 🎉 **You're All Set!**

**Go to:** `http://127.0.0.1:8000/client/login`

**Login and enjoy your beautiful Client Portal!** ✨

---

## 📚 **Need More Help?**

Check these files in `/opt/lampp/htdocs/AIPT/Modules/ClientPortal/`:

1. **HOW_TO_ACCESS.md** - This file
2. **QUICK_START.md** - Quick setup
3. **INSTALLATION_GUIDE.md** - Detailed guide
4. **README.md** - Feature overview
5. **COMPLETE_IMPLEMENTATION_SUMMARY.md** - Everything built

---

**Module Status: ✅ PRODUCTION READY**

**Enjoy!** 🚀

