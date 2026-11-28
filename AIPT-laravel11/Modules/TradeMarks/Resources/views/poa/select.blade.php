@extends('trademarks::layouts.master')

@section('content')
<style>
    .select-hero {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        color: white;
        padding: 3.5rem 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        box-shadow: 0 10px 30px rgba(79, 172, 254, 0.3);
        text-align: center;
    }

    .selection-card {
        background: white;
        border-radius: 15px;
        padding: 3rem;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        max-width: 700px;
        margin: 0 auto;
    }

    .step-indicator {
        display: flex;
        justify-content: space-between;
        margin-bottom: 3rem;
        position: relative;
    }

    .step-indicator::before {
        content: '';
        position: absolute;
        top: 20px;
        left: 0;
        right: 0;
        height: 2px;
        background: #e0e0e0;
        z-index: 0;
    }

    .step {
        flex: 1;
        text-align: center;
        position: relative;
        z-index: 1;
    }

    .step-number {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #e0e0e0;
        color: #999;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .step.active .step-number {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        color: white;
        box-shadow: 0 4px 10px rgba(79, 172, 254, 0.4);
    }

    .step-label {
        font-size: 0.85rem;
        color: #999;
        font-weight: 600;
    }

    .step.active .step-label {
        color: #4facfe;
    }

    .form-section {
        margin-bottom: 2rem;
    }

    .form-label {
        font-weight: 700;
        color: #333;
        margin-bottom: 0.8rem;
        font-size: 1.1rem;
    }

    .form-control, .form-select {
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        padding: 1rem;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-control:focus, .form-select:focus {
        border-color: #4facfe;
        box-shadow: 0 0 0 0.2rem rgba(79, 172, 254, 0.25);
    }

    .template-option {
        padding: 1rem;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        margin-bottom: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .template-option:hover {
        border-color: #4facfe;
        background: #f0f9ff;
        transform: translateX(5px);
    }

    .template-option.selected {
        border-color: #4facfe;
        background: linear-gradient(135deg, rgba(79, 172, 254, 0.1), rgba(0, 242, 254, 0.1));
    }

    .generate-btn {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        color: white;
        padding: 1rem 3rem;
        border-radius: 30px;
        border: none;
        font-weight: 700;
        font-size: 1.1rem;
        box-shadow: 0 5px 15px rgba(79, 172, 254, 0.3);
        transition: all 0.3s ease;
        width: 100%;
    }

    .generate-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(79, 172, 254, 0.4);
    }

    .generate-btn:disabled {
        background: #ccc;
        cursor: not-allowed;
        box-shadow: none;
    }

    .templates-list {
        max-height: 400px;
        overflow-y: auto;
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 10px;
    }

    .quick-actions {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
        padding-top: 2rem;
        border-top: 2px solid #e0e0e0;
    }

    .quick-action-btn {
        flex: 1;
        padding: 0.8rem;
        border-radius: 10px;
        border: 2px solid #e0e0e0;
        background: white;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .quick-action-btn:hover {
        border-color: #4facfe;
        background: #f0f9ff;
    }
</style>

<div class="container-fluid">
    <!-- Hero -->
    <div class="select-hero">
        <h1 class="mb-3">
            <i class="fas fa-magic"></i> Generate Power of Attorney
        </h1>
        <p class="mb-0" style="font-size: 1.15rem; opacity: 0.95;">
            Select a country and template to create your customized POA document
        </p>
    </div>

    <!-- Selection Form -->
    <div class="selection-card">
        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step active" id="step1">
                <div class="step-number">1</div>
                <div class="step-label">Select Country</div>
            </div>
            <div class="step" id="step2">
                <div class="step-number">2</div>
                <div class="step-label">Choose Template</div>
            </div>
            <div class="step" id="step3">
                <div class="step-number">3</div>
                <div class="step-label">Fill Details</div>
            </div>
        </div>

        <form id="selectionForm">
            <!-- Country Selection -->
            <div class="form-section" id="countrySection">
                <label class="form-label">
                    <i class="fas fa-globe"></i> Select Country
                </label>
                <select id="country_select" class="form-control select2" required>
                    <option value="">Choose a country...</option>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}">{{ $country->country_name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Template Selection -->
            <div class="form-section" id="templateSection" style="display: none;">
                <label class="form-label">
                    <i class="fas fa-file-contract"></i> Select Template
                </label>
                <div id="templates-container">
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-arrow-up"></i>
                        <p>Please select a country first</p>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <button type="submit" class="generate-btn" id="generateBtn" disabled>
                <i class="fas fa-arrow-right"></i> Continue to Fill Details
            </button>
        </form>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="{{ route('poa.index') }}" class="quick-action-btn">
                <i class="fas fa-list"></i> View All Templates
            </a>
            <a href="{{ route('poa.create') }}" class="quick-action-btn">
                <i class="fas fa-plus"></i> Create New Template
            </a>
        </div>
    </div>
</div>

<!-- Scripts -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    let selectedTemplate = null;

    // Initialize Select2
    $('.select2').select2({
        theme: 'classic',
        width: '100%'
    });

    // Country selection handler
    $('#country_select').on('change', function() {
        const countryId = $(this).val();
        
        if (countryId) {
            // Move to step 2
            $('#step1').removeClass('active');
            $('#step2').addClass('active');
            
            // Load templates for selected country
            loadTemplates(countryId);
            $('#templateSection').slideDown();
        } else {
            $('#templateSection').slideUp();
            $('#generateBtn').prop('disabled', true);
            selectedTemplate = null;
        }
    });

    // Load templates by country
    function loadTemplates(countryId) {
        $('#templates-container').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Loading templates...</div>');

        $.ajax({
            url: '/trademarks/poa/templates/' + countryId,
            method: 'GET',
            success: function(response) {
                if (response.success && response.templates.length > 0) {
                    let html = '<div class="templates-list">';
                    
                    response.templates.forEach(function(template) {
                        html += `
                            <div class="template-option" data-template-id="${template.id}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1"><i class="fas fa-file-contract"></i> ${template.template_name}</h6>
                                        ${template.description ? `<small class="text-muted">${template.description}</small>` : ''}
                                    </div>
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                            </div>
                        `;
                    });
                    
                    html += '</div>';
                    $('#templates-container').html(html);

                    // Template selection handler
                    $('.template-option').on('click', function() {
                        $('.template-option').removeClass('selected');
                        $(this).addClass('selected');
                        selectedTemplate = $(this).data('template-id');
                        $('#generateBtn').prop('disabled', false);
                        
                        // Move to step 3
                        $('#step2').removeClass('active');
                        $('#step3').addClass('active');
                    });
                } else {
                    $('#templates-container').html(`
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            No active templates found for this country.
                            <a href="{{ route('poa.create') }}" class="alert-link">Create one now</a>
                        </div>
                    `);
                }
            },
            error: function() {
                $('#templates-container').html('<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error loading templates</div>');
            }
        });
    }

    // Form submission
    $('#selectionForm').on('submit', function(e) {
        e.preventDefault();
        
        if (selectedTemplate) {
            window.location.href = '/trademarks/poa/generate/' + selectedTemplate;
        }
    });
});
</script>
@endsection






