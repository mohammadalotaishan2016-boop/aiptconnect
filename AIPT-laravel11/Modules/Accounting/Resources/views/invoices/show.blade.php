@extends('accounting::layouts.app')

@php
use Modules\Accounting\Enums\PaymentMethod;
@endphp

@section('title', 'Invoice #' . $invoice->invoice_number)

@section('header-buttons')
    <div class="d-flex gap-2">
        @if($invoice->status == 'draft')
            <form action="{{ route('accounting.invoices.mark-as-issued', $invoice) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check me-1"></i>Mark as Issued
                </button>
            </form>
        @endif
        
        @if($invoice->status == 'issued')
            <form action="{{ route('accounting.invoices.mark-as-paid', $invoice) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check me-1"></i>Mark as Paid
                </button>
            </form>
        @endif
        
        @if($invoice->status == 'draft')
            <form action="{{ route('accounting.invoices.mark-as-cancelled', $invoice) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-times me-1"></i>Cancel Invoice
                </button>
            </form>
        @endif
        
        <a href="{{ route('accounting.invoices.edit', $invoice) }}" class="btn btn-primary">
            <i class="fas fa-edit me-1"></i>Edit
        </a>
    </div>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-4">
                    <div>
                        <h4>Invoice #{{ $invoice->invoice_number }}</h4>
                        @if($invoice->aipt_ref)
                        <p class="text-muted mb-0">AIPT Ref: <span class="fw-semibold">{{ $invoice->aipt_ref }}</span></p>
                        @endif
                        @if($invoice->issuerBranch)
                        <p class="text-muted mb-0">Issuer Branch: <span class="fw-semibold">{{ $invoice->issuerBranch->name }}{{ $invoice->issuerBranch->code ? ' (' . $invoice->issuerBranch->code . ')' : '' }}</span></p>
                        @endif

   @if($invoice->client_ref)
                        <p class="text-muted mb-0">Client Ref: <span class="fw-semibold">{{ $invoice->client_ref }}</span></p>
                        <br>
                        @endif

                        <p class="text-muted">Date: {{ $invoice->invoice_date ? $invoice->invoice_date->format('F j, Y') : 'N/A' }}</p>
                        <p class="text-muted">Added By: {{ $invoice->added_by_name  ?  $invoice->added_by_name: 'N/A' }}</p>

                        <span class="badge bg-{{ $invoice->status_color }}">
                            Status: {{ ucfirst($invoice->status) }}
                        </span>
                    </div>
                    <div class="text-end">
                        <h3>{{ money($invoice->gross_amount, $invoice->currency) }}</h3>
                        <p class="text-muted">Balance: {{ money($invoice->balance, $invoice->currency) }}</p>
                    </div>
                </div>
                
                <div class="table-responsive mb-4">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Rate</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($invoice->invoiceItems && $invoice->invoiceItems->count() > 0)
                                @foreach($invoice->invoiceItems as $item)
                                    <tr>
                                        <td>{{ $item->description }}</td>
                                        <td class="text-end">{{ $item->quantity }}</td>
                                        <td class="text-end">{{ money($item->from_amount, $item->from_currency) }}</td>
                                        <td class="text-end">{{ money($item->line_gross, $invoice->currency) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        <i class="fas fa-info-circle me-2"></i>
                                        No invoice items found
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Subtotal</th>
                                <th class="text-end">{{ money($invoice->subtotal, $invoice->currency) }}</th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Tax ({{ $invoice->tax_percentage }}%)</th>
                                <th class="text-end">{{ money($invoice->tax_amount, $invoice->currency) }}</th>
                            </tr>
                            <tr>
                                <th colspan="3" class="text-end">Total</th>
                                <th class="text-end">{{ money($invoice->gross_amount, $invoice->currency) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <div class="mb-3">
                    <h5>Notes</h5>
                    <p>{{ $invoice->notes ?? 'No notes available' }}</p>
                </div>

                @php
                    $user = auth()->user();
                    $canSeeAccountingMemo = $user && $user->hasRole(['accounting-manager', 'accounting-employee', 'admin', 'super-admin']);
                @endphp
                @if($canSeeAccountingMemo)
                <div class="mb-3">
                    <h5>Accounting Memo (Internal)</h5>
                    <p>{{ $invoice->accounting_memo ?: '—' }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Client Information</h5>
                @if($invoice->client)
                    <p>
                        <strong>{{ $invoice->client->name }}</strong><br>
                        {{ $invoice->client->billing_address ?? '' }}<br>
                        {{ $invoice->client->email ?? '' }}<br>
                        {{ $invoice->client->phone ?? '' }}
                    </p>
                    <a href="{{ route('accounting.clients.show', $invoice->client) }}" class="btn btn-sm btn-outline-primary">
                        View Client
                    </a>
                @else
                    <p class="text-muted mb-0">{{ $invoice->client_ref ?? 'Client not linked or deleted' }}</p>
                @endif
            </div>
        </div>
        
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Quick Actions</h5>
                <div class="d-grid gap-2">
                    <a href="{{ route('accounting.invoices.invoice_items.index', $invoice) }}" class="btn btn-outline-primary text-start">
                        <i class="fas fa-list me-2"></i> Manage Items
                    </a>
                    <a href="{{ route('accounting.invoices.payments.index', $invoice) }}" class="btn btn-outline-primary text-start">
                        <i class="fas fa-money-bill-wave me-2"></i> Record Payment
                    </a>
                    <a href="{{ route('accounting.invoices.statement_lines.index', $invoice) }}" class="btn btn-outline-primary text-start">
                        <i class="fas fa-chart-line me-2"></i> Related Statement Lines
                    </a>
                    <a href="{{ route('accounting.attachments.index', ['invoice', $invoice->id]) }}" class="btn btn-outline-primary text-start">
                        <i class="fas fa-paperclip me-2"></i> Manage Attachments
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Payment Summary -->
        <div class="card shadow-sm mt-3">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-credit-card me-2"></i>
                    Payment Summary
                </h5>
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-success mb-1">{{ money($invoice->payments->sum('amount'), $invoice->currency) }}</h4>
                        <small class="text-muted">Total Paid</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-{{ $invoice->balance > 0 ? 'danger' : 'success' }} mb-1">{{ money($invoice->balance, $invoice->currency) }}</h4>
                        <small class="text-muted">Balance Due</small>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted">Payment Status:</span>
                    @if($invoice->balance <= 0)
                        <span class="badge bg-success">Fully Paid</span>
                    @elseif($invoice->payments->count() > 0)
                        <span class="badge bg-warning">Partially Paid</span>
                    @else
                        <span class="badge bg-danger">Unpaid</span>
                    @endif
                </div>
                @if($invoice->payments->count() > 0)
                    <div class="mt-2">
                        <small class="text-muted">Recent Payments:</small>
                        <div class="list-group list-group-flush mt-1">
                            @foreach($invoice->payments->take(3) as $payment)
                                <div class="list-group-item px-0 py-1 d-flex justify-content-between align-items-center">
                                    <div>
                                        <small>{{ $payment->paid_on ? $payment->paid_on->format('M d, Y') : 'N/A' }}</small><br>
                                        <small class="text-muted">{{ PaymentMethod::label($payment->method) }}</small>
                                    </div>
                                    <strong>{{ money($payment->amount, $payment->currency) }}</strong>
                                </div>
                            @endforeach
                        </div>
                        @if($invoice->payments->count() > 3)
                            <small class="text-muted">+{{ $invoice->payments->count() - 3 }} more payments</small>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        
        <!-- Related Statement Lines -->
        @if($invoice->statementLines && $invoice->statementLines->count() > 0)
        <div class="card shadow-sm mt-3">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-chart-line me-2"></i>
                    Related Statement Lines
                </h5>
                <p class="text-muted mb-2">This invoice appears on {{ $invoice->statementLines->count() }} statement line(s).</p>
                <a href="{{ route('accounting.invoices.statement_lines.index', $invoice) }}" class="btn btn-sm btn-outline-primary">
                    View all statement lines
                </a>
                <ul class="list-group list-group-flush mt-2">
                    @foreach($invoice->statementLines->take(3) as $line)
                        <li class="list-group-item px-0 py-1 d-flex justify-content-between align-items-center">
                            <span>
                                {{ $line->date ? $line->date->format('M d, Y') : 'N/A' }}
                                — {{ Str::limit($line->particulars, 40) }}
                                @if($line->statement)
                                    <br><small class="text-muted">Statement: {{ $line->statement->period_start->format('M Y') }}–{{ $line->statement->period_end ? $line->statement->period_end->format('M Y') : 'Present' }}</small>
                                @endif
                            </span>
                            <a href="{{ route('accounting.statement_lines.show', $line) }}" class="btn btn-sm btn-light">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if($invoice->statementLines->count() > 3)
                    <small class="text-muted">+{{ $invoice->statementLines->count() - 3 }} more</small>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>
@endsection