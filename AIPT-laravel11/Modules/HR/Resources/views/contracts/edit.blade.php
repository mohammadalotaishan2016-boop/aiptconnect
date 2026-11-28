@extends('hr::layouts.app')

@section('title', 'Edit Contract - ' . $contract->contract_number)

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">
                        <i class="fas fa-edit text-primary me-2"></i>
                        Edit Contract #{{ $contract->contract_number }}
                    </h1>
                    <p class="text-muted mb-0">{{ $contract->title }}</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hr.contracts.show', $contract) }}" class="btn btn-info">
                        <i class="fas fa-eye me-2"></i>
                        View
                    </a>
                    <a href="{{ route('hr.contracts.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back
                    </a>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('hr.contracts.update', $contract) }}" method="POST" enctype="multipart/form-data" id="contractEditForm">
        @csrf
        @method('PUT')
        
        <div class="row">
            <div class="col-md-9">
                <!-- Basic Information -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            Basic Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label for="title" class="form-label">Contract Title *</label>
                                <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                       id="title" name="title" value="{{ old('title', $contract->title) }}" required>
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="type" class="form-label">Contract Type *</label>
                                <select class="form-control @error('type') is-invalid @enderror" id="type" name="type" required>
                                    <option value="">Select type</option>
                                    @foreach($contractTypes as $type)
                                        <option value="{{ $type }}" {{ old('type', $contract->type) == $type ? 'selected' : '' }}>
                                            {{ ucfirst($type) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="priority" class="form-label">Priority *</label>
                                <select class="form-control @error('priority') is-invalid @enderror" id="priority" name="priority" required>
                                    <option value="">Select priority</option>
                                    @foreach($priorities as $priority)
                                        <option value="{{ $priority }}" {{ old('priority', $contract->priority) == $priority ? 'selected' : '' }}>
                                            {{ ucfirst($priority) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('priority')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="contract_file" class="form-label">Update Contract File</label>
                                <input type="file" class="form-control @error('contract_file') is-invalid @enderror" 
                                       id="contract_file" name="contract_file" accept=".pdf,.doc,.docx">
                                @error('contract_file')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @if($contract->contract_file_path)
                                    <small class="text-success">
                                        <i class="fas fa-check me-1"></i>Current: {{ $contract->contract_file_name }}
                                    </small>
                                @endif
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" 
                                      id="description" name="description" rows="3">{{ old('description', $contract->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Employee & Organization -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user-tie me-2"></i>
                            Employee & Organization
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="employee_id" class="form-label">Employee</label>
                                <select class="form-control @error('employee_id') is-invalid @enderror" 
                                        id="employee_id" name="employee_id">
                                    <option value="">Select employee</option>
                                    @foreach($employees as $emp)
                                        <option value="{{ $emp->id }}" {{ old('employee_id', $contract->employee_id) == $emp->id ? 'selected' : '' }}>
                                            {{ $emp->first_name }} {{ $emp->last_name }} ({{ $emp->employee_id }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('employee_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="department_id" class="form-label">Department</label>
                                <select class="form-control @error('department_id') is-invalid @enderror" 
                                        id="department_id" name="department_id">
                                    <option value="">Select department</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}" {{ old('department_id', $contract->department_id) == $dept->id ? 'selected' : '' }}>
                                            {{ $dept->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('department_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="position_id" class="form-label">Position</label>
                                <select class="form-control @error('position_id') is-invalid @enderror" 
                                        id="position_id" name="position_id">
                                    <option value="">Select position</option>
                                    @foreach($positions as $pos)
                                        <option value="{{ $pos->id }}" {{ old('position_id', $contract->position_id) == $pos->id ? 'selected' : '' }}>
                                            {{ $pos->title }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('position_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="manager_id" class="form-label">Reporting Manager</label>
                                <select class="form-control @error('manager_id') is-invalid @enderror" 
                                        id="manager_id" name="manager_id">
                                    <option value="">Select manager</option>
                                    @foreach(\App\Models\User::whereHas('hrEmployee', function($q) {
                                        $q->where('hr_role', 'manager');
                                    })->get() as $mgr)
                                        <option value="{{ $mgr->id }}" {{ old('manager_id', $contract->manager_id) == $mgr->id ? 'selected' : '' }}>
                                            {{ $mgr->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('manager_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contract Period -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-calendar-alt me-2"></i>
                            Contract Period
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="start_date" class="form-label">Start Date *</label>
                                <input type="date" class="form-control @error('start_date') is-invalid @enderror" 
                                       id="start_date" name="start_date" value="{{ old('start_date', $contract->start_date ? $contract->start_date->format('Y-m-d') : '') }}" required>
                                @error('start_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control @error('end_date') is-invalid @enderror" 
                                       id="end_date" name="end_date" value="{{ old('end_date', $contract->end_date ? $contract->end_date->format('Y-m-d') : '') }}">
                                @error('end_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Leave empty for indefinite</small>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="probation_end_date" class="form-label">Probation End</label>
                                <input type="date" class="form-control @error('probation_end_date') is-invalid @enderror" 
                                       id="probation_end_date" name="probation_end_date" value="{{ old('probation_end_date', $contract->probation_end_date ? $contract->probation_end_date->format('Y-m-d') : '') }}">
                                @error('probation_end_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="notice_period_days" class="form-label">Notice Period (Days)</label>
                                <input type="number" class="form-control" id="notice_period_days" 
                                       name="notice_period_days" value="{{ old('notice_period_days', $contract->notice_period_days) }}" min="0">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <div class="form-check mt-4 pt-2">
                                    <input type="checkbox" class="form-check-input" id="is_renewable" 
                                           name="is_renewable" value="1" {{ old('is_renewable', $contract->is_renewable) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_renewable">
                                        <strong>Renewable Contract</strong>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-4 mb-3" id="renewal_options">
                                <label for="renewal_term_months" class="form-label">Renewal Term (Months)</label>
                                <input type="number" class="form-control" id="renewal_term_months" 
                                       name="renewal_term_months" value="{{ old('renewal_term_months', $contract->renewal_term_months) }}" min="1">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Compensation -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-money-bill-wave me-2"></i>
                            Compensation Package
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="base_salary" class="form-label">Base Salary</label>
                                <input type="number" class="form-control @error('base_salary') is-invalid @enderror" 
                                       id="base_salary" name="base_salary" value="{{ old('base_salary', $contract->base_salary) }}" 
                                       step="0.01" min="0" placeholder="0.00">
                                @error('base_salary')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="salary_currency" class="form-label">Currency</label>
                                <select class="form-control" id="salary_currency" name="salary_currency">
                                    <option value="SAR" {{ old('salary_currency', $contract->salary_currency) == 'SAR' ? 'selected' : '' }}>SAR</option>
                                    <option value="USD" {{ old('salary_currency', $contract->salary_currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                    <option value="EUR" {{ old('salary_currency', $contract->salary_currency) == 'EUR' ? 'selected' : '' }}>EUR</option>
                                    <option value="GBP" {{ old('salary_currency', $contract->salary_currency) == 'GBP' ? 'selected' : '' }}>GBP</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="salary_frequency" class="form-label">Frequency</label>
                                <select class="form-control" id="salary_frequency" name="salary_frequency">
                                    <option value="monthly" {{ old('salary_frequency', $contract->salary_frequency) == 'monthly' ? 'selected' : '' }}>Monthly</option>
                                    <option value="weekly" {{ old('salary_frequency', $contract->salary_frequency) == 'weekly' ? 'selected' : '' }}>Weekly</option>
                                    <option value="annually" {{ old('salary_frequency', $contract->salary_frequency) == 'annually' ? 'selected' : '' }}>Annually</option>
                                    <option value="hourly" {{ old('salary_frequency', $contract->salary_frequency) == 'hourly' ? 'selected' : '' }}>Hourly</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="bonus_amount" class="form-label">Bonus Amount</label>
                                <input type="number" class="form-control" id="bonus_amount" name="bonus_amount" 
                                       value="{{ old('bonus_amount', $contract->bonus_amount) }}" step="0.01" min="0">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="allowance_amount" class="form-label">Allowance Amount</label>
                                <input type="number" class="form-control" id="allowance_amount" name="allowance_amount" 
                                       value="{{ old('allowance_amount', $contract->allowance_amount) }}" step="0.01" min="0">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Work Details -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-briefcase me-2"></i>
                            Work Details
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="working_hours_per_week" class="form-label">Working Hours/Week</label>
                                <input type="number" class="form-control" id="working_hours_per_week" 
                                       name="working_hours_per_week" value="{{ old('working_hours_per_week', $contract->working_hours_per_week) }}" min="1" max="168">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="work_location" class="form-label">Work Location</label>
                                <input type="text" class="form-control" id="work_location" name="work_location" 
                                       value="{{ old('work_location', $contract->work_location) }}">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="remote_work_allowed" 
                                           name="remote_work_allowed" value="1" {{ old('remote_work_allowed', $contract->remote_work_allowed) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="remote_work_allowed">
                                        Remote Work Allowed
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3" id="remote_days_field">
                                <label for="remote_work_days_per_week" class="form-label">Remote Days/Week</label>
                                <input type="number" class="form-control" id="remote_work_days_per_week" 
                                       name="remote_work_days_per_week" value="{{ old('remote_work_days_per_week', $contract->remote_work_days_per_week) }}" min="0" max="7">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="job_responsibilities" class="form-label">Job Responsibilities</label>
                            <textarea class="form-control" id="job_responsibilities" name="job_responsibilities" rows="4">{{ old('job_responsibilities', $contract->job_responsibilities) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Benefits -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-gift me-2"></i>
                            Benefits & Insurance
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="mb-3">Insurance:</h6>
                                <div class="form-check mb-2">
                                    <input type="checkbox" class="form-check-input" id="health_insurance" 
                                           name="health_insurance" value="1" {{ old('health_insurance', $contract->health_insurance) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="health_insurance">Health Insurance</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input type="checkbox" class="form-check-input" id="dental_insurance" 
                                           name="dental_insurance" value="1" {{ old('dental_insurance', $contract->dental_insurance) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="dental_insurance">Dental Insurance</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input type="checkbox" class="form-check-input" id="vision_insurance" 
                                           name="vision_insurance" value="1" {{ old('vision_insurance', $contract->vision_insurance) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="vision_insurance">Vision Insurance</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input type="checkbox" class="form-check-input" id="life_insurance" 
                                           name="life_insurance" value="1" {{ old('life_insurance', $contract->life_insurance) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="life_insurance">Life Insurance</label>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="mb-3">Other Benefits:</h6>
                                <div class="form-check mb-2">
                                    <input type="checkbox" class="form-check-input" id="retirement_plan" 
                                           name="retirement_plan" value="1" {{ old('retirement_plan', $contract->retirement_plan) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="retirement_plan">Retirement Plan</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input type="checkbox" class="form-check-input" id="paid_time_off" 
                                           name="paid_time_off" value="1" {{ old('paid_time_off', $contract->paid_time_off) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="paid_time_off">Paid Time Off</label>
                                </div>
                                <div class="mb-3" id="pto_days_field">
                                    <label for="pto_days_per_year" class="form-label">PTO Days/Year</label>
                                    <input type="number" class="form-control" id="pto_days_per_year" 
                                           name="pto_days_per_year" value="{{ old('pto_days_per_year', $contract->pto_days_per_year) }}" min="0">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Legal Terms -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-gavel me-2"></i>
                            Legal Terms
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="confidentiality_terms" class="form-label">Confidentiality Terms</label>
                            <textarea class="form-control" id="confidentiality_terms" name="confidentiality_terms" rows="3">{{ old('confidentiality_terms', $contract->confidentiality_terms) }}</textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="non_compete_terms" class="form-label">Non-Compete Terms</label>
                            <textarea class="form-control" id="non_compete_terms" name="non_compete_terms" rows="3">{{ old('non_compete_terms', $contract->non_compete_terms) }}</textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="governing_law" class="form-label">Governing Law</label>
                                <input type="text" class="form-control" id="governing_law" name="governing_law" 
                                       value="{{ old('governing_law', $contract->governing_law) }}">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="jurisdiction" class="form-label">Jurisdiction</label>
                                <input type="text" class="form-control" id="jurisdiction" name="jurisdiction" 
                                       value="{{ old('jurisdiction', $contract->jurisdiction) }}">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-sticky-note me-2"></i>
                            Notes
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="notes" class="form-label">General Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes', $contract->notes) }}</textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="internal_notes" class="form-label">Internal Notes</label>
                            <textarea class="form-control" id="internal_notes" name="internal_notes" rows="2">{{ old('internal_notes', $contract->internal_notes) }}</textarea>
                            <small class="text-muted">Only visible to HR team</small>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('hr.contracts.show', $contract) }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-save me-2"></i>
                                Update Contract
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-md-3">
                <div class="card mb-4 sticky-top" style="top: 20px;">
                    <div class="card-header bg-secondary text-white">
                        <h6 class="card-title mb-0">
                            <i class="fas fa-info me-2"></i>
                            Contract Info
                        </h6>
                    </div>
                    <div class="card-body">
                        <p><strong>Contract #:</strong><br>{{ $contract->contract_number }}</p>
                        <p><strong>Status:</strong><br>
                            <span class="badge bg-{{ $contract->status == 'active' ? 'success' : 'secondary' }}">
                                {{ ucfirst($contract->status) }}
                            </span>
                        </p>
                        <p><strong>Created:</strong><br>{{ $contract->created_at->format('M d, Y') }}</p>
                        
                        @if($contract->approved_at)
                            <p><strong>Approved:</strong><br>{{ $contract->approved_at->format('M d, Y') }}</p>
                        @endif
                        
                        <hr>
                        
                        <div class="alert alert-warning small">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Only draft contracts can be edited
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Show/hide renewal options
    function toggleRenewalOptions() {
        if ($('#is_renewable').is(':checked')) {
            $('#renewal_options').show();
        } else {
            $('#renewal_options').hide();
        }
    }
    
    $('#is_renewable').change(toggleRenewalOptions);
    toggleRenewalOptions();
    
    // Show/hide remote days
    function toggleRemoteDays() {
        if ($('#remote_work_allowed').is(':checked')) {
            $('#remote_days_field').show();
        } else {
            $('#remote_days_field').hide();
        }
    }
    
    $('#remote_work_allowed').change(toggleRemoteDays);
    toggleRemoteDays();
    
    // Show/hide PTO days
    function togglePTODays() {
        if ($('#paid_time_off').is(':checked')) {
            $('#pto_days_field').show();
        } else {
            $('#pto_days_field').hide();
        }
    }
    
    $('#paid_time_off').change(togglePTODays);
    togglePTODays();
});
</script>
@endpush
@endsection

