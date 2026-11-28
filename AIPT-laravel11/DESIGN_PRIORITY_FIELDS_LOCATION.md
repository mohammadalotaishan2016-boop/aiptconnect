# Priority No and Priority Filing Date - Location Guide

## Database Location

**Table:** `pt_country_details_tkts`

**Columns:**
- `priority_no` (VARCHAR) - Stores the Priority Number
- `priority_date` (DATE) - Stores the Priority Filing Date

**Relationship:**
- Linked to design via `table_id` (references `pt_design_tkts.id`)
- `table_type` = `'pt_design_tkts'`
- One design can have multiple country details (one per country)
- Priority information is country-specific

## Where to Edit Priority Fields

### 1. **Country Details Edit Page**
**Route:** `/patents/design/country-details/{country_id}/edit`

**View File:** `Modules/Patent/Resources/views/design/countryDeails.blade.php`

**Fields Location (Lines 77-88):**
```blade
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label>Register No</label>
        <input type="text" name="Periority_no" class="form-control"
            value="{{ $countryDetails->priority_no }}">
    </div>
    <div class="col-md-6">
        <label>Register Date</label>
        <input type="date" name="Periority_date" class="form-control"
            value="{{ $countryDetails->priority_date }}">
    </div>
</div>
```

**Controller Method:** `DesignController@updateCountryDetails()`

**Update Logic (Lines 512-513):**
```php
'priority_no'     => $request->Periority_no,
'priority_date'   => $request->Periority_date,
```

## How Priority Data is Retrieved

### In Reports and Index Views

**DesignReportController.php** (Lines 100-115):
```php
// Gets the earliest priority record for a design
$countryDetail = DB::table('pt_country_details_tkts')
    ->where('table_id', $row->id)
    ->where('table_type', 'pt_design_tkts')
    ->whereNotNull('priority_no')
    ->orderBy('priority_date', 'asc')
    ->first();
```

**Design Index View** (Lines 102-108):
```php
$priorityDetail = DB::table('pt_country_details_tkts')
    ->where('table_id', $item->id)
    ->where('table_type', 'pt_design_tkts')
    ->whereNotNull('priority_no')
    ->orderBy('priority_date', 'asc')
    ->first();
```

## Important Notes

1. **Multiple Countries:** A design can have multiple countries, each with its own priority information
2. **Earliest Priority:** The system retrieves the earliest priority date when displaying in reports
3. **Country-Specific:** Priority information is stored per country detail, not at the design level
4. **Access Path:** 
   - Go to Design Edit page
   - Click on a Country card
   - Edit the "Register No" and "Register Date" fields (these are the priority fields)

## Database Schema

```sql
CREATE TABLE `pt_country_details_tkts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `table_id` bigint(20) unsigned NOT NULL,
  `table_type` varchar(255) NOT NULL,
  `priority_no` varchar(255) DEFAULT NULL,
  `priority_date` date DEFAULT NULL,
  ...
  PRIMARY KEY (`id`)
);
```


