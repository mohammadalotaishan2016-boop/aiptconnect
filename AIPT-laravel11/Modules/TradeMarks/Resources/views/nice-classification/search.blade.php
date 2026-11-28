<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Search Results - Nice Classification - AIPT</title>
    @include('layouts.headerscript')
    <style>
        .result-card {
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            border-left: 4px solid;
        }
        .result-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .class-number {
            font-size: 2rem;
            font-weight: bold;
        }
        .highlight {
            background-color: #fff3cd;
            padding: 2px 4px;
            border-radius: 3px;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="Logo" height="60" width="60">
    </div>

    @include('layouts.navbar')
    @include('trademarks::layouts.sidebar')

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-search"></i> Search Results</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="/">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('nice-classification.index') }}">Nice Classification</a></li>
                            <li class="breadcrumb-item active">Search</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <!-- Country & Language Selector -->
                <div class="card mb-3">
                    <div class="card-header bg-info">
                        <h3 class="card-title"><i class="fas fa-globe"></i> Country & Language Selection</h3>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('nice-classification.search') }}" id="countryForm">
                            <input type="hidden" name="keyword" value="{{ $keyword }}">
                            <div class="row">
                                <div class="col-md-6">
                                    <label><i class="fas fa-flag"></i> Select Country Version:</label>
                                    <select name="country_id" class="form-control select2" onchange="document.getElementById('countryForm').submit()">
                                        @foreach($availableCountries as $country)
                                            <option value="{{ $country['id'] }}" {{ $countryId == $country['id'] ? 'selected' : '' }}>
                                                {{ $country['name'] }}
                                                @if(is_null($country['id']))
                                                    (Standard International Version)
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label><i class="fas fa-language"></i> Select Language:</label>
                                    <select name="language" class="form-control select2" onchange="document.getElementById('countryForm').submit()">
                                        @foreach($availableLanguages as $lang)
                                            <option value="{{ $lang }}" {{ $language == $lang ? 'selected' : '' }}>
                                                @if($lang == 'en')
                                                    English
                                                @elseif($lang == 'ar')
                                                    Arabic (العربية)
                                                @else
                                                    {{ strtoupper($lang) }}
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Search Box -->
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('nice-classification.search') }}" method="GET">
                            <input type="hidden" name="country_id" value="{{ $countryId }}">
                            <input type="hidden" name="language" value="{{ $language }}">
                            <div class="input-group input-group-lg">
                                <input type="text" name="keyword" class="form-control" placeholder="Search classes..." value="{{ $keyword }}" required>
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Search
                                    </button>
                                    <a href="{{ route('nice-classification.index', ['country_id' => $countryId, 'language' => $language]) }}" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Product Filters -->
                @if(isset($matchingProducts) && count($matchingProducts) > 0)
                <div class="card mb-3">
                    <div class="card-header bg-warning">
                        <h3 class="card-title">
                            <i class="fas fa-filter"></i> Filter Products
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Country Filter -->
                            <div class="col-md-6">
                                <label><i class="fas fa-flag"></i> Filter by Country:</label>
                                <select id="countryFilter" class="form-control">
                                    <option value="">All Countries</option>
                                    <option value="null">International Only</option>
                                    @php
                                        $countries = [];
                                        foreach($matchingProducts as $classProducts) {
                                            foreach($classProducts as $product) {
                                                if(!is_null($product->country_id) && !isset($countries[$product->country_id])) {
                                                    $countries[$product->country_id] = $product->country_name;
                                                }
                                            }
                                        }
                                    @endphp
                                    @foreach($countries as $cId => $cName)
                                        <option value="{{ $cId }}">{{ $cName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <!-- Product Name Filter -->
                            <div class="col-md-6">
                                <label><i class="fas fa-search"></i> Filter by Product Name:</label>
                                <input type="text" id="productNameFilter" class="form-control" placeholder="Type to filter products...">
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <button class="btn btn-primary" onclick="applyFilters()">
                                    <i class="fas fa-filter"></i> Apply Filters
                                </button>
                                <button class="btn btn-secondary" onclick="resetFilters()">
                                    <i class="fas fa-times"></i> Reset
                                </button>
                                <span id="filterStatus" class="ml-3 text-muted"></span>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Results -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-list"></i> 
                            Found {{ count($results) }} class(es) matching "<strong>{{ $keyword }}</strong>"
                        </h3>
                    </div>
                    <div class="card-body">
                        @if(count($results) > 0)
                            <div class="row">
                                @foreach($results as $class)
                                    <div class="col-md-6 mb-4">
                                        <div class="card result-card" 
                                             style="border-left-color: {{ $class['color'] }}"
                                             onclick="window.location.href='{{ route('nice-classification.show', ['classNumber' => $class['number'], 'country_id' => $countryId, 'language' => $language]) }}'">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <div>
                                                        <span class="class-number" style="color: {{ $class['color'] }}">
                                                            {{ $class['number'] }}
                                                        </span>
                                                        <span class="badge badge-{{ $class['type'] == 'goods' ? 'primary' : 'danger' }} ml-2">
                                                            {{ ucfirst($class['type']) }}
                                                        </span>
                                                        @if(isset($class['wipo_result']) && $class['wipo_result'])
                                                            <span class="badge badge-success ml-2" title="Found via WIPO International Database">
                                                                <i class="fas fa-globe"></i> WIPO
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <i class="fas {{ $class['icon'] }} fa-2x" style="color: {{ $class['color'] }}"></i>
                                                </div>
                                                <h5 class="card-title">{{ $class['title'] }}</h5>
                                                <p class="card-text text-muted small">
                                                    {{ \Illuminate\Support\Str::limit($class['description'], 200) }}
                                                </p>
                                                
                                                @if(isset($class['wipo_result']) && $class['wipo_result'])
                                                    <div class="alert alert-success small mb-2">
                                                        <i class="fas fa-globe"></i> 
                                                        <strong>WIPO International Result:</strong> 
                                                        Found "{{ $class['wipo_product'] ?? $keyword }}" in WIPO Nice Classification Database
                                                    </div>
                                                @endif
                                                
                                                @if(isset($class['keywords']) && count($class['keywords']) > 0)
                                                    <div class="mt-2">
                                                        @foreach($class['keywords'] as $kw)
                                                            <span class="badge badge-light mr-1 mb-1">{{ $kw }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                
                                                {{-- SHOW MATCHING PRODUCTS FROM DATABASE WITH COUNTRY FILTER --}}
                                                @if(isset($matchingProducts[$class['number']]) && count($matchingProducts[$class['number']]) > 0)
                                                    <div class="mt-3 pt-3 border-top">
                                                        <h6 class="mb-2">
                                                            <i class="fas fa-box"></i> Matching Products 
                                                            <span class="badge badge-info">{{ count($matchingProducts[$class['number']]) }}</span>
                                                        </h6>
                                                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                                            <table class="table table-sm table-hover mb-0">
                                                                <thead class="thead-light sticky-top">
                                                                    <tr>
                                                                        <th style="width: 10%">#</th>
                                                                        <th style="width: 40%">Product Name</th>
                                                                        <th style="width: 30%">Country</th>
                                                                        <th style="width: 20%">Product #</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($matchingProducts[$class['number']] as $product)
                                                                        <tr class="product-row" 
                                                                            data-country-id="{{ $product->country_id ?? 'null' }}" 
                                                                            data-product-name="{{ strtolower($language === 'ar' ? $product->ar_name : $product->en_name) }}">
                                                                            <td>{{ $loop->iteration }}</td>
                                                                            <td>
                                                                                <small>{{ $language === 'ar' ? $product->ar_name : $product->en_name }}</small>
                                                                            </td>
                                                                            <td>
                                                                                @if(is_null($product->country_id))
                                                                                    <span class="badge badge-secondary">
                                                                                        <i class="fas fa-globe"></i> International
                                                                                    </span>
                                                                                @else
                                                                                    <span class="badge badge-primary">
                                                                                        <i class="fas fa-flag"></i> {{ $product->country_name }}
                                                                                    </span>
                                                                                @endif
                                                                            </td>
                                                                            <td>
                                                                                <small class="text-muted">#{{ $product->product_number }}</small>
                                                                            </td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                No classes found matching "<strong>{{ $keyword }}</strong>". Try a different search term.
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Back Button -->
                <div class="text-center mb-4">
                    <a href="{{ route('nice-classification.index', ['country_id' => $countryId, 'language' => $language]) }}" class="btn btn-lg btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to All Classes
                    </a>
                </div>

            </div>
        </section>
    </div>

    @include('layouts.footer')
</div>

@include('layouts.footerscript')

<script>
// Product Filtering Functions
function applyFilters() {
    const countryFilter = document.getElementById('countryFilter').value;
    const productNameFilter = document.getElementById('productNameFilter').value.toLowerCase().trim();
    
    const productRows = document.querySelectorAll('.product-row');
    let visibleCount = 0;
    let hiddenCount = 0;
    
    productRows.forEach(row => {
        let showRow = true;
        
        // Filter by country
        if (countryFilter !== '') {
            const rowCountryId = row.getAttribute('data-country-id');
            if (countryFilter !== rowCountryId) {
                showRow = false;
            }
        }
        
        // Filter by product name
        if (productNameFilter !== '' && showRow) {
            const rowProductName = row.getAttribute('data-product-name');
            if (!rowProductName.includes(productNameFilter)) {
                showRow = false;
            }
        }
        
        // Show/hide row
        if (showRow) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
            hiddenCount++;
        }
    });
    
    // Update status
    const statusEl = document.getElementById('filterStatus');
    statusEl.innerHTML = `<i class="fas fa-check-circle text-success"></i> Showing ${visibleCount} products, hiding ${hiddenCount}`;
    
    // Update product counts in headers
    updateProductCounts();
}

function resetFilters() {
    // Reset filter inputs
    document.getElementById('countryFilter').value = '';
    document.getElementById('productNameFilter').value = '';
    
    // Show all rows
    const productRows = document.querySelectorAll('.product-row');
    productRows.forEach(row => {
        row.style.display = '';
    });
    
    // Clear status
    document.getElementById('filterStatus').innerHTML = '';
    
    // Update product counts
    updateProductCounts();
}

function updateProductCounts() {
    // Update the count badges for each class
    document.querySelectorAll('[data-class-products]').forEach(badge => {
        const classNumber = badge.getAttribute('data-class-products');
        const visibleRows = document.querySelectorAll(`.product-row[data-class="${classNumber}"]:not([style*="display: none"])`).length;
        badge.textContent = visibleRows;
    });
}

// Real-time filtering on input
document.addEventListener('DOMContentLoaded', function() {
    const productNameFilter = document.getElementById('productNameFilter');
    if (productNameFilter) {
        productNameFilter.addEventListener('input', function() {
            applyFilters();
        });
    }
    
    const countryFilter = document.getElementById('countryFilter');
    if (countryFilter) {
        countryFilter.addEventListener('change', function() {
            applyFilters();
        });
    }
});
</script>

</body>
</html>
