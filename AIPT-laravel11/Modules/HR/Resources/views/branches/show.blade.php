@extends('hr::layouts.app')

@section('title', 'Branch Details - ' . $branch->name)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.branches.index') }}">Branches</a></li>
                        <li class="breadcrumb-item active">{{ $branch->name }}</li>
                    </ol>
                </div>
                <h4 class="page-title">Branch Details</h4>
            </div>
        </div>
    </div>

    <!-- Branch Header -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    @if($branch->is_head_office)
                                        <i class="fas fa-crown fa-3x text-warning"></i>
                                    @else
                                        <i class="fas fa-building fa-3x text-primary"></i>
                                    @endif
                                </div>
                                <div>
                                    <h2 class="mb-1">{{ $branch->name }}</h2>
                                    <p class="text-muted mb-2">{{ $branch->code }}</p>
                                    @if($branch->description)
                                        <p class="text-muted">{{ $branch->description }}</p>
                                    @endif
                                    <div class="d-flex gap-2">
                                        @if($branch->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Inactive</span>
                                        @endif
                                        @if($branch->is_head_office)
                                            <span class="badge bg-warning">
                                                <i class="fas fa-crown"></i> Head Office
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="btn-group" role="group">
                                <a href="{{ route('hr.branches.edit', $branch) }}" class="btn btn-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                @if(!$branch->is_head_office)
                                    <form action="{{ route('hr.branches.set-head-office', $branch) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-warning">
                                            <i class="fas fa-crown"></i> Set as Head Office
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('hr.branches.toggle-status', $branch) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-{{ $branch->is_active ? 'danger' : 'success' }}">
                                        <i class="fas fa-{{ $branch->is_active ? 'times' : 'check' }}"></i>
                                        {{ $branch->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $stats['total_employees'] }}</h4>
                            <p class="mb-0">Total Employees</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $stats['active_employees'] }}</h4>
                            <p class="mb-0">Active Employees</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-user-check fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $stats['departments'] }}</h4>
                            <p class="mb-0">Departments</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-sitemap fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">${{ number_format($stats['avg_salary'], 0) }}</h4>
                            <p class="mb-0">Avg Salary</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-dollar-sign fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Branch Information -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle"></i> Branch Information
                    </h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td><strong>Name:</strong></td>
                            <td>{{ $branch->name }}</td>
                        </tr>
                        <tr>
                            <td><strong>Code:</strong></td>
                            <td>{{ $branch->code }}</td>
                        </tr>
                        @if($branch->description)
                        <tr>
                            <td><strong>Description:</strong></td>
                            <td>{{ $branch->description }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td><strong>Status:</strong></td>
                            <td>
                                @if($branch->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-danger">Inactive</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Type:</strong></td>
                            <td>
                                @if($branch->is_head_office)
                                    <span class="badge bg-warning">Head Office</span>
                                @else
                                    <span class="badge bg-secondary">Branch</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Location Information -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-map-marker-alt"></i> Location
                    </h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        @if($branch->address)
                        <tr>
                            <td><strong>Address:</strong></td>
                            <td>{{ $branch->address }}</td>
                        </tr>
                        @endif
                        @if($branch->city)
                        <tr>
                            <td><strong>City:</strong></td>
                            <td>{{ $branch->city }}</td>
                        </tr>
                        @endif
                        @if($branch->state)
                        <tr>
                            <td><strong>State:</strong></td>
                            <td>{{ $branch->state }}</td>
                        </tr>
                        @endif
                        @if($branch->country)
                        <tr>
                            <td><strong>Country:</strong></td>
                            <td>{{ $branch->country }}</td>
                        </tr>
                        @endif
                        @if($branch->postal_code)
                        <tr>
                            <td><strong>Postal Code:</strong></td>
                            <td>{{ $branch->postal_code }}</td>
                        </tr>
                        @endif
                        @if($branch->phone)
                        <tr>
                            <td><strong>Phone:</strong></td>
                            <td>{{ $branch->phone }}</td>
                        </tr>
                        @endif
                        @if($branch->email)
                        <tr>
                            <td><strong>Email:</strong></td>
                            <td>{{ $branch->email }}</td>
                        </tr>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Manager Information -->
    @if($branch->manager_name)
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user-tie"></i> Manager Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <strong>Name:</strong><br>
                            {{ $branch->manager_name }}
                        </div>
                        @if($branch->manager_email)
                        <div class="col-md-4">
                            <strong>Email:</strong><br>
                            <a href="mailto:{{ $branch->manager_email }}">{{ $branch->manager_email }}</a>
                        </div>
                        @endif
                        @if($branch->manager_phone)
                        <div class="col-md-4">
                            <strong>Phone:</strong><br>
                            <a href="tel:{{ $branch->manager_phone }}">{{ $branch->manager_phone }}</a>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Operating Hours -->
    @if($branch->opening_time || $branch->closing_time || $branch->working_days)
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-clock"></i> Operating Hours
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @if($branch->opening_time && $branch->closing_time)
                        <div class="col-md-6">
                            <strong>Hours:</strong><br>
                            {{ $branch->operating_hours }}
                        </div>
                        @endif
                        @if($branch->working_days)
                        <div class="col-md-6">
                            <strong>Working Days:</strong><br>
                            {{ $branch->working_days_string }}
                        </div>
                        @endif
                    </div>
                    @if($branch->isOpenNow())
                        <div class="alert alert-success mt-3 mb-0">
                            <i class="fas fa-check-circle"></i> Branch is currently open
                        </div>
                    @else
                        <div class="alert alert-warning mt-3 mb-0">
                            <i class="fas fa-clock"></i> Branch is currently closed
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Recent Employees -->
    @if($recentEmployees->count() > 0)
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-users"></i> Recent Employees
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Position</th>
                                    <th>Status</th>
                                    <th>Hire Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentEmployees as $employee)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            @if($employee->image)
                                                <img src="{{ asset('storage/' . $employee->image) }}" 
                                                     alt="{{ $employee->first_name }}" class="rounded-circle me-2" width="30" height="30">
                                            @else
                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" 
                                                     style="width: 30px; height: 30px; font-size: 12px;">
                                                    {{ substr($employee->first_name, 0, 1) }}{{ substr($employee->last_name, 0, 1) }}
                                                </div>
                                            @endif
                                            <div>
                                                <div class="font-weight-bold">{{ $employee->first_name }} {{ $employee->last_name }}</div>
                                                <small class="text-muted">{{ $employee->employee_id }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $employee->department->name ?? 'N/A' }}</td>
                                    <td>{{ $employee->position->title ?? 'N/A' }}</td>
                                    <td>
                                        @switch($employee->employment_status)
                                            @case('active')
                                                <span class="badge bg-success">Active</span>
                                                @break
                                            @case('inactive')
                                                <span class="badge bg-warning">Inactive</span>
                                                @break
                                            @default
                                                <span class="badge bg-secondary">{{ ucfirst($employee->employment_status) }}</span>
                                        @endswitch
                                    </td>
                                    <td>{{ $employee->hire_date ? $employee->hire_date->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($stats['total_employees'] > 10)
                        <div class="text-center mt-3">
                            <a href="{{ route('hr.employees.index', ['branch' => $branch->id]) }}" class="btn btn-outline-primary">
                                View All Employees
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
