@extends('patent::layouts.master')

@section('title', __('Notification Details'))

@section('content')
<div class="container-fluid">
    <div class="mb-3">
        <a href="{{ route('patent.notifications.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i> {{ __('Back') }}
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                <div>
                    @php $feeText = $event->type === 'annual_fee_reminder' ? app(\Modules\Patent\Services\AnnualFeeReminderService::class)->presentation($event) : null; @endphp
                    <h4 class="mb-2">{{ $feeText['title'] ?? $event->title }}</h4>
                    <p class="mb-2">{{ $feeText['message'] ?? $event->message }}</p>
                    @if($event->actor_name)
                        <div class="text-muted">
                            {{ __('Updated By') }}:
                            <strong>{{ $event->actor_name }}</strong>
                            ({{ $event->actor_role }})
                        </div>
                    @endif
                    @if($event->deadline_date)
                        <div class="text-muted mt-1">
                            {{ __('Deadline Date') }}: <strong>{{ $event->deadline_date }}</strong>
                        </div>
                    @endif
                </div>
                @if($event->url)
                    <a href="{{ route('patent.notifications.open', ['id' => $event->id]) }}" class="btn btn-primary">
                        {{ $event->type === 'annual_fee_reminder' ? __('Open annual fees') : __('Open Application') }}
                    </a>
                @endif
            </div>
        </div>
    </div>

    @php
        $feeMeta = $event->type === 'annual_fee_reminder' ? (json_decode($event->metadata ?? '', true) ?: []) : [];
        $feeItems = $feeMeta['items'] ?? [];
    @endphp
    @if($feeItems)
        <div class="card shadow-sm border-0 mb-4" id="annualFeeReminderItems">
            <div class="card-header bg-light fw-bold d-flex justify-content-between">
                <span>{{ __('Annual fees in this reminder') }}</span>
                <span class="text-muted small">{{ count($feeItems) }}@if(!empty($feeMeta['truncated'])) / {{ $feeMeta['count'] }}@endif</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Reference') }}</th>
                            <th>{{ __('Country') }}</th>
                            <th>{{ __('Year') }}</th>
                            <th>{{ __('Due Date') }}</th>
                            <th>{{ __('Grace Period End') }}</th>
                            <th class="text-end">{{ __('Penalty') }}</th>
                            <th class="text-end">{{ __('Amount') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($feeItems as $item)
                            <tr>
                                <td class="fw-semibold">{{ $item['ref'] ?? '—' }}<div class="text-muted small">{{ $item['filing_no'] ?? '' }}</div></td>
                                <td>{{ $item['country'] ?? '—' }}</td>
                                <td>{{ $item['fee_year'] ?? '—' }}</td>
                                <td>{{ $item['due_date'] ?? '—' }}</td>
                                <td>{{ $item['grace_period_end'] ?? '—' }}</td>
                                <td class="text-end">
                                    @if(isset($item['penalty']))
                                        {{ number_format((float) $item['penalty'], 2) }}
                                        @if(!empty($item['next_penalty_on']))
                                            <div class="text-danger small">{{ __('→ :amount on :date', ['amount' => number_format((float) $item['next_penalty'], 2), 'date' => $item['next_penalty_on']]) }}</div>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-end">{{ number_format((float) ($item['amount'] ?? 0), 2) }} {{ $item['currency'] ?? '' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('patent.annual-fees-management.show', $item['deadline_id']) }}" class="btn btn-sm btn-outline-primary">{{ __('Open') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if($canViewReads)
        <div class="card shadow-sm border-0">
            <div class="card-header bg-light fw-bold">{{ __('Opened By Role') }}</div>
            <div class="card-body">
                @forelse($readsByRole as $role => $users)
                    <div class="mb-3">
                        <h6 class="mb-2">{{ $role }}</h6>
                        <ul class="list-group list-group-flush">
                            @foreach($users as $read)
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <span>{{ $read->user_name }}</span>
                                    <span class="text-muted small">{{ \Carbon\Carbon::parse($read->read_at)->format('Y-m-d H:i') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-muted mb-0">{{ __('Not opened yet') }}</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
