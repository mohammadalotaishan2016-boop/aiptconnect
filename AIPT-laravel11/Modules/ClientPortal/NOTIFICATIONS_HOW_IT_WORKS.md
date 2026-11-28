# 🔔 How Notifications Work - Complete Guide

## 📊 **Notification System Overview**

The Client Portal has a **complete notification system** that allows staff to send notifications to clients. Clients see notifications in a bell icon in the navbar.

---

## 🗄️ **Database Structure**

### **Table: `portal_notifications`**

```sql
CREATE TABLE portal_notifications (
    id BIGINT PRIMARY KEY,
    portal_client_id BIGINT,              -- Which client gets the notification
    title VARCHAR(255),                    -- Notification title
    message TEXT,                          -- Notification message
    type ENUM('info', 'success', 'warning', 'danger', 'deadline', 'update'),
    related_type ENUM('trademark', 'patent', 'litigation_case', 'request', 'general'),
    related_id BIGINT,                     -- ID of related item
    is_read BOOLEAN DEFAULT false,         -- Read status
    read_at TIMESTAMP,                     -- When it was read
    action_url VARCHAR(255),               -- URL to navigate when clicked
    metadata JSON,                         -- Extra data
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

---

## 🎯 **How It Works**

### **Step 1: Staff Creates Notification**

Staff can send notifications from anywhere in the admin area:

```php
use Modules\ClientPortal\Entities\PortalNotification;

// Simple notification
PortalNotification::notify(
    $clientId,                    // Which client
    'Trademark Approved!',        // Title
    'Your trademark application has been approved.',  // Message
    'success'                     // Type: info, success, warning, danger, deadline, update
);

// Notification with action URL
PortalNotification::notify(
    $clientId,
    'Trademark Renewal Due',
    'Your trademark "BRAND NAME" needs renewal in 30 days.',
    'deadline',
    route('client.trademarks.show', $trademarkId),  // Click goes here
    'trademark',                  // Related to trademark
    $trademarkId                  // Trademark ID
);
```

### **Step 2: Notification Appears in Client Portal**

Client sees:
- 🔔 Bell icon in navbar
- Red badge with count (e.g., "3")
- Dropdown with recent notifications

### **Step 3: Client Clicks Notification**

- Notification marked as read
- Badge count decreases
- Client navigated to action URL (if provided)

### **Step 4: Notification Marked as Read**

```php
$notification->markAsRead();
// Sets is_read = true, read_at = now()
```

---

## 💡 **Practical Examples**

### **Example 1: Trademark Status Update**

```php
// When trademark status changes
use Modules\ClientPortal\Entities\PortalNotification;
use Modules\ClientPortal\Entities\PortalClientAccess;

// Get portal client ID from trademark client ID
$portalClientIds = PortalClientAccess::where('department', 'trademark')
    ->where('department_client_id', $trademark->client_id)
    ->pluck('portal_client_id');

foreach ($portalClientIds as $portalClientId) {
    PortalNotification::notify(
        $portalClientId,
        'Trademark Status Updated',
        "Your trademark '{$trademark->trademark_name}' status has been updated to {$trademark->status}.",
        'update',
        route('client.trademarks.show', $trademark->id),
        'trademark',
        $trademark->id,
        ['old_status' => $oldStatus, 'new_status' => $trademark->status]
    );
}
```

### **Example 2: Deadline Reminder**

```php
// Automated deadline reminder (could be in a scheduled job)
use Carbon\Carbon;

$upcomingRenewals = TradeMarkTicket::whereNotNull('renewal_date')
    ->whereBetween('renewal_date', [now(), now()->addDays(30)])
    ->get();

foreach ($upcomingRenewals as $trademark) {
    // Find portal client
    $portalClientIds = PortalClientAccess::where('department', 'trademark')
        ->where('department_client_id', $trademark->client_id)
        ->pluck('portal_client_id');
    
    foreach ($portalClientIds as $portalClientId) {
        $daysUntil = Carbon::parse($trademark->renewal_date)->diffInDays(now());
        
        PortalNotification::notify(
            $portalClientId,
            'Trademark Renewal Reminder',
            "Your trademark '{$trademark->trademark_name}' is due for renewal in {$daysUntil} days.",
            'deadline',
            route('client.trademarks.show', $trademark->id),
            'trademark',
            $trademark->id,
            ['renewal_date' => $trademark->renewal_date, 'days_until' => $daysUntil]
        );
    }
}
```

### **Example 3: Document Upload Notification**

```php
// When staff uploads a document
PortalNotification::notify(
    $portalClientId,
    'New Document Available',
    'A new document has been uploaded for your patent application.',
    'info',
    route('client.patents.show', $patentId),
    'patent',
    $patentId,
    ['document_type' => 'filing_receipt', 'uploaded_by' => auth()->user()->name]
);
```

### **Example 4: Note Response**

```php
// When staff responds to client note (already implemented in NoteManagementController)
PortalNotification::notify(
    $note->portal_client_id,
    'Staff Response to Your Note',
    'Our team has responded to your note.',
    'info',
    route('client.notes.index'),
    $note->related_type,
    $note->related_id
);
```

### **Example 5: Case Procedure Update**

```php
// When case procedure changes
$portalClientIds = PortalClientAccess::where('department', 'litigation')
    ->where('department_client_id', $case->client_id)
    ->pluck('portal_client_id');

foreach ($portalClientIds as $portalClientId) {
    PortalNotification::notify(
        $portalClientId,
        'Case Procedure Updated',
        "Next procedure for case '{$case->title}' is on {$case->next_procedure_date}.",
        'update',
        route('client.cases.show', $case->id),
        'litigation_case',
        $case->id
    );
}
```

---

## 🎨 **How Client Sees Notifications**

### **1. Bell Icon in Navbar:**

```
┌────────────────────────────────┐
│  AIPT Portal    🔔(3) 🌙 👤   │  ← Bell with red badge showing "3"
└────────────────────────────────┘
```

### **2. Click Bell → Dropdown Opens:**

```
┌────────────────────────────────────┐
│  Notifications     Mark all read   │
├────────────────────────────────────┤
│  🕐 Trademark Renewal Reminder     │
│     Your trademark is due in 30... │
│     2 hours ago                     │
├────────────────────────────────────┤
│  ✅ Trademark Approved!             │
│     Your trademark application...  │
│     1 day ago                       │
├────────────────────────────────────┤
│  💬 Staff Response to Your Note    │
│     Our team has responded...      │
│     3 days ago                      │
└────────────────────────────────────┘
```

### **3. Click Notification:**

- Marks notification as read
- Badge count decreases
- Navigates to `action_url` (e.g., trademark details page)

---

## 💻 **Code Implementation**

### **Method 1: Using Static Helper (Recommended)**

```php
use Modules\ClientPortal\Entities\PortalNotification;

// Simple one-liner
PortalNotification::notify(
    $portalClientId,
    'Title Here',
    'Message here',
    'success'  // Type: info, success, warning, danger, deadline, update
);

// With action URL
PortalNotification::notify(
    $portalClientId,
    'New Document',
    'Check your new document',
    'info',
    route('client.trademarks.show', $trademarkId)
);

// Full featured
PortalNotification::notify(
    $portalClientId,
    'Deadline Alert',
    'Your patent fee is due in 7 days',
    'deadline',
    route('client.patents.show', $patentId),
    'patent',
    $patentId,
    ['fee_amount' => 500, 'currency' => 'USD']
);
```

### **Method 2: Using Model Directly**

```php
use Modules\ClientPortal\Entities\PortalNotification;

PortalNotification::create([
    'portal_client_id' => $clientId,
    'title' => 'Case Update',
    'message' => 'Your case hearing has been scheduled.',
    'type' => 'update',
    'action_url' => route('client.cases.show', $caseId),
    'related_type' => 'litigation_case',
    'related_id' => $caseId,
    'is_read' => false,
]);
```

---

## 🔄 **Finding Portal Client ID**

Since you have separate client tables per department, you need to find the portal_client_id:

### **From Trademark Client:**

```php
use Modules\ClientPortal\Entities\PortalClientAccess;

// Trademark updated
$trademark = TradeMarkTicket::find($id);

// Find portal clients who have access to this trademark client
$portalClientIds = PortalClientAccess::where('department', 'trademark')
    ->where('department_client_id', $trademark->client_id)
    ->where('has_access', true)
    ->pluck('portal_client_id');

// Send notification to all
foreach ($portalClientIds as $portalClientId) {
    PortalNotification::notify(
        $portalClientId,
        'Trademark Updated',
        'Your trademark has been updated.',
        'update'
    );
}
```

### **From Patent Client:**

```php
// Patent updated
$patent = PatentTicket::find($id);

// Get pt_client_id from junction table
$ptClientIds = DB::table('pt_clients_fks')
    ->where('table_id', $patent->id)
    ->where('table_type', 'pt_patent_tkts')
    ->pluck('pt_client_id');

// Find portal clients
$portalClientIds = PortalClientAccess::where('department', 'patent')
    ->whereIn('department_client_id', $ptClientIds)
    ->where('has_access', true)
    ->pluck('portal_client_id');

// Send notifications
foreach ($portalClientIds as $portalClientId) {
    PortalNotification::notify(
        $portalClientId,
        'Patent Updated',
        'Your patent application has been updated.',
        'update'
    );
}
```

### **From Litigation Case:**

```php
// Case updated
$case = LiCases::find($id);

$portalClientIds = PortalClientAccess::where('department', 'litigation')
    ->where('department_client_id', $case->client_id)
    ->where('has_access', true)
    ->pluck('portal_client_id');

foreach ($portalClientIds as $portalClientId) {
    PortalNotification::notify(
        $portalClientId,
        'Case Updated',
        'Your litigation case has been updated.',
        'update'
    );
}
```

---

## 🎨 **Notification Types & Icons**

| Type | Icon | Use Case | Color |
|------|------|----------|-------|
| `info` | ℹ️ | General information | Blue |
| `success` | ✅ | Approvals, completions | Green |
| `warning` | ⚠️ | Important notices | Yellow |
| `danger` | ❌ | Rejections, errors | Red |
| `deadline` | 🕐 | Deadline reminders | Orange |
| `update` | 🔄 | Status updates | Blue |

---

## 🚀 **Integration Examples**

### **Example 1: Add to TradeMarksController**

In `app/Http/Controllers/TradeMarksController.php`:

```php
public function update(Request $request, $id)
{
    $trademark = TradeMarkTicket::findOrFail($id);
    
    // Store old status
    $oldStatus = $trademark->status;
    
    // Update trademark
    $trademark->update($request->all());
    
    // If status changed, notify client
    if ($oldStatus != $trademark->status) {
        // Find portal clients
        $portalClientIds = \Modules\ClientPortal\Entities\PortalClientAccess::where('department', 'trademark')
            ->where('department_client_id', $trademark->client_id)
            ->where('has_access', true)
            ->pluck('portal_client_id');
        
        foreach ($portalClientIds as $portalClientId) {
            \Modules\ClientPortal\Entities\PortalNotification::notify(
                $portalClientId,
                'Trademark Status Updated',
                "Your trademark '{$trademark->trademark_name}' status changed to {$trademark->status}.",
                'update',
                route('client.trademarks.show', $trademark->id),
                'trademark',
                $trademark->id
            );
        }
    }
    
    return redirect()->route('trademarkstkts.index')->with('success', 'Trademark updated');
}
```

### **Example 2: Add to Litigation CasesController**

In `Modules/Litigation/Http/Controllers/CasesController.php`:

```php
public function update(Request $request, $id)
{
    $case = LiCases::findOrFail($id);
    
    // Update case
    $case->update($request->validated());
    
    // Notify client about procedure change
    if ($request->next_procedure_date != $case->next_procedure_date) {
        $portalClientIds = \Modules\ClientPortal\Entities\PortalClientAccess::where('department', 'litigation')
            ->where('department_client_id', $case->client_id)
            ->where('has_access', true)
            ->pluck('portal_client_id');
        
        foreach ($portalClientIds as $portalClientId) {
            \Modules\ClientPortal\Entities\PortalNotification::notify(
                $portalClientId,
                'Case Procedure Updated',
                "Next procedure for '{$case->title}' scheduled on {$request->next_procedure_date}.",
                'deadline',
                route('client.cases.show', $case->id),
                'litigation_case',
                $case->id
            );
        }
    }
    
    return redirect()->route('litigation.cases.index')->with('success', 'Case updated');
}
```

### **Example 3: Scheduled Deadline Reminders**

Create a Laravel command for automated reminders:

```php
// app/Console/Commands/SendDeadlineReminders.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\ClientPortal\Entities\PortalNotification;
use Modules\ClientPortal\Entities\PortalClientAccess;
use App\Models\TradeMarkTicket;
use Carbon\Carbon;

class SendDeadlineReminders extends Command
{
    protected $signature = 'portal:send-deadline-reminders';
    protected $description = 'Send deadline reminders to portal clients';

    public function handle()
    {
        $this->info('Checking for upcoming deadlines...');
        
        // Check trademark renewals (30 days, 14 days, 7 days, 1 day)
        $reminderDays = [30, 14, 7, 1];
        
        foreach ($reminderDays as $days) {
            $targetDate = Carbon::today()->addDays($days);
            
            $trademarks = TradeMarkTicket::whereDate('renewal_date', $targetDate)->get();
            
            foreach ($trademarks as $trademark) {
                // Find portal clients
                $portalClientIds = PortalClientAccess::where('department', 'trademark')
                    ->where('department_client_id', $trademark->client_id)
                    ->where('has_access', true)
                    ->pluck('portal_client_id');
                
                foreach ($portalClientIds as $portalClientId) {
                    PortalNotification::notify(
                        $portalClientId,
                        "Trademark Renewal in {$days} Days",
                        "Your trademark '{$trademark->trademark_name}' renewal is due in {$days} days.",
                        'deadline',
                        route('client.trademarks.show', $trademark->id),
                        'trademark',
                        $trademark->id,
                        ['days_until' => $days, 'renewal_date' => $trademark->renewal_date]
                    );
                }
                
                $this->info("Sent reminder for trademark #{$trademark->id}");
            }
        }
        
        $this->info('Done!');
    }
}
```

**Schedule in `app/Console/Kernel.php`:**

```php
protected function schedule(Schedule $schedule)
{
    // Run daily at 9 AM
    $schedule->command('portal:send-deadline-reminders')->dailyAt('09:00');
}
```

---

## 🎯 **Notification Controller (Create This)**

Create a controller to manage notifications:

```php
// Modules/ClientPortal/Http/Controllers/NotificationController.php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\ClientPortal\Entities\PortalNotification;

class NotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:client');
    }

    /**
     * Get all notifications
     */
    public function index()
    {
        $client = Auth::guard('client')->user();
        
        $notifications = $client->notifications()
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        return view('clientportal::notifications.index', compact('notifications'));
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($id)
    {
        $client = Auth::guard('client')->user();
        
        $notification = PortalNotification::where('id', $id)
            ->where('portal_client_id', $client->id)
            ->firstOrFail();
        
        $notification->markAsRead();
        
        if ($notification->action_url) {
            return redirect($notification->action_url);
        }
        
        return redirect()->back();
    }

    /**
     * Mark all as read
     */
    public function markAllAsRead()
    {
        $client = Auth::guard('client')->user();
        
        $client->unreadNotifications()->update([
            'is_read' => true,
            'read_at' => now()
        ]);
        
        return redirect()->back()->with('success', 'All notifications marked as read');
    }

    /**
     * Get unread count (AJAX)
     */
    public function getUnreadCount()
    {
        $client = Auth::guard('client')->user();
        
        return response()->json([
            'count' => $client->unread_notifications_count
        ]);
    }
}
```

---

## 🔗 **Add Routes for Notifications**

Add to `Modules/ClientPortal/Routes/web.php`:

```php
// Inside authenticated client routes group
Route::prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
    Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
    Route::get('/unread-count', [NotificationController::class, 'getUnreadCount'])->name('unread-count');
});
```

---

## 📊 **Database Queries**

### **Get Unread Notifications:**

```php
$client = Auth::guard('client')->user();
$unread = $client->unreadNotifications()->get();
```

### **Get Notifications by Type:**

```php
$deadlines = PortalNotification::where('portal_client_id', $clientId)
    ->where('type', 'deadline')
    ->unread()
    ->get();
```

### **Get Recent Notifications:**

```php
$recent = $client->notifications()
    ->recent(7) // Last 7 days
    ->get();
```

### **Count Unread:**

```php
$count = $client->unread_notifications_count;
// Or
$count = $client->unreadNotifications()->count();
```

---

## 🎨 **Customizing Notification Display**

### **Update Navbar to Handle Clicks:**

```blade
{{-- In layouts/navbar.blade.php --}}
@foreach(auth('client')->user()->unreadNotifications()->take(5)->get() as $notification)
    <li>
        <form action="{{ route('client.notifications.read', $notification->id) }}" method="POST" style="margin: 0;">
            @csrf
            <button type="submit" class="dropdown-item py-3" style="border: none; background: none; width: 100%; text-align: left;">
                <div class="d-flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-{{ $notification->type == 'deadline' ? 'clock' : ($notification->type == 'success' ? 'check-circle' : 'info-circle') }} 
                           text-{{ $notification->type == 'deadline' ? 'danger' : ($notification->type == 'success' ? 'success' : 'primary') }}"></i>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-1">{{ $notification->title }}</h6>
                        <p class="mb-0 small text-muted">{{ $notification->message }}</p>
                        <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                    </div>
                </div>
            </button>
        </form>
    </li>
@endforeach

{{-- Mark all as read link --}}
<li class="dropdown-header">
    <form action="{{ route('client.notifications.mark-all-read') }}" method="POST" style="display: inline;">
        @csrf
        <button type="submit" class="btn btn-link btn-sm p-0 text-primary">Mark all as read</button>
    </form>
</li>
```

---

## 🔔 **Real-Time Notifications (Optional Enhancement)**

### **Option 1: Polling (Simple)**

```javascript
// In layouts/master.blade.php
<script>
setInterval(function() {
    fetch('{{ route('client.notifications.unread-count') }}')
        .then(response => response.json())
        .then(data => {
            // Update badge count
            const badge = document.querySelector('.notification-badge');
            if (data.count > 0) {
                badge.textContent = data.count;
                badge.style.display = 'flex';
            } else {
                badge.style.display = 'none';
            }
        });
}, 60000); // Check every minute
</script>
```

### **Option 2: Pusher (Advanced)**

```php
// When creating notification, broadcast event
use Modules\ClientPortal\Events\NotificationSent;

$notification = PortalNotification::notify(...);
broadcast(new NotificationSent($notification));

// Client listens on Echo channel
Echo.private(`portal-client.{userId}`)
    .listen('NotificationSent', (e) => {
        // Update UI in real-time
        updateNotificationBell(e.notification);
    });
```

---

## 📧 **Email Notifications (Optional)**

### **Send Email with Notification:**

```php
use Illuminate\Support\Facades\Mail;

// Create notification
$notification = PortalNotification::notify(
    $portalClientId,
    'Trademark Renewal Due',
    'Your trademark needs renewal in 30 days.',
    'deadline'
);

// Send email
$client = PortalClient::find($portalClientId);
Mail::to($client->email)->send(new \App\Mail\PortalNotificationMail($notification));
```

---

## 🎯 **Practical Integration Guide**

### **Where to Add Notifications:**

**1. In Trademark Module:**
- When status changes → `update` notification
- When renewal due → `deadline` notification
- When document uploaded → `info` notification
- When application approved → `success` notification

**2. In Patent Module:**
- When status changes → `update` notification
- When annual fee due → `deadline` notification
- When application filed → `info` notification

**3. In Litigation Module:**
- When case updated → `update` notification
- When hearing scheduled → `deadline` notification
- When procedure date set → `deadline` notification
- When case closed → `success` notification

**4. In Accounting Module:**
- When invoice created → `info` notification
- When payment due → `deadline` notification
- When payment received → `success` notification

---

## ✅ **Current Status**

**What's Working:**
- ✅ Database table created
- ✅ Model with methods
- ✅ Navbar display with badge
- ✅ Dropdown with notifications
- ✅ Static `notify()` helper
- ✅ Read/unread tracking
- ✅ Types and icons
- ✅ Action URLs
- ✅ Metadata support

**What's Ready to Add:**
- 📧 Email integration (structure ready)
- 🔔 Real-time updates (Pusher/polling)
- 📱 Push notifications (mobile)
- 📊 Notification center page
- 🔕 Notification preferences

---

## 🚀 **Quick Test**

### **Send Test Notification:**

```bash
php artisan tinker
```

```php
use Modules\ClientPortal\Entities\PortalNotification;

PortalNotification::notify(
    1,  // portal_client_id
    'Test Notification',
    'This is a test notification to see how it appears in the portal!',
    'info',
    route('client.dashboard')
);

echo "✅ Notification sent!\n";
exit;
```

### **View in Portal:**

1. Login: `http://127.0.0.1:8000/client/login`
2. Look at navbar: Bell icon should show badge "1"
3. Click bell: See your test notification
4. Click notification: Navigates to dashboard
5. Bell badge: Should be empty now

---

## 📚 **Summary**

### **How Notifications Work:**

1. **Staff creates notification** (via code or future admin UI)
2. **Notification saved** in `portal_notifications` table
3. **Client sees badge** on bell icon with count
4. **Client clicks bell** → Dropdown shows notifications
5. **Client clicks notification** → Marks as read, navigates to URL
6. **Badge updates** automatically

### **Key Methods:**

```php
// Send notification
PortalNotification::notify($clientId, $title, $message, $type);

// Mark as read
$notification->markAsRead();

// Get unread
$client->unreadNotifications()->get();

// Get count
$client->unread_notifications_count;
```

---

## ✅ **Ready to Use!**

The notification system is **fully functional** and ready for integration throughout your AIPT system.

Just use `PortalNotification::notify()` anywhere you want to notify clients! 🔔✨
