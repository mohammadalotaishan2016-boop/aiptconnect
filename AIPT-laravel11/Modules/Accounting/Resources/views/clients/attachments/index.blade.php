@extends('accounting::layouts.app')

@section('title', 'Client Attachments')

@section('header-buttons')
    <a href="{{ route('accounting.clients.show', $client) }}" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left me-2"></i>Back to Client
    </a>
    <button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#uploadForm" aria-expanded="false">
        <i class="fas fa-plus me-2"></i>Upload Attachment
    </button>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0">
                    <i class="fas fa-paperclip me-2"></i>
                    Attachments for {{ $client->name }}
                </h5>
                <small class="text-muted">Client Reference: {{ $client->reference }}</small>
            </div>
            <div class="col-md-6">
                <div class="input-group">
                    <input type="text" class="form-control" id="searchInput" placeholder="Search attachments...">
                    <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body">
        <!-- Upload form -->
        <div class="collapse mb-4" id="uploadForm">
            <div class="card card-body bg-light">
                <h6 class="mb-3"><i class="fas fa-upload me-2"></i>Upload new attachment</h6>
                <form action="{{ route('accounting.clients.attachments.store', $client) }}" method="POST" enctype="multipart/form-data" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label for="file" class="form-label">File</label>
                        <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" required>
                        @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="description" class="form-label">Description (optional)</label>
                        <input type="text" class="form-control" id="description" name="description" value="{{ old('description') }}" maxlength="255">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-upload me-1"></i>Upload
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if($attachments->count() > 0)
            <div class="row">
                @foreach($attachments as $attachment)
                    <div class="col-md-4 col-lg-3 mb-4">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                @if(in_array($attachment->mime_type, ['image/jpeg', 'image/png', 'image/gif']))
                                    <img src="{{ Storage::url($attachment->path) }}" 
                                         class="img-fluid rounded mb-3" 
                                         alt="{{ $attachment->filename }}"
                                         style="max-height: 150px;">
                                @elseif($attachment->mime_type === 'application/pdf')
                                    <div class="bg-light p-4 rounded mb-3">
                                        <i class="fas fa-file-pdf fa-3x text-danger"></i>
                                    </div>
                                @else
                                    <div class="bg-light p-4 rounded mb-3">
                                        <i class="fas fa-file fa-3x text-muted"></i>
                                    </div>
                                @endif
                                
                                <h6 class="card-title">{{ Str::limit($attachment->filename, 25) }}</h6>
                                <p class="card-text">
                                    <small class="text-muted">
                                        {{ number_format($attachment->size / 1024, 1) }} KB
                                    </small>
                                </p>
                                <p class="card-text">
                                    <small class="text-muted">
                                        {{ $attachment->created_at->format('M d, Y') }}
                                    </small>
                                </p>
                                
                                <div class="btn-group btn-group-sm w-100" role="group">
                                    <a href="{{ route('accounting.attachments.download', $attachment) }}" 
                                       class="btn btn-outline-primary" 
                                       title="Download">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <a href="{{ route('accounting.attachments.show', $attachment) }}" 
                                       class="btn btn-outline-info" 
                                       title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <form action="{{ route('accounting.attachments.destroy', $attachment) }}" 
                                          method="POST" 
                                          class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to delete this attachment?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">
                    Showing {{ $attachments->count() }} of {{ $attachments->total() }} attachments
                </div>
                @if($attachments->hasPages())
                    {{ $attachments->links() }}
                @endif
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-paperclip fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No attachments found</h5>
                <p class="text-muted">This client doesn't have any attachments yet.</p>
                <button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#uploadForm">
                    <i class="fas fa-plus me-2"></i>Upload First Attachment
                </button>
            </div>
        @endif
    </div>
</div>

<!-- Summary Cards -->
<div class="row mt-4">
    <div class="col-md-3">
        <div class="card border-left-primary">
            <div class="card-body text-center">
                <h4 class="text-primary mb-1">{{ $attachments->count() }}</h4>
                <small class="text-muted">Total Attachments</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-success">
            <div class="card-body text-center">
                <h4 class="text-success mb-1">{{ number_format($attachments->sum('size') / 1024 / 1024, 1) }}</h4>
                <small class="text-muted">Total Size (MB)</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-info">
            <div class="card-body text-center">
                <h4 class="text-info mb-1">{{ $attachments->where('mime_type', 'application/pdf')->count() }}</h4>
                <small class="text-muted">PDF Files</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-warning">
            <div class="card-body text-center">
                <h4 class="text-warning mb-1">{{ $attachments->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/gif'])->count() }}</h4>
                <small class="text-muted">Image Files</small>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const searchBtn = document.getElementById('searchBtn');
    const cards = document.querySelectorAll('.col-md-4, .col-lg-3');

    function filterCards() {
        const searchTerm = searchInput.value.toLowerCase();
        
        cards.forEach(card => {
            const text = card.textContent.toLowerCase();
            card.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', filterCards);
    searchBtn.addEventListener('click', filterCards);
});
</script>
@endsection