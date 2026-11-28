@extends('poa::layouts.master')

@section('title', 'POA Intelligence Report')

@section('styles')
<style>
    .report-hero {
        background: linear-gradient(135deg, #1e3c72 0%, #667eea 45%, #764ba2 100%);
        border-radius: 20px;
        color: #fff;
        padding: 1.75rem 2rem;
        margin-bottom: 1.25rem;
        position: relative;
        overflow: hidden;
    }
    .report-hero::after {
        content: '';
        position: absolute;
        right: -40px; top: -40px;
        width: 220px; height: 220px;
        background: radial-gradient(circle, rgba(255,255,255,.18), transparent 70%);
        border-radius: 50%;
    }
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: .85rem;
        margin-bottom: 1.25rem;
    }
    .kpi-card {
        background: #fff;
        border-radius: 16px;
        padding: 1rem 1.1rem;
        box-shadow: 0 8px 24px rgba(30,60,114,.08);
        border: 1px solid rgba(102,126,234,.08);
        transition: transform .25s ease, box-shadow .25s ease;
    }
    .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(102,126,234,.18); }
    .kpi-card .kpi-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: #8892a6; font-weight: 700; }
    .kpi-card .kpi-value { font-size: 1.65rem; font-weight: 800; color: #1a1a2e; line-height: 1.2; }
    .kpi-card .kpi-meta { font-size: .78rem; color: #6c757d; }
    .kpi-card.accent-signed { border-top: 3px solid #43e97b; }
    .kpi-card.accent-pending { border-top: 3px solid #f6d365; }
    .kpi-card.accent-rate { border-top: 3px solid #667eea; }
    .kpi-card.accent-growth { border-top: 3px solid #f093fb; }
    .filter-card {
        background: #fff;
        border-radius: 16px;
        padding: 1.1rem 1.25rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 6px 20px rgba(0,0,0,.06);
    }
    .insight-card {
        border-radius: 16px;
        padding: 1rem 1.15rem;
        background: #fff;
        border-left: 4px solid var(--tone, #667eea);
        box-shadow: 0 6px 18px rgba(0,0,0,.05);
        height: 100%;
    }
    .insight-card .insight-title { font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #8892a6; font-weight: 700; }
    .insight-card .insight-value { font-size: 1.05rem; font-weight: 700; color: #1a1a2e; margin: .25rem 0; word-break: break-word; }
    .chart-card {
        background: #fff;
        border-radius: 16px;
        padding: 1.15rem;
        box-shadow: 0 6px 20px rgba(0,0,0,.06);
        height: 100%;
    }
    .chart-card h6 { font-weight: 700; margin-bottom: .85rem; color: #1a1a2e; }
    .chart-wrap { position: relative; height: 260px; }
    .matrix-table th, .matrix-table td { text-align: center; vertical-align: middle; font-size: .85rem; }
    .matrix-heat {
        border-radius: 8px;
        padding: .35rem .5rem;
        font-weight: 700;
        display: inline-block; min-width: 2.2rem;
    }
    .prob-bar {
        height: 8px;
        border-radius: 999px;
        background: #eef0f5;
        overflow: hidden;
    }
    .prob-bar > span {
        display: block; height: 100%;
        background: linear-gradient(90deg, #667eea, #764ba2);
        border-radius: 999px;
    }
    .status-pill {
        display: inline-block;
        padding: .2rem .65rem;
        border-radius: 999px;
        font-size: .75rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .status-draft { background: #eef2ff; color: #4338ca; }
    .status-generated { background: #fff7ed; color: #c2410c; }
    .status-signed { background: #ecfdf5; color: #047857; }
    .status-cancelled { background: #fef2f2; color: #b91c1c; }
    .section-title {
        font-size: .8rem;
        text-transform: uppercase;
        letter-spacing: .08em;
        color: #8892a6;
        font-weight: 800;
        margin: 1.5rem 0 .75rem;
    }
</style>
@endsection

@section('content')
@php
    $t = $totals;
    $q = array_filter($filters, fn ($v) => $v !== null && $v !== '' && $v !== false && $v !== []);
@endphp

<div class="report-hero animate__animated animate__fadeInDown">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 position-relative" style="z-index:1">
        <div>
            <div class="small text-white-50 mb-1"><i class="bi bi-radar"></i> POA Intelligence</div>
            <h2 class="mb-1">Probability &amp; Performance Report</h2>
            <p class="mb-0 opacity-75">Every dimension of your Power of Attorney pipeline — status, modules, agents, jurisdictions, and conversion odds.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @can('poa-report-export')
            <a href="{{ route('poa.reports.export', request()->query()) }}" class="btn btn-light rounded-pill px-3">
                <i class="bi bi-download"></i> Export CSV
            </a>
            @endcan
            <a href="{{ route('poa.dashboard') }}" class="btn btn-outline-light rounded-pill px-3">Dashboard</a>
        </div>
    </div>
</div>

<form method="GET" action="{{ route('poa.reports.index') }}" class="filter-card">
    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">From</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">To</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Type</label>
            <select name="type_id" class="form-select form-select-sm select2" data-allow-clear="true">
                <option value="">All types</option>
                @foreach($filter_options['types'] as $type)
                    <option value="{{ $type->id }}" @selected($filters['type_id'] == $type->id)>{{ $type->name_en }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Source</label>
            <select name="source_module" class="form-select form-select-sm select2" data-allow-clear="true">
                <option value="">All modules</option>
                @foreach($filter_options['modules'] as $mod)
                    <option value="{{ $mod['code'] }}" @selected($filters['source_module'] === $mod['code'])>{{ $mod['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Country</label>
            <select name="country_id" class="form-select form-select-sm select2" data-allow-clear="true">
                <option value="">All countries</option>
                @foreach($filter_options['countries'] as $c)
                    <option value="{{ $c->id }}" @selected($filters['country_id'] == $c->id)>{{ $c->country_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Agent</label>
            <select name="agent_id" class="form-select form-select-sm select2" data-allow-clear="true">
                <option value="">All agents</option>
                @foreach($filter_options['agents'] as $a)
                    <option value="{{ $a->id }}" @selected($filters['agent_id'] == $a->id)>{{ \Illuminate\Support\Str::limit($a->name_en, 28) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Action</label>
            <select name="action_id" class="form-select form-select-sm select2" data-allow-clear="true">
                <option value="">All actions</option>
                @foreach($filter_options['actions'] as $a)
                    <option value="{{ $a->id }}" @selected($filters['action_id'] == $a->id)>{{ $a->label_en }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Subject</label>
            <select name="subject_id" class="form-select form-select-sm select2" data-allow-clear="true">
                <option value="">All subjects</option>
                @foreach($filter_options['subjects'] as $s)
                    <option value="{{ $s->id }}" @selected($filters['subject_id'] == $s->id)>{{ $s->label_en }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Creator</label>
            <select name="created_by" class="form-select form-select-sm select2" data-allow-clear="true">
                <option value="">All creators</option>
                @foreach($filter_options['creators'] as $u)
                    <option value="{{ $u->id }}" @selected($filters['created_by'] == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1 d-block">Status</label>
            <div class="d-flex flex-wrap gap-2">
                @foreach($filter_options['statuses'] as $st)
                    <label class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="checkbox" name="statuses[]" value="{{ $st }}"
                               @checked(in_array($st, $filters['statuses'], true))>
                        <span class="form-check-label small">{{ ucfirst($st) }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="col-md-2">
            <div class="form-check mt-3">
                <input class="form-check-input" type="checkbox" name="signed_only" value="1" id="signedOnly" @checked($filters['signed_only'])>
                <label class="form-check-label small" for="signedOnly">Signed only</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="multi_agent" value="1" id="multiAgent" @checked($filters['multi_agent'])>
                <label class="form-check-label small" for="multiAgent">Multi-agent only</label>
            </div>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-poa btn-sm flex-fill"><i class="bi bi-funnel"></i> Apply</button>
            <a href="{{ route('poa.reports.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </div>
</form>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Total POAs</div>
        <div class="kpi-value">{{ number_format($t['total']) }}</div>
        <div class="kpi-meta">In selected universe</div>
    </div>
    <div class="kpi-card accent-signed">
        <div class="kpi-label">Signed</div>
        <div class="kpi-value">{{ number_format($t['signed']) }}</div>
        <div class="kpi-meta">{{ $t['signature_rate'] }}% conversion</div>
    </div>
    <div class="kpi-card accent-pending">
        <div class="kpi-label">Pending</div>
        <div class="kpi-value">{{ number_format($t['pending']) }}</div>
        <div class="kpi-meta">{{ $t['draft'] }} draft · {{ $t['generated'] }} generated</div>
    </div>
    <div class="kpi-card accent-rate">
        <div class="kpi-label">Avg days to sign</div>
        <div class="kpi-value">{{ $t['avg_days_to_sign'] ?? '—' }}</div>
        <div class="kpi-meta">Created → signed</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Multi-agent</div>
        <div class="kpi-value">{{ number_format($t['multi_agent']) }}</div>
        <div class="kpi-meta">{{ $t['multi_agent_rate'] }}% jointly/separately</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Legalized / bilingual</div>
        <div class="kpi-value">{{ number_format($t['legalized']) }}</div>
        <div class="kpi-meta">{{ $t['legalized_rate'] }}% of total</div>
    </div>
    <div class="kpi-card accent-growth">
        <div class="kpi-label">This month</div>
        <div class="kpi-value">{{ number_format($t['this_month']) }}</div>
        <div class="kpi-meta">
            @if($t['month_growth'] >= 0)
                <span class="text-success">▲ {{ $t['month_growth'] }}%</span> vs last month
            @else
                <span class="text-danger">▼ {{ abs($t['month_growth']) }}%</span> vs last month
            @endif
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Cancelled</div>
        <div class="kpi-value">{{ number_format($t['cancelled']) }}</div>
        <div class="kpi-meta">{{ $t['total'] > 0 ? round(($t['cancelled'] / $t['total']) * 100, 1) : 0 }}% attrition</div>
    </div>
</div>

<div class="section-title">Insight radar</div>
<div class="row g-3 mb-2">
    @foreach($insights as $insight)
    <div class="col-md-4 col-lg-2">
        <div class="insight-card" style="--tone: {{ $insight['tone'] }}">
            <div class="insight-title"><i class="bi bi-{{ $insight['icon'] }}"></i> {{ $insight['title'] }}</div>
            <div class="insight-value">{{ $insight['value'] }}</div>
            <div class="small text-muted">{{ $insight['meta'] }}</div>
        </div>
    </div>
    @endforeach
</div>

<div class="section-title">Distribution probabilities</div>
<div class="row g-3 mb-2">
    <div class="col-lg-4">
        <div class="chart-card">
            <h6><i class="bi bi-pie-chart text-primary"></i> Status mix</h6>
            <div class="chart-wrap"><canvas id="chartStatus"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="chart-card">
            <h6><i class="bi bi-layers text-primary"></i> POA types</h6>
            <div class="chart-wrap"><canvas id="chartType"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="chart-card">
            <h6><i class="bi bi-box-seam text-primary"></i> Source modules</h6>
            <div class="chart-wrap"><canvas id="chartSource"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-2">
    <div class="col-lg-8">
        <div class="chart-card">
            <h6><i class="bi bi-graph-up text-primary"></i> Creation vs signature trend</h6>
            <div class="chart-wrap" style="height:300px"><canvas id="chartTrend"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="chart-card">
            <h6><i class="bi bi-hourglass-split text-primary"></i> Duration profile</h6>
            <div class="chart-wrap"><canvas id="chartDuration"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-2">
    <div class="col-lg-6">
        <div class="chart-card">
            <h6><i class="bi bi-globe2 text-primary"></i> Top jurisdictions</h6>
            <div class="chart-wrap"><canvas id="chartCountry"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="chart-card">
            <h6><i class="bi bi-people text-primary"></i> Top appointed agents</h6>
            <div class="chart-wrap"><canvas id="chartAgent"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-2">
    <div class="col-lg-6">
        <div class="chart-card">
            <h6><i class="bi bi-list-check text-primary"></i> Action probability</h6>
            <div class="chart-wrap" style="height:320px"><canvas id="chartAction"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="chart-card">
            <h6><i class="bi bi-tags text-primary"></i> Subject matter coverage</h6>
            <div class="chart-wrap"><canvas id="chartSubject"></canvas></div>
            <div class="mt-3">
                @php $maxSubject = max(1, (int) ($by_subject->max('total') ?? 1)); @endphp
                @foreach($by_subject as $row)
                <div class="d-flex justify-content-between small mb-1">
                    <span>{{ $row['label'] }}</span>
                    <strong>{{ $row['total'] }}</strong>
                </div>
                <div class="prob-bar mb-2"><span style="width: {{ round(($row['total'] / $maxSubject) * 100) }}%"></span></div>
                @endforeach
                @if($by_subject->isEmpty())
                    <div class="text-muted small">No subject matter data for this filter set.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="section-title">Cross-probability matrices</div>
<div class="row g-3 mb-2">
    <div class="col-lg-6">
        <div class="chart-card">
            <h6>Status × Type</h6>
            <div class="table-responsive">
                <table class="table table-sm matrix-table mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            @foreach($status_type_matrix['types'] as $type)
                                <th>{{ $type }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($status_type_matrix['statuses'] as $status)
                        <tr>
                            <th class="text-start">{{ ucfirst($status) }}</th>
                            @foreach($status_type_matrix['types'] as $type)
                                @php $val = $status_type_matrix['cells'][$status][$type] ?? 0; $alpha = $t['total'] > 0 ? min(.85, $val / max(1, $t['total']) + .12) : .12; @endphp
                                <td><span class="matrix-heat" style="background: rgba(102,126,234,{{ $alpha }}); color: {{ $val ? '#fff' : '#8892a6' }}">{{ $val }}</span></td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(empty($status_type_matrix['types']))
                <p class="text-muted small mb-0 mt-2">No matrix data yet.</p>
            @endif
        </div>
    </div>
    <div class="col-lg-6">
        <div class="chart-card">
            <h6>Source × Status</h6>
            <div class="table-responsive">
                <table class="table table-sm matrix-table mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            @foreach($source_status_matrix['statuses'] as $status)
                                <th>{{ ucfirst($status) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($source_status_matrix['sources'] as $source)
                        <tr>
                            <th class="text-start">{{ $source === 'unspecified' ? 'Unspecified' : ucfirst(str_replace('_',' ',$source)) }}</th>
                            @foreach($source_status_matrix['statuses'] as $status)
                                @php $val = $source_status_matrix['cells'][$source][$status] ?? 0; $alpha = $t['total'] > 0 ? min(.85, $val / max(1, $t['total']) + .12) : .12; @endphp
                                <td><span class="matrix-heat" style="background: rgba(67,233,123,{{ $alpha }}); color: {{ $val ? '#0f5132' : '#8892a6' }}">{{ $val }}</span></td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(empty($source_status_matrix['sources']))
                <p class="text-muted small mb-0 mt-2">No matrix data yet.</p>
            @endif
        </div>
    </div>
</div>

<div class="section-title">Creators &amp; recent activity</div>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="chart-card">
            <h6><i class="bi bi-person-workspace text-primary"></i> By creator</h6>
            <div class="chart-wrap"><canvas id="chartCreator"></canvas></div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="chart-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0"><i class="bi bi-clock-history text-primary"></i> Recent documents</h6>
                <span class="small text-muted">Top 25 in filter</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Type</th>
                            <th>Applicant</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recent as $doc)
                        <tr>
                            <td><code class="small">{{ $doc->reference }}</code></td>
                            <td class="small">{{ $doc->type->name_en ?? '—' }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($doc->applicant_name, 28) }}</td>
                            <td><span class="status-pill status-{{ $doc->status }}">{{ $doc->status }}</span></td>
                            <td class="small text-muted">{{ $doc->created_at?->format('M d, Y') }}</td>
                            <td><a href="{{ route('poa.documents.show', $doc->reference) }}" class="btn btn-sm btn-outline-primary rounded-pill">Open</a></td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-muted text-center py-4">No documents match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function() {
    const palette = ['#667eea','#43e97b','#f093fb','#4facfe','#fa709a','#fee140','#30cfd0','#a18cd1','#f6d365','#96fbc4'];
    const chartDefaults = { responsive: true, maintainAspectRatio: false };

    function doughnut(id, rows) {
        const el = document.getElementById(id);
        if (!el) return;
        new Chart(el, {
            type: 'doughnut',
            data: {
                labels: rows.map(r => r.label),
                datasets: [{ data: rows.map(r => r.total), backgroundColor: palette, borderWidth: 0 }]
            },
            options: { ...chartDefaults, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
        });
    }

    function bar(id, rows, horizontal) {
        const el = document.getElementById(id);
        if (!el) return;
        new Chart(el, {
            type: 'bar',
            data: {
                labels: rows.map(r => r.label),
                datasets: [{
                    data: rows.map(r => r.total),
                    backgroundColor: palette,
                    borderRadius: 8,
                    maxBarThickness: 28
                }]
            },
            options: {
                ...chartDefaults,
                indexAxis: horizontal ? 'y' : 'x',
                plugins: { legend: { display: false } },
                scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    doughnut('chartStatus', @json($by_status));
    doughnut('chartType', @json($by_type));
    doughnut('chartSource', @json($by_source));
    doughnut('chartDuration', @json($by_duration));
    bar('chartCountry', @json($by_country), true);
    bar('chartAgent', @json($by_agent), true);
    bar('chartAction', @json($by_action), true);
    bar('chartCreator', @json($by_creator), true);

    const subjectRows = @json($by_subject);
    const subjectEl = document.getElementById('chartSubject');
    if (subjectEl) {
        new Chart(subjectEl, {
            type: 'polarArea',
            data: {
                labels: subjectRows.map(r => r.label),
                datasets: [{ data: subjectRows.map(r => r.total), backgroundColor: palette.map(c => c + 'cc') }]
            },
            options: { ...chartDefaults, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
        });
    }

    const monthly = @json($monthly);
    const trendEl = document.getElementById('chartTrend');
    if (trendEl) {
        new Chart(trendEl, {
            type: 'line',
            data: {
                labels: monthly.labels,
                datasets: [
                    {
                        label: 'Created',
                        data: monthly.created,
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102,126,234,.15)',
                        fill: true,
                        tension: .35,
                        pointRadius: 3
                    },
                    {
                        label: 'Signed',
                        data: monthly.signed,
                        borderColor: '#43e97b',
                        backgroundColor: 'rgba(67,233,123,.12)',
                        fill: true,
                        tension: .35,
                        pointRadius: 3
                    }
                ]
            },
            options: {
                ...chartDefaults,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } }
            }
        });
    }
})();
</script>
@endsection
