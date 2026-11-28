@extends('clientportal::layouts.admin-master')

@section('title', 'Edit Portal Client')

@section('styles')
<link href="{{ asset('plugins/select2/css/select2.min.css') }}" rel="stylesheet">
@endsection

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title mb-2">
                        <i class="fas fa-edit me-2 text-warning"></i>
                        Edit Portal Client
                    </h2>
                    <p class="text-muted mb-0">Update client account and department access</p>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('admin.client-portal.clients.update', $client->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <!-- Account Information -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-warning text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user me-2"></i>Account Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control @error('username') is-invalid @enderror" 
                                       value="{{ old('username', $client->username) }}" required>
                                @error('username')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" 
                                       value="{{ old('email', $client->email) }}" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">New Password (leave blank to keep current)</label>
                                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror">
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Minimum 8 characters</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="1" {{ $client->status ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ !$client->status ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Company Name</label>
                                <input type="text" name="company_name" class="form-control" 
                                       value="{{ old('company_name', $client->company_name) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Contact Person <span class="text-danger">*</span></label>
                                <input type="text" name="contact_person" class="form-control @error('contact_person') is-invalid @enderror" 
                                       value="{{ old('contact_person', $client->contact_person) }}" required>
                                @error('contact_person')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" 
                                       value="{{ old('phone', $client->phone) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">WhatsApp Number</label>
                                <input type="text" name="whatsapp_number" class="form-control" 
                                       value="{{ old('whatsapp_number', $client->whatsapp_number) }}" 
                                       placeholder="+971501234567">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">WhatsApp Custom URL</label>
                                <input type="url" name="whatsapp_url" class="form-control" 
                                       value="{{ old('whatsapp_url', $client->whatsapp_url) }}" 
                                       placeholder="https://wa.me/971501234567?text=Hello">
                                <small class="text-muted">Optional custom WhatsApp link</small>
                            </div>

                            <div class="col-md-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="whatsapp_enabled" 
                                           id="whatsapp_enabled" {{ $client->whatsapp_enabled ? 'checked' : '' }}>
                                    <label class="form-check-label" for="whatsapp_enabled">
                                        <i class="fab fa-whatsapp text-success me-2"></i>
                                        Enable WhatsApp Button in Client Portal
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Department Access -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-key me-2"></i>Department Access
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">Pick at least one client in a list. The switch follows that selection. A department with no client selected stays hidden in the portal.</p>
                        <!-- Current Access Display -->
                        <div class="alert alert-info mb-3">
                            <strong>Current Access:</strong>
                            <ul class="mb-0 mt-2">
                                @foreach($currentAccess as $access)
                                    <li>
                                        {{ ucfirst($access->department) }} 
                                        (Client ID: {{ $access->department_client_id }})
                                        <span class="badge bg-{{ $access->has_access ? 'success' : 'danger' }}">
                                            {{ $access->has_access ? 'Active' : 'Revoked' }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <!-- Trademark Access -->
                        <div class="mb-4">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="trademark_access" name="trademark_access"
                                       {{ $currentAccess->where('department', 'trademark')->count() ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="trademark_access">
                                    <i class="fas fa-trademark text-primary"></i> Trademark Access
                                </label>
                            </div>
                            <select name="trademark_client_ids[]" class="form-select select2-access" multiple data-placeholder="Select trademark clients...">
                                @foreach($trademarkClients as $tmClient)
                                    <option value="{{ $tmClient->id }}" 
                                        {{ $currentAccess->where('department', 'trademark')->where('department_client_id', $tmClient->id)->count() ? 'selected' : '' }}>
                                        {{ $tmClient->client_name }} (ID: {{ $tmClient->id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Patent Access -->
                        <div class="mb-4">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="patent_access" name="patent_access"
                                       {{ $currentAccess->where('department', 'patent')->count() ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="patent_access">
                                    <i class="fas fa-lightbulb text-success"></i> Patent Access
                                </label>
                            </div>
                            <select name="patent_client_ids[]" class="form-select select2-access" multiple data-placeholder="Select patent clients...">
                                @foreach($patentClients as $ptClient)
                                    <option value="{{ $ptClient->id }}"
                                        {{ $currentAccess->where('department', 'patent')->where('department_client_id', $ptClient->id)->count() ? 'selected' : '' }}>
                                        {{ $ptClient->client_name }} (ID: {{ $ptClient->id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Litigation Access -->
                        <div class="mb-3">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="litigation_access" name="litigation_access"
                                       {{ $currentAccess->where('department', 'litigation')->count() ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="litigation_access">
                                    <i class="fas fa-gavel text-warning"></i> Litigation Access
                                </label>
                            </div>
                            <select name="litigation_client_ids[]" class="form-select select2-access" multiple data-placeholder="Select litigation clients...">
                                @foreach($litigationClients as $liClient)
                                    <option value="{{ $liClient->id }}"
                                        {{ $currentAccess->where('department', 'litigation')->where('department_client_id', $liClient->id)->count() ? 'selected' : '' }}>
                                        {{ $liClient->client_name }} (ID: {{ $liClient->id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Accounting Access -->
                        <div class="mb-3">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="accounting_access" name="accounting_access"
                                       {{ $currentAccess->where('department', 'accounting')->count() ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="accounting_access">
                                    <i class="fas fa-file-invoice-dollar text-primary"></i> Accounting Access
                                </label>
                            </div>
                            <select name="accounting_client_ids[]" class="form-select select2-access" multiple data-placeholder="Select accounting clients...">
                                @foreach($accountingClients as $accClient)
                                    <option value="{{ $accClient->id }}"
                                        {{ $currentAccess->where('department', 'accounting')->where('department_client_id', $accClient->id)->count() ? 'selected' : '' }}>
                                        {{ $accClient->name }}{{ $accClient->reference ? ' (' . $accClient->reference . ')' : '' }} (ID: {{ $accClient->id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <button type="submit" class="btn btn-warning btn-lg">
                            <i class="fas fa-save me-2"></i>Update Client
                        </button>
                        <a href="{{ route('admin.client-portal.clients.index') }}" class="btn btn-secondary btn-lg ms-2">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
<script>
$(document).ready(function() {
    function accessBox($select) {
        return $select.closest('.mb-3, .mb-4').find('input[type="checkbox"][name$="_access"]');
    }

    $('.select2-access').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: function() {
            return $(this).data('placeholder') || 'Select clients...';
        },
        allowClear: true
    }).on('change', function() {
        var $select = $(this);
        if (($select.val() || []).length) {
            accessBox($select).prop('checked', true);
        }
    });

    $('form').on('submit', function() {
        $('.select2-access').each(function() {
            var $select = $(this);
            if (!accessBox($select).is(':checked')) {
                $select.val(null).trigger('change');
            }
        });
    });
});
</script>
@endsection
