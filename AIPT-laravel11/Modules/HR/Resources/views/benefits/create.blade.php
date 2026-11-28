@extends("hr::layouts.app")

@section('title', 'Create Employee Benefit')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.benefits.index') }}">Benefits</a></li>
                        <li class="breadcrumb-item active">Create Benefit</li>
                    </ol>
                </div>
                <h4 class="page-title">Create New Employee Benefit</h4>
            </div>
        </div>
    </div>

    <!-- Create Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Benefit Information</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.benefits.store') }}" method="POST" id="benefitForm">
                        @csrf
                        
                        <div class="row">
                            <!-- Basic Information -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Benefit Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" 
                                           id="name" name="name" value="{{ old('name') }}" required 
                                           placeholder="e.g., Health Insurance, 401(k) Plan, Paid Time Off">
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control @error('description') is-invalid @enderror" 
                                              id="description" name="description" rows="3" 
                                              placeholder="Describe the benefit, coverage details, and any special requirements">{{ old('description') }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="benefit_type" class="form-label">Benefit Type <span class="text-danger">*</span></label>
                                    <select class="form-select @error('benefit_type') is-invalid @enderror" 
                                            id="benefit_type" name="benefit_type" required>
                                        <option value="">Select Benefit Type</option>
                                        <option value="health_insurance" {{ old('benefit_type') == 'health_insurance' ? 'selected' : '' }}>Health Insurance</option>
                                        <option value="dental_insurance" {{ old('benefit_type') == 'dental_insurance' ? 'selected' : '' }}>Dental Insurance</option>
                                        <option value="vision_insurance" {{ old('benefit_type') == 'vision_insurance' ? 'selected' : '' }}>Vision Insurance</option>
                                        <option value="life_insurance" {{ old('benefit_type') == 'life_insurance' ? 'selected' : '' }}>Life Insurance</option>
                                        <option value="retirement" {{ old('benefit_type') == 'retirement' ? 'selected' : '' }}>Retirement Plan</option>
                                        <option value="paid_time_off" {{ old('benefit_type') == 'paid_time_off' ? 'selected' : '' }}>Paid Time Off</option>
                                        <option value="education" {{ old('benefit_type') == 'education' ? 'selected' : '' }}>Education Assistance</option>
                                        <option value="transportation" {{ old('benefit_type') == 'transportation' ? 'selected' : '' }}>Transportation</option>
                                        <option value="meal" {{ old('benefit_type') == 'meal' ? 'selected' : '' }}>Meal Allowance</option>
                                        <option value="other" {{ old('benefit_type') == 'other' ? 'selected' : '' }}>Other</option>
                                    </select>
                                    @error('benefit_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="department_id" class="form-label">Department</label>
                                    <select class="form-select @error('department_id') is-invalid @enderror" 
                                            id="department_id" name="department_id">
                                        <option value="">Company-wide Benefit</option>
                                        @foreach($departments as $department)
                                            <option value="{{ $department->id }}" {{ old('department_id') == $department->id ? 'selected' : '' }}>
                                                {{ $department->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('department_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Cost and Coverage -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="cost" class="form-label">Cost <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control @error('cost') is-invalid @enderror" 
                                               id="cost" name="cost" value="{{ old('cost', '0') }}" 
                                               min="0" step="0.01" placeholder="0.00" required>
                                    </div>
                                    @error('cost')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="cost_frequency" class="form-label">Cost Frequency</label>
                                    <select class="form-select @error('cost_frequency') is-invalid @enderror" 
                                            id="cost_frequency" name="cost_frequency">
                                        <option value="">Select Frequency</option>
                                        <option value="monthly" {{ old('cost_frequency') == 'monthly' ? 'selected' : '' }}>Monthly</option>
                                        <option value="quarterly" {{ old('cost_frequency') == 'quarterly' ? 'selected' : '' }}>Quarterly</option>
                                        <option value="annually" {{ old('cost_frequency') == 'annually' ? 'selected' : '' }}>Annually</option>
                                        <option value="one_time" {{ old('cost_frequency') == 'one_time' ? 'selected' : '' }}>One Time</option>
                                        <option value="per_use" {{ old('cost_frequency') == 'per_use' ? 'selected' : '' }}>Per Use</option>
                                    </select>
                                    @error('cost_frequency')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="coverage_details" class="form-label">Coverage Details</label>
                                    <textarea class="form-control @error('coverage_details') is-invalid @enderror" 
                                              id="coverage_details" name="coverage_details" rows="3" 
                                              placeholder="Describe what is covered, limitations, deductibles, etc.">{{ old('coverage_details') }}</textarea>
                                    @error('coverage_details')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="eligibility_requirements" class="form-label">Eligibility Requirements</label>
                                    <textarea class="form-control @error('eligibility_requirements') is-invalid @enderror" 
                                              id="eligibility_requirements" name="eligibility_requirements" rows="2" 
                                              placeholder="e.g., Full-time employees, 90 days of service, etc.">{{ old('eligibility_requirements') }}</textarea>
                                    @error('eligibility_requirements')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Additional Settings -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="enrollment_period" class="form-label">Enrollment Period</label>
                                    <select class="form-select @error('enrollment_period') is-invalid @enderror" 
                                            id="enrollment_period" name="enrollment_period">
                                        <option value="">Select Enrollment Period</option>
                                        <option value="immediate" {{ old('enrollment_period') == 'immediate' ? 'selected' : '' }}>Immediate</option>
                                        <option value="30_days" {{ old('enrollment_period') == '30_days' ? 'selected' : '' }}>30 Days</option>
                                        <option value="60_days" {{ old('enrollment_period') == '60_days' ? 'selected' : '' }}>60 Days</option>
                                        <option value="90_days" {{ old('enrollment_period') == '90_days' ? 'selected' : '' }}>90 Days</option>
                                        <option value="annual" {{ old('enrollment_period') == 'annual' ? 'selected' : '' }}>Annual Open Enrollment</option>
                                        <option value="custom" {{ old('enrollment_period') == 'custom' ? 'selected' : '' }}>Custom Period</option>
                                    </select>
                                    @error('enrollment_period')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="max_coverage" class="form-label">Maximum Coverage</label>
                                    <input type="text" class="form-control @error('max_coverage') is-invalid @enderror" 
                                           id="max_coverage" name="max_coverage" value="{{ old('max_coverage') }}" 
                                           placeholder="e.g., $1,000,000, Unlimited, 20 days">
                                    @error('max_coverage')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-select @error('priority') is-invalid @enderror" 
                                            id="priority" name="priority">
                                        <option value="normal" {{ old('priority') == 'normal' ? 'selected' : '' }}>Normal</option>
                                        <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>High</option>
                                        <option value="urgent" {{ old('priority') == 'urgent' ? 'selected' : '' }}>Urgent</option>
                                        <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Low</option>
                                    </select>
                                    @error('priority')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select @error('status') is-invalid @enderror" 
                                            id="status" name="status">
                                        <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                        <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Additional Information -->
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="benefits" class="form-label">Benefits & Features</label>
                                    <textarea class="form-control @error('benefits') is-invalid @enderror" 
                                              id="benefits" name="benefits" rows="3" 
                                              placeholder="List the key benefits, features, and advantages of this benefit">{{ old('benefits') }}</textarea>
                                    @error('benefits')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="notes" class="form-label">Additional Notes</label>
                                    <textarea class="form-control @error('notes') is-invalid @enderror" 
                                              id="notes" name="notes" rows="3" 
                                              placeholder="Any additional notes, requirements, or special instructions">{{ old('notes') }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="row">
                            <div class="col-12">
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('hr.benefits.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-1"></i> Back to Benefits
                                    </a>
                                    <div>
                                        <button type="submit" class="btn btn-primary me-2">
                                            <i class="fas fa-save me-1"></i> Create Benefit
                                        </button>
                                        <button type="reset" class="btn btn-outline-secondary">
                                            <i class="fas fa-undo me-1"></i> Reset Form
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.page-title-box {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    padding: 1.5rem;
    border-radius: 0.5rem;
    margin-bottom: 1.5rem;
}

.page-title-box h4 {
    margin: 0;
    font-weight: 600;
}

.breadcrumb-item a {
    color: rgba(255, 255, 255, 0.8);
}

.breadcrumb-item.active {
    color: rgba(255, 255, 255, 0.6);
}

.form-label {
    font-weight: 600;
    color: #495057;
}

.form-control:focus,
.form-select:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}

.btn-primary {
    background-color: #28a745;
    border-color: #28a745;
}

.btn-primary:hover {
    background-color: #218838;
    border-color: #1e7e34;
}

.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.input-group-text {
    background-color: #e9ecef;
    border-color: #ced4da;
    color: #495057;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.getElementById('benefitForm');
    form.addEventListener('submit', function(e) {
        const benefitType = document.getElementById('benefit_type').value;
        const cost = document.getElementById('cost').value;
        
        if (!benefitType) {
            e.preventDefault();
            alert('Please select a benefit type.');
            return false;
        }
        
        if (cost < 0) {
            e.preventDefault();
            alert('Cost cannot be negative.');
            return false;
        }
    });

    // Auto-update cost frequency based on benefit type
    const benefitTypeSelect = document.getElementById('benefit_type');
    const costFrequencySelect = document.getElementById('cost_frequency');
    
    benefitTypeSelect.addEventListener('change', function() {
        const selectedType = this.value;
        
        // Set appropriate default frequency based on benefit type
        switch(selectedType) {
            case 'health_insurance':
            case 'dental_insurance':
            case 'vision_insurance':
            case 'life_insurance':
                costFrequencySelect.value = 'monthly';
                break;
            case 'retirement':
                costFrequencySelect.value = 'monthly';
                break;
            case 'paid_time_off':
                costFrequencySelect.value = 'annually';
                break;
            case 'education':
                costFrequencySelect.value = 'per_use';
                break;
            case 'transportation':
                costFrequencySelect.value = 'monthly';
                break;
            case 'meal':
                costFrequencySelect.value = 'monthly';
                break;
            default:
                costFrequencySelect.value = '';
        }
    });
});
</script>
@endsection
