@extends('accounting::layouts.app')

@section('title', 'Edit Invoice Item')

@section('header-buttons')
    <a href="{{ route('accounting.invoice_items.show', $invoiceItem) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Item
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-edit me-2"></i>
                    Edit Invoice Item
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('accounting.invoice_items.update', $invoiceItem) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="acc_sections_id" class="form-label">Section</label>
                            <select class="form-select select2 @error('acc_sections_id') is-invalid @enderror" style="width:100%" 
                                    id="acc_sections_id" name="acc_sections_id">
                                <option value="">Select Section</option>
                                @foreach($sections as $section)
                                    <option value="{{ $section->id }}" 
                                            {{ old('acc_sections_id', $invoiceItem->acc_sections_id) == $section->id ? 'selected' : '' }}>
                                        {{ $section->section_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('acc_sections_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="acc_services_id" class="form-label">Service</label>
                            <select class="form-select select2 @error('acc_services_id') is-invalid @enderror" style="width:100%" 
                                    id="acc_services_id" name="acc_services_id">
                                <option value="">Select Service</option>
                                @foreach($services as $service)
                                    <option value="{{ $service->id }}" 
                                            {{ old('acc_services_id', $invoiceItem->acc_services_id) == $service->id ? 'selected' : '' }}>
                                        {{ $service->service_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('acc_services_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" 
                                      id="description" name="description" rows="3" required>{{ old('description', $invoiceItem->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="quantity" class="form-label">Quantity *</label>
                            <input type="number" class="form-control @error('quantity') is-invalid @enderror" 
                                   id="quantity" name="quantity" value="{{ old('quantity', $invoiceItem->quantity) }}" min="1" required>
                            @error('quantity')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="from_amount" class="form-label">Unit Price *</label>
                            <input type="number" step="0.01" class="form-control @error('from_amount') is-invalid @enderror" 
                                   id="from_amount" name="from_amount" value="{{ old('from_amount', $invoiceItem->from_amount) }}" min="0" required>
                            @error('from_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="tax_percentage" class="form-label">Tax % *</label>
                            <input type="number" step="0.01" class="form-control @error('tax_percentage') is-invalid @enderror" 
                                   id="tax_percentage" name="tax_percentage" value="{{ old('tax_percentage', $invoiceItem->tax_percentage) }}" min="0" required>
                            @error('tax_percentage')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="currency" class="form-label">Currency *</label>
                            <select class="form-select select2 @error('currency') is-invalid @enderror" 
                                    id="currency" name="currency" style="width:100%" required>
                                <option value="USD" {{ old('currency', $invoiceItem->currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                <option value="SAR" {{ old('currency', $invoiceItem->currency) == 'SAR' ? 'selected' : '' }}>SAR</option>
                            </select>
                            @error('currency')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="from_currency" class="form-label">From Currency *</label>
                            <select class="form-select @error('from_currency') is-invalid @enderror" 
                                    id="from_currency" name="from_currency" required>
                                <option value="USD" {{ old('from_currency', $invoiceItem->from_currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                <option value="SAR" {{ old('from_currency', $invoiceItem->from_currency) == 'SAR' ? 'selected' : '' }}>SAR</option>
                            </select>
                            @error('from_currency')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="exchange_rate" class="form-label">Exchange Rate *</label>
                            <input type="number" step="0.0001" class="form-control @error('exchange_rate') is-invalid @enderror" 
                                   id="exchange_rate" name="exchange_rate" value="{{ old('exchange_rate', $invoiceItem->exchange_rate) }}" min="0" required>
                            @error('exchange_rate')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="to_amount" class="form-label">To Amount *</label>
                            <input type="number" step="0.01" class="form-control @error('to_amount') is-invalid @enderror" 
                                   id="to_amount" name="to_amount" value="{{ old('to_amount', $invoiceItem->to_amount) }}" min="0" required>
                            @error('to_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="to_currency" class="form-label">To Currency *</label>
                            <select class="form-select select2 @error('to_currency') is-invalid @enderror" 
                                    id="to_currency" name="to_currency" style="width:100%" required>
                                <option value="USD" {{ old('to_currency', $invoiceItem->to_currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                <option value="SAR" {{ old('to_currency', $invoiceItem->to_currency) == 'SAR' ? 'selected' : '' }}>SAR</option>
                            </select>
                            @error('to_currency')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="line_net" class="form-label">Line Net *</label>
                            <input type="number" step="0.01" class="form-control @error('line_net') is-invalid @enderror" 
                                   id="line_net" name="line_net" value="{{ old('line_net', $invoiceItem->line_net) }}" min="0" required>
                            @error('line_net')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tax_value" class="form-label">Tax Value *</label>
                            <input type="number" step="0.01" class="form-control @error('tax_value') is-invalid @enderror" 
                                   id="tax_value" name="tax_value" value="{{ old('tax_value', $invoiceItem->tax_value) }}" min="0" required>
                            @error('tax_value')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="line_gross" class="form-label">Line Gross *</label>
                            <input type="number" step="0.01" class="form-control @error('line_gross') is-invalid @enderror" 
                                   id="line_gross" name="line_gross" value="{{ old('line_gross', $invoiceItem->line_gross) }}" min="0" required>
                            @error('line_gross')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="{{ route('accounting.invoice_items.show', $invoiceItem) }}" class="btn btn-secondary me-md-2">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Item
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
    const quantityInput = document.getElementById('quantity');
    const fromAmountInput = document.getElementById('from_amount');
    const taxPercentageInput = document.getElementById('tax_percentage');
    const exchangeRateInput = document.getElementById('exchange_rate');
    const toAmountInput = document.getElementById('to_amount');
    const lineNetInput = document.getElementById('line_net');
    const taxValueInput = document.getElementById('tax_value');
    const lineGrossInput = document.getElementById('line_gross');
    
    function calculateValues() {
        const quantity = parseFloat(quantityInput.value) || 0;
        const fromAmount = parseFloat(fromAmountInput.value) || 0;
        const taxPercentage = parseFloat(taxPercentageInput.value) || 0;
        const exchangeRate = parseFloat(exchangeRateInput.value) || 1;
        
        // Calculate to amount (from amount * exchange rate)
        const toAmount = fromAmount * exchangeRate;
        toAmountInput.value = toAmount.toFixed(2);
        
        // Calculate line net (quantity * to amount)
        const lineNet = quantity * toAmount;
        lineNetInput.value = lineNet.toFixed(2);
        
        // Calculate tax value (line net * tax percentage / 100)
        const taxValue = lineNet * (taxPercentage / 100);
        taxValueInput.value = taxValue.toFixed(2);
        
        // Calculate line gross (line net + tax value)
        const lineGross = lineNet + taxValue;
        lineGrossInput.value = lineGross.toFixed(2);
    }
    
    // Add event listeners to recalculate when inputs change
    quantityInput.addEventListener('input', calculateValues);
    fromAmountInput.addEventListener('input', calculateValues);
    taxPercentageInput.addEventListener('input', calculateValues);
    exchangeRateInput.addEventListener('input', calculateValues);
    
    // Initial calculation
    calculateValues();
});
</script>
@endsection
