@extends('accounting::layouts.app')

@section('title', 'Invoice Adders - ' . $invoice->invoice_number)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0">
                            <i class="fas fa-plus-minus me-2"></i>
                            Invoice Adders - {{ $invoice->invoice_number }}
                        </h3>
                        <a href="{{ route('accounting.invoices.show', $invoice) }}" class="btn btn-light btn-sm">
                            <i class="fas fa-arrow-left me-1"></i> Back to Invoice
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if($invoice->adders->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Currency</th>
                                        <th>Percentage</th>
                                        <th>USD Value</th>
                                        <th>Sort Order</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->adders as $adder)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <strong>{{ $adder->name }}</strong>
                                            </td>
                                            <td>
                                                @if($adder->type === 'charge')
                                                    <span class="badge bg-success">Charge</span>
                                                @else
                                                    <span class="badge bg-danger">Discount</span>
                                                @endif
                                            </td>
                                            <td>${{ number_format($adder->amount, 2) }}</td>
                                            <td>
                                                <span class="badge bg-info">{{ $adder->currency }}</span>
                                            </td>
                                            <td>
                                                @if($adder->is_percentage)
                                                    <span class="badge bg-warning">{{ number_format($adder->percentage, 2) }}%</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="fw-bold text-success">${{ number_format($adder->usd_value ?? $adder->amount, 2) }}</span>
                                            </td>
                                            <td>{{ $adder->sort_order }}</td>
                                            <td>
                                                @if($adder->description)
                                                    <span class="text-muted">{{ Str::limit($adder->description, 50) }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="6" class="text-end fw-bold">Total Adders:</td>
                                        <td class="fw-bold text-success">${{ number_format($invoice->adders->sum('usd_value'), 2) }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No adders found for this invoice.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 