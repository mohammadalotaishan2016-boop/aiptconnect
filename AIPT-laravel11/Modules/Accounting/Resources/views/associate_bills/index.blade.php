@extends('accounting::layouts.app')
@section('title', 'Associate Bills')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Associate bills (AP)</h1>
        <a href="{{ route('accounting.associate-bills.create') }}" class="btn btn-primary">New bill</a>
    </div>
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="associate_id" class="form-select" onchange="this.form.submit()">
                <option value="">All associates</option>
                @foreach($associates as $a)
                    <option value="{{ $a->id }}" {{ request('associate_id') == $a->id ? 'selected' : '' }}>{{ $a->associate_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach(\Modules\Accounting\Entities\AssociateBill::statuses() as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ', $st)) }}</option>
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
                        <th>Associate</th>
                        <th>Date</th>
                        <th>Reference</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bills as $b)
                        <tr>
                            <td><a href="{{ route('accounting.associate-bills.show', $b) }}">{{ $b->id }}</a></td>
                            <td>{{ $b->associate?->associate_name ?? '—' }}</td>
                            <td>{{ $b->bill_date?->format('Y-m-d') }}</td>
                            <td>{{ $b->reference_number ?? '—' }}</td>
                            <td class="text-end">{{ $b->currency }} {{ number_format($b->total_amount, 2) }}</td>
                            <td><span class="badge bg-secondary">{{ $b->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No bills yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($bills->hasPages())
            <div class="card-body">{{ $bills->links() }}</div>
        @endif
    </div>
</div>
@endsection
