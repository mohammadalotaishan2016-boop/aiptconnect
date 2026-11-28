@extends('accounting::layouts.app')

@section('title', 'Invoice Statement Lines - ' . $invoice->invoice_number)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-chart-line me-2"></i>
                            Related Statement Lines - Invoice #{{ $invoice->invoice_number }}
                        </h3>
                        <a href="{{ route('accounting.invoices.show', $invoice) }}" class="btn btn-light btn-sm">
                            <i class="fas fa-arrow-left me-1"></i> Back to Invoice
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if($invoice->statementLines->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Statement</th>
                                        <th>Date</th>
                                        <th>Line No</th>
                                        <th>Filing No.</th>
                                        <th>Particulars</th>
                                        <th class="text-end">Total Fees</th>
                                        <th class="text-end">Debit (USD)</th>
                                        <th class="text-end">Credit (USD)</th>
                                        <th class="text-end">Balance (USD)</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->statementLines as $line)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                @if($line->statement)
                                                    <a href="{{ route('accounting.statements.show', $line->statement) }}">
                                                        {{ $line->statement->period_start->format('M d, Y') }} –
                                                        {{ $line->statement->period_end ? $line->statement->period_end->format('M d, Y') : 'Present' }}
                                                    </a>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>{{ $line->date ? $line->date->format('M d, Y') : 'N/A' }}</td>
                                            <td>{{ $line->line_no ?? '—' }}</td>
                                            <td>{{ $line->filing_no ?? '—' }}</td>
                                            <td>{{ Str::limit($line->particulars, 50) }}</td>
                                            <td class="text-end">{{ money($line->total_fees, 'USD') }}</td>
                                            <td class="text-end">{{ money($line->debit_usd, 'USD') }}</td>
                                            <td class="text-end">{{ money($line->credit_usd, 'USD') }}</td>
                                            <td class="text-end">{{ money($line->balance_usd, 'USD') }}</td>
                                            <td>
                                                <a href="{{ route('accounting.statement_lines.show', $line) }}" class="btn btn-sm btn-outline-primary" title="View statement line">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="6" class="text-end fw-bold">Totals:</td>
                                        <td class="text-end fw-bold">{{ money($invoice->statementLines->sum('total_fees'), 'USD') }}</td>
                                        <td class="text-end fw-bold">{{ money($invoice->statementLines->sum('debit_usd'), 'USD') }}</td>
                                        <td class="text-end fw-bold">{{ money($invoice->statementLines->sum('credit_usd'), 'USD') }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            No statement lines found for this invoice. Statement lines are created when this invoice is included in a client statement (e.g. via statement import or manual entry).
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
