@extends('hr::layouts.app')

@section('title', 'Team Member Leaves')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-calendar text-primary me-2"></i>
                        Leave History - {{ $employee->first_name }} {{ $employee->last_name }}
                    </h1>
                    <p class="text-muted mb-0">View leave requests and history</p>
                </div>
                <div>
                    <a href="{{ route('hr.manager.employees.show', $employee) }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Employee
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">Leave Requests</h6>
                </div>
                <div class="card-body">
                    @if($leaves->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Days</th>
                                        <th>Status</th>
                                        <th>Applied</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($leaves as $leave)
                                        <tr>
                                            <td>
                                                <span class="badge bg-info text-white">
                                                    {{ ucfirst(str_replace('_', ' ', $leave->leave_type)) }}
                                                </span>
                                            </td>
                                            <td>{{ $leave->start_date ? $leave->start_date->format('M d, Y') : 'N/A' }}</td>
                                            <td>{{ $leave->end_date ? $leave->end_date->format('M d, Y') : 'N/A' }}</td>
                                            <td>{{ $leave->total_days ?? 'N/A' }}</td>
                                            <td>
                                                <span class="badge bg-{{ $leave->status === 'approved' ? 'success' : ($leave->status === 'rejected' ? 'danger' : 'warning') }} text-white">
                                                    {{ ucfirst($leave->status ?? 'N/A') }}
                                                </span>
                                            </td>
                                            <td>{{ $leave->created_at ? $leave->created_at->format('M d, Y') : 'N/A' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-center text-muted py-4">No leave requests found for this employee.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
































