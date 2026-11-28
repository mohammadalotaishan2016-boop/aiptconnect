<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Status Methods Management - TradeMarks</title>

  @include('layouts.headerscript')
  
  <style>
    /* Modern UI Styling */
    .page-header {
        background: linear-gradient(135deg, #5a67d8 0%, #667eea 100%);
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
    
    .stats-card.primary {
        border-color: #667eea;
    }
    
    .stats-card.success {
        border-color: #48bb78;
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
    
    .stats-icon.primary {
        background: #e9ecff;
        color: #667eea;
    }
    
    .stats-icon.success {
        background: #e6fffa;
        color: #48bb78;
    }
    
    .stats-icon.warning {
        background: #fffaf0;
        color: #f6ad55;
    }
    
    .stats-icon.info {
        background: #ebf8ff;
        color: #4299e1;
    }
    
    .btn-create-new {
        background: linear-gradient(135deg, #5a67d8 0%, #667eea 100%);
        border: none;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 2px 4px rgba(102, 126, 234, 0.3);
    }
    
    .btn-create-new:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(102, 126, 234, 0.4);
        color: white;
    }
    
    .main-card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    
    .main-card .card-header {
        background: linear-gradient(135deg, #5a67d8 0%, #667eea 100%);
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
    
    .status-badge {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 600;
        display: inline-block;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .color-preview {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: inline-block;
        border: 3px solid white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        vertical-align: middle;
        margin-right: 0.5rem;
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
        background: #f7fafc;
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
    
    .btn-edit {
        background: #4299e1;
        color: white;
    }
    
    .btn-edit:hover {
        background: #3182ce;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 2px 4px rgba(66, 153, 225, 0.4);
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
        background: linear-gradient(135deg, #5a67d8 0%, #667eea 100%);
        border-color: #667eea;
    }
    
    .page-link {
        color: #667eea;
    }
    
    .page-link:hover {
        color: #5a67d8;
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
            <h1 class="m-0">Status Methods Management</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb breadcrumb-modern float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('trademarks.home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item active">Status Methods</li>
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
              <h1><i class="fas fa-flag"></i> Status Methods Management</h1>
              <p>Manage trademark workflow status methods and their visual indicators</p>
            </div>
            <div class="col-md-4 text-right">
              @can('methode-create')
              <a href="{{ route('methodes.create') }}" class="btn btn-create-new">
                <i class="fas fa-plus-circle"></i> Create Status Method
              </a>
              @endcan
            </div>
          </div>
        </div>

        <!-- Success Alert -->
        @if ($message = Session::get('success'))
        <div class="alert alert-success alert-modern alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i>
            <strong>Success!</strong> {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        @endif

        <!-- Statistics Cards -->
        <div class="row mb-4">
          <div class="col-lg-3 col-md-6">
            <div class="stats-card primary">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3>{{ count($methodes) }}</h3>
                  <p>Total Status Methods</p>
                </div>
                <div class="stats-icon primary">
                  <i class="fas fa-flag"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-card success">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3>{{ count(array_unique(array_column($methodes, 'department_name'))) }}</h3>
                  <p>Departments</p>
                </div>
                <div class="stats-icon success">
                  <i class="fas fa-building"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-card warning">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3>{{ count(array_unique(array_column($methodes, 'color'))) }}</h3>
                  <p>Unique Colors</p>
                </div>
                <div class="stats-icon warning">
                  <i class="fas fa-palette"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-card info">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3>Active</h3>
                  <p>System Status</p>
                </div>
                <div class="stats-icon info">
                  <i class="fas fa-heartbeat"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Main Table Card -->
        <div class="card main-card">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list mr-2"></i> All Status Methods</h3>
          </div>
          <div class="card-body">
            <table id="example1" class="table table-hover table-modern">
              <thead>
                <tr>
                  <th><i class="fas fa-hashtag mr-1"></i> ID</th>
                  <th><i class="fas fa-flag mr-1"></i> Status Name</th>
                  <th><i class="fas fa-palette mr-1"></i> Color Preview</th>
                  <th><i class="fas fa-building mr-1"></i> Department</th>
                  <th><i class="fas fa-user mr-1"></i> Added By</th>
                  <th class="text-right"><i class="fas fa-cog mr-1"></i> Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($methodes as $index => $methode)
                <tr>
                  <td><strong>#{{ $methode->id }}</strong></td>
                  <td>
                    <span class="status-badge" style="background-color: {{ $methode->color }}20; color: {{ $methode->color }}; border: 2px solid {{ $methode->color }}">
                      <i class="fas fa-circle" style="font-size: 0.5rem;"></i>
                      <strong>{{ $methode->_methode_name }}</strong>
                    </span>
                  </td>
                  <td>
                    <span class="color-preview" style="background-color: {{ $methode->color }}"></span>
                    <code style="background: #f7fafc; padding: 0.25rem 0.5rem; border-radius: 4px; color: #2d3748;">
                      {{ $methode->color }}
                    </code>
                  </td>
                  <td>
                    <i class="fas fa-building mr-1" style="color: #667eea;"></i>
                    {{ $methode->department_name }}
                  </td>
                  <td>
                    <i class="fas fa-user-circle mr-1" style="color: #667eea;"></i>
                    {{ $methode->username }}
                  </td>
                  <td>
                    <div class="action-buttons">
                      @can('methode-edit')
                      <a class="btn btn-action btn-edit" href="{{ route('methodes.edit', $methode->id) }}" title="Edit Status Method">
                        <i class="fas fa-edit"></i> Edit
                      </a>
                      @endcan
                      
                      @can('methode-delete')
                      <form action="{{ route('methodes.delete', $methode->id) }}" method="POST" style="display: inline;">
                        @csrf 
                        @method('DELETE')
                        <button type="submit" class="btn btn-action btn-delete" 
                                onclick="return confirm('Are you sure you want to delete this status method?')" 
                                title="Delete Status Method">
                          <i class="fas fa-trash-alt"></i> Delete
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
      "order": [[0, "desc"]],
      "language": {
        "search": "Search status methods:",
        "lengthMenu": "Show _MENU_ status methods per page",
        "info": "Showing _START_ to _END_ of _TOTAL_ status methods",
        "infoEmpty": "No status methods available",
        "infoFiltered": "(filtered from _MAX_ total status methods)",
        "zeroRecords": "No matching status methods found",
        "emptyTable": "No status methods available in the system"
      }
    });
    
    // Auto-hide success alerts after 5 seconds
    setTimeout(function() {
      $('.alert-success').fadeOut('slow');
    }, 5000);
  });
</script>

</body>
</html>
