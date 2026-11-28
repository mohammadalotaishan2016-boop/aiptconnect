@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.create_new_password'))

@section('content')
<div class="container py-4">
    <div class="row justify-content-center align-items-center min-vh-75 py-5">
        <div class="col-11 col-sm-10 col-md-6 col-lg-5">
            <div class="card-custom animate__animated animate__fadeInUp">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="cp-logo mb-3">AIP&amp;T</div>
                        <h1 class="h3 fw-bold mb-2">{{ __('clientportal::portal.create_new_password') }}</h1>
                        <p class="text-muted mb-0">{{ __('clientportal::portal.choose_strong_password') }}</p>
                    </div>

                    <form action="{{ route('client.password.update', $token) }}" method="POST" class="mt-4">
                        @csrf

                        <input type="hidden" name="token" value="{{ $token }}">

                        <div class="mb-3">
                            <label for="email" class="form-label">{{ __('clientportal::portal.email_address') }}</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope text-muted"></i></span>
                                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email') }}" placeholder="your@email.com" required autofocus>
                            </div>
                            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">{{ __('clientportal::portal.new_password') }}</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                                <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror"
                                       placeholder="{{ __('clientportal::portal.min_8') }}" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePw('password')" aria-label="Show password">
                                    <i class="fas fa-eye" id="pwIcon"></i>
                                </button>
                            </div>
                            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label">{{ __('clientportal::portal.confirm_password') }}</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control"
                                       placeholder="{{ __('clientportal::portal.confirm_new_password') }}" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="togglePw('password_confirmation')" aria-label="Show password">
                                    <i class="fas fa-eye" id="pwConfIcon"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-gradient w-100 py-2">
                            <i class="fas fa-check me-2" aria-hidden="true"></i>{{ __('clientportal::portal.save_new_password') }}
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

@section('scripts')
<script>
function togglePw(id) {
    var input = document.getElementById(id);
    var icon = document.getElementById(id === 'password' ? 'pwIcon' : 'pwConfIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
@endsection
