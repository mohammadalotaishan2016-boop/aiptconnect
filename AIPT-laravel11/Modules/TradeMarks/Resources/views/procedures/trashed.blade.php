<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trashed Procedures - TradeMarks</title>

  @include('layouts.headerscript')
  
  <style>
    /* Modern UI Styling */
    .page-header {
        background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
        color: white;
        padding: 2rem;
        border-radius: 10px;
        margin-bottom: 2rem;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .page-header h1 {
        color: white;
        margin: 0;
        font-size: 2rem;
        font-weight: 600;
    }
    
    .page-header p {
        margin: 0.5rem 0 0 0;
        opacity: 0.9;
    }
    
    .stats-card {
        background: white;
        border-radius: 10px;
        padding: 1.5rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.08);
        border-left: 4px solid;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    .stats-card.danger {
        border-color: #e53e3e;
    }
    
    .stats-card.warning {
        border-color: #f6ad55;
    }
    
    .stats-card.info {
        border-color: #4299e1;
    }
    
    .stats-card h3 {
        font-size: 2rem;
        font-weight: bold;
        margin: 0;
        color: #2d3748;
    }
    
    .stats-card p {
        margin: 0.5rem 0 0 0;
        color: #718096;
        font-size: 0.9rem;
    }
    
    .stats-icon {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    
    .stats-icon.danger {
        background: #fed7d7;
        color: #e53e3e;
    }
    
    .stats-icon.warning {
        background: #fffaf0;
        color: #f6ad55;
    }
    
    .stats-icon.info {
        background: #ebf8ff;
        color: #4299e1;
    }
    
    .btn-back {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 2px 4px rgba(102, 126, 234, 0.3);
    }
    
    .btn-back:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(102, 126, 234, 0.4);
        color: white;
    }
    
    .btn-back i {
        margin-right: 0.5rem;
    }
    
    .main-card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    
    .main-card .card-header {
        background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
        color: white;
        border: none;
        padding: 1.25rem 1.5rem;
    }
    
    .main-card .card-header h3 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
        color: white;
    }
    
    .procedure-badge {
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-block;
    }
    
    .table-modern {
        margin-bottom: 0;
    }
    
    .table-modern thead th {
        background: #f7fafc;
        border-bottom: 2px solid #e2e8f0;
        color: #2d3748;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        padding: 1rem;
    }
    
    .table-modern tbody tr {
        transition: all 0.2s;
    }
    
    .table-modern tbody tr:hover {
        background: #fff5f5;
        transform: scale(1.01);
    }
    
    .table-modern tbody td {
        vertical-align: middle;
        padding: 1rem;
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        justify-content: flex-end;
    }
    
    .btn-action {
        padding: 0.4rem 1rem;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.2s;
        border: none;
    }
    
    .btn-action i {
        margin-right: 0.25rem;
    }
    
    .btn-restore {
        background: #48bb78;
        color: white;
    }
    
    .btn-restore:hover {
        background: #38a169;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 2px 4px rgba(72, 187, 120, 0.4);
    }
    
    .btn-force-delete {
        background: #e53e3e;
        color: white;
    }
    
    .btn-force-delete:hover {
        background: #c53030;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 2px 4px rgba(229, 62, 62, 0.4);
    }
    
    .breadcrumb-modern {
        background: transparent;
        padding: 0;
        margin: 0;
    }
    
    .breadcrumb-modern .breadcrumb-item a {
        color: #667eea;
        text-decoration: none;
    }
    
    .breadcrumb-modern .breadcrumb-item.active {
        color: #718096;
    }
    
    .alert-modern {
        border: none;
        border-radius: 8px;
        padding: 1rem 1.5rem;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .deleted-at-badge {
        background: #fed7d7;
        color: #c53030;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.8rem;
    }
    
    /* DataTables Custom Styling */
    .dataTables_wrapper .dataTables_filter input {
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        padding: 0.5rem 1rem;
    }
    
    .dataTables_wrapper .dataTables_length select {
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        padding: 0.5rem;
    }
    
    div.dataTables_wrapper div.dataTables_info {
        color: #718096;
        font-weight: 500;
    }
    
    .page-item.active .page-link {
        background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
        border-color: #e53e3e;
    }
    
    .page-link {
        color: #e53e3e;
    }
    
    .page-link:hover {
        color: #c53030;
    }
    
    @media (max-width: 768px) {
        .page-header h1 {
            font-size: 1.5rem;
        }
        
        .stats-card {
            margin-bottom: 1rem;
        }
        
        .action-buttons {
            flex-direction: column;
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
  @include('layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('trademarks::layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Trashed Procedures</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb breadcrumb-modern float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('trademarks.dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('procedures.index') }}">Procedures</a></li>
              <li class="breadcrumb-item active">Trashed</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Page Header with Back Button -->
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-8">
              <h1><i class="fas fa-trash-alt"></i> Trashed Procedures</h1>
              <p>View and manage deleted procedures - restore or permanently delete</p>
            </div>
            <div class="col-md-4 text-right">
              <a href="{{ route('procedures.index') }}" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Back to Active Procedures
              </a>
            </div>
          </div>
        </div>

        <!-- Success/Error Alerts -->
        @if ($message = Session::get('success'))
        <div class="alert alert-success alert-modern alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i>
            <strong>Success!</strong> {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        @endif

        @if ($message = Session::get('error'))
        <div class="alert alert-danger alert-modern alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <strong>Error!</strong> {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        @endif

        <!-- Statistics Cards -->
        <div class="row mb-4">
          <div class="col-lg-4 col-md-6">
            <div class="stats-card danger">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3>{{ $Procedures->total() }}</h3>
                  <p>Trashed Procedures</p>
                </div>
                <div class="stats-icon danger">
                  <i class="fas fa-trash-alt"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-md-6">
            <div class="stats-card warning">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3>{{ collect($Procedures->items())->pluck('_methode_name')->unique()->count() }}</h3>
                  <p>Unique Statuses</p>
                </div>
                <div class="stats-icon warning">
                  <i class="fas fa-flag"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-md-6">
            <div class="stats-card info">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3><i class="fas fa-undo"></i></h3>
                  <p>Restore Available</p>
                </div>
                <div class="stats-icon info">
                  <i class="fas fa-recycle"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Main Table Card -->
        <div class="card main-card">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-trash-alt mr-2"></i> Trashed Procedures</h3>
          </div>
          <div class="card-body">
            @if($Procedures->count() > 0)
            <table id="example1" class="table table-hover table-modern">
              <thead>
                <tr>
                  <th><i class="fas fa-hashtag mr-1"></i> ID</th>
                  <th><i class="fas fa-tasks mr-1"></i> Procedure Name</th>
                  <th><i class="fas fa-flag mr-1"></i> Status</th>
                  <th><i class="fas fa-user mr-1"></i> Added By</th>
                  <th><i class="fas fa-calendar-times mr-1"></i> Deleted At</th>
                  <th class="text-right"><i class="fas fa-cog mr-1"></i> Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($Procedures as $index => $Procedure)
                <tr>
                  <td><strong>#{{ $Procedure->id }}</strong></td>
                  <td>
                    <strong>{{ $Procedure->procedure_name }}</strong>
                  </td>
                  <td>
                    @if($Procedure->color)
                    <span class="procedure-badge" style="background-color: {{ $Procedure->color }}20; color: {{ $Procedure->color }}; border: 1px solid {{ $Procedure->color }}">
                      <i class="fas fa-circle" style="font-size: 0.5rem; color: {{ $Procedure->color }}"></i>
                      {{ $Procedure->_methode_name }}
                    </span>
                    @else
                    <span class="badge badge-secondary">N/A</span>
                    @endif
                  </td>
                  <td>
                    <i class="fas fa-user-circle mr-1" style="color: #667eea;"></i>
                    {{ $Procedure->username ?? 'N/A' }}
                  </td>
                  <td>
                    <span class="deleted-at-badge">
                      <i class="fas fa-clock mr-1"></i>
                      {{ \Carbon\Carbon::parse($Procedure->deleted_at)->format('M d, Y H:i') }}
                    </span>
                  </td>
                  <td>
                    <div class="action-buttons">
                      @can('procedure-delete')
                      <form action="{{ route('procedures.restore', $Procedure->id) }}" method="POST" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-action btn-restore" 
                                onclick="return confirm('Are you sure you want to restore this procedure?')" 
                                title="Restore Procedure">
                          <i class="fas fa-undo"></i> Restore
                        </button>
                      </form>
                      
                      <form action="{{ route('procedures.forceDelete', $Procedure->id) }}" method="POST" style="display: inline;">
                        @csrf 
                        @method('DELETE')
                        <button type="submit" class="btn btn-action btn-force-delete" 
                                onclick="return confirm('Are you sure you want to PERMANENTLY delete this procedure? This action cannot be undone!')" 
                                title="Permanently Delete">
                          <i class="fas fa-skull-crossbones"></i> Delete Forever
                        </button>
                      </form>
                      @endcan
                    </div>
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>
            
            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
              {{ $Procedures->links() }}
            </div>
            @else
            <div class="text-center py-5">
              <i class="fas fa-trash-alt fa-4x text-muted mb-3"></i>
              <h4 class="text-muted">No Trashed Procedures</h4>
              <p class="text-muted">There are no deleted procedures in the trash.</p>
              <a href="{{ route('procedures.index') }}" class="btn btn-back mt-3">
                <i class="fas fa-arrow-left"></i> Back to Active Procedures
              </a>
            </div>
            @endif
          </div>
        </div>
      </div>
    </section>
    <!-- /.content -->
  </div>

  @include('layouts.footer')
  
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('layouts.footerscript')

<script>
  $(function () {
    // Initialize DataTable with enhanced features
    $("#example1").DataTable({
      "responsive": true,
      "lengthChange": true,
      "autoWidth": false,
      "pageLength": 25,
      "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
      "buttons": [
        {
          extend: 'copy',
          className: 'btn btn-sm btn-secondary',
          text: '<i class="fas fa-copy"></i> Copy'
        },
        {
          extend: 'csv',
          className: 'btn btn-sm btn-success',
          text: '<i class="fas fa-file-csv"></i> CSV'
        },
        {
          extend: 'excel',
          className: 'btn btn-sm btn-success',
          text: '<i class="fas fa-file-excel"></i> Excel'
        },
        {
          extend: 'pdf',
          className: 'btn btn-sm btn-danger',
          text: '<i class="fas fa-file-pdf"></i> PDF'
        },
        {
          extend: 'print',
          className: 'btn btn-sm btn-info',
          text: '<i class="fas fa-print"></i> Print'
        }
      ],
      "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
             '<"row"<"col-sm-12 col-md-6"B>>' +
             '<"row"<"col-sm-12"tr>>' +
             '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
      "order": [[4, "desc"]], // Order by deleted_at
      "language": {
        "search": "Search trashed procedures:",
        "lengthMenu": "Show _MENU_ procedures per page",
        "info": "Showing _START_ to _END_ of _TOTAL_ trashed procedures",
        "infoEmpty": "No trashed procedures available",
        "infoFiltered": "(filtered from _MAX_ total procedures)",
        "zeroRecords": "No matching procedures found",
        "emptyTable": "No trashed procedures in the system"
      }
    });
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
      $('.alert').fadeOut('slow');
    }, 5000);
  });
</script>

</body>
</html>
