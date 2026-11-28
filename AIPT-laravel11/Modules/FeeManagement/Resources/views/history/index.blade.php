@extends('feemanagement::layouts.master')

@section('title', 'Fee History')

@section('content')
<div class="container-fluid py-3">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0"><i class="bi bi-graph-up-arrow me-2"></i>Fee History Log</h4>
            <a href="{{ route('feemanagement.history.index') }}" class="btn btn-light btn-sm">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh
            </a>
        </div>

        <div class="card-body">
            {{-- Filter Form --}}
            <form method="GET" class="mb-4">
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text" name="model_type" value="{{ request('model_type') }}" 
                               class="form-control" placeholder="🔍 Model class (e.g. OfficialFee)">
                    </div>
                    <div class="col-md-3">
                        <select name="action" class="form-select">
                            <option value="">-- Select Action --</option>
                            @foreach(['created','updated','deleted','restored','force_deleted'] as $action)
                                <option value="{{ $action }}" {{ request('action') == $action ? 'selected' : '' }}>
                                    {{ ucfirst($action) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="performed_by" value="{{ request('performed_by') }}" 
                               class="form-control" placeholder="User name or ID">
                    </div>
                    <div class="col-md-2 d-grid">
                        <button class="btn btn-primary"><i class="bi bi-filter-circle me-1"></i> Filter</button>
                    </div>
                </div>
            </form>

            {{-- History Table --}}
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle text-center">
                    <thead class="table-primary">
                        <tr>
                            <th>#</th>
                            <th>Model</th>
                            <th>ID</th>
                            <th>Action</th>
                            <th>Performed By</th>
                            <th>IP</th>
                            <th>Performed At</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($histories as $h)
                            @php
                                $user = \App\Models\User::find($h->performed_by);
                            @endphp
                            <tr>
                                <td>{{ $h->id }}</td>
                                <td style="word-break:break-all">{{ class_basename($h->model_type) }}</td>
                                <td>{{ $h->model_id }}</td>
                                <td>
                                    @php
                                        $badgeColors = [
                                            'created' => 'success',
                                            'updated' => 'info',
                                            'deleted' => 'danger',
                                            'restored' => 'warning',
                                            'force_deleted' => 'dark',
                                        ];
                                    @endphp
                                    <span class="badge bg-{{ $badgeColors[$h->action] ?? 'secondary' }}">
                                        {{ ucfirst($h->action) }}
                                    </span>
                                </td>
                                <td>
                                    <i class="bi bi-person-circle me-1 text-primary"></i>
                                    {{ $user->name ?? 'System' }}
                                </td>
                                <td><small class="text-muted">{{ $h->ip_address ?? '-' }}</small></td>
                                <td><small>{{ $h->performed_at->format('Y-m-d H:i') }}</small></td>
                                <td>
                                    <a href="{{ route('feemanagement.history.show', $h->id) }}" 
                                       class="btn btn-sm btn-outline-primary">
                                       <i class="bi bi-eye me-1"></i> View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-muted py-4">No history records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3 d-flex justify-content-center">
                {{ $histories->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
