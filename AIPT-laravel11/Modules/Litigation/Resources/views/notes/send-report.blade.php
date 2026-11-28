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

                <h3 class="card-title">Report of  Client {{$client[0]->client_name}}</h3>
              <br>  <br>  <br>

             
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


              <div class="container">
              <div class="row justify-content-center">
              <div class="col-md-8">
                  <?php  //dd($procedures); ?>

                    <form action="{{ route('clients.sendtoclientaction') }}" method="POST">
                        @csrf
                 
                 <div class="row g-3 align-items-center">
                    <div class="input-group">
                 
                    <input type="hidden" aria-label="First name" class="form-control" name="name" value="{{$client[0]->id}}" placeholder="client name">
                    </div>
                  </div> 
                <div class="row">
                    <div class="col-md-10 offset-md-1">
                        <div class="row">
                          <div class="col-3">
                              <div class="form-group">
                                      <label>Procedures:</label>
                                      <select class="select2" name="procedures" style="width: 100%;">
                                      <option value="0" selected>choose</option>
                                      @foreach ($procedures as $procedure)
                                      <option value="{{ $procedure->id }}">{{ $procedure->procedure_name }}</option>
                                      @endforeach
                                      </select>
                                  </div>
                            </div>
                            <div class="col-3">
                            <div class="form-group">
                                    <label>Status:</label>
                                    <select class="select2" name="methodes" style="width: 100%;">
                                    <option value="0" selected>choose</option>
                                    @foreach ($methodes as $methode)
                                        <option value="{{ $methode->id }}">{{ $methode->_methode_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                             <div class="col-3">
                                <div class="form-group">
                                    <label>associates:</label>
                                    <select class="select2" name="associates" style="width: 100%;">
                                    <option value="0" selected>choose</option>
                                    @foreach ($associates as $associate)
                                        <option value="{{ $associate->id }}">{{ $associate->associate_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                             <div class="col-3">
                                <div class="form-group">
                                    <label>countries :</label>
                                    <select class="select2" name="countries" style="width: 100%;">
                                    <option value="0" selected>choose</option>
                                        @foreach ($countries as $country)
                                        <option value="{{ $country->id }}">{{ $country->country_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                             
                             <div class="col-3">
                                <div class="form-group">
                                    <label>Users :</label>
                                    <select class="select2" name="users" style="width: 100%;">
                                    <option value="0" selected>choose</option>
                                      @foreach ($users as $user)
                                      <option value="{{ $user->id }}">{{ $user->username }}</option>
                                      @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="form-group">
                                    <label>applicants:</label>
                                    <select class="select2" name="applicant" style="width: 100%;">
                                    <option value="0" selected>choose</option>
                                    @foreach ($applicants as $applicant)
                                    <option value="{{ $applicant->id }}">{{ $applicant->name}}</option>
                                    @endforeach
                                    </select>
                                </div>
                            </div>
                            
                        </div>
                        
                        <div class="form-group">
                              <label>Range of filing date:</label>
                          <div class='input-group date' id='datetimepicker'>
                          <input type='date' class="form-control" name="starts_at" />
                          <input type='date' class="form-control" name="ends_at"/>
                          <span class="input-group-addon">
                            <span class="glyphicon glyphicon-calendar"></span>
                          </span>
                          </div>
                        </div>
                        
                        <div class="form-group">
                               <label>Range of Creation date:</label>
                          <div class='input-group date' id='datetimepicker'>
                          <input type='date' class="form-control" name="starts_create_at" />
                          <input type='date' class="form-control" name="ends_create_at"/>
                          <span class="input-group-addon">
                            <span class="glyphicon glyphicon-calendar"></span>
                          </span>
                          </div>
                        </div>

                        <div class="form-group">
                               <label>dates (will be shown for client in report):</label>
                          <div class='input-group date' id='datetimepicker'>
                          <input type='date' class="form-control" name="starts_from" />
                          <input type='date' class="form-control" name="ends_to"/>
                          <span class="input-group-addon">
                            <span class="glyphicon glyphicon-calendar"></span>
                          </span>
                          </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="input-group input-group-lg">
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-lg btn-default">
                                        <i class="fa fa-search"></i>Excute
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            
            </div> </div> </div> 










          
     

            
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
