# Fee Management Reporting System

## 📊 Overview

The Fee Management Reporting System provides comprehensive reporting capabilities for analyzing official and attorney fees across countries, categories, and fee types. The system includes advanced filtering, statistics, and multiple export formats (Excel and PDF).

---

## 🎯 Features

### **1. Three Types of Reports**

#### **Official Fees Report**
- Government and official body fees
- Country-specific filtering
- Fee category and type filtering
- Status-based filtering (Active, Superseded, Expired)
- Currency filtering
- Date range filtering

#### **Attorney Fees Report**
- Legal service fees
- Service tier filtering (Standard, Premium, Enterprise)
- Pricing model filtering (Fixed, Hourly, Contingency)
- Country and category filtering
- Status-based filtering

#### **Combined Fees Report**
- Side-by-side comparison of official and attorney fees
- Grouped by country view
- Grouped by category view
- Comprehensive statistics for both fee types

### **2. Export Capabilities**

- **Excel Export**: Formatted XLSX files with styled headers
- **PDF Export**: Professional PDF reports with statistics
- **Real-time Filtering**: All filters apply to exports

### **3. Advanced Statistics**

- Total fees count
- Country distribution
- Fee type distribution
- Currency breakdown with amounts (total, average, min, max)
- Status distribution
- Service tier distribution (attorney fees)
- Pricing model distribution (attorney fees)

---

## 🚀 Usage

### **Accessing Reports**

1. Navigate to Fee Management Dashboard
2. Click on "Reports" in the navigation menu
3. Select the desired report type:
   - Official Fees Report
   - Attorney Fees Report
   - Combined Fees Report

### **Applying Filters**

All reports support multiple filters:

**Common Filters:**
- Fee Category
- Fee Type
- Country
- Status
- Currency
- Date Range (Effective From/To)
- Results Per Page

**Attorney Fees Specific:**
- Service Tier
- Pricing Model

**How to Use Filters:**
1. Select desired filter values
2. Click "Apply Filters" button
3. Results will update based on selections
4. Click "Reset" to clear all filters

### **Exporting Reports**

**Excel Export:**
1. Apply desired filters
2. Click "Export Excel" button
3. File downloads automatically
4. File naming: `{report_type}_report_YYYY-MM-DD_HHMMSS.xlsx`

**PDF Export:**
1. Apply desired filters
2. Click "Export PDF" button
3. File downloads automatically
4. File naming: `{report_type}_report_YYYY-MM-DD_HHMMSS.pdf`

---

## 🛣️ Routes

### **Report Routes**

```php
// Reports Index
GET /fee-management/reports

// Official Fees Report
GET /fee-management/reports/official-fees
GET /fee-management/reports/official-fees/export

// Attorney Fees Report
GET /fee-management/reports/attorney-fees
GET /fee-management/reports/attorney-fees/export

// Combined Report
GET /fee-management/reports/combined
GET /fee-management/reports/combined/export
```

### **Route Names**

```php
feemanagement.reports.index
feemanagement.reports.official-fees
feemanagement.reports.official-fees.export
feemanagement.reports.attorney-fees
feemanagement.reports.attorney-fees.export
feemanagement.reports.combined
feemanagement.reports.combined.export
```

---

## 📁 File Structure

```
Modules/FeeManagement/
├── Http/Controllers/
│   └── FeeReportController.php          # Main reporting controller
├── Exports/
│   └── FeeReportExport.php              # Excel export handler
├── Resources/views/reports/
│   ├── index.blade.php                  # Reports landing page
│   ├── official-fees.blade.php          # Official fees report view
│   ├── attorney-fees.blade.php          # Attorney fees report view
│   └── combined.blade.php               # Combined report view
└── Routes/
    └── web.php                          # Report routes
```

---

## 🎨 Report Views

### **1. Reports Index Page**

**Location**: `/fee-management/reports`

**Features:**
- Overview cards for each report type
- Quick access buttons
- Feature highlights
- Available filters preview
- Export format information

### **2. Official Fees Report**

**Location**: `/fee-management/reports/official-fees`

**Displays:**
- Statistics cards (Total Fees, Countries, Fee Types, Currencies)
- Comprehensive filter panel
- Paginated results table
- Export buttons (Excel, PDF)

**Table Columns:**
- ID
- Category
- Fee Type
- Country
- Official Body
- Amount
- Currency
- USD Equivalent
- Effective From
- Status

### **3. Attorney Fees Report**

**Location**: `/fee-management/reports/attorney-fees`

**Displays:**
- Statistics cards (Total Fees, Fee Types, Service Tiers, Pricing Models)
- Filter panel with attorney-specific filters
- Paginated results table
- Export functionality

**Table Columns:**
- ID
- Category
- Fee Type
- Country
- Service Tier
- Pricing Model
- Amount
- Currency
- USD Equivalent
- Status

### **4. Combined Report**

**Location**: `/fee-management/reports/combined`

**Displays:**
- Comparative statistics (Official vs Attorney)
- Combined filter panel
- Fees grouped by country
- Fees grouped by category
- Side-by-side comparison tables

---

## 💻 Controller Methods

### **FeeReportController**

```php
// Display reports index
public function index()

// Generate official fees report
public function officialFeesReport(Request $request)

// Generate attorney fees report
public function attorneyFeesReport(Request $request)

// Generate combined report
public function combinedReport(Request $request)

// Export official fees
public function exportOfficialFees(Request $request)

// Export attorney fees
public function exportAttorneyFees(Request $request)

// Export combined report
public function exportCombined(Request $request)
```

### **Helper Methods**

```php
// Apply common filters
private function applyCommonFilters($query, Request $request)

// Calculate official fee statistics
private function calculateOfficialFeeStatistics($query)

// Calculate attorney fee statistics
private function calculateAttorneyFeeStatistics($query)

// Group fees by country
private function groupFeesByCountry($officialFees, $attorneyFees)

// Group fees by category
private function groupFeesByCategory($officialFees, $attorneyFees)
```

---

## 📊 Statistics Breakdown

### **Official Fees Statistics**

```php
[
    'total_fees' => int,
    'total_countries' => int,
    'total_fee_types' => int,
    'by_currency' => [
        'USD' => [
            'count' => int,
            'total_amount' => decimal,
            'avg_amount' => decimal,
            'min_amount' => decimal,
            'max_amount' => decimal,
        ],
        // ... other currencies
    ],
    'by_status' => [
        'active' => int,
        'superseded' => int,
        'expired' => int,
    ],
    'by_country' => [
        'Country Name' => int,
        // ... other countries
    ],
]
```

### **Attorney Fees Statistics**

```php
[
    'total_fees' => int,
    'total_countries' => int,
    'total_fee_types' => int,
    'by_currency' => [...],
    'by_status' => [...],
    'by_service_tier' => [
        'Standard' => int,
        'Premium' => int,
        'Enterprise' => int,
    ],
    'by_pricing_model' => [
        'fixed' => int,
        'hourly' => int,
        'contingency' => int,
    ],
]
```

---

## 📤 Excel Export Format

### **Column Structure**

**Official Fees Export:**
1. ID
2. Fee Classification (Official)
3. Fee Category
4. Fee Type
5. Country
6. Jurisdiction
7. Official Body
8. Base Amount
9. Currency
10. Amount (USD)
11. Effective From
12. Effective To
13. Status
14. Reference Number
15. Source URL
16. Approved By
17. Approved Date

**Attorney Fees Export:**
1. ID
2. Fee Category
3. Fee Type
4. Country
5. Service Tier
6. Pricing Model
7. Base Amount
8. Currency
9. Amount (USD)
10. Hourly Rate
11. Min Hours
12. Max Hours
13. Effective From
14. Effective To
15. Status
16. Description
17. Is Negotiable
18. Approved By
19. Approved Date

### **Excel Features**

- **Styled Headers**: Blue background with white text
- **Auto-sized Columns**: Automatically adjust to content width
- **Formatted Numbers**: Currency amounts with 2 decimal places
- **Date Formatting**: Consistent date format (YYYY-MM-DD)
- **Multiple Sheets**: Combined export has separate sheets

---

## 🔍 Filter Examples

### **Example 1: Saudi Arabia Trademark Fees**

```
Category: Trademark Services
Country: Saudi Arabia
Status: Active
```

### **Example 2: USPTO Official Fees**

```
Country: United States
Fee Type: USPTO Filing Fee
Currency: USD
Status: Active
```

### **Example 3: Premium Attorney Services**

```
Service Tier: Premium
Pricing Model: Fixed
Status: Active
```

### **Example 4: Combined Report by Category**

```
Category: Patent Services
Status: Active
```

---

## 📈 Statistics Use Cases

### **1. Fee Analysis by Country**
- Compare official vs attorney fees by country
- Identify most expensive jurisdictions
- Currency distribution analysis

### **2. Service Tier Analysis**
- Analyze pricing across service tiers
- Standard vs Premium vs Enterprise comparison
- Identify negotiable vs fixed fees

### **3. Category Analysis**
- Total fees per category (Trademark, Patent, Copyright)
- Official vs Attorney fee distribution
- Active vs Superseded fees

### **4. Currency Analysis**
- Total amounts by currency
- Average fee amounts
- Min/Max fee ranges
- USD conversion totals

---

## 🎯 Best Practices

### **For Users**

1. **Start with Broad Filters**: Begin with category or country, then narrow down
2. **Use Date Ranges**: Filter by effective dates for historical analysis
3. **Export with Filters**: Apply all filters before exporting
4. **Check Statistics**: Review statistics cards for quick insights
5. **Use Combined Report**: For comprehensive country/category analysis

### **For Administrators**

1. **Keep Data Updated**: Regularly update fee amounts and exchange rates
2. **Maintain Status**: Mark superseded fees appropriately
3. **Add Reference Numbers**: Include official reference numbers for tracking
4. **Document Sources**: Add source URLs for official fees
5. **Categorize Properly**: Ensure fees are in correct categories

---

## 🔧 Customization

### **Adding New Filters**

1. Add filter to controller method
2. Update view with new filter field
3. Apply filter logic in query
4. Update export to include filter

### **Modifying Statistics**

1. Update calculation methods in controller
2. Modify statistics array structure
3. Update view to display new statistics

### **Changing Export Format**

1. Modify `FeeReportExport` class
2. Update `headings()` method for columns
3. Update `map()` method for data
4. Update `styles()` for formatting

---

## 📝 Examples

### **Controller Usage**

```php
// In your controller or service
use Modules\FeeManagement\Http\Controllers\FeeReportController;

$reportController = new FeeReportController();

// Get official fees report
$request = request();
$report = $reportController->officialFeesReport($request);

// Export attorney fees
$export = $reportController->exportAttorneyFees($request);
```

### **Route Usage**

```php
// In Blade templates
<a href="{{ route('feemanagement.reports.official-fees') }}">
    Official Fees Report
</a>

<a href="{{ route('feemanagement.reports.attorney-fees', ['category_id' => 1]) }}">
    Trademark Attorney Fees
</a>
```

### **Filter Links**

```php
// Trademark services in Saudi Arabia
{{ route('feemanagement.reports.official-fees', [
    'category_id' => 1,
    'country_id' => 192,
    'status' => 'active'
]) }}

// Premium attorney services
{{ route('feemanagement.reports.attorney-fees', [
    'service_tier' => 'Premium',
    'pricing_model' => 'fixed'
]) }}
```

---

## ✅ Testing

### **Manual Testing Checklist**

- [ ] Access reports index page
- [ ] Apply filters on official fees report
- [ ] Export official fees to Excel
- [ ] Export official fees to PDF
- [ ] Apply filters on attorney fees report
- [ ] Export attorney fees to Excel
- [ ] Export attorney fees to PDF
- [ ] View combined report
- [ ] Test country grouping in combined report
- [ ] Test category grouping in combined report
- [ ] Export combined report
- [ ] Test pagination
- [ ] Test filter reset functionality
- [ ] Verify statistics accuracy
- [ ] Test with different date ranges
- [ ] Test with multiple currencies

---

## 🚨 Troubleshooting

### **Issue: Report shows no data**
**Solution**: Check filters - they might be too restrictive

### **Issue: Export fails**
**Solution**: Ensure Maatwebsite/Excel and DomPDF are installed

### **Issue: Statistics incorrect**
**Solution**: Clear cache and refresh the page

### **Issue: Pagination not working**
**Solution**: Check that filters are being appended to pagination links

---

## 🎉 Summary

The Fee Management Reporting System provides:

✅ **Three comprehensive report types**
✅ **Advanced filtering capabilities**
✅ **Real-time statistics**
✅ **Excel and PDF export**
✅ **Country and category grouping**
✅ **Currency analysis**
✅ **User-friendly interface**
✅ **Responsive design**

**Access the reports at**: `/fee-management/reports`

---

**Version**: 1.0.0  
**Last Updated**: October 2025  
**Module**: FeeManagement  
**Author**: AIPT Development Team

