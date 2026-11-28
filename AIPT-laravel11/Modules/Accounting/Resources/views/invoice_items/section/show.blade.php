@extends('accounting::layouts.app')

@section('title', 'Section Details')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0">
                            <i class="fas fa-layer-group me-2"></i>
                            Section Details
                        </h5>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="{{ route('accounting.sections.show', $section->id) }}" class="btn btn-primary">
                            <i class="fas fa-eye me-2"></i>View Full Section
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Section Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Name:</strong></td>
                                <td>{{ $section->name }}</td>
                            </tr>
                            <tr>
                                <td><strong>Code:</strong></td>
                                <td>{{ $section->code }}</td>
                            </tr>
                            <tr>
                                <td><strong>Description:</strong></td>
                                <td>{{ $section->description ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <span class="badge {{ $section->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $section->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Statistics</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Total Services:</strong></td>
                                <td>{{ $section->services_count ?? 0 }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Invoice Items:</strong></td>
                                <td>{{ $section->invoice_items_count ?? 0 }}</td>
                            </tr>
                            <tr>
                                <td><strong>Created:</strong></td>
                                <td>{{ $section->created_at ? $section->created_at->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Last Updated:</strong></td>
                                <td>{{ $section->updated_at ? $section->updated_at->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
