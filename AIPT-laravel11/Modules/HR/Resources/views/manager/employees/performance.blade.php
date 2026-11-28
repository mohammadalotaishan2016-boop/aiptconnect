@extends('hr::layouts.app')

@section('title', 'Team Member Performance')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-star text-primary me-2"></i>
                        Performance Review - {{ $employee->first_name }} {{ $employee->last_name }}
                    </h1>
                    <p class="text-muted mb-0">View performance history and reviews</p>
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

    @include('hr::partials.taskops-employee-stats', ['taskopsStats' => $taskopsStats ?? null, 'employee' => $employee, 'wrapperClass' => 'mb-4'])

    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">Performance Reviews</h6>
                </div>
                <div class="card-body">
                    @if($performances->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Review Date</th>
                                        <th>Reviewer</th>
                                        <th>Rating</th>
                                        <th>Score</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($performances as $performance)
                                        <tr>
                                            <td>{{ $performance->review_date ? $performance->review_date->format('M d, Y') : 'N/A' }}</td>
                                            <td>{{ $performance->reviewer->first_name ?? 'N/A' }} {{ $performance->reviewer->last_name ?? '' }}</td>
                                            <td>{{ $performance->overall_rating ?? 'N/A' }}</td>
                                            <td>{{ $performance->overall_score ?? 'N/A' }}</td>
                                            <td>
                                                <span class="badge bg-{{ $performance->status === 'completed' ? 'success' : 'warning' }} text-white">
                                                    {{ ucfirst($performance->status ?? 'N/A') }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-center text-muted py-4">No performance reviews found for this employee.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
































