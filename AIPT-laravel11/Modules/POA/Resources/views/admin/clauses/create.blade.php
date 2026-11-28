@extends('poa::layouts.master')
@section('title', 'Add Clause')
@section('content')

<div class="poa-hero d-flex justify-content-between align-items-center">
    <h2 class="mb-0"><i class="bi bi-plus-lg"></i> Add Clause</h2>
    <a href="{{ route('poa.admin.clauses.index') }}" class="btn btn-light btn-sm">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="poa-card p-4">
    <form action="{{ route('poa.admin.clauses.store') }}" method="POST">
        @csrf

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Clause Key</label>
                <input type="text" name="clause_key" class="form-control"
                       value="{{ old('clause_key') }}" required>
            </div>

            <div class="col-md-3">
                <label class="form-label">Type</label>
                <select name="type_id" class="form-select select2" data-placeholder="Select a type" required>
                    <option value="">Select type...</option>
                    @foreach($types as $type)
                        <option value="{{ $type->id }}" @selected(old('type_id') == $type->id)>
                            {{ $type->name_en }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">Country</label>
                <select name="country_id" class="form-select select2" data-placeholder="All countries" data-allow-clear="true">
                    <option value="">Select country...</option>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}" @selected(old('country_id') == $country->id)>
                            {{ $country->country_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Content (EN)</label>
                <textarea name="content_en" rows="6" class="form-control" required>{{ old('content_en') }}</textarea>
            </div>

            <div class="col-md-6">
                <label class="form-label">Content (AR)</label>
                <textarea name="content_ar" rows="6" class="form-control" dir="rtl" required>{{ old('content_ar') }}</textarea>
            </div>

            <div class="col-md-3">
                <label class="form-label">Sort Order</label>
                <input type="number" name="sort_order" min="0" class="form-control"
                       value="{{ old('sort_order', 0) }}">
            </div>

            <div class="col-md-3 d-flex align-items-center">
                <div class="form-check mt-4">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active"
                           @checked(old('is_active', true))>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> Save
            </button>
            <a href="{{ route('poa.admin.clauses.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection