<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Deleted Applicants</title>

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
  @include('layouts.sidebar')


  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Deleted Applicants</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('applicants.index') }}">Applicants</a></li>
              <li class="breadcrumb-item active">Deleted Applicants</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Deleted Applicants</h2> 
            <a href="{{ route('applicants.index') }}" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Back to Active Applicants
            </a>
        </div>

        @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p>{{ $message }}</p>
        </div>
        @endif

        @if ($message = Session::get('error'))
        <div class="alert alert-danger">
            <p>{{ $message }}</p>
        </div>
        @endif
        
        <div class="card">
               <!-- /.card-header -->
              <div class="card-body">
                <table id="example1" class="table table-bordered table-striped">
                  <thead>
                  <tr>
                   
                   <th>Applicant Name</th>
                   <th>Country</th>
                   <th>Added By</th>
                   <th>Deleted At</th>
                   <th>Actions</th>
                    <!-- Add other user fields as needed -->
                  </tr>
                  </thead>
                  <tbody>
                 
                  @foreach ($applicants as $applicant)
                    <tr>       
                            <td>{{ $applicant->name }}</td>
                            <td>{{ $applicant->country_name }}</td>
                            <td>{{ $applicant->username }}</td>
                            <td>{{ \Carbon\Carbon::parse($applicant->deleted_at)->format('Y-m-d H:i:s') }}</td>
                            <td class="project-actions text-right">
                            <form action="{{route('applicants.restore',$applicant->id)}}" method="POST" style="display: inline;">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Are you sure you want to restore this applicant?')">
                                <i class="fas fa-undo"></i> Restore
                            </button>
                            </form>
                            
                            <form action="{{route('applicants.force-delete',$applicant->id)}}" method="POST" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to permanently delete this applicant? This action cannot be undone!')" <?php if(auth()->user()->id != 1) echo 'disabled'; ?>>
                                <i class="fas fa-trash"></i> Permanently Delete
                            </button>
                            </form>
                            </td>
                        <!-- Add other user fields as needed -->
                    </tr>
                @endforeach
                  </tbody>
                </table>
              </div>
              <!-- /.card-body -->
            </div>
            
    </div>
          
      <!-- /.container-fluid -->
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
    $("#example1").DataTable({
      "responsive": true, "lengthChange": false, "autoWidth": false,
      "buttons": ["copy", "csv", "excel", "pdf", "print"]
    }).buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
    $('#example2').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": false,
      "ordering": true,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
  });
</script>

</body>
</html>
