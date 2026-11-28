<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Patent Search Results - Litigation</title>

  @include('litigation::layouts.headerscript')

  <style>
    /* Modern Design System - Patent Theme */
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%);
      --pt-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    /* Page Header */
    .page-header {
      background: var(--pt-gradient);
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
      background: var(--pt-gradient);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.75rem;
      color: white;
      box-shadow: 0 5px 15px rgba(17, 153, 142, 0.3);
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
      background: var(--pt-gradient);
      color: white;
      padding: 1rem 2rem;
      border-radius: 12px;
      font-size: 2rem;
      font-weight: 800;
      box-shadow: 0 5px 15px rgba(17, 153, 142, 0.3);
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
      margin-bottom: 2rem;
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
      background: var(--pt-gradient);
      color: white;
      font-weight: 700;
      border: none;
      padding: 1rem 0.75rem;
      font-size: 0.9rem;
    }

    table.dataTable tbody tr {
      transition: all 0.2s ease;
    }

    table.dataTable tbody tr:hover {
      background: rgba(17, 153, 142, 0.05);
      transform: scale(1.001);
    }

    table.dataTable tbody td {
      vertical-align: middle;
      padding: 0.875rem 0.75rem;
    }

    /* Badges */
    .ref-badge {
      background: var(--pt-gradient);
      color: white;
      padding: 0.35rem 0.85rem;
      border-radius: 8px;
      font-weight: 700;
      font-family: 'Courier New', monospace;
      font-size: 0.85rem;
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
                <i class="fas fa-lightbulb mr-2"></i>
                Patent Search Results
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">Patents found in the database</p>
            </div>
            <div class="col-md-6 text-right">
              <button class="btn btn-light btn-modern mb-2" onclick="startPageTutorial()" title="Start Page Tutorial">
                <i class="fas fa-graduation-cap"></i>
                Tutorial
              </button>
              <ol class="breadcrumb breadcrumb-modern float-right mb-0">
                <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('litigation.reports.ptsearch.request_report') }}">PT Search</a></li>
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
              <p>Found patent records matching your search criteria</p>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
          <a href="{{ route('litigation.reports.ptsearch.request_report') }}" class="btn-modern btn-back">
            <i class="fas fa-arrow-left"></i>
            New Search
          </a>
        </div>

        <!-- Results Table -->
        <div class="table-card">
          <div class="table-card-header">
            <h3 class="mb-0">
              <i class="fas fa-list mr-2"></i>
              Patent Results
            </h3>
          </div>

          <div class="card-body">
            <table id="ptResultsTable" class="table table-bordered table-hover">
              <thead>
                <tr>
                  <th>AIPT Ref</th>
                  <th>Application Title</th>
                  <th>Client Ref</th>
                  <th>PCT Number</th>
                  <th>Procedure</th>
                  <th>Associate</th>
                  <th>Status</th>
                  <th>Added By</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($tkts as $tkt)
                  <tr>
                    <td>
                      <span class="ref-badge">{{ $tkt->aipt_ref ?? 'N/A' }}</span>
                    </td>
                    <td>
                      <strong>{{ $tkt->application_title }}</strong>
                    </td>
                    <td>
                      <i class="fas fa-fingerprint mr-2 text-primary"></i>
                      {{ $tkt->client_ref ?? 'N/A' }}
                    </td>
                    <td>
                      @if($tkt->pct_no)
                        <code style="background: rgba(17, 153, 142, 0.1); padding: 0.5rem; border-radius: 5px;">
                          {{ $tkt->pct_no }}
                        </code>
                      @else
                        <span class="text-muted">N/A</span>
                      @endif
                    </td>
                    <td>
                      <?php $procedure = DB::table('pt_procedures')->where('pt_procedures.id','=',$tkt->procedure_id)->select('procedure_name')->first(); ?>
                      <i class="fas fa-tasks mr-2 text-info"></i>
                      {{ $procedure ? $procedure->procedure_name : 'N/A' }}
                    </td>
                    <td>
                      <?php $associate = DB::table('pt_associates')->where('pt_associates.id','=',$tkt->associate_id)->select('associate_name')->first(); ?>
                      <i class="fas fa-user-tie mr-2 text-info"></i>
                      {{ $associate ? $associate->associate_name : 'N/A' }}
                    </td>
                    <td>
                      <span class="badge" style="background: var(--pt-gradient); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600;">
                        {{ $tkt->application_status ?? 'N/A' }}
                      </span>
                    </td>
                    <td>
                      <?php $user = DB::table('users')->where('users.id','=',$tkt->added_by)->select('name')->first(); ?>
                      <i class="fas fa-user-shield mr-2 text-warning"></i>
                      {{ $user ? $user->name : 'N/A' }}
                    </td>
                    <td>
                      <a class="btn btn-sm btn-info" href="{{ route('patent.applications.show', $tkt->id) }}">
                        <i class="fas fa-eye"></i> View
                      </a>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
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
  $("#ptResultsTable").DataTable({
    "responsive": true,
    "lengthChange": true,
    "autoWidth": false,
    "pageLength": 10,
    "order": [[0, "asc"]],
    "buttons": [
      {
        extend: 'excelHtml5',
        text: '<i class="fas fa-file-excel mr-2"></i>Export Excel',
        className: 'btn-modern',
        exportOptions: {
          columns: [0, 1, 2, 3, 4, 5, 6, 7]
        }
      },
      {
        extend: 'pdfHtml5',
        text: '<i class="fas fa-file-pdf mr-2"></i>Export PDF',
        className: 'btn-modern',
        orientation: 'landscape',
        exportOptions: {
          columns: [0, 1, 2, 3, 4, 5, 6, 7]
        }
      }
    ]
  }).buttons().container().appendTo('#ptResultsTable_wrapper .col-md-6:eq(0)');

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
      title: 'Search Results',
      description: 'Quick overview of your patent search results showing what was found in the database.'
    },
    {
      selector: '.action-buttons',
      title: 'Quick Actions',
      description: 'Perform a new search to refine your query or search for different patents.'
    },
    {
      selector: '#ptResultsTable',
      title: 'Results Table',
      description: 'All matching patents are displayed here with complete details including procedures, applicants, associates, and more. You can sort, search, and export the results.'
    },
    {
      selector: '.dt-buttons',
      title: 'Export Options',
      description: 'Export the search results to Excel or PDF format for reporting and further analysis.'
    },
    {
      selector: '.ref-badge',
      title: 'AIPT Reference',
      description: 'Each patent has a unique AIPT reference number displayed in a green gradient badge for easy identification.'
    },
    {
      selector: 'td:has(.badge)',
      title: 'Application Status',
      description: 'Color-coded status badges show the current state of each patent application (Active, Under filing, Closed, etc.).'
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
