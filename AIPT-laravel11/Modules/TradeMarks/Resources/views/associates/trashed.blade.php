<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Deleted Associates | TradeMarks</title>

  @include('layouts.headerscript')
  
  <style>
    .page-header-danger {
      background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
      color: white;
      padding: 2rem;
      margin: -15px -15px 20px -15px;
      border-radius: 5px 5px 0 0;
    }
    
    .page-header-danger h1 {
      margin: 0;
      font-size: 28px;
      font-weight: 600;
    }
    
    .page-header-danger p {
      margin: 5px 0 0 0;
      opacity: 0.9;
    }
    
    .stats-card {
      background: white;
      border-radius: 8px;
      padding: 15px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      margin-bottom: 20px;
      border-left: 4px solid #dc3545;
    }
    
    .stats-card h3 {
      margin: 0;
      font-size: 24px;
      font-weight: bold;
      color: #dc3545;
    }
    
    .stats-card p {
      margin: 5px 0 0 0;
      color: #6c757d;
      font-size: 14px;
    }
    
    .search-filter-card {
      background: white;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    
    .table-card {
      background: white;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .table-card .card-header {
      background: #f8f9fa;
      border-bottom: 2px solid #dee2e6;
      padding: 15px 20px;
      border-radius: 8px 8px 0 0;
    }
    
    .table thead th {
      background-color: #f8f9fa;
      border-bottom: 2px solid #dee2e6;
      font-weight: 600;
      text-transform: uppercase;
      font-size: 12px;
      color: #495057;
      padding: 15px;
    }
    
    .table tbody td {
      padding: 15px;
      vertical-align: middle;
    }
    
    .table tbody tr {
      background-color: #fff5f5;
    }
    
    .table tbody tr:hover {
      background-color: #ffe5e5;
    }
    
    .action-buttons {
      white-space: nowrap;
    }
    
    .action-buttons .btn {
      margin-right: 5px;
    }
    
    .badge-country {
      background-color: #e9ecef;
      color: #495057;
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
    }
    
    .badge-deleted {
      background-color: #dc3545;
      color: white;
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 500;
    }
    
    .associate-image-small {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid #dc3545;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .associate-image-placeholder-small {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 20px;
      font-weight: bold;
      border: 2px solid #dc3545;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .pagination-wrapper {
      padding: 20px;
      background: white;
      border-top: 1px solid #dee2e6;
      border-radius: 0 0 8px 8px;
    }
    
    .no-records {
      text-align: center;
      padding: 50px 20px;
      color: #6c757d;
    }
    
    .no-records i {
      font-size: 64px;
      margin-bottom: 20px;
      opacity: 0.3;
    }
    
    .filter-badge {
      display: inline-block;
      background: #dc3545;
      color: white;
      padding: 5px 10px;
      border-radius: 15px;
      font-size: 12px;
      margin-left: 10px;
    }
    
    .sortable {
      cursor: pointer;
      user-select: none;
    }
    
    .sortable:hover {
      background-color: #e9ecef;
    }
    
    .sort-icon {
      margin-left: 5px;
      opacity: 0.5;
    }
    
    .alert-custom {
      border-left: 4px solid;
      border-radius: 4px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .alert-success-custom {
      border-left-color: #28a745;
      background-color: #d4edda;
      color: #155724;
    }
    
    .alert-danger-custom {
      border-left-color: #dc3545;
      background-color: #f8d7da;
      color: #721c24;
    }
    
    .warning-callout {
      background-color: #fff3cd;
      border-left: 4px solid #ffc107;
      padding: 15px;
      border-radius: 4px;
      margin-bottom: 20px;
    }
    
    .deleted-name {
      text-decoration: line-through;
      opacity: 0.7;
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
            <h1 class="m-0"><i class="fas fa-trash-restore"></i> Deleted Associates</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('associates.index') }}">Associates</a></li>
              <li class="breadcrumb-item active">Deleted</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Page Header with Stats -->
        <div class="row">
          <div class="col-md-4">
            <div class="stats-card">
              <h3>{{ $associates->total() }}</h3>
              <p><i class="fas fa-trash"></i> Deleted Associates</p>
            </div>
          </div>
          <div class="col-md-8">
            <div class="d-flex justify-content-end align-items-center" style="height: 100%;">
              <a href="{{ route('associates.index') }}" class="btn btn-primary btn-lg">
                <i class="fas fa-arrow-left"></i> Back to Active Associates
              </a>
            </div>
          </div>
        </div>

        <!-- Warning Callout -->
        <div class="warning-callout">
          <h5><i class="fas fa-exclamation-triangle"></i> Warning</h5>
          <p class="mb-0">These associates have been soft deleted. You can restore them or permanently delete them. 
          <strong>Permanent deletion cannot be undone!</strong></p>
        </div>

        <!-- Success/Error Messages -->
        @if ($message = Session::get('success'))
          <div class="alert alert-success alert-custom alert-success-custom alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> <strong>Success!</strong> {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        @if ($message = Session::get('error'))
          <div class="alert alert-danger alert-custom alert-danger-custom alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> <strong>Error!</strong> {{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <!-- Search and Filter Section -->
        <div class="search-filter-card">
          <form method="GET" action="{{ route('associates.trashed') }}" id="filterForm">
            <div class="row">
              <div class="col-md-5">
                <div class="form-group">
                  <label><i class="fas fa-search"></i> Search Deleted Associates</label>
                  <input type="text" 
                         name="search" 
                         class="form-control form-control-lg" 
                         placeholder="Search by name, country, or added by..." 
                         value="{{ request('search') }}">
                </div>
              </div>
              <div class="col-md-3">
                <div class="form-group">
                  <label><i class="fas fa-globe"></i> Filter by Country</label>
                  <select name="country_filter" class="form-control form-control-lg select2">
                    <option value="">All Countries</option>
                    @foreach($countries as $country)
                      <option value="{{ $country->id }}" {{ request('country_filter') == $country->id ? 'selected' : '' }}>
                        {{ $country->country_name }}
                      </option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="col-md-2">
                <div class="form-group">
                  <label><i class="fas fa-list"></i> Per Page</label>
                  <select name="per_page" class="form-control form-control-lg" onchange="this.form.submit()">
                    <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                    <option value="15" {{ request('per_page') == 15 || !request('per_page') ? 'selected' : '' }}>15</option>
                    <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                    <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                  </select>
                </div>
              </div>
              <div class="col-md-2">
                <div class="form-group">
                  <label>&nbsp;</label>
                  <div class="d-flex">
                    <button type="submit" class="btn btn-primary btn-lg btn-block mr-1">
                      <i class="fas fa-search"></i> Search
                    </button>
                    <a href="{{ route('associates.trashed') }}" class="btn btn-secondary btn-lg">
                      <i class="fas fa-redo"></i>
                    </a>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Hidden sort fields -->
            <input type="hidden" name="sort_by" value="{{ request('sort_by', 'deleted_at') }}">
            <input type="hidden" name="sort_order" value="{{ request('sort_order', 'desc') }}">
          </form>
        </div>

        <!-- Results Info -->
        <div class="mb-3">
          <p class="text-muted">
            Showing {{ $associates->firstItem() ?? 0 }} to {{ $associates->lastItem() ?? 0 }} of {{ $associates->total() }} deleted associates
            @if(request('search'))
              <span class="filter-badge">Search: {{ request('search') }}</span>
            @endif
            @if(request('country_filter'))
              <span class="filter-badge">Country Filter Active</span>
            @endif
          </p>
        </div>

        <!-- Table Card -->
        <div class="table-card">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-trash-alt"></i> Deleted Associates List</h3>
          </div>
          
          <div class="table-responsive">
            @if($associates->count() > 0)
            <table class="table table-hover mb-0">
              <thead>
                <tr>
                  <th width="5%">#</th>
                  <th width="10%"><i class="fas fa-image"></i> Photo</th>
                  <th width="25%" class="sortable" onclick="sortTable('associate_name')">
                    <i class="fas fa-user-tie"></i> Associate Name
                    @if(request('sort_by') == 'associate_name')
                      <i class="fas fa-sort-{{ request('sort_order') == 'asc' ? 'up' : 'down' }} sort-icon"></i>
                    @else
                      <i class="fas fa-sort sort-icon"></i>
                    @endif
                  </th>
                  <th width="15%" class="sortable" onclick="sortTable('country_name')">
                    <i class="fas fa-globe"></i> Country
                    @if(request('sort_by') == 'country_name')
                      <i class="fas fa-sort-{{ request('sort_order') == 'asc' ? 'up' : 'down' }} sort-icon"></i>
                    @else
                      <i class="fas fa-sort sort-icon"></i>
                    @endif
                  </th>
                  <th width="15%" class="sortable" onclick="sortTable('username')">
                    <i class="fas fa-user-plus"></i> Added By
                    @if(request('sort_by') == 'username')
                      <i class="fas fa-sort-{{ request('sort_order') == 'asc' ? 'up' : 'down' }} sort-icon"></i>
                    @else
                      <i class="fas fa-sort sort-icon"></i>
                    @endif
                  </th>
                  <th width="15%" class="sortable" onclick="sortTable('deleted_at')">
                    <i class="fas fa-calendar-times"></i> Deleted At
                    @if(request('sort_by') == 'deleted_at')
                      <i class="fas fa-sort-{{ request('sort_order') == 'asc' ? 'up' : 'down' }} sort-icon"></i>
                    @else
                      <i class="fas fa-sort sort-icon"></i>
                    @endif
                  </th>
                  <th width="15%" class="text-center"><i class="fas fa-cog"></i> Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($associates as $associate)
                <tr>
                  <td>{{ $associates->firstItem() + $loop->index }}</td>
                  <td>
                    @if($associate->img_path && file_exists(public_path('public/associateimage/' . $associate->img_path)))
                      <img src="{{ asset('public/associateimage/' . $associate->img_path) }}" 
                           alt="{{ $associate->associate_name }}" 
                           class="associate-image-small"
                           onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                      <div class="associate-image-placeholder-small" style="display: none;">
                        {{ strtoupper(substr($associate->associate_name, 0, 1)) }}
                      </div>
                    @else
                      <div class="associate-image-placeholder-small">
                        {{ strtoupper(substr($associate->associate_name, 0, 1)) }}
                      </div>
                    @endif
                  </td>
                  <td>
                    <strong class="deleted-name">{{ $associate->associate_name }}</strong>
                    <span class="badge-deleted ml-2">DELETED</span>
                  </td>
                  <td>
                    <span class="badge-country">
                      <i class="fas fa-flag"></i> {{ $associate->country_name ?? 'N/A' }}
                    </span>
                  </td>
                  <td>
                    <i class="fas fa-user-circle"></i> {{ $associate->username ?? 'N/A' }}
                  </td>
                  <td>
                    <small>
                      <i class="fas fa-clock"></i> 
                      {{ \Carbon\Carbon::parse($associate->deleted_at)->format('M d, Y') }}
                      <br>
                      <span class="text-muted">{{ \Carbon\Carbon::parse($associate->deleted_at)->format('h:i A') }}</span>
                    </small>
                  </td>
                  <td class="text-center">
                    <div class="action-buttons">
                      <form action="{{ route('associates.restore', $associate->id) }}" 
                            method="POST" 
                            style="display: inline-block;"
                            onsubmit="return confirm('Are you sure you want to restore this associate?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-success btn-sm" title="Restore">
                          <i class="fas fa-undo"></i> Restore
                        </button>
                      </form>
                      
                      <form action="{{ route('associates.force-delete', $associate->id) }}" 
                            method="POST" 
                            style="display: inline-block;"
                            onsubmit="return confirm('⚠️ WARNING: This will PERMANENTLY delete this associate!\n\nThis action CANNOT be undone!\n\nAre you absolutely sure you want to continue?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                                class="btn btn-danger btn-sm" 
                                title="Permanently Delete"
                                {{ auth()->user()->id != 1 ? 'disabled' : '' }}>
                          <i class="fas fa-trash-alt"></i> Delete Forever
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>
            @else
            <div class="no-records">
              <i class="fas fa-check-circle"></i>
              <h4>No Deleted Associates</h4>
              <p>There are no deleted associates in the system. All associates are active!</p>
              <a href="{{ route('associates.index') }}" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Go to Active Associates
              </a>
            </div>
            @endif
          </div>

          @if($associates->count() > 0)
          <div class="pagination-wrapper">
            <div class="row align-items-center">
              <div class="col-md-6">
                <p class="text-muted mb-0">
                  Showing {{ $associates->firstItem() }} to {{ $associates->lastItem() }} of {{ $associates->total() }} deleted entries
                </p>
              </div>
              <div class="col-md-6">
                <div class="float-right">
                  {{ $associates->links() }}
                </div>
              </div>
            </div>
          </div>
          @endif
        </div>

        <!-- Info Boxes -->
        <div class="row mt-4">
          <div class="col-md-6">
            <div class="callout callout-success">
              <h5><i class="fas fa-undo"></i> Restore Associates</h5>
              <p>Click the <strong>Restore</strong> button to recover a deleted associate. The associate will be moved back to the active list with all their data intact.</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="callout callout-danger">
              <h5><i class="fas fa-exclamation-triangle"></i> Permanent Deletion</h5>
              <p>The <strong>Delete Forever</strong> button will permanently remove the associate from the database. <strong>This action cannot be reversed!</strong> Only administrators can perform this action.</p>
            </div>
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
    // Initialize Select2
    $('.select2').select2({
      theme: 'bootstrap4',
      placeholder: 'All Countries',
      allowClear: true
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
      $('.alert').fadeOut('slow');
    }, 5000);
  });

  // Sorting function
  function sortTable(column) {
    const form = document.getElementById('filterForm');
    const sortByInput = form.querySelector('input[name="sort_by"]');
    const sortOrderInput = form.querySelector('input[name="sort_order"]');
    
    const currentSortBy = sortByInput.value;
    const currentSortOrder = sortOrderInput.value;
    
    // Toggle sort order if clicking the same column
    if (currentSortBy === column) {
      sortOrderInput.value = currentSortOrder === 'asc' ? 'desc' : 'asc';
    } else {
      sortByInput.value = column;
      sortOrderInput.value = 'asc';
    }
    
    form.submit();
  }
</script>

</body>
</html>
