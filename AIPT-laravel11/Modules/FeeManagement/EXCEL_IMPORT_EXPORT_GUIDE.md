# FeeManagement Excel Import/Export Guide

## 📊 Overview

The FeeManagement module now includes comprehensive Excel import/export functionality for both Official Fees and Attorney Fees. This allows you to:
- **Bulk import** fees from Excel files
- **Export** existing fees to Excel
- **Download templates** with sample data and instructions

---

## 🚀 Features

### ✅ **Import Features**
- Import multiple fees at once from Excel
- Automatic validation of data
- Error reporting for invalid rows
- Supports XLSX, XLS, and CSV formats
- Batch processing for large files
- Skips invalid rows and continues
- Complete audit trail

### ✅ **Export Features**
- Export all fees or filtered results
- Download as Excel files
- Includes all fee details
- Respects current filter settings

### ✅ **Template Features**
- Downloadable Excel templates
- Sample data included
- Column descriptions in headers
- Pre-formatted and styled

---

## 📁 File Structure

```
Modules/FeeManagement/
├── Imports/
│   ├── OfficialFeesImport.php      # Official fees import logic
│   └── AttorneyFeesImport.php      # Attorney fees import logic
├── Exports/
│   ├── OfficialFeesExport.php      # Export existing official fees
│   ├── AttorneyFeesExport.php      # Export existing attorney fees
│   ├── OfficialFeesTemplateExport.php  # Download template for official fees
│   └── AttorneyFeesTemplateExport.php  # Download template for attorney fees
├── Resources/views/
│   ├── official-fees/
│   │   └── import.blade.php        # Import UI for official fees
│   └── attorney-fees/
│       └── import.blade.php        # Import UI for attorney fees
└── Routes/web.php                  # Import/export routes
```

---

## 🔗 Routes

### Official Fees Routes
```php
GET  /fee-management/official-fees/import          # Show import form
POST /fee-management/official-fees/import          # Process import
GET  /fee-management/official-fees/template        # Download template
GET  /fee-management/official-fees/export          # Export fees
```

### Attorney Fees Routes
```php
GET  /fee-management/attorney-fees/import          # Show import form
POST /fee-management/attorney-fees/import          # Process import
GET  /fee-management/attorney-fees/template        # Download template
GET  /fee-management/attorney-fees/export          # Export fees
```

---

## 📝 How to Import Official Fees

### Step 1: Access Import Page
1. Navigate to `/fee-management/official-fees`
2. Click the **"Import"** button (green button)
3. You'll see the import form

### Step 2: Download Template
1. Click **"Download Import Template"** button
2. Open the downloaded `official_fees_import_template.xlsx`
3. You'll see sample data with proper format

### Step 3: Prepare Your Data
Fill in your Excel file with the following columns:

#### Required Columns:
- **fee_type_code**: Fee type code (e.g., TM-FILING, PT-FILING)
- **base_amount**: Fee amount (e.g., 1000.00)

#### Optional Columns:
- **country_code**: 2-letter code (e.g., SA, US, GB)
- **country_id**: Database ID of country
- **jurisdiction**: State/Province name
- **official_body**: Organization name (e.g., SAIP, USPTO)
- **currency**: 3-letter code (SAR, USD, EUR)
- **exchange_rate**: Rate to SAR (default: 1.00)
- **effective_from**: Start date (YYYY-MM-DD)
- **effective_to**: End date (YYYY-MM-DD)
- **status**: draft, active, archived, superseded
- **notes**: Additional information
- **reference_number**: Official reference
- **source_url**: Link to official source
- **approved_at**: Approval timestamp (for active fees)

### Step 4: Upload and Import
1. Select your Excel file
2. Click **"Import Official Fees"**
3. Wait for processing
4. View results and any errors

---

## 📝 How to Import Attorney Fees

### Step 1: Access Import Page
1. Navigate to `/fee-management/attorney-fees`
2. Click the **"Import"** button (green button)

### Step 2: Download Template
1. Click **"Download Import Template"**
2. Open `attorney_fees_import_template.xlsx`
3. Review the 3 sample rows showing different pricing models

### Step 3: Prepare Your Data

#### Required Columns:
- **fee_type_code**: Fee type code (e.g., TM-SEARCH, PT-DRAFTING)
- **base_amount**: Base fee amount or rate

#### Optional Columns:
- **country_code**: 2-letter country code (usually null for global services)
- **country_id**: Database ID of country
- **service_tier**: Standard, Premium, Express (default: Standard)
- **pricing_model**: fixed, hourly, percentage, tiered, custom
- **currency**: SAR, USD, EUR, etc.
- **exchange_rate**: Rate to SAR (default: 1.00)
- **minimum_amount**: Minimum charge
- **maximum_amount**: Maximum charge
- **hourly_rate**: Rate per hour (for hourly model)
- **estimated_hours**: Hours estimate (for hourly model)
- **percentage_rate**: Percentage value (for percentage model)
- **effective_from**: Start date
- **effective_to**: End date
- **status**: draft, active, archived, superseded
- **description**: Service description
- **terms_and_conditions**: T&C text
- **requires_client_approval**: yes/no, true/false, 1/0
- **is_negotiable**: yes/no, true/false, 1/0
- **approved_at**: Approval timestamp

### Step 4: Upload and Import
1. Select your prepared Excel file
2. Click **"Import Attorney Fees"**
3. Review results

---

## 📤 How to Export Fees

### Export with Current Filters
1. Go to official or attorney fees list
2. Apply any filters you want (fee type, country, status, etc.)
3. Click the **"Export"** button (blue button)
4. Excel file will download automatically

### Export Filename Format
- Official Fees: `official_fees_YYYY-MM-DD.xlsx`
- Attorney Fees: `attorney_fees_YYYY-MM-DD.xlsx`

### What's Included in Export
The export includes ALL details:
- All database fields
- Related data (fee type name, category, country name)
- Calculated fields (amount in SAR)
- Timestamps (created, updated, approved)
- User information (approver name)

---

## ✅ Import Features in Detail

### 1. **Validation**
- Required fields are checked
- Data types are validated
- Foreign keys are verified (fee types, countries)
- Custom business rules applied

### 2. **Error Handling**
- Invalid rows are skipped (not entire file)
- Detailed error messages for each failed row
- Errors displayed on the import results page
- Import continues even with errors

### 3. **Batch Processing**
- Large files processed in chunks (100 rows at a time)
- Prevents memory issues
- Faster processing

### 4. **Audit Trail**
- All imports are logged
- File name recorded
- Number of records imported
- User who performed import
- Timestamp

---

## 🎯 Best Practices

### 1. **Always Download the Template**
- Shows exact format required
- Includes sample data
- Has helpful notes

### 2. **Test with Small Files First**
- Import 5-10 records initially
- Verify everything works correctly
- Then import larger datasets

### 3. **Keep Original Files**
- Save your original Excel files
- Helps if you need to re-import
- Useful for troubleshooting

### 4. **Review Fee Type Codes**
- Ensure fee type codes exist in database
- Check before importing
- Create fee types first if needed

### 5. **Check Country Codes**
- Use standard ISO country codes
- Or use country database IDs
- Leave blank if not country-specific

### 6. **Date Format**
- Use YYYY-MM-DD format
- Excel dates are automatically converted
- Be consistent with date formats

### 7. **Status Management**
- Import as 'draft' first
- Review and approve manually
- Or import as 'active' with approval date

---

## ⚠️ Common Issues and Solutions

### Issue 1: "Fee type code not found"
**Solution**: The fee type code doesn't exist in your database. Create the fee type first, or use an existing code from the fee types list.

### Issue 2: "Country code not found"
**Solution**: The country code is invalid. Use standard 2-letter codes (SA, US, GB) or leave blank.

### Issue 3: "Invalid date format"
**Solution**: Use YYYY-MM-DD format. Excel may auto-format dates - check the actual cell value.

### Issue 4: "File too large"
**Solution**: Maximum file size is 10MB. Split large files into smaller chunks.

### Issue 5: "No data imported"
**Solution**: Check if your file has a header row. The first row must contain column names matching the template.

---

## 📊 Example Import Data

### Example 1: Official Fee (Saudi Arabia Trademark Filing)
```
fee_type_code:    TM-FILING
country_code:     SA
country_id:       192
official_body:    SAIP
base_amount:      1000.00
currency:         SAR
exchange_rate:    1.00
effective_from:   2025-01-01
status:           active
reference_number: SAIP-TM-2025-001
```

### Example 2: Attorney Fee (Fixed Pricing)
```
fee_type_code:     TM-SEARCH
service_tier:      Premium
pricing_model:     fixed
base_amount:       3500.00
currency:          SAR
description:       Comprehensive trademark search with opinion
is_negotiable:     yes
status:            active
```

### Example 3: Attorney Fee (Hourly Pricing)
```
fee_type_code:     LS-CONSULT
service_tier:      Premium
pricing_model:     hourly
base_amount:       800.00
hourly_rate:       800.00
estimated_hours:   1
currency:          SAR
description:       Senior attorney legal consultation
```

### Example 4: Attorney Fee (Percentage Pricing)
```
fee_type_code:     TS-DOCUMENT
service_tier:      Standard
pricing_model:     percentage
base_amount:       0.25
percentage_rate:   0.25
minimum_amount:    200.00
maximum_amount:    10000.00
currency:          SAR
description:       Document translation per word
```

---

## 🔒 Security & Permissions

- Import/export requires authentication
- User must be logged in
- Consider adding specific permissions like:
  - `feemanagement-official-import`
  - `feemanagement-official-export`
  - `feemanagement-attorney-import`
  - `feemanagement-attorney-export`

---

## 🧪 Testing the Import

### Test Checklist:
- [ ] Download template
- [ ] Add 2-3 test rows
- [ ] Try importing
- [ ] Verify fees were created
- [ ] Test with invalid data
- [ ] Check error messages
- [ ] Test with large file (100+ rows)
- [ ] Verify audit trail
- [ ] Test export functionality

---

## 📈 Performance

- **Batch Size**: 100 rows per batch
- **Chunk Size**: 100 rows per chunk
- **Max File Size**: 10MB
- **Recommended Rows**: Up to 1,000 rows per file
- **Processing Time**: ~100 rows per second

---

## 🔄 Import Process Flow

```
1. User selects Excel file
   ↓
2. File uploaded to server
   ↓
3. Laravel Excel reads file
   ↓
4. Validation runs on each row
   ↓
5. Valid rows imported to database
   ↓
6. Invalid rows collected for error report
   ↓
7. Audit trail created
   ↓
8. Results displayed to user
```

---

## 💡 Advanced Tips

### 1. **Pre-validate Your Data**
Create a checklist Excel sheet to verify:
- All fee type codes exist
- All country codes are valid
- Dates are in correct format
- Amounts are positive numbers

### 2. **Use Excel Formulas**
- Calculate exchange rates automatically
- Validate data before importing
- Use conditional formatting

### 3. **Import in Stages**
- Import categories and fee types first
- Then import official fees
- Finally import attorney fees

### 4. **Backup Before Import**
Always backup your database before large imports:
```bash
php artisan backup:run
```

### 5. **Review After Import**
- Check the fees list
- Verify amounts and currencies
- Test approval workflow
- Ensure all relationships are correct

---

## 📞 Support

If you encounter issues:
1. Check the error messages carefully
2. Verify your Excel file format
3. Review this guide
4. Check Laravel logs: `storage/logs/laravel.log`
5. Contact development team

---

## 🎉 Summary

The Excel import/export feature provides a powerful way to manage fees in bulk. Key benefits:

✅ **Save Time** - Import hundreds of fees at once  
✅ **Reduce Errors** - Template ensures correct format  
✅ **Easy Updates** - Export, modify, re-import  
✅ **Data Migration** - Move fees between systems  
✅ **Bulk Management** - Update multiple fees easily  
✅ **Reporting** - Export for analysis

---

**Version**: 1.0.0  
**Last Updated**: October 13, 2025  
**Status**: Production Ready ✅

