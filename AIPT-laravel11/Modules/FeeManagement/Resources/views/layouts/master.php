<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Fee Management') - {{ config('app.name', 'AIP&T') }}</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">

    <!-- Styles -->
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    @yield('styles')

    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background-color: #f8f9fa;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 2px 10px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .card-header {
            background-color: white;
            border-bottom: 2px solid #f1f3f5;
            padding: 20px;
            border-radius: 12px 12px 0 0 !important;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .stat-card.success {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e063 100%);
        }
        .stat-card.warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .stat-card.info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }
        .page-header {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .badge {
            padding: 6px 12px;
            border-radius: 6px;
        }
        .table {
            background: white;
        }
        .table th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar p-3" style="width: 280px;">
            <div class="mb-4 pb-3 border-bottom border-secondary">
                <h4 class="mb-0">
                    <i class="bi bi-cash-coin"></i> Fee Management
                </h4>
                <small class="text-muted">Version 1.0</small>
            </div>

            <nav class="nav flex-column">
                <a class="nav-link {{ request()->routeIs('feemanagement.index') ? 'active' : '' }}" href="{{ route('feemanagement.index') }}">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                
                <div class="mt-3 mb-2 px-3 text-muted text-uppercase" style="font-size: 0.75rem;">
                    <strong>Management</strong>
                </div>
                
                <a class="nav-link {{ request()->routeIs('feemanagement.categories.*') ? 'active' : '' }}" href="{{ route('feemanagement.categories.index') }}">
                    <i class="bi bi-folder"></i> Fee Categories
                </a>
                <a class="nav-link {{ request()->routeIs('feemanagement.fee-types.*') ? 'active' : '' }}" href="{{ route('feemanagement.fee-types.index') }}">
                    <i class="bi bi-list-ul"></i> Procedures
                </a>
                <a class="nav-link {{ request()->routeIs('feemanagement.official-fees.*') ? 'active' : '' }}" href="{{ route('feemanagement.official-fees.index') }}">
                    <i class="bi bi-bank"></i> Official Fees
                </a>
                <a class="nav-link {{ request()->routeIs('feemanagement.attorney-fees.*') ? 'active' : '' }}" href="{{ route('feemanagement.attorney-fees.index') }}">
                    <i class="bi bi-briefcase"></i> Attorney Fees
                </a>
                <a class="nav-link {{ request()->routeIs('feemanagement.schedules.*') ? 'active' : '' }}" href="{{ route('feemanagement.schedules.index') }}">
                    <i class="bi bi-calendar-check"></i> Fee Schedules
                </a>

                <div class="mt-3 mb-2 px-3 text-muted text-uppercase" style="font-size: 0.75rem;">
                    <strong>Tools</strong>
                </div>

                <a class="nav-link" href="{{ route('feemanagement.pending-approvals') }}">
                    <i class="bi bi-check-circle"></i> Pending Approvals
                </a>
                <a class="nav-link" href="{{ route('feemanagement.reports.index') }}">
                    <i class="bi bi-file-earmark-bar-graph"></i> Reports
                </a>
                <a class="nav-link" href="{{ route('feemanagement.search') }}">
                    <i class="bi bi-search"></i> Search
          
                </a>
<a class="nav-link" href="{{ route('feemanagement.search') }}">
    <i class="bi bi-search"></i> Generate / View Reports
</a>


            </nav>

            <div class="mt-auto pt-4 border-top border-secondary">
                <a class="nav-link" href="{{ url('/') }}">
                    <i class="bi bi-house"></i> Back to Main Site
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-fill">
            <!-- Top Navigation -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom">
                <div class="container-fluid">
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                        <ul class="navbar-nav">
                            <li class="nav-item">
                                <span class="nav-link">
                                    <i class="bi bi-person-circle"></i> {{ Auth::user()->name }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>

            <!-- Page Content -->
            <div class="p-4">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

    @yield('scripts')
</body>
</html>

