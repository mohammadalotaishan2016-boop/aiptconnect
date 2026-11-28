@extends('accounting::layouts.app')

@section('title', 'Edit Statement Line')

@section('header-buttons')
    <a href="{{ route('accounting.statement_lines.show', $statementLine) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Statement Line
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-edit me-2"></i>
                    Edit Statement Line
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('accounting.statement_lines.update', $statementLine) }}" method="POST" id="statementLineForm">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="date" class="form-label">Date *</label>
                                <input type="date" 
                                       class="form-control @error('date') is-invalid @enderror" 
                                       id="date" 
                                       name="date" 
                                       value="{{ old('date', $statementLine->date->format('Y-m-d')) }}" 
                                       required>
                                @error('date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="invoice_id" class="form-label">Invoice</label>
                                <select class="form-select select2 @error('invoice_id') is-invalid @enderror" 
                                        id="invoice_id" 
                                        name="invoice_id" style="width:100%">
                                    <option value="">Select Invoice (Optional)</option>
                                    @foreach($invoices as $invoice)
                                        <option value="{{ $invoice->id }}" 
                                                {{ old('invoice_id', $statementLine->invoice_id) == $invoice->id ? 'selected' : '' }}>
                                            #{{ $invoice->invoice_number }} - {{ $invoice->client->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('invoice_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="particulars" class="form-label">Particulars *</label>
                                <input type="text" 
                                       class="form-control @error('particulars') is-invalid @enderror" 
                                       id="particulars" 
                                       name="particulars" 
                                       value="{{ old('particulars', $statementLine->particulars) }}" 
                                       maxlength="255"
                                       required>
                                @error('particulars')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="line_no" class="form-label">Line Number</label>
                                <input type="number" 
                                       class="form-control @error('line_no') is-invalid @enderror" 
                                       id="line_no" 
                                       name="line_no" 
                                       value="{{ old('line_no', $statementLine->line_no) }}" 
                                       min="1">
                                @error('line_no')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="filing_no" class="form-label">Filing No.</label>
                                <input type="text" 
                                       class="form-control @error('filing_no') is-invalid @enderror" 
                                       id="filing_no" 
                                       name="filing_no" 
                                       value="{{ old('filing_no', $statementLine->filing_no) }}" 
                                       maxlength="255"
                                       placeholder="Filing number">
                                @error('filing_no')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="official_fees" class="form-label">Official Fees</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('official_fees') is-invalid @enderror" 
                                           id="official_fees" 
                                           name="official_fees" 
                                           value="{{ old('official_fees', $statementLine->official_fees) }}" 
                                           min="0" 
                                           step="0.01">
                                    <span class="input-group-text">SAR</span>
                                </div>
                                @error('official_fees')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="attorney_fees" class="form-label">Attorney Fees</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('attorney_fees') is-invalid @enderror" 
                                           id="attorney_fees" 
                                           name="attorney_fees" 
                                           value="{{ old('attorney_fees', $statementLine->attorney_fees) }}" 
                                           min="0" 
                                           step="0.01">
                                    <span class="input-group-text">SAR</span>
                                </div>
                                @error('attorney_fees')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="discount_amount" class="form-label">Discount</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('discount_amount') is-invalid @enderror" 
                                           id="discount_amount" 
                                           name="discount_amount" 
                                           value="{{ old('discount_amount', $statementLine->discount_amount) }}" 
                                           min="0" 
                                           step="0.01">
                                    <span class="input-group-text">SAR</span>
                                </div>
                                @error('discount_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="vat_amount" class="form-label">VAT Amount</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('vat_amount') is-invalid @enderror" 
                                           id="vat_amount" 
                                           name="vat_amount" 
                                           value="{{ old('vat_amount', $statementLine->vat_amount) }}" 
                                           min="0" 
                                           step="0.01">
                                    <span class="input-group-text">SAR</span>
                                </div>
                                @error('vat_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="total_fees" class="form-label">Total Fees</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('total_fees') is-invalid @enderror" 
                                           id="total_fees" 
                                           name="total_fees" 
                                           value="{{ old('total_fees', $statementLine->total_fees) }}" 
                                           min="0" 
                                           step="0.01">
                                    <span class="input-group-text">SAR</span>
                                </div>
                                @error('total_fees')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="exchange_rate" class="form-label">Exchange Rate *</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('exchange_rate') is-invalid @enderror" 
                                           id="exchange_rate" 
                                           name="exchange_rate" 
                                           value="{{ old('exchange_rate', $statementLine->exchange_rate) }}" 
                                           min="0" 
                                           step="0.0001"
                                           required>
                                    <span class="input-group-text">SAR/USD</span>
                                </div>
                                @error('exchange_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="debit_usd" class="form-label">Debit USD</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('debit_usd') is-invalid @enderror" 
                                           id="debit_usd" 
                                           name="debit_usd" 
                                           value="{{ old('debit_usd', $statementLine->debit_usd) }}" 
                                           min="0" 
                                           step="0.01">
                                    <span class="input-group-text">USD</span>
                                </div>
                                @error('debit_usd')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="payment_sar" class="form-label">Payment SAR</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('payment_sar') is-invalid @enderror" 
                                           id="payment_sar" 
                                           name="payment_sar" 
                                           value="{{ old('payment_sar', $statementLine->payment_sar) }}" 
                                           min="0" 
                                           step="0.01">
                                    <span class="input-group-text">SAR</span>
                                </div>
                                @error('payment_sar')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="credit_usd" class="form-label">Credit USD</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('credit_usd') is-invalid @enderror" 
                                           id="credit_usd" 
                                           name="credit_usd" 
                                           value="{{ old('credit_usd', $statementLine->credit_usd) }}" 
                                           min="0" 
                                           step="0.01">
                                    <span class="input-group-text">USD</span>
                                </div>
                                @error('credit_usd')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="balance_sar" class="form-label">Balance SAR</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('balance_sar') is-invalid @enderror" 
                                           id="balance_sar" 
                                           name="balance_sar" 
                                           value="{{ old('balance_sar', $statementLine->balance_sar) }}" 
                                           min="0" 
                                           step="0.01">
                                    <span class="input-group-text">SAR</span>
                                </div>
                                @error('balance_sar')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="balance_usd" class="form-label">Balance USD</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('balance_usd') is-invalid @enderror" 
                                           id="balance_usd" 
                                           name="balance_usd" 
                                           value="{{ old('balance_usd', $statementLine->balance_usd) }}" 
                                           min="0" 
                                           step="0.01">
                                    <span class="input-group-text">USD</span>
                                </div>
                                @error('balance_usd')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control @error('remarks') is-invalid @enderror" 
                                  id="remarks" 
                                  name="remarks" 
                                  rows="3">{{ old('remarks', $statementLine->remarks) }}</textarea>
                        @error('remarks')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('accounting.statement_lines.show', $statementLine) }}" 
                           class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Statement Line
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-calculate total fees
    const officialFees = document.getElementById('official_fees');
    const attorneyFees = document.getElementById('attorney_fees');
    const discountAmount = document.getElementById('discount_amount');
    const vatAmount = document.getElementById('vat_amount');
    const totalFees = document.getElementById('total_fees');

    function calculateTotalFees() {
        const official = parseFloat(officialFees.value) || 0;
        const attorney = parseFloat(attorneyFees.value) || 0;
        const discount = parseFloat(discountAmount.value) || 0;
        const vat = parseFloat(vatAmount.value) || 0;
        
        const total = official + attorney - discount + vat;
        totalFees.value = total.toFixed(2);
    }

    [officialFees, attorneyFees, discountAmount, vatAmount].forEach(input => {
        input.addEventListener('input', calculateTotalFees);
    });

    // Auto-calculate USD amounts based on exchange rate
    const exchangeRate = document.getElementById('exchange_rate');
    const debitUsd = document.getElementById('debit_usd');
    const creditUsd = document.getElementById('credit_usd');
    const balanceUsd = document.getElementById('balance_usd');

    function calculateUsdAmounts() {
        const rate = parseFloat(exchangeRate.value) || 1;
        const totalFeesValue = parseFloat(totalFees.value) || 0;
        const paymentSar = parseFloat(document.getElementById('payment_sar').value) || 0;
        const balanceSar = parseFloat(document.getElementById('balance_sar').value) || 0;

        debitUsd.value = (totalFeesValue / rate).toFixed(2);
        creditUsd.value = (paymentSar / rate).toFixed(2);
        balanceUsd.value = (balanceSar / rate).toFixed(2);
    }

    exchangeRate.addEventListener('input', calculateUsdAmounts);
    totalFees.addEventListener('input', calculateUsdAmounts);
    document.getElementById('payment_sar').addEventListener('input', calculateUsdAmounts);
    document.getElementById('balance_sar').addEventListener('input', calculateUsdAmounts);
});
</script>
@endsection
