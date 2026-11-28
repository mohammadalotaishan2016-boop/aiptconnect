@extends('accounting::layouts.app')

@section('title', 'Invoice #' . $invoice->invoice_number . ' - Payments')

@section('header-buttons')
    <a href="{{ route('accounting.invoices.payments.create', $invoice) }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Record Payment
    </a>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Payments for Invoice #{{ $invoice->invoice_number }}</h5>
            <div>
                <a href="{{ route('accounting.invoices.show', $invoice) }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Invoice
                </a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Currency</th>
                        <th>Exchange Rate</th>
                        <th>Reference</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_on ? $payment->paid_on->format('M d, Y') : 'N/A' }}</td>
                            <td>{{ $payment->method }}</td>
                            <td>{{ money($payment->amount, $payment->currency) }}</td>
                            <td>{{ $payment->currency }}</td>
                            <td>{{ $payment->exchange_rate }}</td>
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
                            <td colspan="7" class="text-center py-4">No payments found for this invoice</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted">
                Total Paid: {{ money($totalPaid, $invoice->currency) }}
            </div>
            <div>
                {{ $payments->links() }}
            </div>
        </div>
    </div>
</div>
@endsection