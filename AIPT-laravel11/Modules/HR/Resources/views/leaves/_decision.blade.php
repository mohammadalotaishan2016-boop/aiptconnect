{{-- Approve / reject modals for leave requests. Buttons call approveLeave(id) / rejectLeave(id). --}}
<div class="modal fade" id="approveLeaveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Approve Leave Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="approveLeaveId">
                <label for="approval_notes" class="form-label">Approval Notes (Optional)</label>
                <textarea class="form-control" id="approval_notes" rows="3"></textarea>
                <div class="alert alert-danger mt-3 mb-0 d-none" id="approveLeaveError"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="approveLeaveSubmit" onclick="submitLeaveDecision('approve')">Approve Leave</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="rejectLeaveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reject Leave Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="rejectLeaveId">
                <label for="rejection_reason" class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                <textarea class="form-control" id="rejection_reason" rows="3" required></textarea>
                <div class="alert alert-danger mt-3 mb-0 d-none" id="rejectLeaveError"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="rejectLeaveSubmit" onclick="submitLeaveDecision('reject')">Reject Leave</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function approveLeave(leaveId) {
    document.getElementById('approveLeaveId').value = leaveId;
    document.getElementById('approveLeaveError').classList.add('d-none');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('approveLeaveModal')).show();
}

function rejectLeave(leaveId) {
    document.getElementById('rejectLeaveId').value = leaveId;
    document.getElementById('rejectLeaveError').classList.add('d-none');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('rejectLeaveModal')).show();
}

function submitLeaveDecision(action) {
    const prefix = action === 'approve' ? 'approveLeave' : 'rejectLeave';
    const errorBox = document.getElementById(prefix + 'Error');
    const button = document.getElementById(prefix + 'Submit');
    const leaveId = document.getElementById(prefix + 'Id').value;
    const body = action === 'approve'
        ? { approval_notes: document.getElementById('approval_notes').value }
        : { rejection_reason: document.getElementById('rejection_reason').value };

    if (action === 'reject' && !body.rejection_reason.trim()) {
        errorBox.textContent = 'Please provide a rejection reason.';
        errorBox.classList.remove('d-none');
        return;
    }

    button.disabled = true;
    fetch(`{{ url('hr/leaves') }}/${leaveId}/${action}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        },
        body: JSON.stringify(body),
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
                return;
            }
            const details = data.errors ? ' ' + Object.values(data.errors).flat().join(' ') : '';
            errorBox.textContent = (data.message || 'The request could not be processed.') + details;
            errorBox.classList.remove('d-none');
            button.disabled = false;
        })
        .catch(() => {
            errorBox.textContent = 'An error occurred. Please reload the page and try again.';
            errorBox.classList.remove('d-none');
            button.disabled = false;
        });
}
</script>
@endpush
