<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Product Recogniser - Dashboard</title>
  @include('layouts.headerscript')
  <style>
    .search-card {
      transition: transform 0.3s, box-shadow 0.3s;
      cursor: pointer;
      height: 100%;
    }
    .search-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    .search-icon {
      font-size: 4rem;
      margin-bottom: 1rem;
    }
    .feature-list {
      text-align: left;
      padding-left: 1.5rem;
    }
    .feature-list li {
      margin-bottom: 0.5rem;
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
            <h1 class="m-0"><i class="fas fa-search-plus"></i> Product Similarity Recogniser</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Product Recogniser</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Info Alert -->
        <div class="row">
          <div class="col-12">
            <div class="alert alert-info alert-dismissible">
              <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
              <h5><i class="icon fas fa-info"></i> Welcome to Product Similarity Recogniser!</h5>
              This advanced tool helps you find similar products in trademark databases using multiple search algorithms including exact matching, phonetic search, and semantic analysis.
            </div>
          </div>
        </div>

        <!-- Search Options -->
        <div class="row">
          <!-- Excel Upload Search -->
          <div class="col-lg-6 col-md-12">
            <div class="card search-card" onclick="window.location.href='{{ route('recogniser.excel.form') }}'">
              <div class="card-body text-center">
                <div class="search-icon text-primary">
                  <i class="fas fa-file-excel"></i>
                </div>
                <h3 class="card-title">Excel File Search</h3>
                <p class="text-muted mb-3">Upload an Excel file with multiple products for batch processing</p>
                <ul class="feature-list">
                  <li><i class="fas fa-check text-success"></i> Process multiple products at once</li>
                  <li><i class="fas fa-check text-success"></i> Specify row range to analyze</li>
                  <li><i class="fas fa-check text-success"></i> Export results to PDF</li>
                  <li><i class="fas fa-check text-success"></i> Supports Arabic and English</li>
                </ul>
                <a href="{{ route('recogniser.excel.form') }}" class="btn btn-primary btn-lg mt-3">
                  <i class="fas fa-upload"></i> Upload Excel File
                </a>
                <br>
                <a href="{{ url('/sample-products-excel') }}" class="btn btn-outline-primary btn-sm mt-2">
                  <i class="fas fa-download"></i> Download Sample Excel
                </a>
              </div>
            </div>
          </div>

          <!-- Single Word Search -->
          <div class="col-lg-6 col-md-12">
            <div class="card search-card" onclick="window.location.href='{{ route('recogniser.word.form') }}'">
              <div class="card-body text-center">
                <div class="search-icon text-success">
                  <i class="fas fa-spell-check"></i>
                </div>
                <h3 class="card-title">Single Word Search</h3>
                <p class="text-muted mb-3">Search for a single product or phrase quickly</p>
                <ul class="feature-list">
                  <li><i class="fas fa-check text-success"></i> Fast and instant results</li>
                  <li><i class="fas fa-check text-success"></i> Multiple search algorithms</li>
                  <li><i class="fas fa-check text-success"></i> Phonetic matching</li>
                  <li><i class="fas fa-check text-success"></i> Semantic similarity search</li>
                </ul>
                <a href="{{ route('recogniser.word.form') }}" class="btn btn-success btn-lg mt-3">
                  <i class="fas fa-search"></i> Search Single Word
                </a>
              </div>
            </div>
          </div>
        </div>

        <!-- Search Algorithm Information -->
        <div class="row mt-4">
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-cogs"></i> Available Search Algorithms</h3>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-md-3">
                    <div class="info-box bg-light">
                      <span class="info-box-icon bg-primary"><i class="fas fa-equals"></i></span>
                      <div class="info-box-content">
                        <span class="info-box-text">Exact Match</span>
                        <span class="info-box-number">FULLTEXT</span>
                        <p class="small">MySQL full-text search for exact and similar words</p>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="info-box bg-light">
                      <span class="info-box-icon bg-success"><i class="fas fa-not-equal"></i></span>
                      <div class="info-box-content">
                        <span class="info-box-text">Fuzzy Match</span>
                        <span class="info-box-number">Levenshtein</span>
                        <p class="small">Finds words with similar spelling patterns</p>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="info-box bg-light">
                      <span class="info-box-icon bg-warning"><i class="fas fa-volume-up"></i></span>
                      <div class="info-box-content">
                        <span class="info-box-text">Phonetic</span>
                        <span class="info-box-number">Soundex</span>
                        <p class="small">Matches words that sound similar</p>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <div class="info-box bg-light">
                      <span class="info-box-icon bg-info"><i class="fas fa-brain"></i></span>
                      <div class="info-box-content">
                        <span class="info-box-text">Semantic</span>
                        <span class="info-box-number">Synonyms</span>
                        <p class="small">Finds products with similar meanings</p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Excel Format Guide -->
        <div class="row">
          <div class="col-12">
            <div class="card collapsed-card">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-question-circle"></i> Excel File Format Guide</h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-plus"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <p>Your Excel file should follow this format:</p>
                <table class="table table-bordered">
                  <thead>
                    <tr>
                      <th>Column 0</th>
                      <th>Column 1 (Arabic Name)</th>
                      <th>Column 2 (English Name)</th>
                      <th>Column 3 (Product Number)</th>
                      <th>Column 4 (Class)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>Row Identifier</td>
                      <td>شامبو</td>
                      <td>Shampoo</td>
                      <td>12345 (Optional)</td>
                      <td>3 (Optional)</td>
                    </tr>
                    <tr>
                      <td>Row Identifier</td>
                      <td>صابون</td>
                      <td>Soap</td>
                      <td></td>
                      <td>3</td>
                    </tr>
                  </tbody>
                </table>
                <div class="alert alert-warning mt-3">
                  <strong>Note:</strong> You can fill either Arabic OR English name (or both). The system will automatically detect which language to search.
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

</body>
</html>

