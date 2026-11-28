@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.reset_password'))

@section('content')
<div class="container py-4">
    <div class="row justify-content-center align-items-center min-vh-75 py-5">
        <div class="col-11 col-sm-10 col-md-6 col-lg-5">
            <div class="card-custom animate__animated animate__fadeInUp">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="cp-logo mb-3">AIP&amp;T</div>
                        <h1 class="h3 fw-bold mb-2">{{ __('clientportal::portal.reset_password') }}</h1>
                        <p class="text-muted mb-0">{{ __('clientportal::portal.reset_intro') }}</p>
                    </div>

                    <form action="{{ route('client.password.email') }}" method="POST" class="mt-4">
                        @csrf

                        <div class="mb-4">
                            <label for="email" class="form-label">{{ __('clientportal::portal.email_address') }}</label>
                            <div class="input-group">
                                <span class="input-group-text" id="email-icon"><i class="fas fa-envelope text-muted"></i></span>
                                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email') }}" placeholder="your@email.com" required autofocus
                                       aria-describedby="email-icon">
                            </div>
                            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            <small class="text-muted mt-2 d-block">{{ __('clientportal::portal.reset_link_help') }}</small>
                        </div>

                        <button type="submit" class="btn btn-gradient w-100 py-2">
                            <i class="fas fa-paper-plane me-2" aria-hidden="true"></i>{{ __('clientportal::portal.send_reset_link') }}
                        </button>
                    </form>

                    <p class="text-center mt-4 mb-0">
                        <a href="{{ route('client.login') }}" class="text-decoration-none small fw-medium">
                            <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>{{ __('clientportal::portal.back_to_sign_in') }}
                        </a>
                    </p>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
