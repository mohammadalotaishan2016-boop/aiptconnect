@extends('feemanagement::layouts.master')

@section('title', 'History Details')

@section('content')
<div class="container-fluid py-4">
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-clock-history me-2"></i> History Record #{{ $h->id }}
            </h5>
            <a href="{{ route('feemanagement.history.index') }}" class="btn btn-light btn-sm">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>

        <div class="card-body">
            <table class="table table-bordered align-middle">
                <tr><th width="25%">Model</th><td>{{ $h->model_type }}</td></tr>
                <tr><th>Model ID</th><td>{{ $h->model_id }}</td></tr>
                <tr><th>Action</th><td><span class="badge bg-info">{{ ucfirst($h->action) }}</span></td></tr>
                <tr><th>Performed By</th><td>{{ optional(\App\Models\User::find($h->performed_by))->name ?? 'Unknown' }}</td></tr>
                <tr><th>Performed At</th><td>{{ $h->performed_at }}</td></tr>
                <tr><th>IP Address</th><td>{{ $h->ip_address ?? '-' }}</td></tr>
                <tr><th>User Agent</th><td><small class="text-muted">{{ $h->user_agent }}</small></td></tr>
                @if($h->reason)
                    <tr><th>Reason</th><td>{{ $h->reason }}</td></tr>
                @endif
            </table>

            @php
                // Handle both string or array
                $old = is_string($h->old_values) ? json_decode($h->old_values, true) : $h->old_values;
                $new = is_string($h->new_values) ? json_decode($h->new_values, true) : $h->new_values;

                $old = is_array($old) ? $old : [];
                $new = is_array($new) ? $new : [];
            @endphp

            <div class="row mt-4">
                <div class="col-md-6">
                    <h5 class="text-danger"><i class="bi bi-arrow-left-circle"></i> Old Values</h5>
                    <table class="table table-sm table-striped table-bordered">
                        @forelse($old as $key => $value)
                            <tr>
                                <th class="text-capitalize">{{ $key }}</th>
                                <td>
                                    {{ is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) : $value }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted">No old data</td></tr>
                        @endforelse
                    </table>
                </div>

                <div class="col-md-6">
                    <h5 class="text-success"><i class="bi bi-arrow-right-circle"></i> New Values</h5>
                    <table class="table table-sm table-striped table-bordered">
                        @forelse($new as $key => $value)
                            <tr>
                                <th class="text-capitalize">{{ $key }}</th>
                                <td>
                                    {{ is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) : $value }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted">No new data</td></tr>
                        @endforelse
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
