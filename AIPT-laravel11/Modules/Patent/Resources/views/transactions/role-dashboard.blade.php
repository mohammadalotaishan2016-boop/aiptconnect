@extends('patent::layouts.master')

@section('title', __('Patent Transactions Dashboard'))

@section('content')
<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header">
                    <h5 class="mb-0">📊 Patent Transactions Dashboard</h5>
                    <small class="text-muted">{{ __('Overview of your patent transaction approvals') }}</small>
                </div>

                <div class="card-body">
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4 class="mb-0">{{ $pendingCount }}</h4>
                                            <p class="mb-0">{{ __('Pending Your Approval') }}</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-clock fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <a href="{{ route('patent.transactions.pending-for-role') }}" class="text-white text-decoration-none">
                                        {{ __('View Details') }} <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4 class="mb-0">{{ $waitingCount }}</h4>
                                            <p class="mb-0">{{ __('Waiting for Others') }}</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-hourglass-half fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <a href="{{ route('patent.transactions.waiting') }}" class="text-white text-decoration-none">
                                        {{ __('View Details') }} <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4 class="mb-0">{{ $completedCount }}</h4>
                                            <p class="mb-0">{{ __('Completed by You') }}</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-check-circle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="card bg-danger text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h4 class="mb-0">{{ $overdueCount }}</h4>
                                            <p class="mb-0">{{ __('Overdue') }}</p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Transactions -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">{{ __('Recent Transactions') }}</h6>
                                </div>
                                <div class="card-body">
                                    @if($recentTransactions->count() > 0)
                                        <div class="table-responsive">
                                            <table class="table table-striped table-hover">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>{{ __('Reference') }}</th>
                                                        <th>{{ __('Patent') }}</th>
                                                        <th>{{ __('Type') }}</th>
                                                        <th>{{ __('Amount') }}</th>
                                                        <th>{{ __('Status') }}</th>
                                                        <th>{{ __('Created') }}</th>
                                                        <th>{{ __('Actions') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($recentTransactions as $transaction)
                                                        <tr>
                                                            <td>
                                                                <strong>{{ $transaction->reference_no }}</strong>
                                                            </td>
                                                            <td>
                                                                <a href="{{ route('patent.tickets.show', $transaction->patent_id) }}" 
                                                                   class="text-decoration-none">
                                                                    {{ $transaction->patent->aipt_ref ?? 'N/A' }}
                                                                </a>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-info">
                                                                    {{ $transaction->transactionType->name ?? 'N/A' }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <strong>{{ $transaction->formatted_amount }}</strong>
                                                                <small class="text-muted d-block">{{ $transaction->currency }}</small>
                                                            </td>
                                                            <td>
                                                                <span class="badge bg-{{ $transaction->status_badge }}">
                                                                    {{ ucfirst($transaction->status) }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <small class="text-muted">
                                                                    {{ $transaction->created_at->format('M d, Y H:i') }}
                                                                </small>
                                                            </td>
                                                            <td>
                                                                <a href="{{ route('patent.transactions.edit', [$transaction->patent_id, $transaction->id]) }}" 
                                                                   class="btn btn-sm btn-outline-primary">
                                                                    <i class="fas fa-eye"></i> {{ __('View') }}
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="text-center py-4">
                                            <i class="fas fa-inbox fa-2x text-muted mb-3"></i>
                                            <p class="text-muted">No recent transactions found.</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">{{ __('Quick Actions') }}</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3 mb-3">
                                            <a href="{{ route('patent.transactions.pending-for-role') }}" 
                                               class="btn btn-warning w-100">
                                                <i class="fas fa-clock"></i> {{ __('Pending Approvals') }}
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <a href="{{ route('patent.transactions.waiting') }}" 
                                               class="btn btn-info w-100">
                                                <i class="fas fa-hourglass-half"></i> {{ __('Waiting Transactions') }}
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <a href="{{ route('patent.tickets.index') }}" 
                                               class="btn btn-primary w-100">
                                                <i class="fas fa-list"></i> {{ __('All Patents') }}
                                            </a>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <a href="{{ route('patent.dashboard') }}" 
                                               class="btn btn-secondary w-100">
                                                <i class="fas fa-home"></i> {{ __('Patent Dashboard') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .card {
        transition: transform 0.2s ease-in-out;
    }
    
    .card:hover {
        transform: translateY(-2px);
    }
    
    .card-footer a:hover {
        text-decoration: underline !important;
    }
    
    .table th {
        border-top: none;
        font-weight: 600;
    }
    
    .table td {
        vertical-align: middle;
    }
</style>
@endpush
