<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Status Type - Litigation Module</title>

  @include('litigation::layouts.headerscript')
  
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --secondary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    .edit-hero {
      background: var(--primary-gradient);
      color: white;
      padding: 3rem 2rem;
      border-radius: 15px;
      margin-bottom: 2rem;
      box-shadow: 0 10px 30px rgba(240, 147, 251, 0.3);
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
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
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
      color: #f093fb;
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
      color: #f093fb;
      margin-right: 0.5rem;
    }

    .modern-input-group input[type="text"] {
      width: 100%;
      padding: 0.85rem 1.2rem;
      border: 2px solid #e0e0e0;
      border-radius: 10px;
      font-size: 1rem;
      transition: all 0.3s ease;
      background: #fafafa;
    }

    .modern-input-group input:focus {
      border-color: #f093fb;
      background: white;
      box-shadow: 0 0 0 4px rgba(240, 147, 251, 0.1);
      outline: none;
    }

    .modern-input-group .input-icon {
      position: absolute;
      right: 15px;
      top: 43px;
      color: #999;
      pointer-events: none;
    }

    .color-picker-wrapper {
      display: flex;
      gap: 1.5rem;
      align-items: start;
    }

    .color-input-container {
      flex: 1;
    }

    .color-input-group {
      display: flex;
      gap: 1rem;
      align-items: center;
    }

    .color-picker-input {
      width: 80px;
      height: 50px;
      border: 2px solid #e0e0e0;
      border-radius: 10px;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .color-picker-input:hover {
      border-color: #f093fb;
      box-shadow: 0 0 0 4px rgba(240, 147, 251, 0.1);
    }

    .color-text-input {
      flex: 1;
      padding: 0.85rem 1.2rem;
      border: 2px solid #e0e0e0;
      border-radius: 10px;
      font-size: 1rem;
      font-family: 'Courier New', monospace;
      text-transform: uppercase;
      transition: all 0.3s ease;
      background: #fafafa;
    }

    .color-text-input:focus {
      border-color: #f093fb;
      background: white;
      box-shadow: 0 0 0 4px rgba(240, 147, 251, 0.1);
      outline: none;
    }

    .color-preview-panel {
      flex: 0 0 200px;
      background: white;
      border: 2px solid #e0e0e0;
      border-radius: 10px;
      padding: 1rem;
      text-align: center;
    }

    .color-preview-box {
      width: 100%;
      height: 100px;
      border-radius: 8px;
      margin-bottom: 0.75rem;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      transition: transform 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 700;
      font-size: 1.2rem;
      text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }

    .color-preview-box:hover {
      transform: scale(1.05);
    }

    .color-preview-label {
      font-size: 0.85rem;
      color: #666;
      font-weight: 600;
      margin-bottom: 0.25rem;
    }

    .color-preview-value {
      font-family: 'Courier New', monospace;
      font-size: 0.9rem;
      color: #333;
      font-weight: 700;
      padding: 0.25rem 0.5rem;
      background: #f5f5f5;
      border-radius: 5px;
    }

    .preset-colors {
      margin-top: 1rem;
    }

    .preset-colors-label {
      font-size: 0.85rem;
      color: #666;
      margin-bottom: 0.5rem;
      font-weight: 600;
    }

    .preset-colors-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(40px, 1fr));
      gap: 0.5rem;
    }

    .preset-color {
      width: 40px;
      height: 40px;
      border-radius: 8px;
      cursor: pointer;
      border: 2px solid transparent;
      transition: all 0.2s ease;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .preset-color:hover {
      transform: scale(1.15);
      border-color: #f093fb;
      box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }

    .preset-color.active {
      border-color: #f5576c;
      box-shadow: 0 0 0 3px rgba(245, 87, 108, 0.3);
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

    .current-color-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      background: #f5f5f5;
      padding: 0.5rem 1rem;
      border-radius: 8px;
      font-size: 0.9rem;
      margin-left: 1rem;
    }

    .current-color-dot {
      width: 24px;
      height: 24px;
      border-radius: 50%;
      border: 2px solid white;
      box-shadow: 0 2px 5px rgba(0,0,0,0.2);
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
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      color: white;
    }

    .btn-save:hover {
      background: linear-gradient(135deg, #e082ea 0%, #e4465b 100%);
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
      color: #f093fb;
      text-decoration: none;
      font-weight: 500;
    }

    .breadcrumb-modern .breadcrumb-item a:hover {
      color: #f5576c;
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

      .color-picker-wrapper {
        flex-direction: column;
      }

      .color-preview-panel {
        flex: 1 1 auto;
        width: 100%;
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
            <h1 class="m-0"><i class="fas fa-edit mr-2"></i>Edit Status Type</h1>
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
            <li class="breadcrumb-item"><a href="{{ route('litigation.methodes.index') }}">Status Types</a></li>
            <li class="breadcrumb-item active">Edit Status Type</li>
          </ol>
        </div>

        <!-- Hero Section -->
        <div class="edit-hero">
          <div class="row align-items-center">
            <div class="col-md-8">
              <h2><i class="fas fa-palette mr-3"></i>Edit Status Type</h2>
              <p>
                Update the name and color for <strong>{{ $methode[0]->_methode_name }}</strong>
                <span class="current-color-badge">
                  <span>Current:</span>
                  <span class="current-color-dot" style="background: {{ $methode[0]->color }}"></span>
                  <code>{{ $methode[0]->color }}</code>
                </span>
              </p>
            </div>
            <div class="col-md-4 text-md-right">
              <a href="{{ route('litigation.methodes.index') }}" class="btn btn-light">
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
          <div class="col-lg-10 col-md-12">
            <div class="form-card">
              
              <!-- Form Header -->
              <div class="form-header">
                <div class="form-header-icon">
                  <i class="fas fa-tags"></i>
                </div>
                <div class="form-header-text">
                  <h3>Status Type Configuration</h3>
                  <p>Customize the status name and visual appearance</p>
                </div>
              </div>

              <!-- Form Body -->
              <div class="form-body">
                <form id="editForm" action="{{ route('litigation.methodes.update', $methode[0]->id) }}" method="POST">
                  @csrf
                  @method('PUT')

                  <!-- Info Badge -->
                  <div class="info-badge">
                    <i class="fas fa-info-circle"></i>
                    <strong>Note:</strong> Status ID: <code>{{ $methode[0]->id }}</code>
                    @if(isset($methode[0]->created_at))
                      | Created: {{ \Carbon\Carbon::parse($methode[0]->created_at)->format('M d, Y') }}
                    @endif
                  </div>

                  <!-- Basic Information Section -->
                  <div class="form-section">
                    <div class="form-section-title">
                      <i class="fas fa-tag"></i>
                      <h4>Status Name</h4>
                    </div>

                    <div class="modern-input-group">
                      <label for="name">
                        <i class="fas fa-text-width"></i>
                        Status Type Name <span style="color: #ff6b6b;">*</span>
                      </label>
                      <input 
                        type="text" 
                        id="name"
                        name="name" 
                        class="form-control" 
                        value="{{ old('name', $methode[0]->_methode_name) }}" 
                        placeholder="Enter status type name (e.g., Pending, Approved, Rejected)"
                        required
                        maxlength="255"
                        oninput="updateCharCount('name', 255)"
                      >
                      <i class="fas fa-signature input-icon"></i>
                      <div class="character-count">
                        <span id="name-count">{{ strlen($methode[0]->_methode_name) }}</span>/255 characters
                      </div>
                    </div>
                  </div>

                  <!-- Color Selection Section -->
                  <div class="form-section">
                    <div class="form-section-title">
                      <i class="fas fa-palette"></i>
                      <h4>Color Theme</h4>
                    </div>

                    <div class="color-picker-wrapper">
                      <div class="color-input-container">
                        <div class="modern-input-group">
                          <label for="color">
                            <i class="fas fa-fill-drip"></i>
                            Select Status Color <span style="color: #ff6b6b;">*</span>
                          </label>
                          <div class="color-input-group">
                            <input 
                              type="color" 
                              id="color"
                              name="color" 
                              class="color-picker-input" 
                              value="{{ old('color', $methode[0]->color) }}"
                              required
                            >
                            <input 
                              type="text" 
                              id="colorText"
                              class="color-text-input" 
                              value="{{ old('color', $methode[0]->color) }}"
                              placeholder="#000000"
                              pattern="^#[0-9A-Fa-f]{6}$"
                              maxlength="7"
                            >
                          </div>
                        </div>

                        <!-- Preset Colors -->
                        <div class="preset-colors">
                          <div class="preset-colors-label">
                            <i class="fas fa-swatchbook mr-1"></i>Quick Color Presets:
                          </div>
                          <div class="preset-colors-grid">
                            <div class="preset-color" style="background: #f44336;" data-color="#f44336" title="Red"></div>
                            <div class="preset-color" style="background: #e91e63;" data-color="#e91e63" title="Pink"></div>
                            <div class="preset-color" style="background: #9c27b0;" data-color="#9c27b0" title="Purple"></div>
                            <div class="preset-color" style="background: #673ab7;" data-color="#673ab7" title="Deep Purple"></div>
                            <div class="preset-color" style="background: #3f51b5;" data-color="#3f51b5" title="Indigo"></div>
                            <div class="preset-color" style="background: #2196f3;" data-color="#2196f3" title="Blue"></div>
                            <div class="preset-color" style="background: #03a9f4;" data-color="#03a9f4" title="Light Blue"></div>
                            <div class="preset-color" style="background: #00bcd4;" data-color="#00bcd4" title="Cyan"></div>
                            <div class="preset-color" style="background: #009688;" data-color="#009688" title="Teal"></div>
                            <div class="preset-color" style="background: #4caf50;" data-color="#4caf50" title="Green"></div>
                            <div class="preset-color" style="background: #8bc34a;" data-color="#8bc34a" title="Light Green"></div>
                            <div class="preset-color" style="background: #cddc39;" data-color="#cddc39" title="Lime"></div>
                            <div class="preset-color" style="background: #ffeb3b;" data-color="#ffeb3b" title="Yellow"></div>
                            <div class="preset-color" style="background: #ffc107;" data-color="#ffc107" title="Amber"></div>
                            <div class="preset-color" style="background: #ff9800;" data-color="#ff9800" title="Orange"></div>
                            <div class="preset-color" style="background: #ff5722;" data-color="#ff5722" title="Deep Orange"></div>
                            <div class="preset-color" style="background: #795548;" data-color="#795548" title="Brown"></div>
                            <div class="preset-color" style="background: #607d8b;" data-color="#607d8b" title="Blue Grey"></div>
                          </div>
                        </div>
                      </div>

                      <!-- Color Preview Panel -->
                      <div class="color-preview-panel">
                        <div class="color-preview-label">Live Preview</div>
                        <div class="color-preview-box" id="colorPreview" style="background: {{ $methode[0]->color }}">
                          <span id="previewText">{{ $methode[0]->_methode_name }}</span>
                        </div>
                        <div class="color-preview-label">Selected Color</div>
                        <div class="color-preview-value" id="colorValue">{{ $methode[0]->color }}</div>
                      </div>
                    </div>
                  </div>

                  <!-- Form Actions -->
                  <div class="form-actions">
                    <button type="submit" class="btn btn-modern btn-save" id="submitBtn">
                      <i class="fas fa-save"></i>
                      Update Status Type
                      <div class="spinner-border spinner-border-sm loading-spinner" role="status">
                        <span class="sr-only">Updating...</span>
                      </div>
                    </button>
                    <a href="{{ route('litigation.methodes.index') }}" class="btn btn-modern btn-cancel">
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

  // Sync color picker with text input
  const colorPicker = $('#color');
  const colorText = $('#colorText');
  const colorPreview = $('#colorPreview');
  const colorValue = $('#colorValue');
  const previewText = $('#previewText');
  const nameInput = $('#name');

  // Update preview when color changes
  function updateColorPreview(color) {
    colorPreview.css('background', color);
    colorValue.text(color.toUpperCase());
    
    // Calculate contrast and set text color
    const rgb = hexToRgb(color);
    if (rgb) {
      const brightness = (rgb.r * 299 + rgb.g * 587 + rgb.b * 114) / 1000;
      previewText.css('color', brightness > 125 ? '#000' : '#fff');
    }
  }

  // Convert hex to RGB
  function hexToRgb(hex) {
    const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
    return result ? {
      r: parseInt(result[1], 16),
      g: parseInt(result[2], 16),
      b: parseInt(result[3], 16)
    } : null;
  }

  // Color picker change
  colorPicker.on('input change', function() {
    const color = $(this).val();
    colorText.val(color.toUpperCase());
    updateColorPreview(color);
  });

  // Color text input change
  colorText.on('input', function() {
    let value = $(this).val();
    if (!value.startsWith('#')) {
      value = '#' + value;
    }
    if (/^#[0-9A-Fa-f]{6}$/.test(value)) {
      colorPicker.val(value);
      updateColorPreview(value);
      $(this).css('border-color', '#4caf50');
    } else {
      $(this).css('border-color', '#ff6b6b');
    }
  });

  // Update preview text when name changes
  nameInput.on('input', function() {
    previewText.text($(this).val() || 'Preview');
  });

  // Preset colors
  $('.preset-color').on('click', function() {
    const color = $(this).data('color');
    colorPicker.val(color);
    colorText.val(color.toUpperCase());
    updateColorPreview(color);
    
    // Visual feedback
    $('.preset-color').removeClass('active');
    $(this).addClass('active');
  });

  // Highlight current color in presets
  const currentColor = colorPicker.val().toLowerCase();
  $(`.preset-color[data-color="${currentColor}"]`).addClass('active');

  // Real-time validation
  nameInput.on('input', function() {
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
            title: 'Status Type Form',
            description: 'This form allows you to edit the status type name and choose a custom color for visual identification.'
        },
        {
            selector: '.modern-input-group:first',
            title: 'Status Name',
            description: 'Enter or update the status type name. This name will be used throughout the system to identify this status.'
        },
        {
            selector: '.color-input-group',
            title: 'Color Selection',
            description: 'Choose a color using the color picker or enter a hex code. You can also select from preset colors below.'
        },
        {
            selector: '.color-preview-panel',
            title: 'Live Preview',
            description: 'See how your status will appear with the selected color. The preview updates in real-time as you make changes.'
        },
        {
            selector: '.preset-colors',
            title: 'Quick Presets',
            description: 'Click any preset color for quick selection. These are popular colors used for status types.'
        },
        {
            selector: '.form-actions',
            title: 'Save or Cancel',
            description: 'Click "Update Status Type" to save your changes, or "Cancel" to return without saving.'
        }
    ];
    
    startTutorial(steps);
}
</script>

</body>
</html>
