@extends('hr::layouts.app')

@section('title', 'My Team Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-users text-primary me-2"></i>
                        My Team Management
                    </h1>
                    <p class="text-muted mb-0">Manage and monitor your team members</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hr.dashboard.manager') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Team Statistics -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Team Size
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $employees->count() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Active Members
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $employees->where('employment_status', 'active')->count() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-check fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                On Leave Today
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $employees->where('employment_status', 'on_leave')->count() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending Approvals
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">0</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Team Members Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-list me-2"></i>
                        Team Members
                    </h6>
                    <div class="text-muted">
                        Total: {{ $employees->count() }} members
                    </div>
                </div>
                <div class="card-body">
                    @if($employees->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Position</th>
                                        <th>Contact</th>
                                        <th>Status</th>
                                        <th>Hire Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($employees as $employee)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-3">
                                                        <img src="{{ $employee->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($employee->first_name . ' ' . $employee->last_name) . '&color=7F9CF5&background=EBF4FF' }}" 
                                                             alt="{{ $employee->first_name }}" class="rounded-circle" width="40">
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-primary">
                                                            <a href="{{ route('hr.manager.employees.show', $employee) }}" class="text-decoration-none">
                                                                {{ $employee->first_name }} {{ $employee->last_name }}
                                                            </a>
                                                        </div>
                                                        <div class="text-muted small">ID: {{ $employee->employee_id ?? 'N/A' }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="text-muted">{{ $employee->position->title ?? 'N/A' }}</div>
                                                <div class="text-muted small">{{ $employee->department->name ?? 'N/A' }}</div>
                                            </td>
                                            <td>
                                                <div class="text-muted">{{ $employee->email }}</div>
                                                <div class="text-muted small">{{ $employee->phone ?? 'N/A' }}</div>
                                            </td>
                                            <td>
                                                @if($employee->employment_status === 'active')
                                                    <span class="badge bg-success text-white">
                                                        <i class="fas fa-check-circle me-1"></i>
                                                        Active
                                                    </span>
                                                @elseif($employee->employment_status === 'on_leave')
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="fas fa-calendar-alt me-1"></i>
                                                        On Leave
                                                    </span>
                                                @elseif($employee->employment_status === 'terminated')
                                                    <span class="badge bg-danger text-white">
                                                        <i class="fas fa-times-circle me-1"></i>
                                                        Terminated
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary text-white">
                                                        {{ ucfirst($employee->employment_status) }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="text-muted">{{ $employee->hire_date ? $employee->hire_date->format('M d, Y') : 'N/A' }}</div>
                                                <div class="text-muted small">
                                                    @if($employee->hire_date)
                                                        {{ $employee->hire_date->diffForHumans() }}
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.manager.employees.show', $employee) }}" 
                                                       class="btn btn-sm btn-outline-primary" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('hr.manager.employees.performance', $employee) }}" 
                                                       class="btn btn-sm btn-outline-warning" title="Performance">
                                                        <i class="fas fa-star"></i>
                                                    </a>
                                                    <a href="{{ route('hr.manager.employees.attendance', $employee) }}" 
                                                       class="btn btn-sm btn-outline-info" title="Attendance">
                                                        <i class="fas fa-clock"></i>
                                                    </a>
                                                    <a href="{{ route('hr.manager.employees.leaves', $employee) }}" 
                                                       class="btn btn-sm btn-outline-success" title="Leaves">
                                                        <i class="fas fa-calendar"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        @if($employees->hasPages())
                            <div class="d-flex justify-content-center mt-4">
                                {{ $employees->links() }}
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No team members found</h5>
                            <p class="text-muted">You don't have any team members assigned to your department yet.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize any JavaScript functionality here
    console.log('Manager employees index loaded successfully');
});
</script>
@endpush
































