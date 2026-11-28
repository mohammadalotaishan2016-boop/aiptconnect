@extends('hr::layouts.app')

@section('title', 'Monthly Salary Confirmations')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-calendar-alt text-primary me-2"></i>
                        Monthly Salary Confirmations
                    </h1>
                    <p class="text-muted mb-0">
                        Manage and track salary confirmations for {{ \Carbon\Carbon::createFromFormat('Y-m', $currentMonth)->format('F Y') }}
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hr.salary-confirmations.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to All Confirmations
                    </a>
                    <button type="button" class="btn btn-success" onclick="generateMonthlyConfirmations()">
                        <i class="fas fa-plus me-2"></i>
                        Generate for {{ \Carbon\Carbon::createFromFormat('Y-m', $currentMonth)->format('F Y') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Month Selector -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.salary-confirmations.monthly') }}" class="row align-items-end">
                        <div class="col-md-4">
                            <label for="month_year" class="form-label">Select Month</label>
                            <select class="form-control" id="month_year" name="month_year" onchange="this.form.submit()">
                                @php
                                    $currentDate = \Carbon\Carbon::now();
                                    for ($i = 0; $i < 12; $i++) {
                                        $date = $currentDate->copy()->subMonths($i);
                                        $value = $date->format('Y-m');
                                        $label = $date->format('F Y');
                                        $selected = $value === $currentMonth ? 'selected' : '';
                                        echo "<option value=\"{$value}\" {$selected}>{$label}</option>";
                                    }
                                @endphp
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>
                                View Month
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $salaryConfirmations->total() }}</h4>
                            <small>Total Confirmations</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-list fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $salaryConfirmations->where('status', 'pending')->count() }}</h4>
                            <small>Pending</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $salaryConfirmations->where('status', 'confirmed')->count() }}</h4>
                            <small>Confirmed</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $salaryConfirmations->where('status', 'disputed')->count() }}</h4>
                            <small>Disputed</small>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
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
                    <h5 class="card-title mb-0">
                        <i class="fas fa-table me-2"></i>
                        Salary Confirmations for {{ \Carbon\Carbon::createFromFormat('Y-m', $currentMonth)->format('F Y') }}
                    </h5>
                </div>
                <div class="card-body">
                    @if($salaryConfirmations->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="monthlyConfirmationsTable">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Position</th>
                                        <th>Salary Amount</th>
                                        <th>Payment Method</th>
                                        <th>Payment Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($salaryConfirmations as $confirmation)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    @if($confirmation->employee->img_path)
                                                        <img src="{{ asset($confirmation->employee->img_path) }}" 
                                                             class="rounded-circle me-2" width="32" height="32" 
                                                             alt="{{ $confirmation->employee->full_name }}">
                                                    @else
                                                        <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center me-2" 
                                                             style="width: 32px; height: 32px;">
                                                            <i class="fas fa-user text-white"></i>
                                                        </div>
                                                    @endif
                                                    <div>
                                                        <div class="font-weight-bold text-dark">{{ $confirmation->employee->full_name }}</div>
                                                        <small class="text-muted">{{ $confirmation->employee->employee_id }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info text-white">
                                                    {{ $confirmation->employee->department->name ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary text-white">
                                                    {{ $confirmation->employee->position->title ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold text-success">
                                                    {{ $confirmation->currency }} {{ number_format($confirmation->salary_amount, 2) }}
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark">
                                                    {{ ucfirst(str_replace('_', ' ', $confirmation->payment_method)) }}
                                                </span>
                                            </td>
                                            <td>
                                                {{ $confirmation->payment_date ? \Carbon\Carbon::parse($confirmation->payment_date)->format('M d, Y') : 'N/A' }}
                                            </td>
                                            <td>
                                                @switch($confirmation->status)
                                                    @case('pending')
                                                        <span class="badge bg-warning text-dark">Pending</span>
                                                        @break
                                                    @case('confirmed')
                                                        <span class="badge bg-success text-white">Confirmed</span>
                                                        @break
                                                    @case('disputed')
                                                        <span class="badge bg-danger text-white">Disputed</span>
                                                        @break
                                                    @default
                                                        <span class="badge bg-secondary text-white">{{ ucfirst($confirmation->status) }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.salary-confirmations.show', $confirmation) }}" 
                                                       class="btn btn-sm btn-info" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @if($confirmation->status === 'pending')
                                                        <button type="button" class="btn btn-sm btn-success" 
                                                                onclick="markAsSet({{ $confirmation->id }})" title="Mark as Set">
                                                            <i class="fas fa-check-double"></i>
                                                        </button>
                                                    @endif
                                                    @if($confirmation->status === 'disputed')
                                                        <button type="button" class="btn btn-sm btn-warning" 
                                                                onclick="viewDispute({{ $confirmation->id }})" title="View Dispute">
                                                            <i class="fas fa-exclamation-circle"></i>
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
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Salary Confirmations Found</h5>
                            <p class="text-muted">
                                No salary confirmations have been generated for {{ \Carbon\Carbon::createFromFormat('Y-m', $currentMonth)->format('F Y') }} yet.
                            </p>
                            <button type="button" class="btn btn-primary" onclick="generateMonthlyConfirmations()">
                                <i class="fas fa-plus me-2"></i>
                                Generate Confirmations
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Generate Monthly Confirmations Modal -->
<div class="modal fade" id="generateConfirmationsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Generate Monthly Salary Confirmations</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Note:</strong> This will generate salary confirmations for all active employees for {{ \Carbon\Carbon::createFromFormat('Y-m', $currentMonth)->format('F Y') }}.
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <label for="default_salary" class="form-label">Default Salary Amount</label>
                        <input type="number" class="form-control" id="default_salary" name="default_salary" 
                               placeholder="Enter default salary amount" step="0.01">
                        <small class="form-text text-muted">Leave empty to use employee's current salary</small>
                    </div>
                    <div class="col-md-6">
                        <label for="default_currency" class="form-label">Default Currency</label>
                        <select class="form-control" id="default_currency" name="default_currency">
                            <option value="EGP" selected>EGP (Egyptian Pound)</option>
                            <option value="SAR">SAR (Saudi Riyal)</option>
                            <option value="USD">USD (US Dollar)</option>
                            <option value="EUR">EUR (Euro)</option>
                            <option value="GBP">GBP (British Pound)</option>
                        </select>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-md-6">
                        <label for="payment_method" class="form-label">Default Payment Method</label>
                        <select class="form-control" id="payment_method" name="payment_method">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="check">Check</option>
                            <option value="cash">Cash</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="payment_date" class="form-label">Payment Date</label>
                        <input type="date" class="form-control" id="payment_date" name="payment_date" 
                               value="{{ date('Y-m-d') }}">
                    </div>
                </div>
                
                <div class="mt-3">
                    <label for="notes" class="form-label">General Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3" 
                              placeholder="Any general notes for this month's salary confirmations..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="confirmGenerate()">
                    <i class="fas fa-magic me-2"></i>
                    Generate Confirmations
                </button>
            </div>
        </div>
    </div>
</div>

<!-- View Dispute Modal -->
<div class="modal fade" id="viewDisputeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Salary Dispute Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="disputeDetails">
                <!-- Dispute details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize DataTable
    if ($('#monthlyConfirmationsTable').length) {
        $('#monthlyConfirmationsTable').DataTable({
            pageLength: 25,
            order: [[0, 'asc']],
            responsive: true
        });
    }
});

function generateMonthlyConfirmations() {
    $('#generateConfirmationsModal').modal('show');
}

function confirmGenerate() {
    const defaultSalary = $('#default_salary').val();
    const defaultCurrency = $('#default_currency').val();
    const paymentMethod = $('#payment_method').val();
    const paymentDate = $('#payment_date').val();
    const notes = $('#notes').val();
    
    // Show loading state
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating...';
    btn.disabled = true;
    
    // Make AJAX call to generate confirmations
    $.ajax({
        url: '{{ route("hr.salary-confirmations.generate-monthly") }}',
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            month_year: '{{ $currentMonth }}',
            default_salary: defaultSalary,
            default_currency: defaultCurrency,
            payment_method: paymentMethod,
            payment_date: paymentDate,
            notes: notes
        },
        success: function(response) {
            $('#generateConfirmationsModal').modal('hide');
            
            if (response.success) {
                // Show success message
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: response.message,
                    confirmButtonText: 'OK'
                }).then(() => {
                    // Reload the page to show new confirmations
                    location.reload();
                });
            } else {
                // Show error message
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: response.message || 'Failed to generate salary confirmations',
                    confirmButtonText: 'OK'
                });
            }
        },
        error: function(xhr) {
            let errorMessage = 'Failed to generate salary confirmations';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
            
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: errorMessage,
                confirmButtonText: 'OK'
            });
        },
        complete: function() {
            // Reset button state
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    });
}

function markAsSet(confirmationId) {
    Swal.fire({
        title: 'Mark as Set?',
        text: 'This will mark the salary as processed and set.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, mark as set',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/hr/salary-confirmations/${confirmationId}/mark-set`,
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Salary marked as set successfully',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Failed to mark salary as set',
                        confirmButtonText: 'OK'
                    });
                }
            });
        }
    });
}

function viewDispute(confirmationId) {
    // Load dispute details via AJAX
    $.get(`/hr/salary-confirmations/${confirmationId}`, function(data) {
        const confirmation = data.salary_confirmation;
        let disputeHtml = `
            <div class="alert alert-warning">
                <strong>Dispute Reason:</strong><br>
                ${confirmation.dispute_reason || 'No reason provided'}
            </div>
        `;
        
        if (confirmation.dispute_details) {
            disputeHtml += `
                <div class="alert alert-info">
                    <strong>Additional Details:</strong><br>
                    ${confirmation.dispute_details}
                </div>
            `;
        }
        
        disputeHtml += `
            <div class="row">
                <div class="col-md-6">
                    <strong>Disputed At:</strong><br>
                    ${new Date(confirmation.disputed_at).toLocaleString()}
                </div>
                <div class="col-md-6">
                    <strong>Employee:</strong><br>
                    ${confirmation.employee.full_name}
                </div>
            </div>
        `;
        
        $('#disputeDetails').html(disputeHtml);
        $('#viewDisputeModal').modal('show');
    });
}
</script>
@endpush

<style>
/* Custom styling for the monthly view */
.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.badge {
    font-size: 0.75rem;
    padding: 0.375rem 0.75rem;
}

.table th {
    background-color: #f8f9fa;
    border-top: none;
    font-weight: 600;
    color: #495057;
}

.table td {
    vertical-align: middle;
}

.btn-group .btn {
    margin-right: 0.25rem;
}

.btn-group .btn:last-child {
    margin-right: 0;
}

/* Statistics cards */
.card.bg-primary, .card.bg-success, .card.bg-danger, .card.bg-warning {
    border: none;
}

.card.bg-primary .card-body, .card.bg-success .card-body, 
.card.bg-danger .card-body, .card.bg-warning .card-body {
    padding: 1.5rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .d-flex.justify-content-between {
        flex-direction: column;
        gap: 1rem;
    }
    
    .btn-group {
        display: flex;
        flex-direction: column;
    }
    
    .btn-group .btn {
        margin-bottom: 0.25rem;
        margin-right: 0;
    }
}
</style>































