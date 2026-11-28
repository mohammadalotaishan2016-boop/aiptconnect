@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.statement_number', ['id' => $statement->id]))

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h4 class="fw-bold mb-1">{{ __('clientportal::portal.statement_number', ['id' => $statement->id]) }}</h4>
                    <div class="text-muted small">
                        {{ $statement->client->name ?? '—' }}
                        @if($statement->country)
                            · {{ $statement->country->name ?? $statement->country->country_name ?? '—' }}
                        @endif
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-secondary" href="{{ route('client.accounting.statements.index') }}">
                        <i class="fas fa-arrow-left me-1"></i>{{ __('clientportal::portal.back') }}
                    </a>
                    <a class="btn btn-outline-primary" href="{{ route('client.accounting.statements.export-atb-pdf', $statement->id) }}">
                        <i class="fas fa-file-pdf me-1"></i>{{ __('clientportal::portal.download_pdf') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Summary / metadata -->
        <div class="col-lg-4">
            <div class="card-custom h-100">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>{{ __('clientportal::portal.statement_summary') }}</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="small text-muted mb-1">{{ __('clientportal::portal.client') }}</div>
                        <div class="fw-semibold">
                            {{ $statement->client->name ?? '—' }}
                            @if($statement->client?->reference)
                                <span class="badge bg-light text-muted ms-1">{{ __('clientportal::portal.reference_short') }}: {{ $statement->client->reference }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="small text-muted mb-1">{{ __('clientportal::portal.period') }}</div>
                        <div class="fw-semibold">
                            {{ $statement->period_start?->format('Y-m-d') ?? '—' }}
                            @if($statement->period_end)
                                → {{ $statement->period_end->format('Y-m-d') }}
                            @endif
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="small text-muted mb-1">{{ __('clientportal::portal.opening_balance') }}</div>
                        <div class="fw-semibold">{{ number_format((float) ($statement->opening_balance_usd ?? 0), 2) }}</div>
                    </div>

                    <div class="mb-3">
                        <div class="small text-muted mb-1">{{ __('clientportal::portal.lines') }}</div>
                        <div class="fw-semibold">{{ $lines->count() }}</div>
                    </div>

                    <div>
                        <div class="small text-muted mb-1">{{ __('clientportal::portal.total_debit') }}</div>
                        <div class="fw-semibold text-primary">{{ number_format((float) $lines->sum('total_fees'), 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lines table -->
        <div class="col-lg-8">
            <div class="card-custom">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">
                        <i class="fas fa-list me-2"></i>
                        {{ __('clientportal::portal.statement_lines') }}
                    </h6>
                    <span class="badge badge-custom badge-gradient-primary">{{ $lines->count() }}</span>
                </div>
                <div class="card-body">
                    @if($lines->count() === 0)
                        <div class="empty-state">
                            <i class="fas fa-inbox text-muted"></i>
                            <p class="mb-0">{{ __('clientportal::portal.no_statement_lines') }}</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-striped align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('clientportal::portal.date') }}</th>
                                        <th>{{ __('clientportal::portal.invoice_no') }}</th>
                                        <th>{{ __('clientportal::portal.particulars') }}</th>
                                        <th class="text-end">{{ __('clientportal::portal.debit') }}</th>
                                        <th class="text-end">{{ __('clientportal::portal.credit') }}</th>
                                        <th>{{ __('clientportal::portal.client_ref') }}</th>
                                        <th>{{ __('clientportal::portal.remarks') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lines as $line)
                                        @php
                                            // Match ATB export logic: debit from total_fees, credit from credit_usd or payment_sar
                                            $debit = (float) ($line->total_fees ?? 0);
                                            $credit = (float) ($line->credit_usd ?? 0);
                                            if ($credit == 0 && (float) ($line->payment_sar ?? 0) != 0) {
                                                $credit = (float) $line->payment_sar;
                                            }
                                            $clientRef = $line->invoice
                                                ? ($line->invoice->client_ref ?? $statement->client->reference ?? '')
                                                : ($statement->client->reference ?? '');
                                        @endphp
                                        <tr>
                                            <td class="fw-semibold">{{ $line->line_no ?? '—' }}</td>
                                            <td>{{ $line->date?->format('Y-m-d') ?? '—' }}</td>
                                            <td class="text-muted">{{ $line->invoice?->invoice_number ?? '—' }}</td>
                                            <td>{{ $line->particulars ?? '—' }}</td>
                                            <td class="text-end">{{ $debit ? number_format($debit, 0) : '–' }}</td>
                                            <td class="text-end">{{ $credit ? number_format($credit, 0) : '–' }}</td>
                                            <td>{{ $clientRef ?: '—' }}</td>
                                            <td class="text-muted">{{ $line->remarks ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

