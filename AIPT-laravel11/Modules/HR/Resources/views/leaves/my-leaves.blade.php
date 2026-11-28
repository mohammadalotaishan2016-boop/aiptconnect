@extends('hr::layouts.app')

@section('title', 'My Leave Requests')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-calendar-alt"></i>
                            My Leave Requests
                        </h5>
                        <a href="{{ route('hr.leaves.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            Request Leave
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if($leaves->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Leave Type</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Total Days</th>
                                        <th>Status</th>
                                        <th>Applied On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($leaves as $leave)
                                        <tr>
                                            <td>
                                                <span class="badge badge-{{ $leave->leave_type === 'vacation' ? 'success' : ($leave->leave_type === 'sick_leave' ? 'danger' : 'info') }}">
                                                    {{ $leave->leave_type_name }}
                                                </span>
                                            </td>
                                            <td>{{ $leave->start_date->format('M d, Y') }}</td>
                                            <td>{{ $leave->end_date->format('M d, Y') }}</td>
                                            <td>{{ $leave->total_days }} days</td>
                                            <td>
                                                @if($leave->status === 'approved' || $leave->status === 'hr_approved')
                                                    <span class="badge bg-success">Approved</span>
                                                @elseif($leave->status === 'rejected')
                                                    <span class="badge bg-danger">Rejected</span>
                                                @elseif($leave->status === 'cancelled')
                                                    <span class="badge bg-secondary">Cancelled</span>
                                                @elseif($leave->status === 'manager_approved')
                                                    <span class="badge bg-info">Manager Approved</span>
                                                @else
                                                    <span class="badge bg-warning">Pending</span>
                                                @endif
                                            </td>
                                            <td>{{ $leave->created_at->format('M d, Y H:i') }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.leaves.show', $leave) }}" class="btn btn-sm btn-info" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                        View
                                                    </a>
                                                    @if($leave->status === 'pending' || $leave->status === 'manager_approved')
                                                        <a href="{{ route('hr.leaves.edit', $leave) }}" class="btn btn-sm btn-warning" title="Edit Request">
                                                            <i class="fas fa-edit"></i>
                                                            Edit
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="cancelLeave({{ $leave->id }})" title="Cancel Request">
                                                            <i class="fas fa-times"></i>
                                                            Cancel
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-flex justify-content-center mt-3">
                            {{ $leaves->links() }}
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Leave Requests Found</h5>
                            <p class="text-muted">You haven't submitted any leave requests yet.</p>
                            <a href="{{ route('hr.leaves.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus"></i>
                                Request Your First Leave
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function cancelLeave(leaveId) {
    Swal.fire({
        title: 'Cancel Leave Request?',
        text: "Are you sure you want to cancel this leave request? This action cannot be undone.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, cancel it!',
        cancelButtonText: 'No, keep it'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Cancelling...',
                text: 'Please wait while we cancel your leave request.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ url("hr/leaves") }}/' + leaveId + '/cancel';
            
            // Add CSRF token
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrfToken;
            form.appendChild(csrfInput);
            
            // Add to body and submit
            document.body.appendChild(form);
            form.submit();
        }
    });
}
</script>
@endpush
































