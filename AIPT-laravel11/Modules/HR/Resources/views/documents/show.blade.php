@extends("hr::layouts.app")

@section('title', 'Document Details')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-file-alt me-2"></i>
                        {{ $document->title }}
                    </h1>
                    <p class="text-muted mb-0">Document Details and Information</p>
                </div>
                <div>
                    <a href="{{ route('hr.documents.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to List
                    </a>
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                        <a href="{{ route('hr.documents.edit', $document) }}" class="btn btn-primary">
                            <i class="fas fa-edit me-2"></i>Edit Document
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Document Information -->
    <div class="row">
        <!-- Basic Information -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>Document Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Document Title</label>
                                <p class="form-control-plaintext">{{ $document->title }}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Document Type</label>
                                <p class="form-control-plaintext">
                                    <span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $document->document_type ?? 'Other')) }}</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    @if($document->description)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description</label>
                        <p class="form-control-plaintext">{{ $document->description }}</p>
                    </div>
                    @endif

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Category</label>
                                <p class="form-control-plaintext">
                                    <span class="badge bg-info">{{ ucfirst($document->category ?? 'Other') }}</span>
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Status</label>
                                <p class="form-control-plaintext">
                                    <span class="badge bg-{{ $document->status === 'active' ? 'success' : ($document->status === 'draft' ? 'warning' : 'secondary') }}">
                                        {{ ucfirst($document->status) }}
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Effective Date</label>
                                <p class="form-control-plaintext">
                                    {{ $document->effective_date ? $document->effective_date->format('M d, Y') : 'Not specified' }}
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Expiry Date</label>
                                <p class="form-control-plaintext">
                                    {{ $document->expiry_date ? $document->expiry_date->format('M d, Y') : 'No expiry' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    @if($document->review_date)
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Next Review Date</label>
                                <p class="form-control-plaintext">
                                    <span class="badge bg-warning text-dark">
                                        <i class="fas fa-calendar-check me-1"></i>
                                        {{ $document->review_date->format('M d, Y') }}
                                    </span>
                                    @if($document->review_date->isPast())
                                        <span class="badge bg-danger ms-2">
                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                            Review Overdue
                                        </span>
                                    @elseif((int) $document->review_date->diffInDays(now(), true) <= 30)
                                        <span class="badge bg-info ms-2">
                                            <i class="fas fa-clock me-1"></i>
                                            Review Due Soon ({{ $document->review_date->diffForHumans() }})
                                        </span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($document->version)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Version</label>
                        <p class="form-control-plaintext">{{ $document->version }}</p>
                    </div>
                    @endif

                    @if($document->tags)
                    <div class="mb-3">
                        <label class="form-label fw-bold">Tags</label>
                        <p class="form-control-plaintext">
                            @if(is_array($document->tags))
                                @foreach($document->tags as $tag)
                                    <span class="badge bg-light text-dark me-1">{{ $tag }}</span>
                                @endforeach
                            @else
                                {{ $document->tags }}
                            @endif
                        </p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- File Information & Actions -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file me-2"></i>File Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        @if($document->file_extension)
                            @switch(strtolower($document->file_extension))
                                @case('pdf')
                                    <i class="fas fa-file-pdf fa-4x text-danger"></i>
                                    @break
                                @case('doc')
                                @case('docx')
                                    <i class="fas fa-file-word fa-4x text-primary"></i>
                                    @break
                                @case('xls')
                                @case('xlsx')
                                    <i class="fas fa-file-excel fa-4x text-success"></i>
                                    @break
                                @case('ppt')
                                @case('pptx')
                                    <i class="fas fa-file-powerpoint fa-4x text-warning"></i>
                                    @break
                                @case('jpg')
                                @case('jpeg')
                                @case('png')
                                @case('gif')
                                    <i class="fas fa-file-image fa-4x text-info"></i>
                                    @break
                                @default
                                    <i class="fas fa-file fa-4x text-muted"></i>
                            @endswitch
                        @else
                            <i class="fas fa-file fa-4x text-muted"></i>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">File Name</label>
                        <p class="form-control-plaintext">{{ $document->file_name }}</p>
                    </div>

                    @if($document->file_size)
                    <div class="mb-3">
                        <label class="form-label fw-bold">File Size</label>
                        <p class="form-control-plaintext">{{ number_format($document->file_size / 1024, 2) }} KB</p>
                    </div>
                    @endif

                    @if($document->file_type)
                    <div class="mb-3">
                        <label class="form-label fw-bold">File Type</label>
                        <p class="form-control-plaintext">{{ strtoupper($document->file_extension ?? 'Unknown') }}</p>
                    </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-bold">File Status</label>
                        <p class="form-control-plaintext">
                            <span class="badge bg-success">Available for Download</span>
                        </p>
                    </div>

                    <div class="d-grid gap-2">
                        @if($document->file_path)
                            <a href="{{ route('hr.documents.download', $document->id) }}" class="btn btn-success">
                                <i class="fas fa-download me-2"></i>Download Document
                            </a>
                        @endif
                        
                        @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                            <a href="{{ route('hr.documents.edit', $document->id) }}" class="btn btn-warning">
                                <i class="fas fa-edit me-2"></i>Edit Document
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Upload Information -->
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-user me-2"></i>Upload Information
                    </h5>
                </div>
                <div class="card-body">
                    @if($document->uploadedBy)
                        <div class="d-flex align-items-center mb-3">
                            <div class="avatar-sm me-3">
                                <div class="avatar-title bg-primary text-white rounded-circle">
                                    {{ substr($document->uploadedBy->first_name, 0, 1) }}{{ substr($document->uploadedBy->last_name, 0, 1) }}
                                </div>
                            </div>
                            <div>
                                <h6 class="mb-0">{{ $document->uploadedBy->first_name }} {{ $document->uploadedBy->last_name }}</h6>
                                <small class="text-muted">{{ $document->uploadedBy->employee_id }}</small>
                            </div>
                        </div>
                    @endif

                    <div class="mb-2">
                        <label class="form-label fw-bold">Uploaded At</label>
                        <p class="form-control-plaintext">{{ $document->created_at->format('M d, Y H:i') }}</p>
                    </div>

                    @if($document->updated_at && $document->updated_at != $document->created_at)
                    <div class="mb-2">
                        <label class="form-label fw-bold">Last Updated</label>
                        <p class="form-control-plaintext">{{ $document->updated_at->format('M d, Y H:i') }}</p>
                    </div>
                    @endif

                    @if($document->branch)
                    <div class="mb-2">
                        <label class="form-label fw-bold">Branch</label>
                        <p class="form-control-plaintext">{{ $document->branch->name }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Document Properties -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-cog me-2"></i>Document Properties
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="mb-2">
                                    @if($document->access_level === 'public')
                                        <i class="fas fa-globe fa-2x text-success"></i>
                                    @else
                                        <i class="fas fa-lock fa-2x text-warning"></i>
                                    @endif
                                </div>
                                <h6>Access Level</h6>
                                <span class="badge bg-{{ $document->access_level === 'public' ? 'success' : 'warning' }}">
                                    {{ ucfirst(str_replace('_', ' ', $document->access_level)) }}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="mb-2">
                                    @if($document->is_confidential)
                                        <i class="fas fa-shield-alt fa-2x text-danger"></i>
                                    @else
                                        <i class="fas fa-unlock fa-2x text-success"></i>
                                    @endif
                                </div>
                                <h6>Confidential</h6>
                                <span class="badge bg-{{ $document->is_confidential ? 'danger' : 'success' }}">
                                    {{ $document->is_confidential ? 'Yes' : 'No' }}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="mb-2">
                                    @if($document->status === 'archived')
                                        <i class="fas fa-archive fa-2x text-secondary"></i>
                                    @else
                                        <i class="fas fa-folder fa-2x text-primary"></i>
                                    @endif
                                </div>
                                <h6>Status</h6>
                                <span class="badge bg-{{ $document->status === 'archived' ? 'secondary' : 'primary' }}">
                                    {{ ucfirst($document->status) }}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <div class="mb-2">
                                    @if($document->requires_acknowledgment)
                                        <i class="fas fa-check-circle fa-2x text-info"></i>
                                    @else
                                        <i class="fas fa-times-circle fa-2x text-muted"></i>
                                    @endif
                                </div>
                                <h6>Requires Acknowledgment</h6>
                                <span class="badge bg-{{ $document->requires_acknowledgment ? 'info' : 'secondary' }}">
                                    {{ $document->requires_acknowledgment ? 'Yes' : 'No' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Information -->
    @if($document->documentable)
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-link me-2"></i>Related Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Related To</label>
                            <p class="form-control-plaintext">
                                {{ class_basename($document->documentable_type) }}
                            </p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Related Entity</label>
                            <p class="form-control-plaintext">
                                @if($document->documentable_type === 'Modules\HR\Entities\Employee')
                                    {{ $document->documentable->first_name }} {{ $document->documentable->last_name }}
                                @else
                                    {{ $document->documentable->name ?? 'N/A' }}
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

@push('styles')
<style>
.avatar-sm {
    width: 2.5rem;
    height: 2.5rem;
}

.avatar-title {
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.875rem;
}
</style>
@endpush
@endsection