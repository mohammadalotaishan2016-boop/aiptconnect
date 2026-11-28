<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: DejaVu Sans;
            font-size: 11px;
            color: #333;
        }

        h2 {
            margin-bottom: 5px;
        }

        .header {
            margin-bottom: 10px;
        }

        .summary {
            width: 100%;
            margin-bottom: 10px;
        }

        .summary td {
            padding: 8px;
            font-weight: bold;
            color: #000;
        }

        .green { background: #92D050; }
        .yellow { background: #FFC000; }
        .red { background: #FF6666; }
        .gray { background: #A6A6A6; }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th {
            background: #1f2937;
            color: #fff;
            padding: 6px;
            font-size: 11px;
        }

        td {
            padding: 6px;
            border-bottom: 1px solid #ddd;
            text-align: center;
        }

        /* تحسين الصفوف */
        tr:nth-child(even) { background: #f9fafb; }

        /* 🔥 Status colors */
        .good   { background: #d1fae5; } /* أخضر */
        .medium { background: #fef3c7; } /* أصفر */
        .bad    { background: #fee2e2; } /* أحمر */
        .dead   { background: #e5e7eb; } /* رمادي */

        /* Badge */
        .badge {
            padding: 3px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }

        .badge-green  { background: #22c55e; color: #fff; }
        .badge-yellow { background: #f59e0b; color: #000; }
        .badge-red    { background: #ef4444; color: #fff; }
        .badge-gray   { background: #6b7280; color: #fff; }

        .text-end { text-align: right; }
        .text-start { text-align: left; }

    </style>
</head>
<body>

<div class="header">
    <h2>Client Balance Report</h2>
    <small>Generated at: {{ now()->format('Y-m-d H:i') }}</small>
</div>

{{-- 🔥 Summary بشكل احترافي --}}
<table class="summary">
    <tr>
        <td class="green">Dues < 4M: {{ number_format($summary['dues_less_4'] ?? 0) }}</td>
        <td class="yellow">Dues > 4M: {{ number_format($summary['dues_more_4'] ?? 0) }}</td>
        <td class="red">Dues > 6M: {{ number_format($summary['dues_more_6'] ?? 0) }}</td>
        <td class="gray">Bad Debts: {{ number_format($summary['bad_debts'] ?? 0) }}</td>
    </tr>
</table>

{{-- 🔥 Table --}}
<table>
    <thead>
        <tr>
            <th>#</th>
            <th class="text-start">Client</th>
            <th>Country</th>
            <th>Invoices</th>
            <th>Receivable</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach($clients as $i => $client)

            @php
                $class = '';
                $status = '';
                $badge = '';

                if ($client->bad_debt > 0) {
                    $class = 'dead';
                    $status = 'Bad Debt';
                    $badge = 'badge-gray';
                } elseif ($client->over_6_month > 0) {
                    $class = 'bad';
                    $status = 'Over 6M';
                    $badge = 'badge-red';
                } elseif ($client->over_4_month > 0) {
                    $class = 'medium';
                    $status = 'Over 4M';
                    $badge = 'badge-yellow';
                } else {
                    $class = 'good';
                    $status = 'Healthy';
                    $badge = 'badge-green';
                }
            @endphp

            <tr class="{{ $class }}">
                <td>{{ $i+1 }}</td>

                <td class="text-start">
                    <strong>{{ $client->name }}</strong><br>
                    <small>{{ $client->reference }}</small>
                </td>

                <td>{{ $client->country->name ?? '-' }}</td>

                <td>
                    <span class="badge badge-gray">
                        {{ $client->invoices_count }}
                    </span>
                </td>

                <td class="text-end">
                    {{ number_format($client->receivable_usd, 2) }}
                </td>

                <td>
                    <span class="badge {{ $badge }}">
                        {{ $status }}
                    </span>
                </td>
            </tr>

        @endforeach
    </tbody>
</table>

</body>
</html>