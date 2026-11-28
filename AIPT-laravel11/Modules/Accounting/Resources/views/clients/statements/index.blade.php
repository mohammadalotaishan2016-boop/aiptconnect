@extends('accounting::layouts.app')

@section('title', 'Client Statements')

@section('header-buttons')
    <a href="{{ route('accounting.statements.create') }}?client_id={{ $client->id }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Create Statement
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0">
                    <i class="fas fa-file-alt me-2"></i>
                    Statements for {{ $client->name }}
                </h5>
                <small class="text-muted">Client Reference: {{ $client->reference }}</small>
            </div>
            <div class="col-md-6">
                <div class="input-group">
                    <input type="text" class="form-control" id="searchInput" placeholder="Search statements...">
                    <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body">
        @if($statements->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover" id="statementsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Period</th>
                            <th>Country</th>
                            <th>Opening Balance</th>
                            <th>Lines</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($statements as $statement)
                            <tr>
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
                                <td>
                                    <span class="badge bg-secondary">{{ $statement->statementLines->count() }}</span>
                                    <br><small class="text-muted">lines</small>
                                </td>
                                <td>{{ $statement->created_at->format('M d, Y') }}</td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('accounting.statements.show', $statement) }}" 
                                           class="btn btn-sm btn-outline-primary" 
                                           title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('accounting.statements.edit', $statement) }}" 
                                           class="btn btn-sm btn-outline-warning" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="{{ route('accounting.statements.statement_lines.index', $statement) }}" 
                                           class="btn btn-sm btn-outline-info" 
                                           title="View Lines">
                                            <i class="fas fa-list"></i>
                                        </a>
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
                <p class="text-muted">This client doesn't have any statements yet.</p>
                <a href="{{ route('accounting.statements.create') }}?client_id={{ $client->id }}" class="btn btn-primary">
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
                <h4 class="text-primary mb-1">{{ $statements->count() }}</h4>
                <small class="text-muted">Total Statements</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-success">
            <div class="card-body text-center">
                <h4 class="text-success mb-1">${{ number_format($statements->sum('opening_balance_usd'), 2) }}</h4>
                <small class="text-muted">Total Opening Balance</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-info">
            <div class="card-body text-center">
                <h4 class="text-info mb-1">{{ $statements->sum(function($s) { return $s->statementLines->count(); }) }}</h4>
                <small class="text-muted">Total Lines</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-warning">
            <div class="card-body text-center">
                <h4 class="text-warning mb-1">{{ $statements->where('period_end', null)->count() }}</h4>
                <small class="text-muted">Active Statements</small>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const searchBtn = document.getElementById('searchBtn');
    const table = document.getElementById('statementsTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

    function filterTable() {
        const searchTerm = searchInput.value.toLowerCase();
        
        for (let row of rows) {
            const cells = row.getElementsByTagName('td');
            let found = false;
            
            for (let cell of cells) {
                if (cell.textContent.toLowerCase().includes(searchTerm)) {
                    found = true;
                    break;
                }
            }
            
            row.style.display = found ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterTable);
    searchBtn.addEventListener('click', filterTable);
});
</script>
@endsection