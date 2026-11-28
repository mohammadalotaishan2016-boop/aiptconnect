<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Role - {{ $role->name }} - AIPT</title>

  @include('layouts.headerscript')
  
  <style>
    .form-card {
      border-radius: 15px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .form-card .card-header {
      border-radius: 15px 15px 0 0 !important;
    }
    .permission-group {
      margin-bottom: 25px;
      border: 1px solid #e3e6f0;
      border-radius: 10px;
      padding: 15px;
      background: #f8f9fc;
    }
    .permission-group-header {
      font-size: 1.1rem;
      font-weight: 600;
      color: #5a5c69;
      margin-bottom: 15px;
      padding-bottom: 10px;
      border-bottom: 2px solid #4e73df;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .permission-item {
      padding: 8px 12px;
      margin: 5px 0;
      background: white;
      border-radius: 5px;
      transition: all 0.2s ease;
      border: 1px solid #e3e6f0;
    }
    .permission-item:hover {
      background: #f0f4ff;
      border-color: #4e73df;
      transform: translateX(5px);
    }
    .permission-item label {
      margin-bottom: 0;
      cursor: pointer;
      display: flex;
      align-items: center;
      width: 100%;
    }
    .permission-item input[type="checkbox"] {
      width: 20px;
      height: 20px;
      margin-right: 10px;
      cursor: pointer;
    }
    .permission-item input[type="checkbox"]:checked + span {
      color: #4e73df;
      font-weight: 600;
    }
    .group-toggle-btn {
      font-size: 0.85rem;
      padding: 4px 12px;
      border-radius: 15px;
    }
    .search-box {
      border-radius: 25px;
      border: 2px solid #e3e6f0;
      padding: 10px 20px;
    }
    .search-box:focus {
      border-color: #4e73df;
      box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
    }
    .stat-card {
      border-radius: 10px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .badge-count {
      font-size: 1.2rem;
      padding: 8px 15px;
    }
    .btn-submit {
      padding: 12px 40px;
      font-size: 1.1rem;
      border-radius: 25px;
      font-weight: bold;
    }
    .select-all-section {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 20px;
    }
    .module-icon {
      font-size: 1.2rem;
      margin-right: 8px;
    }
    .permission-badge {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 12px;
      font-size: 0.75rem;
      margin-left: 8px;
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
  @include('layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-edit"></i> Edit Role</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Roles</a></li>
              <li class="breadcrumb-item active">Edit: {{ $role->name }}</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Statistics Cards -->
        <div class="row mb-4">
          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-info">
              <div class="inner">
                <h3>{{ count($permission) }}</h3>
                <p>Total Permissions</p>
              </div>
              <div class="icon">
                <i class="fas fa-shield-alt"></i>
              </div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-success">
              <div class="inner">
                <h3 id="selected-count">{{ count($rolePermissions) }}</h3>
                <p>Currently Assigned</p>
              </div>
              <div class="icon">
                <i class="fas fa-check-circle"></i>
              </div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-warning">
              <div class="inner">
                <h3 id="unselected-count">{{ count($permission) - count($rolePermissions) }}</h3>
                <p>Available</p>
              </div>
              <div class="icon">
                <i class="fas fa-plus-circle"></i>
              </div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-secondary">
              <div class="inner">
                <h3>{{ $role->users->count() }}</h3>
                <p>Users with Role</p>
              </div>
              <div class="icon">
                <i class="fas fa-users"></i>
              </div>
            </div>
          </div>
        </div>

        @if (count($errors) > 0)
          <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
            <h5><i class="icon fas fa-ban"></i> Whoops!</h5>
            There were some problems with your input:
            <ul class="mt-2 mb-0">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <div class="row">
          <div class="col-lg-12">
            <div class="card form-card">
              <div class="card-header bg-primary text-white">
                <h3 class="card-title mb-0">
                  <i class="fas fa-user-tag"></i> Edit Role: <strong>{{ $role->name }}</strong>
                </h3>
              </div>

              <form action="{{ route('roles.update', $role->id) }}" method="POST" id="role-form">
                @csrf
                @method('PUT')
                
                <div class="card-body">
                  <!-- Role Name -->
                  <div class="form-group">
                    <label for="name">
                      <i class="fas fa-tag"></i> Role Name <span class="text-danger">*</span>
                    </label>
                    <input type="text" 
                           name="name" 
                           id="name" 
                           class="form-control @error('name') is-invalid @enderror" 
                           placeholder="Enter role name" 
                           value="{{ old('name', $role->name) }}"
                           required>
                    @error('name')
                      <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                      </span>
                    @enderror
                    <small class="form-text text-muted">
                      <i class="fas fa-info-circle"></i> Enter a descriptive name for this role
                    </small>
                  </div>

                  <hr class="my-4">

                  <!-- Permissions Section -->
                  <div class="permissions-section">
                    <h4 class="mb-3">
                      <i class="fas fa-shield-alt"></i> Assign Permissions
                      <span class="badge badge-primary badge-count" id="permission-badge">{{ count($rolePermissions) }} selected</span>
                    </h4>

                    <!-- Select All Section -->
                    <div class="select-all-section">
                      <div class="row align-items-center">
                        <div class="col-md-6">
                          <h5 class="mb-0">
                            <i class="fas fa-list-check"></i> Quick Actions
                          </h5>
                        </div>
                        <div class="col-md-6 text-right">
                          <button type="button" class="btn btn-light btn-sm mr-2" id="select-all-btn">
                            <i class="fas fa-check-double"></i> Select All
                          </button>
                          <button type="button" class="btn btn-outline-light btn-sm" id="deselect-all-btn">
                            <i class="fas fa-times"></i> Deselect All
                          </button>
                        </div>
                      </div>
                    </div>

                    <!-- Search Box -->
                    <div class="form-group">
                      <div class="input-group">
                        <div class="input-group-prepend">
                          <span class="input-group-text bg-white">
                            <i class="fas fa-search"></i>
                          </span>
                        </div>
                        <input type="text" 
                               id="permission-search" 
                               class="form-control search-box" 
                               placeholder="Search permissions...">
                        <div class="input-group-append">
                          <button type="button" class="btn btn-outline-secondary" id="clear-search">
                            <i class="fas fa-times"></i>
                          </button>
                        </div>
                      </div>
                    </div>

                    <!-- Grouped Permissions -->
                    <div id="permissions-container">
                      @include('roles.partials.permission-groups', [
                          'permissions' => $permission,
                          'selectedPermissionIds' => $rolePermissions,
                      ])
                    </div>

                    <!-- No Results Message -->
                    <div id="no-results" class="alert alert-info" style="display: none;">
                      <i class="fas fa-info-circle"></i> No permissions found matching your search.
                    </div>
                  </div>
                </div>

                <div class="card-footer">
                  <div class="row">
                    <div class="col-md-6">
                      <a href="{{ route('roles.index') }}" class="btn btn-secondary btn-lg">
                        <i class="fas fa-arrow-left"></i> Back to List
                      </a>
                      <a href="{{ route('roles.show', $role->id) }}" class="btn btn-info btn-lg">
                        <i class="fas fa-eye"></i> View Details
                      </a>
                    </div>
                    <div class="col-md-6 text-right">
                      <button type="submit" class="btn btn-primary btn-submit">
                        <i class="fas fa-save"></i> Update Role
                      </button>
                    </div>
                  </div>
                </div>
              </form>
            </div>

            <!-- Info Card -->
            <div class="card mt-4">
              <div class="card-header bg-warning">
                <h5 class="mb-0">
                  <i class="fas fa-exclamation-triangle"></i> Important Information
                </h5>
              </div>
              <div class="card-body">
                <ul class="mb-0">
                  <li><strong>Role Name:</strong> Choose a descriptive name that clearly identifies the role's purpose</li>
                  <li><strong>Permissions:</strong> Only assign permissions that are necessary for this role</li>
                  <li><strong>Users Affected:</strong> This role currently has <strong>{{ $role->users->count() }} user(s)</strong> assigned</li>
                  <li><strong>Changes:</strong> Updating permissions will immediately affect all users with this role</li>
                  <li><strong>Best Practice:</strong> Group related permissions together for better organization</li>
                </ul>
              </div>
            </div>
          </div>
        </div>

      </div><!-- /.container-fluid -->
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
    // Count selected permissions
    function updateCounts() {
      const total = $('.permission-checkbox').length;
      const selected = $('.permission-checkbox:checked').length;
      const unselected = total - selected;
      
      $('#selected-count').text(selected);
      $('#unselected-count').text(unselected);
      $('#permission-badge').text(selected + ' selected');
    }

    // Select All
    $('#select-all-btn').on('click', function() {
      $('.permission-checkbox').prop('checked', true);
      updateCounts();
      
      // Show feedback
      $(this).html('<i class="fas fa-check"></i> All Selected!').addClass('btn-success').removeClass('btn-light');
      setTimeout(() => {
        $(this).html('<i class="fas fa-check-double"></i> Select All').removeClass('btn-success').addClass('btn-light');
      }, 1500);
    });

    // Deselect All
    $('#deselect-all-btn').on('click', function() {
      $('.permission-checkbox').prop('checked', false);
      updateCounts();
      
      // Show feedback
      $(this).html('<i class="fas fa-check"></i> All Cleared!').addClass('btn-success');
      setTimeout(() => {
        $(this).html('<i class="fas fa-times"></i> Deselect All').removeClass('btn-success');
      }, 1500);
    });

    // Select Group
    $('.select-group').on('click', function() {
      const module = $(this).data('module');
      $(`.permission-group[data-module="${module}"] .permission-checkbox`).prop('checked', true);
      updateCounts();
      
      // Show feedback
      const btn = $(this);
      const originalHtml = btn.html();
      btn.html('<i class="fas fa-check"></i> Selected!');
      setTimeout(() => {
        btn.html(originalHtml);
      }, 1000);
    });

    // Deselect Group
    $('.deselect-group').on('click', function() {
      const module = $(this).data('module');
      $(`.permission-group[data-module="${module}"] .permission-checkbox`).prop('checked', false);
      updateCounts();
      
      // Show feedback
      const btn = $(this);
      const originalHtml = btn.html();
      btn.html('<i class="fas fa-check"></i> Cleared!');
      setTimeout(() => {
        btn.html(originalHtml);
      }, 1000);
    });

    // Search Permissions
    $('#permission-search').on('keyup', function() {
      const searchTerm = $(this).val().toLowerCase();
      let hasResults = false;

      if (searchTerm === '') {
        $('.permission-group').show();
        $('.permission-item').show();
        $('#no-results').hide();
        return;
      }

      $('.permission-group').each(function() {
        const group = $(this);
        let groupHasResults = false;

        group.find('.permission-item').each(function() {
          const permissionName = $(this).data('permission').toLowerCase();
          
          if (permissionName.includes(searchTerm)) {
            $(this).show();
            groupHasResults = true;
            hasResults = true;
          } else {
            $(this).hide();
          }
        });

        if (groupHasResults) {
          group.show();
        } else {
          group.hide();
        }
      });

      if (hasResults) {
        $('#no-results').hide();
      } else {
        $('#no-results').show();
      }
    });

    // Clear Search
    $('#clear-search').on('click', function() {
      $('#permission-search').val('').trigger('keyup');
    });

    // Update counts on checkbox change
    $('.permission-checkbox').on('change', function() {
      updateCounts();
    });

    // Auto-focus on name input
    $('#name').focus();

    // Form validation
    $('#role-form').on('submit', function(e) {
      const selectedPermissions = $('.permission-checkbox:checked').length;
      
      if (selectedPermissions === 0) {
        e.preventDefault();
        Swal.fire({
          icon: 'warning',
          title: 'No Permissions Selected',
          text: 'Please select at least one permission for this role.',
          confirmButtonColor: '#3085d6',
        });
        return false;
      }

      // Show loading state
      const submitBtn = $(this).find('button[type="submit"]');
      submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Updating...').prop('disabled', true);
    });

    // Initialize counts
    updateCounts();

    // Smooth scroll to permissions if hash is present
    if (window.location.hash === '#permissions') {
      $('html, body').animate({
        scrollTop: $('.permissions-section').offset().top - 100
      }, 500);
    }
  });
</script>

</body>
</html>
