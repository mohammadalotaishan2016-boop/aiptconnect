<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Search Results - Product Recogniser</title>
  @include('layouts.headerscript')
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic&display=swap" rel="stylesheet">
  <style>
    .arabic-text {
      font-family: 'Noto Sans Arabic', sans-serif;
    }
    .similarity-badge {
      font-size: 1.2rem;
      font-weight: bold;
      padding: 8px 15px;
      border-radius: 20px;
    }
    .similarity-high {
      background-color: #28a745;
      color: white;
    }
    .similarity-medium {
      background-color: #ffc107;
      color: #000;
    }
    .similarity-low {
      background-color: #dc3545;
      color: white;
    }
    .result-card {
      transition: all 0.3s;
      border-left: 5px solid #007bff;
    }
    .result-card:hover {
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
      transform: translateX(5px);
    }
    .result-card.high-similarity {
      border-left-color: #28a745;
    }
    .result-card.medium-similarity {
      border-left-color: #ffc107;
    }
    .result-card.low-similarity {
      border-left-color: #dc3545;
    }
    .stats-box {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }
    .comparison-section {
      background-color: #f8f9fa;
      border: 2px solid #e9ecef;
      border-radius: 10px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .comparison-item {
      background-color: white;
      border: 1px solid #dee2e6;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 10px;
      transition: all 0.3s;
    }
    .comparison-item:hover {
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .comparison-item.selected {
      border-color: #007bff;
      background-color: #e3f2fd;
    }
    .selection-controls {
      background-color: white;
      border: 1px solid #dee2e6;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 20px;
      position: sticky;
      top: 20px;
      z-index: 100;
    }
    .pdf-export-btn {
      background: linear-gradient(45deg, #dc3545, #c82333);
      border: none;
      color: white;
      padding: 12px 25px;
      border-radius: 25px;
      font-weight: bold;
      transition: all 0.3s;
    }
    .pdf-export-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
      color: white;
    }
    .comparison-badge {
      font-size: 0.9rem;
      padding: 5px 12px;
      border-radius: 15px;
      font-weight: bold;
    }
    .comparison-badge.search-term {
      background-color: #17a2b8;
      color: white;
    }
    .comparison-badge.match {
      background-color: #28a745;
      color: white;
    }
    .filter-badge {
      cursor: pointer;
      transition: all 0.3s;
    }
    .filter-badge:hover {
      transform: scale(1.1);
    }
    .export-btn {
      position: fixed;
      bottom: 30px;
      right: 30px;
      z-index: 1000;
      box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  @include('layouts.navbar')
  @include('trademarks::layouts.sidebar')

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-chart-bar"></i> Search Results</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('recogniser.dashboard') }}">Product Recogniser</a></li>
              <li class="breadcrumb-item active">Results</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container">

        <!-- Search Summary -->
        <div class="stats-box">
          <div class="row">
            <div class="col-md-8">
              <h3><i class="fas fa-search"></i> Search Summary</h3>
              @if($searchMode === 'word')
                <p class="mb-1"><strong>Search Term:</strong> <span class="arabic-text">{{ $searchTerm ?? '' }}</span></p>
                <p class="mb-1"><strong>Language:</strong> {{ $language === 'ar' ? 'Arabic (العربية)' : 'English' }}</p>
              @else
                <p class="mb-1"><strong>Search Type:</strong> Excel File Upload (Batch Processing)</p>
              @endif
              <p class="mb-0"><strong>Search Algorithms:</strong> 
                @foreach($searchModes as $mode)
                  <span class="badge badge-light mr-1">
                    @if($mode === 'exact') <i class="fas fa-equals"></i> Exact
                    @elseif($mode === 'fuzzy') <i class="fas fa-not-equal"></i> Fuzzy
                    @elseif($mode === 'phonetic') <i class="fas fa-volume-up"></i> Phonetic
                    @elseif($mode === 'semantic') <i class="fas fa-brain"></i> Synonym
                    @endif
                  </span>
                @endforeach
              </p>
            </div>
            <div class="col-md-4 text-right">
              <h2><i class="fas fa-database"></i> {{ $totalResults }}</h2>
              <p>Results Found</p>
            </div>
          </div>
        </div>

        @if($totalResults > 0)
          <!-- Selection Controls -->
          <div class="selection-controls">
            <div class="row">
              <div class="col-md-8">
                <h5><i class="fas fa-mouse-pointer"></i> Selection Controls</h5>
                <p class="mb-2">Select items to compare and export:</p>
                <div class="btn-group mb-2" role="group">
                  <button type="button" class="btn btn-outline-primary btn-sm" onclick="selectAll()">
                    <i class="fas fa-check-square"></i> Select All
                  </button>
                  <button type="button" class="btn btn-outline-secondary btn-sm" onclick="deselectAll()">
                    <i class="fas fa-square"></i> Deselect All
                  </button>
                  <button type="button" class="btn btn-outline-info btn-sm" onclick="selectHighSimilarity()">
                    <i class="fas fa-star"></i> Select High Similarity Only
                  </button>
                </div>
                <small class="text-muted">
                  <span id="selectedCount">0</span> items selected
                </small>
              </div>
              <div class="col-md-4 text-right">
                <button type="button" class="pdf-export-btn" onclick="exportSelectedToPDF()" disabled id="exportBtn">
                  <i class="fas fa-download"></i> Export Reports (TXT + Excel)
                </button>
              </div>
            </div>
          </div>
        @endif

        @if($totalResults === 0)
          <!-- No Results -->
          <div class="card">
            <div class="card-body text-center py-5">
              <i class="fas fa-search fa-5x text-muted mb-3"></i>
              <h3>No Similar Products Found</h3>
              <p class="text-muted">Try adjusting your search parameters or enabling more search algorithms.</p>
              <a href="{{ $searchMode === 'word' ? route('recogniser.word.form') : route('recogniser.excel.form') }}" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Try Another Search
              </a>
            </div>
          </div>
        @else

          <!-- Filter Badges -->
          <div class="card">
            <div class="card-body">
              <h5><i class="fas fa-filter"></i> Filter by Similarity:</h5>
              <button class="btn btn-outline-secondary filter-badge" data-filter="all" onclick="filterResults('all')">
                <i class="fas fa-list"></i> All ({{ $totalResults }})
              </button>
              <button class="btn btn-outline-success filter-badge" data-filter="high" onclick="filterResults('high')">
                <i class="fas fa-check-circle"></i> High (≥85%)
              </button>
              <button class="btn btn-outline-warning filter-badge" data-filter="medium" onclick="filterResults('medium')">
                <i class="fas fa-exclamation-triangle"></i> Medium (60-84%)
              </button>
              <button class="btn btn-outline-danger filter-badge" data-filter="low" onclick="filterResults('low')">
                <i class="fas fa-times-circle"></i> Low (50-59%)
              </button>
            </div>
          </div>

          <!-- Results Display -->
          @if($searchMode === 'excel')
            <!-- Excel Results (Grouped by Row) -->
            @foreach($results as $rowNumber => $rowResults)
              <div class="card result-group">
                <div class="card-header bg-info">
                  <h5 class="mb-0">
                    <i class="fas fa-table"></i> Row #{{ $rowNumber }}
                    <span class="badge badge-light ml-2">{{ count($rowResults) }} matches</span>
                    @if(count($rowResults) > 0)
                      <span class="badge badge-secondary ml-2">Request: <span class="arabic-text">{{ $rowResults[0]['request'] ?? '' }}</span></span>
                    @endif
                  </h5>
                </div>
                <div class="card-body">
                  <!-- Comparison Section for this row -->
                  @if(count($rowResults) > 0)
                    <div class="comparison-section mb-4">
                      <h6><i class="fas fa-balance-scale"></i> Comparison Values for Row #{{ $rowNumber }}</h6>
                      <div class="row">
                        <div class="col-md-6">
                          <div class="comparison-item">
                            <span class="comparison-badge search-term">Search Term</span>
                            <p class="mt-2 mb-1"><strong>English:</strong> {{ $rowResults[0]['search_term'] ?? 'N/A' }}</p>
                            @if(!empty($rowResults[0]['search_language']) && $rowResults[0]['search_language'] === 'ar')
                              <p class="mb-0"><strong>Arabic:</strong> <span class="arabic-text">{{ $rowResults[0]['search_term'] ?? 'N/A' }}</span></p>
                            @endif
                            <p class="mb-0"><strong>Class:</strong> {{ $rowResults[0]['class'] ?? 'N/A' }}</p>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="comparison-item">
                            <span class="comparison-badge match">Database Match</span>
                            <p class="mt-2 mb-1"><strong>English:</strong> {{ $rowResults[0]['en_name'] ?? 'N/A' }}</p>
                            <p class="mb-1"><strong>Arabic:</strong> <span class="arabic-text">{{ $rowResults[0]['ar_name'] ?? 'N/A' }}</span></p>
                            <p class="mb-0"><strong>Similarity:</strong> {{ $rowResults[0]['similarity_percentage'] ?? 0 }}%</p>
                          </div>
                        </div>
                      </div>
                    </div>
                  @endif

                  <div class="row">
                    @foreach($rowResults as $index => $result)
                      @php
                        $similarityClass = $result['similarity_level'] ?? 'low';
                        $uniqueId = 'result_' . $rowNumber . '_' . $index;
                      @endphp
                      <div class="col-md-6 mb-3 result-item" data-similarity="{{ $similarityClass }}">
                        <div class="card result-card {{ $similarityClass }}-similarity">
                          <div class="card-body">
                            <div class="row">
                              <div class="col-1">
                                <div class="form-check">
                                  <input type="checkbox" class="form-check-input result-checkbox" 
                                         id="{{ $uniqueId }}" 
                                         data-result='@json($result)'
                                         data-row="{{ $rowNumber }}"
                                         onchange="updateSelection()">
                                  <label class="form-check-label" for="{{ $uniqueId }}"></label>
                                </div>
                              </div>
                              <div class="col-7">
                                <h5 class="card-title arabic-text">{{ $result['ar_name'] ?? 'N/A' }}</h5>
                                <p class="card-text text-muted">{{ $result['en_name'] ?? 'N/A' }}</p>
                                <p class="mb-1"><small><i class="fas fa-tag"></i> Class: {{ $result['class'] ?? 'N/A' }}</small></p>
                                @if(!empty($result['product_number']))
                                  <p class="mb-0"><small><i class="fas fa-hashtag"></i> Product #: {{ $result['product_number'] }}</small></p>
                                @endif
                              </div>
                              <div class="col-4 text-right">
                                <span class="similarity-badge similarity-{{ $similarityClass }}">
                                  {{ $result['similarity_percentage'] ?? 0 }}%
                                </span>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    @endforeach
                  </div>
                </div>
              </div>
            @endforeach
          @else
            <!-- Word Search Results (Flat List) -->
            <div class="card">
              <div class="card-body">
                <div class="row">
                  @foreach($results as $result)
                    @php
                      $similarityClass = $result['similarity_level'] ?? 'low';
                    @endphp
                    <div class="col-md-6 mb-3 result-item" data-similarity="{{ $similarityClass }}">
                      <div class="card result-card {{ $similarityClass }}-similarity">
                        <div class="card-body">
                          <div class="row">
                            <div class="col-8">
                              <h5 class="card-title arabic-text">{{ $result['ar_name'] ?? 'N/A' }}</h5>
                              <p class="card-text text-muted">{{ $result['en_name'] ?? 'N/A' }}</p>
                              <p class="mb-1"><small><i class="fas fa-tag"></i> Class: {{ $result['class'] ?? 'N/A' }}</small></p>
                              @if(!empty($result['product_number']))
                                <p class="mb-0"><small><i class="fas fa-hashtag"></i> Product #: {{ $result['product_number'] }}</small></p>
                              @endif
                            </div>
                            <div class="col-4 text-right">
                              <span class="similarity-badge similarity-{{ $similarityClass }}">
                                {{ $result['similarity_percentage'] ?? 0 }}%
                              </span>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          @endif

          <!-- Export Button -->
          <button class="btn btn-danger btn-lg export-btn" id="exportPdfBtn">
            <i class="fas fa-file-pdf"></i> Export to PDF
          </button>

        @endif

        <!-- Action Buttons -->
        <div class="card">
          <div class="card-body text-center">
            <a href="{{ $searchMode === 'word' ? route('recogniser.word.form') : route('recogniser.excel.form') }}" class="btn btn-primary btn-lg">
              <i class="fas fa-search"></i> New Search
            </a>
            <a href="{{ route('recogniser.dashboard') }}" class="btn btn-secondary btn-lg">
              <i class="fas fa-home"></i> Dashboard
            </a>
          </div>
        </div>

      </div>
    </section>
  </div>

  @include('layouts.footer')
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('layouts.footerscript')
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
// Selection and PDF Export Functions
let selectedResults = [];

function updateSelection() {
  console.log('updateSelection called');
  const checkboxes = document.querySelectorAll('.result-checkbox:checked');
  console.log('Found checked checkboxes:', checkboxes.length);
  
  selectedResults = Array.from(checkboxes).map(cb => ({
    id: cb.id,
    data: JSON.parse(cb.dataset.result),
    row: cb.dataset.row
  }));
  
  console.log('Updated selectedResults:', selectedResults.length);
  document.getElementById('selectedCount').textContent = selectedResults.length;
  document.getElementById('exportBtn').disabled = selectedResults.length === 0;
}

function selectAll() {
  document.querySelectorAll('.result-checkbox').forEach(cb => cb.checked = true);
  updateSelection();
}

function deselectAll() {
  document.querySelectorAll('.result-checkbox').forEach(cb => cb.checked = false);
  updateSelection();
}

function selectHighSimilarity() {
  document.querySelectorAll('.result-checkbox').forEach(cb => cb.checked = false);
  document.querySelectorAll('.result-checkbox[data-result*="high"]').forEach(cb => cb.checked = true);
  updateSelection();
}

function exportSelectedToPDF() {
  const button = document.getElementById('exportBtn');
  const originalHtml = button.innerHTML;
  button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating PDF...';
  button.disabled = true;

  try {
    // Group results by row
    const groupedByRow = {};
    selectedResults.forEach(result => {
      if (!groupedByRow[result.row]) {
        groupedByRow[result.row] = [];
      }
      groupedByRow[result.row].push(result);
    });

    // Create professional text report
    let reportText = `╔══════════════════════════════════════════════════════════════════════════════════════════╗\n`;
    reportText += `║                                    PRODUCT COMPARISON REPORT                              ║\n`;
    reportText += `║                                                                                            ║\n`;
    reportText += `║  Generated on: ${new Date().toLocaleString().padEnd(50)} ║\n`;
    reportText += `║  Total Selected Items: ${selectedResults.length.toString().padEnd(45)} ║\n`;
    reportText += `║  Number of Rows: ${Object.keys(groupedByRow).length.toString().padEnd(48)} ║\n`;
    reportText += `╚══════════════════════════════════════════════════════════════════════════════════════════╝\n\n`;

    // Add each row group
    Object.keys(groupedByRow).forEach(rowNumber => {
      const rowResults = groupedByRow[rowNumber];
      const firstResult = rowResults[0];
      
      reportText += `┌────────────────────────────────────────────────────────────────────────────────────────────┐\n`;
      reportText += `│ ROW #${rowNumber} - SEARCH TERM: ${(firstResult.data.search_term || 'N/A').padEnd(55)} │\n`;
      reportText += `├────────────────────────────────────────────────────────────────────────────────────────────┤\n`;
      reportText += `│ Class: ${(firstResult.data.class || 'N/A').toString().padEnd(75)} │\n`;
      reportText += `│ Matches Found: ${rowResults.length.toString().padEnd(66)} │\n`;
      reportText += `├────────────────────────────────────────────────────────────────────────────────────────────┤\n`;
      reportText += `│ No │ English Name (30) │ Arabic Name (30) │ Product # │ Similarity │ Match Strategy │\n`;
      reportText += `├────┼───────────────────┼──────────────────┼──────────┼────────────┼────────────────┤\n`;

      rowResults.forEach((result, index) => {
        const english = (result.data.en_name || 'N/A').substring(0, 30).padEnd(30);
        const arabic = (result.data.ar_name || 'N/A').substring(0, 30).padEnd(30);
        const productNum = (result.data.product_number || 'N/A').toString().padEnd(8);
        const similarity = `${result.data.similarity_percentage || 0}%`.padEnd(10);
        const strategy = (result.data.match_strategy || 'N/A').padEnd(14);
        
        reportText += `│ ${(index + 1).toString().padStart(2)} │ ${english} │ ${arabic} │ ${productNum} │ ${similarity} │ ${strategy} │\n`;
      });

      reportText += `└────────────────────────────────────────────────────────────────────────────────────────────┘\n\n`;
    });

    // Create and download text file
    const textBlob = new Blob([reportText], { type: 'text/plain' });
    const textUrl = window.URL.createObjectURL(textBlob);
    const textLink = document.createElement('a');
    textLink.href = textUrl;
    textLink.download = `Product_Comparison_Report_${new Date().toISOString().split('T')[0]}.txt`;
    document.body.appendChild(textLink);
    textLink.click();
    document.body.removeChild(textLink);
    window.URL.revokeObjectURL(textUrl);

    // Create Excel data
    let csvContent = 'Row,Search Term,Class,English Name,Arabic Name,Product Number,Similarity %,Match Strategy\n';
    
    Object.keys(groupedByRow).forEach(rowNumber => {
      const rowResults = groupedByRow[rowNumber];
      const firstResult = rowResults[0];
      
      rowResults.forEach(result => {
        csvContent += `"${rowNumber}","${firstResult.data.search_term || ''}","${result.data.class || ''}","${result.data.en_name || ''}","${result.data.ar_name || ''}","${result.data.product_number || ''}","${result.data.similarity_percentage || 0}","${result.data.match_strategy || ''}"\n`;
      });
    });

    // Create and download Excel file
    const csvBlob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const csvUrl = window.URL.createObjectURL(csvBlob);
    const csvLink = document.createElement('a');
    csvLink.href = csvUrl;
    csvLink.download = `Product_Comparison_Report_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(csvLink);
    csvLink.click();
    document.body.removeChild(csvLink);
    window.URL.revokeObjectURL(csvUrl);

    button.innerHTML = originalHtml;
    button.disabled = false;
    alert('Reports exported successfully!\n\n📄 Text Report: Professional formatted report\n📊 Excel File: CSV format for data analysis');

  } catch (error) {
    console.error('Export error:', error);
    button.innerHTML = originalHtml;
    button.disabled = false;
    alert('Export failed: ' + error.message);
  }
}

function generateSimpleHTMLContent() {
  const currentDate = new Date().toLocaleString();
  
  // Group by row
  const groupedByRow = {};
  selectedResults.forEach(result => {
    if (!groupedByRow[result.row]) {
      groupedByRow[result.row] = [];
    }
    groupedByRow[result.row].push(result);
  });
  
  let html = `
    <div style="font-family: Arial, sans-serif; color: black; background: white;">
      <div style="text-align: center; margin-bottom: 30px; border-bottom: 2px solid #007bff; padding-bottom: 20px;">
        <h1 style="color: #007bff; margin: 0; font-size: 24px;">Product Comparison Report</h1>
        <p style="color: #666; margin: 10px 0 0 0; font-size: 14px;">Generated on: ${currentDate}</p>
        <p style="color: #666; margin: 5px 0 0 0; font-size: 14px;">Selected Items: ${selectedResults.length}</p>
      </div>
  `;
  
  // Generate content for each row
  Object.keys(groupedByRow).forEach(rowNumber => {
    const rowResults = groupedByRow[rowNumber];
    const firstResult = rowResults[0];
    
    html += `
      <div style="margin-bottom: 30px; border: 1px solid #ddd; padding: 20px; page-break-inside: avoid;">
        <h2 style="color: #007bff; margin-bottom: 20px; font-size: 18px;">Row #${rowNumber}</h2>
        
        <div style="margin-bottom: 20px;">
          <div style="display: inline-block; width: 48%; margin-right: 2%; padding: 15px; background: #f8f9fa; vertical-align: top; border: 1px solid #ddd;">
            <h3 style="color: #17a2b8; margin-top: 0; font-size: 16px;">Search Term</h3>
            <p style="margin: 5px 0;"><strong>English:</strong> ${firstResult.data.search_term || 'N/A'}</p>
            <p style="margin: 5px 0;"><strong>Class:</strong> ${firstResult.data.class || 'N/A'}</p>
            <p style="margin: 5px 0;"><strong>Language:</strong> ${firstResult.data.search_language || 'en'}</p>
          </div>
          <div style="display: inline-block; width: 48%; padding: 15px; background: #f8f9fa; vertical-align: top; border: 1px solid #ddd;">
            <h3 style="color: #28a745; margin-top: 0; font-size: 16px;">Database Matches</h3>
            <p style="margin: 5px 0;"><strong>Total Matches:</strong> ${rowResults.length}</p>
            <p style="margin: 5px 0;"><strong>High Similarity:</strong> ${rowResults.filter(r => r.data.similarity_level === 'high').length}</p>
            <p style="margin: 5px 0;"><strong>Medium Similarity:</strong> ${rowResults.filter(r => r.data.similarity_level === 'medium').length}</p>
            <p style="margin: 5px 0;"><strong>Low Similarity:</strong> ${rowResults.filter(r => r.data.similarity_level === 'low').length}</p>
          </div>
        </div>
        
        <h3 style="font-size: 16px; margin-bottom: 10px;">Selected Products:</h3>
        <table style="width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 12px; border: 1px solid #ddd;">
          <thead>
            <tr style="background: #007bff; color: white;">
              <th style="padding: 8px; border: 1px solid #ddd; text-align: left;">English Name</th>
              <th style="padding: 8px; border: 1px solid #ddd; text-align: left;">Arabic Name</th>
              <th style="padding: 8px; border: 1px solid #ddd; text-align: center;">Class</th>
              <th style="padding: 8px; border: 1px solid #ddd; text-align: center;">Product #</th>
              <th style="padding: 8px; border: 1px solid #ddd; text-align: center;">Similarity</th>
            </tr>
          </thead>
          <tbody>
  `;
    
    rowResults.forEach(result => {
      html += `
        <tr>
          <td style="padding: 8px; border: 1px solid #ddd;">${result.data.en_name || 'N/A'}</td>
          <td style="padding: 8px; border: 1px solid #ddd; direction: rtl; text-align: right;">${result.data.ar_name || 'N/A'}</td>
          <td style="padding: 8px; border: 1px solid #ddd; text-align: center;">${result.data.class || 'N/A'}</td>
          <td style="padding: 8px; border: 1px solid #ddd; text-align: center;">${result.data.product_number || 'N/A'}</td>
          <td style="padding: 8px; border: 1px solid #ddd; text-align: center; background: ${getSimilarityColor(result.data.similarity_level)};">
            ${result.data.similarity_percentage || 0}%
          </td>
        </tr>
      `;
    });
    
    html += `
          </tbody>
        </table>
      </div>
    `;
  });
  
  html += `
    </div>
  `;
  
  return html;
}

function getSimilarityColor(level) {
  switch(level) {
    case 'high': return '#d4edda';
    case 'medium': return '#fff3cd';
    case 'low': return '#f8d7da';
    default: return '#f8f9fa';
  }
}

$(function() {
  // Filter results function
  window.filterResults = function(level) {
    const items = document.querySelectorAll('.result-item');
    let visibleCount = 0;
    
    items.forEach(item => {
      if (level === 'all' || item.dataset.similarity === level) {
        item.style.display = 'block';
        visibleCount++;
      } else {
        item.style.display = 'none';
      }
    });
    
    // Update active filter button
    document.querySelectorAll('.filter-badge').forEach(btn => {
      btn.classList.remove('btn-primary', 'btn-outline-secondary', 'btn-outline-success', 'btn-outline-warning', 'btn-outline-danger');
      if (btn.dataset.filter === level) {
        btn.classList.add('btn-primary');
      } else {
        const filterType = btn.dataset.filter;
        if (filterType === 'high') btn.classList.add('btn-outline-success');
        else if (filterType === 'medium') btn.classList.add('btn-outline-warning');
        else if (filterType === 'low') btn.classList.add('btn-outline-danger');
        else btn.classList.add('btn-outline-secondary');
      }
    });
  };

  // Make the PDF export function globally accessible
  window.exportSelectedToPDF = exportSelectedToPDF;

  // Count similarity levels
  const highCount = document.querySelectorAll('[data-similarity="high"]').length;
  const mediumCount = document.querySelectorAll('[data-similarity="medium"]').length;
  const lowCount = document.querySelectorAll('[data-similarity="low"]').length;
  
  // Update filter button counts
  document.querySelector('[data-filter="high"]').innerHTML = `<i class="fas fa-check-circle"></i> High (${highCount})`;
  document.querySelector('[data-filter="medium"]').innerHTML = `<i class="fas fa-exclamation-triangle"></i> Medium (${mediumCount})`;
  document.querySelector('[data-filter="low"]').innerHTML = `<i class="fas fa-times-circle"></i> Low (${lowCount})`;
});
</script>

</body>
</html>

