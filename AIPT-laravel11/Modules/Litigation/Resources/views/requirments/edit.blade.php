<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Requirement - Litigation Management</title>

  @include('litigation::layouts.headerscript')

  <link rel="stylesheet" href="{{ asset('plugins/summernote/summernote-bs4.min.css') }}">
  
  <style>
    .requirement-card {
      border-radius: 15px;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
      border: none;
      overflow: hidden;
      margin-bottom: 30px;
      transition: all 0.3s ease;
    }

    .requirement-card:hover {
      box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
      transform: translateY(-2px);
    }

    .card-header-custom {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 25px 30px;
      border-bottom: none;
    }

    .card-header-custom h3 {
      margin: 0;
      font-size: 1.75rem;
      font-weight: 700;
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .card-header-custom .subtitle {
      margin: 8px 0 0 0;
      font-size: 0.95rem;
      opacity: 0.95;
      font-weight: 400;
    }

    .header-icon {
      background: rgba(255, 255, 255, 0.2);
      padding: 12px;
      border-radius: 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .form-section {
      background: #f8f9fc;
      padding: 25px;
      border-radius: 12px;
      margin-bottom: 25px;
      border-left: 4px solid #667eea;
    }

    .form-section-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: #2d3748;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .form-section-title i {
      color: #667eea;
      font-size: 1.2rem;
    }

    .custom-textarea-label {
      font-weight: 600;
      color: #2d3748;
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 1rem;
    }

    .custom-textarea-label i {
      color: #667eea;
    }

    .summernote-wrapper {
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .form-group label {
      font-weight: 600;
      color: #2d3748;
      margin-bottom: 8px;
      font-size: 0.95rem;
    }

    .form-control, .select2-container--default .select2-selection--single {
      border-radius: 8px;
      border: 2px solid #e2e8f0;
      padding: 12px 15px;
      font-size: 0.95rem;
      transition: all 0.3s ease;
    }

    .form-control:focus, .select2-container--default .select2-selection--single:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .select2-container--default .select2-selection--single {
      height: 48px;
      padding: 8px 15px;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 30px;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 46px;
    }

    .btn-submit-group {
      display: flex;
      gap: 15px;
      justify-content: center;
      padding: 30px 0 20px;
    }

    .btn-custom-primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      color: white;
      padding: 14px 40px;
      border-radius: 10px;
      font-weight: 600;
      font-size: 1rem;
      display: inline-flex;
      align-items: center;
      gap: 10px;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }

    .btn-custom-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
      color: white;
    }

    .btn-custom-primary:active {
      transform: translateY(0);
    }

    .btn-custom-secondary {
      background: white;
      border: 2px solid #e2e8f0;
      color: #4a5568;
      padding: 14px 30px;
      border-radius: 10px;
      font-weight: 600;
      font-size: 1rem;
      display: inline-flex;
      align-items: center;
      gap: 10px;
      transition: all 0.3s ease;
    }

    .btn-custom-secondary:hover {
      background: #f7fafc;
      border-color: #cbd5e0;
      color: #2d3748;
    }

    .alert-danger {
      border-radius: 10px;
      border: none;
      background: #fee;
      color: #c53030;
      padding: 20px;
      border-left: 4px solid #fc8181;
    }

    .alert-danger strong {
      font-weight: 700;
    }

    .select-icon {
      position: relative;
    }

    .select-icon::before {
      content: '\f0b0';
      font-family: 'Font Awesome 5 Free';
      font-weight: 900;
      position: absolute;
      left: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #667eea;
      z-index: 1;
    }

    .breadcrumb {
      background: transparent;
      padding: 0;
      margin: 0;
    }

    .breadcrumb-item + .breadcrumb-item::before {
      content: '›';
      color: #cbd5e0;
    }

    .breadcrumb-item a {
      color: #667eea;
      text-decoration: none;
      transition: color 0.3s ease;
    }

    .breadcrumb-item a:hover {
      color: #764ba2;
    }

    .content-header {
      background: white;
      padding: 25px 0;
      margin-bottom: 30px;
      border-bottom: 1px solid #e2e8f0;
    }

    .page-title {
      font-size: 1.75rem;
      font-weight: 700;
      color: #2d3748;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .page-title i {
      color: #667eea;
    }

    @media (max-width: 768px) {
      .card-header-custom {
        padding: 20px;
      }

      .card-header-custom h3 {
        font-size: 1.5rem;
      }

      .form-section {
        padding: 20px;
      }

      .btn-submit-group {
        flex-direction: column;
      }

      .btn-custom-primary, .btn-custom-secondary {
        width: 100%;
        justify-content: center;
      }
    }

    /* Tutorial Button Styling */
    .btn-tutorial {
      background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
      border: none;
      color: white;
      padding: 10px 20px;
      border-radius: 8px;
      font-weight: 600;
      transition: all 0.3s ease;
      box-shadow: 0 2px 8px rgba(23, 162, 184, 0.3);
    }

    .btn-tutorial:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(23, 162, 184, 0.4);
      color: white;
    }

    /* Loading State */
    .btn-custom-primary:disabled {
      opacity: 0.7;
      cursor: not-allowed;
    }

    .btn-custom-primary:disabled::after {
      content: '';
      position: absolute;
      width: 16px;
      height: 16px;
      top: 50%;
      left: 50%;
      margin-left: -8px;
      margin-top: -8px;
      border: 2px solid rgba(255, 255, 255, 0.3);
      border-top-color: white;
      border-radius: 50%;
      animation: spin 0.6s linear infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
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
  @include('litigation::layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="page-title">
              <i class="fas fa-edit"></i>
              Edit Requirement
            </h1>
          </div>
          <div class="col-sm-6">
            <div class="d-flex justify-content-end align-items-center">
              <!-- Tutorial Button -->
              <button class="btn btn-tutorial btn-sm" onclick="startPageTutorial()" title="Start Page Tutorial">
                <i class="fas fa-graduation-cap mr-1"></i>Page Tutorial
              </button>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-sm-12">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="{{ route('litigation') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('litigation.requirments.index') }}">Requirements</a></li>
              <li class="breadcrumb-item active">Edit Requirement</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Error Messages -->
        @if ($errors->any())
          <div class="alert alert-danger">
            <strong><i class="fas fa-exclamation-triangle mr-2"></i>Whoops!</strong> There were some problems with your input.<br><br>
            <ul class="mb-0">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <!-- Main Form Card -->
        <div class="row justify-content-center">
          <div class="col-lg-10 col-md-12">
            <div class="card requirement-card">
              <!-- Card Header -->
              <div class="card-header-custom">
                <div class="header-icon">
                  <i class="fas fa-clipboard-list fa-2x"></i>
                </div>
                <h3>
                  Edit Requirement Details
                </h3>
                <p class="subtitle">Update requirement information, procedure, and country association</p>
              </div>

              <!-- Card Body -->
              <div class="card-body p-4">
                <form class="form-group" action="{{ route('litigation.requirments.update', $requirments->id) }}" method="POST" enctype="multipart/form-data" onsubmit="onSubmit()">
                  @csrf
                  @method('PUT')

                  <!-- Requirement Text Section -->
                  <div class="form-section">
                    <div class="form-section-title">
                      <i class="fas fa-file-alt"></i>
                      Requirement Description
                    </div>
                    
                    <div class="form-group">
                      <label class="custom-textarea-label">
                        <i class="fas fa-align-left"></i>
                        Requirement Details
                      </label>
                      <div class="summernote-wrapper">
                        <textarea id="summernote" name="Requirements">{{ \App\Support\HtmlSanitizer::clean($requirments->Requirements) }}</textarea>
                      </div>
                    </div>
                  </div>

                  <!-- Procedure and Country Section -->
                  <div class="form-section">
                    <div class="form-section-title">
                      <i class="fas fa-cog"></i>
                      Procedure & Country Assignment
                    </div>

                    <div class="row">
                      <!-- Procedure Selection -->
                      <div class="col-md-6">
                        <div class="form-group">
                          <label>
                            <i class="fas fa-tasks mr-2"></i>Procedure
                          </label>
                          <select class="form-control select2" style="width: 100%;" name="procedure_id" required>
                            <option value="">Choose the procedure</option>
                            @foreach ($procedures as $procedure)
                              <option value="{{ $procedure->id }}" {{ $procedure->id == $requirments->procedure_id ? 'selected' : '' }}>
                                {{ $procedure->procedure_name }}
                              </option>
                            @endforeach
                          </select>
                        </div>
                      </div>

                      <!-- Country Selection -->
                      <div class="col-md-6">
                        <div class="form-group">
                          <label>
                            <i class="fas fa-globe-americas mr-2"></i>Country
                          </label>
                          <select class="form-control select2" style="width: 100%;" name="country_id" required>
                            <option value="">Choose the country</option>
                            @foreach ($countries as $country)
                              <option value="{{ $country->id }}" {{ $country->id == $requirments->country_id ? 'selected' : '' }}>
                                {{ $country->name }}
                              </option>
                            @endforeach
                          </select>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Form Actions -->
                  <div class="btn-submit-group">
                    <button class="btn btn-custom-primary btn_submit" type="submit">
                      <i class="fas fa-save"></i>
                      Update Requirement
                    </button>
                    <a href="{{ route('litigation.requirments.index') }}" class="btn btn-custom-secondary">
                      <i class="fas fa-times"></i>
                      Cancel
                    </a>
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

  @include('litigation::layouts.footer')
  
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('litigation::layouts.footerscript')

<!-- Summernote -->
<script src="{{ asset('plugins/summernote/summernote-bs4.min.js') }}"></script>

<script>
  $(function () {
    // Initialize Select2 Elements
    $('.select2').select2({
      theme: 'bootstrap4',
      width: '100%'
    });

    // Initialize Summernote
    $('#summernote').summernote({
      height: 350,
      placeholder: 'Enter the requirement details here...',
      toolbar: [
        ['style', ['style']],
        ['font', ['bold', 'underline', 'italic', 'clear']],
        ['fontname', ['fontname']],
        ['fontsize', ['fontsize']],
        ['color', ['color']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['table', ['table']],
        ['insert', ['link', 'picture']],
        ['view', ['fullscreen', 'codeview', 'help']]
      ]
    });
  });

  // Form submission handler
  function onSubmit() {
    $('.btn_submit').attr('disabled', true);
    $('.btn_submit').html('<i class="fas fa-spinner fa-spin mr-2"></i>Updating...');
  }
</script>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

<script>
// Page-specific tutorial steps
function startPageTutorial() {
    const steps = [
        {
            selector: '.summernote-wrapper',
            title: 'Requirement Description',
            description: 'Use this rich text editor to describe the requirement in detail. You can format text, add lists, tables, and more.'
        },
        {
            selector: '.select2',
            title: 'Procedure & Country Selection',
            description: 'Select the relevant procedure and country for this requirement. These dropdowns have search functionality for easier selection.'
        },
        {
            selector: '.btn-custom-primary',
            title: 'Update Button',
            description: 'Click this button to save your changes. The form will be validated before submission.'
        }
    ];
    
    startTutorial(steps);
}
</script>
</body>
</html>
