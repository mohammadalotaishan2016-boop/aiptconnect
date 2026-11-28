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

        #myDiv3 {
            display: none;
        }
        #myDiv4 {
            display: none;
        }


        /* Change font color for tags or displayed selected items */
.select2-selection__choice {
    color: blue !important; /* Desired color for tags */
    background-color: lightyellow; /* Optional: Change background color */
}

    </style>

@include('litigation::layouts.headerscript')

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

<h3 class="card-title">   Details </h3>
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
<div class="d-flex justify-content-between align-items-center">
<h5 class="card-title mb-0">Add Hearing Court Details</h5>
<a href="{{ route('litigation.cases.edit', $id) }}" class="btn btn-outline-primary btn-sm" title="View case details">
<i class="fas fa-external-link-alt mr-1"></i>Back to Case
</a>
</div>
<br>
 
<hr>


<form class="form-group" action="{{route('litigation.hearing.store')}}" id="repeaterForm" method="POST" enctype="multipart/form-data" onsubmit="onSubmit()">
@csrf
<div class="form-body mt-4">
<div class="row">
<div class="col-lg-12">
<div class="border border-3 p-4 rounded">
<div class="row">


<input type="hidden" value="{{ $id }}" name="id">


<div class="col">
<div class="mb-3">
<label for="inputProductDescription" class="form-label">court name:</label>
<input type="text" placeholder="Please Input AIPT Reference" name="court_name" required="" class="form-control" id="inputProductTitle" value="{{ old('court_name') }}" >                                        
</div>
</div>

<div class="col">
<div class="mb-3">
<label for="exampleFormControlSelect1"> status  :</label>
<select class="form-control" id="exampleFormControlSelect1" name="type">
<option  value="">choose type of request</option>
<option value="Scheduled">Scheduled</option>
<option value="Completed">Completed</option>
<option value="Rescheduled">Rescheduled</option>
<option value="Cancelled">Cancelled</option>
</select>
</div>
</div>

<div class="col">
<div class="mb-3">
<label for="inputProductTitle" class="form-label">Hearing No.  </label>
<input type="text" placeholder="Please Input n/a if theres is no Case Number no." name="judge_name" class="form-control" value="{{ old('judge_name') }}" id="inputProductclientref">
</div>
</div>
 

</div>

<div class="row">
 
 

<div class="col">
<div class="mb-3">
<label for="exampleFormControlSelect1">hearin Date:</label>
<input type="date" value="" placeholder="Please Input n/a if there is Filing Date yet  " class="form-control" value="{{ old('hearing_date') }}" name="hearing_date" id="inputProductTitle">
</div>
</div>


</div>

<div class="form-floating">
<label for="floatingTextarea2">notes</label>
  <textarea class="form-control" placeholder="Leave a description here" name="notes" id="floatingTextarea2" style="height: 200px"></textarea>

</div>




</div>

 
 
</div>
</div>

</div>

<br>
<br>
<button class="btn btn-primary btn_submit" type="submit">Submit</button>
<script type="text/javascript">
function onSubmit() {
 // $('.btn_submit').attr('disabled', true);
}
</script>
</div>
</div>
 
</div>
</div>
</div>

</div>




</div>
</div>

</div>
</div>
</form>

</div>
</div>
 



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
