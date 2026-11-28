<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ ($nonResponded ?? false) ? 'Unanswered Requests' : 'Support Requests' }}</title>

  @include('litigation::layouts.headerscript')

  <style>
    .requests-hero {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-radius: 18px;
      color: #ffffff;
      padding: 30px;
      margin-bottom: 30px;
      position: relative;
      overflow: hidden;
    }

    .requests-hero::after {
      content: "";
      position: absolute;
      top: -80px;
      right: -80px;
      width: 220px;
      height: 220px;
      background: rgba(255,255,255,0.15);
      border-radius: 50%;
    }

    .requests-hero h2 {
      font-weight: 600;
      font-size: 28px;
      margin-bottom: 8px;
    }

    .requests-hero p {
      margin-bottom: 0;
      opacity: 0.9;
    }

    .hero-actions .btn {
      border-radius: 25px;
      padding: 10px 22px;
      font-weight: 500;
      box-shadow: 0 10px 20px rgba(0,0,0,0.15);
    }

    .stat-pill {
      background: #ffffff;
      border-radius: 16px;
      padding: 22px;
      box-shadow: 0 12px 30px rgba(0,0,0,0.08);
      height: 100%;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      border-left: 4px solid;
    }

    .stat-pill:hover {
      transform: translateY(-4px);
      box-shadow: 0 18px 35px rgba(0,0,0,0.12);
    }

    .stat-pill .icon {
      font-size: 36px;
      margin-bottom: 10px;
    }

    .stat-pill .value {
      display: block;
      font-size: 32px;
      font-weight: 600;
      color: #212529;
      margin-bottom: 4px;
    }

    .stat-pill .label {
      text-transform: uppercase;
      font-size: 12px;
      letter-spacing: 1px;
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
            <h1 class="m-0">{{ ($nonResponded ?? false) ? 'Unanswered Requests' : 'Support Requests' }}</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
              @if ($nonResponded ?? false)
                <li class="breadcrumb-item"><a href="{{ route('litigation.requests.index') }}">Requests</a></li>
                <li class="breadcrumb-item active">Unanswered</li>
              @else
                <li class="breadcrumb-item active">Requests</li>
              @endif
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <div class="requests-hero d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
          <div class="mb-3 mb-md-0">
            @if ($nonResponded ?? false)
              <h2>Unanswered Requests</h2>
              <p>Requests that are still waiting for a response.</p>
            @else
              <h2>Support Requests</h2>
              <p>Manage client inquiries, complaints, and support tickets in one central inbox.</p>
            @endif
          </div>
          <div class="hero-actions">
            <a href="{{ route('litigation.requests.create') }}" class="btn btn-light text-primary mr-2">
              <i class="fas fa-plus-circle mr-1"></i>New Request
            </a>
            @if ($nonResponded ?? false)
              <a href="{{ route('litigation.requests.index') }}" class="btn btn-outline-light">
                <i class="fas fa-list mr-1"></i>All Requests
              </a>
            @else
              <a href="{{ route('litigation.requests.nonRespondIndex') }}" class="btn btn-outline-light">
                <i class="fas fa-inbox mr-1"></i>Unanswered
              </a>
            @endif
          </div>
        </div>

        @php
          $nonResponded = $nonResponded ?? false;
          $totalRequests = $requests->count();
          $unanswered = $requests->filter(fn ($r) => blank($r->response))->count();
          $answered = $totalRequests - $unanswered;
          $complaints = $requests->where('type', 'complain')->count();
          $inquiries = $requests->where('type', 'inquiry')->count();
        @endphp

        <div class="row mb-4">
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="stat-pill" style="border-left-color: #667eea;">
              <div class="icon text-primary"><i class="fas fa-envelope"></i></div>
              <span class="value">{{ $totalRequests }}</span>
              <span class="label">Total Requests</span>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="stat-pill" style="border-left-color: #dc3545;">
              <div class="icon text-danger"><i class="fas fa-inbox"></i></div>
              <span class="value">{{ $unanswered }}</span>
              <span class="label">Unanswered</span>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="stat-pill" style="border-left-color: #28a745;">
              <div class="icon text-success"><i class="fas fa-check-circle"></i></div>
              <span class="value">{{ $answered }}</span>
              <span class="label">Answered</span>
            </div>
          </div>
          <div class="col-sm-6 col-lg-3 mb-3">
            <div class="stat-pill" style="border-left-color: #ffc107;">
              <div class="icon text-warning"><i class="fas fa-exclamation-triangle"></i></div>
              <span class="value">{{ $complaints }}</span>
              <span class="label">Complaints</span>
            </div>
          </div>
        </div>

        @if ($message = Session::get('success'))
          <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle mr-2"></i>{{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white">
            <h3 class="card-title mb-0"><i class="fas fa-list mr-2"></i>{{ ($nonResponded ?? false) ? 'Unanswered Requests' : 'All Requests' }}</h3>
          </div>
          <div class="card-body">
            <table id="requestsTable" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>Type</th>
                  <th>Requester</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Subject</th>
                  <th>Assigned To</th>
                  <th>Status</th>
                  <th>Created</th>
                  <th class="text-center">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($requests as $request)
                  <tr>
                    <td>
                      <span class="badge badge-{{ $request->type === 'complain' ? 'warning' : 'info' }}">
                        <i class="fas fa-{{ $request->type === 'complain' ? 'exclamation-triangle' : 'question-circle' }}"></i>
                        {{ ucfirst($request->type) }}
                      </span>
                    </td>
                    <td>{{ $request->name }}</td>
                    <td><a href="mailto:{{ $request->email }}">{{ $request->email }}</a></td>
                    <td>{{ $request->phone }}</td>
                    <td>{{ $request->subject }}</td>
                    <td>{{ $request->added_by ?? 'Unassigned' }}</td>
                    <td>
                      @if($request->response)
                        <span class="badge badge-success"><i class="fas fa-check"></i> Responded</span>
                      @else
                        <span class="badge badge-danger"><i class="fas fa-clock"></i> Pending</span>
                      @endif
                    </td>
                    <td>{{ \Carbon\Carbon::parse($request->created_at)->format('M d, Y g:i A') }}</td>
                    <td class="text-center">
                      <a class="btn btn-sm btn-outline-primary" href="{{ route('litigation.requests.show', $request->id) }}">
                        <i class="fas fa-eye"></i> View
                      </a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="text-center text-muted">No requests found.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </section>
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
    if ($('#requestsTable').length) {
      $('#requestsTable').DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "order": [[7, 'desc']],
        "buttons": ["copy", "csv", "excel", "pdf", "print"]
      }).buttons().container().appendTo('#requestsTable_wrapper .col-md-6:eq(0)');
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



