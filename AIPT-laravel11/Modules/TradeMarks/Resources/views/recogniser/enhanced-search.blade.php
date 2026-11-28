<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Enhanced Product Search</title>
  @include('layouts.headerscript')
  <style>
    .search-card {
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        transition: transform 0.3s;
    }
    .search-card:hover {
        transform: translateY(-2px);
    }
    .info-card {
        text-align: center;
        padding: 20px;
        height: 100%;
    }
    .info-card i {
        font-size: 3rem;
        margin-bottom: 15px;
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
            <h1 class="m-0"><i class="fas fa-search-plus"></i> Enhanced Product Search</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('recogniser.dashboard') }}">Product Recogniser</a></li>
              <li class="breadcrumb-item active">Enhanced Search</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Success/Error Messages -->
        @if (session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                <i class="icon fas fa-check"></i> {{ session('success') }}
            </div>
        @endif
        
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                <i class="icon fas fa-ban"></i> {{ session('error') }}
            </div>
        @endif

        <div class="row justify-content-center">
          <div class="col-lg-10">
            
            <!-- Main Search Card -->
            <div class="card search-card">
              <div class="card-header bg-primary">
                <h3 class="card-title text-white">
                  <i class="fas fa-search-plus"></i> Enhanced Product Search
                </h3>
                <p class="text-white mb-0" style="font-size: 0.9rem;">Search with categorized results: Exact → Like → Synonym</p>
              </div>

              <div class="card-body">
                <form method="POST" action="{{ route('recogniser.enhanced.search.process') }}">
                  @csrf

                  <!-- Search Term -->
                  <div class="form-group">
                    <label for="search_term">
                      Search Term (Arabic or English) <span class="text-danger">*</span>
                    </label>
                    <input type="text" 
                           name="search_term" 
                           id="search_term"
                           class="form-control form-control-lg @error('search_term') is-invalid @enderror" 
                           value="{{ old('search_term') }}"
                           placeholder="Enter product name... (e.g., Shampoo or شامبو)"
                           required
                           autofocus>
                    @error('search_term')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                    <small class="form-text text-muted">
                      <i class="fas fa-info-circle"></i> 
                      Language will be automatically detected from your input
                    </small>
                  </div>

                  <div class="row">
                    <!-- Country Selection -->
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="country_id">Country (Optional)</label>
                        <select name="country_id" 
                                id="country_id" 
                                class="form-control select2 @error('country_id') is-invalid @enderror">
                          <option value="">All Countries</option>
                          @foreach($countries as $country)
                              <option value="{{ $country->id }}" {{ old('country_id') == $country->id ? 'selected' : '' }}>
                                  {{ $country->country_name }} ({{ $country->code }})
                              </option>
                          @endforeach
                        </select>
                        @error('country_id')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                        <small class="form-text text-muted">Filter results by specific country</small>
                      </div>
                    </div>

                    <!-- Class Selection -->
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="class">Trademark Class (Optional)</label>
                        <input type="number" 
                               name="class" 
                               id="class"
                               class="form-control @error('class') is-invalid @enderror" 
                               value="{{ old('class') }}"
                               min="1"
                               max="45"
                               placeholder="1-45">
                        @error('class')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                        <small class="form-text text-muted">Nice Classification: 1-45</small>
                      </div>
                    </div>
                  </div>

                  <!-- Language (Hidden - Auto-detected) -->
                  <input type="hidden" name="language" value="">

                  <!-- Submit Buttons -->
                  <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-lg">
                      <i class="fas fa-search"></i> Search Products
                    </button>
                    <a href="{{ route('recogniser.enhanced.excel') }}" class="btn btn-default btn-lg ml-2">
                      <i class="fas fa-file-excel"></i> Upload Excel Instead
                    </a>
                  </div>
                </form>
              </div>
            </div>

            <!-- Info Cards Row -->
            <div class="row mt-4">
              <div class="col-md-4">
                <div class="info-box bg-success">
                  <span class="info-box-icon"><i class="fas fa-check-circle"></i></span>
                  <div class="info-box-content">
                    <span class="info-box-text">Exact Matches</span>
                    <span class="info-box-number">100% Confidence</span>
                    <p class="small mb-0">Perfect word-boundary matches</p>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="info-box bg-warning">
                  <span class="info-box-icon"><i class="fas fa-not-equal"></i></span>
                  <div class="info-box-content">
                    <span class="info-box-text">Like Matches</span>
                    <span class="info-box-number">50-99% Confidence</span>
                    <p class="small mb-0">Similar spelling variations</p>
                  </div>
                </div>
              </div>
              <div class="col-md-4">
                <div class="info-box bg-info">
                  <span class="info-box-icon"><i class="fas fa-link"></i></span>
                  <div class="info-box-content">
                    <span class="info-box-text">Synonym Matches</span>
                    <span class="info-box-number">85% Confidence</span>
                    <p class="small mb-0">Similar meaning/semantics</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Quick Links -->
            <div class="row mt-3">
              <div class="col-12 text-center">
                <a href="{{ route('recogniser.enhanced.history') }}" class="btn btn-outline-info">
                  <i class="fas fa-history"></i> View Selection History
                </a>
                <a href="{{ route('recogniser.dashboard') }}" class="btn btn-outline-secondary ml-2">
                  <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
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
    // Initialize Select2 for country dropdown
    $(document).ready(function() {
        $('#country_id').select2({
            placeholder: 'Select a country (optional)',
            allowClear: true,
            width: '100%',
            theme: 'bootstrap4'
        });
    });

    // Auto-detect language as user types
    document.getElementById('search_term').addEventListener('input', function(e) {
        const text = e.target.value;
        const hasArabic = /[\u0600-\u06FF]/.test(text);
        const languageInput = document.querySelector('input[name="language"]');
        
        if (hasArabic) {
            languageInput.value = 'ar';
            e.target.style.direction = 'rtl';
            e.target.style.textAlign = 'right';
        } else {
            languageInput.value = 'en';
            e.target.style.direction = 'ltr';
            e.target.style.textAlign = 'left';
        }
    });
</script>

</body>
</html>
