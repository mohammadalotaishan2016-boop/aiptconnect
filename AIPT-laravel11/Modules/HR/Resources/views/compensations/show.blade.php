@extends("hr::layouts.app")

@section('title', 'Compensation Details')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-money-bill-wave me-2"></i>
                        Compensation Details
                    </h1>
                    <p class="text-muted mb-0">View compensation record details</p>
                </div>
                <div>
                    <a href="{{ route('hr.compensations.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to List
                    </a>
                    <a href="{{ route('hr.compensations.edit', $compensation->id) }}" class="btn btn-primary">
                        <i class="fas fa-edit me-2"></i>Edit
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Compensation Details -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Compensation Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Employee:</label>
                                <div class="d-flex align-items-center">
                                    @if($compensation->employee && $compensation->employee->image)
                                        <img src="{{ asset('storage/' . $compensation->employee->image) }}" 
                                             alt="{{ $compensation->employee->first_name }}" 
                                             class="rounded-circle me-2" width="40" height="40">
                                    @else
                                        <div class="bg-primary rounded-circle me-2 d-flex align-items-center justify-content-center" 
                                             style="width: 40px; height: 40px;">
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
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Compensation Type:</label>
                                <div>
                                    <span class="badge bg-info fs-6">
                                        {{ ucfirst(str_replace('_', ' ', $compensation->compensation_type)) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Amount:</label>
                                <div class="h4 text-primary">
                                    {{ $compensation->currency }} {{ number_format($compensation->amount, 2) }}
                                </div>
                                @if($compensation->frequency !== 'one_time')
                                    <small class="text-muted">{{ ucfirst($compensation->frequency) }}</small>
                                @endif
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Status:</label>
                                <div>
                                    @switch($compensation->status)
                                        @case('pending')
                                            <span class="badge bg-warning fs-6">Pending</span>
                                            @break
                                        @case('approved')
                                            <span class="badge bg-success fs-6">Approved</span>
                                            @break
                                        @case('rejected')
                                            <span class="badge bg-danger fs-6">Rejected</span>
                                            @break
                                        @case('implemented')
                                            <span class="badge bg-primary fs-6">Implemented</span>
                                            @break
                                        @default
                                            <span class="badge bg-secondary fs-6">{{ ucfirst($compensation->status) }}</span>
                                    @endswitch
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Effective Date:</label>
                                <div>{{ $compensation->effective_date ? $compensation->effective_date->format('M d, Y') : 'N/A' }}</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">End Date:</label>
                                <div>{{ $compensation->end_date ? $compensation->end_date->format('M d, Y') : 'N/A' }}</div>
                            </div>
                        </div>
                    </div>

                    @if($compensation->reason)
                        <div class="mb-3">
                            <label class="form-label fw-bold">Reason:</label>
                            <div class="p-3 bg-light rounded">{{ $compensation->reason }}</div>
                        </div>
                    @endif

                    @if($compensation->justification)
                        <div class="mb-3">
                            <label class="form-label fw-bold">Justification:</label>
                            <div class="p-3 bg-light rounded">{{ $compensation->justification }}</div>
                        </div>
                    @endif

                    @if($compensation->notes)
                        <div class="mb-3">
                            <label class="form-label fw-bold">Notes:</label>
                            <div class="p-3 bg-light rounded">{{ $compensation->notes }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Approval Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-check-circle me-2"></i>
                        Approval Information
                    </h6>
                </div>
                <div class="card-body">
                    @if($compensation->approvedBy)
                        <div class="mb-3">
                            <label class="form-label fw-bold">Approved By:</label>
                            <div>{{ $compensation->approvedBy->first_name }} {{ $compensation->approvedBy->last_name }}</div>
                        </div>
                        
                        @if($compensation->approval_date)
                            <div class="mb-3">
                                <label class="form-label fw-bold">Approval Date:</label>
                                <div>{{ $compensation->approval_date->format('M d, Y H:i') }}</div>
                            </div>
                        @endif
                    @else
                        <div class="text-muted">Not approved yet</div>
                    @endif
                </div>
            </div>

            <!-- Additional Information -->
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info me-2"></i>
                        Additional Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Created:</label>
                        <div>{{ $compensation->created_at->format('M d, Y H:i') }}</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Last Updated:</label>
                        <div>{{ $compensation->updated_at->format('M d, Y H:i') }}</div>
                    </div>

                    @if($compensation->taxable)
                        <div class="mb-3">
                            <span class="badge bg-warning">Taxable</span>
                        </div>
                    @endif

                    @if($compensation->benefits_impact)
                        <div class="mb-3">
                            <label class="form-label fw-bold">Benefits Impact:</label>
                            <div class="small">{{ $compensation->benefits_impact }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
