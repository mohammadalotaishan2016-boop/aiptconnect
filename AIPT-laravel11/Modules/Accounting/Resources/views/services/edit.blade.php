@extends('accounting::layouts.app')

@section('title', 'Edit Service - ' . $service->service_name)

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <form action="{{ route('accounting.services.update', $service) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="service_name" class="form-label">Service Name *</label>
                    <input type="text" class="form-control @error('service_name') is-invalid @enderror" 
                           id="service_name" name="service_name" value="{{ old('service_name', $service->service_name) }}" required>
                    @error('service_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="acc_sections_id" class="form-label">Section</label>
                    <select class="form-select select2 @error('acc_sections_id') is-invalid @enderror" 
                            id="acc_sections_id" name="acc_sections_id" style="width:100%">
                        <option value="">Select Section</option>
                        @foreach($sections as $section)
                            <option value="{{ $section->id }}" 
                                {{ old('acc_sections_id', $service->acc_sections_id) == $section->id ? 'selected' : '' }}>
                                {{ $section->section_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('acc_sections_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-12 mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control @error('description') is-invalid @enderror" 
                              id="description" name="description" rows="3">{{ old('description', $service->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <a href="{{ route('accounting.services.show', $service) }}" class="btn btn-secondary">
                    <i class="fas fa-times me-2"></i>Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Service
                </button>
            </div>
        </form>
    </div>
</div>
@endsection