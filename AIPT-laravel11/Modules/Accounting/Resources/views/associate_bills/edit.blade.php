@extends('accounting::layouts.app')
@section('title', 'Edit Associate Bill #'.$associateBill->id)
@section('content')
@php
    $oldLines = old('lines');
    if ($oldLines === null) {
        $oldLines = $associateBill->lines->map(function ($l) {
            return [
                'description' => $l->description,
                'quantity' => $l->quantity,
                'unit_amount' => $l->unit_amount,
                'line_total' => $l->line_total,
                'acc_client_id' => $l->acc_client_id,
                'acc_invoice_id' => $l->acc_invoice_id,
            ];
        })->all();
    }
    if ($oldLines === []) {
        $oldLines = [['description' => '', 'quantity' => 1, 'unit_amount' => '', 'line_total' => '', 'acc_client_id' => '', 'acc_invoice_id' => '']];
    }
@endphp
<div class="container-fluid" style="max-width:1100px;">
    <h1 class="mb-3">Edit associate bill #{{ $associateBill->id }}</h1>
    <p class="text-muted">Lines can stay without a client (overhead) and be assigned later. Editing is disabled after any line has received a payment allocation.</p>
    <form method="POST" action="{{ route('accounting.associate-bills.update', $associateBill) }}" id="bill-form">
        @csrf
        @method('PUT')
        <div class="card mb-3">
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">Associate <span class="text-danger">*</span></label>
                    <select name="associate_id" class="form-select" required>
                        <option value="">—</option>
                        @foreach($associates as $a)
                            <option value="{{ $a->id }}" @selected(old('associate_id', $associateBill->associate_id) == $a->id)>{{ $a->associate_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Their reference #</label>
                    <input type="text" name="reference_number" class="form-control" value="{{ old('reference_number', $associateBill->reference_number) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        @foreach(\Modules\Accounting\Entities\AssociateBill::statuses() as $st)
                            <option value="{{ $st }}" @selected(old('status', $associateBill->status) === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Bill date</label>
                    <input type="date" name="bill_date" class="form-control" required value="{{ old('bill_date', $associateBill->bill_date?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Due date</label>
                    <input type="date" name="due_date" class="form-control" value="{{ old('due_date', $associateBill->due_date?->format('Y-m-d')) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Currency</label>
                    <input type="text" name="currency" class="form-control" maxlength="3" value="{{ old('currency', $associateBill->currency) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Branch</label>
                    <select name="issuer_branch_id" class="form-select">
                        <option value="">—</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected(old('issuer_branch_id', $associateBill->issuer_branch_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2">{{ old('notes', $associateBill->notes) }}</textarea>
                </div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Line items</span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="add-line">Add line</button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0" id="lines-table">
                        <thead class="table-light">
                            <tr>
                                <th>Description</th>
                                <th style="width:90px">Qty</th>
                                <th style="width:110px">Unit</th>
                                <th style="width:120px">Line total <span class="text-danger">*</span></th>
                                <th>Client (optional)</th>
                                <th>Invoice link (optional)</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($oldLines as $i => $line)
                                <tr class="line-row">
                                    <td><input type="text" name="lines[{{ $i }}][description]" class="form-control form-control-sm" required value="{{ $line['description'] ?? '' }}"></td>
                                    <td><input type="number" step="0.0001" name="lines[{{ $i }}][quantity]" class="form-control form-control-sm" value="{{ $line['quantity'] ?? 1 }}"></td>
                                    <td><input type="number" step="0.01" name="lines[{{ $i }}][unit_amount]" class="form-control form-control-sm" value="{{ $line['unit_amount'] ?? '' }}"></td>
                                    <td><input type="number" step="0.01" name="lines[{{ $i }}][line_total]" class="form-control form-control-sm line-total" required value="{{ $line['line_total'] ?? '' }}"></td>
                                    <td>
                                        <select name="lines[{{ $i }}][acc_client_id]" class="form-select form-select-sm">
                                            <option value="">— Overhead / unallocated —</option>
                                            @foreach($clients as $c)
                                                <option value="{{ $c->id }}" @selected(($line['acc_client_id'] ?? '') == $c->id)>{{ $c->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="lines[{{ $i }}][acc_invoice_id]" class="form-select form-select-sm">
                                            <option value="">—</option>
                                            @foreach($invoices as $inv)
                                                <option value="{{ $inv->id }}" @selected(($line['acc_invoice_id'] ?? '') == $inv->id)>#{{ $inv->id }} {{ $inv->client?->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger remove-line">&times;</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-success">Save changes</button>
        <a href="{{ route('accounting.associate-bills.show', $associateBill) }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<template id="line-template">
    <tr class="line-row">
        <td><input type="text" name="lines[__I__][description]" class="form-control form-control-sm" required></td>
        <td><input type="number" step="0.0001" name="lines[__I__][quantity]" class="form-control form-control-sm" value="1"></td>
        <td><input type="number" step="0.01" name="lines[__I__][unit_amount]" class="form-control form-control-sm"></td>
        <td><input type="number" step="0.01" name="lines[__I__][line_total]" class="form-control form-control-sm line-total" required></td>
        <td>
            <select name="lines[__I__][acc_client_id]" class="form-select form-select-sm">
                <option value="">— Overhead / unallocated —</option>
                @foreach($clients as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <select name="lines[__I__][acc_invoice_id]" class="form-select form-select-sm">
                <option value="">—</option>
                @foreach($invoices as $inv)
                    <option value="{{ $inv->id }}">#{{ $inv->id }} {{ $inv->client?->name }}</option>
                @endforeach
            </select>
        </td>
        <td><button type="button" class="btn btn-sm btn-outline-danger remove-line">&times;</button></td>
    </tr>
</template>
@endsection
@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    let idx = {{ count($oldLines) }};
    const tbody = document.querySelector('#lines-table tbody');
    const tpl = document.getElementById('line-template');
    document.getElementById('add-line').addEventListener('click', function() {
        tbody.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__I__/g, idx++));
    });
    tbody.addEventListener('click', function(e) {
        if (e.target.closest('.remove-line')) {
            const row = e.target.closest('tr');
            if (tbody.querySelectorAll('tr').length > 1) row.remove();
        }
    });
});
</script>
@endsection
