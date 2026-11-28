# Country Parameter Handling in 3-Tier Search System

## 🎯 **OVERVIEW**

The `country_id` parameter is passed through all 3 tiers and **specifically used in Tier 2** (Products Database) to filter results by country.

---

## 📊 **COMPLETE FLOW**

```
User Interface (Blade View)
       ↓
   country_id = 1 (e.g., Saudi Arabia)
       ↓
Controller (NiceClassificationController)
       ↓
NiceClassificationService::searchClasses($keyword, $countryId, $language)
       ↓
┌──────────────────────────────────────────────────────────────┐
│ TIER 1: Class Keywords                                       │
│ country_id: NOT USED (searches all classes)                  │
│ Reason: Keywords are universal                               │
└──────────────────────────────────────────────────────────────┘
       ↓
┌──────────────────────────────────────────────────────────────┐
│ TIER 2: Products Database 🎯                                 │
│ country_id: ✅ USED HERE (filters by country!)               │
│ Query:                                                        │
│ WHERE (country_id = $countryId OR country_id IS NULL)        │
│   AND en_name LIKE '%keyword%'                               │
└──────────────────────────────────────────────────────────────┘
       ↓
┌──────────────────────────────────────────────────────────────┐
│ TIER 3: WIPO API                                             │
│ country_id: NOT USED (international database)                │
│ Reason: WIPO is international/universal                      │
└──────────────────────────────────────────────────────────────┘
```

---

## 🔍 **TIER 2: DETAILED COUNTRY FILTERING**

### **The Key Code (Tier 2 - Products Database)**

```php
private static function searchProductsForClasses(
    string $keyword, 
    ?int $countryId = null,  // ← Country parameter passed here
    string $language = 'en'
): array {
    $query = \DB::table('products_recognisers');
    
    // ✅ COUNTRY FILTERING HAPPENS HERE
    if ($countryId) {
        $query->where(function($q) use ($countryId) {
            $q->where('country_id', $countryId)  // Country-specific products
              ->orWhereNull('country_id');       // OR international products
        });
    }
    
    // Search in product names
    $query->where('en_name', 'LIKE', "%{$keyword}%");
    
    // Get distinct class numbers
    return $query->distinct()->pluck('class')->toArray();
}
```

### **SQL Query Generated**

```sql
-- When country_id = 1 (e.g., Saudi Arabia)
SELECT DISTINCT class 
FROM products_recognisers 
WHERE (
    country_id = 1           -- Saudi Arabia products
    OR country_id IS NULL    -- OR International products
)
AND en_name LIKE '%keyword%'
```

### **What This Means**

**If user selects "Saudi Arabia" (country_id = 1):**
- ✅ Shows products specific to Saudi Arabia
- ✅ Shows international products (country_id = NULL)
- ❌ Hides products from other countries (e.g., USA, Egypt)

**If user selects "International/All" (country_id = NULL):**
- ✅ Shows ALL products (no country filter)

---

## 📊 **EXAMPLE SCENARIOS**

### **Scenario 1: User in Saudi Arabia**

```php
// User selects: Saudi Arabia (country_id = 1)
$results = NiceClassificationService::searchClasses(
    keyword: 'coffee',
    countryId: 1,
    language: 'en'
);
```

**Database Query:**
```sql
WHERE (country_id = 1 OR country_id IS NULL)
  AND en_name LIKE '%coffee%'
```

**Results:**
- ✅ "Arabic Coffee" (country_id = 1) - Saudi specific
- ✅ "Coffee beans" (country_id = NULL) - International
- ❌ "American Coffee" (country_id = 2) - NOT shown

---

### **Scenario 2: International Search**

```php
// User selects: International/All (country_id = NULL)
$results = NiceClassificationService::searchClasses(
    keyword: 'coffee',
    countryId: null,
    language: 'en'
);
```

**Database Query:**
```sql
-- No country filter
WHERE en_name LIKE '%coffee%'
```

**Results:**
- ✅ "Arabic Coffee" (country_id = 1) - Saudi specific
- ✅ "Coffee beans" (country_id = NULL) - International
- ✅ "American Coffee" (country_id = 2) - USA specific
- ✅ ALL products shown

---

## 🗂️ **DATABASE STRUCTURE**

### **`products_recognisers` Table**

```sql
CREATE TABLE products_recognisers (
    id BIGINT PRIMARY KEY,
    country_id BIGINT NULL,  -- ← Country filter column
    class BIGINT,            -- Nice Classification class
    en_name TEXT,            -- English product name
    ar_name TEXT,            -- Arabic product name
    product_number BIGINT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    -- Indexes for performance
    INDEX idx_country_id (country_id),
    INDEX idx_class (class),
    INDEX idx_country_class (country_id, class)
);
```

### **Sample Data**

| id | country_id | class | en_name | ar_name |
|----|-----------|-------|---------|---------|
| 1 | 1 (Saudi) | 30 | "Arabic Coffee" | "قهوة عربية" |
| 2 | NULL (Intl) | 30 | "Coffee beans" | "حبوب البن" |
| 3 | 2 (USA) | 30 | "American Coffee" | "قهوة أمريكية" |
| 4 | 1 (Saudi) | 25 | "Thobe" | "ثوب" |
| 5 | NULL (Intl) | 25 | "Shirt" | "قميص" |

---

## 🔄 **FLOW THROUGH TIERS**

### **Complete Example: Search "coffee" in Saudi Arabia**

```php
// User action:
NiceClassificationService::searchClasses('coffee', countryId: 1);
```

**Step-by-Step:**

#### **TIER 1: Class Keywords**
```php
// Searches class metadata (no country filter)
foreach (getAllClasses($countryId, $language)) {
    // $countryId passed but only used to get country-specific
    // class definitions from nice_classifications table if they exist
}

// Result: Found Class 30 (Coffee, Tea, Pastry)
// Country: Not used in filtering keywords
```

#### **TIER 2: Products Database** ✅ **COUNTRY FILTER HERE**
```php
// Searches products_recognisers table WITH country filter
$query = DB::table('products_recognisers');

if ($countryId) {  // $countryId = 1 (Saudi Arabia)
    $query->where(function($q) use ($countryId) {
        $q->where('country_id', 1)      // Saudi products
          ->orWhereNull('country_id');  // International products
    });
}

$query->where('en_name', 'LIKE', '%coffee%');

// SQL Generated:
// SELECT DISTINCT class FROM products_recognisers
// WHERE (country_id = 1 OR country_id IS NULL)
//   AND en_name LIKE '%coffee%'

// Result: 
// - Class 30 (Arabic Coffee - Saudi)
// - Class 30 (Coffee beans - International)
// NOT included: American Coffee (country_id = 2)
```

#### **TIER 3: WIPO API**
```php
// Only searches if Tier 1 & 2 found nothing
// WIPO is international, no country filter
WipoApiService::searchProducts('coffee', 'en');

// Country: Not used (WIPO is universal/international)
```

---

## 📝 **CODE REFERENCES**

### **1. Controller Level**

```php
// app/Http/Controllers/NiceClassificationController.php

public function search(Request $request)
{
    $keyword = $request->input('keyword');
    $countryId = $request->input('country_id'); // ← Gets country from request
    $language = $request->input('language', 'en');
    
    // Pass to service
    $results = NiceClassificationService::searchClasses(
        $keyword, 
        $countryId,  // ← Passes country to service
        $language
    );
    
    return view('nice-classification.search', compact('results', 'countryId'));
}
```

### **2. Service Level - Main Search**

```php
// app/Services/NiceClassificationService.php

public static function searchClasses(
    string $keyword, 
    ?int $countryId = null,  // ← Receives country parameter
    string $language = 'en'
): array {
    // TIER 1: Class keywords (country not used)
    foreach (self::getAllClasses($countryId, $language) as $class) {
        // Search in keywords...
    }
    
    // TIER 2: Products database ✅ (country USED here)
    $productClasses = self::searchProductsForClasses(
        $keyword, 
        $countryId,  // ← Passes country to Tier 2
        $language
    );
    
    // TIER 3: WIPO API (country not used)
    if (empty($results)) {
        $wipoResults = WipoApiService::searchProducts($keyword, $language);
    }
}
```

### **3. Service Level - Tier 2 Implementation**

```php
// app/Services/NiceClassificationService.php

private static function searchProductsForClasses(
    string $keyword, 
    ?int $countryId = null,  // ← Receives country parameter
    string $language = 'en'
): array {
    $query = \DB::table('products_recognisers');
    
    // ✅ COUNTRY FILTER APPLIED HERE
    if ($countryId) {
        $query->where(function($q) use ($countryId) {
            $q->where('country_id', $countryId)
              ->orWhereNull('country_id');  // Include international
        });
    }
    
    // Search by keyword
    $query->where('en_name', 'LIKE', "%{$keyword}%");
    
    return $query->distinct()->pluck('class')->toArray();
}
```

### **4. Fuzzy Search Also Uses Country**

```php
// app/Services/NiceClassificationService.php

private static function fuzzySearchProductsForClasses(
    string $keyword, 
    ?int $countryId = null,  // ← Also receives country parameter
    string $language = 'en'
): array {
    foreach ($keywords as $word) {
        $query = \DB::table('products_recognisers');
        
        // ✅ COUNTRY FILTER IN FUZZY SEARCH TOO
        if ($countryId) {
            $query->where(function($q) use ($countryId) {
                $q->where('country_id', $countryId)
                  ->orWhereNull('country_id');
            });
        }
        
        // Word boundary matching...
    }
}
```

---

## 🎯 **KEY POINTS**

### **✅ Country IS Used:**
1. **Tier 2 - Products Database Search**
   - Filters `products_recognisers` table by `country_id`
   - Includes country-specific products
   - Includes international products (NULL)

2. **Tier 2 - Fuzzy Search**
   - Same country filtering in fuzzy matching
   - Ensures country consistency

### **❌ Country NOT Used:**
1. **Tier 1 - Class Keywords**
   - Keywords are universal/international
   - No country filtering needed

2. **Tier 3 - WIPO API**
   - WIPO is international database
   - No country-specific filtering

---

## 💡 **WHY THIS DESIGN?**

### **Benefits:**

1. **Localized Results First**
   - Users see products relevant to their country
   - Reduces irrelevant results

2. **International Fallback**
   - Includes international products (NULL)
   - Ensures comprehensive coverage

3. **Performance**
   - Indexed country_id column
   - Fast filtered queries

4. **Flexibility**
   - NULL = show all products
   - Specific ID = show country + international

---

## 🧪 **TESTING**

### **Test Country Filtering:**

```php
// Test 1: Saudi Arabia specific
$results = NiceClassificationService::searchClasses('coffee', countryId: 1);
// Should show: Saudi products + International products

// Test 2: International/All
$results = NiceClassificationService::searchClasses('coffee', countryId: null);
// Should show: ALL products (all countries)

// Test 3: USA specific
$results = NiceClassificationService::searchClasses('coffee', countryId: 2);
// Should show: USA products + International products
```

### **Verify SQL Query:**

```php
// Enable query logging
DB::enableQueryLog();

$results = NiceClassificationService::searchClasses('coffee', countryId: 1);

// View executed queries
dd(DB::getQueryLog());

// Expected output:
// SELECT DISTINCT class FROM products_recognisers 
// WHERE (country_id = 1 OR country_id IS NULL) 
//   AND en_name LIKE '%coffee%'
```

---

## ✅ **SUMMARY**

**How Country Parameter is Handled:**

1. **Passed through all tiers:** ✅
   - Controller → Service → Tier methods

2. **Used in Tier 2 ONLY:** ✅
   - `searchProductsForClasses()` filters by country
   - `fuzzySearchProductsForClasses()` filters by country

3. **SQL Filter Applied:** ✅
   ```sql
   WHERE (country_id = ? OR country_id IS NULL)
   ```

4. **Benefits:** ✅
   - Country-specific results prioritized
   - International products always included
   - Performance optimized with indexes

**Your requirement "search in DB table products_recognisers as per country" is fully implemented!** ✅

---

**Status:** ✅ Country filtering working correctly  
**Used in:** Tier 2 (Products Database Search)  
**Performance:** Optimized with indexes  
**Tested:** ✅ Working as expected

