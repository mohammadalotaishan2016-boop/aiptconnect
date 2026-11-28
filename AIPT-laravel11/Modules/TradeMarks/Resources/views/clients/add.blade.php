<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create Client - TradeMarks</title>

  @include('layouts.headerscript')
  
  <style>
    /* Modern Form Styling */
    .page-header {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        color: white;
        padding: 2rem;
        border-radius: 10px;
        margin-bottom: 2rem;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .page-header h1 {
        color: white;
        margin: 0;
        font-size: 1.75rem;
        font-weight: 600;
    }
    
    .page-header p {
        margin: 0.5rem 0 0 0;
        opacity: 0.9;
    }
    
    .form-card {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        border: none;
        overflow: hidden;
    }
    
    .form-card .card-header {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        color: white;
        border: none;
        padding: 1.25rem 1.5rem;
    }
    
    .form-card .card-header h3 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
        color: white;
    }
    
    .form-card .card-body {
        padding: 2rem;
    }
    
    .form-group label {
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 0.5rem;
    }
    
    .form-group label i {
        color: #11998e;
        margin-right: 0.5rem;
    }
    
    .form-control {
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        padding: 0.75rem 1rem;
        transition: all 0.3s;
    }
    
    .form-control:focus {
        border-color: #11998e;
        box-shadow: 0 0 0 3px rgba(17, 153, 142, 0.1);
    }
    
    .input-group-text {
        background: #f7fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px 0 0 8px;
        color: #4a5568;
        font-weight: 600;
    }
    
    .select2-container--default .select2-selection--single {
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        height: calc(2.75rem + 2px);
        padding: 0.5rem;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 1.75rem;
        padding-left: 0.5rem;
    }
    
    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #11998e;
    }
    
    .btn-submit {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        border: none;
        color: white;
        padding: 0.75rem 2rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 2px 4px rgba(17, 153, 142, 0.3);
        min-width: 150px;
    }
    
    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(17, 153, 142, 0.4);
        color: white;
    }
    
    .btn-submit:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }
    
    .btn-cancel {
        background: #e2e8f0;
        border: none;
        color: #4a5568;
        padding: 0.75rem 2rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        min-width: 150px;
    }
    
    .btn-cancel:hover {
        background: #cbd5e0;
        color: #2d3748;
    }
    
    .alert-modern {
        border: none;
        border-radius: 8px;
        padding: 1rem 1.5rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .alert-danger {
        background: #fff5f5;
        color: #c53030;
        border-left: 4px solid #f56565;
    }
    
    .breadcrumb-modern {
        background: transparent;
        padding: 0;
        margin: 0;
    }
    
    .breadcrumb-modern .breadcrumb-item a {
        color: #11998e;
        text-decoration: none;
    }
    
    .breadcrumb-modern .breadcrumb-item.active {
        color: #718096;
    }
    
    .form-section {
        background: #f7fafc;
        padding: 1.5rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }
    
    .form-section-title {
        color: #2d3748;
        font-weight: 600;
        font-size: 1rem;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #11998e;
    }
    
    .required-indicator {
        color: #f56565;
        font-weight: bold;
    }
    
    .upload-area {
        border: 2px dashed #e2e8f0;
        border-radius: 8px;
        padding: 2rem;
        text-align: center;
        background: #f7fafc;
        transition: all 0.3s;
        cursor: pointer;
    }
    
    .upload-area:hover {
        border-color: #11998e;
        background: #e6fffa;
    }
    
    .upload-area.dragover {
        border-color: #11998e;
        background: #e6fffa;
    }
    
    .upload-icon {
        font-size: 3rem;
        color: #11998e;
        margin-bottom: 1rem;
    }
    
    .image-preview {
        max-width: 200px;
        max-height: 200px;
        border-radius: 8px;
        margin: 1rem auto;
        display: none;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    @media (max-width: 768px) {
        .page-header h1 {
            font-size: 1.5rem;
        }
        
        .form-card .card-body {
            padding: 1.5rem;
        }
        
        .btn-submit, .btn-cancel {
            width: 100%;
            margin-bottom: 0.5rem;
        }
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
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('trademarks::layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Create Client</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb breadcrumb-modern float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('trademarks.home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('clients.index') }}">Clients</a></li>
              <li class="breadcrumb-item active">Create</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Page Header -->
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-12">
              <h1><i class="fas fa-plus-circle"></i> Create New Client</h1>
              <p>Add a new client to the trademark management system</p>
            </div>
          </div>
        </div>

        <!-- Validation Errors -->
        @if ($errors->any())
        <div class="alert alert-danger alert-modern alert-dismissible fade show" role="alert">
            <h5><i class="fas fa-exclamation-triangle mr-2"></i><strong>Whoops!</strong> There were some problems with your input.</h5>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        @endif

        <!-- Form Card -->
        <div class="row justify-content-center">
          <div class="col-lg-10 col-md-12">
            <div class="card form-card">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-edit mr-2"></i> Client Information</h3>
              </div>
              
              <div class="card-body">
                <form class="form-group" action="{{ route('clients.store') }}" method="POST" enctype="multipart/form-data" id="clientForm">
                  @csrf
                  
                  <!-- Basic Information Section -->
                  <div class="form-section">
                    <div class="form-section-title">
                      <i class="fas fa-info-circle mr-2"></i> Basic Information
                    </div>
                    
                    <div class="row">
                      <div class="col-md-12">
                        <div class="form-group">
                          <label for="client_name">
                            <i class="fas fa-building"></i> Client Name <span class="required-indicator">*</span>
                          </label>
                          <input type="text" 
                                 id="client_name"
                                 class="form-control" 
                                 name="name" 
                                 value="{{ old('name') }}" 
                                 placeholder="Enter client name (e.g., ABC Corporation)"
                                 required>
                          <small class="form-text text-muted">
                            <i class="fas fa-info-circle"></i> Enter the full legal name of the client
                          </small>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <div class="form-group">
                          <label for="code"><i class="fas fa-barcode"></i> Code</label>
                          <input type="text" id="code" class="form-control" name="code" value="{{ old('code') }}" maxlength="32" placeholder="Leave blank to auto-generate">
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Location & Type Section -->
                  <div class="form-section">
                    <div class="form-section-title">
                      <i class="fas fa-map-marker-alt mr-2"></i> Location & Classification
                    </div>
                    
                    <div class="row">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="client_country">
                            <i class="fas fa-globe"></i> Country <span class="required-indicator">*</span>
                          </label>
                          <select class="form-control select2" 
                                  id="client_country"
                                  style="width: 100%;" 
                                  name="country"
                                  required>
                            <option value="">Choose Country</option>
                            @foreach ($countries as $country)
                            <option value="{{ $country->id }}" {{ old('country') == $country->id ? 'selected' : '' }}>
                              {{ $country->country_name }}
                            </option>
                            @endforeach
                          </select>
                          <small class="form-text text-muted">
                            <i class="fas fa-info-circle"></i> Select the client's country of residence
                          </small>
                        </div>
                      </div>

                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="client_type">
                            <i class="fas fa-tag"></i> Client Type <span class="required-indicator">*</span>
                          </label>
                          <select class="form-control select2" 
                                  id="client_type"
                                  style="width: 100%;" 
                                  name="type_client"
                                  required>
                            <option value="">Choose Client Type</option>
                            @foreach ($type_clients as $type_client)
                            <option value="{{ $type_client->id }}" {{ old('type_client') == $type_client->id ? 'selected' : '' }}>
                              {{ $type_client->type_client_name }}
                            </option>
                            @endforeach
                          </select>
                          <small class="form-text text-muted">
                            <i class="fas fa-info-circle"></i> Select the classification type of the client
                          </small>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Image Upload Section -->
                  <div class="form-section">
                    <div class="form-section-title">
                      <i class="fas fa-image mr-2"></i> Client Logo / Image
                    </div>
                    
                    <div class="form-group">
                      <label for="client_image">
                        <i class="fas fa-cloud-upload-alt"></i> Upload Image <span class="required-indicator">*</span>
                      </label>
                      
                      <div class="upload-area" id="uploadArea">
                        <div class="upload-icon">
                          <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <h5>Drag & Drop your image here</h5>
                        <p class="text-muted">or click to browse</p>
                        <p class="text-muted"><small>Supported formats: JPG, JPEG, PNG (Max size: 2MB)</small></p>
                        <input type="file" 
                               id="client_image" 
                               name="img_path" 
                               class="form-control d-none" 
                               accept="image/jpeg,image/png,image/jpg"
                               required>
                      </div>
                      
                      <div class="text-center">
                        <img id="imagePreview" class="image-preview" src="" alt="Image Preview">
                        <p id="fileName" class="mt-2 text-muted"></p>
                      </div>
                    </div>
                  </div>

                  <!-- Action Buttons -->
                  <div class="form-group mt-4">
                    <div class="row">
                      <div class="col-md-6 text-md-left text-center mb-2 mb-md-0">
                        <a href="{{ route('clients.index') }}" class="btn btn-cancel">
                          <i class="fas fa-times mr-2"></i> Cancel
                        </a>
                      </div>
                      <div class="col-md-6 text-md-right text-center">
                        <button class="btn btn-submit" type="submit" id="submitBtn">
                          <i class="fas fa-save mr-2"></i> Create Client
                        </button>
                      </div>
                    </div>
                  </div>
                  
                </form>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
    <!-- /.content -->
  </div>

  @include('layouts.footer')
  
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('layouts.footerscript')

<script>
  $(function () {
    // Initialize Select2 Elements
    $('.select2').select2({
      theme: 'bootstrap4',
      placeholder: function() {
        return $(this).find('option:first').text();
      },
      allowClear: false
    });

    // Form submission handler
    $('#clientForm').on('submit', function(e) {
      // Disable submit button to prevent double submission
      $('#submitBtn').prop('disabled', true);
      $('#submitBtn').html('<i class="fas fa-spinner fa-spin mr-2"></i> Creating...');
      
      // Re-enable after 5 seconds as a safety measure
      setTimeout(function() {
        $('#submitBtn').prop('disabled', false);
        $('#submitBtn').html('<i class="fas fa-save mr-2"></i> Create Client');
      }, 5000);
    });

    // Real-time validation feedback
    $('#client_name').on('input', function() {
      if ($(this).val().trim().length > 0) {
        $(this).removeClass('is-invalid').addClass('is-valid');
      } else {
        $(this).removeClass('is-valid').addClass('is-invalid');
      }
    });

    $('#client_country, #client_type').on('change', function() {
      if ($(this).val()) {
        $(this).removeClass('is-invalid').addClass('is-valid');
      } else {
        $(this).removeClass('is-valid').addClass('is-invalid');
      }
    });

    // File upload handling
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('client_image');
    const imagePreview = document.getElementById('imagePreview');
    const fileName = document.getElementById('fileName');

    // Click to upload
    uploadArea.addEventListener('click', function() {
      fileInput.click();
    });

    // Drag and drop
    uploadArea.addEventListener('dragover', function(e) {
      e.preventDefault();
      uploadArea.classList.add('dragover');
    });

    uploadArea.addEventListener('dragleave', function(e) {
      e.preventDefault();
      uploadArea.classList.remove('dragover');
    });

    uploadArea.addEventListener('drop', function(e) {
      e.preventDefault();
      uploadArea.classList.remove('dragover');
      
      const files = e.dataTransfer.files;
      if (files.length > 0) {
        fileInput.files = files;
        handleFileSelect(files[0]);
      }
    });

    // File input change
    fileInput.addEventListener('change', function(e) {
      if (this.files && this.files[0]) {
        handleFileSelect(this.files[0]);
      }
    });

    function handleFileSelect(file) {
      // Validate file size (2MB)
      if (file.size > 2048 * 1024) {
        alert('File size must be less than 2MB');
        fileInput.value = '';
        return;
      }
      
      // Validate file type
      const validTypes = ['image/jpeg', 'image/png', 'image/jpg'];
      if (!validTypes.includes(file.type)) {
        alert('Please upload a valid image file (JPG, JPEG, PNG)');
        fileInput.value = '';
        return;
      }
      
      // Show preview
      const reader = new FileReader();
      reader.onload = function(e) {
        imagePreview.src = e.target.result;
        imagePreview.style.display = 'block';
        fileName.innerHTML = '<i class="fas fa-check-circle text-success mr-1"></i><strong>' + file.name + '</strong>';
        fileInput.classList.add('is-valid');
      };
      reader.readAsDataURL(file);
    }
  });
</script>

</body>
</html>
