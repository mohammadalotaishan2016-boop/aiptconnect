# 🚀 Excel Import - Quick Start Guide

## ⚡ **5-Minute Quick Start**

### **Official Fees Import**

```
1. Go to: /fee-management/official-fees
2. Click: "Import" (green button)
3. Click: "Download Import Template"
4. Open template in Excel
5. Fill your data (minimum: fee_type_code, base_amount)
6. Save file
7. Upload file
8. Click: "Import Official Fees"
9. Done! ✅
```

### **Attorney Fees Import**

```
1. Go to: /fee-management/attorney-fees
2. Click: "Import" (green button)
3. Click: "Download Import Template"
4. Open template in Excel
5. Fill your data (minimum: fee_type_code, base_amount)
6. Save file
7. Upload file
8. Click: "Import Attorney Fees"
9. Done! ✅
```

---

## 📋 **Minimum Required Columns**

### Official Fees:
```
fee_type_code    | TM-FILING, PT-FILING, etc.
base_amount      | 1000.00, 2500.50, etc.
```

### Attorney Fees:
```
fee_type_code    | TM-SEARCH, PT-DRAFTING, etc.
base_amount      | 2000.00, 15000.00, etc.
```

**That's it!** Everything else is optional.

---

## ✅ **Optional But Recommended Columns**

```
country_code     | SA, US, GB (2 letters)
currency         | SAR, USD, EUR (3 letters)
exchange_rate    | 1.00, 3.75, 4.06
status           | draft, active
effective_from   | 2025-01-01
```

---

## 🎯 **Quick Examples**

### Example 1: Simple Official Fee
```excel
fee_type_code | base_amount | currency | country_code
TM-FILING     | 1000.00     | SAR      | SA
```

### Example 2: Simple Attorney Fee
```excel
fee_type_code | base_amount | currency | service_tier
TM-SEARCH     | 2000.00     | SAR      | Standard
```

### Example 3: Hourly Attorney Fee
```excel
fee_type_code | pricing_model | hourly_rate | estimated_hours | currency
LS-CONSULT    | hourly        | 500.00      | 1               | SAR
```

---

## ⚠️ **Common Mistakes to Avoid**

❌ **Wrong**: Typo in fee_type_code  
✅ **Right**: Use exact codes from fee types list

❌ **Wrong**: Country name instead of code  
✅ **Right**: Use 2-letter codes (SA not Saudi Arabia)

❌ **Wrong**: Currency symbol ($, £)  
✅ **Right**: Use currency code (USD, GBP)

❌ **Wrong**: Date format DD/MM/YYYY  
✅ **Right**: Use YYYY-MM-DD format

❌ **Wrong**: Negative amounts  
✅ **Right**: Positive numbers only

---

## 🔗 **Quick Links**

| Action | URL |
|--------|-----|
| Official Fees Import | `/fee-management/official-fees/import` |
| Attorney Fees Import | `/fee-management/attorney-fees/import` |
| Official Fees Template | `/fee-management/official-fees/template` |
| Attorney Fees Template | `/fee-management/attorney-fees/template` |
| Official Fees Export | `/fee-management/official-fees/export` |
| Attorney Fees Export | `/fee-management/attorney-fees/export` |

---

## 📝 **Import Checklist**

- [ ] Download template
- [ ] Open in Excel
- [ ] Add your data
- [ ] Save file as XLSX
- [ ] Go to import page
- [ ] Upload file
- [ ] Click import button
- [ ] Check results
- [ ] Verify in fees list

---

## 🆘 **Need Help?**

1. **Download the template first** - It shows exactly what you need
2. **Start with 2-3 rows** - Test before bulk import
3. **Check error messages** - They tell you exactly what's wrong
4. **Read full guide** - See `EXCEL_IMPORT_EXPORT_GUIDE.md`

---

## ⚡ **Pro Tips**

💡 **Tip 1**: Always download and use the template  
💡 **Tip 2**: Import as "draft" first, then approve  
💡 **Tip 3**: Keep your original Excel files for reference  
💡 **Tip 4**: Test with small files before large imports  
💡 **Tip 5**: Create fee types before importing fees  

---

**That's it! You're ready to import fees! 🎉**

For detailed information, see: `EXCEL_IMPORT_EXPORT_GUIDE.md`

