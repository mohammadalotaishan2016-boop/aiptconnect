<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TM Actions Timeline</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #111; }
        h2 { margin: 0 0 10px 0; }
        .meta { margin-bottom: 10px; color: #555; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #ddd; padding: 3px; vertical-align: top; word-break: break-word; }
        th { background: #f5f5f5; font-weight: bold; }
        .muted { color: #777; }
    </style>
</head>
<body>
@php
    $availableColumns = [
        'action_date' => 'Action Date',
        'entered_at' => 'Entered At',
        'type' => 'Type',
        'from' => 'From',
        'to' => 'To',
        'changed_by' => 'By',
        'reference' => 'Reference',
        'procedure' => 'Procedure',
        'applicant' => 'Applicant',
        'associate' => 'Associate',
        'trademark_name' => 'Trademark Name',
        'class' => 'Class',
        'filing_no' => 'Filing No.',
        'filing_date' => 'Filing Date',
        'renewal_date' => 'Renewal Date',
        'client' => 'Client',
        'status' => 'Status',
        'country' => 'Country',
    ];
    $selected = $selectedColumns ?? [];
    if (is_string($selected)) $selected = array_values(array_filter(explode(',', $selected)));
    if (empty($selected)) {
        $selected = ['action_date','type','from','to','reference','trademark_name','client','status','changed_by','entered_at'];
    }
    $selected = array_values(array_filter($selected, fn($k) => isset($availableColumns[$k])));
@endphp

<h2>Trademark Actions Timeline</h2>
<div class="meta">Range: <strong>{{ $from }}</strong> → <strong>{{ $to }}</strong></div>

<table>
    <thead>
    <tr>
        @foreach ($selected as $colKey)
            <th>{{ $availableColumns[$colKey] }}</th>
        @endforeach
    </tr>
    </thead>
    <tbody>
    @forelse ($events as $e)
        @php
            $actionAt = $e->effective_at ?: $e->entered_at;
            $typeLabel = ($e->field_name === 'methode_id') ? 'Status' : (($e->field_name === 'procedure_id') ? 'Procedure' : ($e->field_name ?? '—'));
        @endphp
        <tr>
            @foreach ($selected as $colKey)
                @switch($colKey)
                    @case('action_date')
                        <td>{{ $actionAt ? \Carbon\Carbon::parse($actionAt)->format('Y-m-d') : '' }}</td>
                        @break
                    @case('entered_at')
                        <td>{{ $e->entered_at ? \Carbon\Carbon::parse($e->entered_at)->format('Y-m-d H:i') : '' }}</td>
                        @break
                    @case('type')
                        <td>{{ $typeLabel }}</td>
                        @break
                    @case('from')
                        <td>{{ $e->old_value ?? '' }}</td>
                        @break
                    @case('to')
                        <td>{{ $e->new_value ?? '' }}</td>
                        @break
                    @case('changed_by')
                        <td>{{ $e->changed_by_name ?? 'System' }}</td>
                        @break
                    @case('reference')
                        <td>{{ $e->aiptref ?? '' }}</td>
                        @break
                    @case('procedure')
                        <td>{{ $e->procedure_name ?? '' }}</td>
                        @break
                    @case('applicant')
                        <td>{{ $e->applicant_name ?? '' }}</td>
                        @break
                    @case('associate')
                        <td>{{ $e->associate_name ?? '' }}</td>
                        @break
                    @case('trademark_name')
                        <td>{{ $e->trademark_name ?? '' }}</td>
                        @break
                    @case('class')
                        <td>{{ $e->class ?? '' }}</td>
                        @break
                    @case('filing_no')
                        <td>{{ $e->filing_no ?? '' }}</td>
                        @break
                    @case('filing_date')
                        <td>{{ $e->filing_date ?? '' }}</td>
                        @break
                    @case('renewal_date')
                        <td>{{ $e->renewal_date ?? '' }}</td>
                        @break
                    @case('client')
                        <td>{{ $e->client_name ?? '' }}</td>
                        @break
                    @case('status')
                        <td>{{ $e->methode_name ?? '' }}</td>
                        @break
                    @case('country')
                        <td>{{ $e->country_name ?? '' }}</td>
                        @break
                    @default
                        <td class="muted">—</td>
                @endswitch
            @endforeach
        </tr>
    @empty
        <tr>
            <td colspan="{{ count($selected) }}" class="muted">No actions found.</td>
        </tr>
    @endforelse
    </tbody>
</table>

</body>
</html>

