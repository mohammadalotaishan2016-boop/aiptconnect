@extends('patent::layouts.master')

@section('title', __('Edit Official Fee Rule'))

@section('content')
<div class="container-fluid mt-4">
    <div class="card shadow">
        <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-edit me-2"></i>{{ __('Edit Official Fee Rule') }}
            </h4>
            <div class="d-flex gap-2">
                <a href="{{ route('patent.official-fees.tutorial') }}" class="btn btn-outline-dark btn-sm">
                    <i class="fas fa-graduation-cap me-1"></i> دليل
                </a>
                <a href="{{ route('patent.official-fees.index') }}" class="btn btn-dark btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>{{ __('Back to List') }}
                </a>
            </div>
        </div>

        <div class="card-body">
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <form action="{{ route('patent.official-fees.update', $rule->id) }}" method="POST" class="official-fee-form">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="country_id" class="form-label">{{ __('Country') }} <span class="text-danger">*</span></label>
                        <select name="country_id" id="country_id" class="form-select @error('country_id') is-invalid @enderror" required>
                            <option value="">{{ __('-- Select Country --') }}</option>
                            @foreach($countries as $country)
                                <option value="{{ $country->id }}" {{ old('country_id', $rule->country_id) == $country->id ? 'selected' : '' }}>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('country_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="applicant_type" class="form-label">{{ __('Applicant Type') }} <span class="text-danger">*</span></label>
                        <select name="applicant_type" id="applicant_type" class="form-select @error('applicant_type') is-invalid @enderror" required>
                            <option value="">{{ __('-- Select Type --') }}</option>
                            @foreach($applicantTypes as $key => $label)
                                <option value="{{ $key }}" {{ old('applicant_type', $rule->applicant_type) == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('applicant_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="fee_year" class="form-label">{{ __('Fee Year') }} <span class="text-danger">*</span></label>
                        <select name="fee_year" id="fee_year" class="form-select @error('fee_year') is-invalid @enderror" required>
                            <option value="">-- Select Year --</option>
                            @foreach($years as $year)
                                <option value="{{ $year }}" {{ old('fee_year', $rule->fee_year) == $year ? 'selected' : '' }}>
                                    Year {{ $year }}
                                </option>
                            @endforeach
                        </select>
                        @error('fee_year')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="currency" class="form-label">{{ __('Currency') }} <span class="text-danger">*</span></label>
                        <select name="currency" id="currency" class="form-select @error('currency') is-invalid @enderror" required>
                            @foreach($currencies as $code => $name)
                                <option value="{{ $code }}" {{ old('currency', $rule->currency) == $code ? 'selected' : '' }}>
                                    {{ $code }} — {{ $name }}
                                </option>
                            @endforeach
                        </select>
                        @error('currency')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="status" class="form-label">{{ __('Status') }} <span class="text-danger">*</span></label>
                        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" {{ old('status', $rule->status) == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="official_fee" class="form-label">{{ __('Official Fee Amount') }} <span class="text-danger">*</span></label>
                        <input type="number" name="official_fee" id="official_fee" 
                               class="form-control @error('official_fee') is-invalid @enderror" 
                               step="0.01" min="0" value="{{ old('official_fee', $rule->official_fee) }}" required>
                        @error('official_fee')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="notes" class="form-label">{{ __('Notes') }}</label>
                        <textarea name="notes" id="notes" rows="1" 
                                  class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $rule->notes) }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                @include('patent::official_fees.partials.due_date_rules_form')

                @include('patent::official_fees.partials.penalty_rules_form')

                <div class="mt-4">
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save me-1"></i>{{ __('Update Rule') }}
                    </button>
                    <a href="{{ route('patent.official-fees.index') }}" class="btn btn-secondary">
                        <i class="fas fa-times me-1"></i>{{ __('Cancel') }}
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@include('patent::official_fees.partials.select2_init')

