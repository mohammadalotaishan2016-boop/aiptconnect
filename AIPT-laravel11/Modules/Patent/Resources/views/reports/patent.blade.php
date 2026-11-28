@extends('patent::layouts.master')

@section('title', __('Patent Transaction Report') . ' - ' . $patent->aipt_ref)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('patent.dashboard') }}">{{ __('Dashboard') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('patent.reports.index') }}">{{ __('Reports') }}</a></li>
                        <li class="breadcrumb-item active">{{ __('Patent Report') }}</li>
                    </ol>
                </div>
                <h4 class="page-title">Patent Transaction Report - {{ $patent->aipt_ref }}</h4>
            </div>
        </div>
    </div>

    <!-- Patent Information -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ __('Patent Information') }}</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>{{ __('AIPT Reference:') }}</strong></td>
                                    <td><span class="badge bg-primary">{{ $patent->aipt_ref }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Client Reference:</strong></td>
                                    <td>{{ $patent->client_ref ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Application Title:</strong></td>
                                    <td>{{ $patent->application_title ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>{{ __('Status:') }}</strong></td>
                                    <td><span class="badge bg-info">{{ $patent->application_status ?? 'N/A' }}</span></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>PCT Number:</strong></td>
                                    <td>{{ $patent->pct_no ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>PCT Date:</strong></td>
                                    <td>{{ $patent->pct_date ? \Carbon\Carbon::parse($patent->pct_date)->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Created:</strong></td>
                                    <td>{{ $patent->created_at ? $patent->created_at->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Last Updated:</strong></td>
                                    <td>{{ $patent->updated_at ? $patent->updated_at->format('M d, Y') : 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ __('Filters') }}</h4>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('patent.reports.patent', $patent->id) }}">
                        <div class="row">
                            <div class="col-md-3">
                                <label for="date_from" class="form-label">{{ __('Date From') }}</label>
                                <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                            </div>
                            <div class="col-md-3">
                                <label for="date_to" class="form-label">{{ __('Date To') }}</label>
                                <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label">{{ __('Status') }}</label>
                                <select name="status" id="status" class="form-select">
                                    <option value="">{{ __('All Statuses') }}</option>
                                    <option value="pending" {{ $filters['status'] == 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                                    <option value="approved" {{ $filters['status'] == 'approved' ? 'selected' : '' }}>{{ __('Approved') }}</option>
                                    <option value="paid" {{ $filters['status'] == 'paid' ? 'selected' : '' }}>{{ __('Paid') }}</option>
                                    <option value="rejected" {{ $filters['status'] == 'rejected' ? 'selected' : '' }}>{{ __('Rejected') }}</option>
                                    <option value="cancelled" {{ $filters['status'] == 'cancelled' ? 'selected' : '' }}>{{ __('Cancelled') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="country" class="form-label">{{ __('Country') }}</label>
                                <input type="text" name="country" id="country" class="form-control" value="{{ $filters['country'] }}" placeholder="{{ __('Enter country') }}">
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="mdi mdi-filter me-1"></i> {{ __('Apply Filters') }}
                                </button>
                                <a href="{{ route('patent.reports.patent', $patent->id) }}" class="btn btn-secondary">
                                    <i class="mdi mdi-refresh me-1"></i> {{ __('Clear Filters') }}
                                </a>
                                <a href="{{ route('patent.transactions.index', $patent->id) }}" class="btn btn-info">
                                    <i class="mdi mdi-eye me-1"></i> {{ __('View All Transactions') }}
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Patent Statistics -->
    <div class="row">
        <div class="col-lg-3 col-md-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end">
                        <i class="mdi mdi-receipt widget-icon bg-primary-lighten text-primary"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="{{ __('Total Transactions') }}">{{ __('Total Transactions') }}</h5>
                    <h3 class="mt-3 mb-3">{{ number_format($patentStats['total_transactions']) }}</h3>
                    <p class="mb-0 text-muted">
                        <span class="text-primary me-2"><i class="mdi mdi-arrow-up-bold"></i></span>
                        {{ __('All transactions') }}
                    </p>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end">
                        <i class="mdi mdi-currency-usd widget-icon bg-success-lighten text-success"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="{{ __('Total Amount') }}">{{ __('Total Amount') }}</h5>
                    <h3 class="mt-3 mb-3">${{ number_format($patentStats['total_amount'], 2) }}</h3>
                    <p class="mb-0 text-muted">
                        <span class="text-success me-2"><i class="mdi mdi-arrow-up-bold"></i></span>
                        {{ __('All time value') }}
                    </p>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end">
                        <i class="mdi mdi-check-circle widget-icon bg-info-lighten text-info"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="{{ __('Paid Amount') }}">{{ __('Paid Amount') }}</h5>
                    <h3 class="mt-3 mb-3">${{ number_format($patentStats['paid_amount'], 2) }}</h3>
                    <p class="mb-0 text-muted">
                        <span class="text-info me-2"><i class="mdi mdi-arrow-up-bold"></i></span>
                        {{ __('Completed payments') }}
                    </p>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card widget-flat">
                <div class="card-body">
                    <div class="float-end">
                        <i class="mdi mdi-clock-outline widget-icon bg-warning-lighten text-warning"></i>
                    </div>
                    <h5 class="text-muted fw-normal mt-0" title="{{ __('Pending Amount') }}">{{ __('Pending Amount') }}</h5>
                    <h3 class="mt-3 mb-3">${{ number_format($patentStats['pending_amount'], 2) }}</h3>
                    <p class="mb-0 text-muted">
                        <span class="text-warning me-2"><i class="mdi mdi-arrow-up-bold"></i></span>
                        {{ __('Awaiting payment') }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Statistics -->
    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ __('Transaction Timeline') }}</h4>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <h5 class="text-muted">{{ __('First Transaction') }}</h5>
                        <h4 class="text-primary">{{ $patentStats['first_transaction'] ? \Carbon\Carbon::parse($patentStats['first_transaction'])->format('M d, Y') : 'N/A' }}</h4>
                    </div>
                    <hr>
                    <div class="text-center">
                        <h5 class="text-muted">{{ __('Last Transaction') }}</h5>
                        <h4 class="text-success">{{ $patentStats['last_transaction'] ? \Carbon\Carbon::parse($patentStats['last_transaction'])->format('M d, Y') : 'N/A' }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ __('Average Transaction') }}</h4>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <h3 class="text-info">${{ number_format($patentStats['average_transaction'], 2) }}</h3>
                        <p class="text-muted mb-0">{{ __('Mean transaction value') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ __('Payment Status') }}</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <div class="text-center">
                                <h4 class="text-success">${{ number_format($patentStats['paid_amount'], 2) }}</h4>
                                <p class="text-muted mb-0">{{ __('Paid') }}</p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-center">
                                <h4 class="text-warning">${{ number_format($patentStats['pending_amount'], 2) }}</h4>
                                <p class="text-muted mb-0">{{ __('Pending') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Transactions List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ __('Transactions') }}</h4>
                </div>
                <div class="card-body">
                    @if($transactions->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>{{ __('Reference') }}</th>
                                    <th>{{ __('Type') }}</th>
                                    <th>{{ __('Country') }}</th>
                                    <th>{{ __('Amount (USD)') }}</th>
                                    <th>Amount (Original)</th>
                                    <th>{{ __('Currency') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transactions as $transaction)
                                <tr>
                                    <td>
                                        <a href="{{ route('patent.transactions.show', [$transaction->patent_id, $transaction->id]) }}" class="text-decoration-none">
                                            {{ $transaction->reference_no }}
                                        </a>
                                    </td>
                                    <td>{{ $transaction->transactionType->name ?? 'N/A' }}</td>
                                    <td>{{ $transaction->country ?? 'N/A' }}</td>
                                    <td><strong>${{ number_format($transaction->amount_usd, 2) }}</strong></td>
                                    <td>{{ number_format($transaction->amount, 2) }}</td>
                                    <td>{{ $transaction->currency }}</td>
                                    <td>
                                        <span class="badge bg-{{ $transaction->status_badge }}">
                                            {{ ucfirst($transaction->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $transaction->transaction_date ? $transaction->transaction_date->format('M d, Y') : 'N/A' }}</td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('patent.transactions.show', [$transaction->patent_id, $transaction->id]) }}" class="btn btn-outline-primary" title="{{ __('View') }}">
                                                <i class="mdi mdi-eye"></i>
                                            </a>
                                            <a href="{{ route('patent.transactions.edit', [$transaction->patent_id, $transaction->id]) }}" class="btn btn-outline-secondary" title="{{ __('Edit') }}">
                                                <i class="mdi mdi-pencil"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-4">
                        <i class="mdi mdi-information-outline text-muted" style="font-size: 48px;"></i>
                        <h5 class="text-muted mt-3">{{ __('No transactions found') }}</h5>
                        <p class="text-muted">This patent has no transactions matching the current filters.</p>
                        <a href="{{ route('patent.transactions.create', $patent->id) }}" class="btn btn-primary">
                            <i class="mdi mdi-plus me-1"></i> {{ __('Add Transaction') }}
                        </a>
                    </div>
                    @endif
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

.bg-primary-lighten {
    background-color: rgba(13, 110, 253, 0.1) !important;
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

.table td {
    vertical-align: middle;
}

.btn-group-sm .btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}
</style>
@endpush
