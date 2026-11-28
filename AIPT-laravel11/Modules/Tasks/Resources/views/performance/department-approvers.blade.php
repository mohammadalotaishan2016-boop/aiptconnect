@extends('tasks::layouts.app')

@section('title', 'Department Approvers · Performance')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <div class="text-muted small">Analytics</div>
            <h2 class="mb-0">Department approvers performance</h2>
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
                <div class="text-muted small mt-1">Pick “All workspaces” to aggregate.</div>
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
        <div class="row g-2 mt-2">
            <div class="col-md-6">
                <label class="form-label small text-muted">Employee (approver)</label>
                <select name="employee_id" class="form-select form-select-sm">
                    <option value="0">All employees</option>
                    @foreach(($employees ?? collect()) as $e)
                        @php
                            $u = ($approverUsers ?? collect())[(int) $e->user_id] ?? null;
                            $label = $u?->name ?? ('User #' . (int) $e->user_id);
                        @endphp
                        <option value="{{ (int) $e->user_id }}" @selected((int) ($employeeId ?? 0) === (int) $e->user_id)>{{ $label }} ({{ (int) $e->approvals }})</option>
                    @endforeach
                </select>
                <div class="text-muted small mt-1">Pick an employee to see their detailed analytics.</div>
            </div>
        </div>
    </form>

    <div class="tk-kpi mb-3">
        <div class="tk-kpi-card">
            <div class="label">Approvals</div>
            <div class="value">{{ (int) ($approvals ?? 0) }}</div>
            <div class="delta">Last {{ (int) ($days ?? 30) }} days</div>
        </div>
        <div class="tk-kpi-card">
            <div class="label">Tasks touched</div>
            <div class="value">{{ (int) ($tasksTouched ?? 0) }}</div>
            <div class="delta">Unique tasks advanced</div>
        </div>
        <div class="tk-kpi-card">
            <div class="label">Pending in step</div>
            <div class="value">{{ (int) ($pending ?? 0) }}</div>
            <div class="delta">Current backlog</div>
        </div>
        <div class="tk-kpi-card">
            <div class="label">Avg approvals/day</div>
            <div class="value">{{ number_format((($approvals ?? 0) / max(1, (int) ($days ?? 30))), 2) }}</div>
            <div class="delta">Throughput</div>
        </div>
        <div class="tk-kpi-card">
            <div class="label">Scope</div>
            <div class="value">{{ $workspace ? $workspace->name : 'All' }}</div>
            <div class="delta">{{ $deptId ? (($departments->firstWhere('id',$deptId)?->name) ?? ('Dept #'.$deptId)) : 'All departments' }}</div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="tk-card tk-card-padded">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="mb-0">Approvals trend</h6>
                    <span class="text-muted small">Daily approvals</span>
                </div>
                <canvas id="apprTrend" height="120"></canvas>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="tk-card tk-card-padded">
                <h6 class="mb-2">Prediction tips</h6>
                @if(($tips ?? []) === [])
                    <div class="text-muted small">No tips yet.</div>
                @else
                    <ul class="mb-0 ps-3">
                        @foreach($tips as $t)
                            <li class="mb-1">{{ $t }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3 mt-0">
        <div class="col-lg-6">
            <div class="tk-card tk-card-padded">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="mb-0">Approvals by weekday</h6>
                    <span class="text-muted small">Pattern</span>
                </div>
                <canvas id="apprWeekday" height="120"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="tk-card tk-card-padded">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="mb-0">Approvals by hour</h6>
                    <span class="text-muted small">Peak time</span>
                </div>
                <canvas id="apprHour" height="120"></canvas>
            </div>
        </div>
    </div>

    @if(($deptId ?? 0) > 0)
        <div class="row g-3 mt-0">
            <div class="col-lg-5">
                <div class="tk-card tk-card-padded">
                    <h6 class="mb-2">Step cycle time (hours)</h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="text-muted small">Avg</div>
                            <div class="fw-semibold">{{ isset($cycle['avg_hours']) && $cycle['avg_hours'] !== null ? number_format($cycle['avg_hours'], 1) : '—' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">p50</div>
                            <div class="fw-semibold">{{ isset($cycle['p50_hours']) && $cycle['p50_hours'] !== null ? number_format($cycle['p50_hours'], 1) : '—' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">p90</div>
                            <div class="fw-semibold">{{ isset($cycle['p90_hours']) && $cycle['p90_hours'] !== null ? number_format($cycle['p90_hours'], 1) : '—' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">SLA &gt;48h</div>
                            <div class="fw-semibold">{{ (int) ($cycle['sla_48h_breaches'] ?? 0) }}</div>
                        </div>
                    </div>
                    <div class="text-muted small mt-2">Samples: {{ (int) ($cycle['samples'] ?? 0) }} transitions</div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="tk-card tk-card-padded">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h6 class="mb-0">Pending aging (current step)</h6>
                        <span class="text-muted small">How long tickets are waiting</span>
                    </div>
                    <canvas id="pendingAging" height="120"></canvas>
                    <div class="text-muted small mt-2">
                        Oldest: {{ ($agingBuckets['oldest_hours'] ?? null) !== null ? number_format((float) $agingBuckets['oldest_hours'], 1) . 'h' : '—' }}
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if(($employeeId ?? 0) > 0)
        <div class="tk-card tk-card-padded mt-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div>
                    <div class="text-muted small">Employee analytics</div>
                    <h5 class="mb-0">{{ $employee?->name ?? ('User #' . (int) $employeeId) }}</h5>
                </div>
                <div class="text-muted small">
                    Share: {{ isset($employeeKpis['share_pct']) ? number_format((float) $employeeKpis['share_pct'], 1) : '0.0' }}%
                    · Approvals: {{ (int) ($employeeKpis['approvals'] ?? 0) }}
                    · Tasks: {{ (int) ($employeeKpis['tasks_touched'] ?? 0) }}
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="tk-card tk-card-padded" style="border-radius: 12px;">
                        <h6 class="mb-2">Approvals trend</h6>
                        <canvas id="empTrend" height="120"></canvas>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="tk-card tk-card-padded" style="border-radius: 12px;">
                        <h6 class="mb-2">Decision time (hours)</h6>
                        @php $d = $employeeKpis['decision'] ?? []; @endphp
                        <div class="row g-2">
                            <div class="col-4"><div class="text-muted small">Avg</div><div class="fw-semibold">{{ isset($d['avg_hours']) && $d['avg_hours'] !== null ? number_format($d['avg_hours'], 1) : '—' }}</div></div>
                            <div class="col-4"><div class="text-muted small">p50</div><div class="fw-semibold">{{ isset($d['p50_hours']) && $d['p50_hours'] !== null ? number_format($d['p50_hours'], 1) : '—' }}</div></div>
                            <div class="col-4"><div class="text-muted small">p90</div><div class="fw-semibold">{{ isset($d['p90_hours']) && $d['p90_hours'] !== null ? number_format($d['p90_hours'], 1) : '—' }}</div></div>
                            <div class="col-12"><div class="text-muted small">SLA &gt;48h</div><div class="fw-semibold">{{ (int) ($d['sla_48h_breaches'] ?? 0) }} <span class="text-muted small">/ samples {{ (int) ($d['samples'] ?? 0) }}</span></div></div>
                        </div>
                        @if(($deptId ?? 0) === 0)
                            <div class="text-muted small mt-2">Tip: select a specific department to compute decision-time accurately.</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="row g-3 mt-0">
                <div class="col-lg-6">
                    <div class="tk-card tk-card-padded" style="border-radius: 12px;">
                        <h6 class="mb-2">Approvals by weekday</h6>
                        <canvas id="empWeekday" height="120"></canvas>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="tk-card tk-card-padded" style="border-radius: 12px;">
                        <h6 class="mb-2">Approvals by hour</h6>
                        <canvas id="empHour" height="120"></canvas>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="tk-card mt-3">
        <div class="p-3 border-bottom" style="border-color: var(--tk-border);">
            <h6 class="mb-0">Employees · assigned tickets</h6>
            <div class="text-muted small">
                Workload by assignee (primary + co-assignee). Scoped by selected workspace/department.
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th class="text-end">Open</th>
                        <th class="text-end">Overdue</th>
                        <th class="text-end">Completed (period)</th>
                        <th class="text-end">Tickets</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($assignedWorkload ?? collect()) as $row)
                        @php
                            $u = ($workloadUsers ?? collect())[(int) $row['user_id']] ?? null;
                            $name = $u?->name ?? ('User #' . (int) $row['user_id']);
                            $open = (int) ($row['open'] ?? 0);
                            $overdue = (int) ($row['overdue'] ?? 0);
                            $completed = (int) ($row['completed'] ?? 0);
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $name }}</div>
                                @if($u?->email)<div class="text-muted small">{{ $u->email }}</div>@endif
                            </td>
                            <td class="text-end fw-semibold">{{ $open }}</td>
                            <td class="text-end fw-semibold {{ $overdue > 0 ? 'text-danger' : '' }}">{{ $overdue }}</td>
                            <td class="text-end text-muted">{{ $completed }}</td>
                            <td class="text-end">
                                @if($workspace)
                                    <a class="btn-tk-ghost btn-sm"
                                       href="{{ route('tasks.list', $workspace) . '?assignee=' . (int) $row['user_id'] }}">
                                        View
                                    </a>
                                @else
                                    <span class="text-muted small">Select workspace</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No assigned tickets found for this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="tk-card mt-3">
        <div class="p-3 border-bottom" style="border-color: var(--tk-border);">
            <h6 class="mb-0">Top approvers</h6>
            <div class="text-muted small">Who is moving tickets forward</div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>User</th>
                        <th class="text-end">Approvals</th>
                        <th class="text-end">Share</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($byApprover ?? collect()) as $row)
                        @php
                            $u = $approverUsers[(int) $row->user_id] ?? null;
                            $name = $u?->name ?? ('User #' . (int) $row->user_id);
                            $cnt = (int) $row->approvals;
                            $share = ($approvals ?? 0) > 0 ? round(100 * $cnt / max(1, (int) $approvals), 1) : 0;
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $name }}</div>
                                @if($u?->email)<div class="text-muted small">{{ $u->email }}</div>@endif
                            </td>
                            <td class="text-end fw-semibold">{{ $cnt }}</td>
                            <td class="text-end text-muted">{{ $share }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">No approvals in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const rows = @json($byDay ?? []);
            const labels = rows.map(r => r.d);
            const values = rows.map(r => r.approvals);
            const ctx = document.getElementById('apprTrend');
            if (!ctx) return;
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'Approvals',
                        data: values,
                        borderColor: 'rgba(99,102,241,1)',
                        backgroundColor: 'rgba(99,102,241,.15)',
                        tension: 0.3,
                        fill: true,
                        pointRadius: 2,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } },
                        y: { beginAtZero: true }
                    }
                }
            });

            const byWeekday = @json($byWeekday ?? []);
            const byHour = @json($byHour ?? []);

            const weekMap = {1:'Sun',2:'Mon',3:'Tue',4:'Wed',5:'Thu',6:'Fri',7:'Sat'};
            const wLabels = byWeekday.map(r => weekMap[r.w] || String(r.w));
            const wVals = byWeekday.map(r => r.approvals);

            const hLabels = byHour.map(r => String(r.h).padStart(2,'0') + ':00');
            const hVals = byHour.map(r => r.approvals);

            const elW = document.getElementById('apprWeekday');
            if (elW) {
                new Chart(elW, {
                    type: 'bar',
                    data: { labels: wLabels, datasets: [{ data: wVals, backgroundColor: 'rgba(139,92,246,.35)', borderColor: 'rgba(139,92,246,1)', borderWidth: 1 }]},
                    options: { plugins:{ legend:{display:false}}, scales:{ y:{ beginAtZero:true } } }
                });
            }
            const elH = document.getElementById('apprHour');
            if (elH) {
                new Chart(elH, {
                    type: 'bar',
                    data: { labels: hLabels, datasets: [{ data: hVals, backgroundColor: 'rgba(34,197,94,.25)', borderColor: 'rgba(34,197,94,1)', borderWidth: 1 }]},
                    options: { plugins:{ legend:{display:false}}, scales:{ x:{ ticks:{ autoSkip:true, maxTicksLimit:8 }}, y:{ beginAtZero:true } } }
                });
            }

            const aging = @json($agingBuckets ?? []);
            const elA = document.getElementById('pendingAging');
            if (elA && aging) {
                new Chart(elA, {
                    type: 'bar',
                    data: {
                        labels: ['< 1d', '1–3d', '3–7d', '> 7d'],
                        datasets: [{
                            data: [aging.lt_1d || 0, aging.d1_3 || 0, aging.d3_7 || 0, aging.gt_7 || 0],
                            backgroundColor: ['rgba(59,130,246,.25)','rgba(245,158,11,.25)','rgba(239,68,68,.25)','rgba(127,29,29,.25)'],
                            borderColor: ['rgba(59,130,246,1)','rgba(245,158,11,1)','rgba(239,68,68,1)','rgba(127,29,29,1)'],
                            borderWidth: 1,
                        }]
                    },
                    options: { plugins:{ legend:{display:false}}, scales:{ y:{ beginAtZero:true } } }
                });
            }

            // Employee charts (render only when employee section exists)
            const empRows = @json($employeeByDay ?? []);
            const empTrend = document.getElementById('empTrend');
            if (empTrend && empRows) {
                new Chart(empTrend, {
                    type: 'line',
                    data: {
                        labels: empRows.map(r => r.d),
                        datasets: [{
                            data: empRows.map(r => r.approvals),
                            borderColor: 'rgba(14,165,233,1)',
                            backgroundColor: 'rgba(14,165,233,.12)',
                            tension: 0.3,
                            fill: true,
                            pointRadius: 2,
                        }]
                    },
                    options: { plugins:{ legend:{display:false}}, scales:{ y:{ beginAtZero:true } } }
                });
            }

            const empW = @json($employeeByWeekday ?? []);
            const empH = @json($employeeByHour ?? []);
            const ew = document.getElementById('empWeekday');
            if (ew && empW) {
                const wLabels2 = empW.map(r => weekMap[r.w] || String(r.w));
                const wVals2 = empW.map(r => r.approvals);
                new Chart(ew, { type:'bar', data:{ labels:wLabels2, datasets:[{ data:wVals2, backgroundColor:'rgba(14,165,233,.25)', borderColor:'rgba(14,165,233,1)', borderWidth:1 }]}, options:{ plugins:{legend:{display:false}}, scales:{ y:{ beginAtZero:true}}}});
            }
            const eh = document.getElementById('empHour');
            if (eh && empH) {
                const hLabels2 = empH.map(r => String(r.h).padStart(2,'0') + ':00');
                const hVals2 = empH.map(r => r.approvals);
                new Chart(eh, { type:'bar', data:{ labels:hLabels2, datasets:[{ data:hVals2, backgroundColor:'rgba(14,165,233,.25)', borderColor:'rgba(14,165,233,1)', borderWidth:1 }]}, options:{ plugins:{legend:{display:false}}, scales:{ x:{ ticks:{ autoSkip:true, maxTicksLimit:8 }}, y:{ beginAtZero:true}}}});
            }
        })();
    </script>
@endpush

