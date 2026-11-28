@extends('accounting::layouts.app')

@section('title', $service->service_name . ' - Invoice Items')

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Invoice Items for {{ $service->service_name }}</h5>
            <div>
                <a href="{{ route('accounting.services.show', $service) }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Service
                </a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Invoice</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Amount</th>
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
                            <td>{{ $item->invoice->client->name }}</td>
                            <td>{{ $item->created_at->format('M d, Y') }}</td>
                            <td>{{ Str::limit($item->description, 50) }}</td>
                            <td> {{ money($service->invoice_items_sum_line_gross, 'SAR') }} </td>
                            <td>
                                <a href="{{ route('accounting.invoice_items.show', $item) }}" 
                                   class="btn btn-sm btn-light">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">No invoice items found for this service</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">
                        Total: {{ money($totalAmount, 'SAR') }}
                    </div>
            <div>
                {{ $invoiceItems->links() }}
            </div>
        </div>
    </div>
</div>
@endsection