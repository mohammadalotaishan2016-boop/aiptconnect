@extends('patent::layouts.master')

@section('title', __('Annual Fee Details') . ' - ' . $deadline->aipt_ref)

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

    .af-detail-page {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 50%, #f0fdf4 100%);
        min-height: 100vh;
        padding: 1.5rem;
    }

    .af-breadcrumb {
        background: transparent;
        padding: 0;
        margin-bottom: 1.5rem;
    }

    .af-breadcrumb a {
        color: var(--af-secondary);
        text-decoration: none;
    }

    .af-main-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 4px 25px rgba(0, 0, 0, 0.06);
        overflow: hidden;
        margin-bottom: 1.5rem;
    }

    .af-detail-header {
        background: linear-gradient(135deg, #1e3a5f 0%, #3b82f6 100%);
        color: white;
        padding: 2rem;
        position: relative;
        overflow: hidden;
    }

    .af-detail-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 60%;
        height: 200%;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
        transform: rotate(15deg);
    }

    .af-patent-info {
        position: relative;
        z-index: 1;
    }

    .af-ref-badge {
        display: inline-block;
        background: rgba(255, 255, 255, 0.2);
        padding: 0.5rem 1rem;
        border-radius: 25px;
        font-size: 0.85rem;
        margin-bottom: 0.5rem;
    }

    .af-main-title {
        font-size: 1.75rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }

    .af-subtitle {
        opacity: 0.85;
        font-size: 1rem;
    }

    .af-header-actions {
        position: relative;
        z-index: 1;
    }

    .af-header-actions .btn {
        border-radius: 12px;
        padding: 0.6rem 1.25rem;
        font-weight: 600;
    }

    .af-status-large {
        padding: 0.75rem 1.5rem;
        border-radius: 30px;
        font-size: 0.9rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .af-status-large.pending {
        background: #fef3c7;
        color: #92400e;
    }

    .af-status-large.paid {
        background: #d1fae5;
        color: #065f46;
    }

    .af-status-large.paid_by_third_party {
        background: #dbeafe;
        color: #1e40af;
    }

    .af-status-large.overdue {
        background: #fee2e2;
        color: #991b1b;
    }

    .af-status-large.waived {
        background: #e0e7ff;
        color: #3730a3;
    }

    .af-status-large.partially_paid {
        background: #fef9c3;
        color: #854d0e;
    }

    .af-status-large.cancelled {
        background: #f1f5f9;
        color: #475569;
    }

    .af-detail-body {
        padding: 2rem;
    }

    .af-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
    }

    .af-info-section {
        background: #f8fafc;
        border-radius: 16px;
        padding: 1.5rem;
    }

    .af-info-section h5 {
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .af-info-row {
        display: flex;
        justify-content: space-between;
        padding: 0.75rem 0;
        border-bottom: 1px solid #e2e8f0;
    }

    .af-info-row:last-child {
        border-bottom: none;
    }

    .af-info-label {
        color: #64748b;
        font-size: 0.9rem;
    }

    .af-info-value {
        font-weight: 600;
        color: #0f172a;
        font-size: 0.9rem;
        text-align: right;
    }

    .af-amount-card {
        background: linear-gradient(135deg, #059669 0%, #34d399 100%);
        color: white;
        border-radius: 16px;
        padding: 1.5rem;
        text-align: center;
    }

    .af-amount-card.overdue {
        background: linear-gradient(135deg, #dc2626 0%, #f87171 100%);
    }

    .af-amount-card.pending {
        background: linear-gradient(135deg, #d97706 0%, #fbbf24 100%);
    }

    .af-amount-label {
        font-size: 0.85rem;
        opacity: 0.85;
        margin-bottom: 0.5rem;
    }

    .af-amount-value {
        font-size: 2.5rem;
        font-weight: 700;
    }

    .af-amount-currency {
        font-size: 1rem;
        opacity: 0.75;
    }

    .af-timeline {
        position: relative;
        padding-left: 2rem;
    }

    .af-timeline::before {
        content: '';
        position: absolute;
        left: 0.5rem;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e2e8f0;
    }

    .af-timeline-item {
        position: relative;
        padding-bottom: 1.5rem;
    }

    .af-timeline-item::before {
        content: '';
        position: absolute;
        left: -1.75rem;
        top: 0.25rem;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--af-secondary);
        border: 2px solid white;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
    }

    .af-timeline-item.success::before {
        background: var(--af-success);
        box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.2);
    }

    .af-timeline-item.warning::before {
        background: var(--af-warning);
        box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.2);
    }

    .af-timeline-item.danger::before {
        background: var(--af-danger);
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.2);
    }

    .af-timeline-date {
        font-size: 0.75rem;
        color: #64748b;
    }

    .af-timeline-title {
        font-weight: 600;
        color: #0f172a;
        margin: 0.25rem 0;
    }

    .af-timeline-desc {
        font-size: 0.85rem;
        color: #64748b;
    }

    .af-cost-breakdown {
        background: white;
        border-radius: 12px;
        padding: 1rem;
        margin-top: 1rem;
    }

    .af-cost-row {
        display: flex;
        justify-content: space-between;
        padding: 0.5rem 0;
        font-size: 0.9rem;
    }

    .af-cost-row.total {
        border-top: 2px solid #e2e8f0;
        margin-top: 0.5rem;
        padding-top: 0.75rem;
        font-weight: 700;
    }

    .af-tab-nav {
        display: flex;
        gap: 0.5rem;
        padding: 0 2rem;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    .af-tab-btn {
        padding: 1rem 1.25rem;
        border: none;
        background: transparent;
        font-weight: 600;
        color: #64748b;
        cursor: pointer;
        border-bottom: 3px solid transparent;
        transition: all 0.2s ease;
    }

    .af-tab-btn:hover {
        color: var(--af-primary);
    }

    .af-tab-btn.active {
        color: var(--af-primary);
        border-bottom-color: var(--af-primary);
    }

    .af-tab-content {
        display: none;
        padding: 2rem;
    }

    .af-tab-content.active {
        display: block;
    }

    .af-payment-table {
        width: 100%;
        border-collapse: collapse;
    }

    .af-payment-table th {
        background: #f8fafc;
        padding: 0.75rem 1rem;
        text-align: left;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        font-weight: 600;
    }

    .af-payment-table td {
        padding: 1rem;
        border-bottom: 1px solid #f1f5f9;
    }

    .af-history-item {
        display: flex;
        gap: 1rem;
        padding: 1rem;
        border-bottom: 1px solid #f1f5f9;
    }

    .af-history-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        flex-shrink: 0;
    }

    .af-history-icon.create {
        background: rgba(5, 150, 105, 0.1);
        color: var(--af-success);
    }

    .af-history-icon.update {
        background: rgba(37, 99, 235, 0.1);
        color: var(--af-secondary);
    }

    .af-history-icon.payment {
        background: rgba(5, 150, 105, 0.1);
        color: var(--af-success);
    }

    .af-history-icon.notification {
        background: rgba(217, 119, 6, 0.1);
        color: var(--af-warning);
    }

    .af-action-card {
        background: white;
        border-radius: 16px;
        padding: 1.5rem;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        margin-bottom: 1rem;
    }

    /* Client confirmation card: whole card in the stage colour (AnnualFeeManagementService::paymentWorkflowStages),
       text black/white for contrast; questions and log entries sit on white boxes */
    .af-cc-card {
        background: var(--cc-color);
        color: var(--cc-text);
        border: 1px solid rgba(0, 0, 0, .15);
        transition: background .2s;
    }
    .af-cc-card .btn-link { color: var(--cc-text) !important; }

    .af-cc-stage-badge {
        display: inline-block;
        border: 1.5px solid currentColor;
        border-radius: 8px;
        padding: .4rem .75rem;
        font-size: .8rem;
        font-weight: 700;
    }
    .af-cc-step {
        color: #212529;
        background: #fff;
        border-radius: 10px;
        padding: .6rem .75rem;
        margin-bottom: .5rem;
    }
    .af-cc-question {
        font-size: .82rem;
        font-weight: 700;
        margin-bottom: .4rem;
    }
    .af-cc-log { max-height: 280px; overflow-y: auto; }
    .af-cc-log-item {
        font-size: .8rem;
        color: #212529;
        background: #fff;
        border-radius: 8px;
        padding: .4rem .6rem;
        border-left: 3px solid rgba(0, 0, 0, .25);
        margin-bottom: .4rem;
    }

    .af-action-card h6 {
        font-weight: 700;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .af-action-btn {
        width: 100%;
        padding: 0.75rem;
        border-radius: 10px;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }

    .af-confirmation-box {
        background: #f0fdf4;
        border: 2px solid #86efac;
        border-radius: 12px;
        padding: 1rem;
    }

    .af-confirmation-box.pending {
        background: #fef3c7;
        border-color: #fcd34d;
    }

    .af-confirmation-box.declined {
        background: #fee2e2;
        border-color: #fca5a5;
    }

    @media (max-width: 768px) {
        .af-info-grid {
            grid-template-columns: 1fr;
        }

        .af-amount-value {
            font-size: 2rem;
        }
    }
</style>
@endpush

@section('content')
<div class="af-detail-page">
    <!-- Breadcrumb -->
    <nav class="af-breadcrumb">
        <a href="{{ route('patent.annual-fees-management.dashboard') }}">
            <i class="fas fa-arrow-left me-2"></i>{{ __('Back to Dashboard') }}
        </a>
    </nav>

    <div class="row">
        <div class="col-lg-8">
            <!-- Main Detail Card -->
            <div class="af-main-card">
                <div class="af-detail-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="af-patent-info">
                                <span class="af-ref-badge">
                                    <i class="fas fa-file-alt me-1"></i>{{ $deadline->aipt_ref }}
                                </span>
                                <h1 class="af-main-title">Annual Fee Year {{ $deadline->fee_year }}</h1>
                                <p class="af-subtitle">{{ $deadline->application_title }}</p>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end mt-3 mt-md-0">
                            <div class="af-header-actions">
                                <span class="af-status-large {{ $deadline->status }}">
                                    @if($deadline->status == 'paid' || $deadline->status == 'paid_by_third_party')
                                    <i class="fas fa-{{ $deadline->status == 'paid_by_third_party' ? 'handshake' : 'check-circle' }}"></i>
                                    @elseif($deadline->status == 'overdue')
                                    <i class="fas fa-exclamation-triangle"></i>
                                    @else
                                    <i class="fas fa-clock"></i>
                                    @endif
                                    {{ \Modules\Patent\Services\AnnualFeeManagementService::statusLabels()[$deadline->status] ?? ucfirst(str_replace('_', ' ', $deadline->status)) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab Navigation -->
                <div class="af-tab-nav">
                    <button class="af-tab-btn active" onclick="showTab('details')">
                        <i class="fas fa-info-circle me-1"></i>{{ __('Details') }}
                    </button>
                    <button class="af-tab-btn" onclick="showTab('payments')">
                        <i class="fas fa-credit-card me-1"></i>Payments
                        @if($deadline->payments && count($deadline->payments) > 0)
                        <span class="badge bg-success ms-1">{{ count($deadline->payments) }}</span>
                        @endif
                    </button>
                    <button class="af-tab-btn" onclick="showTab('communications')">
                        <i class="fas fa-envelope me-1"></i>{{ __('Communications') }}
                    </button>
                    <button class="af-tab-btn" onclick="showTab('history')">
                        <i class="fas fa-history me-1"></i>{{ __('History') }}
                    </button>
                </div>

                <!-- Details Tab -->
                <div id="tab-details" class="af-tab-content active">
                    <div class="af-info-grid">
                        <!-- Patent Information -->
                        <div class="af-info-section">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h5 class="mb-0"><i class="fas fa-file-contract"></i>{{ __('Patent Information') }}</h5>
                                <a href="{{ route('patent.applications.edit', $deadline->patent_id) }}"
                                    class="btn btn-sm btn-outline-primary"
                                    target="_blank"
                                    title="{{ __('Open Patent Application') }}">
                                    <i class="fas fa-external-link-alt me-1"></i>{{ __('View Patent') }}
                                </a>
                            </div>
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('AIPT Reference') }}</span>
                                <span class="af-info-value">
                                    <a href="{{ route('patent.applications.edit', $deadline->patent_id) }}"
                                        class="text-info text-decoration-none" target="_blank">
                                        {{ $deadline->aipt_ref }} <i class="fas fa-external-link-alt fa-xs"></i>
                                    </a>
                                </span>
                            </div>
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('Client Reference') }}</span>
                                <span class="af-info-value">{{ $deadline->client_ref ?? '-' }}</span>
                            </div>
                                  <div class="af-info-row">
                                <span class="af-info-label">{{ __('Filing No') }}</span>
                                <span class="af-info-value">{{ $deadline->filing_no ?? '-' }}</span>
                            </div>
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('Application Title') }}</span>
                                <span class="af-info-value">{{ Str::limit($deadline->application_title, 30) }}</span>
                            </div>
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('PCT Number') }}</span>
                                <span class="af-info-value">{{ $deadline->pct_no ?? '-' }}</span>
                            </div>
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('Client') }}</span>
                                <span class="af-info-value">{{ $deadline->client_names ?? '-' }}</span>
                            </div>
                            <!-- Quick Links -->
                            <div class="mt-3 pt-3 border-top d-flex gap-2 flex-wrap">
                                <a href="{{ route('patent.applications.edit', $deadline->patent_id) }}"
                                    class="btn btn-sm btn-outline-secondary" target="_blank">
                                    <i class="fas fa-edit me-1"></i>{{ __('Edit Patent') }}
                                </a>
                                @php
                                $countryDetailId = DB::table('pt_country_details_tkts')
                                ->where('table_id', $deadline->patent_id)
                                ->where('table_type', 'pt_patent_tkts')
                                ->where('country_id', $deadline->country_id)
                                ->value('id');
                                @endphp
                                @if($countryDetailId)
                                <a href="{{ route('patent.applications.country-details.edit', $countryDetailId) }}"
                                    class="btn btn-sm btn-outline-info" target="_blank">
                                    <i class="fas fa-globe me-1"></i>{{ __('Country Details') }}
                                </a>
                                @endif
                                <a href="{{ route('patent.transactions.index', $deadline->patent_id) }}"
                                    class="btn btn-sm btn-outline-success" target="_blank">
                                    <i class="fas fa-file-invoice-dollar me-1"></i>{{ __('Transactions') }}
                                </a>
                            </div>
                        </div>

                        <!-- Deadline Information -->
                        <div class="af-info-section">
                            <h5><i class="fas fa-calendar-alt"></i>{{ __('Deadline Information') }}</h5>
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('Country') }}</span>
                                <span class="af-info-value">
                                    <span class="fi fi-{{ strtolower($deadline->country_code ?? 'xx') }} me-1"></span>
                                    {{ $deadline->country_name }}
                                </span>
                            </div>
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('Fee Year') }}</span>
                                <span class="af-info-value">Year {{ $deadline->fee_year }}</span>
                            </div>
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('Due Date') }}</span>
                                <span class="af-info-value {{ $deadline->is_overdue ? 'text-danger' : '' }}">
                                    {{ \Carbon\Carbon::parse($deadline->due_date)->format('M d, Y') }}
                                </span>
                            </div>
                            @if($deadline->grace_period_end)
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('Grace Period Ends') }}</span>
                                <span class="af-info-value">{{ \Carbon\Carbon::parse($deadline->grace_period_end)->format('M d, Y') }}</span>
                            </div>
                            @endif
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('Days Until Due') }}</span>

                                <span class="af-info-value"> @if($deadline->status == 'paid')
                                    Amount Paid


                                    @elseif($deadline->days_until_due < 0)
                                        <span class="text-danger">{{ abs($deadline->days_until_due) }} days overdue</span>
                                @elseif($deadline->days_until_due == 0)
                                <span class="text-warning">{{ __('Due today') }}</span>
                                @else
                                <span class="text-success">{{ $deadline->days_until_due }} days</span>
                                @endif
                                </span>
                            </div>
                            <div class="af-info-row">
                                <span class="af-info-label">{{ __('Priority') }}</span>
                                <span class="af-info-value">
                                    @php
                                    $priorityClass = [
                                    'critical' => 'danger',
                                    'high' => 'warning',
                                    'medium' => 'info',
                                    'low' => 'success'
                                    ][$deadline->calculated_priority] ?? 'secondary';
                                    @endphp
                                    <span class="badge bg-{{ $priorityClass }}">{{ ucfirst($deadline->calculated_priority) }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Cost Breakdown -->
                    <div class="af-info-section mt-4">
                        <h5><i class="fas fa-calculator"></i>{{ __('Cost Breakdown') }}</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="af-cost-breakdown">
                                    <div class="af-cost-row">
                                        <span>{{ __('Official Fee') }}</span>
                                        <span>{{ $deadline->currency }} {{ number_format($deadline->official_fee ?? 0, 2) }}</span>
                                    </div>
                                    <div class="af-cost-row">
                                        <span>{{ __('Agent Fee') }}</span>
                                        <span>{{ $deadline->currency }} {{ number_format($deadline->agent_fee ?? 0, 2) }}</span>
                                    </div>
                                    <div class="af-cost-row">
                                        <span>{{ __('Service Fee') }}</span>
                                        <span>{{ $deadline->currency }} {{ number_format($deadline->service_fee ?? 0, 2) }}</span>
                                    </div>
                                    @php
                                        $pen = $deadline->penalty ?? null;
                                        $penaltyNow = $pen ? $pen['live_late_fees'] : (float) ($deadline->late_fees ?? 0);
                                        $totalNow = $pen ? $pen['live_total'] : (float) ($deadline->total_amount_due ?? 0);
                                    @endphp
                                    <div class="af-cost-row {{ $penaltyNow > 0 ? 'text-danger' : '' }}" id="afPenaltyRow">
                                        <span>
                                            {{ __('Penalty (late fees)') }}
                                            @if($pen && $pen['frozen'])
                                                <small class="text-muted">— {{ __('final') }}</small>
                                            @elseif($pen && $pen['current'] && $pen['current']['label'])
                                                <small class="text-muted">— {{ $pen['current']['label'] }}</small>
                                            @elseif($pen && $pen['source'] !== 'none' && ! $pen['is_overdue'])
                                                <small class="text-muted">— {{ __('not due yet') }}</small>
                                            @elseif($pen && $pen['in_grace'])
                                                <small class="text-muted">— {{ __('in grace period') }}</small>
                                            @endif
                                        </span>
                                        <span>{{ $deadline->currency }} {{ number_format($penaltyNow, 2) }}</span>
                                    </div>
                                    @if(($deadline->discount_amount ?? 0) > 0)
                                    <div class="af-cost-row text-success">
                                        <span>Discount ({{ $deadline->discount_reason ?? '' }})</span>
                                        <span>-{{ $deadline->currency }} {{ number_format($deadline->discount_amount, 2) }}</span>
                                    </div>
                                    @endif
                                    <div class="af-cost-row total">
                                        <span>{{ $pen && ! $pen['frozen'] ? __('Total amount due today') : __('Total Amount Due') }}</span>
                                        <span>{{ $deadline->currency }} {{ number_format($totalNow, 2) }}</span>
                                    </div>
                                    @if($pen && $pen['out_of_sync'])
                                    <div class="small text-muted mt-1">
                                        <i class="fas fa-sync-alt me-1"></i>
                                        {{ __('Saved amount is :saved (late fees :late). It is updated to the current penalty by the daily overdue job.', [
                                            'saved' => $deadline->currency . ' ' . number_format($deadline->total_amount_due ?? 0, 2),
                                            'late' => number_format($pen['saved_late_fees'], 2),
                                        ]) }}
                                    </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="af-amount-card {{ $deadline->status }}">
                                    <div class="af-amount-label">
                                        @if($deadline->status == 'paid')
                                        Amount Paid
                                        @elseif($deadline->status == 'partially_paid')
                                        Outstanding Balance
                                        @else
                                        Amount Due
                                        @endif
                                    </div>
                                    <div class="af-amount-value">
                                        @if($deadline->status == 'paid')
                                        {{ number_format($deadline->paid_amount ?? 0, 2) }}
                                        @else
                                        {{ number_format($totalNow - ($deadline->paid_amount ?? 0), 2) }}
                                        @endif
                                    </div>
                                    <div class="af-amount-currency">{{ $deadline->currency ?? 'USD' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Penalty & Grace Period -->
                    @if($pen)
                    <div class="af-info-section mt-4" id="afPenaltySection">
                        <h5><i class="fas fa-hourglass-half"></i>{{ __('Penalty & grace period') }}</h5>
                        @if($pen['source'] === 'none')
                            <div class="alert alert-warning small mb-0">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                {{ __('No penalty rule is configured for :country fee year :year, so late fees are not calculated automatically. The saved late fee (:late) is kept as entered.', [
                                    'country' => $deadline->country_name,
                                    'year' => $deadline->fee_year,
                                    'late' => $deadline->currency . ' ' . number_format($pen['saved_late_fees'], 2),
                                ]) }}
                                @if($pen['grace_period_end'])
                                    <br>{{ __('Grace period ends :date.', ['date' => \Carbon\Carbon::parse($pen['grace_period_end'])->format('M d, Y')]) }}
                                @endif
                            </div>
                        @else
                            <div class="af-cost-breakdown mt-0">
                                <div class="af-cost-row">
                                    <span>{{ __('Penalty source') }}</span>
                                    <span>
                                        @if($pen['source'] === 'official_fee_rule')
                                            <a href="{{ route('patent.official-fees.edit', $pen['rule_id']) }}" target="_blank">{{ __('Official Fee Rule') }} #{{ $pen['rule_id'] }}</a>
                                            @if($pen['rule_applicant_type'])<small class="text-muted">({{ __(ucfirst($pen['rule_applicant_type'])) }})</small>@endif
                                        @else
                                            {{ __('Country late-payment surcharge') }} #{{ $pen['rule_id'] }}
                                        @endif
                                    </span>
                                </div>
                                <div class="af-cost-row">
                                    <span>{{ __('Periods counted from') }}</span>
                                    <span>{{ $pen['count_from'] === 'grace_period_end' ? __('Grace period end') : __('Due date') }}</span>
                                </div>
                                <div class="af-cost-row">
                                    <span>{{ __('Grace period') }}</span>
                                    <span>
                                        @if($pen['grace_period_end'])
                                            {{ __('until :date', ['date' => \Carbon\Carbon::parse($pen['grace_period_end'])->format('M d, Y')]) }}
                                            @if($pen['in_grace'])<span class="badge bg-warning text-dark ms-1">{{ __('now') }}</span>@endif
                                        @else
                                            {{ __('None') }}
                                        @endif
                                    </span>
                                </div>
                                <div class="af-cost-row">
                                    <span>{{ __('Today') }}</span>
                                    <span>
                                        @if($pen['frozen'])
                                            {{ __('Closed — penalty is final') }}
                                        @elseif($pen['current'])
                                            {{ $pen['current']['label'] ?? __('Penalty tier') }}: {{ $deadline->currency }} {{ number_format($pen['current']['penalty'], 2) }}
                                        @else
                                            {{ __('Not overdue — no penalty') }}
                                        @endif
                                    </span>
                                </div>
                                @if(! $pen['frozen'] && $pen['next'])
                                <div class="af-cost-row text-danger">
                                    <span>{{ __('Next change') }}</span>
                                    <span>
                                        {{ __('From :date: :label → penalty :amount', [
                                            'date' => \Carbon\Carbon::parse($pen['next']['starts_on'])->format('M d, Y'),
                                            'label' => $pen['next']['label'] ?? __('next tier'),
                                            'amount' => $deadline->currency . ' ' . number_format($pen['next']['penalty'], 2),
                                        ]) }}
                                    </span>
                                </div>
                                @endif
                            </div>

                            @if(count($pen['schedule']))
                            <div class="table-responsive mt-3">
                                <table class="table table-sm small mb-0" id="afPenaltySchedule">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Tier') }}</th>
                                            <th>{{ __('From') }}</th>
                                            <th>{{ __('To') }}</th>
                                            <th class="text-end">{{ __('Penalty') }}</th>
                                            <th class="text-end">{{ __('Official fee to pay') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pen['schedule'] as $row)
                                        <tr class="{{ $row['active'] && ! $pen['frozen'] ? 'table-warning fw-semibold' : '' }}">
                                            <td>{{ $row['label'] ?? '—' }}</td>
                                            <td>{{ \Carbon\Carbon::parse($row['starts_on'])->format('M d, Y') }}</td>
                                            <td>{{ $row['ends_on'] ? \Carbon\Carbon::parse($row['ends_on'])->format('M d, Y') : __('onwards') }}</td>
                                            <td class="text-end">{{ $deadline->currency }} {{ number_format($row['penalty'], 2) }}</td>
                                            <td class="text-end">{{ $deadline->currency }} {{ number_format($row['total'], 2) }}</td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @endif
                        @endif
                    </div>
                    @endif

                    <!-- Client Confirmation Status -->
                    <div class="af-info-section mt-4">
                        <h5><i class="fas fa-user-check"></i>{{ __('Client Confirmation') }}</h5>
                        @php
                        $confStatus = $deadline->client_confirmation_status ?? 'pending';
                        $confClass = ['confirmed' => '', 'paid_by_third_party' => '', 'pending' => 'pending', 'declined' => 'declined'][$confStatus] ?? 'pending';
                        @endphp
                        <div class="af-confirmation-box {{ $confClass }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>Status: {{ ucfirst(str_replace('_', ' ', $confStatus)) }}</strong>
                                @if($confStatus == 'confirmed')
                                <i class="fas fa-check-circle text-success fa-lg"></i>
                                @elseif($confStatus == 'paid_by_third_party')
                                <i class="fas fa-handshake text-info fa-lg"></i>
                                @elseif($confStatus == 'declined')
                                <i class="fas fa-times-circle text-danger fa-lg"></i>
                                @else
                                <i class="fas fa-clock text-warning fa-lg"></i>
                                @endif
                            </div>
                            @if($deadline->client_confirmation_sent_at)
                            <small class="text-muted d-block">Sent: {{ \Carbon\Carbon::parse($deadline->client_confirmation_sent_at)->format('M d, Y H:i') }}</small>
                            @endif
                            @if($deadline->client_confirmation_responded_at)
                            <small class="text-muted d-block">Responded: {{ \Carbon\Carbon::parse($deadline->client_confirmation_responded_at)->format('M d, Y H:i') }}</small>
                            @endif
                            @if($deadline->client_instructions)
                            <div class="mt-2 p-2 bg-white rounded">
                                <small class="text-muted">{{ __('Instructions:') }}</small>
                                <p class="mb-0">{{ $deadline->client_instructions }}</p>
                            </div>
                            @endif
                            @if($deadline->client_decline_reason)
                            <div class="mt-2 p-2 bg-white rounded">
                                <small class="text-muted">Decline Reason:</small>
                                <p class="mb-0 text-danger">{{ $deadline->client_decline_reason }}</p>
                            </div>
                            @endif
                        </div>
                    </div>

                    @if($deadline->notes)
                    <div class="af-info-section mt-4">
                        <h5><i class="fas fa-sticky-note"></i>{{ __('Notes') }}</h5>
                        <p class="mb-0">{{ $deadline->notes }}</p>
                    </div>
                    @endif
                </div>

                <!-- Payments Tab -->
                <div id="tab-payments" class="af-tab-content">
                    @if($deadline->payments && count($deadline->payments) > 0)
                    <table class="af-payment-table">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Method') }}</th>
                                <th>{{ __('Reference') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($deadline->payments as $payment)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($payment->payment_date)->format('M d, Y') }}</td>
                                <td><strong>{{ $payment->currency }} {{ number_format($payment->amount_paid, 2) }}</strong></td>
                                <td>{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
                                <td>{{ $payment->payment_reference ?? '-' }}</td>
                                <td>
                                    <span class="badge bg-{{ $payment->status == 'confirmed' ? 'success' : 'warning' }}">
                                        {{ ucfirst($payment->status) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @else
                    <div class="text-center py-5">
                        <i class="fas fa-credit-card fa-3x text-muted mb-3"></i>
                        <p class="text-muted mb-0">{{ __('No payments recorded yet') }}</p>
                    </div>
                    @endif
                </div>

                <!-- Communications Tab -->
                <div id="tab-communications" class="af-tab-content">
                    @if($deadline->communications && count($deadline->communications) > 0)
                    @foreach($deadline->communications as $comm)
                    <div class="af-history-item">
                        <div class="af-history-icon notification">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="af-timeline-date">{{ \Carbon\Carbon::parse($comm->created_at)->format('M d, Y H:i') }}</div>
                            <div class="af-timeline-title">{{ ucfirst(str_replace('_', ' ', $comm->communication_type)) }}</div>
                            <div class="af-timeline-desc">
                                To: {{ $comm->sent_to_email ?? '-' }}
                                <span class="badge bg-{{ $comm->status == 'sent' || $comm->status == 'delivered' ? 'success' : 'warning' }} ms-2">
                                    {{ ucfirst($comm->status) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                    @else
                    <div class="text-center py-5">
                        <i class="fas fa-envelope fa-3x text-muted mb-3"></i>
                        <p class="text-muted mb-0">{{ __('No communications sent yet') }}</p>
                    </div>
                    @endif
                </div>

                <!-- History Tab -->
                <div id="tab-history" class="af-tab-content">
                    @if($deadline->history && count($deadline->history) > 0)
                    <div class="af-timeline">
                        @foreach($deadline->history as $history)
                        <div class="af-timeline-item {{ $history->action == 'created' ? 'success' : ($history->action == 'payment_recorded' ? 'success' : '') }}">
                            <div class="af-timeline-date">{{ \Carbon\Carbon::parse($history->created_at)->format('M d, Y H:i') }}</div>
                            <div class="af-timeline-title">{{ ucfirst(str_replace('_', ' ', $history->action)) }}</div>
                            <div class="af-timeline-desc">
                                {{ $history->description ?? ($history->field_changed ? "Changed {$history->field_changed}" : '') }}
                                <br><small>by {{ $history->performed_by_name ?? 'System' }}</small>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-5">
                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                        <p class="text-muted mb-0">{{ __('No history available') }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar Actions -->
        <div class="col-lg-4">
            @if($deadline->status !== 'paid' && $deadline->status !== 'waived' && $deadline->status !== 'cancelled')
            <!-- Record Payment -->
            <div class="af-action-card">
                <h6><i class="fas fa-credit-card text-success"></i>{{ __('Record Payment') }}</h6>
                <form id="quickPaymentForm">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('Amount') }}</label>
                        <div class="input-group">
                            <span class="input-group-text">{{ $deadline->currency }}</span>
                            <input type="number" name="amount_paid" class="form-control" step="0.01"
                                value="{{ number_format(($deadline->total_amount_due ?? 0) - ($deadline->paid_amount ?? 0), 2, '.', '') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('Payment Date') }}</label>
                        <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('Method') }}</label>
                        <select name="payment_method" class="form-select">
                            @foreach($paymentMethods as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Reference (Optional)</label>
                        <input type="text" name="payment_reference" class="form-control" placeholder="{{ __('Transaction reference') }}">
                    </div>
                    <input type="hidden" name="currency" value="{{ $deadline->currency }}">
                    <button type="submit" class="af-action-btn btn btn-success">
                        <i class="fas fa-check me-1"></i>{{ __('Record Payment') }}
                    </button>
                </form>
            </div>
            @endif

            <!-- Client Confirmation -->
            @php
            $confStatus = $deadline->client_confirmation_status ?? 'pending';
            $clientPaid = $workflow['client_paid'];
            $govPaid = $workflow['gov_paid'];
            $ccStage = \Modules\Patent\Services\AnnualFeeManagementService::paymentWorkflowStage($confStatus, $clientPaid, $govPaid);
            $ccStageInfo = \Modules\Patent\Services\AnnualFeeManagementService::paymentWorkflowStages()[$ccStage];
            @endphp
            <div class="af-action-card af-cc-card" style="--cc-color: {{ $ccStageInfo[2] }}; --cc-text: {{ \Modules\Patent\Services\AnnualFeeManagementService::textColorOn($ccStageInfo[2]) }};">
                <h6><i class="fas fa-user-check"></i>{{ __('Client Confirmation') }}</h6>

                <!-- Current Stage Badge -->
                <div class="mb-3">
                    <span class="af-cc-stage-badge">
                        <i class="fas fa-{{ $ccStageInfo[0] }} me-1"></i>{{ $ccStageInfo[1] }}
ر                    </span>
                </div>

                <!-- Client Info -->
                <div class="mb-3 p-2 bg-light text-dark rounded small">
                    <strong>{{ __('Client:') }}</strong> {{ $deadline->client_names ?? 'No client assigned' }}<br>
                    <strong>Email:</strong>
                    @if($deadline->client_emails)
                    <span class="text-success">{{ $deadline->client_emails }}</span>
                    @else
                    <span class="text-danger">{{ __('Not available') }}</span>
                    <a href="{{ route('patent.clients.index') }}" class="ms-1 small" target="_blank">
                        <i class="fas fa-external-link-alt"></i> {{ __('Update') }}
                    </a>
                    @endif
                </div>

                @if($confStatus == 'pending')
                @if($deadline->client_emails)
                <button type="button" class="af-action-btn btn btn-warning mb-2" onclick="sendConfirmation({{ $deadline->id }})">
                    <i class="fas fa-paper-plane me-1"></i>{{ __('Send Confirmation Email') }}
                </button>
                @else
                <div class="alert alert-warning small mb-2">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    {{ __('Email not available. You can manually record the confirmation below.') }}
                </div>
                @endif
                @elseif($confStatus == 'sent')
                <div class="alert alert-info small mb-3">
                    <i class="fas fa-clock me-1"></i>{{ __('Awaiting client response') }}
                </div>
                @endif

                <!-- Step 1: did the client confirm? -->
                <div class="af-cc-step">
                    <div class="af-cc-question">1. {{ __('Did the client confirm?') }}</div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-sm flex-fill {{ $confStatus === 'confirmed' ? 'btn-success' : 'btn-outline-success' }}"
                            onclick="processConfirmation({{ $deadline->id }}, 'confirmed')">
                            <i class="fas fa-check me-1"></i>{{ __('Yes') }}
                        </button>
                        <button type="button" class="btn btn-sm flex-fill {{ $confStatus === 'paid_by_third_party' ? 'btn-info text-white' : 'btn-outline-info' }}"
                            onclick="processConfirmation({{ $deadline->id }}, 'paid_by_third_party')">
                            <i class="fas fa-handshake me-1"></i>{{ __('Paid by a third Party') }}
                        </button>
                        <button type="button" class="btn btn-sm flex-fill {{ $confStatus === 'declined' ? 'btn-danger' : 'btn-outline-danger' }}"
                            onclick="processConfirmation({{ $deadline->id }}, 'declined')">
                            <i class="fas fa-times me-1"></i>{{ __('Declined') }}
                        </button>
                    </div>

                    @if(in_array($confStatus, \Modules\Patent\Services\AnnualFeeManagementService::CONFIRMATION_DECIDED, true) && ($deadline->client_confirmation_notes || $deadline->client_confirmation_date))
                    <!-- Current decision reference -->
                    <div class="small mt-2">
                        <i class="fas fa-file-signature me-1 text-muted"></i>
                        <strong>{{ $deadline->client_confirmation_notes ?: '—' }}</strong>
                        @if($deadline->client_confirmation_date)
                        <span class="text-muted">· {{ \Carbon\Carbon::parse($deadline->client_confirmation_date)->format('M d, Y H:i') }}</span>
                        @endif
                    </div>
                    @endif

                    <!-- Decision form: reference & date (+ reason when changing an already-decided answer) -->
                    <div id="afDecisionBox" class="alert alert-light border small mt-2 mb-0" hidden>
                        <div class="fw-semibold mb-2">
                            <span id="afDecisionFrom"></span><i id="afDecisionArrow" class="fas fa-arrow-right mx-1"></i><span id="afDecisionTo"></span>
                        </div>
                        <div id="afDecisionRefFields">
                            <label for="afDecisionRef" class="form-label fw-semibold mb-1">{{ __('Reference & Date of confirmation') }} <span class="text-danger">*</span></label>
                            <input type="text" id="afDecisionRef" class="form-control form-control-sm mb-2" maxlength="2000"
                                placeholder="{{ __('e.g. client email ref, letter no., call with ...') }}" oninput="afDecisionValidate()">
                            <input type="datetime-local" id="afDecisionDate" class="form-control form-control-sm mb-2" oninput="afDecisionValidate()">
                        </div>
                        <div id="afDecisionReasonFields" hidden>
                            <label for="afDecisionReason" class="form-label fw-semibold mb-1 text-warning">
                                <i class="fas fa-exclamation-triangle me-1"></i>{{ __('Reason for changing the status') }} <span class="text-danger">*</span>
                            </label>
                            <textarea id="afDecisionReason" class="form-control form-control-sm mb-2" rows="2" maxlength="2000" oninput="afDecisionValidate()"></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" id="afDecisionSave" class="btn btn-sm btn-primary" disabled onclick="submitDecision()">
                                <i class="fas fa-check me-1"></i>{{ __('Save') }}
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('afDecisionBox').hidden = true">
                                {{ __('Cancel') }}
                            </button>
                        </div>
                    </div>
                </div>

                @if($confStatus === 'confirmed')
                <!-- Step 2: did the client pay us? -->
                <div class="af-cc-step">
                    <div class="af-cc-question">2. {{ __('Did the client pay us?') }}</div>
                    <div class="btn-group w-100">
                        <button type="button" class="btn btn-sm {{ $clientPaid === true ? 'btn-success' : 'btn-outline-success' }}"
                            @if($clientPaid !== true) onclick="setWorkflowStep('client_paid', 1)" @endif>
                            <i class="fas fa-check me-1"></i>{{ __('Yes') }}
                        </button>
                        <button type="button" class="btn btn-sm {{ $clientPaid === false ? 'btn-danger' : 'btn-outline-danger' }}"
                            @if($clientPaid !== false) onclick="setWorkflowStep('client_paid', 0)" @endif>
                            <i class="fas fa-times me-1"></i>{{ __('No') }}
                        </button>
                    </div>
                </div>

                @if($clientPaid !== null)
                <!-- Step 3: did we pay the government office? -->
                <div class="af-cc-step">
                    <div class="af-cc-question">3. {{ __('Did we pay the government office?') }}</div>
                    <div class="btn-group w-100">
                        <button type="button" class="btn btn-sm {{ $govPaid === true ? 'btn-success' : 'btn-outline-success' }}"
                            @if($govPaid !== true) onclick="{{ $clientPaid ? "setWorkflowStep('gov_paid', 1)" : 'askGovPaidAdvance()' }}" @endif>
                            <i class="fas fa-check me-1"></i>{{ __('Yes') }}
                        </button>
                        <button type="button" class="btn btn-sm {{ $govPaid === false ? 'btn-danger' : 'btn-outline-danger' }}"
                            @if($govPaid !== false) onclick="setWorkflowStep('gov_paid', 0)" @endif>
                            <i class="fas fa-times me-1"></i>{{ __('No') }}
                        </button>
                    </div>

                    @if(! $clientPaid)
                    <!-- Confirmation required: paying the office before the client paid us -->
                    <div id="afGovAdvanceConfirm" class="alert alert-warning small mt-2 mb-0" hidden>
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        <strong>{{ __('The client has not paid yet.') }}</strong>
                        {{ __('Are you sure we paid the government office before receiving the client payment?') }}
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-warning" onclick="setWorkflowStep('gov_paid', 1, true)">
                                <i class="fas fa-check me-1"></i>{{ __('Yes, confirm') }}
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('afGovAdvanceConfirm').hidden = true">
                                {{ __('Cancel') }}
                            </button>
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Reason required when changing an answer to step 2 or 3 -->
                <div id="afStepReasonBox" class="af-cc-step alert alert-warning small mb-2" hidden>
                    <label for="afStepReasonInput" class="fw-semibold mb-1">
                        <i class="fas fa-exclamation-triangle me-1"></i>{{ __('Reason for changing the answer') }}
                        (<span id="afStepReasonWhat"></span>)
                    </label>
                    <textarea id="afStepReasonInput" class="form-control form-control-sm mb-2" rows="2" maxlength="2000"
                        oninput="document.getElementById('afStepReasonSave').disabled = !this.value.trim()"></textarea>
                    <div class="d-flex gap-2">
                        <button type="button" id="afStepReasonSave" class="btn btn-sm btn-warning" disabled onclick="submitStepReason()">
                            <i class="fas fa-check me-1"></i>{{ __('Save') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('afStepReasonBox').hidden = true">
                            {{ __('Cancel') }}
                        </button>
                    </div>
                </div>
                @endif

                @if(in_array($confStatus, ['confirmed', 'declined', 'paid_by_third_party']))
                <div class="text-end mt-2">
                    <button type="button" class="btn btn-link btn-sm text-muted p-0" onclick="processConfirmation({{ $deadline->id }}, 'pending')">
                        <i class="fas fa-undo me-1"></i>{{ __('Reset to Pending') }}
                    </button>
                </div>
                @endif

                <!-- Activity log -->
                @php
                $ccFieldLabels = [
                    'client_confirmation_status' => __('Client confirmation'),
                    'workflow_client_paid' => __('Client paid us'),
                    'workflow_gov_paid' => __('Paid government office'),
                ];
                $ccValue = function ($field, $value) {
                    if ($value === null || $value === '') {
                        return '—';
                    }
                    if ($field !== 'client_confirmation_status') {
                        return $value === '1' ? __('Yes') : __('No');
                    }
                    return [
                        'confirmed' => __('Yes'),
                        'declined' => __('Declined'),
                        'paid_by_third_party' => __('Paid by a third Party'),
                    ][$value] ?? ucfirst(str_replace('_', ' ', $value));
                };
                @endphp
                <div class="af-cc-log mt-3 pt-2 border-top">
                    <div class="af-cc-question mb-2"><i class="fas fa-history me-1"></i>{{ __('Activity Log') }}</div>
                    @forelse($workflow['log'] as $entry)
                    <div class="af-cc-log-item">
                        <div class="fw-semibold">{{ $ccFieldLabels[$entry->field_changed] ?? ucfirst(str_replace('_', ' ', $entry->action)) }}</div>
                        <div>
                            {{ $ccValue($entry->field_changed, $entry->old_value) }}
                            <i class="fas fa-arrow-right mx-1 text-muted"></i>
                            <strong>{{ $ccValue($entry->field_changed, $entry->new_value) }}</strong>
                        </div>
                        @php $ccRefMarker = \Modules\Patent\Services\AnnualFeeManagementService::REFERENCE_MARKER; @endphp
                        @if(str_contains((string) $entry->description, $ccRefMarker))
                        <div class="text-dark"><i class="fas fa-file-signature me-1 text-muted"></i>{{ \Illuminate\Support\Str::before(\Illuminate\Support\Str::after($entry->description, $ccRefMarker), \Modules\Patent\Services\AnnualFeeManagementService::CHANGE_REASON_MARKER) }}</div>
                        @endif
                        @if(str_contains((string) $entry->description, \Modules\Patent\Services\AnnualFeeManagementService::CHANGE_REASON_MARKER))
                        <div class="text-dark"><i class="fas fa-comment-dots me-1 text-muted"></i><em>{{ \Illuminate\Support\Str::after($entry->description, \Modules\Patent\Services\AnnualFeeManagementService::CHANGE_REASON_MARKER) }}</em></div>
                        @endif
                        @if($entry->field_changed === 'workflow_gov_paid' && str_contains((string) $entry->description, 'before client payment'))
                        <div class="text-warning"><i class="fas fa-exclamation-triangle me-1"></i>{{ __('Paid before client payment — confirmed') }}</div>
                        @endif
                        <small class="text-muted">
                            <i class="fas fa-user me-1"></i>{{ $entry->performed_by_name ?? __('System') }}
                            · {{ \Carbon\Carbon::parse($entry->created_at)->format('M d, Y H:i') }}
                        </small>
                    </div>
                    @empty
                    <small class="text-muted">{{ __('No activity yet') }}</small>
                    @endforelse
                </div>
            </div>

            <!-- Create Transaction -->
            @if(!$deadline->transaction_id && $deadline->status !== 'cancelled')
            <div class="af-action-card">
                <h6><i class="fas fa-file-invoice-dollar text-info"></i>{{ __('Create Transaction') }}</h6>
                <p class="small text-muted">Link this annual fee to a transaction for billing and tracking.</p>
                <button type="button" class="af-action-btn btn btn-info" onclick="createTransaction({{ $deadline->id }})">
                    <i class="fas fa-plus me-1"></i>{{ __('Create Transaction') }}
                </button>
            </div>
            @elseif($deadline->transaction_id)
            <div class="af-action-card">
                <h6><i class="fas fa-link text-info"></i>{{ __('Linked Transaction') }}</h6>
                <p class="small mb-2">
                    Reference: <strong>{{ $deadline->transaction->reference_no ?? $deadline->transaction_reference ?? 'N/A' }}</strong>
                </p>
                <a href="{{ route('patent.transactions.show', ['patentId' => $deadline->patent_id, 'transactionId' => $deadline->transaction_id]) }}" class="af-action-btn btn btn-outline-info">
                    <i class="fas fa-external-link-alt me-1"></i>{{ __('View Transaction') }}
                </a>
            </div>
            @endif

            <!-- Quick Actions -->
            <div class="af-action-card">
                <h6><i class="fas fa-bolt text-primary"></i>{{ __('Quick Actions') }}</h6>
                <a href="{{ route('patent.annual-fees-management.edit', $deadline->id) }}" class="af-action-btn btn btn-outline-primary">
                    <i class="fas fa-edit me-1"></i>{{ __('Edit Deadline') }}
                </a>
                @if($deadline->status !== 'paid')
                <button type="button" class="af-action-btn btn btn-outline-secondary" onclick="updateStatus('waived')">
                    <i class="fas fa-ban me-1"></i>{{ __('Waive Fee') }}
                </button>
                <button type="button" class="af-action-btn btn btn-outline-danger" onclick="updateStatus('cancelled')">
                    <i class="fas fa-trash me-1"></i>{{ __('Cancel') }}
                </button>
                @endif
            </div>

            <!-- Close Case -->
            @if(isset($deadline->is_closed))
            <div class="af-action-card" style="background: {{ $deadline->is_closed ? 'linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.05))' : 'inherit' }}; border: 1px solid {{ $deadline->is_closed ? 'rgba(16, 185, 129, 0.3)' : 'rgba(255,255,255,0.1)' }};">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="mb-0">
                        <i class="fas fa-{{ $deadline->is_closed ? 'check-circle text-success' : 'folder-open text-secondary' }}"></i>
                        {{ __('Case Status') }}
                    </h6>
                    @if($deadline->is_closed)
                    <span class="badge bg-success"><i class="fas fa-lock me-1"></i>{{ __('Closed') }}</span>
                    @else
                    <span class="badge bg-secondary"><i class="fas fa-folder-open me-1"></i>{{ __('Open') }}</span>
                    @endif
                </div>

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="closeCaseToggle"
                        {{ $deadline->is_closed ? 'checked' : '' }}
                        onchange="toggleCloseCase({{ $deadline->id }}, this.checked)"
                        style="width: 3em; height: 1.5em; cursor: pointer;">
                    <label class="form-check-label" for="closeCaseToggle" style="cursor: pointer;">
                        <strong>{{ $deadline->is_closed ? 'Case Closed' : 'Mark as Done & Close Case' }}</strong>
                    </label>
                </div>

                @if($deadline->is_closed)
                <div class="small text-muted mt-2 pt-2 border-top">
                    <i class="fas fa-calendar-check me-1"></i>
                    Closed on {{ $deadline->closed_at ? \Carbon\Carbon::parse($deadline->closed_at)->format('M d, Y H:i') : 'N/A' }}
                    @if($deadline->closed_by_name)
                    by {{ $deadline->closed_by_name }}
                    @endif
                    @if($deadline->closed_reason)
                    <div class="mt-1">
                        <i class="fas fa-comment me-1"></i>{{ $deadline->closed_reason }}
                    </div>
                    @endif
                </div>
                @else
                <p class="small text-muted mb-0">
                    <i class="fas fa-info-circle me-1"></i>
                    Close this case when all actions are complete and no further follow-up is needed.
                </p>
                @endif
            </div>
            @endif
            <!-- Payment Probability AI Analysis -->
            @if($deadline->status !== 'paid')
            <div class="af-action-card" style="background: linear-gradient(135deg, rgba(124, 58, 237, 0.1), rgba(0, 212, 255, 0.1)); border: 1px solid rgba(124, 58, 237, 0.3);">
                <h6><i class="fas fa-brain text-purple" style="color: #7c3aed;"></i> {{ __('AI Payment Analysis') }}</h6>
                <div id="probabilityLoader" class="text-center py-3">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <p class="small text-muted mt-2 mb-0">Analyzing payment probability...</p>
                </div>
                <div id="probabilityContent" style="display: none;">
                    <!-- Probability Score -->
                    <div class="text-center mb-3">
                        <div class="probability-gauge" style="position: relative; width: 120px; height: 60px; margin: 0 auto; overflow: hidden;">
                            <div style="position: absolute; bottom: 0; left: 0; width: 120px; height: 60px; background: linear-gradient(90deg, #ef4444 0%, #f59e0b 50%, #10b981 100%); border-radius: 60px 60px 0 0;"></div>
                            <div id="probabilityNeedle" style="position: absolute; bottom: 0; left: 50%; width: 4px; height: 55px; background: #333; transform-origin: bottom center; transform: rotate(-90deg); border-radius: 2px; transition: transform 1s ease;"></div>
                            <div style="position: absolute; bottom: 0; left: 50%; width: 16px; height: 16px; background: #333; border-radius: 50%; transform: translateX(-50%);"></div>
                        </div>
                        <div class="mt-2">
                            <span id="probabilityValue" class="h3 fw-bold" style="color: #10b981;">--</span>
                            <span class="text-muted">%</span>
                        </div>
                        <span id="probabilityLabel" class="badge" style="background: rgba(16, 185, 129, 0.2); color: #10b981;">{{ __('Loading...') }}</span>
                    </div>

                    <!-- Factors -->
                    <div id="probabilityFactors" class="mb-3">
                        <!-- Factors will be loaded here -->
                    </div>

                    <!-- Expected Payment Date -->
                    <div id="expectedPayment" class="p-2 rounded mb-3" style="background: rgba(0,0,0,0.1);">
                        <small class="text-muted">Expected Payment:</small>
                        <strong id="expectedDate">--</strong>
                    </div>

                    <!-- Recommendation -->
                    <div id="probabilityRecommendation" class="p-2 rounded" style="background: rgba(0,0,0,0.1);">
                        <small class="text-muted d-block mb-1">AI Recommendation:</small>
                        <span id="recommendationText" class="small">{{ __('Loading...') }}</span>
                    </div>

                    <!-- Action Items -->
                    <div id="actionItems" class="mt-3" style="display: none;">
                        <small class="text-muted d-block mb-2">Suggested Actions:</small>
                        <ul id="actionItemsList" class="list-unstyled small mb-0"></ul>
                    </div>
                </div>
            </div>
            @endif

            <!-- Metadata -->
            <div class="af-action-card">
                <h6><i class="fas fa-info-circle text-secondary"></i>{{ __('Metadata') }}</h6>
                <div class="small text-muted">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Created by:</span>
                        <span>{{ $deadline->created_by_name ?? 'System' }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Created at:</span>
                        <span>{{ \Carbon\Carbon::parse($deadline->created_at)->format('M d, Y') }}</span>
                    </div>
                    @if($deadline->updated_by_name)
                    <div class="d-flex justify-content-between">
                        <span>Last updated by:</span>
                        <span>{{ $deadline->updated_by_name }}</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function showTab(tabName) {
        document.querySelectorAll('.af-tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.af-tab-content').forEach(content => content.classList.remove('active'));

        event.target.classList.add('active');
        document.getElementById('tab-' + tabName).classList.add('active');
    }

    // Quick Payment Form
    $('#quickPaymentForm').on('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());

        $.ajax({
            url: `/patents/annual-fees-management/{{ $deadline->id }}/payment`,
            method: 'POST',
            data: data,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    showToast('success', response.message);
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast('error', response.message);
                }
            },
            error: function(xhr) {
                showToast('error', xhr.responseJSON?.message || 'Error processing payment');
            }
        });
    });

    function sendConfirmation(deadlineId) {
        if (!confirm('Send confirmation request to client?')) return;

        $.ajax({
            url: `/patents/annual-fees-management/${deadlineId}/send-confirmation`,
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                showToast(response.success ? 'success' : 'error', response.message);
                if (response.success) setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                showToast('error', xhr.responseJSON?.message || 'Error sending confirmation');
            }
        });
    }

    // Every final answer needs a Reference & Date of confirmation;
    // changing an already-decided answer also needs a reason.
    const afCurrentConfStatus = @json($deadline->client_confirmation_status ?? 'pending');
    const afCurrentRef = @json($deadline->client_confirmation_notes);
    const afCurrentRefDate = @json($deadline->client_confirmation_date ? \Carbon\Carbon::parse($deadline->client_confirmation_date)->format('Y-m-d\\TH:i') : null);
    const afDecidedStatuses = @json(\Modules\Patent\Services\AnnualFeeManagementService::CONFIRMATION_DECIDED);
    const afConfLabels = {
        pending: @json(__('Pending')),
        confirmed: @json(__('Yes')),
        declined: @json(__('Declined')),
        paid_by_third_party: @json(__('Paid by a third Party')),
    };
    let afPendingDecision = null;

    function confLabel(status) {
        return afConfLabels[status] || status;
    }

    function afNowLocal() {
        const d = new Date();
        d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
        return d.toISOString().slice(0, 16);
    }

    function openDecisionBox(deadlineId, status, needsRef, needsReason) {
        afPendingDecision = { deadlineId, status, needsRef, needsReason };
        const editing = status === afCurrentConfStatus;

        document.getElementById('afDecisionFrom').textContent = editing ? @json(__('Edit')) : confLabel(afCurrentConfStatus);
        document.getElementById('afDecisionTo').textContent = confLabel(status);
        document.getElementById('afDecisionRefFields').hidden = !needsRef;
        document.getElementById('afDecisionReasonFields').hidden = !needsReason;
        document.getElementById('afDecisionRef').value = editing ? (afCurrentRef || '') : '';
        document.getElementById('afDecisionDate').value = (editing && afCurrentRefDate) ? afCurrentRefDate : afNowLocal();
        document.getElementById('afDecisionReason').value = '';
        document.getElementById('afDecisionBox').hidden = false;
        afDecisionValidate();
        document.getElementById(needsRef ? 'afDecisionRef' : 'afDecisionReason').focus();
    }

    function afDecisionValidate() {
        if (!afPendingDecision) return;
        const ok = (!afPendingDecision.needsRef
                || (document.getElementById('afDecisionRef').value.trim() && document.getElementById('afDecisionDate').value))
            && (!afPendingDecision.needsReason || document.getElementById('afDecisionReason').value.trim());
        document.getElementById('afDecisionSave').disabled = !ok;
    }

    function submitDecision() {
        const p = afPendingDecision;
        if (!p) return;
        processConfirmation(p.deadlineId, p.status, {
            reference: p.needsRef ? document.getElementById('afDecisionRef').value.trim() : null,
            reference_date: p.needsRef ? document.getElementById('afDecisionDate').value : null,
            change_reason: p.needsReason ? document.getElementById('afDecisionReason').value.trim() : null,
        });
    }

    function processConfirmation(deadlineId, status, form = null) {
        if (!form) {
            const needsRef = afDecidedStatuses.includes(status);
            const needsReason = afDecidedStatuses.includes(afCurrentConfStatus) && status !== afCurrentConfStatus;
            if (needsRef || needsReason) {
                openDecisionBox(deadlineId, status, needsRef, needsReason);
                return;
            }
        }

        let data = {
            status: status
        };
        if (form) {
            Object.entries(form).forEach(([k, v]) => { if (v) data[k] = v; });
        }

        $.ajax({
            url: `/patents/annual-fees-management/${deadlineId}/process-confirmation`,
            method: 'POST',
            data: data,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                showToast(response.success ? 'success' : 'error', response.message);
                if (response.success) setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                showToast('error', xhr.responseJSON?.message || 'Error processing confirmation');
            }
        });
    }

    // Paying the government office before the client paid us needs an explicit confirmation
    function askGovPaidAdvance() {
        document.getElementById('afGovAdvanceConfirm').hidden = false;
    }

    // Current answers to step 2 / 3 (null = not answered yet); changing an answer needs a reason
    const afWorkflowAnswers = {
        client_paid: @json($workflow['client_paid']),
        gov_paid: @json($workflow['gov_paid']),
    };
    const afStepLabels = {
        client_paid: @json(__('Did the client pay us?')),
        gov_paid: @json(__('Did we pay the government office?')),
    };
    let afPendingStep = null;

    function submitStepReason() {
        const reason = document.getElementById('afStepReasonInput').value.trim();
        if (!reason || !afPendingStep) return;
        setWorkflowStep(afPendingStep.step, afPendingStep.value, afPendingStep.acknowledged, reason);
    }

    function setWorkflowStep(step, value, acknowledged = false, changeReason = null) {
        const current = afWorkflowAnswers[step];
        if (current !== null && current !== !!value && !changeReason) {
            afPendingStep = { step, value, acknowledged };
            document.getElementById('afStepReasonWhat').textContent =
                afStepLabels[step] + ' ' + (current ? @json(__('Yes')) : @json(__('No'))) + ' → ' + (value ? @json(__('Yes')) : @json(__('No')));
            document.getElementById('afStepReasonInput').value = '';
            document.getElementById('afStepReasonSave').disabled = true;
            document.getElementById('afStepReasonBox').hidden = false;
            document.getElementById('afStepReasonInput').focus();
            return;
        }

        $.ajax({
            url: `{{ route('patent.annual-fees-management.payment-workflow', $deadline->id) }}`,
            method: 'POST',
            data: {
                step: step,
                value: value,
                acknowledged: acknowledged ? 1 : 0,
                change_reason: changeReason || ''
            },
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                showToast(response.success ? 'success' : 'error', response.message);
                if (response.success) setTimeout(() => location.reload(), 800);
            },
            error: function(xhr) {
                showToast('error', xhr.responseJSON?.message || 'Error saving');
            }
        });
    }

    function createTransaction(deadlineId) {
        if (!confirm('Create a transaction for this annual fee?')) return;

        $.ajax({
            url: `/patents/annual-fees-management/${deadlineId}/create-transaction`,
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                showToast(response.success ? 'success' : 'error', response.message);
                if (response.success && response.redirect_url) {
                    setTimeout(() => window.location.href = response.redirect_url, 1000);
                }
            },
            error: function(xhr) {
                showToast('error', xhr.responseJSON?.message || 'Error creating transaction');
            }
        });
    }

    function updateStatus(status) {
        if (!confirm(`Are you sure you want to mark this deadline as ${status}?`)) return;

        $.ajax({
            url: `/patents/annual-fees-management/{{ $deadline->id }}`,
            method: 'PUT',
            data: {
                status: status,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                showToast('success', 'Status updated successfully');
                setTimeout(() => location.reload(), 1000);
            },
            error: function(xhr) {
                showToast('error', xhr.responseJSON?.message || 'Error updating status');
            }
        });
    }

    function toggleCloseCase(deadlineId, isClosing) {
        let reason = '';

        if (isClosing) {
            reason = prompt('Optional: Enter a reason for closing this case (or leave blank):') || '';
        } else {
            if (!confirm('Are you sure you want to reopen this case?')) {
                // Reset the checkbox
                document.getElementById('closeCaseToggle').checked = true;
                return;
            }
        }

        $.ajax({
            url: `/patents/annual-fees-management/${deadlineId}/toggle-closed`,
            method: 'POST',
            data: {
                reason: reason
            },
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                showToast(response.success ? 'success' : 'error', response.message);
                if (response.success) {
                    setTimeout(() => location.reload(), 1000);
                }
            },
            error: function(xhr) {
                showToast('error', xhr.responseJSON?.message || 'Error updating case status');
                // Reset checkbox on error
                document.getElementById('closeCaseToggle').checked = !isClosing;
            }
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

    // Load Payment Probability Analysis
    $(document).ready(function() {
        @if($deadline->status !== 'paid')
        loadPaymentProbability();
        @endif
    });

    function loadPaymentProbability() {
        $.ajax({
            url: `/patents/annual-fees-management/{{ $deadline->id }}/probability`,
            method: 'GET',
            success: function(response) {
                if (response.success) {
                    displayProbability(response.data);
                } else {
                    $('#probabilityLoader').html('<p class="text-muted small mb-0">Unable to calculate probability</p>');
                }
            },
            error: function(xhr) {
                $('#probabilityLoader').html('<p class="text-muted small mb-0">Error loading analysis</p>');
            }
        });
    }

    function displayProbability(data) {
        // Hide loader, show content
        $('#probabilityLoader').hide();
        $('#probabilityContent').show();

        // Update probability gauge
        const probability = data.probability || 0;
        const rotation = -90 + (probability * 1.8); // -90 to 90 degrees
        $('#probabilityNeedle').css('transform', `rotate(${rotation}deg)`);

        // Update value and label
        $('#probabilityValue').text(probability).css('color', data.probability_color);
        $('#probabilityLabel')
            .text(data.probability_label)
            .css({
                'background': data.probability_color + '20',
                'color': data.probability_color
            });

        // Display factors
        let factorsHtml = '';
        if (data.factors) {
            Object.entries(data.factors).forEach(([key, factor]) => {
                const impactIcon = factor.impact === 'positive' ? '↑' : (factor.impact === 'negative' ? '↓' : '→');
                const impactColor = factor.impact === 'positive' ? '#10b981' : (factor.impact === 'negative' ? '#ef4444' : '#64748b');
                factorsHtml += `
                <div class="d-flex justify-content-between align-items-center py-1 border-bottom" style="border-color: rgba(0,0,0,0.1) !important;">
                    <div>
                        <span class="small">${factor.name}</span>
                        <span class="ms-1" style="color: ${impactColor}; font-size: 10px;">${impactIcon}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div style="width: 60px; height: 6px; background: rgba(0,0,0,0.1); border-radius: 3px; overflow: hidden;">
                            <div style="width: ${factor.score}%; height: 100%; background: ${impactColor}; border-radius: 3px;"></div>
                        </div>
                        <span class="small fw-bold" style="width: 35px; color: ${impactColor}">${factor.score}%</span>
                    </div>
                </div>
            `;
            });
        }
        $('#probabilityFactors').html(factorsHtml);

        // Expected payment date
        if (data.expected_payment_date) {
            const date = new Date(data.expected_payment_date);
            $('#expectedDate').text(date.toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric'
            }));
        }

        // Recommendation
        $('#recommendationText').html(data.recommendation || 'No recommendation available');

        // Action items
        if (data.action_items && data.action_items.length > 0) {
            $('#actionItems').show();
            let itemsHtml = '';
            data.action_items.forEach(item => {
                const priorityColor = item.priority === 'urgent' ? '#ef4444' : (item.priority === 'high' ? '#f59e0b' : '#10b981');
                itemsHtml += `
                <li class="mb-1">
                    <span class="badge me-1" style="background: ${priorityColor}20; color: ${priorityColor}; font-size: 9px;">${item.priority.toUpperCase()}</span>
                    ${item.action}
                </li>
            `;
            });
            $('#actionItemsList').html(itemsHtml);
        }

        // Trend indicator
        if (data.trend) {
            const trendHtml = `
            <div class="text-center mt-2">
                <small style="color: ${data.trend.color}">
                    <i class="fas fa-arrow-${data.trend.direction === 'up' ? 'up' : (data.trend.direction === 'down' ? 'down' : 'right')}"></i>
                    ${data.trend.label}
                </small>
            </div>
        `;
            $('#probabilityContent').append(trendHtml);
        }
    }
</script>
@endpush