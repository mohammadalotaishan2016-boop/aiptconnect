<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('layouts.headerscript')

  <link rel="stylesheet" href="{{ asset('plugins/summernote/summernote-bs4.min.css') }}">
<script src="{{ asset('plugins/summernote/summernote-bs4.min.js') }}"></script>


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

                <h3 class="card-title">edit Requirments </h3>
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
                
              <form class="form-group" action="{{route('requirments.update',$requirments->id)}}" method="POST" enctype="multipart/form-data" onsubmit="onSubmit()">
                @csrf
                @method('PUT')
                <div class="card-body">
              
                  <div class="row g-3 align-items-center">
                  <span class="input-group-text">the Requirment</span>
                    <div class="input-group">
                    
                    <textarea id="summernote" name="Requirements">{!! $requirments->Requirements !!}</textarea><br>

                    <script>
                        $(document).ready(function() {
                            $('#summernote').summernote({
                                height: 300, // Set editor height
                                width: 600, 
                            });
                        });
                    </script>
   
                  </div>
                  </div> 
                    <br><br>
                  
                     
                    <div class="card-body">
            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label>procedure</label>
                  <select class="form-control select2" style="width: 100%;" name="procedure_id">
                    <option selected="selected">choose the procedure</option>

                
                      @foreach ($procedures as $procedure)
                      <option value="{{ $procedure->id }}" <?php if($procedure->id == $requirments->procedure_id ) { echo 'selected="selected"'; } ?>> {{ $procedure->procedure_name }}</option>
                      @endforeach
                  </select>
                </div>
                <div class="form-group">
                  <label>country</label>
                  <select class="form-control select2" style="width: 100%;" name="country_id">
                    <option selected="selected">choose the country</option>
                    @foreach ($countries as $country)
                    <option value="{{ $country->id }}" <?php if($country->id == $requirments->country_id ) { echo 'selected="selected"'; } ?>> {{ $country->country_name }}</option>

                   
                    @endforeach
                  </select>
                </div>
              </div>
         
        </div>
            

                  <div class="col-xs-12 col-sm-12 col-md-12 text-center">
                  <button class="btn btn-primary btn_submit" type="submit">Submit</button>
                <script type="text/javascript">
                function onSubmit() {
                  $('.btn_submit').attr('disabled', true);
                }
                </script>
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
