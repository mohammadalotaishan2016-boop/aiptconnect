@extends('patent::layouts.master')

@section('title', __('Edit Annual Fee') . ' - ' . $deadline->aipt_ref)

@push('styles')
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
        background: linear-gradient(135deg, #0891b2 0%, #22d3ee 100%);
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
        border-color: #0891b2;
        box-shadow: 0 0 0 3px rgba(8, 145, 178, 0.1);
    }

    .af-info-box {
        background: #f8fafc;
        border-radius: 12px;
        padding: 1rem;
        margin-bottom: 1.5rem;
        border-left: 4px solid #0891b2;
    }

    .af-info-box h6 {
        font-weight: 700;
        color: #0891b2;
        margin-bottom: 0.5rem;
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

    .af-status-badge {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        text-transform: uppercase;
    }

    .af-status-badge.pending { background: #fef3c7; color: #92400e; }
    .af-status-badge.paid { background: #d1fae5; color: #065f46; }
    .af-status-badge.overdue { background: #fee2e2; color: #991b1b; }
    .af-status-badge.waived { background: #e0e7ff; color: #3730a3; }
    .af-status-badge.paid_by_third_party { background: #dbeafe; color: #1e40af; }
</style>
@endpush

@section('content')
<div class="af-form-page">
    <div class="af-form-card">
        <div class="af-form-header">
            <a href="{{ route('patent.annual-fees-management.show', $deadline->id) }}" class="text-white text-decoration-none mb-2 d-inline-block">
                <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Details') }}
            </a>
            <h1><i class="fas fa-edit me-2"></i>{{ __('Edit Annual Fee Deadline') }}</h1>
            <p class="mb-0 opacity-75">{{ $deadline->aipt_ref }} - {{ $deadline->country_name }} - Year {{ $deadline->fee_year }}</p>
        </div>

        <div class="af-form-body">
            <!-- Info Box -->
            <div class="af-info-box">
                <h6><i class="fas fa-info-circle me-1"></i> {{ __('Deadline Information') }}</h6>
                <div class="row small">
                    <div class="col-md-3">
                        <strong>{{ __('Patent:') }}</strong> {{ $deadline->aipt_ref }}
                    </div>
                    <div class="col-md-3">
                        <strong>{{ __('Country:') }}</strong> {{ $deadline->country_name }}
                    </div>
                    <div class="col-md-3">
                        <strong>{{ __('Client:') }}</strong> {{ $deadline->client_names ?? 'N/A' }}
                    </div>
                    <div class="col-md-3">
                        <strong>Current Status:</strong>
                        <span class="af-status-badge {{ $deadline->status }}">
                            {{ \Modules\Patent\Services\AnnualFeeManagementService::statusLabels()[$deadline->status] ?? ucfirst(str_replace('_', ' ', $deadline->status)) }}
                        </span>
                    </div>
                </div>
            </div>

            <form action="{{ route('patent.annual-fees-management.update', $deadline->id) }}" method="POST">
                @csrf
                @method('PUT')

                <!-- Deadline Information -->
                <div class="af-section">
                    <h3 class="af-section-title"><i class="fas fa-calendar-alt"></i> {{ __('Deadline Information') }}</h3>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="af-form-group">
                                <label>{{ __('Fee Year') }} <span class="required">*</span></label>
                                <input type="number" name="fee_year" id="fee_year" class="form-control" min="1" max="25" value="{{ old('fee_year', $deadline->fee_year) }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="af-form-group">
                                <label>{{ __('Due Date') }} <span class="required">*</span></label>
                                <input type="date" name="due_date" id="due_date" class="form-control" value="{{ old('due_date', $deadline->due_date) }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="af-form-group">
                                <label>{{ __('Grace Period End') }}</label>
                                <input type="date" name="grace_period_end" class="form-control" value="{{ old('grace_period_end', $deadline->grace_period_end) }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="af-form-group">
                                <label>{{ __('Status') }} <span class="required">*</span></label>
                                <select name="status" class="form-select" required>
                                    @foreach($statuses as $key => $label)
                                        <option value="{{ $key }}" {{ old('status', $deadline->status) == $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fee Details -->
                <div class="af-section">
                    <h3 class="af-section-title"><i class="fas fa-dollar-sign"></i> {{ __('Fee Details') }}</h3>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="af-form-group">
                                <label>{{ __('Official Fee') }} <span class="required">*</span></label>
                                <input type="number" name="official_fee" id="official_fee" class="form-control fee-input" step="0.01" min="0" value="{{ old('official_fee', $deadline->official_fee ?? 0) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="af-form-group">
                                <label>{{ __('Agent Fee') }}</label>
                                <input type="number" name="agent_fee" id="agent_fee" class="form-control fee-input" step="0.01" min="0" value="{{ old('agent_fee', $deadline->agent_fee ?? 0) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="af-form-group">
                                <label>{{ __('Service Fee') }}</label>
                                <input type="number" name="service_fee" id="service_fee" class="form-control fee-input" step="0.01" min="0" value="{{ old('service_fee', $deadline->service_fee ?? 0) }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="af-form-group">
                                <label>{{ __('Surcharge') }}</label>
                                <input type="number" name="surcharge" id="surcharge" class="form-control fee-input" step="0.01" min="0" value="{{ old('surcharge', $deadline->surcharge ?? 0) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="af-form-group">
                                <label>{{ __('Late Fees') }}</label>
                                <input type="number" name="late_fees" id="late_fees" class="form-control fee-input" step="0.01" min="0" value="{{ old('late_fees', $deadline->late_fees ?? 0) }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="af-form-group">
                                <label>{{ __('Currency') }} <span class="required">*</span></label>
                                <select name="currency" id="currency" class="form-select" required>
                                    @foreach($currencies as $curr)
                                        <option value="{{ $curr }}" {{ old('currency', $deadline->currency) == $curr ? 'selected' : '' }}>{{ $curr }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="af-form-group">
                                <label>{{ __('Discount Amount') }}</label>
                                <input type="number" name="discount_amount" id="discount_amount" class="form-control fee-input" step="0.01" min="0" value="{{ old('discount_amount', $deadline->discount_amount ?? 0) }}">
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="af-form-group">
                                <label>{{ __('Discount Reason') }}</label>
                                <input type="text" name="discount_reason" class="form-control" value="{{ old('discount_reason', $deadline->discount_reason) }}" placeholder="{{ __('e.g., Small Entity, Early Payment') }}">
                            </div>
                        </div>
                    </div>

                    <!-- Fee Preview -->
                    <div class="af-preview-card">
                        <div class="af-preview-title">
                            <i class="fas fa-calculator"></i> {{ __('Updated Fee Calculation') }}
                        </div>
                        <div class="af-preview-row">
                            <span>{{ __('Official Fee') }}</span>
                            <span id="preview_official">{{ $deadline->currency }} {{ number_format($deadline->official_fee ?? 0, 2) }}</span>
                        </div>
                        <div class="af-preview-row">
                            <span>{{ __('Agent Fee') }}</span>
                            <span id="preview_agent">{{ $deadline->currency }} {{ number_format($deadline->agent_fee ?? 0, 2) }}</span>
                        </div>
                        <div class="af-preview-row">
                            <span>{{ __('Service Fee') }}</span>
                            <span id="preview_service">{{ $deadline->currency }} {{ number_format($deadline->service_fee ?? 0, 2) }}</span>
                        </div>
                        <div class="af-preview-row">
                            <span>{{ __('Surcharge + Late Fees') }}</span>
                            <span id="preview_surcharge">{{ $deadline->currency }} {{ number_format(($deadline->surcharge ?? 0) + ($deadline->late_fees ?? 0), 2) }}</span>
                        </div>
                        <div class="af-preview-row text-success">
                            <span>{{ __('Discount') }}</span>
                            <span id="preview_discount">-{{ $deadline->currency }} {{ number_format($deadline->discount_amount ?? 0, 2) }}</span>
                        </div>
                        <div class="af-preview-row">
                            <span>{{ __('Total Amount Due') }}</span>
                            <span id="preview_total">{{ $deadline->currency }} {{ number_format($deadline->total_amount_due ?? 0, 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="af-section">
                    <h3 class="af-section-title"><i class="fas fa-sticky-note"></i> {{ __('Notes') }}</h3>
                    <div class="af-form-group">
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $deadline->notes) }}</textarea>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="af-form-actions">
                    <a href="{{ route('patent.annual-fees-management.show', $deadline->id) }}" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i> {{ __('Cancel') }}
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> {{ __('Save Changes') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.fee-input').on('input', updatePreview);
    $('#currency').on('change', updatePreview);
});

function updatePreview() {
    const official = parseFloat($('#official_fee').val()) || 0;
    const agent = parseFloat($('#agent_fee').val()) || 0;
    const service = parseFloat($('#service_fee').val()) || 0;
    const surcharge = parseFloat($('#surcharge').val()) || 0;
    const late = parseFloat($('#late_fees').val()) || 0;
    const discount = parseFloat($('#discount_amount').val()) || 0;
    const total = official + agent + service + surcharge + late - discount;
    const currency = $('#currency').val();

    $('#preview_official').text(currency + ' ' + official.toFixed(2));
    $('#preview_agent').text(currency + ' ' + agent.toFixed(2));
    $('#preview_service').text(currency + ' ' + service.toFixed(2));
    $('#preview_surcharge').text(currency + ' ' + (surcharge + late).toFixed(2));
    $('#preview_discount').text('-' + currency + ' ' + discount.toFixed(2));
    $('#preview_total').text(currency + ' ' + total.toFixed(2));
}
</script>
@endpush

