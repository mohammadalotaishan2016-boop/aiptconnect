<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hearing Deadlines Dashboard</title>

  @include('litigation::layouts.headerscript')

  <style>
    .deadline-hero {
      background: linear-gradient(135deg, #c0392b 0%, #e74c3c 50%, #f39c12 100%);
      border-radius: 18px;
      color: #ffffff;
      padding: 30px;
      margin-bottom: 30px;
      position: relative;
      overflow: hidden;
    }

    .deadline-hero::after {
      content: "";
      position: absolute;
      top: -80px;
      right: -80px;
      width: 220px;
      height: 220px;
      background: rgba(255,255,255,0.15);
      border-radius: 50%;
    }

    .deadline-hero h2 {
      font-weight: 600;
      font-size: 28px;
      margin-bottom: 8px;
    }

    .deadline-hero p {
      margin-bottom: 0;
      opacity: 0.9;
    }

    .hero-actions .btn {
      border-radius: 25px;
      padding: 10px 22px;
      font-weight: 500;
      box-shadow: 0 10px 20px rgba(0,0,0,0.15);
    }

    .deadline-stat-card {
      background: #ffffff;
      border-radius: 16px;
      padding: 22px;
      box-shadow: 0 12px 30px rgba(0,0,0,0.08);
      height: 100%;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      border-left: 4px solid;
    }

    .deadline-stat-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 18px 35px rgba(0,0,0,0.12);
    }

    .deadline-stat-card .icon {
      font-size: 38px;
      margin-bottom: 12px;
    }

    .deadline-stat-card .value {
      display: block;
      font-size: 32px;
      font-weight: 600;
      color: #212529;
      margin-bottom: 4px;
    }

    .deadline-stat-card .label {
      text-transform: uppercase;
      font-size: 12px;
      letter-spacing: 1px;
      color: #6c757d;
    }

    .case-thumbnail {
      width: 60px;
      height: 60px;
      object-fit: cover;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }

    .case-placeholder {
      width: 60px;
      height: 60px;
      border-radius: 8px;
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      display: flex;
      align-items: center;
      justify-content: center;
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
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Hearing Deadlines Dashboard</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="#">Hearings</a></li>
              <li class="breadcrumb-item active">Deadlines</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->



    <section class="content">
      <div class="container-fluid">

        <div class="deadline-hero d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
          <div class="mb-3 mb-md-0">
            <h2>All Hearing Deadlines</h2>
            <p>Monitor upcoming court hearings, track overdue items, and manage deadlines across all litigation cases.</p>
          </div>
          <div class="hero-actions">
            <a href="{{ route('litigation') }}" class="btn btn-light text-danger mr-2">
              <i class="fas fa-arrow-left mr-1"></i>Back to Dashboard
            </a>
            <a href="{{ route('litigation.hearing.report_deadlines.index') }}" class="btn btn-outline-light">
              <i class="fas fa-filter mr-1"></i>Filter Report
            </a>
          </div>
        </div>

        @php
          $totalPending = $deadlines->count();
          $overdueDeadlines = $deadlines->filter(function($d) {
              return $d->hearing_date && \Carbon\Carbon::parse($d->hearing_date)->isPast();
          })->count();
          $upcomingWeek = $deadlines->filter(function($d) {
              if (!$d->hearing_date) return false;
              $date = \Carbon\Carbon::parse($d->hearing_date);
              return $date->isFuture() && (int) $date->diffInDays(\Carbon\Carbon::today(), true) <= 7;
          })->count();
          $totalCases = $deadlines->pluck('case_id')->unique()->count();
        @endphp

        <div class="row mb-4">
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="deadline-stat-card" style="border-left-color: #17a2b8;">
              <div class="icon text-info"><i class="fas fa-gavel"></i></div>
              <span class="value">{{ $totalPending }}</span>
              <span class="label">Total Pending</span>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="deadline-stat-card" style="border-left-color: #dc3545;">
              <div class="icon text-danger"><i class="fas fa-exclamation-triangle"></i></div>
              <span class="value">{{ $overdueDeadlines }}</span>
              <span class="label">Overdue Hearings</span>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="deadline-stat-card" style="border-left-color: #ffc107;">
              <div class="icon text-warning"><i class="fas fa-clock"></i></div>
              <span class="value">{{ $upcomingWeek }}</span>
              <span class="label">Due This Week</span>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="deadline-stat-card" style="border-left-color: #28a745;">
              <div class="icon text-success"><i class="fas fa-briefcase"></i></div>
              <span class="value">{{ $totalCases }}</span>
              <span class="label">Cases with Hearings</span>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-12">
            <div class="card shadow-sm border-0">
              <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                  <h3 class="card-title mb-1"><i class="fas fa-gavel mr-2"></i>Pending Court Hearings</h3>
                  <p class="text-muted mb-0 small">Review pending hearings and take action on overdue items.</p>
                </div>
                <div>
                  <span class="badge badge-warning badge-lg">{{ $totalPending }} pending</span>
                </div>
              </div>
                <div class="card-body">
                  @if ($message = Session::get('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                      <i class="fas fa-check-circle mr-2"></i>{{ $message }}
                      <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                      </button>
                    </div>
                  @endif

                  <table id="deadlinesTable" class="table table-bordered table-striped">
                    <thead>
                      <tr>
                        <th>Case</th>
                        <th>Assigned Attorney</th>
                        <th>Hearing Date</th>
                        <th>Days Remaining</th>
                        <th>Court</th>
                        <th>Judge</th>
                        <th>Status</th>
                        <th>Notes</th>
                        <th>Country</th>
                        <th>Method</th>
                        <th class="text-center">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach ($deadlines as $deadline)
                        @php
                          $hearingDate = $deadline->hearing_date ? \Carbon\Carbon::parse($deadline->hearing_date) : null;
                          $differenceInDays = $hearingDate ? (int) \Carbon\Carbon::today()->diffInDays($hearingDate, false) : null;
                          $differenceLabel = is_null($differenceInDays) ? 'N/A' : $differenceInDays . ' day' . (abs($differenceInDays) === 1 ? '' : 's');
                          $differenceClass = 'text-muted';
                          
                          if (!is_null($differenceInDays)) {
                            if ($differenceInDays < 0) {
                              $differenceClass = 'text-danger font-weight-bold';
                            } elseif ($differenceInDays <= 3) {
                              $differenceClass = 'text-warning';
                            } else {
                              $differenceClass = 'text-success';
                            }
                          }

                          $statusColorMap = [
                            'Scheduled' => 'warning',
                            'Completed' => 'success',
                            'Rescheduled' => 'info',
                            'Cancelled' => 'secondary'
                          ];
                          $statusLabel = $deadline->status ?? 'Scheduled';
                          $statusClass = $statusColorMap[$statusLabel] ?? 'warning';
                        @endphp
                        <tr>
                          <td>
                            <div class="d-flex align-items-center">
                              <div class="mr-3">
                                @if($deadline->img_path)
                                  <img src="/public/Li_files_logos/{{ $deadline->img_path }}" class="case-thumbnail" alt="Case Logo">
                                @else
                                  <div class="case-placeholder">
                                    <i class="fas fa-file-alt text-muted"></i>
                                  </div>
                                @endif
                              </div>
                              <div>
                                <strong>{{ $deadline->title ?? 'Case #' . $deadline->case_id }}</strong><br>
                                <small class="text-muted">Case #{{ $deadline->case_number ?? 'N/A' }}</small>
                              </div>
                            </div>
                          </td>
                          <td>
                            @if($deadline->attorney_name)
                              <i class="fas fa-user-tie text-primary mr-1"></i>{{ $deadline->attorney_name }}
                            @else
                              <span class="text-muted">Not Assigned</span>
                            @endif
                          </td>
                          <td>
                            @if($hearingDate)
                              <strong>{{ $hearingDate->format('M d, Y') }}</strong>
                            @else
                              <span class="text-muted">Not Set</span>
                            @endif
                          </td>
                          <td class="{{ $differenceClass }}">{{ $differenceLabel }}</td>
                          <td>{{ $deadline->court_name ?? 'N/A' }}</td>
                          <td>{{ $deadline->judge_name ?? 'N/A' }}</td>
                          <td>
                            <span class="badge badge-{{ $statusClass }}">{{ $statusLabel }}</span>
                          </td>
                          <td>{{ $deadline->notes ?? '—' }}</td>
                          <td>{{ $deadline->country_name ?? 'N/A' }}</td>
                          <td @if($deadline->method_color) style="color: {{ $deadline->method_color }}; font-weight: 600;" @endif>
                            {{ $deadline->method_name ?? 'N/A' }}
                          </td>
                          <td class="text-center">
                            <a class="btn btn-sm btn-outline-primary mb-1" href="{{ route('litigation.cases.edit', $deadline->case_id) }}">
                              <i class="fas fa-folder-open"></i> Case
                            </a>
                            @if($deadline->hearing_id)
                              <a class="btn btn-sm btn-outline-info mb-1" href="{{ route('litigation.hearing.edit', $deadline->hearing_id) }}">
                                <i class="fas fa-gavel"></i> Hearing
                              </a>
                            @endif
                            <form action="{{ route('litigation.hearing.done', ['id' => $deadline->hearing_id, 'case_id' => $deadline->case_id]) }}"
                                  method="POST" class="d-inline" onsubmit="return confirm('Mark this hearing as done?');">
                              @csrf
                              <button type="submit" class="btn btn-sm btn-success">
                                <i class="fas fa-check"></i> Mark Done
                              </button>
                            </form>
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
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
    if ($('#deadlinesTable').length) {
      $('#deadlinesTable').DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "pageLength": 10,
        "order": [[1, 'asc']],
        "buttons": ["copy", "csv", "excel", "pdf", "print"]
      }).buttons().container().appendTo('#deadlinesTable_wrapper .col-md-6:eq(0)');
    }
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



