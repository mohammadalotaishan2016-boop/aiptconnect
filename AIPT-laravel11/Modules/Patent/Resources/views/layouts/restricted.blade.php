<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>@yield('title', __('Patent Reports'))</title>

  <!-- Bootstrap & Icons -->
  @if(app()->getLocale() === 'ar')
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet" />
  @else
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  @endif
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
  @include('layouts.headerscript')

  @stack('styles')

  <style>
    body {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background-color: #f8f9fa;
    }
    .bg-primary {
      background: linear-gradient(to right, rgba(92, 187, 206, 0.7), rgba(0, 123, 255, 0.7)) !important;
    }
    .navbar {
      background: linear-gradient(to right, rgba(92, 187, 206, 0.7), rgba(0, 123, 255, 0.7)) !important;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
      height: 56px;
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1030;
    }
    .btn-primary {
      background: linear-gradient(to right, rgba(92, 187, 206, 0.7), rgba(0, 123, 255, 0.7)) !important;
    }
    .navbar-brand {
      display: flex;
      align-items: center;
      gap: 10px;
      color: #fdfdfd !important;
      font-weight: bold;
    }
    .main-content {
      flex: 1;
      padding: 20px;
      margin-left: 0;
      margin-top: 56px;
    }
    .restricted-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 15px 0;
      margin-bottom: 20px;
      border-radius: 10px;
    }
    .back-to-accounting {
      background: rgba(255, 255, 255, 0.2);
      border: 1px solid rgba(255, 255, 255, 0.3);
      color: white;
      padding: 8px 16px;
      border-radius: 5px;
      text-decoration: none;
    }
    .back-to-accounting:hover {
      background: rgba(255, 255, 255, 0.3);
      color: white;
      text-decoration: none;
    }
    .page-title-box {
      margin-bottom: 20px;
    }
    .breadcrumb {
      background: transparent;
      padding: 0;
      margin: 0;
    }
    .breadcrumb-item + .breadcrumb-item::before {
      content: ">";
      color: #6c757d;
    }
    .card {
      border: none;
      box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
      border-radius: 0.375rem;
    }
    .card-header {
      background-color: #f8f9fa;
      border-bottom: 1px solid #dee2e6;
    }
    .page-title-box,
    .page-title,
    .breadcrumb,
    .card,
    .card-header {
      position: static !important;
    }
  </style>
</head>

<body>
  <nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
      <a class="navbar-brand" href="#">
        <i class="fas fa-chart-bar"></i>
        {{ __('Accounting - Patent Reports') }}
      </a>

      <div class="navbar-nav ms-auto align-items-center gap-2 flex-row">
        <div class="btn-group patent-lang-toggle" role="group" aria-label="{{ __('Language') }}">
          <a href="{{ route('patent.locale.switch', 'ar') }}"
             class="btn btn-sm {{ app()->getLocale() === 'ar' ? 'btn-warning text-dark' : 'btn-outline-light' }}"
             title="{{ __('Switch to Arabic') }}">ع</a>
          <a href="{{ route('patent.locale.switch', 'en') }}"
             class="btn btn-sm {{ app()->getLocale() === 'en' ? 'btn-warning text-dark' : 'btn-outline-light' }}"
             title="{{ __('Switch to English') }}">EN</a>
        </div>
        <a href="{{ route('accounting.dashboard') }}" class="back-to-accounting">
          <i class="fas fa-arrow-left me-2"></i>
          {{ __('Back to Accounting') }}
        </a>
      </div>
    </div>
  </nav>

  <div class="main-content">
    <div class="restricted-header">
      <div class="container-fluid">
        <div class="row align-items-center">
          <div class="col-md-8">
            <h4 class="mb-0">
              <i class="fas fa-shield-alt me-2"></i>
              {{ __('Restricted Access - Patent Transaction Reports') }}
            </h4>
            <small class="opacity-75">{{ __('Access granted from Accounting Module') }}</small>
          </div>
          <div class="col-md-4 text-end">
            <span class="badge bg-light text-dark">
              <i class="fas fa-user-shield me-1"></i>
              {{ __('Accounting User') }}
            </span>
          </div>
        </div>
      </div>
    </div>

    @yield('content')
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

  @stack('scripts')

  <script>
    setTimeout(function() {
      const alerts = document.querySelectorAll('.alert');
      alerts.forEach(function(alert) {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
      });
    }, 5000);

    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl);
    });
  </script>
</body>
</html>
