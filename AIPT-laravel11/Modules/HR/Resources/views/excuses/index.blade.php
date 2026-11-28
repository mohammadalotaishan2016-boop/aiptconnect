@extends('hr::layouts.app')

@section('title', 'Excuse Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-exclamation-triangle text-primary me-2"></i>
                        Excuse Management
                    </h1>
                    <p class="text-muted mb-0">Manage employee excuses and approvals</p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee)
                        <a href="{{ route('hr.excuses.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            Request Excuse
                        </a>
                    @endif
                    <a href="{{ route('hr.excuses.monthly-limit') }}" class="btn btn-outline-info">
                        <i class="fas fa-calendar me-2"></i>
                        Monthly Limit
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
                                Total Excuses
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $excuses->total() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-list fa-2x text-gray-300"></i>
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
                                Pending
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $excuses->where('status', 'pending')->count() }}</div>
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
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $excuses->where('status', 'approved')->count() }}</div>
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
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $excuses->where('status', 'rejected')->count() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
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
                        <i class="fas fa-search me-2"></i>
                        Search & Filters
                    </h6>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.excuses.index') }}" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="{{ request('search') }}" placeholder="Employee name or ID">
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="type" class="form-label">Type</label>
                            <select class="form-control" id="type" name="type">
                                <option value="">All Types</option>
                                <option value="late_arrival" {{ request('type') == 'late_arrival' ? 'selected' : '' }}>Late Arrival</option>
                                <option value="early_departure" {{ request('type') == 'early_departure' ? 'selected' : '' }}>Early Departure</option>
                                <option value="absence" {{ request('type') == 'absence' ? 'selected' : '' }}>Absence</option>
                                <option value="other" {{ request('type') == 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="{{ request('date') }}">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>
                                Search
                            </button>
                            <a href="{{ route('hr.excuses.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>
                                Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Excuses Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-list me-2"></i>
                        Excuses
                    </h6>
                    <div class="text-muted">
                        Showing {{ $excuses->firstItem() ?? 0 }} to {{ $excuses->lastItem() ?? 0 }} of {{ $excuses->total() }} results
                    </div>
                </div>
                <div class="card-body">
                    @if($excuses->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Duration</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Applied</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($excuses as $excuse)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm me-3">
                                                        @if($excuse->employee)
                                                            <img src="{{ $excuse->employee->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($excuse->employee->first_name . ' ' . $excuse->employee->last_name) . '&color=7F9CF5&background=EBF4FF' }}" 
                                                                 alt="{{ $excuse->employee->first_name }}" class="rounded-circle" width="40">
                                                        @else
                                                            <img src="https://ui-avatars.com/api/?name=Unknown&color=999&background=EEE" 
                                                                 alt="Unknown" class="rounded-circle" width="40">
                                                        @endif
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-primary">
                                                            <a href="{{ route('hr.excuses.show', $excuse) }}" class="text-decoration-none">
                                                                @if($excuse->employee)
                                                                    {{ $excuse->employee->first_name }} {{ $excuse->employee->last_name }}
                                                                @else
                                                                    <span class="text-muted">Unknown Employee (Deleted)</span>
                                                                @endif
                                                            </a>
                                                        </div>
                                                        <div class="text-muted small">{{ $excuse->employee->employee_id ?? 'N/A' }}</div>
                                                        <div class="text-muted small">{{ $excuse->employee->department->name ?? 'N/A' }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                                                        <span class="badge bg-info text-white">
                                            {{ ucwords(str_replace('_', ' ', $excuse->type)) }}
                                        </span>
                                                @if($excuse->priority === 'high')
                                                    <span class="badge bg-danger text-white ms-1">High</span>
                                                @elseif($excuse->priority === 'normal')
                                                    <span class="badge bg-warning text-dark ms-1">Normal</span>
                                                @else
                                                    <span class="badge bg-secondary text-white ms-1">Low</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="text-muted">{{ $excuse->date ? $excuse->date->format('M d, Y') : 'N/A' }}</div>
                                                <div class="text-muted small">
                                                    @if($excuse->start_time && $excuse->end_time)
                                                        {{ \Carbon\Carbon::parse($excuse->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($excuse->end_time)->format('H:i') }}
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                @if($excuse->duration_hours)
                                                    {{ $excuse->duration_hours }} hours
                                                @else
                                                    N/A
                                                @endif
                                            </td>
                                            <td>
                                                <div class="text-truncate" style="max-width: 200px;" title="{{ $excuse->reason }}">
                                                    {{ $excuse->reason }}
                                                </div>
                                            </td>
                                            <td>
                                                @if($excuse->status === 'pending')
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="fas fa-clock me-1"></i>
                                                        Pending
                                                    </span>
                                                @elseif($excuse->status === 'approved')
                                                    <span class="badge bg-success text-white">
                                                        <i class="fas fa-check-circle me-1"></i>
                                                        Approved
                                                    </span>
                                                @elseif($excuse->status === 'rejected')
                                                    <span class="badge bg-danger text-white">
                                                        <i class="fas fa-times-circle me-1"></i>
                                                        Rejected
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="text-muted">{{ $excuse->created_at ? $excuse->created_at->format('M d, Y') : 'N/A' }}</div>
                                                <div class="text-muted small">
                                                    @if($excuse->created_at)
                                                        {{ $excuse->created_at->diffForHumans() }}
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.excuses.show', $excuse) }}" 
                                                       class="btn btn-sm btn-outline-primary" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @if($excuse->status === 'pending' && auth()->user()->hrEmployee && 
                                                        (auth()->user()->hrEmployee?->canApproveHrRequests() && 
                                                         (auth()->user()->hrEmployee->isDepartmentScoped() && 
                                                          $excuse->employee->department_id === auth()->user()->hrEmployee->department_id)))
                                                        <button type="button" class="btn btn-sm btn-outline-success" 
                                                                onclick="approveExcuse({{ $excuse->id }})" title="Approve">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                onclick="rejectExcuse({{ $excuse->id }})" title="Reject">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    @endif
                                                    @if($excuse->status === 'pending' && auth()->user()->hrEmployee && 
                                                        $excuse->employee_id === auth()->user()->hrEmployee->id)
                                                        <a href="{{ route('hr.excuses.edit', $excuse) }}" 
                                                           class="btn btn-sm btn-outline-warning" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                onclick="deleteExcuse({{ $excuse->id }})" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        @if($excuses->hasPages())
                            <div class="d-flex justify-content-center mt-4">
                                {{ $excuses->links() }}
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-exclamation-triangle fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No excuses found</h5>
                            <p class="text-muted">No excuses match your current search criteria.</p>
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                                <a href="{{ route('hr.excuses.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Request Your First Excuse
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Approve Excuse Modal -->
<div class="modal fade" id="approveExcuseModal" tabindex="-1" aria-labelledby="approveExcuseModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="approveExcuseModalLabel">Approve Excuse</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="approveExcuseForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="approval_notes" class="form-label">Approval Notes (Optional)</label>
                        <textarea class="form-control" id="approval_notes" name="approval_notes" rows="3" 
                                  placeholder="Add any notes about this approval..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-2"></i>
                        Approve Excuse
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Excuse Modal -->
<div class="modal fade" id="rejectExcuseModal" tabindex="-1" aria-labelledby="rejectExcuseModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rejectExcuseModalLabel">Reject Excuse</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="rejectExcuseForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="rejection_reason" class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" 
                                  placeholder="Please provide a reason for rejection..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times me-2"></i>
                        Reject Excuse
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Excuse Modal -->
<div class="modal fade" id="deleteExcuseModal" tabindex="-1" aria-labelledby="deleteExcuseModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteExcuseModalLabel">Delete Excuse</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this excuse? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteExcuseForm" method="POST" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i>
                        Delete Excuse
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function approveExcuse(excuseId) {
    const form = document.getElementById('approveExcuseForm');
    form.action = `{{ route('hr.excuses.index') }}/${excuseId}/approve`;
    
    const modal = new bootstrap.Modal(document.getElementById('approveExcuseModal'));
    modal.show();
}

function rejectExcuse(excuseId) {
    const form = document.getElementById('rejectExcuseForm');
    form.action = `{{ route('hr.excuses.index') }}/${excuseId}/reject`;
    
    const modal = new bootstrap.Modal(document.getElementById('rejectExcuseModal'));
    modal.show();
}

function deleteExcuse(excuseId) {
    const form = document.getElementById('deleteExcuseForm');
    form.action = `{{ route('hr.excuses.index') }}/${excuseId}`;
    
    const modal = new bootstrap.Modal(document.getElementById('deleteExcuseModal'));
    modal.show();
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('Excuses index loaded successfully');
});
</script>
@endpush
