<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Requirement | TradeMarks Module</title>

  @include('layouts.headerscript')

  <link rel="stylesheet" href="{{ asset('plugins/summernote/summernote-bs4.min.css') }}">
  
  <style>
    .page-header {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      color: white;
      padding: 2.5rem 0;
      margin-bottom: 2rem;
      border-radius: 0.5rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .form-card {
      background: white;
      border-radius: 15px;
      padding: 2.5rem;
      box-shadow: 0 4px 20px rgba(0,0,0,0.08);
      margin-bottom: 2rem;
    }
    
    .form-section-title {
      font-size: 1.3rem;
      font-weight: 600;
      color: #f5576c;
      margin-bottom: 1.5rem;
      padding-bottom: 0.75rem;
      border-bottom: 2px solid #f0f0f0;
      display: flex;
      align-items: center;
    }
    
    .form-section-title i {
      margin-right: 0.75rem;
      font-size: 1.5rem;
    }
    
    .form-group label {
      font-weight: 600;
      color: #333;
      margin-bottom: 0.75rem;
      font-size: 0.95rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    .form-group label i {
      color: #f5576c;
      margin-right: 0.5rem;
    }
    
    .form-control, .select2-container--default .select2-selection--single {
      height: 50px !important;
      border: 2px solid #e0e0e0 !important;
      border-radius: 10px !important;
      transition: all 0.3s ease !important;
      font-size: 1rem !important;
    }
    
    .form-control:focus {
      border-color: #f5576c !important;
      box-shadow: 0 0 0 3px rgba(245, 87, 108, 0.1) !important;
    }
    
    .select2-container--default .select2-selection--single:hover {
      border-color: #f5576c !important;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 46px !important;
      padding-left: 20px !important;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 46px !important;
      right: 10px !important;
    }
    
    .btn-submit {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      color: white;
      padding: 1rem 3rem;
      border-radius: 50px;
      font-weight: 600;
      font-size: 1.1rem;
      border: none;
      box-shadow: 0 6px 20px rgba(245, 87, 108, 0.4);
      transition: all 0.3s ease;
    }
    
    .btn-submit:hover:not(:disabled) {
      transform: translateY(-3px);
      box-shadow: 0 10px 30px rgba(245, 87, 108, 0.6);
      color: white;
    }
    
    .btn-submit:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }
    
    .btn-cancel {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      color: white;
      padding: 1rem 3rem;
      border-radius: 50px;
      font-weight: 600;
      font-size: 1.1rem;
      border: none;
      box-shadow: 0 6px 20px rgba(79, 172, 254, 0.3);
      transition: all 0.3s ease;
    }
    
    .btn-cancel:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 30px rgba(79, 172, 254, 0.5);
      color: white;
    }
    
    .note-editor {
      border: 2px solid #e0e0e0 !important;
      border-radius: 10px !important;
    }
    
    .note-editor:hover {
      border-color: #f5576c !important;
    }
    
    .note-toolbar {
      background: #f8f9fa !important;
      border-bottom: 2px solid #e0e0e0 !important;
    }
    
    .alert-modern {
      border-radius: 10px;
      border: none;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      padding: 1rem 1.5rem;
    }
    
    .required-asterisk {
      color: #ff6b6b;
      margin-left: 0.25rem;
    }

    .fee-table-toggle {
      margin-top: 1.25rem;
      padding: 1rem 1.25rem;
      border: 1px solid #e0e0e0;
      border-radius: 12px;
      background: #fff5f8;
    }

    .fee-table-toggle .custom-control-label {
      font-weight: 600;
      cursor: pointer;
    }
    
    .info-badge {
      background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
      padding: 1rem 1.5rem;
      border-radius: 10px;
      margin-bottom: 2rem;
      border-left: 4px solid #ff9a8b;
    }
    
    .info-badge i {
      color: #ff6b6b;
      margin-right: 0.75rem;
      font-size: 1.2rem;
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

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    
    <!-- Page Header -->
    <div class="page-header">
      <div class="container-fluid">
        <div class="row align-items-center">
          <div class="col-md-8">
            <h1 class="mb-0">
              <i class="fas fa-edit mr-2"></i>
              Edit Requirement
            </h1>
            <p class="mb-0 mt-2 opacity-75">Update trademark filing requirements</p>
          </div>
          <div class="col-md-4 text-right">
            <a href="{{ route('requirments.index') }}" class="btn-cancel">
              <i class="fas fa-arrow-left mr-2"></i>Back to List
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Error Messages -->
        @if ($errors->any())
        <div class="alert alert-danger alert-modern alert-dismissible fade show" role="alert">
          <h5><i class="fas fa-exclamation-triangle mr-2"></i><strong>Whoops!</strong> There were some problems with your input:</h5>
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

        <div class="row">
          <div class="col-lg-10 offset-lg-1">
            
            <!-- Info Badge -->
            <div class="info-badge">
              <i class="fas fa-lightbulb"></i>
              <strong>Editing ID {{ $requirments->id }}:</strong> Make changes to the requirement details below and save when done.
            </div>

            <form action="{{ route('requirments.update', $requirments->id) }}" method="POST" enctype="multipart/form-data" id="requirement-form">
              @csrf
              @method('PUT')

              <!-- Main Details Section -->
              <div class="form-card">
                <div class="form-section-title">
                  <i class="fas fa-info-circle"></i>
                  <span>Basic Information</span>
                </div>
                
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>
                        <i class="fas fa-tasks"></i>Procedure
                        <span class="required-asterisk">*</span>
                      </label>
                      <select class="form-control select2" name="procedure_id" id="procedure_id" required>
                        <option value="">-- Select Procedure --</option>
                        @foreach ($procedures as $procedure)
                        <option value="{{ $procedure->id }}" {{ $procedure->id == $requirments->procedure_id ? 'selected' : '' }}>
                          {{ $procedure->procedure_name }}
                        </option>
                        @endforeach
                      </select>
                      <small class="form-text text-muted">
                        <i class="fas fa-lightbulb mr-1"></i>Select the trademark filing procedure
                      </small>
                    </div>
                  </div>
                  
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>
                        <i class="fas fa-globe"></i>Country
                        <span class="required-asterisk">*</span>
                      </label>
                      <select class="form-control select2" name="country_id" id="country_id" required>
                        <option value="">-- Select Country --</option>
                        @foreach ($countries as $country)
                        <option value="{{ $country->id }}" {{ $country->id == $requirments->country_id ? 'selected' : '' }}>
                          {{ $country->country_name }}
                        </option>
                        @endforeach
                      </select>
                      <small class="form-text text-muted">
                        <i class="fas fa-lightbulb mr-1"></i>Select the country for this requirement
                      </small>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Requirements Content Section -->
              <div class="form-card">
                <div class="form-section-title">
                  <i class="fas fa-file-contract"></i>
                  <span>Requirement Details</span>
                </div>
                
                <div class="form-group">
                  <label>
                    <i class="fas fa-list-ul"></i>Requirements
                    <span class="required-asterisk">*</span>
                  </label>
                  <textarea id="summernote" name="Requirements" required>{!! $requirments->Requirements !!}</textarea>
                  <small class="form-text text-muted mt-2">
                    <i class="fas fa-info-circle mr-1"></i>Update detailed requirements for trademark filing. You can use rich text formatting.
                  </small>
                </div>

                <div class="fee-table-toggle">
                  <input type="hidden" name="include_fee_table" value="0">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="include_fee_table" name="include_fee_table" value="1" {{ old('include_fee_table', $requirments->include_fee_table ? '1' : '0') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="include_fee_table">Include the fee table</label>
                  </div>
                  <small class="form-text text-muted mb-3">
                    <i class="fas fa-lightbulb mr-1"></i>When this is on, the page and the PDF show the fee table from Fee Management. Turn it off to leave the table out.
                  </small>
                  <input type="hidden" name="include_vat" value="0">
                  <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="include_vat" name="include_vat" value="1" {{ old('include_vat', $requirments->include_vat ? '1' : '0') == '1' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="include_vat">Include 15% VAT</label>
                  </div>
                  <small class="form-text text-muted">
                    <i class="fas fa-lightbulb mr-1"></i>When this is on, 15% of the attorney fee is shown and added to the total. Turn it off to leave VAT out.
                  </small>
                </div>
              </div>

              <!-- Action Buttons -->
              <div class="form-card text-center">
                <button type="submit" class="btn btn-submit">
                  <i class="fas fa-save mr-2"></i>Update Requirement
                </button>
                <a href="{{ route('requirments.show', $requirments->id) }}" class="btn btn-cancel ml-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                  <i class="fas fa-eye mr-2"></i>View Details
                </a>
                <a href="{{ route('requirments.index') }}" class="btn btn-cancel ml-3">
                  <i class="fas fa-times mr-2"></i>Cancel
                </a>
              </div>

            </form>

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
<script src="{{ asset('plugins/summernote/summernote-bs4.min.js') }}"></script>

<script>
  $(function () {
    // Initialize Select2
    $('.select2').select2({
      theme: 'bootstrap4',
      placeholder: 'Select an option',
      width: '100%'
    });
    
    // Initialize Summernote
    $('#summernote').summernote({
      height: 350,
      placeholder: 'Enter detailed requirements here...',
      toolbar: [
        ['style', ['style', 'bold', 'italic', 'underline', 'clear']],
        ['font', ['strikethrough', 'superscript', 'subscript']],
        ['fontsize', ['fontsize']],
        ['color', ['color']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['height', ['height']],
        ['insert', ['link', 'table', 'hr']],
        ['view', ['fullscreen', 'codeview', 'help']]
      ]
    });
  });
  
  // Form submission handling
  $('#requirement-form').on('submit', function(e) {
    const procedure = $('#procedure_id').val();
    const country = $('#country_id').val();
    const requirements = $('#summernote').summernote('code');
    
    // Validation
    if(!procedure || !country || !requirements || requirements === '<p><br></p>') {
      e.preventDefault();
      Swal.fire({
        title: 'Missing Information',
        text: 'Please fill in all required fields',
        icon: 'warning',
        confirmButtonText: 'OK',
        confirmButtonColor: '#f5576c'
      });
      return false;
    }
    
    // Disable submit button
    $(this).find('button[type="submit"]').prop('disabled', true).html(
      '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...'
    );
  });
  
  // Add animation on page load
  $(document).ready(function() {
    $('.form-card').each(function(index) {
      $(this).hide().delay(200 * index).fadeIn(600);
    });
  });
</script>

</body>
</html>
