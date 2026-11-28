@extends('feemanagement::layouts.master')

@section('title', 'Edit Attorney Fee')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-briefcase"></i> Edit Attorney Fee</h2>
            <p class="text-muted mb-0">Update attorney fee: {{ $attorneyFee->feeType->name }}</p>
        </div>
        <div>
            <a href="{{ route('feemanagement.attorney-fees.show', $attorneyFee->id) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<form action="{{ route('feemanagement.attorney-fees.update', $attorneyFee->id) }}" method="POST">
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
                                <option value="">Select Procedure</option>
                                @foreach($feeTypes as $type)
                                    <option value="{{ $type->id }}" {{ old('fee_type_id', $attorneyFee->fee_type_id) == $type->id ? 'selected' : '' }}>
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
                                <option value="">Select Country</option>
                                @foreach($countries as $country)
                                    <option value="{{ $country->id }}" {{ old('country_id', $attorneyFee->country_id) == $country->id ? 'selected' : '' }}>
                                        {{ $country->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('country_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" name="description" rows="3">{{ old('description', $attorneyFee->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Pricing Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="service_tier" class="form-label">Service Tier</label>
                            <select class="form-select @error('service_tier') is-invalid @enderror" 
                                    id="service_tier" name="service_tier">
                                <option value="">Select Tier (Optional)</option>
                                <option value="Standard" {{ old('service_tier', $attorneyFee->service_tier) == 'Standard' ? 'selected' : '' }}>Standard</option>
                                <option value="Premium" {{ old('service_tier', $attorneyFee->service_tier) == 'Premium' ? 'selected' : '' }}>Premium</option>
                                <option value="Express" {{ old('service_tier', $attorneyFee->service_tier) == 'Express' ? 'selected' : '' }}>Express</option>
                                <option value="Custom" {{ old('service_tier', $attorneyFee->service_tier) == 'Custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                            @error('service_tier')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="pricing_model" class="form-label">Pricing Model <span class="text-danger">*</span></label>
                            <select class="form-select @error('pricing_model') is-invalid @enderror" 
                                    id="pricing_model" name="pricing_model" required>
                                <option value="fixed" {{ old('pricing_model', $attorneyFee->pricing_model) == 'fixed' ? 'selected' : '' }}>Fixed Price</option>
                                <option value="hourly" {{ old('pricing_model', $attorneyFee->pricing_model) == 'hourly' ? 'selected' : '' }}>Hourly Rate</option>
                                <option value="percentage" {{ old('pricing_model', $attorneyFee->pricing_model) == 'percentage' ? 'selected' : '' }}>Percentage-Based</option>
                                <option value="tiered" {{ old('pricing_model', $attorneyFee->pricing_model) == 'tiered' ? 'selected' : '' }}>Tiered Pricing</option>
                                <option value="custom" {{ old('pricing_model', $attorneyFee->pricing_model) == 'custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                            @error('pricing_model')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="base_amount" class="form-label">Base Amount <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control @error('base_amount') is-invalid @enderror" 
                                   id="base_amount" name="base_amount" value="{{ old('base_amount', $attorneyFee->base_amount) }}" required>
                            @error('base_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="currency" class="form-label">Currency <span class="text-danger">*</span></label>
                            <select class="form-select @error('currency') is-invalid @enderror" 
                                    id="currency" name="currency" required>
                                @foreach($currencies as $code => $name)
                                    <option value="{{ $code }}" {{ old('currency', $attorneyFee->currency) == $code ? 'selected' : '' }}>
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
                                   id="exchange_rate" name="exchange_rate" value="{{ old('exchange_rate', $attorneyFee->exchange_rate) }}" required>
                            @error('exchange_rate')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="minimum_amount" class="form-label">Minimum Amount</label>
                            <input type="number" step="0.01" class="form-control @error('minimum_amount') is-invalid @enderror" 
                                   id="minimum_amount" name="minimum_amount" value="{{ old('minimum_amount', $attorneyFee->minimum_amount) }}">
                            @error('minimum_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="maximum_amount" class="form-label">Maximum Amount</label>
                            <input type="number" step="0.01" class="form-control @error('maximum_amount') is-invalid @enderror" 
                                   id="maximum_amount" name="maximum_amount" value="{{ old('maximum_amount', $attorneyFee->maximum_amount) }}">
                            @error('maximum_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div id="hourly-fields" style="display: none;">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="hourly_rate" class="form-label">Hourly Rate</label>
                                <input type="number" step="0.01" class="form-control @error('hourly_rate') is-invalid @enderror" 
                                       id="hourly_rate" name="hourly_rate" value="{{ old('hourly_rate', $attorneyFee->hourly_rate) }}">
                                @error('hourly_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="estimated_hours" class="form-label">Estimated Hours</label>
                                <input type="number" class="form-control @error('estimated_hours') is-invalid @enderror" 
                                       id="estimated_hours" name="estimated_hours" value="{{ old('estimated_hours', $attorneyFee->estimated_hours) }}">
                                @error('estimated_hours')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div id="percentage-fields" style="display: none;">
                        <div class="mb-3">
                            <label for="percentage_rate" class="form-label">Percentage Rate (%)</label>
                            <input type="number" step="0.01" class="form-control @error('percentage_rate') is-invalid @enderror" 
                                   id="percentage_rate" name="percentage_rate" value="{{ old('percentage_rate', $attorneyFee->percentage_rate) }}">
                            @error('percentage_rate')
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
                                   id="effective_from" name="effective_from" value="{{ old('effective_from', $attorneyFee->effective_from->format('Y-m-d')) }}" required>
                            @error('effective_from')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="effective_to" class="form-label">Effective To</label>
                            <input type="date" class="form-control @error('effective_to') is-invalid @enderror" 
                                   id="effective_to" name="effective_to" value="{{ old('effective_to', $attorneyFee->effective_to?->format('Y-m-d')) }}">
                            @error('effective_to')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Terms & Conditions</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="terms_and_conditions" class="form-label">Terms & Conditions</label>
                        <textarea class="form-control @error('terms_and_conditions') is-invalid @enderror" 
                                  id="terms_and_conditions" name="terms_and_conditions" rows="4">{{ old('terms_and_conditions', $attorneyFee->terms_and_conditions) }}</textarea>
                        @error('terms_and_conditions')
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
                            <option value="draft" {{ old('status', $attorneyFee->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="active" {{ old('status', $attorneyFee->status) == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="archived" {{ old('status', $attorneyFee->status) == 'archived' ? 'selected' : '' }}>Archived</option>
                            <option value="superseded" {{ old('status', $attorneyFee->status) == 'superseded' ? 'selected' : '' }}>Superseded</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="requires_client_approval" 
                               name="requires_client_approval" value="1" 
                               {{ old('requires_client_approval', $attorneyFee->requires_client_approval) ? 'checked' : '' }}>
                        <label class="form-check-label" for="requires_client_approval">
                            Requires Client Approval
                        </label>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_negotiable" 
                               name="is_negotiable" value="1" 
                               {{ old('is_negotiable', $attorneyFee->is_negotiable) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_negotiable">
                            Negotiable
                        </label>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Update Reason</h5>
                </div>
                <div class="card-body">
                    <textarea class="form-control" name="update_reason" rows="3" placeholder="Optional: Describe why you're making these changes...">{{ old('update_reason') }}</textarea>
                    <small class="text-muted">This will be logged in the audit trail</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> Update Attorney Fee
                </button>
                <a href="{{ route('feemanagement.attorney-fees.show', $attorneyFee->id) }}" class="btn btn-secondary">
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
    
    $('#pricing_model').select2({
        theme: 'bootstrap-5',
        placeholder: 'Select Pricing Model',
        allowClear: false,
        width: '100%'
    });

    // Fetch currencies from API
    function loadCurrencies() {
        const currentCurrency = '{{ $attorneyFee->currency }}';
        
        $.ajax({
            url: '{{ route("feemanagement.attorney-fees.fetch-currencies") }}',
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

    function togglePricingFields() {
        const model = $('#pricing_model').val();
        
        $('#hourly-fields').hide();
        $('#percentage-fields').hide();
        
        if (model === 'hourly') {
            $('#hourly-fields').show();
        } else if (model === 'percentage') {
            $('#percentage-fields').show();
        }
    }
    
    $('#pricing_model').on('change', togglePricingFields);
    togglePricingFields();
    
    $('#currency').on('change', function() {
        if ($(this).val() === 'SAR') {
            $('#exchange_rate').val('1.00000000');
        }
    });
});
</script>
@endsection
