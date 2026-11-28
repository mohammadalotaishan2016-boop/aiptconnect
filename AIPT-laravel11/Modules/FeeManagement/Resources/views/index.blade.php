@extends('feemanagement::layouts.master')

@section('title', 'Fee Management Dashboard')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-speedometer2"></i> Fee Management Dashboard</h2>
            <p class="text-muted mb-0">Overview of all fees, schedules, and activities</p>
        </div>
        <div>
            <button class="btn btn-outline-primary" onclick="location.reload()">
                <i class="bi bi-arrow-clockwise"></i> Refresh
            </button>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-1 opacity-75">Official Fees</h6>
                    <h2 class="mb-0">{{ $stats['current_official_fees'] }}</h2>
                    <small class="opacity-75">of {{ $stats['total_official_fees'] }} total</small>
                </div>
                <i class="bi bi-bank" style="font-size: 3rem; opacity: 0.3;"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card success">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-1 opacity-75">Attorney Fees</h6>
                    <h2 class="mb-0">{{ $stats['current_attorney_fees'] }}</h2>
                    <small class="opacity-75">of {{ $stats['total_attorney_fees'] }} total</small>
                </div>
                <i class="bi bi-briefcase" style="font-size: 3rem; opacity: 0.3;"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card info">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-1 opacity-75">Fee Schedules</h6>
                    <h2 class="mb-0">{{ $stats['active_schedules'] }}</h2>
                    <small class="opacity-75">of {{ $stats['total_schedules'] }} total</small>
                </div>
                <i class="bi bi-calendar-check" style="font-size: 3rem; opacity: 0.3;"></i>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card warning">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-1 opacity-75">Pending Approvals</h6>
                    <h2 class="mb-0">{{ $stats['pending_approvals'] }}</h2>
                    <small class="opacity-75">require attention</small>
                </div>
                <i class="bi bi-clock-history" style="font-size: 3rem; opacity: 0.3;"></i>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="row">
    <div class="col-md-8">
        <!-- Fee Categories Overview -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-folder"></i> Fee Categories</h5>
                    <a href="{{ route('feemanagement.categories.index') }}" class="btn btn-sm btn-outline-primary">
                        View All <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($categories->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Code</th>
                                    <th>Type</th>
                                    <th>Procedures</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($categories as $category)
                                <tr>
                                    <td>
                                        <strong>{{ $category->name }}</strong>
                                    </td>
                                    <td><span class="badge bg-secondary">{{ $category->code }}</span></td>
                                    <td>
                                        @if($category->type == 'official')
                                            <span class="badge bg-info">Official</span>
                                        @elseif($category->type == 'attorney')
                                            <span class="badge bg-success">Attorney</span>
                                        @else
                                            <span class="badge bg-primary">Both</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $category->active_fee_types_count }} / {{ $category->fee_types_count }}
                                    </td>
                                    <td>
                                        @if($category->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-muted my-4">
                        <i class="bi bi-inbox" style="font-size: 3rem;"></i><br>
                        No fee categories found. <a href="{{ route('feemanagement.categories.create') }}">Create one now</a>
                    </p>
                @endif
            </div>
        </div>

        <!-- Expiring Fees -->
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Fees Expiring Soon (Next 30 Days)</h5>
            </div>
            <div class="card-body">
                @if($expiringOfficialFees->count() > 0 || $expiringAttorneyFees->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Fee</th>
                                    <th>Country</th>
                                    <th>Amount</th>
                                    <th>Expires On</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($expiringOfficialFees as $fee)
                                <tr>
                                    <td><span class="badge bg-info">Official</span></td>
                                    <td>{{ $fee->feeType->name }}</td>
                                    <td>{{ $fee->country->name ?? 'Global' }}</td>
                                    <td>{{ number_format($fee->amount_in_sar, 2) }} SAR</td>
                                    <td>
                                        <span class="badge bg-warning">
                                            {{ $fee->effective_to->format('Y-m-d') }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                                @foreach($expiringAttorneyFees as $fee)
                                <tr>
                                    <td><span class="badge bg-success">Attorney</span></td>
                                    <td>{{ $fee->feeType->name }}</td>
                                    <td><i class="bi bi-geo-alt"></i> {{ $fee->country->name }}</td>
                                    <td>{{ number_format($fee->amount_in_sar, 2) }} SAR</td>
                                    <td>
                                        <span class="badge bg-warning">
                                            {{ $fee->effective_to->format('Y-m-d') }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-muted my-3">No fees expiring in the next 30 days</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="{{ route('feemanagement.official-fees.create') }}" class="btn btn-outline-primary">
                        <i class="bi bi-plus-circle"></i> Add Official Fee
                    </a>
                    <a href="{{ route('feemanagement.attorney-fees.create') }}" class="btn btn-outline-success">
                        <i class="bi bi-plus-circle"></i> Add Attorney Fee
                    </a>
                    <a href="{{ route('feemanagement.schedules.create') }}" class="btn btn-outline-info">
                        <i class="bi bi-plus-circle"></i> Create Schedule
                    </a>
                    <a href="{{ route('feemanagement.categories.create') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-plus-circle"></i> Add Category
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Activities -->
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Activities</h5>
            </div>
            <div class="card-body">
                @if($recentHistory->count() > 0)
                    <div class="list-group list-group-flush">
                        @foreach($recentHistory->take(10) as $history)
                        <div class="list-group-item px-0 border-0 border-bottom">
                            <div class="d-flex align-items-start">
                                <div class="flex-shrink-0">
                                    <i class="bi bi-dot" style="font-size: 1.5rem;"></i>
                                </div>
                                <div class="flex-grow-1 ms-2">
                                    <small class="text-muted">
                                        {{ $history->performer->name }} {{ $history->action }} 
                                        <strong>{{ class_basename($history->model_type) }}</strong>
                                    </small>
                                    <br>
                                    <small class="text-muted">
                                        <i class="bi bi-clock"></i> {{ $history->performed_at->diffForHumans() }}
                                    </small>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-center text-muted my-3">No recent activities</p>
                @endif
            </div>
        </div>

        <!-- Currency Distribution -->
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-currency-exchange"></i> Currency Distribution</h5>
            </div>
            <div class="card-body">
                <h6 class="text-muted mb-2">Official Fees</h6>
                @foreach($currencyDistribution['official'] as $currency => $count)
                    <div class="d-flex justify-content-between mb-2">
                        <span>{{ $currency }}</span>
                        <span class="badge bg-info">{{ $count }}</span>
                    </div>
                @endforeach

                <hr>

                <h6 class="text-muted mb-2">Attorney Fees</h6>
                @foreach($currencyDistribution['attorney'] as $currency => $count)
                    <div class="d-flex justify-content-between mb-2">
                        <span>{{ $currency }}</span>
                        <span class="badge bg-success">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Auto-refresh pending approvals count every 5 minutes
    setInterval(function() {
        location.reload();
    }, 300000);
</script>
@endsection
