@extends("hr::layouts.app")

@section('title', 'Create New Recruitment')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.recruitments.index') }}">Recruitment</a></li>
                        <li class="breadcrumb-item active">Create New</li>
                    </ol>
                </div>
                <h4 class="page-title">Create New Recruitment Process</h4>
            </div>
        </div>
    </div>

    <!-- Form Card -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-plus-circle me-2"></i>
                        Recruitment Details
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.recruitments.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <!-- Basic Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-info-circle me-2"></i>Basic Information
                                </h6>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="position_id" class="form-label">Position <span class="text-danger">*</span></label>
                                    <select class="form-select @error('position_id') is-invalid @enderror" id="position_id" name="position_id" required>
                                        <option value="">Select Position</option>
                                        @foreach($positions as $position)
                                            <option value="{{ $position->id }}" {{ old('position_id') == $position->id ? 'selected' : '' }}>
                                                {{ $position->title }} - {{ $position->department->name ?? 'N/A' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('position_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="hiring_manager_id" class="form-label">Hiring Manager <span class="text-danger">*</span></label>
                                    <select class="form-select @error('hiring_manager_id') is-invalid @enderror" id="hiring_manager_id" name="hiring_manager_id" required>
                                        <option value="">Select Hiring Manager</option>
                                        @foreach($hiringManagers as $manager)
                                            <option value="{{ $manager->id }}" {{ old('hiring_manager_id') == $manager->id ? 'selected' : '' }}>
                                                {{ $manager->first_name }} {{ $manager->last_name }} - {{ $manager->position->title ?? 'N/A' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('hiring_manager_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="title" class="form-label">Recruitment Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                           id="title" name="title" value="{{ old('title') }}" 
                                           placeholder="e.g., Senior Software Engineer - Frontend" required>
                                    @error('title')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="priority" class="form-label">Priority <span class="text-danger">*</span></label>
                                    <select class="form-select @error('priority') is-invalid @enderror" id="priority" name="priority" required>
                                        <option value="">Select Priority</option>
                                        @foreach($priorities as $priority)
                                            <option value="{{ $priority }}" {{ old('priority') == $priority ? 'selected' : '' }}>
                                                {{ ucfirst($priority) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('priority')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                                        <option value="">Select Status</option>
                                        @foreach($statuses as $status)
                                            <option value="{{ $status }}" {{ old('status') == $status ? 'selected' : '' }}>
                                                {{ ucfirst(str_replace('_', ' ', $status)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="max_candidates" class="form-label">Max Candidates <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control @error('max_candidates') is-invalid @enderror" 
                                           id="max_candidates" name="max_candidates" value="{{ old('max_candidates', 50) }}" 
                                           min="1" max="1000" required>
                                    @error('max_candidates')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Job Details -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-briefcase me-2"></i>Job Details
                                </h6>
                            </div>
                            
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="description" class="form-label">Job Description <span class="text-danger">*</span></label>
                                    <textarea class="form-control @error('description') is-invalid @enderror" 
                                              id="description" name="description" rows="4" 
                                              placeholder="Provide a comprehensive overview of the role and what the company is looking for..." required>{{ old('description') }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="requirements" class="form-label">Requirements <span class="text-danger">*</span></label>
                                    <textarea class="form-control @error('requirements') is-invalid @enderror" 
                                              id="requirements" name="requirements" rows="4" 
                                              placeholder="List the key skills, experience, and qualifications required for this position..." required>{{ old('requirements') }}</textarea>
                                    @error('requirements')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="responsibilities" class="form-label">Responsibilities <span class="text-danger">*</span></label>
                                    <textarea class="form-control @error('responsibilities') is-invalid @enderror" 
                                              id="responsibilities" name="responsibilities" rows="4" 
                                              placeholder="Outline the key responsibilities and duties for this role..." required>{{ old('responsibilities') }}</textarea>
                                    @error('responsibilities')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Salary and Benefits -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-dollar-sign me-2"></i>Salary & Benefits
                                </h6>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="salary_range_min" class="form-label">Minimum Salary</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control @error('salary_range_min') is-invalid @enderror" 
                                               id="salary_range_min" name="salary_range_min" value="{{ old('salary_range_min') }}" 
                                               placeholder="0" min="0" step="0.01">
                                        <span class="input-group-text" id="currency_symbol">$</span>
                                    </div>
                                    @error('salary_range_min')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="salary_range_max" class="form-label">Maximum Salary</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control @error('salary_range_max') is-invalid @enderror" 
                                               id="salary_range_max" name="salary_range_max" value="{{ old('salary_range_max') }}" 
                                               placeholder="0" min="0" step="0.01">
                                        <span class="input-group-text" id="currency_symbol_max">$</span>
                                    </div>
                                    @error('salary_range_max')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="currency" class="form-label">Currency</label>
                                    <select class="form-select @error('currency') is-invalid @enderror" id="currency" name="currency">
                                        <option value="">Select Currency</option>
                                        <option value="USD" {{ old('currency') == 'USD' ? 'selected' : '' }}>USD ($)</option>
                                        <option value="EUR" {{ old('currency') == 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                                        <option value="GBP" {{ old('currency') == 'GBP' ? 'selected' : '' }}>GBP (£)</option>
                                        <option value="JPY" {{ old('currency') == 'JPY' ? 'selected' : '' }}>JPY (¥)</option>
                                        <option value="CAD" {{ old('currency') == 'CAD' ? 'selected' : '' }}>CAD (C$)</option>
                                        <option value="AUD" {{ old('currency') == 'AUD' ? 'selected' : '' }}>AUD (A$)</option>
                                    </select>
                                    @error('currency')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="benefits" class="form-label">Benefits & Perks</label>
                                    <textarea class="form-control @error('benefits') is-invalid @enderror" 
                                              id="benefits" name="benefits" rows="3" 
                                              placeholder="List the benefits, perks, and additional compensation offered...">{{ old('benefits') }}</textarea>
                                    @error('benefits')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Timeline -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-calendar-alt me-2"></i>Timeline
                                </h6>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="application_deadline" class="form-label">Application Deadline <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control @error('application_deadline') is-invalid @enderror" 
                                           id="application_deadline" name="application_deadline" 
                                           value="{{ old('application_deadline') }}" 
                                           min="{{ date('Y-m-d', strtotime('+1 day')) }}" required>
                                    @error('application_deadline')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="target_start_date" class="form-label">Target Start Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control @error('target_start_date') is-invalid @enderror" 
                                           id="target_start_date" name="target_start_date" 
                                           value="{{ old('target_start_date') }}" 
                                           min="{{ date('Y-m-d', strtotime('+1 day')) }}" required>
                                    @error('target_start_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Additional Options -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-cogs me-2"></i>Additional Options
                                </h6>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="internal_only" name="internal_only" value="1" {{ old('internal_only') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="internal_only">
                                            Internal Candidates Only
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="remote_work_allowed" name="remote_work_allowed" value="1" {{ old('remote_work_allowed') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="remote_work_allowed">
                                            Remote Work Allowed
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="relocation_assistance" name="relocation_assistance" value="1" {{ old('relocation_assistance') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="relocation_assistance">
                                            Relocation Assistance
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Additional Notes</label>
                                    <textarea class="form-control @error('notes') is-invalid @enderror" 
                                              id="notes" name="notes" rows="3" 
                                              placeholder="Any additional information, special requirements, or notes...">{{ old('notes') }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="row">
                            <div class="col-12">
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('hr.recruitments.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-1"></i> Cancel
                                    </a>
                                    <div class="d-flex gap-2">
                                        <button type="submit" name="status" value="draft" class="btn btn-outline-primary">
                                            <i class="fas fa-save me-1"></i> Save as Draft
                                        </button>
                                        <button type="submit" name="status" value="open" class="btn btn-primary">
                                            <i class="fas fa-paper-plane me-1"></i> Publish & Open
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

@push('scripts')
<script>
$(document).ready(function() {
    // Set minimum dates for date inputs
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    const tomorrowStr = tomorrow.toISOString().split('T')[0];
    
    document.getElementById('application_deadline').min = tomorrowStr;
    document.getElementById('target_start_date').min = tomorrowStr;
    
    // Currency symbol update
    $('#currency').change(function() {
        const currency = $(this).val();
        const symbols = {
            'USD': '$',
            'EUR': '€',
            'GBP': '£',
            'JPY': '¥',
            'CAD': 'C$',
            'AUD': 'A$'
        };
        
        if (symbols[currency]) {
            $('#currency_symbol').text(symbols[currency]);
            $('#currency_symbol_max').text(symbols[currency]);
        }
    });
    
    // Form validation
    $('#max_candidates').on('input', function() {
        const value = parseInt($(this).val());
        if (value < 1) {
            $(this).val(1);
        } else if (value > 1000) {
            $(this).val(1000);
        }
    });
    
    // Salary range validation
    $('#salary_range_max').on('input', function() {
        const minSalary = parseFloat($('#salary_range_min').val()) || 0;
        const maxSalary = parseFloat($(this).val()) || 0;
        
        if (maxSalary > 0 && minSalary > 0 && maxSalary < minSalary) {
            $(this).addClass('is-invalid');
            $(this).next('.invalid-feedback').remove();
            $(this).after('<div class="invalid-feedback">Maximum salary must be greater than minimum salary.</div>');
        } else {
            $(this).removeClass('is-invalid');
            $(this).next('.invalid-feedback').remove();
        }
    });
    
    // Auto-save form data to localStorage
    $('form input, form select, form textarea').on('change', function() {
        const formData = {};
        $('form').serializeArray().forEach(function(item) {
            formData[item.name] = item.value;
        });
        localStorage.setItem('recruitment_form_draft', JSON.stringify(formData));
    });
    
    // Load draft data if available
    const savedData = localStorage.getItem('recruitment_form_draft');
    if (savedData) {
        try {
            const data = JSON.parse(savedData);
            Object.keys(data).forEach(function(key) {
                const element = $(`[name="${key}"]`);
                if (element.length > 0) {
                    if (element.attr('type') === 'checkbox') {
                        element.prop('checked', data[key] === '1');
                    } else {
                        element.val(data[key]);
                    }
                }
            });
        } catch (e) {
            console.log('Error loading draft data:', e);
        }
    }
    
    // Clear draft on successful form submission
    $('form').on('submit', function() {
        localStorage.removeItem('recruitment_form_draft');
    });
});
</script>
@endpush

@push('styles')
<style>
.form-label {
    font-weight: 500;
    color: #495057;
}

.form-control:focus,
.form-select:focus {
    border-color: #80bdff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.card {
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.text-primary {
    color: #007bff !important;
}

.btn {
    padding: 0.5rem 1rem;
    font-weight: 500;
}

.btn-primary {
    background-color: #007bff;
    border-color: #007bff;
}

.btn-primary:hover {
    background-color: #0056b3;
    border-color: #0056b3;
}

.form-check-input:checked {
    background-color: #007bff;
    border-color: #007bff;
}

.invalid-feedback {
    display: block;
}

.input-group-text {
    background-color: #e9ecef;
    border-color: #ced4da;
    color: #495057;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .d-flex.justify-content-between {
        flex-direction: column;
        gap: 1rem;
    }
    
    .d-flex.gap-2 {
        justify-content: center;
    }
}
</style>
@endpush
@endsection
