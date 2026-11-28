@extends('taskops::layouts.master')

@section('title', 'My insights')

@section('content')
@php
    use Modules\TaskOps\Support\TaskOpsTimeFormat;
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
    <div class="mb-2">
        <h1 class="h3 font-weight-bold">My TaskOps insights</h1>
        <p class="text-ops-muted mb-0">Your time on assignments, reviews, and workload — same metrics as HR TaskOps cards.</p>
    </div>
    <form method="get" action="{{ route('taskops.my-insights') }}" class="taskops-card p-2 d-flex align-items-center">
        <label class="small text-ops-muted mb-0 mr-2">Domain</label>
        <select name="domain" class="form-control form-control-sm bg-dark text-light border-secondary" style="min-width: 200px;" onchange="this.form.submit()">
            <option value="all" @selected(($selectedDomain ?? 'all')==='all' || ($selectedDomain ?? '')==='')>All</option>
            @foreach($workDomains ?? [] as $key => $label)
                <option value="{{ $key }}" @selected(($selectedDomain ?? '')===$key)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</div>

@if(isset($focusScorePct) && $focusScorePct !== null)
    <div class="taskops-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h5 class="mb-1"><i class="fas fa-bullseye me-2" style="color:var(--ops-accent);"></i> Focus score</h5>
                <p class="text-ops-muted small mb-0">Share of your open assignments updated in the last 7 days (any activity on the task).</p>
            </div>
            <div class="text-right mt-2 mt-md-0">
                <div class="h2 mb-0 font-weight-bold" style="color:var(--ops-accent);">{{ $focusScorePct }}%</div>
                <div class="small text-ops-muted">{{ (int) ($focusStirred ?? 0) }} / {{ (int) ($focusOpen ?? 0) }} open</div>
            </div>
        </div>
    </div>
@endif

@if($taskopsStats)
    <div class="taskops-card mb-4">
        <div class="card-header border-0 d-flex flex-wrap justify-content-between align-items-center" style="background:transparent;">
            <div>
                <h5 class="mb-1"><i class="fas fa-bolt me-2" style="color:var(--ops-accent);"></i> Performance snapshot</h5>
                <small class="text-ops-muted">Assignee time matches TaskOps reports; timer user time is whoever ran the stopwatch.</small>
            </div>
            <div class="btn-group btn-group-sm mt-2 mt-md-0" role="group">
                @php
                    $insDomainQ = (($selectedDomain ?? 'all') !== 'all' && ($selectedDomain ?? '') !== '') ? ['domain' => $selectedDomain] : [];
                @endphp
                @can('taskops-work-item-list')
                    <a href="{{ route('taskops.work-items.index', array_merge(['assignee_id' => auth()->id()], $insDomainQ)) }}" class="btn btn-outline-light">Assigned tasks</a>
                @endcan
                <a href="{{ route('taskops.my-work', $insDomainQ) }}" class="btn btn-outline-light">My work</a>
                @can('taskops-reports-view')
                    <a href="{{ route('taskops.reports.index', $insDomainQ) }}" class="btn btn-outline-light">Reports</a>
                @endcan
            </div>
        </div>
        <div class="card-body pt-0">
            <div class="row text-center">
                <div class="col-6 col-md-3 mb-3">
                    <div class="h5 mb-0 font-weight-bold">{{ TaskOpsTimeFormat::secondsToLabel((int) ($taskopsStats['time_logged_seconds_total'] ?? 0)) }}</div>
                    <small class="text-ops-muted d-block">Total assignee time</small>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <div class="h5 mb-0 font-weight-bold">{{ TaskOpsTimeFormat::secondsToLabel((int) ($taskopsStats['time_logged_seconds_this_month'] ?? 0)) }}</div>
                    <small class="text-ops-muted d-block">Assignee time (this month)</small>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <div class="h5 mb-0 font-weight-bold">{{ TaskOpsTimeFormat::secondsToLabel((int) ($taskopsStats['time_logged_seconds_this_year'] ?? 0)) }}</div>
                    <small class="text-ops-muted d-block">Assignee time (this year)</small>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <div class="h5 mb-0 font-weight-bold">
                        @if(($taskopsStats['taskops_review_avg'] ?? null) !== null)
                            {{ number_format((float) $taskopsStats['taskops_review_avg'], 2) }} <span class="small text-ops-muted">/ 5</span>
                        @else
                            —
                        @endif
                    </div>
                    <small class="text-ops-muted d-block">Avg. TaskOps review</small>
                </div>
            </div>

            <div class="row text-center mt-2 pt-3 border-top border-secondary">
                <div class="col-12 mb-2">
                    <small class="text-ops-muted font-weight-bold text-uppercase">Timer user (who ran the stopwatch)</small>
                </div>
                <div class="col-6 offset-md-3 col-md-3">
                    <div class="h6 mb-0">{{ TaskOpsTimeFormat::secondsToLabel((int) ($taskopsStats['time_logged_as_timer_user_seconds_total'] ?? 0)) }}</div>
                    <small class="text-ops-muted d-block">Total logged (all tasks)</small>
                </div>
                <div class="col-6 col-md-3">
                    <div class="h6 mb-0">{{ TaskOpsTimeFormat::secondsToLabel((int) ($taskopsStats['time_logged_as_timer_user_seconds_this_month'] ?? 0)) }}</div>
                    <small class="text-ops-muted d-block">This month</small>
                </div>
            </div>

            @if(!empty($taskopsStats['assignee_time_by_month']) && is_array($taskopsStats['assignee_time_by_month']))
                @php
                    $months = $taskopsStats['assignee_time_by_month'];
                    $maxSec = max(1, ...array_map(fn ($m) => (int) ($m['seconds'] ?? 0), $months));
                @endphp
                <div class="mt-4 pt-3 border-top border-secondary">
                    <div class="small text-ops-muted mb-2">Assignee time by month (last 6)</div>
                    <div class="d-flex align-items-end justify-content-between" style="min-height: 72px; gap: 4px;">
                        @foreach($months as $m)
                            @php
                                $sec = (int) ($m['seconds'] ?? 0);
                                $barH = (int) round(56 * $sec / $maxSec);
                            @endphp
                            <div class="flex-fill text-center" style="max-width: 16%;">
                                <div class="rounded-top mx-auto" style="height: {{ max(2, $barH) }}px; max-height: 56px; width: 100%; opacity: 0.85; background: linear-gradient(180deg, var(--ops-accent), var(--ops-accent-dim));" title="{{ TaskOpsTimeFormat::secondsToLabel($sec) }}"></div>
                                <div class="small text-ops-muted mt-1" style="font-size: 0.65rem;">{{ $m['label'] ?? '' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <hr class="border-secondary my-4">
            <div class="row text-center small">
                <div class="col-4">
                    <strong class="text-light">{{ (int) ($taskopsStats['taskops_review_count'] ?? 0) }}</strong>
                    <span class="text-ops-muted d-block">TaskOps reviews</span>
                </div>
                <div class="col-4">
                    <strong class="text-light">{{ (int) ($taskopsStats['tasks_assigned_open'] ?? 0) }}</strong>
                    <span class="text-ops-muted d-block">Open tasks</span>
                </div>
                <div class="col-4">
                    <strong class="text-light">{{ (int) ($taskopsStats['tasks_assigned_done'] ?? 0) }}</strong>
                    <span class="text-ops-muted d-block">Done tasks</span>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="taskops-card p-4">
        <p class="text-ops-muted mb-0">No stats available for your account.</p>
    </div>
@endif
@endsection
