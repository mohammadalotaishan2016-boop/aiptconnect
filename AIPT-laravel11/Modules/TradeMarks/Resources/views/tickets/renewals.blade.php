<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Trademark Renewals - {{ config('app.name') }}</title>

  @include('layouts.headerscript')
  
  <!-- Flag Icons CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@6.14.0/css/flag-icons.min.css">
  
  <style>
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
    
    .renewals-card {
      border-left: 4px solid #17a2b8;
      box-shadow: 0 0 10px rgba(23, 162, 184, 0.1);
    }
    
    /* Renewal urgency rows */
    .renewal-row-critical {
      background: linear-gradient(90deg, rgba(220, 53, 69, 0.15) 0%, rgba(220, 53, 69, 0.05) 100%) !important;
      border-left: 5px solid #dc3545;
      animation: renewal-pulse 3s infinite;
    }
    
    @keyframes renewal-pulse {
      0%, 100% {
        border-left-color: #dc3545;
      }
      50% {
        border-left-color: #ff1a1a;
      }
    }
    
    .renewal-row-warning {
      background: linear-gradient(90deg, rgba(255, 193, 7, 0.12) 0%, rgba(255, 193, 7, 0.04) 100%) !important;
      border-left: 5px solid #ffc107;
    }
    
    .renewal-row-ok {
      background: linear-gradient(90deg, rgba(40, 167, 69, 0.08) 0%, rgba(40, 167, 69, 0.02) 100%) !important;
      border-left: 4px solid #28a745;
    }
    
    .renewal-row-future {
      background: linear-gradient(90deg, rgba(23, 162, 184, 0.06) 0%, rgba(23, 162, 184, 0.02) 100%) !important;
      border-left: 3px solid #17a2b8;
    }
    
    .renewal-row-completed {
      background: linear-gradient(90deg, rgba(40, 167, 69, 0.12) 0%, rgba(40, 167, 69, 0.04) 100%) !important;
      border-left: 5px solid #28a745;
      opacity: 0.7;
    }
    
    .renewal-row-overdue {
      background: linear-gradient(90deg, rgba(139, 0, 0, 0.2) 0%, rgba(139, 0, 0, 0.08) 100%) !important;
      border-left: 6px solid #8b0000;
      animation: overdue-pulse 2s infinite;
    }
    
    @keyframes overdue-pulse {
      0%, 100% {
        border-left-color: #8b0000;
        background: linear-gradient(90deg, rgba(139, 0, 0, 0.2) 0%, rgba(139, 0, 0, 0.08) 100%);
      }
      50% {
        border-left-color: #ff0000;
        background: linear-gradient(90deg, rgba(220, 53, 69, 0.25) 0%, rgba(220, 53, 69, 0.1) 100%);
      }
    }
    
    .renewal-overdue {
      background: linear-gradient(135deg, #8b0000 0%, #dc3545 100%);
      color: white;
      box-shadow: 0 2px 6px rgba(139, 0, 0, 0.5);
      animation: pulse-overdue-badge 1.5s infinite;
    }
    
    @keyframes pulse-overdue-badge {
      0%, 100% {
        transform: scale(1);
        box-shadow: 0 2px 6px rgba(139, 0, 0, 0.5);
      }
      50% {
        transform: scale(1.08);
        box-shadow: 0 4px 12px rgba(220, 53, 69, 0.7);
      }
    }
    
    .renewal-badge {
      padding: 8px 12px;
      border-radius: 8px;
      font-weight: 600;
      font-size: 0.85rem;
      display: inline-block;
      min-width: 120px;
      text-align: center;
    }
    
    .renewal-critical {
      background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
      color: white;
      box-shadow: 0 2px 6px rgba(220, 53, 69, 0.4);
      animation: pulse-badge 2s infinite;
    }
    
    @keyframes pulse-badge {
      0%, 100% {
        transform: scale(1);
      }
      50% {
        transform: scale(1.05);
      }
    }
    
    .renewal-warning {
      background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
      color: #000;
      box-shadow: 0 2px 6px rgba(255, 193, 7, 0.4);
    }
    
    .renewal-ok {
      background: linear-gradient(135deg, #28a745 0%, #218838 100%);
      color: white;
      box-shadow: 0 2px 6px rgba(40, 167, 69, 0.4);
    }
    
    .renewal-future {
      background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
      color: white;
      box-shadow: 0 2px 6px rgba(23, 162, 184, 0.4);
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
    
    .country-flag {
      display: inline-block;
      width: 24px;
      height: 18px;
      border-radius: 3px;
      margin-right: 8px;
      vertical-align: middle;
      box-shadow: 0 1px 3px rgba(0,0,0,0.2);
      border: 1px solid rgba(0,0,0,0.1);
    }
    
    .country-name {
      vertical-align: middle;
      font-weight: 500;
    }
    
    .renewal-date-box {
      background: #f8f9fa;
      padding: 8px 12px;
      border-radius: 6px;
      border-left: 3px solid #007bff;
      display: inline-block;
    }
    
    .renewal-date {
      font-size: 0.95rem;
      font-weight: 600;
      color: #495057;
    }
    
    .days-until {
      font-size: 0.75rem;
      color: #6c757d;
      margin-top: 2px;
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
    
    .urgency-dot {
      display: inline-block;
      width: 8px;
      height: 8px;
      border-radius: 50%;
      margin-right: 6px;
      animation: blink 1.5s infinite;
    }
    
    @keyframes blink {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.3; }
    }
    
    .filter-tabs {
      margin-bottom: 20px;
    }
    
    .filter-tabs .nav-link {
      border-radius: 8px;
      margin-right: 10px;
      font-weight: 600;
      transition: all 0.3s ease;
    }
    
    .filter-tabs .nav-link.active {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }
    
    .empty-state {
      text-align: center;
      padding: 60px 20px;
      color: #6c757d;
    }
    
    .empty-state i {
      font-size: 5rem;
      margin-bottom: 20px;
      opacity: 0.3;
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

  <!-- Main Sidebar Container -->
  @include('trademarks::layouts.sidebar')

  @php
  /**
   * Get ISO country code from country name for flag icons
   */
  function getCountryCode($countryName) {
    $countryMap = [
      'Saudi Arabia' => 'sa', 'United Arab Emirates' => 'ae', 'UAE' => 'ae',
      'Kuwait' => 'kw', 'Bahrain' => 'bh', 'Qatar' => 'qa', 'Oman' => 'om',
      'Jordan' => 'jo', 'Lebanon' => 'lb', 'Iraq' => 'iq', 'Yemen' => 'ye',
      'Palestine' => 'ps', 'Syria' => 'sy', 'Israel' => 'il',
      'Egypt' => 'eg', 'Morocco' => 'ma', 'Algeria' => 'dz', 'Tunisia' => 'tn',
      'Libya' => 'ly', 'Sudan' => 'sd', 'South Africa' => 'za', 'Nigeria' => 'ng',
      'United Kingdom' => 'gb', 'UK' => 'gb', 'France' => 'fr', 'Germany' => 'de',
      'Italy' => 'it', 'Spain' => 'es', 'Netherlands' => 'nl', 'Belgium' => 'be',
      'Switzerland' => 'ch', 'Austria' => 'at', 'Sweden' => 'se', 'Norway' => 'no',
      'China' => 'cn', 'Japan' => 'jp', 'South Korea' => 'kr', 'Korea' => 'kr',
      'India' => 'in', 'Indonesia' => 'id', 'Malaysia' => 'my', 'Singapore' => 'sg',
      'Thailand' => 'th', 'Vietnam' => 'vn', 'Philippines' => 'ph', 'Pakistan' => 'pk',
      'United States' => 'us', 'USA' => 'us', 'US' => 'us', 'Canada' => 'ca',
      'Mexico' => 'mx', 'Brazil' => 'br', 'Argentina' => 'ar', 'Chile' => 'cl',
      'Australia' => 'au', 'New Zealand' => 'nz', 'Russia' => 'ru', 'Turkey' => 'tr',
    ];
    
    return strtolower($countryMap[trim($countryName)] ?? 'xx');
  }
  @endphp

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Content Header -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="page-header-renewals">
          <div class="row align-items-center">
            <div class="col-sm-6">
              <h1 class="m-0">
                <i class="fas fa-sync-alt"></i> Trademark Renewals
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">Track and manage trademark renewal dates</p>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right bg-transparent mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white"><i class="fas fa-home"></i> Home</a></li>
                <li class="breadcrumb-item active text-white">Renewals</li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Statistics Row -->
        <div class="row">
          <div class="col-lg-2 col-md-4 col-sm-6">
            <div class="stats-box" style="border-left-color: #8b0000;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number" style="color: #8b0000;">{{ $overdueCount ?? 0 }}</p>
                  <p class="stats-label">Overdue</p>
                </div>
                <div>
                  <i class="fas fa-exclamation-triangle fa-3x" style="color: #8b0000; opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-2 col-md-4 col-sm-6">
            <div class="stats-box" style="border-left-color: #dc3545;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number text-danger">{{ $criticalCount ?? 0 }}</p>
                  <p class="stats-label">Critical (≤ 30)</p>
                </div>
                <div>
                  <i class="fas fa-fire fa-3x text-danger" style="opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-2 col-md-4 col-sm-6">
            <div class="stats-box" style="border-left-color: #ffc107;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number text-warning">{{ $warningCount ?? 0 }}</p>
                  <p class="stats-label">Warning (31-90)</p>
                </div>
                <div>
                  <i class="fas fa-exclamation-circle fa-3x text-warning" style="opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-2 col-md-4 col-sm-6">
            <div class="stats-box" style="border-left-color: #28a745;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number text-success">{{ $okCount ?? 0 }}</p>
                  <p class="stats-label">OK (91-180)</p>
                </div>
                <div>
                  <i class="fas fa-check-circle fa-3x text-success" style="opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-2 col-md-4 col-sm-6">
            <div class="stats-box" style="border-left-color: #17a2b8;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number text-info">{{ $futureCount ?? 0 }}</p>
                  <p class="stats-label">Future (>180)</p>
                </div>
                <div>
                  <i class="fas fa-clock fa-3x text-info" style="opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Debug Information (for development) -->
        @if(config('app.debug'))
        <div class="alert alert-info">
          <strong>Debug Info:</strong>
          Total Records: {{ $trademarkstkts->total() ?? 0 }},
          Current Page Items: {{ $trademarkstkts->count() }},
          Overdue: {{ $overdueCount ?? 0 }},
          Critical: {{ $criticalCount ?? 0 }},
          Warning: {{ $warningCount ?? 0 }},
          OK: {{ $okCount ?? 0 }},
          Future: {{ $futureCount ?? 0 }}
        </div>
        @endif

        <!-- Alert Messages -->
        @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="fas fa-check-circle"></i> {{ session('success') }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        <!-- Filter Tabs -->
        <ul class="nav nav-pills filter-tabs">
          <li class="nav-item">
            <a class="nav-link active" href="#all" data-toggle="tab">
              <i class="fas fa-list"></i> All Renewals
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#overdue" data-toggle="tab">
              <i class="fas fa-skull-crossbones"></i> Overdue
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#critical" data-toggle="tab">
              <i class="fas fa-fire"></i> Critical
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#warning" data-toggle="tab">
              <i class="fas fa-exclamation"></i> Warning
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#ok" data-toggle="tab">
              <i class="fas fa-check"></i> OK
            </a>
          </li>
        </ul>

        <!-- Renewals Table -->
        <div class="card renewals-card">
          <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <h3 class="card-title mb-0">
              <i class="fas fa-sync-alt"></i> Trademark Renewal Schedule
            </h3>
            <div class="card-tools">
              <span class="badge badge-light">{{ $trademarkstkts->total() }} Trademarks</span>
            </div>
          </div>
          <div class="card-body p-0">
            @if($trademarkstkts->count() > 0)
            <div class="table-responsive">
              <table id="renewalsTable" class="table table-hover table-striped mb-0">
                <thead class="bg-light">
                  <tr>
                    <th style="width: 120px;">
                      <i class="fas fa-hashtag"></i> Reference
                    </th>
                    <th>
                      <i class="fas fa-trademark"></i> Trademark
                    </th>
                    <th style="width: 100px;" class="text-center">
                      <i class="far fa-image"></i> Logo
                    </th>
                    <th style="width: 140px;">
                      <i class="fas fa-globe"></i> Country
                    </th>
                    <th>
                      <i class="fas fa-user"></i> Client
                    </th>
                    <th style="width: 180px;">
                      <i class="far fa-calendar-check"></i> Renewal Date
                    </th>
                    <th style="width: 140px;" class="text-center">
                      <i class="fas fa-hourglass-half"></i> Time Until
                    </th>
                    <th style="width: 150px;">
                      <i class="fas fa-info-circle"></i> Status
                    </th>
                    <th style="width: 120px;" class="text-center">
                      <i class="fas fa-cog"></i> Actions
                    </th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($trademarkstkts as $trademarkstkt)
                  @php
                    $today = \Carbon\Carbon::today();
                    $renewalDate = \Carbon\Carbon::parse($trademarkstkt->renewal_date);
                    $daysUntil = (int) $today->diffInDays($renewalDate, false);
                    
                    // Check if renewal is marked as done
                    $isDone = isset($trademarkstkt->renewal_status) && $trademarkstkt->renewal_status === 'done';
                    
                    // Determine urgency - OVERDUE has highest priority
                    if($isDone) {
                      $rowClass = 'renewal-row-completed';
                      $badgeClass = 'renewal-ok';
                      $urgencyText = 'COMPLETED';
                      $dotColor = '#28a745';
                    } elseif($daysUntil < 0) {  // OVERDUE - date is in the past
                      $rowClass = 'renewal-row-overdue';
                      $badgeClass = 'renewal-overdue';
                      $urgencyText = 'OVERDUE';
                      $dotColor = '#8b0000';
                      $daysUntil = abs($daysUntil); // Show positive number for days overdue
                    } elseif($daysUntil <= 30) {
                      $rowClass = 'renewal-row-critical';
                      $badgeClass = 'renewal-critical';
                      $urgencyText = 'URGENT';
                      $dotColor = '#dc3545';
                    } elseif($daysUntil <= 90) {
                      $rowClass = 'renewal-row-warning';
                      $badgeClass = 'renewal-warning';
                      $urgencyText = 'WARNING';
                      $dotColor = '#ffc107';
                    } elseif($daysUntil <= 180) {
                      $rowClass = 'renewal-row-ok';
                      $badgeClass = 'renewal-ok';
                      $urgencyText = 'OK';
                      $dotColor = '#28a745';
                    } else {
                      $rowClass = 'renewal-row-future';
                      $badgeClass = 'renewal-future';
                      $urgencyText = 'FUTURE';
                      $dotColor = '#17a2b8';
                    }
                    
                    $countryCode = getCountryCode($trademarkstkt->country_name ?? '');
                  @endphp
                  <tr class="{{ $rowClass }}">
                    <td><strong>{{ $trademarkstkt->clientref }}</strong></td>
                    <td>
                      <div class="font-weight-bold">{{ $trademarkstkt->trademark_name }}</div>
                      @if($trademarkstkt->register_no)
                        <small class="text-muted">Reg: {{ $trademarkstkt->register_no }}</small>
                      @endif
                    </td>
                    <td class="text-center">
                      @if($trademarkstkt->img_paths)
                        <img src="/public/TradeMarksLogo/{{ $trademarkstkt->img_paths }}" 
                             class="trademark-logo" 
                             alt="Logo">
                      @else
                        <div class="trademark-logo d-flex align-items-center justify-content-center">
                          <i class="fas fa-image text-muted"></i>
                        </div>
                      @endif
                    </td>
                    <td>
                      @if($countryCode !== 'xx')
                        <span class="fi fi-{{ $countryCode }} country-flag" title="{{ $trademarkstkt->country_name }}"></span>
                      @else
                        <i class="fas fa-globe" style="margin-right: 8px;"></i>
                      @endif
                      <span class="country-name">{{ $trademarkstkt->country_name }}</span>
                    </td>
                    <td>{{ $trademarkstkt->client_name ?? 'N/A' }}</td>
                    <td>
                      <div class="renewal-date-box">
                        <div class="renewal-date">
                          <i class="far fa-calendar-alt"></i>
                          {{ $renewalDate->format('M d, Y') }}
                        </div>
                        <div class="days-until">
                          <i class="fas fa-clock"></i>
                          {{ $renewalDate->diffForHumans() }}
                        </div>
                      </div>
                    </td>
                    <td class="text-center">
                      <div class="renewal-badge {{ $badgeClass }}">
                        <div>
                          <strong style="font-size: 1.1rem;">{{ $daysUntil }}</strong>
                          <div style="font-size: 0.7rem; margin-top: 2px;">
                            @if($urgencyText === 'OVERDUE')
                              {{ $daysUntil == 1 ? 'DAY LATE' : 'DAYS LATE' }}
                            @else
                              {{ $daysUntil == 1 ? 'DAY' : 'DAYS' }}
                            @endif
                          </div>
                        </div>
                      </div>
                    </td>
                    <td>
                      <span class="urgency-dot" style="background-color: {{ $dotColor }};"></span>
                      <span class="status-badge" style="background-color: {{ $dotColor }}20; color: {{ $dotColor }}; border: 1px solid {{ $dotColor }};">
                        {{ $urgencyText }}
                      </span>
                    </td>
                    <td class="text-center">
                      <a href="{{ route('trademarkstkts.show', $trademarkstkt->id) }}" 
                         class="btn btn-sm btn-info"
                         title="View Details">
                        <i class="fas fa-eye"></i> View
                      </a>
                      
                      @if($trademarkstkt->renewal_status !== 'done')
                      <form action="{{ route('trademarkstkts.renewals.markDone', $trademarkstkt->id) }}" 
                            method="POST" 
                            style="display: inline-block;"
                            onsubmit="return confirm('Are you sure you want to mark this renewal as done?');">
                        @csrf
                        <button type="submit" 
                                class="btn btn-sm btn-success"
                                title="Mark as Done">
                          <i class="fas fa-check"></i> Done
                        </button>
                      </form>
                      @else
                      <span class="badge badge-success" title="Already marked as done">
                        <i class="fas fa-check-circle"></i> Completed
                      </span>
                      @endif
                    </td>
                  </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            
            <!-- Pagination -->
            <div class="card-footer bg-light">
              <div class="d-flex justify-content-between align-items-center">
                <div class="text-muted">
                  Showing {{ $trademarkstkts->firstItem() ?? 0 }} to {{ $trademarkstkts->lastItem() ?? 0 }} of {{ $trademarkstkts->total() }} entries
                </div>
                <div>
                  {!! $trademarkstkts->links() !!}
                </div>
              </div>
            </div>
            @else
            <div class="empty-state">
              <i class="fas fa-calendar-check"></i>
              <h5>No Upcoming Renewals</h5>
              <p class="text-muted">
                There are no trademarks with upcoming renewal dates.<br>
                All renewals may have already passed or no renewal dates are set.
              </p>
              <a href="{{ route('trademarkstkts.index') }}" class="btn btn-primary mt-3">
                <i class="fas fa-list"></i> View All Trademarks
              </a>
            </div>
            @endif
          </div>
        </div>

      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->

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
$(document).ready(function() {
  // Initialize DataTables
  const renewalsTable = $("#renewalsTable").DataTable({
    "responsive": true,
    "lengthChange": true,
    "autoWidth": false,
    "pageLength": 25,
    "order": [[5, "asc"]], // Sort by renewal date
    "language": {
      "search": "Search renewals:",
      "lengthMenu": "Show _MENU_ renewals per page",
      "info": "Showing _START_ to _END_ of _TOTAL_ renewals",
      "infoEmpty": "No renewals to show",
      "infoFiltered": "(filtered from _MAX_ total renewals)",
      "zeroRecords": "No matching renewals found",
      "emptyTable": "No renewal dates available"
    },
    "buttons": [
      {
        extend: 'copy',
        className: 'btn btn-sm btn-secondary',
        text: '<i class="fas fa-copy"></i> Copy'
      },
      {
        extend: 'csv',
        className: 'btn btn-sm btn-secondary',
        text: '<i class="fas fa-file-csv"></i> CSV'
      },
      {
        extend: 'excel',
        className: 'btn btn-sm btn-secondary',
        text: '<i class="fas fa-file-excel"></i> Excel',
        title: 'Trademark Renewals - ' + new Date().toLocaleDateString()
      },
      {
        extend: 'pdf',
        className: 'btn btn-sm btn-secondary',
        text: '<i class="fas fa-file-pdf"></i> PDF',
        title: 'Trademark Renewals',
        orientation: 'landscape'
      },
      {
        extend: 'print',
        className: 'btn btn-sm btn-secondary',
        text: '<i class="fas fa-print"></i> Print'
      }
    ]
  });

  renewalsTable.buttons().container().appendTo('#renewalsTable_wrapper .col-md-6:eq(0)');

  // Tab filtering
  $('.filter-tabs a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
    const target = $(e.target).attr('href');
    
    if (target === '#all') {
      renewalsTable.search('').draw();
    } else if (target === '#overdue') {
      renewalsTable.search('OVERDUE').draw();
    } else if (target === '#critical') {
      renewalsTable.search('URGENT').draw();
    } else if (target === '#warning') {
      renewalsTable.search('WARNING').draw();
    } else if (target === '#ok') {
      renewalsTable.search('OK').draw();
    }
  });

  // Tooltip initialization
  $('[data-toggle="tooltip"]').tooltip();

  // Auto-hide alerts
  setTimeout(function() {
    $('.alert').fadeOut('slow');
  }, 5000);
});
</script>

</body>
</html>

