@extends('hr::layouts.app')

@section('title', 'Employee Details - ' . $employee->first_name . ' ' . $employee->last_name)

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                            <li class="breadcrumb-item active">My Profile</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ route('hr.employees.index') }}">Employees</a></li>
                            <li class="breadcrumb-item active">{{ $employee->first_name }} {{ $employee->last_name }}</li>
                        @endif
                    </ol>
                </div>
                <h4 class="page-title">
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                        My Profile
                    @else
                        Employee Details
                    @endif
                </h4>
            </div>
        </div>
    </div>

    <!-- Employee Header Card -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                @if($employee->image)
                                    <img src="/public/employee_images/{{ $employee->image }}" 
                                         alt="{{ $employee->first_name }}" class="rounded-circle mb-3" width="150" height="150"
                                         onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($employee->first_name . ' ' . $employee->last_name) }}&color=7F9CF5&background=EBF4FF&size=150'">
                                @else
                                    <img src="https://ui-avatars.com/api/?name={{ urlencode($employee->first_name . ' ' . $employee->last_name) }}&color=7F9CF5&background=EBF4FF&size=150" 
                                         alt="{{ $employee->first_name }}" class="rounded-circle mb-3" width="150" height="150">
                                @endif
                                <h4 class="mb-1">{{ $employee->first_name }} {{ $employee->last_name }}</h4>
                                <p class="text-muted mb-2">{{ $employee->employee_id }}</p>
                                @switch($employee->hr_role)
                                    @case('hr_team')
                                        <span class="badge bg-danger">HR Team</span>
                                        @break
                                    @case('manager')
                                        <span class="badge bg-warning">Manager</span>
                                        @break
                                    @case('director')
                                        <span class="badge bg-info">Director</span>
                                        @break
                                    @default
                                        <span class="badge bg-primary">Employee</span>
                                @endswitch
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="mb-3">Personal Information</h5>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td><strong>Email:</strong></td>
                                            <td>{{ $employee->email }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Phone:</strong></td>
                                            <td>{{ $employee->phone ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Date of Birth:</strong></td>
                                            <td>{{ $employee->date_of_birth ? $employee->date_of_birth->format('M d, Y') : 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Gender:</strong></td>
                                            <td>{{ ucfirst($employee->gender ?? 'N/A') }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Nationality:</strong></td>
                                            <td>{{ $employee->nationality ?? 'N/A' }}</td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h5 class="mb-3">Employment Information</h5>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td><strong>Branch:</strong></td>
                                            <td>{{ $employee->branch->name ?? 'N/A' }} @if($employee->branch && $employee->branch->is_head_office) <span class="badge bg-warning">Head Office</span> @endif</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Department:</strong></td>
                                            <td>{{ $employee->department->name ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Position:</strong></td>
                                            <td>{{ $employee->position->title ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Manager:</strong></td>
                                            <td>{{ $employee->manager ? $employee->manager->first_name . ' ' . $employee->manager->last_name : 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Hire Date:</strong></td>
                                            <td>{{ $employee->hire_date ? $employee->hire_date->format('M d, Y') : 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Social Insurance:</strong></td>
                                            <td>{{ $employee->social_insurance_status_name }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Status:</strong></td>
                                            <td>
                                                @switch($employee->employment_status)
                                                    @case('active')
                                                        <span class="badge bg-success">Active</span>
                                                        @break
                                                    @case('inactive')
                                                        <span class="badge bg-secondary">Inactive</span>
                                                        @break
                                                    @case('terminated')
                                                        <span class="badge bg-danger">Terminated</span>
                                                        @break
                                                    @case('resigned')
                                                        <span class="badge bg-warning">Resigned</span>
                                                        @break
                                                    @default
                                                        <span class="badge bg-secondary">{{ ucfirst($employee->employment_status) }}</span>
                                                @endswitch
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <div class="d-flex justify-content-between">
                        <div>
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                                <a href="{{ route('hr.employees.edit', $employee) }}" class="btn btn-primary">
                                    <i class="fas fa-edit"></i> Edit My Profile
                                </a>
                                <a href="{{ route('hr.dashboard.employee') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                                </a>
                            @else
                                <a href="{{ route('hr.employees.edit', $employee) }}" class="btn btn-primary">
                                    <i class="fas fa-edit"></i> Edit Employee
                                </a>
                                <a href="{{ route('hr.employees.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to Employees
                                </a>
                            @endif
                        </div>
                        <div>
                            <span class="text-muted">Last updated: {{ $employee->updated_at->format('M d, Y H:i') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('hr::partials.taskops-employee-stats', ['taskopsStats' => $taskopsStats ?? null, 'employee' => $employee, 'wrapperClass' => 'mt-3'])

    <!-- Related Contracts Section -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file-contract"></i>
                        Related Contracts
                    </h5>
                    <div class="card-tools">
                        @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                            <a href="{{ route('hr.contracts.create') }}?employee_id={{ $employee->id }}" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus"></i> New Contract
                            </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @if($contracts && $contracts->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Contract #</th>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Duration</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($contracts as $contract)
                                    <tr>
                                        <td><strong>{{ $contract->contract_number ?? 'N/A' }}</strong></td>
                                        <td>{{ $contract->title ?? 'Employment Contract' }}</td>
                                        <td>
                                            <span class="badge bg-info">{{ ucfirst(str_replace('_', ' ', $contract->type ?? 'standard')) }}</span>
                                        </td>
                                        <td>
                                            @switch($contract->status)
                                                @case('active')
                                                    <span class="badge bg-success">Active</span>
                                                    @break
                                                @case('expired')
                                                    <span class="badge bg-danger">Expired</span>
                                                    @break
                                                @case('draft')
                                                    <span class="badge bg-secondary">Draft</span>
                                                    @break
                                                @case('terminated')
                                                    <span class="badge bg-dark">Terminated</span>
                                                    @break
                                                @default
                                                    <span class="badge bg-secondary">{{ ucfirst($contract->status ?? 'Unknown') }}</span>
                                            @endswitch
                                            @if($contract->is_expiring_soon)
                                                <span class="badge bg-warning ms-1" title="Expires in {{ $contract->days_until_expiry }} days">
                                                    <i class="fas fa-exclamation-triangle"></i> Expiring Soon
                                                </span>
                                            @endif
                                        </td>
                                        <td>{{ $contract->start_date ? $contract->start_date->format('M d, Y') : 'N/A' }}</td>
                                        <td>
                                            @if($contract->end_date)
                                                {{ $contract->end_date->format('M d, Y') }}
                                                @if($contract->is_expired)
                                                    <span class="badge bg-danger ms-1">Expired</span>
                                                @endif
                                            @else
                                                <span class="text-muted">Indefinite</span>
                                            @endif
                                        </td>
                                        <td>{{ $contract->contract_duration ?? 'N/A' }}</td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('hr.contracts.show', $contract) }}" 
                                                   class="btn btn-sm btn-info" 
                                                   title="View Contract">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                                                    <a href="{{ route('hr.contracts.edit', $contract) }}" 
                                                       class="btn btn-sm btn-primary" 
                                                       title="Edit Contract">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    @if($contract->contract_file_path)
                                                        <a href="{{ route('hr.contracts.download', $contract) }}" 
                                                           class="btn btn-sm btn-success" 
                                                           title="Download Contract">
                                                            <i class="fas fa-download"></i>
                                                        </a>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-file-contract fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Contracts Found</h5>
                            <p class="text-muted mb-3">This employee doesn't have any contracts yet.</p>
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                                <a href="{{ route('hr.contracts.create') }}?employee_id={{ $employee->id }}" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Create First Contract
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection




























