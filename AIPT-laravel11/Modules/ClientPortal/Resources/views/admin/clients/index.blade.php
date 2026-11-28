@extends('clientportal::layouts.admin-master')

@section('title', 'Manage Portal Clients')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="card-title mb-2">
                            <i class="fas fa-users me-2 text-primary"></i>Portal Clients
                        </h2>
                        <p class="text-muted mb-0">Manage client portal accounts and access</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.client-portal.updates.index') }}" class="btn btn-outline-primary">
                            <i class="fas fa-bullhorn me-2"></i>Updates
                        </a>
                        <a href="{{ route('admin.client-portal.clients.create') }}" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>Create New Client
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-5">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Search by name, email, company..." 
                                   value="{{ request('search') }}">
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="all">All Status</option>
                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-2"></i>Search
                            </button>
                        </div>
                        <div class="col-md-2">
                            <a href="{{ route('admin.client-portal.clients.index') }}" class="btn btn-secondary w-100">
                                <i class="fas fa-redo me-2"></i>Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Clients Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Company/Username</th>
                                    <th>Contact Person</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>WhatsApp</th>
                                    <th>Status</th>
                                    <th>Last Login</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($clients as $client)
                                    <tr>
                                        <td><strong>#{{ $client->id }}</strong></td>
                                        <td>
                                            @if($client->company_name)
                                                <strong>{{ $client->company_name }}</strong>
                                                <br><small class="text-muted">{{ $client->username }}</small>
                                            @else
                                                <strong>{{ $client->username }}</strong>
                                            @endif
                                        </td>
                                        <td>{{ $client->contact_person }}</td>
                                        <td>{{ $client->email }}</td>
                                        <td>{{ $client->phone ?? 'N/A' }}</td>
                                        <td>
                                            @if($client->whatsapp_enabled && $client->whatsapp_number)
                                                <a href="{{ $client->whatsapp_chat_url }}" target="_blank" class="btn btn-sm btn-success">
                                                    <i class="fab fa-whatsapp"></i>
                                                </a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $client->status ? 'success' : 'danger' }}">
                                                {{ $client->status ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td>
                                            <small>{{ $client->last_login_at ? $client->last_login_at->format('M d, Y H:i') : 'Never' }}</small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="{{ route('admin.client-portal.clients.show', $client->id) }}" 
                                                   class="btn btn-info" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('admin.client-portal.clients.edit', $client->id) }}" 
                                                   class="btn btn-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form action="{{ route('admin.client-portal.clients.destroy', $client->id) }}" 
                                                      method="POST" class="d-inline" 
                                                      onsubmit="return confirm('Are you sure you want to delete this client?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4">
                                            <i class="fas fa-inbox fa-3x text-muted mb-2 d-block"></i>
                                            <p class="text-muted">No clients found</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($clients->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $clients->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

