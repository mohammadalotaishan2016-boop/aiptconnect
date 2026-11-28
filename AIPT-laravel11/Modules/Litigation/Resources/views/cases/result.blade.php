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
        <div class="container-fluid">
            <h2 class="text-center display-4">Result of  Search</h2>
            
        </div>
   
      
    
        <form class="form-group" action="{{route('trademarkstkts.excel')}}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('POST')
              @foreach ($tkts as $tkt)
              <input type="hidden" aria-label="First name" class="form-control" name="fname[]"  value="{{ $tkt->id }}" placeholder="">
                  @endforeach
              <div class="col-xs-12 col-sm-12 col-md-12 text-center">
                <button type="submit" class="btn btn-primary">Export to Excel</button>
                 </div>
        </form>
        @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p>{{ $message }}</p>
        </div>
        @endif
       
               <!-- /.card-header -->
              <div class="card-body" id="test">
                
         
                <table id="example1" class="table table-bordered table-striped">
                  <thead>
                    <tr>
                      <th style=>
                        AIPTRef
                        </th>
                        <th style=>
                        Procedure
                        </th>
                         <th style=>
                        Applicant's Name
                        </th>
                        <th style=>
                        Associate
                        </th>
                        <th style=>
                        Country
                        </th>
                        <th style=>
                        Clients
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
               <?php   ?>
                  
                  @foreach ($tkts as $tkt)
                    <tr>                                          
                                                
                    <td>{{ $tkt->aiptref }}</td>
                    <td>
                      <?php $procedure = DB::table('pt_procedures')->where('pt_procedures.id','=',$tkt->procedure_id)->select('procedure_name')->get();?>
                      {{ $procedure[0]->procedure_name }}
                    </td>
                    <td>
                      <?php $applicant = DB::table('pt_applicants')->where('pt_applicants.id','=',$tkt->applicant_id)->select('name')->get();  ?>
                      {{ $applicant[0]->name }}
                    </td>
                    <td>
                      <?php $associate = DB::table('pt_associates')->where('pt_associates.id','=',$tkt->associate_id)->select('associate_name')->get();?>
                      {{ $associate[0]->associate_name }}
                    </td>
                    <td>
                      <?php $country = DB::table('pt_countries')->where('pt_countries.id','=',$tkt->country_id)->select('name')->get();?>
                      {{ $country[0]->name }}
                    </td>
                    <td>
                    <?php $client = DB::table('pt_clients')->where('pt_clients.id','=',$tkt->client_id)->select('client_name')->get();?>
                      {{ $client[0]->client_name }}
                    </td>

                    <?php $user = DB::table('users')->where('users.id','=',$tkt->assigned_to)->select('name')->get();?>
                    <td>
                       {{ $user[0]->name }}
                    </td>
                    <td>
                    <a class="btn btn-info" href="{{ route('patent.applications.show',$tkt->id) }}"> <i class="fas fa-folder"></i>Show</a>
                    </td>
               
                  </tr>
                
                  @endforeach
              
                  </tbody>
                </table>
                <br>
                <div >
               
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

</script>

<script>
    $(function () {
    //Initialize Select2 Elements
    $('.select2').select2()

    //Initialize Select2 Elements
    $('.select2bs4').select2({
      theme: 'bootstrap4'
    })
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
