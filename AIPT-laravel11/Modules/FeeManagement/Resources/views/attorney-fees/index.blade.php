@extends('feemanagement::layouts.master')

@section('title', 'Attorney Fees')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-briefcase"></i> Attorney Fees</h2>
            <p class="text-muted mb-0">Internal service fees and pricing</p>
        </div>
        <div class="btn-group">
            

            <a href="{{ route('feemanagement.attorney-fees.import') }}" class="btn btn-success">
                <i class="bi bi-upload"></i> Import
            </a>
                @can('feemanagement-reports-export')
            <a href="{{ route('feemanagement.attorney-fees.export', request()->all()) }}" class="btn btn-info">
                <i class="bi bi-download"></i> Export
            </a>
                @endcan
            <a href="{{ route('feemanagement.attorney-fees.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Attorney Fee
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
 <div class="card mb-3">
    <div class="card-body">

        {{-- Filter Form --}}
        <form id="filterForm"
              method="GET"
              action="{{ route('feemanagement.attorney-fees.index') }}"
              class="row g-3">

            <div class="col-md-3">
                <label class="form-label">Procedure</label>
                <select name="fee_type_id" class="form-select">
                    <option value="">All Types</option>
                    @foreach($feeTypes as $type)
                        <option value="{{ $type->id }}" {{ request('fee_type_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Pricing Model</label>
                <select name="pricing_model" class="form-select">
                    <option value="">All</option>
                    <option value="fixed" {{ request('pricing_model') == 'fixed' ? 'selected' : '' }}>Fixed</option>
                    <option value="hourly" {{ request('pricing_model') == 'hourly' ? 'selected' : '' }}>Hourly</option>
                    <option value="percentage" {{ request('pricing_model') == 'percentage' ? 'selected' : '' }}>Percentage</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Service Tier</label>
                <select name="service_tier" class="form-select">
                    <option value="">All</option>
                    <option value="Standard" {{ request('service_tier') == 'Standard' ? 'selected' : '' }}>Standard</option>
                    <option value="Premium" {{ request('service_tier') == 'Premium' ? 'selected' : '' }}>Premium</option>
                    <option value="Express" {{ request('service_tier') == 'Express' ? 'selected' : '' }}>Express</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>

                <div class="d-grid">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-funnel"></i>
                        Filter
                    </button>
                </div>
            </div>

        </form>

        <hr>

        <button class="btn btn-outline-success"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#advancedExport">

            <i class="bi bi-file-earmark-excel"></i>
            Advanced Export

        </button>

        <div class="collapse mt-3" id="advancedExport">

            <form id="advancedExportForm"
                  method="POST"
                  action="{{ route('feemanagement.attorney-fees.advanced-export') }}">

                @csrf

                {{-- Hidden Filters --}}
                <input type="hidden" name="fee_type_id" id="export_fee_type_id">
                <input type="hidden" name="pricing_model" id="export_pricing_model">
                <input type="hidden" name="service_tier" id="export_service_tier">
                <input type="hidden" name="status" id="export_status">

                <div class="card border-success">

                    <div class="card-header bg-success text-white">
                        Select Columns
                    </div>

                    <div class="card-body">

                        <div class="row">

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="procedure" checked>
                                    <label class="form-check-label">Procedure</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="country" checked>
                                    <label class="form-check-label">Country</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="pricing_model" checked>
                                    <label class="form-check-label">Pricing Model</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="service_tier" checked>
                                    <label class="form-check-label">Service Tier</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="base_amount" checked>
                                    <label class="form-check-label">Base Amount</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="currency">
                                    <label class="form-check-label">Currency</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="exchange_rate">
                                    <label class="form-check-label">Exchange Rate</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="amount_in_sar">
                                    <label class="form-check-label">Amount in SAR</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="effective_from">
                                    <label class="form-check-label">Effective From</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="effective_to">
                                    <label class="form-check-label">Effective To</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="status">
                                    <label class="form-check-label">Status</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="description">
                                    <label class="form-check-label">Description</label>
                                </div>
                            </div>

                        </div>

                        <hr>

                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-download"></i>
                            Export Excel
                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>
</div>


<!-- Attorney Fees List -->
<div class="card">
    <div class="card-body">
        @if($fees->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Procedure</th>
                            <th>Country</th>
                            <th>Service Tier</th>
                            <th>Pricing Model</th>
                            <th>Amount</th>
                            <th>Effective From</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($fees as $fee)
                        <tr>
                            <td>
                                <strong>{{ $fee->feeType->name }}</strong>
                                <br><small class="text-muted">{{ $fee->feeType->category->name }}</small>
                            </td>
                            <td>
                                <i class="bi bi-geo-alt"></i> {{ $fee->country->name ?? 'N/A' }}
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
                                     @if($fee->currency != 'USD')
                             <br><small class="text-muted">{{ number_format($fee->amount_in_usd, 2) }} USD</small>
       @endif
                                @if($fee->currency != 'SAR')
                                    <br><small class="text-muted">{{ number_format($fee->amount_in_sar, 2) }} SAR</small>
                                @endif
                               
                                @if($fee->is_negotiable)
                                    <br><small class="text-success"><i class="bi bi-chat-dots"></i> Negotiable</small>
                                @endif
                            </td>
                            <td>{{ $fee->effective_from->format('Y-m-d') }}</td>
                            <td>
                                @if($fee->status == 'active')
                                    @if($fee->is_current)
                                        <span class="badge bg-success">Current</span>
                                    @elseif($fee->is_future)
                                        <span class="badge bg-info">Future</span>
                                    @else
                                        <span class="badge bg-warning">Expired</span>
                                    @endif
                                @else
                                    <span class="badge bg-secondary">{{ ucfirst($fee->status) }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('feemanagement.attorney-fees.show', $fee->id) }}" class="btn btn-outline-primary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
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

            <div class="mt-3">
                {{ $fees->links() }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                <p class="text-muted mt-3">No attorney fees found.</p>
                <a href="{{ route('feemanagement.attorney-fees.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Create First Attorney Fee
                </a>
            </div>
        @endif
    </div>
</div>

<script>
document.getElementById('advancedExportForm').addEventListener('submit', function (e) {

    // Check selected columns
    const checked = document.querySelectorAll('input[name="columns[]"]:checked');

    if (checked.length === 0) {
        e.preventDefault();
        alert('Please select at least one column to export.');
        return;
    }

    // Copy filter values to hidden inputs
    document.getElementById('export_fee_type_id').value =
        document.querySelector('#filterForm select[name="fee_type_id"]').value;

    document.getElementById('export_pricing_model').value =
        document.querySelector('#filterForm select[name="pricing_model"]').value;

    document.getElementById('export_service_tier').value =
        document.querySelector('#filterForm select[name="service_tier"]').value;

    document.getElementById('export_status').value =
        document.querySelector('#filterForm select[name="status"]').value;

});
</script>
@endsection

