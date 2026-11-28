@extends('patent::layouts.master')

@section('title', __('Add Annual Fee Deadline'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .af-form-page {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 50%, #f0fdf4 100%);
        min-height: 100vh;
        padding: 1.5rem;
    }

    .af-form-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.08);
        overflow: hidden;
        max-width: 900px;
        margin: 0 auto;
    }

    .af-form-header {
        background: linear-gradient(135deg, #1e3a5f 0%, #3b82f6 100%);
        padding: 2rem;
        color: white;
    }

    .af-form-header h1 {
        font-size: 1.75rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }

    .af-form-body {
        padding: 2rem;
    }

    .af-section {
        margin-bottom: 2rem;
    }

    .af-section-title {
        font-size: 1rem;
        font-weight: 700;
        color: #1e3a5f;
        margin-bottom: 1.25rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .af-form-group {
        margin-bottom: 1.25rem;
    }

    .af-form-group label {
        font-weight: 600;
        color: #374151;
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        display: block;
    }

    .af-form-group label .required {
        color: #dc2626;
    }

    .af-form-group .form-control,
    .af-form-group .form-select {
        border-radius: 10px;
        border: 2px solid #e2e8f0;
        padding: 0.75rem 1rem;
        font-size: 0.95rem;
        transition: all 0.2s ease;
    }

    .af-form-group .form-control:focus,
    .af-form-group .form-select:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .af-preview-card {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border-radius: 16px;
        padding: 1.5rem;
        margin-top: 1.5rem;
    }

    .af-preview-title {
        font-weight: 700;
        color: #1e3a5f;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .af-preview-row {
        display: flex;
        justify-content: space-between;
        padding: 0.5rem 0;
        border-bottom: 1px dashed #e2e8f0;
    }

    .af-preview-row:last-child {
        border-bottom: none;
        font-weight: 700;
        font-size: 1.1rem;
        padding-top: 0.75rem;
        margin-top: 0.5rem;
        border-top: 2px solid #e2e8f0;
    }

    .af-form-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        padding-top: 1.5rem;
        border-top: 1px solid #e2e8f0;
        margin-top: 2rem;
    }

    .af-form-actions .btn {
        border-radius: 12px;
        padding: 0.75rem 2rem;
        font-weight: 600;
    }

    .select2-container--default .select2-selection--single {
        border-radius: 10px !important;
        border: 2px solid #e2e8f0 !important;
        height: 48px !important;
        padding: 0.5rem !important;
    }
</style>
@endpush

@section('content')
<div class="af-form-page">
    <div class="af-form-card">
        <div class="af-form-header">
            <a href="{{ route('patent.annual-fees-management.dashboard') }}" class="text-white text-decoration-none mb-2 d-inline-block">
                <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Dashboard') }}
            </a>
            <h1><i class="fas fa-plus-circle me-2"></i>{{ __('Add Annual Fee Deadline') }}</h1>
            <p class="mb-0 opacity-75">{{ __('Create a new annual fee deadline for tracking') }}</p>
        </div>

        <div class="af-form-body">
            <form action="{{ route('patent.annual-fees-management.store') }}" method="POST" id="annualFeeForm">
                @csrf

                <!-- Patent Selection -->
                <div class="af-section">
                    <h3 class="af-section-title"><i class="fas fa-file-alt"></i> {{ __('Patent Information') }}</h3>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="af-form-group">
                                <label>{{ __('Patent') }} <span class="required">*</span></label>
                                <select name="country_detail_id" id="country_detail_id" class="form-select select2" required>
                                    <option value="">{{ __('Select Filing Number') }}</option>
                                    @foreach($countryDetails as $detail)
                                        <option value="{{ $detail->country_detail_id }}" 
                                                data-patent-id="{{ $detail->patent_id }}"
                                                data-country-id="{{ $detail->country_id }}"
                                                {{ ($selectedCountryDetailId ?? '') == $detail->country_detail_id ? 'selected' : '' }}>
                                            {{ $detail->filing_no }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="patent_id" id="patent_id">
                                @error('patent_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                                @error('country_detail_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="af-form-group">
                                <label>{{ __('Country') }} <span class="required">*</span></label>
                                <select name="country_id" id="country_id" class="form-select select2" required>
                                    <option value="">{{ __('Select Country') }}</option>
                                    @foreach($countries as $country)
                                        <option value="{{ $country->id }}" {{ ($selectedCountryId ?? '') == $country->id ? 'selected' : '' }}>
                                            {{ $country->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('country_id')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Deadline Information -->
                <div class="af-section">
                    <h3 class="af-section-title"><i class="fas fa-calendar-alt"></i> {{ __('Deadline Information') }}</h3>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="af-form-group">
                                <label>{{ __('Fee Year') }} <span class="required">*</span></label>
                                <input type="number" name="fee_year" id="fee_year" class="form-control" min="1" max="25" value="{{ old('fee_year', 1) }}" required>
                                <small class="text-muted">Annuity year (1-20)</small>
                                @error('fee_year')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="af-form-group">
                                <label>{{ __('Due Date') }} <span class="required">*</span></label>
                                <input type="date" name="due_date" id="due_date" class="form-control" value="{{ old('due_date') }}" required>
                                @error('due_date')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="af-form-group">
                                <label>{{ __('Grace Period End') }}</label>
                                <input type="date" name="grace_period_end" id="grace_period_end" class="form-control" value="{{ old('grace_period_end') }}">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fee Information -->
                <div class="af-section">
                    <h3 class="af-section-title"><i class="fas fa-dollar-sign"></i> {{ __('Fee Details') }}</h3>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="af-form-group">
                                <label>{{ __('Official Fee') }} <span class="required">*</span></label>
                                <input type="number" name="official_fee" id="official_fee" class="form-control fee-input" step="0.01" min="0" value="{{ old('official_fee', 0) }}" required>
                                @error('official_fee')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="af-form-group">
                                <label>{{ __('Agent Fee') }}</label>
                                <input type="number" name="agent_fee" id="agent_fee" class="form-control fee-input" step="0.01" min="0" value="{{ old('agent_fee', 0) }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="af-form-group">
                                <label>{{ __('Service Fee') }}</label>
                                <input type="number" name="service_fee" id="service_fee" class="form-control fee-input" step="0.01" min="0" value="{{ old('service_fee', 50) }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="af-form-group">
                                <label>{{ __('Currency') }} <span class="required">*</span></label>
                                <select name="currency" id="currency" class="form-select" required>
                                    @foreach($currencies as $curr)
                                        <option value="{{ $curr }}" {{ old('currency', 'USD') == $curr ? 'selected' : '' }}>{{ $curr }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Fee Preview -->
                    <div class="af-preview-card">
                        <div class="af-preview-title">
                            <i class="fas fa-calculator"></i> {{ __('Fee Calculation Preview') }}
                        </div>
                        <div class="af-preview-row">
                            <span>{{ __('Official Fee') }}</span>
                            <span id="preview_official">$0.00</span>
                        </div>
                        <div class="af-preview-row">
                            <span>{{ __('Agent Fee') }}</span>
                            <span id="preview_agent">$0.00</span>
                        </div>
                        <div class="af-preview-row">
                            <span>{{ __('Service Fee') }}</span>
                            <span id="preview_service">$50.00</span>
                        </div>
                        <div class="af-preview-row">
                            <span>{{ __('Total Amount Due') }}</span>
                            <span id="preview_total">$50.00</span>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="af-section">
                    <h3 class="af-section-title"><i class="fas fa-sticky-note"></i> {{ __('Additional Notes') }}</h3>
                    <div class="af-form-group">
                        <textarea name="notes" class="form-control" rows="3" placeholder="Any additional notes or instructions...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="af-form-actions">
                    <a href="{{ route('patent.annual-fees-management.dashboard') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i> {{ __('Cancel') }}
                    </a>
                    <button type="button" class="btn btn-outline-primary" onclick="autoCalculateFees()">
                        <i class="fas fa-calculator me-1"></i> {{ __('Auto-Calculate') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check me-1"></i> {{ __('Create Deadline') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('.select2').select2({
        placeholder: 'Select...',
        allowClear: true
    });

    // Update patent_id and country_id when country_detail is selected
    $('#country_detail_id').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const patentId = selectedOption.data('patent-id');
        const countryId = selectedOption.data('country-id');
        
        if (patentId) {
            $('#patent_id').val(patentId);
        }
        
        if (countryId) {
            $('#country_id').val(countryId).trigger('change');
        }
    });

    // Update preview on fee input change
    $('.fee-input').on('input', updatePreview);
    updatePreview();
    
    // Trigger change on page load if country_detail is pre-selected
    if ($('#country_detail_id').val()) {
        $('#country_detail_id').trigger('change');
    }
});

function updatePreview() {
    const official = parseFloat($('#official_fee').val()) || 0;
    const agent = parseFloat($('#agent_fee').val()) || 0;
    const service = parseFloat($('#service_fee').val()) || 0;
    const total = official + agent + service;
    const currency = $('#currency').val();

    $('#preview_official').text(currency + ' ' + official.toFixed(2));
    $('#preview_agent').text(currency + ' ' + agent.toFixed(2));
    $('#preview_service').text(currency + ' ' + service.toFixed(2));
    $('#preview_total').text(currency + ' ' + total.toFixed(2));
}

$('#currency').on('change', updatePreview);

function autoCalculateFees() {
    const patentId = $('#patent_id').val();
    const countryId = $('#country_id').val();
    const feeYear = $('#fee_year').val();

    if (!patentId || !countryId || !feeYear) {
        alert('Please select a patent, country, and fee year first.');
        return;
    }

    $.ajax({
        url: '{{ route("patent.annual-fees-management.calculate-fees") }}',
        method: 'POST',
        data: {
            patent_id: patentId,
            country_id: countryId,
            fee_year: feeYear,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success && response.data) {
                $('#official_fee').val(response.data.official_fee);
                $('#agent_fee').val(response.data.agent_fee);
                $('#service_fee').val(response.data.service_fee);
                $('#currency').val(response.data.currency);
                $('#due_date').val(response.data.due_date);
                if (response.data.grace_period_end) {
                    $('#grace_period_end').val(response.data.grace_period_end);
                }
                updatePreview();
                alert('Fees calculated based on country rules!');
            } else {
                alert('Could not calculate fees. Using default values.');
            }
        },
        error: function() {
            alert('Error calculating fees. Please enter manually.');
        }
    });
}
</script>
@endpush

