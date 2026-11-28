@extends('hr::layouts.app')

@section('title', 'Leave Balance')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-balance-scale"></i>
                        Leave Balance
                    </h5>
                </div>
                <div class="card-body">
                    @include('hr::leaves._balance-box', ['leaveBalance' => $leaveBalance])

                    <div class="d-flex flex-wrap gap-2 small text-muted">
                        <span><i class="fas fa-calendar-check"></i> Service start: {{ app(\Modules\HR\Services\LeaveEntitlementService::class)->startDate($employee)?->format('M d, Y') ?? 'N/A' }}</span>
                        <span>&middot; Social insurance: {{ $employee->social_insurance_status_name }}</span>
                        <span>&middot; <a href="{{ route('hr.leave-types.index') }}">Leave Types & Allowance Guide</a></span>
                        <span>&middot; <a href="{{ route('hr.official-holidays.index') }}">Official Holidays</a></span>
                    </div>

                    <div class="row mt-4">
                        <div class="col-12">
                            <h6>Leave History</h6>
                            @if($leaveHistory->count() > 0)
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
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($leaveHistory as $leave)
                                                <tr>
                                                    <td>
                                                        <span class="badge bg-{{ $leave->leave_type === 'vacation' ? 'success' : ($leave->leave_type === 'sick_leave' ? 'danger' : 'info') }}">
                                                            {{ $leave->leave_type_name }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $leave->start_date->format('M d, Y') }}</td>
                                                    <td>{{ $leave->end_date->format('M d, Y') }}</td>
                                                    <td>{{ $leave->total_days }} days</td>
                                                    <td>
                                                        <span class="badge bg-success">Approved</span>
                                                    </td>
                                                    <td>{{ $leave->created_at->format('M d, Y') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="d-flex justify-content-center mt-3">
                                    {{ $leaveHistory->links() }}
                                </div>
                            @else
                                <div class="text-center py-3">
                                    <p class="text-muted">No leave history found.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
