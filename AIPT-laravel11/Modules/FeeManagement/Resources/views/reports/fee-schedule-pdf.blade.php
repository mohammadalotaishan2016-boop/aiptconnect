<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Fee Schedule — {{ $country->name }} — {{ $category->name }}</title>
    <style>
        @page { margin: 28px 32px 48px 32px; }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            color: #1a2332;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
        }
        .top-band { background: #1e3c72; color: #fff; padding: 14px 18px; }
        .brand { font-size: 20px; font-weight: bold; letter-spacing: 1px; }
        .subtitle { font-size: 12px; margin-top: 4px; }
        .meta { margin: 12px 0; color: #555; }
        @include('feemanagement::reports.partials.fee-schedule-table-styles')
        .quotation-table .attorney-cell { padding: 6px 8px; }
        .text-muted { color: #6c757d; }
        .empty { text-align: center; color: #6c757d; padding: 30px 0; }
        .footer { position: fixed; bottom: -30px; left: 0; right: 0; font-size: 9px; color: #888; text-align: center; }
    </style>
</head>
<body>
    <div class="top-band">
        <div class="brand">AIP&amp;T</div>
        <div class="subtitle">Fee Schedule — {{ $country->name }} — {{ $category->name }}</div>
    </div>

    <div class="meta">Current fees as of {{ $generatedAt->format('Y-m-d') }}</div>

    @if($rows->isEmpty())
        <div class="empty">No current official or attorney fees for {{ $country->name }} in {{ $category->name }}.</div>
    @else
        @include('feemanagement::reports.partials.fee-schedule-table')
    @endif

    <div class="footer">Generated {{ $generatedAt->format('Y-m-d H:i') }}</div>
</body>
</html>
