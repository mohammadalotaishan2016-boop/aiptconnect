@extends('taskops::layouts.master')

@section('title', 'Operations Hub')

@section('content')
@php
    $domainQuery = ($selectedDomain ?? 'all') !== 'all' ? ['domain' => $selectedDomain] : [];
@endphp
<div class="row mb-4">
    <div class="col-lg-8 mb-3">
        <h1 class="h3 font-weight-bold">Operations Hub</h1>
        <p class="text-ops-muted mb-0">Cross-team workload and queue health. Filter by ERP module (work domain).</p>
    </div>
    <div class="col-lg-4 mb-3">
        <form method="get" action="{{ route('taskops.hub') }}" class="taskops-card p-3">
            <label class="small text-ops-muted mb-1 d-block">Work domain</label>
            <div class="d-flex align-items-center">
                <select name="domain" class="form-control form-control-sm bg-dark text-light border-secondary flex-grow-1">
                    <option value="all" @selected(($selectedDomain ?? 'all')==='all')>All domains</option>
                    @foreach($workDomains ?? [] as $key => $label)
                        <option value="{{ $key }}" @selected(($selectedDomain ?? '')===$key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-outline-light ml-2">Apply</button>
            </div>
        </form>
    </div>
</div>
<div class="row">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="taskops-card p-4">
            <div class="text-ops-muted small">Open items</div>
            <div class="h2 mb-0" style="color:#3ee0c8;">{{ $stats['total_open'] }}</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="taskops-card p-4">
            <div class="text-ops-muted small">Overdue</div>
            <div class="h2 mb-0" style="color:#e76f51;">{{ $stats['overdue'] }}</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="taskops-card p-4">
            <div class="text-ops-muted small">Urgent (open)</div>
            <div class="h2 mb-0" style="color:#f4a261;">{{ $stats['urgent'] }}</div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="taskops-card p-4">
            <div class="text-ops-muted small">In review</div>
            <div class="h2 mb-0">{{ $stats['in_review'] }}</div>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-lg-6 mb-3">
        <div class="card taskops-card h-100">
            <div class="card-header border-secondary">
                <span><i class="fas fa-newspaper me-2 text-ops-accent"></i> This week in your slice</span>
            </div>
            <div class="card-body">
                <ul class="mb-0 pl-3 text-light small">
                    @foreach($hubStoryLines ?? [] as $line)
                        <li class="mb-2">{{ $line }}</li>
                    @endforeach
                </ul>
                @if(empty($hubStoryLines))
                    <p class="text-ops-muted small mb-0">No story data.</p>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-3">
        <div class="card taskops-card h-100">
            <div class="card-header border-secondary d-flex justify-content-between align-items-center">
                <span><i class="fas fa-chart-bar me-2"></i> 7-day rhythm</span>
                <span class="small text-ops-muted">Created vs done per day</span>
            </div>
            <div class="card-body">
                @php
                    $heat = $hubHeatWeek ?? [];
                    $maxBar = max(1, ...array_map(fn ($d) => max((int) ($d['created'] ?? 0), (int) ($d['done'] ?? 0)), $heat));
                @endphp
                <div class="d-flex align-items-end justify-content-between" style="min-height:100px;gap:6px;">
                    @foreach($heat as $day)
                        @php
                            $c = (int) ($day['created'] ?? 0);
                            $dn = (int) ($day['done'] ?? 0);
                            $hC = (int) round(72 * $c / $maxBar);
                            $hD = (int) round(72 * $dn / $maxBar);
                        @endphp
                        <div class="flex-fill text-center">
                            <div class="d-flex justify-content-center align-items-end mx-auto" style="height:72px;gap:3px;">
                                <div class="rounded" style="width:45%;background:rgba(62,224,200,0.5);height:{{ max(2, $hC) }}px;" title="Created: {{ $c }}"></div>
                                <div class="rounded" style="width:45%;background:rgba(140,233,154,0.45);height:{{ max(2, $hD) }}px;" title="Done: {{ $dn }}"></div>
                            </div>
                            <div class="small text-ops-muted mt-1" style="font-size:0.7rem;">{{ $day['label'] ?? '' }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="small text-ops-muted mt-2 mb-0"><span class="d-inline-block mr-3"><span class="d-inline-block rounded" style="width:10px;height:10px;background:rgba(62,224,200,0.6);"></span> Created</span><span><span class="d-inline-block rounded" style="width:10px;height:10px;background:rgba(140,233,154,0.55);"></span> Done</span></div>
            </div>
        </div>
    </div>
</div>

@php
    $stuckDays = (int) config('taskops.stuck_idle_days', 7);
    $churnThresh = (int) config('taskops.reassign_alert_threshold', 3);
@endphp
<div class="row mb-3">
    <div class="col-lg-6 mb-3">
        <div class="card taskops-card h-100">
            <div class="card-header border-secondary">
                <span><i class="fas fa-moon me-2 text-secondary"></i> Idle (no update {{ $stuckDays }}+ days)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-borderless mb-0 text-light small">
                        <thead>
                            <tr class="text-ops-muted">
                                <th class="pl-3">Ref</th>
                                <th>Title</th>
                                <th>Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stuckItems ?? [] as $item)
                                <tr>
                                    <td class="pl-3"><a href="{{ route('taskops.work-items.show', $item) }}" class="text-ops-accent">{{ $item->reference }}</a></td>
                                    <td>{{ \Illuminate\Support\Str::limit($item->title, 40) }}</td>
                                    <td>{{ $item->updated_at?->diffForHumans() ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="pl-3 text-ops-muted py-3">No idle items in this slice.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-3">
        <div class="card taskops-card h-100">
            <div class="card-header border-secondary">
                <span><i class="fas fa-random me-2" style="color:var(--ops-warn);"></i> Reassignment noise ({{ $churnThresh }}+ handoffs)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-borderless mb-0 text-light small">
                        <thead>
                            <tr class="text-ops-muted">
                                <th class="pl-3">Ref</th>
                                <th>Title</th>
                                <th>Assignee</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($churnItems ?? [] as $item)
                                <tr>
                                    <td class="pl-3"><a href="{{ route('taskops.work-items.show', $item) }}" class="text-ops-accent">{{ $item->reference }}</a></td>
                                    <td>{{ \Illuminate\Support\Str::limit($item->title, 40) }}</td>
                                    <td>{{ $item->assignee->name ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="pl-3 text-ops-muted py-3">No high-churn open items here.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-12">
        <div class="card taskops-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-exclamation-circle me-2" style="color:var(--ops-warn);"></i> Needs attention</span>
                <span class="small text-ops-muted">Open items with a due date in the next 72 hours (or overdue)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-borderless mb-0 text-light">
                        <thead>
                            <tr class="text-ops-muted small">
                                <th class="pl-4">Ref</th>
                                <th>Title</th>
                                <th>SLA</th>
                                <th>Due</th>
                                <th>Assignee</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($atRiskItems ?? [] as $item)
                                <tr>
                                    <td class="pl-4"><a href="{{ route('taskops.work-items.show', $item) }}" class="text-ops-accent">{{ $item->reference }}</a></td>
                                    <td>{{ \Illuminate\Support\Str::limit($item->title, 48) }}</td>
                                    <td>@include('taskops::work-items.partials.sla-badge', ['workItem' => $item])</td>
                                    <td class="small">{{ $item->due_at?->format('M j, H:i') ?? '—' }}</td>
                                    <td class="small">{{ $item->assignee->name ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="pl-4 text-ops-muted py-4">Nothing due in this window. Great job.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="card taskops-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-users me-2"></i> Workload (open items by assignee)</span>
                <a href="{{ route('taskops.kanban', $domainQuery) }}" class="btn btn-sm btn-outline-light">Open board</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-borderless mb-0 text-light">
                    <thead>
                        <tr class="text-ops-muted small">
                            <th class="pl-4">User</th>
                            <th>Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($workload as $row)
                            <tr>
                                <td class="pl-4">
                                    @if($row->assignee_id)
                                        {{ $users[$row->assignee_id]->name ?? 'User #'.$row->assignee_id }}
                                    @else
                                        <span class="text-ops-muted">Unassigned</span>
                                    @endif
                                </td>
                                <td>{{ $row->c }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="pl-4 text-ops-muted py-4">No assigned open items.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="card taskops-card">
            <div class="card-header">Shortcuts</div>
            <div class="card-body">
                <a href="{{ route('taskops.notifications.index') }}" class="btn btn-block btn-outline-light mb-2"><i class="fas fa-bell me-1"></i> Notifications</a>
                <a href="{{ route('taskops.my-work', $domainQuery) }}" class="btn btn-block btn-outline-light mb-2">My work</a>
                <a href="{{ route('taskops.work-items.index', array_merge($domainQuery, ['unassigned' => 1])) }}" class="btn btn-block btn-outline-light mb-2">Unassigned</a>
                <a href="{{ route('taskops.work-items.index', array_merge($domainQuery, ['overdue' => 1])) }}" class="btn btn-block btn-outline-light mb-2">Overdue</a>
                @can('taskops-task-template-manage')
                <a href="{{ route('taskops.task-templates.index') }}" class="btn btn-block btn-outline-light mb-2"><i class="fas fa-clipboard-list me-1"></i> Task templates</a>
                @endcan
                @can('taskops-reports-view')
                <a href="{{ route('taskops.reports.index', $domainQuery) }}" class="btn btn-block btn-outline-light"><i class="fas fa-chart-bar me-1"></i> Reports &amp; CSV export</a>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection
