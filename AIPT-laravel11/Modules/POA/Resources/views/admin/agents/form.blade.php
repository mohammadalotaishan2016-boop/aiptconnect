@extends('poa::layouts.master')
@section('title', $agent->exists ? 'Edit Agent' : 'New Agent')
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center">
    <h2 class="mb-0"><i class="bi bi-person-plus"></i> {{ $agent->exists ? 'Edit Agent' : 'New Agent' }}</h2>
    <a href="{{ route('poa.admin.agents.index') }}" class="btn btn-light rounded-pill">Back to list</a>
</div>

<div class="poa-card p-4">
    <form method="POST" action="{{ $agent->exists ? route('poa.admin.agents.update', $agent->id) : route('poa.admin.agents.store') }}">
        @csrf
        @if($agent->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Name (English) <span class="text-danger">*</span></label>
                <input type="text" name="name_en" class="form-control @error('name_en') is-invalid @enderror"
                       value="{{ old('name_en', $agent->name_en) }}" required>
                @error('name_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Sort Order</label>
                <input type="number" name="sort_order" class="form-control" min="0"
                       value="{{ old('sort_order', $agent->sort_order ?? 0) }}">
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Name (Arabic)</label>
                <input type="text" name="name_ar" class="form-control" dir="rtl"
                       value="{{ old('name_ar', $agent->name_ar) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Civil Record No.</label>
                <input type="text" name="civil_record_no" class="form-control"
                       value="{{ old('civil_record_no', $agent->civil_record_no) }}" placeholder="e.g. 1005593569">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Company Type (English)</label>
                <input type="text" name="company_type_en" class="form-control"
                       value="{{ old('company_type_en', $agent->company_type_en) }}" placeholder="e.g. Saudi Company">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Company Type (Arabic)</label>
                <input type="text" name="company_type_ar" class="form-control" dir="rtl"
                       value="{{ old('company_type_ar', $agent->company_type_ar) }}">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Address (English) <span class="text-danger">*</span></label>
                <textarea name="address_en" class="form-control @error('address_en') is-invalid @enderror" rows="2" required>{{ old('address_en', $agent->address_en) }}</textarea>
                @error('address_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Address (Arabic)</label>
                <textarea name="address_ar" class="form-control" rows="2" dir="rtl">{{ old('address_ar', $agent->address_ar) }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Country</label>
                <select name="country_id" class="form-select select2" data-placeholder="None" data-allow-clear="true">
                    <option value="">— None —</option>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}" {{ old('country_id', $agent->country_id) == $country->id ? 'selected' : '' }}>
                            {{ $country->country_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                           {{ old('is_active', $agent->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Active (visible in POA wizard)</label>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-poa rounded-pill px-4"><i class="bi bi-check-lg"></i> Save Agent</button>
            <a href="{{ route('poa.admin.agents.index') }}" class="btn btn-outline-secondary rounded-pill px-4 ms-2">Cancel</a>
        </div>
    </form>
</div>
@endsection
