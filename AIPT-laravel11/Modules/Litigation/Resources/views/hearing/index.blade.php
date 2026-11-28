<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hearing Schedule</title>

  @include('litigation::layouts.headerscript')
 
 
  <style>
    .hearing-hero {
      background: linear-gradient(135deg, #1f4037 0%, #99f2c8 100%);
      border-radius: 18px;
      color: #ffffff;
      padding: 26px;
      position: relative;
      overflow: hidden;
    }

    .hearing-hero::after {
      content: "";
      position: absolute;
      top: -60px;
      right: -60px;
      width: 200px;
      height: 200px;
      background: rgba(255,255,255,0.15);
      border-radius: 50%;
    }

    .hearing-hero h2 {
      font-weight: 600;
      font-size: 26px;
    }

    .hearing-hero p {
      margin-bottom: 0;
      opacity: 0.85;
    }

    .hero-actions .btn {
      border-radius: 25px;
      padding: 10px 20px;
      font-weight: 500;
      box-shadow: 0 12px 22px rgba(0,0,0,0.15);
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
      color: #212529;
    }

    .stat-card span.small {
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      color: #6c757d;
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
            <h1 class="m-0">Hearing Schedule</h1>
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
      <div class="container-fluid">

        <div class="hearing-hero d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
          <div class="mb-3 mb-md-0">
            <h2>Case Hearings</h2>
            <p>Review scheduled hearings, deadlines, and next steps for this litigation case.</p>
          </div>
          <div class="hero-actions">
            <a href="{{ route('litigation.cases.edit', $id) }}" class="btn btn-light text-primary mr-2">
              <i class="fas fa-folder-open mr-1"></i>Back to Case
            </a>
            <a href="{{ route('litigation.hearing.create', $id) }}" class="btn btn-outline-light">
              <i class="fas fa-plus-circle mr-1"></i>New Hearing
            </a>
          </div>
        </div>

        @if ($message = Session::get('success'))
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i>{{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <div class="row mb-4">
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="card stat-card border-0 h-100">
              <div class="card-body">
                <span class="text-uppercase text-muted small">Total Hearings</span>
                <div class="value mt-2">{{ $hearings->count() }}</div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="card stat-card border-0 h-100">
              <div class="card-body">
                <span class="text-uppercase text-muted small">Upcoming</span>
                <div class="value mt-2">{{ $hearings->filter(fn($h) => \Carbon\Carbon::parse($h->hearing_date)->isFuture())->count() }}</div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="card stat-card border-0 h-100">
              <div class="card-body">
                <span class="text-uppercase text-muted small">Completed</span>
                <div class="value mt-2">{{ $hearings->where('status', 'Completed')->count() }}</div>
              </div>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="card stat-card border-0 h-100">
              <div class="card-body">
                <span class="text-uppercase text-muted small">Overdue</span>
                <div class="value mt-2">{{ $hearings->filter(fn($h) => \Carbon\Carbon::parse($h->hearing_date)->isPast())->count() }}</div>
              </div>
            </div>
          </div>
        </div>

        <div class="card border-0">
          <div class="card-body">
            <div class="table-responsive">
              <table id="hearingsTable" class="table table-bordered table-striped">
                <thead>
                  <tr>
                    <th>Hearing Date</th>
                    <th>Days Remaining</th>
                    <th>Court</th>
                    <th>Reference</th>
                    <th>Status</th>
                    <th>Notes</th>
                    <th>Added By</th>
                    <th class="text-center">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($hearings as $hearing)
                    @php
                      $hearingDate = \Carbon\Carbon::parse($hearing->hearing_date);
                      $today = \Carbon\Carbon::today();
                      $differenceInDays = (int) $today->diffInDays($hearingDate, false);
                      $differenceClass = 'text-muted';
                      if ($differenceInDays < 0) {
                        $differenceClass = 'text-danger';
                      } elseif ($differenceInDays <= 3) {
                        $differenceClass = 'text-warning';
                      } else {
                        $differenceClass = 'text-success';
                      }
                      $statusClass = match($hearing->status) {
                        'Completed' => 'success',
                        'Cancelled' => 'secondary',
                        'Rescheduled' => 'info',
                        default => 'warning'
                      };
                    @endphp
                    <tr>
                      <td>{{ $hearingDate->format('M d, Y g:i A') }}</td>
                      <td class="{{ $differenceClass }}">{{ $differenceInDays }} day{{ abs($differenceInDays) === 1 ? '' : 's' }}</td>
                      <td>{{ $hearing->court_name ?? 'N/A' }}</td>
                      <td>{{ $hearing->judge_name ?? 'N/A' }}</td>
                      <td>
                        <span class="badge badge-{{ $statusClass }}">{{ $hearing->status }}</span>
                      </td>
                      <td>{{ $hearing->notes ? Str::limit($hearing->notes, 60) : '—' }}</td>
                      <td>{{ $hearing->name ?? 'System' }}</td>
                      <td class="text-center">
                        <a class="btn btn-sm btn-outline-primary" href="{{route('litigation.hearing.edit',$hearing->id)}}">
                          <i class="fas fa-pencil-alt"></i> Edit
                        </a>
                        <form action="{{route('litigation.hearing.delete',$hearing->id)}}" method="POST" class="d-inline">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this hearing?');">
                            <i class="fas fa-trash"></i> Delete
                          </button>
                        </form>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="8" class="text-center text-muted">No hearings scheduled yet.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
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
    if ($('#hearingsTable').length) {
      $('#hearingsTable').DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "order": [[0, 'asc']],
        "buttons": ["copy", "csv", "excel", "pdf", "print"]
      }).buttons().container().appendTo('#hearingsTable_wrapper .col-md-6:eq(0)');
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



