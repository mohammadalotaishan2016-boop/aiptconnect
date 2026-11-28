# Database Table Analysis: `products_recognisers`

## 📋 Table Overview

The `products_recognisers` table is a **central database table** in the AIPT Trademark Management System that stores product classifications and names for trademark similarity search functionality. It acts as a reference database for the Product Similarity Recogniser module.

---

## 🗂️ Table Schema

### Column Structure

| Column | Data Type | Nullable | Indexed | Description |
|--------|-----------|----------|---------|-------------|
| **id** | BIGINT (PK) | NO | ✅ Primary | Auto-incrementing unique identifier |
| **country_id** | BIGINT (FK) | YES | ✅ Foreign Key | References `countries.id` table |
| **class** | BIGINT | NO | ✅ Index | Trademark class (Nice Classification: 1-45) |
| **en_name** | TEXT | NO | ✅ FULLTEXT | English product name/description |
| **ar_name** | TEXT | NO | ✅ FULLTEXT | Arabic product name/description |
| **product_number** | VARCHAR | YES | ✅ Index | Official product classification number |
| **product_number_local** | VARCHAR | YES | NO | Local/country-specific product number |
| **created_at** | TIMESTAMP | YES | NO | Record creation timestamp |
| **updated_at** | TIMESTAMP | YES | NO | Record last update timestamp |

### Relationships

```
products_recognisers
├── belongsTo → countries (country_id)
└── Foreign Key: country_id REFERENCES countries(id) ON UPDATE CASCADE
```

### Indexes

The table is heavily optimized for search performance with the following indexes:

```sql
-- Primary Key
PRIMARY KEY (id)

-- Foreign Key with Cascade
FOREIGN KEY (country_id) REFERENCES countries(id) ON UPDATE CASCADE
INDEX idx_country_id (country_id)

-- Performance Indexes
INDEX idx_products_recognisers_class (class)
INDEX idx_products_recognisers_product_number (product_number)
INDEX idx_products_recognisers_country_class (country_id, class)  -- Composite

-- FULLTEXT Indexes for Advanced Search
FULLTEXT INDEX ft_en_name (en_name)
FULLTEXT INDEX ft_ar_name (ar_name)
FULLTEXT INDEX ft_both_names (en_name, ar_name)
```

---

## 📊 Current Data Statistics

### Data Volume
- **Total Records**: 11,807 products
- **Countries Covered**: 1 (Country ID: 34)
- **Classes Covered**: Multiple Nice Classification classes (1-45)

### Sample Data

```json
{
  "id": 3,
  "country_id": 34,
  "class": 8,
  "en_name": "Abrading instruments [hand instruments]",
  "ar_name": "معدات كشط [معدات يدوية]",
  "product_number": "80002",
  "product_number_local": null,
  "created_at": "2025-02-13 00:00:00",
  "updated_at": null
}
```

---

## 🎯 Purpose & Business Logic

### Primary Functions

1. **Trademark Product Reference Database**
   - Stores official product classifications from Nice Classification system
   - Provides standardized product names in English and Arabic
   - Links products to specific countries for jurisdiction-specific searches

2. **Product Similarity Search**
   - Acts as the master dataset for finding similar trademark products
   - Enables multiple search strategies (exact, fuzzy, phonetic, semantic)
   - Helps trademark professionals identify potential conflicts

3. **Classification System**
   - Organizes products by Nice Classification classes (1-45)
   - Each class represents a category (e.g., Class 8 = Hand tools)
   - Facilitates class-specific product searches

---

## 🔧 Usage in the System

### Model: `ProductsRecogniser.php`

```php
class ProductsRecogniser extends Model
{
    protected $table = 'products_recognisers';
    
    protected $fillable = [
        'class', 'country_id', 'en_name', 
        'ar_name', 'product_number'
    ];
    
    // Relationships
    public function country() {
        return $this->belongsTo(Country::class);
    }
    
    // Query Scopes
    public function scopeOfClass($query, $class)
    public function scopeInCountry($query, $countryId)
}
```

### Primary Services Using This Table

#### 1. **ProductSimilarityService** (Main Service)

Located at: `app/Services/ProductSimilarityService.php`

**Search Strategies Implemented:**

```php
// Exact Match - FULLTEXT search
public function exactSearch($query, $searchTerm, $language)
// Uses: WHERE en_name LIKE '%term%' with word-boundary matching

// Fuzzy Match - Levenshtein distance
public function fuzzySearch($query, $searchTerm, $language)
// Uses: Character similarity calculation (50%+ threshold)

// Phonetic Search - Soundex/Arabic phonetic
public function phoneticSearch($query, $searchTerm, $language)
// Uses: Sound-alike matching algorithms

// Semantic Search - Synonym matching
public function semanticSearch($query, $searchTerm, $language)
// Uses: Synonym dictionary for meaning-based search
```

**Query Building:**
```php
$query = ProductsRecogniser::query()
    ->where('country_id', $countryId)  // Filter by country
    ->where('class', $class)            // Filter by trademark class
    ->where('product_number', $number); // Optional: specific product
```

#### 2. **NiceClassificationService**

Located at: `app/Services/NiceClassificationService.php`

Uses the table for:
- Class-based product lookups
- Keyword-to-class mapping
- Product classification suggestions

```php
$query = \DB::table('products_recognisers')
    ->where('country_id', $countryId)
    ->where(function($q) use ($keyword, $language) {
        if ($language === 'ar') {
            $q->where('ar_name', 'LIKE', "%{$keyword}%");
        } else {
            $q->where('en_name', 'LIKE', "%{$keyword}%");
        }
    });
```

---

## 🚀 Controllers Using This Table

### 1. **ProductsRecogniserController**

**Routes:**
```php
GET  /recogniser              → index()           // Dashboard
GET  /recogniser/excel        → excelUploadForm() // Excel upload form
GET  /recogniser/word         → wordSearchForm()  // Single word search
POST /recogniser/excel-search → processExcelSearch()
POST /recogniser/word-search  → processWordSearch()
POST /recogniser/api/search   → apiWordSearch()   // API endpoint
GET  /recogniser/api/statistics → getStatistics()
```

**Key Operations:**

1. **Excel Batch Search**
   - Uploads Excel file with product names
   - Searches each row against products_recognisers
   - Returns grouped results by row number

2. **Single Word Search**
   - Direct search for individual product name
   - Applies multiple search strategies
   - Returns top N results sorted by similarity

3. **Statistics**
   - Counts total products
   - Groups by country and class
   - Provides database overview

### 2. **ExcelImportController**

Uses the table for importing and processing bulk product data.

---

## 🔍 Search Performance Analysis

### Query Optimization

The table is optimized for high-performance searches through:

1. **FULLTEXT Indexes**
   - Natural language search on `en_name` and `ar_name`
   - Significantly faster than LIKE queries for text search
   - Supports relevance scoring

2. **Composite Indexes**
   - `(country_id, class)` for common filtered queries
   - Reduces index scan time for multi-column WHERE clauses

3. **Individual Indexes**
   - `class` for class-specific searches
   - `product_number` for direct lookups
   - `country_id` for foreign key constraint and filtering

### Query Patterns

**Most Common Queries:**

```sql
-- Pattern 1: Country + Class + Name search
SELECT * FROM products_recognisers
WHERE country_id = 34 
  AND class = 8
  AND MATCH(en_name) AGAINST('instrument' IN NATURAL LANGUAGE MODE);

-- Pattern 2: Similarity search with filters
SELECT * FROM products_recognisers
WHERE country_id = 34
  AND class = 8
  AND en_name LIKE '%abrading%'
LIMIT 100;

-- Pattern 3: Statistics query
SELECT country_id, class, COUNT(*) as total
FROM products_recognisers
GROUP BY country_id, class;
```

---

## 🛠️ Migration History

### Timeline

1. **2025-02-02 09:04:02** - Initial Creation
   - File: `create_products_recognisers_table.php`
   - Created base table structure
   - Added foreign key to countries
   - Initial FULLTEXT indexes

2. **2025-02-02 10:07:06** - Product Numbers
   - File: `add_numbers_to_products_recognisers.php`
   - Added `product_number` column
   - Allows storing official classification numbers

3. **2025-10-20 12:06:13** - Performance Indexes
   - File: `add_indexes_to_products_recognisers_table.php`
   - Added `idx_products_recognisers_class`
   - Added `idx_products_recognisers_product_number`
   - Added `idx_products_recognisers_country_class` (composite)
   - Documented FULLTEXT index requirements

### Note on `product_number_local`

The column `product_number_local` exists in the database but was **not** added via migrations in the codebase. This suggests:
- It may have been added manually via SQL
- Or there's a missing migration file
- It's intended for country-specific classification numbers

---

## 📈 Data Quality & Integrity

### Current State

✅ **Strengths:**
- Bilingual support (English + Arabic)
- Standardized Nice Classification classes
- Proper foreign key constraints
- Comprehensive indexing

⚠️ **Observations:**
- Currently only contains data for one country (ID: 34)
- `product_number_local` is NULL for all records
- `updated_at` is NULL for existing records

### Data Validation

**Model-Level Validations:**
```php
protected $fillable = [
    'class',        // Required: 1-45
    'country_id',   // Optional: Must exist in countries table
    'en_name',      // Required: Product name in English
    'ar_name',      // Required: Product name in Arabic
    'product_number' // Optional: Product classification number
];

protected $casts = [
    'class' => 'integer',
    'country_id' => 'integer',
    'product_number' => 'string', // Can be alphanumeric
];
```

---

## 🔗 Integration Points

### Frontend Integration

**Views Using This Table:**
- `resources/views/recogniser/dashboard.blade.php`
- `resources/views/recogniser/excel-upload.blade.php`
- `resources/views/recogniser/word-search.blade.php`
- `resources/views/recogniser/results.blade.php`

**JavaScript Interactions:**
- Real-time search functionality
- Excel file processing and preview
- Results filtering by similarity percentage
- PDF export of search results

### API Endpoints

```php
// Public API (requires authentication)
POST /recogniser/api/search
  Body: {
    "search_term": "shampoo",
    "language": "en",
    "country": 34,
    "class": 3,
    "search_modes": ["exact", "fuzzy"],
    "limit": 50
  }
  
GET /recogniser/api/statistics
  Returns: Product counts by country and class
```

### External Service Dependencies

- **SynonymService**: For semantic search enhancement
- **Excel Import Service**: For bulk data processing
- **Country Model**: For relationship data

---

## 📚 Use Cases

### 1. Trademark Application Search

**Scenario**: A trademark attorney wants to check if "Hair Shampoo" conflicts with existing products.

**Query Flow**:
```
User Input: "Hair Shampoo"
    ↓
ProductSimilarityService
    ↓
Exact Search: MATCH(en_name) AGAINST('Hair Shampoo')
Fuzzy Search: Levenshtein distance calculation
Semantic Search: Check synonyms (shampoo → hair wash, hair cleanser)
    ↓
Results: All products with similarity ≥ 50%
    ↓
Display: Color-coded by similarity percentage
```

### 2. Bulk Product Classification

**Scenario**: Import 100 products from Excel and classify them.

**Process**:
```
Excel Upload (100 rows)
    ↓
Parse each row: [id, en_name, product_number, ar_name, class]
    ↓
For each row:
  - Search products_recognisers with filters
  - Apply search strategies
  - Collect top 50 matches
    ↓
Return: Grouped results by Excel row number
```

### 3. Nice Classification Lookup

**Scenario**: User enters "coffee maker" and wants to know which class it belongs to.

**Query**:
```sql
SELECT DISTINCT class 
FROM products_recognisers 
WHERE en_name LIKE '%coffee maker%' 
   OR en_name LIKE '%coffee%'
ORDER BY class;
```

---

## 🔐 Security Considerations

### Access Control
- All routes protected by `auth` middleware
- Only authenticated users can query this table
- Audit logging for all searches (user_id, timestamp, parameters)

### SQL Injection Prevention
- Uses Laravel Query Builder (parameter binding)
- Eloquent ORM for type safety
- Input validation through Form Requests

### Data Privacy
- No personal data stored in this table
- Public domain product classifications
- Safe for caching and indexing

---

## 🎯 Performance Metrics

### Current Performance

**Average Query Times** (estimated based on table size):
- Exact match with FULLTEXT: **< 50ms**
- Fuzzy match with filters: **100-300ms** (depends on limit)
- Full scan queries: **500ms+** (should be avoided)

### Optimization Recommendations

1. ✅ **Already Optimized:**
   - FULLTEXT indexes in place
   - Composite indexes for common queries
   - Foreign key indexes

2. 🔄 **Consider Adding:**
   - Query result caching for frequent searches
   - Elasticsearch integration for advanced text search
   - Partitioning by country_id if data grows significantly

3. 📊 **Monitoring:**
   - Track slow query log
   - Monitor index usage with EXPLAIN
   - Regular OPTIMIZE TABLE maintenance

---

## 🧪 Testing

### Sample Test Queries

```php
// Test 1: Basic retrieval
$product = ProductsRecogniser::find(3);
// Expected: Abrading instruments [hand instruments]

// Test 2: Country filter
$products = ProductsRecogniser::inCountry(34)->limit(10)->get();
// Expected: 10 products from country 34

// Test 3: Class filter
$products = ProductsRecogniser::ofClass(8)->limit(10)->get();
// Expected: 10 products from class 8

// Test 4: Similarity search
$service = new ProductSimilarityService();
$results = $service->findSimilarProducts(
    searchTerm: 'abrading',
    language: 'en',
    countryId: 34,
    class: 8
);
// Expected: Array of similar products with similarity scores
```

---

## 📖 Related Documentation

1. **Product Recogniser System**
   - `PRODUCT_RECOGNISER_DOCUMENTATION.md` - Complete feature documentation
   - `PRODUCT_RECOGNISER_WORKING_GUIDE.md` - Implementation guide
   - `PRODUCT_RECOGNISER_QUICK_START.md` - Quick reference

2. **Nice Classification**
   - `NICE_CLASSIFICATION_SYSTEM.md` - Classification system overview
   - `NICE_CLASSIFICATION_COUNTRY_GUIDE.md` - Country-specific rules

3. **Search Algorithms**
   - `NICE_3TIER_SEARCH_SYSTEM.md` - 3-tier search architecture
   - `SYNONYM_SEARCH_GUIDE.md` - Semantic search implementation

---

## 🔮 Future Enhancements

### Planned Features

1. **Multi-Country Expansion**
   - Currently: 1 country (11,807 products)
   - Goal: Support 50+ countries
   - Estimated growth: 500,000+ products

2. **Machine Learning Integration**
   - Train ML models on product similarities
   - Automated synonym discovery
   - Predictive classification suggestions

3. **Enhanced Product Numbers**
   - Utilize `product_number_local` field
   - Support multiple numbering systems per country
   - Cross-reference with international databases

4. **Data Enrichment**
   - Add product descriptions
   - Include usage examples
   - Link to trademark case law

---

## 📞 Maintenance Guidelines

### Regular Tasks

```bash
# 1. Optimize table (monthly)
php artisan tinker --execute="DB::statement('OPTIMIZE TABLE products_recognisers');"

# 2. Verify indexes
php artisan tinker --execute="DB::select('SHOW INDEX FROM products_recognisers');"

# 3. Check data integrity
php artisan tinker --execute="
  \$orphaned = DB::table('products_recognisers')
    ->whereNotExists(function(\$q) {
      \$q->select('id')
        ->from('countries')
        ->whereColumn('countries.id', 'products_recognisers.country_id');
    })
    ->count();
  echo 'Orphaned records: ' . \$orphaned;
"

# 4. Statistics
php artisan tinker --execute="
  echo 'Total: ' . DB::table('products_recognisers')->count() . PHP_EOL;
  echo 'By class: ' . PHP_EOL;
  \$byClass = DB::table('products_recognisers')
    ->select('class', DB::raw('COUNT(*) as total'))
    ->groupBy('class')
    ->orderBy('class')
    ->get();
  foreach(\$byClass as \$c) {
    echo '  Class ' . \$c->class . ': ' . \$c->total . PHP_EOL;
  }
"
```

### Troubleshooting

**Issue: Slow searches**
```sql
-- Check index usage
EXPLAIN SELECT * FROM products_recognisers 
WHERE country_id = 34 AND class = 8 
  AND MATCH(en_name) AGAINST('instrument');

-- Expected: Using ft_en_name or ft_both_names index
```

**Issue: Missing data**
```php
// Verify data exists for country
$count = ProductsRecogniser::where('country_id', $countryId)->count();
if ($count === 0) {
    // Import data for this country
}
```

---

## 📊 Database Diagram

```
┌─────────────────────────────────────────┐
│      products_recognisers               │
├─────────────────────────────────────────┤
│ PK  id                    BIGINT        │
│ FK  country_id            BIGINT (NULL) │──┐
│ IDX class                 BIGINT        │  │
│ FT  en_name               TEXT          │  │
│ FT  ar_name               TEXT          │  │
│ IDX product_number        VARCHAR(NULL) │  │
│     product_number_local  VARCHAR(NULL) │  │
│     created_at            TIMESTAMP     │  │
│     updated_at            TIMESTAMP     │  │
└─────────────────────────────────────────┘  │
                                              │
                      ┌───────────────────────┘
                      │ belongsTo
                      ↓
              ┌──────────────┐
              │  countries   │
              ├──────────────┤
              │ PK  id       │
              │     name     │
              │     code     │
              └──────────────┘
```

---

## 📝 Summary

The `products_recognisers` table is a **critical reference database** for the AIPT trademark system:

✅ **Well-Designed Structure**
- Bilingual support (English/Arabic)
- Proper indexing for performance
- Foreign key relationships
- Scalable architecture

✅ **Comprehensive Usage**
- Multiple search strategies
- API endpoints
- Batch processing support
- Real-time search

⚠️ **Growth Potential**
- Currently limited to 1 country
- Ready for multi-country expansion
- Can handle 100x growth with current indexing

🎯 **Business Value**
- Enables trademark conflict detection
- Supports product classification
- Improves search accuracy
- Reduces manual research time

---

**Version:** 1.0  
**Last Updated:** October 28, 2025  
**Database Size:** 11,807 records  
**Status:** ✅ Production-Ready

