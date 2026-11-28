@extends('patent::layouts.master')

@section('title', __('Create Transaction') . ' - ' . $patent->application_title)

@section('content')
<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">{{ __('Create New Transaction') }}</h5>
                        <small class="text-muted">Patent: {{ $patent->application_title }}</small>
                    </div>
                    <a href="{{ route('patent.transactions.index', $patent->id) }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> {{ __('Back to Transactions') }}
                    </a>
                </div>

                <div class="card-body">
                    <form method="POST" action="{{ route('patent.transactions.store', $patent->id) }}">
                        @csrf

                        <div class="row">
                            <!-- Transaction Type -->
                            <div class="col-md-6 mb-3">
                                <label for="transaction_type_id" class="form-label">{{ __('Transaction Type') }} <span class="text-danger">*</span></label>
                                <select name="transaction_type_id" id="transaction_type_id" class="form-select select2 @error('transaction_type_id') is-invalid @enderror" required>
                                    <option value="">{{ __('-- Select Transaction Type --') }}</option>
                                    @foreach($transactionTypes as $type)
                                        <option value="{{ $type->id }}" {{ old('transaction_type_id', $prefilled['transaction_type_id'] ?? '') == $type->id ? 'selected' : '' }}>
                                            {{ $type->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('transaction_type_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        @php
                            $canManageClient = ($isPTManager ?? false) || (auth()->check() && (auth()->user()->hasRole('system_admin') || auth()->user()->hasRole('System Admin') || auth()->user()->role_id == 1));
                        @endphp
                        @if($canManageClient)
                        <div class="row">
                            <!-- Client Selection (PT Manager & System Admin Only) -->
                            <div class="col-md-6 mb-3">
                                <label for="target_id" class="form-label">{{ __('Client') }} <span class="text-danger">*</span></label>
                                <select name="target_id" id="target_id" class="form-select select2 @error('target_id') is-invalid @enderror" required>
                                    <option value="">{{ __('-- Select Client --') }}</option>
                                    @foreach($clients as $client)
                                        <option value="{{ $client->id }}" {{ old('target_id') == $client->id ? 'selected' : '' }}>
                                            {{ $client->client_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Select which client this transaction belongs to (PT Manager & System Admin only)</small>
                                <input type="hidden" name="target_type" value="clients">
                                @error('target_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Sub-Application (Country Detail) Selection (PT Manager & System Admin Only) -->
                            <div class="col-md-6 mb-3">
                                <label for="country_detail_id" class="form-label">Sub-Application (Country) <span class="text-danger">*</span></label>
                                <select name="country_detail_id" id="country_detail_id" class="form-select select2 @error('country_detail_id') is-invalid @enderror" required>
                                    <option value="">-- Select Sub-Application --</option>
                                    @foreach($subApplications as $subApp)
                                        <option value="{{ $subApp->id }}" 
                                                data-country="{{ $subApp->country_name }}"
                                                data-filing="{{ $subApp->filing_no }}"
                                                {{ old('country_detail_id', $prefilled['country_detail_id'] ?? '') == $subApp->id ? 'selected' : '' }}>
                                            {{ $subApp->country_name }} 
                                            @if($subApp->filing_no)
                                                ({{ $subApp->filing_no }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Select the country sub-application for this transaction (PT Manager & System Admin only)</small>
                                @error('country_detail_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        @else
                        <!-- Hidden fields for non-PT Managers/System Admins (can be set later by PT Manager/System Admin) -->
                        <input type="hidden" name="target_type" value="clients">
                        <input type="hidden" name="target_id" value="">
                        <input type="hidden" name="country_detail_id" value="{{ $prefilled['country_detail_id'] ?? '' }}">
                        @endif

                        <div class="row">
                            <!-- AIPT Reference -->
                            <div class="col-md-4 mb-3">
                                <label for="aipt_ref" class="form-label">{{ __('AIPT Reference') }} <span class="text-danger">*</span></label>
                                <select name="aipt_ref" id="aipt_ref" class="form-select select2 @error('aipt_ref') is-invalid @enderror" required>
                                    <option value="">-- Select AIPT Reference --</option>
                                    @foreach($subApplications as $subApp)
                                        @php
                                            // Use country detail's AIPT ref if available, otherwise use main patent's
                                            $aiptRef = $subApp->aipt_ref ?? $patent->aipt_ref ?? '';
                                        @endphp
                                        @if($aiptRef)
                                            <option value="{{ $aiptRef }}" 
                                                    data-filing-no="{{ $subApp->filing_no ?? '' }}"
                                                    data-country="{{ $subApp->country_name }}"
                                                    data-country-detail-id="{{ $subApp->id }}"
                                                    {{ old('aipt_ref') == $aiptRef && $loop->first ? 'selected' : '' }}>
                                                {{ $aiptRef }}
                                                @if($subApp->filing_no)
                                                    - {{ $subApp->filing_no }} ({{ $subApp->country_name }})
                                                @else
                                                    - {{ $subApp->country_name }}
                                                @endif
                                            </option>
                                        @endif
                                    @endforeach
                                    @if($subApplications->isEmpty() && $patent->aipt_ref)
                                        <option value="{{ $patent->aipt_ref }}" {{ old('aipt_ref', $patent->aipt_ref) == $patent->aipt_ref ? 'selected' : '' }}>
                                            {{ $patent->aipt_ref }}
                                        </option>
                                    @endif
                                    @if(!$patent->aipt_ref && $subApplications->isEmpty())
                                        <option value="">{{ __('No AIPT Reference Available') }}</option>
                                    @endif
                                </select>
                                <small class="form-text text-muted">Select AIPT Reference (will sync with Filing No and Country)</small>
                                @error('aipt_ref')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Filing No (from subrequests) -->
                            <div class="col-md-4 mb-3">
                                <label for="filing_no" class="form-label">{{ __('Filing No') }}</label>
                                <select name="filing_no" id="filing_no" class="form-select select2 @error('filing_no') is-invalid @enderror">
                                    <option value="">-- Select Filing No --</option>
                                    @foreach($filingNumbers as $filing)
                                        <option value="{{ $filing['filing_no'] }}" 
                                                data-aipt-ref="{{ $filing['aipt_ref'] }}"
                                                data-country="{{ $filing['country_name'] }}"
                                                data-country-detail-id="{{ $filing['country_detail_id'] }}"
                                                {{ old('filing_no', $prefilled['filing_no'] ?? '') == $filing['filing_no'] ? 'selected' : '' }}>
                                            {{ $filing['filing_no'] }} ({{ $filing['country_name'] }})
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Select filing number (will sync with AIPT Reference and Country)</small>
                                @error('filing_no')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Country (from sub-applications) -->
                            <div class="col-md-4 mb-3">
                                <label for="country" class="form-label">{{ __('Country') }}</label>
                                <select name="country" id="country" class="form-select select2 @error('country') is-invalid @enderror">
                                    <option value="">{{ __('-- Select Country --') }}</option>
                                    @foreach($subApplications as $subApp)
                                        @php
                                            // Use country detail's AIPT ref if available, otherwise use main patent's
                                            $aiptRef = $subApp->aipt_ref ?? $patent->aipt_ref ?? '';
                                        @endphp
                                        <option value="{{ $subApp->country_name }}" 
                                                data-aipt-ref="{{ $aiptRef }}"
                                                data-filing-no="{{ $subApp->filing_no ?? '' }}"
                                                data-country-detail-id="{{ $subApp->id }}"
                                                {{ old('country', $prefilled['country'] ?? '') == $subApp->country_name ? 'selected' : '' }}>
                                            {{ $subApp->country_name }}
                                            @if($subApp->filing_no)
                                                ({{ $subApp->filing_no }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Select country (will sync with AIPT Reference and Filing No)</small>
                                @error('country')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Amount -->
                            <div class="col-md-4 mb-3">
                                <label for="amount" class="form-label">{{ __('Amount') }} <span class="text-danger">*</span></label>
                                <input type="number" name="amount" id="amount" step="0.01" min="0" 
                                       class="form-control @error('amount') is-invalid @enderror" 
                                       value="{{ old('amount') }}" required>
                                @error('amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Currency -->
                            <div class="col-md-4 mb-3">
                                <label for="currency" class="form-label">{{ __('Currency') }} <span class="text-danger">*</span></label>
                                <select name="currency" id="currency" class="form-select @error('currency') is-invalid @enderror" required onchange="updateExchangeRate()">
                                    <option value="">-- Select Currency --</option>
                                </select>
                                <small class="form-text text-muted">{{ __('Loading currencies...') }}</small>
                                @error('currency')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Exchange Rate -->
                            <div class="col-md-4 mb-3">
                                <label for="exchange_rate" class="form-label">{{ __('Exchange Rate') }}</label>
                                <input type="number" name="exchange_rate" id="exchange_rate" step="0.00000001" min="0" 
                                       class="form-control @error('exchange_rate') is-invalid @enderror" 
                                       value="{{ old('exchange_rate', '1.00000000') }}" readonly required>
                                <small class="form-text text-muted">Rate to convert to USD (auto-updated when currency changes)</small>
                                <div id="rate-info" class="text-muted small mt-1"></div>
                                @error('exchange_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Amount (USD) - Display only -->
                            <div class="col-md-4 mb-3">
                                <label for="amount_usd_display" class="form-label">{{ __('Amount (USD)') }}</label>
                                <input type="text" id="amount_usd_display" 
                                       class="form-control bg-light" 
                                       value="0.00" readonly>
                                <small class="form-text text-muted">{{ __('Calculated automatically') }}</small>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Transaction Date -->
                            <div class="col-md-4 mb-3">
                                <label for="transaction_date" class="form-label">{{ __('Transaction Date') }}</label>
                                <input type="date" name="transaction_date" id="transaction_date" 
                                       class="form-control @error('transaction_date') is-invalid @enderror" 
                                       value="{{ old('transaction_date') }}">
                                @error('transaction_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Deadline -->
                            <div class="col-md-6 mb-3">
                                <label for="deadline" class="form-label">{{ __('Deadline') }}</label>
                                <input type="date" name="deadline" id="deadline" 
                                       class="form-control @error('deadline') is-invalid @enderror" 
                                       value="{{ old('deadline') }}">
                                @error('deadline')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Payment Method -->
                            <div class="col-md-6 mb-3">
                                <label for="payment_method" class="form-label">{{ __('Payment Method') }}</label>
                                <select name="payment_method" id="payment_method" class="form-select select2 @error('payment_method') is-invalid @enderror">
                                    <option value="">-- Select Payment Method --</option>
                                    <option value="bank_transfer" {{ old('payment_method') == 'bank_transfer' ? 'selected' : '' }}>{{ __('Bank Transfer') }}</option>
                                    <option value="credit_card" {{ old('payment_method') == 'credit_card' ? 'selected' : '' }}>{{ __('Credit Card') }}</option>
                                    <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>{{ __('Cash') }}</option>
                                    <option value="check" {{ old('payment_method') == 'check' ? 'selected' : '' }}>{{ __('Check') }}</option>
                                    <option value="other" {{ old('payment_method') == 'other' ? 'selected' : '' }}>{{ __('Other') }}</option>
                                </select>
                                @error('payment_method')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Transaction Reference -->
                            <div class="col-md-6 mb-3">
                                <label for="transaction_reference" class="form-label">{{ __('Transaction Reference') }}</label>
                                <input type="text" name="transaction_reference" id="transaction_reference" 
                                       class="form-control @error('transaction_reference') is-invalid @enderror" 
                                       value="{{ old('transaction_reference') }}" placeholder="Bank reference, receipt number, etc.">
                                @error('transaction_reference')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Invoice Number -->
                            <div class="col-md-6 mb-3">
                                <label for="invoice_no" class="form-label">{{ __('Invoice Number') }}</label>
                                <input type="text" name="invoice_no" id="invoice_no" 
                                       class="form-control @error('invoice_no') is-invalid @enderror" 
                                       value="{{ old('invoice_no') }}" placeholder="{{ __('Invoice number if available') }}">
                                @error('invoice_no')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="description" class="form-label">{{ __('Description') }}</label>
                            <textarea name="description" id="description" rows="4" 
                                      class="form-control @error('description') is-invalid @enderror" 
                                      placeholder="{{ __('Additional details about this transaction') }}">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Submit Buttons -->
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('patent.transactions.index', $patent->id) }}" class="btn btn-secondary">
                                {{ __('Cancel') }}
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> {{ __('Create Transaction') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let rates = {};

// Fetch currencies on page load
async function fetchCurrencies() {
    try {
        const res = await fetch('{{ route("patent.transactions.currencies") }}');
        const contentType = res.headers.get('content-type');

        // Check if JSON response
        if (!res.ok || !contentType || !contentType.includes('application/json')) {
            const raw = await res.text();
            console.error('Invalid response:', raw);
            alert('Failed to load currencies (invalid response)');
            return;
        }

        const data = await res.json();
        rates = data.rates;

        const currencySelect = document.getElementById('currency');
        currencySelect.innerHTML = '<option value="">Select currency</option>';

        // Currency names mapping
        const currencyNames = {
            'USD': 'US Dollar',
            'EUR': 'Euro',
            'GBP': 'British Pound',
            'EGP': 'Egyptian Pound',
            'AED': 'UAE Dirham',
            'SAR': 'Saudi Riyal',
            'KWD': 'Kuwaiti Dinar',
            'QAR': 'Qatari Riyal',
            'BHD': 'Bahraini Dinar',
            'OMR': 'Omani Rial',
            'JOD': 'Jordanian Dinar',
            'LBP': 'Lebanese Pound',
            'JPY': 'Japanese Yen',
            'CNY': 'Chinese Yuan',
            'INR': 'Indian Rupee',
            'CAD': 'Canadian Dollar',
            'AUD': 'Australian Dollar',
            'CHF': 'Swiss Franc',
            'SEK': 'Swedish Krona',
            'NOK': 'Norwegian Krone',
            'DKK': 'Danish Krone',
            'PLN': 'Polish Zloty',
            'CZK': 'Czech Koruna',
            'HUF': 'Hungarian Forint',
            'RUB': 'Russian Ruble',
            'TRY': 'Turkish Lira',
            'ZAR': 'South African Rand',
            'BRL': 'Brazilian Real',
            'MXN': 'Mexican Peso',
            'KRW': 'South Korean Won',
            'SGD': 'Singapore Dollar',
            'HKD': 'Hong Kong Dollar',
            'NZD': 'New Zealand Dollar',
            'THB': 'Thai Baht',
            'MYR': 'Malaysian Ringgit',
            'IDR': 'Indonesian Rupiah',
            'PHP': 'Philippine Peso',
            'VND': 'Vietnamese Dong'
        };

        for (const [code, rate] of Object.entries(rates)) {
            const option = document.createElement('option');
            option.value = code;
            option.setAttribute('data-rate', rate);
            const name = currencyNames[code] || code;
            option.textContent = `${code} - ${name} (Rate: ${rate.toFixed(4)})`;
            currencySelect.appendChild(option);
        }

        // Hide loading message
        const loadingMsg = currencySelect.parentElement.querySelector('.form-text');
        if (loadingMsg) {
            loadingMsg.style.display = 'none';
        }

        // Set old value if exists
        const oldCurrency = '{{ old("currency", "") }}';
        if (oldCurrency && rates[oldCurrency]) {
            currencySelect.value = oldCurrency;
            updateExchangeRate();
        } else if (rates['USD']) {
            // Default to USD
            currencySelect.value = 'USD';
            updateExchangeRate();
        }

        // Initialize Select2 for currency after populating options
        if (typeof $ !== 'undefined' && $.fn.select2) {
            // Destroy existing select2 if any
            if ($('#currency').hasClass('select2-hidden-accessible')) {
                $('#currency').select2('destroy');
            }
            
            // Initialize currency select2
            $('#currency').select2({
                theme: 'bootstrap-5',
                placeholder: 'Select currency',
                allowClear: true,
                width: '100%',
                dropdownAutoWidth: true
            });
        }

    } catch (error) {
        console.error('Fetch error:', error);
        alert('Failed to fetch currencies (network or CORS error)');
    }
}

// Update exchange rate when currency changes
function updateExchangeRate() {
    const currencySelect = document.getElementById('currency');
    const selectedOption = currencySelect.selectedOptions[0];
    
    if (!selectedOption || !selectedOption.value) {
        return;
    }
    
    const currency = selectedOption.value;
    const rateInfo = document.getElementById('rate-info');
    const exchangeRateField = document.getElementById('exchange_rate');
    
    if (currency === 'USD') {
        exchangeRateField.value = '1.00000000';
        rateInfo.textContent = 'USD is the base currency (rate: 1.0000)';
        convertToUSD();
        return;
    }
    
    const rateFromAPI = parseFloat(selectedOption.getAttribute('data-rate')) || 1;
    
    if (rateFromAPI && rateFromAPI > 0) {
        // API returns: 1 USD = X currency, so we need: 1 currency = 1/X USD
        // Store the inverse rate (how many USD = 1 unit of currency)
        const rate = 1 / rateFromAPI;
        exchangeRateField.value = rate.toFixed(8);
        rateInfo.textContent = `Current rate: 1 ${currency} = ${rate.toFixed(4)} USD`;
        convertToUSD();
    } else {
        rateInfo.textContent = 'Rate not available';
    }
}

// Convert amount to USD
function convertToUSD() {
    const value = parseFloat(document.getElementById('amount').value) || 0;
    const rate = parseFloat(document.getElementById('exchange_rate').value) || 1;
    // Controller uses: amount_usd = amount * exchange_rate
    const usd = value * rate;
    const usdDisplay = document.getElementById('amount_usd_display');
    if (usdDisplay) {
        usdDisplay.value = usd.toFixed(2);
    }
}

// Sync AIPT Reference, Filing No, and Country fields
function syncReferenceFields(sourceField) {
    const aiptRefSelect = document.getElementById('aipt_ref');
    const filingNoSelect = document.getElementById('filing_no');
    const countrySelect = document.getElementById('country');
    
    if (!aiptRefSelect || !filingNoSelect || !countrySelect) return;
    
    let selectedOption = null;
    let targetAiptRef = null;
    let targetFilingNo = null;
    let targetCountry = null;
    
    // Get data from the source field
    if (sourceField === 'aipt_ref') {
        selectedOption = aiptRefSelect.options[aiptRefSelect.selectedIndex];
        if (selectedOption && selectedOption.value) {
            targetFilingNo = selectedOption.getAttribute('data-filing-no');
            targetCountry = selectedOption.getAttribute('data-country');
            targetAiptRef = selectedOption.value;
        }
    } else if (sourceField === 'filing_no') {
        selectedOption = filingNoSelect.options[filingNoSelect.selectedIndex];
        if (selectedOption && selectedOption.value) {
            targetAiptRef = selectedOption.getAttribute('data-aipt-ref');
            targetCountry = selectedOption.getAttribute('data-country');
            targetFilingNo = selectedOption.value;
        }
    } else if (sourceField === 'country') {
        selectedOption = countrySelect.options[countrySelect.selectedIndex];
        if (selectedOption && selectedOption.value) {
            targetAiptRef = selectedOption.getAttribute('data-aipt-ref');
            targetFilingNo = selectedOption.getAttribute('data-filing-no');
            targetCountry = selectedOption.value;
        }
    }
    
    // Prevent infinite loop by checking if we're already syncing
    if (window.syncingFields) return;
    window.syncingFields = true;
    
    // Sync AIPT Reference (find matching option with same filing no and country)
    if (targetAiptRef && sourceField !== 'aipt_ref') {
        for (let i = 0; i < aiptRefSelect.options.length; i++) {
            const option = aiptRefSelect.options[i];
            if (option.value === targetAiptRef) {
                const optionFilingNo = option.getAttribute('data-filing-no');
                const optionCountry = option.getAttribute('data-country');
                // Match both filing no and country if available
                if ((!targetFilingNo || optionFilingNo === targetFilingNo) && 
                    (!targetCountry || optionCountry === targetCountry)) {
                    aiptRefSelect.value = option.value;
                    if ($(aiptRefSelect).hasClass('select2-hidden-accessible')) {
                        $(aiptRefSelect).trigger('change');
                    }
                    break;
                }
            }
        }
    }
    
    // Sync Filing No
    if (targetFilingNo && sourceField !== 'filing_no') {
        for (let i = 0; i < filingNoSelect.options.length; i++) {
            if (filingNoSelect.options[i].value === targetFilingNo) {
                filingNoSelect.value = targetFilingNo;
                if ($(filingNoSelect).hasClass('select2-hidden-accessible')) {
                    $(filingNoSelect).trigger('change');
                }
                break;
            }
        }
    }
    
    // Sync Country
    if (targetCountry && sourceField !== 'country') {
        for (let i = 0; i < countrySelect.options.length; i++) {
            if (countrySelect.options[i].value === targetCountry) {
                countrySelect.value = targetCountry;
                if ($(countrySelect).hasClass('select2-hidden-accessible')) {
                    $(countrySelect).trigger('change');
                }
                break;
            }
        }
    }
    
    window.syncingFields = false;
}

// Auto-populate country when sub-application is selected (PT Manager only)
function updateCountryFromSubApplication() {
    const countryDetailSelect = document.getElementById('country_detail_id');
    const countrySelect = document.getElementById('country');
    
    if (countryDetailSelect && countrySelect) {
        const selectedOption = countryDetailSelect.options[countryDetailSelect.selectedIndex];
        if (selectedOption && selectedOption.value) {
            const countryName = selectedOption.getAttribute('data-country');
            // Set the country dropdown to match the selected sub-application
            if (countryName) {
                // Find and select the matching option in country dropdown
                for (let i = 0; i < countrySelect.options.length; i++) {
                    if (countrySelect.options[i].text.includes(countryName)) {
                        countrySelect.value = countrySelect.options[i].value;
                        // Trigger change event for Select2 if it's initialized
                        if ($(countrySelect).hasClass('select2-hidden-accessible')) {
                            $(countrySelect).trigger('change');
                        }
                        // Sync other fields
                        syncReferenceFields('country');
                        break;
                    }
                }
            }
        }
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Select2 for all select boxes (except currency which will be initialized after currencies load)
    if (typeof $ !== 'undefined' && $.fn.select2) {
        $('.select2').not('#currency').select2({
            theme: 'bootstrap-5',
            placeholder: 'Select an option',
            allowClear: true,
            width: '100%',
            dropdownAutoWidth: true
        });
    }
    
    fetchCurrencies();
    
    // Add event listeners
    const amountField = document.getElementById('amount');
    if (amountField) {
        amountField.addEventListener('input', convertToUSD);
    }
    
    const exchangeRateField = document.getElementById('exchange_rate');
    if (exchangeRateField) {
        exchangeRateField.addEventListener('input', convertToUSD);
    }

    // Initialize Select2 for AIPT Reference, Filing No, and Country
    if (typeof $ !== 'undefined' && $.fn.select2) {
        $('#aipt_ref, #filing_no, #country').select2({
            theme: 'bootstrap-5',
            placeholder: 'Select an option',
            allowClear: true,
            width: '100%',
            dropdownAutoWidth: true
        });
    }

    // Add sync event listeners for AIPT Reference, Filing No, and Country
    const aiptRefSelect = document.getElementById('aipt_ref');
    const filingNoSelect = document.getElementById('filing_no');
    const countrySelect = document.getElementById('country');
    
    if (aiptRefSelect) {
        $('#aipt_ref').on('change', function() {
            if (!window.syncingFields) {
                syncReferenceFields('aipt_ref');
            }
        });
    }
    
    if (filingNoSelect) {
        $('#filing_no').on('change', function() {
            if (!window.syncingFields) {
                syncReferenceFields('filing_no');
            }
        });
    }
    
    if (countrySelect) {
        $('#country').on('change', function() {
            if (!window.syncingFields) {
                syncReferenceFields('country');
            }
        });
    }

    // Auto-populate country when sub-application changes (PT Manager only)
    const countryDetailSelect = document.getElementById('country_detail_id');
    if (countryDetailSelect) {
        countryDetailSelect.addEventListener('change', updateCountryFromSubApplication);
        // Initialize on page load if value is already selected
        updateCountryFromSubApplication();
    }
});
</script>
@endpush
