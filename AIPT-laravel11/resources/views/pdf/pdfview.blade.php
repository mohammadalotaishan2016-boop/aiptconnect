<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard</title>

<style>
        #myDiv1 {
            display: none;
        }
        #myDiv2 {
            display: none;
        }


        /* Change font color for tags or displayed selected items */
.select2-selection__choice {
    color: blue !important; /* Desired color for tags */
    background-color: lightyellow; /* Optional: Change background color */
}

    </style>

@include('layouts.headerscript')

<!-- Select2 CSS -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/css/select2.min.css" rel="stylesheet" />
<!-- Select2 JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/js/select2.min.js"></script>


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

<h3 class="card-title"> Request Details </h3>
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

@if(session()->has('message'))
<p class="alert alert-danger"> {{ session()->get('message') }}</p>
@endif

<div class="card">
<div class="card-body p-4">
<h5 class="card-title">Add Request</h5>
<br>
<h4>Main Info</h4>
<hr>

<form class="form-group" action="{{route('generatePdf')}}" id="repeaterForm" method="POST" enctype="multipart/form-data" onsubmit="onSubmit()">
@csrf
<div class="form-body mt-4">
<div class="row">
<div class="col-lg-12">
<div class="border border-3 p-4 rounded">
<div class="row">


<div class="col">
<label>the Countries</label>
<select class="form-control select2" style="width: 100%;" id="country" name="country" multiple>
<option  value="">choose </option>
@foreach ($countries as $country)
<option value="{{ $country->id }}">{{ $country->country_name }}</option>
@endforeach 
</select>
</div>
</div>

<hr>


</div>
<hr>
</div>
</div>
</div>
<button class="btn btn-primary btn_submit" type="submit">Submit</button>

<script type="text/javascript">
function onSubmit() {
  $('.btn_submit').attr('disabled', true);
}
</script>

</div>
</div>

</div>
</div>
</form>

</div>
</div>




<br>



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