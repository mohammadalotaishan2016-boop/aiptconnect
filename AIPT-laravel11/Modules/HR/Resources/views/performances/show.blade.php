@extends("hr::layouts.app")

@section('title', 'Performance Review Details')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-star text-primary me-2"></i>
                        Performance Review Details
                    </h1>
                    <p class="text-muted mb-0">
                        @if($performance->employee)
                            Performance review for {{ $performance->employee->full_name }}
                        @else
                            Performance review details
                        @endif
                    </p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                        <a href="{{ route('hr.employee.performance') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to My Performance
                        </a>
                    @else
                        <a href="{{ route('hr.performances.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Performances
                        </a>
                    @endif
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                        <a href="{{ route('hr.performances.edit', $performance) }}" class="btn btn-warning">
                            <i class="fas fa-edit me-2"></i>
                            Edit Review
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Overview -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $performance->overall_rating ?? 'N/A' }}</h4>
                            <small>Overall Rating</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-star fa-2x"></i>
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
                            <h4 class="mb-0">{{ ucfirst($performance->performance_level ?? 'N/A') }}</h4>
                            <small>Performance Level</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-chart-line fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $performance->goals_achieved ?? 0 }}</h4>
                            <small>Goals Achieved</small>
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
                            <h4 class="mb-0">{{ $performance->goals_missed ?? 0 }}</h4>
                            <small>Goals Missed</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Main Performance Details -->
        <div class="col-md-8">
            <!-- Basic Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Review Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Employee</label>
                            <div class="d-flex align-items-center">
                                @if($performance->employee && $performance->employee->img_path)
                                    <img src="{{ asset($performance->employee->img_path) }}" 
                                         class="rounded-circle me-2" width="40" height="40" 
                                         alt="{{ $performance->employee->full_name }}">
                                @else
                                    <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center me-2" 
                                         style="width: 40px; height: 40px;">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                @endif
                                <div>
                                    <div class="font-weight-bold text-dark">
                                        {{ $performance->employee->full_name ?? 'N/A' }}
                                    </div>
                                    <small class="text-muted">
                                        {{ $performance->employee->employee_id ?? 'N/A' }}
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Reviewer</label>
                            <div>
                                @if($performance->reviewer)
                                    <span class="badge bg-info text-white">
                                        {{ $performance->reviewer?->full_name ?? 'N/A' }}
                                    </span>
                                @else
                                    <span class="text-muted">Not assigned</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Review Type</label>
                            <div>
                                <span class="badge bg-secondary text-white">
                                    {{ ucwords(str_replace('_', ' ', $performance->review_type ?? 'N/A')) }}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Review Period</label>
                            <div class="text-dark">{{ $performance->review_period ?? 'N/A' }}</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Review Date</label>
                            <div class="text-dark">
                                {{ $performance->review_date ? $performance->review_date->format('M d, Y') : 'N/A' }}
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Next Review Date</label>
                            <div class="text-dark">
                                {{ $performance->next_review_date ? $performance->next_review_date->format('M d, Y') : 'N/A' }}
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Status</label>
                            <div>
                                @switch($performance->status)
                                    @case('draft')
                                        <span class="badge bg-secondary text-white">Draft</span>
                                        @break
                                    @case('submitted')
                                        <span class="badge bg-warning text-dark">Submitted</span>
                                        @break
                                    @case('approved')
                                        <span class="badge bg-success text-white">Approved</span>
                                        @break
                                    @case('rejected')
                                        <span class="badge bg-danger text-white">Rejected</span>
                                        @break
                                    @default
                                        <span class="badge bg-light text-dark">{{ ucfirst($performance->status ?? 'N/A') }}</span>
                                @endswitch
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Review Type Flags</label>
                            <div>
                                @if($performance->is_self_assessment)
                                    <span class="badge bg-primary text-white me-1">Self Assessment</span>
                                @endif
                                @if($performance->is_peer_review)
                                    <span class="badge bg-info text-white me-1">Peer Review</span>
                                @endif
                                @if($performance->is_360_degree)
                                    <span class="badge bg-success text-white me-1">360° Review</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Goals Assessment -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bullseye me-2"></i>
                        Goals Assessment
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-success">Goals Achieved</h6>
                            @if(!empty($performance->goals_achieved) && $performance->goals_achieved > 0)
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <strong>{{ $performance->goals_achieved }}</strong> goals achieved
                                </div>
                            @else
                                <p class="text-muted">No goals achieved recorded.</p>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-warning">Goals Missed</h6>
                            @if(!empty($performance->goals_missed) && $performance->goals_missed > 0)
                                <div class="alert alert-warning">
                                    <i class="fas fa-times-circle me-2"></i>
                                    <strong>{{ $performance->goals_missed }}</strong> goals missed
                                </div>
                            @else
                                <p class="text-muted">No goals missed recorded.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Strengths and Weaknesses -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-balance-scale me-2"></i>
                        Strengths & Areas for Improvement
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-success">Strengths</h6>
                            @if(!empty($performance->strengths) && is_array($performance->strengths))
                                <ul class="list-group list-group-flush">
                                    @foreach($performance->strengths as $strength)
                                        <li class="list-group-item d-flex align-items-center">
                                            <i class="fas fa-plus-circle text-success me-2"></i>
                                            {{ $strength }}
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-muted">No strengths recorded.</p>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-warning">Areas for Improvement</h6>
                            @if(!empty($performance->weaknesses) && is_array($performance->weaknesses))
                                <ul class="list-group list-group-flush">
                                    @foreach($performance->weaknesses as $weakness)
                                        <li class="list-group-item d-flex align-items-center">
                                            <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                                            {{ $weakness }}
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-muted">No areas for improvement recorded.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Development Plan -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-road me-2"></i>
                        Development Plan
                    </h5>
                </div>
                <div class="card-body">
                    @if(!empty($performance->development_plan) && is_array($performance->development_plan))
                        <ul class="list-group list-group-flush">
                            @foreach($performance->development_plan as $plan)
                                <li class="list-group-item d-flex align-items-center">
                                    <i class="fas fa-arrow-right text-primary me-2"></i>
                                    {{ $plan }}
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-muted">No development plan recorded.</p>
                    @endif
                </div>
            </div>

            <!-- Training Recommendations -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-graduation-cap me-2"></i>
                        Training Recommendations
                    </h5>
                </div>
                <div class="card-body">
                    @if(!empty($performance->training_recommendations) && is_array($performance->training_recommendations))
                        <ul class="list-group list-group-flush">
                            @foreach($performance->training_recommendations as $training)
                                <li class="list-group-item d-flex align-items-center">
                                    <i class="fas fa-book text-info me-2"></i>
                                    {{ $training }}
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-muted">No training recommendations recorded.</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Rating Details -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-chart-bar me-2"></i>
                        Rating Details
                    </h6>
                </div>
                <div class="card-body">
                    @if($performance->overall_score)
                        <div class="text-center mb-3">
                            <div class="display-4 text-primary">{{ number_format($performance->overall_score, 1) }}</div>
                            <small class="text-muted">Overall Score</small>
                        </div>
                    @endif
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Overall Rating</label>
                        <div class="d-flex align-items-center">
                            @for($i = 1; $i <= 5; $i++)
                                @if($i <= ($performance->overall_score ?? 0))
                                    <i class="fas fa-star text-warning me-1"></i>
                                @else
                                    <i class="far fa-star text-muted me-1"></i>
                                @endif
                            @endfor
                            <span class="ms-2">{{ $performance->overall_rating ?? 'N/A' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Competency Scores -->
            @if(!empty($performance->competency_scores) && is_array($performance->competency_scores))
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-tasks me-2"></i>
                        Competency Scores
                    </h6>
                </div>
                <div class="card-body">
                    @foreach($performance->competency_scores as $competency => $score)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="text-muted">{{ ucwords(str_replace('_', ' ', $competency)) }}</small>
                                <small class="text-dark">{{ $score }}/5</small>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-{{ $score >= 4 ? 'success' : ($score >= 3 ? 'warning' : 'danger') }}" 
                                     style="width: {{ ($score / 5) * 100 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Recommendations -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-lightbulb me-2"></i>
                        Recommendations
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Promotion Readiness</label>
                        <div>
                            <span class="badge bg-{{ $performance->promotion_readiness === 'ready' ? 'success' : ($performance->promotion_readiness === 'developing' ? 'warning' : 'secondary') }} text-white">
                                {{ ucfirst($performance->promotion_readiness ?? 'Not specified') }}
                            </span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Salary Recommendation</label>
                        <div class="text-dark">{{ $performance->salary_recommendation ?? 'No recommendation' }}</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Bonus Recommendation</label>
                        <div class="text-dark">{{ $performance->bonus_recommendation ?? 'No recommendation' }}</div>
                    </div>
                </div>
            </div>

            <!-- Career Aspirations -->
            @if(!empty($performance->career_aspirations) && is_array($performance->career_aspirations))
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-rocket me-2"></i>
                        Career Aspirations
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        @foreach($performance->career_aspirations as $aspiration)
                            <li class="list-group-item d-flex align-items-center">
                                <i class="fas fa-arrow-up text-success me-2"></i>
                                {{ $aspiration }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Comments Section -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-comments me-2"></i>
                        Review Comments
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @if($performance->review_notes)
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">General Review Notes</label>
                            <div class="border rounded p-3 bg-light">
                                {{ $performance->review_notes }}
                            </div>
                        </div>
                        @endif
                        
                        @if($performance->employee_comments)
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Employee Comments</label>
                            <div class="border rounded p-3 bg-light">
                                {{ $performance->employee_comments }}
                            </div>
                        </div>
                        @endif
                        
                        @if($performance->manager_comments)
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Manager Comments</label>
                            <div class="border rounded p-3 bg-light">
                                {{ $performance->manager_comments }}
                            </div>
                        </div>
                        @endif
                        
                        @if($performance->hr_comments)
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">HR Comments</label>
                            <div class="border rounded p-3 bg-light">
                                {{ $performance->hr_comments }}
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-center gap-2">
                        @if($performance->status === 'draft')
                            <form action="{{ route('hr.performances.submit', $performance) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-2"></i>
                                    Submit for Review
                                </button>
                            </form>
                        @endif
                        
                        @if($performance->status === 'submitted')
                            <form action="{{ route('hr.performances.approve', $performance) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success me-2">
                                    <i class="fas fa-check me-2"></i>
                                    Approve
                                </button>
                            </form>
                            <form action="{{ route('hr.performances.reject', $performance) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-danger">
                                    <i class="fas fa-times me-2"></i>
                                    Reject
                                </button>
                            </form>
                        @endif
                        
                        <a href="{{ route('hr.performances.edit', $performance) }}" class="btn btn-warning">
                            <i class="fas fa-edit me-2"></i>
                            Edit Review
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize any JavaScript functionality here
    console.log('Performance show page loaded successfully');
});
</script>
@endpush

<style>
/* Custom styling for the performance show view */
.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.badge {
    font-size: 0.75rem;
    padding: 0.375rem 0.75rem;
}

.list-group-item {
    border: none;
    padding: 0.5rem 0;
}

.progress {
    background-color: #e9ecef;
    border-radius: 0.25rem;
}

.progress-bar {
    border-radius: 0.25rem;
}

/* Statistics cards */
.card.bg-primary, .card.bg-success, .card.bg-info, .card.bg-warning {
    border: none;
}

.card.bg-primary .card-body, .card.bg-success .card-body, 
.card.bg-info .card-body, .card.bg-warning .card-body {
    padding: 1.5rem;
}

/* Rating stars */
.fa-star.text-warning {
    color: #ffc107 !important;
}

.fa-star.text-muted {
    color: #6c757d !important;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .d-flex.justify-content-between {
        flex-direction: column;
        gap: 1rem;
    }
    
    .d-flex.justify-content-center.gap-2 {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .d-flex.justify-content-center.gap-2 .btn {
        width: 100%;
    }
}
</style>
