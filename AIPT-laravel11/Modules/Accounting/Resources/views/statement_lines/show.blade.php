@extends('accounting::layouts.app')

@section('title', 'Statement Line Details')

@section('header-buttons')
    <a href="{{ route('accounting.statements.show', $statementLine->statement) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Statement
    </a>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-file-alt me-2"></i>
                    Statement Line Details
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Basic Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Date:</strong></td>
                                <td>{{ $statementLine->date->format('M d, Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Line Number:</strong></td>
                                <td>{{ $statementLine->line_no ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Filing No.:</strong></td>
                                <td>{{ $statementLine->filing_no ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Particulars:</strong></td>
                                <td>{{ $statementLine->particulars }}</td>
                            </tr>
                            @if($statementLine->invoice)
                            <tr>
                                <td><strong>Invoice:</strong></td>
                                <td>
                                    <a href="{{ route('accounting.invoices.show', $statementLine->invoice) }}">
                                        #{{ $statementLine->invoice->invoice_number }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>AIPT Ref:</strong></td>
                                <td>{{ $statementLine->invoice->aipt_ref ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Client Ref:</strong></td>
                                <td>{{ $statementLine->invoice->client_ref ?? 'N/A' }}</td>
                            </tr>
                            @else
                            <tr>
                                <td><strong>Client Ref:</strong></td>
                                <td>{{ $statementLine->statement->client->reference ?? 'N/A' }}</td>
                            </tr>
                            @endif
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Financial Details</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Exchange Rate:</strong></td>
                                <td>{{ number_format($statementLine->exchange_rate, 4) }} SAR/USD</td>
                            </tr>
                            <tr>
                                <td><strong>Total Fees:</strong></td>
                                <td>{{ money($statementLine->total_fees, 'SAR') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Debit SAR:</strong></td>
                                <td>{{ money($statementLine->total_fees, 'SAR') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Credit SAR:</strong></td>
                                <td>{{ money($statementLine->payment_sar, 'SAR') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Balance SAR:</strong></td>
                                <td>{{ money(((float) $statementLine->total_fees - (float) $statementLine->payment_sar), 'SAR') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Balance USD:</strong></td>
                                <td>{{ money(((float) $statementLine->debit_usd - (float) $statementLine->credit_usd), 'USD') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-6">
                        <h6 class="text-muted">Fee Breakdown</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Official Fees:</strong></td>
                                <td>{{ money($statementLine->official_fees, 'SAR') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Attorney Fees:</strong></td>
                                <td>{{ money($statementLine->attorney_fees, 'SAR') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Discount:</strong></td>
                                <td>{{ money($statementLine->discount_amount, 'SAR') }}</td>
                            </tr>
                            <tr>
                                <td><strong>VAT Amount:</strong></td>
                                <td>{{ money($statementLine->vat_amount, 'SAR') }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Payment Details</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Debit USD:</strong></td>
                                <td>{{ money($statementLine->debit_usd, 'USD') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Payment SAR:</strong></td>
                                <td>{{ money($statementLine->payment_sar, 'SAR') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Credit USD:</strong></td>
                                <td>{{ money($statementLine->credit_usd, 'USD') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Balance (Debit - Credit) USD:</strong></td>
                                <td>{{ money(((float) $statementLine->debit_usd - (float) $statementLine->credit_usd), 'USD') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if($statementLine->remarks)
                <div class="mt-4">
                    <h6 class="text-muted">Remarks</h6>
                    <div class="alert alert-light">
                        {{ $statementLine->remarks }}
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-cogs me-2"></i>
                    Quick Actions
                </h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="{{ route('accounting.statement_lines.edit', $statementLine) }}" class="btn btn-outline-primary text-start">
                        <i class="fas fa-edit me-2"></i> Edit Statement Line
                    </a>
                    <a href="{{ route('accounting.statement_lines.statement.show', $statementLine) }}" class="btn btn-outline-info text-start">
                        <i class="fas fa-file-alt me-2"></i> View Statement
                    </a>
                    @if($statementLine->invoice)
                    <a href="{{ route('accounting.statement_lines.invoice.show', $statementLine) }}" class="btn btn-outline-secondary text-start">
                        <i class="fas fa-file-invoice me-2"></i> View Invoice
                    </a>
                    @endif
                    <form action="{{ route('accounting.statement_lines.destroy', $statementLine) }}" method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger text-start w-100" 
                                onclick="return confirm('Are you sure you want to delete this statement line?')">
                            <i class="fas fa-trash me-2"></i> Delete Statement Line
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="card shadow-sm mt-3">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    Statement Information
                </h6>
            </div>
            <div class="card-body">
                <p><strong>Statement ID:</strong> {{ $statementLine->statement->id }}</p>
                <p><strong>Client:</strong> {{ $statementLine->statement->client->name }}</p>
                <p><strong>Period:</strong> {{ $statementLine->statement->period_start->format('M d, Y') }} - {{ $statementLine->statement->period_end ? $statementLine->statement->period_end->format('M d, Y') : 'Ongoing' }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
