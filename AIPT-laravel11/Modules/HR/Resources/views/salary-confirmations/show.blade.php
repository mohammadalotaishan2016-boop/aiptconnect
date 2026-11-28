@extends('hr::layouts.app')

@section('title', 'Salary Confirmation Details')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-eye text-primary me-2"></i>
                        Salary Confirmation Details
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                View detailed information about this salary confirmation
                            @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                View salary confirmation details for your team member
                            @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                Review your salary confirmation details
                            @endif
                        @else
                            View detailed information about this salary confirmation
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
                    
                    <a href="{{ route('hr.salary-confirmations.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Salary Confirmations
                    </a>
                    
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                        <a href="{{ route('hr.salary-confirmations.edit', $salaryConfirmation) }}" class="btn btn-warning">
                            <i class="fas fa-edit me-2"></i>
                            Edit
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Status Alert -->
    @if($salaryConfirmation->status === 'pending')
        <div class="alert alert-warning" role="alert">
            <i class="fas fa-clock me-2"></i>
            <strong>Pending Confirmation:</strong> This salary payment is waiting for employee confirmation.
        </div>
    @elseif($salaryConfirmation->status === 'confirmed')
        <div class="alert alert-success" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <strong>Confirmed:</strong> This salary payment has been confirmed by the employee.
        </div>
    @elseif($salaryConfirmation->status === 'disputed')
        <div class="alert alert-danger" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Disputed:</strong> This salary payment has been disputed by the employee.
        </div>
    @elseif($salaryConfirmation->status === 'processed')
        <div class="alert alert-info" role="alert">
            <i class="fas fa-cog me-2"></i>
            <strong>Processed:</strong> This salary payment has been processed by the system.
        </div>
    @endif

    <div class="row">
        <!-- Main Information -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-info-circle me-2"></i>
                        Basic Information
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted">Employee</label>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm mr-3">
                                        @if($salaryConfirmation->employee && $salaryConfirmation->employee->image)
                                            <img src="{{ asset('storage/' . $salaryConfirmation->employee->image) }}" 
                                                 alt="{{ $salaryConfirmation->employee->first_name }}" class="rounded-circle" width="150" height="150">
                                        @else
                                            <img src="https://ui-avatars.com/api/?name={{ urlencode(($salaryConfirmation->employee->first_name ?? 'Unknown') . ' ' . ($salaryConfirmation->employee->last_name ?? 'Employee')) }}&color=7F9CF5&background=EBF4FF&size=150" 
                                                 alt="{{ $salaryConfirmation->employee->first_name ?? 'Unknown' }}" class="rounded-circle" width="150" height="150">
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-weight-bold">{{ $salaryConfirmation->employee->first_name ?? 'Unknown' }} {{ $salaryConfirmation->employee->last_name ?? 'Employee' }}</div>
                                        <small class="text-muted">{{ $salaryConfirmation->employee->position->title ?? 'N/A' }}</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted">Period</label>
                                <div class="font-weight-bold">{{ \Carbon\Carbon::parse($salaryConfirmation->month_year)->format('F Y') }}</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted">Salary Amount</label>
                                <div class="h4 font-weight-bold text-primary">{{ number_format($salaryConfirmation->salary_amount, 2) }} {{ $salaryConfirmation->currency }}</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted">Payment Method</label>
                                <div class="font-weight-bold">{{ ucfirst(str_replace('_', ' ', $salaryConfirmation->payment_method)) }}</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted">Status</label>
                                <div>
                                    @switch($salaryConfirmation->status)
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
                                            <span class="badge badge-secondary">{{ ucfirst($salaryConfirmation->status) }}</span>
                                    @endswitch
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted">Created Date</label>
                                <div class="font-weight-bold">{{ $salaryConfirmation->created_at->format('M d, Y H:i') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Salary Breakdown -->
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-calculator me-2"></i>
                        Salary Breakdown
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <div class="h5 text-primary">{{ number_format($salaryConfirmation->salary_breakdown['base_salary'] ?? 0, 2) }}</div>
                                <small class="text-muted">Base Salary</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <div class="h5 text-success">{{ number_format($salaryConfirmation->salary_breakdown['overtime_pay'] ?? 0, 2) }}</div>
                                <small class="text-muted">Overtime Pay</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center p-3 border rounded">
                                <div class="h5 text-info">{{ number_format($salaryConfirmation->salary_breakdown['bonus_pay'] ?? 0, 2) }}</div>
                                <small class="text-muted">Bonus Pay</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Deductions -->
            @if($salaryConfirmation->deductions && count(array_filter($salaryConfirmation->deductions)) > 0)
                <div class="card mb-4">
                    <div class="card-header">
                        <h4 class="card-title">
                            <i class="fas fa-minus-circle me-2 text-danger"></i>
                            Deductions
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($salaryConfirmation->deductions as $type => $amount)
                                @if($amount > 0)
                                    <div class="col-md-4">
                                        <div class="text-center p-3 border rounded">
                                            <div class="h5 text-danger">-{{ number_format($amount, 2) }}</div>
                                            <small class="text-muted">{{ ucfirst($type) }}</small>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Bonuses & Allowances -->
            @if($salaryConfirmation->bonuses && count(array_filter($salaryConfirmation->bonuses)) > 0)
                <div class="card mb-4">
                    <div class="card-header">
                        <h4 class="card-title">
                            <i class="fas fa-plus-circle me-2 text-success"></i>
                            Bonuses & Allowances
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($salaryConfirmation->bonuses as $type => $amount)
                                @if($amount > 0)
                                    <div class="col-md-4">
                                        <div class="text-center p-3 border rounded">
                                            <div class="h5 text-success">+{{ number_format($amount, 2) }}</div>
                                            <small class="text-muted">{{ ucfirst(str_replace('_', ' ', $type)) }}</small>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Notes -->
            @if($salaryConfirmation->notes)
                <div class="card mb-4">
                    <div class="card-header">
                        <h4 class="card-title">
                            <i class="fas fa-sticky-note me-2"></i>
                            Notes
                        </h4>
                    </div>
                    <div class="card-body">
                        <p class="mb-0">{{ $salaryConfirmation->notes }}</p>
                    </div>
                </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Payment Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-credit-card me-2"></i>
                        Payment Information
                    </h4>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label text-muted">Payment Date</label>
                        <div class="font-weight-bold">
                            @if($salaryConfirmation->payment_date)
                                {{ \Carbon\Carbon::parse($salaryConfirmation->payment_date)->format('M d, Y') }}
                            @else
                                <span class="text-muted">Not set</span>
                            @endif
                        </div>
                    </div>
                    
                    @if($salaryConfirmation->bank_transaction_id)
                        <div class="mb-3">
                            <label class="form-label text-muted">Transaction ID</label>
                            <div class="font-weight-bold">{{ $salaryConfirmation->bank_transaction_id }}</div>
                        </div>
                    @endif
                    
                    <div class="mb-3">
                        <label class="form-label text-muted">Payment Status</label>
                        <div>
                            @if($salaryConfirmation->is_processed)
                                <span class="badge badge-success">Processed</span>
                                @if($salaryConfirmation->processed_at)
                                    <br><small class="text-muted">{{ $salaryConfirmation->processed_at->format('M d, Y H:i') }}</small>
                                @endif
                            @else
                                <span class="badge badge-warning">Pending Processing</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Confirmation Actions -->
            @if($salaryConfirmation->status === 'pending' && auth()->user()->hrEmployee && auth()->user()->hrEmployee->id === $salaryConfirmation->employee_id)
                <div class="card mb-4">
                    <div class="card-header">
                        <h4 class="card-title">
                            <i class="fas fa-tasks me-2"></i>
                            Actions Required
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-success confirm-salary" data-id="{{ $salaryConfirmation->id }}">
                                <i class="fas fa-check me-2"></i>
                                Confirm Salary
                            </button>
                            <button type="button" class="btn btn-danger dispute-salary" data-id="{{ $salaryConfirmation->id }}">
                                <i class="fas fa-times me-2"></i>
                                Dispute Salary
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Timeline -->
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-history me-2"></i>
                        Timeline
                    </h4>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-marker bg-primary"></div>
                            <div class="timeline-content">
                                <div class="font-weight-bold">Created</div>
                                <small class="text-muted">{{ $salaryConfirmation->created_at->format('M d, Y H:i') }}</small>
                            </div>
                        </div>
                        
                        @if($salaryConfirmation->confirmed_at)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-success"></div>
                                <div class="timeline-content">
                                    <div class="font-weight-bold">Confirmed by Employee</div>
                                    <small class="text-muted">{{ $salaryConfirmation->confirmed_at->format('M d, Y H:i') }}</small>
                                </div>
                            </div>
                        @endif
                        
                        @if($salaryConfirmation->disputed_at)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-danger"></div>
                                <div class="timeline-content">
                                    <div class="font-weight-bold">Disputed by Employee</div>
                                    <small class="text-muted">{{ $salaryConfirmation->disputed_at->format('M d, Y H:i') }}</small>
                                    @if($salaryConfirmation->dispute_reason)
                                        <br><small class="text-muted">Reason: {{ $salaryConfirmation->dispute_reason }}</small>
                                    @endif
                                </div>
                            </div>
                        @endif
                        
                        @if($salaryConfirmation->processed_at)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-info"></div>
                                <div class="timeline-content">
                                    <div class="font-weight-bold">Processed</div>
                                    <small class="text-muted">{{ $salaryConfirmation->processed_at->format('M d, Y H:i') }}</small>
                                </div>
                            </div>
                        @endif
                    </div>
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

@push('styles')
<style>
.timeline {
    position: relative;
    padding-left: 20px;
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -25px;
    top: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.timeline-content {
    padding-left: 10px;
}

.timeline-item:not(:last-child)::after {
    content: '';
    position: absolute;
    left: -19px;
    top: 12px;
    width: 2px;
    height: calc(100% + 8px);
    background-color: #e3e6f0;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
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
});
</script>
@endpush
































