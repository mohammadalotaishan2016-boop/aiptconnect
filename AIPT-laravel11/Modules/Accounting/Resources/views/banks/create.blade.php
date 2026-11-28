@extends('accounting::layouts.app')

@section('title', isset($bank) ? 'Edit Bank' : 'Create Bank')

@section('content')
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ isset($bank) ? route('accounting.banks.update', $bank) : route('accounting.banks.store') }}">
            @csrf
            @if(isset($bank)) @method('PUT') @endif

            <div class="row g-3">
                {{-- Name --}}
                <div class="col-md-6">
                    <label class="form-label">Bank Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $bank->name ?? '') }}">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Country --}}
                <div class="col-md-6">
                    <label class="form-label">Country</label>
                    <select name="country_id" class="form-select @error('country_id') is-invalid @enderror">
                        <option value="">— Select Country —</option>
                        @foreach($countries as $country)
                            <option value="{{ $country->id }}"
                                {{ old('country_id', $bank->country_id ?? '') == $country->id ? 'selected' : '' }}>
                                {{ $country->country_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('country_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Swift Code --}}
                <div class="col-md-6">
                    <label class="form-label">Swift Code</label>
                    <input type="text" name="swift_code" class="form-control @error('swift_code') is-invalid @enderror"
                           value="{{ old('swift_code', $bank->swift_code ?? '') }}" maxlength="11">
                    @error('swift_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Currency --}}
                <div class="col-md-6">
                    <label class="form-label">Currency <span class="text-danger">*</span></label>
                    <input type="text" name="currency" class="form-control @error('currency') is-invalid @enderror"
                           value="{{ old('currency', $bank->currency ?? 'USD') }}" maxlength="3">
                    @error('currency') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Notes --}}
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="3">{{ old('notes', $bank->notes ?? '') }}</textarea>
                    @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Is Active --}}
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $bank->is_active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label">Active</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>{{ isset($bank) ? 'Update' : 'Create' }}
                </button>
                <a href="{{ route('accounting.banks.index') }}" class="btn btn-secondary ms-2">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection