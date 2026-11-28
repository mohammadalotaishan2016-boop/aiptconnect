<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Procedure - TradeMarks</title>

  @include('layouts.headerscript')
  
  <style>
    /* Modern Form Styling */
    .page-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        background: linear-gradient(135deg, #f6ad55 0%, #ed8936 100%);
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
        color: #f6ad55;
        margin-right: 0.5rem;
    }
    
    .form-control {
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        padding: 0.75rem 1rem;
        transition: all 0.3s;
    }
    
    .form-control:focus {
        border-color: #f6ad55;
        box-shadow: 0 0 0 3px rgba(246, 173, 85, 0.1);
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
        height: calc(2.5rem + 2px);
        padding: 0.5rem;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 1.5rem;
        padding-left: 0.5rem;
    }
    
    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #f6ad55;
    }
    
    .btn-submit {
        background: linear-gradient(135deg, #f6ad55 0%, #ed8936 100%);
        border: none;
        color: white;
        padding: 0.75rem 2rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 2px 4px rgba(246, 173, 85, 0.3);
        min-width: 150px;
    }
    
    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(246, 173, 85, 0.4);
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
        color: #f6ad55;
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
        border-bottom: 2px solid #f6ad55;
    }
    
    .required-indicator {
        color: #f56565;
        font-weight: bold;
    }
    
    .info-badge {
        background: #fef5e7;
        border: 1px solid #f6ad55;
        color: #744210;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }
    
    .info-badge i {
        color: #f6ad55;
        margin-right: 0.5rem;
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
            <h1 class="m-0">Edit Procedure</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb breadcrumb-modern float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('trademarks.dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('procedures.index') }}">Procedures</a></li>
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
        
        <!-- Page Header -->
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-12">
              <h1><i class="fas fa-edit"></i> Edit Procedure</h1>
              <p>Update procedure information and settings</p>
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
          <div class="col-lg-8 col-md-10">
            <div class="card form-card">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-pencil-alt mr-2"></i> Update Procedure Information</h3>
              </div>
              
              <div class="card-body">
                <!-- Info Badge -->
                <div class="info-badge">
                  <i class="fas fa-info-circle"></i>
                  <strong>Note:</strong> You are editing procedure: <strong>{{ $procedures[0]->procedure_name }}</strong>
                </div>

                <form class="form-group" action="{{ route('procedures.update', $procedures[0]->id) }}" method="POST" enctype="multipart/form-data" id="procedureForm">
                  @csrf 
                  @method('PUT')
                  
                  <!-- Procedure Name Section -->
                  <div class="form-section">
                    <div class="form-section-title">
                      <i class="fas fa-info-circle mr-2"></i> Basic Information
                    </div>
                    
                    <div class="form-group">
                      <label for="procedure_name">
                        <i class="fas fa-tasks"></i> Procedure Name <span class="required-indicator">*</span>
                      </label>
                      <input type="text" 
                             id="procedure_name"
                             class="form-control" 
                             name="name" 
                             value="{{ old('name', $procedures[0]->procedure_name) }}" 
                             placeholder="Enter procedure name (e.g., Filing, Registration, Publication)"
                             required>
                      <small class="form-text text-muted">
                        <i class="fas fa-info-circle"></i> Enter a clear and descriptive name for this procedure
                      </small>
                    </div>
                  </div>

                  <!-- Status Section -->
                  <div class="form-section">
                    <div class="form-section-title">
                      <i class="fas fa-flag mr-2"></i> Status Configuration
                    </div>
                    
                    <div class="form-group">
                      <label for="procedure_status">
                        <i class="fas fa-flag"></i> Associated Status <span class="required-indicator">*</span>
                      </label>
                      <select class="form-control select2" 
                              id="procedure_status"
                              style="width: 100%;" 
                              name="methodes"
                              required>
                        <option value="">Choose the Status</option>
                        @foreach ($methode as $methode_one)
                        <option value="{{ $methode_one->id }}" 
                                {{ ($methode_one->id == $procedures[0]->mid || old('methodes') == $methode_one->id) ? 'selected' : '' }}>
                          {{ $methode_one->_methode_name }}
                        </option>
                        @endforeach
                      </select>
                      <small class="form-text text-muted">
                        <i class="fas fa-info-circle"></i> Select the status that will be associated with this procedure
                      </small>
                    </div>
                  </div>

                  <!-- Action Buttons -->
                  <div class="form-group mt-4">
                    <div class="row">
                      <div class="col-md-6 text-md-left text-center mb-2 mb-md-0">
                        <a href="{{ route('procedures.index') }}" class="btn btn-cancel">
                          <i class="fas fa-times mr-2"></i> Cancel
                        </a>
                      </div>
                      <div class="col-md-6 text-md-right text-center">
                        <button class="btn btn-submit" type="submit" id="submitBtn">
                          <i class="fas fa-save mr-2"></i> Update Procedure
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
      placeholder: 'Choose the Status',
      allowClear: true
    });

    // Form submission handler
    $('#procedureForm').on('submit', function(e) {
      // Disable submit button to prevent double submission
      $('#submitBtn').prop('disabled', true);
      $('#submitBtn').html('<i class="fas fa-spinner fa-spin mr-2"></i> Updating...');
      
      // Re-enable after 5 seconds as a safety measure
      setTimeout(function() {
        $('#submitBtn').prop('disabled', false);
        $('#submitBtn').html('<i class="fas fa-save mr-2"></i> Update Procedure');
      }, 5000);
    });

    // Real-time validation feedback
    $('#procedure_name').on('input', function() {
      if ($(this).val().trim().length > 0) {
        $(this).removeClass('is-invalid').addClass('is-valid');
      } else {
        $(this).removeClass('is-valid').addClass('is-invalid');
      }
    });

    $('#procedure_status').on('change', function() {
      if ($(this).val()) {
        $(this).removeClass('is-invalid').addClass('is-valid');
      } else {
        $(this).removeClass('is-valid').addClass('is-invalid');
      }
    });
  });
</script>

</body>
</html>
