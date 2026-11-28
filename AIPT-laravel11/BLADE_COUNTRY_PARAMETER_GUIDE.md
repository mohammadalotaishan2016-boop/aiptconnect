# Blade Files - Country Parameter Handling

## 📁 **ALL BLADE FILES WITH COUNTRY PARAMETER**

---

## 1️⃣ **INDEX PAGE** (Main Page)

**File:** `resources/views/nice-classification/index.blade.php`

### **Country Selector (Lines 85-137)**

```html
<!-- Country & Language Selector Card -->
<div class="card mb-3">
    <div class="card-header bg-info">
        <h3 class="card-title">
            <i class="fas fa-globe"></i> Country & Language Selection
        </h3>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('nice-classification.index') }}" id="countryForm">
            <div class="row">
                <!-- COUNTRY DROPDOWN -->
                <div class="col-md-6">
                    <label><i class="fas fa-flag"></i> Select Country Version:</label>
                    <select name="country_id" class="form-control select2" 
                            onchange="document.getElementById('countryForm').submit()">
                        @foreach($availableCountries as $country)
                            <option value="{{ $country['id'] }}" 
                                    {{ $countryId == $country['id'] ? 'selected' : '' }}>
                                {{ $country['name'] }}
                                @if(is_null($country['id']))
                                    (Standard International Version)
                                @endif
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">
                        Each country may have its own variation of the Nice Classification
                    </small>
                </div>
                
                <!-- LANGUAGE DROPDOWN -->
                <div class="col-md-6">
                    <label><i class="fas fa-language"></i> Select Language:</label>
                    <select name="language" class="form-control select2" 
                            onchange="document.getElementById('countryForm').submit()">
                        @foreach($availableLanguages as $lang)
                            <option value="{{ $lang }}" {{ $language == $lang ? 'selected' : '' }}>
                                @if($lang == 'en') English
                                @elseif($lang == 'ar') Arabic (العربية)
                                @else {{ strtoupper($lang) }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </div>
</div>
```

### **Search Form with Hidden Country (Lines 181-193)**

```html
<!-- Single Search Form -->
<form action="{{ route('nice-classification.search') }}" method="GET">
    <!-- HIDDEN COUNTRY PARAMETER -->
    <input type="hidden" name="country_id" value="{{ $countryId }}">
    <input type="hidden" name="language" value="{{ $language }}">
    
    <div class="input-group input-group-lg">
        <input type="text" name="keyword" class="form-control" 
               placeholder="Search classes by keyword..." required>
        <div class="input-group-append">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Search
            </button>
        </div>
    </div>
</form>
```

### **Bulk Search Form with Hidden Country (Lines 197-201)**

```html
<!-- Bulk Search Form -->
<form action="{{ route('nice-classification.bulk-search') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <!-- HIDDEN COUNTRY PARAMETER -->
    <input type="hidden" name="country_id" value="{{ $countryId }}">
    <input type="hidden" name="language" value="{{ $language }}">
    
    <div class="form-group">
        <input type="file" name="excel_file" accept=".xlsx,.xls" required>
    </div>
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-upload"></i> Upload & Search
    </button>
</form>
```

---

## 2️⃣ **SEARCH RESULTS PAGE**

**File:** `resources/views/nice-classification/search.blade.php`

### **Country Selector (Lines 60-99)**

```html
<!-- Country & Language Selector (Same as Index) -->
<div class="card mb-3">
    <div class="card-header bg-info">
        <h3 class="card-title">
            <i class="fas fa-globe"></i> Country & Language Selection
        </h3>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('nice-classification.search') }}" id="countryForm">
            <!-- PRESERVES SEARCH KEYWORD -->
            <input type="hidden" name="keyword" value="{{ $keyword }}">
            
            <div class="row">
                <!-- COUNTRY DROPDOWN -->
                <div class="col-md-6">
                    <label><i class="fas fa-flag"></i> Select Country Version:</label>
                    <select name="country_id" class="form-control select2" 
                            onchange="document.getElementById('countryForm').submit()">
                        @foreach($availableCountries as $country)
                            <option value="{{ $country['id'] }}" 
                                    {{ $countryId == $country['id'] ? 'selected' : '' }}>
                                {{ $country['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <!-- LANGUAGE DROPDOWN -->
                <div class="col-md-6">
                    <label><i class="fas fa-language"></i> Select Language:</label>
                    <select name="language" class="form-control select2" 
                            onchange="document.getElementById('countryForm').submit()">
                        @foreach($availableLanguages as $lang)
                            <option value="{{ $lang }}" {{ $language == $lang ? 'selected' : '' }}>
                                {{ $lang == 'en' ? 'English' : 'Arabic (العربية)' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </div>
</div>
```

### **Search Box with Hidden Country (Lines 104-118)**

```html
<!-- Search Box -->
<div class="card">
    <div class="card-body">
        <form action="{{ route('nice-classification.search') }}" method="GET">
            <!-- HIDDEN COUNTRY PARAMETER -->
            <input type="hidden" name="country_id" value="{{ $countryId }}">
            <input type="hidden" name="language" value="{{ $language }}">
            
            <div class="input-group input-group-lg">
                <input type="text" name="keyword" class="form-control" 
                       placeholder="Search classes..." value="{{ $keyword }}" required>
                <div class="input-group-append">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <a href="{{ route('nice-classification.index', ['country_id' => $countryId, 'language' => $language]) }}" 
                       class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>
```

### **WIPO Badge Display (Lines 147-151)**

```html
<!-- In Search Results -->
@if(isset($class['wipo_result']) && $class['wipo_result'])
    <span class="badge badge-success ml-2" title="Found via WIPO International Database">
        <i class="fas fa-globe"></i> WIPO
    </span>
@endif
```

### **WIPO Alert Message (Lines 160-166)**

```html
<!-- WIPO Result Indicator -->
@if(isset($class['wipo_result']) && $class['wipo_result'])
    <div class="alert alert-success small mb-2">
        <i class="fas fa-globe"></i> 
        <strong>WIPO International Result:</strong> 
        Found "{{ $class['wipo_product'] ?? $keyword }}" in WIPO Nice Classification Database
    </div>
@endif
```

---

## 3️⃣ **CLASS DETAILS PAGE**

**File:** `resources/views/nice-classification/show.blade.php`

### **Country in Links (Line 241)**

```html
<!-- Back Button -->
<a href="{{ route('nice-classification.index', ['country_id' => $countryId, 'language' => $language]) }}" 
   class="btn btn-secondary">
    <i class="fas fa-arrow-left"></i> Back to Browse
</a>

<!-- Search Button -->
<a href="{{ route('recogniser.word.form', ['class' => $classData['number'], 'country_id' => $countryId]) }}" 
   class="btn btn-primary">
    <i class="fas fa-search"></i> Search Products in This Class
</a>
```

---

## 4️⃣ **BULK RESULTS PAGE**

**File:** `resources/views/nice-classification/bulk-results.blade.php`

### **Country Selector and Navigation**

```html
<!-- Country & Language Selector -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('nice-classification.index') }}">
            <input type="hidden" name="country_id" value="{{ $countryId }}">
            <input type="hidden" name="language" value="{{ $language }}">
            
            <!-- Country and Language selectors same as other pages -->
        </form>
    </div>
</div>

<!-- Back Button -->
<a href="{{ route('nice-classification.index', ['country_id' => $countryId, 'language' => $language]) }}" 
   class="btn btn-secondary">
    <i class="fas fa-arrow-left"></i> Back to Search
</a>
```

---

## 🔄 **DATA FLOW VISUALIZATION**

```
┌─────────────────────────────────────────────────────────────┐
│ 1. User Selects Country in Dropdown                        │
│    <select name="country_id">                               │
│        <option value="1">Saudi Arabia</option>             │
│    </select>                                                │
└─────────────────────────────────────────────────────────────┘
                         ↓
┌─────────────────────────────────────────────────────────────┐
│ 2. Form Submits to Controller                              │
│    Route: nice-classification.search?country_id=1          │
└─────────────────────────────────────────────────────────────┘
                         ↓
┌─────────────────────────────────────────────────────────────┐
│ 3. Controller Receives Parameter                           │
│    $countryId = $request->input('country_id');             │
└─────────────────────────────────────────────────────────────┘
                         ↓
┌─────────────────────────────────────────────────────────────┐
│ 4. Passed to Service                                       │
│    NiceClassificationService::searchClasses($keyword,      │
│        countryId: $countryId)                              │
└─────────────────────────────────────────────────────────────┘
                         ↓
┌─────────────────────────────────────────────────────────────┐
│ 5. Used in Tier 2 (Products DB)                           │
│    WHERE (country_id = 1 OR country_id IS NULL)           │
└─────────────────────────────────────────────────────────────┘
                         ↓
┌─────────────────────────────────────────────────────────────┐
│ 6. Results Returned to Blade                               │
│    view('search', compact('results', 'countryId'))         │
└─────────────────────────────────────────────────────────────┘
                         ↓
┌─────────────────────────────────────────────────────────────┐
│ 7. Blade Displays Results & Preserves Country             │
│    <input type="hidden" name="country_id"                  │
│           value="{{ $countryId }}">                        │
└─────────────────────────────────────────────────────────────┘
```

---

## 📋 **SUMMARY OF ALL COUNTRY USAGES IN BLADES**

### **Index Page** (`index.blade.php`)
| Line | Type | Purpose |
|------|------|---------|
| 95-104 | Dropdown | User selects country |
| 182 | Hidden Input | Passes country to search |
| 199 | Hidden Input | Passes country to bulk search |

### **Search Results** (`search.blade.php`)
| Line | Type | Purpose |
|------|------|---------|
| 70-79 | Dropdown | User can change country |
| 105 | Hidden Input | Preserves country in search |
| 113 | URL Parameter | Preserves country in clear button |
| 147-151 | Badge | Shows WIPO badge if applicable |
| 160-166 | Alert | Shows WIPO source message |

### **Class Details** (`show.blade.php`)
| Line | Type | Purpose |
|------|------|---------|
| ~60-70 | Dropdown | User can change country |
| ~240 | URL Parameter | Preserves country in back button |
| ~250 | URL Parameter | Passes country to product search |

### **Bulk Results** (`bulk-results.blade.php`)
| Line | Type | Purpose |
|------|------|---------|
| ~60-70 | Dropdown | User can change country |
| ~100 | URL Parameter | Preserves country in navigation |

---

## 🎯 **KEY BLADE FEATURES**

### **1. Country Dropdown (Visible)**
```html
<select name="country_id" class="form-control select2" 
        onchange="document.getElementById('countryForm').submit()">
    @foreach($availableCountries as $country)
        <option value="{{ $country['id'] }}" 
                {{ $countryId == $country['id'] ? 'selected' : '' }}>
            {{ $country['name'] }}
        </option>
    @endforeach
</select>
```

### **2. Hidden Country Parameter (Preserves Selection)**
```html
<input type="hidden" name="country_id" value="{{ $countryId }}">
```

### **3. URL Parameter (Links)**
```html
<a href="{{ route('nice-classification.index', [
    'country_id' => $countryId, 
    'language' => $language
]) }}">Back</a>
```

### **4. WIPO Badge (Visual Indicator)**
```html
@if(isset($class['wipo_result']) && $class['wipo_result'])
    <span class="badge badge-success">
        <i class="fas fa-globe"></i> WIPO
    </span>
@endif
```

---

## ✅ **COMPLETE FILE PATHS**

```
resources/views/nice-classification/
├── index.blade.php          ← Country selector + search forms
├── search.blade.php         ← Search results + country selector
├── show.blade.php           ← Class details + country in links
└── bulk-results.blade.php   ← Bulk results + country selector
```

---

## 🎯 **HOW TO USE**

### **For Users:**
1. Select country from dropdown at top of page
2. Country is automatically preserved in all searches
3. WIPO results show green badge when displayed

### **For Developers:**
1. Country is always available as `$countryId` in all views
2. Always include hidden input: `<input type="hidden" name="country_id" value="{{ $countryId }}">`
3. Always include in URL parameters: `'country_id' => $countryId`

---

## 📝 **TESTING**

### **Test Country Selection:**

1. **Visit:** `http://127.0.0.1:8000/nice-classification`
2. **Select:** Saudi Arabia from dropdown
3. **Verify:** URL changes to `?country_id=1`
4. **Search:** Type "coffee" and click Search
5. **Verify:** URL is `?country_id=1&keyword=coffee`
6. **Check:** Results filtered by country in Tier 2

### **Test Country Persistence:**

1. Select a country
2. Search for a product
3. Click on a class
4. Click "Back"
5. **Verify:** Same country still selected

---

## ✅ **STATUS**

**All Blade Files:** ✅ Complete  
**Country Parameter:** ✅ Properly passed  
**WIPO Badge:** ✅ Displayed when applicable  
**Navigation:** ✅ Country preserved across pages  

---

**See these files for implementation:**
- `resources/views/nice-classification/index.blade.php`
- `resources/views/nice-classification/search.blade.php`
- `resources/views/nice-classification/show.blade.php`
- `resources/views/nice-classification/bulk-results.blade.php`

