# 📊 Patent Data Excel Import Guide

## Overview

The Patent Module includes a comprehensive Excel import feature that allows you to bulk import patent applications, designs, copyrights, and utility models from an Excel spreadsheet.

---

## 🚀 Quick Start

### Step 1: Access the Import Feature

1. Navigate to **Patent Applications** page: `/patents/applications`
2. Click the **"Import"** button (green button with file icon)
3. The import modal will open

### Step 2: Download the Template

1. In the import modal, click **"Download Excel Template"**
2. Or use the **"Templete Excel"** button on the main page
3. The template file (`patent_template.xlsx`) will be downloaded

### Step 3: Fill in Your Data

Open the downloaded template and fill in your patent data following the column structure.

### Step 4: Upload and Import

1. Select your filled Excel file
2. Choose the country for all imported records
3. Click **"Upload & Import"**
4. Wait for the success message

---

## 📋 Excel Template Format

### Required Columns

The Excel template must have the following structure (column positions are important):

| Column | Header | Description | Required |
|--------|--------|-------------|----------|
| A | (Any) | Reserved/Unused | No |
| B | (Any) | Route | No |
| C | (Any) | Reserved/Unused | No |
| D | (Any) | Service Type | No |
| E | (Any) | Client Reference | No |
| F | (Any) | AIPT Reference | No |
| G | (Any) | Application Title | No |
| **H** | **pct no** | PCT Application Number | **Yes** |
| I | (Any) | PCT Date | No |
| J | (Any) | Filing Date | No |
| **K** | **filing no** | Country Filing Number | **Yes** |
| L | (Any) | Reserved/Unused | No |
| M | (Any) | Associate Name | No |
| N | (Any) | Clients (comma-separated) | No |
| O | (Any) | Applicants (comma-separated) | No |
| P | (Any) | Procedure Name | No |
| **Q** | **status** | Method/Status Name | **Yes** |

### Column Details

#### Column H: PCT No (Required)
- PCT application number
- Used to identify existing applications
- If PCT number exists, the system will add country details to existing application
- If PCT number is new, a new application will be created

#### Column K: Filing No (Required)
- Country-specific filing number
- Must be unique per country for each application

#### Column Q: Status (Required)
- Method/Status name
- Must match an existing method in the system
- Used to determine the application method/status

### Optional Columns

#### Column B: Route
- Values: Validation, PCT, Regular, Local, Other
- Application route type

#### Column D: Service Type
- Service category name
- If doesn't exist, will be created automatically

#### Column E: Client Reference
- Client's reference number
- Stored in country details

#### Column F: AIPT Reference
- Internal AIPT reference number
- Stored in country details

#### Column G: Application Title
- Patent application title
- Required for new applications

#### Column I: PCT Date
- PCT filing date
- Format: Any date format (Excel will auto-convert)
- Examples: `2024-01-15`, `01/15/2024`, `15-Jan-2024`

#### Column J: Filing Date
- Country filing date
- Format: Any date format (Excel will auto-convert)

#### Column M: Associate Name
- Foreign associate name
- If doesn't exist, will be created automatically
- Multiple associates: comma-separated

#### Column N: Clients
- Client names (comma-separated)
- Example: `Client A, Client B, Client C`
- If client doesn't exist, will be created automatically

#### Column O: Applicants
- Applicant/Inventor names (comma-separated)
- Example: `John Doe, Jane Smith`
- Must match existing applicants in the system

#### Column P: Procedure Name
- Procedure type name
- Must match existing procedure in the system

---

## 📝 Data Format Guidelines

### Date Formats

The system accepts various date formats:
- `YYYY-MM-DD` (e.g., `2024-01-15`)
- `MM/DD/YYYY` (e.g., `01/15/2024`)
- `DD-MM-YYYY` (e.g., `15-01-2024`)
- Excel serial dates (automatically converted)

**Note:** Empty dates are allowed and will be stored as NULL.

### Comma-Separated Values

For columns that accept multiple values (Clients, Applicants, Associates):
- Use comma (`,`) to separate values
- Example: `Client A, Client B, Client C`
- Spaces around commas are automatically trimmed

### Case Sensitivity

- Column headers are **case-insensitive** (e.g., `PCT NO`, `pct no`, `Pct No` all work)
- Method names, Procedure names, Service types are **case-sensitive** (must match exactly)
- Client names, Applicant names, Associate names are **case-sensitive**

---

## 🔄 Import Logic

### New Application Creation

If the **PCT No** doesn't exist in the system:
1. New patent application is created in `pt_patent_tkts`
2. Country details are added to `pt_country_details_tkts`
3. Relationships are created:
   - Clients (if provided)
   - Applicants (if provided)
   - Associates (if provided)
   - Service types (if provided)
4. Country link is added to `pt_country_fks`
5. History record is created

### Existing Application Update

If the **PCT No** already exists:
1. System finds the existing application
2. Checks if country link exists (if not, creates it)
3. Checks if country details exist for this filing number
4. If country details don't exist, creates new country details record
5. Associates are linked if provided

**Important:** The system will NOT update existing application data, only add new country-specific details.

---

## ⚠️ Validation & Error Handling

### File Validation

- **File Type:** Only `.xlsx`, `.xls`, and `.csv` files are accepted
- **File Size:** Recommended max 10MB
- **Header Validation:** Must have correct headers in columns H, K, and Q

### Common Errors

#### 1. "Invalid Excel file format"
**Cause:** Missing or incorrect column headers
**Solution:** 
- Download the template again
- Ensure columns H, K, and Q have headers: `pct no`, `filing no`, `status`
- Check for typos or extra spaces

#### 2. "Country not found"
**Cause:** Invalid country_id selected
**Solution:** Select a valid country from the dropdown

#### 3. "Method not found"
**Cause:** Status/Method name in column Q doesn't exist
**Solution:**
- Check existing methods in the system
- Ensure exact spelling and case match
- Create the method first if it doesn't exist

#### 4. "Procedure not found"
**Cause:** Procedure name in column P doesn't exist
**Solution:**
- Check existing procedures in the system
- Ensure exact spelling and case match
- Create the procedure first if it doesn't exist

### Data Validation

- **PCT No:** Can be empty, but recommended for tracking
- **Filing No:** Required for country details
- **Application Title:** Required for new applications
- **Dates:** Invalid dates will be stored as NULL

---

## 📊 Import Process Details

### Automatic Data Creation

The system automatically creates missing records:

1. **Clients:** If client name doesn't exist, creates new client
2. **Associates:** If associate name doesn't exist, creates new associate
3. **Service Types:** If service type doesn't exist, creates new service type

### Relationship Handling

- **Many-to-Many Relationships:** 
  - Clients: Multiple clients per application (comma-separated)
  - Applicants: Multiple applicants per application (comma-separated)
  - Associates: Multiple associates per application (comma-separated)

- **Country Assignment:**
  - All imported records are assigned to the selected country
  - Country is linked to the application via `pt_country_fks`

### Transaction Safety

- All imports are wrapped in database transactions
- If an error occurs, all changes are rolled back
- Partial imports are prevented

---

## 🎯 Best Practices

### Before Importing

1. **Backup Data:** Always backup your database before bulk imports
2. **Test with Small File:** Test with 5-10 records first
3. **Verify Master Data:** Ensure methods, procedures exist in the system
4. **Check Template:** Use the downloaded template, don't create your own

### During Import

1. **Select Correct Country:** Double-check the country selection
2. **Review Data:** Check for typos, missing required fields
3. **Date Formats:** Use consistent date formats
4. **Naming Consistency:** Use consistent naming for methods, procedures

### After Import

1. **Verify Records:** Check that all records were imported correctly
2. **Review Relationships:** Verify clients, applicants, associates are linked
3. **Check Country Details:** Ensure country-specific data is correct
4. **Review History:** Check that history records were created

---

## 📈 Import Statistics

After successful import, you'll see:
- Success message with country name
- All imported records are immediately visible in the applications list
- History records show "Created to ticket" for each new application

---

## 🔍 Troubleshooting

### Import Not Working

1. **Check File Format:**
   - Ensure file is `.xlsx` or `.xls`
   - Open file and verify it's not corrupted

2. **Check Headers:**
   - Open Excel file
   - Verify row 1 has correct headers in columns H, K, Q
   - Headers should be: `pct no`, `filing no`, `status`

3. **Check Permissions:**
   - Ensure you're logged in
   - Verify file upload permissions

4. **Check Server Logs:**
   - Review Laravel logs for detailed error messages
   - Check PHP error logs

### Data Not Appearing

1. **Refresh Page:** Refresh the applications list
2. **Check Filters:** Clear any active filters
3. **Verify Country:** Check if records are filtered by country
4. **Database Check:** Verify records in database directly

### Partial Import

If only some records imported:
1. Check error messages in the response
2. Review the Excel file for problematic rows
3. Fix issues and re-import only the failed records
4. Check server logs for detailed errors

---

## 📞 Support

### Common Questions

**Q: Can I import multiple countries in one file?**
A: No, each import is for one country. Import multiple times with different country selections.

**Q: What happens if I import the same PCT number twice?**
A: The system will add country details to the existing application, not create a duplicate.

**Q: Can I update existing applications via import?**
A: No, import only creates new applications or adds country details. Use the edit form to update existing records.

**Q: How many records can I import at once?**
A: There's no hard limit, but recommended max is 1000 records per file for performance.

**Q: Can I import designs, copyrights, or utility models?**
A: Currently, the import is designed for patents. Use the manual forms for other entity types.

---

## 🔗 Related Documentation

- [Patent Module Comprehensive Analysis](../PATENT_MODULE_COMPREHENSIVE_ANALYSIS.md)
- [Patent Module Quick Reference](../PATENT_MODULE_QUICK_REFERENCE.md)
- [Application Controller Documentation](../Http/Controllers/ApplicationController.php)

---

## 📝 Example Excel Row

Here's an example of a correctly formatted row:

| A | B | C | D | E | F | G | H | I | J | K | L | M | N | O | P | Q |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| | PCT | | Patent Filing | REF001 | AIPT001 | New Invention | PCT/US2024/001 | 2024-01-15 | 2024-02-01 | US2024001 | | ABC Associates | Client A, Client B | John Doe, Jane Smith | Standard | Active |

**Key Points:**
- Column H: `PCT/US2024/001` (PCT No)
- Column K: `US2024001` (Filing No)
- Column Q: `Active` (Status/Method)
- Other columns are optional but recommended

---

**Last Updated:** December 2024  
**Version:** 1.0  
**Module:** Patent


