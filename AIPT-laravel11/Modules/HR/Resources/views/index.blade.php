@extends('hr::layouts.app')

@section('title', 'HR Dashboard')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active">HR Dashboard</li>
                    </ol>
                </div>
                <h4 class="page-title">HR Dashboard</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center">
                                <div class="avatar-lg mx-auto mb-3">
                                    <div class="avatar-title bg-primary rounded-circle">
                                        <i class="fas fa-users fa-2x text-white"></i>
                                    </div>
                                </div>
                                <h4>HR Team Dashboard</h4>
                                <p class="text-muted">Manage employees, departments, and HR operations</p>
                                <a href="{{ route('hr.dashboard.hr-team') }}" class="btn btn-primary">Access HR Dashboard</a>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="text-center">
                                <div class="avatar-lg mx-auto mb-3">
                                    <div class="avatar-title bg-success rounded-circle">
                                        <i class="fas fa-user-tie fa-2x text-white"></i>
                                    </div>
                                </div>
                                <h4>Manager Dashboard</h4>
                                <p class="text-muted">Manage team, approve requests, and monitor performance</p>
                                <a href="{{ route('hr.dashboard.manager') }}" class="btn btn-success">Access Manager Dashboard</a>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="text-center">
                                <div class="avatar-lg mx-auto mb-3">
                                    <div class="avatar-title bg-info rounded-circle">
                                        <i class="fas fa-user fa-2x text-white"></i>
                                    </div>
                                </div>
                                <h4>Employee Dashboard</h4>
                                <p class="text-muted">View profile, submit requests, and track progress</p>
                                <a href="{{ route('hr.dashboard.employee') }}" class="btn btn-info">Access Employee Dashboard</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Quick Actions</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.employees.index') }}" class="btn btn-outline-primary btn-lg w-100">
                                    <i class="fas fa-users mb-2"></i><br>
                                    Manage Employees
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.departments.index') }}" class="btn btn-outline-success btn-lg w-100">
                                    <i class="fas fa-building mb-2"></i><br>
                                    Manage Departments
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.leaves.index') }}" class="btn btn-outline-warning btn-lg w-100">
                                    <i class="fas fa-calendar-alt mb-2"></i><br>
                                    Leave Management
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.attendances.index') }}" class="btn btn-outline-info btn-lg w-100">
                                    <i class="fas fa-clock mb-2"></i><br>
                                    Attendance
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.performances.index') }}" class="btn btn-outline-secondary btn-lg w-100">
                                    <i class="fas fa-chart-line mb-2"></i><br>
                                    Performance
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.trainings.index') }}" class="btn btn-outline-dark btn-lg w-100">
                                    <i class="fas fa-graduation-cap mb-2"></i><br>
                                    Training
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.recruitments.index') }}" class="btn btn-outline-purple btn-lg w-100">
                                    <i class="fas fa-user-plus mb-2"></i><br>
                                    Recruitment
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center mb-3">
                                <a href="{{ route('hr.reports.index') }}" class="btn btn-outline-danger btn-lg w-100">
                                    <i class="fas fa-chart-bar mb-2"></i><br>
                                    Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">System Status</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="avatar-sm mx-auto mb-2">
                                    <div class="avatar-title bg-success rounded-circle">
                                        <i class="fas fa-database text-white"></i>
                                    </div>
                                </div>
                                <h6>Database</h6>
                                <span class="badge bg-success">Connected</span>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="avatar-sm mx-auto mb-2">
                                    <div class="avatar-title bg-success rounded-circle">
                                        <i class="fas fa-server text-white"></i>
                                    </div>
                                </div>
                                <h6>Server</h6>
                                <span class="badge bg-success">Online</span>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="avatar-sm mx-auto mb-2">
                                    <div class="avatar-title bg-success rounded-circle">
                                        <i class="fas fa-shield-alt text-white"></i>
                                    </div>
                                </div>
                                <h6>Security</h6>
                                <span class="badge bg-success">Secure</span>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="avatar-sm mx-auto mb-2">
                                    <div class="avatar-title bg-success rounded-circle">
                                        <i class="fas fa-sync text-white"></i>
                                    </div>
                                </div>
                                <h6>Sync</h6>
                                <span class="badge bg-success">Up to Date</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Add any JavaScript functionality here
    console.log('HR Dashboard loaded successfully');
});
</script>
@endpush
