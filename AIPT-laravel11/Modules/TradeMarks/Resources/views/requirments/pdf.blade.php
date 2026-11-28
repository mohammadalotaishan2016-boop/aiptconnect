<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Requirement {{ $requirments->id }}</title>
    <style>
        @page { margin: 36px 40px 52px 40px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            line-height: 1.45;
            color: #222;
            margin: 0;
        }
        h1 {
            font-size: 18px;
            margin: 0 0 4px;
            color: #1a2332;
        }
        .meta {
            font-size: 10px;
            color: #555;
            margin: 0 0 14px;
            padding-bottom: 8px;
            border-bottom: 2px solid #1e3c72;
        }
        .body p { margin: 0 0 8px; }
        .body b { font-weight: bold; }
        table.requirement-fee-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 6px;
            page-break-inside: avoid;
        }
        table.requirement-fee-table th,
        table.requirement-fee-table td {
            border: 1px solid #000;
            padding: 6px 4px;
            text-align: center;
            vertical-align: middle;
            background: #d4f1f9;
            color: #000;
            font-size: 10px;
            font-weight: bold;
        }
        table.requirement-fee-table thead th { background: #c5ebfb; }
        table.requirement-fee-table thead th.fee-procedure,
        table.requirement-fee-table td.fee-procedure-cell {
            background: #ffffff;
            text-align: center;
            vertical-align: middle;
        }
        table.requirement-fee-table thead th.fee-total { background: #7ec8ea; }
        table.requirement-fee-table .fee-unit-row th {
            font-weight: normal;
            font-style: italic;
            font-size: 9px;
        }
        table.requirement-fee-table .fee-vat-note {
            font-style: normal;
        }
        .fee-catalog-note {
            font-size: 9px;
            color: #555;
            margin: 0 0 12px;
        }
        .footer {
            position: fixed;
            bottom: -34px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 9px;
            color: #888;
        }
    </style>
</head>
<body>
    <h1>Trademark Filing Requirements</h1>
    <p class="meta">
        Procedure: {{ $requirments->procedure_name ?? 'N/A' }}
        &nbsp;|&nbsp; Country: {{ $requirments->country_name ?? 'N/A' }}
        &nbsp;|&nbsp; Document {{ $requirments->id }}
        &nbsp;|&nbsp; {{ now()->format('d M Y') }}
    </p>

    <div class="body">{!! $before !!}</div>

    @if(!empty($feeSchedule))
        @include('trademarks::requirments.partials.fee-schedule', ['schedule' => $feeSchedule])
    @endif

    <div class="body">{!! $after !!}</div>

    <div class="footer">AIPT Trademark Requirements</div>
</body>
</html>
