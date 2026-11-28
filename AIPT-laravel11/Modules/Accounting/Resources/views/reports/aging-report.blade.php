@extends('accounting::layouts.app')

@section('title', 'Aging Report per Client')

@section('content')
<div class="container-fluid">
    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-filter me-2"></i>Report Filters
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="as_of_date" class="form-label">As Of Date</label>
                            <input type="date" class="form-control" id="as_of_date" name="as_of_date" 
                                   value="{{ $asOfDate->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-4">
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
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <div>
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-search me-1"></i> Generate Report
                                </button>
                                <a href="{{ route('accounting.financial-reports.aging-report') }}" class="btn btn-secondary">
                                    <i class="fas fa-refresh me-1"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Current (0-30 days)</h6>
                            <h3 class="mb-0">${{ number_format($clientAging->sum('aging_buckets.current'), 2) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check-circle fa-2x"></i>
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
                            <h6 class="card-title">31-60 Days</h6>
                            <h3 class="mb-0">${{ number_format($clientAging->sum('aging_buckets.30_days'), 2) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">61-90 Days</h6>
                            <h3 class="mb-0">${{ number_format($clientAging->sum('aging_buckets.90_days'), 2) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-times-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-dark text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Over 90 Days</h6>
                            <h3 class="mb-0">${{ number_format($clientAging->sum('aging_buckets.over_90_days'), 2) }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-ban fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-bar me-2"></i>Aging by Client
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="agingChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Total Aging Distribution
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="distributionChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Aging Report -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-table me-2"></i>Detailed Aging Report per Client
                    </h5>
                </div>
                <div class="card-body">
                    @if($clientAging->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Client</th>
                                        <th class="text-center">Current</th>
                                        <th class="text-center">1-30 Days</th>
                                        <th class="text-center">31-60 Days</th>
                                        <th class="text-center">61-90 Days</th>
                                        <th class="text-center">Over 90 Days</th>
                                        <th class="text-center">Total Balance</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($clientAging as $clientName => $clientData)
                                        <tr>
                                            <td>
                                                <strong>{{ $clientName }}</strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-success">${{ number_format($clientData['aging_buckets']['current'], 2) }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-warning">${{ number_format($clientData['aging_buckets']['30_days'], 2) }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-warning">${{ number_format($clientData['aging_buckets']['60_days'], 2) }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-danger">${{ number_format($clientData['aging_buckets']['90_days'], 2) }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-dark">${{ number_format($clientData['aging_buckets']['over_90_days'], 2) }}</span>
                                            </td>
                                            <td class="text-center">
                                                <strong class="text-primary">${{ number_format($clientData['total_balance'], 2) }}</strong>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        data-bs-toggle="collapse" 
                                                        data-bs-target="#client-{{ $loop->index }}">
                                                    <i class="fas fa-eye me-1"></i> Details
                                                </button>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="8" class="p-0">
                                                <div class="collapse" id="client-{{ $loop->index }}">
                                                    <div class="card card-body m-2">
                                                        <h6 class="mb-3">Invoice Details for {{ $clientName }}</h6>
                                                        <div class="table-responsive">
                                                            <table class="table table-sm">
                                                                <thead>
                                                                    <tr>
                                                                        <th>Invoice</th>
                                                                        <th>Date</th>
                                                                        <th>Balance</th>
                                                                        <th>Days Overdue</th>
                                                                        <th>Status</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($clientData['invoices'] as $invoiceData)
                                                                        <tr>
                                                                            <td>
                                                                                <a href="{{ route('accounting.invoices.show', $invoiceData['invoice']) }}">
                                                                                    {{ $invoiceData['invoice']->invoice_number }}
                                                                                </a>
                                                                            </td>
                                                                            <td>{{ $invoiceData['invoice']->invoice_date ? $invoiceData['invoice']->invoice_date->format('M d, Y') : 'N/A' }}</td>
                                                                            <td>${{ number_format($invoiceData['balance'], 2) }}</td>
                                                                            <td>
                                                                                @if($invoiceData['days_overdue'] <= 0)
                                                                                    <span class="badge bg-success">Current</span>
                                                                                @else
                                                                                    <span class="badge bg-warning">{{ $invoiceData['days_overdue'] }} days</span>
                                                                                @endif
                                                                            </td>
                                                                            <td>
                                                                                <span class="badge bg-{{ $invoiceData['invoice']->status_color }}">
                                                                                    {{ ucfirst($invoiceData['invoice']->status) }}
                                                                                </span>
                                                                            </td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No outstanding balances found for the selected criteria.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Aging by Client Chart
    const agingCtx = document.getElementById('agingChart').getContext('2d');
    const chartData = @json($chartData);
    
    new Chart(agingCtx, {
        type: 'bar',
        data: {
            labels: chartData.labels,
            datasets: chartData.datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    stacked: true,
                },
                y: {
                    stacked: true,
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

    // Distribution Chart
    const distributionCtx = document.getElementById('distributionChart').getContext('2d');
    const totalCurrent = {{ $clientAging->sum('aging_buckets.current') }};
    const total30Days = {{ $clientAging->sum('aging_buckets.30_days') }};
    const total60Days = {{ $clientAging->sum('aging_buckets.60_days') }};
    const total90Days = {{ $clientAging->sum('aging_buckets.90_days') }};
    const totalOver90 = {{ $clientAging->sum('aging_buckets.over_90_days') }};
    
    new Chart(distributionCtx, {
        type: 'doughnut',
        data: {
            labels: ['Current', '1-30 Days', '31-60 Days', '61-90 Days', 'Over 90 Days'],
            datasets: [{
                data: [totalCurrent, total30Days, total60Days, total90Days, totalOver90],
                backgroundColor: [
                    '#28a745',
                    '#ffc107',
                    '#fd7e14',
                    '#dc3545',
                    '#6c757d'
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
@endsection 