@extends('accounting::layouts.app')

@section('title', $section->section_name . ' - Invoice Items')

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Invoice Items in {{ $section->section_name }}</h5>
            <div>
                <a href="{{ route('accounting.sections.show', $section) }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Section
                </a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Invoice</th>
                        <th>Description</th>
                        <th>Quantity</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoiceItems as $item)
                        <tr>
                            <td>
                                <a href="{{ route('accounting.invoices.show', $item->invoice) }}">
                                    #{{ $item->invoice->invoice_number }}
                                </a>
                            </td>
                            <td>{{ Str::limit($item->description, 50) }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ money($item->line_gross, $item->currency) }}</td>
                            <td>{{ $item->created_at->format('M d, Y') }}</td>
                            <td>
                                <a href="{{ route('accounting.invoice_items.show', $item) }}" 
                                   class="btn btn-sm btn-light">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">No invoice items found in this section</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="d-flex justify-content-end mt-3">
            {{ $invoiceItems->links() }}
        </div>
    </div>
</div>
@endsection