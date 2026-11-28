@extends('patent::layouts.master')

@section('title', __('Annual Fees Reports'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    :root {
        --af-primary: #1e3a5f;
        --af-secondary: #2563eb;
        --af-success: #059669;
        --af-warning: #d97706;
        --af-danger: #dc2626;
        --af-info: #0891b2;
    }

    .af-reports-page {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 50%, #f0fdf4 100%);
        min-height: 100vh;
        padding: 1.5rem;
    }

    .af-report-header {
        background: linear-gradient(135deg, #1e3a5f 0%, #3b82f6 100%);
        border-radius: 20px;
        padding: 2rem;
        color: white;
        margin-bottom: 2rem;
        box-shadow: 0 10px 40px rgba(30, 58, 95, 0.3);
    }

    .af-report-header h1 {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .af-report-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }

    .af-report-card-header {
        background: #f8fafc;
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .af-report-card-title {
        font-weight: 700;
        color: var(--af-primary);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .af-report-card-body {
        padding: 1.5rem;
    }

    .af-summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.25rem;
        margin-bottom: 2rem;
    }

    .af-summary-item {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border-radius: 12px;
        padding: 1.25rem;
        text-align: center;
        border-left: 4px solid var(--af-primary);
    }

    .af-summary-item.success { border-left-color: var(--af-success); }
    .af-summary-item.warning { border-left-color: var(--af-warning); }
    .af-summary-item.danger { border-left-color: var(--af-danger); }
    .af-summary-item.info { border-left-color: var(--af-info); }

    .af-summary-value {
        font-size: 1.75rem;
        font-weight: 700;
        color: var(--af-dark);
    }

    .af-summary-label {
        font-size: 0.85rem;
        color: #64748b;
        margin-top: 0.25rem;
    }

    .af-chart-container {
        height: 300px;
        position: relative;
    }

    .af-table {
        width: 100%;
        border-collapse: collapse;
    }

    .af-table thead th {
        background: #f8fafc;
        padding: 0.75rem 1rem;
        text-align: left;
        font-weight: 600;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        border-bottom: 2px solid #e2e8f0;
    }

    .af-table tbody td {
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #f1f5f9;
    }

    .af-table tbody tr:hover {
        background: #f8fafc;
    }

    .af-progress-bar {
        height: 8px;
        background: #e2e8f0;
        border-radius: 4px;
        overflow: hidden;
    }

    .af-progress-fill {
        height: 100%;
        border-radius: 4px;
        transition: width 0.5s ease;
    }

    .af-progress-fill.success { background: linear-gradient(90deg, #059669, #34d399); }
    .af-progress-fill.warning { background: linear-gradient(90deg, #d97706, #fbbf24); }
    .af-progress-fill.danger { background: linear-gradient(90deg, #dc2626, #f87171); }

    .af-filter-bar {
        background: white;
        border-radius: 16px;
        padding: 1.25rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
    }

    .af-filter-bar .form-control,
    .af-filter-bar .form-select {
        border-radius: 10px;
        border: 2px solid #e2e8f0;
    }

    .af-critical-list {
        max-height: 350px;
        overflow-y: auto;
    }

    .af-critical-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s ease;
    }

    .af-critical-item:hover {
        background: #f8fafc;
    }

    .af-critical-item:last-child {
        border-bottom: none;
    }

    .af-critical-priority {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .af-critical-priority.critical { background: var(--af-danger); }
    .af-critical-priority.high { background: var(--af-warning); }

    .af-critical-info {
        flex-grow: 1;
        min-width: 0;
    }

    .af-critical-ref {
        font-weight: 600;
        color: var(--af-primary);
        font-size: 0.9rem;
    }

    .af-critical-country {
        font-size: 0.8rem;
        color: #64748b;
    }

    .af-critical-amount {
        font-weight: 600;
        font-size: 0.9rem;
    }

    .af-critical-due {
        font-size: 0.75rem;
        color: var(--af-danger);
        font-weight: 500;
    }

    .af-export-btns {
        display: flex;
        gap: 0.5rem;
    }

    .af-export-btns .btn {
        border-radius: 10px;
        padding: 0.5rem 1rem;
        font-size: 0.85rem;
        font-weight: 600;
    }

    .af-donut-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        justify-content: center;
        margin-top: 1rem;
    }

    .af-legend-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.85rem;
    }

    .af-legend-dot {
        width: 12px;
        height: 12px;
        border-radius: 3px;
    }

    @media (max-width: 768px) {
        .af-summary-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>
@endpush

@section('content')
<div class="af-reports-page">
    <!-- Header -->
    <div class="af-report-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1><i class="fas fa-chart-bar me-2"></i>{{ __('Annual Fees Reports') }}</h1>
                <p class="mb-0 opacity-75">{{ __('Comprehensive analytics and insights for annual fee management') }}</p>
            </div>
            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <div class="af-export-btns justify-content-md-end">
                    <a href="{{ route('patent.annual-fees-management.export', array_merge($filters, ['format' => 'csv'])) }}" class="btn btn-light">
                        <i class="fas fa-file-csv me-1"></i> {{ __('Export CSV') }}
                    </a>
                    <a href="{{ route('patent.annual-fees-management.dashboard') }}" class="btn btn-outline-light">
                        <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Dashboard') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="af-filter-bar">
        <form method="GET" action="{{ route('patent.annual-fees-management.reports') }}">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">{{ __('Country') }}</label>
                    <select name="country_id" class="form-select select2">
                        <option value="">{{ __('All Countries') }}</option>
                        @foreach($countries as $country)
                            <option value="{{ $country->id }}" {{ ($filters['country_id'] ?? '') == $country->id ? 'selected' : '' }}>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">{{ __('Date From') }}</label>
                    <input type="date" name="due_date_from" class="form-control" value="{{ $filters['due_date_from'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">{{ __('Date To') }}</label>
                    <input type="date" name="due_date_to" class="form-control" value="{{ $filters['due_date_to'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold small">{{ __('Status') }}</label>
                    <select name="status" class="form-select">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="pending" {{ ($filters['status'] ?? '') == 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                        <option value="paid" {{ ($filters['status'] ?? '') == 'paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                        <option value="overdue" {{ ($filters['status'] ?? '') == 'overdue' ? 'selected' : '' }}>{{ __('Overdue') }}</option>
                        <option value="waived" {{ ($filters['status'] ?? '') == 'waived' ? 'selected' : '' }}>{{ __('Waived') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter me-1"></i> {{ __('Apply Filters') }}
                    </button>
                    <a href="{{ route('patent.annual-fees-management.reports') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Summary Stats -->
    <div class="af-summary-grid">
        <div class="af-summary-item">
            <div class="af-summary-value">{{ number_format($reportData['summary']['total_deadlines'] ?? 0) }}</div>
            <div class="af-summary-label">{{ __('Total Deadlines') }}</div>
        </div>
        <div class="af-summary-item success">
            <div class="af-summary-value">${{ number_format($reportData['summary']['total_amount_paid'] ?? 0, 0) }}</div>
            <div class="af-summary-label">{{ __('Total Collected') }}</div>
        </div>
        <div class="af-summary-item warning">
            <div class="af-summary-value">${{ number_format($reportData['summary']['total_outstanding'] ?? 0, 0) }}</div>
            <div class="af-summary-label">{{ __('Outstanding') }}</div>
        </div>
        <div class="af-summary-item danger">
            <div class="af-summary-value">${{ number_format($reportData['summary']['total_overdue_amount'] ?? 0, 0) }}</div>
            <div class="af-summary-label">{{ __('Overdue Amount') }}</div>
        </div>
        <div class="af-summary-item info">
            <div class="af-summary-value">{{ $reportData['summary']['due_within_30_days'] ?? 0 }}</div>
            <div class="af-summary-label">{{ __('Due in 30 Days') }}</div>
        </div>
    </div>

    <div class="row">
        <!-- Status Distribution Chart -->
        <div class="col-lg-6">
            <div class="af-report-card">
                <div class="af-report-card-header">
                    <div class="af-report-card-title">
                        <i class="fas fa-chart-pie"></i> {{ __('Status Distribution') }}
                    </div>
                </div>
                <div class="af-report-card-body">
                    <div class="af-chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                    <div class="af-donut-legend">
                        <div class="af-legend-item">
                            <div class="af-legend-dot" style="background: #fbbf24;"></div>
                            <span>Pending ({{ $reportData['summary']['pending_deadlines'] ?? 0 }})</span>
                        </div>
                        <div class="af-legend-item">
                            <div class="af-legend-dot" style="background: #34d399;"></div>
                            <span>Paid ({{ $reportData['summary']['paid_deadlines'] ?? 0 }})</span>
                        </div>
                        <div class="af-legend-item">
                            <div class="af-legend-dot" style="background: #f87171;"></div>
                            <span>Overdue ({{ $reportData['summary']['overdue_deadlines'] ?? 0 }})</span>
                        </div>
                        <div class="af-legend-item">
                            <div class="af-legend-dot" style="background: #a78bfa;"></div>
                            <span>Waived ({{ $reportData['summary']['waived_deadlines'] ?? 0 }})</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Trend Chart -->
        <div class="col-lg-6">
            <div class="af-report-card">
                <div class="af-report-card-header">
                    <div class="af-report-card-title">
                        <i class="fas fa-chart-line"></i> {{ __('Monthly Due Amounts') }}
                    </div>
                </div>
                <div class="af-report-card-body">
                    <div class="af-chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- By Country Table -->
        <div class="col-lg-8">
            <div class="af-report-card">
                <div class="af-report-card-header">
                    <div class="af-report-card-title">
                        <i class="fas fa-globe"></i> {{ __('Breakdown by Country') }}
                    </div>
                </div>
                <div class="af-report-card-body p-0">
                    <div class="table-responsive">
                        <table class="af-table">
                            <thead>
                                <tr>
                                    <th>{{ __('Country') }}</th>
                                    <th>{{ __('Total') }}</th>
                                    <th>{{ __('Pending') }}</th>
                                    <th>{{ __('Paid') }}</th>
                                    <th>{{ __('Overdue') }}</th>
                                    <th>{{ __('Amount Due') }}</th>
                                    <th>{{ __('Collection Rate') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($reportData['by_country'] ?? [] as $country)
                                @php
                                    $collectionRate = $country->total_amount > 0 
                                        ? ($country->amount_paid / $country->total_amount) * 100 
                                        : 0;
                                    $progressClass = $collectionRate >= 75 ? 'success' : ($collectionRate >= 50 ? 'warning' : 'danger');
                                @endphp
                                <tr>
                                    <td><strong>{{ $country->country_name }}</strong></td>
                                    <td>{{ $country->total_deadlines }}</td>
                                    <td><span class="text-warning">{{ $country->pending }}</span></td>
                                    <td><span class="text-success">{{ $country->paid }}</span></td>
                                    <td><span class="text-danger">{{ $country->overdue }}</span></td>
                                    <td><strong>${{ number_format($country->total_amount, 0) }}</strong></td>
                                    <td style="min-width: 150px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="af-progress-bar flex-grow-1">
                                                <div class="af-progress-fill {{ $progressClass }}" style="width: {{ $collectionRate }}%"></div>
                                            </div>
                                            <span class="small fw-semibold">{{ number_format($collectionRate, 0) }}%</span>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">{{ __('No data available') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Critical Deadlines -->
        <div class="col-lg-4">
            <div class="af-report-card">
                <div class="af-report-card-header">
                    <div class="af-report-card-title">
                        <i class="fas fa-exclamation-triangle text-danger"></i> {{ __('Critical Deadlines') }}
                    </div>
                    <span class="badge bg-danger">{{ count($reportData['critical_deadlines'] ?? []) }}</span>
                </div>
                <div class="af-report-card-body p-0">
                    <div class="af-critical-list">
                        @forelse($reportData['critical_deadlines'] ?? [] as $deadline)
                        @php
                            $daysUntil = (int) \Carbon\Carbon::parse($deadline->due_date)->diffInDays(\Carbon\Carbon::today(), false) * -1;
                        @endphp
                        <a href="{{ route('patent.annual-fees-management.show', $deadline->id) }}" class="af-critical-item text-decoration-none">
                            <div class="af-critical-priority {{ $daysUntil < 0 ? 'critical' : 'high' }}"></div>
                            <div class="af-critical-info">
                                <div class="af-critical-ref">{{ $deadline->aipt_ref }}</div>
                                <div class="af-critical-country">{{ $deadline->country_name }} • Year {{ $deadline->fee_year }}</div>
                            </div>
                            <div class="text-end">
                                <div class="af-critical-amount">${{ number_format($deadline->total_amount_due ?? 0, 0) }}</div>
                                <div class="af-critical-due">
                                    @if($daysUntil < 0)
                                        {{ abs($daysUntil) }}d overdue
                                    @else
                                        {{ $daysUntil }}d left
                                    @endif
                                </div>
                            </div>
                        </a>
                        @empty
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-check-circle fa-2x mb-2 text-success"></i>
                            <p class="mb-0">{{ __('No critical deadlines') }}</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fee Year Distribution -->
    <div class="row">
        <div class="col-lg-6">
            <div class="af-report-card">
                <div class="af-report-card-header">
                    <div class="af-report-card-title">
                        <i class="fas fa-calendar-alt"></i> {{ __('By Fee Year') }}
                    </div>
                </div>
                <div class="af-report-card-body">
                    <div class="af-chart-container">
                        <canvas id="yearChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="af-report-card">
                <div class="af-report-card-header">
                    <div class="af-report-card-title">
                        <i class="fas fa-user-check"></i> {{ __('Client Confirmation Status') }}
                    </div>
                </div>
                <div class="af-report-card-body p-0">
                    <div class="table-responsive">
                        <table class="af-table">
                            <thead>
                                <tr>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Count') }}</th>
                                    <th>{{ __('Amount') }}</th>
                                    <th>{{ __('Percentage') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $totalConfirmations = collect($reportData['by_confirmation_status'] ?? [])->sum('count');
                                @endphp
                                @forelse($reportData['by_confirmation_status'] ?? [] as $conf)
                                @php
                                    $percentage = $totalConfirmations > 0 ? ($conf->count / $totalConfirmations) * 100 : 0;
                                    $statusClass = [
                                        'confirmed' => 'success',
                                        'pending' => 'warning',
                                        'sent' => 'info',
                                        'declined' => 'danger',
                                        'no_response' => 'secondary',
                                        'escalated' => 'danger'
                                    ][$conf->client_confirmation_status ?? 'pending'] ?? 'secondary';
                                @endphp
                                <tr>
                                    <td>
                                        <span class="badge bg-{{ $statusClass }}">
                                            {{ ucfirst(str_replace('_', ' ', $conf->client_confirmation_status ?? 'pending')) }}
                                        </span>
                                    </td>
                                    <td><strong>{{ $conf->count }}</strong></td>
                                    <td>${{ number_format($conf->total_amount ?? 0, 0) }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="af-progress-bar flex-grow-1" style="width: 80px;">
                                                <div class="af-progress-fill {{ $statusClass == 'success' ? 'success' : ($statusClass == 'danger' ? 'danger' : 'warning') }}" 
                                                     style="width: {{ $percentage }}%"></div>
                                            </div>
                                            <span class="small">{{ number_format($percentage, 0) }}%</span>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">{{ __('No data available') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('.select2').select2({
        allowClear: true,
        placeholder: 'Select...'
    });

    // Status Distribution Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'Paid', 'Overdue', 'Waived'],
            datasets: [{
                data: [
                    {{ $reportData['summary']['pending_deadlines'] ?? 0 }},
                    {{ $reportData['summary']['paid_deadlines'] ?? 0 }},
                    {{ $reportData['summary']['overdue_deadlines'] ?? 0 }},
                    {{ $reportData['summary']['waived_deadlines'] ?? 0 }}
                ],
                backgroundColor: ['#fbbf24', '#34d399', '#f87171', '#a78bfa'],
                borderWidth: 0,
                cutout: '70%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });

    // Monthly Chart
    const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
    const monthlyData = @json($reportData['by_month'] ?? []);
    
    new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: monthlyData.map(d => d.month),
            datasets: [{
                label: 'Amount Due',
                data: monthlyData.map(d => d.total_amount),
                backgroundColor: 'rgba(37, 99, 235, 0.8)',
                borderRadius: 8
            }, {
                label: 'Amount Paid',
                data: monthlyData.map(d => d.amount_paid),
                backgroundColor: 'rgba(5, 150, 105, 0.8)',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: value => '$' + value.toLocaleString()
                    }
                }
            }
        }
    });

    // Fee Year Chart
    const yearCtx = document.getElementById('yearChart').getContext('2d');
    const yearData = @json($reportData['by_year'] ?? []);
    
    new Chart(yearCtx, {
        type: 'bar',
        data: {
            labels: yearData.map(d => 'Year ' + d.fee_year),
            datasets: [{
                label: 'Pending',
                data: yearData.map(d => d.pending),
                backgroundColor: '#fbbf24',
                borderRadius: 4
            }, {
                label: 'Paid',
                data: yearData.map(d => d.paid),
                backgroundColor: '#34d399',
                borderRadius: 4
            }, {
                label: 'Overdue',
                data: yearData.map(d => d.overdue),
                backgroundColor: '#f87171',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            },
            scales: {
                x: {
                    stacked: true
                },
                y: {
                    stacked: true,
                    beginAtZero: true
                }
            }
        }
    });
});
</script>
@endpush

