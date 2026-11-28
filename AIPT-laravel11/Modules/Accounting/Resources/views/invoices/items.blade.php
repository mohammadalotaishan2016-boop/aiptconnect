@extends('accounting::layouts.app')

@section('title', 'Invoice Items - ' . $invoice->invoice_number)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-list me-2"></i>
                            Invoice Items - {{ $invoice->invoice_number }}
                        </h3>
                        <a href="{{ route('accounting.invoices.show', $invoice) }}" class="btn btn-light btn-sm">
                            <i class="fas fa-arrow-left me-1"></i> Back to Invoice
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if($invoice->invoiceItems->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Description</th>
                                        <th>Quantity</th>
                                        <th>From Amount</th>
                                        <th>From Currency</th>
                                        <th>Exchange Rate</th>
                                        <th>To Amount (USD)</th>
                                        <th>Line Net</th>
                                        <th>Tax %</th>
                                        <th>Tax Amount</th>
                                        <th>Line Gross</th>
                                        <th>Section</th>
                                        <th>Service</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->invoiceItems as $item)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <strong>{{ $item->description }}</strong>
                                            </td>
                                            <td>{{ $item->quantity ?? 0 }}</td>
                                            <td>${{ number_format($item->from_amount ?? 0, 2) }}</td>
                                            <td>
                                                <span class="badge bg-info">{{ $item->from_currency ?? 'USD' }}</span>
                                            </td>
                                            <td>{{ number_format($item->exchange_rate ?? 1, 8) }}</td>
                                            <td>
                                                <span class="fw-bold text-success">${{ number_format($item->to_amount ?? 0, 2) }}</span>
                                            </td>
                                            <td>${{ number_format($item->line_net ?? 0, 2) }}</td>
                                            <td>{{ number_format($item->tax_percentage ?? 0, 2) }}%</td>
                                            <td>${{ number_format($item->tax_amount ?? 0, 2) }}</td>
                                            <td>
                                                <span class="fw-bold">${{ number_format($item->line_gross ?? 0, 2) }}</span>
                                            </td>
                                            <td>
                                                @if($item->section)
                                                    <span class="badge bg-secondary">{{ $item->section->section_name }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($item->service)
                                                    <span class="badge bg-info">{{ $item->service->service_name }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="10" class="text-end fw-bold">Total Line Net:</td>
                                        <td class="fw-bold">${{ number_format($invoice->invoiceItems->sum('line_net'), 2) }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                    <tr>
                                        <td colspan="10" class="text-end fw-bold">Total Line Gross:</td>
                                        <td class="fw-bold text-success">${{ number_format($invoice->invoiceItems->sum('line_gross'), 2) }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                    <tr>
                                        <td colspan="10" class="text-end fw-bold">Total USD Amount:</td>
                                        <td class="fw-bold text-info">${{ number_format($invoice->invoiceItems->sum('to_amount'), 2) }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No items found for this invoice.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 