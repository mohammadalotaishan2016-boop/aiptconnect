@extends('patent::layouts.master')

@section('title', __('Country Deadlines'))

@section('content')
<div class="container mt-4">
    <h2 class="fw-bold mb-3">{{ __('Country Deadlines') }}</h2>

    <div class="row mb-3">
        <div class="col-md-3">
            <select id="filter_country" class="form-select">
                <option value="">{{ __('-- All Countries --') }}</option>
                @foreach($countries as $country)
                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select id="filter_status" class="form-select">
                <option value="">-- All Procedures --</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->id }}">{{ $status->methode_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select id="filter_table" class="form-select">
                <option value="">-- All Tables --</option>
                <option value="pt_patent_tkts">{{ __('Patents') }}</option>
                <option value="pt_copyright_tkts">{{ __('Copyrights') }}</option>
                <option value="pt_utility_model_tkts">{{ __('Utility Models') }}</option>
                <option value="pt_design_tkts">{{ __('Designs') }}</option>
            </select>
        </div>
        <div class="col-md-3">
            <button id="resetFilters" class="btn btn-secondary w-100">{{ __('Reset Filters') }}</button>
        </div>
    </div>

    <div class="card shadow rounded-4">
        <div class="card-body">
            <table class="table table-hover table-bordered align-middle" id="deadlinesTable">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Country') }}</th>
                        <th>{{ __('Procedure') }}</th>
                        <th>{{ __('Table') }}</th>
                        <th>{{ __('Deadline') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="editDeadlineModal" tabindex="-1">
  <div class="modal-dialog">
    <form id="editDeadlineForm">
      <div class="modal-content rounded-4 shadow">
        <div class="modal-header border-0">
          <h5 class="modal-title">{{ __('Edit Deadline') }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-info d-flex justify-content-between align-items-center small" id="editBanner">
            <span><strong>{{ __('Country:') }}</strong> <span id="banner_country"></span></span>
            <span><strong>{{ __('Status:') }}</strong> <span id="banner_status"></span></span>
            <span><strong>Table:</strong> <span id="banner_table"></span></span>
          </div>

          <input type="hidden" id="edit_id">
          <div class="mb-3">
            <label class="form-label">{{ __('Deadline Value') }}</label>
            <input type="text" class="form-control" id="deadline_value" required>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="submit" class="btn btn-success px-4 rounded-pill">{{ __('Save') }}</button>
          <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
        </div>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

<script>
$(document).ready(function () {
    const modal = new bootstrap.Modal(document.getElementById('editDeadlineModal'));
    let table;

    function loadDeadlines(country_id = '', status_id = '', table_type = '') {
        $.get("{{ route('patent.country_deadlines.data') }}", {
            country_id,
            status_id,
            table_type
        }, function(data) {
            if (table) table.destroy();
            table = $('#deadlinesTable').DataTable({
                data: data,
                        dom: 'Bfrtip',
                buttons: ['copy', 'excel', 'pdf', 'print'],
                columns: [
                    { data: 'country_name' },
                    { data: 'methode_name' },
                    { data: 'table_type_display' },
                    { data: 'deadline_value' },
                    {
                        data: null,
                        render: function(row) {
                            return `
                                <button class="btn btn-sm btn-outline-primary editBtn" 
                                  data-id="${row.id}" 
                                  data-value="${row.deadline_value}" 
                                  data-country="${row.country_name}"
                                  data-status="${row.methode_name}"
                                  data-table="${row.table_type_display}">
                                  <i class="bi bi-pencil"></i> Edit
                                </button>`;
                        },
                        orderable: false
                    }
                ]
            });
        });
    }

    loadDeadlines();

    $('#filter_country, #filter_status, #filter_table').on('change', function () {
        const country = $('#filter_country').val();
        const status = $('#filter_status').val();
        const table = $('#filter_table').val();
        loadDeadlines(country, status, table);
    });

    $('#resetFilters').click(function () {
        $('#filter_country, #filter_status, #filter_table').val('');
        loadDeadlines();
    });

    $(document).on('click', '.editBtn', function () {
        $('#edit_id').val($(this).data('id'));
        $('#deadline_value').val($(this).data('value'));

        $('#banner_country').text($(this).data('country'));
        $('#banner_status').text($(this).data('status'));
        $('#banner_table').text($(this).data('table'));

        modal.show();
    });

    $('#editDeadlineForm').submit(function (e) {
        e.preventDefault();
        const id = $('#edit_id').val();
        const value = $('#deadline_value').val();

        $.post("{{ route('patent.country_deadlines.update') }}", {
            _token: '{{ csrf_token() }}',
            id: id,
            deadline_value: value
        }, function () {
            modal.hide();
            loadDeadlines();
        }).fail(function (xhr) {
            alert("Update failed: " + xhr.responseText);
        });
    });
});
</script>
@endpush
