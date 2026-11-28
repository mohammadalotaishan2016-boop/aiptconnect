@extends('hr::layouts.app')

@section('title', 'Pending Leave Approvals')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-clock"></i>
                        Pending Leave Approvals
                    </h5>
                </div>
                <div class="card-body">
                    @if($pendingLeaves->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Leave Type</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Total Days</th>
                                        <th>Reason</th>
                                        <th>Applied On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pendingLeaves as $leave)
                                        @if($leave->employee)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm mr-3">
                                                        <img src="{{ $leave->employee->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($leave->employee->first_name . ' ' . $leave->employee->last_name) . '&color=7F9CF5&background=EBF4FF' }}" 
                                                             alt="{{ $leave->employee->first_name }}" class="rounded-circle" width="40">
                                                    </div>
                                                    <div>
                                                        <div class="font-weight-bold">{{ $leave->employee->first_name }} {{ $leave->employee->last_name }}</div>
                                                        <small class="text-muted">{{ $leave->employee->position->title ?? 'N/A' }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>{{ $leave->employee->department->name ?? 'N/A' }}</td>
                                            <td>
                                                <span class="badge badge-{{ $leave->leave_type === 'vacation' ? 'success' : ($leave->leave_type === 'sick_leave' ? 'danger' : 'info') }}">
                                                    {{ $leave->leave_type_name }}
                                                </span>
                                            </td>
                                            <td>{{ $leave->start_date->format('M d, Y') }}</td>
                                            <td>{{ $leave->end_date->format('M d, Y') }}</td>
                                            <td>{{ $leave->total_days }} days</td>
                                            <td>
                                                <span class="text-truncate d-inline-block" style="max-width: 150px;" title="{{ $leave->reason }}">
                                                    {{ $leave->reason ?: 'No reason provided' }}
                                                </span>
                                            </td>
                                            <td>{{ $leave->created_at->format('M d, Y H:i') }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.leaves.show', $leave) }}" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i>
                                                        View
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-success" onclick="approveLeave({{ $leave->id }})">
                                                        <i class="fas fa-check"></i>
                                                        Approve
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-danger" onclick="rejectLeave({{ $leave->id }})">
                                                        <i class="fas fa-times"></i>
                                                        Reject
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-flex justify-content-center mt-3">
                            {{ $pendingLeaves->links() }}
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5 class="text-success">No Pending Approvals</h5>
                            <p class="text-muted">All leave requests have been processed.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@include('hr::leaves._decision')
@endsection

































