@extends('accounting::layouts.app')


@section('title', 'Banks')

@section('header-buttons')
    <a href="{{ route('accounting.banks.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Bank
    </a>
@endsection

@section('content')

<form method="GET" action="{{ route('accounting.banks.index') }}" class="mb-3">
    <div class="input-group">
        <input type="text" name="search" class="form-control" placeholder="Search banks..." value="{{ request('search') }}">
        <button class="btn btn-primary" type="submit">
            <i class="fas fa-search"></i> Search
        </button>
    </div>
</form>

<div class="card">
    <div class="card-body">
        @if($banks->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Country</th>
                            <th>Swift Code</th>
                            <th>Currency</th>
                            <th>Status</th>
                            <th> payments count</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($banks as $bank)
                            <tr>
                                <td><strong>{{ $bank->name }}</strong></td>
                                <td>
                                    @if($bank->country)
                                        <span class="badge bg-info">{{ $bank->country->country_name }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $bank->swift_code ?? '—' }}</td>
                                <td><span class="badge bg-secondary">{{ $bank->currency }}</span></td>
                                <td>
                                    @if($bank->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Inactive</span>
                                    @endif
                                </td>
<td>{{ $bank->invoice_payments_count }}
    <a href="{{ route('accounting.invoice_payments.index', ['bank_id' => $bank->id]) }}" 
       class="btn btn-sm btn-outline-info">
       <i class="fas fa-eye"></i> View Payments
    </a>
</td>
                                <td>
                                    <div class="btn-group">
                                        <a href="{{ route('accounting.banks.edit', $bank) }}" class="btn btn-sm btn-outline-warning">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('accounting.banks.destroy', $bank) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this bank?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">Showing {{ $banks->count() }} of {{ $banks->total() }}</div>
                @if($banks->hasPages()) {{ $banks->links() }} @endif
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-university fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No banks found</h5>
                <a href="{{ route('accounting.banks.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add First Bank
                </a>
            </div>
        @endif
    </div>
</div>
@endsection