@extends('hr::layouts.app')

@section('title', 'Request Excuse')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-plus text-primary me-2"></i>
                        Request Excuse
                    </h1>
                    <p class="text-muted mb-0">Submit a new excuse request</p>
                </div>
                <div>
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                        <a href="{{ route('hr.dashboard.employee') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Dashboard
                        </a>
                    @else
                        <a href="{{ route('hr.excuses.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Excuses
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Limit Alert -->
    @if(isset($monthlyLimit) && !$monthlyLimit['can_submit'])
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Monthly Limit Reached</strong>
                    <p class="mb-0">{{ $monthlyLimit['message'] }}</p>
                </div>
            </div>
        </div>
    @endif

    <!-- Monthly Limit Info -->
    @if(isset($monthlyLimit) && $monthlyLimit['can_submit'])
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Monthly Limit Status</strong>
                    <p class="mb-0">{{ $monthlyLimit['message'] }}</p>
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-edit me-2"></i>
                        Excuse Details
                    </h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.excuses.store') }}" method="POST" id="excuseForm" novalidate>
                        @csrf
                        
                        <div class="row">
                            <!-- Excuse Type -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="type" class="form-label">Excuse Type <span class="text-danger">*</span></label>
                                    <select class="form-control @error('type') is-invalid @enderror" 
                                            id="type" name="type" required>
                                        <option value="">Select Excuse Type</option>
                                        @foreach($excuseTypes as $value => $label)
                                            <option value="{{ $value }}" {{ old('type') == $value ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Priority -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-control @error('priority') is-invalid @enderror" 
                                            id="priority" name="priority">
                                        @foreach($priorities as $value => $label)
                                            <option value="{{ $value }}" {{ old('priority') == $value ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('priority')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Excuse Date -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                                                <label for="date" class="form-label">Excuse Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('date') is-invalid @enderror" 
                                   id="date" name="date" 
                                   value="{{ old('date', date('Y-m-d')) }}" 
                                   max="{{ date('Y-m-d') }}" 
                                   onchange="validateDate(this.value)"
                                   required>
                            @error('date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                                </div>
                            </div>

                            <!-- Duration -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="duration_hours" class="form-label">Duration (Hours)</label>
                                                                <input type="number" class="form-control @error('duration_hours') is-invalid @enderror" 
                                   id="duration_hours" name="duration_hours" 
                                   value="{{ old('duration_hours') }}" 
                                   min="0.5" max="24" step="0.5" placeholder="e.g., 2.5" required>
                                    @error('duration_hours')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Start Time -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="start_time" class="form-label">Start Time</label>
                                    <input type="time" class="form-control @error('start_time') is-invalid @enderror" 
                                           id="start_time" name="start_time" 
                                           value="{{ old('start_time') }}">
                                    @error('start_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- End Time -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="end_time" class="form-label">End Time</label>
                                    <input type="time" class="form-control @error('end_time') is-invalid @enderror" 
                                           id="end_time" name="end_time" 
                                           value="{{ old('end_time') }}">
                                    @error('end_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Reason -->
                        <div class="mb-3">
                            <label for="reason" class="form-label">Reason <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('reason') is-invalid @enderror" 
                                      id="reason" name="reason" rows="4" 
                                      placeholder="Please provide a detailed reason for your excuse..." required>{{ old('reason') }}</textarea>
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Supporting Documents -->
                        <div class="mb-3">
                            <label for="supporting_documents" class="form-label">Supporting Documents</label>
                            <textarea class="form-control @error('supporting_documents') is-invalid @enderror" 
                                      id="supporting_documents" name="supporting_documents" rows="3" 
                                      placeholder="List any supporting documents or evidence...">{{ old('supporting_documents') }}</textarea>
                            @error('supporting_documents')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Additional Notes -->
                        <div class="mb-3">
                            <label for="additional_notes" class="form-label">Additional Notes</label>
                            <textarea class="form-control @error('additional_notes') is-invalid @enderror" 
                                      id="additional_notes" name="additional_notes" rows="3" 
                                      placeholder="Any additional information or context...">{{ old('additional_notes') }}</textarea>
                            @error('additional_notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Submit Button -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary" id="submitBtn"
                                    {{ isset($monthlyLimit) && !$monthlyLimit['can_submit'] ? 'disabled' : '' }}>
                                <i class="fas fa-paper-plane me-2"></i>
                                Submit Excuse Request
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Monthly Limit Card -->
            @if(isset($monthlyLimit))
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-calendar me-2"></i>
                            Monthly Limit Status
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <h4 class="text-primary">{{ $monthlyLimit['monthly_count'] ?? 0 }}</h4>
                                <small class="text-muted">Used This Month</small>
                            </div>
                            <div class="col-6">
                                <h4 class="text-success">{{ $monthlyLimit['remaining'] ?? 0 }}</h4>
                                <small class="text-muted">Remaining</small>
                            </div>
                        </div>
                        <hr>
                        <div class="text-center">
                            <h6 class="text-muted">{{ $monthlyLimit['max_excuses'] ?? 0 }} excuses allowed per month</h6>
                            <p class="text-muted small">{{ $monthlyLimit['message'] ?? 'Monthly limit information not available' }}</p>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Guidelines Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle me-2"></i>
                        Guidelines
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Submit excuses within 24 hours
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Provide detailed reasons
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Include supporting documents if available
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Maximum 3 excuses per month
                        </li>
                        <li>
                            <i class="fas fa-check text-success me-2"></i>
                            Excuses are reviewed by your manager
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
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const durationInput = document.getElementById('duration_hours');
    const submitBtn = document.getElementById('submitBtn');
    const form = document.getElementById('excuseForm');
    const monthlyLimitBlocks = {{ isset($monthlyLimit) && !$monthlyLimit['can_submit'] ? 'true' : 'false' }};

    function calculateDuration() {
        if (startTimeInput.value && endTimeInput.value) {
            const startTime = new Date(`2000-01-01T${startTimeInput.value}`);
            const endTime = new Date(`2000-01-01T${endTimeInput.value}`);

            if (endTime > startTime) {
                const diffMs = endTime - startTime;
                const diffHours = diffMs / (1000 * 60 * 60);
                durationInput.value = diffHours.toFixed(1);
            }
        }
        updateSubmitButtonState();
    }

    startTimeInput.addEventListener('change', calculateDuration);
    endTimeInput.addEventListener('change', calculateDuration);

    /**
     * Enable/disable submit from current field values. No alerts (avoids spam while user is still typing).
     */
    function updateSubmitButtonState() {
        if (monthlyLimitBlocks || !submitBtn) {
            return;
        }
        const excuseType = document.getElementById('type').value;
        const excuseDate = document.getElementById('date').value;
        const reason = document.getElementById('reason').value;
        const durationHours = document.getElementById('duration_hours').value;

        const missing = !excuseType || !excuseDate || !reason.trim() || !String(durationHours).trim();
        let dateInvalid = false;
        if (excuseDate) {
            const selectedDate = new Date(excuseDate + 'T12:00:00');
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            selectedDate.setHours(0, 0, 0, 0);
            dateInvalid = selectedDate > today;
        }
        submitBtn.disabled = missing || dateInvalid;
    }

    ['type', 'date', 'reason', 'duration_hours'].forEach(function(id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', updateSubmitButtonState);
            el.addEventListener('input', updateSubmitButtonState);
        }
    });

    let isSubmitting = false;

    function validateForSubmit() {
        const excuseType = document.getElementById('type').value;
        const excuseDate = document.getElementById('date').value;
        const reason = document.getElementById('reason').value;
        const durationHours = document.getElementById('duration_hours').value;

        if (!excuseType || !excuseDate || !reason.trim() || !String(durationHours).trim()) {
            alert('Please fill in all required fields.');
            return false;
        }

        const selectedDate = new Date(excuseDate + 'T12:00:00');
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        selectedDate.setHours(0, 0, 0, 0);

        if (selectedDate > today) {
            alert('Excuse date cannot be in the future.');
            return false;
        }

        return true;
    }

    form.addEventListener('submit', function(e) {
        if (isSubmitting) {
            e.preventDefault();
            return false;
        }
        if (!validateForSubmit()) {
            e.preventDefault();
            return false;
        }
        isSubmitting = true;
        setTimeout(function() { isSubmitting = false; }, 8000);
    });

    updateSubmitButtonState();

    console.log('Excuse create form loaded successfully');
    
    // Date validation function for immediate feedback
    window.validateDate = function(dateValue) {
        const dateInput = document.getElementById('date');
        const selectedDate = new Date(dateValue + 'T12:00:00');
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        selectedDate.setHours(0, 0, 0, 0);
        
        if (selectedDate > today) {
            dateInput.classList.add('is-invalid');
            dateInput.setCustomValidity('Excuse date cannot be in the future');
            
            // Show custom error message
            let errorDiv = dateInput.parentNode.querySelector('.invalid-feedback');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'invalid-feedback';
                dateInput.parentNode.appendChild(errorDiv);
            }
            errorDiv.textContent = 'Excuse date cannot be in the future';
        } else {
            dateInput.classList.remove('is-invalid');
            dateInput.setCustomValidity('');
            
            // Remove custom error message
            const errorDiv = dateInput.parentNode.querySelector('.invalid-feedback');
            if (errorDiv && errorDiv.textContent === 'Excuse date cannot be in the future') {
                errorDiv.remove();
            }
        }
        updateSubmitButtonState();
    };
});
</script>
@endpush
