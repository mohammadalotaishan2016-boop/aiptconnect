@extends('accounting::layouts.app')
@section('title', 'Associate payments (AP)')
@section('content')
@php use Modules\Accounting\Enums\PaymentMethod; @endphp
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Payments to associates</h1>
        <a href="{{ route('accounting.associate-payments.create') }}" class="btn btn-primary">Record payment</a>
    </div>
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="currency" class="form-select" onchange="this.form.submit()">
                <option value="">All currencies</option>
                @foreach(['USD','EUR','GBP','SAR','AED'] as $cur)
                    <option value="{{ $cur }}" {{ request('currency') === $cur ? 'selected' : '' }}>{{ $cur }}</option>
                @endforeach
            </select>
        </div>
    </form>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th class="text-end">Amount</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th>Lines</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $p)
                        <tr>
                            <td><a href="{{ route('accounting.associate-payments.show', $p) }}">{{ $p->id }}</a></td>
                            <td>{{ $p->payment_date?->format('Y-m-d') }}</td>
                            <td class="text-end">{{ $p->currency }} {{ number_format($p->amount, 2) }}</td>
                            <td>{{ PaymentMethod::label($p->method) }}</td>
                            <td>{{ $p->reference ?? '—' }}</td>
                            <td class="text-muted small">{{ $p->allocations_count }} allocation(s)</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())
            <div class="card-body">{{ $payments->links() }}</div>
        @endif
    </div>
</div>
@endsection
