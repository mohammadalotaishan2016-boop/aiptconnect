<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Trademark Statistics - Clients &amp; Associates</title>
    <style>
        @page { margin: 10mm 8mm 13mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 7px; color: #1F2D3D; }
        .footer { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 6.5px; color: #6B7A90; border-top: 1px solid #C9D3E0; padding-top: 2px; }
        .band { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        .band td { padding: 6px 10px; }
        .band .name { background: #1F3864; color: #fff; font-size: 12px; font-weight: bold; }
        .band .year { background: #FFC000; color: #1F3864; font-size: 12px; font-weight: bold; text-align: center; width: 60px; }
        .subtitle { color: #6B7A90; font-size: 7.5px; margin-bottom: 6px; }
        .subtitle b { color: #1F3864; }
        .cards { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 4px; }
        .cards td { background: #F3F7FC; border-left: 3px solid #2E75B6; padding: 6px 8px; vertical-align: top; }
        .cards .label { font-size: 6.5px; text-transform: uppercase; color: #6B7A90; }
        .cards .value { font-size: 13px; font-weight: bold; color: #1F3864; }
        .cards .note { font-size: 6.5px; color: #6B7A90; }
        .layout { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px; }
        .layout td.col { vertical-align: top; width: 50%; }
        h3 { font-size: 10px; color: #1F3864; margin: 8px 0 4px; padding-bottom: 2px; border-bottom: 1.5px solid #FFC000; }
        table.list { width: 100%; border-collapse: collapse; }
        .list th { background: #1F3864; color: #fff; padding: 3px 4px; text-align: center; }
        .list th.l, .list td.l { text-align: left; }
        .list td { padding: 3px 4px; border-bottom: 0.5px solid #E3E9F2; text-align: center; }
        .list tr.alt td { background: #F7F9FC; }
        .list td.name { font-weight: bold; color: #1F3864; }
        .bar-track { background: #E8EEF6; width: 100%; }
        .bar { height: 7px; background: #2E75B6; }
        .bar.orange { background: #C55A11; }

        .section { page-break-before: always; }
        table.grid { width: 100%; border-collapse: collapse; border: 1.5px solid #1F3864; }
        .grid thead { display: table-header-group; }
        .grid th { background: #1F3864; color: #fff; padding: 3px 2px; font-size: 6.8px; }
        .grid td { border: 0.5px solid #C9D3E0; padding: 2.5px 2px; text-align: center; font-size: 6.8px; }
        .grid tr { page-break-inside: avoid; }
        .grid tr.alt td { background: #F3F7FC; }
        .grid td.l { text-align: left; font-weight: bold; color: #1F3864; }
        .grid td.n { color: #6B7A90; }
        .grid td.zero { color: #B3BCCB; }
        .grid td.total { background: #DDEBF7 !important; font-weight: bold; color: #1F3864; }
        .grid tfoot td { background: #2E75B6; color: #fff; font-weight: bold; border-color: #2E75B6; }
        .grid tfoot td.grand { background: #FFC000; color: #1F3864; }
    </style>
</head>
<body>
@php
    $total = $relations['total'];
    $tabs = [
        'clients' => ['Clients', 'Client', ''],
        'associates' => ['Associates', 'Associate', 'orange'],
    ];
    $top10Share = fn (array $rows) => $total > 0 ? round(array_sum(array_column(array_slice($rows, 0, 10), 'total')) * 100 / $total, 1) : 0.0;
    $band = function (string $title) use ($context) {
        return '<table class="band"><tr><td class="name">' . e($context['sheet_label'] . ' · ' . $title) . '</td><td class="year">' . e($context['year']) . '</td></tr></table>'
            . '<div class="subtitle">Dates: <b>' . e($context['date_label']) . '</b> &nbsp;|&nbsp; Procedures: <b>' . e($context['procedure_label']) . '</b> &nbsp;|&nbsp; Generated: ' . e($context['generated_at']->format('d M Y H:i')) . '</div>';
    };
@endphp
<div class="footer">Trademark Statistics · Clients &amp; Associates · {{ $context['sheet_label'] }} {{ $context['year'] }}</div>

{!! $band('Clients & Associates') !!}

<table class="cards"><tr>
    <td><div class="label">Total {{ $context['year'] }}</div><div class="value">{{ number_format($total) }}</div><div class="note">same total as the statistics sheet</div></td>
    @foreach ($tabs as $key => [$title, $party])
        <td><div class="label">{{ $title }}</div><div class="value">{{ number_format(count($relations[$key])) }}</div><div class="note">top 10 hold {{ $top10Share($relations[$key]) }}%</div></td>
        <td>
            <div class="label">Top {{ strtolower($party) }}</div>
            <div class="value" style="font-size:10px">{{ \Illuminate\Support\Str::limit($relations[$key][0]['name'] ?? '—', 40) }}</div>
            <div class="note">{{ isset($relations[$key][0]) ? number_format($relations[$key][0]['total']) . ' · ' . $relations[$key][0]['share'] . '% of the total' : '' }}</div>
        </td>
    @endforeach
</tr></table>

<table class="layout"><tr>
    @foreach ($tabs as $key => [$title, $party, $color])
        <td class="col">
            <h3>Top 10 {{ strtolower($title) }}</h3>
            @if ($relations[$key] === [])
                <div class="note">No records.</div>
            @else
                @php $top = array_slice($relations[$key], 0, 10); $max = max(1, $top[0]['total']); @endphp
                <table class="list">
                    <tr><th class="l">#</th><th class="l">{{ $party }}</th><th style="width:30%"></th><th>Records</th><th>TMs</th><th>Countries</th><th>Share</th></tr>
                    @foreach ($top as $row)
                        <tr class="{{ $loop->even ? 'alt' : '' }}">
                            <td class="l">{{ $loop->iteration }}</td>
                            <td class="l name">{{ \Illuminate\Support\Str::limit($row['name'], 38) }}</td>
                            <td class="l"><div class="bar-track"><div class="bar {{ $color }}" style="width:{{ round($row['total'] * 100 / $max) }}%"></div></div></td>
                            <td>{{ number_format($row['total']) }}</td>
                            <td>{{ number_format($row['trademarks']) }}</td>
                            <td>{{ number_format($row['countries']) }}</td>
                            <td>{{ $row['share'] }}%</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </td>
    @endforeach
</tr></table>

@foreach ($tabs as $key => [$title, $party])
    <div class="section">
        {!! $band($title . ' by month') !!}
        <table class="grid">
            <thead>
                <tr>
                    <th style="width:18px">#</th>
                    <th style="text-align:left">{{ $party }}</th>
                    @foreach ($months as $monthName)
                        <th style="width:26px">{{ substr($monthName, 0, 3) }}</th>
                    @endforeach
                    <th style="width:34px">Total</th>
                    <th style="width:30px">TMs</th>
                    <th style="width:32px">Share</th>
                </tr>
            </thead>
            <tbody>
                @php $monthTotals = array_fill_keys(array_keys($months), 0); @endphp
                @forelse ($relations[$key] as $row)
                    <tr class="{{ $loop->even ? 'alt' : '' }}">
                        <td class="n">{{ $loop->iteration }}</td>
                        <td class="l">{{ \Illuminate\Support\Str::limit($row['name'], 60) }}</td>
                        @foreach ($row['months'] as $m => $n)
                            @php $monthTotals[$m] += $n; @endphp
                            @if ($m > $context['elapsed_months'] && $n === 0)
                                <td></td>
                            @elseif ($n === 0)
                                <td class="zero">–</td>
                            @else
                                <td>{{ number_format($n) }}</td>
                            @endif
                        @endforeach
                        <td class="total">{{ number_format($row['total']) }}</td>
                        <td>{{ number_format($row['trademarks']) }}</td>
                        <td>{{ $row['share'] }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="17">No trademarks are counted for this selection.</td></tr>
                @endforelse
            </tbody>
            @if ($relations[$key] !== [])
                <tfoot>
                    <tr>
                        <td></td>
                        <td style="text-align:left">Total</td>
                        @foreach ($monthTotals as $m => $n)
                            <td>{{ ($m > $context['elapsed_months'] && $n === 0) ? '' : number_format($n) }}</td>
                        @endforeach
                        <td class="grand">{{ number_format($total) }}</td>
                        <td></td>
                        <td>100%</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endforeach
</body>
</html>
