@extends('feemanagement::layouts.master')

@section('title', 'View Fee Schedule')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-calendar-check"></i> {{ $schedule->name }}</h2>
            <p class="text-muted mb-0">
                <span class="badge bg-secondary">{{ $schedule->code }}</span>
                @if($schedule->is_current)
                    <span class="badge bg-success">Current</span>
                @elseif($schedule->is_future)
                    <span class="badge bg-info">Future</span>
                @else
                    <span class="badge bg-warning">Expired</span>
                @endif
            </p>
        </div>
        <div>
            <a href="{{ route('feemanagement.schedules.edit', $schedule->id) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="{{ route('feemanagement.schedules.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Details Card -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Schedule Details</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Name:</strong><br>
                        {{ $schedule->name }}
                    </div>
                    <div class="col-md-6">
                        <strong>Code:</strong><br>
                        <span class="badge bg-secondary">{{ $schedule->code }}</span>
                    </div>
                </div>

                @if($schedule->description)
                <div class="mb-3">
                    <strong>Description:</strong><br>
                    {{ $schedule->description }}
                </div>
                @endif

                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Category:</strong><br>
                        {{ $schedule->category->name ?? 'All Categories' }}
                    </div>
                    <div class="col-md-6">
                        <strong>Type:</strong><br>
                        <span class="badge bg-info">{{ ucfirst($schedule->schedule_type) }}</span>
                    </div>
                </div>

                @if($schedule->client)
                <div class="mb-3">
                    <strong>Client:</strong><br>
                    {{ $schedule->client->name }}
                </div>
                @endif

                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Valid From:</strong><br>
                        {{ $schedule->valid_from->format('Y-m-d') }}
                    </div>
                    <div class="col-md-6">
                        <strong>Valid To:</strong><br>
                        {{ $schedule->valid_to ? $schedule->valid_to->format('Y-m-d') : 'No end date' }}
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <strong>Priority:</strong><br>
                        {{ $schedule->priority }}
                    </div>
                    <div class="col-md-6">
                        <strong>Status:</strong><br>
                        @if($schedule->is_active)
                            <span class="badge bg-success">Active</span>
                        @else
                            <span class="badge bg-secondary">Inactive</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Schedule Items -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Schedule Items</h5>
            </div>
            <div class="card-body">
                @if($schedule->items->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Fee</th>
                                    <th>Base Amount</th>
                                    <th>Adjustments</th>
                                    <th>Final Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($schedule->items as $item)
                                <tr>
                                    <td>
                                        @if($item->official_fee_id)
                                            <i class="bi bi-bank text-info"></i> {{ $item->officialFee->feeType->name }}
                                        @else
                                            <i class="bi bi-briefcase text-success"></i> {{ $item->attorneyFee->feeType->name }}
                                        @endif
                                    </td>
                                    <td>
                                        {{ number_format($item->override_amount ?? ($item->officialFee?->base_amount ?? $item->attorneyFee?->base_amount ?? 0), 2) }}
                                    </td>
                                    <td>
                                        @if($item->discount_percentage > 0)
                                            <span class="badge bg-success">-{{ $item->discount_percentage }}%</span>
                                        @endif
                                        @if($item->markup_percentage > 0)
                                            <span class="badge bg-warning">+{{ $item->markup_percentage }}%</span>
                                        @endif
                                    </td>
                                    <td>
                                        <strong>{{ number_format($item->calculated_amount, 2) }} SAR</strong>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted text-center my-3">No items in this schedule yet.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <!-- Metadata Card -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Metadata</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Created By:</strong><br>
                    {{ $schedule->creator->name ?? 'System' }}
                </div>
                <div class="mb-2">
                    <strong>Created At:</strong><br>
                    {{ $schedule->created_at->format('Y-m-d H:i') }}
                </div>
                @if($schedule->updater)
                <div class="mb-2">
                    <strong>Last Updated By:</strong><br>
                    {{ $schedule->updater->name }}
                </div>
                <div class="mb-2">
                    <strong>Updated At:</strong><br>
                    {{ $schedule->updated_at->format('Y-m-d H:i') }}
                </div>
                @endif
                @if($schedule->approver)
                <div class="mb-2">
                    <strong>Approved By:</strong><br>
                    {{ $schedule->approver->name }}
                </div>
                <div>
                    <strong>Approved At:</strong><br>
                    {{ $schedule->approved_at->format('Y-m-d H:i') }}
                </div>
                @endif
            </div>
        </div>

        <!-- Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="{{ route('feemanagement.schedules.edit', $schedule->id) }}" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Edit Schedule
                    </a>
                    <form action="{{ route('feemanagement.schedules.destroy', $schedule->id) }}" method="POST" onsubmit="return confirmDelete(this)">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger w-100">
                            <i class="bi bi-trash"></i> Delete Schedule
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

