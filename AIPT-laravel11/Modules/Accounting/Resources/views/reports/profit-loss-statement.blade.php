@extends('accounting::layouts.app')

@section('title', 'Profit & Loss Statement')

@section('content')
@php $reportSource = $reportSource ?? 'invoices'; @endphp
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-filter me-2"></i>Report Filters
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('accounting.financial-reports.profit-loss-statement') }}" class="row g-3">
                        <div class="col-md-2">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date"
                                   value="{{ $startDate->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-2">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date"
                                   value="{{ $endDate->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-2">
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
                        <div class="col-md-2">
                            <label for="basis" class="form-label">Basis</label>
                            <select class="form-select" id="basis" name="basis">
                                <option value="" {{ request('basis') === null || request('basis') === '' ? 'selected' : '' }}>Auto (GL if journals exist)</option>
                                <option value="gl" {{ request('basis') === 'gl' ? 'selected' : '' }}>General ledger</option>
                                <option value="invoices" {{ request('basis') === 'invoices' ? 'selected' : '' }}>Invoices</option>
                            </select>
                        </div>
                        @if($reportSource === 'invoices')
                        <div class="col-md-2">
                            <label for="client_id" class="form-label">Client (Optional)</label>
                            <select class="form-select select2" id="client_id" name="client_id" style="width:100%">
                                <option value="">All Clients</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}" {{ $clientId == $client->id ? 'selected' : '' }}>
                                        {{ $client->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @else
                        <input type="hidden" name="client_id" value="{{ $clientId ?? '' }}">
                        @endif
                        <div class="{{ ($reportSource === 'invoices') ? 'col-md-2' : 'col-md-4' }} align-self-end">
                            <button type="submit" class="btn btn-primary {{ $reportSource === 'invoices' ? 'w-100' : '' }}">
                                <i class="fas fa-search me-1"></i> Generate
                            </button>
                            <a href="{{ route('accounting.financial-reports.profit-loss-statement') }}" class="btn btn-secondary {{ $reportSource === 'invoices' ? 'w-100 mt-1' : 'ms-1' }}">
                                <i class="fas fa-refresh me-1"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if($reportSource === 'gl')
        @php $glPl = $glPl ?? ['revenue_lines' => [], 'expense_lines' => [], 'total_revenue' => 0, 'total_expenses' => 0, 'net_income' => 0]; @endphp
        <div class="alert alert-light border mb-3">
            <strong>Source:</strong> Revenue and expense accounts from posted journal entries for the period.
        </div>
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6 class="card-title">Total Revenue</h6>
                        <h3 class="mb-0">${{ number_format($glPl['total_revenue'] ?? 0, 2) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <h6 class="card-title">Total Expenses</h6>
                        <h3 class="mb-0">${{ number_format($glPl['total_expenses'] ?? 0, 2) }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6 class="card-title">Net Income</h6>
                        <h3 class="mb-0">${{ number_format($glPl['net_income'] ?? 0, 2) }}</h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">Revenue</div>
                    <div class="card-body p-0">
                        <table class="table mb-0">
                            <tbody>
                                @forelse($glPl['revenue_lines'] ?? [] as $line)
                                    <tr>
                                        <td>{{ $line['label'] }}</td>
                                        <td class="text-end">${{ number_format($line['amount'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-muted text-center py-3">No revenue activity</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">Expenses</div>
                    <div class="card-body p-0">
                        <table class="table mb-0">
                            <tbody>
                                @forelse($glPl['expense_lines'] ?? [] as $line)
                                    <tr>
                                        <td>{{ $line['label'] }}</td>
                                        <td class="text-end">${{ number_format($line['amount'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-muted text-center py-3">No expense activity</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @else
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Total Revenue</h6>
                            <h3 class="mb-0">${{ number_format($totalRevenue, 2) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-dollar-sign fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Net Revenue</h6>
                            <h3 class="mb-0">${{ number_format($netRevenue, 2) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-chart-line fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Total Costs</h6>
                            <h3 class="mb-0">${{ number_format($totalCosts, 2) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-calculator fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Gross Profit</h6>
                            <h3 class="mb-0">${{ number_format($grossProfit, 2) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-chart-pie fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-bar me-2"></i>Monthly Revenue vs Costs
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="monthlyChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Revenue Breakdown
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="revenueChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed P&L Statement -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-file-invoice me-2"></i>Detailed Profit & Loss Statement
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tbody>
                                <tr class="table-success">
                                    <td><strong>Revenue</strong></td>
                                    <td class="text-end"><strong>${{ number_format($totalRevenue, 2) }}</strong></td>
                                </tr>
                                <tr class="table-danger">
                                    <td>&nbsp;&nbsp;&nbsp;&nbsp;Less: Discounts</td>
                                    <td class="text-end">(${{ number_format($totalDiscounts, 2) }})</td>
                                </tr>
                                <tr class="table-info">
                                    <td><strong>Net Revenue</strong></td>
                                    <td class="text-end"><strong>${{ number_format($netRevenue, 2) }}</strong></td>
                                </tr>
                                <tr class="table-warning">
                                    <td><strong>Add: Charges</strong></td>
                                    <td class="text-end"><strong>${{ number_format($totalCharges, 2) }}</strong></td>
                                </tr>
                                <tr class="table-danger">
                                    <td><strong>Less: Costs</strong></td>
                                    <td class="text-end"><strong>(${{ number_format($totalCosts, 2) }})</strong></td>
                                </tr>
                                <tr class="table-danger">
                                    <td>&nbsp;&nbsp;&nbsp;&nbsp;Less: Discounts from Adders</td>
                                    <td class="text-end">(${{ number_format($totalDiscountsFromAdders, 2) }})</td>
                                </tr>
                                <tr class="table-primary">
                                    <td><strong>Gross Profit</strong></td>
                                    <td class="text-end"><strong>${{ number_format($grossProfit, 2) }}</strong></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@section('scripts')
@if(($reportSource ?? 'invoices') === 'invoices')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
    const monthlyData = @json($monthlyData);

    new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: monthlyData.map(item => item.month),
            datasets: [
                {
                    label: 'Revenue',
                    data: monthlyData.map(item => item.revenue),
                    backgroundColor: '#28a745',
                    borderColor: '#28a745',
                    borderWidth: 1
                },
                {
                    label: 'Costs',
                    data: monthlyData.map(item => item.costs),
                    backgroundColor: '#dc3545',
                    borderColor: '#dc3545',
                    borderWidth: 1
                },
                {
                    label: 'Profit',
                    data: monthlyData.map(item => item.profit),
                    backgroundColor: '#007bff',
                    borderColor: '#007bff',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': $' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    const revenueCtx = document.getElementById('revenueChart').getContext('2d');

    new Chart(revenueCtx, {
        type: 'doughnut',
        data: {
            labels: ['Net Revenue', 'Charges', 'Costs', 'Discounts'],
            datasets: [{
                data: [
                    {{ $netRevenue }},
                    {{ $totalCharges }},
                    {{ $totalCosts }},
                    {{ $totalDiscounts + $totalDiscountsFromAdders }}
                ],
                backgroundColor: [
                    '#28a745',
                    '#17a2b8',
                    '#dc3545',
                    '#ffc107'
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((context.parsed / total) * 100).toFixed(1);
                            return context.label + ': $' + context.parsed.toLocaleString() + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
});
</script>
@endif
@endsection
