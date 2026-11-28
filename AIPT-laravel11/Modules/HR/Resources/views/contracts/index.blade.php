@extends('hr::layouts.app')

@section('title', 'Contract Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-file-contract text-primary me-2"></i>
                        Contract Management
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Manage all employment contracts, consultancy agreements, and service contracts
                            @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                View contracts in your department
                            @endif
                        @else
                            Manage all employment contracts, consultancy agreements, and service contracts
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
                        @endif
                    @endif
                    
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                        <a href="{{ route('hr.contracts.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            New Contract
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
                                Total Contracts
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['total'] }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-file-contract fa-2x text-gray-300"></i>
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
                                Active Contracts
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['active'] }}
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
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Expiring Soon
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['expiring'] }}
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
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Draft Contracts
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $stats['draft'] }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-edit fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-filter me-2"></i>
                        Filters
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-2">
                            <label for="typeFilter" class="form-label">Type</label>
                            <select class="form-control" id="typeFilter">
                                <option value="">All Types</option>
                                @foreach($contractTypes as $type)
                                    <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="statusFilter" class="form-label">Status</label>
                            <select class="form-control" id="statusFilter">
                                <option value="">All Statuses</option>
                                @foreach($statuses as $status)
                                    <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="priorityFilter" class="form-label">Priority</label>
                            <select class="form-control" id="priorityFilter">
                                <option value="">All Priorities</option>
                                @foreach($priorities as $priority)
                                    <option value="{{ $priority }}">{{ ucfirst($priority) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="departmentFilter" class="form-label">Department</label>
                            <select class="form-control" id="departmentFilter">
                                <option value="">All Departments</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="employeeFilter" class="form-label">Employee</label>
                            <select class="form-control" id="employeeFilter">
                                <option value="">All Employees</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}">{{ $employee->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="searchInput" class="form-label">Search</label>
                            <input type="text" class="form-control" id="searchInput" placeholder="Search contracts...">
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <button type="button" class="btn btn-primary" id="applyFilters">
                                <i class="fas fa-search me-2"></i>Apply Filters
                            </button>
                            <button type="button" class="btn btn-secondary ms-2" id="clearFilters">
                                <i class="fas fa-times me-2"></i>Clear Filters
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contracts Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-table me-2"></i>
                        Contracts
                    </h4>
                </div>
                <div class="card-body">
                    @if($contracts->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="contractsTable">
                                <thead>
                                    <tr>
                                        <th>Contract</th>
                                        <th>Type</th>
                                        <th>Employee/Party</th>
                                        <th>Department</th>
                                        <th>Status</th>
                                        <th>Duration</th>
                                        <th>Priority</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($contracts as $contract)
                                        <tr>
                                            <td>
                                                <div>
                                                    <div class="font-weight-bold text-dark">{{ $contract->title }}</div>
                                                    <small class="text-muted">{{ $contract->contract_number }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info text-white">{{ ucfirst($contract->type) }}</span>
                                            </td>
                                            <td>
                                                @if($contract->employee)
                                                    <div class="font-weight-bold text-dark">{{ $contract->employee->full_name }}</div>
                                                    <small class="text-muted">{{ $contract->employee->employee_id }}</small>
                                                @else
                                                    <div class="font-weight-bold text-dark">{{ $contract->external_party_name ?? 'N/A' }}</div>
                                                    <small class="text-muted">{{ $contract->external_party_type ?? '' }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                @if($contract->department)
                                                    <span class="badge badge-info">{{ $contract->department->name }}</span>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                @switch($contract->status)
                                                    @case('draft')
                                                        <span class="badge bg-warning text-dark">Draft</span>
                                                        @break
                                                    @case('active')
                                                        <span class="badge bg-success text-white">Active</span>
                                                        @break
                                                    @case('expired')
                                                        <span class="badge bg-secondary text-white">Expired</span>
                                                        @break
                                                    @case('terminated')
                                                        <span class="badge bg-danger text-white">Terminated</span>
                                                        @break
                                                    @case('renewed')
                                                        <span class="badge bg-info text-white">Renewed</span>
                                                        @break
                                                    @case('cancelled')
                                                        <span class="badge bg-dark text-white">Cancelled</span>
                                                        @break
                                                    @default
                                                        <span class="badge bg-secondary text-white">{{ ucfirst($contract->status) }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                <div class="text-center">
                                                    <div class="font-weight-bold text-dark">{{ $contract->contract_duration }}</div>
                                                    @if($contract->end_date)
                                                        @if($contract->is_expiring_soon)
                                                            <small class="text-warning">Expires in {{ $contract->days_until_expiry }} days</small>
                                                        @elseif($contract->is_expired)
                                                            <small class="text-danger">Expired</small>
                                                        @else
                                                            <small class="text-muted">{{ $contract->end_date->format('M d, Y') }}</small>
                                                        @endif
                                                    @else
                                                        <small class="text-muted">Indefinite</small>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                @switch($contract->priority)
                                                    @case('low')
                                                        <span class="badge bg-success text-white">Low</span>
                                                        @break
                                                    @case('medium')
                                                        <span class="badge bg-warning text-dark">Medium</span>
                                                        @break
                                                    @case('high')
                                                        <span class="badge bg-danger text-white">High</span>
                                                        @break
                                                    @case('critical')
                                                        <span class="badge bg-dark text-white">Critical</span>
                                                        @break
                                                    @default
                                                        <span class="badge bg-secondary text-white">{{ ucfirst($contract->priority) }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.contracts.show', $contract) }}" 
                                                       class="btn btn-sm btn-info" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    
                                                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                                        @if($contract->status === 'draft')
                                                            <a href="{{ route('hr.contracts.edit', $contract) }}" 
                                                               class="btn btn-sm btn-warning" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                        @endif
                                                        
                                                        @if($contract->status === 'draft')
                                                            <button type="button" class="btn btn-sm btn-success" 
                                                                    onclick="approveContract({{ $contract->id }})" title="Approve">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        @endif
                                                        
                                                        @if($contract->canBeRenewed())
                                                            <button type="button" class="btn btn-sm btn-info" 
                                                                    onclick="renewContract({{ $contract->id }})" title="Renew">
                                                                <i class="fas fa-redo"></i>
                                                            </button>
                                                        @endif
                                                        
                                                        @if($contract->canBeTerminated())
                                                            <button type="button" class="btn btn-sm btn-danger" 
                                                                    onclick="terminateContract({{ $contract->id }})" title="Terminate">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        @endif
                                                    @endif
                                                    
                                                    @if($contract->contract_file_path)
                                                        <a href="{{ route('hr.contracts.download', $contract) }}" 
                                                           class="btn btn-sm btn-secondary" title="Download">
                                                            <i class="fas fa-download"></i>
                                                        </a>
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
                            {{ $contracts->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-file-contract fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Contracts Found</h5>
                            <p class="text-muted">There are no contracts to display at the moment.</p>
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                <a href="{{ route('hr.contracts.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Create First Contract
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Approve Contract Modal -->
<div class="modal fade" id="approveContractModal" tabindex="-1" aria-labelledby="approveContractModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="approveContractModalLabel">Approve Contract</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="approveContractForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="approval_notes" class="form-label">Approval Notes (Optional)</label>
                        <textarea class="form-control" id="approval_notes" name="approval_notes" rows="3" placeholder="Add any notes about this approval..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve Contract</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Renew Contract Modal -->
<div class="modal fade" id="renewContractModal" tabindex="-1" aria-labelledby="renewContractModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="renewContractModalLabel">Renew Contract</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="renewContractForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="renewal_term_months" class="form-label">Renewal Term (Months)</label>
                        <input type="number" class="form-control" id="renewal_term_months" name="renewal_term_months" min="1" max="120" required>
                    </div>
                    <div class="mb-3">
                        <label for="renewal_notes" class="form-label">Renewal Notes (Optional)</label>
                        <textarea class="form-control" id="renewal_notes" name="renewal_notes" rows="3" placeholder="Add any notes about this renewal..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info">Renew Contract</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Terminate Contract Modal -->
<div class="modal fade" id="terminateContractModal" tabindex="-1" aria-labelledby="terminateContractModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="terminateContractModalLabel">Terminate Contract</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="terminateContractForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="termination_reason" class="form-label">Termination Reason *</label>
                        <input type="text" class="form-control" id="termination_reason" name="termination_reason" required>
                    </div>
                    <div class="mb-3">
                        <label for="termination_type" class="form-label">Termination Type *</label>
                        <select class="form-control" id="termination_type" name="termination_type" required>
                            <option value="">Select termination type</option>
                            <option value="voluntary">Voluntary</option>
                            <option value="involuntary">Involuntary</option>
                            <option value="mutual">Mutual</option>
                            <option value="expiration">Expiration</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="termination_notes" class="form-label">Termination Notes (Optional)</label>
                        <textarea class="form-control" id="termination_notes" name="termination_notes" rows="3" placeholder="Add any notes about this termination..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="severance_pay" class="form-label">Severance Pay (Optional)</label>
                        <input type="number" class="form-control" id="severance_pay" name="severance_pay" min="0" step="0.01" placeholder="0.00">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Terminate Contract</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Filter functionality
    $('#applyFilters').click(function() {
        const type = $('#typeFilter').val();
        const status = $('#statusFilter').val();
        const priority = $('#priorityFilter').val();
        const department = $('#departmentFilter').val();
        const employee = $('#employeeFilter').val();
        const search = $('#searchInput').val();
        
        // Apply filters to table rows
        $('#contractsTable tbody tr').each(function() {
            let show = true;
            
            // Type filter
            if (type && !$(this).find('td:nth-child(2) .badge').text().toLowerCase().includes(type.toLowerCase())) {
                show = false;
            }
            
            // Status filter
            if (status && !$(this).find('td:nth-child(5) .badge').text().toLowerCase().includes(status.toLowerCase())) {
                show = false;
            }
            
            // Priority filter
            if (priority && !$(this).find('td:nth-child(7) .badge').text().toLowerCase().includes(priority.toLowerCase())) {
                show = false;
            }
            
            // Department filter
            if (department && !$(this).find('td:nth-child(4) .badge').text().toLowerCase().includes(department.toLowerCase())) {
                show = false;
            }
            
            // Employee filter
            if (employee && !$(this).find('td:nth-child(3) .font-weight-bold').text().toLowerCase().includes(employee.toLowerCase())) {
                show = false;
            }
            
            // Search filter
            if (search) {
                const contractTitle = $(this).find('td:nth-child(1) .font-weight-bold').text().toLowerCase();
                const contractNumber = $(this).find('td:nth-child(1) small').text().toLowerCase();
                if (!contractTitle.includes(search.toLowerCase()) && !contractNumber.includes(search.toLowerCase())) {
                    show = false;
                }
            }
            
            $(this).toggle(show);
        });
    });
    
    // Clear filters
    $('#clearFilters').click(function() {
        $('#typeFilter, #statusFilter, #priorityFilter, #departmentFilter, #employeeFilter').val('');
        $('#searchInput').val('');
        $('#applyFilters').click();
    });
    
    // Search on keyup
    $('#searchInput').on('keyup', function() {
        if ($(this).val() === '') {
            $('#applyFilters').click();
        }
    });
    
    // Auto-apply filters on change
    $('#typeFilter, #statusFilter, #priorityFilter, #departmentFilter, #employeeFilter').on('change', function() {
        $('#applyFilters').click();
    });
});

// Contract action functions
function approveContract(contractId) {
    $('#approveContractForm').attr('action', `/hr/contracts/${contractId}/approve`);
    $('#approveContractModal').modal('show');
}

function renewContract(contractId) {
    $('#renewContractForm').attr('action', `/hr/contracts/${contractId}/renew`);
    $('#renewContractModal').modal('show');
}

function terminateContract(contractId) {
    $('#terminateContractForm').attr('action', `/hr/contracts/${contractId}/terminate`);
    $('#terminateContractModal').modal('show');
}
</script>
@endpush

<style>
/* Ensure table text is visible */
.table {
    color: #212529;
}

.table th {
    color: #495057;
    font-weight: 600;
    background-color: #f8f9fa;
}

.table td {
    color: #212529;
    vertical-align: middle;
}

.table .font-weight-bold {
    color: #212529 !important;
}

.table .text-muted {
    color: #6c757d !important;
}

/* Badge styling */
.badge {
    font-size: 0.75rem;
    font-weight: 500;
}

.bg-info {
    background-color: #17a2b8 !important;
}

.bg-success {
    background-color: #28a745 !important;
}

.bg-warning {
    background-color: #ffc107 !important;
}

.bg-secondary {
    background-color: #6c757d !important;
}

.bg-danger {
    background-color: #dc3545 !important;
}

.bg-dark {
    background-color: #343a40 !important;
}

/* Button styling */
.btn-group .btn {
    margin-right: 2px;
}

.btn-group .btn:last-child {
    margin-right: 0;
}

/* Card styling */
.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

/* Statistics cards */
.border-left-primary {
    border-left: 0.25rem solid #007bff !important;
}

.border-left-success {
    border-left: 0.25rem solid #28a745 !important;
}

.border-left-info {
    border-left: 0.25rem solid #17a2b8 !important;
}

.border-left-warning {
    border-left: 0.25rem solid #ffc107 !important;
}

.text-gray-800 {
    color: #5a5c69 !important;
}

.text-gray-300 {
    color: #dddfeb !important;
}
</style>































