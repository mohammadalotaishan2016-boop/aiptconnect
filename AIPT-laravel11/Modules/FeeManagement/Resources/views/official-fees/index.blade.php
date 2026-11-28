@extends('feemanagement::layouts.master')

@section('title', 'Official Fees')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-bank"></i> Official Fees</h2>
            <p class="text-muted mb-0">Government and official body fees</p>
        </div>
        <div class="btn-group">
              

            <a href="{{ route('feemanagement.official-fees.import') }}" class="btn btn-success">
                <i class="bi bi-upload"></i> Import
            </a>
                @can('feemanagement-reports-export')
            <a href="{{ route('feemanagement.official-fees.export', request()->all()) }}" class="btn btn-info">
                <i class="bi bi-download"></i> Export
            </a>
            @endcan
            <a href="{{ route('feemanagement.official-fees.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Official Fee
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">

        {{-- Filter Form --}}
        <form id="filterForm"
              method="GET"
              action="{{ route('feemanagement.official-fees.index') }}"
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
                <label class="form-label">Country</label>
                <select name="country_id" class="form-select">
                    <option value="">All Countries</option>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}" {{ request('country_id') == $country->id ? 'selected' : '' }}>
                            {{ $country->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="archived" {{ request('status') == 'archived' ? 'selected' : '' }}>Archived</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Currency</label>
                <select name="currency" class="form-select">
                    <option value="">All</option>
                    <option value="SAR" {{ request('currency') == 'SAR' ? 'selected' : '' }}>SAR</option>
                    <option value="USD" {{ request('currency') == 'USD' ? 'selected' : '' }}>USD</option>
                    <option value="EUR" {{ request('currency') == 'EUR' ? 'selected' : '' }}>EUR</option>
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
                  action="{{ route('feemanagement.official-fees.advanced-export') }}">

                @csrf

                {{-- Hidden Filters --}}
                <input type="hidden" name="fee_type_id" id="export_fee_type_id">
                <input type="hidden" name="country_id" id="export_country_id">
                <input type="hidden" name="status" id="export_status">
                <input type="hidden" name="currency" id="export_currency">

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
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="jurisdiction" checked>
                                    <label class="form-check-label">Jurisdiction</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="official_body" checked>
                                    <label class="form-check-label">Official Body</label>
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
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="reference_number">
                                    <label class="form-check-label">Reference Number</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="source_url">
                                    <label class="form-check-label">Source URL</label>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="columns[]" value="notes">
                                    <label class="form-check-label">Notes</label>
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

<script>
document.getElementById('advancedExportForm').addEventListener('submit', function (e) {

    // Validate selected columns
    const checked = document.querySelectorAll('input[name="columns[]"]:checked');

    if (checked.length === 0) {
        e.preventDefault();
        alert('Please select at least one column to export.');
        return;
    }

    // Copy current filter values
    document.getElementById('export_fee_type_id').value =
        document.querySelector('#filterForm select[name="fee_type_id"]').value;

    document.getElementById('export_country_id').value =
        document.querySelector('#filterForm select[name="country_id"]').value;

    document.getElementById('export_status').value =
        document.querySelector('#filterForm select[name="status"]').value;

    document.getElementById('export_currency').value =
        document.querySelector('#filterForm select[name="currency"]').value;

});
</script>

<!-- Official Fees List -->
<div class="card">
    <div class="card-body">
        @if($fees->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Procedure</th>
                            <th>Country</th>
                            <th>Official Body</th>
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
                            <td>{{ $fee->country->name ?? 'Global' }}</td>
                            <td>{{ $fee->official_body ?? '-' }}</td>
                            <td>
                                <strong>{{ number_format($fee->base_amount, 2) }} {{ $fee->currency }}</strong>
                                   @if($fee->currency != 'USD')
                             <br><small class="text-muted">{{ number_format($fee->amount_in_usd, 2) }} USD</small>
       @endif
                                @if($fee->currency != 'SAR')
                                    <br><small class="text-muted">{{ number_format($fee->amount_in_sar, 2) }} SAR</small>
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
                                    <a href="{{ route('feemanagement.official-fees.show', $fee->id) }}" class="btn btn-outline-primary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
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

            <div class="mt-3">
                {{ $fees->links() }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                <p class="text-muted mt-3">No official fees found.</p>
                <a href="{{ route('feemanagement.official-fees.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Create First Official Fee
                </a>
            </div>
        @endif
    </div>
</div>
@endsection

