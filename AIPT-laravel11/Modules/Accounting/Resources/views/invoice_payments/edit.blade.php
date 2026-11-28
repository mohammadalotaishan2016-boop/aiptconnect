@extends('accounting::layouts.app')

@section('title', 'Edit Payment')

@section('header-buttons')
    <a href="{{ route('accounting.invoice_payments.show', $invoicePayment) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Payment
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-edit me-2"></i>
                    Edit Payment
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('accounting.invoice_payments.update', $invoicePayment) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <!-- Payment Method -->
              <div class="col-md-6">
    <div class="mb-3">
        <label for="method" class="form-label">Payment Method *</label>
        <select class="form-select select2 @error('method') is-invalid @enderror" 
                id="method" 
                name="method" style="width:100%" required>
            <option value="">Select Payment Method</option>
            @foreach($paymentMethods as $method)
                <option value="{{ $method }}" 
                        {{ old('method', $invoicePayment->method) == $method ? 'selected' : '' }}>
                    {{ $method }}
                </option>
            @endforeach
        </select>
        @error('method')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

                        <!-- Payment Date -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="paid_on" class="form-label">Payment Date *</label>
                                <input type="date" 
                                       class="form-control @error('paid_on') is-invalid @enderror" 
                                       id="paid_on" 
                                       name="paid_on" 
                                       value="{{ old('paid_on', $invoicePayment->paid_on ? $invoicePayment->paid_on->format('Y-m-d') : '') }}" 
                                       required>
                                @error('paid_on')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Amount -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="amount" class="form-label">Amount *</label>
                                <input type="number" 
                                       class="form-control @error('amount') is-invalid @enderror" 
                                       id="amount" 
                                       name="amount" 
                                       value="{{ old('amount', $invoicePayment->amount) }}" 
                                       min="0" 
                                       step="0.01" 
                                       required>
                                @error('amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Currency -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="currency" class="form-label">Currency *</label>
                                <select class="form-select select2 @error('currency') is-invalid @enderror" 
                                        id="currency" 
                                        name="currency" style="width:100%" required>
                                    <option value="USD" {{ old('currency', $invoicePayment->currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                    <option value="SAR" {{ old('currency', $invoicePayment->currency) == 'SAR' ? 'selected' : '' }}>SAR</option>
                                    <option value="EUR" {{ old('currency', $invoicePayment->currency) == 'EUR' ? 'selected' : '' }}>EUR</option>
                                    <option value="GBP" {{ old('currency', $invoicePayment->currency) == 'GBP' ? 'selected' : '' }}>GBP</option>
                                </select>
                                @error('currency')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Exchange Rate -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="exchange_rate" class="form-label">Exchange Rate *</label>
                                <input type="number" 
                                       class="form-control @error('exchange_rate') is-invalid @enderror" 
                                       id="exchange_rate" 
                                       name="exchange_rate" 
                                       value="{{ old('exchange_rate', $invoicePayment->exchange_rate) }}" 
                                       min="0" 
                                       step="0.0001" 
                                       required>
                                @error('exchange_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Transaction Reference -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="transaction_ref" class="form-label">Transaction Reference</label>
                                <input type="text" 
                                       class="form-control @error('transaction_ref') is-invalid @enderror" 
                                       id="transaction_ref" 
                                       name="transaction_ref" 
                                       value="{{ old('transaction_ref', $invoicePayment->transaction_ref) }}">
                                @error('transaction_ref')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Bank Name -->
   {{-- بدّل الـ div بتاع Bank Name بالكود ده --}}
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
                    {{ old('bank_id', $invoicePayment->bank_id) == $bank->id ? 'selected' : '' }}>
                    {{ $bank->name }}
                    @if($bank->country) — {{ $bank->country->country_name }} @endif
                </option>
            @endforeach
        </select>
        @error('bank_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
                    <!-- Form Buttons -->
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="{{ route('accounting.invoice_payments.show', $invoicePayment) }}" class="btn btn-secondary me-md-2">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Payment
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                placeholder: "Select an option",
                allowClear: true
            });
        });
    </script>
@endsection