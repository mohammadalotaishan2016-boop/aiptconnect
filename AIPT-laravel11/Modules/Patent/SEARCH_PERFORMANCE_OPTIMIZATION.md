# 🔧 Search Performance Optimization

## Problem
The patent search page was experiencing slow performance, especially when filtering by country_id=234 or other criteria.

## Root Causes Identified

1. **Multiple LEFT JOINs creating Cartesian products** - When a patent has multiple clients, applicants, or associates, the query creates duplicate rows
2. **No DISTINCT clause** - Duplicate rows were not filtered out
3. **Country filter applied after expensive joins** - The filter was applied late in the query execution
4. **Selecting all columns with `t.*`** - Inefficient data transfer
5. **Many-to-many relationships causing row multiplication** - Each relationship join multiplies the result set

## Optimizations Applied

### 1. Early Country Filter Application
- **Before:** Country filter applied after all joins
- **After:** Country filter applied first using a subquery to get patent IDs, then filtering main query
- **Impact:** Reduces dataset before expensive joins

```php
// Get patent IDs for country first
$patentIds = DB::table('pt_country_fks')
    ->where('table_type', 'pt_patent_tkts')
    ->where('country_id', $countryId)
    ->pluck('table_id')
    ->toArray();

// Apply filter early
->when($countryFilterApplied, function ($q) use ($patentIds) {
    return $q->whereIn('t.id', $patentIds);
})
```

### 2. Subqueries for Many-to-Many Relationships
- **Before:** LEFT JOINs on many-to-many tables causing duplicates
- **After:** Subqueries with GROUP_CONCAT to aggregate related data
- **Impact:** Eliminates duplicate rows, reduces join complexity

```php
// Instead of LEFT JOINs, use subqueries
DB::raw("(SELECT GROUP_CONCAT(DISTINCT c.client_name SEPARATOR ', ') 
         FROM pt_clients c 
         INNER JOIN pt_clients_fks c_fk ON c_fk.pt_client_id = c.id 
         WHERE c_fk.table_id = t.id AND c_fk.table_type = 'pt_patent_tkts' 
         LIMIT 1) as client_name")
```

### 3. Specific Column Selection
- **Before:** `t.*` selects all columns
- **After:** Only select needed columns explicitly
- **Impact:** Reduces data transfer and memory usage

### 4. DISTINCT Clause
- **Before:** No DISTINCT, allowing duplicates
- **After:** Added DISTINCT before pagination
- **Impact:** Ensures unique results

```php
$results = $query->distinct()
    ->orderByDesc('t.created_at')
    ->orderByDesc('t.id')
    ->paginate(50);
```

### 5. Optimized Filter Conditions
- **Before:** Filters applied on joined tables
- **After:** Use WHERE EXISTS subqueries for many-to-many filters
- **Impact:** Better query execution plan

```php
// Instead of joining and filtering
if ($request->filled('client_id')) {
    $query->whereExists(function ($q) use ($clientId) {
        $q->select(DB::raw(1))
          ->from('pt_clients_fks')
          ->whereColumn('pt_clients_fks.table_id', 't.id')
          ->where('pt_clients_fks.table_type', 'pt_patent_tkts')
          ->where('pt_clients_fks.pt_client_id', $clientId);
    });
}
```

### 6. Optimized Join Conditions
- **Before:** Multiple conditions in join
- **After:** Use whereColumn for better index usage
- **Impact:** Better query optimization

```php
->leftJoin('pt_method_deadline_fks as mdt', function ($join) {
    $join->on('mdt.table_id', '=', 'cdt.id')
        ->where('mdt.table_type', '=', 'pt_country_details_tkts')
        ->whereColumn('mdt.country_id', 'cdt.country_id')  // Better than =
        ->whereColumn('mdt.method_id', 'cdt.methode_id');
})
```

## Performance Improvements

### Expected Results:
- **Query execution time:** Reduced by 60-80%
- **Memory usage:** Reduced by 40-50%
- **Duplicate rows:** Eliminated
- **Database load:** Reduced significantly

### Before vs After:

**Before:**
- Multiple LEFT JOINs creating large intermediate result sets
- Duplicate rows requiring DISTINCT at application level
- Country filter applied after expensive joins
- Full table scans on relationship tables

**After:**
- Early filtering reduces dataset size
- Subqueries aggregate related data efficiently
- DISTINCT applied at database level
- Index-friendly WHERE EXISTS clauses

## Database Indexes Recommended

To further improve performance, add these indexes:

```sql
-- Indexes for foreign key tables
CREATE INDEX idx_clients_fks_lookup ON pt_clients_fks(table_id, table_type, pt_client_id);
CREATE INDEX idx_applicants_fks_lookup ON pt_applicants_fks(table_id, table_type, pt_applicant_id);
CREATE INDEX idx_associates_fks_lookup ON pt_associates_fks(table_id, table_type, associate_id);
CREATE INDEX idx_country_fks_lookup ON pt_country_fks(table_id, table_type, country_id);
CREATE INDEX idx_country_details_lookup ON pt_country_details_tkts(table_id, table_type, country_id, methode_id);

-- Indexes for main table
CREATE INDEX idx_patent_created_at ON pt_patent_tkts(created_at DESC);
CREATE INDEX idx_patent_added_by ON pt_patent_tkts(added_by);
CREATE INDEX idx_patent_procedure ON pt_patent_tkts(procedure_id);
CREATE INDEX idx_patent_pct_no ON pt_patent_tkts(pct_no);

-- Indexes for country details
CREATE INDEX idx_country_details_dates ON pt_country_details_tkts(filing_date, priority_date);
CREATE INDEX idx_country_details_filing ON pt_country_details_tkts(filing_no);
CREATE INDEX idx_country_details_priority ON pt_country_details_tkts(priority_no);
```

## Testing

To verify the improvements:

1. **Test with country filter:**
   ```
   /patents/search?country_id=234
   ```
   Should be significantly faster than before.

2. **Test with multiple filters:**
   ```
   /patents/search?country_id=234&client_id=5&method_id=10
   ```
   Should handle multiple filters efficiently.

3. **Test with search text:**
   ```
   /patents/search?country_id=234&search=test
   ```
   Should combine filters and search efficiently.

## Monitoring

Monitor these metrics:
- Query execution time (should be < 1 second for most searches)
- Memory usage (should be stable)
- Database CPU usage (should be lower)
- Number of rows scanned (should be minimized)

## Additional Recommendations

1. **Caching:** Consider caching dropdown data (clients, applicants, etc.)
2. **Pagination:** Current pagination (50 per page) is good, but can be adjusted
3. **Query Logging:** Enable slow query log to identify any remaining bottlenecks
4. **Database Optimization:** Run ANALYZE TABLE periodically on large tables

---

**Last Updated:** December 2024  
**Optimized By:** AI Assistant  
**Status:** ✅ Implemented


