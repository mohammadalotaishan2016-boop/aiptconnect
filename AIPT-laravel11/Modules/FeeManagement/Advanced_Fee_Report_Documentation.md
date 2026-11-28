# 📊 Advanced Fee Report — Fee Management Module

## 📘 Overview
The **Advanced Fee Report** provides a summarized view of all service fees across countries in the **Fee Management** module.  
It displays both **Official** and **Attorney** fees side-by-side, grouped by country and service type.

---

## 📂 File Structure
| Type | Path |
|------|------|
| **View** | `Modules/FeeManagement/Resources/views/advanced_report.blade.php` |
| **Controller** | `Modules/FeeManagement/Http/Controllers/FeeReportController.php` |
| **Route** | `Route::get('advanced-search', [FeeReportController::class, 'advancedSearch'])->name('feemanagement.advanced-Search');` |

---

## ⚙️ Features

### 1. Dynamic Fee Grouping
Records with the same **country** and **service type** are merged into a single row.  
Columns show both **Official** and **Attorney** fees separately.

### 2. Currency Display
The total column shows:
```
total_amount + currency_code
```

### 3. Permission Control
Only users with one of these permissions can access:
```php
@canany(['feemanagement-official-list','feemanagement-attorney-list'])
```

### 4. Export Options
Supports export as **PDF** or **Excel** for reporting.

---

## 🧩 Blade Table Layout

| Column | Description |
|--------|--------------|
| **Country** | From `pt_countries.name` |
| **Service Type** | From `pt_service_types.service_name` |
| **Official Fee** | Value of `official_amount` |
| **Attorney Fee** | Value of `attorney_amount` |
| **Total + Currency** | Sum of both + `currency` code |

### Example:

| Country | Service Type | Official Fee | Attorney Fee | Total (Currency) |
|----------|--------------|---------------|---------------|------------------|
| Egypt | Filing | 1500 | 800 | 2300 EGP |
| UAE | Renewal | 2500 | 1200 | 3700 AED |

---

## 🧾 PDF Export

Uses `barryvdh/laravel-dompdf` package:

```php
use PDF;

$pdf = PDF::loadView('feemanagement::advanced_report_pdf', compact('data'));
return $pdf->download('Advanced_Fee_Report.pdf');
```

---

## 🧠 Controller Logic Example

```php
$fees = DB::table('fees')
    ->join('pt_countries', 'fees.country_id', '=', 'pt_countries.id')
    ->join('pt_service_types', 'fees.service_type_id', '=', 'pt_service_types.id')
    ->select(
        'pt_countries.name as country',
        'pt_service_types.service_name',
        DB::raw('SUM(CASE WHEN fees.type = "official" THEN fees.amount ELSE 0 END) as official_amount'),
        DB::raw('SUM(CASE WHEN fees.type = "attorney" THEN fees.amount ELSE 0 END) as attorney_amount'),
        'fees.currency'
    )
    ->groupBy('pt_countries.name', 'pt_service_types.service_name', 'fees.currency')
    ->get();
```

---

## 🧪 Test Cases

| **ID** | **Description** | **Input** | **Expected Output** | **Status** |
|---------|----------------|-----------|---------------------|-------------|
| TC001 | Show report with merged fees | Country = Egypt, Service = Filing | Both fees appear in one row | ✅ |
| TC002 | User without permission | Role = "Viewer" | Access Denied | ✅ |
| TC003 | Export PDF | Click "Export PDF" | PDF downloads successfully | ✅ |
| TC004 | Null Country Fees | country_id = NULL | Shown as "Unspecified" | ✅ |
| TC005 | Currency Calculation | official = 1000, attorney = 500 | Total = 1500 (EGP) | ✅ |

---

## 🛡️ Permissions Seeder Example

```php
namespace Modules\FeeManagement\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class FeeManagementPermissionsSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            'feemanagement-official-list',
            'feemanagement-attorney-list',
            'feemanagement-report-export',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
    }
}
```

---

## 🧰 Usage in Blade

```blade
@canany(['feemanagement-official-list','feemanagement-attorney-list'])
<a class="nav-link d-flex align-items-center gap-2" href="{{ route('feemanagement.advanced-Search') }}">
    <i class="bi bi-graph-up-arrow fs-5 text-primary"></i>
    <span>Generate Reports</span>
</a>
@endcanany
```

---

## 🧾 Example Output

| Country | Service | Official Fee | Attorney Fee | Total + Currency |
|----------|----------|---------------|---------------|------------------|
| Egypt | Filing | 1500 | 800 | 2300 EGP |
| KSA | Renewal | 2000 | 950 | 2950 SAR |

---

## 🧑‍💻 Contributors
- **Module Owner:** Ahmed Hani  
- **Maintainer:** AIPT Development Team  
- **Framework:** Laravel 10.x  

---

## 📅 Version
**Version:** 1.0  
**Last Updated:** October 2025  
**Module:** `FeeManagement`
