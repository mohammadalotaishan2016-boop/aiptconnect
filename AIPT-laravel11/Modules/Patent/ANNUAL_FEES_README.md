# Annual Fees Management System for Patents

## Overview
The Annual Fees Management System is a comprehensive solution for managing patent maintenance fees, deadlines, and payments across multiple countries and jurisdictions.

## Features

### 1. Database Structure
- **Patent Table Updates**: Added annual fee fields to `pt_patent_tkts`
- **Fee Rules Table**: `pt_annual_fee_rules` for country-specific fee schedules
- **Deadlines Table**: `pt_annual_fee_deadlines` for tracking individual fee deadlines
- **Payments Table**: `pt_annual_fee_payments` for recording fee payments

### 2. Core Functionality
- **Automatic Deadline Generation**: Based on filing dates and country rules
- **Multi-Currency Support**: USD, EUR, GBP, JPY, SAR
- **Late Fee Calculation**: Percentage and fixed amount late fees
- **Payment Tracking**: Complete audit trail of all payments
- **Status Management**: Pending, Paid, Overdue, Waived

### 3. User Interface
- **Dashboard Integration**: Quick access from main patent dashboard
- **Comprehensive Views**: Index, Create, Edit, Show views
- **Filtering & Search**: By status, country, date range
- **Summary Cards**: Visual overview of fee statuses

## Database Schema

### Patent Table Updates
```sql
ALTER TABLE pt_patent_tkts ADD COLUMN annual_fees decimal(10,2) DEFAULT 0.00;
ALTER TABLE pt_patent_tkts ADD COLUMN next_annual_fee_date date NULL;
ALTER TABLE pt_patent_tkts ADD COLUMN annual_fee_year int NULL;
ALTER TABLE pt_patent_tkts ADD COLUMN annual_fee_status enum('pending','paid','overdue','waived') DEFAULT 'pending';
ALTER TABLE pt_patent_tkts ADD COLUMN total_annual_fees_paid decimal(10,2) DEFAULT 0.00;
ALTER TABLE pt_patent_tkts ADD COLUMN last_annual_fee_paid_date date NULL;
```

### Fee Rules Table
```sql
CREATE TABLE pt_annual_fee_rules (
    id bigint unsigned PRIMARY KEY AUTO_INCREMENT,
    country_id bigint unsigned NOT NULL,
    patent_type enum('patent','utility_model','design') DEFAULT 'patent',
    year_from int NOT NULL,
    year_to int NULL,
    fee_amount decimal(10,2) NOT NULL,
    currency varchar(3) DEFAULT 'USD',
    due_date_rule varchar(100) NOT NULL,
    grace_period_days int DEFAULT 0,
    late_fee_percentage decimal(5,2) DEFAULT 0.00,
    late_fee_fixed decimal(10,2) DEFAULT 0.00,
    notes text NULL,
    is_active boolean DEFAULT true,
    created_at timestamp NULL DEFAULT NULL,
    updated_at timestamp NULL DEFAULT NULL
);
```

### Deadlines Table
```sql
CREATE TABLE pt_annual_fee_deadlines (
    id bigint unsigned PRIMARY KEY AUTO_INCREMENT,
    patent_id bigint unsigned NOT NULL,
    country_id bigint unsigned NOT NULL,
    fee_year int NOT NULL,
    due_date date NOT NULL,
    fee_amount decimal(10,2) NOT NULL,
    currency varchar(3) DEFAULT 'USD',
    status enum('pending','paid','overdue','waived') DEFAULT 'pending',
    paid_date date NULL,
    paid_amount decimal(10,2) NULL,
    late_fees decimal(10,2) DEFAULT 0.00,
    total_amount_due decimal(10,2) NOT NULL,
    invoice_id bigint unsigned NULL,
    notes text NULL,
    added_by bigint unsigned NULL,
    created_at timestamp NULL DEFAULT NULL,
    updated_at timestamp NULL DEFAULT NULL
);
```

### Payments Table
```sql
CREATE TABLE pt_annual_fee_payments (
    id bigint unsigned PRIMARY KEY AUTO_INCREMENT,
    deadline_id bigint unsigned NOT NULL,
    amount_paid decimal(10,2) NOT NULL,
    currency varchar(3) DEFAULT 'USD',
    exchange_rate decimal(16,8) DEFAULT 1.00000000,
    amount_usd decimal(10,2) NOT NULL,
    payment_date date NOT NULL,
    payment_method enum('bank_transfer','credit_card','cash','other') DEFAULT 'bank_transfer',
    transaction_reference varchar(255) NULL,
    notes text NULL,
    recorded_by bigint unsigned NOT NULL,
    created_at timestamp NULL DEFAULT NULL,
    updated_at timestamp NULL DEFAULT NULL
);
```

## Usage

### 1. Access the System
- Navigate to the Patent Dashboard
- Click on "Annual Fees Management" section
- Use the quick access buttons for common tasks

### 2. Create Fee Rules
- Define country-specific fee schedules
- Set due date calculation rules
- Configure late fee penalties
- Set grace periods

### 3. Generate Deadlines
- Automatically generate deadlines for all active patents
- Based on configured fee rules
- Calculates due dates from filing dates

### 4. Manage Deadlines
- View all fee deadlines
- Filter by status, country, date
- Mark fees as paid
- Track payment history

### 5. Record Payments
- Record fee payments
- Multiple payment methods
- Transaction references
- Currency conversion support

## Routes

### Annual Fees Routes
```php
Route::prefix('annual-fees')->name('annual-fees.')->group(function () {
    Route::get('/', [AnnualFeeController::class, 'index'])->name('index');
    Route::get('/create', [AnnualFeeController::class, 'create'])->name('create');
    Route::post('/', [AnnualFeeController::class, 'store'])->name('store');
    Route::get('/{id}', [AnnualFeeController::class, 'show'])->name('show');
    Route::get('/{id}/edit', [AnnualFeeController::class, 'edit'])->name('edit');
    Route::put('/{id}', [AnnualFeeController::class, 'update'])->name('update');
    Route::delete('/{id}', [AnnualFeeController::class, 'destroy'])->name('destroy');
    Route::get('/{id}/mark-paid', [AnnualFeeController::class, 'markAsPaid'])->name('mark-paid');
    Route::post('/{id}/mark-paid', [AnnualFeeController::class, 'markAsPaid'])->name('mark-paid-post');
    Route::get('/generate-all', [AnnualFeeController::class, 'generateAll'])->name('generate-all');
});
```

## Models

### AnnualFeeRule
- Manages fee rules for different countries and patent types
- Calculates late fees based on overdue days
- Validates rule applicability for specific years

### AnnualFeeDeadline
- Tracks individual fee deadlines
- Manages payment status
- Calculates overdue status and days

### AnnualFeePayment
- Records individual payments
- Supports multiple payment methods
- Tracks currency conversion

## Controller

### AnnualFeeController
- **index()**: List all deadlines with filtering
- **create()**: Show deadline creation form
- **store()**: Save new deadline
- **show()**: Display deadline details
- **edit()**: Show edit form
- **update()**: Update deadline
- **destroy()**: Delete deadline
- **markAsPaid()**: Record payment
- **generateDeadlines()**: Generate deadlines for specific patent
- **generateAll()**: Generate deadlines for all patents

## Views

### Index View
- Comprehensive deadline listing
- Status-based filtering
- Summary statistics
- Bulk operations

### Create/Edit Views
- Form-based deadline management
- Validation and error handling
- Auto-fill functionality

### Show View
- Detailed deadline information
- Payment history
- Related patent data

## Configuration

### Fee Rules Setup
1. **Country Rules**: Define fee schedules per country
2. **Due Date Rules**: Set calculation formulas (e.g., "filing_date + 3 years + 6 months")
3. **Late Fees**: Configure penalty structures
4. **Grace Periods**: Set acceptable delay periods

### Sample Rules
```php
// US Patent Rule
[
    'country_id' => 1,
    'patent_type' => 'patent',
    'year_from' => 4,
    'fee_amount' => 100.00,
    'currency' => 'USD',
    'due_date_rule' => 'filing_date + 3 years + 6 months',
    'grace_period_days' => 30,
    'late_fee_percentage' => 10.00,
    'late_fee_fixed' => 25.00
]

// EU Patent Rule
[
    'country_id' => 2,
    'patent_type' => 'patent',
    'year_from' => 3,
    'fee_amount' => 150.00,
    'currency' => 'EUR',
    'due_date_rule' => 'filing_date + 2 years + 6 months',
    'grace_period_days' => 60,
    'late_fee_percentage' => 15.00,
    'late_fee_fixed' => 30.00
]
```

## Security

### Permissions
- **patents-annual-fees-list**: View deadlines
- **patents-annual-fees-create**: Create deadlines
- **patents-annual-fees-edit**: Edit deadlines
- **patents-annual-fees-delete**: Delete deadlines

### Data Validation
- Input validation for all forms
- SQL injection prevention
- XSS protection
- CSRF token validation

## Integration

### Accounting Module
- Links to invoice system
- Payment tracking
- Financial reporting

### Patent Module
- Seamless integration with existing patent management
- Automatic deadline generation
- Status synchronization

## Maintenance

### Regular Tasks
1. **Update Fee Rules**: Keep country fee schedules current
2. **Generate Deadlines**: Run for new patents
3. **Monitor Overdue**: Track late payments
4. **Payment Reconciliation**: Verify payment records

### Data Backup
- Regular database backups
- Export functionality for reporting
- Audit trail maintenance

## Troubleshooting

### Common Issues
1. **Deadlines Not Generating**: Check fee rules configuration
2. **Payment Not Recording**: Verify user permissions
3. **Late Fee Calculation**: Review grace period settings
4. **Currency Issues**: Check exchange rate configuration

### Debug Mode
- Enable logging for detailed error tracking
- Use tinker for database queries
- Check migration status

## Future Enhancements

### Planned Features
1. **Email Notifications**: Automated deadline reminders
2. **Bulk Operations**: Mass deadline management
3. **Advanced Reporting**: Financial analytics
4. **API Integration**: External system connectivity
5. **Mobile Support**: Responsive design improvements

### Scalability
- Database optimization for large portfolios
- Caching for performance
- Queue processing for bulk operations

## Support

For technical support or questions about the Annual Fees Management System:
1. Check this documentation
2. Review error logs
3. Contact the development team
4. Submit issue reports with detailed information

---

**Version**: 1.0.0  
**Last Updated**: August 24, 2025  
**Compatibility**: Laravel 10+, PHP 8.1+
