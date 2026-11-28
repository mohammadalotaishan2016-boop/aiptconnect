@extends('accounting::layouts.app')

@php
use Modules\Accounting\Enums\PaymentMethod;
@endphp

@section('title', 'Create Payment')

@section('header-buttons')
<a href="{{ route('accounting.invoice_payments.index') }}" class="btn btn-secondary">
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
Create New Payment
</h5>
</div>
<div class="card-body">
<form action="{{ route('accounting.invoice_payments.store') }}" method="POST" id="paymentForm">
@csrf
<div class="row">
<div class="col-md-6">
<div class="mb-3">
<label for="invoice_id" class="form-label">Invoice *</label>
<select class="form-select @error('invoice_id') is-invalid @enderror"
id="invoice_id"
name="invoice_id" style="width:100%" required
data-search-url="{{ $invoiceSearchUrl }}">
<option value=""></option>
</select>
<p class="form-text text-muted small mb-0">Type at least 2 characters to search by invoice number, client name, or reference.</p>
@error('invoice_id')
<div class="invalid-feedback">{{ $message }}</div>
@enderror
</div>
</div>
<div class="col-md-6">
<div class="mb-3">
<label for="method" class="form-label">Payment Method *</label>
<select class="form-select @error('method') is-invalid @enderror" 
id="method" 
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
</div>

<div class="row">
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
<span class="input-group-text" id="currency-display">USD</span>
</div>
@error('amount')
<div class="invalid-feedback">{{ $message }}</div>
@enderror
</div>
</div>
</div>

<div class="row">
<div class="col-md-6">
<div class="mb-3">
<label for="currency" class="form-label">Currency *</label>
<select class="form-select select2 @error('currency') is-invalid @enderror" 
id="currency" 
name="currency" style="width:100%" required>
<option value="USD" {{ old('currency') == 'USD' ? 'selected' : '' }}>USD</option>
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

<!-- Invoice Details (will be populated via JavaScript) -->
<div id="invoice-details" class="alert alert-info" style="display: none;">
<h6 class="alert-heading">Invoice Details</h6>
<div id="invoice-summary"></div>
</div>

<div class="d-grid gap-2 d-md-flex justify-content-md-end">
<a href="{{ route('accounting.invoice_payments.index') }}" class="btn btn-secondary me-md-2">
<i class="fas fa-times me-2"></i>Cancel
</a>
<button type="submit" class="btn btn-primary">
<i class="fas fa-save me-2"></i>Create Payment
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
document.addEventListener('DOMContentLoaded', function () {
    const invoiceSelect = $('#invoice_id');
    const searchUrl = invoiceSelect.data('search-url');
    const currencyDisplay = document.getElementById('currency-display');
    const invoiceDetails = document.getElementById('invoice-details');
    const invoiceSummary = document.getElementById('invoice-summary');
    const currencySelect = document.getElementById('currency');
    const exchangeRateInput = document.getElementById('exchange_rate');
    const amountInput = document.getElementById('amount');

    let selectedInvoice = null;

    function applyInvoiceDetails(inv) {
        if (!inv || !inv.id) {
            selectedInvoice = null;
            invoiceDetails.style.display = 'none';
            return;
        }
        selectedInvoice = inv;
        currencyDisplay.textContent = inv.currency;
        invoiceSummary.innerHTML = `
<div class="row">
<div class="col-md-6">
<strong>Invoice Amount:</strong> ${inv.gross_amount} ${inv.currency}<br>
<strong>Balance Due:</strong> ${inv.balance} ${inv.currency}
</div>
<div class="col-md-6">
<strong>Client:</strong> ${inv.client_name}<br>
<strong>Invoice Date:</strong> ${inv.invoice_date}
</div>
</div>`;
        invoiceDetails.style.display = 'block';
        syncExchangeRateDefault();
        amountInput.dispatchEvent(new Event('input'));
    }

    function syncExchangeRateDefault() {
        if (selectedInvoice && currencySelect.value === selectedInvoice.currency) {
            exchangeRateInput.value = '1.00000000';
        }
    }

    @if($selectedInvoiceData)
    const initialInvoice = @json($selectedInvoiceData);
    const opt = new Option(initialInvoice.text, String(initialInvoice.id), true, true);
    invoiceSelect.append(opt);
    @endif

    invoiceSelect.select2({
        width: '100%',
        placeholder: 'Search invoice #, client, reference…',
        allowClear: true,
        minimumInputLength: 2,
        ajax: {
            url: searchUrl,
            dataType: 'json',
            delay: 280,
            data: function (params) {
                return { q: params.term || '' };
            },
            processResults: function (data) {
                return data || { results: [] };
            },
            cache: true
        }
    });

    @if($selectedInvoiceData)
    applyInvoiceDetails(initialInvoice);
    @endif

    invoiceSelect.on('select2:select', function (e) {
        applyInvoiceDetails(e.params.data);
    });
    invoiceSelect.on('select2:clear', function () {
        applyInvoiceDetails(null);
    });

    currencySelect.addEventListener('change', function () {
        syncExchangeRateDefault();
        if (!selectedInvoice || this.value !== selectedInvoice.currency) {
            exchangeRateInput.value = '1.00000000';
        }
    });

    amountInput.addEventListener('input', function () {
        if (!selectedInvoice) {
            this.setCustomValidity('');
            return;
        }
        const amount = parseFloat(this.value) || 0;
        const balance = parseFloat(selectedInvoice.balance);
        if (amount > balance) {
            this.setCustomValidity('Payment amount cannot exceed the balance due.');
        } else {
            this.setCustomValidity('');
        }
    });
});
</script>
@endsection 
