@extends('trademarks::layouts.master')

@section('content')
@php
    $availableColumns = [
        // Action columns
        'action_date' => 'Action Date',
        'entered_at' => 'Entered At',
        'type' => 'Type',
        'from' => 'From',
        'to' => 'To',
        'changed_by' => 'By',

        // Ticket columns
        'reference' => 'Reference',
        'procedure' => 'Procedure',
        'applicant' => 'Applicant',
        'associate' => 'Associate',
        'trademark_name' => 'Trademark Name',
        'logo' => 'Logo',
        'class' => 'Class',
        'filing_no' => 'Filing No.',
        'filing_date' => 'Filing Date',
        'renewal_date' => 'Renewal Date',
        'client' => 'Client',
        'status' => 'Status',

        'aiptref' => 'AIPT Ref',
        'country' => 'Country',
        'show' => 'Show',
    ];

    $selectedColumnsRaw = $selectedColumns ?? request('selected_columns');
    $selected = [];
    if (is_array($selectedColumnsRaw)) {
        $selected = $selectedColumnsRaw;
    } elseif (is_string($selectedColumnsRaw) && $selectedColumnsRaw !== '') {
        $selected = array_values(array_filter(explode(',', $selectedColumnsRaw)));
    }

    if (empty($selected)) {
        $selected = [
            'action_date',
            'type',
            'from',
            'to',
            'trademark_name',
            'client',
            'changed_by',
            'entered_at',
            'show',
        ];
    }

    $selected = array_values(array_filter($selected, fn($k) => isset($availableColumns[$k])));
@endphp

<div class="container-fluid" style="padding: 1.5rem 0;">
    <div class="card">
        <div class="card-header" style="font-weight: 700;">
            <i class="fas fa-stream mr-2"></i>
            Actions Timeline Results
            <span class="text-muted" style="font-weight: 500;">
                ({{ $from }} → {{ $to }})
            </span>
        </div>
        <div class="card-body">
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="mb-3 d-flex" style="gap: 0.75rem; flex-wrap: wrap;">
                <a class="btn btn-secondary" href="{{ route('trademarkstkts.actions_timeline_report') }}">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Filters
                </a>

                <a class="btn btn-success"
                    href="{{ route('trademarkstkts.actions_timeline_export_excel', request()->query()) }}">
                    <i class="fas fa-file-excel mr-2"></i>Export Excel
                </a>

                <a class="btn btn-danger"
                    href="{{ route('trademarkstkts.actions_timeline_export_pdf', request()->query()) }}">
                    <i class="fas fa-file-pdf mr-2"></i>Export PDF
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover">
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
                                            <td>{{ $actionAt ? \Carbon\Carbon::parse($actionAt)->format('Y-m-d') : '—' }}</td>
                                            @break
                                        @case('entered_at')
                                            <td>{{ $e->entered_at ? \Carbon\Carbon::parse($e->entered_at)->format('Y-m-d H:i') : '—' }}</td>
                                            @break
                                        @case('type')
                                            <td>{{ $typeLabel }}</td>
                                            @break
                                        @case('from')
                                            <td>{{ $e->old_value ?? '—' }}</td>
                                            @break
                                        @case('to')
                                            <td>{{ $e->new_value ?? '—' }}</td>
                                            @break
                                        @case('reference')
                                            <td>{{ $e->aiptref ?? '—' }}</td>
                                            @break
                                        @case('procedure')
                                            <td>{{ $e->procedure_name ?? '—' }}</td>
                                            @break
                                        @case('applicant')
                                            <td>{{ $e->applicant_name ?? '—' }}</td>
                                            @break
                                        @case('associate')
                                            <td>{{ $e->associate_name ?? '—' }}</td>
                                            @break
                                        @case('trademark_name')
                                            <td>{{ $e->trademark_name ?? '—' }}</td>
                                            @break
                                        @case('logo')
                                            <td>
                                                @if (!empty($e->img_paths))
                                                    <img src="/public/TradeMarksLogo/{{ $e->img_paths }}" width="70"
                                                        height="70">
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            @break
                                        @case('class')
                                            <td>{{ $e->class ?? '—' }}</td>
                                            @break
                                        @case('filing_no')
                                            <td>{{ $e->filing_no ?? '—' }}</td>
                                            @break
                                        @case('filing_date')
                                            <td>{{ $e->filing_date ?? '—' }}</td>
                                            @break
                                        @case('renewal_date')
                                            <td>{{ $e->renewal_date ?? '—' }}</td>
                                            @break
                                        @case('client')
                                            <td>{{ $e->client_name ?? '—' }}</td>
                                            @break
                                        @case('status')
                                            <td style="color: {{ $e->methode_color ?? '#000' }}">
                                                {{ $e->methode_name ?? '—' }}
                                            </td>
                                            @break
                                        @case('country')
                                            <td>{{ $e->country_name ?? '—' }}</td>
                                            @break
                                        @case('changed_by')
                                            <td>{{ $e->changed_by_name ?? 'System' }}</td>
                                            @break
                                        @case('show')
                                            <td>
                                                <a class="btn btn-info btn-sm" href="{{ route('trademarkstkts.show', $e->trademark_id) }}">
                                                    <i class="fas fa-folder"></i> Show
                                                </a>
                                            </td>
                                            @break
                                        @default
                                            <td>—</td>
                                    @endswitch
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($selected) }}" class="text-center text-muted">
                                    No actions found in the selected date range.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $events->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

