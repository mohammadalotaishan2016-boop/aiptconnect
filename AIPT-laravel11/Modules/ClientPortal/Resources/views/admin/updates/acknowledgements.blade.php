@extends('clientportal::layouts.admin-master')

@section('title', 'Confirmation report')

@section('content')
<div class="container-fluid">
    <div class="mb-3">
        <a href="{{ route('admin.client-portal.updates.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>
    <h2 class="mb-1">Confirmation report</h2>
    <p class="text-muted">{{ $update->title }}</p>
    <p>
        @if($update->audience === 'all')
            <span class="badge bg-primary">All clients</span>
        @else
            <span class="badge bg-info text-dark">Selected clients</span>
        @endif
        @if($update->requires_acknowledgement)
            <span class="badge bg-warning text-dark">Confirmation required</span>
        @endif
    </p>

    <div class="row mb-3">
        <div class="col-md-4">
            <div class="small-box bg-success">
                <div class="inner text-white">
                    <h3>{{ $acks->count() }}</h3>
                    <p>Confirmed</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ $pendingClients->count() }}</h3>
                    <p>Not confirmed yet</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><strong>Confirmed</strong></div>
                <div class="card-body table-responsive p-0" style="max-height: 480px; overflow: auto;">
                    <table class="table table-sm table-striped mb-0">
                        <thead><tr><th>Client</th><th>When</th><th>IP</th></tr></thead>
                        <tbody>
                            @forelse($acks as $ack)
                                <tr>
                                    <td>
                                        {{ $ack->client->company_name ?? $ack->client->username ?? ('#'.$ack->portal_client_id) }}
                                        <div class="small text-muted">{{ $ack->client->email ?? '' }}</div>
                                    </td>
                                    <td>{{ optional($ack->acknowledged_at)->format('Y-m-d H:i') }}</td>
                                    <td>{{ $ack->ip_address ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted">Nobody yet</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><strong>Pending</strong></div>
                <div class="card-body table-responsive p-0" style="max-height: 480px; overflow: auto;">
                    <table class="table table-sm table-striped mb-0">
                        <thead><tr><th>Client</th><th>Email</th></tr></thead>
                        <tbody>
                            @forelse($pendingClients as $client)
                                <tr>
                                    <td>
                                        {{ $client->company_name ?: $client->username }}
                                        @unless($client->status)
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endunless
                                    </td>
                                    <td>{{ $client->email }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted">Everyone has confirmed</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
