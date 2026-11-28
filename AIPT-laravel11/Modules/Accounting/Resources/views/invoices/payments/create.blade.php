@extends('accounting::layouts.app')

@php
use Modules\Accounting\Enums\PaymentMethod;
@endphp

@section('title', 'Record Payment for Invoice #' . $invoice->invoice_number)

@section('header-buttons')
    <a href="{{ route('accounting.invoices.payments.index', $invoice) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Payments
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-plus me-2"></i>
                    Record Payment for Invoice #{{ $invoice->invoice_number }}
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('accounting.invoices.payments.store', $invoice) }}" method="POST" id="paymentForm">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="method" class="form-label">Payment Method *</label>
                                <select class="form-select select2 @error('method') is-invalid @enderror" 
                                        id="method" style="width:100%" 
                                        name="method" 
                                        required>
                                    <option value="">Select Payment Method</option>
                                    @foreach($paymentMethods as $method)
                                        <option value="{{ $method }}" 
                                                {{ old('method') == $method ? 'selected' : '' }}>
                                            {{ PaymentMethod::label($method) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('method')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="paid_on" class="form-label">Payment Date *</label>
                                <input type="date" 
                                       class="form-control @error('paid_on') is-invalid @enderror" 
                                       id="paid_on" 
                                       name="paid_on" 
                                       value="{{ old('paid_on', date('Y-m-d')) }}" 
                                       required>
                                @error('paid_on')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="amount" class="form-label">Amount *</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('amount') is-invalid @enderror" 
                                           id="amount" 
                                           name="amount" 
                                           value="{{ old('amount') }}" 
                                           min="0" 
                                           step="0.01" 
                                           required>
                                    <span class="input-group-text">{{ $invoice->currency }}</span>
                                </div>
                                @error('amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="currency" class="form-label">Currency *</label>
                                <select class="form-select select2 @error('currency') is-invalid @enderror" 
                                        id="currency" style="width:100%" 
                                        name="currency" 
                                        required>
                                    <option value="USD" {{ old('currency', $invoice->currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                    <option value="SAR" {{ old('currency') == 'SAR' ? 'selected' : '' }}>SAR</option>
                                    <option value="EUR" {{ old('currency') == 'EUR' ? 'selected' : '' }}>EUR</option>
                                    <option value="GBP" {{ old('currency') == 'GBP' ? 'selected' : '' }}>GBP</option>
                                    <option value="AED" {{ old('currency') == 'AED' ? 'selected' : '' }}>AED</option>
                                </select>
                                @error('currency')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="exchange_rate" class="form-label">Exchange Rate *</label>
                                <input type="number" 
                                       class="form-control @error('exchange_rate') is-invalid @enderror" 
                                       id="exchange_rate" 
                                       name="exchange_rate" 
                                       value="{{ old('exchange_rate', 1.00) }}" 
                                       min="0" 
                                       step="0.00000001" 
                                       required>
                                @error('exchange_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
    <div class="mb-3">
        <label for="bank_id" class="form-label">Bank</label>

        <select class="form-select select2 @error('bank_id') is-invalid @enderror" 
                id="bank_id" 
                name="bank_id" 
                style="width:100%">
            
            <option value="">— Select Bank —</option>

            @foreach($banks as $bank)
                <option value="{{ $bank->id }}" 
                    {{ old('bank_id') == $bank->id ? 'selected' : '' }}>
                    
                    {{ $bank->name }}
                    {{ $bank->country?->country_name ? ' — '.$bank->country->country_name : '' }}
                
                </option>
            @endforeach

        </select>

        @error('bank_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
     
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="transaction_ref" class="form-label">Transaction Reference</label>
                                <input type="text" 
                                       class="form-control @error('transaction_ref') is-invalid @enderror" 
                                       id="transaction_ref" 
                                       name="transaction_ref" 
                                       value="{{ old('transaction_ref') }}" 
                                       placeholder="e.g., Bank transfer reference">
                                @error('transaction_ref')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Invoice Summary -->
                    <div class="alert alert-info">
                        <h6 class="alert-heading">Invoice Summary</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Invoice Amount:</strong> {{ money($invoice->gross_amount, $invoice->currency) }}<br>
                                <strong>Balance Due:</strong> {{ money($invoice->balance, $invoice->currency) }}
                            </div>
                            <div class="col-md-6">
                                <strong>Client:</strong> {{ $invoice->client->name }}<br>
                                <strong>Invoice Date:</strong> {{ $invoice->invoice_date->format('M d, Y') }}
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="{{ route('accounting.invoices.payments.index', $invoice) }}" class="btn btn-secondary me-md-2">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Record Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-calculate exchange rate if currency changes
    const currencySelect = document.getElementById('currency');
    const exchangeRateInput = document.getElementById('exchange_rate');
    
    currencySelect.addEventListener('change', function() {
        const selectedCurrency = this.value;
        const invoiceCurrency = '{{ $invoice->currency }}';
        
        if (selectedCurrency === invoiceCurrency) {
            exchangeRateInput.value = '1.00000000';
        } else {
            // You can add API call here to get real exchange rates
            // For now, we'll set a default
            exchangeRateInput.value = '1.00000000';
        }
    });
    
    // Validate amount doesn't exceed balance
    const amountInput = document.getElementById('amount');
    const balance = {{ $invoice->balance }};
    
    amountInput.addEventListener('input', function() {
        const amount = parseFloat(this.value) || 0;
        if (amount > balance) {
            this.setCustomValidity('Payment amount cannot exceed the balance due.');
        } else {
            this.setCustomValidity('');
        }
    });
});
</script>
@endsection 