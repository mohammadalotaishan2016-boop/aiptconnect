@extends('clientportal::layouts.admin-master')

@section('title', 'Client Notes Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title mb-2">
                        <i class="fas fa-sticky-note me-2 text-warning"></i>
                        Client Notes Management
                    </h2>
                    <p class="text-muted mb-0">View and manage all client notes</p>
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

                        <div class="col-md-2">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select">
                                <option value="all">All Types</option>
                                <option value="trademark" {{ request('type') == 'trademark' ? 'selected' : '' }}>Trademark</option>
                                <option value="patent" {{ request('type') == 'patent' ? 'selected' : '' }}>Patent</option>
                                <option value="litigation_case" {{ request('type') == 'litigation_case' ? 'selected' : '' }}>Case</option>
                                <option value="general" {{ request('type') == 'general' ? 'selected' : '' }}>General</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="all">All Status</option>
                                <option value="unresolved" {{ request('status') == 'unresolved' ? 'selected' : '' }}>Unresolved</option>
                                <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>Resolved</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select">
                                <option value="all">All</option>
                                <option value="urgent" {{ request('priority') == 'urgent' ? 'selected' : '' }}>Urgent</option>
                                <option value="high" {{ request('priority') == 'high' ? 'selected' : '' }}>High</option>
                                <option value="medium" {{ request('priority') == 'medium' ? 'selected' : '' }}>Medium</option>
                                <option value="low" {{ request('priority') == 'low' ? 'selected' : '' }}>Low</option>
                            </select>
                        </div>

                        <div class="col-md-3">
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

    <!-- Notes Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Client</th>
                                    <th>Type</th>
                                    <th>Note</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($notes as $note)
                                    <tr class="{{ !$note->is_resolved ? 'table-warning' : '' }}">
                                        <td>
                                            <strong>{{ $note->portalClient->company_name ?? $note->portalClient->username }}</strong>
                                            <br><small class="text-muted">{{ $note->portalClient->email }}</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">
                                                {{ ucfirst(str_replace('_', ' ', $note->related_type)) }}
                                            </span>
                                        </td>
                                        <td>
                                            {{ \Str::limit($note->note, 80) }}
                                            @if($note->attachments)
                                                <br><small class="text-muted">
                                                    <i class="fas fa-paperclip"></i> {{ count($note->attachments) }} file(s)
                                                </small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $note->priority == 'urgent' ? 'danger' : ($note->priority == 'high' ? 'warning' : 'secondary') }}">
                                                {{ ucfirst($note->priority) }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($note->is_resolved)
                                                <span class="badge bg-success">Resolved</span>
                                                <br><small class="text-muted">{{ $note->resolved_at->format('M d, Y') }}</small>
                                            @else
                                                <span class="badge bg-danger">Unresolved</span>
                                            @endif
                                        </td>
                                        <td>
                                            <small>{{ $note->created_at->format('M d, Y H:i') }}</small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                @if(!$note->is_resolved)
                                                    @can('client-portal-notes-resolve')
                                                        <form action="{{ route('admin.client-portal.notes.resolve', $note->id) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-success" title="Resolve">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    @endcan
                                                @else
                                                    @can('client-portal-notes-resolve')
                                                        <form action="{{ route('admin.client-portal.notes.unresolve', $note->id) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-warning" title="Unresolve">
                                                                <i class="fas fa-undo"></i>
                                                            </button>
                                                        </form>
                                                    @endcan
                                                @endif
                                                
                                                @can('client-portal-notes-delete')
                                                    <form action="{{ route('admin.client-portal.notes.destroy', $note->id) }}" method="POST" class="d-inline"
                                                          onsubmit="return confirm('Delete this note?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <i class="fas fa-inbox fa-3x text-muted mb-2 d-block"></i>
                                            <p class="text-muted mb-0">No notes found</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($notes->hasPages())
                    <div class="card-footer">
                        {{ $notes->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

