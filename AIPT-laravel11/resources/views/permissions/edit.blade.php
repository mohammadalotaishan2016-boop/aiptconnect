<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Permission - AIPT</title>

  @include('layouts.headerscript')
  
  <style>
    .form-card {
      border-radius: 15px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .form-card .card-header {
      border-radius: 15px 15px 0 0 !important;
    }
    .btn-submit {
      padding: 10px 30px;
      font-weight: bold;
      border-radius: 25px;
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
            <h1 class="m-0"><i class="fas fa-edit"></i> Edit Permission</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('permissions.index') }}">Permissions</a></li>
              <li class="breadcrumb-item active">Edit</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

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
          <div class="col-lg-8 offset-lg-2">
            <div class="card form-card">
              <div class="card-header bg-primary text-white">
                <h3 class="card-title mb-0">
                  <i class="fas fa-edit"></i> Edit Permission Information
                </h3>
              </div>

              <form action="{{ route('permissions.update', $permission->id) }}" method="POST">
                @csrf
                @method('PUT')
                
                <div class="card-body">
                  <div class="form-group">
                    <label for="name">
                      <i class="fas fa-shield-alt"></i> Permission Name <span class="text-danger">*</span>
                    </label>
                    <input type="text" 
                           name="name" 
                           id="name" 
                           class="form-control @error('name') is-invalid @enderror" 
                           placeholder="e.g., user-list, product-create, etc." 
                           value="{{ old('name', $permission->name) }}"
                           required>
                    @error('name')
                      <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                      </span>
                    @enderror
                    <small class="form-text text-muted">
                      <i class="fas fa-info-circle"></i> Use lowercase with hyphens (e.g., user-list, product-create)
                    </small>
                  </div>

                  <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Warning:</strong> Changing the permission name may affect existing roles and system functionality. Make sure to update any code that references this permission.
                  </div>

                  <div class="info-box bg-light">
                    <span class="info-box-icon bg-info"><i class="fas fa-info-circle"></i></span>
                    <div class="info-box-content">
                      <span class="info-box-text">Permission Details</span>
                      <span class="info-box-number">
                        Created: {{ $permission->created_at?->format('M d, Y H:i') ?? '—' }}
                      </span>
                      <span class="info-box-number">
                        Last Updated: {{ $permission->updated_at?->format('M d, Y H:i') ?? '—' }}
                      </span>
                      <span class="info-box-number">
                        Assigned to {{ $permission->roles->count() }} role(s)
                      </span>
                    </div>
                  </div>
                </div>

                <div class="card-footer">
                  <div class="row">
                    <div class="col-md-6">
                      <a href="{{ route('permissions.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to List
                      </a>
                    </div>
                    <div class="col-md-6 text-right">
                      <button type="submit" class="btn btn-primary btn-submit">
                        <i class="fas fa-save"></i> Update Permission
                      </button>
                    </div>
                  </div>
                </div>
              </form>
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
    // Auto-focus on name input
    $('#name').focus();
  });
</script>

</body>
</html>


