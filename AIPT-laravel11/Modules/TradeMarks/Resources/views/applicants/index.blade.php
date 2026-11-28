<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Applicants Management - TradeMarks</title>

  @include('layouts.headerscript')
  
  <style>
    /* Modern UI Styling */
    .page-header {
        background: linear-gradient(135deg, #fb8c00 0%, #ff6f00 100%);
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
        border-color: #ff6f00;
    }
    
    .stats-card.success {
        border-color: #48bb78;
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
        background: #fff3e0;
        color: #ff6f00;
    }
    
    .stats-icon.success {
        background: #e6fffa;
        color: #48bb78;
    }
    
    .stats-icon.info {
        background: #ebf8ff;
        color: #4299e1;
    }
    
    .btn-create-new {
        background: linear-gradient(135deg, #fb8c00 0%, #ff6f00 100%);
        border: none;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 2px 4px rgba(255, 111, 0, 0.3);
        margin-right: 0.5rem;
    }
    
    .btn-create-new:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(255, 111, 0, 0.4);
        color: white;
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
    
    .search-filter-card {
        background: white;
        border-radius: 10px;
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 1.5rem;
    }
    
    .search-filter-card label {
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 0.5rem;
    }
    
    .search-filter-card label i {
        color: #ff6f00;
        margin-right: 0.5rem;
    }
    
    .form-control-lg {
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        padding: 0.75rem 1rem;
        transition: all 0.3s;
    }
    
    .form-control-lg:focus {
        border-color: #ff6f00;
        box-shadow: 0 0 0 3px rgba(255, 111, 0, 0.1);
    }
    
    .main-card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        overflow: hidden;
        background: white;
    }
    
    .main-card .card-header {
        background: linear-gradient(135deg, #fb8c00 0%, #ff6f00 100%);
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
        background: #fffaf0;
        transform: scale(1.005);
    }
    
    .table-modern tbody td {
        vertical-align: middle;
        padding: 1rem;
    }
    
    .badge-country {
        background-color: #fff3e0;
        color: #e65100;
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-block;
        border: 1px solid #ff6f00;
    }
    
    .badge-country i {
        color: #ff6f00;
        margin-right: 0.25rem;
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        justify-content: center;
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
        background: #ff6f00;
        color: white;
    }
    
    .btn-edit:hover {
        background: #e65100;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 2px 4px rgba(255, 111, 0, 0.4);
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
        color: #ff6f00;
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
        border-left-color: #48bb78;
    }
    
    .alert-danger-custom {
        background: #f8d7da;
        color: #721c24;
        border-left-color: #f56565;
    }
    
    .filter-badge {
        display: inline-block;
        background: #ff6f00;
        color: white;
        padding: 0.35rem 0.75rem;
        border-radius: 15px;
        font-size: 0.85rem;
        margin-left: 0.5rem;
        font-weight: 600;
    }
    
    .sortable {
        cursor: pointer;
        user-select: none;
        transition: background 0.2s;
    }
    
    .sortable:hover {
        background-color: #fff3e0;
    }
    
    .sort-icon {
        margin-left: 0.5rem;
        opacity: 0.5;
    }
    
    .no-records {
        text-align: center;
        padding: 50px 20px;
        color: #718096;
    }
    
    .no-records i {
        font-size: 64px;
        margin-bottom: 20px;
        opacity: 0.3;
        color: #ff6f00;
    }
    
    .pagination-wrapper {
        padding: 20px;
        background: #fffaf0;
        border-top: 1px solid #e2e8f0;
        border-radius: 0 0 10px 10px;
    }
    
    .page-item.active .page-link {
        background: linear-gradient(135deg, #fb8c00 0%, #ff6f00 100%);
        border-color: #ff6f00;
    }
    
    .page-link {
        color: #ff6f00;
    }
    
    .page-link:hover {
        color: #fb8c00;
    }
    
    .results-info {
        background: #fffaf0;
        padding: 0.75rem 1rem;
        border-radius: 8px;
        margin-bottom: 1rem;
        color: #4a5568;
        font-weight: 500;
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
            <h1 class="m-0">Applicants Management</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb breadcrumb-modern float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('trademarks.home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item active">Applicants</li>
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
              <h1><i class="fas fa-users"></i> Applicants Management</h1>
              <p>Manage trademark applicants and their information</p>
            </div>
            <div class="col-md-4 text-right">
              @can('applicant-create')
              <a href="{{ route('trademarks.applicants.create') }}" class="btn btn-create-new">
                <i class="fas fa-plus-circle"></i> Add Applicant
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
                  <h3>{{ $applicants->total() }}</h3>
                  <p>Total Applicants</p>
                </div>
                <div class="stats-icon primary">
                  <i class="fas fa-users"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-md-6">
            <div class="stats-card success">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3>{{ $countries->count() }}</h3>
                  <p>Countries</p>
                </div>
                <div class="stats-icon success">
                  <i class="fas fa-globe"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-md-12">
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

        <!-- Quick Actions Row -->
        <div class="row mb-3">
          <div class="col-12 text-right">
            @can('applicant-consolidate')
            <a href="{{ route('trademarks.applicants.consolidate') }}" class="btn btn-secondary-action">
              <i class="fas fa-code-branch"></i> Consolidate
            </a>
            @endcan
            @can('applicant-delete')
            <a href="{{ route('trademarks.applicants.trashed') }}" class="btn btn-tertiary-action">
              <i class="fas fa-trash-restore"></i> Deleted Applicants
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

        <!-- Search and Filter Section -->
        <div class="search-filter-card">
          <form method="GET" action="{{ route('trademarks.applicants.index') }}" id="filterForm">
            <div class="row">
              <div class="col-md-5">
                <div class="form-group">
                  <label><i class="fas fa-search"></i> Search Applicants</label>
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
                  <label><i class="fas fa-list"></i> Show</label>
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
                    <button type="submit" class="btn btn-create-new btn-block mr-1" style="padding: 0.75rem;">
                      <i class="fas fa-search"></i> Search
                    </button>
                    <a href="{{ route('trademarks.applicants.index') }}" class="btn btn-tertiary-action" style="padding: 0.75rem 1rem;">
                      <i class="fas fa-redo"></i>
                    </a>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Hidden sort fields -->
            <input type="hidden" name="sort_by" value="{{ request('sort_by', 'name') }}">
            <input type="hidden" name="sort_order" value="{{ request('sort_order', 'asc') }}">
          </form>
        </div>

        <!-- Results Info -->
        <div class="results-info">
          <i class="fas fa-info-circle mr-2"></i>
          Showing {{ $applicants->firstItem() ?? 0 }} to {{ $applicants->lastItem() ?? 0 }} of {{ $applicants->total() }} applicants
          @if(request('search'))
            <span class="filter-badge"><i class="fas fa-search mr-1"></i>{{ request('search') }}</span>
          @endif
          @if(request('country_filter'))
            <span class="filter-badge"><i class="fas fa-filter mr-1"></i>Country Filter</span>
          @endif
        </div>

        <!-- Table Card -->
        <div class="main-card">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list mr-2"></i> All Applicants</h3>
          </div>
          
          <div class="table-responsive">
            @if($applicants->count() > 0)
            <table class="table table-hover table-modern mb-0">
              <thead>
                <tr>
                  <th width="5%"><i class="fas fa-hashtag mr-1"></i> #</th>
                  <th width="25%" class="sortable" onclick="sortTable('name')">
                    <i class="fas fa-user mr-1"></i> Name (EN / AR)
                    @if(request('sort_by') == 'name')
                      <i class="fas fa-sort-{{ request('sort_order') == 'asc' ? 'up' : 'down' }} sort-icon"></i>
                    @else
                      <i class="fas fa-sort sort-icon"></i>
                    @endif
                  </th>
                  <th width="15%"><i class="fas fa-barcode mr-1"></i> Code</th>
                  <th width="25%" class="sortable" onclick="sortTable('country_name')">
                    <i class="fas fa-globe mr-1"></i> Country
                    @if(request('sort_by') == 'country_name')
                      <i class="fas fa-sort-{{ request('sort_order') == 'asc' ? 'up' : 'down' }} sort-icon"></i>
                    @else
                      <i class="fas fa-sort sort-icon"></i>
                    @endif
                  </th>
                  <th width="20%" class="sortable" onclick="sortTable('username')">
                    <i class="fas fa-user-plus mr-1"></i> Added By
                    @if(request('sort_by') == 'username')
                      <i class="fas fa-sort-{{ request('sort_order') == 'asc' ? 'up' : 'down' }} sort-icon"></i>
                    @else
                      <i class="fas fa-sort sort-icon"></i>
                    @endif
                  </th>
                  <th width="10%" class="text-center"><i class="fas fa-cog mr-1"></i> Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($applicants as $applicant)
                <tr>
                  <td><strong>#{{ $applicants->firstItem() + $loop->index }}</strong></td>
                  <td>
                    <strong>{{ $applicant->name_en ?? $applicant->name }}</strong>
                    @if(!empty($applicant->name_ar))
                      <br><small dir="rtl">{{ $applicant->name_ar }}</small>
                    @endif
                  </td>
                  <td>
                    <code>{{ $applicant->code }}</code>
                  </td>
                  <td>
                    <span class="badge-country">
                      <i class="fas fa-flag"></i> {{ $applicant->country_name ?? 'N/A' }}
                    </span>
                  </td>
                  <td>
                    <i class="fas fa-user-circle mr-1" style="color: #ff6f00;"></i>
                    {{ $applicant->username ?? 'N/A' }}
                  </td>
                  <td>
                    <div class="action-buttons">
                      @can('applicant-list')
                      <a href="{{ route('trademarks.applicants.show', $applicant->id) }}" 
                         class="btn btn-action btn-view" 
                         title="View Details">
                        <i class="fas fa-eye"></i>
                      </a>
                      @endcan
                      
                      @can('applicant-edit')
                      <a href="{{ route('trademarks.applicants.edit', $applicant->id) }}" 
                         class="btn btn-action btn-edit" 
                         title="Edit Applicant">
                        <i class="fas fa-edit"></i>
                      </a>
                      @endcan
                      
                      @can('applicant-delete')
                      <form action="{{ route('trademarks.applicants.destroy', $applicant->id) }}" 
                            method="POST" 
                            style="display: inline-block;"
                            onsubmit="return confirm('Are you sure you want to delete this applicant?');">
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
            @else
            <div class="no-records">
              <i class="fas fa-inbox"></i>
              <h4>No Applicants Found</h4>
              <p>No applicants match your search criteria. Try adjusting your filters.</p>
              <a href="{{ route('trademarks.applicants.index') }}" class="btn btn-create-new mt-3">
                <i class="fas fa-redo mr-2"></i> Clear Filters
              </a>
            </div>
            @endif
          </div>

          @if($applicants->count() > 0)
          <div class="pagination-wrapper">
            <div class="row align-items-center">
              <div class="col-md-6">
                <p class="text-muted mb-0">
                  <i class="fas fa-info-circle mr-2"></i>
                  Showing {{ $applicants->firstItem() }} to {{ $applicants->lastItem() }} of {{ $applicants->total() }} entries
                </p>
              </div>
              <div class="col-md-6">
                <div class="float-right">
                  {{ $applicants->links() }}
                </div>
              </div>
            </div>
          </div>
          @endif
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
