@extends('accounting::layouts.app')

@section('title', 'Upload Attachment')

@section('header-buttons')
    <a href="{{ route('accounting.attachments.index', [$attachableType, $attachableId]) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Attachments
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-upload me-2"></i>
                    Upload Attachment for {{ ucfirst($attachableType) }} #{{ $attachableId }}
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('accounting.attachments.store', [$attachableType, $attachableId]) }}" 
                      method="POST" 
                      enctype="multipart/form-data">
                    @csrf
                    
                    <div class="mb-3">
                        <label for="file" class="form-label">Select File</label>
                        <input type="file" 
                               class="form-control @error('file') is-invalid @enderror" 
                               id="file" 
                               name="file" 
                               accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                               required>
                        <div class="form-text">
                            Supported formats: PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG (Max: 10MB)
                        </div>
                        @error('file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="{{ route('accounting.attachments.index', [$attachableType, $attachableId]) }}" 
                           class="btn btn-secondary me-md-2">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload me-2"></i>Upload Attachment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // File size validation
    document.getElementById('file').addEventListener('change', function() {
        const file = this.files[0];
        const maxSize = 10 * 1024 * 1024; // 10MB
        
        if (file && file.size > maxSize) {
            alert('File size must be less than 10MB');
            this.value = '';
        }
    });
</script>
@endsection 