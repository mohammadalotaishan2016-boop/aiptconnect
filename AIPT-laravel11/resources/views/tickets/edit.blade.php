<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trademark Details - {{ $trademarkstkt[0]->trademark_name ?? 'N/A' }}</title>
  
  @include('layouts.headerscript')
  
  <!-- Custom Styles for Modern UI -->
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%);
      --danger-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    /* Page Header with Gradient */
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

    .page-header .breadcrumb {
      background: rgba(255, 255, 255, 0.2);
      border-radius: 30px;
      padding: 0.5rem 1rem;
    }

    .page-header .breadcrumb-item a {
      color: white;
      text-decoration: none;
      font-weight: 500;
    }

    .page-header .breadcrumb-item.active {
      color: rgba(255, 255, 255, 0.8);
    }

    /* Sticky Action Bar */
    .action-bar {
      position: sticky;
      top: 60px;
      z-index: 1000;
      background: white;
      padding: 1rem 0;
      margin-bottom: 2rem;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
      transition: all 0.3s ease;
    }

    .action-bar.scrolled {
      box-shadow: var(--hover-shadow);
    }

    .action-bar .btn-group-custom {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
    }

    .btn-modern {
      padding: 0.75rem 1.5rem;
      border-radius: 10px;
      font-weight: 600;
      border: none;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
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
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .btn-primary-modern {
      background: var(--primary-gradient);
      color: white;
    }

    .btn-success-modern {
      background: var(--success-gradient);
      color: white;
    }

    .btn-warning-modern {
      background: var(--warning-gradient);
      color: white;
    }

    .btn-info-modern {
      background: var(--info-gradient);
      color: white;
    }

    .btn-danger-modern {
      background: var(--danger-gradient);
      color: white;
    }

    /* Modern Card Styles */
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
      transform: translateY(-5px);
    }

    .card-header-modern {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 1.5rem;
      font-weight: 700;
      font-size: 1.25rem;
      border: none;
    }

    /* Tabs Navigation */
    .nav-tabs-modern {
      border: none;
      background: white;
      border-radius: 15px;
      padding: 0.5rem;
      box-shadow: var(--card-shadow);
      margin-bottom: 2rem;
    }

    .nav-tabs-modern .nav-link {
      border: none;
      color: #6c757d;
      border-radius: 10px;
      padding: 1rem 1.5rem;
      font-weight: 600;
      transition: all 0.3s ease;
      margin: 0 0.25rem;
    }

    .nav-tabs-modern .nav-link:hover {
      background: rgba(102, 126, 234, 0.1);
      color: #667eea;
    }

    .nav-tabs-modern .nav-link.active {
      background: var(--primary-gradient);
      color: white;
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }

    .nav-tabs-modern .nav-link i {
      margin-right: 0.5rem;
    }

    /* Overview Section */
    .trademark-overview {
      background: white;
      border-radius: 15px;
      padding: 2rem;
      box-shadow: var(--card-shadow);
      margin-bottom: 2rem;
    }

    .trademark-logo-container {
      text-align: center;
      padding: 2rem;
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      border-radius: 15px;
      margin-bottom: 2rem;
    }

    .trademark-logo {
      max-width: 300px;
      max-height: 300px;
      border-radius: 10px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
      transition: all 0.3s ease;
    }

    .trademark-logo:hover {
      transform: scale(1.05);
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
    }

    .info-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 1.5rem;
      margin-top: 2rem;
    }

    .info-item {
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      padding: 1.5rem;
      border-radius: 10px;
      transition: all 0.3s ease;
    }

    .info-item:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .info-label {
      font-size: 0.875rem;
      color: #6c757d;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 0.5rem;
    }

    .info-value {
      font-size: 1.125rem;
      color: #2d3748;
      font-weight: 700;
    }

    /* Status Badge */
    .status-badge {
      display: inline-block;
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.875rem;
    }

    /* Form Styling */
    .form-group-modern {
      margin-bottom: 1.5rem;
    }

    .form-label-modern {
      font-weight: 600;
      color: #2d3748;
      margin-bottom: 0.5rem;
      display: block;
    }

    .form-control-modern {
      border: 2px solid #e2e8f0;
      border-radius: 10px;
      padding: 0.75rem 1rem;
      transition: all 0.3s ease;
    }

    .form-control-modern:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    /* History Table */
    .table-modern {
      background: white;
      border-radius: 10px;
      overflow: hidden;
    }

    .table-modern thead {
      background: var(--primary-gradient);
      color: white;
    }

    .table-modern thead th {
      font-weight: 700;
      padding: 1rem;
      border: none;
    }

    .table-modern tbody tr {
      transition: all 0.2s ease;
    }

    .table-modern tbody tr:hover {
      background: rgba(102, 126, 234, 0.05);
      transform: scale(1.01);
    }

    .table-modern tbody td {
      padding: 1rem;
      vertical-align: middle;
    }

    /* Timeline for Notifications */
    .timeline {
      position: relative;
      padding: 2rem 0;
    }

    .timeline::before {
      content: '';
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      width: 4px;
      height: 100%;
      background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
      border-radius: 2px;
    }

    .timeline-item {
      position: relative;
      margin-bottom: 2rem;
      display: flex;
      align-items: center;
    }

    .timeline-item:nth-child(odd) {
      flex-direction: row-reverse;
    }

    .timeline-content {
      width: 45%;
      background: white;
      padding: 1.5rem;
      border-radius: 10px;
      box-shadow: var(--card-shadow);
      transition: all 0.3s ease;
    }

    .timeline-content:hover {
      box-shadow: var(--hover-shadow);
      transform: translateY(-3px);
    }

    .timeline-badge {
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: var(--primary-gradient);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 700;
      box-shadow: 0 0 0 5px white, 0 0 0 10px rgba(102, 126, 234, 0.2);
    }

    /* Copy Button Styling */
    .copy-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      background: var(--info-gradient);
      color: white;
      padding: 0.5rem 1rem;
      border-radius: 20px;
      cursor: pointer;
      transition: all 0.3s ease;
      border: none;
    }

    .copy-badge:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    /* Alert Messages */
    .alert-modern {
      border: none;
      border-radius: 10px;
      padding: 1rem 1.5rem;
      margin-bottom: 1.5rem;
      box-shadow: var(--card-shadow);
    }

    .alert-success-modern {
      background: linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%);
      color: #155724;
    }

    .alert-danger-modern {
      background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
      color: #721c24;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
      .info-grid {
        grid-template-columns: 1fr;
      }

      .timeline::before {
        left: 20px;
      }

      .timeline-item {
        flex-direction: column !important;
        align-items: flex-start;
        padding-left: 50px;
      }

      .timeline-content {
        width: 100%;
      }

      .timeline-badge {
        left: 20px;
      }

      .action-bar .btn-group-custom {
        flex-direction: column;
      }

      .btn-modern {
        width: 100%;
        justify-content: center;
      }
    }

    /* Loading Animation */
    .loading-spinner {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid rgba(255, 255, 255, 0.3);
      border-radius: 50%;
      border-top-color: white;
      animation: spin 1s ease-in-out infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    /* Transaction Type Selector */
    .selector-card {
      background: white;
      padding: 2rem;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
      margin-top: 1rem;
    }

    .selector-step {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    .selector-step label {
      font-weight: 600;
      color: #2d3748;
    }

    .selector-step select {
      border: 2px solid #e2e8f0;
      border-radius: 10px;
      padding: 0.75rem 1rem;
      transition: all 0.3s ease;
    }

    .selector-step select:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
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
  @include('layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Page Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-8">
              <h1 class="mb-2">
                <i class="fas fa-trademark"></i>
                {{ $trademarkstkt[0]->trademark_name ?? 'Trademark Details' }}
              </h1>
              <div class="d-flex align-items-center gap-3 flex-wrap">
                <span class="badge badge-light" style="font-size: 1rem; padding: 0.5rem 1rem;">
                  ID: {{ $trademarkstkt[0]->id }}
                </span>
                <button class="copy-badge" id="copyButton" title="Copy ID to clipboard">
                  <i class="fas fa-copy"></i>
                  <span id="copy-text">Copy ID</span>
                  <input type="hidden" value="{{ $trademarkstkt[0]->id }}" id="textToCopy">
                </button>
              </div>
            </div>
            <div class="col-md-4 text-right">
              <ol class="breadcrumb float-right mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('trademarkstkts.index') }}">Trademarks</a></li>
                <li class="breadcrumb-item active">Details</li>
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
        @if(session('success'))
        <div class="alert alert-success-modern alert-dismissible fade show" role="alert">
          <i class="fas fa-check-circle mr-2"></i>
          <strong>Success!</strong> {{ session('success') }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger-modern alert-dismissible fade show" role="alert">
          <i class="fas fa-exclamation-circle mr-2"></i>
          <strong>Error!</strong> {{ session('error') }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        @if ($errors->any())
        <div class="alert alert-danger-modern">
          <i class="fas fa-exclamation-triangle mr-2"></i>
          <strong>Whoops!</strong> There were some problems with your input:
          <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
        @endif

        <!-- Sticky Action Bar -->
        <div class="action-bar">
          <div class="container-fluid">
            <div class="btn-group-custom">
              <a href="{{ route('acc-transactions.index', ['table' => 'trade_mark_tickets', 'id' => $trademarkstkt[0]->id]) }}" 
                 class="btn btn-primary-modern btn-modern">
                <i class="fas fa-dollar-sign"></i>
                View Transactions
              </a>
              
              <button type="button" class="btn btn-success-modern btn-modern" onclick="showTypeSelector({{ $trademarkstkt[0]->id }})">
                <i class="fas fa-plus-circle"></i>
                Add Transaction
              </button>

              <a href="{{ route('notifications.create', $trademarkstkt[0]->id) }}" 
                 class="btn btn-info-modern btn-modern">
                <i class="fas fa-bell"></i>
                Add Notification
              </a>

              <a href="{{ route('notifications.relatedNotification', $trademarkstkt[0]->id) }}" 
                 class="btn btn-info-modern btn-modern">
                <i class="fas fa-bell"></i>
                View Notifications
              </a>

              @if(Route::has('secretary.tickets.create'))
              <a href="{{ route('secretary.tickets.create', ['related_type' => 'trademark', 'related_id' => $trademarkstkt[0]->id]) }}" 
                 class="btn btn-success-modern btn-modern">
                <i class="fas fa-clipboard-list"></i>
                Secretary Ticket
              </a>
              @endif

              <a href="{{ route('trademarkstkts.add_request', $trademarkstkt[0]->id) }}" 
                 class="btn btn-warning-modern btn-modern">
                <i class="fas fa-link"></i>
                Add Related Request
              </a>

              <button type="submit" form="trademarkForm" class="btn btn-success-modern btn-modern">
                <i class="fas fa-save"></i>
                Save Changes
              </button>

              @if(auth()->id() == 1)
              <button type="button" class="btn btn-danger-modern btn-modern" onclick="confirmDelete({{ $trademarkstkt[0]->id }}, '{{ addslashes($trademarkstkt[0]->trademark_name) }}')">
                <i class="fas fa-trash-alt"></i>
                Delete Trademark
              </button>
              @endif
            </div>
          </div>
        </div>

        <!-- Transaction Type Selector (Hidden by default) -->
        <div id="type-selector" style="display: none;">
          <div class="selector-card">
            <!-- Step 1: Select Target -->
            <div id="target-selector" class="selector-step">
              <h5><i class="fas fa-bullseye mr-2"></i>Step 1: Choose Target</h5>
              <label for="request-target">Transaction Target:</label>
              <select id="request-target" class="form-control">
                <option value="">-- Select Target --</option>
                <option value="associates">Associates</option>
                <option value="clients">Clients</option>
              </select>
              <button class="btn btn-primary-modern btn-modern" onclick="showRequestTypeSelector()">
                <i class="fas fa-arrow-right"></i>
                Next
              </button>
            </div>

            <!-- Step 2: Select Request Type -->
            <div id="request-type-selector" style="display: none;" class="selector-step">
              <button class="btn btn-secondary btn-modern mb-3" onclick="goBackToTargetSelector()">
                <i class="fas fa-arrow-left"></i> Back
              </button>
              <h5><i class="fas fa-list mr-2"></i>Step 2: Choose Request Type</h5>
              <label for="request-type">Request Type:</label>
              <select id="request-type" class="form-control">
                <option value="">-- Select Type --</option>
                @php
                  $requestTypes = \App\Models\ActionsTypeTransaction::availableForUser(auth()->user(), 2);
                @endphp
                @foreach($requestTypes as $type)
                  <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
              </select>
              <button class="btn btn-success-modern btn-modern" onclick="submitType({{ $trademarkstkt[0]->id }})">
                <i class="fas fa-check"></i>
                Create Transaction
              </button>
            </div>
          </div>
        </div>

        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs-modern" id="trademarkTabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link active" id="overview-tab" data-toggle="tab" href="#overview" role="tab">
              <i class="fas fa-eye"></i>
              Overview
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="details-tab" data-toggle="tab" href="#details" role="tab">
              <i class="fas fa-info-circle"></i>
              Details
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="notifications-tab" data-toggle="tab" href="#notifications" role="tab">
              <i class="fas fa-bell"></i>
              Notifications
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="history-tab" data-toggle="tab" href="#history" role="tab">
              <i class="fas fa-history"></i>
              History
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="secretary-tickets-tab" data-toggle="tab" href="#secretary-tickets" role="tab">
              <i class="fas fa-tasks"></i>
              Secretary tickets
              @if(isset($secretaryRelatedTickets) && $secretaryRelatedTickets->count() > 0)
                <span class="badge badge-light ml-1">{{ $secretaryRelatedTickets->count() }}</span>
              @endif
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="audit-logs-tab" data-toggle="tab" href="#audit-logs" role="tab">
              <i class="fas fa-clipboard-list"></i>
              Audit Logs
            </a>
          </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="trademarkTabContent">
          
          <!-- Overview Tab -->
          <div class="tab-pane fade show active" id="overview" role="tabpanel">
            <div class="trademark-overview">
              <div class="row">
                <!-- Logo Section -->
                <div class="col-md-4">
                  <div class="trademark-logo-container">
                    <h5 class="mb-3" style="color: #2d3748; font-weight: 700;">Trademark Logo</h5>
                    @if($trademarkstkt[0]->img_paths)
                      <img src="/public/TradeMarksLogo/{{ $trademarkstkt[0]->img_paths }}" 
                           alt="Trademark Logo" 
                           class="trademark-logo img-fluid">
                    @else
                      <div class="text-muted">
                        <i class="fas fa-image" style="font-size: 5rem; opacity: 0.3;"></i>
                        <p class="mt-3">No logo available</p>
                      </div>
                    @endif
                  </div>
                </div>

                <!-- Key Information -->
                <div class="col-md-8">
                  <h4 class="mb-4" style="color: #2d3748; font-weight: 700;">
                    <i class="fas fa-info-circle mr-2" style="color: #667eea;"></i>
                    Key Information
                  </h4>
                  <div class="info-grid">
                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-hashtag mr-1"></i>
                        AIPT Reference
                      </div>
                      <div class="info-value">{{ $trademarkstkt[0]->aiptref ?? 'N/A' }}</div>
                    </div>

                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-user mr-1"></i>
                        Client Reference
                      </div>
                      <div class="info-value">{{ $trademarkstkt[0]->clientref ?? 'N/A' }}</div>
                    </div>

                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-trademark mr-1"></i>
                        Trademark Name
                      </div>
                      <div class="info-value">{{ $trademarkstkt[0]->trademark_name ?? 'N/A' }}</div>
                    </div>

                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-tag mr-1"></i>
                        Class(es)
                      </div>
                      <div class="info-value">{{ $trademarkstkt[0]->class ?? 'N/A' }}</div>
                    </div>

                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-file-alt mr-1"></i>
                        Filing Number
                      </div>
                      <div class="info-value">{{ $trademarkstkt[0]->filing_no ?? 'N/A' }}</div>
                    </div>

                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-certificate mr-1"></i>
                        Registration Number
                      </div>
                      <div class="info-value">{{ $trademarkstkt[0]->register_no ?? 'N/A' }}</div>
                    </div>

                    @php
                      $country = DB::table('countries')->where('id', $trademarkstkt[0]->country_id)->first();
                    @endphp
                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-globe mr-1"></i>
                        Country
                      </div>
                      <div class="info-value">{{ $country->country_name ?? 'N/A' }}</div>
                    </div>

                    @php
                      $methode = DB::table('methodes')->where('id', $trademarkstkt[0]->methode_id)->first();
                    @endphp
                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-tasks mr-1"></i>
                        Status
                      </div>
                      <div class="info-value">
                        <span class="status-badge" style="background-color: {{ $methode->color ?? '#6c757d' }}; color: white;">
                          {{ $methode->_methode_name ?? 'N/A' }}
                        </span>
                      </div>
                    </div>

                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-calendar-alt mr-1"></i>
                        Filing Date
                      </div>
                      <div class="info-value">{{ $trademarkstkt[0]->filing_date ?? 'N/A' }}</div>
                    </div>

                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-redo mr-1"></i>
                        Renewal Date
                      </div>
                      <div class="info-value">{{ $trademarkstkt[0]->renewal_date ?? 'N/A' }}</div>
                    </div>

                    @php
                      $client = DB::table('clients')->where('id', $trademarkstkt[0]->client_id)->first();
                    @endphp
                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-building mr-1"></i>
                        Client
                      </div>
                      <div class="info-value">{{ $client->client_name ?? 'N/A' }}</div>
                    </div>

                    @php
                      $associate = DB::table('associates')->where('id', $trademarkstkt[0]->associate_id)->first();
                    @endphp
                    <div class="info-item">
                      <div class="info-label">
                        <i class="fas fa-handshake mr-1"></i>
                        Associate
                      </div>
                      <div class="info-value">{{ $associate->associate_name ?? 'N/A' }}</div>
                    </div>
                  </div>
                </div>

                <!-- Transaction Statistics Section -->
                @php
                  // Get transaction statistics for this trademark
                  $gccCountries = ['Saudi Arabia', 'Bahrain', 'United Arab Emirates'];
                  $currentCountryName = $country->country_name ?? '';
                  $isGCCCountry = in_array($currentCountryName, $gccCountries);
                  
                  // Get all transactions for this trademark
                  $allTransactions = DB::table('acc_transactions')
                    ->where('related_table', 'trade_mark_tickets')
                    ->where('related_id', $trademarkstkt[0]->id)
                    ->get();
                  
                  $totalTransactions = $allTransactions->count();
                  
                  // GCC required transaction types
                  $requiredTransactionTypes = [10 => 'Filing', 12 => 'Publication', 13 => 'Final Registration'];
                  
                  // Check completed required transactions for GCC
                  $completedRequiredTransactions = [];
                  if ($isGCCCountry) {
                    foreach ($allTransactions as $transaction) {
                      if (isset($transaction->type_transactions_id) && array_key_exists($transaction->type_transactions_id, $requiredTransactionTypes)) {
                        $completedRequiredTransactions[$transaction->type_transactions_id] = $requiredTransactionTypes[$transaction->type_transactions_id];
                      }
                    }
                  }
                  
                  $completedCount = count($completedRequiredTransactions);
                  $maxAllowed = $isGCCCountry ? 3 : 1;
                  $remainingSlots = $maxAllowed - $totalTransactions;
                  $remainingRequired = $isGCCCountry ? (3 - $completedCount) : ($totalTransactions > 0 ? 0 : 1);
                @endphp

                <div class="row mt-4">
                  <div class="col-12">
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 15px; padding: 2rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);">
                      <h4 class="mb-3" style="font-weight: 700;">
                        <i class="fas fa-exchange-alt mr-2"></i>
                        Transaction Summary
                      </h4>
                      
                      <div class="row">
                        <!-- Total Transactions -->
                        <div class="col-md-3 mb-3">
                          <div style="background: rgba(255, 255, 255, 0.15); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;" onmouseover="this.style.background='rgba(255, 255, 255, 0.25)'" onmouseout="this.style.background='rgba(255, 255, 255, 0.15)'">
                            <div style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">{{ $totalTransactions }}</div>
                            <div style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">Total Transactions</div>
                          </div>
                        </div>

                        @if($isGCCCountry)
                          <!-- GCC: Completed Required -->
                          <div class="col-md-3 mb-3">
                            <div style="background: rgba(32, 227, 178, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;" onmouseover="this.style.background='rgba(32, 227, 178, 0.35)'" onmouseout="this.style.background='rgba(32, 227, 178, 0.25)'">
                              <div style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">{{ $completedCount }}/3</div>
                              <div style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">Required Completed</div>
                            </div>
                          </div>

                          <!-- GCC: Remaining Required -->
                          <div class="col-md-3 mb-3">
                            <div style="background: rgba(255, 193, 7, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;" onmouseover="this.style.background='rgba(255, 193, 7, 0.35)'" onmouseout="this.style.background='rgba(255, 193, 7, 0.25)'">
                              <div style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">{{ $remainingRequired }}</div>
                              <div style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">Still Required</div>
                            </div>
                          </div>

                          <!-- GCC: Available Slots -->
                          <div class="col-md-3 mb-3">
                            <div style="background: rgba(79, 172, 254, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;" onmouseover="this.style.background='rgba(79, 172, 254, 0.35)'" onmouseout="this.style.background='rgba(79, 172, 254, 0.25)'">
                              <div style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">{{ max(0, $remainingSlots) }}</div>
                              <div style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">Available Slots</div>
                            </div>
                          </div>
                        @else
                          <!-- Non-GCC: Max Allowed -->
                          <div class="col-md-3 mb-3">
                            <div style="background: rgba(255, 255, 255, 0.15); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;" onmouseover="this.style.background='rgba(255, 255, 255, 0.25)'" onmouseout="this.style.background='rgba(255, 255, 255, 0.15)'">
                              <div style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">{{ $maxAllowed }}</div>
                              <div style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">Max Allowed</div>
                            </div>
                          </div>

                          <!-- Non-GCC: Remaining -->
                          <div class="col-md-3 mb-3">
                            <div style="background: rgba(255, 193, 7, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;" onmouseover="this.style.background='rgba(255, 193, 7, 0.35)'" onmouseout="this.style.background='rgba(255, 193, 7, 0.25)'">
                              <div style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">{{ max(0, $remainingSlots) }}</div>
                              <div style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">Remaining Slots</div>
                            </div>
                          </div>

                          <!-- Non-GCC: Status -->
                          <div class="col-md-3 mb-3">
                            <div style="background: rgba({{ $totalTransactions > 0 ? '32, 227, 178' : '245, 87, 108' }}, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;" onmouseover="this.style.background='rgba({{ $totalTransactions > 0 ? '32, 227, 178' : '245, 87, 108' }}, 0.35)'" onmouseout="this.style.background='rgba({{ $totalTransactions > 0 ? '32, 227, 178' : '245, 87, 108' }}, 0.25)'">
                              <div style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">
                                @if($totalTransactions > 0)
                                  <i class="fas fa-check-circle"></i>
                                @else
                                  <i class="fas fa-exclamation-circle"></i>
                                @endif
                              </div>
                              <div style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">
                                {{ $totalTransactions > 0 ? 'Transaction Exists' : 'No Transaction' }}
                              </div>
                            </div>
                          </div>
                        @endif
                      </div>

                      <!-- Info Messages -->
                      <div class="mt-3">
                        @if($isGCCCountry)
                          <div style="background: rgba(255, 255, 255, 0.1); padding: 1rem; border-radius: 10px; border-left: 4px solid #ffc107;">
                            <strong><i class="fas fa-flag mr-2"></i>GCC Country: {{ $currentCountryName }}</strong>
                            <p class="mb-1 mt-2">This trademark requires <strong>3 specific transactions</strong>: Filing, Publication, and Final Registration.</p>
                            <div class="mt-2">
                              @foreach($requiredTransactionTypes as $typeId => $typeName)
                                <span style="display: inline-block; padding: 0.5rem 1rem; margin-right: 0.5rem; margin-bottom: 0.5rem; border-radius: 20px; background: rgba(255, 255, 255, {{ isset($completedRequiredTransactions[$typeId]) ? '0.3' : '0.1' }});">
                                  <i class="fas fa-{{ isset($completedRequiredTransactions[$typeId]) ? 'check-circle' : 'times-circle' }} mr-1"></i>
                                  {{ $typeName }}
                                </span>
                              @endforeach
                            </div>
                            @if($remainingRequired > 0)
                              <p class="mb-0 mt-2">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                <strong>{{ $remainingRequired }} required transaction(s)</strong> still needed for compliance.
                              </p>
                            @else
                              <p class="mb-0 mt-2">
                                <i class="fas fa-check-circle mr-2"></i>
                                <strong>All required transactions completed!</strong>
                              </p>
                            @endif
                          </div>
                        @else
                          <div style="background: rgba(255, 255, 255, 0.1); padding: 1rem; border-radius: 10px; border-left: 4px solid #17a2b8;">
                            <strong><i class="fas fa-info-circle mr-2"></i>Non-GCC Country: {{ $currentCountryName }}</strong>
                            <p class="mb-0 mt-2">
                              This trademark is limited to <strong>1 transaction</strong> maximum.
                              @if($totalTransactions > 0)
                                <i class="fas fa-check-circle ml-2" style="color: #20e3b2;"></i>
                                <span style="color: #20e3b2;"><strong>Transaction exists.</strong></span>
                              @else
                                <i class="fas fa-exclamation-circle ml-2" style="color: #ffc107;"></i>
                                <span style="color: #ffc107;"><strong>No transaction created yet.</strong></span>
                              @endif
                            </p>
                          </div>
                        @endif
                      </div>

                      <!-- Quick Action Button -->
                      <div class="mt-3 text-center">
                        <a href="{{ route('acc-transactions.index', ['table' => 'trade_mark_tickets', 'id' => $trademarkstkt[0]->id]) }}" 
                           class="btn btn-light btn-lg" 
                           style="font-weight: 600; padding: 0.75rem 2rem; border-radius: 25px;">
                          <i class="fas fa-list mr-2"></i>
                          View All Transactions
                        </a>
                      </div>
                    </div>
                  </div>
                </div>

              </div>
            </div>
          </div>

          <!-- Details Tab (Edit Form) -->
          <div class="tab-pane fade" id="details" role="tabpanel">
            <div class="card-modern">
              <div class="card-header-modern">
                <i class="fas fa-edit mr-2"></i>
                Edit Trademark Details
              </div>
              <div class="card-body p-4">
                <form id="trademarkForm" action="{{ route('trademarkstkts.update', $trademarkstkt[0]->id) }}" method="POST" enctype="multipart/form-data">
                  @csrf
                  @method('PATCH')

                  <!-- Basic Information -->
                  <h5 class="mb-3" style="color: #667eea; font-weight: 700;">
                    <i class="fas fa-info-circle mr-2"></i>
                    Basic Information
                  </h5>
                  
                  <div class="row">
                    <div class="col-md-6 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-hashtag mr-1"></i>
                        AIPT Reference
                      </label>
                      <input type="text" name="aiptref" class="form-control form-control-modern" 
                             value="{{ $trademarkstkt[0]->aiptref }}" placeholder="Enter AIPT Reference" required>
                    </div>

                    <div class="col-md-6 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-user mr-1"></i>
                        Client Reference
                      </label>
                      <input type="text" name="clientref" class="form-control form-control-modern" 
                             value="{{ $trademarkstkt[0]->clientref }}" placeholder="Enter Client Reference" required>
                    </div>
                  </div>

                  <div class="form-group-modern">
                    <label class="form-label-modern">
                      <i class="fas fa-trademark mr-1"></i>
                      Trademark Name
                    </label>
                    <input type="text" name="Name_TradeMark" class="form-control form-control-modern" 
                           value="{{ $trademarkstkt[0]->trademark_name }}" placeholder="Enter Trademark Name" required>
                  </div>

                  <div class="row">
                    <div class="col-md-4 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-building mr-1"></i>
                        Client
                      </label>
                      <select name="client" class="form-control form-control-modern select2" required>
                        @foreach ($clients as $client)
                          <option value="{{ $client->id }}" {{ $client->id == $trademarkstkt[0]->client_id ? 'selected' : '' }}>
                            {{ $client->client_name }}
                          </option>
                        @endforeach
                      </select>
                    </div>

                    <div class="col-md-4 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-handshake mr-1"></i>
                        Associate
                      </label>
                      <select name="associate" class="form-control form-control-modern select2" required>
                        @foreach ($associates as $associate)
                          <option value="{{ $associate->id }}" {{ $associate->id == $trademarkstkt[0]->associate_id ? 'selected' : '' }}>
                            {{ $associate->associate_name }}
                          </option>
                        @endforeach
                      </select>
                    </div>

                    <div class="col-md-4 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-user-tie mr-1"></i>
                        Applicant
                      </label>
                      <select name="applicant" class="form-control form-control-modern select2" required>
                        @foreach ($applicants as $applicant)
                          <option value="{{ $applicant->id }}" {{ $applicant->id == $trademarkstkt[0]->applicant_id ? 'selected' : '' }}>
                            {{ $applicant->name }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-4 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-tasks mr-1"></i>
                        Status (Methode)
                      </label>
                      <select name="methode" class="form-control form-control-modern select2" required>
                        @foreach ($methodes as $methode)
                          <option value="{{ $methode->id }}" {{ $methode->id == $trademarkstkt[0]->methode_id ? 'selected' : '' }}>
                            {{ $methode->_methode_name }}
                          </option>
                        @endforeach
                      </select>
                    </div>

                    <div class="col-md-4 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-clipboard-list mr-1"></i>
                        Procedure
                      </label>
                      <select name="procedure" class="form-control form-control-modern select2" required>
                        @foreach ($procedures as $procedure)
                          <option value="{{ $procedure->id }}" {{ $procedure->id == $trademarkstkt[0]->procedure_id ? 'selected' : '' }}>
                            {{ $procedure->procedure_name }}
                          </option>
                        @endforeach
                      </select>
                    </div>

                    <div class="col-md-4 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-globe mr-1"></i>
                        Country
                      </label>
                      <select name="country" class="form-control form-control-modern select2" required>
                        @foreach ($countries as $country)
                          <option value="{{ $country->id }}" {{ $country->id == $trademarkstkt[0]->country_id ? 'selected' : '' }}>
                            {{ $country->country_name }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-6 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-user mr-1"></i>
                        Assigned To
                      </label>
                      <select name="assigned" class="form-control form-control-modern select2">
                        @foreach ($users as $user)
                          <option value="{{ $user->id }}" {{ $user->id == $trademarkstkt[0]->assigned_to ? 'selected' : '' }}>
                            {{ $user->name }}
                          </option>
                        @endforeach
                      </select>
                    </div>

                    <div class="col-md-6 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-tag mr-1"></i>
                        Class(es)
                      </label>
                      <input type="text" name="class" class="form-control form-control-modern" 
                             value="{{ $trademarkstkt[0]->class }}" placeholder="Enter class(es)">
                    </div>
                  </div>

                  <hr class="my-4">
                  
                  <!-- Filing & Registration -->
                  <h5 class="mb-3" style="color: #667eea; font-weight: 700;">
                    <i class="fas fa-file-alt mr-2"></i>
                    Filing & Registration Details
                  </h5>

                  <div class="row">
                    <div class="col-md-6 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-file-alt mr-1"></i>
                        Filing Number
                      </label>
                      <input type="text" name="filing_no" class="form-control form-control-modern" 
                             value="{{ $trademarkstkt[0]->filing_no }}" placeholder="Enter filing number">
                    </div>

                    <div class="col-md-6 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-certificate mr-1"></i>
                        Registration Number
                      </label>
                      <input type="text" name="registrationno" class="form-control form-control-modern" 
                             value="{{ $trademarkstkt[0]->register_no }}" placeholder="Enter registration number">
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-6 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-calendar-alt mr-1"></i>
                        Filing Date
                      </label>
                      <input type="date" name="filing_date" class="form-control form-control-modern" 
                             value="{{ $trademarkstkt[0]->filing_date }}">
                    </div>

                    <div class="col-md-6 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-redo mr-1"></i>
                        Renewal Date
                      </label>
                      <input type="date" name="renewal_date" class="form-control form-control-modern" 
                             value="{{ $trademarkstkt[0]->renewal_date }}">
                    </div>
                  </div>

                  <hr class="my-4">

                  <!-- Logo Upload -->
                  <h5 class="mb-3" style="color: #667eea; font-weight: 700;">
                    <i class="fas fa-image mr-2"></i>
                    Logo Management
                  </h5>

                  <div class="row">
                    <div class="col-md-6">
                      <div class="form-group-modern">
                        <label class="form-label-modern">
                          <i class="fas fa-upload mr-1"></i>
                          Upload New Logo
                        </label>
                        <input type="file" name="image" class="form-control form-control-modern" accept="image/*">
                        <small class="form-text text-muted">
                          <i class="fas fa-info-circle mr-1"></i>
                          Accepted formats: JPG, PNG, GIF, SVG (Max 2MB)
                        </small>
                      </div>
                    </div>
                    <div class="col-md-6">
                      @if($trademarkstkt[0]->img_paths)
                        <label class="form-label-modern">Current Logo</label>
                        <div class="text-center p-3" style="background: #f5f7fa; border-radius: 10px;">
                          <img src="/public/TradeMarksLogo/{{ $trademarkstkt[0]->img_paths }}" 
                               alt="Current Logo" 
                               style="max-width: 150px; max-height: 150px; border-radius: 10px;">
                        </div>
                      @endif
                    </div>
                  </div>

                  <hr class="my-4">

                  <!-- Additional Information -->
                  <h5 class="mb-3" style="color: #667eea; font-weight: 700;">
                    <i class="fas fa-info mr-2"></i>
                    Additional Information
                  </h5>

                  <div class="form-group-modern">
                    <label class="form-label-modern">
                      <i class="fas fa-comment mr-1"></i>
                      Client Comments
                    </label>
                    <textarea name="client_comments" class="form-control form-control-modern" rows="4" 
                              placeholder="Enter any comments from the client...">{{ $trademarkstkt[0]->client_comments ?? '' }}</textarea>
                  </div>

                  <div class="form-group-modern">
                    <label class="form-label-modern">
                      <i class="fas fa-folder mr-1"></i>
                      Folder Link (QNAP Storage)
                    </label>
                    <input type="text" name="inputPfolderlink" class="form-control form-control-modern" 
                           value="{{ $trademarkstkt[0]->folder_path }}" placeholder="Enter folder path">
                  </div>

                  <hr class="my-4">

                  <!-- Attachments & Comments -->
                  <h5 class="mb-3" style="color: #667eea; font-weight: 700;">
                    <i class="fas fa-paperclip mr-2"></i>
                    Add Attachments & Comments
                  </h5>

                  <div class="row">
                    <div class="col-md-6 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-comment-alt mr-1"></i>
                        Comment (Max 500 characters)
                      </label>
                      <input type="text" name="comment" class="form-control form-control-modern" 
                             placeholder="Enter comment in English" maxlength="500">
                    </div>

                    <div class="col-md-6 form-group-modern">
                      <label class="form-label-modern">
                        <i class="fas fa-file mr-1"></i>
                        Attachment
                      </label>
                      <input type="file" name="attach" class="form-control form-control-modern" 
                             accept=".pdf,.xlsx,.csv,.docx,.doc">
                      <small class="form-text text-muted">
                        <i class="fas fa-info-circle mr-1"></i>
                        Accepted: PDF, XLSX, CSV, DOCX, DOC
                      </small>
                    </div>
                  </div>

                  <!-- Update Deadline Date -->
                  <div class="form-group-modern">
                    <label class="form-label-modern">
                      <i class="fas fa-calendar-check mr-1"></i>
                      Update Deadline Date (Optional)
                    </label>
                    <input type="date" name="testdate2" class="form-control form-control-modern" 
                           placeholder="Select new deadline date">
                    <small class="form-text text-muted">
                      <i class="fas fa-info-circle mr-1"></i>
                      Leave empty if no deadline update needed
                    </small>
                  </div>

                </form>
              </div>
            </div>
          </div>

          <!-- Notifications Tab -->
          <div class="tab-pane fade" id="notifications" role="tabpanel">
            <div class="card-modern">
              <div class="card-header-modern">
                <i class="fas fa-bell mr-2"></i>
                Deadline Notifications Timeline
              </div>
              <div class="card-body p-4">
                
                <!-- Current Notification -->
                @if(count($trademark_ticket_notifications_current) > 0)
                <div class="alert alert-info-modern mb-4">
                  <h5 class="mb-3">
                    <i class="fas fa-bell-on mr-2"></i>
                    Current Active Notification
                  </h5>
                  @php
                    $currentMethode = DB::table('methodes')
                      ->where('id', $trademarkstkt[0]->methode_id)
                      ->first();
                  @endphp
                  <div class="d-flex align-items-center gap-3 flex-wrap">
                    <span class="status-badge" style="background-color: {{ $currentMethode->color ?? '#6c757d' }}; color: white; font-size: 1rem; padding: 0.75rem 1.5rem;">
                      {{ $currentMethode->_methode_name ?? 'N/A' }}
                    </span>
                    @foreach($trademark_ticket_notifications_current as $item)
                      <div class="flex-grow-1">
                        <label class="form-label-modern mb-2">Deadline Date:</label>
                        <input type="date" id="notifidate" value="{{ $item->date }}" class="form-control form-control-modern" style="max-width: 250px;">
                      </div>
                      <button class="btn btn-warning-modern btn-modern" onclick="extendNotification('{{ $item->id }}')">
                        <i class="fas fa-clock mr-2"></i>
                        Extend Deadline
                      </button>
                      @if($item->date < \Carbon\Carbon::today())
                        <div class="alert alert-danger-modern mt-2 w-100">
                          <i class="fas fa-exclamation-triangle mr-2"></i>
                          <strong>Warning:</strong> This deadline has been breached!
                        </div>
                      @endif
                    @endforeach
                  </div>
                </div>
                @endif

                <!-- Notification History Timeline -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                  <h5 style="color: #2d3748; font-weight: 700;">
                    <i class="fas fa-history mr-2"></i>
                    Notification History
                  </h5>
                  <button class="btn btn-info-modern btn-modern btn-sm" id="toggleTimeline">
                    <i class="fas fa-eye mr-2"></i>
                    <span id="toggleText">Show History</span>
                  </button>
                </div>

                <div id="notificationTimeline" style="display: none;">
                  <div class="timeline">
                    @if(count($trademark_ticket_notifications_filing ?? []) > 0)
                      @foreach($trademark_ticket_notifications_filing as $item)
                        <div class="timeline-item">
                          <div class="timeline-badge">
                            <i class="fas fa-file"></i>
                          </div>
                          <div class="timeline-content">
                            <h6 style="color: #667eea; font-weight: 700;">
                              <i class="fas fa-file-alt mr-2"></i>
                              New Application (Filing)
                            </h6>
                            <p class="mb-2 text-muted">Filing deadline notification</p>
                            <div class="d-flex align-items-center gap-2">
                              <i class="fas fa-calendar-alt" style="color: #667eea;"></i>
                              <strong>{{ $item->date }}</strong>
                            </div>
                          </div>
                        </div>
                      @endforeach
                    @endif

                    @if(count($trademark_ticket_notifications_underexamination ?? []) > 0)
                      @foreach($trademark_ticket_notifications_underexamination as $item)
                        <div class="timeline-item">
                          <div class="timeline-badge">
                            <i class="fas fa-search"></i>
                          </div>
                          <div class="timeline-content">
                            <h6 style="color: #667eea; font-weight: 700;">
                              <i class="fas fa-search mr-2"></i>
                              Under Examination
                            </h6>
                            <p class="mb-2 text-muted">Examination period notification</p>
                            <div class="d-flex align-items-center gap-2">
                              <i class="fas fa-calendar-alt" style="color: #667eea;"></i>
                              <strong>{{ $item->date }}</strong>
                            </div>
                          </div>
                        </div>
                      @endforeach
                    @endif

                    @if(count($trademark_ticket_notifications_Acceptance ?? []) > 0)
                      @foreach($trademark_ticket_notifications_Acceptance as $item)
                        <div class="timeline-item">
                          <div class="timeline-badge">
                            <i class="fas fa-check"></i>
                          </div>
                          <div class="timeline-content">
                            <h6 style="color: #667eea; font-weight: 700;">
                              <i class="fas fa-check-circle mr-2"></i>
                              Acceptance
                            </h6>
                            <p class="mb-2 text-muted">Application accepted notification</p>
                            <div class="d-flex align-items-center gap-2">
                              <i class="fas fa-calendar-alt" style="color: #667eea;"></i>
                              <strong>{{ $item->date }}</strong>
                            </div>
                          </div>
                        </div>
                      @endforeach
                    @endif

                    @if(count($trademark_ticket_notifications_Published ?? []) > 0)
                      @foreach($trademark_ticket_notifications_Published as $item)
                        <div class="timeline-item">
                          <div class="timeline-badge">
                            <i class="fas fa-newspaper"></i>
                          </div>
                          <div class="timeline-content">
                            <h6 style="color: #667eea; font-weight: 700;">
                              <i class="fas fa-newspaper mr-2"></i>
                              Published
                            </h6>
                            <p class="mb-2 text-muted">Publication notification</p>
                            <div class="d-flex align-items-center gap-2">
                              <i class="fas fa-calendar-alt" style="color: #667eea;"></i>
                              <strong>{{ $item->date }}</strong>
                            </div>
                          </div>
                        </div>
                      @endforeach
                    @endif

                    @if(count($trademark_ticket_notifications_Rejected ?? []) > 0)
                      @foreach($trademark_ticket_notifications_Rejected as $item)
                        <div class="timeline-item">
                          <div class="timeline-badge">
                            <i class="fas fa-times"></i>
                          </div>
                          <div class="timeline-content">
                            <h6 style="color: #f5576c; font-weight: 700;">
                              <i class="fas fa-times-circle mr-2"></i>
                              Rejected
                            </h6>
                            <p class="mb-2 text-muted">Rejection notification</p>
                            <div class="d-flex align-items-center gap-2">
                              <i class="fas fa-calendar-alt" style="color: #f5576c;"></i>
                              <strong>{{ $item->date }}</strong>
                            </div>
                          </div>
                        </div>
                      @endforeach
                    @endif

                    @if(count($trademark_ticket_notifications_Final_registration ?? []) > 0)
                      @foreach($trademark_ticket_notifications_Final_registration as $item)
                        <div class="timeline-item">
                          <div class="timeline-badge">
                            <i class="fas fa-certificate"></i>
                          </div>
                          <div class="timeline-content">
                            <h6 style="color: #20e3b2; font-weight: 700;">
                              <i class="fas fa-certificate mr-2"></i>
                              Final Registration
                            </h6>
                            <p class="mb-2 text-muted">Final registration notification</p>
                            <div class="d-flex align-items-center gap-2">
                              <i class="fas fa-calendar-alt" style="color: #20e3b2;"></i>
                              <strong>{{ $item->date }}</strong>
                            </div>
                          </div>
                        </div>
                      @endforeach
                    @endif
                  </div>
                </div>

              </div>
            </div>
          </div>

          <!-- History Tab -->
          <div class="tab-pane fade" id="history" role="tabpanel">
            <div class="card-modern">
              <div class="card-header-modern">
                <i class="fas fa-history mr-2"></i>
                Ticket History & Comments
              </div>
              <div class="card-body p-4">
                <div class="table-responsive">
                  <table id="historyTable" class="table table-modern table-hover">
                    <thead>
                      <tr>
                        <th><i class="fas fa-tag mr-2"></i>Type</th>
                        <th><i class="fas fa-comment mr-2"></i>Comment</th>
                        <th><i class="fas fa-paperclip mr-2"></i>Attachment</th>
                        <th><i class="fas fa-user mr-2"></i>Added By</th>
                        <th><i class="fas fa-calendar mr-2"></i>Date</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach ($trademark_ticket_histories as $comment)
                        <tr>
                          <td>
                            <span class="badge badge-info" style="padding: 0.5rem 1rem; border-radius: 20px;">
                              {{ $comment->type }}
                            </span>
                          </td>
                          <td>{{ $comment->comment }}</td>
                          <td>
                            @if(!is_null($comment->file_path))
                              <div class="btn-group" role="group">
                                <a href="/trademarkstkts/download?id={{ $comment->file_path }}" 
                                   target="_blank" 
                                   class="btn btn-sm btn-info-modern btn-modern">
                                  <i class="fas fa-eye mr-1"></i>View
                                </a>
                                <a href="{{ asset('/files/') . '/' . $comment->file_path }}" 
                                   download 
                                   class="btn btn-sm btn-success-modern btn-modern">
                                  <i class="fas fa-download mr-1"></i>Download
                                </a>
                              </div>
                            @else
                              <span class="text-muted">
                                <i class="fas fa-minus-circle mr-1"></i>No attachment
                              </span>
                            @endif
                          </td>
                          <td>
                            <i class="fas fa-user-circle mr-1" style="color: #667eea;"></i>
                            {{ $comment->username }}
                          </td>
                          <td>
                            <i class="fas fa-clock mr-1" style="color: #6c757d;"></i>
                            {{ \Carbon\Carbon::parse($comment->created_at)->format('M d, Y h:i A') }}
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <!-- Secretary module: related tickets (index) -->
          <div class="tab-pane fade" id="secretary-tickets" role="tabpanel">
            @include('trademarks::tickets.partials.secretary-related-tickets')
          </div>

          <!-- Audit Logs Tab -->
          <div class="tab-pane fade" id="audit-logs" role="tabpanel">
            <div class="card-modern">
              <div class="card-header-modern d-flex justify-content-between align-items-center">
                <div>
                  <i class="fas fa-clipboard-list mr-2"></i>
                  Activity & Change Log
                </div>
                <button class="btn btn-sm btn-modern" style="background: var(--info-gradient); color: white;" onclick="loadAuditLogs()">
                  <i class="fas fa-sync-alt mr-2"></i>Refresh
                </button>
              </div>
              <div class="card-body p-4">
                <div id="audit-logs-container">
                  <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                      <span class="sr-only">Loading...</span>
                    </div>
                    <p class="mt-3 text-muted">Loading audit logs...</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>
        <!-- End Tab Content -->

      </div>
    </section>
    <!-- /.content -->
  </div>

  @include('layouts.footer')
  
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
</div>
<!-- ./wrapper -->

@include('layouts.footerscript')

<script>
$(function () {
  // Initialize Select2
  $('.select2').select2({
    theme: 'bootstrap4',
    width: '100%'
  });

  // Initialize DataTable for History
  $('#historyTable').DataTable({
    "responsive": true,
    "lengthChange": true,
    "autoWidth": false,
    "pageLength": 10,
    "order": [[4, "desc"]], // Sort by date descending
    "language": {
      "search": "Search history:",
      "lengthMenu": "Show _MENU_ entries",
      "info": "Showing _START_ to _END_ of _TOTAL_ entries"
    }
  });

  // Sticky action bar effect
  $(window).scroll(function() {
    if ($(window).scrollTop() > 100) {
      $('.action-bar').addClass('scrolled');
    } else {
      $('.action-bar').removeClass('scrolled');
    }
  });
});

// Copy ID to clipboard
document.getElementById('copyButton').addEventListener('click', function() {
  const textToCopy = document.getElementById('textToCopy').value;
  const copyText = document.getElementById('copy-text');
  
  navigator.clipboard.writeText(textToCopy).then(() => {
    copyText.innerHTML = '<i class="fas fa-check mr-1"></i>Copied!';
    setTimeout(() => {
      copyText.innerHTML = '<i class="fas fa-copy mr-1"></i>Copy ID';
    }, 2000);
  }).catch(err => {
    console.error('Failed to copy:', err);
  });
});

// Transaction Type Selector Functions
function showTypeSelector(trademarkId) {
  const selector = document.getElementById('type-selector');
  if (selector.style.display === 'none') {
    selector.style.display = 'block';
    // Scroll to selector
    selector.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  } else {
    selector.style.display = 'none';
  }
}

function showRequestTypeSelector() {
  const target = document.getElementById('request-target').value;
  if (!target) {
    alert("Please select a target.");
    return;
  }
  
  document.getElementById('target-selector').style.display = 'none';
  document.getElementById('request-type-selector').style.display = 'block';
}

function goBackToTargetSelector() {
  document.getElementById('request-type-selector').style.display = 'none';
  document.getElementById('target-selector').style.display = 'block';
}

function submitType(trademarkId) {
  const target = document.getElementById('request-target').value;
  const type = document.getElementById('request-type').value;
  
  if (!target || !type) {
    alert("Please make sure both target and type are selected.");
    return;
  }
  
  const finalUrl = `{{ route('acc-transactions.create', ['id' => '__ID__']) }}`.replace('__ID__', trademarkId) + 
                   `?target=${encodeURIComponent(target)}&type=${encodeURIComponent(type)}&from_trademark=true`;
  
  window.location.href = finalUrl;
}

// Extend notification
function extendNotification(notificationId) {
  const dateValue = document.getElementById('notifidate').value;
  if (!dateValue) {
    alert('Please select a new deadline date.');
    return;
  }
  
  const url = "{{ route('notifications.extend') }}?id=" + notificationId + "&date=" + encodeURIComponent(dateValue);
  window.location.href = url;
}

// Toggle notification timeline
document.getElementById('toggleTimeline').addEventListener('click', function() {
  const timeline = document.getElementById('notificationTimeline');
  const toggleText = document.getElementById('toggleText');
  
  if (timeline.style.display === 'none') {
    timeline.style.display = 'block';
    toggleText.innerHTML = '<i class="fas fa-eye-slash mr-2"></i>Hide History';
  } else {
    timeline.style.display = 'none';
    toggleText.innerHTML = '<i class="fas fa-eye mr-2"></i>Show History';
  }
});

// Form submission handler
$(document).on("click", "#formPass", function() {
  $(this).parents("form").submit();
});

// Auto-dismiss alerts after 5 seconds
setTimeout(function() {
  $('.alert').fadeOut('slow');
}, 5000);

// Audit Logs Functions
function loadAuditLogs() {
  const container = document.getElementById('audit-logs-container');
  
  container.innerHTML = `
    <div class="text-center py-5">
      <div class="spinner-border text-primary" role="status">
        <span class="sr-only">Loading...</span>
      </div>
      <p class="mt-3 text-muted">Loading audit logs...</p>
    </div>
  `;
  
  fetch('{{ route("trademarkstkts.audit-logs", $trademarkstkt[0]->id) }}')
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        displayAuditLogs(data.logs);
      } else {
        container.innerHTML = '<div class="alert alert-warning">Failed to load audit logs.</div>';
      }
    })
    .catch(error => {
      console.error('Error:', error);
      container.innerHTML = '<div class="alert alert-danger">Error loading audit logs.</div>';
    });
}

function displayAuditLogs(logs) {
  const container = document.getElementById('audit-logs-container');
  
  if (logs.length === 0) {
    container.innerHTML = `
      <div class="text-center py-5">
        <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
        <p class="text-muted">No change logs recorded yet.</p>
        <small class="text-muted">All changes to this trademark will be tracked here.</small>
      </div>
    `;
    return;
  }
  
  let html = '<div class="timeline">';
  
  logs.forEach((log, index) => {
    const isLast = index === logs.length - 1;
    const badgeColor = getBadgeColor(log.badge_class);
    const iconClass = getEventIcon(log.action);
    
    html += `
      <div class="timeline-item ${isLast ? 'timeline-item-last' : ''}">
        <div class="timeline-badge" style="background: ${badgeColor};">
          <i class="${iconClass}"></i>
        </div>
        <div class="timeline-content">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <h6 class="mb-0" style="color: #667eea; font-weight: 700;">
              <span class="badge ${log.badge_class}" style="padding: 0.5rem 1rem; border-radius: 20px;">
                ${log.action.toUpperCase()}
              </span>
            </h6>
            <small class="text-muted">
              <i class="fas fa-clock mr-1"></i>${log.formatted_date}
            </small>
          </div>
          
          ${log.notes ? `<p class="mb-2 text-muted"><i class="fas fa-sticky-note mr-1"></i>${log.notes}</p>` : ''}
          
          <div class="d-flex align-items-center gap-3 mb-3">
            <span class="text-muted">
              <i class="fas fa-user mr-1"></i>
              <strong>${log.user_name}</strong>
              ${log.user_email ? '<br><small>' + log.user_email + '</small>' : ''}
            </span>
            ${log.ip_address ? `
              <span class="text-muted">
                <i class="fas fa-network-wired mr-1"></i>
                ${log.ip_address}
              </span>
            ` : ''}
          </div>
          
          ${log.changes && log.changes.length > 0 ? `
            <div class="mt-3">
              <button class="btn btn-sm btn-outline-info" onclick="toggleChanges('changes-${log.id}')">
                <i class="fas fa-list mr-1"></i>View ${log.changes.length} Field Change${log.changes.length > 1 ? 's' : ''}
              </button>
              <div id="changes-${log.id}" class="mt-2" style="display: none;">
                <div class="table-responsive">
                  <table class="table table-sm table-bordered" style="background: white;">
                    <thead style="background: #f8f9fa;">
                      <tr>
                        <th style="width: 25%;">Field</th>
                        <th style="width: 37.5%;">Old Value</th>
                        <th style="width: 37.5%;">New Value</th>
                      </tr>
                    </thead>
                    <tbody>
                      ${log.changes.map(change => `
                        <tr>
                          <td><strong>${change.field}</strong><br><small class="text-muted">${change.field_name}</small></td>
                          <td>
                            <span class="badge badge-light" style="background: #ffe6e6; color: #c00;">
                              ${change.old_value || '<em>Empty</em>'}
                            </span>
                          </td>
                          <td>
                            <span class="badge badge-light" style="background: #e6f7e6; color: #0a0;">
                              ${change.new_value || '<em>Empty</em>'}
                            </span>
                          </td>
                        </tr>
                      `).join('')}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          ` : `
            ${log.changed_fields && log.changed_fields.length > 0 ? `
              <div class="mt-2">
                <small class="text-muted">
                  <i class="fas fa-edit mr-1"></i>Modified fields: 
                  <strong>${log.changed_fields.join(', ')}</strong>
                </small>
              </div>
            ` : ''}
          `}
        </div>
      </div>
    `;
  });
  
  html += '</div>';
  container.innerHTML = html;
}

function toggleChanges(id) {
  const element = document.getElementById(id);
  if (element.style.display === 'none') {
    element.style.display = 'block';
  } else {
    element.style.display = 'none';
  }
}

function getBadgeColor(badgeClass) {
  const colors = {
    'badge-success': '#28a745',
    'badge-primary': '#007bff',
    'badge-danger': '#dc3545',
    'badge-warning': '#ffc107',
    'badge-info': '#17a2b8',
    'badge-secondary': '#6c757d'
  };
  return colors[badgeClass] || '#6c757d';
}

function getEventIcon(event) {
  const icons = {
    'created': 'fas fa-plus-circle',
    'updated': 'fas fa-edit',
    'deleted': 'fas fa-trash',
    'restored': 'fas fa-undo',
    'status_changed': 'fas fa-exchange-alt',
    'assigned': 'fas fa-user-check'
  };
  return icons[event] || 'fas fa-circle';
}

// Load audit logs when the audit logs tab is shown
$(document).ready(function() {
  $('#audit-logs-tab').on('shown.bs.tab', function (e) {
    loadAuditLogs();
  });
});

// Delete confirmation function
function confirmDelete(trademarkId, trademarkName) {
  if (confirm('Are you sure you want to delete the trademark "' + trademarkName + '"?\n\nThis action cannot be undone and will permanently delete:\n- The trademark record\n- All related history\n- All related notifications\n- All related change logs')) {
    // Create a form to submit DELETE request
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/trademarks/trademarkstkts/destroy/' + trademarkId;
    
    // Add CSRF token
    const csrfToken = document.createElement('input');
    csrfToken.type = 'hidden';
    csrfToken.name = '_token';
    csrfToken.value = '{{ csrf_token() }}';
    form.appendChild(csrfToken);
    
    // Add method spoofing for DELETE
    const methodField = document.createElement('input');
    methodField.type = 'hidden';
    methodField.name = '_method';
    methodField.value = 'DELETE';
    form.appendChild(methodField);
    
    // Append to body and submit
    document.body.appendChild(form);
    form.submit();
  }
}
</script>

</body>
</html>
