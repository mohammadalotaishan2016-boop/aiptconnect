@extends('accounting::layouts.app')
@section('title', 'Balance Sheet')
@section('content')
@php $reportSource = $reportSource ?? 'invoices'; @endphp
<div class="container-fluid">
    <h1 class="mb-4">Balance Sheet</h1>
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Report options</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('accounting.financial-reports.balance-sheet') }}" class="row g-3">
                <div class="col-md-3">
                    <label for="date_as_of" class="form-label">As of Date</label>
                    <input type="date" class="form-control" id="date_as_of" name="date_as_of"
                           value="{{ $asOfDate->format('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <label for="issuer_branch_id" class="form-label">Branch (optional)</label>
                    <select class="form-select" id="issuer_branch_id" name="issuer_branch_id">
                        <option value="">All branches</option>
                        @foreach($branches ?? [] as $b)
                            <option value="{{ $b->id }}" {{ (string)($issuer_branch_id ?? '') === (string)$b->id ? 'selected' : '' }}>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="basis" class="form-label">Basis</label>
                    <select class="form-select" id="basis" name="basis">
                        <option value="" {{ request('basis') === null || request('basis') === '' ? 'selected' : '' }}>Auto (GL if journals exist)</option>
                        <option value="gl" {{ request('basis') === 'gl' ? 'selected' : '' }}>General ledger</option>
                        <option value="invoices" {{ request('basis') === 'invoices' ? 'selected' : '' }}>Cash &amp; AR (invoices)</option>
                    </select>
                </div>
                <div class="col-md-3 align-self-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-1"></i> View
                    </button>
                    <a href="{{ route('accounting.financial-reports.balance-sheet') }}" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    @if($reportSource === 'gl')
        @php $glBs = $glBs ?? []; @endphp
        <div class="alert alert-light border mb-3">
            <strong>Source:</strong> Posted journal entries (GL). As of {{ $asOfDate->format('F j, Y') }}.
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header"><strong>Assets</strong></div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <tbody>
                                @forelse($glBs['assets'] ?? [] as $item)
                                    <tr>
                                        <td>{{ $item['label'] }}</td>
                                        <td class="text-end">${{ number_format($item['amount'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-muted text-center py-3">No asset balances</td></tr>
                                @endforelse
                                <tr class="table-secondary">
                                    <th>Total Assets</th>
                                    <th class="text-end">${{ number_format($glBs['total_assets'] ?? 0, 2) }}</th>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header"><strong>Liabilities &amp; Equity</strong></div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <tbody>
                                @forelse($glBs['liabilities'] ?? [] as $item)
                                    <tr>
                                        <td>{{ $item['label'] }}</td>
                                        <td class="text-end">${{ number_format($item['amount'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-muted small">No liability balances</td></tr>
                                @endforelse
                                <tr class="table-secondary">
                                    <th>Total Liabilities</th>
                                    <th class="text-end">${{ number_format($glBs['total_liabilities'] ?? 0, 2) }}</th>
                                </tr>
                                @foreach($glBs['equity'] ?? [] as $item)
                                    <tr>
                                        <td>{{ $item['label'] }}</td>
                                        <td class="text-end">${{ number_format($item['amount'], 2) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="table-secondary">
                                    <th>Total Equity</th>
                                    <th class="text-end">${{ number_format($glBs['total_equity'] ?? 0, 2) }}</th>
                                </tr>
                                @if(isset($glBs['imbalance']) && abs($glBs['imbalance']) >= 0.01)
                                    <tr class="table-warning">
                                        <td>Imbalance (check entries)</td>
                                        <td class="text-end">${{ number_format($glBs['imbalance'], 2) }}</td>
                                    </tr>
                                @endif
                                <tr class="table-dark text-white">
                                    <th>Total Liabilities &amp; Equity</th>
                                    <th class="text-end">
                                        ${{ number_format(($glBs['total_liabilities'] ?? 0) + ($glBs['total_equity'] ?? 0), 2) }}
                                    </th>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <p class="text-muted small">
            <i class="fas fa-info-circle me-1"></i>
            Cumulative balances from <code>acc_journal_lines</code> for <strong>posted</strong> entries with <code>entry_date</code> on or before the as-of date.
            Revenue and expense accounts are excluded (use P&amp;L for activity).
        </p>
    @else
        <div class="alert alert-light border mb-3">
            <strong>Source:</strong> Cash and accounts receivable from invoices and payments (operational snapshot).
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header"><strong>Assets</strong></div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <tbody>
                                @foreach($assets as $item)
                                <tr>
                                    <td>{{ $item['label'] }}</td>
                                    <td class="text-end">${{ number_format($item['amount'], 2) }}</td>
                                </tr>
                                @endforeach
                                <tr class="table-secondary">
                                    <th>Total Assets</th>
                                    <th class="text-end">${{ number_format($totalAssets, 2) }}</th>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header"><strong>Liabilities & Equity</strong></div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <tbody>
                                @foreach($liabilities as $item)
                                <tr>
                                    <td>{{ $item['label'] }}</td>
                                    <td class="text-end">${{ number_format($item['amount'], 2) }}</td>
                                </tr>
                                @endforeach
                                <tr class="table-secondary">
                                    <th>Total Liabilities</th>
                                    <th class="text-end">${{ number_format($totalLiabilities, 2) }}</th>
                                </tr>
                                <tr>
                                    <td>Equity (Net Assets)</td>
                                    <td class="text-end">${{ number_format($equity, 2) }}</td>
                                </tr>
                                <tr class="table-secondary">
                                    <th>Total Liabilities & Equity</th>
                                    <th class="text-end">${{ number_format($totalLiabilitiesAndEquity, 2) }}</th>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <p class="text-muted small">
            <i class="fas fa-info-circle me-1"></i>
            Balance sheet as of {{ $asOfDate->format('F j, Y') }}. Equity = Total Assets − Total Liabilities.
        </p>
        <div class="card border-info">
            <div class="card-header bg-info text-white py-2">
                <strong><i class="fas fa-database me-1"></i> Where do these values come from?</strong>
            </div>
            <div class="card-body small">
                <p class="mb-2"><strong>Assets</strong></p>
                <ul class="mb-3">
                    <li><strong>Cash</strong> = Sum of all payments received by the “As of” date. Source: <code>acc_invoice_payments</code> — sum of <code>amount</code> where <code>paid_on &le; date_as_of</code>.</li>
                    <li><strong>Accounts Receivable</strong> = Outstanding invoice balances as of that date. Source: <code>acc_invoices</code> (invoices with <code>invoice_date &le; date_as_of</code>, status not cancelled). For each such invoice: balance = <code>gross_amount</code> minus sum of <code>acc_invoice_payments.amount</code> for that invoice where <code>paid_on &le; date_as_of</code>. Only positive balances are summed.</li>
                </ul>
                <p class="mb-2"><strong>Liabilities &amp; Equity</strong></p>
                <ul class="mb-0">
                    <li><strong>Liabilities</strong> = There is no accounts payable or loans data in the current system, so liabilities are zero. When you add such data (e.g. <code>acc_bills</code> or <code>acc_loans</code>), they can be included here.</li>
                    <li><strong>Equity (Net Assets)</strong> = Total Assets − Total Liabilities. It is the balancing figure so that Assets = Liabilities + Equity.</li>
                </ul>
            </div>
        </div>
    @endif
</div>
@endsection
