@extends('accounting::layouts.app')
@section('title', 'Associate payment #'.$associatePayment->id)
@section('content')
@php use Modules\Accounting\Enums\PaymentMethod; @endphp
<div class="container-fluid" style="max-width:900px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="mb-0">Payment #{{ $associatePayment->id }}</h1>
        <a href="{{ route('accounting.associate-payments.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
    <div class="card mb-3">
        <div class="card-body row">
            <div class="col-md-4"><strong>Date:</strong> {{ $associatePayment->payment_date?->format('Y-m-d') }}</div>
            <div class="col-md-4"><strong>Amount:</strong> {{ $associatePayment->currency }} {{ number_format($associatePayment->amount, 2) }}</div>
            <div class="col-md-4"><strong>Method:</strong> {{ PaymentMethod::label($associatePayment->method) }}</div>
            <div class="col-md-4"><strong>Exchange rate:</strong> {{ $associatePayment->exchange_rate }}</div>
            <div class="col-md-4"><strong>Bank:</strong> {{ $associatePayment->bank?->name ?? '—' }}</div>
            <div class="col-md-4"><strong>Branch:</strong> {{ $associatePayment->issuerBranch?->name ?? '—' }}</div>
            <div class="col-md-8"><strong>Reference:</strong> {{ $associatePayment->reference ?? '—' }}</div>
            <div class="col-12 mt-2"><strong>Notes:</strong> {{ $associatePayment->notes ?: '—' }}</div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Allocations (per bill line)</div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Bill</th>
                        <th>Associate</th>
                        <th>Line</th>
                        <th class="text-end">Allocated</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($associatePayment->allocations as $al)
                        @php $line = $al->billLine; $bill = $line?->associateBill; @endphp
                        <tr>
                            <td>@if($bill)<a href="{{ route('accounting.associate-bills.show', $bill) }}">#{{ $bill->id }}</a>@else — @endif</td>
                            <td>{{ $bill?->associate?->associate_name ?? '—' }}</td>
                            <td>{{ $line?->description ?? '—' }}</td>
                            <td class="text-end">{{ number_format($al->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
