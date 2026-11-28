@extends('trademarks::layouts.master')

@section('title', 'Trademark Statistics - Clients & Associates')

@php
    $query = fn (array $overrides = []) => array_filter(array_merge([
        'sheet' => $filters['sheet'],
        'year' => $filters['year'],
        'procedure' => $filters['procedure'],
        'hide_empty' => $filters['hide_empty'] ? 1 : 0,
    ], $overrides), fn ($v) => $v !== null && $v !== '');

    $total = $relations['total'];
    $topShare = function (array $rows, int $n) use ($total): float {
        return $total > 0 ? round(array_sum(array_column(array_slice($rows, 0, $n), 'total')) * 100 / $total, 1) : 0.0;
    };

    $tabs = [
        'clients' => ['label' => 'Clients', 'party' => 'Client', 'param' => 'client', 'icon' => 'fa-user-tie'],
        'associates' => ['label' => 'Associates', 'party' => 'Associate', 'param' => 'associate', 'icon' => 'fa-handshake'],
    ];

    $link = function (int $n, string $param, int $id, ?int $month) use ($query): string {
        if ($n === 0) {
            return '<span class="tm-rel-zero">–</span>';
        }
        $url = route('trademarks.statistics.records', $query([$param => $id, 'month' => $month, 'from_relations' => 1]));

        return '<a href="' . e($url) . '" class="tm-num-link" title="Show the trademarks">' . number_format($n) . '</a>';
    };

    $chartData = [];
    foreach ($tabs as $key => $tab) {
        $top = array_slice($relations[$key], 0, 10);
        $chartData[$key] = ['labels' => array_column($top, 'name'), 'values' => array_column($top, 'total')];
    }
    $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
@endphp

@section('content')
<div class="container-fluid tm-rel py-3">

    <div class="tm-rel-hero">
        <div>
            <h3 class="mb-1"><i class="fas fa-users mr-2"></i>Clients &amp; Associates</h3>
            <div class="tm-rel-chips">
                <span class="tm-rel-chip">{{ $context['sheet_label'] }}</span>
                <span class="tm-rel-chip">{{ $context['date_label'] }}</span>
                <span class="tm-rel-chip">{{ $filters['year'] }}</span>
                <span class="tm-rel-chip">{{ $context['procedure_label'] }}</span>
            </div>
        </div>
        <div class="tm-rel-actions">
            <a href="{{ route('trademarks.statistics.index', $query()) }}" class="btn btn-outline-light font-weight-bold">
                <i class="fas fa-arrow-left mr-1"></i> Back to statistics
            </a>
            @can('trademark-statistics-export')
                <a href="{{ route('trademarks.statistics.relations.export', $query()) }}" class="btn btn-light font-weight-bold">
                    <i class="fas fa-file-excel text-success mr-1"></i> Excel
                </a>
                <a href="{{ route('trademarks.statistics.relations.export', $query(['format' => 'pdf'])) }}" class="btn btn-light font-weight-bold">
                    <i class="fas fa-file-pdf text-danger mr-1"></i> PDF
                </a>
            @endcan
        </div>
    </div>

    <div class="tm-rel-tabs">
        @foreach ($sheets as $key => $sheet)
            <a class="tm-rel-tab {{ $filters['sheet'] === $key ? 'active' : '' }}"
               href="{{ route('trademarks.statistics.relations', $query(['sheet' => $key, 'procedure' => null])) }}">{{ $sheet['label'] }}</a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('trademarks.statistics.relations') }}" class="tm-rel-filters" id="tmRelFilters">
        <input type="hidden" name="sheet" value="{{ $filters['sheet'] }}">
        <input type="hidden" name="hide_empty" value="{{ $filters['hide_empty'] ? 1 : 0 }}">
        <div>
            <label>Year</label>
            <select name="year" class="form-control tm-auto">
                @foreach ($years as $year)
                    <option value="{{ $year }}" @selected($year === $filters['year'])>{{ $year }}</option>
                @endforeach
            </select>
        </div>
        <div class="tm-rel-grow">
            <label>Procedure</label>
            <select name="procedure" class="form-control tm-auto">
                <option value="">{{ \Modules\TradeMarks\Support\TrademarkStatisticsLayout::groupLabels()[$sheets[$filters['sheet']]['group']] }} (all)</option>
                @foreach ($procedures as $id => $name)
                    <option value="{{ $id }}" @selected($id === $filters['procedure'])>{{ $name }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="tm-rel-kpis">
        <div class="tm-rel-kpi">
            <div class="tm-rel-kpi-label">Total {{ $filters['year'] }}</div>
            <div class="tm-rel-kpi-value">{{ number_format($total) }}</div>
            <div class="tm-rel-kpi-note">same total as the statistics sheet</div>
        </div>
        @foreach ($tabs as $key => $tab)
            @php $top = $relations[$key][0] ?? null; @endphp
            <div class="tm-rel-kpi">
                <div class="tm-rel-kpi-label">{{ $tab['label'] }}</div>
                <div class="tm-rel-kpi-value">{{ number_format(count($relations[$key])) }}</div>
                <div class="tm-rel-kpi-note">top 10 hold {{ $topShare($relations[$key], 10) }}%</div>
            </div>
            <div class="tm-rel-kpi">
                <div class="tm-rel-kpi-label">Top {{ strtolower($tab['party']) }}</div>
                <div class="tm-rel-kpi-value tm-rel-kpi-name" title="{{ $top['name'] ?? '' }}">{{ $top['name'] ?? '—' }}</div>
                <div class="tm-rel-kpi-note">{{ $top ? number_format($top['total']) . ' · ' . $top['share'] . '% of the total' : '' }}</div>
            </div>
        @endforeach
    </div>

    @if ($total > 0)
        <div class="row">
            @foreach ($tabs as $key => $tab)
                <div class="col-lg-6 mb-3">
                    <div class="card tm-rel-card h-100">
                        <div class="card-header"><i class="fas {{ $tab['icon'] }} mr-1"></i> Top 10 {{ strtolower($tab['label']) }}</div>
                        <div class="card-body"><div style="height:{{ max(160, 32 * count($chartData[$key]['labels'])) }}px"><canvas id="tmRelChart-{{ $key }}"></canvas></div></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card tm-rel-card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
            <ul class="nav nav-pills" role="tablist">
                @foreach ($tabs as $key => $tab)
                    <li class="nav-item">
                        <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-toggle="pill" href="#tmRel-{{ $key }}" role="tab">
                            <i class="fas {{ $tab['icon'] }} mr-1"></i>{{ $tab['label'] }}
                            <span class="badge badge-light ml-1">{{ number_format(count($relations[$key])) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <input type="search" class="form-control form-control-sm tm-rel-search" id="tmRelSearch" placeholder="Search by name…">
        </div>
        <div class="card-body p-0">
            <div class="tab-content">
                @foreach ($tabs as $key => $tab)
                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tmRel-{{ $key }}" role="tabpanel">
                        <div class="table-responsive tm-rel-scroll">
                            <table class="table table-sm table-hover mb-0 tm-rel-table">
                                <thead>
                                    <tr>
                                        <th class="text-center">#</th>
                                        <th class="text-left">{{ $tab['party'] }}</th>
                                        @foreach ($months as $monthName)
                                            <th>{{ substr($monthName, 0, 3) }}</th>
                                        @endforeach
                                        <th class="tm-rel-total">Total</th>
                                        <th title="Distinct trademarks (a trademark filed twice counts once here)">Trademarks</th>
                                        <th>Countries</th>
                                        <th class="tm-rel-share-head">Share</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($relations[$key] as $row)
                                        <tr data-name="{{ mb_strtolower($row['name']) }}">
                                            <td class="text-center text-muted">{{ $loop->iteration }}</td>
                                            <td class="text-left font-weight-bold tm-rel-name">{{ $row['name'] }}</td>
                                            @foreach ($row['months'] as $m => $n)
                                                <td>{!! $link($n, $tab['param'], $row['id'], $m) !!}</td>
                                            @endforeach
                                            <td class="tm-rel-total">{!! $link($row['total'], $tab['param'], $row['id'], null) !!}</td>
                                            <td>{{ number_format($row['trademarks']) }}</td>
                                            <td>{{ number_format($row['countries']) }}</td>
                                            <td class="tm-rel-share">
                                                <div class="tm-rel-bar"><span style="width:{{ min(100, $row['share']) }}%"></span></div>
                                                <small>{{ $row['share'] }}%</small>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="19" class="text-center text-muted py-4">No trademarks are counted for this selection.</td></tr>
                                    @endforelse
                                </tbody>
                                @if ($relations[$key] !== [])
                                    <tfoot>
                                        <tr>
                                            <th></th>
                                            <th class="text-left">Total</th>
                                            @foreach (array_keys($months) as $m)
                                                <th>{{ number_format(array_sum(array_map(fn ($r) => $r['months'][$m], $relations[$key]))) }}</th>
                                            @endforeach
                                            <th class="tm-rel-grand">{{ number_format($total) }}</th>
                                            <th></th>
                                            <th></th>
                                            <th>100%</th>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="text-muted small mt-2">
        <i class="fas fa-info-circle mr-1"></i>
        Counted by the same rules as the statistics sheet ({{ $context['date_label'] }}), so the clients' total and the associates' total both equal the sheet total.
        "Trademarks" counts each trademark once even when it is counted more than once (for example filed twice). Click a number to see its trademarks.
    </div>
</div>
@endsection

@push('styles')
<style>
    .tm-rel-hero { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; padding:18px 22px; border-radius:12px; color:#fff; background:linear-gradient(120deg,#1F3864,#2E75B6); box-shadow:0 6px 18px rgba(31,56,100,.18); margin-bottom:14px; }
    .tm-rel-hero h3 { font-weight:700; }
    .tm-rel-chips { display:flex; flex-wrap:wrap; gap:6px; }
    .tm-rel-chip { background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.25); border-radius:20px; padding:2px 10px; font-size:.82rem; }
    .tm-rel-actions { display:flex; flex-wrap:wrap; gap:8px; }
    .tm-rel-tabs { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:12px; }
    .tm-rel-tab { padding:6px 14px; border-radius:20px; background:#fff; border:1px solid #d6deea; color:#1F3864; font-weight:600; font-size:.88rem; }
    .tm-rel-tab:hover { text-decoration:none; background:#f3f7fc; }
    .tm-rel-tab.active { background:#1F3864; color:#fff; border-color:#1F3864; }
    .tm-rel-filters { display:flex; flex-wrap:wrap; gap:12px; background:#fff; border:1px solid #e3e9f2; border-radius:10px; padding:10px 14px; margin-bottom:14px; }
    .tm-rel-filters label { font-size:.75rem; text-transform:uppercase; letter-spacing:.04em; color:#6B7A90; margin-bottom:2px; }
    .tm-rel-filters > div { min-width:140px; }
    .tm-rel-grow { flex:1; min-width:240px !important; }
    .tm-rel-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px; margin-bottom:14px; }
    .tm-rel-kpi { background:#fff; border:1px solid #e3e9f2; border-left:4px solid #2E75B6; border-radius:10px; padding:12px 14px; }
    .tm-rel-kpi-label { font-size:.75rem; text-transform:uppercase; letter-spacing:.04em; color:#6B7A90; }
    .tm-rel-kpi-value { font-size:1.6rem; font-weight:700; color:#1F3864; line-height:1.2; }
    .tm-rel-kpi-name { font-size:1.05rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .tm-rel-kpi-note { font-size:.78rem; color:#6B7A90; }
    .tm-rel-card { border:1px solid #e3e9f2; border-radius:10px; box-shadow:none; }
    .tm-rel-card .card-header { background:#fff; font-weight:700; color:#1F3864; }
    .tm-rel-card .nav-pills .nav-link.active { background:#1F3864; }
    .tm-rel-search { max-width:260px; }
    .tm-rel-scroll { max-height:70vh; overflow:auto; }
    .tm-rel-table th, .tm-rel-table td { text-align:center; vertical-align:middle; white-space:nowrap; font-size:.85rem; }
    .tm-rel-table thead th { position:sticky; top:0; z-index:2; background:#1F3864; color:#fff; border-color:#1F3864; }
    .tm-rel-table tfoot th { position:sticky; bottom:0; background:#2E75B6; color:#fff; }
    .tm-rel-table tfoot th.tm-rel-grand { background:#FFC000; color:#1F3864; }
    .tm-rel-table tbody tr:nth-child(even) { background:#f6f9fd; }
    .tm-rel-table td.tm-rel-total { background:#DDEBF7; font-weight:700; }
    .tm-rel-name { max-width:320px; overflow:hidden; text-overflow:ellipsis; color:#1F3864; }
    .tm-rel-zero { color:#c0c8d4; }
    .tm-rel-share { min-width:110px; }
    .tm-rel-bar { height:6px; background:#e8eef6; border-radius:3px; overflow:hidden; }
    .tm-rel-bar span { display:block; height:100%; background:#2E75B6; }
    .tm-num-link { font-weight:600; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var form = document.getElementById('tmRelFilters');
    form.querySelectorAll('.tm-auto').forEach(function (el) {
        el.addEventListener('change', function () { form.submit(); });
    });

    var search = document.getElementById('tmRelSearch');
    search.addEventListener('input', function () {
        var q = search.value.trim().toLowerCase();
        document.querySelectorAll('.tm-rel-table tbody tr[data-name]').forEach(function (tr) {
            tr.style.display = q === '' || tr.dataset.name.indexOf(q) !== -1 ? '' : 'none';
        });
    });

    if (typeof Chart === 'undefined') {
        return;
    }
    var data = {!! json_encode($chartData, $jsonFlags) !!};
    Object.keys(data).forEach(function (key) {
        var el = document.getElementById('tmRelChart-' + key);
        if (!el) { return; }
        new Chart(el.getContext('2d'), {
            type: 'horizontalBar',
            data: {
                labels: data[key].labels.map(function (l) { return l.length > 38 ? l.slice(0, 36) + '…' : l; }),
                datasets: [{ data: data[key].values, backgroundColor: key === 'clients' ? '#2E75B6' : '#C55A11', barThickness: 16 }]
            },
            options: {
                maintainAspectRatio: false,
                legend: { display: false },
                scales: { xAxes: [{ ticks: { beginAtZero: true, precision: 0 } }], yAxes: [{ gridLines: { display: false } }] },
                tooltips: { callbacks: { title: function (items) { return data[key].labels[items[0].index]; } } }
            }
        });
    });
})();
</script>
@endpush
