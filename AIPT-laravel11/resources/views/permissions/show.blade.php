<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Permission Details - AIPT</title>

  @include('layouts.headerscript')
  
  <style>
    .detail-card {
      border-radius: 15px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .detail-card .card-header {
      border-radius: 15px 15px 0 0 !important;
    }
    .detail-row {
      padding: 15px 0;
      border-bottom: 1px solid #f0f0f0;
    }
    .detail-row:last-child {
      border-bottom: none;
    }
    .detail-label {
      font-weight: 600;
      color: #6c757d;
      margin-bottom: 5px;
    }
    .detail-value {
      font-size: 1.1rem;
      color: #495057;
    }
    .role-badge {
      font-size: 0.95rem;
      padding: 8px 15px;
      margin: 5px;
      display: inline-block;
      border-radius: 20px;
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
            <h1 class="m-0"><i class="fas fa-shield-alt"></i> Permission Details</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('permissions.index') }}">Permissions</a></li>
              <li class="breadcrumb-item active">View</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <div class="row">
          <div class="col-lg-8 offset-lg-2">
            <!-- Permission Information Card -->
            <div class="card detail-card">
              <div class="card-header bg-info text-white">
                <h3 class="card-title mb-0">
                  <i class="fas fa-info-circle"></i> Permission Information
                </h3>
                <div class="card-tools">
                  @can('permission-edit')
                    <a href="{{ route('permissions.edit', $permission->id) }}" class="btn btn-tool" title="Edit">
                      <i class="fas fa-edit"></i>
                    </a>
                  @endcan
                </div>
              </div>
              <div class="card-body">
                <div class="detail-row">
                  <div class="detail-label">
                    <i class="fas fa-fingerprint"></i> Permission ID
                  </div>
                  <div class="detail-value">
                    #{{ $permission->id }}
                  </div>
                </div>

                <div class="detail-row">
                  <div class="detail-label">
                    <i class="fas fa-shield-alt"></i> Permission Name
                  </div>
                  <div class="detail-value">
                    <span class="badge badge-success" style="font-size: 1.1rem; padding: 8px 15px;">
                      {{ $permission->name }}
                    </span>
                  </div>
                </div>

                <div class="detail-row">
                  <div class="detail-label">
                    <i class="fas fa-calendar-plus"></i> Created At
                  </div>
                  <div class="detail-value">
                    {{ $permission->created_at?->format('l, F j, Y \a\t h:i A') ?? '—' }}
                    @if($permission->created_at)
                    <small class="text-muted">({{ $permission->created_at->diffForHumans() }})</small>
                    @endif
                  </div>
                </div>

                <div class="detail-row">
                  <div class="detail-label">
                    <i class="fas fa-calendar-check"></i> Last Updated
                  </div>
                  <div class="detail-value">
                    {{ $permission->updated_at?->format('l, F j, Y \a\t h:i A') ?? '—' }}
                    @if($permission->updated_at)
                    <small class="text-muted">({{ $permission->updated_at->diffForHumans() }})</small>
                    @endif
                  </div>
                </div>
              </div>
            </div>

            <!-- Assigned Roles Card -->
            <div class="card detail-card mt-4">
              <div class="card-header bg-primary text-white">
                <h3 class="card-title mb-0">
                  <i class="fas fa-user-tag"></i> Assigned to Roles 
                  <span class="badge badge-light ml-2">{{ $permissionRoles->count() }}</span>
                </h3>
              </div>
              <div class="card-body">
                @if($permissionRoles->count() > 0)
                  <p class="text-muted mb-3">
                    This permission is currently assigned to the following roles:
                  </p>
                  <div class="roles-container">
                    @foreach($permissionRoles as $role)
                      <span class="badge badge-primary role-badge">
                        <i class="fas fa-user-tag"></i> {{ $role->name }}
                      </span>
                    @endforeach
                  </div>
                @else
                  <div class="alert alert-warning mb-0">
                    <i class="fas fa-exclamation-triangle"></i> 
                    This permission is not currently assigned to any roles.
                  </div>
                @endif
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="card detail-card mt-4">
              <div class="card-body">
                <div class="row">
                  <div class="col-md-4">
                    <a href="{{ route('permissions.index') }}" class="btn btn-secondary btn-block">
                      <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                  </div>
                  <div class="col-md-4">
                    @can('permission-edit')
                      <a href="{{ route('permissions.edit', $permission->id) }}" class="btn btn-primary btn-block">
                        <i class="fas fa-edit"></i> Edit Permission
                      </a>
                    @endcan
                  </div>
                  <div class="col-md-4">
                    @can('permission-delete')
                      <button type="button" class="btn btn-danger btn-block delete-btn">
                        <i class="fas fa-trash"></i> Delete Permission
                      </button>
                      <form id="delete-form" 
                            action="{{ route('permissions.delete', $permission->id) }}" 
                            method="POST" 
                            style="display: none;">
                        @csrf
                        @method('DELETE')
                      </form>
                    @endcan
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
    // Delete confirmation
    $('.delete-btn').on('click', function(e) {
      e.preventDefault();
      
      Swal.fire({
        title: 'Are you sure?',
        html: `You are about to delete the permission: <strong>{{ $permission->name }}</strong><br>
               @if($permissionRoles->count() > 0)
               <div class="alert alert-warning mt-3">
                 <i class="fas fa-exclamation-triangle"></i> 
                 This permission is currently assigned to {{ $permissionRoles->count() }} role(s) and will be removed from them.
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
</style>

</body>
</html>


