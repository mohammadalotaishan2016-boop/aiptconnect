<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Excel Search Results</title>
  @include('layouts.headerscript')
  <style>
    .row-section {
        margin-bottom: 40px;
        border: 2px solid #dee2e6;
        border-radius: 10px;
        padding: 20px;
    }
    .row-section.selected {
        border-color: #28a745;
        background-color: #f0fff4;
    }
    .product-row:hover {
        background-color: #f8f9fa;
        cursor: pointer;
    }
    .selected-product {
        background-color: #e7f3ff;
        border-left: 4px solid #007bff;
    }
    .rtl-text {
        direction: rtl;
        text-align: right;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('layouts.navbar')

  <!-- Main Sidebar Container -->
  @include('trademarks::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-search-plus"></i> Excel Search Results</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('recogniser.dashboard') }}">Product Recogniser</a></li>
              <li class="breadcrumb-item active">Excel Results</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Progress Summary -->
        <div class="row">
          <div class="col-12">
            <div class="card bg-gradient-info">
              <div class="card-body">
                <h4 class="text-white">
                  <i class="fas fa-file-excel"></i> 
                  Batch ID: <strong>{{ $batch_id }}</strong>
                </h4>
                <p class="text-white mb-0">
                  Total Rows: {{ count($results) }} | 
                  Ready for confirmation
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Selection Form -->
        <form method="POST" action="{{ route('recogniser.enhanced.excel.confirm', $batch_id) }}" id="selectionForm">
          @csrf

          @foreach($results as $index => $rowResult)
          <div class="row-section" data-row-number="{{ $rowResult['row_number'] }}">
            <div class="row">
              <div class="col-12">
                <!-- Row Header -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <h4>
                    <span class="badge badge-secondary">Row {{ $rowResult['row_number'] }}</span>
                    @if($rowResult['data']['en_name'])
                      <span class="ml-2">{{ $rowResult['data']['en_name'] }}</span>
                    @endif
                    @if($rowResult['data']['ar_name'])
                      <span class="ml-2 rtl-text">{{ $rowResult['data']['ar_name'] }}</span>
                    @endif
                  </h4>
                  <div>
                    @if($rowResult['data']['class'])
                      <span class="badge badge-primary">Class {{ $rowResult['data']['class'] }}</span>
                    @endif
                  </div>
                </div>

                @if(!$rowResult['is_valid'])
                  <!-- Validation Errors -->
                  <div class="callout callout-danger">
                    <h5>Validation Errors:</h5>
                    <ul class="mb-0">
                      @foreach($rowResult['errors'] as $error)
                        <li>{{ $error }}</li>
                      @endforeach
                    </ul>
                  </div>
                @else
                  <!-- Search Results for this row -->
                  @if($rowResult['search_results'])
                    
                    <!-- EXACT MATCHES -->
                    @if(count($rowResult['search_results']['exact']) > 0)
                    <div class="card card-success card-outline mb-3">
                      <div class="card-header">
                        <h5 class="mb-0">
                          <i class="fas fa-check-circle text-success"></i>
                          Exact Matches ({{ count($rowResult['search_results']['exact']) }})
                        </h5>
                      </div>
                      <div class="card-body p-0">
                        <table class="table table-hover table-sm m-0">
                          <thead>
                            <tr>
                              <th width="5%">Select</th>
                              <th>Product #</th>
                              <th>English Name</th>
                              <th>Arabic Name</th>
                              <th>Class</th>
                              <th>Confidence</th>
                            </tr>
                          </thead>
                          <tbody>
                            @foreach($rowResult['search_results']['exact'] as $product)
                            <tr class="product-row" onclick="selectRowProduct({{ $rowResult['row_number'] }}, {{ $product['id'] }}, 'exact', {{ $product['confidence_score'] }}, this)">
                              <td>
                                <input type="radio" 
                                       name="row_{{ $rowResult['row_number'] }}_product" 
                                       value="{{ $product['id'] }}"
                                       data-row="{{ $rowResult['row_number'] }}"
                                       data-type="exact"
                                       data-confidence="{{ $product['confidence_score'] }}"
                                       data-search-term="{{ $rowResult['data']['en_name'] ?? $rowResult['data']['ar_name'] }}"
                                       data-search-lang="{{ $rowResult['data']['en_name'] ? 'en' : 'ar' }}"
                                       data-country="{{ $rowResult['data']['country_id'] }}"
                                       data-class="{{ $rowResult['data']['class'] }}">
                              </td>
                              <td><strong>{{ $product['product_number'] }}</strong></td>
                              <td>{{ $product['en_name'] }}</td>
                              <td class="rtl-text">{{ $product['ar_name'] }}</td>
                              <td><span class="badge badge-primary">{{ $product['class'] }}</span></td>
                              <td><span class="badge badge-success">{{ $product['confidence_score'] }}%</span></td>
                            </tr>
                            @endforeach
                          </tbody>
                        </table>
                      </div>
                    </div>
                    @endif

                    <!-- LIKE MATCHES -->
                    @if(count($rowResult['search_results']['like']) > 0)
                    <div class="card card-warning card-outline mb-3">
                      <div class="card-header">
                        <h5 class="mb-0">
                          <i class="fas fa-not-equal text-warning"></i>
                          Like Matches ({{ count($rowResult['search_results']['like']) }})
                        </h5>
                      </div>
                      <div class="card-body p-0">
                        <table class="table table-hover table-sm m-0">
                          <thead>
                            <tr>
                              <th width="5%">Select</th>
                              <th>Product #</th>
                              <th>English Name</th>
                              <th>Arabic Name</th>
                              <th>Class</th>
                              <th>Confidence</th>
                            </tr>
                          </thead>
                          <tbody>
                            @foreach($rowResult['search_results']['like'] as $product)
                            <tr class="product-row" onclick="selectRowProduct({{ $rowResult['row_number'] }}, {{ $product['id'] }}, 'like', {{ $product['confidence_score'] }}, this)">
                              <td>
                                <input type="radio" 
                                       name="row_{{ $rowResult['row_number'] }}_product" 
                                       value="{{ $product['id'] }}"
                                       data-row="{{ $rowResult['row_number'] }}"
                                       data-type="like"
                                       data-confidence="{{ $product['confidence_score'] }}"
                                       data-search-term="{{ $rowResult['data']['en_name'] ?? $rowResult['data']['ar_name'] }}"
                                       data-search-lang="{{ $rowResult['data']['en_name'] ? 'en' : 'ar' }}"
                                       data-country="{{ $rowResult['data']['country_id'] }}"
                                       data-class="{{ $rowResult['data']['class'] }}">
                              </td>
                              <td>{{ $product['product_number'] }}</td>
                              <td>{{ $product['en_name'] }}</td>
                              <td class="rtl-text">{{ $product['ar_name'] }}</td>
                              <td><span class="badge badge-primary">{{ $product['class'] }}</span></td>
                              <td><span class="badge badge-warning">{{ $product['confidence_score'] }}%</span></td>
                            </tr>
                            @endforeach
                          </tbody>
                        </table>
                      </div>
                    </div>
                    @endif

                    <!-- SYNONYM MATCHES -->
                    @if(count($rowResult['search_results']['synonym']) > 0)
                    <div class="card card-info card-outline mb-3">
                      <div class="card-header">
                        <h5 class="mb-0">
                          <i class="fas fa-link text-info"></i>
                          Synonym Matches ({{ count($rowResult['search_results']['synonym']) }})
                        </h5>
                      </div>
                      <div class="card-body p-0">
                        <table class="table table-hover table-sm m-0">
                          <thead>
                            <tr>
                              <th width="5%">Select</th>
                              <th>Product #</th>
                              <th>English Name</th>
                              <th>Arabic Name</th>
                              <th>Class</th>
                              <th>Confidence</th>
                            </tr>
                          </thead>
                          <tbody>
                            @foreach($rowResult['search_results']['synonym'] as $product)
                            <tr class="product-row" onclick="selectRowProduct({{ $rowResult['row_number'] }}, {{ $product['id'] }}, 'synonym', {{ $product['confidence_score'] }}, this)">
                              <td>
                                <input type="radio" 
                                       name="row_{{ $rowResult['row_number'] }}_product" 
                                       value="{{ $product['id'] }}"
                                       data-row="{{ $rowResult['row_number'] }}"
                                       data-type="synonym"
                                       data-confidence="{{ $product['confidence_score'] }}"
                                       data-search-term="{{ $rowResult['data']['en_name'] ?? $rowResult['data']['ar_name'] }}"
                                       data-search-lang="{{ $rowResult['data']['en_name'] ? 'en' : 'ar' }}"
                                       data-country="{{ $rowResult['data']['country_id'] }}"
                                       data-class="{{ $rowResult['data']['class'] }}">
                              </td>
                              <td>{{ $product['product_number'] }}</td>
                              <td>{{ $product['en_name'] }}</td>
                              <td class="rtl-text">{{ $product['ar_name'] }}</td>
                              <td><span class="badge badge-primary">{{ $product['class'] }}</span></td>
                              <td><span class="badge badge-info">{{ $product['confidence_score'] }}%</span></td>
                            </tr>
                            @endforeach
                          </tbody>
                        </table>
                      </div>
                    </div>
                    @endif

                    <!-- No Results -->
                    @if(count($rowResult['search_results']['exact']) == 0 && 
                        count($rowResult['search_results']['like']) == 0 && 
                        count($rowResult['search_results']['synonym']) == 0)
                    <div class="callout callout-warning">
                      <p class="mb-0"><i class="fas fa-exclamation-triangle"></i> No products found for this row</p>
                    </div>
                    @endif

                    <!-- Option to skip this row -->
                    <div class="mt-2">
                      <label>
                        <input type="radio" 
                               name="row_{{ $rowResult['row_number'] }}_product" 
                               value=""
                               data-row="{{ $rowResult['row_number'] }}"
                               data-type="none">
                        <span class="text-muted ml-2">Skip this row (no selection)</span>
                      </label>
                    </div>

                  @endif
                @endif
              </div>
            </div>
          </div>
          @endforeach

          <!-- Confirm Button -->
          <div class="row">
            <div class="col-12">
              <div class="card bg-light">
                <div class="card-body text-center">
                  <h4>Review Your Selections</h4>
                  <p class="text-muted">Selected: <strong id="selectedCount">0</strong> of {{ count($results) }} rows</p>
                  
                  <div class="btn-group" role="group">
                    <button type="submit" class="btn btn-success btn-lg" id="confirmBtn">
                      <i class="fas fa-check-circle"></i> Confirm Selections
                    </button>
                    <a href="{{ url('recogniser/v2/excel/' . $batch_id . '/export') }}" 
                       class="btn btn-primary btn-lg" 
                       id="exportBtn"
                       download>
                      <i class="fas fa-file-alt"></i> Export to Text
                    </a>
                    <a href="{{ route('recogniser.enhanced.excel') }}" class="btn btn-default btn-lg">
                      <i class="fas fa-times"></i> Cancel
                    </a>
                  </div>
                  
                  <div class="mt-3">
                    <small class="text-muted">
                      <i class="fas fa-info-circle"></i> 
                      Export will generate a text file (.txt) with all search results formatted for easy reading
                    </small>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </form>

        <!-- Consolidated Selected Results Table (For Export) -->
        <div class="row mt-4">
          <div class="col-12">
            <div class="card card-success">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-check-circle"></i> Your Selected Products (For Export)
                </h3>
              </div>
              <div class="card-body">
                <div id="noSelectionsMessage" class="alert alert-info">
                  <i class="fas fa-info-circle"></i> 
                  <strong>No selections yet.</strong> Select products using the radio buttons above, then they will appear here for export.
                </div>
                
                <div id="selectionsTableContainer" style="display: none;">
                  <table id="selectedProductsTable" class="table table-bordered table-striped table-sm">
                    <thead>
                      <tr>
                        <th>Row #</th>
                        <th>Search Term</th>
                        <th>Language</th>
                        <th>Match Type</th>
                        <th>Product (EN)</th>
                        <th>Product (AR)</th>
                        <th>Class</th>
                        <th>Confidence</th>
                        <th>Product #</th>
                      </tr>
                    </thead>
                    <tbody id="selectedProductsBody">
                      <!-- Will be populated dynamically when user selects products -->
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

  @include('layouts.footer')
  
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('layouts.footerscript')

<script>
    // Track selections
    let selections = {};

    function selectRowProduct(rowNumber, productId, matchType, confidence, rowElement) {
        // Find and check the radio button
        const radio = rowElement.querySelector('input[type="radio"]');
        if (radio) {
            radio.checked = true;
        }

        // Highlight selected row
        const allRows = document.querySelectorAll(`[data-row-number="${rowNumber}"] .product-row`);
        allRows.forEach(r => r.classList.remove('selected-product'));
        rowElement.classList.add('selected-product');

        // Highlight section
        const section = document.querySelector(`[data-row-number="${rowNumber}"]`);
        section.classList.add('selected');

        // Store selection
        selections[rowNumber] = {
            productId: productId,
            matchType: matchType,
            confidence: confidence,
            searchTerm: radio.dataset.searchTerm,
            searchLang: radio.dataset.searchLang,
            countryId: radio.dataset.country,
            class: radio.dataset.class
        };

        // Update counter
        updateSelectionCount();
    }

    function updateSelectionCount() {
        const count = Object.keys(selections).length;
        document.getElementById('selectedCount').textContent = count;
        
        // Enable/disable confirm button
        const confirmBtn = document.getElementById('confirmBtn');
        if (count > 0) {
            confirmBtn.disabled = false;
            confirmBtn.classList.remove('btn-secondary');
            confirmBtn.classList.add('btn-success');
        } else {
            confirmBtn.disabled = true;
            confirmBtn.classList.remove('btn-success');
            confirmBtn.classList.add('btn-secondary');
        }
        
        // Update export table
        updateExportTable();
    }

    // Form submission handler
    document.getElementById('selectionForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Collect all selections
        const selectionsArray = [];
        
        const allRadios = document.querySelectorAll('input[type="radio"]:checked');
        allRadios.forEach(radio => {
            if (radio.value) {  // Skip empty values (none selected)
                selectionsArray.push({
                    row_number: parseInt(radio.dataset.row),
                    search_term: radio.dataset.searchTerm,
                    search_language: radio.dataset.searchLang,
                    selected_product_id: parseInt(radio.value),
                    match_type: radio.dataset.type,
                    confidence_score: parseFloat(radio.dataset.confidence),
                    country_id: radio.dataset.country ? parseInt(radio.dataset.country) : null,
                    class: radio.dataset.class ? parseInt(radio.dataset.class) : null
                });
            }
        });

        if (selectionsArray.length === 0) {
            alert('Please select at least one product or skip rows you don\'t want to save.');
            return;
        }

        // Create hidden input with selections
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selections';
        input.value = JSON.stringify(selectionsArray);
        this.appendChild(input);

        // Submit form
        this.submit();
    });

    // Update the export table when selections change
    function updateExportTable() {
        console.log('Updating export table...');
        
        const tbody = document.getElementById('selectedProductsBody');
        const noSelectionsMsg = document.getElementById('noSelectionsMessage');
        const tableContainer = document.getElementById('selectionsTableContainer');
        
        // Destroy DataTable first if it exists
        if ($.fn.DataTable.isDataTable('#selectedProductsTable')) {
            $('#selectedProductsTable').DataTable().destroy();
        }
        
        // Clear existing rows
        tbody.innerHTML = '';
        
        // Get all selected radio buttons
        const selectedRadios = document.querySelectorAll('input[type="radio"]:checked');
        
        console.log('Found ' + selectedRadios.length + ' selected radio buttons');
        
        if (selectedRadios.length === 0) {
            // Show message, hide table
            noSelectionsMsg.style.display = 'block';
            tableContainer.style.display = 'none';
            return;
        }
        
        // Hide message, show table
        noSelectionsMsg.style.display = 'none';
        tableContainer.style.display = 'block';
        
        // Collect all rows HTML first
        let rowsHTML = '';
        
        // Populate table with selected products
        selectedRadios.forEach((radio, index) => {
            if (radio.value) {
                console.log('Processing radio ' + index + ' for row ' + radio.dataset.row);
                
                // Get the product row to extract product details
                const productRow = radio.closest('tr');
                const cells = productRow.querySelectorAll('td');
                
                // Extract data
                const rowNum = radio.dataset.row;
                const searchTerm = radio.dataset.searchTerm || 'N/A';
                const language = (radio.dataset.searchLang || 'en').toUpperCase();
                const matchType = radio.dataset.type || 'exact';
                const productNum = cells.length > 1 ? cells[1].textContent.trim() : 'N/A';
                const enName = cells.length > 2 ? cells[2].textContent.trim() : 'N/A';
                const arName = cells.length > 3 ? cells[3].textContent.trim() : 'N/A';
                const productClass = cells.length > 4 ? cells[4].textContent.trim() : 'N/A';
                const confidence = radio.dataset.confidence || '0';
                
                // Determine row color class
                let rowClass = '';
                if (matchType === 'exact') {
                    rowClass = 'table-success';
                } else if (matchType === 'like') {
                    rowClass = 'table-warning';
                } else {
                    rowClass = 'table-info';
                }
                
                // Determine badge
                let badgeClass = matchType === 'exact' ? 'success' : (matchType === 'like' ? 'warning' : 'info');
                let badgeText = matchType.charAt(0).toUpperCase() + matchType.slice(1);
                
                // Build row HTML
                rowsHTML += `
                    <tr class="${rowClass}">
                        <td>${rowNum}</td>
                        <td>${searchTerm}</td>
                        <td>${language}</td>
                        <td><span class="badge badge-${badgeClass}">${badgeText}</span></td>
                        <td>${enName}</td>
                        <td class="rtl-text">${arName}</td>
                        <td>${productClass}</td>
                        <td>${confidence}%</td>
                        <td>${productNum}</td>
                    </tr>
                `;
            }
        });
        
        // Set all rows at once
        tbody.innerHTML = rowsHTML;
        
        console.log('Added ' + selectedRadios.length + ' rows to export table');
        
        // Initialize DataTable after all rows are added
        setTimeout(function() {
            initializeExportTable();
        }, 100);
    }
    
    // Initialize DataTables with export buttons
    function initializeExportTable() {
        $('#selectedProductsTable').DataTable({
            "responsive": true,
            "lengthChange": true,
            "autoWidth": false,
            "pageLength": 25,
            "order": [[0, 'asc']], // Sort by Row # ascending
            "buttons": [
                {
                    extend: 'copy',
                    text: '<i class="fas fa-copy"></i> Copy',
                    className: 'btn btn-default btn-sm'
                },
                {
                    extend: 'csv',
                    text: '<i class="fas fa-file-csv"></i> CSV',
                    className: 'btn btn-default btn-sm',
                    filename: 'Excel_Search_Results_{{ $batch_id }}_' + new Date().toISOString().slice(0,10)
                },
                {
                    extend: 'excel',
                    text: '<i class="fas fa-file-excel"></i> Excel',
                    className: 'btn btn-success btn-sm',
                    filename: 'Excel_Search_Results_{{ $batch_id }}_' + new Date().toISOString().slice(0,10)
                },
                {
                    extend: 'pdf',
                    text: '<i class="fas fa-file-pdf"></i> PDF',
                    className: 'btn btn-danger btn-sm',
                    filename: 'Excel_Search_Results_{{ $batch_id }}_' + new Date().toISOString().slice(0,10),
                    orientation: 'landscape',
                    pageSize: 'A4',
                    customize: function(doc) {
                        doc.styles.tableHeader.fillColor = '#007bff';
                        doc.styles.tableHeader.color = 'white';
                        doc.content[0].text = 'Excel Search Results Export\nBatch ID: {{ $batch_id }}';
                        doc.content[0].alignment = 'center';
                        doc.content[0].fontSize = 16;
                        doc.content[0].bold = true;
                        doc.content[0].margin = [0, 0, 0, 15];
                        
                        // Add footer
                        doc['footer'] = function(page, pages) {
                            return {
                                columns: [
                                    {
                                        alignment: 'center',
                                        text: ['Copyright © AIP&T - All rights reserved - Page ' + page.toString() + ' of ' + pages.toString()]
                                    }
                                ],
                                margin: [10, 0]
                            };
                        };
                    }
                },
                {
                    extend: 'print',
                    text: '<i class="fas fa-print"></i> Print',
                    className: 'btn btn-info btn-sm',
                    customize: function(win) {
                        $(win.document.body).prepend(
                            '<h1 style="text-align:center;">Excel Search Results Export</h1>' +
                            '<p style="text-align:center;">Batch ID: {{ $batch_id }}</p>' +
                            '<hr>'
                        );
                        $(win.document.body).append(
                            '<hr>' +
                            '<p style="text-align:center; margin-top:20px;">Copyright © AIP&T - All rights reserved</p>'
                        );
                    }
                }
            ],
            "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
                   '<"row"<"col-sm-12 col-md-12"B>>' +
                   '<"row"<"col-sm-12"tr>>' +
                   '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>'
        });
    }
    
    // Initialize on page load
    $(document).ready(function() {
        // Initialize export table (will show message if no selections)
        updateExportTable();
        
        // Listen to all radio button changes
        $('input[type="radio"]').on('change', function() {
            updateExportTable();
        });
    });
</script>

</body>
</html>

