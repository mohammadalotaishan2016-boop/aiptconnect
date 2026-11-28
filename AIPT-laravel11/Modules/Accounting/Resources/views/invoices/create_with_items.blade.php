@extends('accounting::layouts.app')

@section('title', 'Create Invoice with Items and Adders')

@section('content')
<div class="container-fluid create-with-items-page">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h3 class="card-title mb-0">
                        <i class="fas fa-file-invoice me-2"></i>
                        Create Invoice with Items and Adders
                    </h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('accounting.invoices.store_with_items') }}" method="POST" id="invoiceForm" data-applicable-fee-url="{{ route('accounting.invoices.applicable_fee', [], false) }}">
                        @csrf
                        
                        <!-- Invoice Basic Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-info-circle me-2"></i>Invoice Information
                                </h5>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="client_id" class="form-label fw-bold">Client <span class="text-danger">*</span></label>
                                    <select class="form-select select2" id="client_id" name="client_id" style="width:100%" required>
                                        <option value="">Select Client</option>
                                        @foreach($clients as $client)
                                            <option value="{{ $client->id }}"
                                                data-client-reference="{{ $client->reference }}"
                                                {{ (string) old('client_id', request('client_id')) === (string) $client->id ? 'selected' : '' }}>
                                                {{ $client->name }} ({{ $client->reference }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="client_ref" class="form-label fw-bold">Client Ref</label>
                                    <input type="text" class="form-control" id="client_ref" name="client_ref" 
                                           value="{{ old('client_ref') }}" placeholder="Enter client reference">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="aipt_ref" class="form-label fw-bold">AIPT Ref</label>
                                    <input type="text" class="form-control" id="aipt_ref" name="aipt_ref" 
                                           value="{{ old('aipt_ref') }}" placeholder="e.g. AIPT-2024-001">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="invoice_number" class="form-label fw-bold">Invoice Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="invoice_number" name="invoice_number" 
                                           value="{{ old('invoice_number', 'INV-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT)) }}" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="invoice_date" class="form-label fw-bold">Invoice Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="invoice_date" name="invoice_date" 
                                           value="{{ old('invoice_date', date('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="issuer_branch_id" class="form-label fw-bold">Issuer Branch</label>
                                    <select class="form-select select2" id="issuer_branch_id" name="issuer_branch_id" style="width:100%">
                                        <option value="">— None —</option>
                                        @foreach($issuerBranches ?? [] as $branch)
                                            <option value="{{ $branch->id }}" @selected(old('issuer_branch_id') == $branch->id)>{{ $branch->name }}{{ $branch->code ? ' (' . $branch->code . ')' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="status" class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                                    <select class="form-select select2" id="status" name="status" style="width:100%" required>
                                        <option value="draft" {{ old('status', 'draft') === 'draft' ? 'selected' : '' }}>Draft</option>
                                        <option value="issued" {{ old('status') === 'issued' ? 'selected' : '' }}>Issued</option>
                                        <option value="paid" {{ old('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                                        <option value="cancelled" {{ old('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                        <option value="paid_partial" {{ old('status') === 'paid_partial' ? 'selected' : '' }}>Paid Partial</option>
                                        <option value="non_paid" {{ old('status') === 'non_paid' ? 'selected' : '' }}>Non Paid</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="notes" class="form-label fw-bold">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Enter any additional notes...">{{ old('notes') }}</textarea>
                                </div>
                            </div>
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
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="form-group">
                                    <label for="accounting_memo" class="form-label fw-bold">Accounting Memo (Internal)</label>
                                    <textarea class="form-control" id="accounting_memo" name="accounting_memo" rows="3" placeholder="Internal memo for accounting team only...">{{ old('accounting_memo') }}</textarea>
                                    <div class="form-text text-muted">Visible to accounting team only.</div>
                                </div>
                            </div>
                        </div>
                        @endif

                        <hr class="my-4">

                        <!-- Invoice Items -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="text-success mb-0">
                                        <i class="fas fa-list me-2"></i>Invoice Items
                                    </h5>
                                    <button type="button" class="btn btn-success btn-sm" id="add-item">
                                        <i class="fas fa-plus me-1"></i> Add Item
                                    </button>
                                </div>
                                <div id="invoice-items">
                                    <div class="item-row card mb-3">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Description <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="items[0][description]" placeholder="Enter item description" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Qty <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control quantity" name="items[0][quantity]" 
                                                               value="1" min="1" step="1" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Official fees <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control fees" name="items[0][fees]" 
                                                               step="0.01" min="0" placeholder="0.00" value="0" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Attorney fees <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control attorney-fees" name="items[0][attorney_fees]" 
                                                               step="0.01" min="0" placeholder="0.00" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Currency <span class="text-danger">*</span></label>
                                                        <select class="form-select currency" name="items[0][currency]" required>
                                                            <option value="">Select Currency</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-1">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Tax % <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control tax-percentage" name="items[0][tax_percentage]" 
                                                               value="0" step="0.01" min="0" max="100" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mt-3">
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">Section</label>
                                                        <select class="form-select select2" name="items[0][acc_sections_id]" style="width:100%">
                                                            <option value="">Select Section</option>
                                                            @foreach($sections as $section)
                                                                <option value="{{ $section->id }}">{{ $section->section_name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">Service</label>
                                                        <select class="form-select select2" name="items[0][acc_services_id]" style="width:100%">
                                                            <option value="">Select Service</option>
                                                            @foreach($services as $service)
                                                                <option value="{{ $service->id }}">{{ $service->service_name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Remark</label>
                                                        <textarea class="form-control" name="items[0][note]" rows="2" placeholder="Enter item remark..."></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mt-3">
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Exchange Rate</label>
                                                        <input type="number" class="form-control exchange-rate" name="items[0][exchange_rate]" 
                                                               step="0.00000001" value="1.00000000" readonly>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Value (USD)</label>
                                                        <input type="number" class="form-control value-usd" name="items[0][value_usd]" 
                                                               step="0.00000001" readonly>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Line Net <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control line-net" name="items[0][line_net]" 
                                                               step="0.01" min="0" placeholder="0.00" required readonly>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Tax Amount <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control tax-amount" name="items[0][tax_amount]" 
                                                               step="0.01" min="0" placeholder="0.00" required readonly>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Total Per Item <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control total-per-item" name="items[0][total_per_item]" 
                                                               readonly placeholder="0.00">
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Total (USD)</label>
                                                        <input type="number" class="form-control total-usd" name="items[0][total_usd]" 
                                                               step="0.00000001" readonly>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mt-3">
                                                <div class="col-12 text-end">
                                                    <button type="button" class="btn btn-danger btn-sm remove-item">
                                                        <i class="fas fa-trash me-1"></i> Remove Item
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <!-- Invoice Adders -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="text-info mb-0">
                                        <i class="fas fa-plus-minus me-2"></i>Charges & Discounts
                                    </h5>
                                    <button type="button" class="btn btn-info btn-sm" id="add-adder">
                                        <i class="fas fa-plus me-1"></i> Add Charge/Discount
                                    </button>
                                </div>
                                <div id="invoice-adders">
                                    <!-- Adders will be added here dynamically -->
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <!-- Totals Summary -->
                        <div class="row">
                            <div class="col-md-6 offset-md-6">
                                <div class="card bg-light">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0">
                                            <i class="fas fa-calculator me-2"></i>Invoice Summary
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row mb-2">
                                            <div class="col-6">
                                                <strong>Subtotal:</strong>
                                            </div>
                                            <div class="col-6 text-end">
                                                <span id="subtotal" class="fw-bold">0.00</span>
                                            </div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-6">
                                                <strong>Total Adders:</strong>
                                            </div>
                                            <div class="col-6 text-end">
                                                <span id="total-adders" class="fw-bold">0.00</span>
                                            </div>
                                        </div>
                                        <hr>
                                        <div class="row">
                                            <div class="col-6">
                                                <strong class="text-primary">Gross Amount:</strong>
                                            </div>
                                            <div class="col-6 text-end">
                                                <span id="gross-amount" class="fw-bold text-primary fs-5">0.00</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-primary btn-lg me-3">
                                    <i class="fas fa-save me-2"></i> Create Invoice
                                </button>
                                <a href="{{ route('accounting.invoices.index') }}" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-arrow-left me-2"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('accounting::invoices.partials.invoice_with_items_scripts')
@endsection 