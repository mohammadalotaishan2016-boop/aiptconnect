<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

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
            <h1 class="m-0">Dashboard</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Dashboard v1</li>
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
            <h2>Clients</h2> 
            <div>

                <a href="{{ route('clients.trashed') }}" class="btn btn-secondary me-2">
                    <i class="fas fa-trash"></i> View Deleted Clients

                <a href="{{ route('clients.statistics') }}" class="btn btn-info me-2" target="_blank">
                    <i class="fas fa-chart-bar"></i> Statistics Dashboard

                </a>
                <a href="{{ route('clients.consolidate') }}" class="btn btn-warning me-2">
                    <i class="fas fa-merge"></i> Consolidate Duplicates
                </a>
                <a href="{{ route('clients.country-analysis') }}" class="btn btn-info">
                    <i class="fas fa-globe-americas"></i> Country Analysis
                </a>
            </div>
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
                   
                   <th>Name</th>
                   <th>country </th>
                   <th>code </th>
                   <th>type </th>
                   <th>send report </th>
                   <th>action</th>
                    <!-- Add other user fields as needed -->
                  </tr>
                  </thead>
                  <tbody>
                 
                  @foreach ($clients as $client)
                    <tr>       
                            <td>{{ $client->client_name }}</td>
                            <td>{{ $client->country_name }}</td>
                            <td>{{ $client->code }}</td>
                            <td>{{ $client->type_client_name }}</td>
                            <td>
                                <a class="btn btn-primary btn-sm" href="{{route('clients.sendtoclient',$client->id)}}">
                                    <i class="fas fa-file-alt"></i> Send Report
                                </a>
                                <a class="btn btn-success btn-sm" href="{{route('clients.professional-report',$client->id)}}" target="_blank">
                                    <i class="fas fa-chart-line"></i> Professional Report
                                </a>
                            </td>
                            <td class="project-actions text-right">
                            <form action="{{route('clients.delete',$client->id)}}" method="POST">
                            <a class="btn btn-primary btn-sm" href="{{route('clients.edit',$client->id)}}"><i class="fas fa-pencil-alt"></i>Edit</a>
                            <a class="btn btn-info btn-sm" href="{{route('clients.show',$client->id)}}"><i class="fas fa-eye"></i>Show</a>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm" ><i class="fas fa-trash"></i>Delete</button>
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
