@extends('accounting::layouts.app')

@section('title', 'Edit Invoice #' . $invoice->invoice_number.' - '.'Added By '.$invoice->added_by_name)

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <form action="{{ route('accounting.invoices.update', $invoice) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Invoice Number</label>
                    <input type="text" class="form-control" value="{{ $invoice->invoice_number }}" readonly>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="client_id" class="form-label">Client *</label>
                    <select class="form-control @error('client_id') is-invalid @enderror" 
                            id="client_id" name="client_id" required>
                        <option value="">Select Client</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" 
                                    {{ old('client_id', $invoice->client_id) == $client->id ? 'selected' : '' }}>
                                {{ $client->name }} ({{ $client->reference }})
                            </option>
                        @endforeach
                    </select>
                    @error('client_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="aipt_ref" class="form-label">AIPT Ref</label>
                    <input type="text" class="form-control @error('aipt_ref') is-invalid @enderror" 
                           id="aipt_ref" name="aipt_ref" value="{{ old('aipt_ref', $invoice->aipt_ref) }}" placeholder="e.g. AIPT-2024-001">
                    @error('aipt_ref')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="issuer_branch_id" class="form-label">Issuer Branch</label>
                    <select class="form-select select2 @error('issuer_branch_id') is-invalid @enderror" id="issuer_branch_id" name="issuer_branch_id" style="width:100%">
                        <option value="">— None —</option>
                        @foreach($issuerBranches ?? [] as $branch)
                            <option value="{{ $branch->id }}" @selected(old('issuer_branch_id', $invoice->issuer_branch_id) == $branch->id)>{{ $branch->name }}{{ $branch->code ? ' (' . $branch->code . ')' : '' }}</option>
                        @endforeach
                    </select>
                    @error('issuer_branch_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="invoice_date" class="form-label">Invoice Date *</label>
                    <input type="date" class="form-control @error('invoice_date') is-invalid @enderror" 
                                                           id="invoice_date" name="invoice_date" value="{{ old('invoice_date', $invoice->invoice_date ? $invoice->invoice_date->format('Y-m-d') : '') }}" required>
                    @error('invoice_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="status" class="form-label">Status *</label>
                    <select class="form-select select2 @error('status') is-invalid @enderror" 
                            id="status" name="status" style="width:100%" required>
                        <option value="draft" {{ old('status', $invoice->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="issued" {{ old('status', $invoice->status) == 'issued' ? 'selected' : '' }}>Issued</option>
                        <option value="paid" {{ old('status', $invoice->status) == 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="cancelled" {{ old('status', $invoice->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        <option value="paid_partial" {{ old('status', $invoice->status) == 'paid_partial' ? 'selected' : '' }}>Paid Partial</option>
                        <option value="non_paid" {{ old('status', $invoice->status) == 'non_paid' ? 'selected' : '' }}>Non Paid</option>
                    </select>
                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="tax_percentage" class="form-label">Tax Percentage</label>
                    <input type="number" step="0.01" class="form-control @error('tax_percentage') is-invalid @enderror" 
                           id="tax_percentage" name="tax_percentage" value="{{ old('tax_percentage', $invoice->tax_percentage) }}">
                    @error('tax_percentage')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="tax_amount" class="form-label">Tax Amount</label>
                    <input type="number" step="0.01" class="form-control @error('tax_amount') is-invalid @enderror" 
                           id="tax_amount" name="tax_amount" value="{{ old('tax_amount', $invoice->tax_amount) }}">
                    @error('tax_amount')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="discount_amount" class="form-label">Discount Amount</label>
                    <input type="number" step="0.01" class="form-control @error('discount_amount') is-invalid @enderror" 
                           id="discount_amount" name="discount_amount" value="{{ old('discount_amount', $invoice->discount_amount) }}">
                    @error('discount_amount')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="gross_amount" class="form-label">Gross Amount</label>
                    <input type="number" step="0.01" class="form-control @error('gross_amount') is-invalid @enderror" 
                           id="gross_amount" name="gross_amount" value="{{ old('gross_amount', $invoice->gross_amount) }}">
                    @error('gross_amount')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-12 mb-3">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea class="form-control @error('notes') is-invalid @enderror" 
                              id="notes" name="notes" rows="3">{{ old('notes', $invoice->notes) }}</textarea>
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
                    <div class="col-12 mb-3">
                        <label for="accounting_memo" class="form-label fw-bold">Accounting Memo (Internal)</label>
                        <textarea class="form-control @error('accounting_memo') is-invalid @enderror"
                                  id="accounting_memo"
                                  name="accounting_memo"
                                  rows="3"
                                  placeholder="Internal memo for accounting team only...">{{ old('accounting_memo', $invoice->accounting_memo) }}</textarea>
                        <div class="form-text text-muted">Visible to accounting team only.</div>
                        @error('accounting_memo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @endif
            </div>
            
            <div class="d-flex justify-content-between">
                <a href="{{ route('accounting.invoices.show', $invoice) }}" class="btn btn-secondary">
                    <i class="fas fa-times me-2"></i>Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Invoice
                </button>
            </div>
        </form>
    </div>
</div>
@endsection