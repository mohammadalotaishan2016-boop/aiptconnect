@extends('accounting::layouts.app')

@section('title', 'Create Invoice')

@section('header-buttons')
    <a href="{{ route('accounting.invoices.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Invoices
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-plus me-2"></i>
                    Create New Invoice
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('accounting.invoices.store') }}" method="POST" id="invoiceForm">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="client_id" class="form-label">Client *</label>
                                <select class="form-select select2 @error('client_id') is-invalid @enderror" 
                                        id="client_id" 
                                        name="client_id" style="width:100%" required>
                                    <option value="">Select Client</option>
                                    @foreach($clients as $client)
                                        <option value="{{ $client->id }}" 
                                                {{ old('client_id', request('client_id')) == $client->id ? 'selected' : '' }}>
                                            {{ $client->name }} ({{ $client->reference }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('client_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="invoice_number" class="form-label">Invoice Number *</label>
                                <input type="text" 
                                       class="form-control @error('invoice_number') is-invalid @enderror" 
                                       id="invoice_number" 
                                       name="invoice_number" 
                                       value="{{ old('invoice_number') }}" 
                                       required>
                                <div class="form-text">Auto-generated if left empty</div>
                                @error('invoice_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="client_ref" class="form-label">Client Reference</label>
                                <input type="text" class="form-control @error('client_ref') is-invalid @enderror" 
                                       id="client_ref" name="client_ref" value="{{ old('client_ref') }}" placeholder="Client reference">
                                @error('client_ref')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="aipt_ref" class="form-label">AIPT Ref</label>
                                <input type="text" class="form-control @error('aipt_ref') is-invalid @enderror" 
                                       id="aipt_ref" name="aipt_ref" value="{{ old('aipt_ref') }}" placeholder="e.g. AIPT-2024-001">
                                @error('aipt_ref')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="issuer_branch_id" class="form-label">Issuer Branch</label>
                                <select class="form-select select2 @error('issuer_branch_id') is-invalid @enderror" id="issuer_branch_id" name="issuer_branch_id" style="width:100%">
                                    <option value="">— None —</option>
                                    @foreach($issuerBranches ?? [] as $branch)
                                        <option value="{{ $branch->id }}" {{ old('issuer_branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}{{ $branch->code ? ' (' . $branch->code . ')' : '' }}</option>
                                    @endforeach
                                </select>
                                @error('issuer_branch_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="invoice_date" class="form-label">Invoice Date *</label>
                                <input type="date" 
                                       class="form-control @error('invoice_date') is-invalid @enderror" 
                                       id="invoice_date" 
                                       name="invoice_date" 
                                       value="{{ old('invoice_date', date('Y-m-d')) }}" 
                                       required>
                                @error('invoice_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="status" class="form-label">Status *</label>
                                <select class="form-select select2 @error('status') is-invalid @enderror" 
                                        id="status" 
                                        name="status" style="width:100%" required>
                                    <option value="draft" {{ old('status', 'draft') == 'draft' ? 'selected' : '' }}>Draft</option>
                                    <option value="issued" {{ old('status') == 'issued' ? 'selected' : '' }}>Issued</option>
                                    <option value="paid" {{ old('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                                    <option value="cancelled" {{ old('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    <option value="paid_partial" {{ old('status') == 'paid_partial' ? 'selected' : '' }}>Paid Partial</option>
                                    <option value="non_paid" {{ old('status') == 'non_paid' ? 'selected' : '' }}>Non Paid</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tax_percentage" class="form-label">Tax Percentage</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('tax_percentage') is-invalid @enderror" 
                                           id="tax_percentage" 
                                           name="tax_percentage" 
                                           value="{{ old('tax_percentage', 0) }}" 
                                           min="0" 
                                           max="100" 
                                           step="0.01">
                                    <span class="input-group-text">%</span>
                                </div>
                                @error('tax_percentage')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tax_amount" class="form-label">Tax Amount</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" 
                                           class="form-control @error('tax_amount') is-invalid @enderror" 
                                           id="tax_amount" 
                                           name="tax_amount" 
                                           value="{{ old('tax_amount', 0) }}" 
                                           min="0" 
                                           step="0.01">
                                </div>
                                @error('tax_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="subtotal" class="form-label">Subtotal</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" 
                                           class="form-control @error('subtotal') is-invalid @enderror" 
                                           id="subtotal" 
                                           name="subtotal" 
                                           value="{{ old('subtotal', 0) }}" 
                                           min="0" 
                                           step="0.01">
                                </div>
                                @error('subtotal')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="discount_amount" class="form-label">Discount Amount</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" 
                                           class="form-control @error('discount_amount') is-invalid @enderror" 
                                           id="discount_amount" 
                                           name="discount_amount" 
                                           value="{{ old('discount_amount', 0) }}" 
                                           min="0" 
                                           step="0.01">
                                </div>
                                @error('discount_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="net_amount" class="form-label">Net Amount</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" 
                                           class="form-control @error('net_amount') is-invalid @enderror" 
                                           id="net_amount" 
                                           name="net_amount" 
                                           value="{{ old('net_amount', 0) }}" 
                                           min="0" 
                                           step="0.01">
                                </div>
                                @error('net_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="tax_amount" class="form-label">Tax Amount</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" 
                                           class="form-control @error('tax_amount') is-invalid @enderror" 
                                           id="tax_amount" 
                                           name="tax_amount" 
                                           value="{{ old('tax_amount', 0) }}" 
                                           min="0" 
                                           step="0.01">
                                </div>
                                @error('tax_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="gross_amount" class="form-label">Gross Amount</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" 
                                           class="form-control @error('gross_amount') is-invalid @enderror" 
                                           id="gross_amount" 
                                           name="gross_amount" 
                                           value="{{ old('gross_amount', 0) }}" 
                                           min="0" 
                                           step="0.01">
                                </div>
                                @error('gross_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control @error('notes') is-invalid @enderror" 
                                  id="notes" 
                                  name="notes" 
                                  rows="3">{{ old('notes') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @php
                        $user = auth()->user();
                        $accountingDepartments = [1, 2, 3, 4, 5, 6, 8];
                        $canUseAccountingMemo = $user && (
                            in_array((int) ($user->department_id ?? 0), $accountingDepartments, true)
                            || ($user->hasRole(['accounting-manager', 'accounting-employee', 'admin', 'super-admin']))
                            || (method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('accounting-access'))
                        );
                    @endphp
                    @if($canUseAccountingMemo)
                        <div class="mb-3">
                            <label for="accounting_memo" class="form-label fw-bold">Accounting Memo (Internal)</label>
                            <textarea class="form-control @error('accounting_memo') is-invalid @enderror"
                                      id="accounting_memo"
                                      name="accounting_memo"
                                      rows="3"
                                      placeholder="Internal memo for accounting team only...">{{ old('accounting_memo') }}</textarea>
                            <div class="form-text text-muted">Visible to accounting team only.</div>
                            @error('accounting_memo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="{{ route('accounting.invoices.index') }}" class="btn btn-secondary me-md-2">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Create Invoice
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
    // Auto-generate invoice number if empty
    const invoiceNumberInput = document.getElementById('invoice_number');
    if (!invoiceNumberInput.value) {
        const date = new Date();
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const timestamp = Date.now().toString().slice(-4);
        invoiceNumberInput.value = `INV-${year}${month}-${timestamp}`;
    }
    
    // Calculate amounts when values change
    const subtotalInput = document.getElementById('subtotal');
    const discountAmountInput = document.getElementById('discount_amount');
    const netAmountInput = document.getElementById('net_amount');
    const taxPercentageInput = document.getElementById('tax_percentage');
    const taxAmountInput = document.getElementById('tax_amount');
    const grossAmountInput = document.getElementById('gross_amount');
    
    function calculateAmounts() {
        const subtotal = parseFloat(subtotalInput.value) || 0;
        const discountAmount = parseFloat(discountAmountInput.value) || 0;
        const taxPercentage = parseFloat(taxPercentageInput.value) || 0;
        
        // Calculate net amount (subtotal - discount)
        const netAmount = subtotal - discountAmount;
        netAmountInput.value = netAmount.toFixed(2);
        
        // Calculate tax amount (net amount * tax percentage / 100)
        const taxAmount = (netAmount * taxPercentage) / 100;
        taxAmountInput.value = taxAmount.toFixed(2);
        
        // Calculate gross amount (net amount + tax amount)
        const grossAmount = netAmount + taxAmount;
        grossAmountInput.value = grossAmount.toFixed(2);
    }
    
    // Add event listeners for automatic calculations
    subtotalInput.addEventListener('input', calculateAmounts);
    discountAmountInput.addEventListener('input', calculateAmounts);
    taxPercentageInput.addEventListener('input', calculateAmounts);
    
    // Auto-calculate gross amount if needed
    function calculateGrossAmount() {
        const discountAmount = parseFloat(document.getElementById('discount_amount').value) || 0;
        const taxAmount = parseFloat(taxAmountInput.value) || 0;
        // You might want to add net amount field and calculate from there
        // For now, we'll just update the tax amount
        calculateTax();
    }
    
    document.getElementById('discount_amount').addEventListener('input', calculateGrossAmount);
});
</script>
@endsection