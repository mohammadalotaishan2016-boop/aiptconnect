@extends('feemanagement::layouts.master')

@section('title', 'Combined Fees Report')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-chart-pie"></i> Combined Fees Report
            </h1>
            <p class="text-muted mt-2">Comprehensive view of official and attorney fees</p>
        </div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('feemanagement.index') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('feemanagement.reports.index') }}">Reports</a></li>
                <li class="breadcrumb-item active">Combined Report</li>
            </ol>
        </nav>
    </div>

    <!-- Statistics Comparison -->
    <div class="row mb-4">
        <div class="col-lg-6">
            <div class="card border-left-primary shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Official Fees Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <p><strong>Total Fees:</strong> {{ number_format($statistics['official']['total_fees']) }}</p>
                            <p><strong>Countries:</strong> {{ number_format($statistics['official']['total_countries']) }}</p>
                        </div>
                        <div class="col-6">
                            <p><strong>Procedures:</strong> {{ number_format($statistics['official']['total_fee_types']) }}</p>
                            <p><strong>Currencies:</strong> {{ count($statistics['official']['by_currency']) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-left-success shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-success">Attorney Fees Statistics</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <p><strong>Total Fees:</strong> {{ number_format($statistics['attorney']['total_fees']) }}</p>
                            <p><strong>Countries:</strong> {{ number_format($statistics['attorney']['total_countries']) }}</p>
                        </div>
                        <div class="col-6">
                            <p><strong>Procedures:</strong> {{ number_format($statistics['attorney']['total_fee_types']) }}</p>
                            <p><strong>Service Tiers:</strong> {{ count($statistics['attorney']['by_service_tier'] ?? []) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Availability Info (when filters return no results) -->
    @if($officialFees->isEmpty() && $attorneyFees->isEmpty())
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <h5 class="alert-heading"><i class="fas fa-exclamation-triangle"></i> No Data Found!</h5>
            <p><strong>Your current filters returned no results.</strong> This could mean:</p>
            <ul>
                <li>No fees exist for this specific combination of filters</li>
                <li>The selected country doesn't have fees for the selected category/type</li>
                <li>Try removing one or more filters to see available data</li>
            </ul>
            <hr>
            <p class="mb-0">
                <strong>Tip:</strong> Start by selecting only <strong>one filter</strong> (like Country or Category), 
                then gradually add more filters based on the results.
            </p>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <!-- Filters Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-info">
                <i class="fas fa-filter"></i> Filters & Export
            </h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('feemanagement.reports.combined') }}" id="filterForm">
                <div class="row">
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

                    <div class="col-md-3 mb-3">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="">All Statuses</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="superseded" {{ request('status') == 'superseded' ? 'selected' : '' }}>Superseded</option>
                            <option value="expired" {{ request('status') == 'expired' ? 'selected' : '' }}>Expired</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <button type="submit" class="btn btn-info">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="{{ route('feemanagement.reports.combined') }}" class="btn btn-secondary">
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

    <!-- Fees by Country -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-globe"></i> Fees by Country
            </h6>
        </div>
        <div class="card-body">
            @if(count($byCountry) === 0)
                <div class="alert alert-info">
                    <h5><i class="fas fa-info-circle"></i> No Data Found</h5>
                    <p class="mb-0">
                        No fees match your current filter criteria. Please try:
                    </p>
                    <ul class="mt-2">
                        <li>Removing some filters to broaden your search</li>
                        <li>Selecting different filter combinations</li>
                        <li>Checking if data exists for the selected country/category/type</li>
                    </ul>
                    <p class="mt-3 mb-0">
                        <strong>Current Filters Applied:</strong><br>
                        @if(request('category_id'))
                            Category: <span class="badge badge-info">{{ $categories->find(request('category_id'))->name ?? 'Unknown' }}</span><br>
                        @endif
                        @if(request('fee_type_id'))
                            Procedure: <span class="badge badge-info">{{ $feeTypes->find(request('fee_type_id'))->name ?? 'Unknown' }}</span><br>
                        @endif
                        @if(request('country_id'))
                            Country: <span class="badge badge-info">{{ $countries->firstWhere('id', request('country_id'))->name ?? 'Unknown' }}</span><br>
                        @endif
                        @if(request('status'))
                            Status: <span class="badge badge-info">{{ ucfirst(request('status')) }}</span>
                        @endif
                    </p>
                </div>
            @else
            @foreach($byCountry as $countryName => $fees)
                <div class="mb-4">
                    <h5 class="border-bottom pb-2">
                        <i class="fas fa-map-marker-alt text-primary"></i> {{ $countryName }}
                        <small class="text-muted">
                            ({{ count($fees['official']) }} official, {{ count($fees['attorney']) }} attorney)
                        </small>
                    </h5>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary">Official Fees</h6>
                            @if(count($fees['official']) > 0)
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Procedure</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($fees['official'] as $fee)
                                            <tr>
                                                <td>{{ $fee->feeType->name ?? 'N/A' }}</td>
                                                <td>{{ $fee->currency }} {{ number_format($fee->base_amount, 2) }}</td>
                                                <td><span class="badge badge-{{ $fee->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($fee->status) }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <p class="text-muted">No official fees</p>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <h6 class="text-success">Attorney Fees</h6>
                            @if(count($fees['attorney']) > 0)
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Procedure</th>
                                            <th>Amount</th>
                                            <th>Tier</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($fees['attorney'] as $fee)
                                            <tr>
                                                <td>{{ $fee->feeType->name ?? 'N/A' }}</td>
                                                <td>{{ $fee->currency }} {{ number_format($fee->base_amount, 2) }}</td>
                                                <td><span class="badge badge-primary">{{ $fee->service_tier }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <p class="text-muted">No attorney fees</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
            @endif
        </div>
    </div>

    <!-- Fees by Category -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-success">
                <i class="fas fa-folder"></i> Fees by Category
            </h6>
        </div>
        <div class="card-body">
            @foreach($byCategory as $categoryName => $fees)
                <div class="mb-4">
                    <h5 class="border-bottom pb-2">
                        <i class="fas fa-tag text-success"></i> {{ $categoryName }}
                        <small class="text-muted">
                            ({{ count($fees['official']) }} official, {{ count($fees['attorney']) }} attorney)
                        </small>
                    </h5>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary">Official Fees Summary</h6>
                            @if(count($fees['official']) > 0)
                                <p>Total fees: <strong>{{ count($fees['official']) }}</strong></p>
                                <p>Total countries: <strong>{{ collect($fees['official'])->pluck('country_id')->unique()->count() }}</strong></p>
                            @else
                                <p class="text-muted">No official fees</p>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <h6 class="text-success">Attorney Fees Summary</h6>
                            @if(count($fees['attorney']) > 0)
                                <p>Total fees: <strong>{{ count($fees['attorney']) }}</strong></p>
                                <p>Service tiers: <strong>{{ collect($fees['attorney'])->pluck('service_tier')->unique()->count() }}</strong></p>
                            @else
                                <p class="text-muted">No attorney fees</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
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
    
    const exportUrl = "{{ route('feemanagement.reports.combined.export') }}" + '?' + params.toString();
    window.open(exportUrl, '_blank');
}
</script>
@endpush

