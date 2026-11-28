@extends('feemanagement::layouts.master')

@section('title', 'Fee Data Explorer')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-search"></i> Fee Data Explorer
            </h1>
            <p class="text-muted mt-2">Discover what fee data is available in your database</p>
        </div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('feemanagement.index') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('feemanagement.reports.index') }}">Reports</a></li>
                <li class="breadcrumb-item active">Data Explorer</li>
            </ol>
        </nav>
    </div>

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card border-left-primary shadow h-100">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">Official Fees</h6>
                </div>
                <div class="card-body">
                    <h3 class="text-primary">{{ number_format($dataAvailability['official']['total']) }}</h3>
                    <p class="text-muted">Total official fees in database</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-left-success shadow h-100">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-success">Attorney Fees</h6>
                </div>
                <div class="card-body">
                    <h3 class="text-success">{{ number_format($dataAvailability['attorney']['total']) }}</h3>
                    <p class="text-muted">Total attorney fees in database</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Official Fees by Country -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-landmark"></i> Official Fees by Country
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Country</th>
                            <th>Country ID</th>
                            <th>Total Fees</th>
                            <th>Categories</th>
                            <th>Procedures</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dataAvailability['official']['by_country'] as $country)
                            <tr>
                                <td><strong>{{ $country['country_name'] }}</strong></td>
                                <td><span class="badge badge-info">{{ $country['country_id'] }}</span></td>
                                <td>{{ $country['count'] }}</td>
                                <td>{{ count($country['categories']) }}</td>
                                <td>{{ count($country['fee_types']) }}</td>
                                <td>
                                    <a href="{{ route('feemanagement.reports.official-fees', ['country_id' => $country['country_id']]) }}" 
                                       class="btn btn-sm btn-primary">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Official Fees by Category -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-folder"></i> Official Fees by Category
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Category ID</th>
                            <th>Total Fees</th>
                            <th>Countries Covered</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dataAvailability['official']['by_category'] as $category)
                            <tr>
                                <td><strong>{{ $category['category_name'] }}</strong></td>
                                <td><span class="badge badge-success">{{ $category['category_id'] }}</span></td>
                                <td>{{ $category['count'] }}</td>
                                <td>{{ count($category['countries']) }}</td>
                                <td>
                                    <a href="{{ route('feemanagement.reports.official-fees', ['category_id' => $category['category_id']]) }}" 
                                       class="btn btn-sm btn-primary">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Procedure Details -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-tags"></i> Official Procedures
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>Procedure</th>
                            <th>Procedure ID</th>
                            <th>Category</th>
                            <th>Total Fees</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dataAvailability['official']['by_fee_type'] as $feeType)
                            <tr>
                                <td>{{ $feeType['fee_type_name'] }}</td>
                                <td><span class="badge badge-info">{{ $feeType['fee_type_id'] }}</span></td>
                                <td>{{ $feeType['category'] }}</td>
                                <td>{{ $feeType['count'] }}</td>
                                <td>
                                    <a href="{{ route('feemanagement.reports.official-fees', ['fee_type_id' => $feeType['fee_type_id']]) }}" 
                                       class="btn btn-sm btn-primary btn-xs">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Combination Matrix -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-info">
                <i class="fas fa-th"></i> Category × Country Combination Matrix
            </h6>
        </div>
        <div class="card-body">
            <p class="text-muted">This shows which combinations of categories and countries have data:</p>
            @foreach($dataAvailability['combinations'] as $categoryName => $data)
                <div class="mb-4">
                    <h6 class="border-bottom pb-2">
                        {{ $categoryName }} 
                        <small class="text-muted">(ID: {{ $data['category_id'] }})</small>
                    </h6>
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Official Fees:</strong>
                            @if($data['official_countries']->count() > 0)
                                <ul class="list-unstyled ml-3">
                                    @foreach($data['official_countries'] as $countryId => $countryName)
                                        <li>
                                            <i class="fas fa-check-circle text-success"></i> 
                                            {{ $countryName }} 
                                            <a href="{{ route('feemanagement.reports.official-fees', ['category_id' => $data['category_id'], 'country_id' => $countryId]) }}" 
                                               class="btn btn-xs btn-sm btn-outline-primary ml-2">
                                                View
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-muted ml-3">No official fees</p>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <strong>Attorney Fees:</strong>
                            @if($data['attorney_countries']->count() > 0)
                                <ul class="list-unstyled ml-3">
                                    @foreach($data['attorney_countries'] as $countryId => $countryName)
                                        <li>
                                            <i class="fas fa-check-circle text-success"></i> 
                                            {{ $countryName }}
                                            <a href="{{ route('feemanagement.reports.attorney-fees', ['category_id' => $data['category_id'], 'country_id' => $countryId]) }}" 
                                               class="btn btn-xs btn-sm btn-outline-success ml-2">
                                                View
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-muted ml-3">No attorney fees</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Currency Breakdown -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-warning">
                <i class="fas fa-money-bill-wave"></i> Currency Breakdown
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Currency</th>
                            <th>Official Fees Count</th>
                            <th>Total Amount</th>
                            <th>Average</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dataAvailability['official']['by_currency'] as $currency => $stats)
                            <tr>
                                <td><strong>{{ $currency }}</strong></td>
                                <td>{{ $stats['count'] }}</td>
                                <td>{{ $currency }} {{ number_format($stats['total_amount'], 2) }}</td>
                                <td>{{ $currency }} {{ number_format($stats['avg_amount'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

