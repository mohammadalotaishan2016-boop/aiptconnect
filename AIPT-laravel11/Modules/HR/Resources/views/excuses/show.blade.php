@extends('hr::layouts.app')

@section('title', 'Excuse Details')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-eye text-primary me-2"></i>
                        Excuse Details
                    </h1>
                    <p class="text-muted mb-0">View excuse request information</p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                        <a href="{{ route('hr.employee.leaves') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Dashboard
                        </a>
                    @else
                        <a href="{{ route('hr.excuses.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Excuses
                        </a>
                    @endif
                    @if($excuse->status === 'pending' && auth()->user()->hrEmployee && 
                        $excuse->employee_id === auth()->user()->hrEmployee->id)
                        <a href="{{ route('hr.excuses.edit', $excuse) }}" class="btn btn-warning">
                            <i class="fas fa-edit me-2"></i>
                            Edit
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Excuse Information -->
        <div class="col-md-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle me-2"></i>
                        Excuse Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Excuse Type:</strong></td>
                                    <td>
                                        <span class="badge bg-info text-white">
                                            {{ ucwords(str_replace('_', ' ', $excuse->type)) }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Priority:</strong></td>
                                    <td>
                                        @if($excuse->priority === 'high')
                                            <span class="badge bg-danger text-white">High</span>
                                        @elseif($excuse->priority === 'normal')
                                            <span class="badge bg-warning text-dark">Normal</span>
                                        @else
                                            <span class="badge bg-secondary text-white">Low</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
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
                                </tr>
                                                                    <tr>
                                        <td><strong>Excuse Date:</strong></td>
                                        <td>{{ $excuse->date ? $excuse->date->format('M d, Y') : 'N/A' }}</td>
                                    </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Duration:</strong></td>
                                    <td>{{ $excuse->duration_hours ? $excuse->duration_hours . ' hours' : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Start Time:</strong></td>
                                    <td>{{ $excuse->start_time ? \Carbon\Carbon::parse($excuse->start_time)->format('H:i') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>End Time:</strong></td>
                                    <td>{{ $excuse->end_time ? \Carbon\Carbon::parse($excuse->end_time)->format('H:i') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Applied On:</strong></td>
                                    <td>{{ $excuse->created_at ? $excuse->created_at->format('M d, Y H:i') : 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <hr>

                    <!-- Reason -->
                    <div class="mb-3">
                        <h6 class="text-primary">Reason</h6>
                        <p class="mb-0">{{ $excuse->reason }}</p>
                    </div>

                    <!-- Supporting Documents -->
                    @if($excuse->supporting_documents)
                        <div class="mb-3">
                            <h6 class="text-primary">Supporting Documents</h6>
                            <p class="mb-0">{{ $excuse->supporting_documents }}</p>
                        </div>
                    @endif

                    <!-- Additional Notes -->
                    @if($excuse->additional_notes)
                        <div class="mb-3">
                            <h6 class="text-primary">Additional Notes</h6>
                            <p class="mb-0">{{ $excuse->additional_notes }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Approval Information -->
            @if($excuse->status !== 'pending')
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-check-circle me-2"></i>
                            Approval Information
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            @if($excuse->status === 'approved')
                                                <span class="badge bg-success text-white">Approved</span>
                                            @else
                                                <span class="badge bg-danger text-white">Rejected</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Processed By:</strong></td>
                                        <td>
                                            @if($excuse->approved_by)
                                                {{ $excuse->approvedBy->first_name ?? 'N/A' }} {{ $excuse->approvedBy->last_name ?? '' }}
                                            @elseif($excuse->rejected_by)
                                                {{ $excuse->rejectedBy->first_name ?? 'N/A' }} {{ $excuse->rejectedBy->last_name ?? '' }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Processed On:</strong></td>
                                        <td>
                                            @if($excuse->approved_at)
                                                {{ $excuse->approved_at->format('M d, Y H:i') }}
                                            @elseif($excuse->rejected_at)
                                                {{ $excuse->rejected_at->format('M d, Y H:i') }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Notes:</strong></td>
                                        <td>
                                            @if($excuse->approval_notes)
                                                {{ $excuse->approval_notes }}
                                            @elseif($excuse->rejection_reason)
                                                {{ $excuse->rejection_reason }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Employee Information -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-user me-2"></i>
                        Employee Information
                    </h6>
                </div>
                <div class="card-body">
                    @if($excuse->employee)
                        <div class="d-flex align-items-center mb-3">
                            <div class="avatar-sm me-3">
                                <img src="{{ $excuse->employee->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($excuse->employee->first_name . ' ' . $excuse->employee->last_name) . '&color=7F9CF5&background=EBF4FF' }}" 
                                     alt="{{ $excuse->employee->first_name }}" class="rounded-circle" width="40">
                            </div>
                            <div>
                                <div class="font-weight-bold">{{ $excuse->employee->first_name }} {{ $excuse->employee->last_name }}</div>
                                <small class="text-muted">{{ $excuse->employee->position->title ?? 'N/A' }}</small>
                            </div>
                        </div>
                        
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td><strong>Employee ID:</strong></td>
                                <td>{{ $excuse->employee->employee_id ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Department:</strong></td>
                                <td>{{ $excuse->employee->department->name ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td>{{ $excuse->employee->email }}</td>
                            </tr>
                        </table>
                    @else
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Employee Deleted:</strong> The employee who submitted this excuse has been removed from the system.
                        </div>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td><strong>Employee ID:</strong></td>
                                <td><span class="text-muted">Unknown (Record Deleted)</span></td>
                            </tr>
                        </table>
                    @endif
                </div>
            </div>

            <!-- Quick Actions -->
            @if($excuse->status === 'pending')
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-bolt me-2"></i>
                            Quick Actions
                        </h6>
                    </div>
                    <div class="card-body">
                        @if(auth()->user()->hrEmployee && 
                            (auth()->user()->hrEmployee->hr_role === 'hr_team' || 
                             (auth()->user()->hrEmployee->hr_role === 'manager' && 
                              $excuse->employee->department_id === auth()->user()->hrEmployee->department_id)))
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-success" onclick="approveExcuse()">
                                    <i class="fas fa-check me-2"></i>
                                    Approve
                                </button>
                                <button type="button" class="btn btn-danger" onclick="rejectExcuse()">
                                    <i class="fas fa-times me-2"></i>
                                    Reject
                                </button>
                            </div>
                        @endif
                        
                        @if(auth()->user()->hrEmployee && $excuse->employee_id === auth()->user()->hrEmployee->id)
                            <div class="d-grid gap-2 mt-2">
                                <a href="{{ route('hr.excuses.edit', $excuse) }}" class="btn btn-warning">
                                    <i class="fas fa-edit me-2"></i>
                                    Edit
                                </a>
                                <button type="button" class="btn btn-danger" onclick="deleteExcuse()">
                                    <i class="fas fa-trash me-2"></i>
                                    Delete
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Excuse History -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-history me-2"></i>
                        Timeline
                    </h6>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-marker bg-primary"></div>
                            <div class="timeline-content">
                                <h6 class="timeline-title">Excuse Requested</h6>
                                <p class="timeline-text">{{ $excuse->created_at ? $excuse->created_at->format('M d, Y H:i') : 'N/A' }}</p>
                            </div>
                        </div>
                        
                        @if($excuse->status === 'approved')
                            <div class="timeline-item">
                                <div class="timeline-marker bg-success"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Excuse Approved</h6>
                                    <p class="timeline-text">{{ $excuse->approved_at ? $excuse->approved_at->format('M d, Y H:i') : 'N/A' }}</p>
                                </div>
                            </div>
                        @elseif($excuse->status === 'rejected')
                            <div class="timeline-item">
                                <div class="timeline-marker bg-danger"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Excuse Rejected</h6>
                                    <p class="timeline-text">{{ $excuse->rejected_at ? $excuse->rejected_at->format('M d, Y H:i') : 'N/A' }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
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
            <form action="{{ route('hr.excuses.approve', $excuse) }}" method="POST">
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
            <form action="{{ route('hr.excuses.reject', $excuse) }}" method="POST">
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
                <form action="{{ route('hr.excuses.destroy', $excuse) }}" method="POST" style="display: inline;">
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
function approveExcuse() {
    const modal = new bootstrap.Modal(document.getElementById('approveExcuseModal'));
    modal.show();
}

function rejectExcuse() {
    const modal = new bootstrap.Modal(document.getElementById('rejectExcuseModal'));
    modal.show();
}

function deleteExcuse() {
    const modal = new bootstrap.Modal(document.getElementById('deleteExcuseModal'));
    modal.show();
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('Excuse show view loaded successfully');
});
</script>

<style>
.timeline {
    position: relative;
    padding-left: 20px;
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -30px;
    top: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid #fff;
    box-shadow: 0 0 0 3px #e3e6f0;
}

.timeline-content {
    margin-left: 10px;
}

.timeline-title {
    font-size: 0.875rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.timeline-text {
    font-size: 0.75rem;
    color: #6c757d;
    margin-bottom: 0;
}
</style>
@endpush
