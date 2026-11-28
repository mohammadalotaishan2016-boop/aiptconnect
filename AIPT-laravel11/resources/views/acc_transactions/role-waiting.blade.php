<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Waiting Transactions for {{ $roleName }}</title>
    @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <!-- Preloader -->
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
    </div>

    <!-- Navbar -->
    @include('layouts.navbar')
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    @include(\App\Helpers\SidebarHelper::getSidebar())

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Waiting Transactions for {{ $roleName }}</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item active">Waiting Transactions</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <!-- Search and Filter Section -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Filter Transactions</h3>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('acc-transactions.waiting') }}" class="row g-3">
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="{{ request('search') }}" placeholder="Search by reference, country, procedure...">
                            </div>
                            <div class="col-md-3">
                                <label for="department_id" class="form-label">Department</label>
                                <select class="form-control" id="department_id" name="department_id">
                                    <option value="">All Departments</option>
                                    @foreach(\App\Models\Department::all() as $dept)
                                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                                            {{ $dept->department_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="related_table" class="form-label">Module</label>
                                <select class="form-control" id="related_table" name="related_table">
                                    <option value="">All Modules</option>
                                    <option value="trade_mark_tickets" {{ request('related_table') == 'trade_mark_tickets' ? 'selected' : '' }}>Trademarks</option>
                                    <option value="li_cases" {{ request('related_table') == 'li_cases' ? 'selected' : '' }}>Litigation</option>
                                    <option value="pt_patent_tkts" {{ request('related_table') == 'pt_patent_tkts' ? 'selected' : '' }}>Patents</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">Filter</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Transactions List -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            Transactions Waiting for Other Roles 
                            <span class="badge badge-info">{{ $transactions->total() }}</span>
                        </h3>
                        <div class="card-tools">
                            <a href="{{ route('acc-transactions.pending-for-role') }}" class="btn btn-warning btn-sm">
                                <i class="fas fa-clock"></i> View Pending for Me
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        @if($transactions->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Reference</th>
                                            <th>Type</th>
                                            <th>Module</th>
                                            <th>Country</th>
                                            <th>Value (USD)</th>
                                            <th>Deadline</th>
                                            <th>Approval Status</th>
                                            <th>Current Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($transactions as $transaction)
                                            <tr>
                                                <td>{{ $transaction->id }}</td>
                                                <td>
                                                    <strong>{{ $transaction->aiptref }}</strong>
                                                    @if($transaction->clientref)
                                                        <br><small class="text-muted">{{ $transaction->clientref }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge badge-info">{{ $transaction->transaction_type_name }}</span>
                                                </td>
                                                <td>
                                                    @if($transaction->related_table == 'trade_mark_tickets')
                                                        <span class="badge badge-success">Trademark</span>
                                                    @elseif($transaction->related_table == 'li_cases')
                                                        <span class="badge badge-warning">Litigation</span>
                                                    @elseif($transaction->related_table == 'pt_patent_tkts')
                                                        <span class="badge badge-primary">Patent</span>
                                                    @else
                                                        <span class="badge badge-secondary">{{ $transaction->related_table }}</span>
                                                    @endif
                                                </td>
                                                <td>{{ $transaction->country }}</td>
                                                <td>
                                                    <strong>${{ number_format($transaction->value_usd, 2) }}</strong>
                                                    @if($transaction->value && $transaction->exchangeRate)
                                                        <br><small class="text-muted">
                                                            {{ number_format($transaction->value, 2) }} {{ $transaction->currency_code ?? 'USD' }}
                                                            @if($transaction->exchangeRate != 1)
                                                                (Rate: {{ $transaction->exchangeRate }})
                                                            @endif
                                                        </small>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($transaction->deadline)
                                                        <span class="badge {{ \Carbon\Carbon::parse($transaction->deadline)->isPast() ? 'badge-danger' : 'badge-success' }}">
                                                            {{ \Carbon\Carbon::parse($transaction->deadline)->format('M d, Y') }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">No deadline</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="approval-sequence">
                                                        @foreach($transaction->approval_sequence as $index => $role)
                                                            <div class="d-flex align-items-center mb-1">
                                                                <span class="badge {{ $role['status'] == 'T' ? 'badge-success' : 'badge-secondary' }}">
                                                                    {{ $role['name'] }}
                                                                </span>
                                                                <span class="ml-2 text-sm {{ $role['is_current'] ? 'text-warning font-weight-bold' : 'text-muted' }}">
                                                                    {{ $role['flavor'] }}
                                                                </span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </td>
                                                <td>
                                                    @php
                                                        $currentRole = collect($transaction->approval_sequence)->firstWhere('is_current', true);
                                                        $pendingRoles = collect($transaction->approval_sequence)->where('status', '!=', 'T');
                                                    @endphp
                                                    
                                                    @if($currentRole)
                                                        <span class="badge badge-warning">
                                                            <i class="fas fa-clock"></i> {{ $currentRole['name'] }}
                                                        </span>
                                                    @elseif($pendingRoles->count() == 0)
                                                        <span class="badge badge-success">
                                                            <i class="fas fa-check"></i> Completed
                                                        </span>
                                                    @else
                                                        <span class="badge badge-info">
                                                            <i class="fas fa-hourglass-half"></i> In Progress
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="{{ route('acc-transactions.edit', $transaction->id) }}" 
                                                           class="btn btn-sm btn-info" title="View Details">
                                                            <i class="fas fa-eye"></i> View
                                                        </a>
                                                        <a href="{{ route('acc-transactions.index', ['table' => $transaction->related_table, 'id' => $transaction->related_id]) }}" 
                                                           class="btn btn-sm btn-secondary" title="View Related Item">
                                                            <i class="fas fa-external-link-alt"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="pagination-info">
                                    Showing {{ $transactions->firstItem() }} to {{ $transactions->lastItem() }} 
                                    of {{ $transactions->total() }} results
                                </div>
                                <div class="pagination-links">
                                    {{ $transactions->links() }}
                                </div>
                            </div>
                        @else
                            <div class="alert alert-success text-center">
                                <i class="fas fa-check-circle fa-2x mb-3"></i>
                                <h4>No Waiting Transactions</h4>
                                <p>All transactions are either completed or pending your approval.</p>
                                <a href="{{ route('acc-transactions.pending-for-role') }}" class="btn btn-warning">
                                    View Pending for Me
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>

    @include('layouts.footer')
</div>

@include('layouts.footerscript')

<style>
.approval-sequence {
    max-width: 200px;
}

.approval-sequence .badge {
    font-size: 0.75em;
}

.pagination-info {
    font-size: 0.9em;
    color: #6c757d;
}

.pagination-links .pagination {
    margin: 0;
}

.pagination-links .page-link {
    color: #007bff;
    border: 1px solid #dee2e6;
    margin: 0 2px;
    border-radius: 4px;
}

.pagination-links .page-link:hover {
    background-color: #007bff;
    border-color: #007bff;
    color: white;
}

.pagination-links .page-item.active .page-link {
    background-color: #007bff;
    border-color: #007bff;
}

.table th {
    background-color: #343a40;
    color: white;
    border-color: #454d55;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.1);
}

.badge-warning {
    background-color: #ffc107 !important;
    color: #212529 !important;
}

.badge-success {
    background-color: #28a745 !important;
}

.badge-info {
    background-color: #17a2b8 !important;
}
</style>

</body>
</html>
