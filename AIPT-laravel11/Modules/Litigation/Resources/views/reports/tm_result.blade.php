<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trademark Search Results - Litigation</title>

  @include('litigation::layouts.headerscript')

  <style>
    /* Modern Design System */
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%);
      --danger-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --tm-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    /* Page Header */
    .page-header {
      background: var(--tm-gradient);
      color: white;
      padding: 2rem 0;
      margin-bottom: 2rem;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
    }

    .page-header h1 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }

    .breadcrumb-modern {
      background: rgba(255, 255, 255, 0.2);
      border-radius: 30px;
      padding: 0.5rem 1rem;
      margin-bottom: 0;
    }

    .breadcrumb-modern .breadcrumb-item a {
      color: white;
      text-decoration: none;
      font-weight: 500;
    }

    .breadcrumb-modern .breadcrumb-item.active {
      color: rgba(255, 255, 255, 0.8);
    }

    /* Results Summary */
    .results-summary {
      background: white;
      border-radius: 15px;
      padding: 2rem;
      margin-bottom: 2rem;
      box-shadow: var(--card-shadow);
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 1.5rem;
    }

    .results-info {
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .results-icon {
      width: 60px;
      height: 60px;
      background: var(--tm-gradient);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.75rem;
      color: white;
      box-shadow: 0 5px 15px rgba(245, 87, 108, 0.3);
    }

    .results-text h3 {
      font-size: 1.5rem;
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 0.25rem;
    }

    .results-text p {
      color: #6c757d;
      margin: 0;
      font-size: 0.95rem;
    }

    .results-count {
      background: var(--tm-gradient);
      color: white;
      padding: 1rem 2rem;
      border-radius: 12px;
      font-size: 2rem;
      font-weight: 800;
      box-shadow: 0 5px 15px rgba(245, 87, 108, 0.3);
    }

    /* Alert Styling */
    .alert-modern {
      border: none;
      border-radius: 15px;
      padding: 1.5rem;
      margin-bottom: 2rem;
      box-shadow: var(--card-shadow);
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .alert-success-modern {
      background: linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%);
      color: #155724;
    }

    .alert-modern i {
      font-size: 1.5rem;
    }

    /* Action Buttons */
    .action-buttons {
      display: flex;
      gap: 1rem;
      flex-wrap: wrap;
    }

    .btn-modern {
      padding: 0.75rem 1.5rem;
      border-radius: 10px;
      font-weight: 600;
      border: none;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      position: relative;
      overflow: hidden;
      text-decoration: none;
    }

    .btn-modern::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: rgba(255, 255, 255, 0.2);
      transition: left 0.3s ease;
    }

    .btn-modern:hover::before {
      left: 100%;
    }

    .btn-modern:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }

    .btn-export {
      background: var(--success-gradient);
      color: white;
    }

    .btn-back {
      background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
      color: white;
    }

    /* Table Card */
    .table-card {
      background: white;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
      overflow: hidden;
      margin-bottom: 2rem;
    }

    .table-card-header {
      background: white;
      border-bottom: 2px solid #f1f5f9;
      padding: 1.5rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    /* DataTable Styling */
    table.dataTable thead th {
      background: var(--tm-gradient);
      color: white;
      font-weight: 700;
      border: none;
      padding: 1rem;
      font-size: 0.9rem;
    }

    table.dataTable tbody tr {
      transition: all 0.2s ease;
    }

    table.dataTable tbody tr:hover {
      background: rgba(245, 87, 108, 0.05);
      transform: scale(1.002);
    }

    table.dataTable tbody td {
      vertical-align: middle;
      padding: 0.875rem;
    }

    /* TM Logo Styling */
    .tm-logo-wrapper {
      width: 80px;
      height: 80px;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
      border: 3px solid white;
      background: #f8f9fa;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .tm-logo-wrapper img {
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
    }

    /* Status Badge */
    .status-badge {
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.875rem;
      display: inline-block;
      color: white;
    }

    /* Reference Badge */
    .ref-badge {
      background: var(--primary-gradient);
      color: white;
      padding: 0.35rem 0.85rem;
      border-radius: 8px;
      font-weight: 700;
      font-family: 'Courier New', monospace;
      font-size: 0.85rem;
    }

    /* Class Badge */
    .class-badge {
      background: var(--success-gradient);
      color: white;
      padding: 0.35rem 0.85rem;
      border-radius: 8px;
      font-weight: 700;
      font-size: 0.85rem;
    }

    /* Export Buttons */
    .dt-buttons .dt-button {
      background: var(--success-gradient) !important;
      color: white !important;
      border: none !important;
      border-radius: 8px !important;
      padding: 0.5rem 1rem !important;
      margin-right: 0.5rem !important;
      font-weight: 600 !important;
      transition: all 0.3s ease !important;
    }

    .dt-buttons .dt-button:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    /* Pagination Styling */
    .pagination {
      display: flex;
      gap: 0.5rem;
    }

    .pagination .page-link {
      border-radius: 8px;
      border: 2px solid #e2e8f0;
      color: #f5576c;
      padding: 0.5rem 1rem;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .pagination .page-link:hover {
      background: var(--tm-gradient);
      color: white;
      border-color: transparent;
      transform: translateY(-2px);
    }

    .pagination .page-item.active .page-link {
      background: var(--tm-gradient);
      border-color: transparent;
      box-shadow: 0 5px 15px rgba(245, 87, 108, 0.3);
    }

    /* Responsive */
    @media (max-width: 768px) {
      .results-summary {
        flex-direction: column;
        text-align: center;
      }

      .action-buttons {
        width: 100%;
      }

      .btn-modern {
        width: 100%;
        justify-content: center;
      }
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

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Page Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-6">
              <h1>
                <i class="fas fa-trademark mr-2"></i>
                Search Results
              </h1>
              @php
                $countryList = is_array($countries) 
                    ? $countries 
                    : ($countries ? array_map('trim', explode(',', $countries)) : []);

                $formattedCountries = \Illuminate\Support\Arr::join(array_filter($countryList), ', ', ' and ');
              @endphp
              <p class="mb-0 mt-2">
                  Found <strong>{{ number_format($count) }}</strong> {{ \Illuminate\Support\Str::plural('trademark', $count) }}{{ $formattedCountries ? ' in ' . $formattedCountries : '' }} {{ $tmClass ? ' (class ' . $tmClass . ')' : '' }}
              </p>

            </div>
            <div class="col-md-6 text-right">
              <button class="btn btn-light btn-modern mb-2" onclick="startPageTutorial()" title="Start Page Tutorial">
                <i class="fas fa-graduation-cap"></i>
                Tutorial
              </button>
              <ol class="breadcrumb breadcrumb-modern float-right mb-0">
                <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('litigation.reports.tmsearch.request_report') }}">TM Search</a></li>
                <li class="breadcrumb-item active">Results</li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Alert Messages -->
        @if ($message = Session::get('success'))
          <div class="alert-modern alert-success-modern">
            <i class="fas fa-check-circle"></i>
            <div>
              <strong>Success!</strong>
              <p class="mb-0">{{ $message }}</p>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="position: absolute; right: 1rem; top: 1rem;">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <!-- Results Summary -->
        <div class="results-summary">
          <div class="results-info">
            <div class="results-icon">
              <i class="fas fa-check-circle"></i>
            </div>
            <div class="results-text">
              <h3>Search Complete</h3>
              <p class="mb-0 mt-2">
                  Found <strong>{{ number_format($count) }}</strong> {{ \Illuminate\Support\Str::plural('trademark', $count) }}{{ $formattedCountries ? ' in ' . $formattedCountries : '' }} {{ $tmClass ? ' (class ' . $tmClass . ')' : '' }}
              </p>
            </div>
          </div>
          
          <div class="results-count">
            {{ $count }}
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons mb-4">
          <a href="{{ route('litigation.reports.tmsearch.request_report') }}" class="btn-modern btn-back">
            <i class="fas fa-arrow-left"></i>
            New Search
          </a>

          <!-- Export to Excel Form -->
          <form action="{{ route('trademarkstkts.excel') }}" method="POST" style="display: inline;">
            @csrf
            @foreach ($ids as $trademarkstkt)
              <input type="hidden" name="fname[]" value="{{ $trademarkstkt->id }}">
            @endforeach
            <button type="submit" class="btn-modern btn-export">
              <i class="fas fa-file-excel"></i>
              Export to Excel
            </button>
          </form>
        </div>

        <!-- Results Table -->
        <div class="table-card">
          <div class="table-card-header">
            <h3 class="mb-0">
              <i class="fas fa-list mr-2"></i>
              Trademark Results
            </h3>
          </div>

          <div class="card-body">
            <table id="tmResultsTable" class="table table-bordered table-hover">
              <thead>
                <tr>
                  <th>Reference</th>
                  <th>Procedure</th>
                  <th>Applicant</th>
                  <th>Associate</th>
                  <th>TM Name</th>
                  <th>Logo</th>
                  <th>Class</th>
                  <th>Filing No.</th>
                  <th>Filing Date</th>
                  <th>Renewal Date</th>
                  <th>Client</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($paginatedItems as $trademarks)
                  <tr>
                    <td>
                      <span class="ref-badge">{{ $trademarks->aiptref }}</span>
                    </td>
                    <td>
                      <?php $procedure = DB::table('procedures')->where('procedures.id','=',$trademarks->procedure_id)->select('procedure_name')->first(); ?>
                      <i class="fas fa-tasks mr-2 text-info"></i>
                      {{ $procedure ? $procedure->procedure_name : 'N/A' }}
                    </td>
                    <td>
                      <?php $applicant = DB::table('applicants')->where('applicants.id','=',$trademarks->applicant_id)->select('name')->first(); ?>
                      <i class="fas fa-user mr-2 text-primary"></i>
                      {{ $applicant ? $applicant->name : 'N/A' }}
                    </td>
                    <td>
                      <?php $associate = DB::table('associates')->where('associates.id','=',$trademarks->associate_id)->select('associate_name')->first(); ?>
                      <i class="fas fa-user-tie mr-2 text-info"></i>
                      {{ $associate ? $associate->associate_name : 'N/A' }}
                    </td>
                    <td>
                      <strong>{{ $trademarks->trademark_name }}</strong>
                    </td>
                    <td class="text-center">
                      @if($trademarks->img_paths)
                        <div class="tm-logo-wrapper">
                          <img src="/public/TradeMarksLogo/{{ $trademarks->img_paths }}" alt="TM Logo">
                        </div>
                      @else
                        <div class="tm-logo-wrapper">
                          <i class="fas fa-image text-muted"></i>
                        </div>
                      @endif
                    </td>
                    <td>
                      <span class="class-badge">Class {{ $trademarks->class }}</span>
                    </td>
                    <td>
                      <code style="background: rgba(102, 126, 234, 0.1); padding: 0.5rem; border-radius: 5px;">
                        {{ $trademarks->filing_no }}
                      </code>
                    </td>
                    <td>
                      <i class="fas fa-calendar mr-2 text-success"></i>
                      {{ $trademarks->filing_date }}
                    </td>
                    <td>
                      <i class="fas fa-calendar-check mr-2 text-warning"></i>
                      {{ $trademarks->renewal_date }}
                    </td>
                    <td>
                      <?php $client = DB::table('clients')->where('clients.id','=',$trademarks->client_id)->select('client_name')->first(); ?>
                      <i class="fas fa-building mr-2 text-info"></i>
                      {{ $client ? $client->client_name : 'N/A' }}
                    </td>
                    <td>
                      <?php $methode = DB::table('methodes')->where('methodes.id','=',$trademarks->methode_id)->select('_methode_name','color')->first(); ?>
                      @if($methode)
                        <span class="status-badge" style="background-color: {{ $methode->color }};">
                          {{ $methode->_methode_name }}
                        </span>
                      @else
                        <span class="status-badge" style="background-color: #6c757d;">
                          N/A
                        </span>
                      @endif
                    </td>
                    <td>
                      <a class="btn btn-sm btn-info" href="{{ route('trademarkstkts.show', $trademarks->id) }}">
                        <i class="fas fa-eye"></i> View
                      </a>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          @if($paginatedItems->hasPages())
            <div style="padding: 1.5rem;">
              <div class="d-flex justify-content-center">
                {{ $paginatedItems->appends(request()->query())->links() }}
              </div>
            </div>
          @endif
        </div>

      </div>
    </section>
  </div>

  @include('litigation::layouts.footer')
  
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('litigation::layouts.footerscript')

<script>
$(function () {
  $("#tmResultsTable").DataTable({
    "responsive": true,
    "lengthChange": true,
    "autoWidth": false,
    "pageLength": 10,
    "order": [[0, "asc"]],
    "paging": false,  // Using Laravel pagination instead
    "info": false,
    "searching": true,
    "ordering": true
  });

  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert-modern').fadeOut('slow');
  }, 5000);
});

// Tutorial functionality
function startPageTutorial() {
  const steps = [
    {
      selector: '.results-summary',
      title: 'Search Results Summary',
      description: 'Quick overview of your search results including the total count and country filter applied.'
    },
    {
      selector: '.action-buttons',
      title: 'Quick Actions',
      description: 'Perform a new search or export the current results to Excel for further analysis.'
    },
    {
      selector: '#tmResultsTable',
      title: 'Results Table',
      description: 'All matching trademarks are displayed here with complete details including logo, status, dates, and more. You can sort and search within results.'
    },
    {
      selector: '.tm-logo-wrapper',
      title: 'Trademark Logo',
      description: 'Visual preview of the trademark logo. Click "View" to see full details of any trademark.'
    },
    {
      selector: '.status-badge',
      title: 'Status Indicator',
      description: 'Color-coded status badges make it easy to identify the current state of each trademark at a glance.'
    }
  ];
  
  if (typeof startTutorial === 'function') {
    startTutorial(steps);
  } else {
    alert('Tutorial system not available.');
  }
}
</script>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

</body>
</html>
