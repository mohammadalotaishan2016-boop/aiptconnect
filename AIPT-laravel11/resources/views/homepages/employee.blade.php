<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>My Tasks - {{ config('app.name') }}</title>

  @include('layouts.headerscript')
  
  <!-- SweetAlert2 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  
  <!-- Flag Icons CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@6.14.0/css/flag-icons.min.css">
  
  <style>
    .deadline-card {
      border-left: 4px solid #dc3545;
      box-shadow: 0 0 10px rgba(220, 53, 69, 0.1);
    }
    
    .tasks-card {
      border-left: 4px solid #007bff;
      box-shadow: 0 0 10px rgba(0, 123, 255, 0.1);
    }
    
    .deadline-badge {
      padding: 8px 12px;
      border-radius: 8px;
      font-weight: 600;
      font-size: 0.85rem;
      display: inline-block;
      min-width: 100px;
      text-align: center;
    }
    
    .deadline-critical {
      background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
      color: white;
      box-shadow: 0 2px 6px rgba(220, 53, 69, 0.4);
      animation: pulse-critical 2s infinite;
    }
    
    .deadline-warning {
      background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
      color: white;
      box-shadow: 0 2px 6px rgba(231, 76, 60, 0.4);
    }
    
    .deadline-ok {
      background: linear-gradient(135deg, #f39c12 0%, #d68910 100%);
      color: white;
      box-shadow: 0 2px 6px rgba(243, 156, 18, 0.4);
    }
    
    @keyframes pulse-critical {
      0%, 100% {
        transform: scale(1);
        box-shadow: 0 2px 6px rgba(220, 53, 69, 0.4);
      }
      50% {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(220, 53, 69, 0.6);
      }
    }
    
    .overdue-info {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 5px;
    }
    
    .overdue-days {
      font-size: 1.2rem;
      font-weight: bold;
      line-height: 1;
    }
    
    .overdue-label {
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      opacity: 0.9;
    }
    
    .overdue-date {
      font-size: 0.75rem;
      margin-top: 4px;
      padding-top: 4px;
      border-top: 1px solid rgba(255,255,255,0.3);
      opacity: 0.8;
    }
    
    .deadline-info-box {
      background: #fff5f5;
      padding: 10px 12px;
      border-radius: 8px;
      border-left: 3px solid #dc3545;
    }
    
    .deadline-info-box .deadline-date {
      font-size: 0.9rem;
      color: #495057;
      font-weight: 600;
    }
    
    .deadline-info-box .deadline-time-ago {
      font-size: 0.75rem;
      color: #6c757d;
      margin-top: 3px;
    }
    
    .urgency-indicator {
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
    
    .urgency-critical {
      background-color: #dc3545;
    }
    
    .urgency-warning {
      background-color: #e74c3c;
    }
    
    .urgency-ok {
      background-color: #f39c12;
    }
    
    /* Row background colors based on urgency - ALL RED since all are passed deadlines */
    .deadline-row-critical {
      background: linear-gradient(90deg, rgba(220, 53, 69, 0.18) 0%, rgba(220, 53, 69, 0.08) 100%) !important;
      border-left: 5px solid #dc3545;
      transition: all 0.3s ease;
      animation: row-pulse 3s infinite;
    }
    
    @keyframes row-pulse {
      0%, 100% {
        border-left-color: #dc3545;
        background: linear-gradient(90deg, rgba(220, 53, 69, 0.18) 0%, rgba(220, 53, 69, 0.08) 100%);
      }
      50% {
        border-left-color: #ff1a1a;
        background: linear-gradient(90deg, rgba(220, 53, 69, 0.25) 0%, rgba(220, 53, 69, 0.12) 100%);
      }
    }
    
    .deadline-row-critical:hover {
      background: linear-gradient(90deg, rgba(220, 53, 69, 0.30) 0%, rgba(220, 53, 69, 0.15) 100%) !important;
      box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
      transform: translateX(2px);
    }
    
    .deadline-row-warning {
      background: linear-gradient(90deg, rgba(220, 53, 69, 0.12) 0%, rgba(220, 53, 69, 0.05) 100%) !important;
      border-left: 5px solid #dc3545;
      transition: all 0.3s ease;
    }
    
    .deadline-row-warning:hover {
      background: linear-gradient(90deg, rgba(220, 53, 69, 0.20) 0%, rgba(220, 53, 69, 0.10) 100%) !important;
      box-shadow: 0 3px 10px rgba(220, 53, 69, 0.35);
      transform: translateX(2px);
    }
    
    .deadline-row-ok {
      background: linear-gradient(90deg, rgba(220, 53, 69, 0.08) 0%, rgba(220, 53, 69, 0.03) 100%) !important;
      border-left: 4px solid #dc3545;
      transition: all 0.3s ease;
    }
    
    .deadline-row-ok:hover {
      background: linear-gradient(90deg, rgba(220, 53, 69, 0.15) 0%, rgba(220, 53, 69, 0.06) 100%) !important;
      box-shadow: 0 3px 10px rgba(220, 53, 69, 0.3);
      transform: translateX(2px);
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
    
    .deadline-info-cell {
      min-width: 180px;
    }
    
    .overdue-cell {
      min-width: 120px;
    }
    
    /* Remove default hover on colored rows */
    .deadline-row-critical.table-hover tbody tr:hover,
    .deadline-row-warning.table-hover tbody tr:hover,
    .deadline-row-ok.table-hover tbody tr:hover {
      background-color: inherit !important;
    }
    
    /* Critical row priority indicator */
    .deadline-row-critical td:first-child::before {
      content: '';
      position: absolute;
      left: 0;
      top: 50%;
      transform: translateY(-50%);
      width: 5px;
      height: 60%;
      background: #dc3545;
      border-radius: 0 3px 3px 0;
    }
    
    .deadline-row-critical td:first-child {
      position: relative;
      font-weight: 700;
    }
    
    .deadline-row-warning td:first-child {
      font-weight: 600;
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
    
    .page-header-custom {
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
    }
    
    .stats-number {
      font-size: 2.5rem;
      font-weight: bold;
      color: #007bff;
      margin: 0;
    }
    
    .stats-label {
      color: #6c757d;
      font-size: 0.9rem;
      text-transform: uppercase;
      margin: 0;
    }
    
    .btn-mark-done {
      transition: all 0.3s ease;
    }
    
    .btn-mark-done:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
    }
    
    .table-responsive {
      border-radius: 8px;
      overflow: hidden;
    }
    
    .card-header-custom {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border: none;
      padding: 15px 20px;
    }
    
    .alert-dismissible .close {
      padding: 0.5rem 1.25rem;
    }
    
    .status-badge {
      padding: 6px 12px;
      border-radius: 15px;
      font-weight: 600;
      font-size: 0.8rem;
    }
    
    .action-buttons .btn {
      margin: 2px;
    }
    
    .empty-state {
      text-align: center;
      padding: 40px 20px;
      color: #6c757d;
    }
    
    .empty-state i {
      font-size: 4rem;
      margin-bottom: 15px;
      opacity: 0.3;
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
    
    .country-cell {
      white-space: nowrap;
    }
    
    .country-name {
      vertical-align: middle;
      font-weight: 500;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  <!-- Navbar -->
  @include('layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
    @include('layouts.sidebar')

  @php
  /**
   * Get ISO country code from country name for flag icons
   * @param string $countryName
   * @return string ISO 3166-1 alpha-2 code (lowercase)
   */
  function getCountryCode($countryName) {
    $countryMap = [
      // Middle East
      'Saudi Arabia' => 'sa', 'United Arab Emirates' => 'ae', 'UAE' => 'ae',
      'Kuwait' => 'kw', 'Bahrain' => 'bh', 'Qatar' => 'qa', 'Oman' => 'om',
      'Jordan' => 'jo', 'Lebanon' => 'lb', 'Iraq' => 'iq', 'Yemen' => 'ye',
      'Palestine' => 'ps', 'Syria' => 'sy', 'Israel' => 'il',
      // Africa
      'Egypt' => 'eg', 'Morocco' => 'ma', 'Algeria' => 'dz', 'Tunisia' => 'tn',
      'Libya' => 'ly', 'Sudan' => 'sd', 'South Africa' => 'za', 'Nigeria' => 'ng',
      'Kenya' => 'ke', 'Ethiopia' => 'et', 'Ghana' => 'gh', 'Tanzania' => 'tz',
      // Europe
      'United Kingdom' => 'gb', 'UK' => 'gb', 'France' => 'fr', 'Germany' => 'de',
      'Italy' => 'it', 'Spain' => 'es', 'Netherlands' => 'nl', 'Belgium' => 'be',
      'Switzerland' => 'ch', 'Austria' => 'at', 'Sweden' => 'se', 'Norway' => 'no',
      'Denmark' => 'dk', 'Finland' => 'fi', 'Poland' => 'pl', 'Greece' => 'gr',
      'Portugal' => 'pt', 'Ireland' => 'ie', 'Czech Republic' => 'cz', 'Hungary' => 'hu',
      'Romania' => 'ro', 'Bulgaria' => 'bg', 'Croatia' => 'hr', 'Serbia' => 'rs',
      // Asia
      'China' => 'cn', 'Japan' => 'jp', 'South Korea' => 'kr', 'Korea' => 'kr',
      'India' => 'in', 'Indonesia' => 'id', 'Malaysia' => 'my', 'Singapore' => 'sg',
      'Thailand' => 'th', 'Vietnam' => 'vn', 'Philippines' => 'ph', 'Pakistan' => 'pk',
      'Bangladesh' => 'bd', 'Sri Lanka' => 'lk', 'Myanmar' => 'mm', 'Cambodia' => 'kh',
      'Turkey' => 'tr', 'Iran' => 'ir', 'Afghanistan' => 'af', 'Kazakhstan' => 'kz',
      // Americas
      'United States' => 'us', 'USA' => 'us', 'US' => 'us', 'Canada' => 'ca',
      'Mexico' => 'mx', 'Brazil' => 'br', 'Argentina' => 'ar', 'Chile' => 'cl',
      'Colombia' => 'co', 'Peru' => 'pe', 'Venezuela' => 've', 'Ecuador' => 'ec',
      // Oceania
      'Australia' => 'au', 'New Zealand' => 'nz', 'Fiji' => 'fj',
      // Other
      'Russia' => 'ru', 'Ukraine' => 'ua', 'Belarus' => 'by',
    ];
    
    $countryName = trim($countryName);
    return strtolower($countryMap[$countryName] ?? 'xx'); // 'xx' for unknown countries
  }
  @endphp

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="page-header-custom">
          <div class="row align-items-center">
          <div class="col-sm-6">
              <h1 class="m-0">
                <i class="fas fa-tasks"></i> My Assigned Tasks
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">Manage your trademark tickets and deadlines</p>
          </div>
          <div class="col-sm-6 text-sm-right">
              @if(Route::has('poa.dashboard') && auth()->user()->canEnterPoa())
              <a href="{{ route('poa.dashboard') }}" class="btn btn-light mb-2">
                <i class="fas fa-file-signature"></i> Power of Attorney
              </a>
              @endif
              <ol class="breadcrumb float-sm-right bg-transparent mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white"><i class="fas fa-home"></i> Home</a></li>
                <li class="breadcrumb-item active text-white">Tasks</li>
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
          <div class="col-lg-6 col-12">
            <div class="stats-box">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number text-danger">{{ count($excceded_deadlinesArr) }}</p>
                  <p class="stats-label">Passed Deadlines</p>
                </div>
                <div>
                  <i class="fas fa-exclamation-triangle fa-3x text-danger" style="opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-12">
            <div class="stats-box" style="border-left-color: #28a745;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number text-success">{{ $trademarkstkts->total() }}</p>
                  <p class="stats-label">Active Trademark Tasks</p>
                </div>
                <div>
                  <i class="fas fa-trademark fa-3x text-success" style="opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Alert Messages -->
        @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="fas fa-check-circle"></i> {{ session('success') }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        <!-- Passed Deadline TradeMarks -->
        <div class="card deadline-card">
          <div class="card-header card-header-custom">
            <h3 class="card-title mb-0">
              <i class="fas fa-exclamation-triangle"></i> Passed Deadline Trademarks
            </h3>
            <div class="card-tools">
              <span class="badge badge-light">{{ count($excceded_deadlinesArr) }} Items</span>
            </div>
          </div>
          <div class="card-body p-0">
            @if(count($excceded_deadlinesArr) > 0)
            <div class="table-responsive">
              <table id="deadlinesTable" class="table table-hover table-striped mb-0">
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
                    <th style="width: 150px;">
                      <i class="fas fa-info-circle"></i> Status
                        </th>
                    <th style="width: 200px;">
                      <i class="far fa-calendar-alt"></i> Deadline Information
                        </th>
                    <th style="width: 140px;" class="text-center">
                      <i class="fas fa-exclamation-triangle"></i> Overdue Status
                        </th>
                    <th style="width: 200px;" class="text-center">
                      <i class="fas fa-cog"></i> Actions
                        </th>
                    </tr>
                  </thead>
                  <tbody>
                  @foreach ($excceded_deadlinesArr as $index => $deadline)
                  @php
                    $today = \Carbon\Carbon::today();
                    $deadlineDate = \Carbon\Carbon::parse($deadline['notification']);
                    $daysOverdue = abs((int) $today->diffInDays($deadlineDate, true));
                    $rowClass = $daysOverdue < 5 ? 'deadline-row-critical' : ($daysOverdue < 10 ? 'deadline-row-warning' : 'deadline-row-ok');
                  @endphp
                  <tr id="deadline-row-{{ $index }}" class="{{ $rowClass }}">
                    <td><strong>{{ $deadline['info']->aiptref }}</strong></td>
                    <td>
                      <div class="font-weight-bold">{{ $deadline['info']->trademark_name }}</div>
                    </td>
                    <td class="text-center">
                      @if($deadline['info']->img_paths)
                        <img src="/public/TradeMarksLogo/{{ $deadline['info']->img_paths }}" 
                             class="trademark-logo" 
                             alt="Logo"
                              ">
                      @else
                        <div class="trademark-logo d-flex align-items-center justify-content-center">
                          <i class="fas fa-image text-muted"></i>
                        </div>
                      @endif
                    </td>
                    <td class="country-cell">
                      @if(isset($deadline['info']->country_name))
                        @php
                          $countryCode = getCountryCode($deadline['info']->country_name);
                        @endphp
                        @if($countryCode !== 'xx')
                          <span class="fi fi-{{ $countryCode }} country-flag" title="{{ $deadline['info']->country_name }}"></span>
                        @else
                          <i class="fas fa-globe" style="margin-right: 8px;"></i>
                        @endif
                        <span class="country-name">{{ $deadline['info']->country_name }}</span>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td>
                      <?php $methode = DB::table('methodes')->where('methodes.id','=',$deadline['info']->methode_id)->select('_methode_name','color')->first();?>
                      @if($methode)
                        <span class="status-badge" style="background-color: {{ $methode->color }}20; color: {{ $methode->color }}; border: 1px solid {{ $methode->color }};">
                          {{ $methode->_methode_name }}
                        </span>
                      @endif
                    </td>
                            @php
                            $today = \Carbon\Carbon::today();
                      $deadlineDate = \Carbon\Carbon::parse($deadline['notification']);
                      $differenceInDays = abs((int) $today->diffInDays($deadlineDate, true));
                      $badgeClass = $differenceInDays < 5 ? 'deadline-critical' : ($differenceInDays < 10 ? 'deadline-warning' : 'deadline-ok');
                      $urgencyClass = $differenceInDays < 5 ? 'urgency-critical' : ($differenceInDays < 10 ? 'urgency-warning' : 'urgency-ok');
                      $urgencyText = $differenceInDays < 5 ? 'URGENT' : ($differenceInDays < 10 ? 'HIGH PRIORITY' : 'OVERDUE');
                            @endphp
                    <td class="deadline-info-cell">
                      <div class="deadline-info-box">
                        <div class="d-flex align-items-center">
                          <span class="urgency-indicator {{ $urgencyClass }}"></span>
                          <div>
                            <div class="deadline-date">
                              <i class="far fa-calendar-times"></i>
                              {{ \Carbon\Carbon::parse($deadline['notification'])->format('M d, Y') }}
                            </div>
                            <div class="deadline-time-ago">
                              <i class="fas fa-history"></i>
                              {{ \Carbon\Carbon::parse($deadline['notification'])->diffForHumans() }}
                            </div>
                          </div>
                        </div>
                      </div>
                    </td>
                    <td class="text-center overdue-cell">
                      <div class="deadline-badge {{ $badgeClass }}">
                        <div class="overdue-info">
                          <div class="overdue-days">
                            {{ $differenceInDays }}
                          </div>
                          <div class="overdue-label">
                            {{ $differenceInDays == 1 ? 'DAY' : 'DAYS' }}
                          </div>
                          <div class="overdue-label" style="font-size: 0.65rem; margin-top: 2px;">
                            {{ $urgencyText }}
                          </div>
                        </div>
                      </div>
                            </td>
                    <td class="text-center action-buttons">
                      <a href="{{ route('trademarkstkts.show', $deadline['info']->id) }}" 
                         class="btn btn-sm btn-info"
                         title="View Details">
                        <i class="fas fa-eye"></i> View
                      </a>
                      <button type="button" 
                              class="btn btn-sm btn-success btn-mark-done" 
                              data-deadline-index="{{ $index }}"
                              data-trademark-id="{{ $deadline['info']->id }}"
                              title="Mark as Done">
                        <i class="fas fa-check"></i> Mark Done
                      </button>
                            </td>
                        </tr>
                  @endforeach
                  </tbody>
                </table>
              </div>
            @else
            <div class="empty-state">
              <i class="fas fa-check-circle text-success"></i>
              <h5>No Passed Deadlines</h5>
              <p class="text-muted">All your deadlines are up to date!</p>
            </div>
            @endif
          </div>
            </div>

        <!-- Active Trademark Tickets -->
        <div class="card tasks-card mt-4">
          <div class="card-header card-header-custom">
            <h3 class="card-title mb-0">
              <i class="fas fa-trademark"></i> Active Trademark Tickets
            </h3>
            <div class="card-tools">
              <span class="badge badge-light">{{ $trademarkstkts->total() }} Total</span>
            </div>
          </div>
          <div class="card-body p-0">
            @if($trademarkstkts->count() > 0)
            <div class="table-responsive">
              <table id="activeTasksTable" class="table table-hover table-striped mb-0">
                <thead class="bg-light">
                  <tr>
                    <th style="width: 120px;">Reference</th>
                    <th>Procedure</th>
                    <th>Applicant</th>
                    <th>Trademark</th>
                    <th style="width: 100px;">Logo</th>
                    <th style="width: 80px;">Class</th>
                    <th>Reg. No.</th>
                    <th>Country</th>
                    <th>Client</th>
                    <th style="width: 150px;">Status</th>
                    <th>Assigned To</th>
                    <th style="width: 120px;" class="text-center">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                  @foreach ($trademarkstkts as $trademarkstkt)
                    <tr>                                          
                    <td><strong>{{ $trademarkstkt->clientref }}</strong></td>
                    <td>
                      <span class="badge badge-secondary">{{ $trademarkstkt->procedure_name ?? 'N/A' }}</span>
                    </td>
                    <td>{{ $trademarkstkt->apname ?? 'N/A' }}</td>
                    <td>
                      <div class="font-weight-bold">{{ $trademarkstkt->trademark_name }}</div>
                    </td>
                    <td class="text-center">
                      @if($trademarkstkt->img_paths)
                        <img src="/public/TradeMarksLogo/{{ $trademarkstkt->img_paths }}" 
                             class="trademark-logo" 
                             alt="Logo"
                              ">
                      @else
                        <div class="trademark-logo d-flex align-items-center justify-content-center">
                          <i class="fas fa-image text-muted"></i>
                        </div>
                      @endif
                    </td>
                    <td>
                      @if($trademarkstkt->class)
                        <span class="badge badge-info">{{ $trademarkstkt->class }}</span>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td>{{ $trademarkstkt->register_no ?? '-' }}</td>
                    <td class="country-cell">
                      @php
                        $countryCode = getCountryCode($trademarkstkt->country_name ?? '');
                      @endphp
                      @if($countryCode !== 'xx')
                        <span class="fi fi-{{ $countryCode }} country-flag" title="{{ $trademarkstkt->country_name }}"></span>
                      @else
                        <i class="fas fa-globe" style="margin-right: 8px;"></i>
                      @endif
                      <span class="country-name">{{ $trademarkstkt->country_name }}</span>
                    </td>
                    <td>{{ $trademarkstkt->client_name ?? 'N/A' }}</td>
                    <td>
                      <span class="status-badge" style="background-color: {{ $trademarkstkt->color }}20; color: {{ $trademarkstkt->color }}; border: 1px solid {{ $trademarkstkt->color }};">
                        {{ $trademarkstkt->_methode_name }}
                      </span>
                    </td>
                    <td>
                      <small>
                        <i class="fas fa-user"></i> {{ $trademarkstkt->name }}
                      </small>
                    </td>
                    <td class="text-center action-buttons">
                      <a href="{{ route('trademarkstkts.show', $trademarkstkt->id) }}" 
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
              <i class="fas fa-inbox"></i>
              <h5>No Active Tasks</h5>
              <p class="text-muted">You don't have any active trademark tasks assigned.</p>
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

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
  // Setup CSRF token for AJAX requests
  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
  });

  // Initialize DataTables for Deadlines Table
  @if(count($excceded_deadlinesArr) > 0)
  const deadlinesTable = $("#deadlinesTable").DataTable({
    "responsive": true,
    "lengthChange": true,
      "autoWidth": false,
    "pageLength": 10,
    "order": [[6, "desc"]], // Sort by overdue days (column 6 now with country added)
    "language": {
      "search": "Search deadlines:",
      "lengthMenu": "Show _MENU_ deadlines per page",
      "info": "Showing _START_ to _END_ of _TOTAL_ deadlines",
      "infoEmpty": "No deadlines to show",
      "infoFiltered": "(filtered from _MAX_ total deadlines)",
      "zeroRecords": "No matching deadlines found",
      "emptyTable": "No passed deadlines at this time"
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
        text: '<i class="fas fa-file-excel"></i> Excel'
      },
      {
        extend: 'pdf',
        className: 'btn btn-sm btn-secondary',
        text: '<i class="fas fa-file-pdf"></i> PDF'
      },
      {
        extend: 'print',
        className: 'btn btn-sm btn-secondary',
        text: '<i class="fas fa-print"></i> Print'
      }
    ]
  });

  deadlinesTable.buttons().container().appendTo('#deadlinesTable_wrapper .col-md-6:eq(0)');
  @endif

  // Initialize DataTable for Active Tasks
  @if($trademarkstkts->count() > 0)
  const activeTasksTable = $("#activeTasksTable").DataTable({
      "responsive": true,
    "lengthChange": true,
    "autoWidth": false,
    "pageLength": 10,
    "order": [[0, "asc"]],
    "language": {
      "search": "Search tasks:",
      "lengthMenu": "Show _MENU_ tasks per page",
      "info": "Showing _START_ to _END_ of _TOTAL_ tasks",
      "infoEmpty": "No tasks to show",
      "infoFiltered": "(filtered from _MAX_ total tasks)",
      "zeroRecords": "No matching tasks found",
      "emptyTable": "No active tasks assigned"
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
        text: '<i class="fas fa-file-excel"></i> Excel'
      },
      {
        extend: 'pdf',
        className: 'btn btn-sm btn-secondary',
        text: '<i class="fas fa-file-pdf"></i> PDF'
      },
      {
        extend: 'print',
        className: 'btn btn-sm btn-secondary',
        text: '<i class="fas fa-print"></i> Print'
      }
    ]
  });

  activeTasksTable.buttons().container().appendTo('#activeTasksTable_wrapper .col-md-6:eq(0)');
  @endif

  // Mark as Done functionality
  $('.btn-mark-done').on('click', function() {
    const $button = $(this);
    const deadlineIndex = $button.data('deadline-index');
    const trademarkId = $button.data('trademark-id');
    const $row = $button.closest('tr');

    Swal.fire({
      title: 'Mark Deadline as Done?',
      text: "This will mark this deadline as completed. This action can be undone later if needed.",
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#28a745',
      cancelButtonColor: '#6c757d',
      confirmButtonText: '<i class="fas fa-check"></i> Yes, Mark as Done',
      cancelButtonText: '<i class="fas fa-times"></i> Cancel',
      showLoaderOnConfirm: true,
      allowOutsideClick: () => !Swal.isLoading(),
      preConfirm: () => {
        return $.ajax({
          url: '{{ route("home.markDeadlineDone") }}',
          method: 'POST',
          data: {
            _token: $('meta[name="csrf-token"]').attr('content'),
            trademark_id: trademarkId
          }
        }).then(response => {
          return response;
        }).catch(error => {
          Swal.showValidationMessage(
            `Request failed: ${error.responseJSON?.message || error.statusText}`
          );
        });
      }
    }).then((result) => {
      if (result.isConfirmed) {
        // Success - Remove row with animation
        $row.fadeOut(400, function() {
          @if(count($excceded_deadlinesArr) > 0)
          deadlinesTable.row($row).remove().draw(false);
          @else
          $row.remove();
          @endif
          
          // Update statistics
          const currentCount = parseInt($('.stats-number.text-danger').text());
          $('.stats-number.text-danger').text(currentCount - 1);
          
          // Check if table is empty
          const remainingRows = $('#deadlinesTable tbody tr').length;
          if (remainingRows === 0) {
            $('.deadline-card .card-body').html(`
              <div class="empty-state">
                <i class="fas fa-check-circle text-success"></i>
                <h5>No Passed Deadlines</h5>
                <p class="text-muted">All your deadlines are up to date!</p>
              </div>
            `);
          }
          
          // Update badge count
          const badgeCount = parseInt($('.deadline-card .badge').text().split(' ')[0]);
          $('.deadline-card .badge').text((badgeCount - 1) + ' Items');
        });
        
        Swal.fire({
          icon: 'success',
          title: 'Marked as Done!',
          text: 'The deadline has been successfully marked as completed.',
          timer: 3000,
          showConfirmButton: false,
          toast: true,
          position: 'top-end'
        });
      }
    });
  });

  // Auto-hide alerts after 5 seconds
  setTimeout(function() {
    $('.alert').fadeOut('slow');
  }, 5000);

  // Tooltip initialization
  $('[data-toggle="tooltip"]').tooltip();

  // Add hover effect to table rows
  $('.table tbody tr').hover(
    function() {
      $(this).addClass('bg-light');
    },
    function() {
      $(this).removeClass('bg-light');
    }
  );
});

// Refresh page statistics
function refreshStats() {
  location.reload();
}

// Print function
function printDeadlines() {
  window.print();
}
</script>

<!-- Print Styles -->
<style media="print">
  .sidebar-mini, .main-sidebar, .main-header, .content-header, .card-tools, .action-buttons, .breadcrumb {
    display: none !important;
  }
  
  .content-wrapper, .card {
    margin: 0 !important;
    padding: 0 !important;
    box-shadow: none !important;
  }
  
  .trademark-logo {
    max-width: 50px !important;
    max-height: 50px !important;
  }
  
  body {
    font-size: 10pt !important;
  }
  
  table {
    page-break-inside: auto;
  }
  
  tr {
    page-break-inside: avoid;
    page-break-after: auto;
  }
</style>

</body>
</html>
