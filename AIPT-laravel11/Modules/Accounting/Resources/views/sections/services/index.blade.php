@extends('accounting::layouts.app')

@section('title', $section->section_name . ' - Services')

@section('header-buttons')
    <a href="{{ route('accounting.services.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Service
    </a>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Services in {{ $section->section_name }}</h5>
            <div>
                <a href="{{ route('accounting.sections.show', $section) }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Section
                </a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Invoice Items</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $service)
                        <tr>
                            <td>{{ $service->id }}</td>
                            <td>{{ $service->service_name }}</td>
                            <td>{{ Str::limit($service->description, 50) }}</td>
                            <td>{{ $service->invoice_items_count }}</td>
                            <td>
                                <a href="{{ route('accounting.services.show', $service) }}" 
                                   class="btn btn-sm btn-light">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4">No services found in this section</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="d-flex justify-content-end mt-3">
            {{ $services->links() }}
        </div>
    </div>
</div>
@endsection