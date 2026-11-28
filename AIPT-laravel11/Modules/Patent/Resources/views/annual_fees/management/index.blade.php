@extends('patent::layouts.master')

@section('title', __('Annual Fee Deadlines'))

@push('styles')
<style>
    :root {
        --af-bg: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
        --af-card: rgba(255, 255, 255, 0.05);
        --af-glass: rgba(255, 255, 255, 0.08);
        --af-accent: #00d4ff;
        --af-accent-2: #7c3aed;
        --af-success: #10b981;
        --af-warning: #f59e0b;
        --af-danger: #ef4444;
        --af-text: #e2e8f0;
        --af-text-muted: #94a3b8;
    }

    .af-list-page {
        background: var(--af-bg);
        min-height: 100vh;
        padding: 1.5rem;
        color: var(--af-text);
    }

    .af-list-page::before {
        content: '';
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: 
            radial-gradient(circle at 20% 80%, rgba(120, 0, 255, 0.15) 0%, transparent 50%),
            radial-gradient(circle at 80% 20%, rgba(0, 212, 255, 0.15) 0%, transparent 50%);
        pointer-events: none;
        z-index: 0;
    }

    .af-list-page > * { position: relative; z-index: 1; }

    .af-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .af-title {
        font-size: 1.75rem;
        font-weight: 800;
        background: linear-gradient(135deg, var(--af-accent), #f472b6);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .af-btn {
        padding: 0.6rem 1.25rem;
        border-radius: 10px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.85rem;
        text-decoration: none;
    }

    .af-btn-primary {
        background: linear-gradient(135deg, var(--af-accent), var(--af-accent-2));
        color: white;
    }

    .af-btn-glass {
        background: var(--af-glass);
        color: var(--af-text);
        border: 1px solid rgba(255,255,255,0.1);
    }

    .af-btn-glass:hover { background: rgba(255,255,255,0.15); color: var(--af-text); }

    .af-glass-card {
        background: var(--af-glass);
        backdrop-filter: blur(20px);
        border-radius: 20px;
        border: 1px solid rgba(255,255,255,0.1);
        overflow: hidden;
    }

    .af-table-wrapper {
        overflow-x: auto;
    }

    .af-table {
        width: 100%;
        border-collapse: collapse;
    }

    .af-table th {
        padding: 1rem 1.25rem;
        text-align: left;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--af-text-muted);
        border-bottom: 1px solid rgba(255,255,255,0.1);
        background: rgba(0,0,0,0.2);
    }

    .af-table td {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid rgba(255,255,255,0.05);
        vertical-align: middle;
    }

    .af-table tbody tr {
        transition: all 0.2s ease;
    }

    .af-table tbody tr:hover {
        background: rgba(255,255,255,0.05);
    }

    .af-ref-cell {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .af-priority-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .af-priority-dot.critical { background: var(--af-danger); box-shadow: 0 0 10px var(--af-danger); }
    .af-priority-dot.high { background: var(--af-warning); }
    .af-priority-dot.medium { background: var(--af-accent); }
    .af-priority-dot.low { background: var(--af-success); }

    .af-ref-info strong {
        display: block;
        font-weight: 600;
        color: var(--af-text);
    }

    .af-ref-info small {
        color: var(--af-text-muted);
        font-size: 0.8rem;
    }

    .af-country-cell {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .af-country-flag {
        width: 24px;
        height: 18px;
        border-radius: 3px;
        object-fit: cover;
    }

    .af-badge {
        padding: 0.35rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .af-badge.pending { background: rgba(245, 158, 11, 0.2); color: var(--af-warning); }
    .af-badge.paid { background: rgba(16, 185, 129, 0.2); color: var(--af-success); }
    .af-badge.paid_by_third_party { background: rgba(59, 130, 246, 0.2); color: #60a5fa; }
    .af-badge.overdue { background: rgba(239, 68, 68, 0.2); color: var(--af-danger); }
    .af-badge.waived { background: rgba(107, 114, 128, 0.2); color: #9ca3af; }

    /* Rows coloured by client confirmation stage (colours: AnnualFeeManagementService::paymentWorkflowStages) */
    .af-table tbody tr.af-stage-row td {
        background: var(--row-bg);
        color: var(--row-text);
        border-bottom: 1px solid rgba(0, 0, 0, 0.18);
    }
    .af-table tbody tr.af-stage-row td * { color: inherit !important; }
    .af-table tbody tr.af-stage-row:hover td { filter: brightness(0.92); }
    .af-cc-badge {
        padding: 0.35rem 0.6rem;
        border-radius: 8px;
        font-size: 0.72rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        max-width: 190px;
        line-height: 1.25;
        border: 1.5px solid currentColor;
    }

    .af-amount {
        font-weight: 700;
        color: var(--af-accent);
        font-size: 1rem;
    }

    .af-due-date {
        font-size: 0.85rem;
    }

    .af-due-date.urgent { color: var(--af-danger); font-weight: 600; }
    .af-due-date.soon { color: var(--af-warning); }

    .af-actions {
        display: flex;
        gap: 0.5rem;
    }

    .af-action-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        font-size: 0.8rem;
        text-decoration: none;
    }

    .af-action-btn.view { background: rgba(0, 212, 255, 0.15); color: var(--af-accent); }
    .af-action-btn.edit { background: rgba(124, 58, 237, 0.15); color: var(--af-accent-2); }
    .af-action-btn.pay { background: rgba(16, 185, 129, 0.15); color: var(--af-success); }
    .af-action-btn.delete { background: rgba(239, 68, 68, 0.15); color: var(--af-danger); }

    .af-action-btn:hover {
        transform: scale(1.1);
    }

    .af-filter-bar {
        background: var(--af-glass);
        backdrop-filter: blur(20px);
        border-radius: 16px;
        padding: 1rem 1.5rem;
        margin-bottom: 1.5rem;
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        align-items: center;
        border: 1px solid rgba(255,255,255,0.1);
    }

    .af-filter-select {
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 8px;
        padding: 0.5rem 1rem;
        color: var(--af-text);
        font-size: 0.85rem;
    }

    .af-filter-select:focus {
        outline: none;
        border-color: var(--af-accent);
    }

    .af-filter-select option {
        background: #1a1a2e;
    }
    .af-filter-select option.af-stage-option {
        background: var(--opt-bg);
        color: var(--opt-text);
    }
    .af-filter-select optgroup {
        background: #1a1a2e;
        color: #94a3b8;
        font-style: normal;
    }

    .af-search-input {
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 8px;
        padding: 0.5rem 1rem;
        color: var(--af-text);
        width: 250px;
    }

    .af-search-input:focus {
        outline: none;
        border-color: var(--af-accent);
    }

    .af-search-input::placeholder {
        color: var(--af-text-muted);
    }

    .af-pagination {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        padding: 1.5rem;
    }

    .af-pagination .page-link {
        background: var(--af-glass);
        border: 1px solid rgba(255,255,255,0.1);
        color: var(--af-text);
        border-radius: 8px;
        padding: 0.5rem 0.75rem;
    }

    .af-pagination .page-item.active .page-link {
        background: var(--af-accent);
        border-color: var(--af-accent);
        color: #000;
    }

    .af-empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: var(--af-text-muted);
    }

    .af-empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.3;
    }

    .af-bulk-select {
        width: 18px;
        height: 18px;
        accent-color: var(--af-accent);
    }

    .af-bulk-bar {
        background: linear-gradient(135deg, var(--af-accent), var(--af-accent-2));
        border-radius: 12px;
        padding: 0.75rem 1.5rem;
        margin-bottom: 1rem;
        display: none;
        justify-content: space-between;
        align-items: center;
        color: white;
    }

    .af-bulk-bar.show {
        display: flex;
    }

    @media (max-width: 768px) {
        .af-filter-bar { flex-direction: column; }
        .af-search-input { width: 100%; }
    }

    #yearGenModal .modal-content { background: #1b1838; color: var(--af-text); border: 1px solid rgba(255,255,255,0.12); border-radius: 16px; }
    #yearGenModal .modal-header, #yearGenModal .modal-footer { border-color: rgba(255,255,255,0.1); }
    #yearGenModal .form-control, #yearGenModal .form-select { background: rgba(255,255,255,0.06); color: var(--af-text); border-color: rgba(255,255,255,0.15); }
    #yearGenModal .form-select option { background: #1b1838; }
    #yearGenModal .form-text, #yearGenModal .yg-muted { color: var(--af-text-muted); }
    #yearGenModal .yg-stat { background: rgba(255,255,255,0.05); border-radius: 12px; padding: 0.75rem 1rem; text-align: center; }
    #yearGenModal .yg-stat b { display: block; font-size: 1.5rem; }
    #yearGenModal .yg-table { width: 100%; font-size: 0.82rem; }
    #yearGenModal .yg-table th, #yearGenModal .yg-table td { padding: 0.35rem 0.5rem; border-bottom: 1px solid rgba(255,255,255,0.07); }
    #yearGenModal .yg-table th { color: var(--af-text-muted); font-weight: 600; position: sticky; top: 0; background: #1b1838; }
    #yearGenModal .yg-scroll { max-height: 320px; overflow: auto; border-radius: 10px; border: 1px solid rgba(255,255,255,0.08); }
    #yearGenModal .yg-badge { padding: 0.1rem 0.45rem; border-radius: 6px; font-size: 0.72rem; font-weight: 600; }
    #yearGenModal .yg-badge.past { background: rgba(239,68,68,0.2); color: #fca5a5; }
    #yearGenModal .yg-badge.ok { background: rgba(16,185,129,0.2); color: #6ee7b7; }
    #yearGenModal .yg-badge.div { background: rgba(124,58,237,0.25); color: #c4b5fd; }
    #yearGenModal .progress { background: rgba(255,255,255,0.08); height: 10px; }
</style>
@endpush

@section('content')
<div class="af-list-page">
    <!-- Header -->
    <div class="af-header">
        <div>
            <h1 class="af-title"><i class="fas fa-list-alt me-2"></i>{{ __('Annual Fee Deadlines') }}</h1>
        </div>
        <div style="display: flex; gap: 0.75rem;">
            <a href="{{ route('patent.annual-fees-management.dashboard') }}" class="af-btn af-btn-glass">
                <i class="fas fa-tachometer-alt"></i> {{ __('Dashboard') }}
            </a>
            <button type="button" class="af-btn af-btn-glass" id="ygOpenBtn" onclick="ygOpen()">
                <i class="fas fa-layer-group"></i> {{ __('Generate :year annual fees', ['year' => now()->year]) }}
            </button>
            <a href="{{ route('patent.annual-fees-management.create') }}" class="af-btn af-btn-primary">
                <i class="fas fa-plus"></i> {{ __('Add Deadline') }}
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="af-filter-bar">
        <input type="text" class="af-search-input" placeholder="Search by reference, client..." id="searchInput">
        <select class="af-filter-select" id="filterStatus">
            <option value="">{{ __('All Status') }}</option>
            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
            <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
            <option value="paid_by_third_party" {{ request('status') == 'paid_by_third_party' ? 'selected' : '' }}>{{ __('Paid by a third Party') }}</option>
            <option value="overdue" {{ request('status') == 'overdue' ? 'selected' : '' }}>{{ __('Overdue') }}</option>
            <option value="waived" {{ request('status') == 'waived' ? 'selected' : '' }}>{{ __('Waived') }}</option>
        </select>
        @php
            $countryGroups = \Modules\Patent\Services\AnnualFeeManagementService::countryGroups();
            $groupedNames = collect($countryGroups)->flatMap(fn ($g) => $g[1])->unique()->all();
            $countriesByName = collect($countries ?? [])->keyBy('name');
        @endphp
        <select class="af-filter-select" id="filterCountry">
            <option value="">{{ __('All Countries') }}</option>
            @foreach($countryGroups as $groupKey => [$groupLabel, $groupNames])
            <optgroup label="{{ $groupLabel }}">
                <option value="group:{{ $groupKey }}" {{ request('country_group') === $groupKey ? 'selected' : '' }}>★ {{ __('All') }} {{ $groupLabel }}</option>
                @foreach($groupNames as $name)
                    @php $country = $countriesByName->get($name); @endphp
                    @if($country)
                    <option value="{{ $country->id }}" {{ request('country_id') == $country->id && ! request('country_group') ? 'selected' : '' }}>{{ $country->name }}</option>
                    @endif
                @endforeach
            </optgroup>
            @endforeach
            <optgroup label="{{ __('Other Countries') }}">
                @foreach(collect($countries ?? [])->reject(fn ($c) => in_array($c->name, $groupedNames, true)) as $country)
                    <option value="{{ $country->id }}" {{ request('country_id') == $country->id ? 'selected' : '' }}>{{ $country->name }}</option>
                @endforeach
            </optgroup>
        </select>
        
        <select class="af-filter-select" id="filterDueYear" title="{{ __('Filter by due date calendar year') }}">
            <option value="">{{ __('All Due Years') }}</option>
            @php
                $selectedDueYear = request('due_year') ?? (((int) request('fee_year')) > 25 ? request('fee_year') : null);
                $dueYearOptions = ($dueYears ?? collect())->isNotEmpty()
                    ? $dueYears
                    : collect(range((int) date('Y') - 5, (int) date('Y') + 5));
            @endphp
            @foreach($dueYearOptions as $y)
                <option value="{{ $y }}" {{ (string) $selectedDueYear === (string) $y ? 'selected' : '' }}>Due {{ $y }}</option>
            @endforeach
        </select>
        <select class="af-filter-select" id="filterAnnuityYear" title="Filter by patent annuity year (1–20)">
            <option value="">{{ __('All Annuity Years') }}</option>
            @php
                $selectedAnnuityYear = request('annuity_year') ?? (((int) request('fee_year')) <= 25 && request('fee_year') ? request('fee_year') : null);
            @endphp
            @foreach($annuityYears ?? [] as $y)
                <option value="{{ $y }}" {{ (string) $selectedAnnuityYear === (string) $y ? 'selected' : '' }}>Annuity Year {{ $y }}</option>
            @endforeach
        </select>
        <select class="af-filter-select" id="filterConfirmationStage" title="{{ __('Filter by client confirmation stage') }}">
            <option value="">{{ __('All Confirmation Stages') }}</option>
            @foreach($workflowStages as $stage => [$stageIcon, $stageLabel, $stageColor])
                <option value="{{ $stage }}" class="af-stage-option" style="--opt-bg: {{ $stageColor }}; --opt-text: {{ \Modules\Patent\Services\AnnualFeeManagementService::textColorOn($stageColor) }};"
                    {{ request('confirmation_stage') === $stage ? 'selected' : '' }}>{{ $stageLabel }}</option>
            @endforeach
        </select>

        <div style="margin-left: auto; display: flex; gap: 0.5rem;">

        <a href="{{ route('patent.annual-fees-management.exportDeadlines', request()->query()) }}" class="af-btn af-btn-glass">
    <i class="fas fa-file-excel"></i> {{ __('Export Excel') }}
</a>
            <button class="af-btn af-btn-glass" onclick="applyFilters()">
                <i class="fas fa-filter"></i> {{ __('Apply') }}
            </button>
            <button class="af-btn af-btn-glass" onclick="resetFilters()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <!-- Bulk Actions Bar -->
    <div class="af-bulk-bar" id="bulkBar">
        <span><strong id="selectedCount">0</strong> {{ __('items selected') }}</span>
        <div style="display: flex; gap: 0.5rem;">
            <button class="af-btn" style="background: white; color: #333;" onclick="bulkAction('confirm')">
                <i class="fas fa-check"></i> {{ __('Confirm') }}
            </button>
            <button class="af-btn" style="background: rgba(255,255,255,0.2); color: white;" onclick="bulkAction('remind')">
                <i class="fas fa-bell"></i> {{ __('Send Reminders') }}
            </button>
            <button class="af-btn" style="background: rgba(255,255,255,0.2); color: white;" onclick="clearSelection()">
                <i class="fas fa-times"></i> {{ __('Clear') }}
            </button>
        </div>
    </div>

    <!-- Table -->
    <div class="af-glass-card">
        <div class="af-table-wrapper">
            <table class="af-table">
                <thead>
                    <tr>
                        <th style="width: 40px;">
                            <input type="checkbox" class="af-bulk-select" id="selectAll" onchange="toggleSelectAll()">
                        </th>
                         <th>{{ __('Procedure') }}</th>
                        <th>{{ __('Reference') }}</th>
                        <th>{{ __('Client') }}</th>
                         <th>{{ __('Filing No') }}</th>
                         <th>{{ __('pct') }}</th>
                        <th>{{ __('Country') }}</th>
                      
                        <th>{{ __('Due Date') }}</th>
                        <th>{{ __('Fees') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Confirmation') }}</th>
                        <th style="width: 150px;">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($deadlines ?? [] as $deadline)
                    @php
                        $daysUntil = (int) \Carbon\Carbon::parse($deadline->due_date)->diffInDays(\Carbon\Carbon::today(), false) * -1;
                        $priority = $daysUntil < 0 ? 'critical' : ($daysUntil <= 7 ? 'critical' : ($daysUntil <= 30 ? 'high' : ($daysUntil <= 60 ? 'medium' : 'low')));
                        $dueClass = $daysUntil < 0 ? 'urgent' : ($daysUntil <= 30 ? 'soon' : '');
                    @endphp
                    @php $rowStageColor = $workflowStages[$deadline->workflow_stage][2]; @endphp
                    <tr class="af-stage-row" style="--row-bg: {{ $rowStageColor }}; --row-text: {{ \Modules\Patent\Services\AnnualFeeManagementService::textColorOn($rowStageColor) }};">
                      
             <td>
                            <input type="checkbox" class="af-bulk-select row-checkbox" value="{{ $deadline->id }}" onchange="updateBulkBar()">
                        </td>

                                            <td style="white-space: nowrap;">
    <span style="font-weight: 600;">
          {{ $deadline->fee_year }}nd Annuity -{{ \Carbon\Carbon::parse($deadline->due_date)->format('Y') }}
    </span>
</td>
       
                               <td>
                            <div class="af-ref-cell">
                                <div class="af-priority-dot {{ $priority }}"></div>
                                <div class="af-ref-info">
                                    <strong>{{ $deadline->aipt_ref ?? 'N/A' }}</strong>
                                 
                                </div>
                            </div>
                        </td>
                         <td>
                        
                            <div class="af-ref-cell">
               
                                <div class="af-ref-info">
                                    <strong>{{ $deadline->client_names ?? 'N/A' }}</strong>
                            
                                </div>
                            </div>
                        </td>
                 
                              <td>
                            <div class="af-country-cell">
                                <span>{{ $deadline->filing_no ?? 'Unknown' }}</span>
                            </div>
                        </td>       <td>
                            <div class="af-country-cell">
                                <span>{{ $deadline->pct_no ?? 'Unknown' }}</span>
                            </div>
                        </td>

                        <td>
                            <div class="af-country-cell">
                                <span>{{ $deadline->country_name ?? 'Unknown' }}</span>
                            </div>
                        </td>

            <td>
    <div class="af-due-date {{ $dueClass }}">
        @if($deadline->status === 'paid')
            <span style="color: #28a745; font-weight: 600;">
                {{ \Carbon\Carbon::parse($deadline->due_date)->format('M d, Y') }}
            </span>
        @else
            {{ \Carbon\Carbon::parse($deadline->due_date)->format('M d, Y') }}
            <br>
            <small>
                @if($daysUntil < 0)
                    <i class="fas fa-exclamation-circle"></i>
                    {{ abs($daysUntil) }} days overdue
                @elseif($daysUntil == 0)
                    <i class="fas fa-clock"></i>
                    Due today!
                @else
                    {{ $daysUntil }} days left
                @endif
            </small>
        @endif
    </div>
</td>
                        <td>
                            <div class="af-amount">${{ number_format($deadline->total_amount_due ?? 0, 2) }}</div>
                            <small style="color: var(--af-text-muted);">{{ $deadline->currency ?? 'USD' }}</small>
                        </td>
                        <td>
                            <span class="af-badge {{ $deadline->status }}">
                                @switch($deadline->status)
                                    @case('pending')
                                        <i class="fas fa-clock"></i>
                                        @break
                                    @case('paid')
                                        <i class="fas fa-check"></i>
                                        @break
                                    @case('paid_by_third_party')
                                        <i class="fas fa-handshake"></i>
                                        @break
                                    @case('overdue')
                                        <i class="fas fa-exclamation"></i>
                                        @break
                                    @default
                                        <i class="fas fa-minus"></i>
                                @endswitch
                                {{ \Modules\Patent\Services\AnnualFeeManagementService::statusLabels()[$deadline->status] ?? ucfirst(str_replace('_', ' ', $deadline->status)) }}
                            </span>
                        </td>
                        <td>
                            @php [$stageIcon, $stageLabel] = $workflowStages[$deadline->workflow_stage]; @endphp
                            <span class="af-cc-badge" title="{{ $stageLabel }}">
                                <i class="fas fa-{{ $stageIcon }}"></i>{{ $stageLabel }}
                            </span>
                        </td>
                        <td>
                            <div class="af-actions">
                                <a href="{{ route('patent.annual-fees-management.show', $deadline->id) }}" class="af-action-btn view" title="{{ __('View') }}">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('patent.annual-fees-management.edit', $deadline->id) }}" class="af-action-btn edit" title="{{ __('Edit') }}">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @if(!in_array($deadline->status, ['paid', 'paid_by_third_party'], true))
                                <button class="af-action-btn pay" title="{{ __('Record Payment') }}" data-id="{{ $deadline->id }}" onclick="openPaymentModal(this.dataset.id)">
                                    <i class="fas fa-credit-card"></i>
                                </button>
                                @endif
                                <button class="af-action-btn delete" title="{{ __('Delete') }}" data-id="{{ $deadline->id }}" onclick="confirmDelete(this.dataset.id)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9">
                            <div class="af-empty-state">
                                <i class="fas fa-calendar-times"></i>
                                <h4>{{ __('No Deadlines Found') }}</h4>
                                <p>Create your first annual fee deadline to get started.</p>
                                <a href="{{ route('patent.annual-fees-management.create') }}" class="af-btn af-btn-primary mt-3">
                                    <i class="fas fa-plus me-1"></i> {{ __('Add First Deadline') }}
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($deadlines, 'links'))
        <div class="af-pagination">
            {{ $deadlines->links() }}
        </div>
        @endif
    </div>
</div>

@php
    $ygCurrentYear = (int) now()->year;
    $ygRoutes = \Modules\Patent\Support\OfficialFeeDueDateCalculator::routeOptions();
    $ygI18n = [
        'reasons' => [
            'no_dates' => __('No filing / PCT / priority / grant date on the designation'),
            'no_rule' => __('No Official Fee Rule for this country'),
            'not_due_in_year' => __('No fee year falls due in this year'),
            'beyond_last_rule_year' => __('Past the last fee year that has an Official Fee Rule'),
            'already_exists' => __('Annual fee request already exists'),
            'other_fee_due_in_year' => __('Designation already has another annual fee due in this year'),
            'past_due' => __('Due date already passed (excluded by option)'),
            'calc_failed' => __('Due date could not be calculated'),
            'changed' => __('Data changed since the preview; re-run the preview'),
        ],
        'scanning' => __('Scanning designations…'),
        'creating' => __('Creating requests…'),
        'designations' => __('Designations scanned'),
        'toCreate' => __('Requests to create'),
        'pastDue' => __('Already past due'),
        'skipped' => __('Skipped'),
        'byCountry' => __('By country'),
        'officialTotals' => __('Official fees total'),
        'skipReasons' => __('Why designations were skipped'),
        'items' => __('Requests that will be created'),
        'showingFirst' => __('Showing the first :n rows. All rows will be created.'),
        'showingFirstCreated' => __('Showing the first :n of :total created requests.'),
        'nothing' => __('Nothing to create for this year with these options.'),
        'previewFirst' => __('Run the preview first.'),
        'optionsChanged' => __('The options changed after the preview. Run the preview again.'),
        'confirm' => __("Create :count annual fee request(s) due in :year?\n\n• Designations scanned: :scanned\n• Countries: :countries\n• Already past due: :past\n• Official fees: :totals\n• Service fee per request: :service\n\nEach fee is recalculated from its Official Fee Rule (route, country, fee year). Existing requests are skipped."),
        'typeYear' => __('This creates :count requests. Type the year :year to confirm:'),
        'typeYearWrong' => __('Year did not match. Nothing was created.'),
        'done' => __('Done: :created created, :skipped skipped, :errors error(s).'),
        'stopped' => __('Stopped after an error. :created request(s) were created so far. You can resume.'),
        'created' => __('Created'),
        'errors' => __('Errors'),
        'leaveWarning' => __('Annual fee requests are still being created. Leave anyway?'),
        'ref' => __('Reference'),
        'country' => __('Country'),
        'route' => __('Route'),
        'feeYear' => __('Fee Year'),
        'dueDate' => __('Due Date'),
        'officialFee' => __('Official fee'),
        'case' => __('Case'),
        'status' => __('Status'),
        'past' => __('Past due'),
        'upcoming' => __('Upcoming'),
        'divisional' => __('Divisional'),
        'reason' => __('Reason'),
        'count' => __('Count'),
        'filter' => __('Filter rows…'),
        'all' => __('All'),
    ];
@endphp

<div class="modal fade" id="yearGenModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="yearGenTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="yearGenTitle"><i class="fas fa-layer-group me-2"></i>{{ __('Bulk annual fee requests for a year') }}</h5>
                <button type="button" class="btn-close btn-close-white" id="ygCloseBtn" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small mb-3" style="background: rgba(0,212,255,0.08); color: var(--af-text); border-color: rgba(0,212,255,0.3);">
                    <i class="fas fa-info-circle me-1"></i>
                    {{ __('For every active patent designation (main and divisional), each fee year with an Official Fee Rule is calculated from the designation\'s own dates, route and applicant type. A request is created only when that due date falls in the chosen year and no request exists yet.') }}
                </div>

                <div class="row g-3 mb-3" id="ygOptions">
                    <div class="col-md-2">
                        <label class="form-label small" for="ygYear">{{ __('Due year') }}</label>
                        <select class="form-select form-select-sm" id="ygYear">
                            @for($y = $ygCurrentYear - 1; $y <= $ygCurrentYear + 2; $y++)
                                <option value="{{ $y }}" {{ $y === $ygCurrentYear ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small" for="ygCountry">{{ __('Country') }}</label>
                        <select class="form-select form-select-sm" id="ygCountry">
                            <option value="">{{ __('All Countries') }}</option>
                            @foreach($countries ?? [] as $country)
                                <option value="{{ $country->id }}">{{ $country->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="ygRoute">{{ __('Route') }}</label>
                        <select class="form-select form-select-sm" id="ygRoute">
                            <option value="">{{ __('All routes') }}</option>
                            @foreach($ygRoutes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="ygServiceFee">{{ __('Service fee per request') }}</label>
                        <input type="number" class="form-control form-control-sm" id="ygServiceFee" value="0" min="0" step="0.01">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="ygIncludePast" checked>
                            <label class="form-check-label small" for="ygIncludePast">{{ __('Include fees whose due date already passed') }}</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small" for="ygNotes">{{ __('Note added to every request (optional)') }}</label>
                        <input type="text" class="form-control form-control-sm" id="ygNotes" maxlength="500">
                    </div>
                </div>

                <div id="ygProgressWrap" class="mb-3" style="display:none;">
                    <div class="d-flex justify-content-between small mb-1">
                        <span id="ygProgressLabel"></span><span id="ygProgressCount"></span>
                    </div>
                    <div class="progress"><div class="progress-bar" id="ygProgressBar" role="progressbar" style="width:0%"></div></div>
                </div>

                <div id="ygMessage"></div>
                <div id="ygSummary"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="af-btn af-btn-glass" id="ygPreviewBtn" onclick="ygPreview()">
                    <i class="fas fa-search"></i> {{ __('Preview') }}
                </button>
                <button type="button" class="af-btn af-btn-primary" id="ygRunBtn" onclick="ygExecute()" disabled>
                    <i class="fas fa-play"></i> <span id="ygRunLabel">{{ __('Create requests') }}</span>
                </button>
                <a class="af-btn af-btn-glass" id="ygViewBtn" style="display:none;" href="#">
                    <i class="fas fa-list"></i> {{ __('View created requests') }}
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Server values for the year-generation script (JSON block, so the JS below stays plain JS) --}}
@php
    $ygConfigData = [
        'previewUrl' => route('patent.annual-fees-management.year-generation.preview'),
        'executeUrl' => route('patent.annual-fees-management.year-generation.execute'),
        'listUrl' => route('patent.annual-fees-management.index'),
        'showUrl' => route('patent.annual-fees-management.show', 0),
        'i18n' => $ygI18n,
        'labels' => ['createRequests' => __('Create requests'), 'resume' => __('Resume')],
    ];
@endphp
<script type="application/json" id="ygConfigData">@json($ygConfigData)</script>
<script>
const ygConfig = Object.assign(JSON.parse(document.getElementById('ygConfigData').textContent), {
    previewChunk: 300,
    executeChunk: 100,
    maxRows: 300,
});
const ygState = { plan: null, running: false, cursor: 0, result: null };

function ygT(key, params = {}) {
    let text = ygConfig.i18n[key] ?? key;
    Object.entries(params).forEach(([k, v]) => { text = text.split(':' + k).join(String(v)); });
    return text;
}

function ygEsc(value) {
    return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function ygOptions() {
    return {
        year: document.getElementById('ygYear').value,
        country_id: document.getElementById('ygCountry').value,
        route: document.getElementById('ygRoute').value,
        include_past_due: document.getElementById('ygIncludePast').checked ? 1 : 0,
    };
}

function ygOptionsKey(opts) {
    return JSON.stringify([opts.year, opts.country_id, opts.route, opts.include_past_due]);
}

function ygOpen() {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('yearGenModal')).show();
}

function ygSetBusy(busy) {
    ygState.running = busy;
    document.querySelectorAll('#ygOptions input, #ygOptions select').forEach(el => { el.disabled = busy; });
    document.getElementById('ygPreviewBtn').disabled = busy;
    document.getElementById('ygRunBtn').disabled = busy || !ygState.plan || ygState.plan.items.length === 0;
    document.getElementById('ygCloseBtn').disabled = busy;
}

function ygProgress(label, done, total) {
    document.getElementById('ygProgressWrap').style.display = '';
    document.getElementById('ygProgressLabel').textContent = label;
    document.getElementById('ygProgressCount').textContent = total ? `${done} / ${total}` : String(done);
    const pct = total ? Math.min(100, Math.round(done * 100 / total)) : 0;
    document.getElementById('ygProgressBar').style.width = pct + '%';
}

function ygMessage(html, type = 'info') {
    document.getElementById('ygMessage').innerHTML = html
        ? `<div class="alert alert-${type} py-2 small">${html}</div>`
        : '';
}

async function ygFetchJson(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            ...(options.headers || {}),
        },
    });
    let data = null;
    try { data = await response.json(); } catch (e) { data = null; }
    if (!response.ok || !data || data.success === false) {
        throw new Error((data && data.message) || `HTTP ${response.status}`);
    }
    return data;
}

function ygMergeCounts(target, source) {
    Object.entries(source || {}).forEach(([k, v]) => { target[k] = (target[k] || 0) + v; });
}

async function ygPreview() {
    const opts = ygOptions();
    ygState.plan = null;
    ygState.result = null;
    document.getElementById('ygSummary').innerHTML = '';
    document.getElementById('ygViewBtn').style.display = 'none';
    document.getElementById('ygRunLabel').textContent = ygConfig.labels.createRequests;
    ygMessage('');
    ygSetBusy(true);

    const plan = { key: ygOptionsKey(opts), opts, items: [], skipped: {}, samples: [], designations: 0, total: null };
    let afterId = 0;
    try {
        while (true) {
            const params = new URLSearchParams({ ...opts, after_id: afterId, limit: ygConfig.previewChunk });
            const data = await ygFetchJson(`${ygConfig.previewUrl}?${params}`);
            if (plan.total === null) plan.total = data.total_designations ?? 0;
            plan.items.push(...data.items);
            plan.samples.push(...(data.skipped_samples || []));
            ygMergeCounts(plan.skipped, data.skipped);
            plan.designations += data.designations;
            ygProgress(ygT('scanning'), plan.designations, plan.total);
            if (!data.has_more || data.last_id === null) break;
            afterId = data.last_id;
        }
        ygState.plan = plan;
        ygRenderPlan(plan);
    } catch (e) {
        ygMessage(ygEsc(e.message), 'danger');
    } finally {
        ygSetBusy(false);
    }
}

function ygTotalsByCurrency(items) {
    const totals = {};
    items.forEach(i => { totals[i.currency] = (totals[i.currency] || 0) + Number(i.official_fee || 0); });
    return Object.entries(totals).map(([c, v]) => `${v.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${c}`).join(' + ') || '0';
}

function ygCountBy(items, key) {
    const out = {};
    items.forEach(i => { out[i[key] ?? '—'] = (out[i[key] ?? '—'] || 0) + 1; });
    return Object.entries(out).sort((a, b) => b[1] - a[1]);
}

function ygReasonTable(counts) {
    const rows = Object.entries(counts).sort((a, b) => b[1] - a[1]);
    if (!rows.length) return '';
    return `<table class="yg-table"><thead><tr><th>${ygT('reason')}</th><th style="width:90px">${ygT('count')}</th></tr></thead><tbody>`
        + rows.map(([k, v]) => `<tr><td>${ygEsc(ygConfig.i18n.reasons[k] || k)}</td><td>${v}</td></tr>`).join('')
        + '</tbody></table>';
}

function ygItemRows(items) {
    return items.slice(0, ygConfig.maxRows).map(i => `
        <tr>
            <td>${ygEsc(i.aipt_ref || '#' + i.country_detail_id)} ${i.is_divisional ? `<span class="yg-badge div">${ygT('divisional')}</span>` : ''}<br><span class="yg-muted">${ygEsc(i.filing_no || '')}</span></td>
            <td>${ygEsc(i.country)}</td>
            <td>${ygEsc(i.route || '—')}</td>
            <td>${i.fee_year}</td>
            <td>${ygEsc(i.due_date)}${i.grace_period_end ? `<br><span class="yg-muted">grace ${ygEsc(i.grace_period_end)}</span>` : ''}</td>
            <td>${Number(i.official_fee).toFixed(2)} ${ygEsc(i.currency)}</td>
            <td>${ygEsc(i.case)}</td>
            <td>${i.past_due ? `<span class="yg-badge past">${ygT('past')}</span>` : `<span class="yg-badge ok">${ygT('upcoming')}</span>`}</td>
        </tr>`).join('');
}

function ygRenderPlan(plan) {
    const items = plan.items;
    const skippedTotal = Object.values(plan.skipped).reduce((s, v) => s + v, 0);
    const pastDue = items.filter(i => i.past_due).length;
    const byCountry = ygCountBy(items, 'country');

    if (!items.length) {
        ygMessage(ygEsc(ygT('nothing')), 'warning');
    } else if (pastDue) {
        ygMessage(`<i class="fas fa-exclamation-triangle me-1"></i>${ygEsc(ygT('pastDue'))}: <b>${pastDue}</b> / ${items.length}`, 'warning');
    }

    document.getElementById('ygSummary').innerHTML = `
        <div class="row g-2 mb-3">
            <div class="col-md-3"><div class="yg-stat"><b>${plan.designations}</b>${ygT('designations')}</div></div>
            <div class="col-md-3"><div class="yg-stat"><b style="color:#6ee7b7">${items.length}</b>${ygT('toCreate')}</div></div>
            <div class="col-md-3"><div class="yg-stat"><b style="color:#fca5a5">${pastDue}</b>${ygT('pastDue')}</div></div>
            <div class="col-md-3"><div class="yg-stat"><b>${skippedTotal}</b>${ygT('skipped')}</div></div>
        </div>
        <p class="small mb-3"><b>${ygT('officialTotals')}:</b> ${ygEsc(ygTotalsByCurrency(items))}</p>
        <div class="row g-3 mb-3">
            <div class="col-md-5">
                <h6 class="small fw-bold">${ygT('byCountry')}</h6>
                <div class="yg-scroll" style="max-height:220px"><table class="yg-table"><tbody>
                    ${byCountry.map(([c, n]) => `<tr><td>${ygEsc(c)}</td><td style="width:70px">${n}</td></tr>`).join('') || '<tr><td>—</td></tr>'}
                </tbody></table></div>
            </div>
            <div class="col-md-7">
                <h6 class="small fw-bold">${ygT('skipReasons')}</h6>
                <div class="yg-scroll" style="max-height:220px">${ygReasonTable(plan.skipped) || '<p class="small p-2 mb-0">—</p>'}</div>
            </div>
        </div>
        ${items.length ? `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="small fw-bold mb-0">${ygT('items')}</h6>
            <input type="search" class="form-control form-control-sm" style="max-width:240px" placeholder="${ygEsc(ygT('filter'))}" oninput="ygFilterRows(this.value)">
        </div>
        <div class="yg-scroll"><table class="yg-table">
            <thead><tr><th>${ygT('ref')}</th><th>${ygT('country')}</th><th>${ygT('route')}</th><th>${ygT('feeYear')}</th><th>${ygT('dueDate')}</th><th>${ygT('officialFee')}</th><th>${ygT('case')}</th><th>${ygT('status')}</th></tr></thead>
            <tbody id="ygItemsBody">${ygItemRows(items)}</tbody>
        </table></div>
        ${items.length > ygConfig.maxRows ? `<p class="small yg-muted mt-1">${ygEsc(ygT('showingFirst', { n: ygConfig.maxRows }))}</p>` : ''}` : ''}
    `;
    document.getElementById('ygRunBtn').disabled = items.length === 0;
    document.getElementById('ygRunLabel').textContent = `${ygConfig.labels.createRequests} (${items.length})`;
}

function ygFilterRows(term) {
    if (!ygState.plan) return;
    const q = term.trim().toLowerCase();
    const rows = q
        ? ygState.plan.items.filter(i => [i.aipt_ref, i.filing_no, i.country, i.route, i.due_date, i.case, String(i.fee_year)]
            .some(v => String(v ?? '').toLowerCase().includes(q)))
        : ygState.plan.items;
    document.getElementById('ygItemsBody').innerHTML = ygItemRows(rows);
}

function ygConfirmText(plan, serviceFee) {
    const countries = ygCountBy(plan.items, 'country').map(([c, n]) => `${c} (${n})`);
    return ygT('confirm', {
        count: plan.items.length,
        year: plan.opts.year,
        scanned: plan.designations,
        countries: countries.length > 6 ? countries.slice(0, 6).join(', ') + ` +${countries.length - 6}` : countries.join(', '),
        past: plan.items.filter(i => i.past_due).length,
        totals: ygTotalsByCurrency(plan.items),
        service: serviceFee.toFixed(2),
    });
}

async function ygExecute() {
    const plan = ygState.plan;
    if (!plan) { alert(ygT('previewFirst')); return; }
    if (ygOptionsKey(ygOptions()) !== plan.key) { alert(ygT('optionsChanged')); return; }
    if (!plan.items.length) { alert(ygT('nothing')); return; }

    const resuming = ygState.result && ygState.result.stopped;
    const serviceFee = Math.max(0, parseFloat(document.getElementById('ygServiceFee').value) || 0);
    if (!resuming) {
        if (!confirm(ygConfirmText(plan, serviceFee))) return;
        if (plan.items.length > 50) {
            const typed = prompt(ygT('typeYear', { count: plan.items.length, year: plan.opts.year }));
            if (typed === null) return;
            if (typed.trim() !== String(plan.opts.year)) { alert(ygT('typeYearWrong')); return; }
        }
        ygState.cursor = 0;
        ygState.result = { created: [], skipped: {}, samples: [], errors: [], designations: 0, stopped: false };
    }

    const result = ygState.result;
    result.stopped = false;
    ygMessage('');
    ygSetBusy(true);
    window.addEventListener('beforeunload', ygBeforeUnload);

    try {
        while (true) {
            const body = new URLSearchParams({
                ...plan.opts,
                after_id: ygState.cursor,
                limit: ygConfig.executeChunk,
                service_fee: serviceFee,
                notes: document.getElementById('ygNotes').value,
            });
            const data = await ygFetchJson(ygConfig.executeUrl, { method: 'POST', body });
            result.created.push(...data.created);
            result.errors.push(...data.errors);
            result.samples.push(...(data.skipped_samples || []));
            ygMergeCounts(result.skipped, data.skipped);
            result.designations += data.designations;
            ygProgress(ygT('creating'), result.designations, plan.total);
            if (!data.has_more || data.last_id === null) break;
            ygState.cursor = data.last_id;
        }
        ygRenderResult(result, false);
    } catch (e) {
        result.stopped = true;
        ygRenderResult(result, true, e.message);
    } finally {
        window.removeEventListener('beforeunload', ygBeforeUnload);
        ygSetBusy(false);
        if (!result.stopped) {
            document.getElementById('ygRunBtn').disabled = true;
        }
    }
}

function ygBeforeUnload(event) {
    if (!ygState.running) return undefined;
    event.preventDefault();
    event.returnValue = ygT('leaveWarning');
    return event.returnValue;
}

function ygRenderResult(result, stopped, errorMessage = '') {
    const skippedTotal = Object.values(result.skipped).reduce((s, v) => s + v, 0);
    if (stopped) {
        ygMessage(`${ygEsc(ygT('stopped', { created: result.created.length }))}<br><small>${ygEsc(errorMessage)}</small>`, 'danger');
        document.getElementById('ygRunLabel').textContent = ygConfig.labels.resume;
    } else {
        ygMessage(ygEsc(ygT('done', { created: result.created.length, skipped: skippedTotal, errors: result.errors.length })),
            result.errors.length ? 'warning' : 'success');
    }

    const year = ygState.plan.opts.year;
    const view = document.getElementById('ygViewBtn');
    view.href = `${ygConfig.listUrl}?due_year=${encodeURIComponent(year)}`;
    view.style.display = result.created.length ? '' : 'none';

    const createdRows = result.created.slice(0, ygConfig.maxRows).map(c => `
        <tr><td><a href="${ygConfig.showUrl.replace(/0$/, c.id)}" target="_blank" style="color:var(--af-accent)">#${c.id}</a></td>
        <td>${ygEsc(c.aipt_ref || '#' + c.country_detail_id)}</td><td>${ygEsc(c.country)}</td><td>${c.fee_year}</td>
        <td>${ygEsc(c.due_date)}</td><td>${Number(c.total).toFixed(2)} ${ygEsc(c.currency)}</td></tr>`).join('');
    const errorRows = result.errors.map(e => `<tr><td>${ygEsc(e.aipt_ref || '#' + e.country_detail_id)}</td><td>${e.fee_year}</td><td>${ygEsc(e.message)}</td></tr>`).join('');

    document.getElementById('ygSummary').innerHTML = `
        <div class="row g-2 mb-3">
            <div class="col-md-4"><div class="yg-stat"><b style="color:#6ee7b7">${result.created.length}</b>${ygT('created')}</div></div>
            <div class="col-md-4"><div class="yg-stat"><b>${skippedTotal}</b>${ygT('skipped')}</div></div>
            <div class="col-md-4"><div class="yg-stat"><b style="color:#fca5a5">${result.errors.length}</b>${ygT('errors')}</div></div>
        </div>
        <h6 class="small fw-bold">${ygT('skipReasons')}</h6>
        <div class="yg-scroll mb-3" style="max-height:200px">${ygReasonTable(result.skipped) || '<p class="small p-2 mb-0">—</p>'}</div>
        ${errorRows ? `<h6 class="small fw-bold text-danger">${ygT('errors')}</h6><div class="yg-scroll mb-3"><table class="yg-table"><tbody>${errorRows}</tbody></table></div>` : ''}
        ${createdRows ? `<h6 class="small fw-bold">${ygT('created')}</h6><div class="yg-scroll"><table class="yg-table">
            <thead><tr><th>#</th><th>${ygT('ref')}</th><th>${ygT('country')}</th><th>${ygT('feeYear')}</th><th>${ygT('dueDate')}</th><th>Total</th></tr></thead>
            <tbody>${createdRows}</tbody></table></div>
            ${result.created.length > ygConfig.maxRows ? `<p class="small yg-muted mt-1">${ygEsc(ygT('showingFirstCreated', { n: ygConfig.maxRows, total: result.created.length }))}</p>` : ''}` : ''}
    `;
}

document.getElementById('yearGenModal').addEventListener('hide.bs.modal', function (event) {
    if (ygState.running) event.preventDefault();
});
document.getElementById('yearGenModal').addEventListener('hidden.bs.modal', function () {
    if (ygState.result && ygState.result.created.length && !ygState.result.stopped) {
        window.location.reload();
    }
});
</script>

<script>
function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    document.querySelectorAll('.row-checkbox').forEach(cb => {
        cb.checked = selectAll.checked;
    });
    updateBulkBar();
}

function updateBulkBar() {
    const checked = document.querySelectorAll('.row-checkbox:checked').length;
    document.getElementById('selectedCount').textContent = checked;
    document.getElementById('bulkBar').classList.toggle('show', checked > 0);
}

function clearSelection() {
    document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('selectAll').checked = false;
    updateBulkBar();
}

function applyFilters() {
    const search = document.getElementById('searchInput').value;
    const status = document.getElementById('filterStatus').value;
    const country = document.getElementById('filterCountry').value;
    const dueYear = document.getElementById('filterDueYear').value;
    const annuityYear = document.getElementById('filterAnnuityYear').value;
    const confirmationStage = document.getElementById('filterConfirmationStage').value;

    let url = new URL(window.location.href);
    if (search) url.searchParams.set('search', search);
    else url.searchParams.delete('search');
    if (status) url.searchParams.set('status', status);
    else url.searchParams.delete('status');
    url.searchParams.delete('country_id');
    url.searchParams.delete('country_group');
    if (country.startsWith('group:')) url.searchParams.set('country_group', country.slice(6)); // a whole country group
    else if (country) url.searchParams.set('country_id', country);
    if (dueYear) url.searchParams.set('due_year', dueYear);
    else url.searchParams.delete('due_year');
    if (annuityYear) url.searchParams.set('annuity_year', annuityYear);
    else url.searchParams.delete('annuity_year');
    if (confirmationStage) url.searchParams.set('confirmation_stage', confirmationStage);
    else url.searchParams.delete('confirmation_stage');
    url.searchParams.delete('fee_year');
    url.searchParams.delete('page');
    
    window.location.href = url.toString();
}

function resetFilters() {
    window.location.href = '{{ route("patent.annual-fees-management.index") }}';
}

function bulkAction(action) {
    const ids = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
    if (ids.length === 0) return;
    
    alert(`Performing ${action} on ${ids.length} items`);
}

function openPaymentModal(id) {
    window.location.href = '{{ route("patent.annual-fees-management.show", "__ID__") }}'.replace('__ID__', id) + '#payment';
}

function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this deadline?')) {
        // Submit delete form
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("patent.annual-fees-management.destroy", "__ID__") }}'.replace('__ID__', id);
        form.innerHTML = '@csrf @method("DELETE")';
        document.body.appendChild(form);
        form.submit();
    }
}

// Search on Enter
document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') applyFilters();
});
</script>
@endsection
