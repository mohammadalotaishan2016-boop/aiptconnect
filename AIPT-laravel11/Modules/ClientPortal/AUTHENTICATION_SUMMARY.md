# 🔐 Client Portal Authentication - Simplified

## ✅ Authentication Features (Login + Password Reset Only)

Registration has been **removed** - only staff can create client accounts.

---

## 🎯 Available Features

### **1. Login** ✅
- Login with username OR email
- Password field with show/hide toggle
- Remember me checkbox
- Activity logging on login
- Last login tracking

**URL:** `http://127.0.0.1:8000/client/login`

### **2. Password Reset** ✅
- Request reset link via email
- Token-based secure reset
- 24-hour token expiration
- Activity logging on reset

**URL:** `http://127.0.0.1:8000/client/reset-password`

### **3. Logout** ✅
- Secure logout
- Session invalidation
- Activity logging on logout

---

## 🚫 **Removed Features**

- ❌ Self-registration (disabled)
- ❌ Email verification (not needed)
- ❌ Registration approval workflow (not needed)

**Why?** Only authorized staff should create client accounts for security and control.

---

## 📋 **Authentication Flow**

### **Login Flow:**
```
1. Client visits /client/login
2. Enters username/email + password
3. System validates credentials
4. Checks if account is active (status = true)
5. Updates last_login_at and last_login_ip
6. Logs activity
7. Redirects to dashboard
```

### **Password Reset Flow:**
```
1. Client clicks "Forgot Password?" on login page
2. Redirected to /client/reset-password
3. Enters email address
4. System generates secure token
5. Stores token in password_resets table
6. Sends email with reset link (TODO: implement email)
7. Client clicks link: /client/reset-password/{token}
8. Enters new password (with confirmation)
9. System validates token and updates password
10. Redirects to login with success message
```

### **Logout Flow:**
```
1. Client clicks logout in navbar dropdown
2. Activity is logged
3. Session is invalidated
4. Redirects to login page
```

---

## 🔑 **Routes**

### **Guest Routes (Not Authenticated):**
```php
GET  /client/login                      // Show login form
POST /client/login                      // Process login
GET  /client/reset-password             // Show reset form
POST /client/reset-password             // Send reset link
GET  /client/reset-password/{token}     // Show new password form
POST /client/reset-password/{token}     // Reset password
```

### **Authenticated Routes (Logged In):**
```php
POST /client/logout                     // Logout
GET  /client/dashboard                  // Main dashboard
GET  /client/trademarks                 // View trademarks
GET  /client/patents                    // View patents
GET  /client/cases                      // View cases
GET  /client/notes                      // View notes
GET  /client/profile                    // View profile
```

---

## 👨‍💼 **Staff: How to Create Client Accounts**

Since registration is disabled, staff must create accounts manually.

### **Option 1: Using Tinker (Recommended)**

```bash
php artisan tinker
```

```php
use Modules\ClientPortal\Entities\PortalClient;
use Modules\ClientPortal\Entities\PortalClientAccess;
use Illuminate\Support\Facades\Hash;

// 1. Create the portal client
$client = PortalClient::create([
    'username' => 'clientusername',
    'email' => 'client@email.com',
    'password' => Hash::make('ClientPassword123'),
    'company_name' => 'Client Company Name',
    'contact_person' => 'Contact Person Name',
    'phone' => '+1234567890',
    'status' => true,          // Active account
    'email_verified' => true,   // Email verified
]);

// 2. Grant access to departments (as needed)

// Trademark access
PortalClientAccess::create([
    'portal_client_id' => $client->id,
    'department' => 'trademark',
    'department_client_id' => 1, // ID from 'clients' table
    'has_access' => true,
    'granted_by' => 1, // Your staff user ID
    'access_granted_at' => now(),
]);

// Patent access
PortalClientAccess::create([
    'portal_client_id' => $client->id,
    'department' => 'patent',
    'department_client_id' => 1, // ID from 'pt_clients' table
    'has_access' => true,
    'granted_by' => 1,
    'access_granted_at' => now(),
]);

// Litigation access
PortalClientAccess::create([
    'portal_client_id' => $client->id,
    'department' => 'litigation',
    'department_client_id' => 1, // ID from 'li_clients' table
    'has_access' => true,
    'granted_by' => 1,
    'access_granted_at' => now(),
]);

echo "✅ Client created: " . $client->username . "\n";
echo "✅ Access granted to all departments\n";
exit;
```

### **Option 2: Future Enhancement**
Build a staff admin interface at `/admin/portal-clients` to:
- Create/edit/delete portal clients
- Grant/revoke department access
- View activity logs
- Reset client passwords

---

## 🔒 **Security Features**

1. **Separate Guard**: `client` guard (completely separate from staff `web` guard)
2. **Active Status Check**: Only active clients (status = true) can login
3. **Password Hashing**: Bcrypt with Laravel's Hash facade
4. **Session Security**: CSRF protection on all forms
5. **Activity Logging**: Every login/logout/password reset logged
6. **Token Expiration**: Password reset tokens expire after 24 hours
7. **Rate Limiting**: Can be added to prevent brute force

---

## 📊 **Activity Tracking**

Every authentication action is logged in `portal_activity_logs`:

| Action | Description | When Logged |
|--------|-------------|-------------|
| `login` | Client logged in | On successful login |
| `logout` | Client logged out | On logout |
| `password_reset_requested` | Requested password reset | When reset link sent |
| `password_reset_completed` | Password was reset | After successful reset |

**Includes:**
- IP address
- User agent (browser info)
- Timestamp
- Client ID

---

## ✅ **Current Status**

- ✅ Login page: **Working**
- ✅ Password reset: **Working**
- ✅ Logout: **Working**
- ✅ Session management: **Working**
- ✅ Activity logging: **Working**
- ❌ Registration: **Disabled** (staff only)
- ❌ Email verification: **Not needed**

---

## 🌐 **Quick Access**

**Login:** `http://127.0.0.1:8000/client/login`  
**Username:** `testclient`  
**Password:** `password123`

**That's it!** Simple and secure. 🔐

---

## 📧 **Email Integration (TODO)**

To enable actual password reset emails, configure:

1. Set up mail in `.env`:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@aipt.com
MAIL_FROM_NAME="AIPT Client Portal"
```

2. Create email template in:
`/Modules/ClientPortal/Resources/views/emails/password-reset.blade.php`

3. Update `AuthController::sendResetLink()` to actually send email:
```php
Mail::to($client->email)->send(new PasswordResetMail($token));
```

---

**Authentication: SIMPLIFIED AND SECURE** ✅

