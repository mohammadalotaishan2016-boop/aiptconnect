@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.client_login'))

@section('content')
<div class="container py-4">
    <div class="row justify-content-center align-items-center min-vh-75 py-5">
        <div class="col-11 col-sm-10 col-md-6 col-lg-5">
            <div class="card-custom animate__animated animate__fadeInUp">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="cp-logo mb-3">AIP&amp;T</div>
                        <h1 class="h3 fw-bold mb-2">{{ __('clientportal::portal.welcome_back') }}</h1>
                        <p class="text-muted mb-0">{{ __('clientportal::portal.sign_in_portfolio') }}</p>
                    </div>

                    <form action="{{ route('client.login.submit') }}" method="POST" class="mt-4">
                        @csrf

                        <div class="mb-3">
                            <label for="login" class="form-label">{{ __('clientportal::portal.email_or_username') }}</label>
                            <div class="input-group">
                                <span class="input-group-text" id="login-icon"><i class="fas fa-user text-muted"></i></span>
                                <input type="text" name="login" id="login" class="form-control @error('login') is-invalid @enderror"
                                       value="{{ old('login') }}" placeholder="{{ __('clientportal::portal.enter_email_or_username') }}" required autofocus
                                       aria-describedby="login-icon">
                            </div>
                            @error('login')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">{{ __('clientportal::portal.password') }}</label>
                            <div class="input-group">
                                <span class="input-group-text" id="pw-icon"><i class="fas fa-lock text-muted"></i></span>
                                <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror"
                                       placeholder="{{ __('clientportal::portal.enter_password') }}" required aria-describedby="pw-icon">
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password', this)" aria-label="{{ __('clientportal::portal.show_password') }}">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                                <label class="form-check-label text-muted" for="remember">{{ __('clientportal::portal.remember_me') }}</label>
                            </div>
                            <a href="{{ route('client.password.request') }}" class="text-decoration-none small fw-medium">{{ __('clientportal::portal.forgot_password') }}</a>
                        </div>

                        <button type="submit" class="btn btn-gradient w-100 py-2">
                            <i class="fas fa-sign-in-alt me-2" aria-hidden="true"></i>{{ __('clientportal::portal.sign_in') }}
                        </button>
                    </form>

                    <p class="text-center text-muted small mt-4 mb-2">
                        {{ __('clientportal::portal.need_help') }} <a href="mailto:info@aiptlaw.com" class="fw-medium">{{ __('clientportal::portal.contact_firm') }}</a>
                    </p>
                    <p class="text-center mb-0">
                        <a href="{{ route('client.guide') }}" class="small fw-medium">{{ __('clientportal::guide.read_guide') }}</a>
                    </p>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function togglePassword(id, btn) {
    var input = document.getElementById(id);
    var icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
        btn.setAttribute('aria-label', @json(__('clientportal::portal.hide_password')));
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
        btn.setAttribute('aria-label', @json(__('clientportal::portal.show_password')));
    }
}
</script>
@endsection
