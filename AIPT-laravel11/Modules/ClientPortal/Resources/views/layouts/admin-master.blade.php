<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>@yield('title', 'Client Portal Admin') - AIPT</title>

    <link rel="stylesheet" href="{{ asset('plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/adminlte.min.css') }}">

    <style>
        body {
            font-family: "Segoe UI", "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", "Noto Sans SC", "Source Han Sans SC", sans-serif;
        }
        
        .content-wrapper {
            background: #f4f6f9;
        }

        .card {
            box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
            margin-bottom: 1rem;
        }

        .small-box {
            border-radius: 0.25rem;
            box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
            display: block;
            margin-bottom: 20px;
            position: relative;
        }

        .small-box>.inner {
            padding: 10px;
        }

        .small-box>.small-box-footer {
            background-color: rgba(0,0,0,.1);
            color: rgba(255,255,255,.8);
            display: block;
            padding: 3px 0;
            position: relative;
            text-align: center;
            text-decoration: none;
            z-index: 10;
        }

        .small-box .icon {
            color: rgba(0,0,0,.15);
            font-size: 70px;
            position: absolute;
            right: 15px;
            top: 15px;
        }

        .bg-gradient-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }

        .bg-gradient-success {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%) !important;
        }

        .bg-gradient-warning {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%) !important;
        }

        .bg-gradient-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }

        /* Spacing utilities used by these admin pages. AdminLTE ships Bootstrap 4, which does not include them. */
        .me-1 { margin-right: .25rem !important; }
        .me-2 { margin-right: .5rem !important; }
        .ms-1 { margin-left: .25rem !important; }
        .ms-2 { margin-left: .5rem !important; }
        .ms-3 { margin-left: 1rem !important; }
        .gap-2 { gap: .5rem !important; }
        .gap-3 { gap: 1rem !important; }
        .text-white-50 { color: rgba(255, 255, 255, .5) !important; }
        .opacity-50 { opacity: .5 !important; }
    </style>

    @yield('styles')
</head>

<body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">
        <!-- Navbar -->
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <!-- Left navbar links -->
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
                </li>
                <li class="nav-item d-none d-sm-inline-block">
                    <a href="{{ route('admin.client-portal.dashboard') }}" class="nav-link">
                        <i class="fas fa-home me-1"></i>Client Portal Admin
                    </a>
                </li>
            </ul>

            <!-- Right navbar links -->
            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <a class="nav-link" href="{{ url('/home') }}">
                        <i class="fas fa-arrow-left me-1"></i>Back to Main AIPT
                    </a>
                </li>
                <li class="nav-item">
                    <span class="nav-link">
                        <i class="fas fa-user me-1"></i>{{ auth()->user()->name }}
                    </span>
                </li>
            </ul>
        </nav>

        <!-- Main Sidebar -->
        <aside class="main-sidebar sidebar-dark-primary elevation-4">
            <!-- Brand Logo -->
            <a href="{{ route('admin.client-portal.dashboard') }}" class="brand-link">
                <i class="fas fa-shield-alt ms-3 me-2"></i>
                <span class="brand-text font-weight-light">Client Portal Admin</span>
            </a>

            <!-- Sidebar -->
            <div class="sidebar">
                <!-- Sidebar Menu -->
                <nav class="mt-2">
                    <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                        <li class="nav-item">
                            <a href="{{ route('admin.client-portal.dashboard') }}" 
                               class="nav-link {{ request()->routeIs('admin.client-portal.dashboard') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-tachometer-alt"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>
                        
                        <li class="nav-header">CLIENT MANAGEMENT</li>
                        
                        <li class="nav-item">
                            <a href="{{ route('admin.client-portal.clients.index') }}" 
                               class="nav-link {{ request()->routeIs('admin.client-portal.clients.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-users"></i>
                                <p>Portal Clients</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="{{ route('admin.client-portal.updates.index') }}"
                               class="nav-link {{ request()->routeIs('admin.client-portal.updates.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-bullhorn"></i>
                                <p>Client Updates</p>
                            </a>
                        </li>
                        
                        @can('client-portal-clients-create')
                        <li class="nav-item">
                            <a href="{{ route('admin.client-portal.clients.create') }}" class="nav-link">
                                <i class="nav-icon fas fa-user-plus"></i>
                                <p>Create New Client</p>
                            </a>
                        </li>
                        @endcan
                        
                        <li class="nav-header">MONITORING</li>
                        
                        <li class="nav-item">
                            <a href="{{ route('admin.client-portal.activity-logs.index') }}" 
                               class="nav-link {{ request()->routeIs('admin.client-portal.activity-logs.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-history"></i>
                                <p>Activity Logs</p>
                            </a>
                        </li>
                        
                        <li class="nav-item">
                            <a href="{{ route('admin.client-portal.notes.index') }}" 
                               class="nav-link {{ request()->routeIs('admin.client-portal.notes.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-sticky-note"></i>
                                <p>Client Notes</p>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </aside>

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <!-- Content Header -->
            <div class="content-header">
                <div class="container-fluid">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                        </div>
                    @endif
                    
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show">
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Main content -->
            <section class="content">
                @yield('content')
            </section>
        </div>

        <!-- Footer -->
        <footer class="main-footer">
            <strong>Copyright &copy; {{ date('Y') }} <a href="#">AIPT</a>.</strong>
            All rights reserved.
            <div class="float-right d-none d-sm-inline-block">
                <b>Client Portal Admin</b> v1.0
            </div>
        </footer>
    </div>

    <!-- jQuery -->
    <script src="{{ asset('plugins/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('dist/js/adminlte.min.js') }}"></script>

    @yield('scripts')
</body>
</html>

