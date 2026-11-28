@extends('accounting::layouts.app')

@section('title', 'Analytics Dashboard')

@section('content')
@if(isset($error))
    <div class="row">
        <div class="col-md-12">
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i>
                {{ $error }}
            </div>
        </div>
    </div>
@endif

<div class="row">
    <div class="col-md-12">
        <!-- Header with Summary -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card bg-gradient-primary text-white">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h3 class="mb-2">Financial Analytics Dashboard</h3>
                                <p class="mb-0">Comprehensive insights into your accounting performance</p>
                            </div>
                            <div class="col-md-3 text-end">
                                <div class="d-flex justify-content-end align-items-center">
                                    <div class="me-3">
                                        <small>Last Updated</small>
                                        <div id="lastUpdated">{{ now()->format('M d, Y H:i') }}</div>
                                    </div>
                                    <i class="fas fa-chart-line fa-2x"></i>
                                </div>
                            </div>
                            <div class="col-md-3 text-end">
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-light btn-sm" onclick="exportData('pdf')">
                                        <i class="fas fa-file-pdf me-1"></i>PDF
                                    </button>
                                    <button type="button" class="btn btn-light btn-sm" onclick="exportData('excel')">
                                        <i class="fas fa-file-excel me-1"></i>Excel
                                    </button>
                                    <button type="button" class="btn btn-light btn-sm" onclick="refreshData()">
                                        <i class="fas fa-sync-alt me-1"></i>Refresh
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Key Performance Indicators -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card border-left-primary h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Revenue</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">${{ number_format($stats['total_revenue'], 2) }}</div>
                                <div class="text-xs text-muted">
                                    @if($revenueAnalytics['yearly_growth'] > 0)
                                        <i class="fas fa-arrow-up text-success"></i> {{ number_format($revenueAnalytics['yearly_growth'], 1) }}% vs last year
                                    @else
                                        <i class="fas fa-arrow-down text-danger"></i> {{ number_format(abs($revenueAnalytics['yearly_growth']), 1) }}% vs last year
                                    @endif
                                </div>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-dollar-sign fa-2x text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-left-success h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Active Clients</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($clientAnalytics['active_clients']) }}</div>
                                <div class="text-xs text-muted">
                                    {{ number_format($clientAnalytics['client_retention_rate'], 1) }}% retention rate
                                </div>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-users fa-2x text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-left-info h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Payment Conversion</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($performanceMetrics['payment_conversion_rate'], 1) }}%</div>
                                <div class="text-xs text-muted">
                                    Avg {{ number_format($performanceMetrics['avg_days_to_payment'], 1) }} days to payment
                                </div>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-percentage fa-2x text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-left-warning h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending Amount</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">${{ number_format($stats['pending_amount'], 2) }}</div>
                                <div class="text-xs text-muted">
                                    ${{ number_format($stats['overdue_amount'], 2) }} overdue
                                </div>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-clock fa-2x text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue Analytics -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-chart-line me-2"></i>Revenue Trends (Last 12 Months)
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="revenueTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-chart-pie me-2"></i>Revenue Distribution
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="revenueDistributionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Metrics -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-chart-bar me-2"></i>Invoice Status Distribution
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="invoiceStatusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-chart-area me-2"></i>Payment Methods
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="paymentMethodsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Aging Analysis & Top Clients -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-clock me-2"></i>Accounts Receivable Aging
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="agingAnalysisChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-trophy me-2"></i>Top Clients by Revenue
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Revenue</th>
                                        <th>Invoices</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($topClients->take(8) as $client)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-2">
                                                    <i class="fas fa-user-circle fa-lg text-primary"></i>
                                                </div>
                                                <div>
                                                    <div class="font-weight-bold">{{ Str::limit($client->name, 20) }}</div>
                                                    <small class="text-muted">{{ $client->reference }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold">${{ number_format($client->total_revenue, 2) }}</div>
                                            @if($client->pending_revenue > 0)
                                                <small class="text-warning">${{ number_format($client->pending_revenue, 2) }} pending</small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">{{ $client->total_invoices }}</span>
                                            <small class="text-muted">({{ $client->paid_invoices }} paid)</small>
                                        </td>
                                        <td>
                                            @if($client->pending_revenue > 0)
                                                <span class="badge bg-warning">Pending</span>
                                            @else
                                                <span class="badge bg-success">Active</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Service Analytics & Geographic Data -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-cogs me-2"></i>Top Services by Revenue
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="topServicesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-globe me-2"></i>Revenue by Country
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="geographicChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Advanced Analytics -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-chart-line me-2"></i>Performance Metrics & Forecasts
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="text-center">
                                    <div class="h4 mb-0 text-primary">{{ number_format($performanceMetrics['client_satisfaction_score'] ?? 0, 1) }}%</div>
                                    <div class="text-xs text-muted">Client Satisfaction</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <div class="h4 mb-0 text-success">{{ number_format($performanceMetrics['invoice_processing_time'] ?? 0, 1) }} days</div>
                                    <div class="text-xs text-muted">Avg Processing Time</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <div class="h4 mb-0 text-info">${{ number_format($trendAnalysis['growth_forecast']['next_month'] ?? 0, 2) }}</div>
                                    <div class="text-xs text-muted">Next Month Forecast</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <div class="h4 mb-0 text-warning">{{ number_format($trendAnalysis['growth_forecast']['growth_rate'] ?? 0, 1) }}%</div>
                                    <div class="text-xs text-muted">Growth Rate</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-history me-2"></i>Recent Payments
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            @foreach($paymentAnalytics['recent_payments']->take(5) as $payment)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-success"></div>
                                <div class="timeline-content">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong>{{ $payment->invoice->client->name ?? 'Unknown Client' }}</strong>
                                            <div class="text-muted">${{ number_format($payment->amount, 2) }}</div>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted">{{ $payment->paid_on->format('M d, Y') }}</small>
                                            <div><span class="badge bg-info">{{ $payment->method }}</span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-chart-bar me-2"></i>Seasonal Patterns
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="seasonalPatternsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.border-left-primary { border-left: 4px solid #4e73df !important; }
.border-left-success { border-left: 4px solid #1cc88a !important; }
.border-left-info { border-left: 4px solid #36b9cc !important; }
.border-left-warning { border-left: 4px solid #f6c23e !important; }
.bg-gradient-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important; }
.text-xs { font-size: 0.75rem !important; }
.avatar-sm { width: 30px; height: 30px; }
.timeline { position: relative; }
.timeline-item { position: relative; padding-left: 30px; margin-bottom: 20px; }
.timeline-content { padding: 10px; background: #f8f9fa; border-radius: 5px; }

/* Responsive improvements */
@media (max-width: 768px) {
    .card-body { padding: 1rem; }
    .h5 { font-size: 1.1rem; }
    .text-xs { font-size: 0.7rem; }
    .btn-group .btn { font-size: 0.8rem; padding: 0.25rem 0.5rem; }
}

/* Print styles */
@media print {
    .btn-group, .timeline { display: none !important; }
    .card { border: 1px solid #ddd !important; box-shadow: none !important; }
    .bg-gradient-primary { background: #4e73df !important; }
    .text-white { color: #000 !important; }
    .border-left-primary, .border-left-success, .border-left-info, .border-left-warning { 
        border-left: 2px solid #ddd !important; 
    }
    .card-header { background: #f8f9fa !important; }
    .table { font-size: 0.8rem; }
    .badge { background: #6c757d !important; color: white !important; }
}

/* Loading states */
.loading { opacity: 0.6; pointer-events: none; }
.spinner-border-sm { width: 1rem; height: 1rem; }

/* Chart tooltips */
.chart-tooltip { 
    background: rgba(0,0,0,0.8); 
    color: white; 
    padding: 5px 10px; 
    border-radius: 4px; 
    font-size: 12px; 
}

/* Performance indicators */
.performance-indicator {
    transition: all 0.3s ease;
    border-radius: 8px;
    overflow: hidden;
}

.performance-indicator:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* Data tables */
.table-responsive {
    border-radius: 8px;
    overflow: hidden;
}

.table th {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.5px;
}

/* Status badges */
.badge {
    font-size: 0.7rem;
    padding: 0.35em 0.65em;
    border-radius: 12px;
}

/* Chart containers */
.chart-container {
    position: relative;
    height: 300px;
    margin: 20px 0;
    border: 1px solid #e3e6f0;
    border-radius: 0.35rem;
    background-color: #fff;
    padding: 15px;
}

.chart-container canvas {
    max-height: 100% !important;
    max-width: 100% !important;
}

/* Responsive charts */
@media (max-width: 576px) {
    .chart-container { height: 200px; }
}
</style>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('Analytics dashboard loaded');
    console.log('Chart.js version:', Chart.version);
    
    // Test if Chart.js is working
    const testCanvas = document.createElement('canvas');
    testCanvas.width = 100;
    testCanvas.height = 100;
    document.body.appendChild(testCanvas);
    
    try {
        const testCtx = testCanvas.getContext('2d');
        new Chart(testCtx, {
            type: 'line',
            data: {
                labels: ['Test'],
                datasets: [{
                    label: 'Test',
                    data: [1],
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)'
                }]
            },
            options: {
                responsive: false,
                maintainAspectRatio: false
            }
        });
        console.log('Chart.js is working correctly');
        document.body.removeChild(testCanvas);
    } catch (error) {
        console.error('Chart.js test failed:', error);
    }
    
    // Revenue Trend Chart
    const revenueTrendCanvas = document.getElementById('revenueTrendChart');
    if (!revenueTrendCanvas) {
        console.error('Revenue trend canvas not found');
        return;
    }
    const revenueTrendCtx = revenueTrendCanvas.getContext('2d');
    const monthlyRevenueData = {!! json_encode($monthlyRevenue->pluck('total')) !!};
    const monthlyRevenueLabels = {!! json_encode($monthlyRevenue->map(function($item) { 
        return date('M Y', mktime(0, 0, 0, $item->month, 1, $item->year)); 
    })) !!};
    
    console.log('Monthly revenue data:', monthlyRevenueData);
    console.log('Monthly revenue labels:', monthlyRevenueLabels);
    
    if (!monthlyRevenueData || monthlyRevenueData.length === 0) {
        console.warn('No monthly revenue data available');
        return;
    }
    
    try {
        new Chart(revenueTrendCtx, {
            type: 'line',
            data: {
                labels: monthlyRevenueLabels,
                datasets: [{
                    label: 'Revenue',
                    data: monthlyRevenueData,
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
        console.log('Revenue trend chart created successfully');
    } catch (error) {
        console.error('Error creating revenue trend chart:', error);
    }

    // Revenue Distribution Chart
    const revenueDistributionCanvas = document.getElementById('revenueDistributionChart');
    if (!revenueDistributionCanvas) {
        console.error('Revenue distribution canvas not found');
        return;
    }
    const revenueDistributionCtx = revenueDistributionCanvas.getContext('2d');
    new Chart(revenueDistributionCtx, {
        type: 'doughnut',
        data: {
            labels: ['Paid', 'Pending', 'Overdue'],
            datasets: [{
                data: [
                    {{ $stats['total_revenue'] }},
                    {{ $stats['pending_amount'] }},
                    {{ $stats['overdue_amount'] }}
                ],
                backgroundColor: [
                    'rgba(75, 192, 192, 0.8)',
                    'rgba(255, 205, 86, 0.8)',
                    'rgba(255, 99, 132, 0.8)'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // Invoice Status Chart
    const invoiceStatusCtx = document.getElementById('invoiceStatusChart').getContext('2d');
    new Chart(invoiceStatusCtx, {
        type: 'bar',
        data: {
            labels: ['Draft', 'Issued', 'Paid', 'Partial', 'Cancelled', 'Overdue'],
            datasets: [{
                label: 'Count',
                data: [
                    {{ $invoiceStatusCounts['draft'] }},
                    {{ $invoiceStatusCounts['issued'] }},
                    {{ $invoiceStatusCounts['paid'] }},
                    {{ $invoiceStatusCounts['paid_partial'] }},
                    {{ $invoiceStatusCounts['cancelled'] }},
                    {{ $invoiceStatusCounts['overdue'] }}
                ],
                backgroundColor: [
                    'rgba(108, 117, 125, 0.8)',
                    'rgba(255, 205, 86, 0.8)',
                    'rgba(75, 192, 192, 0.8)',
                    'rgba(255, 159, 64, 0.8)',
                    'rgba(255, 99, 132, 0.8)',
                    'rgba(220, 53, 69, 0.8)'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Payment Methods Chart
    const paymentMethodsCtx = document.getElementById('paymentMethodsChart').getContext('2d');
    new Chart(paymentMethodsCtx, {
        type: 'pie',
        data: {
            labels: {!! json_encode($paymentAnalytics['payment_methods']->pluck('method')) !!},
            datasets: [{
                data: {!! json_encode($paymentAnalytics['payment_methods']->pluck('total')) !!},
                backgroundColor: [
                    'rgba(75, 192, 192, 0.8)',
                    'rgba(255, 205, 86, 0.8)',
                    'rgba(255, 99, 132, 0.8)',
                    'rgba(153, 102, 255, 0.8)'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // Aging Analysis Chart
    const agingAnalysisCtx = document.getElementById('agingAnalysisChart').getContext('2d');
    new Chart(agingAnalysisCtx, {
        type: 'bar',
        data: {
            labels: ['Current', '30-60 Days', '60-90 Days', 'Over 90 Days'],
            datasets: [{
                label: 'Amount',
                data: [
                    {{ $agingAnalysis['current'] }},
                    {{ $agingAnalysis['30_60_days'] }},
                    {{ $agingAnalysis['60_90_days'] }},
                    {{ $agingAnalysis['over_90_days'] }}
                ],
                backgroundColor: [
                    'rgba(75, 192, 192, 0.8)',
                    'rgba(255, 205, 86, 0.8)',
                    'rgba(255, 159, 64, 0.8)',
                    'rgba(255, 99, 132, 0.8)'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Top Services Chart
    const topServicesCtx = document.getElementById('topServicesChart').getContext('2d');
    new Chart(topServicesCtx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($serviceAnalytics['top_services']->pluck('service_name')->filter()) !!},
            datasets: [{
                label: 'Revenue',
                data: {!! json_encode($serviceAnalytics['top_services']->pluck('total_revenue')->map(function($value) { return $value ?? 0; })) !!},
                backgroundColor: 'rgba(75, 192, 192, 0.8)'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Geographic Chart
    const geographicCtx = document.getElementById('geographicChart').getContext('2d');
    new Chart(geographicCtx, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($geographicAnalytics['revenue_by_country']->pluck('country.name')->map(function($name) { return $name ?? 'Unknown'; })) !!},
            datasets: [{
                data: {!! json_encode($geographicAnalytics['revenue_by_country']->pluck('total_revenue')) !!},
                backgroundColor: [
                    'rgba(75, 192, 192, 0.8)',
                    'rgba(255, 205, 86, 0.8)',
                    'rgba(255, 99, 132, 0.8)',
                    'rgba(153, 102, 255, 0.8)',
                    'rgba(255, 159, 64, 0.8)'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // Seasonal Patterns Chart
    const seasonalPatternsCtx = document.getElementById('seasonalPatternsChart').getContext('2d');
    new Chart(seasonalPatternsCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($trendAnalysis['seasonal_patterns']->pluck('month')->filter()) !!},
            datasets: [{
                label: 'Average Revenue',
                data: {!! json_encode($trendAnalysis['seasonal_patterns']->pluck('avg_revenue')->map(function($value) { return $value ?? 0; })) !!},
                borderColor: 'rgb(153, 102, 255)',
                backgroundColor: 'rgba(153, 102, 255, 0.2)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Auto-refresh data every 5 minutes
    setInterval(function() {
        refreshData();
    }, 300000);

    // Export functionality
    window.exportData = function(format) {
        const loadingSpinner = '<div class="spinner-border spinner-border-sm me-2" role="status"></div>Exporting...';
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        
        button.innerHTML = loadingSpinner;
        button.disabled = true;

        // Simulate export process
        setTimeout(function() {
            button.innerHTML = originalContent;
            button.disabled = false;
            
            if (format === 'pdf') {
                window.print();
            } else if (format === 'excel') {
                // Create CSV download
                const csvContent = generateCSV();
                const blob = new Blob([csvContent], { type: 'text/csv' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'accounting_analytics_' + new Date().toISOString().split('T')[0] + '.csv';
                a.click();
                window.URL.revokeObjectURL(url);
            }
        }, 2000);
    };

    // Refresh data functionality
    window.refreshData = function() {
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        
        button.innerHTML = '<div class="spinner-border spinner-border-sm me-2" role="status"></div>Refreshing...';
        button.disabled = true;

        // Reload the page to get fresh data
        setTimeout(function() {
            window.location.reload();
        }, 1000);
    };

    // Generate CSV for export
    function generateCSV() {
        const headers = ['Metric', 'Value', 'Date'];
        const data = [
            ['Total Revenue', '${{ number_format($stats['total_revenue'], 2) }}', '{{ now()->format('Y-m-d') }}'],
            ['Total Clients', '{{ number_format($stats['total_clients']) }}', '{{ now()->format('Y-m-d') }}'],
            ['Total Invoices', '{{ number_format($stats['total_invoices']) }}', '{{ now()->format('Y-m-d') }}'],
            ['Pending Amount', '${{ number_format($stats['pending_amount'], 2) }}', '{{ now()->format('Y-m-d') }}'],
            ['Payment Conversion Rate', '{{ number_format($performanceMetrics['payment_conversion_rate'], 1) }}%', '{{ now()->format('Y-m-d') }}'],
            ['Client Satisfaction Score', '{{ number_format($performanceMetrics['client_satisfaction_score'], 1) }}%', '{{ now()->format('Y-m-d') }}']
        ];

        return [headers, ...data].map(row => row.join(',')).join('\n');
    }

    // Update last updated timestamp
    function updateTimestamp() {
        const now = new Date();
        document.getElementById('lastUpdated').textContent = now.toLocaleString();
    }

    // Update timestamp every minute
    setInterval(updateTimestamp, 60000);
});
</script>
@endsection 