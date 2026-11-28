@extends('accounting::layouts.app')

@section('title', 'Service Details')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0">
                            <i class="fas fa-cogs me-2"></i>
                            Service Details
                        </h5>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="{{ route('accounting.services.show', $service->id) }}" class="btn btn-primary">
                            <i class="fas fa-eye me-2"></i>View Full Service
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Service Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Name:</strong></td>
                                <td>{{ $service->name }}</td>
                            </tr>
                            <tr>
                                <td><strong>Code:</strong></td>
                                <td>{{ $service->code }}</td>
                            </tr>
                            <tr>
                                <td><strong>Description:</strong></td>
                                <td>{{ $service->description ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Rate:</strong></td>
                                <td>${{ number_format($service->rate, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <span class="badge {{ $service->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $service->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Section Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Section:</strong></td>
                                <td>
                                    @if($service->section)
                                        <a href="{{ route('accounting.sections.show', $service->section->id) }}">
                                            {{ $service->section->name }}
                                        </a>
                                    @else
                                        N/A
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Section Code:</strong></td>
                                <td>{{ $service->section->code ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Invoice Items:</strong></td>
                                <td>{{ $service->invoice_items_count ?? 0 }}</td>
                            </tr>
                            <tr>
                                <td><strong>Created:</strong></td>
                                <td>{{ $service->created_at ? $service->created_at->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Last Updated:</strong></td>
                                <td>{{ $service->updated_at ? $service->updated_at->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
