<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Client - TradeMarks</title>

  @include('layouts.headerscript')
  
  <style>
    /* Modern UI Styling */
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
        font-size: 2rem;
        font-weight: 600;
    }
    
    .page-header .breadcrumb {
        background: transparent;
        margin-bottom: 0;
        padding: 0;
    }
    
    .page-header .breadcrumb-item a {
        color: rgba(255,255,255,0.8);
        text-decoration: none;
    }
    
    .page-header .breadcrumb-item.active {
        color: white;
    }
    
    .page-header .breadcrumb-item + .breadcrumb-item::before {
        color: rgba(255,255,255,0.6);
    }
    
    .modern-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        border: none;
        overflow: hidden;
        margin-bottom: 2rem;
    }
    
    .card-header-modern {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 1.5rem;
        border-bottom: none;
    }
    
    .card-header-modern h3 {
        margin: 0;
        font-size: 1.5rem;
        font-weight: 600;
        color: white;
    }
    
    .card-header-modern p {
        margin: 0.5rem 0 0 0;
        opacity: 0.9;
        font-size: 0.9rem;
    }
    
    .form-group label {
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        font-size: 0.95rem;
    }
    
    .form-group label i {
        margin-right: 0.5rem;
        color: #11998e;
    }
    
    .required-indicator {
        color: #e53e3e;
        margin-left: 0.25rem;
    }
    
    .form-control {
        border-radius: 8px;
        border: 2px solid #e2e8f0;
        padding: 0.75rem 1rem;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }
    
    .form-control:focus {
        border-color: #11998e;
        box-shadow: 0 0 0 3px rgba(17, 153, 142, 0.1);
    }
    
    .select2-container--default .select2-selection--single {
        border-radius: 8px;
        border: 2px solid #e2e8f0;
        height: calc(2.5rem + 2px);
        padding: 0.375rem 0.75rem;
    }
    
    .select2-container--default .select2-selection--single:focus,
    .select2-container--default.select2-container--open .select2-selection--single {
        border-color: #11998e;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 2rem;
        padding-left: 0.5rem;
    }
    
    .image-upload-container {
        border: 3px dashed #cbd5e0;
        border-radius: 12px;
        padding: 2rem;
        text-align: center;
        background: #f7fafc;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .image-upload-container:hover {
        border-color: #11998e;
        background: #e6fffa;
    }
    
    .image-preview {
        max-width: 200px;
        max-height: 200px;
        border-radius: 12px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        margin: 1rem auto;
        display: block;
        object-fit: cover;
    }
    
    .btn-modern-primary {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        border: none;
        color: white;
        padding: 0.75rem 2rem;
        border-radius: 8px;
        font-weight: 600;
        font-size: 1rem;
        transition: all 0.3s ease;
        box-shadow: 0 4px 10px rgba(17, 153, 142, 0.3);
    }
    
    .btn-modern-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(17, 153, 142, 0.4);
        color: white;
    }
    
    .btn-modern-secondary {
        background: #fff;
        border: 2px solid #cbd5e0;
        color: #4a5568;
        padding: 0.75rem 2rem;
        border-radius: 8px;
        font-weight: 600;
        font-size: 1rem;
        transition: all 0.3s ease;
    }
    
    .btn-modern-secondary:hover {
        background: #f7fafc;
        border-color: #a0aec0;
        transform: translateY(-2px);
    }
    
    .form-actions {
        display: flex;
        gap: 1rem;
        justify-content: center;
        padding-top: 2rem;
        margin-top: 2rem;
        border-top: 2px solid #f0f0f0;
    }
    
    .alert-modern {
        border-radius: 10px;
        border: none;
        padding: 1.25rem 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .alert-modern.alert-danger {
        background: linear-gradient(135deg, #fc8181 0%, #e53e3e 100%);
        color: white;
    }
    
    .alert-modern ul {
        margin-bottom: 0;
        padding-left: 1.5rem;
    }
    
    .form-section {
        padding: 2rem;
    }
    
    .input-icon {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: #a0aec0;
        z-index: 10;
    }
    
    .input-with-icon {
        padding-left: 3rem;
    }
    
    .upload-label {
        font-size: 0.9rem;
        color: #718096;
        margin-top: 0.5rem;
    }
    
    .current-image-badge {
        display: inline-block;
        background: #e6fffa;
        color: #11998e;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        margin-bottom: 1rem;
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
        <div class="page-header">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <h1><i class="fas fa-user-edit mr-2"></i>Edit Client</h1>
              <p class="mb-0">Update client information and details</p>
            </div>
            <div>
              <a href="{{ route('clients.index') }}" class="btn btn-light">
                <i class="fas fa-arrow-left mr-1"></i> Back to Clients
              </a>
            </div>
          </div>
          <nav aria-label="breadcrumb" class="mt-3">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home mr-1"></i>Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('clients.index') }}">Clients</a></li>
              <li class="breadcrumb-item active">Edit Client</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        @if ($errors->any())
          <div class="alert alert-danger alert-modern">
            <strong><i class="fas fa-exclamation-circle mr-2"></i>Whoops!</strong> There were some problems with your input:
            <ul class="mt-2">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <div class="row justify-content-center">
          <div class="col-lg-10">
            <div class="modern-card">
              <div class="card-header-modern">
                <h3><i class="fas fa-user-circle mr-2"></i>Client Information</h3>
                <p>All fields marked with <span class="required-indicator">*</span> are required</p>
              </div>

              <form action="{{ route('clients.update', $client[0]->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                
                <div class="form-section">
                  <!-- Client Name -->
                  @can('access-to-clients')
                  <div class="form-group">
                    <label for="name">
                      <i class="fas fa-signature"></i>
                      Client Name
                      <span class="required-indicator">*</span>
                    </label>
                    <input type="text" 
                           class="form-control" 
                           id="name"
                           name="name" 
                           value="{{ $client[0]->client_name }}" 
                           placeholder="Enter client full name"
                           required>
                  </div>
                  @else
                  <div class="form-group">
                    <label><i class="fas fa-user-secret"></i> Client Name</label>
                    <input type="text" class="form-control" value="{{ $client[0]->code ?? '' }}" disabled>
                    <small class="form-text text-muted">You do not have permission to view or change the client name.</small>
                  </div>
                  @endcan

                  <div class="form-group">
                    <label for="code"><i class="fas fa-barcode"></i> Code</label>
                    <input type="text" class="form-control" id="code" name="code" value="{{ old('code', $client[0]->code ?? '') }}" maxlength="32">
                  </div>

                  <div class="row mt-4">
                    <!-- Country -->
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="country">
                          <i class="fas fa-globe"></i>
                          Country
                          <span class="required-indicator">*</span>
                        </label>
                        <select class="form-control select2" 
                                id="country"
                                name="country" 
                                style="width: 100%;"
                                required>
                          <option value="">Select Country</option>
                          @foreach ($countries as $country)
                            <option value="{{ $country->id }}" 
                                    @if($country->id == $client[0]->country_id) selected @endif>
                              {{ $country->country_name }}
                            </option>
                          @endforeach
                        </select>
                      </div>
                    </div>

                    <!-- Client Type -->
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="type_client">
                          <i class="fas fa-tag"></i>
                          Client Type
                          <span class="required-indicator">*</span>
                        </label>
                        <select class="form-control select2" 
                                id="type_client"
                                name="type_client" 
                                style="width: 100%;"
                                required>
                          <option value="">Select Client Type</option>
                          @foreach ($type_clients as $type_client)
                            <option value="{{ $type_client->id }}" 
                                    @if($type_client->id == $client[0]->type_clients_id) selected @endif>
                              {{ $type_client->type_client_name }}
                            </option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                  </div>

                  <!-- Image Upload -->
                  <div class="form-group mt-4">
                    <label>
                      <i class="fas fa-image"></i>
                      Client Logo/Image
                    </label>
                    
                    @if($client[0]->img_path)
                      <div class="text-center">
                        <span class="current-image-badge">
                          <i class="fas fa-check-circle mr-1"></i> Current Image
                        </span>
                        <img src="/public/clientimages/{{ $client[0]->img_path }}" 
                             alt="Current client image" 
                             class="image-preview"
                             id="currentImagePreview">
                      </div>
                    @endif
                    
                    <div class="image-upload-container mt-3" onclick="document.getElementById('img_path').click()">
                      <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-2"></i>
                      <p class="mb-2"><strong>Click to upload new image</strong></p>
                      <p class="upload-label">Supported formats: JPG, PNG, GIF (Max 2MB)</p>
                      <input type="file" 
                             name="img_path" 
                             id="img_path"
                             class="d-none" 
                             accept="image/*"
                             onchange="previewNewImage(this)">
                    </div>
                    
                    <div id="newImagePreviewContainer" class="mt-3 text-center" style="display: none;">
                      <span class="current-image-badge bg-info text-white">
                        <i class="fas fa-eye mr-1"></i> New Image Preview
                      </span>
                      <img id="newImagePreview" class="image-preview">
                    </div>
                  </div>

                  <!-- Form Actions -->
                  <div class="form-actions">
                    <button type="submit" class="btn btn-modern-primary">
                      <i class="fas fa-save mr-2"></i>Update Client
                    </button>
                    <a href="{{ route('clients.index') }}" class="btn btn-modern-secondary">
                      <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                  </div>
                </div>
              </form>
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
        return $(this).data('placeholder');
      }
    });
  });

  // Image preview function
  function previewNewImage(input) {
    if (input.files && input.files[0]) {
      const file = input.files[0];
      
      // Check file size (2MB max)
      if (file.size > 2 * 1024 * 1024) {
        alert('File size must be less than 2MB');
        input.value = '';
        return;
      }
      
      // Check file type
      if (!file.type.match('image.*')) {
        alert('Please select a valid image file');
        input.value = '';
        return;
      }
      
      const reader = new FileReader();
      
      reader.onload = function(e) {
        $('#newImagePreview').attr('src', e.target.result);
        $('#newImagePreviewContainer').slideDown(300);
        
        // Add animation to highlight new image
        $('#newImagePreview').css('opacity', '0').animate({opacity: 1}, 500);
      }
      
      reader.readAsDataURL(file);
    }
  }

  // Form validation
  $('form').on('submit', function(e) {
    let isValid = true;
    
    // Check required fields
    if ($('#name').val().trim() === '') {
      isValid = false;
      $('#name').addClass('is-invalid');
      alert('Please enter client name');
    }
    
    if ($('#country').val() === '') {
      isValid = false;
      $('#country').next('.select2-container').find('.select2-selection').css('border-color', '#e53e3e');
      alert('Please select a country');
    }
    
    if ($('#type_client').val() === '') {
      isValid = false;
      $('#type_client').next('.select2-container').find('.select2-selection').css('border-color', '#e53e3e');
      alert('Please select a client type');
    }
    
    return isValid;
  });
  
  // Remove validation styles on input
  $('#name').on('input', function() {
    $(this).removeClass('is-invalid');
  });
  
  $('#country, #type_client').on('change', function() {
    $(this).next('.select2-container').find('.select2-selection').css('border-color', '');
  });
  
  // Confirm before leaving with unsaved changes
  let formChanged = false;
  
  $('form input, form select').on('change', function() {
    formChanged = true;
  });
  
  $('.btn-modern-secondary').on('click', function(e) {
    if (formChanged) {
      if (!confirm('You have unsaved changes. Are you sure you want to leave?')) {
        e.preventDefault();
      }
    }
  });
  
  // Auto-save form data to localStorage
  function saveFormData() {
    localStorage.setItem('clientEditForm_' + {{ $client[0]->id }}, JSON.stringify({
      name: $('#name').val(),
      country: $('#country').val(),
      type_client: $('#type_client').val()
    }));
  }
  
  // Save form data every 30 seconds
  setInterval(saveFormData, 30000);
</script>
</body>
</html>
