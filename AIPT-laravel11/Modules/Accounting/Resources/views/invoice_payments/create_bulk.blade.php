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
                    $firstClient        = $clients->first();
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

                    {{-- ─── Client Selection (outside form, used only for loading) ─── --}}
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
                                <select class="form-select select2" id="client_id" name="client_id"
                                        style="width:100%" required>
                                    <option value="">Select a Client</option>
                                    @foreach($clientsWithInvoices as $client)
                                    @php
                                        $outstandingUsd = $client->invoices
                                            ->where('status', '!=', 'cancelled')
                                            ->sum('balance_usd');
                                        $outstandingSar = $client->invoices
                                            ->where('status', '!=', 'cancelled')
                                            ->sum('balance_sar');
                                    @endphp
                                    <option value="{{ $client->id }}"
                                        {{ $selectedClientId == $client->id ? 'selected' : '' }}
                                        data-outstanding-usd="{{ $outstandingUsd }}"
                                        data-outstanding-sar="{{ $outstandingSar }}">
                                        {{ $client->name }} ({{ $client->reference }}) —
                                        ${{ number_format($outstandingUsd, 2) }} USD /
                                        SAR {{ number_format($outstandingSar, 2) }} outstanding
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

                    {{-- ─── Main Form ─── --}}
                    <form action="{{ route('accounting.invoice_payments.store_bulk') }}"
                          method="POST" id="bulkPaymentForm">
                        @csrf
                        {{-- client_id hidden – kept in sync with the dropdown above --}}
                        <input type="hidden" name="client_id" id="form_client_id"
                               value="{{ $selectedClientId }}">

                        {{-- ─── Payment Information ─── --}}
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
                                    <select class="form-select select2" id="payment_method"
                                            name="payment_method" style="width:100%" required>
                                        <option value="">Select Payment Method</option>
                                        @foreach($paymentMethods as $method)
                                        <option value="{{ $method }}">{{ ucfirst($method) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{--
                                currency: the currency the CLIENT PAYS IN.
                                This drives which balance column we use for distribution.
                            --}}
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="currency" class="form-label fw-bold">
                                        Payment Currency <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select select2" id="currency"
                                            name="currency" style="width:100%" required>
                                        <option value="USD">USD</option>
                                        <option value="SAR">SAR</option>
                                        <option value="EUR">EUR</option>
                                        <option value="GBP">GBP</option>
                                    </select>
                                    <small class="text-muted">Determines which balance column is used for distribution</small>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="exchange_rate" class="form-label fw-bold">
                                        Exchange Rate <span class="text-danger">*</span>
                                    </label>
                                    <input type="number" class="form-control" id="exchange_rate"
                                           name="exchange_rate" value="1.00000000"
                                           step="0.00000001" min="0" required>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="paid_on" class="form-label fw-bold">
                                        Payment Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" class="form-control" id="paid_on"
                                           name="paid_on" value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="transaction_ref" class="form-label fw-bold">
                                        Transaction Reference
                                    </label>
                                    <input type="text" class="form-control" id="transaction_ref"
                                           name="transaction_ref"
                                           placeholder="Enter transaction reference">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="bank_id" class="form-label fw-bold">Bank</label>
                                    <select class="form-select select2" id="bank_id"
                                            name="bank_id" style="width:100%">
                                        <option value="">— Select Bank —</option>
                                        @foreach($banks as $bank)
                                        <option value="{{ $bank->id }}">
                                            {{ $bank->name }}
                                            {{ $bank->country?->country_name
                                                ? ' — ' . $bank->country->country_name
                                                : '' }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="total_received" class="form-label fw-bold">
                                        Total Amount Received <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text" id="received-currency">USD</span>
                                        <input type="number" class="form-control" id="total_received"
                                               name="total_received" step="0.01" min="0"
                                               placeholder="0.00" required>
                                    </div>
                                    <small class="text-muted">Total received from the client</small>
                                </div>
                            </div>
                        </div>

                        {{-- ─── Summary row ─── --}}
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="form-label fw-bold">
                                        Total Outstanding
                                        <span class="text-muted fw-normal" id="outstanding-currency-label">(USD)</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text" id="outstanding-currency-symbol">$</span>
                                        <input type="text" class="form-control bg-light"
                                               id="total-outstanding" readonly value="0.00">
                                    </div>
                                    <small class="text-muted">Sum of selected invoices in payment currency</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="form-label fw-bold">Amount Distributed</label>
                                    <div class="input-group">
                                        <span class="input-group-text" id="distribute-currency-symbol">$</span>
                                        <input type="text" class="form-control bg-light"
                                               id="amount-to-distribute" readonly value="0.00">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="form-label fw-bold">Remaining / Credit</label>
                                    <div class="input-group">
                                        <span class="input-group-text" id="remaining-currency-symbol">$</span>
                                        <input type="text" class="form-control bg-light"
                                               id="remaining-balance" readonly value="0.00">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- ─── Invoice Selection ─── --}}
                        <div class="row mb-4" id="invoiceSelectionSection"
                             style="display: {{ $selectedClientId ? 'block' : 'none' }};">
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="text-success mb-0">
                                        <i class="fas fa-file-invoice me-2"></i>
                                        Select Invoices for Payment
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
                                        $client      = $clients->get($clientId);
                                        $clientTotal = $clientTotals[$clientId] ?? [];
                                    @endphp

                                    @if($client)
                                    <div class="card mb-4 client-payment-card"
                                         data-client-id="{{ $clientId }}">
                                        <div class="card-header bg-light">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-0">
                                                        <i class="fas fa-user me-2"></i>
                                                        <strong>{{ $client->name }}</strong>
                                                        <span class="badge bg-primary ms-2">
                                                            {{ $client->reference }}
                                                        </span>
                                                    </h6>
                                                    <small class="text-muted">
                                                        {{ $clientTotal['invoice_count'] ?? 0 }} invoices ·
                                                        Outstanding:
                                                        ${{ number_format($clientTotal['total_outstanding_usd'] ?? 0, 2) }} USD /
                                                        SAR {{ number_format($clientTotal['total_outstanding_sar'] ?? 0, 2) }}
                                                        @if(!empty($clientTotal['oldest_invoice']))
                                                            · Oldest: {{ $clientTotal['oldest_invoice']->format('M d, Y') }}
                                                        @endif
                                                    </small>
                                                </div>
                                                <button type="button"
                                                        class="btn btn-outline-primary btn-sm select-client-invoices"
                                                        data-client-id="{{ $clientId }}">
                                                    <i class="fas fa-check me-1"></i> Select All for Client
                                                </button>
                                            </div>
                                        </div>

                                        <div class="card-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm mb-0">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th width="40">
                                                                <input type="checkbox"
                                                                       class="client-select-all"
                                                                       data-client-id="{{ $clientId }}">
                                                            </th>
                                                            <th>Invoice</th>
                                                            <th>Date</th>
                                                            <th>Gross Amount</th>
                                                            <th>Balance (Origin)</th>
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
                                                                    data-balance-usd="{{ $invoice->balance_usd }}"
                                                                    data-balance-sar="{{ $invoice->balance_sar }}"
                                                                    data-client-id="{{ $clientId }}">
                                                            </td>
                                                            <td><strong>{{ $invoice->invoice_number }}</strong></td>
                                                            <td>
                                                                {{ $invoice->invoice_date
                                                                    ? $invoice->invoice_date->format('M d, Y')
                                                                    : 'N/A' }}
                                                            </td>
                                                            <td>
                                                                <span class="fw-bold">
                                                                    SAR {{ number_format($invoice->gross_amount, 2) }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="fw-bold text-secondary">
                                                                    {{ number_format($invoice->balance, 2) }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="fw-bold text-primary">
                                                                    ${{ number_format($invoice->balance_usd, 2) }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span class="fw-bold text-info">
                                                                    SAR {{ number_format($invoice->balance_sar, 2) }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                {{--
                                                                    name / max are updated by JS when currency changes.
                                                                    We use readonly instead of disabled so the value
                                                                    is always submitted with the form.
                                                                    JS toggles pointer-events + opacity to "visually disable".
                                                                --}}
                                                                <input type="number"
                                                                    class="form-control form-control-sm payment-amount"
                                                                    name="invoices[{{ $globalIndex }}][amount]"
                                                                    data-max-usd="{{ $invoice->balance_usd }}"
                                                                    data-max-sar="{{ $invoice->balance_sar }}"
                                                                    step="0.01" min="0"
                                                                    placeholder="0.00"
                                                                    readonly
                                                                    style="pointer-events:none;opacity:.45;background:#f8f9fa;">
                                                                <input type="hidden"
                                                                    name="invoices[{{ $globalIndex }}][invoice_id]"
                                                                    value="{{ $invoice->id }}">
                                                            </td>
                                                            <td>
                                                                <span class="distribution-percentage text-muted">0%</span>
                                                            </td>
                                                            <td>
                                                                <input type="text"
                                                                    class="form-control form-control-sm"
                                                                    name="invoices[{{ $globalIndex }}][notes]"
                                                                    placeholder="Notes">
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
                                        No outstanding invoices found. Any payment will be recorded as an account credit.
                                    </div>
                                @else
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        Please select a client above to view their outstanding invoices.
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Credit notice --}}
                        <div class="alert alert-info d-none" id="creditNotice">
                            <i class="fas fa-info-circle me-2"></i>
                            No invoices selected. The full amount will be recorded as an
                            <strong>account credit</strong> for this client.
                        </div>

                        <div class="row mt-4">
                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-primary btn-lg me-3"
                                        id="submit-btn" disabled>
                                    <i class="fas fa-save me-2"></i> Process Bulk Payment
                                </button>
                                <a href="{{ route('accounting.invoice_payments.index') }}"
                                   class="btn btn-secondary btn-lg">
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
document.addEventListener('DOMContentLoaded', function () {

    /* ── DOM refs ─────────────────────────────────────────────────────────── */
    const invoiceCheckboxes       = document.querySelectorAll('.invoice-checkbox');
    const totalReceivedInput      = document.getElementById('total_received');
    const totalOutstandingInput   = document.getElementById('total-outstanding');
    const amountToDistributeInput = document.getElementById('amount-to-distribute');
    const remainingBalanceInput   = document.getElementById('remaining-balance');
    const submitBtn               = document.getElementById('submit-btn');
    const currencySelect          = document.getElementById('currency');
    const receivedCurrencySpan    = document.getElementById('received-currency');
    const creditNotice            = document.getElementById('creditNotice');
    const clientSelect            = document.getElementById('client_id');
    const formClientIdInput       = document.getElementById('form_client_id');

    /* ── Currency symbol helper ───────────────────────────────────────────── */
    const SYMBOLS = { USD: '$', SAR: 'SAR', EUR: '€', GBP: '£' };

    function getSymbol() {
        return SYMBOLS[currencySelect.value] || currencySelect.value;
    }

    /* "USD" → data-balance-usd, "SAR" → data-balance-sar, else → usd */
    function getBalanceForCurrency(cb) {
        const cur = currencySelect.value;
        if (cur === 'SAR') return parseFloat(cb.dataset.balanceSar) || 0;
        return parseFloat(cb.dataset.balanceUsd) || 0;   /* USD / EUR / GBP all use USD column */
    }

    function getMaxForRow(input) {
        const cur = currencySelect.value;
        if (cur === 'SAR') return parseFloat(input.dataset.maxSar) || 0;
        return parseFloat(input.dataset.maxUsd) || 0;
    }

    /* ── Sync client hidden field ─────────────────────────────────────────── */
    function syncClientId() {
        if (formClientIdInput) formClientIdInput.value = clientSelect ? clientSelect.value : '';
    }

    /* ── Visual enable / disable of a payment-amount input ───────────────── */
    function enablePaymentInput(input) {
        input.readOnly = false;
        input.style.pointerEvents = '';
        input.style.opacity       = '1';
        input.style.background    = '';
    }

    function disablePaymentInput(input) {
        input.readOnly = true;
        input.style.pointerEvents = 'none';
        input.style.opacity       = '.45';
        input.style.background    = '#f8f9fa';
        input.value               = '';
        delete input.dataset.manual;
    }

    /* ── Enable / disable an entire row ──────────────────────────────────── */
    function enableRow(cb) {
        /* حساب الـ remaining الفعلي قبل ما نضيف الصف ده */
        const totalReceived = Math.max(parseFloat(totalReceivedInput.value) || 0, 0);
        let usedAmount = 0;
        invoiceCheckboxes.forEach(other => {
            if (other.checked && other !== cb) {
                const otherInput = other.closest('tr').querySelector('.payment-amount');
                if (otherInput && otherInput.value) {
                    usedAmount += Math.max(parseFloat(otherInput.value) || 0, 0);
                }
            }
        });
        const remaining = totalReceived - usedAmount;

        /* لو مفيش مبلغ مستلم خالص → نحذر ونمنع */
        if (totalReceived <= 0) {
            cb.checked = false;
            alert('Please enter the total received amount first before selecting invoices.');
            return;
        }

        /* لو الـ remaining خلص → نحذر ونمنع */
        if (remaining <= 0) {
            cb.checked = false;
            const cur = currencySelect.value;
            alert(
                'No remaining balance to distribute.\n\n' +
                'Total received: ' + totalReceived.toFixed(2) + ' ' + cur + '\n' +
                'Already distributed: ' + usedAmount.toFixed(2) + ' ' + cur + '\n\n' +
                'Increase the total received amount or unselect another invoice.'
            );
            return;
        }

        const row   = cb.closest('tr');
        const input = row.querySelector('.payment-amount');
        if (input) enablePaymentInput(input);
    }

    function disableRow(cb) {
        const row   = cb.closest('tr');
        const input = row.querySelector('.payment-amount');
        const span  = row.querySelector('.distribution-percentage');
        if (input) disablePaymentInput(input);
        if (span)  { span.textContent = '0%'; span.className = 'distribution-percentage text-muted'; }
    }

    /* ── Update currency symbols in summary row ───────────────────────────── */
    function refreshCurrencyLabels() {
        const cur = currencySelect.value;
        const sym = getSymbol();

        /* الـ badge جنب حقل total_received يعرض كود العملة */
        receivedCurrencySpan.textContent = cur;

        /* الـ label فوق total-outstanding */
        const lbl = document.getElementById('outstanding-currency-label');
        if (lbl) lbl.textContent = '(' + cur + ')';

        /* كل الـ input-group-text في صف الـ summary */
        ['outstanding-currency-symbol', 'distribute-currency-symbol', 'remaining-currency-symbol']
            .forEach(id => {
                const el = document.getElementById(id);
                if (el) el.textContent = sym;
            });
    }

    /* ── Core distribution engine ─────────────────────────────────────────── */
    function distributeAmount() {
        const totalReceived = Math.max(parseFloat(totalReceivedInput.value) || 0, 0);

        /* 1 – Calculate total outstanding for selected invoices in chosen currency */
        let totalOutstanding = 0;
        invoiceCheckboxes.forEach(cb => {
            if (cb.checked) totalOutstanding += getBalanceForCurrency(cb);
        });

        totalOutstandingInput.value = totalOutstanding.toFixed(2);

        /* No invoices selected → everything is credit */
        if (totalOutstanding === 0) {
            amountToDistributeInput.value = '0.00';
            remainingBalanceInput.value   = totalReceived.toFixed(2);
            submitBtn.disabled            = totalReceived <= 0;
            if (creditNotice) creditNotice.classList.toggle('d-none', totalReceived <= 0);
            return;
        }

        if (creditNotice) creditNotice.classList.add('d-none');

        /* 2 – Reserve manually-entered amounts first */
        let remaining = totalReceived;
        invoiceCheckboxes.forEach(cb => {
            if (cb.checked) {
                const input = cb.closest('tr').querySelector('.payment-amount');
                if (input && input.dataset.manual) {
                    remaining -= parseFloat(input.value) || 0;
                }
            }
        });

        /* 3 – Distribute remainder FIFO across auto inputs */
        let distributed = 0;
        invoiceCheckboxes.forEach(cb => {
            if (!cb.checked) return;

            const balance = getBalanceForCurrency(cb);
            const row     = cb.closest('tr');
            const input   = row.querySelector('.payment-amount');
            const span    = row.querySelector('.distribution-percentage');

            let payment;
            if (input && input.dataset.manual) {
                payment = parseFloat(input.value) || 0;
            } else {
                payment = Math.max(0, Math.min(balance, remaining));
                remaining -= payment;
                if (input) input.value = payment.toFixed(2);
            }

            distributed += payment;

            if (span) {
                const pct = balance > 0 ? ((payment / balance) * 100).toFixed(1) : '0.0';
                span.textContent = pct + '%';
                span.className   = 'distribution-percentage ' + (payment > 0 ? 'text-success' : 'text-muted');
            }
        });

        amountToDistributeInput.value = distributed.toFixed(2);
        remainingBalanceInput.value   = Math.max(0, totalReceived - distributed).toFixed(2);
        submitBtn.disabled            = totalReceived <= 0;
    }

    /* ── Manual edit on a payment-amount input ────────────────────────────── */
    document.querySelectorAll('.payment-amount').forEach(input => {
        input.addEventListener('input', function () {
            const val = parseFloat(this.value);
            const max = getMaxForRow(this);
            const cur = currencySelect.value;
            const sym = getSymbol();

            if (!isNaN(val) && val > max) {
                this.value = max.toFixed(2);
                /* رسالة واضحة بالعملة والمبلغ */
                const usdMax = parseFloat(this.dataset.maxUsd) || 0;
                const sarMax = parseFloat(this.dataset.maxSar) || 0;
                alert(
                    'Payment amount cannot exceed the invoice balance.\n\n' +
                    'Max allowed (' + cur + '): ' + sym + max.toFixed(2) + '\n' +
                    '(USD: $' + usdMax.toFixed(2) + ' / SAR: ' + sarMax.toFixed(2) + ')'
                );
            }

            /* تحذير لو المبلغ المُدخل يتجاوز الـ remaining بعد استثناء الـ invoices التانية */
            if (!isNaN(val) && val >= 0) {
                const totalReceived = Math.max(parseFloat(totalReceivedInput.value) || 0, 0);
                const cb = this.closest('tr').querySelector('.invoice-checkbox');
                let usedByOthers = 0;
                invoiceCheckboxes.forEach(other => {
                    if (other.checked && other !== cb) {
                        const otherInput = other.closest('tr').querySelector('.payment-amount');
                        if (otherInput && otherInput.value) {
                            usedByOthers += Math.max(parseFloat(otherInput.value) || 0, 0);
                        }
                    }
                });
                const maxAllowedByReceived = Math.max(0, totalReceived - usedByOthers);
                if (val > maxAllowedByReceived) {
                    this.value = maxAllowedByReceived.toFixed(2);
                    alert(
                        'Amount exceeds the remaining available balance.\n\n' +
                        'Total received: ' + sym + totalReceived.toFixed(2) + ' ' + cur + '\n' +
                        'Used by other invoices: ' + sym + usedByOthers.toFixed(2) + '\n' +
                        'Max for this invoice: ' + sym + maxAllowedByReceived.toFixed(2)
                    );
                }
            }

            if (!isNaN(parseFloat(this.value)) && parseFloat(this.value) >= 0) {
                this.dataset.manual = '1';
            } else {
                delete this.dataset.manual;
            }

            distributeAmount();
        });
    });

    /* ── Currency change: refresh symbols + recalculate ──────────────────── */
    function onCurrencyChange() {
        refreshCurrencyLabels();
        invoiceCheckboxes.forEach(cb => {
            const input = cb.closest('tr').querySelector('.payment-amount');
            if (input) {
                input.max = getMaxForRow(input);
                if (input.dataset.manual) {
                    const v = parseFloat(input.value) || 0;
                    const m = parseFloat(input.max)   || 0;
                    if (v > m) { input.value = m.toFixed(2); }
                }
            }
        });
        distributeAmount();
    }

    /* native change event (يشتغل لو select2 مش loaded) */
    currencySelect.addEventListener('change', onCurrencyChange);

    /* select2:select event (يشتغل لو select2 initialized) */
    if (window.jQuery) {
        jQuery('#currency').on('select2:select', onCurrencyChange);
    }

    /* ── Select / Deselect All ────────────────────────────────────────────── */
    document.getElementById('select-all').addEventListener('click', function () {
        if (!clientSelect.value) { alert('Please select a client first.'); return; }
        invoiceCheckboxes.forEach(cb => { cb.checked = true; enableRow(cb); });
        distributeAmount();
    });

    document.getElementById('deselect-all').addEventListener('click', function () {
        invoiceCheckboxes.forEach(cb => { cb.checked = false; disableRow(cb); });
        distributeAmount();
    });

    /* ── Per-client "Select All" buttons ─────────────────────────────────── */
    document.querySelectorAll('.select-client-invoices').forEach(btn => {
        btn.addEventListener('click', function () {
            const clientId = this.dataset.clientId;
            document.querySelectorAll('.client-' + clientId + '-invoice').forEach(cb => {
                cb.checked = true; enableRow(cb);
            });
            distributeAmount();
        });
    });

    /* ── Per-client header checkboxes ─────────────────────────────────────── */
    document.querySelectorAll('.client-select-all').forEach(headerCb => {
        headerCb.addEventListener('change', function () {
            const clientId = this.dataset.clientId;
            document.querySelectorAll('.client-' + clientId + '-invoice').forEach(cb => {
                cb.checked = this.checked;
                this.checked ? enableRow(cb) : disableRow(cb);
            });
            distributeAmount();
        });
    });

    /* ── Individual invoice checkboxes ───────────────────────────────────── */
    invoiceCheckboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            this.checked ? enableRow(this) : disableRow(this);
            distributeAmount();
        });
    });

    /* ── Total received input ─────────────────────────────────────────────── */
    totalReceivedInput.addEventListener('input', distributeAmount);

    /* ── Load Invoices button ─────────────────────────────────────────────── */
    document.getElementById('loadInvoices').addEventListener('click', function () {
        const clientId = clientSelect.value;
        if (!clientId) { alert('Please select a client first.'); return; }
        syncClientId();
        const url = new URL(window.location);
        url.searchParams.set('client_id', clientId);
        window.location.href = url.toString();
    });

    /* ── Clear Selection button ───────────────────────────────────────────── */
    document.getElementById('clearSelection').addEventListener('click', function () {
        if (clientSelect) clientSelect.value = '';
        syncClientId();
        const url = new URL(window.location);
        url.searchParams.delete('client_id');
        window.location.href = url.toString();
    });

    /* ── Client dropdown auto-navigate on change ──────────────────────────── */
    if (clientSelect) {
        clientSelect.addEventListener('change', function () {
            syncClientId();
            const url = new URL(window.location);
            if (this.value) { url.searchParams.set('client_id', this.value); }
            else             { url.searchParams.delete('client_id'); }
            window.location.href = url.toString();
        });
    }

    /* ── Form submission ──────────────────────────────────────────────────── */
    document.getElementById('bulkPaymentForm').addEventListener('submit', function (e) {
        syncClientId();

        const totalReceived = parseFloat(totalReceivedInput.value) || 0;

        if (totalReceived <= 0) {
            e.preventDefault();
            alert('Please enter a valid total amount received.');
            return false;
        }

        /* Validate checked rows */
        let hasEmpty = false;
        invoiceCheckboxes.forEach(cb => {
            if (!cb.checked) return;
            const input = cb.closest('tr').querySelector('.payment-amount');
            if (input && (!input.value || parseFloat(input.value) <= 0)) {
                hasEmpty = true;
                input.classList.add('is-invalid');
            } else if (input) {
                input.classList.remove('is-invalid');
            }
        });

        if (hasEmpty) {
            e.preventDefault();
            alert('Please ensure all selected invoices have valid payment amounts.');
            return false;
        }

        /* No invoices selected → confirm credit */
        const anyChecked = [...invoiceCheckboxes].some(cb => cb.checked);
        if (!anyChecked) {
            const ok = confirm(
                'No invoices selected.\n\n' +
                'The full amount of ' + totalReceived.toFixed(2) + ' ' + currencySelect.value +
                ' will be recorded as an account credit.\n\nContinue?'
            );
            if (!ok) { e.preventDefault(); return false; }
        }

        /*
            Unchecked rows have empty values (value="").
            Zero them out explicitly so the backend doesn't receive blank strings.
        */
        invoiceCheckboxes.forEach(cb => {
            if (!cb.checked) {
                const input = cb.closest('tr').querySelector('.payment-amount');
                if (input) input.value = '0';
            }
        });
    });

    /* ── Init ─────────────────────────────────────────────────────────────── */
    syncClientId();
    refreshCurrencyLabels();

    if (clientSelect && clientSelect.value) {
        document.getElementById('invoiceSelectionSection').style.display = 'block';
    }

    setTimeout(distributeAmount, 100);
});
</script>
@endsection