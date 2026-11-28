<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Next Procedure Date Report Results - Dashboard</title>

  @include('litigation::layouts.headerscript')
  
  <style>
    .report-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 20px;
    }
    
    .stats-card {
      background: white;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    
    .case-card {
      background: white;
      border: 1px solid #e9ecef;
      border-radius: 8px;
      padding: 15px;
      margin-bottom: 15px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      transition: transform 0.2s;
    }
    
    .case-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }
    
    .procedure-date {
      font-size: 1.1em;
      font-weight: 600;
      color: #dc3545;
    }
    
    .procedure-date.overdue {
      color: #dc3545;
      background: #f8d7da;
      padding: 5px 10px;
      border-radius: 4px;
    }
    
    .procedure-date.upcoming {
      color: #fd7e14;
      background: #fff3cd;
      padding: 5px 10px;
      border-radius: 4px;
    }
    
    .procedure-date.today {
      color: #0d6efd;
      background: #cff4fc;
      padding: 5px 10px;
      border-radius: 4px;
    }
    
    .status-badge {
      padding: 4px 8px;
      border-radius: 4px;
      font-size: 0.8em;
      font-weight: 600;
    }
    
    .case-logo {
      width: 50px;
      height: 50px;
      object-fit: cover;
      border-radius: 4px;
    }
    
    .filter-tags {
      margin-bottom: 20px;
    }
    
    .filter-tag {
      display: inline-block;
      background: #e9ecef;
      color: #495057;
      padding: 4px 8px;
      border-radius: 4px;
      margin-right: 5px;
      margin-bottom: 5px;
      font-size: 0.9em;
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
            <h1 class="m-0">Next Procedure Date Report Results</h1>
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
              <li class="breadcrumb-item"><a href="{{ route('litigation.reports.procedure.request_report') }}">Next Procedure Date</a></li>
              <li class="breadcrumb-item active">Results</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Success/Error Messages -->
        @if(session('success'))
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif
        
        @if(session('error'))
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif
        
        <!-- Report Header -->
        <div class="report-header">
          <div class="row">
            <div class="col-md-8">
              <h2><i class="fas fa-calendar-alt mr-2"></i>Next Procedure Date Report</h2>
              <p class="mb-0">Generated on {{ now()->format('M d, Y \a\t g:i A') }}</p>
              @if(config('app.debug'))
                <small class="text-light">Debug: Found {{ $count }} cases with valid procedure dates</small>
              @endif
            </div>
            <div class="col-md-4 text-right">
              <h3 class="mb-0">{{ $count }} Cases Found</h3>
              <p class="mb-0">Total Results</p>
            </div>
          </div>
        </div>

        <!-- Filter Summary -->
        @if(array_filter($filterValues))
        <div class="stats-card">
          <h5><i class="fas fa-filter mr-2"></i>Applied Filters</h5>
          <div class="filter-tags">
            @if($filterValues['country'])
              <span class="filter-tag"><i class="fas fa-globe mr-1"></i>Country: {{ $filterValues['country'] }}</span>
            @endif
            @if($filterValues['status'])
              <span class="filter-tag"><i class="fas fa-flag mr-1"></i>Status: {{ $filterValues['status'] }}</span>
            @endif
            @if($filterValues['client'])
              <span class="filter-tag"><i class="fas fa-building mr-1"></i>Client: {{ $filterValues['client'] }}</span>
            @endif
            @if($filterValues['user'])
              <span class="filter-tag"><i class="fas fa-user mr-1"></i>Attorney: {{ $filterValues['user'] }}</span>
            @endif
            @if($filterValues['procedure'])
              <span class="filter-tag"><i class="fas fa-tasks mr-1"></i>Procedure: {{ $filterValues['procedure'] }}</span>
            @endif
          </div>
        </div>
        @endif

        <!-- Results -->
        @if($count > 0)
          <div class="row">
            @foreach($cases as $case)
              <div class="col-md-6 col-lg-4">
                <div class="case-card">
                  <div class="row">
                    <div class="col-md-3">
                      @if($case->img_path)
                        <img src="/public/Li_files_logos/{{ $case->img_path }}" class="case-logo" alt="Case Logo">
                      @else
                        <div class="case-logo bg-light d-flex align-items-center justify-content-center">
                          <i class="fas fa-file-alt text-muted"></i>
                        </div>
                      @endif
                    </div>
                    <div class="col-md-9">
                      <h6 class="mb-1">
                        <a href="{{ route('litigation.cases.edit', $case->id) }}" class="text-decoration-none">
                          {{ $case->title }}
                        </a>
                      </h6>
                      <p class="mb-1 text-muted small">
                        <strong>AIPT:</strong> {{ $case->aiptref }} | 
                        <strong>Case #:</strong> {{ $case->case_number }}
                      </p>
                      
                      <!-- Procedure Date with Status -->
                      <div class="mb-2">
                        @php
                          $procedureDate = \Carbon\Carbon::parse($case->next_procedure_date);
                          $today = \Carbon\Carbon::today();
                          $daysDiff = (int) $today->diffInDays($procedureDate, false);
                          $formattedDate = $procedureDate->format('M d, Y');

                          if ($daysDiff < 0) {
                            $statusClass = 'overdue';
                            $statusText = 'Overdue by ' . abs($daysDiff) . ' days - ' . $formattedDate;
                          } elseif ($daysDiff == 0) {
                            $statusClass = 'today';
                            $statusText = 'Today - ' . $formattedDate;
                          } elseif ($daysDiff <= 7) {
                            $statusClass = 'upcoming';
                            $statusText = 'In ' . $daysDiff . ' days - ' . $formattedDate;
                          } else {
                            $statusClass = '';
                            $statusText = $formattedDate;
                          }
                        @endphp

                        <div class="procedure-date {{ $statusClass }}">
                          <i class="fas fa-calendar mr-1"></i>
                          {{ $statusText }}
                        </div>
                        @if($case->procedure_name)
                          <small class="text-muted">{{ $case->procedure_name }}</small>
                        @endif
                      </div>
                      
                      <!-- Case Details -->
                      <div class="row">
                        <div class="col-6">
                          <small class="text-muted">
                            <strong>Client:</strong><br>
                            {{ $case->client_name ?? 'N/A' }}
                          </small>
                        </div>
                        <div class="col-6">
                          <small class="text-muted">
                            <strong>Attorney:</strong><br>
                            {{ $case->attorney_name ?? 'N/A' }}
                          </small>
                        </div>
                      </div>
                      
                      <!-- Status and Country -->
                      <div class="row mt-2">
                        <div class="col-6">
                          @if($case->status_name)
                            <span class="status-badge" style="background-color: {{ $case->status_color ?? '#6c757d' }}; color: white;">
                              {{ $case->status_name }}
                            </span>
                          @endif
                        </div>
                        <div class="col-6 text-right">
                          <small class="text-muted">{{ $case->country_name ?? 'N/A' }}</small>
                        </div>
                      </div>
                      
                      <!-- Mark as Done Button -->
                      <div class="row mt-3">
                        <div class="col-12">
                          <form action="{{ route('litigation.reports.procedure.done', ['id' => $case->id]) }}" method="POST"
                                onsubmit="return confirm('Are you sure you want to mark this procedure as done? This will clear the next procedure date.')">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm btn-block">
                              <i class="fas fa-check mr-1"></i>Mark As Done
                            </button>
                          </form>


                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            @endforeach
          </div>

          <!-- Pagination -->
          <div class="d-flex justify-content-center">
            {{ $cases->links() }}
          </div>
        @else
          <div class="stats-card text-center">
            <i class="fas fa-search fa-3x text-muted mb-3"></i>
            <h4>No Cases Found</h4>
            <p class="text-muted">No cases match your search criteria. Try adjusting your filters.</p>
            <a href="{{ route('litigation.reports.procedure.request_report') }}" class="btn btn-primary">
              <i class="fas fa-arrow-left mr-2"></i>Modify Search
            </a>
          </div>
        @endif

        <!-- Export Options -->
        @if($count > 0)
        <div class="stats-card">
          <h5><i class="fas fa-download mr-2"></i>Export Options</h5>
          <p class="text-muted">Export this report data in various formats.</p>
          <div class="btn-group" role="group">
            <button type="button" class="btn btn-outline-primary" onclick="exportToCSV()">
              <i class="fas fa-file-csv mr-2"></i>Export CSV
            </button>
            <button type="button" class="btn btn-outline-success" onclick="exportToExcel()">
              <i class="fas fa-file-excel mr-2"></i>Export Excel
            </button>
            <button type="button" class="btn btn-outline-danger" onclick="printReport()">
              <i class="fas fa-print mr-2"></i>Print Report
            </button>
          </div>
        </div>
        @endif
      </div>
    </section>
  </div>

  @include('litigation::layouts.footer')
  
  @include('litigation::layouts.footerscript')
  
  @php
    $exportRows = $cases->map(function($case) {
      return [
        'Title' => $case->title,
        'AIPT Ref' => $case->aiptref,
        'Case Number' => $case->case_number,
        'Procedure' => $case->procedure_name,
        'Next Procedure Date' => $case->next_procedure_date,
        'Client' => $case->client_name,
        'Attorney' => $case->attorney_name,
        'Status' => $case->status_name,
        'Country' => $case->country_name,
      ];
    })->values();
  @endphp

  <script>
    const procedureData = @json($exportRows);
    const headers = Object.keys(procedureData[0] || {});

    function exportToCSV() {
      if (!procedureData.length) {
        alert('No data available to export.');
        return;
      }
      const csvRows = [headers, ...procedureData.map(row => headers.map(header => row[header] ?? ''))];
      const csvContent = csvRows
        .map(row => row.map(value => '"' + value.replace(/"/g, '""') + '"').join(','))
        .join('\r\n');

      const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
      const link = document.createElement('a');
      const url = URL.createObjectURL(blob);
      link.setAttribute('href', url);
      link.setAttribute('download', 'procedure_report_' + new Date().toISOString().split('T')[0] + '.csv');
      link.style.visibility = 'hidden';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }

    function exportToExcel() {
      if (!procedureData.length) {
        alert('No data available to export.');
        return;
      }
      let html = '<table><thead><tr>' + headers.map(h => '<th>' + h + '</th>').join('') + '</tr></thead><tbody>';
      procedureData.forEach(row => {
        html += '<tr>' + headers.map(header => '<td>' + String(row[header] ?? '').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</td>').join('') + '</tr>';
      });
      html += '</tbody></table>';

      const blob = new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel' });
      const link = document.createElement('a');
      const url = URL.createObjectURL(blob);
      link.href = url;
      link.download = 'procedure_report_' + new Date().toISOString().split('T')[0] + '.xls';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }
    
    function printReport() {
      window.print();
    }
    
    // Auto-refresh every 5 minutes to show updated data
    setTimeout(function() {
      location.reload();
    }, 300000); // 5 minutes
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
