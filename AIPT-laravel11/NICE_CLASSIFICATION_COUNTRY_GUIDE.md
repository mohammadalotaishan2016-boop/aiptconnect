# Nice Classification - Country-Specific Version Guide

## 📚 Overview

The AIPT system now supports **country-specific versions** of the Nice Classification system. Each country can have its own variation of the Nice Classification with:

- **Custom descriptions** tailored to local products/services
- **Traditional items** specific to the region
- **Multiple languages** (English, Arabic, etc.)
- **Country-specific notes** and guidelines

---

## 🌍 How It Works

### 1. **Database Structure**

The system uses a `nice_classifications` table with these key fields:

```sql
- country_id (nullable) - NULL = International/Default
- class_number (1-45)
- language (en, ar, etc.)
- title
- description
- examples (comma-separated keywords)
- icon (FontAwesome)
- color (hex code)
- is_active
- notes
```

### 2. **Fallback System**

The system follows this priority:

1. **Database (Country-Specific)** - If country-specific version exists in DB
2. **Database (International)** - If `country_id = NULL` exists in DB
3. **Hardcoded (International)** - Built-in international standard

This ensures the system always works, even if no data is in the database.

---

## 🚀 Quick Start

### Step 1: Run Migration

```bash
php artisan migrate --path=/database/migrations/2025_10_23_060904_create_nice_classifications_table.php
```

### Step 2: Seed Sample Data

```bash
php artisan db:seed --class=NiceClassificationSeeder
```

This will create:
- **Saudi Arabia** versions of Classes 25 (Clothing) and 30 (Food/Coffee)
- **International** version of Class 9 (Electronics)

### Step 3: Access the System

Navigate to: `http://your-domain/nice-classification`

---

## 🎯 Using the System

### **Viewing Classifications**

1. **Select Country**: Choose from the dropdown (e.g., "Saudi Arabia" or "International")
2. **Select Language**: Choose English, Arabic, or other available languages
3. **Browse Classes**: View all 45 classes
4. **Search**: Find classes by keyword
5. **View Details**: Click any class for full details

### **Country Selector**

The country/language selector appears on:
- Main classification browser
- Search results page
- Individual class details page

Your selection is **saved in session**, so it persists across pages.

---

## 📝 Adding New Country Versions

### Method 1: Using Seeder (Recommended for bulk data)

Create a custom seeder or modify `NiceClassificationSeeder.php`:

```php
use App\Models\NiceClassification;
use App\Models\Country;

$uae = Country::where('name', 'United Arab Emirates')->first();

NiceClassification::create([
    'country_id' => $uae->id,
    'class_number' => 25,
    'language' => 'en',
    'title' => 'Clothing, Footwear, Headgear',
    'description' => 'Clothing, footwear, headgear. Includes traditional Emirati garments such as kandura, abaya, and ghutra.',
    'examples' => 'kandura,dishdasha,abaya,sheila,ghutra,traditional clothing,clothing,shoes',
    'icon' => 'fa-tshirt',
    'color' => '#9c27b0',
    'is_active' => true,
    'notes' => 'UAE version includes Emirati traditional garments',
]);
```

### Method 2: Using Laravel Tinker

```bash
php artisan tinker
```

```php
$egypt = App\Models\Country::where('name', 'Egypt')->first();

App\Models\NiceClassification::create([
    'country_id' => $egypt->id,
    'class_number' => 30,
    'language' => 'ar',
    'title' => 'قهوة، شاي، معجنات',
    'description' => 'يشمل الأطعمة والمشروبات المصرية التقليدية',
    'examples' => 'كشري,ملوخية,فول,طعمية,قهوة مصرية,شاي',
    'icon' => 'fa-coffee',
    'color' => '#8d6e63',
    'is_active' => true,
]);
```

### Method 3: Direct Database Insert

Use your database tool (phpMyAdmin, etc.) to insert directly into `nice_classifications` table.

---

## 🔍 API Endpoints

All API endpoints support country filtering:

### Get All Classes
```
GET /nice-classification/api/all?country_id=1&language=en
```

### Get Specific Class
```
GET /nice-classification/api/class/25?country_id=1&language=ar
```

### Search Classes
```
GET /nice-classification/api/search?keyword=coffee&country_id=1
```

### Suggest Class for Product
```
POST /nice-classification/api/suggest
{
    "product_name": "thobe",
    "country_id": 1,
    "language": "en"
}
```

**Response Example:**
```json
{
    "success": true,
    "product_name": "thobe",
    "country_id": 1,
    "language": "en",
    "suggestions": [
        {
            "number": 25,
            "type": "goods",
            "title": "Clothing, Footwear, Headgear",
            "score": 10
        }
    ]
}
```

---

## 🌐 Country-Specific Examples

### Saudi Arabia

**Class 25 (Clothing):**
- Includes: thobe, abaya, ghutra, igal, bisht
- Traditional Saudi garments recognized
- Available in English and Arabic

**Class 30 (Food/Coffee):**
- Includes: Arabic coffee (Qahwa), dates, kunafa, qatayef
- Emphasizes Saudi coffee culture
- Available in English and Arabic

### International (Default)

**Class 9 (Electronics):**
- Standard international version
- Used when no country-specific version exists
- Serves as fallback

---

## 🎨 Customization Guide

### Custom Icons

Use any FontAwesome icon:
```php
'icon' => 'fa-coffee'      // Coffee cup
'icon' => 'fa-tshirt'      // Clothing
'icon' => 'fa-laptop'      // Electronics
```

### Custom Colors

Use hex color codes:
```php
'color' => '#9c27b0'       // Purple
'color' => '#e74c3c'       // Red
'color' => '#3498db'       // Blue
```

### Custom Keywords

Comma-separated for searchability:
```php
'examples' => 'coffee,qahwa,arabic coffee,traditional,dates'
```

---

## 🔧 Service Methods

### NiceClassificationService

All methods now support country filtering:

```php
use App\Services\NiceClassificationService;

// Get all classes for a country
$classes = NiceClassificationService::getAllClasses($countryId, 'en');

// Get specific class
$class = NiceClassificationService::getClass(25, $countryId, 'ar');

// Search classes
$results = NiceClassificationService::searchClasses('clothing', $countryId, 'en');

// Get available countries
$countries = NiceClassificationService::getAvailableCountries();

// Get available languages for a country
$languages = NiceClassificationService::getAvailableLanguages($countryId);
```

---

## 📊 Database Schema

### Table: `nice_classifications`

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| country_id | bigint (nullable) | NULL = International |
| class_number | integer | 1-45 |
| language | varchar(10) | en, ar, etc. |
| title | varchar | Class title |
| description | text | Full description |
| examples | longtext | Comma-separated keywords |
| icon | varchar(50) | FontAwesome icon |
| color | varchar(20) | Hex color code |
| is_active | boolean | Active status |
| notes | text | Country-specific notes |

**Indexes:**
- `idx_country_class_lang` on (country_id, class_number, language)
- `class_number`
- `country_id`

**Constraints:**
- Unique: (country_id, class_number, language)
- Foreign key: country_id → countries.id

---

## 🚨 Important Notes

### 1. **Unique Constraint**

Each combination of (country, class, language) must be unique:
- ✅ Saudi Arabia, Class 25, English
- ✅ Saudi Arabia, Class 25, Arabic
- ❌ Saudi Arabia, Class 25, English (duplicate)

### 2. **Session Persistence**

Country/language selection is saved in the session:
```php
session(['nice_country_id' => $countryId]);
session(['nice_language' => $language]);
```

### 3. **Fallback Behavior**

If no database record exists:
1. Try country-specific version
2. Try international version (country_id = NULL)
3. Use hardcoded international standard

### 4. **Performance**

Database queries are optimized with:
- Composite indexes
- Eager loading with `with('country')`
- Efficient scopes in the model

---

## 📦 Model Scopes

The `NiceClassification` model provides helpful scopes:

```php
use App\Models\NiceClassification;

// Get classes for a country
$classes = NiceClassification::forCountry($countryId)->get();

// Get classes for a specific number
$classes = NiceClassification::forClass(25)->get();

// Get classes in a language
$classes = NiceClassification::forLanguage('ar')->get();

// Get only active classes
$classes = NiceClassification::active()->get();

// Combine scopes
$classes = NiceClassification::forCountry(1)
                             ->forClass(25)
                             ->forLanguage('en')
                             ->active()
                             ->get();
```

---

## 🎓 Best Practices

### 1. **Use Database for Variations**

Only add to database if significantly different from international standard.

### 2. **Provide Both Languages**

Always provide both English and Arabic versions for each country-specific class.

### 3. **Include Cultural Context**

Add traditional/regional items in the examples field.

### 4. **Document Differences**

Use the `notes` field to explain why this version differs.

### 5. **Keep Icons Consistent**

Use the same icon/color as the international version unless there's a good reason to change.

---

## 🔄 Migration & Rollback

### Rollback

If you need to rollback:

```bash
php artisan migrate:rollback --path=/database/migrations/2025_10_23_060904_create_nice_classifications_table.php
```

### Re-run

```bash
php artisan migrate:fresh --path=/database/migrations/2025_10_23_060904_create_nice_classifications_table.php
php artisan db:seed --class=NiceClassificationSeeder
```

---

## 📞 Integration with Product Search

The Nice Classification system integrates with the Product Recogniser:

1. Users can browse classifications
2. Click "Find Similar" on any product example
3. Automatically redirects to product search with class filter
4. Results respect the selected country context

---

## ✅ Testing Checklist

- [ ] Migration runs successfully
- [ ] Seeder creates sample data
- [ ] Country selector appears on all pages
- [ ] Selection persists across pages
- [ ] Saudi Arabia versions show different content
- [ ] Arabic language displays correctly
- [ ] Fallback to hardcoded data works
- [ ] Search respects country filter
- [ ] API endpoints return correct data
- [ ] Class details show country-specific notes

---

## 🎉 Summary

This system provides a **production-ready, scalable solution** for managing country-specific Nice Classification data. It:

- ✅ Supports multiple countries
- ✅ Supports multiple languages
- ✅ Has intelligent fallback system
- ✅ Includes comprehensive API
- ✅ Provides user-friendly UI
- ✅ Is fully documented
- ✅ Ready for expansion

**Need help?** Check the inline code comments or contact the development team.

---

**Version:** 2.0.0  
**Last Updated:** October 23, 2025  
**Author:** AIPT Development Team

