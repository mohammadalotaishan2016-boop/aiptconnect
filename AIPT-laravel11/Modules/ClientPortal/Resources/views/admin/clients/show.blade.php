@extends('clientportal::layouts.admin-master')

@section('title', 'Client Details')

@section('content')
<div class="container-fluid">
    <!-- Back Button -->
    <div class="mb-3">
        <a href="{{ route('admin.client-portal.clients.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Clients
        </a>
    </div>

    <!-- Client Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            @if($client->company_logo)
                                <img src="{{ asset('storage/' . $client->company_logo) }}" 
                                     class="rounded" style="max-width: 100%; max-height: 100px;" alt="Logo">
                            @else
                                <div class="rounded mx-auto d-flex align-items-center justify-content-center text-white" 
                                     style="width: 100px; height: 100px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <i class="fas fa-building fa-3x"></i>
                                </div>
                            @endif
                        </div>
                        <div class="col-md-10">
                            <h2 class="mb-2">{{ $client->company_name ?? $client->username }}</h2>
                            <div class="row">
                                <div class="col-md-4">
                                    <small class="text-muted d-block">Username</small>
                                    <span class="fw-semibold">@{{ $client->username }}</span>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted d-block">Email</small>
                                    <span class="fw-semibold">{{ $client->email }}</span>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted d-block">Status</small>
                                    <span class="badge bg-{{ $client->status ? 'success' : 'danger' }}">
                                        {{ $client->status ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <i class="fas fa-trademark fa-2x mb-2"></i>
                    <h3>{{ $stats['total_trademarks'] }}</h3>
                    <p class="mb-0">Trademarks</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <i class="fas fa-lightbulb fa-2x mb-2"></i>
                    <h3>{{ $stats['total_patents'] }}</h3>
                    <p class="mb-0">Patents</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <i class="fas fa-gavel fa-2x mb-2"></i>
                    <h3>{{ $stats['total_cases'] }}</h3>
                    <p class="mb-0">Cases</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <i class="fas fa-sticky-note fa-2x mb-2"></i>
                    <h3>{{ $stats['unresolved_notes'] }}</h3>
                    <p class="mb-0">Unresolved Notes</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Client Details -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Client Details</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td width="40%" class="text-muted">Contact Person:</td>
                            <td class="fw-semibold">{{ $client->contact_person }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Phone:</td>
                            <td class="fw-semibold">{{ $client->phone ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">WhatsApp:</td>
                            <td>
                                @if($client->whatsapp_number)
                                    <a href="{{ $client->whatsapp_chat_url }}" target="_blank" class="btn btn-sm btn-success">
                                        <i class="fab fa-whatsapp me-1"></i>{{ $client->whatsapp_number }}
                                    </a>
                                @else
                                    <span class="text-muted">N/A</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">WhatsApp Enabled:</td>
                            <td>
                                <span class="badge bg-{{ $client->whatsapp_enabled ? 'success' : 'secondary' }}">
                                    {{ $client->whatsapp_enabled ? 'Yes' : 'No' }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Country:</td>
                            <td class="fw-semibold">{{ $client->country ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">City:</td>
                            <td class="fw-semibold">{{ $client->city ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Language:</td>
                            <td class="fw-semibold">{{ \Modules\ClientPortal\Support\WorldLanguages::label($client->language) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Last Login:</td>
                            <td class="fw-semibold">{{ $stats['last_login'] ? $stats['last_login']->format('M d, Y H:i') : 'Never' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Total Logins:</td>
                            <td class="fw-semibold">{{ $stats['total_logins'] }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Created:</td>
                            <td class="fw-semibold">{{ $client->created_at->format('M d, Y H:i') }}</td>
                        </tr>
                    </table>

                    <div class="mt-3">
                        <a href="{{ route('admin.client-portal.clients.edit', $client->id) }}" class="btn btn-warning">
                            <i class="fas fa-edit me-2"></i>Edit Client
                        </a>
                        <a href="{{ route('admin.client-portal.updates.create', ['clients' => [$client->id]]) }}" class="btn btn-primary">
                            <i class="fas fa-bullhorn me-2"></i>Send an update
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Department Access -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-key me-2"></i>Department Access</h5>
                </div>
                <div class="card-body">
                    @forelse($client->accessRecords as $access)
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                            <div>
                                <h6 class="mb-1">
                                    <i class="fas fa-{{ $access->department == 'trademark' ? 'trademark' : ($access->department == 'patent' ? 'lightbulb' : ($access->department == 'litigation' ? 'gavel' : 'file-invoice-dollar')) }} me-2"></i>
                                    {{ ucfirst($access->department) }}
                                </h6>
                                <small class="text-muted">Department Client ID: {{ $access->department_client_id }}</small>
                            </div>
                            <span class="badge bg-{{ $access->has_access ? 'success' : 'danger' }}">
                                {{ $access->has_access ? 'Active' : 'Revoked' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-center text-muted mb-0">No department access granted</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

