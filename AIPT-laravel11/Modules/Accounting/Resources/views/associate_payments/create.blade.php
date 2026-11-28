@extends('accounting::layouts.app')
@section('title', 'Record associate payment')
@section('content')
@php use Modules\Accounting\Enums\PaymentMethod; @endphp
<div class="container-fluid" style="max-width:960px;">
    <h1 class="mb-3">Record payment to associate(s)</h1>
    <p class="text-muted">One remittance can split across multiple bill lines (possibly on different bills). Enter amounts only on lines you are paying now; the payment total must match the sum of those amounts.</p>

    @if($openLines->isEmpty())
        <div class="alert alert-info">No open lines with a balance. <a href="{{ route('accounting.associate-bills.index') }}">Open associate bills</a> or approve bills that are still in draft.</div>
    @else
    <form method="POST" action="{{ route('accounting.associate-payments.store') }}" id="pay-form">
        @csrf
        <div class="card mb-3">
            <div class="card-header">Payment</div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">Payment date <span class="text-danger">*</span></label>
                    <input type="date" name="payment_date" class="form-control" required value="{{ old('payment_date', now()->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Currency <span class="text-danger">*</span></label>
                    <input type="text" name="currency" class="form-control" maxlength="3" required value="{{ old('currency', 'USD') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Exchange rate <span class="text-danger">*</span></label>
                    <input type="number" step="0.000001" name="exchange_rate" class="form-control" required value="{{ old('exchange_rate', '1') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Total amount <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="amount" id="amount-field" class="form-control" required readonly value="{{ old('amount', '0.00') }}">
                    <div class="form-text">Auto-filled from allocation sum below.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Method <span class="text-danger">*</span></label>
                    <select name="method" class="form-select" required>
                        <option value="">—</option>
                        @foreach($paymentMethods as $m)
                            <option value="{{ $m }}" @selected(old('method') === $m)>{{ PaymentMethod::label($m) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Bank</label>
                    <select name="bank_id" class="form-select">
                        <option value="">—</option>
                        @foreach($banks as $bk)
                            <option value="{{ $bk->id }}" @selected(old('bank_id') == $bk->id)>{{ $bk->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Branch</label>
                    <select name="issuer_branch_id" class="form-select">
                        <option value="">—</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected(old('issuer_branch_id') == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Our reference</label>
                    <input type="text" name="reference" class="form-control" value="{{ old('reference') }}" maxlength="128">
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Allocate to bill lines (per-line payment)</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Bill</th>
                            <th>Associate</th>
                            <th>Description</th>
                            <th class="text-end">Remaining</th>
                            <th class="text-end" style="width:140px">Pay now</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($openLines as $line)
                            <tr data-line-id="{{ $line->id }}">
                                <td>
                                    <a href="{{ route('accounting.associate-bills.show', $line->associateBill) }}">#{{ $line->associate_bill_id }}</a>
                                </td>
                                <td>{{ $line->associateBill?->associate?->associate_name ?? '—' }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($line->description, 60) }}</td>
                                <td class="text-end">{{ number_format($line->remaining_amount, 2) }}</td>
                                <td>
                                    <input type="number" step="0.01" min="0" max="{{ $line->remaining_amount }}"
                                           class="form-control form-control-sm alloc-input"
                                           data-max="{{ $line->remaining_amount }}"
                                           value=""
                                           placeholder="0">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div id="alloc-hidden"></div>
        <button type="submit" class="btn btn-success">Save payment</button>
        <a href="{{ route('accounting.associate-payments.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
    @endif
</div>
@endsection
@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('pay-form');
    if (!form) return;
    const amountField = document.getElementById('amount-field');
    const hiddenWrap = document.getElementById('alloc-hidden');

    function sumAllocations() {
        let s = 0;
        document.querySelectorAll('.alloc-input').forEach(function(inp) {
            const v = parseFloat(inp.value);
            if (!isNaN(v) && v > 0) s += v;
        });
        return Math.round(s * 100) / 100;
    }

    function syncAmount() {
        amountField.value = sumAllocations().toFixed(2);
    }

    document.querySelectorAll('.alloc-input').forEach(function(inp) {
        inp.addEventListener('input', syncAmount);
    });
    syncAmount();

    form.addEventListener('submit', function(e) {
        hiddenWrap.innerHTML = '';
        let i = 0;
        document.querySelectorAll('.alloc-input').forEach(function(inp) {
            const v = parseFloat(inp.value);
            if (isNaN(v) || v <= 0) return;
            const tr = inp.closest('tr');
            const id = tr.getAttribute('data-line-id');
            const max = parseFloat(inp.getAttribute('data-max'));
            if (v > max + 0.001) {
                e.preventDefault();
                alert('Amount exceeds remaining for line on bill.');
                return false;
            }
            hiddenWrap.insertAdjacentHTML('beforeend',
                '<input type="hidden" name="allocations[' + i + '][associate_bill_line_id]" value="' + id + '">' +
                '<input type="hidden" name="allocations[' + i + '][amount]" value="' + v.toFixed(2) + '">'
            );
            i++;
        });
        if (i === 0) {
            e.preventDefault();
            alert('Enter at least one positive amount in “Pay now”.');
            return false;
        }
        amountField.value = sumAllocations().toFixed(2);
    });
});
</script>
@endsection
