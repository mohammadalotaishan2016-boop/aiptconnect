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

                <h3 class="card-title">Create TradeMarke Notification </h3>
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

              @if ($message = Session::get('success'))
              <div class="alert alert-success">
                  <p>{{ $message }}</p>
              </div>
              @endif

              <div class="container">
              <div class="row justify-content-center">
              <div class="col-md-8">
                
              <form class="form-group" action="{{route('notifications.store')}}" method="POST" enctype="multipart/form-data">
                <div class="card-body">
                @csrf
                  <div class="row g-3 align-items-center">
                    <div class="input-group">
                    <span class="input-group-text">Title</span>
                    <input type="text" aria-label="First name" class="form-control" name="Title"  value="{{ old('Title') }}" placeholder="Title ">
                    
                    </div>
                  </div>
                    <br><br>
                  <div class="row g-3 align-items-center">
                    <div class="input-group">
                    <span class="input-group-text">discription</span>
                    <br>
                    <input type="text" aria-label="First name" class="form-control" name="discription"  value="{{ old('discription') }}" placeholder="discription ">
                    </div>
                  </div>

                    <br>
                  
                  
                    <div class="card-body">
                    <div class="row">
                      <div class="col-md-4">
                        <div class="form-group">
                          <label>reminding  date</label>
                          <input type="date" aria-label="First name" class="form-control" name="date"  value="{{ old('date') }}" >
                        </div>
                      </div>
                    
                      <div class="col-md-4" style= " display: none;"> 
                        <div class="form-group">
                          <label>choose the related Trademark</label>
                          <select class="form-control select2" style="width: 100%;" name="trademarks" >
                            <option selected="selected"></option>
                                <?php //dd($methodes); ?> 
                            @foreach ($trade_mark_tickets as $trade_mark_ticket)
                            <option value="{{ $trade_mark_ticket->id }}" @if($trade_mark_ticket->id == $id) selected='selected' @endif>{{ $trade_mark_ticket->trademark_name }}</option>
                            @endforeach
                          </select>
                        </div>
                      </div>
                      <input type="hidden" aria-label="First name" class="form-control" name="id"  value="{{ $id }}" >

              
            </div>
          </div>
         
        </div>
                  

              

                  <div class="col-xs-12 col-sm-12 col-md-12 text-center">
                <button type="submit" class="btn btn-primary">Submit</button>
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
</body>
</html>
