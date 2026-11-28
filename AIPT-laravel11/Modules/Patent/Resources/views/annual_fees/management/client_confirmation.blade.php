@extends('patent::layouts.master')

@section('title', __('Client Confirmation Workflow'))

@push('styles')
<style>
    :root {
        --af-primary: #1e3a5f;
        --af-secondary: #2563eb;
        --af-success: #059669;
        --af-warning: #d97706;
        --af-danger: #dc2626;
        --af-info: #0891b2;
    }

    .af-confirmation-page {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 50%, #fef3c7 100%);
        min-height: 100vh;
        padding: 1.5rem;
    }

    .af-conf-header {
        background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%);
        border-radius: 20px;
        padding: 2rem;
        color: white;
        margin-bottom: 2rem;
        box-shadow: 0 10px 40px rgba(217, 119, 6, 0.3);
    }

    .af-conf-header h1 {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .af-workflow-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .af-workflow-stat {
        background: white;
        border-radius: 16px;
        padding: 1.5rem;
        text-align: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        border-bottom: 4px solid #e2e8f0;
        transition: all 0.3s ease;
    }

    .af-workflow-stat:hover {
        transform: translateY(-3px);
    }

    .af-workflow-stat.pending { border-bottom-color: var(--af-warning); }
    .af-workflow-stat.sent { border-bottom-color: var(--af-secondary); }
    .af-workflow-stat.confirmed { border-bottom-color: var(--af-success); }
    .af-workflow-stat.declined { border-bottom-color: var(--af-danger); }

    .af-workflow-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        font-size: 1.25rem;
    }

    .af-workflow-stat.pending .af-workflow-icon { background: rgba(217, 119, 6, 0.1); color: var(--af-warning); }
    .af-workflow-stat.sent .af-workflow-icon { background: rgba(37, 99, 235, 0.1); color: var(--af-secondary); }
    .af-workflow-stat.confirmed .af-workflow-icon { background: rgba(5, 150, 105, 0.1); color: var(--af-success); }
    .af-workflow-stat.declined .af-workflow-icon { background: rgba(220, 38, 38, 0.1); color: var(--af-danger); }

    .af-workflow-value {
        font-size: 2rem;
        font-weight: 700;
        color: var(--af-dark);
    }

    .af-workflow-label {
        font-size: 0.85rem;
        color: #64748b;
        margin-top: 0.25rem;
    }

    .af-section-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }

    .af-section-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .af-section-header.pending { background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); }
    .af-section-header.sent { background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); }
    .af-section-header.confirmed { background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); }
    .af-section-header.declined { background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); }

    .af-section-title {
        font-weight: 700;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .af-section-header.pending .af-section-title { color: #92400e; }
    .af-section-header.sent .af-section-title { color: #1e40af; }
    .af-section-header.confirmed .af-section-title { color: #065f46; }
    .af-section-header.declined .af-section-title { color: #991b1b; }

    .af-deadline-list {
        max-height: 400px;
        overflow-y: auto;
    }

    .af-deadline-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s ease;
    }

    .af-deadline-item:hover {
        background: #f8fafc;
    }

    .af-deadline-item:last-child {
        border-bottom: none;
    }

    .af-deadline-checkbox {
        flex-shrink: 0;
    }

    .af-deadline-info {
        flex-grow: 1;
        min-width: 0;
    }

    .af-deadline-ref {
        font-weight: 600;
        color: var(--af-primary);
        font-size: 0.95rem;
    }

    .af-deadline-details {
        font-size: 0.8rem;
        color: #64748b;
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        margin-top: 0.25rem;
    }

    .af-deadline-client {
        font-size: 0.85rem;
        color: #374151;
        margin-top: 0.25rem;
    }

    .af-deadline-amount {
        font-weight: 700;
        font-size: 1rem;
        color: var(--af-dark);
        flex-shrink: 0;
    }

    .af-deadline-due {
        font-size: 0.75rem;
        margin-top: 0.25rem;
    }

    .af-deadline-due.overdue { color: var(--af-danger); }
    .af-deadline-due.urgent { color: var(--af-warning); }
    .af-deadline-due.normal { color: var(--af-success); }

    .af-deadline-actions {
        display: flex;
        gap: 0.5rem;
        flex-shrink: 0;
    }

    .af-action-btn {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        font-size: 0.9rem;
    }

    .af-action-btn.send { background: rgba(37, 99, 235, 0.1); color: var(--af-secondary); }
    .af-action-btn.confirm { background: rgba(5, 150, 105, 0.1); color: var(--af-success); }
    .af-action-btn.decline { background: rgba(220, 38, 38, 0.1); color: var(--af-danger); }
    .af-action-btn.view { background: rgba(100, 116, 139, 0.1); color: #64748b; }
    .af-action-btn.resend { background: rgba(217, 119, 6, 0.1); color: var(--af-warning); }

    .af-action-btn:hover {
        transform: scale(1.1);
    }

    .af-bulk-actions {
        background: white;
        border-radius: 16px;
        padding: 1rem 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        display: flex;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .af-bulk-actions .btn {
        border-radius: 10px;
        font-weight: 600;
    }

    .af-empty-state {
        text-align: center;
        padding: 3rem 1.5rem;
        color: #64748b;
    }

    .af-empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .af-timeline-mini {
        display: flex;
        gap: 0.25rem;
        margin-top: 0.5rem;
    }

    .af-timeline-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #e2e8f0;
    }

    .af-timeline-dot.active { background: var(--af-success); }
    .af-timeline-dot.current { background: var(--af-warning); animation: pulse 1.5s infinite; }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.3); }
    }

    .af-filter-row {
        background: white;
        border-radius: 16px;
        padding: 1rem 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }

    .af-filter-row .form-control,
    .af-filter-row .form-select {
        border-radius: 10px;
        border: 2px solid #e2e8f0;
    }
</style>
@endpush

@section('content')
<div class="af-confirmation-page">
    <!-- Header -->
    <div class="af-conf-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1><i class="fas fa-user-check me-2"></i>{{ __('Client Confirmation Workflow') }}</h1>
                <p class="mb-0 opacity-85">{{ __('Manage client confirmations for annual fee payments') }}</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="{{ route('patent.annual-fees-management.dashboard') }}" class="btn btn-light">
                    <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Dashboard') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Workflow Statistics -->
    <div class="af-workflow-stats">
        <div class="af-workflow-stat pending">
            <div class="af-workflow-icon">
                <i class="fas fa-hourglass-start"></i>
            </div>
            <div class="af-workflow-value">{{ $stats['pending_confirmation'] ?? 0 }}</div>
            <div class="af-workflow-label">{{ __('Pending to Send') }}</div>
        </div>
        <div class="af-workflow-stat sent">
            <div class="af-workflow-icon">
                <i class="fas fa-paper-plane"></i>
            </div>
            <div class="af-workflow-value">{{ $stats['awaiting_response'] ?? 0 }}</div>
            <div class="af-workflow-label">{{ __('Awaiting Response') }}</div>
        </div>
        <div class="af-workflow-stat confirmed">
            <div class="af-workflow-icon">
                <i class="fas fa-check-double"></i>
            </div>
            <div class="af-workflow-value">{{ $stats['confirmed_by_client'] ?? 0 }}</div>
            <div class="af-workflow-label">{{ __('Confirmed') }}</div>
        </div>
        <div class="af-workflow-stat declined">
            <div class="af-workflow-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="af-workflow-value">{{ $stats['declined_by_client'] ?? 0 }}</div>
            <div class="af-workflow-label">{{ __('Declined') }}</div>
        </div>
    </div>

    <!-- Bulk Actions -->
    <div class="af-bulk-actions">
        <span class="text-muted small"><i class="fas fa-check-square me-1"></i><span id="selectedCount">0</span> selected</span>
        <button type="button" class="btn btn-primary btn-sm" onclick="bulkSendConfirmations()" disabled id="bulkSendBtn">
            <i class="fas fa-paper-plane me-1"></i> {{ __('Send Confirmations') }}
        </button>
        <button type="button" class="btn btn-success btn-sm" onclick="bulkMarkConfirmed()" disabled id="bulkConfirmBtn">
            <i class="fas fa-check me-1"></i> {{ __('Mark as Confirmed') }}
        </button>
        <div class="ms-auto">
            <form method="GET" action="{{ route('patent.annual-fees-management.client-confirmation') }}" class="d-flex gap-2">
                <select name="country_id" class="form-select form-select-sm" style="width: 150px;">
                    <option value="">{{ __('All Countries') }}</option>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}" {{ ($filters['country_id'] ?? '') == $country->id ? 'selected' : '' }}>{{ $country->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-filter"></i>
                </button>
            </form>
        </div>
    </div>

    <div class="row">
        <!-- Pending to Send -->
        <div class="col-lg-6">
            <div class="af-section-card">
                <div class="af-section-header pending">
                    <div class="af-section-title">
                        <i class="fas fa-hourglass-start"></i> {{ __('Pending to Send') }}
                    </div>
                    <span class="badge bg-warning text-dark">{{ $pendingConfirmation->total() }}</span>
                </div>
                <div class="af-deadline-list">
                    @forelse($pendingConfirmation as $deadline)
                    @php
                        $daysUntil = (int) \Carbon\Carbon::parse($deadline->due_date)->diffInDays(\Carbon\Carbon::today(), false) * -1;
                        $dueClass = $daysUntil < 0 ? 'overdue' : ($daysUntil <= 30 ? 'urgent' : 'normal');
                    @endphp
                    <div class="af-deadline-item">
                        <input type="checkbox" class="form-check-input af-deadline-checkbox pending-checkbox" value="{{ $deadline->id }}">
                        <div class="af-deadline-info">
                            <div class="af-deadline-ref">{{ $deadline->aipt_ref }}</div>
                            <div class="af-deadline-details">
                                <span><i class="fas fa-globe me-1"></i>{{ $deadline->country_name }}</span>
                                <span><i class="fas fa-calendar me-1"></i>Year {{ $deadline->fee_year }}</span>
                            </div>
                            @if($deadline->client_names)
                            <div class="af-deadline-client">
                                <i class="fas fa-user me-1"></i>{{ Str::limit($deadline->client_names, 40) }}
                            </div>
                            @endif
                        </div>
                        <div class="text-end">
                            <div class="af-deadline-amount">${{ number_format($deadline->total_amount_due ?? 0, 0) }}</div>
                            <div class="af-deadline-due {{ $dueClass }}">
                                Due: {{ \Carbon\Carbon::parse($deadline->due_date)->format('M d') }}
                            </div>
                        </div>
                        <div class="af-deadline-actions">
                            <button type="button" class="af-action-btn send" title="{{ __('Send Confirmation') }}" onclick="sendConfirmation({{ $deadline->id }})">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                            <a href="{{ route('patent.annual-fees-management.show', $deadline->id) }}" class="af-action-btn view" title="{{ __('View Details') }}">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </div>
                    @empty
                    <div class="af-empty-state">
                        <i class="fas fa-check-circle text-success"></i>
                        <p>All confirmations have been sent!</p>
                    </div>
                    @endforelse
                </div>
                @if($pendingConfirmation->hasPages())
                <div class="p-3 border-top">
                    {{ $pendingConfirmation->appends(['tab' => 'pending'])->links() }}
                </div>
                @endif
            </div>
        </div>

        <!-- Awaiting Response -->
        <div class="col-lg-6">
            <div class="af-section-card">
                <div class="af-section-header sent">
                    <div class="af-section-title">
                        <i class="fas fa-paper-plane"></i> {{ __('Awaiting Response') }}
                    </div>
                    <span class="badge bg-primary">{{ $awaitingResponse->total() }}</span>
                </div>
                <div class="af-deadline-list">
                    @forelse($awaitingResponse as $deadline)
                    @php
                        $sentDays = $deadline->client_confirmation_sent_at 
                            ? (int) \Carbon\Carbon::parse($deadline->client_confirmation_sent_at)->diffInDays(\Carbon\Carbon::today(), true)
                            : 0;
                    @endphp
                    <div class="af-deadline-item">
                        <input type="checkbox" class="form-check-input af-deadline-checkbox awaiting-checkbox" value="{{ $deadline->id }}">
                        <div class="af-deadline-info">
                            <div class="af-deadline-ref">{{ $deadline->aipt_ref }}</div>
                            <div class="af-deadline-details">
                                <span><i class="fas fa-globe me-1"></i>{{ $deadline->country_name }}</span>
                                <span><i class="fas fa-calendar me-1"></i>Year {{ $deadline->fee_year }}</span>
                            </div>
                            <div class="af-timeline-mini">
                                <div class="af-timeline-dot active" title="{{ __('Created') }}"></div>
                                <div class="af-timeline-dot active" title="{{ __('Sent') }}"></div>
                                <div class="af-timeline-dot current" title="{{ __('Awaiting') }}"></div>
                                <div class="af-timeline-dot" title="{{ __('Confirmed') }}"></div>
                            </div>
                            <div class="small text-muted mt-1">
                                Sent {{ $sentDays }} day{{ $sentDays != 1 ? 's' : '' }} ago
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="af-deadline-amount">${{ number_format($deadline->total_amount_due ?? 0, 0) }}</div>
                            <div class="af-deadline-due {{ $sentDays > 7 ? 'urgent' : '' }}">
                                @if($sentDays > 7)
                                    <i class="fas fa-exclamation-triangle me-1"></i>Follow up needed
                                @else
                                    Waiting...
                                @endif
                            </div>
                        </div>
                        <div class="af-deadline-actions">
                            <button type="button" class="af-action-btn confirm" title="{{ __('Mark Confirmed') }}" onclick="processConfirmation({{ $deadline->id }}, 'confirmed')">
                                <i class="fas fa-check"></i>
                            </button>
                            <button type="button" class="af-action-btn decline" title="{{ __('Mark Declined') }}" onclick="processConfirmation({{ $deadline->id }}, 'declined')">
                                <i class="fas fa-times"></i>
                            </button>
                            <button type="button" class="af-action-btn resend" title="{{ __('Resend') }}" onclick="sendConfirmation({{ $deadline->id }})">
                                <i class="fas fa-redo"></i>
                            </button>
                        </div>
                    </div>
                    @empty
                    <div class="af-empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>{{ __('No pending responses') }}</p>
                    </div>
                    @endforelse
                </div>
                @if($awaitingResponse->hasPages())
                <div class="p-3 border-top">
                    {{ $awaitingResponse->appends(['tab' => 'awaiting'])->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Confirmed -->
        <div class="col-lg-6">
            <div class="af-section-card">
                <div class="af-section-header confirmed">
                    <div class="af-section-title">
                        <i class="fas fa-check-double"></i> {{ __('Confirmed by Client') }}
                    </div>
                    <span class="badge bg-success">{{ $confirmed->total() }}</span>
                </div>
                <div class="af-deadline-list">
                    @forelse($confirmed as $deadline)
                    <div class="af-deadline-item">
                        <div class="text-success me-2">
                            <i class="fas fa-check-circle fa-lg"></i>
                        </div>
                        <div class="af-deadline-info">
                            <div class="af-deadline-ref">{{ $deadline->aipt_ref }}</div>
                            <div class="af-deadline-details">
                                <span><i class="fas fa-globe me-1"></i>{{ $deadline->country_name }}</span>
                                <span><i class="fas fa-calendar me-1"></i>Year {{ $deadline->fee_year }}</span>
                            </div>
                            @if($deadline->client_confirmation_responded_at)
                            <div class="small text-success mt-1">
                                <i class="fas fa-check me-1"></i>Confirmed on {{ \Carbon\Carbon::parse($deadline->client_confirmation_responded_at)->format('M d, Y') }}
                            </div>
                            @endif
                        </div>
                        <div class="text-end">
                            <div class="af-deadline-amount">${{ number_format($deadline->total_amount_due ?? 0, 0) }}</div>
                            <span class="badge bg-{{ $deadline->status == 'paid' ? 'success' : 'warning' }}">
                                {{ ucfirst($deadline->status) }}
                            </span>
                        </div>
                        <div class="af-deadline-actions">
                            <a href="{{ route('patent.annual-fees-management.show', $deadline->id) }}" class="af-action-btn view" title="{{ __('View Details') }}">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </div>
                    @empty
                    <div class="af-empty-state">
                        <i class="fas fa-hourglass-half"></i>
                        <p>{{ __('No confirmed deadlines yet') }}</p>
                    </div>
                    @endforelse
                </div>
                @if($confirmed->hasPages())
                <div class="p-3 border-top">
                    {{ $confirmed->appends(['tab' => 'confirmed'])->links() }}
                </div>
                @endif
            </div>
        </div>

        <!-- Declined -->
        <div class="col-lg-6">
            <div class="af-section-card">
                <div class="af-section-header declined">
                    <div class="af-section-title">
                        <i class="fas fa-times-circle"></i> {{ __('Declined by Client') }}
                    </div>
                    <span class="badge bg-danger">{{ $declined->total() }}</span>
                </div>
                <div class="af-deadline-list">
                    @forelse($declined as $deadline)
                    <div class="af-deadline-item">
                        <div class="text-danger me-2">
                            <i class="fas fa-times-circle fa-lg"></i>
                        </div>
                        <div class="af-deadline-info">
                            <div class="af-deadline-ref">{{ $deadline->aipt_ref }}</div>
                            <div class="af-deadline-details">
                                <span><i class="fas fa-globe me-1"></i>{{ $deadline->country_name }}</span>
                                <span><i class="fas fa-calendar me-1"></i>Year {{ $deadline->fee_year }}</span>
                            </div>
                            @if($deadline->client_decline_reason)
                            <div class="small text-danger mt-1">
                                <i class="fas fa-comment me-1"></i>{{ Str::limit($deadline->client_decline_reason, 60) }}
                            </div>
                            @endif
                        </div>
                        <div class="text-end">
                            <div class="af-deadline-amount">${{ number_format($deadline->total_amount_due ?? 0, 0) }}</div>
                            <div class="small text-muted">
                                {{ $deadline->client_confirmation_responded_at ? \Carbon\Carbon::parse($deadline->client_confirmation_responded_at)->format('M d') : '' }}
                            </div>
                        </div>
                        <div class="af-deadline-actions">
                            <a href="{{ route('patent.annual-fees-management.show', $deadline->id) }}" class="af-action-btn view" title="{{ __('View Details') }}">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </div>
                    @empty
                    <div class="af-empty-state">
                        <i class="fas fa-smile text-success"></i>
                        <p>{{ __('No declined deadlines') }}</p>
                    </div>
                    @endforelse
                </div>
                @if($declined->hasPages())
                <div class="p-3 border-top">
                    {{ $declined->appends(['tab' => 'declined'])->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Track checkbox changes
    $('.af-deadline-checkbox').on('change', updateSelectedCount);
});

function updateSelectedCount() {
    const count = $('.af-deadline-checkbox:checked').length;
    $('#selectedCount').text(count);
    $('#bulkSendBtn').prop('disabled', $('.pending-checkbox:checked').length === 0);
    $('#bulkConfirmBtn').prop('disabled', $('.awaiting-checkbox:checked').length === 0);
}

function sendConfirmation(deadlineId) {
    if (!confirm('Send confirmation request to client?')) return;
    
    $.ajax({
        url: `/patents/annual-fees-management/${deadlineId}/send-confirmation`,
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function(response) {
            showToast(response.success ? 'success' : 'error', response.message);
            if (response.success) setTimeout(() => location.reload(), 1000);
        },
        error: function(xhr) {
            showToast('error', xhr.responseJSON?.message || 'Error sending confirmation');
        }
    });
}

function processConfirmation(deadlineId, status) {
    let data = { status: status };

    // Every final answer needs the reference the decision was taken from (shown in the Excel export)
    const reference = (prompt('Reference & Date of confirmation (e.g. client email ref):') || '').trim();
    if (!reference) return;
    data.reference = reference;
    
    if (status === 'declined') {
        const reason = prompt('Please enter the decline reason:');
        if (!reason) return;
        data.decline_reason = reason;
    } else if (status === 'confirmed') {
        data.confirmed_by = prompt('Confirmed by (optional):') || null;
    }
    
    $.ajax({
        url: `/patents/annual-fees-management/${deadlineId}/process-confirmation`,
        method: 'POST',
        data: data,
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function(response) {
            showToast(response.success ? 'success' : 'error', response.message);
            if (response.success) setTimeout(() => location.reload(), 1000);
        },
        error: function(xhr) {
            showToast('error', xhr.responseJSON?.message || 'Error processing confirmation');
        }
    });
}

function bulkSendConfirmations() {
    const ids = $('.pending-checkbox:checked').map(function() { return $(this).val(); }).get();
    if (ids.length === 0) return;
    
    if (!confirm(`Send confirmation requests for ${ids.length} deadline(s)?`)) return;
    
    $.ajax({
        url: '/patents/annual-fees-management/bulk-action',
        method: 'POST',
        data: { action: 'send_confirmation', deadline_ids: ids },
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        success: function(response) {
            showToast(response.success ? 'success' : 'error', response.message);
            if (response.success) setTimeout(() => location.reload(), 1500);
        },
        error: function(xhr) {
            showToast('error', xhr.responseJSON?.message || 'Error processing bulk action');
        }
    });
}

function bulkMarkConfirmed() {
    const ids = $('.awaiting-checkbox:checked').map(function() { return $(this).val(); }).get();
    if (ids.length === 0) return;
    
    // For bulk confirm, we'll process each one individually
    if (!confirm(`Mark ${ids.length} deadline(s) as confirmed?`)) return;
    const reference = (prompt('Reference & Date of confirmation for all selected (e.g. client email ref):') || '').trim();
    if (!reference) return;
    
    let processed = 0;
    ids.forEach(id => {
        $.ajax({
            url: `/patents/annual-fees-management/${id}/process-confirmation`,
            method: 'POST',
            data: { status: 'confirmed', reference: reference },
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function() {
                processed++;
                if (processed === ids.length) {
                    showToast('success', `Marked ${processed} deadline(s) as confirmed`);
                    setTimeout(() => location.reload(), 1000);
                }
            }
        });
    });
}

function showToast(type, message) {
    const bgClass = type === 'success' ? 'bg-success' : 'bg-danger';
    const toast = `
        <div class="position-fixed top-0 end-0 p-3" style="z-index: 11">
            <div class="toast show ${bgClass} text-white" role="alert">
                <div class="toast-body d-flex align-items-center">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
                    ${message}
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>
    `;
    $('body').append(toast);
    setTimeout(() => $('.toast').remove(), 4000);
}
</script>
@endpush

