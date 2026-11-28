@extends('hr::layouts.app')

@section('title', 'Create Performance Review')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-plus text-primary me-2"></i>
                        Create Performance Review
                    </h1>
                                                    <p class="text-muted mb-0">
                                    @if(auth()->user()->hrEmployee)
                                        @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                            Create a comprehensive performance evaluation for any employee
                                        @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                            Create a comprehensive performance evaluation for your team member
                                        @endif
                                    @else
                                        Create a comprehensive performance evaluation for an employee
                                    @endif
                                </p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee)
                        @if(auth()->user()->hrEmployee->hr_role === 'manager')
                            <a href="{{ route('hr.dashboard.manager') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'hr_team')
                            <a href="{{ route('hr.dashboard.hr-team') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @endif
                    @endif
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                        <a href="{{ route('hr.employee.performance') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to My Performance
                        </a>
                    @else
                        <a href="{{ route('hr.performances.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Performance Reviews
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Create Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-clipboard-list me-2"></i>
                        Performance Review Information
                    </h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('hr.performances.store') }}" id="performanceForm">
                        @csrf
                        
                        <div class="row">
                            <!-- Employee Selection -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="employee_id" class="form-label">Employee <span class="text-danger">*</span></label>
                                    <select class="form-control @error('employee_id') is-invalid @enderror" 
                                            id="employee_id" name="employee_id" required>
                                        <option value="">Select Employee</option>
                                        @foreach($employees as $employee)
                                            <option value="{{ $employee->id }}" 
                                                {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                                                {{ $employee->first_name }} {{ $employee->last_name }} 
                                                ({{ $employee->position->title ?? 'N/A' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('employee_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Reviewer Selection -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="reviewer_id" class="form-label">Reviewer <span class="text-danger">*</span></label>
                                    <select class="form-control @error('reviewer_id') is-invalid @enderror" 
                                            id="reviewer_id" name="reviewer_id" required>
                                        <option value="">Select Reviewer</option>
                                        @foreach($reviewers as $reviewer)
                                            <option value="{{ $reviewer->id }}" 
                                                {{ old('reviewer_id') == $reviewer->id ? 'selected' : '' }}>
                                                {{ $reviewer->first_name }} {{ $reviewer->last_name }} 
                                                ({{ $reviewer->position->title ?? 'N/A' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('reviewer_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Review Type -->
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="review_type" class="form-label">Review Type <span class="text-danger">*</span></label>
                                    <select class="form-control @error('review_type') is-invalid @enderror" 
                                            id="review_type" name="review_type" required>
                                        <option value="">Select Type</option>
                                        <option value="quarterly" {{ old('review_type') === 'quarterly' ? 'selected' : '' }}>Quarterly</option>
                                        <option value="annual" {{ old('review_type') === 'annual' ? 'selected' : '' }}>Annual</option>
                                        <option value="probation" {{ old('review_type') === 'probation' ? 'selected' : '' }}>Probation</option>
                                        <option value="project" {{ old('review_type') === 'project' ? 'selected' : '' }}>Project-based</option>
                                        <option value="promotion" {{ old('review_type') === 'promotion' ? 'selected' : '' }}>Promotion</option>
                                    </select>
                                    @error('review_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Review Period -->
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="review_period" class="form-label">Review Period <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('review_period') is-invalid @enderror" 
                                           id="review_period" name="review_period" 
                                           value="{{ old('review_period', 'Q' . ceil(now()->month / 3) . ' ' . now()->year) }}" 
                                           placeholder="e.g., Q1 2024" required>
                                    @error('review_period')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Review Date -->
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="review_date" class="form-label">Review Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control @error('review_date') is-invalid @enderror" 
                                           id="review_date" name="review_date" 
                                           value="{{ old('review_date', date('Y-m-d')) }}" 
                                           max="{{ date('Y-m-d') }}" required>
                                    <div class="form-text text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Cannot be in the future
                                    </div>
                                    @error('review_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Next Review Date -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="next_review_date" class="form-label">Next Review Date</label>
                                    <input type="date" class="form-control @error('next_review_date') is-invalid @enderror" 
                                           id="next_review_date" name="next_review_date" 
                                           value="{{ old('next_review_date') }}"
                                           min="{{ date('Y-m-d') }}">
                                    <div class="form-text text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Cannot be in the past
                                    </div>
                                    @error('next_review_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-control @error('status') is-invalid @enderror" 
                                            id="status" name="status" required>
                                        <option value="">Select Status</option>
                                        <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="in_progress" {{ old('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                        <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="cancelled" {{ old('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Overall Rating -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <label class="form-label">Overall Rating <span class="text-danger">*</span></label>
                                <div class="rating-input">
                                    <div class="rating-stars">
                                        @for($i = 5; $i >= 1; $i--)
                                            <input type="radio" id="star{{ $i }}" name="overall_rating" value="{{ $i }}" 
                                                   {{ old('overall_rating') == $i ? 'checked' : '' }} required>
                                            <label for="star{{ $i }}" title="{{ $i }} star{{ $i > 1 ? 's' : '' }}">
                                                <i class="far fa-star"></i>
                                            </label>
                                        @endfor
                                    </div>
                                    <div class="rating-labels mt-2">
                                        <span class="badge bg-danger">1 - Unsatisfactory</span>
                                        <span class="badge bg-warning">2 - Needs Improvement</span>
                                        <span class="badge bg-primary">3 - Meets Expectations</span>
                                        <span class="badge bg-info">4 - Exceeds Expectations</span>
                                        <span class="badge bg-success">5 - Outstanding</span>
                                    </div>
                                </div>
                                @error('overall_rating')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Competency Scores -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="mb-3">
                                    <i class="fas fa-chart-bar me-2"></i>
                                    Competency Assessment
                                </h5>
                                <div class="row">
                                    @foreach(['Technical Skills', 'Problem Solving', 'Communication', 'Teamwork', 'Leadership', 'Initiative', 'Reliability', 'Adaptability'] as $index => $competency)
                                        @php
                                            $key = strtolower(str_replace(' ', '_', $competency));
                                        @endphp
                                        <div class="col-md-6 mb-3">
                                            <label for="{{ $key }}" class="form-label">{{ $competency }}</label>
                                            <select class="form-control" id="{{ $key }}" name="competency_scores[{{ $key }}]">
                                                <option value="">Select Rating</option>
                                                <option value="1" {{ old("competency_scores.{$key}") == '1' ? 'selected' : '' }}>1 - Poor</option>
                                                <option value="2" {{ old("competency_scores.{$key}") == '2' ? 'selected' : '' }}>2 - Below Average</option>
                                                <option value="3" {{ old("competency_scores.{$key}") == '3' ? 'selected' : '' }}>3 - Average</option>
                                                <option value="4" {{ old("competency_scores.{$key}") == '4' ? 'selected' : '' }}>4 - Above Average</option>
                                                <option value="5" {{ old("competency_scores.{$key}") == '5' ? 'selected' : '' }}>5 - Excellent</option>
                                            </select>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- Goals and Achievements -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="goals" class="form-label">Goals & Objectives</label>
                                    <textarea class="form-control @error('goals') is-invalid @enderror" 
                                              id="goals" name="goals" rows="4" 
                                              placeholder="List the goals and objectives for this review period">{{ old('goals') }}</textarea>
                                    @error('goals')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="achievements" class="form-label">Key Achievements</label>
                                    <textarea class="form-control @error('achievements') is-invalid @enderror" 
                                              id="achievements" name="achievements" rows="4" 
                                              placeholder="List the key achievements during this period">{{ old('achievements') }}</textarea>
                                    @error('achievements')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Strengths and Areas for Improvement -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="strengths" class="form-label">Strengths</label>
                                    <textarea class="form-control @error('strengths') is-invalid @enderror" 
                                              id="strengths" name="strengths" rows="4" 
                                              placeholder="Identify the employee's key strengths">{{ old('strengths') }}</textarea>
                                    @error('strengths')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="areas_for_improvement" class="form-label">Areas for Improvement</label>
                                    <textarea class="form-control @error('areas_for_improvement') is-invalid @enderror" 
                                              id="areas_for_improvement" name="areas_for_improvement" rows="4" 
                                              placeholder="Identify areas where the employee can improve">{{ old('areas_for_improvement') }}</textarea>
                                    @error('areas_for_improvement')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Development Plan and Support -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="support_needed" class="form-label">Support & Training Needed</label>
                                    <textarea class="form-control @error('support_needed') is-invalid @enderror" 
                                              id="support_needed" name="support_needed" rows="4" 
                                              placeholder="Identify training and support requirements">{{ old('support_needed') }}</textarea>
                                    @error('support_needed')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="career_aspirations" class="form-label">Career Aspirations</label>
                                    <textarea class="form-control @error('career_aspirations') is-invalid @enderror" 
                                              id="career_aspirations" name="career_aspirations" rows="4" 
                                              placeholder="Employee's career goals and aspirations">{{ old('career_aspirations') }}</textarea>
                                    @error('career_aspirations')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Comments Section -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="reviewer_comments" class="form-label">Reviewer Comments</label>
                                    <textarea class="form-control @error('reviewer_comments') is-invalid @enderror" 
                                              id="reviewer_comments" name="reviewer_comments" rows="4" 
                                              placeholder="Manager's comments and feedback">{{ old('reviewer_comments') }}</textarea>
                                    @error('reviewer_comments')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="employee_comments" class="form-label">Employee Comments</label>
                                    <textarea class="form-control @error('employee_comments') is-invalid @enderror" 
                                              id="employee_comments" name="employee_comments" rows="4" 
                                              placeholder="Employee's self-assessment and comments">{{ old('employee_comments') }}</textarea>
                                    @error('employee_comments')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="hr_comments" class="form-label">HR Comments</label>
                                    <textarea class="form-control @error('hr_comments') is-invalid @enderror" 
                                              id="hr_comments" name="hr_comments" rows="4" 
                                              placeholder="HR team comments and recommendations">{{ old('hr_comments') }}</textarea>
                                    @error('hr_comments')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="d-flex justify-content-end gap-2">
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                                <a href="{{ route('hr.employee.performance') }}" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>
                                    Cancel
                                </a>
                            @else
                                <a href="{{ route('hr.performances.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-times me-2"></i>
                                    Cancel
                                </a>
                            @endif
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-save me-2"></i>
                                Create Performance Review
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-calculate next review date based on review type
    const reviewType = document.getElementById('review_type');
    const reviewDate = document.getElementById('review_date');
    const nextReviewDate = document.getElementById('next_review_date');
    
    function calculateNextReviewDate() {
        if (reviewType.value && reviewDate.value) {
            const date = new Date(reviewDate.value);
            let monthsToAdd = 3; // Default quarterly
            
            switch(reviewType.value) {
                case 'annual':
                    monthsToAdd = 12;
                    break;
                case 'probation':
                    monthsToAdd = 3;
                    break;
                case 'project':
                    monthsToAdd = 6;
                    break;
                case 'promotion':
                    monthsToAdd = 12;
                    break;
                default:
                    monthsToAdd = 3;
            }
            
            date.setMonth(date.getMonth() + monthsToAdd);
            nextReviewDate.value = date.toISOString().split('T')[0];
        }
    }
    
    reviewType.addEventListener('change', calculateNextReviewDate);
    reviewDate.addEventListener('change', calculateNextReviewDate);
    
    // Real-time date validation
    reviewDate.addEventListener('change', function() {
        const selectedDate = new Date(this.value);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (selectedDate > today) {
            this.setCustomValidity('Review date cannot be in the future.');
            this.classList.add('is-invalid');
        } else {
            this.setCustomValidity('');
            this.classList.remove('is-invalid');
        }
    });
    
    nextReviewDate.addEventListener('change', function() {
        if (this.value) {
            const selectedDate = new Date(this.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (selectedDate < today) {
                this.setCustomValidity('Next review date cannot be in the past.');
                this.classList.add('is-invalid');
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
            }
        }
    });
    
    // Form validation
    const form = document.getElementById('performanceForm');
    form.addEventListener('submit', function(e) {
        const employeeId = document.getElementById('employee_id').value;
        const reviewerId = document.getElementById('reviewer_id').value;
        const reviewType = document.getElementById('review_type').value;
        const reviewPeriod = document.getElementById('review_period').value;
        const reviewDate = document.getElementById('review_date').value;
        const status = document.getElementById('status').value;
        const overallRating = document.querySelector('input[name="overall_rating"]:checked');
        
        if (!employeeId || !reviewerId || !reviewType || !reviewPeriod || !reviewDate || !status || !overallRating) {
            e.preventDefault();
            alert('Please fill in all required fields.');
            return false;
        }
        
        // Check if review date is not in the future
        const selectedDate = new Date(reviewDate);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (selectedDate > today) {
            e.preventDefault();
            alert('Review date cannot be in the future.');
            document.getElementById('review_date').focus();
            return false;
        }
        
        // Check if next review date is not in the past (if provided)
        if (nextReviewDate.value) {
            const nextDate = new Date(nextReviewDate.value);
            if (nextDate < today) {
                e.preventDefault();
                alert('Next review date cannot be in the past.');
                document.getElementById('next_review_date').focus();
                return false;
            }
        }
    });
});
</script>

<style>
.rating-input {
    text-align: center;
}

.rating-stars {
    display: inline-block;
    direction: rtl;
}

.rating-stars input {
    display: none;
}

.rating-stars label {
    cursor: pointer;
    font-size: 2rem;
    color: #ddd;
    padding: 0 0.1em;
    transition: color 0.2s ease;
}

.rating-stars label:hover,
.rating-stars label:hover ~ label,
.rating-stars input:checked ~ label {
    color: #ffc107;
}

.rating-labels {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}

.form-label {
    font-weight: 600;
    color: #374151;
}

.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.btn {
    font-weight: 500;
}

.invalid-feedback {
    font-size: 0.875rem;
}

.badge {
    font-size: 0.75rem;
}
</style>
@endsection
