@extends('feemanagement::layouts.master')

@section('title', 'View Procedure')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-list-ul"></i> {{ $feeType->name }}</h2>
            <p class="text-muted mb-0">
                <span class="badge bg-secondary">{{ $feeType->code }}</span>
                @if($feeType->classification == 'official')
                    <span class="badge bg-info">Official</span>
                @elseif($feeType->classification == 'attorney')
                    <span class="badge bg-success">Attorney</span>
                @elseif($feeType->classification == 'both')
                    <span class="badge bg-primary">Both</span>
                @else
                    <span class="badge bg-secondary">{{ ucfirst($feeType->classification) }}</span>
                @endif
                @if($feeType->is_active)
                    <span class="badge bg-success">Active</span>
                @else
                    <span class="badge bg-secondary">Inactive</span>
                @endif
            </p>
        </div>
        <div>
            <a href="{{ route('feemanagement.fee-types.edit', $feeType->id) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="{{ route('feemanagement.fee-types.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Procedure Details</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Name:</strong><br>
                        {{ $feeType->name }}
                    </div>
                    <div class="col-md-6">
                        <strong>Code:</strong><br>
                        <span class="badge bg-secondary">{{ $feeType->code }}</span>
                    </div>
                </div>

                <div class="mb-3">
                    <strong>Category:</strong><br>
                    <a href="{{ route('feemanagement.categories.show', $feeType->category_id) }}">
                        {{ $feeType->category->name }}
                    </a>
                </div>

                @if($feeType->description)
                <div class="mb-3">
                    <strong>Description:</strong><br>
                    {{ $feeType->description }}
                </div>
                @endif

                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Recurring:</strong><br>
                        @if($feeType->is_recurring)
                            <i class="bi bi-check-circle text-success"></i> Yes ({{ $feeType->recurring_period_months }} months)
                        @else
                            <i class="bi bi-x-circle text-secondary"></i> No
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>Taxable:</strong><br>
                        @if($feeType->is_taxable)
                            <i class="bi bi-check-circle text-success"></i> Yes ({{ $feeType->tax_percentage }}%)
                        @else
                            <i class="bi bi-x-circle text-secondary"></i> No
                        @endif
                    </div>
                </div>

                <div class="mb-3">
                    <strong>Requires Approval:</strong><br>
                    @if($feeType->requires_approval)
                        <i class="bi bi-check-circle text-success"></i> Yes
                    @else
                        <i class="bi bi-x-circle text-secondary"></i> No
                    @endif
                </div>
            </div>
        </div>

        @if($feeType->classification == 'official')
        <div class="card mb-3">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Official Fees ({{ $feeType->officialFees->count() }})</h5>
                    <a href="{{ route('feemanagement.official-fees.create') }}?fee_type_id={{ $feeType->id }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-circle"></i> Add
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($feeType->officialFees->count() > 0)
                    <div class="alert alert-info mb-3">
                        <i class="bi bi-info-circle"></i> <strong>Note:</strong> To delete this fee type, you must first delete all {{ $feeType->officialFees->count() }} associated official fee(s).
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Country</th>
                                    <th>Amount</th>
                                    <th>Effective From</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($feeType->officialFees as $fee)
                                <tr>
                                    <td>{{ $fee->country->name ?? 'Global' }}</td>
                                    <td>{{ number_format($fee->base_amount, 2) }} {{ $fee->currency }}</td>
                                    <td>{{ $fee->effective_from->format('Y-m-d') }}</td>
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
                                        <form action="{{ route('feemanagement.official-fees.destroy', $fee->id) }}" method="POST" style="display:inline;" onsubmit="return confirmDelete(this)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-muted my-3">No official fees created for this fee type yet.</p>
                @endif
            </div>
        </div>
        @endif

        @if($feeType->classification == 'attorney')
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Attorney Fees ({{ $feeType->attorneyFees->count() }})</h5>
                    <a href="{{ route('feemanagement.attorney-fees.create') }}?fee_type_id={{ $feeType->id }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-circle"></i> Add
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($feeType->attorneyFees->count() > 0)
                    <div class="alert alert-info mb-3">
                        <i class="bi bi-info-circle"></i> <strong>Note:</strong> To delete this fee type, you must first delete all {{ $feeType->attorneyFees->count() }} associated attorney fee(s).
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Service Tier</th>
                                    <th>Amount</th>
                                    <th>Pricing Model</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($feeType->attorneyFees as $fee)
                                <tr>
                                    <td>{{ $fee->service_tier ?? '-' }}</td>
                                    <td>{{ number_format($fee->base_amount, 2) }} {{ $fee->currency }}</td>
                                    <td><span class="badge bg-secondary">{{ ucfirst($fee->pricing_model) }}</span></td>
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
                                        <form action="{{ route('feemanagement.attorney-fees.destroy', $fee->id) }}" method="POST" style="display:inline;" onsubmit="return confirmDelete(this)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-muted my-3">No attorney fees created for this fee type yet.</p>
                @endif
            </div>
        </div>
        @endif
    </div>

    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Statistics</h5>
            </div>
            <div class="card-body">
                @if($feeType->classification == 'official')
                    <div class="mb-2">
                        <strong>Official Fees:</strong><br>
                        <h3 class="mb-0">{{ $feeType->officialFees->count() }}</h3>
                    </div>
                @else
                    <div class="mb-2">
                        <strong>Attorney Fees:</strong><br>
                        <h3 class="mb-0">{{ $feeType->attorneyFees->count() }}</h3>
                    </div>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Metadata</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Created By:</strong><br>
                    {{ $feeType->creator->name ?? 'System' }}
                </div>
                <div class="mb-2">
                    <strong>Created At:</strong><br>
                    {{ $feeType->created_at->format('Y-m-d H:i') }}
                </div>
                @if($feeType->updater)
                <div>
                    <strong>Last Updated By:</strong><br>
                    {{ $feeType->updater->name }}
                </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="{{ route('feemanagement.fee-types.edit', $feeType->id) }}" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Edit Procedure
                    </a>
                    <form action="{{ route('feemanagement.fee-types.destroy', $feeType->id) }}" method="POST" onsubmit="return confirmDelete(this)">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger w-100">
                            <i class="bi bi-trash"></i> Delete Procedure
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('#is_recurring').on('change', function() {
        $('#recurring-fields').toggle($(this).is(':checked'));
    }).trigger('change');

    $('#is_taxable').on('change', function() {
        $('#tax-fields').toggle($(this).is(':checked'));
    }).trigger('change');
});
</script>
@endsection
