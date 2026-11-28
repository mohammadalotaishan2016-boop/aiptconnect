@extends('feemanagement::layouts.master')

@section('title', 'Pending Approvals')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-clock-history"></i> Pending Approvals</h2>
            <p class="text-muted mb-0">Review and approve fees awaiting approval</p>
        </div>
    </div>
</div>

<!-- Official Fees Pending Approval -->
@if($officialFees->count() > 0)
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-bank"></i> Official Fees Pending Approval 
            <span class="badge bg-warning">{{ $officialFees->count() }}</span>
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
                        <th>Effective From</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($officialFees as $fee)
                    <tr>
                        <td>
                            <strong>{{ $fee->feeType->name }}</strong>
                            <br><small class="text-muted">{{ $fee->feeType->category->name }}</small>
                        </td>
                        <td><i class="bi bi-geo-alt"></i> {{ $fee->country->name }}</td>
                        <td>{{ $fee->official_body ?? '-' }}</td>
                        <td>
                            <strong>{{ number_format($fee->base_amount, 2) }} {{ $fee->currency }}</strong>
                            @if($fee->currency != 'SAR')
                                <br><small class="text-muted">{{ number_format($fee->amount_in_sar, 2) }} SAR</small>
                            @endif
                        </td>
                        <td>{{ $fee->effective_from->format('Y-m-d') }}</td>
                        <td>
                            {{ $fee->creator->name ?? 'System' }}
                            <br><small class="text-muted">{{ $fee->created_at->diffForHumans() }}</small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('feemanagement.official-fees.show', $fee->id) }}" class="btn btn-outline-primary" title="View Details">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <form action="{{ route('feemanagement.official-fees.approve', $fee->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success" title="Approve" onclick="return confirm('Approve this fee?')">
                                        <i class="bi bi-check-circle"></i>
                                    </button>
                                </form>
                                <a href="{{ route('feemanagement.official-fees.edit', $fee->id) }}" class="btn btn-outline-warning" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<!-- Attorney Fees Pending Approval -->
@if($attorneyFees->count() > 0)
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="bi bi-briefcase"></i> Attorney Fees Pending Approval 
            <span class="badge bg-warning">{{ $attorneyFees->count() }}</span>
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
                        <th>Effective From</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($attorneyFees as $fee)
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
                            @if($fee->currency != 'SAR')
                                <br><small class="text-muted">{{ number_format($fee->amount_in_sar, 2) }} SAR</small>
                            @endif
                        </td>
                        <td>{{ $fee->effective_from->format('Y-m-d') }}</td>
                        <td>
                            {{ $fee->creator->name ?? 'System' }}
                            <br><small class="text-muted">{{ $fee->created_at->diffForHumans() }}</small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('feemanagement.attorney-fees.show', $fee->id) }}" class="btn btn-outline-primary" title="View Details">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <form action="{{ route('feemanagement.attorney-fees.approve', $fee->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success" title="Approve" onclick="return confirm('Approve this fee?')">
                                        <i class="bi bi-check-circle"></i>
                                    </button>
                                </form>
                                <a href="{{ route('feemanagement.attorney-fees.edit', $fee->id) }}" class="btn btn-outline-warning" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<!-- No Pending Approvals -->
@if($officialFees->count() == 0 && $attorneyFees->count() == 0)
<div class="card">
    <div class="card-body">
        <div class="text-center py-5">
            <i class="bi bi-check-circle text-success" style="font-size: 4rem;"></i>
            <h4 class="mt-3">All Clear!</h4>
            <p class="text-muted">There are no fees pending approval at this time.</p>
            <a href="{{ route('feemanagement.index') }}" class="btn btn-primary mt-3">
                <i class="bi bi-house"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>
@endif
@endsection

