@extends('patent::layouts.master')

@section('title', __('Clients'))

@section('content')
<div class="container mt-4">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="fw-bold">{{ __('Clients') }}</h2>

    <div class="d-flex gap-2">
        <button class="btn btn-primary shadow-sm rounded-pill px-4" id="addClientBtn">
            <i class="bi bi-plus-circle"></i> {{ __('Add Client') }}
        </button>

        <a href="{{ route('patent.clients.consolidate') }}" class="btn btn-warning shadow-sm rounded-pill px-4">
            <i class="fas fa-object-group"></i> {{ __('Consolidate Duplicates') }}
        </a>
    </div>
</div>


    <div class="card shadow rounded-4">
        <div class="card-body">
            <table class="table table-hover table-bordered align-middle" id="clientsTable">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>{{ __('Client Name') }}</th>
                        <th>{{ __('Country') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="clientModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form id="clientForm" class="needs-validation" novalidate>
      <div class="modal-content rounded-4 shadow">
        <div class="modal-header border-0">
          <h5 class="modal-title fw-semibold">{{ __('Client Form') }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="client_id">
          <div class="mb-3">
            <label class="form-label">{{ __('Client Name') }}</label>
            <input type="text" name="client_name" id="client_name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">{{ __('Country') }}</label>
            <select name="country_id" id="country_id" class="form-select" required></select>
          </div>
          <div class="mb-3">
            <label class="form-label">{{ __('Client Type') }}</label>
            <select name="type_clients_id" id="type_clients_id" class="form-select" required></select>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button class="btn btn-success px-4 rounded-pill" type="submit">{{ __('Save') }}</button>
          <button class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
        </div>
      </div>
    </form>
  </div>
</div>
<div class="modal fade" id="sendClientEmailModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form id="sendClientEmailForm" enctype="multipart/form-data">
      <div class="modal-content rounded-4 shadow">
        <div class="modal-header border-0">
          <h5 class="modal-title">{{ __('Send Email to Client') }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="client_id" id="email_client_id">

          <div class="mb-3">
            <label class="form-label">{{ __('To') }}</label>
            <input type="email" name="to_email" id="to_email" class="form-control" readonly>
          </div>

          <div class="mb-3">
            <label class="form-label">{{ __('Subject') }}</label>
            <input type="text" name="subject" class="form-control" required>
          </div>

          <div class="mb-3">
            <label class="form-label">{{ __('Message') }}</label>
            <textarea name="message" class="form-control summernote" rows="5" required></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label">{{ __('Attachments') }}</label>
            <input type="file" name="attachments[]" class="form-control" multiple>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="submit" class="btn btn-success">{{ __('Send') }}</button>
        </div>
      </div>
    </form>
  </div>
</div>

@endsection

@push('scripts')
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet"/>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

<script>
$(document).ready(function () {

      $.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});
  
    const modalEl = document.getElementById('clientModal');
    const modal = modalEl ? new bootstrap.Modal(modalEl) : null;

    function loadData() {
        $.get("{{ route('patent.clients.data') }}", function(data) {
            $('#country_id').html(data.countries.map(c => `<option value="${c.id}">${c.name}</option>`).join(''));
            $('#type_clients_id').html(data.clientTypes.map(t => `<option value="${t.id}">${t.type_client_name}</option>`).join(''));

            $('#clientsTable').DataTable({
                destroy: true,
                data: data.clients,
                                dom: 'Bfrtip',
                buttons: ['copy', 'excel', 'pdf', 'print'],
                columns: [
                    { data: 'id' },
                    { data: 'client_name' },
                    { data: 'country_name' },
                    { data: 'type_client_name' },
                    {
                        data: null,
                        render: function (row) {
                            return `
                                <button class="btn btn-sm btn-outline-warning me-1 editBtn" data-id="${row.id}">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger deleteBtn" data-id="${row.id}">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-primary sendEmailBtn" data-id="${row.id}" data-name="${row.client_name}" data-email="${row.email}">
    <i class="bi bi-envelope"></i> Email
</button>`;
                        },
                        orderable: false
                    }
                ]
            });
        });
    }

    loadData();

    $(document).on('click', '#addClientBtn', function () {
        $('#clientForm')[0].reset();
        $('#client_id').val('');
        modal.show();
        setTimeout(() => $('#client_name').trigger('focus'), 300);
    });

    $(document).on('click', '.editBtn', function () {
        let id = $(this).data('id');
        $.get(`/patents/clients/edit/${id}`, function (data) {
            $('#client_id').val(data.id);
            $('#client_name').val(data.client_name);
            $('#country_id').val(data.country_id);
            $('#type_clients_id').val(data.type_clients_id);
            modal.show();
            setTimeout(() => $('#client_name').trigger('focus'), 300);
        });
    });

    $('#clientForm').submit(function (e) {
        e.preventDefault();
        let id = $('#client_id').val();
        let method = id ? 'PUT' : 'POST';
        let url = id ? `/patents/clients/${id}` : `{{ route('patent.clients.store') }}`;

        $.ajax({
            url: url,
            method: method,
            data: $(this).serialize(),
            success: function () {
                modal.hide();
                loadData();
            },
            error: function(xhr) {
                alert("Error: " + xhr.responseText);
            }
        });
    });

    $(document).on('click', '.deleteBtn', function () {
        let id = $(this).data('id');
        if (confirm('Are you sure?')) {
            $.ajax({
                url: `/patent/clients/${id}`,
                method: 'DELETE',
                data: { _token: '{{ csrf_token() }}' },
                success: function () {
                    loadData();
                },
                error: function(xhr) {
                    alert("Delete failed: " + xhr.responseText);
                }
            });
        }
    });
});
$(document).on('click', '.sendEmailBtn', function () {
    $('#email_client_id').val($(this).data('id'));
    $('#to_email').val($(this).data('email'));
    $('#sendClientEmailForm')[0].reset();
    $('#sendClientEmailModal').modal('show');
});

$('#sendClientEmailForm').submit(function (e) {
    e.preventDefault();

    let formData = new FormData(this);
    $.ajax({
        url: '{{ route("patent.clients.sendEmail") }}',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function () {
            $('#sendClientEmailModal').modal('hide');
            alert('Email sent successfully!');
        },
        error: function (xhr) {
            alert("Error: " + xhr.responseText);
        }
    });
});

</script>
@endpush
