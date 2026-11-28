<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Role Management - AIPT</title>

  @include('layouts.headerscript')
  
  <style>
    .role-card {
      transition: all 0.3s ease;
      border-left: 4px solid #007bff;
    }
    .role-card:hover {
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      transform: translateY(-2px);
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
    .badge-permissions {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    .badge-users {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }
    .search-box {
      border-radius: 25px;
      border: 2px solid #e3e6f0;
      transition: all 0.3s ease;
    }
    .search-box:focus {
      border-color: #007bff;
      box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25);
    }
    .action-btn {
      margin: 2px;
      border-radius: 5px;
      transition: all 0.2s ease;
    }
    .action-btn:hover {
      transform: scale(1.05);
    }
    .empty-state {
      padding: 60px 20px;
      text-align: center;
      color: #6c757d;
    }
    .empty-state i {
      font-size: 4rem;
      margin-bottom: 20px;
      opacity: 0.3;
    }
    .sort-link {
      color: #495057;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }
    .sort-link:hover {
      color: #007bff;
    }
    .sort-link i {
      font-size: 0.75rem;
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
            <h1 class="m-0"><i class="fas fa-user-tag"></i> Role Management</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item active">Roles</li>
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
                <h3>{{ $stats['total_roles'] }}</h3>
                <p>Total Roles</p>
              </div>
              <div class="icon">
                <i class="fas fa-user-tag stat-icon"></i>
              </div>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-success">
              <div class="inner">
                <h3>{{ $stats['total_permissions'] }}</h3>
                <p>Total Permissions</p>
              </div>
              <div class="icon">
                <i class="fas fa-shield-alt stat-icon"></i>
              </div>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-warning">
              <div class="inner">
                <h3>{{ $stats['total_users_with_roles'] }}</h3>
                <p>Users with Roles</p>
              </div>
              <div class="icon">
                <i class="fas fa-users stat-icon"></i>
              </div>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box stat-card bg-danger">
              <div class="inner">
                <h3>{{ $stats['roles_without_permissions'] }}</h3>
                <p>Roles Without Permissions</p>
              </div>
              <div class="icon">
                <i class="fas fa-exclamation-triangle stat-icon"></i>
              </div>
            </div>
          </div>
        </div>

        <!-- Success Message -->
        @if ($message = Session::get('success'))
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <!-- Main Card -->
        <div class="card shadow-sm">
          <div class="card-header bg-primary text-white">
            <div class="row align-items-center">
              <div class="col-md-6">
                <h3 class="card-title mb-0">
                  <i class="fas fa-list"></i> All Roles 
                  <span class="badge badge-light ml-2">{{ $roles->count() }}</span>
                </h3>
              </div>
              <div class="col-md-6 text-right">
                @can('role-create')
                  <a class="btn btn-light btn-sm" href="{{ route('roles.create') }}">
                    <i class="fas fa-plus"></i> Create New Role
                  </a>
                @endcan
              </div>
            </div>
          </div>

          <div class="card-body">
            <!-- Search and Filter Form -->
            <form method="GET" action="{{ route('roles.index') }}" class="mb-4">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <div class="input-group">
                    <div class="input-group-prepend">
                      <span class="input-group-text bg-white">
                        <i class="fas fa-search"></i>
                      </span>
                    </div>
                    <input type="text" 
                           name="search" 
                           class="form-control search-box" 
                           placeholder="Search roles by name..." 
                           value="{{ $search }}">
                  </div>
                </div>
                
                <div class="col-md-3 mb-3">
                  <select name="sort_by" class="form-control">
                    <option value="created_at" {{ $sortBy == 'created_at' ? 'selected' : '' }}>Sort by: Date Created</option>
                    <option value="name" {{ $sortBy == 'name' ? 'selected' : '' }}>Sort by: Name</option>
                    <option value="permissions_count" {{ $sortBy == 'permissions_count' ? 'selected' : '' }}>Sort by: Permissions</option>
                    <option value="users_count" {{ $sortBy == 'users_count' ? 'selected' : '' }}>Sort by: Users</option>
                  </select>
                </div>

                <div class="col-md-3 mb-3">
                  <div class="btn-group w-100" role="group">
                    <button type="submit" class="btn btn-primary">
                      <i class="fas fa-filter"></i> Apply
                    </button>
                    <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                      <i class="fas fa-redo"></i> Reset
                    </a>
                  </div>
                </div>
              </div>
            </form>

            @if($roles->count() > 0)
              <!-- Roles Table -->
              <div class="table-responsive">
                <table class="table table-hover">
                  <thead class="bg-light">
                    <tr>
                      <th width="60">#</th>
                      <th>
                        <a href="{{ route('roles.index', array_merge(request()->query(), ['sort_by' => 'name', 'sort_order' => $sortBy == 'name' && $sortOrder == 'asc' ? 'desc' : 'asc'])) }}" class="sort-link">
                          Role Name
                          @if($sortBy == 'name')
                            <i class="fas fa-sort-{{ $sortOrder == 'asc' ? 'up' : 'down' }}"></i>
                          @else
                            <i class="fas fa-sort text-muted"></i>
                          @endif
                        </a>
                      </th>
                      <th class="text-center">
                        <a href="{{ route('roles.index', array_merge(request()->query(), ['sort_by' => 'permissions_count', 'sort_order' => $sortBy == 'permissions_count' && $sortOrder == 'asc' ? 'desc' : 'asc'])) }}" class="sort-link">
                          Permissions
                          @if($sortBy == 'permissions_count')
                            <i class="fas fa-sort-{{ $sortOrder == 'asc' ? 'up' : 'down' }}"></i>
                          @else
                            <i class="fas fa-sort text-muted"></i>
                          @endif
                        </a>
                      </th>
                      <th class="text-center">
                        <a href="{{ route('roles.index', array_merge(request()->query(), ['sort_by' => 'users_count', 'sort_order' => $sortBy == 'users_count' && $sortOrder == 'asc' ? 'desc' : 'asc'])) }}" class="sort-link">
                          Users
                          @if($sortBy == 'users_count')
                            <i class="fas fa-sort-{{ $sortOrder == 'asc' ? 'up' : 'down' }}"></i>
                          @else
                            <i class="fas fa-sort text-muted"></i>
                          @endif
                        </a>
                      </th>
                      <th class="text-center">
                        <a href="{{ route('roles.index', array_merge(request()->query(), ['sort_by' => 'created_at', 'sort_order' => $sortBy == 'created_at' && $sortOrder == 'asc' ? 'desc' : 'asc'])) }}" class="sort-link">
                          Created
                          @if($sortBy == 'created_at')
                            <i class="fas fa-sort-{{ $sortOrder == 'asc' ? 'up' : 'down' }}"></i>
                          @else
                            <i class="fas fa-sort text-muted"></i>
                          @endif
                        </a>
                      </th>
                      <th class="text-center" width="280">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($roles as $key => $role)
                      <tr>
                        <td>{{ ++$i }}</td>
                        <td>
                          <strong><i class="fas fa-user-tag text-primary"></i> {{ $role->name }}</strong>
                        </td>
                        <td class="text-center">
                          <span class="badge badge-permissions badge-pill px-3 py-2">
                            <i class="fas fa-shield-alt"></i> {{ $role->permissions_count }}
                          </span>
                        </td>
                        <td class="text-center">
                          <span class="badge badge-users badge-pill px-3 py-2">
                            <i class="fas fa-users"></i> {{ $role->users_count }}
                          </span>
                        </td>
                        <td class="text-center">
                          <small class="text-muted">
                            <i class="far fa-calendar-alt"></i> {{ $role->created_at->format('M d, Y') }}
                          </small>
                        </td>
                        <td class="text-center">
                          <div class="btn-group" role="group">
                            <a class="btn btn-info btn-sm action-btn" 
                               href="{{ route('roles.show', $role->id) }}"
                               title="View Details">
                              <i class="fas fa-eye"></i> View
                            </a>
                            
                            @can('role-edit')
                              <a class="btn btn-primary btn-sm action-btn" 
                                 href="{{ route('roles.edit', $role->id) }}"
                                 title="Edit Role">
                                <i class="fas fa-edit"></i> Edit
                              </a>
                            @endcan
                            
                            @can('role-delete')
                              <button type="button" 
                                      class="btn btn-danger btn-sm action-btn delete-role-btn" 
                                      data-role-id="{{ $role->id }}"
                                      data-role-name="{{ $role->name }}"
                                      title="Delete Role">
                                <i class="fas fa-trash"></i> Delete
                              </button>
                              
                              <form id="delete-form-{{ $role->id }}" 
                                    action="{{ route('roles.delete', $role->id) }}" 
                                    method="POST" 
                                    style="display: none;">
                                @csrf
                                @method('DELETE')
                              </form>
                            @endcan
                          </div>
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>

              <!-- Total Count -->
              <div class="mt-4">
                <p class="text-muted mb-0">
                  Showing all {{ $roles->count() }} roles
                </p>
              </div>
            @else
              <!-- Empty State -->
              <div class="empty-state">
                <i class="fas fa-user-tag"></i>
                <h4>No Roles Found</h4>
                <p class="mb-3">
                  @if($search)
                    No roles match your search criteria "{{ $search }}"
                  @else
                    There are no roles in the system yet.
                  @endif
                </p>
                @can('role-create')
                  <a href="{{ route('roles.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Your First Role
                  </a>
                @endcan
              </div>
            @endif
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
    // Delete confirmation with SweetAlert
    $('.delete-role-btn').on('click', function(e) {
      e.preventDefault();
      const roleId = $(this).data('role-id');
      const roleName = $(this).data('role-name');
      
      Swal.fire({
        title: 'Are you sure?',
        html: `You are about to delete the role: <strong>${roleName}</strong><br>This action cannot be undone!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: '<i class="fas fa-trash"></i> Yes, delete it!',
        cancelButtonText: '<i class="fas fa-times"></i> Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          document.getElementById('delete-form-' + roleId).submit();
        }
      });
    });

    // Auto-hide success alerts after 5 seconds
    setTimeout(function() {
      $('.alert-success').fadeOut('slow');
    }, 5000);
  });
</script>

</body>
</html>
