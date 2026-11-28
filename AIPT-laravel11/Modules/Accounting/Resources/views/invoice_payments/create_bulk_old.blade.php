@extends('accounting::layouts.app')

@section('title', 'Bulk Payment')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">

            @if(config('app.debug'))
            <div class="alert alert-info">
                <strong>Debug Info:</strong><br>
                Payment Methods: {{ count($paymentMethods) }}<br>
                Total Invoices: {{ $invoices->count() }}<br>
                Clients with Outstanding Invoices: {{ $invoicesByClient->count() }}<br>
                @if($invoicesByClient->count() > 0)
                @php
                $firstClient = $clients->first();
                $firstClientInvoices = $invoicesByClient->first();
                @endphp
                Sample Client: {{ $firstClient->name ?? 'N/A' }} ({{ $firstClientInvoices->count() }} invoices)
                @endif
            </div>
            @endif

            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h3 class="card-title mb-0">
                        <i class="fas fa-money-bill-wave me-2"></i>
                        Bulk Payment for Multiple Invoices
                    </h3>
                </div>
                <div class="card-body">

                    <!-- Client Selection -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-user me-2"></i>Select Client
                            </h5>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="client_id" class="form-label fw-bold">
                                    Client <span class="text-danger">*</span>
                                </label>
                                <select class="form-select select2" id="client_id" name="client_id" style="width:100%" required>
                                    <option value="">Select a Client</option>
                                    @foreach($clientsWithInvoices as $client)
                                    <option value="{{ $client->id }}"
                                        {{ $selectedClientId == $client->id ? 'selected' : '' }}
                                        data-total-outstanding="{{ $client->invoices->where('status', '!=', 'cancelled')->sum('balance') }}">
                                        {{ $client->name }} ({{ $client->reference }}) -
                                        ${{ number_format($client->invoices->where('status', '!=', 'cancelled')->sum('balance'), 2) }} outstanding
                                    </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Select a client to view their outstanding invoices</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label fw-bold">Actions</label>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-primary" id="loadInvoices">
                                        <i class="fas fa-search me-1"></i> Load Invoices
                                    </button>
                                    <button type="button" class="btn btn-secondary" id="clearSelection">
                                        <i class="fas fa-times me-1"></i> Clear Selection
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('accounting.invoice_payments.store_bulk') }}" method="POST" id="bulkPaymentForm">
                        @csrf
                        <input type="hidden" name="client_id" id="form_client_id" value="{{ $selectedClientId }}">

                        <!-- Payment Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-info-circle me-2"></i>Payment Information
                                </h5>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="payment_method" class="form-label fw-bold">
                                        Payment Method <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select select2" id="payment_method" name="payment_method" style="width:100%" required>
                                        <option value="">Select Payment Method</option>
                                        @foreach($paymentMethods as $method)
                                        <option value="{{ $method }}">{{ ucfirst($method) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="currency" class="form-label fw-bold">
                                        Currency <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select select2" id="currency" name="currency" style="width:100%" required>
                                        <option value="USD">USD</option>
                                        <option value="SAR">SAR</option>
                                        <option value="EUR">EUR</option>
                                        <option value="GBP">GBP</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="exchange_rate" class="form-label fw-bold">
                                        Exchange Rate <span class="text-danger">*</span>
                                    </label>
                                    <input type="number" class="form-control" id="exchange_rate" name="exchange_rate"
                                        value="1.00000000" step="0.00000001" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="paid_on" class="form-label fw-bold">
                                        Payment Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" class="form-control" id="paid_on" name="paid_on"
                                        value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="transaction_ref" class="form-label fw-bold">Transaction Reference</label>
                                    <input type="text" class="form-control" id="transaction_ref" name="transaction_ref"
                                        placeholder="Enter transaction reference">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="bank_id" class="form-label fw-bold">Bank</label>
                                    <select class="form-select select2" id="bank_id" name="bank_id" style="width:100%">
                                        <option value="">— Select Bank —</option>
                                        @foreach($banks as $bank)
                                        <option value="{{ $bank->id }}">
                                            {{ $bank->name }}
                                            {{ $bank->country?->country_name ? ' — '.$bank->country->country_name : '' }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="total_received" class="form-label fw-bold">
                                        Total Amount Received from Client <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text" id="received-currency">USD</span>
                                        <input type="number" class="form-control" id="total_received" name="total_received"
                                            step="0.01" min="0" placeholder="0.00" value="" required>
                                    </div>
                                    <small class="text-muted">Enter the total amount you received from the client</small>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="form-label fw-bold">Total Outstanding Balance</label>
                                    <div class="input-group">
                                        <span class="input-group-text">USD</span>
                                        <input type="text" class="form-control" id="total-outstanding" readonly value="0.00">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="form-label fw-bold">Amount to Distribute</label>
                                    <div class="input-group">
                                        <span class="input-group-text">USD</span>
                                        <input type="text" class="form-control" id="amount-to-distribute" readonly value="0.00">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="form-label fw-bold">Remaining Balance</label>
                                    <div class="input-group">
                                        <span class="input-group-text">USD</span>
                                        <input type="text" class="form-control" id="remaining-balance" readonly value="0.00">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <!-- Invoice Selection Section -->
                        <div class="row mb-4" id="invoiceSelectionSection" style="display: {{ $selectedClientId ? 'block' : 'none' }};">
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="text-success mb-0">
                                        <i class="fas fa-file-invoice me-2"></i>Select Invoices for Payment
                                    </h5>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-info btn-sm" id="select-all">
                                            <i class="fas fa-check-square me-1"></i> Select All
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-sm" id="deselect-all">
                                            <i class="fas fa-square me-1"></i> Deselect All
                                        </button>
                                    </div>
                                </div>

                                @if($selectedClientId && $invoicesByClient->count() > 0)
                                @php $globalIndex = 0; @endphp
                                @foreach($invoicesByClient as $clientId => $clientInvoices)
                                @php
                                $client = $clients->get($clientId);
                                $clientTotal = $clientTotals[$clientId] ?? [];
                                @endphp

                                @if($client)
                                <div class="card mb-4 client-payment-card" data-client-id="{{ $clientId }}">
                                    <div class="card-header bg-light">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-0">
                                                    <i class="fas fa-user me-2"></i>
                                                    <strong>{{ $client->name }}</strong>
                                                    <span class="badge bg-primary ms-2">{{ $client->reference }}</span>
                                                </h6>
                                                <small class="text-muted">
                                                    {{ $clientTotal['invoice_count'] ?? 0 }} invoices •
                                                    Total Outstanding: ${{ number_format($clientTotal['total_outstanding'] ?? 0, 2) }}
                                                    @if(!empty($clientTotal['oldest_invoice']))
                                                    • Oldest: {{ $clientTotal['oldest_invoice']->format('M d, Y') }}
                                                    @endif
                                                </small>
                                            </div>
                                            <div>
                                                <button type="button" class="btn btn-outline-primary btn-sm select-client-invoices"
                                                    data-client-id="{{ $clientId }}">
                                                    <i class="fas fa-check me-1"></i> Select All for Client
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-sm mb-0 client-invoices-table">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th width="40">
                                                            <input type="checkbox" class="client-select-all" data-client-id="{{ $clientId }}">
                                                        </th>
                                                        <th>Invoice</th>
                                                        <th>Date</th>
                                                        <th>Total Amount</th>
                                                        <th> Orgin Balance</th>
                                                        <th>Balance USD</th>
                                                        <th>Balance SAR</th>

                                                        <th>Payment Amount</th>
                                                        <th>Distribution %</th>
                                                        <th>Notes</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    
                                                    @foreach($clientInvoices as $invoice)
                                                    <tr>
                                                        <td>
                                                            <input type="checkbox"
                                                                class="invoice-checkbox client-{{ $clientId }}-invoice"
                                                                data-invoice-id="{{ $invoice->id }}"
                                                                data-balance="{{ $invoice->balance }}"
                                                                data-client-id="{{ $clientId }}">
                                                        </td>
                                                        <td><strong>{{ $invoice->invoice_number }}</strong></td>
                                                        <td>{{ $invoice->invoice_date ? $invoice->invoice_date->format('M d, Y') : 'N/A' }}</td>
                                                        <td><span class="fw-bold">SAR{{ number_format($invoice->gross_amount, 2) }}</span></td>
                                                        <td><span class="fw-bold text-primary">SAR{{ number_format($invoice->balance, 2) }}</span></td>
                                            <td><span class="fw-bold text-primary">${{ number_format($invoice->balance_usd, 2) }}</span></td> 
                                        <td><span class="fw-bold text-primary">SAR{{ number_format($invoice->balance_sar, 2) }}</span></td> 

                                                        <td>
                                                            <input type="number" class="form-control payment-amount"
                                                                name="invoices[{{ $globalIndex }}][amount]"
                                                                step="0.01" min="0" max="{{ $invoice->balance_sar > 0 ? $invoice->balance_sar : $invoice->balance_usd }}"
                                                                placeholder="0.00" disabled>
                                                            <input type="hidden" name="invoices[{{ $globalIndex }}][invoice_id]"
                                                                value="{{ $invoice->id }}">
                                                        </td>
                                                        <td>
                                                            <span class="distribution-percentage text-muted">0%</span>
                                                        </td>
                                                        <td>
                                                            <input type="text" class="form-control"
                                                                name="invoices[{{ $globalIndex }}][notes]"
                                                                placeholder="Payment notes">
                                                        </td>
                                                    </tr>
                                                    @php $globalIndex++; @endphp
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                @endif
                                @endforeach

                                @elseif($selectedClientId)
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    No outstanding invoices found for the selected client.
                                    Any payment will be recorded as an account credit.
                                </div>
                                @else
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    Please select a client above to view their outstanding invoices.
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Credit notice when no invoices selected -->
                        <div class="alert alert-info d-none" id="creditNotice">
                            <i class="fas fa-info-circle me-2"></i>
                            No invoices selected. The full amount will be recorded as an <strong>account credit</strong> for this client.
                        </div>

                        <div class="row mt-4">
                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-primary btn-lg me-3" id="submit-btn" disabled>
                                    <i class="fas fa-save me-2"></i> Process Bulk Payment
                                </button>
                                <a href="{{ route('accounting.invoice_payments.index') }}" class="btn btn-secondary btn-lg">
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

<script>
document.addEventListener('DOMContentLoaded', function() {

    const invoiceCheckboxes = document.querySelectorAll('.invoice-checkbox');
    const totalReceivedInput = document.getElementById('total_received');
    const totalOutstandingInput = document.getElementById('total-outstanding');
    const amountToDistributeInput = document.getElementById('amount-to-distribute');
    const remainingBalanceInput = document.getElementById('remaining-balance');
    const submitBtn = document.getElementById('submit-btn');
    const currencySelect = document.getElementById('currency');
    const receivedCurrencySpan = document.getElementById('received-currency');
    const creditNotice = document.getElementById('creditNotice');
    const clientSelect = document.getElementById('client_id');
    const formClientIdInput = document.getElementById('form_client_id');

    function syncClientIdToForm() {
        if (!clientSelect || !formClientIdInput) return;
        formClientIdInput.value = clientSelect.value || '';
    }

    // ─── Calculate total outstanding from checked invoices ───────────────────
    function calculateTotalOutstanding() {
        let total = 0;
        invoiceCheckboxes.forEach(cb => {
            if (cb.checked) total += parseFloat(cb.dataset.balance) || 0;
        });
        if (totalOutstandingInput) totalOutstandingInput.value = total.toFixed(2);
        return total;
    }

    // ─── Distribute total received across selected invoices ──────────────────
    function distributeAmount() {
        const totalReceived = parseFloat(totalReceivedInput.value) || 0;
        const totalOutstanding = calculateTotalOutstanding();

        if (totalOutstanding === 0) {
            if (amountToDistributeInput) amountToDistributeInput.value = '0.00';
            if (remainingBalanceInput) remainingBalanceInput.value = totalReceived.toFixed(2);
            if (submitBtn) submitBtn.disabled = totalReceived <= 0;
            if (creditNotice) {
                creditNotice.classList.toggle('d-none', totalReceived <= 0);
            }
            return;
        }

        if (creditNotice) creditNotice.classList.add('d-none');

        // اطرح الحقول اليدوية الأول
        let remaining = totalReceived;
        invoiceCheckboxes.forEach(cb => {
            if (cb.checked) {
                const row = cb.closest('tr');
                const paymentInput = row.querySelector('.payment-amount');
                if (paymentInput && paymentInput.dataset.manual) {
                    remaining -= parseFloat(paymentInput.value) || 0;
                }
            }
        });

        // وزع الباقي على الحقول التلقائية بالترتيب
        let distributedAmount = 0;
        invoiceCheckboxes.forEach(cb => {
            if (cb.checked) {
                const balance = parseFloat(cb.dataset.balance) || 0;
                const row = cb.closest('tr');
                const paymentInput = row.querySelector('.payment-amount');
                const distSpan = row.querySelector('.distribution-percentage');

                let payment;
                if (paymentInput && paymentInput.dataset.manual) {
                    payment = parseFloat(paymentInput.value) || 0;
                } else {
                    payment = Math.max(0, Math.min(balance, remaining));
                    remaining -= payment;
                    if (paymentInput) paymentInput.value = payment.toFixed(2);
                }

                distributedAmount += payment;

                if (distSpan) {
                    const pct = balance > 0 ? ((payment / balance) * 100).toFixed(1) : '0.0';
                    distSpan.textContent = `${pct}%`;
                    distSpan.className = `distribution-percentage ${payment > 0 ? 'text-success' : 'text-muted'}`;
                }
            }
        });

        if (amountToDistributeInput) amountToDistributeInput.value = distributedAmount.toFixed(2);
        if (remainingBalanceInput) remainingBalanceInput.value = (totalReceived - distributedAmount).toFixed(2);
        if (submitBtn) submitBtn.disabled = totalReceived <= 0;
    }

    // ─── Enable / disable payment input per row ──────────────────────────────
    function enablePaymentAmount(cb) {
        const paymentInput = cb.closest('tr').querySelector('.payment-amount');
        if (paymentInput) {
            const totalReceived = parseFloat(totalReceivedInput.value) || 0;

            // احسب الرصيد المستخدم في باقي الحقول
            let usedAmount = 0;
            invoiceCheckboxes.forEach(other => {
                if (other.checked && other !== cb) {
                    const otherInput = other.closest('tr').querySelector('.payment-amount');
                    if (otherInput && otherInput.value) {
                        usedAmount += parseFloat(otherInput.value) || 0;
                    }
                }
            });

            const remaining = totalReceived - usedAmount;

            if (remaining <= 0) {
                cb.checked = false;
                alert('No remaining balance to distribute.');
                return;
            }

            paymentInput.disabled = false;
        }
    }

    function disablePaymentAmount(cb) {
        const row = cb.closest('tr');
        const paymentInput = row.querySelector('.payment-amount');
        const distSpan = row.querySelector('.distribution-percentage');
        if (paymentInput) {
            paymentInput.disabled = true;
            paymentInput.value = '';
            delete paymentInput.dataset.manual;
        }
        if (distSpan) {
            distSpan.textContent = '0%';
            distSpan.className = 'distribution-percentage text-muted';
        }
    }

    // ─── لما المستخدم يعدل حقل يدوياً ───────────────────────────────────────
    document.querySelectorAll('.payment-amount').forEach(input => {
        input.addEventListener('input', function() {
            const val = parseFloat(this.value);
            const balance = parseFloat(this.closest('tr').querySelector('.invoice-checkbox')?.dataset.balance) || 0;

            // مينفعش يحط أكبر من الفاتورة
            if (!isNaN(val) && val > balance) {
                this.value = balance.toFixed(2);
                alert(`Payment amount cannot exceed the invoice balance of ${balance.toFixed(2)}.`);
            }

            if (!isNaN(parseFloat(this.value)) && parseFloat(this.value) >= 0) {
                this.dataset.manual = '1';
            } else {
                delete this.dataset.manual;
            }

            distributeAmount();
        });
    });

    // ─── Select / Deselect All ───────────────────────────────────────────────
    document.getElementById('select-all').addEventListener('click', function() {
        invoiceCheckboxes.forEach(cb => {
            cb.checked = true;
            enablePaymentAmount(cb);
        });
        distributeAmount();
    });

    document.getElementById('deselect-all').addEventListener('click', function() {
        invoiceCheckboxes.forEach(cb => {
            cb.checked = false;
            disablePaymentAmount(cb);
        });
        distributeAmount();
    });

    // ─── Per-client select-all buttons ───────────────────────────────────────
    document.querySelectorAll('.select-client-invoices').forEach(btn => {
        btn.addEventListener('click', function() {
            const clientId = this.dataset.clientId;
            document.querySelectorAll(`.client-${clientId}-invoice`).forEach(cb => {
                cb.checked = true;
                enablePaymentAmount(cb);
            });
            distributeAmount();
        });
    });

    // ─── Per-client header checkboxes ────────────────────────────────────────
    document.querySelectorAll('.client-select-all').forEach(headerCb => {
        headerCb.addEventListener('change', function() {
            const clientId = this.dataset.clientId;
            document.querySelectorAll(`.client-${clientId}-invoice`).forEach(cb => {
                cb.checked = this.checked;
                this.checked ? enablePaymentAmount(cb) : disablePaymentAmount(cb);
            });
            distributeAmount();
        });
    });

    // ─── Individual invoice checkboxes ───────────────────────────────────────
    invoiceCheckboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            this.checked ? enablePaymentAmount(this) : disablePaymentAmount(this);
            distributeAmount();
        });
    });

    // ─── Total received input ────────────────────────────────────────────────
    totalReceivedInput.addEventListener('input', distributeAmount);

    // ─── Currency change ─────────────────────────────────────────────────────
    currencySelect.addEventListener('change', function() {
        receivedCurrencySpan.textContent = this.value;
    });

    // ─── Load Invoices button ─────────────────────────────────────────────────
    document.getElementById('loadInvoices').addEventListener('click', function() {
        const clientId = document.getElementById('client_id').value;
        if (!clientId) {
            alert('Please select a client first.');
            return;
        }
        document.getElementById('form_client_id').value = clientId;
        const url = new URL(window.location);
        url.searchParams.set('client_id', clientId);
        window.location.href = url.toString();
    });

    // ─── Clear Selection button ───────────────────────────────────────────────
    document.getElementById('clearSelection').addEventListener('click', function() {
        document.getElementById('client_id').value = '';
        document.getElementById('form_client_id').value = '';
        const url = new URL(window.location);
        url.searchParams.delete('client_id');
        window.location.href = url.toString();
    });

    // ─── Auto-show invoice section if client pre-selected ────────────────────
    if (document.getElementById('client_id').value) {
        document.getElementById('invoiceSelectionSection').style.display = 'block';
    }

    // ─── Form submission validation ───────────────────────────────────────────
    document.getElementById('bulkPaymentForm').addEventListener('submit', function(e) {
        syncClientIdToForm();

        const totalReceived = parseFloat(totalReceivedInput.value) || 0;

        if (totalReceived <= 0) {
            e.preventDefault();
            alert('Please enter a valid total amount received.');
            return false;
        }

        let hasEmptyAmounts = false;
        invoiceCheckboxes.forEach(cb => {
            if (cb.checked) {
                const paymentInput = cb.closest('tr').querySelector('.payment-amount');
                if (paymentInput && (!paymentInput.value || parseFloat(paymentInput.value) <= 0)) {
                    hasEmptyAmounts = true;
                    paymentInput.classList.add('is-invalid');
                } else if (paymentInput) {
                    paymentInput.classList.remove('is-invalid');
                }
            }
        });

        if (hasEmptyAmounts) {
            e.preventDefault();
            alert('Please ensure all selected invoices have valid payment amounts.');
            return false;
        }

        const anyChecked = [...invoiceCheckboxes].some(cb => cb.checked);
        if (!anyChecked) {
            const confirmed = confirm(
                `No invoices selected.\n\nThe full amount of ${totalReceived.toFixed(2)} will be recorded as an account credit.\n\nDo you want to continue?`
            );
            if (!confirmed) {
                e.preventDefault();
                return false;
            }
        }
    });

    // Ensure hidden input matches dropdown on load
    syncClientIdToForm();

    document.getElementById('client_id').addEventListener('change', function() {
        const clientId = this.value;
        syncClientIdToForm();

        const url = new URL(window.location);
        if (clientId) {
            url.searchParams.set('client_id', clientId);
        } else {
            url.searchParams.delete('client_id');
        }

        window.location.href = url.toString();
    });

    // ─── Init ─────────────────────────────────────────────────────────────────
    setTimeout(distributeAmount, 100);
});

    /*document.addEventListener('DOMContentLoaded', function () {

    const invoiceCheckboxes      = document.querySelectorAll('.invoice-checkbox');
    const totalReceivedInput     = document.getElementById('total_received');
    const remainingBalanceInput  = document.getElementById('remaining-balance');
    const amountToDistributeInput= document.getElementById('amount-to-distribute');
    const submitBtn              = document.getElementById('submit-btn');
    const currencySelect         = document.getElementById('currency');
    const receivedCurrencySpan   = document.getElementById('received-currency');

    // ===============================
    // Helpers
    // ===============================
    function getTotalReceived() {
        return Math.max(parseFloat(totalReceivedInput.value) || 0, 0);
    }

    function getSelected() {
        return [...invoiceCheckboxes].filter(cb => cb.checked);
    }

    // ===============================
    // Enable / Disable row
    // ===============================
    function enableRow(cb) {
        const input = cb.closest('tr').querySelector('.payment-amount');
        if (!input) return;

        input.disabled = false;
        input.dataset.locked = "0";

        if (!input.value || parseFloat(input.value) <= 0) {
            input.value = parseFloat(cb.dataset.balance).toFixed(2);
        }

        input.addEventListener('input', function () {
            this.dataset.locked = "1";
        });
    }

    function disableRow(cb) {
        const row = cb.closest('tr');
        const input = row.querySelector('.payment-amount');
        const span  = row.querySelector('.distribution-percentage');

        if (input) {
            input.disabled = true;
            input.value = '';
            input.dataset.locked = "0";
        }

        if (span) {
            span.textContent = '0%';
        }
    }

    // ===============================
    // FIFO DISTRIBUTION (MAIN ENGINE)
    // ===============================
    function distributeAmount() {

        const totalReceived = getTotalReceived();
        let remaining = totalReceived;

        const selected = getSelected()
            .map(cb => ({
                cb,
                balance: parseFloat(cb.dataset.balance) || 0,
                date: cb.dataset.date || null
            }))
            // FIFO: أقدم أولاً
            .sort((a, b) => new Date(a.date) - new Date(b.date));

        let totalOutstanding = selected.reduce((sum, i) => sum + i.balance, 0);

        if (amountToDistributeInput) {
            amountToDistributeInput.value = totalOutstanding.toFixed(2);
        }

        selected.forEach(item => {

            const cb = item.cb;
            const balance = item.balance;

            const row = cb.closest('tr');
            const input = row.querySelector('.payment-amount');
            const span  = row.querySelector('.distribution-percentage');

            if (!input || input.dataset.locked === "1") return;

            let pay = 0;

            if (remaining <= 0) {
                pay = 0;
            }
            else if (balance > remaining) {
                pay = remaining;
            }
            else {
                pay = balance;
            }

            remaining -= pay;

            input.value = pay.toFixed(2);

            if (span) {
                const pct = balance ? ((pay / balance) * 100).toFixed(1) : 0;
                span.textContent = pct + '%';
            }
        });

        if (remainingBalanceInput) {
            remainingBalanceInput.value = remaining.toFixed(2);
        }

        if (submitBtn) {
            submitBtn.disabled = totalReceived <= 0;
        }
    }

    // ===============================
    // SELECT / DESELECT (NO RESTRICTION BUG)
    // ===============================
    invoiceCheckboxes.forEach(cb => {

        cb.addEventListener('change', function () {

            // ❌ مفيش منع اختيار نهائيًا
            // التحكم كله في التوزيع فقط

            if (this.checked) {
                enableRow(this);
            } else {
                disableRow(this);
            }

            distributeAmount();
        });
    });

    // ===============================
    // SELECT ALL / NONE
    // ===============================
    document.getElementById('select-all').addEventListener('click', function () {
        invoiceCheckboxes.forEach(cb => {
            cb.checked = true;
            enableRow(cb);
        });
        distributeAmount();
    });

    document.getElementById('deselect-all').addEventListener('click', function () {
        invoiceCheckboxes.forEach(cb => {
            cb.checked = false;
            disableRow(cb);
        });
        distributeAmount();
    });

    // ===============================
    // INPUT EVENTS
    // ===============================
    totalReceivedInput.addEventListener('input', distributeAmount);

    currencySelect.addEventListener('change', function () {
        receivedCurrencySpan.textContent = this.value;
    });

    // ===============================
    // INIT
    // ===============================
    setTimeout(distributeAmount, 200);

});*/
</script>
@endsection