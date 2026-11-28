# Fee Management Module - Installation Guide

## Quick Start (Already Installed!)

The Fee Management module has been successfully installed and configured in your AIPT system.

## What's Been Done

✅ **Module Created**: FeeManagement module structure created
✅ **Database Migrated**: All 8 tables created successfully
✅ **Permissions Seeded**: All permissions and roles created
✅ **Sample Data**: Demo categories, fee types, and fees created
✅ **Module Enabled**: Module is active and ready to use
✅ **Routes Registered**: Web and API routes configured

## Access the Module

1. **Web Interface**: Navigate to `/fee-management` in your browser
2. **Default Login**: Use your admin credentials

## Next Steps

### 1. Assign Permissions to Users

```bash
php artisan tinker
```

Then run:
```php
$user = User::find(1); // Your user ID
$user->assignRole('Fee Management Admin');
```

### 2. Configure Your Fees

1. Visit `/fee-management/categories` to create your fee categories
2. Add fee types under each category
3. Configure official fees (government fees)
4. Configure attorney fees (internal service fees)
5. Create fee schedules if needed

### 3. Integration

To integrate with existing modules:

```php
// In your invoice/transaction code
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;

// Get applicable fees
$fees = OfficialFee::current()
    ->forCountry($countryId)
    ->get();
```

## Database Tables Created

1. **fee_categories** - Organize fees into categories
2. **fee_types** - Define specific types of fees
3. **official_fees** - Government/official body fees
4. **attorney_fees** - Internal service fees
5. **fee_schedules** - Batch fee configurations
6. **fee_schedule_items** - Individual fees in schedules
7. **fee_histories** - Complete audit trail
8. **fee_applications** - Track applied fees

## Available Roles

The following roles have been created:

- **Fee Management Admin** - Full access
- **Fee Management Manager** - Can manage but not approve
- **Fee Management Viewer** - Read-only access
- **Accounting** - Can view and use fees

## API Access

API endpoints are available at `/api/fee-management/*`

Authentication required using Sanctum tokens.

## Support

For issues or questions, refer to the main README.md file in the module directory.

## Maintenance

### Regular Tasks

1. **Update Exchange Rates**: Manually update currency exchange rates regularly
2. **Review Expiring Fees**: Check dashboard for fees expiring soon
3. **Approve Pending Fees**: Visit pending approvals page regularly
4. **Monitor History**: Review audit logs for compliance

### Backup

Always backup before major changes:
```bash
php artisan backup:run
```

## Troubleshooting

### Issue: Cannot access module
**Solution**: Check if you have the right permissions
```bash
php artisan tinker
User::find(YOUR_ID)->permissions->pluck('name');
```

### Issue: Migrations failed
**Solution**: Check if tables already exist
```bash
php artisan migrate:status
```

### Issue: Permissions not working
**Solution**: Clear cache
```bash
php artisan cache:clear
php artisan config:clear
```

---

**Module Status**: ✅ PRODUCTION READY

**Last Updated**: October 9, 2025

**Version**: 1.0.0

