@extends('hr::layouts.app')

@section('title', 'Leave Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-calendar-alt text-primary me-2"></i>
                        Leave Management
                    </h1>
                    <p class="text-muted mb-0">Manage employee leave requests and approvals</p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hasRole('employee'))
                        <a href="{{ route('hr.leaves.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            Request Leave
                        </a>
                    @endif
                    <a href="{{ route('hr.leaves.export') }}" class="btn btn-outline-success">
                        <i class="fas fa-download me-2"></i>
                        Export CSV
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Pending Requests
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['pending'] ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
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
                                Approved
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['approved'] ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Rejected
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['rejected'] ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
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
                                This Month
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['this_month'] ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-filter me-2"></i>
                        Search & Filters
                    </h6>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.leaves.index') }}" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}" 
                                   class="form-control" placeholder="Employee name or ID">
                        </div>
                        
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="">All Statuses</option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="manager_approved" {{ request('status') == 'manager_approved' ? 'selected' : '' }}>Manager Approved</option>
                                <option value="hr_approved" {{ request('status') == 'hr_approved' ? 'selected' : '' }}>HR Approved</option>
                                <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="type" class="form-label">Leave Type</label>
                            <select name="type" id="type" class="form-select">
                                <option value="">All Types</option>
                                @foreach(\Modules\HR\Entities\LeaveType::allByCode() as $typeOption)
                                    <option value="{{ $typeOption->code }}" {{ request('type') == $typeOption->code ? 'selected' : '' }}>{{ $typeOption->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="date_from" class="form-label">From Date</label>
                            <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" 
                                   class="form-control">
                        </div>
                        
                        <div class="col-md-2">
                            <label for="date_to" class="form-label">To Date</label>
                            <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}" 
                                   class="form-control">
                        </div>
                        
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Leaves Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-list me-2"></i>
                        Leave Requests
                    </h6>
                    <div class="text-muted">
                        Total: {{ $leaves->total() }} records
                    </div>
                </div>
                <div class="card-body">
                    @if($leaves->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Leave Details</th>
                                        <th>Department</th>
                                        <th>Status</th>
                                        <th>Manager</th>
                                        <th>Applied On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($leaves as $leave)
                                        @if($leave->employee)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-3">
                                                        <img src="{{ $leave->employee->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($leave->employee->first_name . ' ' . $leave->employee->last_name) . '&color=7F9CF5&background=EBF4FF' }}" 
                                                             alt="{{ $leave->employee->first_name }}" class="rounded-circle" width="40">
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-primary">
                                                            <a href="{{ route('hr.employees.show', $leave->employee->id) }}" class="text-decoration-none">
                                                                {{ $leave->employee->first_name }} {{ $leave->employee->last_name }}
                                                            </a>
                                                        </div>
                                                        <div class="text-muted small">{{ $leave->employee->email }}</div>
                                                        <div class="text-muted small">{{ $leave->employee->position->title ?? 'N/A' }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="mb-2">
                                                    <span class="badge bg-{{ $leave->leave_type === 'vacation' ? 'success' : ($leave->leave_type === 'sick_leave' ? 'danger' : 'info') }} text-white">
                                                        {{ $leave->leave_type_name }}
                                                    </span>
                                                </div>
                                                <div class="text-muted small">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    {{ $leave->start_date->format('M d') }} - {{ $leave->end_date->format('M d, Y') }}
                                                </div>
                                                <div class="text-muted small">
                                                    <i class="fas fa-clock me-1"></i>
                                                    {{ $leave->total_days }} days
                                                </div>
                                                @if($leave->reason)
                                                    <div class="text-muted small mt-1" title="{{ $leave->reason }}">
                                                        <i class="fas fa-comment me-1"></i>
                                                        {{ Str::limit($leave->reason, 50) }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="text-muted">{{ $leave->employee->department->name ?? 'N/A' }}</div>
                                            </td>
                                            <td>
                                                @if($leave->status === 'pending')
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="fas fa-clock me-1"></i>
                                                        Pending
                                                    </span>
                                                @elseif($leave->status === 'manager_approved')
                                                    <span class="badge bg-info text-white">
                                                        <i class="fas fa-user-check me-1"></i>
                                                        Manager Approved
                                                    </span>
                                                @elseif($leave->status === 'hr_approved')
                                                    <span class="badge bg-success text-white">
                                                        <i class="fas fa-check-circle me-1"></i>
                                                        HR Approved
                                                    </span>
                                                @elseif($leave->status === 'approved')
                                                    <span class="badge bg-success text-white">
                                                        <i class="fas fa-check-circle me-1"></i>
                                                        Approved
                                                    </span>
                                                @elseif($leave->status === 'rejected')
                                                    <span class="badge bg-danger text-white">
                                                        <i class="fas fa-times-circle me-1"></i>
                                                        Rejected
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($leave->manager)
                                                    <div class="text-muted">{{ $leave->manager->first_name }} {{ $leave->manager->last_name }}</div>
                                                    <div class="text-muted small">{{ $leave->manager->position->title ?? '' }}</div>
                                                @else
                                                    <span class="text-muted small">No Manager</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="text-muted">{{ $leave->created_at->format('M d, Y') }}</div>
                                                <div class="text-muted small">{{ $leave->created_at->format('g:i A') }}</div>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.leaves.show', $leave->id) }}" 
                                                       class="btn btn-sm btn-outline-primary" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    
                                                        @if($leave->canBeDecidedBy(auth()->user()->hrEmployee))
                                                            <button onclick="approveLeave({{ $leave->id }})" 
                                                                    class="btn btn-sm btn-outline-success" title="Approve">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            <button onclick="rejectLeave({{ $leave->id }})" 
                                                                    class="btn btn-sm btn-outline-danger" title="Reject">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        @endif
                                                    
                                                    @if(\Modules\HR\Support\HrRole::isHrTeam(auth()->user()->hrEmployee?->hr_role))
                                                        <a href="{{ route('hr.leaves.edit', $leave->id) }}" 
                                                           class="btn btn-sm btn-outline-warning" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        @if($leaves->hasPages())
                            <div class="d-flex justify-content-center mt-4">
                                {{ $leaves->links() }}
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No leave requests found</h5>
                            <p class="text-muted">There are no leave requests matching your criteria.</p>
                            @if(auth()->user()->hasRole('employee'))
                                <a href="{{ route('hr.leaves.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Request Your First Leave
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@include('hr::leaves._decision')
@endsection

@push('scripts')
<script>
// Auto-submit form when filters change
document.addEventListener('DOMContentLoaded', function() {
    const filterInputs = document.querySelectorAll('#status, #type, #date_from, #date_to');
    filterInputs.forEach(input => {
        input.addEventListener('change', function() {
            this.closest('form').submit();
        });
    });
});
</script>
@endpush
