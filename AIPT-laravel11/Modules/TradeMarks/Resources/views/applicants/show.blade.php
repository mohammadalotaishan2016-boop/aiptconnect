<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Show Applicant - Dashboard</title>

  @include('layouts.headerscript')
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
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Show Applicant</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('trademarks.applicants.index') }}">Applicants</a></li>
              <li class="breadcrumb-item active">Show Applicant</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-md-8">
            
            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Whoops!</strong> There were some problems with your input.<br><br>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(!$applicant)
                <div class="alert alert-danger">
                    <strong>Error!</strong> Applicant not found.
                    <a href="{{ route('trademarks.applicants.index') }}" class="btn btn-primary btn-sm ml-2">Back to Applicants List</a>
                </div>
            @else
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Applicant Details</h3>
                <div class="card-tools">
                  <a href="{{ route('trademarks.applicants.edit', $applicant->id) }}" class="btn btn-warning btn-sm">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                  <a href="{{ route('trademarks.applicants.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Back to List
                  </a>
                </div>
              </div>

              <div class="card-body">
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label><strong>Applicant Name (English):</strong></label>
                      <p class="form-control-static">{{ $applicant->name_en ?? $applicant->name ?? 'N/A' }}</p>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label><strong>Applicant Name (Arabic):</strong></label>
                      <p class="form-control-static" dir="rtl">{{ $applicant->name_ar ?? 'N/A' }}</p>
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label><strong>Address (English):</strong></label>
                      <p class="form-control-static">{{ $applicant->address_en ?? 'N/A' }}</p>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label><strong>Address (Arabic):</strong></label>
                      <p class="form-control-static" dir="rtl">{{ $applicant->address_ar ?? 'N/A' }}</p>
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="country"><strong>Country:</strong></label>
                      <p class="form-control-static">{{ $applicant->country->country_name ?? 'N/A' }}</p>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="added_by"><strong>Added By:</strong></label>
                      <p class="form-control-static">{{ $applicant->addedBy->username ?? 'N/A' }}</p>
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="created_at"><strong>Created At:</strong></label>
                      <p class="form-control-static">{{ $applicant->created_at ? $applicant->created_at->format('Y-m-d H:i:s') : 'N/A' }}</p>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="applicant_id"><strong>Applicant ID:</strong></label>
                      <p class="form-control-static">{{ $applicant->id }}</p>
                    </div>
                  </div>
                </div>
              </div>

              <div class="card-footer">
                <div class="row">
                  <div class="col-md-6">
                    <a href="{{ route('trademarks.applicants.edit', $applicant->id) }}" class="btn btn-warning">
                      <i class="fas fa-edit"></i> Edit Applicant
                    </a>
                  </div>
                  <div class="col-md-6 text-right">
                    <form action="{{ route('trademarks.applicants.destroy', $applicant->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this applicant?')">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Delete Applicant
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
            @endif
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

</body>
</html>