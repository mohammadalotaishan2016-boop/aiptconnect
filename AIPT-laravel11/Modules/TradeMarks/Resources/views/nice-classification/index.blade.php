<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nice Classification Browser - AIPT</title>
    @include('layouts.headerscript')
    <style>
        .class-card {
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            border-left: 4px solid;
            height: 100%;
        }
        .class-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .class-number {
            font-size: 2rem;
            font-weight: bold;
            line-height: 1;
        }
        .class-type-badge {
            font-size: 0.7rem;
            padding: 2px 8px;
        }
        .goods-type {
            background: #3498db;
        }
        .services-type {
            background: #e74c3c;
        }
        .keyword-tag {
            background: #ecf0f1;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 0.8rem;
            margin: 2px;
            display: inline-block;
        }
        .stats-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .filter-tabs {
            margin-bottom: 20px;
        }
        .filter-tabs .btn {
            margin-right: 10px;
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
                        <h1 class="m-0"><i class="fas fa-book"></i> Nice Classification Browser</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="/">Home</a></li>
                            <li class="breadcrumb-item active">Nice Classification</li>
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
                        <form method="GET" action="{{ route('nice-classification.index') }}" id="countryForm">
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
                                    <small class="text-muted">Each country may have its own variation of the Nice Classification</small>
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
                                    <small class="text-muted">Display classification in your preferred language</small>
                                </div>
                            </div>
                            @if(!is_null($countryId))
                                <div class="alert alert-info mt-3 mb-0">
                                    <i class="fas fa-info-circle"></i> 
                                    <strong>Country-Specific Version:</strong> 
                                    You are viewing {{ collect($availableCountries)->firstWhere('id', $countryId)['name'] ?? 'a country-specific' }} version of the Nice Classification.
                                    @if(!empty($statistics['notes']))
                                        <br>{{ $statistics['notes'] }}
                                    @endif
                                </div>
                            @endif
                        </form>
                    </div>
                </div>

                <!-- Statistics -->
                <div class="stats-box">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <h2 class="mb-0">{{ $statistics['total_classes'] }}</h2>
                            <p class="mb-0">Total Classes</p>
                        </div>
                        <div class="col-md-3">
                            <h2 class="mb-0">{{ $statistics['goods_classes'] }}</h2>
                            <p class="mb-0">Goods Classes (1-34)</p>
                        </div>
                        <div class="col-md-3">
                            <h2 class="mb-0">{{ $statistics['services_classes'] }}</h2>
                            <p class="mb-0">Services Classes (35-45)</p>
                        </div>
                        <div class="col-md-3">
                            <h2 class="mb-0">{{ array_sum($productCounts) }}</h2>
                            <p class="mb-0">Total Products in Database</p>
                        </div>
                    </div>
                </div>

                <!-- Search Bar with Tabs -->
                <div class="card">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs" id="searchTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="single-search-tab" data-toggle="tab" href="#single-search" role="tab">
                                    <i class="fas fa-search"></i> Single Search
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="bulk-search-tab" data-toggle="tab" href="#bulk-search" role="tab">
                                    <i class="fas fa-file-excel"></i> Bulk Search (Excel)
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="searchTabContent">
                            <!-- Single Search Tab -->
                            <div class="tab-pane fade show active" id="single-search" role="tabpanel">
                                <form action="{{ route('nice-classification.search') }}" method="GET">
                                    <input type="hidden" name="country_id" value="{{ $countryId }}">
                                    <input type="hidden" name="language" value="{{ $language }}">
                                    <div class="input-group input-group-lg">
                                        <input type="text" name="keyword" class="form-control" placeholder="Search classes by keyword (e.g., 'clothing', 'software', 'food')..." required>
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-search"></i> Search
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- Bulk Search Tab -->
                            <div class="tab-pane fade" id="bulk-search" role="tabpanel">
                                <form action="{{ route('nice-classification.bulk-search') }}" method="POST" enctype="multipart/form-data" id="bulkSearchForm">
                                    @csrf
                                    <input type="hidden" name="country_id" value="{{ $countryId }}">
                                    <input type="hidden" name="language" value="{{ $language }}">
                                    
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="form-group">
                                                <label><i class="fas fa-file-excel"></i> Upload Excel File with Product Names:</label>
                                                <div class="custom-file">
                                                    <input type="file" class="custom-file-input" id="excelFile" name="excel_file" accept=".xlsx,.xls" required>
                                                    <label class="custom-file-label" for="excelFile">Choose Excel file...</label>
                                                </div>
                                                <small class="text-muted">
                                                    Excel file should have product names in column A (one product per row)
                                                </small>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="d-block">&nbsp;</label>
                                            <button type="submit" class="btn btn-success btn-lg btn-block">
                                                <i class="fas fa-upload"></i> Upload & Analyze
                                            </button>
                                        </div>
                                    </div>

                                    <div class="alert alert-info mt-3">
                                        <h5><i class="fas fa-info-circle"></i> How Bulk Search Works:</h5>
                                        <ol class="mb-0">
                                            <li>Download the sample Excel template below</li>
                                            <li>Add your product names in column A</li>
                                            <li>Upload the file</li>
                                            <li>Get class suggestions for all products instantly!</li>
                                        </ol>
                                    </div>

                                    <div class="text-center mt-3">
                                        <a href="{{ route('nice-classification.download-template') }}" class="btn btn-outline-primary">
                                            <i class="fas fa-download"></i> Download Sample Excel Template
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Tabs -->
                <div class="filter-tabs">
                    <button class="btn btn-primary" onclick="filterClasses('all')">
                        <i class="fas fa-th"></i> All Classes
                    </button>
                    <button class="btn btn-info" onclick="filterClasses('goods')">
                        <i class="fas fa-box"></i> Goods Only (1-34)
                    </button>
                    <button class="btn btn-danger" onclick="filterClasses('services')">
                        <i class="fas fa-handshake"></i> Services Only (35-45)
                    </button>
                </div>

                <!-- Classes Grid -->
                <div class="row" id="classesGrid">
                    @foreach($classes as $class)
                    <div class="col-md-6 col-lg-4 mb-4 class-item" data-type="{{ $class['type'] }}">
                        <div class="card class-card" style="border-left-color: {{ $class['color'] }}" onclick="window.location='{{ route('nice-classification.show', $class['number']) }}'">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="class-number" style="color: {{ $class['color'] }}">
                                        {{ $class['number'] }}
                                    </div>
                                    <div class="text-right">
                                        <span class="badge class-type-badge {{ $class['type'] === 'goods' ? 'goods-type' : 'services-type' }}">
                                            {{ strtoupper($class['type']) }}
                                        </span>
                                        <br>
                                        <i class="fas {{ $class['icon'] }} fa-2x mt-2" style="color: {{ $class['color'] }}"></i>
                                    </div>
                                </div>
                                
                                <h5 class="card-title">{{ $class['title'] }}</h5>
                                <p class="card-text text-muted small" style="height: 60px; overflow: hidden;">
                                    {{ Str::limit($class['description'], 100) }}
                                </p>
                                
                                <div class="mb-2">
                                    @foreach(array_slice($class['keywords'], 0, 5) as $keyword)
                                        <span class="keyword-tag">{{ $keyword }}</span>
                                    @endforeach
                                    
                                </div>
                                
                                @if(isset($productCounts[$class['number']]))
                                <div class="mt-2">
                                    <small class="text-muted">
                                        <i class="fas fa-database"></i> {{ $productCounts[$class['number']] }} products in database
                                    </small>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    @include('layouts.footer')
</div>

@include('layouts.footerscript')

<script>
function filterClasses(type) {
    const items = document.querySelectorAll('.class-item');
    
    items.forEach(item => {
        if (type === 'all') {
            item.style.display = 'block';
        } else {
            if (item.dataset.type === type) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        }
    });
}

// Update file input label with selected filename
document.getElementById('excelFile').addEventListener('change', function(e) {
    var fileName = e.target.files[0] ? e.target.files[0].name : 'Choose Excel file...';
    e.target.nextElementSibling.textContent = fileName;
});

// Form validation
document.getElementById('bulkSearchForm').addEventListener('submit', function(e) {
    const fileInput = document.getElementById('excelFile');
    if (!fileInput.files.length) {
        e.preventDefault();
        alert('Please select an Excel file to upload.');
        return false;
    }
    
    // Show loading indicator
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    submitBtn.disabled = true;
});
</script>

</body>
</html>


