# Nice Classification - Bulk Product Search Guide

## 🚀 **Feature Overview**

The Bulk Product Search feature allows you to **upload an Excel file with multiple product names** and get **Nice Classification suggestions for all of them at once**!

---

## ✨ **Key Features**

✅ **Excel Upload** - Upload `.xlsx` or `.xls` files with up to 10MB  
✅ **Batch Processing** - Process hundreds of products in seconds  
✅ **Smart Suggestions** - Get top 5 class suggestions for each product  
✅ **Country-Specific** - Respects selected country version  
✅ **Multi-Language** - Works with English, Arabic, and more  
✅ **Visual Results** - Beautiful table with color-coded classes  
✅ **Export Options** - Download results as Excel or CSV  
✅ **Summary Statistics** - See distribution by class  
✅ **Sample Template** - Download ready-to-use Excel template  

---

## 📝 **How to Use**

### **Step 1: Access the Feature**

Navigate to:
```
http://your-domain/nice-classification
```

Click on the **"Bulk Search (Excel)"** tab.

### **Step 2: Download Template**

Click the **"Download Sample Excel Template"** button.

This gives you a pre-formatted Excel file with:
- Header row (Product Name)
- 10 sample products
- Instructions in a comment

### **Step 3: Prepare Your Data**

Open the template and:
1. **Keep the header row** (Row 1: "Product Name")
2. **Add your products** starting from Row 2
3. **One product per row** in Column A
4. **Save the file** as `.xlsx`

**Example:**
```
Row 1: Product Name
Row 2: Mobile Phone
Row 3: Coffee Maker
Row 4: T-Shirt
Row 5: Restaurant Services
```

### **Step 4: Upload & Process**

1. **Select Country** (optional) - Choose country-specific version
2. **Select Language** (optional) - Choose display language
3. **Choose File** - Click "Choose Excel file..." and select your file
4. **Upload** - Click "Upload & Analyze"

### **Step 5: View Results**

You'll see:
- **Statistics** - Total rows, processed, skipped
- **Results Table** - Each product with suggestions
- **Top Suggestion** - Best match for each product
- **All Suggestions** - Up to 5 suggested classes
- **Summary** - Products grouped by class

### **Step 6: Export Results**

Click:
- **"Export to Excel"** - Get CSV file with results
- **"Export to CSV"** - Same as Excel (CSV format)

---

## 📊 **Results Explained**

### **Results Table Columns:**

| Column | Description |
|--------|-------------|
| # | Row number |
| Product Name | Your product name from Excel |
| Top Suggestion | Best matching class (highest score) |
| All Suggestions | Up to 5 suggested classes |
| Actions | Link to view class details |

### **Suggestion Badges:**

- **Blue Badge** - Suggested class number
- **Hover** - See class title and score
- **Click** - Open class details in new tab

### **Summary by Class:**

Shows how many products belong to each class:
- **Class 9** - 3 products (Electronics)
- **Class 25** - 2 products (Clothing)
- **Class 30** - 1 product (Food)

---

## 💡 **Tips & Best Practices**

### **1. Product Names**

✅ **Good:**
- "Mobile Phone"
- "Cotton T-Shirt"
- "Restaurant Services"
- "Computer Software"

❌ **Avoid:**
- Empty rows
- Just numbers or codes
- Too generic ("Product 1")
- Very long descriptions (keep it concise)

### **2. File Format**

✅ **Correct:**
- `.xlsx` or `.xls` format
- Column A for product names
- Row 1 as header
- One product per row

❌ **Incorrect:**
- `.csv` format (use Excel)
- Multiple columns
- Products in different columns
- Merged cells

### **3. Country Selection**

- **International** - Standard classification
- **Saudi Arabia** - Includes traditional items (thobe, qahwa)
- **Your Country** - If country-specific version exists

### **4. Performance**

- ✅ Up to **500 products** - Fast (< 30 seconds)
- ⚠️ Up to **1000 products** - May take 1-2 minutes
- ❌ Over **1000 products** - Split into multiple files

---

## 🔍 **How Classification Works**

The system analyzes each product name and:

1. **Extracts Keywords** - Identifies key words
2. **Searches Classes** - Matches against class descriptions
3. **Calculates Score** - Ranks by relevance
4. **Returns Top 5** - Best matching classes

### **Scoring System:**

- **Keyword Match** - +10 points per matched keyword
- **Title Match** - +5 points if in class title
- **Multiple Matches** - Higher score = better match

### **Example:**

Product: **"Mobile Phone"**

Matches:
- **Class 9** (Electronics) - Score: 20
  - Keywords: phone, mobile, electronic
- **Class 38** (Telecommunications) - Score: 10
  - Keywords: phone, communication

**Result:** Class 9 is top suggestion

---

## 📋 **Excel Template Format**

### **Column Structure:**

```
| A              |
|----------------|
| Product Name   | ← Header (Row 1)
| Mobile Phone   | ← Data (Row 2+)
| Coffee Maker   |
| T-Shirt        |
```

### **Sample Template Content:**

```excel
A1: Product Name
A2: Mobile Phone
A3: Coffee Maker
A4: T-Shirt
A5: Laptop Computer
A6: Restaurant Services
A7: Legal Consultation
A8: Perfume
A9: Running Shoes
A10: Software Application
A11: Chocolate Bar
```

---

## 🎯 **Use Cases**

### **1. Trademark Registration**

Classify multiple products before filing trademark application:
- Upload list of goods/services
- Get suggested classes
- Include in application

### **2. IP Portfolio Management**

Analyze existing trademarks:
- Export product list from portfolio
- Upload to system
- Verify classifications

### **3. Competitor Analysis**

Understand competitor's product classifications:
- List competitor products
- Get class suggestions
- Compare with your portfolio

### **4. Market Research**

Classify products in a new market:
- Research local products
- Upload product names
- See distribution by class

---

## 🔧 **Technical Details**

### **File Limits:**

- **Max File Size:** 10 MB
- **Supported Formats:** .xlsx, .xls
- **Max Products:** ~1000 (recommended)

### **Processing:**

- **Speed:** ~50-100 products per second
- **Timeout:** 60 seconds max
- **Retry:** Auto-retry on temporary errors

### **Excel Library:**

Uses PHPSpreadsheet for:
- Reading Excel files
- Creating templates
- Processing data

---

## ⚠️ **Troubleshooting**

### **"Error processing file"**

**Possible Causes:**
- File is corrupted
- Wrong format (use .xlsx)
- File too large (> 10 MB)
- Empty file

**Solution:**
- Re-download template
- Copy data to new template
- Save as .xlsx format

### **"No suggestions found"**

**Possible Causes:**
- Product name too generic
- Typos in product name
- Product not in classification system

**Solution:**
- Use more specific names
- Check spelling
- Try different keywords

### **"Upload failed"**

**Possible Causes:**
- Network timeout
- File size too large
- Server error

**Solution:**
- Check internet connection
- Split into smaller files
- Try again

---

## 📤 **Export Features**

### **Export to Excel (CSV)**

Downloads a CSV file with:
- Product Name
- Top Class
- Top Class Title
- All Suggested Classes

**Format:**
```csv
"Product Name","Top Class","Top Class Title","All Suggested Classes"
"Mobile Phone",9,"Electronics & Software","Class 9; Class 38"
"Coffee Maker",11,"Lighting & Heating","Class 11"
```

### **Use Exported File:**

- Open in Excel/Google Sheets
- Filter by class
- Sort by product
- Import to other systems

---

## 🌍 **Country-Specific Results**

### **International Version:**

Standard Nice Classification (11th Edition)
- 45 classes
- International keywords
- English descriptions

### **Saudi Arabia Version:**

Customized for Saudi market:
- **Class 25** - Includes thobe, abaya, ghutra
- **Class 30** - Includes qahwa, dates, kunafa
- Both English and Arabic

### **Example:**

**Product:** "Thobe"

- **International:** May match Class 25 (Clothing)
- **Saudi Arabia:** Definitely matches Class 25 with high score

---

## 🎓 **Advanced Tips**

### **1. Batch by Category**

Group similar products in one file:
- Electronics batch
- Clothing batch  
- Food batch

**Benefits:** Easier to review, better organization

### **2. Use Descriptive Names**

Instead of:
- "Product A" ❌

Use:
- "Wireless Bluetooth Headphones" ✅

### **3. Check Multiple Countries**

Upload same file with different countries:
- International version
- Saudi Arabia version
- Compare results

### **4. Review Low Scores**

If suggestion score is low:
- Product name may be unclear
- Manually review class
- Consider multiple classes

---

## 📊 **API Integration** (Advanced)

You can also use the API for bulk search:

```bash
# Upload and process
curl -X POST http://your-domain/nice-classification/bulk-search \
  -F "excel_file=@products.xlsx" \
  -F "country_id=1" \
  -F "language=en"
```

**Response:** HTML page with results

---

## ✅ **Summary**

The Bulk Product Search feature:

1. **Saves Time** - Process hundreds of products at once
2. **Accurate** - Smart matching algorithm
3. **Flexible** - Works with any product type
4. **Visual** - Clear, color-coded results
5. **Exportable** - Download results for records
6. **Country-Aware** - Respects local variations

**Perfect for:**
- Trademark attorneys
- IP managers
- Business owners
- Market researchers

---

## 🎉 **Quick Start Checklist**

- [ ] Navigate to Nice Classification page
- [ ] Click "Bulk Search (Excel)" tab
- [ ] Download sample template
- [ ] Add your product names
- [ ] Upload the file
- [ ] Review results
- [ ] Export if needed
- [ ] Done! 🎊

---

**Need Help?**  
- Check `NICE_CLASSIFICATION_COUNTRY_GUIDE.md` for country-specific info
- Check `NICE_CLASSIFICATION_SETUP.md` for setup instructions

**Version:** 2.1.0  
**Last Updated:** October 23, 2025  
**Author:** AIPT Development Team

