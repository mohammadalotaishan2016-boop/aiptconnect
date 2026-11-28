@extends('accounting::layouts.app')

@section('title', 'Edit Client')

@section('header-buttons')
    <a href="{{ route('accounting.clients.show', $client) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Client
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-user-edit me-2"></i>
                    Edit Client: {{ $client->name }}
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('accounting.clients.update', $client) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="reference" class="form-label">Reference *</label>
                                <input type="text" 
                                       class="form-control @error('reference') is-invalid @enderror" 
                                       id="reference" 
                                       name="reference" 
                                       value="{{ old('reference', $client->reference) }}" 
                                       required>
                                <div class="form-text">Unique identifier for the client</div>
                                @error('reference')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" 
                                       class="form-control @error('name') is-invalid @enderror" 
                                       id="name" 
                                       name="name" 
                                       value="{{ old('name', $client->name) }}" 
                                       required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" 
                                       class="form-control @error('email') is-invalid @enderror" 
                                       id="email" 
                                       name="email" 
                                       value="{{ old('email', $client->email) }}">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" 
                                       class="form-control @error('phone') is-invalid @enderror" 
                                       id="phone" 
                                       name="phone" 
                                       value="{{ old('phone', $client->phone) }}">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="country_id" class="form-label">Country</label>
                        <select class="form-select select2 @error('country_id') is-invalid @enderror" 
                                id="country_id" 
                                name="country_id" style="width:100%">
                            <option value="">Select Country</option>
                            @foreach($countries as $country)
                                <option value="{{ $country->id }}" 
                                        {{ old('country_id', $client->country_id) == $country->id ? 'selected' : '' }}>
                                    {{ $country->name ?? $country->country_name ?? $country->id }}
                                </option>
                            @endforeach
                        </select>
                        @error('country_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="client_type" class="form-label">Client type</label>
                        <select class="form-select select2 @error('client_type') is-invalid @enderror" id="client_type" name="client_type" style="width:100%">
                            <option value="corporate" {{ old('client_type', $client->client_type ?? 'corporate') == 'corporate' ? 'selected' : '' }}>Corporate</option>
                            <option value="individual" {{ old('client_type', $client->client_type) == 'individual' ? 'selected' : '' }}>Individual</option>
                            <option value="other" {{ old('client_type', $client->client_type) == 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        <small class="text-muted">Used for fee schedule lookup when creating invoices.</small>
                        @error('client_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="billing_address" class="form-label">Billing Address</label>
                        <textarea class="form-control @error('billing_address') is-invalid @enderror" 
                                  id="billing_address" 
                                  name="billing_address" 
                                  rows="3">{{ old('billing_address', $client->billing_address) }}</textarea>
                        @error('billing_address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="{{ route('accounting.clients.show', $client) }}" class="btn btn-secondary me-md-2">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Client
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Phone number formatting
    const phoneInput = document.getElementById('phone');
    phoneInput.addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        if (value.length > 0) {
            value = value.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
        }
        this.value = value;
    });
    
    // Auto-format existing phone number on load
    if (phoneInput.value) {
        let value = phoneInput.value.replace(/\D/g, '');
        if (value.length > 0) {
            value = value.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
            phoneInput.value = value;
        }
    }
});
</script>
@endsection