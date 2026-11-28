@extends('accounting::layouts.app')

@section('title', 'Invoice Payments')

@section('header-buttons')
    <a href="{{ route('accounting.invoice_payments.export', request()->only('search')) }}" class="btn btn-outline-success">
        <i class="fas fa-file-excel me-2"></i>Export Excel
    </a>
    <a href="{{ route('accounting.invoice_payments.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>New Payment
    </a>
    <a href="{{ route('accounting.invoice_payments.create_bulk') }}" class="btn btn-success">
        <i class="fas fa-money-bill-wave me-2"></i>Bulk Payment
    </a>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <h5 class="card-title mb-0">All Invoice Payments</h5>
            <form action="{{ route('accounting.invoice_payments.index') }}" method="GET" class="d-flex gap-2" role="search">
                <input type="text" class="form-control" name="search" value="{{ old('search', $search ?? '') }}" placeholder="Invoice # or client name..." style="min-width: 220px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                @if(!empty($search))
                    <a href="{{ route('accounting.invoice_payments.index') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </form>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Invoice</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Currency</th>
                        <th>Bank Name</th>
                        <th>Reference</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>
                                <a href="{{ route('accounting.invoices.show', $payment->invoice) }}">
                                    #{{ $payment->invoice->invoice_number }}
                                </a>
                            </td>
                            <td>{{ $payment->invoice->client->name }}</td>
                            <td>{{ $payment->paid_on ? $payment->paid_on->format('M d, Y') : 'N/A' }}</td>
                            <td>{{ $payment->method }}</td>
                            <td>{{ money($payment->amount, $payment->currency) }}</td>
                            <td>{{ $payment->currency }}</td>
                            <td>{{ $payment->bank ? $payment->bank->name : '-' }}
                                
                            </td>
                            <td>{{ $payment->transaction_ref ?? '-' }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('accounting.invoice_payments.show', $payment) }}" class="btn btn-sm btn-light">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('accounting.invoice_payments.edit', $payment) }}" class="btn btn-sm btn-light">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">No payments found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="d-flex justify-content-end mt-3">
            {{ $payments->links() }}
        </div>
    </div>
</div>
@endsection 