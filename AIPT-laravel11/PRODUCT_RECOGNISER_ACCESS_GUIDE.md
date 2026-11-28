# Product Recogniser - Access Guide

## 🎯 How to Access All Features

### Main Dashboard
**URL:** `http://127.0.0.1:8000/recogniser`

The main dashboard provides access to all features:
- Excel File Search
- Single Word Search
- Download Sample Files
- View Search Algorithms

---

## 📥 Download Sample Files

### Method 1: Direct Download (No Login Required)

#### CSV Download:
```
http://127.0.0.1:8000/sample-products-csv
```

#### Excel Download:
```
http://127.0.0.1:8000/sample-products-excel
```

### Method 2: From Dashboard
1. Go to: `http://127.0.0.1:8000/recogniser`
2. Click on "Download Sample Excel" button

### Method 3: From Excel Upload Form
1. Go to: `http://127.0.0.1:8000/recogniser/excel`
2. Click "Download Sample Excel" in the card header

### Method 4: From Legacy URL
1. Go to: `http://127.0.0.1:8000/recogniser/importView`
2. See the download buttons at the top of the page

---

## 📊 Excel File Search

### URL: `http://127.0.0.1:8000/recogniser/excel`

**Steps:**
1. Download the sample Excel file (see above)
2. Edit with your product data
3. Upload the file
4. **IMPORTANT:** Select "Saudi Arabia" as country
5. Set the row range (e.g., from row 2 to row 10)
6. Select search modes (Exact, Fuzzy, Phonetic, Semantic)
7. Click "Search Similar Products"

**Excel Format:**
```
| Column A (id) | Column B (en)                              | Column C (number) | Column D (ar) | Column E (class) |
|---------------|--------------------------------------------|-------------------|---------------|------------------|
| (empty)       | Abrading instruments [hand instruments]    | AB001             | (optional)    | 8                |
| (empty)       | Hand tools and equipment                   | HT002             | (optional)    | 8                |
```

---

## 🔍 Single Word Search

### URL: `http://127.0.0.1:8000/recogniser/word`

**Steps:**
1. Choose language tab (Arabic or English)
2. Enter the product name
3. Select country (Saudi Arabia)
4. Enter trademark class (optional)
5. Enter product number (optional)
6. Toggle search modes
7. Click "Search Similar Products"

**Example:**
- Search Term: `Abrading instruments [hand instruments]`
- Country: Saudi Arabia
- Class: 8
- Search Modes: Exact + Fuzzy

---

## 🔗 All Available URLs

### Main Access Points
- **Dashboard:** `http://127.0.0.1:8000/recogniser`
- **Excel Upload:** `http://127.0.0.1:8000/recogniser/excel`
- **Word Search:** `http://127.0.0.1:8000/recogniser/word`
- **Download Page:** `http://127.0.0.1:8000/recogniser/download-page`

### Legacy URLs (Still Working)
- **Old Import View:** `http://127.0.0.1:8000/recogniser/importView`

### Direct Downloads (No Auth)
- **CSV File:** `http://127.0.0.1:8000/sample-products-csv`
- **Excel File:** `http://127.0.0.1:8000/sample-products-excel`

### API Endpoints
- **Word Search API:** `http://127.0.0.1:8000/recogniser/api/search`
- **Statistics:** `http://127.0.0.1:8000/recogniser/api/statistics`
- **Debug Search:** `http://127.0.0.1:8000/recogniser/api/debug`

---

## 🎨 Search Algorithms Explained

### 1. Exact Match (FULLTEXT)
- Uses MySQL full-text search
- Finds exact words and variations
- Example: "hand tools" matches "Hand Tools and Equipment"

### 2. Fuzzy Match (Levenshtein)
- Finds words with similar spelling
- Tolerates typos and slight variations
- Example: "Abrading" matches "Abrating"

### 3. Phonetic Match (Soundex)
- Finds words that sound similar
- Works for English words
- Example: "Smith" matches "Smythe"

### 4. Semantic Match (Synonyms)
- Finds products with similar meanings
- Uses predefined synonym lists
- Example: "beverage" matches "drink"

---

## ⚙️ Important Settings

### Country Selection
**Always select "Saudi Arabia"** to get results, as the sample data is stored for country_id = 34 (Saudi Arabia).

### Trademark Class
The sample data includes products from various classes:
- Class 3: Cosmetics, perfumes, soap
- Class 5: Pharmaceutical products
- Class 8: Hand tools
- Class 9: Electronic devices, software
- Class 12: Automotive parts
- Class 14: Jewelry
- Class 15: Musical instruments
- Class 25: Clothing, footwear
- Class 28: Sports equipment
- Class 29: Milk, dairy, food
- Class 30: Coffee, tea, beverages
- Class 32: Water and drinks

### Row Range (Excel Upload)
- Start from row 2 (row 1 contains headers)
- Example: "From row: 2" to "To row: 10"

---

## 📝 Sample Data Included

The sample files contain 20 products:
1. Abrading instruments [hand instruments] - Class 8
2. Hand tools and equipment - Class 8
3. Electronic devices - Class 9
4. Shampoo and hair care products - Class 3
5. Soap and cleaning products - Class 3
6. Perfume and fragrances - Class 3
7. Coffee and beverages - Class 30
8. Tea and herbal products - Class 30
9. Milk and dairy products - Class 29
10. Water and drinks - Class 32
11. Clothing and apparel - Class 25
12. Footwear and shoes - Class 25
13. Jewelry and accessories - Class 14
14. Cosmetics and beauty products - Class 3
15. Pharmaceutical products - Class 5
16. Food and nutrition - Class 29
17. Automotive parts - Class 12
18. Computer software - Class 9
19. Sports equipment - Class 28
20. Musical instruments - Class 15

---

## 🚀 Quick Start Guide

### For Excel Search:
1. Open: `http://127.0.0.1:8000/recogniser/importView`
2. Click "Download Excel (.xlsx)"
3. Upload the file (don't modify it first)
4. Country: **Saudi Arabia**
5. From row: **2**, To row: **5**
6. Click "import data"
7. View results

### For Word Search:
1. Open: `http://127.0.0.1:8000/recogniser/word`
2. Enter: `Abrading instruments [hand instruments]`
3. Country: **Saudi Arabia**
4. Class: **8**
5. Enable: Exact + Fuzzy
6. Click "Search Similar Products"
7. View results

---

## 🐛 Troubleshooting

### "No results found"
✅ **Solution:** Make sure you selected "Saudi Arabia" as the country

### "Download button not working"
✅ **Solution:** Use the direct download links:
- CSV: `http://127.0.0.1:8000/sample-products-csv`
- Excel: `http://127.0.0.1:8000/sample-products-excel`

### "Error 500" on authenticated routes
✅ **Solution:** Use the public download URLs listed above

### "Excel format not recognized"
✅ **Solution:** Follow the exact format: `[id, en, number, ar, class]`

---

## 📞 Support

For any issues or questions, check:
- `PRODUCT_RECOGNISER_DOCUMENTATION.md` - Complete technical documentation
- `SAMPLE_EXCEL_GUIDE.md` - Detailed Excel format guide
- `PRODUCT_RECOGNISER_QUICK_START.md` - Quick start instructions

---

**Last Updated:** October 21, 2025
**Version:** 2.0

