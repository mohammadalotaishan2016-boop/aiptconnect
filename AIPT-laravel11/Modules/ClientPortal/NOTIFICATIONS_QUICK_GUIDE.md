# 🔔 Notifications - Quick Guide

## 🎯 **How Notifications Work (Simple)**

---

## 📝 **Basic Concept**

1. **Staff sends notification** → Saved in database
2. **Client sees bell icon** → With badge count (🔔 3)
3. **Client clicks bell** → Dropdown shows notifications
4. **Client clicks notification** → Marked as read, navigates to page

---

## 💻 **Send Notification (Super Simple)**

### **One-Line Method:**

```php
use Modules\ClientPortal\Entities\PortalNotification;

PortalNotification::notify(
    $portalClientId,     // Which client
    'Title',             // Notification title
    'Message here',      // Notification message
    'success'            // Type: info, success, warning, danger, deadline, update
);
```

### **With Click Action:**

```php
PortalNotification::notify(
    $portalClientId,
    'Trademark Approved!',
    'Your trademark has been approved.',
    'success',
    route('client.trademarks.show', $trademarkId)  // Client redirected here when clicked
);
```

---

## 🎨 **Notification Types**

| Type | Icon | Color | Use For |
|------|------|-------|---------|
| `info` | ℹ️ | Blue | General information |
| `success` | ✅ | Green | Approvals, good news |
| `warning` | ⚠️ | Yellow | Important notices |
| `danger` | ❌ | Red | Rejections, problems |
| `deadline` | 🕐 | Orange | Deadlines, reminders |
| `update` | 🔄 | Blue | Status updates |

---

## 🔍 **Finding Portal Client ID**

Since you have separate client tables, use this helper:

```php
use Modules\ClientPortal\Entities\PortalClientAccess;

// From trademark client_id
$portalClientIds = PortalClientAccess::where('department', 'trademark')
    ->where('department_client_id', $trademarkClientId)
    ->pluck('portal_client_id');

// From patent client_id  
$portalClientIds = PortalClientAccess::where('department', 'patent')
    ->where('department_client_id', $patentClientId)
    ->pluck('portal_client_id');

// From litigation client_id
$portalClientIds = PortalClientAccess::where('department', 'litigation')
    ->where('department_client_id', $litigationClientId)
    ->pluck('portal_client_id');

// Send to all
foreach ($portalClientIds as $id) {
    PortalNotification::notify($id, 'Title', 'Message', 'info');
}
```

---

## 💡 **Real-World Examples**

### **Example 1: Trademark Status Changed**

Add this to your TradeMarksController update method:

```php
// After updating trademark
$portalClientIds = \Modules\ClientPortal\Entities\PortalClientAccess::where('department', 'trademark')
    ->where('department_client_id', $trademark->client_id)
    ->pluck('portal_client_id');

foreach ($portalClientIds as $portalClientId) {
    \Modules\ClientPortal\Entities\PortalNotification::notify(
        $portalClientId,
        'Trademark Status Updated',
        "Your trademark '{$trademark->trademark_name}' status is now: {$trademark->status}",
        'update',
        route('client.trademarks.show', $trademark->id)
    );
}
```

### **Example 2: Case Hearing Scheduled**

Add this to Litigation HearingsController:

```php
// After creating hearing
$portalClientIds = \Modules\ClientPortal\Entities\PortalClientAccess::where('department', 'litigation')
    ->where('department_client_id', $case->client_id)
    ->pluck('portal_client_id');

foreach ($portalClientIds as $portalClientId) {
    \Modules\ClientPortal\Entities\PortalNotification::notify(
        $portalClientId,
        'Court Hearing Scheduled',
        "Hearing scheduled for '{$case->title}' on {$hearing->hearing_date}",
        'deadline',
        route('client.cases.show', $case->id)
    );
}
```

### **Example 3: Document Uploaded**

```php
// When document is uploaded
\Modules\ClientPortal\Entities\PortalNotification::notify(
    $portalClientId,
    'New Document Available',
    'A new document has been uploaded for your review.',
    'info',
    route('client.trademarks.show', $trademarkId)
);
```

---

## 🧪 **Test Notifications Sent!**

I just sent 3 test notifications to your test client:

```
✅ Notification 1: Welcome message (success)
✅ Notification 2: Renewal reminder (deadline)  
✅ Notification 3: WhatsApp feature (info)
```

### **See Them Now:**

1. Visit: `http://127.0.0.1:8000/client/login`
2. Login: `testclient` / `password123`
3. Look at navbar: Bell icon should show 🔔 **(3)**
4. Click bell: See dropdown with 3 notifications
5. Click any notification: Marked as read

---

## 📊 **Notification Bell Display**

### **In Navbar:**

```blade
{{-- Bell Icon with Badge --}}
<a class="nav-link position-relative notification-bell" href="#" 
   data-bs-toggle="dropdown">
    <i class="fas fa-bell fs-5"></i>
    @if(auth('client')->user()->unread_notifications_count > 0)
        <span class="notification-badge">
            {{ auth('client')->user()->unread_notifications_count }}
        </span>
    @endif
</a>
```

**CSS for Badge:**

```css
.notification-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: linear-gradient(135deg, #ff6a88 0%, #ff99ac 100%);
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 0.75rem;
    font-weight: 700;
}
```

---

## 🎯 **Common Use Cases**

### **1. Deadline Reminders:**
```php
PortalNotification::notify($clientId, 'Deadline Alert', '...', 'deadline');
```

### **2. Status Updates:**
```php
PortalNotification::notify($clientId, 'Status Changed', '...', 'update');
```

### **3. Approvals:**
```php
PortalNotification::notify($clientId, 'Approved!', '...', 'success');
```

### **4. Rejections:**
```php
PortalNotification::notify($clientId, 'Rejected', '...', 'danger');
```

### **5. General Info:**
```php
PortalNotification::notify($clientId, 'New Feature', '...', 'info');
```

---

## ✅ **Summary**

### **How to Send:**
```php
PortalNotification::notify($clientId, $title, $message, $type);
```

### **How Client Sees:**
```
Navbar → 🔔 (3) → Click → Dropdown → Click Item → Navigates
```

### **Database:**
```
portal_notifications table
- Stores all notifications
- Tracks read/unread
- Links to related items
```

---

## 🚀 **Try It Now!**

Login as client:
```
http://127.0.0.1:8000/client/login
testclient / password123
```

**You should see:**
- 🔔 Bell icon with badge **(3)**
- Click to see 3 test notifications
- Click any to mark as read

---

**Notifications: ✅ Working & Easy to Use!** 🔔✨

