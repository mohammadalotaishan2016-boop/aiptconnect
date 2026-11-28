<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Class {{ $class['number'] }} - {{ $class['title'] }} - AIPT</title>
    @include('layouts.headerscript')
    <style>
        .class-header {
            background: linear-gradient(135deg, {{ $class['color'] }} 0%, {{ adjustBrightness($class['color'], -20) }} 100%);
            color: white;
            padding: 40px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .class-number-large {
            font-size: 4rem;
            font-weight: bold;
            line-height: 1;
        }
        .keyword-badge {
            background: {{ $class['color'] }};
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            margin: 5px;
            display: inline-block;
        }
        .product-card {
            transition: transform 0.2s;
        }
        .product-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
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
                        <h1 class="m-0">Class {{ $class['number'] }} Details</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="/">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('nice-classification.index') }}">Nice Classification</a></li>
                            <li class="breadcrumb-item active">Class {{ $class['number'] }}</li>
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
                        <form method="GET" action="{{ route('nice-classification.show', $class['number']) }}" id="countryForm">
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
                            @if(!is_null($countryId))
                                <div class="alert alert-info mt-3 mb-0">
                                    <i class="fas fa-info-circle"></i> 
                                    <strong>Country-Specific Version:</strong> 
                                    You are viewing {{ collect($availableCountries)->firstWhere('id', $countryId)['name'] ?? 'a country-specific' }} version of Class {{ $class['number'] }}.
                                    @if(isset($class['notes']) && !empty($class['notes']))
                                        <br>{{ $class['notes'] }}
                                    @endif
                                </div>
                            @endif
                        </form>
                    </div>
                </div>

                <!-- Class Header -->
                <div class="class-header">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            <div class="class-number-large">{{ $class['number'] }}</div>
                            <span class="badge badge-light mt-2">{{ strtoupper($class['type']) }}</span>
                        </div>
                        <div class="col-md-8">
                            <h2 class="mb-3">
                                <i class="fas {{ $class['icon'] }}"></i> 
                                {{ $class['title'] }}
                            </h2>
                            <p class="lead mb-0">{{ $class['description'] }}</p>
                        </div>
                        <div class="col-md-2 text-right">
                            <a href="{{ route('nice-classification.index', ['country_id' => $countryId, 'language' => $language]) }}" class="btn btn-light btn-lg">
                                <i class="fas fa-arrow-left"></i> Back
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Keywords Section -->
                <div class="card">
                    <div class="card-header" style="background: {{ $class['color'] }}; color: white;">
                        <h3 class="card-title"><i class="fas fa-tags"></i> Common Keywords & Examples</h3>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">Products or services commonly found in this class:</p>
                        @foreach($class['keywords'] as $keyword)
                            <span class="keyword-badge">{{ $keyword }}</span>
                        @endforeach
                    </div>
                </div>

                <!-- Statistics -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="info-box">
                            <span class="info-box-icon" style="background: {{ $class['color'] }};">
                                <i class="fas fa-database"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Products in Database</span>
                                <span class="info-box-number">{{ $productCount }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-box">
                            <span class="info-box-icon bg-info">
                                <i class="fas fa-layer-group"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Class Type</span>
                                <span class="info-box-number">{{ ucfirst($class['type']) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-box">
                            <span class="info-box-icon bg-success">
                                <i class="fas fa-check-circle"></i>
                            </span>
                            <div class="info-box-content">
                                <span class="info-box-text">Status</span>
                                <span class="info-box-number">Active</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Products in This Class -->
                @if($productCount > 0)
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-list"></i> Products in This Class 
                            <span class="badge badge-primary">{{ $productCount }}</span>
                        </h3>
                        <div class="card-tools">
                            <a href="{{ route('recogniser.dashboard') }}?class={{ $class['number'] }}" class="btn btn-sm btn-primary">
                                <i class="fas fa-search"></i> Search in This Class
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>English Name</th>
                                        <th>Arabic Name</th>
                                        <th>Product Number</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($products as $index => $product)
                                    <tr class="product-card">
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $product->en_name }}</td>
                                        <td>{{ $product->ar_name }}</td>
                                        <td><span class="badge badge-info">{{ $product->product_number }}</span></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="searchSimilar('{{ $product->en_name }}', {{ $class['number'] }})">
                                                <i class="fas fa-search"></i> Find Similar
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        @if($productCount > 50)
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle"></i> 
                            Showing first 50 products. Total: <strong>{{ $productCount }}</strong> products in this class.
                        </div>
                        @endif
                    </div>
                </div>
                @else
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                        <h4>No Products Yet</h4>
                        <p class="text-muted">
                            There are currently no products in the database for Class {{ $class['number'] }}.
                        </p>
                    </div>
                </div>
                @endif

                <!-- Related Classes -->
                <div class="card">
                    <div class="card-header bg-secondary">
                        <h3 class="card-title"><i class="fas fa-link"></i> Navigate to Other Classes</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @if($class['number'] > 1)
                            <div class="col-md-6 mb-2">
                                <a href="{{ route('nice-classification.show', $class['number'] - 1) }}" class="btn btn-outline-secondary btn-block">
                                    <i class="fas fa-arrow-left"></i> Previous Class ({{ $class['number'] - 1 }})
                                </a>
                            </div>
                            @endif
                            
                            @if($class['number'] < 45)
                            <div class="col-md-6 mb-2">
                                <a href="{{ route('nice-classification.show', $class['number'] + 1) }}" class="btn btn-outline-secondary btn-block">
                                    Next Class ({{ $class['number'] + 1 }}) <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    @include('layouts.footer')
</div>

@include('layouts.footerscript')

<script>
function searchSimilar(productName, classNumber) {
    // Redirect to product search with pre-filled values
    const url = `{{ route('recogniser.word.form') }}?search_term=${encodeURIComponent(productName)}&class=${classNumber}`;
    window.location.href = url;
}
</script>

@php
function adjustBrightness($hex, $steps) {
    // Convert hex to RGB
    $hex = str_replace('#', '', $hex);
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    // Adjust brightness
    $r = max(0, min(255, $r + $steps));
    $g = max(0, min(255, $g + $steps));
    $b = max(0, min(255, $b + $steps));
    
    // Convert back to hex
    return '#' . str_pad(dechex($r), 2, '0', STR_PAD_LEFT) 
              . str_pad(dechex($g), 2, '0', STR_PAD_LEFT) 
              . str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
}
@endphp

</body>
</html>

