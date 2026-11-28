@extends('patent::layouts.master')

@section('title', __('Design Transactions'))

@section('content')
<div class="container-fluid px-4">
    <div class="card shadow rounded-4 border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-dollar-sign"></i> Transactions for Design: {{ $design->design_title ?? 'N/A' }}
            </h4>
            <div>
                <a href="{{ route('patent.design.edit', $design->id) }}" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-left"></i> {{ __('Back to Design') }}
                </a>
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#createTransactionModal">
                    <i class="fas fa-plus"></i> {{ __('Create Transaction') }}
                </button>
                <form action="{{ route('patent.design.sync.transactions', $design->id) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-info btn-sm" onclick="return confirm('Sync transactions from design data?')">
                        <i class="fas fa-sync"></i> {{ __('Sync Transactions') }}
                    </button>
                </form>
            </div>
        </div>

        <div class="card-body">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            @endif

            @if($transactions->count() > 0)
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Reference No') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Country') }}</th>
                            <th>{{ __('Amount') }}</th>
                            <th>{{ __('Amount (USD)') }}</th>
                            <th>{{ __('Currency') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Bill Status') }}</th>
                            <th>{{ __('Description') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $transaction)
                        <tr>
                            <td>{{ $transaction->reference_no }}</td>
                            <td>
                                @php
                                    $type = DB::table('actions_type_transactions')->where('id', $transaction->transaction_type_id)->first();
                                @endphp
                                {{ $type->name ?? 'N/A' }}
                            </td>
                            <td>{{ $transaction->country ?? '-' }}</td>
                            <td>{{ number_format($transaction->amount, 2) }}</td>
                            <td>${{ number_format($transaction->amount_usd, 2) }}</td>
                            <td>{{ $transaction->currency }}</td>
                            <td>{{ $transaction->transaction_date ? date('Y-m-d', strtotime($transaction->transaction_date)) : '-' }}</td>
                            <td>
                                @php
                                    $statusColors = [
                                        'pending' => 'warning',
                                        'approved' => 'success',
                                        'rejected' => 'danger',
                                        'paid' => 'info',
                                        'cancelled' => 'secondary'
                                    ];
                                    $color = $statusColors[$transaction->status] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $color }}">{{ ucfirst($transaction->status) }}</span>
                            </td>
                            <td>
                                @php
                                    $billColors = [
                                        'not_billed' => 'secondary',
                                        'billed' => 'warning',
                                        'partial_paid' => 'info',
                                        'paid' => 'success',
                                        'not_paid' => 'danger',
                                    ];
                                    $billColor = $billColors[$transaction->bill_status] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $billColor }}">{{ ucfirst(str_replace('_', ' ', $transaction->bill_status)) }}</span>
                            </td>
                            <td>{{ $transaction->description ?? '-' }}</td>
                            <td>
                                <a href="{{ route('patent.transactions.show', ['patentId' => $design->id, 'transactionId' => $transaction->id]) }}" 
                                   class="btn btn-sm btn-info" title="{{ __('View') }}">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No transactions found for this design.
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Create Transaction Modal -->
<div class="modal fade" id="createTransactionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Create New Transaction') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('patent.design.transactions.create', $design->id) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Transaction Type') }} <span class="text-danger">*</span></label>
                            <select name="transaction_type_id" class="form-select" required>
                                <option value="">{{ __('Select Type') }}</option>
                                @foreach($transactionTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Country') }}</label>
                            <select name="country" class="form-select">
                                <option value="">{{ __('Select Country') }}</option>
                                @foreach($countries as $country)
                                <option value="{{ $country->code ?? $country->name }}">{{ $country->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Target Type') }}</label>
                            <select name="target_type" class="form-select">
                                <option value="clients">{{ __('Clients') }}</option>
                                <option value="associates">{{ __('Associates') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Target') }}</label>
                            <select name="target_id" class="form-select">
                                <option value="">{{ __('Select') }}</option>
                                @foreach($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->client_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Amount') }} <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Currency') }} <span class="text-danger">*</span></label>
                            <select name="currency" class="form-select" required>
                                <option value="USD">{{ __('USD') }}</option>
                                <option value="EUR">{{ __('EUR') }}</option>
                                <option value="GBP">{{ __('GBP') }}</option>
                                <option value="SAR">{{ __('SAR') }}</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Exchange Rate') }}</label>
                            <input type="number" name="exchange_rate" class="form-control" step="0.0001" value="1.0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Transaction Date') }}</label>
                            <input type="date" name="transaction_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Deadline') }}</label>
                            <input type="date" name="deadline" class="form-control">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">{{ __('Description') }}</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Create Transaction') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection


