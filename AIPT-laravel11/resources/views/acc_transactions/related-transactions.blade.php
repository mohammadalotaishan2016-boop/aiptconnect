<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Related Transactions - {{ $id ?? 'N/A' }}</title>

  @include('layouts.headerscript')
  
  <!-- Custom Modern Styles -->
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

    /* Modern Card */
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
      background: var(--primary-gradient);
      color: white;
      padding: 1.5rem;
      font-weight: 700;
      font-size: 1.25rem;
      border: none;
    }

    /* Summary Info Cards */
    .info-card {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      box-shadow: var(--card-shadow);
      transition: all 0.3s ease;
      height: 100%;
    }

    .info-card:hover {
      transform: translateY(-3px);
      box-shadow: var(--hover-shadow);
    }

    .info-card-icon {
      width: 60px;
      height: 60px;
      border-radius: 15px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      color: white;
      margin-bottom: 1rem;
    }

    .info-card-value {
      font-size: 2rem;
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 0.5rem;
    }

    .info-card-label {
      font-size: 0.875rem;
      color: #6c757d;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    /* Transaction Card */
    .transaction-card {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
      box-shadow: var(--card-shadow);
      transition: all 0.3s ease;
      border-left: 5px solid #667eea;
    }

    .transaction-card:hover {
      box-shadow: var(--hover-shadow);
      transform: translateX(5px);
    }

    .transaction-card.gcc-required {
      border-left-color: #ffc107;
      background: linear-gradient(to right, #fffbf0 0%, white 10%);
    }

    .transaction-header {
      display: flex;
      justify-content: space-between;
      align-items: start;
      margin-bottom: 1rem;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .transaction-title {
      font-size: 1.25rem;
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 0.5rem;
    }

    .transaction-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      margin-bottom: 1rem;
    }

    .meta-item {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.875rem;
      color: #6c757d;
    }

    .meta-item i {
      color: #667eea;
    }

    .transaction-logo {
      width: 80px;
      height: 80px;
      object-fit: contain;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    /* Badge Styles */
    .badge-modern {
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.875rem;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
    }

    .badge-required {
      background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
      color: white;
    }

    .badge-gcc {
      background: var(--info-gradient);
      color: white;
    }

    /* Action Buttons */
    .btn-modern {
      padding: 0.6rem 1.2rem;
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

    .btn-danger-modern {
      background: var(--danger-gradient);
      color: white;
    }

    .btn-info-modern {
      background: var(--info-gradient);
      color: white;
    }

    .btn-warning-modern {
      background: var(--warning-gradient);
      color: white;
    }

    /* GCC Status Card */
    .gcc-status-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border-radius: 15px;
      padding: 2rem;
      margin-bottom: 2rem;
      box-shadow: var(--card-shadow);
    }

    .progress-modern {
      height: 20px;
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.2);
      overflow: hidden;
    }

    .progress-bar-modern {
      height: 100%;
      border-radius: 10px;
      background: linear-gradient(90deg, #0cebeb 0%, #20e3b2 100%);
      transition: width 0.6s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
    }

    .requirement-item {
      background: rgba(255, 255, 255, 0.1);
      padding: 1rem;
      border-radius: 10px;
      margin-bottom: 0.75rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      transition: all 0.3s ease;
    }

    .requirement-item:hover {
      background: rgba(255, 255, 255, 0.15);
      transform: translateX(5px);
    }

    .requirement-item.completed {
      background: rgba(32, 227, 178, 0.2);
    }

    .requirement-item.pending {
      background: rgba(245, 87, 108, 0.2);
    }

    /* View Toggle */
    .view-toggle {
      display: flex;
      gap: 0.5rem;
      background: white;
      padding: 0.5rem;
      border-radius: 10px;
      box-shadow: var(--card-shadow);
    }

    .view-toggle button {
      padding: 0.5rem 1rem;
      border: none;
      background: transparent;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s ease;
      font-weight: 600;
      color: #6c757d;
    }

    .view-toggle button.active {
      background: var(--primary-gradient);
      color: white;
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }

    .view-toggle button:hover:not(.active) {
      background: rgba(102, 126, 234, 0.1);
      color: #667eea;
    }

    /* Search & Filter Bar */
    .filter-bar {
      background: white;
      padding: 1.5rem;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
      margin-bottom: 2rem;
    }

    .search-input {
      border: 2px solid #e2e8f0;
      border-radius: 10px;
      padding: 0.75rem 1rem;
      padding-left: 3rem;
      transition: all 0.3s ease;
      width: 100%;
    }

    .search-input:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
      outline: none;
    }

    .search-wrapper {
      position: relative;
    }

    .search-icon {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: #6c757d;
    }

    /* Alert Modern */
    .alert-modern {
      border: none;
      border-radius: 15px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
      box-shadow: var(--card-shadow);
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .alert-modern i {
      font-size: 1.5rem;
    }

    .alert-success-modern {
      background: linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%);
      color: #155724;
    }

    .alert-danger-modern {
      background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
      color: #721c24;
    }

    .alert-info-modern {
      background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
      color: #0c5460;
    }

    /* Empty State */
    .empty-state {
      text-align: center;
      padding: 4rem 2rem;
      background: white;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
    }

    .empty-state-icon {
      font-size: 5rem;
      color: #e2e8f0;
      margin-bottom: 1.5rem;
    }

    .empty-state-text {
      font-size: 1.25rem;
      color: #6c757d;
      margin-bottom: 1rem;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
      .transaction-header {
        flex-direction: column;
      }

      .transaction-meta {
        flex-direction: column;
      }

      .info-card {
        margin-bottom: 1rem;
      }

      .page-header h1 {
        font-size: 1.5rem;
      }

      .btn-modern {
        width: 100%;
        justify-content: center;
      }

      .view-toggle {
        flex-direction: column;
      }

      .view-toggle button {
        width: 100%;
      }
    }

    /* Loading Animation */
    .loading-overlay {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.5);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
    }

    .loading-spinner {
      width: 50px;
      height: 50px;
      border: 5px solid rgba(255, 255, 255, 0.3);
      border-radius: 50%;
      border-top-color: white;
      animation: spin 1s ease-in-out infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    /* Approval Sequence */
    .approval-sequence {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      flex-wrap: wrap;
    }

    .approval-step {
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-size: 0.875rem;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .approval-step.done {
      background: linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%);
      color: #155724;
    }

    .approval-step.pending {
      background: linear-gradient(135deg, #ffeaa7 0%, #fdcb6e 100%);
      color: #856404;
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
  @if($related == 'li_cases')
    @include('litigation::layouts.navbar')
  @elseif($related == 'pt_patent_tkts')
    @include('patent::layouts.navbar')
  @else
    @include('layouts.navbar')
  @endif

  <!-- Main Sidebar Container -->
  @if($related == 'li_cases')
    @include('litigation::layouts.sidebar')
  @elseif($related == 'pt_patent_tkts')
    @include('patent::layouts.sidebar')
  @else
    @include('layouts.sidebar')
  @endif

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Page Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-6">
              <h1>
                <i class="fas fa-exchange-alt mr-2"></i>
                @if($related == 'li_cases')
                  Related Transactions - Case #{{ $id ?? 'N/A' }}
                @elseif($related == 'pt_patent_tkts')
                  Related Transactions - Patent #{{ $id ?? 'N/A' }}
                @else
                  Related Transactions - Trademark #{{ $id ?? 'N/A' }}
                @endif
              </h1>
            </div>
            <div class="col-md-6 text-right">
              <ol class="breadcrumb breadcrumb-modern float-right">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                @if($related == 'li_cases' && Route::has('litigation.cases.index'))
                  <li class="breadcrumb-item"><a href="{{ route('litigation.cases.index') }}">Litigation Cases</a></li>
                  @if(isset($id) && Route::has('litigation.cases.edit'))
                    <li class="breadcrumb-item"><a href="{{ route('litigation.cases.edit', $id) }}">Case #{{ $id }}</a></li>
                  @endif
                @elseif($related == 'pt_patent_tkts' && Route::has('patent.applications.index'))
                  <li class="breadcrumb-item"><a href="{{ route('patent.applications.index') }}">Patent Applications</a></li>
                  @if(isset($id) && Route::has('patent.applications.edit'))
                    <li class="breadcrumb-item"><a href="{{ route('patent.applications.edit', $id) }}">Patent #{{ $id }}</a></li>
                  @endif
                @else
                  <li class="breadcrumb-item"><a href="{{ route('trademarkstkts.index') }}">Trademarks</a></li>
                  @if(isset($trademark_id))
                    <li class="breadcrumb-item"><a href="{{ route('trademarkstkts.show', $trademark_id) }}">Trademark #{{ $trademark_id }}</a></li>
                  @endif
                @endif
                <li class="breadcrumb-item active">Transactions</li>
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
        @if(session('success') || session('error') || request('success'))
          <div class="alert-modern {{ (session('success') || request('success')) ? 'alert-success-modern' : 'alert-danger-modern' }}">
            <i class="fas {{ (session('success') || request('success')) ? 'fa-check-circle' : 'fa-exclamation-circle' }}"></i>
            <div>
              <strong>{{ (session('success') || request('success')) ? 'Success!' : 'Error!' }}</strong>
              <p class="mb-0">{{ session('success') ?? session('error') ?? request('success') }}</p>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="position: absolute; right: 1rem; top: 1rem;">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        @php
          // Define GCC countries and required transaction types
          $gccCountries = ['Saudi Arabia', 'Bahrain', 'United Arab Emirates'];
          $requiredTransactionTypes = [
              10 => 'Filing',
              12 => 'Publication', 
              13 => 'Final Registration'
          ];
          
          $isGCCCountry = false;
          $currentCountry = '';
          $completedTransactionTypes = [];
          
          // Get country information
          // NOTE: The GCC "3 required transactions" rule (Filing, Publication, Final
          // Registration) only applies to trademarks, not litigation cases or patents.
          if (isset($transactions) && $transactions->count() > 0 && $related === 'trade_mark_tickets') {
              $currentCountry = $transactions->first()->country ?? '';
              $isGCCCountry = in_array($currentCountry, $gccCountries);
              
              // Get completed transaction types
              if ($isGCCCountry) {
                  foreach ($transactions as $transaction) {
                      if (isset($transaction->transaction_type_id) && array_key_exists($transaction->transaction_type_id, $requiredTransactionTypes)) {
                          $completedTransactionTypes[$transaction->transaction_type_id] = $requiredTransactionTypes[$transaction->transaction_type_id];
                      }
                  }
              }
          }
        @endphp

        <!-- Summary Statistics -->
        @php
          // Get all items from transactions (works for both Collection and Paginator)
          $allTransactionItems = method_exists($transactions, 'items') ? collect($transactions->items()) : $transactions;
          $totalTransactionCount = method_exists($transactions, 'total') ? $transactions->total() : $transactions->count();
          
          // Calculate completed count (all steps approved)
          $completedCount = $allTransactionItems->filter(function($t) {
            $seq = $t->approval_sequence ?? [];
            return count($seq) > 0 && collect($seq)->every(fn($step) => ($step['status'] ?? '') === 'T');
          })->count();
          
          // Calculate pending count
          $pendingCount = $allTransactionItems->count() - $completedCount;
          
          // Calculate total value (only from current page items)
          $totalValue = $allTransactionItems->sum('value_usd');
        @endphp

        <div class="row mb-4">
          <div class="col-md-3">
            <div class="info-card">
              <div class="info-card-icon" style="background: var(--primary-gradient);">
                <i class="fas fa-list"></i>
              </div>
              <div class="info-card-value">{{ $totalTransactionCount }}</div>
              <div class="info-card-label">Total Transactions</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="info-card">
              <div class="info-card-icon" style="background: var(--success-gradient);">
                <i class="fas fa-check-circle"></i>
              </div>
              <div class="info-card-value">{{ $completedCount }}</div>
              <div class="info-card-label">Completed</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="info-card">
              <div class="info-card-icon" style="background: var(--warning-gradient);">
                <i class="fas fa-clock"></i>
              </div>
              <div class="info-card-value">{{ $pendingCount }}</div>
              <div class="info-card-label">Pending</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="info-card">
              <div class="info-card-icon" style="background: var(--info-gradient);">
                <i class="fas fa-dollar-sign"></i>
              </div>
              <div class="info-card-value">${{ number_format($totalValue, 2) }}</div>
              <div class="info-card-label">Total Value (USD)</div>
            </div>
          </div>
        </div>

        <!-- GCC Status Card -->
        @if($isGCCCountry)
          <div class="gcc-status-card">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <h4 class="mb-0">
                <i class="fas fa-flag mr-2"></i>
                GCC Country Compliance - {{ $currentCountry }}
              </h4>
              @php
                $completedCount = count($completedTransactionTypes);
                $totalRequired = count($requiredTransactionTypes);
                $completionPercentage = ($completedCount / $totalRequired) * 100;
              @endphp
              <span class="badge badge-light" style="font-size: 1rem; padding: 0.75rem 1.5rem;">
                {{ $completedCount }}/{{ $totalRequired }} Required
              </span>
            </div>

            <p class="mb-3">This trademark requires 3 specific transactions: Filing, Publication, and Final Registration.</p>

            <div class="row mb-3">
              @foreach($requiredTransactionTypes as $typeId => $typeName)
                <div class="col-md-4">
                  <div class="requirement-item {{ isset($completedTransactionTypes[$typeId]) ? 'completed' : 'pending' }}">
                    <div class="d-flex align-items-center gap-2">
                      @if(isset($completedTransactionTypes[$typeId]))
                        <i class="fas fa-check-circle" style="font-size: 1.5rem; color: #20e3b2;"></i>
                      @else
                        <i class="fas fa-times-circle" style="font-size: 1.5rem; color: #f5576c;"></i>
                      @endif
                      <strong>{{ $typeName }}</strong>
                    </div>
                    @if(isset($completedTransactionTypes[$typeId]))
                      <span class="badge badge-success">✓ Completed</span>
                    @else
                      <span class="badge badge-danger">✗ Missing</span>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>

            <div class="progress-modern">
              <div class="progress-bar-modern" style="width: {{ $completionPercentage }}%;">
                {{ number_format($completionPercentage, 0) }}%
              </div>
            </div>

            @if($completionPercentage == 100)
              <div class="alert alert-success mt-3 mb-0" style="background: rgba(255, 255, 255, 0.2); color: white; border: none;">
                <i class="fas fa-check-circle mr-2"></i>
                <strong>All required transactions completed!</strong> This {{ $related == 'li_cases' ? 'case' : ($related == 'pt_patent_tkts' ? 'patent' : 'trademark') }} has all necessary transactions for {{ $currentCountry }}.
              </div>
            @else
              <div class="alert alert-warning mt-3 mb-0" style="background: rgba(255, 255, 255, 0.2); color: white; border: none;">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                <strong>Action Required:</strong> {{ $totalRequired - $completedCount }} transaction(s) still needed for {{ $currentCountry }}.
              </div>
            @endif
          </div>
        @endif

        <!-- Action Bar -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
          <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('acc-transactions.RelatedToTransAction', [$related, $id]) }}" class="btn btn-primary-modern btn-modern">
              <i class="fas fa-sync"></i>
              Refresh
            </a>

            @if(isset($back_url))
              <a href="{{ $back_url }}" class="btn btn-secondary btn-modern" style="background: #6c757d; color: white;">
                <i class="fas fa-arrow-left"></i>
                Back to {{ $related == 'li_cases' ? 'Case' : ($related == 'pt_patent_tkts' ? 'Patent' : 'Trademark') }}
              </a>
            @endif
          </div>

          <!-- View Toggle -->
          <div class="view-toggle">
            <button id="cardViewBtn" class="active" onclick="switchView('card')">
              <i class="fas fa-th-large mr-2"></i>Card View
            </button>
            <button id="tableViewBtn" onclick="switchView('table')">
              <i class="fas fa-table mr-2"></i>Table View
            </button>
          </div>
        </div>

        <!-- Search & Filter Bar -->
        <div class="filter-bar">
          <div class="row">
            <div class="col-md-8">
              <div class="search-wrapper">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="searchInput" class="search-input" placeholder="Search by reference, client, procedure, or transaction type...">
              </div>
            </div>
            <div class="col-md-4">
              <select id="statusFilter" class="form-control" style="border: 2px solid #e2e8f0; border-radius: 10px; padding: 0.75rem 1rem;">
                <option value="">All Statuses</option>
                <option value="completed">Completed</option>
                <option value="pending">Pending</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Transactions List - Card View -->
        <div id="cardView" class="transactions-container">
          @if($transactions->count() > 0)
            @foreach($transactions as $transaction)
              <div class="transaction-card {{ $isGCCCountry && isset($transaction->transaction_type_id) && array_key_exists($transaction->transaction_type_id, $requiredTransactionTypes) ? 'gcc-required' : '' }}" data-transaction-id="{{ $transaction->id }}">
                <div class="transaction-header">
                  <div>
                    <div class="transaction-title">
                      <i class="fas fa-file-invoice-dollar mr-2"></i>
                      {{ $transaction->transaction_type_name }}
                      @if($isGCCCountry && isset($transaction->transaction_type_id) && array_key_exists($transaction->transaction_type_id, $requiredTransactionTypes))
                        <span class="badge-modern badge-required">
                          <i class="fas fa-star"></i>
                          Required for {{ $currentCountry }}
                        </span>
                      @endif
                    </div>
                    <div class="transaction-meta">
                      <div class="meta-item">
                        <i class="fas fa-hashtag"></i>
                        <strong>Ref:</strong> {{ $transaction->reference ?? 'N/A' }}
                      </div>
                      <div class="meta-item">
                        <i class="fas fa-globe"></i>
                        <strong>Country:</strong> {{ $transaction->country }}
                      </div>
                      <div class="meta-item">
    <i class="fas fa-calendar-alt"></i>
    <strong>Deadline:</strong> {{ $transaction->deadline ?? 'N/A' }}
</div>

<div class="meta-item">
    <i class="fas fa-dollar-sign"></i>
    <strong>Value:</strong> ${{ number_format($transaction->value_usd ?? 0, 2) }}
</div>

<div class="meta-item">
    <i class="fas fa-calendar-check"></i>
    <strong>Transaction Date:</strong>
    {{ $transaction->transaction_date ? \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') : 'N/A' }}
</div>

<div class="meta-item">
    <i class="fas fa-money-bill-wave"></i>
    <strong>Payment Status:</strong>

        <span class="badge bg-success">{{$transaction->is_paid}}</span>
 
</div>

                    </div>
                  </div>

                  @if($transaction->logo_path)
                    <div>
                      @if($related == 'li_cases')
                        <img src="/public/LitigationLogo/{{ $transaction->logo_path }}" class="transaction-logo" alt="Logo">
                      @elseif($related == 'pt_patent_tkts')
                        <img src="/public/PatentLogo/{{ $transaction->logo_path }}" class="transaction-logo" alt="Logo">
                      @else
                        <img src="/public/TradeMarksLogo/{{ $transaction->logo_path }}" class="transaction-logo" alt="Logo">
                      @endif
                    </div>
                  @endif
                </div>

                <div class="row mb-3">
                  <div class="col-md-6">
                    <div class="meta-item">
                      <i class="fas fa-clipboard-list"></i>
                      <strong>Procedure:</strong> {{ $transaction->procedure_name ?? 'N/A' }}
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="meta-item">
                      <i class="fas fa-user"></i>
                      <strong>Client:</strong> {{ $transaction->client_name ?? 'N/A' }}
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="meta-item">
                      <i class="fas fa-user-tie"></i>
                      <strong>Applicant:</strong> {{ $transaction->applicant_name ?? 'N/A' }}
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="meta-item">
                      <i class="fas fa-handshake"></i>
                      <strong>Associate:</strong> {{ $transaction->associate_name ?? 'N/A' }}
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="meta-item">
                      <i class="fas fa-file-invoice"></i>
                      <strong>Invoice:</strong> {{ $transaction->InvoiceNo ?? 'N/A' }}
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="meta-item">
                      <i class="fas fa-receipt"></i>
                      <strong>Bill Issued:</strong> 
                      <span class="badge {{ $transaction->has_bills ? 'badge-success' : 'badge-secondary' }}">
                        {{ $transaction->has_bills ? 'Yes' : 'No' }}
                      </span>
                    </div>
                  </div>
                </div>

                <!-- Approval Sequence (steps: Role X or Role Y) -->
                @if($transaction->approval_sequence && count($transaction->approval_sequence) > 0)
                  <div class="mb-3">
                    <small class="text-muted d-block mb-2">
                      <i class="fas fa-tasks mr-1"></i>
                      <strong>Approval Sequence:</strong>
                    </small>
                    <div class="approval-sequence">
                      @foreach($transaction->approval_sequence as $index => $step)
                        <div class="approval-step {{ ($step['status'] ?? 'F') === 'T' ? 'done' : 'pending' }}">
                          <i class="fas fa-{{ ($step['status'] ?? 'F') === 'T' ? 'check-circle' : 'clock' }}"></i>
                          Step {{ $index + 1 }}: {{ $step['name'] }}
                        </div>
                      @endforeach
                    </div>
                  </div>
                @endif

                <!-- Action Buttons -->
                <div class="d-flex gap-2 flex-wrap">
                  <a href="/acc-transactions/edit/{{ $transaction->id }}" target="_blank" class="btn btn-info-modern btn-modern btn-sm">
                    <i class="fas fa-eye"></i>
                    View Details
                  </a>

                  @if($related == 'li_cases' && Route::has('litigation.cases.edit'))
                    <a href="{{ route('litigation.cases.edit', $transaction->related_id) }}" target="_blank" class="btn btn-primary-modern btn-modern btn-sm">
                      <i class="fas fa-gavel"></i>
                      View Case
                    </a>
                  @elseif($related == 'pt_patent_tkts' && Route::has('patent.applications.edit'))
                    <a href="{{ route('patent.applications.edit', $transaction->related_id) }}" target="_blank" class="btn btn-primary-modern btn-modern btn-sm">
                      <i class="fas fa-file-alt"></i>
                      View Patent
                    </a>
                  @else
                    <a href="{{ route('trademarkstkts.show', $transaction->related_id) }}" target="_blank" class="btn btn-primary-modern btn-modern btn-sm">
                      <i class="fas fa-trademark"></i>
                      View Trademark
                    </a>
                  @endif

                  @can('transaction-delete')
                  <form method="POST" action="{{ route('acc-transactions.destroy', $transaction->id) }}" 
                        style="display:inline-block" 
                        onsubmit="return confirmDelete('{{ $transaction->reference }}')">
                    @csrf 
                    @method('DELETE')
                    <button class="btn btn-danger-modern btn-modern btn-sm" type="submit">
                      <i class="fas fa-trash"></i>
                      Delete
                    </button>
                  </form>
                  @endcan
                </div>
              </div>
            @endforeach
          @else
            <div class="empty-state">
              <div class="empty-state-icon">
                <i class="fas fa-inbox"></i>
              </div>
              <div class="empty-state-text">
                No transactions found for this {{ $related == 'li_cases' ? 'case' : ($related == 'pt_patent_tkts' ? 'patent' : 'trademark') }}
              </div>
              <p class="text-muted">Transactions will appear here once they are created.</p>
            </div>
          @endif
        </div>

        <!-- Transactions List - Table View (Hidden by default) -->
        <div id="tableView" style="display: none;">
          <div class="card-modern">
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead style="background: var(--primary-gradient); color: white;">
                  <tr>
                    <th>Reference</th>
                    <th>Type</th>
                    <th>Country</th>
                    <th>Client</th>
                    <th>Value (USD)</th>
                    <th>Deadline</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @if($transactions->count() > 0)
                    @foreach($transactions as $transaction)
                      <tr>
                        <td>{{ $transaction->reference ?? 'N/A' }}</td>
                        <td>
                          {{ $transaction->transaction_type_name }}
                          @if($isGCCCountry && isset($transaction->transaction_type_id) && array_key_exists($transaction->transaction_type_id, $requiredTransactionTypes))
                            <span class="badge badge-warning">
                              <i class="fas fa-star"></i>
                            </span>
                          @endif
                        </td>
                        <td>{{ $transaction->country }}</td>
                        <td>{{ $transaction->client_name ?? 'N/A' }}</td>
                        <td>${{ number_format($transaction->value_usd ?? 0, 2) }}</td>
                        <td>{{ $transaction->deadline ?? 'N/A' }}</td>
                        <td>
                          @php
                            $seq = $transaction->approval_sequence ?? [];
                            $allApproved = count($seq) > 0 && collect($seq)->every(fn($s) => ($s['status'] ?? '') === 'T');
                          @endphp
                          <span class="badge {{ $allApproved ? 'badge-success' : 'badge-warning' }}">
                            {{ $allApproved ? 'Completed' : 'Pending' }}
                          </span>
                        </td>
                        <td>
                          <div class="btn-group btn-group-sm">
                            <a href="/acc-transactions/edit/{{ $transaction->id }}" target="_blank" class="btn btn-info btn-sm">
                              <i class="fas fa-eye"></i>
                            </a>
                            @can('transaction-delete')
                            <form method="POST" action="{{ route('acc-transactions.destroy', $transaction->id) }}" 
                                  style="display:inline-block" 
                                  onsubmit="return confirmDelete('{{ $transaction->reference }}')">
                              @csrf 
                              @method('DELETE')
                              <button class="btn btn-danger btn-sm" type="submit">
                                <i class="fas fa-trash"></i>
                              </button>
                            </form>
                            @endcan
                          </div>
                        </td>
                      </tr>
                    @endforeach
                  @else
                    <tr>
                      <td colspan="8" class="text-center text-muted py-4">
                        <i class="fas fa-inbox fa-2x mb-2"></i><br>
                        No transactions found
                      </td>
                    </tr>
                  @endif
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Pagination -->
        @if(method_exists($transactions, 'links'))
          <div class="d-flex justify-content-center mt-4">
            {{ $transactions->links() }}
          </div>
        @endif

      </div>
    </section>
  </div>

  @if($related == 'li_cases')
    @include('litigation::layouts.footer')
  @elseif($related == 'pt_patent_tkts')
    @include('patent::layouts.footer')
  @else
    @include('layouts.footer')
  @endif

  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@if($related == 'li_cases')
  @include('litigation::layouts.footerscript')
@elseif($related == 'pt_patent_tkts')
  @include('layouts.footerscript')
@else
  @include('layouts.footerscript')
@endif

<script>
$(document).ready(function() {
  // View Toggle
  window.switchView = function(view) {
    if (view === 'card') {
      $('#cardView').show();
      $('#tableView').hide();
      $('#cardViewBtn').addClass('active');
      $('#tableViewBtn').removeClass('active');
      localStorage.setItem('transactionView', 'card');
    } else {
      $('#cardView').hide();
      $('#tableView').show();
      $('#tableViewBtn').addClass('active');
      $('#cardViewBtn').removeClass('active');
      localStorage.setItem('transactionView', 'table');
    }
  };

  // Load saved view preference
  const savedView = localStorage.getItem('transactionView') || 'card';
  switchView(savedView);

  // Search functionality
  $('#searchInput').on('keyup', function() {
    const searchTerm = $(this).val().toLowerCase();
    filterTransactions();
  });

  // Status filter
  $('#statusFilter').on('change', function() {
    filterTransactions();
  });

  function filterTransactions() {
    const searchTerm = $('#searchInput').val().toLowerCase();
    const statusFilter = $('#statusFilter').val();

    $('.transaction-card').each(function() {
      const cardText = $(this).text().toLowerCase();
      const matchesSearch = searchTerm === '' || cardText.includes(searchTerm);
      
      let matchesStatus = true;
      if (statusFilter) {
        const approvalSteps = $(this).find('.approval-step.done').length;
        const totalSteps = $(this).find('.approval-step').length;
        const isCompleted = approvalSteps === totalSteps && totalSteps > 0;
        matchesStatus = (statusFilter === 'completed' && isCompleted) || (statusFilter === 'pending' && !isCompleted);
      }

      if (matchesSearch && matchesStatus) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });
  }

  // Delete confirmation
  window.confirmDelete = function(reference) {
    return confirm(`Are you sure you want to delete transaction: ${reference}?\n\nThis action cannot be undone!`);
  };

  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert-modern').fadeOut('slow');
  }, 5000);
});
</script>

</body>
</html>
