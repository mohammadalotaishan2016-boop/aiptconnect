@extends('feemanagement::layouts.master')

@section('title', 'Reports')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-file-earmark-bar-graph"></i> Fee Management Reports</h2>
            <p class="text-muted mb-0">Analytics and reporting for fees</p>
        </div>
        <div>
            <button class="btn btn-outline-primary" onclick="window.print()">
                <i class="bi bi-printer"></i> Print Report
            </button>
        </div>
    </div>
</div>

<div class="row">
    <!-- Fee Summary -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Fee Summary</h5>
            </div>
            <div class="card-body">
                <canvas id="feeSummaryChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Fee Distribution by Category -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Category Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Currency Distribution -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-currency-exchange"></i> Currency Distribution</h5>
            </div>
            <div class="card-body">
                <h6 class="text-muted mb-3">Official Fees</h6>
                <div class="mb-4">
                    @php
                        $officialFees = \Modules\FeeManagement\Entities\OfficialFee::active()
                            ->select('currency', \DB::raw('count(*) as count'), \DB::raw('sum(base_amount * exchange_rate) as total'))
                            ->groupBy('currency')
                            ->get();
                    @endphp
                    @forelse($officialFees as $fee)
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <strong>{{ $fee->currency }}</strong>
                                <small class="text-muted">({{ $fee->count }} fees)</small>
                            </div>
                            <span class="badge bg-info">{{ number_format($fee->total, 2) }} SAR</span>
                        </div>
                    @empty
                        <p class="text-muted">No official fees found</p>
                    @endforelse
                </div>

                <h6 class="text-muted mb-3">Attorney Fees</h6>
                <div>
                    @php
                        $attorneyFees = \Modules\FeeManagement\Entities\AttorneyFee::active()
                            ->select('currency', \DB::raw('count(*) as count'), \DB::raw('sum(base_amount * exchange_rate) as total'))
                            ->groupBy('currency')
                            ->get();
                    @endphp
                    @forelse($attorneyFees as $fee)
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <strong>{{ $fee->currency }}</strong>
                                <small class="text-muted">({{ $fee->count }} fees)</small>
                            </div>
                            <span class="badge bg-success">{{ number_format($fee->total, 2) }} SAR</span>
                        </div>
                    @empty
                        <p class="text-muted">No attorney fees found</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Fee Status Overview -->
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-check-circle"></i> Status Overview</h5>
            </div>
            <div class="card-body">
                @php
                    $officialStatus = \Modules\FeeManagement\Entities\OfficialFee::select('status', \DB::raw('count(*) as count'))
                        ->groupBy('status')
                        ->pluck('count', 'status');
                    
                    $attorneyStatus = \Modules\FeeManagement\Entities\AttorneyFee::select('status', \DB::raw('count(*) as count'))
                        ->groupBy('status')
                        ->pluck('count', 'status');
                @endphp

                <h6 class="text-muted mb-3">Official Fees</h6>
                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Draft</span>
                        <span class="badge bg-secondary">{{ $officialStatus['draft'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Active</span>
                        <span class="badge bg-success">{{ $officialStatus['active'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Archived</span>
                        <span class="badge bg-warning">{{ $officialStatus['archived'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Superseded</span>
                        <span class="badge bg-info">{{ $officialStatus['superseded'] ?? 0 }}</span>
                    </div>
                </div>

                <h6 class="text-muted mb-3">Attorney Fees</h6>
                <div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Draft</span>
                        <span class="badge bg-secondary">{{ $attorneyStatus['draft'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Active</span>
                        <span class="badge bg-success">{{ $attorneyStatus['active'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Archived</span>
                        <span class="badge bg-warning">{{ $attorneyStatus['archived'] ?? 0 }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Superseded</span>
                        <span class="badge bg-info">{{ $attorneyStatus['superseded'] ?? 0 }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Reports Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-table"></i> Fee Categories Summary</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Procedures</th>
                        <th>Official Fees</th>
                        <th>Attorney Fees</th>
                        <th>Total Fees</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $categories = \Modules\FeeManagement\Entities\FeeCategory::withCount(['feeTypes'])
                            ->with(['feeTypes.officialFees', 'feeTypes.attorneyFees'])
                            ->get();
                    @endphp
                    @foreach($categories as $category)
                        @php
                            $officialCount = $category->feeTypes->sum(function($type) {
                                return $type->officialFees->count();
                            });
                            $attorneyCount = $category->feeTypes->sum(function($type) {
                                return $type->attorneyFees->count();
                            });
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $category->name }}</strong>
                                <br><small class="text-muted">{{ $category->code }}</small>
                            </td>
                            <td>{{ $category->fee_types_count }}</td>
                            <td>{{ $officialCount }}</td>
                            <td>{{ $attorneyCount }}</td>
                            <td><strong>{{ $officialCount + $attorneyCount }}</strong></td>
                            <td>
                                @if($category->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Fee Summary Chart
    const summaryCtx = document.getElementById('feeSummaryChart').getContext('2d');
    new Chart(summaryCtx, {
        type: 'bar',
        data: {
            labels: ['Official Fees', 'Attorney Fees', 'Fee Schedules'],
            datasets: [{
                label: 'Count',
                data: [
                    {{ \Modules\FeeManagement\Entities\OfficialFee::count() }},
                    {{ \Modules\FeeManagement\Entities\AttorneyFee::count() }},
                    {{ \Modules\FeeManagement\Entities\FeeSchedule::count() }}
                ],
                backgroundColor: [
                    'rgba(54, 162, 235, 0.5)',
                    'rgba(75, 192, 192, 0.5)',
                    'rgba(153, 102, 255, 0.5)'
                ],
                borderColor: [
                    'rgba(54, 162, 235, 1)',
                    'rgba(75, 192, 192, 1)',
                    'rgba(153, 102, 255, 1)'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Category Distribution Chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    @php
        $categoryData = \Modules\FeeManagement\Entities\FeeCategory::withCount('feeTypes')->get();
    @endphp
    new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($categoryData->pluck('name')) !!},
            datasets: [{
                data: {!! json_encode($categoryData->pluck('fee_types_count')) !!},
                backgroundColor: [
                    'rgba(255, 99, 132, 0.5)',
                    'rgba(54, 162, 235, 0.5)',
                    'rgba(255, 206, 86, 0.5)',
                    'rgba(75, 192, 192, 0.5)',
                    'rgba(153, 102, 255, 0.5)',
                    'rgba(255, 159, 64, 0.5)'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
});
</script>
@endsection

