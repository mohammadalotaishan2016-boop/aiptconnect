@extends('accounting::layouts.app')

@section('title', 'Approval Queue')

@section('header-buttons')
    <a href="{{ route('accounting.manager.dashboard') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
    </a>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body text-center">
                    <i class="fas fa-clock fa-2x mb-2"></i>
                    <h4>{{ collect($pendingApprovals)->where('status', 'pending')->count() }}</h4>
                    <p class="mb-0">Pending Approvals</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <i class="fas fa-file-invoice fa-2x mb-2"></i>
                    <h4>{{ collect($pendingApprovals)->where('type', 'invoice')->count() }}</h4>
                    <p class="mb-0">Invoice Approvals</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <i class="fas fa-money-bill-wave fa-2x mb-2"></i>
                    <h4>{{ collect($pendingApprovals)->where('type', 'payment')->count() }}</h4>
                    <p class="mb-0">Payment Approvals</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <i class="fas fa-file-alt fa-2x mb-2"></i>
                    <h4>{{ collect($pendingApprovals)->where('type', 'statement')->count() }}</h4>
                    <p class="mb-0">Statement Approvals</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Approval Queue -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-tasks me-2"></i>Approval Queue
                </h5>
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="filterByType('all')">
                        All
                    </button>
                    <button type="button" class="btn btn-outline-info btn-sm" onclick="filterByType('invoice')">
                        Invoices
                    </button>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="filterByType('payment')">
                        Payments
                    </button>
                    <button type="button" class="btn btn-outline-warning btn-sm" onclick="filterByType('statement')">
                        Statements
                    </button>
                </div>
            </div>
        </div>
        <div class="card-body">
            @if(count($pendingApprovals) > 0)
                <div class="table-responsive">
                    <table class="table table-hover" id="approvalTable">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Reference</th>
                                <th>Employee</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pendingApprovals as $approval)
                                <tr class="approval-row" data-type="{{ $approval->type }}">
                                    <td>
                                        <span class="badge bg-{{ $approval->type === 'invoice' ? 'info' : ($approval->type === 'payment' ? 'success' : 'warning') }}">
                                            {{ ucfirst($approval->type) }}
                                        </span>
                                    </td>
                                    <td>
                                        <strong>{{ $approval->reference }}</strong>
                                        <br>
                                        <small class="text-muted">{{ $approval->description }}</small>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm me-2">
                                                @if($approval->employee->avatar)
                                                    <img src="{{ asset($approval->employee->avatar) }}" class="rounded-circle" width="30" height="30">
                                                @else
                                                    <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                                        <i class="fas fa-user text-white"></i>
                                                    </div>
                                                @endif
                                            </div>
                                            <div>
                                                <h6 class="mb-0">{{ $approval->employee->name }}</h6>
                                                <small class="text-muted">{{ $approval->employee->position }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-bold">
                                            {{ number_format($approval->amount, 2) }} {{ $approval->currency }}
                                        </span>
                                    </td>
                                    <td>
                                        <small>{{ $approval->created_at->format('M d, Y H:i') }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning">Pending Approval</span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-success" 
                                                    onclick="approveTransaction('{{ $approval->id }}', '{{ $approval->type }}')"
                                                    title="Approve">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    onclick="rejectTransaction('{{ $approval->id }}', '{{ $approval->type }}')"
                                                    title="Reject">
                                                <i class="fas fa-times"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-info" 
                                                    onclick="viewDetails('{{ $approval->id }}', '{{ $approval->type }}')"
                                                    title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <h5 class="text-success">No Pending Approvals</h5>
                    <p class="text-muted">All transactions have been processed!</p>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Approval Modal -->
<div class="modal fade" id="approvalModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="approvalModalTitle">Approve Transaction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="approvalForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="approval_notes" class="form-label">Approval Notes (Optional)</label>
                        <textarea class="form-control" id="approval_notes" name="approval_notes" rows="3" 
                                  placeholder="Add any notes about this approval..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve Transaction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Rejection Modal -->
<div class="modal fade" id="rejectionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reject Transaction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="rejectionForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="rejection_reason" class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" 
                                  placeholder="Please provide a reason for rejection..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Transaction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function filterByType(type) {
    const rows = document.querySelectorAll('.approval-row');
    
    rows.forEach(row => {
        if (type === 'all' || row.dataset.type === type) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function approveTransaction(id, type) {
    const modal = new bootstrap.Modal(document.getElementById('approvalModal'));
    const form = document.getElementById('approvalForm');
    const title = document.getElementById('approvalModalTitle');
    
    title.textContent = `Approve ${type.charAt(0).toUpperCase() + type.slice(1)}`;
    form.action = `{{ route('accounting.manager.approve-transaction') }}`;
    
    // Add hidden fields
    form.innerHTML = `
        @csrf
        <input type="hidden" name="transaction_id" value="${id}">
        <input type="hidden" name="transaction_type" value="${type}">
        <div class="modal-body">
            <div class="mb-3">
                <label for="approval_notes" class="form-label">Approval Notes (Optional)</label>
                <textarea class="form-control" id="approval_notes" name="approval_notes" rows="3" 
                          placeholder="Add any notes about this approval..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success">Approve Transaction</button>
        </div>
    `;
    
    modal.show();
}

function rejectTransaction(id, type) {
    const modal = new bootstrap.Modal(document.getElementById('rejectionModal'));
    const form = document.getElementById('rejectionForm');
    
    form.action = `{{ route('accounting.manager.approve-transaction') }}`;
    
    // Add hidden fields
    form.innerHTML = `
        @csrf
        <input type="hidden" name="transaction_id" value="${id}">
        <input type="hidden" name="transaction_type" value="${type}">
        <input type="hidden" name="action" value="reject">
        <div class="modal-body">
            <div class="mb-3">
                <label for="rejection_reason" class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" 
                          placeholder="Please provide a reason for rejection..." required></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger">Reject Transaction</button>
        </div>
    `;
    
    modal.show();
}

function viewDetails(id, type) {
    // This would open a modal or redirect to view transaction details
    alert(`View details for ${type} with ID: ${id}`);
}
</script>
@endsection 