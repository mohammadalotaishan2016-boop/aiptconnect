<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Role Details - {{ $role->name }} - AIPT</title>

  @include('layouts.headerscript')
  
  <style>
    .detail-card {
      border-radius: 15px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    .detail-card .card-header {
      border-radius: 15px 15px 0 0 !important;
      font-weight: 600;
    }
    .stat-card {
      border-radius: 10px;
      transition: all 0.3s ease;
    }
    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    }
    .stat-icon {
      font-size: 2.5rem;
      opacity: 0.8;
    }
    .role-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 30px;
      border-radius: 15px;
      margin-bottom: 30px;
      box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    }
    .role-header h1 {
      font-size: 2.5rem;
      font-weight: bold;
      margin: 0;
    }
    .role-meta {
      font-size: 0.95rem;
      opacity: 0.9;
      margin-top: 10px;
    }
    .permission-group {
      margin-bottom: 20px;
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
    .permission-badge {
      display: inline-block;
      padding: 6px 12px;
      margin: 4px;
      background: white;
      border: 1px solid #e3e6f0;
      border-radius: 20px;
      font-size: 0.85rem;
      transition: all 0.2s ease;
    }
    .permission-badge:hover {
      background: #4e73df;
      color: white;
      border-color: #4e73df;
      transform: translateY(-2px);
      box-shadow: 0 2px 8px rgba(78, 115, 223, 0.3);
    }
    .permission-badge i {
      margin-right: 5px;
    }
    .module-icon {
      font-size: 1.2rem;
      margin-right: 8px;
    }
    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      margin-right: 10px;
    }
    .user-item {
      padding: 12px;
      margin: 5px 0;
      background: white;
      border-radius: 8px;
      border: 1px solid #e3e6f0;
      display: flex;
      align-items: center;
      transition: all 0.2s ease;
    }
    .user-item:hover {
      background: #f0f4ff;
      border-color: #4e73df;
      transform: translateX(5px);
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
    .action-btn-group {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }
    .action-btn-group .btn {
      border-radius: 25px;
      padding: 10px 20px;
      font-weight: 600;
    }
    .info-label {
      font-weight: 600;
      color: #6c757d;
      margin-bottom: 5px;
      display: block;
    }
    .info-value {
      font-size: 1.1rem;
      color: #495057;
      padding: 10px;
      background: #f8f9fc;
      border-radius: 8px;
      border-left: 4px solid #4e73df;
    }
    .timeline {
      position: relative;
      padding-left: 30px;
    }
    .timeline::before {
      content: '';
      position: absolute;
      left: 8px;
      top: 0;
      bottom: 0;
      width: 2px;
      background: #e3e6f0;
    }
    .timeline-item {
      position: relative;
      margin-bottom: 20px;
    }
    .timeline-item::before {
      content: '';
      position: absolute;
      left: -26px;
      top: 0;
      width: 16px;
      height: 16px;
      border-radius: 50%;
      background: #4e73df;
      border: 3px solid white;
      box-shadow: 0 0 0 3px #e3e6f0;
    }
    .empty-state {
      text-align: center;
      padding: 40px;
      color: #6c757d;
    }
    .empty-state i {
      font-size: 3rem;
      opacity: 0.3;
      margin-bottom: 15px;
    }
    @media print {
      .no-print {
        display: none !important;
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
  @include('layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-info-circle"></i> Role Details</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Roles</a></li>
              <li class="breadcrumb-item active">{{ $role->name }}</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Role Header -->
        <div class="role-header">
          <div class="row align-items-center">
            <div class="col-md-8">
              <h1><i class="fas fa-user-tag"></i> {{ $role->name }}</h1>
              <div class="role-meta">
                <i class="fas fa-calendar-plus"></i> Created {{ $role->created_at->format('F j, Y') }}
                <span class="mx-2">•</span>
                <i class="fas fa-calendar-check"></i> Updated {{ $role->updated_at->diffForHumans() }}
                <span class="mx-2">•</span>
                <i class="fas fa-fingerprint"></i> ID: {{ $role->id }}
              </div>
            </div>
            <div class="col-md-4 text-right no-print">
              <div class="action-btn-group justify-content-end">
                @can('role-edit')
                  <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-warning">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                @endcan
                <button type="button" class="btn btn-light" onclick="window.print()">
                  <i class="fas fa-print"></i> Print
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-info">
              <div class="inner">
                <h3>{{ $rolePermissions->count() }}</h3>
                <p>Total Permissions</p>
              </div>
              <div class="icon">
                <i class="fas fa-shield-alt stat-icon"></i>
              </div>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-success">
              <div class="inner">
                <h3>{{ $role->users->count() }}</h3>
                <p>Assigned Users</p>
              </div>
              <div class="icon">
                <i class="fas fa-users stat-icon"></i>
              </div>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-warning">
              <div class="inner">
                @php
                  use App\Support\PermissionGrouper;
                  $moduleCount = PermissionGrouper::moduleCount($rolePermissions);
                @endphp
                <h3>{{ $moduleCount }}</h3>
                <p>Modules Covered</p>
              </div>
              <div class="icon">
                <i class="fas fa-cubes stat-icon"></i>
              </div>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-danger">
              <div class="inner">
                @php
                  $daysActive = (int) $role->created_at->diffInDays(now(), true);
                @endphp
                <h3>{{ $daysActive }}</h3>
                <p>Days Active</p>
              </div>
              <div class="icon">
                <i class="fas fa-clock stat-icon"></i>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <!-- Left Column -->
          <div class="col-lg-8">
            <!-- Role Information Card -->
            <div class="card detail-card">
              <div class="card-header bg-primary text-white">
                <h3 class="card-title mb-0">
                  <i class="fas fa-info-circle"></i> Role Information
                </h3>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-md-6 mb-3">
                    <span class="info-label">
                      <i class="fas fa-tag"></i> Role Name
                    </span>
                    <div class="info-value">
                      {{ $role->name }}
                    </div>
                  </div>

                  <div class="col-md-6 mb-3">
                    <span class="info-label">
                      <i class="fas fa-fingerprint"></i> Role ID
                    </span>
                    <div class="info-value">
                      #{{ $role->id }}
                    </div>
                  </div>

                  <div class="col-md-6 mb-3">
                    <span class="info-label">
                      <i class="fas fa-calendar-plus"></i> Created At
                    </span>
                    <div class="info-value">
                      {{ $role->created_at->format('l, F j, Y \a\t h:i A') }}
                      <small class="text-muted d-block mt-1">({{ $role->created_at->diffForHumans() }})</small>
                    </div>
                  </div>

                  <div class="col-md-6 mb-3">
                    <span class="info-label">
                      <i class="fas fa-calendar-check"></i> Last Updated
                    </span>
                    <div class="info-value">
                      {{ $role->updated_at->format('l, F j, Y \a\t h:i A') }}
                      <small class="text-muted d-block mt-1">({{ $role->updated_at->diffForHumans() }})</small>
                    </div>
                  </div>

                  <div class="col-md-6 mb-3">
                    <span class="info-label">
                      <i class="fas fa-shield-alt"></i> Total Permissions
                    </span>
                    <div class="info-value">
                      {{ $rolePermissions->count() }} permissions assigned
                    </div>
                  </div>

                  <div class="col-md-6 mb-3">
                    <span class="info-label">
                      <i class="fas fa-users"></i> Assigned Users
                    </span>
                    <div class="info-value">
                      {{ $role->users->count() }} user(s) have this role
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Permissions Card -->
            <div class="card detail-card">
              <div class="card-header bg-success text-white">
                <div class="row align-items-center">
                  <div class="col-md-6">
                    <h3 class="card-title mb-0">
                      <i class="fas fa-shield-alt"></i> Permissions 
                      <span class="badge badge-light ml-2">{{ $rolePermissions->count() }}</span>
                    </h3>
                  </div>
                  <div class="col-md-6 text-right">
                    <button type="button" class="btn btn-light btn-sm" id="expand-all">
                      <i class="fas fa-expand-alt"></i> Expand All
                    </button>
                    <button type="button" class="btn btn-light btn-sm" id="collapse-all" style="display: none;">
                      <i class="fas fa-compress-alt"></i> Collapse All
                    </button>
                  </div>
                </div>
              </div>
              <div class="card-body">
                @if($rolePermissions->count() > 0)
                  <!-- Search Box -->
                  <div class="form-group mb-4">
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
                  @php
                    $permissionSections = PermissionGrouper::groupedSections($rolePermissions);
                  @endphp

                  <div id="permissions-container">
                    @foreach($permissionSections as $section)
                      <div class="permission-group" data-module="{{ $section['key'] }}">
                        <div class="permission-group-header" style="cursor: pointer;" data-toggle="collapse" data-target="#module-{{ $section['key'] }}">
                          <span>
                            <i class="fas {{ $section['icon'] }} module-icon"></i>
                            {{ $section['label'] }}
                            <span class="badge badge-primary ml-2">{{ $section['permissions']->count() }}</span>
                          </span>
                          <i class="fas fa-chevron-down"></i>
                        </div>

                        <div id="module-{{ $section['key'] }}" class="collapse show">
                          <div class="mt-2">
                            @foreach($section['permissions'] as $perm)
                              <span class="permission-badge" data-permission="{{ $perm->name }}">
                                <i class="fas fa-check-circle text-success"></i>
                                {{ $perm->name }}
                              </span>
                            @endforeach
                          </div>
                        </div>
                      </div>
                    @endforeach
                  </div>

                                    <!-- No Results Message -->
                  <div id="no-results" class="alert alert-info" style="display: none;">
                    <i class="fas fa-info-circle"></i> No permissions found matching your search.
                  </div>
                @else
                  <div class="empty-state">
                    <i class="fas fa-shield-alt"></i>
                    <h4>No Permissions Assigned</h4>
                    <p>This role doesn't have any permissions yet.</p>
                    @can('role-edit')
                      <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Permissions
                      </a>
                    @endcan
                  </div>
                @endif
              </div>
            </div>
          </div>

          <!-- Right Column -->
          <div class="col-lg-4">
            <!-- Quick Actions Card -->
            <div class="card detail-card no-print">
              <div class="card-header bg-info text-white">
                <h3 class="card-title mb-0">
                  <i class="fas fa-bolt"></i> Quick Actions
                </h3>
              </div>
              <div class="card-body">
                <div class="action-btn-group flex-column">
                  <a href="{{ route('roles.index') }}" class="btn btn-secondary btn-block">
                    <i class="fas fa-arrow-left"></i> Back to List
                  </a>
                  
                  @can('role-edit')
                    <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-primary btn-block">
                      <i class="fas fa-edit"></i> Edit Role
                    </a>
                  @endcan
                  
                  @can('role-delete')
                    <button type="button" class="btn btn-danger btn-block delete-btn">
                      <i class="fas fa-trash"></i> Delete Role
                    </button>
                    <form id="delete-form" 
                          action="{{ route('roles.delete', $role->id) }}" 
                          method="POST" 
                          style="display: none;">
                      @csrf
                      @method('DELETE')
                    </form>
                  @endcan

                  <button type="button" class="btn btn-info btn-block" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Details
                  </button>
                </div>
              </div>
            </div>

            <!-- Assigned Users Card -->
            <div class="card detail-card">
              <div class="card-header bg-warning text-white">
                <h3 class="card-title mb-0">
                  <i class="fas fa-users"></i> Assigned Users
                  <span class="badge badge-light ml-2">{{ $role->users->count() }}</span>
                </h3>
              </div>
              <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                @if($role->users->count() > 0)
                  @foreach($role->users as $user)
                    <div class="user-item">
                      <div class="user-avatar bg-primary text-white d-flex align-items-center justify-content-center">
                        <strong>{{ strtoupper(substr($user->name, 0, 1)) }}</strong>
                      </div>
                      <div class="flex-grow-1">
                        <div><strong>{{ $user->name }}</strong></div>
                        <small class="text-muted">{{ $user->email }}</small>
                      </div>
                    </div>
                  @endforeach
                @else
                  <div class="empty-state">
                    <i class="fas fa-user-slash"></i>
                    <p class="mb-0">No users assigned to this role yet.</p>
                  </div>
                @endif
              </div>
            </div>

            <!-- Activity Timeline Card -->
            <div class="card detail-card">
              <div class="card-header bg-secondary text-white">
                <h3 class="card-title mb-0">
                  <i class="fas fa-history"></i> Activity Timeline
                </h3>
              </div>
              <div class="card-body">
                <div class="timeline">
                  <div class="timeline-item">
                    <strong>Role Created</strong>
                    <div class="text-muted small">
                      {{ $role->created_at->format('M d, Y') }} at {{ $role->created_at->format('h:i A') }}
                    </div>
                  </div>
                  
                  <div class="timeline-item">
                    <strong>Last Updated</strong>
                    <div class="text-muted small">
                      {{ $role->updated_at->format('M d, Y') }} at {{ $role->updated_at->format('h:i A') }}
                    </div>
                  </div>
                  
                  <div class="timeline-item">
                    <strong>Current Status</strong>
                    <div class="text-success small">
                      <i class="fas fa-check-circle"></i> Active with {{ $role->users->count() }} user(s)
                    </div>
                  </div>
                </div>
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
    // Search Permissions
    $('#permission-search').on('keyup', function() {
      const searchTerm = $(this).val().toLowerCase();
      let hasResults = false;

      if (searchTerm === '') {
        $('.permission-group').show();
        $('.permission-badge').show();
        $('#no-results').hide();
        return;
      }

      $('.permission-group').each(function() {
        const group = $(this);
        let groupHasResults = false;

        group.find('.permission-badge').each(function() {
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

    // Expand/Collapse All
    $('#expand-all').on('click', function() {
      $('.collapse').collapse('show');
      $(this).hide();
      $('#collapse-all').show();
    });

    $('#collapse-all').on('click', function() {
      $('.collapse').collapse('hide');
      $(this).hide();
      $('#expand-all').show();
    });

    // Toggle chevron icon
    $('.permission-group-header').on('click', function() {
      const icon = $(this).find('.fa-chevron-down, .fa-chevron-up');
      if (icon.hasClass('fa-chevron-down')) {
        icon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
      } else {
        icon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
      }
    });

    // Delete confirmation
    $('.delete-btn').on('click', function(e) {
      e.preventDefault();
      
      Swal.fire({
        title: 'Are you sure?',
        html: `You are about to delete the role: <strong>{{ $role->name }}</strong><br>
               @if($role->users->count() > 0)
               <div class="alert alert-warning mt-3">
                 <i class="fas fa-exclamation-triangle"></i> 
                 This role is currently assigned to {{ $role->users->count() }} user(s). They will lose all permissions from this role!
               </div>
               @endif
               This action cannot be undone!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: '<i class="fas fa-trash"></i> Yes, delete it!',
        cancelButtonText: '<i class="fas fa-times"></i> Cancel',
        customClass: {
          popup: 'swal-wide'
        }
      }).then((result) => {
        if (result.isConfirmed) {
          document.getElementById('delete-form').submit();
        }
      });
    });
  });
</script>

<style>
  .swal-wide {
    width: 600px !important;
  }
  
  @media print {
    body * {
      visibility: hidden;
    }
    .content-wrapper, .content-wrapper * {
      visibility: visible;
    }
    .content-wrapper {
      position: absolute;
      left: 0;
      top: 0;
      width: 100%;
    }
  }
</style>

</body>
</html>
