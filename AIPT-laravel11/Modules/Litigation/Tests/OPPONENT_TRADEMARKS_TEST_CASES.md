# Opponent Trademarks - Comprehensive Test Cases

This document lists all test cases for the Opponent Trademarks CRUD functionality in the Litigation module.

## Test Coverage Summary

- **Feature Tests**: 80+ test cases
- **Unit Tests**: 20+ test cases
- **Total Test Cases**: 100+ test cases

---

## 1. INDEX PAGE TESTS

### 1.1 Access Control
- ✅ User can view opponent trademarks index page
- ✅ Unauthenticated user cannot view index
- ✅ User without permission cannot view index (403 error)

### 1.2 Data Display
- ✅ Index page shows opponent trademarks list
- ✅ Index page displays logo column correctly
- ✅ Index page shows all required columns

### 1.3 Filtering
- ✅ Index page supports search filtering by opponent name
- ✅ Index page supports search filtering by reference
- ✅ Index page supports search filtering by filing number
- ✅ Index page supports case filtering
- ✅ Multiple filters can be combined

### 1.4 Pagination
- ✅ Index page paginates results (15 per page)
- ✅ Pagination links work correctly

---

## 2. CREATE TESTS

### 2.1 Access Control
- ✅ User can view create opponent trademark page
- ✅ Unauthenticated user cannot access create page
- ✅ User without permission cannot create (403 error)

### 2.2 Form Validation
- ✅ Opponent name is required
- ✅ Opponent name must be a string
- ✅ Reference is optional
- ✅ Case ID must exist if provided
- ✅ Client ID must exist if provided
- ✅ Country ID must exist if provided
- ✅ Methode ID must exist if provided
- ✅ Procedure ID must exist if provided
- ✅ Assigned to (user ID) must exist if provided
- ✅ Filing date must be valid date format
- ✅ Next hearing date must be valid date format
- ✅ Renewal date must be valid date format

### 2.3 Data Creation
- ✅ User can create opponent trademark with required fields only
- ✅ User can create opponent trademark with all fields
- ✅ Created trademark appears in database
- ✅ Created trademark appears in index page
- ✅ Success message is displayed after creation

### 2.4 File Uploads
- ✅ User can upload logo when creating
- ✅ Logo is saved to correct directory (OpponentImages)
- ✅ Logo filename is generated correctly (UUID format)
- ✅ Logo must be valid image file
- ✅ Logo size must be within limit (2MB)
- ✅ User can upload document when creating
- ✅ Document is saved to storage/app/public
- ✅ Document size must be within limit (5MB)
- ✅ Old logo is deleted when replaced

### 2.5 Relationships
- ✅ Trademark is linked to case correctly
- ✅ Trademark is linked to client correctly
- ✅ Trademark is linked to country correctly
- ✅ Trademark is linked to methode correctly
- ✅ Trademark is linked to procedure correctly
- ✅ Trademark is linked to associate correctly
- ✅ Trademark is linked to assigned user correctly

---

## 3. SHOW TESTS

### 3.1 Access Control
- ✅ User can view opponent trademark details
- ✅ Unauthenticated user cannot view details
- ✅ User without permission cannot view (403 error)

### 3.2 Data Display
- ✅ Show page displays all trademark information
- ✅ Show page displays logo if exists
- ✅ Show page displays "N/A" if logo doesn't exist
- ✅ Show page displays document link if exists
- ✅ Show page displays "N/A" if document doesn't exist
- ✅ Show page displays related case information
- ✅ Show page displays all relationships correctly

### 3.3 Edge Cases
- ✅ Show page works for trademark without case
- ✅ Show page works for trademark without logo
- ✅ Show page works for trademark without document
- ✅ Show page handles null values gracefully

### 3.4 Error Handling
- ✅ User cannot view nonexistent trademark (404 error)

---

## 4. EDIT TESTS

### 4.1 Access Control
- ✅ User can view edit opponent trademark page
- ✅ Unauthenticated user cannot access edit page
- ✅ User without permission cannot edit (403 error)

### 4.2 Form Display
- ✅ Edit page pre-fills all existing data
- ✅ Edit page shows current logo preview
- ✅ Edit page shows current document link
- ✅ Edit page displays history tab
- ✅ Edit page shows all history entries

### 4.3 Data Update
- ✅ User can update opponent trademark
- ✅ Updated data is saved to database
- ✅ Success message is displayed after update
- ✅ All fields can be updated
- ✅ Partial updates work (only some fields)

### 4.4 File Updates
- ✅ User can replace logo when updating
- ✅ Old logo is deleted when new one is uploaded
- ✅ Logo preview updates after upload
- ✅ User can replace document when updating
- ✅ Old document is deleted when new one is uploaded
- ✅ Updating without changing logo preserves existing logo
- ✅ Updating without changing document preserves existing document

### 4.5 Validation on Update
- ✅ Opponent name is still required on update
- ✅ All validation rules apply on update
- ✅ Foreign key validations apply on update

---

## 5. DELETE TESTS

### 5.1 Soft Delete
- ✅ User can soft delete opponent trademark
- ✅ Soft deleted trademark doesn't appear in index
- ✅ Soft deleted trademark appears in trashed list
- ✅ Soft deleted trademark can be restored
- ✅ Soft deleted trademark relationships are preserved
- ✅ Soft deleted trademark histories are also soft deleted

### 5.2 Trashed View
- ✅ User can view trashed opponent trademarks
- ✅ Trashed page shows only soft deleted items
- ✅ Trashed page supports pagination

### 5.3 Restore
- ✅ User can restore soft deleted trademark
- ✅ Restored trademark appears in index again
- ✅ Restored trademark relationships are intact
- ✅ Success message is displayed after restore

### 5.4 Permanent Delete
- ✅ User can permanently delete trademark
- ✅ Permanently deleted trademark is removed from database
- ✅ Logo file is deleted when trademark is permanently deleted
- ✅ Document file is deleted when trademark is permanently deleted
- ✅ History entries are deleted when trademark is permanently deleted
- ✅ Cannot restore permanently deleted trademark

### 5.5 Access Control
- ✅ User without delete permission cannot delete (403 error)
- ✅ Unauthenticated user cannot delete

---

## 6. HISTORY TESTS

### 6.1 Adding History
- ✅ User can add history entry
- ✅ History entry is saved to database
- ✅ History entry is linked to trademark
- ✅ History entry records user who added it
- ✅ History entry can have type
- ✅ History entry can have status
- ✅ History entry can have comment
- ✅ History entry can have attachment
- ✅ History entry without attachment still works

### 6.2 History Display
- ✅ History entries are displayed in edit page
- ✅ History entries show in chronological order
- ✅ History entries show author name
- ✅ History entries show creation date/time
- ✅ History entries show attachment link if exists

### 6.3 History Attachments
- ✅ User can upload attachment with history entry
- ✅ Attachment is saved to storage
- ✅ Attachment link is accessible
- ✅ Attachment size must be within limit (5MB)

### 6.4 History Relationships
- ✅ History belongs to opponent trademark
- ✅ History belongs to author (user)
- ✅ History is soft deleted when trademark is deleted

---

## 7. RELATIONSHIPS TESTS

### 7.1 Case Relationship
- ✅ Trademark belongs to case
- ✅ Trademark can exist without case (nullable)
- ✅ Case relationship returns correct case
- ✅ Deleting case deletes related trademarks (cascade)

### 7.2 Client Relationship
- ✅ Trademark belongs to client
- ✅ Trademark can exist without client (nullable)
- ✅ Client relationship returns correct client

### 7.3 Country Relationship
- ✅ Trademark belongs to country
- ✅ Trademark can exist without country (nullable)
- ✅ Country relationship returns correct country

### 7.4 Methode Relationship
- ✅ Trademark belongs to methode
- ✅ Trademark can exist without methode (nullable)
- ✅ Methode relationship returns correct methode

### 7.5 Procedure Relationship
- ✅ Trademark belongs to procedure
- ✅ Trademark can exist without procedure (nullable)
- ✅ Procedure relationship returns correct procedure

### 7.6 Associate Relationship
- ✅ Trademark belongs to associate
- ✅ Trademark can exist without associate (nullable)
- ✅ Associate relationship returns correct associate

### 7.7 Assignee Relationship
- ✅ Trademark belongs to assigned user
- ✅ Trademark can exist without assignee (nullable)
- ✅ Assignee relationship returns correct user

### 7.8 Histories Relationship
- ✅ Trademark has many histories
- ✅ Histories relationship returns collection
- ✅ Histories are ordered correctly

### 7.9 Related Trademark Relationship
- ✅ Trademark can belong to related trademark (TradeMarkTicket)
- ✅ Related trademark relationship works correctly

---

## 8. REPORTS TESTS

### 8.1 Report Select Page
- ✅ User can access report select page
- ✅ Report select page displays all filter options
- ✅ Report select page has correct form fields

### 8.2 Report Filtering
- ✅ Report filters by country
- ✅ Report filters by client
- ✅ Report filters by methode (status)
- ✅ Report filters by assigned user
- ✅ Report filters by procedure
- ✅ Report filters by related case
- ✅ Multiple filters can be combined
- ✅ All filters option shows all records

### 8.3 Report Date Filters
- ✅ Report filters by filing date range
- ✅ Report filters by creation date range
- ✅ Date range filters work correctly
- ✅ Invalid date ranges are handled

### 8.4 Report Search
- ✅ Report searches by opponent name
- ✅ Report searches by reference
- ✅ Report searches by filing number
- ✅ Search is case-insensitive
- ✅ Search supports partial matches
- ✅ Search can be combined with filters

### 8.5 Report Results
- ✅ Report results page displays correctly
- ✅ Report results show all required columns
- ✅ Report results are paginated (15 per page)
- ✅ Report results show total count
- ✅ Report results can be sorted
- ✅ Empty results show appropriate message

### 8.6 Report Access Control
- ✅ Unauthenticated user cannot access reports
- ✅ User without permission cannot access reports

---

## 9. VALIDATION TESTS

### 9.1 Required Fields
- ✅ Opponent name is required
- ✅ Other fields are optional

### 9.2 Field Types
- ✅ String fields accept text
- ✅ Date fields accept valid dates
- ✅ Integer fields accept numbers
- ✅ Foreign keys accept valid IDs

### 9.3 Field Lengths
- ✅ String fields respect max length
- ✅ Text fields can be long

### 9.4 File Validations
- ✅ Logo must be image file
- ✅ Logo size limit (2MB)
- ✅ Document size limit (5MB)
- ✅ Invalid file types are rejected

### 9.5 Foreign Key Validations
- ✅ Case ID must exist if provided
- ✅ Client ID must exist if provided
- ✅ Country ID must exist if provided
- ✅ Methode ID must exist if provided
- ✅ Procedure ID must exist if provided
- ✅ Associate ID must exist if provided
- ✅ Assigned user ID must exist if provided
- ✅ Related trademark ID must exist if provided

---

## 10. PERMISSIONS TESTS

### 10.1 Permission Checks
- ✅ List permission required for index
- ✅ View permission required for show
- ✅ Create permission required for create/store
- ✅ Edit permission required for edit/update
- ✅ Delete permission required for delete/restore/forceDelete

### 10.2 SuperAdmin Access
- ✅ SuperAdmin can access all actions
- ✅ SuperAdmin bypasses permission checks

### 10.3 Permission Middleware
- ✅ Permission middleware is applied correctly
- ✅ Unauthorized access returns 403

---

## 11. FILE HANDLING TESTS

### 11.1 Logo Handling
- ✅ Logo is saved to OpponentImages directory
- ✅ Logo filename uses UUID format
- ✅ Logo file extension is preserved
- ✅ Old logo is deleted when replaced
- ✅ Logo is deleted when trademark is permanently deleted
- ✅ Logo path is stored in database
- ✅ Logo URL is generated correctly

### 11.2 Document Handling
- ✅ Document is saved to storage/app/public
- ✅ Document path is stored in database
- ✅ Document URL is generated correctly
- ✅ Old document is deleted when replaced
- ✅ Document is deleted when trademark is permanently deleted

### 11.3 File Path Resolution
- ✅ Logo path resolves from OpponentImages
- ✅ Logo path falls back to TradeMarksLogo
- ✅ Document path resolves from storage
- ✅ Missing files are handled gracefully

---

## 12. EDGE CASES

### 12.1 Null Values
- ✅ Trademark can be created without optional fields
- ✅ Null relationships are handled correctly
- ✅ Null dates are handled correctly
- ✅ Null strings are handled correctly

### 12.2 Empty Data
- ✅ Empty search returns all results
- ✅ Empty filters return all results
- ✅ Empty results show appropriate message

### 12.3 Special Characters
- ✅ Special characters in opponent name work
- ✅ Special characters in reference work
- ✅ Special characters in comments work

### 12.4 Large Data
- ✅ Large descriptions are handled
- ✅ Large comments are handled
- ✅ Large meta JSON is handled

### 12.5 Concurrent Operations
- ✅ Multiple users can create simultaneously
- ✅ Multiple users can update simultaneously
- ✅ Soft delete doesn't conflict with updates

---

## 13. INTEGRATION TESTS

### 13.1 Case Integration
- ✅ Trademark appears in case edit page
- ✅ Trademark can be created from case page
- ✅ Trademark is linked to case correctly

### 13.2 Dashboard Integration
- ✅ Trademark data appears in dashboard if applicable
- ✅ Dashboard filters work with trademarks

### 13.3 Sidebar Integration
- ✅ Sidebar links work correctly
- ✅ Reports link is accessible

---

## 14. PERFORMANCE TESTS

### 14.1 Query Performance
- ✅ Index page loads quickly with many records
- ✅ Eager loading prevents N+1 queries
- ✅ Report queries are optimized

### 14.2 Pagination Performance
- ✅ Pagination works with large datasets
- ✅ Pagination doesn't load all records

---

## 15. SECURITY TESTS

### 15.1 Authentication
- ✅ All routes require authentication
- ✅ Unauthenticated users are redirected to login

### 15.2 Authorization
- ✅ Permission checks are enforced
- ✅ Users can only access allowed actions

### 15.3 File Upload Security
- ✅ Only allowed file types are accepted
- ✅ File size limits are enforced
- ✅ Malicious files are rejected

### 15.4 SQL Injection
- ✅ User input is properly escaped
- ✅ Query parameters are bound correctly

### 15.5 XSS Protection
- ✅ User input is sanitized
- ✅ Output is escaped in views

---

## Running the Tests

```bash
# Run all opponent trademark tests
php artisan test --filter OpponentTrademark

# Run only feature tests
php artisan test Modules/Litigation/Tests/Feature/OpponentTrademarkTest.php

# Run only unit tests
php artisan test Modules/Litigation/Tests/Unit/LiOpponentTrademarkModelTest.php

# Run with coverage
php artisan test --coverage --filter OpponentTrademark
```

---

## Test Data Setup

The tests use factories and seeders to create test data:
- Test users with different roles
- Test cases, clients, countries, etc.
- Test opponent trademarks with various configurations

---

## Notes

- All tests use `RefreshDatabase` trait to ensure clean state
- File uploads use `Storage::fake()` for testing
- Soft deletes are tested thoroughly
- All relationships are tested
- Edge cases are covered
- Security aspects are verified

