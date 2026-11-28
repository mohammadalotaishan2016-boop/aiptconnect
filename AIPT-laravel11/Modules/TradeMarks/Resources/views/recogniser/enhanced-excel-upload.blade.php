<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Excel Upload - Enhanced</title>
  @include('layouts.headerscript')
  <style>
    .dropzone-area {
        border: 3px dashed #0087F7;
        border-radius: 10px;
        padding: 60px 20px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s;
        background-color: #f8f9fa;
    }
    .dropzone-area:hover {
        border-color: #0056b3;
        background-color: #e9ecef;
    }
    .dropzone-area.dragover {
        border-color: #28a745;
        background-color: #d4edda;
    }
    .excel-icon {
        font-size: 5rem;
        color: #28a745;
        margin-bottom: 20px;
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
            <h1 class="m-0"><i class="fas fa-file-excel"></i> Excel Upload</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('recogniser.dashboard') }}">Product Recogniser</a></li>
              <li class="breadcrumb-item active">Excel Upload</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Error Messages -->
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                <i class="icon fas fa-ban"></i> {{ session('error') }}
            </div>
        @endif

        <div class="row justify-content-center">
          <div class="col-lg-10">
            
            <!-- Upload Card -->
            <div class="card">
              <div class="card-header bg-primary">
                <h3 class="card-title text-white">
                  <i class="fas fa-upload"></i> Upload Excel File
                </h3>
                <p class="text-white mb-0" style="font-size: 0.9rem;">Flexible format: Arabic OR English names, auto-detect columns</p>
              </div>

              <div class="card-body">
                <form method="POST" 
                      action="{{ route('recogniser.enhanced.excel.upload') }}" 
                      enctype="multipart/form-data"
                      id="uploadForm">
                  @csrf

                  <!-- File Upload Dropzone -->
                  <div class="form-group">
                    <label>Excel File <span class="text-danger">*</span></label>
                    <div class="dropzone-area" id="excel-dropzone">
                      <i class="fas fa-file-excel excel-icon"></i>
                      <h4>Drop Excel file here or click to browse</h4>
                      <p class="text-muted">Supported formats: .xlsx, .xls, .csv (Max: 20MB)</p>
                    </div>
                    <input type="file" 
                           name="file" 
                           id="file" 
                           class="d-none @error('file') is-invalid @enderror"
                           accept=".xlsx,.xls,.csv"
                           required>
                    @error('file')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                  </div>

                  <div class="row">
                    <!-- Default Country -->
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="default_country_id">Default Country</label>
                        <select name="default_country_id" 
                                id="default_country_id" 
                                class="form-control select2 @error('default_country_id') is-invalid @enderror">
                          <option value="">Select Country (Optional)</option>
                          @foreach($countries as $country)
                              <option value="{{ $country->id }}">
                                  {{ $country->country_name }} ({{ $country->code }})
                              </option>
                          @endforeach
                        </select>
                        @error('default_country_id')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                        <small class="form-text text-muted">Used if country not specified in Excel</small>
                      </div>
                    </div>

                    <!-- Default Class -->
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="default_class">Default Class</label>
                        <input type="number" 
                               name="default_class" 
                               id="default_class"
                               class="form-control @error('default_class') is-invalid @enderror"
                               min="1"
                               max="45"
                               placeholder="1-45 (Optional)">
                        @error('default_class')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                        <small class="form-text text-muted">Used if class not specified in Excel</small>
                      </div>
                    </div>
                  </div>

                  <div class="row">
                    <!-- Row Range -->
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="start_row">Start Row</label>
                        <input type="number" 
                               name="start_row" 
                               id="start_row"
                               class="form-control"
                               value="1"
                               min="1">
                        <small class="form-text text-muted">First row to process</small>
                      </div>
                    </div>

                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="end_row">End Row</label>
                        <input type="number" 
                               name="end_row" 
                               id="end_row"
                               class="form-control"
                               placeholder="Leave empty for all rows">
                        <small class="form-text text-muted">Last row to process (optional)</small>
                      </div>
                    </div>
                  </div>

                  <!-- Has Header Row -->
                  <div class="form-group">
                    <div class="custom-control custom-checkbox">
                      <input class="custom-control-input" 
                             type="checkbox" 
                             name="has_header_row" 
                             id="has_header_row"
                             value="1">
                      <label class="custom-control-label" for="has_header_row">
                        First row contains headers (will be skipped)
                      </label>
                    </div>
                  </div>

                  <!-- Download Sample Files -->
                  <div class="alert alert-info">
                    <h5><i class="fas fa-download"></i> Download Sample Excel Files</h5>
                    <p>Not sure how to format your Excel? Download one of these sample files:</p>
                    <div class="btn-group" role="group">
                      <a href="{{ asset('sample_enhanced_search_english.csv') }}" 
                         class="btn btn-sm btn-outline-primary" 
                         download>
                        <i class="fas fa-file-csv"></i> English Sample (CSV)
                      </a>
                      <a href="{{ asset('sample_enhanced_search_arabic.csv') }}" 
                         class="btn btn-sm btn-outline-success" 
                         download>
                        <i class="fas fa-file-csv"></i> Arabic Sample (CSV)
                      </a>
                      <a href="{{ asset('sample_enhanced_search_mixed.csv') }}" 
                         class="btn btn-sm btn-outline-info" 
                         download>
                        <i class="fas fa-file-csv"></i> Mixed Sample (CSV)
                      </a>
                    </div>
                    <p class="mt-2 mb-0 small text-muted">
                      <i class="fas fa-info-circle"></i> These files can be opened in Excel or any spreadsheet application
                    </p>
                  </div>

                  <!-- Submit Buttons -->
                  <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-lg">
                      <i class="fas fa-upload"></i> Upload & Preview
                    </button>
                    <a href="{{ route('recogniser.enhanced.search') }}" class="btn btn-default btn-lg ml-2">
                      <i class="fas fa-arrow-left"></i> Back to Search
                    </a>
                  </div>
                </form>
              </div>
            </div>

            <!-- Format Guide -->
            <div class="card collapsed-card">
              <div class="card-header bg-info">
                <h3 class="card-title text-white">
                  <i class="fas fa-question-circle"></i> Excel Format Guide
                </h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool text-white" data-card-widget="collapse">
                    <i class="fas fa-plus"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <h6>Supported Formats (Auto-Detected):</h6>
                
                <!-- Format Examples Table -->
                <div class="table-responsive mb-4">
                  <table class="table table-bordered">
                    <thead>
                      <tr>
                        <th width="20%">Format</th>
                        <th width="30%">Description</th>
                        <th width="40%">Example</th>
                        <th width="10%">Download</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td><strong>Format 1</strong></td>
                        <td>English name only</td>
                        <td><code>Column A: Shampoo | Column B: 3</code></td>
                        <td>
                          <a href="{{ asset('sample_enhanced_search_english.csv') }}" 
                             class="btn btn-xs btn-primary" download>
                            <i class="fas fa-download"></i>
                          </a>
                        </td>
                      </tr>
                      <tr>
                        <td><strong>Format 2</strong></td>
                        <td>Arabic name only</td>
                        <td><code>Column A: شامبو | Column B: 3</code></td>
                        <td>
                          <a href="{{ asset('sample_enhanced_search_arabic.csv') }}" 
                             class="btn btn-xs btn-success" download>
                            <i class="fas fa-download"></i>
                          </a>
                        </td>
                      </tr>
                      <tr>
                        <td><strong>Format 3</strong></td>
                        <td>Both languages</td>
                        <td><code>Column A: Shampoo | Column B: شامبو | Column C: 3</code></td>
                        <td>
                          <a href="{{ asset('sample_enhanced_search_mixed.csv') }}" 
                             class="btn btn-xs btn-info" download>
                            <i class="fas fa-download"></i>
                          </a>
                        </td>
                      </tr>
                      <tr>
                        <td><strong>Format 4</strong></td>
                        <td>With country name</td>
                        <td><code>Column A: Shampoo | Column B: 3 | Column C: Saudi Arabia</code></td>
                        <td>
                          <span class="text-muted small">Custom</span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>

                <!-- Sample File Preview -->
                <div class="row mb-3">
                  <div class="col-md-12">
                    <h6><i class="fas fa-eye"></i> Sample File Preview (English):</h6>
                    <div class="card bg-light">
                      <div class="card-body p-2">
                        <pre class="mb-0" style="font-size: 12px;">English Name,Class
Shampoo,3
Soap,3
Perfume,3
Hair conditioner,3
Toothpaste,3
...</pre>
                        <small class="text-muted">
                          <i class="fas fa-info-circle"></i> 
                          15 products included in sample file
                        </small>
                      </div>
                    </div>
                  </div>
                </div>
                
                <div class="callout callout-success">
                  <h5><i class="fas fa-check-circle"></i> Flexible!</h5>
                  <p class="mb-2">Columns can be in <strong>any order</strong> - the system will automatically detect them based on content:</p>
                  <ul class="mb-0">
                    <li>Arabic text (حروف عربية) → Arabic Name column</li>
                    <li>English text (Latin letters) → English Name column</li>
                    <li>Numbers 1-45 → Class column</li>
                    <li>Country names → Country column (optional)</li>
                  </ul>
                </div>

                <div class="callout callout-warning">
                  <h5><i class="fas fa-lightbulb"></i> Pro Tips:</h5>
                  <ul class="mb-0">
                    <li>You only need <strong>ONE name</strong> (Arabic OR English)</li>
                    <li>Class can be in Excel OR set as default in form above</li>
                    <li>First row can be headers - check "has headers" checkbox</li>
                    <li>Empty rows will be automatically skipped</li>
                  </ul>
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
    // Initialize Select2 for country dropdown
    $(document).ready(function() {
        $('#default_country_id').select2({
            placeholder: 'Select default country (optional)',
            allowClear: true,
            width: '100%',
            theme: 'bootstrap4'
        });
    });

    // File upload handler
    document.getElementById('excel-dropzone').addEventListener('click', function() {
        document.getElementById('file').click();
    });

    document.getElementById('file').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const dropzone = document.getElementById('excel-dropzone');
            dropzone.querySelector('h4').textContent = `Selected: ${file.name}`;
            dropzone.querySelector('p').textContent = `Size: ${(file.size / 1024 / 1024).toFixed(2)} MB`;
            dropzone.style.borderColor = '#28a745';
        }
    });

    // Drag and drop
    const dropzone = document.getElementById('excel-dropzone');
    
    dropzone.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('dragover');
    });

    dropzone.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
    });

    dropzone.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('dragover');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            document.getElementById('file').files = files;
            // Trigger change event
            const event = new Event('change');
            document.getElementById('file').dispatchEvent(event);
        }
    });
</script>

</body>
</html>
