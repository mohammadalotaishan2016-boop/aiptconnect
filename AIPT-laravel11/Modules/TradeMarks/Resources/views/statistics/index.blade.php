@extends('trademarks::layouts.master')

@section('title', 'Trademark Statistics')

@php
    $columns = [];
    foreach ($report['groups'] as $group) {
        foreach ($group['columns'] as $column) {
            $columns[] = $column;
        }
    }
    $hasGroupRow = count($report['groups']) > 1;

    $kpis = $charts['kpis'];
    $pace = $charts['pace'];
    $forecast = $charts['forecast'];
    $hasMomentum = count(array_filter($charts['monthly_change']['yoy'], fn ($v) => $v !== null)) + count(array_filter($charts['monthly_change']['mom'], fn ($v) => $v !== null)) > 0;
    $mosaicMax = max(array_column($charts['mosaic'], 'total') ?: [0]);
    $comparison = $charts['comparison'];
    $num = fn ($v) => $v === null ? '—' : number_format($v);

    $sheetIcons = [
        'general' => 'fa-globe-americas',
        'local_filing' => 'fa-flag',
        'international_filing' => 'fa-plane',
        'africa_filing' => 'fa-globe-africa',
        'renewal' => 'fa-redo-alt',
        'other_procedures' => 'fa-layer-group',
    ];
    $heat = function (int $value, int $max): string {
        if ($value === 0 || $max === 0) {
            return 'background:#f6f8fb;color:#b3bccb;';
        }
        $t = 0.12 + 0.88 * ($value / $max);
        $rgb = array_map(fn ($a, $b) => (int) round($a + ($b - $a) * $t), [234, 242, 251], [31, 56, 100]);

        return sprintf('background:rgb(%d,%d,%d);color:%s;', $rgb[0], $rgb[1], $rgb[2], $t > 0.55 ? '#fff' : '#1F3864');
    };

    $query = fn (array $overrides = []) => array_filter(array_merge([
        'sheet' => $filters['sheet'],
        'year' => $filters['year'],
        'procedure' => $filters['procedure'],
        'hide_empty' => $filters['hide_empty'] ? 1 : 0,
    ], $overrides), fn ($v) => $v !== null && $v !== '');

    $recordsLink = function (int $n, ?int $month, ?int $countryId) use ($query): string {
        if ($n === 0) {
            return number_format($n);
        }
        $url = route('trademarks.statistics.records', $query(['month' => $month, 'country' => $countryId]));

        return '<a href="' . e($url) . '" class="tm-num-link" title="Show the trademarks">' . number_format($n) . '</a>';
    };

    $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
    $chartPayload = json_encode(\Illuminate\Support\Arr::except($charts, ['countries']), $jsonFlags);
    $assistantFilterPayload = json_encode([
        'sheet' => $filters['sheet'],
        'year' => $filters['year'],
        'procedure' => $filters['procedure'],
        'hide_empty' => $filters['hide_empty'] ? 1 : 0,
    ], $jsonFlags);
    $assistantSuggestionPayload = json_encode($assistantSuggestions, $jsonFlags);
@endphp

@section('content')
<div class="container-fluid tm-dash">

    {{-- Hero --}}
    <div class="tm-hero">
        <div class="tm-hero-main">
            <div class="tm-hero-icon"><i class="fas fa-chart-pie"></i></div>
            <div>
                <h2 class="tm-hero-title">Trademark Statistics</h2>
                <div class="tm-hero-meta">
                    <span class="tm-chip"><i class="fas {{ $sheetIcons[$filters['sheet']] ?? 'fa-table' }} mr-1"></i>{{ $report['sheet_label'] }}</span>
                    <span class="tm-chip"><i class="fas fa-stamp mr-1"></i>{{ $report['date_label'] }}</span>
                    <span class="tm-chip"><i class="far fa-calendar-alt mr-1"></i>{{ $report['year'] }}</span>
                    <span class="tm-chip"><i class="fas fa-filter mr-1"></i>{{ $report['procedure_label'] ?? $report['group_label'] }}</span>
                    @if ($charts['data_through'])
                        <span class="tm-chip tm-chip-soft"><i class="fas fa-database mr-1"></i>Data through {{ $charts['data_through'] }}</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="tm-hero-actions">
            <button type="button" class="btn btn-warning font-weight-bold tm-open-bot" id="tmHeroAsk">
                <i class="fas fa-robot mr-1"></i> Ask Copilot
            </button>
            <a href="{{ route('trademarks.statistics.relations', $query()) }}" class="btn btn-light font-weight-bold">
                <i class="fas fa-users text-primary mr-1"></i> Clients &amp; Associates
            </a>
            @can('trademark-statistics-export')
                @if (in_array($filters['sheet'], $exportSheets, true))
                    <a href="{{ route('trademarks.statistics.export', $query(['scope' => 'sheet'])) }}" class="btn btn-light font-weight-bold">
                        <i class="fas fa-file-excel text-success mr-1"></i> Export sheet
                    </a>
                    <a href="{{ route('trademarks.statistics.export', $query(['scope' => 'sheet', 'format' => 'pdf'])) }}" class="btn btn-light font-weight-bold">
                        <i class="fas fa-file-pdf text-danger mr-1"></i> Sheet PDF
                    </a>
                @endif
                <a href="{{ route('trademarks.statistics.export', $query(['scope' => 'workbook', 'procedure' => null])) }}" class="btn btn-outline-light font-weight-bold"
                   title="All {{ count($exportSheets) }} sheets (without General) for {{ $filters['year'] }} by {{ $report['date_label'] }}">
                    <i class="fas fa-layer-group mr-1"></i> Full workbook
                </a>
                <a href="{{ route('trademarks.statistics.export', $query(['scope' => 'workbook', 'procedure' => null, 'format' => 'pdf'])) }}" class="btn btn-outline-light font-weight-bold"
                   title="All {{ count($exportSheets) }} sheets (without General) for {{ $filters['year'] }} as PDF">
                    <i class="fas fa-file-pdf mr-1"></i> Workbook PDF
                </a>
            @endcan
        </div>
    </div>

    {{-- Sheets --}}
    <div class="tm-tabs">
        @foreach ($sheets as $key => $sheet)
            <a class="tm-tab {{ $filters['sheet'] === $key ? 'active' : '' }}"
               href="{{ route('trademarks.statistics.index', $query(['sheet' => $key, 'procedure' => null])) }}">
                <i class="fas {{ $sheetIcons[$key] ?? 'fa-table' }}"></i><span>{{ $sheet['label'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('trademarks.statistics.index') }}" class="tm-filters" id="tmFilters">
        <input type="hidden" name="sheet" value="{{ $filters['sheet'] }}">
        <div class="tm-filter tm-filter-year">
            <label>Year</label>
            <select name="year" class="form-control select2 tm-auto" data-placeholder="Year">
                @foreach ($years as $year)
                    <option value="{{ $year }}" @selected($year === $filters['year'])>{{ $year }}</option>
                @endforeach
            </select>
        </div>
        <div class="tm-filter tm-filter-grow">
            <label>Procedure</label>
            <select name="procedure" class="form-control select2 tm-auto">
                <option value="">{{ $report['group_label'] }} (all)</option>
                @foreach ($procedures as $id => $name)
                    <option value="{{ $id }}" @selected($id === $filters['procedure'])>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="tm-filter">
            <label>&nbsp;</label>
            <div class="custom-control custom-switch pt-1">
                <input type="hidden" name="hide_empty" value="0">
                <input type="checkbox" class="custom-control-input tm-auto" id="hide_empty" name="hide_empty" value="1" @checked($filters['hide_empty'])>
                <label class="custom-control-label" for="hide_empty">Hide empty countries</label>
            </div>
        </div>
        <div class="tm-filter">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primary tm-apply"><i class="fas fa-sync-alt mr-1"></i> Apply</button>
        </div>
    </form>

    <div class="tm-definition">
        <i class="fas fa-info-circle mr-1"></i><strong>{{ $report['date_label'] }}:</strong> {{ $report['date_description'] }}
        Each Filing Date and each change to "Filed" counts once (one trademark is one country and one class). Approved and pending trademarks are included; deleted and rejected ones are excluded.
    </div>

    @foreach ($report['notices'] as $notice)
        <div class="tm-notice tm-notice-{{ $notice['level'] === 'warning' ? 'warning' : 'info' }}">
            <i class="fas {{ $notice['level'] === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle' }}"></i>
            <span>{{ $notice['text'] }}</span>
        </div>
    @endforeach

    {{-- KPIs --}}
    <div class="tm-kpis">
        <div class="tm-kpi tm-kpi-blue">
            <div class="tm-kpi-top">
                <span class="tm-kpi-label">Total {{ $report['year'] }}</span>
                <span class="tm-kpi-icon"><i class="fas fa-trademark"></i></span>
            </div>
            <div class="tm-kpi-value" data-count="{{ $report['grand_total'] }}">{{ $num($report['grand_total']) }}</div>
            <div class="tm-kpi-sub">{{ ucfirst($report['unit']) }}</div>
            <div class="tm-kpi-spark"><canvas id="tmSpark"></canvas></div>
        </div>

        <div class="tm-kpi {{ $comparison && $comparison['change_pct'] !== null ? ($comparison['change'] >= 0 ? 'tm-kpi-green' : 'tm-kpi-red') : 'tm-kpi-gray' }}">
            <div class="tm-kpi-top">
                <span class="tm-kpi-label">vs {{ $charts['previous_year'] }}</span>
                <span class="tm-kpi-icon"><i class="fas fa-exchange-alt"></i></span>
            </div>
            @if ($comparison && $comparison['change_pct'] !== null)
                <div class="tm-kpi-value">
                    <i class="fas {{ $comparison['change'] >= 0 ? 'fa-caret-up' : 'fa-caret-down' }}"></i>{{ number_format(abs($comparison['change_pct']), 1) }}%
                </div>
                <div class="tm-kpi-sub">{{ $comparison['period'] }}: {{ $num($comparison['current']) }} vs {{ $num($comparison['previous']) }}</div>
            @elseif ($comparison && !$comparison['reliable'])
                <div class="tm-kpi-value tm-kpi-value-sm">Not comparable</div>
                <div class="tm-kpi-sub">{{ $charts['previous_year'] }} records start {{ $charts['coverage_start'] }}</div>
            @else
                <div class="tm-kpi-value tm-kpi-value-sm">—</div>
                <div class="tm-kpi-sub">{{ $comparison ? 'No ' . $charts['previous_year'] . ' data for ' . $comparison['period'] : 'No complete month yet' }}</div>
            @endif
        </div>

        <div class="tm-kpi tm-kpi-purple">
            <div class="tm-kpi-top">
                <span class="tm-kpi-label">Projected {{ $report['year'] }}</span>
                <span class="tm-kpi-icon"><i class="fas fa-magic"></i></span>
            </div>
            @if ($forecast)
                <div class="tm-kpi-value" data-count="{{ $forecast['projected_total'] }}">{{ $num($forecast['projected_total']) }}</div>
                <div class="tm-kpi-sub">Range {{ $num($forecast['low']) }} – {{ $num($forecast['high']) }}</div>
            @else
                <div class="tm-kpi-value tm-kpi-value-sm">{{ $charts['completed_months'] >= 12 ? 'Year complete' : 'Not enough data' }}</div>
                <div class="tm-kpi-sub">{{ $charts['completed_months'] >= 12 ? 'Final total shown' : 'No history to forecast from' }}</div>
            @endif
        </div>

        <div class="tm-kpi tm-kpi-orange">
            <div class="tm-kpi-top">
                <span class="tm-kpi-label">Monthly average</span>
                <span class="tm-kpi-icon"><i class="fas fa-calendar-alt"></i></span>
            </div>
            <div class="tm-kpi-value" data-count="{{ $kpis['monthly_average'] ?? 0 }}">{{ $num($kpis['monthly_average']) }}</div>
            <div class="tm-kpi-sub">
                @if ($kpis['busiest_month'])
                    Peak: {{ $kpis['busiest_month'] }} ({{ $num($kpis['busiest_value']) }})
                @else
                    Over complete months
                @endif
            </div>
        </div>

        <div class="tm-kpi tm-kpi-teal">
            <div class="tm-kpi-top">
                <span class="tm-kpi-label">Active countries</span>
                <span class="tm-kpi-icon"><i class="fas fa-globe"></i></span>
            </div>
            <div class="tm-kpi-value" data-count="{{ $kpis['active_countries'] }}">{{ $num($kpis['active_countries']) }}</div>
            <div class="tm-kpi-sub">of {{ $num($kpis['listed_countries']) }} listed{{ $kpis['top_country'] ? ' · top ' . $kpis['top_country'] . ' ' . $kpis['top_country_share'] . '%' : '' }}</div>
        </div>

        <div class="tm-kpi tm-kpi-navy">
            <div class="tm-kpi-top">
                <span class="tm-kpi-label">Top-5 concentration</span>
                <span class="tm-kpi-icon"><i class="fas fa-bullseye"></i></span>
            </div>
            <div class="tm-kpi-value">{{ $kpis['top5_share'] === null ? '—' : number_format($kpis['top5_share'], 1) . '%' }}</div>
            <div class="tm-kpi-sub">Share of the 5 largest countries</div>
            @if ($kpis['top5_share'] !== null)
                <div class="tm-kpi-bar"><span style="width: {{ min(100, $kpis['top5_share']) }}%"></span></div>
            @endif
        </div>
    </div>

    @if (!$charts['has_data'])
        <div class="tm-empty">
            <i class="fas fa-search"></i>
            <h4>No trademarks match this selection</h4>
            <p>Nothing was recorded for {{ $report['sheet_label'] }} by {{ $report['date_label'] }} between {{ $report['year'] - 3 }} and {{ $report['year'] }}. Try another year or procedure.</p>
        </div>
    @else
        @if ($charts['previous_incomplete'])
            <div class="tm-notice tm-notice-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Status changes are recorded from {{ $charts['coverage_start'] }}, so {{ $charts['previous_year'] }} is incomplete and is not a fair comparison.</span>
            </div>
        @endif

        {{-- Insights + forecast --}}
        <div class="row">
            <div class="col-xl-4 mb-4">
                <div class="tm-panel h-100">
                    <div class="tm-panel-head">
                        <div class="tm-panel-title"><i class="fas fa-lightbulb mr-2"></i>Key insights</div>
                    </div>
                    <ul class="tm-insights">
                        @forelse ($charts['insights'] as $insight)
                            <li class="tm-insight tm-tone-{{ $insight['tone'] }}">
                                <span class="tm-insight-icon"><i class="fas {{ $insight['icon'] }}"></i></span>
                                <span>{{ $insight['text'] }}</span>
                            </li>
                        @empty
                            <li class="text-muted small">No findings for this selection.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <div class="col-xl-8 mb-4">
                <div class="tm-panel h-100">
                    <div class="tm-panel-head">
                        <div>
                            <div class="tm-panel-title"><i class="fas fa-chart-line mr-2"></i>History &amp; forecast</div>
                            <div class="tm-panel-sub">Monthly totals {{ $report['year'] - 1 }}–{{ $report['year'] }}, 3-month moving average{{ $forecast ? ' and projection with expected range' : '' }}</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-light tm-chart-download" data-chart="tmChartTimeline" data-title="History and forecast {{ $report['year'] }}" title="Download as PNG">
                            <i class="fas fa-download"></i>
                        </button>
                    </div>
                    <div class="tm-panel-body" style="height: 300px;"><canvas id="tmChartTimeline"></canvas></div>
                    @if ($forecast)
                        <div class="tm-forecast-note">
                            <span class="badge tm-badge-purple">{{ $forecast['method_label'] }}</span>
                            {{ $forecast['explanation'] }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Pace + outlook --}}
        <div class="row">
            <div class="col-xl-4 mb-4">
                <div class="tm-panel h-100">
                    <div class="tm-panel-head">
                        <div>
                            <div class="tm-panel-title"><i class="fas fa-tachometer-alt mr-2"></i>Pace vs {{ $charts['previous_year'] }}</div>
                            <div class="tm-panel-sub">{{ $report['year'] }} so far and projected, against the full {{ $charts['previous_year'] }} total</div>
                        </div>
                        @if ($pace)
                            <button type="button" class="btn btn-sm btn-light tm-chart-download" data-chart="tmChartPace" data-title="Pace {{ $report['year'] }}" title="Download as PNG"><i class="fas fa-download"></i></button>
                        @endif
                    </div>
                    @if ($pace)
                        <div class="tm-panel-body" style="height: 200px;"><canvas id="tmChartPace"></canvas></div>
                        <div class="tm-pace-bars">
                            @foreach ([
                                ['Year elapsed', $pace['elapsed_pct'], 'tm-bar-gray', null],
                                ['Achieved', $pace['actual_pct'], 'tm-bar-blue', $pace['actual']],
                                ['Projected', $pace['projected_pct'], 'tm-bar-purple', $pace['projected']],
                            ] as [$label, $pct, $class, $value])
                                @continue($pct === null)
                                <div class="tm-pace-row">
                                    <span class="tm-pace-label">{{ $label }}</span>
                                    <span class="tm-pace-track"><span class="{{ $class }}" style="width: {{ min(100, $pct) }}%"></span></span>
                                    <span class="tm-pace-value">{{ number_format($pct, 1) }}%{{ $value !== null ? ' · ' . number_format($value) : '' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="tm-placeholder">
                            <i class="fas fa-tachometer-alt"></i>
                            <div>Needs a complete, fully recorded {{ $charts['previous_year'] }} to measure pace against.</div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-xl-8 mb-4">
                @if ($charts['outlook'])
                    <div class="tm-panel h-100">
                        <div class="tm-panel-head">
                            <div>
                                <div class="tm-panel-title"><i class="fas fa-binoculars mr-2"></i>Outlook for the rest of {{ $report['year'] }}</div>
                                <div class="tm-panel-sub">Expected value and range per month, with the same month of {{ $charts['previous_year'] }} and the in-progress month so far</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-light tm-chart-download" data-chart="tmChartOutlook" data-title="Outlook {{ $report['year'] }}" title="Download as PNG"><i class="fas fa-download"></i></button>
                        </div>
                        <div class="tm-panel-body" style="height: 260px;"><canvas id="tmChartOutlook"></canvas></div>
                        <div class="tm-whatif" id="tmWhatIf">
                            <div class="tm-whatif-head">
                                <span><i class="fas fa-sliders-h mr-1"></i>What if remaining months run <strong id="tmWhatIfPct">in line with</strong> the model?</span>
                                <span class="tm-whatif-total">Projected year: <b id="tmWhatIfTotal">{{ number_format($forecast['projected_total']) }}</b></span>
                            </div>
                            <input type="range" id="tmWhatIfRange" min="-30" max="30" value="0" step="5" aria-label="Scenario vs the forecast model">
                            <div class="tm-whatif-scale"><span>−30%</span><span>Model</span><span>+30%</span></div>
                            <div class="tm-whatif-note">A planning scenario only — it scales the remaining forecast months, not the actuals already recorded.</div>
                        </div>
                    </div>
                @else
                    <div class="tm-panel h-100 tm-placeholder">
                        <i class="fas fa-binoculars"></i>
                        <div>{{ $charts['completed_months'] >= 12 ? $report['year'] . ' is complete, so there is nothing left to forecast.' : 'Not enough history to forecast the rest of ' . $report['year'] . '.' }}</div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Charts grid --}}
        <div class="row">
            <div class="col-xl-8 mb-4">
                @include('trademarks::statistics.partials.chart-box', [
                    'id' => 'tmChartTrend', 'icon' => 'fa-chart-bar', 'height' => 320,
                    'title' => 'Monthly trend ' . $report['year'],
                    'subtitle' => ($charts['by_group'] && count($charts['by_group']) > 1 ? 'By region, ' : '') . 'with ' . $charts['previous_year'] . ($forecast ? ' and forecast' : ''),
                ])
            </div>
            <div class="col-xl-4 mb-4">
                @include('trademarks::statistics.partials.chart-box', [
                    'id' => 'tmChartShare', 'icon' => 'fa-chart-pie', 'height' => 320,
                    'title' => $charts['share']['title'], 'subtitle' => $report['year'] . ' total',
                ])
            </div>

            <div class="col-lg-6 mb-4">
                @include('trademarks::statistics.partials.chart-box', [
                    'id' => 'tmChartSeasonality', 'icon' => 'fa-wave-square', 'height' => 300,
                    'title' => 'Seasonality by year', 'subtitle' => 'Same months, different years',
                ])
            </div>
            <div class="col-lg-6 mb-4">
                @include('trademarks::statistics.partials.chart-box', [
                    'id' => 'tmChartCumulative', 'icon' => 'fa-chart-area', 'height' => 300,
                    'title' => 'Cumulative progress', 'subtitle' => $report['year'] . ' vs ' . $charts['previous_year'] . ($forecast ? ', with projected path' : ''),
                ])
            </div>

            <div class="col-lg-6 mb-4">
                @include('trademarks::statistics.partials.chart-box', [
                    'id' => 'tmChartQuarters', 'icon' => 'fa-th-large', 'height' => 280,
                    'title' => 'Quarterly comparison', 'subtitle' => $report['year'] . ' vs ' . $charts['previous_year'] . ($charts['completed_months'] < 12 ? ' · "to date" quarters are not finished yet' : ''),
                ])
            </div>
            <div class="col-lg-6 mb-4">
                @include('trademarks::statistics.partials.chart-box', [
                    'id' => 'tmChartTop', 'icon' => 'fa-trophy', 'height' => 280,
                    'title' => 'Top 10 countries',
                    'subtitle' => $report['year'] . ($charts['completed_months'] < 12 ? ' so far vs full ' : ' vs ') . $charts['previous_year'],
                ])
            </div>

            <div class="col-lg-6 mb-4">
                @include('trademarks::statistics.partials.chart-box', [
                    'id' => 'tmChartPareto', 'icon' => 'fa-sort-amount-down', 'height' => 300,
                    'title' => 'Concentration', 'subtitle' => 'Largest countries and their cumulative share',
                ])
            </div>
            <div class="col-lg-6 mb-4">
                @if ($charts['movers'] && ($charts['movers']['gainers'] || $charts['movers']['decliners']))
                    @include('trademarks::statistics.partials.chart-box', [
                        'id' => 'tmChartMovers', 'icon' => 'fa-exchange-alt', 'height' => 300,
                        'title' => 'Biggest movers', 'subtitle' => $charts['movers']['period'] . ' ' . $report['year'] . ' vs ' . $charts['previous_year'],
                    ])
                @else
                    <div class="tm-panel h-100 d-flex align-items-center justify-content-center text-center text-muted p-4">
                        <div>
                            <i class="fas fa-exchange-alt fa-2x mb-2"></i>
                            <div class="font-weight-bold">Biggest movers</div>
                            <div class="small">Needs a complete month and a fully recorded {{ $charts['previous_year'] }} to compare.</div>
                        </div>
                    </div>
                @endif
            </div>

            @if (count($charts['procedures']) > 1)
                <div class="{{ $charts['procedure_mix'] ? 'col-lg-5' : 'col-12' }} mb-4">
                    @include('trademarks::statistics.partials.chart-box', [
                        'id' => 'tmChartProcedures', 'icon' => 'fa-tasks', 'height' => 320,
                        'title' => 'Procedures', 'subtitle' => 'Largest procedures on this sheet, ' . $report['year'],
                    ])
                </div>
            @endif
            @if ($charts['procedure_mix'])
                <div class="{{ count($charts['procedures']) > 1 ? 'col-lg-7' : 'col-12' }} mb-4">
                    @include('trademarks::statistics.partials.chart-box', [
                        'id' => 'tmChartMix', 'icon' => 'fa-layer-group', 'height' => 320,
                        'title' => 'Procedure mix per month', 'subtitle' => 'Filing, renewal and other procedures, ' . $report['year'],
                    ])
                </div>
            @endif
        </div>

        {{-- Momentum, fingerprint, growth matrix, mosaic --}}
        <div class="row">
            @if ($hasMomentum)
                <div class="col-lg-6 mb-4">
                    @include('trademarks::statistics.partials.chart-box', [
                        'id' => 'tmChartMomentum', 'icon' => 'fa-heartbeat', 'height' => 300,
                        'title' => 'Momentum', 'subtitle' => 'Change vs the same month of ' . $charts['previous_year'] . ' (bars) and vs the previous month (line), complete months only',
                    ])
                </div>
            @endif
            @if ($charts['fingerprint'])
                <div class="{{ $hasMomentum ? 'col-lg-6' : 'col-12' }} mb-4">
                    @include('trademarks::statistics.partials.chart-box', [
                        'id' => 'tmChartFingerprint', 'icon' => 'fa-fingerprint', 'height' => 300,
                        'title' => $charts['fingerprint']['title'], 'subtitle' => $charts['fingerprint']['subtitle'],
                    ])
                </div>
            @endif

            <div class="col-xl-7 mb-4">
                @if ($charts['growth_matrix'] && count($charts['growth_matrix']['points']) > 1)
                    @include('trademarks::statistics.partials.chart-box', [
                        'id' => 'tmChartMatrix', 'icon' => 'fa-crosshairs', 'height' => 380,
                        'title' => 'Growth matrix',
                        'subtitle' => 'Size in ' . $charts['previous_year'] . ' (log scale) vs growth, ' . $charts['growth_matrix']['period'] . '. Bubble = ' . $report['year'] . ' volume',
                    ])
                    @if ($charts['growth_matrix']['new_countries'])
                        <div class="tm-new-countries">
                            <i class="fas fa-seedling mr-1"></i><strong>New in {{ $report['year'] }}:</strong>
                            @foreach (array_slice($charts['growth_matrix']['new_countries'], 0, 12) as $row)
                                <span class="tm-pill">{{ $row['label'] }} <b>{{ number_format($row['current']) }}</b></span>
                            @endforeach
                            @if (count($charts['growth_matrix']['new_countries']) > 12)
                                <span class="text-muted">+{{ count($charts['growth_matrix']['new_countries']) - 12 }} more</span>
                            @endif
                        </div>
                    @endif
                @else
                    <div class="tm-panel h-100 tm-placeholder">
                        <i class="fas fa-crosshairs"></i>
                        <div>The growth matrix needs a complete month and a fully recorded {{ $charts['previous_year'] }}.</div>
                    </div>
                @endif
            </div>
            <div class="col-xl-5 mb-4">
                <div class="tm-panel h-100">
                    <div class="tm-panel-head">
                        <div>
                            <div class="tm-panel-title"><i class="fas fa-th mr-2"></i>Country mosaic</div>
                            <div class="tm-panel-sub">Tile size follows each country's share of {{ $report['year'] }}</div>
                        </div>
                    </div>
                    <div class="tm-mosaic">
                        @forelse ($charts['mosaic'] as $i => $tile)
                            @php $t = $mosaicMax > 0 ? $tile['total'] / $mosaicMax : 0; @endphp
                            <div class="tm-tile {{ !empty($tile['other']) ? 'tm-tile-other' : '' }}"
                                 role="button" tabindex="0"
                                 data-ask="{{ empty($tile['other']) ? 'Tell me about ' . $tile['label'] : '' }}"
                                 style="flex-grow: {{ max(1, $tile['total']) }}; --tm-tile: {{ number_format(0.35 + 0.65 * $t, 3, '.', '') }};"
                                 title="{{ $tile['label'] }}: {{ number_format($tile['total']) }} ({{ $tile['pct'] }}%) · click to ask Copilot">
                                <span class="tm-tile-label">{{ $tile['label'] }}</span>
                                <span class="tm-tile-value">{{ number_format($tile['total']) }}</span>
                                <span class="tm-tile-pct">{{ $tile['pct'] }}%</span>
                            </div>
                        @empty
                            <div class="text-muted small p-3">No countries for this selection.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Waterfall, rank race, mix --}}
        <div class="row">
            <div class="col-xl-7 mb-4">
                @if ($charts['waterfall'])
                    @include('trademarks::statistics.partials.chart-box', [
                        'id' => 'tmChartWaterfall', 'icon' => 'fa-stream', 'height' => 340,
                        'title' => 'What moved the total',
                        'subtitle' => $charts['waterfall']['period'] . ' ' . $charts['previous_year'] . ' → ' . $report['year'] . ' · largest country contributions',
                    ])
                @else
                    <div class="tm-panel h-100 tm-placeholder">
                        <i class="fas fa-stream"></i>
                        <div>The waterfall needs a complete month and a fully recorded {{ $charts['previous_year'] }}.</div>
                    </div>
                @endif
            </div>
            <div class="col-xl-5 mb-4">
                @if ($charts['ranks'])
                    @include('trademarks::statistics.partials.chart-box', [
                        'id' => 'tmChartRanks', 'icon' => 'fa-flag-checkered', 'height' => 340,
                        'title' => 'Rank race',
                        'subtitle' => 'Monthly rank of the ' . $charts['ranks']['count'] . ' largest countries (1 = busiest that month)',
                    ])
                @else
                    <div class="tm-panel h-100 tm-placeholder">
                        <i class="fas fa-flag-checkered"></i>
                        <div>The rank race needs at least two active countries and two reported months.</div>
                    </div>
                @endif
            </div>
            @if ($charts['mix_over_time'])
                <div class="col-12 mb-4">
                    @include('trademarks::statistics.partials.chart-box', [
                        'id' => 'tmChartMixTime', 'icon' => 'fa-percentage', 'height' => 280,
                        'title' => 'Regional mix through the year',
                        'subtitle' => 'Each month adds to 100%. Watch whether Local, International or Africa is taking a larger share.',
                    ])
                </div>
            @endif
        </div>

        {{-- Country spotlight --}}
        @if ($charts['country_cards'])
            <div class="tm-section-title"><i class="fas fa-star mr-2"></i>Country spotlight</div>
            <div class="tm-cards">
                @foreach ($charts['country_cards'] as $i => $card)
                    <div class="tm-card" role="button" tabindex="0" data-ask="Tell me about {{ $card['label'] }}" title="Ask Copilot about {{ $card['label'] }}">
                        <div class="tm-card-head">
                            <span class="tm-card-rank">#{{ $i + 1 }}</span>
                            <span class="tm-card-name">{{ $card['label'] }}</span>
                            @if ($card['change_pct'] !== null)
                                <span class="tm-card-change {{ $card['change_pct'] >= 0 ? 'up' : 'down' }}">
                                    <i class="fas {{ $card['change_pct'] >= 0 ? 'fa-caret-up' : 'fa-caret-down' }}"></i>{{ number_format(abs($card['change_pct']), 1) }}%
                                </span>
                            @endif
                        </div>
                        <div class="tm-card-value">{{ number_format($card['total']) }} <small>{{ $card['share'] }}%</small></div>
                        <div class="tm-card-spark"><canvas id="tmCard{{ $i }}"></canvas></div>
                    </div>
                @endforeach
            </div>
            @if ($comparison && $comparison['reliable'])
                <div class="tm-definition">Change compares {{ $comparison['period'] }} {{ $report['year'] }} with the same months of {{ $charts['previous_year'] }}.</div>
            @endif
        @endif

        {{-- Heatmap --}}
        @if ($charts['heatmap']['rows'])
            <div class="tm-panel mb-4">
                <div class="tm-panel-head">
                    <div>
                        <div class="tm-panel-title"><i class="fas fa-fire mr-2"></i>Activity heatmap</div>
                        <div class="tm-panel-sub">Top {{ count($charts['heatmap']['rows']) }} countries by month, {{ $report['year'] }}. Darker means more {{ $report['unit'] }}.</div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="tm-heatmap">
                        <thead>
                            <tr>
                                <th class="text-left">Country</th>
                                @foreach ($charts['months'] as $label)
                                    <th>{{ $label }}</th>
                                @endforeach
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($charts['heatmap']['rows'] as $row)
                                <tr>
                                    <th class="text-left">{{ $row['label'] }}</th>
                                    @foreach ($row['months'] as $i => $value)
                                        @if ($i + 1 > $charts['heatmap']['shown'] && $value === 0)
                                            <td class="tm-heat-future"></td>
                                        @else
                                            <td style="{{ $heat($value, $charts['heatmap']['max']) }}" title="{{ $row['label'] }} · {{ $charts['months'][$i] }}: {{ number_format($value) }}">{{ number_format($value) }}</td>
                                        @endif
                                    @endforeach
                                    <td class="tm-heat-total">{{ number_format($row['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    {{-- Detailed table --}}
    <div class="tm-panel tm-table-panel">
        <div class="tm-stats-scroll">
            <table class="tm-stats-table">
                <thead>
                    @if ($hasGroupRow)
                        <tr>
                            <th class="tm-corner">Countries</th>
                            @foreach ($report['groups'] as $group)
                                <th class="tm-group" colspan="{{ count($group['columns']) }}">{{ $group['label'] }}</th>
                            @endforeach
                            <th class="tm-total-head" rowspan="2">Total</th>
                        </tr>
                    @endif
                    <tr>
                        <th class="tm-corner">Month</th>
                        @foreach ($columns as $column)
                            <th class="tm-country" title="{{ $column['label'] }}">{{ $column['label'] }}</th>
                        @endforeach
                        @unless ($hasGroupRow)
                            <th class="tm-total-head">Total</th>
                        @endunless
                    </tr>
                </thead>
                <tbody>
                    @foreach ($months as $m => $monthName)
                        @php $isFuture = $m > $report['elapsed_months']; @endphp
                        <tr>
                            <th class="tm-month">{{ $monthName }}</th>
                            @foreach ($columns as $column)
                                @php $n = $column['months'][$m]; @endphp
                                <td class="tm-cell {{ $n === 0 ? 'tm-zero' : '' }}">{!! ($isFuture && $n === 0) ? '' : $recordsLink($n, $m, $column['country_id']) !!}</td>
                            @endforeach
                            <td class="tm-row-total">{!! $recordsLink($report['row_totals'][$m], $m, null) !!}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th class="tm-month tm-foot">Total</th>
                        @foreach ($columns as $column)
                            <td class="tm-foot">{!! $recordsLink($column['total'], null, $column['country_id']) !!}</td>
                        @endforeach
                        <td class="tm-grand">{!! $recordsLink($report['grand_total'], null, null) !!}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="tm-table-foot">
            <span>Procedures: {{ $report['procedure_label'] ?? $report['group_label'] }}</span>
            <span>Generated {{ $report['generated_at']->format('d M Y H:i') }}</span>
        </div>
    </div>
</div>

{{-- Assistant --}}
<button type="button" class="tm-bot-fab" id="tmBotFab" title="Ask the statistics assistant" aria-controls="tmBot" aria-expanded="false">
    <i class="fas fa-robot"></i><span class="tm-bot-fab-label">Ask AI</span>
</button>
<div class="tm-bot" id="tmBot" role="dialog" aria-label="Statistics assistant" hidden
     data-url="{{ route('trademarks.statistics.assistant') }}"
     data-filters="{{ $assistantFilterPayload }}"
     data-suggestions="{{ $assistantSuggestionPayload }}">
    <div class="tm-bot-head">
        <div class="tm-bot-avatar"><i class="fas fa-robot"></i></div>
        <div class="tm-bot-title">
            <strong>Statistics Copilot</strong>
            <span>{{ $report['sheet_label'] }} · {{ $report['date_label'] }} · {{ $report['year'] }}</span>
        </div>
        <button type="button" class="tm-bot-icon" id="tmBotClear" title="New conversation"><i class="fas fa-redo-alt"></i></button>
        <button type="button" class="tm-bot-icon" id="tmBotClose" title="Close"><i class="fas fa-times"></i></button>
    </div>
    <div class="tm-bot-body" id="tmBotBody" aria-live="polite"></div>
    <div class="tm-bot-chips" id="tmBotChips"></div>
    <form class="tm-bot-input" id="tmBotForm" autocomplete="off">
        <textarea id="tmBotText" rows="1" maxlength="500" placeholder="Ask about countries, months, growth, forecast…"></textarea>
        <button type="submit" class="tm-bot-send" title="Send"><i class="fas fa-paper-plane"></i></button>
    </form>
    <div class="tm-bot-foot">
        <i class="fas fa-shield-alt mr-1"></i>{{ $assistantAi ? 'AI answers' : 'Answers' }} use only the figures of this selection.
    </div>
</div>
@endsection

@push('styles')
<style>
    .tm-dash { padding: 1.25rem 1rem 2rem; }
    .tm-dash .row { margin-left: -.6rem; margin-right: -.6rem; }
    .tm-dash .row > [class*="col"] { padding-left: .6rem; padding-right: .6rem; }

    .tm-hero {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;
        background: linear-gradient(120deg, #1F3864 0%, #2E75B6 60%, #4BA3E3 100%);
        color: #fff; border-radius: 16px; padding: 1.4rem 1.6rem; margin-bottom: 1rem;
        box-shadow: 0 10px 30px rgba(31, 56, 100, .25); position: relative; overflow: hidden;
    }
    .tm-hero::after {
        content: ''; position: absolute; right: -60px; top: -60px; width: 240px; height: 240px;
        background: rgba(255, 255, 255, .08); border-radius: 50%;
    }
    .tm-hero-main { display: flex; align-items: center; gap: 1rem; z-index: 1; }
    .tm-hero-icon {
        width: 56px; height: 56px; border-radius: 14px; background: rgba(255, 255, 255, .16);
        display: flex; align-items: center; justify-content: center; font-size: 1.6rem;
    }
    .tm-hero-title { font-weight: 800; margin: 0 0 .35rem; letter-spacing: -.5px; }
    .tm-hero-meta { display: flex; flex-wrap: wrap; gap: .4rem; }
    .tm-chip { background: rgba(255, 255, 255, .18); border-radius: 999px; padding: .2rem .7rem; font-size: .82rem; font-weight: 600; }
    .tm-chip-soft { background: rgba(255, 255, 255, .1); font-weight: 500; }
    .tm-hero-actions { display: flex; flex-wrap: wrap; gap: .5rem; z-index: 1; }

    .tm-tabs { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1rem; }
    .tm-tab {
        display: inline-flex; align-items: center; gap: .5rem; padding: .55rem 1rem; border-radius: 12px;
        background: #fff; color: #44546a; font-weight: 600; border: 1px solid #e3e8ef; transition: all .15s ease;
    }
    .tm-tab:hover { color: #1F3864; border-color: #9DC3E6; transform: translateY(-1px); text-decoration: none; }
    .tm-tab.active { background: #1F3864; color: #fff; border-color: #1F3864; box-shadow: 0 6px 16px rgba(31, 56, 100, .25); }

    .tm-filters {
        display: flex; flex-wrap: wrap; align-items: flex-end; gap: .9rem 1.2rem; background: #fff;
        border-radius: 14px; padding: 1rem 1.2rem; border: 1px solid #e3e8ef; margin-bottom: .6rem;
    }
    .tm-filter label { display: block; font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: #6b7a90; margin-bottom: .3rem; }
    .tm-filter-grow { flex: 1 1 240px; min-width: 240px; }
    .tm-filter-year { width: 130px; }
    .tm-filters .select2-container--bootstrap4 .select2-selection { border-radius: 10px; border-color: #dfe5ee; min-height: calc(2.25rem + 2px); }
    .tm-filters .select2-container--bootstrap4.select2-container--focus .select2-selection { border-color: #2E75B6; box-shadow: 0 0 0 .15rem rgba(46, 117, 182, .2); }
    .select2-container--bootstrap4 .select2-results__option--highlighted { background-color: #2E75B6; }
    .tm-apply { border-radius: 10px; font-weight: 700; }
    .tm-definition { font-size: .82rem; color: #6b7a90; margin: 0 .2rem .8rem; }

    .tm-notice {
        display: flex; gap: .6rem; align-items: flex-start; border-radius: 10px; padding: .55rem .9rem;
        margin-bottom: .5rem; font-size: .88rem; border: 1px solid transparent;
    }
    .tm-notice i { margin-top: .2rem; }
    .tm-notice-info { background: #eef6fd; border-color: #cfe3f6; color: #1f4e79; }
    .tm-notice-warning { background: #fff7e6; border-color: #ffe1a6; color: #7a5200; }

    .tm-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin: 1rem 0 1.25rem; }
    .tm-kpi {
        position: relative; border-radius: 16px; padding: 1rem 1.1rem; color: #fff; overflow: hidden;
        box-shadow: 0 8px 22px rgba(0, 0, 0, .08); min-height: 138px; transition: transform .15s ease;
    }
    .tm-kpi:hover { transform: translateY(-3px); }
    .tm-kpi-top { display: flex; justify-content: space-between; align-items: center; }
    .tm-kpi-label { font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; opacity: .9; }
    .tm-kpi-icon { width: 34px; height: 34px; border-radius: 10px; background: rgba(255, 255, 255, .2); display: flex; align-items: center; justify-content: center; }
    .tm-kpi-value { font-size: 2rem; font-weight: 800; line-height: 1.1; margin-top: .45rem; letter-spacing: -.5px; }
    .tm-kpi-value-sm { font-size: 1.3rem; }
    .tm-kpi-sub { font-size: .8rem; opacity: .92; margin-top: .2rem; }
    .tm-kpi-spark { position: absolute; left: 0; right: 0; bottom: 0; height: 42px; opacity: .55; }
    .tm-kpi-bar { height: 6px; background: rgba(255, 255, 255, .25); border-radius: 6px; margin-top: .6rem; overflow: hidden; }
    .tm-kpi-bar span { display: block; height: 100%; background: #FFC000; border-radius: 6px; }
    .tm-kpi-blue { background: linear-gradient(135deg, #2E75B6, #1F3864); }
    .tm-kpi-green { background: linear-gradient(135deg, #3CB371, #217346); }
    .tm-kpi-red { background: linear-gradient(135deg, #E05A5A, #A12B2B); }
    .tm-kpi-gray { background: linear-gradient(135deg, #8A97AB, #5B677A); }
    .tm-kpi-purple { background: linear-gradient(135deg, #8E5CD9, #5B2C9F); }
    .tm-kpi-orange { background: linear-gradient(135deg, #F4A340, #C55A11); }
    .tm-kpi-teal { background: linear-gradient(135deg, #2BB3B1, #187A80); }
    .tm-kpi-navy { background: linear-gradient(135deg, #44546A, #222B38); }

    .tm-panel { background: #fff; border-radius: 16px; border: 1px solid #e8edf3; box-shadow: 0 4px 16px rgba(31, 56, 100, .05); }
    .tm-panel-head { display: flex; justify-content: space-between; align-items: flex-start; padding: .9rem 1.1rem .3rem; }
    .tm-panel-title { font-weight: 700; color: #1F3864; }
    .tm-panel-title i { color: #2E75B6; }
    .tm-panel-sub { font-size: .78rem; color: #8090a6; margin-top: .1rem; }
    .tm-panel-body { position: relative; padding: .4rem 1rem 1rem; }
    .tm-chart-download { border-radius: 8px; color: #6b7a90; }

    .tm-insights { list-style: none; margin: 0; padding: .4rem 1.1rem 1rem; }
    .tm-insight { display: flex; gap: .7rem; align-items: flex-start; padding: .55rem 0; border-bottom: 1px dashed #edf1f6; font-size: .9rem; color: #33415c; }
    .tm-insight:last-child { border-bottom: 0; }
    .tm-insight-icon { flex: 0 0 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: .85rem; }
    .tm-tone-primary .tm-insight-icon { background: #e6f0fa; color: #2E75B6; }
    .tm-tone-info .tm-insight-icon { background: #e3f6f6; color: #187A80; }
    .tm-tone-success .tm-insight-icon { background: #e5f5ec; color: #217346; }
    .tm-tone-danger .tm-insight-icon { background: #fbe9e9; color: #A12B2B; }
    .tm-tone-warning .tm-insight-icon { background: #fff4dc; color: #a06a00; }
    .tm-tone-secondary .tm-insight-icon { background: #eef1f5; color: #5B677A; }
    .tm-tone-purple .tm-insight-icon { background: #f1e9fb; color: #5B2C9F; }
    .tm-forecast-note { font-size: .8rem; color: #5b677a; padding: 0 1.1rem 1rem; }
    .tm-badge-purple { background: #f1e9fb; color: #5B2C9F; font-weight: 700; margin-right: .3rem; }

    .tm-heatmap { width: 100%; border-collapse: separate; border-spacing: 3px; font-size: .82rem; padding: 0 .8rem .8rem; }
    .tm-heatmap th { color: #6b7a90; font-weight: 700; text-align: center; padding: .25rem .4rem; white-space: nowrap; }
    .tm-heatmap td { text-align: center; padding: .4rem .3rem; border-radius: 6px; min-width: 48px; font-weight: 600; }
    .tm-heatmap .tm-heat-future { background: repeating-linear-gradient(45deg, #fafbfd, #fafbfd 4px, #f1f4f8 4px, #f1f4f8 8px); }
    .tm-heatmap .tm-heat-total { background: #FFF2CC; color: #1F3864; font-weight: 800; }

    .tm-empty { text-align: center; background: #fff; border: 2px dashed #d7dee8; border-radius: 16px; padding: 2.5rem 1rem; color: #6b7a90; margin-bottom: 1.25rem; }
    .tm-empty i { font-size: 2.4rem; color: #9DC3E6; margin-bottom: .6rem; }

    .tm-table-panel { overflow: hidden; }
    .tm-table-foot { display: flex; justify-content: space-between; flex-wrap: wrap; font-size: .8rem; color: #8090a6; padding: .6rem 1rem; border-top: 1px solid #edf1f6; }
    .tm-stats-scroll { overflow: auto; max-height: 72vh; }
    .tm-stats-table { border-collapse: separate; border-spacing: 0; width: max-content; min-width: 100%; font-size: .9rem; }
    .tm-stats-table th, .tm-stats-table td {
        border-right: 1px solid #c9c9c9; border-bottom: 1px solid #c9c9c9;
        text-align: center; padding: .35rem .55rem; white-space: nowrap;
    }
    .tm-stats-table thead th { position: sticky; top: 0; z-index: 2; background: #F4B183; font-weight: 700; }
    .tm-stats-table thead tr:nth-child(2) th { top: 2.1rem; }
    .tm-stats-table .tm-group { background: #FCE4D6; font-size: 1rem; }
    .tm-stats-table .tm-corner { background: #FFFF00; left: 0; z-index: 3; min-width: 120px; }
    .tm-stats-table .tm-month { position: sticky; left: 0; z-index: 1; background: #F8CBAD; text-align: left; font-weight: 700; }
    .tm-stats-table .tm-cell { background: #E2EFDA; color: #1F4E79; min-width: 52px; }
    .tm-stats-table .tm-zero { color: #9bb39a; }
    .tm-stats-table .tm-row-total { background: #B4C6E7; font-weight: 700; min-width: 70px; }
    .tm-stats-table .tm-total-head { background: #F4B183; }
    .tm-stats-table tfoot td, .tm-stats-table tfoot th { position: sticky; bottom: 0; z-index: 1; }
    .tm-stats-table .tm-foot { background: #2E75B6; color: #fff; font-weight: 700; }
    .tm-stats-table tfoot .tm-month.tm-foot { z-index: 3; }
    .tm-stats-table .tm-grand { background: #FFFF00; font-weight: 800; }
    .tm-stats-table .tm-num-link { color: inherit; text-decoration: underline dotted; }
    .tm-stats-table .tm-num-link:hover { text-decoration: underline; }

    .tm-placeholder { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; color: #8090a6; padding: 2rem 1.5rem; min-height: 220px; gap: .6rem; font-size: .9rem; }
    .tm-placeholder i { font-size: 2rem; color: #c3d3e6; }

    .tm-pace-bars { padding: 0 1.1rem 1.1rem; }
    .tm-pace-row { display: flex; align-items: center; gap: .6rem; font-size: .8rem; margin-top: .45rem; }
    .tm-pace-label { flex: 0 0 82px; color: #6b7a90; font-weight: 600; }
    .tm-pace-track { flex: 1; height: 8px; background: #eef2f7; border-radius: 8px; overflow: hidden; }
    .tm-pace-track span { display: block; height: 100%; border-radius: 8px; transition: width 1s ease; }
    .tm-pace-value { flex: 0 0 auto; min-width: 92px; text-align: right; font-weight: 700; color: #33415c; }
    .tm-bar-gray { background: #b3bccb; }
    .tm-bar-blue { background: linear-gradient(90deg, #4BA3E3, #2E75B6); }
    .tm-bar-purple { background: linear-gradient(90deg, #B08BEA, #7B4FC9); }

    .tm-new-countries { margin-top: -.6rem; padding: .6rem 1rem; background: #f3faf5; border: 1px solid #d6efdd; border-top: 0; border-radius: 0 0 16px 16px; font-size: .82rem; color: #217346; }
    .tm-pill { display: inline-block; background: #fff; border: 1px solid #cfe9d7; border-radius: 999px; padding: .05rem .55rem; margin: .15rem .15rem 0 0; color: #33415c; }

    .tm-mosaic { display: flex; flex-wrap: wrap; gap: 4px; padding: .5rem 1rem 1rem; min-height: 300px; align-content: stretch; }
    .tm-whatif { padding: 0 1.1rem 1rem; }
    .tm-whatif-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .4rem; font-size: .85rem; color: #44546a; margin-bottom: .35rem; }
    .tm-whatif-total b { color: #5B2C9F; font-size: 1.05rem; }
    .tm-whatif input[type=range] { width: 100%; accent-color: #7B4FC9; }
    .tm-whatif-scale { display: flex; justify-content: space-between; font-size: .72rem; color: #8090a6; margin-top: -.2rem; }
    .tm-whatif-note { font-size: .75rem; color: #8090a6; margin-top: .35rem; }
    .tm-hero .btn-warning { background: #FFC000; border-color: #FFC000; color: #1F3864; }

    .tm-tile {
        flex-basis: 70px; min-height: 72px; border-radius: 10px; padding: .45rem .55rem; color: #fff; display: flex; flex-direction: column; justify-content: space-between;
        background: linear-gradient(135deg, rgba(46, 117, 182, var(--tm-tile)), rgba(31, 56, 100, var(--tm-tile)));
        transition: transform .15s ease, box-shadow .15s ease; cursor: pointer; overflow: hidden;
    }
    .tm-tile:hover { transform: scale(1.03); box-shadow: 0 6px 16px rgba(31, 56, 100, .25); z-index: 1; }
    .tm-tile-other { background: repeating-linear-gradient(45deg, #9aa7b8, #9aa7b8 6px, #8e9bad 6px, #8e9bad 12px); }
    .tm-tile-label { font-weight: 800; font-size: .85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tm-tile-value { font-size: 1.05rem; font-weight: 800; line-height: 1; }
    .tm-tile-pct { font-size: .72rem; opacity: .85; }

    .tm-section-title { font-weight: 800; color: #1F3864; margin: .2rem .2rem .7rem; font-size: 1.05rem; }
    .tm-section-title i { color: #FFC000; }
    .tm-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; margin-bottom: .6rem; }
    .tm-card { background: #fff; border: 1px solid #e8edf3; border-radius: 14px; padding: .8rem .9rem .4rem; box-shadow: 0 4px 14px rgba(31, 56, 100, .05); transition: transform .15s ease, box-shadow .15s ease; cursor: pointer; }
    .tm-card:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(31, 56, 100, .12); }
    .tm-card-head { display: flex; align-items: center; gap: .45rem; }
    .tm-card-rank { font-size: .72rem; font-weight: 800; color: #fff; background: #1F3864; border-radius: 6px; padding: .05rem .35rem; }
    .tm-card-name { font-weight: 800; color: #1F3864; flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tm-card-change { font-size: .78rem; font-weight: 800; border-radius: 999px; padding: .05rem .45rem; }
    .tm-card-change.up { background: #e5f5ec; color: #217346; }
    .tm-card-change.down { background: #fbe9e9; color: #A12B2B; }
    .tm-card-value { font-size: 1.5rem; font-weight: 800; color: #33415c; margin-top: .2rem; }
    .tm-card-value small { font-size: .78rem; color: #8090a6; font-weight: 600; }
    .tm-card-spark { height: 48px; margin: 0 -.3rem; }

    .tm-bot-fab {
        position: fixed; right: 24px; bottom: 24px; z-index: 1060; border: 0; border-radius: 999px; padding: .8rem 1.15rem;
        background: linear-gradient(135deg, #7B4FC9, #2E75B6); color: #fff; font-weight: 800; display: flex; align-items: center; gap: .5rem;
        box-shadow: 0 12px 30px rgba(91, 44, 159, .4); transition: transform .15s ease;
    }
    .tm-bot-fab:hover { transform: translateY(-2px) scale(1.03); }
    .tm-bot-fab i { font-size: 1.25rem; }
    .tm-bot-fab::before { content: ''; position: absolute; inset: 0; border-radius: inherit; box-shadow: 0 0 0 0 rgba(123, 79, 201, .55); animation: tmPulse 2.4s infinite; }
    .tm-bot-fab.open::before { animation: none; }
    @keyframes tmPulse { 0% { box-shadow: 0 0 0 0 rgba(123, 79, 201, .5); } 70% { box-shadow: 0 0 0 16px rgba(123, 79, 201, 0); } 100% { box-shadow: 0 0 0 0 rgba(123, 79, 201, 0); } }

    .tm-bot {
        position: fixed; right: 24px; bottom: 88px; z-index: 1060; width: 400px; max-width: calc(100vw - 32px); height: 600px; max-height: calc(100vh - 120px);
        background: #fff; border-radius: 20px; box-shadow: 0 24px 60px rgba(17, 30, 56, .3); display: flex; flex-direction: column; overflow: hidden;
        animation: tmBotIn .2s ease-out;
    }
    .tm-bot[hidden] { display: none; }
    @keyframes tmBotIn { from { opacity: 0; transform: translateY(12px) scale(.98); } to { opacity: 1; transform: none; } }
    .tm-bot-head { display: flex; align-items: center; gap: .65rem; padding: .85rem 1rem; color: #fff; background: linear-gradient(120deg, #1F3864, #5B2C9F); }
    .tm-bot-avatar { width: 38px; height: 38px; border-radius: 12px; background: rgba(255, 255, 255, .18); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
    .tm-bot-title { flex: 1; min-width: 0; line-height: 1.2; }
    .tm-bot-title span { display: block; font-size: .75rem; opacity: .8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tm-bot-icon { background: rgba(255, 255, 255, .12); border: 0; color: #fff; width: 30px; height: 30px; border-radius: 9px; }
    .tm-bot-icon:hover { background: rgba(255, 255, 255, .25); }
    .tm-bot-body { flex: 1; overflow-y: auto; padding: 1rem; background: #f6f8fc; display: flex; flex-direction: column; gap: .65rem; }
    .tm-msg { max-width: 88%; padding: .6rem .8rem; border-radius: 14px; font-size: .88rem; line-height: 1.45; word-wrap: break-word; }
    .tm-msg-user { align-self: flex-end; background: linear-gradient(135deg, #2E75B6, #1F3864); color: #fff; border-bottom-right-radius: 4px; }
    .tm-msg-bot { align-self: flex-start; background: #fff; color: #33415c; border: 1px solid #e6ebf2; border-bottom-left-radius: 4px; box-shadow: 0 2px 8px rgba(31, 56, 100, .05); }
    .tm-msg-bot ul { margin: .3rem 0 .1rem; padding-left: 1.1rem; }
    .tm-msg-bot strong { color: #1F3864; }
    .tm-msg-error { border-color: #f3c7c7; background: #fff6f6; color: #A12B2B; }
    .tm-msg-meta { display: block; margin-top: .35rem; font-size: .68rem; color: #9aa6b8; font-weight: 600; text-transform: uppercase; letter-spacing: .4px; }
    .tm-typing { display: inline-flex; gap: 4px; padding: .2rem 0; }
    .tm-typing span { width: 7px; height: 7px; border-radius: 50%; background: #9aa6b8; animation: tmDot 1.2s infinite ease-in-out; }
    .tm-typing span:nth-child(2) { animation-delay: .15s; }
    .tm-typing span:nth-child(3) { animation-delay: .3s; }
    @keyframes tmDot { 0%, 80%, 100% { transform: scale(.6); opacity: .5; } 40% { transform: scale(1); opacity: 1; } }
    .tm-bot-chips { display: flex; gap: .35rem; padding: .55rem .8rem 0; overflow-x: auto; background: #fff; border-top: 1px solid #edf1f6; }
    .tm-bot-chips:empty { display: none; }
    .tm-chip-btn { flex: 0 0 auto; border: 1px solid #d9cdf2; background: #f7f3fd; color: #5B2C9F; border-radius: 999px; padding: .25rem .7rem; font-size: .78rem; font-weight: 600; white-space: nowrap; }
    .tm-chip-btn:hover { background: #ece3fb; }
    .tm-bot-input { display: flex; gap: .5rem; padding: .6rem .8rem; background: #fff; align-items: flex-end; }
    .tm-bot-input textarea { flex: 1; resize: none; border: 1px solid #dfe5ee; border-radius: 12px; padding: .5rem .7rem; font-size: .9rem; max-height: 110px; outline: none; }
    .tm-bot-input textarea:focus { border-color: #7B4FC9; box-shadow: 0 0 0 .15rem rgba(123, 79, 201, .15); }
    .tm-bot-send { border: 0; width: 40px; height: 40px; border-radius: 12px; color: #fff; background: linear-gradient(135deg, #7B4FC9, #2E75B6); }
    .tm-bot-send:disabled { opacity: .5; }
    .tm-bot-foot { font-size: .7rem; color: #9aa6b8; text-align: center; padding: 0 .8rem .55rem; background: #fff; }
    @media (max-width: 576px) { .tm-bot-fab-label { display: none; } .tm-bot { right: 16px; bottom: 80px; } }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var form = document.getElementById('tmFilters');
    if (form && window.jQuery) {
        jQuery(form).on('change', '.tm-auto', function () { form.submit(); });
    } else if (form) {
        form.addEventListener('change', function (e) { if (e.target.classList.contains('tm-auto')) { form.submit(); } });
    }

    document.querySelectorAll('.tm-kpi-value[data-count]').forEach(function (el) {
        var target = Number(el.dataset.count) || 0;
        if (target <= 0 || !window.requestAnimationFrame) { return; }
        var start = null;
        var step = function (ts) {
            if (start === null) { start = ts; }
            var p = Math.min(1, (ts - start) / 700);
            el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('en-US');
            if (p < 1) { window.requestAnimationFrame(step); }
        };
        window.requestAnimationFrame(step);
    });

    if (typeof Chart === 'undefined') {
        return;
    }

    var data = {!! $chartPayload !!};
    var C = {
        blue: '#2E75B6', navy: '#1F3864', orange: '#C55A11', green: '#548235', gray: '#7F7F7F',
        gold: '#FFC000', purple: '#7B4FC9', red: '#C0392B', teal: '#1F9E9C'
    };
    var groupColors = { local: C.blue, international: C.orange, africa: C.green, other: C.gray, filing: C.blue, renewal: C.green };
    var fallback = [C.blue, C.orange, C.green, '#7030A0', '#BF8F00', C.navy, '#A9D18E', '#F4B183', '#9DC3E6', C.gray];
    var fmt = function (n) { return n === null || n === undefined || isNaN(n) ? '—' : Math.round(Number(n)).toLocaleString('en-US'); };
    var colorFor = function (key, i) { return groupColors[key] || fallback[i % fallback.length]; };
    var alpha = function (hex, a) {
        var v = parseInt(hex.slice(1), 16);
        return 'rgba(' + (v >> 16 & 255) + ',' + (v >> 8 & 255) + ',' + (v & 255) + ',' + a + ')';
    };
    var previousLabel = String(data.previous_year) + (data.previous_incomplete ? ' (incomplete)' : '');

    Chart.defaults.global.defaultFontFamily = "'Source Sans Pro', 'Segoe UI', Arial, sans-serif";
    Chart.defaults.global.defaultFontColor = '#5b677a';
    Chart.defaults.global.legend.labels.usePointStyle = true;
    Chart.defaults.global.legend.labels.boxWidth = 8;
    Chart.defaults.global.tooltips.backgroundColor = 'rgba(31,56,100,.95)';
    Chart.defaults.global.tooltips.xPadding = 10;
    Chart.defaults.global.tooltips.yPadding = 8;
    Chart.defaults.global.tooltips.cornerRadius = 8;

    var charts = {};
    var grid = { color: 'rgba(0,0,0,.05)', zeroLineColor: 'rgba(0,0,0,.12)' };
    var valueAxis = function (stacked, extra) {
        return [Object.assign({ stacked: !!stacked, gridLines: grid, ticks: { beginAtZero: true, precision: 0, callback: fmt } }, extra || {})];
    };
    var categoryAxis = function (stacked) { return [{ stacked: !!stacked, gridLines: { display: false } }]; };
    var labelWith = function (axis) {
        return function (item, d) {
            var ds = d.datasets[item.datasetIndex];
            return ds.label + ': ' + fmt(axis === 'x' ? item.xLabel : item.yLabel);
        };
    };
    var make = function (id, config) {
        var el = document.getElementById(id);
        if (!el) { return; }
        config.options = Object.assign({ maintainAspectRatio: false, responsive: true, animation: { duration: 700 } }, config.options || {});
        charts[id] = new Chart(el.getContext('2d'), config);
    };

    // KPI sparkline
    make('tmSpark', {
        type: 'line',
        data: { labels: data.months, datasets: [{ data: data.total, borderColor: '#fff', backgroundColor: 'rgba(255,255,255,.25)', borderWidth: 2, pointRadius: 0, fill: true, lineTension: .35 }] },
        options: { legend: { display: false }, tooltips: { enabled: false }, scales: { xAxes: [{ display: false }], yAxes: [{ display: false, ticks: { beginAtZero: true } }] }, layout: { padding: 0 } }
    });

    // History & forecast
    var t = data.timeline;
    var timelineSets = [
        { label: 'Actual', data: t.actual, borderColor: C.blue, backgroundColor: alpha(C.blue, .08), fill: true, lineTension: .25, pointRadius: 2, borderWidth: 2 },
        { label: '3-month average', data: t.moving_average, borderColor: C.gold, fill: false, lineTension: .3, pointRadius: 0, borderWidth: 2 }
    ];
    if (data.forecast) {
        timelineSets.push(
            { label: 'Range high', data: t.high, borderColor: 'transparent', backgroundColor: 'transparent', fill: false, pointRadius: 0 },
            { label: 'Expected range', data: t.low, borderColor: 'transparent', backgroundColor: alpha(C.purple, .15), fill: '-1', pointRadius: 0 },
            { label: 'Forecast', data: t.forecast, borderColor: C.purple, borderDash: [6, 4], fill: false, lineTension: .25, pointRadius: 3, pointBackgroundColor: C.purple, borderWidth: 2 }
        );
    }
    make('tmChartTimeline', {
        type: 'line',
        data: { labels: t.labels, datasets: timelineSets },
        options: {
            legend: { position: 'bottom', labels: { filter: function (item) { return item.text !== 'Range high'; } } },
            tooltips: {
                mode: 'index', intersect: false,
                filter: function (item, d) { return d.datasets[item.datasetIndex].label !== 'Range high' && item.yLabel !== null && !isNaN(item.yLabel); },
                callbacks: {
                    label: function (item, d) {
                        var ds = d.datasets[item.datasetIndex];
                        if (ds.label === 'Expected range') {
                            return 'Expected range: ' + fmt(t.low[item.index]) + ' – ' + fmt(t.high[item.index]);
                        }
                        return ds.label + ': ' + fmt(item.yLabel);
                    }
                }
            },
            scales: { xAxes: [{ gridLines: { display: false }, ticks: { autoSkip: true, maxTicksLimit: 18, maxRotation: 0 } }], yAxes: valueAxis(false) }
        }
    });

    // Monthly trend
    var trendSets = data.by_group.map(function (g, i) {
        return { type: 'bar', label: g.label, data: g.months, backgroundColor: colorFor(g.key, i), stack: 'current', order: 3 };
    });
    trendSets.push({
        type: 'line', label: previousLabel, data: data.previous_total, borderColor: C.gold, backgroundColor: C.gold,
        borderDash: [6, 4], fill: false, lineTension: .25, pointRadius: 3, order: 1
    });
    if (data.forecast) {
        trendSets.push({
            type: 'line', label: 'Forecast ' + data.year, data: data.forecast_monthly, borderColor: C.purple, backgroundColor: C.purple,
            borderDash: [3, 3], fill: false, lineTension: .25, pointRadius: 4, pointStyle: 'rectRot', order: 0
        });
    }
    make('tmChartTrend', {
        type: 'bar',
        data: { labels: data.months, datasets: trendSets },
        options: {
            legend: { position: 'bottom' },
            tooltips: {
                mode: 'index', intersect: false,
                filter: function (item) { return item.yLabel !== null && !isNaN(item.yLabel); },
                callbacks: {
                    label: labelWith('y'),
                    footer: function (items, d) {
                        var bars = items.filter(function (i) { return d.datasets[i.datasetIndex].type === 'bar'; });
                        if (bars.length < 2) { return ''; }
                        return 'Total ' + data.year + ': ' + fmt(bars.reduce(function (s, i) { return s + (Number(i.yLabel) || 0); }, 0));
                    }
                }
            },
            scales: { xAxes: categoryAxis(true), yAxes: valueAxis(true) }
        }
    });

    // Share doughnut with total in the centre
    var shareTotal = data.share.items.reduce(function (s, i) { return s + i.total; }, 0);
    make('tmChartShare', {
        type: 'doughnut',
        data: {
            labels: data.share.items.map(function (i) { return i.label; }),
            datasets: [{
                data: data.share.items.map(function (i) { return i.total; }),
                backgroundColor: data.share.items.map(function (i, idx) { return i.key ? colorFor(i.key, idx) : fallback[idx % fallback.length]; }),
                borderWidth: 2, borderColor: '#fff', hoverOffset: 6
            }]
        },
        options: {
            cutoutPercentage: 64, legend: { position: 'bottom' },
            tooltips: {
                callbacks: {
                    label: function (item, d) {
                        var v = d.datasets[0].data[item.index];
                        return d.labels[item.index] + ': ' + fmt(v) + ' (' + (shareTotal > 0 ? (v * 100 / shareTotal).toFixed(1) : '0.0') + '%)';
                    }
                }
            }
        },
        plugins: [{
            afterDraw: function (chart) {
                var area = chart.chartArea, ctx = chart.ctx;
                var x = (area.left + area.right) / 2, y = (area.top + area.bottom) / 2;
                ctx.save();
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = C.navy;
                ctx.font = '800 22px "Source Sans Pro", Arial, sans-serif';
                ctx.fillText(fmt(shareTotal), x, y - 8);
                ctx.fillStyle = '#8090a6';
                ctx.font = '600 11px "Source Sans Pro", Arial, sans-serif';
                ctx.fillText('TOTAL ' + data.year, x, y + 12);
                ctx.restore();
            }
        }]
    });

    // Seasonality
    var seasonColors = [C.blue, C.gold, '#9DC3E6', '#B0B7C3'];
    make('tmChartSeasonality', {
        type: 'line',
        data: {
            labels: data.months,
            datasets: data.seasonality.map(function (s) {
                var current = s.year === data.year;
                var color = seasonColors[data.year - s.year] || C.gray;
                return {
                    label: s.year + (s.incomplete ? ' (incomplete)' : ''), data: s.months, borderColor: color, backgroundColor: color,
                    fill: false, lineTension: .3, borderWidth: current ? 3 : 2, pointRadius: current ? 3 : 2,
                    borderDash: s.incomplete ? [4, 4] : []
                };
            })
        },
        options: {
            legend: { position: 'bottom' },
            tooltips: { mode: 'index', intersect: false, callbacks: { label: labelWith('y') } },
            scales: { xAxes: categoryAxis(false), yAxes: valueAxis(false) }
        }
    });

    // Cumulative with projected path
    var projectedPath = null;
    if (data.forecast) {
        var k = data.forecast.completed_months;
        var running = data.forecast.actual_ytd;
        projectedPath = data.months.map(function (_, i) {
            var m = i + 1;
            if (m < k) { return null; }
            if (m === k) { return running; }
            running += data.forecast.months[m] || 0;
            return Math.round(running);
        });
    }
    var cumulativeSets = [
        { label: String(data.year), data: data.cumulative, borderColor: C.blue, backgroundColor: alpha(C.blue, .12), fill: true, lineTension: .2, pointRadius: 3, borderWidth: 3 },
        { label: previousLabel, data: data.previous_cumulative, borderColor: C.gold, fill: false, borderDash: [6, 4], lineTension: .2, pointRadius: 2, borderWidth: 2 }
    ];
    if (projectedPath) {
        cumulativeSets.push({ label: 'Projected ' + data.year, data: projectedPath, borderColor: C.purple, fill: false, borderDash: [3, 3], lineTension: .2, pointRadius: 2, borderWidth: 2 });
    }
    make('tmChartCumulative', {
        type: 'line',
        data: { labels: data.months, datasets: cumulativeSets },
        options: {
            legend: { position: 'bottom' },
            tooltips: { mode: 'index', intersect: false, filter: function (item) { return item.yLabel !== null && !isNaN(item.yLabel); }, callbacks: { label: labelWith('y') } },
            scales: { xAxes: categoryAxis(false), yAxes: valueAxis(false) }
        }
    });

    // Quarters
    make('tmChartQuarters', {
        type: 'bar',
        data: {
            labels: data.quarters.labels,
            datasets: [
                { label: previousLabel, data: data.quarters.previous, backgroundColor: alpha(C.gold, .85) },
                { label: String(data.year), data: data.quarters.current, backgroundColor: C.blue }
            ]
        },
        options: {
            legend: { position: 'bottom' },
            tooltips: { mode: 'index', intersect: false, callbacks: { label: labelWith('y') } },
            scales: { xAxes: categoryAxis(false), yAxes: valueAxis(false) }
        }
    });

    // Top countries
    make('tmChartTop', {
        type: 'horizontalBar',
        data: {
            labels: data.top_countries.map(function (c) { return c.label; }),
            datasets: [
                { label: String(data.year), data: data.top_countries.map(function (c) { return c.total; }), backgroundColor: C.blue },
                { label: previousLabel, data: data.top_countries.map(function (c) { return c.previous; }), backgroundColor: alpha(C.gold, .85) }
            ]
        },
        options: {
            legend: { position: 'bottom' },
            tooltips: { mode: 'index', intersect: false, callbacks: { label: labelWith('x') } },
            scales: { xAxes: valueAxis(false), yAxes: categoryAxis(false) }
        }
    });

    // Pareto
    make('tmChartPareto', {
        type: 'bar',
        data: {
            labels: data.pareto.map(function (r) { return r.label; }),
            datasets: [
                { type: 'line', label: 'Cumulative share', data: data.pareto.map(function (r) { return r.cumulative_pct; }), yAxisID: 'pct', borderColor: C.orange, backgroundColor: C.orange, fill: false, lineTension: .2, pointRadius: 3, order: 0 },
                { type: 'bar', label: String(data.year), data: data.pareto.map(function (r) { return r.total; }), yAxisID: 'count', backgroundColor: alpha(C.navy, .85), order: 1 }
            ]
        },
        options: {
            legend: { position: 'bottom' },
            tooltips: {
                mode: 'index', intersect: false,
                callbacks: { label: function (item, d) { var ds = d.datasets[item.datasetIndex]; return ds.yAxisID === 'pct' ? ds.label + ': ' + item.yLabel + '%' : ds.label + ': ' + fmt(item.yLabel); } }
            },
            scales: {
                xAxes: categoryAxis(false),
                yAxes: [
                    { id: 'count', position: 'left', gridLines: grid, ticks: { beginAtZero: true, precision: 0, callback: fmt } },
                    { id: 'pct', position: 'right', gridLines: { display: false }, ticks: { min: 0, max: 100, callback: function (v) { return v + '%'; } } }
                ]
            }
        }
    });

    // Movers
    if (data.movers) {
        var movers = data.movers.gainers.concat(data.movers.decliners.slice().reverse());
        make('tmChartMovers', {
            type: 'horizontalBar',
            data: {
                labels: movers.map(function (r) { return r.label; }),
                datasets: [{
                    label: 'Change', data: movers.map(function (r) { return r.change; }),
                    backgroundColor: movers.map(function (r) { return r.change >= 0 ? alpha('#2E9E5B', .85) : alpha(C.red, .85); })
                }]
            },
            options: {
                legend: { display: false },
                tooltips: {
                    callbacks: {
                        label: function (item) {
                            var r = movers[item.index];
                            return [(r.change > 0 ? '+' : '') + fmt(r.change) + (r.change_pct !== null ? ' (' + (r.change_pct > 0 ? '+' : '') + r.change_pct + '%)' : ' (new)'),
                                data.year + ': ' + fmt(r.current) + ' · ' + data.previous_year + ': ' + fmt(r.previous)];
                        }
                    }
                },
                scales: { xAxes: valueAxis(false, { ticks: { precision: 0, callback: function (v) { return (v > 0 ? '+' : '') + fmt(v); } } }), yAxes: categoryAxis(false) }
            }
        });
    }

    // Procedures
    if (data.procedures && data.procedures.length > 1) {
        make('tmChartProcedures', {
            type: 'horizontalBar',
            data: {
                labels: data.procedures.map(function (p) { return p.label; }),
                datasets: [{ label: String(data.year), data: data.procedures.map(function (p) { return p.total; }), backgroundColor: data.procedures.map(function (_, i) { return fallback[i % fallback.length]; }) }]
            },
            options: {
                legend: { display: false },
                tooltips: { callbacks: { label: function (item) { return fmt(item.xLabel) + ' (' + (data.kpis.total > 0 ? (item.xLabel * 100 / data.kpis.total).toFixed(1) : '0.0') + '%)'; } } },
                scales: { xAxes: valueAxis(false), yAxes: categoryAxis(false) }
            }
        });
    }

    // Procedure mix
    if (data.procedure_mix) {
        make('tmChartMix', {
            type: 'bar',
            data: {
                labels: data.months,
                datasets: data.procedure_mix.map(function (g, i) { return { label: g.label, data: g.months, backgroundColor: colorFor(g.key, i), stack: 'mix' }; })
            },
            options: {
                legend: { position: 'bottom' },
                tooltips: {
                    mode: 'index', intersect: false,
                    callbacks: {
                        label: labelWith('y'),
                        footer: function (items) { return 'Total: ' + fmt(items.reduce(function (s, i) { return s + (Number(i.yLabel) || 0); }, 0)); }
                    }
                },
                scales: { xAxes: categoryAxis(true), yAxes: valueAxis(true) }
            }
        });
    }

    var pctTick = function (v) { return (v > 0 ? '+' : '') + v + '%'; };

    // Pace gauge
    if (data.pace) {
        var p = data.pace;
        var ring = function (pct) { var v = Math.min(100, Math.max(0, pct || 0)); return [v, 100 - v]; };
        var paceSets = [];
        if (p.projected_pct !== null) {
            paceSets.push({ label: 'Projected', data: ring(p.projected_pct), backgroundColor: [alpha(C.purple, .85), '#f1ecfa'], borderWidth: 0, raw: p.projected_pct, value: p.projected });
        }
        paceSets.push({ label: 'Achieved', data: ring(p.actual_pct), backgroundColor: [C.blue, '#eef2f7'], borderWidth: 0, raw: p.actual_pct, value: p.actual });
        make('tmChartPace', {
            type: 'doughnut',
            data: { labels: ['Reached', 'Remaining'], datasets: paceSets },
            options: {
                rotation: Math.PI, circumference: Math.PI, cutoutPercentage: 55, legend: { display: false },
                animation: { duration: 1200, animateRotate: true },
                tooltips: {
                    filter: function (item) { return item.index === 0; },
                    callbacks: { label: function (item, d) { var ds = d.datasets[item.datasetIndex]; return ds.label + ': ' + ds.raw + '% of ' + p.target_year + ' (' + fmt(ds.value) + ')'; } }
                }
            },
            plugins: [{
                afterDraw: function (chart) {
                    var area = chart.chartArea, ctx = chart.ctx, x = (area.left + area.right) / 2, y = area.bottom - 14;
                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.fillStyle = C.navy;
                    ctx.font = '800 26px "Source Sans Pro", Arial, sans-serif';
                    ctx.fillText(p.actual_pct + '%', x, y - 16);
                    ctx.fillStyle = '#8090a6';
                    ctx.font = '600 11px "Source Sans Pro", Arial, sans-serif';
                    ctx.fillText('OF ' + p.target_year + ' TOTAL (' + fmt(p.target) + ')', x, y + 2);
                    ctx.restore();
                }
            }]
        });
    }

    // Outlook
    if (data.outlook) {
        var o = data.outlook;
        make('tmChartOutlook', {
            type: 'bar',
            data: {
                labels: o.labels,
                datasets: [
                    { type: 'line', label: 'Expected', data: o.expected, borderColor: C.purple, backgroundColor: C.purple, fill: false, lineTension: .25, pointRadius: 5, pointStyle: 'rectRot', borderWidth: 2, order: 0 },
                    { type: 'line', label: 'Same month ' + previousLabel, data: o.previous, borderColor: C.gold, backgroundColor: C.gold, borderDash: [6, 4], fill: false, lineTension: .25, pointRadius: 3, order: 1 },
                    { type: 'bar', label: 'So far (in progress)', data: o.partial, backgroundColor: alpha(C.blue, .85), order: 2 },
                    { type: 'bar', label: 'Expected range', data: o.low.map(function (l, i) { return [l, o.high[i]]; }), backgroundColor: alpha(C.purple, .18), borderColor: alpha(C.purple, .45), borderWidth: 1, order: 3 }
                ]
            },
            options: {
                legend: { position: 'bottom' },
                tooltips: {
                    mode: 'index', intersect: false,
                    filter: function (item, d) { var v = d.datasets[item.datasetIndex].data[item.index]; return v !== null && v !== undefined; },
                    callbacks: {
                        label: function (item, d) {
                            var ds = d.datasets[item.datasetIndex];
                            if (ds.label === 'Expected range') { return 'Expected range: ' + fmt(o.low[item.index]) + ' – ' + fmt(o.high[item.index]); }
                            return ds.label + ': ' + fmt(ds.data[item.index]);
                        }
                    }
                },
                scales: { xAxes: categoryAxis(false), yAxes: valueAxis(false) }
            }
        });
    }

    // Momentum
    if (document.getElementById('tmChartMomentum')) {
        var done = data.completed_months;
        var yoy = data.monthly_change.yoy.slice(0, done), mom = data.monthly_change.mom.slice(0, done);
        make('tmChartMomentum', {
            type: 'bar',
            data: {
                labels: data.months.slice(0, done),
                datasets: [
                    { type: 'line', label: 'vs previous month', data: mom, borderColor: C.navy, backgroundColor: C.navy, fill: false, lineTension: .3, pointRadius: 3, borderWidth: 2, order: 0 },
                    { type: 'bar', label: 'vs same month ' + data.previous_year, data: yoy, order: 1,
                      backgroundColor: yoy.map(function (v) { return v === null ? 'transparent' : (v >= 0 ? alpha('#2E9E5B', .8) : alpha(C.red, .8)); }) }
                ]
            },
            options: {
                legend: { position: 'bottom' },
                tooltips: {
                    mode: 'index', intersect: false,
                    filter: function (item) { return item.yLabel !== null && !isNaN(item.yLabel); },
                    callbacks: { label: function (item, d) { return d.datasets[item.datasetIndex].label + ': ' + pctTick(item.yLabel); } }
                },
                scales: { xAxes: categoryAxis(false), yAxes: [{ gridLines: grid, ticks: { callback: pctTick } }] }
            }
        });
    }

    // Seasonal fingerprint
    if (data.fingerprint) {
        var fp = data.fingerprint;
        var regional = fp.series.length && fp.series[0].key !== null;
        var spokes = regional ? data.completed_months : 12;
        make('tmChartFingerprint', {
            type: 'radar',
            data: {
                labels: data.months.slice(0, spokes),
                datasets: fp.series.map(function (s, i) {
                    var color = regional ? colorFor(s.key, i) : [C.blue, C.gold, '#9DC3E6', C.gray][fp.series.length - 1 - i] || fallback[i];
                    var last = !regional && i === fp.series.length - 1;
                    return { label: s.label, data: s.values.slice(0, spokes), borderColor: color, backgroundColor: alpha(color, last || regional ? .14 : .04), pointBackgroundColor: color, pointRadius: 2, borderWidth: last ? 3 : 2 };
                })
            },
            options: {
                legend: { position: 'bottom' },
                tooltips: { callbacks: { label: function (item, d) { return d.datasets[item.datasetIndex].label + ': ' + item.yLabel + '%'; } } },
                scale: { gridLines: { color: 'rgba(0,0,0,.06)' }, angleLines: { color: 'rgba(0,0,0,.06)' }, pointLabels: { fontStyle: 'bold' },
                         ticks: { beginAtZero: true, maxTicksLimit: 5, backdropColor: 'transparent', callback: function (v) { return v + '%'; } } }
            }
        });
    }

    // Growth matrix
    if (data.growth_matrix && data.growth_matrix.points.length > 1) {
        var gm = data.growth_matrix, CAP = 300;
        var maxCurrent = Math.max.apply(null, gm.points.map(function (r) { return r.current; }).concat([1]));
        var bubbles = gm.points.map(function (r) {
            var g = r.change_pct === null ? 0 : r.change_pct;
            return { x: r.previous, y: Math.max(-100, Math.min(CAP, g)), r: 4 + 18 * Math.sqrt(r.current / maxCurrent), row: r };
        });
        var bubbleColor = function (r, a) { return r.change_pct >= 0 ? alpha('#2E9E5B', a) : alpha(C.red, a); };
        make('tmChartMatrix', {
            type: 'bubble',
            data: { datasets: [{
                label: 'Countries', data: bubbles,
                backgroundColor: gm.points.map(function (r) { return bubbleColor(r, .45); }),
                borderColor: gm.points.map(function (r) { return bubbleColor(r, 1); }), borderWidth: 1.5, hoverBorderWidth: 2.5
            }] },
            options: {
                legend: { display: false },
                layout: { padding: { top: 16, right: 16 } },
                tooltips: {
                    callbacks: {
                        title: function (items) { return bubbles[items[0].index].row.label; },
                        label: function (item) {
                            var r = bubbles[item.index].row;
                            return [data.previous_year + ': ' + fmt(r.previous) + ' → ' + data.year + ': ' + fmt(r.current), 'Change: ' + pctTick(r.change_pct) + (r.change_pct > CAP ? ' (shown at +' + CAP + '%)' : '')];
                        }
                    }
                },
                scales: {
                    xAxes: [{ type: 'logarithmic', gridLines: grid, scaleLabel: { display: true, labelString: data.previous_year + ' volume, ' + gm.period },
                              ticks: { callback: function (v) { var s = v / Math.pow(10, Math.floor(Math.log10(v))); return [1, 2, 5].indexOf(Math.round(s * 1000) / 1000) >= 0 ? fmt(v) : ''; } } }],
                    yAxes: [{ gridLines: grid, scaleLabel: { display: true, labelString: 'Growth ' + data.year + ' vs ' + data.previous_year }, ticks: { callback: pctTick } }]
                }
            },
            plugins: [{
                afterDatasetsDraw: function (chart) {
                    var ctx = chart.ctx, area = chart.chartArea, yScale = chart.scales['y-axis-0'];
                    var line = function (value, color, text) {
                        if (value === null || value === undefined || value < yScale.min || value > yScale.max) { return; }
                        var y = yScale.getPixelForValue(value);
                        ctx.save();
                        ctx.strokeStyle = color; ctx.setLineDash([5, 4]); ctx.lineWidth = 1;
                        ctx.beginPath(); ctx.moveTo(area.left, y); ctx.lineTo(area.right, y); ctx.stroke();
                        if (text) { ctx.setLineDash([]); ctx.fillStyle = color; ctx.font = '700 10px "Source Sans Pro", Arial'; ctx.textAlign = 'right'; ctx.fillText(text, area.right - 4, y - 4); }
                        ctx.restore();
                    };
                    line(0, 'rgba(0,0,0,.25)', null);
                    line(gm.average_pct, C.orange, 'Overall ' + pctTick(gm.average_pct));
                    var meta = chart.getDatasetMeta(0);
                    ctx.save();
                    ctx.font = '700 10px "Source Sans Pro", Arial';
                    ctx.fillStyle = '#33415c';
                    ctx.textAlign = 'center';
                    meta.data.forEach(function (el, i) {
                        if (i < 12) { ctx.fillText(bubbles[i].row.label, el._model.x, el._model.y - el._model.radius - 3); }
                    });
                    ctx.restore();
                }
            }]
        });
    }

    // Waterfall
    if (data.waterfall) {
        var wf = data.waterfall;
        make('tmChartWaterfall', {
            type: 'bar',
            data: {
                labels: wf.labels,
                datasets: [
                    { label: 'Base', data: wf.invisible, backgroundColor: 'transparent', borderWidth: 0, stack: 'wf' },
                    { label: wf.labels[0], data: wf.start, backgroundColor: C.navy, stack: 'wf' },
                    { label: 'Gain', data: wf.gain, backgroundColor: '#2E9E5B', stack: 'wf' },
                    { label: 'Drop', data: wf.drop, backgroundColor: C.red, stack: 'wf' },
                    { label: wf.labels[wf.labels.length - 1], data: wf.end, backgroundColor: C.blue, stack: 'wf' }
                ]
            },
            options: {
                legend: { display: false },
                tooltips: {
                    filter: function (item) { return item.datasetIndex > 0 && Number(item.yLabel) !== 0; },
                    callbacks: {
                        label: function (item) {
                            var step = wf.steps[item.index];
                            if (step.kind === 'start' || step.kind === 'end') { return step.label + ': ' + fmt(step.change); }
                            return step.label + ': ' + (step.change > 0 ? '+' : '') + fmt(step.change);
                        }
                    }
                },
                scales: { xAxes: categoryAxis(true), yAxes: valueAxis(true) }
            }
        });
    }

    // Rank race
    if (data.ranks) {
        var rankColors = [C.blue, C.gold, C.green, C.orange, C.purple, C.teal, C.navy, C.red];
        make('tmChartRanks', {
            type: 'line',
            data: {
                labels: data.ranks.months,
                datasets: data.ranks.series.map(function (s, i) {
                    return { label: s.label, data: s.ranks, borderColor: rankColors[i % rankColors.length], backgroundColor: rankColors[i % rankColors.length], fill: false, lineTension: 0.2, pointRadius: 4, pointHoverRadius: 6, borderWidth: 2.5 };
                })
            },
            options: {
                legend: { position: 'bottom' },
                tooltips: { mode: 'index', intersect: false, callbacks: { label: function (item, d) { return d.datasets[item.datasetIndex].label + ': #' + item.yLabel; } } },
                scales: {
                    xAxes: categoryAxis(false),
                    yAxes: [{ ticks: { reverse: true, min: 1, max: data.ranks.count, stepSize: 1, callback: function (v) { return '#' + v; } }, gridLines: grid }]
                }
            }
        });
    }

    // Mix over time
    if (data.mix_over_time) {
        make('tmChartMixTime', {
            type: 'bar',
            data: {
                labels: data.months,
                datasets: data.mix_over_time.map(function (g, i) {
                    return { label: g.label, data: g.shares, backgroundColor: colorFor(g.key, i), stack: 'mixpct' };
                })
            },
            options: {
                legend: { position: 'bottom' },
                tooltips: {
                    mode: 'index', intersect: false,
                    callbacks: {
                        label: function (item, d) { return d.datasets[item.datasetIndex].label + ': ' + (item.yLabel === null || item.yLabel === undefined ? '—' : item.yLabel + '%'); },
                        footer: function (items) { return 'Total: 100%'; }
                    }
                },
                scales: { xAxes: categoryAxis(true), yAxes: [{ stacked: true, ticks: { min: 0, max: 100, callback: function (v) { return v + '%'; } }, gridLines: grid }] }
            }
        });
    }

    // What-if scenario on remaining forecast months
    (function () {
        var range = document.getElementById('tmWhatIfRange');
        var label = document.getElementById('tmWhatIfPct');
        var total = document.getElementById('tmWhatIfTotal');
        if (!range || !data.forecast) { return; }
        var apply = function () {
            var pct = Number(range.value) || 0;
            label.textContent = pct === 0 ? 'in line with' : ((pct > 0 ? '+' : '') + pct + '% vs');
            total.textContent = Math.round(data.forecast.actual_ytd + data.forecast.remaining * (1 + pct / 100)).toLocaleString('en-US');
        };
        range.addEventListener('input', apply);
        apply();
    })();

    // Country spotlight sparklines
    (data.country_cards || []).forEach(function (card, i) {
        make('tmCard' + i, {
            type: 'line',
            data: { labels: data.months, datasets: [{ data: card.months, borderColor: C.blue, backgroundColor: alpha(C.blue, .12), borderWidth: 2, pointRadius: 0, fill: true, lineTension: .35 }] },
            options: { legend: { display: false }, tooltips: { mode: 'index', intersect: false, displayColors: false, callbacks: { label: function (item) { return fmt(item.yLabel); } } },
                       scales: { xAxes: [{ display: false }], yAxes: [{ display: false, ticks: { beginAtZero: true } }] }, layout: { padding: 2 } }
        });
    });

    // PNG download
    document.querySelectorAll('.tm-chart-download').forEach(function (button) {
        button.addEventListener('click', function () {
            var chart = charts[button.dataset.chart];
            if (!chart) { return; }
            var canvas = chart.canvas;
            var out = document.createElement('canvas');
            out.width = canvas.width;
            out.height = canvas.height;
            var ctx = out.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, out.width, out.height);
            ctx.drawImage(canvas, 0, 0);
            var link = document.createElement('a');
            link.download = (button.dataset.title || 'chart').replace(/[^\w\- ]+/g, '').replace(/\s+/g, '_') + '.png';
            link.href = out.toDataURL('image/png');
            link.click();
        });
    });
})();

(function () {
    var fab = document.getElementById('tmBotFab');
    var box = document.getElementById('tmBot');
    if (!fab || !box || !window.fetch) { return; }

    var body = document.getElementById('tmBotBody');
    var chips = document.getElementById('tmBotChips');
    var form = document.getElementById('tmBotForm');
    var input = document.getElementById('tmBotText');
    var send = form.querySelector('button[type="submit"]');
    var filters = JSON.parse(box.dataset.filters || '{}');
    var starters = JSON.parse(box.dataset.suggestions || '[]');
    var scope = box.querySelector('.tm-bot-title span').textContent;
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var storeKey = 'tmStatsBot:' + JSON.stringify(filters);
    var history = [];
    var busy = false;
    var opened = false;
    try { history = JSON.parse(window.sessionStorage.getItem(storeKey) || '[]'); } catch (e) { history = []; }

    var escapeHtml = function (s) {
        return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    };
    var render = function (text) {
        var html = '', list = false;
        escapeHtml(text).split(/\r?\n/).forEach(function (line) {
            var l = line.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
            var item = l.match(/^\s*(?:[-*•])\s+(.*)$/);
            if (item) {
                if (!list) { html += '<ul>'; list = true; }
                html += '<li>' + item[1] + '</li>';
                return;
            }
            if (list) { html += '</ul>'; list = false; }
            if (l.trim() !== '') { html += '<div>' + l + '</div>'; }
        });
        return html + (list ? '</ul>' : '');
    };
    var add = function (role, text, meta, isError) {
        var el = document.createElement('div');
        el.className = 'tm-msg ' + (role === 'user' ? 'tm-msg-user' : 'tm-msg-bot') + (isError ? ' tm-msg-error' : '');
        if (role === 'user') { el.textContent = text; } else { el.innerHTML = render(text); }
        if (meta) {
            var tag = document.createElement('span');
            tag.className = 'tm-msg-meta';
            tag.textContent = meta;
            el.appendChild(tag);
        }
        body.appendChild(el);
        body.scrollTop = body.scrollHeight;
        return el;
    };
    var showChips = function (list) {
        chips.innerHTML = '';
        list.forEach(function (q) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'tm-chip-btn';
            b.textContent = q;
            b.addEventListener('click', function () { ask(q); });
            chips.appendChild(b);
        });
    };
    var restore = function () {
        body.innerHTML = '';
        add('bot', "Hi! I'm your statistics copilot for **" + scope + "**.\nAsk me about countries, months, regions, growth or the forecast, in English or Arabic.");
        history.forEach(function (h) { add(h.role === 'user' ? 'user' : 'bot', h.content, h.meta); });
        showChips(starters);
    };
    var save = function () {
        history = history.slice(-16);
        try { window.sessionStorage.setItem(storeKey, JSON.stringify(history)); } catch (e) {}
    };
    var autosize = function () {
        input.style.height = 'auto';
        input.style.height = Math.min(110, input.scrollHeight) + 'px';
    };
    var errorText = function (status, json) {
        if (status === 429) { return 'Too many questions in a minute. Please wait a moment and try again.'; }
        if (status === 419) { return 'Your session has expired. Reload the page and try again.'; }
        if (status === 401 || status === 403) { return 'You do not have permission to use the assistant.'; }
        if (status === 422 && json && json.message) { return json.message; }
        return 'Something went wrong. Please try again.';
    };

    var ask = function (question) {
        question = (question || '').trim();
        if (question === '' || busy) { return; }
        busy = true;
        send.disabled = true;
        input.value = '';
        autosize();
        add('user', question);
        var typing = add('bot', '');
        typing.innerHTML = '<span class="tm-typing"><span></span><span></span><span></span></span>';

        var payload = Object.assign({}, filters, {
            message: question,
            history: history.map(function (h) { return { role: h.role, content: h.content }; })
        });
        if (payload.procedure === null) { delete payload.procedure; }

        fetch(box.dataset.url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': tokenMeta ? tokenMeta.content : ''
            },
            body: JSON.stringify(payload)
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (json) { return { ok: response.ok, status: response.status, json: json }; });
        }).then(function (res) {
            typing.remove();
            if (!res.ok || !res.json.reply) {
                add('bot', errorText(res.status, res.json), null, true);
                return;
            }
            var meta = res.json.source === 'ai' ? 'AI · based on page figures' : 'Built-in analyst';
            add('bot', res.json.reply, meta);
            history.push({ role: 'user', content: question }, { role: 'assistant', content: res.json.reply, meta: meta });
            save();
            if (res.json.suggestions) { showChips(res.json.suggestions); }
        }).catch(function () {
            typing.remove();
            add('bot', 'Could not reach the server. Check your connection and try again.', null, true);
        }).then(function () {
            busy = false;
            send.disabled = false;
            input.focus();
        });
    };

    var toggle = function (show) {
        box.hidden = !show;
        fab.classList.toggle('open', show);
        fab.setAttribute('aria-expanded', show ? 'true' : 'false');
        if (show) {
            if (!opened) { restore(); opened = true; }
            input.focus();
        }
    };

    fab.addEventListener('click', function () { toggle(box.hidden); });
    document.getElementById('tmBotClose').addEventListener('click', function () { toggle(false); });
    document.getElementById('tmBotClear').addEventListener('click', function () {
        history = [];
        try { window.sessionStorage.removeItem(storeKey); } catch (e) {}
        restore();
    });
    form.addEventListener('submit', function (e) { e.preventDefault(); ask(input.value); });
    input.addEventListener('input', autosize);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); ask(input.value); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !box.hidden) { toggle(false); }
    });
    document.querySelectorAll('.tm-open-bot').forEach(function (el) {
        el.addEventListener('click', function () { toggle(true); });
    });
    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-ask]');
        if (!el || !el.getAttribute('data-ask')) { return; }
        toggle(true);
        ask(el.getAttribute('data-ask'));
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ') { return; }
        var el = e.target.closest('[data-ask]');
        if (!el || !el.getAttribute('data-ask')) { return; }
        e.preventDefault();
        toggle(true);
        ask(el.getAttribute('data-ask'));
    });
})();
</script>
@endpush
