@extends("hr::layouts.app")

@section('title', 'Edit Position - ' . $position->title)

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="fas fa-edit me-2"></i>
        Edit Position
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="{{ route('hr.positions.show', $position->id) }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>
                Back to Position
            </a>
        </div>
    </div>
</div>

<form action="{{ route('hr.positions.update', $position->id) }}" method="POST">
    @csrf
    @method('PUT')
    
    <div class="row">
        <!-- Basic Information -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Basic Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="title" class="form-label">Position Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                       id="title" name="title" value="{{ old('title', $position->title) }}" required>
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="code" class="form-label">Position Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('code') is-invalid @enderror" 
                                       id="code" name="code" value="{{ old('code', $position->code) }}" required>
                                @error('code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="department_id" class="form-label">Department <span class="text-danger">*</span></label>
                                <select class="form-select @error('department_id') is-invalid @enderror" 
                                        id="department_id" name="department_id" required>
                                    <option value="">Select Department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" 
                                                {{ old('department_id', $position->department_id) == $department->id ? 'selected' : '' }}>
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('department_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select @error('status') is-invalid @enderror" 
                                        id="status" name="status">
                                    <option value="active" {{ old('status', $position->status) == 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ old('status', $position->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    <option value="filled" {{ old('status', $position->status) == 'filled' ? 'selected' : '' }}>Filled</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" name="description" rows="4">{{ old('description', $position->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            
            <!-- Position Details -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-briefcase me-2"></i>
                        Position Details
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="level" class="form-label">Level <span class="text-danger">*</span></label>
                                <select class="form-select @error('level') is-invalid @enderror" 
                                        id="level" name="level" required>
                                    <option value="">Select Level</option>
                                    @foreach($levels as $level)
                                        <option value="{{ $level }}" 
                                                {{ old('level', $position->level) == $level ? 'selected' : '' }}>
                                            {{ ucfirst(str_replace('_', ' ', $level)) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('level')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="type" class="form-label">Type <span class="text-danger">*</span></label>
                                <select class="form-select @error('type') is-invalid @enderror" 
                                        id="type" name="type" required>
                                    <option value="">Select Type</option>
                                    @foreach($types as $type)
                                        <option value="{{ $type }}" 
                                                {{ old('type', $position->type) == $type ? 'selected' : '' }}>
                                            {{ ucfirst(str_replace('_', ' ', $type)) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="headcount" class="form-label">Headcount <span class="text-danger">*</span></label>
                                <input type="number" class="form-control @error('headcount') is-invalid @enderror" 
                                       id="headcount" name="headcount" value="{{ old('headcount', $position->headcount) }}" 
                                       min="{{ $position->employees->count() }}" required>
                                <div class="form-text">Minimum: {{ $position->employees->count() }} (current employees)</div>
                                @error('headcount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="currency" class="form-label">Currency <span class="text-danger">*</span></label>
                                <select class="form-select @error('currency') is-invalid @enderror" 
                                        id="currency" name="currency" required>
                                    <option value="USD" {{ old('currency', $position->currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                    <option value="EUR" {{ old('currency', $position->currency) == 'EUR' ? 'selected' : '' }}>EUR</option>
                                    <option value="GBP" {{ old('currency', $position->currency) == 'GBP' ? 'selected' : '' }}>GBP</option>
                                    <option value="JPY" {{ old('currency', $position->currency) == 'JPY' ? 'selected' : '' }}>JPY</option>
                                    <option value="CAD" {{ old('currency', $position->currency) == 'CAD' ? 'selected' : '' }}>CAD</option>
                                    <option value="AUD" {{ old('currency', $position->currency) == 'AUD' ? 'selected' : '' }}>AUD</option>
                                </select>
                                @error('currency')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="requirements" class="form-label">Requirements</label>
                        <textarea class="form-control @error('requirements') is-invalid @enderror" 
                                  id="requirements" name="requirements" rows="4">{{ old('requirements', $position->requirements) }}</textarea>
                        @error('requirements')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="mb-3">
                        <label for="responsibilities" class="form-label">Responsibilities</label>
                        <textarea class="form-control @error('responsibilities') is-invalid @enderror" 
                                  id="responsibilities" name="responsibilities" rows="4">{{ old('responsibilities', $position->responsibilities) }}</textarea>
                        @error('responsibilities')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Salary Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-dollar-sign me-2"></i>
                        Salary Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="min_salary" class="form-label">Minimum Salary</label>
                        <input type="number" class="form-control @error('min_salary') is-invalid @enderror" 
                               id="min_salary" name="min_salary" value="{{ old('min_salary', $position->min_salary) }}" min="0">
                        @error('min_salary')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="mb-3">
                        <label for="max_salary" class="form-label">Maximum Salary</label>
                        <input type="number" class="form-control @error('max_salary') is-invalid @enderror" 
                               id="max_salary" name="max_salary" value="{{ old('max_salary', $position->max_salary) }}" min="0">
                        @error('max_salary')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            
            <!-- Recruitment Period -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-calendar me-2"></i>
                        Recruitment Period
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="open_date" class="form-label">Open Date</label>
                        <input type="date" class="form-control @error('open_date') is-invalid @enderror" 
                               id="open_date" name="open_date" value="{{ old('open_date', $position->open_date?->format('Y-m-d')) }}">
                        @error('open_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="mb-3">
                        <label for="close_date" class="form-label">Close Date</label>
                        <input type="date" class="form-control @error('close_date') is-invalid @enderror" 
                               id="close_date" name="close_date" value="{{ old('close_date', $position->close_date?->format('Y-m-d')) }}">
                        @error('close_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            
            <!-- Skills Required -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-tools me-2"></i>
                        Required Skills
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="skills_input" class="form-label">Add Skills</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="skills_input" placeholder="Enter a skill">
                            <button type="button" class="btn btn-outline-primary" id="add_skill">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div class="form-text">Press Enter or click + to add skills</div>
                    </div>
                    
                    <div id="skills_container">
                        @if(old('skills_required'))
                            @foreach(old('skills_required') as $skill)
                                <span class="badge bg-primary me-2 mb-2 skill-badge">
                                    {{ $skill }}
                                    <input type="hidden" name="skills_required[]" value="{{ $skill }}">
                                    <button type="button" class="btn-close btn-close-white ms-1" onclick="removeSkill(this)"></button>
                                </span>
                            @endforeach
                        @elseif($position->skills_required)
                            @foreach($position->skills_required as $skill)
                                <span class="badge bg-primary me-2 mb-2 skill-badge">
                                    {{ $skill }}
                                    <input type="hidden" name="skills_required[]" value="{{ $skill }}">
                                    <button type="button" class="btn-close btn-close-white ms-1" onclick="removeSkill(this)"></button>
                                </span>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
            
            <!-- Benefits -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-gift me-2"></i>
                        Benefits
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="benefits_input" class="form-label">Add Benefits</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="benefits_input" placeholder="Enter a benefit">
                            <button type="button" class="btn btn-outline-success" id="add_benefit">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div class="form-text">Press Enter or click + to add benefits</div>
                    </div>
                    
                    <div id="benefits_container">
                        @if(old('benefits'))
                            @foreach(old('benefits') as $benefit)
                                <span class="badge bg-success me-2 mb-2 benefit-badge">
                                    {{ $benefit }}
                                    <input type="hidden" name="benefits[]" value="{{ $benefit }}">
                                    <button type="button" class="btn-close btn-close-white ms-1" onclick="removeBenefit(this)"></button>
                                </span>
                            @endforeach
                        @elseif($position->benefits)
                            @foreach($position->benefits as $benefit)
                                <span class="badge bg-success me-2 mb-2 benefit-badge">
                                    {{ $benefit }}
                                    <input type="hidden" name="benefits[]" value="{{ $benefit }}">
                                    <button type="button" class="btn-close btn-close-white ms-1" onclick="removeBenefit(this)"></button>
                                </span>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Form Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('hr.positions.show', $position->id) }}" class="btn btn-secondary">
                            <i class="fas fa-times me-1"></i>
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>
                            Update Position
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Skills management
    const skillsInput = document.getElementById('skills_input');
    const skillsContainer = document.getElementById('skills_container');
    const addSkillBtn = document.getElementById('add_skill');
    
    function addSkill(skill) {
        if (skill.trim() === '') return;
        
        const skillBadge = document.createElement('span');
        skillBadge.className = 'badge bg-primary me-2 mb-2 skill-badge';
        const skillInput = document.createElement('input');
        skillInput.type = 'hidden';
        skillInput.name = 'skills_required[]';
        skillInput.value = skill.trim();
        const skillRemove = document.createElement('button');
        skillRemove.type = 'button';
        skillRemove.className = 'btn-close btn-close-white ms-1';
        skillRemove.addEventListener('click', () => removeSkill(skillRemove));
        skillBadge.replaceChildren(document.createTextNode(skill.trim() + ' '), skillInput, skillRemove);
        
        skillsContainer.appendChild(skillBadge);
        skillsInput.value = '';
    }
    
    addSkillBtn.addEventListener('click', () => addSkill(skillsInput.value));
    skillsInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            addSkill(skillsInput.value);
        }
    });
    
    // Benefits management
    const benefitsInput = document.getElementById('benefits_input');
    const benefitsContainer = document.getElementById('benefits_container');
    const addBenefitBtn = document.getElementById('add_benefit');
    
    function addBenefit(benefit) {
        if (benefit.trim() === '') return;
        
        const benefitBadge = document.createElement('span');
        benefitBadge.className = 'badge bg-success me-2 mb-2 benefit-badge';
        const benefitInput = document.createElement('input');
        benefitInput.type = 'hidden';
        benefitInput.name = 'benefits[]';
        benefitInput.value = benefit.trim();
        const benefitRemove = document.createElement('button');
        benefitRemove.type = 'button';
        benefitRemove.className = 'btn-close btn-close-white ms-1';
        benefitRemove.addEventListener('click', () => removeBenefit(benefitRemove));
        benefitBadge.replaceChildren(document.createTextNode(benefit.trim() + ' '), benefitInput, benefitRemove);
        
        benefitsContainer.appendChild(benefitBadge);
        benefitsInput.value = '';
    }
    
    addBenefitBtn.addEventListener('click', () => addBenefit(benefitsInput.value));
    benefitsInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            addBenefit(benefitsInput.value);
        }
    });
});

function removeSkill(button) {
    button.parentElement.remove();
}

function removeBenefit(button) {
    button.parentElement.remove();
}
</script>
@endpush
