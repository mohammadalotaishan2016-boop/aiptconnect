@extends("hr::layouts.app")

@section('title', 'Payroll Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-money-check-alt me-2"></i>
                        Payroll Management
                    </h1>
                    <p class="text-muted mb-0">Manage employee payroll records and salary processing</p>
                </div>
                <div>
                    <a href="{{ route('hr.payrolls.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add Payroll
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
                    <form method="GET" action="{{ route('hr.payrolls.index') }}" class="row g-3">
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
                            <label for="payroll_period" class="form-label">Period</label>
                            <select class="form-select" id="payroll_period" name="payroll_period">
                                <option value="">All Periods</option>
                                @foreach($payrollPeriods as $period)
                                    <option value="{{ $period }}" {{ request('payroll_period') == $period ? 'selected' : '' }}>
                                        {{ $period }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="processed" {{ request('status') == 'processed' ? 'selected' : '' }}>Processed</option>
                                <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                                <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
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
                            <a href="{{ route('hr.payrolls.index') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Payroll Records -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-list me-2"></i>
                        Payroll Records
                        <span class="badge bg-primary ms-2">{{ $payrolls->total() }}</span>
                    </h5>
                </div>
                <div class="card-body">
                    @if($payrolls->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Payroll #</th>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Period</th>
                                        <th>Pay Date</th>
                                        <th>Basic Salary</th>
                                        <th>Gross Salary</th>
                                        <th>Net Salary</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($payrolls as $payroll)
                                        <tr>
                                            <td>
                                                <span class="fw-bold text-primary">{{ $payroll->payroll_number }}</span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm bg-light rounded-circle me-2">
                                                        <i class="fas fa-user text-muted"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold">{{ $payroll->employee->first_name ?? 'N/A' }} {{ $payroll->employee->last_name ?? 'N/A' }}</div>
                                                        <small class="text-muted">{{ $payroll->employee->email ?? 'N/A' }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">{{ $payroll->employee->department->name ?? 'N/A' }}</span>
                                            </td>
                                            <td>
                                                <span class="fw-bold">{{ $payroll->month_year ?? 'N/A' }}</span>
                                            </td>
                                            <td>
                                                {{ $payroll->pay_date ? $payroll->pay_date->format('M d, Y') : 'N/A' }}
                                            </td>
                                            <td>
                                                <span class="fw-bold">{{ $payroll->currency ?? 'USD' }} {{ number_format($payroll->basic_salary ?? 0, 2) }}</span>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-success">{{ $payroll->currency ?? 'USD' }} {{ number_format($payroll->gross_salary ?? 0, 2) }}</span>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-primary">{{ $payroll->currency ?? 'USD' }} {{ number_format($payroll->net_salary ?? 0, 2) }}</span>
                                            </td>
                                            <td>
                                                @php
                                                    $statusClass = match($payroll->status) {
                                                        'draft' => 'bg-secondary',
                                                        'processed' => 'bg-warning',
                                                        'paid' => 'bg-success',
                                                        'cancelled' => 'bg-danger',
                                                        default => 'bg-secondary'
                                                    };
                                                @endphp
                                                <span class="badge {{ $statusClass }}">{{ ucfirst($payroll->status ?? 'Unknown') }}</span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.payrolls.show', $payroll->id) }}" class="btn btn-sm btn-outline-primary" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('hr.payrolls.edit', $payroll->id) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    @if($payroll->status === 'draft')
                                                        <form method="POST" action="{{ route('hr.payrolls.process', $payroll->id) }}" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Process" onclick="return confirm('Are you sure you want to process this payroll?')">
                                                                <i class="fas fa-play"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                    @if($payroll->status === 'processed')
                                                        <form method="POST" action="{{ route('hr.payrolls.approve', $payroll->id) }}" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-info" title="Approve" onclick="return confirm('Are you sure you want to approve this payroll?')">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div class="text-muted">
                                Showing {{ $payrolls->firstItem() }} to {{ $payrolls->lastItem() }} of {{ $payrolls->total() }} results
                            </div>
                            <div>
                                {{ $payrolls->links('hr::pagination.bootstrap-5') }}
                            </div>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <div class="mb-4">
                                <i class="fas fa-money-check-alt fa-3x text-muted"></i>
                            </div>
                            <h5 class="text-muted">No Payroll Records Found</h5>
                            <p class="text-muted">There are no payroll records matching your criteria.</p>
                            <a href="{{ route('hr.payrolls.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Create First Payroll
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Auto-submit form on filter change
    document.addEventListener('DOMContentLoaded', function() {
        const filterSelects = document.querySelectorAll('#employee_id, #department_id, #payroll_period, #status');
        filterSelects.forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });
    });
</script>
@endpush
@endsection