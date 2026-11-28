@extends('tasks::layouts.app')

@section('title', 'Employees · Performance')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <div class="text-muted small">Analytics</div>
            <h2 class="mb-0">Employees performance</h2>
        </div>
        <a href="{{ route('tasks.notifications.index') }}" class="btn-tk-ghost"><i class="fa-regular fa-bell me-1"></i> Notifications</a>
    </div>

    <form method="get" class="tk-card tk-card-padded mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted">Workspace</label>
                <select name="workspace_id" class="form-select form-select-sm">
                    <option value="0">All workspaces</option>
                    @foreach(($workspaces ?? collect()) as $ws)
                        <option value="{{ (int) $ws->id }}" @selected((int) ($workspaceId ?? 0) === (int) $ws->id)>{{ $ws->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Department</label>
                <select name="department_id" class="form-select form-select-sm">
                    <option value="0">All departments</option>
                    @foreach(($departments ?? collect()) as $d)
                        <option value="{{ (int) $d->id }}" @selected((int) $deptId === (int) $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Last (days)</label>
                <input type="number" name="days" value="{{ (int) ($days ?? 30) }}" min="7" max="365" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 text-end">
                <button class="btn-tk btn-sm w-100"><i class="fa-solid fa-filter me-1"></i> Apply</button>
            </div>
        </div>
        <div class="text-muted small mt-2">
            Score is a simple, explainable mix: completed (+), overdue/open (-), activity (+). You can adjust weights later.
        </div>
    </form>

    <div class="tk-card">
        <div class="p-3 border-bottom" style="border-color: var(--tk-border);">
            <h6 class="mb-0">Leaderboard</h6>
            <div class="text-muted small">Assigned work + delivery + activity</div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Employee</th>
                        <th class="text-end">Score</th>
                        <th class="text-end">Open</th>
                        <th class="text-end">Overdue</th>
                        <th class="text-end">Completed</th>
                        <th class="text-end">On‑time %</th>
                        <th class="text-end">Avg cycle (h)</th>
                        <th class="text-end">Time (h)</th>
                        <th class="text-end">Comments</th>
                        <th class="text-end">Chat</th>
                        <th class="text-end">Tickets</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($rows ?? collect()) as $i => $r)
                        @php
                            $u = ($users ?? collect())[(int) $r['user_id']] ?? null;
                            $name = $u?->name ?? ('User #' . (int) $r['user_id']);
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $i + 1 }}</td>
                            <td>
                                <div class="fw-semibold">{{ $name }}</div>
                                @if($u?->email)<div class="text-muted small">{{ $u->email }}</div>@endif
                            </td>
                            <td class="text-end fw-semibold">{{ number_format((float) ($r['score'] ?? 0), 2) }}</td>
                            <td class="text-end">{{ (int) ($r['open'] ?? 0) }}</td>
                            <td class="text-end {{ ((int) ($r['overdue'] ?? 0)) > 0 ? 'text-danger fw-semibold' : '' }}">{{ (int) ($r['overdue'] ?? 0) }}</td>
                            <td class="text-end">{{ (int) ($r['completed'] ?? 0) }}</td>
                            <td class="text-end text-muted">{{ ($r['ontime_pct'] ?? null) !== null ? number_format((float) $r['ontime_pct'], 1) . '%' : '—' }}</td>
                            <td class="text-end text-muted">{{ ($r['avg_cycle_hours'] ?? null) !== null ? number_format((float) $r['avg_cycle_hours'], 1) : '—' }}</td>
                            <td class="text-end text-muted">{{ number_format((float) ($r['time_hours'] ?? 0), 2) }}</td>
                            <td class="text-end text-muted">{{ (int) ($r['comments'] ?? 0) }}</td>
                            <td class="text-end text-muted">{{ (int) ($r['chat_messages'] ?? 0) }}</td>
                            <td class="text-end">
                                @if($workspace)
                                    <a class="btn-tk-ghost btn-sm" href="{{ route('tasks.list', $workspace) . '?assignee=' . (int) $r['user_id'] }}">View</a>
                                @else
                                    <span class="text-muted small">Select workspace</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="text-center text-muted py-4">No data for this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

