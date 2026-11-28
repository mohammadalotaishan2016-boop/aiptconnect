@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.profile_settings'))

@section('content')
<div class="container-fluid animate__animated animate__fadeIn">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-body p-4">
                    <h2 class="fw-bold mb-2">
                        <i class="fas fa-user-cog me-2" style="background: var(--primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i>
                        {{ __('clientportal::portal.profile_settings') }}
                    </h2>
                    <p class="text-muted mb-0">{{ __('clientportal::portal.profile_intro') }}</p>
                    @unless($client->hasPoaProfile())
                        <div class="alert alert-warning mt-3 mb-0">
                            {{ __('clientportal::portal.profile_first_poa') }}
                            <a href="{{ route('client.guide') }}" class="alert-link">{{ __('clientportal::guide.read_guide') }}</a>
                        </div>
                    @endunless
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Profile Information -->
        <div class="col-lg-8">
            <div class="card-custom">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>{{ __('clientportal::portal.profile_information') }}</h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('client.profile.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        @if($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('clientportal::portal.username') }}</label>
                                <input type="text" class="form-control" value="{{ $client->username }}" disabled>
                                <small class="text-muted">{{ __('clientportal::portal.username_locked') }}</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('clientportal::portal.email') }}</label>
                                <input type="email" class="form-control" value="{{ $client->email }}" disabled>
                                <small class="text-muted">{{ __('clientportal::portal.email_locked') }}</small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('clientportal::portal.company_name') }}</label>
                                <input type="text" name="company_name" class="form-control" 
                                       value="{{ old('company_name', $client->company_name) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('clientportal::portal.contact_person') }}</label>
                                <input type="text" name="contact_person" class="form-control" 
                                       value="{{ old('contact_person', $client->contact_person) }}" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('clientportal::portal.phone') }}</label>
                                <input type="text" name="phone" class="form-control" 
                                       value="{{ old('phone', $client->phone) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('clientportal::portal.country') }}</label>
                                <input type="text" name="country" class="form-control" 
                                       value="{{ old('country', $client->country) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('clientportal::portal.city') }}</label>
                                <input type="text" name="city" class="form-control" 
                                       value="{{ old('city', $client->city) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('clientportal::portal.language') }}</label>
                                <select name="language" class="form-select">
                                    @foreach(\Modules\ClientPortal\Support\WorldLanguages::all() as $code => $language)
                                        <option value="{{ $code }}" @selected(old('language', $client->language) === $code)>
                                            {{ $language['native'] === $language['en'] ? $language['en'] : $language['native'].' — '.$language['en'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">{{ __('clientportal::portal.interface_note') }}</small>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">{{ __('clientportal::portal.address') }}</label>
                                <textarea name="address" class="form-control" rows="3">{{ old('address', $client->address) }}</textarea>
                            </div>

                            <div class="col-12">
                                <hr>
                                <h6 class="fw-bold mb-1">{{ __('clientportal::portal.poa_details') }}</h6>
                                <p class="text-muted small mb-0">{{ __('clientportal::portal.poa_details_help') }}</p>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="applicantName">{{ __('clientportal::portal.applicant_name') }}</label>
                                <input type="text" name="applicant_name" id="applicantName" class="form-control" required
                                       value="{{ old('applicant_name', $client->applicant_name) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="applicantAddress">{{ __('clientportal::portal.applicant_address') }}</label>
                                <textarea name="applicant_address" id="applicantAddress" class="form-control" rows="3" required>{{ old('applicant_address', $client->applicant_address) }}</textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="representativeName">{{ __('clientportal::portal.representative_name') }}</label>
                                <input type="text" name="representative_name" id="representativeName" class="form-control" required
                                       value="{{ old('representative_name', $client->representative_name) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="representativeTitle">{{ __('clientportal::portal.representative_title') }}</label>
                                <input type="text" name="representative_title" id="representativeTitle" class="form-control" required
                                       value="{{ old('representative_title', $client->representative_title) }}"
                                       placeholder="{{ __('clientportal::portal.title_placeholder') }}">
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-gradient">
                                    <i class="fas fa-save me-2"></i>{{ __('clientportal::portal.update_profile') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Company Logo -->
            <div class="card-custom mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-image me-2"></i>{{ __('clientportal::portal.company_logo') }}</h5>
                </div>
                <div class="card-body text-center p-4">
                    @if($client->company_logo)
                        <img src="{{ asset('storage/' . $client->company_logo) }}" 
                             class="rounded mb-3" style="max-width: 100%; max-height: 150px;" alt="Logo">
                    @else
                        <div class="rounded mx-auto mb-3 d-flex align-items-center justify-content-center text-white" 
                             style="width: 120px; height: 120px; background: var(--primary-gradient);">
                            <i class="fas fa-building fa-3x"></i>
                        </div>
                    @endif
                    
                    <form action="{{ route('client.profile.logo.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="logo" class="form-control mb-2" accept="image/*" required>
                        <button type="submit" class="btn btn-sm btn-gradient w-100">
                            <i class="fas fa-upload me-2"></i>{{ __('clientportal::portal.upload_logo') }}
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card-custom">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-key me-2"></i>{{ __('clientportal::portal.change_password') }}</h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('client.profile.password.change') }}" method="POST">
                        @csrf
                        
                        <div class="mb-3">
                            <label class="form-label">{{ __('clientportal::portal.current_password') }}</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('clientportal::portal.new_password') }}</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('clientportal::portal.confirm_password') }}</label>
                            <input type="password" name="new_password_confirmation" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-gradient w-100">
                            <i class="fas fa-lock me-2"></i>{{ __('clientportal::portal.update_password') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

