@extends('accounting::layouts.app')

@section('title', 'Invoice #' . $invoice->invoice_number . ' - Statement Lines')

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Statement Lines for Invoice #{{ $invoice->invoice_number }}</h5>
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
                        <th>Statement</th>
                        <th>Date</th>
                        <th>Particulars</th>
                        <th>Amount (USD)</th>
                        <th>Amount (SAR)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($statementLines as $line)
                        <tr>
                            <td>
                                <a href="{{ route('accounting.statements.show', $line->statement) }}">
                                    {{ $line->statement->period_start->format('M d, Y') }} - 
                                    {{ $line->statement->period_end?->format('M d, Y') ?? 'Present' }}
                                </a>
                            </td>
                            <td>{{ $line->date->format('M d, Y') }}</td>
                            <td>{{ Str::limit($line->particulars, 50) }}</td>
                            <td>{{ money($line->debit_usd + $line->credit_usd, 'USD') }}</td>
                            <td>{{ money($line->payment_sar, 'SAR') }}</td>
                            <td>
                                <a href="{{ route('accounting.statement_lines.show', $line) }}" 
                                   class="btn btn-sm btn-light">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">No statement lines found for this invoice</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="d-flex justify-content-end mt-3">
            {{ $statementLines->links() }}
        </div>
    </div>
</div>
@endsection