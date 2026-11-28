@extends('hr::layouts.app')

@section('title', 'Create New Onboarding')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-user-plus text-primary me-2"></i>
                        Create New Onboarding
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Set up a new employee onboarding process with comprehensive tracking
                            @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                Create onboarding process for your team member
                            @endif
                        @else
                            Set up a new employee onboarding process with comprehensive tracking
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
                    <form action="{{ route('hr.onboardings.store') }}" method="POST" id="onboardingForm">
                        @csrf
                        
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
                                        <option value="{{ $employee->id }}" {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->first_name }} {{ $employee->last_name }} - {{ $employee->position->title ?? 'N/A' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('employee_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-control @error('status') is-invalid @enderror" id="status" name="status" required>
                                    <option value="">Select Status</option>
                                    <option value="planned" {{ old('status') == 'planned' ? 'selected' : '' }}>Planned</option>
                                    <option value="in_progress" {{ old('status') == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                    <option value="completed" {{ old('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                                    <option value="cancelled" {{ old('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        
                        <!-- Dates -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('start_date') is-invalid @enderror" 
                                       id="start_date" name="start_date" value="{{ old('start_date') }}" 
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
                                <label for="target_completion_date" class="form-label">Expected Completion Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('target_completion_date') is-invalid @enderror" 
                                       id="target_completion_date" name="target_completion_date" 
                                       value="{{ old('target_completion_date') }}" 
                                       min="{{ date('Y-m-d') }}" required>
                                @error('target_completion_date')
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
                                       value="{{ old('orientation_date') }}" 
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
                        
                        <!-- Assignments -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-users me-2"></i>
                                    Team Assignments
                                </h5>
                            </div>
                            
                            
                            <div class="col-md-4">
                                <label for="buddy_id" class="form-label">Buddy/Mentor</label>
                                <select class="form-control @error('buddy_id') is-invalid @enderror" 
                                        id="buddy_id" name="buddy_id">
                                    <option value="">Select Buddy/Mentor</option>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}" {{ old('buddy_id') == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->first_name }} {{ $employee->last_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('buddy_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Employee who will guide the new hire
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="onboarding_manager_id" class="form-label">Onboarding Manager <span class="text-danger">*</span></label>
                                <select class="form-control @error('onboarding_manager_id') is-invalid @enderror" 
                                        id="onboarding_manager_id" name="onboarding_manager_id" required>
                                    <option value="">Select Onboarding Manager</option>
                                    @foreach($employees as $employee)
                                        @if(in_array($employee->hr_role, ['hr_team', 'manager']))
                                            <option value="{{ $employee->id }}" {{ old('onboarding_manager_id') == $employee->id ? 'selected' : '' }}>
                                                {{ $employee->first_name }} {{ $employee->last_name }} ({{ ucfirst(str_replace('_', ' ', $employee->hr_role)) }})
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                                @error('onboarding_manager_id')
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
                                       id="total_phases" name="total_phases" value="{{ old('total_phases', 5) }}" 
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
                                <label for="current_phase" class="form-label">Starting Phase</label>
                                <input type="number" class="form-control @error('current_phase') is-invalid @enderror" 
                                       id="current_phase" name="current_phase" value="{{ old('current_phase', 1) }}" 
                                       min="1" max="20">
                                @error('current_phase')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Phase to start with (usually 1)
                                </div>
                            </div>
                        </div>
                        
                        <!-- Initial Tasks -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-check-square me-2"></i>
                                    Initial Setup Tasks
                                </h5>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="welcome_package_sent" 
                                           name="welcome_package_sent" value="1" {{ old('welcome_package_sent') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="welcome_package_sent">
                                        Welcome Package Sent
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="equipment_ordered" 
                                           name="equipment_ordered" value="1" {{ old('equipment_ordered') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="equipment_ordered">
                                        Equipment Ordered
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="access_cards_issued" 
                                           name="access_cards_issued" value="1" {{ old('access_cards_issued') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="access_cards_issued">
                                        Access Cards Issued
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="email_account_created" 
                                           name="email_account_created" value="1" {{ old('email_account_created') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="email_account_created">
                                        Email Account Created
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="system_access_granted" 
                                           name="system_access_granted" value="1" {{ old('system_access_granted') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="system_access_granted">
                                        System Access Granted
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="training_assigned" 
                                           name="training_assigned" value="1" {{ old('training_assigned') ? 'checked' : '' }}>
                                    <label class="form-check-input" for="training_assigned">
                                        Training Assigned
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="documents_collected" 
                                           name="documents_collected" value="1" {{ old('documents_collected') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="documents_collected">
                                        Documents Collected
                                    </label>
                                </div>
                                
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="benefits_enrolled" 
                                           name="benefits_enrolled" value="1" {{ old('benefits_enrolled') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="benefits_enrolled">
                                        Benefits Enrollment Started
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
                                          placeholder="Describe planned first day activities...">{{ old('first_day_activities') }}</textarea>
                                @error('first_day_activities')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label for="notes" class="form-label">Additional Notes</label>
                                <textarea class="form-control @error('notes') is-invalid @enderror" 
                                          id="notes" name="notes" rows="3" 
                                          placeholder="Any additional notes or special requirements...">{{ old('notes') }}</textarea>
                                @error('notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <!-- Form Actions -->
                        <div class="row">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('hr.onboardings.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>
                                        Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>
                                        Create Onboarding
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
        const requiredFields = ['employee_id', 'status', 'start_date', 'target_completion_date', 'onboarding_manager_id'];
        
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
        const expectedDate = new Date($('#target_completion_date').val());
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (startDate < today) {
            $('#start_date').addClass('is-invalid');
            alert('Start date cannot be in the past.');
            isValid = false;
        }
        
        if (expectedDate < today) {
            $('#target_completion_date').addClass('is-invalid');
            alert('Expected completion date cannot be in the past.');
            isValid = false;
        }
        
        if (startDate >= expectedDate) {
            $('#target_completion_date').addClass('is-invalid');
            alert('Expected completion date must be after start date.');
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
            $('#target_completion_date').attr('min', nextDayStr);
        }
    });
    
    // Auto-update orientation date minimum based on start date
    $('#start_date').on('change', function() {
        const startDate = $(this).val();
        if (startDate) {
            $('#orientation_date').attr('min', startDate);
        }
    });
    
    // Real-time validation
    $('input, select').on('change', function() {
        if ($(this).hasClass('is-invalid')) {
            $(this).removeClass('is-invalid');
        }
    });
});
</script>
@endpush
