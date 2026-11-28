@if(isset($useRestrictedLayout) && $useRestrictedLayout)
    @extends('patent::layouts.restricted')
@else
    @extends('patent::layouts.master')
@endif

@section('title', __('Patent Transaction Reports'))

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        @if(isset($useRestrictedLayout) && $useRestrictedLayout)
                            <li class="breadcrumb-item"><a href="{{ route('accounting.dashboard') }}">{{ __('Accounting Dashboard') }}</a></li>
                            <li class="breadcrumb-item active">{{ __('Patent Transaction Reports') }}</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ route('patent.dashboard') }}">{{ __('Dashboard') }}</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('patent.applications.index') }}">{{ __('Patent Applications') }}</a></li>
                            <li class="breadcrumb-item active">{{ __('Transaction Reports') }}</li>
                        @endif
                    </ol>
                </div>
                <div class="page-title-left">
                    @if(isset($useRestrictedLayout) && $useRestrictedLayout)
                        <a href="{{ route('accounting.dashboard') }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> {{ __('Back to Accounting') }}
                        </a>
                    @else
                        <a href="{{ route('patent.applications.index') }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> {{ __('Back to Applications') }}
                        </a>
                    @endif
                </div>
                <h4 class="page-title">{{ __('Patent Transaction Reports') }}</h4>
            </div>
        </div>
    </div>

    <!-- Quick Access Menu -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('Quick Access') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <a href="{{ route('patent.reports.summary') }}" class="btn btn-outline-primary w-100 mb-2">
                                <i class="mdi mdi-chart-line me-1"></i> {{ __('Summary Report') }}
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('patent.reports.detailed') }}" class="btn btn-outline-info w-100 mb-2">
                                <i class="mdi mdi-file-document-outline me-1"></i> {{ __('Detailed Report') }}
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('patent.reports.financial') }}" class="btn btn-outline-success w-100 mb-2">
                                <i class="mdi mdi-currency-usd me-1"></i> {{ __('Financial Report') }}
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('patent.applications.index') }}" class="btn btn-outline-secondary w-100 mb-2">
                                <i class="mdi mdi-arrow-left me-1"></i> {{ __('Back to Applications') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Summary Report Card -->
        <div class="col-lg-4 col-md-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end">
                        <i class="mdi mdi-chart-line widget-icon bg-success-lighten text-success"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="{{ __('Summary Report') }}">{{ __('Summary Report') }}</h5>
                    <h3 class="mt-3 mb-3">{{ __('Overview') }}</h3>
                    <p class="mb-0 text-muted">
                        <span class="text-success me-2"><i class="mdi mdi-arrow-up-bold"></i></span>
                        {{ __('Complete statistical overview of all patent transactions') }}
                    </p>
                    <div class="mt-3">
                        <a href="{{ route('patent.reports.summary') }}" class="btn btn-success btn-sm">
                            <i class="mdi mdi-chart-line me-1"></i> {{ __('View Summary') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Report Card -->
        <div class="col-lg-4 col-md-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end">
                        <i class="mdi mdi-file-document-outline widget-icon bg-info-lighten text-info"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="{{ __('Detailed Report') }}">{{ __('Detailed Report') }}</h5>
                    <h3 class="mt-3 mb-3">{{ __('Transactions') }}</h3>
                    <p class="mb-0 text-muted">
                        <span class="text-info me-2"><i class="mdi mdi-arrow-up-bold"></i></span>
                        {{ __('Comprehensive list of all transactions with filters') }}
                    </p>
                    <div class="mt-3">
                        <a href="{{ route('patent.reports.detailed') }}" class="btn btn-info btn-sm">
                            <i class="mdi mdi-file-document-outline me-1"></i> {{ __('View Details') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Financial Report Card -->
        <div class="col-lg-4 col-md-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end">
                        <i class="mdi mdi-currency-usd widget-icon bg-warning-lighten text-warning"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="{{ __('Financial Report') }}">{{ __('Financial Report') }}</h5>
                    <h3 class="mt-3 mb-3">{{ __('Financial') }}</h3>
                    <p class="mb-0 text-muted">
                        <span class="text-warning me-2"><i class="mdi mdi-arrow-up-bold"></i></span>
                        {{ __('Revenue analysis and financial statistics') }}
                    </p>
                    <div class="mt-3">
                        <a href="{{ route('patent.reports.financial') }}" class="btn btn-warning btn-sm">
                            <i class="mdi mdi-currency-usd me-1"></i> {{ __('View Financial') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Quick Stats -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ __('Quick Statistics') }}</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-primary">{{ \Modules\Patent\Entities\PatentTransaction::count() }}</h3>
                                <p class="text-muted mb-0">{{ __('Total Transactions') }}</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-success">${{ number_format(\Modules\Patent\Entities\PatentTransaction::sum('amount_usd'), 2) }}</h3>
                                <p class="text-muted mb-0">{{ __('Total Amount (USD)') }}</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-info">{{ \Modules\Patent\Entities\PatentTransaction::distinct('patent_id')->count('patent_id') }}</h3>
                                <p class="text-muted mb-0">{{ __('Patents with Transactions') }}</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h3 class="text-warning">{{ \Modules\Patent\Entities\PatentTransaction::distinct('country')->count('country') }}</h3>
                                <p class="text-muted mb-0">{{ __('Countries') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Transactions -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ __('Recent Transactions') }}</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>{{ __('Reference') }}</th>
                                    <th>{{ __('AIPT Reference') }}</th>
                                    <th>{{ __('Type') }}</th>
                                    <th>{{ __('Country') }}</th>
                                    <th>{{ __('Amount (USD)') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(\Modules\Patent\Entities\PatentTransaction::with(['transactionType', 'patent'])->latest()->limit(10)->get() as $transaction)
                                <tr>
                                    <td>
                                        <a href="{{ route('patent.transactions.show', [$transaction->patent_id, $transaction->id]) }}" class="text-decoration-none">
                                            {{ $transaction->reference_no }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary">{{ $transaction->aipt_ref }}</span>
                                    </td>
                                    <td>{{ $transaction->transactionType->name ?? 'N/A' }}</td>
                                    <td>{{ $transaction->country ?? 'N/A' }}</td>
                                    <td><strong>${{ number_format($transaction->amount_usd, 2) }}</strong></td>
                                    <td>
                                        <span class="badge bg-{{ $transaction->status_badge }}">
                                            {{ ucfirst($transaction->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $transaction->transaction_date ? $transaction->transaction_date->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">{{ __('No transactions found') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.widget-flat {
    transition: transform 0.2s;
}

.widget-flat:hover {
    transform: translateY(-2px);
}

.widget-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.bg-success-lighten {
    background-color: rgba(40, 167, 69, 0.1) !important;
}

.bg-info-lighten {
    background-color: rgba(23, 162, 184, 0.1) !important;
}

.bg-warning-lighten {
    background-color: rgba(255, 193, 7, 0.1) !important;
}
</style>
@endpush
