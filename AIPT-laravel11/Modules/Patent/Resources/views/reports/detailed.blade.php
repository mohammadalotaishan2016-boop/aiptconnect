@php
    $layout =
        isset($useRestrictedLayout) && $useRestrictedLayout ? 'patent::layouts.restricted' : 'patent::layouts.master';
@endphp

@extends($layout)

@section('title', __('Patent Transaction Detailed Report'))

@section('content')

    <div class="container-fluid">
        <!-- Page Header -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0 font-size-18">
                        <i class="mdi mdi-file-document-multiple-outline me-2"></i>{{ __('Patent Transaction Detailed Report') }}
                    </h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="{{ route('patent.dashboard') }}"><i class="mdi mdi-home"></i>
                                    {{ __('Dashboard') }}</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('patent.reports.index') }}">{{ __('Reports') }}</a></li>
                            <li class="breadcrumb-item active">{{ __('Detailed Report') }}</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Card -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="mdi mdi-filter-variant me-2"></i>{{ __('Filter Options') }}
                        </h5>
                        <button type="button" class="btn btn-sm btn-light" data-bs-toggle="collapse"
                            data-bs-target="#filterCollapse" aria-expanded="true">
                            <i class="mdi mdi-chevron-up" id="filterToggleIcon"></i>
                        </button>
                    </div>
                    <div class="collapse show" id="filterCollapse">
                        <div class="card-body">
                            <form method="GET" action="{{ route('patent.reports.detailed') }}" id="filterForm">
                                <!-- Creation Date Filters -->
                                <div class="row g-3 mb-3">
                                    <div class="col-12">
                                        <h6 class="text-muted mb-2">
                                            <i class="mdi mdi-calendar-plus me-1"></i>{{ __('Creation Date Filter') }}
                                        </h6>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="date_from" class="form-label fw-semibold">
                                            <i class="mdi mdi-calendar-start me-1"></i>{{ __('Created From') }}
                                        </label>
                                        <input type="date" name="date_from" id="date_from" class="form-control"
                                            value="{{ $filters['date_from'] }}">
                                        <small class="text-muted">{{ __('Filter by creation date') }}</small>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="date_to" class="form-label fw-semibold">
                                            <i class="mdi mdi-calendar-end me-1"></i>{{ __('Created To') }}
                                        </label>
                                        <input type="date" name="date_to" id="date_to" class="form-control"
                                            value="{{ $filters['date_to'] }}">
                                        <small class="text-muted">{{ __('Filter by creation date') }}</small>
                                    </div>
                                </div>

                                <!-- Transaction Date Filters -->
                                <div class="row g-3 mb-3">
                                    <div class="col-12">
                                        <h6 class="text-muted mb-2">
                                            <i class="mdi mdi-calendar-clock me-1"></i>{{ __('Transaction Date Filter') }}
                                        </h6>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="transaction_date_from" class="form-label fw-semibold">
                                            <i class="mdi mdi-calendar-clock me-1"></i>{{ __('Transaction Date From') }}
                                        </label>
                                        <input type="date" name="transaction_date_from" id="transaction_date_from"
                                            class="form-control" value="{{ $filters['transaction_date_from'] ?? '' }}">
                                        <small class="text-muted">{{ __('Filter by transaction date') }}</small>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="transaction_date_to" class="form-label fw-semibold">
                                            <i class="mdi mdi-calendar-clock-outline me-1"></i>{{ __('Transaction Date To') }}
                                        </label>
                                        <input type="date" name="transaction_date_to" id="transaction_date_to"
                                            class="form-control" value="{{ $filters['transaction_date_to'] ?? '' }}">
                                        <small class="text-muted">{{ __('Filter by transaction date') }}</small>
                                    </div>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-12">
                                        <h6 class="text-muted mb-2">
                                            <i class="mdi mdi-calendar-check me-1"></i>{{ __('Approval Date Filter') }}
                                        </h6>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="approval_date_from" class="form-label fw-semibold">
                                            <i class="mdi mdi-calendar-check me-1"></i>{{ __('Approval Date From') }}
                                        </label>
                                        <input type="date" name="approval_date_from" id="approval_date_from"
                                            class="form-control" value="{{ $filters['approval_date_from'] ?? '' }}">
                                        <small class="text-muted">{{ __('Filter by approval date') }}</small>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="approval_date_to" class="form-label fw-semibold">
                                            <i class="mdi mdi-calendar-check-outline me-1"></i>{{ __('Approval Date To') }}
                                        </label>
                                        <input type="date" name="approval_date_to" id="approval_date_to"
                                            class="form-control" value="{{ $filters['approval_date_to'] ?? '' }}">
                                        <small class="text-muted">{{ __('Filter by approval date') }}</small>
                                    </div>
                                </div>

                                <!-- Search Filter -->
                                <div class="row g-3 mb-3">
                                    <div class="col-12">
                                        <h6 class="text-muted mb-2">
                                            <i class="mdi mdi-magnify me-1"></i>{{ __('Search') }}
                                        </h6>
                                    </div>
                                    <div class="col-md-6 col-lg-4">
                                        <label for="search" class="form-label fw-semibold">
                                            <i class="mdi mdi-magnify me-1"></i>Search by Reference, AIPT Reference, or
                                            Patent Title
                                        </label>
                                        <input type="text" name="search" id="search" class="form-control"
                                            value="{{ $filters['search'] ?? '' }}"
                                            placeholder="Enter Reference, AIPT Ref, or Patent Title...">
                                        <small class="text-muted">Search across transaction reference, AIPT reference, and
                                            patent titles</small>
                                    </div>
                                </div>

                                <!-- Other Filters -->
                                <div class="row g-3">
                                    @if (!isset($isAccountingUser) || !$isAccountingUser)
                                        <div class="col-md-3 col-lg-2">
                                            <label for="status" class="form-label fw-semibold">
                                                <i class="mdi mdi-check-circle-outline me-1"></i>{{ __('Status') }}
                                            </label>
                                            <select name="status" id="status" class="form-select">
                                                <option value="">{{ __('All Statuses') }}</option>
                                                <option value="pending"
                                                    {{ $filters['status'] == 'pending' ? 'selected' : '' }}>{{ __('Pending') }}
                                                </option>
                                                <option value="approved"
                                                    {{ $filters['status'] == 'approved' ? 'selected' : '' }}>{{ __('Approved') }}
                                                </option>
                                                <option value="paid"
                                                    {{ $filters['status'] == 'paid' ? 'selected' : '' }}>
                                                    {{ __('Paid') }}</option>
                                                <option value="rejected"
                                                    {{ $filters['status'] == 'rejected' ? 'selected' : '' }}>{{ __('Rejected') }}
                                                </option>
                                                <option value="cancelled"
                                                    {{ $filters['status'] == 'cancelled' ? 'selected' : '' }}>{{ __('Cancelled') }}
                                                </option>
                                            </select>
                                        </div>
                                    @else
                                        {{-- Accounting users only see approved transactions - show info badge --}}
                                        <div class="col-md-3 col-lg-2">
                                            <label class="form-label fw-semibold">
                                                <i class="mdi mdi-check-circle-outline me-1"></i>{{ __('Status') }}
                                            </label>
                                            <div class="form-control bg-light">
                                                <span class="badge bg-info">{{ __('Approved Only') }}</span>
                                            </div>
                                            <small class="text-muted">{{ __('Accounting view: approved transactions only') }}</small>
                                        </div>
                                    @endif
                                    <div class="col-md-3 col-lg-2">
                                        <label for="bill_status" class="form-label fw-semibold">
                                            <i class="mdi mdi-receipt me-1"></i>{{ __('Bill Status') }} <span
                                                class="text-danger">*</span>
                                        </label>
                                        <select name="bill_status" id="bill_status" class="form-select">
                                            <option value="">{{ __('All Bill Statuses') }}</option>
                                            <option value="not_billed"
                                                {{ $filters['bill_status'] == 'not_billed' ? 'selected' : '' }}>{{ __('Not Billed') }}
                                            </option>
                                            <option value="billed"
                                                {{ $filters['bill_status'] == 'billed' ? 'selected' : '' }}>{{ __('Billed') }}</option>
                                            <option value="partial_paid"
                                                {{ $filters['bill_status'] == 'partial_paid' ? 'selected' : '' }}>{{ __('Partial Paid') }}</option>
                                            <option value="paid"
                                                {{ $filters['bill_status'] == 'paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="country" class="form-label fw-semibold">
                                            <i class="mdi mdi-earth me-1"></i>{{ __('Country') }}
                                        </label>
                                        <select name="country" id="country" class="form-select">
                                            <option value="">{{ __('All Countries') }}</option>
                                            @foreach ($countries as $country)
                                                <option value="{{ $country }}"
                                                    {{ $filters['country'] == $country ? 'selected' : '' }}>
                                                    {{ $country }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="transaction_type_id" class="form-label fw-semibold">
                                            <i class="mdi mdi-swap-horizontal me-1"></i>{{ __('Transaction Type') }}
                                        </label>
                                        <select name="transaction_type_id" id="transaction_type_id" class="form-select">
                                            <option value="">{{ __('All Types') }}</option>
                                            @foreach ($transactionTypes as $type)
                                                <option value="{{ $type->id }}"
                                                    {{ $filters['transaction_type_id'] == $type->id ? 'selected' : '' }}>
                                                    {{ $type->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="patent_id" class="form-label fw-semibold">
                                            <i class="mdi mdi-file-document-outline me-1"></i>{{ __('Patent') }}
                                        </label>
                                        <select name="patent_id" id="patent_id" class="form-select select2">
                                            <option value="">{{ __('All Patents') }}</option>
                                            @foreach ($patents as $patent)
                                                <option value="{{ $patent->id }}"
                                                    {{ $filters['patent_id'] == $patent->id ? 'selected' : '' }}>
                                                    {{ $patent->aipt_ref }} -
                                                    {{ Str::limit($patent->application_title ?? 'N/A', 50) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="created_by" class="form-label fw-semibold">
                                            <i class="mdi mdi-account-plus me-1"></i>{{ __('Created By') }}
                                        </label>
                                        <select name="created_by" id="created_by" class="form-select select2">
                                            <option value="">{{ __('All Users') }}</option>
                                            @foreach ($users ?? [] as $user)
                                                <option value="{{ $user->id }}"
                                                    {{ isset($filters['created_by']) && $filters['created_by'] == $user->id ? 'selected' : '' }}>
                                                    {{ $user->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="invoice_no" class="form-label fw-semibold">
                                            <i class="mdi mdi-file-document-outline me-1"></i>{{ __('Invoice Number') }}
                                        </label>
                                        <input type="text" name="invoice_no" id="invoice_no" class="form-control"
                                            value="{{ $filters['invoice_no'] ?? '' }}"
                                            placeholder="{{ __('Search by invoice number') }}">
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="bill_number" class="form-label fw-semibold">
                                            <i class="mdi mdi-receipt-text-outline me-1"></i>{{ __('Bill Number') }}
                                        </label>
                                        <input type="text" name="bill_number" id="bill_number" class="form-control"
                                            value="{{ $filters['bill_number'] ?? '' }}"
                                            placeholder="{{ __('Search by bill number') }}">
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="sort_by" class="form-label fw-semibold">
                                            <i class="mdi mdi-sort me-1"></i>{{ __('Sort By') }}
                                        </label>
                                        <select name="sort_by" id="sort_by" class="form-select">
                                            <option value="created_at"
                                                {{ ($filters['sort_by'] ?? 'created_at') == 'created_at' ? 'selected' : '' }}>
                                                {{ __('Created Date') }}</option>
                                            <option value="transaction_date"
                                                {{ ($filters['sort_by'] ?? '') == 'transaction_date' ? 'selected' : '' }}>
                                                {{ __('Transaction Date') }}</option>
                                            <option value="approved_at"
                                                {{ ($filters['sort_by'] ?? '') == 'approved_at' ? 'selected' : '' }}>
                                                {{ __('Approval Date') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-lg-2">
                                        <label for="sort_order" class="form-label fw-semibold">
                                            <i class="mdi mdi-order-alphabetical-ascending me-1"></i>{{ __('Sort Order') }}
                                        </label>
                                        <select name="sort_order" id="sort_order" class="form-select">
                                            <option value="desc"
                                                {{ ($filters['sort_order'] ?? 'desc') == 'desc' ? 'selected' : '' }}>
                                                {{ __('Descending') }}</option>
                                            <option value="asc"
                                                {{ ($filters['sort_order'] ?? '') == 'asc' ? 'selected' : '' }}>{{ __('Ascending') }}
                                            </option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="d-flex flex-wrap gap-2">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="mdi mdi-filter-check me-1"></i> {{ __('Apply Filters') }}
                                            </button>
                                            <a href="{{ route('patent.reports.detailed') }}" class="btn btn-secondary">
                                                <i class="mdi mdi-refresh me-1"></i> {{ __('Clear Filters') }}
                                            </a>
                                            <div class="vr"></div>
                                            <a href="{{ route('patent.reports.export-pdf', ['detailed']) }}?{{ http_build_query($filters) }}"
                                                class="btn btn-success" target="_blank">
                                                <i class="mdi mdi-file-pdf-box me-1"></i> {{ __('Export PDF') }}
                                            </a>
                                            <a href="{{ route('patent.reports.export-csv', ['detailed']) }}?{{ http_build_query($filters) }}"
                                                class="btn btn-info">
                                                <i class="mdi mdi-file-excel-box me-1"></i> {{ __('Export CSV') }}
                                            </a>
                                            {{-- <a href="{{ route('patent.reports.export.excel', 'detailed') }}?{{ http_build_query(request()->all()) }}"
                                                class="btn btn-success">
                                                {{ __('Export Excel') }}
                                            </a> --}}

                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
      
<form action="{{ route('patent.reports.export.excel', 'detailed') }}" method="GET">
    @csrf

    <div class="card shadow-sm mb-4">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
    <!-- العنوان على اليسار -->
    <h5 class="mb-0">Select Columns to Export 🧾</h5>

    <!-- الأزرار على اليمين -->
    <div>
        <button type="button" id="selectAll" class="btn btn-light btn-sm me-1">{{ __('Select All') }}</button>
        <button type="button" id="deselectAll" class="btn btn-light btn-sm">{{ __('Deselect All') }}</button>
    </div>
</div>


        <div class="card-body">
            <div class="row g-3">
                @php
                    $allColumns = [
                        'transaction_date' => 'Transaction Date',
                        'approved_at'     => 'Approval Date',
                        'created_at'      => 'Created At',
                        'aipt_ref'        => 'AIPT Reference',
                        'client_ref'      => 'Client Reference',
                        'procedure'       => 'Procedure',
                        'patent_title'    => 'Patent Title',
                        'filing_no'       => 'Filing No.',
                        'applicant_name'  => 'Applicant Name',
                        'client_name'     => 'Client Name',
                        'country'         => 'Country',
                        'official_fees'   => 'Official Fees',
                        'deadline'        => 'Deadline',
                        'attorney_fees'   => 'Attorney Fees',
                        'invoice_no'      => 'Invoice Number',
                        'paid_status'     => 'Paid Status',
                    ];
                @endphp

                @foreach($allColumns as $key => $label)
                    <div class="col-lg-3 col-md-4 col-sm-6 col-12">
                        <div class=" p-2  mb-2 d-flex align-items-center ">
                            <input class="form-check-input me-2" type="checkbox" name="columns[]" value="{{ $key }}" id="col_{{ $key }}" checked>
                            <label class="form-check-label fw-semibold mb-0" for="col_{{ $key }}">
                                {{ $label }}
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card-footer text-end">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> {{ __('Export Excel') }}
            </button>
        </div>
    </div>
</form>

@push('scripts')
<script>
    document.getElementById('selectAll').addEventListener('click', function() {
        document.querySelectorAll('input[name="columns[]"]').forEach(cb => cb.checked = true);
    });

    document.getElementById('deselectAll').addEventListener('click', function() {
        document.querySelectorAll('input[name="columns[]"]').forEach(cb => cb.checked = false);
    });
</script>
@endpush

  </div>

        @if (isset($isAccountingUser) && $isAccountingUser)
            <!-- Accounting Notice -->
            <div class="row mb-3">
                <div class="col-12">
                    <div class="alert alert-info d-flex align-items-center" role="alert">
                        <i class="mdi mdi-information-outline me-2 font-size-20"></i>
                        <div>
                            <strong>Accounting View:</strong> You are viewing only <span
                                class="badge bg-info">{{ __('Approved') }}</span> transactions.
                            Other transaction statuses are not visible to the accounting department.
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Results Summary -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div
                                            class="avatar-sm bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center">
                                            <i class="mdi mdi-file-document-multiple text-primary font-size-24"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="mb-1 text-primary">{{ number_format($transactions->total()) }}</h5>
                                        <p class="text-muted mb-0 fw-medium">{{ __('Total Transactions') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div
                                            class="avatar-sm bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center">
                                            <i class="mdi mdi-currency-usd text-success font-size-24"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="mb-1 text-success">
                                            ${{ number_format($transactions->sum('amount_usd'), 2) }}</h5>
                                        <p class="text-muted mb-0 fw-medium">{{ __('Total Amount (USD)') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div
                                            class="avatar-sm bg-info bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center">
                                            <i class="mdi mdi-chart-line text-info font-size-24"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="mb-1 text-info">
                                            ${{ number_format($transactions->avg('amount_usd'), 2) }}</h5>
                                        <p class="text-muted mb-0 fw-medium">{{ __('Average Amount') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div
                                            class="avatar-sm bg-warning bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center">
                                            <i class="mdi mdi-folder-multiple text-warning font-size-24"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="mb-1 text-warning">
                                            {{ number_format($transactions->unique('patent_id')->count()) }}</h5>
                                        <p class="text-muted mb-0 fw-medium">{{ __('Unique Patents') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                        <h5 class="mb-0">
                            <i class="mdi mdi-table-large me-2"></i>Transactions {{ $transactions->total() }}
                        </h5>
                        <div class="text-muted small">
                            Showing {{ $transactions->firstItem() ?? 0 }} to {{ $transactions->lastItem() ?? 0 }} of
                            {{ $transactions->total() }} entries
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            @php
                                $sortBy = $filters['sort_by'] ?? 'created_at';
                                $sortOrder = $filters['sort_order'] ?? 'desc';
                                $sortableColumns = [
                                    'reference_no' => 'Reference',
                                    'aipt_ref' => 'AIPT Reference',
                                    'patent_title' => 'Patent Title',
                                    'filing_no' => 'Filing No',
                                    'filing_date' => 'Filing Date',
                                    'transaction_type' => 'Type',
                                    'country' => 'Country',
                                    'status' => 'Status',
                                    'bill_status' => 'Bill Status',
                                    'invoice_no' => 'Invoice Number',
                                    'transaction_date' => 'Transaction Date',
                                    'approved_at' => 'Approval Date',
                                    'created_by_name' => 'Created By',
                                ];
                                $sortUrl = function ($column, $order) {
                                    $q = array_merge(request()->query(), ['sort_by' => $column, 'sort_order' => $order]);
                                    return route('patent.reports.detailed') . '?' . http_build_query($q);
                                };
                            @endphp
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        @foreach($sortableColumns as $colKey => $colLabel)
                                            <th class="fw-semibold">
                                                <span class="d-inline-flex align-items-center gap-1">
                                                    {{ $colLabel }}
                                                    <span class="sort-arrows d-inline-flex flex-column" style="font-size: 0.65rem; line-height: 1;">
                                                        <a href="{{ $sortUrl($colKey, 'asc') }}" class="text-decoration-none {{ $sortBy === $colKey && $sortOrder === 'asc' ? 'text-primary fw-bold' : 'text-secondary' }}" title="{{ __('Sort A–Z / ascending') }}">&#9650;</a>
                                                        <a href="{{ $sortUrl($colKey, 'desc') }}" class="text-decoration-none {{ $sortBy === $colKey && $sortOrder === 'desc' ? 'text-primary fw-bold' : 'text-secondary' }}" title="{{ __('Sort Z–A / descending') }}">&#9660;</a>
                                                    </span>
                                                </span>
                                            </th>
                                        @endforeach
                                        <th class="fw-semibold text-center">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($transactions as $transaction)
                                        <tr class="border-bottom">
                                            <td>
                                                <a href="{{ route('patent.transactions.show', [$transaction->patent_id, $transaction->id]) }}"
                                                    class="text-decoration-none fw-medium text-primary">
                                                    <i
                                                        class="mdi mdi-file-document-outline me-1"></i>{{ $transaction->reference_no }}
                                                </a>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge bg-primary-subtle text-primary">{{ $transaction->aipt_ref }}</span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center" style="max-width: 250px;">
                                                    <div class="text-truncate"
                                                        title="{{ $transaction->patent->application_title ?? 'N/A' }}">
                                                        {{ $transaction->patent->application_title ?? 'N/A' }}
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-danger-subtle text-danger">
                                                    {{ $transaction->filing_no ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-danger-subtle text-danger">
                                                    {{ $transaction->filing_date ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info-subtle text-info">
                                                    {{ $transaction->transactionType->name ?? 'N/A' }}
                                                </span>
                                            </td>


                                            <td>
                                                <span class="badge bg-secondary-subtle text-secondary">
                                                    <i class="mdi mdi-earth me-1"></i>{{ $transaction->country ?? 'N/A' }}
                                                </span>
                                            </td>
                                            {{-- <td class="text-end">
                                        <strong class="text-success">${{ number_format($transaction->amount_usd, 2) }}</strong>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-muted">{{ number_format($transaction->amount, 2) }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark">{{ $transaction->currency }}</span>
                                    </td> --}}
                                            <td>
                                                @php
                                                    $statusColors = [
                                                        'pending' => 'warning',
                                                        'approved' => 'info',
                                                        'paid' => 'success',
                                                        'rejected' => 'danger',
                                                        'cancelled' => 'secondary',
                                                    ];
                                                    $statusColor = $statusColors[$transaction->status] ?? 'secondary';
                                                    $billStatusColors = [
                                                        'not_billed' => 'secondary',
                                                        'billed' => 'warning',
                                                        'partial_paid' => 'info',
                                                        'paid' => 'success',
                                                        'not_paid' => 'danger',
                                                    ];
                                                    $billStatusColor =
                                                        $billStatusColors[$transaction->bill_status] ?? 'secondary';
                                                @endphp
                                                <span
                                                    class="badge bg-{{ $statusColor }}-subtle text-{{ $statusColor }}">
                                                    <i
                                                        class="mdi mdi-circle-small me-1"></i>{{ ucfirst($transaction->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge bg-{{ $billStatusColor }}-subtle text-{{ $billStatusColor }}">
                                                    <i
                                                        class="mdi mdi-receipt me-1"></i>{{ ucfirst(str_replace('_', ' ', $transaction->bill_status ?? 'N/A')) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="text-muted">{{ $transaction->invoice_no ?? 'N/A' }}</span>
                                            </td>
                                            {{-- <td>
                                    <span class="text-muted">{{ $transaction->transaction_reference ?? 'N/A' }}</span>
                                </td> --}}
                                            <td>
                                                <small class="text-muted">
                                                    <i class="mdi mdi-calendar-outline me-1"></i>
                                                    {{ $transaction->transaction_date ? $transaction->transaction_date->format('M d, Y') : 'N/A' }}
                                                </small>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <i class="mdi mdi-calendar-check me-1"></i>
                                                    {{ $transaction->approved_at ? $transaction->approved_at->format('M d, Y') : 'N/A' }}
                                                </small>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <i class="mdi mdi-account-outline me-1"></i>
                                                    {{ $transaction->creator->name ?? 'N/A' }}
                                                </small>
                                            </td>
                                            <td>
                                                <div class="d-flex justify-content-center gap-2">
                                                    <a href="{{ route('patent.transactions.show', [$transaction->patent_id, $transaction->id]) }}"
                                                        class="btn btn-sm btn-primary action-btn" title="{{ __('View Details') }}"
                                                        data-bs-toggle="tooltip" data-bs-placement="top">
                                                        <i class="mdi mdi-file-document-outline"></i>
                                                    </a>
                                                    <a href="{{ route('patent.transactions.edit', [$transaction->patent_id, $transaction->id]) }}"
                                                        class="btn btn-sm btn-warning action-btn" title="{{ __('Edit Transaction') }}"
                                                        data-bs-toggle="tooltip" data-bs-placement="top">
                                                        <i class="mdi mdi-pencil-outline"></i>
                                                    </a>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-secondary action-btn" type="button"
                                                            id="actionDropdown{{ $transaction->id }}"
                                                            data-bs-toggle="dropdown" aria-expanded="false"
                                                            title="{{ __('More Actions') }}">
                                                            <i class="mdi mdi-dots-horizontal"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end"
                                                            aria-labelledby="actionDropdown{{ $transaction->id }}">
                                                            <li>
                                                                <a class="dropdown-item"
                                                                    href="{{ route('patent.transactions.show', [$transaction->patent_id, $transaction->id]) }}">
                                                                    <i
                                                                        class="mdi mdi-file-document-outline me-2 text-primary"></i>{{ __('View Details') }}
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a class="dropdown-item"
                                                                    href="{{ route('patent.transactions.edit', [$transaction->patent_id, $transaction->id]) }}">
                                                                    <i
                                                                        class="mdi mdi-pencil-outline me-2 text-warning"></i>Edit
                                                                    Transaction
                                                                </a>
                                                            </li>
                                                            @can('patent.transactions.delete')
                                                            <li>
                                                                <hr class="dropdown-divider">
                                                            </li>
                                                            <li>
                                                                <a class="dropdown-item text-danger"
                                                                    href="{{ route('patent.transactions.destroy', [$transaction->patent_id, $transaction->id]) }}"
                                                                    onclick="event.preventDefault(); if(confirm('Are you sure you want to delete this transaction?')) { document.getElementById('delete-form-{{ $transaction->id }}').submit(); }">
                                                                    <i class="mdi mdi-delete-outline me-2"></i>{{ __('Delete') }}
                                                                </a>
                                                                <form id="delete-form-{{ $transaction->id }}"
                                                                    action="{{ route('patent.transactions.destroy', [$transaction->patent_id, $transaction->id]) }}"
                                                                    method="POST" style="display: none;">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                </form>
                                                            </li>
                                                            @endcan
                                                        </ul>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="15" class="text-center py-5">
                                                <div class="text-muted">
                                                    <i class="mdi mdi-information-outline font-size-48 d-block mb-3"></i>
                                                    <h5>{{ __('No transactions found') }}</h5>
                                                    <p class="mb-0">No transactions match the current filter criteria.
                                                        Try adjusting your filters.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        @if ($transactions->hasPages())
                            <div class="card-footer bg-white border-top py-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="text-muted small">
                                        Showing {{ $transactions->firstItem() ?? 0 }} to
                                        {{ $transactions->lastItem() ?? 0 }} of {{ $transactions->total() }} entries
                                    </div>
                                    <div>
                                        {{ $transactions->appends(request()->query())->links() }}
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .avatar-sm {
            width: 48px;
            height: 48px;
        }

        .table td {
            vertical-align: middle;
            padding: 1rem 0.75rem;
        }

        .table thead th {
            padding: 0.875rem 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }

        .sort-arrows a {
            display: block;
            line-height: 0.9;
        }
        .sort-arrows a:hover {
            color: var(--bs-primary) !important;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
            transition: background-color 0.2s ease;
        }

        .card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card:hover {
            transform: translateY(-2px);
        }

        .btn-group-sm .btn {
            padding: 0.375rem 0.5rem;
            font-size: 0.875rem;
        }

        .action-btn {
            min-width: 38px;
            height: 38px;
            padding: 0.375rem;
            font-weight: 500;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .action-btn:active {
            transform: translateY(0);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
        }

        .action-btn.btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
        }

        .action-btn.btn-primary:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            color: white;
            border: none;
        }

        .action-btn.btn-warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border: none;
            color: white;
        }

        .action-btn.btn-warning:hover {
            background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
            color: white;
            border: none;
        }

        .action-btn.btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            border: none;
            color: white;
        }

        .action-btn.btn-secondary:hover {
            background: linear-gradient(135deg, #495057 0%, #6c757d 100%);
            color: white;
            border: none;
        }

        .dropdown-menu {
            border: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border-radius: 8px;
            padding: 0.5rem;
            margin-top: 0.5rem;
        }

        .dropdown-item {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            transition: all 0.2s ease;
            font-weight: 500;
        }

        .dropdown-item:hover {
            background-color: #f8f9fa;
            transform: translateX(4px);
        }

        .dropdown-item i {
            width: 20px;
        }

        .badge {
            font-size: 0.75em;
            padding: 0.35em 0.65em;
            font-weight: 500;
        }

        .form-label {
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }

        .page-title-box {
            padding: 1.5rem 0;
        }

        #filterCollapse {
            transition: all 0.3s ease;
        }

        .vr {
            display: inline-block;
            align-self: stretch;
            width: 1px;
            min-height: 1em;
            background-color: currentColor;
            opacity: 0.25;
        }

        @media (max-width: 768px) {
            .table-responsive {
                font-size: 0.875rem;
            }

            .avatar-sm {
                width: 40px;
                height: 40px;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        // Wait for both jQuery and DOM to be ready
        $(document).ready(function() {
            // Initialize Select2 for patent select box
            $('#patent_id').select2({
                theme: 'bootstrap-5',
                placeholder: 'Select a Patent',
                allowClear: true,
                width: '100%',
                dropdownAutoWidth: true,
                language: {
                    noResults: function() {
                        return "No patents found";
                    },
                    searching: function() {
                        return "Searching...";
                    }
                }
            });

            // Initialize Select2 for created_by select box
            $('#created_by').select2({
                theme: 'bootstrap-5',
                placeholder: 'Select a User',
                allowClear: true,
                width: '100%',
                dropdownAutoWidth: true,
                language: {
                    noResults: function() {
                        return "No users found";
                    },
                    searching: function() {
                        return "Searching...";
                    }
                }
            });

            // Toggle filter collapse icon
            const filterCollapse = document.getElementById('filterCollapse');
            const filterToggleIcon = document.getElementById('filterToggleIcon');

            if (filterCollapse && filterToggleIcon) {
                filterCollapse.addEventListener('show.bs.collapse', function() {
                    filterToggleIcon.classList.remove('mdi-chevron-down');
                    filterToggleIcon.classList.add('mdi-chevron-up');
                });

                filterCollapse.addEventListener('hide.bs.collapse', function() {
                    filterToggleIcon.classList.remove('mdi-chevron-up');
                    filterToggleIcon.classList.add('mdi-chevron-down');
                });
            }

            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Form validation
            const filterForm = document.getElementById('filterForm');
            if (filterForm) {
                const dateFrom = document.getElementById('date_from');
                const dateTo = document.getElementById('date_to');
                const transactionDateFrom = document.getElementById('transaction_date_from');
                const transactionDateTo = document.getElementById('transaction_date_to');

                filterForm.addEventListener('submit', function(e) {
                    // Validate creation date range
                    if (dateFrom.value && dateTo.value && dateFrom.value > dateTo.value) {
                        e.preventDefault();
                        alert('Created From date cannot be greater than Created To date');
                        dateFrom.focus();
                        return false;
                    }

                    // Validate transaction date range
                    if (transactionDateFrom.value && transactionDateTo.value && transactionDateFrom.value >
                        transactionDateTo.value) {
                        e.preventDefault();
                        alert('Transaction Date From cannot be greater than Transaction Date To');
                        transactionDateFrom.focus();
                        return false;
                    }
                });
            }
        });
    </script>
@endpush
