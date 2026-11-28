@extends('trademarks::layouts.master')

@section('content')
<style>
    .edit-hero {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
        padding: 2.5rem 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        box-shadow: 0 10px 30px rgba(240, 147, 251, 0.3);
    }

    .form-card {
        background: white;
        border-radius: 15px;
        padding: 2rem;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        margin-bottom: 2rem;
    }

    .form-section {
        padding: 1.5rem;
        background: #f8f9fa;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        border-left: 4px solid #f093fb;
    }

    .section-title {
        color: #f5576c;
        font-weight: 700;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .form-label {
        font-weight: 600;
        color: #333;
        margin-bottom: 0.5rem;
    }

    .form-label .required {
        color: #dc3545;
        margin-left: 3px;
    }

    .form-control, .form-select {
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        padding: 0.75rem;
        transition: all 0.3s ease;
    }

    .form-control:focus, .form-select:focus {
        border-color: #f093fb;
        box-shadow: 0 0 0 0.2rem rgba(240, 147, 251, 0.25);
    }

    .submit-btn {
        background: linear-gradient(135deg, #f093fb, #f5576c);
        color: white;
        padding: 0.8rem 2.5rem;
        border-radius: 25px;
        border: none;
        font-weight: 600;
        box-shadow: 0 5px 15px rgba(240, 147, 251, 0.3);
        transition: all 0.3s ease;
    }

    .submit-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(240, 147, 251, 0.4);
    }

    .cancel-btn {
        background: #6c757d;
        color: white;
        padding: 0.8rem 2.5rem;
        border-radius: 25px;
        border: none;
        font-weight: 600;
        margin-left: 1rem;
    }

    .info-badge {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        color: white;
        padding: 0.6rem 1.2rem;
        border-radius: 20px;
        display: inline-block;
        margin-bottom: 1rem;
    }

    .variable-help {
        background: #e3f2fd;
        border-left: 4px solid #2196f3;
        padding: 1rem;
        border-radius: 8px;
        margin-top: 1rem;
    }

    .variable-example {
        background: #fff;
        padding: 0.5rem;
        border-radius: 5px;
        font-family: 'Courier New', monospace;
        margin-top: 0.5rem;
        border: 1px solid #2196f3;
    }
</style>

<div class="container-fluid">
    <!-- Hero -->
    <div class="edit-hero">
        <h1 class="mb-2">
            <i class="fas fa-edit"></i> Edit POA Template
        </h1>
        <p class="mb-0" style="font-size: 1.05rem; opacity: 0.95;">
            Update your Power of Attorney template configuration and content
        </p>
    </div>

    <div class="info-badge">
        <i class="fas fa-info-circle"></i> Editing: <strong>{{ $template->template_name }}</strong>
    </div>

    <!-- Form -->
    <form action="{{ route('poa.update', $template->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="form-card">
            <!-- Basic Information Section -->
            <div class="form-section">
                <h4 class="section-title">
                    <i class="fas fa-info-circle"></i>
                    Basic Information
                </h4>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                Template Name
                                <span class="required">*</span>
                            </label>
                            <input type="text" 
                                   name="template_name" 
                                   class="form-control @error('template_name') is-invalid @enderror" 
                                   value="{{ old('template_name', $template->template_name) }}"
                                   placeholder="e.g., General POA for Trademark Registration"
                                   required>
                            @error('template_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">
                                Country
                                <span class="required">*</span>
                            </label>
                            <select name="country_id" 
                                    class="form-control select2 @error('country_id') is-invalid @enderror" 
                                    required>
                                <option value="">Select Country</option>
                                @foreach($countries as $country)
                                    <option value="{{ $country->id }}" 
                                            {{ old('country_id', $template->country_id) == $country->id ? 'selected' : '' }}>
                                        {{ $country->country_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('country_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" 
                              class="form-control @error('description') is-invalid @enderror" 
                              rows="2"
                              placeholder="Brief description of this template's purpose...">{{ old('description', $template->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" 
                               name="is_active" 
                               value="1" 
                               class="form-check-input" 
                               id="is_active"
                               {{ old('is_active', $template->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">
                            <strong>Active Template</strong>
                            <small class="text-muted d-block">This template will be available for POA generation</small>
                        </label>
                    </div>
                </div>
            </div>

            <!-- E-Signature Settings Section -->
            <div class="form-section">
                <h4 class="section-title">
                    <i class="fas fa-signature"></i>
                    E-Signature Settings
                </h4>

                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" 
                               name="requires_signature" 
                               value="1" 
                               class="form-check-input" 
                               id="requires_signature"
                               {{ old('requires_signature', $template->requires_signature) ? 'checked' : '' }}
                               onchange="toggleSignatureFields()">
                        <label class="form-check-label" for="requires_signature">
                            <strong>Require E-Signature</strong>
                            <small class="text-muted d-block">Enable electronic signature for this template</small>
                        </label>
                    </div>
                </div>

                <div id="signature-fields" style="display: {{ old('requires_signature', $template->requires_signature) ? 'block' : 'none' }};">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Signature Field Label</label>
                                <input type="text" 
                                       name="signature_field_label" 
                                       class="form-control" 
                                       value="{{ old('signature_field_label', $template->signature_field_label ?? 'Authorized Signature') }}"
                                       placeholder="e.g., Authorized Signature">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Signature Instructions</label>
                        <textarea name="signature_instructions" 
                                  class="form-control" 
                                  rows="2"
                                  placeholder="Instructions for the signer, e.g., 'Please sign below to authorize...'">{{ old('signature_instructions', $template->signature_instructions) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Template Content Section -->
            <div class="form-section">
                <h4 class="section-title">
                    <i class="fas fa-file-alt"></i>
                    Template Content
                </h4>

                <div class="form-group">
                    <label class="form-label">
                        POA Template Content
                        <span class="required">*</span>
                    </label>
                    <textarea name="template_content" 
                              id="summernote" 
                              class="form-control @error('template_content') is-invalid @enderror"
                              required>{{ old('template_content', $template->template_content) }}</textarea>
                    @error('template_content')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Variable Help -->
                <div class="variable-help">
                    <h6><i class="fas fa-lightbulb"></i> <strong>How to Use Variables</strong></h6>
                    <p class="mb-2">
                        Use curly braces to define variables in your template. 
                        These will be replaced with actual values when generating the POA document.
                    </p>
                    <div class="variable-example">
                        <strong>Examples:</strong><br>
                        <code>{client_name}</code> - Client's name<br>
                        <code>{country_name}</code> - Country name<br>
                        <code>{applicant_name}</code> - Applicant's name<br>
                        <code>{trademark_name}</code> - Trademark name<br>
                        <code>{date}</code> - Current date<br>
                        <code>{address}</code> - Address
                    </div>
                    @if($template->available_variables && count($template->available_variables) > 0)
                        <div class="mt-2">
                            <strong>Current Variables:</strong>
                            @foreach($template->available_variables as $var)
                                <span class="badge badge-info ml-1">{!! '{' . $var . '}' !!}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="text-center mt-4">
                <button type="submit" class="submit-btn">
                    <i class="fas fa-save"></i> Update Template
                </button>
                <a href="{{ route('poa.index') }}" class="cancel-btn">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Scripts -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize Summernote
    $('#summernote').summernote({
        height: 400,
        placeholder: 'Write your POA template here. Use {variable_name} format for dynamic content...',
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'clear']],
            ['fontsize', ['fontsize']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ]
    });

    // Initialize Select2
    $('.select2').select2({
        theme: 'classic',
        width: '100%'
    });
});

// Toggle signature fields visibility
function toggleSignatureFields() {
    const checkbox = document.getElementById('requires_signature');
    const fields = document.getElementById('signature-fields');
    fields.style.display = checkbox.checked ? 'block' : 'none';
}
</script>
@endsection

