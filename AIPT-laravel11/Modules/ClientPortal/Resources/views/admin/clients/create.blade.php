@extends('clientportal::layouts.admin-master')

@section('title', 'Create Portal Client')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title mb-2">
                        <i class="fas fa-user-plus me-2 text-primary"></i>
                        Create New Portal Client
                    </h2>
                    <p class="text-muted mb-0">Create a new client account and grant department access</p>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('admin.client-portal.clients.store') }}" method="POST">
        @csrf

        <div class="row g-4">
            <!-- Account Information -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user me-2"></i>Account Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" name="username" class="form-control @error('username') is-invalid @enderror" 
                                       value="{{ old('username') }}" required>
                                @error('username')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" 
                                       value="{{ old('email') }}" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Minimum 8 characters</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="1" selected>Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Company Name</label>
                                <input type="text" name="company_name" class="form-control" value="{{ old('company_name') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Contact Person <span class="text-danger">*</span></label>
                                <input type="text" name="contact_person" class="form-control @error('contact_person') is-invalid @enderror" 
                                       value="{{ old('contact_person') }}" required>
                                @error('contact_person')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" 
                                       placeholder="+1234567890">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">WhatsApp Number</label>
                                <input type="text" name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number') }}" 
                                       placeholder="+1234567890">
                                <small class="text-muted">Format: +countrycode number (e.g., +971501234567)</small>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">WhatsApp Custom URL (Optional)</label>
                                <input type="url" name="whatsapp_url" class="form-control @error('whatsapp_url') is-invalid @enderror" 
                                       value="{{ old('whatsapp_url') }}" 
                                       placeholder="https://wa.me/1234567890?text=Hello">
                                <small class="text-muted">If provided, this URL will be used instead of the number. Generate custom links at <a href="https://wa.me" target="_blank">wa.me</a></small>
                                @error('whatsapp_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="whatsapp_enabled" id="whatsapp_enabled" checked>
                                    <label class="form-check-label" for="whatsapp_enabled">
                                        <i class="fab fa-whatsapp text-success me-2"></i>
                                        Enable WhatsApp Button in Client Portal
                                    </label>
                                </div>
                                <small class="text-muted">When enabled, clients will see a floating WhatsApp button to contact support</small>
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
                        <!-- Trademark Access -->
                        <div class="mb-4">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="trademark_access" name="trademark_access">
                                <label class="form-check-label fw-bold" for="trademark_access">
                                    <i class="fas fa-trademark text-primary"></i> Trademark Access
                                </label>
                            </div>
                            <select name="trademark_client_ids[]" class="form-select" multiple size="3">
                                @foreach($trademarkClients as $tmClient)
                                    <option value="{{ $tmClient->id }}">{{ $tmClient->client_name }} (ID: {{ $tmClient->id }})</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                        </div>

                        <!-- Patent Access -->
                        <div class="mb-4">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="patent_access" name="patent_access">
                                <label class="form-check-label fw-bold" for="patent_access">
                                    <i class="fas fa-lightbulb text-success"></i> Patent Access
                                </label>
                            </div>
                            <select name="patent_client_ids[]" class="form-select" multiple size="3">
                                @foreach($patentClients as $ptClient)
                                    <option value="{{ $ptClient->id }}">{{ $ptClient->client_name }} (ID: {{ $ptClient->id }})</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                        </div>

                        <!-- Litigation Access -->
                        <div class="mb-3">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="litigation_access" name="litigation_access">
                                <label class="form-check-label fw-bold" for="litigation_access">
                                    <i class="fas fa-gavel text-warning"></i> Litigation Access
                                </label>
                            </div>
                            <select name="litigation_client_ids[]" class="form-select" multiple size="3">
                                @foreach($litigationClients as $liClient)
                                    <option value="{{ $liClient->id }}">{{ $liClient->client_name }} (ID: {{ $liClient->id }})</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                        </div>

                        <!-- Accounting Access -->
                        <div class="mb-3">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="accounting_access" name="accounting_access">
                                <label class="form-check-label fw-bold" for="accounting_access">
                                    <i class="fas fa-file-invoice-dollar text-primary"></i> Accounting Access
                                </label>
                            </div>
                            <select name="accounting_client_ids[]" class="form-select" multiple size="3">
                                @foreach($accountingClients as $accClient)
                                    <option value="{{ $accClient->id }}">
                                        {{ $accClient->name }}{{ $accClient->reference ? ' (' . $accClient->reference . ')' : '' }} (ID: {{ $accClient->id }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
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
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i>Create Portal Client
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

