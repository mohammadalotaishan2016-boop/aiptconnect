# Products Recognisers Table - Quick Reference

## 📋 Quick Facts

| Attribute | Value |
|-----------|-------|
| **Table Name** | `products_recognisers` |
| **Total Records** | **11,807** |
| **Countries** | 1 (Country ID: 34) |
| **Classes Covered** | All 45 Nice Classification classes |
| **Date Range** | Feb 13-16, 2025 |
| **Completion** | 99.99% (product_number filled) |

---

## 🏗️ Schema at a Glance

```
┌─────────────────────────────────────┐
│   products_recognisers              │
├─────────────────────────────────────┤
│ • id                  → Primary Key │
│ • country_id          → FK(countries)│
│ • class               → Nice 1-45   │
│ • en_name             → English     │
│ • ar_name             → Arabic      │
│ • product_number      → Official #  │
│ • product_number_local→ Local #     │
│ • created_at/updated_at             │
└─────────────────────────────────────┘
```

---

## 📊 Data Distribution by Class

### Top 10 Largest Classes

| Rank | Class | Products | Category | Bar |
|------|-------|----------|----------|-----|
| 1 | **Class 7** | 1,164 | Machinery and Machine Tools | ████████████████ |
| 2 | **Class 5** | 964 | Pharmaceuticals | █████████████ |
| 3 | **Class 6** | 898 | Metal Goods | ████████████ |
| 4 | **Class 1** | 876 | Chemicals | ████████████ |
| 5 | **Class 9** | 841 | Scientific Instruments | ███████████ |
| 6 | **Class 3** | 518 | Cosmetics and Cleaning | ███████ |
| 7 | **Class 21** | 410 | Housewares and Glass | █████ |
| 8 | **Class 16** | 369 | Paper Goods | █████ |
| 9 | **Class 11** | 358 | Environmental Control | ████ |
| 10 | **Class 20** | 335 | Furniture | ████ |

### Bottom 5 Smallest Classes

| Class | Products | Category |
|-------|----------|----------|
| **Class 23** | 22 | Yarns and Threads |
| **Class 27** | 22 | Floor Coverings |
| **Class 34** | 43 | Tobacco Products |
| **Class 38** | 46 | Telecommunications |
| **Class 43** | 48 | Food Services |

---

## 🔍 Sample Data Examples

### Class 3 - Cosmetics and Cleaning Preparations

```
• Abrasive paper (ورقة سحج)
  Product #: 30166

• Shampoo (شامبو للشعر)
  Product #: 30xxx

• Adhesives for false eyelashes
  Product #: 30178
```

### Class 7 - Machinery and Machine Tools

```
• 3D bioprinters (طابعات بيولوجية ثلاثية الأبعاد)
  Product #: 70596

• Agricultural machines (آلات زراعية)
  Product #: 70xxx
```

### Class 25 - Clothing, Footwear, Headgear

```
• Ankle boots (أحذية قصيرة)
  Product #: 250175

• Adhesive bras (حمالات صدر لاصقة)
  Product #: 250192
```

### Class 35 - Advertising and Business

```
• Administration of consumer loyalty programs
  Product #: 350131

• Administrative assistance in responding to calls for tenders
  Product #: 350154
```

---

## 🎯 Common Use Cases

### 1️⃣ **Single Product Search**

Find similar products to "Shampoo" in Class 3:

```php
ProductsRecogniser::where('country_id', 34)
    ->where('class', 3)
    ->where('en_name', 'LIKE', '%shampoo%')
    ->get();
```

### 2️⃣ **Class-Based Lookup**

Get all products in a specific class:

```php
ProductsRecogniser::ofClass(8)
    ->inCountry(34)
    ->paginate(50);
```

### 3️⃣ **Similarity Search**

Find products using multiple algorithms:

```php
$service = new ProductSimilarityService();
$results = $service->findSimilarProducts(
    searchTerm: 'coffee maker',
    language: 'en',
    countryId: 34,
    class: null, // All classes
    strategies: ['exact', 'fuzzy', 'semantic']
);
```

### 4️⃣ **Product Number Lookup**

Direct lookup by product number:

```php
ProductsRecogniser::where('product_number', '80002')->first();
// Returns: Abrading instruments [hand instruments]
```

---

## 🚀 Performance Tips

### ✅ Fast Queries (Indexed)

```sql
-- Uses: idx_products_recognisers_country_class
SELECT * FROM products_recognisers 
WHERE country_id = 34 AND class = 8;

-- Uses: ft_en_name (FULLTEXT)
SELECT * FROM products_recognisers 
WHERE MATCH(en_name) AGAINST('shampoo');

-- Uses: idx_products_recognisers_product_number
SELECT * FROM products_recognisers 
WHERE product_number = '80002';
```

### ❌ Slow Queries (Avoid)

```sql
-- No index on ar_name without FULLTEXT
SELECT * FROM products_recognisers 
WHERE ar_name LIKE '%شامبو%' AND class > 10;

-- Full table scan
SELECT * FROM products_recognisers 
WHERE updated_at IS NULL;
```

---

## 🔧 Quick Maintenance Commands

### Check Table Stats

```bash
php artisan tinker --execute="
echo 'Total: ' . DB::table('products_recognisers')->count() . PHP_EOL;
echo 'Classes: ' . DB::table('products_recognisers')->distinct('class')->count('class');
"
```

### Optimize Table

```bash
php artisan tinker --execute="
DB::statement('OPTIMIZE TABLE products_recognisers');
echo 'Table optimized!';
"
```

### Verify Indexes

```bash
php artisan tinker --execute="
\$indexes = DB::select('SHOW INDEX FROM products_recognisers');
foreach(\$indexes as \$idx) {
    echo \$idx->Key_name . ' on ' . \$idx->Column_name . PHP_EOL;
}
"
```

---

## 📈 Data Quality Metrics

| Metric | Value | Status |
|--------|-------|--------|
| Records with `product_number` | 99.99% | ✅ Excellent |
| Records with `product_number_local` | 0% | ⚠️ Not Used |
| Records with `country_id` | 100% | ✅ Perfect |
| Records with both languages | 100% | ✅ Perfect |
| Null `updated_at` records | ~100% | ℹ️ Normal |

---

## 🔗 Related Files

### Models
- `app/Models/ProductsRecogniser.php` - Eloquent model

### Services
- `app/Services/ProductSimilarityService.php` - Main search engine
- `app/Services/NiceClassificationService.php` - Classification logic
- `app/Services/SynonymService.php` - Semantic search

### Controllers
- `app/Http/Controllers/ProductsRecogniserController.php` - Web routes
- `app/Http/Controllers/ExcelImportController.php` - Bulk import

### Views
- `resources/views/recogniser/dashboard.blade.php`
- `resources/views/recogniser/excel-upload.blade.php`
- `resources/views/recogniser/word-search.blade.php`
- `resources/views/recogniser/results.blade.php`

### Migrations
- `2025_02_02_090402_create_products_recognisers_table.php`
- `2025_02_02_100706_add_numbers_to_products_recognisers.php`
- `2025_10_20_120613_add_indexes_to_products_recognisers_table.php`

---

## 🎨 Search Algorithms

### Available Strategies

1. **Exact Match** 🎯
   - FULLTEXT search with word boundaries
   - 100% similarity score
   - Fastest performance

2. **Fuzzy Match** 🔍
   - Levenshtein distance algorithm
   - 50-100% similarity score
   - Handles typos and variations

3. **Phonetic Match** 📢
   - Soundex (English) + Arabic phonetic
   - 75% similarity score
   - Sound-alike matching

4. **Semantic Match** 🧠
   - Synonym-based search
   - 85% similarity score
   - Meaning-based matching

---

## 💡 Pro Tips

### 🔑 Key Insights

1. **Country 34 Dominance**: All 11,807 products belong to a single country
2. **Even Distribution**: Products span all 45 Nice classes
3. **Highly Indexed**: 6+ indexes for optimal performance
4. **Bilingual**: Every product has both English and Arabic names
5. **Standardized**: 99.99% have official product numbers

### ⚡ Performance Hacks

```php
// Use FULLTEXT instead of LIKE
// Bad
ProductsRecogniser::where('en_name', 'LIKE', '%shampoo%')->get();

// Good
DB::table('products_recognisers')
    ->whereRaw("MATCH(en_name) AGAINST('shampoo' IN NATURAL LANGUAGE MODE)")
    ->get();

// Even Better - Use the service
$service->findSimilarProducts('shampoo', 'en', 34, null, ['exact']);
```

### 🎯 Search Best Practices

1. **Start Narrow**: Use country + class filters
2. **Limit Results**: Don't fetch more than needed
3. **Use Right Algorithm**: 
   - Known exact term? → Exact
   - Typos likely? → Fuzzy
   - Translation variants? → Phonetic
   - Different words, same meaning? → Semantic

---

## 📞 Quick Troubleshooting

| Issue | Solution |
|-------|----------|
| No results found | Try enabling more search strategies |
| Slow search | Add country_id and class filters |
| Arabic text broken | Check charset: `utf8mb4_unicode_ci` |
| Missing data | Verify country_id exists in DB |
| Index not used | Check EXPLAIN query plan |

---

## 📚 Full Documentation

For comprehensive documentation, see:
- `PRODUCTS_RECOGNISERS_TABLE_ANALYSIS.md` - Complete analysis
- `PRODUCT_RECOGNISER_DOCUMENTATION.md` - User guide
- `NICE_CLASSIFICATION_SYSTEM.md` - Classification guide

---

**Quick Reference Version:** 1.0  
**Last Updated:** October 28, 2025  
**Status:** ✅ Production Active

