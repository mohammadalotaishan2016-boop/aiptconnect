@extends('accounting::layouts.app')
@section('title', 'New Journal Entry')
@section('content')
<div class="container-fluid" style="max-width: 960px;">
    <h1 class="mb-4">New journal entry</h1>
    <p class="text-muted">Debits must equal credits. Each line is either a debit or a credit (not both).</p>
    <form method="POST" action="{{ route('accounting.journal_entries.store') }}" id="journal-form">
        @csrf
        <div class="card mb-3">
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">Fiscal period</label>
                    <select name="fiscal_period_id" class="form-select">
                        <option value="">—</option>
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" @selected(old('fiscal_period_id') == $p->id)>{{ $p->name }} ({{ $p->start_date?->format('Y-m-d') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Entry date <span class="text-danger">*</span></label>
                    <input type="date" name="entry_date" class="form-control" required value="{{ old('entry_date', now()->format('Y-m-d')) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Reference</label>
                    <input type="text" name="reference" class="form-control" maxlength="64" value="{{ old('reference') }}" placeholder="JE-001">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Branch (optional)</label>
                    <select name="issuer_branch_id" class="form-select">
                        <option value="">—</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected(old('issuer_branch_id') == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" class="form-control" maxlength="512" value="{{ old('description') }}">
                </div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Lines</span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="add-line">Add line</button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0" id="lines-table">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width:220px">Account</th>
                                <th>Memo</th>
                                <th class="text-end" style="width:120px">Debit</th>
                                <th class="text-end" style="width:120px">Credit</th>
                                <th style="width:48px"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $oldLines = old('lines', [['gl_account_id' => '', 'memo' => '', 'debit' => '', 'credit' => ''], ['gl_account_id' => '', 'memo' => '', 'debit' => '', 'credit' => '']]); @endphp
                            @foreach($oldLines as $i => $line)
                                <tr class="line-row">
                                    <td>
                                        <select name="lines[{{ $i }}][gl_account_id]" class="form-select form-select-sm" required>
                                            <option value="">Select account</option>
                                            @foreach($accounts as $a)
                                                <option value="{{ $a->id }}" @selected(($line['gl_account_id'] ?? '') == $a->id)>{{ $a->code }} — {{ $a->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="text" name="lines[{{ $i }}][memo]" class="form-control form-control-sm" value="{{ $line['memo'] ?? '' }}"></td>
                                    <td><input type="number" step="0.01" min="0" name="lines[{{ $i }}][debit]" class="form-control form-control-sm text-end debit-input" value="{{ $line['debit'] ?? '' }}" placeholder="0.00"></td>
                                    <td><input type="number" step="0.01" min="0" name="lines[{{ $i }}][credit]" class="form-control form-control-sm text-end credit-input" value="{{ $line['credit'] ?? '' }}" placeholder="0.00"></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger remove-line" title="Remove">&times;</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-success">Post entry</button>
        <a href="{{ route('accounting.journal_entries.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<template id="line-template">
    <tr class="line-row">
        <td>
            <select name="lines[__I__][gl_account_id]" class="form-select form-select-sm" required>
                <option value="">Select account</option>
                @foreach($accounts as $a)
                    <option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name }}</option>
                @endforeach
            </select>
        </td>
        <td><input type="text" name="lines[__I__][memo]" class="form-control form-control-sm"></td>
        <td><input type="number" step="0.01" min="0" name="lines[__I__][debit]" class="form-control form-control-sm text-end debit-input" placeholder="0.00"></td>
        <td><input type="number" step="0.01" min="0" name="lines[__I__][credit]" class="form-control form-control-sm text-end credit-input" placeholder="0.00"></td>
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
        const html = tpl.innerHTML.replace(/__I__/g, idx++);
        tbody.insertAdjacentHTML('beforeend', html);
    });
    tbody.addEventListener('click', function(e) {
        if (e.target.closest('.remove-line')) {
            const row = e.target.closest('tr');
            if (tbody.querySelectorAll('tr').length > 1) row.remove();
        }
    });
    tbody.addEventListener('input', function(e) {
        if (e.target.classList.contains('debit-input') && parseFloat(e.target.value) > 0) {
            const row = e.target.closest('tr');
            row.querySelector('.credit-input').value = '';
        }
        if (e.target.classList.contains('credit-input') && parseFloat(e.target.value) > 0) {
            const row = e.target.closest('tr');
            row.querySelector('.debit-input').value = '';
        }
    });
});
</script>
@endsection
