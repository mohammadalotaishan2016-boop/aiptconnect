@extends("hr::layouts.app")

@section('title', 'Create Training Program')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-plus text-primary me-2"></i>
                        Create Training Program
                    </h1>
                    <p class="text-muted mb-0">
                        Create a new training program for employees
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hr.trainings.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Trainings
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
                    <h5 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>
                        Training Program Information
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.trainings.store') }}" method="POST" enctype="multipart/form-data" id="trainingForm">
                        @csrf
                        
                        <div class="row">
                            <!-- Basic Information -->
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="title" class="form-label">Training Title *</label>
                                        <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                               id="title" name="title" value="{{ old('title') }}" required 
                                               placeholder="Enter training program title">
                                        @error('title')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="code" class="form-label">Training Code</label>
                                        <input type="text" class="form-control @error('code') is-invalid @enderror" 
                                               id="code" name="code" value="{{ old('code') }}" 
                                               placeholder="Auto-generates if left empty">
                                        @error('code')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">Auto-generates unique code or enter manually</small>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="type" class="form-label">Training Type *</label>
                                        <select class="form-control @error('type') is-invalid @enderror" 
                                                id="type" name="type" required>
                                            <option value="">Select training type</option>
                                            <option value="workshop" {{ old('type') == 'workshop' ? 'selected' : '' }}>Workshop</option>
                                            <option value="seminar" {{ old('type') == 'seminar' ? 'selected' : '' }}>Seminar</option>
                                            <option value="online_course" {{ old('type') == 'online_course' ? 'selected' : '' }}>Online Course</option>
                                            <option value="certification" {{ old('type') == 'certification' ? 'selected' : '' }}>Certification</option>
                                            <option value="on_the_job" {{ old('type') == 'on_the_job' ? 'selected' : '' }}>On-the-Job Training</option>
                                            <option value="mentoring" {{ old('type') == 'mentoring' ? 'selected' : '' }}>Mentoring</option>
                                            <option value="conference" {{ old('type') == 'conference' ? 'selected' : '' }}>Conference</option>
                                            <option value="webinar" {{ old('type') == 'webinar' ? 'selected' : '' }}>Webinar</option>
                                        </select>
                                        @error('type')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="department_id" class="form-label">Department</label>
                                        <select class="form-control @error('department_id') is-invalid @enderror" 
                                                id="department_id" name="department_id">
                                            <option value="">Select department</option>
                                            @foreach($departments ?? [] as $department)
                                                <option value="{{ $department->id }}" {{ old('department_id') == $department->id ? 'selected' : '' }}>
                                                    {{ $department->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('department_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">Leave empty if open to all departments</small>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="start_date" class="form-label">Start Date *</label>
                                        <input type="date" class="form-control @error('start_date') is-invalid @enderror" 
                                               id="start_date" name="start_date" value="{{ old('start_date') }}" required
                                               min="{{ date('Y-m-d') }}">
                                        @error('start_date')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="end_date" class="form-label">End Date *</label>
                                        <input type="date" class="form-control @error('end_date') is-invalid @enderror" 
                                               id="end_date" name="end_date" value="{{ old('end_date') }}" required
                                               min="{{ date('Y-m-d') }}">
                                        @error('end_date')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="duration_hours" class="form-label">Duration (Hours) *</label>
                                        <input type="number" class="form-control @error('duration_hours') is-invalid @enderror" 
                                               id="duration_hours" name="duration_hours" value="{{ old('duration_hours') }}" required min="1"
                                               placeholder="Enter duration in hours (e.g., 8 for 1 day, 24 for 3 days)">
                                        @error('duration_hours')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">Total training hours (e.g., 8, 16, 24, 40)</small>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="max_participants" class="form-label">Maximum Participants *</label>
                                        <input type="number" class="form-control @error('max_participants') is-invalid @enderror" 
                                               id="max_participants" name="max_participants" value="{{ old('max_participants') }}" required min="1"
                                               placeholder="Maximum number of participants">
                                        @error('max_participants')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="location" class="form-label">Location</label>
                                        <input type="text" class="form-control @error('location') is-invalid @enderror" 
                                               id="location" name="location" value="{{ old('location') }}"
                                               placeholder="Training location or venue">
                                        @error('location')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="format" class="form-label">Training Format</label>
                                        <select class="form-control @error('format') is-invalid @enderror" 
                                                id="format" name="format">
                                            <option value="">Select format</option>
                                            <option value="in_person" {{ old('format') == 'in_person' ? 'selected' : '' }}>In-Person</option>
                                            <option value="virtual" {{ old('format') == 'virtual' ? 'selected' : '' }}>Virtual/Online</option>
                                            <option value="hybrid" {{ old('format') == 'hybrid' ? 'selected' : '' }}>Hybrid</option>
                                            <option value="self_paced" {{ old('format') == 'self_paced' ? 'selected' : '' }}>Self-Paced</option>
                                        </select>
                                        @error('format')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Description *</label>
                                    <textarea class="form-control @error('description') is-invalid @enderror" 
                                              id="description" name="description" rows="4" required
                                              placeholder="Provide a detailed description of the training program...">{{ old('description') }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="objectives" class="form-label">Learning Objectives *</label>
                                        <textarea class="form-control @error('objectives') is-invalid @enderror" 
                                                  id="objectives" name="objectives" rows="3" required
                                                  placeholder="What will participants learn?">{{ old('objectives') }}</textarea>
                                        @error('objectives')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="prerequisites" class="form-label">Prerequisites</label>
                                        <textarea class="form-control @error('prerequisites') is-invalid @enderror" 
                                                  id="prerequisites" name="prerequisites" rows="3"
                                                  placeholder="Required skills or knowledge...">{{ old('prerequisites') }}</textarea>
                                        @error('prerequisites')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <!-- Additional Settings -->
                            <div class="col-md-4">
                                <!-- Training Image -->
                                <div class="card border-primary mb-3">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-image me-2"></i>
                                            Training Image
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="image" class="form-label">Upload Image</label>
                                            <input type="file" class="form-control @error('image') is-invalid @enderror" 
                                                   id="image" name="image" accept="image/*">
                                            @error('image')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="form-text text-muted">Recommended size: 400x300px</small>
                                        </div>

                                        <div id="imagePreview" class="d-none">
                                            <div class="text-center p-3 border rounded">
                                                <img id="previewImg" src="" alt="Preview" class="img-fluid rounded" style="max-height: 150px;">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Training Settings -->
                                <div class="card border-info">
                                    <div class="card-header bg-info text-white">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-cog me-2"></i>
                                            Training Settings
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="status" class="form-label">Status *</label>
                                            <select class="form-control @error('status') is-invalid @enderror" 
                                                    id="status" name="status" required>
                                                <option value="">Select status</option>
                                                <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                                <option value="published" {{ old('status') == 'published' ? 'selected' : '' }}>Published</option>
                                                <option value="in_progress" {{ old('status') == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                                <option value="completed" {{ old('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                                                <option value="cancelled" {{ old('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                            </select>
                                            @error('status')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="priority" class="form-label">Priority</label>
                                            <select class="form-control @error('priority') is-invalid @enderror" 
                                                    id="priority" name="priority">
                                                <option value="">Select priority</option>
                                                <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Low</option>
                                                <option value="medium" {{ old('priority') == 'medium' ? 'selected' : '' }}>Medium</option>
                                                <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>High</option>
                                                <option value="critical" {{ old('priority') == 'critical' ? 'selected' : '' }}>Critical</option>
                                            </select>
                                            @error('priority')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="cost" class="form-label">Training Cost</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control @error('cost') is-invalid @enderror" 
                                                       id="cost" name="cost" value="{{ old('cost') }}" step="0.01" min="0"
                                                       placeholder="0.00">
                                                <select class="form-control @error('currency') is-invalid @enderror" 
                                                        id="currency" name="currency">
                                                    <option value="SAR">SAR</option>
                                                    <option value="USD">USD</option>
                                                    <option value="EUR">EUR</option>
                                                    <option value="GBP">GBP</option>
                                                </select>
                                            </div>
                                            @error('cost')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            @error('currency')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="certification_available" class="form-label">Certification</label>
                                            <select class="form-control @error('certification_available') is-invalid @enderror" 
                                                    id="certification_available" name="certification_available">
                                                <option value="0" {{ old('certification_available') == '0' ? 'selected' : '' }}>No Certificate</option>
                                                <option value="1" {{ old('certification_available') == '1' ? 'selected' : '' }}>Certificate Available</option>
                                            </select>
                                            @error('certification_available')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="ce_credits" class="form-label">CE Credits</label>
                                            <input type="number" class="form-control @error('ce_credits') is-invalid @enderror" 
                                                   id="ce_credits" name="ce_credits" value="{{ old('ce_credits') }}" 
                                                   step="0.5" min="0" placeholder="0.0">
                                            @error('ce_credits')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="form-text text-muted">Continuing Education credits</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Additional Information -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-plus-circle me-2"></i>
                                            Additional Information
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="instructor_id" class="form-label">Instructor</label>
                                                <select class="form-control @error('instructor_id') is-invalid @enderror" 
                                                        id="instructor_id" name="instructor_id">
                                                    <option value="">Select instructor</option>
                                                    @foreach($instructors ?? [] as $instructor)
                                                        <option value="{{ $instructor->id }}" {{ old('instructor_id') == $instructor->id ? 'selected' : '' }}>
                                                            {{ $instructor->name }} ({{ $instructor->email }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('instructor_id')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                                <small class="form-text text-muted">Leave empty if not assigned yet</small>
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="tags" class="form-label">Tags</label>
                                                <input type="text" class="form-control @error('tags') is-invalid @enderror" 
                                                       id="tags" name="tags" value="{{ old('tags') }}"
                                                       placeholder="Enter tags separated by commas">
                                                @error('tags')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                                <small class="form-text text-muted">Use commas to separate multiple tags</small>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="materials_provided" class="form-label">Materials Provided</label>
                                                <textarea class="form-control @error('materials_provided') is-invalid @enderror" 
                                                          id="materials_provided" name="materials_provided" rows="3"
                                                          placeholder="What materials will be provided to participants?">{{ old('materials_provided') }}</textarea>
                                                @error('materials_provided')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="notes" class="form-label">Internal Notes</label>
                                                <textarea class="form-control @error('notes') is-invalid @enderror" 
                                                          id="notes" name="notes" rows="3"
                                                          placeholder="Any internal notes or special instructions...">{{ old('notes') }}</textarea>
                                                @error('notes')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                                <small class="form-text text-muted">Not visible to employees</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-between">
                                    <button type="button" class="btn btn-secondary" onclick="history.back()">
                                        <i class="fas fa-times me-2"></i>
                                        Cancel
                                    </button>
                                    <div>
                                        <button type="submit" class="btn btn-primary me-2" id="submitBtn">
                                            <i class="fas fa-save me-2"></i>
                                            Create Training Program
                                        </button>
                                        <button type="submit" class="btn btn-outline-primary" name="save_as_draft" value="1">
                                            <i class="fas fa-save me-2"></i>
                                            Save as Draft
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
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Image preview functionality
    $('#image').change(function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#previewImg').attr('src', e.target.result);
                $('#imagePreview').removeClass('d-none');
            };
            reader.readAsDataURL(file);
        } else {
            $('#imagePreview').addClass('d-none');
        }
    });

    // Auto-calculate end date based on start date and duration
    $('#start_date, #duration_hours').change(function() {
        calculateEndDate();
    });

    // Form validation
    $('#trainingForm').submit(function(e) {
        const startDate = new Date($('#start_date').val());
        const endDate = new Date($('#end_date').val());
        
        if (startDate >= endDate) {
            e.preventDefault();
            alert('End date must be after start date.');
            return false;
        }
    });
});

function calculateEndDate() {
    const startDate = $('#start_date').val();
    const durationHours = parseInt($('#duration_hours').val()) || 0;
    
    if (startDate && durationHours > 0) {
        const start = new Date(startDate);
        let end = new Date(start);
        
        // Calculate days based on hours (8 hours = 1 day)
        const days = Math.ceil(durationHours / 8);
        end.setDate(end.getDate() + days - 1); // -1 because same day start counts
        
        $('#end_date').val(end.toISOString().split('T')[0]);
    }
}

// Auto-generate training code
$('#title').on('blur', function() {
    if (!$('#code').val()) {
        const title = $(this).val();
        if (title) {
            const code = 'TRN-' + Math.random().toString(36).substr(2, 6).toUpperCase();
            $('#code').val(code);
        }
    }
});
</script>
@endpush

<style>
/* Form styling */
.form-label {
    font-weight: 600;
    color: #495057;
}

.form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.form-control.is-invalid {
    border-color: #dc3545;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
}

.form-control.is-invalid:focus {
    border-color: #dc3545;
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
}

.invalid-feedback {
    display: block;
    color: #dc3545;
    font-size: 0.875rem;
    margin-top: 0.25rem;
}

/* Card styling */
.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.border-primary {
    border-color: #007bff !important;
}

.border-info {
    border-color: #17a2b8 !important;
}

/* Button styling */
.btn {
    font-weight: 500;
    padding: 0.5rem 1rem;
}

.btn-primary {
    background-color: #007bff;
    border-color: #007bff;
}

.btn-primary:hover {
    background-color: #0056b3;
    border-color: #0056b3;
}

.btn-outline-primary {
    color: #007bff;
    border-color: #007bff;
}

.btn-outline-primary:hover {
    background-color: #007bff;
    border-color: #007bff;
}

/* Image preview styling */
#imagePreview {
    background-color: #f8f9fa;
    border: 2px dashed #dee2e6;
}

#imagePreview:hover {
    border-color: #007bff;
    background-color: #e3f2fd;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .col-md-8, .col-md-4 {
        margin-bottom: 1rem;
    }
    
    .d-flex.justify-content-between {
        flex-direction: column;
        gap: 1rem;
    }
    
    .d-flex.justify-content-between .btn {
        width: 100%;
    }
}
</style>
