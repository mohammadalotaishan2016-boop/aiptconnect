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
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.0/dist/sweetalert2.min.css" rel="stylesheet" />
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    @yield('styles')

    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #56ab2f 0%, #a8e063 100%);
            --danger-gradient: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
            --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        body {
            font-family: 'Nunito', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        .sidebar {
            min-height: 100vh;
            width: 280px;
            min-width: 280px;
            max-width: 280px;
            flex-shrink: 0;
            background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            box-shadow: 2px 0 20px rgba(0,0,0,0.1);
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
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            transition: transform 0.3s, box-shadow 0.3s;
            background: white;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 20px 25px;
            border-radius: 15px 15px 0 0 !important;
            font-weight: 600;
        }
        .card-header h5, .card-header h6 {
            color: white;
            margin: 0;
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
            background: var(--primary-gradient);
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 6px rgba(102, 126, 234, 0.3);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(102, 126, 234, 0.4);
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }
        .btn-success {
            background: var(--success-gradient);
            border: none;
            box-shadow: 0 4px 6px rgba(86, 171, 47, 0.3);
        }
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(86, 171, 47, 0.4);
        }
        .btn-danger {
            background: var(--danger-gradient);
            border: none;
            box-shadow: 0 4px 6px rgba(235, 51, 73, 0.3);
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(235, 51, 73, 0.4);
        }
        .btn-warning {
            background: var(--warning-gradient);
            border: none;
            color: white;
            box-shadow: 0 4px 6px rgba(240, 147, 251, 0.3);
        }
        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(240, 147, 251, 0.4);
            color: white;
        }
        .page-header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border-left: 5px solid #667eea;
        }
        .page-header h2 {
            color: #2c3e50;
            font-weight: 700;
        }
        .badge {
            padding: 8px 14px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }
        .table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 15px;
        }
        .table td {
            padding: 15px;
            vertical-align: middle;
        }
        .table tbody tr {
            transition: all 0.3s;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
            transform: scale(1.01);
        }
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn {
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-group .btn {
            border-radius: 8px;
        }
        
        /* Responsive sidebar */
        @media (max-width: 768px) {
            .sidebar {
                width: 250px !important;
                min-width: 250px !important;
                max-width: 250px !important;
            }
            .sidebar .nav-link {
                padding: 10px 15px;
                font-size: 0.9rem;
            }
        }
        
        @media (max-width: 576px) {
            .sidebar {
                display: none; /* Hide on very small screens */
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar p-3">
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
                
                 @can('feemanagement-category-list')
                <a class="nav-link {{ request()->routeIs('feemanagement.categories.*') ? 'active' : '' }}" href="{{ route('feemanagement.categories.index') }}">
                    <i class="bi bi-folder"></i> Fee Categories
                </a>
                @endcan
                @can( 'feemanagement-feetype-list')
                <a class="nav-link {{ request()->routeIs('feemanagement.fee-types.*') ? 'active' : '' }}" href="{{ route('feemanagement.fee-types.index') }}">
                    <i class="bi bi-list-ul"></i> Procedures
                </a>
                @endcan
                @can( 'feemanagement-feetype-list')
                <a class="nav-link {{ request()->routeIs('feemanagement.country-actions') ? 'active' : '' }}" 
   href="{{ route('feemanagement.country-actions') }}">
    <i class="bi bi-globe2"></i> Country Procedures 
</a>
        @endcan
                 @can('feemanagement-official-list')
                <a class="nav-link {{ request()->routeIs('feemanagement.official-fees.*') ? 'active' : '' }}" href="{{ route('feemanagement.official-fees.index') }}">
                    <i class="bi bi-bank"></i> Official Fees
                </a>
                @endcan
                 @can('feemanagement-attorney-list')
                <a class="nav-link {{ request()->routeIs('feemanagement.attorney-fees.*') ? 'active' : '' }}" href="{{ route('feemanagement.attorney-fees.index') }}">
                    <i class="bi bi-briefcase"></i> Attorney Fees
                </a>
                @endcan

                @can('feemanagement-schedule-list')
                <a class="nav-link {{ request()->routeIs('feemanagement.schedules.*') ? 'active' : '' }}" href="{{ route('feemanagement.schedules.index') }}">
                    <i class="bi bi-calendar-check"></i> Fee Schedules
                </a>
                @endcan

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
@canany(['feemanagement-official-list', 'feemanagement-attorney-list'])
<a class="nav-link d-flex align-items-center gap-2" href="{{ route('feemanagement.advanced-Search') }}">
    <i class="bi bi-graph-up-arrow fs-5 text-primary"></i>
    <span>Generate  Reports</span>
</a>
@endcanany

<li class="nav-item">
    <a href="{{ route('feemanagement.history.index') }}" 
       class="nav-link d-flex align-items-center {{ request()->routeIs('feemanagement.history.index') ? 'active' : '' }}">
                <i class="bi bi-clock-history fs-5 me-2 {{ request()->routeIs('feemanagement.history.index') ? 'text-white' : 'text-primary' }}"></i>

        <p class="mb-0 fw-semibold">Fee History</p>
    </a>
</li>

               <a href="{{ route('hr.dashboard') }}" class="sidebar-link flex items-center px-6 py-3 mt-2 text-gray-100 {{ Route::currentRouteNamed('hr.dashboard') ? 'active' : '' }}">
    <i class="fa fa-users w-6 h-6"></i>
    <span class="mx-3">HR Dashboard</span>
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
                <a href="{{ route('hr.dashboard') }}"
   class="sidebar-link flex items-center px-6 py-3 m-3 rounded-lg transition
          text-gray-100 hover:bg-gray-700
          {{ request()->routeIs('hr.dashboard') ? 'bg-gray-800 font-semibold' : '' }}">
    
    <i class="fa fa-users w-6 h-6"></i>
    <span class="mx-3">HR</span>
</a>
            </nav>

            <!-- Page Content -->
            <div class="p-4">
                {{-- Alerts are now handled by SweetAlert2 in scripts section --}}
                @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.0/dist/sweetalert2.all.min.js"></script>

    <script>
    // Global SweetAlert configuration
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });

    // Show session messages with SweetAlert
    @if(session('success'))
        Toast.fire({
            icon: 'success',
            title: '{{ session('success') }}'
        });
    @endif

    @if(session('error'))
        Toast.fire({
            icon: 'error',
            title: '{{ session('error') }}'
        });
    @endif

    @if(session('warning'))
        Toast.fire({
            icon: 'warning',
            title: '{{ session('warning') }}'
        });
    @endif

    @if(session('info'))
        Toast.fire({
            icon: 'info',
            title: '{{ session('info') }}'
        });
    @endif

    // Global delete confirmation
    function confirmDelete(form) {
        event.preventDefault();
        Swal.fire({
            title: 'Are you sure?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    }

    // Global approval confirmation
    function confirmApprove(form) {
        event.preventDefault();
        Swal.fire({
            title: 'Approve this fee?',
            text: "This will activate the fee and make it available for use.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, approve it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    }
    </script>

    @yield('scripts')
</body>
</html>

