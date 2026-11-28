@extends("hr::layouts.app")

@section('title', 'Compensation Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-money-bill-wave me-2"></i>
                        Compensation Management
                    </h1>
                    <p class="text-muted mb-0">Manage employee compensation records and salary adjustments</p>
                </div>
                <div>
                    <a href="{{ route('hr.compensations.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add Compensation
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.compensations.index') }}" class="row g-3">
                        <div class="col-md-3">
                            <label for="employee_id" class="form-label">Employee</label>
                            <select class="form-select" id="employee_id" name="employee_id">
                                <option value="">All Employees</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" {{ request('employee_id') == $employee->id ? 'selected' : '' }}>
                                        {{ $employee->first_name }} {{ $employee->last_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="department_id" class="form-label">Department</label>
                            <select class="form-select" id="department_id" name="department_id">
                                <option value="">All Departments</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="compensation_type" class="form-label">Type</label>
                            <select class="form-select" id="compensation_type" name="compensation_type">
                                <option value="">All Types</option>
                                @foreach($compensationTypes as $type)
                                    <option value="{{ $type }}" {{ request('compensation_type') == $type ? 'selected' : '' }}>
                                        {{ ucfirst(str_replace('_', ' ', $type)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                <option value="implemented" {{ request('status') == 'implemented' ? 'selected' : '' }}>Implemented</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="{{ request('start_date') }}">
                        </div>
                        
                        <div class="col-md-2">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="{{ request('end_date') }}">
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Filter
                            </button>
                            <a href="{{ route('hr.compensations.index') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Compensation Records -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>
                        Compensation Records
                        <span class="badge bg-primary ms-2">{{ $compensations->total() }}</span>
                    </h6>
                </div>
                <div class="card-body">
                    @if($compensations->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Effective Date</th>
                                        <th>Status</th>
                                        <th>Approved By</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($compensations as $compensation)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    @if($compensation->employee && $compensation->employee->image)
                                                        <img src="{{ asset('storage/' . $compensation->employee->image) }}" 
                                                             alt="{{ $compensation->employee->first_name }}" 
                                                             class="rounded-circle me-2" width="32" height="32">
                                                    @else
                                                        <div class="bg-primary rounded-circle me-2 d-flex align-items-center justify-content-center" 
                                                             style="width: 32px; height: 32px;">
                                                            <span class="text-white fw-bold">
                                                                {{ substr($compensation->employee->first_name ?? 'U', 0, 1) }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                    <div>
                                                        <div class="fw-bold">{{ $compensation->employee->first_name ?? 'Unknown' }} {{ $compensation->employee->last_name ?? '' }}</div>
                                                        <small class="text-muted">{{ $compensation->employee->employee_id ?? 'N/A' }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    {{ ucfirst(str_replace('_', ' ', $compensation->compensation_type)) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="fw-bold">{{ $compensation->currency }} {{ number_format($compensation->amount, 2) }}</div>
                                                @if($compensation->frequency !== 'one_time')
                                                    <small class="text-muted">{{ ucfirst($compensation->frequency) }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                {{ $compensation->effective_date ? $compensation->effective_date->format('M d, Y') : 'N/A' }}
                                            </td>
                                            <td>
                                                @switch($compensation->status)
                                                    @case('pending')
                                                        <span class="badge bg-warning">Pending</span>
                                                        @break
                                                    @case('approved')
                                                        <span class="badge bg-success">Approved</span>
                                                        @break
                                                    @case('rejected')
                                                        <span class="badge bg-danger">Rejected</span>
                                                        @break
                                                    @case('implemented')
                                                        <span class="badge bg-primary">Implemented</span>
                                                        @break
                                                    @default
                                                        <span class="badge bg-secondary">{{ ucfirst($compensation->status) }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                @if($compensation->approvedBy)
                                                    {{ $compensation->approvedBy->first_name }} {{ $compensation->approvedBy->last_name }}
                                                @else
                                                    <span class="text-muted">Not approved</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.compensations.show', $compensation->id) }}" 
                                                       class="btn btn-sm btn-outline-primary" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('hr.compensations.edit', $compensation->id) }}" 
                                                       class="btn btn-sm btn-outline-secondary" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('hr.compensations.destroy', $compensation->id) }}" 
                                                          method="POST" class="d-inline" 
                                                          onsubmit="return confirm('Are you sure you want to delete this compensation record?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div>
                                Showing {{ $compensations->firstItem() }} to {{ $compensations->lastItem() }} 
                                of {{ $compensations->total() }} results
                            </div>
                            <div>
                                {{ $compensations->links() }}
                            </div>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No compensation records found</h5>
                            <p class="text-muted">Get started by creating a new compensation record.</p>
                            <a href="{{ route('hr.compensations.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add Compensation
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
<script>
$(document).ready(function() {
    // Auto-submit form on filter change
    $('#employee_id, #department_id, #compensation_type, #status').change(function() {
        $(this).closest('form').submit();
    });
});
</script>
@endpush
