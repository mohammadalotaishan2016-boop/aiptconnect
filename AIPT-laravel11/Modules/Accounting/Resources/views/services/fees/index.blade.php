@extends('accounting::layouts.app')

@section('title', 'Fee Schedules - ' . $service->service_name)

@section('header-buttons')
    <a href="{{ route('accounting.services.show', $service) }}" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-1"></i>Back to Service
    </a>
    <a href="{{ route('accounting.services.fees.create', $service) }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Fee Schedule
    </a>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0">
            <i class="fas fa-money-bill-wave me-2"></i>
            Fee Schedules: {{ $service->service_name }}
        </h5>
        <p class="text-muted small mb-0 mt-1">Official and attorney fees by country and client type. Used to auto-fill invoice lines.</p>
    </div>
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if($fees->isEmpty())
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                No fee schedules defined yet. Add one to set attorney (client-related) fees per country and client type (corporate, individual, other).
                <a href="{{ route('accounting.services.fees.create', $service) }}" class="alert-link">Add fee schedule</a>.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Client</th>
                            <th>Country</th>
                            <th>Client type</th>
                            <th class="text-end">Fee (attorney)</th>
                            <th>Currency</th>
                            <th>Effective</th>
                            <th>Default</th>
                            <th width="140">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($fees as $fee)
                            <tr>
                                <td>@if($fee->client_id)<span class="badge bg-info">{{ $fee->client?->name ?? $fee->client?->reference ?? '—' }}</span>@else<span class="text-muted">—</span>@endif</td>
                                <td>@if($fee->country_id){{ $fee->country?->country_name ?? $fee->country?->name ?? $fee->country_id }}@else<span class="text-muted">All countries</span>@endif</td>
                                <td>{{ $fee->client_type_label }}</td>
                                <td class="text-end">{{ number_format($fee->attorney_fee, 2) }}</td>
                                <td>{{ $fee->currency }}</td>
                                <td>
                                    @if($fee->effective_from || $fee->effective_to)
                                        {{ $fee->effective_from?->format('Y-m-d') ?? '—' }} … {{ $fee->effective_to?->format('Y-m-d') ?? '—' }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($fee->is_default)
                                        <span class="badge bg-secondary">Default</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('accounting.services.fees.edit', [$service, $fee]) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form action="{{ route('accounting.services.fees.destroy', [$service, $fee]) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this fee schedule?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center mt-3">
                {{ $fees->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
