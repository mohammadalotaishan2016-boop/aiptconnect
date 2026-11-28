<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Procedure - Litigation Module</title>

  @include('litigation::layouts.headerscript')
  
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --secondary-gradient: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
      --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .edit-hero {
      background: var(--primary-gradient);
      color: white;
      padding: 3rem 2rem;
      border-radius: 15px;
      margin-bottom: 2rem;
      box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
      position: relative;
      overflow: hidden;
    }

    .edit-hero::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -10%;
      width: 300px;
      height: 300px;
      background: rgba(255, 255, 255, 0.15);
      border-radius: 50%;
      animation: float 6s ease-in-out infinite;
    }

    .edit-hero::after {
      content: '';
      position: absolute;
      bottom: -30%;
      left: -5%;
      width: 200px;
      height: 200px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
      animation: float 8s ease-in-out infinite reverse;
    }

    @keyframes float {
      0%, 100% { transform: translateY(0) rotate(0deg); }
      50% { transform: translateY(-20px) rotate(10deg); }
    }

    .edit-hero h2 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
      position: relative;
      z-index: 1;
    }

    .edit-hero p {
      font-size: 1.1rem;
      opacity: 0.95;
      margin-bottom: 0;
      position: relative;
      z-index: 1;
    }

    .form-card {
      background: white;
      border-radius: 15px;
      box-shadow: 0 5px 25px rgba(0,0,0,0.08);
      overflow: hidden;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .form-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 40px rgba(0,0,0,0.12);
    }

    .form-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 1.5rem;
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .form-header-icon {
      width: 50px;
      height: 50px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
    }

    .form-header-text h3 {
      margin: 0;
      font-size: 1.5rem;
      font-weight: 700;
    }

    .form-header-text p {
      margin: 0;
      opacity: 0.9;
      font-size: 0.9rem;
    }

    .form-body {
      padding: 2.5rem;
    }

    .form-section {
      margin-bottom: 2rem;
    }

    .form-section-title {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      margin-bottom: 1.5rem;
      padding-bottom: 0.75rem;
      border-bottom: 2px solid #f0f0f0;
    }

    .form-section-title i {
      font-size: 1.3rem;
      color: #667eea;
    }

    .form-section-title h4 {
      margin: 0;
      font-size: 1.2rem;
      font-weight: 600;
      color: #333;
    }

    .modern-input-group {
      position: relative;
      margin-bottom: 1.5rem;
    }

    .modern-input-group label {
      display: block;
      font-weight: 600;
      color: #555;
      margin-bottom: 0.5rem;
      font-size: 0.95rem;
    }

    .modern-input-group label i {
      color: #667eea;
      margin-right: 0.5rem;
    }

    .modern-input-group input[type="text"],
    .modern-input-group textarea {
      width: 100%;
      padding: 0.85rem 1.2rem;
      border: 2px solid #e0e0e0;
      border-radius: 10px;
      font-size: 1rem;
      transition: all 0.3s ease;
      background: #fafafa;
    }

    .modern-input-group input:focus,
    .modern-input-group textarea:focus {
      border-color: #667eea;
      background: white;
      box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
      outline: none;
    }

    .modern-input-group .input-icon {
      position: absolute;
      right: 15px;
      top: 43px;
      color: #999;
      pointer-events: none;
    }

    .modern-input-group textarea {
      resize: vertical;
      min-height: 100px;
    }

    .info-badge {
      display: inline-block;
      background: linear-gradient(135deg, #e0f7fa 0%, #b2ebf2 100%);
      color: #00796b;
      padding: 0.5rem 1rem;
      border-radius: 8px;
      font-size: 0.9rem;
      margin-bottom: 1.5rem;
      border-left: 4px solid #00796b;
    }

    .info-badge i {
      margin-right: 0.5rem;
    }

    .helper-text {
      font-size: 0.85rem;
      color: #666;
      margin-top: 0.5rem;
      display: flex;
      align-items: start;
      gap: 0.5rem;
    }

    .helper-text i {
      color: #667eea;
      margin-top: 0.2rem;
    }

    .form-actions {
      display: flex;
      gap: 1rem;
      justify-content: center;
      padding-top: 2rem;
      border-top: 2px solid #f0f0f0;
      margin-top: 2rem;
    }

    .btn-modern {
      padding: 0.85rem 2.5rem;
      border-radius: 10px;
      font-weight: 600;
      font-size: 1rem;
      transition: all 0.3s ease;
      border: none;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .btn-modern:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
    }

    .btn-modern:active {
      transform: translateY(0);
    }

    .btn-modern:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      transform: none;
    }

    .btn-save {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }

    .btn-save:hover {
      background: linear-gradient(135deg, #5568d3 0%, #653a8b 100%);
    }

    .btn-cancel {
      background: linear-gradient(135deg, #78909c 0%, #546e7a 100%);
      color: white;
    }

    .btn-cancel:hover {
      background: linear-gradient(135deg, #607d8b 0%, #455a64 100%);
    }

    .alert-modern {
      border-radius: 10px;
      padding: 1.2rem 1.5rem;
      margin-bottom: 1.5rem;
      border: none;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
      animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
      from {
        opacity: 0;
        transform: translateY(-20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .alert-danger {
      background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
      color: white;
    }

    .alert-danger strong {
      font-weight: 700;
    }

    .alert-danger ul {
      margin: 0.5rem 0 0 0;
      padding-left: 1.5rem;
    }

    .breadcrumb-modern {
      background: white;
      padding: 1rem 1.5rem;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
      margin-bottom: 1.5rem;
    }

    .breadcrumb-modern .breadcrumb {
      margin: 0;
      background: transparent;
    }

    .breadcrumb-modern .breadcrumb-item a {
      color: #667eea;
      text-decoration: none;
      font-weight: 500;
    }

    .breadcrumb-modern .breadcrumb-item a:hover {
      color: #764ba2;
    }

    .breadcrumb-modern .breadcrumb-item.active {
      color: #666;
    }

    .loading-spinner {
      display: none;
      margin-left: 0.5rem;
    }

    .btn-save:disabled .loading-spinner {
      display: inline-block;
    }

    .character-count {
      font-size: 0.85rem;
      color: #999;
      text-align: right;
      margin-top: 0.25rem;
    }

    .example-box {
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      padding: 1rem;
      border-radius: 10px;
      margin-top: 1rem;
      border-left: 4px solid #667eea;
    }

    .example-box-title {
      font-weight: 600;
      color: #333;
      margin-bottom: 0.5rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .example-box-title i {
      color: #667eea;
    }

    .example-items {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
      margin-top: 0.5rem;
    }

    .example-item {
      background: white;
      padding: 0.4rem 0.8rem;
      border-radius: 6px;
      font-size: 0.85rem;
      color: #555;
      box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }

    @media (max-width: 768px) {
      .edit-hero {
        padding: 2rem 1.5rem;
      }

      .edit-hero h2 {
        font-size: 1.5rem;
      }

      .form-body {
        padding: 1.5rem;
      }

      .form-actions {
        flex-direction: column;
      }

      .btn-modern {
        width: 100%;
        justify-content: center;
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
            <h1 class="m-0"><i class="fas fa-edit mr-2"></i>Edit Procedure</h1>
          </div>
          <div class="col-sm-6">
            <div class="d-flex justify-content-end align-items-center">
              <button class="btn btn-info btn-sm mr-2" onclick="startPageTutorial()" title="Start Page Tutorial">
                <i class="fas fa-graduation-cap mr-1"></i>Page Tutorial
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Breadcrumb -->
        <div class="breadcrumb-modern">
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('litigation') }}"><i class="fas fa-home mr-1"></i>Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('litigation.procedures.index') }}">Procedures</a></li>
            <li class="breadcrumb-item active">Edit Procedure</li>
          </ol>
        </div>

        <!-- Hero Section -->
        <div class="edit-hero">
          <div class="row align-items-center">
            <div class="col-md-8">
              <h2><i class="fas fa-tasks mr-3"></i>Edit Procedure</h2>
              <p>Update the details for <strong>{{ $procedures[0]->procedure_name }}</strong></p>
            </div>
            <div class="col-md-4 text-md-right">
              <a href="{{ route('litigation.procedures.index') }}" class="btn btn-light">
                <i class="fas fa-arrow-left mr-2"></i>Back to List
              </a>
            </div>
          </div>
        </div>

        <!-- Error Messages -->
        @if ($errors->any())
          <div class="alert alert-danger alert-modern alert-dismissible fade show">
            <div class="d-flex align-items-start">
              <i class="fas fa-exclamation-triangle mr-3" style="font-size: 1.5rem;"></i>
              <div>
                <strong>Validation Errors!</strong> Please correct the following issues:
                <ul class="mb-0 mt-2">
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true" style="color: white;">&times;</span>
            </button>
          </div>
        @endif

        <!-- Form Card -->
        <div class="row justify-content-center">
          <div class="col-lg-8 col-md-10">
            <div class="form-card">
              
              <!-- Form Header -->
              <div class="form-header">
                <div class="form-header-icon">
                  <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="form-header-text">
                  <h3>Procedure Details</h3>
                  <p>Modify procedure name and description</p>
                </div>
              </div>

              <!-- Form Body -->
              <div class="form-body">
                <form id="editForm" action="{{ route('litigation.procedures.update', $procedures[0]->id) }}" method="POST">
                  @csrf
                  @method('PUT')

                  <!-- Info Badge -->
                  <div class="info-badge">
                    <i class="fas fa-info-circle"></i>
                    <strong>Note:</strong> Procedure ID: <code>{{ $procedures[0]->id }}</code>
                    @if(isset($procedures[0]->created_at))
                      | Created: {{ \Carbon\Carbon::parse($procedures[0]->created_at)->format('M d, Y') }}
                    @endif
                  </div>

                  <!-- Basic Information Section -->
                  <div class="form-section">
                    <div class="form-section-title">
                      <i class="fas fa-pen"></i>
                      <h4>Procedure Information</h4>
                    </div>

                    <div class="modern-input-group">
                      <label for="name">
                        <i class="fas fa-clipboard-check"></i>
                        Procedure Name <span style="color: #ff6b6b;">*</span>
                      </label>
                      <input 
                        type="text" 
                        id="name"
                        name="name" 
                        class="form-control" 
                        value="{{ old('name', $procedures[0]->procedure_name) }}" 
                        placeholder="Enter procedure name (e.g., Filing, Response, Hearing)"
                        required
                        maxlength="255"
                        oninput="updateCharCount('name', 255)"
                      >
                      <i class="fas fa-signature input-icon"></i>
                      <div class="character-count">
                        <span id="name-count">{{ strlen($procedures[0]->procedure_name) }}</span>/255 characters
                      </div>
                      <div class="helper-text">
                        <i class="fas fa-lightbulb"></i>
                        <span>Enter a clear, descriptive name that identifies this litigation procedure step.</span>
                      </div>
                    </div>

                    <!-- Examples Box -->
                    <div class="example-box">
                      <div class="example-box-title">
                        <i class="fas fa-star"></i>
                        Common Procedure Examples:
                      </div>
                      <div class="example-items">
                        <span class="example-item">📝 Initial Filing</span>
                        <span class="example-item">📋 Document Submission</span>
                        <span class="example-item">⚖️ Court Hearing</span>
                        <span class="example-item">📄 Response Preparation</span>
                        <span class="example-item">🔍 Evidence Review</span>
                        <span class="example-item">📊 Status Update</span>
                        <span class="example-item">✅ Final Decision</span>
                        <span class="example-item">📮 Official Notification</span>
                      </div>
                    </div>
                  </div>

                  <!-- Form Actions -->
                  <div class="form-actions">
                    <button type="submit" class="btn btn-modern btn-save" id="submitBtn">
                      <i class="fas fa-save"></i>
                      Update Procedure
                      <div class="spinner-border spinner-border-sm loading-spinner" role="status">
                        <span class="sr-only">Updating...</span>
                      </div>
                    </button>
                    <a href="{{ route('litigation.procedures.index') }}" class="btn btn-modern btn-cancel">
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
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('litigation::layouts.footerscript')

<script>
$(function () {
  // Character counter
  window.updateCharCount = function(fieldId, maxLength) {
    const field = document.getElementById(fieldId);
    const counter = document.getElementById(fieldId + '-count');
    if (field && counter) {
      const currentLength = field.value.length;
      counter.textContent = currentLength;
      
      if (currentLength > maxLength * 0.9) {
        counter.style.color = '#ff6b6b';
      } else if (currentLength > maxLength * 0.7) {
        counter.style.color = '#ffa726';
      } else {
        counter.style.color = '#999';
      }
    }
  };

  // Real-time validation
  $('input[name="name"]').on('input', function() {
    const value = $(this).val().trim();
    if (value.length < 2) {
      $(this).css('border-color', '#ff6b6b');
    } else {
      $(this).css('border-color', '#4caf50');
    }
  });

  // Form submission handler
  $('#editForm').on('submit', function(e) {
    const submitBtn = $('#submitBtn');
    submitBtn.prop('disabled', true);
    submitBtn.find('i.fa-save').removeClass('fa-save').addClass('fa-spinner fa-spin');
  });

  // Confirm navigation if form has changes
  let formChanged = false;
  $('#editForm input').on('change input', function() {
    formChanged = true;
  });

  $('a[href], .btn-cancel').on('click', function(e) {
    if (formChanged && !$(this).hasClass('no-confirm')) {
      if (!confirm('You have unsaved changes. Are you sure you want to leave?')) {
        e.preventDefault();
        return false;
      }
    }
  });

  // Mark form as submitted to avoid navigation warning
  $('#editForm').on('submit', function() {
    formChanged = false;
  });

  // Example items interaction
  $('.example-item').on('click', function() {
    const text = $(this).text().replace(/[^\w\s]/gi, '').trim();
    $('#name').val(text).trigger('input').focus();
    
    // Visual feedback
    $(this).css('transform', 'scale(0.95)');
    setTimeout(() => {
      $(this).css('transform', 'scale(1)');
    }, 150);
  });
});
</script>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

<script>
// Page-specific tutorial steps
function startPageTutorial() {
    const steps = [
        {
            selector: '.form-header',
            title: 'Procedure Form',
            description: 'This form allows you to edit the procedure name. Procedures represent steps or actions in the litigation process.'
        },
        {
            selector: '.modern-input-group',
            title: 'Procedure Name',
            description: 'Enter or update the procedure name. This should clearly describe the litigation step or action.'
        },
        {
            selector: '.example-box',
            title: 'Quick Examples',
            description: 'Click any example to quickly fill in the procedure name field with common procedure types.'
        },
        {
            selector: '.form-actions',
            title: 'Save or Cancel',
            description: 'Click "Update Procedure" to save your changes, or "Cancel" to return to the procedures list without saving.'
        }
    ];
    
    startTutorial(steps);
}
</script>

</body>
</html>
