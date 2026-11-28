<nav class="navbar navbar-expand navbar-dark bg-dark fixed-top shadow-sm">
  <div class="container-fluid">

    <!-- Logo -->
    <a class="navbar-brand d-flex align-items-center" href="{{ url('/') }}">
      <img src="{{ asset('logo.png') }}" alt="Logo" height="40" class="me-2">
      <span class="fw-bold">{{ __('AIPT') }}</span>
    </a>

    <!-- Navigation Right -->
    <ul class="navbar-nav ms-auto align-items-center">

      <!-- Language toggle -->
      <li class="nav-item me-2">
        <div class="btn-group patent-lang-toggle" role="group" aria-label="{{ __('Language') }}">
          <a href="{{ route('patent.locale.switch', 'ar') }}"
             class="btn btn-sm {{ app()->getLocale() === 'ar' ? 'btn-warning text-dark' : 'btn-outline-light' }}"
             title="{{ __('Switch to Arabic') }}">
            ع
          </a>
          <a href="{{ route('patent.locale.switch', 'en') }}"
             class="btn btn-sm {{ app()->getLocale() === 'en' ? 'btn-warning text-dark' : 'btn-outline-light' }}"
             title="{{ __('Switch to English') }}">
            EN
          </a>
        </div>
      </li>

      <!-- Calculator -->
      <li class="nav-item me-2">
        <a href="{{ route('patent.feescalculator') }}" class="btn btn-danger btn-sm d-flex align-items-center gap-1">
          <i class="fas fa-calculator"></i>
          <span>{{ __('Calculator') }}</span>
        </a>
      </li>

      @include('patent::layouts.partials.notification-bell')

      <!-- User Name -->
      <li class="nav-item me-2">
        <span class="nav-link text-white">
          <i class="fas fa-user-circle me-1"></i>
          {{ __('Hello') }}{{ app()->getLocale() === 'ar' ? '،' : ',' }}
          {{ auth()->user()->name ?? __('Guest') }}
        </span>
      </li>

      <!-- Logout -->
      <li class="nav-item">
        <form id="logout-form" action="{{ route('custom.logout') }}" method="POST" class="d-inline">
          @csrf
          <button type="submit" class="btn btn-outline-light btn-sm">
            <i class="fas fa-sign-out-alt me-1"></i> {{ __('Logout') }}
          </button>
        </form>
      </li>

    </ul>
    <a href="{{ route('hr.dashboard') }}"
   class="sidebar-link flex items-center px-6 py-3 m-3 text-gray-100 {{ Route::currentRouteNamed('hr.dashboard') ? 'active' : '' }}">
    <i class="fa fa-users w-6 h-6"></i>
    <span class="mx-3">{{ __('HR Dashboard') }}</span>
</a>

  </div>

</nav>
