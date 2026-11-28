@extends('hr::layouts.app')

@section('title', 'Monthly Excuse Limit')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-calendar text-primary me-2"></i>
                        Monthly Excuse Limit
                    </h1>
                    <p class="text-muted mb-0">Track your excuse usage and remaining limits</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hr.excuses.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>
                        Request New Excuse
                    </a>
                    <a href="{{ route('hr.excuses.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Excuses
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Current Month Status -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-chart-pie me-2"></i>
                        Current Month Status ({{ Carbon\Carbon::now()->format('F Y') }})
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                Maximum Allowed
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $monthlyLimit['max_excuses'] ?? 0 }}</div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-info shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                Used This Month
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $monthlyLimit['monthly_count'] ?? 0 }}</div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-calendar-minus fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                Remaining
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $monthlyLimit['remaining'] }}</div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-calendar-plus fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-{{ $monthlyLimit['can_submit'] ? 'success' : 'danger' }} shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-{{ $monthlyLimit['can_submit'] ? 'success' : 'danger' }} text-uppercase mb-1">
                                                Status
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                @if($monthlyLimit['can_submit'])
                                                    Available
                                                @else
                                                    Limit Reached
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-{{ $monthlyLimit['can_submit'] ? 'check-circle' : 'exclamation-triangle' }} fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mt-4">
                        <h6 class="text-primary mb-2">Usage Progress</h6>
                        <div class="progress" style="height: 25px;">
                            @php
                                $percentage = $monthlyLimit['max_excuses'] > 0 ? ($monthlyLimit['monthly_count'] / $monthlyLimit['max_excuses']) * 100 : 0;
                                $progressClass = $percentage >= 80 ? 'bg-danger' : ($percentage >= 60 ? 'bg-warning' : 'bg-success');
                            @endphp
                            <div class="progress-bar {{ $progressClass }}" role="progressbar" 
                                 style="width: {{ $percentage }}%" 
                                 aria-valuenow="{{ $monthlyLimit['monthly_count'] }}" 
                                 aria-valuemin="0" 
                                 aria-valuemax="{{ $monthlyLimit['max_excuses'] }}">
                                {{ $monthlyLimit['monthly_count'] }}/{{ $monthlyLimit['max_excuses'] }}
                            </div>
                        </div>
                        <small class="text-muted">
                            @if(isset($monthlyLimit['can_submit']) && $monthlyLimit['can_submit'])
                                You have {{ $monthlyLimit['remaining'] ?? 0 }} excuse{{ ($monthlyLimit['remaining'] ?? 0) != 1 ? 's' : '' }} remaining this month
                            @else
                                You have reached the monthly limit of {{ $monthlyLimit['max_excuses'] ?? 0 }} excuses
                            @endif
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Excuses History -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-history me-2"></i>
                        Excuses This Month ({{ Carbon\Carbon::now()->format('F Y') }})
                    </h6>
                </div>
                <div class="card-body">
                    @if($monthlyExcuses->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Duration</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($monthlyExcuses as $excuse)
                                        <tr>
                                            <td>
                                                <div class="text-muted">{{ $excuse->date ? $excuse->date->format('M d, Y') : 'N/A' }}</div>
                                                <div class="text-muted small">
                                                    @if($excuse->start_time && $excuse->end_time)
                                                        {{ \Carbon\Carbon::parse($excuse->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($excuse->end_time)->format('H:i') }}
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                                                        <span class="badge bg-info text-white">
                                            {{ ucwords(str_replace('_', ' ', $excuse->type)) }}
                                        </span>
                                                @if($excuse->priority === 'high')
                                                    <span class="badge bg-danger text-white ms-1">High</span>
                                                @elseif($excuse->priority === 'normal')
                                                    <span class="badge bg-warning text-dark ms-1">Normal</span>
                                                @else
                                                    <span class="badge bg-secondary text-white ms-1">Low</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($excuse->duration_hours)
                                                    {{ $excuse->duration_hours }} hours
                                                @else
                                                    N/A
                                                @endif
                                            </td>
                                            <td>
                                                <div class="text-truncate" style="max-width: 200px;" title="{{ $excuse->reason }}">
                                                    {{ $excuse->reason }}
                                                </div>
                                            </td>
                                            <td>
                                                @if($excuse->status === 'pending')
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="fas fa-clock me-1"></i>
                                                        Pending
                                                    </span>
                                                @elseif($excuse->status === 'approved')
                                                    <span class="badge bg-success text-white">
                                                        <i class="fas fa-check-circle me-1"></i>
                                                        Approved
                                                    </span>
                                                @elseif($excuse->status === 'rejected')
                                                    <span class="badge bg-danger text-white">
                                                        <i class="fas fa-times-circle me-1"></i>
                                                        Rejected
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.excuses.show', $excuse) }}" 
                                                       class="btn btn-sm btn-outline-primary" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @if($excuse->status === 'pending')
                                                        <a href="{{ route('hr.excuses.edit', $excuse) }}" 
                                                           class="btn btn-sm btn-outline-warning" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No excuses this month</h5>
                            <p class="text-muted">You haven't submitted any excuses for {{ Carbon\Carbon::now()->format('F Y') }} yet.</p>
                            @if($monthlyLimit['can_submit'])
                                <a href="{{ route('hr.excuses.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Submit Your First Excuse
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Information Cards -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle me-2"></i>
                        Monthly Limit Rules
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Maximum 3 excuses allowed per month
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Limit resets on the 1st of each month
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Rejected excuses don't count toward limit
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Submit excuses within 24 hours of occurrence
                        </li>
                        <li>
                            <i class="fas fa-check text-success me-2"></i>
                            All excuses are reviewed by your manager
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-lightbulb me-2"></i>
                        Tips for Managing Excuses
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Plan ahead and use excuses wisely
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Provide detailed reasons and documentation
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Submit requests promptly after incidents
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Communicate with your manager if needed
                        </li>
                        <li>
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Keep track of your monthly usage
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('Monthly limit view loaded successfully');
    
    // Add some interactivity to the progress bar
    const progressBar = document.querySelector('.progress-bar');
    if (progressBar) {
        const percentage = parseInt(progressBar.style.width);
        
        // Add animation class based on percentage
        if (percentage >= 80) {
            progressBar.classList.add('progress-bar-striped', 'progress-bar-animated');
        }
    }
});
</script>

<style>
.progress {
    background-color: #f8f9fc;
    border-radius: 0.35rem;
}

.progress-bar {
    transition: width 0.6s ease;
    font-weight: 600;
    line-height: 25px;
}

.border-left-primary {
    border-left: 0.25rem solid #4e73df !important;
}

.border-left-info {
    border-left: 0.25rem solid #36b9cc !important;
}

.border-left-success {
    border-left: 0.25rem solid #1cc88a !important;
}

.border-left-danger {
    border-left: 0.25rem solid #e74a3b !important;
}

.border-left-warning {
    border-left: 0.25rem solid #f6c23e !important;
}
</style>
@endpush
