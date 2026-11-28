@extends("hr::layouts.app")

@section('title', 'Employee Performance - ' . $employee->first_name . ' ' . $employee->last_name)

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-chart-line text-primary me-2"></i>
                        Performance Review
                    </h1>
                    <p class="text-muted mb-0">
                        Performance management and review for {{ $employee->first_name }} {{ $employee->last_name }}
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hr.employees.show', $employee) }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Profile
                    </a>
                    @if(auth()->user()->hrEmployee && (auth()->user()->hrEmployee?->canManageEmployees()))
                        <a href="{{ route('hr.performances.create', ['employee_id' => $employee->id]) }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            New Review
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Employee Info Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center">
                                <div class="avatar-lg me-3">
                                    <div class="avatar-title bg-light text-primary rounded-circle">
                                        {{ strtoupper(substr($employee->first_name, 0, 1) . substr($employee->last_name, 0, 1)) }}
                                    </div>
                                </div>
                                <div>
                                    <h5 class="card-title mb-1">{{ $employee->first_name }} {{ $employee->last_name }}</h5>
                                    <p class="text-muted mb-0">{{ $employee->position->title ?? 'N/A' }} • {{ $employee->department->name ?? 'N/A' }}</p>
                                    <small class="text-muted">Employee ID: {{ $employee->employee_id }}</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <div class="d-flex justify-content-md-end gap-2">
                                <span class="badge bg-{{ $employee->employment_status === 'active' ? 'success' : 'warning' }} fs-6">
                                    {{ ucfirst($employee->employment_status) }}
                                </span>
                                <span class="badge bg-info fs-6">
                                    {{ ucfirst(str_replace('_', ' ', $employee->hr_role)) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Overview -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $performances->total() }}</h3>
                            <p class="stats-label mb-0">Total Reviews</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clipboard-list fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            @php
                                $latestPerformance = $performances->first();
                                $currentRating = $latestPerformance ? $latestPerformance->overall_rating : 'N/A';
                            @endphp
                            <h3 class="stats-number text-success">{{ $currentRating }}</h3>
                            <p class="stats-label mb-0">Current Rating</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-star fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            @php
                                $completedReviews = $performances->where('status', 'completed')->count();
                            @endphp
                            <h3 class="stats-number text-info">{{ $completedReviews }}</h3>
                            <p class="stats-label mb-0">Completed Reviews</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            @php
                                $pendingReviews = $performances->where('status', 'pending')->count();
                            @endphp
                            <h3 class="stats-number text-warning">{{ $pendingReviews }}</h3>
                            <p class="stats-label mb-0">Pending Reviews</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clock fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('hr::partials.taskops-employee-stats', ['taskopsStats' => $taskopsStats ?? null, 'employee' => $employee, 'wrapperClass' => 'mb-4'])

    @if(!empty($taskopsStats))
    <div class="row mb-4">
        <div class="col-md-8 col-lg-6">
            <div class="card border-primary h-100">
                <div class="card-header bg-white">
                    <strong><i class="fas fa-balance-scale text-primary me-2"></i> HR vs TaskOps evaluation</strong>
                </div>
                <div class="card-body">
                    @php
                        $latestHr = $performances->first();
                    @endphp
                    <p class="mb-2">
                        <span class="text-muted">Latest HR review (overall):</span>
                        <strong>{{ $latestHr?->overall_rating ?? '—' }}</strong>
                    </p>
                    <p class="mb-0">
                        <span class="text-muted">TaskOps manager reviews (avg. on assigned tasks):</span>
                        <strong>
                            @if(($taskopsStats['taskops_review_avg'] ?? null) !== null)
                                {{ number_format((float) $taskopsStats['taskops_review_avg'], 2) }} / 5
                            @else
                                —
                            @endif
                        </strong>
                        <span class="text-muted">({{ (int) ($taskopsStats['taskops_review_count'] ?? 0) }} reviews)</span>
                    </p>
                    <p class="small text-muted mt-3 mb-0">Formal HR cycles and TaskOps task reviews are separate; together they show workload time and operational feedback.</p>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Performance Reviews -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Performance Reviews</h5>
                        <div class="d-flex gap-2">
                            <div class="input-group" style="width: 250px;">
                                <input type="text" class="form-control" id="searchReviews" placeholder="Search reviews...">
                                <button class="btn btn-outline-secondary" type="button">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" data-filter="all">All Reviews</a></li>
                                    <li><a class="dropdown-item" href="#" data-filter="completed">Completed</a></li>
                                    <li><a class="dropdown-item" href="#" data-filter="pending">Pending</a></li>
                                    <li><a class="dropdown-item" href="#" data-filter="overdue">Overdue</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if($performances->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle" id="performanceTable">
                                <thead>
                                    <tr>
                                        <th>Review Period</th>
                                        <th>Reviewer</th>
                                        <th>Overall Rating</th>
                                        <th>Status</th>
                                        <th>Review Date</th>
                                        <th>Next Review</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($performances as $performance)
                                        <tr data-status="{{ $performance->status }}">
                                            <td>
                                                <div>
                                                    <strong>{{ $performance->review_period ?? 'N/A' }}</strong>
                                                    <br>
                                                    <small class="text-muted">{{ $performance->review_type ?? 'Annual Review' }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                @if($performance->reviewer)
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-sm me-2">
                                                            <div class="avatar-title bg-light text-primary rounded-circle">
                                                                {{ strtoupper(substr($performance->reviewer->first_name ?? 'R', 0, 1) . substr($performance->reviewer->last_name ?? 'V', 0, 1)) }}
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <strong>{{ $performance->reviewer->first_name ?? 'Unknown' }} {{ $performance->reviewer->last_name ?? 'Reviewer' }}</strong>
                                                            <br>
                                                            <small class="text-muted">{{ $performance->reviewer->position->title ?? 'N/A' }}</small>
                                                        </div>
                                                    </div>
                                                @else
                                                    <span class="text-muted">Not Assigned</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="rating-display me-2">
                                                        @for($i = 1; $i <= 5; $i++)
                                                            <i class="fas fa-star {{ $i <= ((float)($performance->overall_rating ?? 0)) ? 'text-warning' : 'text-muted' }}"></i>
                                                        @endfor
                                                    </div>
                                                    <span class="badge bg-{{ (float)($performance->overall_rating ?? 0) >= 4 ? 'success' : ((float)($performance->overall_rating ?? 0) >= 3 ? 'warning' : 'danger') }}">
                                                        {{ number_format((float)($performance->overall_rating ?? 0), 1) }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $performance->status === 'completed' ? 'success' : ($performance->status === 'pending' ? 'warning' : 'danger') }}">
                                                    {{ ucfirst($performance->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($performance->review_date)
                                                    <div>
                                                        <strong>{{ \Carbon\Carbon::parse($performance->review_date)->format('M d, Y') }}</strong>
                                                        <br>
                                                        <small class="text-muted">{{ \Carbon\Carbon::parse($performance->review_date)->diffForHumans() }}</small>
                                                    </div>
                                                @else
                                                    <span class="text-muted">Not Set</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($performance->next_review_date)
                                                    <div>
                                                        <strong>{{ \Carbon\Carbon::parse($performance->next_review_date)->format('M d, Y') }}</strong>
                                                        <br>
                                                        <small class="text-muted">{{ \Carbon\Carbon::parse($performance->next_review_date)->diffForHumans() }}</small>
                                                    </div>
                                                @else
                                                    <span class="text-muted">Not Set</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                        Actions
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li>
                                                            <a class="dropdown-item" href="{{ route('hr.performances.show', $performance) }}">
                                                                <i class="fas fa-eye me-1"></i> View Details
                                                            </a>
                                                        </li>
                                                        @if(auth()->user()->hrEmployee && (auth()->user()->hrEmployee?->canManageEmployees()))
                                                            <li>
                                                                <a class="dropdown-item" href="{{ route('hr.performances.edit', $performance) }}">
                                                                    <i class="fas fa-edit me-1"></i> Edit
                                                                </a>
                                                            </li>
                                                            @if($performance->status === 'pending')
                                                                <li>
                                                                    <a class="dropdown-item" href="#" onclick="completeReview({{ $performance->id }})">
                                                                        <i class="fas fa-check me-1"></i> Mark Complete
                                                                    </a>
                                                                </li>
                                                            @endif
                                                        @endif
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <p class="text-muted mb-0">
                                    Showing {{ $performances->firstItem() }} to {{ $performances->lastItem() }} of {{ $performances->total() }} reviews
                                </p>
                            </div>
                            <div>
                                {{ $performances->links() }}
                            </div>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Performance Reviews Found</h5>
                            <p class="text-muted">This employee doesn't have any performance reviews yet.</p>
                            @if(auth()->user()->hrEmployee && (auth()->user()->hrEmployee?->canManageEmployees()))
                                <a href="{{ route('hr.performances.create', ['employee_id' => $employee->id]) }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-1"></i> Create First Review
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Trends -->
    @if($performances->count() > 1)
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Performance Trends</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Rating Progression</h6>
                            <div class="performance-trend">
                                @foreach($performances->take(5) as $index => $performance)
                                    <div class="trend-item d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-muted">{{ $performance->review_period ?? 'Review ' . ($index + 1) }}</span>
                                        <div class="d-flex align-items-center">
                                            <div class="rating-display me-2">
                                                @for($i = 1; $i <= 5; $i++)
                                                    <i class="fas fa-star {{ $i <= ((float)($performance->overall_rating ?? 0)) ? 'text-warning' : 'text-muted' }}" style="font-size: 12px;"></i>
                                                @endfor
                                            </div>
                                            <span class="badge bg-{{ (float)($performance->overall_rating ?? 0) >= 4 ? 'success' : ((float)($performance->overall_rating ?? 0) >= 3 ? 'warning' : 'danger') }}">
                                                {{ number_format((float)($performance->overall_rating ?? 0), 1) }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6>Review Completion Rate</h6>
                            <div class="completion-stats">
                                @php
                                    $totalReviews = $performances->count();
                                    $completedReviews = $performances->where('status', 'completed')->count();
                                    $completionRate = $totalReviews > 0 ? ($completedReviews / $totalReviews) * 100 : 0;
                                @endphp
                                <div class="progress mb-3" style="height: 25px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ $completionRate }}%" aria-valuenow="{{ $completionRate }}" aria-valuemin="0" aria-valuemax="100">
                                        {{ number_format($completionRate, 1) }}%
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Completed: {{ $completedReviews }}</span>
                                    <span class="text-muted">Total: {{ $totalReviews }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Search functionality
    $('#searchReviews').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $("#performanceTable tbody tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });

    // Filter functionality
    $('.dropdown-item[data-filter]').on('click', function(e) {
        e.preventDefault();
        var filter = $(this).data('filter');
        
        if (filter === 'all') {
            $("#performanceTable tbody tr").show();
        } else if (filter === 'completed') {
            $("#performanceTable tbody tr").hide();
            $("#performanceTable tbody tr[data-status='completed']").show();
        } else if (filter === 'pending') {
            $("#performanceTable tbody tr").hide();
            $("#performanceTable tbody tr[data-status='pending']").show();
        } else if (filter === 'overdue') {
            $("#performanceTable tbody tr").hide();
            $("#performanceTable tbody tr").each(function() {
                var nextReviewDate = $(this).find('td:nth-child(6) strong').text();
                if (nextReviewDate && new Date(nextReviewDate) < new Date()) {
                    $(this).show();
                }
            });
        }
    });
});

// Complete review function
function completeReview(performanceId) {
    if (confirm('Are you sure you want to mark this review as complete?')) {
        // You can implement AJAX call here to update the review status
        window.location.href = `/hr/performances/${performanceId}/complete`;
    }
}
</script>
@endpush

@push('styles')
<style>
.stats-card {
    transition: transform 0.2s ease-in-out;
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stats-card:hover {
    transform: translateY(-2px);
}

.stats-number {
    font-size: 1.8rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.stats-label {
    color: #6c757d;
    font-size: 0.875rem;
}

.avatar-lg {
    width: 60px;
    height: 60px;
}

.avatar-sm {
    width: 32px;
    height: 32px;
}

.avatar-title {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 600;
}

.rating-display .fas.fa-star {
    font-size: 14px;
}

.performance-trend .trend-item {
    padding: 8px 12px;
    background: #f8f9fa;
    border-radius: 6px;
}

.completion-stats .progress {
    background-color: #e9ecef;
}

.table th {
    font-weight: 600;
    background-color: #f8f9fa;
    border-top: none;
}

.badge {
    font-size: 0.75rem;
    padding: 0.375rem 0.75rem;
}

.btn-sm {
    padding: 0.25rem 0.75rem;
    font-size: 0.875rem;
}

.dropdown-menu {
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    border: none;
}

.dropdown-item {
    padding: 0.5rem 1rem;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
}

.card {
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}
</style>
@endpush
@endsection
