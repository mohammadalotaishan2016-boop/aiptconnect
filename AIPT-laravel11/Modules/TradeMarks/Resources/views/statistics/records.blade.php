@extends('trademarks::layouts.master')

@section('title', 'Trademark Statistics - Records')

@php
    $backQuery = array_filter([
        'sheet' => $filters['sheet'],
        'year' => $filters['year'],
        'procedure' => $filters['procedure'],
        'hide_empty' => $filters['hide_empty'] ? 1 : 0,
    ], fn ($v) => $v !== null);
    $period = ($monthLabel ? $monthLabel . ' ' : '') . $filters['year'];
@endphp

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">{{ $sheet['label'] }} · {{ $period }} · {{ $partyLabel ?? $countryLabel ?? 'All countries' }}</h4>
            <div class="text-muted small">
                {{ $procedureLabel ?? \Modules\TradeMarks\Support\TrademarkStatisticsLayout::groupLabels()[$sheet['group']] }}
                · {{ number_format($records->total()) }} {{ \Illuminate\Support\Str::plural('record', $records->total()) }}
            </div>
        </div>
        @if ($fromRelations)
            <a href="{{ route('trademarks.statistics.relations', $backQuery) }}" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left mr-1"></i> Back to clients &amp; associates
            </a>
        @else
            <a href="{{ route('trademarks.statistics.index', $backQuery) }}" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left mr-1"></i> Back to statistics
            </a>
        @endif
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover table-striped mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Trademark</th>
                            <th>AIPT Ref</th>
                            <th>Client Ref</th>
                            <th>Filing No</th>
                            <th>Country</th>
                            <th>Client</th>
                            <th>Associate</th>
                            <th>Counted as</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr>
                                <td class="text-muted">{{ $records->firstItem() + $loop->index }}</td>
                                <td>
                                    <a href="{{ route('trademarkstkts.show', $record['ticket_id']) }}#details" target="_blank" rel="noopener">
                                        {{ $record['trademark_name'] !== '' ? $record['trademark_name'] : 'Ticket #' . $record['ticket_id'] }}
                                    </a>
                                    <div class="text-muted small">Ticket #{{ $record['ticket_id'] }}</div>
                                </td>
                                <td>{{ $record['aiptref'] }}</td>
                                <td>{{ $record['clientref'] }}</td>
                                <td>{{ $record['filing_no'] }}</td>
                                <td>{{ $record['country'] }}</td>
                                <td>{{ $record['client'] }}</td>
                                <td>{{ $record['associate'] }}</td>
                                <td>
                                    {{ $record['counted_as'] }}
                                    @if ($record['from'])
                                        <div class="text-muted small">from {{ $record['from'] }}</div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    {{ \Carbon\Carbon::parse($record['date'])->format('d M Y') }}
                                    <div class="text-muted small">{{ $record['date_label'] }}</div>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('trademarkstkts.show', $record['ticket_id']) }}#details" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                                        Details
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted py-4">No trademarks are counted in this number.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($records->hasPages())
            <div class="card-footer">
                {{ $records->links('pagination::bootstrap-4') }}
            </div>
        @endif
    </div>
</div>
@endsection
