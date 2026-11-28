# Sample Excel Files - Complete Guide

## ✅ **Sample Excel Files Created!**

I've created downloadable sample Excel files with real data that will work with your Product Recogniser system.

---

## 📁 **Available Downloads**

### **Option 1: Professional Excel File (.xlsx)**
- **URL**: `http://127.0.0.1:8000/recogniser/download-page`
- **Features**: 
  - Professional formatting with headers
  - Styled borders and colors
  - 20 sample products
  - Auto-sized columns
  - Ready for immediate use

### **Option 2: Simple CSV File (.csv)**
- **URL**: `http://127.0.0.1:8000/sample_products.csv`
- **Features**:
  - Simple CSV format
  - Easy to edit in any text editor
  - Same 20 sample products
  - Compatible with Excel, LibreOffice, etc.

---

## 📊 **Sample Data Included**

The sample file contains **20 products** across different trademark classes:

| Product Name | Class | Product Number |
|--------------|-------|----------------|
| Abrading instruments [hand instruments] | 8 | AB001 |
| Hand tools and equipment | 8 | HT002 |
| Electronic devices | 9 | ED003 |
| Shampoo and hair care products | 3 | SH004 |
| Soap and cleaning products | 3 | SP005 |
| Perfume and fragrances | 3 | PF006 |
| Coffee and beverages | 30 | CF007 |
| Tea and herbal products | 30 | TE008 |
| Milk and dairy products | 29 | ML009 |
| Water and drinks | 32 | WT010 |
| Clothing and apparel | 25 | CL011 |
| Footwear and shoes | 25 | FW012 |
| Jewelry and accessories | 14 | JW013 |
| Cosmetics and beauty products | 3 | CM014 |
| Pharmaceutical products | 5 | PH015 |
| Food and nutrition | 29 | FD016 |
| Automotive parts | 12 | AP017 |
| Computer software | 9 | CS018 |
| Sports equipment | 28 | SE019 |
| Musical instruments | 15 | MI020 |

---

## 🔧 **How to Use**

### **Step 1: Download the Sample File**
1. Go to: `http://127.0.0.1:8000/recogniser/download-page`
2. Click **"Download Excel (.xlsx)"** or **"Download CSV (.csv)"**
3. Save the file to your computer

### **Step 2: Edit the File**
1. Open the downloaded file in Excel or LibreOffice
2. Replace the sample data with your actual products
3. Follow the exact format:
   - **Column A**: id (leave empty)
   - **Column B**: en (English product name)
   - **Column C**: number (product number - optional)
   - **Column D**: ar (Arabic product name - optional)
   - **Column E**: class (trademark class 1-45)

### **Step 3: Upload and Search**
1. Go to: `http://127.0.0.1:8000/recogniser/excel`
2. Upload your edited file
3. **Important**: Select **"Saudi Arabia"** as country
4. Set row range (e.g., 2 to 21 for 20 products)
5. Click "Search Similar Products"

---

## 📋 **File Format Requirements**

Your Excel file must follow this exact structure:

```
Row 1: Headers (id, en, number, ar, class)
Row 2: [empty, "Product Name", "Number", "Arabic Name", Class]
Row 3: [empty, "Another Product", "Number", "Arabic Name", Class]
...
```

### **Example:**
```
id,en,number,ar,class
,Abrading instruments [hand instruments],AB001,,8
,Hand tools and equipment,HT002,,8
,Electronic devices,ED003,,9
```

---

## ✅ **Expected Results**

When you upload the sample file and search, you should see:

### **High Similarity Results (≥85%):**
- **Abrading instruments [hand instruments]** → 100% match
- **Hand tools and equipment** → Similar products in class 8
- **Shampoo and hair care products** → Similar shampoos in class 3

### **Medium Similarity Results (60-84%):**
- Products with similar words or meanings
- Related products in the same class

### **Low Similarity Results (50-59%):**
- Products with some word overlap
- Products in related classes

---

## 🎯 **Testing the System**

### **Quick Test with Sample Data:**
1. Download the sample file
2. Upload it without editing (to test with known data)
3. Select "Saudi Arabia" as country
4. Set row range: 2 to 21
5. Enable "Exact Match" and "Fuzzy Match"
6. Click "Search Similar Products"

**Expected**: You should see results for most products, especially "Abrading instruments" which exists in the database.

---

## 🔍 **Troubleshooting**

### **Problem: No results found**
**Solutions:**
1. ✅ Make sure you selected "Saudi Arabia" as country
2. ✅ Check that your row range includes data rows (not just headers)
3. ✅ Verify your product names are not empty
4. ✅ Try enabling more search algorithms

### **Problem: File won't upload**
**Solutions:**
1. ✅ Use .xlsx, .xls, or .csv format
2. ✅ Keep file size under 10MB
3. ✅ Make sure file is not corrupted
4. ✅ Try the CSV version if Excel doesn't work

### **Problem: Wrong results**
**Solutions:**
1. ✅ Check that class numbers are correct (1-45)
2. ✅ Verify product names are in the right columns
3. ✅ Make sure you're not including header rows in the range

---

## 📈 **Advanced Usage**

### **Custom Product Data:**
Replace the sample data with your actual products:

```csv
id,en,number,ar,class
,My Product Name,MP001,اسم منتجي,3
,Another Product,AP002,منتج آخر,8
```

### **Mixed Language Products:**
You can include both English and Arabic names:

```csv
id,en,number,ar,class
,Shampoo,SH001,شامبو,3
,Soap,SP002,صابون,3
```

### **Products with Numbers:**
Include product numbers for better matching:

```csv
id,en,number,ar,class
,Product Name,PN-2024-001,,8
```

---

## 🎉 **Success Indicators**

You'll know the system is working when:

- ✅ **File uploads successfully** without errors
- ✅ **Results are displayed** with color-coded similarity
- ✅ **Similarity percentages** are shown (50%+)
- ✅ **Multiple results** are found for most products
- ✅ **PDF export** works for selected results

---

## 📞 **Support**

If you need help:
1. **Check the logs**: `storage/logs/laravel.log`
2. **Verify file format**: Compare with the sample files
3. **Test with sample data first**: Upload without editing to verify system works
4. **Use correct parameters**: Saudi Arabia country, proper row range

---

## 🚀 **Ready to Use!**

The sample Excel files are now available and ready for download. They contain real data that will work with your Product Recogniser system.

**Download Links:**
- **Excel File**: `http://127.0.0.1:8000/recogniser/download-page`
- **CSV File**: `http://127.0.0.1:8000/sample_products.csv`

**Happy Searching!** 🎉

---

**Version**: 1.0.0  
**Last Updated**: October 21, 2025  
**Status**: ✅ Ready for Use
