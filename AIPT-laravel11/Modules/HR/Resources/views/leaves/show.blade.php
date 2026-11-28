@extends('hr::layouts.app')

@section('title', 'Leave Request Details')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-calendar-alt"></i>
                            Leave Request Details
                        </h5>
                        <div>
                            @if($leave->status === 'pending')
                                <a href="{{ route('hr.leaves.edit', $leave) }}" class="btn btn-warning">
                                    <i class="fas fa-edit"></i>
                                    Edit
                                </a>
                            @endif
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                                <a href="{{ route('hr.employee.leaves') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Back to My Leaves
                                </a>
                            @else
                                <a href="{{ route('hr.leaves.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Back to Leaves
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @php
                        // Pending requests are re-checked against the leave policy (balance may have changed).
                        $policyErrors = $leave->is_pending ? $leave->policyErrors() : [];
                    @endphp

                    @if($policyErrors)
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>This request no longer meets the leave policy:</strong>
                            <ul class="mb-0">
                                @foreach($policyErrors as $policyError)
                                    <li>{{ $policyError }}</li>
                                @endforeach
                            </ul>
                            <p class="mt-2 mb-0"><small><i class="fas fa-info-circle"></i> It cannot be approved until this is resolved.</small></p>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="row">
                        <!-- Leave Information -->
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-info-circle"></i>
                                        Leave Information
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Leave Type:</strong></td>
                                                    <td>
                                                        <span class="badge bg-{{ $leave->leave_type === 'vacation' ? 'success' : ($leave->leave_type === 'sick_leave' ? 'danger' : 'info') }}">
                                                            {{ $leave->leave_type_name }}
                                                        </span>
                                                    </td>
                                                </tr>
                                                @if(!empty($leave->attachments))
                                                    <tr>
                                                        <td><strong>Attachments:</strong></td>
                                                        <td>
                                                            @foreach($leave->attachments as $i => $file)
                                                                <div><a href="{{ route('hr.leaves.attachment', [$leave, $i]) }}"><i class="fas fa-paperclip"></i> {{ $file['name'] ?? 'Attachment ' . ($i + 1) }}</a></div>
                                                            @endforeach
                                                        </td>
                                                    </tr>
                                                @endif
                                                <tr>
                                                    <td><strong>Start Date:</strong></td>
                                                    <td>{{ $leave->start_date->format('M d, Y') }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>End Date:</strong></td>
                                                    <td>{{ $leave->end_date->format('M d, Y') }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Total Days:</strong></td>
                                                    <td>{{ $leave->total_days }} days</td>
                                                </tr>
                                                @if($leave->pay_breakdown)
                                                    <tr>
                                                        <td><strong>Pay:</strong></td>
                                                        <td>
                                                            @foreach($leave->pay_breakdown as $part)
                                                                <div>
                                                                    <span class="badge bg-{{ $part['percent'] === 100 ? 'success' : ($part['percent'] > 0 ? 'warning text-dark' : 'secondary') }}">
                                                                        {{ $part['percent'] === 100 ? 'Full pay' : ($part['percent'] > 0 ? $part['percent'] . '% pay' : 'Unpaid') }}
                                                                    </span>
                                                                    {{ $part['days'] }} day(s): {{ $part['from']->format('M d, Y') }} – {{ $part['to']->format('M d, Y') }}
                                                                </div>
                                                            @endforeach
                                                        </td>
                                                    </tr>
                                                @endif
                                                <tr>
                                                    <td><strong>Priority:</strong></td>
                                                    <td>
                                                        <span class="badge badge-{{ $leave->priority === 'urgent' ? 'danger' : ($leave->priority === 'high' ? 'warning' : 'info') }}">
                                                            {{ ucfirst($leave->priority) }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Status:</strong></td>
                                                    <td>
                                                        <span class="badge badge-{{ $leave->status === 'approved' ? 'success' : ($leave->status === 'rejected' ? 'danger' : 'warning') }}">
                                                            {{ ucfirst($leave->status) }}
                                                        </span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Half Day:</strong></td>
                                                    <td>{{ $leave->half_day ? 'Yes' : 'No' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Emergency:</strong></td>
                                                    <td>{{ $leave->is_emergency ? 'Yes' : 'No' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Compensatory:</strong></td>
                                                    <td>{{ $leave->is_compensatory ? 'Yes' : 'No' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Applied On:</strong></td>
                                                    <td>{{ $leave->created_at->format('M d, Y H:i') }}</td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- Reason -->
                                    <div class="mt-3">
                                        <h6><strong>Reason:</strong></h6>
                                        <p class="text-muted">{{ $leave->reason ?: 'No reason provided' }}</p>
                                    </div>

                                    <!-- Description -->
                                    @if($leave->description)
                                        <div class="mt-3">
                                            <h6><strong>Description:</strong></h6>
                                            <p class="text-muted">{{ $leave->description }}</p>
                                        </div>
                                    @endif

                                    <!-- Emergency Contact -->
                                    @if($leave->emergency_contact)
                                        <div class="mt-3">
                                            <h6><strong>Emergency Contact:</strong></h6>
                                            <p class="text-muted">{{ $leave->emergency_contact }}</p>
                                        </div>
                                    @endif

                                    <!-- Destination -->
                                    @if($leave->destination)
                                        <div class="mt-3">
                                            <h6><strong>Destination:</strong></h6>
                                            <p class="text-muted">{{ $leave->destination }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Employee Information -->
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-user"></i>
                                        Employee Information
                                    </h6>
                                </div>
                                <div class="card-body">
                                    @if($leave->employee)
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="avatar-sm mr-3">
                                                <img src="{{ $leave->employee->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($leave->employee->first_name . ' ' . $leave->employee->last_name) . '&color=7F9CF5&background=EBF4FF' }}" 
                                                     alt="{{ $leave->employee->first_name }}" class="rounded-circle" width="40">
                                            </div>
                                            <div>
                                                <div class="font-weight-bold">{{ $leave->employee->first_name }} {{ $leave->employee->last_name }}</div>
                                                <small class="text-muted">{{ $leave->employee->position->title ?? 'N/A' }}</small>
                                            </div>
                                        </div>
                                        
                                        <table class="table table-borderless">
                                            <tr>
                                                <td><strong>Department:</strong></td>
                                                <td>{{ $leave->employee->department->name ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Employee ID:</strong></td>
                                                <td>{{ $leave->employee->employee_id ?? 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Email:</strong></td>
                                                <td>{{ $leave->employee->email }}</td>
                                            </tr>
                                        </table>
                                    @else
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            Employee information not found. This leave request may be orphaned.
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Approval Information -->
                            @if($leave->status !== 'pending')
                                <div class="card mt-3">
                                    <div class="card-header">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-check-circle"></i>
                                            Approval Information
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        @if($leave->status === 'approved')
                                            <div class="text-success">
                                                <i class="fas fa-check"></i>
                                                <strong>Approved</strong>
                                            </div>
                                            @if($leave->approvedBy)
                                                <small class="text-muted">
                                                    by {{ $leave->approvedBy->first_name }} {{ $leave->approvedBy->last_name }}
                                                </small>
                                            @endif
                                            @if($leave->approved_at)
                                                <br><small class="text-muted">
                                                    on {{ $leave->approved_at->format('M d, Y H:i') }}
                                                </small>
                                            @endif
                                        @elseif($leave->status === 'rejected')
                                            <div class="text-danger">
                                                <i class="fas fa-times"></i>
                                                <strong>Rejected</strong>
                                            </div>
                                            @if($leave->rejectedBy)
                                                <small class="text-muted">
                                                    by {{ $leave->rejectedBy->first_name }} {{ $leave->rejectedBy->last_name }}
                                                </small>
                                            @endif
                                            @if($leave->rejected_at)
                                                <br><small class="text-muted">
                                                    on {{ $leave->rejected_at->format('M d, Y H:i') }}
                                                </small>
                                            @endif
                                            @if($leave->rejection_reason)
                                                <div class="mt-2">
                                                    <strong>Reason:</strong>
                                                    <p class="text-muted">{{ $leave->rejection_reason }}</p>
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <!-- Quick Actions -->
                            <div class="card mt-3">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-bolt"></i>
                                        Quick Actions
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="list-group list-group-flush">
                                        @if($leave->canBeDecidedBy(auth()->user()->hrEmployee))
                                            <button type="button" class="list-group-item list-group-item-action text-success" onclick="approveLeave({{ $leave->id }})">
                                                <i class="fas fa-check"></i>
                                                Approve Leave
                                            </button>
                                            <button type="button" class="list-group-item list-group-item-action text-danger" onclick="rejectLeave({{ $leave->id }})">
                                                <i class="fas fa-times"></i>
                                                Reject Leave
                                            </button>
                                        @endif
                                        @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                                            <a href="{{ route('hr.employee.leaves') }}" class="list-group-item list-group-item-action">
                                                <i class="fas fa-list"></i>
                                                View My Leaves
                                            </a>
                                        @else
                                            <a href="{{ route('hr.leaves.index') }}" class="list-group-item list-group-item-action">
                                                <i class="fas fa-list"></i>
                                                View All Leaves
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('hr::leaves._decision')
@endsection

