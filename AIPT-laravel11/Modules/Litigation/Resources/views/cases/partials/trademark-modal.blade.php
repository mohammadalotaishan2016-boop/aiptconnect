<!-- Trademark Creation Modal -->
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" role="dialog" aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
<div class="modal-dialog modal-xl" role="document">
<div class="modal-content">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title" id="{{ $modalId }}Label">
<i class="fas fa-plus-circle mr-2"></i>Create New Trademark
</h5>
<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
<span aria-hidden="true">&times;</span>
</button>
</div>
<div class="modal-body">
<form id="{{ $formId }}" method="POST" action="{{ route('litigation.cases.create-trademark') }}" enctype="multipart/form-data">
@csrf
<input type="hidden" name="case_aiptref" id="case_aiptref_{{ $modalId }}" value="{{ $caseAiptref }}">
<input type="hidden" name="case_id" id="case_id_{{ $modalId }}" value="{{ $caseId ?? '' }}">

<!-- Step Indicator -->
<div class="d-flex justify-content-center mb-4">
<div class="step-indicator d-flex align-items-center">
<div class="step active" data-step="1">
<div class="step-circle">1</div>
<div class="step-text">Client</div>
</div>
<div class="step-line"></div>
<div class="step" data-step="2">
<div class="step-circle">2</div>
<div class="step-text">Trademark Details</div>
</div>
</div>
</div>

<!-- Step 1: Client Selection -->
<div class="wizard-step" data-step="1">
<div class="card border-primary mb-3">
<div class="card-header bg-light">
<h6 class="mb-0"><i class="fas fa-user mr-2 text-primary"></i>Client Information</h6>
</div>
<div class="card-body">
<!-- Create New Client Option -->
<div class="form-check mb-3">
<input class="form-check-input" type="checkbox" id="createNewClient_{{ $modalId }}" name="create_new_client" value="1">
<label class="form-check-label" for="createNewClient_{{ $modalId }}">
<strong>Create New Client</strong> <span class="text-muted">(will be synced to both clients and li_clients tables)</span>
</label>
</div>

<!-- New Client Fields (hidden by default) -->
<div id="newClientFields_{{ $modalId }}" style="display: none;">
<div class="alert alert-info mb-3">
<i class="fas fa-info-circle mr-2"></i>Fill in the details for the new client
</div>
<div class="row">
<div class="col-md-6">
<div class="form-group">
<label><i class="fas fa-user mr-1"></i> Client Name <span class="text-danger">*</span></label>
<input type="text" class="form-control" name="new_client_name" id="new_client_name_{{ $modalId }}" placeholder="Enter client name">
</div>
</div>
<div class="col-md-6">
<div class="form-group">
<label><i class="fas fa-envelope mr-1"></i> Client Email</label>
<input type="email" class="form-control" name="new_client_email" id="new_client_email_{{ $modalId }}" placeholder="Enter client email">
</div>
</div>
</div>
<div class="row">
<div class="col-md-6">
<div class="form-group">
<label><i class="fas fa-globe mr-1"></i> Country</label>
<select class="form-control select2-modal" name="new_client_country_id" id="new_client_country_id_{{ $modalId }}" style="width: 100%;">
<option value="">Select Country</option>
@foreach ($countries as $country)
<option value="{{ $country->id }}">{{ $country->name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-6">
<div class="form-group">
<label><i class="fas fa-tag mr-1"></i> Client Type</label>
<select class="form-control" name="new_client_type_id" id="new_client_type_id_{{ $modalId }}">
<option value="">Select Type</option>
@if(isset($clientTypes))
@foreach ($clientTypes as $type)
<option value="{{ $type->id }}">{{ $type->type_client_name }}</option>
@endforeach
@endif
</select>
</div>
</div>
</div>
<div class="row mt-2">
<div class="col-md-12">
<div class="form-group">
<label><i class="fas fa-image mr-1"></i> Client Logo</label>
<input type="file" class="form-control-file" name="new_client_logo" id="new_client_logo_{{ $modalId }}" accept="image/*">
<small class="text-muted">Upload client logo (optional)</small>
<div id="clientLogoPreview_{{ $modalId }}" class="mt-2" style="display: none;">
<img src="" alt="Client Logo Preview" class="img-thumbnail" style="max-height: 100px;">
</div>
</div>
</div>
</div>
</div>

<!-- Existing Client Selection (shown by default) -->
<div id="existingClientFields_{{ $modalId }}">
<div class="form-group">
<label><i class="fas fa-briefcase mr-1"></i> Select Existing Client <span class="text-danger">*</span></label>
<select class="form-control select2-modal" name="existing_client_id" id="existing_client_id_{{ $modalId }}" style="width: 100%;">
<option value="">Select Client</option>
@foreach ($clients as $client)
<option value="{{ $client->id }}">{{ $client->client_name }}</option>
@endforeach
</select>
<small class="form-text text-muted">Select the client who owns this trademark</small>
</div>
</div>
</div>
</div>
</div>

<!-- Step 2: Trademark Details -->
<div class="wizard-step" data-step="2" style="display: none;">
<div class="card border-primary mb-3">
<div class="card-header bg-light">
<h6 class="mb-0"><i class="fas fa-info-circle mr-2 text-primary"></i>Basic Information</h6>
</div>
<div class="card-body">
<div class="row">
<div class="col-md-4">
<div class="form-group">
<label><i class="fas fa-hashtag mr-1"></i> AIPT Reference <span class="text-danger">*</span></label>
<input type="text" class="form-control" name="trademark_aiptref" id="trademark_aiptref_{{ $modalId }}" placeholder="Enter AIPT Reference">
<small class="form-text text-muted">Internal reference number</small>
</div>
</div>
<div class="col-md-4">
<div class="form-group">
<label><i class="fas fa-tag mr-1"></i> Client Reference</label>
<input type="text" class="form-control" name="trademark_clientref" id="trademark_clientref_{{ $modalId }}" placeholder="Enter Client Reference">
</div>
</div>
<div class="col-md-4">
<div class="form-group">
<label><i class="fas fa-trademark mr-1"></i> Trademark Name <span class="text-danger">*</span></label>
<input type="text" class="form-control" name="trademark_name" id="trademark_name_{{ $modalId }}" placeholder="Enter Trademark Name">
</div>
</div>
</div>
</div>
</div>

<div class="card border-primary mb-3">
<div class="card-header bg-light">
<h6 class="mb-0"><i class="fas fa-users mr-2 text-primary"></i>Parties & Assignment</h6>
</div>
<div class="card-body">
<div class="row">
<div class="col-md-6">
<div class="form-group">
<label><i class="fas fa-globe mr-1"></i> Country <span class="text-danger">*</span></label>
<select class="form-control select2-modal" name="trademark_country_id" id="trademark_country_id_{{ $modalId }}" style="width: 100%;">
<option value="">Select Country</option>
@foreach ($countries as $country)
<option value="{{ $country->id }}">{{ $country->name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-6">
<div class="form-group">
<label><i class="fas fa-handshake mr-1"></i> Associate</label>
<select class="form-control select2-modal" name="trademark_associate_id" id="trademark_associate_id_{{ $modalId }}" style="width: 100%;">
<option value="">Select Associate</option>
@foreach ($associates as $associate)
<option value="{{ $associate->id }}">{{ $associate->associate_name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-6">
<div class="form-group">
<label><i class="fas fa-user-check mr-1"></i> Assigned To</label>
<select class="form-control select2-modal" name="trademark_assigned_to" id="trademark_assigned_to_{{ $modalId }}" style="width: 100%;">
<option value="">Select User</option>
@foreach ($users as $user)
<option value="{{ $user->id }}">{{ $user->name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-6">
<div class="form-group">
<label><i class="fas fa-layer-group mr-1"></i> Class(es)</label>
<input type="text" class="form-control" name="trademark_class" id="trademark_class_{{ $modalId }}" placeholder="e.g., 25, 35">
</div>
</div>
</div>
</div>
</div>

<div class="card border-primary mb-3">
<div class="card-header bg-light">
<h6 class="mb-0"><i class="fas fa-flag mr-2 text-primary"></i>Status & Timeline</h6>
</div>
<div class="card-body">
<div class="row">
<div class="col-md-6">
<div class="form-group">
<label><i class="fas fa-tasks mr-1"></i> Procedure</label>
<select class="form-control select2-modal" name="trademark_procedure_id" id="trademark_procedure_id_{{ $modalId }}" style="width: 100%;">
<option value="">Select Procedure</option>
@foreach ($procedures as $procedure)
<option value="{{ $procedure->id }}">{{ $procedure->procedure_name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-6">
<div class="form-group">
<label><i class="fas fa-flag-checkered mr-1"></i> Status</label>
<select class="form-control select2-modal" name="trademark_methode_id" id="trademark_methode_id_{{ $modalId }}" style="width: 100%;">
<option value="">Select Status</option>
@foreach ($methodes as $methode)
<option value="{{ $methode->id }}" style="color:{{ $methode->color }}">{{ $methode->_methode_name }}</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-4">
<div class="form-group">
<label><i class="fas fa-file-invoice mr-1"></i> Filing Number</label>
<input type="text" class="form-control" name="trademark_filing_no" id="trademark_filing_no_{{ $modalId }}" placeholder="Enter Filing Number">
</div>
</div>
<div class="col-md-4">
<div class="form-group">
<label><i class="fas fa-calendar-plus mr-1"></i> Filing Date</label>
<input type="date" class="form-control" name="trademark_filing_date" id="trademark_filing_date_{{ $modalId }}">
</div>
</div>
<div class="col-md-4">
<div class="form-group">
<label><i class="fas fa-certificate mr-1"></i> Registration Number</label>
<input type="text" class="form-control" name="trademark_registration_no" id="trademark_registration_no_{{ $modalId }}" placeholder="Enter Registration Number">
</div>
</div>
</div>
</div>
</div>

<div class="card border-primary mb-3">
<div class="card-header bg-light">
<h6 class="mb-0"><i class="fas fa-image mr-2 text-primary"></i>Trademark Logo</h6>
</div>
<div class="card-body">
<div class="form-group">
<label><i class="fas fa-upload mr-1"></i> Logo <span class="text-danger">*</span></label>
<input type="file" class="form-control-file" name="trademark_logo" id="trademark_logo_{{ $modalId }}" accept="image/*">
<small class="form-text text-muted">Accepted formats: JPG, PNG, GIF, SVG. Max size: 2MB</small>
</div>
<div id="logoPreview_{{ $modalId }}" class="mt-2" style="display: none;">
<img src="" alt="Logo Preview" class="img-thumbnail" style="max-height: 150px;">
</div>
</div>
</div>
</div>

</form>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-dismiss="modal">
<i class="fas fa-times mr-1"></i>Cancel
</button>
<button type="button" class="btn btn-outline-primary" id="prevBtn_{{ $modalId }}" style="display: none;">
<i class="fas fa-arrow-left mr-1"></i>Previous
</button>
<button type="button" class="btn btn-primary" id="nextBtn_{{ $modalId }}">
Next<i class="fas fa-arrow-right ml-1"></i>
</button>
<button type="button" class="btn btn-success" id="saveTrademarkBtn_{{ $modalId }}" style="display: none;">
<i class="fas fa-save mr-1"></i>Create Trademark
</button>
</div>
</div>
</div>
</div>

<link rel="stylesheet" href="{{ URL::asset('module-assets/litigation/css/cases-trademark-modal.css') }}">

<script>
$(document).ready(function() {
    var modalId = '{{ $modalId }}';
    var formId = '{{ $formId }}';
    var currentStep = 1;
    var totalSteps = 2;
    
    // Initialize Select2 when modal opens
    $('#' + modalId).on('shown.bs.modal', function() {
        console.log('Modal opened:', modalId);
        initSelect2InModal();
        resetWizard();
    });
    
    // Toggle Create New Client fields
    $(document).on('change', '#createNewClient_' + modalId, function() {
        if ($(this).is(':checked')) {
            $('#newClientFields_' + modalId).slideDown(200);
            $('#existingClientFields_' + modalId).slideUp(200);
        } else {
            $('#newClientFields_' + modalId).slideUp(200);
            $('#existingClientFields_' + modalId).slideDown(200);
        }
        // Clear validation errors when switching
        $('#' + modalId).find('.is-invalid').removeClass('is-invalid');
        $('#' + modalId).find('.alert-danger').remove();
    });
    
    // Initialize Select2 for modal dropdowns
    function initSelect2InModal() {
        var $modal = $('#' + modalId);
        $modal.find('.select2-modal').each(function() {
            var $select = $(this);
            if ($select.data('select2-init')) return;
            
            // Destroy if exists
            if ($select.hasClass('select2-hidden-accessible')) {
                try { $select.select2('destroy'); } catch(e) {}
            }
            
            $select.select2({
                dropdownParent: $modal,
                placeholder: "Select an option",
                allowClear: true,
                width: '100%'
            });
            
            $select.data('select2-init', true);
        });
    }
    
    // Reset wizard to step 1
    function resetWizard() {
        currentStep = 1;
        // Reset client toggle to existing client mode
        $('#createNewClient_' + modalId).prop('checked', false);
        $('#newClientFields_' + modalId).hide();
        $('#existingClientFields_' + modalId).show();
        updateWizardUI();
    }
    
    // Update wizard UI
    function updateWizardUI() {
        var $modal = $('#' + modalId);
        
        // Update step indicators
        $modal.find('.step-indicator .step').each(function() {
            var stepNum = parseInt($(this).data('step'));
            $(this).removeClass('active completed');
            if (stepNum < currentStep) {
                $(this).addClass('completed');
            } else if (stepNum === currentStep) {
                $(this).addClass('active');
            }
        });
        
        // Show/hide step content
        $modal.find('.wizard-step').hide();
        $modal.find('.wizard-step[data-step="' + currentStep + '"]').show();
        
        // Update buttons
        if (currentStep === 1) {
            $('#prevBtn_' + modalId).hide();
            $('#nextBtn_' + modalId).show();
            $('#saveTrademarkBtn_' + modalId).hide();
        } else {
            $('#prevBtn_' + modalId).show();
            $('#nextBtn_' + modalId).hide();
            $('#saveTrademarkBtn_' + modalId).show();
        }
    }
    
    // Get select value (works with Select2)
    function getSelectValue(selector) {
        var $el = $(selector);
        if (!$el.length) return '';
        
        var val = $el.val();
        if (val && val !== '') return val;
        
        if ($el.hasClass('select2-hidden-accessible')) {
            try {
                var data = $el.select2('data');
                if (data && data.length > 0 && data[0].id) {
                    return data[0].id;
                }
            } catch(e) {}
        }
        
        return '';
    }
    
    // Validate current step
    function validateStep(step) {
        var isValid = true;
        var $modal = $('#' + modalId);
        
        // Remove previous error styling
        $modal.find('.is-invalid').removeClass('is-invalid');
        $modal.find('.alert-danger').remove();
        
        if (step === 1) {
            var isCreatingNewClient = $('#createNewClient_' + modalId).is(':checked');
            
            if (isCreatingNewClient) {
                // Validate new client fields
                var clientName = $('#new_client_name_' + modalId).val();
                if (!clientName || clientName.trim() === '') {
                    isValid = false;
                    $('#new_client_name_' + modalId).addClass('is-invalid');
                }
            } else {
                // Validate existing client selection
                var clientId = getSelectValue('#existing_client_id_' + modalId);
                if (!clientId || clientId === '') {
                    isValid = false;
                    $('#existing_client_id_' + modalId).addClass('is-invalid');
                    $('#existing_client_id_' + modalId).next('.select2-container').find('.select2-selection').addClass('is-invalid');
                }
            }
        }
        
        if (step === 2) {
            // Validate required fields
            var aiptref = $('#trademark_aiptref_' + modalId).val();
            var name = $('#trademark_name_' + modalId).val();
            var countryId = getSelectValue('#trademark_country_id_' + modalId);
            var logoFiles = $('#trademark_logo_' + modalId)[0].files.length;
            
            if (!aiptref || aiptref.trim() === '') {
                isValid = false;
                $('#trademark_aiptref_' + modalId).addClass('is-invalid');
            }
            if (!name || name.trim() === '') {
                isValid = false;
                $('#trademark_name_' + modalId).addClass('is-invalid');
            }
            if (!countryId || countryId === '') {
                isValid = false;
                $('#trademark_country_id_' + modalId).addClass('is-invalid');
                $('#trademark_country_id_' + modalId).next('.select2-container').find('.select2-selection').addClass('is-invalid');
            }
            if (logoFiles === 0) {
                isValid = false;
                $('#trademark_logo_' + modalId).addClass('is-invalid');
            }
        }
        
        if (!isValid) {
            var $stepContent = $modal.find('.wizard-step[data-step="' + step + '"]');
            $stepContent.find('.card-body').first().prepend(
                '<div class="alert alert-danger alert-dismissible fade show mb-3">' +
                '<i class="fas fa-exclamation-circle mr-2"></i>Please fill in all required fields.' +
                '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>' +
                '</div>'
            );
        }
        
        return isValid;
    }
    
    // Next button click
    $(document).on('click', '#nextBtn_' + modalId, function() {
        console.log('Next clicked, step:', currentStep);
        if (validateStep(currentStep)) {
            if (currentStep < totalSteps) {
                currentStep++;
                updateWizardUI();
                // Re-init Select2 for newly visible elements
                setTimeout(initSelect2InModal, 100);
            }
        }
    });
    
    // Previous button click
    $(document).on('click', '#prevBtn_' + modalId, function() {
        if (currentStep > 1) {
            currentStep--;
            updateWizardUI();
        }
    });
    
    // Flag to prevent duplicate submissions
    var isSubmitting = false;
    
    // Save Trademark button click - AJAX submission
    $(document).off('click', '#saveTrademarkBtn_' + modalId).on('click', '#saveTrademarkBtn_' + modalId, function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        console.log('Save Trademark clicked');
        
        // Prevent duplicate submissions
        if (isSubmitting) {
            console.log('Already submitting, ignoring click');
            return false;
        }
        
        // Validate step 2 first
        if (!validateStep(2)) {
            return false;
        }
        
        isSubmitting = true;
        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Creating...');
        
        // Create FormData from the form
        var formData = new FormData($('#' + formId)[0]);
        
        // Helper function to show messages (uses toastr if available, alert as fallback)
        function showSuccess(msg) {
            if (typeof toastr !== 'undefined') {
                toastr.success(msg);
            } else {
                alert('Success: ' + msg);
            }
        }
        
        function showError(msg) {
            if (typeof toastr !== 'undefined') {
                toastr.error(msg);
            } else {
                alert('Error: ' + msg);
            }
        }
        
        // Submit via AJAX
        $.ajax({
            url: $('#' + formId).attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            timeout: 60000, // 60 second timeout
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function(response) {
                console.log('Trademark creation response:', response);
                if (response && response.success) {
                    // Reset state so button is not stuck if reload is slow
                    isSubmitting = false;
                    $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Create Trademark');
                    // Show success message
                    showSuccess(response.message || 'Trademark created successfully!');
                    // Close modal
                    $('#' + modalId).modal('hide');
                    // Reload page to show the new trademark
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showError(response.message || 'Failed to create trademark');
                    $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Create Trademark');
                    isSubmitting = false;
                }
            },
            error: function(xhr, status, error) {
                console.error('Trademark creation error:', status, error, xhr.responseText);
                var errorMsg = 'Failed to create trademark';
                
                // Handle timeout
                if (status === 'timeout') {
                    errorMsg = 'Request timed out. The trademark may have been created - please refresh the page.';
                } else {
                    try {
                        var jsonResponse = xhr.responseJSON || (xhr.responseText ? JSON.parse(xhr.responseText) : null);
                        if (jsonResponse && jsonResponse.message) {
                            errorMsg = jsonResponse.message;
                        }
                        if (jsonResponse && jsonResponse.errors) {
                            var errors = Object.values(jsonResponse.errors).flat();
                            errorMsg += ': ' + errors.join(', ');
                        }
                    } catch(e) {
                        console.error('Error parsing response:', e);
                    }
                }
                showError(errorMsg);
                $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Create Trademark');
                isSubmitting = false;
            },
            complete: function(xhr, status) {
                console.log('AJAX complete, status:', status);
                // If for some reason neither success nor error was triggered properly
                if (status !== 'success' && status !== 'error') {
                    $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Create Trademark');
                    isSubmitting = false;
                }
            }
        });
        
        return false;
    });
    
    // Trademark Logo preview
    $(document).on('change', '#trademark_logo_' + modalId, function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#logoPreview_' + modalId).show().find('img').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        } else {
            $('#logoPreview_' + modalId).hide();
        }
    });
    
    // Client Logo preview
    $(document).on('change', '#new_client_logo_' + modalId, function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#clientLogoPreview_' + modalId).show().find('img').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        } else {
            $('#clientLogoPreview_' + modalId).hide();
        }
    });
    
    // Reset on modal close (including after submit or if user closes while "Creating...")
    $('#' + modalId).on('hidden.bs.modal', function() {
        var $modal = $('#' + modalId);
        currentStep = 1;
        isSubmitting = false;
        // Reset Create Trademark button in case modal was closed during submission
        $('#saveTrademarkBtn_' + modalId).prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Create Trademark');
        // Reset client toggle
        $('#createNewClient_' + modalId).prop('checked', false);
        $('#newClientFields_' + modalId).hide();
        $('#existingClientFields_' + modalId).show();
        
        updateWizardUI();
        $modal.find('.is-invalid').removeClass('is-invalid');
        $modal.find('.alert-danger').remove();
        $modal.find('input[type="text"], input[type="date"], input[type="email"]').val('');
        $modal.find('input[type="file"]').val('');
        $('#logoPreview_' + modalId).hide();
        $('#clientLogoPreview_' + modalId).hide();
        $modal.find('.select2-modal').each(function() {
            $(this).val('').trigger('change.select2');
        });
    });
    
    // Remove invalid state on input
    $(document).on('input change', '#' + modalId + ' input, #' + modalId + ' select', function() {
        $(this).removeClass('is-invalid');
        $(this).next('.select2-container').find('.select2-selection').removeClass('is-invalid');
        $(this).closest('.card-body').find('.alert-danger').remove();
    });
});
</script>
