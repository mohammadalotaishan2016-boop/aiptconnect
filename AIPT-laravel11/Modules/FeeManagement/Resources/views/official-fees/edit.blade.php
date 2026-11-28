@extends('feemanagement::layouts.master')

@section('title', 'Edit Official Fee')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-bank"></i> Edit Official Fee</h2>
            <p class="text-muted mb-0">Update: {{ $officialFee->feeType->name }}</p>
        </div>
        <div>
            <a href="{{ route('feemanagement.official-fees.show', $officialFee->id) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<form action="{{ route('feemanagement.official-fees.update', $officialFee->id) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Basic Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fee_type_id" class="form-label">Procedure <span class="text-danger">*</span></label>
                            <select class="form-select @error('fee_type_id') is-invalid @enderror" 
                                    id="fee_type_id" name="fee_type_id" required>
                                @foreach($feeTypes as $type)
                                    <option value="{{ $type->id }}" {{ old('fee_type_id', $officialFee->fee_type_id) == $type->id ? 'selected' : '' }}>
                                        {{ $type->category->name }} - {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('fee_type_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="country_id" class="form-label">Country <span class="text-danger">*</span></label>
                            <select class="form-select @error('country_id') is-invalid @enderror" 
                                    id="country_id" name="country_id" required>
                                @foreach($countries as $country)
                                    <option value="{{ $country->id }}" {{ old('country_id', $officialFee->country_id) == $country->id ? 'selected' : '' }}>
                                        {{ $country->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('country_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="official_body" class="form-label">Official Body</label>
                            <input type="text" class="form-control @error('official_body') is-invalid @enderror" 
                                   id="official_body" name="official_body" value="{{ old('official_body', $officialFee->official_body) }}">
                            @error('official_body')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="jurisdiction" class="form-label">Jurisdiction</label>
                            <input type="text" class="form-control @error('jurisdiction') is-invalid @enderror" 
                                   id="jurisdiction" name="jurisdiction" value="{{ old('jurisdiction', $officialFee->jurisdiction) }}">
                            @error('jurisdiction')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control @error('notes') is-invalid @enderror" 
                                  id="notes" name="notes" rows="3">{{ old('notes', $officialFee->notes) }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Fee Amount</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="base_amount" class="form-label">Amount <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control @error('base_amount') is-invalid @enderror" 
                                   id="base_amount" name="base_amount" value="{{ old('base_amount', $officialFee->base_amount) }}" required>
                            @error('base_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="currency" class="form-label">Currency <span class="text-danger">*</span></label>
                            <select class="form-select @error('currency') is-invalid @enderror" 
                                    id="currency" name="currency" required>
                                @foreach($currencies as $code => $name)
                                    <option value="{{ $code }}" {{ old('currency', $officialFee->currency) == $code ? 'selected' : '' }}>
                                        {{ $name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('currency')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="exchange_rate" class="form-label">Exchange Rate <span class="text-danger">*</span></label>
                            <input type="number" step="0.00000001" class="form-control @error('exchange_rate') is-invalid @enderror" 
                                   id="exchange_rate" name="exchange_rate" value="{{ old('exchange_rate', $officialFee->exchange_rate) }}" required>
                            @error('exchange_rate')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Validity Period</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="effective_from" class="form-label">Effective From <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('effective_from') is-invalid @enderror" 
                                   id="effective_from" name="effective_from" value="{{ old('effective_from', $officialFee->effective_from->format('Y-m-d')) }}" required>
                            @error('effective_from')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="effective_to" class="form-label">Effective To</label>
                            <input type="date" class="form-control @error('effective_to') is-invalid @enderror" 
                                   id="effective_to" name="effective_to" value="{{ old('effective_to', $officialFee->effective_to?->format('Y-m-d')) }}">
                            @error('effective_to')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">References</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="reference_number" class="form-label">Reference Number</label>
                        <input type="text" class="form-control @error('reference_number') is-invalid @enderror" 
                               id="reference_number" name="reference_number" value="{{ old('reference_number', $officialFee->reference_number) }}">
                        @error('reference_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="source_url" class="form-label">Source URL</label>
                        <input type="url" class="form-control @error('source_url') is-invalid @enderror" 
                               id="source_url" name="source_url" value="{{ old('source_url', $officialFee->source_url) }}">
                        @error('source_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Status</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-select @error('status') is-invalid @enderror" 
                                id="status" name="status" required>
                            <option value="draft" {{ old('status', $officialFee->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="active" {{ old('status', $officialFee->status) == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="archived" {{ old('status', $officialFee->status) == 'archived' ? 'selected' : '' }}>Archived</option>
                            <option value="superseded" {{ old('status', $officialFee->status) == 'superseded' ? 'selected' : '' }}>Superseded</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Update Reason</h5>
                </div>
                <div class="card-body">
                    <textarea class="form-control" name="update_reason" rows="3" placeholder="Describe why you're making these changes...">{{ old('update_reason') }}</textarea>
                    <small class="text-muted">Will be logged in audit trail</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> Update Official Fee
                </button>
                <a href="{{ route('feemanagement.official-fees.show', $officialFee->id) }}" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> Cancel
                </a>
            </div>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    let exchangeRates = {};
    
    // Initialize Select2 on all select elements with Bootstrap 5 theme
    $('#fee_type_id').select2({
        theme: 'bootstrap-5',
        placeholder: 'Select Procedure',
        allowClear: true,
        width: '100%'
    });
    
    $('#country_id').select2({
        theme: 'bootstrap-5',
        placeholder: 'Select Country',
        allowClear: true,
        width: '100%'
    });
    
    // Initialize currency dropdown
    const $currency = $('#currency').select2({
        theme: 'bootstrap-5',
        placeholder: 'Loading currencies...',
        allowClear: false,
        width: '100%'
    });

    // Fetch currencies from API
    function loadCurrencies() {
        const currentCurrency = '{{ $officialFee->currency }}';
        
        $.ajax({
            url: '{{ route("feemanagement.official-fees.fetch-currencies") }}',
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    exchangeRates = response.rates;
                    
                    // Clear and rebuild options
                    $currency.empty().append('<option value="">Select Currency</option>');
                    $.each(response.currencies, function(code, name) {
                        $currency.append(new Option(code, code));
                    });
                    
                    // Set current value
                    $currency.val(currentCurrency).trigger('change');
                    
                    console.log('✅ Loaded ' + Object.keys(response.currencies).length + ' currencies from API');
                }
            },
            error: function() {
                console.error('❌ Failed to fetch currencies');
            }
        });
    }
    
    loadCurrencies();

    // Auto-update exchange rate when currency changes
    $('#currency').on('change', function() {
        const selectedCurrency = $(this).val();
        
        if (selectedCurrency === 'SAR') {
            $('#exchange_rate').val('1.00000000');
        } else if (exchangeRates[selectedCurrency]) {
            const usdToSar = exchangeRates['SAR'] || 3.75;
            const usdToCurrency = exchangeRates[selectedCurrency] || 1;
            const currencyToSar = usdToSar / usdToCurrency;
            $('#exchange_rate').val(currencyToSar.toFixed(8));
        }
    });
});
</script>
@endsection
