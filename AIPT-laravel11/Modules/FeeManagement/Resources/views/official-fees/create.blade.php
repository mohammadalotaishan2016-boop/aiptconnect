@extends('feemanagement::layouts.master')

@section('title', 'Create Official Fee')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-bank"></i> Create Official Fee</h2>
            <p class="text-muted mb-0">Add a new government/official body fee</p>
        </div>
        <div>
            <a href="{{ route('feemanagement.official-fees.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
</div>

<form action="{{ route('feemanagement.official-fees.store') }}" method="POST">
    @csrf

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

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="official_body" class="form-label">Official Body</label>
                            <input type="text" class="form-control @error('official_body') is-invalid @enderror" 
                                   id="official_body" name="official_body" value="{{ old('official_body') }}" 
                                   placeholder="e.g., USPTO, SAIP, EPO">
                            @error('official_body')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Name of the government/official organization</small>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="jurisdiction" class="form-label">Jurisdiction</label>
                            <input type="text" class="form-control @error('jurisdiction') is-invalid @enderror" 
                                   id="jurisdiction" name="jurisdiction" value="{{ old('jurisdiction') }}" 
                                   placeholder="e.g., Federal, State, Province">
                            @error('jurisdiction')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control @error('notes') is-invalid @enderror" 
                                  id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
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
                            <small class="text-muted">Rate to SAR</small>
                        </div>
                    </div>
<div class="alert alert-info mb-0">
                        <i class="bi bi-calculator"></i> <strong>Amount in USD:</strong>
                        <span id="usd-amount">0.00 USD</span>
                    </div>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-calculator"></i> <strong>Amount in SAR:</strong>
                        <span id="sar-amount">0.00 SAR</span>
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
                            <small class="text-muted">Leave empty for no expiration</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">Reference Information</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="reference_number" class="form-label">Reference Number</label>
                        <input type="text" class="form-control @error('reference_number') is-invalid @enderror" 
                               id="reference_number" name="reference_number" value="{{ old('reference_number') }}" 
                               placeholder="e.g., Gazette number, regulation ID">
                        @error('reference_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="source_url" class="form-label">Source URL</label>
                        <input type="url" class="form-control @error('source_url') is-invalid @enderror" 
                               id="source_url" name="source_url" value="{{ old('source_url') }}" 
                               placeholder="https://...">
                        @error('source_url')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Link to official source/gazette</small>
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
                            <option value="draft" {{ old('status', 'draft') == 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="archived" {{ old('status') == 'archived' ? 'selected' : '' }}>Archived</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Draft fees require approval</small>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Quick Guide</h5>
                </div>
                <div class="card-body">
                    <p class="small mb-2"><strong>Official Fees are:</strong></p>
                    <ul class="small mb-0">
                        <li>Fees paid to government bodies</li>
                        <li>Patent office filing fees</li>
                        <li>Trademark registration fees</li>
                        <li>Renewal and maintenance fees</li>
                        <li>Search and examination fees</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> Create Official Fee
                </button>
                <a href="{{ route('feemanagement.official-fees.index') }}" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> Cancel
                </a>
            </div>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
    /*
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

    // Fetch currencies from API
    function loadCurrencies() {
        $.ajax({
            url: '{{ route("feemanagement.official-fees.fetch-currencies") }}',
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    // Store exchange rates
                    exchangeRates = response.rates;
                    
                    // Clear existing options except the first placeholder
                    $currency.empty().append('<option value="">Select Currency</option>');
                    
                    // Add currency options
                    $.each(response.currencies, function(code, name) {
                        $currency.append(new Option(code, code));
                    });
                    
                    // Set default to SAR if available
                    if (response.currencies.SAR) {
                        $currency.val('SAR').trigger('change');
                    }
                    
                    // Update placeholder
                    $currency.data('select2').$container.find('.select2-selection__placeholder').text('Select Currency');
                    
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

    function calculateSAR() {
        const amount = parseFloat($('#base_amount').val()) || 0;
        const rate = parseFloat($('#exchange_rate').val()) || 1;
        const sar = amount * rate;
        $('#sar-amount').text(sar.toFixed(2) + ' SAR');
    }
    
    $('#base_amount, #exchange_rate').on('input', calculateSAR);
    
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
        
        calculateSAR();
    });
    
    calculateSAR();
});*/


$(document).ready(function () {

    let exchangeRates = {};

    // =========================
    // Select2
    // =========================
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

    const $currency = $('#currency').select2({
        theme: 'bootstrap-5',
        placeholder: 'Loading currencies...',
        allowClear: false,
        width: '100%'
    });

    // =========================
    // Calculate SAR + USD
    // =========================
    function calculateCurrencies() {

        const amount = parseFloat($('#base_amount').val()) || 0;

        // Currency -> SAR
        const exchangeRate = parseFloat($('#exchange_rate').val()) || 1;

        const sarAmount = amount * exchangeRate;

        // SAR -> USD
        // 1 USD = 3.75 SAR تقريبًا
        const usdAmount = sarAmount / 3.75;

        $('#sar-amount').text(sarAmount.toFixed(2) + ' SAR');

        $('#usd-amount').text(usdAmount.toFixed(2) + ' USD');
    }

    // =========================
    // Load currencies
    // =========================
    function loadCurrencies() {

        $.ajax({
            url: '{{ route("feemanagement.official-fees.fetch-currencies") }}',
            type: 'GET',

            success: function (response) {

                if (response.success) {

                    exchangeRates = response.rates || {};

                    $currency.empty();

                    $.each(response.currencies, function (code, name) {

                        $currency.append(
                            new Option(code, code)
                        );
                    });

                    if (response.currencies.SAR) {
                        $currency.val('SAR').trigger('change');
                    }

                    console.log('Currencies Loaded');

                } else {

                    loadFallbackCurrencies();
                }
            },

            error: function () {

                loadFallbackCurrencies();
            }
        });
    }

    // =========================
    // Fallback
    // =========================
    function loadFallbackCurrencies() {

        const fallback = @json($currencies);

        $currency.empty();

        $.each(fallback, function (code, name) {

            $currency.append(
                new Option(name, code)
            );
        });

        $currency.val('SAR').trigger('change');
    }

    // =========================
    // Currency Change
    // =========================
    $('#currency').on('change', function () {

        const selectedCurrency = $(this).val();

        if (!selectedCurrency) {
            return;
        }

        // SAR
        if (selectedCurrency === 'SAR') {

            $('#exchange_rate').val('1.00000000');

        } else if (exchangeRates[selectedCurrency]) {

            // API rates based on USD
            const usdToSar = exchangeRates['SAR'] || 3.75;

            const usdToCurrency = exchangeRates[selectedCurrency];

            // Currency -> SAR
            const currencyToSar = usdToSar / usdToCurrency;

            $('#exchange_rate').val(
                currencyToSar.toFixed(8)
            );
        }

        calculateCurrencies();
    });

    // =========================
    // Recalculate on input
    // =========================
    $('#base_amount, #exchange_rate').on('input', function () {

        calculateCurrencies();
    });

    // =========================
    // Init
    // =========================
    loadCurrencies();

    calculateCurrencies();

});

</script>
@endsection
