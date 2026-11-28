<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Next Procedure Date Report - Dashboard</title>

  @include('litigation::layouts.headerscript')
  
  <style>
    .report-section {
      background: #f8f9fa;
      border-radius: 8px;
      padding: 20px;
      margin-bottom: 25px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .section-title {
      border-bottom: 2px solid #dee2e6;
      padding-bottom: 10px;
      margin-bottom: 20px;
      color: #343a40;
    }
    
    .form-group label {
      font-weight: 600;
      color: #495057;
    }
    
    .date-range-group {
      display: flex;
      gap: 10px;
      align-items: end;
    }
    
    .date-range-group .form-group {
      flex: 1;
    }
    
    .search-group {
      display: flex;
      gap: 10px;
      align-items: end;
    }
    
    .search-group .form-group {
      flex: 1;
    }
    
    .search-group .form-group:first-child {
      flex: 0 0 200px;
    }
  </style>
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

  <div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Next Procedure Date Report</h1>
          </div>
          <div class="col-sm-6">
            <div class="d-flex justify-content-end align-items-center">
              
<!-- Tutorial Button -->
<button class="btn btn-info btn-sm mr-2" onclick="startPageTutorial()" title="Start Page Tutorial">
    <i class="fas fa-graduation-cap mr-1"></i>Page Tutorial
</button>
            </div>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item"><a href="#">Reports</a></li>
              <li class="breadcrumb-item active">Next Procedure Date</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="report-section">
          <h4 class="section-title">
            <i class="fas fa-calendar-alt mr-2"></i>Search Criteria
          </h4>

          <form action="{{ route('litigation.reports.procedure.report') }}" method="GET">
            <div class="row">
              <div class="col-md-12">
                <!-- Basic Filters Row -->
                <div class="row mb-3">
                  <div class="col-md-3">
                    <div class="form-group">
                      <label>Status:</label>
                      <select class="select2" name="methodes" style="width: 100%;">
                        <option value="0" selected>All Statuses</option>
                        @foreach ($methodes as $methode)
                          <option value="{{ $methode->id }}">{{ $methode->_methode_name }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                  
                  <div class="col-md-3">
                    <div class="form-group">
                      <label>Country:</label>
                      <select class="select2" name="countries" style="width: 100%;">
                        <option value="0" selected>All Countries</option>
                        @foreach ($countries as $country)
                          <option value="{{ $country->id }}">{{ $country->name }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                  
                  <div class="col-md-3">
                    <div class="form-group">
                      <label>Client:</label>
                      <select class="select2" name="clients" style="width: 100%;">
                        <option value="0" selected>All Clients</option>
                        @foreach ($clients as $client)
                          <option value="{{ $client->id }}">{{ $client->client_name }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                  
                  <div class="col-md-3">
                    <div class="form-group">
                      <label>Attorney:</label>
                      <select class="select2" name="users" style="width: 100%;">
                        <option value="0" selected>All Attorneys</option>
                        @foreach ($users as $user)
                          <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                </div>
                
                <!-- Procedure Filter Row -->
                <div class="row mb-3">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Procedure Type:</label>
                      <select class="select2" name="procedures" style="width: 100%;">
                        <option value="0" selected>All Procedures</option>
                        @foreach ($procedures as $procedure)
                          <option value="{{ $procedure->id }}">{{ $procedure->procedure_name }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                </div>
                
                <!-- Date Range Filters -->
                <div class="row mb-3">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Next Procedure Date Range: <small class="text-muted">(Leave empty to show all dates)</small></label>
                      <div class="date-range-group">
                        <div class="form-group">
                          <input type="date" class="form-control" name="starts_at" placeholder="Start Date">
                        </div>
                        <div class="form-group">
                          <input type="date" class="form-control" name="ends_at" placeholder="End Date">
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div class="col-md-6">
                    <div class="form-group">
                      <label>Case Creation Date Range: <small class="text-muted">(Leave empty to show all dates)</small></label>
                      <div class="date-range-group">
                        <div class="form-group">
                          <input type="date" class="form-control" name="starts_create_at" placeholder="Start Date">
                        </div>
                        <div class="form-group">
                          <input type="date" class="form-control" name="ends_create_at" placeholder="End Date">
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                
                <!-- Search Functionality -->
                <div class="row mb-3">
                  <div class="col-md-12">
                    <div class="form-group">
                      <label>Search:</label>
                      <div class="search-group">
                        <div class="form-group">
                          <select class="select2" name="type" style="width: 100%;">
                            <option value="1" selected>By Title</option>
                            <option value="2">By AIPT Reference</option>
                            <option value="3">By Case Number</option>
                          </select>
                        </div>
                        <div class="form-group">
                          <input type="search" class="form-control" placeholder="Enter search term..." name="search">
                        </div>
                        <div class="form-group">
                          <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-search mr-2"></i>Generate Report
                          </button>
                          <button type="button" class="btn btn-success btn-lg ml-2" onclick="showAllCases()">
                            <i class="fas fa-list mr-2"></i>Show All Cases
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </form>
        </div>
        
        <!-- Information Section -->
        <div class="report-section">
          <h4 class="section-title">
            <i class="fas fa-info-circle mr-2"></i>Report Information
          </h4>
          <div class="row">
            <div class="col-md-6">
              <div class="alert alert-info">
                <h5><i class="fas fa-lightbulb mr-2"></i>What This Report Shows</h5>
                <ul class="mb-0">
                  <li>All cases with scheduled next procedure dates</li>
                  <li>Cases ordered by procedure date (earliest first)</li>
                  <li>Complete case information and responsible parties</li>
                  <li>Filterable by multiple criteria</li>
                </ul>
              </div>
            </div>
            <div class="col-md-6">
              <div class="alert alert-warning">
                <h5><i class="fas fa-exclamation-triangle mr-2"></i>Important Notes</h5>
                <ul class="mb-0">
                  <li>Only cases with procedure dates are included</li>
                  <li>Use date ranges to focus on specific periods</li>
                  <li>Search functionality supports partial matches</li>
                  <li>Results are paginated for better performance</li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>

  @include('litigation::layouts.footer')
  
  @include('litigation::layouts.footerscript')
  
  <script>
    $(function () {
      // Initialize Select2 Elements
      $('.select2').select2({
        theme: 'bootstrap4',
        placeholder: "Select an option",
        allowClear: true
      });
      
      // Set default date ranges (optional - leave empty to show all dates)
      // Uncomment the lines below if you want to set default date ranges
      /*
      const today = new Date();
      const nextYear = new Date(today.getFullYear() + 1, today.getMonth(), today.getDate());
      
      // Set default procedure date range to next year
      $('input[name="starts_at"]').val(today.toISOString().split('T')[0]);
      $('input[name="ends_at"]').val(nextYear.toISOString().split('T')[0]);
      */
    });
    
    // Function to show all cases (clear all filters)
    function showAllCases() {
      // Clear all form fields
      $('select').val('0').trigger('change');
      $('input[type="date"]').val('');
      $('input[type="search"]').val('');
      
      // Submit the form
      $('form').submit();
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
