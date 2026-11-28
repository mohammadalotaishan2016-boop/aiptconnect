# Client Portal Module - Installation Guide

## Step 1: Add Authentication Guard

Add the following to `config/auth.php`:

```php
// In 'guards' array
'client' => [
    'driver' => 'session',
    'provider' => 'portal_clients',
],

// In 'providers' array
'portal_clients' => [
    'driver' => 'eloquent',
    'model' => Modules\ClientPortal\Entities\PortalClient::class,
],

// In 'passwords' array
'portal_clients' => [
    'provider' => 'portal_clients',
    'table' => 'password_resets',
    'expire' => 60,
    'throttle' => 60,
],
```

## Step 2: Run Migrations

```bash
php artisan migrate
```

## Step 3: Enable the Module

```bash
php artisan module:enable ClientPortal
```

## Step 4: Clear Cache

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Step 5: Create Storage Link (if not already done)

```bash
php artisan storage:link
```

## Step 6: Set Permissions

Ensure storage directories are writable:
```bash
chmod -R 775 storage/app/public
chmod -R 775 storage/logs
```

## Step 7: Create First Portal Client (Optional)

You can create a portal client manually in the database or through the registration form.

## Features

### 1. Unified Client Authentication
- Single login for all departments (Trademarks, Patents, Litigation)
- Separate guard from staff authentication
- Remember me functionality
- Password reset capability

### 2. Department Access Control
- Clients can access multiple departments
- Access is managed through `portal_client_access` table
- Staff can grant/revoke access to specific departments

### 3. Unified Notes System
- Clients can add notes to any trademark, patent, or case
- Notes are synchronized across all related items
- Notes support attachments
- Priority levels (low, medium, high, urgent)
- Resolution tracking

### 4. Activity Logging
- Every client action is logged
- IP address and user agent tracking
- Useful for security auditing

### 5. Notification System
- Real-time notifications for clients
- Deadline reminders
- Status updates
- Document uploads

## Usage for Staff

### Granting Client Access

```php
use Modules\ClientPortal\Entities\PortalClient;
use Modules\ClientPortal\Entities\PortalClientAccess;

// Find or create portal client
$portalClient = PortalClient::where('email', 'client@example.com')->first();

// Grant access to trademark department
PortalClientAccess::create([
    'portal_client_id' => $portalClient->id,
    'department' => 'trademark',
    'department_client_id' => 123, // ID from clients table
    'has_access' => true,
    'granted_by' => auth()->id(),
    'access_granted_at' => now(),
]);

// Grant access to patent department
PortalClientAccess::create([
    'portal_client_id' => $portalClient->id,
    'department' => 'patent',
    'department_client_id' => 456, // ID from pt_clients table
    'has_access' => true,
    'granted_by' => auth()->id(),
    'access_granted_at' => now(),
]);
```

### Sending Notifications

```php
use Modules\ClientPortal\Entities\PortalNotification;

PortalNotification::notify(
    $portalClientId,
    'Trademark Renewal Reminder',
    'Your trademark "BRAND NAME" is due for renewal in 30 days.',
    'deadline',
    route('client.trademarks.show', $trademarkId),
    'trademark',
    $trademarkId
);
```

## API Endpoints (Optional)

If you want to use the portal as an API, add the following to `Modules/ClientPortal/Routes/api.php`:

```php
Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/trademarks', [TrademarksController::class, 'index']);
    Route::get('/patents', [PatentsController::class, 'index']);
    Route::get('/cases', [CasesController::class, 'index']);
    Route::post('/notes', [NotesController::class, 'store']);
});
```

## Security Considerations

1. **Password Policy**: Enforce strong passwords (minimum 8 characters)
2. **Session Management**: Sessions expire after 2 hours of inactivity
3. **Activity Logging**: All actions are logged for audit purposes
4. **Access Control**: Middleware verifies department access on every request
5. **CSRF Protection**: All forms include CSRF tokens

## Customization

### Changing Theme Colors

Edit `/Modules/ClientPortal/Resources/views/layouts/master.blade.php` and modify the CSS variables.

### Adding Custom Fields

1. Create migration to add fields to `portal_clients` table
2. Update `PortalClient` model's `$fillable` array
3. Update profile form in `Resources/views/profile/index.blade.php`

### Custom Email Templates

Create blade templates in `Resources/views/emails/` directory.

## Troubleshooting

### Issue: "Target class does not exist"
Solution: Run `composer dump-autoload` and `php artisan config:cache`

### Issue: "Route not found"
Solution: Run `php artisan route:cache`

### Issue: "Middleware not found"
Solution: Ensure middleware is registered in `ClientPortalServiceProvider.php`

## Support

For issues or questions, contact the development team.

