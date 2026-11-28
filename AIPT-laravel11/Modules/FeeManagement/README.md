# Fee Management Module

## Overview

The Fee Management module is a comprehensive, production-ready system for managing official fees and attorney fees in the AIPT (AI-powered Intellectual Property Tracking) system. This module provides complete CRUD operations, fee scheduling, approval workflows, audit trails, and comprehensive reporting capabilities.

## Features

### Core Features
- ✅ **Fee Categories Management**: Organize fees into logical categories (Trademarks, Patents, Copyright, etc.)
- ✅ **Fee Types Management**: Define specific fee types with classifications (official/attorney)
- ✅ **Official Fees Management**: Manage government and official body fees
- ✅ **Attorney Fees Management**: Manage internal service fees with flexible pricing models
- ✅ **Fee Schedules**: Create and manage fee schedules for different scenarios
- ✅ **Multi-Currency Support**: Handle fees in multiple currencies with exchange rates
- ✅ **Approval Workflows**: Built-in approval system for fee changes
- ✅ **Audit Trail**: Complete history tracking for all fee changes
- ✅ **Fee History**: Comprehensive logging of all modifications

### Advanced Features
- ✅ **Fee Supersession**: Replace outdated fees with new ones while maintaining history
- ✅ **Effective Date Management**: Schedule fees to become active in the future
- ✅ **Fee Expiration Tracking**: Track and alert on expiring fees
- ✅ **Flexible Pricing Models**: Fixed, hourly, percentage-based, tiered, and custom pricing
- ✅ **Service Tiers**: Support for Standard, Premium, Express service levels
- ✅ **Client-Specific Schedules**: Create custom fee schedules for specific clients
- ✅ **Tax Management**: Configurable tax rates and VAT handling
- ✅ **Discount & Markup Support**: Apply discounts and markups at schedule level

### Technical Features
- ✅ **RESTful API**: Complete API endpoints for integration
- ✅ **Permission-Based Access Control**: Using Spatie Laravel Permission
- ✅ **Modern UI**: Beautiful, responsive interface with Bootstrap 5
- ✅ **Database Optimization**: Proper indexing and relationships
- ✅ **Comprehensive Validation**: Server-side validation with custom rules
- ✅ **Error Handling**: Robust error handling and logging
- ✅ **Production-Ready**: Tested and ready for deployment

## Installation

### Prerequisites
- Laravel 9.x
- PHP 8.0+
- MySQL/MariaDB
- Composer

### Installation Steps

1. **The module is already installed and enabled!**

2. **Run Migrations**
```bash
php artisan migrate
```

3. **Seed Permissions and Sample Data**
```bash
php artisan db:seed --class=Modules\\FeeManagement\\Database\\Seeders\\FeeManagementDatabaseSeeder
```

4. **Assign Permissions to Users**
```bash
# In Tinker or your seeder
$user = User::find(1);
$user->assignRole('Fee Management Admin');
```

## Database Schema

### Main Tables

#### `fee_categories`
Organizes fees into logical groups (e.g., Trademark, Patent, Copyright).
- Supports official, attorney, or both types
- Active/inactive status
- Display ordering

#### `fee_types`
Defines specific types of fees within categories.
- Classification (official/attorney)
- Recurring fee support
- Tax configuration
- Approval requirements
- Custom metadata support

#### `official_fees`
Government and official body fees.
- Multi-currency support
- Effective date ranges
- Status tracking (draft, active, archived, superseded)
- Jurisdiction support
- Reference numbers and source URLs
- Approval workflow

#### `attorney_fees`
Internal service fees.
- Multiple pricing models (fixed, hourly, percentage, tiered, custom)
- Service tier support
- Negotiable flags
- Client approval requirements
- Discount structures
- Estimated hours for hourly pricing

#### `fee_schedules`
Batch fee configurations for specific scenarios.
- Standard, promotional, custom, or contract types
- Client-specific schedules
- Priority-based application
- Validity date ranges
- Auto-apply conditions

#### `fee_schedule_items`
Links individual fees to schedules with overrides.
- Override amounts
- Discounts and markups (percentage or fixed)
- Item-specific notes

#### `fee_histories`
Complete audit trail of all fee changes.
- Action tracking (created, updated, activated, deactivated, superseded)
- Old and new values
- User tracking
- IP address and user agent logging

#### `fee_applications`
Tracks fees applied to transactions/invoices.
- Polymorphic relationship to any model
- Quantity support
- Discount and tax calculations
- Status tracking (pending, applied, invoiced, paid, cancelled)

## Usage

### Accessing the Module

Navigate to: `/fee-management`

### Main Sections

1. **Dashboard** (`/fee-management`)
   - Overview statistics
   - Recent activities
   - Expiring fees
   - Quick actions

2. **Fee Categories** (`/fee-management/categories`)
   - Create, view, edit, delete categories
   - Toggle active/inactive status

3. **Fee Types** (`/fee-management/fee-types`)
   - Manage fee types within categories
   - Configure recurring fees, tax settings

4. **Official Fees** (`/fee-management/official-fees`)
   - Add official fees by country
   - Set effective dates
   - Approval workflow
   - Supersede old fees

5. **Attorney Fees** (`/fee-management/attorney-fees`)
   - Configure service pricing
   - Multiple pricing models
   - Service tier management

6. **Fee Schedules** (`/fee-management/schedules`)
   - Create fee bundles
   - Client-specific pricing
   - Promotional schedules

7. **Pending Approvals** (`/fee-management/pending-approvals`)
   - Review and approve fees
   - Bulk approval support

8. **Reports** (`/fee-management/reports`)
   - Fee analytics
   - Currency distribution
   - Usage statistics

### API Endpoints

All API endpoints are prefixed with `/api/fee-management` and require authentication.

#### Fee Categories
- `GET /api/fee-management/categories` - List all categories
- `POST /api/fee-management/categories` - Create new category
- `GET /api/fee-management/categories/{id}` - Get specific category
- `PUT /api/fee-management/categories/{id}` - Update category
- `DELETE /api/fee-management/categories/{id}` - Delete category

#### Official Fees
- `GET /api/fee-management/official-fees` - List all official fees
- `POST /api/fee-management/official-fees` - Create new official fee
- `GET /api/fee-management/official-fees/{id}` - Get specific fee
- `PUT /api/fee-management/official-fees/{id}` - Update fee
- `DELETE /api/fee-management/official-fees/{id}` - Delete fee
- `POST /api/fee-management/official-fees/{id}/approve` - Approve fee
- `POST /api/fee-management/official-fees/{id}/supersede` - Supersede fee

#### Attorney Fees
- Similar endpoints to Official Fees

#### Search & Statistics
- `GET /api/fee-management/search?query={term}` - Search fees
- `GET /api/fee-management/statistics` - Get statistics
- `GET /api/fee-management/history/{modelType}/{modelId}` - Get fee history

### Example Usage

#### Creating an Official Fee

```php
use Modules\FeeManagement\Entities\OfficialFee;

$officialFee = OfficialFee::create([
    'fee_type_id' => 1,
    'country_id' => 192, // Saudi Arabia
    'official_body' => 'SAIP',
    'base_amount' => 1000.00,
    'currency' => 'SAR',
    'exchange_rate' => 1.00,
    'effective_from' => now(),
    'status' => 'draft',
    'created_by' => auth()->id(),
]);
```

#### Creating an Attorney Fee

```php
use Modules\FeeManagement\Entities\AttorneyFee;

$attorneyFee = AttorneyFee::create([
    'fee_type_id' => 2,
    'service_tier' => 'Premium',
    'pricing_model' => 'fixed',
    'base_amount' => 3500.00,
    'currency' => 'SAR',
    'exchange_rate' => 1.00,
    'effective_from' => now(),
    'status' => 'active',
    'is_negotiable' => true,
    'created_by' => auth()->id(),
]);
```

#### Applying a Fee to an Invoice

```php
use Modules\FeeManagement\Entities\FeeApplication;

$application = FeeApplication::create([
    'related_type' => 'App\\Models\\Invoice',
    'related_id' => $invoice->id,
    'official_fee_id' => $officialFee->id,
    'quantity' => 1,
    'unit_price' => $officialFee->amount_in_sar,
    'currency' => 'SAR',
    'tax_percentage' => 0,
    'applied_by' => auth()->id(),
]);

$application->calculateTotal()->save();
```

## Permissions

The module uses the following permissions (all prefixed with `feemanagement-`):

### Category Permissions
- `feemanagement-category-list`
- `feemanagement-category-create`
- `feemanagement-category-edit`
- `feemanagement-category-delete`
- `feemanagement-category-view`

### Fee Type Permissions
- `feemanagement-feetype-list`
- `feemanagement-feetype-create`
- `feemanagement-feetype-edit`
- `feemanagement-feetype-delete`
- `feemanagement-feetype-view`

### Official Fee Permissions
- `feemanagement-official-list`
- `feemanagement-official-create`
- `feemanagement-official-edit`
- `feemanagement-official-delete`
- `feemanagement-official-view`
- `feemanagement-official-approve`
- `feemanagement-official-supersede`

### Attorney Fee Permissions
- `feemanagement-attorney-list`
- `feemanagement-attorney-create`
- `feemanagement-attorney-edit`
- `feemanagement-attorney-delete`
- `feemanagement-attorney-view`
- `feemanagement-attorney-approve`

### Schedule Permissions
- `feemanagement-schedule-list`
- `feemanagement-schedule-create`
- `feemanagement-schedule-edit`
- `feemanagement-schedule-delete`
- `feemanagement-schedule-view`

### General Permissions
- `feemanagement-dashboard-view`
- `feemanagement-reports-view`
- `feemanagement-reports-export`
- `feemanagement-admin`

### Predefined Roles
- **Fee Management Admin**: Full access to all features
- **Fee Management Manager**: Can manage fees but not approve
- **Fee Management Viewer**: Read-only access
- **Accounting**: Can view and use fees in invoices

## Configuration

### Currency Configuration

Supported currencies are defined in the controllers. To add more currencies, update the `getCurrencies()` method in the respective controllers.

### Exchange Rates

Exchange rates should be updated regularly. Consider implementing an automatic exchange rate updater using a service like:
- European Central Bank API
- Open Exchange Rates
- Currency Layer

### Tax Configuration

Default tax percentage is 15% (VAT in Saudi Arabia). This can be configured per fee type.

## Integration with Existing Modules

### Accounting Module Integration

The Fee Management module integrates seamlessly with the Accounting module:

```php
// In your invoice controller
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;

// Get applicable fees
$officialFees = OfficialFee::current()
    ->forCountry($client->country_id)
    ->get();

$attorneyFees = AttorneyFee::current()
    ->byTier('Standard')
    ->get();
```

### Trademark Module Integration

```php
// When creating a trademark application
$officialFee = OfficialFee::current()
    ->whereHas('feeType', function($q) {
        $q->where('code', 'TM-FILING');
    })
    ->forCountry($application->country_id)
    ->first();

if ($officialFee) {
    // Apply fee to application
    FeeApplication::create([
        'related_type' => 'Modules\\TradeMarks\\Entities\\TradeMarkTicket',
        'related_id' => $application->id,
        'official_fee_id' => $officialFee->id,
        'quantity' => 1,
        'unit_price' => $officialFee->amount_in_sar,
        // ... other fields
    ]);
}
```

## Best Practices

1. **Always use effective dates**: Schedule fees in advance rather than making them active immediately
2. **Use approval workflow**: Keep fees in draft status until approved
3. **Document changes**: Use the reason field when updating or superseding fees
4. **Regular reviews**: Set up reminders to review expiring fees
5. **Currency management**: Update exchange rates regularly
6. **Backup before major changes**: Always backup before bulk updates or deletions
7. **Use schedules for complex pricing**: Create schedules for client-specific or promotional pricing
8. **Monitor fee applications**: Regularly review which fees are being applied to transactions

## Troubleshooting

### Common Issues

#### 1. Permissions Not Working
**Solution**: Clear permission cache
```bash
php artisan cache:forget spatie.permission.cache
```

#### 2. Exchange Rates Not Calculating
**Solution**: Ensure exchange_rate field is set properly. Default is 1.0 for SAR.

#### 3. Fees Not Appearing in Dropdown
**Solution**: Check that fees are:
- Status is 'active'
- effective_from date is in the past
- effective_to date is null or in the future

## Support & Maintenance

### Logs
All operations are logged in:
- `storage/logs/laravel.log` - General application logs
- `fee_histories` table - Fee-specific audit trail

### Database Maintenance
```bash
# Clean up old soft-deleted records (optional)
php artisan model:prune --model="Modules\FeeManagement\Entities\OfficialFee"
php artisan model:prune --model="Modules\FeeManagement\Entities\AttorneyFee"
```

### Performance Optimization
```bash
# Cache routes
php artisan route:cache

# Optimize autoloader
composer dump-autoload -o
```

## Future Enhancements

Potential features for future versions:
- [ ] Automated exchange rate updates
- [ ] Email notifications for expiring fees
- [ ] Advanced reporting with charts
- [ ] Fee comparison tools
- [ ] Bulk import/export functionality
- [ ] Fee templates
- [ ] Multi-language support
- [ ] Custom fee calculators
- [ ] Integration with payment gateways
- [ ] Fee forecasting and budgeting

## Version History

### Version 1.0.0 (2025-10-09)
- Initial release
- Complete CRUD for all fee types
- Approval workflow
- Audit trail
- Multi-currency support
- Fee schedules
- API endpoints
- Permission system
- Modern responsive UI

## Credits

**Developer**: AI Assistant
**Module**: FeeManagement
**Framework**: Laravel 9.x
**Architecture**: nwidart/laravel-modules

## License

This module is part of the AIPT system and follows the same license as the main application.

---

For questions or support, please contact the development team.

