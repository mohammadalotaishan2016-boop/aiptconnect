@extends('secretary::layouts.master')

@section('title', 'Category Settings')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0 text-dark">
                        <i class="fas fa-tags text-primary mr-2"></i>
                        Ticket Categories
                    </h1>
                    <p class="text-muted mt-1">Manage ticket categories and their properties</p>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('secretary.dashboard') }}" class="text-decoration-none">
                            <i class="fas fa-home"></i> Dashboard
                        </a></li>
                        <li class="breadcrumb-item active">Categories</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Alert Messages -->
            <div id="alertContainer"></div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3>{{ $categories->count() }}</h3>
                            <p>Total Categories</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-tags"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3>{{ $categories->where('is_active', true)->count() }}</h3>
                            <p>Active Categories</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3>{{ $categories->where('is_active', false)->count() }}</h3>
                            <p>Inactive Categories</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-pause-circle"></i>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-primary">
                        <div class="inner">
                            <h3>{{ $categories->where('color', 'primary')->count() }}</h3>
                            <p>Primary Categories</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list mr-2"></i>
                                Category Management
                            </h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addCategoryModal">
                                    <i class="fas fa-plus"></i> Add New Category
                                </button>
                                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            @if($categories->count() > 0)
                                <div class="row">
                                    @foreach($categories as $category)
                                    <div class="col-lg-4 col-md-6 mb-4">
                                        <div class="card category-card h-100 {{ $category->is_active ? 'border-success' : 'border-secondary' }}">
                                            <div class="card-header d-flex justify-content-between align-items-center">
                                                <h5 class="card-title mb-0">
                                                    <span class="badge badge-{{ $category->color }} mr-2">
                                                        {{ ucfirst($category->color) }}
                                                    </span>
                                                    {{ $category->category_name }}
                                                </h5>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-toggle="dropdown">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <div class="dropdown-menu">
                                                        <a class="dropdown-item edit-category" href="#" 
                                                           data-id="{{ $category->id }}"
                                                           data-name="{{ $category->category_name }}"
                                                           data-description="{{ $category->description }}"
                                                           data-color="{{ $category->color }}"
                                                           data-sort-order="{{ $category->sort_order }}">
                                                            <i class="fas fa-edit text-warning mr-2"></i> Edit
                                                        </a>
                                                        <a class="dropdown-item toggle-status" href="#" 
                                                           data-id="{{ $category->id }}" 
                                                           data-status="{{ $category->is_active }}">
                                                            <i class="fas fa-{{ $category->is_active ? 'pause' : 'play' }} text-{{ $category->is_active ? 'secondary' : 'success' }} mr-2"></i> 
                                                            {{ $category->is_active ? 'Deactivate' : 'Activate' }}
                                                        </a>
                                                        <div class="dropdown-divider"></div>
                                                        <a class="dropdown-item delete-category text-danger" href="#" 
                                                           data-id="{{ $category->id }}" 
                                                           data-name="{{ $category->category_name }}">
                                                            <i class="fas fa-trash mr-2"></i> Delete
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                <p class="card-text text-muted">
                                                    {{ $category->description ?: 'No description provided' }}
                                                </p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">
                                                        <i class="fas fa-sort-numeric-up mr-1"></i>
                                                        Sort Order: {{ $category->sort_order }}
                                                    </small>
                                                    <span class="badge badge-{{ $category->is_active ? 'success' : 'secondary' }}">
                                                        <i class="fas fa-{{ $category->is_active ? 'check' : 'times' }} mr-1"></i>
                                                        {{ $category->is_active ? 'Active' : 'Inactive' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-5">
                                    <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No Categories Found</h4>
                                    <p class="text-muted">Get started by creating your first category.</p>
                                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addCategoryModal">
                                        <i class="fas fa-plus"></i> Create First Category
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Add/Edit Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" role="dialog" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle">
                    <i class="fas fa-plus-circle mr-2"></i>
                    Add New Category
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="categoryForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="categoryName" class="font-weight-bold">
                                    <i class="fas fa-tag text-primary mr-1"></i>
                                    Category Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control form-control-lg" id="categoryName" name="name" 
                                       placeholder="Enter category name" required>
                                <div class="invalid-feedback" id="nameError"></div>
                                <small class="form-text text-muted">This will be displayed on tickets and in the system</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="categoryColor" class="font-weight-bold">
                                    <i class="fas fa-palette text-primary mr-1"></i>
                                    Color <span class="text-danger">*</span>
                                </label>
                                <select class="form-control form-control-lg" id="categoryColor" name="color" required>
                                    <option value="primary">
                                        <i class="fas fa-circle text-primary"></i> Primary
                                    </option>
                                    <option value="secondary">Secondary</option>
                                    <option value="success">Success</option>
                                    <option value="danger">Danger</option>
                                    <option value="warning">Warning</option>
                                    <option value="info">Info</option>
                                    <option value="dark">Dark</option>
                                </select>
                                <div class="invalid-feedback" id="colorError"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoryDescription" class="font-weight-bold">
                            <i class="fas fa-align-left text-primary mr-1"></i>
                            Description
                        </label>
                        <textarea class="form-control" id="categoryDescription" name="description" rows="3" 
                                  placeholder="Enter a description for this category (optional)"></textarea>
                        <div class="invalid-feedback" id="descriptionError"></div>
                        <small class="form-text text-muted">Help users understand what this category is for</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="categorySortOrder" class="font-weight-bold">
                                    <i class="fas fa-sort-numeric-up text-primary mr-1"></i>
                                    Sort Order
                                </label>
                                <input type="number" class="form-control" id="categorySortOrder" name="sort_order" 
                                       min="0" placeholder="Leave empty for auto-assignment">
                                <div class="invalid-feedback" id="sortOrderError"></div>
                                <small class="form-text text-muted">Lower numbers appear first</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">
                                    <i class="fas fa-eye text-primary mr-1"></i>
                                    Preview
                                </label>
                                <div class="border rounded p-3 bg-light">
                                    <span class="badge badge-primary mr-2" id="colorPreview">Primary</span>
                                    <span id="namePreview">Category Name</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" id="saveButton">
                        <i class="fas fa-save mr-1"></i> Save Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1" role="dialog" aria-labelledby="deleteCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteCategoryModalLabel">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    Confirm Deletion
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <div class="mb-4">
                    <i class="fas fa-trash-alt fa-3x text-danger mb-3"></i>
                    <h4>Delete Category?</h4>
                </div>
                <p class="text-muted">Are you sure you want to delete the category:</p>
                <div class="alert alert-warning">
                    <strong id="deleteCategoryName"></strong>
                </div>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <strong>Warning:</strong> This action cannot be undone and may affect existing tickets.
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i> Cancel
                </button>
                <button type="button" class="btn btn-danger" id="confirmDelete">
                    <i class="fas fa-trash mr-1"></i> Delete Category
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.category-card {
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.category-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.category-card.border-success {
    border-left: 4px solid #28a745 !important;
}

.category-card.border-secondary {
    border-left: 4px solid #6c757d !important;
    opacity: 0.8;
}

.small-box {
    transition: all 0.3s ease;
}

.small-box:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.badge {
    font-size: 0.75em;
    padding: 0.5em 0.75em;
}

.dropdown-menu {
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    border: none;
    border-radius: 8px;
}

.dropdown-item {
    padding: 0.5rem 1rem;
    transition: all 0.2s ease;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
    transform: translateX(2px);
}

.modal-content {
    border: none;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.modal-header {
    border-radius: 10px 10px 0 0;
}

.form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
}

.alert {
    border: none;
    border-radius: 8px;
}

#colorPreview {
    transition: all 0.3s ease;
}

#namePreview {
    font-weight: 500;
    color: #495057;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    let isEditMode = false;
    let currentCategoryId = null;

    // Show alert function
    function showAlert(type, message) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        `;
        $('#alertContainer').html(alertHtml);
        
        // Auto-hide after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }

    // Clear validation errors
    function clearErrors() {
        $('.form-control').removeClass('is-invalid');
        $('.invalid-feedback').text('');
    }

    // Display validation errors
    function displayValidationErrors(errors) {
        Object.keys(errors).forEach(function(field) {
            const input = $(`[name="${field}"]`);
            const errorDiv = $(`#${field}Error`);
            
            input.addClass('is-invalid');
            errorDiv.text(errors[field][0]);
        });
    }

    // Reset form
    function resetForm() {
        $('#categoryForm')[0].reset();
        clearErrors();
        isEditMode = false;
        currentCategoryId = null;
        $('#modalTitle').html('<i class="fas fa-plus-circle mr-2"></i>Add New Category');
        $('#saveButton').html('<i class="fas fa-save mr-1"></i> Save Category');
        
        // Reset preview
        $('#colorPreview').removeClass().addClass('badge badge-primary mr-2');
        $('#namePreview').text('Category Name');
    }


    // Edit category - using event delegation
    $(document).on('click', '.edit-category', function(e) {
        e.preventDefault();
        
        const categoryId = $(this).data('id');
        const categoryName = $(this).data('name');
        const categoryDescription = $(this).data('description');
        const categoryColor = $(this).data('color');
        const categorySortOrder = $(this).data('sort-order');

        // Set edit mode
        isEditMode = true;
        currentCategoryId = categoryId;

        // Update modal title and button
        $('#modalTitle').html('<i class="fas fa-edit mr-2"></i>Edit Category');
        $('#saveButton').html('<i class="fas fa-save mr-1"></i> Update Category');
        
        // Clear form first
        $('#categoryForm')[0].reset();
        clearErrors();
        
        // Populate form fields
        $('#categoryName').val(categoryName);
        $('#categoryDescription').val(categoryDescription || '');
        $('#categoryColor').val(categoryColor);
        $('#categorySortOrder').val(categorySortOrder || '');

        // Update preview
        $('#colorPreview').removeClass().addClass('badge badge-' + categoryColor + ' mr-2');
        $('#namePreview').text(categoryName);

        // Show modal
        $('#addCategoryModal').modal('show');
    });

    // Delete category - using event delegation
    $(document).on('click', '.delete-category', function(e) {
        e.preventDefault();
        const categoryId = $(this).data('id');
        const categoryName = $(this).data('name');

        $('#deleteCategoryName').text(categoryName);
        $('#confirmDelete').data('category-id', categoryId);
        $('#deleteCategoryModal').modal('show');
    });


    // Toggle status - using event delegation
    $(document).on('click', '.toggle-status', function(e) {
        e.preventDefault();
        const categoryId = $(this).data('id');
        const currentStatus = $(this).data('status');
        
        setButtonLoading($(this), true);
        
        $.ajax({
            url: '{{ route("secretary.settings.categories.toggle-status", ":id") }}'.replace(':id', categoryId),
            type: 'PATCH',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    showAlert('success', response.message);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('error', response.message);
                }
            },
            error: function() {
                showAlert('error', 'An error occurred while updating the category status.');
            },
            complete: function() {
                $('.toggle-status').each(function() {
                    setButtonLoading($(this), false);
                });
            }
        });
    });

    // Reset form when modal is closed
    $('#addCategoryModal').on('hidden.bs.modal', function() {
        resetForm();
    });

    // Reset form when modal is opened for new category
    $('#addCategoryModal').on('show.bs.modal', function() {
        if (!isEditMode) {
            resetForm();
        }
    });

    // Color preview functionality
    $('#categoryColor, #categoryName').on('change keyup', function() {
        const color = $('#categoryColor').val();
        const name = $('#categoryName').val() || 'Category Name';
        
        $('#colorPreview').removeClass().addClass('badge badge-' + color + ' mr-2');
        $('#namePreview').text(name);
    });

    // Initialize color preview
    $('#categoryColor').trigger('change');

    // Enhanced alert function with better styling
    function showAlert(type, message) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const iconClass = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                <i class="fas ${iconClass} mr-2"></i>
                ${message}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        `;
        $('#alertContainer').html(alertHtml);
        
        // Auto-hide after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }

    // Add loading states to buttons
    function setButtonLoading(button, loading = true) {
        if (loading) {
            button.prop('disabled', true);
            const originalText = button.html();
            button.data('original-text', originalText);
            button.html('<i class="fas fa-spinner fa-spin mr-1"></i> Processing...');
        } else {
            button.prop('disabled', false);
            button.html(button.data('original-text'));
        }
    }

    // Form submission handler
    $('#categoryForm').on('submit', function(e) {
        e.preventDefault();
        
        // Get form data
        const formData = {
            name: $('#categoryName').val(),
            description: $('#categoryDescription').val(),
            color: $('#categoryColor').val(),
            sort_order: $('#categorySortOrder').val() || null,
            _token: $('meta[name="csrf-token"]').attr('content')
        };

        // Determine URL and method
        let url, method;
        if (isEditMode) {
            url = '{{ route("secretary.settings.categories.update", ":id") }}'.replace(':id', currentCategoryId);
            method = 'PUT';
            formData._method = 'PUT';
        } else {
            url = '{{ route("secretary.settings.categories.store") }}';
            method = 'POST';
        }

        // Clear previous errors
        clearErrors();
        
        // Show loading state
        setButtonLoading($('#saveButton'), true);

        // Make AJAX request
        $.ajax({
            url: url,
            type: method,
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showAlert('success', response.message);
                    $('#addCategoryModal').modal('hide');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('error', response.message);
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    displayValidationErrors(errors);
                } else {
                    showAlert('error', 'An error occurred while saving the category.');
                }
            },
            complete: function() {
                setButtonLoading($('#saveButton'), false);
            }
        });
    });

    // Enhanced delete confirmation
    $('#confirmDelete').on('click', function() {
        const categoryId = $(this).data('category-id');
        
        setButtonLoading($(this), true);
        
        $.ajax({
            url: '{{ route("secretary.settings.categories.destroy", ":id") }}'.replace(':id', categoryId),
            type: 'DELETE',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    showAlert('success', response.message);
                    $('#deleteCategoryModal').modal('hide');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert('error', response.message);
                }
            },
            error: function(xhr) {
                if (xhr.status === 409) {
                    showAlert('error', 'Cannot delete category because it is associated with existing tickets.');
                } else {
                    showAlert('error', 'An error occurred while deleting the category.');
                }
            },
            complete: function() {
                setButtonLoading($('#confirmDelete'), false);
            }
        });
    });

});
</script>
@endpush