<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('litigation::layouts.headerscript')

 

</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('litigation::layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')


  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Dashboard</h1>
          </div>
          <div class="col-sm-6">
            <div class="d-flex justify-content-end align-items-center">
              
<!-- Tutorial Button -->
<button class="btn btn-info btn-sm mr-2" onclick="startPageTutorial()" title="Start Page Tutorial">
    <i class="fas fa-graduation-cap mr-1"></i>Page Tutorial
</button>
            </div>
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

   
        <h2>tickets</h2> 

        @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p>{{ $message }}</p>
        </div>
        @endif
        
      
               <!-- /.card-header -->
              <div class="card-body">
                
                <table id="example1" class="table table-bordered table-striped">
                  <thead>
                    <tr>
                      <th style=>
                        type
                        </th>
                        <th style=>
                        name
                        </th>
                        <th style=>
                        email
                        </th>
                        <th style=>
                        phone 
                        </th>
                        <th style=>
                        subject
                        </th>
                        <th style=>
                        Assigned to 
                        </th>
                        <th style=>
                       Status
                        </th>
                     
                        <th style=>
                        created at
                        </th>
                        <th style="" class="text-center">
                            actions
                        </th>
                      
                    </tr>
                  </thead>
                  <tbody>
               <?php   ?>
                  
                  @foreach ($requests as $request)
                    <tr>                                          
                        <td>{{ $request->type }}</td>
                        <td>{{ $request->name }}</td>
                        <td>{{ $request->email }}</td>
                        <td>{{ $request->phone }}</td>
                        <td>{{ $request->subject }}</td>
                        <td>{{ $request->added_by }}</td>
                        <td>
                          @if(($request->response))
                          <a class="btn btn-primary" href="#">responded</a>
                          @else
                          <a class="btn btn-danger" href="#">not responded</a>
                          @endif
                        </td>
                        <td>{{ $request->created_at }}</td>
                        <td class="project-actions text-right">
                        <a class="btn btn-info" href="{{ route('patents.requests.show',$request->id) }}"> <i class="fas fa-folder"></i>Show</a>
                        </td>
                        <!-- Add other user fields as needed -->
                    </tr>
                @endforeach
                  </tbody>
                </table>
                <br>
                <div >
                <div class="d-flex justify-content-center">
            
                </div>
                </div>
                
            <div >
         
            
            </div>

              </div>
              <!-- /.card-body -->
          
                    
   
          
      <!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>

  @include('litigation::layouts.footer')
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('litigation::layouts.footerscript')




<script>
  $(function () {
    $("#example1").DataTable({
      "responsive": true, "lengthChange": false, "autoWidth": false,
      "buttons": ["copy", "csv", "excel", "pdf", "print"]
    }).buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
    $('#example2').DataTable({
      "paging": false,
      "lengthChange": false,
      "searching": false,
      "ordering": true,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
  });
</script>





    

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

<script>
// Page-specific tutorial steps
function startPageTutorial() {
    const steps = [
        {
            selector: '.dataTables_wrapper',
            title: 'Data Table',
            description: 'This table shows your data. You can sort columns, search, and filter records here.'
        },
        {
            selector: '.btn-primary',
            title: 'Primary Action',
            description: 'Click this button to perform the main action on this page.'
        },
        {
            selector: '.card-body',
            title: 'Content Area',
            description: 'This is the main content area where you can view and manage your data.'
        }
    ];
    
    startTutorial(steps);
}
</script>
</body>
</html>



