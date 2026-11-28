@extends('clientportal::layouts.admin-master')

@section('title', 'Activity Logs')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title mb-2">
                        <i class="fas fa-history me-2 text-info"></i>
                        Client Activity Logs
                    </h2>
                    <p class="text-muted mb-0">Monitor all client portal activities</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Client</label>
                            <select name="client_id" class="form-select">
                                <option value="">All Clients</option>
                                @foreach($clients as $c)
                                    <option value="{{ $c->id }}" {{ request('client_id') == $c->id ? 'selected' : '' }}>
                                        {{ $c->company_name ?? $c->username }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Action</label>
                            <select name="action" class="form-select">
                                <option value="all">All Actions</option>
                                <option value="login" {{ request('action') == 'login' ? 'selected' : '' }}>Login</option>
                                <option value="logout" {{ request('action') == 'logout' ? 'selected' : '' }}>Logout</option>
                                <option value="view_trademark" {{ request('action') == 'view_trademark' ? 'selected' : '' }}>View Trademark</option>
                                <option value="view_patent" {{ request('action') == 'view_patent' ? 'selected' : '' }}>View Patent</option>
                                <option value="view_case" {{ request('action') == 'view_case' ? 'selected' : '' }}>View Case</option>
                                <option value="create_note" {{ request('action') == 'create_note' ? 'selected' : '' }}>Create Note</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">From Date</label>
                            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">To Date</label>
                            <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-2"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Logs Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Activity Logs ({{ $logs->total() }})</h5>
                    <a href="{{ route('admin.client-portal.activity-logs.export') }}" class="btn btn-sm btn-success">
                        <i class="fas fa-file-excel me-2"></i>Export
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Client</th>
                                    <th>Action</th>
                                    <th>Description</th>
                                    <th>IP Address</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                    <tr>
                                        <td><small>#{{ $log->id }}</small></td>
                                        <td>
                                            <strong>{{ $log->portalClient->company_name ?? $log->portalClient->username }}</strong>
                                            <br><small class="text-muted">{{ $log->portalClient->email }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $log->action == 'login' ? 'success' : ($log->action == 'logout' ? 'danger' : 'info') }}">
                                                {{ $log->action }}
                                            </span>
                                        </td>
                                        <td>{{ $log->description ?? '-' }}</td>
                                        <td><small><code>{{ $log->ip_address }}</code></small></td>
                                        <td>
                                            <small>{{ $log->created_at->format('M d, Y H:i:s') }}</small>
                                            <br><small class="text-muted">{{ $log->created_at->diffForHumans() }}</small>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <i class="fas fa-inbox fa-3x text-muted mb-2 d-block"></i>
                                            <p class="text-muted mb-0">No activity logs found</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($logs->hasPages())
                    <div class="card-footer">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

