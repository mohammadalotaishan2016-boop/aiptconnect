@extends('accounting::layouts.app')

@section('title', $section->section_name)

@section('header-buttons')
    <div class="d-flex gap-2">
        <a href="{{ route('accounting.sections.edit', $section) }}" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-edit me-1"></i>Edit
        </a>
        <form action="{{ route('accounting.sections.destroy', $section) }}" method="POST">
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
                <h5 class="card-title">Section Details</h5>
                
                <dl class="row">
                    <dt class="col-sm-3">Name</dt>
                    <dd class="col-sm-9">{{ $section->section_name }}</dd>
                    
                    <dt class="col-sm-3">Description</dt>
                    <dd class="col-sm-9">{{ $section->description ?? '-' }}</dd>
                    
                    <dt class="col-sm-3">Added By</dt>
                    <dd class="col-sm-9">{{ $section->addedBy->name ?? 'System' }}</dd>
                    
                    <dt class="col-sm-3">Created At</dt>
                    <dd class="col-sm-9">{{ $section->created_at->format('M d, Y H:i') }}</dd>
                    
                    <dt class="col-sm-3">Updated At</dt>
                    <dd class="col-sm-9">{{ $section->updated_at->format('M d, Y H:i') }}</dd>
                </dl>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Quick Actions</h5>
                <div class="d-grid gap-2">
                    <a href="{{ route('accounting.sections.services.index', $section) }}" 
                       class="btn btn-outline-primary text-start">
                        <i class="fas fa-cogs me-2"></i> View Services ({{ $section->services_count }})
                    </a>
                    <a href="{{ route('accounting.sections.invoice_items.index', $section) }}" 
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
                    <span>Services</span>
                    <span class="badge bg-primary">{{ $section->services_count }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Invoice Items</span>
                    <span class="badge bg-primary">{{ $section->invoice_items_count }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection