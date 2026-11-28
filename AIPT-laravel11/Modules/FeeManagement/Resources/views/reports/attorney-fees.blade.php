@extends('feemanagement::layouts.master')

@section('title', 'Attorney Fees Report')

@section('styles')
<style>
    /* Force readable black text across the Attorney Fees report */
    #attorneyFeesReport,
    #attorneyFeesReport h1,
    #attorneyFeesReport p,
    #attorneyFeesReport label,
    #attorneyFeesReport .card-body,
    #attorneyFeesReport .text-gray-800,
    #attorneyFeesReport .text-muted,
    #attorneyFeesReport table,
    #attorneyFeesReport table td,
    #attorneyFeesReport .breadcrumb-item,
    #attorneyFeesReport .breadcrumb-item a,
    #attorneyFeesReport .badge {
        color: #000 !important;
    }
</style>
@endsection

@section('content')
<div class="container-fluid" id="attorneyFeesReport">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-user-tie"></i> Attorney Fees Report
            </h1>
            <p class="text-muted mt-2">Legal service fees and charges</p>
        </div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('feemanagement.index') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('feemanagement.reports.index') }}">Reports</a></li>
                <li class="breadcrumb-item active">Attorney Fees</li>
            </ol>
        </nav>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Fees
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($statistics['total_fees']) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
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
                                Service Tiers
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ count($statistics['by_service_tier'] ?? []) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-layer-group fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Pricing Models
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ count($statistics['by_pricing_model'] ?? []) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-success">
                <i class="fas fa-filter"></i> Filters & Export
            </h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('feemanagement.reports.attorney-fees') }}" id="filterForm">
                <div class="row">
                    <!-- Fee Category -->
                    <div class="col-md-3 mb-3">
                        <label for="category_id">Fee Category</label>
                        <select name="category_id" id="category_id" class="form-control">
                            <option value="">All Categories</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Procedure -->
                    <div class="col-md-3 mb-3">
                        <label for="fee_type_id">Procedure</label>
                        <select name="fee_type_id" id="fee_type_id" class="form-control">
                            <option value="">All Types</option>
                            @foreach($feeTypes as $type)
                                <option value="{{ $type->id }}" {{ request('fee_type_id') == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Country -->
                    <div class="col-md-3 mb-3">
                        <label for="country_id">Country</label>
                        <select name="country_id" id="country_id" class="form-control">
                            <option value="">All Countries</option>
                            @foreach($countries as $country)
                                <option value="{{ $country->id }}" {{ request('country_id') == $country->id ? 'selected' : '' }}>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Service Tier -->
                    <div class="col-md-3 mb-3">
                        <label for="service_tier">Service Tier</label>
                        <select name="service_tier" id="service_tier" class="form-control">
                            <option value="">All Tiers</option>
                            <option value="Standard" {{ request('service_tier') == 'Standard' ? 'selected' : '' }}>Standard</option>
                            <option value="Premium" {{ request('service_tier') == 'Premium' ? 'selected' : '' }}>Premium</option>
                            <option value="Enterprise" {{ request('service_tier') == 'Enterprise' ? 'selected' : '' }}>Enterprise</option>
                        </select>
                    </div>

                    <!-- Pricing Model -->
                    <div class="col-md-3 mb-3">
                        <label for="pricing_model">Pricing Model</label>
                        <select name="pricing_model" id="pricing_model" class="form-control">
                            <option value="">All Models</option>
                            <option value="fixed" {{ request('pricing_model') == 'fixed' ? 'selected' : '' }}>Fixed</option>
                            <option value="hourly" {{ request('pricing_model') == 'hourly' ? 'selected' : '' }}>Hourly</option>
                            <option value="contingency" {{ request('pricing_model') == 'contingency' ? 'selected' : '' }}>Contingency</option>
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="col-md-3 mb-3">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="">All Statuses</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="expired" {{ request('status') == 'expired' ? 'selected' : '' }}>Expired</option>
                        </select>
                    </div>

                    <!-- Currency -->
                    <div class="col-md-3 mb-3">
                        <label for="currency">Currency</label>
                        <select name="currency" id="currency" class="form-control">
                            <option value="">All Currencies</option>
                            <option value="SAR" {{ request('currency') == 'SAR' ? 'selected' : '' }}>SAR</option>
                            <option value="USD" {{ request('currency') == 'USD' ? 'selected' : '' }}>USD</option>
                            <option value="EUR" {{ request('currency') == 'EUR' ? 'selected' : '' }}>EUR</option>
                        </select>
                    </div>

                    <!-- Per Page -->
                    <div class="col-md-3 mb-3">
                        <label for="per_page">Results Per Page</label>
                        <select name="per_page" id="per_page" class="form-control">
                            <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page', 50) == 50 ? 'selected' : '' }}>50</option>
                            <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="{{ route('feemanagement.reports.attorney-fees') }}" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                            @can('feemanagement-reports-export')

                        <div class="btn-group float-right">
                            <button type="button" class="btn btn-success" onclick="exportReport('excel')">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </button>
                            <button type="button" class="btn btn-danger" onclick="exportReport('pdf')">
                                <i class="fas fa-file-pdf"></i> Export PDF
                            </button>
                        </div>
                        @endcan
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Results Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-success">
                <i class="fas fa-table"></i> Attorney Fees ({{ $fees->total() }} results)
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
                            <th>Service Tier</th>
                            <th>Pricing Model</th>
                            <th>Amount</th>
                            <th>Currency</th>
                            <th>USD Equivalent</th>
                            <th>Status</th>
                            <th>Action</th>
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
                                <td><i class="bi bi-geo-alt"></i> {{ $fee->country->name ?? 'Global' }}</td>
                                <td>
                                    <span class="badge badge-primary">
                                        {{ $fee->service_tier }}
                                    </span>
                                </td>
                                <td>
                                    @if($fee->pricing_model === 'fixed')
                                        <span class="badge badge-success">Fixed</span>
                                    @elseif($fee->pricing_model === 'hourly')
                                        <span class="badge badge-warning">Hourly</span>
                                    @else
                                        <span class="badge badge-secondary">{{ ucfirst($fee->pricing_model) }}</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ number_format($fee->base_amount, 2) }}</td>
                                <td>{{ $fee->currency }}</td>
                                <td class="text-right">
                                    ${{ number_format($fee->base_amount * $fee->exchange_rate, 2) }}
                                </td>
                                <td>
                                    @if($fee->status === 'active')
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-secondary">{{ ucfirst($fee->status) }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @can('feemanagement-attorney-view')
                                        <a href="{{ route('feemanagement.attorney-fees.show', $fee->id) }}"
                                           class="btn btn-sm btn-primary" title="View details" target="_blank">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted">
                                    No attorney fees found matching your criteria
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

@push('scripts')
<script>
function exportReport(format) {
    const form = document.getElementById('filterForm');
    const formData = new FormData(form);
    const params = new URLSearchParams(formData);
    params.set('format', format);
    
    const exportUrl = "{{ route('feemanagement.reports.attorney-fees.export') }}" + '?' + params.toString();
    window.open(exportUrl, '_blank');
}
</script>
@endpush

