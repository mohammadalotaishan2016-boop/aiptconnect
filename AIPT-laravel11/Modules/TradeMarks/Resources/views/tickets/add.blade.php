<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Create New Trademark - {{ config('app.name') }}</title>

  @include('layouts.headerscript')
  
  <style>
    /* Force hide preloader */
    .preloader {
      display: none !important;
    }
    
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%);
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }
    
    .page-header-modern {
      background: var(--primary-gradient);
      color: white;
      padding: 2rem;
      border-radius: 15px;
      margin-bottom: 2rem;
      box-shadow: var(--card-shadow);
    }
    
    .page-header-modern h1 {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }
    
    .page-header-modern p {
      font-size: 1.1rem;
      opacity: 0.9;
      margin-bottom: 0;
    }
    
    .form-card {
      background: white;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
      margin-bottom: 2rem;
      overflow: hidden;
      transition: all 0.3s ease;
    }
    
    .form-card:hover {
      box-shadow: var(--hover-shadow);
    }
    
    .form-card-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 1.5rem;
      display: flex;
      align-items: center;
      gap: 1rem;
    }
    
    .form-card-header i {
      font-size: 1.8rem;
    }
    
    .form-card-header h3 {
      margin: 0;
      font-size: 1.3rem;
      font-weight: 600;
    }
    
    .form-card-body {
      padding: 2rem;
    }
    
    .modern-input-group {
      margin-bottom: 1.5rem;
    }
    
    .modern-input-group label {
      font-weight: 600;
      color: #2d3748;
      margin-bottom: 0.5rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .modern-input-group label i {
      color: #667eea;
    }
    
    .modern-input-group .required {
      color: #dc3545;
      margin-left: 0.25rem;
    }
    
    .form-control-modern {
      border: 2px solid #e2e8f0;
      border-radius: 10px;
      padding: 0.75rem 1rem;
      transition: all 0.3s ease;
    }
    
    .form-control-modern:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .select2-container--default .select2-selection--single {
      border: 2px solid #e2e8f0;
      border-radius: 10px;
      height: 45px;
      padding: 0.5rem;
    }
    
    .select2-container--default.select2-container--focus .select2-selection--single {
      border-color: #667eea;
    }
    
    .image-upload-area {
      border: 3px dashed #cbd5e0;
      border-radius: 15px;
      padding: 3rem;
      text-align: center;
      background: #f7fafc;
      transition: all 0.3s ease;
      cursor: pointer;
    }
    
    .image-upload-area:hover {
      border-color: #667eea;
      background: #eef2ff;
    }
    
    .image-upload-area.dragover {
      border-color: #667eea;
      background: #e0e7ff;
      transform: scale(1.02);
    }
    
    .image-preview {
      max-width: 300px;
      max-height: 300px;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
      margin: 1rem auto;
      display: none;
    }
    
    .btn-submit {
      background: var(--primary-gradient);
      color: white;
      padding: 1rem 3rem;
      border-radius: 25px;
      font-size: 1.1rem;
      font-weight: 600;
      border: none;
      transition: all 0.3s ease;
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }
    
    .btn-submit:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
      color: white;
    }
    
    .btn-submit:active {
      transform: translateY(0);
    }
    
    .btn-submit:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }
    
    .btn-cancel {
      padding: 1rem 3rem;
      border-radius: 25px;
      font-size: 1.1rem;
      font-weight: 600;
      border: 2px solid #e2e8f0;
      background: white;
      color: #6c757d;
      transition: all 0.3s ease;
    }
    
    .btn-cancel:hover {
      border-color: #667eea;
      color: #667eea;
      background: #f7fafc;
    }
    
    .section-divider {
      border: none;
      height: 2px;
      background: linear-gradient(90deg, transparent, #667eea, transparent);
      margin: 2rem 0;
    }
    
    .step-indicator {
      display: flex;
      justify-content: space-between;
      margin-bottom: 2rem;
      padding: 1rem;
      background: white;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
    }
    
    .step {
      flex: 1;
      text-align: center;
      position: relative;
      padding: 1rem;
    }
    
    .step::before {
      content: '';
      position: absolute;
      top: 50%;
      left: 0;
      right: 0;
      height: 2px;
      background: #e2e8f0;
      z-index: -1;
    }
    
    .step:first-child::before {
      left: 50%;
    }
    
    .step:last-child::before {
      right: 50%;
    }
    
    .step-number {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background: white;
      border: 3px solid #e2e8f0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: 1.2rem;
      margin-bottom: 0.5rem;
      position: relative;
      z-index: 1;
    }
    
    .step.active .step-number {
      background: var(--primary-gradient);
      color: white;
      border-color: #667eea;
    }
    
    .step.completed .step-number {
      background: var(--success-gradient);
      color: white;
      border-color: #20e3b2;
    }
    
    .step-label {
      font-size: 0.9rem;
      color: #6c757d;
      font-weight: 600;
    }
    
    .step.active .step-label {
      color: #667eea;
    }
    
    .help-text {
      font-size: 0.85rem;
      color: #6c757d;
      margin-top: 0.25rem;
    }
    
    @media (max-width: 768px) {
      .page-header-modern h1 {
        font-size: 1.8rem;
      }
      
      .form-card-body {
        padding: 1rem;
      }
      
      .step-indicator {
        flex-direction: column;
      }
      
      .step::before {
        display: none;
      }
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  @include('layouts.navbar')
  @include('trademarks::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper" style="min-height: 100vh;">
    <div class="container-fluid px-4 py-4">
      
      <!-- Modern Page Header -->
      <div class="page-header-modern">
        <div class="row align-items-center">
          <div class="col-md-8">
            <h1><i class="fas fa-plus-circle mr-3"></i>Create New Trademark</h1>
            <p>Register a new trademark in the system</p>
          </div>
          <div class="col-md-4 text-right">
            <a href="{{ route('trademarkstkts.index') }}" class="btn btn-light">
              <i class="fas fa-arrow-left mr-2"></i>Back to List
            </a>
          </div>
        </div>
      </div>

      <!-- Error Messages -->
      @if ($errors->any())
      <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 15px; border-left: 4px solid #dc3545;">
        <h5><i class="fas fa-exclamation-triangle mr-2"></i>Validation Errors</h5>
        <ul class="mb-0">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
        <button type="button" class="close" data-dismiss="alert">
          <span>&times;</span>
        </button>
      </div>
      @endif
      
      @if(session()->has('message'))
      <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 15px; border-left: 4px solid #dc3545;">
        <i class="fas fa-exclamation-circle mr-2"></i>{{ session()->get('message') }}
        <button type="button" class="close" data-dismiss="alert">
          <span>&times;</span>
        </button>
      </div>
      @endif

      <!-- Step Indicator -->
      <div class="step-indicator">
        <div class="step active">
          <div class="step-number">1</div>
          <div class="step-label">Basic Info</div>
        </div>
        <div class="step">
          <div class="step-number">2</div>
          <div class="step-label">Parties</div>
        </div>
        <div class="step">
          <div class="step-number">3</div>
          <div class="step-label">Status</div>
        </div>
        <div class="step">
          <div class="step-number">4</div>
          <div class="step-label">Details</div>
        </div>
        <div class="step">
          <div class="step-number">5</div>
          <div class="step-label">Complete</div>
        </div>
      </div>

      <form action="{{ route('trademarkstkts.store') }}" method="POST" enctype="multipart/form-data" id="trademarkForm">
        @csrf

        <!-- Section 1: Basic Information -->
        <div class="form-card">
          <div class="form-card-header">
            <i class="fas fa-info-circle"></i>
            <h3>Basic Information</h3>
          </div>
          <div class="form-card-body">
            <div class="row">
              <div class="col-md-4">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-hashtag"></i>
                    AIPT Reference<span class="required">*</span>
                  </label>
                  <input type="text" 
                         name="aiptref" 
                         class="form-control form-control-modern" 
                         placeholder="Enter AIPT Reference" 
                         value="{{ old('aiptref') }}" 
                         required>
                  <small class="help-text">Internal reference number</small>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-tag"></i>
                    Client Reference
                  </label>
                  <input type="text" 
                         name="clientref" 
                         class="form-control form-control-modern" 
                         placeholder="Enter Client Reference or n/a" 
                         value="{{ old('clientref') }}">
                  <small class="help-text">Client's reference number (optional)</small>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-trademark"></i>
                    Trademark Name<span class="required">*</span>
                  </label>
                  <input type="text" 
                         name="Name_TradeMark" 
                         class="form-control form-control-modern" 
                         placeholder="Enter Trademark Name" 
                         value="{{ old('Name_TradeMark') }}" 
                         required>
                  <small class="help-text">Official name of the trademark</small>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Section 2: Parties & Assignment -->
        <div class="form-card">
          <div class="form-card-header">
            <i class="fas fa-users"></i>
            <h3>Parties & Assignment</h3>
          </div>
          <div class="form-card-body">
            <div class="row">
              <div class="col-md-6">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-briefcase"></i>
                    Client<span class="required">*</span>
                  </label>
                  <select name="client" class="form-control select2" style="width: 100%;" required>
                    <option value="">Select Client</option>
                    @foreach ($clients as $client)
                      <option value="{{ $client->id }}" {{ old('client') == $client->id ? 'selected' : '' }}>
                        {{ $client->client_name }}
                      </option>
                    @endforeach
                  </select>
                  <small class="help-text">The client who owns this trademark</small>
                </div>
              </div>
              
              <div class="col-md-6">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-handshake"></i>
                    Associate<span class="required">*</span>
                  </label>
                  <select name="associate" class="form-control select2" style="width: 100%;" required>
                    <option value="">Select Associate</option>
                    @foreach ($associates as $associate)
                      <option value="{{ $associate->id }}" {{ old('associate') == $associate->id ? 'selected' : '' }}>
                        {{ $associate->associate_name }}
                      </option>
                    @endforeach
                  </select>
                  <small class="help-text">External partner or associate</small>
                </div>
              </div>
              
              <div class="col-md-6">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-user"></i>
                    Applicant<span class="required">*</span>
                  </label>
                  <select name="applicant" class="form-control select2" style="width: 100%;" required>
                    <option value="">Select Applicant</option>
                    @foreach ($applicants as $applicant)
                      <option value="{{ $applicant->id }}" {{ old('applicant') == $applicant->id ? 'selected' : '' }}>
                        {{ $applicant->name }}
                      </option>
                    @endforeach
                  </select>
                  <small class="help-text">Person or entity applying for the trademark</small>
                </div>
              </div>
              
              <div class="col-md-6">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-user-check"></i>
                    Assigned To<span class="required">*</span>
                  </label>
                  <select name="user" class="form-control select2" style="width: 100%;" required>
                    <option value="">Select User</option>
                    @foreach ($users as $user)
                      <option value="{{ $user->id }}" {{ old('user') == $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                      </option>
                    @endforeach
                  </select>
                  <small class="help-text">Team member responsible for this trademark</small>
                </div>
              </div>
              
              <div class="col-md-12">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-globe"></i>
                    Country<span class="required">*</span>
                  </label>
                  <select name="country" class="form-control select2" style="width: 100%;" required>
                    <option value="">Select Country</option>
                    @foreach ($countries as $country)
                      <option value="{{ $country->id }}" {{ old('country') == $country->id ? 'selected' : '' }}>
                        {{ $country->country_name }}
                      </option>
                    @endforeach
                  </select>
                  <small class="help-text">Country of trademark registration</small>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Section 3: Status & Timeline -->
        <div class="form-card">
          <div class="form-card-header">
            <i class="fas fa-flag"></i>
            <h3>Status & Timeline</h3>
          </div>
          <div class="form-card-body">
            <div class="row">
              <div class="col-md-6">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-tasks"></i>
                    Procedure<span class="required">*</span>
                  </label>
                  <select name="procedure" class="form-control select2" style="width: 100%;" id="procedureSelect" onchange="showProcedureDate()" required>
                    <option value="">Select Procedure</option>
                    @foreach ($procedures as $procedure)
                      <option value="{{ $procedure->id }}" {{ old('procedure') == $procedure->id ? 'selected' : '' }}>
                        {{ $procedure->procedure_name }}
                      </option>
                    @endforeach
                  </select>
                  <small class="help-text">Current procedure/step</small>
                </div>
              </div>
              
              <div class="col-md-6" id="procedureDateContainer" style="display: none;">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-calendar-alt"></i>
                    Procedure Date
                  </label>
                  <input type="date" 
                         name="testdate" 
                         class="form-control form-control-modern" 
                         value="{{ old('testdate', date('Y-m-d')) }}" 
                         id="procedureDate">
                  <small class="help-text">Date for this procedure</small>
                </div>
              </div>
              
              <div class="col-md-6">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-flag-checkered"></i>
                    Status<span class="required">*</span>
                  </label>
                  <select name="methode" class="form-control select2" style="width: 100%;" id="methodeSelect" onchange="showMethodeDate()" required>
                    <option value="">Select Status</option>
                    @foreach ($methodes as $methode)
                      <option value="{{ $methode->id }}" 
                              style="color: {{ $methode->color }}" 
                              {{ old('methode') == $methode->id ? 'selected' : '' }}>
                        {{ $methode->_methode_name }}
                      </option>
                    @endforeach
                  </select>
                  <small class="help-text">Current status of the trademark</small>
                </div>
              </div>
              
              <div class="col-md-6" id="methodeDateContainer" style="display: none;">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-calendar-alt"></i>
                    Status Date
                  </label>
                  <input type="date" 
                         name="testdate2" 
                         class="form-control form-control-modern" 
                         value="{{ old('testdate2', date('Y-m-d')) }}" 
                         id="methodeDate">
                  <small class="help-text">Date for this status</small>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Section 4: Registration Details -->
        <div class="form-card">
          <div class="form-card-header">
            <i class="fas fa-file-alt"></i>
            <h3>Registration Details</h3>
          </div>
          <div class="form-card-body">
            <div class="row">
              <div class="col-md-4">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-layer-group"></i>
                    Class(es)
                  </label>
                  <input type="text" 
                         name="class" 
                         class="form-control form-control-modern" 
                         placeholder="Enter class(es) e.g., 25, 35, 42" 
                         value="{{ old('class') }}">
                  <small class="help-text">
                    <i class="fas fa-info-circle text-primary"></i> 
                    Nice Classification classes. <strong>Note:</strong> Multiple classes (e.g., "25, 35, 42") will create separate trademark records for each class.
                  </small>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-certificate"></i>
                    Registration Number
                  </label>
                  <input type="text" 
                         name="registrationno" 
                         class="form-control form-control-modern" 
                         placeholder="Enter registration number or n/a" 
                         value="{{ old('registrationno') }}">
                  <small class="help-text">Official registration number</small>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-file-invoice"></i>
                    Filing Number
                  </label>
                  <input type="text" 
                         name="filing_no" 
                         class="form-control form-control-modern" 
                         placeholder="Enter filing number or n/a" 
                         value="{{ old('filing_no') }}">
                  <small class="help-text">Application filing number</small>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-calendar-plus"></i>
                    Filing Date
                  </label>
                  <input type="date" 
                         name="filing_date" 
                         class="form-control form-control-modern" 
                         value="{{ old('filing_date') }}">
                  <small class="help-text">Date when application was filed</small>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-sync-alt"></i>
                    Renewal Date
                  </label>
                  <input type="date" 
                         name="renewal_date" 
                         class="form-control form-control-modern" 
                         value="{{ old('renewal_date') }}">
                  <small class="help-text">Next renewal date (if applicable)</small>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-calendar-check"></i>
                    Received Date<span class="required">*</span>
                  </label>
                  <input type="date" 
                         name="received_date" 
                         class="form-control form-control-modern" 
                         value="{{ old('received_date', date('Y-m-d')) }}"
                         required>
                  <small class="help-text">Actual date TM was received by company</small>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="modern-input-group">
                  <label>
                    <i class="fas fa-folder-open"></i>
                    Folder Link
                  </label>
                  <input type="text" 
                         name="inputPfolderlink" 
                         class="form-control form-control-modern" 
                         placeholder="Enter QNAP folder link" 
                         value="{{ old('inputPfolderlink') }}">
                  <small class="help-text">Link to document storage folder</small>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Section 5: Logo Upload -->
        <div class="form-card">
          <div class="form-card-header">
            <i class="fas fa-image"></i>
            <h3>Trademark Logo</h3>
          </div>
          <div class="form-card-body">
            <div class="modern-input-group">
              <label>
                <i class="fas fa-upload"></i>
                Upload Logo<span class="required">*</span>
              </label>
              
              <div class="image-upload-area" id="uploadArea">
                <i class="fas fa-cloud-upload-alt fa-4x mb-3" style="color: #667eea;"></i>
                <h5>Drag & Drop your logo here</h5>
                <p class="text-muted mb-3">or click to browse</p>
                <input type="file" 
                       name="attach" 
                       id="logoInput" 
                       class="d-none" 
                       accept="image/jpeg,image/png,image/jpg,image/gif,image/svg+xml" 
                       required>
                <button type="button" class="btn btn-primary" onclick="document.getElementById('logoInput').click()">
                  <i class="fas fa-folder-open mr-2"></i>Choose File
                </button>
                <p class="text-muted mt-2 mb-0">
                  <small>Supported formats: JPG, PNG, GIF, SVG (Max: 2MB)</small>
                </p>
              </div>
              
              <div id="imagePreviewContainer" style="display: none; margin-top: 1.5rem;">
                <div class="text-center">
                  <img id="imagePreview" class="image-preview" alt="Logo Preview">
                  <div class="mt-3">
                    <span class="badge badge-success" id="fileName">
                      <i class="fas fa-check-circle mr-1"></i>File selected
                    </span>
                    <button type="button" class="btn btn-sm btn-danger ml-2" onclick="removeImage()">
                      <i class="fas fa-times mr-1"></i>Remove
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="form-card">
          <div class="form-card-body text-center">
            <button type="submit" class="btn-submit" id="submitBtn">
              <i class="fas fa-save mr-2"></i>Create Trademark
            </button>
            <a href="{{ route('trademarkstkts.index') }}" class="btn-cancel ml-3">
              <i class="fas fa-times mr-2"></i>Cancel
            </a>
          </div>
        </div>

      </form>

    </div>
  </div>

  @include('layouts.footer')
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('layouts.footerscript')

<script>
// Hide preloader
$('.preloader').hide();

$(document).ready(function() {
  $('.preloader').hide();
  
  // Initialize Select2
  $('.select2').select2({
    theme: 'bootstrap4',
    placeholder: function() {
      return $(this).data('placeholder') || 'Select an option';
    }
  });
  
  // Image upload handling
  const uploadArea = document.getElementById('uploadArea');
  const logoInput = document.getElementById('logoInput');
  const imagePreview = document.getElementById('imagePreview');
  const imagePreviewContainer = document.getElementById('imagePreviewContainer');
  const fileName = document.getElementById('fileName');
  
  // Click to upload
  uploadArea.addEventListener('click', function(e) {
    if (e.target.tagName !== 'BUTTON' && e.target.tagName !== 'INPUT') {
      logoInput.click();
    }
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
      logoInput.files = files;
      handleFileSelect(files[0]);
    }
  });
  
  // File input change
  logoInput.addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
      handleFileSelect(this.files[0]);
    }
  });
  
  function handleFileSelect(file) {
    // Validate file size (2MB)
    if (file.size > 2048 * 1024) {
      alert('File size must be less than 2MB');
      logoInput.value = '';
      return;
    }
    
    // Validate file type
    const validTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/svg+xml'];
    if (!validTypes.includes(file.type)) {
      alert('Please upload a valid image file (JPG, PNG, GIF, SVG)');
      logoInput.value = '';
      return;
    }
    
    // Show preview
    const reader = new FileReader();
    reader.onload = function(e) {
      imagePreview.src = e.target.result;
      imagePreview.style.display = 'block';
      imagePreviewContainer.style.display = 'block';
      fileName.innerHTML = '<i class="fas fa-check-circle mr-1"></i>' + file.name;
    };
    reader.readAsDataURL(file);
  }
  
  window.removeImage = function() {
    logoInput.value = '';
    imagePreview.src = '';
    imagePreview.style.display = 'none';
    imagePreviewContainer.style.display = 'none';
  };
  
  // Show/hide procedure date
  window.showProcedureDate = function() {
    const select = document.getElementById('procedureSelect');
    const container = document.getElementById('procedureDateContainer');
    
    if (select.value.trim() !== "") {
      container.style.display = 'block';
    } else {
      container.style.display = 'none';
    }
  };
  
  // Show/hide methode date
  window.showMethodeDate = function() {
    const select = document.getElementById('methodeSelect');
    const container = document.getElementById('methodeDateContainer');
    
    if (select.value.trim() !== "") {
      container.style.display = 'block';
    } else {
      container.style.display = 'none';
    }
  };
  
  // Form submission handling
  $('#trademarkForm').on('submit', function(e) {
    const submitBtn = $('#submitBtn');
    submitBtn.prop('disabled', true);
    submitBtn.html('<i class="fas fa-spinner fa-spin mr-2"></i>Creating...');
  });
  
  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert').fadeOut('slow');
  }, 5000);
  
  // Form validation feedback
  $('input[required], select[required]').on('blur', function() {
    if (!this.value) {
      $(this).addClass('is-invalid');
    } else {
      $(this).removeClass('is-invalid').addClass('is-valid');
    }
  });
});
</script>

</body>
</html>
