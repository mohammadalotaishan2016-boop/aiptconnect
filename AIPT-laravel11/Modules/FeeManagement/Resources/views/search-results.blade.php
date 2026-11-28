@extends('feemanagement::layouts.master')

@section('title', 'Search Results')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-search"></i> Search Results</h2>
            <p class="text-muted mb-0">Results for: <strong>"{{ $query }}"</strong></p>
        </div>
        <div>
            <a href="{{ route('feemanagement.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<!-- Search Form -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('feemanagement.search') }}" class="row g-3">
            <div class="col-md-8">
                <input type="text" name="query" class="form-control" placeholder="Search fees..." value="{{ $query }}" required>
            </div>
            <div class="col-md-2">
                <select name="type" class="form-select">
                    <option value="all" {{ $type == 'all' ? 'selected' : '' }}>All Types</option>
                    <option value="official" {{ $type == 'official' ? 'selected' : '' }}>Official Only</option>
                    <option value="attorney" {{ $type == 'attorney' ? 'selected' : '' }}>Attorney Only</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Search
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Official Fees Results -->
@if($results['official_fees']->count() > 0)
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-bank"></i> Official Fees 
            <span class="badge bg-info">{{ $results['official_fees']->count() }}</span>
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Procedure</th>
                        <th>Country</th>
                        <th>Official Body</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($results['official_fees'] as $fee)
                    <tr>
                        <td>
                            <strong>{{ $fee->feeType->name }}</strong>
                            <br><small class="text-muted">{{ $fee->feeType->category->name }}</small>
                        </td>
                        <td><i class="bi bi-geo-alt"></i> {{ $fee->country->name }}</td>
                        <td>{{ $fee->official_body ?? '-' }}</td>
                        <td>
                            <strong>{{ number_format($fee->base_amount, 2) }} {{ $fee->currency }}</strong>
                        </td>
                        <td>
                            @if($fee->is_current)
                                <span class="badge bg-success">Current</span>
                            @else
                                <span class="badge bg-secondary">{{ ucfirst($fee->status) }}</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('feemanagement.official-fees.show', $fee->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<!-- Attorney Fees Results -->
@if($results['attorney_fees']->count() > 0)
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-briefcase"></i> Attorney Fees 
            <span class="badge bg-success">{{ $results['attorney_fees']->count() }}</span>
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Procedure</th>
                        <th>Service Tier</th>
                        <th>Pricing Model</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($results['attorney_fees'] as $fee)
                    <tr>
                        <td>
                            <strong>{{ $fee->feeType->name }}</strong>
                            <br><small class="text-muted">{{ $fee->feeType->category->name }}</small>
                        </td>
                        <td>
                            @if($fee->service_tier)
                                <span class="badge bg-info">{{ $fee->service_tier }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-secondary">{{ ucfirst($fee->pricing_model) }}</span>
                        </td>
                        <td>
                            <strong>{{ number_format($fee->base_amount, 2) }} {{ $fee->currency }}</strong>
                        </td>
                        <td>
                            @if($fee->is_current)
                                <span class="badge bg-success">Current</span>
                            @else
                                <span class="badge bg-secondary">{{ ucfirst($fee->status) }}</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('feemanagement.attorney-fees.show', $fee->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<!-- No Results -->
@if($results['official_fees']->count() == 0 && $results['attorney_fees']->count() == 0)
<div class="card">
    <div class="card-body">
        <div class="text-center py-5">
            <i class="bi bi-search" style="font-size: 4rem; opacity: 0.3;"></i>
            <h4 class="mt-3">No Results Found</h4>
            <p class="text-muted">No fees matching "{{ $query }}" were found.</p>
            <p class="text-muted">Try adjusting your search terms or filters.</p>
        </div>
    </div>
</div>
@endif
@endsection

