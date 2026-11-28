# Nice Classification System - Test Examples

## 🧪 **PRACTICAL TESTING GUIDE**

This guide provides real examples you can test right now to verify the system works perfectly.

---

## 📋 **TEST SCENARIO 1: Search Functionality**

### **Example 1.1: Search for Food Items**

**Step 1:** Navigate to Nice Classification
```
http://127.0.0.1:8000/nice-classification
```

**Step 2:** Use the search box and try these:

| Search Term | Expected Result | Class |
|-------------|-----------------|-------|
| `sandwich` | ✅ Class 30 (Coffee, Tea, Pastry) | 30 |
| `burger` | ✅ Class 30 (Coffee, Tea, Pastry) | 30 |
| `pizza` | ✅ Class 30 (Coffee, Tea, Pastry) | 30 |
| `restaurant` | ✅ Class 43 (Food Services) | 43 |

**How to Test:**
1. Click "Single Search" tab (default)
2. Type "sandwich" in the search box
3. Click "Search" button
4. You should see Class 30 in results ✅

---

### **Example 1.2: Search for Clothing**

| Search Term | Expected Result | Class |
|-------------|-----------------|-------|
| `hat` | ✅ Class 25 (Clothing, Footwear, Headgear) | 25 |
| `cap` | ✅ Class 25 (Clothing, Footwear, Headgear) | 25 |
| `shirt` | ✅ Class 25 (Clothing, Footwear, Headgear) | 25 |
| `shoes` | ✅ Class 25 (Clothing, Footwear, Headgear) | 25 |
| `jacket` | ✅ Class 25 (Clothing, Footwear, Headgear) | 25 |

---

### **Example 1.3: Search for Electronics**

| Search Term | Expected Result | Class |
|-------------|-----------------|-------|
| `phone` | ✅ Class 9 (Electronics & Software) | 9 |
| `software` | ✅ Class 9 (Electronics & Software) | 9 |
| `computer` | ✅ Class 9 (Electronics & Software) | 9 |
| `laptop` | ✅ Class 9 (Electronics & Software) | 9 |

---

## 📤 **TEST SCENARIO 2: Bulk Upload (Excel)**

### **Example 2.1: Download Template**

**Step 1:** Click "Bulk Search (Excel)" tab

**Step 2:** Click "Download Sample Excel Template"

**Expected Result:**
- File named `nice_classification_bulk_search_template.xlsx` downloads
- Open it in Excel
- You should see:
  - Header row: "Product Name"
  - 10 sample products (Mobile Phone, Coffee Maker, T-Shirt, etc.)

---

### **Example 2.2: Create Your Own Test File**

**Step 1:** Create a new Excel file with this data:

```
| A (Product Name)          |
|---------------------------|
| Product Name              | ← Header (Row 1)
| Samsung Galaxy Phone      | ← Row 2
| Starbucks Coffee          | ← Row 3
| Nike Running Shoes        | ← Row 4
| Microsoft Office Software | ← Row 5
| Pizza Margherita          | ← Row 6
| McDonald's Restaurant     | ← Row 7
| Rolex Watch               | ← Row 8
| Toyota Car                | ← Row 9
| Marriott Hotel            | ← Row 10
| Legal Consultation        | ← Row 11
```

**Step 2:** Save as `test_products.xlsx`

**Step 3:** Upload the file:
1. Go to "Bulk Search (Excel)" tab
2. Click "Choose Excel file..."
3. Select your `test_products.xlsx`
4. Click "Upload & Analyze"

**Expected Results:**

| Product | Expected Class | Class Name |
|---------|----------------|------------|
| Samsung Galaxy Phone | Class 9 | Electronics & Software |
| Starbucks Coffee | Class 30 | Coffee, Tea, Pastry |
| Nike Running Shoes | Class 25 | Clothing, Footwear, Headgear |
| Microsoft Office Software | Class 9 | Electronics & Software |
| Pizza Margherita | Class 30 | Coffee, Tea, Pastry |
| McDonald's Restaurant | Class 43 | Food Services |
| Rolex Watch | Class 14 | Jewelry & Watches |
| Toyota Car | Class 12 | Vehicles |
| Marriott Hotel | Class 43 | Food Services |
| Legal Consultation | Class 45 | Legal & Security Services |

---

## 📊 **TEST SCENARIO 3: View Results**

After uploading, you should see:

### **Statistics Dashboard:**
```
╔════════════════════════════════════════╗
║  10    Total Rows                      ║
║  10    Processed                       ║
║   0    Skipped (Empty)                 ║
║  25+   Total Suggestions               ║
╚════════════════════════════════════════╝
```

### **Results Table:**
Each product shows:
- ✅ Top suggestion (best match)
- ✅ All suggestions (up to 5 alternatives)
- ✅ Click to view class details
- ✅ Color-coded badges

### **Summary by Class:**
```
Class 9:  2 products (Electronics)
Class 12: 1 product  (Vehicles)
Class 14: 1 product  (Jewelry)
Class 25: 1 product  (Clothing)
Class 30: 2 products (Food)
Class 43: 2 products (Food Services)
Class 45: 1 product  (Legal Services)
```

---

## 🌍 **TEST SCENARIO 4: Country Selection**

### **Example 4.1: Test International Version**

**Step 1:** At the top of the page, find "Country & Language Selection"

**Step 2:** Select:
- **Country:** International (Default)
- **Language:** English

**Step 3:** Search for "coffee"

**Expected:** Standard international results

---

### **Example 4.2: Test Saudi Arabia Version (if seeded)**

**Step 1:** Select:
- **Country:** Saudi Arabia
- **Language:** English

**Step 2:** Search for "thobe"

**Expected:** Class 25 with high relevance (Saudi-specific)

**Step 3:** Search for "qahwa" (Arabic coffee)

**Expected:** Class 30 with high relevance (Saudi-specific)

---

## 🔍 **TEST SCENARIO 5: Class Details**

### **Example 5.1: View Class 30 Details**

**Step 1:** From search results or main page, click on **Class 30**

**Expected to see:**
- ✅ Class number and title
- ✅ Full description
- ✅ Common keywords
- ✅ Icon and color coding
- ✅ Products in database (if any)
- ✅ Statistics

**Step 2:** Look for the "Find Similar" button

**Step 3:** Click it for any product example

**Expected:** Redirects to product search with that item

---

## 📥 **TEST SCENARIO 6: Export Results**

### **Example 6.1: Export to CSV**

**Step 1:** After bulk upload, you're on results page

**Step 2:** Click "Export to Excel" button

**Expected:**
- CSV file downloads: `nice_classification_results.csv`
- Opens in Excel/Sheets
- Contains all products with their classifications

**File Structure:**
```csv
Product Name,Top Class,Top Class Title,All Suggested Classes
"Samsung Galaxy Phone",9,"Electronics & Software","Class 9; Class 38"
"Starbucks Coffee",30,"Coffee, Tea, Pastry","Class 30; Class 43"
```

---

## 🧪 **TEST SCENARIO 7: Edge Cases**

### **Example 7.1: Empty Rows**

Create Excel with empty rows:
```
Product Name
Mobile Phone
[empty row]
Coffee Maker
[empty row]
T-Shirt
```

**Expected:** System skips empty rows, processes 3 products ✅

---

### **Example 7.2: Special Characters**

Test products with special characters:
```
Product Name
Café au Lait
Men's T-Shirt
Women's Shoes
McDonald's Restaurant
L'Oréal Cosmetics
```

**Expected:** All handled correctly ✅

---

### **Example 7.3: Arabic Names**

If you selected Arabic language:
```
Product Name
قهوة
ملابس
هاتف
```

**Expected:** Searches work in Arabic ✅

---

## 🎯 **TEST SCENARIO 8: API Testing**

### **Example 8.1: Get All Classes**

**Command:**
```bash
curl "http://127.0.0.1:8000/nice-classification/api/all" | jq
```

**Expected:** JSON with all 45 classes

---

### **Example 8.2: Search via API**

**Command:**
```bash
curl "http://127.0.0.1:8000/nice-classification/api/search?keyword=coffee" | jq
```

**Expected:**
```json
{
  "success": true,
  "keyword": "coffee",
  "count": 1,
  "data": [
    {
      "number": 30,
      "title": "Coffee, Tea, Pastry",
      ...
    }
  ]
}
```

---

### **Example 8.3: Get Class Details via API**

**Command:**
```bash
curl "http://127.0.0.1:8000/nice-classification/api/class/25" | jq
```

**Expected:** JSON with Class 25 details

---

### **Example 8.4: Suggest Class via API**

**Command:**
```bash
curl -X POST "http://127.0.0.1:8000/nice-classification/api/suggest" \
  -H "Content-Type: application/json" \
  -d '{"product_name":"Mobile Phone"}' | jq
```

**Expected:**
```json
{
  "success": true,
  "product_name": "Mobile Phone",
  "suggestions": [
    {
      "number": 9,
      "title": "Electronics & Software",
      "score": 20
    }
  ]
}
```

---

## ✅ **QUICK VERIFICATION CHECKLIST**

Use this checklist to verify everything works:

### **Basic Functionality:**
- [ ] Main page loads
- [ ] Can browse all 45 classes
- [ ] Search for "sandwich" finds Class 30
- [ ] Search for "hat" finds Class 25
- [ ] Can switch between tabs (Single/Bulk)

### **Bulk Upload:**
- [ ] Template downloads successfully
- [ ] Can upload Excel file
- [ ] Results display correctly
- [ ] Can export to CSV
- [ ] Statistics show correct numbers

### **Country & Language:**
- [ ] Can select different countries
- [ ] Can select different languages
- [ ] Selection persists across pages

### **Class Details:**
- [ ] Can view individual class
- [ ] Keywords display correctly
- [ ] Products show (if any)
- [ ] Navigation works

### **Edge Cases:**
- [ ] Empty search handled
- [ ] Special characters work
- [ ] Very long names work
- [ ] Empty rows skipped

---

## 🐛 **TROUBLESHOOTING TEST ISSUES**

### **Issue: Template won't download**

**Fix:**
```bash
mkdir -p storage/app/temp
chmod 755 storage/app/temp
php artisan cache:clear
```

---

### **Issue: Upload fails**

**Fix:**
```bash
# Check file permissions
chmod 755 storage/app/temp

# Check PHP settings
php -i | grep upload_max_filesize
php -i | grep post_max_size

# Should be at least 10M
```

---

### **Issue: Search returns nothing**

**Fix:**
```bash
# Clear all caches
php artisan optimize:clear

# Test directly
php artisan tinker
> \App\Services\NiceClassificationService::searchClasses('sandwich');
```

---

## 📊 **SUCCESS CRITERIA**

Your system is working perfectly if:

✅ All searches return expected results  
✅ Bulk upload processes files correctly  
✅ Template downloads work  
✅ Export generates CSV files  
✅ Country selection changes results  
✅ API endpoints respond correctly  
✅ Edge cases handled gracefully  
✅ No errors in logs  

---

## 🎓 **REAL-WORLD TESTING SCENARIO**

### **Complete End-to-End Test:**

**Scenario:** You're a trademark attorney filing an application for a new restaurant chain.

**Step 1: Research Classes**
1. Go to Nice Classification
2. Search for "restaurant"
3. Note: Class 43 (Food Services)

**Step 2: Classify Products**
1. Client provides 20 product/service names
2. Create Excel with their items
3. Upload to bulk search
4. Review suggestions

**Step 3: Export Results**
1. Click "Export to Excel"
2. Review CSV file
3. Include in trademark application

**Step 4: Verify Individual Classes**
1. Click on Class 43 to see full details
2. Review other suggested classes
3. Make final decisions

**Time Saved:** ~2 hours vs manual classification! ⚡

---

## 🎉 **CONCLUSION**

Use these examples to thoroughly test the Nice Classification system. All features should work smoothly and handle edge cases gracefully.

**If all tests pass, your system is production-ready!** ✅

---

**Quick Test Command:**
```bash
# Run automated test suite
php test_nice_classification.php
```

**Expected:**
```
Total Tests:  38
✅ Passed:    38
Success Rate: 100%
```

---

**Happy Testing!** 🧪🚀

**Questions?** Check:
- `NICE_BULK_SEARCH_GUIDE.md` - Complete guide
- `NICE_PRODUCTION_READY.md` - Production summary
- `NICE_PRODUCTION_CHECKLIST.md` - Deployment checklist

