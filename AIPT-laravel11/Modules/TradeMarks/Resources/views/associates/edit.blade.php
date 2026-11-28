<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Associate | TradeMarks</title>

  @include('layouts.headerscript')
  
  <style>
    .card-primary.card-outline {
      border-top: 3px solid #007bff;
    }
    
    .form-icon {
      color: #6c757d;
    }
    
    .required-field::after {
      content: " *";
      color: #dc3545;
      font-weight: bold;
    }
    
    .btn-icon {
      margin-right: 5px;
    }
    
    .alert-validation {
      border-left: 4px solid #dc3545;
      background-color: #f8d7da;
      border-color: #f5c6cb;
    }
    
    .alert-validation ul {
      margin-bottom: 0;
      padding-left: 20px;
    }
    
    .page-title-box {
      padding-bottom: 15px;
      border-bottom: 1px solid #dee2e6;
      margin-bottom: 20px;
    }
    
    .page-title-box h1 {
      font-size: 24px;
      font-weight: 600;
      color: #343a40;
      margin: 0;
    }
    
    .page-title-box .page-subtitle {
      font-size: 14px;
      color: #6c757d;
      margin-top: 5px;
    }
    
    .form-control:focus, .select2-container--default .select2-selection--single:focus {
      border-color: #80bdff;
      box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25);
    }
    
    .card-body {
      padding: 2rem;
    }
    
    .current-image-preview {
      text-align: center;
      padding: 20px;
      background-color: #f8f9fa;
      border-radius: 8px;
      margin-bottom: 15px;
    }
    
    .current-image-preview img {
      max-width: 200px;
      height: auto;
      border-radius: 8px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .image-upload-area {
      border: 2px dashed #dee2e6;
      border-radius: 8px;
      padding: 30px;
      text-align: center;
      background-color: #f8f9fa;
      cursor: pointer;
      transition: all 0.3s;
    }
    
    .image-upload-area:hover {
      border-color: #007bff;
      background-color: #e7f3ff;
    }
    
    .image-upload-area i {
      font-size: 48px;
      color: #007bff;
      margin-bottom: 10px;
    }
    
    @media (max-width: 768px) {
      .card-body {
        padding: 1.25rem;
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
            <h1 class="m-0">Edit Associate</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('associates.index') }}">Associates</a></li>
              <li class="breadcrumb-item active">Edit</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-lg-8 col-md-10">
            
            <!-- Display validation errors -->
            @if ($errors->any())
              <div class="alert alert-danger alert-dismissible fade show alert-validation" role="alert">
                <h5 class="alert-heading"><i class="icon fas fa-exclamation-triangle"></i> Validation Error!</h5>
                <p>Please correct the following errors:</p>
                <ul>
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
            @endif

            <!-- Main Card -->
            <div class="card card-primary card-outline">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-user-edit mr-2"></i>
                  Edit Associate Information
                </h3>
                <div class="card-tools">
                  <a href="{{ route('associates.index') }}" class="btn btn-tool" title="Back to Associates">
                    <i class="fas fa-arrow-left"></i>
                  </a>
                </div>
              </div>
              
              <form action="{{ route('associates.update', $associate[0]->id) }}" method="POST" enctype="multipart/form-data" id="associateForm">
                @csrf
                @method('PUT')
                
                <div class="card-body">
                  <div class="page-title-box">
                    <h1>Update Associate Details</h1>
                    <p class="page-subtitle">Modify the information below to update the associate record</p>
                  </div>

                  <!-- Associate Name -->
                  @can('access-to-associates')
                  <div class="form-group">
                    <label for="name" class="required-field">
                      <i class="fas fa-user-tie form-icon"></i> Associate Name
                    </label>
                    <input 
                      type="text" 
                      class="form-control form-control-lg @error('name') is-invalid @enderror" 
                      id="name"
                      name="name" 
                      value="{{ old('name', $associate[0]->associate_name) }}" 
                      placeholder="Enter associate's full name"
                      required
                      autofocus>
                    @error('name')
                      <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                      </span>
                    @enderror
                    <small class="form-text text-muted">Enter the full name of the associate</small>
                  </div>
                  @else
                  <div class="form-group">
                    <label><i class="fas fa-user-secret form-icon"></i> Associate Name</label>
                    <input type="text" class="form-control form-control-lg" value="{{ $associate[0]->code ?? '' }}" disabled>
                    <small class="form-text text-muted">You do not have permission to view or change the associate name.</small>
                  </div>
                  @endcan

                  <div class="form-group">
                    <label for="code"><i class="fas fa-barcode form-icon"></i> Code</label>
                    <input type="text" class="form-control form-control-lg @error('code') is-invalid @enderror"
                           id="code" name="code" value="{{ old('code', $associate[0]->code ?? '') }}" maxlength="32">
                    @error('code')<span class="invalid-feedback"><strong>{{ $message }}</strong></span>@enderror
                  </div>

                  <!-- Country Selection -->
                  <div class="form-group">
                    <label for="country" class="required-field">
                      <i class="fas fa-globe form-icon"></i> Country
                    </label>
                    <select 
                      class="form-control form-control-lg select2 @error('country') is-invalid @enderror" 
                      id="country"
                      name="country"
                      style="width: 100%;"
                      required>
                      <option value="">-- Select Country --</option>
                      @foreach ($countries as $country)
                        <option value="{{ $country->id }}" {{ old('country', $associate[0]->country_id) == $country->id ? 'selected' : '' }}>
                          {{ $country->country_name }}
                        </option>
                      @endforeach
                    </select>
                    @error('country')
                      <span class="invalid-feedback d-block" role="alert">
                        <strong>{{ $message }}</strong>
                      </span>
                    @enderror
                    <small class="form-text text-muted">Select the country of the associate</small>
                  </div>

                  <!-- Current Image Preview -->
                  @if($associate[0]->img_path)
                  <div class="form-group">
                    <label><i class="fas fa-image form-icon"></i> Current Profile Image</label>
                    <div class="current-image-preview">
                      @if(file_exists(public_path('public/associateimage/' . $associate[0]->img_path)))
                        <img src="{{ asset('public/associateimage/' . $associate[0]->img_path) }}" 
                             alt="{{ $associate[0]->associate_name }}"
                             onerror="this.onerror=null; this.src='{{ asset('dist/img/avatar.png') }}';">
                        <p class="text-muted mt-2 mb-0">
                          <small>{{ $associate[0]->img_path }}</small>
                        </p>
                      @else
                        <div class="alert alert-warning mb-0">
                          <i class="fas fa-exclamation-triangle"></i> Current image file not found
                        </div>
                      @endif
                    </div>
                  </div>
                  @endif

                  <!-- Image Upload -->
                  <div class="form-group">
                    <label for="img_path">
                      <i class="fas fa-image form-icon"></i> {{ $associate[0]->img_path ? 'Change Profile Image' : 'Upload Profile Image' }}
                    </label>
                    <div class="image-upload-area" onclick="document.getElementById('img_path').click()">
                      <i class="fas fa-cloud-upload-alt"></i>
                      <h5>Click to {{ $associate[0]->img_path ? 'change' : 'upload' }} image</h5>
                      <p class="text-muted mb-0">JPG, PNG or JPEG (Max 2MB)</p>
                      <p class="text-muted mb-0" id="file-name"></p>
                    </div>
                    <input 
                      type="file" 
                      class="form-control @error('img_path') is-invalid @enderror" 
                      id="img_path"
                      name="img_path"
                      accept="image/jpeg,image/png,image/jpg"
                      style="display: none;">
                    @error('img_path')
                      <span class="invalid-feedback d-block" role="alert">
                        <strong>{{ $message }}</strong>
                      </span>
                    @enderror
                    <small class="form-text text-muted">Leave empty to keep the current image</small>
                  </div>

                  <hr class="my-4">

                  <!-- Form Actions -->
                  <div class="row">
                    <div class="col-12">
                      <div class="float-right">
                        <a href="{{ route('associates.index') }}" class="btn btn-secondary btn-lg mr-2">
                          <i class="fas fa-times btn-icon"></i>
                          Cancel
                        </a>
                        <button type="submit" class="btn btn-primary btn-lg btn_submit">
                          <i class="fas fa-save btn-icon"></i>
                          Update Associate
                        </button>
                      </div>
                      <div class="clearfix"></div>
                    </div>
                  </div>
                </div>
              </form>
            </div>
            <!-- /.card -->

            <!-- Info Box -->
            <div class="callout callout-info">
              <h5><i class="fas fa-info-circle"></i> Note:</h5>
              <p>All fields marked with <span class="text-danger">*</span> are required. Updating this information will affect all associated trademark records.</p>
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
      placeholder: '-- Select Country --',
      allowClear: true
    });

    // Form submission handling
    $('#associateForm').on('submit', function() {
      $('.btn_submit').prop('disabled', true)
        .html('<i class="fas fa-spinner fa-spin btn-icon"></i> Updating...');
    });

    // Add client-side validation feedback
    $('input[required], select[required]').on('invalid', function() {
      $(this).addClass('is-invalid');
    }).on('input change', function() {
      if (this.validity.valid) {
        $(this).removeClass('is-invalid').addClass('is-valid');
      }
    });

    // Image upload preview
    $('#img_path').on('change', function() {
      const fileName = $(this).val().split('\\').pop();
      if (fileName) {
        $('#file-name').text('New file: ' + fileName).addClass('text-success');
      } else {
        $('#file-name').text('');
      }
    });
  });
</script>
</body>
</html>
