@extends('patent::layouts.master')

@section('title', __('Statuse'))

@section('content')
<div class="container mt-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fw-bold">@yield('title')</h2>

        <div class="d-flex gap-2">
            <button class="btn btn-primary shadow-sm rounded-pill px-4" id="addProcedureBtn">
                <i class="bi bi-plus-circle"></i> Add @yield('title')
            </button>

            <a href="{{ route('patent.procedures.consolidate') }}"
               class="btn btn-warning shadow-sm rounded-pill px-4">
                <i class="fas fa-object-group"></i> {{ __('Consolidate Duplicates') }}
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <div class="row mb-3">
        <div class="col-md-4">
            <select id="filter_table_type" class="form-select">
                <option value="">-- All Table Types --</option>
                @foreach($tableTypes as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button id="resetFilters" class="btn btn-outline-secondary w-100">{{ __('Reset') }}</button>
        </div>
    </div>

    <div class="card shadow rounded-4">
        <div class="card-body">
            <table class="table table-bordered align-middle" id="proceduresTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>{{ __('Statuse Name') }}</th>
                        <th>{{ __('Related procedures') }}</th>
                        <th>{{ __('Table Type') }}</th>
                        <th width="120">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal --}}
<div class="modal fade" id="procedureModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="procedureForm">
            <div class="modal-content rounded-4 shadow">
                <div class="modal-header border-0">
                    <h5 class="modal-title">@yield('title') Form</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="procedure_id">

                    <div class="mb-3">
                        <label class="form-label">{{ __('Status Name') }}</label>
                        <input type="text" id="procedure_name"
                               name="procedure_name"
                               class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('Related Method') }}</label>
                        <select name="method_id" id="method_id" class="form-select">
                            <option value="">{{ __('-- Select Method --') }}</option>
                            @foreach($methods as $method)
                                <option value="{{ $method->id }}">
                                    {{ $method->methode_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('Table Type') }}</label>
                        <select name="table_type" id="table_type" class="form-select" required>
                            <option value="">-- Select --</option>
                            <option value="pt_patent_tkts">{{ __('Patents') }}</option>
                            <option value="pt_copyright_tkts">{{ __('Copyrights') }}</option>
                            <option value="pt_utility_model_tkts">{{ __('Utility Models') }}</option>
                            <option value="pt_design_tkts">{{ __('Designs') }}</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button class="btn btn-success rounded-pill px-4">{{ __('Save') }}</button>
                    <button class="btn btn-outline-secondary rounded-pill"
                            data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
$(function () {

    $.ajaxSetup({
        headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')}
    });

    const modal = new bootstrap.Modal('#procedureModal');
    let table;

    function loadProcedures(table_type = '') {
        $.get("{{ route('patent.procedures.data') }}", { table_type }, function (data) {

            if (table) table.destroy();

            table = $('#proceduresTable').DataTable({
                data: data,
                dom: 'Bfrtip',
                buttons: ['copy', 'excel', 'pdf', 'print'],
                columns: [
                    { data: 'id' },
                    { data: 'procedure_name' },
                    { data: 'methode_name', defaultContent: '-' },
                    { data: 'table_type_display' },
                    {
                        data: null,
                        render: row => `
                            <button class="btn btn-sm btn-outline-warning editBtn" data-id="${row.id}">Edit</button>
                            <button class="btn btn-sm btn-outline-danger deleteBtn" data-id="${row.id}">Delete</button>
                        `
                    }
                ]
            });
        });
    }

    loadProcedures();

    $('#filter_table_type').change(function () {
        loadProcedures(this.value);
    });

    $('#resetFilters').click(function () {
        $('#filter_table_type').val('');
        loadProcedures();
    });

    $('#addProcedureBtn').click(function () {
        $('#procedureForm')[0].reset();
        $('#procedure_id').val('');
        modal.show();
    });

    $(document).on('click', '.editBtn', function () {
        $.get(`/patents/procedures/edit/${$(this).data('id')}`, function (data) {
            $('#procedure_id').val(data.id);
            $('#procedure_name').val(data.procedure_name);
            $('#method_id').val(data.method_id);
            $('#table_type').val(data.table_type);
            modal.show();
        });
    });

    $('#procedureForm').submit(function (e) {
        e.preventDefault();

        let id = $('#procedure_id').val();
        let url = id ? `/patents/procedures/${id}` : `{{ route('patent.procedures.store') }}`;
        let method = id ? 'PUT' : 'POST';

        $.ajax({
            url, method,
            data: $(this).serialize(),
            success: function () {
                modal.hide();
                loadProcedures($('#filter_table_type').val());
            }
        });
    });

    $(document).on('click', '.deleteBtn', function () {
        if (!confirm('Are you sure?')) return;

        $.post(`/patents/procedures/${$(this).data('id')}`, {
            _method: 'DELETE'
        }, function () {
            loadProcedures($('#filter_table_type').val());
        });
    });
});
</script>
@endpush
