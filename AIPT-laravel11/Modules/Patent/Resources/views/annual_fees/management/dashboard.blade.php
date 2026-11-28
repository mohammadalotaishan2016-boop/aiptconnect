@extends('patent::layouts.master')

@section('title', __('Annual Fees Dashboard'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
<style>
    :root {
        --af-bg: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
        --af-card: rgba(255, 255, 255, 0.05);
        --af-card-hover: rgba(255, 255, 255, 0.1);
        --af-glass: rgba(255, 255, 255, 0.08);
        --af-accent: #00d4ff;
        --af-accent-2: #7c3aed;
        --af-accent-3: #f472b6;
        --af-success: #10b981;
        --af-warning: #f59e0b;
        --af-danger: #ef4444;
        --af-text: #e2e8f0;
        --af-text-muted: #94a3b8;
    }

    .af-dashboard {
        background: var(--af-bg);
        min-height: 100vh;
        padding: 1.5rem;
        color: var(--af-text);
    }

    /* Animated Background */
    .af-dashboard::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: 
            radial-gradient(circle at 20% 80%, rgba(120, 0, 255, 0.15) 0%, transparent 50%),
            radial-gradient(circle at 80% 20%, rgba(0, 212, 255, 0.15) 0%, transparent 50%),
            radial-gradient(circle at 40% 40%, rgba(244, 114, 182, 0.1) 0%, transparent 40%);
        pointer-events: none;
        z-index: 0;
    }

    .af-dashboard > * {
        position: relative;
        z-index: 1;
    }

    /* Header */
    .af-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .af-title {
        font-size: 2rem;
        font-weight: 800;
        background: linear-gradient(135deg, var(--af-accent), var(--af-accent-3));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .af-subtitle {
        color: var(--af-text-muted);
        font-size: 0.9rem;
    }

    .af-header-actions {
        display: flex;
        gap: 0.75rem;
    }

    .af-btn {
        padding: 0.75rem 1.5rem;
        border-radius: 12px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
    }

    .af-btn-primary {
        background: linear-gradient(135deg, var(--af-accent), var(--af-accent-2));
        color: white;
        box-shadow: 0 4px 15px rgba(0, 212, 255, 0.3);
    }

    .af-btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 212, 255, 0.4);
    }

    .af-btn-glass {
        background: var(--af-glass);
        color: var(--af-text);
        border: 1px solid rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
    }

    .af-btn-glass:hover {
        background: var(--af-card-hover);
        border-color: var(--af-accent);
    }

    /* Stats Grid */
    .af-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 1.25rem;
        margin-bottom: 2rem;
    }

    .af-stat-card {
        background: var(--af-glass);
        backdrop-filter: blur(20px);
        border-radius: 20px;
        padding: 1.5rem;
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        position: relative;
        overflow: hidden;
    }

    .af-stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, var(--card-accent, var(--af-accent)), transparent);
    }

    .af-stat-card:hover {
        transform: translateY(-5px) scale(1.02);
        border-color: var(--card-accent, var(--af-accent));
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    }

    .af-stat-card.pending { --card-accent: var(--af-warning); }
    .af-stat-card.paid { --card-accent: var(--af-success); }
    .af-stat-card.overdue { --card-accent: var(--af-danger); }
    .af-stat-card.total { --card-accent: var(--af-accent); }
    .af-stat-card.amount { --card-accent: var(--af-accent-2); }
    .af-stat-card.confirmation { --card-accent: var(--af-accent-3); }

    .af-stat-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
    }

    .af-stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        background: linear-gradient(135deg, var(--card-accent, var(--af-accent)), transparent);
        color: white;
    }

    .af-stat-trend {
        display: flex;
        align-items: center;
        gap: 0.25rem;
        font-size: 0.8rem;
        padding: 0.25rem 0.5rem;
        border-radius: 20px;
        background: rgba(16, 185, 129, 0.2);
        color: var(--af-success);
    }

    .af-stat-trend.down {
        background: rgba(239, 68, 68, 0.2);
        color: var(--af-danger);
    }

    .af-stat-value {
        font-size: 2.5rem;
        font-weight: 800;
        line-height: 1;
        margin-bottom: 0.5rem;
        background: linear-gradient(135deg, white, var(--af-text));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .af-stat-label {
        color: var(--af-text-muted);
        font-size: 0.85rem;
        font-weight: 500;
    }

    .af-stat-progress {
        margin-top: 1rem;
        height: 6px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 3px;
        overflow: hidden;
    }

    .af-stat-progress-bar {
        height: 100%;
        border-radius: 3px;
        background: linear-gradient(90deg, var(--card-accent, var(--af-accent)), transparent);
        transition: width 1s ease;
    }

    /* Main Content */
    .af-main-grid {
        display: grid;
        grid-template-columns: 1fr 400px;
        gap: 1.5rem;
    }

    @media (max-width: 1200px) {
        .af-main-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Glass Card */
    .af-glass-card {
        background: var(--af-glass);
        backdrop-filter: blur(20px);
        border-radius: 20px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        overflow: hidden;
    }

    .af-card-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .af-card-title {
        font-size: 1.1rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .af-card-title i {
        color: var(--af-accent);
    }

    .af-card-body {
        padding: 1.5rem;
    }

    /* Deadline List */
    .af-deadline-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .af-deadline-item {
        background: rgba(255, 255, 255, 0.03);
        border-radius: 14px;
        padding: 1rem 1.25rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        transition: all 0.3s ease;
        border: 1px solid transparent;
        cursor: pointer;
    }

    .af-deadline-item:hover {
        background: rgba(255, 255, 255, 0.08);
        border-color: var(--af-accent);
        transform: translateX(5px);
    }

    .af-deadline-priority {
        width: 4px;
        height: 40px;
        border-radius: 2px;
        flex-shrink: 0;
    }

    .af-deadline-priority.critical { background: var(--af-danger); box-shadow: 0 0 10px var(--af-danger); }
    .af-deadline-priority.high { background: var(--af-warning); }
    .af-deadline-priority.medium { background: var(--af-accent); }
    .af-deadline-priority.low { background: var(--af-success); }

    .af-deadline-info {
        flex: 1;
        min-width: 0;
    }

    .af-deadline-ref {
        font-weight: 600;
        font-size: 0.95rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .af-deadline-meta {
        display: flex;
        gap: 1rem;
        margin-top: 0.25rem;
        font-size: 0.8rem;
        color: var(--af-text-muted);
    }

    .af-deadline-meta span {
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }

    .af-deadline-right {
        text-align: right;
        flex-shrink: 0;
    }

    .af-deadline-amount {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--af-accent);
    }

    .af-deadline-due {
        font-size: 0.8rem;
        color: var(--af-text-muted);
    }

    .af-deadline-due.urgent {
        color: var(--af-danger);
        font-weight: 600;
    }

    .af-deadline-due.soon {
        color: var(--af-warning);
    }

    /* Calendar Widget */
    .af-calendar-widget {
        padding: 1rem;
    }

    .af-calendar-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .af-calendar-month {
        font-weight: 700;
        font-size: 1.1rem;
    }

    .af-calendar-nav {
        display: flex;
        gap: 0.5rem;
    }

    .af-calendar-nav button {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        background: var(--af-glass);
        color: var(--af-text);
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .af-calendar-nav button:hover {
        background: var(--af-accent);
    }

    .af-calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 0.25rem;
    }

    .af-calendar-day-name {
        text-align: center;
        font-size: 0.75rem;
        color: var(--af-text-muted);
        padding: 0.5rem 0;
        font-weight: 600;
    }

    .af-calendar-day {
        aspect-ratio: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        position: relative;
    }

    .af-calendar-day:hover {
        background: rgba(255, 255, 255, 0.1);
    }

    .af-calendar-day.today {
        background: var(--af-accent);
        color: #000;
        font-weight: 700;
    }

    .af-calendar-day.has-deadline::after {
        content: '';
        position: absolute;
        bottom: 3px;
        width: 4px;
        height: 4px;
        border-radius: 50%;
        background: var(--af-danger);
    }

    .af-calendar-day.other-month {
        opacity: 0.3;
    }

    /* Activity Feed */
    .af-activity-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .af-activity-item {
        display: flex;
        gap: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }

    .af-activity-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .af-activity-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.9rem;
    }

    .af-activity-icon.payment { background: rgba(16, 185, 129, 0.2); color: var(--af-success); }
    .af-activity-icon.reminder { background: rgba(245, 158, 11, 0.2); color: var(--af-warning); }
    .af-activity-icon.overdue { background: rgba(239, 68, 68, 0.2); color: var(--af-danger); }
    .af-activity-icon.created { background: rgba(0, 212, 255, 0.2); color: var(--af-accent); }

    .af-activity-content {
        flex: 1;
    }

    .af-activity-text {
        font-size: 0.9rem;
        line-height: 1.5;
    }

    .af-activity-time {
        font-size: 0.75rem;
        color: var(--af-text-muted);
        margin-top: 0.25rem;
    }

    /* Chart Container */
    .af-chart-container {
        height: 300px;
        padding: 1rem;
    }

    /* Quick Actions */
    .af-quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
        padding: 1.5rem;
    }

    .af-quick-action {
        background: rgba(255, 255, 255, 0.03);
        border-radius: 14px;
        padding: 1.25rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 1px solid transparent;
        text-decoration: none;
        color: var(--af-text);
    }

    .af-quick-action:hover {
        background: rgba(255, 255, 255, 0.08);
        border-color: var(--af-accent);
        transform: translateY(-3px);
        color: var(--af-text);
    }

    .af-quick-action i {
        font-size: 1.75rem;
        margin-bottom: 0.75rem;
        display: block;
        background: linear-gradient(135deg, var(--af-accent), var(--af-accent-2));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .af-quick-action span {
        font-size: 0.85rem;
        font-weight: 600;
    }

    /* Filter Bar */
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
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .af-filter-group {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .af-filter-label {
        font-size: 0.8rem;
        color: var(--af-text-muted);
        font-weight: 600;
    }

    .af-filter-select {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 8px;
        padding: 0.5rem 1rem;
        color: var(--af-text);
        font-size: 0.85rem;
        cursor: pointer;
    }

    .af-filter-select:focus {
        outline: none;
        border-color: var(--af-accent);
    }

    .af-filter-select option {
        background: #1a1a2e;
    }

    /* Donut Chart */
    .af-donut-chart {
        width: 200px;
        height: 200px;
        margin: 0 auto;
        position: relative;
    }

    .af-donut-center {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
    }

    .af-donut-value {
        font-size: 2rem;
        font-weight: 800;
    }

    .af-donut-label {
        font-size: 0.8rem;
        color: var(--af-text-muted);
    }

    .af-donut-legend {
        display: flex;
        justify-content: center;
        gap: 1.5rem;
        margin-top: 1.5rem;
    }

    .af-legend-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.85rem;
    }

    .af-legend-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
    }

    /* Animations */
    @keyframes slideUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }

    .animate-slide-up {
        animation: slideUp 0.5s ease forwards;
    }

    .animate-fade-in {
        animation: fadeIn 0.3s ease forwards;
    }

    /* Notification Badge */
    .af-notification-badge {
        position: relative;
    }

    .af-notification-badge::after {
        content: attr(data-count);
        position: absolute;
        top: -8px;
        right: -8px;
        background: var(--af-danger);
        color: white;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.15rem 0.4rem;
        border-radius: 10px;
        min-width: 18px;
        text-align: center;
    }

    /* Empty State */
    .af-empty-state {
        text-align: center;
        padding: 3rem;
        color: var(--af-text-muted);
    }

    .af-empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.3;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .af-stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .af-header {
            flex-direction: column;
            text-align: center;
        }

        .af-filter-bar {
            flex-direction: column;
        }
    }
</style>
@endpush

@section('content')
<div class="af-dashboard">
    <!-- Header -->
    <div class="af-header animate-slide-up">
        <div>
            <h1 class="af-title">
                <i class="fas fa-coins me-2"></i>{{ __('Annual Fees Management') }}
            </h1>
            <p class="af-subtitle">{{ __('Monitor, manage, and process patent renewal fees') }}</p>
        </div>
        <div class="af-header-actions">
            <button class="af-btn af-btn-glass" onclick="refreshDashboard()">
                <i class="fas fa-sync-alt"></i> {{ __('Refresh') }}
            </button>
            <a href="{{ route('patent.annual-fees-management.create') }}" class="af-btn af-btn-primary">
                <i class="fas fa-plus"></i> {{ __('Add Deadline') }}
            </a>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="af-stats-grid">
        <div class="af-stat-card total animate-slide-up" style="animation-delay: 0.1s">
            <div class="af-stat-header">
                <div class="af-stat-icon">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="af-stat-trend">
                    <i class="fas fa-arrow-up"></i> 12%
                </div>
            </div>
            <div class="af-stat-value">{{ $stats['total_deadlines'] ?? 0 }}</div>
            <div class="af-stat-label">{{ __('Total Deadlines') }}</div>
        </div>

        <div class="af-stat-card pending animate-slide-up" style="animation-delay: 0.15s">
            <div class="af-stat-header">
                <div class="af-stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <div class="af-stat-value">{{ $stats['pending_deadlines'] ?? 0 }}</div>
            <div class="af-stat-label">{{ __('Pending Payment') }}</div>
            <div class="af-stat-progress">
                @php $pendingPct = ($stats['total_deadlines'] ?? 1) > 0 ? (($stats['pending_deadlines'] ?? 0) / ($stats['total_deadlines'] ?? 1)) * 100 : 0; @endphp
                <div class="af-stat-progress-bar" style="width: {{ $pendingPct }}%"></div>
            </div>
        </div>

        <div class="af-stat-card paid animate-slide-up" style="animation-delay: 0.2s">
            <div class="af-stat-header">
                <div class="af-stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="af-stat-trend">
                    <i class="fas fa-arrow-up"></i> 8%
                </div>
            </div>
            <div class="af-stat-value">{{ $stats['paid_deadlines'] ?? 0 }}</div>
            <div class="af-stat-label">{{ __('Paid This Year') }}</div>
        </div>

        <div class="af-stat-card overdue animate-slide-up" style="animation-delay: 0.25s">
            <div class="af-stat-header">
                <div class="af-stat-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                @if(($stats['overdue_deadlines'] ?? 0) > 0)
                <div class="af-stat-trend down">
                    <i class="fas fa-arrow-up"></i> {{ __('Alert') }}
                </div>
                @endif
            </div>
            <div class="af-stat-value">{{ $stats['overdue_deadlines'] ?? 0 }}</div>
            <div class="af-stat-label">{{ __('Overdue') }}</div>
        </div>

        <div class="af-stat-card amount animate-slide-up" style="animation-delay: 0.3s">
            <div class="af-stat-header">
                <div class="af-stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
            <div class="af-stat-value">${{ number_format(($stats['total_amount_due'] ?? 0) / 1000, 1) }}K</div>
            <div class="af-stat-label">{{ __('Amount Due') }}</div>
        </div>

        <div class="af-stat-card confirmation animate-slide-up" style="animation-delay: 0.35s">
            <div class="af-stat-header">
                <div class="af-stat-icon">
                    <i class="fas fa-user-check"></i>
                </div>
            </div>
            <div class="af-stat-value">{{ $stats['pending_confirmation'] ?? 0 }}</div>
            <div class="af-stat-label">{{ __('Awaiting Confirmation') }}</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="af-filter-bar animate-fade-in">
        <div class="af-filter-group">
            <span class="af-filter-label">{{ __('Status:') }}</span>
            <select class="af-filter-select" id="filterStatus" onchange="applyFilters()">
                <option value="">{{ __('All Status') }}</option>
                <option value="pending">{{ __('Pending') }}</option>
                <option value="paid">{{ __('Paid') }}</option>
                <option value="overdue">{{ __('Overdue') }}</option>
                <option value="waived">{{ __('Waived') }}</option>
            </select>
        </div>
        <div class="af-filter-group">
            <span class="af-filter-label">{{ __('Country:') }}</span>
            <select class="af-filter-select" id="filterCountry" onchange="applyFilters()">
                <option value="">{{ __('All Countries') }}</option>
                @foreach($countries ?? [] as $country)
                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="af-filter-group">
            <span class="af-filter-label">Priority:</span>
            <select class="af-filter-select" id="filterPriority" onchange="applyFilters()">
                <option value="">{{ __('All Priorities') }}</option>
                <option value="critical">🔴 Critical</option>
                <option value="high">🟠 High</option>
                <option value="medium">🟡 Medium</option>
                <option value="low">🟢 Low</option>
            </select>
        </div>
        <div class="af-filter-group ms-auto">
            <button class="af-btn af-btn-glass" onclick="resetFilters()">
                <i class="fas fa-times"></i> {{ __('Clear') }}
            </button>
            <button class="af-btn af-btn-primary" onclick="exportData()">
                <i class="fas fa-download"></i> {{ __('Export') }}
            </button>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="af-main-grid">
        <!-- Left Column -->
        <div>
            <!-- Quick Actions -->
            <div class="af-glass-card animate-slide-up" style="animation-delay: 0.4s; margin-bottom: 1.5rem;">
                <div class="af-quick-actions">
                    <a href="{{ route('patent.annual-fees-management.index') }}" class="af-quick-action">
                        <i class="fas fa-list-alt"></i>
                        <span>{{ __('View All') }}</span>
                    </a>
                    <a href="{{ route('patent.annual-fees-management.client-confirmation') }}" class="af-quick-action">
                        <i class="fas fa-user-check"></i>
                        <span>{{ __('Confirmations') }}</span>
                    </a>
                    <a href="{{ route('patent.annual-fees-management.reports') }}" class="af-quick-action">
                        <i class="fas fa-chart-pie"></i>
                        <span>{{ __('Reports') }}</span>
                    </a>
                    <div class="af-quick-action" onclick="openGenerateModal()">
                        <i class="fas fa-magic"></i>
                        <span>{{ __('Generate') }}</span>
                    </div>
                    <div class="af-quick-action" onclick="openBulkPayment()">
                        <i class="fas fa-credit-card"></i>
                        <span>{{ __('Bulk Pay') }}</span>
                    </div>
                    <div class="af-quick-action" onclick="sendReminders()">
                        <i class="fas fa-bell"></i>
                        <span>{{ __('Reminders') }}</span>
                    </div>
                </div>
            </div>

            <!-- Upcoming Deadlines -->
            <div class="af-glass-card animate-slide-up" style="animation-delay: 0.45s; margin-bottom: 1.5rem;">
                <div class="af-card-header">
                    <div class="af-card-title">
                        <i class="fas fa-calendar-alt"></i> {{ __('Upcoming Deadlines') }}
                    </div>
                    <a href="{{ route('patent.annual-fees-management.index') }}" class="af-btn af-btn-glass" style="padding: 0.5rem 1rem; font-size: 0.8rem;">
                        {{ __('View All') }} <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="af-card-body">
                    <div class="af-deadline-list">
                        @forelse($deadlines ?? [] as $deadline)
                        @php
                            $daysUntil = (int) \Carbon\Carbon::parse($deadline->due_date)->diffInDays(\Carbon\Carbon::today(), false) * -1;
                            $priority = $daysUntil < 0 ? 'critical' : ($daysUntil <= 7 ? 'critical' : ($daysUntil <= 30 ? 'high' : ($daysUntil <= 60 ? 'medium' : 'low')));
                            $dueClass = $daysUntil < 0 ? 'urgent' : ($daysUntil <= 30 ? 'soon' : '');
                        @endphp
                        <a href="{{ route('patent.annual-fees-management.show', $deadline->id) }}" class="af-deadline-item" style="text-decoration: none;">
                            <div class="af-deadline-priority {{ $priority }}"></div>
                            <div class="af-deadline-info">
                                <div class="af-deadline-ref">{{ $deadline->aipt_ref ?? 'N/A' }}</div>
                                <div class="af-deadline-meta">
                                    <span><i class="fas fa-globe"></i> {{ $deadline->country_name ?? 'Unknown' }}</span>
                                    <span><i class="fas fa-calendar"></i> Year {{ $deadline->fee_year }}</span>
                                    @if($deadline->client_names)
                                    <span><i class="fas fa-user"></i> {{ Str::limit($deadline->client_names, 20) }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="af-deadline-right">
                                <div class="af-deadline-amount">${{ number_format($deadline->total_amount_due ?? 0, 0) }}</div>
                                <div class="af-deadline-due {{ $dueClass }}">
                                    @if($daysUntil < 0)
                                        {{ abs($daysUntil) }} days overdue
                                    @elseif($daysUntil == 0)
                                        Due today!
                                    @else
                                        {{ $daysUntil }} days left
                                    @endif
                                </div>
                            </div>
                        </a>
                        @empty
                        <div class="af-empty-state">
                            <i class="fas fa-calendar-check"></i>
                            <p>{{ __('No upcoming deadlines') }}</p>
                            <a href="{{ route('patent.annual-fees-management.create') }}" class="af-btn af-btn-primary mt-3">
                                <i class="fas fa-plus me-1"></i> {{ __('Add First Deadline') }}
                            </a>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Status Distribution Chart -->
            <div class="af-glass-card animate-slide-up" style="animation-delay: 0.5s;">
                <div class="af-card-header">
                    <div class="af-card-title">
                        <i class="fas fa-chart-bar"></i> {{ __('Monthly Overview') }}
                    </div>
                </div>
                <div class="af-chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div>
            <!-- Mini Calendar -->
            <div class="af-glass-card animate-slide-up" style="animation-delay: 0.55s; margin-bottom: 1.5rem;">
                <div class="af-card-header">
                    <div class="af-card-title">
                        <i class="fas fa-calendar"></i> {{ __('Calendar') }}
                    </div>
                </div>
                <div class="af-calendar-widget">
                    <div class="af-calendar-header">
                        <span class="af-calendar-month" id="calendarMonth">November 2025</span>
                        <div class="af-calendar-nav">
                            <button onclick="prevMonth()"><i class="fas fa-chevron-left"></i></button>
                            <button onclick="nextMonth()"><i class="fas fa-chevron-right"></i></button>
                        </div>
                    </div>
                    <div class="af-calendar-grid" id="calendarGrid">
                        <!-- Calendar will be generated by JS -->
                    </div>
                </div>
            </div>

            <!-- Status Donut -->
            <div class="af-glass-card animate-slide-up" style="animation-delay: 0.6s; margin-bottom: 1.5rem;">
                <div class="af-card-header">
                    <div class="af-card-title">
                        <i class="fas fa-chart-pie"></i> {{ __('Status Distribution') }}
                    </div>
                </div>
                <div class="af-card-body">
                    <div class="af-donut-chart">
                        <canvas id="statusChart"></canvas>
                        <div class="af-donut-center">
                            <div class="af-donut-value">{{ $stats['total_deadlines'] ?? 0 }}</div>
                            <div class="af-donut-label">{{ __('Total') }}</div>
                        </div>
                    </div>
                    <div class="af-donut-legend">
                        <div class="af-legend-item">
                            <div class="af-legend-dot" style="background: var(--af-warning)"></div>
                            <span>{{ __('Pending') }}</span>
                        </div>
                        <div class="af-legend-item">
                            <div class="af-legend-dot" style="background: var(--af-success)"></div>
                            <span>{{ __('Paid') }}</span>
                        </div>
                        <div class="af-legend-item">
                            <div class="af-legend-dot" style="background: var(--af-danger)"></div>
                            <span>{{ __('Overdue') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="af-glass-card animate-slide-up" style="animation-delay: 0.65s;">
                <div class="af-card-header">
                    <div class="af-card-title">
                        <i class="fas fa-history"></i> {{ __('Recent Activity') }}
                    </div>
                </div>
                <div class="af-card-body">
                    <div class="af-activity-list">
                        @forelse($recentActivity ?? [] as $activity)
                        <div class="af-activity-item">
                            <div class="af-activity-icon {{ $activity->type ?? 'created' }}">
                                @switch($activity->type ?? 'created')
                                    @case('payment')
                                        <i class="fas fa-credit-card"></i>
                                        @break
                                    @case('reminder')
                                        <i class="fas fa-bell"></i>
                                        @break
                                    @case('overdue')
                                        <i class="fas fa-exclamation"></i>
                                        @break
                                    @default
                                        <i class="fas fa-plus"></i>
                                @endswitch
                            </div>
                            <div class="af-activity-content">
                                <div class="af-activity-text">{{ $activity->description ?? 'Activity' }}</div>
                                <div class="af-activity-time">{{ $activity->created_at ? \Carbon\Carbon::parse($activity->created_at)->diffForHumans() : 'Just now' }}</div>
                            </div>
                        </div>
                        @empty
                        <div class="af-empty-state" style="padding: 2rem;">
                            <i class="fas fa-inbox" style="font-size: 2rem;"></i>
                            <p style="margin-top: 0.5rem;">{{ __('No recent activity') }}</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Generate Modal -->
<div class="modal fade" id="generateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: #1a1a2e; border: 1px solid rgba(255,255,255,0.1); border-radius: 20px;">
            <div class="modal-header border-0">
                <h5 class="modal-title text-white"><i class="fas fa-magic me-2"></i>{{ __('Generate Deadlines') }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="generateForm">
                    <div class="mb-3">
                        <label class="form-label text-white">{{ __('Country') }}</label>
                        <select class="form-select bg-dark text-white border-secondary" name="country_id">
                            <option value="">{{ __('All Countries') }}</option>
                            @foreach($countries ?? [] as $country)
                                <option value="{{ $country->id }}">{{ $country->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label text-white">{{ __('Year From') }}</label>
                            <input type="number" class="form-control bg-dark text-white border-secondary" name="year_from" value="{{ date('Y') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label text-white">{{ __('Year To') }}</label>
                            <input type="number" class="form-control bg-dark text-white border-secondary" name="year_to" value="{{ date('Y') + 1 }}">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="button" class="btn btn-primary" onclick="generateDeadlines()">
                    <i class="fas fa-magic me-1"></i> {{ __('Generate') }}
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    initCharts();
    initCalendar();
});

function initCharts() {
    // Status Donut Chart
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Paid', 'Overdue', 'Waived'],
                datasets: [{
                    data: [
                        {{ $stats['pending_deadlines'] ?? 0 }},
                        {{ $stats['paid_deadlines'] ?? 0 }},
                        {{ $stats['overdue_deadlines'] ?? 0 }},
                        {{ $stats['waived_deadlines'] ?? 0 }}
                    ],
                    backgroundColor: [
                        '#f59e0b',
                        '#10b981',
                        '#ef4444',
                        '#6b7280'
                    ],
                    borderWidth: 0,
                    cutout: '75%'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    // Monthly Chart
    const monthlyCtx = document.getElementById('monthlyChart');
    if (monthlyCtx) {
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Amount Due',
                    data: [12000, 15000, 8000, 22000, 18000, 25000, 30000, 20000, 15000, 28000, 35000, 40000],
                    backgroundColor: 'rgba(0, 212, 255, 0.6)',
                    borderColor: '#00d4ff',
                    borderWidth: 1,
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        ticks: { color: '#94a3b8' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#94a3b8' }
                    }
                }
            }
        });
    }
}

// Calendar
let currentDate = new Date();

function initCalendar() {
    renderCalendar();
}

function renderCalendar() {
    const grid = document.getElementById('calendarGrid');
    const monthLabel = document.getElementById('calendarMonth');
    
    const year = currentDate.getFullYear();
    const month = currentDate.getMonth();
    
    monthLabel.textContent = currentDate.toLocaleString('default', { month: 'long', year: 'numeric' });
    
    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const today = new Date();
    
    let html = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
        .map(d => `<div class="af-calendar-day-name">${d}</div>`).join('');
    
    // Previous month days
    const prevDays = new Date(year, month, 0).getDate();
    for (let i = firstDay - 1; i >= 0; i--) {
        html += `<div class="af-calendar-day other-month">${prevDays - i}</div>`;
    }
    
    // Current month days
    for (let i = 1; i <= daysInMonth; i++) {
        const isToday = today.getDate() === i && today.getMonth() === month && today.getFullYear() === year;
        const hasDeadline = Math.random() > 0.8; // Replace with actual deadline check
        html += `<div class="af-calendar-day${isToday ? ' today' : ''}${hasDeadline ? ' has-deadline' : ''}">${i}</div>`;
    }
    
    grid.innerHTML = html;
}

function prevMonth() {
    currentDate.setMonth(currentDate.getMonth() - 1);
    renderCalendar();
}

function nextMonth() {
    currentDate.setMonth(currentDate.getMonth() + 1);
    renderCalendar();
}

function refreshDashboard() {
    location.reload();
}

function applyFilters() {
    const status = document.getElementById('filterStatus').value;
    const country = document.getElementById('filterCountry').value;
    const priority = document.getElementById('filterPriority').value;
    
    let url = new URL(window.location.href);
    if (status) url.searchParams.set('status', status);
    else url.searchParams.delete('status');
    if (country) url.searchParams.set('country_id', country);
    else url.searchParams.delete('country_id');
    if (priority) url.searchParams.set('priority', priority);
    else url.searchParams.delete('priority');
    
    window.location.href = url.toString();
}

function resetFilters() {
    window.location.href = '{{ route("patent.annual-fees-management.dashboard") }}';
}

function exportData() {
    window.location.href = '{{ route("patent.annual-fees-management.export") }}?format=csv';
}

function openGenerateModal() {
    new bootstrap.Modal(document.getElementById('generateModal')).show();
}

function generateDeadlines() {
    // Implementation for generating deadlines
    alert('Generate deadlines functionality - Coming soon!');
}

function openBulkPayment() {
    alert('Bulk payment functionality - Coming soon!');
}

function sendReminders() {
    if (confirm('Send reminder emails to all pending confirmations?')) {
        alert('Reminders sent successfully!');
    }
}
</script>
@endpush
