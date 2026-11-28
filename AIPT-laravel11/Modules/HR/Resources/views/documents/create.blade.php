@extends("hr::layouts.app")

@section('title', 'Create Document')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-file-plus text-primary me-2"></i>
                        Create Document
                    </h1>
                    <p class="text-muted mb-0">
                        Create and manage HR documents, policies, and employee files (file upload optional)
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hr.documents.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Documents
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Upload Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file-upload me-2"></i>
                        Document Information
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.documents.store') }}" method="POST" enctype="multipart/form-data" id="documentForm">
                        @csrf
                        
                        <div class="row">
                            <!-- Document Basic Information -->
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="title" class="form-label">Document Title *</label>
                                        <input type="text" class="form-control @error('title') is-invalid @enderror" 
                                               id="title" name="title" value="{{ old('title') }}" required 
                                               placeholder="Enter document title">
                                        @error('title')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="document_type" class="form-label">Document Type *</label>
                                        <select class="form-control @error('document_type') is-invalid @enderror" 
                                                id="document_type" name="document_type" required>
                                            <option value="">Select document type</option>
                                            <option value="contract" {{ old('document_type') == 'contract' ? 'selected' : '' }}>Employment Contract</option>
                                            <option value="id_document" {{ old('document_type') == 'id_document' ? 'selected' : '' }}>ID Document</option>
                                            <option value="certificate" {{ old('document_type') == 'certificate' ? 'selected' : '' }}>Certificate</option>
                                            <option value="policy" {{ old('document_type') == 'policy' ? 'selected' : '' }}>Policy</option>
                                            <option value="form" {{ old('document_type') == 'form' ? 'selected' : '' }}>Form</option>
                                            <option value="report" {{ old('document_type') == 'report' ? 'selected' : '' }}>Report</option>
                                            <option value="other" {{ old('document_type') == 'other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                        @error('document_type')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="status" class="form-label">Status *</label>
                                        <select class="form-control @error('status') is-invalid @enderror" 
                                                id="status" name="status" required>
                                            <option value="">Select status</option>
                                            <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active</option>
                                            <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                            <option value="archived" {{ old('status') == 'archived' ? 'selected' : '' }}>Archived</option>
                                            <option value="expired" {{ old('status') == 'expired' ? 'selected' : '' }}>Expired</option>
                                        </select>
                                        @error('status')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="branch_id" class="form-label">Branch</label>
                                        <select class="form-control @error('branch_id') is-invalid @enderror" 
                                                id="branch_id" name="branch_id">
                                            <option value="">Select Branch (Optional)</option>
                                            @foreach($branches as $branch)
                                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                                    {{ $branch->name }} @if($branch->is_head_office) (Head Office) @endif
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('branch_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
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
                                </div>

                                <div class="row">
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
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="employee_id" class="form-label">Employee</label>
                                        <select class="form-control @error('employee_id') is-invalid @enderror" 
                                                id="employee_id" name="employee_id">
                                            <option value="">Select employee</option>
                                            @foreach($employees ?? [] as $employee)
                                                <option value="{{ $employee->id }}" {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                                                    {{ $employee->full_name }} ({{ $employee->employee_id }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('employee_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="expiry_date" class="form-label">Expiry Date</label>
                                        <input type="date" class="form-control @error('expiry_date') is-invalid @enderror" 
                                               id="expiry_date" name="expiry_date" value="{{ old('expiry_date') }}"
                                               min="{{ date('Y-m-d') }}">
                                        @error('expiry_date')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">Leave empty if document doesn't expire</small>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="review_date" class="form-label">Next Review Date</label>
                                        <input type="date" class="form-control @error('review_date') is-invalid @enderror" 
                                               id="review_date" name="review_date" value="{{ old('review_date') }}"
                                               min="{{ date('Y-m-d') }}">
                                        @error('review_date')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">When this document should be reviewed</small>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control @error('description') is-invalid @enderror" 
                                              id="description" name="description" rows="3" 
                                              placeholder="Enter document description">{{ old('description') }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="row">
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
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="version" class="form-label">Version</label>
                                        <input type="text" class="form-control @error('version') is-invalid @enderror" 
                                               id="version" name="version" value="{{ old('version', '1.0') }}"
                                               placeholder="e.g., 1.0, 2.1">
                                        @error('version')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <!-- File Upload Section -->
                            <div class="col-md-4">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-cloud-upload-alt me-2"></i>
                                            File Upload
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="file" class="form-label">Select File (Optional)</label>
                                            <input type="file" class="form-control @error('file') is-invalid @enderror" 
                                                   id="file" name="file"
                                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.txt,.rtf,.jpg,.jpeg,.png,.gif">
                                            @error('file')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="form-text text-muted">
                                                Supported formats: PDF, DOC, DOCX, XLS, XLSX, TXT, RTF, Images (Optional)
                                            </small>
                                        </div>

                                        <div id="filePreview" class="d-none">
                                            <div class="text-center p-3 border rounded">
                                                <i class="fas fa-file fa-3x text-primary mb-2"></i>
                                                <div id="fileName" class="font-weight-bold"></div>
                                                <div id="fileSize" class="text-muted small"></div>
                                                <div id="fileType" class="text-muted small"></div>
                                            </div>
                                        </div>

                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <strong>File Requirements (Optional):</strong>
                                            <ul class="mb-0 mt-2">
                                                <li>Maximum file size: 10MB</li>
                                                <li>Supported formats: PDF, DOC, DOCX, XLS, XLSX, TXT, RTF, Images</li>
                                                <li>File will be securely stored and encrypted</li>
                                                <li><strong>Note:</strong> You can create a document record without uploading a file</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <!-- Document Assignment -->
                                <div class="card border-warning mt-3">
                                    <div class="card-header bg-warning text-dark">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-link me-2"></i>
                                            Document Assignment
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="documentable_type" class="form-label">Assign To *</label>
                                            <select class="form-control @error('documentable_type') is-invalid @enderror" 
                                                    id="documentable_type" name="documentable_type" required>
                                                <option value="">Select assignment type</option>
                                                <option value="Modules\HR\Entities\Employee" {{ old('documentable_type', 'Modules\\HR\\Entities\\Employee') == 'Modules\\HR\\Entities\\Employee' ? 'selected' : '' }}>Employee</option>
                                                <option value="Modules\HR\Entities\Department" {{ old('documentable_type') == 'Modules\HR\Entities\Department' ? 'selected' : '' }}>Department</option>
                                                <option value="Modules\HR\Entities\Position" {{ old('documentable_type') == 'Modules\HR\Entities\Position' ? 'selected' : '' }}>Position</option>
                                            </select>
                                            @error('documentable_type')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="documentable_id" class="form-label">Select Item *</label>
                                            <select class="form-control @error('documentable_id') is-invalid @enderror" 
                                                    id="documentable_id" name="documentable_id" required>
                                                <option value="">Select an item</option>
                                                @foreach($employees as $employee)
                                                    <option value="{{ $employee->id }}" 
                                                            data-type="Modules\HR\Entities\Employee"
                                                            {{ old('documentable_id') == $employee->id ? 'selected' : '' }}>
                                                        {{ $employee->first_name }} {{ $employee->last_name }} ({{ $employee->employee_id }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('documentable_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <!-- Document Properties -->
                                <div class="card border-info mt-3">
                                    <div class="card-header bg-info text-white">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-cog me-2"></i>
                                            Document Properties
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="is_public" class="form-label">Visibility</label>
                                            <select class="form-control" id="is_public" name="is_public">
                                                <option value="0" {{ old('is_public') == '0' ? 'selected' : '' }}>Private</option>
                                                <option value="1" {{ old('is_public') == '1' ? 'selected' : '' }}>Public</option>
                                            </select>
                                            <small class="form-text text-muted">Public documents are visible to all employees</small>
                                        </div>

                                        <div class="mb-3">
                                            <label for="requires_approval" class="form-label">Approval Required</label>
                                            <select class="form-control" id="requires_approval" name="requires_approval">
                                                <option value="0" {{ old('requires_approval') == '0' ? 'selected' : '' }}>No</option>
                                                <option value="1" {{ old('requires_approval') == '1' ? 'selected' : '' }}>Yes</option>
                                            </select>
                                            <small class="form-text text-muted">Documents requiring approval will be marked as draft</small>
                                        </div>

                                        <div class="mb-3">
                                            <label for="is_template" class="form-label">Template</label>
                                            <select class="form-control" id="is_template" name="is_template">
                                                <option value="0" {{ old('is_template') == '0' ? 'selected' : '' }}>No</option>
                                                <option value="1" {{ old('is_template') == '1' ? 'selected' : '' }}>Yes</option>
                                            </select>
                                            <small class="form-text text-muted">Template documents can be used as a base for new documents</small>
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
                                                <label for="author" class="form-label">Author</label>
                                                <input type="text" class="form-control @error('author') is-invalid @enderror" 
                                                       id="author" name="author" value="{{ old('author', auth()->user()->name) }}"
                                                       placeholder="Document author">
                                                @error('author')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="source" class="form-label">Source</label>
                                                <input type="text" class="form-control @error('source') is-invalid @enderror" 
                                                       id="source" name="source" value="{{ old('source') }}"
                                                       placeholder="Document source (e.g., HR Department, Legal Team)">
                                                @error('source')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="language" class="form-label">Language</label>
                                                <select class="form-control @error('language') is-invalid @enderror" 
                                                        id="language" name="language">
                                                    <option value="en" {{ old('language') == 'en' ? 'selected' : '' }}>English</option>
                                                    <option value="ar" {{ old('language') == 'ar' ? 'selected' : '' }}>Arabic</option>
                                                    <option value="fr" {{ old('language') == 'fr' ? 'selected' : '' }}>French</option>
                                                    <option value="es" {{ old('language') == 'es' ? 'selected' : '' }}>Spanish</option>
                                                    <option value="other" {{ old('language') == 'other' ? 'selected' : '' }}>Other</option>
                                                </select>
                                                @error('language')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="category" class="form-label">Category *</label>
                                                <select class="form-control @error('category') is-invalid @enderror" 
                                                        id="category" name="category" required>
                                                    <option value="">Select category</option>
                                                    <option value="personal" {{ old('category') == 'personal' ? 'selected' : '' }}>Personal</option>
                                                    <option value="employment" {{ old('category') == 'employment' ? 'selected' : '' }}>Employment</option>
                                                    <option value="legal" {{ old('category') == 'legal' ? 'selected' : '' }}>Legal</option>
                                                    <option value="training" {{ old('category') == 'training' ? 'selected' : '' }}>Training</option>
                                                    <option value="performance" {{ old('category') == 'performance' ? 'selected' : '' }}>Performance</option>
                                                    <option value="other" {{ old('category') == 'other' ? 'selected' : '' }}>Other</option>
                                                </select>
                                                @error('category')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="notes" class="form-label">Internal Notes</label>
                                            <textarea class="form-control @error('notes') is-invalid @enderror" 
                                                      id="notes" name="notes" rows="3" 
                                                      placeholder="Internal notes about this document (not visible to employees)">{{ old('notes') }}</textarea>
                                            @error('notes')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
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
                                            Create Document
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
    // File preview functionality
    $('#file').change(function() {
        const file = this.files[0];
        if (file) {
            const fileName = file.name;
            const fileSize = (file.size / 1024).toFixed(1) + ' KB';
            const fileType = file.type || 'Unknown';
            
            $('#fileName').text(fileName);
            $('#fileSize').text(fileSize);
            $('#fileType').text(fileType);
            $('#filePreview').removeClass('d-none');
        } else {
            $('#filePreview').addClass('d-none');
        }
    });

    // Form validation
    $('#documentForm').submit(function(e) {
        const fileInput = $('#file')[0];
        const title = $('#title').val().trim();
        const documentType = $('#document_type').val();
        const status = $('#status').val();
        
        let isValid = true;
        
        // Clear previous error states
        $('.is-invalid').removeClass('is-invalid');
        
        // Validate required fields
        if (!title) {
            $('#title').addClass('is-invalid');
            isValid = false;
        }
        
        if (!documentType) {
            $('#document_type').addClass('is-invalid');
            isValid = false;
        }
        
        if (!status) {
            $('#status').addClass('is-invalid');
            isValid = false;
        }
        
        // File upload is optional, so we don't validate it as required
        
        // Validate file size (10MB limit)
        if (fileInput.files.length && fileInput.files[0].size > 10 * 1024 * 1024) {
            $('#file').addClass('is-invalid');
            alert('File size must be less than 10MB');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
            $('html, body').animate({
                scrollTop: $('.is-invalid:first').offset().top - 100
            }, 500);
        }
    });

    // Auto-fill employee when department changes
    $('#department_id').change(function() {
        const departmentId = $(this).val();
        if (departmentId) {
            // Filter employees by department
            $('#employee_id option').show();
            if (departmentId !== '') {
                $('#employee_id option').not('[value=""]').not('[data-department="' + departmentId + '"]').hide();
            }
        } else {
            $('#employee_id option').show();
        }
        $('#employee_id').val('');
    });

    // Auto-fill expiry date based on document type
    $('#document_type').change(function() {
        const documentType = $(this).val();
        const today = new Date();
        
        switch(documentType) {
            case 'contract':
                // Contracts typically expire in 1-3 years
                const contractExpiry = new Date(today.getFullYear() + 2, today.getMonth(), today.getDate());
                $('#expiry_date').val(contractExpiry.toISOString().split('T')[0]);
                break;
            case 'id_document':
                // ID documents typically expire in 5-10 years
                const idExpiry = new Date(today.getFullYear() + 5, today.getMonth(), today.getDate());
                $('#expiry_date').val(idExpiry.toISOString().split('T')[0]);
                break;
            case 'certificate':
                // Certificates typically expire in 1-2 years
                const certExpiry = new Date(today.getFullYear() + 1, today.getMonth(), today.getDate());
                $('#expiry_date').val(certExpiry.toISOString().split('T')[0]);
                break;
            case 'policy':
                // Policies typically reviewed annually
                const policyReview = new Date(today.getFullYear() + 1, today.getMonth(), today.getDate());
                $('#review_date').val(policyReview.toISOString().split('T')[0]);
                break;
        }
    });

    // Auto-fill review date based on expiry date
    $('#expiry_date').change(function() {
        const expiryDate = new Date($(this).val());
        if (expiryDate && !isNaN(expiryDate.getTime())) {
            // Set review date to 30 days before expiry
            const reviewDate = new Date(expiryDate.getTime() - 30 * 24 * 60 * 60 * 1000);
            if (reviewDate > new Date()) {
                $('#review_date').val(reviewDate.toISOString().split('T')[0]);
            }
        }
    });
});

// Document assignment functionality
document.addEventListener('DOMContentLoaded', function() {
    const documentableTypeSelect = document.getElementById('documentable_type');
    const documentableIdSelect = document.getElementById('documentable_id');
    
    // Data for different types
    const employees = @json($employees);
    const departments = @json($departments ?? []);
    const positions = @json($positions ?? []);
    
    function populateDocumentableId() {
        const selectedType = documentableTypeSelect.value;
        documentableIdSelect.innerHTML = '<option value="">Select an item</option>';
        
        if (selectedType === 'Modules\\HR\\Entities\\Employee') {
            employees.forEach(employee => {
                const option = document.createElement('option');
                option.value = employee.id;
                option.textContent = `${employee.first_name} ${employee.last_name} (${employee.employee_id})`;
                documentableIdSelect.appendChild(option);
            });
        } else if (selectedType === 'Modules\\HR\\Entities\\Department') {
            departments.forEach(department => {
                const option = document.createElement('option');
                option.value = department.id;
                option.textContent = department.name;
                documentableIdSelect.appendChild(option);
            });
        } else if (selectedType === 'Modules\\HR\\Entities\\Position') {
            positions.forEach(position => {
                const option = document.createElement('option');
                option.value = position.id;
                option.textContent = position.title;
                documentableIdSelect.appendChild(option);
            });
        }
    }
    
    documentableTypeSelect.addEventListener('change', populateDocumentableId);
    
    // Initialize on page load
    populateDocumentableId();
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

/* File preview styling */
#filePreview {
    background-color: #f8f9fa;
    border: 2px dashed #dee2e6;
}

#filePreview:hover {
    border-color: #007bff;
    background-color: #e3f2fd;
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

/* Alert styling */
.alert-info {
    background-color: #d1ecf1;
    border-color: #bee5eb;
    color: #0c5460;
}

.alert-info ul {
    padding-left: 1.2rem;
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

