@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.statements'))

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h2 class="fw-bold mb-2">{{ __('clientportal::portal.accounting_statements') }}</h2>
        <p class="text-muted mb-0">{{ __('clientportal::portal.statements_intro') }}</p>
    </div>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-header d-flex flex-wrap justify-content-end align-items-center gap-2">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="{{ __('clientportal::portal.search_statement') }}">
                        <button class="btn btn-sm btn-gradient" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                <div class="card-body">
                    @if($statements->count() === 0)
                        <div class="empty-state">
                            <i class="fas fa-folder-open text-muted"></i>
                            <p class="mb-0">{{ __('clientportal::portal.no_statements') }}</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('clientportal::portal.statement_number', ['id' => '']) }}</th>
                                        <th>{{ __('clientportal::portal.client') }}</th>
                                        <th>{{ __('clientportal::portal.country') }}</th>
                                        <th>{{ __('clientportal::portal.period') }}</th>
                                        <th class="text-end">{{ __('clientportal::portal.lines') }}</th>
                                        <th class="text-end">{{ __('clientportal::portal.total_fees') }}</th>
                                        <th class="text-end">{{ __('clientportal::portal.row_actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($statements as $statement)
                                        <tr>
                                            <td class="fw-semibold">#{{ $statement->id }}</td>
                                            <td>{{ $statement->client->name ?? '—' }}</td>
                                            <td>{{ $statement->country->name ?? $statement->country->country_name ?? '—' }}</td>
                                            <td>
                                                <span class="text-muted">
                                                    {{ $statement->period_start?->format('Y-m-d') ?? '—' }}
                                                    @if($statement->period_end)
                                                        → {{ $statement->period_end->format('Y-m-d') }}
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="text-end">{{ $statement->statement_lines_count ?? 0 }}</td>
                                            <td class="text-end">
                                                {{ number_format((float) ($statement->total_fees_sum ?? 0), 2) }}
                                            </td>
                                            <td class="text-end">
                                                <a class="btn btn-sm btn-outline-secondary"
                                                   href="{{ route('client.accounting.statements.show', $statement->id) }}">
                                                    <i class="fas fa-eye me-1"></i>{{ __('clientportal::portal.view') }}
                                                </a>
                                                <a class="btn btn-sm btn-outline-primary ms-1"
                                                   href="{{ route('client.accounting.statements.export-atb-pdf', $statement->id) }}">
                                                    <i class="fas fa-file-pdf me-1"></i>PDF
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-end">
                            {{ $statements->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

