@extends('accounting::layouts.app')

@section('title', 'Edit Fee Schedule - ' . $service->service_name)

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0">
            <i class="fas fa-edit me-2"></i>
            Edit Fee Schedule: {{ $service->service_name }}
        </h5>
    </div>
    <div class="card-body">
        <form action="{{ route('accounting.services.fees.update', [$service, $fee]) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row">
                <div class="col-12 mb-3">
                    <label for="client_id" class="form-label">Specific client (optional)</label>
                    <select class="form-select select2 @error('client_id') is-invalid @enderror" id="client_id" name="client_id" style="width:100%">
                        <option value="">Any client (use country + client type below)</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}" {{ old('client_id', $fee->client_id) == $c->id ? 'selected' : '' }}>{{ $c->name ?? $c->reference }} ({{ $c->reference }})</option>
                        @endforeach
                    </select>
                    <small class="text-muted">When set, this attorney fee applies only to the selected client.</small>
                    @error('client_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="country_id" class="form-label">Country</label>
                    <select class="form-select select2 @error('country_id') is-invalid @enderror" id="country_id" name="country_id" style="width:100%">
                        <option value="">All countries (global)</option>
                        @foreach($countries as $c)
                            <option value="{{ $c->id }}" {{ old('country_id', $fee->country_id) == $c->id ? 'selected' : '' }}>{{ $c->country_name ?? $c->name ?? $c->code ?? $c->id }}</option>
                        @endforeach
                    </select>
                    @error('country_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="client_type" class="form-label">Client type <span class="text-danger">*</span></label>
                    <select class="form-select @error('client_type') is-invalid @enderror" id="client_type" name="client_type" required>
                        @foreach($clientTypes as $value => $label)
                            <option value="{{ $value }}" {{ old('client_type', $fee->client_type) == $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('client_type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="attorney_fee" class="form-label">Fee (attorney / client-related) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" class="form-control @error('attorney_fee') is-invalid @enderror"
                           id="attorney_fee" name="attorney_fee" value="{{ old('attorney_fee', $fee->attorney_fee) }}" required>
                    @error('attorney_fee')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="currency" class="form-label">Currency <span class="text-danger">*</span></label>
                    <select class="form-select select2 @error('currency') is-invalid @enderror" id="currency" name="currency" style="width:100%" required>
                        <option value="USD" {{ old('currency', $fee->currency) == 'USD' ? 'selected' : '' }}>USD</option>
                        <option value="SAR" {{ old('currency', $fee->currency) == 'SAR' ? 'selected' : '' }}>SAR</option>
                        <option value="EUR" {{ old('currency', $fee->currency) == 'EUR' ? 'selected' : '' }}>EUR</option>
                        <option value="GBP" {{ old('currency', $fee->currency) == 'GBP' ? 'selected' : '' }}>GBP</option>
                        <option value="EGP" {{ old('currency', $fee->currency) == 'EGP' ? 'selected' : '' }}>EGP</option>
                        <option value="AED" {{ old('currency', $fee->currency) == 'AED' ? 'selected' : '' }}>AED</option>
                    </select>
                    @error('currency')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="effective_from" class="form-label">Effective from</label>
                    <input type="date" class="form-control @error('effective_from') is-invalid @enderror"
                           id="effective_from" name="effective_from" value="{{ old('effective_from', $fee->effective_from?->format('Y-m-d')) }}">
                    @error('effective_from')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label for="effective_to" class="form-label">Effective to</label>
                    <input type="date" class="form-control @error('effective_to') is-invalid @enderror"
                           id="effective_to" name="effective_to" value="{{ old('effective_to', $fee->effective_to?->format('Y-m-d')) }}">
                    @error('effective_to')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4 mb-3 d-flex align-items-end">
                    <div class="form-check">
                        <input type="hidden" name="is_default" value="0">
                        <input type="checkbox" class="form-check-input" id="is_default" name="is_default" value="1" {{ old('is_default', $fee->is_default) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_default">Use as fallback default</label>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="notes" class="form-label">Notes</label>
                <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="2">{{ old('notes', $fee->notes) }}</textarea>
                @error('notes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex justify-content-between">
                <a href="{{ route('accounting.services.fees.index', $service) }}" class="btn btn-secondary">
                    <i class="fas fa-times me-2"></i>Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Fee Schedule
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
