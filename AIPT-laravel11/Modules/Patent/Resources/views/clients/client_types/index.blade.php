@extends('patent::layouts.master')
@section('title', __('Client Types'))

@section('content')
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold text-primary">{{ __('Client Types') }}</h3>
        <button class="btn btn-success shadow" data-bs-toggle="modal" data-bs-target="#typeModal" onclick="openAddModal()">+ Add Type</button>
    </div>

    <!-- Search -->
    <div class="mb-3">
        <input type="text" id="typeSearch" class="form-control shadow-sm" placeholder="🔍 Search type name...">
    </div>

    <!-- Table -->
    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle text-center" id="typesTable">
            <thead class="table-primary">
                <tr>
                    <th>#</th>
                    <th>{{ __('Type Name') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($types as $index => $type)
                <tr id="row-{{ $type->id }}">
                    <td>{{ $index + 1 }}</td>
                    <td class="type-name">{{ $type->type_client_name }}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" onclick="openEditModal({{ $type->id }}, '{{ $type->type_client_name }}')">
                            <i class="bi bi-pencil-square"></i> {{ __('Edit') }}
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteType({{ $type->id }})">
                            <i class="bi bi-trash"></i> {{ __('Delete') }}
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="typeModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="typeForm" class="modal-content">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle">{{ __('Add Client Type') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="type_id">
                <div class="form-group mb-3">
                    <label for="type_client_name" class="form-label">{{ __('Type Name') }}</label>
                    <input type="text" name="type_client_name" id="type_client_name" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-success">{{ __('Save') }}</button>
                <button class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const modal = new bootstrap.Modal(document.getElementById('typeModal'));
    const form = document.getElementById("typeForm");

    window.openAddModal = function () {
        document.getElementById("modalTitle").innerText = "Add Client Type";
        form.reset();
        document.getElementById("type_id").value = "";
        modal.show();
    };

    window.openEditModal = function (id, name) {
        document.getElementById("modalTitle").innerText = "Edit Client Type";
        document.getElementById("type_id").value = id;
        document.getElementById("type_client_name").value = name;
        modal.show();
    };

    window.deleteType = function (id) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This will be permanently deleted!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/patents/client-types/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                }).then(response => {
                    if (response.ok) {
                        document.getElementById(`row-${id}`).remove();
                        Swal.fire('Deleted!', 'Type has been deleted.', 'success');
                    }
                });
            }
        });
    };

    // 🟩 حفظ النوع (إضافة أو تعديل)
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const id = document.getElementById("type_id").value;
        const name = document.getElementById("type_client_name").value;

        const url = id ? `/patents/client-types/${id}` : `/patents/client-types`;
        const method = id ? 'PUT' : 'POST';

        fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ type_client_name: name })
        })
        .then(response => response.json())
        .then(data => {
            modal.hide();
            Swal.fire('Saved!', data.message || 'Client type saved successfully.', 'success')
                .then(() => location.reload());
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error', 'Something went wrong.', 'error');
        });
    });

    // 🟩 بحث حي
    const searchInput = document.getElementById("typeSearch");
    if (searchInput) {
        searchInput.addEventListener("keyup", function () {
            const val = this.value.toLowerCase();
            document.querySelectorAll("#typesTable tbody tr").forEach(row => {
                const text = row.querySelector(".type-name").innerText.toLowerCase();
                row.style.display = text.includes(val) ? "" : "none";
            });
        });
    }
});
</script>
@endpush

