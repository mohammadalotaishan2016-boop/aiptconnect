<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Pending Trademarks for Approval - {{ config('app.name') }}</title>

  @include('layouts.headerscript')
  
  <style>
    .preloader {
      display: none !important;
    }
    
    .page-header-pending {
      background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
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
      border-left: 4px solid #ffc107;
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
      border-left: 4px solid #ffc107;
      box-shadow: 0 0 10px rgba(255, 193, 7, 0.1);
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
    
    .pending-badge {
      background-color: #ffc107;
      color: #212529;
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
    }
    
    .table tbody tr:hover {
      background-color: #fff3cd;
    }
    
    .action-buttons {
      display: flex;
      gap: 5px;
    }

    /* Inline edit mini-buttons */
    .editable-tm {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      flex-wrap: nowrap;
    }
    .editable-tm .edit-input,
    .editable-tm .edit-select {
      margin-left: 6px;
    }
    .tm-mini-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 24px;
      height: 24px;
      border-radius: 6px;
      border: 1px solid rgba(0, 0, 0, 0.08);
      background: #fff;
      color: #6c757d;
      cursor: pointer;
      transition: background-color 0.15s ease, transform 0.02s ease, border-color 0.15s ease, color 0.15s ease;
      user-select: none;
    }
    .tm-mini-btn:hover {
      background: #f3f6f9;
      border-color: rgba(0, 0, 0, 0.14);
      color: #343a40;
    }
    .tm-mini-btn:active {
      transform: translateY(1px);
    }
    .tm-mini-btn.tm-mini-btn-save {
      color: #1e7e34;
      border-color: rgba(30, 126, 52, 0.25);
      background: rgba(40, 167, 69, 0.06);
    }
    .tm-mini-btn.tm-mini-btn-save:hover {
      background: rgba(40, 167, 69, 0.12);
      border-color: rgba(30, 126, 52, 0.35);
    }
    .tm-mini-btn.tm-mini-btn-cancel {
      color: #bd2130;
      border-color: rgba(189, 33, 48, 0.25);
      background: rgba(220, 53, 69, 0.06);
    }
    .tm-mini-btn.tm-mini-btn-cancel:hover {
      background: rgba(220, 53, 69, 0.12);
      border-color: rgba(189, 33, 48, 0.35);
    }
    .editable-tm.is-saving {
      opacity: 0.75;
      pointer-events: none;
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
        <div class="page-header-pending">
          <div class="row align-items-center">
            <div class="col-sm-6">
              <h1 class="m-0">
                <i class="fas fa-clock"></i> Pending Trademarks for Approval
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">Review and approve trademarks created by agents</p>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right bg-transparent mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white"><i class="fas fa-home"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('trademarkstkts.index') }}" class="text-white">Trademarks</a></li>
                <li class="breadcrumb-item active text-white">Pending Approval</li>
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

        @if (isset($warning) && $warning)
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
          <i class="fas fa-exclamation-triangle mr-2"></i>{{ $warning }}
          <button type="button" class="close" data-dismiss="alert">
            <span>&times;</span>
          </button>
        </div>
        @endif

        <!-- Statistics Row -->
        <div class="row">
          <div class="col-lg-3 col-md-6">
            <div class="stats-box" style="border-left-color: #ffc107;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number" style="color: #ffc107;">{{ $trademarkstkts->total() }}</p>
                  <p class="stats-label">Pending Approval</p>
                </div>
                <div>
                  <i class="fas fa-clock fa-3x" style="color: #ffc107; opacity: 0.2;"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-3 col-md-6">
            <div class="stats-box" style="border-left-color: #20e3b2;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <p class="stats-number" style="color: #20e3b2;">{{ $trademarkstkts->count() }}</p>
                  <p class="stats-label">Showing Results</p>
                </div>
                <div>
                  <i class="fas fa-list fa-3x" style="color: #20e3b2; opacity: 0.2;"></i>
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
            <div class="stats-box" style="border-left-color: #dc3545;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <a href="{{ route('trademarkstkts.trashed') }}" class="text-decoration-none">
                    <p class="stats-number" style="color: #dc3545;"><i class="fas fa-trash-alt"></i></p>
                    <p class="stats-label">View Trashed</p>
                  </a>
                </div>
                <div>
                  <i class="fas fa-recycle fa-3x" style="color: #dc3545; opacity: 0.2;"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Trademarks Table -->
        <div class="card trademarks-card">
          <div class="card-header" style="background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); color: white;">
            <h3 class="card-title mb-0">
              <i class="fas fa-clock"></i> Pending Approval Queue
            </h3>
            <div class="card-tools">
              <span class="badge badge-light">{{ $trademarkstkts->total() }} Pending</span>
            </div>
          </div>
          <div class="card-body p-0">
            <!-- Filters -->
            <div class="p-3 border-bottom bg-white">
              <form method="GET" action="{{ route('trademarkstkts.pending') }}">
                <div class="row">
                  <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">ID</label>
                    <input type="text" name="id" value="{{ request('id') }}" class="form-control form-control-sm" placeholder="Ticket ID">
                  </div>
                  <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">AIPT Ref</label>
                    <input type="text" name="aiptref" value="{{ request('aiptref') }}" class="form-control form-control-sm" placeholder="AIPT ref">
                  </div>
                  <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">Client Ref</label>
                    <input type="text" name="clientref" value="{{ request('clientref') }}" class="form-control form-control-sm" placeholder="Client ref">
                  </div>
                  <div class="col-lg-3 col-md-3 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">Trademark Name</label>
                    <input type="text" name="trademark_name" value="{{ request('trademark_name') }}" class="form-control form-control-sm" placeholder="Name contains...">
                  </div>
                  <div class="col-lg-1 col-md-2 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">Class</label>
                    <input type="text" name="class" value="{{ request('class') }}" class="form-control form-control-sm" placeholder="Class">
                  </div>
                  <div class="col-lg-3 col-md-4 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">Client</label>
                    <select name="client_id" id="pending_client_id" class="form-control form-control-sm" style="width: 100%;">
                      @if(isset($selectedClient) && $selectedClient)
                        <option value="{{ $selectedClient->id }}" selected>{{ $selectedClient->client_name }}</option>
                      @else
                        <option value="" selected>Any client</option>
                      @endif
                    </select>
                  </div>
                  <div class="col-lg-3 col-md-4 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">Country</label>
                    <select name="country_id" id="pending_country_id" class="form-control form-control-sm" style="width: 100%;">
                      <option value="" {{ request('country_id') === null || request('country_id') === '' ? 'selected' : '' }}>Any country</option>
                      @foreach(($countries ?? []) as $c)
                        <option value="{{ $c->id }}" {{ (string)request('country_id') === (string)$c->id ? 'selected' : '' }}>{{ $c->country_name }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-lg-3 col-md-4 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">Procedure</label>
                    <select name="procedure_id" id="pending_procedure_id" class="form-control form-control-sm" style="width: 100%;">
                      <option value="" {{ request('procedure_id') === null || request('procedure_id') === '' ? 'selected' : '' }}>Any procedure</option>
                      @foreach(($procedures ?? []) as $p)
                        <option value="{{ $p->id }}" {{ (string)request('procedure_id') === (string)$p->id ? 'selected' : '' }}>{{ $p->procedure_name }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">Opponent</label>
                    <select name="has_opponent" class="form-control form-control-sm">
                      <option value="" {{ request('has_opponent') === null || request('has_opponent') === '' ? 'selected' : '' }}>Any</option>
                      <option value="1" {{ request('has_opponent') === '1' ? 'selected' : '' }}>Has opponent</option>
                      <option value="0" {{ request('has_opponent') === '0' ? 'selected' : '' }}>No opponent</option>
                    </select>
                  </div>
                  <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">Related Case</label>
                    <select name="is_related_to_case" class="form-control form-control-sm">
                      <option value="" {{ request('is_related_to_case') === null || request('is_related_to_case') === '' ? 'selected' : '' }}>Any</option>
                      <option value="1" {{ request('is_related_to_case') === '1' ? 'selected' : '' }}>Related</option>
                      <option value="0" {{ request('is_related_to_case') === '0' ? 'selected' : '' }}>Not related</option>
                    </select>
                  </div>
                  <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="mb-1 text-muted" style="font-size: 0.8rem;">Per page</label>
                    <select name="per_page" class="form-control form-control-sm">
                      @php($pp = request('per_page'))
                      <option value="" {{ $pp === null || $pp === '' ? 'selected' : '' }}>25</option>
                      <option value="10" {{ $pp === '10' ? 'selected' : '' }}>10</option>
                      <option value="25" {{ $pp === '25' ? 'selected' : '' }}>25</option>
                      <option value="50" {{ $pp === '50' ? 'selected' : '' }}>50</option>
                      <option value="100" {{ $pp === '100' ? 'selected' : '' }}>100</option>
                      <option value="200" {{ $pp === '200' ? 'selected' : '' }}>200</option>
                    </select>
                  </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                  <div class="text-muted" style="font-size: 0.85rem;">
                    Filters apply to all pending rows.
                  </div>
                  <div>
                    <a href="{{ route('trademarkstkts.pending') }}" class="btn btn-sm btn-outline-secondary">
                      <i class="fas fa-undo mr-1"></i>Reset
                    </a>
                    <button type="submit" class="btn btn-sm btn-primary">
                      <i class="fas fa-filter mr-1"></i>Filter
                    </button>
                  </div>
                </div>
              </form>
            </div>

            <?php if (($trademarkstkts->count() ?? 0) > 0): ?>
            <div class="table-responsive">
              <table id="trademarksTable" class="table table-hover table-striped mb-0">
                <thead class="bg-light">
                  <tr>
                    <?php
                      $pendingColumns = $pendingColumns ?? (array) config('trademarks_pending.pending_columns.presets.default', []);
                      $pendingColumnsMeta = $pendingColumnsMeta ?? (array) config('trademarks_pending.pending_columns.meta', []);
                    ?>
                    @foreach($pendingColumns as $col)
                      @php($m = $pendingColumnsMeta[$col] ?? ['label' => $col, 'icon' => null, 'th_style' => null, 'th_class' => null])
                      <th style="{{ $m['th_style'] ?? '' }}" class="{{ $m['th_class'] ?? '' }}">
                        @if(!empty($m['icon']))<i class="{{ $m['icon'] }}"></i>@endif
                        {{ $m['label'] ?? $col }}
                      </th>
                    @endforeach
                  </tr>
                </thead>
                <tbody>
                  @foreach($trademarkstkts as $trademark)
                  <tr data-ticket-id="{{ $trademark->id }}">
                    @foreach($pendingColumns as $col)
                      @switch($col)
                        @case('logo')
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
                          @break

                        @case('reference')
                          <td>
                            <strong style="color: #667eea;">{{ $trademark->aiptref }}</strong>
                            @if($trademark->clientref)
                              <br><small class="text-muted">{{ $trademark->clientref }}</small>
                            @endif
                          </td>
                          @break

                        @case('trademark_name')
                          <td>
                            <strong>{{ $trademark->trademark_name }}</strong>
                            @include('trademarks::partials.verified-label', [
                              'verifiedAt' => $trademark->verified_at ?? null,
                              'verifiedByName' => $trademark->verified_by_name ?? null,
                            ])
                          </td>
                          @break

                        @case('client')
                          <td>{{ $trademark->client_name }}</td>
                          @break

                        @case('country')
                          <td>
                            <i class="fas fa-globe mr-1" style="color: #667eea;"></i>
                            {{ $trademark->country_name }}
                          </td>
                          @break

                        @case('class')
                          <td class="text-center">
                            @if($trademark->class)
                              <span class="badge badge-light" style="background: #e9ecef; color: #495057; font-weight: 600;">
                                {{ $trademark->class }}
                              </span>
                            @else
                              <span class="text-muted">-</span>
                            @endif
                          </td>
                          @break

                        @case('filing_no')
                          <td>
                            <span class="editable-tm" data-field="filing_no" data-value="{{ $trademark->filing_no ?? '' }}">
                              <span class="display">
                                @if(!empty($trademark->filing_no))
                                  {{ $trademark->filing_no }}
                                @else
                                  <span class="text-muted">-</span>
                                @endif
                              </span>
                              <input type="text" class="form-control form-control-sm d-none edit-input" style="max-width:160px;display:inline-block" value="{{ $trademark->filing_no ?? '' }}">
                              <span class="tm-mini-btn edit-trigger" title="Edit filing no"><i class="fas fa-pen"></i></span>
                              <span class="tm-mini-btn tm-mini-btn-save save-trigger d-none" title="Save"><i class="fas fa-check"></i></span>
                              <span class="tm-mini-btn tm-mini-btn-cancel cancel-trigger d-none" title="Cancel"><i class="fas fa-times"></i></span>
                              <span class="tm-mini-btn saving-spinner d-none" title="Saving..."><i class="fas fa-spinner fa-spin"></i></span>
                            </span>
                          </td>
                          @break

                        @case('filing_date')
                          <td>
                            <span class="editable-tm" data-field="filing_date" data-value="{{ $trademark->filing_date ? \Carbon\Carbon::parse($trademark->filing_date)->format('Y-m-d') : '' }}">
                              <span class="display">
                                @if(!empty($trademark->filing_date))
                                  {{ \Carbon\Carbon::parse($trademark->filing_date)->format('M d, Y') }}
                                @else
                                  <span class="text-muted">-</span>
                                @endif
                              </span>
                              <input type="date" class="form-control form-control-sm d-none edit-input" style="max-width:160px;display:inline-block" value="{{ $trademark->filing_date ? \Carbon\Carbon::parse($trademark->filing_date)->format('Y-m-d') : '' }}">
                              <span class="tm-mini-btn edit-trigger" title="Edit filing date"><i class="fas fa-pen"></i></span>
                              <span class="tm-mini-btn tm-mini-btn-save save-trigger d-none" title="Save"><i class="fas fa-check"></i></span>
                              <span class="tm-mini-btn tm-mini-btn-cancel cancel-trigger d-none" title="Cancel"><i class="fas fa-times"></i></span>
                              <span class="tm-mini-btn saving-spinner d-none" title="Saving..."><i class="fas fa-spinner fa-spin"></i></span>
                            </span>
                          </td>
                          @break

                        @case('renewal_date')
                          <td>
                            <span class="editable-tm" data-field="renewal_date" data-value="{{ $trademark->renewal_date ? \Carbon\Carbon::parse($trademark->renewal_date)->format('Y-m-d') : '' }}">
                              <span class="display">
                                @if(!empty($trademark->renewal_date))
                                  {{ \Carbon\Carbon::parse($trademark->renewal_date)->format('M d, Y') }}
                                @else
                                  <span class="text-muted">-</span>
                                @endif
                              </span>
                              <input type="date" class="form-control form-control-sm d-none edit-input" style="max-width:160px;display:inline-block" value="{{ $trademark->renewal_date ? \Carbon\Carbon::parse($trademark->renewal_date)->format('Y-m-d') : '' }}">
                              <span class="tm-mini-btn edit-trigger" title="Edit renewal date"><i class="fas fa-pen"></i></span>
                              <span class="tm-mini-btn tm-mini-btn-save save-trigger d-none" title="Save"><i class="fas fa-check"></i></span>
                              <span class="tm-mini-btn tm-mini-btn-cancel cancel-trigger d-none" title="Cancel"><i class="fas fa-times"></i></span>
                              <span class="tm-mini-btn saving-spinner d-none" title="Saving..."><i class="fas fa-spinner fa-spin"></i></span>
                            </span>
                          </td>
                          @break

                        @case('procedure')
                          <td>
                            <span class="editable-tm" data-field="procedure_id" data-value="{{ $trademark->procedure_id ?? '' }}">
                              <span class="display">
                                @if(!empty($trademark->procedure_name))
                                  {{ $trademark->procedure_name }}
                                @else
                                  <span class="text-muted">-</span>
                                @endif
                              </span>
                              <select class="form-control form-control-sm d-none edit-select" style="max-width:220px;display:inline-block">
                                <option value="">—</option>
                                @foreach(($procedures ?? []) as $p)
                                  <option value="{{ $p->id }}" {{ (string)($trademark->procedure_id ?? '') === (string)$p->id ? 'selected' : '' }}>{{ $p->procedure_name }}</option>
                                @endforeach
                              </select>
                              <span class="tm-mini-btn edit-trigger" title="Edit procedure"><i class="fas fa-pen"></i></span>
                              <span class="tm-mini-btn tm-mini-btn-save save-trigger d-none" title="Save"><i class="fas fa-check"></i></span>
                              <span class="tm-mini-btn tm-mini-btn-cancel cancel-trigger d-none" title="Cancel"><i class="fas fa-times"></i></span>
                              <span class="tm-mini-btn saving-spinner d-none" title="Saving..."><i class="fas fa-spinner fa-spin"></i></span>
                            </span>
                          </td>
                          @break

                        @case('tm_status')
                          <td>
                            <span class="editable-tm" data-field="methode_id" data-value="{{ $trademark->methode_id ?? '' }}">
                              <span class="display">
                                <span class="status-badge tm-status-badge" style="background-color: {{ $trademark->color ?? '#6c757d' }}; color: white;">
                                  {{ $trademark->_methode_name ?? 'N/A' }}
                                </span>
                              </span>
                              <select class="form-control form-control-sm d-none edit-select" style="max-width:220px;display:inline-block">
                                <option value="">—</option>
                                @foreach(($methodes ?? []) as $m)
                                  <option value="{{ $m->id }}" data-color="{{ $m->color ?? '#6c757d' }}" {{ (string)($trademark->methode_id ?? '') === (string)$m->id ? 'selected' : '' }}>{{ $m->_methode_name }}</option>
                                @endforeach
                              </select>
                              <span class="tm-mini-btn edit-trigger" title="Edit TM status"><i class="fas fa-pen"></i></span>
                              <span class="tm-mini-btn tm-mini-btn-save save-trigger d-none" title="Save"><i class="fas fa-check"></i></span>
                              <span class="tm-mini-btn tm-mini-btn-cancel cancel-trigger d-none" title="Cancel"><i class="fas fa-times"></i></span>
                              <span class="tm-mini-btn saving-spinner d-none" title="Saving..."><i class="fas fa-spinner fa-spin"></i></span>
                            </span>
                          </td>
                          @break

                        @case('actions')
                          <td class="text-center">
                            <div class="action-buttons justify-content-center">
                              <a href="{{ route('trademarkstkts.show', $trademark->id) }}"
                                 class="btn btn-sm btn-info"
                                 title="View Details">
                                <i class="fas fa-eye"></i>
                              </a>
                              @can('trademark-approve')
                              <form action="{{ route('trademarkstkts.approve', $trademark->id) }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit"
                                        class="btn btn-sm btn-success"
                                        title="Approve"
                                        onclick="return confirm('Are you sure you want to approve this trademark?');">
                                  <i class="fas fa-check"></i>
                                </button>
                              </form>
                              <form action="{{ route('trademarkstkts.reject', $trademark->id) }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit"
                                        class="btn btn-sm btn-danger"
                                        title="Reject and move to trash"
                                        onclick="return confirm('Are you sure you want to reject this trademark? It will be moved to trash.');">
                                  <i class="fas fa-trash-alt"></i>
                                </button>
                              </form>
                              @endcan
                            </div>
                          </td>
                          @break

                        @default
                          <td><span class="text-muted">-</span></td>
                      @endswitch
                    @endforeach
                  </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            
            <!-- Pagination -->
            <div class="card-footer bg-light">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  Showing {{ $trademarkstkts->firstItem() ?? 0 }} to {{ $trademarkstkts->lastItem() ?? 0 }} of {{ $trademarkstkts->total() }} pending trademarks
                </div>
                <div>
                  {{ $trademarkstkts->links() }}
                </div>
              </div>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
              <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
              <p class="text-muted">No pending trademarks for approval</p>
              <a href="{{ route('trademarkstkts.index') }}" class="btn btn-primary mt-3">
                <i class="fas fa-arrow-left mr-1"></i>Back to Trademarks
              </a>
            </div>
            <?php endif; ?>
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

  if ($.fn.select2) {
    // Country/Procedure: local select2 (fast)
    $('#pending_country_id, #pending_procedure_id').select2({
      width: '100%',
      theme: 'bootstrap4',
      allowClear: true
    });

    // Client select: AJAX search to avoid loading huge client lists
    $('#pending_client_id').select2({
      width: '100%',
      theme: 'bootstrap4',
      placeholder: 'Any client',
      allowClear: true,
      ajax: {
        url: "{{ route('trademarkstkts.pending.clients') }}",
        dataType: 'json',
        delay: 250,
        data: function (params) {
          return { q: params.term || '', limit: 20 };
        },
        processResults: function (data) {
          return data;
        },
        cache: true
      },
      minimumInputLength: 2
    });
  }
  
  // Auto-dismiss alerts
  setTimeout(function() {
    $('.alert').fadeOut('slow');
  }, 5000);
});

function tmPendingToggleEdit($wrap, on) {
  $wrap.removeClass('is-saving');
  $wrap.find('.saving-spinner').addClass('d-none');
  $wrap.find('.display').toggleClass('d-none', on);
  $wrap.find('.edit-trigger').toggleClass('d-none', on);
  $wrap.find('.save-trigger, .cancel-trigger').toggleClass('d-none', !on);
  $wrap.find('.edit-input, .edit-select').toggleClass('d-none', !on);
}

async function tmPendingSaveField(ticketId, field, value) {
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  const res = await fetch(`{{ route('trademarkstkts.pending-field', ['id' => '__ID__']) }}`.replace('__ID__', ticketId), {
    method: 'PATCH',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': token || ''
    },
    body: JSON.stringify({ field, value })
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok || !data.success) {
    throw new Error(data.message || 'Save failed');
  }
  return data;
}

$(document).on('click', '.editable-tm .edit-trigger', function () {
  const $wrap = $(this).closest('.editable-tm');
  const field = $wrap.data('field');
  const val = $wrap.attr('data-value') || '';
  if ($wrap.find('.edit-input').length) {
    $wrap.find('.edit-input').val(val);
  }
  if ($wrap.find('.edit-select').length) {
    $wrap.find('.edit-select').val(val);
  }
  tmPendingToggleEdit($wrap, true);
});

$(document).on('click', '.editable-tm .cancel-trigger', function () {
  const $wrap = $(this).closest('.editable-tm');
  tmPendingToggleEdit($wrap, false);
});

$(document).on('click', '.editable-tm .save-trigger', async function () {
  const $wrap = $(this).closest('.editable-tm');
  const $tr = $wrap.closest('tr');
  const ticketId = $tr.data('ticket-id') || null;
  if (!ticketId) return;
  const field = $wrap.data('field');
  let value = '';
  if ($wrap.find('.edit-input').length) value = $wrap.find('.edit-input').val();
  if ($wrap.find('.edit-select').length) value = $wrap.find('.edit-select').val();

  try {
    $wrap.addClass('is-saving');
    $wrap.find('.save-trigger, .cancel-trigger').addClass('d-none');
    $wrap.find('.saving-spinner').removeClass('d-none');
    const resp = await tmPendingSaveField(ticketId, field, value);
    $wrap.attr('data-value', resp.meta?.value ?? value ?? '');

    // Update display
    if (field === 'methode_id') {
      const color = resp.meta?.color || '#6c757d';
      const label = resp.display || 'N/A';
      $wrap.find('.tm-status-badge').css('background-color', color).text(label);
    } else if (field === 'procedure_id') {
      const text = resp.display || '';
      $wrap.find('.display').html(text ? $('<div/>').text(text).html() : '<span class="text-muted">-</span>');
    } else {
      const text = resp.display || '';
      $wrap.find('.display').html(text ? $('<div/>').text(text).html() : '<span class="text-muted">-</span>');
    }

    tmPendingToggleEdit($wrap, false);
  } catch (e) {
    $wrap.removeClass('is-saving');
    $wrap.find('.saving-spinner').addClass('d-none');
    $wrap.find('.save-trigger, .cancel-trigger').removeClass('d-none');
    alert(e.message || 'Failed to save');
  }
});
</script>

</body>
</html>
