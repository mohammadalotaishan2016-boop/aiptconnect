@extends('accounting::layouts.app')

@section('title', 'Invoice Payments - ' . $invoice->invoice_number)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-credit-card me-2"></i>
                            Invoice Payments - {{ $invoice->invoice_number }}
                        </h3>
                        <div>
                            <a href="{{ route('accounting.invoices.payments.create', $invoice) }}" class="btn btn-light btn-sm me-2">
                                <i class="fas fa-plus me-1"></i> Add Payment
                            </a>
                            <a href="{{ route('accounting.invoices.show', $invoice) }}" class="btn btn-light btn-sm">
                                <i class="fas fa-arrow-left me-1"></i> Back to Invoice
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if($invoice->payments->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Date</th>
                                        <th>Method</th>
                                        <th>Amount</th>
                                        <th>Currency</th>
                                        <th>Exchange Rate</th>
                                        <th>Transaction Ref</th>
                                        <th>Notes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->payments as $payment)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $payment->paid_on ? $payment->paid_on->format('M d, Y') : 'N/A' }}</td>
                                            <td>
                                                <span class="badge bg-info">{{ ucfirst($payment->method) }}</span>
                                            </td>
                                            <td>
                                                <span class="fw-bold">${{ number_format($payment->amount, 2) }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">{{ $payment->currency }}</span>
                                            </td>
                                            <td>{{ number_format($payment->exchange_rate, 8) }}</td>
                                            <td>
                                                @if($payment->transaction_ref)
                                                    <span class="text-muted">{{ $payment->transaction_ref }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($payment->notes)
                                                    <span class="text-muted">{{ Str::limit($payment->notes, 30) }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('accounting.invoice_payments.show', $payment) }}" 
                                                       class="btn btn-sm btn-outline-primary" title="View">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('accounting.invoice_payments.edit', $payment) }}" 
                                                       class="btn btn-sm btn-outline-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="3" class="text-end fw-bold">Total Payments:</td>
                                        <td class="fw-bold text-success">${{ number_format($invoice->payments->sum('amount'), 2) }}</td>
                                        <td colspan="4"></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end fw-bold">Remaining Balance:</td>
                                        <td class="fw-bold text-danger">${{ number_format($invoice->balance, 2) }}</td>
                                        <td colspan="4"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No payments found for this invoice.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 