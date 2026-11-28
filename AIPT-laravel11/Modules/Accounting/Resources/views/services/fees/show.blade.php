@extends('accounting::layouts.app')

@section('title', 'Fee Schedule - ' . $service->service_name)

@section('header-buttons')
    <a href="{{ route('accounting.services.fees.index', $service) }}" class="btn btn-outline-secondary btn-sm">Back to Fee Schedules</a>
    <a href="{{ route('accounting.services.fees.edit', [$service, $fee]) }}" class="btn btn-primary btn-sm">Edit</a>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <h5 class="card-title">Fee schedule: {{ $service->service_name }}</h5>
        <dl class="row mb-0">
            @if($fee->client_id)
                <dt class="col-sm-3">Client</dt>
                <dd class="col-sm-9">{{ $fee->client->name ?? $fee->client->reference }}</dd>
            @endif
            <dt class="col-sm-3">Country</dt>
            <dd class="col-sm-9">{{ $fee->country_id ? ($fee->country->country_name ?? $fee->country->name ?? $fee->country_id) : 'All countries' }}</dd>
            <dt class="col-sm-3">Client type</dt>
            <dd class="col-sm-9">{{ $fee->client_type_label }}</dd>
            <dt class="col-sm-3">Fee (attorney / client-related)</dt>
            <dd class="col-sm-9">{{ number_format($fee->attorney_fee, 2) }} {{ $fee->currency }}</dd>
            <dt class="col-sm-3">Effective</dt>
            <dd class="col-sm-9">{{ $fee->effective_from?->format('Y-m-d') ?? '—' }} to {{ $fee->effective_to?->format('Y-m-d') ?? '—' }}</dd>
            <dt class="col-sm-3">Default fallback</dt>
            <dd class="col-sm-9">{{ $fee->is_default ? 'Yes' : 'No' }}</dd>
            @if($fee->notes)
                <dt class="col-sm-3">Notes</dt>
                <dd class="col-sm-9">{{ $fee->notes }}</dd>
            @endif
        </dl>
    </div>
</div>
@endsection
