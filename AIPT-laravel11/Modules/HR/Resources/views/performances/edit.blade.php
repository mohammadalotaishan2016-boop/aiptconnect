@extends("hr::layouts.app")

@section('title', 'Edit Performance Review')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-chart-line me-2"></i>
                        Edit Performance Review
                    </h1>
                    <p class="text-muted mb-0">Update performance review for {{ $performance->employee->first_name }} {{ $performance->employee->last_name }}</p>
                </div>
                <div>
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                        <a href="{{ route('hr.employee.performance') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to My Performance
                        </a>
                    @else
                        <a href="{{ route('hr.performances.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to List
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>Performance Review Information
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.performances.update', $performance->id) }}" method="POST" id="performanceForm">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <!-- Employee Selection -->
                            <div class="col-md-6 mb-3">
                                <label for="employee_id" class="form-label">Employee <span class="text-danger">*</span></label>
                                <select class="form-select @error('employee_id') is-invalid @enderror" id="employee_id" name="employee_id" required>
                                    <option value="">Select Employee</option>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}" {{ old('employee_id', $performance->employee_id) == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->first_name }} {{ $employee->last_name }} ({{ $employee->employee_id }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('employee_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Reviewer -->
                            <div class="col-md-6 mb-3">
                                <label for="reviewer_id" class="form-label">Reviewer <span class="text-danger">*</span></label>
                                <select class="form-select @error('reviewer_id') is-invalid @enderror" id="reviewer_id" name="reviewer_id" required>
                                    <option value="">Select Reviewer</option>
                                    @foreach($reviewers as $reviewer)
                                        <option value="{{ $reviewer->id }}" {{ old('reviewer_id', $performance->reviewer_id) == $reviewer->id ? 'selected' : '' }}>
                                            {{ $reviewer->first_name }} {{ $reviewer->last_name }} ({{ ucfirst(str_replace('_', ' ', $reviewer->hr_role)) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('reviewer_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Review Type -->
                            <div class="col-md-6 mb-3">
                                <label for="review_type" class="form-label">Review Type <span class="text-danger">*</span></label>
                                <select class="form-select @error('review_type') is-invalid @enderror" id="review_type" name="review_type" required>
                                    <option value="">Select Review Type</option>
                                    <option value="quarterly" {{ old('review_type', $performance->review_type) == 'quarterly' ? 'selected' : '' }}>Quarterly Review</option>
                                    <option value="annual" {{ old('review_type', $performance->review_type) == 'annual' ? 'selected' : '' }}>Annual Review</option>
                                    <option value="probation" {{ old('review_type', $performance->review_type) == 'probation' ? 'selected' : '' }}>Probation Review</option>
                                    <option value="mid_year" {{ old('review_type', $performance->review_type) == 'mid_year' ? 'selected' : '' }}>Mid-Year Review</option>
                                    <option value="project" {{ old('review_type', $performance->review_type) == 'project' ? 'selected' : '' }}>Project Review</option>
                                </select>
                                @error('review_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Review Period -->
                            <div class="col-md-6 mb-3">
                                <label for="review_period" class="form-label">Review Period <span class="text-danger">*</span></label>
                                <select class="form-select @error('review_period') is-invalid @enderror" id="review_period" name="review_period" required>
                                    <option value="">Select Review Period</option>
                                    @foreach($reviewPeriods as $key => $value)
                                        <option value="{{ $key }}" {{ old('review_period', $performance->review_period) == $key ? 'selected' : '' }}>
                                            {{ $value }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('review_period')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Review Date -->
                            <div class="col-md-6 mb-3">
                                <label for="review_date" class="form-label">Review Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('review_date') is-invalid @enderror" 
                                       id="review_date" name="review_date" 
                                       value="{{ old('review_date', $performance->review_date) }}" required>
                                @error('review_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Next Review Date -->
                            <div class="col-md-6 mb-3">
                                <label for="next_review_date" class="form-label">Next Review Date</label>
                                <input type="date" class="form-control @error('next_review_date') is-invalid @enderror" 
                                       id="next_review_date" name="next_review_date" 
                                       value="{{ old('next_review_date', $performance->next_review_date) }}">
                                @error('next_review_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Performance Competencies -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="mb-3">Performance Competencies <span class="text-danger">*</span></h5>
                                <p class="text-muted">Rate each competency from 1 (Poor) to 5 (Excellent)</p>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Job Knowledge -->
                            <div class="col-md-6 mb-3">
                                <label for="job_knowledge" class="form-label">Job Knowledge <span class="text-danger">*</span></label>
                                <select class="form-select @error('job_knowledge') is-invalid @enderror" id="job_knowledge" name="job_knowledge" required>
                                    <option value="">Select Rating</option>
                                    <option value="1" {{ old('job_knowledge', $performance->job_knowledge) == '1' ? 'selected' : '' }}>1 - Poor</option>
                                    <option value="2" {{ old('job_knowledge', $performance->job_knowledge) == '2' ? 'selected' : '' }}>2 - Below Average</option>
                                    <option value="3" {{ old('job_knowledge', $performance->job_knowledge) == '3' ? 'selected' : '' }}>3 - Average</option>
                                    <option value="4" {{ old('job_knowledge', $performance->job_knowledge) == '4' ? 'selected' : '' }}>4 - Good</option>
                                    <option value="5" {{ old('job_knowledge', $performance->job_knowledge) == '5' ? 'selected' : '' }}>5 - Excellent</option>
                                </select>
                                @error('job_knowledge')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Quality of Work -->
                            <div class="col-md-6 mb-3">
                                <label for="quality_of_work" class="form-label">Quality of Work <span class="text-danger">*</span></label>
                                <select class="form-select @error('quality_of_work') is-invalid @enderror" id="quality_of_work" name="quality_of_work" required>
                                    <option value="">Select Rating</option>
                                    <option value="1" {{ old('quality_of_work', $performance->quality_of_work) == '1' ? 'selected' : '' }}>1 - Poor</option>
                                    <option value="2" {{ old('quality_of_work', $performance->quality_of_work) == '2' ? 'selected' : '' }}>2 - Below Average</option>
                                    <option value="3" {{ old('quality_of_work', $performance->quality_of_work) == '3' ? 'selected' : '' }}>3 - Average</option>
                                    <option value="4" {{ old('quality_of_work', $performance->quality_of_work) == '4' ? 'selected' : '' }}>4 - Good</option>
                                    <option value="5" {{ old('quality_of_work', $performance->quality_of_work) == '5' ? 'selected' : '' }}>5 - Excellent</option>
                                </select>
                                @error('quality_of_work')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Quantity of Work -->
                            <div class="col-md-6 mb-3">
                                <label for="quantity_of_work" class="form-label">Quantity of Work <span class="text-danger">*</span></label>
                                <select class="form-select @error('quantity_of_work') is-invalid @enderror" id="quantity_of_work" name="quantity_of_work" required>
                                    <option value="">Select Rating</option>
                                    <option value="1" {{ old('quantity_of_work', $performance->quantity_of_work) == '1' ? 'selected' : '' }}>1 - Poor</option>
                                    <option value="2" {{ old('quantity_of_work', $performance->quantity_of_work) == '2' ? 'selected' : '' }}>2 - Below Average</option>
                                    <option value="3" {{ old('quantity_of_work', $performance->quantity_of_work) == '3' ? 'selected' : '' }}>3 - Average</option>
                                    <option value="4" {{ old('quantity_of_work', $performance->quantity_of_work) == '4' ? 'selected' : '' }}>4 - Good</option>
                                    <option value="5" {{ old('quantity_of_work', $performance->quantity_of_work) == '5' ? 'selected' : '' }}>5 - Excellent</option>
                                </select>
                                @error('quantity_of_work')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Communication Skills -->
                            <div class="col-md-6 mb-3">
                                <label for="communication_skills" class="form-label">Communication Skills <span class="text-danger">*</span></label>
                                <select class="form-select @error('communication_skills') is-invalid @enderror" id="communication_skills" name="communication_skills" required>
                                    <option value="">Select Rating</option>
                                    <option value="1" {{ old('communication_skills', $performance->communication_skills) == '1' ? 'selected' : '' }}>1 - Poor</option>
                                    <option value="2" {{ old('communication_skills', $performance->communication_skills) == '2' ? 'selected' : '' }}>2 - Below Average</option>
                                    <option value="3" {{ old('communication_skills', $performance->communication_skills) == '3' ? 'selected' : '' }}>3 - Average</option>
                                    <option value="4" {{ old('communication_skills', $performance->communication_skills) == '4' ? 'selected' : '' }}>4 - Good</option>
                                    <option value="5" {{ old('communication_skills', $performance->communication_skills) == '5' ? 'selected' : '' }}>5 - Excellent</option>
                                </select>
                                @error('communication_skills')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Teamwork -->
                            <div class="col-md-6 mb-3">
                                <label for="teamwork" class="form-label">Teamwork <span class="text-danger">*</span></label>
                                <select class="form-select @error('teamwork') is-invalid @enderror" id="teamwork" name="teamwork" required>
                                    <option value="">Select Rating</option>
                                    <option value="1" {{ old('teamwork', $performance->teamwork) == '1' ? 'selected' : '' }}>1 - Poor</option>
                                    <option value="2" {{ old('teamwork', $performance->teamwork) == '2' ? 'selected' : '' }}>2 - Below Average</option>
                                    <option value="3" {{ old('teamwork', $performance->teamwork) == '3' ? 'selected' : '' }}>3 - Average</option>
                                    <option value="4" {{ old('teamwork', $performance->teamwork) == '4' ? 'selected' : '' }}>4 - Good</option>
                                    <option value="5" {{ old('teamwork', $performance->teamwork) == '5' ? 'selected' : '' }}>5 - Excellent</option>
                                </select>
                                @error('teamwork')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Initiative -->
                            <div class="col-md-6 mb-3">
                                <label for="initiative" class="form-label">Initiative <span class="text-danger">*</span></label>
                                <select class="form-select @error('initiative') is-invalid @enderror" id="initiative" name="initiative" required>
                                    <option value="">Select Rating</option>
                                    <option value="1" {{ old('initiative', $performance->initiative) == '1' ? 'selected' : '' }}>1 - Poor</option>
                                    <option value="2" {{ old('initiative', $performance->initiative) == '2' ? 'selected' : '' }}>2 - Below Average</option>
                                    <option value="3" {{ old('initiative', $performance->initiative) == '3' ? 'selected' : '' }}>3 - Average</option>
                                    <option value="4" {{ old('initiative', $performance->initiative) == '4' ? 'selected' : '' }}>4 - Good</option>
                                    <option value="5" {{ old('initiative', $performance->initiative) == '5' ? 'selected' : '' }}>5 - Excellent</option>
                                </select>
                                @error('initiative')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Problem Solving -->
                            <div class="col-md-6 mb-3">
                                <label for="problem_solving" class="form-label">Problem Solving <span class="text-danger">*</span></label>
                                <select class="form-select @error('problem_solving') is-invalid @enderror" id="problem_solving" name="problem_solving" required>
                                    <option value="">Select Rating</option>
                                    <option value="1" {{ old('problem_solving', $performance->problem_solving) == '1' ? 'selected' : '' }}>1 - Poor</option>
                                    <option value="2" {{ old('problem_solving', $performance->problem_solving) == '2' ? 'selected' : '' }}>2 - Below Average</option>
                                    <option value="3" {{ old('problem_solving', $performance->problem_solving) == '3' ? 'selected' : '' }}>3 - Average</option>
                                    <option value="4" {{ old('problem_solving', $performance->problem_solving) == '4' ? 'selected' : '' }}>4 - Good</option>
                                    <option value="5" {{ old('problem_solving', $performance->problem_solving) == '5' ? 'selected' : '' }}>5 - Excellent</option>
                                </select>
                                @error('problem_solving')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Attendance & Punctuality -->
                            <div class="col-md-6 mb-3">
                                <label for="attendance_punctuality" class="form-label">Attendance & Punctuality <span class="text-danger">*</span></label>
                                <select class="form-select @error('attendance_punctuality') is-invalid @enderror" id="attendance_punctuality" name="attendance_punctuality" required>
                                    <option value="">Select Rating</option>
                                    <option value="1" {{ old('attendance_punctuality', $performance->attendance_punctuality) == '1' ? 'selected' : '' }}>1 - Poor</option>
                                    <option value="2" {{ old('attendance_punctuality', $performance->attendance_punctuality) == '2' ? 'selected' : '' }}>2 - Below Average</option>
                                    <option value="3" {{ old('attendance_punctuality', $performance->attendance_punctuality) == '3' ? 'selected' : '' }}>3 - Average</option>
                                    <option value="4" {{ old('attendance_punctuality', $performance->attendance_punctuality) == '4' ? 'selected' : '' }}>4 - Good</option>
                                    <option value="5" {{ old('attendance_punctuality', $performance->attendance_punctuality) == '5' ? 'selected' : '' }}>5 - Excellent</option>
                                </select>
                                @error('attendance_punctuality')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Overall Rating -->
                            <div class="col-md-6 mb-3">
                                <label for="overall_rating" class="form-label">Overall Rating <span class="text-danger">*</span></label>
                                <select class="form-select @error('overall_rating') is-invalid @enderror" id="overall_rating" name="overall_rating" required>
                                    <option value="">Select Rating</option>
                                    <option value="1" {{ old('overall_rating', $performance->overall_rating) == '1' ? 'selected' : '' }}>1 - Poor</option>
                                    <option value="2" {{ old('overall_rating', $performance->overall_rating) == '2' ? 'selected' : '' }}>2 - Below Average</option>
                                    <option value="3" {{ old('overall_rating', $performance->overall_rating) == '3' ? 'selected' : '' }}>3 - Average</option>
                                    <option value="4" {{ old('overall_rating', $performance->overall_rating) == '4' ? 'selected' : '' }}>4 - Good</option>
                                    <option value="5" {{ old('overall_rating', $performance->overall_rating) == '5' ? 'selected' : '' }}>5 - Excellent</option>
                                </select>
                                @error('overall_rating')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Performance Level -->
                            <div class="col-md-6 mb-3">
                                <label for="performance_level" class="form-label">Performance Level</label>
                                <select class="form-select @error('performance_level') is-invalid @enderror" id="performance_level" name="performance_level">
                                    <option value="">Select Performance Level</option>
                                    <option value="exceeds_expectations" {{ old('performance_level', $performance->performance_level) == 'exceeds_expectations' ? 'selected' : '' }}>Exceeds Expectations</option>
                                    <option value="meets_expectations" {{ old('performance_level', $performance->performance_level) == 'meets_expectations' ? 'selected' : '' }}>Meets Expectations</option>
                                    <option value="below_expectations" {{ old('performance_level', $performance->performance_level) == 'below_expectations' ? 'selected' : '' }}>Below Expectations</option>
                                </select>
                                @error('performance_level')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Goals Achieved -->
                            <div class="col-md-6 mb-3">
                                <label for="goals_achieved" class="form-label">Goals Achieved</label>
                                <input type="number" class="form-control @error('goals_achieved') is-invalid @enderror" 
                                       id="goals_achieved" name="goals_achieved" 
                                       value="{{ old('goals_achieved', $performance->goals_achieved) }}">
                                @error('goals_achieved')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Goals Missed -->
                            <div class="col-md-6 mb-3">
                                <label for="goals_missed" class="form-label">Goals Missed</label>
                                <input type="number" class="form-control @error('goals_missed') is-invalid @enderror" 
                                       id="goals_missed" name="goals_missed" 
                                       value="{{ old('goals_missed', $performance->goals_missed) }}">
                                @error('goals_missed')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Strengths -->
                        <div class="mb-3">
                            <label for="strengths" class="form-label">Strengths <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('strengths') is-invalid @enderror" 
                                      id="strengths" name="strengths" rows="3" 
                                      placeholder="List the employee's key strengths and accomplishments" required>{{ old('strengths', $performance->strengths) }}</textarea>
                            @error('strengths')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Areas for Improvement -->
                        <div class="mb-3">
                            <label for="areas_for_improvement" class="form-label">Areas for Improvement <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('areas_for_improvement') is-invalid @enderror" 
                                      id="areas_for_improvement" name="areas_for_improvement" rows="3" 
                                      placeholder="Identify areas where the employee can improve" required>{{ old('areas_for_improvement', $performance->areas_for_improvement) }}</textarea>
                            @error('areas_for_improvement')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Goals -->
                        <div class="mb-3">
                            <label for="goals" class="form-label">Goals <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('goals') is-invalid @enderror" 
                                      id="goals" name="goals" rows="3" 
                                      placeholder="Employee's goals and objectives for the next period" required>{{ old('goals', $performance->goals) }}</textarea>
                            @error('goals')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Improvement Areas -->
                        <div class="mb-3">
                            <label for="improvement_areas" class="form-label">Specific Improvement Areas</label>
                            <textarea class="form-control @error('improvement_areas') is-invalid @enderror" 
                                      id="improvement_areas" name="improvement_areas" rows="3" 
                                      placeholder="Specific areas that need improvement with actionable steps">{{ old('improvement_areas', $performance->improvement_areas) }}</textarea>
                            @error('improvement_areas')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Development Plan -->
                        <div class="mb-3">
                            <label for="development_plan" class="form-label">Development Plan</label>
                            <textarea class="form-control @error('development_plan') is-invalid @enderror" 
                                      id="development_plan" name="development_plan" rows="3" 
                                      placeholder="Development plan and training recommendations">{{ old('development_plan', $performance->development_plan) }}</textarea>
                            @error('development_plan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Career Aspirations -->
                        <div class="mb-3">
                            <label for="career_aspirations" class="form-label">Career Aspirations</label>
                            <textarea class="form-control @error('career_aspirations') is-invalid @enderror" 
                                      id="career_aspirations" name="career_aspirations" rows="3" 
                                      placeholder="Employee's career goals and aspirations">{{ old('career_aspirations', $performance->career_aspirations) }}</textarea>
                            @error('career_aspirations')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Training Recommendations -->
                        <div class="mb-3">
                            <label for="training_recommendations" class="form-label">Training Recommendations</label>
                            <textarea class="form-control @error('training_recommendations') is-invalid @enderror" 
                                      id="training_recommendations" name="training_recommendations" rows="3" 
                                      placeholder="Recommended training programs or courses">{{ old('training_recommendations', $performance->training_recommendations) }}</textarea>
                            @error('training_recommendations')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <!-- Promotion Readiness -->
                            <div class="col-md-4 mb-3">
                                <label for="promotion_readiness" class="form-label">Promotion Readiness</label>
                                <select class="form-select @error('promotion_readiness') is-invalid @enderror" id="promotion_readiness" name="promotion_readiness">
                                    <option value="">Select Readiness</option>
                                    <option value="ready" {{ old('promotion_readiness', $performance->promotion_readiness) == 'ready' ? 'selected' : '' }}>Ready for Promotion</option>
                                    <option value="developing" {{ old('promotion_readiness', $performance->promotion_readiness) == 'developing' ? 'selected' : '' }}>Still Developing</option>
                                    <option value="not_ready" {{ old('promotion_readiness', $performance->promotion_readiness) == 'not_ready' ? 'selected' : '' }}>Not Ready</option>
                                </select>
                                @error('promotion_readiness')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Salary Recommendation -->
                            <div class="col-md-4 mb-3">
                                <label for="salary_recommendation" class="form-label">Salary Recommendation</label>
                                <select class="form-select @error('salary_recommendation') is-invalid @enderror" id="salary_recommendation" name="salary_recommendation">
                                    <option value="">Select Recommendation</option>
                                    <option value="increase" {{ old('salary_recommendation', $performance->salary_recommendation) == 'increase' ? 'selected' : '' }}>Salary Increase</option>
                                    <option value="maintain" {{ old('salary_recommendation', $performance->salary_recommendation) == 'maintain' ? 'selected' : '' }}>Maintain Current</option>
                                    <option value="review" {{ old('salary_recommendation', $performance->salary_recommendation) == 'review' ? 'selected' : '' }}>Review Later</option>
                                </select>
                                @error('salary_recommendation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Status -->
                            <div class="col-md-4 mb-3">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                                    <option value="">Select Status</option>
                                    <option value="draft" {{ old('status', $performance->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                                    <option value="pending_employee_review" {{ old('status', $performance->status) == 'pending_employee_review' ? 'selected' : '' }}>Pending Employee Review</option>
                                    <option value="completed" {{ old('status', $performance->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                                    <option value="archived" {{ old('status', $performance->status) == 'archived' ? 'selected' : '' }}>Archived</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Comments -->
                        <div class="mb-3">
                            <label for="comments" class="form-label">Comments</label>
                            <textarea class="form-control @error('comments') is-invalid @enderror" 
                                      id="comments" name="comments" rows="3" 
                                      placeholder="Additional comments from the reviewer">{{ old('comments', $performance->comments) }}</textarea>
                            @error('comments')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Employee Comments -->
                        <div class="mb-3">
                            <label for="employee_comments" class="form-label">Employee Comments</label>
                            <textarea class="form-control @error('employee_comments') is-invalid @enderror" 
                                      id="employee_comments" name="employee_comments" rows="3" 
                                      placeholder="Employee's comments on the review">{{ old('employee_comments', $performance->employee_comments) }}</textarea>
                            @error('employee_comments')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Form Actions -->
                        <div class="d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary" onclick="history.back()">
                                <i class="fas fa-times me-2"></i>
                                Cancel
                            </button>
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>
                                    Update Performance Review
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Form validation
    $('#performanceForm').submit(function(e) {
        const reviewDate = $('#review_date').val();
        const nextReviewDate = $('#next_review_date').val();
        
        let isValid = true;

        // Validate next review date is after review date
        if (nextReviewDate && reviewDate && nextReviewDate <= reviewDate) {
            alert('Next review date must be after the current review date.');
            isValid = false;
        }

        if (!isValid) {
            e.preventDefault();
        }
    });

    // Auto-set next review date based on review type
    $('#review_type').on('change', function() {
        const reviewDate = $('#review_date').val();
        const reviewType = $(this).val();
        
        if (reviewDate && reviewType) {
            const date = new Date(reviewDate);
            
            switch(reviewType) {
                case 'quarterly':
                    date.setMonth(date.getMonth() + 3);
                    break;
                case 'annual':
                    date.setFullYear(date.getFullYear() + 1);
                    break;
                case 'probation':
                    date.setMonth(date.getMonth() + 3);
                    break;
                case 'mid_year':
                    date.setMonth(date.getMonth() + 6);
                    break;
                case 'project':
                    date.setMonth(date.getMonth() + 1);
                    break;
            }
            
            const nextReviewDate = date.toISOString().split('T')[0];
            $('#next_review_date').val(nextReviewDate);
        }
    });
});
</script>
@endpush
@endsection
