@extends('accounting::layouts.app')

@section('title', 'Invoice Items')

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Invoice</th>
                        <th>Description</th>
                        <th>Section</th>
                        <th>Service</th>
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
                            <td>{{ $item->section->section_name ?? '-' }}</td>
                            <td>{{ $item->service->service_name ?? '-' }}</td>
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
                            <td colspan="7" class="text-center py-4">No invoice items found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="d-flex justify-content-end">
            {{ $invoiceItems->links() }}
        </div>
    </div>
</div>
@endsection