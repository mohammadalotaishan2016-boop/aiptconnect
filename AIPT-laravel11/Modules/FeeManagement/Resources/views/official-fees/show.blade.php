@extends('feemanagement::layouts.master')

@section('title', 'View Official Fee')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1">
                <i class="bi bi-bank"></i> {{ $officialFee->feeType->name }}
            </h2>
            <p class="text-muted mb-0">
                {{ $officialFee->feeType->category->name }} - {{ $officialFee->country->name ?? ($officialFee->country_id ? 'Unknown' : 'Global') }}
                @if($officialFee->is_current)
                    <span class="badge bg-success">Current</span>
                @elseif($officialFee->is_future)
                    <span class="badge bg-info">Future</span>
                @else
                    <span class="badge bg-secondary">{{ ucfirst($officialFee->status) }}</span>
                @endif
            </p>
        </div>
        <div>
            @if($officialFee->status == 'draft' && !$officialFee->approved_at)
                <form action="{{ route('feemanagement.official-fees.approve', $officialFee->id) }}" method="POST" style="display:inline;" onsubmit="return confirmApprove(this)">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Approve
                    </button>
                </form>
            @endif
            <a href="{{ route('feemanagement.official-fees.edit', $officialFee->id) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="{{ route('feemanagement.official-fees.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Fee Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Procedure:</strong><br>
                        {{ $officialFee->feeType->name }}
                        <br><small class="text-muted">{{ $officialFee->feeType->category->name }}</small>
                    </div>
                    <div class="col-md-6">
                        <strong>Country:</strong><br>
                        {{ $officialFee->country->name ?? ($officialFee->country_id ? 'Unknown' : 'Global') }}
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Official Body:</strong><br>
                        {{ $officialFee->official_body ?? '-' }}
                    </div>
                    <div class="col-md-6">
                        <strong>Jurisdiction:</strong><br>
                        {{ $officialFee->jurisdiction ?? '-' }}
                    </div>
                </div>

                @if($officialFee->notes)
                <div class="mb-3">
                    <strong>Notes:</strong><br>
                    <p class="mb-0">{{ $officialFee->notes }}</p>
                </div>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-cash-coin"></i> Pricing</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <strong>Base Amount:</strong><br>
                        <h4 class="mb-0">{{ number_format($officialFee->base_amount, 2) }} {{ $officialFee->currency }}</h4>
                    </div>
                    <div class="col-md-4">
                        <strong>Exchange Rate:</strong><br>
                        {{ number_format($officialFee->exchange_rate, 8) }}
                    </div>
                    <div class="col-md-4">
                        <strong>Amount in SAR:</strong><br>
                        <h4 class="mb-0 text-success">{{ number_format($officialFee->amount_in_sar, 2) }} SAR</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-range"></i> Validity Period</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Effective From:</strong><br>
                        {{ $officialFee->effective_from->format('F d, Y') }}
                    </div>
                    <div class="col-md-6">
                        <strong>Effective To:</strong><br>
                        @if($officialFee->effective_to)
                            {{ $officialFee->effective_to->format('F d, Y') }}
                        @else
                            <span class="text-muted">No end date</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-link-45deg"></i> References</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Reference Number:</strong><br>
                    {{ $officialFee->reference_number ?? '-' }}
                </div>
                <div>
                    <strong>Source URL:</strong><br>
                    @if($officialFee->source_url)
                        <a href="{{ $officialFee->source_url }}" target="_blank">
                            {{ $officialFee->source_url }} <i class="bi bi-box-arrow-up-right"></i>
                        </a>
                    @else
                        -
                    @endif
                </div>
            </div>
        </div>

        @if($applications->count() > 0)
        <div class="card">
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
    </div>

    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-flag"></i> Status</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Current Status:</strong><br>
                    @if($officialFee->status == 'active')
                        @if($officialFee->is_current)
                            <span class="badge bg-success">Active & Current</span>
                        @elseif($officialFee->is_future)
                            <span class="badge bg-info">Active (Future)</span>
                        @else
                            <span class="badge bg-warning">Active (Expired)</span>
                        @endif
                    @else
                        <span class="badge bg-secondary">{{ ucfirst($officialFee->status) }}</span>
                    @endif
                </div>

                @if($officialFee->approved_at)
                <div class="alert alert-success mb-0">
                    <strong><i class="bi bi-check-circle"></i> Approved</strong><br>
                    By: {{ $officialFee->approver->name ?? 'System' }}<br>
                    On: {{ $officialFee->approved_at->format('Y-m-d H:i') }}
                </div>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-square"></i> Metadata</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Created By:</strong><br>
                    {{ $officialFee->creator->name ?? 'System' }}
                </div>
                <div class="mb-2">
                    <strong>Created At:</strong><br>
                    {{ $officialFee->created_at->format('Y-m-d H:i') }}
                </div>
                @if($officialFee->updater)
                <div class="mb-2">
                    <strong>Last Updated By:</strong><br>
                    {{ $officialFee->updater->name }}
                </div>
                <div class="mb-2">
                    <strong>Updated At:</strong><br>
                    {{ $officialFee->updated_at->format('Y-m-d H:i') }}
                </div>
                @endif
            </div>
        </div>

        @if($history->count() > 0)
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> History</h5>
            </div>
            <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                @foreach($history as $entry)
                <div class="mb-2 pb-2 border-bottom">
                    <small>
                        <strong>{{ ucfirst($entry->action) }}</strong><br>
                        by {{ $entry->performer->name ?? 'System' }}<br>
                        <span class="text-muted">{{ $entry->performed_at->diffForHumans() }}</span>
                    </small>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
