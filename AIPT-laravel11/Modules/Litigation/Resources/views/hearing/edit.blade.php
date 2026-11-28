<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Hearing</title>

<style>
  .hearing-hero {
    background: linear-gradient(135deg, #3f2b96 0%, #a8c0ff 100%);
    border-radius: 18px;
    color: #ffffff;
    padding: 28px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
  }

  .hearing-hero::after {
    content: "";
    position: absolute;
    top: -60px;
    right: -60px;
    width: 180px;
    height: 180px;
    background: rgba(255,255,255,0.15);
    border-radius: 50%;
  }

  .hearing-hero h2 {
    font-size: 26px;
    font-weight: 600;
    margin-bottom: 6px;
  }

  .hearing-hero p {
    margin-bottom: 0;
    opacity: 0.9;
  }

  .hero-actions .btn {
    border-radius: 25px;
    padding: 10px 20px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.15);
  }

  .stat-card {
    border-radius: 16px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }

  .stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 18px 30px rgba(0,0,0,0.12);
  }

  .stat-card .value {
    font-size: 28px;
    font-weight: 600;
  }

  .form-section {
    border-radius: 16px;
    border: 1px solid #e9ecef;
    padding: 24px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.05);
  }

  .form-group label {
    font-weight: 600;
  }

  #notesCounter {
    font-size: 12px;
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
<h1 class="m-0">Edit Hearing</h1>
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

<div class="hearing-hero d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
  <div class="mb-3 mb-md-0">
    <h2>Edit Court Hearing</h2>
    <p>Update the scheduled hearing details and keep the team informed.</p>
  </div>
  <div class="hero-actions">
    <a href="{{ route('litigation.hearing.index', $hearing[0]->case_id) }}" class="btn btn-light text-primary mr-2">
      <i class="fas fa-list mr-1"></i>All Hearings
    </a>
    <a href="{{ route('litigation.cases.edit', $hearing[0]->case_id) }}" class="btn btn-outline-light">
      <i class="fas fa-folder-open mr-1"></i>View Case
    </a>
  </div>
</div>

<div class="row mb-4">
  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="card stat-card border-0 h-100">
      <div class="card-body">
        <span class="text-uppercase text-muted small">Hearing Date</span>
        <div class="value mt-2">{{ \Carbon\Carbon::parse($hearing[0]->hearing_date)->format('M d, Y g:i A') }}</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="card stat-card border-0 h-100">
      <div class="card-body">
        <span class="text-uppercase text-muted small">Court</span>
        <div class="value mt-2">{{ $hearing[0]->court_name ?? 'N/A' }}</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="card stat-card border-0 h-100">
      <div class="card-body">
        <span class="text-uppercase text-muted small">Judge</span>
        <div class="value mt-2">{{ $hearing[0]->judge_name ?? 'N/A' }}</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3 mb-3">
    <div class="card stat-card border-0 h-100">
      <div class="card-body">
        <span class="text-uppercase text-muted small">Status</span>
        <div class="value mt-2">{{ $hearing[0]->status }}</div>
      </div>
    </div>
  </div>
</div>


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

<div class="card border-0">
<div class="card-body">

<form action="{{route('litigation.hearing.update',$hearing[0]->id)}}" method="POST" class="form" onsubmit="onSubmit()">
 @csrf
 @method('PUT')
<input type="hidden" value="{{ $hearing[0]->case_id }}" name="id">

<div class="form-section">
  <div class="row">
    <div class="col-md-6">
      <div class="form-group">
        <label for="court_name">Court Name</label>
        <input type="text" id="court_name" name="court_name" class="form-control" value="{{ $hearing[0]->court_name }}" required>
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label for="hearing_status">Status</label>
        <select id="hearing_status" name="type" class="form-control" required>
          <option value="">Choose status</option>
          <option value="Scheduled" @selected('Scheduled' == $hearing[0]->status)>Scheduled</option>
          <option value="Completed" @selected('Completed' == $hearing[0]->status)>Completed</option>
          <option value="Rescheduled" @selected('Rescheduled' == $hearing[0]->status)>Rescheduled</option>
          <option value="Cancelled" @selected('Cancelled' == $hearing[0]->status)>Cancelled</option>
        </select>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="form-group">
        <label for="judge_name">Hearing / Judge Reference</label>
        <input type="text" id="judge_name" name="judge_name" class="form-control" placeholder="Enter hearing number or judge name" value="{{ $hearing[0]->judge_name }}">
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label for="hearing_date">Hearing Date & Time</label>
        <input type="datetime-local" id="hearing_date" name="hearing_date" class="form-control" value="{{ old('hearing_date', \Carbon\Carbon::parse($hearing[0]->hearing_date)->format('Y-m-d\TH:i')) }}" required>
      </div>
    </div>
  </div>

  <div class="form-group">
    <label for="notes">Hearing Notes</label>
    <textarea class="form-control" id="notes" name="notes" rows="5" placeholder="State next steps, required documents, or key observations...">{{ $hearing[0]->notes }}</textarea>
    <div class="d-flex justify-content-between mt-1 text-muted" id="notesCounter">
      <span><i class="fas fa-info-circle mr-1"></i>Keep notes concise and actionable.</span>
      <span id="notesCount">0</span>
    </div>
  </div>

  <div class="d-flex justify-content-between">
    <a href="{{ route('litigation.hearing.index', $hearing[0]->case_id) }}" class="btn btn-light">
      <i class="fas fa-arrow-left mr-1"></i>Cancel
    </a>
    <button class="btn btn-primary" type="submit">
      <i class="fas fa-save mr-1"></i>Save Changes
    </button>
  </div>
</div>
</form>
 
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
  $('.select2').select2();
  $('.select2bs4').select2({ theme: 'bootstrap4' });

  var notesField = document.getElementById('notes');
  var notesCount = document.getElementById('notesCount');
  if (notesField && notesCount) {
    var updateCount = function () {
      notesCount.textContent = notesField.value.length + ' characters';
    };
    notesField.addEventListener('input', updateCount);
    updateCount();
  }
});

function onSubmit() {
  // placeholder if we need to lock the button later
}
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
