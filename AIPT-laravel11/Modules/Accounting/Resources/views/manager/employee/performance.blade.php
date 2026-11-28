@extends('accounting::layouts.app')

@section('title', 'Employee Performance')

@section('header-buttons')
    <a href="{{ route('accounting.manager.employees') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Employees
    </a>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Employee Info -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-user me-2"></i>Employee Performance Report
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                @if($employee->img_path)
                                    <img src="{{ asset($employee->img_path) }}" class="rounded-circle mb-3" width="100" height="100">
                                @else
                                    <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 100px; height: 100px;">
                                        <i class="fas fa-user fa-3x text-white"></i>
                                    </div>
                                @endif
                                <h5>{{ $employee->name }}</h5>
                                <p class="text-muted">{{ $employee->position ?? 'Employee' }}</p>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="card bg-primary text-white">
                                        <div class="card-body text-center">
                                            <h4>{{ $performance['total_transactions'] ?? 0 }}</h4>
                                            <p class="mb-0">Total Transactions</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-success text-white">
                                        <div class="card-body text-center">
                                            <h4>{{ $performance['total_amount'] ?? 0 }}</h4>
                                            <p class="mb-0">Total Amount (USD)</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-info text-white">
                                        <div class="card-body text-center">
                                            <h4>{{ $performance['accuracy_rate'] ?? 0 }}%</h4>
                                            <p class="mb-0">Accuracy Rate</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Charts -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-line me-2"></i>Monthly Transaction Volume
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="transactionChart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Transaction Types Distribution
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="typeChart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-history me-2"></i>Recent Activity
                    </h5>
                </div>
                <div class="card-body">
                    @if(isset($performance['recent_activity']) && count($performance['recent_activity']) > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Description</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($performance['recent_activity'] as $activity)
                                        <tr>
                                            <td>{{ $activity['date'] ?? 'N/A' }}</td>
                                            <td>
                                                <span class="badge bg-{{ $activity['type'] === 'invoice' ? 'info' : ($activity['type'] === 'payment' ? 'success' : 'warning') }}">
                                                    {{ ucfirst($activity['type'] ?? 'Unknown') }}
                                                </span>
                                            </td>
                                            <td>{{ $activity['description'] ?? 'N/A' }}</td>
                                            <td>{{ $activity['amount'] ?? 'N/A' }}</td>
                                            <td>
                                                <span class="badge bg-{{ $activity['status'] === 'completed' ? 'success' : 'warning' }}">
                                                    {{ ucfirst($activity['status'] ?? 'Pending') }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-3">
                            <i class="fas fa-info-circle fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No recent activity found</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Transaction Volume Chart
const transactionCtx = document.getElementById('transactionChart').getContext('2d');
new Chart(transactionCtx, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
            label: 'Transactions',
            data: [12, 19, 15, 25, 22, 30],
            borderColor: 'rgb(75, 192, 192)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Transaction Types Chart
const typeCtx = document.getElementById('typeChart').getContext('2d');
new Chart(typeCtx, {
    type: 'doughnut',
    data: {
        labels: ['Invoices', 'Payments', 'Statements'],
        datasets: [{
            data: [45, 35, 20],
            backgroundColor: [
                'rgb(54, 162, 235)',
                'rgb(75, 192, 192)',
                'rgb(255, 205, 86)'
            ]
        }]
    },
    options: {
        responsive: true
    }
});
</script>
@endsection 