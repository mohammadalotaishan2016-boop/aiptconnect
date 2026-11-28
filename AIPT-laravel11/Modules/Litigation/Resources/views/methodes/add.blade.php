<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Add New Status Type - Litigation</title>

  @include('litigation::layouts.headerscript')
  
  <!-- Custom Modern Styles -->
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%);
      --danger-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    /* Page Header */
    .page-header {
      background: var(--primary-gradient);
      color: white;
      padding: 2rem 0;
      margin-bottom: 2rem;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
    }

    .page-header h1 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }

    .breadcrumb-modern {
      background: rgba(255, 255, 255, 0.2);
      border-radius: 30px;
      padding: 0.5rem 1rem;
      margin-bottom: 0;
    }

    .breadcrumb-modern .breadcrumb-item a {
      color: white;
      text-decoration: none;
      font-weight: 500;
    }

    .breadcrumb-modern .breadcrumb-item.active {
      color: rgba(255, 255, 255, 0.8);
    }

    /* Form Card */
    .form-card {
      background: white;
      border-radius: 20px;
      box-shadow: var(--card-shadow);
      overflow: hidden;
      transition: all 0.3s ease;
      margin-bottom: 2rem;
    }

    .form-card:hover {
      box-shadow: var(--hover-shadow);
      transform: translateY(-5px);
    }

    .form-header {
      background: var(--primary-gradient);
      color: white;
      padding: 2rem;
      text-align: center;
    }

    .form-header h2 {
      font-size: 1.75rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }

    .form-header p {
      margin: 0;
      opacity: 0.9;
      font-size: 1rem;
    }

    .form-body {
      padding: 2.5rem;
    }

    /* Form Group Styling */
    .form-group-modern {
      margin-bottom: 2rem;
    }

    .form-label-modern {
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 0.75rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 1rem;
    }

    .form-label-modern i {
      color: #667eea;
      font-size: 1.1rem;
    }

    .required-asterisk {
      color: #f5576c;
      margin-left: 0.25rem;
    }

    /* Input Fields */
    .form-control-modern {
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      padding: 0.875rem 1.25rem;
      transition: all 0.3s ease;
      font-size: 1rem;
      background: white;
    }

    .form-control-modern:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
      outline: none;
      transform: translateY(-2px);
    }

    .form-control-modern:hover {
      border-color: #cbd5e0;
    }

    /* Color Picker Section */
    .color-picker-wrapper {
      display: flex;
      align-items: center;
      gap: 1.5rem;
      flex-wrap: wrap;
    }

    .color-input-container {
      position: relative;
      flex: 1;
      min-width: 200px;
    }

    .color-input-modern {
      width: 100%;
      height: 60px;
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .color-input-modern:hover {
      border-color: #667eea;
      transform: scale(1.02);
    }

    .color-input-modern:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
      outline: none;
    }

    /* Color Preview Card */
    .color-preview-card {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      box-shadow: var(--card-shadow);
      text-align: center;
      transition: all 0.3s ease;
      flex: 1;
      min-width: 200px;
    }

    .color-preview-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--hover-shadow);
    }

    .color-preview-box {
      width: 120px;
      height: 120px;
      border-radius: 20px;
      margin: 0 auto 1rem;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
      border: 5px solid white;
    }

    .color-preview-box::before {
      content: '';
      position: absolute;
      top: 20%;
      left: 20%;
      width: 40%;
      height: 40%;
      background: rgba(255, 255, 255, 0.4);
      border-radius: 50%;
      filter: blur(15px);
    }

    .color-hex-display {
      font-family: 'Courier New', monospace;
      font-size: 1.25rem;
      font-weight: 700;
      color: #2d3748;
      margin-top: 0.5rem;
    }

    .color-label {
      font-size: 0.875rem;
      color: #6c757d;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-weight: 600;
    }

    /* Preset Colors */
    .preset-colors {
      display: flex;
      gap: 0.75rem;
      flex-wrap: wrap;
      margin-top: 1rem;
    }

    .preset-color-btn {
      width: 50px;
      height: 50px;
      border-radius: 12px;
      border: 3px solid white;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
      cursor: pointer;
      transition: all 0.3s ease;
      position: relative;
    }

    .preset-color-btn:hover {
      transform: scale(1.15);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
    }

    .preset-color-btn.active {
      border-color: #667eea;
      transform: scale(1.2);
      box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.2);
    }

    .preset-color-btn::after {
      content: '✓';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      color: white;
      font-size: 1.5rem;
      font-weight: bold;
      opacity: 0;
      transition: opacity 0.3s ease;
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    }

    .preset-color-btn.active::after {
      opacity: 1;
    }

    /* Action Buttons */
    .btn-modern {
      padding: 0.875rem 2rem;
      border-radius: 12px;
      font-weight: 600;
      border: none;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.75rem;
      position: relative;
      overflow: hidden;
      font-size: 1rem;
      text-decoration: none;
    }

    .btn-modern::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: rgba(255, 255, 255, 0.2);
      transition: left 0.3s ease;
    }

    .btn-modern:hover::before {
      left: 100%;
    }

    .btn-modern:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }

    .btn-modern:active {
      transform: translateY(0);
    }

    .btn-modern:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      transform: none !important;
    }

    .btn-success-modern {
      background: var(--success-gradient);
      color: white;
    }

    .btn-secondary-modern {
      background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
      color: white;
    }

    .form-actions {
      display: flex;
      gap: 1rem;
      justify-content: center;
      margin-top: 2.5rem;
      padding-top: 2rem;
      border-top: 2px solid #f1f5f9;
    }

    /* Alert Styling */
    .alert-modern {
      border: none;
      border-radius: 15px;
      padding: 1.5rem;
      margin-bottom: 2rem;
      box-shadow: var(--card-shadow);
      animation: slideInDown 0.5s ease;
    }

    @keyframes slideInDown {
      from {
        opacity: 0;
        transform: translateY(-20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .alert-danger-modern {
      background: linear-gradient(135deg, #ffd6e8 0%, #ffe0d6 100%);
      color: #721c24;
    }

    .alert-danger-modern strong {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 1.1rem;
      margin-bottom: 0.5rem;
    }

    .alert-danger-modern i {
      font-size: 1.5rem;
    }

    .alert-danger-modern ul {
      margin: 1rem 0 0 0;
      padding-left: 1.5rem;
    }

    .alert-danger-modern li {
      margin-bottom: 0.5rem;
    }

    /* Info Card */
    .info-card {
      background: linear-gradient(135deg, #e0f7fa 0%, #e1f5fe 100%);
      border-radius: 15px;
      padding: 1.5rem;
      margin-bottom: 2rem;
      box-shadow: var(--card-shadow);
    }

    .info-card-title {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      font-weight: 700;
      color: #01579b;
      margin-bottom: 0.75rem;
      font-size: 1.1rem;
    }

    .info-card-title i {
      font-size: 1.5rem;
    }

    .info-card ul {
      margin: 0;
      padding-left: 1.5rem;
      color: #01579b;
    }

    .info-card li {
      margin-bottom: 0.5rem;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .form-body {
        padding: 1.5rem;
      }

      .page-header h1 {
        font-size: 1.5rem;
      }

      .color-picker-wrapper {
        flex-direction: column;
      }

      .form-actions {
        flex-direction: column;
      }

      .btn-modern {
        width: 100%;
        justify-content: center;
      }

      .preset-colors {
        justify-content: center;
      }
    }

    /* Loading State */
    .btn-modern.loading::after {
      content: '';
      position: absolute;
      width: 20px;
      height: 20px;
      border: 3px solid rgba(255, 255, 255, 0.3);
      border-top-color: white;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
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

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Page Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-6">
              <h1>
                <i class="fas fa-plus-circle mr-2"></i>
                Add New Status Type
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">Create a new status type with custom color for case management</p>
            </div>
            <div class="col-md-6 text-right">
              <button class="btn btn-light btn-modern mb-2" onclick="startPageTutorial()" title="Start Page Tutorial">
                <i class="fas fa-graduation-cap"></i>
                Tutorial
              </button>
              <ol class="breadcrumb breadcrumb-modern float-right mb-0">
                <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('litigation.methodes.index') }}">Status Types</a></li>
                <li class="breadcrumb-item active">Add New</li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Error Messages -->
        @if ($errors->any())
          <div class="alert-modern alert-danger-modern">
            <strong>
              <i class="fas fa-exclamation-triangle"></i>
              Whoops! There were some problems with your input
            </strong>
            <ul>
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <div class="row justify-content-center">
          <div class="col-lg-10">

            <!-- Info Card -->
            <div class="info-card">
              <div class="info-card-title">
                <i class="fas fa-info-circle"></i>
                Quick Guide
              </div>
              <ul>
                <li>Status types help categorize and track case progress</li>
                <li>Choose a descriptive name that reflects the case state</li>
                <li>Select a color that makes the status easily identifiable</li>
                <li>You can use preset colors or create your own custom color</li>
              </ul>
            </div>

            <!-- Form Card -->
            <div class="form-card">
              <div class="form-header">
                <h2><i class="fas fa-flag mr-2"></i>Status Details</h2>
                <p>Fill in the information below to create a new status type</p>
              </div>

              <div class="form-body">
                <form id="statusForm" action="{{ route('litigation.methodes.store') }}" method="POST">
                  @csrf

                  <!-- Status Name -->
                  <div class="form-group-modern">
                    <label class="form-label-modern">
                      <i class="fas fa-tag"></i>
                      Status Name
                      <span class="required-asterisk">*</span>
                    </label>
                    <input 
                      type="text" 
                      name="name" 
                      id="statusName"
                      class="form-control form-control-modern" 
                      value="{{ old('name') }}" 
                      placeholder="e.g., Active, Pending, Closed, Under Review..."
                      required
                      maxlength="100"
                    >
                    <small class="text-muted mt-2 d-block">
                      <i class="fas fa-lightbulb mr-1"></i>
                      Choose a clear, descriptive name that represents the case state
                    </small>
                  </div>

                  <!-- Color Picker -->
                  <div class="form-group-modern">
                    <label class="form-label-modern">
                      <i class="fas fa-palette"></i>
                      Status Color
                      <span class="required-asterisk">*</span>
                    </label>

                    <div class="color-picker-wrapper">
                      <!-- Color Input -->
                      <div class="color-input-container">
                        <input 
                          type="color" 
                          name="color" 
                          id="colorInput"
                          class="color-input-modern" 
                          value="{{ old('color', '#667eea') }}"
                          required
                        >
                        <small class="text-muted mt-2 d-block">
                          <i class="fas fa-mouse-pointer mr-1"></i>
                          Click to choose any custom color
                        </small>
                      </div>

                      <!-- Color Preview -->
                      <div class="color-preview-card">
                        <div class="color-label">Preview</div>
                        <div class="color-preview-box" id="colorPreview" style="background-color: {{ old('color', '#667eea') }};"></div>
                        <div class="color-hex-display" id="colorHexDisplay">{{ old('color', '#667eea') }}</div>
                      </div>
                    </div>

                    <!-- Preset Colors -->
                    <div style="margin-top: 1.5rem;">
                      <label class="form-label-modern" style="margin-bottom: 1rem;">
                        <i class="fas fa-swatchbook"></i>
                        Quick Preset Colors
                      </label>
                      <div class="preset-colors">
                        <button type="button" class="preset-color-btn" style="background-color: #28a745;" data-color="#28a745" title="Success Green"></button>
                        <button type="button" class="preset-color-btn" style="background-color: #17a2b8;" data-color="#17a2b8" title="Info Blue"></button>
                        <button type="button" class="preset-color-btn" style="background-color: #ffc107;" data-color="#ffc107" title="Warning Yellow"></button>
                        <button type="button" class="preset-color-btn" style="background-color: #dc3545;" data-color="#dc3545" title="Danger Red"></button>
                        <button type="button" class="preset-color-btn" style="background-color: #6610f2;" data-color="#6610f2" title="Purple"></button>
                        <button type="button" class="preset-color-btn" style="background-color: #e83e8c;" data-color="#e83e8c" title="Pink"></button>
                        <button type="button" class="preset-color-btn" style="background-color: #fd7e14;" data-color="#fd7e14" title="Orange"></button>
                        <button type="button" class="preset-color-btn" style="background-color: #20c997;" data-color="#20c997" title="Teal"></button>
                        <button type="button" class="preset-color-btn" style="background-color: #007bff;" data-color="#007bff" title="Primary Blue"></button>
                        <button type="button" class="preset-color-btn" style="background-color: #6c757d;" data-color="#6c757d" title="Gray"></button>
                      </div>
                      <small class="text-muted mt-2 d-block">
                        <i class="fas fa-hand-pointer mr-1"></i>
                        Click any preset color for quick selection
                      </small>
                    </div>
                  </div>

                  <!-- Form Actions -->
                  <div class="form-actions">
                    <button type="submit" class="btn-modern btn-success-modern" id="submitBtn">
                      <i class="fas fa-check-circle"></i>
                      Create Status
                    </button>
                    <a href="{{ route('litigation.methodes.index') }}" class="btn-modern btn-secondary-modern">
                      <i class="fas fa-times-circle"></i>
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
  </div>

  @include('litigation::layouts.footer')
  
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('litigation::layouts.footerscript')

<script>
$(document).ready(function() {
  // Color Preview Update
  function updateColorPreview(color) {
    $('#colorPreview').css('background-color', color);
    $('#colorHexDisplay').text(color.toUpperCase());
    
    // Update active preset button
    $('.preset-color-btn').removeClass('active');
    $(`.preset-color-btn[data-color="${color}"]`).addClass('active');
  }

  // Color input change
  $('#colorInput').on('input change', function() {
    updateColorPreview($(this).val());
  });

  // Preset color buttons
  $('.preset-color-btn').on('click', function() {
    const color = $(this).data('color');
    $('#colorInput').val(color);
    updateColorPreview(color);
    
    // Add ripple effect
    $(this).addClass('active');
  });

  // Form submission
  $('#statusForm').on('submit', function() {
    const $submitBtn = $('#submitBtn');
    $submitBtn.prop('disabled', true);
    $submitBtn.addClass('loading');
    $submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Creating...');
  });

  // Character counter for status name
  $('#statusName').on('input', function() {
    const length = $(this).val().length;
    const max = $(this).attr('maxlength');
    
    if (length > max * 0.8) {
      $(this).css('border-color', '#ffc107');
    } else {
      $(this).css('border-color', '#e2e8f0');
    }
  });

  // Initialize color preview
  updateColorPreview($('#colorInput').val());

  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert-modern').fadeOut('slow');
  }, 8000);
});

// Tutorial functionality
function startPageTutorial() {
  const steps = [
    {
      selector: '.info-card',
      title: 'Quick Guide',
      description: 'Read this helpful guide before creating your status type. It provides important tips and best practices.'
    },
    {
      selector: '#statusName',
      title: 'Status Name',
      description: 'Enter a clear, descriptive name for your status type. This will be displayed throughout the system when managing cases.'
    },
    {
      selector: '.color-input-container',
      title: 'Custom Color Picker',
      description: 'Click here to open the color picker and choose any color you want. The preview will update in real-time.'
    },
    {
      selector: '.color-preview-card',
      title: 'Color Preview',
      description: 'See a live preview of your selected color. The hex code is displayed below the preview box.'
    },
    {
      selector: '.preset-colors',
      title: 'Preset Colors',
      description: 'Click any of these preset colors for quick selection. These are carefully chosen colors that work well in the UI.'
    },
    {
      selector: '.form-actions',
      title: 'Submit Form',
      description: 'When you\'re ready, click "Create Status" to save your new status type, or "Cancel" to go back without saving.'
    }
  ];
  
  if (typeof startTutorial === 'function') {
    startTutorial(steps);
  } else {
    alert('Tutorial system not available. Please check if the tutorial overlay is included.');
  }
}
</script>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

</body>
</html>
