# How to Export to Microsoft Word

## 📄 Professional Word Document with AIP&T Footer

---

## Method 1: Using Pandoc (Recommended)

### Step 1: Install Pandoc

**Windows:**
```bash
choco install pandoc
```

**Mac:**
```bash
brew install pandoc
```

**Linux:**
```bash
sudo apt-get install pandoc
```

### Step 2: Convert to Word

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/AIPT

pandoc ENHANCED_PRODUCT_SEARCH_PROFESSIONAL_DOCUMENTATION.md \
  -o ENHANCED_PRODUCT_SEARCH_DOCUMENTATION.docx \
  --reference-doc=template.docx \
  --toc \
  --toc-depth=3 \
  -s
```

### Step 3: Open in Word

1. Open the generated `.docx` file
2. Footer with "Copyright © AIP&T" is already included
3. Professional formatting applied

---

## Method 2: Using Microsoft Word Directly

### Step 1: Open in Word

1. Open Microsoft Word
2. File → Open
3. Select: `ENHANCED_PRODUCT_SEARCH_PROFESSIONAL_DOCUMENTATION.md`
4. Word will convert it automatically

### Step 2: Apply Formatting

1. **Select All** (Ctrl+A / Cmd+A)
2. **Font**: Calibri or Arial, Size 11
3. **Paragraph**: Line spacing 1.15
4. **Margins**: 1 inch all sides

### Step 3: Format Headings

1. Select each heading
2. Apply built-in styles:
   - `# Title` → **Heading 1** (20pt, Bold, Blue)
   - `## Section` → **Heading 2** (16pt, Bold, Dark Blue)
   - `### Subsection` → **Heading 3** (14pt, Bold)

### Step 4: Add Table of Contents

1. Place cursor after first page
2. References → Table of Contents
3. Select "Automatic Table 2"

### Step 5: Format Tables

1. Select each table
2. Table Design → Choose "Grid Table 4 - Accent 1"
3. Check "Header Row" and "Banded Rows"

### Step 6: Add Footer

1. Insert → Footer → Blank
2. Type:
```
Copyright © AIP&T
All rights reserved.
```
3. Center align
4. Font: 10pt, Gray color

### Step 7: Add Page Numbers

1. Insert → Page Number → Bottom of Page
2. Select "Plain Number 2" (centered)

### Step 8: Add Header (Optional)

1. Insert → Header → Blank
2. Left side: "Enhanced Product Search System"
3. Right side: "Version 2.0"
4. Font: 9pt, Gray

---

## Method 3: Using Google Docs (then export to Word)

### Step 1: Upload to Google Drive

1. Go to drive.google.com
2. New → File Upload
3. Upload the `.md` file

### Step 2: Convert to Google Doc

1. Right-click the file
2. Open with → Google Docs

### Step 3: Format in Google Docs

1. Apply formatting as described above
2. Add footer with AIP&T copyright

### Step 4: Download as Word

1. File → Download
2. Microsoft Word (.docx)

---

## Professional Formatting Guidelines

### Cover Page

```
[Large Logo Space]

Enhanced Product Search System
Professional Documentation

Version 2.0
October 28, 2025

AIP&T
```

### Page Setup

| Setting | Value |
|---------|-------|
| **Paper Size** | A4 (8.27 x 11.69 inches) |
| **Margins** | Top: 1", Bottom: 1", Left: 1", Right: 1" |
| **Line Spacing** | 1.15 lines |
| **Font** | Calibri 11pt (body), Arial (headings) |

### Color Scheme

| Element | Color | RGB |
|---------|-------|-----|
| **Heading 1** | Dark Blue | RGB(0, 51, 102) |
| **Heading 2** | Medium Blue | RGB(0, 102, 204) |
| **Heading 3** | Black | RGB(0, 0, 0) |
| **Body Text** | Dark Gray | RGB(51, 51, 51) |
| **Footer** | Light Gray | RGB(128, 128, 128) |

### Heading Styles

```
Heading 1: Arial 20pt, Bold, Dark Blue, Spacing Before 18pt, After 12pt
Heading 2: Arial 16pt, Bold, Medium Blue, Spacing Before 16pt, After 10pt
Heading 3: Arial 14pt, Bold, Black, Spacing Before 14pt, After 8pt
Body: Calibri 11pt, Dark Gray, Spacing After 6pt
```

### Table Formatting

- **Style**: Grid Table 4 - Accent 1
- **Header Row**: Bold, Blue background
- **Alternating Rows**: Light gray background
- **Borders**: 1pt solid gray

### Code Blocks

- **Font**: Consolas or Courier New, 10pt
- **Background**: Light gray (RGB 242, 242, 242)
- **Border**: 1pt dashed gray
- **Padding**: 10pt all sides

---

## Quick Steps Summary

1. ✅ Open markdown file in Word
2. ✅ Apply formatting (font, spacing, colors)
3. ✅ Format headings (Heading 1, 2, 3 styles)
4. ✅ Insert Table of Contents
5. ✅ Format tables (Grid Table style)
6. ✅ Add Footer: "Copyright © AIP&T. All rights reserved."
7. ✅ Add page numbers
8. ✅ Add header with title and version
9. ✅ Review and adjust
10. ✅ Save as .docx

---

## Final Touches

### Before Saving

- ☑ Check all headings are formatted
- ☑ Verify table of contents is complete
- ☑ Ensure all tables are formatted
- ☑ Confirm footer appears on all pages
- ☑ Check page numbers are correct
- ☑ Review for typos/formatting issues
- ☑ Save as "Enhanced_Product_Search_Documentation_v2.0.docx"

### Professional Additions (Optional)

1. **Cover Page**: Insert → Cover Page → "Ion (Dark)"
2. **Page Borders**: Design → Page Borders → Box, Blue, 1½ pt
3. **Watermark**: Design → Watermark → Custom → "AIP&T Confidential"
4. **Section Breaks**: Insert page breaks before major sections

---

## Troubleshooting

### Tables Not Formatting Correctly

1. Select table
2. Table Design → Convert to Text
3. Use comma as separator
4. Convert back to table
5. Apply formatting

### Images Missing

- Markdown doesn't have images
- Add company logo manually in Word

### Links Not Working

1. Select link text
2. Insert → Link
3. Paste URL
4. OK

### Footer Not on All Pages

1. Double-click footer area
2. Ensure "Different First Page" is unchecked
3. Add footer text
4. Close footer

---

## Alternative: Use Our Pre-Made Word Template

If you need a ready-made template, request the Word template file that includes:

- ✅ Pre-formatted styles
- ✅ AIP&T color scheme
- ✅ Proper header/footer
- ✅ Table styles
- ✅ Cover page

Just copy-paste content into the template!

---

**Prepared by:** AIP&T Development Team  
**Date:** October 28, 2025

