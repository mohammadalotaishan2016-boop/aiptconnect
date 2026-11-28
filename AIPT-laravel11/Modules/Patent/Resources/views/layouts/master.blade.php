<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>@yield('title', __('Patent System'))</title>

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
  <!-- Select2 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
  @include('layouts.headerscript')

  @stack('styles')

  <style>
    body {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      background-color: #f8f9fa;
    }
.bg-primary
{
     background: linear-gradient(to right, rgba(92, 187, 206, 0.7), rgba(0, 123, 255, 0.7)) !important;
}
    .navbar {
     background: linear-gradient(to right, rgba(92, 187, 206, 0.7), rgba(0, 123, 255, 0.7)) !important;

      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
      height: 56px;
    }
.btn-primary
{
           background: linear-gradient(to right, rgba(92, 187, 206, 0.7), rgba(0, 123, 255, 0.7)) !important;


}
    .navbar-brand {
      display: flex;
      align-items: center;
      gap: 10px;
      color: #fdfdfd !important;
      font-weight: bold;
    }

    .navbar-brand img {
      height: 30px;
    }

    .btn-toggle-sidebar {
      color: #ecf0f1;
      font-size: 1.25rem;
    }

    #sidebar {
      width: 250px;
      height: 100vh;
      position: fixed;
      top: 56px;
      left: 0;
      background-color: #2c3e50;
      color: #ecf0f1;
      box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
      overflow-y: auto;
    }

    html[dir="rtl"] #sidebar {
      left: auto;
      right: 0;
      box-shadow: -2px 0 5px rgba(0, 0, 0, 0.1);
    }

    html[dir="rtl"] #content {
      margin-left: 0;
      margin-right: 250px;
    }

    #sidebar a {
      color: #ecf0f1;
      padding: 0.75rem 1rem;
      display: block;
      text-decoration: none;
      transition: all 0.3s ease;
      border-radius: 0.375rem;
      margin: 0.125rem 0;
    }

    #sidebar a:hover {
      background-color: rgba(255, 255, 255, 0.1);
      color: #ffffff;
      text-decoration: none;
    }

    #sidebar .nav-link.active {
      background-color: rgba(255, 255, 255, 0.2);
      color: #ffffff;
    }

    #sidebar .nav-link.text-warning {
      color: #ffc107 !important;
      font-weight: bold;
    }

    #sidebar .dropdown-toggle::after {
      margin-left: auto;
    }

    #sidebar .collapse {
      background-color: rgba(0, 0, 0, 0.1);
      border-radius: 0.375rem;
      margin: 0.25rem 0;
    }

    #content {
      margin-left: 250px;
      margin-top: 56px;
      padding: 2rem;
      flex-grow: 1;
      background-color: #fff;
    }

    .select2-container--default .select2-selection--multiple .select2-selection__choice {
    background-color: #007bff;
    border-color: #006fe6;
    color: #000000;
    padding: 0 10px;
    margin-top: .31rem;
}
  </style>
</head>
<body>

  {{-- Include top navigation --}}
  @include('patent::layouts.navbar')  

  {{-- Include sidebar --}}
  @include('patent::layouts.sidebar')

  {{-- Main content --}}
  <main id="content">
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

    @yield('content')
  </main>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <!-- Select2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

  @auth
    @include('patent::layouts.partials.notification-poll')
  @endauth

  <script>
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    if (toggleBtn) {
      toggleBtn.addEventListener('click', () => {
        sidebar.classList.toggle('d-none');
      });
    }
  </script>

  @stack('scripts')

</body>
</html>
