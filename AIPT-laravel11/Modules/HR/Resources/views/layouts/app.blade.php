<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'HR Module') - {{ config('app.name') }}</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    
    @stack('styles')
    
    <!-- Custom CSS -->
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1rem;
            border-radius: 0.375rem;
            margin: 0.25rem 0;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
        }
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 0.5rem;
        }
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        .navbar-brand {
            font-weight: 600;
            color: white !important;
        }
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border-radius: 0.5rem;
        }
        .card-header {
            background-color: white;
            border-bottom: 1px solid #e9ecef;
            font-weight: 600;
        }
        .btn {
            border-radius: 0.375rem;
            font-weight: 500;
        }
        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 0.5rem;
        }
        .stats-card .card-body {
            padding: 1.5rem;
        }
        .stats-card .stats-number {
            font-size: 2rem;
            font-weight: 700;
        }
        .stats-card .stats-label {
            opacity: 0.9;
            font-size: 0.875rem;
        }
        
        /* Ensure all text is black by default */
        body, .card-body, .table, .table td, .table th, .form-control, .btn, label, span, div, p, h1, h2, h3, h4, h5, h6 {
            color: #000000 !important;
        }
        
        /* Table specific styling */
        .table {
            color: #000000 !important;
        }
        
        .table td, .table th {
            color: #000000 !important;
        }
        
        /* Form elements */
        .form-control, .form-label {
            color: #000000 !important;
        }
        
        /* Ensure buttons have proper contrast */
        .btn {
            color: #000000 !important;
        }
        
        .btn-primary, .btn-success, .btn-danger, .btn-warning, .btn-info {
            color: #ffffff !important;
        }
        
        /* Audit Log Section Styling */
        .sidebar .nav-item .text-white-50 {
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: 1rem;
            padding-top: 1rem;
        }
        
        .sidebar .nav-link[href*="audit-logs"] {
            position: relative;
        }
        
        .sidebar .nav-link[href*="audit-logs"]:before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(45deg, #ff6b6b, #feca57);
            border-radius: 0 3px 3px 0;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .sidebar .nav-link[href*="audit-logs"]:hover:before,
        .sidebar .nav-link[href*="audit-logs"].active:before {
            opacity: 1;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white">
                            <i class="fas fa-users-cog me-2"></i>
                            HR Module
                        </h4>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('hr.dashboard*') ? 'active' : '' }}" href="{{ route('hr.dashboard') }}">
                                <i class="fas fa-tachometer-alt"></i>
                                Dashboard
                            </a>
                        </li>
                        
                        @if(auth()->check() && auth()->user()->hrEmployee)
                            <!-- My Personal Info - Available to ALL Roles -->
                            <li class="nav-item">
                                <div class="text-white-50 small px-3 py-2 mt-3">
                                    <i class="fas fa-user-circle me-2"></i>
                                    My Personal Info
                                </div>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('hr.dashboard.employee') ? 'active' : '' }}" href="{{ route('hr.dashboard.employee') }}">
                                    <i class="fas fa-tachometer-alt"></i>
                                    My Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('hr.employee.profile*') ? 'active' : '' }}" href="{{ route('hr.employee.profile') }}">
                                    <i class="fas fa-user-edit"></i>
                                    My Profile
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('hr.employee.leaves*') ? 'active' : '' }}" href="{{ route('hr.employee.leaves') }}">
                                    <i class="fas fa-calendar-alt"></i>
                                    My Leaves
                                </a>
                            </li>
                            @php
                                $__excuseMonthlyBalance = \Modules\HR\Entities\Excuse::monthlySubmissionBalance(auth()->user()->hrEmployee->id);
                            @endphp
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('hr.excuses.index') || request()->routeIs('hr.excuses.show') || request()->routeIs('hr.excuses.edit') || request()->routeIs('hr.excuses.monthly-limit') ? 'active' : '' }}"
                                   href="{{ route('hr.excuses.index') }}"
                                   title="{{ $__excuseMonthlyBalance['message'] }}">
                                    <i class="fas fa-user-clock"></i>
                                    My Excuses
                                    <span class="badge bg-light text-dark ms-1">{{ $__excuseMonthlyBalance['remaining'] }}/{{ $__excuseMonthlyBalance['max_excuses'] }}</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('hr.excuses.create') ? 'active' : '' }}"
                                   href="{{ route('hr.excuses.create') }}">
                                    <i class="fas fa-plus-circle"></i>
                                    New Excuse
                                    @unless($__excuseMonthlyBalance['can_submit'])
                                        <span class="badge bg-warning text-dark ms-1">Limit reached</span>
                                    @endunless
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('hr.employee.attendance*') ? 'active' : '' }}" href="{{ route('hr.employee.attendance') }}">
                                    <i class="fas fa-clock"></i>
                                    My Attendance
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('hr.employee.performance*') ? 'active' : '' }}" href="{{ route('hr.employee.performance') }}">
                                    <i class="fas fa-star"></i>
                                    My Performance
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('hr.employee.training*') ? 'active' : '' }}" href="{{ route('hr.employee.training') }}">
                                    <i class="fas fa-graduation-cap"></i>
                                    My Training
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('hr.employee.documents*') ? 'active' : '' }}" href="{{ route('hr.employee.documents') }}">
                                    <i class="fas fa-file-alt"></i>
                                    My Documents
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('hr.employee.salary*') ? 'active' : '' }}" href="{{ route('hr.employee.salary') }}">
                                    <i class="fas fa-money-bill-wave"></i>
                                    My Salary
                                </a>
                            </li>

                            <!-- Role-Specific Sections Below -->
                            @if(\Modules\HR\Support\HrRole::canAccessHrManagementMenu(auth()->user()->hrEmployee->hr_role))
                                <!-- HR / Director management section -->
                                <li class="nav-item">
                                    <div class="text-white-50 small px-3 py-2 mt-3">
                                        <i class="fas fa-users-cog me-2"></i>
                                        HR Management
                                    </div>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.employees*') ? 'active' : '' }}" href="{{ route('hr.employees.index') }}">
                                        <i class="fas fa-users"></i>
                                        Employees
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.departments*') ? 'active' : '' }}" href="{{ route('hr.departments.index') }}">
                                        <i class="fas fa-building"></i>
                                        Departments
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.branches*') ? 'active' : '' }}" href="{{ route('hr.branches.index') }}">
                                        <i class="fas fa-sitemap"></i>
                                        Branches
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.positions*') ? 'active' : '' }}" href="{{ route('hr.positions.index') }}">
                                        <i class="fas fa-briefcase"></i>
                                        Positions
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.leaves*') ? 'active' : '' }}" href="{{ route('hr.leaves.index') }}">
                                        <i class="fas fa-calendar-alt"></i>
                                        Leave Management
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.manager.approvals') ? 'active' : '' }}" href="{{ route('hr.manager.approvals') }}">
                                        <i class="fas fa-user-check"></i>
                                        Pending Approvals
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.leave-balances*') ? 'active' : '' }}" href="{{ route('hr.leave-balances.index') }}">
                                        <i class="fas fa-balance-scale"></i>
                                        Leave Balances
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.leave-types*') ? 'active' : '' }}" href="{{ route('hr.leave-types.index') }}">
                                        <i class="fas fa-book"></i>
                                        Leave Types
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.official-holidays*') ? 'active' : '' }}" href="{{ route('hr.official-holidays.index') }}">
                                        <i class="fas fa-calendar-day"></i>
                                        Official Holidays
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.attendances*') ? 'active' : '' }}" href="{{ route('hr.attendances.index') }}">
                                        <i class="fas fa-clock"></i>
                                        Attendance
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.performances*') ? 'active' : '' }}" href="{{ route('hr.performances.index') }}">
                                        <i class="fas fa-star"></i>
                                        Performance
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.trainings*') ? 'active' : '' }}" href="{{ route('hr.trainings.index') }}">
                                        <i class="fas fa-graduation-cap"></i>
                                        Training
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.recruitments*') ? 'active' : '' }}" href="{{ route('hr.recruitments.index') }}">
                                        <i class="fas fa-user-plus"></i>
                                        Recruitment
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.onboardings*') ? 'active' : '' }}" href="{{ route('hr.onboardings.index') }}">
                                        <i class="fas fa-user-check"></i>
                                        Onboarding
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.excuses*') ? 'active' : '' }}" href="{{ route('hr.excuses.index') }}">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Excuses
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.salary-confirmations*') ? 'active' : '' }}" href="{{ route('hr.salary-confirmations.index') }}">
                                        <i class="fas fa-money-bill-wave"></i>
                                        Salary Confirmations
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.compensations*') ? 'active' : '' }}" href="{{ route('hr.compensations.index') }}">
                                        <i class="fas fa-dollar-sign"></i>
                                        Compensation
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.documents*') ? 'active' : '' }}" href="{{ route('hr.documents.index') }}">
                                        <i class="fas fa-file-alt"></i>
                                        Documents
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.payrolls*') ? 'active' : '' }}" href="{{ route('hr.payrolls.index') }}">
                                        <i class="fas fa-calculator"></i>
                                        Payroll
                                    </a>
                                </li>
                                @if(config('hr.features.benefits_and_schedules'))
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.benefits*') ? 'active' : '' }}" href="{{ route('hr.benefits.index') }}">
                                        <i class="fas fa-gift"></i>
                                        Benefits
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.work-schedules*') ? 'active' : '' }}" href="{{ route('hr.work-schedules.index') }}">
                                        <i class="fas fa-calendar"></i>
                                        Work Schedules
                                    </a>
                                </li>
                                @endif
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.contracts*') ? 'active' : '' }}" href="{{ route('hr.contracts.index') }}">
                                        <i class="fas fa-file-contract"></i>
                                        Contracts
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.reports*') ? 'active' : '' }}" href="{{ route('hr.reports.index') }}">
                                        <i class="fas fa-chart-bar"></i>
                                        Reports
                                    </a>
                                </li>
@if(\Modules\HR\Support\HrRole::canAccessHrAdministration(auth()->user()->hrEmployee->hr_role))
                                <li class="nav-item">
                                    <div class="text-white-50 small px-3 py-2">
                                        <i class="fas fa-shield-alt me-2"></i>
                                        System Administration
                                    </div>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.audit-logs.dashboard') ? 'active' : '' }}" href="{{ route('hr.audit-logs.dashboard') }}">
                                        <i class="fas fa-tachometer-alt"></i>
                                        Audit Dashboard
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.audit-logs.index') ? 'active' : '' }}" href="{{ route('hr.audit-logs.index') }}">
                                        <i class="fas fa-list"></i>
                                        All Audit Logs
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.audit-logs.statistics') ? 'active' : '' }}" href="{{ route('hr.audit-logs.statistics') }}">
                                        <i class="fas fa-chart-bar"></i>
                                        Audit Statistics
                                    </a>
                                </li>
                            @endif
@elseif(\Modules\HR\Support\HrRole::isManager(auth()->user()->hrEmployee->hr_role))
                                <!-- Manager Team Management Section -->
                                <li class="nav-item">
                                    <div class="text-white-50 small px-3 py-2 mt-3">
                                        <i class="fas fa-users-cog me-2"></i>
                                        Team Management
                                    </div>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.manager.employees*') ? 'active' : '' }}" href="{{ route('hr.manager.employees.index') }}">
                                        <i class="fas fa-users"></i>
                                        My Team
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.leaves*') ? 'active' : '' }}" href="{{ route('hr.leaves.index') }}">
                                        <i class="fas fa-calendar-alt"></i>
                                        Leave Requests
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.manager.approvals') ? 'active' : '' }}" href="{{ route('hr.manager.approvals') }}">
                                        <i class="fas fa-user-check"></i>
                                        Pending Approvals
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.leave-balances*') ? 'active' : '' }}" href="{{ route('hr.leave-balances.index') }}">
                                        <i class="fas fa-balance-scale"></i>
                                        Leave Balances
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.excuses*') ? 'active' : '' }}" href="{{ route('hr.excuses.index') }}">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Excuse Requests
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.performances*') ? 'active' : '' }}" href="{{ route('hr.performances.index') }}">
                                        <i class="fas fa-star"></i>
                                        Performance Reviews
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.attendances*') ? 'active' : '' }}" href="{{ route('hr.attendances.index') }}">
                                        <i class="fas fa-clock"></i>
                                        Team Attendance
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.contracts*') ? 'active' : '' }}" href="{{ route('hr.contracts.index') }}">
                                        <i class="fas fa-file-contract"></i>
                                        Contracts
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('hr.reports*') ? 'active' : '' }}" href="{{ route('hr.reports.index') }}">
                                        <i class="fas fa-chart-bar"></i>
                                        Reports
                                    </a>
                                </li>

                            @else
                                <!-- Regular Employee (No additional management features) -->
                                <!-- Note: Personal info menu is already shown above for all roles -->
                            @endif
                        @endif
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Top Navigation -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
                    <div class="container-fluid">
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target=".sidebar">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                        
                        <div class="navbar-nav ms-auto">
                            @auth
                                <div class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                        @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->image)
                                            <img src="{{ asset('storage/' . auth()->user()->hrEmployee->image) }}" 
                                                 alt="{{ auth()->user()->name }}" 
                                                 class="rounded-circle me-2" 
                                                 style="width: 32px; height: 32px; object-fit: cover; border: 2px solid #fff;">
                                        @else
                                            <i class="fas fa-user-circle me-2" style="font-size: 24px;"></i>
                                        @endif
                                        <span>{{ auth()->user()->name }}</span>
                                    </a>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="POST" action="{{ route('custom.logout') }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="dropdown-item">Logout</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            @else
                                <a class="nav-link" href="{{ route('login') }}">Login</a>
                            @endauth
                        </div>
                    </div>
                </nav>

                <!-- Page Content -->
                <div class="container-fluid">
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

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    @include('hr::layouts._list-ordering')

    @stack('scripts')
</body>
</html>

