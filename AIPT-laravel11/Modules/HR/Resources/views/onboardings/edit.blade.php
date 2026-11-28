@extends('hr::layouts.app')

@section('title', 'Edit Onboarding')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-edit text-warning me-2"></i>
                        Edit Onboarding
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Update employee onboarding process details and progress
                            @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                Modify onboarding process for your team member
                            @endif
                        @else
                            Update employee onboarding process details and progress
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
                    
                    <a href="{{ route('hr.onboardings.show', $onboarding) }}" class="btn btn-info">
                        <i class="fas fa-eye me-2"></i>
                        View Details
                    </a>
                    
                    <a href="{{ route('hr.onboardings.index') }}" class="btn btn-secondary">
                        <i class="fas fa-list me-2"></i>
                        View All Onboardings
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Onboarding Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-edit me-2"></i>
                        Onboarding Details
                    </h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.onboardings.update', $onboarding) }}" method="POST" id="onboardingForm">
                        @csrf
                        @method('PUT')
                        
                        <!-- Basic Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Basic Information
                                </h5>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="employee_id" class="form-label">Employee <span class="text-danger">*</span></label>
                                <select class="form-control @error('employee_id') is-invalid @enderror" id="employee_id" name="employee_id" required>
                                    <option value="">Select Employee</option>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}" {{ old('employee_id', $onboarding->employee_id) == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->first_name }} {{ $employee->last_name }} - {{ $employee->position->title ?? 'N/A' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('employee_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label for="onboarding_type" class="form-label">Onboarding Type <span class="text-danger">*</span></label>
                                <select class="form-control @error('onboarding_type') is-invalid @enderror" id="onboarding_type" name="onboarding_type" required>
                                    <option value="">Select Type</option>
                                    @foreach($onboardingTypes as $type)
                                        <option value="{{ $type }}" {{ old('onboarding_type', $onboarding->onboarding_type) == $type ? 'selected' : '' }}>
                                            {{ ucfirst(str_replace('_', ' ', $type)) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('onboarding_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <!-- Dates -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('start_date') is-invalid @enderror" 
                                       id="start_date" name="start_date" 
                                       value="{{ old('start_date', $onboarding->start_date ? $onboarding->start_date->format('Y-m-d') : '') }}" 
                                       min="{{ date('Y-m-d') }}" required>
                                @error('start_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Cannot be in the past
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="expected_completion_date" class="form-label">Expected Completion Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('expected_completion_date') is-invalid @enderror" 
                                       id="expected_completion_date" name="expected_completion_date" 
                                       value="{{ old('expected_completion_date', $onboarding->expected_completion_date ? $onboarding->expected_completion_date->format('Y-m-d') : '') }}" 
                                       min="{{ date('Y-m-d') }}" required>
                                @error('expected_completion_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Cannot be in the past
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="orientation_date" class="form-label">Orientation Date</label>
                                <input type="date" class="form-control @error('orientation_date') is-invalid @enderror" 
                                       id="orientation_date" name="orientation_date" 
                                       value="{{ old('orientation_date', $onboarding->orientation_date ? $onboarding->orientation_date->format('Y-m-d') : '') }}" 
                                       min="{{ date('Y-m-d') }}">
                                @error('orientation_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Optional orientation session date
                                </div>
                            </div>
                        </div>
                        
                        <!-- Status and Progress -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-chart-line me-2"></i>
                                    Status & Progress
                                </h5>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-control @error('status') is-invalid @enderror" id="status" name="status" required>
                                    @foreach($statuses as $status)
                                        <option value="{{ $status }}" {{ old('status', $onboarding->status) == $status ? 'selected' : '' }}>
                                            {{ ucfirst(str_replace('_', ' ', $status)) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4">
                                <label for="progress_percentage" class="form-label">Progress Percentage</label>
                                <input type="number" class="form-control @error('progress_percentage') is-invalid @enderror" 
                                       id="progress_percentage" name="progress_percentage" 
                                       value="{{ old('progress_percentage', $onboarding->progress_percentage ?? 0) }}" 
                                       min="0" max="100" step="5">
                                @error('progress_percentage')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Current completion percentage (0-100)
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="current_phase" class="form-label">Current Phase</label>
                                <input type="number" class="form-control @error('current_phase') is-invalid @enderror" 
                                       id="current_phase" name="current_phase" 
                                       value="{{ old('current_phase', $onboarding->current_phase ?? 1) }}" 
                                       min="1" max="{{ $onboarding->total_phases ?? 5 }}">
                                @error('current_phase')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Current phase number
                                </div>
                            </div>
                        </div>
                        
                        <!-- Assignments -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-users me-2"></i>
                                    Team Assignments
                                </h5>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="assigned_hr_id" class="form-label">HR Coordinator <span class="text-danger">*</span></label>
                                <select class="form-control @error('assigned_hr_id') is-invalid @enderror" 
                                        id="assigned_hr_id" name="assigned_hr_id" required>
                                    <option value="">Select HR Coordinator</option>
                                    @foreach($hrTeam as $hrMember)
                                        <option value="{{ $hrMember->id }}" {{ old('assigned_hr_id', $onboarding->assigned_hr_id) == $hrMember->id ? 'selected' : '' }}>
                                            {{ $hrMember->first_name }} {{ $hrMember->last_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('assigned_hr_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4">
                                <label for="buddy_assigned" class="form-label">Buddy/Mentor</label>
                                <select class="form-control @error('buddy_assigned') is-invalid @enderror" 
                                        id="buddy_assigned" name="buddy_assigned">
                                    <option value="">Select Buddy/Mentor</option>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}" {{ old('buddy_assigned', $onboarding->buddy_assigned) == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->first_name }} {{ $employee->last_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('buddy_assigned')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Employee who will guide the new hire
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="manager_id" class="form-label">Manager</label>
                                <select class="form-control @error('manager_id') is-invalid @enderror" 
                                        id="manager_id" name="manager_id">
                                    <option value="">Select Manager</option>
                                    @foreach($employees as $employee)
                                        @if($employee->hr_role === 'manager')
                                            <option value="{{ $employee->id }}" {{ old('manager_id', $onboarding->manager_id) == $employee->id ? 'selected' : '' }}>
                                                {{ $employee->first_name }} {{ $employee->last_name }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                                @error('manager_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <!-- Onboarding Phases -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-tasks me-2"></i>
                                    Onboarding Structure
                                </h5>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="total_phases" class="form-label">Total Phases</label>
                                <input type="number" class="form-control @error('total_phases') is-invalid @enderror" 
                                       id="total_phases" name="total_phases" 
                                       value="{{ old('total_phases', $onboarding->total_phases ?? 5) }}" 
                                       min="1" max="20">
                                @error('total_phases')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Number of phases in the onboarding process
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="actual_completion_date" class="form-label">Actual Completion Date</label>
                                <input type="date" class="form-control @error('actual_completion_date') is-invalid @enderror" 
                                       id="actual_completion_date" name="actual_completion_date" 
                                       value="{{ old('actual_completion_date', $onboarding->actual_completion_date ? $onboarding->actual_completion_date->format('Y-m-d') : '') }}" 
                                       min="{{ date('Y-m-d') }}">
                                @error('actual_completion_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    When onboarding was actually completed
                                </div>
                            </div>
                        </div>
                        
                        <!-- Task Checklist -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-check-square me-2"></i>
                                    Task Checklist
                                </h5>
                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="text-primary">Pre-Start Tasks</h6>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="welcome_package_sent" 
                                           name="welcome_package_sent" value="1" 
                                           {{ old('welcome_package_sent', $onboarding->welcome_package_sent) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="welcome_package_sent">
                                        Welcome Package Sent
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="equipment_ordered" 
                                           name="equipment_ordered" value="1" 
                                           {{ old('equipment_ordered', $onboarding->equipment_ordered) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="equipment_ordered">
                                        Equipment Ordered
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="access_cards_issued" 
                                           name="access_cards_issued" value="1" 
                                           {{ old('access_cards_issued', $onboarding->access_cards_issued) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="access_cards_issued">
                                        Access Cards Issued
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="email_account_created" 
                                           name="email_account_created" value="1" 
                                           {{ old('email_account_created', $onboarding->email_account_created) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="email_account_created">
                                        Email Account Created
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="text-primary">System Setup</h6>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="system_access_granted" 
                                           name="system_access_granted" value="1" 
                                           {{ old('system_access_granted', $onboarding->system_access_granted) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="system_access_granted">
                                        System Access Granted
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="training_assigned" 
                                           name="training_assigned" value="1" 
                                           {{ old('training_assigned', $onboarding->training_assigned) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="training_assigned">
                                        Training Assigned
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="documents_collected" 
                                           name="documents_collected" value="1" 
                                           {{ old('documents_collected', $onboarding->documents_collected) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="documents_collected">
                                        Documents Collected
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="documents_verified" 
                                           name="documents_verified" value="1" 
                                           {{ old('documents_verified', $onboarding->documents_verified) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="documents_verified">
                                        Documents Verified
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6 class="text-primary">Background Checks</h6>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="background_check_completed" 
                                           name="background_check_completed" value="1" 
                                           {{ old('background_check_completed', $onboarding->background_check_completed) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="background_check_completed">
                                        Background Check Completed
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="drug_test_completed" 
                                           name="drug_test_completed" value="1" 
                                           {{ old('drug_test_completed', $onboarding->drug_test_completed) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="drug_test_completed">
                                        Drug Test Completed
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="medical_exam_completed" 
                                           name="medical_exam_completed" value="1" 
                                           {{ old('medical_exam_completed', $onboarding->medical_exam_completed) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="medical_exam_completed">
                                        Medical Exam Completed
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="text-primary">Benefits & Payroll</h6>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="emergency_contacts_added" 
                                           name="emergency_contacts_added" value="1" 
                                           {{ old('emergency_contacts_added', $onboarding->emergency_contacts_added) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="emergency_contacts_added">
                                        Emergency Contacts Added
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="benefits_enrolled" 
                                           name="benefits_enrolled" value="1" 
                                           {{ old('benefits_enrolled', $onboarding->benefits_enrolled) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="benefits_enrolled">
                                        Benefits Enrollment Started
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="payroll_setup_completed" 
                                           name="payroll_setup_completed" value="1" 
                                           {{ old('payroll_setup_completed', $onboarding->payroll_setup_completed) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="payroll_setup_completed">
                                        Payroll Setup Completed
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Notes and Feedback -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-sticky-note me-2"></i>
                                    Additional Information
                                </h5>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="first_day_activities" class="form-label">First Day Activities</label>
                                <textarea class="form-control @error('first_day_activities') is-invalid @enderror" 
                                          id="first_day_activities" name="first_day_activities" rows="3" 
                                          placeholder="Describe planned first day activities...">{{ old('first_day_activities', $onboarding->first_day_activities) }}</textarea>
                                @error('first_day_activities')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label for="notes" class="form-label">Additional Notes</label>
                                <textarea class="form-control @error('notes') is-invalid @enderror" 
                                          id="notes" name="notes" rows="3" 
                                          placeholder="Any additional notes or special requirements...">{{ old('notes', $onboarding->notes) }}</textarea>
                                @error('notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <!-- Success Metrics -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-chart-bar me-2"></i>
                                    Success Metrics
                                </h5>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="rating" class="form-label">Onboarding Rating</label>
                                <select class="form-control @error('rating') is-invalid @enderror" id="rating" name="rating">
                                    <option value="">Select Rating</option>
                                    <option value="1" {{ old('rating', $onboarding->rating) == 1 ? 'selected' : '' }}>1 - Poor</option>
                                    <option value="2" {{ old('rating', $onboarding->rating) == 2 ? 'selected' : '' }}>2 - Fair</option>
                                    <option value="3" {{ old('rating', $onboarding->rating) == 3 ? 'selected' : '' }}>3 - Good</option>
                                    <option value="4" {{ old('rating', $onboarding->rating) == 4 ? 'selected' : '' }}>4 - Very Good</option>
                                    <option value="5" {{ old('rating', $onboarding->rating) == 5 ? 'selected' : '' }}>5 - Excellent</option>
                                </select>
                                @error('rating')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4">
                                <label for="is_successful" class="form-label">Onboarding Successful</label>
                                <select class="form-control @error('is_successful') is-invalid @enderror" id="is_successful" name="is_successful">
                                    <option value="">Select Status</option>
                                    <option value="1" {{ old('is_successful', $onboarding->is_successful) == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ old('is_successful', $onboarding->is_successful) == 0 ? 'selected' : '' }}>No</option>
                                </select>
                                @error('is_successful')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4">
                                <label for="completion_reason" class="form-label">Completion Reason</label>
                                <input type="text" class="form-control @error('completion_reason') is-invalid @enderror" 
                                       id="completion_reason" name="completion_reason" 
                                       value="{{ old('completion_reason', $onboarding->completion_reason) }}" 
                                       placeholder="Reason for completion or cancellation...">
                                @error('completion_reason')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <!-- Form Actions -->
                        <div class="row">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('hr.onboardings.show', $onboarding) }}" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>
                                        Cancel
                                    </a>
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-save me-2"></i>
                                        Update Onboarding
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Form validation
    $('#onboardingForm').on('submit', function(e) {
        let isValid = true;
        
        // Check required fields
        const requiredFields = ['employee_id', 'onboarding_type', 'start_date', 'expected_completion_date', 'assigned_hr_id', 'status'];
        
        requiredFields.forEach(function(field) {
            const value = $('#' + field).val();
            if (!value) {
                $('#' + field).addClass('is-invalid');
                isValid = false;
            } else {
                $('#' + field).removeClass('is-invalid');
            }
        });
        
        // Check dates
        const startDate = new Date($('#start_date').val());
        const expectedDate = new Date($('#expected_completion_date').val());
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (startDate < today) {
            $('#start_date').addClass('is-invalid');
            alert('Start date cannot be in the past.');
            isValid = false;
        }
        
        if (expectedDate < today) {
            $('#expected_completion_date').addClass('is-invalid');
            alert('Expected completion date cannot be in the past.');
            isValid = false;
        }
        
        if (startDate >= expectedDate) {
            $('#expected_completion_date').addClass('is-invalid');
            alert('Expected completion date must be after start date.');
            isValid = false;
        }
        
        // Check progress percentage
        const progress = parseInt($('#progress_percentage').val()) || 0;
        if (progress < 0 || progress > 100) {
            $('#progress_percentage').addClass('is-invalid');
            alert('Progress percentage must be between 0 and 100.');
            isValid = false;
        }
        
        // Check current phase
        const currentPhase = parseInt($('#current_phase').val()) || 1;
        const totalPhases = parseInt($('#total_phases').val()) || 5;
        if (currentPhase < 1 || currentPhase > totalPhases) {
            $('#current_phase').addClass('is-invalid');
            alert('Current phase must be between 1 and total phases.');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
            return false;
        }
    });
    
    // Auto-update expected completion date minimum based on start date
    $('#start_date').on('change', function() {
        const startDate = $(this).val();
        if (startDate) {
            const nextDay = new Date(startDate);
            nextDay.setDate(nextDay.getDate() + 1);
            const nextDayStr = nextDay.toISOString().split('T')[0];
            $('#expected_completion_date').attr('min', nextDayStr);
        }
    });
    
    // Auto-update orientation date minimum based on start date
    $('#start_date').on('change', function() {
        const startDate = $(this).val();
        if (startDate) {
            $('#orientation_date').attr('min', startDate);
        }
    });
    
    // Auto-update current phase maximum based on total phases
    $('#total_phases').on('change', function() {
        const totalPhases = parseInt($(this).val()) || 5;
        $('#current_phase').attr('max', totalPhases);
    });
    
    // Real-time validation
    $('input, select').on('change', function() {
        if ($(this).hasClass('is-invalid')) {
            $(this).removeClass('is-invalid');
        }
    });
    
    // Initialize form with current values
    $('#total_phases').trigger('change');
});
</script>
@endpush
