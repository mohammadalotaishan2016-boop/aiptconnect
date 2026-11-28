@extends('accounting::layouts.app')
@section('title', 'Associate Bill #'.$associateBill->id)
@section('content')
<div class="container-fluid" style="max-width:1100px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="mb-0">Associate bill #{{ $associateBill->id }}</h1>
        <div>
            <a href="{{ route('accounting.associate-bills.index') }}" class="btn btn-outline-secondary">Back</a>
            @if(!$associateBill->lines()->whereHas('allocations')->exists())
                <a href="{{ route('accounting.associate-bills.edit', $associateBill) }}" class="btn btn-primary">Edit</a>
            @endif
        </div>
    </div>
    <div class="card mb-3">
        <div class="card-body row">
            <div class="col-md-4"><strong>Associate:</strong> {{ $associateBill->associate?->associate_name }}</div>
            <div class="col-md-4"><strong>Reference:</strong> {{ $associateBill->reference_number ?? '—' }}</div>
            <div class="col-md-4"><strong>Status:</strong> <span class="badge bg-info">{{ $associateBill->status }}</span></div>
            <div class="col-md-4"><strong>Bill date:</strong> {{ $associateBill->bill_date?->format('Y-m-d') }}</div>
            <div class="col-md-4"><strong>Due:</strong> {{ $associateBill->due_date?->format('Y-m-d') ?? '—' }}</div>
            <div class="col-md-4"><strong>Total:</strong> {{ $associateBill->currency }} {{ number_format($associateBill->total_amount, 2) }}</div>
            <div class="col-12 mt-2"><strong>Notes:</strong> {{ $associateBill->notes ?: '—' }}</div>
        </div>
    </div>
    <div class="card mb-3">
        <div class="card-header">Line items &amp; payment progress</div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Description</th>
                        <th class="text-end">Line total</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Remaining</th>
                        <th>Client</th>
                        <th>Invoice</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($associateBill->lines as $line)
                        <tr>
                            <td>{{ $line->sort_order + 1 }}</td>
                            <td>{{ $line->description }}</td>
                            <td class="text-end">{{ number_format($line->line_total, 2) }}</td>
                            <td class="text-end">{{ number_format($line->paid_amount, 2) }}</td>
                            <td class="text-end">{{ number_format($line->remaining_amount, 2) }}</td>
                            <td>{{ $line->accClient?->name ?? '—' }}</td>
                            <td>@if($line->acc_invoice_id)<a href="{{ route('accounting.invoices.show', $line->acc_invoice_id) }}">#{{ $line->acc_invoice_id }}</a>@else — @endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="card mb-3">
        <div class="card-header">Allocations (payments applied to lines)</div>
        <div class="card-body">
            @php
                $allAlloc = $associateBill->lines->flatMap(fn($l) => $l->allocations->map(fn($a) => ['a' => $a, 'line' => $l]));
            @endphp
            @if($allAlloc->isEmpty())
                <p class="text-muted mb-0">No payments yet. <a href="{{ route('accounting.associate-payments.create') }}">Record payment</a></p>
            @else
                <table class="table table-sm">
                    <thead><tr><th>Payment</th><th>Date</th><th class="text-end">Amount</th><th>Line</th></tr></thead>
                    <tbody>
                        @foreach($allAlloc as $row)
                            <tr>
                                <td><a href="{{ route('accounting.associate-payments.show', $row['a']->payment) }}">#{{ $row['a']->associate_payment_id }}</a></td>
                                <td>{{ $row['a']->payment?->payment_date?->format('Y-m-d') }}</td>
                                <td class="text-end">{{ number_format($row['a']->amount, 2) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($row['line']->description, 40) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
    <div class="card mb-3">
        <div class="card-header">Attachments (PDF, etc.)</div>
        <div class="card-body">
            <form method="POST" action="{{ route('accounting.associate_bills.attachments.store', $associateBill) }}" enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
                @csrf
                <div class="col-md-8">
                    <input type="file" name="file" class="form-control" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-outline-primary">Upload</button>
                </div>
            </form>
            <ul class="list-group">
                @forelse($associateBill->attachments as $att)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="{{ route('accounting.attachments.download', $att) }}">{{ $att->filename }}</a>
                        <span class="text-muted small">{{ $att->created_at }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No files yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
