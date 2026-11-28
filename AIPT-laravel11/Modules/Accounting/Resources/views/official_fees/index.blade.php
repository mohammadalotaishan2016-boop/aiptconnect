@extends('accounting::layouts.app')

@section('title', 'Official Fees')

@section('header-buttons')
    <a href="{{ route('accounting.services.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-cogs me-1"></i>Services
    </a>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0">
            <i class="fas fa-landmark me-2"></i>
            Official Fees
        </h5>
        <p class="text-muted small mb-0 mt-1">Manage official fees per service, by country and client type. Select a service to add or edit official fee rules.</p>
    </div>
    <div class="card-body">
        @if($services->isEmpty())
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle me-2"></i>
                No services yet. <a href="{{ route('accounting.services.create') }}" class="alert-link">Create a service</a> first.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Service</th>
                            <th>Section</th>
                            <th class="text-center">Rules</th>
                            <th width="180">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($services as $service)
                            <tr>
                                <td><strong>{{ $service->service_name }}</strong></td>
                                <td>
                                    @if($service->section)
                                        <a href="{{ route('accounting.sections.show', $service->section) }}" class="text-decoration-none">{{ $service->section->section_name }}</a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $service->official_fee_schedules_count > 0 ? 'success' : 'secondary' }}">{{ $service->official_fee_schedules_count }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('accounting.official_fees.service_index', $service) }}" class="btn btn-sm btn-primary">
                                        <i class="fas fa-landmark me-1"></i>Manage official fees
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
