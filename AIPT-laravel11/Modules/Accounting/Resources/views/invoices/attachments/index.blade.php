@extends('accounting::layouts.app')

@section('title', 'Invoice #' . $invoice->invoice_number . ' - Attachments')

@section('header-buttons')
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
        <i class="fas fa-upload me-2"></i>Upload File
    </button>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">Attachments for Invoice #{{ $invoice->invoice_number }}</h5>
            <div>
                <a href="{{ route('accounting.invoices.show', $invoice) }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to Invoice
                </a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>File Name</th>
                        <th>Type</th>
                        <th>Size</th>
                        <th>Uploaded At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attachments as $attachment)
                        <tr>
                            <td>{{ $attachment->filename }}</td>
                            <td>{{ $attachment->mime_type }}</td>
                            <td>{{ $attachment->size_for_humans }}</td>
                            <td>{{ $attachment->created_at->format('M d, Y H:i') }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('accounting.attachments.download', $attachment) }}" 
                                       class="btn btn-sm btn-light">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <form action="{{ route('accounting.attachments.destroy', $attachment) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4">No attachments found for this invoice</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
                            <form action="{{ route('accounting.attachments.store', ['invoice', $invoice->id]) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Upload Attachment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="file" class="form-label">Select File *</label>
                        <input class="form-control" type="file" id="file" name="file" required>
                        <div class="form-text">
                            Allowed types: jpg, png, pdf, doc, docx, xls, xlsx. Max size: 10MB
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection