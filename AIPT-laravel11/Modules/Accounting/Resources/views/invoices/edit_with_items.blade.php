@extends('accounting::layouts.app')

@section('title', 'Edit Invoice with Items and Adders - #' . $invoice->invoice_number)

@section('content')
<div class="container-fluid create-with-items-page">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h3 class="card-title mb-0">
                        <i class="fas fa-file-invoice me-2"></i>
                        Edit Invoice with Items and Adders - #{{ $invoice->invoice_number }}
                    </h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('accounting.invoices.update_with_items', $invoice) }}" method="POST" id="invoiceForm" data-applicable-fee-url="{{ route('accounting.invoices.applicable_fee', [], false) }}">
                        @csrf
                        @method('PUT')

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
                                                {{ old('client_id', $invoice->client_id) == $client->id ? 'selected' : '' }}>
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
                                           value="{{ old('client_ref', $invoice->client_ref) }}" placeholder="Enter client reference">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="aipt_ref" class="form-label fw-bold">AIPT Ref</label>
                                    <input type="text" class="form-control" id="aipt_ref" name="aipt_ref"
                                           value="{{ old('aipt_ref', $invoice->aipt_ref) }}" placeholder="e.g. AIPT-2024-001">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="invoice_number" class="form-label fw-bold">Invoice Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="invoice_number" name="invoice_number"
                                           value="{{ old('invoice_number', $invoice->invoice_number) }}" required readonly>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="invoice_date" class="form-label fw-bold">Invoice Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="invoice_date" name="invoice_date"
                                           value="{{ old('invoice_date', $invoice->invoice_date ? $invoice->invoice_date->format('Y-m-d') : date('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="issuer_branch_id" class="form-label fw-bold">Issuer Branch</label>
                                    <select class="form-select select2" id="issuer_branch_id" name="issuer_branch_id" style="width:100%">
                                        <option value="">— None —</option>
                                        @foreach($issuerBranches ?? [] as $branch)
                                            <option value="{{ $branch->id }}" @selected(old('issuer_branch_id', $invoice->issuer_branch_id) == $branch->id)>{{ $branch->name }}{{ $branch->code ? ' (' . $branch->code . ')' : '' }}</option>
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
                                        <option value="draft" {{ old('status', $invoice->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                                        <option value="issued" {{ old('status', $invoice->status) == 'issued' ? 'selected' : '' }}>Issued</option>
                                        <option value="paid" {{ old('status', $invoice->status) == 'paid' ? 'selected' : '' }}>Paid</option>
                                        <option value="cancelled" {{ old('status', $invoice->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                        <option value="paid_partial" {{ old('status', $invoice->status) == 'paid_partial' ? 'selected' : '' }}>Paid Partial</option>
                                        <option value="non_paid" {{ old('status', $invoice->status) == 'non_paid' ? 'selected' : '' }}>Non Paid</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="notes" class="form-label fw-bold">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Enter any additional notes...">{{ old('notes', $invoice->notes) }}</textarea>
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
                                    <textarea class="form-control" id="accounting_memo" name="accounting_memo" rows="3" placeholder="Internal memo for accounting team only...">{{ old('accounting_memo', $invoice->accounting_memo) }}</textarea>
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
                                    @php
                                        $items = $invoice->invoiceItems;
                                        if ($items->isEmpty()) {
                                            $items = collect([(object)[
                                                'description' => '', 'quantity' => 1, 'from_amount' => 0, 'from_currency' => 'USD',
                                                'exchange_rate' => 1, 'to_amount' => 0, 'line_net' => 0, 'tax_percentage' => 0, 'tax_value' => 0,
                                                'line_gross' => 0, 'acc_sections_id' => null, 'acc_services_id' => null
                                            ]]);
                                        }
                                    @endphp
                                    @foreach($items as $idx => $item)
                                    <div class="item-row card mb-3">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Description <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="items[{{ $idx }}][description]" placeholder="Enter item description" value="{{ old('items.'.$idx.'.description', $item->description ?? '') }}" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Qty <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control quantity" name="items[{{ $idx }}][quantity]" value="{{ old('items.'.$idx.'.quantity', $item->quantity ?? 1) }}" min="1" step="1" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Official fees <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control fees" name="items[{{ $idx }}][fees]" step="0.01" min="0" placeholder="0.00" value="{{ old('items.'.$idx.'.fees', $item->from_amount ?? 0) }}" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Attorney fees <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control attorney-fees" name="items[{{ $idx }}][attorney_fees]" step="0.01" min="0" placeholder="0.00" value="{{ old('items.'.$idx.'.attorney_fees', 0) }}" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Currency <span class="text-danger">*</span></label>
                                                        <select class="form-select currency" name="items[{{ $idx }}][currency]" data-prefill-currency="{{ old('items.'.$idx.'.currency', $item->from_currency ?? 'USD') }}" required>
                                                            <option value="">Select Currency</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-1">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Tax % <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control tax-percentage" name="items[{{ $idx }}][tax_percentage]" value="{{ old('items.'.$idx.'.tax_percentage', $item->tax_percentage ?? 0) }}" step="0.01" min="0" max="100" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mt-3">
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">Section</label>
                                                        <select class="form-select select2" name="items[{{ $idx }}][acc_sections_id]" style="width:100%">
                                                            <option value="">Select Section</option>
                                                            @foreach($sections as $section)
                                                                <option value="{{ $section->id }}" @selected(old('items.'.$idx.'.acc_sections_id', $item->acc_sections_id ?? '') == $section->id)>{{ $section->section_name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label">Service</label>
                                                        <select class="form-select select2" name="items[{{ $idx }}][acc_services_id]" style="width:100%">
                                                            <option value="">Select Service</option>
                                                            @foreach($services as $service)
                                                                <option value="{{ $service->id }}" @selected(old('items.'.$idx.'.acc_services_id', $item->acc_services_id ?? '') == $service->id)>{{ $service->service_name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label class="form-label">Remark</label>
                                                        <textarea class="form-control" name="items[{{ $idx }}][note]" rows="2" placeholder="Enter item remark...">{{ old('items.'.$idx.'.note', '') }}</textarea>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mt-3">
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Exchange Rate</label>
                                                        <input type="number" class="form-control exchange-rate" name="items[{{ $idx }}][exchange_rate]" step="0.00000001" value="{{ old('items.'.$idx.'.exchange_rate', $item->exchange_rate ?? 1) }}" readonly>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Value (USD)</label>
                                                        <input type="number" class="form-control value-usd" name="items[{{ $idx }}][value_usd]" step="0.00000001" value="{{ old('items.'.$idx.'.value_usd', $item->to_amount ?? 0) }}" readonly>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Line Net <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control line-net" name="items[{{ $idx }}][line_net]" step="0.01" min="0" placeholder="0.00" value="{{ old('items.'.$idx.'.line_net', $item->line_net ?? 0) }}" required readonly>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Tax Amount <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control tax-amount" name="items[{{ $idx }}][tax_amount]" step="0.01" min="0" placeholder="0.00" value="{{ old('items.'.$idx.'.tax_amount', $item->tax_value ?? 0) }}" required readonly>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Total Per Item <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control total-per-item" name="items[{{ $idx }}][total_per_item]" value="{{ old('items.'.$idx.'.total_per_item', $item->line_gross ?? 0) }}" readonly placeholder="0.00">
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Total (USD)</label>
                                                        <input type="number" class="form-control total-usd" name="items[{{ $idx }}][total_usd]" step="0.00000001" value="{{ old('items.'.$idx.'.total_usd', $item->to_amount ?? 0) }}" readonly>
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
                                    @endforeach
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
                                    @foreach($invoice->adders as $aIdx => $adder)
                                    <div class="adder-row card mb-3">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Name <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="adders[{{ $aIdx }}][name]" placeholder="Enter adder name" value="{{ old('adders.'.$aIdx.'.name', $adder->name) }}" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Type <span class="text-danger">*</span></label>
                                                        <select class="form-select select2" name="adders[{{ $aIdx }}][type]" style="width:100%" required>
                                                            <option value="charge" {{ old('adders.'.$aIdx.'.type', $adder->type) == 'charge' ? 'selected' : '' }}>Charge</option>
                                                            <option value="discount" {{ old('adders.'.$aIdx.'.type', $adder->type) == 'discount' ? 'selected' : '' }}>Discount</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Amount <span class="text-danger">*</span></label>
                                                        <input type="number" class="form-control adder-amount" name="adders[{{ $aIdx }}][amount]" step="0.01" min="0" placeholder="0.00" value="{{ old('adders.'.$aIdx.'.amount', $adder->amount) }}" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Currency <span class="text-danger">*</span></label>
                                                        <select class="form-select select2 currency" name="adders[{{ $aIdx }}][currency]" style="width:100%" data-prefill-currency="{{ old('adders.'.$aIdx.'.currency', $adder->currency ?? 'USD') }}" required>
                                                            <option value="">Select Currency</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">Percentage</label>
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input is-percentage" name="adders[{{ $aIdx }}][is_percentage]" value="1" {{ old('adders.'.$aIdx.'.is_percentage', $adder->is_percentage) ? 'checked' : '' }}>
                                                            <label class="form-check-label">Is Percentage</label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-1">
                                                    <div class="form-group">
                                                        <label class="form-label fw-bold">USD Value</label>
                                                        <input type="number" class="form-control adder-usd" name="adders[{{ $aIdx }}][usd_value]" step="0.00000001" value="{{ old('adders.'.$aIdx.'.usd_value', $adder->currency === 'USD' ? $adder->amount : 0) }}" readonly>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mt-3">
                                                <div class="col-12 text-end">
                                                    <button type="button" class="btn btn-danger btn-sm remove-adder">
                                                        <i class="fas fa-trash me-1"></i> Remove Adder
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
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
                                    <i class="fas fa-save me-2"></i> Update Invoice
                                </button>
                                <a href="{{ route('accounting.invoices.show', $invoice) }}" class="btn btn-secondary btn-lg me-3">
                                    <i class="fas fa-times me-2"></i> Cancel
                                </a>
                                <a href="{{ route('accounting.invoices.index') }}" class="btn btn-outline-secondary btn-lg">
                                    <i class="fas fa-arrow-left me-2"></i> Back to List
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
