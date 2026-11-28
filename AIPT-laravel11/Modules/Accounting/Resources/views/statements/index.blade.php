@extends('accounting::layouts.app')

@section('title', 'Statements')

@section('header-buttons')
    <a href="{{ route('accounting.statements.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Create Statement
    </a>
@endsection

@section('content')

<!-- Search Form -->
<form method="GET" action="{{ route('accounting.statements.index') }}" class="mb-3">
    <div class="input-group">
        <input type="text" name="search" class="form-control" placeholder="Search statements..." value="{{ request('search') }}">
        <button class="btn btn-primary" type="submit">
            <i class="fas fa-search"></i> Search
        </button>
    </div>
</form>

<div class="card">
    <div class="card-body">
        @if($statements->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover" id="statementsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Client</th>
                            <th>Period</th>
                            <th>Country</th>
                            <th>Opening Balance</th>
                            <th>Current Balance</th>

                            <th>Lines</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($statements as $statement)
                            <tr>
                                <td>
                                    <a href="{{ route('accounting.clients.show', $statement->client) }}" class="text-decoration-none">
                                        <strong>{{ $statement->client->name }}</strong>
                                    </a>
                                    <br><small class="text-muted">{{ $statement->client->reference }}</small>
                                </td>
                                <td>
                                    <strong>{{ $statement->period_start->format('M d, Y') }}</strong>
                                    @if($statement->period_end)
                                        <br><small class="text-muted">to {{ $statement->period_end->format('M d, Y') }}</small>
                                    @else
                                        <br><small class="text-muted">to Ongoing</small>
                                    @endif
                                </td>
                                <td>
                                    @if($statement->country)
                                        <span class="badge bg-info">{{ $statement->country->country_name }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <div>
                                        <span class="fw-bold">${{ number_format($statement->opening_balance_usd, 2) }}</span>
                                        <br><small class="text-muted">USD</small>
                                    </div>
                                    @if($statement->opening_balance_sar > 0)
                                        <div class="mt-1">
                                            <span class="text-muted">SAR {{ number_format($statement->opening_balance_sar, 2) }}</span>
                                        </div>
                                    @endif
                                </td>


{{-- بعد خلية Opening Balance مباشرة --}}
<td>
    @php
        $debit  = $statement->statementLines->sum('debit_usd');
        $credit = $statement->statementLines->sum('credit_usd');
        $balance = $debit - $credit;
    @endphp

    <div>
        <span class="fw-bold fs-6 {{ $balance > 0 ? 'text-success' : ($balance < 0 ? 'text-danger' : 'text-muted') }}">
            {{ money($balance, 'USD') }}
        </span>


       
    </div>
</td>

                                <td>
                                    <span class="badge bg-secondary">{{ $statement->statementLines->count() }}</span>
                                    <br><small class="text-muted">lines</small>
                                </td>
                                <td>{{ $statement->created_at->format('M d, Y') }}</td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('accounting.statements.show', $statement) }}" class="btn btn-sm btn-outline-primary" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('accounting.statements.edit', $statement) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="{{ route('accounting.statements.statement_lines.index', $statement) }}" class="btn btn-sm btn-outline-info" title="View Lines">
                                            <i class="fas fa-list"></i>
                                        </a>
                                        <form action="{{ route('accounting.statements.destroy', $statement) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this statement?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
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
                <div class="text-muted">
                    Showing {{ $statements->count() }} of {{ $statements->total() }} statements
                </div>
                @if($statements->hasPages())
                    {{ $statements->links() }}
                @endif
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No statements found</h5>
                <p class="text-muted">Get started by creating your first statement.</p>
                <a href="{{ route('accounting.statements.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Create First Statement
                </a>
            </div>
        @endif
    </div>
</div>

<!-- Summary Cards -->
<div class="row mt-4">
    <div class="col-md-3">
        <div class="card border-left-primary">
            <div class="card-body text-center">
                <h4 class="text-primary mb-1">{{ $statements->total() }}</h4>
                <small class="text-muted">Total Statements</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-success">
            <div class="card-body text-center">
                <h4 class="text-success mb-1">${{ number_format(\Modules\Accounting\Entities\Statement::sum('opening_balance_usd'), 2) }}</h4>
                <small class="text-muted">Total Opening Balance</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-info">
            <div class="card-body text-center">
                <h4 class="text-info mb-1">{{ \Modules\Accounting\Entities\StatementLine::count() }}</h4>
                <small class="text-muted">Total Lines</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-warning">
            <div class="card-body text-center">
                <h4 class="text-warning mb-1">{{ \Modules\Accounting\Entities\Statement::whereNull('period_end')->count() }}</h4>
                <small class="text-muted">Active Statements</small>
            </div>
        </div>
    </div>
</div>

@endsection