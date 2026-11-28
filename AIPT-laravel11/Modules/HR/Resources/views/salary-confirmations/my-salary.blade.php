@extends('hr::layouts.app')

@section('title', 'My Salary Confirmations')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-money-bill-wave"></i>
                        My Salary Confirmations
                    </h5>
                </div>
                <div class="card-body">
                    @if($salaryConfirmations->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Month/Year</th>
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
                                                <strong>{{ \Carbon\Carbon::createFromFormat('Y-m', $confirmation->month_year)->format('F Y') }}</strong>
                                            </td>
                                            <td>
                                                <span class="font-weight-bold text-success">
                                                    {{ $confirmation->currency }} {{ number_format($confirmation->salary_amount, 2) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-info">
                                                    {{ ucfirst(str_replace('_', ' ', $confirmation->payment_method)) }}
                                                </span>
                                            </td>
                                            <td>
                                                {{ $confirmation->payment_date ? \Carbon\Carbon::parse($confirmation->payment_date)->format('M d, Y') : 'N/A' }}
                                            </td>
                                            <td>
                                                <span class="badge badge-{{ $confirmation->status === 'confirmed' ? 'success' : ($confirmation->status === 'disputed' ? 'danger' : 'warning') }}">
                                                    {{ ucfirst($confirmation->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.salary-confirmations.show', $confirmation) }}" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i>
                                                        View Details
                                                    </a>
                                                    @if($confirmation->status === 'pending')
                                                        <button type="button" class="btn btn-sm btn-success" onclick="confirmSalary({{ $confirmation->id }})">
                                                            <i class="fas fa-check"></i>
                                                            Confirm
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="disputeSalary({{ $confirmation->id }})">
                                                            <i class="fas fa-times"></i>
                                                            Dispute
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-flex justify-content-center mt-3">
                            {{ $salaryConfirmations->links() }}
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Salary Confirmations Found</h5>
                            <p class="text-muted">You haven't received any salary confirmations yet.</p>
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
                <h5 class="modal-title" id="confirmSalaryModalLabel">Confirm Salary Receipt</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="confirmSalaryForm">
                    <input type="hidden" id="confirmSalaryId" name="salary_confirmation_id">
                    <div class="mb-3">
                        <label for="confirmation_notes" class="form-label">Additional Notes (Optional)</label>
                        <textarea class="form-control" id="confirmation_notes" name="notes" rows="3" placeholder="Any additional comments about this salary payment..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="submitSalaryConfirmation()">Confirm Receipt</button>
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
                <form id="disputeSalaryForm">
                    <input type="hidden" id="disputeSalaryId" name="salary_confirmation_id">
                    <div class="mb-3">
                        <label for="dispute_reason" class="form-label">Reason for Dispute <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="dispute_reason" name="dispute_reason" rows="4" required placeholder="Please provide a detailed reason for disputing this salary..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="dispute_details" class="form-label">Additional Details</label>
                        <textarea class="form-control" id="dispute_details" name="dispute_details" rows="3" placeholder="Any additional details or evidence..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="submitSalaryDispute()">Submit Dispute</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
/* Ensure table text is black and readable */
.table {
    color: #000000 !important;
}

.table td, .table th {
    color: #000000 !important;
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: rgba(0, 0, 0, 0.05);
}

.table-striped tbody tr:nth-of-type(even) {
    background-color: rgba(255, 255, 255, 1);
}

/* Ensure form elements are readable */
.form-control, .form-label {
    color: #000000 !important;
}

/* Button styling */
.btn {
    font-weight: 500;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

/* Status badges */
.badge {
    font-weight: 500;
}

.badge-success {
    background-color: #28a745;
    color: #ffffff;
}

.badge-warning {
    background-color: #ffc107;
    color: #000000;
}

.badge-danger {
    background-color: #dc3545;
    color: #ffffff;
}

.badge-info {
    background-color: #17a2b8;
    color: #ffffff;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize any JavaScript functionality here
    console.log('My salary page loaded successfully');
});

function confirmSalary(salaryConfirmationId) {
    document.getElementById('confirmSalaryId').value = salaryConfirmationId;
    const modal = new bootstrap.Modal(document.getElementById('confirmSalaryModal'));
    modal.show();
}

function disputeSalary(salaryConfirmationId) {
    document.getElementById('disputeSalaryId').value = salaryConfirmationId;
    const modal = new bootstrap.Modal(document.getElementById('disputeSalaryModal'));
    modal.show();
}

function submitSalaryConfirmation() {
    const salaryConfirmationId = document.getElementById('confirmSalaryId').value;
    const notes = document.getElementById('confirmation_notes').value;
    
    // Show loading state
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Confirming...';
    btn.disabled = true;
    
    // Make AJAX call to confirm the salary
    $.ajax({
        url: '/hr/salary-confirmations/' + salaryConfirmationId + '/confirm',
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            notes: notes
        },
        success: function(response) {
            const modal = bootstrap.Modal.getInstance(document.getElementById('confirmSalaryModal'));
            modal.hide();
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: 'Salary receipt confirmed successfully',
                confirmButtonText: 'OK'
            }).then(() => {
                location.reload();
            });
        },
        error: function(xhr) {
            let errorMessage = 'Failed to confirm salary receipt';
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

function submitSalaryDispute() {
    const salaryConfirmationId = document.getElementById('disputeSalaryId').value;
    const reason = document.getElementById('dispute_reason').value;
    const details = document.getElementById('dispute_details').value;
    
    if (!reason.trim()) {
        Swal.fire({
            icon: 'warning',
            title: 'Required Field',
            text: 'Please provide a reason for the dispute.',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    // Show loading state
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
    btn.disabled = true;
    
    // Make AJAX call to submit the dispute
    $.ajax({
        url: '/hr/salary-confirmations/' + salaryConfirmationId + '/dispute',
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            dispute_reason: reason,
            dispute_details: details
        },
        success: function(response) {
            const modal = bootstrap.Modal.getInstance(document.getElementById('disputeSalaryModal'));
            modal.hide();
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: 'Salary dispute submitted successfully',
                confirmButtonText: 'OK'
            }).then(() => {
                location.reload();
            });
        },
        error: function(xhr) {
            let errorMessage = 'Failed to submit salary dispute';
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
</script>
@endpush

