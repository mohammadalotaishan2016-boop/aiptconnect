@extends('hr::layouts.app')

@section('title', 'Salary Confirmations')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-money-bill-wave text-primary me-2"></i>
                        Salary Confirmations
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Monitor and manage all employee salary confirmations and payments
                            @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                Monitor salary confirmations for your team members
                            @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                View and confirm your salary payments
                            @endif
                        @else
                            Monitor and manage employee salary confirmations and payments
                        @endif
                    </p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee)
                        @if(auth()->user()->hrEmployee->hr_role === 'manager')
                            <a href="{{ route('hr.dashboard.manager') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'hr_team')
                            <a href="{{ route('hr.dashboard.hr-team') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                            <a href="{{ route('hr.dashboard.employee') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @endif
                    @endif
                    
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                        <a href="{{ route('hr.salary-confirmations.monthly') }}" class="btn btn-info me-2">
                            <i class="fas fa-calendar-alt me-2"></i>
                            Monthly View
                        </a>
                        <a href="{{ route('hr.salary-confirmations.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            New Salary Confirmation
                        </a>
                    @endif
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
                                Total Confirmations
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $salaryConfirmations->total() }}
                            </div>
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
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $salaryConfirmations->where('status', 'pending')->count() }}
                            </div>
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
                                Confirmed
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $salaryConfirmations->where('status', 'confirmed')->count() }}
                            </div>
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
                                Disputed
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $salaryConfirmations->where('status', 'disputed')->count() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="statusFilter" class="form-label">Status</label>
                            <select class="form-control" id="statusFilter">
                                <option value="">All Statuses</option>
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="disputed">Disputed</option>
                                <option value="processed">Processed</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="monthFilter" class="form-label">Month</label>
                            <input type="month" class="form-control" id="monthFilter">
                        </div>
                        <div class="col-md-4">
                            <label for="searchInput" class="form-label">Search Employee</label>
                            <input type="text" class="form-control" id="searchInput" placeholder="Search by employee name...">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="button" class="btn btn-primary w-100" id="applyFilters">
                                <i class="fas fa-search me-2"></i>Filter
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Salary Confirmations Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-table me-2"></i>
                        Salary Confirmations
                    </h4>
                </div>
                <div class="card-body">
                    @if($salaryConfirmations->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="salaryConfirmationsTable">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Period</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Payment Method</th>
                                        <th>Payment Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($salaryConfirmations as $confirmation)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm mr-3">
                                                        @if($confirmation->employee && $confirmation->employee->image)
                                                            <img src="{{ asset('storage/' . $confirmation->employee->image) }}" 
                                                                 alt="{{ $confirmation->employee->first_name }}" class="rounded-circle" width="40" height="40">
                                                        @else
                                                            <img src="https://ui-avatars.com/api/?name={{ urlencode(($confirmation->employee->first_name ?? 'Unknown') . ' ' . ($confirmation->employee->last_name ?? 'Employee')) }}&color=7F9CF5&background=EBF4FF&size=40" 
                                                                 alt="{{ $confirmation->employee->first_name ?? 'Unknown' }}" class="rounded-circle" width="40" height="40">
                                                        @endif
                                                    </div>
                                                    <div>
                                                        <div class="font-weight-bold">{{ $confirmation->employee->first_name ?? 'Unknown' }} {{ $confirmation->employee->last_name ?? 'Employee' }}</div>
                                                        <small class="text-muted">{{ $confirmation->employee->position->title ?? 'N/A' }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-info">{{ \Carbon\Carbon::parse($confirmation->month_year)->format('M Y') }}</span>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold">{{ number_format($confirmation->salary_amount, 2) }} {{ $confirmation->currency }}</div>
                                                @if($confirmation->deductions && count($confirmation->deductions) > 0)
                                                    <small class="text-muted">Deductions: {{ number_format(array_sum($confirmation->deductions), 2) }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                @switch($confirmation->status)
                                                    @case('pending')
                                                        <span class="badge badge-warning">Pending</span>
                                                        @break
                                                    @case('confirmed')
                                                        <span class="badge badge-success">Confirmed</span>
                                                        @break
                                                    @case('disputed')
                                                        <span class="badge badge-danger">Disputed</span>
                                                        @break
                                                    @case('processed')
                                                        <span class="badge badge-info">Processed</span>
                                                        @break
                                                    @default
                                                        <span class="badge badge-secondary">{{ ucfirst($confirmation->status) }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary">{{ ucfirst(str_replace('_', ' ', $confirmation->payment_method)) }}</span>
                                            </td>
                                            <td>
                                                @if($confirmation->payment_date)
                                                    {{ \Carbon\Carbon::parse($confirmation->payment_date)->format('M d, Y') }}
                                                @else
                                                    <span class="text-muted">Not set</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.salary-confirmations.show', $confirmation) }}" 
                                                       class="btn btn-sm btn-info" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    
                                                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                                        <a href="{{ route('hr.salary-confirmations.edit', $confirmation) }}" 
                                                           class="btn btn-sm btn-warning" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    @endif
                                                    
                                                    @if($confirmation->status === 'pending' && auth()->user()->hrEmployee && auth()->user()->hrEmployee->id === $confirmation->employee_id)
                                                        <button type="button" class="btn btn-sm btn-success confirm-salary" 
                                                                data-id="{{ $confirmation->id }}" title="Confirm Salary">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger dispute-salary" 
                                                                data-id="{{ $confirmation->id }}" title="Dispute Salary">
                                                            <i class="fas fa-times"></i>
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
                        <div class="d-flex justify-content-center mt-4">
                            {{ $salaryConfirmations->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Salary Confirmations Found</h5>
                            <p class="text-muted">There are no salary confirmations to display at the moment.</p>
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                <a href="{{ route('hr.salary-confirmations.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Create First Salary Confirmation
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Confirm Salary Modal -->
<div class="modal fade" id="confirmSalaryModal" tabindex="-1" aria-labelledby="confirmSalaryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmSalaryModalLabel">Confirm Salary</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to confirm this salary payment?</p>
                <p class="text-muted">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="confirmSalaryBtn">Confirm Salary</button>
            </div>
        </div>
    </div>
</div>

<!-- Dispute Salary Modal -->
<div class="modal fade" id="disputeSalaryModal" tabindex="-1" aria-labelledby="disputeSalaryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="disputeSalaryModalLabel">Dispute Salary</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="disputeReason" class="form-label">Reason for Dispute <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="disputeReason" rows="3" placeholder="Please provide a detailed reason for disputing this salary payment..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="disputeSalaryBtn">Submit Dispute</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Filter functionality
    $('#applyFilters').click(function() {
        const status = $('#statusFilter').val();
        const month = $('#monthFilter').val();
        const search = $('#searchInput').val();
        
        // Apply filters to table rows
        $('#salaryConfirmationsTable tbody tr').each(function() {
            let show = true;
            
            // Status filter
            if (status && !$(this).find('td:nth-child(4) .badge').text().toLowerCase().includes(status.toLowerCase())) {
                show = false;
            }
            
            // Month filter
            if (month) {
                const rowMonth = $(this).find('td:nth-child(2) .badge').text();
                if (!rowMonth.includes(month.substring(0, 3))) {
                    show = false;
                }
            }
            
            // Search filter
            if (search) {
                const employeeName = $(this).find('td:nth-child(1) .font-weight-bold').text().toLowerCase();
                if (!employeeName.includes(search.toLowerCase())) {
                    show = false;
                }
            }
            
            $(this).toggle(show);
        });
    });
    
    // Confirm salary functionality
    $('.confirm-salary').click(function() {
        const salaryConfirmationId = $(this).data('id');
        $('#confirmSalaryModal').modal('show');
        
        $('#confirmSalaryBtn').off('click').on('click', function() {
            $.ajax({
                url: '/hr/salary-confirmations/' + salaryConfirmationId + '/confirm',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    $('#confirmSalaryModal').modal('hide');
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function() {
                    alert('An error occurred while confirming the salary.');
                }
            });
        });
    });
    
    // Dispute salary functionality
    $('.dispute-salary').click(function() {
        const salaryConfirmationId = $(this).data('id');
        $('#disputeSalaryModal').modal('show');
        
        $('#disputeSalaryBtn').off('click').on('click', function() {
            const reason = $('#disputeReason').val().trim();
            
            if (!reason) {
                alert('Please provide a reason for the dispute.');
                return;
            }
            
            $.ajax({
                url: '/hr/salary-confirmations/' + salaryConfirmationId + '/dispute',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                data: {
                    dispute_reason: reason
                },
                success: function(response) {
                    $('#disputeSalaryModal').modal('hide');
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function() {
                    alert('An error occurred while submitting the dispute.');
                }
            });
        });
    });
    
    // Clear filters
    $('#searchInput').on('keyup', function() {
        if ($(this).val() === '') {
            $('#applyFilters').click();
        }
    });
});
</script>
@endpush

