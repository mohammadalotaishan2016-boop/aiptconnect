<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accounting Module - @yield('title')</title>

    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          rel="stylesheet" onerror="this.href='/css/bootstrap.min.css'">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
          onerror="this.href='/css/all.min.css'">

    @include('layouts.headerscript')
    @stack('styles')

    <!-- ✅ Layout Fix -->
    <style>
        .sidebar {
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            z-index: 100;
            overflow-y: auto;
            background: #212529;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        @media (max-width: 768px) {
            .sidebar {
                margin-left: -250px;
                transition: 0.3s;
            }
            .sidebar.active {
                margin-left: 0;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>

<body>

@include('layouts.sidebar')

<div class="d-flex">

    <!-- Main Content -->
    <div class="main-content w-100">

        <!-- Navbar -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
            <div class="container-fluid">

                <!-- Toggle -->
                <button class="btn btn-sm btn-dark d-lg-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>

                <!-- Right -->
                <div class="ms-auto d-flex align-items-center">
                    <div class="dropdown">

                        <a href="#" class="dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle fa-2x"></i>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">

                            <li>
                                <a class="dropdown-item" href="#">
                                    <i class="fas fa-user me-2"></i> Profile
                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item" href="#">
                                    <i class="fas fa-cog me-2"></i> Settings
                                </a>
                            </li>

                            <li><hr class="dropdown-divider"></li>

                            <!-- HR -->
                            <li>
                                <a class="dropdown-item {{ request()->routeIs('hr.dashboard') ? 'active fw-bold' : '' }}"
                                   href="{{ route('hr.dashboard') }}">
                                    <i class="fas fa-users me-2"></i> HR
                                </a>
                            </li>

                            <li><hr class="dropdown-divider"></li>

                            <!-- Logout -->
                            <li>
                                <a class="dropdown-item text-danger"
                                   href="#"
                                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                                </a>

                                <form id="logout-form" action="{{ route('custom.logout') }}" method="POST" class="d-none">
                                    @csrf
                                </form>
                            </li>

                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Content -->
        <div class="container-fluid">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>@yield('title')</h2>
                @yield('header-buttons')
            </div>

            <!-- Alerts -->
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    @foreach($errors->all() as $e)
                        <div>{{ $e }}</div>
                    @endforeach
                </div>
            @endif

            @yield('content')

        </div>
    </div>
</div>
    @include('layouts.footerscript')

<!-- Bootstrap 5 JS for data-bs-* attributes (BS4 from footerscript does not support them) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- ✅ Sidebar Toggle Fix -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('sidebarToggle');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                document.querySelector('.sidebar')?.classList.toggle('active');
            });
        }
    });
</script>

@yield('scripts')

</body>
</html>