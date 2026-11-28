@extends('hr::layouts.app')

@section('title', 'Import & Export Employees')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-file-import"></i>
                        Import & Export Employees
                    </h3>
                    <div class="card-tools">
                        <a href="{{ route('hr.employees.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i>
                            Back to Employees
                        </a>
                    </div>
                </div>
                
                <div class="card-body">
                    <!-- Customize Columns & Order -->
                    <div class="step-section">
                        <div class="step-header mb-3">
                            <h4 class="step-title"><i class="fas fa-columns"></i> Customize Columns & Order</h4>
                            <p class="text-muted">Select and reorder columns for export or import template.</p>
                        </div>
                        <div class="modern-column-card shadow-sm">
                            <div class="column-card-header d-flex justify-content-between align-items-center p-3">
                                <h5 class="mb-0">Column Selection</h5>
                                <div>
                                    <button type="button" class="btn btn-success btn-sm mr-2" id="selectAllColumns"><i class="fas fa-check-double"></i> Select All</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="deselectAllColumns"><i class="fas fa-times"></i> Clear All</button>
                                </div>
                            </div>

                            <div class="column-card-body p-3" style="background: #fff; border-radius: 0 0 15px 15px; max-height: 400px; overflow-y: auto;">
                                <div id="sortableColumns" class="list-group">
                                    @foreach($exportColumns as $key => $label)
                                        <div class="list-group-item column-item d-flex align-items-center justify-content-start" data-column="{{ $key }}">
                                            <span class="drag-handle mr-2"><i class="fas fa-grip-vertical text-muted"></i></span>
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input column-checkbox" id="col_{{ $key }}" value="{{ $key }}" checked>
                                                <label class="custom-control-label" for="col_{{ $key }}">{{ $label }}</label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card-footer">
                    <div class="row">
                        <div class="col-md-12 text-center">
                            <a href="{{ route('hr.employees.import.template') }}" class="btn btn-secondary btn-lg mr-2" id="downloadTemplate">
                                <i class="fas fa-download"></i>
                                Download Template
                            </a>
                            <button type="button" class="btn btn-success btn-lg mr-2" id="importButton">
                                <i class="fas fa-file-import"></i>
                                Import Employees
                            </button>
                            <button type="button" class="btn btn-info btn-lg" id="exportButton">
                                <i class="fas fa-file-export"></i>
                                Export Employees
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- SortableJS -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.14.0/Sortable.min.js"></script>

<script>
$(document).ready(function() {
    // Column selection
    $('#selectAllColumns').on('click', function() {
        $('.column-checkbox').prop('checked', true);
    });

    $('#deselectAllColumns').on('click', function() {
        $('.column-checkbox').prop('checked', false);
    });

    // Sortable columns
    new Sortable(document.getElementById('sortableColumns'), {
        animation: 150,
        handle: '.drag-handle',
    });

    // Export button
    $('#exportButton').on('click', function() {
        let selectedColumns = [];
        $('#sortableColumns .column-item').each(function() {
            if ($(this).find('.column-checkbox').is(':checked')) {
                selectedColumns.push($(this).data('column'));
            }
        });

        if (selectedColumns.length === 0) {
            alert('Please select at least one column to export.');
            return;
        }

        let exportUrl = '{{ route("hr.employees.export") }}?columns=' + selectedColumns.join(',');
        window.location.href = exportUrl;
    });

    // Import button
    $('#importButton').on('click', function() {
        // Create a file input dynamically
        let fileInput = $('<input>').attr({
            type: 'file',
            name: 'import_file',
            accept: '.xlsx, .csv'
        }).on('change', function() {
            if (this.files.length > 0) {
                let formData = new FormData();
                formData.append('import_file', this.files[0]);
                formData.append('_token', '{{ csrf_token() }}');

                $.ajax({
                    url: '{{ route("hr.employees.importStore") }}',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        alert(response.success);
                        window.location.href = '{{ route("hr.employees.index") }}';
                    },
                    error: function(xhr) {
                        let errorMessage = 'An error occurred during import.';
                        if (xhr.responseJSON && xhr.responseJSON.error) {
                            errorMessage = xhr.responseJSON.error;
                        }
                        alert(errorMessage);
                    }
                });
            }
        });

        // Trigger the file input click
        fileInput.click();
    });
});
</script>
@endpush
