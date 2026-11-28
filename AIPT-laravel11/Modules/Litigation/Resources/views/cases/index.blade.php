<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cases Management - Litigation</title>

  @include('litigation::layouts.headerscript')

  <link rel="stylesheet" href="{{ URL::asset('module-assets/litigation/css/cases-index.css') }}">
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
                <i class="fas fa-briefcase mr-2"></i>
                Cases Management
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">Manage all litigation cases and track their progress</p>
            </div>
            <div class="col-md-6 text-right">
              <button class="btn btn-light btn-modern mb-2" onclick="startPageTutorial()" title="Start Page Tutorial">
                <i class="fas fa-graduation-cap"></i>
                Tutorial
              </button>
              <ol class="breadcrumb breadcrumb-modern float-right mb-0">
                <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
                <li class="breadcrumb-item active">Cases</li>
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
        
        @if ($message = Session::get('error'))
          <div class="alert alert-danger">{{ $message }}</div>
        @endif


        <!-- Statistics Cards -->
        <div class="stats-cards">
          <div class="stats-card" style="--stat-color: #667eea;">
            <div class="stats-icon" style="background: var(--primary-gradient);">
              <i class="fas fa-briefcase"></i>
            </div>
            <div class="stats-value">{{ $cases->total() }}</div>
            <div class="stats-label">Total Cases</div>
          </div>

          @php
            $openCases = 0;
            $closedCases = 0;
            $pendingCases = 0;
            foreach($cases as $case) {
              if($case->status == 'Open') $openCases++;
              elseif($case->status == 'Closed') $closedCases++;
              elseif($case->status == 'Pending') $pendingCases++;
            }
          @endphp

          <div class="stats-card" style="--stat-color: #0cebeb;">
            <div class="stats-icon" style="background: var(--success-gradient);">
              <i class="fas fa-folder-open"></i>
            </div>
            <div class="stats-value">{{ $openCases }}</div>
            <div class="stats-label">Open Cases</div>
          </div>

          <div class="stats-card" style="--stat-color: #fa709a;">
            <div class="stats-icon" style="background: var(--warning-gradient);">
              <i class="fas fa-clock"></i>
            </div>
            <div class="stats-value">{{ $pendingCases }}</div>
            <div class="stats-label">Pending Cases</div>
          </div>

          <div class="stats-card" style="--stat-color: #6c757d;">
            <div class="stats-icon" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%);">
              <i class="fas fa-check-circle"></i>
            </div>
            <div class="stats-value">{{ $closedCases }}</div>
            <div class="stats-label">Closed Cases</div>
          </div>
        </div>

        <!-- Action Bar -->
        <div class="action-bar">
          <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('litigation.cases.create') }}" class="btn btn-success-modern btn-modern">
              <i class="fas fa-plus-circle"></i>
              Add New Case
            </a>
            <a href="{{ route('litigation.cases.trashed') }}" class="btn btn-danger btn-modern">
              <i class="fas fa-trash-restore"></i>
              Trash
            </a>

          </div>

          <!-- View Toggle -->
          <div class="view-toggle">
            <button id="tableViewBtn" class="active" onclick="switchView('table')">
              <i class="fas fa-table mr-2"></i>Table View
            </button>
            <button id="cardViewBtn" onclick="switchView('card')">
              <i class="fas fa-th-large mr-2"></i>Card View
            </button>
          </div>
        </div>

        <!-- Table View -->
        <div id="tableView">
          <div class="table-card">
            <div style="padding: 1.5rem; background: white; border-bottom: 2px solid #f1f5f9;">
              <h3 class="mb-0">
                <i class="fas fa-list mr-2"></i>
                Cases List
              </h3>
            </div>

            <div class="card-body">
              <table id="casesTable" class="table table-bordered table-hover">
                <thead>
                  <tr>
                    <th>Logo</th>
                    <th>AIPT Ref</th>
                    <th>Case No.</th>
                    <th>Department</th>
                    <th>Type</th>
                    <th>Title</th>
                    <th>Filing Date</th>
                    <th>Closing Date</th>
                    <th>Country</th>
                    <th>Client</th>
                    <th>Status</th>
                    <th>Attorney</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($cases as $case)
                    <tr>
                      <td class="text-center">
                        <div class="case-logo-wrapper">
                          @if(!is_null($case->img_path))
                            <img src="/public/Li_files_logos/{{ $case->img_path }}" alt="Case Logo">
                          @elseif (isset($trademarkImages[$case->id]) && !empty($trademarkImages[$case->id]))
                            @php
                              $tmImage = $trademarkImages[$case->id]->first();
                            @endphp
                            @if($tmImage && $tmImage->tm_img_path)
                              <img src="/public/TradeMarksLogo/{{ $tmImage->tm_img_path }}" alt="TM Logo">
                            @else
                              <i class="fas fa-image"></i>
                            @endif
                          @else
                            <i class="fas fa-image"></i>
                          @endif
                        </div>
                      </td>
                      <td>
                        <span class="badge-modern ref-badge">{{ $case->aiptref }}</span>
                      </td>
                      <td>
                        <code style="background: rgba(102, 126, 234, 0.1); padding: 0.5rem; border-radius: 5px; font-weight: 600;">
                          {{ $case->case_number }}
                        </code>
                      </td>
                      <td>
                        <span class="badge-modern dept-badge">
                          @if($case->department == 1)
                            PT & FM
                          @elseif($case->department == 2)
                            PT & FM
                          @elseif($case->department == 3)
                            TMW
                          @elseif($case->department == 4)
                            Litigation
                          @else
                            {{ $case->department }}
                          @endif
                        </span>
                      </td>
                      <td>
                        <span class="badge-modern case-type-badge">{{ $case->case_type }}</span>
                      </td>
                      <td>
                        <strong>{{ $case->title }}</strong>
                      </td>
                      <td>
                        <i class="fas fa-calendar mr-1 text-success"></i>
                        {{ $case->filing_date }}
                      </td>
                      <td>
                        @if($case->closing_date)
                          <i class="fas fa-calendar-check mr-1 text-danger"></i>
                          {{ $case->closing_date }}
                        @else
                          <span class="text-muted">-</span>
                        @endif
                      </td>
                      <td>
                        <i class="fas fa-globe mr-1 text-primary"></i>
                        {{ $case->name ?? 'N/A' }}
                      </td>
                      <td>
                        <i class="fas fa-building mr-1 text-info"></i>
                        {{ $case->client_name ?? 'N/A' }}
                      </td>
                      <td>
                        @if($case->color)
                          <span class="status-badge" style="background-color: {{ $case->color }};">
                            {{ $case->_methode_name }}
                          </span>
                        @else
                          <span class="status-badge" style="background-color: #6c757d;">
                            {{ $case->_methode_name ?? 'N/A' }}
                          </span>
                        @endif
                      </td>
                      <td>
                        <i class="fas fa-user-shield mr-1 text-warning"></i>
                        {{ $case->user ?? 'N/A' }}
                      </td>
                      <td>
                        <a class="btn btn-sm btn-info" href="{{ route('litigation.cases.edit', $case->id) }}">
                          <i class="fas fa-eye"></i> View
                        </a>
@can('litigation-cases-delete')
<form action="{{ route('litigation.cases.destroy', $case->id) }}"
      method="POST"
      style="display:inline-block;"
      onsubmit="return confirm('Are you sure you want to delete this case?');">
    @csrf
    @method('DELETE')

    <button type="submit" class="btn btn-danger btn-sm">
        <i class="fa fa-trash"></i> Delete
    </button>
</form>
@endcan


                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            @if($cases->hasPages())
              <div style="padding: 1.5rem;">
                <div class="d-flex justify-content-center">
                  {!! $cases->links() !!}
                </div>
              </div>
            @endif
          </div>
        </div>

        <!-- Card View -->
        <div id="cardView">
          <div class="row">
            @foreach ($cases as $case)
              <div class="col-md-6 col-lg-4">
                <div class="case-card" style="--case-color: {{ $case->color ?? '#667eea' }};">
                  <div class="case-card-header">
                    <div class="case-card-logo">
                      <div class="case-logo-wrapper">
                        @if(!is_null($case->img_path))
                          <img src="/public/Li_files_logos/{{ $case->img_path }}" alt="Case Logo">
                        @elseif (isset($trademarkImages[$case->id]) && !empty($trademarkImages[$case->id]))
                          @php
                            $tmImage = $trademarkImages[$case->id]->first();
                          @endphp
                          @if($tmImage && $tmImage->tm_img_path)
                            <img src="/public/TradeMarksLogo/{{ $tmImage->tm_img_path }}" alt="TM Logo">
                          @else
                            <i class="fas fa-image"></i>
                          @endif
                        @else
                          <i class="fas fa-image"></i>
                        @endif
                      </div>
                    </div>
                    <div class="case-card-info">
                      <div class="case-card-title">
                        {{ $case->title }}
                      </div>
                      <span class="badge-modern ref-badge">{{ $case->aiptref }}</span>
                    </div>
                  </div>

                  <div class="case-card-meta">
                    <div class="case-card-meta-item">
                      <i class="fas fa-hashtag"></i>
                      <strong>Case No:</strong>
                      <span>{{ $case->case_number }}</span>
                    </div>
                    <div class="case-card-meta-item">
                      <i class="fas fa-sitemap"></i>
                      <strong>Dept:</strong>
                      <span>
                        @if($case->department == 1)
                          PT & FM
                        @elseif($case->department == 2)
                          PT & FM
                        @elseif($case->department == 3)
                          TMW
                        @elseif($case->department == 4)
                          Litigation
                        @endif
                      </span>
                    </div>
                    <div class="case-card-meta-item">
                      <i class="fas fa-tag"></i>
                      <strong>Type:</strong>
                      <span>{{ $case->case_type }}</span>
                    </div>
                    <div class="case-card-meta-item">
                      <i class="fas fa-globe"></i>
                      <strong>Country:</strong>
                      <span>{{ $case->name ?? 'N/A' }}</span>
                    </div>
                    <div class="case-card-meta-item">
                      <i class="fas fa-building"></i>
                      <strong>Client:</strong>
                      <span>{{ $case->client_name ?? 'N/A' }}</span>
                    </div>
                    <div class="case-card-meta-item">
                      <i class="fas fa-calendar"></i>
                      <strong>Filed:</strong>
                      <span>{{ $case->filing_date }}</span>
                    </div>
                    <div class="case-card-meta-item">
                      <i class="fas fa-user-shield"></i>
                      <strong>Attorney:</strong>
                      <span>{{ $case->user ?? 'N/A' }}</span>
                    </div>
                    <div class="case-card-meta-item">
                      <i class="fas fa-flag"></i>
                      <strong>Status:</strong>
                      @if($case->color)
                        <span class="status-badge" style="background-color: {{ $case->color }};">
                          {{ $case->_methode_name }}
                        </span>
                      @else
                        <span>{{ $case->_methode_name ?? 'N/A' }}</span>
                      @endif
                    </div>
                  </div>

                  <div class="case-card-actions">
                    <a class="btn btn-sm btn-info-modern btn-modern flex-1" href="{{ route('litigation.cases.edit', $case->id) }}" style="flex: 1;">
                      <i class="fas fa-eye"></i>
                      View Details
                    </a>
                  </div>
                </div>
              </div>
            @endforeach
          </div>

          <!-- Pagination for Card View -->
          @if($cases->hasPages())
            <div class="d-flex justify-content-center mt-3">
              {!! $cases->links() !!}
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
  // Initialize DataTable
  $("#casesTable").DataTable({
    "responsive": true,
    "lengthChange": true,
    "autoWidth": false,
    "pageLength": 10,
    "order": [[1, "desc"]],
    "paging": false,  // Using Laravel pagination
    "info": false,
    "buttons": [
      {
        extend: 'excelHtml5',
        text: '<i class="fas fa-file-excel mr-2"></i>Export Excel',
        className: 'btn-modern',
        exportOptions: {
          columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]
        }
      },
      {
        extend: 'pdfHtml5',
        text: '<i class="fas fa-file-pdf mr-2"></i>Export PDF',
        className: 'btn-modern',
        orientation: 'landscape',
        pageSize: 'A4',
        exportOptions: {
          columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]
        }
      }
    ]
  }).buttons().container().appendTo('#casesTable_wrapper .col-md-6:eq(0)');

  // View Toggle
  window.switchView = function(view) {
    if (view === 'table') {
      $('#tableView').show();
      $('#cardView').hide();
      $('#tableViewBtn').addClass('active');
      $('#cardViewBtn').removeClass('active');
      localStorage.setItem('casesView', 'table');
    } else {
      $('#tableView').hide();
      $('#cardView').show();
      $('#cardViewBtn').addClass('active');
      $('#tableViewBtn').removeClass('active');
      localStorage.setItem('casesView', 'card');
    }
  };

  // Load saved view preference
  const savedView = localStorage.getItem('casesView') || 'table';
  switchView(savedView);

  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert-modern').fadeOut('slow');
  }, 5000);
});

// Tutorial functionality
function startPageTutorial() {
  const steps = [
    {
      selector: '.stats-cards',
      title: 'Cases Statistics',
      description: 'Quick overview of your cases showing total count, open cases, pending cases, and closed cases.'
    },
    {
      selector: '.action-bar',
      title: 'Actions & View Options',
      description: 'Add new cases or switch between table and card view. Your preference is saved automatically.'
    },
    {
      selector: '#casesTable',
      title: 'Cases Table',
      description: 'View all cases in a detailed table. Sort by any column, search, and export to Excel or PDF.'
    },
    {
      selector: '.case-logo-wrapper',
      title: 'Case Logo',
      description: 'Visual representation of the case. Shows uploaded case logo or linked trademark logo.'
    },
    {
      selector: '.status-badge',
      title: 'Status Indicator',
      description: 'Color-coded status badges make it easy to identify each case\'s current state at a glance.'
    },
    {
      selector: '.dt-buttons',
      title: 'Export Options',
      description: 'Export your cases data to Excel or PDF format for reporting and analysis.'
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
