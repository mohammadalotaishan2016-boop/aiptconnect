<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Excel File Upload - Product Recogniser</title>
  @include('layouts.headerscript')
  <style>
    .file-upload-area {
      border: 3px dashed #007bff;
      border-radius: 10px;
      padding: 40px;
      text-align: center;
      transition: all 0.3s;
      background: #f8f9fa;
    }
    .file-upload-area:hover {
      border-color: #0056b3;
      background: #e9ecef;
    }
    .file-upload-area.dragover {
      border-color: #28a745;
      background: #d4edda;
    }
    .search-mode-card {
      cursor: pointer;
      transition: all 0.3s;
    }
    .search-mode-card:hover {
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    .search-mode-card.selected {
      border: 2px solid #007bff;
      background: #e7f1ff;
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
            <h1 class="m-0"><i class="fas fa-file-excel"></i> Excel File Upload</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('recogniser.dashboard') }}">Product Recogniser</a></li>
              <li class="breadcrumb-item active">Excel Upload</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        @if ($errors->any())
          <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            <h5><i class="icon fas fa-ban"></i> Validation Error!</h5>
            <ul>
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        @if (session('error'))
          <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            <h5><i class="icon fas fa-ban"></i> Error!</h5>
            {{ session('error') }}
          </div>
        @endif

        @if (session('success'))
          <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            <h5><i class="icon fas fa-check"></i> Success!</h5>
            {{ session('success') }}
          </div>
        @endif

        <form action="{{ route('recogniser.excel.process') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
          @csrf

        <!-- File Upload Section -->
        <div class="card">
          <div class="card-header bg-primary">
            <h3 class="card-title"><i class="fas fa-cloud-upload-alt"></i> Upload Excel File</h3>
            <div class="card-tools">
              <a href="{{ url('/sample-products-excel') }}" class="btn btn-success btn-sm">
                <i class="fas fa-download"></i> Download Sample Excel
              </a>
            </div>
          </div>
          <div class="card-body">
              <div class="file-upload-area" id="dropZone">
                <i class="fas fa-cloud-upload-alt fa-4x text-primary mb-3"></i>
                <h4>Drag & Drop your Excel file here</h4>
                <p class="text-muted">or click to browse</p>
                <input type="file" name="file" id="fileInput" class="d-none" accept=".xlsx,.xls,.csv" required>
                <button type="button" class="btn btn-primary btn-lg" onclick="document.getElementById('fileInput').click()">
                  <i class="fas fa-folder-open"></i> Choose File
                </button>
                <div id="fileName" class="mt-3 font-weight-bold text-success"></div>
              </div>
              <small class="form-text text-muted mt-2">
                <i class="fas fa-info-circle"></i> Accepted formats: .xlsx, .xls, .csv | Maximum size: 10MB
              </small>
            </div>
          </div>

          <!-- Search Configuration -->
          <div class="row">
            <!-- Country and Class -->
            <div class="col-md-6">
              <div class="card">
                <div class="card-header bg-info">
                  <h3 class="card-title"><i class="fas fa-cog"></i> Search Parameters</h3>
                </div>
                <div class="card-body">
                  <div class="form-group">
                    <label for="country"><i class="fas fa-globe"></i> Country *</label>
                    <select class="form-control select2" id="country" name="country" required style="width: 100%;">
                      <option value="">-- Select Country --</option>
                      @foreach ($countries as $country)
                        <option value="{{ $country->id }}" {{ old('country') == $country->id ? 'selected' : '' }}>
                          {{ $country->country_name }}
                        </option>
                      @endforeach
                    </select>
                  </div>

                  <div class="form-group">
                    <label for="class"><i class="fas fa-tag"></i> Trademark Class (Optional)</label>
                    <input type="number" class="form-control" id="class" name="class" 
                           min="1" max="45" placeholder="1-45" value="{{ old('class') }}">
                    <small class="form-text text-muted">Leave empty to search all classes</small>
                  </div>

                  <div class="row">
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="from_row"><i class="fas fa-arrow-down"></i> From Row *</label>
                        <input type="number" class="form-control" id="from_row" name="from_row" 
                               min="1" required placeholder="1" value="{{ old('from_row', 1) }}">
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="to_row"><i class="fas fa-arrow-up"></i> To Row *</label>
                        <input type="number" class="form-control" id="to_row" name="to_row" 
                               min="1" required placeholder="100" value="{{ old('to_row', 100) }}">
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Search Algorithms -->
            <div class="col-md-6">
              <div class="card">
                <div class="card-header bg-success">
                  <h3 class="card-title"><i class="fas fa-search"></i> Search Algorithms</h3>
                </div>
                <div class="card-body">
                  <p class="text-muted">Select which algorithms to use for searching:</p>
                  
                  <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="search_modes[]" value="exact" id="mode_exact" checked>
                    <label class="form-check-label font-weight-bold" for="mode_exact">
                      <i class="fas fa-equals text-primary"></i> Exact Match
                      <small class="d-block text-muted">Full-text search for exact words</small>
                    </label>
                  </div>

                  <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="search_modes[]" value="fuzzy" id="mode_fuzzy" checked>
                    <label class="form-check-label font-weight-bold" for="mode_fuzzy">
                      <i class="fas fa-not-equal text-success"></i> Fuzzy Match
                      <small class="d-block text-muted">Similar spelling patterns (Levenshtein)</small>
                    </label>
                  </div>

                  <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="search_modes[]" value="phonetic" id="mode_phonetic">
                    <label class="form-check-label font-weight-bold" for="mode_phonetic">
                      <i class="fas fa-volume-up text-warning"></i> Phonetic Search
                      <small class="d-block text-muted">Words that sound similar (Soundex)</small>
                    </label>
                  </div>

                  <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="search_modes[]" value="semantic" id="mode_semantic" checked>
                    <label class="form-check-label font-weight-bold" for="mode_semantic">
                      <i class="fas fa-brain text-info"></i> Synonym Search
                      <small class="d-block text-muted">Find synonyms like "cap" → "hat", "shampoo" → "hair wash"</small>
                    </label>
                  </div>

                  <div class="alert alert-info mt-3">
                    <i class="fas fa-lightbulb"></i> <strong>Tip:</strong> Using multiple algorithms increases accuracy but may take longer to process.
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Submit Button -->
          <div class="card">
            <div class="card-body text-center">
              <button type="submit" class="btn btn-success btn-lg" id="submitBtn">
                <i class="fas fa-search"></i> Search Similar Products
              </button>
              <a href="{{ route('recogniser.dashboard') }}" class="btn btn-secondary btn-lg">
                <i class="fas fa-times"></i> Cancel
              </a>
            </div>
          </div>

        </form>

      </div>
    </section>
  </div>

  @include('layouts.footer')
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('layouts.footerscript')

<script>
$(function () {
  // Initialize Select2
  $('.select2').select2({
    theme: 'bootstrap4'
  });

  // File upload handling
  const dropZone = document.getElementById('dropZone');
  const fileInput = document.getElementById('fileInput');
  const fileName = document.getElementById('fileName');
  const submitBtn = document.getElementById('submitBtn');

  // Prevent default drag behaviors
  ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, preventDefaults, false);
    document.body.addEventListener(eventName, preventDefaults, false);
  });

  function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
  }

  // Highlight drop zone when item is dragged over it
  ['dragenter', 'dragover'].forEach(eventName => {
    dropZone.addEventListener(eventName, () => {
      dropZone.classList.add('dragover');
    }, false);
  });

  ['dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, () => {
      dropZone.classList.remove('dragover');
    }, false);
  });

  // Handle dropped files
  dropZone.addEventListener('drop', (e) => {
    const dt = e.dataTransfer;
    const files = dt.files;
    fileInput.files = files;
    handleFiles(files);
  }, false);

  // Handle file input change
  fileInput.addEventListener('change', (e) => {
    handleFiles(e.target.files);
  });

  function handleFiles(files) {
    if (files.length > 0) {
      const file = files[0];
      const validTypes = ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv'];
      const validExtensions = ['.xlsx', '.xls', '.csv'];
      const fileExtension = file.name.substring(file.name.lastIndexOf('.')).toLowerCase();
      
      if (!validExtensions.includes(fileExtension)) {
        fileName.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Invalid file type. Please upload .xlsx, .xls, or .csv file.</span>';
        fileInput.value = '';
        return;
      }
      
      if (file.size > 10 * 1024 * 1024) {
        fileName.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> File too large. Maximum size is 10MB.</span>';
        fileInput.value = '';
        return;
      }
      
      fileName.innerHTML = `<i class="fas fa-file-excel text-success"></i> ${file.name} (${(file.size / 1024).toFixed(2)} KB)`;
    }
  }

  // Form submission with loading state
  $('#uploadForm').on('submit', function() {
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    submitBtn.disabled = true;
  });

  // Row range validation
  $('#from_row, #to_row').on('change', function() {
    const fromRow = parseInt($('#from_row').val());
    const toRow = parseInt($('#to_row').val());
    
    if (fromRow > toRow) {
      $('#to_row').val(fromRow);
    }
  });
});
</script>

</body>
</html>

