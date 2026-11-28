<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Clients Management - Litigation</title>

  @include('litigation::layouts.headerscript')
  
  <style>
    /* Modern Design System */
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%);
      --danger-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
      --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    /* Page Header */
    .page-header {
      background: var(--primary-gradient);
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
      animation: slideIn 0.5s ease;
    }

    @keyframes slideIn {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .alert-success-modern {
      background: linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%);
      color: #155724;
    }

    .alert-error-modern {
      background: linear-gradient(135deg, #ffd6e8 0%, #ffe0d6 100%);
      color: #721c24;
    }

    .alert-modern i {
      font-size: 1.5rem;
    }

    /* Card Design */
    .card-modern {
      border: none;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
      overflow: hidden;
      transition: all 0.3s ease;
      margin-bottom: 2rem;
    }

    .card-modern:hover {
      box-shadow: var(--hover-shadow);
    }

    .card-header-modern {
      background: white;
      border-bottom: 2px solid #f1f5f9;
      padding: 1.5rem;
    }

    .card-body-modern {
      background: white;
      padding: 0;
    }

    /* Buttons */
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

    .btn-success-modern {
      background: var(--success-gradient);
      color: white;
    }

    .btn-primary-modern {
      background: var(--primary-gradient);
      color: white;
    }

    .btn-danger-modern {
      background: var(--danger-gradient);
      color: white;
    }

    .btn-info-modern {
      background: var(--info-gradient);
      color: white;
    }

    /* DataTable Enhancements */
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
      border: 2px solid #e2e8f0;
      border-radius: 8px;
      padding: 0.5rem;
    }

    .dataTables_wrapper .dataTables_length select:focus,
    .dataTables_wrapper .dataTables_filter input:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
      outline: none;
    }

    table.dataTable thead th {
      background: var(--primary-gradient);
      color: white;
      font-weight: 700;
      border: none;
      padding: 1rem;
    }

    table.dataTable tbody tr {
      transition: all 0.2s ease;
    }

    table.dataTable tbody tr:hover {
      background: rgba(102, 126, 234, 0.05);
    }

    table.dataTable tbody tr.trashed {
      opacity: 0.6;
      background: #f8f9fa;
    }

    table.dataTable tbody tr.trashed td {
      text-decoration: line-through;
    }

    /* Trash Badge */
    .trash-badge {
      background: var(--danger-gradient);
      color: white;
      padding: 0.25rem 0.75rem;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      margin-left: 0.5rem;
    }

    /* Action Buttons */
    .action-btn-group {
      display: flex;
      gap: 0.5rem;
      flex-wrap: wrap;
    }

    .action-btn-group .btn {
      padding: 0.5rem 1rem;
      border-radius: 8px;
      font-size: 0.875rem;
    }

    /* Client Type Badge */
    .client-type-badge {
      background: var(--info-gradient);
      color: white;
      padding: 0.35rem 0.85rem;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 600;
      display: inline-block;
    }

    /* Export Buttons */
    .dt-buttons {
      margin-bottom: 1rem;
    }

    .dt-buttons .dt-button {
      background: var(--info-gradient) !important;
      color: white !important;
      border: none !important;
      border-radius: 8px !important;
      padding: 0.5rem 1rem !important;
      margin-right: 0.5rem !important;
      font-weight: 600 !important;
      transition: all 0.3s ease !important;
    }

    .dt-buttons .dt-button:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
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
                <i class="fas {{ $showTrashed ? 'fa-trash-restore' : 'fa-users' }} mr-2"></i>
                @if($showTrashed)
                  Trashed Clients
                @else
                  Clients Management
                @endif
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">
                @if($showTrashed)
                  View and manage deleted clients - restore or permanently delete
                @else
                  Manage your clients and their information
                @endif
              </p>
            </div>
            <div class="col-md-6 text-right">
              <button class="btn btn-light btn-modern mb-2" onclick="startPageTutorial()" title="Start Page Tutorial">
                <i class="fas fa-graduation-cap"></i>
                Tutorial
              </button>
              <ol class="breadcrumb breadcrumb-modern float-right mb-0">
                <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('litigation.clients.index') }}">Clients</a></li>
                @if($showTrashed)
                  <li class="breadcrumb-item active">Trash</li>
                @else
                  <li class="breadcrumb-item active">Active</li>
                @endif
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
          <div class="alert-modern alert-error-modern">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
              <strong>Error!</strong>
              <p class="mb-0">{{ $message }}</p>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="position: absolute; right: 1rem; top: 1rem;">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <!-- Action Buttons -->
        <div class="mb-3 d-flex gap-2 flex-wrap">
          @if(!$showTrashed)
            <a href="{{ route('litigation.clients.create') }}" class="btn btn-success-modern btn-modern">
              <i class="fas fa-plus-circle"></i>
              Add New Client
            </a>
            <a href="{{ route('litigation.clients.trashed') }}" class="btn-modern" style="background: var(--danger-gradient); color: white;">
              <i class="fas fa-trash-alt"></i>
              View Trash
            </a>
          @else
            <a href="{{ route('litigation.clients.index') }}" class="btn btn-primary-modern btn-modern">
              <i class="fas fa-arrow-left"></i>
              Back to Active Clients
            </a>
          @endif
        </div>

        <!-- Data Table Card -->
        <div class="card-modern">
          <div class="card-header-modern">
            <h3 class="mb-0">
              <i class="fas {{ $showTrashed ? 'fa-trash' : 'fa-list' }} mr-2"></i>
              {{ $showTrashed ? 'Trashed' : 'Active' }} Clients List
            </h3>
          </div>
          <div class="card-body-modern">
            <table id="clientsTable" class="table table-bordered table-hover">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Country</th>
                  <th>Client Type</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($clients as $client)
                  <tr class="{{ $showTrashed ? 'trashed' : '' }}">
                    <td>
                      <strong>{{ $client->client_name }}</strong>
                      @if($showTrashed)
                        <span class="trash-badge">Deleted</span>
                      @endif
                    </td>
                    <td>
                      <i class="fas fa-envelope mr-2 text-info"></i>
                      {{ $client->email ?? 'N/A' }}
                    </td>
                    <td>
                      <i class="fas fa-globe mr-2 text-primary"></i>
                      {{ $client->name }}
                    </td>
                    <td>
                      <span class="client-type-badge">
                        {{ $client->type_client_name }}
                      </span>
                    </td>
                    <td>
                      <div class="action-btn-group">
                        @if(!$showTrashed)
                          <a class="btn btn-sm btn-info" href="{{ route('litigation.clients.show', $client->id) }}">
                            <i class="fas fa-eye"></i> View
                          </a>
                          <a class="btn btn-sm btn-primary" href="{{ route('litigation.clients.edit', $client->id) }}">
                            <i class="fas fa-edit"></i> Edit
                          </a>
                          <form action="{{ route('litigation.clients.delete', $client->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to move this client to trash: {{ $client->client_name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">
                              <i class="fas fa-trash"></i> Delete
                            </button>
                          </form>
                        @else
                          <form action="{{ route('litigation.clients.restore', $client->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to restore this client: {{ $client->client_name }}?')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success">
                              <i class="fas fa-undo"></i> Restore
                            </button>
                          </form>
                          <form action="{{ route('litigation.clients.force-delete', $client->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('⚠️ WARNING: This will PERMANENTLY delete this client. This action cannot be undone!\n\nAre you absolutely sure you want to permanently delete: {{ $client->client_name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">
                              <i class="fas fa-times-circle"></i> Delete Forever
                            </button>
                          </form>
                        @endif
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
  </div>

  @include('litigation::layouts.footer')
  
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('litigation::layouts.footerscript')

<script>
$(function () {
  $("#clientsTable").DataTable({
    "responsive": true,
    "lengthChange": true,
    "autoWidth": false,
    "pageLength": 10,
    "order": [[0, "asc"]],
    "buttons": [
      {
        extend: 'copy',
        text: '<i class="fas fa-copy mr-2"></i>Copy',
        className: 'btn-modern'
      },
      {
        extend: 'csv',
        text: '<i class="fas fa-file-csv mr-2"></i>CSV',
        className: 'btn-modern'
      },
      {
        extend: 'excelHtml5',
        text: '<i class="fas fa-file-excel mr-2"></i>Excel',
        className: 'btn-modern',
        exportOptions: {
          columns: [0, 1, 2, 3]
        }
      },
      {
        extend: 'pdfHtml5',
        text: '<i class="fas fa-file-pdf mr-2"></i>PDF',
        className: 'btn-modern',
        exportOptions: {
          columns: [0, 1, 2, 3]
        }
      },
      {
        extend: 'print',
        text: '<i class="fas fa-print mr-2"></i>Print',
        className: 'btn-modern'
      }
    ]
  }).buttons().container().appendTo('#clientsTable_wrapper .col-md-6:eq(0)');

  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert-modern').fadeOut('slow');
  }, 5000);
});

// Tutorial functionality
function startPageTutorial() {
  const steps = [
    {
      selector: '.page-header',
      title: 'Clients Management',
      description: 'This page allows you to manage your clients. You can add, view, edit, and delete client records.'
    },
    {
      selector: '#clientsTable',
      title: 'Clients Data Table',
      description: 'View all clients in a sortable, searchable table. You can filter, sort by any column, and export data to various formats.'
    },
    {
      selector: '.action-btn-group',
      title: 'Action Buttons',
      description: 'Use these buttons to view details, edit information, or delete clients. Deleted items can be restored from the trash.'
    },
    {
      selector: '.dt-buttons',
      title: 'Export Options',
      description: 'Export your clients data to Copy, CSV, Excel, PDF formats or print directly. Perfect for reports and analysis.'
    }
  ];
  
  if (typeof startTutorial === 'function') {
    startTutorial(steps);
  } else {
    alert('Tutorial system not available. Please check if the tutorial overlay is included.');
  }
}
</script>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

</body>
</html>
