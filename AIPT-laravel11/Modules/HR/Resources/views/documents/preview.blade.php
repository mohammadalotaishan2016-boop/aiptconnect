@extends('hr::layouts.app')

@section('title', 'Preview Document - ' . $document->title)

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.documents.index') }}">Documents</a></li>
                        <li class="breadcrumb-item active">Preview</li>
                    </ol>
                </div>
                <h4 class="page-title">Document Preview</h4>
            </div>
        </div>
    </div>

    <!-- Document Info -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-file-alt me-2"></i>
                            {{ $document->title }}
                        </h5>
                        <div class="d-flex gap-2">
                            <a href="{{ route('hr.documents.download', $document) }}" class="btn btn-primary">
                                <i class="fas fa-download me-1"></i> Download
                            </a>
                            <a href="{{ route('hr.documents.show', $document) }}" class="btn btn-outline-secondary">
                                <i class="fas fa-eye me-1"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="fw-bold">Type:</td>
                                    <td>
                                        <span class="badge bg-info">{{ ucfirst($document->document_type ?? 'N/A') }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Category:</td>
                                    <td>
                                        <span class="badge bg-secondary">{{ ucfirst($document->category ?? 'N/A') }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Status:</td>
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
                                </tr>
                                <tr>
                                    <td class="fw-bold">File Size:</td>
                                    <td>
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
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="fw-bold">Uploaded:</td>
                                    <td>{{ $document->created_at->format('M d, Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">File Extension:</td>
                                    <td>{{ strtoupper($document->file_extension ?? 'N/A') }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">MIME Type:</td>
                                    <td>{{ $mimeType ?? 'N/A' }}</td>
                                </tr>
                                @if($document->expiry_date)
                                    <tr>
                                        <td class="fw-bold">Expires:</td>
                                        <td>
                                            <span class="{{ $document->is_expired ? 'text-danger' : 'text-success' }}">
                                                {{ $document->expiry_date->format('M d, Y') }}
                                                @if($document->is_expired)
                                                    <i class="fas fa-exclamation-triangle ms-1"></i>
                                                @endif
                                            </span>
                                        </td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                    
                    @if($document->description)
                        <div class="mt-3">
                            <h6>Description:</h6>
                            <p class="text-muted">{{ $document->description }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Document Preview -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-eye me-2"></i>
                        Document Preview
                    </h5>
                </div>
                <div class="card-body">
                    @if($document->isPreviewable())
                        @if(str_starts_with($mimeType, 'image/'))
                            <!-- Image Preview -->
                            <div class="text-center">
                                <img src="{{ $document->file_url }}" alt="{{ $document->title }}" 
                                     class="img-fluid" style="max-height: 600px;">
                            </div>
                        @elseif($mimeType === 'application/pdf')
                            <!-- PDF Preview -->
                            <div class="ratio ratio-16x9">
                                <iframe src="{{ $document->file_url }}" 
                                        title="{{ $document->title }}"
                                        allowfullscreen>
                                    <p>Your browser does not support PDF preview. 
                                    <a href="{{ $document->download_url }}">Download the PDF</a> to view it.</p>
                                </iframe>
                            </div>
                        @elseif(str_starts_with($mimeType, 'text/'))
                            <!-- Text Preview -->
                            <div class="border rounded p-3 bg-light">
                                <pre class="mb-0" style="white-space: pre-wrap; font-family: monospace;">{{ $fileContent }}</pre>
                            </div>
                        @else
                            <!-- Unsupported Format -->
                            <div class="text-center py-5">
                                <i class="fas fa-file fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Preview Not Available</h5>
                                <p class="text-muted">This file type cannot be previewed in the browser.</p>
                                <a href="{{ $document->download_url }}" class="btn btn-primary">
                                    <i class="fas fa-download me-1"></i> Download to View
                                </a>
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-eye-slash fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Preview Not Available</h5>
                            <p class="text-muted">This document type does not support preview.</p>
                            <a href="{{ $document->download_url }}" class="btn btn-primary">
                                <i class="fas fa-download me-1"></i> Download Document
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Document Actions -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Document Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <a href="{{ route('hr.documents.download', $document) }}" class="btn btn-outline-primary w-100 mb-2">
                                <i class="fas fa-download me-2"></i> Download
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('hr.documents.show', $document) }}" class="btn btn-outline-info w-100 mb-2">
                                <i class="fas fa-info-circle me-2"></i> View Details
                            </a>
                        </div>
                        @if($document->status === 'pending' && auth()->user()->hrEmployee && 
                            (auth()->user()->hrEmployee->hr_role === 'hr_team' || 
                             auth()->user()->hrEmployee->hr_role === 'manager'))
                            <div class="col-md-3">
                                <a href="{{ route('hr.documents.edit', $document) }}" class="btn btn-outline-warning w-100 mb-2">
                                    <i class="fas fa-edit me-2"></i> Edit
                                </a>
                            </div>
                        @endif
                        <div class="col-md-3">
                            <a href="{{ route('hr.documents.index') }}" class="btn btn-outline-secondary w-100 mb-2">
                                <i class="fas fa-arrow-left me-2"></i> Back to Documents
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
.ratio {
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
}

.ratio iframe {
    border: none;
}

pre {
    background-color: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 0.375rem;
    padding: 1rem;
    font-size: 0.875rem;
    line-height: 1.5;
}

.card {
    border: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.btn-outline-primary:hover,
.btn-outline-info:hover,
.btn-outline-warning:hover,
.btn-outline-secondary:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
</style>
@endpush
@endsection






























