<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $batch->reference }} — Print</title>
    @include('poa::pdf.partials.page-styles')
    <style>
        body { background: #e9ecef; margin: 0; }
        .toolbar { position: sticky; top: 0; background: #1e3c72; color: #fff; padding: 12px 20px; display: flex; gap: 12px; align-items: center; }
        .toolbar button { border: 0; border-radius: 20px; padding: 8px 18px; font-weight: 600; cursor: pointer; }
        .sheet-wrap { width: 210mm; margin: 16px auto; background: #fff; box-shadow: 0 8px 24px rgba(0,0,0,.12); }
        .sheet-label { font-family: sans-serif; font-size: 12px; color: #666; padding: 8px 16px 0; }
        @media print {
            .toolbar, .sheet-label { display: none; }
            body { background: #fff; }
            .sheet-wrap { box-shadow: none; margin: 0; width: auto; page-break-after: always; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <strong>{{ $batch->applicant_name }}</strong>
        <span>{{ count($sheets) }} document{{ count($sheets) === 1 ? '' : 's' }}</span>
        <button type="button" onclick="window.print()">Print</button>
        <button type="button" onclick="history.back()">Back</button>
    </div>
    @foreach($sheets as $sheet)
        <div class="sheet-wrap">
            <div class="sheet-label">{{ $sheet['country'] }} · {{ $sheet['reference'] }}</div>
            {!! $sheet['html'] !!}
        </div>
    @endforeach
</body>
</html>
