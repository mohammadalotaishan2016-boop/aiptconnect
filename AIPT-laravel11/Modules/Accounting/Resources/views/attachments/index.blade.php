@extends('accounting::layouts.app')

@section('title', 'Attachments')

@section('header-buttons')
    <a href="{{ route('accounting.attachments.create', [$attachableType, $attachableId]) }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Upload Attachment
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-paperclip me-2"></i>
            Attachments for {{ ucfirst($attachableType) }} #{{ $attachableId }}
        </h5>
    </div>
    <div class="card-body">
        @if($attachments->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>File Name</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Uploaded</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($attachments as $attachment)
                            <tr>
                                <td>
                                    <i class="fas fa-file me-2"></i>
                                    {{ $attachment->filename }}
                                </td>
                                <td>
                                    <span class="badge bg-secondary">{{ $attachment->mime_type }}</span>
                                </td>
                                <td>{{ number_format($attachment->size / 1024, 2) }} KB</td>
                                <td>{{ $attachment->created_at->format('M d, Y H:i') }}</td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('accounting.attachments.download', $attachment) }}" 
                                           class="btn btn-sm btn-outline-primary" 
                                           title="Download">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <a href="{{ route('accounting.attachments.show', $attachment) }}" 
                                           class="btn btn-sm btn-outline-info" 
                                           title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form action="{{ route('accounting.attachments.destroy', $attachment) }}" 
                                              method="POST" 
                                              class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to delete this attachment?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-paperclip fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No attachments found</h5>
                <p class="text-muted">Upload your first attachment to get started.</p>
                <a href="{{ route('accounting.attachments.create', [$attachableType, $attachableId]) }}" 
                   class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Upload Attachment
                </a>
            </div>
        @endif
    </div>
</div>
@endsection 