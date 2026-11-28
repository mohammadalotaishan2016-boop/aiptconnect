<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cases Report Results</title>

  @include('litigation::layouts.headerscript')

  <style>
    :root {
      --primary-color: #4a5568;
      --primary-hover: #2d3748;
      --success-color: #48bb78;
      --info-color: #4299e1;
      --warning-color: #ed8936;
      --danger-color: #f56565;
      --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
    }

    /* Modern Page Header */
    .page-hero-modern {
      background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
      color: white;
      padding: 2rem 0;
      margin-bottom: 2rem;
      border-radius: 0 0 15px 15px;
      box-shadow: var(--card-shadow);
    }

    .page-hero-modern h1 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }

    .page-hero-modern .subtitle {
      font-size: 1rem;
      opacity: 0.9;
    }

    /* Stats Cards */
    .stats-card {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: var(--card-shadow);
      transition: all 0.3s ease;
      border-left: 4px solid var(--info-color);
    }

    .stats-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--hover-shadow);
    }

    .stats-card .stat-value {
      font-size: 2.5rem;
      font-weight: 700;
      color: var(--primary-color);
      margin: 0;
    }

    .stats-card .stat-label {
      font-size: 0.9rem;
      color: #718096;
      margin: 0;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    /* Modern Table Section */
    .modern-table-section {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: var(--card-shadow);
      margin-top: 2rem;
    }

    .table-modern {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
    }

    .table-modern thead {
      background: var(--primary-color);
      color: white;
    }

    .table-modern thead th {
      padding: 1rem;
      font-weight: 600;
      text-transform: uppercase;
      font-size: 0.85rem;
      letter-spacing: 0.5px;
      border: none;
    }

    .table-modern tbody tr {
      transition: all 0.2s ease;
    }

    .table-modern tbody tr:hover {
      background: #f7fafc;
      transform: scale(1.01);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .table-modern tbody td {
      padding: 1rem;
      border-bottom: 1px solid #e2e8f0;
      vertical-align: middle;
    }

    .table-modern tbody tr:last-child td {
      border-bottom: none;
    }

    /* Status Badge */
    .status-badge {
      display: inline-block;
      padding: 0.4rem 0.8rem;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    /* Action Buttons */
    .btn-modern {
      padding: 0.5rem 1rem;
      border-radius: 8px;
      font-weight: 500;
      border: none;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.875rem;
    }

    .btn-modern:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .btn-info-modern {
      background: var(--info-color);
      color: white;
    }

    .btn-info-modern:hover {
      background: #3182ce;
      color: white;
    }

    /* DataTables Custom Toolbar */
    .dt-custom-toolbar {
      background: #f7fafc;
      padding: 1rem;
      border-radius: 8px;
      margin-bottom: 1rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 1rem;
    }

    /* Filter Summary */
    .filter-summary {
      background: #edf2f7;
      padding: 1rem;
      border-radius: 8px;
      margin-bottom: 1.5rem;
      border-left: 4px solid var(--info-color);
    }

    .filter-summary h5 {
      margin: 0 0 0.5rem 0;
      color: var(--primary-color);
      font-weight: 600;
    }

    .filter-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
    }

    .filter-tag {
      background: white;
      padding: 0.3rem 0.8rem;
      border-radius: 20px;
      font-size: 0.85rem;
      color: var(--primary-color);
      border: 1px solid #cbd5e0;
    }

    /* Empty State */
    .empty-state {
      text-align: center;
      padding: 3rem;
      color: #718096;
    }

    .empty-state i {
      font-size: 4rem;
      margin-bottom: 1rem;
      opacity: 0.5;
    }

    /* Pagination Modern */
    .pagination-modern {
      display: flex;
      justify-content: center;
      margin-top: 2rem;
    }

    .pagination-modern .pagination {
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .pagination-modern .page-link {
      border: none;
      padding: 0.75rem 1rem;
      color: var(--primary-color);
      transition: all 0.2s ease;
    }

    .pagination-modern .page-link:hover {
      background: #edf2f7;
      color: var(--primary-hover);
    }

    .pagination-modern .page-item.active .page-link {
      background: var(--primary-color);
      color: white;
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

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-hero-modern">
          <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
              <div>
                <h1 class="mb-2">
                  <i class="fas fa-chart-line mr-2"></i>Cases Report Results
                </h1>
                <p class="subtitle mb-0">
                  <i class="fas fa-filter mr-1"></i>Filtered search results for litigation cases
                </p>
              </div>
              <div>
                <a href="{{ route('litigation.cases.select') }}" class="btn btn-light">
                  <i class="fas fa-arrow-left mr-1"></i>Back to Search
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        @if ($message = Session::get('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="fas fa-check-circle mr-2"></i>{{ $message }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        <!-- Stats Cards -->
        <div class="row mb-4">
          <div class="col-md-4">
            <div class="stats-card">
              <p class="stat-value">{{ $count ?? 0 }}</p>
              <p class="stat-label">
                <i class="fas fa-briefcase mr-1"></i>Total Cases Found
              </p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="stats-card" style="border-left-color: var(--success-color);">
              <p class="stat-value">{{ $cases->count() ?? 0 }}</p>
              <p class="stat-label">
                <i class="fas fa-list mr-1"></i>Showing on Page
              </p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="stats-card" style="border-left-color: var(--warning-color);">
              <p class="stat-value">{{ $cases->lastPage() ?? 1 }}</p>
              <p class="stat-label">
                <i class="fas fa-file-alt mr-1"></i>Total Pages
              </p>
            </div>
          </div>
        </div>

        <!-- Filter Summary -->
        @if(isset($countries) && $countries)
        <div class="filter-summary">
          <h5><i class="fas fa-filter mr-2"></i>Active Filters</h5>
          <div class="filter-tags">
            <span class="filter-tag">
              <i class="fas fa-globe mr-1"></i>Country: {{ $countries }}
            </span>
            @if(request()->has('search') && request()->search)
            <span class="filter-tag">
              <i class="fas fa-search mr-1"></i>Search: "{{ request()->search }}"
            </span>
            @endif
            @if(request()->has('methodes') && request()->methodes != 0)
            <span class="filter-tag">
              <i class="fas fa-tag mr-1"></i>Method Filtered
            </span>
            @endif
            @if(request()->has('clients') && request()->clients != 0)
            <span class="filter-tag">
              <i class="fas fa-building mr-1"></i>Client Filtered
            </span>
            @endif
            @if(request()->has('users') && request()->users != 0)
            <span class="filter-tag">
              <i class="fas fa-user mr-1"></i>User Filtered
            </span>
            @endif
          </div>
        </div>
        @endif

        <!-- Modern Table Section -->
        <div class="modern-table-section">
          @if($cases->count() > 0)
          <div class="dt-custom-toolbar">
            <div>
              <h5 class="mb-0" style="color: var(--primary-color);">
                <i class="fas fa-table mr-2"></i>Cases List
              </h5>
            </div>
            <div>
              <span class="text-muted">
                Page {{ $cases->currentPage() }} of {{ $cases->lastPage() }}
              </span>
            </div>
          </div>

          <div class="table-responsive">
            <table id="example1" class="table table-modern">
              <thead>
                <tr>
                  <th>AIPTRef. No.</th>
                  <th>Case Number</th>
                  <th>Department</th>
                  <th>Case Type</th>
                  <th>Title</th>
                  <th>Filing Date</th>
                  <th>Closing Date</th>
                  <th>Country</th>
                  <th>Client</th>
                  <th>Status</th>
                  <th>Responsible By</th>
                  <th class="text-center">Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($cases as $case)
                <tr>
                  <td><strong>{{ $case->aiptref ?? 'N/A' }}</strong></td>
                  <td>{{ $case->case_number ?? 'N/A' }}</td>
                  <td>
                    @if($case->department == 1)
                      <span class="status-badge" style="background: #e6fffa; color: #234e52;">PT & Factorial Models</span>
                    @elseif($case->department == 2)
                      <span class="status-badge" style="background: #e6fffa; color: #234e52;">PT & Factorial Models</span>
                    @elseif($case->department == 3)
                      <span class="status-badge" style="background: #fed7d7; color: #742a2a;">TMW</span>
                    @elseif($case->department == 4)
                      <span class="status-badge" style="background: #bee3f8; color: #2c5282;">Litigation</span>
                    @else
                      <span class="status-badge" style="background: #f7fafc; color: #4a5568;">N/A</span>
                    @endif
                  </td>
                  <td>{{ $case->case_type ?? 'N/A' }}</td>
                  <td>
                    <strong style="color: var(--primary-color);">{{ $case->title ?? 'N/A' }}</strong>
                  </td>
                  <td>{{ $case->filing_date ? \Carbon\Carbon::parse($case->filing_date)->format('M d, Y') : 'N/A' }}</td>
                  <td>{{ $case->closing_date ? \Carbon\Carbon::parse($case->closing_date)->format('M d, Y') : 'N/A' }}</td>
                  <td>
                    <?php 
                      $country = DB::table('li_countries')->where('id','=',$case->country_id)->select('name')->first();
                    ?>
                    {{ $country->name ?? 'N/A' }}
                  </td>
                  <td>
                    <?php 
                      $client = DB::table('li_clients')->where('li_clients.id','=',$case->client_id)->select('client_name')->first();
                    ?>
                    <strong>{{ $client->client_name ?? 'N/A' }}</strong>
                  </td>
                  <td>
                    <?php 
                      $methode = DB::table('li_methodes')->where('li_methodes.id','=',$case->methode_id)->select('_methode_name','color')->first();
                    ?>
                    @if($methode)
                      <span class="status-badge" style="background: {{ $methode->color ?? '#cbd5e0' }}; color: white;">
                        {{ $methode->_methode_name }}
                      </span>
                    @else
                      <span class="status-badge" style="background: #cbd5e0; color: white;">N/A</span>
                    @endif
                  </td>
                  <td>
                    <?php 
                      $user = DB::table('users')->where('id','=',$case->attorney_id)->select('name')->first();
                    ?>
                    {{ $user->name ?? 'N/A' }}
                  </td>
                  <td class="text-center">
                    <a class="btn btn-info-modern btn-modern" href="{{ route('litigation.cases.edit',$case->id) }}">
                      <i class="fas fa-eye"></i>View
                    </a>
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          @if($cases->hasPages())
          <div class="pagination-modern">
            {!! $cases->links() !!}
          </div>
          @endif

          @else
          <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h4>No Cases Found</h4>
            <p>No cases match your search criteria. Try adjusting your filters.</p>
            <a href="{{ route('litigation.cases.select') }}" class="btn btn-info-modern btn-modern mt-3">
              <i class="fas fa-redo mr-1"></i>Modify Search
            </a>
          </div>
          @endif
        </div>

      </div>
      <!-- /.container-fluid -->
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
    $("#example1").DataTable({
      "responsive": true,
      "lengthChange": true,
      "autoWidth": false,
      "pageLength": 25,
      "order": [[0, "desc"]],
      "language": {
        "search": "Search:",
        "lengthMenu": "Show _MENU_ entries",
        "info": "Showing _START_ to _END_ of _TOTAL_ entries",
        "infoEmpty": "No entries to show",
        "infoFiltered": "(filtered from _TOTAL_ total entries)"
      },
      "dom": '<"row"<"col-md-6"l><"col-md-6"f>>rtip',
      buttons: [
        {
          extend: 'excelHtml5',
          text: '<i class="fas fa-file-excel mr-1"></i>Export Excel',
          className: 'btn btn-success btn-modern',
          exportOptions: {
            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
          }
        },
        {
          extend: 'pdfHtml5',
          text: '<i class="fas fa-file-pdf mr-1"></i>Export PDF',
          className: 'btn btn-danger btn-modern',
          orientation: 'landscape',
          pageSize: 'A4',
          exportOptions: {
            columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
          },
          customize: function (doc) {
            doc.styles.tableHeader = {
              bold: true,
              fontSize: 10,
              color: 'black',
              fillColor: '#4a5568',
              alignment: 'center'
            };
            doc.defaultStyle.fontSize = 8;
            doc.content[1].table.widths = ['auto', '*', '*', '*', 'auto', '*', '*', '*', '*', '*', '*'];
          }
        }
      ]
    }).buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
  });
</script>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

<script>
// Page-specific tutorial steps
function startPageTutorial() {
    const steps = [
        {
            selector: '.stats-card',
            title: 'Statistics',
            description: 'View summary statistics about your search results here.'
        },
        {
            selector: '.filter-summary',
            title: 'Active Filters',
            description: 'See which filters are currently applied to your search.'
        },
        {
            selector: '.table-modern',
            title: 'Results Table',
            description: 'Browse through your filtered cases. Click "View" to see details.'
        }
    ];
    
    startTutorial(steps);
}
</script>
</body>
</html>
