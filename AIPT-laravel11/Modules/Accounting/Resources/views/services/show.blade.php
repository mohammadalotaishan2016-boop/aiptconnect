@extends('accounting::layouts.app')

@section('title', $service->service_name)

@section('header-buttons')
    <div class="d-flex gap-2">
        <a href="{{ route('accounting.services.edit', $service) }}" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-edit me-1"></i>Edit
        </a>
        <form action="{{ route('accounting.services.destroy', $service) }}" method="POST">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-trash me-1"></i>Delete
            </button>
        </form>
    </div>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Service Details</h5>
                
                <dl class="row">
                    <dt class="col-sm-3">Name</dt>
                    <dd class="col-sm-9">{{ $service->service_name }}</dd>
                    
                    <dt class="col-sm-3">Section</dt>
                    <dd class="col-sm-9">
                        @if($service->section)
                            <a href="{{ route('accounting.sections.show', $service->section) }}">
                                {{ $service->section->section_name }}
                            </a>
                        @else
                            -
                        @endif
                    </dd>
                    
                    <dt class="col-sm-3">Description</dt>
                    <dd class="col-sm-9">{{ $service->description ?? '-' }}</dd>
                    
                    <dt class="col-sm-3">Created At</dt>
                    <dd class="col-sm-9">{{ $service->created_at->format('M d, Y H:i') }}</dd>
                    
                    <dt class="col-sm-3">Updated At</dt>
                    <dd class="col-sm-9">{{ $service->updated_at->format('M d, Y H:i') }}</dd>
                </dl>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Quick Actions</h5>
                <div class="d-grid gap-2">
                    @if($service->section)
                        <a href="{{ route('accounting.services.section.show', $service) }}" 
                           class="btn btn-outline-primary text-start">
                            <i class="fas fa-layer-group me-2"></i> View Section
                        </a>
                    @endif
                    <a href="{{ route('accounting.services.fees.index', $service) }}" 
                       class="btn btn-outline-primary text-start">
                        <i class="fas fa-money-bill-wave me-2"></i> Fee Schedules (by country & client type)
                    </a>
                    <a href="{{ route('accounting.services.invoice_items.index', $service) }}" 
                       class="btn btn-outline-primary text-start">
                        <i class="fas fa-file-invoice me-2"></i> View Invoice Items
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Statistics</h5>
                <div class="d-flex justify-content-between mb-3">
                    <span>Invoice Items</span>
                    <span class="badge bg-primary">{{ $service->invoice_items_count }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Total Revenue</span>
                    <span class="badge bg-success">
                         {{ money($service->invoice_items_sum_line_gross, 'SAR') }} 
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection