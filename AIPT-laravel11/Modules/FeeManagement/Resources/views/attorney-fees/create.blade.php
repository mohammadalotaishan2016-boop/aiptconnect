@extends('feemanagement::layouts.master')

@section('title', 'Create Attorney Fee')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-briefcase"></i> Create Attorney Fee</h2>
            <p class="text-muted mb-0">Add a new attorney/internal service fee</p>
        </div>
        <div>
            <a href="{{ route('feemanagement.attorney-fees.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
</div>

<form action="{{ route('feemanagement.attorney-fees.store') }}" method="POST">
    @csrf

    <div class="row">
        <div class="col-md-8">
            <!-- Basic Information -->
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
                                    <option value="{{ $type->id }}" {{ old('fee_type_id') == $type->id ? 'selected' : '' }}>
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
                                    <option value="{{ $country->id }}" {{ old('country_id') == $country->id ? 'selected' : '' }}>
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
                                  id="description" name="description" rows="3">{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Pricing Information -->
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
                                <option value="Standard" {{ old('service_tier') == 'Standard' ? 'selected' : '' }}>Standard</option>
                                <option value="Premium" {{ old('service_tier') == 'Premium' ? 'selected' : '' }}>Premium</option>
                                <option value="Express" {{ old('service_tier') == 'Express' ? 'selected' : '' }}>Express</option>
                                <option value="Custom" {{ old('service_tier') == 'Custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                            @error('service_tier')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="pricing_model" class="form-label">Pricing Model <span class="text-danger">*</span></label>
                            <select class="form-select @error('pricing_model') is-invalid @enderror" 
                                    id="pricing_model" name="pricing_model" required>
                                <option value="">Select Pricing Model</option>
                                <option value="fixed" {{ old('pricing_model', 'fixed') == 'fixed' ? 'selected' : '' }}>Fixed Price</option>
                                <option value="hourly" {{ old('pricing_model') == 'hourly' ? 'selected' : '' }}>Hourly Rate</option>
                                <option value="percentage" {{ old('pricing_model') == 'percentage' ? 'selected' : '' }}>Percentage-Based</option>
                                <option value="tiered" {{ old('pricing_model') == 'tiered' ? 'selected' : '' }}>Tiered Pricing</option>
                                <option value="custom" {{ old('pricing_model') == 'custom' ? 'selected' : '' }}>Custom</option>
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
                                   id="base_amount" name="base_amount" value="{{ old('base_amount') }}" required>
                            @error('base_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="currency" class="form-label">Currency <span class="text-danger">*</span></label>
                            <select class="form-select @error('currency') is-invalid @enderror" 
                                    id="currency" name="currency" required>
                                @foreach($currencies as $code => $name)
                                    <option value="{{ $code }}" {{ old('currency', 'SAR') == $code ? 'selected' : '' }}>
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
                                   id="exchange_rate" name="exchange_rate" value="{{ old('exchange_rate', '1.00000000') }}" required>
                            @error('exchange_rate')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Rate to SAR (1.0 for SAR)</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="minimum_amount" class="form-label">Minimum Amount</label>
                            <input type="number" step="0.01" class="form-control @error('minimum_amount') is-invalid @enderror" 
                                   id="minimum_amount" name="minimum_amount" value="{{ old('minimum_amount') }}">
                            @error('minimum_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="maximum_amount" class="form-label">Maximum Amount</label>
                            <input type="number" step="0.01" class="form-control @error('maximum_amount') is-invalid @enderror" 
                                   id="maximum_amount" name="maximum_amount" value="{{ old('maximum_amount') }}">
                            @error('maximum_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Hourly Pricing Fields -->
                    <div id="hourly-fields" style="display: none;">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="hourly_rate" class="form-label">Hourly Rate</label>
                                <input type="number" step="0.01" class="form-control @error('hourly_rate') is-invalid @enderror" 
                                       id="hourly_rate" name="hourly_rate" value="{{ old('hourly_rate') }}">
                                @error('hourly_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="estimated_hours" class="form-label">Estimated Hours</label>
                                <input type="number" class="form-control @error('estimated_hours') is-invalid @enderror" 
                                       id="estimated_hours" name="estimated_hours" value="{{ old('estimated_hours') }}">
                                @error('estimated_hours')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Percentage Pricing Fields -->
                    <div id="percentage-fields" style="display: none;">
                        <div class="mb-3">
                            <label for="percentage_rate" class="form-label">Percentage Rate (%)</label>
                            <input type="number" step="0.01" class="form-control @error('percentage_rate') is-invalid @enderror" 
                                   id="percentage_rate" name="percentage_rate" value="{{ old('percentage_rate') }}">
                            @error('percentage_rate')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Validity Period -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Validity Period</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="effective_from" class="form-label">Effective From <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('effective_from') is-invalid @enderror" 
                                   id="effective_from" name="effective_from" value="{{ old('effective_from', now()->format('Y-m-d')) }}" required>
                            @error('effective_from')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="effective_to" class="form-label">Effective To</label>
                            <input type="date" class="form-control @error('effective_to') is-invalid @enderror" 
                                   id="effective_to" name="effective_to" value="{{ old('effective_to') }}">
                            @error('effective_to')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Leave empty for no end date</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Terms & Conditions -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Terms & Conditions</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="terms_and_conditions" class="form-label">Terms & Conditions</label>
                        <textarea class="form-control @error('terms_and_conditions') is-invalid @enderror" 
                                  id="terms_and_conditions" name="terms_and_conditions" rows="4">{{ old('terms_and_conditions') }}</textarea>
                        @error('terms_and_conditions')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Status Card -->
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Status</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-select @error('status') is-invalid @enderror" 
                                id="status" name="status" required>
                            <option value="draft" {{ old('status', 'draft') == 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="archived" {{ old('status') == 'archived' ? 'selected' : '' }}>Archived</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Draft fees require approval before use</small>
                    </div>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="requires_client_approval" 
                               name="requires_client_approval" value="1" {{ old('requires_client_approval') ? 'checked' : '' }}>
                        <label class="form-check-label" for="requires_client_approval">
                            Requires Client Approval
                        </label>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_negotiable" 
                               name="is_negotiable" value="1" {{ old('is_negotiable') ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_negotiable">
                            Negotiable
                        </label>
                    </div>
                </div>
            </div>

            <!-- Quick Info -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Quick Guide</h5>
                </div>
                <div class="card-body">
                    <p class="small mb-2"><strong>Pricing Models:</strong></p>
                    <ul class="small">
                        <li><strong>Fixed:</strong> One-time flat fee</li>
                        <li><strong>Hourly:</strong> Rate × hours worked</li>
                        <li><strong>Percentage:</strong> % of transaction value</li>
                        <li><strong>Tiered:</strong> Different rates for ranges</li>
                        <li><strong>Custom:</strong> Special arrangement</li>
                    </ul>
                    <p class="small mb-0"><strong>Service Tiers:</strong></p>
                    <ul class="small mb-0">
                        <li><strong>Standard:</strong> Regular service</li>
                        <li><strong>Premium:</strong> Enhanced service</li>
                        <li><strong>Express:</strong> Rush service</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> Create Attorney Fee
                </button>
                <a href="{{ route('feemanagement.attorney-fees.index') }}" class="btn btn-secondary">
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
    
    // Initialize currency dropdown (will be populated dynamically)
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
        $.ajax({
            url: '{{ route("feemanagement.attorney-fees.fetch-currencies") }}',
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    // Store exchange rates
                    exchangeRates = response.rates;
                    
                    // Clear existing options
                    $currency.empty().append('<option value="">Select Currency</option>');
                    
                    // Add currency options
                    $.each(response.currencies, function(code, name) {
                        $currency.append(new Option(code, code));
                    });
                    
                    // Set default to SAR
                    if (response.currencies.SAR) {
                        $currency.val('SAR').trigger('change');
                    }
                    
                    console.log('✅ Loaded ' + Object.keys(response.currencies).length + ' currencies from API');
                } else {
                    console.warn('⚠️ API failed, using fallback currencies');
                    loadFallbackCurrencies();
                }
            },
            error: function() {
                console.error('❌ Failed to fetch currencies, using fallback');
                loadFallbackCurrencies();
            }
        });
    }
    
    // Fallback currencies if API fails
    function loadFallbackCurrencies() {
        const fallback = @json($currencies);
        $currency.empty().append('<option value="">Select Currency</option>');
        $.each(fallback, function(code, name) {
            $currency.append(new Option(name, code));
        });
        $currency.val('SAR').trigger('change');
    }
    
    // Load currencies on page load
    loadCurrencies();
    
    // Auto-update exchange rate when currency changes
    $('#currency').on('change', function() {
        const selectedCurrency = $(this).val();
        
        if (selectedCurrency === 'SAR') {
            $('#exchange_rate').val('1.00000000');
        } else if (exchangeRates[selectedCurrency]) {
            // Calculate rate from USD base
            const usdToSar = exchangeRates['SAR'] || 3.75;
            const usdToCurrency = exchangeRates[selectedCurrency] || 1;
            const currencyToSar = usdToSar / usdToCurrency;
            $('#exchange_rate').val(currencyToSar.toFixed(8));
        }
    });

    // Show/hide pricing model specific fields
    $('#pricing_model').on('change', function() {
        const model = $(this).val();
        
        $('#hourly-fields').hide();
        $('#percentage-fields').hide();
        
        if (model === 'hourly') {
            $('#hourly-fields').show();
        } else if (model === 'percentage') {
            $('#percentage-fields').show();
        }
    });
    
    // Trigger on page load
    $('#pricing_model').trigger('change');
    
    // Auto-calculate exchange rate info
    $('#currency').on('change', function() {
        const currency = $(this).val();
        if (currency === 'SAR') {
            $('#exchange_rate').val('1.00000000');
        }
    });
});
</script>
@endsection
