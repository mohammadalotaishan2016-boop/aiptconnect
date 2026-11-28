@extends('feemanagement::layouts.master')

@section('title', 'Fee Reports')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-chart-bar"></i> Fee Reports
            </h1>
            <p class="text-muted mt-2">Generate detailed reports for official and attorney fees</p>
        </div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('feemanagement.index') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Reports</li>
            </ol>
        </nav>
    </div>

    <!-- Data Explorer Alert -->
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <h5 class="alert-heading"><i class="fas fa-lightbulb"></i> Not sure which filters to use?</h5>
        <p>Use the <strong>Data Explorer</strong> to discover what fee data exists in your database before applying filters.</p>
        <a href="{{ route('feemanagement.reports.data-explorer') }}" class="btn btn-info btn-sm">
            <i class="fas fa-search"></i> Open Data Explorer
        </a>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>

    <!-- Report Cards -->
    <div class="row">
        <!-- Official Fees Report -->
        <div class="col-md-4 mb-4">
            <div class="card border-left-primary shadow h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Official Fees Report
                            </div>
                            <div class="h6 mb-3 text-gray-800">
                                Government and official body fees by country, category, and type
                            </div>
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-check-circle text-success"></i> Filter by country<br>
                                    <i class="fas fa-check-circle text-success"></i> Filter by fee category<br>
                                    <i class="fas fa-check-circle text-success"></i> Filter by fee type<br>
                                    <i class="fas fa-check-circle text-success"></i> Export to Excel/PDF
                                </small>
                            </div>
                            <a href="{{ route('feemanagement.reports.official-fees') }}" class="btn btn-primary btn-block">
                                <i class="fas fa-file-alt"></i> Generate Report
                            </a>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-landmark fa-3x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attorney Fees Report -->
        <div class="col-md-4 mb-4">
            <div class="card border-left-success shadow h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Attorney Fees Report
                            </div>
                            <div class="h6 mb-3 text-gray-800">
                                Legal service fees by service tier, pricing model, and category
                            </div>
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-check-circle text-success"></i> Filter by service tier<br>
                                    <i class="fas fa-check-circle text-success"></i> Filter by pricing model<br>
                                    <i class="fas fa-check-circle text-success"></i> Filter by fee type<br>
                                    <i class="fas fa-check-circle text-success"></i> Export to Excel/PDF
                                </small>
                            </div>
                            <a href="{{ route('feemanagement.reports.attorney-fees') }}" class="btn btn-success btn-block">
                                <i class="fas fa-file-alt"></i> Generate Report
                            </a>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-tie fa-3x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Combined Report -->
        <div class="col-md-4 mb-4">
            <div class="card border-left-info shadow h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Combined Fees Report
                            </div>
                            <div class="h6 mb-3 text-gray-800">
                                Comprehensive report combining both official and attorney fees
                            </div>
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-check-circle text-success"></i> Side-by-side comparison<br>
                                    <i class="fas fa-check-circle text-success"></i> Grouped by country<br>
                                    <i class="fas fa-check-circle text-success"></i> Grouped by category<br>
                                    <i class="fas fa-check-circle text-success"></i> Export to Excel/PDF
                                </small>
                            </div>
                            <a href="{{ route('feemanagement.reports.combined') }}" class="btn btn-info btn-block">
                                <i class="fas fa-file-alt"></i> Generate Report
                            </a>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-pie fa-3x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fee Schedule Preview -->
        <div class="col-md-4 mb-4">
            <div class="card border-left-warning shadow h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Fee Schedule Preview
                            </div>
                            <div class="h6 mb-3 text-gray-800">
                                Quotation table for one country and one category
                            </div>
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-check-circle text-success"></i> Official and attorney fees paired per procedure<br>
                                    <i class="fas fa-check-circle text-success"></i> Current fees only<br>
                                    <i class="fas fa-check-circle text-success"></i> Print / PDF
                                </small>
                            </div>
                            <a href="{{ route('feemanagement.reports.fee-schedule') }}" class="btn btn-warning btn-block">
                                <i class="fas fa-file-alt"></i> Open Schedule
                            </a>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-file-invoice-dollar fa-3x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Filters Section -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-filter"></i> Available Filters
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <h6 class="font-weight-bold">Fee Categories</h6>
                            <ul class="list-unstyled">
                                @forelse($categories as $category)
                                    <li><i class="fas fa-folder text-primary"></i> {{ $category->name }}</li>
                                @empty
                                    <li class="text-muted">No categories available</li>
                                @endforelse
                            </ul>
                        </div>
                        <div class="col-md-3">
                            <h6 class="font-weight-bold">Procedures</h6>
                            <ul class="list-unstyled">
                                @php
                                    $displayedTypes = $feeTypes->take(5);
                                    $remainingCount = $feeTypes->count() - 5;
                                @endphp
                                @foreach($displayedTypes as $type)
                                    <li><i class="fas fa-tag text-success"></i> {{ $type->name }}</li>
                                @endforeach
                                @if($remainingCount > 0)
                                    <li class="text-muted">... and {{ $remainingCount }} more</li>
                                @endif
                            </ul>
                        </div>
                        <div class="col-md-3">
                            <h6 class="font-weight-bold">Countries</h6>
                            <ul class="list-unstyled">
                                @php
                                    $displayedCountries = $countries->take(5);
                                    $remainingCountriesCount = $countries->count() - 5;
                                @endphp
                                @foreach($displayedCountries as $country)
                                    <li><i class="fas fa-globe text-info"></i> {{ $country->name }}</li>
                                @endforeach
                                @if($remainingCountriesCount > 0)
                                    <li class="text-muted">... and {{ $remainingCountriesCount }} more</li>
                                @endif
                            </ul>
                        </div>
                        <div class="col-md-3">
                            <h6 class="font-weight-bold">Export Formats</h6>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-file-excel text-success"></i> Excel (.xlsx)</li>
                                <li><i class="fas fa-file-pdf text-danger"></i> PDF</li>
                                <li><i class="fas fa-file-csv text-primary"></i> CSV</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Features -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle"></i> Report Features
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="font-weight-bold">Filtering Options</h6>
                            <ul>
                                <li>Filter by specific countries or view all countries</li>
                                <li>Filter by fee categories (Trademark, Patent, Copyright, etc.)</li>
                                <li>Filter by specific fee types within categories</li>
                                <li>Filter by status (Active, Superseded, Expired)</li>
                                <li>Filter by currency</li>
                                <li>Filter by effective date ranges</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6 class="font-weight-bold">Report Statistics</h6>
                            <ul>
                                <li>Total number of fees by category and type</li>
                                <li>Fee distribution by country</li>
                                <li>Currency-wise breakdown with totals</li>
                                <li>Average, minimum, and maximum fee amounts</li>
                                <li>Status distribution (Active, Superseded, Expired)</li>
                                <li>Service tier distribution (for attorney fees)</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Add any JavaScript for the reports page if needed
    console.log('Fee Reports page loaded');
</script>
@endpush

