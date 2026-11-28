@extends('accounting::layouts.app')

@section('title', $service->service_name . ' - Section')

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Section for {{ $service->service_name }}</h5>
            <div>
                <a href="{{ route('accounting.services.show', $service) }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Service
                </a>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">{{ $service->section->section_name }}</h5>
                <p class="card-text">{{ $service->section->description }}</p>
                
                <div class="d-flex justify-content-between">
                    <span>Services</span>
                    <span class="badge bg-primary">{{ $service->section->services_count }}</span>
                </div>
                
                <div class="mt-3">
                    <a href="{{ route('accounting.sections.show', $service->section) }}" 
                       class="btn btn-sm btn-primary">
                        <i class="fas fa-eye me-2"></i>View Section
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection