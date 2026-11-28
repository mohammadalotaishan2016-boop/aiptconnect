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

                <h3 class="card-title">upload data</h3>
                
                <!-- Download Sample Excel Button -->
                <div class="alert alert-success">
                  <h5><i class="fas fa-download"></i> Download Sample File</h5>
                  <p><strong>IMPORTANT:</strong> Click the button below to download a properly formatted Excel file:</p>
                  <div class="row">
                    <div class="col-md-6">
                      <a href="{{ url('/sample-products-excel') }}?v=2" class="btn btn-success btn-lg">
                        <i class="fas fa-file-excel"></i> Download Excel File (.xlsx)
                      </a>
                      <p class="small mt-2 text-muted">Real Excel format - ready to upload</p>
                    </div>
                    <div class="col-md-6">
                      <a href="{{ url('/sample-products-csv') }}" class="btn btn-outline-info btn-sm">
                        <i class="fas fa-file-csv"></i> Download CSV (.csv)
                      </a>
                      <p class="small mt-2 text-muted">For reference only - use Excel format for uploading</p>
                    </div>
                  </div>
                  <div class="alert alert-warning mt-2 mb-0">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Note:</strong> Make sure to download the <strong>.xlsx</strong> file, not the CSV!
                  </div>
                </div>
                
              <br>

             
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
                
              <form class="form-group" action="{{ route('recogniser.import') }}" method="POST" enctype="multipart/form-data">
              
                <div class="card-body">
                @csrf
                  
                    <br>
                  
                    <div class="form-group">
                   
                    <div class="col-xs-12 col-sm-12 col-md-12">
                      <div class="form-group">
                          <strong>File path:</strong>
                          <input type="file" name="image" class="form-control" placeholder="image">
                      </div>
                  </div>
                  </div>
            <div class="card-body">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>choose country</label>
                  <?php  $countries  =  DB::table('countries')->get();
                //  DB::select("SELECT countries.id , countries.country_name FROM countries ;"); 
                 // dd(($countries));
                  ?>
                  <select class="form-control select2" style="width: 100%;" name="country">
                    <option selected="selected">choose his country</option>
                    @foreach ($countries as $country)
                    <option value="{{ $country->id }}">{{ $country->country_name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="col-md-6">
           
                <div class="form-group">
                <label>class</label>
                <input type="text" aria-label="" class="form-control" name="class" value="{{ old('class') }}" placeholder="cell number">
                </div>
              </div>
              </div>
            

              <div class="col-md-6">
                <div class="form-group">
                <label>from line </label>
                <input type="text" aria-label="" class="form-control" name="froml" value="{{ old('from') }}" placeholder="from ">
                </div>
              </div>

              <div class="col-md-6">
                <div class="form-group">
                <label>to line</label>
                <input type="text" aria-label="" class="form-control" name="tol" value="{{ old('to') }}" placeholder="to ">
                </div>
              </div>

            </div>
          </div>
         
        </div>
        
        <div class="col-xs-12 col-sm-12 col-md-12 text-center">
      <button type="submit" class="btn btn-primary">import data</button>
        </div>
               
              </form>
            </div> </div> </div> 

            <!-- Excel Format Guide -->
            <div class="card collapsed-card">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-question-circle"></i> Excel File Format Guide</h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-plus"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <p>Your Excel file should follow this format:</p>
                <table class="table table-bordered">
                  <thead>
                    <tr>
                      <th>Column A (id)</th>
                      <th>Column B (en)</th>
                      <th>Column C (number)</th>
                      <th>Column D (ar)</th>
                      <th>Column E (class)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>Empty</td>
                      <td>Product Name in English</td>
                      <td>Product Number (Optional)</td>
                      <td>Product Name in Arabic (Optional)</td>
                      <td>Trademark Class (1-45)</td>
                    </tr>
                    <tr>
                      <td></td>
                      <td>Abrading instruments [hand instruments]</td>
                      <td>AB001</td>
                      <td></td>
                      <td>8</td>
                    </tr>
                  </tbody>
                </table>
                <div class="alert alert-warning mt-3">
                  <strong>Important:</strong> Always select "Saudi Arabia" as the country to get results!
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
