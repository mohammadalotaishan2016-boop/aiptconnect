@extends('feemanagement::layouts.master')

@section('title', 'Create Procedure')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-list-ul"></i> Create Procedure</h2>
            <p class="text-muted mb-0">Add a new procedure</p>
        </div>
        <div>
            <a href="{{ route('feemanagement.fee-types.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('feemanagement.fee-types.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select @error('category_id') is-invalid @enderror" 
                                id="category_id" name="category_id" required>
                            <option value="">Select Category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Procedure Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" 
                                   id="name" name="name" value="{{ old('name') }}" required 
                                   placeholder="e.g., Filing Fee, Renewal Fee">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="code" class="form-label">Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('code') is-invalid @enderror" 
                                   id="code" name="code" value="{{ old('code') }}" required 
                                   placeholder="e.g., TM-FILING">
                            @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" name="description" rows="3">{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0">Recurring Fee Settings</h6>
                        </div>
                        <div class="card-body">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="is_recurring" 
                                       name="is_recurring" value="1" {{ old('is_recurring') ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_recurring">
                                    This is a recurring fee
                                </label>
                            </div>

                            <div id="recurring-fields" style="display: none;">
                                <label for="recurring_period_months" class="form-label">Recurring Period (Months)</label>
                                <input type="number" class="form-control @error('recurring_period_months') is-invalid @enderror" 
                                       id="recurring_period_months" name="recurring_period_months" value="{{ old('recurring_period_months') }}" 
                                       min="1" max="120">
                                @error('recurring_period_months')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">e.g., 12 for annual, 120 for 10 years</small>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0">Tax Settings</h6>
                        </div>
                        <div class="card-body">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="is_taxable" 
                                       name="is_taxable" value="1" {{ old('is_taxable', true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_taxable">
                                    This fee is taxable
                                </label>
                            </div>

                            <div id="tax-fields">
                                <label for="tax_percentage" class="form-label">Tax Percentage (%)</label>
                                <input type="number" step="0.01" class="form-control @error('tax_percentage') is-invalid @enderror" 
                                       id="tax_percentage" name="tax_percentage" value="{{ old('tax_percentage', 15.00) }}" 
                                       min="0" max="100">
                                @error('tax_percentage')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="requires_approval" 
                                   name="requires_approval" value="1" {{ old('requires_approval') ? 'checked' : '' }}>
                            <label class="form-check-label" for="requires_approval">
                                Requires approval before activation
                            </label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" 
                                   name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">
                                Active
                            </label>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Create Procedure
                        </button>
                        <a href="{{ route('feemanagement.fee-types.index') }}" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Quick Guide</h5>
            </div>
            <div class="card-body">
                <p class="small mb-2"><strong>Examples:</strong></p>
                <ul class="small mb-0">
                    <li>Trademark Filing Fee</li>
                    <li>Patent Search Fee</li>
                    <li>Renewal Fee</li>
                    <li>Consultation Fee</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('#is_recurring').on('change', function() {
        if ($(this).is(':checked')) {
            $('#recurring-fields').show();
        } else {
            $('#recurring-fields').hide();
        }
    }).trigger('change');

    $('#is_taxable').on('change', function() {
        if ($(this).is(':checked')) {
            $('#tax-fields').show();
        } else {
            $('#tax-fields').hide();
        }
    }).trigger('change');
});
</script>
@endsection
