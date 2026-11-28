@extends('taskops::layouts.master')

@section('title', 'Reports')

@section('content')
@php
    use Modules\TaskOps\Support\TaskOpsTimeFormat;
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 font-weight-bold mb-1">TaskOps reports &amp; analytics</h1>
        <p class="text-ops-muted small mb-0">Filters apply to KPIs, charts, and the table below. Export CSV for audits.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center">
        <button type="button" class="btn btn-outline-light font-weight-bold mr-2 mb-1 mb-md-0" id="taskops-report-copy-url" title="Copy this page URL with filters">
            <i class="fas fa-link me-1"></i> Copy link
        </button>
        <a href="{{ route('taskops.reports.export', request()->query()) }}" class="btn btn-light font-weight-bold">
            <i class="fas fa-file-csv me-1"></i> Export CSV
        </a>
    </div>
</div>

<div class="taskops-card p-3 mb-3 d-none border-left border-info" style="border-left-width:4px!important;" id="taskops-report-kpi-delta"></div>

@php
    $taskopsReportKpiSnapshot = [
        'total' => (int) ($kpis['total'] ?? 0),
        'open' => (int) ($kpis['open'] ?? 0),
        'overdue' => (int) ($kpis['overdue'] ?? 0),
        'done' => (int) ($kpis['done'] ?? 0),
        'unassigned' => (int) ($kpis['unassigned'] ?? 0),
    ];
@endphp
<script type="application/json" id="taskops-report-kpi-snapshot">@json($taskopsReportKpiSnapshot)</script>

<div class="row mb-3">
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Total</div>
            <div class="h4 mb-0">{{ $kpis['total'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Open</div>
            <div class="h4 mb-0" style="color:#3ee0c8;">{{ $kpis['open'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Overdue</div>
            <div class="h4 mb-0" style="color:#e76f51;">{{ $kpis['overdue'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Done</div>
            <div class="h4 mb-0" style="color:#8ce99a;">{{ $kpis['done'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Cancelled</div>
            <div class="h4 mb-0">{{ $kpis['cancelled'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Done rate</div>
            <div class="h4 mb-0">{{ $kpis['done_rate_pct'] !== null ? $kpis['done_rate_pct'].'%' : '—' }}</div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Unassigned</div>
            <div class="h4 mb-0">{{ $kpis['unassigned'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Linked subject</div>
            <div class="h4 mb-0">{{ $kpis['with_subject'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Time logged</div>
            <div class="h4 mb-0 small">{{ TaskOpsTimeFormat::secondsToLabel((int) $kpis['total_time_seconds']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Comments</div>
            <div class="h4 mb-0">{{ $kpis['comment_total'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">Avg review</div>
            <div class="h4 mb-0">{{ $kpis['avg_review_score'] !== null ? $kpis['avg_review_score'].'/5' : '—' }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-3">
        <div class="taskops-card p-3 text-center h-100">
            <div class="text-ops-muted small">With reviews</div>
            <div class="h4 mb-0">{{ $kpis['items_with_reviews'] }}</div>
        </div>
    </div>
</div>

<div class="row mb-2">
    <div class="col-md-6 mb-3">
        <div class="taskops-card p-3 h-100">
            <div class="text-ops-muted small mb-2">Avg. cycle time (created → completed, done items only)</div>
            <div class="h3 mb-0">{{ $kpis['avg_cycle_time_hours'] !== null ? number_format($kpis['avg_cycle_time_hours'], 1).' h' : '—' }}</div>
        </div>
    </div>
</div>

<div class="taskops-card p-3 mb-4" id="taskops-saved-views-root">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-2">
        <div>
            <span class="font-weight-bold"><i class="fas fa-bookmark me-1"></i> Saved report views</span>
            <span class="small text-ops-muted d-block">Stored in this browser only (localStorage).</span>
        </div>
    </div>
    <div class="form-row align-items-end">
        <div class="col-md-5 mb-2 mb-md-0">
            <label class="small text-ops-muted d-block">Name for current filters</label>
            <input type="text" id="taskops-saved-view-name" class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="e.g. Open high priority this month" maxlength="80" autocomplete="off">
        </div>
        <div class="col-md-auto mb-2 mb-md-0">
            <label class="small text-ops-muted d-block d-md-none">&nbsp;</label>
            <button type="button" class="btn btn-sm btn-outline-light" id="taskops-saved-view-save">Save current filters</button>
        </div>
    </div>
    <ul class="list-unstyled mb-0 mt-3 small" id="taskops-saved-view-list"></ul>
</div>

<form method="get" action="{{ route('taskops.reports.index') }}" class="taskops-card p-3 mb-4">
    <div class="form-row align-items-end">
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Domain</label>
            <select name="domain" class="form-control form-control-sm bg-dark text-light border-secondary">
                <option value="all" @selected(request('domain','all')==='all' || request('domain')==='')>All</option>
                @foreach($workDomains ?? [] as $key => $label)
                    <option value="{{ $key }}" @selected(request('domain')===$key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Status</label>
            <select name="status" class="form-control form-control-sm bg-dark text-light border-secondary">
                <option value="">Any</option>
                @foreach(config('taskops.statuses', []) as $s)
                    <option value="{{ $s }}" @selected(request('status')==$s)>{{ str_replace('_',' ', $s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Priority</label>
            <select name="priority" class="form-control form-control-sm bg-dark text-light border-secondary">
                <option value="">Any</option>
                @foreach(config('taskops.priorities', []) as $p)
                    <option value="{{ $p }}" @selected(request('priority')==$p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Assignee</label>
            <select name="assignee_id" class="form-control form-control-sm bg-dark text-light border-secondary">
                <option value="">Any</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected((string)request('assignee_id')===(string)$u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Created from</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm bg-dark text-light border-secondary">
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Created to</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm bg-dark text-light border-secondary">
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted d-block">&nbsp;</label>
            <button type="submit" class="btn btn-sm btn-outline-light btn-block">Apply filters</button>
        </div>
    </div>
</form>

<h2 class="h5 font-weight-bold mb-3">Visual analytics</h2>
<p class="text-ops-muted small mb-3">Charts follow the same filters as the table (status, domain, assignee, created date range, etc.). Trend lines group matching work items by calendar day.</p>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">By status</h3>
            <div style="max-height: 320px;"><canvas id="chart-status"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">By priority</h3>
            <div style="max-height: 320px;"><canvas id="chart-priority"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">Work domains (tags per item)</h3>
            <div style="max-height: 340px;"><canvas id="chart-domains"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">Linked subject type</h3>
            <div style="max-height: 340px;"><canvas id="chart-subjects"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">Top assignees (workload)</h3>
            <div style="max-height: 380px;"><canvas id="chart-assignees"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">Time logged by assignee</h3>
            <p class="text-ops-muted small mb-2">Sum of completed timer segments on tasks where each person is the <strong>assignee</strong> (same methodology as HR employee profile TaskOps card). This can differ from who pressed the timer.</p>
            <div style="max-height: 380px;"><canvas id="chart-time-assignee"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">Assignment coverage</h3>
            <div style="max-height: 280px;"><canvas id="chart-assignment"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">Recurring vs standard</h3>
            <div style="max-height: 280px;"><canvas id="chart-recurring"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">Top task templates</h3>
            <div style="max-height: 360px;"><canvas id="chart-templates"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">Items created per day</h3>
            <div style="max-height: 300px;"><canvas id="chart-created-trend"></canvas></div>
        </div>
    </div>
    <div class="col-lg-12 mb-4">
        <div class="taskops-card p-3">
            <h3 class="h6 font-weight-bold mb-3">Items completed per day (status = done)</h3>
            <div style="max-height: 300px;"><canvas id="chart-completed-trend"></canvas></div>
        </div>
    </div>
</div>

<h2 class="h5 font-weight-bold mb-3 mt-2">Detail table</h2>
<div class="card taskops-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 text-light">
                <thead>
                    <tr class="text-ops-muted small">
                        <th class="pl-4">Ref</th>
                        <th>Domains</th>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Assignee</th>
                        <th class="text-right">Expected (min)</th>
                        <th class="text-right">Time spent</th>
                        <th>Updated</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td class="pl-4"><a href="{{ route('taskops.work-items.show', $item) }}" class="text-ops-accent">{{ $item->reference }}</a></td>
                            <td class="small">@include('taskops::work-items.partials.domain-badges', ['workItem' => $item])</td>
                            <td>{{ \Illuminate\Support\Str::limit($item->title, 50) }}</td>
                            <td>{{ str_replace('_',' ', $item->status) }}</td>
                            <td>{{ $item->priority }}</td>
                            <td>{{ $item->assignee->name ?? '—' }}</td>
                            <td class="small text-right">{{ $item->expected_duration_minutes ?? '—' }}</td>
                            <td class="small text-right">{{ TaskOpsTimeFormat::secondsToLabel((int) ($item->time_spent_seconds ?? 0)) }}</td>
                            <td class="small">{{ $item->updated_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $items->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    const D = @json($chartData);
    const palette = ['#3ee0c8', '#f4a261', '#e76f51', '#8ce99a', '#6c8cff', '#c77dff', '#ffd166', '#a8b8d0', '#ff6b9d', '#95e1d3', '#38a3a5', '#e9c46a', '#2a9d8f'];
    const grid = 'rgba(139, 156, 179, 0.2)';
    const text = '#8b9cb3';

    function cycleColors(n) {
        const out = [];
        for (let i = 0; i < n; i++) out.push(palette[i % palette.length]);
        return out;
    }

    function fmtSeconds(s) {
        s = Math.round(Number(s) || 0);
        if (s < 60) return s + 's';
        const m = Math.floor(s / 60);
        if (m < 60) return m + 'm';
        const h = Math.floor(m / 60);
        const rm = m % 60;
        return h + 'h ' + rm + 'm';
    }

    const commonOpts = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: { color: text, boxWidth: 12 },
            },
        },
        scales: {},
    };

    function doughnut(id, labels, values) {
        const ctx = document.getElementById(id);
        if (!ctx) return;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{ data: values, backgroundColor: cycleColors(labels.length), borderWidth: 0 }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { color: text, boxWidth: 10 } } },
            },
        });
    }

    function barV(id, labels, values, label) {
        const ctx = document.getElementById(id);
        if (!ctx) return;
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: label || 'Count',
                    data: values,
                    backgroundColor: cycleColors(values.length).map(function (c) { return c + 'cc'; }),
                    borderColor: palette[0],
                    borderWidth: 1,
                }],
            },
            options: {
                ...commonOpts,
                scales: {
                    x: { ticks: { color: text }, grid: { color: grid } },
                    y: { beginAtZero: true, ticks: { color: text, precision: 0 }, grid: { color: grid } },
                },
            },
        });
    }

    function barH(id, labels, values, label, tooltipCb) {
        const ctx = document.getElementById(id);
        if (!ctx) return;
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: label || 'Count',
                    data: values,
                    backgroundColor: cycleColors(values.length).map(function (c) { return c + 'cc'; }),
                    borderColor: palette[0],
                    borderWidth: 1,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: tooltipCb || {},
                    },
                },
                scales: {
                    x: { beginAtZero: true, ticks: { color: text, precision: 0 }, grid: { color: grid } },
                    y: { ticks: { color: text }, grid: { display: false } },
                },
            },
        });
    }

    function lineChart(id, labels, values, label) {
        const ctx = document.getElementById(id);
        if (!ctx) return;
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: values,
                    borderColor: '#3ee0c8',
                    backgroundColor: 'rgba(62, 224, 200, 0.12)',
                    fill: true,
                    tension: 0.25,
                    pointRadius: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: text } } },
                scales: {
                    x: { ticks: { color: text, maxRotation: 45 }, grid: { color: grid } },
                    y: { beginAtZero: true, ticks: { color: text, precision: 0 }, grid: { color: grid } },
                },
            },
        });
    }

    doughnut('chart-status', D.status.labels, D.status.values);
    barV('chart-priority', D.priority.labels, D.priority.values, 'Items');
    barV('chart-domains', D.domains.labels, D.domains.values, 'Items');
    barV('chart-subjects', D.subjects.labels, D.subjects.values, 'Items');
    barH('chart-assignees', D.assignees.labels, D.assignees.values, 'Open items');
    barH('chart-time-assignee', D.timeByAssignee.labels, D.timeByAssignee.values, 'Seconds', {
        label: function (ctx) {
            const v = ctx.raw;
            return fmtSeconds(v);
        },
    });
    doughnut('chart-assignment', D.assignment.labels, D.assignment.values);
    doughnut('chart-recurring', D.recurring.labels, D.recurring.values);
    barH('chart-templates', D.templates.labels, D.templates.values, 'Items');
    lineChart('chart-created-trend', D.createdTrend.labels, D.createdTrend.values, 'Created');
    lineChart('chart-completed-trend', D.completedTrend.labels, D.completedTrend.values, 'Completed');
})();

(function () {
    var KEY = 'taskops_report_views_v1';
    var listEl = document.getElementById('taskops-saved-view-list');
    var saveBtn = document.getElementById('taskops-saved-view-save');
    var nameInput = document.getElementById('taskops-saved-view-name');
    if (!listEl || !saveBtn) return;

    function loadList() {
        try {
            return JSON.parse(localStorage.getItem(KEY) || '[]');
        } catch (e) {
            return [];
        }
    }
    function saveList(list) {
        localStorage.setItem(KEY, JSON.stringify(list));
    }
    function escapeHtml(s) {
        var d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }
    var reportsBase = @json(route('taskops.reports.index'));

    function render() {
        var items = loadList();
        listEl.innerHTML = '';
        if (!items.length) {
            var empty = document.createElement('li');
            empty.className = 'text-ops-muted';
            empty.textContent = 'No saved views yet. Apply filters below, name them, and click Save.';
            listEl.appendChild(empty);
            return;
        }
        items.forEach(function (entry) {
            var li = document.createElement('li');
            li.className = 'd-flex flex-wrap align-items-center justify-content-between py-2 border-bottom border-secondary';
            var left = document.createElement('span');
            left.innerHTML = escapeHtml(entry.name);
            var right = document.createElement('span');
            var loadBtn = document.createElement('button');
            loadBtn.type = 'button';
            loadBtn.className = 'btn btn-link btn-sm text-ops-accent p-0 mr-3';
            loadBtn.textContent = 'Load';
            loadBtn.addEventListener('click', function () {
                var q = entry.query || '';
                window.location.href = reportsBase + (q ? ('?' + q) : '');
            });
            var delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'btn btn-link btn-sm text-danger p-0';
            delBtn.textContent = 'Delete';
            delBtn.addEventListener('click', function () {
                saveList(loadList().filter(function (x) { return x.id !== entry.id; }));
                render();
            });
            right.appendChild(loadBtn);
            right.appendChild(delBtn);
            li.appendChild(left);
            li.appendChild(right);
            listEl.appendChild(li);
        });
    }

    saveBtn.addEventListener('click', function () {
        var name = (nameInput && nameInput.value) ? nameInput.value.trim() : '';
        if (!name) {
            alert('Enter a name for this saved view.');
            return;
        }
        var query = window.location.search.replace(/^\?/, '');
        var id = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now());
        var next = loadList().concat([{ id: id, name: name, query: query }]);
        saveList(next);
        if (nameInput) nameInput.value = '';
        render();
    });

    render();
})();

(function () {
    var snapEl = document.getElementById('taskops-report-kpi-snapshot');
    var deltaEl = document.getElementById('taskops-report-kpi-delta');
    var copyBtn = document.getElementById('taskops-report-copy-url');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var url = window.location.href;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    copyBtn.textContent = 'Copied!';
                    setTimeout(function () {
                        copyBtn.innerHTML = '<i class="fas fa-link me-1"></i> Copy link';
                    }, 1600);
                });
            } else {
                window.prompt('Copy URL', url);
            }
        });
    }
    if (!snapEl || !deltaEl) return;
    var curr;
    try {
        curr = JSON.parse(snapEl.textContent || '{}');
    } catch (e) {
        return;
    }
    var q = window.location.search.replace(/^\?/, '') || '_default';
    var storageKey = 'taskops_report_kpi_last_v1_' + q;
    var prevRaw = localStorage.getItem(storageKey);
    if (prevRaw) {
        try {
            var prev = JSON.parse(prevRaw);
            var parts = [];
            ['total', 'open', 'overdue', 'done', 'unassigned'].forEach(function (k) {
                var a = Number(prev[k] || 0);
                var b = Number(curr[k] || 0);
                if (a !== b) {
                    parts.push(k + ': ' + a + ' → ' + b + ' (' + (b >= a ? '+' : '') + (b - a) + ')');
                }
            });
            if (parts.length) {
                deltaEl.classList.remove('d-none');
                deltaEl.innerHTML = '<div class="small text-ops-muted mb-1 font-weight-bold">Since your last visit with these filters</div><div class="text-light small">' + parts.map(function (p) {
                    return '<div>' + p + '</div>';
                }).join('') + '</div>';
            }
        } catch (err) {}
    }
    localStorage.setItem(storageKey, JSON.stringify(curr));
})();
</script>
@endpush
