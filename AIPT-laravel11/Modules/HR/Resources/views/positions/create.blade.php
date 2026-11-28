@extends('hr::layouts.app')

@section('title', 'Create New Position')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-plus text-primary me-2"></i>
                        Create New Position
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Create a new job position with detailed requirements and responsibilities
                            @endif
                        @else
                            Create a new job position with detailed requirements and responsibilities
                        @endif
                    </p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee)
                        @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                            <a href="{{ route('hr.dashboard.hr-team') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @endif
                    @endif
                    <a href="{{ route('hr.positions.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Positions
                    </a>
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
                        <i class="fas fa-briefcase me-2"></i>
                        Position Information
                    </h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('hr.positions.store') }}" id="positionForm">
                        @csrf
                        
                        <div class="row">
                            <!-- Position Title -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="title" class="form-label">Position Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                           id="title" name="title" 
                                           value="{{ old('title') }}" 
                                           placeholder="e.g., Senior Software Developer" required>
                                    @error('title')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Position Code -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="code" class="form-label">Position Code <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('code') is-invalid @enderror" 
                                           id="code" name="code" 
                                           value="{{ old('code') }}" 
                                           placeholder="e.g., DEV-SR-001" required>
                                    @error('code')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Department -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="department_id" class="form-label">Department <span class="text-danger">*</span></label>
                                    <select class="form-control @error('department_id') is-invalid @enderror" 
                                            id="department_id" name="department_id" required>
                                        <option value="">Select Department</option>
                                        @foreach($departments as $department)
                                            <option value="{{ $department->id }}" 
                                                {{ old('department_id') == $department->id ? 'selected' : '' }}>
                                                {{ $department->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('department_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Level -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="level" class="form-label">Level <span class="text-danger">*</span></label>
                                    <select class="form-control @error('level') is-invalid @enderror" 
                                            id="level" name="level" required>
                                        <option value="">Select Level</option>
                                        @foreach($levels as $level)
                                            <option value="{{ $level }}" 
                                                {{ old('level') == $level ? 'selected' : '' }}>
                                                {{ ucfirst($level) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('level')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Employment Type -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="type" class="form-label">Employment Type <span class="text-danger">*</span></label>
                                    <select class="form-control @error('type') is-invalid @enderror" 
                                            id="type" name="type" required>
                                        <option value="">Select Type</option>
                                        @foreach($types as $type)
                                            <option value="{{ $type }}" 
                                                {{ old('type') == $type ? 'selected' : '' }}>
                                                {{ ucfirst(str_replace('_', ' ', $type)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Headcount -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="headcount" class="form-label">Headcount <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control @error('headcount') is-invalid @enderror" 
                                           id="headcount" name="headcount" 
                                           value="{{ old('headcount', 1) }}" 
                                           min="1" required>
                                    @error('headcount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Min Salary -->
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="min_salary" class="form-label">Minimum Salary</label>
                                    <input type="number" class="form-control @error('min_salary') is-invalid @enderror" 
                                           id="min_salary" name="min_salary" 
                                           value="{{ old('min_salary') }}" 
                                           min="0" step="1000">
                                    @error('min_salary')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Max Salary -->
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="max_salary" class="form-label">Maximum Salary</label>
                                    <input type="number" class="form-control @error('max_salary') is-invalid @enderror" 
                                           id="max_salary" name="max_salary" 
                                           value="{{ old('max_salary') }}" 
                                           min="0" step="1000">
                                    @error('max_salary')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Currency -->
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="currency" class="form-label">Currency <span class="text-danger">*</span></label>
                                    <select class="form-control @error('currency') is-invalid @enderror" 
                                            id="currency" name="currency" required>
                                        <option value="">Select Currency</option>
                                        <option value="USD" {{ old('currency') == 'USD' ? 'selected' : '' }}>USD</option>
                                        <option value="EUR" {{ old('currency') == 'EUR' ? 'selected' : '' }}>EUR</option>
                                        <option value="GBP" {{ old('currency') == 'GBP' ? 'selected' : '' }}>GBP</option>
                                        <option value="JPY" {{ old('currency') == 'JPY' ? 'selected' : '' }}>JPY</option>
                                        <option value="CAD" {{ old('currency') == 'CAD' ? 'selected' : '' }}>CAD</option>
                                        <option value="AUD" {{ old('currency') == 'AUD' ? 'selected' : '' }}>AUD</option>
                                    </select>
                                    @error('currency')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Open Date -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="open_date" class="form-label">Open Date</label>
                                    <input type="date" class="form-control @error('open_date') is-invalid @enderror" 
                                           id="open_date" name="open_date" 
                                           value="{{ old('open_date') }}">
                                    @error('open_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Close Date -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="close_date" class="form-label">Close Date</label>
                                    <input type="date" class="form-control @error('close_date') is-invalid @enderror" 
                                           id="close_date" name="close_date" 
                                           value="{{ old('close_date') }}">
                                    @error('close_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="description" class="form-label">Position Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" 
                                      id="description" name="description" rows="4" 
                                      placeholder="Provide a comprehensive description of the position...">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Requirements -->
                        <div class="mb-3">
                            <label for="requirements" class="form-label">Requirements</label>
                            <textarea class="form-control @error('requirements') is-invalid @enderror" 
                                      id="requirements" name="requirements" rows="4" 
                                      placeholder="List the key requirements and qualifications...">{{ old('requirements') }}</textarea>
                            @error('requirements')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Responsibilities -->
                        <div class="mb-3">
                            <label for="responsibilities" class="form-label">Responsibilities</label>
                            <textarea class="form-control @error('responsibilities') is-invalid @enderror" 
                                      id="responsibilities" name="responsibilities" rows="4" 
                                      placeholder="Outline the key responsibilities and duties...">{{ old('responsibilities') }}</textarea>
                            @error('responsibilities')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Skills Required -->
                        <div class="mb-3">
                            <label for="skills_required" class="form-label">Skills Required</label>
                            <textarea class="form-control @error('skills_required') is-invalid @enderror" 
                                      id="skills_required" name="skills_required" rows="3" 
                                      placeholder="List required skills (comma-separated)...">{{ old('skills_required') }}</textarea>
                            <div class="form-text">Enter skills separated by commas (e.g., JavaScript, React, Node.js)</div>
                            @error('skills_required')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Benefits -->
                        <div class="mb-3">
                            <label for="benefits" class="form-label">Benefits</label>
                            <textarea class="form-control @error('benefits') is-invalid @enderror" 
                                      id="benefits" name="benefits" rows="3" 
                                      placeholder="List the benefits and perks...">{{ old('benefits') }}</textarea>
                            <div class="form-text">Enter benefits separated by commas (e.g., Health Insurance, 401k, Remote Work)</div>
                            @error('benefits')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Form Actions -->
                        <div class="row">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('hr.positions.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>
                                        Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>
                                        Create Position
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
    $('#positionForm').on('submit', function(e) {
        const title = $('#title').val().trim();
        const code = $('#code').val().trim();
        const departmentId = $('#department_id').val();
        const level = $('#level').val();
        const type = $('#type').val();
        const headcount = $('#headcount').val();
        const currency = $('#currency').val();
        
        if (!title || !code || !departmentId || !level || !type || !headcount || !currency) {
            e.preventDefault();
            alert('Please fill in all required fields.');
            return false;
        }
        
        if (headcount < 1) {
            e.preventDefault();
            alert('Headcount must be at least 1.');
            return false;
        }
        
        // Validate salary range
        const minSalary = parseFloat($('#min_salary').val()) || 0;
        const maxSalary = parseFloat($('#max_salary').val()) || 0;
        
        if (minSalary > 0 && maxSalary > 0 && minSalary > maxSalary) {
            e.preventDefault();
            alert('Minimum salary cannot be greater than maximum salary.');
            return false;
        }
        
        // Validate close date is after open date
        const openDate = $('#open_date').val();
        const closeDate = $('#close_date').val();
        
        if (openDate && closeDate && openDate > closeDate) {
            e.preventDefault();
            alert('Close date must be after open date.');
            return false;
        }
    });
    
    // Auto-generate position code from title
    $('#title').on('input', function() {
        const title = $(this).val();
        if (title && !$('#code').val()) {
            const words = title.split(' ').filter(word => word.length > 0);
            if (words.length >= 2) {
                const code = words[0].substring(0, 3).toUpperCase() + '-' + 
                           words[1].substring(0, 2).toUpperCase() + '-' + 
                           Math.floor(Math.random() * 1000).toString().padStart(3, '0');
                $('#code').val(code);
            }
        }
    });
    
    // Set default currency to USD
    if (!$('#currency').val()) {
        $('#currency').val('USD');
    }
    
    // Set default open date to today
    if (!$('#open_date').val()) {
        $('#open_date').val(new Date().toISOString().split('T')[0]);
    }
});
</script>
@endpush
