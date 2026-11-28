<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Clients Management - TradeMarks</title>

  @include('layouts.headerscript')
  
  <style>
    /* Modern UI Styling */
    .page-header {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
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
        margin-bottom: 1.5rem;
    }
    
    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    .stats-card.primary {
        border-color: #38ef7d;
    }
    
    .stats-card.success {
        border-color: #4299e1;
    }
    
    .stats-card.warning {
        border-color: #f6ad55;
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
    
    .stats-icon.primary {
        background: #e6fffa;
        color: #11998e;
    }
    
    .stats-icon.success {
        background: #ebf8ff;
        color: #4299e1;
    }
    
    .stats-icon.warning {
        background: #fffaf0;
        color: #f6ad55;
    }
    
    .btn-create-new {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        border: none;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 2px 4px rgba(17, 153, 142, 0.3);
        margin-right: 0.5rem;
    }
    
    .btn-create-new:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(17, 153, 142, 0.4);
        color: white;
    }
    
    /* Litigation Client Badge */
    .litigation-client-badge {
        background: #dc3545 !important;
        color: white !important;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        white-space: nowrap;
        box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3);
        margin-left: 0.5rem;
    }
    
    .litigation-client-badge i {
        font-size: 0.7rem;
    }
    
    .btn-secondary-action {
        background: #f6ad55;
        border: none;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 2px 4px rgba(246, 173, 85, 0.3);
        margin-right: 0.5rem;
    }
    
    .btn-secondary-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(246, 173, 85, 0.4);
        color: white;
        background: #ed8936;
    }
    
    .btn-tertiary-action {
        background: #718096;
        border: none;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 2px 4px rgba(113, 128, 150, 0.3);
    }
    
    .btn-tertiary-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(113, 128, 150, 0.4);
        color: white;
        background: #4a5568;
    }
    
    .main-card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        overflow: hidden;
        background: white;
    }
    
    .main-card .card-header {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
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
        white-space: nowrap;
    }
    
    .table-modern tbody tr {
        transition: all 0.2s;
    }
    
    .table-modern tbody tr:hover {
        background: #f7fafc;
        transform: scale(1.005);
    }
    
    .table-modern tbody td {
        vertical-align: middle;
        padding: 1rem;
    }
    
    .client-badge {
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-block;
    }
    
    .client-badge.country {
        background-color: #edf2f7;
        color: #2d3748;
    }
    
    .client-badge.country i {
        color: #11998e;
        margin-right: 0.25rem;
    }
    
    .client-badge.type {
        background-color: #e6fffa;
        color: #11998e;
        border: 1px solid #11998e;
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .btn-action {
        padding: 0.4rem 0.9rem;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.2s;
        border: none;
        white-space: nowrap;
    }
    
    .btn-action i {
        margin-right: 0.25rem;
    }
    
    .btn-view {
        background: #4299e1;
        color: white;
    }
    
    .btn-view:hover {
        background: #3182ce;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 2px 4px rgba(66, 153, 225, 0.4);
    }
    
    .btn-edit {
        background: #f6ad55;
        color: white;
    }
    
    .btn-edit:hover {
        background: #ed8936;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 2px 4px rgba(246, 173, 85, 0.4);
    }
    
    .btn-delete {
        background: #f56565;
        color: white;
    }
    
    .btn-delete:hover {
        background: #e53e3e;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 2px 4px rgba(245, 101, 101, 0.4);
    }
    
    .btn-report {
        background: #9f7aea;
        color: white;
    }
    
    .btn-report:hover {
        background: #805ad5;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 2px 4px rgba(159, 122, 234, 0.4);
    }
    
    .btn-send {
        background: #11998e;
        color: white;
    }
    
    .btn-send:hover {
        background: #0f7c74;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 2px 4px rgba(17, 153, 142, 0.4);
    }
    
    .breadcrumb-modern {
        background: transparent;
        padding: 0;
        margin: 0;
    }
    
    .breadcrumb-modern .breadcrumb-item a {
        color: #11998e;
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
        border-left: 4px solid;
    }
    
    .alert-success-custom {
        background: #d4edda;
        color: #155724;
        border-left-color: #38ef7d;
    }
    
    .alert-danger-custom {
        background: #f8d7da;
        color: #721c24;
        border-left-color: #f56565;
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
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        border-color: #11998e;
    }
    
    .page-link {
        color: #11998e;
    }
    
    .page-link:hover {
        color: #38ef7d;
    }
    
    @media (max-width: 768px) {
        .page-header h1 {
            font-size: 1.5rem;
        }
        
        .stats-card {
            margin-bottom: 1rem;
        }
        
        .btn-create-new, .btn-secondary-action, .btn-tertiary-action {
            width: 100%;
            margin-bottom: 0.5rem;
            margin-right: 0;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .table-modern {
            font-size: 0.85rem;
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
            <h1 class="m-0">Clients Management</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb breadcrumb-modern float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('trademarks.home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item active">Clients</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Page Header with Create Button -->
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-8">
              <h1><i class="fas fa-building"></i> Clients Management</h1>
              <p>Manage your trademark clients and their portfolios</p>
            </div>
            <div class="col-md-4 text-right">
              @can('client-create')
              <a href="{{ route('clients.create') }}" class="btn btn-create-new">
                <i class="fas fa-plus-circle"></i> Add Client
              </a>
              @endcan
            </div>
          </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
          <div class="col-lg-4 col-md-6">
            <div class="stats-card primary">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3>{{ count($clients) }}</h3>
                  <p>Total Clients</p>
                </div>
                <div class="stats-icon primary">
                  <i class="fas fa-building"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-md-6">
            <div class="stats-card success">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3>{{ count(array_unique(array_column($clients, 'country_name'))) }}</h3>
                  <p>Countries</p>
                </div>
                <div class="stats-icon success">
                  <i class="fas fa-globe"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-md-12">
            <div class="stats-card warning">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3>{{ count(array_unique(array_column($clients, 'type_client_name'))) }}</h3>
                  <p>Client Types</p>
                </div>
                <div class="stats-icon warning">
                  <i class="fas fa-tag"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Quick Actions Row -->
        <div class="row mb-3">
          <div class="col-12 text-right">
            @can('client-consolidate')
            <a href="{{ route('clients.consolidate') }}" class="btn btn-secondary-action">
              <i class="fas fa-object-group"></i> Consolidate
            </a>
            @endcan
            @can('client-delete')
            <a href="{{ route('clients.trashed') }}" class="btn btn-tertiary-action">
              <i class="fas fa-trash-restore"></i> Deleted Clients
            </a>
            @endcan
          </div>
        </div>

        <!-- Success/Error Messages -->
        @if ($message = Session::get('success'))
          <div class="alert alert-success alert-modern alert-success-custom alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i><strong>Success!</strong> {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        @if ($message = Session::get('error'))
          <div class="alert alert-danger alert-modern alert-danger-custom alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle mr-2"></i><strong>Error!</strong> {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <!-- Table Card -->
        <div class="main-card">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list mr-2"></i> All Clients</h3>
          </div>
          
          <div class="card-body">
            <table id="example1" class="table table-hover table-modern">
              <thead>
                <tr>
                  <th><i class="fas fa-user mr-1"></i> Name</th>
                  <th><i class="fas fa-globe mr-1"></i> Country</th>
                  <th><i class="fas fa-barcode mr-1"></i> Code</th>
                  <th><i class="fas fa-tag mr-1"></i> Type</th>
                  <th><i class="fas fa-file-alt mr-1"></i> Reports</th>
                  <th class="text-center"><i class="fas fa-cog mr-1"></i> Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($clients as $client)
                <tr>
                  <td>
                    <div class="d-flex align-items-center">
                      <strong>{{ $client->client_name }}</strong>
                      @if(isset($client->is_litigation_client) && $client->is_litigation_client == 1)
                        <span class="litigation-client-badge">
                          <i class="fas fa-exchange-alt mr-1"></i>Litigation → TM Client
                        </span>
                      @endif
                    </div>
                  </td>
                  <td>
                    <span class="client-badge country">
                      <i class="fas fa-flag"></i> {{ $client->country_name }}
                    </span>
                  </td>
                  <td>
                    <code style="background: #f7fafc; padding: 0.25rem 0.5rem; border-radius: 4px; color: #11998e; font-weight: 600;">
                      {{ $client->code }}
                    </code>
                  </td>
                  <td>
                    <span class="client-badge type">
                      {{ $client->type_client_name }}
                    </span>
                  </td>
                  <td>
                    <div class="action-buttons">
                      @can('client-list')
                      <a href="{{ route('clients.sendtoclient', $client->id) }}" 
                         class="btn btn-action btn-send" 
                         title="Send Report">
                        <i class="fas fa-paper-plane"></i> Send
                      </a>
                      <a href="{{ route('clients.professional-report', $client->id) }}" 
                         class="btn btn-action btn-report" 
                         target="_blank"
                         title="Professional Report">
                        <i class="fas fa-chart-line"></i> Report
                      </a>
                      @endcan
                    </div>
                  </td>
                  <td>
                    <div class="action-buttons">
                      @can('client-list')
                      <a href="{{ route('clients.show', $client->id) }}" 
                         class="btn btn-action btn-view" 
                         title="View Details">
                        <i class="fas fa-eye"></i>
                      </a>
                      @endcan
                      
                      @can('client-edit')
                      <a href="{{ route('clients.edit', $client->id) }}" 
                         class="btn btn-action btn-edit" 
                         title="Edit Client">
                        <i class="fas fa-edit"></i>
                      </a>
                      @endcan
                      
                      @can('client-delete')
                      <form action="{{ route('clients.delete', $client->id) }}" 
                            method="POST" 
                            style="display: inline-block;"
                            onsubmit="return confirm('Are you sure you want to delete this client?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-action btn-delete" title="Delete">
                          <i class="fas fa-trash-alt"></i>
                        </button>
                      </form>
                      @endcan
                    </div>
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>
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
        },
        {
          extend: 'colvis',
          className: 'btn btn-sm btn-warning',
          text: '<i class="fas fa-columns"></i> Columns'
        }
      ],
      "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
             '<"row"<"col-sm-12 col-md-6"B>>' +
             '<"row"<"col-sm-12"tr>>' +
             '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
      "order": [[0, "asc"]],
      "language": {
        "search": "Search clients:",
        "lengthMenu": "Show _MENU_ clients per page",
        "info": "Showing _START_ to _END_ of _TOTAL_ clients",
        "infoEmpty": "No clients available",
        "infoFiltered": "(filtered from _MAX_ total clients)",
        "zeroRecords": "No matching clients found",
        "emptyTable": "No clients available in the system"
      }
    }).buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
      $('.alert').fadeOut('slow');
    }, 5000);
  });
</script>

</body>
</html>
