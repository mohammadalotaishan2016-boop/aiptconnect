@extends('accounting::layouts.app')
@section('title', 'Trial Balance')
@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Trial Balance</h1>
    <p class="text-muted">Posted journal activity by GL account for the selected period (double-entry).</p>
    <form method="GET" action="{{ route('accounting.financial-reports.trial-balance') }}" class="row g-3 mb-4">
        <div class="col-md-3">
            <label for="date_from" class="form-label">From</label>
            <input type="date" class="form-control" id="date_from" name="date_from"
                   value="{{ $from->format('Y-m-d') }}">
        </div>
        <div class="col-md-3">
            <label for="date_to" class="form-label">To</label>
            <input type="date" class="form-control" id="date_to" name="date_to"
                   value="{{ $to->format('Y-m-d') }}">
        </div>
        <div class="col-md-3">
            <label for="issuer_branch_id" class="form-label">Branch (optional)</label>
            <select class="form-select" id="issuer_branch_id" name="issuer_branch_id">
                <option value="">All branches</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ (string)($issuer_branch_id ?? '') === (string)$b->id ? 'selected' : '' }}>
                        {{ $b->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 align-self-end">
            <button type="submit" class="btn btn-primary w-100">Apply</button>
        </div>
    </form>
    <div class="card mb-4">
        <div class="card-header">Summary</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6"><strong>Total Debits:</strong> ${{ number_format($totalDebit, 2) }}</div>
                <div class="col-md-6"><strong>Total Credits:</strong> ${{ number_format($totalCredit, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Accounts</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Account</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Credit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $r)
                            <tr>
                                <td>
                                    @if($r->account)
                                        {{ $r->account->code }} — {{ $r->account->name }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-end">{{ $r->debit > 0 ? '$'.number_format($r->debit, 2) : '—' }}</td>
                                <td class="text-end">{{ $r->credit > 0 ? '$'.number_format($r->credit, 2) : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No posted journal activity in this period.</td>
                            </tr>
                        @endforelse
                        @if($rows->isNotEmpty())
                            <tr class="table-secondary">
                                <th>Total</th>
                                <th class="text-end">${{ number_format($totalDebit, 2) }}</th>
                                <th class="text-end">${{ number_format($totalCredit, 2) }}</th>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
