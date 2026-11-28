@extends('feemanagement::layouts.master')

@section('title', 'Official Fees Report')

@section('styles')
<style>
    /* Force readable black text across the Official Fees report */
    #officialFeesReport,
    #officialFeesReport h1,
    #officialFeesReport p,
    #officialFeesReport label,
    #officialFeesReport .card-body,
    #officialFeesReport .text-gray-800,
    #officialFeesReport .text-muted,
    #officialFeesReport table,
    #officialFeesReport table td,
    #officialFeesReport .breadcrumb-item,
    #officialFeesReport .breadcrumb-item a,
    #officialFeesReport .badge {
        color: #000 !important;
    }
</style>
@endsection

@section('content')
<div class="container-fluid" id="officialFeesReport">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-landmark"></i> Official Fees Report
            </h1>
            <p class="text-muted mt-2">Government and official body fees</p>
        </div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('feemanagement.index') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('feemanagement.reports.index') }}">Reports</a></li>
                <li class="breadcrumb-item active">Official Fees</li>
            </ol>
        </nav>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Fees
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($statistics['total_fees']) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-file-invoice-dollar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Countries
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($statistics['total_countries']) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-globe fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Procedures
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($statistics['total_fee_types']) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tags fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Currencies
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ count($statistics['by_currency']) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-filter"></i> Filters & Export
            </h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('feemanagement.reports.official-fees') }}" id="filterForm">
                <div class="row">
                    <!-- Fee Category -->
                    <div class="col-md-3 mb-3">
                        <label for="category_id">Fee Category</label>
                        <select name="category_id[]" id="category_id" class="form-control select2-multiple" multiple data-placeholder="All Categories">
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ in_array($category->id, (array) request('category_id')) ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Procedure -->
                    <div class="col-md-3 mb-3">
                        <label for="fee_type_id">Procedure</label>
                        <select name="fee_type_id[]" id="fee_type_id" class="form-control select2-multiple" multiple data-placeholder="All Types">
                            @foreach($feeTypes as $type)
                                <option value="{{ $type->id }}" {{ in_array($type->id, (array) request('fee_type_id')) ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Country -->
                    <div class="col-md-3 mb-3">
                        <label for="country_id">Country</label>
                        <select name="country_id[]" id="country_id" class="form-control select2-multiple" multiple data-placeholder="All Countries">
                            @foreach($countries as $country)
                                <option value="{{ $country->id }}" {{ in_array($country->id, (array) request('country_id')) ? 'selected' : '' }}>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="col-md-3 mb-3">
                        <label for="status">Status</label>
                        <select name="status[]" id="status" class="form-control select2-multiple" multiple data-placeholder="All Statuses">
                            <option value="active" {{ in_array('active', (array) request('status')) ? 'selected' : '' }}>Active</option>
                            <option value="superseded" {{ in_array('superseded', (array) request('status')) ? 'selected' : '' }}>Superseded</option>
                            <option value="expired" {{ in_array('expired', (array) request('status')) ? 'selected' : '' }}>Expired</option>
                        </select>
                    </div>

                    <!-- Currency -->
                    <div class="col-md-3 mb-3">
                        <label for="currency">Currency</label>
                        <select name="currency[]" id="currency" class="form-control select2-multiple" multiple data-placeholder="All Currencies">
                            <option value="USD" {{ in_array('USD', (array) request('currency')) ? 'selected' : '' }}>USD</option>
                            <option value="SAR" {{ in_array('SAR', (array) request('currency')) ? 'selected' : '' }}>SAR</option>
                            <option value="EUR" {{ in_array('EUR', (array) request('currency')) ? 'selected' : '' }}>EUR</option>
                            <option value="GBP" {{ in_array('GBP', (array) request('currency')) ? 'selected' : '' }}>GBP</option>
                        </select>
                    </div>

                    <!-- Date From -->
                    <div class="col-md-3 mb-3">
                        <label for="date_from">Effective From</label>
                        <input type="date" name="date_from" id="date_from" class="form-control" value="{{ request('date_from') }}">
                    </div>

                    <!-- Date To -->
                    <div class="col-md-3 mb-3">
                        <label for="date_to">Effective To</label>
                        <input type="date" name="date_to" id="date_to" class="form-control" value="{{ request('date_to') }}">
                    </div>

                    <!-- Per Page -->
                    <div class="col-md-3 mb-3">
                        <label for="per_page">Results Per Page</label>
                        <select name="per_page" id="per_page" class="form-control">
                            <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page', 50) == 50 ? 'selected' : '' }}>50</option>
                            <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                            <option value="200" {{ request('per_page') == 200 ? 'selected' : '' }}>200</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="{{ route('feemanagement.reports.official-fees') }}" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                        <div class="btn-group float-right">
                            <button type="button" class="btn btn-success" onclick="exportReport('excel')">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </button>
                            <button type="button" class="btn btn-danger" onclick="exportReport('pdf')">
                                <i class="fas fa-file-pdf"></i> Export PDF
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-table"></i> Official Fees ({{ $fees->total() }} results)
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="feesTable">
                    <thead class="thead-light">
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Procedure</th>
                            <th>Country</th>
                            <th>Official Body</th>
                            <th>Amount</th>
                            <th>Currency</th>
                            <th>USD Equivalent</th>
                            <th>Effective From</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fees as $fee)
                            <tr>
                                <td>{{ $fee->id }}</td>
                                <td>
                                    <span class="badge badge-info">
                                        {{ $fee->feeType->category->name ?? 'N/A' }}
                                    </span>
                                </td>
                                <td>{{ $fee->feeType->name ?? 'N/A' }}</td>
                                <td>{{ $fee->country->name ?? 'Global' }}</td>
                                <td>{{ $fee->official_body }}</td>
                                <td class="text-right">{{ number_format($fee->base_amount, 2) }}</td>
                                <td>{{ $fee->currency }}</td>
                                <td class="text-right">
                                    ${{ number_format($fee->base_amount * $fee->exchange_rate, 2) }}
                                </td>
                                <td>{{ $fee->effective_from ? $fee->effective_from->format('Y-m-d') : 'N/A' }}</td>
                                <td>
                                    @if($fee->status === 'active')
                                        <span class="badge badge-success">Active</span>
                                    @elseif($fee->status === 'superseded')
                                        <span class="badge badge-warning">Superseded</span>
                                    @else
                                        <span class="badge badge-secondary">{{ ucfirst($fee->status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted">
                                    No official fees found matching your criteria
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-3">
                {{ $fees->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Initialize multi-select filters
    $('.select2-multiple').select2({
        theme: 'bootstrap-5',
        width: '100%',
        allowClear: true,
        placeholder: function () {
            return $(this).data('placeholder') || 'Select...';
        }
    });
});

function exportReport(format) {
    const form = document.getElementById('filterForm');

    // Create URLSearchParams from current form data (includes all selected
    // options for the multi-select filters as repeated params)
    const formData = new FormData(form);
    const params = new URLSearchParams(formData);
    params.set('format', format);

    // Build export URL
    const exportUrl = "{{ route('feemanagement.reports.official-fees.export') }}" + '?' + params.toString();

    // Open in new window/download
    window.open(exportUrl, '_blank');
}
</script>
@endsection

