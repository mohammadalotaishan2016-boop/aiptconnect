@extends("hr::layouts.app")

@section('title', 'My Documents')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">My Documents</li>
                    </ol>
                </div>
                <h4 class="page-title">My Documents</h4>
            </div>
        </div>
    </div>

    <!-- Document Statistics -->
    <div class="row mb-4">
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $stats['total_documents'] }}</h3>
                            <p class="stats-label mb-0">Total Documents</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-file-alt fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-success">{{ $stats['approved_documents'] }}</h3>
                            <p class="stats-label mb-0">Approved</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-warning">{{ $stats['pending_approval'] }}</h3>
                            <p class="stats-label mb-0">Pending</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-clock fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-info">{{ $stats['public_documents'] }}</h3>
                            <p class="stats-label mb-0">Public</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-globe fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-danger">{{ $stats['expired_documents'] }}</h3>
                            <p class="stats-label mb-0">Expired</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-secondary">{{ $stats['confidential_documents'] }}</h3>
                            <p class="stats-label mb-0">Confidential</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-lock fa-2x text-secondary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-filter me-2"></i>
                            Document Management
                        </h5>
                        <div class="d-flex gap-2">
                            <a href="{{ route('hr.documents.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i> Upload Document
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Search and Filters -->
                    <form method="GET" action="{{ route('hr.employee.documents') }}" class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Search Documents</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="{{ request('search') }}" placeholder="Search by title, description...">
                        </div>
                        
                        <div class="col-md-2">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">All Categories</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>
                                        {{ ucfirst($category) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="document_type" class="form-label">Type</label>
                            <select class="form-select" id="document_type" name="document_type">
                                <option value="">All Types</option>
                                @foreach($documentTypes as $type)
                                    <option value="{{ $type }}" {{ request('document_type') == $type ? 'selected' : '' }}>
                                        {{ ucfirst($type) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                                <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label for="sort" class="form-label">Sort By</label>
                            <select class="form-select" id="sort" name="sort">
                                <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Latest</option>
                                <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>Oldest</option>
                                <option value="name" {{ request('sort') == 'name' ? 'selected' : '' }}>Name</option>
                                <option value="size" {{ request('sort') == 'size' ? 'selected' : '' }}>Size</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i> Apply Filters
                            </button>
                            <a href="{{ route('hr.employee.documents') }}" class="btn btn-secondary">
                                <i class="fas fa-undo me-1"></i> Reset
                            </a>
                        </div>
                    </form>

                    <!-- Documents Table -->
                    @if($documents->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle" id="documentsTable">
                                <thead>
                                    <tr>
                                        <th>Document</th>
                                        <th>Type</th>
                                        <th>Category</th>
                                        <th>Status</th>
                                        <th>Size</th>
                                        <th>Uploaded</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($documents as $document)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="document-icon me-3">
                                                        @if(in_array(strtolower($document->file_extension), ['pdf']))
                                                            <i class="fas fa-file-pdf fa-2x text-danger"></i>
                                                        @elseif(in_array(strtolower($document->file_extension), ['doc', 'docx']))
                                                            <i class="fas fa-file-word fa-2x text-primary"></i>
                                                        @elseif(in_array(strtolower($document->file_extension), ['xls', 'xlsx']))
                                                            <i class="fas fa-file-excel fa-2x text-success"></i>
                                                        @elseif(in_array(strtolower($document->file_extension), ['ppt', 'pptx']))
                                                            <i class="fas fa-file-powerpoint fa-2x text-warning"></i>
                                                        @elseif(in_array(strtolower($document->file_extension), ['jpg', 'jpeg', 'png', 'gif']))
                                                            <i class="fas fa-file-image fa-2x text-info"></i>
                                                        @else
                                                            <i class="fas fa-file fa-2x text-secondary"></i>
                                                        @endif
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold">{{ $document->title }}</div>
                                                        <small class="text-muted">{{ Str::limit($document->description, 50) }}</small>
                                                        @if($document->is_confidential)
                                                            <span class="badge bg-warning ms-2">
                                                                <i class="fas fa-lock me-1"></i>Confidential
                                                            </span>
                                                        @endif
                                                        @if($document->is_expired)
                                                            <span class="badge bg-danger ms-2">
                                                                <i class="fas fa-exclamation-triangle me-1"></i>Expired
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">{{ ucfirst($document->document_type ?? 'N/A') }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">{{ ucfirst($document->category ?? 'N/A') }}</span>
                                            </td>
                                            <td>
                                                @switch($document->status)
                                                    @case('pending')
                                                        <span class="badge bg-warning">Pending</span>
                                                        @break
                                                    @case('approved')
                                                        <span class="badge bg-success">Approved</span>
                                                        @break
                                                    @case('rejected')
                                                        <span class="badge bg-danger">Rejected</span>
                                                        @break
                                                    @case('draft')
                                                        <span class="badge bg-secondary">Draft</span>
                                                        @break
                                                    @default
                                                        <span class="badge bg-secondary">{{ ucfirst($document->status ?? 'N/A') }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                <span class="text-muted">
                                                    @if($document->file_size)
                                                        @php
                                                            $size = $document->file_size;
                                                            $units = ['B', 'KB', 'MB', 'GB'];
                                                            $unitIndex = 0;
                                                            while ($size >= 1024 && $unitIndex < count($units) - 1) {
                                                                $size /= 1024;
                                                                $unitIndex++;
                                                            }
                                                            echo round($size, 2) . ' ' . $units[$unitIndex];
                                                        @endphp
                                                    @else
                                                        N/A
                                                    @endif
                                                </span>
                                            </td>
                                            <td>
                                                <div>
                                                    <div class="fw-bold">{{ $document->created_at->format('M d, Y') }}</div>
                                                    <small class="text-muted">{{ $document->created_at->diffForHumans() }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                        Actions
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li>
                                                            <a class="dropdown-item" href="{{ route('hr.documents.show', $document) }}">
                                                                <i class="fas fa-eye me-1"></i> View Details
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item" href="{{ $document->download_url }}" target="_blank">
                                                                <i class="fas fa-download me-1"></i> Download
                                                            </a>
                                                        </li>
                                                        @if($document->isPreviewable())
                                                            <li>
                                                                <a class="dropdown-item" href="{{ $document->preview_url }}" target="_blank">
                                                                    <i class="fas fa-eye me-1"></i> Preview
                                                                </a>
                                                            </li>
                                                        @endif
                                                        @if($document->status === 'pending' && $document->uploaded_by === $employee->user_id)
                                                            <li>
                                                                <a class="dropdown-item" href="{{ route('hr.documents.edit', $document) }}">
                                                                    <i class="fas fa-edit me-1"></i> Edit
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a class="dropdown-item text-danger" href="#" onclick="confirmDelete({{ $document->id }})">
                                                                    <i class="fas fa-trash me-1"></i> Delete
                                                                </a>
                                                            </li>
                                                        @endif
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <p class="text-muted mb-0">
                                    Showing {{ $documents->firstItem() }} to {{ $documents->lastItem() }} of {{ $documents->total() }} documents
                                </p>
                            </div>
                            <div>
                                {{ $documents->links() }}
                            </div>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Documents Found</h5>
                            <p class="text-muted">You haven't uploaded any documents yet.</p>
                            <a href="{{ route('hr.documents.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i> Upload Your First Document
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <a href="{{ route('hr.documents.create') }}" class="btn btn-outline-primary w-100 mb-2">
                                <i class="fas fa-upload me-2"></i> Upload Document
                            </a>
                        </div>
                        @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                            <div class="col-md-3">
                                <a href="{{ route('hr.documents.templates') }}" class="btn btn-outline-info w-100 mb-2">
                                    <i class="fas fa-file-alt me-2"></i> Document Templates
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="{{ route('hr.documents.index') }}" class="btn btn-outline-success w-100 mb-2">
                                    <i class="fas fa-folder-open me-2"></i> All Documents
                                </a>
                            </div>
                        @endif
                        <div class="col-md-3">
                            <a href="#" class="btn btn-outline-warning w-100 mb-2" onclick="exportDocuments()">
                                <i class="fas fa-download me-2"></i> Export My Documents
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize any additional functionality here
    console.log('Employee documents page loaded successfully');
});

// Confirm document deletion
function confirmDelete(documentId) {
    if (confirm('Are you sure you want to delete this document? This action cannot be undone.')) {
        // Create a form and submit it for DELETE request
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = `/hr/documents/${documentId}`;
        
        var csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        
        var methodField = document.createElement('input');
        methodField.type = 'hidden';
        methodField.name = '_method';
        methodField.value = 'DELETE';
        
        form.appendChild(csrfToken);
        form.appendChild(methodField);
        document.body.appendChild(form);
        form.submit();
    }
}

// Export documents list
function exportDocuments() {
    // You can implement CSV/Excel export functionality here
    alert('Export functionality will be implemented here');
}
</script>
@endpush

@push('styles')
<style>
.stats-card {
    transition: transform 0.2s ease-in-out;
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stats-card:hover {
    transform: translateY(-2px);
}

.stats-number {
    font-size: 1.8rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.stats-label {
    color: #6c757d;
    font-size: 0.875rem;
}

.document-icon {
    width: 40px;
    text-align: center;
}

.table th {
    font-weight: 600;
    background-color: #f8f9fa;
    border-top: none;
}

.badge {
    font-size: 0.75rem;
    padding: 0.375rem 0.75rem;
}

.btn-sm {
    padding: 0.25rem 0.75rem;
    font-size: 0.875rem;
}

.dropdown-menu {
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    border: none;
}

.dropdown-item {
    padding: 0.5rem 1rem;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
}

.card {
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.form-label {
    font-weight: 500;
    color: #495057;
}

.btn-outline-primary:hover,
.btn-outline-info:hover,
.btn-outline-success:hover,
.btn-outline-warning:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
</style>
@endpush
@endsection
