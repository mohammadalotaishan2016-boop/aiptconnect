# AIPT Reference - User Guide

## 📋 What is AIPT Reference?

**AIPT Reference** is a unique internal reference number used to identify and track patent transactions within the AIPT system. It serves as an important identifier that helps you:

- **Track transactions** - Quickly find and reference specific transactions
- **Organize records** - Maintain consistent identification across the system
- **Link related items** - Connect transactions to their parent patent applications
- **Generate reports** - Filter and search transactions by reference number

---

## 🎯 Where is AIPT Reference Used?

The AIPT Reference field appears in several places:

1. **Creating New Transactions** - When adding a new transaction for a patent
2. **Transaction Lists** - Displayed in transaction tables and reports
3. **Transaction Details** - Shown in transaction view and edit pages
4. **Search & Filters** - Used to search and filter transactions

---

## ✏️ How to Use AIPT Reference When Creating a Transaction

### Step-by-Step Guide

1. **Navigate to Create Transaction Page**
   - Go to: `http://127.0.0.1:8000/patents/transactions/patent/{patentId}/create`
   - Or click "Add Transaction" from the patent transactions list

2. **Locate the AIPT Reference Field**
   - The field is located in the first row of the form
   - It's marked with a red asterisk (*) indicating it's required

3. **Enter or Edit the Reference**
   - The field is **pre-filled** with the AIPT Reference from the parent patent application
   - You can **edit** this value if needed for this specific transaction
   - Enter a unique reference number (e.g., `AIPT-PT-2025-001`, `PT-1024-TX-001`)

4. **Complete the Form**
   - Fill in all other required fields
   - Click "Create Transaction" to save

---

## 💡 Best Practices

### ✅ Do's

- **Use consistent format** - Follow your organization's naming convention
- **Make it unique** - Ensure each transaction has a distinct reference
- **Keep it readable** - Use clear, meaningful reference numbers
- **Include context** - Consider including patent ID or transaction type in the reference

### ❌ Don'ts

- **Don't leave it empty** - This field is required
- **Don't use special characters** - Avoid characters that might cause issues in URLs or databases
- **Don't duplicate references** - Each transaction should have a unique reference

---

## 📝 Example Reference Formats

Here are some common reference formats you might use:

### Format 1: Simple Sequential
```
AIPT-PT-1024-001
AIPT-PT-1024-002
AIPT-PT-1024-003
```

### Format 2: With Transaction Type
```
PT-1024-FILING-001
PT-1024-ANNUAL-001
PT-1024-RENEWAL-001
```

### Format 3: With Date
```
AIPT-2025-01-15-001
AIPT-2025-01-15-002
```

### Format 4: With Country Code
```
PT-1024-US-001
PT-1024-EU-001
PT-1024-EG-001
```

---

## 🔍 Finding Transactions by AIPT Reference

You can search for transactions using the AIPT Reference in several ways:

1. **Transaction List Search**
   - Use the search box in the transactions list
   - Enter the AIPT Reference to filter results

2. **Reports**
   - Filter reports by AIPT Reference
   - Export transactions by reference number

3. **Advanced Search**
   - Use the advanced search feature
   - Select "AIPT Reference" as the search field

---

## ❓ Frequently Asked Questions

### Q: Can I change the AIPT Reference after creating a transaction?
**A:** Yes, you can edit the AIPT Reference when editing a transaction, but it's recommended to keep it consistent for tracking purposes.

### Q: What happens if I leave the AIPT Reference empty?
**A:** The system will not allow you to save the transaction. The field is required and must be filled in.

### Q: Can two transactions have the same AIPT Reference?
**A:** Technically yes, but it's not recommended as it can cause confusion when tracking transactions. Each transaction should ideally have a unique reference.

### Q: Is the AIPT Reference the same as the Patent Application Reference?
**A:** The AIPT Reference for a transaction is pre-filled from the parent patent's AIPT Reference, but you can modify it for the transaction. They can be the same or different depending on your needs.

### Q: How long can the AIPT Reference be?
**A:** The AIPT Reference can be up to 255 characters long, but it's recommended to keep it concise and meaningful.

---

## 🆘 Troubleshooting

### Problem: Field is not editable
**Solution:** Make sure you're on the create page and not viewing a read-only page. The field should be editable when creating a new transaction.

### Problem: Reference is too long
**Solution:** Keep your reference under 255 characters. Consider using abbreviations or shorter codes.

### Problem: Can't find a transaction by reference
**Solution:** 
- Check for typos in the reference
- Try using partial matches in the search
- Verify the reference was saved correctly

---

## 📞 Need Help?

If you encounter any issues or have questions about using the AIPT Reference field:

1. Check this guide first
2. Contact your system administrator
3. Review the transaction history for similar references
4. Check the patent application details for the original reference

---

## 📚 Related Documentation

- [Patent Transactions Guide](./PATENT_TRANSACTIONS_README.md)
- [Patent Module Quick Reference](./PATENT_MODULE_QUICK_REFERENCE.md)
- [Transaction Reports Guide](./PATENT_MODULE_COMPREHENSIVE_ANALYSIS.md)

---

**Last Updated:** January 2025  
**Version:** 1.0

