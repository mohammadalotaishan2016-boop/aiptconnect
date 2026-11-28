<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulk Search Results - Nice Classification - AIPT</title>
    @include('layouts.headerscript')
    <style>
        .result-row {
            transition: all 0.2s;
            border-left: 4px solid transparent;
        }
        .result-row:hover {
            background-color: #f8f9fa;
            border-left-color: #007bff;
        }
        .suggestion-badge {
            cursor: pointer;
            transition: transform 0.2s;
        }
        .suggestion-badge:hover {
            transform: scale(1.05);
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .export-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }
        .top-suggestion {
            font-size: 1.1rem;
            font-weight: bold;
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
                        <h1 class="m-0"><i class="fas fa-file-excel"></i> Bulk Search Results</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="/">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('nice-classification.index') }}">Nice Classification</a></li>
                            <li class="breadcrumb-item active">Bulk Results</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                
                <!-- Statistics -->
                <div class="stats-card">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <h2 class="mb-0">{{ $results['total_rows'] }}</h2>
                            <p class="mb-0">Total Rows</p>
                        </div>
                        <div class="col-md-3">
                            <h2 class="mb-0 text-success">{{ $results['processed'] }}</h2>
                            <p class="mb-0">Processed</p>
                        </div>
                        <div class="col-md-3">
                            <h2 class="mb-0 text-warning">{{ $results['skipped'] }}</h2>
                            <p class="mb-0">Skipped (Empty)</p>
                        </div>
                        <div class="col-md-3">
                            <h2 class="mb-0">{{ collect($results['results'])->sum('suggested_count') }}</h2>
                            <p class="mb-0">Total Suggestions</p>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="card">
                    <div class="card-header bg-primary">
                        <h3 class="card-title"><i class="fas fa-tools"></i> Actions</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <button onclick="exportToExcel()" class="btn btn-success btn-block">
                                    <i class="fas fa-file-excel"></i> Export to Excel
                                </button>
                            </div>
                            <div class="col-md-4">
                                <button onclick="exportToCSV()" class="btn btn-info btn-block">
                                    <i class="fas fa-file-csv"></i> Export to CSV
                                </button>
                            </div>
                            <div class="col-md-4">
                                <a href="{{ route('nice-classification.index', ['country_id' => $countryId, 'language' => $language]) }}" class="btn btn-secondary btn-block">
                                    <i class="fas fa-search-plus"></i> New Search
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Results Table -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-list"></i> 
                            Classification Results ({{ count($results['results']) }} Products)
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" id="resultsTable">
                                <thead class="bg-light">
                                    <tr>
                                        <th style="width: 50px">#</th>
                                        <th>Product Name</th>
                                        <th style="width: 200px">Top Suggestion</th>
                                        <th>All Suggestions</th>
                                        <th style="width: 100px" class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($results['results'] as $index => $result)
                                        <tr class="result-row" data-product="{{ $result['product_name'] }}">
                                            <td class="text-muted">{{ $index + 1 }}</td>
                                            <td>
                                                <strong>{{ $result['product_name'] }}</strong>
                                            </td>
                                            <td>
                                                @if($result['top_suggestion'])
                                                    <span class="badge badge-primary badge-lg top-suggestion" style="background-color: {{ $result['top_suggestion']['color'] }}">
                                                        <i class="fas {{ $result['top_suggestion']['icon'] }}"></i>
                                                        Class {{ $result['top_suggestion']['number'] }}
                                                    </span>
                                                    <br>
                                                    <small class="text-muted">{{ $result['top_suggestion']['title'] }}</small>
                                                @else
                                                    <span class="badge badge-secondary">No Match</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($result['suggested_count'] > 0)
                                                    @foreach($result['suggestions'] as $suggestion)
                                                        <span class="badge badge-info suggestion-badge m-1" 
                                                              onclick="viewClass({{ $suggestion['number'] }})"
                                                              title="{{ $suggestion['title'] }} - Score: {{ $suggestion['score'] }}">
                                                            Class {{ $suggestion['number'] }}
                                                        </span>
                                                    @endforeach
                                                    <br>
                                                    <small class="text-success">{{ $result['suggested_count'] }} suggestion(s)</small>
                                                @else
                                                    <span class="text-muted">No suggestions found</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($result['top_suggestion'])
                                                    <a href="{{ route('nice-classification.show', ['classNumber' => $result['top_suggestion']['number'], 'country_id' => $countryId, 'language' => $language]) }}" 
                                                       class="btn btn-sm btn-outline-primary" 
                                                       target="_blank" 
                                                       title="View Class Details">
                                                        <i class="fas fa-external-link-alt"></i>
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Summary by Class -->
                <div class="card">
                    <div class="card-header bg-info">
                        <h3 class="card-title"><i class="fas fa-chart-pie"></i> Summary by Class</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        @php
                            $classCounts = [];
                            foreach($results['results'] as $result) {
                                if($result['top_suggestion']) {
                                    $classNum = $result['top_suggestion']['number'];
                                    if(!isset($classCounts[$classNum])) {
                                        $classCounts[$classNum] = [
                                            'count' => 0,
                                            'title' => $result['top_suggestion']['title'],
                                            'color' => $result['top_suggestion']['color'],
                                            'icon' => $result['top_suggestion']['icon'],
                                        ];
                                    }
                                    $classCounts[$classNum]['count']++;
                                }
                            }
                            ksort($classCounts);
                        @endphp

                        @if(count($classCounts) > 0)
                            <div class="row">
                                @foreach($classCounts as $classNum => $data)
                                    <div class="col-md-4 mb-3">
                                        <div class="info-box" style="border-left: 4px solid {{ $data['color'] }}">
                                            <span class="info-box-icon" style="background-color: {{ $data['color'] }}">
                                                <i class="fas {{ $data['icon'] }}"></i>
                                            </span>
                                            <div class="info-box-content">
                                                <span class="info-box-text">Class {{ $classNum }}</span>
                                                <span class="info-box-number">{{ $data['count'] }} product(s)</span>
                                                <small class="text-muted">{{ $data['title'] }}</small>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted">No classifications found</p>
                        @endif
                    </div>
                </div>

                <!-- Back Button -->
                <div class="text-center mb-4">
                    <a href="{{ route('nice-classification.index', ['country_id' => $countryId, 'language' => $language]) }}" class="btn btn-lg btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Classification Browser
                    </a>
                </div>

            </div>
        </section>
    </div>

    @include('layouts.footer')
</div>

@include('layouts.footerscript')

<script>
// Results data for export
const resultsData = @json($results['results']);

function viewClass(classNumber) {
    const url = `{{ route('nice-classification.show', ['classNumber' => ':classNumber', 'country_id' => $countryId, 'language' => $language]) }}`.replace(':classNumber', classNumber);
    window.open(url, '_blank');
}

function exportToExcel() {
    let csvContent = "Product Name,Top Class,Top Class Title,All Suggested Classes\n";
    
    resultsData.forEach(result => {
        const productName = `"${result.product_name}"`;
        const topClass = result.top_suggestion ? result.top_suggestion.number : 'N/A';
        const topTitle = result.top_suggestion ? `"${result.top_suggestion.title}"` : 'N/A';
        const allClasses = result.suggestions.map(s => `Class ${s.number}`).join('; ');
        
        csvContent += `${productName},${topClass},${topTitle},"${allClasses}"\n`;
    });
    
    // Create blob and download
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', 'nice_classification_results.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function exportToCSV() {
    exportToExcel(); // Same function works for CSV
}
</script>

</body>
</html>

