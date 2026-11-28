<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Trademarks Management - {{ config('app.name') }}</title>

  @include('layouts.headerscript')
  
  <style>
    /* Force hide preloader */
    .preloader {
      display: none !important;
    }
    
    .page-header-renewals {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
      border-left: 4px solid #007bff;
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
      border-left: 4px solid #17a2b8;
      box-shadow: 0 0 10px rgba(23, 162, 184, 0.1);
    }
    
    .trademark-logo {
      max-width: 80px;
      max-height: 80px;
      object-fit: contain;
      border-radius: 8px;
      border: 1px solid #dee2e6;
      padding: 5px;
      background: white;
    }
    
    .status-badge {
      padding: 6px 12px;
      border-radius: 15px;
      font-weight: 600;
      font-size: 0.8rem;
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
    
    .table thead th i {
      margin-right: 5px;
      opacity: 0.7;
    }
    
    .table tbody tr {
      transition: all 0.2s ease;
    }
    
    .table tbody tr:hover {
      background-color: #f8f9fa;
      transform: scale(1.01);
    }
    
    /* Search bar styling */
    .search-wrapper {
      background: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    
    .search-input {
      border-radius: 25px;
      border: 2px solid #e9ecef;
      padding: 10px 20px 10px 45px;
      transition: all 0.3s ease;
    }
    
    .search-input:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }
    
    .search-icon {
      position: absolute;
      left: 35px;
      top: 50%;
      transform: translateY(-50%);
      color: #6c757d;
    }
    
    @media (max-width: 768px) {
      .stats-box {
        margin-bottom: 15px;
      }
      
      .table {
        font-size: 0.85rem;
      }
      
      .trademark-logo {
        max-width: 60px;
        max-height: 60px;
      }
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
        <div class="page-header-renewals">
          <div class="row align-items-center">
            <div class="col-sm-6">
              <h1 class="m-0">
                <i class="fas fa-trademark"></i> Trademark Management
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">Manage and track all trademark registrations</p>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right bg-transparent mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white"><i class="fas fa-home"></i> Home</a></li>
                <li class="breadcrumb-item active text-white">Trademarks</li>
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

        <!-- Statistics Row -->
        <div class="row">
          <div class="col-lg-3 col-md-6">
            <div class="stats-box" style="border-left-color: #667eea;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number" style="color: #667eea;">{{ $trademarkstkts->total() }}</p>
                  <p class="stats-label">Total Trademarks</p>
                </div>
                <div>
                  <i class="fas fa-trademark fa-3x" style="color: #667eea; opacity: 0.2;"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-box" style="border-left-color: #20e3b2;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number" style="color: #20e3b2;">{{ DB::table('trade_mark_tickets')->where('approve', '1')->count() }}</p>
                  <p class="stats-label">Totla approvel</p>
                </div>
                <div>
                  <i class="fas fa-list fa-3x" style="color: #20e3b2; opacity: 0.2;"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-box" style="border-left-color: #ffc107;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number" style="color: #e22b2b;">{{ DB::table('trade_mark_tickets')->where('approve', 0)->count() }}</p>
                  <p class="stats-label">Total Not approved</p>
                </div>
                <div>
                  <i class="fas fa-file-alt fa-3x" style="color: #ffc107; opacity: 0.2;"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-box" style="border-left-color: #17a2b8;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number" style="color: #17a2b8;">{{ $trademarkstkts->currentPage() }}</p>
                  <p class="stats-label">Current Page</p>
                </div>
                <div>
                  <i class="fas fa-bookmark fa-3x" style="color: #17a2b8; opacity: 0.2;"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Search and Actions -->
        <div class="search-wrapper">
          <div class="row align-items-center">
            <div class="col-md-6 mb-3 mb-md-0">
              <div class="position-relative">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="searchInput" class="form-control search-input" placeholder="Search by name, reference, client, country...">
              </div>
            </div>
            <div class="col-md-6 text-md-right">
              <a href="{{ route('trademarkstkts.create') }}" class="btn btn-success mr-2">
                <i class="fas fa-plus mr-1"></i>New Trademark
              </a>
              <a href="{{ route('trademarkstkts.renewals') }}" class="btn btn-warning mr-2">
                <i class="fas fa-sync-alt mr-1"></i>Renewals
              </a>
              <a href="{{ route('trademarkstkts.report') }}" class="btn btn-info">
                <i class="fas fa-chart-bar mr-1"></i>Reports
              </a>
            </div>
          </div>
        </div>

        <!-- Trademarks Table -->
        <div class="card trademarks-card">
          <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <h3 class="card-title mb-0">
              <i class="fas fa-trademark"></i> Trademark Registry
            </h3>
            <div class="card-tools">
              <span class="badge badge-light">{{ $trademarkstkts->total() }} Trademarks</span>
            </div>
          </div>
          <div class="card-body p-0">
            @if($trademarkstkts->count() > 0)
            <div class="table-responsive">
              <table id="trademarksTable" class="table table-hover table-striped mb-0">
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
                      <i class="fas fa-user"></i> Applicant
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
                      <i class="fas fa-info-circle"></i> Status
                    </th>
                    <th style="width: 150px;">
                      <i class="far fa-calendar-alt"></i> Renewal
                    </th>
                    <th style="width: 120px;">
                      <i class="fas fa-user-check"></i> Assigned
                    </th>
                    <th style="width: 100px;" class="text-center">
                      <i class="fas fa-cog"></i> Actions
                    </th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($trademarkstkts as $trademark)
                  <tr>
                    <td class="text-center">
                      @if($trademark->img_paths)
                        @php
                          // Intelligent path detection for both local and production
                          $imagePath = null;
                          $possiblePaths = [
                            '/public/TradeMarksLogo/' . $trademark->img_paths,
                            '/TradeMarksLogo/' . $trademark->img_paths,
                            asset('public/TradeMarksLogo/' . $trademark->img_paths),
                          ];
                          
                          // Use the first path that exists, or default to /public/TradeMarksLogo/
                          $imagePath = '/public/TradeMarksLogo/' . $trademark->img_paths;
                        @endphp
                        <img src="{{ $imagePath }}" 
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
                      <strong style="color: #667eea;">{{ $trademark->aiptref }}</strong>
                      @if($trademark->clientref)
                        <br><small class="text-muted">{{ $trademark->clientref }}</small>
                      @endif
                    </td>
                    <td>
                      <strong>{{ $trademark->trademark_name }}</strong>
                      @include('trademarks::partials.verified-label', [
                        'verifiedAt' => $trademark->verified_at ?? null,
                        'verifiedByName' => $trademark->verified_by_name ?? null,
                      ])
                      @if($trademark->procedure_name)
                        <br><small class="text-muted"><i class="fas fa-tasks mr-1"></i>{{ $trademark->procedure_name }}</small>
                      @endif
                    </td>
                    <td>{{ $trademark->apname }}</td>
                    <td>{{ $trademark->client_name }}</td>
                    <td>
                      <i class="fas fa-globe mr-1" style="color: #667eea;"></i>
                      {{ $trademark->country_name }}
                    </td>
                    <td class="text-center">
                      @if($trademark->class)
                        <span class="badge badge-light" style="background: #e9ecef; color: #495057; font-weight: 600;">
                          {{ $trademark->class }}
                        </span>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td>
                      <span class="status-badge" style="background-color: {{ $trademark->color ?? '#cccccc' }}20; color: {{ $trademark->color ?? '#333333' }}; border: 1px solid {{ $trademark->color ?? '#cccccc' }};">
                        {{ $trademark->_methode_name }}
                      </span>
                    </td>
                    <td>
                      @if($trademark->renewal_date)
                        <div class="renewal-date-box" style="background: #f8f9fa; padding: 5px 10px; border-radius: 6px; border-left: 3px solid #007bff;">
                          <div style="font-size: 0.9rem; font-weight: 600; color: #495057;">
                            <i class="far fa-calendar-alt mr-1"></i>
                            {{ \Carbon\Carbon::parse($trademark->renewal_date)->format('M d, Y') }}
                          </div>
                        </div>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td>
                      <i class="fas fa-user-circle mr-1" style="color: #6c757d;"></i>
                      {{ $trademark->name }}
                    </td>
                    <td class="text-center">
                      <a href="{{ route('trademarkstkts.show', $trademark->id) }}" 
                         class="btn btn-sm btn-info"
                         title="View Details">
                        <i class="fas fa-eye"></i> View
                      </a>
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
                  Showing {{ $trademarkstkts->firstItem() ?? 0 }} to {{ $trademarkstkts->lastItem() ?? 0 }} of {{ $trademarkstkts->total() }} trademarks
                </div>
                <div>
                  {{ $trademarkstkts->links() }}
                </div>
              </div>
            </div>
            @else
            <div class="text-center py-5">
              <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
              <p class="text-muted">No trademarks found</p>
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
// Hide preloader immediately
$('.preloader').hide();

$(window).on('load', function() {
  $('.preloader').hide();
});

$(document).ready(function() {
  // Hide preloader on DOM ready
  $('.preloader').hide();
  
  // Search functionality
  $('#searchInput').on('keyup', function() {
    const value = $(this).val().toLowerCase();
    
    $('#trademarksTable tbody tr').filter(function() {
      $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
    });
  });
  
  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert').fadeOut('slow');
  }, 5000);
  
  // Lazy load images for better performance
  const lazyImages = document.querySelectorAll('img.lazy');
  
  if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver(function(entries, observer) {
      entries.forEach(function(entry) {
        if (entry.isIntersecting) {
          const image = entry.target;
          image.src = image.dataset.src;
          image.classList.remove('lazy');
          imageObserver.unobserve(image);
        }
      });
    });
    
    lazyImages.forEach(function(image) {
      imageObserver.observe(image);
    });
  } else {
    // Fallback for browsers that don't support IntersectionObserver
    lazyImages.forEach(function(image) {
      image.src = image.dataset.src;
      image.classList.remove('lazy');
    });
  }
});
</script>

</body>
</html>
