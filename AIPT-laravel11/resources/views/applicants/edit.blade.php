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

                <h3 class="card-title">Edit Applicant </h3>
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
                
              <form class="form-group" action="{{route('applicants.update',$applicant->id)}}" method="POST" enctype="multipart/form-data" onsubmit="onSubmit()">
                <div class="card-body">
                @csrf 

                @method('PUT')

                  @can('access-to-applicants')
                  <div class="row g-3 align-items-center mb-2">
                    <div class="input-group">
                    <span class="input-group-text">Name (English)</span>
                    <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $applicant->name_en ?? $applicant->name) }}" placeholder="Applicant name in English" required>
                    </div>
                  </div>
                  <div class="row g-3 align-items-center mb-2">
                    <div class="input-group">
                    <span class="input-group-text">Name (Arabic)</span>
                    <input type="text" class="form-control" name="name_ar" value="{{ old('name_ar', $applicant->name_ar) }}" placeholder="اسم مقدم الطلب بالعربية" dir="rtl">
                    </div>
                  </div>
                  <div class="row g-3 align-items-center mb-2">
                    <div class="input-group">
                    <span class="input-group-text">Address (English)</span>
                    <textarea class="form-control" name="address_en" rows="2" placeholder="Address in English">{{ old('address_en', $applicant->address_en) }}</textarea>
                    </div>
                  </div>
                  <div class="row g-3 align-items-center mb-2">
                    <div class="input-group">
                    <span class="input-group-text">Address (Arabic)</span>
                    <textarea class="form-control" name="address_ar" rows="2" placeholder="العنوان بالعربية" dir="rtl">{{ old('address_ar', $applicant->address_ar) }}</textarea>
                    </div>
                  </div>
                  @else
                  <div class="row g-3 align-items-center">
                    <div class="input-group">
                    <span class="input-group-text">code</span>
                    <input type="text" class="form-control" value="{{ $applicant->code ?? '' }}" disabled>
                    </div>
                  </div>
                  @endcan 
                    <br><br>
                  
                    <div class="card-body">
                    <div class="row">
                      <div class="col-md-4">
                        <div class="form-group">
                          <label>his country</label>
                          <select class="form-control select2" style="width: 100%;" name="country_id">
                            <option selected="selected">choose his country</option>
                            @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @if($country->id == $applicant->country_id) selected='selected' @endif >{{ $country->country_name }}</option>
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
