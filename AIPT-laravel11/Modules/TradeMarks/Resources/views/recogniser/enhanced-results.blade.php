<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Search Results - Enhanced</title>
  @include('layouts.headerscript')
  <style>
    .result-category {
        margin-bottom: 30px;
    }
    .confidence-badge {
        font-size: 14px;
        padding: 6px 12px;
    }
    .product-row:hover {
        background-color: #f8f9fa;
        cursor: pointer;
    }
    .selected-row {
        background-color: #e7f3ff;
    }
    .rtl-text {
        direction: rtl;
        text-align: right;
    }
    .stat-box {
        transition: transform 0.2s;
    }
    .stat-box:hover {
        transform: translateY(-5px);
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
            <h1 class="m-0"><i class="fas fa-list-alt"></i> Search Results</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('recogniser.dashboard') }}">Product Recogniser</a></li>
              <li class="breadcrumb-item active">Search Results</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Search Info -->
        <div class="row">
          <div class="col-12">
            <div class="card">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <h4>
                      Search Results for: 
                      <strong class="{{ $language === 'ar' ? 'rtl-text' : '' }}" style="color: #007bff;">
                        "{{ $searchTerm }}"
                      </strong>
                    </h4>
                    <p class="text-muted mb-0">
                      <i class="fas fa-language"></i>
                      Language: {{ $language === 'ar' ? 'Arabic' : 'English' }} | 
                      <i class="fas fa-clock"></i>
                      {{ $metadata['execution_time_ms'] }}ms
                    </p>
                  </div>
                  <div>
                    <a href="{{ route('recogniser.enhanced.search') }}" class="btn btn-secondary">
                      <i class="fas fa-arrow-left"></i> New Search
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
          <div class="col-lg-4 col-6">
            <div class="small-box bg-success stat-box">
              <div class="inner">
                <h3>{{ count($results['exact']) }}</h3>
                <p>Exact Matches</p>
              </div>
              <div class="icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <a href="#exact-section" class="small-box-footer">
                100% Confidence <i class="fas fa-arrow-circle-down"></i>
              </a>
            </div>
          </div>
          <div class="col-lg-4 col-6">
            <div class="small-box bg-warning stat-box">
              <div class="inner">
                <h3>{{ count($results['like']) }}</h3>
                <p>Like Matches</p>
              </div>
              <div class="icon">
                <i class="fas fa-not-equal"></i>
              </div>
              <a href="#like-section" class="small-box-footer">
                50-99% Confidence <i class="fas fa-arrow-circle-down"></i>
              </a>
            </div>
          </div>
          <div class="col-lg-4 col-6">
            <div class="small-box bg-info stat-box">
              <div class="inner">
                <h3>{{ count($results['synonym']) }}</h3>
                <p>Synonym Matches</p>
              </div>
              <div class="icon">
                <i class="fas fa-link"></i>
              </div>
              <a href="#synonym-section" class="small-box-footer">
                85% Confidence <i class="fas fa-arrow-circle-down"></i>
              </a>
            </div>
          </div>
        </div>

        <!-- EXACT MATCHES -->
        @if(count($results['exact']) > 0)
        <div class="row result-category" id="exact-section">
          <div class="col-12">
            <div class="card card-success card-outline">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-check-circle"></i> EXACT MATCHES ({{ count($results['exact']) }})
                </h3>
              </div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-hover table-striped m-0">
                    <thead>
                      <tr>
                        <th width="5%">Select</th>
                        <th width="10%">Product #</th>
                        <th width="30%">English Name</th>
                        <th width="30%">Arabic Name</th>
                        <th width="8%">Class</th>
                        <th width="10%">Confidence</th>
                        <th width="7%">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($results['exact'] as $product)
                      <tr class="product-row" data-product-id="{{ $product['id'] }}">
                        <td>
                          <input type="radio" 
                                 name="selected_product" 
                                 value="{{ $product['id'] }}" 
                                 data-type="exact"
                                 data-confidence="{{ $product['confidence_score'] }}">
                        </td>
                        <td><strong>{{ $product['product_number'] }}</strong></td>
                        <td>{{ $product['en_name'] }}</td>
                        <td class="rtl-text">{{ $product['ar_name'] }}</td>
                        <td>
                          <span class="badge badge-primary">Class {{ $product['class'] }}</span>
                        </td>
                        <td>
                          <span class="badge badge-success confidence-badge">
                            {{ $product['confidence_score'] }}%
                          </span>
                        </td>
                        <td>
                          <button class="btn btn-sm btn-success select-btn" 
                                  onclick="selectProduct({{ $product['id'] }}, 'exact', {{ $product['confidence_score'] }})">
                            <i class="fas fa-check"></i> Select
                          </button>
                        </td>
                      </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
        @endif

        <!-- LIKE MATCHES -->
        @if(count($results['like']) > 0)
        <div class="row result-category" id="like-section">
          <div class="col-12">
            <div class="card card-warning card-outline">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-not-equal"></i> LIKE MATCHES ({{ count($results['like']) }})
                </h3>
              </div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-hover table-striped m-0">
                    <thead>
                      <tr>
                        <th width="5%">Select</th>
                        <th width="10%">Product #</th>
                        <th width="30%">English Name</th>
                        <th width="30%">Arabic Name</th>
                        <th width="8%">Class</th>
                        <th width="10%">Confidence</th>
                        <th width="7%">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($results['like'] as $product)
                      <tr class="product-row" data-product-id="{{ $product['id'] }}">
                        <td>
                          <input type="radio" 
                                 name="selected_product" 
                                 value="{{ $product['id'] }}" 
                                 data-type="like"
                                 data-confidence="{{ $product['confidence_score'] }}">
                        </td>
                        <td>{{ $product['product_number'] }}</td>
                        <td>{{ $product['en_name'] }}</td>
                        <td class="rtl-text">{{ $product['ar_name'] }}</td>
                        <td>
                          <span class="badge badge-primary">Class {{ $product['class'] }}</span>
                        </td>
                        <td>
                          <span class="badge badge-warning confidence-badge">
                            {{ $product['confidence_score'] }}%
                          </span>
                        </td>
                        <td>
                          <button class="btn btn-sm btn-warning select-btn" 
                                  onclick="selectProduct({{ $product['id'] }}, 'like', {{ $product['confidence_score'] }})">
                            <i class="fas fa-check"></i> Select
                          </button>
                        </td>
                      </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
        @endif

        <!-- SYNONYM MATCHES -->
        @if(count($results['synonym']) > 0)
        <div class="row result-category" id="synonym-section">
          <div class="col-12">
            <div class="card card-info card-outline">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-link"></i> SYNONYM MATCHES ({{ count($results['synonym']) }})
                </h3>
              </div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-hover table-striped m-0">
                    <thead>
                      <tr>
                        <th width="5%">Select</th>
                        <th width="9%">Product #</th>
                        <th width="25%">English Name</th>
                        <th width="25%">Arabic Name</th>
                        <th width="7%">Class</th>
                        <th width="9%">Confidence</th>
                        <th width="13%">Matched Synonym</th>
                        <th width="7%">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($results['synonym'] as $product)
                      <tr class="product-row" data-product-id="{{ $product['id'] }}">
                        <td>
                          <input type="radio" 
                                 name="selected_product" 
                                 value="{{ $product['id'] }}" 
                                 data-type="synonym"
                                 data-confidence="{{ $product['confidence_score'] }}">
                        </td>
                        <td>{{ $product['product_number'] }}</td>
                        <td>{{ $product['en_name'] }}</td>
                        <td class="rtl-text">{{ $product['ar_name'] }}</td>
                        <td>
                          <span class="badge badge-primary">{{ $product['class'] }}</span>
                        </td>
                        <td>
                          <span class="badge badge-info confidence-badge">
                            {{ $product['confidence_score'] }}%
                          </span>
                        </td>
                        <td>
                          <small class="text-muted">
                            {{ $product['metadata']['synonym_used'] ?? 'N/A' }}
                          </small>
                        </td>
                        <td>
                          <button class="btn btn-sm btn-info select-btn" 
                                  onclick="selectProduct({{ $product['id'] }}, 'synonym', {{ $product['confidence_score'] }})">
                            <i class="fas fa-check"></i> Select
                          </button>
                        </td>
                      </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
        @endif

        <!-- No Results -->
        @if(count($results['exact']) == 0 && count($results['like']) == 0 && count($results['synonym']) == 0)
        <div class="row">
          <div class="col-12">
            <div class="callout callout-warning">
              <h5><i class="fas fa-exclamation-triangle"></i> No Matches Found</h5>
              <p>No products found matching "{{ $searchTerm }}". Try different search terms or remove filters.</p>
              <a href="{{ route('recogniser.enhanced.search') }}" class="btn btn-primary mt-3">
                <i class="fas fa-search"></i> Try New Search
              </a>
            </div>
          </div>
        </div>
        @endif

      </div>
    </section>
  </div>

  @include('layouts.footer')
  
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('layouts.footerscript')

<script>
    function selectProduct(productId, matchType, confidence) {
        // Highlight selected row
        document.querySelectorAll('.product-row').forEach(row => {
            row.classList.remove('selected-row');
        });
        
        const row = document.querySelector(`tr[data-product-id="${productId}"]`);
        if (row) {
            row.classList.add('selected-row');
            row.querySelector('input[type="radio"]').checked = true;
        }
        
        // Show confirmation using SweetAlert if available, else standard alert
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Product Selected!',
                html: `
                    <p><strong>Product ID:</strong> ${productId}</p>
                    <p><strong>Match Type:</strong> ${matchType}</p>
                    <p><strong>Confidence:</strong> ${confidence}%</p>
                `,
                icon: 'success',
                confirmButtonText: 'OK'
            });
        } else {
            alert(`Product Selected!\nID: ${productId}\nType: ${matchType}\nConfidence: ${confidence}%`);
        }
        
        // Log selection
        console.log('Selected:', {productId, matchType, confidence});
        
        // TODO: Save selection via AJAX
        // You can implement this to save to product_search_selections table
    }
    
    // Make rows clickable
    document.querySelectorAll('.product-row').forEach(row => {
        row.addEventListener('click', function(e) {
            if (e.target.tagName !== 'BUTTON' && e.target.tagName !== 'INPUT') {
                const radio = this.querySelector('input[type="radio"]');
                if (radio) {
                    radio.click();
                }
            }
        });
    });
</script>

</body>
</html>
