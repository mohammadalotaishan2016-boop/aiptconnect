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
                        Procedure
                        </th>
                        <th style=>
                        Applicant's Name
                        </th>
                        <th style=>
                        Trademark Name 
                        </th>
                        <th style=>
                        LOGO
                        </th>
                        <th style=>
                        Class
                        </th>
                     
                      
                        <th style=>
                        Reg. No.
                        </th>
                        <th style=>
                        Country
                        </th>
                        <th style=>
                        Client
                        </th>
                        <th style=>
                        Status
                        </th>
                        <th style=>
                        Responsible By
                        </th>
                       
                       
                        <th style="" class="text-center">
                            actions
                        </th>
                      
                    </tr>
                  </thead>
                  <tbody>
               <?php echo 'tetst';  ?>
                  
                  @foreach ($trademarkstkts as $trademarkstkt)
                    <tr>                                          
                        <td>
                            {{ $trademarkstkt->clientref }}
                            <div class="mt-1">
                                @if(isset($trademarkstkt->is_related_to_case) && $trademarkstkt->is_related_to_case == 1)
                                    <span class="badge badge-info" style="background: #17a2b8; color: white; font-size: 0.7rem; padding: 2px 6px;">
                                        <i class="fas fa-link mr-1"></i>Related to Case
                                    </span>
                                @endif
                                @if(isset($trademarkstkt->has_opponent) && $trademarkstkt->has_opponent == 1)
                                    <span class="badge badge-warning" style="background: #ffc107; color: #212529; font-size: 0.7rem; padding: 2px 6px;">
                                        <i class="fas fa-balance-scale mr-1"></i>Has Opponent
                                    </span>
                                @endif
                                @if((!isset($trademarkstkt->is_related_to_case) || $trademarkstkt->is_related_to_case == 0) && 
                                    (!isset($trademarkstkt->has_opponent) || $trademarkstkt->has_opponent == 0))
                                    <span class="badge badge-secondary" style="background: #6c757d; color: white; font-size: 0.7rem; padding: 2px 6px;">
                                        <i class="fas fa-trademark mr-1"></i>Main Trademark
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td>{{ $trademarkstkt->procedure_name }}</td>
                        <td>{{ $trademarkstkt->associate_name }}</td>
                        <td>
                            <strong>{{ $trademarkstkt->trademark_name }}</strong>
                        </td> 
                        <td> <img src="/public/TradeMarksLogo/{{ $trademarkstkt->img_paths }}" width="150px" height="150px"></td>
                        <td>{{ $trademarkstkt->class }}</td>
                        <td>{{ $trademarkstkt->register_no }}</td>
                        <td>{{ $trademarkstkt->country_name }}</td>
                        <td>{{ $trademarkstkt->client_name }}</td>
                        <td style="color:{{ $trademarkstkt->color }}">{{ $trademarkstkt->_methode_name }}</td>
                        <td>{{ $trademarkstkt->name }}</td>
                       
                        <td class="project-actions text-right">
                       
                        <a class="btn btn-info" href="{{ route('trademarkstkts.show',$trademarkstkt->id) }}"> <i class="fas fa-folder"></i>Show</a>
                      
                        </td>
                        <!-- Add other user fields as needed -->
                    </tr>
                @endforeach
              
                  </tbody>
                </table>
                <br>
                <div >
                <div class="d-flex justify-content-center">
                {!! $trademarkstkts->links() !!}  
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