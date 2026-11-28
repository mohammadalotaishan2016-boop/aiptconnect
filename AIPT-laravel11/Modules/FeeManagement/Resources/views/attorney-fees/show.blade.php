@extends('feemanagement::layouts.master')

@section('title', 'View Attorney Fee')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1">
                <i class="bi bi-briefcase"></i> {{ $attorneyFee->feeType->name }}
                @if($attorneyFee->service_tier)
                    <span class="badge bg-info">{{ $attorneyFee->service_tier }}</span>
                @endif
            </h2>
            <p class="text-muted mb-0">
                {{ $attorneyFee->feeType->category->name }}
                @if($attorneyFee->is_current)
                    <span class="badge bg-success">Current</span>
                @elseif($attorneyFee->is_future)
                    <span class="badge bg-info">Future</span>
                @else
                    <span class="badge bg-secondary">{{ ucfirst($attorneyFee->status) }}</span>
                @endif
            </p>
        </div>
        <div>
            @if($attorneyFee->status == 'draft' && !$attorneyFee->approved_at)
                <form action="{{ route('feemanagement.attorney-fees.approve', $attorneyFee->id) }}" method="POST" style="display:inline;" onsubmit="return confirmApprove(this)">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Approve
                    </button>
                </form>
            @endif
            @can('feemanagement-attorney-view')
                <a href="{{ route('feemanagement.attorney-fees.export-pdf', $attorneyFee->id) }}" class="btn btn-danger">
                    <i class="bi bi-file-earmark-pdf"></i> Export PDF
                </a>
                <a href="{{ route('feemanagement.attorney-fees.export-word', $attorneyFee->id) }}" class="btn btn-primary">
                    <i class="bi bi-file-earmark-word"></i> Export Word
                </a>
            @endcan
            <a href="{{ route('feemanagement.attorney-fees.edit', $attorneyFee->id) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="{{ route('feemanagement.attorney-fees.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Basic Information -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Basic Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Procedure:</strong><br>
                        {{ $attorneyFee->feeType->name }}
                        <br><small class="text-muted">{{ $attorneyFee->feeType->category->name }}</small>
                    </div>
                    <div class="col-md-6">
                        <strong>Country:</strong><br>
                        <i class="bi bi-geo-alt"></i> {{ $attorneyFee->country->name ?? 'Global' }}
                    </div>
                </div>

                @if($attorneyFee->description)
                <div class="mb-3">
                    <strong>Description:</strong><br>
                    {{ $attorneyFee->description }}
                </div>
                @endif

                <div class="row">
                    <div class="col-md-6">
                        <strong>Service Tier:</strong><br>
                        @if($attorneyFee->service_tier)
                            <span class="badge bg-info">{{ $attorneyFee->service_tier }}</span>
                        @else
                            <span class="text-muted">Not specified</span>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>Pricing Model:</strong><br>
                        <span class="badge bg-secondary">{{ ucfirst($attorneyFee->pricing_model) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pricing Details -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-cash-coin"></i> Pricing Details</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Base Amount:</strong><br>
                        <h4 class="mb-0">{{ number_format($attorneyFee->base_amount, 2) }} {{ $attorneyFee->currency }}</h4>
                    </div>
                    <div class="col-md-4">
                        <strong>Exchange Rate:</strong><br>
                        {{ number_format($attorneyFee->exchange_rate, 8) }}
                    </div>
                    <div class="col-md-4">
                        <strong>Amount in SAR:</strong><br>
                        <h4 class="mb-0 text-success">{{ number_format($attorneyFee->amount_in_sar, 2) }} SAR</h4>
                    </div>
                </div>

                @if($attorneyFee->minimum_amount || $attorneyFee->maximum_amount)
                <div class="row mb-3">
                    @if($attorneyFee->minimum_amount)
                    <div class="col-md-6">
                        <strong>Minimum Amount:</strong><br>
                        {{ number_format($attorneyFee->minimum_amount, 2) }} {{ $attorneyFee->currency }}
                    </div>
                    @endif
                    @if($attorneyFee->maximum_amount)
                    <div class="col-md-6">
                        <strong>Maximum Amount:</strong><br>
                        {{ number_format($attorneyFee->maximum_amount, 2) }} {{ $attorneyFee->currency }}
                    </div>
                    @endif
                </div>
                @endif

                @if($attorneyFee->pricing_model == 'hourly')
                <div class="alert alert-info">
                    <strong><i class="bi bi-clock"></i> Hourly Pricing:</strong><br>
                    Hourly Rate: <strong>{{ number_format($attorneyFee->hourly_rate, 2) }} {{ $attorneyFee->currency }}</strong>
                    @if($attorneyFee->estimated_hours)
                        <br>Estimated Hours: <strong>{{ $attorneyFee->estimated_hours }}</strong>
                    @endif
                </div>
                @endif

                @if($attorneyFee->pricing_model == 'percentage')
                <div class="alert alert-info">
                    <strong><i class="bi bi-percent"></i> Percentage-Based Pricing:</strong><br>
                    Rate: <strong>{{ number_format($attorneyFee->percentage_rate, 2) }}%</strong>
                </div>
                @endif

                @if($attorneyFee->pricing_model == 'tiered' && $attorneyFee->tiered_pricing)
                <div class="alert alert-info">
                    <strong><i class="bi bi-bar-chart-steps"></i> Tiered Pricing:</strong><br>
                    <pre class="mb-0">{{ json_encode($attorneyFee->tiered_pricing, JSON_PRETTY_PRINT) }}</pre>
                </div>
                @endif
            </div>
        </div>

        <!-- Validity Period -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-range"></i> Validity Period</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Effective From:</strong><br>
                        {{ $attorneyFee->effective_from->format('F d, Y') }}
                    </div>
                    <div class="col-md-6">
                        <strong>Effective To:</strong><br>
                        @if($attorneyFee->effective_to)
                            {{ $attorneyFee->effective_to->format('F d, Y') }}
                        @else
                            <span class="text-muted">No end date</span>
                        @endif
                    </div>
                </div>

                @if($attorneyFee->effective_to)
                <div class="mt-3">
                    <div class="progress" style="height: 25px;">
                        @php
                            $start = $attorneyFee->effective_from;
                            $end = $attorneyFee->effective_to;
                            $now = now();
                            $total = (int) $start->diffInDays($end, true);
                            $elapsed = (int) $start->diffInDays($now, true);
                            $percentage = $total > 0 ? min(100, ($elapsed / $total) * 100) : 0;
                        @endphp
                        <div class="progress-bar" role="progressbar" style="width: {{ $percentage }}%">
                            {{ round($percentage) }}% Elapsed
                        </div>
                    </div>
                    <small class="text-muted">
                        {{ max(0, (int) $end->diffInDays($now, true)) }} days remaining
                    </small>
                </div>
                @endif
            </div>
        </div>

        <!-- Terms & Conditions -->
        @if($attorneyFee->terms_and_conditions)
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-file-text"></i> Terms & Conditions</h5>
            </div>
            <div class="card-body">
                <p class="mb-0" style="white-space: pre-wrap;">{{ $attorneyFee->terms_and_conditions }}</p>
            </div>
        </div>
        @endif

        <!-- Fee Applications -->
        @if($applications->count() > 0)
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-receipt"></i> Recent Applications</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Related To</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($applications as $app)
                            <tr>
                                <td>{{ $app->created_at->format('Y-m-d') }}</td>
                                <td>{{ class_basename($app->related_type) }} #{{ $app->related_id }}</td>
                                <td>{{ number_format($app->total_amount, 2) }} {{ $app->currency }}</td>
                                <td>
                                    <span class="badge bg-{{ $app->status == 'paid' ? 'success' : 'secondary' }}">
                                        {{ ucfirst($app->status) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        <!-- History -->
        @if($history->count() > 0)
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Change History</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    @foreach($history as $entry)
                    <div class="mb-3 pb-3 border-bottom">
                        <div class="d-flex justify-content-between">
                            <div>
                                <strong>{{ ucfirst($entry->action) }}</strong>
                                by {{ $entry->performer->name ?? 'System' }}
                            </div>
                            <small class="text-muted">{{ $entry->performed_at->diffForHumans() }}</small>
                        </div>
                        @if($entry->reason)
                        <small class="text-muted">Reason: {{ $entry->reason }}</small>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>

    <div class="col-md-4">
        <!-- Status Card -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-flag"></i> Status</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Current Status:</strong><br>
                    @if($attorneyFee->status == 'active')
                        @if($attorneyFee->is_current)
                            <span class="badge bg-success">Active & Current</span>
                        @elseif($attorneyFee->is_future)
                            <span class="badge bg-info">Active (Future)</span>
                        @else
                            <span class="badge bg-warning">Active (Expired)</span>
                        @endif
                    @else
                        <span class="badge bg-secondary">{{ ucfirst($attorneyFee->status) }}</span>
                    @endif
                </div>

                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" disabled {{ $attorneyFee->requires_client_approval ? 'checked' : '' }}>
                        <label class="form-check-label">
                            Requires Approval
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" disabled {{ $attorneyFee->is_negotiable ? 'checked' : '' }}>
                        <label class="form-check-label">
                            Negotiable
                        </label>
                    </div>
                </div>

                @if($attorneyFee->approved_at)
                <div class="alert alert-success mb-0">
                    <strong><i class="bi bi-check-circle"></i> Approved</strong><br>
                    By: {{ $attorneyFee->approver->name ?? 'System' }}<br>
                    On: {{ $attorneyFee->approved_at->format('Y-m-d H:i') }}
                </div>
                @endif
            </div>
        </div>

        <!-- Metadata Card -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-square"></i> Metadata</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Created By:</strong><br>
                    {{ $attorneyFee->creator->name ?? 'System' }}
                </div>
                <div class="mb-2">
                    <strong>Created At:</strong><br>
                    {{ $attorneyFee->created_at->format('Y-m-d H:i') }}
                </div>
                @if($attorneyFee->updater)
                <div class="mb-2">
                    <strong>Last Updated By:</strong><br>
                    {{ $attorneyFee->updater->name }}
                </div>
                <div class="mb-2">
                    <strong>Updated At:</strong><br>
                    {{ $attorneyFee->updated_at->format('Y-m-d H:i') }}
                </div>
                @endif
                @if($attorneyFee->superseded_by)
                <div class="alert alert-warning mb-0">
                    <strong><i class="bi bi-exclamation-triangle"></i> Superseded</strong><br>
                    This fee has been replaced by a newer version.
                    <br><a href="{{ route('feemanagement.attorney-fees.show', $attorneyFee->superseded_by) }}">View new fee</a>
                </div>
                @endif
            </div>
        </div>

        <!-- Discounts -->
        @if($attorneyFee->discounts)
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-tag"></i> Discounts</h5>
            </div>
            <div class="card-body">
                <pre class="mb-0">{{ json_encode($attorneyFee->discounts, JSON_PRETTY_PRINT) }}</pre>
            </div>
        </div>
        @endif

        <!-- Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-tools"></i> Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="{{ route('feemanagement.attorney-fees.export-pdf', $attorneyFee->id) }}" class="btn btn-danger">
                        <i class="bi bi-file-earmark-pdf"></i> Export PDF
                    </a>
                    <a href="{{ route('feemanagement.attorney-fees.export-word', $attorneyFee->id) }}" class="btn btn-primary">
                        <i class="bi bi-file-earmark-word"></i> Export Word
                    </a>
                    <a href="{{ route('feemanagement.attorney-fees.edit', $attorneyFee->id) }}" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Edit Fee
                    </a>
                    
                    @if($attorneyFee->status == 'draft' && !$attorneyFee->approved_at)
                    <form action="{{ route('feemanagement.attorney-fees.approve', $attorneyFee->id) }}" method="POST" onsubmit="return confirmApprove(this)">
                        @csrf
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-check-circle"></i> Approve Fee
                        </button>
                    </form>
                    @endif
                    
                    <form action="{{ route('feemanagement.attorney-fees.destroy', $attorneyFee->id) }}" method="POST" onsubmit="return confirmDelete(this)">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger w-100">
                            <i class="bi bi-trash"></i> Delete Fee
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
