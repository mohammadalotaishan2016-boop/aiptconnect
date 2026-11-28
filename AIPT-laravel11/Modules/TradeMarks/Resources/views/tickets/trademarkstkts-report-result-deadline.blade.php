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
  @include('trademarks::layouts.sidebar')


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

   
        <h2>TradeMarks</h2> 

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
                        Reference
                        </th>
                      
                        <th style=>
                        Trademark Name 
                        </th>
                        <th style=>
                        Status 
                        </th>
                        <th style=>
                        LOGO
                        </th>
                        <th style=>
                        Notification about 
                        </th>
                        <th style="" class="text-center">
                            actions
                        </th>
                      
                    </tr>
                  </thead>
                  <tbody>


                      

                  @foreach ($items->sortBy('date') as $brachedMessage)
                                               
                  @if($brachedMessage->methode_id == $brachedMessage->apname)   
                        <tr>
                            <td>{{ $brachedMessage->aiptref }}</td>
                            <td>{{ $brachedMessage->trademark_name }}</td>
                            <?php $methode = DB::table('methodes')->where('methodes.id','=',$brachedMessage->methode_id)->select('_methode_name','color')->get();?>
                            <td>{{ $methode[0]->_methode_name }}</td>
                            <td> <img src="/public/TradeMarksLogo/{{ $brachedMessage->img_paths }}" width="150px" height="150px"></td>
                            <td>Deadline for status {{ $methode[0]->_methode_name }} at {{ $brachedMessage->date }}</td>
                            <td class="project-actions text-right">
                            <a class="btn btn-info" href="{{ route('trademarkstkts.show', $brachedMessage->id) }}"> <i class="fas fa-folder"></i>Show</a>
                              <br>
                            </td>
                            <!-- Add other user fields as needed -->
                        </tr>
                    @endif
                        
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





    
</body>
</html>



