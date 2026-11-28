# Product Similarity Recogniser - Complete Documentation

## 📋 Overview

The **Product Similarity Recogniser** is an advanced trademark product search system that helps identify similar products in trademark databases using multiple sophisticated algorithms including exact matching, fuzzy search, phonetic matching, and semantic analysis.

## 🚀 Features

### Core Capabilities

1. **Dual Search Modes**
   - **Excel File Upload**: Batch process multiple products from Excel files
   - **Single Word Search**: Quick search for individual product names

2. **Advanced Search Algorithms**
   - ✅ **Exact Match**: Full-text search using MySQL FULLTEXT indexes
   - ✅ **Fuzzy Match**: Levenshtein distance algorithm for similar spellings
   - ✅ **Phonetic Search**: Soundex for English, Arabic phonetic variations
   - ✅ **Semantic Search**: Synonym-based matching for similar meanings

3. **Multi-Language Support**
   - Arabic (العربية)
   - English
   - Automatic language detection

4. **Smart Filtering**
   - Country-specific searches
   - Trademark class filtering (1-45)
   - Product number matching
   - Similarity threshold filtering (50%+)

5. **Professional Results**
   - Color-coded similarity levels (High: ≥85%, Medium: 60-84%, Low: 50-59%)
   - Interactive filtering by similarity level
   - PDF export with professional formatting
   - Detailed result cards with all product information

## 🏗️ Architecture

### System Components

```
ProductsRecogniserController
├── ProductSimilarityService (Business Logic)
├── ExcelSearchRequest (Validation)
├── WordSearchRequest (Validation)
└── ProductsRecogniser Model
```

### File Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   └── ProductsRecogniserController.php
│   └── Requests/
│       ├── ExcelSearchRequest.php
│       └── WordSearchRequest.php
├── Models/
│   └── ProductsRecogniser.php
└── Services/
    └── ProductSimilarityService.php

resources/views/recogniser/
├── dashboard.blade.php          # Main dashboard
├── excel-upload.blade.php       # Excel upload form
├── word-search.blade.php        # Single word search form
└── results.blade.php            # Unified results view

routes/web.php                   # Route definitions
```

## 📊 Database Schema

### Table: `products_recognisers`

| Column | Type | Description |
|--------|------|-------------|
| id | BIGINT | Primary key |
| country_id | BIGINT | Foreign key to countries table |
| class | BIGINT | Trademark class (1-45) |
| en_name | TEXT | English product name (FULLTEXT indexed) |
| ar_name | TEXT | Arabic product name (FULLTEXT indexed) |
| product_number | VARCHAR | Optional product identifier |
| created_at | TIMESTAMP | Record creation time |
| updated_at | TIMESTAMP | Record update time |

### Indexes

```sql
-- Standard indexes
INDEX idx_products_recognisers_class (class)
INDEX idx_products_recognisers_product_number (product_number)
INDEX idx_products_recognisers_country_class (country_id, class)

-- FULLTEXT indexes
FULLTEXT INDEX ft_en_name (en_name)
FULLTEXT INDEX ft_ar_name (ar_name)
FULLTEXT INDEX ft_both_names (en_name, ar_name)
```

## 🔧 Installation & Setup

### 1. Run Migrations

```bash
php artisan migrate
```

### 2. Clear Cache

```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### 3. Verify Installation

Visit: `/recogniser` to access the dashboard

## 📖 Usage Guide

### Excel File Upload Search

#### Step 1: Prepare Excel File

Your Excel file should follow this format:

| Column 0 | Column 1 (AR) | Column 2 (EN) | Column 3 (Product #) | Column 4 (Class) |
|----------|---------------|---------------|----------------------|------------------|
| Row ID   | شامبو         | Shampoo       | 12345 (Optional)     | 3 (Optional)     |
| Row ID   | صابون         | Soap          |                      | 3                |

#### Step 2: Upload File

1. Navigate to `/recogniser/excel`
2. Drag & drop or select your Excel file
3. Select country
4. (Optional) Specify trademark class
5. Set row range (from/to)
6. Choose search algorithms
7. Click "Search Similar Products"

#### Step 3: Review Results

- Results are grouped by original Excel row number
- Each row shows all similar products found
- Color-coded similarity percentages
- Filter by similarity level
- Export selected results to PDF

### Single Word Search

#### Step 1: Choose Language

1. Navigate to `/recogniser/word`
2. Select language tab (Arabic or English)

#### Step 2: Enter Search Term

1. Type product name
2. Select country
3. (Optional) Specify trademark class and product number
4. Set maximum results limit
5. Choose search algorithms

#### Step 3: View Results

- Instant results display
- Sorted by similarity percentage
- Filter by similarity level
- Export to PDF

## 🎨 Search Algorithms Explained

### 1. Exact Match (FULLTEXT)

**How it works:**
- Uses MySQL FULLTEXT search with natural language mode
- Finds products containing the exact words or word stems
- Fast and efficient for direct matches

**Example:**
- Search: "شامبو"
- Finds: "شامبو للشعر", "شامبو طبيعي", "شامبو أطفال"

### 2. Fuzzy Match (Levenshtein)

**How it works:**
- Calculates edit distance between strings
- Accounts for typos and spelling variations
- Similarity based on character-level differences

**Example:**
- Search: "shampoo"
- Finds: "shampo", "shampoo's", "shampoos"

### 3. Phonetic Search (Soundex/Arabic Phonetic)

**How it works:**
- **English**: Uses Soundex algorithm (sound-alike matching)
- **Arabic**: Character variation mapping (ا/أ/إ/آ, ه/ة, ي/ى)

**Example:**
- Search: "Muhammad"
- Finds: "Mohammed", "Mohamed", "Mohamad"

**Arabic Example:**
- Search: "صابون"
- Finds: "صابونه", "صابونة" (ه/ة variations)

### 4. Semantic Search (Synonyms)

**How it works:**
- Uses built-in synonym dictionary
- Finds products with similar meanings
- Expandable with custom synonym lists

**Example:**
- Search: "شامبو"
- Finds: "غسول شعر", "منظف شعر", "صابون شعر"

**English Example:**
- Search: "perfume"
- Finds: "fragrance", "scent", "cologne", "eau de toilette"

## 🔐 Security Features

### 1. Authentication Required
- All routes protected by `auth` middleware
- Only authenticated users can access the system

### 2. Input Validation
- Strict validation rules on all inputs
- File type and size restrictions
- SQL injection prevention
- XSS protection (Blade escaping)

### 3. Rate Limiting
- Prevents abuse and excessive searches
- Configurable per user/IP

### 4. Audit Logging
- All searches logged with user ID
- Timestamp and parameters recorded
- Useful for analytics and troubleshooting

## 📡 API Endpoints

### POST /recogniser/api/search

Search for similar products via API.

**Request Body:**
```json
{
  "search_term": "شامبو",
  "language": "ar",
  "country": 1,
  "class": 3,
  "product_number": "12345",
  "search_modes": ["exact", "fuzzy", "phonetic", "semantic"],
  "limit": 50
}
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "ar_name": "شامبو للشعر",
      "en_name": "Hair Shampoo",
      "class": 3,
      "product_number": "12345",
      "similarity_percentage": 92.5,
      "similarity_level": "high"
    }
  ],
  "total": 1,
  "search_term": "شامبو",
  "language": "ar",
  "search_modes": ["exact", "fuzzy", "phonetic", "semantic"]
}
```

### GET /recogniser/api/statistics

Get product database statistics.

**Response:**
```json
{
  "success": true,
  "data": {
    "total_products": 15000,
    "products_by_country": [...],
    "products_by_class": [...]
  }
}
```

## 🎨 UI/UX Features

### Color-Coded Similarity

- **Green (≥85%)**: High similarity - Potential trademark conflict
- **Yellow (60-84%)**: Medium similarity - Requires review
- **Red (50-59%)**: Low similarity - Minimal concern

### Interactive Filtering

- Filter results by similarity level
- Real-time filtering without page reload
- Maintains selected checkboxes

### PDF Export

- Professional formatting
- Header with report title
- Footer with copyright and page numbers
- Only exports selected/filtered results

### Drag & Drop Upload

- Modern file upload interface
- Visual feedback during drag
- File validation before upload
- File size and type display

## 🔧 Configuration

### Similarity Threshold

Edit `app/Services/ProductSimilarityService.php`:

```php
const SIMILARITY_THRESHOLD = 50; // Change to desired percentage
```

### Color Thresholds

```php
const HIGH_SIMILARITY = 85;   // Green
const MEDIUM_SIMILARITY = 60; // Yellow
```

### Synonym Dictionary

Add custom synonyms in `getSynonymDictionary()` method:

```php
private function getSynonymDictionary(string $language): array
{
    if ($language === 'ar') {
        return [
            'your_word' => ['synonym1', 'synonym2', 'synonym3'],
            // Add more...
        ];
    }
    // ...
}
```

## 📈 Performance Optimization

### Database Indexes

✅ All critical columns indexed
✅ FULLTEXT indexes on searchable text fields
✅ Composite indexes for common queries

### Caching

- Synonym dictionaries cached (1 hour TTL)
- Country list can be cached
- Consider caching frequent searches

### Query Optimization

- Limits applied to prevent excessive results
- Efficient query building
- Proper use of Eloquent relationships

## 🐛 Troubleshooting

### Issue: No results found

**Solutions:**
1. Try enabling more search algorithms
2. Lower similarity threshold
3. Check if data exists for selected country/class
4. Verify FULLTEXT indexes are created

### Issue: Slow search performance

**Solutions:**
1. Run migration to add indexes
2. Optimize database (OPTIMIZE TABLE)
3. Reduce result limit
4. Disable unnecessary search algorithms

### Issue: Excel upload fails

**Solutions:**
1. Check file format (must be .xlsx, .xls, or .csv)
2. Verify file size (max 10MB)
3. Check file structure matches expected format
4. Review Laravel logs for errors

### Issue: Arabic text displays incorrectly

**Solutions:**
1. Verify database charset is utf8mb4
2. Check browser rendering
3. Ensure Noto Sans Arabic font loads
4. Verify text direction (RTL) is set

## 📝 Maintenance

### Regular Tasks

1. **Database Maintenance**
   ```sql
   OPTIMIZE TABLE products_recognisers;
   ```

2. **Cache Clearing**
   ```bash
   php artisan cache:clear
   ```

3. **Log Monitoring**
   - Check `storage/logs/laravel.log`
   - Monitor search patterns
   - Identify slow queries

4. **Synonym Updates**
   - Regularly update synonym dictionary
   - Add industry-specific terms
   - Review user feedback

## 🔄 Migration from Old System

### Backward Compatibility

The new system maintains backward compatibility:

- Old routes (`/recogniser/importView`, `/recogniser/import`) still work
- Automatically redirects to new interface
- Old Excel format still supported

### Deprecated Methods

- `importView()` → Use `excelUploadForm()`
- `import()` → Use `processExcelSearch()`

## 📚 Code Examples

### Using the Service Directly

```php
use App\Services\ProductSimilarityService;

$service = new ProductSimilarityService();

$results = $service->findSimilarProducts(
    productName: 'شامبو',
    language: 'ar',
    countryId: 1,
    class: 3,
    productNumber: '12345', // String, can be alphanumeric
    searchModes: ['exact', 'fuzzy', 'semantic']
);
```

### Processing Excel File

```php
$rows = Excel::toArray(null, $file);
$selectedRows = array_slice($rows[0], $startRow, $endRow);

$results = $service->processExcelFile(
    rows: $selectedRows,
    countryId: 1,
    class: 3,
    searchModes: ['exact', 'fuzzy']
);
```

## 🎯 Best Practices

### Search Strategy

1. **Start with fewer algorithms** (exact + fuzzy) for faster results
2. **Add phonetic** when dealing with names or transliterations
3. **Add semantic** for comprehensive brand protection research

### Excel File Preparation

1. Use consistent column structure
2. Fill at least one name column (AR or EN)
3. Include class numbers when known
4. Remove empty rows

### Result Review

1. Focus on HIGH similarity (≥85%) results first
2. Review MEDIUM similarity (60-84%) for potential issues
3. LOW similarity (<60%) may be false positives

## 📞 Support

For issues or questions:
1. Check this documentation
2. Review Laravel logs: `storage/logs/laravel.log`
3. Enable debug mode in `.env` for detailed errors
4. Contact development team

## 🔮 Future Enhancements

Planned features:
- [ ] AI-powered semantic search using embeddings
- [ ] Image similarity search for logos
- [ ] Batch API endpoints
- [ ] Advanced analytics dashboard
- [ ] Custom synonym management interface
- [ ] Multi-language expansion
- [ ] Integration with external trademark databases

## 📄 License

© AIPT - All Rights Reserved

---

**Version:** 2.0.0  
**Last Updated:** October 20, 2025  
**Author:** AI Development Team

