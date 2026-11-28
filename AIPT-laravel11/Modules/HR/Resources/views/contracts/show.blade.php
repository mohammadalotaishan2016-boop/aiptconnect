@extends('hr::layouts.app')

@section('title', 'Contract Details - ' . $contract->contract_number)

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0">
                        <i class="fas fa-file-contract text-primary me-2"></i>
                        Contract #{{ $contract->contract_number }}
                    </h1>
                    <p class="text-muted mb-0">{{ $contract->title }}</p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                        @if($contract->status === 'draft')
                            <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editContractModal">
                                <i class="fas fa-edit me-2"></i>
                                Edit
                            </button>
                        @endif
                        
                        @if($contract->status === 'draft')
                            <button class="btn btn-success" onclick="approveContract()">
                                <i class="fas fa-check me-2"></i>
                                Approve
                            </button>
                        @endif
                        
                        @if($contract->canBeRenewed())
                            <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#renewContractModal">
                                <i class="fas fa-redo me-2"></i>
                                Renew
                            </button>
                        @endif
                        
                        @if($contract->canBeTerminated())
                            <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#terminateContractModal">
                                <i class="fas fa-times-circle me-2"></i>
                                Terminate
                            </button>
                        @endif
                    @endif
                    
                    @if($contract->contract_file_path)
                        <a href="{{ route('hr.contracts.download', $contract) }}" class="btn btn-outline-primary">
                            <i class="fas fa-download me-2"></i>
                            Download PDF
                        </a>
                    @endif
                    
                    <a href="{{ route('hr.contracts.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Alerts -->
    @if($contract->is_expiring_soon)
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Contract Expiring Soon!</strong>
            This contract will expire in {{ $contract->days_until_expiry }} days on {{ $contract->end_date->format('M d, Y') }}.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($contract->is_expired)
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <strong>Contract Expired!</strong>
            This contract expired on {{ $contract->end_date->format('M d, Y') }}.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <!-- Main Contract Information -->
        <div class="col-md-8">
            <!-- Contract Overview -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Contract Overview
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Contract Number:</strong></td>
                                    <td><span class="badge bg-dark">{{ $contract->contract_number }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Type:</strong></td>
                                    <td><span class="badge bg-info">{{ ucfirst($contract->type) }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        @switch($contract->status)
                                            @case('active')
                                                <span class="badge bg-success">Active</span>
                                                @break
                                            @case('draft')
                                                <span class="badge bg-secondary">Draft</span>
                                                @break
                                            @case('expired')
                                                <span class="badge bg-danger">Expired</span>
                                                @break
                                            @case('terminated')
                                                <span class="badge bg-dark">Terminated</span>
                                                @break
                                            @case('renewed')
                                                <span class="badge bg-primary">Renewed</span>
                                                @break
                                            @default
                                                <span class="badge bg-secondary">{{ ucfirst($contract->status) }}</span>
                                        @endswitch
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Priority:</strong></td>
                                    <td>
                                        @switch($contract->priority)
                                            @case('critical')
                                                <span class="badge bg-danger">Critical</span>
                                                @break
                                            @case('high')
                                                <span class="badge bg-warning">High</span>
                                                @break
                                            @case('medium')
                                                <span class="badge bg-info">Medium</span>
                                                @break
                                            @default
                                                <span class="badge bg-secondary">Low</span>
                                        @endswitch
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Start Date:</strong></td>
                                    <td>{{ $contract->start_date ? $contract->start_date->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>End Date:</strong></td>
                                    <td>{{ $contract->end_date ? $contract->end_date->format('M d, Y') : 'Indefinite' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Duration:</strong></td>
                                    <td><strong class="text-primary">{{ $contract->contract_duration }}</strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Renewable:</strong></td>
                                    <td>
                                        @if($contract->is_renewable)
                                            <span class="badge bg-success">Yes</span>
                                            @if($contract->renewal_term_months)
                                                ({{ $contract->renewal_term_months }} months)
                                            @endif
                                        @else
                                            <span class="badge bg-secondary">No</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Employee Information -->
            @if($contract->employee)
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user me-2"></i>
                            Employee Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                @if($contract->employee->image)
                                    <img src="{{ asset('storage/' . $contract->employee->image) }}" 
                                         class="rounded-circle" 
                                         style="width: 80px; height: 80px; object-fit: cover;"
                                         alt="{{ $contract->employee->first_name }}">
                                @else
                                    <div class="avatar-title bg-primary rounded-circle" style="width: 80px; height: 80px; font-size: 32px; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                                        {{ substr($contract->employee->first_name, 0, 1) }}{{ substr($contract->employee->last_name, 0, 1) }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-10">
                                <h5 class="mb-1">{{ $contract->employee->first_name }} {{ $contract->employee->last_name }}</h5>
                                <p class="text-muted mb-1">
                                    <i class="fas fa-id-card me-2"></i>{{ $contract->employee->employee_id }}
                                </p>
                                <p class="text-muted mb-1">
                                    <i class="fas fa-building me-2"></i>{{ $contract->department->name ?? 'No Department' }} - {{ $contract->position->title ?? 'No Position' }}
                                </p>
                                <a href="{{ route('hr.employees.show', $contract->employee) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye me-1"></i>
                                    View Employee Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Compensation & Benefits -->
            @if($contract->base_salary || $contract->bonus_amount || $contract->allowance_amount)
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-money-bill-wave me-2"></i>
                            Compensation & Benefits
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 text-center mb-3">
                                <div class="border-end">
                                    <h4 class="text-success">{{ $contract->salary_currency ?? 'SAR' }} {{ number_format($contract->base_salary ?? 0, 2) }}</h4>
                                    <small class="text-muted">Base Salary ({{ ucfirst($contract->salary_frequency ?? 'monthly') }})</small>
                                </div>
                            </div>
                            <div class="col-md-4 text-center mb-3">
                                <div class="border-end">
                                    <h4 class="text-info">{{ $contract->salary_currency ?? 'SAR' }} {{ number_format($contract->bonus_amount ?? 0, 2) }}</h4>
                                    <small class="text-muted">Bonus</small>
                                </div>
                            </div>
                            <div class="col-md-4 text-center mb-3">
                                <h4 class="text-primary">{{ $contract->salary_currency ?? 'SAR' }} {{ number_format($contract->total_compensation ?? 0, 2) }}</h4>
                                <small class="text-muted">Total Compensation</small>
                            </div>
                        </div>
                        
                        @if($contract->health_insurance || $contract->dental_insurance || $contract->vision_insurance || $contract->life_insurance || $contract->retirement_plan || $contract->paid_time_off)
                            <hr>
                            <h6 class="mb-3">Benefits Included:</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    @if($contract->health_insurance)
                                        <i class="fas fa-check-circle text-success me-2"></i>Health Insurance<br>
                                    @endif
                                    @if($contract->dental_insurance)
                                        <i class="fas fa-check-circle text-success me-2"></i>Dental Insurance<br>
                                    @endif
                                    @if($contract->vision_insurance)
                                        <i class="fas fa-check-circle text-success me-2"></i>Vision Insurance<br>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    @if($contract->life_insurance)
                                        <i class="fas fa-check-circle text-success me-2"></i>Life Insurance<br>
                                    @endif
                                    @if($contract->retirement_plan)
                                        <i class="fas fa-check-circle text-success me-2"></i>Retirement Plan<br>
                                    @endif
                                    @if($contract->paid_time_off)
                                        <i class="fas fa-check-circle text-success me-2"></i>Paid Time Off ({{ $contract->pto_days_per_year ?? 'N/A' }} days/year)<br>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Work Details -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-briefcase me-2"></i>
                        Work Details
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Working Hours:</strong> {{ $contract->working_hours_per_week ?? 40 }} hours/week</p>
                            <p><strong>Work Location:</strong> {{ $contract->work_location_display }}</p>
                            <p><strong>Notice Period:</strong> {{ $contract->notice_period_days ?? 'N/A' }} days</p>
                        </div>
                        <div class="col-md-6">
                            @if($contract->probation_end_date)
                                <p><strong>Probation End:</strong> {{ $contract->probation_end_date->format('M d, Y') }}</p>
                            @endif
                            @if($contract->work_schedule)
                                <p><strong>Work Schedule:</strong><br>{{ $contract->work_schedule }}</p>
                            @endif
                        </div>
                    </div>
                    
                    @if($contract->job_responsibilities)
                        <hr>
                        <h6>Job Responsibilities:</h6>
                        <p>{{ $contract->job_responsibilities }}</p>
                    @endif
                    
                    @if($contract->performance_expectations)
                        <hr>
                        <h6>Performance Expectations:</h6>
                        <p>{{ $contract->performance_expectations }}</p>
                    @endif
                </div>
            </div>

            <!-- Legal Terms -->
            @if($contract->confidentiality_terms || $contract->non_compete_terms || $contract->intellectual_property_terms)
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-gavel me-2"></i>
                            Legal Terms & Conditions
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($contract->confidentiality_terms)
                            <h6>Confidentiality Terms:</h6>
                            <p class="mb-3">{{ $contract->confidentiality_terms }}</p>
                        @endif
                        
                        @if($contract->non_compete_terms)
                            <h6>Non-Compete Terms:</h6>
                            <p class="mb-3">{{ $contract->non_compete_terms }}</p>
                        @endif
                        
                        @if($contract->intellectual_property_terms)
                            <h6>Intellectual Property Terms:</h6>
                            <p class="mb-3">{{ $contract->intellectual_property_terms }}</p>
                        @endif
                        
                        @if($contract->governing_law || $contract->jurisdiction)
                            <div class="row">
                                @if($contract->governing_law)
                                    <div class="col-md-6">
                                        <p><strong>Governing Law:</strong> {{ $contract->governing_law }}</p>
                                    </div>
                                @endif
                                @if($contract->jurisdiction)
                                    <div class="col-md-6">
                                        <p><strong>Jurisdiction:</strong> {{ $contract->jurisdiction }}</p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Change History -->
            @if($contract->change_history && count($contract->change_history) > 0)
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-history me-2"></i>
                            Change History
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            @foreach($contract->change_history as $change)
                                <div class="timeline-item">
                                    <div class="timeline-marker bg-primary"></div>
                                    <div class="timeline-content">
                                        <h6 class="mb-1">{{ ucfirst(str_replace('_', ' ', $change['action'])) }}</h6>
                                        <p class="text-muted mb-1">{{ $change['description'] }}</p>
                                        <small class="text-muted">
                                            {{ \Carbon\Carbon::parse($change['timestamp'])->format('M d, Y H:i') }}
                                        </small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Contract Summary -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-chart-pie me-2"></i>
                        Contract Summary
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted">Created</small>
                        <p class="mb-0"><strong>{{ $contract->created_at->format('M d, Y') }}</strong></p>
                        @if($contract->creator)
                            <small class="text-muted">by {{ $contract->creator->name }}</small>
                        @endif
                    </div>
                    
                    @if($contract->approved_at)
                        <div class="mb-3">
                            <small class="text-muted">Approved</small>
                            <p class="mb-0"><strong>{{ $contract->approved_at->format('M d, Y') }}</strong></p>
                            @if($contract->approver)
                                <small class="text-muted">by {{ $contract->approver->name }}</small>
                            @endif
                        </div>
                    @endif
                    
                    @if($contract->end_date)
                        <div class="mb-3">
                            <small class="text-muted">Time Remaining</small>
                            <p class="mb-0">
                                <strong class="{{ $contract->is_expiring_soon ? 'text-danger' : 'text-success' }}">
                                    {{ $contract->days_until_expiry > 0 ? $contract->days_until_expiry . ' days' : 'Expired' }}
                                </strong>
                            </p>
                        </div>
                    @endif
                    
                    @if($contract->requires_review && $contract->next_review_date)
                        <div class="alert alert-info mb-0">
                            <small><i class="fas fa-calendar-check me-2"></i>Next Review:</small>
                            <p class="mb-0"><strong>{{ $contract->next_review_date->format('M d, Y') }}</strong></p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Quick Actions -->
            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="card-title mb-0">
                            <i class="fas fa-bolt me-2"></i>
                            Quick Actions
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            @if($contract->status === 'draft')
                                <button class="btn btn-success" onclick="approveContract()">
                                    <i class="fas fa-check me-2"></i>
                                    Approve Contract
                                </button>
                                <a href="{{ route('hr.contracts.edit', $contract) }}" class="btn btn-warning">
                                    <i class="fas fa-edit me-2"></i>
                                    Edit Contract
                                </a>
                            @endif
                            
                            @if($contract->canBeRenewed())
                                <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#renewContractModal">
                                    <i class="fas fa-redo me-2"></i>
                                    Renew Contract
                                </button>
                            @endif
                            
                            @if($contract->canBeTerminated())
                                <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#terminateContractModal">
                                    <i class="fas fa-times-circle me-2"></i>
                                    Terminate Contract
                                </button>
                            @endif
                            
                            @if($contract->contract_file_path)
                                <a href="{{ route('hr.contracts.download', $contract) }}" class="btn btn-outline-primary">
                                    <i class="fas fa-download me-2"></i>
                                    Download PDF
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <!-- Internal Notes (HR Team Only) -->
            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team' && $contract->internal_notes)
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h6 class="card-title mb-0">
                            <i class="fas fa-sticky-note me-2"></i>
                            Internal Notes
                        </h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0">{{ $contract->internal_notes }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Approve Contract Modal -->
<div class="modal fade" id="approveContractModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Approve Contract</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('hr.contracts.approve', $contract) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="approval_notes" class="form-label">Approval Notes</label>
                        <textarea class="form-control" id="approval_notes" name="approval_notes" rows="3" 
                                  placeholder="Add any notes about this approval..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-2"></i>
                        Approve Contract
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Renew Contract Modal -->
<div class="modal fade" id="renewContractModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Renew Contract</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('hr.contracts.renew', $contract) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="renewal_term_months" class="form-label">Renewal Term (Months) *</label>
                        <input type="number" class="form-control" id="renewal_term_months" name="renewal_term_months" 
                               min="1" value="{{ $contract->renewal_term_months ?? 12 }}" required>
                    </div>
                    <div class="mb-3">
                        <label for="renewal_notes" class="form-label">Renewal Notes</label>
                        <textarea class="form-control" id="renewal_notes" name="renewal_notes" rows="3" 
                                  placeholder="Add any notes about this renewal..."></textarea>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        This will create a new contract starting from {{ $contract->end_date ? $contract->end_date->format('M d, Y') : 'the end date' }}.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info">
                        <i class="fas fa-redo me-2"></i>
                        Renew Contract
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Terminate Contract Modal -->
<div class="modal fade" id="terminateContractModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Terminate Contract</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('hr.contracts.terminate', $contract) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Warning:</strong> This action will terminate the contract and cannot be undone.
                    </div>
                    
                    <div class="mb-3">
                        <label for="termination_type" class="form-label">Termination Type *</label>
                        <select class="form-control" id="termination_type" name="termination_type" required>
                            <option value="">Select type</option>
                            <option value="voluntary">Voluntary (Employee Resigned)</option>
                            <option value="involuntary">Involuntary (Company Terminated)</option>
                            <option value="mutual">Mutual Agreement</option>
                            <option value="expiration">Natural Expiration</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="termination_reason" class="form-label">Termination Reason *</label>
                        <textarea class="form-control" id="termination_reason" name="termination_reason" rows="3" 
                                  required placeholder="Please provide the reason for termination..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="termination_notes" class="form-label">Additional Notes</label>
                        <textarea class="form-control" id="termination_notes" name="termination_notes" rows="2" 
                                  placeholder="Any additional notes..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="severance_pay" class="form-label">Severance Pay</label>
                        <div class="input-group">
                            <span class="input-group-text">{{ $contract->salary_currency ?? 'SAR' }}</span>
                            <input type="number" class="form-control" id="severance_pay" name="severance_pay" 
                                   step="0.01" min="0" placeholder="0.00">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times-circle me-2"></i>
                        Terminate Contract
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function approveContract() {
    Swal.fire({
        title: 'Approve Contract?',
        text: 'This will activate the contract and make it official.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, approve it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            $('#approveContractModal').modal('show');
        }
    });
}
</script>
@endpush

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    padding-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -30px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid #007bff;
}

.timeline-item:before {
    content: '';
    position: absolute;
    left: -24px;
    top: 12px;
    height: 100%;
    width: 2px;
    background: #dee2e6;
}

.timeline-item:last-child:before {
    display: none;
}

.border-end {
    border-right: 1px solid #dee2e6 !important;
}

@media (max-width: 768px) {
    .border-end {
        border-right: none !important;
        border-bottom: 1px solid #dee2e6;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
    }
}
</style>
