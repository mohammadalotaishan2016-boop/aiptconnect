@extends('accounting::layouts.app')

@section('title', 'Edit Section - ' . $section->section_name)

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <form action="{{ route('accounting.sections.update', $section) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label for="section_name" class="form-label">Section Name *</label>
                    <input type="text" class="form-control @error('section_name') is-invalid @enderror" 
                           id="section_name" name="section_name" value="{{ old('section_name', $section->section_name) }}" required>
                    @error('section_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="col-md-12 mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control @error('description') is-invalid @enderror" 
                              id="description" name="description" rows="3">{{ old('description', $section->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="d-flex justify-content-between">
                <a href="{{ route('accounting.sections.show', $section) }}" class="btn btn-secondary">
                    <i class="fas fa-times me-2"></i>Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Section
                </button>
            </div>
        </form>
    </div>
</div>
@endsection