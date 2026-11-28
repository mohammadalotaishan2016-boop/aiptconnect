@extends('clientportal::layouts.admin-master')

@section('title', 'Client Portal Admin Dashboard')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title mb-2">
                        <i class="fas fa-tachometer-alt me-2 text-primary"></i>
                        Client Portal Admin Dashboard
                    </h2>
                    <p class="text-muted mb-0">Manage portal clients, access control, and monitor activity</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-subtitle mb-2 text-white-50">Total Clients</h6>
                            <h2 class="card-title mb-0">{{ $stats['total_clients'] }}</h2>
                        </div>
                        <i class="fas fa-users fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-subtitle mb-2 text-white-50">Active Clients</h6>
                            <h2 class="card-title mb-0">{{ $stats['active_clients'] }}</h2>
                        </div>
                        <i class="fas fa-user-check fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-subtitle mb-2 text-white-50">Unresolved Notes</h6>
                            <h2 class="card-title mb-0">{{ $stats['unresolved_notes'] }}</h2>
                        </div>
                        <i class="fas fa-sticky-note fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-subtitle mb-2 text-white-50">Logins (7 days)</h6>
                            <h2 class="card-title mb-0">{{ $stats['recent_logins'] }}</h2>
                        </div>
                        <i class="fas fa-sign-in-alt fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Department Access Stats -->
    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-trademark fa-3x text-primary mb-3"></i>
                    <h4>{{ $stats['trademark_access'] }}</h4>
                    <p class="text-muted mb-0">Trademark Access</p>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-lightbulb fa-3x text-success mb-3"></i>
                    <h4>{{ $stats['patent_access'] }}</h4>
                    <p class="text-muted mb-0">Patent Access</p>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <i class="fas fa-gavel fa-3x text-warning mb-3"></i>
                    <h4>{{ $stats['litigation_access'] }}</h4>
                    <p class="text-muted mb-0">Litigation Access</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <a href="{{ route('admin.client-portal.clients.create') }}" class="btn btn-primary w-100">
                                <i class="fas fa-user-plus me-2"></i>Create New Client
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('admin.client-portal.clients.index') }}" class="btn btn-success w-100">
                                <i class="fas fa-users me-2"></i>Manage Clients
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('admin.client-portal.notes.index') }}" class="btn btn-warning w-100">
                                <i class="fas fa-sticky-note me-2"></i>View Client Notes
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('admin.client-portal.activity-logs.index') }}" class="btn btn-info w-100">
                                <i class="fas fa-history me-2"></i>Activity Logs
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('admin.client-portal.updates.create') }}" class="btn btn-outline-primary w-100">
                                <i class="fas fa-bullhorn me-2"></i>Send an Update
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Recent Clients -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="fas fa-users me-2"></i>Recent Clients</h5>
                    <a href="{{ route('admin.client-portal.clients.index') }}" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Company</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentClients as $client)
                                    <tr>
                                        <td>
                                            <strong>{{ $client->company_name ?? $client->username }}</strong>
                                            <br><small class="text-muted">{{ $client->contact_person }}</small>
                                        </td>
                                        <td>{{ $client->email }}</td>
                                        <td>
                                            <span class="badge bg-{{ $client->status ? 'success' : 'danger' }}">
                                                {{ $client->status ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td><small>{{ $client->created_at->format('M d, Y') }}</small></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No clients yet</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="fas fa-history me-2"></i>Recent Activity</h5>
                    <a href="{{ route('admin.client-portal.activity-logs.index') }}" class="btn btn-sm btn-info">View All</a>
                </div>
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    @forelse($recentActivity as $activity)
                        <div class="d-flex mb-3 pb-2 border-bottom">
                            <div class="me-3">
                                <i class="fas fa-{{ $activity->action == 'login' ? 'sign-in-alt' : 'eye' }} text-primary"></i>
                            </div>
                            <div class="flex-grow-1">
                                <strong>{{ $activity->portalClient->company_name ?? $activity->portalClient->username }}</strong>
                                <p class="mb-0 small">{{ $activity->description }}</p>
                                <small class="text-muted">{{ $activity->created_at->diffForHumans() }}</small>
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-muted">No recent activity</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Unresolved Notes -->
    @if($unresolvedNotes->count() > 0)
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-warning text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Unresolved Client Notes ({{ $stats['unresolved_notes'] }})
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Client</th>
                                        <th>Type</th>
                                        <th>Note</th>
                                        <th>Priority</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($unresolvedNotes as $note)
                                        <tr>
                                            <td>{{ $note->portalClient->company_name ?? $note->portalClient->username }}</td>
                                            <td>
                                                <span class="badge bg-primary">
                                                    {{ ucfirst(str_replace('_', ' ', $note->related_type)) }}
                                                </span>
                                            </td>
                                            <td>{{ \Str::limit($note->note, 50) }}</td>
                                            <td>
                                                <span class="badge bg-{{ $note->priority == 'urgent' ? 'danger' : ($note->priority == 'high' ? 'warning' : 'secondary') }}">
                                                    {{ ucfirst($note->priority) }}
                                                </span>
                                            </td>
                                            <td><small>{{ $note->created_at->format('M d, Y') }}</small></td>
                                            <td>
                                                <a href="{{ route('admin.client-portal.notes.index', ['client_id' => $note->portal_client_id]) }}" 
                                                   class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <a href="{{ route('admin.client-portal.notes.index') }}" class="btn btn-warning">
                            View All Notes <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

