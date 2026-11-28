@extends('accounting::layouts.app')

@section('title', 'Invoice #' . $invoice->invoice_number . ' - Items')

@section('header-buttons')
    <a href="{{ route('accounting.invoices.invoice_items.create', $invoice) }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Item
    </a>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Items for Invoice #{{ $invoice->invoice_number }}</h5>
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
                        <th>Description</th>
                        <th>Section</th>
                        <th>Service</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Tax</th>
                        <th>Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoiceItems as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td>{{ $item->section->section_name ?? '-' }}</td>
                            <td>{{ $item->service->service_name ?? '-' }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ money($item->line_net / $item->quantity, $item->currency) }}</td>
                            <td>{{ money($item->tax_value, $item->currency) }}</td>
                            <td>{{ money($item->line_gross, $item->currency) }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('accounting.invoice_items.show', $item) }}" class="btn btn-sm btn-light">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('accounting.invoice_items.edit', $item) }}" class="btn btn-sm btn-light">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('accounting.invoice_items.destroy', $item) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">No items found for this invoice</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted">
                Subtotal: {{ money($subtotal, $invoice->currency) }}<br>
                Tax: {{ money($taxTotal, $invoice->currency) }}<br>
                <strong>Total: {{ money($grossTotal, $invoice->currency) }}</strong>
            </div>
            <div>
                {{ $invoiceItems->links() }}
            </div>
        </div>
    </div>
</div>
@endsection