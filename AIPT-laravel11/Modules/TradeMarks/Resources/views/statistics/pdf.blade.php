<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Trademark Statistics</title>
    <style>
        @page { margin: 12mm 10mm 14mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 7.5px; color: #1F2D3D; }
        .sheet { page-break-after: always; }
        .sheet.last { page-break-after: auto; }
        .footer { position: fixed; bottom: -9mm; left: 0; right: 0; font-size: 7px; color: #6B7A90; border-top: 1px solid #C9D3E0; padding-top: 2px; }

        .band { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .band td { border: none; padding: 6px 10px; text-align: left; }
        .band .name { background: #1F3864; color: #fff; font-size: 12px; font-weight: bold; }
        .band .year { background: #FFC000; color: #1F3864; font-size: 12px; font-weight: bold; text-align: center; width: 60px; }
        .subtitle { color: #6B7A90; font-size: 8px; margin: 0 0 6px; }
        .subtitle b { color: #1F3864; }
        .part { text-align: right; color: #6B7A90; font-size: 7.5px; margin-bottom: 3px; }

        table.grid { border-collapse: collapse; width: 100%; border: 1.5px solid #1F3864; }
        .grid th, .grid td { border: 0.5px solid #C9D3E0; text-align: center; padding: 3.5px 1px; }
        .grid thead th { background: #1F3864; color: #fff; border-color: #1F3864; }
        .grid th.group { background: #2E75B6; border-color: #2E75B6; font-size: 8.5px; }
        .grid th.group.alt { background: #4A8BC9; border-color: #4A8BC9; }
        .grid th.corner { width: 62px; white-space: nowrap; }
        .grid th.total-head { width: 46px; }
        .grid th.month { background: #DDEBF7; color: #1F3864; text-align: left; padding-left: 5px; white-space: nowrap; }
        .grid tbody tr.alt td { background: #F3F7FC; }
        .grid td.zero { color: #B3BCCB; }
        .grid td.row-total { background: #DDEBF7 !important; color: #1F3864; font-weight: bold; border-left: 1px solid #1F3864; }
        .grid tfoot th, .grid tfoot td { background: #2E75B6; color: #fff; font-weight: bold; font-size: 8.5px; border-color: #2E75B6; }
        .grid tfoot th.month { background: #2E75B6; color: #fff; }
        .grid tfoot td.grand { background: #FFC000; color: #1F3864; }

        .notes { margin-top: 8px; color: #6B7A90; font-size: 7.5px; border-left: 2px solid #FFC000; padding-left: 6px; }
        .notes div { margin-bottom: 2px; }
        .empty { padding: 20px; text-align: center; color: #6B7A90; border: 1px solid #C9D3E0; }

        /* statistics page */
        .layout { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px; }
        .layout > tbody > tr > td { vertical-align: top; padding: 0; }
        h3 { font-size: 10px; color: #1F3864; margin: 10px 0 5px; padding-bottom: 2px; border-bottom: 1.5px solid #FFC000; }
        .cards { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px; }
        .cards td { background: #F3F7FC; border-left: 3px solid #2E75B6; padding: 6px 7px; vertical-align: top; }
        .cards .label { font-size: 6.5px; text-transform: uppercase; color: #6B7A90; }
        .cards .value { font-size: 13px; font-weight: bold; color: #1F3864; margin: 2px 0; }
        .cards .note { font-size: 6.5px; color: #6B7A90; }
        table.list { width: 100%; border-collapse: collapse; }
        .list th { background: #1F3864; color: #fff; padding: 3px 4px; font-size: 7px; text-align: center; }
        .list th.l, .list td.l { text-align: left; }
        .list td { padding: 3px 4px; border-bottom: 0.5px solid #E3E9F2; text-align: center; }
        .list tr.alt td { background: #F7F9FC; }
        .list td.name { font-weight: bold; color: #1F3864; }
        .bar { height: 7px; background: #2E75B6; }
        .bar.orange { background: #C55A11; }
        .bar.green { background: #548235; }
        .bar-track { background: #E8EEF6; width: 100%; }
        .up { color: #548235; }
        .down { color: #C00000; }
        .chart { width: 100%; border-collapse: collapse; }
        .chart td { vertical-align: bottom; text-align: center; padding: 0 2px; border-bottom: 1px solid #1F3864; height: 120px; }
        .chart td.axis { border: none; height: auto; padding-top: 2px; font-size: 7px; color: #6B7A90; }
        .chart .pair { width: 100%; border-collapse: collapse; }
        .chart .pair td { border: none; padding: 0 1px; height: 120px; vertical-align: bottom; }
        .chart .cur { background: #2E75B6; }
        .chart .prev { background: #BFC9D6; }
        .chart .v { font-size: 6px; color: #1F3864; }
        .legend span { display: inline-block; width: 8px; height: 8px; margin: 0 3px 0 8px; vertical-align: middle; }
        .insights div { margin-bottom: 3px; }
    </style>
</head>
<body>
@php
    $summaries = $summaries ?? [];
    $sheetCount = count($reports);
@endphp
<div class="footer">Trademark Statistics · {{ $reports[0]['date_label'] ?? '' }} · generated {{ isset($reports[0]) ? $reports[0]['generated_at']->format('d M Y H:i') : '' }}</div>

@foreach ($reports as $r => $report)
    @php
        $columns = [];
        foreach ($report['groups'] as $g => $group) {
            foreach ($group['columns'] as $column) {
                $columns[] = $column + ['group' => $group['label'], 'group_index' => $g];
            }
        }
        $parts = $columns === [] ? [[]] : array_chunk($columns, $columnsPerPage);
        $showGroups = count($report['groups']) > 1;
        $summary = $summaries[$r] ?? null;
        $procedures = $report['procedure_label'] ?? $report['group_label'];
    @endphp
    @foreach ($parts as $p => $part)
        @php
            $isLast = $p === count($parts) - 1;
            $groupSpans = [];
            foreach ($part as $column) {
                $last = array_key_last($groupSpans);
                if ($last !== null && $groupSpans[$last]['label'] === $column['group']) {
                    $groupSpans[$last]['span']++;
                } else {
                    $groupSpans[] = ['label' => $column['group'], 'span' => 1, 'index' => $column['group_index']];
                }
            }
            $endOfDocument = $r === $sheetCount - 1 && $isLast && $summary === null;
        @endphp
        <div class="sheet {{ $endOfDocument ? 'last' : '' }}">
            <table class="band"><tr><td class="name">{{ $report['sheet_label'] }}</td><td class="year">{{ $report['year'] }}</td></tr></table>
            <div class="subtitle">
                Dates: <b>{{ $report['date_label'] }}</b> &nbsp;|&nbsp;
                Procedures: <b>{{ $procedures }}</b> &nbsp;|&nbsp;
                Generated: {{ $report['generated_at']->format('d M Y H:i') }}
            </div>
            @if (count($parts) > 1)
                <div class="part">Part {{ $p + 1 }} of {{ count($parts) }}{{ $isLast ? '' : ' — continued on the next page' }}</div>
            @endif

            @if ($part === [])
                <div class="empty">No trademarks match this selection.</div>
            @else
                <table class="grid">
                    <thead>
                        @if ($showGroups)
                            <tr>
                                <th class="corner">Countries</th>
                                @foreach ($groupSpans as $span)
                                    <th class="group {{ $span['index'] % 2 === 1 ? 'alt' : '' }}" colspan="{{ $span['span'] }}">{{ $span['label'] }}</th>
                                @endforeach
                                @if ($isLast)
                                    <th class="total-head" rowspan="2">Total</th>
                                @endif
                            </tr>
                        @endif
                        <tr>
                            <th class="corner">Month</th>
                            @foreach ($part as $column)
                                <th>{{ $column['label'] }}</th>
                            @endforeach
                            @if ($isLast && !$showGroups)
                                <th class="total-head">Total</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($months as $m => $monthName)
                            @php $isFuture = $m > $report['elapsed_months']; @endphp
                            <tr class="{{ $m % 2 === 0 ? 'alt' : '' }}">
                                <th class="month">{{ $monthName }}</th>
                                @foreach ($part as $column)
                                    @php $n = $column['months'][$m]; @endphp
                                    @if ($isFuture && $n === 0)
                                        <td></td>
                                    @elseif ($n === 0)
                                        <td class="zero">–</td>
                                    @else
                                        <td>{{ number_format($n) }}</td>
                                    @endif
                                @endforeach
                                @if ($isLast)
                                    <td class="row-total">{{ ($isFuture && $report['row_totals'][$m] === 0) ? '' : number_format($report['row_totals'][$m]) }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th class="month">Total</th>
                            @foreach ($part as $column)
                                <td>{{ number_format($column['total']) }}</td>
                            @endforeach
                            @if ($isLast)
                                <td class="grand">{{ number_format($report['grand_total']) }}</td>
                            @endif
                        </tr>
                    </tfoot>
                </table>
            @endif

            @if ($isLast)
                <div class="notes">
                    <div>Definition: {{ $report['date_description'] }}</div>
                    <div>Counting unit: one trademark per country per class. Included: approved and pending trademarks; deleted and rejected trademarks are excluded.</div>
                    @foreach ($report['notices'] as $notice)
                        <div>Note: {{ $notice['text'] }}</div>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach

    @if ($summary !== null)
        @php
            $s = $summary;
            $monthMax = max(1, ...array_map(fn ($m) => max((int) $m['current'], (int) $m['previous']), $s['monthly']));
            $change = fn ($a, $b) => $a === null || $b === null ? null : $a - $b;
            $fmtChange = fn ($v) => $v === null ? '' : ($v > 0 ? '+' : '') . number_format($v);
        @endphp
        <div class="sheet {{ $r === $sheetCount - 1 ? 'last' : '' }}">
            <table class="band"><tr><td class="name">{{ $report['sheet_label'] }} · Statistics</td><td class="year">{{ $report['year'] }}</td></tr></table>
            <div class="subtitle">
                Dates: <b>{{ $report['date_label'] }}</b> &nbsp;|&nbsp; Procedures: <b>{{ $procedures }}</b> &nbsp;|&nbsp; Generated: {{ $report['generated_at']->format('d M Y H:i') }}
            </div>

            <table class="cards"><tr>
                @foreach ($s['figures'] as $figure)
                    <td>
                        <div class="label">{{ $figure['label'] }}</div>
                        <div class="value">{{ $figure['value'] }}</div>
                        <div class="note">{{ $figure['note'] }}</div>
                    </td>
                @endforeach
            </tr></table>

            <table class="layout"><tr>
                <td style="width:46%">
                    <h3>By month
                        <span class="legend" style="font-weight:normal;font-size:7px;color:#6B7A90;"><span style="background:#2E75B6"></span>{{ $s['year'] }}<span style="background:#BFC9D6"></span>{{ $s['previous_year'] }}</span>
                    </h3>
                    <table class="chart">
                        <tr>
                            @foreach ($s['monthly'] as $m)
                                <td>
                                    <table class="pair"><tr>
                                        <td><div class="v">{{ $m['current'] === null ? '' : number_format($m['current']) }}</div><div class="cur" style="height:{{ $m['current'] ? max(1, round($m['current'] * 100 / $monthMax)) : 0 }}px"></div></td>
                                        <td><div class="prev" style="height:{{ $m['previous'] ? max(1, round($m['previous'] * 100 / $monthMax)) : 0 }}px"></div></td>
                                    </tr></table>
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            @foreach ($s['monthly'] as $m)
                                <td class="axis">{{ substr($m['label'], 0, 3) }}</td>
                            @endforeach
                        </tr>
                    </table>

                    <h3>By quarter</h3>
                    <table class="list">
                        <tr><th class="l">Quarter</th><th>{{ $s['year'] }}</th><th>{{ $s['previous_year'] }}</th><th>Change</th></tr>
                        @foreach ($s['quarters'] as $q)
                            @php $d = $change($q['current'], $q['previous']); @endphp
                            <tr class="{{ $loop->even ? 'alt' : '' }}">
                                <td class="l name">{{ $q['label'] }}</td>
                                <td>{{ $q['current'] === null ? '—' : number_format($q['current']) }}</td>
                                <td>{{ $q['previous'] === null ? '—' : number_format($q['previous']) }}</td>
                                <td class="{{ $d === null ? '' : ($d >= 0 ? 'up' : 'down') }}">{{ $fmtChange($d) }}</td>
                            </tr>
                        @endforeach
                    </table>

                    @if ($s['regions'] !== [])
                        <h3>By region</h3>
                        @include('trademarks::statistics.partials.pdf-bars', ['rows' => $s['regions'], 'label' => 'Region', 'color' => 'green'])
                    @endif

                    @if ($s['procedures'] !== [])
                        <h3>By procedure</h3>
                        @include('trademarks::statistics.partials.pdf-bars', ['rows' => $s['procedures'], 'label' => 'Procedure', 'color' => ''])
                    @endif
                </td>
                <td style="width:27%">
                    <h3>Top countries</h3>
                    @if ($s['countries'] === [])
                        <div class="note">No records.</div>
                    @else
                        <table class="list">
                            <tr><th class="l">Country</th><th style="width:42%"></th><th>{{ $s['year'] }}</th><th>{{ $s['previous_year'] }}</th><th>Share</th></tr>
                            @php $max = max(1, ...array_column($s['countries'], 'total')); @endphp
                            @foreach ($s['countries'] as $c)
                                <tr class="{{ $loop->even ? 'alt' : '' }}">
                                    <td class="l name">{{ $c['label'] }}</td>
                                    <td class="l"><div class="bar-track"><div class="bar" style="width:{{ round($c['total'] * 100 / $max) }}%"></div></div></td>
                                    <td>{{ number_format($c['total']) }}</td>
                                    <td>{{ number_format($c['previous']) }}</td>
                                    <td>{{ $c['share'] }}%</td>
                                </tr>
                            @endforeach
                        </table>
                    @endif

                    @if ($s['insights'] !== [])
                        <h3>Insights</h3>
                        <div class="insights">
                            @foreach ($s['insights'] as $text)
                                <div>• {{ $text }}</div>
                            @endforeach
                        </div>
                    @endif
                </td>
                <td style="width:27%">
                    @foreach (['clients' => ['Top clients', 'Client', 'client_count', ''], 'associates' => ['Top associates', 'Associate', 'associate_count', 'orange']] as $key => [$title, $label, $countKey, $color])
                        <h3>{{ $title }} <span style="font-weight:normal;color:#6B7A90;font-size:7px;">({{ count($s[$key]) }} of {{ number_format($s[$countKey]) }})</span></h3>
                        @if ($s[$key] === [])
                            <div class="note">No records.</div>
                        @else
                            @php $max = max(1, ...array_column($s[$key], 'total')); @endphp
                            <table class="list">
                                <tr><th class="l">{{ $label }}</th><th style="width:30%"></th><th>Records</th><th>TMs</th><th>Share</th></tr>
                                @foreach ($s[$key] as $row)
                                    <tr class="{{ $loop->even ? 'alt' : '' }}">
                                        <td class="l name">{{ \Illuminate\Support\Str::limit($row['label'], 34) }}</td>
                                        <td class="l"><div class="bar-track"><div class="bar {{ $color }}" style="width:{{ round($row['total'] * 100 / $max) }}%"></div></div></td>
                                        <td>{{ number_format($row['total']) }}</td>
                                        <td>{{ number_format($row['trademarks']) }}</td>
                                        <td>{{ $row['share'] }}%</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    @endforeach
                </td>
            </tr></table>
        </div>
    @endif
@endforeach
</body>
</html>
