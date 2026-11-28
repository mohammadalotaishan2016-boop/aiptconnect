<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Applicant | TradeMarks</title>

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
            <h1 class="m-0">Edit Applicant</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('trademarks.applicants.index') }}">Applicants</a></li>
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
                  Edit Applicant Information
                </h3>
                <div class="card-tools">
                  <a href="{{ route('trademarks.applicants.index') }}" class="btn btn-tool" title="Back to Applicants">
                    <i class="fas fa-arrow-left"></i>
                  </a>
                </div>
              </div>
              
              <form action="{{ route('trademarks.applicants.update', $applicant->id) }}" method="POST" enctype="multipart/form-data" id="applicantForm">
                @csrf
                @method('PUT')
                
                <div class="card-body">
                  <div class="page-title-box">
                    <h1>Update Applicant Details</h1>
                    <p class="page-subtitle">Modify the information below to update the applicant record</p>
                  </div>

                  <div class="form-group">
                    <label for="name_en" class="required-field">
                      <i class="fas fa-user form-icon"></i> الاسم (English)
                    </label>
                    <input 
                      type="text" 
                      class="form-control form-control-lg @error('name_en') is-invalid @enderror" 
                      id="name_en"
                      name="name_en" 
                      value="{{ old('name_en', $applicant->name_en ?? $applicant->name) }}" 
                      placeholder="Enter applicant name in English"
                      required
                      autofocus>
                    @error('name_en')
                      <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                      </span>
                    @enderror
                  </div>

                  <div class="form-group">
                    <label for="name_ar">
                      <i class="fas fa-user form-icon"></i> الاسم (Arabic)
                    </label>
                    <input 
                      type="text" 
                      class="form-control form-control-lg @error('name_ar') is-invalid @enderror" 
                      id="name_ar"
                      name="name_ar" 
                      value="{{ old('name_ar', $applicant->name_ar) }}" 
                      placeholder="أدخل اسم مقدم الطلب بالعربية"
                      dir="rtl">
                    @error('name_ar')
                      <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                      </span>
                    @enderror
                  </div>

                  <div class="form-group">
                    <label for="address_en">
                      <i class="fas fa-map-marker-alt form-icon"></i> العنوان (English)
                    </label>
                    <textarea 
                      class="form-control @error('address_en') is-invalid @enderror" 
                      id="address_en"
                      name="address_en" 
                      rows="2"
                      placeholder="Enter address in English">{{ old('address_en', $applicant->address_en) }}</textarea>
                    @error('address_en')
                      <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                      </span>
                    @enderror
                  </div>

                  <div class="form-group">
                    <label for="address_ar">
                      <i class="fas fa-map-marker-alt form-icon"></i> العنوان (Arabic)
                    </label>
                    <textarea 
                      class="form-control @error('address_ar') is-invalid @enderror" 
                      id="address_ar"
                      name="address_ar" 
                      rows="2"
                      placeholder="أدخل العنوان بالعربية"
                      dir="rtl">{{ old('address_ar', $applicant->address_ar) }}</textarea>
                    @error('address_ar')
                      <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                      </span>
                    @enderror
                  </div>

                  <div class="form-group">
                    <label for="code">
                      <i class="fas fa-barcode form-icon"></i> Code
                    </label>
                    <input
                      type="text"
                      class="form-control form-control-lg @error('code') is-invalid @enderror"
                      id="code"
                      name="code"
                      value="{{ old('code', $applicant->code) }}"
                      maxlength="32">
                    @error('code')
                      <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                  </div>

                  <!-- Country Selection -->
                  <div class="form-group">
                    <label for="country_id" class="required-field">
                      <i class="fas fa-globe form-icon"></i> Country
                    </label>
                    <select 
                      class="form-control form-control-lg select2 @error('country_id') is-invalid @enderror" 
                      id="country_id"
                      name="country_id"
                      style="width: 100%;"
                      required>
                      <option value="">-- Select Country --</option>
                      @foreach ($countries as $country)
                        <option value="{{ $country->id }}" {{ old('country_id', $applicant->country_id) == $country->id ? 'selected' : '' }}>
                          {{ $country->country_name }}
                        </option>
                      @endforeach
                    </select>
                    @error('country_id')
                      <span class="invalid-feedback d-block" role="alert">
                        <strong>{{ $message }}</strong>
                      </span>
                    @enderror
                    <small class="form-text text-muted">Select the country of the applicant</small>
                  </div>

                  <hr class="my-4">

                  <!-- Form Actions -->
                  <div class="row">
                    <div class="col-12">
                      <div class="float-right">
                        <a href="{{ route('trademarks.applicants.index') }}" class="btn btn-secondary btn-lg mr-2">
                          <i class="fas fa-times btn-icon"></i>
                          Cancel
                        </a>
                        <button type="submit" class="btn btn-primary btn-lg btn_submit">
                          <i class="fas fa-save btn-icon"></i>
                          Update Applicant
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
    $('#applicantForm').on('submit', function() {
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
  });
</script>
</body>
</html>
