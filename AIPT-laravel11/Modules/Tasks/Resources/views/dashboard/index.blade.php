@extends('tasks::layouts.app')

@section('title', 'Tasks · Dashboard')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="mb-1">Tasks Dashboard</h2>
            <div class="text-muted small">Cross-workspace operations overview</div>
        </div>
        <form method="get" class="d-flex gap-2 align-items-center">
            <select name="workspace_id" onchange="this.form.submit()" class="form-select form-select-sm" style="min-width: 220px;">
                <option value="0">All workspaces</option>
                @foreach($workspaces as $ws)
                    <option value="{{ $ws->id }}" @selected(($workspace?->id ?? 0) === $ws->id)>{{ $ws->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="tk-kpi mb-4">
        <div class="tk-kpi-card">
            <div class="label"><i class="fa-solid fa-list-check me-1"></i> Active</div>
            <div class="value">{{ number_format($stats['total_active']) }}</div>
            <div class="delta">Open tasks</div>
        </div>
        <div class="tk-kpi-card">
            <div class="label"><i class="fa-solid fa-check me-1"></i> Completed</div>
            <div class="value">{{ number_format($stats['total_completed']) }}</div>
            <div class="delta">All time</div>
        </div>
        <div class="tk-kpi-card">
            <div class="label" style="color:#ef4444"><i class="fa-solid fa-fire me-1"></i> Overdue</div>
            <div class="value">{{ number_format($stats['overdue']) }}</div>
            <div class="delta">Past due, not done</div>
        </div>
        <div class="tk-kpi-card">
            <div class="label" style="color:#f59e0b"><i class="fa-regular fa-clock me-1"></i> Due soon</div>
            <div class="value">{{ number_format($stats['due_soon']) }}</div>
            <div class="delta">Next 3 days</div>
        </div>
        <div class="tk-kpi-card">
            <div class="label"><i class="fa-solid fa-trophy me-1"></i> Done this week</div>
            <div class="value">{{ number_format($stats['completed_this_week']) }}</div>
            <div class="delta">Since Monday</div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="tk-card tk-card-padded">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="mb-0">Activity (last 14 days)</h5>
                    <span class="text-muted small">Created vs Completed</span>
                </div>
                <canvas id="chart-activity" height="100"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="tk-card tk-card-padded">
                <h5 class="mb-3">By status</h5>
                <canvas id="chart-status" height="180"></canvas>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="tk-card tk-card-padded">
                <h5 class="mb-3">By priority</h5>
                <canvas id="chart-priority" height="160"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="tk-card tk-card-padded">
                <h5 class="mb-3">Top assignees</h5>
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Name</th><th class="text-end">Open</th><th class="text-end text-danger">Overdue</th></tr></thead>
                    <tbody>
                        @forelse($stats['by_user'] as $u)
                            <tr>
                                <td>{{ $u->name }}</td>
                                <td class="text-end">{{ $u->c }}</td>
                                <td class="text-end text-danger">{{ $u->overdue }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted text-center py-3">No data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-12">
            <div class="tk-card tk-card-padded">
                <h5 class="mb-3">By department</h5>
                <div class="d-flex gap-2 flex-wrap">
                    @forelse($stats['by_department'] as $d)
                        <div class="tk-chip"><i class="fa-solid fa-building"></i> {{ $d->name }} <span class="badge bg-primary ms-1">{{ $d->c }}</span></div>
                    @empty
                        <span class="text-muted">No tasks tagged with departments yet.</span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="text-muted small mt-4">Snapshot computed at {{ $stats['computed_at'] }} (cached).</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const created = @json($stats['created_last_14d']);
        const completed = @json($stats['completed_last_14d']);
        const labels = [];
        const today = new Date();
        for (let i = 13; i >= 0; i--) {
            const d = new Date(today); d.setDate(today.getDate() - i);
            labels.push(d.toISOString().slice(0,10));
        }
        const cdata = labels.map(l => Number(created[l] || 0));
        const ddata = labels.map(l => Number(completed[l] || 0));

        const accent = getComputedStyle(document.documentElement).getPropertyValue('--tk-accent').trim() || '#6366f1';
        const accent2 = getComputedStyle(document.documentElement).getPropertyValue('--tk-accent-2').trim() || '#8b5cf6';

        new Chart(document.getElementById('chart-activity'), {
            type: 'line',
            data: {
                labels,
                datasets: [
                    { label: 'Created', data: cdata, borderColor: accent, backgroundColor: accent + '22', tension: 0.4, fill: true },
                    { label: 'Completed', data: ddata, borderColor: '#10b981', backgroundColor: '#10b98122', tension: 0.4, fill: true },
                ]
            },
            options: { plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true, precision: 0 } } }
        });

        const byStatus = @json($stats['by_status']);
        new Chart(document.getElementById('chart-status'), {
            type: 'doughnut',
            data: { labels: Object.keys(byStatus), datasets: [{ data: Object.values(byStatus), backgroundColor: ['#6366f1','#0dcaf0','#0d6efd','#6610f2','#dc3545','#198754','#94a3b8'] }] },
            options: { plugins: { legend: { position: 'bottom' } } }
        });

        const byPri = @json($stats['by_priority']);
        new Chart(document.getElementById('chart-priority'), {
            type: 'bar',
            data: { labels: Object.keys(byPri), datasets: [{ label: 'Tasks', data: Object.values(byPri), backgroundColor: [accent, accent2, '#f59e0b', '#ef4444', '#7f1d1d'] }] },
            options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, precision: 0 } } }
        });
    })();
</script>
@endpush
