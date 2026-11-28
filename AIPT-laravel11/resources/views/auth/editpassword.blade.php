@extends('layouts.guest-login')

@section('title', 'Update password')

@section('card-title', 'Update password')

@section('content')
  @php
    $shownUsername = old('username', $resetUsername ?? (auth()->user()?->username ?? session('username')));
    $awaitingAdmin = (bool) session('password_reset_user_id');
  @endphp

  <form method="POST" action="{{ route('custom.updatePassword') }}">
    @csrf
    @method('PUT')

    <div class="input-group mb-3">
      <input id="username" type="text" class="form-control @error('username') is-invalid @enderror" name="username" value="{{ $shownUsername }}" required autocomplete="username" placeholder="Username" readonly>
      <div class="input-group-append">
        <div class="input-group-text">
          <span class="fas fa-user"></span>
        </div>
      </div>
    </div>

    @if($awaitingAdmin)
      <p class="text-muted">Write your new password. The account stays locked until an administrator activates it.</p>
    @endif

    <div class="input-group mb-3">
      <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="new-password" placeholder="Password">
      <div class="input-group-append">
        <div class="input-group-text">
          <span class="fas fa-lock"></span>
        </div>
      </div>
    </div>

    <div class="input-group mb-3">
      <input id="password-confirm" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password" placeholder="Confirm password">
      <div class="input-group-append">
        <div class="input-group-text">
          <span class="fas fa-lock"></span>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Update password</button>
  </form>
@endsection
