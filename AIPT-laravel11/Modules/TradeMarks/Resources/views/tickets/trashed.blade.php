<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Trashed Trademarks - {{ config('app.name') }}</title>

  @include('layouts.headerscript')
  
  <style>
    .preloader {
      display: none !important;
    }
    
    .page-header-trashed {
      background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
      color: white;
      padding: 20px;
      border-radius: 8px;
      margin-bottom: 25px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .stats-box {
      background: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      margin-bottom: 20px;
      border-left: 4px solid #dc3545;
      transition: transform 0.3s ease;
    }
    
    .stats-box:hover {
      transform: translateY(-5px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }
    
    .stats-number {
      font-size: 2.5rem;
      font-weight: bold;
      margin: 0;
    }
    
    .stats-label {
      color: #6c757d;
      font-size: 0.9rem;
      text-transform: uppercase;
      margin: 0;
    }
    
    .trademarks-card {
      border-left: 4px solid #dc3545;
      box-shadow: 0 0 10px rgba(220, 53, 69, 0.1);
    }
    
    .trademark-logo {
      max-width: 80px;
      max-height: 80px;
      object-fit: contain;
      border-radius: 8px;
      border: 1px solid #dee2e6;
      padding: 5px;
      background: white;
      opacity: 0.7;
    }
    
    .status-badge {
      padding: 6px 12px;
      border-radius: 15px;
      font-weight: 600;
      font-size: 0.8rem;
    }
    
    .deleted-badge {
      background-color: #dc3545;
      color: white;
      padding: 4px 10px;
      border-radius: 12px;
      font-size: 0.75rem;
      font-weight: 600;
    }
    
    .table thead th {
      font-weight: 600;
      font-size: 0.85rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 2px solid #dee2e6;
      padding: 12px 10px;
      vertical-align: middle;
    }
    
    .table tbody tr {
      transition: all 0.2s ease;
      opacity: 0.85;
    }
    
    .table tbody tr:hover {
      background-color: #fce4e4;
      opacity: 1;
    }
    
    .action-buttons {
      display: flex;
      gap: 5px;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  @include('layouts.navbar')
  @include('trademarks::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Content Header -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="page-header-trashed">
          <div class="row align-items-center">
            <div class="col-sm-6">
              <h1 class="m-0">
                <i class="fas fa-trash-alt"></i> Trashed Trademarks
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">View and manage rejected/deleted trademarks</p>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right bg-transparent mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white"><i class="fas fa-home"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('trademarkstkts.index') }}" class="text-white">Trademarks</a></li>
                <li class="breadcrumb-item active text-white">Trashed</li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        @if ($message = Session::get('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="fas fa-check-circle mr-2"></i>{{ $message }}
          <button type="button" class="close" data-dismiss="alert">
            <span>&times;</span>
          </button>
        </div>
        @endif

        @if ($message = Session::get('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="fas fa-exclamation-circle mr-2"></i>{{ $message }}
          <button type="button" class="close" data-dismiss="alert">
            <span>&times;</span>
          </button>
        </div>
        @endif

        @if ($message = Session::get('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
          <i class="fas fa-exclamation-triangle mr-2"></i>{{ $message }}
          <button type="button" class="close" data-dismiss="alert">
            <span>&times;</span>
          </button>
        </div>
        @endif

        <!-- Statistics Row -->
        <div class="row">
          <div class="col-lg-3 col-md-6">
            <div class="stats-box" style="border-left-color: #dc3545;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number" style="color: #dc3545;">{{ $trademarkstkts->total() }}</p>
                  <p class="stats-label">Total Trashed</p>
                </div>
                <div>
                  <i class="fas fa-trash-alt fa-3x" style="color: #dc3545; opacity: 0.2;"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-box" style="border-left-color: #6c757d;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number" style="color: #6c757d;">{{ $trademarkstkts->count() }}</p>
                  <p class="stats-label">Showing Results</p>
                </div>
                <div>
                  <i class="fas fa-list fa-3x" style="color: #6c757d; opacity: 0.2;"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-box" style="border-left-color: #17a2b8;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number" style="color: #17a2b8;">{{ $trademarkstkts->lastPage() }}</p>
                  <p class="stats-label">Total Pages</p>
                </div>
                <div>
                  <i class="fas fa-file-alt fa-3x" style="color: #17a2b8; opacity: 0.2;"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-box" style="border-left-color: #28a745;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <a href="{{ route('trademarkstkts.pending') }}" class="text-decoration-none">
                    <p class="stats-number" style="color: #28a745;"><i class="fas fa-arrow-left"></i></p>
                    <p class="stats-label">Back to Pending</p>
                  </a>
                </div>
                <div>
                  <i class="fas fa-undo fa-3x" style="color: #28a745; opacity: 0.2;"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Trashed Trademarks Table -->
        <div class="card trademarks-card">
          <div class="card-header" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white;">
            <h3 class="card-title mb-0">
              <i class="fas fa-trash-alt"></i> Trashed Trademarks
            </h3>
            <div class="card-tools">
              <span class="badge badge-light">{{ $trademarkstkts->total() }} Trashed</span>
            </div>
          </div>
          <div class="card-body p-0">
            @if($trademarkstkts->count() > 0)
            <div class="table-responsive">
              <table id="trashedTable" class="table table-hover table-striped mb-0">
                <thead class="bg-light">
                  <tr>
                    <th style="width: 100px;" class="text-center">
                      <i class="far fa-image"></i> Logo
                    </th>
                    <th style="width: 120px;">
                      <i class="fas fa-hashtag"></i> Reference
                    </th>
                    <th>
                      <i class="fas fa-trademark"></i> Trademark Name
                    </th>
                    <th>
                      <i class="fas fa-user"></i> Created By
                    </th>
                    <th>
                      <i class="fas fa-briefcase"></i> Client
                    </th>
                    <th style="width: 140px;">
                      <i class="fas fa-globe"></i> Country
                    </th>
                    <th style="width: 80px;" class="text-center">
                      <i class="fas fa-tag"></i> Class
                    </th>
                    <th style="width: 150px;">
                      <i class="far fa-calendar-times"></i> Deleted At
                    </th>
                    <th style="width: 200px;" class="text-center">
                      <i class="fas fa-cog"></i> Actions
                    </th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($trademarkstkts as $trademark)
                  <tr>
                    <td class="text-center">
                      @if($trademark->img_paths)
                        <img src="/public/TradeMarksLogo/{{ $trademark->img_paths }}" 
                             class="trademark-logo" 
                             alt="{{ $trademark->trademark_name }}"
                             style="max-width: 80px; max-height: 80px; object-fit: contain;"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="trademark-logo d-flex align-items-center justify-content-center" style="background: #f7fafc; display: none;">
                          <i class="fas fa-image text-muted"></i>
                        </div>
                      @else
                        <div class="trademark-logo d-flex align-items-center justify-content-center" style="background: #f7fafc;">
                          <i class="fas fa-image text-muted"></i>
                        </div>
                      @endif
                    </td>
                    <td>
                      <strong style="color: #6c757d;">{{ $trademark->aiptref }}</strong>
                      @if($trademark->clientref)
                        <br><small class="text-muted">{{ $trademark->clientref }}</small>
                      @endif
                    </td>
                    <td>
                      <strong class="text-muted">{{ $trademark->trademark_name }}</strong>
                      @if($trademark->procedure_name)
                        <br><small class="text-muted"><i class="fas fa-tasks mr-1"></i>{{ $trademark->procedure_name }}</small>
                      @endif
                    </td>
                    <td>
                      <i class="fas fa-user-circle mr-1" style="color: #6c757d;"></i>
                      {{ $trademark->created_by_name ?? 'Unknown' }}
                    </td>
                    <td>{{ $trademark->client_name }}</td>
                    <td>
                      <i class="fas fa-globe mr-1" style="color: #6c757d;"></i>
                      {{ $trademark->country_name }}
                    </td>
                    <td class="text-center">
                      @if($trademark->class)
                        <span class="badge badge-secondary">
                          {{ $trademark->class }}
                        </span>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td>
                      <div style="font-size: 0.9rem; color: #dc3545;">
                        <i class="far fa-calendar-times mr-1"></i>
                        {{ \Carbon\Carbon::parse($trademark->deleted_at)->format('M d, Y') }}
                        <br>
                        <small class="text-muted">{{ \Carbon\Carbon::parse($trademark->deleted_at)->format('h:i A') }}</small>
                        <br>
                        <small class="text-muted">by {{ $trademark->deleted_by_name ?? 'Unknown' }}</small>
                      </div>
                    </td>
                    <td class="text-center">
                      <div class="action-buttons justify-content-center">
                        @if(auth()->user()->can('trademark-approve') || auth()->user()->can('trademark-restore'))
                        <form action="{{ route('trademarkstkts.restore', $trademark->id) }}" method="POST" style="display: inline;">
                          @csrf
                          <button type="submit" 
                                  class="btn btn-sm btn-success"
                                  title="Restore (moves back to pending)"
                                  onclick="return confirm('Are you sure you want to restore this trademark? It will be moved back to pending approval.');">
                            <i class="fas fa-undo"></i> Restore
                          </button>
                        </form>
                        @endif
                        
                        @if(auth()->id() == 1 || auth()->user()->can('trademark-force-delete'))
                        <form action="{{ route('trademarkstkts.forceDelete', $trademark->id) }}" method="POST" style="display: inline;">
                          @csrf
                          @method('DELETE')
                          <button type="submit" 
                                  class="btn btn-sm btn-danger"
                                  title="Permanently Delete"
                                  onclick="return confirm('WARNING: This will PERMANENTLY delete this trademark and all its history. This action cannot be undone. Are you sure?');">
                            <i class="fas fa-trash"></i>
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
            
            <!-- Pagination -->
            <div class="card-footer bg-light">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  Showing {{ $trademarkstkts->firstItem() ?? 0 }} to {{ $trademarkstkts->lastItem() ?? 0 }} of {{ $trademarkstkts->total() }} trashed trademarks
                </div>
                <div>
                  {{ $trademarkstkts->links() }}
                </div>
              </div>
            </div>
            @else
            <div class="text-center py-5">
              <i class="fas fa-recycle fa-4x text-success mb-3"></i>
              <p class="text-muted">No trashed trademarks found</p>
              <a href="{{ route('trademarkstkts.pending') }}" class="btn btn-primary mt-3">
                <i class="fas fa-arrow-left mr-1"></i>Back to Pending
              </a>
            </div>
            @endif
          </div>
        </div>

      </div>
    </section>
  </div>

  @include('layouts.footer')
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('layouts.footerscript')

<script>
$('.preloader').hide();

$(document).ready(function() {
  $('.preloader').hide();
  
  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert').fadeOut('slow');
  }, 5000);
});
</script>

</body>
</html>
